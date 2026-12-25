-- Purchase return / PRN workflow extended columns (safe patch).
USE procurement_db;

SET @tbl := 'proc_pm_purchase_returns';

SET @sql := IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'prn_status') = 0,
  'ALTER TABLE proc_pm_purchase_returns ADD COLUMN prn_status VARCHAR(80) NULL AFTER return_status', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'physical_return_status') = 0,
  'ALTER TABLE proc_pm_purchase_returns ADD COLUMN physical_return_status VARCHAR(80) NULL AFTER prn_status', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'financial_settlement_status') = 0,
  'ALTER TABLE proc_pm_purchase_returns ADD COLUMN financial_settlement_status VARCHAR(80) NULL AFTER physical_return_status', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'replacement_status') = 0,
  'ALTER TABLE proc_pm_purchase_returns ADD COLUMN replacement_status VARCHAR(80) NULL AFTER financial_settlement_status', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'expected_resolution') = 0,
  'ALTER TABLE proc_pm_purchase_returns ADD COLUMN expected_resolution VARCHAR(80) NULL AFTER return_type', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'inbound_delivery_id') = 0,
  'ALTER TABLE proc_pm_purchase_returns ADD COLUMN inbound_delivery_id INT UNSIGNED NULL AFTER po_id', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'vendor_rma_no') = 0,
  'ALTER TABLE proc_pm_purchase_returns ADD COLUMN vendor_rma_no VARCHAR(120) NULL AFTER supplier_authorization_no', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'finance_settlement_id') = 0,
  'ALTER TABLE proc_pm_purchase_returns ADD COLUMN finance_settlement_id INT UNSIGNED NULL AFTER finance_credit_erp_request_id', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

USE finance_db;

CREATE TABLE IF NOT EXISTS finance_vendor_return_settlements (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id INT UNSIGNED NOT NULL DEFAULT 1,
  procurement_return_id INT UNSIGNED NOT NULL,
  inventory_return_erp_id INT UNSIGNED NULL,
  erp_request_id INT UNSIGNED NULL,
  vendor_id INT UNSIGNED NULL,
  settlement_type VARCHAR(80) NULL,
  settlement_status VARCHAR(80) NOT NULL DEFAULT 'pending',
  refund_amount DECIMAL(14,2) NULL,
  credit_note_amount DECIMAL(14,2) NULL,
  credit_note_no VARCHAR(120) NULL,
  payment_reference_no VARCHAR(120) NULL,
  settlement_date DATETIME NULL,
  finance_response_json LONGTEXT NULL,
  remarks TEXT NULL,
  created_at DATETIME NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_proc_return (procurement_return_id),
  KEY idx_erp_request (erp_request_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
