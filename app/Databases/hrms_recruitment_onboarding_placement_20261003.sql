-- HRMS Recruitment Joining / Employee Master placement correction fields
-- Date: 2026-10-03
-- Purpose:
--   Keep the candidate's accepted Offer immutable while allowing HR to correct the
--   final Employee Master Branch / Department / Designation / Reporting Manager
--   from the Joining workspace.
-- Safe / additive / idempotent: no DROPs and no data deletes.
-- Compatible with MySQL 5.7 / 8.

SET @db := DATABASE();

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='hrms_onboarding_records' AND COLUMN_NAME='placement_branch_id')=0,
  'ALTER TABLE `hrms_onboarding_records` ADD COLUMN `placement_branch_id` BIGINT UNSIGNED NULL AFTER `joining_date`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='hrms_onboarding_records' AND COLUMN_NAME='placement_department_id')=0,
  'ALTER TABLE `hrms_onboarding_records` ADD COLUMN `placement_department_id` BIGINT UNSIGNED NULL AFTER `placement_branch_id`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='hrms_onboarding_records' AND COLUMN_NAME='placement_designation_id')=0,
  'ALTER TABLE `hrms_onboarding_records` ADD COLUMN `placement_designation_id` BIGINT UNSIGNED NULL AFTER `placement_department_id`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='hrms_onboarding_records' AND COLUMN_NAME='placement_reporting_manager_id')=0,
  'ALTER TABLE `hrms_onboarding_records` ADD COLUMN `placement_reporting_manager_id` BIGINT UNSIGNED NULL AFTER `placement_designation_id`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='hrms_onboarding_records' AND COLUMN_NAME='placement_updated_by_user_id')=0,
  'ALTER TABLE `hrms_onboarding_records` ADD COLUMN `placement_updated_by_user_id` BIGINT UNSIGNED NULL AFTER `placement_reporting_manager_id`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='hrms_onboarding_records' AND COLUMN_NAME='placement_updated_at')=0,
  'ALTER TABLE `hrms_onboarding_records` ADD COLUMN `placement_updated_at` DATETIME NULL AFTER `placement_updated_by_user_id`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
