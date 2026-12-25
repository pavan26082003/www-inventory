-- Performance Management V1 precheck (read-only)
-- Target schema: hrms_db. No legacy Appraisals tables are referenced or changed.
SELECT DATABASE() AS selected_database, VERSION() AS mysql_version, NOW() AS checked_at;

SELECT t.required_table, CASE WHEN x.TABLE_NAME IS NULL THEN 'MISSING' ELSE 'PRESENT' END AS status
FROM (
  SELECT 'hrms_users' required_table UNION ALL SELECT 'hrms_departments' UNION ALL
  SELECT 'hrms_positions' UNION ALL SELECT 'hrms_employee_position_assignments' UNION ALL
  SELECT 'hrms_audit_logs'
) t
LEFT JOIN information_schema.TABLES x
  ON x.TABLE_SCHEMA='hrms_db' AND x.TABLE_NAME=t.required_table;

SELECT TABLE_NAME, TABLE_ROWS
FROM information_schema.TABLES
WHERE TABLE_SCHEMA='hrms_db' AND TABLE_NAME LIKE 'hrms_performance_%'
ORDER BY TABLE_NAME;

SELECT COUNT(*) AS legacy_appraisals_table_count
FROM information_schema.TABLES
WHERE TABLE_SCHEMA='hrms_db' AND TABLE_NAME LIKE 'hrms_appraisal%';
