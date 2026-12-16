<?php

/**
 * Kasir - Whatsapp
 * Koneksi WhatsApp khusus toko, per jenis pelanggan:
 *   1 = Umum, 2 = Rekanan, 3 = Online.
 * Tiap toko punya maksimal 1 nomor untuk tiap jenis. Sesi ini dipakai untuk
 * pengiriman WA sesuai jenis pelanggan.
 */
class Kasir_Wa extends Controller
{
   private const JENIS = [1 => 'Umum', 2 => 'Rekanan', 3 => 'Online'];

   public function __construct()
   {
      $this->session_cek();
      $this->dataBootstrap();

      if (!in_array($this->userData['user_tipe'], PV::PRIV[2])) {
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
         "title" => "Kasir - Whatsapp"
      ]);

      $this->viewer();
   }

   public function viewer($parse = "")
   {
      $this->view($this->v_viewer, ["controller" => __CLASS__, "parse" => $parse]);
   }

   private function idToko()
   {
      return (int) ($this->userData['id_toko'] ?? 0);
   }

   private function rowsByJenis()
   {
      $waserv = $this->model('Waserv');
      $byJenis = [1 => null, 2 => null, 3 => null];
      foreach ($waserv->listByToko($this->idToko()) as $r) {
         $j = (int) ($r['jenis'] ?? 0);
         if (array_key_exists($j, $byJenis)) {
            $byJenis[$j] = $r;
         }
      }
      return $byJenis;
   }

   public function content()
   {
      $waserv = $this->model('Waserv');
      $data['by_jenis'] = $this->rowsByJenis();
      $data['jenis_list'] = self::JENIS;
      $data['toko_nama'] = $this->dToko[$this->idToko()]['nama_toko'] ?? '';
      $data['base'] = $waserv->baseUrl();
      $data['has_token'] = $waserv->token() !== '';
      $this->view($this->v_content, $data);
   }

   private function json($arr)
   {
      header('Content-Type: application/json');
      echo json_encode($arr);
      exit();
   }

   private function isPost()
   {
      return isset($_SERVER['REQUEST_METHOD']) && strtoupper($_SERVER['REQUEST_METHOD']) === 'POST';
   }

   private function proxy($res)
   {
      $data = (is_array($res) && isset($res['data']) && is_array($res['data'])) ? $res['data'] : [];

      if (empty($data)) {
         $data = [
            'ok' => !empty($res['ok']),
            'reason' => isset($res['error']) ? $res['error'] : 'Gagal menghubungi server WhatsApp',
         ];
      } else {
         $data['ok'] = !empty($res['ok']) && (!array_key_exists('ok', $data) || $data['ok'] !== false);
         if (empty($res['ok']) && empty($data['reason']) && empty($data['message'])) {
            $data['reason'] = isset($res['error']) ? $res['error'] : 'Permintaan gagal';
         }
      }

      $data['http_code'] = isset($res['code']) ? $res['code'] : 0;
      $this->json($data);
   }

   private function validJenis($jenis)
   {
      return in_array((int) $jenis, [1, 2, 3], true);
   }

   /** Simpan/hubungkan sesi WhatsApp (toko ini + jenis) — buat atau perbarui. */
   public function save()
   {
      if (!$this->isPost()) {
         $this->json(['ok' => false, 'reason' => 'Method not allowed']);
      }

      $idToko = $this->idToko();
      if ($idToko <= 0) {
         $this->json(['ok' => false, 'reason' => 'Toko tidak valid']);
      }

      $nama = trim((string) ($_POST['nama'] ?? ''));
      $session = strtolower(trim((string) ($_POST['session'] ?? '')));
      $jenis = (int) ($_POST['jenis'] ?? 0);

      if (!$this->validJenis($jenis)) {
         $this->json(['ok' => false, 'reason' => 'Jenis wajib dipilih (Umum/Rekanan/Online)']);
      }

      $waserv = $this->model('Waserv');
      $existing = $waserv->findByTokoJenis($idToko, $jenis);

      if ($existing) {
         // ID sesi tidak boleh diubah (kunci koneksi di server WhatsApp).
         $id = (int) $existing['id'];
         $waserv->updateRow($id, [
            'nama' => $nama !== '' ? $nama : $existing['nama'],
            'updated_at' => date('Y-m-d H:i:s'),
         ]);
         $session = (string) $existing['session'];
         $message = 'Sesi diperbarui';
      } else {
         if ($session === '' || !preg_match('/^[a-z0-9_-]{1,64}$/', $session)) {
            $this->json(['ok' => false, 'reason' => 'ID sesi tidak valid (huruf kecil, angka, _ atau -, maks 64)']);
         }
         if ((int) $waserv->countSession($session, 0) > 0) {
            $this->json(['ok' => false, 'reason' => 'ID sesi sudah dipakai']);
         }
         $ins = $waserv->addRow($session, $nama !== '' ? $nama : $session, $idToko, $jenis);
         if (isset($ins['errno']) && (int) $ins['errno'] !== 0) {
            $this->json(['ok' => false, 'reason' => 'Gagal menyimpan sesi']);
         }
         $id = (int) $this->db(0)->scalar("SELECT id FROM md_waserver WHERE session = '" . addslashes($session) . "' LIMIT 1");
         $message = 'Sesi dibuat';
      }

      $sync = $waserv->syncOne($id);
      $this->model('Log')->write($this->userData['user'] . " Kasir WA save ({$jenis}) session: " . $session . " (toko " . $idToko . ")");

      $this->json([
         'ok' => true,
         'reason' => '',
         'message' => $message,
         'sync' => ['ok' => !empty($sync['ok']), 'reason' => $sync['reason'] ?? ''],
         'row' => $waserv->findByTokoJenis($idToko, $jenis),
      ]);
   }

   /** Tarik status/device semua sesi toko ini dari server. */
   public function refresh()
   {
      $waserv = $this->model('Waserv');
      $waserv->syncStatuses();
      $this->json(['ok' => true, 'reason' => '', 'by_jenis' => $this->rowsByJenis()]);
   }

   /** POST /set_primary {jenis} — jadikan nomor jenis ini sebagai nomor utama toko. */
   public function set_primary()
   {
      if (!$this->isPost()) {
         $this->json(['ok' => false, 'reason' => 'Method not allowed']);
      }

      $jenis = (int) ($_POST['jenis'] ?? 0);
      if (!$this->validJenis($jenis)) {
         $this->json(['ok' => false, 'reason' => 'Jenis tidak valid']);
      }

      $waserv = $this->model('Waserv');
      $row = $waserv->findByTokoJenis($this->idToko(), $jenis);
      if (!$row) {
         $this->json(['ok' => false, 'reason' => 'Belum ada sesi untuk jenis ini']);
      }

      $waserv->setPrimary((int) $row['id']);
      $this->model('Log')->write($this->userData['user'] . " Kasir WA set primary ({$jenis}) session: " . $row['session']);

      $this->json(['ok' => true, 'reason' => '', 'message' => 'Nomor utama diset', 'row' => $waserv->findByTokoJenis($this->idToko(), $jenis)]);
   }

   /** Buat/aktifkan ulang sesi (toko + jenis). */
   public function sync($jenis = 0)
   {
      if (!$this->isPost()) {
         $this->json(['ok' => false, 'reason' => 'Method not allowed']);
      }

      $jenis = (int) ($_POST['jenis'] ?? $jenis);
      if (!$this->validJenis($jenis)) {
         $this->json(['ok' => false, 'reason' => 'Jenis tidak valid']);
      }

      $waserv = $this->model('Waserv');
      $row = $waserv->findByTokoJenis($this->idToko(), $jenis);
      if (!$row) {
         $this->json(['ok' => false, 'reason' => 'Belum ada sesi untuk jenis ini']);
      }

      $res = $waserv->syncOne((int) $row['id']);
      $this->json([
         'ok' => !empty($res['ok']),
         'reason' => $res['reason'] ?? '',
         'row' => $waserv->findByTokoJenis($this->idToko(), $jenis),
      ]);
   }

   /** Ambil QR sesi (toko + jenis). */
   public function qr($jenis = 0)
   {
      $waserv = $this->model('Waserv');
      $row = $waserv->findByTokoJenis($this->idToko(), (int) $jenis);
      if (!$row) {
         $this->json(['ok' => false, 'reason' => 'Belum ada sesi untuk jenis ini']);
      }
      $this->proxy($waserv->qr($row['session']));
   }

   /** Putuskan (logout) sesi (toko + jenis). */
   public function logout_session()
   {
      if (!$this->isPost()) {
         $this->json(['ok' => false, 'reason' => 'Method not allowed']);
      }

      $jenis = (int) ($_POST['jenis'] ?? 0);
      if (!$this->validJenis($jenis)) {
         $this->json(['ok' => false, 'reason' => 'Jenis tidak valid']);
      }

      $waserv = $this->model('Waserv');
      $row = $waserv->findByTokoJenis($this->idToko(), $jenis);
      if (!$row) {
         $this->json(['ok' => false, 'reason' => 'Belum ada sesi untuk jenis ini']);
      }

      $res = $waserv->logoutSession($row['session']);
      $waserv->updateRow((int) $row['id'], [
         'device' => '',
         'status' => 'LOGGED_OUT',
         'connected' => 0,
         'updated_at' => date('Y-m-d H:i:s'),
      ]);

      $this->model('Log')->write($this->userData['user'] . " Kasir WA logout ({$jenis}) session: " . $row['session']);
      $this->proxy($res);
   }
}
