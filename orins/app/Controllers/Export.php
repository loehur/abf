<?php

class Export extends Controller
{
   public function __construct()
   {
      $this->session_cek();
      $this->dataBootstrap();
      if (!in_array($this->userData['user_tipe'], PV::PRIV[108])) {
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
         "title" => "Audit - Data Export"
      ]);
      $this->viewer();
   }

   public function viewer($parse = "")
   {
      $this->view($this->v_viewer, ["controller" => __CLASS__, "parse" => $parse]);
   }

   public function content($parse = "")
   {
      $this->view($this->v_content);
   }

   public function export()
   {
      list($date_from, $date_to, $periodLabel, $startTime, $endTime) = $this->getPeriodParams();
      $filename = strtoupper($this->dToko[$this->userData['id_toko']]['nama_toko']) . "-PRODUCTION-SALES-" . $periodLabel . ".xlsx";

      $where = "paket_group = '' AND insertTime BETWEEN '" . $startTime . "' AND '" . $endTime . "' AND ref <> '' AND id_toko = " . $this->userData['id_toko'];
      $data = $this->db(0)->get_where("order_data", $where);
      $tanggal = date("Y-m-d");

      $ref_data = $this->ensureRefDataComplete([], array_column($data, 'ref'));
      $dPelanggan = $this->loadByIds('pelanggan', 'id_pelanggan', array_column($data, 'id_pelanggan'), 'id_pelanggan, nama');
      $dKaryawan = $this->loadByIds('karyawan', 'id_karyawan', array_column($data, 'id_penerima'), 'id_karyawan, nama');
      $pj = $this->db(0)->get('pelanggan_jenis', 'id_pelanggan_jenis');
      $rows = [];
      $rows[] = array('TRX_ID', 'NO_REFERENSI', 'FP', 'TANGGAL', 'JENIS', 'PELANGGAN', 'MARK', 'KODE_BARANG', 'PRODUK', 'KODE_MYOB', 'DETAIL_BARANG', 'SERIAL_NUMBER', 'QTY', 'HARGA', 'DISKON', 'TOTAL', 'CS', 'AFF/STORE', 'STATUS', 'NOTE', 'EXPORTED');
      foreach ($data as $a) {
         $jumlah = $a['jumlah'];
         $ref = $a['ref'];
         $diskon = $a['diskon'];
         $jenis = strtoupper($pj[$a['id_pelanggan_jenis']]['pelanggan_jenis']);

         if (isset($dKaryawan[$a['id_penerima']]['nama'])) {
            $cs = strtoupper($dKaryawan[$a['id_penerima']]['nama']);
         } else {
            $cs = $a['id_penerima'];
         }

         $pelanggan = strtoupper($dPelanggan[$a['id_pelanggan']]['nama']);

         if ($a['id_afiliasi'] <> 0) {
            $afiliasi = strtoupper($this->dToko[$a['id_afiliasi']]['nama_toko']);
         } else {
            $afiliasi = "";
         }
         $note = strtoupper($a['cancel_reason']);


         if (!isset($tgl_order[$ref])) {
            $tgl_order[$ref] = substr($a['insertTime'], 0, 10);
         }

         $main_order = strtoupper($a['produk']);

         $order_status = $this->resolveExportStatus($ref, $a, $ref_data);

         $mark = $this->getMark($a['ref'], $ref_data);

         $detail_harga = @unserialize($a['detail_harga']);
         if ($detail_harga !== false) {
            $harga = 0;
            foreach ($detail_harga as $dh) {
               $cb = $dh['c_b'];
               $cb = str_replace(['-', '&', '#'], '', $cb);
               $ch = $dh['c_h'];
               $ch = str_replace(['-', '&', '#'], '', $ch);
               $nb = strtoupper($dh['n_v']);
               $harga = $dh['h'];
               // Diskon per baris dari detail: 'd' = diskon per unit, total diskon baris = d * jumlah
               $line_diskon = (isset($dh['d']) ? (int)$dh['d'] : 0) * $jumlah;
               $total = ($harga * $jumlah) - $line_diskon;
               $rows[] = array($a['id_order_data'], "R" . $ref, 'NO', $tgl_order[$ref], $jenis, $pelanggan, $mark, $cb, $main_order, '', $nb, '', $jumlah, $harga, $line_diskon, $total, $cs, $afiliasi, $order_status, $note, $tanggal);
            }
         } else {
            $detail_harga = unserialize($a['produk_detail']);
            $cb = $a['produk_code'];
            $harga = $a['harga'];
            $total = ($harga * $jumlah) - $diskon;
            $nb = "";
            foreach ($detail_harga as $dh) {
               $nb .= strtoupper($dh['detail_name']) . " ";
            }

            $nb = rtrim($nb);
            $rows[] = array($a['id_order_data'], "R" . $ref, 'NO', $tgl_order[$ref], $jenis, $pelanggan, $mark, $cb, $main_order, '', $nb, '', $jumlah, $harga, $diskon, $total, $cs, $afiliasi, $order_status, $note, $tanggal);
         }
      }
      $this->output_xlsx($filename, $rows);
   }

   public function export_pbarang()
   {
      list($date_from, $date_to, $periodLabel, $startTime, $endTime) = $this->getPeriodParams();
      $filename = strtoupper($this->dToko[$this->userData['id_toko']]['nama_toko']) . "-ITEM-SALES-" . $periodLabel . ".xlsx";

      $where = "paket_group = '' AND insertTime BETWEEN '" . $startTime . "' AND '" . $endTime . "' AND ref <> '' AND id_sumber = " . $this->userData['id_toko'] . " AND jenis = 2";
      $data = $this->db(0)->get_where("master_mutasi", $where);

      $dPelanggan = $this->loadByIds('pelanggan', 'id_pelanggan', array_column($data, 'id_target'), 'id_pelanggan, nama');
      $dBarang = $this->loadByIds('master_barang', 'id', array_column($data, 'id_barang'), 'id, product_name, brand, model, code, code_myob');
      $dKaryawan = $this->loadByIds('karyawan', 'id_karyawan', array_column($data, 'cs_id'), 'id_karyawan, nama');
      $pj = $this->db(0)->get('pelanggan_jenis', 'id_pelanggan_jenis');
      $ref_data = $this->ensureRefDataComplete([], array_column($data, 'ref'));
      $refPaymentSummary = $this->loadRefPaymentSummary(array_column($data, 'ref'));

      $tanggal = date("Y-m-d");

      $rows = [];
      $rows[] = array('TRX_ID', 'NO_REFERENSI', 'FP', 'TANGGAL', 'JENIS', 'PELANGGAN', 'MARK', 'KODE_BARANG', 'PRODUK', 'KODE_MYOB', 'DETAIL_BARANG', 'SERIAL_NUMBER', 'QTY', 'HARGA', 'DISKON', 'TOTAL', 'CS', 'AFF/STORE', 'STATUS', 'NOTE', 'EXPORTED');

      foreach ($data as $a) {
         $jumlah = $a['qty'];
         $ref = $a['ref'];
         $diskon = $a['diskon'] * $jumlah;
         $fp = $a['fp'] == 0 ? "NO" : "YA";
         $jenis = strtoupper($pj[$a['jenis_target']]['pelanggan_jenis']);
         $db = $dBarang[$a['id_barang']];
         $barang = strtoupper($db['product_name'] . $db['brand'] . " " . $db['model']);

         $order_status = $this->resolveMutasiStatStatus($a, $ref, $refPaymentSummary);

         if (isset($dKaryawan[$a['cs_id']]['nama'])) {
            $cs = strtoupper($dKaryawan[$a['cs_id']]['nama']);
         } else {
            $cs = $a['cs_id'];
         }

         $store = $a['sds'] == 1 ? "SDS" : $this->dToko[$this->userData['id_toko']]['inisial'];

         $pelanggan = strtoupper($dPelanggan[$a['id_target']]['nama']);

         if (!isset($tgl_order[$ref])) {
            $tgl_order[$ref] = substr($a['insertTime'], 0, 10);
         }

         $harga = $a['harga_jual'];
         $total = ($harga * $jumlah) - $diskon;
         $mark = $this->getMark($a['ref'], $ref_data);

         $rows[] = array($a['id'], "R" . $ref, $fp, $tgl_order[$ref], $jenis, $pelanggan, $mark, $db['code'], '', $db['code_myob'], $barang, $a['sn'], $jumlah, $harga, $diskon, $total, $cs, $store, $order_status, '', $tanggal);
      }
      $this->output_xlsx($filename, $rows);
   }

   public function export_paket()
   {
      // Clear any existing output buffer
      while (ob_get_level() > 0) {
         ob_end_clean();
      }
      ob_start();

      try {
         $this->model('Log')->write("export_paket started", "Export");

         list($date_from, $date_to, $periodLabel, $startTime, $endTime) = $this->getPeriodParams();
         $lineData = [];
         $filename = strtoupper($this->dToko[$this->userData['id_toko']]['nama_toko']) . "-BUNDLE-SALES-" . $periodLabel . ".xlsx";

         $tanggal = date("Y-m-d");

         $pj = $this->db(0)->get('pelanggan_jenis', 'id_pelanggan_jenis');
         $paket = $this->db(0)->get('paket_main', "id");

         $rows = [];
         $sumPaket = [];
         $tgl_order = [];
         $rows[] = array('TRX_ID', 'NO_REFERENSI', 'FP', 'TANGGAL', 'JENIS', 'PELANGGAN', 'MARK', 'KODE_BARANG', 'PRODUK', 'KODE_MYOB', 'DETAIL_BARANG', 'SERIAL_NUMBER', 'QTY', 'HARGA', 'DISKON', 'TOTAL', 'CS', 'AFF/STORE', 'STATUS', 'NOTE', 'EXPORTED');

         $where = "paket_group <> '' AND price_locker = 1 AND insertTime BETWEEN '" . $startTime . "' AND '" . $endTime . "' AND ref <> '' AND id_toko = " . $this->userData['id_toko'];
         $data = $this->db(0)->get_where("order_data", $where);
         $dPelanggan = $this->loadByIds('pelanggan', 'id_pelanggan', array_column($data, 'id_pelanggan'), 'id_pelanggan, nama');
         $dKaryawan = $this->loadByIds('karyawan', 'id_karyawan', array_column($data, 'id_penerima'), 'id_karyawan, nama');
         $ref_data = $this->ensureRefDataComplete([], array_column($data, 'ref'));

         foreach ($data as $a) {
            $jumlah = $a['jumlah'];
            $ref = $a['ref'];
            $diskon = $a['diskon'];
            $harga_paket = $a['harga_paket'];
            $paket_ref = $a['paket_ref'];
            $paket_group = $a['paket_group'];

            if (!isset($sumPaket[$paket_group])) {
               $sumPaket[$paket_group] = 0;
            }

            $nama_paket = isset($paket[$paket_ref]['nama']) ? $paket[$paket_ref]['nama'] : '';
            $jenis = isset($pj[$a['id_pelanggan_jenis']]['pelanggan_jenis']) ? strtoupper($pj[$a['id_pelanggan_jenis']]['pelanggan_jenis']) : '';

            if (isset($dKaryawan[$a['id_penerima']]['nama'])) {
               $cs = strtoupper($dKaryawan[$a['id_penerima']]['nama']);
            } else {
               $cs = $a['id_penerima'];
            }

            $pelanggan = isset($dPelanggan[$a['id_pelanggan']]['nama']) ? strtoupper($dPelanggan[$a['id_pelanggan']]['nama']) : '';

            if ($a['id_afiliasi'] <> 0 && isset($this->dToko[$a['id_afiliasi']]['nama_toko'])) {
               $afiliasi = strtoupper($this->dToko[$a['id_afiliasi']]['nama_toko']);
            } else {
               $afiliasi = "";
            }
            $note = strtoupper($a['cancel_reason'] ?? '');


            if (!isset($tgl_order[$ref])) {
               $tgl_order[$ref] = substr($a['insertTime'], 0, 10);
            }

            $order_status = $this->resolveExportStatus($ref, $a, $ref_data);

            $mark = $this->getMark($a['ref'], $ref_data);

            $lineData["1" . $a['id_order_data']] = array($a['id_order_data'], "R" . $ref, 0, $tgl_order[$ref], $jenis, $pelanggan, $mark, $paket_ref, 'PAKET', '', $nama_paket, $paket_group, $a['paket_qty'], $harga_paket, 0, $harga_paket * $a['paket_qty'], $cs, $afiliasi, $order_status, $note, $tanggal);
         }

         $where = "paket_group <> '' AND price_locker = 1 AND insertTime BETWEEN '" . $startTime . "' AND '" . $endTime . "' AND ref <> '' AND id_sumber = " . $this->userData['id_toko'] . " AND jenis = 2";
         $data2 = $this->db(0)->get_where("master_mutasi", $where);
         $dBarang = $this->loadByIds('master_barang', 'id', array_column($data2, 'id_barang'), 'id, product_name, brand, model, code, code_myob');
         $dPelanggan += $this->loadByIds('pelanggan', 'id_pelanggan', array_column($data2, 'id_target'), 'id_pelanggan, nama');
         $dKaryawan += $this->loadByIds('karyawan', 'id_karyawan', array_column($data2, 'cs_id'), 'id_karyawan, nama');
         $ref_data = $this->ensureRefDataComplete($ref_data, array_column($data2, 'ref'));
         $refPaymentSummary = $this->loadRefPaymentSummary(array_column($data2, 'ref'));

         foreach ($data2 as $a) {
            $jumlah = $a['paket_qty'];
            $ref = $a['ref'];
            $diskon = $a['diskon'] * $jumlah;
            $jenis = isset($pj[$a['jenis_target']]['pelanggan_jenis']) ? strtoupper($pj[$a['jenis_target']]['pelanggan_jenis']) : '';
            $db = isset($dBarang[$a['id_barang']]) ? $dBarang[$a['id_barang']] : [];
            $barang = isset($db['product_name']) ? strtoupper(($db['product_name'] ?? '') . ($db['brand'] ?? '') . " " . ($db['model'] ?? '')) : '';

            $paket_group = $a['paket_group'];
            $paket_ref = $a['paket_ref'];
            $nama_paket = isset($paket[$paket_ref]['nama']) ? $paket[$paket_ref]['nama'] : '';

            if (!isset($sumPaket[$paket_group])) {
               $sumPaket[$paket_group] = 0;
            }

            $order_status = $this->resolveMutasiStatStatus($a, $ref, $refPaymentSummary);

            if (isset($dKaryawan[$a['cs_id']]['nama'])) {
               $cs = strtoupper($dKaryawan[$a['cs_id']]['nama']);
            } else {
               $cs = $a['cs_id'];
            }

            $store = $a['sds'] == 1 ? "SDS" : (isset($this->dToko[$this->userData['id_toko']]['inisial']) ? $this->dToko[$this->userData['id_toko']]['inisial'] : '');

            $pelanggan = isset($dPelanggan[$a['id_target']]['nama']) ? strtoupper($dPelanggan[$a['id_target']]['nama']) : '';

            if (!isset($tgl_order[$ref])) {
               $tgl_order[$ref] = substr($a['insertTime'], 0, 10);
            }

            $harga = $a['harga_paket'];
            $total = ($harga * $jumlah) - $diskon;
            $harga_paket = $a['harga_paket'];
            $mark = $this->getMark($a['ref'], $ref_data);

            $sumPaket[$paket_group] += ($total + $harga_paket);
            //'TRX_ID', 'NO_REFERENSI', 'TANGGAL', 'JENIS', 'PELANGGAN', 'MARK', 'KODE_BARANG', 'PRODUK', 'PAKET', 'PAKET_REF', 'DETAIL_BARANG', 'SERIAL_NUMBER', 'QTY', 'SUBTOTAL', 'TOTAL', 'CS', 'AFF/STORE', 'STATUS', 'NOTE', 'EXPORTED'
            $lineData["2" . $a['id']] = array($a['id'], "R" . $ref, 0, $tgl_order[$ref], $jenis, $pelanggan, $mark, $db['code'] ?? '', 'PAKET', $db['code_myob'] ?? '', $nama_paket, $paket_group, $jumlah, $harga_paket, $diskon, $total, $cs, $store, $order_status, $a['note'] ?? '', $tanggal);
         }

         foreach ($lineData as $key => $ld) {
            $paket_group = $ld[9];
            $ld[14] = isset($sumPaket[$paket_group]) ? $sumPaket[$paket_group] : 0;
            $rows[] = $ld;
            if (isset($sumPaket[$paket_group])) {
               $sumPaket[$paket_group] = 0;
            }
         }

         // Check for any unexpected output before writing Excel
         $bufferedOutput = ob_get_contents();
         if (!empty($bufferedOutput)) {
            $this->model('Log')->write("UNEXPECTED OUTPUT BEFORE EXCEL: " . substr($bufferedOutput, 0, 500), "Export");
         }
         ob_end_clean();

         $this->model('Log')->write("export_paket finished, rows: " . count($rows), "Export");
         $this->output_xlsx($filename, $rows);

      } catch (Exception $e) {
         $this->model('Log')->write("export_paket ERROR: " . $e->getMessage() . " at line " . $e->getLine(), "Export");
         echo "Export Error: " . $e->getMessage();
         exit;
      }
   }

   private static $METODE_MUTASI = [1 => 'TUNAI', 2 => 'NON TUNAI', 3 => 'AFILIASI'];
   private static $STATUS_MUTASI = [0 => 'PENGECEKAN', 1 => 'SUKSES', 2 => 'GAGAL'];
   private static $CANCEL_STATUS = [0 => 'SUKSES', 1 => 'CANCEL'];
   private static $PETYCASH_STATUS = [0 => 'CHECKING', 1 => 'CONFIRMED', 2 => 'REJECTED'];

   public function export_p()
   {
      list($date_from, $date_to, $periodLabel, $startTime, $endTime) = $this->getPeriodParams();
      $filename = strtoupper($this->model('Arr')->get($this->dToko, "id_toko", "nama_toko", $this->userData['id_toko'])) . "-PAYMENT-" . $periodLabel . ".xlsx";

      $where = "insertTime BETWEEN '" . $startTime . "' AND '" . $endTime . "' AND jenis_transaksi = 1 AND id_toko = " . $this->userData['id_toko'];
      $data = $this->db(0)->get_where("kas", $where);
      $tanggal = date("Y-m-d");

      $ref_data = $this->ensureRefDataComplete([], array_column($data, 'ref_transaksi'));

      $pacc = $this->db(0)->get_where('payment_account', "id_toko = '" . $this->userData['id_toko'] . "' ORDER BY freq DESC", 'id');

      $rows = [];
      $rows[] = array('TRX_ID', 'NO_REFERENSI', 'TANGGAL', 'PELANGGAN', 'MARK', 'JUMLAH', 'METODE', 'PAYMENT_ACCOUNT', 'NOTE', 'STATUS', 'EXPORTED');
      foreach ($data as $a) {
         $payment_account = isset($pacc[$a['pa']]['payment_account']) ? strtoupper($pacc[$a['pa']]['payment_account']) . " " : "";
         $pelanggan = strtoupper($this->model('Arr')->get($this->dPelanggan, "id_pelanggan", "nama", $a['id_client']));
         $method = self::$METODE_MUTASI[$a['metode_mutasi']] ?? "";
         $st = self::$STATUS_MUTASI[$a['status_mutasi']] ?? "";
         $mark = $this->getMark($a['ref_transaksi'], $ref_data);

         $rows[] = array($a['id_kas'], "R" . $a['ref_transaksi'], substr($a['insertTime'], 0, 10), $pelanggan, $mark, $a['jumlah'], $method, $payment_account, strtoupper($a['note']), $st, $tanggal);
      }
      $this->output_xlsx($filename, $rows);
   }

   public function export_ed() //EXTRA DISKON
   {
      list($date_from, $date_to, $periodLabel, $startTime, $endTime) = $this->getPeriodParams();
      $filename = strtoupper($this->model('Arr')->get($this->dToko, "id_toko", "nama_toko", $this->userData['id_toko'])) . "-EXTRADISKON-" . $periodLabel . ".xlsx";

      $where = "insertTime BETWEEN '" . $startTime . "' AND '" . $endTime . "' AND id_toko = " . $this->userData['id_toko'];
      $data = $this->db(0)->get_where("xtra_diskon", $where);
      $tanggal = date("Y-m-d");

      $rows = [];
      $rows[] = array('TRX_ID', 'NO_REFERENSI', 'TANGGAL', 'JUMLAH', 'DISKON_NOTE', 'STATUS', 'STATUS_NOTE', 'EXPORTED');
      foreach ($data as $a) {
         $st = self::$CANCEL_STATUS[$a['cancel']] ?? 'UNDEFINED';
         $rows[] = array($a['id_diskon'], "R" . $a['ref_transaksi'], substr($a['insertTime'], 0, 10), $a['jumlah'], strtoupper($a['note']), $st, strtoupper($a['cancel_reason']), $tanggal);
      }
      $this->output_xlsx($filename, $rows);
   }

   public function export_sc() //surcharge
   {
      list($date_from, $date_to, $periodLabel, $startTime, $endTime) = $this->getPeriodParams();
      $filename = strtoupper($this->model('Arr')->get($this->dToko, "id_toko", "nama_toko", $this->userData['id_toko'])) . "-SURCHARGE-" . $periodLabel . ".xlsx";

      $where = "insertTime BETWEEN '" . $startTime . "' AND '" . $endTime . "' AND id_toko = " . $this->userData['id_toko'];
      $data = $this->db(0)->get_where("charge", $where);
      $tanggal = date("Y-m-d");

      $rows = [];
      $rows[] = array('TRX_ID', 'NO_REFERENSI', 'TANGGAL', 'JUMLAH', 'CHARGE_NOTE', 'STATUS', 'STATUS_NOTE', 'EXPORTED');
      foreach ($data as $a) {
         $st = self::$CANCEL_STATUS[$a['cancel']] ?? 'UNDEFINED';
         $rows[] = array($a['id_diskon'], "R" . $a['ref_transaksi'], substr($a['insertTime'], 0, 10), $a['jumlah'], strtoupper($a['note']), $st, strtoupper($a['cancel_reason']), $tanggal);
      }
      $this->output_xlsx($filename, $rows);
   }

   public function export_pc() //PETYCASH
   {
      list($date_from, $date_to, $periodLabel, $startTime, $endTime) = $this->getPeriodParams();
      $filename = strtoupper($this->dToko[$this->userData['id_toko']]["nama_toko"]) . "-PETTYCASH-" . $periodLabel . ".xlsx";

      $pj = $this->db(0)->get('pengeluaran_jenis', 'id');
      $where = "id_sumber = " . $this->userData['id_toko'] . " AND tipe = 2 AND insertTime BETWEEN '" . $startTime . "' AND '" . $endTime . "'";
      $data = $this->db(0)->get_where("kas_kecil", $where);
      $tanggal = date("Y-m-d");

      $rows = [];
      $rows[] = array('TRX_ID', 'INSERT_DATE', 'TRX_DATE', 'JENIS', 'KETERANGAN', 'JUMLAH', 'STATUS', 'EXPORTED');
      foreach ($data as $a) {
         $jenis = $pj[$a['id_target']]['nama'] ?? $a['id_target'];
         $st = self::$PETYCASH_STATUS[$a['st']] ?? 'UNDEFINED';
         $rows[] = array($a['id'], substr($a['insertTime'], 0, 10), $a['tanggal'], strtoupper($jenis), strtoupper($a['note']), $a['jumlah'], $st, $tanggal);
      }
      $this->output_xlsx($filename, $rows);
   }

   private function getPeriod()
   {
      $df = isset($_POST['date_from']) ? $_POST['date_from'] : '';
      $dt = isset($_POST['date_to']) ? $_POST['date_to'] : '';
      if ($df == '' || $dt == '') {
         echo "Periode tidak lengkap";
         exit();
      }
      $tsf = strtotime($df);
      $tst = strtotime($dt);
      if ($tsf === false || $tst === false) {
         echo "Format tanggal tidak valid";
         exit();
      }
      if ($tsf > $tst) {
         echo "Tanggal From melewati Date To";
         exit();
      }
      $days = (int) round(($tst - $tsf) / 86400) + 1;
      if ($days > 31) {
         echo "Maksimal periode 1 bulan (31 hari)";
         exit();
      }
      return [$df, $dt];
   }

   /** Returns [date_from, date_to, periodLabel, startTime, endTime] */
   private function getPeriodParams()
   {
      @ini_set('memory_limit', '512M');
      @set_time_limit(180);
      list($date_from, $date_to) = $this->getPeriod();
      return [
         $date_from,
         $date_to,
         $date_from . "_to_" . $date_to,
         $date_from . " 00:00:00",
         $date_to . " 23:59:59"
      ];
   }

   /** Batch-fetch missing refs to avoid N+1 queries. Returns merged ref_data. */
   private function ensureRefDataComplete(array $ref_data, array $refsFromData)
   {
      $missingRefs = array_diff(array_unique(array_filter($refsFromData)), array_keys($ref_data));
      if (empty($missingRefs)) {
         return $ref_data;
      }
      $where = "ref IN (" . $this->refListSql($missingRefs) . ")";
      $extra = $this->db(0)->get_cols_where('ref', 'ref, mark, tuntas, tuntas_date', $where, 1, 'ref');
      return $ref_data + $this->queryRows($extra);
   }

   /** Load only the rows whose IDs appear in the export data. */
   private function loadByIds(string $table, string $idCol, array $ids, string $cols = '*'): array
   {
      $list = $this->refListSql($ids);
      if ($list === '') {
         return [];
      }
      return $this->queryRows($this->db(0)->get_cols_where($table, $cols, "$idCol IN ($list)", 1, $idCol));
   }

   private function queryRows($result): array
   {
      if (!is_array($result) || isset($result['error']) || isset($result['errno'])) {
         return [];
      }
      return $result;
   }

   private function isRefTuntas($ref, array $row, array $ref_data): bool
   {
      if ((int)($row['tuntas'] ?? 0) === 1) {
         return true;
      }

      $refKey = (string)$ref;
      if (isset($ref_data[$refKey]) && (int)($ref_data[$refKey]['tuntas'] ?? 0) === 1) {
         return true;
      }
      if (isset($ref_data[$ref]) && (int)($ref_data[$ref]['tuntas'] ?? 0) === 1) {
         return true;
      }

      return false;
   }

   private function tuntasDate($ref, array $row, array $ref_data): string
   {
      $refKey = (string)$ref;
      if (!empty($ref_data[$refKey]['tuntas_date'])) {
         return substr($ref_data[$refKey]['tuntas_date'], 0, 10);
      }
      if (!empty($ref_data[$ref]['tuntas_date'])) {
         return substr($ref_data[$ref]['tuntas_date'], 0, 10);
      }
      if (!empty($row['tuntas_date'])) {
         return substr($row['tuntas_date'], 0, 10);
      }
      return '';
   }

   private function emptyRefPaymentSummary(): array
   {
      return ['bill' => 0, 'paid' => 0, 'last_pay' => ''];
   }

   private function initRefPaymentSummary(array $refs): array
   {
      $summary = [];
      foreach (array_unique(array_filter($refs)) as $ref) {
         $summary[(string)$ref] = $this->emptyRefPaymentSummary();
      }
      return $summary;
   }

   private function refListSql(array $refs): string
   {
      $refs = array_unique(array_filter($refs));
      if (empty($refs)) {
         return '';
      }
      return implode(',', array_map(function ($r) {
         return "'" . addslashes((string) $r) . "'";
      }, $refs));
   }

   private function refPaymentSummaryEntry(array $summary, $ref): array
   {
      $refKey = (string)$ref;
      if (!isset($summary[$refKey])) {
         $summary[$refKey] = $this->emptyRefPaymentSummary();
      }
      return $summary;
   }

   private function applyPaidAmount(array $summary, $ref, int $amount, string $insertTime = ''): array
   {
      $summary = $this->refPaymentSummaryEntry($summary, $ref);
      $refKey = (string)$ref;
      $summary[$refKey]['paid'] += $amount;
      if ($insertTime !== '') {
         $payDate = substr($insertTime, 0, 10);
         if ($summary[$refKey]['last_pay'] === '' || $payDate > $summary[$refKey]['last_pay']) {
            $summary[$refKey]['last_pay'] = $payDate;
         }
      }
      return $summary;
   }

   /** Tagihan + total bayar (kas + xtra_diskon) per ref, untuk status export barang. */
   private function loadRefPaymentSummary(array $refs): array
   {
      $summary = $this->initRefPaymentSummary($refs);
      $refList = $this->refListSql($refs);
      if ($refList === '') {
         return $summary;
      }

      $charges = $this->queryRows($this->db(0)->get_cols_where(
         'charge',
         'ref_transaksi, SUM(jumlah) as jumlah',
         "ref_transaksi IN (" . $refList . ") AND cancel = 0 GROUP BY ref_transaksi",
         1,
         'ref_transaksi'
      ));
      foreach ($charges as $ref => $row) {
         $summary = $this->refPaymentSummaryEntry($summary, $ref);
         $summary[(string)$ref]['bill'] += (int)($row['jumlah'] ?? 0);
      }

      $orders = $this->queryRows($this->db(0)->get_cols_where(
         'order_data',
         'ref, SUM((harga * jumlah + harga_paket) - diskon) as jumlah',
         "ref IN (" . $refList . ") AND cancel = 0 AND stok = 0 GROUP BY ref",
         1,
         'ref'
      ));
      foreach ($orders as $ref => $row) {
         $summary = $this->refPaymentSummaryEntry($summary, $ref);
         $summary[(string)$ref]['bill'] += (int)($row['jumlah'] ?? 0);
      }

      $mutasi = $this->queryRows($this->db(0)->get_cols_where(
         'master_mutasi',
         'ref, SUM((qty * harga_jual + harga_paket) - (diskon * qty)) as jumlah',
         "ref IN (" . $refList . ") AND stat <> 2 GROUP BY ref",
         1,
         'ref'
      ));
      foreach ($mutasi as $ref => $row) {
         $summary = $this->refPaymentSummaryEntry($summary, $ref);
         $summary[(string)$ref]['bill'] += (int)($row['jumlah'] ?? 0);
      }

      $kasRows = $this->queryRows($this->db(0)->get_cols_where(
         'kas',
         'ref_transaksi, SUM(jumlah) as jumlah, MAX(insertTime) as last_pay',
         "ref_transaksi IN (" . $refList . ") AND status_mutasi <> 2 GROUP BY ref_transaksi",
         1,
         'ref_transaksi'
      ));
      foreach ($kasRows as $ref => $row) {
         $summary = $this->applyPaidAmount(
            $summary,
            $ref,
            (int)($row['jumlah'] ?? 0),
            $row['last_pay'] ?? ''
         );
      }

      $diskonRows = $this->queryRows($this->db(0)->get_cols_where(
         'xtra_diskon',
         'ref_transaksi, SUM(jumlah) as jumlah, MAX(insertTime) as last_pay',
         "ref_transaksi IN (" . $refList . ") AND cancel = 0 GROUP BY ref_transaksi",
         1,
         'ref_transaksi'
      ));
      foreach ($diskonRows as $ref => $row) {
         $summary = $this->applyPaidAmount(
            $summary,
            $ref,
            (int)($row['jumlah'] ?? 0),
            $row['last_pay'] ?? ''
         );
      }

      return $summary;
   }

   private function resolveMutasiStatStatus(array $row, $ref, array $refPaymentSummary): string
   {
      if ((int)($row['stat'] ?? -1) === 2) {
         return 'BATAL';
      }

      $refKey = (string)$ref;
      $sum = $refPaymentSummary[$refKey] ?? $refPaymentSummary[$ref] ?? $this->emptyRefPaymentSummary();
      $bill = (int)($sum['bill'] ?? 0);
      $paid = (int)($sum['paid'] ?? 0);

      if ($paid >= $bill) {
         $payDate = $sum['last_pay'] ?? '';
         return $payDate !== '' ? 'LUNAS ' . $payDate : 'LUNAS';
      }

      return 'PIUTANG';
   }

   private function resolveExportStatus($ref, array $row, array $ref_data): string
   {
      if (isset($row['cancel']) && (int)$row['cancel'] === 1) {
         return 'BATAL';
      }

      if ($this->isRefTuntas($ref, $row, $ref_data)) {
         return 'LUNAS ' . $this->tuntasDate($ref, $row, $ref_data);
      }

      if (isset($row['id_ambil'])) {
         return (int)$row['id_ambil'] === 0 ? 'AKTIF' : 'PIUTANG';
      }

      return 'PIUTANG';
   }

   private function getMark($ref, array $ref_data)
   {
      return isset($ref_data[$ref]['mark']) ? strtoupper($ref_data[$ref]['mark']) : '';
   }

   private function output_xlsx($filename, $rows, $sheetName = 'Sheet1')
   {
      if (!empty($rows[0])) {
         $codeColumns = [];
         $idColumns = [];
         $snColumns = [];
         $detailColumns = [];
         foreach ($rows[0] as $i => $header) {
            $headerUpper = strtoupper((string) $header);
            if (strpos($headerUpper, 'KODE') !== false || strpos($headerUpper, 'CODE') !== false) {
               $codeColumns[$i] = true;
            }
            if (strpos($headerUpper, 'SERIAL') !== false) {
               $snColumns[$i] = true;
            }
            if (strpos($headerUpper, 'TRX_ID') !== false || strpos($headerUpper, 'NO_REF') !== false) {
               $idColumns[$i] = true;
            }
            if (strpos($headerUpper, 'DETAIL_BARANG') !== false) {
               $detailColumns[$i] = true;
            }
         }

         $rowCount = count($rows);
         for ($r = 1; $r < $rowCount; $r++) {
            foreach ($rows[$r] as $c => $val) {
               if (isset($codeColumns[$c]) && is_numeric($val) && $val !== '') {
                  $rows[$r][$c] = 'C' . $val;
               } elseif (isset($snColumns[$c]) && $val !== '' && $val !== null) {
                  $rows[$r][$c] = 'SN' . $val;
               } elseif (isset($idColumns[$c]) && is_numeric($val) && $val !== '') {
                  $rows[$r][$c] = 'T' . $val;
               } elseif (isset($detailColumns[$c]) && $val !== '' && $val !== null && preg_match('/^\d/', (string) $val)) {
                  $rows[$r][$c] = 'G' . $val;
               } elseif (is_numeric($val) && $val !== '') {
                  $rows[$r][$c] = strpos((string) $val, '.') !== false ? (float) $val : (int) $val;
               }
            }
         }
      }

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
      unset($spreadsheet, $writer, $rows);
      exit();
   }
}


