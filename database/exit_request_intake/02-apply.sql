-- Exit Request intake apply (idempotent, MySQL 5.7 compatible)
-- Extends request intake statuses and strengthens Request↔Exit uniqueness.

-- 1) Intake statuses for resignation requests (keep legacy approved/rejected for other types)
SET @status_col := (
  SELECT COLUMN_TYPE
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'hrms_requests'
    AND COLUMN_NAME = 'status'
  LIMIT 1
);

SET @need_status := IF(
  @status_col IS NULL
    OR @status_col NOT LIKE '%converted_to_exit%'
    OR @status_col NOT LIKE '%returned_for_information%'
    OR @status_col NOT LIKE '%under_intake_review%',
  1,
  0
);

SET @sql := IF(
  @need_status = 1,
  "ALTER TABLE hrms_requests MODIFY COLUMN status ENUM('pending','approved','rejected','cancelled','under_intake_review','returned_for_information','converted_to_exit') NOT NULL DEFAULT 'pending'",
  'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 2) Unique durable link: one request → at most one Exit case (NULLs allowed multiple times in MySQL)
SET @has_uq := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'hrms_exit_records'
    AND INDEX_NAME = 'uq_hrms_exit_source_request'
);

-- Drop conflicting duplicate non-null source_request_id rows before unique index (keep lowest id)
SET @sql := IF(
  @has_uq = 0,
  "DELETE e1 FROM hrms_exit_records e1 INNER JOIN hrms_exit_records e2 ON e1.brand_id = e2.brand_id AND e1.source_request_id = e2.source_request_id AND e1.source_request_id IS NOT NULL AND e1.id > e2.id",
  'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql := IF(
  @has_uq = 0,
  'ALTER TABLE hrms_exit_records ADD UNIQUE KEY uq_hrms_exit_source_request (source_request_id)',
  'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
