-- THE EXPORT - PHASE 12: MANUFACTURER B2B SUBSCRIPTIONS, BILLING & SPONSORED PROMOTIONS

CREATE TABLE IF NOT EXISTS `subscription_plans` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(50) NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `monthly_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `annual_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'USD',
    `product_limit` INT NOT NULL DEFAULT 5,
    `rfq_monthly_limit` INT NOT NULL DEFAULT 10,
    `features` JSON NOT NULL,
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_plan_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed Standard B2B Tier Plans
INSERT INTO `subscription_plans` (`code`, `name`, `monthly_price`, `annual_price`, `currency`, `product_limit`, `rfq_monthly_limit`, `features`, `is_active`) VALUES
('freemium', 'Community Supplier', 0.00, 0.00, 'USD', 5, 5, '["5 Active Products in Directory", "Public RFQ Browsing", "Standard Direct Messaging", "Community Marketplace Listing"]', 1),
('gold_verified', 'Gold Verified Exporter', 199.00, 1990.00, 'USD', 100, 50, '["Gold Verified Trust Badge", "100 Active Catalog Products", "Instant RFQ Bidding Alerts", "Priority Directory Search Placement", "Digital PDF Catalog Generator", "Verified Factory Audit Review", "Multi-Currency Pricing"]', 1),
('enterprise_global', 'Enterprise Global Exporter', 599.00, 5990.00, 'USD', -1, -1, '["Unlimited Catalog Products", "Unlimited RFQ Bidding Quotes", "VIP Virtual Expo Pavilion Stand", "Dedicated Export Account Manager", "Two-way ERP & Webhook API Access", "Escrow Vault & Factoring Access", "Sponsored Search Top Placement", "Multi-User Sales Team Roles"]', 1)
ON DUPLICATE KEY UPDATE
    monthly_price = VALUES(monthly_price),
    annual_price = VALUES(annual_price),
    features = VALUES(features);

CREATE TABLE IF NOT EXISTS `company_subscriptions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT UNSIGNED NOT NULL,
    `plan_id` INT UNSIGNED NOT NULL,
    `billing_cycle` ENUM('monthly', 'annual') DEFAULT 'monthly',
    `status` ENUM('active', 'past_due', 'cancelled', 'trialing') DEFAULT 'active',
    `started_at` DATE NOT NULL,
    `expires_at` DATE NOT NULL,
    `auto_renew` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_company_subscription` (`company_id`),
    KEY `idx_cs_status` (`status`),
    CONSTRAINT `fk_cs_company` FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_cs_plan` FOREIGN KEY (`plan_id`) REFERENCES `subscription_plans`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `subscription_invoices` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT UNSIGNED NOT NULL,
    `invoice_number` VARCHAR(50) NOT NULL,
    `plan_id` INT UNSIGNED NOT NULL,
    `amount` DECIMAL(10,2) NOT NULL,
    `tax_amount` DECIMAL(10,2) DEFAULT 0.00,
    `total_amount` DECIMAL(10,2) NOT NULL,
    `currency` VARCHAR(3) DEFAULT 'USD',
    `billing_cycle` ENUM('monthly', 'annual') DEFAULT 'monthly',
    `payment_method` ENUM('bank_wire', 'credit_card', 'enterprise_wallet') DEFAULT 'bank_wire',
    `payment_reference` VARCHAR(100) NULL,
    `status` ENUM('paid', 'pending', 'cancelled') DEFAULT 'pending',
    `issued_date` DATE NOT NULL,
    `paid_date` DATE NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_inv_number` (`invoice_number`),
    KEY `idx_si_company` (`company_id`),
    KEY `idx_si_status` (`status`),
    CONSTRAINT `fk_si_company` FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_si_plan` FOREIGN KEY (`plan_id`) REFERENCES `subscription_plans`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `featured_promotions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NULL,
    `campaign_name` VARCHAR(150) NOT NULL,
    `placement_type` ENUM('homepage_banner', 'category_top', 'search_sponsored') NOT NULL,
    `budget` DECIMAL(10,2) NOT NULL DEFAULT 100.00,
    `spent` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `impressions` INT UNSIGNED DEFAULT 0,
    `clicks` INT UNSIGNED DEFAULT 0,
    `start_date` DATE NOT NULL,
    `end_date` DATE NOT NULL,
    `status` ENUM('active', 'paused', 'completed') DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_fp_company` (`company_id`),
    KEY `idx_fp_product` (`product_id`),
    KEY `idx_fp_status` (`status`),
    CONSTRAINT `fk_fp_company` FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_fp_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
