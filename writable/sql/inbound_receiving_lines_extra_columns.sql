-- Safe patch for inventory_inbound_receiving_lines extra receiving fields.
-- Run against inventory_db if auto-migration via ensureReceivingLineExtraColumns() is unavailable.

USE inventory_db;

SET @tbl := 'inventory_inbound_receiving_lines';

SET @sql := IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'batch_no') = 0,
  'ALTER TABLE inventory_inbound_receiving_lines ADD COLUMN batch_no VARCHAR(100) NULL AFTER notes',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'storage_location') = 0,
  'ALTER TABLE inventory_inbound_receiving_lines ADD COLUMN storage_location VARCHAR(120) NULL AFTER batch_no',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'storage_location_id') = 0,
  'ALTER TABLE inventory_inbound_receiving_lines ADD COLUMN storage_location_id INT UNSIGNED NULL AFTER storage_location',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'receiving_remarks') = 0,
  'ALTER TABLE inventory_inbound_receiving_lines ADD COLUMN receiving_remarks TEXT NULL AFTER storage_location_id',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
