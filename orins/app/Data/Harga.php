<?php

/**
 * Resolver harga produk.
 *
 * Sumber:
 *   - produk_harga       : harga GLOBAL (diisi saat harga baru dibuat; acuan semua toko).
 *   - produk_harga_toko  : harga KHUSUS toko (override). Baris toko menang atas global.
 *
 * Kolom harga_* pada baris toko yang bernilai 0/NULL dianggap "belum diisi" dan
 * otomatis memakai nilai global (fallback).
 *
 * Aturan tulis (lihat setPrice): harga baru (kolom global masih 0) -> tulis global;
 * mengubah harga yang sudah ada -> buat/ubah harga khusus toko.
 */
class Harga extends Controller
{
    private static $tableReady = false;

    /**
     * Buat tabel produk_harga_toko bila belum ada, dengan meniru kolom harga_*
     * yang ada pada produk_harga.
     */
    function ensureTable()
    {
        if (self::$tableReady) {
            return;
        }

        $exists = $this->db(0)->scalar("SHOW TABLES LIKE 'produk_harga_toko'");
        if ($exists) {
            self::$tableReady = true;
            return;
        }

        $hargaCols = [];
        $cols = $this->db(0)->get_cols_where(
            'information_schema.COLUMNS',
            'COLUMN_NAME',
            "TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'produk_harga'"
        );
        foreach ($cols as $c) {
            $name = $c['COLUMN_NAME'] ?? '';
            if (strpos($name, 'harga_') === 0) {
                $hargaCols[] = "`" . $name . "` INT(11) NULL";
            }
        }

        $sql = "CREATE TABLE IF NOT EXISTS `produk_harga_toko` (
            `id_harga_toko` INT(11) NOT NULL AUTO_INCREMENT,
            `id_toko` INT(11) NOT NULL,
            `id_produk` INT(11) NOT NULL DEFAULT 0,
            `code` VARCHAR(191) NOT NULL,
            " . implode(",\n            ", $hargaCols) . ",
            `updated_by` INT(11) NULL,
            `updated_at` DATETIME NULL,
            PRIMARY KEY (`id_harga_toko`),
            UNIQUE KEY `uq_toko_harga` (`id_toko`, `id_produk`, `code`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $this->db(0)->query($sql);
        self::$tableReady = true;
    }

    /**
     * Harga global yang sudah ditimpa harga khusus toko.
     * Mengembalikan list baris dengan bentuk kolom yang sama seperti produk_harga.
     */
    function resolved($id_toko = 0)
    {
        $global = $this->db(0)->get('produk_harga');
        $id_toko = (int) $id_toko;
        if ($id_toko <= 0) {
            return $global;
        }

        $store = $this->db(0)->get_where('produk_harga_toko', 'id_toko = ' . $id_toko);
        if (count($store) === 0) {
            return $global;
        }

        $storeByCode = [];
        foreach ($store as $s) {
            $storeByCode[$s['code']][] = $s;
        }

        $existing = [];
        foreach ($global as $k => $g) {
            $existing[$g['code'] . '_' . (int) $g['id_produk']] = true;
            if (!isset($storeByCode[$g['code']])) {
                continue;
            }
            foreach ($storeByCode[$g['code']] as $s) {
                $sameProduct = ((int) $s['id_produk'] === (int) $g['id_produk']);
                $overlapsGeneric = ((int) $g['id_produk'] === 0 || (int) $s['id_produk'] === 0);
                if (!$sameProduct && !$overlapsGeneric) {
                    continue;
                }
                foreach ($s as $col => $val) {
                    if (strpos($col, 'harga_') !== 0) {
                        continue;
                    }
                    if ($val === null || $val === '' || (int) $val === 0) {
                        continue;
                    }
                    $global[$k][$col] = $val;
                }
            }
        }

        foreach ($store as $s) {
            if (isset($existing[$s['code'] . '_' . (int) $s['id_produk']])) {
                continue;
            }
            $global[] = $s;
        }

        return $global;
    }

    /**
     * Versi resolved() yang di-index dengan kunci `code_id_produk`.
     */
    function resolvedIndexed($id_toko = 0)
    {
        $indexed = [];
        foreach ($this->resolved($id_toko) as $r) {
            $indexed[$r['code'] . '_' . (int) $r['id_produk']] = $r;
        }

        return $indexed;
    }

    /**
     * Lookup harga satu komponen - SATU-SATUNYA implementasi urutan prioritas.
     *
     * Urutan: exact (id_produk persis) MENANG, generik (id_produk = 0) hanya
     * fallback bila exact tidak ada / harganya 0. $rows berupa hasil resolved()
     * sehingga harga toko sudah menimpa harga global di dalamnya.
     *
     * @param array  $rows      baris resolved harga
     * @param string $code      kode komponen (detail_harga c_h)
     * @param int    $id_produk id produk pada baris order
     * @param int    $jenis     kolom harga_<jenis>
     * @return int|null harga ditemukan, atau null bila tidak ada sama sekali
     */
    function lookup($rows, $code, $id_produk, $jenis)
    {
        $generic = null;
        foreach ($rows as $r) {
            if (($r['code'] ?? '') != $code) {
                continue;
            }
            $harga = (int) ($r['harga_' . $jenis] ?? 0);
            if ($harga == 0) {
                continue;
            }
            if ((int) ($r['id_produk'] ?? 0) === (int) $id_produk) {
                return $harga;
            }
            if ((int) ($r['id_produk'] ?? 0) === 0 && $generic === null) {
                $generic = $harga;
            }
        }

        return $generic;
    }

    /**
     * Simpan harga untuk satu (code, jenis pelanggan).
     *
     * Aturan (per jenis pelanggan/tier):
     *  - Kolom harga_<jenis> di produk_harga (GLOBAL) masih kosong (0) -> ini harga BARU,
     *    ditulis ke produk_harga agar semua toko memakai harga global.
     *  - Kolom harga_<jenis> di global sudah terisi (>0) -> ini EDIT, ditulis ke
     *    produk_harga_toko (harga khusus toko), menimpa nilai global untuk toko tsb.
     */
    function setPrice($id_toko, $id_produk, $code, $jenis, $harga, $userId = 0)
    {
        $this->ensureTable();

        $id_toko = (int) $id_toko;
        $id_produk = (int) $id_produk;
        $jenis = (int) $jenis;
        $harga = (int) $harga;
        $userId = (int) $userId;
        $codeEsc = addslashes($code);
        $col = 'harga_' . $jenis;

        $exactRow = $this->db(0)->get_where_row('produk_harga', "code = '" . $codeEsc . "' AND id_produk = " . $id_produk);
        $fallbackRow = $exactRow;
        if (!isset($fallbackRow['code'])) {
            $fallbackRow = $this->db(0)->get_where_row('produk_harga', "code = '" . $codeEsc . "' AND id_produk = 0");
        }
        if (!isset($fallbackRow['code'])) {
            $fallbackRow = $this->db(0)->get_where_row('produk_harga', "code = '" . $codeEsc . "'");
        }
        $globalHasPrice = isset($fallbackRow['code']) && isset($fallbackRow[$col]) && (int) $fallbackRow[$col] > 0;

        if (!$globalHasPrice) {
            if (isset($exactRow['code'])) {
                // Baris exact sudah milik produk ini - cukup isi kolom tier.
                $where = "code = '" . $codeEsc . "' AND id_produk = " . $id_produk;
                $set = "`" . $col . "` = " . $harga;
                return $this->db(0)->update('produk_harga', $set, $where);
            }

            // Baris generik / milik produk lain TIDAK boleh dibajak id_produk-nya
            // (baris generik dipakai fallback oleh produk lain). Buat baris exact baru.
            $cols = "id_produk, code, `" . $col . "`";
            $vals = $id_produk . ", '" . $codeEsc . "', " . $harga;
            return $this->db(0)->insertCols('produk_harga', $cols, $vals);
        }

        $whereStore = "id_toko = " . $id_toko . " AND id_produk = " . $id_produk . " AND code = '" . $codeEsc . "'";
        $existing = $this->db(0)->count_where('produk_harga_toko', $whereStore);
        if (!is_numeric($existing)) {
            return ['errno' => 1, 'error' => 'Gagal memeriksa harga toko'];
        }

        if ((int) $existing > 0) {
            $set = "`" . $col . "` = " . $harga . ", updated_by = " . $userId . ", updated_at = NOW()";
            return $this->db(0)->update('produk_harga_toko', $set, $whereStore);
        }

        $cols = ['id_toko', 'id_produk', 'code', 'updated_by', 'updated_at'];
        $vals = [$id_toko, $id_produk, "'" . $codeEsc . "'", $userId, 'NOW()'];
        foreach ($fallbackRow as $scol => $sval) {
            if (strpos($scol, 'harga_') !== 0) {
                continue;
            }
            $cols[] = $scol;
            $vals[] = ($sval === null || $sval === '') ? 'NULL' : (int) $sval;
        }
        if (!in_array($col, $cols, true)) {
            $cols[] = $col;
            $vals[] = 'NULL';
        }
        $vals[array_search($col, $cols, true)] = $harga;

        return $this->db(0)->insertCols('produk_harga_toko', implode(',', $cols), implode(',', $vals));
    }

    /**
     * Tulis harga khusus toko untuk satu (id_produk, code, jenis) TANPA menyentuh
     * produk_harga global. Dipakai mode "berlaku untuk semua produk" agar
     * perubahan hanya berlaku di toko ini.
     */
    function setStorePrice($id_toko, $id_produk, $code, $jenis, $harga, $userId = 0)
    {
        $this->ensureTable();

        $id_toko = (int) $id_toko;
        $id_produk = (int) $id_produk;
        $jenis = (int) $jenis;
        $harga = (int) $harga;
        $userId = (int) $userId;
        $col = 'harga_' . $jenis;
        $codeEsc = addslashes($code);

        $where = "id_toko = " . $id_toko . " AND id_produk = " . $id_produk . " AND code = '" . $codeEsc . "'";
        $existing = $this->db(0)->get_where_row('produk_harga_toko', $where);
        if (isset($existing['id_harga_toko'])) {
            $set = "`" . $col . "` = " . $harga . ", updated_by = " . $userId . ", updated_at = NOW()";
            return $this->db(0)->update('produk_harga_toko', $set, $where);
        }

        // Salin tier lain dari harga efektif (exact -> generik -> apa saja).
        $base = $this->db(0)->get_where_row('produk_harga', "code = '" . $codeEsc . "' AND id_produk = " . $id_produk);
        if (!isset($base['code'])) {
            $base = $this->db(0)->get_where_row('produk_harga', "code = '" . $codeEsc . "' AND id_produk = 0");
        }
        if (!isset($base['code'])) {
            $base = $this->db(0)->get_where_row('produk_harga', "code = '" . $codeEsc . "'");
        }

        $cols = ['id_toko', 'id_produk', 'code', 'updated_by', 'updated_at'];
        $vals = [$id_toko, $id_produk, "'" . $codeEsc . "'", $userId, 'NOW()'];
        foreach (['harga_1', 'harga_2', 'harga_3'] as $hcol) {
            $cols[] = $hcol;
            $vals[] = ($hcol === $col) ? $harga : (int) ($base[$hcol] ?? 0);
        }

        return $this->db(0)->insertCols('produk_harga_toko', implode(',', $cols), implode(',', $vals));
    }
}
