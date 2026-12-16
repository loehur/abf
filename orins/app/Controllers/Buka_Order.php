<?php

class Buka_Order extends Controller
{
   public function __construct()
   {
      $this->session_cek();
      $this->dataBootstrap();

      if (!in_array($this->userData['user_tipe'], PV::PRIV[3])) {
         $this->model('Log')->write($this->userData['user'] . " Force Logout. Hacker!");
         $this->logout();
      }

      $this->v_content = __CLASS__ . "/content";
      $this->v_viewer = "Layouts/viewer";
   }

   /**
    * Data blokir order jika Cloud Hosting overdue.
    * Hanya membaca tabel lokal md_cloud_hosting (tanpa call endpoint invoice).
    */
   private function cloudBlockData()
   {
      $model = $this->model('CloudHosting');
      $row = $model->overdueSnapshot();
      if (!$row) {
         return null;
      }

      return [
         'cloud' => $row,
         'can_view_cloud' => $model->canView($this->userData['user_tipe']),
      ];
   }

   // Constants for customer types
   const CUSTOMER_TYPE_UMUM = 1;
   const CUSTOMER_TYPE_REKANAN = 2;
   const CUSTOMER_TYPE_ONLINE = 3;
   const CUSTOMER_TYPE_STOK = 100;

   /**
    * True jika ada divisi SPK yang sudah selesai tahap 1 (status) atau tahap 2 / CM (cm_status) di spk_dvs
    */
   private function spk_qty_locked($spk_dvs_raw)
   {
      if (strlen($spk_dvs_raw ?? '') <= 1) {
         return false;
      }
      $spk = @unserialize($spk_dvs_raw);
      if (!is_array($spk)) {
         return false;
      }
      foreach ($spk as $dv) {
         if (isset($dv['status']) && (int)$dv['status'] === 1) {
            return true;
         }
         if (isset($dv['cm_status']) && (int)$dv['cm_status'] === 1) {
            return true;
         }
      }
      return false;
   }

   /**
    * True jika baris order sudah "mulai" sehingga qty tidak boleh diakumulasi lagi:
    * ada divisi SPK yang terceklist (status/cm_status) ATAU sudah ada tahapan SPK Bertahap.
    */
   private function order_line_started($row)
   {
      if ($this->spk_qty_locked($row['spk_dvs'] ?? '')) {
         return true;
      }
      $id = (int) ($row['id_order_data'] ?? 0);
      if ($id <= 0) {
         return false;
      }
      return (int) $this->db(0)->count_where('spk_bertahap', 'id_order_data = ' . $id) > 0;
   }

   /**
    * True bila ADA satu item produk dalam sebuah paket (paket_group) yang sudah
    * "mulai" (SPK terceklist atau ada SPK bertahap). Bila true, maka SELURUH item
    * dalam paket tersebut tidak boleh diakumulasi qty-nya.
    */
   private function paket_group_started($paket_group)
   {
      $paket_group = trim((string) $paket_group);
      if ($paket_group === '') {
         return false;
      }
      $items = $this->db(0)->get_cols_where(
         'order_data',
         'id_order_data, spk_dvs',
         "paket_group = '" . addslashes($paket_group) . "' AND cancel = 0",
         1
      );
      if (!is_array($items) || count($items) === 0) {
         return false;
      }
      $ids = [];
      foreach ($items as $it) {
         if ($this->spk_qty_locked($it['spk_dvs'] ?? '')) {
            return true;
         }
         $oid = (int) ($it['id_order_data'] ?? 0);
         if ($oid > 0) {
            $ids[] = $oid;
         }
      }
      if (count($ids) > 0) {
         if ((int) $this->db(0)->count_where('spk_bertahap', 'id_order_data IN (' . implode(',', $ids) . ')') > 0) {
            return true;
         }
      }
      return false;
   }

   /** @var bool Idempotency sudah di-claim di request ini (untuk loop add_paket) */
   private $orderAddIdempotencyHandled = false;

   /** @var string|null Request ID untuk forensik cart debug */
   private $cartReqId = null;

   /** @var string Sumber write: http | paket */
   private $cartLogSrc = 'http';

   /** Jendela dedupe konten (detik) — hanya untuk double-POST teknis, bukan klik ulang sengaja */
   private const CART_CONTENT_DEDUPE_SEC = 1;

   private function cartLog($msg)
   {
      if ($this->cartReqId === null) {
         $this->cartReqId = substr(md5(uniqid((string) mt_rand(), true)), 0, 8);
      }
      $ms = (int) ((microtime(true) - floor(microtime(true))) * 1000);
      $line = 'rid=' . $this->cartReqId
         . ' t=' . date('H:i:s') . '.' . sprintf('%03d', $ms)
         . ' u=' . (int) $this->userData['id_user']
         . ' toko=' . (int) $this->userData['id_toko']
         . ' src=' . $this->cartLogSrc
         . ' ' . $msg;
      $this->model('Log')->write($line, 'cartdebug');
   }

   private function cartPayloadSummary()
   {
      $show = ['id', 'qty_paket', 'id_produk', 'jumlah', 'note', 'kode', 'qty', 'sds', 'sn', 'id_paket'];
      $out = [];
      foreach ($show as $k) {
         if (isset($_POST[$k])) {
            $out[] = $k . '=' . substr(preg_replace('/\s+/', ' ', (string) $_POST[$k]), 0, 40);
         }
      }
      $out[] = 'nkeys=' . count($_POST);
      $out[] = 'key=' . substr((string) ($_POST['idempotency_key'] ?? 'NOKEY'), 0, 12);
      foreach (['dbg_page', 'dbg_calls', 'dbg_sent', 'dbg_reload', 'dbg_handlers'] as $d) {
         if (isset($_POST[$d])) {
            $out[] = substr($d, 4) . '=' . (int) $_POST[$d];
         }
      }
      return implode(' ', $out);
   }

   /**
    * Dedupe berdasarkan isi request (bukan UUID).
    * Request dobel teknis sering bawa idempotency_key berbeda → UUID dedupe gagal.
    * Return false = duplikat, caller harus echo 0 dan stop.
    */
   private function claimCartContentDedupe($endpoint, array $parts)
   {
      $uid = (int) $this->userData['id_user'];
      $fp = substr(md5($endpoint . '|' . implode('|', $parts)), 0, 24);
      $now = time();

      if (!isset($_SESSION['bo_add_content']) || !is_array($_SESSION['bo_add_content'])) {
         $_SESSION['bo_add_content'] = [];
      }
      if (!isset($_SESSION['bo_add_content'][$uid]) || !is_array($_SESSION['bo_add_content'][$uid])) {
         $_SESSION['bo_add_content'][$uid] = [];
      }

      foreach ($_SESSION['bo_add_content'][$uid] as $k => $ts) {
         if (!is_numeric($ts) || ($now - (int) $ts) > self::CART_CONTENT_DEDUPE_SEC) {
            unset($_SESSION['bo_add_content'][$uid][$k]);
         }
      }

      if (isset($_SESSION['bo_add_content'][$uid][$fp])) {
         $this->cartLog('CONTENT=REJECT ep=' . $endpoint . ' fp=' . $fp);
         return false;
      }

      $_SESSION['bo_add_content'][$uid][$fp] = $now;
      return true;
   }

   private function orderAddLockKey(array $parts)
   {
      return 'bo_' . (int) $this->userData['id_user'] . '_' . substr(md5(implode('|', $parts)), 0, 16);
   }

   private function acquireOrderAddLock(array $parts)
   {
      // timeout 0 = jangan antre. Request ganda yang menunggu lock
      // sebelumnya justru lanjut & merge qty (1 jadi 2/6).
      $key = addslashes($this->orderAddLockKey($parts));
      return (int) $this->db(0)->scalar("SELECT GET_LOCK('" . $key . "', 0)") === 1;
   }

   private function releaseOrderAddLock(array $parts)
   {
      $key = addslashes($this->orderAddLockKey($parts));
      $this->db(0)->scalar("SELECT RELEASE_LOCK('" . $key . "')");
   }

   /**
    * Claim idempotency key dari POST (1 intent submit = 1 efek).
    * Klik ulang sengaja memakai key baru → tetap boleh merge qty.
    * Request dobel teknis memakai key sama → ditolak (caller echo 0).
    */
   private function claimOrderAddIdempotency()
   {
      if ($this->orderAddIdempotencyHandled) {
         return true;
      }
      $this->orderAddIdempotencyHandled = true;

      $raw = trim((string) ($_POST['idempotency_key'] ?? ''));
      if ($raw === '') {
         // Fail-closed untuk endpoint cart: tanpa key anggap tidak aman di era double-POST
         $this->cartLog('IDEM=NOKEY');
         return false;
      }

      $key = substr(preg_replace('/[^a-zA-Z0-9_-]/', '', $raw), 0, 64);
      if ($key === '') {
         $this->cartLog('IDEM=BADKEY');
         return false;
      }

      $uid = (int) $this->userData['id_user'];
      if (!isset($_SESSION['bo_add_idem']) || !is_array($_SESSION['bo_add_idem'])) {
         $_SESSION['bo_add_idem'] = [];
      }
      if (!isset($_SESSION['bo_add_idem'][$uid]) || !is_array($_SESSION['bo_add_idem'][$uid])) {
         $_SESSION['bo_add_idem'][$uid] = [];
      }

      $now = time();
      foreach ($_SESSION['bo_add_idem'][$uid] as $k => $ts) {
         if (!is_numeric($ts) || ($now - (int) $ts) > 180) {
            unset($_SESSION['bo_add_idem'][$uid][$k]);
         }
      }

      if (isset($_SESSION['bo_add_idem'][$uid][$key])) {
         return false;
      }

      $_SESSION['bo_add_idem'][$uid][$key] = $now;
      return true;
   }

   private function findExistingOrderRow($ref, $produk_code, $paket_ref, $note, $paket_group = '')
   {
      $where = "ref = '" . addslashes($ref) . "'"
         . " AND id_user = " . (int) $this->userData['id_user']
         . " AND produk_code = '" . addslashes($produk_code) . "'"
         . " AND paket_ref = '" . addslashes($paket_ref) . "'"
         . " AND note = '" . addslashes($note) . "'"
         . " AND tuntas = 0 AND cancel = 0";
      // Item paket: merge hanya dalam paket_group yang sama.
      // add_paket selalu buat group baru → klik ulang = group baru (bukan numpuk qty di group lama).
      if ($paket_ref !== '') {
         $where .= " AND paket_group = '" . addslashes((string) $paket_group) . "'";
      }
      $where .= " ORDER BY id_order_data DESC";

      // Akumulasi qty hanya bila baris lama SPK-nya masih bersih (belum ada
      // divisi terceklist dan belum ada SPK Bertahap). Bila semua kandidat
      // sudah mulai -> null, agar add() membuat baris order_data baru.
      $rows = $this->db(0)->get_where('order_data', $where);
      if (!is_array($rows)) {
         return null;
      }
      foreach ($rows as $row) {
         if (empty($row['id_order_data'])) {
            continue;
         }
         $pg = (string) ($row['paket_group'] ?? '');
         $started = ($pg !== '') ? $this->paket_group_started($pg) : $this->order_line_started($row);
         if (!$started) {
            return $row;
         }
      }
      return null;
   }

   private function findExistingBarangRow($ref, $id_barang, $sn, $sds, $paket_ref, $paket_group = '')
   {
      $where = "ref = '" . addslashes($ref) . "'"
         . " AND user_id = " . (int) $this->userData['id_user']
         . " AND id_barang = " . (int) $id_barang
         . " AND sn = '" . addslashes($sn) . "'"
         . " AND sds = " . (int) $sds
         . " AND paket_ref = '" . addslashes($paket_ref) . "'"
         . " AND tuntas = 0 AND stat <> 2";
      if ($paket_ref !== '') {
         $where .= " AND paket_group = '" . addslashes((string) $paket_group) . "'";
         // Paket: bila ada item paket yang sudah mulai, jangan akumulasi qty.
         if ($this->paket_group_started($paket_group)) {
            return null;
         }
      }
      $where .= " ORDER BY id DESC";

      $row = $this->db(0)->get_where_row('master_mutasi', $where);
      if (!is_array($row) || empty($row['id'])) {
         return null;
      }
      return $row;
   }

   /**
    * Get cs_id and id_pelanggan from ref
    */
   private function getRefMetadata($ref)
   {
      $metadata = [
         'cs_id' => 0,
         'id_pelanggan' => 0
      ];

      if (empty($ref)) {
         return $metadata;
      }

      // Try order_data first
      $order_row = $this->db(0)->get_where_row('order_data', "ref = '" . $ref . "' AND cancel <> 1 AND id_penerima > 0 LIMIT 1");
      if (isset($order_row['id_penerima']) && $order_row['id_penerima'] > 0) {
         $metadata['cs_id'] = $order_row['id_penerima'];
      }
      if (isset($order_row['id_pelanggan']) && $order_row['id_pelanggan'] > 0) {
         $metadata['id_pelanggan'] = $order_row['id_pelanggan'];
      }

      // Fallback to master_mutasi if not found
      if ($metadata['cs_id'] == 0) {
         $mutasi_row = $this->db(0)->get_where_row('master_mutasi', "ref = '" . $ref . "' AND cs_id > 0 LIMIT 1");
         if (isset($mutasi_row['cs_id']) && $mutasi_row['cs_id'] > 0) {
            $metadata['cs_id'] = $mutasi_row['cs_id'];
         }
      }
      if ($metadata['id_pelanggan'] == 0) {
         $mutasi_row = $this->db(0)->get_where_row('master_mutasi', "ref = '" . $ref . "' AND id_target > 0 LIMIT 1");
         if (isset($mutasi_row['id_target']) && $mutasi_row['id_target'] > 0) {
            $metadata['id_pelanggan'] = $mutasi_row['id_target'];
         }
      }

      return $metadata;
   }

   /**
    * Calculate paket pricing adjustments
    */
   private function calculatePaketAdjustments($total_per_paket, $id_margin, $paket_data, $id_pelanggan_jenis)
   {
      $adjuster = [];
      foreach ($total_per_paket as $key => $tpp) {
         if (isset($id_margin[$key]['qty']) && isset($paket_data[$key])) {
            $adjuster[$key] = ($paket_data[$key]['harga_' . $id_pelanggan_jenis] * $id_margin[$key]['qty']) - $tpp;
            $id_margin[$key]['harga_paket'] = $adjuster[$key];
         }
      }
      return [$adjuster, $id_margin];
   }

   /**
    * Resolve harga milik toko pemilik order (cache per toko).
    * Harga toko menimpa global; global hanya fallback bila harga toko 0/kosong.
    */
   private function hargaForToko(&$hargaByToko, $id_toko)
   {
      $id_toko = (int) $id_toko;
      if (!isset($hargaByToko[$id_toko])) {
         $hargaByToko[$id_toko] = $this->data('Harga')->resolved($id_toko);
      }

      return $hargaByToko[$id_toko];
   }

    /**
     * Normalize customer type (100 -> 2)
     */
    private function normalizeCustomerType($id_pelanggan_jenis)
   {
      return $id_pelanggan_jenis == self::CUSTOMER_TYPE_STOK ? self::CUSTOMER_TYPE_REKANAN : $id_pelanggan_jenis;
   }

   private function customerTypeLabel($id_pelanggan_jenis)
   {
      $labels = [
         0 => 'Dealer',
         self::CUSTOMER_TYPE_UMUM => 'Umum',
         self::CUSTOMER_TYPE_REKANAN => 'Rekanan',
         self::CUSTOMER_TYPE_ONLINE => 'Online',
         self::CUSTOMER_TYPE_STOK => 'Stok',
      ];

      return $labels[(int) $id_pelanggan_jenis] ?? ('Jenis #' . (int) $id_pelanggan_jenis);
   }

   function Edit_order($ref, $jenis_pelanggan, $dibayar, $id_pelanggan)
   {
      if ($this->cloudBlockData()) {
         $this->index($jenis_pelanggan);
         return;
      }

      // Otorisasi: jangan pernah membuat sesi edit untuk ref milik toko lain.
      $ref = trim((string) $ref);
      $myToko = (int) $this->userData['id_toko'];
      $owner = $this->refOwner($ref);
      if ($owner === 0 || $owner !== $myToko) {
         $this->model('Log')->write(
            ($this->userData['user'] ?? '-') . " EDIT_ORDER_DENIED ref=" . $ref
               . " owner=" . $owner . " toko=" . $myToko
         );
         if ($owner > 0 && $this->refHasAfiliasi($ref, $myToko)) {
            header('Location: ' . PV::BASE_URL . 'Buka_Order_Aff/index/' . rawurlencode($ref));
            exit();
         }
         http_response_code(403);
         echo $owner === 0 ? "REF_TIDAK_DITEMUKAN" : "REF_MILIK_TOKO_LAIN";
         exit();
      }

      // Hanya user pembuat order yang boleh mengedit (kebijakan lama).
      $creator = $this->refCreator($ref);
      if ($creator > 0 && $creator !== (int) $this->userData['id_user']) {
         http_response_code(403);
         echo "BUKAN_PEMBUAT_ORDER";
         exit();
      }

      // Create snapshot before entering edit mode
      $session_key = 'edit_' . $this->userData['id_user'] . '_' . $ref . '_' . time();

      // Get current order data - INCLUDE cancelled items agar saat restore/cancel edit tidak hilang
      $order_data = $this->db(0)->get_where('order_data', "ref = '" . $ref . "'");
      $mutasi_data = $this->db(0)->get_where('master_mutasi', "ref = '" . $ref . "'");

      // Hanya item yang SPK-nya sudah dicentang yang terkunci qty-nya.
      // Item lain tetap bisa diedit — jadi jangan blokir seluruh order.
      $locked_items = [];
      foreach ($order_data as $od_check) {
         if (isset($od_check['cancel']) && (int)$od_check['cancel'] === 1) {
            continue;
         }
         if ($this->spk_qty_locked($od_check['spk_dvs'] ?? '')) {
            $locked_items[] = trim((string)($od_check['produk'] ?? ('#' . $od_check['id_order_data'])));
         }
      }
      if (count($locked_items) > 0) {
         $preview = implode(', ', array_slice($locked_items, 0, 3));
         if (count($locked_items) > 3) {
            $preview .= ', …';
         }
         $_SESSION['flash_modal'] = count($locked_items) . " item qty-nya terkunci karena SPK sudah dicentang (" . $preview . "). Item lain tetap bisa diedit.";
      }

      // Item yang sudah dikonfirmasi toko afiliasi ikut terkunci, tetapi hanya
      // item itu — ref tetap bisa diedit dan ditambah item baru.
      $aff_locked_items = [];
      foreach ($order_data as $od_aff) {
         if ($this->orderRowAffLocked($od_aff)) {
            $aff_locked_items[] = trim((string) ($od_aff['produk'] ?? ('#' . $od_aff['id_order_data'])));
         }
      }
      if (count($aff_locked_items) > 0) {
         $affPreview = implode(', ', array_slice($aff_locked_items, 0, 3));
         if (count($aff_locked_items) > 3) {
            $affPreview .= ', …';
         }
         $affMsg = count($aff_locked_items) . " item afiliasi terkunci karena sudah dikonfirmasi toko tujuan (" . $affPreview . "). Item lain dan nota tetap bisa diedit.";
         $_SESSION['flash_modal'] = isset($_SESSION['flash_modal'])
            ? $_SESSION['flash_modal'] . ' ' . $affMsg
            : $affMsg;
      }

      // Convert to JSON for snapshot
      $snapshot_order = json_encode($order_data);
      $snapshot_mutasi = json_encode($mutasi_data);

      // Clean up any existing active sessions for this user
      $this->db(0)->update('edit_sessions', "status = 'cancelled'", "user_id = " . $this->userData['id_user'] . " AND status = 'active'");

      // Use helper to get id_penerima
      $refMeta = $this->getRefMetadata($ref);
      $id_penerima_cur = $refMeta['cs_id'];

      // Create new edit session with snapshot
      $cols = 'session_key, user_id, ref, id_pelanggan, jenis_pelanggan, dibayar, id_penerima, snapshot_data, snapshot_mutasi, status';
      $vals = "'" . $session_key . "'," . $this->userData['id_user'] . ", '" . $ref . "'," . $id_pelanggan . "," . $jenis_pelanggan . "," . $dibayar . "," . $id_penerima_cur . ", '" . addslashes($snapshot_order) . "', '" . addslashes($snapshot_mutasi) . "', 'active'";

      $result = $this->db(0)->insertCols('edit_sessions', $cols, $vals);
      if ($result['errno'] != 0) {
         echo "Error creating edit session: " . $result['error'];
         exit();
      }

      // Set session with session_key
      $_SESSION['edit'][$this->userData['id_user']] = [$ref, $jenis_pelanggan, $dibayar, $id_pelanggan, $session_key, $id_penerima_cur];

      // Clean up temporary items (items with no ref or id_pelanggan)
      $where = "id_toko = " . $this->userData['id_toko'] . " AND id_user = " . $this->userData['id_user'] . " AND id_pelanggan = 0 AND ref = ''";
      $do = $this->db(0)->delete_where('order_data', $where);
      if ($do['errno'] <> 0) {
         echo $do['error'];
         exit();
      }

      $whereBarang = "id_sumber = " . $this->userData['id_toko'] . " AND user_id = " . $this->userData['id_user'] . " AND jenis = 2 AND id_target = 0 AND ref = ''";
      $do = $this->db(0)->delete_where('master_mutasi', $whereBarang);
      if ($do['errno'] <> 0) {
         echo $do['error'];
         exit();
      }

      $this->index($jenis_pelanggan);
   }

   public function index($jenis_pelanggan)
   {
      $cloudBlock = $this->cloudBlockData();
      if ($cloudBlock) {
         $this->view("Layouts/layout_main", [
            "content" => "Cloud_Hosting/blocked",
            "title" => "Order Diblokir"
         ]);
         $this->view("Cloud_Hosting/blocked", $cloudBlock);
         return;
      }

      if ($jenis_pelanggan == 1) {
         $this->view("Layouts/layout_main", [
            "content" => $this->v_content,
            "title" => "Buka Order - Umum"
         ]);
      } elseif ($jenis_pelanggan == 2) {
         $this->view("Layouts/layout_main", [
            "content" => $this->v_content,
            "title" => "Buka Order - Rekanan"
         ]);
      } elseif ($jenis_pelanggan == 3) {
         $this->view("Layouts/layout_main", [
            "content" => $this->v_content,
            "title" => "Buka Order - Online"
         ]);
      } elseif ($jenis_pelanggan == 100) {
         $this->view("Layouts/layout_main", [
            "content" => $this->v_content,
            "title" => "Buka Order - Stok"
         ]);
      }
      $this->viewer($jenis_pelanggan);
   }

   public function viewer($parse = "")
   {
      $this->view($this->v_viewer, ["controller" => __CLASS__, "parse" => $parse]);
   }

   private function getCartQueries()
   {
      if (isset($_SESSION['edit'][$this->userData['id_user']])) {
         $dEdit = $_SESSION['edit'][$this->userData['id_user']];
         $where = "(ref = '" . $dEdit[0] . "' AND cancel = 0) OR (id_toko = " . $this->userData['id_toko'] . " AND id_user = " . $this->userData['id_user'] . " AND id_pelanggan = 0 AND cancel = 0)";
         $whereBarang = "(ref = '" . $dEdit[0] . "' AND stat <> 2 AND pid = 0) OR (id_sumber = " . $this->userData['id_toko'] . " AND user_id = " . $this->userData['id_user'] . " AND jenis = 2 AND id_target = 0 AND stat <> 2 AND pid = 0)";
      } else {
         $where = "id_toko = " . $this->userData['id_toko'] . " AND id_user = " . $this->userData['id_user'] . " AND id_pelanggan = 0 AND cancel = 0";
         $whereBarang = "id_sumber = " . $this->userData['id_toko'] . " AND user_id = " . $this->userData['id_user'] . " AND jenis = 2 AND id_target = 0 AND stat <> 2 AND pid = 0";
      }

      return [$where, $whereBarang];
   }

   private function loadBarangForCart($order_barang)
   {
      if (count($order_barang) === 0) {
         return [];
      }

      $barang_ids = array_unique(array_column($order_barang, 'id_barang'));
      $barang_ids = array_filter($barang_ids, function ($id) {
         return $id !== '' && $id !== null;
      });
      if (count($barang_ids) === 0) {
         return [];
      }

      $id_list = implode(',', array_map('intval', $barang_ids));
      return $this->db(0)->get_where('master_barang', "id IN (" . $id_list . ")", 'id');
   }

   private function loadPaketForCart($order, $order_barang)
   {
      $paket_ids = [];
      foreach ($order as $do) {
         if (!empty($do['paket_ref'])) {
            $paket_ids[$do['paket_ref']] = 1;
         }
      }
      foreach ($order_barang as $dm) {
         if (!empty($dm['paket_ref'])) {
            $paket_ids[$dm['paket_ref']] = 1;
         }
      }
      if (count($paket_ids) === 0) {
         return [];
      }

      $id_list = implode(',', array_map(function ($id) {
         return "'" . addslashes($id) . "'";
      }, array_keys($paket_ids)));
      return $this->db(0)->get_where('paket_main', "id IN (" . $id_list . ")", "id");
   }

   private function loadBarangCodeForStok($order)
   {
      $codes = [];
      foreach ($order as $do) {
         if (!empty($do['produk_code'])) {
            $code = str_replace(['-', '&', '#'], '', $do['produk_code']);
            $codes[$code] = "'" . addslashes($code) . "'";
         }
      }
      if (count($codes) === 0) {
         return [];
      }

      return $this->db(0)->get_where('master_barang', "code IN (" . implode(',', $codes) . ")", 'code');
   }

   private function loadStokForModal()
   {
      if ($this->userData['id_toko'] == 1) {
         $stok_gudang = $this->data('Barang')->stok_data_list(0);
         $stok_toko = $this->data('Barang')->stok_data_list(1);
         return $stok_toko + $stok_gudang;
      }

      return $this->data('Barang')->stok_data_list($this->userData['id_toko']);
   }

   private function processCartPricing($parse, &$order, $order_barang, $paket, $barang)
   {
      $hargaByToko = [];
      $getHarga = [];
      $errorID = [];
      $id_margin = [];
      $total_per_paket = [];

      foreach ($order as $key => $do) {
         if ($do['paket_ref'] <> "") {
            if ($do['price_locker'] == 1) {
               if (!isset($total_per_paket[$do['paket_ref']])) {
                  $total_per_paket[$do['paket_ref']] = 0;
               }

               $id_margin[$do['paket_ref']]['id'] = $do['id_order_data'];
               $get = $this->db(0)->get_where_row('paket_order', "paket_ref = '" . $do['paket_ref'] . "' AND price_locker = 1");
               if (isset($get['jumlah'])) {
                  $paket_qty = $do['jumlah'] / $get['jumlah'];
                  $id_margin[$do['paket_ref']]['qty'] = $paket_qty;
                  $id_margin[$do['paket_ref']]['nama'] = $paket[$do['paket_ref']]['nama'] ?? $do['paket_ref'];
                  $id_margin[$do['paket_ref']]['tb'] = "order_data";
                  $id_margin[$do['paket_ref']]['primary'] = "id_order_data";
               }
            }
         }

         $parse_harga = $this->normalizeCustomerType($parse);
         $detail_harga = unserialize($do['detail_harga']);
         if (is_array($detail_harga)) {
            // Harga toko pemilik order ($do['id_toko']) sebagai sumber utama;
            // resolved() sudah menimpa global dgn harga toko (global = fallback).
            $data_harga = $this->hargaForToko($hargaByToko, $do['id_toko']);
            $countDH[$key] = count($detail_harga);
            foreach ($detail_harga as $dh_o) {
               $getHarga[$key][$dh_o['c_h']] = 0;
               $priceFound = $this->data('Harga')->lookup($data_harga, $dh_o['c_h'], $do['id_produk'], $parse_harga);

               if ($priceFound !== null) {
                  $getHarga[$key][$dh_o['c_h']] = $priceFound;
                  if ($do['paket_ref'] <> "") {
                     $total_per_paket[$do['paket_ref']] = isset($total_per_paket[$do['paket_ref']])
                        ? $total_per_paket[$do['paket_ref']] + ($priceFound * $do['jumlah'])
                        : ($priceFound * $do['jumlah']);
                  }
                  $countDH[$key] -= 1;
               }
            }

            if ($countDH[$key] == 0) {
               if (isset($order[$key]['harga'])) {
                  if (isset($getHarga[$key]) && is_array($getHarga[$key])) {
                     $order[$key]['harga'] = array_sum($getHarga[$key]);
                  } else {
                     array_push($errorID, ['id' => $do['id_order_data'], 'produk' => $do['produk']]);
                  }
               }
            }
         }
      }

      foreach ($order_barang as $dm) {
         if ($dm['price_locker'] == 1) {
            if (!isset($total_per_paket[$dm['paket_ref']])) {
               $total_per_paket[$dm['paket_ref']] = 0;
            }

            $id_margin[$dm['paket_ref']]['id'] = $dm['id'];
            $get = $this->db(0)->get_where_row('paket_mutasi', "paket_ref = '" . $dm['paket_ref'] . "' AND price_locker = 1");
            if (isset($get['qty'])) {
               $paket_qty = $dm['qty'] / $get['qty'];
               $id_margin[$dm['paket_ref']]['qty'] = $paket_qty;
               $id_margin[$dm['paket_ref']]['nama'] = $paket[$dm['paket_ref']]['nama'] ?? $dm['paket_ref'];
               $id_margin[$dm['paket_ref']]['tb'] = "master_mutasi";
               $id_margin[$dm['paket_ref']]['primary'] = "id";
            }
         }

         if (strlen($dm['paket_ref']) > 0 && isset($barang[$dm['id_barang']])) {
            $db = $barang[$dm['id_barang']];
            if (isset($total_per_paket[$dm['paket_ref']])) {
               $total_per_paket[$dm['paket_ref']] += ($db['harga_' . $parse] * $dm['qty']);
            } else {
               $total_per_paket[$dm['paket_ref']] = ($db['harga_' . $parse] * $dm['qty']);
            }
         }
      }

      list($adjuster, $id_margin) = $this->calculatePaketAdjustments($total_per_paket, $id_margin, $paket, $parse);

      return [
         'harga' => $getHarga,
         'harga_paket' => $id_margin,
         'errorID' => $errorID,
      ];
   }

   public function form_modals($parse = "")
   {
      list($where, $whereBarang) = $this->getCartQueries();
      $order = $this->db(0)->get_where('order_data', $where);
      $order_barang = $this->db(0)->get_where('master_mutasi', $whereBarang);
      $paket = $this->loadPaketForCart($order, $order_barang);
      $barang = $this->loadBarangForCart($order_barang);

      if (count($order) + count($order_barang) > 0) {
         $pricing = $this->processCartPricing($parse, $order, $order_barang, $paket, $barang);
         $data['harga_paket'] = $pricing['harga_paket'];
      } else {
         $data['harga_paket'] = [];
      }

      $data['id_jenis_pelanggan'] = $parse;
      $data['produk'] = $this->db(0)->get_where('produk', 'pj = 0 ORDER BY freq DESC, id_produk');
      $data['produk_jasa'] = $this->db(0)->get_where('produk', "pj = " . $this->userData['id_toko'] . " ORDER BY freq DESC, id_produk");
      $data['paket'] = $this->db(0)->get_where('paket_main', "id_toko = " . $this->userData['id_toko'], "id");
      $data['stok'] = $this->loadStokForModal();
      $data['barang'] = $this->db(0)->get('master_barang', 'id');
      $this->view(__CLASS__ . '/form_pick', $data);
   }

   public function content($parse = "")
   {
      $cloudBlock = $this->cloudBlockData();
      if ($cloudBlock) {
         $this->view("Cloud_Hosting/blocked", $cloudBlock);
         return;
      }

      $id_pelanggan_selected = 0;
      if (isset($_SESSION['edit'][$this->userData['id_user']])) {
         $id_pelanggan_selected = $_SESSION['edit'][$this->userData['id_user']][3];
      }

      if ($id_pelanggan_selected > 0) {
         $data['pelanggan'] = $this->db(0)->get_where('pelanggan', 'id_pelanggan = ' . $id_pelanggan_selected, 'id_pelanggan');
         $p = $data['pelanggan'][$id_pelanggan_selected];
         $data['pelanggan_init'] = json_encode([[
            'id' => $p['id_pelanggan'],
            'nama' => strtoupper($p['nama']),
            'no_hp' => $p['no_hp'],
            'inisial' => $this->dToko[$p['id_toko']]['inisial']
         ]]);
      } else {
         $data['pelanggan'] = [];
         $data['pelanggan_init'] = "[]";
      }

      $data['id_jenis_pelanggan'] = $parse;
      list($where, $whereBarang) = $this->getCartQueries();
      $data['order'] = $this->db(0)->get_where('order_data', $where);
      $data['order_barang'] = $this->db(0)->get_where('master_mutasi', $whereBarang);
      $data['count'] = count($data['order']) + count($data['order_barang']);

      $data['barang'] = $this->loadBarangForCart($data['order_barang']);
      $data['paket'] = $this->loadPaketForCart($data['order'], $data['order_barang']);
      $data['barang_code'] = ($parse == self::CUSTOMER_TYPE_STOK && $data['count'] > 0)
         ? $this->loadBarangCodeForStok($data['order'])
         : [];
      $data['spk_pending'] = $data['count'] > 0 ? $this->db(0)->get('spk_pending', 'id') : [];

      if ($data['count'] > 0) {
         $pricing = $this->processCartPricing($parse, $data['order'], $data['order_barang'], $data['paket'], $data['barang']);
         $data['harga'] = $pricing['harga'];
         $data['harga_paket'] = $pricing['harga_paket'];
         $data['errorID'] = $pricing['errorID'];
      } else {
         $data['harga'] = [];
         $data['harga_paket'] = [];
         $data['errorID'] = [];
      }

      $whereKaryawan = "id_toko = " . $this->userData['id_toko'] . " AND en = 1 ORDER BY freq_cs DESC";
      $data['karyawan'] = $this->db(0)->get_where('karyawan', $whereKaryawan, 'id_karyawan');
      $this->view($this->v_content, $data);
   }

   function delete_error()
   {
      $id = $_POST['id'];
      $where = "id_order_data = " . $id;
      $this->db(0)->delete_where('order_data', $where);
   }

   function update_note()
   {
      $mode = $_POST['note_mode'];
      $id = $_POST['note_id'];
      $value = $_POST['note_val'];
      $this->assertOrderRowEditable($id);
      if ($mode == "main") {
         $do = $this->db(0)->update("order_data", "note = '" . $value . "'", "id_order_data = " . $id);
      } else {
         $data = $this->db(0)->get_where_row("order_data", "id_order_data = " . $id)['note_spk'];
         $data = unserialize($data);
         $data[$mode] = $value;
         $new_data = serialize($data);
         $do = $this->db(0)->update("order_data", "note_spk = '" . $new_data . "'", "id_order_data = " . $id);
      }

      echo $do['errno'] == 0 ? 0 : $do['error'];
   }

   function add_paket($id_pelanggan_jenis)
   {
      $this->cartLog('ENTER ep=add_paket ' . $this->cartPayloadSummary());
      if (isset($_SESSION['edit'][$this->userData['id_user']])) {
         $refEdit = (string) $_SESSION['edit'][$this->userData['id_user']][0];
         if ($refEdit !== '' && !$this->assertRefOwner($refEdit)) {
            $this->cartLog('OUT=ref_owner_denied ep=add_paket ref=' . $refEdit);
            echo "REF_MILIK_TOKO_LAIN";
            return;
         }
      }
      if (!$this->claimOrderAddIdempotency()) {
         $this->cartLog('IDEM=REJECT ep=add_paket');
         echo 0;
         return;
      }

      $id = $_POST['id'];
      $qty_paket = $_POST['qty_paket'];
      if (!$this->claimCartContentDedupe('add_paket', [
         (string) $this->userData['id_toko'],
         (string) $id,
         (string) $qty_paket,
      ])) {
         echo 0;
         return;
      }

      $paket_group = $this->userData['id_toko'] . date("ymdHis") . substr(bin2hex(random_bytes(4)), 0, 8);
      $data['order'] = $this->db(0)->get_where("paket_order", "paket_ref = '" . $id . "'");
      $data['mutasi'] = $this->db(0)->get_where("paket_mutasi", "paket_ref = '" . $id . "'");
      $data['barang'] = $this->db(0)->get('master_barang', 'code');

      if (!is_array($data['order'])) {
         $data['order'] = [];
      }
      if (!is_array($data['mutasi'])) {
         $data['mutasi'] = [];
      }

      $sigM = [];
      foreach ($data['mutasi'] as $r) {
         $sigM[((string) ($r['id_barang'] ?? '')) . '|' . ((string) ($r['sds'] ?? ''))] = 1;
      }
      $sigO = [];
      foreach ($data['order'] as $r) {
         $sigO[((string) ($r['id_produk'] ?? '')) . '|' . ((string) ($r['produk_code'] ?? '')) . '|' . ((string) ($r['note'] ?? ''))] = 1;
      }
      $dupDef = (count($data['mutasi']) > count($sigM) || count($data['order']) > count($sigO)) ? 1 : 0;
      $this->cartLog(
         'PAKETDEF pkt=' . $id
            . ' qty_paket=' . (int) $qty_paket
            . ' group=' . $paket_group
            . ' rows_mutasi=' . count($data['mutasi']) . ' uniq_mutasi=' . count($sigM)
            . ' rows_order=' . count($data['order']) . ' uniq_order=' . count($sigO)
            . ' DUPDEF=' . $dupDef
      );

      // Ambil snapshot harga paket sesuai jenis pelanggan transaksi.
      // Stok (100) memakai harga Rekanan (2), sama seperti pricing item biasa.
      $paket_main = $this->db(0)->get_where_row("paket_main", "id = '" . $id . "'");
      $harga_paket_type = $this->normalizeCustomerType((int) $id_pelanggan_jenis);
      $harga_paket_column = 'harga_' . $harga_paket_type;
      $harga_paket = isset($paket_main[$harga_paket_column]) ? (int) $paket_main[$harga_paket_column] : 0;

      if (!isset($paket_main['id'])) {
         echo "Paket tidak ditemukan.";
         return;
      }
      if ($harga_paket <= 0) {
         echo "Harga paket " . $this->customerTypeLabel($harga_paket_type) . " belum ditentukan.";
         return;
      }

      // Definisi paket wajib memiliki tepat satu price locker. Validasi dilakukan
      // sebelum insert agar order tidak telanjur terbentuk tanpa pemegang snapshot.
      $locker_count = 0;
      foreach ($data['mutasi'] as $dm) {
         if ((int) ($dm['price_locker'] ?? 0) === 1) {
            $locker_count++;
         }
      }
      foreach ($data['order'] as $do) {
         if ((int) ($do['price_locker'] ?? 0) === 1) {
            $locker_count++;
         }
      }
      if ($locker_count !== 1) {
         echo "Price locker paket tidak valid. Tetapkan tepat satu item sebagai price locker.";
         return;
      }

      $this->cartLogSrc = 'paket';
      $i = 0;
      foreach ($data['mutasi'] as $dm) {
         $i++;
         $_POST['kode'] = $dm['id_barang'];
         $_POST['qty'] = $qty_paket * $dm['qty'];
         $_POST['sds'] = $dm['sds'];
         $_POST['sn'] = '';
         $id_sumber = $dm['id_sumber'];
         $harga_paket_item = ($dm['price_locker'] == 1) ? $harga_paket : 0;
         // paket_qty harus tersimpan di SEMUA item (bukan hanya price_locker),
         // agar header cart menampilkan qty paket yang benar.
         $paket_qty_value = (int) $qty_paket;
         $this->cartLog('LOOP mutasi i=' . $i . ' kode=' . $dm['id_barang'] . ' qty=' . $_POST['qty'] . ' sds=' . $dm['sds']);
         $this->add_barang($id_pelanggan_jenis, $dm['price_locker'], $id, $id_sumber, $harga_paket_item, $paket_group, $paket_qty_value);
      }

      $j = 0;
      foreach ($data['order'] as $do) {
         $j++;
         $_POST['id_produk'] = $do['id_produk'];
         $_POST['note'] = $do['note'];
         $_POST['note_spk'] = $do['note_spk'];
         $_POST['pending_spk'] = $do['pending_spk'];
         $_POST['detail_harga'] = $do['detail_harga'];
         $_POST['produk_code'] = $do['produk_code'];
         $_POST['produk_detail'] = $do['produk_detail'];
         $_POST['jumlah'] = $qty_paket * $do['jumlah'];
         $harga_paket_item = ($do['price_locker'] == 1) ? $harga_paket : 0;
         $paket_qty_value = (int) $qty_paket;
         $this->cartLog('LOOP order j=' . $j . ' id_produk=' . $do['id_produk'] . ' jumlah=' . $_POST['jumlah']);
         $this->add($do['id_afiliasi'], $id, $paket_group, $do['price_locker'], $harga_paket_item, $do['pj'], $paket_qty_value);
      }

      // Pengaman akhir: tulis snapshot langsung berdasarkan paket_group. Dengan
      // demikian harga tidak bisa hilang walau price locker berada di produksi
      // maupun barang, dan tidak bergantung pada nilai kolom harga komponennya.
      $snapshot_set = "harga_paket = " . $harga_paket . ", paket_qty = " . (int) $qty_paket;
      $snapshot_where = "paket_group = '" . addslashes($paket_group) . "' AND price_locker = 1";
      $snapshot_order = $this->db(0)->update('order_data', $snapshot_set, $snapshot_where);
      $snapshot_mutasi = $this->db(0)->update('master_mutasi', $snapshot_set, $snapshot_where);

      if ($snapshot_order['errno'] <> 0 || $snapshot_mutasi['errno'] <> 0) {
         $error = $snapshot_order['errno'] <> 0 ? $snapshot_order['error'] : $snapshot_mutasi['error'];
         $this->cartLog('WRITE=FAIL paket_snapshot group=' . $paket_group . ' err=' . substr((string) $error, 0, 80));
         echo $error;
         return;
      }

      $saved_lockers = (int) $this->db(0)->count_where('order_data', $snapshot_where . " AND harga_paket = " . $harga_paket)
         + (int) $this->db(0)->count_where('master_mutasi', $snapshot_where . " AND harga_paket = " . $harga_paket);
      if ($saved_lockers !== 1) {
         $this->cartLog('WRITE=FAIL paket_snapshot_verify group=' . $paket_group . ' lockers=' . $saved_lockers);
         echo "Snapshot harga paket gagal disimpan. Silakan hapus paket dari order lalu tambahkan kembali.";
         return;
      }
      $this->cartLog('DONE ep=add_paket writes_planned=' . ($i + $j));
   }

   function add($afiliasi = 0, $paket_ref = '', $paket_group = '', $price_locker = 0, $harga_paket = 0, $pj = 0, $paket_qty = 0)
   {
      if ($this->cartLogSrc !== 'paket') {
         $this->cartLog('ENTER ep=add ' . $this->cartPayloadSummary());
      }
      if (!$this->claimOrderAddIdempotency()) {
         $this->cartLog('IDEM=REJECT ep=add');
         echo 0;
         exit();
      }

      $this->dataSynchrone();
      $this->dataBootstrap();

      $ref = "";
      $id_pelanggan = 0;
      $id_pelanggan_jenis = 0;
      $id_penerima = 0;
      
      if (isset($_SESSION['edit'][$this->userData['id_user']])) {
         $dEdit = $_SESSION['edit'][$this->userData['id_user']];
         $ref = $dEdit[0];
         $id_pelanggan_jenis = isset($dEdit[1]) ? $dEdit[1] : 0;  // jenis_pelanggan
         $id_pelanggan = isset($dEdit[3]) ? $dEdit[3] : 0;         // id_pelanggan
         $id_penerima = isset($dEdit[5]) ? $dEdit[5] : 0;          // id_penerima (cs_id)
      }

      // Otorisasi ref: sesi edit tidak boleh dipakai untuk ref milik toko lain.
      if ($ref !== '' && !$this->assertRefOwner($ref)) {
         $this->cartLog('OUT=ref_owner_denied ep=add ref=' . $ref);
         echo "REF_MILIK_TOKO_LAIN";
         exit();
      }

      if ($afiliasi == 0 && isset($_POST['aff_target'])) {
         $afiliasi = $_POST['aff_target'];
      }

      $id_produk = $_POST['id_produk'];
      $jumlah = (int) ($_POST['jumlah'] ?? 0);
      $note = $_POST['note'] ?? '';

      if ($jumlah < 1) {
         $this->cartLog('OUT=qty_invalid ep=add jumlah=' . $jumlah);
         echo "Jumlah minimal 1";
         exit();
      }

      if ($this->cartLogSrc !== 'paket') {
         if (!$this->claimCartContentDedupe('add', [
            (string) $ref,
            (string) $id_produk,
            (string) $jumlah,
            (string) $note,
            (string) $afiliasi,
            (string) $paket_ref,
         ])) {
            echo 0;
            exit();
         }
      }

      //update freq
      $this->db(0)->update("produk", "freq = freq+1", "id_produk = " . $id_produk);

      $where_idProduk = "id_produk = " . $id_produk;
      $detailHarga = [];
      $listDetail = $this->db(0)->get_where('produk_detail', $where_idProduk);

      if (count($listDetail) == 0) {
         echo "Pengaturan Harga belum di setting!";
         exit();
      }

      if (isset($_POST['note_spk'])) {
         $spkNote = unserialize($_POST['note_spk']);
      } else {
         $spkNote = [];
         foreach ($this->dSPK as $sd) {
            if ($sd['id_produk'] == $id_produk) {
               $spkNote[$sd['id_divisi']] = $_POST['d-' . $sd['id_divisi']];
            }
         }
      }

      if (isset($_POST['pending_spk'])) {
         $spkR = unserialize($_POST['pending_spk']);
      } else {
         $spkR = [];
         foreach ($this->dSPK as $sd) {
            if ($sd['id_produk'] == $id_produk) {
               if (isset($_POST['p-' . $sd['id_divisi']])) {
                  if ($_POST['p-' . $sd['id_divisi']] <> "") {
                     $spkR[$sd['id_divisi']] = $_POST['p-' . $sd['id_divisi']] . "-p";
                  }
               }
            }
         }
      }

      $data = [];
      $dp = $this->db(0)->get_where_row('produk', 'id_produk = ' . $id_produk);
      $data = unserialize($dp['produk_detail']);
      $produk_name = $dp['produk'];

      $produk_code = $id_produk . "#";
      $detail_code = "";
      $get_detail_item = [];

      if (isset($_POST['produk_detail'])) {
         $produk_detail_ = unserialize($_POST['produk_detail']);
      } else {
         foreach ($data as $d) {
            $groupName = "";
            $detail_item = [];

            $id_detail_item_ex = explode("#", $_POST['f-' . $d]);
            $id_item_ex = explode("-", $id_detail_item_ex[0]);

            //update freq
            $this->db(0)->update("detail_item", "freq = freq+1", "id_detail_item = " . $id_item_ex[0]);

            $get_detail_item[$d]['id'] = $id_item_ex[0];
            $get_detail_item[$d]['name'] = $id_item_ex[1];

            if ($id_detail_item_ex[1] <> "") {
               $varian_ex = explode("-", $id_detail_item_ex[1]);
               $get_detail_item[$d]['id_varian'] = $varian_ex[0];
               $get_detail_item[$d]['varian'] = $varian_ex[1];
               $detail_item = $get_detail_item[$d]['name'] . "-" . $get_detail_item[$d]['varian'];
            } else {
               $get_detail_item[$d]['id_varian'] = "";
               $get_detail_item[$d]['varian'] = "";
               $detail_item = $get_detail_item[$d]['name'];
            }

            foreach ($this->dDetailGroup as $dg) {
               if ($dg['id_index'] == $d) {
                  $groupName = $dg['detail_group'];
               }
            }

            if ($groupName == "" || $detail_item == "") {
               echo "Error! diperlukan Synchrone Data!";
               exit();
            }

            $produk_detail_[$d] = array(
               "group_name" => $groupName,
               "detail_id" =>   $get_detail_item[$d]['id'] . "_" .  $get_detail_item[$d]['id_varian'],
               "detail_name" => $detail_item,
            );

            $detail_code .= "-" .  $get_detail_item[$d]['id'] . "&" .  $get_detail_item[$d]['id_varian'];
         }
      }

      if (isset($_POST['detail_harga'])) {
         $detailHarga = unserialize($_POST['detail_harga']);
      } else {
         foreach ($listDetail as $key_l => $ldt) {
            $c_harga = "";
            $c_barang = "";
            $g = "";
            $n_b = "";
            $n_v = "";

            $detail__ = unserialize($ldt['detail']);
            foreach ($detail__ as $d_L) {
               foreach ($data as $d) {
                  if ($d_L == $d) {
                     $c_harga .= "#" . $get_detail_item[$d]['id'] . "-";
                     $c_barang .= "#" . $get_detail_item[$d]['id'] . "&" . $get_detail_item[$d]['id_varian'] . "-";
                     $n_b .= $get_detail_item[$d]['name'] . " ";

                     if (strlen($get_detail_item[$d]['varian']) > 0) {
                        $n_v .= $get_detail_item[$d]['name'] . "-" . $get_detail_item[$d]['varian'] . " ";
                     } else {
                        $n_v .= $get_detail_item[$d]['name'] . " ";
                     }
                     $g .= "#" . $d . "-";
                  }
               }


               $n_b = preg_replace('!\s+!', ' ', $n_b);
               $n_v = preg_replace('!\s+!', ' ', $n_v);

               $detailHarga[$key_l] = array(
                  "c_h" => $c_harga, //code harga
                  "c_b" => $c_barang, // code_barang
                  "n_b" => $n_b, // nama barang
                  "n_v" => $n_v, // nama barang varian
                  "g" => $g, // group komponen
                  "h" => 0, // harga
                  "d" => 0, // diskon
               );
            }
         }
      }

      if (isset($_POST['produk_code'])) {
         $produk_code = $_POST['produk_code'];
      } else {
         $produk_code .= $detail_code;
      }

      $produk_detail = serialize($produk_detail_);
      $spkDVS = [];

      foreach ($this->dSPK as $ds) {
         if ($id_produk == $ds['id_produk']) {
            $detailNeed = [];
            $dgr = unserialize($ds['detail_groups']);
            $cm = $ds['cm'];

            foreach ($dgr as $key => $dgr_) {
               foreach ($produk_detail_ as $key => $pd) {
                  if ($dgr_ == $key) {
                     $detailNeed[$pd['detail_id']] = $pd['detail_name'];
                  }
               }
            }

            $spkDVS[$ds['id_divisi']] = array(
               "divisi_code" => "D-" . $ds['id_divisi'],
               "spk" => $detailNeed,
               "status" => 0,
               "user_produksi" => 0,
               "update" => "",
               "cm" => $cm, //complete maker
               "cm_status" => 0,
               "user_cm" => 0,
               "update_cm" => "",
            );
         }
      }

      $spkDVS_ = serialize($spkDVS);
      $spkNote_ = serialize($spkNote);
      $spkR_ = serialize($spkR);
      $detailHarga_ = serialize($detailHarga);

      if (isset($_POST['id_paket']) && $_POST['id_paket'] <> "") {
         $paketGet = explode("-", $_POST['id_paket']);

         $where = $paketGet[1] . " = " . $paketGet[0];
         $link_paket = $this->db(0)->get_where_row($paketGet[2], $where);
         $paket_ref = $link_paket['paket_ref'];
         $paket_group = $link_paket['paket_group'];
      }

      $lockParts = [$ref, 'order', $produk_code, $paket_ref, $paket_group, $note];
      if (!$this->acquireOrderAddLock($lockParts)) {
         $this->cartLog('LOCK=BUSY ep=add produk_code=' . $produk_code);
         echo "Input masih diproses. Tunggu sebentar lalu coba lagi.";
         exit();
      }

      try {
         $existing = $this->findExistingOrderRow($ref, $produk_code, $paket_ref, $note, $paket_group);
         if ($existing) {
            $newJumlah = (int) $existing['jumlah'] + (int) $jumlah;
            $set = "jumlah = " . $newJumlah;
            if ((int) $paket_qty > 0) {
               $set .= ", paket_qty = " . ((int) ($existing['paket_qty'] ?? 0) + (int) $paket_qty);
            }
            $do = $this->db(0)->update('order_data', $set, 'id_order_data = ' . (int) $existing['id_order_data']);
            if ($do['errno'] == 0) {
               $this->cartLog('WRITE=MERGE tb=order_data id=' . (int) $existing['id_order_data']
                  . ' jumlah ' . (int) $existing['jumlah'] . ' -> ' . $newJumlah
                  . ' produk_code=' . substr($produk_code, 0, 40));
               $this->model('Log')->write($this->userData['user'] . " Add Order Qty +" . (int) $jumlah . " Success!");
               echo $do['errno'];
            } else {
               $this->cartLog('WRITE=FAIL MERGE tb=order_data err=' . substr((string) $do['error'], 0, 80));
               print_r($do['error']);
               exit();
            }
            return;
         }

         // If this is part of a paket, ensure harga field is set to 0 at insert time
         $harga_insert = 0;
         if ((int)$afiliasi === 0) {
            $cols = 'ref, id_pelanggan, id_pelanggan_jenis, id_penerima, status_order, detail_harga, produk, id_toko, id_produk, produk_code, produk_detail, spk_dvs, jumlah, id_user, note, note_spk, paket_ref, paket_group, price_locker, harga_paket, pj, pending_spk, harga, paket_qty';
            $vals = "'" . $ref . "'," . $id_pelanggan . "," . $id_pelanggan_jenis . "," . $id_penerima . ",0,'" . $detailHarga_ . "','" . $produk_name . "'," . $this->userData['id_toko'] . "," . $id_produk . ",'" . $produk_code . "','" . $produk_detail . "','" . $spkDVS_ . "'," . $jumlah . "," . $this->userData['id_user'] . ",'" . $note . "','" . $spkNote_ . "','" . $paket_ref . "','" . $paket_group . "'," . $price_locker . "," . $harga_paket . "," . $pj . ",'" . $spkR_ . "'," . $harga_insert . "," . $paket_qty;
         } else {
            $cols = 'ref, id_pelanggan, id_pelanggan_jenis, id_penerima, detail_harga, produk, id_toko, id_produk, produk_code, produk_detail, spk_dvs, jumlah, id_user, note, note_spk, id_afiliasi, status_order, paket_ref, paket_group, price_locker, harga_paket, pj, pending_spk, harga, paket_qty';
            $vals = "'" . $ref . "'," . $id_pelanggan . "," . $id_pelanggan_jenis . "," . $id_penerima . ",'" . $detailHarga_ . "','" . $produk_name . "'," . $this->userData['id_toko'] . "," . $id_produk . ",'" . $produk_code . "','" . $produk_detail . "','" . $spkDVS_ . "'," . $jumlah . "," . $this->userData['id_user'] . ",'" . $note . "','" . $spkNote_ . "'," . $afiliasi . ",1,'" . $paket_ref . "','" . $paket_group . "'," . $price_locker . "," . $harga_paket . "," . $pj . ",'" . $spkR_ . "'," . $harga_insert . "," . $paket_qty;
         }

         $do = $this->db(0)->insertCols('order_data', $cols, $vals);
         if ($do['errno'] == 0) {
            $newId = (int) $this->db(0)->scalar("SELECT LAST_INSERT_ID()");
            $this->cartLog('WRITE=INSERT tb=order_data id=' . $newId
               . ' jumlah=' . (int) $jumlah
               . ' produk_code=' . substr($produk_code, 0, 40));
            $this->model('Log')->write($this->userData['user'] . " Add Order Success!");
            echo $do['errno'];
         } else {
            $this->cartLog('WRITE=FAIL INSERT tb=order_data err=' . substr((string) $do['error'], 0, 80));
            print_r($do['error']);
            exit();
         }
      } finally {
         $this->releaseOrderAddLock($lockParts);
      }
   }

   function add_barang($id_jenis_pelanggan, $price_locker = 0, $paket_ref = "", $id_sumber = 0, $harga_paket = 0, $paket_group = "", $paket_qty = 0)
   {
      if ($this->cartLogSrc !== 'paket') {
         $this->cartLog('ENTER ep=add_barang ' . $this->cartPayloadSummary());
      }
      if (!$this->claimOrderAddIdempotency()) {
         $this->cartLog('IDEM=REJECT ep=add_barang');
         echo 0;
         exit();
      }

      $ref = "";
      $cs_id = 0;
      $id_target = 0;
      
      if (isset($_SESSION['edit'][$this->userData['id_user']])) {
         $dEdit = $_SESSION['edit'][$this->userData['id_user']];
         $ref = $dEdit[0];
         
         // If id_jenis_pelanggan not provided (0), get from session
         if ($id_jenis_pelanggan == 0 && isset($dEdit[1])) {
            $id_jenis_pelanggan = $dEdit[1];
         }
         
         // Use helper to get cs_id and id_target
         $refMeta = $this->getRefMetadata($ref);
         $cs_id = $refMeta['cs_id'];
         $id_target = $refMeta['id_pelanggan'];
         
         // Fallback to session data if not found
         if ($cs_id == 0 && isset($dEdit[5]) && $dEdit[5] > 0) {
            $cs_id = $dEdit[5];
         }
         if ($id_target == 0 && isset($dEdit[3]) && $dEdit[3] > 0) {
            $id_target = $dEdit[3];
         }
      }

      // Otorisasi ref: item tidak boleh ditambahkan ke ref milik toko lain.
      if ($ref !== '' && !$this->assertRefOwner($ref)) {
         $this->cartLog('OUT=ref_owner_denied ep=add_barang ref=' . $ref);
         echo "REF_MILIK_TOKO_LAIN";
         exit();
      }

      $id_barang = $_POST['kode'];
      $qty = (int) ($_POST['qty'] ?? 0);
      $sds = $_POST['sds'];
      $sn =  $this->cleanSn($_POST['sn'] ?? '');
      $sn_c = 0;
      if (strlen($sn) > 0) {
         $sn_c = 1;
      }

      if ($qty < 1) {
         $this->cartLog('OUT=qty_invalid ep=add_barang qty=' . $qty);
         echo "Jumlah minimal 1";
         exit();
      }

      if ($this->cartLogSrc !== 'paket') {
         if (!$this->claimCartContentDedupe('add_barang', [
            (string) $ref,
            (string) $id_barang,
            (string) $qty,
            (string) $sds,
            (string) $sn,
            (string) $paket_ref,
         ])) {
            echo 0;
            exit();
         }
      }

      if ($id_sumber == 0) {
         $id_sumber = $this->userData['id_toko'];
      }

      if (isset($_POST['id_paket']) && $_POST['id_paket'] <> "") {
         $paketGet = explode("-", $_POST['id_paket']);
         $where = $paketGet[1] . " = " . $paketGet[0];
         $link_paket = $this->db(0)->get_where_row($paketGet[2], $where);
         $paket_ref = $link_paket['paket_ref'];
         $paket_group = $link_paket['paket_group'];
      }

      // id_sumber hanya boleh toko login, atau toko pemilik paket yang dipakai
      // (paket lintas toko yang resmi). Selain itu = manipulasi parameter.
      $myToko = (int) $this->userData['id_toko'];
      if ((int) $id_sumber !== $myToko) {
         $paketOwner = 0;
         if (trim((string) $paket_ref) !== "") {
            $pRow = $this->db(0)->get_where_row('paket_main', "id = '" . addslashes($paket_ref) . "'");
            if (is_array($pRow) && isset($pRow['id_toko'])) {
               $paketOwner = (int) $pRow['id_toko'];
            }
         }
         if ($paketOwner !== (int) $id_sumber) {
            $this->cartLog('OUT=id_sumber_invalid ep=add_barang sumber=' . $id_sumber . ' paket=' . $paket_ref);
            echo "ID_SUMBER_TIDAK_VALID";
            exit();
         }
      }

      $lockParts = [$ref, 'barang', $id_barang, $sn, $sds, $paket_ref, $paket_group];
      if (!$this->acquireOrderAddLock($lockParts)) {
         $this->cartLog('LOCK=BUSY ep=add_barang kode=' . $id_barang);
         echo "Input masih diproses. Tunggu sebentar lalu coba lagi.";
         exit();
      }

      try {
         $existing = $this->findExistingBarangRow($ref, $id_barang, $sn, $sds, $paket_ref, $paket_group);

      $barang = $this->db(0)->get_where_row('master_barang', "id = '" . $id_barang . "'");
      $harga = $barang['harga_' . $id_jenis_pelanggan];
      // if this item is part of a paket, keep harga_jual at 0
      if ($paket_ref <> "") {
         $harga = 0;
      }

      // Barang limited: stok tidak boleh minus
      if (isset($barang['limited']) && $barang['limited'] == 1) {
         $sisa = $this->data('Barang')->sisa_stok($id_barang, $id_sumber, $sn, $sds);
         if ($sisa < $qty) {
            $this->cartLog('OUT=stok_kurang ep=add_barang kode=' . $id_barang . ' sisa=' . $sisa . ' qty=' . $qty);
            echo "Stok tidak mencukupi. Tersedia: " . $sisa;
            exit();
         }
      }

         if ($existing) {
            // SN unik: tidak boleh ditambah / digabung qty
            if ($sn_c === 1 || strlen(trim($sn)) > 0) {
               $this->cartLog('OUT=sn_dupe ep=add_barang kode=' . $id_barang . ' sn=' . substr($sn, 0, 20));
               echo "Barang dengan SN yang sama sudah ada di cart.";
               exit();
            }

            $newQty = (int) $existing['qty'] + (int) $qty;
            $set = "qty = " . $newQty;
            if ((int) $paket_qty > 0) {
               $set .= ", paket_qty = " . ((int) ($existing['paket_qty'] ?? 0) + (int) $paket_qty);
            }
            $do = $this->db(0)->update('master_mutasi', $set, 'id = ' . (int) $existing['id']);
            $this->cartLog('WRITE=MERGE tb=master_mutasi id=' . (int) $existing['id']
               . ' qty ' . (int) $existing['qty'] . ' -> ' . $newQty
               . ' kode=' . $id_barang);
            echo $do['errno'] == 0 ? 0 : $do['error'];
            return;
         }

      $cols = 'ref, jenis, jenis_target, id_barang, id_sumber, id_target, qty, sds, sn, sn_c, user_id, cs_id, harga_jual, price_locker, paket_ref, paket_group, harga_paket, paket_qty';
      $vals = "'" . $ref . "',2," . $id_jenis_pelanggan . "," . $id_barang . ",'" . $id_sumber . "'," . $id_target . "," . $qty . "," . $sds . ",'" . $sn . "'," . $sn_c . "," . $this->userData['id_user'] . "," . $cs_id . "," . $harga . "," . $price_locker . ",'" . $paket_ref . "','" . $paket_group . "'," . $harga_paket . "," . $paket_qty;
      $do = $this->db(0)->insertCols('master_mutasi', $cols, $vals);
      if ($do['errno'] == 0) {
         $newId = (int) $this->db(0)->scalar("SELECT LAST_INSERT_ID()");
         $this->cartLog('WRITE=INSERT tb=master_mutasi id=' . $newId . ' qty=' . (int) $qty . ' kode=' . $id_barang);
      } else {
         $this->cartLog('WRITE=FAIL INSERT tb=master_mutasi err=' . substr((string) $do['error'], 0, 80));
      }
      echo $do['errno'] == 0 ? 0 : $do['error'];
      } finally {
         $this->releaseOrderAddLock($lockParts);
      }
   }

   function load_detail($produk)
   {
      $data = [];
      $dp = $this->db(0)->get_where_row('produk', "id_produk = " . $produk);
      $data = unserialize($dp['produk_detail']);
      $spkNote = [];
      foreach ($this->dSPK as $sd) {
         if ($sd['id_produk'] == $produk) {
            $spkNote[$sd['id_divisi']] = "";
         }
      }

      $data_ = [];
      $varian = [];
      foreach ($data as $d) {
         $groupName = "";
         $data_item = [];
         if (isset($this->dDetailGroup[$d])) {
            $dg = $this->dDetailGroup[$d];
            if (isset($this->dDetailItem_1[$dg['id_detail_group']])) {
               $data_item = $this->dDetailItem_1[$dg['id_detail_group']];
               foreach ($data_item as $di) {
                  if (isset($this->dDetailItemVarian_1[$di['id_detail_item']])) {
                     $varian[$di['id_detail_item']] = $this->dDetailItemVarian_1[$di['id_detail_item']];
                  }
               }
            }
            $groupName = $dg['detail_group'];
         }
         $data_[$d]['name'] = $groupName;
         $data_[$d]['item'] = $data_item;
      }

      $data_['detail'] = $data_;
      $data_['varian'] = $varian;
      $data_['spkNote'] = $spkNote;
      $data_['spk_pending'] = $this->db(0)->get('spk_pending', 'id_divisi', 1);
      $data_['divisi'] = $this->db(0)->get('divisi', 'id_divisi');
      $this->view(__CLASS__ . "/detail", $data_);
   }

   function load_detail_barang($produk, $id_pelanggan_jenis)
   {
      $data['user'] = $this->db(0)->get('user', 'id_user');
      $data['stok'] = $this->data('Barang')->stok_data($produk, $this->userData['id_toko']);
      $data['stok_gudang'] = $this->data('Barang')->stok_data($produk, 0);
      $data['id_pelanggan_jenis'] = $id_pelanggan_jenis;
      $barang = $this->db(0)->get_where_row('master_barang', "id = '" . $produk . "'");
      $data['limited'] = isset($barang['limited']) && $barang['limited'] == 1;
      $code = (string)($barang['code'] ?? '');
      $data['code_prefix'] = strtoupper(substr($code, 0, 2));
      $data['is_bonus'] = ($data['code_prefix'] === 'B1');
      $this->view(__CLASS__ . "/detail_barang", $data);
   }

   function add_price($id_pelanggan_jenis)
   {
      if ($id_pelanggan_jenis == 100) {
         $id_pelanggan_jenis = 2;
      }

      $harga_code = $_POST['harga_code'];
      $harga = $_POST['harga'];
      $id_produk = $_POST['id_produk'];

      $cs_id = $this->userData['id_user'];
      $cols_ph = "id_barang, price, user_id";
      $id_barang = $id_produk . $harga_code;
      $vals_ph = "'" . $id_barang . "'," . $harga . "," . $cs_id;

      $do = $this->data('Harga')->setPrice($this->userData['id_toko'], $id_produk, $harga_code, $id_pelanggan_jenis, $harga, $cs_id);
      if (isset($do['errno']) && $do['errno'] <> 0) {
         echo $do['error'];
         exit();
      }

      $price_history = $this->db(0)->insertCols('price_history', $cols_ph, $vals_ph);
      if ($price_history['errno'] <> 0) {
         echo $price_history['error'];
         exit();
      }

      $this->dataSynchrone();
   }

   function add_price_barang($id_pelanggan_jenis)
   {
      //Hanya Kasir dan ABF
      if (!in_array($this->userData['user_tipe'], PV::PRIV[2]) && $this->userData['id_toko'] == 1) {
         echo "Selain kasir, tidak di izinkan menambah/merubah harga";
         exit();
      }

      if ($id_pelanggan_jenis == 100) {
         $id_pelanggan_jenis = 2;
      }

      $code = $_POST['code_barang'];
      $harga = $_POST['harga'];

      $cols_ph = "id_barang, price, user_id";
      $id_barang = $code;
      $cs_id = $this->userData['id_user'];
      $vals_ph = "'" . $id_barang . "'," . $harga . "," . $cs_id;

      $price_history = $this->db(0)->insertCols('price_history', $cols_ph, $vals_ph);
      if ($price_history['errno'] <> 0) {
         echo $price_history['error'];
         exit();
      }

      $where_ref = "''";
      if (isset($_SESSION['edit'][$this->userData['id_user']])) {
         $where_ref = "'" . $_SESSION['edit'][$this->userData['id_user']][0] . "', ''";
      }
      $where = "id_barang = '" . $code . "' AND stat <> 2 AND ref IN (" . $where_ref . ")";
      $set = "harga_jual = " . $harga;
      $update = $this->db(0)->update("master_mutasi", $set, $where);

      if ($update['errno'] == 0) {
         $where = "id = '" . $code . "'";
         $set = "harga_" . $id_pelanggan_jenis . " = " . $harga;
         $update = $this->db(0)->update("master_barang", $set, $where);
         echo ($update['errno'] <> 0) ? $update['error'] : $update['errno'];
      } else {
         echo $update['error'];
      }
   }

   function diskon($id_pelanggan_jenis = null)
   {
      $parts = explode("_", $_POST['parse']);
      if (count($parts) < 2) {
         echo "Format parse tidak valid!";
         exit();
      }
      $id_order_data = (int) $parts[0];
      $kl = count($parts) > 2 ? implode("_", array_slice($parts, 1, -1)) : $parts[1];
      $diskon = (int) $_POST['diskon'];

      // Validasi server-side: harga komponen dihitung ulang lewat Harga::lookup
      // (exact -> generik, resolved toko pemilik), bukan nilai dari parse client.
      $where = "id_order_data = " . $id_order_data;
      $row = $this->db(0)->get_cols_where('order_data', 'detail_harga, id_toko, id_produk, id_pelanggan_jenis, id_afiliasi, id_user_afiliasi, cancel', $where, 0);
      if (!isset($row['detail_harga'])) {
         echo "Data order tidak ditemukan";
         exit();
      }
      if ($this->orderRowAffLocked($row)) {
         echo "Diskon tidak dapat diubah: item sudah dikonfirmasi afiliasi.";
         exit();
      }
      $detail = @unserialize($row['detail_harga']);
      if (!is_array($detail) || !isset($detail[$kl]['c_h'])) {
         echo "Detail harga tidak ditemukan";
         exit();
      }

      // Jenis pelanggan mengikuti halaman cart yang sedang dibuka (sama seperti
      // harga yang tampil), bukan kolom order_data.id_pelanggan_jenis. Kolom itu
      // masih 0 untuk item yang baru ditambahkan sebelum checkout, sehingga
      // lookup bisa memakai tier harga yang salah dan gagal menemukan harga.
      $jenis = $id_pelanggan_jenis === null
         ? $this->normalizeCustomerType((int) $row['id_pelanggan_jenis'])
         : $this->normalizeCustomerType((int) $id_pelanggan_jenis);
      $data_harga = $this->data('Harga')->resolved((int) $row['id_toko']);
      $harga = $this->data('Harga')->lookup($data_harga, $detail[$kl]['c_h'], (int) $row['id_produk'], $jenis);
      if ($harga === null) {
         $harga = (int) ($detail[$kl]['h'] ?? 0);
      }

      if ($harga <= 0) {
         echo "Harga komponen belum tersedia, tidak dapat memberi diskon!";
         exit();
      }
      if ($diskon > $harga) {
         echo "Diskon tidak boleh melebihi harga!";
         exit();
      }

      $detail[$kl]['d'] = $diskon;
      $detail_ = serialize($detail);

      $set = "detail_harga = '" . $detail_ . "'";
      $update = $this->db(0)->update("order_data", $set, $where);
      echo ($update['errno'] <> 0) ? $update['error'] : $update['errno'];

      $this->dataSynchrone();
   }

   function diskon_barang()
   {
      $parse = explode("_", $_POST['id_barang_diskon']);
      $diskon = $_POST['diskon'];
      $harga = $parse[1];

      if ($diskon > $harga) {
         echo "Diskon tidak boleh melebihi harga";
         exit();
      }

      $where = "id = " . $parse[0];
      $set = "diskon = '" . $diskon . "'";
      $update = $this->db(0)->update("master_mutasi", $set, $where);
      echo $update['errno'] <> 0 ? $update['error'] : 0;
   }

   function proses($id_pelanggan_jenis, $id_pelanggan = 0, $ref = "")
   {
      $id_user_afiliasi = 0;
      $affiliatePriceSnapshots = [];
      if (isset($_GET['id_karyawan']) && intval($_GET['id_karyawan']) > 0) {
         $id_karyawan = intval($_GET['id_karyawan']);
      }

      if (isset($_POST['id_karyawan_aff'])) {
         $id_user_afiliasi = $_POST['id_karyawan_aff'];
         if (isset($_POST['id_pelanggan'])) {
            $id_pelanggan = $_POST['id_pelanggan'];
         }
      }

      if ($id_user_afiliasi <> 0) {
         // Proses dari Buka_Order_Aff hanya boleh menyentuh item yang memang
         // dialihkan ke toko afiliasi yang sedang login dan masih menunggu.
         $affiliateWhere = "ref = '" . addslashes($ref) . "'"
            . " AND cancel = 0"
            . " AND id_penerima <> 0"
            . " AND (id_user_afiliasi = 0 OR status_order = 1)"
            . " AND id_afiliasi = " . (int)$this->userData['id_toko'];
         $data['order'] = $this->db(0)->get_where('order_data', $affiliateWhere);
         $affiliateRows = $data['order'];

         if (count($affiliateRows) === 0) {
            echo 'ITEM_AFILIASI_TIDAK_DITEMUKAN';
            exit();
         }

         // Penerimaan afiliasi hanya boleh diproses jika seluruh komponen
         // mempunyai harga Rekanan (harga_2). Validasi server tidak boleh
         // bergantung pada tombol disabled di browser.
         //
         // Urutan cek: harga toko tujuan afiliasi dulu, baru global sebagai
         // fallback (di dalam tiap sumber tetap exact -> generik).
         $tagihanStores = $this->db(0)->get_where('toko', 'tagihan_afiliasi = 1', 'id_toko');
         $globalPrices = $this->data('Harga')->resolved(0);
         $storePrices = $this->db(0)->get_where('produk_harga_toko', 'id_toko = ' . (int)$this->userData['id_toko']);
         $missingPartnerPrices = [];
         foreach ($affiliateRows as $affiliateRow) {
            // Harga Rekanan hanya wajib bila toko asal mengaktifkan Tagihan Afiliasi.
            if (!isset($tagihanStores[(int)$affiliateRow['id_toko']])) {
               continue;
            }
            $details = @unserialize($affiliateRow['detail_harga'] ?? '');
            if (!is_array($details)) {
               $missingPartnerPrices[] = $affiliateRow['produk'] . ' (detail harga tidak valid)';
               continue;
            }
            $snapshotUnitPrice = 0;
            foreach ($details as $detail) {
               // 1) Harga toko tujuan afiliasi (produk_harga_toko).
               $selectedPrice = $this->data('Harga')->lookup(
                  $storePrices,
                  $detail['c_h'] ?? '',
                  $affiliateRow['id_produk'],
                  2
               );

               // 2) Fallback ke harga global (produk_harga).
               if ($selectedPrice === null) {
                  $selectedPrice = $this->data('Harga')->lookup(
                     $globalPrices,
                     $detail['c_h'] ?? '',
                     $affiliateRow['id_produk'],
                     2
                  );
               }

               if ($selectedPrice === null) {
                  $missingPartnerPrices[] = ($detail['n_b'] ?? $detail['n_v'] ?? $detail['c_h'] ?? 'Detail')
                     . ' [' . ($detail['c_h'] ?? '-') . ']';
               } else {
                  $snapshotUnitPrice += $selectedPrice;
               }
            }
            $affiliatePriceSnapshots[(int)$affiliateRow['id_order_data']] = $snapshotUnitPrice;
         }
         if (count($missingPartnerPrices) > 0) {
            echo 'HARGA_REKANAN_BELUM_LENGKAP: ' . implode(', ', array_unique($missingPartnerPrices));
            exit();
         }
      }

      if ($id_pelanggan_jenis == 100) {
         $stok_order = 1;
      } else {
         $stok_order = 0;
      }

      if (isset($_SESSION['edit'][$this->userData['id_user']])) {
         $dEdit = $_SESSION['edit'][$this->userData['id_user']];
         $ref = $dEdit[0];
         if (isset($_POST['id_pelanggan']) && $_POST['id_pelanggan'] <> "") {
            $id_pelanggan = $_POST['id_pelanggan'];
         }

         if (isset($_POST['id_karyawan']) && $_POST['id_karyawan'] <> "") {
            $id_karyawan = $_POST['id_karyawan'];
         }

         if ((!isset($id_karyawan) || $id_karyawan == 0) && isset($dEdit[5]) && $dEdit[5] > 0) {
            $id_karyawan = $dEdit[5];
         }

         if ($id_pelanggan == 0 && isset($dEdit[3]) && $dEdit[3] > 0) {
            $id_pelanggan = $dEdit[3];
         }
         $where_order = "(ref = '" . $ref . "' AND cancel <> 1) OR (id_toko = " . $this->userData['id_toko'] . " AND id_user = " . $this->userData['id_user'] . " AND id_pelanggan = 0)";
         $where_barang = "(ref = '" . $ref . "' AND stat <> 2) OR (id_sumber = " . $this->userData['id_toko'] . " AND user_id = " . $this->userData['id_user'] . " AND id_target = 0 AND jenis = 2)";
      } else {
         if ($id_user_afiliasi == 0) {
            if (!empty($ref)) {
               $where_order = "ref = '" . $ref . "' AND cancel <> 1";
               $where_barang = "ref = '" . $ref . "' AND stat <> 2";
               $row_od = $this->db(0)->get_where_row('order_data', "ref = '" . $ref . "' LIMIT 1");
               if (isset($row_od['id_pelanggan']) && $row_od['id_pelanggan'] <> 0) {
                  $id_pelanggan = $row_od['id_pelanggan'];
               } else {
                  $row_mm = $this->db(0)->get_where_row('master_mutasi', "ref = '" . $ref . "' LIMIT 1");
                  if (isset($row_mm['id_target']) && $row_mm['id_target'] <> 0) {
                     $id_pelanggan = $row_mm['id_target'];
                  }
               }
               if (!isset($id_karyawan) || $id_karyawan == 0) {
                  if (isset($row_od['id_penerima']) && $row_od['id_penerima'] <> 0) {
                     $id_karyawan = $row_od['id_penerima'];
                  } else {
                     $row_mm_k = $this->db(0)->get_where_row('master_mutasi', "ref = '" . $ref . "' AND cs_id <> 0 LIMIT 1");
                     if (isset($row_mm_k['cs_id']) && $row_mm_k['cs_id'] <> 0) {
                        $id_karyawan = $row_mm_k['cs_id'];
                     }
                  }
               }
            } else {
               if (isset($_POST['id_pelanggan']) && $_POST['id_pelanggan'] <> "") {
                  $id_pelanggan = $_POST['id_pelanggan'];
               } else {
                  if (isset($_POST['new_customer']) || isset($_POST['hp'])) {
                     $hp = isset($_POST['hp']) ? $_POST['hp'] : '';
                     if (strlen($hp) > 0) {
                        $hp = $this->data('Validasi')->valid_wa($hp);
                        if ($hp == false) {
                           echo "Nomor HP tidak valid";
                           exit();
                        }
                     }
                     $nama = strtoupper(isset($_POST['new_customer']) ? $_POST['new_customer'] : '');
                     if (strlen($nama) == 0) {
                        echo "Lengkapi Nama Customer";
                        exit();
                     }
                     $cek_pelanggan = $this->db(0)->get_where_row('pelanggan', "UPPER(nama) = '" . addslashes($nama) . "' AND no_hp = '" . addslashes($hp) . "' AND id_toko = " . $this->userData['id_toko']);
                     if (isset($cek_pelanggan['id_pelanggan'])) {
                        $id_pelanggan = $cek_pelanggan['id_pelanggan'];
                     } else {
                        $get_lastID = $this->db(0)->get_cols('pelanggan', 'MAX(id_pelanggan) as max', 0);
                        $id_pelanggan = $get_lastID['max'] + 1;
                        $cols = 'id_pelanggan, id_toko, nama, no_hp, id_pelanggan_jenis, en';
                        $vals = $id_pelanggan . ", '" . $this->userData['id_toko'] . "', '" . addslashes($nama) . "', '" . addslashes($hp) . "', " . $id_pelanggan_jenis . ", 1";
                        $do = $this->db(0)->insertCols('pelanggan', $cols, $vals);
                        if ($do['errno'] <> 0) {
                           echo $do['error'];
                           exit();
                        }
                     }
                  }
               }
               if (isset($_POST['id_karyawan'])) {
                  $id_karyawan = $_POST['id_karyawan'];
               }
               $where_order = "id_toko = " . $this->userData['id_toko'] . " AND id_user = " . $this->userData['id_user'] . " AND id_pelanggan = 0";
               $where_barang = "id_sumber = " . $this->userData['id_toko'] . " AND user_id = " . $this->userData['id_user'] . " AND id_target = 0 AND jenis = 2";
               $n_ref = [];
               $where_n = "id_toko = " . $this->userData['id_toko'] . " AND insertTime LIKE '" . date("Y") . "-" . date('m') . "-%' AND ref <> '' GROUP BY ref";
               $n_ref =  $this->db(0)->get_cols_where('order_data', 'ref', $where_n, 1, 'ref');
               $n2_ref = [];
               $where_n2 = "id_sumber = " . $this->userData['id_toko'] . " AND jenis = 2 AND insertTime LIKE '" . date("Y") . "-" . date('m') . "-%' AND ref <> '' GROUP BY ref";
               $n2_ref =  $this->db(0)->get_cols_where('master_mutasi', 'ref', $where_n2, 1, 'ref');
               foreach ($n2_ref as $key => $n2) {
                  if (isset($n_ref[$key])) {
                     unset($n2_ref[$key]);
                  }
               }
               $qty_ref = count($n_ref) + count($n2_ref);
               $qty_ref += 1;
               $qty_ref = substr($qty_ref, -4);
               $nv = str_pad($qty_ref, 4, "0", STR_PAD_LEFT);
               $ref = $this->userData['id_toko'] . date("ymd") . rand(0, 9) . $nv;
            }
         }
      }

      // Otorisasi: proses non-afiliasi hanya untuk ref milik toko login.
      // Cabang afiliasi punya filter id_afiliasi sendiri di atas.
      if ($id_user_afiliasi == 0 && trim((string) $ref) !== '') {
         if (!$this->assertRefOwner($ref)) {
            echo 'REF_MILIK_TOKO_LAIN';
            exit();
         }
         $creator = $this->refCreator($ref);
         if ($creator > 0 && $creator !== (int) $this->userData['id_user']) {
            echo 'BUKAN_PEMBUAT_ORDER';
            exit();
         }
      }

      // Kategori pada transaksi menentukan harga serta kolom jenis_target.
      // Jangan biarkan nilainya berbeda dengan kategori master pelanggan,
      // karena piutang kemudian dikelompokkan berdasarkan kedua sumber data itu.
      if ($id_user_afiliasi == 0 && (int) $id_pelanggan_jenis !== self::CUSTOMER_TYPE_STOK) {
         $pelanggan = $this->db(0)->get_where_row(
            'pelanggan',
            'id_pelanggan = ' . (int) $id_pelanggan . ' AND id_toko = ' . (int) $this->userData['id_toko']
         );

         if (!isset($pelanggan['id_pelanggan'])) {
            echo 'VALIDASI_JENIS_PELANGGAN: Pelanggan tidak ditemukan untuk toko ini.';
            exit();
         }

         $jenisMaster = (int) $pelanggan['id_pelanggan_jenis'];
         if ($jenisMaster !== (int) $id_pelanggan_jenis) {
            echo 'VALIDASI_JENIS_PELANGGAN: ' . strtoupper($pelanggan['nama'])
               . ' tercatat sebagai ' . $this->customerTypeLabel($jenisMaster)
               . ', sedangkan transaksi ini adalah ' . $this->customerTypeLabel($id_pelanggan_jenis)
               . '. Pilih pelanggan dengan kategori yang sesuai atau perbarui master pelanggan terlebih dahulu.';
            exit();
         }
      }

      $data['paket'] = $this->db(0)->get('paket_main', "id");

      $total_per_paket = [];
      $harga_paket = [];
      $paket_qty = [];
      $id_margin = [];
      $paket_ready = true;

      if ($id_user_afiliasi == 0) {
         $data['barang'] = $this->db(0)->get('master_barang', 'id');
         $data['order'] = $this->db(0)->get_where('order_data', $where_order);
         $data['mutasi'] = $this->db(0)->get_where('master_mutasi', $where_barang);

         $default_cs_id = 0;
         foreach ($data['order'] as $od_) {
            if ($od_['ref'] <> '' && isset($od_['id_penerima']) && $od_['id_penerima'] <> 0) {
               $default_cs_id = $od_['id_penerima'];
               break;
            }
         }
         if ($default_cs_id == 0) {
            foreach ($data['mutasi'] as $mm_) {
               if ($mm_['ref'] <> '' && isset($mm_['cs_id']) && $mm_['cs_id'] <> 0) {
                  $default_cs_id = $mm_['cs_id'];
                  break;
               }
            }
         }

         foreach ($data['mutasi'] as $dbr) {
            $id_sumber = $dbr['id_sumber'];
            $id_barang = $dbr['id_barang'];

            if ($dbr['ref'] <> '' && isset($dbr['cs_id']) && $dbr['cs_id'] > 0) {
               $id_karyawan = $dbr['cs_id'];
            }

            $qty = $dbr['qty'];
            $sn =  $dbr['sn'];

            if ($dbr['price_locker'] == 1) {
               if ($data['paket'][$dbr['paket_ref']]['harga_' . $id_pelanggan_jenis] == 0) {
                  $paket_ready = false;
               }

               $harga_paket[$dbr['paket_ref']] = $data['paket'][$dbr['paket_ref']]['harga_' . $id_pelanggan_jenis];
               $id_margin[$dbr['paket_ref']]['id'] = $dbr['id'];
               $id_margin[$dbr['paket_ref']]['primary'] = 'id';
               $id_margin[$dbr['paket_ref']]['tb'] = 'master_mutasi';

               $get = $this->db(0)->get_where_row('paket_mutasi', "paket_ref = '" . $dbr['paket_ref'] . "' AND price_locker = 1");
               if (isset($get['qty'])) {
                  $paket_qty = $dbr['qty'] / $get['qty'];
                  $id_margin[$dbr['paket_ref']]['qty'] = $paket_qty;
               }
            }

            if (strlen($dbr['paket_ref']) > 0) {
               $db = $data['barang'][$id_barang];
               if (isset($total_per_paket[$dbr['paket_ref']])) {
                  $total_per_paket[$dbr['paket_ref']] += ($db['harga_' . $id_pelanggan_jenis] * $dbr['qty']);
               } else {
                  $total_per_paket[$dbr['paket_ref']] = ($db['harga_' . $id_pelanggan_jenis] * $dbr['qty']);
               }
            }

            if ($id_sumber == 0) {
               $id_sumber = $this->userData['id_toko'];
            }
         }
      }
      //===========================

      // Gerbang utama: saat inject ke order_data, harga toko pemilik order
      // ($do['id_toko']) adalah sumber utama; resolved() menimpa global dengan
      // harga toko, global hanya fallback bila harga toko tidak ada atau 0.
      $hargaByToko = [];

      $detail_harga = [];
      foreach ($data['order'] as $do) {
         // Item yang sudah dikonfirmasi toko afiliasi tidak diubah lagi:
         // harga, detail, qty, dan statusnya dibiarkan seperti saat konfirmasi.
         if ($this->orderRowAffLocked($do)) {
            continue;
         }
         if ($id_pelanggan_jenis == 100 && $id_user_afiliasi == 0) {
            $b_code = str_replace(['-', '&', '#'], '', $do['produk_code']);
            $barang = $this->db(0)->get_where_row('master_barang', "code = '" . $b_code . "'");
            if (!isset($barang['product_name'])) {
               echo "Nama Barang belum di tentukan";
               exit();
            }
         }

         if ($do['ref'] <> '' && isset($do['id_penerima']) && $do['id_penerima'] > 0) {
            $id_karyawan = $do['id_penerima'];
         }

         if (strlen($do['paket_ref']) > 0 && $id_user_afiliasi == 0) {
            if ($do['price_locker'] == 1) {
               if ($data['paket'][$do['paket_ref']]['harga_' . $id_pelanggan_jenis] == 0) {
                  $paket_ready = false;
               }

               $harga_paket[$do['paket_ref']] = $data['paket'][$do['paket_ref']]['harga_' . $id_pelanggan_jenis];
               $id_margin[$do['paket_ref']]['id'] = $do['id_order_data'];
               $id_margin[$do['paket_ref']]['primary'] = 'id_order_data';
               $id_margin[$do['paket_ref']]['tb'] = 'order_data';

               $get = $this->db(0)->get_where_row('paket_order', "paket_ref = '" . $do['paket_ref'] . "' AND price_locker = 1");
               if (isset($get['jumlah'])) {
                  $paket_qty = $do['jumlah'] / $get['jumlah'];
                  $id_margin[$do['paket_ref']]['qty'] = $paket_qty;
               }
            }
         }

         if ($paket_ready == false) {
            echo "Harga paket belum ditentukan";
            exit();
         }

         $detail_harga = unserialize($do['detail_harga']);
         $countDH = count($detail_harga);
         $harga_code = $id_pelanggan_jenis;
         if ($id_pelanggan_jenis == 100) {
            $harga_code = 2;
         }
         $data_harga = $this->hargaForToko($hargaByToko, $do['id_toko']);
         foreach ($detail_harga as $kH => $dh_o) {
            $priceFound = $this->data('Harga')->lookup($data_harga, $dh_o['c_h'], $do['id_produk'], $harga_code);
            if ($priceFound !== null) {
               $countDH -= 1;
            }
         }

         // Skip customer price validation for paket items (they use harga_paket instead)
         // and for affiliate flow (only Rekanan price matters, checked earlier).
         $is_paket_item = !empty($do['paket_ref']) || !empty($do['paket_group']);
         if ($countDH <> 0 && !$is_paket_item && $id_user_afiliasi == 0) {
            echo "Lengkapi harga (" . $do['produk'] . ") terlebih dahulu!";
            exit();
         }
      }

      if (!isset($id_karyawan)) {
         // Try to get from order_data
         $get_ik = $this->db(0)->get_where_row('order_data', "ref = '" . $ref . "' AND id_penerima <> 0 LIMIT 1");
         if (isset($get_ik['id_penerima']) && $get_ik['id_penerima'] <> 0) {
            $id_karyawan = $get_ik['id_penerima'];
         }
         // Try to get from master_mutasi
         if (!isset($id_karyawan)) {
            $get_ik = $this->db(0)->get_where_row('master_mutasi', "ref = '" . $ref . "' AND cs_id <> 0 LIMIT 1");
            if (isset($get_ik['cs_id']) && $get_ik['cs_id'] <> 0) {
               $id_karyawan = $get_ik['cs_id'];
            }
         }
         // Fallback to POST if available
         if (!isset($id_karyawan) && isset($_POST['id_karyawan']) && $_POST['id_karyawan'] <> '') {
            $id_karyawan = $_POST['id_karyawan'];
         }
         // Final fallback: do not block, set 0
         if (!isset($id_karyawan)) {
            $id_karyawan = 0;
         }
      }

      // Insert ke tabel ref hanya jika belum ada (hindari duplikasi saat update edit)
      if ($id_user_afiliasi == 0 && !empty($ref)) {
         $exists_ref = $this->db(0)->count_where('ref', "ref = '" . $ref . "'");
         if ($exists_ref == 0) {
            $cols = 'ref, id_toko';
            $vals = $ref . "," . $this->userData['id_toko'];
            $do = $this->db(0)->insertCols('ref', $cols, $vals);
            if ($do['errno'] <> 0 && $do['errno'] <> 1062) {
               echo $do['error'];
               exit();
            }
         }
      }

      if ($id_pelanggan_jenis == 100 && $id_user_afiliasi == 0) {
         $tujuan = $this->userData['id_toko'];
         $tanggal = date('Y-m-d');

         $cols = 'id, tipe, id_sumber, id_target, tanggal, user_id';
         $vals = "'" . $ref . "',2,0,'" . $tujuan . "','" . $tanggal . "'," . $this->userData['id_user'];
         $do = $this->db(0)->insertCols('master_input', $cols, $vals);
         if ($do['errno'] <> 0 && $do['errno'] <> 1062) {
            echo $do['error'];
            exit();
         }
      }

      $this->db(0)->update("pelanggan", "freq = freq+1", "id_pelanggan = " . $id_pelanggan);
      if ($id_karyawan > 0) {
         $this->db(0)->update("karyawan", "freq_cs = freq_cs+1", "id_karyawan = " . $id_karyawan);
      }

      if ($id_user_afiliasi == 0 && $id_pelanggan_jenis <> 100) {
         foreach ($data['mutasi'] as $dbr) {
            $id_barang = $dbr['id_barang'];
            $barang = $this->db(0)->get_where_row('master_barang', "id ='" . $id_barang . "'");

            $harga = $barang['harga_' . $id_pelanggan_jenis];

            if ($harga == 0) {
               echo "Harga " . trim($barang['brand'] . " " . $barang['model']) . " belum ditentukan";
               exit();
            }

            $id_sumber = $dbr['id_sumber'];
            $qty = $dbr['qty'];
            $sn =  $dbr['sn'];
            $sn_c = 0;
            if (strlen($sn) > 0) {
               $sn_c = 1;
            }

            $where = "id = " . $dbr['id'];
            // If this mutasi item belongs to a paket (paket_ref or paket_group), keep harga_jual = 0
            $harga_to_set = $harga;
            if ((isset($dbr['paket_ref']) && strlen($dbr['paket_ref']) > 0) || (isset($dbr['paket_group']) && strlen($dbr['paket_group']) > 0)) {
               $harga_to_set = 0;
            }
            // Build update set: if item has paket_ref/paket_group, do not update any price fields
            $base_set = "stat = 1, sn_c = " . $sn_c . ", cs_id = " . $id_karyawan . ", id_target = " . $id_pelanggan . ", jenis_target = " . $id_pelanggan_jenis . ", ref = '" . $ref . "'";
            if ((isset($dbr['paket_ref']) && strlen($dbr['paket_ref']) > 0) || (isset($dbr['paket_group']) && strlen($dbr['paket_group']) > 0)) {
               $set = $base_set;
            } else {
               $set = "harga_jual = " . $harga_to_set . ", " . $base_set;
            }
            $update = $this->db(0)->update("master_mutasi", $set, $where);
            if ($update['errno'] <> 0) {
               echo $update['error'];
               exit();
            }
         }
      }

      foreach ($data['order'] as $do) {
         $detail_harga = unserialize($do['detail_harga']);
         $harga = 0;
         $diskon = 0;
         $jumlah = $do['jumlah'];
         $harga_code = $id_pelanggan_jenis == 100 ? 2 : $id_pelanggan_jenis;
         $data_harga = $this->hargaForToko($hargaByToko, $do['id_toko']);

         foreach ($detail_harga as $key => $dh_o) {
            $diskon += ($dh_o['d'] * $jumlah);
            $priceFound = $this->data('Harga')->lookup($data_harga, $dh_o['c_h'], $do['id_produk'], $harga_code);
            if ($priceFound !== null) {
               $harga += $priceFound;
               $detail_harga[$key]['h'] = $priceFound;
               if (strlen($do['paket_ref']) > 0) {
                  if (isset($total_per_paket[$do['paket_ref']])) {
                     $total_per_paket[$do['paket_ref']] += ($detail_harga[$key]['h'] * $do['jumlah']);
                  } else {
                     $total_per_paket[$do['paket_ref']] = ($detail_harga[$key]['h'] * $do['jumlah']);
                  }
               }
            } else {
               $harga += $do['harga']; // Fallback to existing price if no match in master list
            }
         }

         // Logic: id_afiliasi → status_order=1. Saat proses mengisi id_user_afiliasi → status_order=0 (afiliasi terkonfirmasi)
         $has_affiliasi = isset($do['id_afiliasi']) && (int)$do['id_afiliasi'] <> 0;
         $is_our_affiliate = isset($do['id_afiliasi']) && (int)$do['id_afiliasi'] === (int)$this->userData['id_toko'];
         // Check if we're currently filling id_user_afiliasi (from Buka_Order_Aff POST), not the database value
         $we_fill_id_user_afiliasi = $has_affiliasi && $is_our_affiliate && (int)$id_user_afiliasi !== 0;

         if ($we_fill_id_user_afiliasi) {
            // Proses dari Buka_Order_Aff: mengisi id_user_afiliasi → status_order = 0
            $new_data_pending = "";
            if (strlen($do['pending_spk']) > 1) {
               $data_pending = unserialize($do['pending_spk']);
               foreach ($data_pending as $key => $val) {
                  $data_pending[$key] = str_replace("-p", "-r", $val);
               }

               $new_data_pending = serialize($data_pending);
            }

            $spkL = "";
            if (strlen($do['spk_dvs']) > 1 && strlen($do['pending_spk']) > 1) {
               $spk_list = unserialize($do['spk_dvs']);

               foreach ($spk_list as $key => $val) {
                  if ($val['status'] == 0) {
                     $spkL .=  "D-" . $key . "#";
                  }
               }
            }

            $set_afiliasi = "";
            if (!isset($do['id_user_afiliasi']) || (int)$do['id_user_afiliasi'] === 0) {
               $set_afiliasi = "id_user_afiliasi = " . intval($id_user_afiliasi) . ", ";
            }
            $st_order = ", status_order = 0, " . $set_afiliasi . "pending_spk = '" . $new_data_pending . "', spk_lanjutan = '" . $spkL . "'";
            $where = "id_order_data = " . $do['id_order_data'] . " AND id_afiliasi = " . $this->userData['id_toko'];
         } elseif ($has_affiliasi && !$is_our_affiliate && (!isset($do['id_user_afiliasi']) || (int)$do['id_user_afiliasi'] === 0)) {
            // Order dari affiliate toko lain dan id_user_afiliasi masih kosong → status_order = 1
            $st_order = ", status_order = 1";
            $where = "id_order_data = " . $do['id_order_data'];
         } else {
            $st_order = ", status_order = 0";
            $where = "id_order_data = " . $do['id_order_data'];
         }

         //SET ORDER, HARGA DAN AFILIASI
         $is_paket_item = (isset($do['paket_ref']) && strlen($do['paket_ref']) > 0) || (isset($do['paket_group']) && strlen($do['paket_group']) > 0);
         $effective_id_karyawan = $id_karyawan;
         if ($effective_id_karyawan == 0) {
            if (isset($default_cs_id) && $default_cs_id <> 0) {
               $effective_id_karyawan = $default_cs_id;
            } else {
               $row_k = $this->db(0)->get_where_row('order_data', "ref = '" . $ref . "' AND id_penerima <> 0 LIMIT 1");
               if (isset($row_k['id_penerima']) && $row_k['id_penerima'] <> 0) {
                  $effective_id_karyawan = $row_k['id_penerima'];
               }
            }
         }
         $set = "diskon = " . $diskon . ", detail_harga = '" . serialize($detail_harga) . "', id_penerima = " . $effective_id_karyawan . ", id_pelanggan = " . $id_pelanggan . ", id_pelanggan_jenis = " . $id_pelanggan_jenis . ", stok = " . $stok_order . $st_order;
         if (!$is_paket_item) {
            $set = "harga = " . $harga . ", " . $set;
         }
         if ($we_fill_id_user_afiliasi && isset($affiliatePriceSnapshots[(int)$do['id_order_data']])) {
            $set .= ", harga_tagihan_afiliasi = " . (int)$affiliatePriceSnapshots[(int)$do['id_order_data']]
               . ", harga_tagihan_afiliasi_at = '" . date('Y-m-d H:i:s') . "'";
         }
         $update = $this->db(0)->update("order_data", $set, $where);
         if ($update['errno'] <> 0) {
            echo $update['error'];
            exit();
         }

         //SET REF
         $where_ref = "id_order_data = " . $do['id_order_data'] . " AND ref = ''";
         $set_ref = "ref = '" . $ref . "'";
         $update_ref = $this->db(0)->update("order_data", $set_ref, $where_ref);
         if ($update_ref['errno'] <> 0) {
            echo $update_ref['error'];
            exit();
         }

         if ($id_pelanggan_jenis == 100 && $id_user_afiliasi == 0) {
            $b_code = str_replace(['-', '&', '#'], '', $do['produk_code']);
            $barang = $this->db(0)->get_where_row('master_barang', "code = '" . $b_code . "'");

            $qty = $do['jumlah'];
            $sn =  "";
            $id_sumber = 0;
            $id_barang = $barang['id'];
            $h_beli = $barang['harga'];
            $target_id = $this->userData['id_toko'];

            $cek_double = $this->db(0)->count_where("master_mutasi", "ref = '" . $ref . "' AND pid = " . $do['id_order_data']);
            if ($cek_double == 0) {
               $cols = 'ref, jenis, id_barang, id_sumber, id_target, harga_beli, qty, pid';
               $vals = "'" . $ref . "',0," . $id_barang . ",'" . $id_sumber . "','" . $target_id . "'," . $h_beli . "," . $qty . "," . $do['id_order_data'];
               $do = $this->db(0)->insertCols('master_mutasi', $cols, $vals);

               if ($do['errno'] <> 0) {
                  echo $do['error'];
                  exit();
               }
            }
         }
      }

      if ($id_user_afiliasi == 0) {
         $snapshotType = $this->normalizeCustomerType((int) $id_pelanggan_jenis);
         $snapshotLockers = [];
         foreach ($data['order'] as $orderRow) {
            if (!empty($orderRow['paket_ref']) && (int) ($orderRow['price_locker'] ?? 0) === 1) {
               $snapshotLockers[] = [
                  'paket_ref' => $orderRow['paket_ref'],
                  'qty' => (int) ($orderRow['paket_qty'] ?? 0),
                  'tb' => 'order_data',
                  'primary' => 'id_order_data',
                  'id' => (int) $orderRow['id_order_data'],
               ];
            }
         }
         foreach ($data['mutasi'] as $mutasiRow) {
            if (!empty($mutasiRow['paket_ref']) && (int) ($mutasiRow['price_locker'] ?? 0) === 1) {
               $snapshotLockers[] = [
                  'paket_ref' => $mutasiRow['paket_ref'],
                  'qty' => (int) ($mutasiRow['paket_qty'] ?? 0),
                  'tb' => 'master_mutasi',
                  'primary' => 'id',
                  'id' => (int) $mutasiRow['id'],
               ];
            }
         }

         foreach ($snapshotLockers as $locker) {
            $key = $locker['paket_ref'];
            $snapshotHarga = (int) ($data['paket'][$key]['harga_' . $snapshotType] ?? 0);
            $snapshotQty = (int) $locker['qty'];
            if ($snapshotHarga <= 0 || $snapshotQty <= 0) {
               echo "Snapshot harga paket " . ($data['paket'][$key]['nama'] ?? $key) . " tidak valid.";
               exit();
            }

            $snapshotTable = $locker['tb'];
            $snapshotPrimary = $locker['primary'];
            $snapshotId = (int) $locker['id'];
            $snapshotUpdate = $this->db(0)->update(
               $snapshotTable,
               "harga_paket = " . $snapshotHarga . ", paket_qty = " . $snapshotQty,
               $snapshotPrimary . " = " . $snapshotId . " AND price_locker = 1"
            );
            if ($snapshotUpdate['errno'] <> 0) {
               echo $snapshotUpdate['error'];
               exit();
            }
         }
      }

      // Ensure master_mutasi rows for this ref carry correct customer and CS
      // Use id_karyawan (which equals id_penerima) and id_pelanggan from parameters
      $final_cs_id = 0;
      $final_id_target = $id_pelanggan;
      
      // Get cs_id from id_karyawan (set from GET/POST/session earlier in this function)
      if (isset($id_karyawan) && $id_karyawan > 0) {
         $final_cs_id = $id_karyawan;
      } elseif (isset($default_cs_id) && $default_cs_id > 0) {
         $final_cs_id = $default_cs_id;
      }
      
      // Update master_mutasi with the correct values - JANGAN update item yang sudah cancel (stat=2)
      $where_mm_ref = "ref = '" . $ref . "' AND stat <> 2";
      $set_mm_ref = "stat = 1, id_target = " . $final_id_target . ", jenis_target = " . $id_pelanggan_jenis . ", cs_id = " . $final_cs_id;
      $this->db(0)->update("master_mutasi", $set_mm_ref, $where_mm_ref);

      // Also update temporary mutasi rows (no ref yet) belonging to current user
      $where_mm_tmp = "id_sumber = " . $this->userData['id_toko'] . " AND user_id = " . $this->userData['id_user'] . " AND jenis = 2 AND id_target = 0 AND ref = ''";
      $set_mm_tmp = "stat = 1, id_target = " . $final_id_target . ", jenis_target = " . $id_pelanggan_jenis . ", cs_id = " . $final_cs_id . ", ref = '" . $ref . "'";
      $this->db(0)->update("master_mutasi", $set_mm_tmp, $where_mm_tmp);

      if (isset($_SESSION['edit'][$this->userData['id_user']])) {
         unset($_SESSION['edit'][$this->userData['id_user']]);
      }

      if (isset($_COOKIE['new_user'])) {
         unset($_COOKIE['new_user']);
         setcookie('new_user', '', -1, '/');
      }

      if (isset($_COOKIE['hp'])) {
         unset($_COOKIE['hp']);
         setcookie('hp', '', -1, '/');
      }

      echo $id_pelanggan;
   }

   function deleteOrder()
   {
      $id_order = (int) ($_POST['id_order'] ?? 0);
      if ($id_order <= 0) {
         echo 'Data order tidak valid';
         exit();
      }

      $cek_price_lock = $this->db(0)->get_where_row('order_data', 'id_order_data = ' . $id_order);
      if (!is_array($cek_price_lock) || empty($cek_price_lock['id_order_data'])) {
         echo 'Item order tidak ditemukan atau sudah dihapus';
         exit();
      }

      if ($this->orderRowAffLocked($cek_price_lock)) {
         echo 'Item ini sudah dikonfirmasi afiliasi sehingga tidak dapat dihapus.';
         exit();
      }

      $ref = (string) ($cek_price_lock['ref'] ?? '');
      $price_locker = (int) ($cek_price_lock['price_locker'] ?? 0);
      $paket_group = (string) ($cek_price_lock['paket_group'] ?? '');
      $paket_ref = (string) ($cek_price_lock['paket_ref'] ?? '');

      // Check if in edit mode
      $in_edit_mode = false;
      if (isset($_SESSION['edit'][$this->userData['id_user']])) {
         $dEdit = $_SESSION['edit'][$this->userData['id_user']];
         $session_key = isset($dEdit[4]) ? $dEdit[4] : '';

         if (!empty($session_key)) {
            $in_edit_mode = true;
            // Get edit session snapshot
            $session = $this->db(0)->get_where_row('edit_sessions', "session_key = '" . $session_key . "' AND status = 'active'");

            if ($session && !empty($session['snapshot_data'])) {
               $snapshot_order = json_decode($session['snapshot_data'], true);
               if (is_array($snapshot_order)) {
                  // Check if this item exists in snapshot (old item)
                  foreach ($snapshot_order as $item) {
                     if (isset($item['id_order_data']) && $item['id_order_data'] == $id_order) {
                        echo "Item ini tidak dapat dihapus karena sudah ada sebelum edit. Silahkan gunakan cancel jika ingin membatalkan.";
                        exit();
                     }
                  }
               }
            }
         }
      } else {
         // If NOT in edit mode, check if item has ref (already processed)
         if ($ref !== '') {
            echo "Tidak dapat dihapus, silahkan lakukan cancel";
            exit();
         }
      }

      if ($price_locker == 1) {
         $where = "paket_group = '" . addslashes($paket_group) . "' AND paket_ref = '" . addslashes($paket_ref) . "'";
         $do = $this->db(0)->delete_where('master_mutasi', $where);
         if ($do['errno'] <> 0) {
            echo $do['error'];
            exit();
         }
      } else {
         $where = "id_order_data =" . $id_order;
      }

      $do = $this->db(0)->delete_where('order_data', $where);
      if ($do['errno'] == 0) {
         $this->model('Log')->write($this->userData['user'] . " Delete Order Produksi Success!");
         echo $do['errno'];
      } else {
         print_r($do);
      }
   }

   function deleteOrderBarang()
   {
      $id = $_POST['id'];
      $cek_price_lock = $this->db(0)->get_where_row('master_mutasi', 'id = ' . $id);
      if (is_array($cek_price_lock) && (int) ($cek_price_lock['pid'] ?? 0) > 0) {
         $affRow = $this->db(0)->get_where_row('order_data', 'id_order_data = ' . (int) $cek_price_lock['pid']);
         if ($this->orderRowAffLocked($affRow)) {
            echo 'Item ini sudah dikonfirmasi afiliasi sehingga tidak dapat dihapus.';
            exit();
         }
      }
      
      // Check if in edit mode
      $in_edit_mode = false;
      if (isset($_SESSION['edit'][$this->userData['id_user']])) {
         $dEdit = $_SESSION['edit'][$this->userData['id_user']];
         $session_key = isset($dEdit[4]) ? $dEdit[4] : '';
         
         if (!empty($session_key)) {
            $in_edit_mode = true;
            // Get edit session snapshot
            $session = $this->db(0)->get_where_row('edit_sessions', "session_key = '" . $session_key . "' AND status = 'active'");
            
            if ($session && !empty($session['snapshot_mutasi'])) {
               $snapshot_mutasi = json_decode($session['snapshot_mutasi'], true);
               
               // Check if this item exists in snapshot (old item)
               foreach ($snapshot_mutasi as $item) {
                  if (isset($item['id']) && $item['id'] == $id) {
                     echo "Item ini tidak dapat dihapus karena sudah ada sebelum edit. Silahkan gunakan cancel jika ingin membatalkan.";
                     exit();
                  }
               }
            }
         }
      } else {
         // If NOT in edit mode, check if item has ref (already processed)
         if ($cek_price_lock['ref'] <> "") {
            echo "Tidak dapat dihapus, silahkan lakukan cancel";
            exit();
         }
      }
      
      if ($cek_price_lock['price_locker'] == 1) {
         $where = "paket_group = '" . $cek_price_lock['paket_group'] . "' AND paket_ref = '" . $cek_price_lock['paket_ref'] . "'";
         $do = $this->db(0)->delete_where('order_data', $where);
         if ($do['errno'] <> 0) {
            echo $do['error'];
            exit();
         }
      } else {
         $where = "id =" . $id;
      }

      
      $do = $this->db(0)->delete_where('master_mutasi', $where);
      if ($do['errno'] == 0) {
         $this->model('Log')->write($this->userData['user'] . " Delete Order Barang Success!");
         echo $do['errno'];
      } else {
         print_r($do);
      }
   }

   function updateCell_N()
   {
      $value = $_POST['value'];
      $id = $_POST['id'];

      $row = $this->db(0)->get_where_row('order_data', "id_order_data = " . intval($id));
      if (!$row) {
         echo "Data tidak ditemukan";
         exit();
      }
      if ($this->orderRowAffLocked($row)) {
         echo "Jumlah tidak dapat diubah: item sudah dikonfirmasi afiliasi.";
         exit();
      }
      if ($this->spk_qty_locked($row['spk_dvs'] ?? '')) {
         echo "Jumlah tidak dapat diubah jika tahap 1 atau tahap 2 produksi sudah dicentang.";
         exit();
      }

      $where = "id_order_data = '" . $id . "'";
      $set = "jumlah = " . $value;
      $update = $this->db(0)->update("order_data", $set, $where);
      echo ($update['errno'] <> 0) ? $update['error'] : $update['errno'];
   }

   function update_paket_qty()
   {
      $paket_group = $_POST['paket_group'];
      $paket_ref = $_POST['paket_ref'];
      $paket_qty_old = $_POST['paket_qty_old'];
      $paket_qty_new = $_POST['paket_qty_new'];

      if ($paket_qty_new <= 0) {
         echo "Qty paket harus lebih dari 0";
         exit();
      }

      $order_items_check = $this->db(0)->get_where("order_data", "paket_group = '" . $paket_group . "' AND paket_ref = '" . $paket_ref . "'");
      foreach ($order_items_check as $chk) {
         if ($this->orderRowAffLocked($chk)) {
            echo "Qty paket tidak dapat diubah: ada item yang sudah dikonfirmasi afiliasi.";
            exit();
         }
         if ($this->spk_qty_locked($chk['spk_dvs'] ?? '')) {
            echo "Qty paket tidak dapat diubah jika tahap 1 atau tahap 2 produksi sudah dicentang.";
            exit();
         }
      }

      // Get original paket items to know the base qty
      $paket_order_items = $this->db(0)->get_where("paket_order", "paket_ref = '" . $paket_ref . "'");
      $paket_mutasi_items = $this->db(0)->get_where("paket_mutasi", "paket_ref = '" . $paket_ref . "'");

      // Create map of base qty for each item
      $base_qty_order = [];
      foreach ($paket_order_items as $item) {
         $base_qty_order[$item['id_produk']] = $item['jumlah'];
      }

      $base_qty_mutasi = [];
      foreach ($paket_mutasi_items as $item) {
         $base_qty_mutasi[$item['id_barang']] = $item['qty'];
      }

      // Update order_data items in this paket_group
      $order_items = $this->db(0)->get_where("order_data", "paket_group = '" . $paket_group . "' AND paket_ref = '" . $paket_ref . "'");
      foreach ($order_items as $item) {
         $base_jumlah = isset($base_qty_order[$item['id_produk']]) ? $base_qty_order[$item['id_produk']] : 1;
         $new_jumlah = $base_jumlah * $paket_qty_new;

         $where = "id_order_data = " . $item['id_order_data'];

         // Only update paket_qty for items with price_locker = 1
         if ($item['price_locker'] == 1) {
            $set = "jumlah = " . $new_jumlah . ", paket_qty = " . $paket_qty_new;
         } else {
            $set = "jumlah = " . $new_jumlah;
         }

         $update = $this->db(0)->update("order_data", $set, $where);
         if ($update['errno'] <> 0) {
            echo $update['error'];
            exit();
         }
      }

      // Update master_mutasi items in this paket_group
      $mutasi_items = $this->db(0)->get_where("master_mutasi", "paket_group = '" . $paket_group . "' AND paket_ref = '" . $paket_ref . "'");
      foreach ($mutasi_items as $item) {
         $base_qty = isset($base_qty_mutasi[$item['id_barang']]) ? $base_qty_mutasi[$item['id_barang']] : 1;
         $new_qty = $base_qty * $paket_qty_new;

         $where = "id = " . $item['id'];

         // Only update paket_qty for items with price_locker = 1
         if ($item['price_locker'] == 1) {
            $set = "qty = " . $new_qty . ", paket_qty = " . $paket_qty_new;
         } else {
            $set = "qty = " . $new_qty;
         }

         $update = $this->db(0)->update("master_mutasi", $set, $where);
         if ($update['errno'] <> 0) {
            echo $update['error'];
            exit();
         }
      }

      echo 0;
   }


   /**
    * Cancel Edit - Restore from snapshot
    * This function restores order data from the snapshot taken when entering edit mode
    */
   function cancel_edit()
   {
      if (!isset($_SESSION['edit'][$this->userData['id_user']])) {
         echo "No active edit session";
         exit();
      }

      $dEdit = $_SESSION['edit'][$this->userData['id_user']];
      $ref = $dEdit[0];
      $session_key = isset($dEdit[4]) ? $dEdit[4] : '';

      if (empty($session_key)) {
         echo "Invalid edit session";
         exit();
      }

      // Get edit session
      $session = $this->db(0)->get_where_row('edit_sessions', "session_key = '" . $session_key . "' AND status = 'active'");

      if (!$session) {
         echo "Edit session not found or already processed";
         exit();
      }

      // Decode snapshots
      $snapshot_order = json_decode($session['snapshot_data'], true);
      $snapshot_mutasi = json_decode($session['snapshot_mutasi'], true);

      // Item yang sudah dikonfirmasi afiliasi tidak ikut dikembalikan ke snapshot:
      // item itu tetap dipertahankan apa adanya saat edit dibatalkan.
      $lockedIds = [];
      $curRows = $this->db(0)->get_where('order_data', "ref = '" . $ref . "'");
      foreach (is_array($curRows) ? $curRows : [] as $curRow) {
         if ($this->orderRowAffLocked($curRow)) {
            $lockedIds[] = (int) $curRow['id_order_data'];
         }
      }
      $lockedSql = count($lockedIds) > 0 ? implode(',', $lockedIds) : '';

      // Delete current items with this ref, kecuali item terkunci afiliasi
      $whereDelOrder = "ref = '" . $ref . "'";
      if ($lockedSql !== '') {
         $whereDelOrder .= " AND id_order_data NOT IN (" . $lockedSql . ")";
      }
      $delete_order = $this->db(0)->delete_where('order_data', $whereDelOrder);
      if ($delete_order['errno'] != 0) {
         echo "Error deleting current order data: " . $delete_order['error'];
         exit();
      }

      $whereDelMutasi = "ref = '" . $ref . "'";
      if ($lockedSql !== '') {
         $whereDelMutasi .= " AND (pid = 0 OR pid NOT IN (" . $lockedSql . "))";
      }
      $delete_mutasi = $this->db(0)->delete_where('master_mutasi', $whereDelMutasi);
      if ($delete_mutasi['errno'] != 0) {
         echo "Error deleting current mutasi data: " . $delete_mutasi['error'];
         exit();
      }

      // Restore from snapshot - order_data
      foreach ($snapshot_order as $item) {
         if (isset($item['id_order_data']) && in_array((int) $item['id_order_data'], $lockedIds, true)) {
            continue; // item terkunci afiliasi: biarkan versi terkini
         }
         // Build column names and values from snapshot
         $cols = array_keys($item);
         $vals = [];
         foreach ($item as $key => $value) {
            if ($key == 'id_order_data') {
               continue; // Skip auto-increment ID
            }
            if (is_null($value)) {
               $vals[] = "NULL";
            } elseif (is_numeric($value)) {
               $vals[] = $value;
            } else {
               $vals[] = "'" . addslashes($value) . "'";
            }
         }

         // Remove id_order_data from cols
         $cols = array_filter($cols, function ($col) {
            return $col != 'id_order_data';
         });

         $cols_str = implode(', ', $cols);
         $vals_str = implode(', ', $vals);

         $insert = $this->db(0)->query("INSERT INTO order_data ($cols_str) VALUES ($vals_str)");
         if ($insert === false || (isset($insert['errno']) && $insert['errno'] != 0)) {
            $error_msg = is_array($insert) && isset($insert['error']) ? $insert['error'] : 'Unknown error';
            echo "Error restoring order item: " . $error_msg;
            exit();
         }
      }

      // Restore from snapshot - master_mutasi
      foreach ($snapshot_mutasi as $item) {
         if (isset($item['pid']) && in_array((int) $item['pid'], $lockedIds, true)) {
            continue;
         }
         $cols = array_keys($item);
         $vals = [];
         foreach ($item as $key => $value) {
            if ($key == 'id') {
               continue; // Skip auto-increment ID
            }
            if (is_null($value)) {
               $vals[] = "NULL";
            } elseif (is_numeric($value)) {
               $vals[] = $value;
            } else {
               $vals[] = "'" . addslashes($value) . "'";
            }
         }

         // Remove id from cols
         $cols = array_filter($cols, function ($col) {
            return $col != 'id';
         });

         $cols_str = implode(', ', $cols);
         $vals_str = implode(', ', $vals);

         $insert = $this->db(0)->query("INSERT INTO master_mutasi ($cols_str) VALUES ($vals_str)");
         if ($insert === false || (isset($insert['errno']) && $insert['errno'] != 0)) {
            $error_msg = is_array($insert) && isset($insert['error']) ? $insert['error'] : 'Unknown error';
            echo "Error restoring mutasi item: " . $error_msg;
            exit();
         }
      }

      // Mark session as cancelled
      $this->db(0)->update('edit_sessions', "status = 'cancelled'", "session_key = '" . $session_key . "'");

      // Clear edit session
      unset($_SESSION['edit'][$this->userData['id_user']]);

      echo 0;
   }

   /**
    * Commit Edit - Finalize changes and mark session as committed
    */
   function commit_edit_session()
   {
      if (!isset($_SESSION['edit'][$this->userData['id_user']])) {
         echo 0; // No edit session, proceed normally
         return;
      }

      $dEdit = $_SESSION['edit'][$this->userData['id_user']];
      $session_key = isset($dEdit[4]) ? $dEdit[4] : '';

      if (!empty($session_key)) {
         // Mark session as committed
         $this->db(0)->update('edit_sessions', "status = 'committed'", "session_key = '" . $session_key . "' AND status = 'active'");
      }

      // Clear edit session - REMOVED: proses still needs it
      // unset($_SESSION['edit'][$this->userData['id_user']]);

      echo 0;
   }

   function add_produksi()
   {
      $code_s = strtoupper($_POST['product_code']);
      $code = str_replace(['-', '&', '#'], '', $code_s);
      $nama = strtoupper($_POST['nama']);

      //BARANG
      $cols = 'grup, code, code_s, product_name, sp';
      $vals = "'PRODUKSI','" . $code . "','" . $code_s . "','" . $nama . "',1";
      $do = $this->db(0)->insertCols('master_barang', $cols, $vals);
      if ($do['errno'] <> 0) {
         if ($do['errno'] == 1062) {
            $up = $this->db(0)->update('master_barang', "product_name = '" . $nama . "'", "code = '" . $code . "' AND code_s = '" . $code_s . "'");
            if ($up['errno'] <> 0) {
               echo $up['error'];
               exit();
            }
         } else {
            echo $do['error'];
            exit();
         }
      }

      echo 0;
   }
   function search_pelanggan($id_pelanggan_jenis)
   {
      $q = isset($_GET['q']) ? trim($_GET['q']) : '';
      if (strlen($q) < 2) {
         echo json_encode([]);
         exit();
      }

      $q_esc = addslashes($q);
      $q_like = str_replace(['%', '_'], ['\\%', '\\_'], $q_esc);
      $id_toko = (int) $this->userData['id_toko'];
      $id_pelanggan_jenis = (int) $id_pelanggan_jenis;
      $where = "(en = 1 OR en IS NULL) AND id_toko = " . $id_toko . " AND id_pelanggan_jenis = " . $id_pelanggan_jenis . " AND (nama LIKE '%" . $q_like . "%' OR no_hp LIKE '%" . $q_like . "%' OR id_pelanggan LIKE '%" . $q_like . "%')";
      $res = $this->db(0)->get_where('pelanggan', $where);
      $data = [];
      foreach ($res as $p) {
         $data[] = [
            'id' => $p['id_pelanggan'],
            'nama' => strtoupper($p['nama']),
            'no_hp' => $p['no_hp'],
            'inisial' => $this->dToko[$p['id_toko']]['inisial']
         ];
      }
      echo json_encode($data);
   }

   /* ==================== AFILIASI: konversi order produksi ==================== */

   /** SPK sudah disentuh (dicentang/selesai tahap) — qty terkunci. */
   private function affSpkStarted($raw)
   {
      if (strlen((string) $raw) <= 1) {
         return false;
      }
      $spk = @unserialize($raw);
      if (!is_array($spk)) {
         return false;
      }
      foreach ($spk as $dv) {
         if (!is_array($dv)) {
            continue;
         }
         if (isset($dv['status']) && (int) $dv['status'] !== 0) {
            return true;
         }
         if (isset($dv['cm_status']) && (int) $dv['cm_status'] === 1) {
            return true;
         }
      }
      return false;
   }

   /** Item yang boleh dikonversi: produksi, belum afiliasi, belum tuntas, SPK belum jalan. */
   private function affEligibleRows($ref, $onlyId = 0)
   {
      $base = "cancel = 0 AND tuntas = 0 AND (id_afiliasi = 0 OR id_afiliasi IS NULL) AND pj = 0";
      if (trim((string) $ref) === '') {
         // Mode cart (belum proses): item milik user ini yang belum punya pelanggan.
         $rows = $this->db(0)->get_where(
            'order_data',
            $base . " AND id_toko = " . (int) $this->userData['id_toko']
               . " AND id_user = " . (int) $this->userData['id_user']
               . " AND id_pelanggan = 0"
         );
      } else {
         $refEsc = addslashes($ref);
         $rows = $this->db(0)->get_where(
            'order_data',
            $base . " AND (ref = '" . $refEsc . "' OR (id_toko = " . (int) $this->userData['id_toko']
               . " AND id_user = " . (int) $this->userData['id_user'] . " AND id_pelanggan = 0))"
         );
      }
      $out = [];
      foreach ($rows as $r) {
         if (strlen((string) ($r['paket_ref'] ?? '')) > 0) {
            continue;
         }
         if ($this->affSpkStarted($r['spk_dvs'] ?? '')) {
            continue;
         }
         if ($onlyId > 0 && (int) $r['id_order_data'] !== (int) $onlyId) {
            continue;
         }
         $out[] = $r;
      }
      return $out;
   }

   /** Hitung harga Rekanan di toko tujuan untuk tiap item + daftar komponen yang belum ada. */
   private function affCheckData($ref, $target, $onlyId = 0)
   {
      $target = (int) $target;
      $toko = $this->db(0)->get_where_row('toko', "id_toko = " . $target);
      $storePrices = $this->db(0)->get_where('produk_harga_toko', 'id_toko = ' . $target);
      $globalPrices = $this->data('Harga')->resolved(0);

      $items = [];
      $missing = [];
      $totalAll = 0;
      $eligible = $this->affEligibleRows($ref, $onlyId);

      foreach ($eligible as $r) {
         $dh = @unserialize($r['detail_harga'] ?? '');
         if (!is_array($dh)) {
            $dh = [];
         }
         $unit = 0;
         $miss = [];
         foreach ($dh as $c) {
            $code = (string) ($c['c_h'] ?? '');
            if ($code === '') {
               continue;
            }
            $label = $c['n_b'] ?? ($c['n_v'] ?? $code);
            $price = $this->data('Harga')->lookup($storePrices, $code, $r['id_produk'], 2);
            if ($price === null) {
               $price = $this->data('Harga')->lookup($globalPrices, $code, $r['id_produk'], 2);
            }
            if ($price === null || (int) $price === 0) {
               $miss[] = ['code' => $code, 'label' => $label];
               $missing[(int) $r['id_produk'] . '|' . $code] = [
                  'id_produk' => (int) $r['id_produk'],
                  'produk' => $r['produk'],
                  'code' => $code,
                  'label' => $label
               ];
            } else {
               $unit += (int) $price;
            }
         }
         $items[] = [
            'id_order_data' => (int) $r['id_order_data'],
            'produk' => $r['produk'],
            'jumlah' => (int) $r['jumlah'],
            'unit' => $unit,
            'total' => $unit * (int) $r['jumlah'],
            'complete' => count($miss) === 0,
            'missing' => $miss
         ];
         if (count($miss) === 0) {
            $totalAll += $unit * (int) $r['jumlah'];
         }
      }

      return [
         'target' => ['id_toko' => $target, 'nama_toko' => $toko['nama_toko'] ?? ''],
         'items' => $items,
         'missing' => array_values($missing),
         'total' => $totalAll,
         'count' => count($items),
         'item_id' => (int) $onlyId,
         'ready' => count($items) > 0 && count($missing) === 0,
         'can_fill' => in_array((int) $this->userData['user_tipe'], PV::PRIV[1], true)
      ];
   }

   /** Daftar toko tujuan afiliasi. */
   public function aff_targets()
   {
      header('Content-Type: application/json; charset=utf-8');
      $my = (int) $this->userData['id_toko'];
      $rows = $this->db(0)->get_where('toko', "en = 1 AND id_toko <> " . $my . " ORDER BY nama_toko");
      $out = [];
      foreach ($rows as $t) {
         $out[] = ['id_toko' => (int) $t['id_toko'], 'nama_toko' => $t['nama_toko'], 'inisial' => $t['inisial']];
      }
      echo json_encode(['ok' => 1, 'toko' => $out]);
   }

   /** Cek kelengkapan harga Rekanan untuk konversi ke afiliasi. */
   public function aff_check()
   {
      header('Content-Type: application/json; charset=utf-8');
      $ref = trim((string) ($_POST['ref'] ?? ''));
      $target = (int) ($_POST['id_toko'] ?? 0);
      $onlyId = (int) ($_POST['id_order_data'] ?? 0);

      if ($ref !== '' && !$this->assertRefOwner($ref)) {
         echo json_encode(['ok' => 0, 'error' => 'REF_TIDAK_VALID']);
         return;
      }
      if ($target <= 0 || $target === (int) $this->userData['id_toko']) {
         echo json_encode(['ok' => 0, 'error' => 'TOKO_TUJUAN_TIDAK_VALID']);
         return;
      }
      $toko = $this->db(0)->get_where_row('toko', "id_toko = " . $target . " AND en = 1");
      if (!isset($toko['id_toko'])) {
         echo json_encode(['ok' => 0, 'error' => 'TOKO_TUJUAN_TIDAK_DITEMUKAN']);
         return;
      }

      $data = $this->affCheckData($ref, $target, $onlyId);
      echo json_encode(array_merge(['ok' => 1], $data));
   }

   /** Isi harga komponen (Rekanan) di toko tujuan — hanya MASTER/SPV. */
   public function aff_price()
   {
      header('Content-Type: application/json; charset=utf-8');
      if (!in_array((int) $this->userData['user_tipe'], PV::PRIV[1], true)) {
         echo json_encode(['ok' => 0, 'error' => 'TIDAK_BERHAK']);
         return;
      }

      $target = (int) ($_POST['id_toko'] ?? 0);
      $id_produk = (int) ($_POST['id_produk'] ?? 0);
      $code = trim((string) ($_POST['code'] ?? ''));
      $harga = (int) ($_POST['harga'] ?? -1);

      if ($target <= 0 || $target === (int) $this->userData['id_toko'] || $id_produk <= 0 || $code === '' || $harga < 0 || $harga > 1000000000) {
         echo json_encode(['ok' => 0, 'error' => 'DATA_TIDAK_VALID']);
         return;
      }
      $toko = $this->db(0)->get_where_row('toko', "id_toko = " . $target . " AND en = 1");
      if (!isset($toko['id_toko'])) {
         echo json_encode(['ok' => 0, 'error' => 'TOKO_TUJUAN_TIDAK_DITEMUKAN']);
         return;
      }

      $codeEsc = addslashes($code);
      $known = (int) $this->db(0)->count_where('produk_harga', "code = '" . $codeEsc . "' AND (id_produk = " . $id_produk . " OR id_produk = 0)");
      if ($known === 0) {
         echo json_encode(['ok' => 0, 'error' => 'KOMPONEN_TIDAK_DIKENAL']);
         return;
      }

      $res = $this->data('Harga')->setStorePrice($target, $id_produk, $code, 2, $harga, (int) $this->userData['id_user']);
      if (is_array($res) && isset($res['errno']) && (int) $res['errno'] !== 0) {
         echo json_encode(['ok' => 0, 'error' => $res['error'] ?? 'GAGAL_SIMPAN']);
         return;
      }

      $this->model('Log')->write(
         'AFILIASI_HARGA toko=' . $target . ' produk=' . $id_produk . ' code=' . $code . ' harga=' . $harga . ' by=' . $this->userData['id_user']
      );
      echo json_encode(['ok' => 1]);
   }

   /** Ubah item order produksi menjadi order afiliasi (semua item harus lengkap harganya). */
   public function aff_convert()
   {
      header('Content-Type: application/json; charset=utf-8');
      $ref = trim((string) ($_POST['ref'] ?? ''));
      $target = (int) ($_POST['id_toko'] ?? 0);
      $onlyId = (int) ($_POST['id_order_data'] ?? 0);

      if ($ref !== '' && !$this->assertRefOwner($ref)) {
         echo json_encode(['ok' => 0, 'error' => 'REF_TIDAK_VALID']);
         return;
      }
      if ($target <= 0 || $target === (int) $this->userData['id_toko']) {
         echo json_encode(['ok' => 0, 'error' => 'TOKO_TUJUAN_TIDAK_VALID']);
         return;
      }
      $toko = $this->db(0)->get_where_row('toko', "id_toko = " . $target . " AND en = 1");
      if (!isset($toko['id_toko'])) {
         echo json_encode(['ok' => 0, 'error' => 'TOKO_TUJUAN_TIDAK_DITEMUKAN']);
         return;
      }

      $data = $this->affCheckData($ref, $target, $onlyId);
      if ((int) $data['count'] === 0) {
         echo json_encode(['ok' => 0, 'error' => 'TIDAK_ADA_ITEM_YANG_BISA_DIKONVERSI']);
         return;
      }
      if (count($data['missing']) > 0) {
         echo json_encode(['ok' => 0, 'error' => 'HARGA_BELUM_LENGKAP', 'missing' => $data['missing']]);
         return;
      }

      $converted = 0;
      $now = date('Y-m-d H:i:s');
      foreach ($data['items'] as $it) {
         if (!empty($it['complete'])) {
            $set = "id_afiliasi = " . $target
               . ", id_user_afiliasi = 0"
               . ", status_order = 1"
               . ", harga_tagihan_afiliasi = " . (int) $it['unit']
               . ", harga_tagihan_afiliasi_at = '" . $now . "'";
            $up = $this->db(0)->update('order_data', $set, 'id_order_data = ' . (int) $it['id_order_data']);
            if (!is_array($up) || (int) ($up['errno'] ?? 0) === 0) {
               $converted++;
            }
         }
      }

      $this->model('Log')->write(
         'AFILIASI_KONVERSI ref=' . $ref . ' target=' . $target . ' items=' . $converted . ' total=' . (int) $data['total'] . ' by=' . $this->userData['id_user']
      );

      echo json_encode(['ok' => 1, 'converted' => $converted, 'total' => (int) $data['total'], 'target' => $toko['nama_toko'], 'item_id' => $onlyId]);
   }
}
