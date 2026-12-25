-- HRMS Role Assignment Preflight (MySQL 5.7 / utf8mb4_unicode_ci)
-- READ ONLY. Run against the target hrms_db before reconciliation.
-- Does not UPDATE/DELETE.

SELECT DATABASE() AS current_database;

-- 1) Schema presence
SELECT TABLE_NAME
FROM INFORMATION_SCHEMA.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('hrms_user_roles','hrms_roles','hrms_users','hrms_user_permission_overrides','hrms_permission_audit_logs');

-- 2) Multiple active primary roles per user/brand (conflicts)
SELECT ur.brand_id,
       ur.user_id,
       u.display_name,
       u.employee_code,
       u.factor_user_id,
       COUNT(*) AS active_primary_count,
       GROUP_CONCAT(CONCAT(ur.id, ':', IFNULL(r.role_key,'?'), ':b', IFNULL(ur.branch_id,'NULL'))
                    ORDER BY ur.id SEPARATOR ' | ') AS assignments
FROM hrms_user_roles ur
LEFT JOIN hrms_users u ON u.id = ur.user_id
LEFT JOIN hrms_roles r ON r.id = ur.role_id
WHERE ur.status = 'active'
  AND ur.is_primary = 1
GROUP BY ur.brand_id, ur.user_id, u.display_name, u.employee_code, u.factor_user_id
HAVING COUNT(*) > 1
ORDER BY ur.brand_id, ur.user_id;

-- 3) Same role duplicated as active under different branch/NULL scopes
SELECT ur.brand_id,
       ur.user_id,
       ur.role_id,
       r.role_key,
       COUNT(*) AS active_same_role_count,
       GROUP_CONCAT(ur.id ORDER BY ur.id) AS assignment_ids,
       GROUP_CONCAT(IFNULL(ur.branch_id,'NULL') ORDER BY ur.id) AS branches
FROM hrms_user_roles ur
LEFT JOIN hrms_roles r ON r.id = ur.role_id
WHERE ur.status = 'active'
GROUP BY ur.brand_id, ur.user_id, ur.role_id, r.role_key
HAVING COUNT(*) > 1
ORDER BY ur.brand_id, ur.user_id;

-- 4) Active non-primary leftovers (should not grant access after code fix)
SELECT brand_id, COUNT(*) AS active_non_primary
FROM hrms_user_roles
WHERE status = 'active' AND is_primary = 0
GROUP BY brand_id;

-- 5) NULL branch_id rows (MySQL UNIQUE treats each NULL as distinct)
SELECT brand_id, COUNT(*) AS null_branch_rows
FROM hrms_user_roles
WHERE branch_id IS NULL
GROUP BY brand_id;

-- 6) Known MH Enterprise review candidates (if present on this database)
SELECT ur.id, ur.user_id, u.display_name, ur.brand_id, ur.branch_id, ur.role_id, r.role_key, ur.status, ur.is_primary,
       ur.created_at, ur.updated_at
FROM hrms_user_roles ur
LEFT JOIN hrms_users u ON u.id = ur.user_id
LEFT JOIN hrms_roles r ON r.id = ur.role_id
WHERE ur.user_id IN (3396, 3397, 3398)
   OR ur.brand_id = 'BR26T46A378J'
ORDER BY ur.user_id, ur.id;

-- 7) Brand inventory
SELECT brand_id, COUNT(*) AS users
FROM hrms_users
GROUP BY brand_id
ORDER BY brand_id;
