-- HRMS Payroll standalone payment confirmation metadata
-- Date: 2026-10-03
-- Purpose:
--   Allow HRMS Payroll to operate without Finance. HR/Admin can finalize a
--   payroll run, complete salary payment externally, then record Payment Done
--   with an audit-friendly date/reference/note.
-- Safe / additive / idempotent: no DROPs and no data deletes.
-- Compatible with MySQL 5.7 / 8.

SET @db := DATABASE();

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='hrms_payroll_runs' AND COLUMN_NAME='payment_date')=0,
  'ALTER TABLE `hrms_payroll_runs` ADD COLUMN `payment_date` DATE NULL AFTER `payment_status`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='hrms_payroll_runs' AND COLUMN_NAME='payment_source')=0,
  'ALTER TABLE `hrms_payroll_runs` ADD COLUMN `payment_source` VARCHAR(32) NULL AFTER `payment_date`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='hrms_payroll_runs' AND COLUMN_NAME='payment_reference')=0,
  'ALTER TABLE `hrms_payroll_runs` ADD COLUMN `payment_reference` VARCHAR(190) NULL AFTER `payment_source`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='hrms_payroll_runs' AND COLUMN_NAME='payment_note')=0,
  'ALTER TABLE `hrms_payroll_runs` ADD COLUMN `payment_note` VARCHAR(1000) NULL AFTER `payment_reference`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='hrms_payroll_runs' AND COLUMN_NAME='payment_marked_by_user_id')=0,
  'ALTER TABLE `hrms_payroll_runs` ADD COLUMN `payment_marked_by_user_id` BIGINT UNSIGNED NULL AFTER `payment_note`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='hrms_payroll_runs' AND COLUMN_NAME='payment_marked_at')=0,
  'ALTER TABLE `hrms_payroll_runs` ADD COLUMN `payment_marked_at` DATETIME NULL AFTER `payment_marked_by_user_id`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
