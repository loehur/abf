<?php

class Orins_Drive extends Controller
{
   public function __construct()
   {
      $this->session_cek();
      $this->dataBootstrap();

      $this->v_content = __CLASS__ . "/content";
      $this->v_viewer = "Layouts/viewer";
   }

   public function index()
   {
      $this->view("Layouts/layout_main", [
         "content" => $this->v_content,
         "title" => "Orins Drive"
      ]);

      $this->viewer();
   }

   public function viewer($parse = "")
   {
      $this->view($this->v_viewer, ["controller" => __CLASS__, "parse" => $parse]);
   }

   public function content()
   {
      $data['toko'] = $this->db(0)->get('toko', 'id_toko');
      $data['drive'] = $this->model('Drive')->getSettings(0);
      $this->view($this->v_content, $data);
   }

   public function status($id_toko = 0)
   {
      header('Content-Type: application/json');

      $id_toko = (int)$id_toko;
      $drive = $this->model('Drive');
      $settings = $drive->getSettings($id_toko);
      $cfg = $settings[$id_toko] ?? null;

      if (!$cfg || trim((string)$cfg['syncthing_url']) === '') {
         echo json_encode(['ok' => false, 'id_toko' => $id_toko, 'error' => 'URL Syncthing belum diatur untuk toko ini.']);
         exit();
      }

      $url = trim((string)$cfg['syncthing_url']);
      $key = trim((string)$cfg['syncthing_api_key']);

      $status = $drive->fetch($url, $key, '/rest/system/status');
      if (!$status['ok']) {
         echo json_encode([
            'ok' => false,
            'id_toko' => $id_toko,
            'url' => $url,
            'error' => $status['error'],
         ]);
         exit();
      }

      $version = $drive->fetch($url, $key, '/rest/system/version');
      $connections = $drive->fetch($url, $key, '/rest/system/connections');
      $folderCfg = $drive->fetch($url, $key, '/rest/config/folders');
      $folderList = [];
      if ($folderCfg['ok'] && is_array($folderCfg['data'])) {
         $folderList = $folderCfg['data'];
      } else {
         $legacy = $drive->fetch($url, $key, '/rest/system/config');
         if ($legacy['ok'] && isset($legacy['data']['folders']) && is_array($legacy['data']['folders'])) {
            $folderList = $legacy['data']['folders'];
         }
      }

      $folders = [];
      foreach ($folderList as $f) {
         if (!isset($f['id'])) {
            continue;
         }
         $st = $drive->fetch($url, $key, '/rest/db/status?folder=' . rawurlencode($f['id']));
         $d = $st['data'] ?? [];
         $global = (float)($d['globalBytes'] ?? 0);
         $inSync = (float)($d['inSyncBytes'] ?? 0);
         $state = $d['state'] ?? 'unknown';
         $percent = $global > 0 ? round(($inSync / $global) * 100, 1) : ($state === 'idle' ? 100 : 0);
         $folders[] = [
            'id' => (string)$f['id'],
            'label' => (string)($f['label'] ?? $f['id']),
            'path' => (string)($f['path'] ?? ''),
            'type' => (string)($f['type'] ?? ''),
            'state' => $state,
            'percent' => $percent,
            'globalBytes' => $global,
            'needBytes' => (float)($d['needBytes'] ?? 0),
            'errors' => (int)($d['errors'] ?? 0),
         ];
      }

      $connected = 0;
      if (isset($connections['data']['connections']) && is_array($connections['data']['connections'])) {
         foreach ($connections['data']['connections'] as $c) {
            if (!empty($c['connected'])) {
               $connected++;
            }
         }
      }

      echo json_encode([
         'ok' => true,
         'id_toko' => $id_toko,
         'url' => $url,
         'myID' => (string)($status['data']['myID'] ?? ''),
         'uptime' => (int)($status['data']['uptime'] ?? 0),
         'version' => (string)($version['data']['version'] ?? ''),
         'connected' => $connected,
         'folders' => $folders,
      ]);
      exit();
   }
}
