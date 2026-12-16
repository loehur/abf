<?php
namespace App\Controllers\Admin;
use App\Core\Controller;
class Dashboard extends Controller {
 public function index(){ $this->handleCors();$this->requireAdmin();if(!$this->isGet())$this->error('Method not allowed',405);try{
  $products=$this->db()->query("SELECT COUNT(*) total, SUM(status = 'published') published FROM ec_products WHERE (is_variation = 0 OR is_variation IS NULL) AND status != 'discontinued'")->row_array();
  $categories=$this->db()->query("SELECT COUNT(*) total, SUM(status = 'published') published FROM ec_product_categories")->row_array();
  $orders=['total'=>null,'this_month'=>null,'revenue_this_month'=>null];$recent=[];
  try{$start=date('Y-m-01 00:00:00');$orders=$this->db()->query('SELECT COUNT(*) total, SUM(created_at >= ?) this_month, SUM(CASE WHEN created_at >= ? THEN amount ELSE 0 END) revenue_this_month FROM ec_orders',[$start,$start])->row_array()?:$orders;$recent=$this->db()->query('SELECT id,status,amount,created_at FROM ec_orders ORDER BY created_at DESC LIMIT 5')->result_array()?:[];}catch(\Throwable $e){}
  $this->success(['products'=>['total'=>(int)($products['total']??0),'published'=>(int)($products['published']??0)],'categories'=>['total'=>(int)($categories['total']??0),'published'=>(int)($categories['published']??0)],'orders'=>['total'=>$orders['total']===null?null:(int)$orders['total'],'thisMonth'=>$orders['this_month']===null?null:(int)$orders['this_month'],'revenueThisMonth'=>$orders['revenue_this_month']===null?null:(float)$orders['revenue_this_month']],'recentOrders'=>array_map(static fn($r)=>['id'=>(int)$r['id'],'status'=>$r['status']??'','amount'=>(float)($r['amount']??0),'createdAt'=>$r['created_at']??null],$recent)],'Dashboard loaded');
 }catch(\Throwable $e){error_log('[Admin Dashboard] '.$e->getMessage());$this->error('Gagal memuat dashboard',500,['detail'=>$e->getMessage()]);}}
}
