-- HR Cases request intake status (idempotent, MySQL 5.7 compatible)
-- Adds converted_to_hr_case to hrms_requests.status when missing.
-- Preserves existing Exit intake statuses.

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
    OR @status_col NOT LIKE '%converted_to_hr_case%',
  1,
  0
);

-- Rebuild enum including Exit intake values + converted_to_hr_case
SET @sql := IF(
  @need_status = 1,
  "ALTER TABLE hrms_requests MODIFY COLUMN status ENUM('pending','approved','rejected','cancelled','under_intake_review','returned_for_information','converted_to_exit','converted_to_hr_case') NOT NULL DEFAULT 'pending'",
  'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
