<?php

class Notifikasi extends Controller
{
   public function __construct()
   {
      $this->session_cek();
      $this->dataBootstrap();
   }

   /**
    * Payload Pusat Notifikasi (HTML).
    * - data-notif-count: jumlah notifikasi saja (prioritas TIDAK dihitung)
    * - #menuPrioritasItems: ikut terload untuk sync menu sidebar Prioritas
    * - Section: Cashier + Customer Service + Driver (semua user bisa lihat)
    */
   public function poll()
   {
      $title = isset($_GET['t']) ? $_GET['t'] : '';
      $data = [
         'title' => $title,
         'notifs_cashier' => [],
         'notifs_cs' => [],
         'notifs_driver' => [],
         'notifs_cloud' => [],
         'notif_cashier_c' => 0,
         'notif_cs_c' => 0,
         'notif_driver_c' => 0,
         'notif_cloud_c' => 0,
         'notif_c' => 0,
         'can_cloud' => false,
         'can_prioritas' => in_array($this->userData['user_tipe'], PV::PRIV[4]),
         'can_open_cashier' => in_array($this->userData['user_tipe'], PV::PRIV[2]),
         'show_spk' => false,
         'list_l' => [],
         'lanjut_c' => 0,
      ];

      // Cashier: Barang Masuk status Checking → 1 notifikasi (klik ke Barang_Masuk)
      // Tampil untuk semua; buka hanya jika minimal privilege kasir (PRIV[2])
      $whereBm = "(tipe = 1 OR tipe = 2) AND id_target = '" . $this->userData['id_toko'] . "' AND cek = 0";
      $bmChecking = (int) $this->db(0)->count_where('master_input', $whereBm);
      if ($bmChecking > 0) {
         $data['notifs_cashier'][] = [
            'title' => 'Barang Masuk perlu dicek',
            'body' => $bmChecking . ' dokumen menunggu konfirmasi',
            'link' => PV::BASE_URL . 'Barang_Masuk',
            'can_open' => $data['can_open_cashier'],
         ];
      }

      $data['notif_cashier_c'] = count($data['notifs_cashier']);
      $data['notif_cs_c'] = count($data['notifs_cs']);
      $data['notif_driver_c'] = count($data['notifs_driver']);

      // Cloud Hosting: hanya master & finance, tampil sejak invoice terbit sampai lunas.
      $cloudModel = $this->model('CloudHosting');
      $data['can_cloud'] = $cloudModel->canView($this->userData['user_tipe'] ?? null);
      if ($data['can_cloud']) {
         $cloudNotif = $cloudModel->notification();
         if (is_array($cloudNotif) && !empty($cloudNotif)) {
            $data['notifs_cloud'][] = $cloudNotif;
         }
      }
      $data['notif_cloud_c'] = count($data['notifs_cloud']);
      $data['notif_c'] = $data['notif_cashier_c'] + $data['notif_cs_c'] + $data['notif_driver_c'] + $data['notif_cloud_c'];

      if ($data['can_prioritas']) {
         $prio = $this->data('Prioritas')->menuData($this, $title);
         $data = array_merge($data, $prio);
         $data['can_prioritas'] = true;
      }

      $this->view('Menu/pusat_notifikasi', $data);
   }
}
