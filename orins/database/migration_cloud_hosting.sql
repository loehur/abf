-- Cloud Hosting: snapshot status langganan dari aplikasi invoice (mdl/invoice).
-- Tabel juga dibuat otomatis oleh model CloudHosting::ensureTable().
-- Endpoint sumber: GET /Invoice/Subscriptions/status?subscription_id=sub_xxx

CREATE TABLE IF NOT EXISTS `md_cloud_hosting` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `subscription_id` varchar(64) NOT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'unknown',
  `service_allowed` tinyint(1) NOT NULL DEFAULT 1,
  `recurring_active` tinyint(1) NOT NULL DEFAULT 0,
  `period` varchar(16) DEFAULT NULL,
  `next_issue_date` date DEFAULT NULL,
  `due_days` int(11) DEFAULT NULL,
  `next_due_date` date DEFAULT NULL,
  `invoice_number` varchar(64) DEFAULT NULL,
  `invoice_issue_date` date DEFAULT NULL,
  `invoice_due_date` date DEFAULT NULL,
  `payment_status` varchar(16) DEFAULT NULL,
  `invoice_total` decimal(15,2) DEFAULT NULL,
  `days_until_due` int(11) DEFAULT NULL,
  `public_url` varchar(255) DEFAULT NULL,
  `last_attempt_at` datetime DEFAULT NULL,
  `last_checked_at` datetime DEFAULT NULL,
  `last_error` varchar(255) DEFAULT NULL,
  `raw_json` mediumtext,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `md_cloud_hosting_subscription` (`subscription_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
