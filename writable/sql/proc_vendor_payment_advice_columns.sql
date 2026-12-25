USE procurement_db;

SET @tbl := 'proc_pm_vendor_invoices';

SET @sql := IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'payment_advice_status') = 0,
  'ALTER TABLE proc_pm_vendor_invoices ADD COLUMN payment_advice_status VARCHAR(40) NULL DEFAULT ''not_generated'' AFTER finance_payment_status', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'payment_advice_no') = 0,
  'ALTER TABLE proc_pm_vendor_invoices ADD COLUMN payment_advice_no VARCHAR(80) NULL AFTER payment_advice_status', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'payment_advice_path') = 0,
  'ALTER TABLE proc_pm_vendor_invoices ADD COLUMN payment_advice_path VARCHAR(500) NULL AFTER payment_advice_no', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'payment_advice_url') = 0,
  'ALTER TABLE proc_pm_vendor_invoices ADD COLUMN payment_advice_url VARCHAR(500) NULL AFTER payment_advice_path', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'payment_advice_generated_at') = 0,
  'ALTER TABLE proc_pm_vendor_invoices ADD COLUMN payment_advice_generated_at DATETIME NULL AFTER payment_advice_url', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'vendor_payment_mail_status') = 0,
  'ALTER TABLE proc_pm_vendor_invoices ADD COLUMN vendor_payment_mail_status VARCHAR(40) NULL DEFAULT ''not_sent'' AFTER payment_advice_generated_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'vendor_payment_mail_sent_at') = 0,
  'ALTER TABLE proc_pm_vendor_invoices ADD COLUMN vendor_payment_mail_sent_at DATETIME NULL AFTER vendor_payment_mail_status', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'vendor_payment_mail_sent_by') = 0,
  'ALTER TABLE proc_pm_vendor_invoices ADD COLUMN vendor_payment_mail_sent_by INT UNSIGNED NULL AFTER vendor_payment_mail_sent_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'vendor_payment_mail_error') = 0,
  'ALTER TABLE proc_pm_vendor_invoices ADD COLUMN vendor_payment_mail_error TEXT NULL AFTER vendor_payment_mail_sent_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'auto_send_payment_advice') = 0,
  'ALTER TABLE proc_pm_vendor_invoices ADD COLUMN auto_send_payment_advice TINYINT(1) NOT NULL DEFAULT 0 AFTER vendor_payment_mail_error', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'finance_payment_id') = 0,
  'ALTER TABLE proc_pm_vendor_invoices ADD COLUMN finance_payment_id INT UNSIGNED NULL AFTER auto_send_payment_advice', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'finance_response_json') = 0,
  'ALTER TABLE proc_pm_vendor_invoices ADD COLUMN finance_response_json LONGTEXT NULL AFTER finance_payment_id', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS proc_vendor_payment_advice_mail_logs (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id INT UNSIGNED NOT NULL DEFAULT 1,
  invoice_id INT UNSIGNED NOT NULL,
  po_id INT UNSIGNED NULL,
  vendor_id INT UNSIGNED NULL,
  to_email VARCHAR(180) NULL,
  cc_email VARCHAR(180) NULL,
  subject VARCHAR(255) NULL,
  body_html LONGTEXT NULL,
  attachment_paths_json LONGTEXT NULL,
  mail_status VARCHAR(40) NOT NULL DEFAULT 'queued',
  send_mode VARCHAR(20) NOT NULL DEFAULT 'manual',
  sent_by INT UNSIGNED NULL,
  sent_at DATETIME NULL,
  created_at DATETIME NULL,
  updated_at DATETIME NULL,
  error_message TEXT NULL,
  provider_response_json LONGTEXT NULL,
  PRIMARY KEY (id),
  KEY idx_invoice (invoice_id),
  KEY idx_po (po_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET @sql := IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'proc_company_settings' AND COLUMN_NAME = 'auto_send_payment_advice') = 0,
  'ALTER TABLE proc_company_settings ADD COLUMN auto_send_payment_advice TINYINT(1) NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
