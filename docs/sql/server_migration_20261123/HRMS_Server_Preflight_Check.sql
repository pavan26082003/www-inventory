-- =============================================================================
-- HRMS_Server_Preflight_Check.sql
-- Target: production/staging hrms_db (MySQL 5.7.44+)
-- Collation standard: utf8mb4_unicode_ci
-- Read-only checks. Does not modify data.
-- =============================================================================

USE `hrms_db`;

SELECT 'PREFLIGHT_START' AS phase, NOW() AS checked_at, DATABASE() AS db_name, VERSION() AS mysql_version;

-- ---------------------------------------------------------------------------
-- 1) Baseline object counts
-- ---------------------------------------------------------------------------
SELECT 'TABLE_COUNTS' AS check_name,
       (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = 'hrms_db' AND TABLE_TYPE = 'BASE TABLE') AS base_tables,
       (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = 'hrms_db' AND TABLE_TYPE = 'VIEW') AS views;

SELECT 'RECORD_COUNTS' AS check_name,
       (SELECT COUNT(*) FROM hrms_users) AS hrms_users,
       (SELECT COUNT(*) FROM hrms_users WHERE user_type = 'employee') AS employees,
       (SELECT COUNT(*) FROM hrms_employee_salary_structures) AS salary_structures,
       (SELECT COUNT(*) FROM hrms_daily_attendance) AS daily_attendance,
       (SELECT COUNT(*) FROM hrms_payroll_runs) AS payroll_runs,
       (SELECT COUNT(*) FROM hrms_payroll_run_items) AS payroll_items,
       (SELECT COUNT(*) FROM hrms_payslips) AS payslips;

-- ---------------------------------------------------------------------------
-- 2) Required missing tables (expect 0 before migration for all nine)
-- ---------------------------------------------------------------------------
SELECT 'MISSING_TABLE' AS check_name, t.table_name, IF(x.TABLE_NAME IS NULL, 'MISSING', 'PRESENT') AS status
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

-- ---------------------------------------------------------------------------
-- 3) Required missing columns
-- ---------------------------------------------------------------------------
SELECT 'MISSING_COLUMN' AS check_name, c.table_name, c.column_name,
       IF(x.COLUMN_NAME IS NULL, 'MISSING', 'PRESENT') AS status
FROM (
  SELECT 'hrms_payroll_runs' AS table_name, 'payslip_template_key' AS column_name UNION ALL
  SELECT 'hrms_payslips', 'template_key' UNION ALL
  SELECT 'hrms_payslips', 'template_version' UNION ALL
  SELECT 'hrms_payslips', 'document_sha256'
) c
LEFT JOIN information_schema.COLUMNS x
  ON x.TABLE_SCHEMA = 'hrms_db' AND x.TABLE_NAME = c.table_name AND x.COLUMN_NAME = c.column_name
ORDER BY c.table_name, c.column_name;

-- ---------------------------------------------------------------------------
-- 4) Server-only attendance views (must remain; do not drop)
-- ---------------------------------------------------------------------------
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

-- ---------------------------------------------------------------------------
-- 5) MySQL version gate (5.7.x expected on production)
-- ---------------------------------------------------------------------------
SELECT 'MYSQL_VERSION_GATE' AS check_name,
       VERSION() AS version_text,
       CASE
         WHEN VERSION() LIKE '5.7.%' THEN 'OK_PRODUCTION_EXPECTED'
         WHEN VERSION() LIKE '8.%' THEN 'OK_STAGING_OR_LOCAL_8'
         ELSE 'REVIEW_VERSION'
       END AS assessment;

-- ---------------------------------------------------------------------------
-- 6) Suspicious Owner/admin rows (report only; do not change)
-- ---------------------------------------------------------------------------
SELECT 'OWNER_LIKE_USERS' AS check_name, id, employee_code, display_name, user_type, status, factor_user_id
FROM hrms_users
WHERE user_type IN ('system', 'brand_admin', 'admin')
   OR LOWER(COALESCE(display_name, '')) LIKE '%owner%'
ORDER BY id;

-- ---------------------------------------------------------------------------
-- 7) Payroll / payslip relationship sanity
-- ---------------------------------------------------------------------------
SELECT 'PAYSLIP_ORPHANS' AS check_name, COUNT(*) AS orphan_payslips
FROM hrms_payslips p
LEFT JOIN hrms_payroll_runs r ON r.id = p.payroll_run_id AND r.brand_id = p.brand_id
WHERE r.id IS NULL;

SELECT 'PAYROLL_ITEM_ORPHANS' AS check_name, COUNT(*) AS orphan_items
FROM hrms_payroll_run_items i
LEFT JOIN hrms_payroll_runs r ON r.id = i.payroll_run_id AND r.brand_id = i.brand_id
WHERE r.id IS NULL;

SELECT 'PREFLIGHT_COMPLETE' AS phase, NOW() AS checked_at;
