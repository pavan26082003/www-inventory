-- Read-only post-cleanup verification.
SELECT COUNT(*) AS removed_targets_remaining,
       0 AS expected
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'hrms_db'
  AND (TABLE_NAME LIKE 'backup_em_visible_v2\\_%' ESCAPE '\\'
       OR TABLE_NAME LIKE 'bk_ldr_20260725_133334\\_%' ESCAPE '\\'
       OR TABLE_NAME LIKE 'bk_ldr________________20260725\\_%' ESCAPE '\\');

-- Employee Master source-of-truth tables must remain present.
SELECT COUNT(*) AS active_workforce_tables_present,
       11 AS expected
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'hrms_db'
  AND TABLE_NAME IN (
    'hrms_departments','hrms_designations','hrms_employee_job_assignments',
    'hrms_employee_position_assignments','hrms_headcount_plans','hrms_org_units',
    'hrms_position_seats','hrms_positions','hrms_users',
    'hrms_workforce_authority','hrms_workforce_exceptions'
  );

-- Deliberately retained HRMS tables: 5 Attendance snapshots and 6 Employee v1
-- snapshots referenced by sp_apply_employee_master_legacy_cleanup_v1.
SELECT TABLE_SCHEMA, TABLE_NAME
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'hrms_db'
  AND (TABLE_NAME IN (
        'backup_demo_hrms_attendance_punches',
        'backup_demo_hrms_daily_attendance',
        'backup_demo_hrms_external_attendance_imports',
        'backup_demo_hrms_external_attendance_sync_runs',
        'backup_demo_hrms_external_device_mappings'
      ) OR TABLE_NAME LIKE 'backup_emv1_%')
ORDER BY TABLE_NAME;

SELECT ROUTINE_SCHEMA, ROUTINE_NAME
FROM information_schema.ROUTINES
WHERE ROUTINE_SCHEMA = 'erp_db'
  AND ROUTINE_NAME = 'sp_apply_employee_master_legacy_cleanup_v1';
