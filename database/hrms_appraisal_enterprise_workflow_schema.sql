-- =============================================================================
-- HRMS Appraisal Enterprise Workflow Schema (hrms_db)
-- MySQL 5.7 compatible | PHP model-aligned columns
-- Safe to re-run: CREATE TABLE IF NOT EXISTS + guarded ADD COLUMN patches
--
-- Import example:
--   mysql -u root -p hrms_db < database/hrms_appraisal_enterprise_workflow_schema.sql
-- =============================================================================

SET NAMES utf8mb4;

-- -----------------------------------------------------------------------------
-- A) Core approval / recommendation / letter / ack / action / notification tables
-- -----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `hrms_appraisal_approval_steps` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `brand_id` INT UNSIGNED NOT NULL,
  `cycle_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `assignment_id` INT UNSIGNED NOT NULL,
  `employee_user_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `approval_level` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `step_key` VARCHAR(40) NOT NULL,
  `step_label` VARCHAR(180) DEFAULT NULL,
  `approver_user_id` INT UNSIGNED DEFAULT NULL,
  `approver_role` VARCHAR(60) DEFAULT NULL,
  `status` VARCHAR(40) NOT NULL DEFAULT 'pending',
  `remarks` TEXT DEFAULT NULL,
  `acted_by_user_id` INT UNSIGNED DEFAULT NULL,
  `acted_at` DATETIME DEFAULT NULL,
  `created_by_user_id` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_appr_steps_brand_assign` (`brand_id`, `assignment_id`),
  KEY `idx_appr_steps_brand_cycle` (`brand_id`, `cycle_id`),
  KEY `idx_appr_steps_step_status` (`brand_id`, `step_key`, `status`),
  KEY `idx_appr_steps_employee` (`brand_id`, `employee_user_id`),
  KEY `idx_appr_steps_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hrms_appraisal_recommendations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `brand_id` INT UNSIGNED NOT NULL,
  `cycle_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `assignment_id` INT UNSIGNED NOT NULL,
  `employee_user_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `source_key` VARCHAR(40) NOT NULL DEFAULT 'manager',
  `recommendation_type` VARCHAR(60) NOT NULL,
  `recommendation_status` VARCHAR(40) NOT NULL DEFAULT 'recommended',
  `recommendation_payload` TEXT DEFAULT NULL,
  `recommended_by_user_id` INT UNSIGNED DEFAULT NULL,
  `status` VARCHAR(40) NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_appr_reco_brand_assign` (`brand_id`, `assignment_id`),
  KEY `idx_appr_reco_brand_cycle` (`brand_id`, `cycle_id`),
  KEY `idx_appr_reco_type_status` (`brand_id`, `recommendation_type`, `recommendation_status`),
  KEY `idx_appr_reco_employee` (`brand_id`, `employee_user_id`),
  KEY `idx_appr_reco_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hrms_appraisal_letters` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `brand_id` INT UNSIGNED NOT NULL,
  `cycle_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `assignment_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `final_result_id` INT UNSIGNED NOT NULL,
  `employee_user_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `letter_type` VARCHAR(40) NOT NULL DEFAULT 'appraisal',
  `letter_title` VARCHAR(220) DEFAULT NULL,
  `letter_no` VARCHAR(80) DEFAULT NULL,
  `file_name` VARCHAR(220) DEFAULT NULL,
  `relative_path` VARCHAR(500) DEFAULT NULL,
  `storage_disk` VARCHAR(60) DEFAULT 'public_files_users',
  `status` VARCHAR(40) NOT NULL DEFAULT 'generated',
  `generated_by_user_id` INT UNSIGNED DEFAULT NULL,
  `generated_at` DATETIME DEFAULT NULL,
  `acknowledged_at` DATETIME DEFAULT NULL,
  `metadata_json` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_appr_letter_brand_result` (`brand_id`, `final_result_id`),
  KEY `idx_appr_letter_brand_cycle` (`brand_id`, `cycle_id`),
  KEY `idx_appr_letter_assign` (`brand_id`, `assignment_id`),
  KEY `idx_appr_letter_employee` (`brand_id`, `employee_user_id`),
  KEY `idx_appr_letter_type_status` (`brand_id`, `letter_type`, `status`),
  KEY `idx_appr_letter_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hrms_appraisal_acknowledgements` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `brand_id` INT UNSIGNED NOT NULL,
  `cycle_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `assignment_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `final_result_id` INT UNSIGNED NOT NULL,
  `employee_user_id` INT UNSIGNED NOT NULL,
  `acknowledgement_status` VARCHAR(40) NOT NULL DEFAULT 'acknowledged',
  `acknowledgement_note` TEXT DEFAULT NULL,
  `acknowledged_by_user_id` INT UNSIGNED DEFAULT NULL,
  `acknowledged_at` DATETIME DEFAULT NULL,
  `ip_address` VARCHAR(64) DEFAULT NULL,
  `user_agent` VARCHAR(500) DEFAULT NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_appr_ack_brand_result_employee` (`brand_id`, `final_result_id`, `employee_user_id`),
  KEY `idx_appr_ack_brand_cycle` (`brand_id`, `cycle_id`),
  KEY `idx_appr_ack_assign` (`brand_id`, `assignment_id`),
  KEY `idx_appr_ack_employee` (`brand_id`, `employee_user_id`),
  KEY `idx_appr_ack_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hrms_appraisal_action_requests` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `brand_id` INT UNSIGNED NOT NULL,
  `cycle_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `assignment_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `final_result_id` INT UNSIGNED NOT NULL,
  `employee_user_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `recommendation_id` BIGINT UNSIGNED DEFAULT NULL,
  `action_type` VARCHAR(60) NOT NULL,
  `target_module` VARCHAR(40) NOT NULL DEFAULT 'hrms',
  `action_title` VARCHAR(220) DEFAULT NULL,
  `action_status` VARCHAR(40) NOT NULL DEFAULT 'pending',
  `effective_date` DATE DEFAULT NULL,
  `source_payload_json` TEXT DEFAULT NULL,
  `request_payload_json` TEXT DEFAULT NULL,
  `status` VARCHAR(40) NOT NULL DEFAULT 'active',
  `created_by_user_id` INT UNSIGNED DEFAULT NULL,
  `completed_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_appr_action_brand_result` (`brand_id`, `final_result_id`),
  KEY `idx_appr_action_brand_cycle` (`brand_id`, `cycle_id`),
  KEY `idx_appr_action_assign` (`brand_id`, `assignment_id`),
  KEY `idx_appr_action_employee` (`brand_id`, `employee_user_id`),
  KEY `idx_appr_action_type_status` (`brand_id`, `action_type`, `action_status`),
  KEY `idx_appr_action_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hrms_appraisal_notifications` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `brand_id` INT UNSIGNED NOT NULL,
  `cycle_id` INT UNSIGNED DEFAULT NULL,
  `assignment_id` INT UNSIGNED DEFAULT NULL,
  `final_result_id` INT UNSIGNED DEFAULT NULL,
  `recipient_user_id` INT UNSIGNED DEFAULT NULL,
  `actor_user_id` INT UNSIGNED DEFAULT NULL,
  `notification_type` VARCHAR(80) NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `message` TEXT DEFAULT NULL,
  `action_url` VARCHAR(500) DEFAULT NULL,
  `payload_json` TEXT DEFAULT NULL,
  `read_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_appr_notif_brand_recipient` (`brand_id`, `recipient_user_id`),
  KEY `idx_appr_notif_brand_result` (`brand_id`, `final_result_id`),
  KEY `idx_appr_notif_brand_assign` (`brand_id`, `assignment_id`),
  KEY `idx_appr_notif_type` (`brand_id`, `notification_type`),
  KEY `idx_appr_notif_read` (`brand_id`, `read_at`),
  KEY `idx_appr_notif_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------------------------------
-- B) Safe ADD COLUMN helpers for base appraisal tables (ignore if already present)
-- MySQL 5.7: use prepared statements to skip duplicate columns without failing.
-- -----------------------------------------------------------------------------

DROP PROCEDURE IF EXISTS hrms_appr_add_column_if_missing;
DELIMITER $$
CREATE PROCEDURE hrms_appr_add_column_if_missing(
  IN p_table VARCHAR(64),
  IN p_column VARCHAR(64),
  IN p_definition TEXT
)
BEGIN
  IF EXISTS (
    SELECT 1
    FROM INFORMATION_SCHEMA.TABLES
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = p_table
  ) AND NOT EXISTS (
    SELECT 1
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = p_table
      AND COLUMN_NAME = p_column
  ) THEN
    SET @ddl = CONCAT('ALTER TABLE `', p_table, '` ADD COLUMN `', p_column, '` ', p_definition);
    PREPARE stmt FROM @ddl;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;
  END IF;
END$$
DELIMITER ;

-- Optional columns used by current workflow code (safe if base tables already exist)
CALL hrms_appr_add_column_if_missing('hrms_appraisal_assignments', 'manager_submitted_at', 'DATETIME DEFAULT NULL');
CALL hrms_appr_add_column_if_missing('hrms_appraisal_assignments', 'self_submitted_at', 'DATETIME DEFAULT NULL');
CALL hrms_appr_add_column_if_missing('hrms_appraisal_assignments', 'finalized_at', 'DATETIME DEFAULT NULL');
CALL hrms_appr_add_column_if_missing('hrms_appraisal_assignments', 'published_at', 'DATETIME DEFAULT NULL');
CALL hrms_appr_add_column_if_missing('hrms_appraisal_assignments', 'hr_owner_user_id', 'INT UNSIGNED DEFAULT NULL');

CALL hrms_appr_add_column_if_missing('hrms_appraisal_final_results', 'published_at', 'DATETIME DEFAULT NULL');
CALL hrms_appr_add_column_if_missing('hrms_appraisal_final_results', 'published_by_user_id', 'INT UNSIGNED DEFAULT NULL');
CALL hrms_appr_add_column_if_missing('hrms_appraisal_final_results', 'locked_at', 'DATETIME DEFAULT NULL');
CALL hrms_appr_add_column_if_missing('hrms_appraisal_final_results', 'locked_by_user_id', 'INT UNSIGNED DEFAULT NULL');

CALL hrms_appr_add_column_if_missing('hrms_appraisal_calibrations', 'promotion_recommendation', "VARCHAR(30) NOT NULL DEFAULT 'none'");
CALL hrms_appr_add_column_if_missing('hrms_appraisal_calibrations', 'pip_recommendation', "VARCHAR(30) NOT NULL DEFAULT 'none'");
CALL hrms_appr_add_column_if_missing('hrms_appraisal_calibrations', 'calibration_note', 'TEXT DEFAULT NULL');
CALL hrms_appr_add_column_if_missing('hrms_appraisal_calibrations', 'calibrated_at', 'DATETIME DEFAULT NULL');
CALL hrms_appr_add_column_if_missing('hrms_appraisal_calibrations', 'calibrated_by_user_id', 'INT UNSIGNED DEFAULT NULL');

CALL hrms_appr_add_column_if_missing('hrms_appraisal_letters', 'acknowledged_at', 'DATETIME DEFAULT NULL');

DROP PROCEDURE IF EXISTS hrms_appr_add_column_if_missing;

-- -----------------------------------------------------------------------------
-- C) Permission seed keys (safe INSERT ignore-like via NOT EXISTS)
-- Open HRMS Roles or Approval Desk once after import so admin/hr grants apply.
-- -----------------------------------------------------------------------------
INSERT INTO hrms_permissions (permission_key, permission_name, module_key, description, status, created_at)
SELECT * FROM (
  SELECT 'appraisals.approvals.view' AS permission_key, 'View Appraisal Approvals' AS permission_name, 'appraisals' AS module_key, 'Can open the Appraisal Approval Desk.' AS description, 'active' AS status, NOW() AS created_at
) x WHERE NOT EXISTS (SELECT 1 FROM hrms_permissions p WHERE p.permission_key = 'appraisals.approvals.view');

INSERT INTO hrms_permissions (permission_key, permission_name, module_key, description, status, created_at)
SELECT * FROM (
  SELECT 'appraisals.approvals.manage', 'Manage Appraisal Approvals', 'appraisals', 'Broad/admin permission to manage all appraisal approval steps.', 'active', NOW()
) x WHERE NOT EXISTS (SELECT 1 FROM hrms_permissions p WHERE p.permission_key = 'appraisals.approvals.manage');

INSERT INTO hrms_permissions (permission_key, permission_name, module_key, description, status, created_at)
SELECT * FROM (
  SELECT 'appraisals.approvals.department.manage', 'Manage Department Appraisal Approvals', 'appraisals', 'Can approve or reject Department / Functional Head appraisal steps.', 'active', NOW()
) x WHERE NOT EXISTS (SELECT 1 FROM hrms_permissions p WHERE p.permission_key = 'appraisals.approvals.department.manage');

INSERT INTO hrms_permissions (permission_key, permission_name, module_key, description, status, created_at)
SELECT * FROM (
  SELECT 'appraisals.approvals.management.manage', 'Manage Management Appraisal Approvals', 'appraisals', 'Can approve or reject Management final appraisal steps.', 'active', NOW()
) x WHERE NOT EXISTS (SELECT 1 FROM hrms_permissions p WHERE p.permission_key = 'appraisals.approvals.management.manage');

INSERT INTO hrms_permissions (permission_key, permission_name, module_key, description, status, created_at)
SELECT * FROM (
  SELECT 'appraisals.results.manage', 'Manage Appraisal Results', 'appraisals', 'Can manage final appraisal results, letters, and action requests.', 'active', NOW()
) x WHERE NOT EXISTS (SELECT 1 FROM hrms_permissions p WHERE p.permission_key = 'appraisals.results.manage');

-- -----------------------------------------------------------------------------
-- D) Verification
-- -----------------------------------------------------------------------------
SELECT 'hrms_appraisal_approval_steps' AS table_name, COUNT(*) AS table_exists
FROM INFORMATION_SCHEMA.TABLES
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_appraisal_approval_steps'
UNION ALL
SELECT 'hrms_appraisal_recommendations', COUNT(*)
FROM INFORMATION_SCHEMA.TABLES
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_appraisal_recommendations'
UNION ALL
SELECT 'hrms_appraisal_letters', COUNT(*)
FROM INFORMATION_SCHEMA.TABLES
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_appraisal_letters'
UNION ALL
SELECT 'hrms_appraisal_acknowledgements', COUNT(*)
FROM INFORMATION_SCHEMA.TABLES
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_appraisal_acknowledgements'
UNION ALL
SELECT 'hrms_appraisal_action_requests', COUNT(*)
FROM INFORMATION_SCHEMA.TABLES
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_appraisal_action_requests'
UNION ALL
SELECT 'hrms_appraisal_notifications', COUNT(*)
FROM INFORMATION_SCHEMA.TABLES
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_appraisal_notifications';
