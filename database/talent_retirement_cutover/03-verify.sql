-- Talent retirement / Recruitment + Exit ownership cutover verification.
-- REVIEW ONLY. Read statements only; no schema or data changes.
USE `hrms_db`;

SET @cutover_key := 'talent_retirement_recruitment_exit_v1';

SELECT DATABASE() AS database_name, VERSION() AS mysql_version, NOW() AS verified_at;

SELECT 'audit_rows_present' AS check_key,
       CASE WHEN COUNT(*) > 0 THEN 'PASS' ELSE 'FAIL' END AS result,
       COUNT(*) AS observed
FROM `hrms_db`.`hrms_permission_cutover_audit`
WHERE migration_key = @cutover_key AND rolled_back_at IS NULL
UNION ALL
SELECT 'legacy_talent_permissions_inactive',
       CASE WHEN COUNT(*) = 0 THEN 'PASS' ELSE 'FAIL' END,
       COUNT(*)
FROM `hrms_db`.`hrms_permissions`
WHERE (permission_key LIKE 'talent.%'
       OR permission_key IN ('recruitment.talent_pool.view','recruitment.talent_pool.manage'))
  AND status <> 'inactive'
UNION ALL
SELECT 'exit_department_assignment_column',
       CASE WHEN COUNT(*) = 1 THEN 'PASS' ELSE 'FAIL' END,
       COUNT(*)
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_exit_checklist_items'
  AND COLUMN_NAME = 'assigned_department_id'
UNION ALL
SELECT 'exit_department_assignment_index',
       CASE WHEN COUNT(DISTINCT INDEX_NAME) = 1 THEN 'PASS' ELSE 'FAIL' END,
       COUNT(DISTINCT INDEX_NAME)
FROM INFORMATION_SCHEMA.STATISTICS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_exit_checklist_items'
  AND INDEX_NAME = 'idx_hrms_exit_checklist_assigned_department'
UNION ALL
SELECT 'exit_department_assignment_fk',
       CASE WHEN COUNT(*) = 1 THEN 'PASS' ELSE 'FAIL' END,
       COUNT(*)
FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_exit_checklist_items'
  AND CONSTRAINT_NAME = 'fk_hrms_exit_checklist_assigned_department'
UNION ALL
SELECT 'invalid_cross_brand_exit_department_assignments',
       CASE WHEN COUNT(*) = 0 THEN 'PASS' ELSE 'FAIL' END,
       COUNT(*)
FROM `hrms_db`.`hrms_exit_checklist_items` item
LEFT JOIN `hrms_db`.`hrms_departments` department
  ON department.id = item.assigned_department_id AND department.brand_id = item.brand_id
WHERE item.assigned_department_id IS NOT NULL AND department.id IS NULL;

SELECT required.permission_key,
       CASE WHEN permission.id IS NOT NULL AND permission.status = 'active' THEN 'PASS' ELSE 'FAIL' END AS result,
       COALESCE(permission.status, 'MISSING') AS observed_status
FROM (
    SELECT 'recruitment.view' permission_key UNION ALL
    SELECT 'recruitment.manage' UNION ALL
    SELECT 'recruitment.hiring_requests.view' UNION ALL
    SELECT 'recruitment.hiring_requests.manage' UNION ALL
    SELECT 'recruitment.jobs.view' UNION ALL
    SELECT 'recruitment.jobs.manage' UNION ALL
    SELECT 'recruitment.candidates.view' UNION ALL
    SELECT 'recruitment.candidates.manage' UNION ALL
    SELECT 'recruitment.candidate_pool.view' UNION ALL
    SELECT 'recruitment.candidate_pool.manage' UNION ALL
    SELECT 'recruitment.applications.view' UNION ALL
    SELECT 'recruitment.applications.manage' UNION ALL
    SELECT 'recruitment.interviews.view' UNION ALL
    SELECT 'recruitment.interviews.manage' UNION ALL
    SELECT 'recruitment.decisions.view' UNION ALL
    SELECT 'recruitment.decisions.manage' UNION ALL
    SELECT 'recruitment.offers.view' UNION ALL
    SELECT 'recruitment.offers.manage' UNION ALL
    SELECT 'recruitment.onboarding.view' UNION ALL
    SELECT 'recruitment.onboarding.manage' UNION ALL
    SELECT 'recruitment.documents.verify' UNION ALL
    SELECT 'recruitment.identity.verify' UNION ALL
    SELECT 'recruitment.requirements.waive' UNION ALL
    SELECT 'recruitment.employee.convert' UNION ALL
    SELECT 'exit.view' UNION ALL
    SELECT 'exit.manage' UNION ALL
    SELECT 'exit.cases.create' UNION ALL
    SELECT 'exit.cases.approve' UNION ALL
    SELECT 'exit.clearance.manage' UNION ALL
    SELECT 'exit.tasks.manage' UNION ALL
    SELECT 'exit.settlement.manage' UNION ALL
    SELECT 'exit.cases.complete' UNION ALL
    SELECT 'exit.settings.view' UNION ALL
    SELECT 'exit.settings.manage' UNION ALL
    SELECT 'exit.department_tasks.view' UNION ALL
    SELECT 'exit.department_tasks.manage'
) required
LEFT JOIN `hrms_db`.`hrms_permissions` permission
  ON permission.permission_key = required.permission_key
ORDER BY required.permission_key;

SELECT subject_type, COUNT(*) AS audit_rows
FROM `hrms_db`.`hrms_permission_cutover_audit`
WHERE migration_key = @cutover_key AND rolled_back_at IS NULL
GROUP BY subject_type
ORDER BY subject_type;

SELECT 'legacy_employee_sync_grants_not_auto_mapped' AS exception_key,
       COUNT(DISTINCT CONCAT('r:', role_grant.role_id))
       + COUNT(DISTINCT CONCAT('u:', user_override.brand_id, ':', user_override.user_id)) AS exception_count
FROM `hrms_db`.`hrms_permissions` permission
LEFT JOIN `hrms_db`.`hrms_role_permissions` role_grant ON role_grant.permission_id = permission.id
LEFT JOIN `hrms_db`.`hrms_user_permission_overrides` user_override ON user_override.permission_id = permission.id
WHERE permission.permission_key IN ('talent.employee_sync.view', 'talent.employee_sync.manage')
UNION ALL
SELECT 'exit_tasks_requiring_department_or_user_assignment', COUNT(*)
FROM `hrms_db`.`hrms_exit_checklist_items`
WHERE assigned_to_user_id IS NULL AND assigned_department_id IS NULL
UNION ALL
SELECT 'historical_talent_tables_retained', COUNT(*)
FROM INFORMATION_SCHEMA.TABLES
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE 'hrms_talent_%';

SELECT permission.permission_key AS legacy_permission,
       permission.status,
       COUNT(DISTINCT role_grant.role_id) AS historical_role_grants,
       COUNT(DISTINCT user_override.user_id) AS historical_override_users
FROM `hrms_db`.`hrms_permissions` permission
LEFT JOIN `hrms_db`.`hrms_role_permissions` role_grant ON role_grant.permission_id = permission.id
LEFT JOIN `hrms_db`.`hrms_user_permission_overrides` user_override ON user_override.permission_id = permission.id
WHERE permission.permission_key LIKE 'talent.%'
GROUP BY permission.id, permission.permission_key, permission.status
ORDER BY permission.permission_key;
