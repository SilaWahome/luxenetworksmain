-- ====================================================================
-- LUXE VPS & Cloud Server Infrastructure - Live Production SQL Script
-- Safe for phpMyAdmin & Live MySQL Databases (Prevents Error 150)
-- ====================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- 1. Create vps_orders table safely for MySQL / MariaDB
CREATE TABLE IF NOT EXISTS `vps_orders` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `hostname` varchar(255) DEFAULT NULL,
  `os` varchar(100) NOT NULL DEFAULT 'Ubuntu 24.04 LTS',
  `location` varchar(100) NOT NULL DEFAULT 'EU (Germany)',
  `vcpus` int(11) NOT NULL,
  `ram_gb` int(11) NOT NULL,
  `storage_gb` int(11) NOT NULL,
  `plan_name` varchar(255) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `currency` varchar(10) NOT NULL DEFAULT 'USD',
  `status` varchar(50) NOT NULL DEFAULT 'pending',
  `paystack_reference` varchar(255) NOT NULL,
  `payment_reference` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `vps_orders_paystack_reference_unique` (`paystack_reference`),
  KEY `vps_orders_user_id_index` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Register migration record in migrations table to prevent Laravel collision
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_10_07_190000_create_vps_orders_table', COALESCE(MAX(`batch`), 1)
FROM `migrations`
WHERE NOT EXISTS (
    SELECT 1 FROM `migrations` WHERE `migration` = '2026_10_07_190000_create_vps_orders_table'
);

SET FOREIGN_KEY_CHECKS = 1;
