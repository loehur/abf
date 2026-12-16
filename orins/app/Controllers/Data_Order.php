<?php

class Data_Order extends Controller
{
   public function __construct()
   {
      $this->session_cek();
      $this->dataBootstrap();

      if (!in_array($this->userData['user_tipe'], PV::PRIV[3]) && !in_array($this->userData['user_tipe'], PV::PRIV[9])) {
         $this->model('Log')->write($this->userData['user'] . " Force Logout. Hacker!");
         $this->logout();
      }

      $this->v_content = __CLASS__ . "/content";
      $this->v_viewer = "Layouts/viewer";
   }

   public function index($parse, $parse_2 = 0)
   {
      $title = "";
      switch ($parse_2) {
         case 1:
            $title = "Data Order - Proses (Umum)";
            break;
         case 2:
            $title = "Data Order - Proses (R/D)";
            break;
         case 3:
            $title = "Data Order - Proses (Online)";
            break;
         case 4:
            $title = "Data Order - AFF (IN)";
            break;
         case 5:
            $title = "Data Order - AFF (OUT)";
            break;
         case 100:
            $title = "Data Order - Proses (Stok)";
            break;
      }

      $this->view("Layouts/layout_main", [
         "content" => $this->v_content,
         "title" => $title
      ]);

      $this->viewer($parse, $parse_2);
   }

   public function viewer($parse = 0, $parse_2 = 0)
   {
      $this->view($this->v_viewer, ["controller" => __CLASS__, "parse" => $parse, "parse_2" => $parse_2]);
   }

   public function content($parse = 0, $parse_2 = 0)
   {
      $data['parse'] = $parse;
      $data['parse_2'] = $parse_2;
      $data['pelanggan'] = $this->db(0)->get('pelanggan', 'id_pelanggan');
      $data['karyawan'] = $this->db(0)->get('karyawan', 'id_karyawan');
      $where = "tuntas = 0";
      $data['data_ref'] = $this->db(0)->get_where('ref', $where, 'ref');

      switch ($parse) {
         case 0:
            //DALAM PROSES 7 HARI
            $where = "id_pelanggan_jenis = " . $parse_2 . " AND (id_toko = " . $this->userData['id_toko'] . " OR id_afiliasi = " . $this->userData['id_toko'] . ") AND id_pelanggan <> 0 AND tuntas = 0 AND CURDATE() <= (insertTime + INTERVAL 6 DAY) ORDER BY id_order_data DESC";
            $where2 = "jenis_target = " . $parse_2 . " AND (id_sumber = " . $this->userData['id_toko'] . ") AND id_target <> 0 AND jenis = 2 AND tuntas = 0 AND CURDATE() <= (insertTime + INTERVAL 6 DAY) AND pid = 0 ORDER BY id DESC";
            break;
         case 1:
            //DALAM PROSES > 7 HARI
            $where = "id_pelanggan_jenis = " . $parse_2 . " AND (id_toko = " . $this->userData['id_toko'] . " OR id_afiliasi = " . $this->userData['id_toko'] . ") AND id_pelanggan <> 0 AND tuntas = 0 AND (CURDATE() > (insertTime + INTERVAL 6 DAY) AND CURDATE() <= (insertTime + INTERVAL 30 DAY)) ORDER BY id_order_data DESC";
            $where2 = "jenis_target = " . $parse_2 . " AND (id_sumber = " . $this->userData['id_toko'] . ") AND id_target <> 0 AND jenis = 2 AND tuntas = 0 AND (CURDATE() > (insertTime + INTERVAL 6 DAY) AND CURDATE() <= (insertTime + INTERVAL 30 DAY)) AND pid = 0 ORDER BY id DESC";
            break;
         case 2:
            //DALAM PROSES > 30 HARI
            $where = "id_pelanggan_jenis = " . $parse_2 . " AND (id_toko = " . $this->userData['id_toko'] . " OR id_afiliasi = " . $this->userData['id_toko'] . ") AND id_pelanggan <> 0 AND tuntas = 0 AND (CURDATE() > (insertTime + INTERVAL 30 DAY) AND CURDATE() <= (insertTime + INTERVAL 365 DAY)) ORDER BY id_order_data DESC";
            $where2 = "jenis_target = " . $parse_2 . " AND (id_sumber = " . $this->userData['id_toko'] . ") AND id_target <> 0 AND jenis = 2 AND tuntas = 0 AND (CURDATE() > (insertTime + INTERVAL 30 DAY) AND CURDATE() <= (insertTime + INTERVAL 365 DAY)) AND pid = 0 ORDER BY id DESC";
            break;
         case 3:
            //DALAM PROSES > 1 TAHUN
            $where = "id_pelanggan_jenis = " . $parse_2 . " AND (id_toko = " . $this->userData['id_toko'] . " OR id_afiliasi = " . $this->userData['id_toko'] . ") AND id_pelanggan <> 0 AND tuntas = 0 AND CURDATE() > (insertTime + INTERVAL 365 DAY) ORDER BY id_order_data DESC";
            $where2 = "jenis_target = " . $parse_2 . " AND (id_sumber = " . $this->userData['id_toko'] . ") AND id_target <> 0 AND jenis = 2 AND tuntas = 0 AND CURDATE() > (insertTime + INTERVAL 365 DAY) AND pid = 0 ORDER BY id DESC";
            break;
      }

      switch ($parse_2) {
         case 4:
            $where = "id_afiliasi = " . $this->userData['id_toko'] . " AND id_pelanggan <> 0 AND tuntas = 0 AND id_ambil_aff = 0 AND id_ambil = 0 ORDER BY id_order_data DESC";
            break;
         case 5:
            $where = "id_afiliasi <> " . $this->userData['id_toko'] . " AND id_afiliasi <> 0 AND id_pelanggan <> 0 AND tuntas = 0 AND id_ambil_aff = 0 AND id_ambil = 0 ORDER BY id_order_data DESC";
            break;
      }

      $data['order'] = $this->db(0)->get_where('order_data', $where, 'ref', 1);
      $data['mutasi'] = $this->db(0)->get_where('master_mutasi', $where2, 'ref', 1);

      $ref1 = array_keys($data['order']);
      $ref2 = array_keys($data['mutasi']);
      $refs = array_unique(array_merge($ref1, $ref2));

      $data['kas'] = [];
      $data['diskon'] = [];

      if (count($refs) > 0) {
         $ref_list = "";
         foreach ($refs as $r) {
            $ref_list .= $r . ",";
         }
         $ref_list = rtrim($ref_list, ',');

         $cols = "ref_transaksi, SUM(jumlah) AS jumlah";
         $where = "ref_transaksi IN (" . $ref_list . ") AND status_mutasi <> 2 GROUP BY ref_transaksi";
         $data['kas'] = $this->db(0)->get_cols_where('kas', $cols, $where, 1, 'ref_transaksi');
         $where = "ref_transaksi IN (" . $ref_list . ") AND cancel = 0 GROUP BY ref_transaksi";
         $data['diskon'] = $this->db(0)->get_cols_where('xtra_diskon', $cols, $where, 1, 'ref_transaksi');
         $data['charge'] = $this->db(0)->get_cols_where('charge', $cols, $where, 1, 'ref_transaksi');

         //UPDATE BELUM TUNTAS
         $set = "tuntas = 0, tuntas_date = ''";
         $where = "ref IN (" . $ref_list . ")";
         $this->db(0)->update("ref", $set, $where);
      }

      $data['refs'] = $refs;
      $this->view($this->v_content, $data);
   }

   function cancel()
   {
      $mode = $_POST['tb'];
      $id = $_POST['cancel_id'];
      $reason = $_POST['reason'];
      $karyawan = $_POST['id_karyawan'];

      $this->db(0)->query("START TRANSACTION");

      if ($mode == 0) {
         $cek = $this->db(0)->get_where_row("order_data", "id_order_data = " . $id);
      } else {
         $cek = $this->db(0)->get_where_row("master_mutasi", "id = " . $id);
      }

      if (!isset($cek) || empty($cek)) {
          $this->db(0)->query("ROLLBACK");
          echo "Cancel Failed: Data with ID $id not found.";
          exit();
      }

      $plock = $cek['price_locker'];
      $pref = $cek['paket_ref'];
      $pgrup = $cek['paket_group'];
      $ref = $cek['ref'];

      $dateNow = date("Y-m-d H:i:s");

      // Shared Where for Package
      $where_paket = "";
      if ($plock == 1) {
         $where_paket = "ref = '" . $ref . "' AND paket_ref = '" . $pref . "' AND paket_group = '" . $pgrup . "'";
      }

      if ($mode == 0) {
         // Cancel Order Data
         if ($plock == 1) {
            $set = "stat = 2, diskon = 0";
            $update = $this->db(0)->update("master_mutasi", $set, $where_paket);
            if ($update['errno'] <> 0) {
               $this->db(0)->query("ROLLBACK");
               echo "Cancel Failed (MM-Paket): " . $update['error'];
               exit();
            }
            $target_where = $where_paket;
         } else {
            $target_where = "id_order_data = " . $id;
         }

         $set = "id_cancel = " . $karyawan . ", cancel = 1, cancel_reason = '" . $reason . "', tgl_cancel = '" . $dateNow . "', diskon = 0";
         $update = $this->db(0)->update("order_data", $set, $target_where);
         
         if ($update['errno'] <> 0) {
            $this->db(0)->query("ROLLBACK");
            echo "Cancel Failed (Order): " . $update['error'];
            exit();
         }

         // Cancel related mutasi (pid)
         $where2 = "pid = " . $id;
         $set2 = "stat = 2, note = '" . $reason . "', diskon = 0";
         $update2 = $this->db(0)->update("master_mutasi", $set2, $where2);
         if ($update2['errno'] <> 0) {
             $this->db(0)->query("ROLLBACK");
             echo "Cancel Failed (MM-Rel): " . $update2['error'];
             exit();
         }
         
      } else {
         // Cancel Mutasi directly
         if ($plock == 1) {
             $set = "id_cancel = " . $karyawan . ", cancel = 1, cancel_reason = '" . $reason . "', tgl_cancel = '" . $dateNow . "', diskon = 0";
             $update = $this->db(0)->update("order_data", $set, $where_paket);
             if ($update['errno'] <> 0) {
                 $this->db(0)->query("ROLLBACK");
                 echo "Cancel Failed (Order-Paket): " . $update['error'];
                 exit();
             }
             
             $set2 = "stat = 2, note = '" . $reason . "', diskon = 0";
             $update2 = $this->db(0)->update("master_mutasi", $set2, $where_paket);
              if ($update2['errno'] <> 0) {
                 $this->db(0)->query("ROLLBACK");
                 echo "Cancel Failed (MM-Paket): " . $update2['error'];
                 exit();
             }
         } else {
             $where = "id = " . $id;
             $set = "stat = 2, note = '" . $reason . "', diskon = 0";
             $update = $this->db(0)->update("master_mutasi", $set, $where);
             if ($update['errno'] <> 0) {
                 $this->db(0)->query("ROLLBACK");
                 echo "Cancel Failed (MM): " . $update['error'];
                 exit();
             }
         }
      }

      $this->db(0)->query("COMMIT");
      echo 0;
   }

   function tukarSN()
   {
      $this->verifySpvPin($_POST['pin'] ?? '');

      $id = $_POST['tukarSN_id'];
      $reason = $_POST['reason'];
      $sn_baru = $_POST['sn_baru'];
      $where = "id = " . $id;
      $cek = $this->db(0)->get_where_row("master_mutasi", $where);

      $sisa_stok = $this->data('Barang')->sisa_stok($cek['id_barang'], $cek['id_sumber'], $sn_baru, $cek['sds']);

      if ($sisa_stok <= 0) {
         echo "Stok Produk SN tersebut tidak tersedia!";
         exit();
      }

      $set = "sn = '" . $sn_baru . "', note = '" . $reason . "'";
      $update = $this->db(0)->update("master_mutasi", $set, $where);
      if ($update['errno'] <> 0) {
         echo $update['error'];
         exit();
      } else {
         $cols = "ref, jenis, id_barang_1, id_barang_2, sn_1, sn_2";
         $vals = "'" . $cek['ref'] . "',1,'" . $cek['id_barang'] . "','" . $cek['id_barang'] . "','" . $cek['sn'] . "','" . $sn_baru . "'";
         $do = $this->db(0)->insertCols('barang_log', $cols, $vals);
         if ($do['errno'] <> 0) {
            echo $do['error'];
            exit();
         }
      }

      echo 0;
   }

   function tukarBarang()
   {
      $this->verifySpvPin($_POST['pin'] ?? '');

      $id = $_POST['tukarBarang_id'];
      $reason = trim($_POST['reason'] ?? '');
      $sn_baru = trim($_POST['sn_baru'] ?? '');
      $id_baru = trim($_POST['id_baru'] ?? '');
      $sds_baru = isset($_POST['sds_baru']) ? (int)$_POST['sds_baru'] : -1;
      if ($sds_baru < 0 || $sds_baru > 1) {
         echo "SDS harus dipilih (Ya/Tidak)!";
         exit();
      }

      $where = "id = " . intval($id);
      $cek = $this->db(0)->get_where_row("master_mutasi", $where);
      if (!$cek) {
         echo "Data tidak ditemukan!";
         exit();
      }

      $id_sumber = (int)($cek['id_sumber'] ?? 0);
      $id_toko = (int)$this->userData['id_toko'];

      // Cek barang baru - pakai sn kosong untuk barang non-SN
      $barang_baru = $this->db(0)->get_where_row('master_barang', "id = '" . addslashes($id_baru) . "'");
      if (!$barang_baru) {
         echo "ID Barang tidak ditemukan!";
         exit();
      }

      $sn_cek = $sn_baru;
      if (isset($barang_baru['sn']) && $barang_baru['sn'] == 0) {
         $sn_cek = '';
      }

      // Cek stok spesifik SDS yang dipilih - tidak fallback ke total
      $sisa_stok = $this->data('Barang')->sisa_stok($id_baru, $id_sumber, $sn_cek, $sds_baru);
      if ($sisa_stok <= 0 && $id_sumber != $id_toko) {
         $sisa_stok = $this->data('Barang')->sisa_stok($id_baru, $id_toko, $sn_cek, $sds_baru);
      }

      if ($sisa_stok <= 0) {
         echo "Stok Barang tersebut tidak tersedia!";
         exit();
      }

      $set = "id_barang = '" . addslashes($id_baru) . "', sn = '" . addslashes($sn_baru) . "', sds = " . $sds_baru . ", note = '" . addslashes($reason) . "'";
      $update = $this->db(0)->update("master_mutasi", $set, $where);
      if ($update['errno'] <> 0) {
         echo $update['error'];
         exit();
      } else {
         $cols = "ref, jenis, id_barang_1, id_barang_2, sn_1, sn_2";
         $vals = "'" . $cek['ref'] . "',2,'" . $cek['id_barang'] . "','" . $id_baru . "','" . $cek['sn'] . "','" . $sn_baru . "'";
         $do = $this->db(0)->insertCols('barang_log', $cols, $vals);
         if ($do['errno'] <> 0) {
            echo $do['error'];
            exit();
         }
      }


      echo 0;
   }

   function cancel_diskon()
   {
      if (in_array($this->userData['user_tipe'], PV::PRIV[2])) {
         $id = $_POST['cancel_id_diskon'];
         $reason = $_POST['reason'];
         $karyawan = $this->userData['id_user'];

         $where = "id_diskon = " . $id;
         $dateNow = date("Y-m-d H:i:s");
         $set = "cancel_id = " . $karyawan . ", cancel = 1, cancel_reason = '" . $reason . "', cancel_date = '" . $dateNow . "'";
         $update = $this->db(0)->update("xtra_diskon", $set, $where);
         echo ($update['errno'] <> 0) ? $update['error'] : $update['errno'];
      } else {
         echo "User Forbidden";
      }
   }

   function cancel_charge()
   {
      if (in_array($this->userData['user_tipe'], PV::PRIV[2])) {
         $id = $_POST['cancel_id_charge'];
         $reason = $_POST['reason'];
         $karyawan = $this->userData['id_user'];

         $where = "id = " . $id;
         $dateNow = date("Y-m-d H:i:s");
         $set = "cancel_id = " . $karyawan . ", cancel = 1, cancel_reason = '" . $reason . "', cancel_date = '" . $dateNow . "'";
         $update = $this->db(0)->update("charge", $set, $where);
         echo ($update['errno'] <> 0) ? $update['error'] : $update['errno'];
      } else {
         echo "User Forbidden";
         exit();
      }
   }

   function ambil()
   {
      $id = $_POST['ambil_id'];
      $id_karyawan = $_POST['id_karyawan'];
      $id_driver = $_POST['id_driver'];

      $up = $this->data('Operasi')->ambil($id, $id_karyawan, $id_driver);
      echo $up['errno'] <> 0 ? $up['error'] : 0;
   }

   function ambil_semua()
   {
      $ref = $_POST['ambil_ref'];
      $id_karyawan = $_POST['id_karyawan'];
      $id_driver = $_POST['id_driver'];

      if (isset($_POST['id_toko'])) {
         $id_toko = $_POST['id_toko'];
      } else {
         $id_toko = 0;
      }

      if (isset($_POST['mode'])) {
         $mode = $_POST['mode'];
      } else {
         $mode = 0;
      }

      if ($mode == 1) {
         $up1 = $this->db(0)->update("master_input", "id_driver = " . $id_driver, "id = '" . $ref . "'");
         if ($up1['errno'] <> 0) {
            echo $up1['error'];
            exit();
         } else {
            echo 0;
            exit();
         }
      } else {
         $up = $this->data('Operasi')->ambil_semua($ref, $id_karyawan, $id_driver, $id_toko, $mode);
         echo $up['errno'] <> 0 ? $up['error'] : 0;
      }
   }

   function batal_ambil()
   {
      if (!in_array($this->userData['user_tipe'], PV::PRIV[2])) {
         echo "User Forbidden";
         exit();
      }

      $ref = $_POST['batal_ambil_ref'];
      $reason = $_POST['reason'];

      $up = $this->data('Operasi')->batal_ambil($ref, $reason);
      echo $up['errno'] <> 0 ? $up['error'] : 0;
   }

   public function print($parse = "")
   {
      $data['pelanggan'] = $this->db(0)->get('pelanggan', 'id_pelanggan');
      $data['karyawan'] = $this->db(0)->get('karyawan', 'id_karyawan');
      $data['barang'] = $this->db(0)->get('master_barang', 'id');
      $data['payment_account'] = $this->db(0)->get_where('payment_account', "id_toko = '" . $this->userData['id_toko'] . "' ORDER BY freq DESC", 'id');

      $data['parse'] = $parse;
      $data['preview'] = isset($_GET['preview']) && $_GET['preview'] == '1';

      $where = "ref = '" . $parse . "' AND cancel = 0";

      $data['order'] = [];
      $data['mutasi'] = [];

      $data['order'] = $this->db(0)->get_where('order_data', $where);

      // Toko afiliasi perlu membaca seluruh item mutasi pada ref yang sama.
      // Price locker sebuah paket dapat berada di master_mutasi milik toko asal,
      // sementara item produksi pada ref tersebut dikerjakan oleh toko afiliasi.
      $isAffiliateOrder = false;
      foreach ($data['order'] as $do) {
         if ((int)($do['id_afiliasi'] ?? 0) === (int)$this->userData['id_toko']) {
            $isAffiliateOrder = true;
            break;
         }
      }
      $where_mutasi = "ref = '" . $parse . "'";
      if (!$isAffiliateOrder) {
         $where_mutasi = "id_sumber = " . $this->userData['id_toko'] . " AND " . $where_mutasi;
      }
      $data['mutasi'] = $this->db(0)->get_where('master_mutasi', $where_mutasi);

      $data['spk_bertahap'] = [];
      $printOrderIds = [];
      if (is_array($data['order'])) {
         foreach ($data['order'] as $od) {
            if (isset($od['id_order_data'])) {
               $printOrderIds[] = (int) $od['id_order_data'];
            }
         }
      }
      $printOrderIds = array_values(array_unique(array_filter($printOrderIds)));
      if (count($printOrderIds) > 0) {
         $btRows = $this->db(0)->get_where('spk_bertahap', 'id_order_data IN (' . implode(',', $printOrderIds) . ') ORDER BY tahap ASC');
         $data['spk_bertahap'] = $this->model('SpkBertahap')->groupByOrderId($btRows);
      }

      $where_ref = "ref = '" . $parse . "'";
      $refRow = $this->db(0)->get_where_row('ref', $where_ref, 'ref');
      $data['mark'] = $refRow['mark'] ?? '';
      $data['printed'] = (int)($refRow['printed'] ?? 0);
      $data['is_reprint'] = $data['printed'] >= 2;

      $where = "ref_transaksi = '" . addslashes($parse) . "' AND cancel = 0";
      $chargeRows = $this->db(0)->get_where('charge', $where);
      $data['charge'] = [];
      if (is_array($chargeRows) && count($chargeRows) > 0) {
         $chargeTotal = 0;
         foreach ($chargeRows as $ch) {
            $chargeTotal += (int) ($ch['jumlah'] ?? 0);
         }
         $data['charge'] = $chargeRows[0];
         $data['charge']['jumlah'] = $chargeTotal;
      }

      $data['paket'] = [];
      $data['list_paket'] = $this->db(0)->get('paket_main', 'id');
      foreach ($data['order'] as $key => $do) {
         if ($do['paket_ref'] <> "") {
            // Paket dikelompokkan per instance (paket_group), bukan per definisi (paket_ref).
            // Satu ref bisa membeli paket yang sama beberapa kali; tiap pembelian punya
            // paket_group dan price-locker sendiri sehingga totalnya harus dihitung terpisah.
            $pg = ($do['paket_group'] <> "") ? $do['paket_group'] : $do['paket_ref'];
            $data['paket'][$pg]['ref'] = $do['paket_ref'];
            if (isset($data['paket'][$pg]['harga'])) {
               $data['paket'][$pg]['harga'] += (($do['harga'] * $do['jumlah']) + $do['harga_paket']);
            } else {
               $data['paket'][$pg]['harga'] = (($do['harga'] * $do['jumlah']) + $do['harga_paket']);
            }
            if (!isset($data['paket'][$pg]['order'])) {
               $data['paket'][$pg]['order'] = [];
            }
            if ($do['price_locker'] == 1) {
               if (!isset($data['paket'][$pg]['qty'])) {
                  $get = $this->db(0)->get_where_row('paket_order', "paket_ref = '" . $do['paket_ref'] . "' AND price_locker = 1");
                  if (isset($get['jumlah'])) {
                     $data['paket'][$pg]['qty'] = $do['jumlah'] / $get['jumlah'];
                  }
               }
            }
            array_push($data['paket'][$pg]['order'], $do);
            unset($data['order'][$key]);
         }
      }
      foreach ($data['mutasi'] as $key => $do) {
         if ($do['paket_ref'] <> "") {
            $pg = ($do['paket_group'] <> "") ? $do['paket_group'] : $do['paket_ref'];
            $data['paket'][$pg]['ref'] = $do['paket_ref'];
            if (isset($data['paket'][$pg]['harga'])) {
               $data['paket'][$pg]['harga'] += (($do['harga_jual'] * $do['qty']) + $do['harga_paket']);
            } else {
               $data['paket'][$pg]['harga'] = (($do['harga_jual'] * $do['qty']) + $do['harga_paket']);
            }
            if (!isset($data['paket'][$pg]['barang'])) {
               $data['paket'][$pg]['barang'] = [];
            }

            if ($do['price_locker'] == 1) {
               if (!isset($data['paket'][$pg]['qty'])) {
                  $get = $this->db(0)->get_where_row('paket_mutasi', "paket_ref = '" . $do['paket_ref'] . "' AND price_locker = 1");
                  if (isset($get['qty'])) {
                     $data['paket'][$pg]['qty'] = $do['qty'] / $get['qty'];
                  }
               }
            }
            array_push($data['paket'][$pg]['barang'], $do);
            unset($data['mutasi'][$key]);
         }
      }

      $where = "id_toko = " . $this->userData['id_toko'] . " AND jenis_transaksi = 1 AND ref_transaksi = '" . $parse . "'";
      $data['kas'] = $this->db(0)->get_where('kas', $where);

      $where = "id_toko = " . $this->userData['id_toko'] . " AND ref_transaksi = '" . $parse . "'";
      $data['diskon'] = $this->db(0)->get_where('xtra_diskon', $where);

      $this->view(__CLASS__ . "/print", $data);
   }

   /**
    * Validasi PIN Supervisor (user_tipe SPV toko yang sama).
    * PIN Master (user_tipe 0) juga diterima.
    * User yang submit tidak harus SPV — cukup punya PIN Supervisor/Master yang benar.
    */
   private function verifySpvPin($pinInput)
   {
      $pinInput = trim((string) $pinInput);
      if ($pinInput === '') {
         echo "PIN Supervisor wajib diisi.";
         exit();
      }

      if (!preg_match('/^\d{4}$/', $pinInput)) {
         echo "PIN harus 4 digit angka.";
         exit();
      }

      $pinEnc = $this->model('Enc')->enc($pinInput);
      $pinEsc = addslashes($pinEnc);

      // Master — diterima lintas toko
      $master = $this->db(0)->get_where_row(
         'user',
         "user_tipe = 0 AND pin <> '' AND pin = '" . $pinEsc . "' LIMIT 1"
      );
      if (is_array($master) && !empty($master['id_user'])) {
         return;
      }

      // SPV toko yang sama
      $spv = $this->db(0)->get_where_row(
         'user',
         "user_tipe = 1 AND id_toko = " . (int) $this->userData['id_toko']
            . " AND pin <> '' AND pin = '" . $pinEsc . "' LIMIT 1"
      );
      if (is_array($spv) && !empty($spv['id_user'])) {
         return;
      }

      echo "PIN Supervisor salah!";
      exit();
   }
}
