-- ====================================================================
-- THE EXPORT - Phase 3 Migration
-- RFQs (Alım Talepleri), Quotation Management, Revisions & Notifications
-- ====================================================================

USE `the_export_db`;

-- 1. RFQs Table (Alım Talepleri Havuzu)
CREATE TABLE IF NOT EXISTS `rfqs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `category_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL UNIQUE,
    `quantity` DECIMAL(12, 2) NOT NULL,
    `quantity_unit` VARCHAR(50) NOT NULL DEFAULT 'pieces',
    `target_unit_price` DECIMAL(12, 2) NULL,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'USD',
    `incoterm` ENUM('FOB', 'CIF', 'EXW', 'DDP', 'CFR', 'FCA') NOT NULL DEFAULT 'FOB',
    `destination_country` VARCHAR(3) NOT NULL DEFAULT 'DE',
    `destination_city` VARCHAR(100) NULL,
    `delivery_deadline` DATE NULL,
    `technical_specifications` TEXT NOT NULL,
    `is_confidential` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Hides buyer company identity until quotation accepted',
    `access_type` ENUM('public_pool', 'invited_only') NOT NULL DEFAULT 'public_pool',
    `status` ENUM('draft', 'published', 'closed', 'awarded') NOT NULL DEFAULT 'published',
    `expires_at` DATE NOT NULL,
    `view_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_rfq_company` (`company_id`),
    INDEX `idx_rfq_category` (`category_id`),
    INDEX `idx_rfq_status` (`status`),
    INDEX `idx_rfq_expires` (`expires_at`),
    CONSTRAINT `fk_rfq_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_rfq_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_rfq_cat` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Quotations Table (Üretici / Tedarikçi Teklifleri)
CREATE TABLE IF NOT EXISTS `quotations` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `rfq_id` INT UNSIGNED NOT NULL,
    `supplier_company_id` INT UNSIGNED NOT NULL,
    `supplier_user_id` INT UNSIGNED NOT NULL,
    `version` INT UNSIGNED NOT NULL DEFAULT 1,
    `unit_price` DECIMAL(12, 2) NOT NULL,
    `total_price` DECIMAL(12, 2) NOT NULL,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'USD',
    `moq_offered` INT UNSIGNED NULL,
    `lead_time_days` INT UNSIGNED NOT NULL,
    `incoterm` ENUM('FOB', 'CIF', 'EXW', 'DDP', 'CFR', 'FCA') NOT NULL DEFAULT 'FOB',
    `payment_terms` VARCHAR(150) NOT NULL DEFAULT '30% Advance, 70% against B/L',
    `validity_date` DATE NOT NULL,
    `notes` TEXT NULL,
    `status` ENUM('submitted', 'revised', 'accepted', 'rejected', 'withdrawn') NOT NULL DEFAULT 'submitted',
    `rejection_reason` VARCHAR(255) NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_quote_rfq` (`rfq_id`),
    INDEX `idx_quote_supplier` (`supplier_company_id`),
    INDEX `idx_quote_status` (`status`),
    CONSTRAINT `fk_quote_rfq` FOREIGN KEY (`rfq_id`) REFERENCES `rfqs` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_quote_company` FOREIGN KEY (`supplier_company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_quote_user` FOREIGN KEY (`supplier_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Quotation Revisions Table (Teklif Revizyon Geçmişi)
CREATE TABLE IF NOT EXISTS `quotation_revisions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `quotation_id` INT UNSIGNED NOT NULL,
    `revision_number` INT UNSIGNED NOT NULL,
    `unit_price` DECIMAL(12, 2) NOT NULL,
    `total_price` DECIMAL(12, 2) NOT NULL,
    `lead_time_days` INT UNSIGNED NOT NULL,
    `notes` TEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_rev_quote` (`quotation_id`),
    CONSTRAINT `fk_rev_quote` FOREIGN KEY (`quotation_id`) REFERENCES `quotations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Notifications Table (Alıcı ve Tedarikçi Bildirimleri)
CREATE TABLE IF NOT EXISTS `notifications` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `company_id` INT UNSIGNED NULL,
    `title` VARCHAR(200) NOT NULL,
    `message` TEXT NOT NULL,
    `link` VARCHAR(255) NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_notif_user` (`user_id`),
    INDEX `idx_notif_read` (`is_read`),
    CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
