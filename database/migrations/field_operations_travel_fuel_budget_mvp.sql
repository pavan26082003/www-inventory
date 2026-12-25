-- ============================================================
-- Field Operations: Travel / Fuel Budget MVP
-- Target: MySQL 5.7+ / MariaDB 10.2+
-- Safe to re-run (idempotent).
-- Run against: hrms_db
-- ============================================================

CREATE TABLE IF NOT EXISTS `hrms_field_travel_policies` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `brand_id` BIGINT UNSIGNED NOT NULL,
  `policy_name` VARCHAR(180) NOT NULL,
  `calculation_method` ENUM('per_km','fuel_formula','manual') NOT NULL DEFAULT 'per_km',
  `fuel_energy_type` VARCHAR(40) NOT NULL DEFAULT 'petrol',
  `vehicle_type` VARCHAR(80) NULL,
  `rate_per_km` DECIMAL(12,4) NULL,
  `mileage_km_per_liter` DECIMAL(12,4) NULL,
  `fuel_price_per_liter` DECIMAL(12,4) NULL,
  `currency` VARCHAR(8) NOT NULL DEFAULT 'INR',
  `is_default` TINYINT(1) NOT NULL DEFAULT 0,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `effective_from` DATE NULL,
  `notes` TEXT NULL,
  `created_by_user_id` BIGINT UNSIGNED NULL,
  `updated_by_user_id` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_fo_travel_policies_brand` (`brand_id`, `status`, `is_default`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hrms_field_travel_budget_requests` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `brand_id` BIGINT UNSIGNED NOT NULL,
  `assignment_id` BIGINT UNSIGNED NOT NULL,
  `employee_user_id` BIGINT UNSIGNED NOT NULL,
  `manager_user_id` BIGINT UNSIGNED NULL,
  `request_type` VARCHAR(40) NOT NULL DEFAULT 'assignment_travel_budget',
  `status` ENUM('submitted','approved','rejected','allocated','cancelled') NOT NULL DEFAULT 'submitted',
  `travel_policy_id` BIGINT UNSIGNED NULL,
  `snapshot_calculation_method` VARCHAR(40) NULL,
  `snapshot_fuel_energy_type` VARCHAR(40) NULL,
  `snapshot_vehicle_type` VARCHAR(80) NULL,
  `snapshot_rate_per_km` DECIMAL(12,4) NULL,
  `snapshot_mileage_km_per_liter` DECIMAL(12,4) NULL,
  `snapshot_fuel_price_per_liter` DECIMAL(12,4) NULL,
  `snapshot_currency` VARCHAR(8) NOT NULL DEFAULT 'INR',
  `planned_distance_meters` DECIMAL(12,2) NULL,
  `actual_distance_meters` DECIMAL(12,2) NULL,
  `approved_distance_meters` DECIMAL(12,2) NULL,
  `distance_quality` VARCHAR(20) NOT NULL DEFAULT 'estimated',
  `estimated_amount` DECIMAL(12,2) NULL,
  `requested_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `approved_amount` DECIMAL(12,2) NULL,
  `allocated_amount` DECIMAL(12,2) NULL,
  `reason` TEXT NULL,
  `manager_note` TEXT NULL,
  `allocation_reference` VARCHAR(120) NULL,
  `allocation_note` TEXT NULL,
  `allocated_at` DATETIME NULL,
  `allocated_by_user_id` BIGINT UNSIGNED NULL,
  `reviewed_at` DATETIME NULL,
  `reviewed_by_user_id` BIGINT UNSIGNED NULL,
  `created_by_user_id` BIGINT UNSIGNED NULL,
  `updated_by_user_id` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_fo_travel_req_brand_status` (`brand_id`, `status`, `created_at`),
  KEY `idx_fo_travel_req_employee` (`brand_id`, `employee_user_id`, `status`),
  KEY `idx_fo_travel_req_assignment` (`brand_id`, `assignment_id`, `status`),
  KEY `idx_fo_travel_req_manager` (`brand_id`, `manager_user_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hrms_field_travel_budget_events` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `brand_id` BIGINT UNSIGNED NOT NULL,
  `request_id` BIGINT UNSIGNED NOT NULL,
  `event_key` VARCHAR(80) NOT NULL,
  `event_message` VARCHAR(255) NOT NULL,
  `actor_user_id` BIGINT UNSIGNED NULL,
  `metadata_json` LONGTEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_fo_travel_events_request` (`brand_id`, `request_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Optional profile link (idempotent via information_schema guard)
DROP PROCEDURE IF EXISTS `fo_travel_budget_add_col`;
DELIMITER $$
CREATE PROCEDURE `fo_travel_budget_add_col`()
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'hrms_field_employee_profiles'
      AND COLUMN_NAME = 'travel_policy_id'
  ) THEN
    ALTER TABLE `hrms_field_employee_profiles`
      ADD COLUMN `travel_policy_id` BIGINT UNSIGNED NULL AFTER `default_radius_meters`,
      ADD KEY `idx_fo_profiles_travel_policy` (`brand_id`, `travel_policy_id`);
  END IF;
END$$
DELIMITER ;
CALL `fo_travel_budget_add_col`();
DROP PROCEDURE IF EXISTS `fo_travel_budget_add_col`;
