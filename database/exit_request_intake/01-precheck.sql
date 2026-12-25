-- Exit Request intake precheck (MySQL 5.7+)
-- Verifies Request↔Exit link columns exist before apply.

SELECT
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_requests') AS has_requests,
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_requests' AND COLUMN_NAME = 'status') AS has_request_status,
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_requests' AND COLUMN_NAME = 'linked_module') AS has_linked_module,
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_exit_records' AND COLUMN_NAME = 'source_request_id') AS has_source_request_id,
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_exit_records' AND COLUMN_NAME = 'source_module') AS has_source_module;
