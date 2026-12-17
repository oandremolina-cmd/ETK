-- ETK Equipamentos — Schema MySQL (InnoDB / UTF8MB4)
-- Compatível com MySQL 5.7+, MySQL 8.0+ e MariaDB 10.3+ (GoDaddy cPanel)

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `site_settings` (
  `id` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `company_name` VARCHAR(160) NOT NULL DEFAULT 'ETK Equipamentos',
  `logo_url` VARCHAR(500) NOT NULL,
  `tagline` VARCHAR(300) NOT NULL DEFAULT '',
  `whatsapp_number` VARCHAR(32) NOT NULL DEFAULT '5511999999999',
  `whatsapp_display` VARCHAR(64) NOT NULL DEFAULT '(11) 99999-9999',
  `phone_display` VARCHAR(64) NOT NULL DEFAULT '(11) 4000-0000',
  `email` VARCHAR(160) NOT NULL DEFAULT 'contato@etkequipamentos.com.br',
  `support_email` VARCHAR(160) NOT NULL DEFAULT 'assistencia@etkequipamentos.com.br',
  `support_hours` VARCHAR(160) NOT NULL DEFAULT 'Segunda a Sexta, das 8h às 18h',
  `region_text` VARCHAR(255) NOT NULL DEFAULT 'Atendimento consultivo e entregas em todo o Brasil',
  `instagram_url` VARCHAR(500) NOT NULL DEFAULT 'https://instagram.com',
  `featured_product_id` VARCHAR(64) NULL,
  `home_first_category_id` VARCHAR(64) NULL,
  `home_second_category_id` VARCHAR(64) NULL,
  `trust_title` VARCHAR(200) NOT NULL DEFAULT 'Por que confiar na ETK',
  `trust_description` TEXT NOT NULL,
  `popup_active` TINYINT(1) NOT NULL DEFAULT 0,
  `popup_image_url` VARCHAR(500) NOT NULL DEFAULT '',
  `popup_link_url` VARCHAR(500) NOT NULL DEFAULT '',
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `trust_metrics` (
  `id` VARCHAR(64) NOT NULL,
  `position` TINYINT UNSIGNED NOT NULL,
  `metric_value` VARCHAR(80) NOT NULL,
  `metric_label` VARCHAR(200) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_trust_metrics_pos` (`position`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `slides` (
  `id` VARCHAR(64) NOT NULL,
  `position` TINYINT UNSIGNED NOT NULL,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `title` VARCHAR(180) NOT NULL DEFAULT '',
  `subtitle` TEXT NOT NULL,
  `cta_label` VARCHAR(120) NOT NULL DEFAULT '',
  `link_url` VARCHAR(500) NOT NULL DEFAULT '',
  `desktop_image_url` VARCHAR(500) NOT NULL DEFAULT '',
  `mobile_image_url` VARCHAR(500) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_slides_pos` (`position`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `categories` (
  `id` VARCHAR(64) NOT NULL,
  `slug` VARCHAR(140) NOT NULL,
  `name` VARCHAR(160) NOT NULL,
  `description` TEXT NOT NULL,
  `tech_fields_json` LONGTEXT NOT NULL,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `products` (
  `id` VARCHAR(64) NOT NULL,
  `slug` VARCHAR(160) NOT NULL,
  `code` VARCHAR(80) NOT NULL,
  `name` VARCHAR(200) NOT NULL,
  `category_id` VARCHAR(64) NOT NULL,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `badge` VARCHAR(80) NOT NULL DEFAULT '',
  `image_url` VARCHAR(500) NOT NULL,
  `short_description` TEXT NOT NULL,
  `stat1_label` VARCHAR(120) NOT NULL DEFAULT '',
  `stat1_value` VARCHAR(160) NOT NULL DEFAULT '',
  `stat2_label` VARCHAR(120) NOT NULL DEFAULT '',
  `stat2_value` VARCHAR(160) NOT NULL DEFAULT '',
  `specs_json` LONGTEXT NOT NULL,
  `tech_sheet_json` LONGTEXT NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_products_slug` (`slug`),
  KEY `idx_products_cat` (`category_id`),
  KEY `idx_products_code` (`code`),
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `parts` (
  `id` VARCHAR(64) NOT NULL,
  `product_id` VARCHAR(64) NOT NULL,
  `code` VARCHAR(80) NOT NULL,
  `name` VARCHAR(220) NOT NULL,
  `image_url` VARCHAR(500) NOT NULL DEFAULT '',
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_parts_prod` (`product_id`),
  CONSTRAINT `fk_parts_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `clients` (
  `id` VARCHAR(64) NOT NULL,
  `position` INT NOT NULL DEFAULT 1,
  `name` VARCHAR(160) NOT NULL,
  `logo_url` VARCHAR(500) NOT NULL,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_clients_pos` (`position`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `faqs` (
  `id` VARCHAR(64) NOT NULL,
  `position` TINYINT UNSIGNED NOT NULL,
  `question` VARCHAR(300) NOT NULL,
  `answer` TEXT NOT NULL,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_faqs_pos` (`position`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `admin_users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(80) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `full_name` VARCHAR(160) NOT NULL DEFAULT '',
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'editor', 'operador') NOT NULL DEFAULT 'editor',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `failed_login_attempts` INT UNSIGNED NOT NULL DEFAULT 0,
  `locked_until` DATETIME NULL,
  `last_login_at` DATETIME NULL,
  `password_changed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_admin_users_username` (`username`),
  UNIQUE KEY `uk_admin_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `admin_sessions` (
  `id` CHAR(64) NOT NULL,
  `admin_user_id` INT UNSIGNED NOT NULL,
  `csrf_token` CHAR(64) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL DEFAULT '',
  `user_agent` VARCHAR(255) NOT NULL DEFAULT '',
  `expires_at` DATETIME NOT NULL,
  `revoked_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sessions_user` (`admin_user_id`),
  KEY `idx_sessions_exp` (`expires_at`),
  CONSTRAINT `fk_sessions_user` FOREIGN KEY (`admin_user_id`) REFERENCES `admin_users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `login_rate_limits` (
  `ip_address` VARCHAR(45) NOT NULL,
  `attempts` INT UNSIGNED NOT NULL DEFAULT 0,
  `window_started_at` DATETIME NOT NULL,
  `blocked_until` DATETIME NULL,
  PRIMARY KEY (`ip_address`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_user_id` INT UNSIGNED NULL,
  `actor_username` VARCHAR(80) NOT NULL DEFAULT 'system',
  `action` VARCHAR(80) NOT NULL,
  `entity_type` VARCHAR(80) NOT NULL,
  `entity_id` VARCHAR(80) NOT NULL DEFAULT '',
  `details_json` LONGTEXT NULL,
  `ip_address` VARCHAR(45) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_created` (`created_at`),
  KEY `idx_audit_user` (`admin_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `catalog_snapshots` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_user_id` INT UNSIGNED NULL,
  `actor_username` VARCHAR(80) NOT NULL DEFAULT 'system',
  `summary` VARCHAR(200) NOT NULL DEFAULT '',
  `snapshot_json` LONGTEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_snapshots_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `representatives` (
  `id` VARCHAR(64) NOT NULL,
  `name` VARCHAR(160) NOT NULL,
  `phone` VARCHAR(40) NOT NULL,
  `email` VARCHAR(160) NOT NULL DEFAULT '',
  `gender` ENUM('masculino', 'feminino', 'outro') NOT NULL DEFAULT 'outro',
  `state_uf` VARCHAR(4) NOT NULL DEFAULT '',
  `city` VARCHAR(120) NOT NULL DEFAULT '',
  `region` VARCHAR(80) NOT NULL DEFAULT '',
  `has_commercial_exp` TINYINT(1) NOT NULL DEFAULT 0,
  `exp_period` VARCHAR(120) NOT NULL DEFAULT '',
  `food_equipment_exp` TINYINT(1) NOT NULL DEFAULT 0,
  `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `active` TINYINT(1) NOT NULL DEFAULT 0,
  `approved_by` INT UNSIGNED NULL,
  `approved_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rep_status_active` (`status`, `active`),
  KEY `idx_rep_region` (`region`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
