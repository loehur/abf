<?php

/**
 * Klien status langganan Cloud Hosting (invoice.nalju.com).
 *
 * Orins menyimpan snapshot invoice terakhir di tabel lokal `md_cloud_hosting`.
 * Endpoint invoice hanya dipanggil kembali ketika:
 *  - belum ada snapshot,
 *  - invoice terakhir belum dibayar, atau
 *  - next_issue_date sudah tiba / terlewat.
 *
 * Konfigurasi di app/Config/PV.php:
 *   const INVOICE_API_BASE        = 'https://api.nalju.com';
 *   const INVOICE_API_KEY         = '....'; // samakan dengan Env::INVOICE_API_KEY
 *   const INVOICE_SUBSCRIPTION_ID = 'sub_....';
 */
class CloudHosting extends Controller
{
    private const TABLE = 'md_cloud_hosting';
    private const DEFAULT_URL = 'https://api.nalju.com';

    /** Jeda minimal antar request remote (detik). */
    private const REMOTE_THROTTLE = 50;

    /** Retry lebih lambat bila subscription tidak ditemukan / tidak ada data. */
    private const NOT_FOUND_THROTTLE = 900;

    private static $tableEnsured = false;

    // ---------------------------------------------------------------- akses

    public function canView($userTipe)
    {
        if ($userTipe === null || $userTipe === '') {
            return false;
        }

        $priv = defined('PV::PRIV') ? PV::PRIV : [];
        $allowed = [];
        foreach ([0, 5] as $group) {
            if (isset($priv[$group]) && is_array($priv[$group])) {
                $allowed = array_merge($allowed, array_map('intval', $priv[$group]));
            }
        }
        return in_array((int) $userTipe, $allowed, true);
    }

    // --------------------------------------------------------------- config

    public function baseUrl()
    {
        if (defined('PV::INVOICE_API_BASE') && trim((string) PV::INVOICE_API_BASE) !== '') {
            return rtrim(trim((string) PV::INVOICE_API_BASE), '/');
        }
        return self::DEFAULT_URL;
    }

    public function apiKey()
    {
        if (defined('PV::INVOICE_API_KEY') && trim((string) PV::INVOICE_API_KEY) !== '') {
            return trim((string) PV::INVOICE_API_KEY);
        }

        $api = defined('PV::API_KEY') ? PV::API_KEY : [];
        if (is_array($api) && !empty($api['invoice'])) {
            return trim((string) $api['invoice']);
        }

        return '';
    }

    public function subscriptionId()
    {
        if (defined('PV::INVOICE_SUBSCRIPTION_ID')) {
            return trim((string) PV::INVOICE_SUBSCRIPTION_ID);
        }
        return '';
    }

    public function configured()
    {
        return $this->apiKey() !== '' && $this->subscriptionId() !== '';
    }

    // ------------------------------------------------------------------ http

    /** @return array{ok:bool,code:int,error:string,data:?array} */
    public function requestStatus($timeout = 8)
    {
        $sub = $this->subscriptionId();
        if ($sub === '') {
            return ['ok' => false, 'code' => 0, 'error' => 'Subscription ID belum diatur di app/Config/PV.php', 'data' => null];
        }

        $key = $this->apiKey();
        if ($key === '') {
            return ['ok' => false, 'code' => 0, 'error' => 'API key invoice belum diatur di app/Config/PV.php', 'data' => null];
        }

        $url = $this->baseUrl() . '/Invoice/Subscriptions/status?' . http_build_query(['subscription_id' => $sub]);

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => $timeout,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'X-Invoice-Api-Key: ' . $key,
            ],
        ]);

        $response = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            return [
                'ok' => false,
                'code' => 0,
                'error' => $curlError !== '' ? $curlError : 'Tidak dapat terhubung ke server invoice',
                'data' => null,
            ];
        }

        $decoded = json_decode($response, true);
        $ok = ($code >= 200 && $code < 300) && is_array($decoded) && !empty($decoded['status']);
        $data = (is_array($decoded) && isset($decoded['data']) && is_array($decoded['data']))
            ? $decoded['data']
            : null;

        $error = '';
        if (!$ok) {
            if (is_array($decoded)) {
                $error = (string) ($decoded['message'] ?? $decoded['reason'] ?? ('HTTP ' . $code));
            } else {
                $error = 'HTTP ' . $code;
            }
            if ($code === 401) {
                $error = 'API key invoice salah / tidak diizinkan';
            }
        }

        return ['ok' => $ok, 'code' => $code, 'error' => $error, 'data' => $data];
    }

    // ----------------------------------------------------------------- table

    public function ensureTable()
    {
        if (self::$tableEnsured) {
            return;
        }

        $exists = $this->db(0)->scalar("SELECT COUNT(*) FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '" . self::TABLE . "'");
        if (!empty($exists)) {
            self::$tableEnsured = true;
            return;
        }

        $this->db(0)->query("CREATE TABLE IF NOT EXISTS " . self::TABLE . " (
            id INT(11) NOT NULL AUTO_INCREMENT,
            subscription_id VARCHAR(64) NOT NULL,
            status VARCHAR(32) NOT NULL DEFAULT 'unknown',
            service_allowed TINYINT(1) NOT NULL DEFAULT 1,
            recurring_active TINYINT(1) NOT NULL DEFAULT 0,
            period VARCHAR(16) NULL DEFAULT NULL,
            next_issue_date DATE NULL DEFAULT NULL,
            due_days INT(11) NULL DEFAULT NULL,
            next_due_date DATE NULL DEFAULT NULL,
            invoice_number VARCHAR(64) NULL DEFAULT NULL,
            invoice_issue_date DATE NULL DEFAULT NULL,
            invoice_due_date DATE NULL DEFAULT NULL,
            payment_status VARCHAR(16) NULL DEFAULT NULL,
            invoice_total DECIMAL(15,2) NULL DEFAULT NULL,
            days_until_due INT(11) NULL DEFAULT NULL,
            public_url VARCHAR(255) NULL DEFAULT NULL,
            last_attempt_at DATETIME NULL DEFAULT NULL,
            last_checked_at DATETIME NULL DEFAULT NULL,
            last_error VARCHAR(255) NULL DEFAULT NULL,
            raw_json MEDIUMTEXT NULL,
            created_at DATETIME NULL DEFAULT NULL,
            updated_at DATETIME NULL DEFAULT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY md_cloud_hosting_subscription (subscription_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        self::$tableEnsured = true;
    }

    /** @return array<string,mixed>|null */
    public function findBySubscription($sub)
    {
        $this->ensureTable();
        if ($sub === '') {
            return null;
        }

        $row = $this->db(0)->get_where_row(
            self::TABLE,
            "subscription_id = '" . addslashes((string) $sub) . "' LIMIT 1"
        );

        if (!is_array($row) || empty($row)) {
            return null;
        }

        // Normalisasi baris lama: invoice lunas tidak boleh dibaca sebagai overdue.
        $pay = strtolower((string) ($row['payment_status'] ?? ''));
        $status = strtolower((string) ($row['status'] ?? ''));
        if ($pay === 'paid' && in_array($status, ['overdue', 'grace'], true)) {
            $row['status'] = 'active';
        }

        return $row;
    }

    /** @return array<string,mixed>|null */
    public function localSnapshot()
    {
        return $this->findBySubscription($this->subscriptionId());
    }

    /**
     * Snapshot lokal jika order harus diblokir karena tagihan Cloud Hosting
     * sudah overdue. Tidak memanggil endpoint invoice.
     *
     * @return array<string,mixed>|null
     */
    public function overdueSnapshot()
    {
        $row = $this->localSnapshot();
        if (!$row) {
            return null;
        }

        $pay = strtolower((string) ($row['payment_status'] ?? ''));
        if ($pay === 'paid') {
            return null;
        }

        $status = strtolower((string) ($row['status'] ?? ''));
        $due = !empty($row['invoice_due_date']) ? (string) $row['invoice_due_date'] : null;
        $overdue = ($status === 'overdue') || ($due !== null && $due < date('Y-m-d'));

        return $overdue ? $row : null;
    }

    // ------------------------------------------------------------- refresh

    /**
     * Baca snapshot lokal; panggil endpoint invoice hanya bila cache tidak valid.
     *
     * @return array{ok:bool,configured:bool,row:?array,remote:bool,cached:bool,changed:bool,error:string}
     */
    public function maybeRefresh($force = false)
    {
        $this->ensureTable();

        $sub = $this->subscriptionId();
        $base = [
            'ok' => true,
            'configured' => $this->configured(),
            'row' => null,
            'remote' => false,
            'cached' => false,
            'changed' => false,
            'error' => '',
        ];

        if ($sub === '') {
            $base['ok'] = false;
            $base['error'] = 'Subscription ID belum diatur di app/Config/PV.php';
            return $base;
        }

        $row = $this->findBySubscription($sub);
        $base['row'] = $row;

        if (!$force && $row && !$this->needsRemote($row, date('Y-m-d'))) {
            $base['cached'] = true;
            return $base;
        }

        if ($this->apiKey() === '') {
            $base['ok'] = false;
            $base['error'] = 'API key invoice belum diatur di app/Config/PV.php';
            return $base;
        }

        if (!$force && $row && !empty($row['last_attempt_at'])) {
            $age = time() - (int) strtotime($row['last_attempt_at']);
            if ($age >= 0 && $age < $this->throttleSeconds($row)) {
                $base['cached'] = true;
                return $base;
            }
        }

        $this->touchAttempt($sub);

        $res = $this->requestStatus();
        if (!$res['ok'] || !is_array($res['data'])) {
            $this->saveError($sub, $res['error'] !== '' ? $res['error'] : 'Gagal memuat status langganan');
            $base['ok'] = false;
            $base['remote'] = true;
            $base['error'] = $res['error'] !== '' ? $res['error'] : 'Gagal memuat status langganan';
            $base['row'] = $this->findBySubscription($sub);
            return $base;
        }

        $before = $this->findBySubscription($sub);
        $this->store($sub, $res['data']);
        $after = $this->findBySubscription($sub);

        $base['ok'] = true;
        $base['remote'] = true;
        $base['changed'] = $this->snapshotChanged($before, $after);
        $base['row'] = $after;

        return $base;
    }

    /** @param array<string,mixed> $row */
    private function needsRemote(array $row, $today)
    {
        if (empty($row['last_checked_at'])) {
            return true;
        }

        $status = (string) ($row['status'] ?? '');
        if ($status === 'not_found') {
            return true;
        }

        $pay = (string) ($row['payment_status'] ?? '');
        $nextIssue = !empty($row['next_issue_date']) ? (string) $row['next_issue_date'] : null;
        $recurring = (int) ($row['recurring_active'] ?? 0);

        if ($recurring === 0 && $pay === 'paid') {
            return false;
        }

        if ($pay === 'paid') {
            if (!$nextIssue) {
                return false;
            }
            return $nextIssue <= $today;
        }

        // Belum ada invoice sama sekali, tetapi jadwal terbit berikutnya masih di depan.
        if ($pay === '' && $nextIssue && $nextIssue > $today) {
            return false;
        }

        return true;
    }

    /** @param array<string,mixed> $row */
    private function throttleSeconds(array $row)
    {
        $status = (string) ($row['status'] ?? '');
        if ($status === 'not_found') {
            return self::NOT_FOUND_THROTTLE;
        }

        $pay = (string) ($row['payment_status'] ?? '');
        if ($pay === '' && empty($row['next_issue_date'])) {
            return self::NOT_FOUND_THROTTLE;
        }

        if ($status === 'inactive' && $pay !== 'paid') {
            return self::NOT_FOUND_THROTTLE;
        }

        return self::REMOTE_THROTTLE;
    }

    private function touchAttempt($sub)
    {
        $now = date('Y-m-d H:i:s');
        $this->db(0)->query("INSERT INTO " . self::TABLE . " (
                subscription_id, status, last_attempt_at, created_at, updated_at
            ) VALUES (
                '" . addslashes((string) $sub) . "', 'pending', '" . $now . "', '" . $now . "', '" . $now . "'
            ) ON DUPLICATE KEY UPDATE
                last_attempt_at = '" . $now . "',
                updated_at = '" . $now . "'");
    }

    private function saveError($sub, $error)
    {
        $now = date('Y-m-d H:i:s');
        $this->db(0)->query("UPDATE " . self::TABLE . " SET
                last_error = '" . addslashes(substr((string) $error, 0, 255)) . "',
                last_attempt_at = '" . $now . "',
                updated_at = '" . $now . "',
                status = IF(last_checked_at IS NULL, 'error', status)
            WHERE subscription_id = '" . addslashes((string) $sub) . "'");
    }

    /** @param array<string,mixed> $data */
    private function store($sub, array $data)
    {
        $invoice = (isset($data['invoice']) && is_array($data['invoice'])) ? $data['invoice'] : null;

        $status = strtolower(trim((string) ($data['status'] ?? 'unknown')));
        if ($status === '') {
            $status = 'unknown';
        }

        $paymentStatus = $invoice
            ? strtolower(trim((string) ($invoice['payment_status'] ?? '')))
            : '';

        // Invoice lunas tidak boleh disimpan sebagai overdue/grace, meskipun
        // status dari endpoint masih membawa nilai lama.
        if ($paymentStatus === 'paid' && in_array($status, ['overdue', 'grace'], true)) {
            $status = 'active';
        }

        $nextIssue = $this->dateOrNull($data['next_issue_date'] ?? null);
        $invoiceIssue = $invoice ? $this->dateOrNull($invoice['issue_date'] ?? null) : null;
        $invoiceDue = $invoice ? $this->dateOrNull($invoice['due_date'] ?? null) : null;

        // due_days tidak selalu dikirim endpoint; ambil dari selisih issue -> due invoice terakhir.
        $dueDays = (isset($data['due_days']) && $data['due_days'] !== null && $data['due_days'] !== '')
            ? (int) $data['due_days']
            : $this->diffDays($invoiceIssue, $invoiceDue);
        $nextDue = $this->addDays($nextIssue, $dueDays);

        $values = [
            'status' => $status,
            'service_allowed' => !empty($data['service_allowed']) ? 1 : 0,
            'recurring_active' => !empty($data['recurring_active']) ? 1 : 0,
            'period' => $this->nullStr($data['period'] ?? null),
            'next_issue_date' => $nextIssue,
            'due_days' => $dueDays,
            'next_due_date' => $nextDue,
            'invoice_number' => $invoice ? $this->nullStr($invoice['number'] ?? null) : null,
            'invoice_issue_date' => $invoiceIssue,
            'invoice_due_date' => $invoiceDue,
            'payment_status' => $invoice ? $this->nullStr($invoice['payment_status'] ?? null) : null,
            'invoice_total' => ($invoice && isset($invoice['total']) && $invoice['total'] !== null)
                ? round((float) $invoice['total'], 2)
                : null,
            'days_until_due' => ($invoice && isset($invoice['days_until_due']) && $invoice['days_until_due'] !== null)
                ? (int) $invoice['days_until_due']
                : null,
            'public_url' => $invoice ? $this->nullStr($invoice['public_url'] ?? null) : null,
            'raw_json' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
        ];

        $columns = [
            'subscription_id',
            'status',
            'service_allowed',
            'recurring_active',
            'period',
            'next_issue_date',
            'due_days',
            'next_due_date',
            'invoice_number',
            'invoice_issue_date',
            'invoice_due_date',
            'payment_status',
            'invoice_total',
            'days_until_due',
            'public_url',
            'last_attempt_at',
            'last_checked_at',
            'last_error',
            'raw_json',
            'created_at',
            'updated_at',
        ];

        $now = date('Y-m-d H:i:s');

        $vals = [
            $this->sqlVal($sub),
            $this->sqlVal($values['status']),
            $this->sqlVal($values['service_allowed']),
            $this->sqlVal($values['recurring_active']),
            $this->sqlVal($values['period']),
            $this->sqlVal($values['next_issue_date']),
            $this->sqlVal($values['due_days']),
            $this->sqlVal($values['next_due_date']),
            $this->sqlVal($values['invoice_number']),
            $this->sqlVal($values['invoice_issue_date']),
            $this->sqlVal($values['invoice_due_date']),
            $this->sqlVal($values['payment_status']),
            $this->sqlVal($values['invoice_total']),
            $this->sqlVal($values['days_until_due']),
            $this->sqlVal($values['public_url']),
            $this->sqlVal($now),
            $this->sqlVal($now),
            'NULL',
            $this->sqlVal($values['raw_json']),
            $this->sqlVal($now),
            $this->sqlVal($now),
        ];

        $updates = [];
        foreach ([
            'status',
            'service_allowed',
            'recurring_active',
            'period',
            'next_issue_date',
            'due_days',
            'next_due_date',
            'invoice_number',
            'invoice_issue_date',
            'invoice_due_date',
            'payment_status',
            'invoice_total',
            'days_until_due',
            'public_url',
            'last_attempt_at',
            'last_checked_at',
            'last_error',
            'raw_json',
            'updated_at',
        ] as $col) {
            $updates[] = $col . ' = VALUES(' . $col . ')';
        }

        $sql = "INSERT INTO " . self::TABLE . " (" . implode(', ', $columns) . ")
                VALUES (" . implode(', ', $vals) . ")
                ON DUPLICATE KEY UPDATE " . implode(', ', $updates);

        $this->db(0)->query($sql);
    }

    private function snapshotChanged($before, $after)
    {
        if (!$after) {
            return false;
        }
        if (!$before) {
            return true;
        }

        $keys = [
            'status',
            'service_allowed',
            'recurring_active',
            'next_issue_date',
            'due_days',
            'next_due_date',
            'invoice_number',
            'invoice_issue_date',
            'invoice_due_date',
            'payment_status',
            'invoice_total',
            'days_until_due',
            'public_url',
        ];

        foreach ($keys as $key) {
            if ((string) ($before[$key] ?? '') !== (string) ($after[$key] ?? '')) {
                return true;
            }
        }

        return false;
    }

    // ------------------------------------------------------------ notifikasi

    /**
     * Notifikasi Cloud Hosting untuk Pusat Notifikasi.
     * Tampil sejak invoice terbit sampai lunas.
     *
     * @return array<string,mixed>|null
     */
    public function notification()
    {
        $row = $this->localSnapshot();
        if (!$row) {
            return null;
        }

        $pay = (string) ($row['payment_status'] ?? '');
        if ($pay === '' || $pay === 'paid') {
            return null;
        }

        $today = date('Y-m-d');
        $issue = !empty($row['invoice_issue_date']) ? (string) $row['invoice_issue_date'] : null;
        if (!$issue || $issue > $today) {
            return null;
        }

        $due = !empty($row['invoice_due_date']) ? (string) $row['invoice_due_date'] : null;
        $overdue = ((string) ($row['status'] ?? '') === 'overdue') || ($due !== null && $due < $today);

        $number = trim((string) ($row['invoice_number'] ?? ''));
        if ($number === '') {
            $number = 'Invoice Cloud Hosting';
        }

        $body = $number;
        if ($due !== null) {
            $body .= ' · jatuh tempo ' . date('d M Y', strtotime($due));
        }
        if (isset($row['invoice_total']) && $row['invoice_total'] !== null && $row['invoice_total'] !== '') {
            $body .= ' · Rp ' . number_format((float) $row['invoice_total'], 0, ',', '.');
        }

        return [
            'title' => $overdue ? 'Cloud Hosting OVERDUE' : 'Cloud Hosting belum dibayar',
            'body' => $body,
            'link' => PV::BASE_URL . 'Cloud_Hosting',
            'can_open' => true,
            'level' => $overdue ? 'danger' : 'warning',
        ];
    }

    // ---------------------------------------------------------------- utils

    private function dateOrNull($value)
    {
        $value = trim((string) $value);
        if ($value === '' || $value === '0000-00-00') {
            return null;
        }
        $ts = strtotime($value);
        return $ts ? date('Y-m-d', $ts) : null;
    }

    private function diffDays($from, $to)
    {
        if (!$from || !$to) {
            return null;
        }
        try {
            $a = new DateTimeImmutable($from);
            $b = new DateTimeImmutable($to);
            $days = (int) $a->diff($b)->format('%r%a');
            return $days >= 0 ? $days : null;
        } catch (Throwable $e) {
            return null;
        }
    }

    private function addDays($date, $days)
    {
        if (!$date || $days === null) {
            return null;
        }
        try {
            return (new DateTimeImmutable($date))->modify('+' . (int) $days . ' days')->format('Y-m-d');
        } catch (Throwable $e) {
            return null;
        }
    }

    private function nullStr($value)
    {
        if ($value === null) {
            return null;
        }
        $value = trim((string) $value);
        return $value === '' ? null : $value;
    }

    private function sqlVal($value)
    {
        if ($value === null) {
            return 'NULL';
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }
        return "'" . addslashes((string) $value) . "'";
    }
}
