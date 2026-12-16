<?php

class Drive extends Controller
{
    private static $tableEnsured = false;

    public function ensureTable()
    {
        if (self::$tableEnsured) {
            return;
        }
        $this->db(0)->query("CREATE TABLE IF NOT EXISTS toko_drive (
            id_toko INT(11) NOT NULL,
            syncthing_url VARCHAR(255) NOT NULL DEFAULT '',
            syncthing_api_key VARCHAR(255) NOT NULL DEFAULT '',
            update_time DATETIME NULL,
            PRIMARY KEY (id_toko)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        self::$tableEnsured = true;
    }

    public function getSettings($id_toko = 0)
    {
        $this->ensureTable();
        if ($id_toko == 0) {
            return $this->db(0)->get('toko_drive', 'id_toko');
        }
        return $this->db(0)->get_where('toko_drive', "id_toko = " . (int)$id_toko, 'id_toko');
    }

    public function save($id_toko, $url, $key)
    {
        $this->ensureTable();
        $id_toko = (int)$id_toko;
        $url = addslashes(trim((string)$url));
        $key = addslashes(trim((string)$key));
        $now = date("Y-m-d H:i:s");

        $exists = $this->db(0)->count_where('toko_drive', "id_toko = " . $id_toko);
        if (!is_numeric($exists)) {
            return ['errno' => 1, 'error' => 'Gagal membaca data drive'];
        }

        if ((int)$exists == 0) {
            return $this->db(0)->insertCols(
                'toko_drive',
                'id_toko, syncthing_url, syncthing_api_key, update_time',
                $id_toko . ", '" . $url . "', '" . $key . "', '" . $now . "'"
            );
        }

        $set = "syncthing_url = '" . $url . "', syncthing_api_key = '" . $key . "', update_time = '" . $now . "'";
        return $this->db(0)->update('toko_drive', $set, "id_toko = " . $id_toko);
    }

    /**
     * Panggil REST API Syncthing. URL base + path, header X-API-Key.
     */
    public function fetch($baseUrl, $apiKey, $path, $timeout = 6)
    {
        $baseUrl = rtrim(trim((string)$baseUrl), '/');
        if ($baseUrl === '') {
            return ['ok' => false, 'code' => 0, 'error' => 'URL Syncthing kosong'];
        }

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $baseUrl . $path,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => $timeout,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_HTTPHEADER => ['X-API-Key: ' . $apiKey],
        ]);

        $response = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            return ['ok' => false, 'code' => 0, 'error' => $error ?: 'Tidak dapat terhubung ke Syncthing'];
        }

        $data = json_decode($response, true);
        $ok = ($code >= 200 && $code < 300);
        if (!$ok && $code == 403) {
            $error = 'API key salah / ditolak';
        }

        return [
            'ok' => $ok,
            'code' => $code,
            'data' => $data,
            'raw' => $response,
            'error' => $ok ? '' : ($error ?: 'HTTP ' . $code),
        ];
    }

    /**
     * Tes koneksi dari server ke Syncthing (berguna sebelum menyimpan setting).
     */
    public function test($baseUrl, $apiKey, $timeout = 6)
    {
        $res = $this->fetch($baseUrl, $apiKey, '/rest/system/status', $timeout);
        if (!$res['ok']) {
            return ['ok' => false, 'message' => $res['error']];
        }

        $ver = $this->fetch($baseUrl, $apiKey, '/rest/system/version', $timeout);
        return [
            'ok' => true,
            'message' => 'Terhubung',
            'version' => (string)($ver['data']['version'] ?? ''),
            'myID' => (string)($res['data']['myID'] ?? ''),
        ];
    }
}
