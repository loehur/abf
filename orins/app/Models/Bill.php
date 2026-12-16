<?php

/**
 * Perhitungan nilai penuh sebuah / beberapa ref (order_data + master_mutasi),
 * net setelah diskon, TANPA charge. Dipakai untuk tagihan (mis. Tagihan Afiliasi).
 */
class Bill extends Controller
{
   /** Nilai penuh 1 ref. */
   public function refBill($ref)
   {
      $map = $this->refBills([$ref]);
      return isset($map[$ref]) ? (int) $map[$ref] : 0;
   }

   /**
    * Nilai item order yang benar-benar dialihkan ke toko afiliasi.
    *
    * @param array $pairs Baris berisi ref, id_toko, dan id_afiliasi.
    * @return array<string,int> [id_afiliasi|id_toko|ref => nilai]
    */
   public function affiliateBills(array $pairs)
   {
      $out = [];
      $allowed = [];
      $refs = [];

      foreach ($pairs as $pair) {
         $ref = trim((string)($pair['ref'] ?? ''));
         $idToko = (int)($pair['id_toko'] ?? 0);
         $idAfiliasi = (int)($pair['id_afiliasi'] ?? 0);
         if ($ref === '' || $idToko <= 0 || $idAfiliasi <= 0) {
            continue;
         }

         $key = $idAfiliasi . '|' . $idToko . '|' . $ref;
         $allowed[$key] = true;
         $out[$key] = 0;
         $refs[] = $ref;
      }

      $refs = array_values(array_unique($refs));
      if (count($refs) === 0) {
         return $out;
      }

      $list = "'" . implode("','", array_map('addslashes', $refs)) . "'";
      $orders = $this->db(0)->get_cols_where(
         'order_data',
         'ref, id_toko, id_afiliasi, harga_tagihan_afiliasi, harga_tagihan_afiliasi_at, jumlah, cancel, stok',
         "ref IN (" . $list . ") AND id_afiliasi <> 0",
         1
      );

      foreach ($orders as $do) {
         if ((int)$do['cancel'] !== 0 || (int)$do['stok'] !== 0) {
            continue;
         }

         $key = (int)$do['id_afiliasi'] . '|' . (int)$do['id_toko'] . '|' . $do['ref'];
         if (!isset($allowed[$key])) {
            continue;
         }

         // Tagihan hanya memakai snapshot Harga Rekanan. NULL berarti order
         // belum diterima oleh afiliasi dan belum layak masuk tagihan.
         if ($do['harga_tagihan_afiliasi'] === null || $do['harga_tagihan_afiliasi_at'] === null) {
            continue;
         }
         $out[$key] += (int)$do['harga_tagihan_afiliasi'] * (int)$do['jumlah'];
      }

      return $out;
   }

   /** @return array<string,int> [ref => nilai] */
   public function refBills(array $refs)
   {
      $out = [];
      $refs = array_values(array_filter(array_unique($refs), fn($r) => $r !== '' && $r !== null));
      if (count($refs) === 0) {
         return $out;
      }
      $list = "'" . implode("','", array_map('addslashes', $refs)) . "'";

      $orders = $this->db(0)->get_cols_where(
         'order_data',
         'ref, harga, jumlah, harga_paket, paket_qty, diskon, detail_harga, cancel, stok',
         "ref IN (" . $list . ")",
         1
      );
      foreach ($orders as $do) {
         if ((int) $do['cancel'] !== 0 || (int) $do['stok'] !== 0) {
            continue;
         }
         $ref = $do['ref'];
         $pq = ((int) $do['paket_qty'] > 0) ? (int) $do['paket_qty'] : 1;
         $bill = (int) (((int) $do['harga'] * (int) $do['jumlah']) + ((int) $do['harga_paket'] * $pq));

         $detail = @unserialize($do['detail_harga']);
         $akumDiskonUnit = 0;
         if (is_array($detail)) {
            foreach ($detail as $ld) {
               $akumDiskonUnit += isset($ld['d']) ? (int) $ld['d'] : 0;
            }
         }
         $bill -= $akumDiskonUnit * (int) $do['jumlah'];

         $out[$ref] = ($out[$ref] ?? 0) + $bill;
      }

      $mut = $this->db(0)->get_cols_where(
         'master_mutasi',
         'ref, harga_jual, qty, harga_paket, paket_qty, diskon, stat',
         "ref IN (" . $list . ")",
         1
      );
      foreach ($mut as $m) {
         if ((int) $m['stat'] === 2) {
            continue;
         }
         $ref = $m['ref'];
         $pq = ((int) $m['paket_qty'] > 0) ? (int) $m['paket_qty'] : 1;
         $bill = (int) (((((int) $m['harga_jual'] * (int) $m['qty']) + ((int) $m['harga_paket'] * $pq)) - ((int) $m['diskon'] * (int) $m['qty'])));
         $out[$ref] = ($out[$ref] ?? 0) + $bill;
      }

      return $out;
   }
}
