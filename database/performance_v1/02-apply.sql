-- Performance Management V1 additive install/upgrade
-- Review before running. No DROP/RENAME and no legacy Appraisals objects.
USE `hrms_db`;
SET @OLD_SQL_MODE=@@SQL_MODE;
START TRANSACTION;

CREATE TABLE IF NOT EXISTS `hrms_performance_periods` (
 `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, `brand_id` BIGINT UNSIGNED NOT NULL,
 `name` VARCHAR(180) NOT NULL, `description` TEXT NULL,
 `period_type` ENUM('annual','quarterly','probation','internship','pip','contract','custom') NOT NULL DEFAULT 'annual',
 `weighting_mode` ENUM('equal','weighted') NOT NULL DEFAULT 'equal', `start_date` DATE NOT NULL, `end_date` DATE NOT NULL,
 `status` ENUM('draft','active','closed') NOT NULL DEFAULT 'draft', `created_by_user_id` BIGINT UNSIGNED NULL,
 `updated_by_user_id` BIGINT UNSIGNED NULL, `created_at` DATETIME NOT NULL, `updated_at` DATETIME NULL,
 PRIMARY KEY (`id`), KEY `idx_perf_period_brand_status` (`brand_id`,`status`,`start_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hrms_performance_objectives` (
 `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, `brand_id` BIGINT UNSIGNED NOT NULL,
 `performance_period_id` BIGINT UNSIGNED NOT NULL, `employee_id` BIGINT UNSIGNED NOT NULL, `manager_id` BIGINT UNSIGNED NULL,
 `title` VARCHAR(220) NOT NULL, `description` TEXT NULL, `start_date` DATE NULL, `due_date` DATE NULL, `weight` DECIMAL(6,2) NULL,
 `employee_progress` DECIMAL(6,2) NOT NULL DEFAULT 0, `manager_verified_progress` DECIMAL(6,2) NULL,
 `status` ENUM('not_started','in_progress','completed','cancelled') NOT NULL DEFAULT 'not_started',
 `manager_verification_status` ENUM('pending','verified','adjusted') NOT NULL DEFAULT 'pending',
 `last_progress_at` DATETIME NULL, `last_verified_at` DATETIME NULL, `created_by_user_id` BIGINT UNSIGNED NULL,
 `updated_by_user_id` BIGINT UNSIGNED NULL, `created_at` DATETIME NOT NULL, `updated_at` DATETIME NULL,
 PRIMARY KEY (`id`), KEY `idx_perf_obj_employee_period` (`brand_id`,`employee_id`,`performance_period_id`),
 KEY `idx_perf_obj_manager` (`brand_id`,`manager_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hrms_performance_objective_updates` (
 `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, `brand_id` BIGINT UNSIGNED NOT NULL, `objective_id` BIGINT UNSIGNED NOT NULL,
 `employee_id` BIGINT UNSIGNED NOT NULL, `progress` DECIMAL(6,2) NOT NULL, `comment` TEXT NULL,
 `evidence_reference` VARCHAR(500) NULL, `updated_by_user_id` BIGINT UNSIGNED NULL, `created_at` DATETIME NOT NULL,
 PRIMARY KEY (`id`), KEY `idx_perf_update_objective` (`brand_id`,`objective_id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hrms_performance_objective_verifications` (
 `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, `brand_id` BIGINT UNSIGNED NOT NULL, `objective_id` BIGINT UNSIGNED NOT NULL,
 `manager_id` BIGINT UNSIGNED NOT NULL, `employee_reported_progress` DECIMAL(6,2) NOT NULL,
 `verified_progress` DECIMAL(6,2) NOT NULL, `verification_status` ENUM('verified','adjusted') NOT NULL,
 `comment` TEXT NULL, `reviewed_at` DATETIME NOT NULL, `created_at` DATETIME NOT NULL,
 PRIMARY KEY (`id`), KEY `idx_perf_verify_objective` (`brand_id`,`objective_id`,`reviewed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hrms_performance_bands` (
 `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, `brand_id` BIGINT UNSIGNED NOT NULL, `name` VARCHAR(120) NOT NULL,
 `min_score` DECIMAL(6,2) NOT NULL, `max_score` DECIMAL(6,2) NOT NULL, `sort_order` INT NOT NULL DEFAULT 0,
 `is_active` TINYINT(1) NOT NULL DEFAULT 1, `created_by_user_id` BIGINT UNSIGNED NULL, `updated_by_user_id` BIGINT UNSIGNED NULL,
 `created_at` DATETIME NOT NULL, `updated_at` DATETIME NULL, PRIMARY KEY (`id`),
 KEY `idx_perf_band_lookup` (`brand_id`,`is_active`,`min_score`,`max_score`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hrms_performance_reviews` (
 `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, `brand_id` BIGINT UNSIGNED NOT NULL, `employee_id` BIGINT UNSIGNED NOT NULL,
 `performance_period_id` BIGINT UNSIGNED NOT NULL, `review_type` ENUM('annual','probation','internship','pip','contract','custom') NOT NULL,
 `manager_id` BIGINT UNSIGNED NULL, `objective_achievement_snapshot` DECIMAL(6,2) NULL, `performance_band_snapshot` VARCHAR(120) NULL,
 `employee_achievements_comment` TEXT NULL, `employee_challenges_comment` TEXT NULL, `employee_self_comment` TEXT NULL,
 `manager_rating` DECIMAL(5,2) NULL, `manager_comment` TEXT NULL,
 `status` ENUM('draft','employee_review','manager_review','completed','finalized') NOT NULL DEFAULT 'draft',
 `opened_at` DATETIME NULL, `employee_submitted_at` DATETIME NULL, `manager_completed_at` DATETIME NULL, `finalized_at` DATETIME NULL,
 `created_by_user_id` BIGINT UNSIGNED NULL, `updated_by_user_id` BIGINT UNSIGNED NULL, `created_at` DATETIME NOT NULL, `updated_at` DATETIME NULL,
 PRIMARY KEY (`id`), KEY `idx_perf_review_employee` (`brand_id`,`employee_id`,`status`), KEY `idx_perf_review_manager` (`brand_id`,`manager_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hrms_performance_review_objectives` (
 `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, `brand_id` BIGINT UNSIGNED NOT NULL, `review_id` BIGINT UNSIGNED NOT NULL,
 `objective_id` BIGINT UNSIGNED NOT NULL, `objective_title_snapshot` VARCHAR(220) NOT NULL, `weight_snapshot` DECIMAL(6,2) NULL,
 `employee_progress_snapshot` DECIMAL(6,2) NOT NULL, `verified_progress_snapshot` DECIMAL(6,2) NULL,
 `achievement_used` DECIMAL(6,2) NOT NULL, `created_at` DATETIME NOT NULL,
 PRIMARY KEY (`id`), UNIQUE KEY `uq_perf_review_objective` (`brand_id`,`review_id`,`objective_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hrms_performance_recommendations` (
 `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, `brand_id` BIGINT UNSIGNED NOT NULL, `review_id` BIGINT UNSIGNED NOT NULL,
 `employee_id` BIGINT UNSIGNED NOT NULL, `manager_id` BIGINT UNSIGNED NOT NULL,
 `recommendation_type` ENUM('increment','promotion','bonus','role_change','esop','training','pip','recognition','no_action','confirm_probation','extend_probation','do_not_confirm','complete_internship','extend_internship','convert_intern','do_not_continue','contract_renewal','extend_contract','convert_permanent','contract_non_renewal','pip_completed','pip_extend','further_action','other') NOT NULL,
 `recommended_value` VARCHAR(255) NULL, `details_json` LONGTEXT NULL, `effective_date` DATE NULL, `comments` TEXT NULL, `status` ENUM('recommended','withdrawn','decided') NOT NULL DEFAULT 'recommended',
 `created_at` DATETIME NOT NULL, `updated_at` DATETIME NULL, PRIMARY KEY (`id`),
 UNIQUE KEY `uq_perf_recommendation` (`brand_id`,`review_id`,`recommendation_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hrms_performance_outcomes` (
 `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, `brand_id` BIGINT UNSIGNED NOT NULL, `review_id` BIGINT UNSIGNED NOT NULL,
 `recommendation_id` BIGINT UNSIGNED NULL, `employee_id` BIGINT UNSIGNED NOT NULL, `outcome_type` VARCHAR(80) NOT NULL,
 `decision` ENUM('approved','modified','rejected','returned') NOT NULL, `approved_value` VARCHAR(255) NULL, `approved_details_json` LONGTEXT NULL, `effective_date` DATE NULL, `comments` TEXT NULL,
 `decided_by_user_id` BIGINT UNSIGNED NOT NULL, `decided_at` DATETIME NOT NULL,
 `execution_status` ENUM('pending','processing','completed','failed') NOT NULL DEFAULT 'pending',
 `execution_completed_at` DATETIME NULL, `execution_completed_by_user_id` BIGINT UNSIGNED NULL, `execution_notes` TEXT NULL,
 `created_at` DATETIME NOT NULL, `updated_at` DATETIME NULL, PRIMARY KEY (`id`),
 KEY `idx_perf_outcome_queue` (`brand_id`,`decision`,`execution_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hrms_performance_checkins` (
 `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, `brand_id` BIGINT UNSIGNED NOT NULL, `employee_id` BIGINT UNSIGNED NOT NULL,
 `manager_id` BIGINT UNSIGNED NOT NULL, `performance_period_id` BIGINT UNSIGNED NULL, `checkin_date` DATE NOT NULL,
 `employee_comment` TEXT NULL, `manager_comment` TEXT NULL, `support_needed` TEXT NULL, `next_action` TEXT NULL,
 `created_by_user_id` BIGINT UNSIGNED NULL, `created_at` DATETIME NOT NULL, `updated_at` DATETIME NULL,
 PRIMARY KEY (`id`), KEY `idx_perf_checkin_employee` (`brand_id`,`employee_id`,`checkin_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hrms_performance_development` (
 `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, `brand_id` BIGINT UNSIGNED NOT NULL, `employee_id` BIGINT UNSIGNED NOT NULL,
 `performance_period_id` BIGINT UNSIGNED NULL, `source_review_id` BIGINT UNSIGNED NULL,
 `type` ENUM('training','coaching','mentoring','development_goal','pip') NOT NULL, `title` VARCHAR(220) NOT NULL,
 `description` TEXT NULL, `due_date` DATE NULL, `status` ENUM('planned','active','completed','cancelled') NOT NULL DEFAULT 'planned',
 `created_by_user_id` BIGINT UNSIGNED NULL, `updated_by_user_id` BIGINT UNSIGNED NULL, `created_at` DATETIME NOT NULL, `updated_at` DATETIME NULL,
 PRIMARY KEY (`id`), KEY `idx_perf_development_employee` (`brand_id`,`employee_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hrms_performance_review_types` (
 `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, `brand_id` BIGINT UNSIGNED NOT NULL,
 `review_type` ENUM('annual','probation','internship','contract','pip') NOT NULL, `label` VARCHAR(100) NOT NULL,
 `is_enabled` TINYINT(1) NOT NULL DEFAULT 1, `self_review_required` TINYINT(1) NOT NULL DEFAULT 0,
 `manager_review_required` TINYINT(1) NOT NULL DEFAULT 1, `sort_order` INT NOT NULL DEFAULT 0,
 `created_by_user_id` BIGINT UNSIGNED NULL, `updated_by_user_id` BIGINT UNSIGNED NULL, `created_at` DATETIME NOT NULL, `updated_at` DATETIME NULL,
 PRIMARY KEY (`id`), UNIQUE KEY `uq_perf_review_type` (`brand_id`,`review_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hrms_performance_settings` (
 `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, `brand_id` BIGINT UNSIGNED NOT NULL,
 `setting_key` VARCHAR(100) NOT NULL, `setting_value` VARCHAR(255) NOT NULL,
 `created_by_user_id` BIGINT UNSIGNED NULL, `updated_by_user_id` BIGINT UNSIGNED NULL, `created_at` DATETIME NOT NULL, `updated_at` DATETIME NULL,
 PRIMARY KEY (`id`), UNIQUE KEY `uq_perf_setting` (`brand_id`,`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Idempotent upgrades for installations that already have the initial foundation.
DROP PROCEDURE IF EXISTS `hrms_perf_add_column_if_missing`;
DELIMITER $$
CREATE PROCEDURE `hrms_perf_add_column_if_missing`(IN p_table VARCHAR(64), IN p_column VARCHAR(64), IN p_definition TEXT)
BEGIN
 IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=p_table AND COLUMN_NAME=p_column) THEN
   SET @ddl=CONCAT('ALTER TABLE `',p_table,'` ADD COLUMN `',p_column,'` ',p_definition);
   PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
 END IF;
END$$
DELIMITER ;
CALL `hrms_perf_add_column_if_missing`('hrms_performance_reviews','employee_achievements_comment','TEXT NULL AFTER `performance_band_snapshot`');
CALL `hrms_perf_add_column_if_missing`('hrms_performance_reviews','employee_challenges_comment','TEXT NULL AFTER `employee_achievements_comment`');
CALL `hrms_perf_add_column_if_missing`('hrms_performance_outcomes','execution_completed_at','DATETIME NULL AFTER `execution_status`');
CALL `hrms_perf_add_column_if_missing`('hrms_performance_outcomes','execution_completed_by_user_id','BIGINT UNSIGNED NULL AFTER `execution_completed_at`');
CALL `hrms_perf_add_column_if_missing`('hrms_performance_outcomes','execution_notes','TEXT NULL AFTER `execution_completed_by_user_id`');
DROP PROCEDURE IF EXISTS `hrms_perf_add_column_if_missing`;

ALTER TABLE `hrms_performance_recommendations` MODIFY `recommendation_type`
 ENUM('increment','promotion','training','pip','recognition','confirm_probation','extend_probation','do_not_confirm','complete_internship','extend_internship','convert_intern','do_not_continue','contract_renewal','extend_contract','convert_permanent','contract_non_renewal','pip_completed','pip_extend','further_action','other') NOT NULL;

INSERT INTO `hrms_permissions` (`permission_key`,`permission_name`,`module_key`,`description`,`status`,`created_at`)
SELECT x.permission_key,x.permission_name,'performance',x.description,'active',NOW()
FROM (
 SELECT 'performance.view' permission_key,'View Performance' permission_name,'View own Performance workspace' description UNION ALL
 SELECT 'performance.team.view','View Team Performance','View employees in validated reporting scope' UNION ALL
 SELECT 'performance.objectives.manage','Manage Performance Objectives','Create and edit scoped employee objectives' UNION ALL
 SELECT 'performance.objectives.verify','Verify Objective Progress','Verify or adjust scoped employee progress' UNION ALL
 SELECT 'performance.reviews.manage','Manage Performance Reviews','Create and complete scoped reviews' UNION ALL
 SELECT 'performance.recommendations.manage','Manage Recommendations','Record scoped manager recommendations' UNION ALL
 SELECT 'performance.periods.manage','Manage Performance Periods','Create and update Performance periods' UNION ALL
 SELECT 'performance.settings.manage','Manage Performance Settings','Manage bands, review types and toggles' UNION ALL
 SELECT 'performance.outcomes.manage','Manage Performance Outcomes','Decide and complete HR outcomes'
) x
WHERE NOT EXISTS (SELECT 1 FROM `hrms_permissions` p WHERE p.permission_key=x.permission_key);

COMMIT;
SET SQL_MODE=@OLD_SQL_MODE;
