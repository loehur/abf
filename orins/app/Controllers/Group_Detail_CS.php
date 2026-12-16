<?php

class Group_Detail_CS extends Controller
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

   public function index()
   {
      $this->view("Layouts/layout_main", [
         "content" => $this->v_content,
         "title" => "Fitur CS - Item Detail"
      ]);

      $this->viewer();
   }

   public function viewer()
   {
      $this->view($this->v_viewer, ["controller" => __CLASS__, "parse" => ""]);
   }

   public function content()
   {
      $where = "cs = 1 ORDER BY detail_group ASC";
      $data = $this->db(0)->get_where('detail_group', $where);

      foreach ($data as $key => $d) {
         $where = "id_detail_group = " . $d['id_detail_group'] . " ORDER BY id_detail_item DESC";
         $data_item = $this->db(0)->get_where('detail_item', $where);
         $data[$key]['item'] = $data_item;
      }

      $this->view($this->v_content, $data);
   }

   function add_item_multi($id_detail_group)
   {
      header('Content-Type: application/json');

      $id_detail_group = (int) $id_detail_group;
      $item_post = trim((string) ($_POST['item'] ?? ''));
      $cols = 'id_detail_group, detail_item';

      $added = [];
      $duplicated = [];

      if ($item_post !== '') {
         foreach (explode(",", $item_post) as $i) {
            $i = trim($i);
            if ($i === '') {
               continue;
            }
            $iEsc = addslashes($i);
            $whereCount = "id_detail_group = '" . $id_detail_group . "' AND detail_item = '" . $iEsc . "'";
            $dataCount = $this->db(0)->count_where('detail_item', $whereCount);
            if ($dataCount == 0) {
               $vals = $id_detail_group . ",'" . $iEsc . "'";
               $do = $this->db(0)->insertCols('detail_item', $cols, $vals);
               if ($do['errno'] == 0) {
                  $added[] = $i;
                  $this->model('Log')->write($this->userData['user'] . " Add Detail Item Success!");
               }
            } else {
               $duplicated[] = $i;
               $this->model('Log')->write($this->userData['user'] . " Add Detail Item Failed, Double Forbidden!");
            }
         }
      }

      $rows = $this->db(0)->get_where('detail_item', "id_detail_group = " . $id_detail_group . " ORDER BY id_detail_item DESC");
      $out = [];
      foreach ($rows as $r) {
         $out[] = ['id' => (int) $r['id_detail_item'], 'name' => strtoupper($r['detail_item'])];
      }

      echo json_encode([
         'status' => true,
         'added' => $added,
         'duplicated' => $duplicated,
         'items' => $out,
      ]);
      exit();
   }
}