-- ====================================================================
-- THE EXPORT - Phase 2 Migration
-- Company Storefront, Product Catalog, Dynamic Attributes & Search
-- ====================================================================

USE `the_export_db`;

-- 1. Categories Table (Hierarchical Sector/Category Taxonomy)
CREATE TABLE IF NOT EXISTS `categories` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `parent_id` INT UNSIGNED NULL,
    `name` VARCHAR(150) NOT NULL,
    `slug` VARCHAR(150) NOT NULL UNIQUE,
    `sector` ENUM('textile_apparel', 'machinery_industrial', 'food_agriculture', 'chemicals', 'consumer_goods', 'electronics', 'general') NOT NULL DEFAULT 'general',
    `icon` VARCHAR(50) NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_cat_parent` (`parent_id`),
    INDEX `idx_cat_sector` (`sector`),
    CONSTRAINT `fk_cat_parent` FOREIGN KEY (`parent_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Company Production Facilities (Factories, Warehouses, Capacities)
CREATE TABLE IF NOT EXISTS `company_facilities` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT UNSIGNED NOT NULL,
    `facility_name` VARCHAR(200) NOT NULL,
    `facility_type` ENUM('factory', 'warehouse', 'rd_center', 'showroom') NOT NULL DEFAULT 'factory',
    `country_code` VARCHAR(3) NOT NULL DEFAULT 'TR',
    `city` VARCHAR(100) NULL,
    `area_sqm` INT UNSIGNED NULL COMMENT 'Covered production area in square meters',
    `annual_capacity` VARCHAR(150) NULL,
    `worker_count` INT UNSIGNED NULL,
    `machinery_summary` TEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_facility_company` (`company_id`),
    CONSTRAINT `fk_facility_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Company Certifications & Standards (ISO, OEKO-TEX, GOTS, CE, etc.)
CREATE TABLE IF NOT EXISTS `company_certificates` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT UNSIGNED NOT NULL,
    `certificate_name` VARCHAR(150) NOT NULL,
    `issuer` VARCHAR(150) NULL,
    `certificate_number` VARCHAR(100) NULL,
    `issue_date` DATE NULL,
    `expiry_date` DATE NULL,
    `document_url` VARCHAR(255) NULL,
    `verification_status` ENUM('pending', 'verified', 'rejected') NOT NULL DEFAULT 'pending',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_cert_company` (`company_id`),
    CONSTRAINT `fk_cert_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Products Table (With Dynamic Industry Attributes)
CREATE TABLE IF NOT EXISTS `products` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT UNSIGNED NOT NULL,
    `category_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL UNIQUE,
    `sku` VARCHAR(100) NULL,
    `hs_code` VARCHAR(20) NULL COMMENT 'Harmonized System Customs Code',
    `description` TEXT NULL,
    `moq` INT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Minimum Order Quantity',
    `moq_unit` VARCHAR(50) NOT NULL DEFAULT 'pieces' COMMENT 'e.g. pieces, kg, meters, sets',
    `lead_time_days` INT UNSIGNED NOT NULL DEFAULT 14,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'USD',
    `base_price` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `image_url` VARCHAR(255) NULL,
    `dynamic_attributes` JSON NULL COMMENT 'Dynamic industry specific specs (textile gsm, machinery kw, etc.)',
    `status` ENUM('draft', 'published', 'archived') NOT NULL DEFAULT 'published',
    `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
    `view_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_prod_company` (`company_id`),
    INDEX `idx_prod_category` (`category_id`),
    INDEX `idx_prod_status` (`status`),
    INDEX `idx_prod_price` (`base_price`),
    INDEX `idx_prod_moq` (`moq`),
    CONSTRAINT `fk_prod_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_prod_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Product Variants (Color, Size, Specification Options)
CREATE TABLE IF NOT EXISTS `product_variants` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `product_id` INT UNSIGNED NOT NULL,
    `variant_name` VARCHAR(150) NOT NULL,
    `sku` VARCHAR(100) NULL,
    `attribute_values` JSON NULL COMMENT 'Key-value attributes e.g. color, size, weight',
    `additional_price` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `stock_quantity` INT NOT NULL DEFAULT 1000,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_var_product` (`product_id`),
    CONSTRAINT `fk_var_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Product Tiered Pricing (Wholesale Volume Discount Tiers)
CREATE TABLE IF NOT EXISTS `product_price_tiers` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `product_id` INT UNSIGNED NOT NULL,
    `min_quantity` INT UNSIGNED NOT NULL,
    `max_quantity` INT UNSIGNED NULL,
    `unit_price` DECIMAL(12, 2) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_tier_product` (`product_id`),
    CONSTRAINT `fk_tier_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Product Favorites / Wishlists
CREATE TABLE IF NOT EXISTS `product_favorites` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_fav_user_prod` (`user_id`, `product_id`),
    INDEX `idx_fav_user` (`user_id`),
    INDEX `idx_fav_prod` (`product_id`),
    CONSTRAINT `fk_fav_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_fav_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
