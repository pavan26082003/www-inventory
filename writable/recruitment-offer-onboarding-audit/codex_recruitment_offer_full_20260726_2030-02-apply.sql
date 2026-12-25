-- Recruitment offer -> onboarding -> Employee Master additive schema
-- REVIEW-ONLY: do not execute against production without owner approval and a fresh 01-precheck.sql result.
USE `codex_recruitment_offer_full_20260726_2030`;

SET @migration_name := 'recruitment_offer_onboarding_v1';
SET @migration_started_at := NOW();

-- MySQL DDL commits implicitly. The guards below run before the first ALTER so
-- an unsafe target stops without a partially applied schema. Data backfills are
-- deterministic and the rollback script deliberately refuses destructive reversal.

DELIMITER $$
DROP PROCEDURE IF EXISTS recruitment_add_index$$
DROP PROCEDURE IF EXISTS recruitment_add_column$$
DROP PROCEDURE IF EXISTS recruitment_assert_zero$$
CREATE PROCEDURE recruitment_add_column(
    IN p_table VARCHAR(128),
    IN p_column VARCHAR(128),
    IN p_definition TEXT
)
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table AND COLUMN_NAME = p_column
    ) THEN
        SET @column_sql = CONCAT(
            'ALTER TABLE `', REPLACE(p_table, '`', '``'),
            '` ADD COLUMN `', REPLACE(p_column, '`', '``'), '` ', p_definition
        );
        PREPARE recruitment_column_stmt FROM @column_sql;
        EXECUTE recruitment_column_stmt;
        DEALLOCATE PREPARE recruitment_column_stmt;
    END IF;
END$$
CREATE PROCEDURE recruitment_add_index(
    IN p_table VARCHAR(128),
    IN p_index VARCHAR(128),
    IN p_definition TEXT
)
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table AND INDEX_NAME = p_index
    ) THEN
        SET @index_sql = CONCAT('ALTER TABLE `', REPLACE(p_table, '`', '``'), '` ADD ', p_definition);
        PREPARE recruitment_index_stmt FROM @index_sql;
        EXECUTE recruitment_index_stmt;
        DEALLOCATE PREPARE recruitment_index_stmt;
    END IF;
END$$
CREATE PROCEDURE recruitment_assert_zero(
    IN p_exception_count BIGINT,
    IN p_message VARCHAR(255)
)
BEGIN
    IF p_exception_count <> 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = p_message;
    END IF;
END$$
DELIMITER ;

SET @duplicate_onboarding_by_offer := (
    SELECT COUNT(*) FROM (
        SELECT brand_id, offer_id
        FROM hrms_onboarding_records
        WHERE offer_id IS NOT NULL
        GROUP BY brand_id, offer_id
        HAVING COUNT(*) > 1
    ) duplicate_rows
);
CALL recruitment_assert_zero(@duplicate_onboarding_by_offer, 'Stop: duplicate onboarding rows exist for an offer.');

SET @orphan_document_checklist := (
    SELECT COUNT(*)
    FROM hrms_onboarding_document_checklist c
    LEFT JOIN hrms_onboarding_records n ON n.id = c.onboarding_id
    WHERE n.id IS NULL
);
CALL recruitment_assert_zero(@orphan_document_checklist, 'Stop: orphan onboarding document checklist rows cannot be brand backfilled.');

CALL recruitment_add_column('hrms_recruitment_offers','currency_code','char(3) NULL AFTER `offered_ctc`');
CALL recruitment_add_column('hrms_recruitment_offers','workforce_authority','enum(''legacy_headcount'',''positions'') NOT NULL DEFAULT ''legacy_headcount'' AFTER `job_id`');
CALL recruitment_add_column('hrms_recruitment_offers','offered_position_id','bigint unsigned NULL AFTER `offered_designation_id`');
CALL recruitment_add_column('hrms_recruitment_offers','offered_seat_id','bigint unsigned NULL AFTER `offered_position_id`');
CALL recruitment_add_column('hrms_recruitment_offers','reporting_manager_user_id','bigint unsigned NULL AFTER `offered_seat_id`');
CALL recruitment_add_column('hrms_recruitment_offers','offer_version','int unsigned NOT NULL DEFAULT 0 AFTER `approval_status`');
CALL recruitment_add_column('hrms_recruitment_offers','approved_snapshot_json','longtext NULL AFTER `approval_reason`');
CALL recruitment_add_column('hrms_recruitment_offers','approved_snapshot_hash','char(64) NULL AFTER `approved_snapshot_json`');
CALL recruitment_add_column('hrms_recruitment_offers','final_snapshot_hash','char(64) NULL AFTER `offer_letter_html`');
CALL recruitment_add_column('hrms_recruitment_offers','offer_letter_path','varchar(500) NULL AFTER `final_snapshot_hash`');
CALL recruitment_add_column('hrms_recruitment_offers','response_token_hash','char(64) NULL AFTER `final_snapshot_hash`');
CALL recruitment_add_column('hrms_recruitment_offers','response_token_expires_at','datetime NULL AFTER `response_token_hash`');
CALL recruitment_add_column('hrms_recruitment_offers','response_token_used_at','datetime NULL AFTER `response_token_expires_at`');
CALL recruitment_add_column('hrms_recruitment_offers','candidate_response_snapshot_hash','char(64) NULL AFTER `response_token_used_at`');
CALL recruitment_add_column('hrms_recruitment_offers','candidate_response_ip','varchar(80) NULL AFTER `candidate_response_snapshot_hash`');
CALL recruitment_add_column('hrms_recruitment_offers','candidate_response_user_agent_hash','char(64) NULL AFTER `candidate_response_ip`');
CALL recruitment_add_column('hrms_recruitment_offers','viewed_at','datetime NULL AFTER `offer_sent_at`');
CALL recruitment_add_column('hrms_recruitment_offers','withdrawn_at','datetime NULL AFTER `cancelled_at`');
CALL recruitment_add_column('hrms_recruitment_offers','superseded_by_offer_id','bigint unsigned NULL AFTER `withdrawn_at`');
CALL recruitment_add_column('hrms_recruitment_offers','last_delivery_status','enum(''not_sent'',''queued'',''sent'',''failed'') NOT NULL DEFAULT ''not_sent'' AFTER `sent_by_user_id`');
CALL recruitment_add_column('hrms_recruitment_offers','last_delivery_attempt_id','bigint unsigned NULL AFTER `last_delivery_status`');
CALL recruitment_add_column('hrms_recruitment_offers','delivery_in_progress_at','datetime NULL AFTER `last_delivery_attempt_id`');

ALTER TABLE `hrms_recruitment_offers`
    MODIFY COLUMN `offer_status` enum('draft','sent','accepted','rejected','expired','cancelled','withdrawn','superseded')
        NOT NULL DEFAULT 'draft';

CREATE TABLE IF NOT EXISTS `hrms_recruitment_offer_versions` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `brand_id` bigint unsigned NOT NULL,
    `offer_id` bigint unsigned NOT NULL,
    `version_no` int unsigned NOT NULL,
    `template_id` bigint unsigned NULL,
    `final_snapshot_hash` char(64) NOT NULL,
    `document_path` varchar(500) NULL,
    `letter_html` longtext NOT NULL,
    `generated_by_user_id` bigint unsigned NULL,
    `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_hrms_offer_version` (`brand_id`,`offer_id`,`version_no`),
    KEY `idx_hrms_offer_version_hash` (`brand_id`,`final_snapshot_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CALL recruitment_add_column('hrms_recruitment_handoffs','onboarding_id','bigint unsigned NULL AFTER `downstream_reference_id`');
CALL recruitment_add_column('hrms_recruitment_handoffs','workforce_authority','enum(''legacy_headcount'',''positions'') NOT NULL DEFAULT ''legacy_headcount'' AFTER `job_id`');
CALL recruitment_add_column('hrms_recruitment_handoffs','position_id','bigint unsigned NULL AFTER `job_id`');
CALL recruitment_add_column('hrms_recruitment_handoffs','seat_id','bigint unsigned NULL AFTER `position_id`');
CALL recruitment_add_column('hrms_recruitment_handoffs','offer_snapshot_hash','char(64) NULL AFTER `handoff_note`');
CALL recruitment_add_column('hrms_recruitment_handoffs','idempotency_key','char(64) NULL AFTER `offer_snapshot_hash`');
CALL recruitment_add_column('hrms_recruitment_handoffs','employee_id','bigint unsigned NULL AFTER `onboarding_id`');
CALL recruitment_add_column('hrms_recruitment_handoffs','completed_at','datetime NULL AFTER `employee_id`');
CALL recruitment_add_column('hrms_recruitment_handoffs','last_error','varchar(600) NULL AFTER `completed_at`');

ALTER TABLE `hrms_recruitment_handoffs`
    MODIFY COLUMN `status` enum('pending','acknowledged','imported','cancelled','failed','completed')
        NOT NULL DEFAULT 'pending';

CALL recruitment_add_column('hrms_onboarding_records','handoff_id','bigint unsigned NULL AFTER `offer_id`');
CALL recruitment_add_column('hrms_onboarding_records','job_id','bigint unsigned NULL AFTER `application_id`');
CALL recruitment_add_column('hrms_onboarding_records','workforce_authority','enum(''legacy_headcount'',''positions'') NOT NULL DEFAULT ''legacy_headcount'' AFTER `job_id`');
CALL recruitment_add_column('hrms_onboarding_records','position_id','bigint unsigned NULL AFTER `job_id`');
CALL recruitment_add_column('hrms_onboarding_records','seat_id','bigint unsigned NULL AFTER `position_id`');
CALL recruitment_add_column('hrms_onboarding_records','hr_owner_user_id','bigint unsigned NULL AFTER `joining_date`');
CALL recruitment_add_column('hrms_onboarding_records','offer_snapshot_hash','char(64) NULL AFTER `hr_owner_user_id`');
CALL recruitment_add_column('hrms_onboarding_records','erp_user_id','bigint unsigned NULL AFTER `main_user_id`');
CALL recruitment_add_column('hrms_onboarding_records','identity_verified_by_user_id','bigint unsigned NULL AFTER `erp_user_id`');
CALL recruitment_add_column('hrms_onboarding_records','identity_verified_at','datetime NULL AFTER `identity_verified_by_user_id`');
CALL recruitment_add_column('hrms_onboarding_records','readiness_approved_by_user_id','bigint unsigned NULL AFTER `identity_verified_at`');
CALL recruitment_add_column('hrms_onboarding_records','readiness_approved_at','datetime NULL AFTER `readiness_approved_by_user_id`');
CALL recruitment_add_column('hrms_onboarding_records','conversion_idempotency_key','char(64) NULL AFTER `readiness_approved_at`');
CALL recruitment_add_column('hrms_onboarding_records','conversion_attempted_at','datetime NULL AFTER `conversion_idempotency_key`');
CALL recruitment_add_column('hrms_onboarding_records','blocking_exception','varchar(600) NULL AFTER `conversion_attempted_at`');

CALL recruitment_add_column('hrms_onboarding_tasks','is_required','tinyint(1) NOT NULL DEFAULT 1 AFTER `task_key`');
CALL recruitment_add_column('hrms_onboarding_tasks','blocks_conversion','tinyint(1) NOT NULL DEFAULT 1 AFTER `is_required`');
CALL recruitment_add_column('hrms_onboarding_tasks','can_defer','tinyint(1) NOT NULL DEFAULT 0 AFTER `blocks_conversion`');
CALL recruitment_add_column('hrms_onboarding_tasks','evidence_note','text NULL AFTER `notes`');
CALL recruitment_add_column('hrms_onboarding_tasks','waived_by_user_id','bigint unsigned NULL AFTER `evidence_note`');
CALL recruitment_add_column('hrms_onboarding_tasks','waived_at','datetime NULL AFTER `waived_by_user_id`');
CALL recruitment_add_column('hrms_onboarding_tasks','waiver_reason','text NULL AFTER `waived_at`');

CALL recruitment_add_column('hrms_onboarding_document_checklist','brand_id','bigint unsigned NULL AFTER `id`');
CALL recruitment_add_column('hrms_onboarding_document_checklist','requirement_id','bigint unsigned NULL AFTER `brand_id`');
CALL recruitment_add_column('hrms_onboarding_document_checklist','is_required','tinyint(1) NULL AFTER `requirement_id`');
CALL recruitment_add_column('hrms_onboarding_document_checklist','blocks_conversion','tinyint(1) NULL AFTER `is_required`');
CALL recruitment_add_column('hrms_onboarding_document_checklist','storage_driver','enum(''dms'',''secure_local'') NULL AFTER `dms_document_id`');
CALL recruitment_add_column('hrms_onboarding_document_checklist','local_current_version_id','bigint unsigned NULL AFTER `storage_driver`');
CALL recruitment_add_column('hrms_onboarding_document_checklist','submitted_at','datetime NULL AFTER `verification_status`');
CALL recruitment_add_column('hrms_onboarding_document_checklist','reviewed_by_user_id','bigint unsigned NULL AFTER `submitted_at`');
CALL recruitment_add_column('hrms_onboarding_document_checklist','reviewed_at','datetime NULL AFTER `reviewed_by_user_id`');
CALL recruitment_add_column('hrms_onboarding_document_checklist','review_note','text NULL AFTER `reviewed_at`');
CALL recruitment_add_column('hrms_onboarding_document_checklist','replacement_reason','text NULL AFTER `review_note`');

START TRANSACTION;
UPDATE `hrms_onboarding_document_checklist` c
INNER JOIN `hrms_onboarding_records` n ON n.id = c.onboarding_id
SET c.brand_id = n.brand_id
WHERE c.brand_id IS NULL;
COMMIT;

ALTER TABLE `hrms_onboarding_document_checklist`
    MODIFY COLUMN `brand_id` bigint unsigned NOT NULL;

CREATE TABLE IF NOT EXISTS `hrms_onboarding_document_versions` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `brand_id` bigint unsigned NOT NULL,
    `onboarding_id` bigint unsigned NOT NULL,
    `checklist_id` bigint unsigned NOT NULL,
    `version_no` int unsigned NOT NULL,
    `storage_path` varchar(500) NOT NULL,
    `original_name` varchar(255) NOT NULL,
    `mime_type` varchar(150) NOT NULL,
    `size_bytes` bigint unsigned NOT NULL,
    `sha256_hash` char(64) NOT NULL,
    `uploaded_by_user_id` bigint unsigned NULL,
    `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_hrms_onb_doc_version` (`brand_id`,`onboarding_id`,`checklist_id`,`version_no`),
    KEY `idx_hrms_onb_doc_version_current` (`brand_id`,`checklist_id`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CALL recruitment_add_column('hrms_recruitment_interviews','interview_end_at','datetime NULL AFTER `interview_at`');
CALL recruitment_add_column('hrms_recruitment_interviews','timezone','varchar(80) NOT NULL DEFAULT ''Asia/Calcutta'' AFTER `interview_end_at`');

CALL recruitment_add_column('hrms_onboarding_acknowledgements','is_required','tinyint(1) NOT NULL DEFAULT 1 AFTER `ack_type`');
CALL recruitment_add_column('hrms_onboarding_acknowledgements','blocks_conversion','tinyint(1) NOT NULL DEFAULT 1 AFTER `is_required`');
CALL recruitment_add_column('hrms_onboarding_acknowledgements','snapshot_hash','char(64) NULL AFTER `body_html`');
CALL recruitment_add_column('hrms_onboarding_acknowledgements','waived_by_user_id','bigint unsigned NULL AFTER `accepted_ip`');
CALL recruitment_add_column('hrms_onboarding_acknowledgements','waived_at','datetime NULL AFTER `waived_by_user_id`');
CALL recruitment_add_column('hrms_onboarding_acknowledgements','waiver_reason','text NULL AFTER `waived_at`');

CALL recruitment_add_column('hrms_onboarding_asset_handovers','is_required','tinyint(1) NOT NULL DEFAULT 1 AFTER `asset_type`');
CALL recruitment_add_column('hrms_onboarding_asset_handovers','blocks_conversion','tinyint(1) NOT NULL DEFAULT 0 AFTER `is_required`');
CALL recruitment_add_column('hrms_onboarding_asset_handovers','may_defer','tinyint(1) NOT NULL DEFAULT 1 AFTER `blocks_conversion`');
CALL recruitment_add_column('hrms_onboarding_asset_handovers','responsible_user_id','bigint unsigned NULL AFTER `issue_status`');
CALL recruitment_add_column('hrms_onboarding_asset_handovers','completion_evidence','text NULL AFTER `notes`');
CALL recruitment_add_column('hrms_onboarding_asset_handovers','deferred_by_user_id','bigint unsigned NULL AFTER `completion_evidence`');
CALL recruitment_add_column('hrms_onboarding_asset_handovers','deferred_at','datetime NULL AFTER `deferred_by_user_id`');
CALL recruitment_add_column('hrms_onboarding_asset_handovers','defer_reason','text NULL AFTER `deferred_at`');

CALL recruitment_add_index('hrms_recruitment_offers', 'idx_hrms_offer_position',
    'INDEX `idx_hrms_offer_position` (`brand_id`,`offered_position_id`)');
CALL recruitment_add_index('hrms_recruitment_offers', 'idx_hrms_offer_seat',
    'INDEX `idx_hrms_offer_seat` (`brand_id`,`offered_seat_id`)');
CALL recruitment_add_index('hrms_recruitment_offers', 'uq_hrms_offer_response_token',
    'UNIQUE INDEX `uq_hrms_offer_response_token` (`response_token_hash`)');
CALL recruitment_add_index('hrms_recruitment_handoffs', 'uq_hrms_handoff_onboarding',
    'UNIQUE INDEX `uq_hrms_handoff_onboarding` (`brand_id`,`onboarding_id`)');
CALL recruitment_add_index('hrms_recruitment_handoffs', 'uq_hrms_handoff_idempotency',
    'UNIQUE INDEX `uq_hrms_handoff_idempotency` (`brand_id`,`idempotency_key`)');
CALL recruitment_add_index('hrms_onboarding_records', 'uq_hrms_onboarding_offer_brand',
    'UNIQUE INDEX `uq_hrms_onboarding_offer_brand` (`brand_id`,`offer_id`)');
CALL recruitment_add_index('hrms_onboarding_records', 'uq_hrms_onboarding_handoff_brand',
    'UNIQUE INDEX `uq_hrms_onboarding_handoff_brand` (`brand_id`,`handoff_id`)');
CALL recruitment_add_index('hrms_onboarding_records', 'uq_hrms_onboarding_conversion_key',
    'UNIQUE INDEX `uq_hrms_onboarding_conversion_key` (`brand_id`,`conversion_idempotency_key`)');
CALL recruitment_add_index('hrms_onboarding_document_checklist', 'idx_hrms_onb_doc_brand_case',
    'INDEX `idx_hrms_onb_doc_brand_case` (`brand_id`,`onboarding_id`)');

DROP PROCEDURE IF EXISTS recruitment_add_index;
DROP PROCEDURE IF EXISTS recruitment_add_column;
DROP PROCEDURE IF EXISTS recruitment_assert_zero;

INSERT INTO `hrms_permissions`
    (`permission_key`, `permission_name`, `module_key`, `description`, `status`, `created_at`)
SELECT permission_key, permission_name, 'recruitment', description, 'active', NOW()
FROM (
    SELECT 'recruitment.onboarding.view' permission_key, 'View Recruitment Onboarding' permission_name, 'View brand-scoped Recruitment onboarding cases.' description UNION ALL
    SELECT 'recruitment.onboarding.manage', 'Manage Recruitment Onboarding', 'Manage onboarding tasks and requirements.' UNION ALL
    SELECT 'recruitment.onboarding.documents.verify', 'Verify Onboarding Documents', 'Verify or reject candidate onboarding documents.' UNION ALL
    SELECT 'recruitment.onboarding.identity.verify', 'Verify Onboarding Identity', 'Link and verify an active eFactor/ERP identity.' UNION ALL
    SELECT 'recruitment.onboarding.acknowledgements.manage', 'Manage Onboarding Acknowledgements', 'Generate and manage candidate acknowledgements.' UNION ALL
    SELECT 'recruitment.onboarding.handovers.manage', 'Manage Onboarding Handovers', 'Track onboarding asset and access handovers.' UNION ALL
    SELECT 'recruitment.onboarding.readiness.approve', 'Approve Joining Readiness', 'Approve readiness after every required gate passes.' UNION ALL
    SELECT 'recruitment.onboarding.convert', 'Convert Candidate to Employee', 'Submit a verified candidate to Employee Master.' UNION ALL
    SELECT 'recruitment.onboarding.waive', 'Waive Onboarding Requirement', 'Waive a requirement with an audited reason.' UNION ALL
    SELECT 'recruitment.communications.retry', 'Retry Recruitment Communication', 'Retry a failed Recruitment email delivery.'
) proposed
WHERE NOT EXISTS (
    SELECT 1 FROM hrms_permissions existing WHERE existing.permission_key = proposed.permission_key
);

SELECT @migration_name AS migration_name, @migration_started_at AS started_at, NOW() AS finished_at;
