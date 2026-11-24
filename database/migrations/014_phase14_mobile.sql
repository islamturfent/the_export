-- Migration 014: Mobile Optimization, Device Tokens & Flutter REST API Auth
-- Phase 14: Mobile Engine & PWA Infrastructure

CREATE TABLE IF NOT EXISTS `mobile_auth_tokens` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `company_id` INT NOT NULL,
    `token` VARCHAR(80) NOT NULL UNIQUE,
    `name` VARCHAR(100) NOT NULL DEFAULT 'Mobile App Session',
    `device_uuid` VARCHAR(100) NULL,
    `last_used_at` DATETIME NULL,
    `expires_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_token` (`token`),
    INDEX `idx_user_company` (`user_id`, `company_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `mobile_device_tokens` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `company_id` INT NOT NULL,
    `device_uuid` VARCHAR(100) NOT NULL,
    `platform` ENUM('ios', 'android', 'web') NOT NULL DEFAULT 'android',
    `push_token` TEXT NULL,
    `device_model` VARCHAR(100) NULL,
    `app_version` VARCHAR(50) NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `last_active_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL,
    INDEX `idx_user_company` (`user_id`, `company_id`),
    INDEX `idx_device_uuid` (`device_uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
