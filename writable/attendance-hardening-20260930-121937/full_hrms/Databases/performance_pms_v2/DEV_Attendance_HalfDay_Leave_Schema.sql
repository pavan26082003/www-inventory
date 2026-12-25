-- Additive / idempotent: half-day leave session on daily attendance
-- Safe for LOCAL / DEV / PROD. No drops.

SET @db := DATABASE();

SET @sql := (
  SELECT IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=@db AND TABLE_NAME='hrms_daily_attendance' AND COLUMN_NAME='leave_session') = 0,
    'ALTER TABLE hrms_daily_attendance
       ADD COLUMN leave_session VARCHAR(20) NULL COMMENT ''full_day|first_half|second_half'' AFTER leave_type,
       ADD COLUMN leave_day_units DECIMAL(4,2) NOT NULL DEFAULT 1.00 COMMENT ''1.00 full day, 0.50 half day'' AFTER leave_session',
    'SELECT 1'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------------
-- LEGACY / ORPHAN (DO NOT DELETE, DO NOT USE AT RUNTIME)
-- Table: hrms_attendance_leave_policies
-- Status: deprecated / orphan historical data
-- Runtime leave policy authority: hrms_org_rules.rule_type = leave_cl_policy
--   (Attendance Settings). Attendance Workbench and Requests never read
--   hrms_attendance_leave_policies.
-- Action: leave the table in place for audit/history; no destructive migration.
-- ---------------------------------------------------------------------------
SELECT 'DEV_Attendance_HalfDay_Leave_Schema applied (idempotent)' AS status;
