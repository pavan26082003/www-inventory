-- Recruitment cleanup: read-only precheck for conclusively redundant snapshots.
-- Target: hrms_db. This script intentionally does not mutate data or schema.

SELECT DATABASE() AS connected_database,
       @@version AS mysql_version,
       NOW() AS checked_at;

SELECT t.TABLE_SCHEMA,
       t.TABLE_NAME,
       t.TABLE_ROWS AS estimated_rows
FROM information_schema.TABLES t
WHERE t.TABLE_SCHEMA IN ('hrms_db', 'factor_db2')
  AND (
      t.TABLE_NAME LIKE 'backup\\_%' ESCAPE '\\'
      OR t.TABLE_NAME LIKE 'bk\\_%' ESCAPE '\\'
      OR t.TABLE_NAME LIKE '%\\_old' ESCAPE '\\'
      OR t.TABLE_NAME LIKE '%\\_test\\_%' ESCAPE '\\'
      OR t.TABLE_NAME LIKE '%\\_backup' ESCAPE '\\'
  )
ORDER BY t.TABLE_SCHEMA, t.TABLE_NAME;

-- All 29 approved targets must still exist before cleanup.
SELECT COUNT(*) AS confirmed_drop_targets_found,
       29 AS confirmed_drop_targets_expected
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'hrms_db'
  AND TABLE_NAME IN (
    'backup_em_visible_v2_hrms_departments',
    'backup_em_visible_v2_hrms_designations',
    'backup_em_visible_v2_hrms_org_units',
    'backup_em_visible_v2_hrms_position_seats',
    'backup_em_visible_v2_hrms_positions',
    'backup_em_visible_v2_hrms_users',
    'backup_em_visible_v2_hrms_workforce_exceptions',
    'bk_ldr_20260725_133334_hrms_departments',
    'bk_ldr_20260725_133334_hrms_designations',
    'bk_ldr_20260725_133334_hrms_employee_job_assignments',
    'bk_ldr_20260725_133334_hrms_employee_position_assignments',
    'bk_ldr_20260725_133334_hrms_headcount_plans',
    'bk_ldr_20260725_133334_hrms_org_units',
    'bk_ldr_20260725_133334_hrms_position_seats',
    'bk_ldr_20260725_133334_hrms_positions',
    'bk_ldr_20260725_133334_hrms_users',
    'bk_ldr_20260725_133334_hrms_workforce_authority',
    'bk_ldr_20260725_133334_hrms_workforce_exceptions',
    'bk_ldr________________20260725_hrms_departments',
    'bk_ldr________________20260725_hrms_designations',
    'bk_ldr________________20260725_hrms_employee_job_assignments',
    'bk_ldr________________20260725_hrms_employee_position_assignment',
    'bk_ldr________________20260725_hrms_headcount_plans',
    'bk_ldr________________20260725_hrms_org_units',
    'bk_ldr________________20260725_hrms_position_seats',
    'bk_ldr________________20260725_hrms_positions',
    'bk_ldr________________20260725_hrms_users',
    'bk_ldr________________20260725_hrms_workforce_authority',
    'bk_ldr________________20260725_hrms_workforce_exceptions'
  );

-- A non-zero result is a hard stop: the tables are referenced by a database object.
SELECT 'foreign_key' AS dependency_type, TABLE_SCHEMA AS object_schema, TABLE_NAME AS object_name
FROM information_schema.KEY_COLUMN_USAGE
WHERE REFERENCED_TABLE_SCHEMA = 'hrms_db'
  AND REFERENCED_TABLE_NAME IN (
    'backup_em_visible_v2_hrms_departments','backup_em_visible_v2_hrms_designations',
    'backup_em_visible_v2_hrms_org_units','backup_em_visible_v2_hrms_position_seats',
    'backup_em_visible_v2_hrms_positions','backup_em_visible_v2_hrms_users',
    'backup_em_visible_v2_hrms_workforce_exceptions','bk_ldr_20260725_133334_hrms_departments',
    'bk_ldr_20260725_133334_hrms_designations','bk_ldr_20260725_133334_hrms_employee_job_assignments',
    'bk_ldr_20260725_133334_hrms_employee_position_assignments','bk_ldr_20260725_133334_hrms_headcount_plans',
    'bk_ldr_20260725_133334_hrms_org_units','bk_ldr_20260725_133334_hrms_position_seats',
    'bk_ldr_20260725_133334_hrms_positions','bk_ldr_20260725_133334_hrms_users',
    'bk_ldr_20260725_133334_hrms_workforce_authority','bk_ldr_20260725_133334_hrms_workforce_exceptions',
    'bk_ldr________________20260725_hrms_departments','bk_ldr________________20260725_hrms_designations',
    'bk_ldr________________20260725_hrms_employee_job_assignments','bk_ldr________________20260725_hrms_employee_position_assignment',
    'bk_ldr________________20260725_hrms_headcount_plans','bk_ldr________________20260725_hrms_org_units',
    'bk_ldr________________20260725_hrms_position_seats','bk_ldr________________20260725_hrms_positions',
    'bk_ldr________________20260725_hrms_users','bk_ldr________________20260725_hrms_workforce_authority',
    'bk_ldr________________20260725_hrms_workforce_exceptions'
  )
UNION ALL
SELECT 'routine', ROUTINE_SCHEMA, ROUTINE_NAME
FROM information_schema.ROUTINES
WHERE ROUTINE_SCHEMA = 'hrms_db'
  AND ROUTINE_DEFINITION REGEXP 'backup_em_visible_v2|bk_ldr_20260725_133334|bk_ldr________________20260725'
UNION ALL
SELECT 'view', TABLE_SCHEMA, TABLE_NAME
FROM information_schema.VIEWS
WHERE TABLE_SCHEMA IN ('hrms_db', 'erp_db', 'factor_db2')
  AND VIEW_DEFINITION REGEXP 'backup_em_visible_v2|bk_ldr_20260725_133334|bk_ldr________________20260725'
UNION ALL
SELECT 'trigger', TRIGGER_SCHEMA, TRIGGER_NAME
FROM information_schema.TRIGGERS
WHERE TRIGGER_SCHEMA IN ('hrms_db', 'erp_db', 'factor_db2')
  AND ACTION_STATEMENT REGEXP 'backup_em_visible_v2|bk_ldr_20260725_133334|bk_ldr________________20260725';

-- Exact audited counts. Every actual_rows value must equal expected_rows.
SELECT 'backup_em_visible_v2_hrms_departments' table_name, 15 expected_rows, COUNT(*) actual_rows FROM hrms_db.backup_em_visible_v2_hrms_departments
UNION ALL SELECT 'backup_em_visible_v2_hrms_designations',20,COUNT(*) FROM hrms_db.backup_em_visible_v2_hrms_designations
UNION ALL SELECT 'backup_em_visible_v2_hrms_org_units',14,COUNT(*) FROM hrms_db.backup_em_visible_v2_hrms_org_units
UNION ALL SELECT 'backup_em_visible_v2_hrms_position_seats',4,COUNT(*) FROM hrms_db.backup_em_visible_v2_hrms_position_seats
UNION ALL SELECT 'backup_em_visible_v2_hrms_positions',4,COUNT(*) FROM hrms_db.backup_em_visible_v2_hrms_positions
UNION ALL SELECT 'backup_em_visible_v2_hrms_users',23,COUNT(*) FROM hrms_db.backup_em_visible_v2_hrms_users
UNION ALL SELECT 'backup_em_visible_v2_hrms_workforce_exceptions',7,COUNT(*) FROM hrms_db.backup_em_visible_v2_hrms_workforce_exceptions
UNION ALL SELECT 'bk_ldr_20260725_133334_hrms_departments',17,COUNT(*) FROM hrms_db.bk_ldr_20260725_133334_hrms_departments
UNION ALL SELECT 'bk_ldr_20260725_133334_hrms_designations',26,COUNT(*) FROM hrms_db.bk_ldr_20260725_133334_hrms_designations
UNION ALL SELECT 'bk_ldr_20260725_133334_hrms_employee_job_assignments',24,COUNT(*) FROM hrms_db.bk_ldr_20260725_133334_hrms_employee_job_assignments
UNION ALL SELECT 'bk_ldr_20260725_133334_hrms_employee_position_assignments',4,COUNT(*) FROM hrms_db.bk_ldr_20260725_133334_hrms_employee_position_assignments
UNION ALL SELECT 'bk_ldr_20260725_133334_hrms_headcount_plans',1,COUNT(*) FROM hrms_db.bk_ldr_20260725_133334_hrms_headcount_plans
UNION ALL SELECT 'bk_ldr_20260725_133334_hrms_org_units',13,COUNT(*) FROM hrms_db.bk_ldr_20260725_133334_hrms_org_units
UNION ALL SELECT 'bk_ldr_20260725_133334_hrms_position_seats',4,COUNT(*) FROM hrms_db.bk_ldr_20260725_133334_hrms_position_seats
UNION ALL SELECT 'bk_ldr_20260725_133334_hrms_positions',4,COUNT(*) FROM hrms_db.bk_ldr_20260725_133334_hrms_positions
UNION ALL SELECT 'bk_ldr_20260725_133334_hrms_users',29,COUNT(*) FROM hrms_db.bk_ldr_20260725_133334_hrms_users
UNION ALL SELECT 'bk_ldr_20260725_133334_hrms_workforce_authority',1,COUNT(*) FROM hrms_db.bk_ldr_20260725_133334_hrms_workforce_authority
UNION ALL SELECT 'bk_ldr_20260725_133334_hrms_workforce_exceptions',0,COUNT(*) FROM hrms_db.bk_ldr_20260725_133334_hrms_workforce_exceptions
UNION ALL SELECT 'bk_ldr________________20260725_hrms_departments',22,COUNT(*) FROM hrms_db.bk_ldr________________20260725_hrms_departments
UNION ALL SELECT 'bk_ldr________________20260725_hrms_designations',31,COUNT(*) FROM hrms_db.bk_ldr________________20260725_hrms_designations
UNION ALL SELECT 'bk_ldr________________20260725_hrms_employee_job_assignments',24,COUNT(*) FROM hrms_db.bk_ldr________________20260725_hrms_employee_job_assignments
UNION ALL SELECT 'bk_ldr________________20260725_hrms_employee_position_assignment',5,COUNT(*) FROM hrms_db.bk_ldr________________20260725_hrms_employee_position_assignment
UNION ALL SELECT 'bk_ldr________________20260725_hrms_headcount_plans',1,COUNT(*) FROM hrms_db.bk_ldr________________20260725_hrms_headcount_plans
UNION ALL SELECT 'bk_ldr________________20260725_hrms_org_units',21,COUNT(*) FROM hrms_db.bk_ldr________________20260725_hrms_org_units
UNION ALL SELECT 'bk_ldr________________20260725_hrms_position_seats',5,COUNT(*) FROM hrms_db.bk_ldr________________20260725_hrms_position_seats
UNION ALL SELECT 'bk_ldr________________20260725_hrms_positions',5,COUNT(*) FROM hrms_db.bk_ldr________________20260725_hrms_positions
UNION ALL SELECT 'bk_ldr________________20260725_hrms_users',29,COUNT(*) FROM hrms_db.bk_ldr________________20260725_hrms_users
UNION ALL SELECT 'bk_ldr________________20260725_hrms_workforce_authority',1,COUNT(*) FROM hrms_db.bk_ldr________________20260725_hrms_workforce_authority
UNION ALL SELECT 'bk_ldr________________20260725_hrms_workforce_exceptions',7,COUNT(*) FROM hrms_db.bk_ldr________________20260725_hrms_workforce_exceptions;
