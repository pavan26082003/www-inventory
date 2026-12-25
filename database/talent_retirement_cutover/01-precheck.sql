-- Talent retirement / Recruitment + Exit ownership cutover precheck.
-- REVIEW ONLY. Read statements only; no schema or data changes.
USE `hrms_db`;

SELECT DATABASE() AS database_name, VERSION() AS mysql_version, NOW() AS checked_at;

SELECT required_table,
       CASE WHEN t.TABLE_NAME IS NULL THEN 'MISSING' ELSE 'PRESENT' END AS table_status
FROM (
    SELECT 'hrms_permissions' required_table UNION ALL
    SELECT 'hrms_roles' UNION ALL
    SELECT 'hrms_role_permissions' UNION ALL
    SELECT 'hrms_user_permission_overrides' UNION ALL
    SELECT 'hrms_recruitment_jobs' UNION ALL
    SELECT 'hrms_recruitment_candidates' UNION ALL
    SELECT 'hrms_recruitment_applications' UNION ALL
    SELECT 'hrms_recruitment_offers' UNION ALL
    SELECT 'hrms_onboarding_records' UNION ALL
    SELECT 'hrms_exit_records' UNION ALL
    SELECT 'hrms_exit_checklist_items' UNION ALL
    SELECT 'hrms_exit_checklist_requirements'
) required
LEFT JOIN INFORMATION_SCHEMA.TABLES t
  ON t.TABLE_SCHEMA = DATABASE() AND t.TABLE_NAME = required.required_table
ORDER BY required.required_table;

SELECT p.permission_key, p.status,
       COUNT(DISTINCT rp.role_id) AS assigned_roles,
       COUNT(DISTINCT upo.user_id) AS override_users
FROM `hrms_db`.`hrms_permissions` p
LEFT JOIN `hrms_db`.`hrms_role_permissions` rp ON rp.permission_id = p.id
LEFT JOIN `hrms_db`.`hrms_user_permission_overrides` upo ON upo.permission_id = p.id
WHERE p.permission_key LIKE 'talent.%' OR p.permission_key IN ('recruitment.talent_pool.view','recruitment.talent_pool.manage')
GROUP BY p.id, p.permission_key, p.status
ORDER BY p.permission_key;

SELECT 'legacy_employee_sync_grants_require_manual_employee_master_review' AS exception_key,
       COUNT(DISTINCT CONCAT('r:', rp.role_id)) + COUNT(DISTINCT CONCAT('u:', upo.brand_id, ':', upo.user_id)) AS exception_count
FROM `hrms_db`.`hrms_permissions` p
LEFT JOIN `hrms_db`.`hrms_role_permissions` rp ON rp.permission_id = p.id
LEFT JOIN `hrms_db`.`hrms_user_permission_overrides` upo ON upo.permission_id = p.id
WHERE p.permission_key IN ('talent.employee_sync.view', 'talent.employee_sync.manage')
UNION ALL
SELECT 'cross_brand_recruitment_offer_lineage', COUNT(*)
FROM `hrms_db`.`hrms_recruitment_offers` o
LEFT JOIN `hrms_db`.`hrms_recruitment_candidates` c ON c.id = o.candidate_id
LEFT JOIN `hrms_db`.`hrms_recruitment_applications` a ON a.id = o.application_id
LEFT JOIN `hrms_db`.`hrms_recruitment_jobs` j ON j.id = o.job_id
WHERE c.id IS NULL OR a.id IS NULL OR j.id IS NULL
   OR c.brand_id <> o.brand_id OR a.brand_id <> o.brand_id OR j.brand_id <> o.brand_id
UNION ALL
SELECT 'duplicate_onboarding_offer_lineage', COUNT(*)
FROM (
    SELECT brand_id, offer_id FROM `hrms_db`.`hrms_onboarding_records`
    WHERE offer_id IS NOT NULL GROUP BY brand_id, offer_id HAVING COUNT(*) > 1
) duplicate_onboarding
UNION ALL
SELECT 'cross_brand_exit_employee_lineage', COUNT(*)
FROM `hrms_db`.`hrms_exit_records` e
LEFT JOIN `hrms_db`.`hrms_users` u ON u.id = e.user_id AND u.brand_id = e.brand_id
WHERE u.id IS NULL
UNION ALL
SELECT 'exit_tasks_without_user_assignment', COUNT(*)
FROM `hrms_db`.`hrms_exit_checklist_items`
WHERE assigned_to_user_id IS NULL;

SELECT TABLE_NAME AS historical_table_name, TABLE_ROWS AS estimated_rows,
       'Retained historical name; canonical Recruitment/Exit services are the only runtime owners.' AS ownership_note
FROM INFORMATION_SCHEMA.TABLES
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE 'hrms_talent_%'
ORDER BY TABLE_NAME;

SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_KEY
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'hrms_exit_checklist_items'
  AND COLUMN_NAME IN ('assigned_to_user_id', 'assigned_department_id');
