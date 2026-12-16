-- Tagihan Afiliasi: penanda toko afiliasi (kreditur) + tabel pembayaran tagihan antar-toko.
-- Jalankan di VPS.

-- 1) Penanda: toko afiliasi yang item afiliasinya ditagihkan ke toko asal.
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS
           WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'toko' AND COLUMN_NAME = 'tagihan_afiliasi');
SET @s := IF(@c = 0, 'ALTER TABLE toko ADD COLUMN tagihan_afiliasi TINYINT(1) NOT NULL DEFAULT 0', 'DO 0');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- 2) Snapshot Harga Rekanan per unit saat toko afiliasi menerima order.
-- NULL berarti order belum diterima / snapshot belum berhasil dibuat.
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS
           WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'order_data' AND COLUMN_NAME = 'harga_tagihan_afiliasi');
SET @s := IF(@c = 0, 'ALTER TABLE order_data ADD COLUMN harga_tagihan_afiliasi INT NULL DEFAULT NULL AFTER harga', 'DO 0');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS
           WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'order_data' AND COLUMN_NAME = 'harga_tagihan_afiliasi_at');
SET @s := IF(@c = 0, 'ALTER TABLE order_data ADD COLUMN harga_tagihan_afiliasi_at DATETIME NULL DEFAULT NULL AFTER harga_tagihan_afiliasi', 'DO 0');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- 3) Pembayaran tagihan afiliasi (per ref, boleh parsial).
CREATE TABLE IF NOT EXISTS `afiliasi_tagihan_bayar` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_afiliasi` int(11) NOT NULL COMMENT 'toko kreditur (yang menagih)',
  `id_toko` int(11) NOT NULL COMMENT 'toko asal (yang membayar)',
  `ref` varchar(64) NOT NULL,
  `jumlah` int(11) NOT NULL,
  `id_user` int(11) NOT NULL DEFAULT 0,
  `note` varchar(255) NOT NULL DEFAULT '',
  `insertTime` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_aff_ref` (`id_afiliasi`, `id_toko`, `ref`),
  KEY `idx_ref` (`ref`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
