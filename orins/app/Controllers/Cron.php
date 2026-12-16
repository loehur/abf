<?php

class Cron extends Controller
{
   private const CEK_TUNTAS_BATCH = 200;

   public function unser()
   {
      $data = unserialize('a:5:{i:0;a:7:{s:3:"c_h";s:10:"#500-#163-";s:3:"c_b";s:12:"#500&-#163&-";s:3:"n_b";s:17:"100CM X 60CM LPS ";s:3:"n_v";s:17:"100CM X 60CM LPS ";s:1:"g";s:7:"#1-#27-";s:1:"h";i:0;s:1:"d";i:0;}i:1;a:7:{s:3:"c_h";s:9:"#500-#51-";s:3:"c_b";s:11:"#500&-#51&-";s:3:"n_b";s:20:"100CM X 60CM LIQUID ";s:3:"n_v";s:20:"100CM X 60CM LIQUID ";s:1:"g";s:6:"#1-#7-";s:1:"h";i:0;s:1:"d";i:0;}i:2;a:7:{s:3:"c_h";s:9:"#500-#63-";s:3:"c_b";s:13:"#500&-#63&34-";s:3:"n_b";s:20:"100CM X 60CM 101050 ";s:3:"n_v";s:22:"100CM X 60CM 101050-c ";s:1:"g";s:6:"#1-#5-";s:1:"h";i:0;s:1:"d";i:0;}i:3;a:7:{s:3:"c_h";s:10:"#500-#377-";s:3:"c_b";s:15:"#500&-#377&150-";s:3:"n_b";s:20:"100CM X 60CM 101060 ";s:3:"n_v";s:22:"100CM X 60CM 101060-w ";s:1:"g";s:6:"#1-#6-";s:1:"h";i:0;s:1:"d";i:0;}i:4;a:7:{s:3:"c_h";s:9:"#500-#56-";s:3:"c_b";s:11:"#500&-#56&-";s:3:"n_b";s:17:"100CM X 60CM 6MM ";s:3:"n_v";s:17:"100CM X 60CM 6MM ";s:1:"g";s:7:"#1-#10-";s:1:"h";i:0;s:1:"d";i:0;}}');
      echo "<pre>";
      print_r($data);
      echo "</pre>";
   }

   function insertRef($year)
   {
      $data['order'] = $this->db(0)->get_where('order_data', "insertTime LIKE '" . $year . "%'", 'ref', 1);
      $data['mutasi'] = $this->db(0)->get_where('master_mutasi', "insertTime LIKE '" . $year . "%'", 'ref', 1);

      $ref1 = array_keys($data['order']);
      $ref2 = array_keys($data['mutasi']);
      $refs = array_unique(array_merge($ref1, $ref2));
      $cols = 'ref';

      foreach ($refs as $r) {
         $vals = $r;
         $do = $this->db(0)->insertCols('ref', $cols, $vals);
         if ($do['errno'] <> 0) {
            continue;
         }
      }
   }

   function update_idbarang()
   {
      $barang = $this->db(0)->get('master_barang', "code");
      $mutasi = $this->db(0)->get_where('master_mutasi', 'id_barang = 0');
      foreach ($mutasi as $r) {
         $up = $this->db(0)->update('master_mutasi', "id_barang = '" . $barang[$r['kode_barang']]['id'] . "'", "id = " . $r['id']);
         if ($up['errno'] <> 0) {
            echo $up['error'];
            exit();
         }
      }
   }

   function cek_input_ref()
   {
      $cek = $this->db(0)->get_where("master_input", "cek = 0");
      foreach ($cek as $c) {
         $hitung = $this->db(0)->count_where("master_mutasi", "ref = '" . $c['id'] . "'");
         if ($hitung == 0) {
            $this->db(0)->delete_where("master_input", "id = '" . $c['id'] . "' AND cek = 0");
         }
      }
   }

   private function sync_tuntas_children_for_ref($ref, $date)
   {
      $ref = addslashes($ref);
      $date = addslashes($date);
      $set = "tuntas = 1, tuntas_date = '" . $date . "'";
      $where = "ref = '" . $ref . "' AND tuntas = 0";

      $upOrder = $this->db(0)->update('order_data', $set, $where);
      if ($upOrder['errno'] <> 0) {
         return $upOrder;
      }

      return $this->db(0)->update('master_mutasi', $set, $where);
   }

   private function sync_tuntas_children_from_ref($batchLimit = 200)
   {
      $batchLimit = max(1, (int)$batchLimit);
      $today = date('Y-m-d');
      $dateExpr = "IF(r.tuntas_date IS NOT NULL AND r.tuntas_date <> '' AND r.tuntas_date <> '0000-00-00', r.tuntas_date, '" . $today . "')";
      // Samakan collation saat bandingkan kolom `ref` antar tabel (hindari Illegal mix of collations)
      $pendingWhereMutasi = "tuntas = 0 AND `ref` <> '' AND CONVERT(`ref` USING utf8mb4) COLLATE utf8mb4_unicode_ci IN (SELECT CONVERT(`ref` USING utf8mb4) COLLATE utf8mb4_unicode_ci FROM `ref` WHERE tuntas = 1)";
      $pendingWhereOrder = "tuntas = 0 AND `ref` <> '' AND CONVERT(`ref` USING utf8mb4) COLLATE utf8mb4_unicode_ci IN (SELECT CONVERT(`ref` USING utf8mb4) COLLATE utf8mb4_unicode_ci FROM `ref` WHERE tuntas = 1)";

      $pendingMutasiRaw = $this->db(0)->count_where('master_mutasi', $pendingWhereMutasi);
      $pendingOrderRaw = $this->db(0)->count_where('order_data', $pendingWhereOrder);

      if (is_array($pendingMutasiRaw)) {
         echo "Gagal hitung pending mutasi: " . ($pendingMutasiRaw['info'] ?? 'unknown') . "\n";
         $pendingMutasi = 0;
      } else {
         $pendingMutasi = (int) $pendingMutasiRaw;
      }

      if (is_array($pendingOrderRaw)) {
         echo "Gagal hitung pending order: " . ($pendingOrderRaw['info'] ?? 'unknown') . "\n";
         $pendingOrder = 0;
      } else {
         $pendingOrder = (int) $pendingOrderRaw;
      }

      if ($pendingMutasi === 0 && $pendingOrder === 0) {
         echo "0 baris disinkronkan (ref tuntas vs detail)\n";
         return 0;
      }

      $syncMutasi = min($pendingMutasi, $batchLimit);
      $syncOrder = min($pendingOrder, $batchLimit);

      $sqlMutasi = "UPDATE `master_mutasi` mm
         INNER JOIN `ref` r ON CONVERT(r.`ref` USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(mm.`ref` USING utf8mb4) COLLATE utf8mb4_unicode_ci
         SET mm.tuntas = 1, mm.tuntas_date = " . $dateExpr . "
         WHERE r.tuntas = 1 AND mm.tuntas = 0 AND mm.`ref` <> ''
         LIMIT " . $batchLimit;

      $sqlOrder = "UPDATE `order_data` od
         INNER JOIN `ref` r ON CONVERT(r.`ref` USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(od.`ref` USING utf8mb4) COLLATE utf8mb4_unicode_ci
         SET od.tuntas = 1, od.tuntas_date = " . $dateExpr . "
         WHERE r.tuntas = 1 AND od.tuntas = 0
         LIMIT " . $batchLimit;

      if ($pendingOrder > 0 && !$this->db(0)->query($sqlOrder)) {
         echo "Gagal sinkron order_data dari ref tuntas: " . $this->db(0)->lastError() . "\n";
      }

      if ($pendingMutasi > 0 && !$this->db(0)->query($sqlMutasi)) {
         echo "Gagal sinkron master_mutasi dari ref tuntas: " . $this->db(0)->lastError() . "\n";
      }

      $total = $syncMutasi + $syncOrder;
      echo $total . " baris disinkronkan (ref tuntas -> order_data/master_mutasi, max " . $batchLimit . " per tabel)\n";

      return $total;
   }

   function run_cek_tuntas()
   {
      $batchLimit = self::CEK_TUNTAS_BATCH;
      $this->sync_tuntas_children_from_ref($batchLimit);

      $today = date("Y-m-d");
      $order = "CASE WHEN tuntas_date IS NULL OR tuntas_date = '' OR tuntas_date = '0000-00-00' THEN 0 ELSE 1 END ASC, tuntas_date ASC, ref ASC LIMIT " . $batchLimit;
      $refRows = $this->db(0)->get_where_order('ref', 'tuntas = 0', $order);
      $refs = [];
      $failedRefs = [];
      $successCount = 0;
      $alreadyCount = 0;

      if (is_array($refRows)) {
         foreach ($refRows as $row) {
            if (isset($row['ref']) && $row['ref'] !== '') {
               $refs[] = $row['ref'];
            }
         }
      }

      $checked = count($refs);

      if ($checked === 0) {
         echo "0 ref dicek\n";
         return;
      }

      echo $checked . " ref dicek (max " . $batchLimit . " per eksekusi)\n";
      foreach ($refs as $r) {
         $res = $this->cek_tuntas($r, false, true);
         if (is_array($res) && (int)($res['ok'] ?? 0) === 1) {
            if (!empty($res['already'])) {
               $alreadyCount++;
            } else {
               $successCount++;
            }
         } else {
            $failedRefs[] = $r;
         }
      }

      if (count($failedRefs) > 0) {
         $failedList = "";
         foreach ($failedRefs as $r) {
            $failedList .= "'" . addslashes($r) . "',";
         }
         $failedList = rtrim($failedList, ',');
         $whereFailed = "tuntas = 0 AND ref IN (" . $failedList . ")";
         $setFailed = "tuntas_date = '" . $today . "'";
         $upFailed = $this->db(0)->update("ref", $setFailed, $whereFailed);
         if ($upFailed['errno'] <> 0) {
            echo $upFailed['error'] . "\n";
         }
      }

      echo $successCount . " ORDER TUNTAS dari " . $checked . " ref dicek";
      if ($alreadyCount > 0) {
         echo " (" . $alreadyCount . " ref sudah sinkron)";
      }
      if (count($failedRefs) > 0) {
         echo " | " . count($failedRefs) . " ref belum lolos, dipindah ke belakang antrean";
      }
      echo "\n";
   }

   /**
    * Bill order_data — sama rumus Data_Operasi UI / analisa / refFinance.
    * @return array{bill:int, diskon:int}
    */
   private function billOrderLine(array $do)
   {
      $paketQty = isset($do['paket_qty']) && (int)$do['paket_qty'] > 0 ? (int)$do['paket_qty'] : 1;
      $line = ((int)$do['harga'] * (int)$do['jumlah']) + ((int)$do['harga_paket'] * $paketQty);
      $akumDiskonUnit = 0;
      $listDetail = @unserialize($do['detail_harga'] ?? '');
      if (is_array($listDetail)) {
         foreach ($listDetail as $ld) {
            $akumDiskonUnit += isset($ld['d']) ? (int)$ld['d'] : 0;
         }
      }
      $diskon = $akumDiskonUnit * (int)$do['jumlah'];
      return ['bill' => $line - $diskon, 'diskon' => $diskon];
   }

   /**
    * Bill master_mutasi — sama rumus Data_Operasi UI.
    */
   private function billMutasiLine(array $dm)
   {
      $paketQty = isset($dm['paket_qty']) && (int)$dm['paket_qty'] > 0 ? (int)$dm['paket_qty'] : 1;
      $qty = (int)$dm['qty'];
      $diskon = (int)$dm['diskon'] * $qty;
      $bill = (($qty * (int)$dm['harga_jual']) + ((int)$dm['harga_paket'] * $paketQty)) - $diskon;
      return ['bill' => $bill, 'diskon' => $diskon];
   }

   public function cek_tuntas($ref = "", $print = false, $returnMode = false)
   {
      $where_ref = "ref = '" . $ref . "'";
      $cek = $this->db(0)->get_where_row('ref', $where_ref, 'ref');

      if (!isset($cek['ref'])) {
         if ($print) echo "Ref not found in DB.<br>";
         if ($returnMode) {
            return ['ok' => 0, 'error' => 'Ref not found'];
         }
         exit();
      }

      $ref = $cek['ref'];
      $tuntas_date = date("Y-m-d");

      if ((int)$cek['tuntas'] === 1) {
         $syncDate = !empty($cek['tuntas_date']) && $cek['tuntas_date'] !== '0000-00-00'
            ? $cek['tuntas_date']
            : $tuntas_date;
         $sync = $this->sync_tuntas_children_for_ref($ref, $syncDate);
         if ($sync['errno'] <> 0 && $print) {
            echo "Sync detail gagal: " . $sync['error'] . "<br>";
         }
         if (!$print) {
            if ($returnMode) {
               return ['ok' => 1, 'already' => 1, 'message' => 'Sudah tuntas'];
            }
            exit();
         }
      }

      // Data Gathering
      $where = "ref = '" . $ref . "'";
      $data['order'] = $this->db(0)->get_where('order_data', $where);
      $data['mutasi'] = $this->db(0)->get_where('master_mutasi', $where);
      
      $where_kas = "jenis_transaksi = 1 AND ref_transaksi = '" . $ref . "' AND status_mutasi = 1";
      $data['kas'] = $this->db(0)->get_where('kas', $where_kas);

      $where_kasKecil = "ref = '" . $ref . "' AND tipe = 0";
      $data['kas_kecil'] = $this->db(0)->get_where('kas_kecil', $where_kasKecil);
      
      $where_diskon = "ref_transaksi = '" . $ref . "' AND cancel = 0";
      $data['diskon'] = $this->db(0)->get_where('xtra_diskon', $where_diskon);

      $where_charge = "ref_transaksi = '" . $ref . "' AND cancel = 0";
      $data['charge'] = $this->db(0)->get_where('charge', $where_charge);

      // Calculations
      // Satu ref bisa punya lebih dari satu baris charge setelah transfer item,
      // jadi jumlahkan semua charge aktif (bukan hanya baris pertama).
      $charge = 0;
      if (is_array($data['charge'])) {
         foreach ($data['charge'] as $ch) {
            if ((int) ($ch['cancel'] ?? 0) === 0) {
               $charge += (int) ($ch['jumlah'] ?? 0);
            }
         }
      }
      $bill = $charge;
      $verify_payment = 0;
      
      $tuntas_status_db = false;
      $db_tuntas_date = "";

      $stok = false;
      $ada_diskon = false;
      $ambil_all = true;
      $verify_kas_kecil = true;
      $cancel_count = 0;

      // Verify Kas Kecil
      if (count($data['kas_kecil']) > 0) {
         foreach ($data['kas_kecil'] as $kk) {
            if ($kk['st'] <> 1) {
               $verify_kas_kecil = false;
            }
         }
      }

      // Verify Payment (Kas)
      if (count($data['kas']) > 0) {
         foreach ($data['kas'] as $dk) {
            if ($dk['metode_mutasi'] == 1 && $dk['status_mutasi'] == 1 && $dk['status_setoran'] == 1) {
               $verify_payment += $dk['jumlah'];
            }
            if (($dk['metode_mutasi'] == 2 || $dk['metode_mutasi'] == 3 || $dk['metode_mutasi'] == 4) && $dk['status_mutasi'] == 1) {
               $verify_payment += $dk['jumlah'];
            }
         }
      }

      // Verify Payment (Diskon)
      if (count($data['diskon']) > 0) {
         foreach ($data['diskon'] as $ds) {
            if ($ds['cancel'] == 0) {
               $verify_payment += $ds['jumlah'];
            }
         }
      }

      // Process Orders
      $bertahapOk = true;
      $bertahapReason = '';
      $orderIdsCron = [];
      if (count($data['order']) > 0) {
         foreach ($data['order'] as $do) {
            if (isset($do['id_order_data'])) {
               $orderIdsCron[] = (int) $do['id_order_data'];
            }
         }
      }
      $stagesByOrder = [];
      $orderIdsCron = array_values(array_unique(array_filter($orderIdsCron)));
      if (count($orderIdsCron) > 0) {
         $btRows = $this->db(0)->get_where('spk_bertahap', 'id_order_data IN (' . implode(',', $orderIdsCron) . ')');
         $stagesByOrder = $this->model('SpkBertahap')->groupByOrderId($btRows);
      }

      if (count($data['order']) > 0) {
         foreach ($data['order'] as $do) {
            if ($do['tuntas'] == 1) {
               $tuntas_status_db = true;
               $db_tuntas_date = $do['tuntas_date'];
            }

            if ($do['stok'] == 1) $stok = true;

            $cancel = $do['cancel'];

            if ($cancel == 0 && $do['stok'] == 0) {
               $line = $this->billOrderLine($do);
               $bill += $line['bill'];
               if ($line['diskon'] > 0) $ada_diskon = true;
            }

            if ($cancel == 1) {
               $cancel_count += 1;
            }

            $id_ambil = $do['id_ambil'];
            $divisi_arr = unserialize($do['spk_dvs']);
            $countSPK = count($divisi_arr);
            if ($id_ambil == 0 && $cancel == 0 && $countSPK > 0) {
               $ambil_all = false;
            }

            $oid = (int) ($do['id_order_data'] ?? 0);
            if ($cancel == 0 && $oid > 0 && isset($stagesByOrder[$oid]) && count($stagesByOrder[$oid]) > 0) {
               $sumTahap = $this->model('SpkBertahap')->sumQty($stagesByOrder[$oid]);
               if ($sumTahap < (int) $do['jumlah']) {
                  $bertahapOk = false;
                  $bertahapReason = 'SPK Bertahap belum full qty induk (#' . $oid . ': ' . $sumTahap . '/' . (int) $do['jumlah'] . ')';
               }
            }
         }
      }

      // Process Mutasi
      if (count($data['mutasi']) > 0) {
         foreach ($data['mutasi'] as $dm) {
            if ($dm['tuntas'] == 1) {
               $tuntas_status_db = true;
               $db_tuntas_date = $dm['tuntas_date'];
            }

            $cancel_barang = $dm['stat'];

            if ($cancel_barang <> 2) {
               $line = $this->billMutasiLine($dm);
               $bill += $line['bill'];
               if ($line['diskon'] > 0) $ada_diskon = true;
            } else {
               $cancel_count += 1;
            }
         }
      }

      $order_count = count($data['mutasi']) + count($data['order']);
      
      // Determine Output Status
      $ready_to_tuntas = false;
      $reason = "";

      if ($verify_payment == $bill && $ambil_all == true && $verify_kas_kecil == true && $bertahapOk) {
         if ($bill > 0 && $verify_payment > 0) {
            $ready_to_tuntas = true;
            $reason = "Normal Payment Matched";
         } else {
            if ($stok == true || $ada_diskon == true) {
               $ready_to_tuntas = true;
               $reason = "Zero Bill (Stok/Diskon)";
            } elseif ($order_count == $cancel_count) {
               $ready_to_tuntas = true;
               $reason = "All Cancelled";
            } else {
               $reason = "Zero Bill but not qualified";
            }
         }
      } else {
         if (!$bertahapOk) {
            $reason = $bertahapReason;
         } else {
            $reason = "Criteria Not Met (Payment: " . ($verify_payment == $bill ? 'OK' : 'Diff') . ", Ambil: " . ($ambil_all ? 'OK' : 'No') . ", KasKecil: " . ($verify_kas_kecil ? 'OK' : 'No') . ")";
         }
      }

      // Actions
      if (!$print) {
         if ($tuntas_status_db) {
            $syncDate = !empty($db_tuntas_date) && $db_tuntas_date !== '0000-00-00'
               ? $db_tuntas_date
               : $tuntas_date;
            $this->sync_tuntas_children_for_ref($ref, $syncDate);
            $this->update_ref($ref, $syncDate);
            if ($returnMode) {
               return ['ok' => 1, 'message' => 'Synced dari item tuntas'];
            }
            exit();
         }
         if ($ready_to_tuntas) {
            $this->clearTuntas($ref);
            if ($returnMode) {
               return ['ok' => 1, 'message' => 'Nota dituntaskan', 'reason' => $reason];
            }
         } elseif ($returnMode) {
            return [
               'ok' => 0,
               'error' => $reason,
               'ready' => false,
               'bill' => (int)$bill,
               'verify_payment' => (int)$verify_payment,
            ];
         }
      } else {
         // Echo Robust Info
         echo "<h3>Cek Tuntas Debug Info</h3>";
         echo "<table border='1' cellpadding='5' cellspacing='0' style='border-collapse: collapse; width: 50%;'>";
         echo "<tr><th colspan='2'>Main Status</th></tr>";
         echo "<tr><td>REF ID</td><td>" . $ref . "</td></tr>";
         echo "<tr><td>Tuntas Induk DB</td><td>" . $cek['tuntas'] . "</td></tr>";
         echo "<tr><td>Tuntas Items DB</td><td>" . ($tuntas_status_db ? 'Yes (' . $db_tuntas_date . ')' : 'No') . "</td></tr>";
         echo "<tr><td><strong>Decision</strong></td><td><strong>" . ($ready_to_tuntas ? "READY TO TUNTAS" : "NOT READY") . "</strong></td></tr>";
         echo "<tr><td>Reason</td><td>" . $reason . "</td></tr>";

         echo "<tr><th colspan='2'>Financials</th></tr>";
         // format as currency/number
         echo "<tr><td>Bill Amount</td><td>" . number_format($bill) . "</td></tr>";
         echo "<tr><td>Verify Payment</td><td>" . number_format($verify_payment) . "</td></tr>";
         echo "<tr><td>Charge</td><td>" . number_format($charge) . "</td></tr>";
         echo "<tr><td>Has Discount</td><td>" . ($ada_diskon ? 'Yes' : 'No') . "</td></tr>";

         echo "<tr><th colspan='2'>Logistics & Validation</th></tr>";
         echo "<tr><td>Ambil All Status</td><td>" . ($ambil_all ? 'Yes' : 'No (Pending)') . "</td></tr>";
         echo "<tr><td>Verify Kas Kecil</td><td>" . ($verify_kas_kecil ? 'Yes' : 'No (Invalid)') . "</td></tr>";
         echo "<tr><td>Stok Mode</td><td>" . ($stok ? 'Yes' : 'No') . "</td></tr>";
         
         echo "<tr><th colspan='2'>Counters</th></tr>";
         echo "<tr><td>Total Orders</td><td>" . $order_count . "</td></tr>";
         echo "<tr><td>Cancelled Count</td><td>" . $cancel_count . "</td></tr>";
         echo "</table>";

         if ($ready_to_tuntas) {
             echo "<br><strong>Executing ClearTuntas...</strong>";
             $this->clearTuntas($ref);
         }
      }
   }

   public function un_tuntas($ref = "")
   {
      if ($ref == "") {
         echo "No Ref Found";
         return;
      }

      $undo = $this->data('Operasi')->un_tuntas($ref);
      if ($undo['status'] == 'failed') {
         echo $undo['error'] . "\n";
      } else {
         echo "Success\n";
      }
   }

   public function clearTuntas($ref)
   {
      $today = date("Y-m-d");
      $set = "tuntas = 1, tuntas_date = '" . $today . "'";
      $where = "ref = '" . addslashes($ref) . "'";
      $up = $this->db(0)->update("order_data", $set, $where);
      if ($up['errno'] <> 0) {
         return;
      }
      $up = $this->db(0)->update("master_mutasi", $set, $where);
      if ($up['errno'] == 0) {
         $this->update_ref($ref, $today);
      }
   }

   function update_ref($ref, $date)
   {
      $set = "tuntas = 1, tuntas_date = '" . $date . "'";
      $where = "ref = '" . $ref . "'";
      $this->db(0)->update("ref", $set, $where);
   }

   function delete_ref($ref = null)
   {
      if ($ref == null) {
         echo "No Ref Found";
         return;
      }

      echo "<h3>Deleting Ref: " . $ref . "</h3>";
      $this->db(0)->query("START TRANSACTION");

      $where = "ref = '" . $ref . "'";

      // 1. Delete from REF
      $del1 = $this->db(0)->delete_where("ref", $where);
      if ($del1['errno'] <> 0) {
         $this->db(0)->query("ROLLBACK");
         echo "[FAILED] Delete 'ref' Error: " . $del1['error'] . "<br>";
         return;
      }
      echo "[OK] Deleted from 'ref'<br>";

      // 2. Delete from ORDER_DATA
      $del2 = $this->db(0)->delete_where("order_data", $where);
      if ($del2['errno'] <> 0) {
         $this->db(0)->query("ROLLBACK");
         echo "[FAILED] Delete 'order_data' Error: " . $del2['error'] . "<br>";
         return;
      }
      echo "[OK] Deleted from 'order_data'<br>";

      // 3. Delete from MASTER_MUTASI
      $del3 = $this->db(0)->delete_where("master_mutasi", $where);
      if ($del3['errno'] <> 0) {
         $this->db(0)->query("ROLLBACK");
         echo "[FAILED] Delete 'master_mutasi' Error: " . $del3['error'] . "<br>";
         return;
      }
      echo "[OK] Deleted from 'master_mutasi'<br>";

      $where_trx = "ref_transaksi = '" . $ref . "'";

      // 4. Delete from KAS
      $del4 = $this->db(0)->delete_where("kas", $where_trx);
      if ($del4['errno'] <> 0) {
         $this->db(0)->query("ROLLBACK");
         echo "[FAILED] Delete 'kas' Error: " . $del4['error'] . "<br>";
         return;
      }
      echo "[OK] Deleted from 'kas'<br>";

      // 5. Delete from XTRA_DISKON
      $del5 = $this->db(0)->delete_where("xtra_diskon", $where_trx);
      if ($del5['errno'] <> 0) {
         $this->db(0)->query("ROLLBACK");
         echo "[FAILED] Delete 'xtra_diskon' Error: " . $del5['error'] . "<br>";
         return;
      }
      echo "[OK] Deleted from 'xtra_diskon'<br>";

      // 6. Delete from CHARGE
      $del6 = $this->db(0)->delete_where("charge", $where_trx);
      if ($del6['errno'] <> 0) {
         $this->db(0)->query("ROLLBACK");
         echo "[FAILED] Delete 'charge' Error: " . $del6['error'] . "<br>";
         return;
      }
      echo "[OK] Deleted from 'charge'<br>";
      
      $this->db(0)->query("COMMIT");
      echo "<strong>Transaction Completed Successfully.</strong><br>";
   }
}
