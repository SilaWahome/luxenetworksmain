-- =============================================================================
-- LUXENETWORKS LIVE DATABASE PATCH (2026-11-15)
-- Consolidates all schema changes from 2026-11-15:
--   1. invoices.client_email
--   2. domain_clients (+ OTP & email verification fields)
--   3. domain_orders (+ Paystack/ioTec payment, server details & Cloudflare fields)
--   4. Laravel migrations tracking entries
-- Safe for MariaDB 10.0.2+ / MySQL 8.0.29+ in phpMyAdmin or MySQL CLI.
-- =============================================================================

-- 1. Add `client_email` to `invoices`
ALTER TABLE `invoices`
    ADD COLUMN IF NOT EXISTS `client_email` VARCHAR(255) DEFAULT NULL AFTER `person_name`;

-- 2. Create `domain_clients` table
CREATE TABLE IF NOT EXISTS `domain_clients` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NOT NULL,
    `phone` VARCHAR(255) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `otp_code` VARCHAR(10) DEFAULT NULL,
    `otp_expires_at` TIMESTAMP NULL DEFAULT NULL,
    `email_verified_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `domain_clients_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ensure OTP columns exist if `domain_clients` was already created earlier
ALTER TABLE `domain_clients`
    ADD COLUMN IF NOT EXISTS `otp_code` VARCHAR(10) DEFAULT NULL AFTER `password`,
    ADD COLUMN IF NOT EXISTS `otp_expires_at` TIMESTAMP NULL DEFAULT NULL AFTER `otp_code`,
    ADD COLUMN IF NOT EXISTS `email_verified_at` TIMESTAMP NULL DEFAULT NULL AFTER `otp_expires_at`;

-- 3. Create `domain_orders` table
CREATE TABLE IF NOT EXISTS `domain_orders` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `domain_client_id` BIGINT UNSIGNED NOT NULL,
    `reference` VARCHAR(255) NOT NULL,
    `domain_name` VARCHAR(255) NOT NULL,
    `base_price_usd` DECIMAL(10,2) NOT NULL,
    `markup_usd` DECIMAL(10,2) NOT NULL DEFAULT 3.00,
    `total_price_usd` DECIMAL(10,2) NOT NULL,
    `status` VARCHAR(255) NOT NULL DEFAULT 'pending_approval',
    `payment_status` VARCHAR(255) NOT NULL DEFAULT 'unpaid',
    `paystack_reference` VARCHAR(255) DEFAULT NULL,
    `paid_amount` DECIMAL(12,2) DEFAULT NULL,
    `paid_currency` VARCHAR(10) DEFAULT NULL,
    `paid_at` TIMESTAMP NULL DEFAULT NULL,
    `nameservers` VARCHAR(255) DEFAULT NULL,
    `cloudflare_zone_id` VARCHAR(64) DEFAULT NULL,
    `cloudflare_status` VARCHAR(32) DEFAULT NULL,
    `server_details` TEXT DEFAULT NULL,
    `registrar_notes` TEXT DEFAULT NULL,
    `approved_at` TIMESTAMP NULL DEFAULT NULL,
    `expires_at` DATE DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `domain_orders_reference_unique` (`reference`),
    KEY `domain_orders_domain_client_id_foreign` (`domain_client_id`),
    CONSTRAINT `domain_orders_domain_client_id_foreign`
        FOREIGN KEY (`domain_client_id`) REFERENCES `domain_clients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ensure payment, server details & Cloudflare columns exist if `domain_orders` was created earlier
ALTER TABLE `domain_orders`
    ADD COLUMN IF NOT EXISTS `payment_status` VARCHAR(255) NOT NULL DEFAULT 'unpaid' AFTER `status`,
    ADD COLUMN IF NOT EXISTS `paystack_reference` VARCHAR(255) DEFAULT NULL AFTER `payment_status`,
    ADD COLUMN IF NOT EXISTS `paid_amount` DECIMAL(12,2) DEFAULT NULL AFTER `paystack_reference`,
    ADD COLUMN IF NOT EXISTS `paid_currency` VARCHAR(10) DEFAULT NULL AFTER `paid_amount`,
    ADD COLUMN IF NOT EXISTS `paid_at` TIMESTAMP NULL DEFAULT NULL AFTER `paid_currency`,
    ADD COLUMN IF NOT EXISTS `cloudflare_zone_id` VARCHAR(64) DEFAULT NULL AFTER `nameservers`,
    ADD COLUMN IF NOT EXISTS `cloudflare_status` VARCHAR(32) DEFAULT NULL AFTER `cloudflare_zone_id`,
    ADD COLUMN IF NOT EXISTS `server_details` TEXT DEFAULT NULL AFTER `cloudflare_status`;

-- 4. Record today's migrations in `migrations` table (skip if already recorded)
SET @next_batch = (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`);
INSERT INTO `migrations` (`migration`, `batch`)
SELECT `m`.`migration`, @next_batch
FROM (
    SELECT '2026_11_15_120000_add_client_email_to_invoices_table' AS `migration`
    UNION ALL SELECT '2026_11_15_130000_create_domain_clients_table'
    UNION ALL SELECT '2026_11_15_130100_create_domain_orders_table'
    UNION ALL SELECT '2026_11_15_130200_add_payment_and_server_details_to_domain_orders_table'
    UNION ALL SELECT '2026_11_15_130300_add_otp_fields_to_domain_clients_table'
    UNION ALL SELECT '2026_11_15_162500_add_cloudflare_fields_to_domain_orders_table'
) AS `m`
WHERE NOT EXISTS (
    SELECT 1 FROM `migrations` `existing` WHERE `existing`.`migration` = `m`.`migration`
);
