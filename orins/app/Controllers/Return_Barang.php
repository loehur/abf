<?php

/**
 * Antrian return barang: pengajuan dari kasir/data operasi, checking & approval
 * oleh finance (PV::PRIV[5]) atau tax/gudang (PV::PRIV[8]).
 */
class Return_Barang extends Controller
{
   function __construct()
   {
      $this->dataBootstrap();
      $tipe = (int) ($this->userData['user_tipe'] ?? -1);
      $allowed = array_merge(PV::PRIV[2], PV::PRIV[5], PV::PRIV[8]);
      if (!in_array($tipe, $allowed, true) && $tipe !== 0) {
         $this->model('Log')->write($this->userData['user'] . " Force Logout. Hacker!");
         $this->logout();
      }

      $this->v_content = __CLASS__ . "/content";
      $this->v_viewer = "Layouts/viewer";
   }

   private function back($url)
   {
      header('Location: ' . PV::BASE_URL . $url);
      exit();
   }

   private function isApprover()
   {
      $tipe = (int) ($this->userData['user_tipe'] ?? -1);
      return in_array($tipe, array_merge(PV::PRIV[5], PV::PRIV[8]), true) || $tipe === 0;
   }

   private function isKasir()
   {
      $tipe = (int) ($this->userData['user_tipe'] ?? -1);
      return in_array($tipe, PV::PRIV[2], true) || $tipe === 0;
   }

   function index()
   {
      $this->view("Layouts/layout_main", [
         "content" => $this->v_content,
         "title" => "Return Barang"
      ]);
      $this->viewer();
   }

   function viewer($parse = "")
   {
      $this->view($this->v_viewer, ["controller" => __CLASS__, "parse" => $parse]);
   }

   function content($parse = "")
   {
      $status = trim((string) $parse);
      $where = "id_toko = " . (int) $this->userData['id_toko'];
      if ($status !== "" && ctype_digit($status)) {
         $where .= " AND status = " . (int) $status;
      }

      $data['return'] = $this->db(0)->get_where('order_return', $where . " ORDER BY id_return DESC LIMIT 200");
      $data['order'] = [];
      $data['pelanggan'] = [];

      $ids = [];
      $clients = [];
      foreach ($data['return'] as $r) {
         $ids[] = (int) $r['id_order_data'];
         $clients[] = (int) $r['id_pelanggan'];
      }
      if (count($ids) > 0) {
         $data['order'] = $this->db(0)->get_where('order_data', 'id_order_data IN (' . implode(',', array_unique($ids)) . ')', 'id_order_data');
      }
      if (count($clients) > 0) {
         $data['pelanggan'] = $this->db(0)->get_where('pelanggan', 'id_pelanggan IN (' . implode(',', array_unique($clients)) . ')', 'id_pelanggan');
      }

      $data['status'] = $status;
      $this->view($this->v_content, $data);
   }

   /** Sisa qty yang masih bisa diretur (dipakai modal Return). */
   function sisa($id)
   {
      $order = $this->db(0)->get_where_row('order_data', 'id_order_data = ' . (int) $id);
      if (!$order) {
         echo 'Transaksi tidak ditemukan';
         return;
      }
      $model = $this->data('ReturnBarang');
      echo (int) $model->remaining_qty($order);
   }

   /** Ajukan return (dipanggil dari modal Data Operasi). */
   function submit()
   {
      if (!$this->isKasir()) {
         echo "Anda tidak memiliki akses untuk mengajukan return";
         exit();
      }

      $id_order_data = (int) ($_POST['id_order_data'] ?? 0);
      $qty = (int) ($_POST['qty'] ?? 0);
      $metode = (int) ($_POST['metode'] ?? 1);
      $note = trim((string) ($_POST['note'] ?? ''));

      if (!in_array($metode, [1, 2], true)) {
         echo "Metode return tidak valid";
         exit();
      }

      $order = $this->db(0)->get_where_row('order_data', 'id_order_data = ' . $id_order_data);
      if (!$order) {
         echo "Data transaksi tidak ditemukan";
         exit();
      }
      if ((int) $order['id_toko'] !== (int) $this->userData['id_toko']) {
         echo "Transaksi bukan milik toko ini";
         exit();
      }
      if ((int) $order['tuntas'] !== 1 || (int) $order['cancel'] === 1) {
         echo "Return hanya untuk transaksi yang sudah dibayar dan tidak dibatalkan";
         exit();
      }

      $model = $this->data('ReturnBarang');
      $sisa = $model->remaining_qty($order);
      if ($qty < 1) {
         echo "Qty return wajib diisi minimal 1";
         exit();
      }
      if ($qty > $sisa) {
         echo "Qty return melebihi sisa qty yang belum diretur (" . $sisa . ")";
         exit();
      }

      $qty_before = $model->qty_returned($id_order_data);
      $amount = $model->amount_for_qty($order, $qty, $qty_before);

      $cols = "id_order_data, ref, id_toko, id_pelanggan, qty, jumlah, metode, status, stock_released, note, id_user, insertTime";
      $vals = $id_order_data . ",'" . addslashes((string) $order['ref']) . "',"
         . (int) $order['id_toko'] . "," . (int) $order['id_pelanggan'] . ","
         . $qty . "," . (float) $amount . "," . $metode . ",0,0,"
         . "'" . addslashes($note) . "'," . (int) $this->userData['id_user'] . ",'" . date('Y-m-d H:i:s') . "'";

      $do = $this->db(0)->insertCols('order_return', $cols, $vals);
      if ($do['errno'] != 0) {
         echo $do['error'];
         exit();
      }

      $id_return = (int) $this->db(0)->scalar("SELECT MAX(id_return) FROM order_return WHERE id_order_data = " . $id_order_data);
      $row = $this->db(0)->get_where_row('order_return', 'id_return = ' . $id_return);

      // Tunai: stok dan kas langsung diproses di toko. Non tunai: menunggu approval finance.
      if ($metode === 1) {
         $rel = $model->release_stock($row, $order);
         if ($rel['errno'] != 0) {
            $this->db(0)->delete_where('order_return', 'id_return = ' . $id_return);
            echo $rel['error'];
            exit();
         }
         $this->db(0)->update('order_return', 'stock_released = 1', 'id_return = ' . $id_return);
         $model->apply_to_order($order, $amount, $metode, $note);
      }

      $this->back('Data_Operasi');
   }

   /** Checking barang oleh tax/gudang atau finance. */
   function check()
   {
      if (!$this->isApprover()) {
         echo "Anda tidak memiliki akses checking return";
         exit();
      }

      $id = (int) ($_POST['id'] ?? 0);
      $row = $this->db(0)->get_where_row('order_return', 'id_return = ' . $id);
      if (!$row || (int) $row['id_toko'] !== (int) $this->userData['id_toko']) {
         echo "Data return tidak ditemukan";
         exit();
      }
      if ((int) $row['status'] !== ReturnBarang::STATUS_PENDING) {
         echo "Return ini sudah diproses";
         exit();
      }

      $set = "status = " . ReturnBarang::STATUS_CHECKED . ", id_check = " . (int) $this->userData['id_user']
         . ", check_at = '" . date('Y-m-d H:i:s') . "'";
      $update = $this->db(0)->update('order_return', $set, 'id_return = ' . $id);
      if ($update['errno'] != 0) {
         echo $update['error'];
         exit();
      }
      $this->back('Return_Barang');
   }

   /** Approval finance: stok (non tunai) dan nilai return diproses di sini. */
   function approve()
   {
      if (!$this->isApprover()) {
         echo "Anda tidak memiliki akses approval return";
         exit();
      }

      $id = (int) ($_POST['id'] ?? 0);
      $row = $this->db(0)->get_where_row('order_return', 'id_return = ' . $id);
      if (!$row || (int) $row['id_toko'] !== (int) $this->userData['id_toko']) {
         echo "Data return tidak ditemukan";
         exit();
      }
      if ((int) $row['status'] !== ReturnBarang::STATUS_CHECKED) {
         echo "Return harus lolos checking sebelum di-approve";
         exit();
      }

      $order = $this->db(0)->get_where_row('order_data', 'id_order_data = ' . (int) $row['id_order_data']);
      if (!$order) {
         echo "Transaksi asal tidak ditemukan";
         exit();
      }

      $model = $this->data('ReturnBarang');

      if ((int) $row['stock_released'] === 0) {
         $rel = $model->release_stock($row, $order);
         if ($rel['errno'] != 0) {
            echo $rel['error'];
            exit();
         }
      }

      // Refund non tunai dicatat sebagai kas keluar yang sudah diverifikasi finance.
      if ((int) $row['metode'] === 2) {
         $cols = "id_toko, jenis_transaksi, jenis_mutasi, ref_transaksi, metode_mutasi, status_mutasi, jumlah, id_user, id_client, note, ref_bayar, sds";
         $vals = (int) $order['id_toko'] . ",4,2,'" . addslashes((string) $order['ref']) . "',2,1,"
            . (float) $row['jumlah'] . "," . (int) $this->userData['id_user'] . ","
            . (int) $order['id_pelanggan'] . ",'" . addslashes((string) $row['note']) . "'"
            . ",'RTN" . $id . "',0";
         $kas = $this->db(0)->insertCols('kas', $cols, $vals);
         if ($kas['errno'] != 0) {
            echo $kas['error'];
            exit();
         }
      }

      $model->apply_to_order($order, (float) $row['jumlah'], (int) $row['metode'], (string) $row['note']);

      $set = "status = " . ReturnBarang::STATUS_DONE . ", stock_released = 1"
         . ", id_approve = " . (int) $this->userData['id_user']
         . ", approve_at = '" . date('Y-m-d H:i:s') . "'";
      $update = $this->db(0)->update('order_return', $set, 'id_return = ' . $id);
      if ($update['errno'] != 0) {
         echo $update['error'];
         exit();
      }
      $this->back('Return_Barang');
   }

   /** Tolak return; stok yang sudah keluar ditarik kembali. */
   function reject()
   {
      if (!$this->isApprover()) {
         echo "Anda tidak memiliki akses menolak return";
         exit();
      }

      $id = (int) ($_POST['id'] ?? 0);
      $note = trim((string) ($_POST['note'] ?? ''));
      $row = $this->db(0)->get_where_row('order_return', 'id_return = ' . $id);
      if (!$row || (int) $row['id_toko'] !== (int) $this->userData['id_toko']) {
         echo "Data return tidak ditemukan";
         exit();
      }
      if (in_array((int) $row['status'], [ReturnBarang::STATUS_REJECTED, ReturnBarang::STATUS_DONE], true)) {
         echo "Return ini sudah final";
         exit();
      }

      $model = $this->data('ReturnBarang');
      if ((int) $row['stock_released'] === 1) {
         $model->revert_stock($id);
      }

      $set = "status = " . ReturnBarang::STATUS_REJECTED . ", stock_released = 0"
         . ", reject_note = '" . addslashes($note) . "'"
         . ", id_approve = " . (int) $this->userData['id_user']
         . ", approve_at = '" . date('Y-m-d H:i:s') . "'";
      $update = $this->db(0)->update('order_return', $set, 'id_return = ' . $id);
      if ($update['errno'] != 0) {
         echo $update['error'];
         exit();
      }
      $this->back('Return_Barang');
   }
}
