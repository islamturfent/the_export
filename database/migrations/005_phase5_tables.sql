-- ====================================================================
-- THE EXPORT - Phase 5 Migration
-- Representatives, Distributors & Regional Partner Network
-- ====================================================================

USE `the_export_db`;

-- 1. Agency Agreements Table (Üretici - Mümessil / Temsilcilik Anlaşmaları)
CREATE TABLE IF NOT EXISTS `agency_agreements` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `producer_company_id` INT UNSIGNED NOT NULL,
    `representative_company_id` INT UNSIGNED NOT NULL,
    `agreement_type` ENUM('exclusive', 'non_exclusive') NOT NULL DEFAULT 'non_exclusive',
    `authorized_countries` JSON NOT NULL COMMENT 'JSON array of ISO 2-letter country codes e.g. ["DE","AT","CH"]',
    `authorized_sectors` VARCHAR(255) NULL COMMENT 'Comma-separated sectors or categories authorized',
    `commission_type` ENUM('percentage', 'fixed') NOT NULL DEFAULT 'percentage',
    `commission_rate` DECIMAL(5, 2) NOT NULL DEFAULT 5.00 COMMENT 'Percentage e.g. 5.00% or fixed fee per transaction',
    `start_date` DATE NOT NULL,
    `end_date` DATE NOT NULL,
    `status` ENUM('pending', 'active', 'terminated', 'expired') NOT NULL DEFAULT 'pending',
    `contract_document_url` VARCHAR(255) NULL,
    `terms_conditions` TEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_agency_producer` (`producer_company_id`),
    INDEX `idx_agency_rep` (`representative_company_id`),
    INDEX `idx_agency_status` (`status`),
    INDEX `idx_agency_dates` (`start_date`, `end_date`),
    CONSTRAINT `fk_agency_producer` FOREIGN KEY (`producer_company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_agency_rep` FOREIGN KEY (`representative_company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Representative Payouts & Commission Ledger (Komisyon ve Hak Ediş Takibi)
CREATE TABLE IF NOT EXISTS `representative_payouts` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `agreement_id` INT UNSIGNED NOT NULL,
    `producer_company_id` INT UNSIGNED NOT NULL,
    `representative_company_id` INT UNSIGNED NOT NULL,
    `deal_id` INT UNSIGNED NULL,
    `order_reference` VARCHAR(100) NOT NULL,
    `deal_amount` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `commission_amount` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'USD',
    `status` ENUM('pending', 'approved', 'paid', 'disputed') NOT NULL DEFAULT 'pending',
    `payment_date` DATE NULL,
    `notes` TEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_payout_agreement` (`agreement_id`),
    INDEX `idx_payout_producer` (`producer_company_id`),
    INDEX `idx_payout_rep` (`representative_company_id`),
    INDEX `idx_payout_status` (`status`),
    CONSTRAINT `fk_payout_agreement` FOREIGN KEY (`agreement_id`) REFERENCES `agency_agreements` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_payout_producer` FOREIGN KEY (`producer_company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_payout_rep` FOREIGN KEY (`representative_company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_payout_deal` FOREIGN KEY (`deal_id`) REFERENCES `crm_deals` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
