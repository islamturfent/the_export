-- ====================================================================
-- THE EXPORT - Phase 7 Migration
-- Batch Catalog Management, Bulk CSV Imports & Country Collections
-- ====================================================================

USE `the_export_db`;

-- 1. Product Collections (Country-specific & Private Customer Collections)
CREATE TABLE IF NOT EXISTS `product_collections` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `slug` VARCHAR(191) NOT NULL,
    `description` TEXT NULL,
    `target_country` VARCHAR(3) NULL COMMENT 'ISO Country code e.g. DE, US, FR, or NULL for global',
    `target_customer_id` INT UNSIGNED NULL COMMENT 'Optional private customer link from crm_customers',
    `access_type` ENUM('public', 'private_link', 'customer_only') NOT NULL DEFAULT 'public',
    `access_token` VARCHAR(64) NOT NULL UNIQUE,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_coll_company` (`company_id`),
    INDEX `idx_coll_slug` (`slug`),
    INDEX `idx_coll_token` (`access_token`),
    INDEX `idx_coll_country` (`target_country`),
    CONSTRAINT `fk_coll_comp` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_coll_cust` FOREIGN KEY (`target_customer_id`) REFERENCES `crm_customers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Collection Products (Join table with custom pricing override per market)
CREATE TABLE IF NOT EXISTS `collection_products` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `collection_id` INT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NOT NULL,
    `custom_price` DECIMAL(12, 2) NULL COMMENT 'Optional special price for this collection / country',
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_cp_coll` (`collection_id`),
    INDEX `idx_cp_prod` (`product_id`),
    CONSTRAINT `fk_cp_coll` FOREIGN KEY (`collection_id`) REFERENCES `product_collections` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_cp_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Batch Import Logs (Audit trail for CSV / Excel uploads)
CREATE TABLE IF NOT EXISTS `batch_import_logs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT UNSIGNED NOT NULL,
    `filename` VARCHAR(255) NOT NULL,
    `total_rows` INT NOT NULL DEFAULT 0,
    `imported_count` INT NOT NULL DEFAULT 0,
    `updated_count` INT NOT NULL DEFAULT 0,
    `failed_count` INT NOT NULL DEFAULT 0,
    `error_report` JSON NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_bil_company` (`company_id`),
    CONSTRAINT `fk_bil_comp` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
