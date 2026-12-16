<?php

require 'app/Config/PV.php';
require_once 'app/Menu.php';

class Controller extends PV
{
    public $userData;
    public $dToko;
    public $v_viewer, $v_content, $v_load;

    private $bootstrapped = false;
    private $sessionCache = [];

    private static $sessionMap = [
        'dDvs' => 'data_divisi',
        'dDvs_all' => 'data_divisi_all',
        'dDetailGroup' => 'detail_group',
        'dDetailItem' => 'detail_item',
        'dDetailItem_1' => 'detail_item_1',
        'dDetailItemVarian_1' => 'detail_item_varian_1',
        'dSPK' => 'spk_divisi',
        'dUser' => 'data_user',
        'dPelanggan' => 'data_pelanggan',
        'dPelangganAll' => 'data_pelanggan_all',
        'dKaryawan_cs' => 'karyawan_cs',
        'dKaryawan_pro' => 'karyawan_pro',
        'dKaryawan_driver' => 'karyawan_driver',
        'dKaryawanAll' => 'karyawan_all',
        'dKaryawanAll_cs' => 'karyawan_all_cs',
        'dKaryawanAll_driver' => 'karyawan_all_driver',
    ];

    public function view($file, $data = [])
    {
        require_once "app/Views/" . $file . ".php";
    }

    public function model($file)
    {
        require_once "app/Models/" . $file . ".php";
        return new $file();
    }

    public function session_cek()
    {
        $this->cek_cookie();
        if (isset($_SESSION['login_orins'])) {
            if ($_SESSION['login_orins'] == False) {
                $this->logout();
            }
        } else {
            header("location: " . PV::BASE_URL . "Login");
        }
    }

    /**
     * Muat konteks minimal (user + toko) — cukup untuk layout & mayoritas endpoint ringan.
     */
    public function dataBootstrap()
    {
        if ($this->bootstrapped) {
            return;
        }

        if (!isset($_SESSION['login_orins']) || $_SESSION['login_orins'] != true) {
            return;
        }

        $this->userData = $_SESSION['user_data'];
        $this->dToko = $_SESSION['data_toko'];

        foreach ($this->dToko as $dt) {
            if ($dt['id_toko'] == $this->userData['id_toko']) {
                $this->userData['nama_toko'] = $dt['nama_toko'];
                $this->userData['aff_id'] = $dt['aff_id'];
                $this->userData['sub_nama'] = $dt['sub_nama'];
                $this->userData['alamat'] = $dt['alamat'];
                $this->userData['color'] = $dt['color'];
            }
        }

        $this->bootstrapped = true;
    }

    /**
     * Muat semua bucket session ke cache (setara perilaku data_order lama).
     */
    public function data_order()
    {
        $this->dataBootstrap();

        foreach (self::$sessionMap as $prop => $sessionKey) {
            $this->sessionCache[$prop] = $_SESSION[$sessionKey] ?? [];
        }
    }

    private function loadSessionBucket($name)
    {
        if (!array_key_exists($name, self::$sessionMap)) {
            return null;
        }

        if (!array_key_exists($name, $this->sessionCache)) {
            $this->dataBootstrap();
            $sessionKey = self::$sessionMap[$name];
            $this->sessionCache[$name] = $_SESSION[$sessionKey] ?? [];
        }

        return $this->sessionCache[$name];
    }

    private function resetSessionCache()
    {
        $this->sessionCache = [];
        $this->bootstrapped = false;
        $this->userData = null;
        $this->dToko = null;
    }

    public function __get($name)
    {
        if ($name === 'userData' || $name === 'dToko') {
            $this->dataBootstrap();
            return $this->$name;
        }

        if (isset(self::$sessionMap[$name])) {
            return $this->loadSessionBucket($name);
        }

        return null;
    }

    public function __isset($name)
    {
        if ($name === 'userData' || $name === 'dToko') {
            $this->dataBootstrap();
            return isset($this->$name);
        }

        if (isset(self::$sessionMap[$name])) {
            $value = $this->loadSessionBucket($name);
            return is_array($value) ? count($value) > 0 : isset($value);
        }

        return false;
    }

    public function dataSynchrone()
    {
        $where = "id_user = '" . $this->userData["id_user"] . "'";

        unset($_SESSION['user_data']);
        $_SESSION['user_data'] = $this->db(0)->get_where_row('user', $where);

        $whereToko = "(id_toko = " . $this->userData['id_toko'] . " OR id_toko = 0)";
        $_SESSION['data_toko'] = $this->db(0)->get('toko', 'id_toko');
        $_SESSION['data_divisi'] = $this->db(0)->get_where('divisi', "id_toko LIKE '%|" . $this->userData['id_toko'] . "|%'", "id_divisi");
        $_SESSION['data_divisi_all'] = $this->db(0)->get('divisi', 'id_divisi');
        $_SESSION['spk_divisi'] = $this->db(0)->get('spk_dvs', 'id_spk_dvs');
        $_SESSION['detail_group'] = $this->db(0)->get('detail_group', 'id_index');
        $_SESSION['detail_item'] = $this->db(0)->get('detail_item', "id_detail_item");
        $_SESSION['detail_item_1'] = $this->db(0)->get_where('detail_item', "freq > -1 ORDER BY freq DESC", "id_detail_group", 1);
        $_SESSION['detail_item_varian_1'] = $this->db(0)->get('detail_item_varian', "id_detail_item", "1");
        $_SESSION['data_user'] = $this->db(0)->get_where('user', $whereToko);

        $wherePel = $whereToko . " AND en = 1 ORDER BY freq DESC";
        $_SESSION['data_pelanggan'] = $this->db(0)->get_where('pelanggan', $wherePel, 'id_pelanggan');

        $wherePelAll = "en = 1 ORDER BY freq DESC";
        $_SESSION['data_pelanggan_all'] = $this->db(0)->get_where('pelanggan', $wherePelAll, 'id_pelanggan');

        $_SESSION['karyawan_cs'] = $this->db(0)->get_where('karyawan', $whereToko . " AND en = 1 ORDER BY freq_cs DESC", "id_karyawan");
        $_SESSION['karyawan_pro'] = $this->db(0)->get_where('karyawan', $whereToko . " AND en = 1 ORDER BY freq_pro DESC", "id_karyawan");
        $_SESSION['karyawan_driver'] = $this->db(0)->get_where('karyawan', $whereToko . " AND en = 1 ORDER BY freq_driver DESC", "id_karyawan");

        $_SESSION['karyawan_all'] = $this->db(0)->get_where('karyawan', "en >= 0 ORDER BY freq_cs DESC", "id_karyawan");
        $_SESSION['karyawan_all_cs'] = $this->db(0)->get_where('karyawan', "en = 1 ORDER BY freq_cs DESC", "id_karyawan");
        $_SESSION['karyawan_all_driver'] = $this->db(0)->get_where('karyawan', "en = 1 ORDER BY freq_driver DESC", "id_karyawan");

        $this->resetSessionCache();
    }

    public function logout()
    {
        session_start();
        session_unset();
        session_destroy();
        header('Location: ' . PV::BASE_URL . "Login");
    }

    function cek_cookie()
    {
        if (isset($_COOKIE["ORINSESSID"])) {
            $cookie_value = $this->model("Enc")->dec_2($_COOKIE["ORINSESSID"]);
            $user_data = unserialize($cookie_value);

            if (isset($user_data['user']) && isset($user_data['device'])) {
                $device = $_SERVER['HTTP_USER_AGENT'];
                if ($user_data['device'] == $device) {
                    $this->set_login($user_data);
                }
            }
        }
    }

    /**
     * Status toko: true = aktif (en != 0 / tidak di-set), false = nonaktif (en = 0).
     */
    public function toko_aktif($id_toko)
    {
        $id_toko = (int) $id_toko;
        if ($id_toko <= 0) {
            return true;
        }

        $row = $this->db(0)->get_where_row('toko', "id_toko = " . $id_toko);
        if (!is_array($row) || !isset($row['en'])) {
            return true;
        }

        return ((int) $row['en']) !== 0;
    }

    function set_login($userData = [])
    {
        //LOGIN
        $where = "id_user = " . (int) ($userData['id_user'] ?? 0);
        $userData = $this->db(0)->get_where_row('user', $where);

        if (!is_array($userData) || empty($userData['id_user'])) {
            return false;
        }

        // Toko nonaktif (en = 0) -> user toko tsb tidak boleh login. Master dikecualikan.
        if ((int) $userData['user_tipe'] !== 0 && !$this->toko_aktif($userData['id_toko'] ?? 0)) {
            return false;
        }

        $_SESSION['login_orins'] = TRUE;
        $_SESSION['user_data'] = $userData;
        $this->userData = $_SESSION['user_data'];
        $this->dataSynchrone();
        return true;
    }

    /**
     * Pemilik ref menurut tabel ref, atau (bila id_toko kosong/legacy)
     * diturunkan dari baris order_data / master_mutasi pertama.
     * 0 = ref belum punya jejak sama sekali.
     */
    public function refOwner($ref)
    {
        $ref = trim((string) $ref);
        if ($ref === '') {
            return 0;
        }
        $r = addslashes($ref);

        $row = $this->db(0)->get_where_row('ref', "ref = '" . $r . "'");
        if (is_array($row) && !empty($row['ref']) && (int) $row['id_toko'] > 0) {
            return (int) $row['id_toko'];
        }

        $od = $this->db(0)->get_where_row('order_data', "ref = '" . $r . "' ORDER BY id_order_data ASC");
        if (is_array($od) && !empty($od['ref']) && (int) $od['id_toko'] > 0) {
            return (int) $od['id_toko'];
        }

        $mm = $this->db(0)->get_where_row('master_mutasi', "ref = '" . $r . "' ORDER BY id ASC");
        if (is_array($mm) && !empty($mm['ref']) && (int) $mm['id_sumber'] > 0) {
            return (int) $mm['id_sumber'];
        }

        return 0;
    }

    /** True bila ref punya item yang dialihkan (afiliasi) ke toko $idToko. */
    public function refHasAfiliasi($ref, $idToko)
    {
        $r = addslashes(trim((string) $ref));
        if ($r === '') {
            return false;
        }
        $row = $this->db(0)->get_where_row('order_data', "ref = '" . $r . "' AND id_afiliasi = " . (int) $idToko . " AND cancel = 0");
        return is_array($row) && !empty($row['ref']);
    }

    /**
     * Gerbang otorisasi ref.
     * - ref milik toko login            -> true
     * - $allowAfiliasi dan ada item
     *   afiliasi milik toko login       -> true (mode baca/terima saja)
     * - ref belum punya jejak (baru)    -> true (pemilik ditetapkan saat proses)
     * - selain itu                      -> false + catat Log
     */
    public function assertRefOwner($ref, $allowAfiliasi = false)
    {
        $ref = trim((string) $ref);
        if ($ref === '') {
            return false;
        }

        $myToko = (int) ($this->userData['id_toko'] ?? 0);
        $owner = $this->refOwner($ref);

        if ($owner === 0 || $owner === $myToko) {
            return true;
        }
        if ($allowAfiliasi && $this->refHasAfiliasi($ref, $myToko)) {
            return true;
        }

        $this->model('Log')->write(
            ($this->userData['user'] ?? '-') . " REF_OWNER_DENIED ref=" . $ref
                . " owner=" . $owner . " toko=" . $myToko
        );
        return false;
    }

    /**
     * Normalisasi Serial Number: buang TAB/karakter kontrol dan spasi di ujung,
     * tanpa mengubah format internal SN (spasi di tengah dipertahankan).
     */
    public function cleanSn($value)
    {
        $v = preg_replace('/[\x00-\x1F\x7F]+/u', '', (string) $value);
        return $v === null ? '' : trim($v);
    }

    /**
     * Item order yang sudah dikonfirmasi/diterima toko afiliasi tidak boleh
     * diubah lagi (harga, qty, diskon, catatan, hapus). Ref-nya sendiri tetap
     * bisa diedit: item lain dan penambahan item baru tidak terkunci.
     */
    public function orderRowAffLocked($row)
    {
        if (!is_array($row)) {
            return false;
        }
        return (int) ($row['id_afiliasi'] ?? 0) !== 0
            && (int) ($row['id_user_afiliasi'] ?? 0) !== 0
            && (int) ($row['cancel'] ?? 0) === 0;
    }

    /** Guard endpoint edit item: hentikan request bila item terkunci afiliasi. */
    public function assertOrderRowEditable($id_order_data)
    {
        $id = (int) $id_order_data;
        if ($id <= 0) {
            return;
        }
        $row = $this->db(0)->get_where_row('order_data', 'id_order_data = ' . $id);
        if ($this->orderRowAffLocked($row)) {
            echo 'ITEM_AFILIASI_TERKUNCI';
            exit();
        }
    }

    /**
     * Status afiliasi sebuah ref.
     * has = ada item afiliasi, confirmed = sudah ada id_user_afiliasi (diterima
     * toko afiliasi), pending = masih menunggu konfirmasi afiliasi.
     */
    public function refAffiliateInfo($ref)
    {
        $info = ['has' => false, 'confirmed' => false, 'pending' => false];
        $r = addslashes(trim((string) $ref));
        if ($r === '') {
            return $info;
        }

        $rows = $this->db(0)->get_where('order_data', "ref = '" . $r . "' AND id_afiliasi <> 0");
        if (!is_array($rows)) {
            return $info;
        }

        foreach ($rows as $row) {
            if ((int) ($row['cancel'] ?? 0) === 1) {
                continue;
            }
            $info['has'] = true;
            if ((int) ($row['id_user_afiliasi'] ?? 0) !== 0) {
                $info['confirmed'] = true;
            }
        }
        $info['pending'] = $info['has'] && !$info['confirmed'];
        return $info;
    }

    /** User pembuat order/ref terakhir (0 bila tidak diketahui). */
    public function refCreator($ref)
    {
        $r = addslashes(trim((string) $ref));
        if ($r === '') {
            return 0;
        }

        $row = $this->db(0)->get_where_row('order_data', "ref = '" . $r . "' AND cancel = 0 ORDER BY id_order_data DESC");
        if (is_array($row) && !empty($row['ref']) && (int) $row['id_user'] > 0) {
            return (int) $row['id_user'];
        }

        $mm = $this->db(0)->get_where_row('master_mutasi', "ref = '" . $r . "' ORDER BY id DESC");
        if (is_array($mm) && !empty($mm['ref']) && (int) $mm['user_id'] > 0) {
            return (int) $mm['user_id'];
        }

        return 0;
    }

    public function db($db = 0)
    {
        return DB::getInstance($db);
    }

    public function data($file)
    {
        require_once "app/Data/" . $file . ".php";
        return new $file();
    }

    function valid_number($number)
    {
        if (!is_numeric($number)) {
            $number = preg_replace('/[^0-9]/', '', $number);
        }

        if (substr($number, 0, 1) == '8') {
            if (strlen($number) >= 7 && strlen($number) <= 14) {
                $fix_number = "0" . $number;
                return $fix_number;
            } else {
                return false;
            }
        } else if (substr($number, 0, 2) == '08') {
            if (strlen($number) >= 8 && strlen($number) <= 15) {
                return $number;
            } else {
                return false;
            }
        } else if (substr($number, 0, 3) == '628') {
            if (strlen($number) >= 9 && strlen($number) <= 16) {
                $fix_number = "0" . substr($number, 2);
                return $fix_number;
            } else {
                return false;
            }
        } else if (substr($number, 0, 4) == '+628') {
            if (strlen($number) >= 10 && strlen($number) <= 17) {
                $fix_number = "0" . substr($number, 3);
                return $fix_number;
            } else {
                return false;
            }
        } else {
            return false;
        }
    }

    function getStringBetween($string, $startChar, $endChar)
    {
        $startIndex = strpos($string, $startChar);
        if ($startIndex === false) {
            return ''; // Start character not found
        }

        $startIndex += strlen($startChar); // Move past the start character

        $endIndex = strpos($string, $endChar, $startIndex);
        if ($endIndex === false) {
            return ''; // End character not found after the start
        }

        $length = $endIndex - $startIndex;
        return substr($string, $startIndex, $length);
    }

    protected function intParam($value, $default = 0)
    {
        if ($value === null || $value === '' || $value === false) {
            return $default;
        }
        if (is_string($value) && !is_numeric($value)) {
            return $default;
        }

        return (int)$value;
    }
}
