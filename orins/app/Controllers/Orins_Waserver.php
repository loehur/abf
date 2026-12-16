<?php

/**
 * Managment - Orins Whatsapp
 * Daftar sesi WhatsApp milik ORINS (tabel md_waserver) yang disinkronkan ke
 * service md_waserver (https://waserv.asiabarufoto.com). Hanya master admin.
 */
class Orins_Waserver extends Controller
{
   public function __construct()
   {
      $this->session_cek();
      $this->dataBootstrap();

      if (!in_array($this->userData['user_tipe'], PV::PRIV[0])) {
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
         "title" => "Managment - Orins Whatsapp"
      ]);

      $this->viewer();
   }

   public function viewer($parse = "")
   {
      $this->view($this->v_viewer, ["controller" => __CLASS__, "parse" => $parse]);
   }

   public function content()
   {
      $waserv = $this->model('Waserv');
      $waserv->maybeSyncStatuses();
      $data['base'] = $waserv->baseUrl();
      $data['has_token'] = $waserv->token() !== '';
      $data['rows'] = $waserv->listRows();
      $data['toko'] = $this->db(0)->get('toko', 'id_toko');
      $data['test_number'] = $this->testNumber();
      $this->view($this->v_content, $data);
   }

   // ---------------------------------------------------------------- helpers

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

   private function validSession($session)
   {
      return (bool) preg_match('/^[a-z0-9_-]{1,64}$/', $session);
   }

   // ----------------------------------------------------------- local CRUD

   /** POST /save  {id, nama, session, id_toko, jenis} */
   public function save()
   {
      if (!$this->isPost()) {
         $this->json(['ok' => false, 'reason' => 'Method not allowed']);
      }

      $id = (int) ($_POST['id'] ?? 0);
      $nama = trim((string) ($_POST['nama'] ?? ''));
      $session = strtolower(trim((string) ($_POST['session'] ?? '')));
      $idToko = (int) ($_POST['id_toko'] ?? 0);
      $jenis = (int) ($_POST['jenis'] ?? 0);

      $waserv = $this->model('Waserv');

      if ($id > 0) {
         $row = $waserv->findId($id);
         if (!$row) {
            $this->json(['ok' => false, 'reason' => 'Sesi tidak ditemukan']);
         }
         // ID sesi tidak boleh diubah — ia kunci koneksi di server WhatsApp.
         $session = (string) $row['session'];
      } else {
         if ($session === '' || !$this->validSession($session)) {
            $this->json(['ok' => false, 'reason' => 'ID sesi tidak valid (huruf kecil, angka, _ atau -, maks 64)']);
         }
         if ((int) $waserv->countSession($session, 0) > 0) {
            $this->json(['ok' => false, 'reason' => 'ID sesi sudah dipakai']);
         }
      }

      if ($idToko > 0 && (int) $waserv->countTokoJenis($idToko, $jenis, $id) > 0) {
         $this->json(['ok' => false, 'reason' => 'Toko ini sudah punya nomor untuk jenis tersebut']);
      }

      if ($id > 0) {
         $waserv->updateRow($id, [
            'nama' => $nama !== '' ? $nama : $row['nama'],
            'id_toko' => $idToko,
            'jenis' => $jenis,
            'updated_at' => date('Y-m-d H:i:s'),
         ]);
         $message = 'Sesi diperbarui';
      } else {
         $ins = $waserv->addRow($session, $nama !== '' ? $nama : $session, $idToko, $jenis);
         if (isset($ins['errno']) && (int) $ins['errno'] !== 0) {
            $this->json(['ok' => false, 'reason' => 'Gagal menyimpan sesi']);
         }
         $id = (int) $this->db(0)->scalar("SELECT id FROM md_waserver WHERE session = '" . addslashes($session) . "' LIMIT 1");
         $message = 'Sesi ditambahkan';
      }

      // Sinkron ke service: buat/aktifkan agar QR siap.
      $sync = $waserv->syncOne($id);

      $this->model('Log')->write($this->userData['user'] . " Orins WA save session: " . $session);

      $fresh = $waserv->findId($id);
      $this->json([
         'ok' => true,
         'reason' => '',
         'message' => $message,
         'sync' => ['ok' => !empty($sync['ok']), 'reason' => $sync['reason'] ?? ''],
         'row' => $fresh,
      ]);
   }

   /** POST /remove  {id} */
   public function remove()
   {
      if (!$this->isPost()) {
         $this->json(['ok' => false, 'reason' => 'Method not allowed']);
      }

      $id = (int) ($_POST['id'] ?? 0);
      $waserv = $this->model('Waserv');
      $row = $waserv->findId($id);
      if (!$row) {
         $this->json(['ok' => false, 'reason' => 'Sesi tidak ditemukan']);
      }

      // Hapus permanen sesi di service, lalu hapus baris lokal.
      $del = $waserv->deleteSession($row['session']);
      $waserv->removeRow($id);
      $this->model('Log')->write($this->userData['user'] . " Orins WA remove session: " . $row['session']);

      $this->json([
         'ok' => true,
         'reason' => '',
         'message' => 'Sesi dihapus',
         'remote' => ['ok' => !empty($del['ok']), 'reason' => $del['error'] ?? ''],
      ]);
   }

   /** GET /refresh -> tarik status dari service untuk semua sesi lokal */
   public function refresh()
   {
      $waserv = $this->model('Waserv');
      $matched = $waserv->syncStatuses();
      $this->json(['ok' => true, 'reason' => '', 'matched' => $matched, 'rows' => array_values($waserv->listRows())]);
   }

   /** POST /set_primary {id} -> jadikan nomor utama toko */
   public function set_primary()
   {
      if (!$this->isPost()) {
         $this->json(['ok' => false, 'reason' => 'Method not allowed']);
      }

      $id = (int) ($_POST['id'] ?? 0);
      $waserv = $this->model('Waserv');
      $row = $waserv->findId($id);
      if (!$row) {
         $this->json(['ok' => false, 'reason' => 'Sesi tidak ditemukan']);
      }
      if ((int) ($row['id_toko'] ?? 0) <= 0) {
         $this->json(['ok' => false, 'reason' => 'Sesi belum dikaitkan ke toko']);
      }

      $waserv->setPrimary($id);
      $this->model('Log')->write($this->userData['user'] . " Orins WA set primary: " . $row['session'] . " (toko " . (int) $row['id_toko'] . ")");

      $this->json(['ok' => true, 'reason' => '', 'message' => 'Nomor utama diset', 'row' => $waserv->findId($id)]);
   }

   /** POST /sync  {id?} */
   public function sync()
   {
      if (!$this->isPost()) {
         $this->json(['ok' => false, 'reason' => 'Method not allowed']);
      }

      $waserv = $this->model('Waserv');
      $id = (int) ($_POST['id'] ?? 0);

      if ($id > 0) {
         $res = $waserv->syncOne($id);
         $this->json([
            'ok' => !empty($res['ok']),
            'reason' => $res['reason'] ?? '',
            'row' => $res['row'] ?? null,
         ]);
      }

      $res = $waserv->syncAll();
      $this->json(['ok' => !empty($res['ok']), 'reason' => '', 'result' => $res, 'rows' => array_values($waserv->listRows())]);
   }

   // ---------------------------------------------------------- service proxy

   public function health($session = '')
   {
      $this->proxy($this->model('Waserv')->health($session));
   }

   public function qr($session = '')
   {
      $session = strtolower(trim((string) $session));
      if ($session === '') {
         $this->json(['ok' => false, 'reason' => 'Session wajib diisi']);
      }
      $this->proxy($this->model('Waserv')->qr($session));
   }

   public function groups($session = '')
   {
      $session = strtolower(trim((string) $session));
      if ($session === '') {
         $this->json(['ok' => false, 'reason' => 'Session wajib diisi']);
      }
      $this->proxy($this->model('Waserv')->groups($session));
   }

   /**
    * POST /send_message {session, target, message} — kirim pesan (dipakai untuk tes grup).
    * Memakai jalur yang sama dengan pengiriman real: Waserv->send() (POST /send).
    */
   public function send_message()
   {
      if (!$this->isPost()) {
         $this->json(['ok' => false, 'reason' => 'Method not allowed']);
      }

      $session = strtolower(trim((string) ($_POST['session'] ?? '')));
      $target = trim((string) ($_POST['target'] ?? ''));
      $message = (string) ($_POST['message'] ?? '');

      if ($session === '' || $target === '' || trim($message) === '') {
         $this->json(['ok' => false, 'reason' => 'session, target, dan pesan wajib diisi']);
      }

      if (function_exists('mb_substr')) {
         $message = mb_substr($message, 0, 2000);
      }

      $res = $this->model('Waserv')->send($session, $target, $message);
      $ok = !empty($res['ok']) && !empty($res['data']['status']);

      $reason = $ok ? 'ok' : ($res['error'] ?? ($res['data']['reason'] ?? 'fail'));
      $this->model('Log')->write($this->userData['user'] . " Orins WA send [{$session} -> {$target}]: " . $reason);

      $this->json([
         'ok' => $ok,
         'status' => $ok,
         'reason' => $ok ? '' : ($res['error'] ?? ($res['data']['reason'] ?? 'Gagal mengirim')),
         'data' => $res['data'] ?? null,
      ]);
   }

   public function device($session = '')
   {
      $session = strtolower(trim((string) $session));
      if ($session === '') {
         $this->json(['ok' => false, 'reason' => 'Session wajib diisi']);
      }
      $this->proxy($this->model('Waserv')->device($session));
   }

   /** [TEST] Nomor tujuan test kirim WhatsApp. Diatur lewat PV::WASERV_TEST_NUMBER. */
   private const DEFAULT_TEST_NUMBER = '081268098300';

   private function testNumber()
   {
      if (defined('PV::WASERV_TEST_NUMBER') && trim((string) PV::WASERV_TEST_NUMBER) !== '') {
         return trim((string) PV::WASERV_TEST_NUMBER);
      }
      return self::DEFAULT_TEST_NUMBER;
   }

   /**
    * POST /send_test — kirim pesan test ke nomor tetap (PV::WASERV_TEST_NUMBER).
    * Sesi pengirim dari POST `session`; bila kosong pakai session default.
    * Jalur sama dengan pengiriman real: Waserv->send → POST /send.
    */
   public function send_test()
   {
      if (!$this->isPost()) {
         $this->json(['ok' => false, 'reason' => 'Method not allowed']);
      }

      $waserv = $this->model('Waserv');
      $session = strtolower(trim((string) ($_POST['session'] ?? '')));

      if ($session === '') {
         $session = $waserv->defaultSession();
      } elseif (!$waserv->findBySession($session)) {
         $this->json(['ok' => false, 'reason' => 'Sesi pengirim tidak ditemukan']);
      }

      if ($session === '') {
         $this->json(['ok' => false, 'reason' => 'Tidak ada sesi WhatsApp. Tambahkan di daftar sesi.']);
      }

      $number = $this->testNumber();
      $message = 'Tes koneksi WhatsApp ORINS pada ' . date('d/m/Y H:i') . '.';

      $res = $waserv->send($session, $number, $message);
      $ok = !empty($res['ok']) && !empty($res['data']['status']);

      $this->model('Log')->write($this->userData['user'] . " Orins WA test {$number} via {$session}: " . ($ok ? 'ok' : ($res['error'] ?? 'fail')));

      $this->json([
         'ok' => $ok,
         'status' => $ok,
         'reason' => $ok ? '' : ($res['error'] ?? ($res['data']['reason'] ?? 'Gagal mengirim')),
         'number' => $number,
         'session' => $session,
      ]);
   }

   /** POST /logout_session {session} */
   public function logout_session()
   {
      if (!$this->isPost()) {
         $this->json(['ok' => false, 'reason' => 'Method not allowed']);
      }

      $session = strtolower(trim((string) ($_POST['session'] ?? '')));
      if ($session === '') {
         $this->json(['ok' => false, 'reason' => 'Session wajib diisi']);
      }

      $waserv = $this->model('Waserv');
      $res = $waserv->logoutSession($session);

      $row = $waserv->findBySession($session);
      if ($row) {
         $waserv->updateRow((int) $row['id'], [
            'device' => '',
            'status' => 'LOGGED_OUT',
            'connected' => 0,
            'updated_at' => date('Y-m-d H:i:s'),
         ]);
      }

      $this->model('Log')->write($this->userData['user'] . " Orins WA logout session: " . $session);
      $this->proxy($res);
   }
}
