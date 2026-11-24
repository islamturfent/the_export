-- THE EXPORT - PHASE 10: AUTONOMOUS B2B WORKFLOWS, AUTOMATED LEAD MATCHING & PIPELINE AUTOMATIONS
-- Multi-Tenant B2B Workflow Automation Engine & Match Radar

CREATE TABLE IF NOT EXISTS `lead_routing_rules` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT UNSIGNED NOT NULL,
    `rule_name` VARCHAR(150) NOT NULL,
    `event_trigger` ENUM('new_rfq', 'new_inquiry', 'deal_created') DEFAULT 'new_rfq',
    `country_code` VARCHAR(10) NULL,
    `category_id` INT UNSIGNED NULL,
    `min_value` DECIMAL(12,2) DEFAULT 0.00,
    `assigned_user_id` INT UNSIGNED NULL,
    `priority` INT DEFAULT 1,
    `status` ENUM('active', 'paused') DEFAULT 'active',
    `action_type` VARCHAR(50) DEFAULT 'auto_assign',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY `idx_lrr_company` (`company_id`),
    KEY `idx_lrr_status` (`status`),
    CONSTRAINT `fk_lrr_company` FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pipeline_automations` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(150) NOT NULL,
    `trigger_event` ENUM('quote_unanswered_3d', 'deal_idle_7d', 'sample_delivered_3d', 'order_shipped') NOT NULL,
    `action_type` ENUM('create_task', 'send_notification', 'apply_discount', 'escalate') NOT NULL,
    `action_payload` JSON NULL,
    `status` ENUM('active', 'paused') DEFAULT 'active',
    `execution_count` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY `idx_pa_company` (`company_id`),
    KEY `idx_pa_trigger` (`trigger_event`),
    CONSTRAINT `fk_pa_company` FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `automation_logs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT UNSIGNED NOT NULL,
    `automation_type` VARCHAR(50) NOT NULL,
    `reference_id` INT UNSIGNED NULL,
    `action_executed` VARCHAR(150) NOT NULL,
    `status` ENUM('success', 'failed', 'skipped') DEFAULT 'success',
    `details` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_al_company` (`company_id`),
    KEY `idx_al_type` (`automation_type`),
    CONSTRAINT `fk_al_company` FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lead_match_scores` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `supplier_company_id` INT UNSIGNED NOT NULL,
    `rfq_id` INT UNSIGNED NOT NULL,
    `match_score` INT NOT NULL,
    `match_reasons` JSON NULL,
    `status` ENUM('new', 'reviewed', 'quoted', 'dismissed') DEFAULT 'new',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_supplier_rfq` (`supplier_company_id`, `rfq_id`),
    KEY `idx_lms_supplier` (`supplier_company_id`),
    KEY `idx_lms_score` (`match_score`),
    CONSTRAINT `fk_lms_supplier` FOREIGN KEY (`supplier_company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_lms_rfq` FOREIGN KEY (`rfq_id`) REFERENCES `rfqs`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
