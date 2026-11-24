-- ====================================================================
-- THE EXPORT - Phase 9 Migration
-- Escrow Accounts, Trade Finance & Factoring, Wallets & Disputes
-- ====================================================================

USE `the_export_db`;

-- 1. Escrow Accounts Table
CREATE TABLE IF NOT EXISTS `escrow_accounts` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT UNSIGNED NOT NULL UNIQUE,
    `buyer_company_id` INT UNSIGNED NOT NULL,
    `supplier_company_id` INT UNSIGNED NOT NULL,
    `total_amount` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    `held_amount` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    `released_amount` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    `refunded_amount` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'USD',
    `status` ENUM('pending_deposit', 'funded', 'partially_released', 'fully_released', 'disputed', 'refunded') NOT NULL DEFAULT 'pending_deposit',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_esc_buyer` (`buyer_company_id`),
    INDEX `idx_esc_supplier` (`supplier_company_id`),
    INDEX `idx_esc_status` (`status`),
    CONSTRAINT `fk_esc_ord` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_esc_buyer` FOREIGN KEY (`buyer_company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_esc_supplier` FOREIGN KEY (`supplier_company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Escrow Transactions Ledger Table
CREATE TABLE IF NOT EXISTS `escrow_transactions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `escrow_account_id` INT UNSIGNED NOT NULL,
    `order_milestone_id` INT UNSIGNED NULL,
    `transaction_type` ENUM('deposit', 'milestone_release', 'refund', 'fee') NOT NULL,
    `amount` DECIMAL(14, 2) NOT NULL,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'USD',
    `reference_code` VARCHAR(50) NOT NULL UNIQUE,
    `initiated_by` INT UNSIGNED NOT NULL,
    `status` ENUM('pending', 'completed', 'cancelled') NOT NULL DEFAULT 'completed',
    `notes` TEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_etx_escrow` (`escrow_account_id`),
    INDEX `idx_etx_ref` (`reference_code`),
    CONSTRAINT `fk_etx_esc` FOREIGN KEY (`escrow_account_id`) REFERENCES `escrow_accounts` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_etx_user` FOREIGN KEY (`initiated_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Trade Finance & Factoring Applications Table
CREATE TABLE IF NOT EXISTS `trade_finance_applications` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT UNSIGNED NOT NULL,
    `order_id` INT UNSIGNED NULL,
    `application_type` ENUM('invoice_factoring', 'pre_shipment_finance', 'letter_of_credit_discounting') NOT NULL DEFAULT 'invoice_factoring',
    `requested_amount` DECIMAL(14, 2) NOT NULL,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'USD',
    `invoice_amount` DECIMAL(14, 2) NOT NULL,
    `repayment_term_days` INT UNSIGNED NOT NULL DEFAULT 90,
    `status` ENUM('submitted', 'under_review', 'approved', 'funded', 'rejected', 'repaid') NOT NULL DEFAULT 'submitted',
    `approved_amount` DECIMAL(14, 2) NULL,
    `interest_rate_pct` DECIMAL(5, 2) NULL,
    `funding_partner` VARCHAR(150) NULL COMMENT 'e.g. European Export Bank / B2B Trade Fund',
    `documents` JSON NULL,
    `notes` TEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_tfa_comp` (`company_id`),
    INDEX `idx_tfa_order` (`order_id`),
    INDEX `idx_tfa_status` (`status`),
    CONSTRAINT `fk_tfa_comp` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_tfa_ord` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Multi-Currency Wallets Table
CREATE TABLE IF NOT EXISTS `wallets` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT UNSIGNED NOT NULL UNIQUE,
    `balance_usd` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    `balance_eur` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    `balance_gbp` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    `balance_try` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    `status` ENUM('active', 'frozen') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_wal_comp` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Wallet Transactions Ledger Table
CREATE TABLE IF NOT EXISTS `wallet_transactions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `wallet_id` INT UNSIGNED NOT NULL,
    `company_id` INT UNSIGNED NOT NULL,
    `type` ENUM('deposit', 'withdrawal', 'escrow_payout', 'finance_disbursement', 'refund', 'fee') NOT NULL,
    `amount` DECIMAL(14, 2) NOT NULL,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'USD',
    `balance_after` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    `reference` VARCHAR(100) NOT NULL,
    `status` ENUM('completed', 'pending', 'cancelled') NOT NULL DEFAULT 'completed',
    `notes` TEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_wtx_wallet` (`wallet_id`),
    INDEX `idx_wtx_company` (`company_id`),
    CONSTRAINT `fk_wtx_wal` FOREIGN KEY (`wallet_id`) REFERENCES `wallets` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_wtx_comp` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Commercial Order Disputes & Arbitration Table
CREATE TABLE IF NOT EXISTS `order_disputes` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT UNSIGNED NOT NULL,
    `complainant_company_id` INT UNSIGNED NOT NULL,
    `respondent_company_id` INT UNSIGNED NOT NULL,
    `dispute_reason` ENUM('quality_defect', 'non_delivery', 'shipment_delay', 'incorrect_quantity', 'documentation_failure') NOT NULL DEFAULT 'quality_defect',
    `claimed_amount` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'USD',
    `status` ENUM('opened', 'in_mediation', 'settled_full_refund', 'settled_partial_refund', 'dismissed') NOT NULL DEFAULT 'opened',
    `description` TEXT NOT NULL,
    `evidence_files` JSON NULL,
    `arbitrator_notes` TEXT NULL,
    `settlement_amount` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    `settled_at` DATETIME NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_od_order` (`order_id`),
    INDEX `idx_od_comp` (`complainant_company_id`),
    INDEX `idx_od_status` (`status`),
    CONSTRAINT `fk_od_ord` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_od_comp` FOREIGN KEY (`complainant_company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_od_resp` FOREIGN KEY (`respondent_company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
