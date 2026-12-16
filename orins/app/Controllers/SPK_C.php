<?php

class SPK_C extends Controller
{
   public function __construct()
   {
      $this->session_cek();
      $this->dataBootstrap();
      if (!in_array($this->userData['user_tipe'], PV::PRIV[4])) {
         $this->model('Log')->write($this->userData['user'] . " Force Logout. Hacker!");
         $this->logout();
      }

      $this->v_content = __CLASS__ . "/content";
      $this->v_viewer = "Layouts/viewer";
   }

   public function index($dvs)
   {
      foreach ($this->dDvs as $dv) {
         if ($dv['id_divisi'] == $dvs) {
            $t = $dv['divisi'];
         }
      }

      $this->view("Layouts/layout_main", [
         "content" => $this->v_content,
         "title" => "SPK_C - " . $t
      ]);

      $this->viewer($dvs);
   }

   public function viewer($parse = "")
   {
      $this->view($this->v_viewer, ["controller" => __CLASS__, "parse" => $parse]);
   }

   public function content($parse = "", $date = "")
   {
      $data['parse'] = $parse;
      $data['spk_pending'] = $this->db(0)->get('spk_pending', 'id');
      $data['pelanggan'] = $this->db(0)->get('pelanggan', 'id_pelanggan');

      $whereKaryawan =  "id_toko = " . $this->userData['id_toko'] . " AND en = 1 ORDER BY freq_pro DESC";
      $data['karyawan'] = $this->db(0)->get_where('karyawan', $whereKaryawan);
      $data['karyawan_all'] = $this->db(0)->get_where('karyawan', 'en = 1', 'id_karyawan');

      $dvs = '"D-' . $parse . '"';

      $TD = date("Y-m-d");
      if ($date <> "") {
         $TD = $date;
      }

      $data['date'] = $TD;

      $where = "(id_toko = " . $this->userData['id_toko'] . " OR id_afiliasi = " . $this->userData['id_toko'] . ") AND id_pelanggan <> 0 AND cancel = 0 AND insertTime LIKE '%" . $TD . "%' AND spk_dvs LIKE '%" . $dvs . "%' AND NOT (COALESCE(id_afiliasi,0) <> 0 AND (COALESCE(id_user_afiliasi,0) = 0 OR COALESCE(status_order,0) = 1)) ORDER BY id_order_data DESC";
      $orders = $this->db(0)->get_where('order_data', $where);
      if (!is_array($orders) || isset($orders['errno'])) {
         $orders = [];
      }
      $ids = [];
      foreach ($orders as $do) {
         if (isset($do['id_order_data'])) {
            $ids[] = (int) $do['id_order_data'];
         }
      }
      $ids = array_values(array_unique(array_filter($ids)));
      $stagesByOrder = [];
      if (count($ids) > 0) {
         $rows = $this->db(0)->get_where('spk_bertahap', 'id_order_data IN (' . implode(',', $ids) . ') ORDER BY tahap ASC');
         $stagesByOrder = $this->model('SpkBertahap')->groupByOrderId($rows);
      }
      $data['order'] = $this->model('SpkBertahap')->expandOrdersForSpk($orders, $stagesByOrder);

      $data_ = [];
      foreach ($data['order'] as $key => $do) {
         $data_[$do['ref']][$key] = $do;
      }
      $col = [];
      $actif_col = 1;
      $col[1] = 0;
      $col[2] = 0;

      $data_fix[1] = [];
      $data_fix[2] = [];

      foreach ($data_ as $key => $d) {
         if ($col[1] <= $col[2] + 1) {
            $actif_col = 1;
         } else {
            $actif_col = 2;
         }
         $col[$actif_col] += count($data_[$key]);

         $data_fix[$actif_col][$key] = $d;
      }
      $data['order'] = $data_fix;
      $this->view($this->v_content, $data);
   }

   function done($id_divisi)
   {
      $karyawan = $_POST['id_karyawan'];
      //updateFreqPro
      $this->db(0)->update("karyawan", "freq_pro = freq_pro+1", "id_karyawan = " . $karyawan);

      $id = $_POST['id'];
      $tahap = $_POST['mode'];
      $date = date("Y-m-d h:i:s");

      $parsed = $this->model('SpkBertahap')->parseCekId($id);
      if ($parsed['type'] === 'bertahap') {
         $where = "id = " . $parsed['id'];
         $row = $this->db(0)->get_where_row('spk_bertahap', $where);
         $table = 'spk_bertahap';
      } else {
         $where = "id_order_data = " . $parsed['id'];
         $row = $this->db(0)->get_where_row('order_data', $where);
         $table = 'order_data';
      }
      if (!isset($row['spk_dvs'])) {
         echo "Item tidak ditemukan";
         exit();
      }

      $data = unserialize($row['spk_dvs']);

      if ($tahap == 1) {
         $data[$id_divisi]["status"] = 1;
         $data[$id_divisi]["user_produksi"] = $karyawan;
         $data[$id_divisi]["update"] = $date;
      } else {
         $data[$id_divisi]["cm_status"] = 1;
         $data[$id_divisi]["user_cm"] = $karyawan;
         $data[$id_divisi]["update_cm"] = $date;
      }

      $set = "spk_dvs = '" . serialize($data) . "', spk_lanjutan = REPLACE(spk_lanjutan, 'D-" . $id_divisi . "#', '')";
      $do = $this->db(0)->update($table, $set, $where);
      if ($do['errno'] == 0) {
         echo 0;
      } else {
         $this->model('Log')->write($this->userData['user'] . " updateSPK" . $do['error']);
         print_r($do['error']);
         exit();
      }
   }

   function push()
   {
      $id = $_POST['id'];
      $push = $_POST['push'];
      $set =  "spk_lanjutan = CONCAT(spk_lanjutan, 'D-" . $push . "#')";

      $parsed = $this->model('SpkBertahap')->parseCekId($id);
      if ($parsed['type'] === 'bertahap') {
         $where = "id = " . $parsed['id'];
         $table = 'spk_bertahap';
      } else {
         $where = "id_order_data = " . $parsed['id'];
         $table = 'order_data';
      }
      $do = $this->db(0)->update($table, $set, $where);
      if ($do['errno'] == 0) {
         echo 0;
      } else {
         print_r($do['error']);
         exit();
      }
   }
}
