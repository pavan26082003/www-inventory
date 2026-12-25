-- Vendor PRN refund bank receipt linkage (finance_db).
USE finance_db;

CREATE TABLE IF NOT EXISTS finance_vendor_refund_receipts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id INT UNSIGNED NOT NULL DEFAULT 1,
  settlement_id INT UNSIGNED NOT NULL,
  procurement_return_id INT UNSIGNED NOT NULL,
  original_bank_payment_id INT UNSIGNED NULL,
  vendor_invoice_id INT UNSIGNED NULL,
  receive_to_account VARCHAR(120) NULL,
  amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  payment_reference_no VARCHAR(120) NULL,
  credit_note_no VARCHAR(120) NULL,
  receipt_date DATE NULL,
  bank_book_entry_id INT UNSIGNED NULL,
  receipt_type VARCHAR(40) NOT NULL DEFAULT 'refund',
  status VARCHAR(40) NOT NULL DEFAULT 'posted',
  payload_json LONGTEXT NULL,
  created_at DATETIME NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_settlement (settlement_id),
  KEY idx_proc_return (procurement_return_id),
  KEY idx_original_payment (original_bank_payment_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Optional columns on settlements for quick lookup
SET @tbl := 'finance_vendor_return_settlements';

SET @sql := IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'original_bank_payment_id') = 0,
  'ALTER TABLE finance_vendor_return_settlements ADD COLUMN original_bank_payment_id INT UNSIGNED NULL AFTER payment_reference_no', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'receive_to_account') = 0,
  'ALTER TABLE finance_vendor_return_settlements ADD COLUMN receive_to_account VARCHAR(120) NULL AFTER original_bank_payment_id', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'vendor_invoice_id') = 0,
  'ALTER TABLE finance_vendor_return_settlements ADD COLUMN vendor_invoice_id INT UNSIGNED NULL AFTER receive_to_account', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'bank_receipt_id') = 0,
  'ALTER TABLE finance_vendor_return_settlements ADD COLUMN bank_receipt_id INT UNSIGNED NULL AFTER vendor_invoice_id', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
