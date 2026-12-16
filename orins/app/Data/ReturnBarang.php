<?php

/**
 * Logika return barang per item order.
 * Menggantikan refund per item: qty return dibatasi sisa qty yang belum diretur,
 * nominal dihitung proporsional, dan stok dikembalikan sebagai baris masuk
 * master_mutasi (bisa dibatalkan dengan menghapus baris tersebut).
 */
class ReturnBarang extends Controller
{
   const STATUS_PENDING = 0;   // menunggu checking
   const STATUS_CHECKED = 1;   // lolos checking, menunggu approval
   const STATUS_REJECTED = 2;  // ditolak
   const STATUS_DONE = 3;      // selesai, stok & uang diproses

   /** Total qty yang sudah diretur (selain yang ditolak). */
   function qty_returned($id_order_data)
   {
      return (int) $this->db(0)->sum_col_where(
         'order_return',
         'qty',
         "id_order_data = " . (int) $id_order_data . " AND status <> " . self::STATUS_REJECTED
      );
   }

   /** Sisa qty yang masih boleh diretur. */
   function remaining_qty($order_data)
   {
      $qty = (int) ($order_data['jumlah'] ?? 0);
      return max(0, $qty - $this->qty_returned((int) $order_data['id_order_data']));
   }

   /** Nilai bersih satu item (setelah diskon, termasuk harga paket). */
   function net_amount($order_data)
   {
      $net = ((float) $order_data['harga'] * (int) $order_data['jumlah'])
         + (float) ($order_data['harga_paket'] ?? 0)
         - (float) ($order_data['diskon'] ?? 0);
      return max(0, $net);
   }

   /**
    * Nominal return proporsional qty. Kumulatif supaya total seluruh return
    * tidak melebihi nilai item karena pembulatan.
    */
   function amount_for_qty($order_data, $qty, $qty_before = null)
   {
      $total_qty = max(1, (int) $order_data['jumlah']);
      $net = $this->net_amount($order_data);
      if ($qty_before === null) {
         $qty_before = $this->qty_returned((int) $order_data['id_order_data']);
      }

      $prev_amount = $this->db(0)->sum_col_where(
         'order_return',
         'jumlah',
         "id_order_data = " . (int) $order_data['id_order_data'] . " AND status <> " . self::STATUS_REJECTED
      );

      $target = round($net * (($qty_before + $qty) / $total_qty));
      $amount = $target - (float) $prev_amount;
      return max(0, round($amount));
   }

   /**
    * Baris master_mutasi yang mewakili pemakaian stok untuk item ini.
    * Termasuk komponen paket (paket_ref/paket_group) bila order memakai paket.
    */
   function stock_rows($order_data)
   {
      $id = (int) $order_data['id_order_data'];
      $toko = (int) $order_data['id_toko'];
      $where = "id_sumber = " . $toko . " AND stat <> 2 AND qty > 0 AND (pid = " . $id;

      $paket_ref = (string) ($order_data['paket_ref'] ?? '');
      $paket_group = (string) ($order_data['paket_group'] ?? '');
      $is_paket = ((int) ($order_data['price_locker'] ?? 0) === 1) && $paket_ref !== '';
      if ($is_paket) {
         $where .= " OR (ref = '" . addslashes((string) $order_data['ref']) . "'"
            . " AND paket_ref = '" . addslashes($paket_ref) . "'"
            . " AND paket_group = '" . addslashes($paket_group) . "')";
      }
      $where .= ")";

      return $this->db(0)->get_where('master_mutasi', $where);
   }

   /**
    * Kembalikan stok untuk sejumlah qty return dengan menambah baris masuk.
    * Alokasi per baris memakai proporsi kumulatif agar tidak dobel saat return
    * dilakukan bertahap. Baris masuk ditandai note RETURN#<id_return>.
    */
   function release_stock($return_row, $order_data)
   {
      $id_return = (int) $return_row['id_return'];
      $toko = (int) $order_data['id_toko'];
      $total_qty = max(1, (int) $order_data['jumlah']);
      $qty_before = $this->qty_returned((int) $order_data['id_order_data']) - (int) $return_row['qty'];
      $qty_after = $qty_before + (int) $return_row['qty'];

      $rows = $this->stock_rows($order_data);
      if (count($rows) === 0) {
         return $this->release_stock_by_product($return_row, $order_data);
      }

      $mark = 'RETURN#' . $id_return;
      $released = 0;

      foreach ($rows as $r) {
         $row_qty = (int) $r['qty'];
         if ($row_qty <= 0) {
            continue;
         }

         $target_after = (int) round($row_qty * ($qty_after / $total_qty));
         $target_before = (int) round($row_qty * ($qty_before / $total_qty));
         $need = $target_after - $target_before;
         if ($need <= 0) {
            continue;
         }
         $need = min($need, $row_qty);

         $cols = "ref, jenis, id_barang, id_sumber, id_target, harga_beli, qty, sds, sn, sn_c, pid, stat, note";
         $vals = "'" . addslashes((string) $r['ref']) . "'," . (int) $r['jenis'] . ","
            . (int) $r['id_barang'] . ",0," . $toko . ","
            . (float) ($r['harga_beli'] ?? 0) . "," . $need . ","
            . (int) ($r['sds'] ?? 0) . ",'" . addslashes((string) ($r['sn'] ?? '')) . "',"
            . (int) ($r['sn_c'] ?? 0) . "," . (int) $order_data['id_order_data'] . ",1,'" . $mark . "'";

         $do = $this->db(0)->insertCols('master_mutasi', $cols, $vals);
         if ($do['errno'] != 0) {
            $this->revert_stock($id_return);
            return ['errno' => 1, 'error' => $do['error'], 'released' => 0];
         }
         $released += $need;
      }

      return ['errno' => 0, 'released' => $released];
   }

   /**
    * Fallback bila item tidak punya baris mutasi keluar: kembalikan stok
    * berdasarkan produk item (order_data.produk_code → master_barang).
    */
   function release_stock_by_product($return_row, $order_data)
   {
      $code = str_replace(['-', '&', '#'], '', (string) ($order_data['produk_code'] ?? ''));
      if ($code === '') {
         return ['errno' => 0, 'released' => 0];
      }

      $barang = $this->db(0)->get_where_row('master_barang', "code = '" . addslashes($code) . "'");
      if (!$barang) {
         // Item jasa tanpa master barang: tidak ada stok untuk dikembalikan.
         return ['errno' => 0, 'released' => 0];
      }

      $mark = 'RETURN#' . (int) $return_row['id_return'];
      $cols = "ref, jenis, id_barang, id_sumber, id_target, qty, pid, stat, note";
      $vals = "'" . addslashes((string) $order_data['ref']) . "',0," . (int) $barang['id'] . ",0,"
         . (int) $order_data['id_toko'] . "," . (int) $return_row['qty'] . ","
         . (int) $order_data['id_order_data'] . ",1,'" . $mark . "'";

      $do = $this->db(0)->insertCols('master_mutasi', $cols, $vals);
      if ($do['errno'] != 0) {
         return ['errno' => 1, 'error' => $do['error'], 'released' => 0];
      }
      return ['errno' => 0, 'released' => (int) $return_row['qty']];
   }

   /** Batalkan pengembalian stok (dipakai saat return ditolak). */
   function revert_stock($id_return)
   {
      $mark = 'RETURN#' . (int) $id_return;
      return $this->db(0)->delete_where('master_mutasi', "note = '" . $mark . "' AND id_sumber = 0 AND stat = 1");
   }

   /** Akumulasi nilai return ke order_data supaya laporan lama tetap akurat. */
   function apply_to_order($order_data, $amount, $metode, $note)
   {
      $where = "id_order_data = " . (int) $order_data['id_order_data'];
      $total = (float) ($order_data['refund'] ?? 0) + (float) $amount;
      $set = "refund = " . $total . ", refund_metod = " . (int) $metode
         . ", refund_reason = '" . addslashes((string) $note) . "', refund_date = '" . date('Y-m-d') . "'";
      return $this->db(0)->update("order_data", $set, $where);
   }
}
