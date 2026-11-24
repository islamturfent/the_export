-- THE EXPORT - PHASE 13: B2B MARKET INTELLIGENCE & TRADE ANALYTICS, EXPORT VISUALIZATION & CONVERSION METRICS

CREATE TABLE IF NOT EXISTS `analytics_events` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT UNSIGNED NOT NULL,
    `event_type` ENUM('showroom_view', 'product_view', 'pdf_download', 'inquiry_sent', 'rfq_quoted', 'rfq_won') NOT NULL,
    `reference_id` INT UNSIGNED NULL,
    `visitor_country` VARCHAR(3) DEFAULT 'DE',
    `visitor_ip` VARCHAR(45) NULL,
    `device_type` ENUM('desktop', 'mobile', 'tablet') DEFAULT 'desktop',
    `referrer_url` VARCHAR(255) NULL,
    `meta_data` JSON NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_ae_company_event` (`company_id`, `event_type`),
    KEY `idx_ae_created` (`created_at`),
    KEY `idx_ae_country` (`visitor_country`),
    CONSTRAINT `fk_ae_company` FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `daily_trade_metrics` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT UNSIGNED NOT NULL,
    `metric_date` DATE NOT NULL,
    `showroom_views` INT UNSIGNED DEFAULT 0,
    `product_views` INT UNSIGNED DEFAULT 0,
    `inquiries_received` INT UNSIGNED DEFAULT 0,
    `rfqs_quoted` INT UNSIGNED DEFAULT 0,
    `rfqs_won` INT UNSIGNED DEFAULT 0,
    `top_countries` JSON NULL,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_company_date` (`company_id`, `metric_date`),
    KEY `idx_dtm_date` (`metric_date`),
    CONSTRAINT `fk_dtm_company` FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
