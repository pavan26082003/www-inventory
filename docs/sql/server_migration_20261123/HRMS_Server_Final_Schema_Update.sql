-- =============================================================================
-- HRMS_Server_Final_Schema_Update.sql
-- Purpose: Bring production hrms_db schema in line with latest local HRMS code.
-- MySQL: 5.7.44 compatible
-- Collation: utf8mb4_unicode_ci (explicit; never utf8mb4_0900_ai_ci)
-- Safety:
--   - No DROP of populated tables
--   - No local demo data import
--   - No Factor DB changes
--   - No changes to server-only attendance views (hrms_v_*)
--   - Idempotent CREATE TABLE IF NOT EXISTS + guarded ADD COLUMN
-- Execute AFTER backup + preflight. USE hrms_db only.
-- =============================================================================

USE `hrms_db`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 1;

SELECT 'MIGRATION_START' AS phase, NOW() AS ran_at, DATABASE() AS db_name, VERSION() AS mysql_version;

-- =============================================================================
-- A) Company Documents & Policies (6 tables)
-- =============================================================================

CREATE TABLE IF NOT EXISTS `hrms_company_documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `status` enum('draft','published','archived') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `visibility` enum('all','branch','department') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'all',
  `branch_id` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `department_id` bigint(20) unsigned DEFAULT NULL,
  `acknowledgment_required` tinyint(1) NOT NULL DEFAULT '0',
  `current_version_id` bigint(20) unsigned DEFAULT NULL,
  `created_by_user_id` bigint(20) unsigned DEFAULT NULL,
  `updated_by_user_id` bigint(20) unsigned DEFAULT NULL,
  `published_at` datetime DEFAULT NULL,
  `archived_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_co_docs_brand_status` (`brand_id`,`status`),
  KEY `idx_hrms_co_docs_brand_category` (`brand_id`,`category`),
  KEY `idx_hrms_co_docs_current_version` (`current_version_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hrms_company_document_versions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `document_id` bigint(20) unsigned NOT NULL,
  `version_label` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `change_summary` text COLLATE utf8mb4_unicode_ci,
  `employee_message` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('draft','published','superseded') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `effective_date` date DEFAULT NULL,
  `acknowledgment_required` tinyint(1) NOT NULL DEFAULT '0',
  `original_filename` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `stored_filename` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `storage_key` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `mime_type` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `file_size` int(10) unsigned NOT NULL DEFAULT '0',
  `file_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `uploaded_by_user_id` bigint(20) unsigned DEFAULT NULL,
  `published_by_user_id` bigint(20) unsigned DEFAULT NULL,
  `published_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_co_doc_version` (`document_id`,`version_label`),
  KEY `idx_hrms_co_doc_ver_brand_doc` (`brand_id`,`document_id`),
  KEY `idx_hrms_co_doc_ver_status` (`brand_id`,`status`),
  CONSTRAINT `fk_hrms_co_doc_ver_document`
    FOREIGN KEY (`document_id`) REFERENCES `hrms_company_documents` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hrms_company_document_views` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `document_id` bigint(20) unsigned NOT NULL,
  `version_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `first_viewed_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_viewed_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `view_count` int(10) unsigned NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_co_doc_view` (`version_id`,`user_id`),
  KEY `idx_hrms_co_doc_view_brand_user` (`brand_id`,`user_id`),
  KEY `idx_hrms_co_doc_view_document` (`document_id`),
  CONSTRAINT `fk_hrms_co_doc_view_version`
    FOREIGN KEY (`version_id`) REFERENCES `hrms_company_document_versions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hrms_company_document_acknowledgments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `document_id` bigint(20) unsigned NOT NULL,
  `version_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `acknowledged_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `acknowledged_ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_co_doc_ack` (`version_id`,`user_id`),
  KEY `idx_hrms_co_doc_ack_brand_user` (`brand_id`,`user_id`),
  KEY `idx_hrms_co_doc_ack_document` (`document_id`),
  CONSTRAINT `fk_hrms_co_doc_ack_version`
    FOREIGN KEY (`version_id`) REFERENCES `hrms_company_document_versions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hrms_company_document_notifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `document_id` bigint(20) unsigned NOT NULL,
  `version_id` bigint(20) unsigned NOT NULL,
  `recipient_user_id` bigint(20) unsigned NOT NULL,
  `title` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `action_url` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  `read_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_co_doc_notify` (`version_id`,`recipient_user_id`),
  KEY `idx_hrms_co_doc_notify_recipient` (`brand_id`,`recipient_user_id`,`is_read`),
  KEY `idx_hrms_co_doc_notify_document` (`document_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hrms_company_document_publish_events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `document_id` bigint(20) unsigned NOT NULL,
  `version_id` bigint(20) unsigned NOT NULL,
  `event_key` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `actor_user_id` bigint(20) unsigned DEFAULT NULL,
  `recipient_count` int(10) unsigned NOT NULL DEFAULT '0',
  `payload_json` json DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_co_doc_publish_event` (`version_id`,`event_key`),
  KEY `idx_hrms_co_doc_publish_brand` (`brand_id`,`document_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- B) Employee statutory profiles (2 tables)
-- No fabricated statutory values. Leave empty for administrators to complete.
-- =============================================================================

CREATE TABLE IF NOT EXISTS `hrms_employee_statutory_profiles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` int(11) NOT NULL,
  `status` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `pf_applicable` tinyint(1) DEFAULT NULL,
  `uan` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pf_member_id` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pf_enrollment_date` date DEFAULT NULL,
  `eps_eligible` tinyint(1) DEFAULT NULL,
  `pf_verification_status` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `esi_applicable` tinyint(1) DEFAULT NULL,
  `esi_number` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `esi_enrollment_date` date DEFAULT NULL,
  `esi_coverage_status` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `esi_verification_status` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `work_state` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pt_applicable` tinyint(1) DEFAULT NULL,
  `lwf_applicable` tinyint(1) DEFAULT NULL,
  `pt_exemption_note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pan` varchar(12) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tax_regime` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tax_declaration_submitted` tinyint(1) NOT NULL DEFAULT '0',
  `tax_financial_year` varchar(9) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vpf_applicable` tinyint(1) DEFAULT NULL,
  `gratuity_applicable` tinyint(1) DEFAULT NULL,
  `statutory_bonus_applicable` tinyint(1) DEFAULT NULL,
  `notes` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by_user_id` int(11) DEFAULT NULL,
  `updated_by_user_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_statutory_brand_user` (`brand_id`,`user_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hrms_employee_statutory_audit` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` int(11) NOT NULL,
  `profile_id` bigint(20) unsigned NOT NULL,
  `action` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `actor_user_id` int(11) DEFAULT NULL,
  `snapshot_json` json DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_statutory_audit_user` (`brand_id`,`user_id`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- C) Payslip preferences + metadata columns
-- =============================================================================

CREATE TABLE IF NOT EXISTS `hrms_payroll_payslip_preferences` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `template_key` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'classic',
  `updated_by_user_id` int(10) unsigned DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_payslip_pref_brand` (`brand_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Guarded ADD COLUMN helpers (MySQL 5.7 has no ADD COLUMN IF NOT EXISTS)

-- Use DATABASE() so this remains valid on staging renames and production hrms_db.
SET @db := DATABASE();

SET @sql := (
  SELECT IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'hrms_payroll_runs' AND COLUMN_NAME = 'payslip_template_key') = 0,
    'ALTER TABLE `hrms_payroll_runs` ADD COLUMN `payslip_template_key` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL',
    'SELECT ''skip hrms_payroll_runs.payslip_template_key'' AS migration_note'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'hrms_payslips' AND COLUMN_NAME = 'template_key') = 0,
    'ALTER TABLE `hrms_payslips` ADD COLUMN `template_key` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL',
    'SELECT ''skip hrms_payslips.template_key'' AS migration_note'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'hrms_payslips' AND COLUMN_NAME = 'template_version') = 0,
    'ALTER TABLE `hrms_payslips` ADD COLUMN `template_version` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL',
    'SELECT ''skip hrms_payslips.template_version'' AS migration_note'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'hrms_payslips' AND COLUMN_NAME = 'document_sha256') = 0,
    'ALTER TABLE `hrms_payslips` ADD COLUMN `document_sha256` char(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL',
    'SELECT ''skip hrms_payslips.document_sha256'' AS migration_note'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- =============================================================================
-- D) Optional safe preference seed (schema-adjacent, not demo data)
-- Seeds classic template preference for brands that already have payroll runs
-- and do not yet have a preference row. Does not invent payslips or payments.
-- =============================================================================

INSERT INTO `hrms_payroll_payslip_preferences` (`brand_id`, `template_key`, `updated_by_user_id`, `updated_at`)
SELECT DISTINCT r.`brand_id`, 'classic', NULL, NOW()
FROM `hrms_payroll_runs` r
LEFT JOIN `hrms_payroll_payslip_preferences` p ON p.`brand_id` = r.`brand_id`
WHERE p.`id` IS NULL
  AND r.`brand_id` IS NOT NULL
  AND TRIM(r.`brand_id`) <> '';

SELECT 'MIGRATION_COMPLETE' AS phase, NOW() AS ran_at;

-- NOTE: Do NOT add fk_hrms_work_location_settings_branch to Factor branches.
-- That local-only FK is not required by current HRMS code and would couple
-- hrms_db to Factor table layout. Leave server without that FK.

-- NOTE: Do NOT recreate or rewrite hrms_v_* attendance views. Preserve
-- production DEFINER and factor_db1 references exactly as deployed.
