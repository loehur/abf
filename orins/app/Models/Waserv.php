<?php

/**
 * Klien HTTP + daftar sesi lokal ke layanan WhatsApp multi-device "md_waserver".
 *
 * Tabel lokal `md_waserver` = daftar sesi WhatsApp milik ORINS (sumber data
 * untuk UI). Sinkron ke service (POST /sessions) saat dibuat/di-sync, dan
 * status/device ditarik dari service (GET /sessions).
 *
 * Endpoint produksi: https://waserv.asiabarufoto.com
 * Konfigurasi opsional di app/Config/PV.php:
 *   const WASERV_URL   = 'https://waserv.asiabarufoto.com';
 *   const WASERV_TOKEN = '....';   // samakan dengan WASERV_TOKEN server
 *   // atau PV::API_KEY['waserv']
 */
class Waserv extends Controller
{
    private const DEFAULT_URL = 'https://waserv.asiabarufoto.com';
    private const TABLE = 'md_waserver';

    /** md_waserver sudah shutdown: semua request HTTP ke service dilewati. */
    public const DIMATIKAN = true;

    private static $tableEnsured = false;

    // ------------------------------------------------------------------ config

    public function baseUrl()
    {
        if (defined('PV::WASERV_URL') && trim((string) PV::WASERV_URL) !== '') {
            return rtrim(trim((string) PV::WASERV_URL), '/');
        }
        return self::DEFAULT_URL;
    }

    public function token()
    {
        if (defined('PV::WASERV_TOKEN') && trim((string) PV::WASERV_TOKEN) !== '') {
            return trim((string) PV::WASERV_TOKEN);
        }
        $api = defined('PV::API_KEY') ? PV::API_KEY : [];
        if (is_array($api)) {
            foreach (['waserv', 'waserver', 'wa'] as $key) {
                if (!empty($api[$key])) {
                    return trim((string) $api[$key]);
                }
            }
        }
        return '';
    }

    // -------------------------------------------------------------------- http

    /** ['ok'=>bool, 'code'=>int, 'error'=>string, 'data'=>array|null] */
    public function request($method, $path, $payload = [], $query = [], $timeout = 12)
    {
        if (self::DIMATIKAN) {
            return [
                'ok' => false,
                'code' => 0,
                'error' => 'WhatsApp dinonaktifkan (server WhatsApp sudah tidak dipakai)',
                'data' => null,
            ];
        }

        $url = $this->baseUrl() . '/' . ltrim((string) $path, '/');
        if (!empty($query)) {
            $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($query);
        }

        $headers = ['Accept: application/json'];
        $token = $this->token();
        if ($token !== '') {
            $headers[] = 'Authorization: ' . $token;
        }

        $ch = curl_init();
        $opts = [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => $timeout,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_CUSTOMREQUEST => strtoupper((string) $method),
        ];
        if (strtoupper((string) $method) === 'POST') {
            $opts[CURLOPT_POSTFIELDS] = json_encode($payload);
            $headers[] = 'Content-Type: application/json';
        }
        $opts[CURLOPT_HTTPHEADER] = $headers;
        curl_setopt_array($ch, $opts);

        $response = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            return [
                'ok' => false,
                'code' => 0,
                'error' => $curlError !== '' ? $curlError : 'Tidak dapat terhubung ke server WhatsApp',
                'data' => null,
            ];
        }

        $data = json_decode($response, true);
        $ok = ($code >= 200 && $code < 300);
        $error = '';
        if (!$ok) {
            if (is_array($data)) {
                $error = $data['reason'] ?? $data['message'] ?? ('HTTP ' . $code);
            } else {
                $error = 'HTTP ' . $code;
            }
            if ($code === 401) {
                $error = 'Token WhatsApp server salah / tidak diizinkan';
            }
        }

        return [
            'ok' => $ok,
            'code' => $code,
            'error' => $error,
            'data' => is_array($data) ? $data : null,
        ];
    }

    public function health($session = '')
    {
        $session = trim((string) $session);
        return $this->request('GET', '/health', [], $session !== '' ? ['session' => $session] : []);
    }

    public function remoteSessionsRaw($timeout = 12)
    {
        return $this->request('GET', '/sessions', [], [], $timeout);
    }

    public function createSession($session)
    {
        return $this->request('POST', '/sessions', ['session' => (string) $session]);
    }

    public function qr($session)
    {
        return $this->request('GET', '/qr', [], ['session' => (string) $session]);
    }

    public function groups($session)
    {
        return $this->request('GET', '/groups', [], ['session' => (string) $session]);
    }

    public function device($session)
    {
        return $this->request('POST', '/device', ['session' => (string) $session]);
    }

    public function logoutSession($session)
    {
        return $this->request('POST', '/logout', ['session' => (string) $session]);
    }

    /** Hapus permanen sesi di service (POST /sessions/delete). */
    public function deleteSession($session)
    {
        return $this->request('POST', '/sessions/delete', ['session' => (string) $session]);
    }

    /** Kirim pesan lewat service (POST /send). $extra: url/filename/inboxid/typing/read. */
    public function send($session, $target, $message, $extra = [])
    {
        $payload = array_merge([
            'session' => (string) $session,
            'target' => (string) $target,
            'message' => (string) $message,
        ], is_array($extra) ? $extra : []);
        return $this->request('POST', '/send', $payload);
    }

    // ------------------------------------------------------------------- table

    public function ensureTable()
    {
        if (self::$tableEnsured) {
            return;
        }

        $this->db(0)->query("CREATE TABLE IF NOT EXISTS " . self::TABLE . " (
            id INT(11) NOT NULL AUTO_INCREMENT,
            session VARCHAR(64) NOT NULL,
            nama VARCHAR(150) NOT NULL DEFAULT '',
            id_toko INT(11) NULL DEFAULT NULL,
            jenis TINYINT(1) NULL DEFAULT NULL,
            is_primary TINYINT(1) NOT NULL DEFAULT 0,
            device VARCHAR(32) NOT NULL DEFAULT '',
            status VARCHAR(32) NOT NULL DEFAULT '',
            connected TINYINT(1) NOT NULL DEFAULT 0,
            last_sync DATETIME NULL,
            created_at DATETIME NULL,
            updated_at DATETIME NULL,
            PRIMARY KEY (id),
            UNIQUE KEY md_waserver_session (session),
            UNIQUE KEY md_waserver_toko_jenis_unique (id_toko, jenis)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Migrasi ringan untuk tabel yang sudah dibuat sebelumnya.
        if (empty($this->db(0)->scalar("SHOW COLUMNS FROM " . self::TABLE . " LIKE 'id_toko'"))) {
            $this->db(0)->query("ALTER TABLE " . self::TABLE . " ADD COLUMN id_toko INT(11) NULL DEFAULT NULL");
        }
        if (empty($this->db(0)->scalar("SHOW COLUMNS FROM " . self::TABLE . " LIKE 'jenis'"))) {
            $this->db(0)->query("ALTER TABLE " . self::TABLE . " ADD COLUMN jenis TINYINT(1) NULL DEFAULT NULL");
        }
        if (empty($this->db(0)->scalar("SHOW COLUMNS FROM " . self::TABLE . " LIKE 'is_primary'"))) {
            $this->db(0)->query("ALTER TABLE " . self::TABLE . " ADD COLUMN is_primary TINYINT(1) NOT NULL DEFAULT 0");
        }
        if (!empty($this->db(0)->scalar("SHOW INDEX FROM " . self::TABLE . " WHERE Key_name = 'md_waserver_toko_unique'"))) {
            $this->db(0)->query("ALTER TABLE " . self::TABLE . " DROP INDEX md_waserver_toko_unique");
        }
        if (empty($this->db(0)->scalar("SHOW INDEX FROM " . self::TABLE . " WHERE Key_name = 'md_waserver_toko_jenis_unique'"))) {
            $this->db(0)->query("ALTER TABLE " . self::TABLE . " ADD UNIQUE KEY md_waserver_toko_jenis_unique (id_toko, jenis)");
        }

        self::$tableEnsured = true;
    }

    /** @return array<int,array<string,mixed>> keyed by id */
    public function listRows()
    {
        $this->ensureTable();
        $rows = $this->db(0)->get(self::TABLE, 'id');
        return is_array($rows) ? $rows : [];
    }

    /**
     * Sesi pengirim default untuk pengiriman WA (dari tabel lokal).
     * Prioritas: PV::WASERV_SESSION → sesi terhubung terakhir → sesi pertama.
     */
    public function defaultSession()
    {
        if (defined('PV::WASERV_SESSION') && trim((string) PV::WASERV_SESSION) !== '') {
            return strtolower(trim((string) PV::WASERV_SESSION));
        }

        $this->ensureTable();
        $row = $this->db(0)->get_where_row(self::TABLE, 'connected = 1 ORDER BY last_sync DESC, id ASC');
        if (!$row) {
            $row = $this->db(0)->get_where_row(self::TABLE, '1 = 1 ORDER BY id ASC');
        }

        return (is_array($row) && !empty($row['session'])) ? (string) $row['session'] : '';
    }

    /** @return array<string,array<string,mixed>> sesi terhubung, keyed by session */
    public function connectedSessions()
    {
        $this->ensureTable();
        $rows = $this->db(0)->get_where(self::TABLE, 'connected = 1 ORDER BY last_sync DESC, id ASC', 'id');
        $map = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            if (!empty($row['session'])) {
                $map[strtolower((string) $row['session'])] = $row;
            }
        }
        return $map;
    }

    /** Sesi yang dikaitkan ke toko tertentu ('' bila tidak ada). */
    public function sessionForToko($idToko)
    {
        $idToko = (int) $idToko;
        if ($idToko <= 0) {
            return '';
        }

        $this->ensureTable();
        $row = $this->db(0)->get_where_row(self::TABLE, 'id_toko = ' . $idToko . ' LIMIT 1');
        return (is_array($row) && !empty($row['session'])) ? (string) $row['session'] : '';
    }

    /** Baris sesi yang dikaitkan ke toko tertentu (null bila tidak ada). */
    public function findByToko($idToko)
    {
        $idToko = (int) $idToko;
        if ($idToko <= 0) {
            return null;
        }

        $this->ensureTable();
        $row = $this->db(0)->get_where_row(self::TABLE, 'id_toko = ' . $idToko . ' LIMIT 1');
        return (is_array($row) && !empty($row)) ? $row : null;
    }

    /** Jumlah sesi lain yang sudah dikaitkan ke toko ini (selain $exceptId). */
    public function countToko($idToko, $exceptId = 0)
    {
        $idToko = (int) $idToko;
        if ($idToko <= 0) {
            return 0;
        }

        $this->ensureTable();
        return $this->db(0)->count_where(self::TABLE, 'id_toko = ' . $idToko . ' AND id <> ' . (int) $exceptId);
    }

    /** Semua sesi yang dikaitkan ke satu toko (keyed by id). */
    public function listByToko($idToko)
    {
        $idToko = (int) $idToko;
        if ($idToko <= 0) {
            return [];
        }

        $this->ensureTable();
        $rows = $this->db(0)->get_where(self::TABLE, 'id_toko = ' . $idToko, 'id');
        return is_array($rows) ? $rows : [];
    }

    /** Baris sesi untuk kombinasi toko + jenis (null bila tidak ada). */
    public function findByTokoJenis($idToko, $jenis)
    {
        $idToko = (int) $idToko;
        $jenis = (int) $jenis;
        if ($idToko <= 0) {
            return null;
        }

        $this->ensureTable();
        $where = 'id_toko = ' . $idToko . ' AND ' . ($jenis > 0 ? 'jenis = ' . $jenis : 'jenis IS NULL') . ' LIMIT 1';
        $row = $this->db(0)->get_where_row(self::TABLE, $where);
        return (is_array($row) && !empty($row)) ? $row : null;
    }

    /** Sesi untuk kombinasi toko + jenis ('' bila tidak ada). */
    public function sessionForTokoJenis($idToko, $jenis)
    {
        $row = $this->findByTokoJenis($idToko, $jenis);
        return ($row && !empty($row['session'])) ? (string) $row['session'] : '';
    }

    /** Jumlah sesi lain untuk toko + jenis ini (selain $exceptId). */
    public function countTokoJenis($idToko, $jenis, $exceptId = 0)
    {
        $idToko = (int) $idToko;
        $jenis = (int) $jenis;
        if ($idToko <= 0) {
            return 0;
        }

        $this->ensureTable();
        $where = 'id_toko = ' . $idToko
            . ' AND ' . ($jenis > 0 ? 'jenis = ' . $jenis : 'jenis IS NULL')
            . ' AND id <> ' . (int) $exceptId;
        return $this->db(0)->count_where(self::TABLE, $where);
    }

    /** Label jenis pelanggan (id_pelanggan_jenis). */
    public static function jenisLabel($jenis)
    {
        $map = [1 => 'Umum', 2 => 'Rekanan', 3 => 'Online'];
        return $map[(int) $jenis] ?? '';
    }

    /**
     * Tandai satu sesi sebagai nomor utama (primary) untuk tokonya.
     * Nomor utama lain di toko yang sama akan dimatikan.
     */
    public function setPrimary($id)
    {
        $row = $this->findId($id);
        if (!$row) {
            return false;
        }

        $idToko = (int) ($row['id_toko'] ?? 0);
        if ($idToko <= 0) {
            return false; // hanya sesi yang terikat toko yang bisa jadi primary
        }

        $this->ensureTable();
        $this->db(0)->update(self::TABLE, 'is_primary = 0', 'id_toko = ' . $idToko);
        $this->db(0)->update(self::TABLE, 'is_primary = 1', 'id = ' . (int) $id);
        return true;
    }

    /** Sesi utama (primary) milik toko ('' bila tidak ada). */
    public function primarySession($idToko)
    {
        $idToko = (int) $idToko;
        if ($idToko <= 0) {
            return '';
        }

        $this->ensureTable();
        $row = $this->db(0)->get_where_row(self::TABLE, 'id_toko = ' . $idToko . ' AND is_primary = 1 LIMIT 1');
        return (is_array($row) && !empty($row['session'])) ? (string) $row['session'] : '';
    }

    public function findId($id)
    {
        $this->ensureTable();
        $row = $this->db(0)->get_where_row(self::TABLE, 'id = ' . (int) $id);
        return is_array($row) ? $row : null;
    }

    public function findBySession($session)
    {
        $this->ensureTable();
        $s = addslashes(trim((string) $session));
        $row = $this->db(0)->get_where_row(self::TABLE, "session = '" . $s . "'");
        return is_array($row) ? $row : null;
    }

    public function countSession($session, $exceptId = 0)
    {
        $this->ensureTable();
        $s = addslashes(trim((string) $session));
        return $this->db(0)->count_where(self::TABLE, "session = '" . $s . "' AND id <> " . (int) $exceptId);
    }

    public function addRow($session, $nama, $idToko = null, $jenis = null)
    {
        $this->ensureTable();
        $now = date('Y-m-d H:i:s');
        $toko = ($idToko === null || (int) $idToko <= 0) ? 'NULL' : (string) (int) $idToko;
        $jns = ($jenis === null || (int) $jenis <= 0) ? 'NULL' : (string) (int) $jenis;
        $cols = 'session, nama, id_toko, jenis, status, connected, created_at, updated_at';
        $vals = "'" . addslashes(trim((string) $session)) . "',"
            . "'" . addslashes(trim((string) $nama)) . "',"
            . $toko . ","
            . $jns . ","
            . "'NEW',0,"
            . "'" . $now . "','" . $now . "'";
        return $this->db(0)->insertCols(self::TABLE, $cols, $vals);
    }

    public function updateRow($id, array $fields)
    {
        $this->ensureTable();
        $set = [];
        foreach ($fields as $key => $value) {
            switch ($key) {
                case 'id_toko':
                case 'jenis':
                    $set[] = $key . ' = ' . (($value === null || (int) $value <= 0) ? 'NULL' : (string) (int) $value);
                    break;
                case 'connected':
                case 'is_primary':
                    $set[] = $key . ' = ' . (int) $value;
                    break;
                case 'nama':
                case 'session':
                case 'device':
                case 'status':
                case 'last_sync':
                case 'updated_at':
                    $set[] = $key . " = '" . addslashes((string) $value) . "'";
                    break;
            }
        }
        if (!$set) {
            return null;
        }
        return $this->db(0)->update(self::TABLE, implode(', ', $set), 'id = ' . (int) $id);
    }

    public function removeRow($id)
    {
        $this->ensureTable();
        return $this->db(0)->delete_where(self::TABLE, 'id = ' . (int) $id);
    }

    // -------------------------------------------------------------------- sync

    /** @return array<string,array<string,mixed>> sesi dari service, keyed by session id */
    public function remoteSessions($timeout = 12)
    {
        return $this->mapRemoteSessions($this->remoteSessionsRaw($timeout));
    }

    private function mapRemoteSessions($res)
    {
        $map = [];
        if (!empty($res['ok']) && !empty($res['data']['sessions']) && is_array($res['data']['sessions'])) {
            foreach ($res['data']['sessions'] as $s) {
                if (!is_array($s)) {
                    continue;
                }
                $id = $s['id'] ?? $s['session'] ?? $s['sessionId'] ?? '';
                if ($id !== '') {
                    $map[(string) $id] = $s;
                }
            }
        }
        return $map;
    }

    private function connectedFlag(array $s)
    {
        if (isset($s['connected']) && $s['connected'] === true) {
            return 1;
        }
        $state = strtolower((string) ($s['state'] ?? $s['status'] ?? ''));
        return in_array($state, ['open', 'connected'], true) ? 1 : 0;
    }

    /**
     * Tarik status/device semua sesi dari service dan simpan ke tabel lokal.
     * @return int jumlah baris yang punya sesi di service
     */
    public function syncStatuses($timeout = 12)
    {
        $this->ensureTable();
        $res = $this->remoteSessionsRaw($timeout);
        if (empty($res['ok'])) {
            return 0;
        }

        $rows = $this->listRows();
        $remote = $this->mapRemoteSessions($res);
        $now = date('Y-m-d H:i:s');
        $matched = 0;

        foreach ($rows as $r) {
            $sess = (string) $r['session'];
            if (isset($remote[$sess])) {
                $s = $remote[$sess];
                $this->updateRow((int) $r['id'], [
                    'device' => (string) ($s['device'] ?? $s['phone'] ?? ''),
                    'status' => (string) ($s['state'] ?? $s['status'] ?? ''),
                    'connected' => $this->connectedFlag($s),
                    'last_sync' => $now,
                    'updated_at' => $now,
                ]);
                $matched++;
            } else {
                $this->updateRow((int) $r['id'], [
                    'status' => 'NOT_SYNCED',
                    'connected' => 0,
                    'last_sync' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        return $matched;
    }

    /**
     * Sinkron otomatis bila status lokal sudah lebih lama dari $maxAge detik.
     * Memakai timeout pendek agar tidak memperlambat request pemanggil.
     */
    public function maybeSyncStatuses($maxAge = 60, $timeout = 2)
    {
        $this->ensureTable();
        $last = $this->db(0)->scalar("SELECT MAX(last_sync) FROM " . self::TABLE);
        if (!empty($last) && (time() - strtotime((string) $last)) < (int) $maxAge) {
            return false;
        }

        $this->syncStatuses($timeout);
        return true;
    }

    /** Buat/aktifkan satu sesi di service lalu sinkron status. */
    public function syncOne($id)
    {
        $row = $this->findId($id);
        if (!$row) {
            return ['ok' => false, 'reason' => 'Sesi tidak ditemukan'];
        }

        $create = $this->createSession($row['session']);
        $this->syncStatuses();
        $fresh = $this->findId($id);

        return [
            'ok' => !empty($create['ok']),
            'reason' => !empty($create['ok']) ? '' : ($create['error'] ?? 'Gagal sync ke server'),
            'row' => $fresh,
        ];
    }

    /** Buat/aktifkan semua sesi di service lalu sinkron status. */
    public function syncAll()
    {
        $rows = $this->listRows();
        $failed = 0;
        foreach ($rows as $r) {
            $res = $this->createSession($r['session']);
            if (empty($res['ok'])) {
                $failed++;
            }
        }
        $matched = $this->syncStatuses();

        return ['ok' => true, 'count' => count($rows), 'matched' => $matched, 'failed' => $failed];
    }
}
