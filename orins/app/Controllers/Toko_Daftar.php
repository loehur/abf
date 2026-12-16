<?php

class Toko_Daftar extends Controller
{
   public function __construct()
   {
      $this->session_cek();
      $this->dataBootstrap();
      if (!in_array($this->userData['user_tipe'], PV::PRIV[0])) {
         $this->model('Log')->write($this->userData['user'] . " Force Logout. Hacker!");
         $this->logout();
      }

      $this->v_load = __CLASS__ . "/load";
      $this->v_content = __CLASS__ . "/content";
      $this->v_viewer = "Layouts/viewer";
   }

   public function index()
   {
      $this->view("Layouts/layout_main", [
         "content" => $this->v_content,
         "title" => "Managment - Data Toko"
      ]);

      $this->viewer();
   }

   public function viewer()
   {
      $this->view($this->v_viewer, ["controller" => __CLASS__, "parse" => ""]);
   }

   public function content()
   {
      $toko = $this->db(0)->get('toko', 'id_toko');

      // Toko nonaktif (en = 0) diletakkan paling bawah.
      $isInactive = fn($r) => (isset($r['en']) && (int) $r['en'] === 0) ? 1 : 0;
      uasort($toko, function ($a, $b) use ($isInactive) {
         $ai = $isInactive($a);
         $bi = $isInactive($b);
         if ($ai !== $bi) {
            return $ai <=> $bi;
         }
         return ((int) $a['id_toko']) <=> ((int) $b['id_toko']);
      });

      $data['toko'] = $toko;
      $data['drive'] = $this->model('Drive')->getSettings(0);
      $this->view($this->v_content, $data);
   }

   public function toggle_en()
   {
      $id_toko = (int) ($_POST['id_toko'] ?? 0);
      $en = ((int) ($_POST['en'] ?? 0)) === 1 ? 1 : 0;

      if ($id_toko <= 0) {
         echo "Data toko tidak valid";
         exit();
      }

      $up = $this->db(0)->update("toko", "en = " . $en, "id_toko = " . $id_toko);
      echo (isset($up['errno']) && $up['errno'] != 0) ? $up['error'] : 0;
   }

   public function toggle_tagihan_afiliasi()
   {
      $id_toko = (int) ($_POST['id_toko'] ?? 0);
      $val = ((int) ($_POST['tagihan_afiliasi'] ?? 0)) === 1 ? 1 : 0;

      if ($id_toko <= 0) {
         echo "Data toko tidak valid";
         exit();
      }

      $up = $this->db(0)->update("toko", "tagihan_afiliasi = " . $val, "id_toko = " . $id_toko);
      echo (isset($up['errno']) && $up['errno'] != 0) ? $up['error'] : 0;
   }

   public function toggle_produksi()
   {
      $id_toko = (int) ($_POST['id_toko'] ?? 0);
      $val = ((int) ($_POST['produksi'] ?? 0)) === 1 ? 1 : 0;

      if ($id_toko <= 0) {
         echo "Data toko tidak valid";
         exit();
      }

      $up = $this->db(0)->update("toko", "produksi = " . $val, "id_toko = " . $id_toko);
      echo (isset($up['errno']) && $up['errno'] != 0) ? $up['error'] : 0;
   }

   public function save_drive()
   {
      $id_toko = (int)($_POST['id_toko'] ?? 0);
      $url = $_POST['syncthing_url'] ?? '';
      $key = $_POST['syncthing_api_key'] ?? '';

      if ($id_toko <= 0) {
         echo "Data toko tidak valid";
         exit();
      }

      $up = $this->model('Drive')->save($id_toko, $url, $key);
      echo (isset($up['errno']) && $up['errno'] != 0) ? $up['error'] : 0;
   }

   public function test_drive()
   {
      header('Content-Type: application/json');
      $url = $_POST['syncthing_url'] ?? '';
      $key = $_POST['syncthing_api_key'] ?? '';
      echo json_encode($this->model('Drive')->test($url, $key));
      exit();
   }
}
