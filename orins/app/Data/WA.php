<?php

/**
 * Pengiriman WhatsApp ORINS.
 * Dialihkan dari Fonnte ke service "md_waserver" (multi-device, waserv).
 *
 * Pemilihan nomor pengirim (per toko per jenis):
 *   - idToko > 0: HANYA sesi milik toko itu ((toko, jenis) → primary → sesi
 *     lain di toko yang sama). Bila semua sesi toko offline, pengiriman GAGAL
 *     dan dicatat di log — tidak pernah meminjam nomor toko lain.
 *   - idToko = 0 (master/pusat tanpa toko): baru memakai sesi default global.
 *
 * Khusus order afiliasi (send_wa_afiliasi): prioritas sesi Rekanan (2) toko
 * asal → sesi lain toko asal; toko tanpa sesi tidak memakai nomor toko lain.
 *
 * Setiap pengiriman dicatat ke logs/<tanggal>/wa.log: aturan pemilihan sesi,
 * sesi terpilih, target, dan status HTTP + respons service.
 *
 * Parameter $token (token Fonnte lama) tidak dipakai lagi, dipertahankan
 * agar pemanggil lama tidak perlu diubah.
 */
class WA extends Controller
{
    /**
     * md_waserver sudah dimatikan — semua pengiriman WhatsApp dilewati tanpa
     * menghubungi service (tidak ada HTTP/timout yang membebani server).
     * Ubah ke false bila layanan WhatsApp dipakai lagi.
     */
    private const WA_DIMATIKAN = true;

    private function waMati()
    {
        return self::WA_DIMATIKAN
            ? ['status' => true, 'skipped' => true, 'error' => '', 'session' => '', 'data' => null]
            : null;
    }

    function send_wa($token, $target, $text, $group = 0, $idToko = null, $jenis = null)
    {
        if (self::WA_DIMATIKAN) {
            return $this->waMati();
        }

        $waserv = $this->model('Waserv');

        if ($idToko === null) {
            // WA tidak punya constructor yang menjalankan dataBootstrap(), dan
            // $userData adalah properti publik sehingga magic __get tidak memicu
            // bootstrap otomatis. Bootstrap eksplisit agar id_toko user terisi.
            $this->dataBootstrap();
            $user = $this->userData;
            $idToko = (is_array($user) && isset($user['id_toko'])) ? (int) $user['id_toko'] : 0;
        }
        $idToko = (int) $idToko;
        $jenis = ($jenis === null) ? 0 : (int) $jenis;

        list($ordered, $rules) = $this->candidates($waserv, $idToko, $jenis);

        $sessions = $this->connectedOnly($waserv, $ordered);
        $this->logWa('send_wa idToko=' . $idToko . ' jenis=' . $jenis . ' target=' . $target . ' candidates=' . implode(',', $sessions));
        return $this->deliver($waserv, $sessions, $target, $text, $idToko, $rules);
    }

    /**
     * Kirim WA memakai HANYA sesi dari PV::WASERV_SESSION (tanpa fallback sesi
     * toko / sesi tersambung lain). Bila PV::WASERV_SESSION kosong, pengiriman
     * dibatalkan. Dipakai untuk notifikasi "Minta Antar" (Stok Transfer) agar
     * selalu lewat satu nomor tetap.
     */
    function send_wa_pv($target, $text)
    {
        if (self::WA_DIMATIKAN) {
            return $this->waMati();
        }

        $waserv = $this->model('Waserv');

        $session = '';
        if (defined('PV::WASERV_SESSION')) {
            $session = strtolower(trim((string) PV::WASERV_SESSION));
        }

        $this->logWa('send_wa_pv session=' . ($session !== '' ? $session : '-') . ' target=' . $target);

        if ($session === '') {
            $this->logWa('send_wa_pv SKIP: PV::WASERV_SESSION kosong (target=' . $target . ')');
            return [
                'status' => false,
                'error' => 'PV::WASERV_SESSION belum diatur.',
                'session' => '',
            ];
        }

        return $this->deliver($waserv, [$session], $target, $text, 0);
    }

    /**
     * Notifikasi WhatsApp untuk order afiliasi (toko user sebagai afiliasi).
     * Prioritas nomor pengirim: sesi jenis Rekanan (2) → sesi jenis lain milik
     * toko yang sama → sesi default global (env).
     */
    function send_wa_afiliasi($target, $text, $idToko = null)
    {
        if (self::WA_DIMATIKAN) {
            return $this->waMati();
        }

        $waserv = $this->model('Waserv');

        if ($idToko === null) {
            $this->dataBootstrap();
            $user = $this->userData;
            $idToko = (is_array($user) && isset($user['id_toko'])) ? (int) $user['id_toko'] : 0;
        }
        $idToko = (int) $idToko;

        list($ordered, $rules) = $this->candidatesAfiliasi($waserv, $idToko);

        $sessions = $this->connectedOnly($waserv, $ordered);
        $this->logWa('send_wa_afiliasi idToko=' . $idToko . ' target=' . $target . ' candidates=' . implode(',', $sessions));
        return $this->deliver($waserv, $sessions, $target, $text, $idToko, $rules);
    }

    /** Kandidat sesi untuk notifikasi afiliasi: hanya sesi milik toko asal. */
    public function candidatesAfiliasi($waserv, $idToko)
    {
        $idToko = (int) $idToko;
        $ordered = [];
        $rules = [];
        $add = function ($session, $rule) use (&$ordered, &$rules) {
            $session = strtolower(trim((string) $session));
            if ($session !== '' && !in_array($session, $ordered, true)) {
                $ordered[] = $session;
                $rules[$session] = $rule;
            }
        };

        if ($idToko > 0) {
            $add($waserv->sessionForTokoJenis($idToko, 2), 'rekanan(2)');
            foreach ($waserv->listByToko($idToko) as $row) {
                $add($row['session'] ?? '', 'toko-sesi');
            }
            return [$ordered, $rules];
        }

        $add($waserv->defaultSession(), 'env/default');
        foreach ($waserv->connectedSessions() as $sess => $row) {
            $add($sess, 'connected');
        }
        return [$ordered, $rules];
    }

    /**
     * Susun kandidat sesi pengirim. Bila toko punya sesi sendiri (baris di
     * tabel md_waserver), HANYA sesi toko itu yang dipakai — tidak jatuh ke
     * nomor toko lain saat sesinya sedang offline, supaya notifikasi customer
     * tidak terkirim dari nomor milik toko lain.
     */
    public function candidates($waserv, $idToko, $jenis)
    {
        $idToko = (int) $idToko;
        $jenis = (int) $jenis;

        $ordered = [];
        $rules = [];
        $add = function ($session, $rule) use (&$ordered, &$rules) {
            $session = strtolower(trim((string) $session));
            if ($session !== '' && !in_array($session, $ordered, true)) {
                $ordered[] = $session;
                $rules[$session] = $rule;
            }
        };

        if ($idToko > 0) {
            if ($jenis > 0) {
                $add($waserv->sessionForTokoJenis($idToko, $jenis), 'toko+jenis(' . $jenis . ')');
            }
            $add($waserv->primarySession($idToko), 'primary');
            $add($waserv->sessionForToko($idToko), 'toko-any');
            foreach ($waserv->listByToko($idToko) as $row) {
                $add($row['session'] ?? '', 'toko-sesi');
            }
            return [$ordered, $rules];
        }

        $add($waserv->defaultSession(), 'env/default');
        foreach ($waserv->connectedSessions() as $sess => $row) {
            $add($sess, 'connected');
        }

        return [$ordered, $rules];
    }

    /**
     * Buang sesi yang tidak terhubung. Jika tidak ada satu pun yang terhubung,
     * kembalikan urutan asli agar pengiriman tetap dicoba.
     */
    private function connectedOnly($waserv, array $ordered)
    {
        $waserv->maybeSyncStatuses();
        $connected = $waserv->connectedSessions();
        $filtered = [];
        foreach ($ordered as $session) {
            if (isset($connected[$session])) {
                $filtered[] = $session;
            }
        }
        return empty($filtered) ? $ordered : $filtered;
    }

    /** Kirim via sesi kandidat berurutan + logging status, fallback saat gagal. */
    private function deliver($waserv, array $sessions, $target, $text, $idToko, array $rules = [])
    {
        if (empty($sessions)) {
            $this->logWa('send SKIP: tidak ada sesi (idToko=' . $idToko . ', target=' . $target . ')');
            return [
                'status' => false,
                'error' => 'Tidak ada sesi WhatsApp' . ($idToko > 0 ? ' untuk toko ini' : '') . '.',
            ];
        }

        $last = [
            'status' => false,
            'code' => 0,
            'error' => 'send failed',
            'session' => '',
            'data' => null,
        ];

        foreach ($sessions as $session) {
            $res = $waserv->send($session, $target, $text);
            $ok = !empty($res['ok']) && !empty($res['data']['status']);
            $detail = (isset($res['data']) && is_array($res['data'])) ? json_encode($res['data']) : '';
            $rule = $rules[$session] ?? '';

            $this->logWa('send session=' . $session . ' rule=' . ($rule !== '' ? $rule : '-') . ' target=' . $target
                . ' http=' . ($res['code'] ?? 0)
                . ' ok=' . ($ok ? '1' : '0')
                . ' error=' . ($res['error'] ?? '-')
                . ' data=' . $detail);

            $last = [
                'status' => $ok,
                'code' => $res['code'] ?? 0,
                'error' => $ok ? 0 : ($res['error'] ?? ($res['data']['reason'] ?? 'send failed')),
                'session' => $session,
                'data' => $res['data'] ?? null,
            ];

            if ($ok) {
                return $last;
            }
        }

        return $last;
    }

    private function logWa($msg)
    {
        $this->model('Log')->write($msg, 'wa');
    }
}
