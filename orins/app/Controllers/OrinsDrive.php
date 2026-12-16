<?php

/**
 * Dashboard Orins Drive untuk akses publik.
 * Tidak memakai session maupun layout aplikasi internal.
 */
class OrinsDrive extends Controller
{
   public function index()
   {
      $data['toko'] = $this->db(0)->get('toko', 'id_toko');
      $data['drive'] = $this->model('Drive')->getSettings(0);
      $this->view('OrinsDrive/index', $data);
   }

   public function status($id_toko = 0)
   {
      header('Content-Type: application/json; charset=utf-8');

      $id_toko = (int)$id_toko;
      $drive = $this->model('Drive');
      $settings = $drive->getSettings($id_toko);
      $cfg = $settings[$id_toko] ?? null;

      if (!$cfg || trim((string)($cfg['syncthing_url'] ?? '')) === '') {
         $this->respond(['ok' => false, 'error' => 'Syncthing belum diatur untuk toko ini.']);
      }

      $status = $drive->fetch($cfg['syncthing_url'], $cfg['syncthing_api_key'], '/rest/system/status');
      if (!$status['ok']) {
         $this->respond(['ok' => false, 'error' => $status['error']]);
      }

      $version = $drive->fetch($cfg['syncthing_url'], $cfg['syncthing_api_key'], '/rest/system/version');
      $connections = $drive->fetch($cfg['syncthing_url'], $cfg['syncthing_api_key'], '/rest/system/connections');
      $folderCfg = $drive->fetch($cfg['syncthing_url'], $cfg['syncthing_api_key'], '/rest/config/folders');
      $folderList = $folderCfg['ok'] && is_array($folderCfg['data']) ? $folderCfg['data'] : [];
      if (!$folderList) {
         $legacy = $drive->fetch($cfg['syncthing_url'], $cfg['syncthing_api_key'], '/rest/system/config');
         if ($legacy['ok'] && is_array($legacy['data']['folders'] ?? null)) {
            $folderList = $legacy['data']['folders'];
         }
      }

      $folders = [];
      foreach ($folderList as $folder) {
         if (!isset($folder['id'])) continue;
         $folderStatus = $drive->fetch($cfg['syncthing_url'], $cfg['syncthing_api_key'], '/rest/db/status?folder=' . rawurlencode($folder['id']));
         $detail = $folderStatus['data'] ?? [];
         $global = (float)($detail['globalBytes'] ?? 0);
         $inSync = (float)($detail['inSyncBytes'] ?? 0);
         $state = (string)($detail['state'] ?? 'unknown');
         $folders[] = [
            'id' => (string)$folder['id'],
            'label' => (string)($folder['label'] ?? $folder['id']),
            'type' => (string)($folder['type'] ?? ''),
            'state' => $state,
            'percent' => $global > 0 ? round(($inSync / $global) * 100, 1) : ($state === 'idle' ? 100 : 0),
            'needBytes' => (float)($detail['needBytes'] ?? 0),
            'errors' => (int)($detail['errors'] ?? 0),
         ];
      }

      $connected = 0;
      foreach (($connections['data']['connections'] ?? []) as $connection) {
         if (!empty($connection['connected'])) $connected++;
      }

      // Jangan pernah kirim URL server atau API key ke browser publik.
      $this->respond([
         'ok' => true,
         'version' => (string)($version['data']['version'] ?? ''),
         'uptime' => (int)($status['data']['uptime'] ?? 0),
         'connected' => $connected,
         'folders' => $folders,
      ]);
   }

   private function respond($data)
   {
      echo json_encode($data);
      exit();
   }
}
