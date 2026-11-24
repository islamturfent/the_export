-- ====================================================================
-- THE EXPORT - Phase 6 Migration
-- Producer Website & API Integrations, Webhooks, SKU Sync & Embed Forms
-- ====================================================================

USE `the_export_db`;

-- 1. Producer API Keys Table
CREATE TABLE IF NOT EXISTS `company_api_keys` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `api_key` VARCHAR(64) NOT NULL UNIQUE,
    `api_secret_hash` VARCHAR(255) NOT NULL,
    `permissions` JSON NOT NULL COMMENT 'e.g. ["products:read","products:write","rfq:read","webhooks:manage"]',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `last_used_at` DATETIME NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_api_company` (`company_id`),
    INDEX `idx_api_key` (`api_key`),
    CONSTRAINT `fk_api_key_comp` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Webhooks Table
CREATE TABLE IF NOT EXISTS `company_webhooks` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT UNSIGNED NOT NULL,
    `url` VARCHAR(255) NOT NULL,
    `secret` VARCHAR(64) NOT NULL,
    `events` JSON NOT NULL COMMENT 'e.g. ["rfq.created","quotation.accepted","order.placed"]',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_webhook_company` (`company_id`),
    CONSTRAINT `fk_webhook_comp` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Webhook Deliveries Table
CREATE TABLE IF NOT EXISTS `webhook_deliveries` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `webhook_id` INT UNSIGNED NOT NULL,
    `event_type` VARCHAR(100) NOT NULL,
    `payload` JSON NOT NULL,
    `response_code` INT NULL,
    `response_body` TEXT NULL,
    `status` ENUM('success', 'failed') NOT NULL DEFAULT 'success',
    `delivered_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_deliv_webhook` (`webhook_id`),
    INDEX `idx_deliv_event` (`event_type`),
    CONSTRAINT `fk_deliv_webhook` FOREIGN KEY (`webhook_id`) REFERENCES `company_webhooks` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Integration Logs Table (API call history & error records)
CREATE TABLE IF NOT EXISTS `integration_logs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT UNSIGNED NOT NULL,
    `api_key_id` INT UNSIGNED NULL,
    `endpoint` VARCHAR(255) NOT NULL,
    `method` VARCHAR(10) NOT NULL DEFAULT 'POST',
    `status_code` INT NOT NULL DEFAULT 200,
    `request_payload` JSON NULL,
    `response_payload` JSON NULL,
    `error_message` TEXT NULL,
    `ip_address` VARCHAR(45) NOT NULL DEFAULT '127.0.0.1',
    `duration_ms` INT NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_intlog_company` (`company_id`),
    INDEX `idx_intlog_status` (`status_code`),
    CONSTRAINT `fk_intlog_comp` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_intlog_key` FOREIGN KEY (`api_key_id`) REFERENCES `company_api_keys` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. External Website Inquiries Table (Embedded web forms on producer website)
CREATE TABLE IF NOT EXISTS `external_inquiries` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NULL,
    `source_domain` VARCHAR(255) NULL,
    `buyer_name` VARCHAR(150) NOT NULL,
    `buyer_email` VARCHAR(191) NOT NULL,
    `buyer_phone` VARCHAR(50) NULL,
    `buyer_country` VARCHAR(3) NOT NULL DEFAULT 'DE',
    `quantity` INT NOT NULL DEFAULT 1,
    `target_price` DECIMAL(12, 2) NULL,
    `message` TEXT NOT NULL,
    `status` ENUM('new', 'contacted', 'converted_to_rfq', 'archived') NOT NULL DEFAULT 'new',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_extinq_company` (`company_id`),
    INDEX `idx_extinq_status` (`status`),
    CONSTRAINT `fk_extinq_comp` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_extinq_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
