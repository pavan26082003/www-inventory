-- Local erp_db repair. Does not modify factor_db2.
-- Deletes demo grants that are not an active Factor branch of the same company.
-- A missing branch is deleted. It is not turned into company-wide access.
-- This migration does not assign permissions to a test user.
-- Local test grants live in database/fixtures/local/2026_10_26_inventory_branch_test_grants.sql.

DELETE a FROM erp_user_brand_access a
LEFT JOIN factor_db2.branches b
  ON b.id = a.branch_id AND b.brand_id = CAST(a.brand_id AS CHAR) AND b.status = 'active'
LEFT JOIN factor_db2.access f
  ON f.user_id = a.user_id AND f.brand_id = CAST(a.brand_id AS CHAR) AND f.access_status = 'active'
WHERE b.id IS NULL OR f.id IS NULL;

DELETE a FROM erp_user_module_access a
LEFT JOIN factor_db2.branches b
  ON b.id = a.branch_id AND b.brand_id = CAST(a.brand_id AS CHAR) AND b.status = 'active'
LEFT JOIN factor_db2.access f
  ON f.user_id = a.user_id AND f.brand_id = CAST(a.brand_id AS CHAR) AND f.access_status = 'active'
WHERE b.id IS NULL OR f.id IS NULL;

DELETE a FROM erp_user_roles a
LEFT JOIN factor_db2.branches b
  ON b.id = a.branch_id AND b.brand_id = CAST(a.brand_id AS CHAR) AND b.status = 'active'
LEFT JOIN factor_db2.access f
  ON f.user_id = a.user_id AND f.brand_id = CAST(a.brand_id AS CHAR) AND f.access_status = 'active'
WHERE b.id IS NULL OR f.id IS NULL;

DELETE a FROM erp_user_permission_overrides a
LEFT JOIN factor_db2.branches b
  ON b.id = a.branch_id AND b.brand_id = CAST(a.brand_id AS CHAR) AND b.status = 'active'
LEFT JOIN factor_db2.access f
  ON f.user_id = a.user_id AND f.brand_id = CAST(a.brand_id AS CHAR) AND f.access_status = 'active'
WHERE b.id IS NULL OR f.id IS NULL;
