-- Return barang per item order (menggantikan refund per item).
-- Status: 0 = menunggu checking, 1 = lolos checking / menunggu approval,
--         2 = ditolak, 3 = selesai (stok & uang sudah diproses).
CREATE TABLE IF NOT EXISTS `order_return` (
  `id_return` int unsigned NOT NULL AUTO_INCREMENT,
  `id_order_data` int NOT NULL DEFAULT 0,
  `ref` varchar(50) NOT NULL DEFAULT '',
  `id_toko` int NOT NULL DEFAULT 0,
  `id_pelanggan` int NOT NULL DEFAULT 0,
  `qty` int NOT NULL DEFAULT 0,
  `jumlah` decimal(15,2) NOT NULL DEFAULT 0.00,
  `metode` tinyint NOT NULL DEFAULT 1,
  `status` tinyint NOT NULL DEFAULT 0,
  `stock_released` tinyint NOT NULL DEFAULT 0,
  `note` varchar(255) NOT NULL DEFAULT '',
  `id_user` int NOT NULL DEFAULT 0,
  `insertTime` datetime NOT NULL,
  `id_check` int NOT NULL DEFAULT 0,
  `check_at` datetime DEFAULT NULL,
  `id_approve` int NOT NULL DEFAULT 0,
  `approve_at` datetime DEFAULT NULL,
  `reject_note` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`id_return`),
  KEY `idx_order` (`id_order_data`),
  KEY `idx_ref` (`ref`),
  KEY `idx_status` (`id_toko`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
