-- Exit Management v2 rollback guard.
-- Application rollback does not require destructive SQL: previous code ignores additive columns/tables.
-- New Exit history may exist after deployment and must not be dropped automatically.
USE `hrms_db`;

SET @allow_destructive_exit_v2_rollback := 0;

SELECT CASE
  WHEN @allow_destructive_exit_v2_rollback = 1 THEN 'MANUAL REVIEW REQUIRED: destructive rollback was explicitly requested.'
  ELSE 'SAFE DEFAULT: no schema or data was changed. Restore application files and retain additive Exit history.'
END rollback_status;

SELECT TABLE_NAME,TABLE_ROWS
FROM information_schema.TABLES
WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME LIKE 'hrms_exit_%'
ORDER BY TABLE_NAME;

-- If a destructive rollback is exceptionally approved, first export every hrms_exit_* table,
-- verify that no post-migration case/event/task/document/access row exists, and prepare a bespoke
-- reviewed script from the backup. Do not drop these tables with a generic rollback.

