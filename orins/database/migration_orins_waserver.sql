-- Orins Whatsapp: daftar sesi WhatsApp milik ORINS (md_waserver).
-- Tabel juga dibuat otomatis oleh model Waserv::ensureTable() saat menu dibuka.
-- Sesi ini disinkronkan ke service md_waserver (https://waserv.asiabarufoto.com).

CREATE TABLE IF NOT EXISTS md_waserver (
  id INT(11) NOT NULL AUTO_INCREMENT,
  session VARCHAR(64) NOT NULL,
  nama VARCHAR(150) NOT NULL DEFAULT '',
  id_toko INT(11) NULL DEFAULT NULL,
  jenis TINYINT(1) NULL DEFAULT NULL,
  is_primary TINYINT(1) NOT NULL DEFAULT 0,
  device VARCHAR(32) NOT NULL DEFAULT '',
  status VARCHAR(32) NOT NULL DEFAULT '',
  connected TINYINT(1) NOT NULL DEFAULT 0,
  last_sync DATETIME NULL,
  created_at DATETIME NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY md_waserver_session (session),
  UNIQUE KEY md_waserver_toko_jenis_unique (id_toko, jenis)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
