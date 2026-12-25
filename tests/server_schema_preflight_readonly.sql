-- =============================================================================
-- READ-ONLY server schema preflight for Factor → ERP → HRMS deployment
-- Validated against October 28 local Factor/ERP/HRMS schema.
-- Run against SERVER replicas only. Do NOT execute DDL/DML that mutates data.
-- Do NOT import local full SQL dumps into production.
-- =============================================================================

SELECT '=== DATABASES ===' AS section;
SHOW DATABASES LIKE 'factor_db2';
SHOW DATABASES LIKE 'erp_db';
SHOW DATABASES LIKE 'hrms_db';

SELECT '=== FACTOR brands/branches sample ===' AS section;
SELECT COUNT(*) AS brands_active FROM factor_db2.brands WHERE status='active';
SELECT COUNT(*) AS branches_active FROM factor_db2.branches WHERE status='active';
-- factor_db2.brands uses column `name` (not brand_name).
SELECT brand_id, LEFT(name,40) AS brand_name, current_owner_user_id, status
FROM factor_db2.brands
WHERE status='active' AND brand_id IS NOT NULL AND brand_id<>''
ORDER BY brand_id LIMIT 20;
SELECT id, brand_id, branch_code, LEFT(branch_name,40) AS branch_name, status
FROM factor_db2.branches WHERE status='active' ORDER BY brand_id, id LIMIT 30;

SELECT '=== FACTOR column types (canonical IDs) ===' AS section;
SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_KEY
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA='factor_db2'
  AND (
    (TABLE_NAME='brands' AND COLUMN_NAME IN ('id','brand_id','name','current_owner_user_id','status'))
    OR (TABLE_NAME='branches' AND COLUMN_NAME IN ('id','brand_id','branch_code','branch_name','status'))
    OR (TABLE_NAME='access' AND COLUMN_NAME IN ('id','brand_id','user_id','access_status','module_access'))
    OR (TABLE_NAME='software_modules' AND COLUMN_NAME IN ('id','module_key','status'))
    OR (TABLE_NAME='subscriptions' AND COLUMN_NAME IN ('id','brand_id','status'))
  )
ORDER BY TABLE_NAME, ORDINAL_POSITION;

SELECT '=== ERP tables present / removed masters ===' AS section;
SELECT TABLE_NAME
FROM information_schema.TABLES
WHERE TABLE_SCHEMA='erp_db' AND TABLE_TYPE='BASE TABLE'
ORDER BY TABLE_NAME;

SELECT TABLE_NAME AS should_be_absent
FROM information_schema.TABLES
WHERE TABLE_SCHEMA='erp_db'
  AND TABLE_NAME IN (
    'erp_brands','erp_branches','erp_roles','erp_user_roles','erp_role_permissions',
    'erp_user_brand_access','erp_brand_members','erp_modules','erp_company_module_subscriptions'
  );

SELECT '=== ERP grant schema ===' AS section;
SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA='erp_db' AND TABLE_NAME='erp_user_module_access'
ORDER BY ORDINAL_POSITION;

SELECT access_level, COUNT(*) AS c,
       SUM(CASE WHEN branch_id IS NULL OR branch_id='' THEN 1 ELSE 0 END) AS company_wide,
       SUM(CASE WHEN branch_id IS NOT NULL AND branch_id<>'' THEN 1 ELSE 0 END) AS branch_scoped
FROM erp_db.erp_user_module_access
WHERE module_key='hrms' AND access_status='active'
GROUP BY access_level;

SELECT '=== HRMS brand/branch column types ===' AS section;
SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA='hrms_db'
  AND COLUMN_NAME IN ('brand_id','branch_id','factor_branch_id','factor_user_id','external_user_id')
ORDER BY TABLE_NAME, COLUMN_NAME;

SELECT '=== HRMS identity / role samples ===' AS section;
SELECT COUNT(*) AS hrms_users FROM hrms_db.hrms_users;
SELECT brand_id, COUNT(*) AS c FROM hrms_db.hrms_users GROUP BY brand_id ORDER BY c DESC LIMIT 20;
SELECT SUM(CASE WHEN brand_id REGEXP '^[0-9]+$' THEN 1 ELSE 0 END) AS numeric_brand_users
FROM hrms_db.hrms_users;
SELECT
  SUM(CASE WHEN branch_id IS NULL OR branch_id='' THEN 1 ELSE 0 END) AS company_wide_roles,
  SUM(CASE WHEN branch_id IS NOT NULL AND branch_id<>'' THEN 1 ELSE 0 END) AS branch_roles
FROM hrms_db.hrms_user_roles WHERE status='active';

SELECT '=== Critical HRMS tables ===' AS section;
SELECT TABLE_NAME
FROM information_schema.TABLES
WHERE TABLE_SCHEMA='hrms_db'
  AND TABLE_NAME IN (
    'hrms_users','hrms_user_roles','hrms_roles','hrms_role_permissions',
    'hrms_employee_job_assignments','hrms_departments','hrms_designations',
    'hrms_exit_records','hrms_exit_access_actions'
  )
ORDER BY TABLE_NAME;

SELECT '=== PHP note ===' AS section;
SELECT 'Confirm server PHP is 7.4.33+ before deploying. This script is SQL-only.' AS note;
