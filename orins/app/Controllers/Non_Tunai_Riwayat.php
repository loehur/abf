<?php

class Non_Tunai_Riwayat extends Controller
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
         "title" => "Finance - Non Tunai Riwayat"
      ]);
      $this->viewer();
   }

   public function viewer($parse = "")
   {
      $this->view($this->v_viewer, ["controller" => __CLASS__, "parse" => $parse]);
   }

   public function content($parse = "")
   {
      if (str_contains($parse, "-")) {
         $month = $parse;
      } else {
         if (empty($parse)) {
            $id = "";
            $month = date("Y-m-d");
         } else {
            $id = $parse;
            $month = date("Y-m-d");
         }
      }

      $data['m'] = $month;
      $data['pelanggan'] = $this->db(0)->get('pelanggan', 'id_pelanggan');
      $data['toko'] = $this->db(0)->get('toko', 'id_toko');
      $data['payment_account'] = $this->db(0)->get_where('payment_account', "id_toko = '" . $this->userData['id_toko'] . "' ORDER BY freq DESC", 'id');

      if (empty($id)) {
         $where = "insertTime LIKE '%" . $month . "%' AND id_toko = " . $this->userData['id_toko'] . " AND metode_mutasi = 2 AND id_client <> 0 AND (status_mutasi = 1 OR status_mutasi = 2) ORDER BY updateTime DESC";
      } else {
         $where = "id_kas = " . $id . " AND id_toko = " . $this->userData['id_toko'] . " AND metode_mutasi = 2 AND id_client <> 0 AND (status_mutasi = 1 OR status_mutasi = 2) ORDER BY updateTime DESC";
      }

      $data['kas_trx'] = $this->db(0)->get_where('kas', $where, 'ref_transaksi', 1);
      $ref_trx = array_keys($data['kas_trx']);
      $reft_list = "0";
      foreach ($ref_trx as $r) {
         $reft_list .= $r . ",";
      }
      $reft_list = rtrim($reft_list, ',');
      $where_ref = "ref IN (" . $reft_list . ")";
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
         if ((int) ($row['jenis_transaksi'] ?? 0) === 4) {
            // Refund: jangan batalkan status tuntas order, cukup lepas penanda refund.
            $ref = (string) ($row['ref_transaksi'] ?? '');
            if ($ref !== '') {
               $where_od = "ref = '" . $ref . "' AND refund_metod = 2 AND refund = " . (float) $row['jumlah'];
               $this->db(0)->update("order_data", "refund = 0, refund_metod = 0", $where_od);
            }
         } else {
            $set_ = "tuntas = 0";
            $ref = $this->db(0)->get_where_row("kas", $where_kas)['ref_transaksi'];
            $where = "ref = '" . $ref . "'";
            $this->db(0)->update("order_data", $set_, $where);
            $this->db(0)->update("ref", $set_, $where);
         }

         $set = "note_batal = '" . $note . "', status_mutasi = " . $val . ", id_finance_nontunai = " . $this->userData['id_user'];
      }

      $where = "id_kas = " . $id;
      $update = $this->db(0)->update("kas", $set, $where_kas);

      echo $update['errno'];
   }

   function cekOrder($ref)
   {
      $data['kas'] = [];
      $data['order'] = [];

      $data['pelanggan'] = $this->db(0)->get('pelanggan');
      $data['karyawan'] = $this->db(0)->get('karyawan');


      $where = "ref = '" . $ref . "'";
      $data['order'] = $this->db(0)->get_where('order_data', $where);

      $where = "ref_transaksi = '" . $ref . "'";
      $data['kas'] = $this->db(0)->get_where('kas', $where);


      $this->view(__CLASS__ . "/cek", $data);
   }
}
