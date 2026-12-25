-- Phase 1: Inventory ↔ Procurement integration status fields (additive, safe).
-- Adds only missing columns (MySQL 5.7 compatible; uses information_schema checks).

USE procurement_db;

-- =========================================
-- PROC PO: proc_pm_purchase_orders
-- =========================================
SET @tbl := 'proc_pm_purchase_orders';

SET @sql := IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'operational_status') = 0,
  'ALTER TABLE `proc_pm_purchase_orders` ADD COLUMN `operational_status` VARCHAR(80) NOT NULL DEFAULT ''in_progress''',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'inventory_receipt_status') = 0,
  'ALTER TABLE `proc_pm_purchase_orders` ADD COLUMN `inventory_receipt_status` VARCHAR(80) NOT NULL DEFAULT ''not_started''',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'inventory_sync_status') = 0,
  'ALTER TABLE `proc_pm_purchase_orders` ADD COLUMN `inventory_sync_status` VARCHAR(80) NOT NULL DEFAULT ''pending''',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'finance_sync_status') = 0,
  'ALTER TABLE `proc_pm_purchase_orders` ADD COLUMN `finance_sync_status` VARCHAR(80) NOT NULL DEFAULT ''not_required''',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- =========================================
-- PRN / Returns: proc_pm_purchase_returns
-- =========================================
SET @tbl := 'proc_pm_purchase_returns';

SET @sql := IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'operational_status') = 0,
  'ALTER TABLE `proc_pm_purchase_returns` ADD COLUMN `operational_status` VARCHAR(80) NOT NULL DEFAULT ''in_progress''',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'physical_return_status') = 0,
  'ALTER TABLE `proc_pm_purchase_returns` ADD COLUMN `physical_return_status` VARCHAR(80) NOT NULL DEFAULT ''not_started''',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'replacement_status') = 0,
  'ALTER TABLE `proc_pm_purchase_returns` ADD COLUMN `replacement_status` VARCHAR(80) NOT NULL DEFAULT ''not_required''',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'commercial_status') = 0,
  'ALTER TABLE `proc_pm_purchase_returns` ADD COLUMN `commercial_status` VARCHAR(80) NOT NULL DEFAULT ''not_started''',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'financial_status') = 0,
  'ALTER TABLE `proc_pm_purchase_returns` ADD COLUMN `financial_status` VARCHAR(80) NOT NULL DEFAULT ''not_started''',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'inventory_sync_status') = 0,
  'ALTER TABLE `proc_pm_purchase_returns` ADD COLUMN `inventory_sync_status` VARCHAR(80) NOT NULL DEFAULT ''pending''',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'finance_sync_status') = 0,
  'ALTER TABLE `proc_pm_purchase_returns` ADD COLUMN `finance_sync_status` VARCHAR(80) NOT NULL DEFAULT ''not_required''',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'deferred_finance_payload_json') = 0,
  'ALTER TABLE `proc_pm_purchase_returns` ADD COLUMN `deferred_finance_payload_json` LONGTEXT NULL',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- =========================================
-- Vendor invoices: proc_pm_vendor_invoices
-- =========================================
SET @tbl := 'proc_pm_vendor_invoices';

SET @sql := IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'commercial_status') = 0,
  'ALTER TABLE `proc_pm_vendor_invoices` ADD COLUMN `commercial_status` VARCHAR(80) NOT NULL DEFAULT ''not_started''',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'financial_status') = 0,
  'ALTER TABLE `proc_pm_vendor_invoices` ADD COLUMN `financial_status` VARCHAR(80) NOT NULL DEFAULT ''not_started''',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'finance_sync_status') = 0,
  'ALTER TABLE `proc_pm_vendor_invoices` ADD COLUMN `finance_sync_status` VARCHAR(80) NOT NULL DEFAULT ''not_required''',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'deferred_finance_payload_json') = 0,
  'ALTER TABLE `proc_pm_vendor_invoices` ADD COLUMN `deferred_finance_payload_json` LONGTEXT NULL',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

