-- Exit Management v2 additive migration.
-- Back up all hrms_exit_* tables before execution.
USE `hrms_db`;

SET @exit_v2_migration_key := 'exit_management_v2_20260801';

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

ALTER TABLE `hrms_exit_records`
  MODIFY `exit_type` VARCHAR(40) NOT NULL DEFAULT 'resignation',
  MODIFY `status` VARCHAR(40) NOT NULL DEFAULT 'draft';

ALTER TABLE `hrms_users`
  MODIFY `status` ENUM(
    'active','inactive','blocked','resigned','terminated','retired',
    'contract_completed','internship_completed','separated_absconding',
    'mutually_separated','deceased'
  ) NOT NULL DEFAULT 'active';

DELIMITER $$
DROP PROCEDURE IF EXISTS exit_v2_add_columns$$
CREATE PROCEDURE exit_v2_add_columns()
BEGIN
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_exit_records' AND COLUMN_NAME='case_number') THEN
        ALTER TABLE `hrms_exit_records` ADD `case_number` VARCHAR(60) NULL AFTER `id`;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_exit_records' AND COLUMN_NAME='case_owner_user_id') THEN
        ALTER TABLE `hrms_exit_records` ADD `case_owner_user_id` BIGINT UNSIGNED NULL AFTER `user_id`;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_exit_records' AND COLUMN_NAME='current_stage') THEN
        ALTER TABLE `hrms_exit_records` ADD `current_stage` VARCHAR(40) NOT NULL DEFAULT 'draft' AFTER `status`;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_exit_records' AND COLUMN_NAME='confidentiality') THEN
        ALTER TABLE `hrms_exit_records` ADD `confidentiality` VARCHAR(30) NOT NULL DEFAULT 'standard' AFTER `current_stage`;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_exit_records' AND COLUMN_NAME='priority') THEN
        ALTER TABLE `hrms_exit_records` ADD `priority` VARCHAR(20) NOT NULL DEFAULT 'normal' AFTER `confidentiality`;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_exit_records' AND COLUMN_NAME='source_module') THEN
        ALTER TABLE `hrms_exit_records` ADD `source_module` VARCHAR(60) NULL AFTER `source_request_id`;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_exit_records' AND COLUMN_NAME='source_reference') THEN
        ALTER TABLE `hrms_exit_records` ADD `source_reference` VARCHAR(120) NULL AFTER `source_module`;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_exit_records' AND COLUMN_NAME='current_blocker') THEN
        ALTER TABLE `hrms_exit_records` ADD `current_blocker` VARCHAR(255) NULL AFTER `priority`;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_exit_records' AND COLUMN_NAME='next_action') THEN
        ALTER TABLE `hrms_exit_records` ADD `next_action` VARCHAR(255) NULL AFTER `current_blocker`;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_exit_records' AND COLUMN_NAME='access_cutoff_at') THEN
        ALTER TABLE `hrms_exit_records` ADD `access_cutoff_at` DATETIME NULL AFTER `notice_end_date`;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_exit_records' AND COLUMN_NAME='immediate_exit_authorized') THEN
        ALTER TABLE `hrms_exit_records` ADD `immediate_exit_authorized` TINYINT(1) NOT NULL DEFAULT 0 AFTER `access_cutoff_at`;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_exit_records' AND COLUMN_NAME='separation_outcome') THEN
        ALTER TABLE `hrms_exit_records` ADD `separation_outcome` VARCHAR(40) NULL AFTER `exit_type`;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_exit_records' AND COLUMN_NAME='version_no') THEN
        ALTER TABLE `hrms_exit_records` ADD `version_no` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `status`;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_exit_records' AND COLUMN_NAME='withdrawal_requested_by_user_id') THEN
        ALTER TABLE `hrms_exit_records` ADD `withdrawal_requested_by_user_id` BIGINT UNSIGNED NULL AFTER `reviewed_at`, ADD `withdrawal_requested_at` DATETIME NULL AFTER `withdrawal_requested_by_user_id`;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_exit_records' AND COLUMN_NAME='reversal_of_exit_record_id') THEN
        ALTER TABLE `hrms_exit_records` ADD `reversal_of_exit_record_id` BIGINT UNSIGNED NULL AFTER `replacement_hiring_request_id`, ADD `reversed_by_user_id` BIGINT UNSIGNED NULL AFTER `completed_at`, ADD `reversed_at` DATETIME NULL AFTER `reversed_by_user_id`;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_exit_case_events' AND COLUMN_NAME='employee_id') THEN
        ALTER TABLE `hrms_exit_case_events`
          ADD `employee_id` BIGINT UNSIGNED NULL AFTER `exit_record_id`,
          ADD `actor_context` VARCHAR(80) NULL AFTER `actor_role`,
          ADD `before_json` LONGTEXT NULL AFTER `metadata_json`,
          ADD `after_json` LONGTEXT NULL AFTER `before_json`,
          ADD `reason` TEXT NULL AFTER `after_json`,
          ADD `source_module` VARCHAR(60) NULL AFTER `reason`,
          ADD `source_reference` VARCHAR(120) NULL AFTER `source_module`,
          ADD `ip_address` VARCHAR(60) NULL AFTER `source_reference`,
          ADD `request_id` VARCHAR(100) NULL AFTER `ip_address`;
    END IF;
END$$
CALL exit_v2_add_columns()$$
DROP PROCEDURE IF EXISTS exit_v2_add_columns$$
DELIMITER ;

DELIMITER $$
DROP PROCEDURE IF EXISTS exit_v2_add_indexes$$
CREATE PROCEDURE exit_v2_add_indexes()
BEGIN
    IF NOT EXISTS (SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_exit_records' AND INDEX_NAME='uq_hrms_exit_case_number') THEN
        CREATE UNIQUE INDEX `uq_hrms_exit_case_number` ON `hrms_exit_records` (`brand_id`,`case_number`);
    END IF;
    IF NOT EXISTS (SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_exit_records' AND INDEX_NAME='idx_hrms_exit_owner_stage') THEN
        CREATE INDEX `idx_hrms_exit_owner_stage` ON `hrms_exit_records` (`brand_id`,`case_owner_user_id`,`current_stage`);
    END IF;
    IF NOT EXISTS (SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_exit_records' AND INDEX_NAME='idx_hrms_exit_lwd') THEN
        CREATE INDEX `idx_hrms_exit_lwd` ON `hrms_exit_records` (`brand_id`,`approved_last_working_date`,`status`);
    END IF;
    IF NOT EXISTS (SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_exit_records' AND INDEX_NAME='idx_hrms_exit_confidentiality') THEN
        CREATE INDEX `idx_hrms_exit_confidentiality` ON `hrms_exit_records` (`brand_id`,`confidentiality`,`status`);
    END IF;
END$$
CALL exit_v2_add_indexes()$$
DROP PROCEDURE IF EXISTS exit_v2_add_indexes$$
DELIMITER ;

CREATE TABLE IF NOT EXISTS `hrms_exit_case_participants` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `brand_id` BIGINT UNSIGNED NOT NULL,
    `exit_record_id` BIGINT UNSIGNED NOT NULL,
    `employee_id` BIGINT UNSIGNED NOT NULL,
    `participant_user_id` BIGINT UNSIGNED NULL,
    `participant_role` VARCHAR(40) NOT NULL,
    `scope_key` VARCHAR(80) NULL,
    `status` VARCHAR(24) NOT NULL DEFAULT 'pending',
    `is_required` TINYINT(1) NOT NULL DEFAULT 1,
    `can_view_restricted` TINYINT(1) NOT NULL DEFAULT 0,
    `due_at` DATETIME NULL,
    `completed_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    KEY `idx_exit_participant_case` (`brand_id`,`exit_record_id`,`status`),
    KEY `idx_exit_participant_user` (`brand_id`,`participant_user_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hrms_exit_case_approvals` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `brand_id` BIGINT UNSIGNED NOT NULL,
    `exit_record_id` BIGINT UNSIGNED NOT NULL,
    `approval_step` VARCHAR(60) NOT NULL,
    `sequence_no` INT UNSIGNED NOT NULL DEFAULT 1,
    `approver_user_id` BIGINT UNSIGNED NULL,
    `approver_role` VARCHAR(60) NULL,
    `status` VARCHAR(24) NOT NULL DEFAULT 'pending',
    `decision_reason` TEXT NULL,
    `decided_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_exit_approval_step` (`brand_id`,`exit_record_id`,`approval_step`,`sequence_no`),
    KEY `idx_exit_approval_queue` (`brand_id`,`approver_user_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hrms_exit_workstreams` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `brand_id` BIGINT UNSIGNED NOT NULL,
    `exit_record_id` BIGINT UNSIGNED NOT NULL,
    `workstream_key` VARCHAR(60) NOT NULL,
    `workstream_name` VARCHAR(120) NOT NULL,
    `owner_department_id` BIGINT UNSIGNED NULL,
    `owner_user_id` BIGINT UNSIGNED NULL,
    `status` VARCHAR(24) NOT NULL DEFAULT 'not_started',
    `is_required` TINYINT(1) NOT NULL DEFAULT 1,
    `integration_owner` VARCHAR(60) NULL,
    `due_at` DATETIME NULL,
    `completed_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_exit_workstream` (`brand_id`,`exit_record_id`,`workstream_key`),
    KEY `idx_exit_workstream_owner` (`brand_id`,`owner_department_id`,`owner_user_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hrms_exit_tasks` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `brand_id` BIGINT UNSIGNED NOT NULL,
    `exit_record_id` BIGINT UNSIGNED NOT NULL,
    `workstream_id` BIGINT UNSIGNED NULL,
    `legacy_checklist_item_id` BIGINT UNSIGNED NULL,
    `task_key` VARCHAR(100) NULL,
    `task_title` VARCHAR(180) NOT NULL,
    `task_description` TEXT NULL,
    `owner_user_id` BIGINT UNSIGNED NULL,
    `owner_department_id` BIGINT UNSIGNED NULL,
    `status` VARCHAR(24) NOT NULL DEFAULT 'not_started',
    `is_mandatory` TINYINT(1) NOT NULL DEFAULT 1,
    `evidence_required` TINYINT(1) NOT NULL DEFAULT 0,
    `waiver_authority` VARCHAR(80) NULL,
    `integration_module` VARCHAR(60) NULL,
    `integration_reference` VARCHAR(120) NULL,
    `due_at` DATETIME NULL,
    `remarks` TEXT NULL,
    `completed_by_user_id` BIGINT UNSIGNED NULL,
    `completed_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_exit_task_legacy` (`legacy_checklist_item_id`),
    KEY `idx_exit_task_case` (`brand_id`,`exit_record_id`,`status`),
    KEY `idx_exit_task_owner` (`brand_id`,`owner_department_id`,`owner_user_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hrms_exit_task_dependencies` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `brand_id` BIGINT UNSIGNED NOT NULL,
    `exit_record_id` BIGINT UNSIGNED NOT NULL,
    `task_id` BIGINT UNSIGNED NOT NULL,
    `depends_on_task_id` BIGINT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_exit_task_dependency` (`brand_id`,`task_id`,`depends_on_task_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hrms_exit_task_evidence` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `brand_id` BIGINT UNSIGNED NOT NULL,
    `exit_record_id` BIGINT UNSIGNED NOT NULL,
    `task_id` BIGINT UNSIGNED NOT NULL,
    `dms_document_id` BIGINT UNSIGNED NULL,
    `evidence_type` VARCHAR(40) NOT NULL DEFAULT 'note',
    `reference_value` VARCHAR(255) NULL,
    `notes` TEXT NULL,
    `created_by_user_id` BIGINT UNSIGNED NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_exit_evidence_task` (`brand_id`,`task_id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hrms_exit_task_waivers` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `brand_id` BIGINT UNSIGNED NOT NULL,
    `exit_record_id` BIGINT UNSIGNED NOT NULL,
    `task_id` BIGINT UNSIGNED NOT NULL,
    `requested_by_user_id` BIGINT UNSIGNED NOT NULL,
    `request_reason` TEXT NOT NULL,
    `status` VARCHAR(24) NOT NULL DEFAULT 'requested',
    `decided_by_user_id` BIGINT UNSIGNED NULL,
    `decision_reason` TEXT NULL,
    `decided_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    KEY `idx_exit_waiver_task` (`brand_id`,`task_id`,`status`),
    KEY `idx_exit_waiver_queue` (`brand_id`,`status`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hrms_exit_knowledge_transfer_plans` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `brand_id` BIGINT UNSIGNED NOT NULL,
    `exit_record_id` BIGINT UNSIGNED NOT NULL,
    `owner_user_id` BIGINT UNSIGNED NULL,
    `status` VARCHAR(24) NOT NULL DEFAULT 'draft',
    `manager_signed_off_by_user_id` BIGINT UNSIGNED NULL,
    `manager_signed_off_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_exit_kt_plan` (`brand_id`,`exit_record_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hrms_exit_knowledge_transfer_items` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `brand_id` BIGINT UNSIGNED NOT NULL,
    `exit_record_id` BIGINT UNSIGNED NOT NULL,
    `plan_id` BIGINT UNSIGNED NOT NULL,
    `knowledge_area` VARCHAR(180) NOT NULL,
    `subject_reference` VARCHAR(180) NULL,
    `description` TEXT NULL,
    `recipient_user_id` BIGINT UNSIGNED NULL,
    `due_at` DATETIME NULL,
    `evidence_required` TINYINT(1) NOT NULL DEFAULT 0,
    `status` VARCHAR(24) NOT NULL DEFAULT 'not_started',
    `risk_blocker` TEXT NULL,
    `recipient_verified_at` DATETIME NULL,
    `manager_signed_off_at` DATETIME NULL,
    `completed_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    KEY `idx_exit_kt_item` (`brand_id`,`exit_record_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hrms_exit_interviews` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `brand_id` BIGINT UNSIGNED NOT NULL,
    `exit_record_id` BIGINT UNSIGNED NOT NULL,
    `interview_type` VARCHAR(40) NOT NULL DEFAULT 'exit_interview',
    `visibility` VARCHAR(24) NOT NULL DEFAULT 'internal',
    `status` VARCHAR(24) NOT NULL DEFAULT 'not_started',
    `responses_json` LONGTEXT NULL,
    `conducted_by_user_id` BIGINT UNSIGNED NULL,
    `conducted_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    KEY `idx_exit_interview_case` (`brand_id`,`exit_record_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hrms_exit_integration_links` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `brand_id` BIGINT UNSIGNED NOT NULL,
    `exit_record_id` BIGINT UNSIGNED NOT NULL,
    `integration_module` VARCHAR(60) NOT NULL,
    `purpose_key` VARCHAR(80) NOT NULL,
    `external_reference` VARCHAR(120) NULL,
    `status` VARCHAR(40) NOT NULL DEFAULT 'integration_unavailable',
    `is_required` TINYINT(1) NOT NULL DEFAULT 1,
    `request_json` LONGTEXT NULL,
    `response_json` LONGTEXT NULL,
    `last_error` TEXT NULL,
    `requested_at` DATETIME NULL,
    `updated_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_exit_integration_purpose` (`brand_id`,`exit_record_id`,`integration_module`,`purpose_key`),
    KEY `idx_exit_integration_status` (`brand_id`,`integration_module`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hrms_exit_access_actions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `brand_id` BIGINT UNSIGNED NOT NULL,
    `exit_record_id` BIGINT UNSIGNED NOT NULL,
    `employee_id` BIGINT UNSIGNED NOT NULL,
    `erp_user_id` BIGINT UNSIGNED NOT NULL,
    `erp_brand_id` BIGINT UNSIGNED NOT NULL,
    `module_key` VARCHAR(80) NOT NULL DEFAULT 'hrms',
    `action_key` VARCHAR(60) NOT NULL,
    `scheduled_for` DATETIME NULL,
    `status` VARCHAR(24) NOT NULL DEFAULT 'scheduled',
    `before_json` LONGTEXT NULL,
    `after_json` LONGTEXT NULL,
    `last_error` TEXT NULL,
    `requested_by_user_id` BIGINT UNSIGNED NULL,
    `executed_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_exit_access_action` (`brand_id`,`exit_record_id`,`action_key`),
    KEY `idx_exit_access_schedule` (`status`,`scheduled_for`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hrms_exit_documents` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `brand_id` BIGINT UNSIGNED NOT NULL,
    `exit_record_id` BIGINT UNSIGNED NOT NULL,
    `document_type` VARCHAR(60) NOT NULL,
    `dms_document_id` BIGINT UNSIGNED NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'not_generated',
    `employee_visible` TINYINT(1) NOT NULL DEFAULT 0,
    `version_no` INT UNSIGNED NOT NULL DEFAULT 1,
    `generated_by_user_id` BIGINT UNSIGNED NULL,
    `generated_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_exit_document_version` (`brand_id`,`exit_record_id`,`document_type`,`version_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hrms_exit_acknowledgements` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `brand_id` BIGINT UNSIGNED NOT NULL,
    `exit_record_id` BIGINT UNSIGNED NOT NULL,
    `document_id` BIGINT UNSIGNED NULL,
    `acknowledgement_key` VARCHAR(80) NOT NULL,
    `required_user_id` BIGINT UNSIGNED NULL,
    `status` VARCHAR(24) NOT NULL DEFAULT 'pending',
    `acknowledged_at` DATETIME NULL,
    `ip_address` VARCHAR(60) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_exit_ack` (`brand_id`,`exit_record_id`,`acknowledgement_key`,`required_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hrms_exit_replacement_links` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `brand_id` BIGINT UNSIGNED NOT NULL,
    `exit_record_id` BIGINT UNSIGNED NOT NULL,
    `assignment_id` BIGINT UNSIGNED NULL,
    `position_id` BIGINT UNSIGNED NULL,
    `seat_id` BIGINT UNSIGNED NULL,
    `recruitment_request_id` BIGINT UNSIGNED NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'not_requested',
    `last_error` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_exit_replacement` (`brand_id`,`exit_record_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hrms_exit_notification_deliveries` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `brand_id` BIGINT UNSIGNED NOT NULL,
    `exit_record_id` BIGINT UNSIGNED NOT NULL,
    `notification_key` VARCHAR(80) NOT NULL,
    `channel` VARCHAR(30) NOT NULL DEFAULT 'in_app',
    `recipient_user_id` BIGINT UNSIGNED NULL,
    `recipient_address` VARCHAR(180) NULL,
    `status` VARCHAR(24) NOT NULL DEFAULT 'queued',
    `provider_reference` VARCHAR(120) NULL,
    `last_error` TEXT NULL,
    `sent_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    KEY `idx_exit_notification_status` (`brand_id`,`status`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `hrms_permissions` (`permission_key`,`permission_name`,`module_key`,`description`,`status`)
VALUES
('exit.self.view','View My Exit','exit','View the authenticated employee own Exit journey.','active'),
('exit.self.create','Start Resignation','exit','Create an employee-owned resignation case.','active'),
('exit.self.withdraw','Request Exit Withdrawal','exit','Request withdrawal of the authenticated employee own case.','active'),
('exit.manager.view','View Manager Exit Queue','exit','View Exit cases in the authoritative reporting line.','active'),
('exit.manager.review','Review Team Exit Cases','exit','Submit reporting-manager review and handover sign-off.','active'),
('exit.cases.view','View HR Exit Inbox','exit','View standard Exit cases in the current brand.','active'),
('exit.confidential.view','View Restricted Exit Cases','exit','View restricted and highly restricted separation cases.','active'),
('exit.workbench.view','View Offboarding Workbench','exit','View cross-case offboarding operations.','active'),
('exit.waivers.approve','Approve Exit Task Waivers','exit','Approve or reject Exit task waiver requests.','active'),
('exit.documents.view','View Exit Documents','exit','View permitted Exit documents and readiness.','active'),
('exit.audit.view','View Exit Audit Log','exit','View immutable Exit case events.','active'),
('exit.insights.view','View Exit Insights','exit','View brand-scoped Exit operational insights.','active'),
('exit.cases.reverse','Reverse Completed Exit','exit','Perform governed administrative correction or reversal.','active')
ON DUPLICATE KEY UPDATE permission_name=VALUES(permission_name), description=VALUES(description), status='active';

START TRANSACTION;

UPDATE `hrms_exit_records`
SET `case_number` = CONCAT('EXIT-', DATE_FORMAT(COALESCE(created_at,NOW()),'%Y'), '-', LPAD(id,6,'0'))
WHERE `case_number` IS NULL OR `case_number` = '';

UPDATE `hrms_exit_records`
SET `exit_type` = CASE
      WHEN exit_type='contract_end' THEN 'contract_completion'
      WHEN exit_type='internship_end' THEN 'internship_completion'
      ELSE exit_type END,
    `separation_outcome` = CASE
      WHEN exit_type='resignation' THEN 'resigned'
      WHEN exit_type IN ('termination','management_separation') THEN 'terminated'
      WHEN exit_type='retirement' THEN 'retired'
      WHEN exit_type IN ('contract_end','contract_completion') THEN 'contract_completed'
      WHEN exit_type IN ('internship_end','internship_completion') THEN 'internship_completed'
      WHEN exit_type='absconding' THEN 'separated_absconding'
      WHEN exit_type='mutual_separation' THEN 'mutually_separated'
      WHEN exit_type='death_in_service' THEN 'deceased'
      ELSE NULL END,
    `current_stage` = CASE status
      WHEN 'under_review' THEN 'manager_review'
      WHEN 'notice_period' THEN 'notice_active'
      WHEN 'clearance_pending' THEN 'offboarding_active'
      WHEN 'final_settlement_pending' THEN 'settlement_pending'
      WHEN 'ready_to_exit' THEN 'closure_ready'
      ELSE status END,
    `confidentiality` = CASE
      WHEN exit_type IN ('termination','absconding','management_separation','death_in_service') THEN 'highly_restricted'
      WHEN exit_type='mutual_separation' THEN 'restricted'
      ELSE confidentiality END,
    `next_action` = CASE status
      WHEN 'submitted' THEN 'Manager review'
      WHEN 'under_review' THEN 'Complete decision reviews'
      WHEN 'notice_period' THEN 'Start offboarding workstreams'
      WHEN 'clearance_pending' THEN 'Complete mandatory workstreams'
      WHEN 'final_settlement_pending' THEN 'Await Finance/Payroll settlement status'
      WHEN 'ready_to_exit' THEN 'Complete final readiness review'
      ELSE next_action END;

INSERT IGNORE INTO `hrms_exit_workstreams`
(`brand_id`,`exit_record_id`,`workstream_key`,`workstream_name`,`status`,`is_required`,`integration_owner`,`created_at`,`updated_at`)
SELECT e.brand_id,e.id,seed.workstream_key,seed.workstream_name,
       CASE WHEN e.status='completed' THEN 'completed' ELSE 'not_started' END,
       seed.is_required,seed.integration_owner,e.created_at,NOW()
FROM `hrms_exit_records` e
JOIN (
    SELECT 'manager' workstream_key,'Manager clearance' workstream_name,1 is_required,NULL integration_owner UNION ALL
    SELECT 'knowledge_transfer','Knowledge transfer',1,NULL UNION ALL
    SELECT 'asset_return','Asset return',1,'assets' UNION ALL
    SELECT 'it_access','IT and application access',1,'erp' UNION ALL
    SELECT 'facilities','Facilities',0,NULL UNION ALL
    SELECT 'administration','Administration',0,NULL UNION ALL
    SELECT 'finance','Finance',1,'finance' UNION ALL
    SELECT 'payroll','Payroll',1,'payroll' UNION ALL
    SELECT 'hr','HR closure',1,NULL UNION ALL
    SELECT 'security','Security',0,NULL
) seed;

INSERT IGNORE INTO `hrms_exit_tasks`
(`brand_id`,`exit_record_id`,`workstream_id`,`legacy_checklist_item_id`,`task_key`,`task_title`,`owner_user_id`,`owner_department_id`,`status`,`is_mandatory`,`evidence_required`,`integration_module`,`due_at`,`remarks`,`completed_by_user_id`,`completed_at`,`created_at`,`updated_at`)
SELECT i.brand_id,i.exit_record_id,w.id,i.id,i.item_key,i.item_title,i.assigned_to_user_id,i.assigned_department_id,
       CASE i.status WHEN 'pending' THEN 'not_started' ELSE i.status END,
       1,0,
       CASE i.item_type WHEN 'asset_return' THEN 'assets' WHEN 'payroll' THEN 'payroll' WHEN 'attendance' THEN 'attendance_leave' WHEN 'system_access' THEN 'erp' ELSE NULL END,
       CASE WHEN i.due_date IS NULL THEN NULL ELSE CONCAT(i.due_date,' 23:59:59') END,
       i.notes,i.completed_by_user_id,i.completed_at,i.created_at,i.updated_at
FROM `hrms_exit_checklist_items` i
LEFT JOIN `hrms_exit_workstreams` w
  ON w.brand_id=i.brand_id AND w.exit_record_id=i.exit_record_id
 AND w.workstream_key=CASE i.item_type
      WHEN 'handover' THEN 'knowledge_transfer'
      WHEN 'asset_return' THEN 'asset_return'
      WHEN 'payroll' THEN 'payroll'
      WHEN 'system_access' THEN 'it_access'
      ELSE 'hr' END;

UPDATE `hrms_exit_checklist_requirements`
SET item_title='Verify brand-scoped HRMS access cutoff', item_key='hrms_access_cutoff', updated_at=NOW()
WHERE item_key='efactor_access_deactivation';

UPDATE `hrms_exit_checklist_items`
SET item_title='Verify brand-scoped HRMS access cutoff', item_key='hrms_access_cutoff', updated_at=NOW()
WHERE item_key='efactor_access_deactivation';

INSERT IGNORE INTO `hrms_exit_migration_audit` (`migration_key`,`subject_type`,`subject_key`,`metadata_json`)
SELECT @exit_v2_migration_key,'legacy_case',CAST(id AS CHAR),JSON_OBJECT('original_status',status,'case_number',case_number)
FROM `hrms_exit_records`;

COMMIT;
