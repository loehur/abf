-- Orins Drive: pengaturan Syncthing per toko
-- Tabel ini juga dibuat otomatis oleh model Drive::ensureTable() saat halaman
-- Data Toko / Orins Drive dibuka. File ini hanya untuk dokumentasi / manual.

CREATE TABLE IF NOT EXISTS `toko_drive` (
  `id_toko` INT(11) NOT NULL,
  `syncthing_url` VARCHAR(255) NOT NULL DEFAULT '',
  `syncthing_api_key` VARCHAR(255) NOT NULL DEFAULT '',
  `update_time` DATETIME NULL,
  PRIMARY KEY (`id_toko`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
