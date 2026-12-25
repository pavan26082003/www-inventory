-- E-Factor HRMS Attendance final hardening
-- Target: hrms_db only. Additive, idempotent, and history preserving.
-- Reviewed 2026-09-29 against the current PHP 7.4 / MySQL runtime contract.

SET @attendance_schema := DATABASE();

-- Leave approvals are identified by reference_type/reference_id. Enforce the
-- same idempotency invariant in MySQL that the Workbench enforces in PHP.
SET @attendance_has_leave_tx_ref_unique := (
    SELECT COUNT(*)
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = @attendance_schema
      AND TABLE_NAME = 'hrms_leave_transactions'
      AND INDEX_NAME = 'uq_awb_leave_tx_reference'
);
SET @attendance_sql := IF(
    @attendance_has_leave_tx_ref_unique = 0,
    'ALTER TABLE hrms_leave_transactions ADD UNIQUE KEY uq_awb_leave_tx_reference (brand_id, reference_type, reference_id)',
    'SELECT ''uq_awb_leave_tx_reference already installed'' AS attendance_migration_status'
);
PREPARE attendance_stmt FROM @attendance_sql;
EXECUTE attendance_stmt;
DEALLOCATE PREPARE attendance_stmt;

-- Contract assertions (read-only output for deployment verification).
SELECT
    COLUMN_TYPE AS accepted_transaction_types,
    IS_NULLABLE AS transaction_type_nullable
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = @attendance_schema
  AND TABLE_NAME = 'hrms_leave_transactions'
  AND COLUMN_NAME = 'transaction_type';

SELECT
    COLUMN_TYPE AS accepted_daily_sources,
    IS_NULLABLE AS daily_source_nullable
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = @attendance_schema
  AND TABLE_NAME = 'hrms_daily_attendance'
  AND COLUMN_NAME = 'source';

