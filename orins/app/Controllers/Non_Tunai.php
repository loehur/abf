<?php

class Non_Tunai extends Controller
{
   public function __construct()
   {
      $this->session_cek();
      $this->dataBootstrap();
      if (!in_array($this->userData['user_tipe'], PV::PRIV[5])) {
         $this->model('Log')->write($this->userData['user'] . " Force Logout. Hacker!");
         $this->logout();
      }

      $this->v_content = __CLASS__ . "/content";
      $this->v_viewer = "Layouts/viewer";
   }

   public function index()
   {
      $this->view("Layouts/layout_main", [
         "content" => $this->v_content,
         "title" => "Finance - Non Tunai"
      ]);
      $this->viewer();
   }

   public function viewer($parse = "")
   {
      $this->view($this->v_viewer, ["controller" => __CLASS__, "parse" => $parse]);
   }

   public function content($parse = "")
   {
      $data['pelanggan'] = $this->db(0)->get('pelanggan', 'id_pelanggan');
      $data['toko'] = $this->db(0)->get('toko', 'id_toko');
      $data['payment_account'] = $this->db(0)->get_where('payment_account', "id_toko = '" . $this->userData['id_toko'] . "' ORDER BY freq DESC", 'id');

      $where = "id_toko = " . $this->userData['id_toko'] . " AND status_mutasi = 0 AND (metode_mutasi = 2 OR jenis_transaksi = 4) AND (id_client <> 0 OR jenis_transaksi = 4)";
      $data['kas'] = $this->db(0)->get_where('kas', $where, 'ref_bayar', 1);

      $data['kas_group'] = [];
      $data['charge'] = [];
      $data['ref'] = [];

      $refs = [];
      foreach (array_keys($data['kas']) as $r) {
         $r = trim((string) $r);
         if ($r !== '') {
            $refs[] = "'" . addslashes($r) . "'";
         }
      }
      if (count($refs) > 0) {
         $ref_list = implode(',', $refs);

         $cols = "ref_bayar, note, SUM(jumlah) as jumlah";
         $where = "ref_bayar IN (" . $ref_list . ") GROUP BY ref_bayar";
         $data['kas_group'] = $this->db(0)->get_cols_where('kas', $cols, $where, 1, 'ref_bayar');
      }

      $where = "id_toko = " . $this->userData['id_toko'] . " AND metode_mutasi = 2 AND id_client <> 0 AND status_mutasi <> 0 ORDER BY updateTime DESC LIMIT 20";
      $data['kas_trx'] = $this->db(0)->get_where('kas', $where, 'ref_transaksi', 1);
      $reft_list = [];
      foreach (array_keys($data['kas_trx']) as $r) {
         $r = trim((string) $r);
         if ($r !== '') {
            $reft_list[] = "'" . addslashes($r) . "'";
         }
      }
      $where_ref = "ref IN (" . (count($reft_list) > 0 ? implode(',', $reft_list) : "''") . ")";
      $data['ref'] = $this->db(0)->get_where('ref', $where_ref, 'ref');

      $data['kas_done'] = $this->db(0)->get_where('kas', $where, 'ref_bayar', 1);
      $this->view($this->v_content, $data);
   }

   function action()
   {
      $id = $_POST['id'];
      $val = $_POST['val'];
      $note = $_POST['note'];
      $where_kas = "id_kas = " . $id;
      $set = "status_mutasi = " . $val . ", id_finance_nontunai = " . $this->userData['id_user'];

      if ($val == 2) {
         $row = $this->db(0)->get_where_row("kas", $where_kas);
         // Refund bukan pembayaran: jangan batalkan status tuntas order, cukup
         // lepas penanda refund supaya kasir bisa mengajukan ulang.
         if ((int) ($row['jenis_transaksi'] ?? 0) === 4) {
            $this->clearRefundMarker($row);
         } elseif (!empty($row['ref_transaksi'])) {
            $undo = $this->data('Operasi')->un_tuntas($row['ref_transaksi']);
            if ($undo['status'] == 'failed') {
               echo $undo['error'];
               exit();
            }
         }

         $set = "note_batal = '" . $note . "', status_mutasi = " . $val . ", id_finance_nontunai = " . $this->userData['id_user'];
      }

      $where = "id_kas = " . $id;
      $update = $this->db(0)->update("kas", $set, $where_kas);

      echo $update['errno'];
   }

   function actionMulti()
   {
      $ref_bayar = $_POST['id'];
      $val = $_POST['val'];
      $note = $_POST['note'];
      $where_kas = "ref_bayar = '" . $ref_bayar . "'";
      if (trim((string) $ref_bayar) === '') {
         echo "Baris ini tidak punya kode bayar; gunakan Verify Terpilih";
         exit();
      }

      if($val == 2){
         $kas_data = $this->db(0)->get_where("kas", $where_kas);
         $processed_refs = [];
         
         foreach($kas_data as $kd){
            if ((int) ($kd['jenis_transaksi'] ?? 0) === 4) {
               $this->clearRefundMarker($kd);
               continue;
            }
            $ref = $kd['ref_transaksi'];
            if(!in_array($ref, $processed_refs) && $ref != ""){
                $undo = $this->data('Operasi')->un_tuntas($ref);
                if ($undo['status'] == 'failed') {
                    echo "Ref " . $ref . ": " . $undo['error'];
                    exit();
                }
                $processed_refs[] = $ref;
            }
         }
      }

      $set = "note_batal = '" . $note . "', status_mutasi = " . $val . ", id_finance_nontunai = " . $this->userData['id_user'];

      $where = "ref_bayar = '" . $ref_bayar . "'";
      $update = $this->db(0)->update("kas", $set, $where);
      if ($update['errno'] <> 0) {
         echo $update['error'];
         exit();
      } else {
         echo 0;
      }
   }

   private function clearRefundMarker($row)
   {
      $ref = (string) ($row['ref_transaksi'] ?? '');
      if ($ref === '') {
         return;
      }
      $where = "ref = '" . $ref . "' AND refund_metod = 2 AND refund = " . (float) $row['jumlah'];
      $this->db(0)->update("order_data", "refund = 0, refund_metod = 0", $where);
   }

   function verifyChecked()
   {
      $ids = isset($_POST['ids']) ? $_POST['ids'] : [];
      if (!is_array($ids)) {
         $ids = array_filter(array_map('trim', explode(',', (string) $ids)));
      }
      if (count($ids) == 0) {
         echo "Tidak ada transaksi dipilih";
         exit();
      }

      $userId = (int) $this->userData['id_user'];
      foreach ($ids as $id) {
         $id = (int) $id;
         if ($id <= 0) {
            continue;
         }
         $update = $this->db(0)->update("kas", "status_mutasi = 1, id_finance_nontunai = " . $userId, "id_kas = " . $id);
         if ($update['errno'] <> 0) {
            echo $update['error'];
            exit();
         }
      }

      echo 0;
   }
}
