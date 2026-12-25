-- HRMS Recruitment Pre-Offer schema reconciliation (Phases 1–3)
-- Date: 2026-10-02
-- Purpose: Additive / idempotent CREATE + column adds for clean/new environments
--          where Phase 1/2 base SQL files are missing beside Phase 3.
-- Safe: no DROPs, no data deletes. Compatible with MySQL 5.7 / 8 and PHP 7.4 apps.
-- Apply order:
--   1) This file (reconciles Phase 1 cases/documents + Phase 2 tokens + Phase 3 review columns)
--   2) app/Databases/hrms_recruitment_onboarding_phase5_20261001.sql (if needed)
-- Existing live DBs that already have these tables/columns are no-ops.

SET @db := DATABASE();

-- ---------------------------------------------------------------------------
-- Phase 1: Pre-offer cases (LOI metadata + case lifecycle)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `hrms_recruitment_pre_offer_cases` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `brand_id` BIGINT UNSIGNED NOT NULL,
  `application_id` BIGINT UNSIGNED NOT NULL,
  `candidate_id` BIGINT UNSIGNED NOT NULL,
  `job_id` BIGINT UNSIGNED NOT NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'draft',
  `submission_deadline` DATE NULL,
  `instructions` VARCHAR(2000) NULL,
  `loi_storage_path` VARCHAR(700) NULL,
  `loi_original_name` VARCHAR(255) NULL,
  `loi_mime_type` VARCHAR(120) NULL,
  `loi_size_bytes` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `loi_sha256` CHAR(64) NULL,
  `loi_version` INT UNSIGNED NOT NULL DEFAULT 0,
  `loi_uploaded_by_user_id` BIGINT UNSIGNED NULL,
  `loi_uploaded_at` DATETIME NULL,
  `loi_sent_at` DATETIME NULL,
  `loi_sent_by_user_id` BIGINT UNSIGNED NULL,
  `loi_send_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `candidate_submitted_at` DATETIME NULL,
  `verified_by_user_id` BIGINT UNSIGNED NULL,
  `verified_at` DATETIME NULL,
  `created_by_user_id` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_recruit_pre_offer_application` (`brand_id`,`application_id`),
  KEY `idx_recruit_pre_offer_candidate` (`brand_id`,`candidate_id`),
  KEY `idx_recruit_pre_offer_job` (`brand_id`,`job_id`),
  KEY `idx_recruit_pre_offer_status` (`brand_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Phase 1 + 2 document checklist + candidate upload metadata
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `hrms_recruitment_pre_offer_documents` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `brand_id` BIGINT UNSIGNED NOT NULL,
  `pre_offer_case_id` BIGINT UNSIGNED NOT NULL,
  `document_key` VARCHAR(80) NOT NULL,
  `document_label` VARCHAR(180) NOT NULL,
  `is_required` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 10,
  `status` VARCHAR(32) NOT NULL DEFAULT 'missing',
  `candidate_storage_path` VARCHAR(700) NULL,
  `candidate_original_name` VARCHAR(255) NULL,
  `candidate_mime_type` VARCHAR(120) NULL,
  `candidate_size_bytes` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `candidate_sha256` CHAR(64) NULL,
  `candidate_uploaded_at` DATETIME NULL,
  `candidate_submitted_at` DATETIME NULL,
  `review_note` VARCHAR(1000) NULL,
  `reviewed_by_user_id` BIGINT UNSIGNED NULL,
  `reviewed_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_recruit_pre_offer_doc` (`brand_id`,`pre_offer_case_id`,`document_key`),
  KEY `idx_recruit_pre_offer_doc_status` (`brand_id`,`pre_offer_case_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Phase 2: hashed public upload tokens (never store raw token)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `hrms_recruitment_pre_offer_tokens` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `brand_id` BIGINT UNSIGNED NOT NULL,
  `pre_offer_case_id` BIGINT UNSIGNED NOT NULL,
  `application_id` BIGINT UNSIGNED NOT NULL,
  `candidate_id` BIGINT UNSIGNED NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `status` VARCHAR(24) NOT NULL DEFAULT 'active',
  `expires_at` DATETIME NOT NULL,
  `loi_storage_path` VARCHAR(700) NOT NULL,
  `loi_original_name` VARCHAR(255) NOT NULL,
  `loi_mime_type` VARCHAR(120) NOT NULL DEFAULT 'application/pdf',
  `loi_sha256` CHAR(64) NULL,
  `loi_version` INT UNSIGNED NOT NULL DEFAULT 1,
  `outbox_id` BIGINT UNSIGNED NULL,
  `access_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `last_access_at` DATETIME NULL,
  `revoked_at` DATETIME NULL,
  `created_by_user_id` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_recruit_pre_offer_token_hash` (`token_hash`),
  KEY `idx_recruit_pre_offer_token_case` (`brand_id`,`pre_offer_case_id`,`status`),
  KEY `idx_recruit_pre_offer_token_expiry` (`status`,`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Phase 3 column backfill (idempotent) — same as hrms_recruitment_pre_offer_phase3_20261001.sql
-- ---------------------------------------------------------------------------
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='hrms_recruitment_pre_offer_documents' AND COLUMN_NAME='review_note')=0,
  'ALTER TABLE `hrms_recruitment_pre_offer_documents` ADD COLUMN `review_note` VARCHAR(1000) NULL AFTER `candidate_submitted_at`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='hrms_recruitment_pre_offer_documents' AND COLUMN_NAME='reviewed_by_user_id')=0,
  'ALTER TABLE `hrms_recruitment_pre_offer_documents` ADD COLUMN `reviewed_by_user_id` BIGINT UNSIGNED NULL AFTER `review_note`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='hrms_recruitment_pre_offer_documents' AND COLUMN_NAME='reviewed_at')=0,
  'ALTER TABLE `hrms_recruitment_pre_offer_documents` ADD COLUMN `reviewed_at` DATETIME NULL AFTER `reviewed_by_user_id`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='hrms_recruitment_pre_offer_cases' AND COLUMN_NAME='verified_by_user_id')=0,
  'ALTER TABLE `hrms_recruitment_pre_offer_cases` ADD COLUMN `verified_by_user_id` BIGINT UNSIGNED NULL AFTER `candidate_submitted_at`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='hrms_recruitment_pre_offer_cases' AND COLUMN_NAME='verified_at')=0,
  'ALTER TABLE `hrms_recruitment_pre_offer_cases` ADD COLUMN `verified_at` DATETIME NULL AFTER `verified_by_user_id`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- Phase 2 LOI sent columns on older Phase-1-only installs
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='hrms_recruitment_pre_offer_cases' AND COLUMN_NAME='loi_sent_at')=0,
  'ALTER TABLE `hrms_recruitment_pre_offer_cases` ADD COLUMN `loi_sent_at` DATETIME NULL AFTER `loi_uploaded_at`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='hrms_recruitment_pre_offer_documents' AND COLUMN_NAME='candidate_storage_path')=0,
  'ALTER TABLE `hrms_recruitment_pre_offer_documents` ADD COLUMN `candidate_storage_path` VARCHAR(700) NULL AFTER `status`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
