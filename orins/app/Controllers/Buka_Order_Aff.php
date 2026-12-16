<?php

class Buka_Order_Aff extends Controller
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

   /**
    * Data blokir order jika Cloud Hosting overdue.
    * Hanya membaca tabel lokal md_cloud_hosting (tanpa call endpoint invoice).
    */
   private function cloudBlockData()
   {
      $model = $this->model('CloudHosting');
      $row = $model->overdueSnapshot();
      if (!$row) {
         return null;
      }

      return [
         'cloud' => $row,
         'can_view_cloud' => $model->canView($this->userData['user_tipe']),
      ];
   }

   public function index($ref)
   {
      $cloudBlock = $this->cloudBlockData();
      if ($cloudBlock) {
         $this->view("Layouts/layout_main", [
            "content" => "Cloud_Hosting/blocked",
            "title" => "Order Diblokir"
         ]);
         $this->view("Cloud_Hosting/blocked", $cloudBlock);
         return;
      }

      $this->view("Layouts/layout_main", [
         "content" => $this->v_content,
         "title" => "Afiliasi Order - " . $ref
      ]);

      $this->viewer($ref);
   }

   public function viewer($parse = "")
   {
      $this->view($this->v_viewer, ["controller" => __CLASS__, "parse" => $parse]);
   }

   public function content($parse = "")
   {
      $cloudBlock = $this->cloudBlockData();
      if ($cloudBlock) {
         $this->view("Cloud_Hosting/blocked", $cloudBlock);
         return;
      }

      $data['spk_pending'] = $this->db(0)->get('spk_pending', 'id');

      $where = "ref = '" . $parse . "' AND cancel = 0 AND id_penerima <> 0 AND (id_user_afiliasi = 0 OR status_order = 1) AND id_afiliasi = " . $this->userData['id_toko'];
      $data['order'] = $this->db(0)->get_where('order_data', $where);
      // Harga yang ditampilkan mengikuti toko pemilik order (dengan fallback
      // global dari resolver). Harga Rekanan untuk tagihan: harga toko tujuan
      // afiliasi dulu, baru global sebagai fallback.
      $globalPrices = $this->data('Harga')->resolved(0);
      $storePrices = $this->db(0)->get_where('produk_harga_toko', 'id_toko = ' . (int)$this->userData['id_toko']);
      $displayPricesByStore = [];
      $tagihanStores = $this->db(0)->get_where('toko', 'tagihan_afiliasi = 1', 'id_toko');
      $data['count'] = count($data['order']);

      $getHarga = [];
      $hargaRekanan = [];
      $hargaRekananMissing = [];
      $hargaRekananApplicable = [];

      if ($data['count'] == 0) {
         echo "<div class='container'><a href='" . PV::BASE_URL . "Data_Operasi/index/" . $parse . "'>Data Submitted - " . $parse . "</a></div>";
         exit();
      }

      foreach ($data['order'] as $key => $do) {
         $hargaRekananApplicable[$key] = isset($tagihanStores[(int)$do['id_toko']]);
         $ownerStoreId = (int)$do['id_toko'];
         if (!isset($displayPricesByStore[$ownerStoreId])) {
            $displayPricesByStore[$ownerStoreId] = $this->data('Harga')->resolved($ownerStoreId);
         }
         $displayPrices = $displayPricesByStore[$ownerStoreId];
         $detail_harga = unserialize($do['detail_harga']);
         $countDH[$key] = count($detail_harga);
         foreach ($detail_harga as $dh_o) {
            $getHarga[$key][$dh_o['c_h']] = 0;
            $hargaRekanan[$key][$dh_o['c_h']] = 0;

            // Harga pelanggan: Harga::lookup (exact id_produk menang,
            // generik fallback) atas resolved toko pemilik order.
            $customerPrice = $this->data('Harga')->lookup($displayPrices, $dh_o['c_h'], $do['id_produk'], $do['id_pelanggan_jenis']);
            if ($customerPrice === null) {
               $customerPrice = 0;
            }

            // Harga Rekanan: harga toko tujuan afiliasi dulu, baru global
            // sebagai fallback (di dalam tiap sumber tetap exact -> generik).
            $rekananPrice = $this->data('Harga')->lookup($storePrices, $dh_o['c_h'], $do['id_produk'], 2);
            if ($rekananPrice === null) {
               $rekananPrice = $this->data('Harga')->lookup($globalPrices, $dh_o['c_h'], $do['id_produk'], 2);
            }
            $hargaRekanan[$key][$dh_o['c_h']] = $rekananPrice ?? 0;

            $getHarga[$key][$dh_o['c_h']] = $customerPrice;
            if ($getHarga[$key][$dh_o['c_h']] > 0) {
               $countDH[$key] -= 1;
            }
            if ($hargaRekananApplicable[$key] && $hargaRekanan[$key][$dh_o['c_h']] === 0) {
               $hargaRekananMissing[] = [
                  'id_produk' => (int)$do['id_produk'],
                  'code' => $dh_o['c_h'],
                  'label' => $dh_o['n_b'] ?? $dh_o['n_v'] ?? $dh_o['c_h'],
               ];
            }
         }

         if ($countDH[$key] == 0) {
            $data['order'][$key]['harga'] = array_sum($getHarga[$key]);
         }

         $data['pelanggan'] = $do['id_pelanggan'];
         $data['pelanggan_'] = $this->db(0)->get('pelanggan', 'id_pelanggan');
         $data['pelanggan_nama'] = "";
         $data['pelanggan_nama'] = $data['pelanggan_'][$do['id_pelanggan']]['nama'];

         $data['pelanggan_jenis'] = $do['id_pelanggan_jenis'];
         $data['pengirim'] = $do['id_penerima'];
      }

      $data['harga'] = $getHarga;
      $data['harga_rekanan'] = $hargaRekanan;
      $data['harga_rekanan_applicable'] = $hargaRekananApplicable;
      $data['harga_rekanan_missing'] = $hargaRekananMissing;
      $data['harga_rekanan_ready'] = count($hargaRekananMissing) === 0;
      $data['parse'] = $parse;
      $data['karyawan'] = $this->db(0)->get('karyawan');
      foreach ($data['karyawan'] as $dk) {
         if ($dk['id_karyawan'] == $data['pengirim']) {
            $data['pengirim'] = $dk['nama'];
         }
      }

      $this->view($this->v_content, $data);
   }
}
