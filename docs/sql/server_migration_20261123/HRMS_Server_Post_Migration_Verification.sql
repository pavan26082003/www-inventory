-- =============================================================================
-- HRMS_Server_Post_Migration_Verification.sql
-- Read-only verification after HRMS_Server_Final_Schema_Update.sql
-- Target: hrms_db
-- =============================================================================

USE `hrms_db`;

SELECT 'VERIFY_START' AS phase, NOW() AS checked_at, DATABASE() AS db_name;

-- 1) Required tables present
SELECT 'REQUIRED_TABLE' AS check_name, t.table_name,
       IF(x.TABLE_NAME IS NULL, 'FAIL_MISSING', 'PASS') AS status,
       x.TABLE_COLLATION AS collation_name
FROM (
  SELECT 'hrms_company_documents' AS table_name UNION ALL
  SELECT 'hrms_company_document_versions' UNION ALL
  SELECT 'hrms_company_document_views' UNION ALL
  SELECT 'hrms_company_document_acknowledgments' UNION ALL
  SELECT 'hrms_company_document_notifications' UNION ALL
  SELECT 'hrms_company_document_publish_events' UNION ALL
  SELECT 'hrms_employee_statutory_profiles' UNION ALL
  SELECT 'hrms_employee_statutory_audit' UNION ALL
  SELECT 'hrms_payroll_payslip_preferences'
) t
LEFT JOIN information_schema.TABLES x
  ON x.TABLE_SCHEMA = 'hrms_db' AND x.TABLE_NAME = t.table_name
ORDER BY t.table_name;

-- 2) Required columns present
SELECT 'REQUIRED_COLUMN' AS check_name, c.table_name, c.column_name,
       IF(x.COLUMN_NAME IS NULL, 'FAIL_MISSING', 'PASS') AS status,
       x.COLUMN_TYPE AS column_type,
       x.COLLATION_NAME AS collation_name
FROM (
  SELECT 'hrms_payroll_runs' AS table_name, 'payslip_template_key' AS column_name UNION ALL
  SELECT 'hrms_payslips', 'template_key' UNION ALL
  SELECT 'hrms_payslips', 'template_version' UNION ALL
  SELECT 'hrms_payslips', 'document_sha256'
) c
LEFT JOIN information_schema.COLUMNS x
  ON x.TABLE_SCHEMA = 'hrms_db' AND x.TABLE_NAME = c.table_name AND x.COLUMN_NAME = c.column_name
ORDER BY c.table_name, c.column_name;

-- 3) Collation must not be MySQL-8-only 0900 on new objects
SELECT 'COLLATION_GUARD' AS check_name, TABLE_NAME, TABLE_COLLATION,
       IF(TABLE_COLLATION = 'utf8mb4_0900_ai_ci', 'FAIL_MYSQL8_COLLATION', 'PASS') AS status
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'hrms_db'
  AND TABLE_NAME IN (
    'hrms_company_documents','hrms_company_document_versions','hrms_company_document_views',
    'hrms_company_document_acknowledgments','hrms_company_document_notifications',
    'hrms_company_document_publish_events','hrms_employee_statutory_profiles',
    'hrms_employee_statutory_audit','hrms_payroll_payslip_preferences'
  );

-- 4) Indexes / unique keys for company docs
SELECT 'INDEX_CHECK' AS check_name, TABLE_NAME, INDEX_NAME, NON_UNIQUE, GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS columns
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = 'hrms_db'
  AND TABLE_NAME IN (
    'hrms_company_documents','hrms_company_document_versions','hrms_company_document_views',
    'hrms_company_document_acknowledgments','hrms_company_document_notifications',
    'hrms_company_document_publish_events','hrms_payroll_payslip_preferences'
  )
GROUP BY TABLE_NAME, INDEX_NAME, NON_UNIQUE
ORDER BY TABLE_NAME, INDEX_NAME;

-- 5) Existing operational counts (compare to preflight capture)
SELECT 'RECORD_COUNTS' AS check_name,
       (SELECT COUNT(*) FROM hrms_users) AS hrms_users,
       (SELECT COUNT(*) FROM hrms_users WHERE user_type = 'employee') AS employees,
       (SELECT COUNT(*) FROM hrms_employee_salary_structures) AS salary_structures,
       (SELECT COUNT(*) FROM hrms_daily_attendance) AS daily_attendance,
       (SELECT COUNT(*) FROM hrms_payroll_runs) AS payroll_runs,
       (SELECT COUNT(*) FROM hrms_payroll_run_items) AS payroll_items,
       (SELECT COUNT(*) FROM hrms_payslips) AS payslips;

-- 6) Relationships still valid
SELECT 'PAYSLIP_ORPHANS' AS check_name, COUNT(*) AS orphan_payslips
FROM hrms_payslips p
LEFT JOIN hrms_payroll_runs r ON r.id = p.payroll_run_id AND r.brand_id = p.brand_id
WHERE r.id IS NULL;

SELECT 'PAYROLL_ITEM_ORPHANS' AS check_name, COUNT(*) AS orphan_items
FROM hrms_payroll_run_items i
LEFT JOIN hrms_payroll_runs r ON r.id = i.payroll_run_id AND r.brand_id = i.brand_id
WHERE r.id IS NULL;

-- 7) Server views still present (PASS if VIEW; WARN if missing in staging without Factor)
SELECT 'SERVER_VIEW' AS check_name, v.table_name,
       COALESCE(t.TABLE_TYPE, 'MISSING') AS object_type
FROM (
  SELECT 'hrms_v_attendance_corrections' AS table_name UNION ALL
  SELECT 'hrms_v_daily_attendance' UNION ALL
  SELECT 'hrms_v_manual_attendance_items' UNION ALL
  SELECT 'hrms_v_monthly_attendance_summaries'
) v
LEFT JOIN information_schema.TABLES t
  ON t.TABLE_SCHEMA = 'hrms_db' AND t.TABLE_NAME = v.table_name
ORDER BY v.table_name;

-- 8) Company document tables empty by design after schema-only migrate
SELECT 'COMPANY_DOCS_EMPTY' AS check_name,
       (SELECT COUNT(*) FROM hrms_company_documents) AS documents,
       (SELECT COUNT(*) FROM hrms_company_document_versions) AS versions,
       (SELECT COUNT(*) FROM hrms_company_document_acknowledgments) AS acknowledgments,
       (SELECT COUNT(*) FROM hrms_company_document_notifications) AS notifications;

SELECT 'VERIFY_COMPLETE' AS phase, NOW() AS checked_at;
