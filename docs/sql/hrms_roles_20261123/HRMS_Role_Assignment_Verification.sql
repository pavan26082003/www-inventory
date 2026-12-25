-- HRMS Role Assignment Verification (MySQL 5.7) — READ ONLY

SELECT DATABASE() AS current_database;

-- Expect 0 rows
SELECT 'multi_active_primary' AS check_name, ur.brand_id, ur.user_id, COUNT(*) AS c
FROM hrms_user_roles ur
WHERE ur.status = 'active' AND ur.is_primary = 1
GROUP BY ur.brand_id, ur.user_id
HAVING COUNT(*) > 1;

-- Expect 0 rows
SELECT 'duplicate_active_same_role' AS check_name, brand_id, user_id, role_id, COUNT(*) AS c
FROM hrms_user_roles
WHERE status = 'active'
GROUP BY brand_id, user_id, role_id
HAVING COUNT(*) > 1;

-- Expect 0 rows
SELECT 'inactive_still_primary' AS check_name, id, brand_id, user_id, role_id
FROM hrms_user_roles
WHERE status = 'inactive' AND is_primary = 1
LIMIT 50;

-- Expect 0 rows (after normalize)
SELECT 'null_or_empty_branch' AS check_name, id, brand_id, user_id, role_id, branch_id
FROM hrms_user_roles
WHERE branch_id IS NULL OR branch_id = ''
LIMIT 50;

-- Active non-primary leftovers (informational; should be 0 ideally)
SELECT 'active_non_primary' AS check_name, brand_id, COUNT(*) AS c
FROM hrms_user_roles
WHERE status = 'active' AND is_primary = 0
GROUP BY brand_id;

-- MH candidates if present
SELECT 'mh_candidates' AS check_name, ur.id, ur.user_id, u.display_name, r.role_key, ur.branch_id, ur.status, ur.is_primary
FROM hrms_user_roles ur
LEFT JOIN hrms_users u ON u.id = ur.user_id
LEFT JOIN hrms_roles r ON r.id = ur.role_id
WHERE ur.user_id IN (3396, 3397, 3398)
ORDER BY ur.user_id, ur.id;

SELECT 'ok_if_empty_conflict_checks' AS note;
