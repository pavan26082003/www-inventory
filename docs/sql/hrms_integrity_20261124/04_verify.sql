-- Final integrity checks. Read-only.

SELECT COUNT(*) AS remaining_profile_orphans
FROM hrms_org_rule_audit_logs a
LEFT JOIN hrms_employee_attendance_profiles p ON p.id = a.employee_profile_id
WHERE a.employee_profile_id IS NOT NULL AND p.id IS NULL;

SELECT CONSTRAINT_NAME, DELETE_RULE
FROM information_schema.REFERENTIAL_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = DATABASE()
  AND CONSTRAINT_NAME = 'fk_hrms_org_rule_audit_profile';

SELECT COUNT(*) AS cross_database_foreign_keys
FROM information_schema.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = DATABASE()
  AND REFERENCED_TABLE_SCHEMA IS NOT NULL
  AND REFERENCED_TABLE_SCHEMA <> DATABASE();

SELECT COUNT(*) AS work_location_rows FROM hrms_work_location_settings;
SELECT COUNT(*) AS audit_rows FROM hrms_org_rule_audit_logs;

SELECT COLUMN_NAME
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'hrms_daily_attendance'
  AND COLUMN_NAME IN ('leave_paid_units', 'leave_unpaid_units', 'leave_worked_units')
ORDER BY COLUMN_NAME;
