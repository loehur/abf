<?php

class Pelanggan extends Controller
{
   public $main_table = "pelanggan";

   public function __construct()
   {
      $this->session_cek();
      $this->dataBootstrap();
      if (!in_array($this->userData['user_tipe'], PV::PRIV[3]) && !(in_array($this->userData['user_tipe'], PV::PRIV[7]) || in_array($this->userData['user_tipe'], PV::PRIV[8]))) {
         $this->model('Log')->write($this->userData['user'] . " Force Logout. Hacker!");
         $this->logout();
      }

      $this->v_content = __CLASS__ . "/content";
      $this->v_viewer = "Layouts/viewer";
   }

   public function index($jenis_pelanggan = 1)
   {
      if ($jenis_pelanggan == 1) {
         $this->view("Layouts/layout_main", [
            "content" => $this->v_content,
            "title" => "Pelanggan - Umum"
         ]);
      } elseif ($jenis_pelanggan == 2) {
         $this->view("Layouts/layout_main", [
            "content" => $this->v_content,
            "title" => "Pelanggan - Rekanan"
         ]);
      } elseif ($jenis_pelanggan == 3) {
         $this->view("Layouts/layout_main", [
            "content" => $this->v_content,
            "title" => "Pelanggan - Online"
         ]);
      } else {
         $this->view("Layouts/layout_main", [
            "content" => $this->v_content,
            "title" => "Pelanggan - Gudang"
         ]);
      }
      $this->viewer($jenis_pelanggan);
   }

   public function viewer($parse = "")
   {
      $this->view($this->v_viewer, ["controller" => __CLASS__, "parse" => $parse]);
   }

   public function content($parse = "1")
   {
      if ($parse <> 0) {
         $where = "id_toko = " . $this->userData['id_toko'] . " AND en = 1 AND id_pelanggan_jenis = " . $parse;
      } else {
         $where = "en = 1 AND id_pelanggan_jenis = " . $parse;
      }
      $data['pelanggan'] = $this->db(0)->get_where('pelanggan', $where);
      $data['id_jenis_pelanggan'] = $parse;
      $data["_c"] = __CLASS__;
      $this->view($this->v_content, $data);
   }

   function add($id_pelanggan_jenis)
   {
      $id_toko = (int)$this->userData['id_toko'];
      $id_pelanggan_jenis = (int)$id_pelanggan_jenis;
      $hp = addslashes(trim($_POST['hp'] ?? ''));
      $nama = strtoupper(addslashes(trim($_POST['nama'] ?? '')));

      if ($nama === '' || !in_array($id_pelanggan_jenis, [0, 1, 2, 3], true)) {
         echo "Data tidak valid";
         exit();
      }

      // Keamanan ekstra: kunci per (toko + nama + hp + jenis) supaya klik ganda /
      // request bersamaan tidak bisa menyisipkan pelanggan yang sama dua kali.
      $kunci = "pelanggan_add_" . $id_toko . "_" . md5($nama . "|" . $hp . "|" . $id_pelanggan_jenis);
      $lock = $this->db(0)->scalar("SELECT GET_LOCK('" . $kunci . "', 5)");

      try {
         $dup = $this->db(0)->get_where_row(
            'pelanggan',
            "id_toko = " . $id_toko . " AND UPPER(nama) = '" . $nama . "' AND no_hp = '" . $hp
               . "' AND id_pelanggan_jenis = " . $id_pelanggan_jenis . " AND en = 1"
         );
         if (isset($dup['id_pelanggan'])) {
            echo "Pelanggan sudah terdaftar";
            return;
         }

         if ($id_pelanggan_jenis == 2) {
            $usaha = addslashes(trim($_POST['usaha'] ?? ''));
            $alamat = addslashes(trim($_POST['alamat'] ?? ''));
            $cols = 'id_toko, nama, no_hp, usaha, alamat, id_pelanggan_jenis';
            $vals = "'" . $id_toko . "','" . $nama . "','" . $hp . "','" . $usaha . "','" . $alamat . "'," . $id_pelanggan_jenis;
         } else {
            $cols = 'id_toko, nama, no_hp, id_pelanggan_jenis';
            $vals = "'" . $id_toko . "','" . $nama . "','" . $hp . "'," . $id_pelanggan_jenis;
         }

         $do = $this->db(0)->insertCols('pelanggan', $cols, $vals);
         if ($do['errno'] == 0) {
            $this->model('Log')->write($this->userData['user'] . " Add Pelanggan Success!");
            echo 0;
         } else {
            echo $do['error'];
         }
      } finally {
         if ($lock == 1) {
            $this->db(0)->scalar("SELECT RELEASE_LOCK('" . $kunci . "')");
         }
      }
   }

   public function delete()
   {
      $id = $_POST['id'];
      $set = "en = 0";
      $where = "id_pelanggan = " . $id;
      $update = $this->db(0)->update("pelanggan", $set, $where);
      echo $update['errno'];
      $this->dataSynchrone();
   }

   public function updateCell()
   {
      $value = $_POST['value'];
      $id = $_POST['id'];
      $col = $_POST['col'];

      $set = $col . " = '" . $value . "'";
      $where = "id_pelanggan = " . $id;
      $update = $this->db(0)->update($this->main_table, $set, $where);
      $this->dataSynchrone();
      echo $update['errno'];
   }
}
