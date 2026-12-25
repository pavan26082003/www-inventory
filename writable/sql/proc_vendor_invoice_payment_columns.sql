-- Safe patch for proc_pm_vendor_invoices payment write-back columns.
-- Run against procurement_db if columns are missing.

USE procurement_db;

SET @tbl := 'proc_pm_vendor_invoices';

SET @sql := IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'finance_paid_at') = 0,
  'ALTER TABLE proc_pm_vendor_invoices ADD COLUMN finance_paid_at DATETIME NULL AFTER finance_payment_status',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'payment_reference_no') = 0,
  'ALTER TABLE proc_pm_vendor_invoices ADD COLUMN payment_reference_no VARCHAR(120) NULL AFTER finance_paid_at',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'paid_amount') = 0,
  'ALTER TABLE proc_pm_vendor_invoices ADD COLUMN paid_amount DECIMAL(14,2) NULL AFTER payment_reference_no',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'finance_payment_id') = 0,
  'ALTER TABLE proc_pm_vendor_invoices ADD COLUMN finance_payment_id INT UNSIGNED NULL AFTER paid_amount',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
