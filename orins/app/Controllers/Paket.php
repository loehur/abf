<?php

class Paket extends Controller
{
   /**
    * Satu kunci mewakili satu kali niat menambah item Paket.
    * Request AJAX yang terkirim ulang dengan kunci sama tidak boleh insert lagi.
    */
   private function claimAddIdempotency()
   {
      $raw = trim((string) ($_POST['idempotency_key'] ?? ''));
      $key = substr(preg_replace('/[^a-zA-Z0-9_-]/', '', $raw), 0, 64);
      if ($key === '') {
         return false;
      }

      $uid = (int) $this->userData['id_user'];
      if (!isset($_SESSION['paket_add_idem']) || !is_array($_SESSION['paket_add_idem'])) {
         $_SESSION['paket_add_idem'] = [];
      }
      if (!isset($_SESSION['paket_add_idem'][$uid]) || !is_array($_SESSION['paket_add_idem'][$uid])) {
         $_SESSION['paket_add_idem'][$uid] = [];
      }

      $now = time();
      foreach ($_SESSION['paket_add_idem'][$uid] as $savedKey => $timestamp) {
         if (!is_numeric($timestamp) || ($now - (int) $timestamp) > 180) {
            unset($_SESSION['paket_add_idem'][$uid][$savedKey]);
         }
      }

      if (isset($_SESSION['paket_add_idem'][$uid][$key])) {
         return false;
      }

      $_SESSION['paket_add_idem'][$uid][$key] = $now;
      return true;
   }

   public function __construct()
   {
      $this->session_cek();
      $this->dataBootstrap();

      if (!in_array($this->userData['user_tipe'], PV::PRIV[2])) {
         $this->model('Log')->write($this->userData['user'] . " Force Logout. Hacker!");
         $this->logout();
      }

      $this->v_content = __CLASS__ . "/content";
      $this->v_viewer = "Layouts/viewer";
   }

   /**
    * Draft paket selalu terikat ke toko login supaya draft toko lain tidak
    * ikut tersedot saat paket baru disimpan.
    */
   private function draftRef()
   {
      return (int) $this->userData['id_toko'] . 'draft';
   }

   /**
    * @return string|null null = draft milik toko lain (ditolak)
    */
   private function normalizePaketRef($ref)
   {
      $ref = trim((string) $ref);
      $draft = $this->draftRef();
      if ($ref === '') {
         return $draft;
      }
      if (substr($ref, -5) === 'draft' && $ref !== $draft) {
         return null;
      }
      return $ref;
   }

   private function isDraftRef($ref)
   {
      return substr((string) $ref, -5) === 'draft';
   }

   private function assertPaketAccess($ref)
   {
      $ref = trim((string) $ref);
      if ($ref === '') {
         return false;
      }
      if ($ref === $this->draftRef()) {
         return true;
      }
      if ($this->isDraftRef($ref)) {
         return false;
      }
      $row = $this->db(0)->get_where_row('paket_main', "id = '" . addslashes($ref) . "'");
      return is_array($row) && !empty($row['id'])
         && (int) ($row['id_toko'] ?? 0) === (int) $this->userData['id_toko'];
   }

   public function index($jenis_pelanggan, $ref = "")
   {
      if ($jenis_pelanggan == 1) {
         $this->view("Layouts/layout_main", [
            "content" => $this->v_content,
            "title" => "Paket - Umum"
         ]);
      } elseif ($jenis_pelanggan == 2) {
         $this->view("Layouts/layout_main", [
            "content" => $this->v_content,
            "title" => "Paket - Rekanan"
         ]);
      } elseif ($jenis_pelanggan == 3) {
         $this->view("Layouts/layout_main", [
            "content" => $this->v_content,
            "title" => "Paket - Online"
         ]);
      }
      $this->viewer($jenis_pelanggan, $ref = "");
   }

   public function viewer($parse = "", $ref = "")
   {
      $this->view($this->v_viewer, ["controller" => __CLASS__, "parse" => $parse, "parse_2" => $ref]);
   }

   function price_key()
   {
      $ref = $this->normalizePaketRef($_POST['ref'] ?? '');
      if ($ref === null || !$this->assertPaketAccess($ref)) {
         echo "REF_MILIK_TOKO_LAIN";
         return;
      }

      $id = (int) ($_POST['id'] ?? 0);
      $tb = (string) ($_POST['tb'] ?? '');
      $primary = (string) ($_POST['primary'] ?? '');
      if ($id < 1 || !in_array($tb, ['paket_order', 'paket_mutasi'], true)
         || !in_array($primary, ['id_order_data', 'id'], true)) {
         echo "Data price lock tidak valid";
         return;
      }

      $toko = (int) $this->userData['id_toko'];
      $refSql = addslashes($ref);
      $up = $this->db(0)->update('paket_order', 'price_locker = 0', "paket_ref = '" . $refSql . "' AND id_toko = " . $toko);
      if ($up['errno'] == 0) {
         $up2 = $this->db(0)->update('paket_mutasi', 'price_locker = 0', "paket_ref = '" . $refSql . "' AND id_sumber = " . $toko);
         if ($up2['errno'] == 0) {
            $ownerWhere = $tb === 'paket_order'
               ? "id_order_data = " . $id . " AND id_toko = " . $toko
               : "id = " . $id . " AND id_sumber = " . $toko;
            $up3 = $this->db(0)->update($tb, 'price_locker = 1', $ownerWhere);
            if ($up3['errno'] == 0) {
               echo 0;
            } else {
               echo $up3['error'];
            }
         } else {
            echo $up2['error'];
         }
      } else {
         echo $up['error'];
      }
   }

   public function content($parse = "", $ref = "")
   {
      $ref = $this->normalizePaketRef($ref);
      if ($ref === null || (!$this->isDraftRef($ref) && !$this->assertPaketAccess($ref))) {
         $ref = $this->draftRef();
      }
      $refSql = addslashes($ref);

      $data['spk_pending'] = $this->db(0)->get('spk_pending', 'id');
      $data['main'] = $this->db(0)->get_where('paket_main', 'id_toko = ' . $this->userData['id_toko'], 'id');
      $data['ref'] = $ref;
      $data['produk'] = $this->db(0)->get_where('produk', 'pj = 0 ORDER BY freq DESC, id_produk');
      $data['produk_jasa'] = $this->db(0)->get_where('produk', "pj = " . $this->userData['id_toko'] . " ORDER BY freq DESC, id_produk");

      $data['id_jenis_pelanggan'] = $parse;
      $where = "id_toko = " . $this->userData['id_toko'] . " AND paket_ref = '" . $refSql . "'";
      $data['order'] = $this->db(0)->get_where('paket_order', $where);

      $whereBarang = "id_sumber = " . $this->userData['id_toko'] . " AND jenis = 2 AND paket_ref = '" . $refSql . "'";
      $data['order_barang'] = $this->db(0)->get_where('paket_mutasi', $whereBarang);

      $data['barang'] = $this->db(0)->get('master_barang', 'id');
      $data['stok'] = $this->data('Barang')->stok_data_list_all($this->userData['id_toko']);

      $hargaByToko = [];
      $data['count'] = count($data['order']);
      $getHarga = [];
      $data['errorID'] = [];

      foreach ($data['order'] as $key => $do) {
         $detail_harga = unserialize($do['detail_harga']);
         if (is_array($detail_harga)) {
            // Prioritas tunggal (Harga::lookup): exact id_produk menang,
            // generik (id_produk=0) hanya fallback. resolved() per toko
            // pemilik baris agar harga toko menimpa harga global.
            $idTokoBaris = isset($do['id_toko']) ? $do['id_toko'] : $this->userData['id_toko'];
            if (!isset($hargaByToko[(int)$idTokoBaris])) {
               $hargaByToko[(int)$idTokoBaris] = $this->data('Harga')->resolved((int)$idTokoBaris);
            }
            $data_harga = $hargaByToko[(int)$idTokoBaris];
            $countDH[$key] = count($detail_harga);
            foreach ($detail_harga as $dh_o) {
               $getHarga[$key][$dh_o['c_h']] = 0;
               $priceFound = $this->data('Harga')->lookup($data_harga, $dh_o['c_h'], $do['id_produk'], $parse);
               if ($priceFound !== null) {
                  $getHarga[$key][$dh_o['c_h']] = $priceFound;
                  $countDH[$key] -= 1;
               }
            }

            if ($countDH[$key] == 0) {
               if (isset($data['order'][$key]['harga'])) {
                  if (isset($getHarga[$key]) && is_array($getHarga[$key])) {
                     $data['order'][$key]['harga'] = array_sum($getHarga[$key]);
                  } else {
                     array_push($data['errorID'], ['id' => $do['id_order_data'], 'produk' => $do['produk']]);
                  }
               }
            }
         }
      }

      $wherePelanggan =  "id_toko = " . $this->userData['id_toko'] . " AND en = 1 AND id_pelanggan_jenis = " . $parse . " ORDER BY freq DESC";
      $data['pelanggan'] = $this->db(0)->get_where('pelanggan', $wherePelanggan, 'id_pelanggan');

      $whereKaryawan =  "id_toko = " . $this->userData['id_toko'] . " AND en = 1 ORDER BY freq_cs DESC";
      $data['karyawan'] = $this->db(0)->get_where('karyawan', $whereKaryawan, 'id_karyawan');
      $data['harga'] = $getHarga;

      $this->view($this->v_content, $data);
   }

   function update_catatan()
   {
      $id = $_POST['id'];
      $value = $_POST['value'];
      $mode = $_POST['mode'];
      $col = $_POST['col'];

      if ($mode == "main") {
         $do = $this->db(0)->update("paket_order", "note = '" . $value . "'", "id_order_data = " . $id);
      } else {
         $data = $this->db(0)->get_where_row("paket_order", "id_order_data = " . $id)['note_spk'];
         $data = unserialize($data);
         $data[$col] = $value;
         $new_data = serialize($data);
         $do = $this->db(0)->update("paket_order", "note_spk = '" . $new_data . "'", "id_order_data = " . $id);
      }

      echo $do['errno'] == 0 ? 1 : $do['error'];
   }

   function add($afiliasi = 0, $pj = 0, $ref = '')
   {
      $ref = $this->normalizePaketRef($ref);
      if ($ref === null || !$this->assertPaketAccess($ref)) {
         echo "REF_MILIK_TOKO_LAIN";
         exit();
      }

      if (!$this->claimAddIdempotency()) {
         echo 0;
         return;
      }

      $this->dataSynchrone();
      $this->dataBootstrap();

      $id_produk = $_POST['id_produk'];
      //update freq
      $this->db(0)->update("produk", "freq = freq+1", "id_produk = " . $id_produk);

      $jumlah = $_POST['jumlah'];
      $note = $_POST['note'];

      $where_idProduk = "id_produk = " . $id_produk;
      $detailHarga = [];
      $listDetail = $this->db(0)->get_where('produk_detail', $where_idProduk);

      if (count($listDetail) == 0) {
         echo "Pengaturan Harga belum di setting!";
         exit();
      }

      $spkNote = [];
      foreach ($this->dSPK as $sd) {
         if ($sd['id_produk'] == $id_produk) {
            $spkNote[$sd['id_divisi']] = $_POST['d-' . $sd['id_divisi']];
         }
      }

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

      $data = [];
      $dp = $this->db(0)->get_where_row('produk', 'id_produk = ' . $id_produk);
      $data = unserialize($dp['produk_detail']);
      $produk_name = $dp['produk'];

      $produk_code = $id_produk . "#";
      $detail_code = "";
      $get_detail_item = [];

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


      $produk_code .= $detail_code;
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

      if ($afiliasi == 0) {
         $cols = 'detail_harga, produk, id_toko, id_produk, produk_code, produk_detail, spk_dvs, jumlah, note, note_spk, pj, paket_ref, pending_spk';
         $vals = "'" . $detailHarga_ . "','" . $produk_name . "'," . $this->userData['id_toko'] . "," . $id_produk . ",'" . $produk_code . "','" . $produk_detail . "','" . $spkDVS_ . "'," . $jumlah . ",'" . $note . "','" . $spkNote_ . "'," . $pj . ",'" . $ref . "','" . $spkR_ . "'";
      } else {
         $cols = 'detail_harga, produk, id_toko, id_produk, produk_code, produk_detail, spk_dvs, jumlah, note, note_spk, id_afiliasi, pj, paket_ref, pending_spk';
         $vals = "'" . $detailHarga_ . "','" . $produk_name . "'," . $this->userData['id_toko'] . "," . $id_produk . ",'" . $produk_code . "','" . $produk_detail . "','" . $spkDVS_ . "'," . $jumlah . ",'" . $note . "','" . $spkNote_ . "'," . $afiliasi . "," . $pj . ",'" . $ref . "','" . $spkR_ . "'";
      }

      $do = $this->db(0)->insertCols('paket_order', $cols, $vals);
      if ($do['errno'] == 0) {
         $this->model('Log')->write($this->userData['user'] . " Add Order Success!");
         echo $do['errno'];
      } else {
         print_r($do['error']);
         exit();
      }
   }

   function add_barang($ref = "")
   {
      $ref = $this->normalizePaketRef($ref);
      if ($ref === null || !$this->assertPaketAccess($ref)) {
         echo "REF_MILIK_TOKO_LAIN";
         exit();
      }

      $barang_c = $_POST['kode'];
      $qty = $_POST['qty'];
      $id_sumber = $this->userData['id_toko'];
      $sds = $_POST['sds'];

      $data['barang'] = $this->db(0)->get('master_barang', 'id');
      $cols = 'jenis, id_barang, id_sumber, qty, paket_ref, sds';
      $vals = "2,'" . $barang_c . "','" . $id_sumber . "'," . $qty . ",'" . $ref . "'," . $sds;
      $do = $this->db(0)->insertCols('paket_mutasi', $cols, $vals);
      echo $do['errno'] == 0 ? 0 : $do['error'];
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
         foreach ($this->dDetailGroup as $dg) {
            if ($dg['id_index'] == $d) {
               $where = "id_detail_group = " . $dg['id_detail_group'] . " ORDER BY freq DESC";
               $data_item = $this->db(0)->get_where('detail_item', $where);

               foreach ($data_item as $di) {
                  $where = "id_detail_item = " . $di['id_detail_item'];
                  $varian_ = $this->db(0)->get_where('detail_item_varian', $where);
                  if (count($varian_) > 0) {
                     $varian[$di['id_detail_item']] = $varian_;
                  }
               }

               $groupName = $dg['detail_group'];
            }
         }
         $data_[$d]['name'] = $groupName;
         $data_[$d]['item'] = $data_item;
      }

      $data_['detail'] = $data_;
      $data_['varian'] = $varian;
      $data_['spkNote'] = $spkNote;
      $data_['divisi'] = $this->db(0)->get('divisi');
      $this->view(__CLASS__ . "/detail", $data_);
   }

   function load_detail_barang($produk, $id_pelanggan_jenis, $ref = "")
   {
      $ref = $this->normalizePaketRef($ref);
      if ($ref === null || (!$this->isDraftRef($ref) && !$this->assertPaketAccess($ref))) {
         $ref = $this->draftRef();
      }
      $data['stok'] = $this->data('Barang')->stok_data($produk, $this->userData['id_toko']);
      $data['id_pelanggan_jenis'] = $id_pelanggan_jenis;
      $data['ref'] = $ref;
      $this->view(__CLASS__ . "/detail_barang", $data);
   }

   function add_price($id_pelanggan_jenis)
   {
      $harga_code = $_POST['harga_code'];
      $harga = $_POST['harga'];
      // Tulis baris exact (id_produk dari modal P); fallback 0 (generik)
      // bila tidak terkirim dari view lama.
      $id_produk = (int) ($_POST['id_produk'] ?? 0);

      $do = $this->data('Harga')->setPrice($this->userData['id_toko'], $id_produk, $harga_code, $id_pelanggan_jenis, $harga, $this->userData['id_user']);
      echo (isset($do['errno']) && $do['errno'] <> 0) ? $do['error'] : $do['errno'];

      $this->dataSynchrone();
   }

   function diskon($id_pelanggan_jenis = 0)
   {
      $parse = explode("_", $_POST['parse']);
      if (count($parse) < 3) {
         echo "Format parse tidak valid!";
         exit();
      }
      $diskon = (int) $_POST['diskon'];
      $idOrder = (int) $parse[0];
      $kl = $parse[1];

      // Validasi server-side: harga komponen dihitung ulang lewat Harga::lookup
      // (exact -> generik, resolved toko pemilik), bukan nilai dari parse client.
      $where = "id_order_data = " . $idOrder;
      $row = $this->db(0)->get_cols_where('paket_order', 'detail_harga, id_toko, id_produk', $where, 0);
      if (!isset($row['detail_harga'])) {
         echo "Data paket tidak ditemukan";
         exit();
      }
      $detail = @unserialize($row['detail_harga']);
      if (!is_array($detail) || !isset($detail[$kl]['c_h'])) {
         echo "Detail harga tidak ditemukan";
         exit();
      }

      $jenis = (int) $id_pelanggan_jenis == 100 ? 2 : (int) $id_pelanggan_jenis;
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
      $update = $this->db(0)->update("paket_order", $set, $where);
      echo ($update['errno'] <> 0) ? $update['error'] : $update['errno'];

      $this->dataSynchrone();
   }

   function save($id_pelanggan_jenis, $ref_s)
   {
      $paket = (string) ($_POST['paket'] ?? '');
      $harga_paket = $_POST['harga_paket'] ?? 0;
      $myToko = (int) $this->userData['id_toko'];
      $draftRef = $this->draftRef();
      $ref_s = trim((string) $ref_s);
      $isNew = ($ref_s === '' || $ref_s === $draftRef);

      $count_price_locker = 0;
      $total_harga = 0;

      if ($isNew) {
         $ref = $myToko . date("ymdHi");
         $suffix = 1;
         while (is_array($this->db(0)->get_where_row('paket_main', "id = '" . addslashes($ref) . "'"))) {
            $ref = $myToko . date("ymdHi") . $suffix;
            $suffix++;
         }
         $ref_query = "'" . addslashes($draftRef) . "'";
      } else {
         if (!$this->assertPaketAccess($ref_s)) {
            echo "REF_MILIK_TOKO_LAIN";
            exit();
         }
         $ref = $ref_s;
         $ref_query = "'" . addslashes($ref) . "'";
      }

      // Semua komponen harus milik toko login. Jangan pernah menyedot baris
      // toko lain yang kebetulan memakai paket_ref yang sama.
      $allOrder = $this->db(0)->get_where('paket_order', "paket_ref = " . $ref_query);
      foreach ($allOrder as $do) {
         if ((int) ($do['id_toko'] ?? 0) !== $myToko) {
            echo "Komponen jasa #" . (int) $do['id_order_data'] . " (" . $do['produk'] . ") berasal dari toko lain. Hapus/perbaiki komponen tersebut sebelum menyimpan paket.";
            exit();
         }
      }
      $data['order'] = $allOrder;

      $allMutasi = $this->db(0)->get_where('paket_mutasi', "paket_ref = " . $ref_query);
      foreach ($allMutasi as $dm) {
         if ((int) ($dm['id_sumber'] ?? 0) !== $myToko) {
            echo "Komponen barang #" . (int) $dm['id'] . " (barang #" . (int) $dm['id_barang'] . ") berasal dari toko lain. Hapus/perbaiki komponen tersebut sebelum menyimpan paket.";
            exit();
         }
      }
      $data['mutasi'] = $allMutasi;
      $data['barang'] = $this->db(0)->get('master_barang', 'id');
      $hargaByToko = [];

      $detail_harga = [];
      foreach ($data['order'] as $do) {
         $detail_harga = unserialize($do['detail_harga']);
         $countDH = count($detail_harga);
         // Prioritas tunggal (Harga::lookup): exact id_produk menang,
         // generik hanya fallback; resolved per toko pemilik baris.
         $idTokoBaris = isset($do['id_toko']) ? $do['id_toko'] : $this->userData['id_toko'];
         if (!isset($hargaByToko[(int)$idTokoBaris])) {
            $hargaByToko[(int)$idTokoBaris] = $this->data('Harga')->resolved((int)$idTokoBaris);
         }
         $data_harga = $hargaByToko[(int)$idTokoBaris];
         if ($do['price_locker'] == 1) {
            $count_price_locker += 1;
            $countDH -= 1;

            foreach ($detail_harga as $kH => $dh_o) {
               $priceFound = $this->data('Harga')->lookup($data_harga, $dh_o['c_h'], $do['id_produk'], $id_pelanggan_jenis);
               if ($priceFound !== null) {
                  $total_harga += ($priceFound * $do['jumlah']);
               }
            }
         } else {
            foreach ($detail_harga as $kH => $dh_o) {
               $priceFound = $this->data('Harga')->lookup($data_harga, $dh_o['c_h'], $do['id_produk'], $id_pelanggan_jenis);
               if ($priceFound !== null) {
                  $total_harga += ($priceFound * $do['jumlah']);
                  $countDH -= 1;
               }
            }
         }

         if ($countDH <> 0) {
            echo "Lengkapi harga " . $do['produk'] . " terlebih dahulu!";
            exit();
         }
      }

      foreach ($data['mutasi'] as $dm) {
         $db = $data['barang'][$dm['id_barang']];
         $total_harga += ($db['harga_' . $id_pelanggan_jenis] * $dm['qty']);

         if ($dm['price_locker'] == 1) {
            $count_price_locker += 1;
            $harga = $db['harga_' . $id_pelanggan_jenis];
            if ($harga == 0) {
               echo "Lengkapi harga " . trim($db['brand'] . " " . $db['model']) .  " terlebih dahulu!";
               exit();
            }
         }
      }

      if ($count_price_locker <> 1) {
         die("Price Lock tidak Valid " . $count_price_locker);
      }

      if ($isNew) {
         $vals = "'" . addslashes($ref) . "'," . $myToko . ",'" . addslashes($paket) . "'," . $harga_paket;
         $in = $this->db(0)->insertCols('paket_main', 'id, id_toko, nama, harga_' . $id_pelanggan_jenis, $vals);
         if ($in['errno'] <> 0) {
            echo $in['error'];
            exit();
         }
      } else {
         $set = "nama = '" . addslashes($paket) . "', harga_" . $id_pelanggan_jenis . " = " . $harga_paket;
         $up = $this->db(0)->update('paket_main', $set, "id = '" . addslashes($ref) . "' AND id_toko = " . $myToko);
         if ($up['errno'] <> 0) {
            echo $up['error'];
            exit();
         }
      }

      if ($isNew) {
         $draftSql = addslashes($draftRef);
         $up = $this->db(0)->update('paket_order', "paket_ref = '" . addslashes($ref) . "'", "paket_ref = '" . $draftSql . "' AND id_toko = " . $myToko);
         if ($up['errno'] == 0) {
            $up2 = $this->db(0)->update('paket_mutasi', "paket_ref = '" . addslashes($ref) . "'", "paket_ref = '" . $draftSql . "' AND id_sumber = " . $myToko);
            if ($up2['errno'] <> 0) {
               echo $up2['error'];
               exit();
            }
         } else {
            echo $up['error'];
            exit();
         }
      }

      echo 0;
   }

   function deleteOrder()
   {
      $id_order = $_POST['id_order'];
      $where = "id_order_data =" . $id_order;
      $do = $this->db(0)->delete_where('paket_order', $where);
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
      $where = "id =" . $id;
      $do = $this->db(0)->delete_where('paket_mutasi', $where);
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

      $where = "id_order_data = '" . $id . "'";
      $set = "jumlah = " . $value;
      $update = $this->db(0)->update("paket_order", $set, $where);
      echo ($update['errno'] <> 0) ? $update['error'] : $update['errno'];
   }

   function load_aff($target, $ref = "", $id_pelanggan_jenis = "")
   {
      $ref = $this->normalizePaketRef($ref);
      if ($ref === null || (!$this->isDraftRef($ref) && !$this->assertPaketAccess($ref))) {
         $ref = $this->draftRef();
      }
      foreach ($this->dToko as $dt) {
         if ($dt['id_toko'] == $target) {
            $data['toko'] = $dt['nama_toko'];
         }
      }

      $data['produk'] = $this->db(0)->get_where('produk', 'pj = 0 ORDER BY freq DESC, id_produk');
      $data['id_toko'] = $target;
      $data['ref'] = $ref;
      $data['id_pelanggan_jenis'] = $id_pelanggan_jenis;
      $this->view(__CLASS__ . "/afiliasi", $data);
   }
}
