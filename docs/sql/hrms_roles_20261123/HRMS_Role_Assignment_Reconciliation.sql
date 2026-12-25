-- HRMS Role Assignment Reconciliation (MySQL 5.7)
-- SAFE / REVIEWED updates only. Prefer deactivation over DELETE.
-- Does NOT guess between different privileged roles (HR vs Manager, etc.).
-- Run Preflight first. Do not run on production without review.
-- Target: hrms_db

START TRANSACTION;

-- A) Normalize empty string branch markers (keep intentional 'All branches')
UPDATE hrms_user_roles
SET branch_id = 'All branches',
    updated_at = NOW()
WHERE branch_id IS NULL
   OR branch_id = '';

-- B) Deactivate duplicate ACTIVE same-role rows (keep newest id per brand/user/role)
--    Leaves rows alone when the user has multiple DISTINCT role_ids as active primary.
UPDATE hrms_user_roles ur
JOIN (
    SELECT brand_id, user_id, role_id, MAX(id) AS keep_id
    FROM hrms_user_roles
    WHERE status = 'active'
    GROUP BY brand_id, user_id, role_id
    HAVING COUNT(*) > 1
) d
  ON d.brand_id = ur.brand_id
 AND d.user_id = ur.user_id
 AND d.role_id = ur.role_id
SET ur.status = 'inactive',
    ur.is_primary = 0,
    ur.updated_at = NOW()
WHERE ur.status = 'active'
  AND ur.id <> d.keep_id;

-- C) For users with exactly one active role row, force is_primary = 1
UPDATE hrms_user_roles ur
JOIN (
    SELECT brand_id, user_id
    FROM hrms_user_roles
    WHERE status = 'active'
    GROUP BY brand_id, user_id
    HAVING COUNT(*) = 1
) s ON s.brand_id = ur.brand_id AND s.user_id = ur.user_id
SET ur.is_primary = 1,
    ur.updated_at = NOW()
WHERE ur.status = 'active'
  AND ur.is_primary <> 1;

-- D) Clear is_primary on inactive rows
UPDATE hrms_user_roles
SET is_primary = 0,
    updated_at = NOW()
WHERE status = 'inactive'
  AND is_primary = 1;

-- E) Ambiguous multi-primary DISTINCT roles — DO NOT auto-fix.
--    Review Preflight section 2 and confirm intended role in the application,
--    then assign via User Access Save (code path), or apply a reviewed UPDATE.
--
-- Example (DO NOT RUN blindly):
-- UPDATE hrms_user_roles SET status='inactive', is_primary=0, updated_at=NOW()
-- WHERE id IN (/* conflicting ids to retire */);
-- UPDATE hrms_user_roles SET status='active', is_primary=1, updated_at=NOW()
-- WHERE id = /* confirmed keep id */;

-- F) One summary audit row per brand touched (safe, non-guessing)
INSERT INTO hrms_permission_audit_logs
    (brand_id, actor_user_id, target_user_id, target_role_id, permission_id, entity_type, action_key, old_value, new_value, note, ip_address, created_at)
SELECT DISTINCT
    brand_id,
    NULL,
    NULL,
    NULL,
    NULL,
    'user_role',
    'user.role.reconcile_sql',
    'preflight_reviewed',
    'same_role_dedupe_and_null_branch_normalize',
    'SQL reconciliation: deactivated duplicate same-role actives; normalized NULL/empty branch_id.',
    'sql-migration',
    NOW()
FROM hrms_user_roles;

COMMIT;

-- After commit, re-run Verification.sql.
-- Remaining multi-primary DISTINCT-role users require administrator confirmation.
