-- =====================================================================
-- TEFA JOSS - skema database manual (cadangan jika `php artisan migrate` bermasalah)
-- Aman dijalankan berulang kali. Impor lewat phpMyAdmin (aaPanel) pada database aplikasi.
-- Syarat: tabel `users` bawaan Laravel sudah ada (php artisan migrate).
-- Urutan: kolom users -> plans -> orders -> services -> invoices.
-- Foreign key dibuat oleh migration (opsional); aplikasi berjalan tanpa FK.
-- =====================================================================

-- 1) Kolom tambahan di users (hanya jika belum ada)
SET @s = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'role') = 0,
    'ALTER TABLE `users` ADD COLUMN `role` VARCHAR(20) NOT NULL DEFAULT ''customer''', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @s = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'customer_type') = 0,
    'ALTER TABLE `users` ADD COLUMN `customer_type` VARCHAR(20) NOT NULL DEFAULT ''public''', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- 2) plans
CREATE TABLE IF NOT EXISTS `plans` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `type` VARCHAR(20) NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `description` VARCHAR(255) NULL,
  `cpu_cores` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `ram_mb` INT UNSIGNED NOT NULL DEFAULT 1024,
  `disk_gb` INT UNSIGNED NOT NULL DEFAULT 10,
  `price_monthly` INT UNSIGNED NOT NULL,
  `internal_price_monthly` INT UNSIGNED NULL,
  `proxmox_template_id` INT UNSIGNED NULL,
  `php_version` VARCHAR(10) NOT NULL DEFAULT '82',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3) orders
CREATE TABLE IF NOT EXISTS `orders` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `plan_id` BIGINT UNSIGNED NOT NULL,
  `cycle_months` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `label` VARCHAR(100) NOT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `orders_user_id_index` (`user_id`),
  KEY `orders_plan_id_index` (`plan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4) services
CREATE TABLE IF NOT EXISTS `services` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `plan_id` BIGINT UNSIGNED NOT NULL,
  `order_id` BIGINT UNSIGNED NOT NULL,
  `type` VARCHAR(20) NOT NULL,
  `label` VARCHAR(100) NOT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
  `ip_address` VARCHAR(45) NULL,
  `proxmox_vmid` INT UNSIGNED NULL,
  `aapanel_site_id` INT UNSIGNED NULL,
  `credentials` TEXT NULL,
  `provision_error` TEXT NULL,
  `activated_at` DATETIME NULL DEFAULT NULL,
  `expires_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `services_user_id_index` (`user_id`),
  KEY `services_plan_id_index` (`plan_id`),
  KEY `services_order_id_index` (`order_id`),
  KEY `services_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5) invoices
CREATE TABLE IF NOT EXISTS `invoices` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `number` VARCHAR(40) NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `order_id` BIGINT UNSIGNED NOT NULL,
  `service_id` BIGINT UNSIGNED NULL,
  `amount` BIGINT UNSIGNED NOT NULL,
  `status` VARCHAR(30) NOT NULL DEFAULT 'unpaid',
  `proof_path` VARCHAR(255) NULL,
  `admin_note` TEXT NULL,
  `due_at` DATETIME NOT NULL,
  `paid_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoices_number_unique` (`number`),
  KEY `invoices_user_id_index` (`user_id`),
  KEY `invoices_order_id_index` (`order_id`),
  KEY `invoices_service_id_index` (`service_id`),
  KEY `invoices_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
