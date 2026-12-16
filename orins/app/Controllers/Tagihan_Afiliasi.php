<?php

/**
 * Tagihan Afiliasi: toko afiliasi (id_afiliasi) menagih ke toko asal (id_toko) atas
 * nilai penuh item order afiliasi. Order yang dihitung: id_toko ∈ toko bertanda
 * (toko.tagihan_afiliasi = 1), id_afiliasi <> 0.
 * Pembayaran per ref, boleh parsial; dicatat di afiliasi_tagihan_bayar + mirror ke `kas`.
 *
 * Monitoring: Tax/Finance (PRIV 5/8) melihat semua; toko biasa hanya yang melibatkan
 * tokonya (sebagai toko asal atau afiliasi).
 */
class Tagihan_Afiliasi extends Controller
{
   public function __construct()
   {
      $this->session_cek();
      $this->dataBootstrap();
      if (
         !in_array($this->userData['user_tipe'], PV::PRIV[2]) &&
         !in_array($this->userData['user_tipe'], PV::PRIV[5]) &&
         !in_array($this->userData['user_tipe'], PV::PRIV[8])
      ) {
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
         "title" => "Laporan - Tagihan Afiliasi"
      ]);
      $this->viewer();
   }

   public function viewer($parse = "")
   {
      $this->view($this->v_viewer, ["controller" => __CLASS__, "parse" => $parse]);
   }

   public function content($parse = "")
   {
      $data['central'] = $this->isCentral();
      $data['affiliates'] = $this->markedAffiliates();
      $data['tokoList'] = $this->dToko;
      $this->view($this->v_content, $data);
   }

   /** Tax/Finance melihat semua; toko lain hanya yang melibatkan tokonya. */
   private function isCentral()
   {
      return in_array($this->userData['user_tipe'], PV::PRIV[5]) || in_array($this->userData['user_tipe'], PV::PRIV[8]);
   }

   /** Toko bertanda (tagihan_afiliasi = 1). @return array<int,array> */
   private function markedAffiliates()
   {
      $rows = $this->db(0)->get_where('toko', 'tagihan_afiliasi = 1', 'id_toko');
      return is_array($rows) ? $rows : [];
   }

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
      return [$from . '-01 00:00:00', $t->format('Y-m-t') . ' 23:59:59'];
   }

   private function tokoNama($idt)
   {
      return isset($this->dToko[$idt]['nama_toko']) ? $this->dToko[$idt]['nama_toko'] : ('Toko ' . $idt);
   }

   private function reportOptsFromPost()
   {
      return [
         'status' => (string) ($_POST['status'] ?? 'unpaid'),
         'id_toko' => (int) ($_POST['id_toko'] ?? 0),
         'id_afiliasi' => (int) ($_POST['id_afiliasi'] ?? 0),
         'viewer' => (int) $this->userData['id_toko'],
         'central' => $this->isCentral(),
      ];
   }

   /**
    * Rekap tagihan per pasangan (toko afiliasi kreditur -> toko asal) + detail per ref.
    * @return array
    */
   private function reportPairs($start, $end, array $opts = [])
   {
      $status = $opts['status'] ?? 'unpaid';
      $idToko = (int) ($opts['id_toko'] ?? 0);
      $idAfiliasi = (int) ($opts['id_afiliasi'] ?? 0);
      $viewer = (int) ($opts['viewer'] ?? 0);
      $central = !empty($opts['central']);

      $marked = $this->markedAffiliates();
      if (count($marked) === 0) {
         return [];
      }
      $ids = implode(',', array_map(fn($r) => (int) $r['id_toko'], $marked));

      $cols = "ref, id_toko, id_afiliasi, MIN(insertTime) AS tgl";
      $where = "cancel = 0 AND id_toko IN (" . $ids . ") AND id_afiliasi <> 0 AND id_pelanggan <> 0"
         . " AND insertTime BETWEEN '" . $start . "' AND '" . $end . "'";
      if (!$central && $viewer > 0) {
         $where .= " AND (id_toko = " . $viewer . " OR id_afiliasi = " . $viewer . ")";
      }
      if ($idToko > 0) {
         $where .= " AND id_toko = " . $idToko;
      }
      if ($idAfiliasi > 0) {
         $where .= " AND id_afiliasi = " . $idAfiliasi;
      }
      $where .= " GROUP BY ref, id_toko, id_afiliasi ORDER BY tgl";
      $refs = $this->db(0)->get_cols_where('order_data', $cols, $where, 1);
      if (!is_array($refs) || count($refs) === 0) {
         return [];
      }

      $refList = array_values(array_unique(array_map(fn($r) => $r['ref'], $refs)));
      $bills = $this->model('Bill')->affiliateBills($refs);

      $paid = [];
      if (count($refList) > 0) {
         $list = "'" . implode("','", array_map('addslashes', $refList)) . "'";
         $prows = $this->db(0)->get_cols_where(
            'afiliasi_tagihan_bayar',
            'ref, id_toko, id_afiliasi, SUM(jumlah) AS paid',
            "ref IN (" . $list . ") GROUP BY ref, id_toko, id_afiliasi",
            1
         );
         foreach ($prows as $p) {
            $paymentKey = (int)$p['id_afiliasi'] . '|' . (int)$p['id_toko'] . '|' . $p['ref'];
            $paid[$paymentKey] = (int)$p['paid'];
         }
      }

      $pairs = [];
      foreach ($refs as $r) {
         $ref = $r['ref'];
         $billKey = (int)$r['id_afiliasi'] . '|' . (int)$r['id_toko'] . '|' . $ref;
         $bill = (int)($bills[$billKey] ?? 0);
         $pp = (int)($paid[$billKey] ?? 0);
         $sisa = $bill - $pp;

         if ($status === 'unpaid' && $sisa <= 0) {
            continue;
         }
         if ($status === 'paid' && $sisa > 0) {
            continue;
         }

         $key = (int) $r['id_afiliasi'] . '|' . (int) $r['id_toko'];
         if (!isset($pairs[$key])) {
            $pairs[$key] = [
               'id_afiliasi' => (int) $r['id_afiliasi'],
               'id_toko' => (int) $r['id_toko'],
               'refs' => [],
               'total' => 0,
               'paid' => 0,
               'sisa' => 0,
            ];
         }
         $pairs[$key]['refs'][] = ['ref' => $ref, 'tgl' => substr($r['tgl'], 0, 10), 'bill' => $bill, 'paid' => $pp, 'sisa' => $sisa];
         $pairs[$key]['total'] += $bill;
         $pairs[$key]['paid'] += $pp;
         $pairs[$key]['sisa'] += $sisa;
      }

      return array_values($pairs);
   }

   public function cek_data()
   {
      $data['error'] = "";
      $data['range'] = ['from' => $_POST['from'] ?? '', 'to' => $_POST['to'] ?? ''];
      $data['status'] = (string) ($_POST['status'] ?? 'unpaid');
      $data['pairs'] = [];

      $valid = $this->validateRange($_POST['from'] ?? '', $_POST['to'] ?? '');
      if (is_array($valid)) {
         list($start, $end) = $valid;
         $data['pairs'] = $this->reportPairs($start, $end, $this->reportOptsFromPost());
      } else {
         $data['error'] = $valid;
      }

      $this->view(__CLASS__ . "/data", $data);
   }

   public function bayar()
   {
      $ref = trim((string) ($_POST['ref'] ?? ''));
      $id_afiliasi = (int) ($_POST['id_afiliasi'] ?? 0);
      $id_toko = (int) ($_POST['id_toko'] ?? 0);
      $jumlah = (int) ($_POST['jumlah'] ?? 0);
      $note = trim((string) ($_POST['note'] ?? ''));

      if ($ref === '' || $id_afiliasi <= 0 || $id_toko <= 0 || $jumlah <= 0) {
         echo "Data pembayaran tidak lengkap";
         exit();
      }

      // Validasi ref benar milik pasangan tsb.
      $row = $this->db(0)->get_where_row('order_data', "ref = '" . addslashes($ref) . "' AND id_afiliasi = " . $id_afiliasi . " AND id_toko = " . $id_toko . " LIMIT 1");
      if (empty($row['id_order_data'])) {
         echo "Referensi tidak sesuai";
         exit();
      }

      $bill = (int) $this->model('Bill')->refBill($ref);
      $paid = (int) $this->db(0)->sum_col_where('afiliasi_tagihan_bayar', 'jumlah', "ref = '" . addslashes($ref) . "' AND id_afiliasi = " . $id_afiliasi . " AND id_toko = " . $id_toko);
      $sisa = $bill - $paid;
      if ($sisa <= 0) {
         echo "Tagihan sudah lunas";
         exit();
      }
      if ($jumlah > $sisa) {
         $jumlah = $sisa;
      }

      $now = date('Y-m-d H:i:s');
      $cols = "id_afiliasi, id_toko, ref, jumlah, id_user, note, insertTime";
      $vals = $id_afiliasi . "," . $id_toko . ",'" . addslashes($ref) . "'," . $jumlah . "," . (int) $this->userData['id_user'] . ",'" . addslashes($note) . "','" . $now . "'";
      $ins = $this->db(0)->insertCols('afiliasi_tagihan_bayar', $cols, $vals);
      if ($ins['errno'] != 0) {
         echo $ins['error'];
         exit();
      }

      // Mirror ke kas. Ref diberi prefix 'AFF-' agar tidak mengganggu logika ref order (tuntas/piutang).
      $kasRef = 'AFF-' . $ref;
      $kasNote = 'Tagihan afiliasi dari ' . $this->tokoNama($id_toko) . ($note !== '' ? ' | ' . $note : '');
      $kcols = "id_toko, jenis_transaksi, jenis_mutasi, ref_transaksi, metode_mutasi, status_mutasi, jumlah, id_user, id_client, note, ref_bayar, bayar, kembali";
      $kvals = $id_afiliasi . ",1,1,'" . addslashes($kasRef) . "',3,1," . $jumlah . "," . (int) $this->userData['id_user'] . "," . $id_toko . ",'" . addslashes($kasNote) . "','" . addslashes($kasRef) . "'," . $jumlah . ",0";
      $this->db(0)->insertCols('kas', $kcols, $kvals);

      $this->model('Log')->write($this->userData['user'] . " Tagihan Afiliasi bayar ref=" . $ref . " aff=" . $id_afiliasi . " toko=" . $id_toko . " jml=" . $jumlah);
      echo 0;
   }

   public function export()
   {
      $valid = $this->validateRange($_POST['from'] ?? '', $_POST['to'] ?? '');
      if (!is_array($valid)) {
         echo $valid;
         exit();
      }
      list($start, $end) = $valid;
      $pairs = $this->reportPairs($start, $end, $this->reportOptsFromPost());

      $rekap = [['Toko Afiliasi', 'Toko Asal', 'Jumlah Ref', 'Total Tagihan', 'Dibayar', 'Sisa']];
      $detail = [['Toko Afiliasi', 'Toko Asal', 'Ref', 'Tanggal', 'Nilai', 'Dibayar', 'Sisa']];
      $gt = ['total' => 0, 'paid' => 0, 'sisa' => 0];
      foreach ($pairs as $p) {
         $rekap[] = [$this->tokoNama($p['id_afiliasi']), $this->tokoNama($p['id_toko']), count($p['refs']), (int) $p['total'], (int) $p['paid'], (int) $p['sisa']];
         foreach ($p['refs'] as $r) {
            $detail[] = [$this->tokoNama($p['id_afiliasi']), $this->tokoNama($p['id_toko']), $r['ref'], $r['tgl'], (int) $r['bill'], (int) $r['paid'], (int) $r['sisa']];
         }
         $gt['total'] += $p['total'];
         $gt['paid'] += $p['paid'];
         $gt['sisa'] += $p['sisa'];
      }
      $rekap[] = ['TOTAL', '', '', $gt['total'], $gt['paid'], $gt['sisa']];

      $filename = "TAGIHAN-AFILIASI-" . ($_POST['from'] ?? '') . "_to_" . ($_POST['to'] ?? '') . ".xlsx";
      $this->output_xlsx($filename, [
         ['name' => 'Rekap', 'rows' => $rekap],
         ['name' => 'Detail', 'rows' => $detail],
      ]);
   }

   public function cetak()
   {
      $data['error'] = "";
      $data['range'] = ['from' => $_POST['from'] ?? '', 'to' => $_POST['to'] ?? ''];
      $data['status'] = (string) ($_POST['status'] ?? 'unpaid');
      $data['pairs'] = [];
      $data['toko'] = $this->dToko[$this->userData['id_toko']];

      $valid = $this->validateRange($_POST['from'] ?? '', $_POST['to'] ?? '');
      if (is_array($valid)) {
         list($start, $end) = $valid;
         $data['pairs'] = $this->reportPairs($start, $end, $this->reportOptsFromPost());
      } else {
         $data['error'] = $valid;
      }

      $this->view(__CLASS__ . "/print", $data);
   }

   private function output_xlsx($filename, array $sheets)
   {
      $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
      $spreadsheet->removeSheetByIndex(0);
      $i = 0;
      foreach ($sheets as $s) {
         $ws = $spreadsheet->createSheet();
         $ws->setTitle($s['name'] ?? ('Sheet' . ($i + 1)));
         $ws->fromArray($s['rows'], null, 'A1', true);
         if (!empty($s['rows'][0])) {
            $ws->getStyle('A1:' . $ws->getHighestColumn() . '1')->getFont()->setBold(true);
         }
         $i++;
      }
      $spreadsheet->setActiveSheetIndex(0);

      // Bersihkan output liar (warning/notice/BOM) supaya header xlsx tidak gagal.
      while (ob_get_level() > 0) { ob_end_clean(); }
      header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
      header('Content-Disposition: attachment; filename="' . $filename . '"');
      header('Cache-Control: max-age=0');

      $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
      $writer->setPreCalculateFormulas(false);
      $writer->save('php://output');
      $spreadsheet->disconnectWorksheets();
      unset($spreadsheet, $writer);
      exit();
   }
}
