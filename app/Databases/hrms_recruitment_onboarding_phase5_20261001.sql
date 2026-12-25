-- HRMS Recruitment Onboarding Phase 5
-- Simplifies active onboarding to verified pre-offer documents + HR-managed uploads + Employee Master handoff.
-- Additive only. Historical onboarding acknowledgement / asset / document-rule tables are preserved.

CREATE TABLE IF NOT EXISTS `hrms_recruitment_onboarding_uploads` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `brand_id` BIGINT UNSIGNED NOT NULL,
  `onboarding_id` BIGINT UNSIGNED NOT NULL,
  `category` VARCHAR(40) NOT NULL DEFAULT 'joining_document',
  `document_label` VARCHAR(180) NOT NULL,
  `note` VARCHAR(1000) NULL,
  `storage_path` VARCHAR(700) NOT NULL,
  `original_name` VARCHAR(255) NOT NULL,
  `mime_type` VARCHAR(120) NOT NULL,
  `size_bytes` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `sha256` CHAR(64) NOT NULL,
  `uploaded_by_user_id` BIGINT UNSIGNED NULL,
  `uploaded_at` DATETIME NOT NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_recruit_onboarding_upload_case` (`brand_id`,`onboarding_id`,`category`),
  KEY `idx_recruit_onboarding_upload_actor` (`brand_id`,`uploaded_by_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
