-- HRMS Recruitment Pre-Offer Phase 3
-- HR review / correction / Offer gate. Additive only.
-- Apply AFTER Phase 1 and Phase 2 migrations.

SET @db := DATABASE();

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
