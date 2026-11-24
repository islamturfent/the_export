-- ====================================================================
-- THE EXPORT - Phase 8 Migration
-- Orders, Sample Requests, Quality Inspections & Logistics Tracking
-- ====================================================================

USE `the_export_db`;

-- 1. Sample Requests Table
CREATE TABLE IF NOT EXISTS `sample_requests` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `sample_number` VARCHAR(30) NOT NULL UNIQUE,
    `buyer_company_id` INT UNSIGNED NOT NULL,
    `supplier_company_id` INT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NOT NULL,
    `requested_by` INT UNSIGNED NOT NULL,
    `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
    `unit` VARCHAR(20) NOT NULL DEFAULT 'pieces',
    `custom_specifications` TEXT NULL,
    `shipping_address` TEXT NOT NULL,
    `country_code` VARCHAR(3) NOT NULL,
    `cost_type` ENUM('free', 'buyer_pays_courier', 'sample_fee_applies') NOT NULL DEFAULT 'buyer_pays_courier',
    `sample_fee` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'USD',
    `status` ENUM('requested', 'approved', 'preparing', 'shipped', 'delivered', 'evaluated', 'rejected') NOT NULL DEFAULT 'requested',
    `courier_name` VARCHAR(100) NULL,
    `tracking_number` VARCHAR(100) NULL,
    `shipped_at` DATETIME NULL,
    `delivered_at` DATETIME NULL,
    `evaluation_result` ENUM('accepted_for_bulk', 'revision_required', 'rejected') NULL,
    `evaluation_feedback` TEXT NULL,
    `evaluated_at` DATETIME NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_sr_buyer` (`buyer_company_id`),
    INDEX `idx_sr_supplier` (`supplier_company_id`),
    INDEX `idx_sr_product` (`product_id`),
    INDEX `idx_sr_status` (`status`),
    CONSTRAINT `fk_sr_buyer` FOREIGN KEY (`buyer_company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_sr_supplier` FOREIGN KEY (`supplier_company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_sr_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_sr_user` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Commercial Export Orders Table
CREATE TABLE IF NOT EXISTS `orders` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_number` VARCHAR(30) NOT NULL UNIQUE,
    `buyer_company_id` INT UNSIGNED NOT NULL,
    `supplier_company_id` INT UNSIGNED NOT NULL,
    `created_by` INT UNSIGNED NOT NULL,
    `rfq_id` INT UNSIGNED NULL,
    `quotation_id` INT UNSIGNED NULL,
    `total_amount` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'USD',
    `incoterm` ENUM('EXW', 'FCA', 'FAS', 'FOB', 'CFR', 'CIF', 'CPT', 'CIP', 'DAP', 'DPU', 'DDP') NOT NULL DEFAULT 'FOB',
    `payment_terms` ENUM('100_advance', '30_advance_70_bl', '20_advance_80_ready', 'lc_at_sight', 'net_30', 'net_60') NOT NULL DEFAULT '30_advance_70_bl',
    `production_start_date` DATE NULL,
    `target_completion_date` DATE NULL,
    `destination_country` VARCHAR(3) NOT NULL,
    `destination_port` VARCHAR(150) NULL,
    `notes` TEXT NULL,
    `status` ENUM('draft', 'confirmed', 'in_production', 'quality_check', 'ready_for_shipment', 'in_transit', 'customs_clearance', 'delivered', 'completed', 'cancelled') NOT NULL DEFAULT 'draft',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_ord_buyer` (`buyer_company_id`),
    INDEX `idx_ord_supplier` (`supplier_company_id`),
    INDEX `idx_ord_status` (`status`),
    INDEX `idx_ord_number` (`order_number`),
    CONSTRAINT `fk_ord_buyer` FOREIGN KEY (`buyer_company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ord_supplier` FOREIGN KEY (`supplier_company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ord_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ord_rfq` FOREIGN KEY (`rfq_id`) REFERENCES `rfqs` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_ord_quote` FOREIGN KEY (`quotation_id`) REFERENCES `quotations` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Order Items Table
CREATE TABLE IF NOT EXISTS `order_items` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NULL,
    `title` VARCHAR(255) NOT NULL,
    `sku` VARCHAR(100) NULL,
    `hs_code` VARCHAR(20) NULL,
    `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
    `unit` VARCHAR(50) NOT NULL DEFAULT 'pieces',
    `unit_price` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `total_price` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    `specifications` JSON NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_oi_order` (`order_id`),
    INDEX `idx_oi_product` (`product_id`),
    CONSTRAINT `fk_oi_ord` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_oi_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Order Milestone Payments Table
CREATE TABLE IF NOT EXISTS `order_milestones` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(150) NOT NULL COMMENT 'e.g. 30% Advance Downpayment or 70% Balance upon B/L copy',
    `percentage` DECIMAL(5, 2) NOT NULL DEFAULT 0.00,
    `amount` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'USD',
    `due_date` DATE NULL,
    `status` ENUM('pending', 'invoiced', 'paid', 'verified', 'overdue') NOT NULL DEFAULT 'pending',
    `paid_at` DATETIME NULL,
    `reference_doc` VARCHAR(255) NULL COMMENT 'Bank swift/receipt attachment',
    `notes` TEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_om_order` (`order_id`),
    CONSTRAINT `fk_om_ord` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Quality Inspections & Pre-Shipment Audits Table
CREATE TABLE IF NOT EXISTS `quality_inspections` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT UNSIGNED NOT NULL,
    `company_id` INT UNSIGNED NOT NULL COMMENT 'Supplier or Buyer ordering audit',
    `inspection_type` ENUM('during_production_dupro', 'pre_shipment_psi', 'container_loading_clc', 'internal_factory_qa') NOT NULL DEFAULT 'pre_shipment_psi',
    `inspector_type` ENUM('factory_internal', 'third_party_sgs', 'third_party_bureau_veritas', 'third_party_tuv', 'buyer_agent') NOT NULL DEFAULT 'factory_internal',
    `inspection_standard` VARCHAR(50) NOT NULL DEFAULT 'AQL 2.5 General Level II',
    `inspection_date` DATE NOT NULL,
    `sample_size` INT UNSIGNED NOT NULL DEFAULT 0,
    `critical_defects` INT UNSIGNED NOT NULL DEFAULT 0,
    `major_defects` INT UNSIGNED NOT NULL DEFAULT 0,
    `minor_defects` INT UNSIGNED NOT NULL DEFAULT 0,
    `result` ENUM('passed', 'passed_with_conditions', 'failed', 'pending') NOT NULL DEFAULT 'pending',
    `inspector_name` VARCHAR(150) NULL,
    `report_file_url` VARCHAR(255) NULL,
    `photos` JSON NULL,
    `notes` TEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_qi_order` (`order_id`),
    INDEX `idx_qi_comp` (`company_id`),
    CONSTRAINT `fk_qi_ord` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_qi_comp` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Logistics, Container & Shipment Milestones Table
CREATE TABLE IF NOT EXISTS `shipments` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT UNSIGNED NOT NULL,
    `shipment_number` VARCHAR(30) NOT NULL UNIQUE,
    `transport_mode` ENUM('sea_fcl', 'sea_lcl', 'air_cargo', 'road_truck', 'rail') NOT NULL DEFAULT 'sea_fcl',
    `carrier_name` VARCHAR(100) NOT NULL COMMENT 'e.g. Maersk, MSC, Turkish Cargo, DHL Global Forwarding',
    `vessel_name` VARCHAR(150) NULL COMMENT 'Gemi adı veya uçuş numarası',
    `voyage_number` VARCHAR(50) NULL,
    `container_number` VARCHAR(50) NULL COMMENT 'Konteyner no e.g. MSKU9876543',
    `seal_number` VARCHAR(50) NULL,
    `booking_reference` VARCHAR(100) NULL,
    `tracking_number` VARCHAR(100) NULL,
    `port_of_loading` VARCHAR(100) NOT NULL COMMENT 'POL e.g. Port of Izmir / Ambarli',
    `port_of_discharge` VARCHAR(100) NOT NULL COMMENT 'POD e.g. Port of Hamburg / Rotterdam',
    `departure_date` DATE NULL COMMENT 'ETD',
    `arrival_date` DATE NULL COMMENT 'ETA',
    `actual_arrival_date` DATE NULL,
    `bill_of_lading_number` VARCHAR(100) NULL COMMENT 'B/L no veya CMR / AWB no',
    `documents` JSON NULL COMMENT 'Array of document URLs: B/L, Packing List, Certificate of Origin',
    `status` ENUM('booking_confirmed', 'cargo_received', 'loaded_on_board', 'in_transit', 'arrived_at_port', 'customs_cleared', 'delivered') NOT NULL DEFAULT 'booking_confirmed',
    `notes` TEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_shp_order` (`order_id`),
    INDEX `idx_shp_container` (`container_number`),
    INDEX `idx_shp_bl` (`bill_of_lading_number`),
    INDEX `idx_shp_status` (`status`),
    CONSTRAINT `fk_shp_ord` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
