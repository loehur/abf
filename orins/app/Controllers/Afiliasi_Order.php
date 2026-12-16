<?php

class Afiliasi_Order extends Controller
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

   public function index($id_toko = 0)
   {
      $id_toko = (int) $id_toko;
      $title = "Afiliasi Order";
      if ($id_toko > 0) {
         $inisial = $this->dToko[$id_toko]['inisial'] ?? $id_toko;
         $title .= " - " . strtoupper($inisial);
      }

      $this->view("Layouts/layout_main", [
         "content" => $this->v_content,
         "title" => $title
      ]);

      $this->viewer($id_toko);
   }

   public function viewer($parse = "")
   {
      $this->view($this->v_viewer, ["controller" => __CLASS__, "parse" => $parse]);
   }

   public function content($id_toko = 0)
   {
      $id_toko = (int) $id_toko;

      $where = "id_afiliasi = " . $this->userData['id_toko'] . " AND id_penerima <> 0 AND (id_user_afiliasi = 0 OR status_order = 1) AND cancel = 0";
      if ($id_toko > 0) {
         $where .= " AND id_toko = " . $id_toko;
      }
      $where .= " GROUP BY id_toko, id_pelanggan, ref";

      $aff = $this->db(0)->get_cols_where('order_data', "id_toko, id_pelanggan, ref", $where, 1);

      $data['aff'] = (is_array($aff) && !isset($aff['errno'])) ? $aff : [];
      $data['id_toko'] = $id_toko;

      $this->view($this->v_content, $data);
   }
}
