-- =============================================================================
-- LUXENETWORKS LIVE DATABASE PATCH (2026-11-09)
-- Safe to run in phpMyAdmin or MySQL CLI on your live server.
-- =============================================================================

-- 1. Create `whatsapp_payments` table (tracks all WhatsApp M-Pesa & ioTec MoMo prompts, receipts & statuses)
CREATE TABLE IF NOT EXISTS `whatsapp_payments` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `reference` VARCHAR(64) NOT NULL,
    `phone` VARCHAR(30) NOT NULL,
    `customer_name` VARCHAR(255) DEFAULT NULL,
    `amount` DECIMAL(15,2) NOT NULL,
    `currency` VARCHAR(10) NOT NULL DEFAULT 'KES',
    `gateway` VARCHAR(20) NOT NULL DEFAULT 'paystack',
    `purpose` VARCHAR(255) NOT NULL DEFAULT 'General Payment',
    `status` VARCHAR(30) NOT NULL DEFAULT 'pending',
    `paid_at` TIMESTAMP NULL DEFAULT NULL,
    `paystack_reference` VARCHAR(255) DEFAULT NULL,
    `payment_reference` VARCHAR(255) DEFAULT NULL,
    `metadata` JSON DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `whatsapp_payments_reference_unique` (`reference`),
    KEY `whatsapp_payments_phone_index` (`phone`),
    KEY `whatsapp_payments_status_index` (`status`),
    KEY `whatsapp_payments_paystack_reference_index` (`paystack_reference`),
    KEY `whatsapp_payments_payment_reference_index` (`payment_reference`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Create `whatsapp_inquiries` table (if not already present on live)
CREATE TABLE IF NOT EXISTS `whatsapp_inquiries` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `phone` VARCHAR(30) NOT NULL,
    `name` VARCHAR(255) DEFAULT NULL,
    `country` VARCHAR(10) NOT NULL DEFAULT 'OTHER',
    `category` VARCHAR(50) NOT NULL DEFAULT 'inquiry',
    `service` VARCHAR(50) DEFAULT NULL,
    `message` TEXT NOT NULL,
    `reply_sent` TEXT DEFAULT NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'new',
    `forwarded_to_admin` TINYINT(1) NOT NULL DEFAULT 0,
    `admin_notes` TEXT DEFAULT NULL,
    `metadata` JSON DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `whatsapp_inquiries_phone_index` (`phone`),
    KEY `whatsapp_inquiries_country_index` (`country`),
    KEY `whatsapp_inquiries_category_index` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Seed / Update E-Commerce Hardware Store Products (`shop_products`)
UPDATE `shop_products`
SET `name` = 'Ray-Ban Meta Smart Glasses (Wayfarer - Matte Black)',
    `description` = 'Capture photos & 1080p video, livestream to Instagram/Facebook, listen to open-ear audio, and chat with Meta AI hands-free. Ultra-lightweight with UV protection.',
    `cost_price` = 38000.00,
    `selling_price` = 45000.00,
    `stock` = 8,
    `updated_at` = NOW()
WHERE `id` = 1 AND `name` LIKE '%Test%';

INSERT INTO `shop_products` (`name`, `description`, `cost_price`, `selling_price`, `stock`, `created_at`, `updated_at`)
SELECT * FROM (SELECT
    'MikroTik hEX S Gigabit Router (RB760iGS)' AS `name`,
    '5x Gigabit Ethernet ports, 1x SFP 1.25Gbps cage, Dual-Core 880MHz CPU, 256MB RAM, IPsec hardware acceleration. The ultimate compact router for ISP, hotspot, and office networks.' AS `description`,
    7800.00 AS `cost_price`,
    9500.00 AS `selling_price`,
    25 AS `stock`,
    NOW() AS `created_at`,
    NOW() AS `updated_at`
) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM `shop_products` WHERE `name` = 'MikroTik hEX S Gigabit Router (RB760iGS)') LIMIT 1;

INSERT INTO `shop_products` (`name`, `description`, `cost_price`, `selling_price`, `stock`, `created_at`, `updated_at`)
SELECT * FROM (SELECT
    'MikroTik hAP ax² Dual-Band WiFi 6 Router (C52iG-5HaxD2HaxD-TC)' AS `name`,
    'Next-gen WiFi 6 (802.11ax) speed with 5x Gigabit Ethernet ports, Quad-Core 864MHz ARM CPU, 1GB RAM, and PoE support. Super-fast wireless coverage with WPA3 security.' AS `description`,
    12500.00 AS `cost_price`,
    14800.00 AS `selling_price`,
    18 AS `stock`,
    NOW() AS `created_at`,
    NOW() AS `updated_at`
) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM `shop_products` WHERE `name` = 'MikroTik hAP ax² Dual-Band WiFi 6 Router (C52iG-5HaxD2HaxD-TC)') LIMIT 1;

INSERT INTO `shop_products` (`name`, `description`, `cost_price`, `selling_price`, `stock`, `created_at`, `updated_at`)
SELECT * FROM (SELECT
    'Ubiquiti UniFi U6-Pro WiFi 6 Indoor Access Point' AS `name`,
    'Enterprise-grade ceiling/wall AP featuring dual-band WiFi 6, 5.3 Gbps over-the-air throughput, and 300+ concurrent client capacity with seamless roaming.' AS `description`,
    21000.00 AS `cost_price`,
    24500.00 AS `selling_price`,
    12 AS `stock`,
    NOW() AS `created_at`,
    NOW() AS `updated_at`
) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM `shop_products` WHERE `name` = 'Ubiquiti UniFi U6-Pro WiFi 6 Indoor Access Point') LIMIT 1;

INSERT INTO `shop_products` (`name`, `description`, `cost_price`, `selling_price`, `stock`, `created_at`, `updated_at`)
SELECT * FROM (SELECT
    'MikroTik CRS326-24G-2S+RM 24-Port Gigabit Switch' AS `name`,
    '24x Gigabit RJ45 ports and 2x 10G SFP+ cages in a 1U rackmount chassis. Dual-boot SwOS/RouterOS for wire-speed Layer 2 switching and Layer 3 routing.' AS `description`,
    24000.00 AS `cost_price`,
    28000.00 AS `selling_price`,
    10 AS `stock`,
    NOW() AS `created_at`,
    NOW() AS `updated_at`
) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM `shop_products` WHERE `name` = 'MikroTik CRS326-24G-2S+RM 24-Port Gigabit Switch') LIMIT 1;

INSERT INTO `shop_products` (`name`, `description`, `cost_price`, `selling_price`, `stock`, `created_at`, `updated_at`)
SELECT * FROM (SELECT
    'Cat6 UTP Pure Copper Solid LAN Cable (305m Drum Roll)' AS `name`,
    'High-performance 23AWG 100% solid copper 550MHz Category 6 cable. Fluke-test passed, ideal for gigabit CCTV, PoE access points, and structured data cabling.' AS `description`,
    9800.00 AS `cost_price`,
    12500.00 AS `selling_price`,
    30 AS `stock`,
    NOW() AS `created_at`,
    NOW() AS `updated_at`
) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM `shop_products` WHERE `name` = 'Cat6 UTP Pure Copper Solid LAN Cable (305m Drum Roll)') LIMIT 1;

-- 4. Seed WebApp & Software Development Packages (UGX 500,000 to UGX 1,500,000 | KES 16,667 to KES 50,000)
INSERT INTO `shop_products` (`name`, `description`, `cost_price`, `selling_price`, `stock`, `created_at`, `updated_at`)
SELECT * FROM (SELECT
    'Corporate & Business Website Package' AS `name`,
    'Custom modern UI/UX design matching your brand, Google SEO optimization, WhatsApp chat integration, lead capture forms, Free SSL & custom company emails.' AS `description`,
    12000.00 AS `cost_price`,
    16667.00 AS `selling_price`,
    99 AS `stock`,
    NOW() AS `created_at`,
    NOW() AS `updated_at`
) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM `shop_products` WHERE `name` = 'Corporate & Business Website Package') LIMIT 1;

INSERT INTO `shop_products` (`name`, `description`, `cost_price`, `selling_price`, `stock`, `created_at`, `updated_at`)
SELECT * FROM (SELECT
    'E-Commerce Online Store WebApp Package' AS `name`,
    'Full online store with automated M-Pesa (Paystack) & MTN/Airtel Mobile Money (ioTec) checkout, product catalog, inventory management, and Admin sales dashboard.' AS `description`,
    20000.00 AS `cost_price`,
    30000.00 AS `selling_price`,
    99 AS `stock`,
    NOW() AS `created_at`,
    NOW() AS `updated_at`
) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM `shop_products` WHERE `name` = 'E-Commerce Online Store WebApp Package') LIMIT 1;

INSERT INTO `shop_products` (`name`, `description`, `cost_price`, `selling_price`, `stock`, `created_at`, `updated_at`)
SELECT * FROM (SELECT
    'Custom WebApp / SaaS & Portal Package' AS `name`,
    'Scalable custom web application, POS, or multi-tenant SaaS portal built with Laravel/React/Node.js, role-based dashboards, automated billing & APIs.' AS `description`,
    28000.00 AS `cost_price`,
    40000.00 AS `selling_price`,
    99 AS `stock`,
    NOW() AS `created_at`,
    NOW() AS `updated_at`
) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM `shop_products` WHERE `name` = 'Custom WebApp / SaaS & Portal Package') LIMIT 1;

INSERT INTO `shop_products` (`name`, `description`, `cost_price`, `selling_price`, `stock`, `created_at`, `updated_at`)
SELECT * FROM (SELECT
    'Enterprise Full-Stack Web & Mobile App Suite' AS `name`,
    'Complete enterprise software system with Android/iOS mobile app + cloud backend, payment gateway integration, analytics & dedicated engineering support.' AS `description`,
    35000.00 AS `cost_price`,
    50000.00 AS `selling_price`,
    99 AS `stock`,
    NOW() AS `created_at`,
    NOW() AS `updated_at`
) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM `shop_products` WHERE `name` = 'Enterprise Full-Stack Web & Mobile App Suite') LIMIT 1;

