-- FINAL PERFORMANCE / PMS APPRAISAL WORKFLOW UPDATE
-- Additive, review-only MySQL migration. No existing table is dropped or renamed.

START TRANSACTION;

CREATE TABLE IF NOT EXISTS `hrms_performance_framework_applicability` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `brand_id` BIGINT UNSIGNED NOT NULL,
  `framework_id` BIGINT UNSIGNED NOT NULL,
  `scope_type` ENUM('all_active','selected_employee') NOT NULL DEFAULT 'all_active',
  `employee_id` BIGINT UNSIGNED NULL,
  `created_by_user_id` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_pfa_brand_framework` (`brand_id`,`framework_id`),
  KEY `idx_pfa_brand_employee` (`brand_id`,`employee_id`),
  KEY `idx_pfa_framework_scope` (`framework_id`,`scope_type`),
  CONSTRAINT `chk_pfa_scope_employee` CHECK (
    (`scope_type`='all_active' AND `employee_id` IS NULL)
    OR (`scope_type`='selected_employee' AND `employee_id` IS NOT NULL)
  )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hrms_performance_appraisal_reviewer_policies` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `brand_id` BIGINT UNSIGNED NOT NULL,
  `framework_id` BIGINT UNSIGNED NOT NULL,
  `peer_strategy` ENUM('same_department','same_reporting_team','all_department_peers','auto_select_n') NOT NULL DEFAULT 'same_department',
  `peer_target` SMALLINT UNSIGNED NOT NULL DEFAULT 5,
  `peer_minimum` SMALLINT UNSIGNED NOT NULL DEFAULT 3,
  `peer_aggregation` ENUM('average') NOT NULL DEFAULT 'average',
  `peer_identity_visible_to_employee` TINYINT(1) NOT NULL DEFAULT 0,
  `allow_admin_override` TINYINT(1) NOT NULL DEFAULT 1,
  `exclude_manager` TINYINT(1) NOT NULL DEFAULT 1,
  `exclude_hod` TINYINT(1) NOT NULL DEFAULT 1,
  `hr_verification_required` TINYINT(1) NOT NULL DEFAULT 1,
  `component_sources_json` LONGTEXT NULL,
  `created_by_user_id` BIGINT UNSIGNED NULL,
  `updated_by_user_id` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_parp_brand_framework` (`brand_id`,`framework_id`),
  KEY `idx_parp_framework` (`framework_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hrms_performance_appraisal_reviewer_assignments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `brand_id` BIGINT UNSIGNED NOT NULL,
  `review_id` BIGINT UNSIGNED NOT NULL,
  `employee_id` BIGINT UNSIGNED NOT NULL,
  `reviewer_employee_id` BIGINT UNSIGNED NULL,
  `reviewer_type` ENUM('peer','hod','manager','hr') NOT NULL,
  `status` ENUM('pending','submitted','replaced','cancelled','clarification_requested') NOT NULL DEFAULT 'pending',
  `assigned_at` DATETIME NOT NULL,
  `due_at` DATETIME NULL,
  `submitted_at` DATETIME NULL,
  `is_manual_override` TINYINT(1) NOT NULL DEFAULT 0,
  `replaced_assignment_id` BIGINT UNSIGNED NULL,
  `replacement_reason` VARCHAR(500) NULL,
  `policy_snapshot` LONGTEXT NULL,
  `created_by_user_id` BIGINT UNSIGNED NULL,
  `updated_by_user_id` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_para_active_reviewer` (`brand_id`,`review_id`,`reviewer_type`,`reviewer_employee_id`),
  KEY `idx_para_reviewer_inbox` (`brand_id`,`reviewer_employee_id`,`status`),
  KEY `idx_para_review_type` (`brand_id`,`review_id`,`reviewer_type`,`status`),
  KEY `idx_para_employee` (`brand_id`,`employee_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hrms_performance_appraisal_reviewer_answers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `brand_id` BIGINT UNSIGNED NOT NULL,
  `assignment_id` BIGINT UNSIGNED NOT NULL,
  `question_id` BIGINT UNSIGNED NULL,
  `component_key` VARCHAR(100) NOT NULL,
  `question_text_snapshot` TEXT NOT NULL,
  `question_type_snapshot` VARCHAR(30) NOT NULL,
  `rating` DECIMAL(8,2) NULL,
  `answer_text` TEXT NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_para_answer_question` (`brand_id`,`assignment_id`,`question_id`),
  KEY `idx_para_answer_assignment` (`brand_id`,`assignment_id`),
  KEY `idx_para_answer_component` (`brand_id`,`component_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hrms_performance_appraisal_source_scores` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `brand_id` BIGINT UNSIGNED NOT NULL,
  `review_id` BIGINT UNSIGNED NOT NULL,
  `framework_component_id` BIGINT UNSIGNED NULL,
  `component_key` VARCHAR(100) NOT NULL,
  `source_type` VARCHAR(40) NOT NULL,
  `raw_score` DECIMAL(8,2) NULL,
  `normalized_score` DECIMAL(8,2) NULL,
  `rating_scale_max` DECIMAL(8,2) NOT NULL,
  `response_count` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `calculation_snapshot` LONGTEXT NULL,
  `calculated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pass_review_component` (`brand_id`,`review_id`,`component_key`),
  KEY `idx_pass_review` (`brand_id`,`review_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hrms_performance_appraisal_verifications` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `brand_id` BIGINT UNSIGNED NOT NULL,
  `review_id` BIGINT UNSIGNED NOT NULL,
  `verifier_employee_id` BIGINT UNSIGNED NULL,
  `status` ENUM('pending','verified','returned','clarification_requested') NOT NULL DEFAULT 'pending',
  `comments` TEXT NULL,
  `indicators_json` LONGTEXT NULL,
  `original_final_score` DECIMAL(8,2) NULL,
  `adjusted_final_score` DECIMAL(8,2) NULL,
  `component_adjustments_json` LONGTEXT NULL,
  `adjustment_reason` TEXT NULL,
  `verified_at` DATETIME NULL,
  `created_by_user_id` BIGINT UNSIGNED NULL,
  `updated_by_user_id` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pav_brand_review` (`brand_id`,`review_id`),
  KEY `idx_pav_queue` (`brand_id`,`status`,`review_id`),
  KEY `idx_pav_verifier` (`brand_id`,`verifier_employee_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

COMMIT;

-- Existing templates and reviews remain valid. Missing policy rows resolve to:
-- same department, target 5, minimum 3, average, anonymous to employee,
-- automatic HOD/manager resolution, and mandatory HR verification.
-- No demo data is executed by this script.
