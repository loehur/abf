-- ============================================================
-- Migrasi tabel md_waserver (ORINS) untuk tabel yang SUDAH ADA.
-- Jalankan di database ORINS. Idempotent (aman diulang).
-- ============================================================

-- 1) Kolom is_primary (nomor utama per toko) — belum ada di tabel lama
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS
           WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'md_waserver' AND COLUMN_NAME = 'is_primary');
SET @s := IF(@c = 0,
  'ALTER TABLE md_waserver ADD COLUMN is_primary TINYINT(1) NOT NULL DEFAULT 0 AFTER jenis',
  'DO 0');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- 2) id_toko harus boleh NULL (kode menyimpan NULL untuk sesi tanpa toko)
ALTER TABLE md_waserver MODIFY COLUMN id_toko INT(11) NULL DEFAULT NULL;

-- 3) Hapus unique lama (id_toko saja) bila ada
SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS
           WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'md_waserver' AND INDEX_NAME = 'md_waserver_toko_unique');
SET @s := IF(@c > 0, 'ALTER TABLE md_waserver DROP INDEX md_waserver_toko_unique', 'DO 0');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- 4) Tambah unique (id_toko, jenis): 1 nomor per toko per jenis
SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS
           WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'md_waserver' AND INDEX_NAME = 'md_waserver_toko_jenis_unique');
SET @s := IF(@c = 0,
  'ALTER TABLE md_waserver ADD UNIQUE KEY md_waserver_toko_jenis_unique (id_toko, jenis)',
  'DO 0');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
