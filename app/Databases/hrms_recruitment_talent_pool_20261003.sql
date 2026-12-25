-- HRMS Recruitment Talent Pool foundation
-- Date: 2026-10-03
-- Purpose: Persist the simple Decision -> Talent Pool classification and the application/role context used when the candidate was retained.
-- Safe / additive / idempotent: no DROPs and no data deletes.
-- Compatible with MySQL 5.7 / 8.

SET @db := DATABASE();

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='hrms_recruitment_candidates' AND COLUMN_NAME='talent_priority')=0,
  "ALTER TABLE `hrms_recruitment_candidates` ADD COLUMN `talent_priority` VARCHAR(16) NOT NULL DEFAULT 'none' AFTER `candidate_status`", 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='hrms_recruitment_candidates' AND COLUMN_NAME='candidate_lifecycle_status')=0,
  "ALTER TABLE `hrms_recruitment_candidates` ADD COLUMN `candidate_lifecycle_status` VARCHAR(32) NOT NULL DEFAULT 'active' AFTER `talent_priority`", 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='hrms_recruitment_candidates' AND COLUMN_NAME='talent_pool_application_id')=0,
  'ALTER TABLE `hrms_recruitment_candidates` ADD COLUMN `talent_pool_application_id` BIGINT UNSIGNED NULL AFTER `candidate_lifecycle_status`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='hrms_recruitment_candidates' AND COLUMN_NAME='talent_pool_reason')=0,
  'ALTER TABLE `hrms_recruitment_candidates` ADD COLUMN `talent_pool_reason` VARCHAR(500) NULL AFTER `talent_pool_application_id`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='hrms_recruitment_candidates' AND COLUMN_NAME='talent_pool_added_at')=0,
  'ALTER TABLE `hrms_recruitment_candidates` ADD COLUMN `talent_pool_added_at` DATETIME NULL AFTER `talent_pool_reason`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='hrms_recruitment_candidates' AND COLUMN_NAME='talent_pool_added_by_user_id')=0,
  'ALTER TABLE `hrms_recruitment_candidates` ADD COLUMN `talent_pool_added_by_user_id` BIGINT UNSIGNED NULL AFTER `talent_pool_added_at`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
