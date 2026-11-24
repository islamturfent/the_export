-- ====================================================================
-- THE EXPORT - Phase 4 Migration
-- Messaging, Conversations, Private Tenant CRM Pipeline & Tasks
-- ====================================================================

USE `the_export_db`;

-- 1. Conversations Table
CREATE TABLE IF NOT EXISTS `conversations` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_a_id` INT UNSIGNED NOT NULL,
    `company_b_id` INT UNSIGNED NOT NULL,
    `context_type` ENUM('direct', 'product', 'rfq') NOT NULL DEFAULT 'direct',
    `context_id` INT UNSIGNED NULL,
    `subject` VARCHAR(255) NOT NULL,
    `last_message_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_conv_comp_a` (`company_a_id`),
    INDEX `idx_conv_comp_b` (`company_b_id`),
    INDEX `idx_conv_last_msg` (`last_message_at`),
    CONSTRAINT `fk_conv_comp_a` FOREIGN KEY (`company_a_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_conv_comp_b` FOREIGN KEY (`company_b_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Messages Table
CREATE TABLE IF NOT EXISTS `messages` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `conversation_id` INT UNSIGNED NOT NULL,
    `sender_company_id` INT UNSIGNED NOT NULL,
    `sender_user_id` INT UNSIGNED NOT NULL,
    `message` TEXT NOT NULL,
    `attachment_url` VARCHAR(255) NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_msg_conv` (`conversation_id`),
    INDEX `idx_msg_sender_comp` (`sender_company_id`),
    INDEX `idx_msg_read` (`is_read`),
    CONSTRAINT `fk_msg_conv` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_msg_sender_comp` FOREIGN KEY (`sender_company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_msg_sender_user` FOREIGN KEY (`sender_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. CRM Customers Table (Strict Tenant Isolation)
CREATE TABLE IF NOT EXISTS `crm_customers` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT UNSIGNED NOT NULL COMMENT 'Owner Tenant Company',
    `target_company_id` INT UNSIGNED NULL COMMENT 'Optional link to registered company in directory',
    `customer_name` VARCHAR(255) NOT NULL,
    `contact_person` VARCHAR(150) NULL,
    `email` VARCHAR(191) NULL,
    `phone` VARCHAR(50) NULL,
    `country_code` VARCHAR(3) NOT NULL DEFAULT 'TR',
    `city` VARCHAR(100) NULL,
    `assigned_user_id` INT UNSIGNED NULL,
    `status` ENUM('lead', 'prospect', 'active_client', 'inactive') NOT NULL DEFAULT 'lead',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_crm_cust_company` (`company_id`),
    INDEX `idx_crm_cust_assigned` (`assigned_user_id`),
    INDEX `idx_crm_cust_status` (`status`),
    CONSTRAINT `fk_crm_cust_comp` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_crm_cust_assigned` FOREIGN KEY (`assigned_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. CRM Deals Table (Pipeline Opportunities)
CREATE TABLE IF NOT EXISTS `crm_deals` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT UNSIGNED NOT NULL,
    `customer_id` INT UNSIGNED NOT NULL,
    `assigned_user_id` INT UNSIGNED NULL,
    `title` VARCHAR(255) NOT NULL,
    `value` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'USD',
    `stage` ENUM('lead', 'contacted', 'interested', 'meeting', 'quotation', 'negotiation', 'won', 'lost') NOT NULL DEFAULT 'lead',
    `expected_close_date` DATE NULL,
    `win_probability` INT NOT NULL DEFAULT 20,
    `lost_reason` VARCHAR(255) NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_deal_company` (`company_id`),
    INDEX `idx_deal_customer` (`customer_id`),
    INDEX `idx_deal_stage` (`stage`),
    CONSTRAINT `fk_deal_comp` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_deal_cust` FOREIGN KEY (`customer_id`) REFERENCES `crm_customers` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_deal_user` FOREIGN KEY (`assigned_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. CRM Tasks Table (Görev ve Hatırlatmalar)
CREATE TABLE IF NOT EXISTS `crm_tasks` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT UNSIGNED NOT NULL,
    `deal_id` INT UNSIGNED NULL,
    `customer_id` INT UNSIGNED NULL,
    `assigned_user_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT NULL,
    `due_date` DATETIME NOT NULL,
    `is_completed` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_task_company` (`company_id`),
    INDEX `idx_task_assigned` (`assigned_user_id`),
    INDEX `idx_task_due` (`due_date`),
    CONSTRAINT `fk_task_comp` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_task_user` FOREIGN KEY (`assigned_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. CRM Activities Table (Görüşme ve Takip Geçmişi)
CREATE TABLE IF NOT EXISTS `crm_activities` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT UNSIGNED NOT NULL,
    `customer_id` INT UNSIGNED NOT NULL,
    `deal_id` INT UNSIGNED NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `activity_type` ENUM('note', 'call', 'meeting', 'email') NOT NULL DEFAULT 'note',
    `summary` VARCHAR(255) NOT NULL,
    `details` TEXT NULL,
    `activity_date` DATETIME NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_act_company` (`company_id`),
    INDEX `idx_act_customer` (`customer_id`),
    INDEX `idx_act_deal` (`deal_id`),
    CONSTRAINT `fk_act_comp` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_act_cust` FOREIGN KEY (`customer_id`) REFERENCES `crm_customers` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_act_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
