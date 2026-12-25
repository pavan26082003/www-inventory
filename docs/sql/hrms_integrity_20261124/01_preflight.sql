-- HRMS production preflight. Read-only. Safe to run more than once.
-- Target: hrms_db on MySQL 5.7.44. Does not modify data.
-- Do not import a local hrms_db dump over this database.

SELECT VERSION() AS mysql_version, DATABASE() AS current_database;

SELECT TABLE_NAME, TABLE_ROWS
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN (
    'hrms_org_rule_audit_logs',
    'hrms_employee_attendance_profiles',
    'hrms_work_location_settings',
    'hrms_users',
    'hrms_daily_attendance',
    'hrms_payroll_runs',
    'hrms_payslips'
  )
ORDER BY TABLE_NAME;

SELECT a.id AS audit_id, a.employee_profile_id, a.action_type,
       CHAR_LENGTH(a.old_data_json) AS old_json_chars,
       CHAR_LENGTH(a.new_data_json) AS new_json_chars
FROM hrms_org_rule_audit_logs a
LEFT JOIN hrms_employee_attendance_profiles p ON p.id = a.employee_profile_id
WHERE a.employee_profile_id IS NOT NULL
  AND p.id IS NULL
ORDER BY a.id;

SELECT CONSTRAINT_NAME, DELETE_RULE, UPDATE_RULE
FROM information_schema.REFERENTIAL_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = DATABASE()
  AND CONSTRAINT_NAME = 'fk_hrms_org_rule_audit_profile';

SELECT CONSTRAINT_NAME, REFERENCED_TABLE_SCHEMA, REFERENCED_TABLE_NAME
FROM information_schema.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = DATABASE()
  AND REFERENCED_TABLE_SCHEMA IS NOT NULL
  AND REFERENCED_TABLE_SCHEMA <> DATABASE();

SELECT COLUMN_NAME
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'hrms_daily_attendance'
  AND COLUMN_NAME IN ('leave_paid_units', 'leave_unpaid_units', 'leave_worked_units');

SELECT TABLE_NAME
FROM information_schema.VIEWS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME LIKE 'hrms_v_%';
