-- Harga khusus per toko (override dari harga global produk_harga).
-- Tabel ini JUGA dibuat otomatis oleh class Harga::ensureTable() (app/Data/Harga.php),
-- jadi skrip ini OPSIONAL. Jalankan bila ingin membuat tabelnya manual.
--
-- Aturan:
--  * produk_harga          -> harga GLOBAL.
--  * produk_harga_toko     -> harga KHUSUS toko (baris toko menang atas global).
--  * Kolom harga_* yang 0/NULL di baris toko berarti ikut harga global.
--  * Kunci unik: (id_toko, id_produk, code).
--
-- Kolom harga_* disalin otomatis mengikuti produk_harga, jadi strukturnya selalu cocok.

SET @ddl = (
  SELECT CONCAT(
    'CREATE TABLE IF NOT EXISTS `produk_harga_toko` (',
    '`id_harga_toko` INT(11) NOT NULL AUTO_INCREMENT, ',
    '`id_toko` INT(11) NOT NULL, ',
    '`id_produk` INT(11) NOT NULL DEFAULT 0, ',
    '`code` VARCHAR(191) NOT NULL, ',
    GROUP_CONCAT(CONCAT('`', COLUMN_NAME, '` INT(11) NULL') SEPARATOR ', '),
    ', `updated_by` INT(11) NULL, ',
    '`updated_at` DATETIME NULL, ',
    'PRIMARY KEY (`id_harga_toko`), ',
    'UNIQUE KEY `uq_toko_harga` (`id_toko`, `id_produk`, `code`)',
    ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
  )
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'produk_harga'
    AND COLUMN_NAME LIKE 'harga\_%'
);

PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
