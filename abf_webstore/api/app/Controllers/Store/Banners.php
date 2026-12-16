<?php
namespace App\Controllers\Store;
use App\Core\Controller;
use App\Helpers\Media;
class Banners extends Controller {
  public function index() { $this->handleCors(); if (!$this->isGet()) $this->error('Method not allowed',405); try { $this->ensureSchema(); $rows=$this->db()->query("SELECT * FROM abf_banners WHERE status = 'published' ORDER BY `order` ASC, id ASC")->result_array(); $this->success(['items'=>array_map([$this,'transform'],$rows?:[])],'Banners loaded'); } catch(\Throwable $e){$this->error('Failed to load banners',500,['detail'=>$e->getMessage()]);} }
  private function ensureSchema():void { $this->db()->query("CREATE TABLE IF NOT EXISTS abf_banners (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, title VARCHAR(255) NOT NULL, subtitle TEXT NULL, cta VARCHAR(120) NULL, link VARCHAR(500) NULL, badge VARCHAR(120) NULL, image VARCHAR(500) NOT NULL, `order` INT NOT NULL DEFAULT 0, status VARCHAR(20) NOT NULL DEFAULT 'draft', created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY(id), KEY banner_status_order(status, `order`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"); }
  private function transform(array $r):array { return ['id'=>(int)$r['id'],'title'=>$r['title']??'','subtitle'=>$r['subtitle']??'','cta'=>$r['cta']??'','link'=>$r['link']??'','badge'=>$r['badge']??'','image'=>Media::url($r['image']??''),'order'=>(int)($r['order']??0)]; }
}
