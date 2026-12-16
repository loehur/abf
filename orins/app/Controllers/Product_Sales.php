<?php

class Product_Sales extends Controller
{
   public function __construct()
   {
      $this->session_cek();
      $this->dataBootstrap();
      if (!in_array($this->userData['user_tipe'], PV::PRIV[1]) && !in_array($this->userData['user_tipe'], PV::PRIV[108]) && !in_array($this->userData['user_tipe'], PV::PRIV[8])) {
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
         "title" => "Laporan - Product Sales"
      ]);
      $this->viewer();
   }

   public function viewer($parse = "")
   {
      $this->view($this->v_viewer, ["controller" => __CLASS__, "parse" => $parse]);
   }

   public function content($parse = "")
   {
      $data['produk'] = $this->db(0)->get_order('produk', 'produk');
      $data['toko'] = $this->dToko[$this->userData['id_toko']];
      $this->view($this->v_content, $data);
   }

   /**
    * Validasi rentang bulan. Maksimal 12 bulan (inklusif).
    * Mengembalikan array [start, end, DateTime from, DateTime to] atau string error.
    */
   private function validateRange($from, $to)
   {
      $from = trim((string) $from);
      $to = trim((string) $to);

      if (!preg_match('/^\d{4}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}$/', $to)) {
         return "Periode bulan tidak valid.";
      }

      $f = DateTime::createFromFormat('Y-m-d', $from . '-01');
      $t = DateTime::createFromFormat('Y-m-d', $to . '-01');

      if (!$f || !$t) {
         return "Periode bulan tidak valid.";
      }

      if ($t < $f) {
         return "Bulan akhir tidak boleh lebih awal dari bulan awal.";
      }

      $diff = ((int) $t->format('Y') - (int) $f->format('Y')) * 12 + ((int) $t->format('n') - (int) $f->format('n'));
      if ($diff > 11) {
         return "Maksimal rentang 1 tahun (12 bulan).";
      }

      return [$from . '-01 00:00:00', $t->format('Y-m-t') . ' 23:59:59', $f, $t];
   }

   /**
    * Penjualan satu produk, dikelompokkan per bulan dan per harga jual.
    * harga = harga total per unit produk (order_data.harga).
    * Hanya toko asal (id_toko); penjualan afiliasi (id_afiliasi) TIDAK digabung.
    *
    * Extra Diskon (xtra_diskon) yang nominalnya TEPAT sama dengan nilai baris
    * (harga x qty) mengurangi harga baris tersebut sehingga menjadi GRATIS
    * (efektif harga 0). Hanya perhitungan laporan, data DB tidak diubah.
    */
   /**
    * Penjualan satu produk lintas SEMUA toko (tidak bergantung afiliasi),
    * dikelompokkan per toko -> bulan -> harga jual.
    * harga = harga total per unit produk (order_data.harga).
    * Penjualan dihitung milik toko asal (id_toko); id_afiliasi diabaikan.
    *
    * Extra Diskon (xtra_diskon) yang nominalnya TEPAT sama dengan nilai baris
    * (harga x qty) mengurangi harga baris tersebut sehingga menjadi GRATIS
    * (efektif harga 0). Hanya perhitungan laporan, data DB tidak diubah.
    */
   private function reportRows($id_produk, $start, $end)
   {
      $cols = "id_toko, SUBSTR(insertTime,1,7) AS bln, ref, harga, jumlah, diskon";
      $where = "cancel = 0 AND (paket_group = '' OR paket_group IS NULL)"
         . " AND id_produk = " . (int) $id_produk
         . " AND id_pelanggan <> 0 AND insertTime BETWEEN '" . $start . "' AND '" . $end . "'"
         . " ORDER BY id_toko, insertTime, id_order_data";
      $lines = $this->db(0)->get_cols_where('order_data', $cols, $where);

      // Kumpulkan ref unik
      $refs = [];
      foreach ($lines as $l) {
         if ($l['ref'] !== '' && !isset($refs[$l['ref']])) {
            $refs[$l['ref']] = true;
         }
      }

      // Ambil Extra Diskon per ref (yang tidak di-cancel)
      $xtra = [];
      if (count($refs) > 0) {
         $refList = "'" . implode("','", array_map('addslashes', array_keys($refs))) . "'";
         $dcols = "ref_transaksi, jumlah";
         $dwhere = "cancel = 0 AND ref_transaksi IN (" . $refList . ") ORDER BY id_diskon";
         foreach ($this->db(0)->get_cols_where('xtra_diskon', $dcols, $dwhere) as $d) {
            $xtra[$d['ref_transaksi']][] = (float) $d['jumlah'];
         }
      }

      // Cocokkan tiap baris dengan Extra Diskon; tiap diskon dipakai sekali
      $agg = [];
      foreach ($lines as $l) {
         $idt = (int) $l['id_toko'];
         $bln = $l['bln'];
         $ref = $l['ref'];
         $harga = (float) $l['harga'];
         $jumlah = (int) $l['jumlah'];
         $diskon = (float) $l['diskon'];
         $lineValue = round($harga * $jumlah, 2);

         $effHarga = $harga;
         $lineTotal = ($harga * $jumlah) - $diskon;

         if ($ref !== '' && !empty($xtra[$ref])) {
            foreach ($xtra[$ref] as $i => $amt) {
               if (round($amt, 2) === $lineValue) {
                  unset($xtra[$ref][$i]);
                  $effHarga = 0; // harga produk berkurang menjadi gratis
                  $lineTotal = 0;
                  break;
               }
            }
         }

         $key = $idt . "|" . $bln . "|" . $effHarga;
         if (!isset($agg[$key])) {
            $agg[$key] = ['id_toko' => $idt, 'bln' => $bln, 'harga' => $effHarga, 'qty' => 0, 'total' => 0.0];
         }
         $agg[$key]['qty'] += $jumlah;
         $agg[$key]['total'] += $lineTotal;
      }

      // Urutkan per toko, lalu bulan, lalu harga
      $out = array_values($agg);
      usort($out, function ($a, $b) {
         if ($a['id_toko'] !== $b['id_toko']) {
            return $a['id_toko'] <=> $b['id_toko'];
         }
         if ($a['bln'] === $b['bln']) {
            return $a['harga'] <=> $b['harga'];
         }
         return strcmp($a['bln'], $b['bln']);
      });

      return $out;
   }

   public function cek_data()
   {
      $data['produk'] = "";
      $data['error'] = "";
      $data['range'] = [
         'from' => $_POST['from'] ?? '',
         'to' => $_POST['to'] ?? ''
      ];
      $data['rows'] = [];
      $data['pelanggan'] = [];

      $valid = $this->validateRange($_POST['from'] ?? '', $_POST['to'] ?? '');
      if (is_array($valid)) {
         $id_produk = (int) ($_POST['id_produk'] ?? 0);
         list($start, $end) = $valid;
         $dp = $this->db(0)->get_where_row('produk', "id_produk = " . $id_produk);
         $data['produk'] = isset($dp['produk']) ? $dp['produk'] : "";
         $data['rows'] = $this->reportRows($id_produk, $start, $end);
         $data['pelanggan'] = $this->pelangganRows($id_produk, $start, $end);
      } else {
         $data['error'] = $valid;
      }

      $this->view(__CLASS__ . "/data", $data);
   }

   public function cetak()
   {
      $data['toko'] = $this->dToko[$this->userData['id_toko']];
      $data['produk'] = "";
      $data['error'] = "";
      $data['range'] = [
         'from' => $_POST['from'] ?? '',
         'to' => $_POST['to'] ?? ''
      ];
      $data['rows'] = [];

      $valid = $this->validateRange($_POST['from'] ?? '', $_POST['to'] ?? '');
      if (is_array($valid)) {
         $id_produk = (int) ($_POST['id_produk'] ?? 0);
         list($start, $end) = $valid;
         $dp = $this->db(0)->get_where_row('produk', "id_produk = " . $id_produk);
         $data['produk'] = isset($dp['produk']) ? $dp['produk'] : "";
         $data['rows'] = $this->reportRows($id_produk, $start, $end);
      } else {
         $data['error'] = $valid;
      }

      $this->view(__CLASS__ . "/print", $data);
   }

   public function export()
   {
      $valid = $this->validateRange($_POST['from'] ?? '', $_POST['to'] ?? '');
      if (!is_array($valid)) {
         echo $valid;
         exit();
      }

      list($start, $end) = $valid;
      $id_produk = (int) ($_POST['id_produk'] ?? 0);
      $dp = $this->db(0)->get_where_row('produk', "id_produk = " . $id_produk);
      $nama = isset($dp['produk']) ? $dp['produk'] : $id_produk;
      $rows = $this->reportRows($id_produk, $start, $end);

      $sheet = [];
      $sheet[] = ['PRODUK', strtoupper($nama)];
      $sheet[] = ['PERIODE', ($_POST['from'] ?? '') . ' s/d ' . ($_POST['to'] ?? '')];
      $sheet[] = [];
      $sheet[] = ['TOKO', 'BULAN', 'HARGA', 'QTY', 'TOTAL'];

      $gtQty = 0;
      $gtTotal = 0;
      foreach ($rows as $r) {
         $gtQty += (int) $r['qty'];
         $gtTotal += (float) $r['total'];
         $sheet[] = [$this->tokoNama((int) $r['id_toko']), $r['bln'], (float) $r['harga'], (int) $r['qty'], (float) $r['total']];
      }
      $sheet[] = ['TOTAL', '', '', $gtQty, $gtTotal];

      $safe = trim(preg_replace('/[^A-Za-z0-9]+/', '-', strtoupper($nama)), '-');
      $filename = "PRODUCT-SALES-" . $safe . "-" . ($_POST['from'] ?? '') . "_to_" . ($_POST['to'] ?? '') . ".xlsx";

      $this->output_xlsx($filename, $sheet);
   }

   /**
    * Data rekap penjualan 1 produk per BULAN x TOKO x PELANGGAN.
    * Tiap baris = jumlah order (x), total qty, dan nilai seorang pelanggan pada bulan & toko tsb.
    */
   private function pelangganRows($id_produk, $start, $end)
   {
      $cols = "id_toko, SUBSTR(insertTime,1,7) AS bln, ref, id_pelanggan, jumlah, harga, diskon";
      $where = "cancel = 0 AND (paket_group = '' OR paket_group IS NULL)"
         . " AND id_produk = " . (int) $id_produk
         . " AND id_pelanggan <> 0 AND insertTime BETWEEN '" . $start . "' AND '" . $end . "'"
         . " ORDER BY id_toko, insertTime, id_pelanggan, id_order_data";
      $lines = $this->db(0)->get_cols_where('order_data', $cols, $where);

      $agg = [];
      $pelIds = [];
      foreach ($lines as $l) {
         $idt = (int) $l['id_toko'];
         $bln = $l['bln'];
         $pid = (int) $l['id_pelanggan'];
         $pelIds[$pid] = true;
         $key = $idt . "|" . $bln . "|" . $pid;
         if (!isset($agg[$key])) {
            $agg[$key] = ['id_toko' => $idt, 'bln' => $bln, 'id_pelanggan' => $pid, 'order' => 0, 'qty' => 0, 'total' => 0.0];
         }
         $agg[$key]['order'] += 1;
         $agg[$key]['qty'] += (int) $l['jumlah'];
         $agg[$key]['total'] += ((float) $l['harga'] * (int) $l['jumlah']) - (float) $l['diskon'];
      }

      // Nama pelanggan
      $pel = [];
      if (count($pelIds) > 0) {
         $idList = implode(",", array_map('intval', array_keys($pelIds)));
         foreach ($this->db(0)->get_cols_where('pelanggan', 'id_pelanggan, nama', "id_pelanggan IN (" . $idList . ")", 1, 'id_pelanggan') as $p) {
            $pel[(int) $p['id_pelanggan']] = $p['nama'];
         }
      }
      $pelNama = function ($pid) use ($pel) {
         if (isset($pel[$pid])) return strtoupper((string) $pel[$pid]);
         $nama = isset($this->dPelanggan[$pid]['nama']) ? $this->dPelanggan[$pid]['nama'] : ('Pelanggan #' . $pid);
         return strtoupper((string) $nama);
      };

      $rows = array_values($agg);
      usort($rows, function ($a, $b) use ($pelNama) {
         if ($a['id_toko'] !== $b['id_toko']) {
            return $a['id_toko'] <=> $b['id_toko'];
         }
         if ($a['bln'] === $b['bln']) {
            return strcmp((string) $pelNama($a['id_pelanggan']), (string) $pelNama($b['id_pelanggan']));
         }
         return strcmp($a['bln'], $b['bln']);
      });

      foreach ($rows as &$r) {
         $r['toko'] = $this->tokoNama((int) $r['id_toko']);
         $r['pelanggan'] = $pelNama((int) $r['id_pelanggan']);
      }
      unset($r);

      return $rows;
   }

   /** Export terpisah: penjualan 1 produk per bulan x toko x pelanggan. */
   public function export_pelanggan()
   {
      $valid = $this->validateRange($_POST['from'] ?? '', $_POST['to'] ?? '');
      if (!is_array($valid)) {
         echo $valid;
         exit();
      }

      list($start, $end) = $valid;
      $id_produk = (int) ($_POST['id_produk'] ?? 0);
      $dp = $this->db(0)->get_where_row('produk', "id_produk = " . $id_produk);
      $nama = isset($dp['produk']) ? $dp['produk'] : $id_produk;
      $rows = $this->pelangganRows($id_produk, $start, $end);

      $sheet = [];
      $sheet[] = ['PRODUK', strtoupper($nama)];
      $sheet[] = ['PERIODE', ($_POST['from'] ?? '') . ' s/d ' . ($_POST['to'] ?? '')];
      $sheet[] = [];
      $sheet[] = ['BULAN', 'TOKO', 'PELANGGAN', 'ORDER', 'QTY', 'NILAI'];

      $gtOrder = 0;
      $gtQty = 0;
      $gtTotal = 0;
      foreach ($rows as $r) {
         $gtOrder += (int) $r['order'];
         $gtQty += (int) $r['qty'];
         $gtTotal += (float) $r['total'];
         $sheet[] = [$r['bln'], $r['toko'], $r['pelanggan'], (int) $r['order'], (int) $r['qty'], (float) $r['total']];
      }
      $sheet[] = ['TOTAL', '', '', $gtOrder, $gtQty, $gtTotal];

      $safe = trim(preg_replace('/[^A-Za-z0-9]+/', '-', strtoupper($nama)), '-');
      $filename = "PRODUCT-SALES-PELANGGAN-" . $safe . "-" . ($_POST['from'] ?? '') . "_to_" . ($_POST['to'] ?? '') . ".xlsx";

      $this->output_xlsx($filename, $sheet, 'Pelanggan');
   }

   /** Print terpisah: penjualan 1 produk per bulan x toko x pelanggan. */
   public function cetak_pelanggan()
   {
      $data['produk'] = "";
      $data['error'] = "";
      $data['range'] = [
         'from' => $_POST['from'] ?? '',
         'to' => $_POST['to'] ?? ''
      ];
      $data['rows'] = [];

      $valid = $this->validateRange($_POST['from'] ?? '', $_POST['to'] ?? '');
      if (is_array($valid)) {
         list($start, $end) = $valid;
         $id_produk = (int) ($_POST['id_produk'] ?? 0);
         $dp = $this->db(0)->get_where_row('produk', "id_produk = " . $id_produk);
         $data['produk'] = isset($dp['produk']) ? $dp['produk'] : "";
         $data['rows'] = $this->pelangganRows($id_produk, $start, $end);
      } else {
         $data['error'] = $valid;
      }

      $this->view(__CLASS__ . "/print_pelanggan", $data);
   }

   private function tokoNama($idt)
   {
      return isset($this->dToko[$idt]['nama_toko']) ? $this->dToko[$idt]['nama_toko'] : ('Toko ' . $idt);
   }

   private function output_xlsx($filename, $rows, $sheetName = 'Product Sales')
   {
      $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
      $sheet = $spreadsheet->getActiveSheet();
      $sheet->setTitle($sheetName);
      $sheet->fromArray($rows, null, 'A1', true);

      if (!empty($rows[0])) {
         $sheet->getStyle('A1:' . $sheet->getHighestColumn() . '1')->getFont()->setBold(true);
      }

      $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
      $writer->setPreCalculateFormulas(false);

      // Bersihkan output liar (warning/notice/BOM) supaya header xlsx tidak gagal.
      while (ob_get_level() > 0) { ob_end_clean(); }
      header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
      header('Content-Disposition: attachment; filename="' . $filename . '"');
      header('Cache-Control: max-age=0');

      $writer->save('php://output');
      $spreadsheet->disconnectWorksheets();
      unset($spreadsheet, $writer);
      exit();
   }
}
