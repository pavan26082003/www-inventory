-- Confirmed orphan correction for hrms_org_rule_audit_logs.employee_profile_id.
-- Sets the foreign key to NULL only when the attendance profile row is gone.
-- Does not delete audit logs. Does not change old_data_json or new_data_json.
-- Safe to run more than once. Does not modify payroll, employees, or other databases.

UPDATE hrms_org_rule_audit_logs a
LEFT JOIN hrms_employee_attendance_profiles p ON p.id = a.employee_profile_id
SET a.employee_profile_id = NULL
WHERE a.employee_profile_id IS NOT NULL
  AND p.id IS NULL;

SELECT a.id AS remaining_orphan_audit_id, a.employee_profile_id
FROM hrms_org_rule_audit_logs a
LEFT JOIN hrms_employee_attendance_profiles p ON p.id = a.employee_profile_id
WHERE a.employee_profile_id IS NOT NULL
  AND p.id IS NULL;
