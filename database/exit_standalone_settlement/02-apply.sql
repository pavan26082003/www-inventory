-- Exit standalone settlement + clearance confirmations (idempotent).
-- PHP/product target: Exit works without Finance/Assets/Attendance adapters.
USE `hrms_db`;

SET @exit_standalone_migration_key := 'exit_standalone_settlement_20260811';

CREATE TABLE IF NOT EXISTS `hrms_exit_migration_audit` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `migration_key` VARCHAR(100) NOT NULL,
    `subject_type` VARCHAR(60) NOT NULL,
    `subject_key` VARCHAR(180) NOT NULL,
    `metadata_json` LONGTEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_exit_migration_subject` (`migration_key`,`subject_type`,`subject_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hrms_exit_settlements` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `brand_id` BIGINT UNSIGNED NOT NULL,
    `exit_record_id` BIGINT UNSIGNED NOT NULL,
    `source_mode` VARCHAR(20) NOT NULL DEFAULT 'standalone',
    `status` VARCHAR(30) NOT NULL DEFAULT 'draft',
    `gross_earnings` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `total_deductions` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `net_settlement` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `settlement_outcome` VARCHAR(30) NULL,
    `settlement_date` DATE NULL,
    `payment_reference` VARCHAR(120) NULL,
    `payment_mode` VARCHAR(40) NULL,
    `remarks` TEXT NULL,
    `evidence_reference` VARCHAR(255) NULL,
    `no_payment_reason` TEXT NULL,
    `finance_status` VARCHAR(40) NULL,
    `finance_external_reference` VARCHAR(120) NULL,
    `approved_by_user_id` BIGINT UNSIGNED NULL,
    `approved_at` DATETIME NULL,
    `settled_by_user_id` BIGINT UNSIGNED NULL,
    `settled_at` DATETIME NULL,
    `created_by_user_id` BIGINT UNSIGNED NULL,
    `updated_by_user_id` BIGINT UNSIGNED NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_exit_settlement_case` (`brand_id`,`exit_record_id`),
    KEY `idx_exit_settlement_status` (`brand_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hrms_exit_settlement_lines` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `brand_id` BIGINT UNSIGNED NOT NULL,
    `exit_record_id` BIGINT UNSIGNED NOT NULL,
    `settlement_id` BIGINT UNSIGNED NOT NULL,
    `direction` VARCHAR(20) NOT NULL,
    `category` VARCHAR(60) NOT NULL,
    `description` VARCHAR(255) NOT NULL,
    `amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `source` VARCHAR(40) NOT NULL DEFAULT 'manual',
    `source_reference` VARCHAR(120) NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_by_user_id` BIGINT UNSIGNED NULL,
    `updated_by_user_id` BIGINT UNSIGNED NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_exit_settlement_lines_case` (`brand_id`,`exit_record_id`),
    KEY `idx_exit_settlement_lines_header` (`settlement_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hrms_exit_clearance_confirmations` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `brand_id` BIGINT UNSIGNED NOT NULL,
    `exit_record_id` BIGINT UNSIGNED NOT NULL,
    `domain` VARCHAR(40) NOT NULL,
    `source_mode` VARCHAR(20) NOT NULL DEFAULT 'standalone',
    `status` VARCHAR(30) NOT NULL DEFAULT 'pending',
    `confirmation_json` LONGTEXT NULL,
    `reason` TEXT NULL,
    `confirmed_by_user_id` BIGINT UNSIGNED NULL,
    `confirmed_at` DATETIME NULL,
    `created_by_user_id` BIGINT UNSIGNED NULL,
    `updated_by_user_id` BIGINT UNSIGNED NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_exit_clearance_domain` (`brand_id`,`exit_record_id`,`domain`),
    KEY `idx_exit_clearance_status` (`brand_id`,`domain`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hrms_exit_clearance_assets` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `brand_id` BIGINT UNSIGNED NOT NULL,
    `exit_record_id` BIGINT UNSIGNED NOT NULL,
    `asset_description` VARCHAR(255) NOT NULL,
    `asset_reference` VARCHAR(120) NULL,
    `condition_label` VARCHAR(60) NULL,
    `returned_date` DATE NULL,
    `recovery_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `status` VARCHAR(30) NOT NULL DEFAULT 'pending',
    `notes` TEXT NULL,
    `created_by_user_id` BIGINT UNSIGNED NULL,
    `updated_by_user_id` BIGINT UNSIGNED NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_exit_clearance_assets_case` (`brand_id`,`exit_record_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `hrms_exit_migration_audit` (`migration_key`,`subject_type`,`subject_key`,`metadata_json`)
VALUES
(@exit_standalone_migration_key,'table','hrms_exit_settlements','{"purpose":"standalone_settlement_header"}'),
(@exit_standalone_migration_key,'table','hrms_exit_settlement_lines','{"purpose":"standalone_settlement_lines"}'),
(@exit_standalone_migration_key,'table','hrms_exit_clearance_confirmations','{"purpose":"standalone_clearance_domains"}'),
(@exit_standalone_migration_key,'table','hrms_exit_clearance_assets','{"purpose":"manual_asset_clearance"}');
