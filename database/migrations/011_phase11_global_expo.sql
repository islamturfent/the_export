-- THE EXPORT - PHASE 11: MULTI-CURRENCY CONVERTER, MULTILINGUAL EXPANSION (TR, EN, DE, FR, ES, AR), GLOBAL SEO & DIGITAL TRADE FAIR PAVILION

CREATE TABLE IF NOT EXISTS `exchange_rates` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `currency_code` VARCHAR(3) NOT NULL,
    `currency_name` VARCHAR(50) NOT NULL,
    `symbol` VARCHAR(10) NOT NULL,
    `rate_to_usd` DECIMAL(14,6) NOT NULL,
    `is_base` TINYINT(1) DEFAULT 0,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_curr_code` (`currency_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed default initial live conversion rates (relative to USD)
INSERT INTO `exchange_rates` (`currency_code`, `currency_name`, `symbol`, `rate_to_usd`, `is_base`) VALUES
('USD', 'US Dollar', '$', 1.000000, 1),
('EUR', 'Euro', '€', 0.920000, 0),
('GBP', 'British Pound', '£', 0.790000, 0),
('TRY', 'Turkish Lira', '₺', 34.500000, 0),
('AED', 'UAE Dirham', 'د.إ', 3.672500, 0),
('CNY', 'Chinese Yuan', '¥', 7.240000, 0),
('JPY', 'Japanese Yen', '¥', 154.200000, 0)
ON DUPLICATE KEY UPDATE
    rate_to_usd = VALUES(rate_to_usd),
    updated_at = NOW();

CREATE TABLE IF NOT EXISTS `virtual_exhibitions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL,
    `tagline` VARCHAR(255) NULL,
    `description` TEXT NULL,
    `banner_image_url` VARCHAR(255) NULL,
    `start_date` DATE NOT NULL,
    `end_date` DATE NOT NULL,
    `status` ENUM('upcoming', 'live', 'ended') DEFAULT 'live',
    `featured_sector` VARCHAR(100) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_exhibition_slug` (`slug`),
    KEY `idx_ve_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `exhibition_halls` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `exhibition_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `hall_code` VARCHAR(50) NOT NULL,
    `capacity` INT DEFAULT 50,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_eh_exhibition` (`exhibition_id`),
    CONSTRAINT `fk_eh_exhibition` FOREIGN KEY (`exhibition_id`) REFERENCES `virtual_exhibitions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `exhibition_booths` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `hall_id` INT UNSIGNED NOT NULL,
    `company_id` INT UNSIGNED NOT NULL,
    `booth_number` VARCHAR(50) NOT NULL,
    `booth_tier` ENUM('standard', 'premium_gold', 'vip_pavilion') DEFAULT 'standard',
    `custom_banner_url` VARCHAR(255) NULL,
    `video_presentation_url` VARCHAR(255) NULL,
    `digital_catalog_url` VARCHAR(255) NULL,
    `featured_product_ids` JSON NULL,
    `live_status` ENUM('online', 'busy', 'offline') DEFAULT 'online',
    `visitor_count` INT UNSIGNED DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_hall_booth` (`hall_id`, `booth_number`),
    KEY `idx_eb_hall` (`hall_id`),
    KEY `idx_eb_company` (`company_id`),
    CONSTRAINT `fk_eb_hall` FOREIGN KEY (`hall_id`) REFERENCES `exhibition_halls`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_eb_company` FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
