-- Local test fixture only. Do not ship this as a production permission migration.
-- Factor access is the company/module membership authority.
-- ERP module access stores the branch-exact Inventory grant.
-- Legacy ERP brand-membership and role tables were removed in Stage 1.

SET @fixture_user_id := 207;
SET @fixture_brand_id := 'BR26W3Z5V8AD';
SET @fixture_branch_id := 'BH26NDX76FG5';

INSERT INTO erp_db.erp_user_module_access
    (user_id, brand_id, branch_id, module_key, access_status, access_level, created_at, updated_at)
SELECT
    @fixture_user_id,
    @fixture_brand_id,
    @fixture_branch_id,
    'inventory',
    'active',
    'viewer',
    NOW(),
    NOW()
FROM DUAL
WHERE EXISTS (
    SELECT 1 FROM factor_db2.users u
    WHERE u.id = @fixture_user_id
      AND u.status = 'active'
      AND u.deleted = 0
      AND u.disable_login = 0
)
AND EXISTS (
    SELECT 1 FROM erp_db.erp_users e
    WHERE e.id = @fixture_user_id AND e.status = 'active'
)
AND EXISTS (
    SELECT 1 FROM factor_db2.access a
    WHERE a.user_id = @fixture_user_id
      AND a.brand_id = @fixture_brand_id
      AND a.access_status = 'active'
      AND a.module_access LIKE '%"inventory"%'
)
AND EXISTS (
    SELECT 1
    FROM factor_db2.branches b
    INNER JOIN factor_db2.brands c
        ON c.brand_id = @fixture_brand_id AND c.status = 'active'
    WHERE b.id = @fixture_branch_id
      AND b.brand_id = @fixture_brand_id
      AND b.status = 'active'
)
AND NOT EXISTS (
    SELECT 1 FROM erp_db.erp_user_module_access uma
    WHERE uma.user_id = @fixture_user_id
      AND uma.brand_id = @fixture_brand_id
      AND uma.branch_id = @fixture_branch_id
      AND uma.module_key = 'inventory'
);
