-- Read-only precheck for Inventory ERP/Factor identity alignment.
SELECT 'inventory_grants' AS check_name, COUNT(*) AS row_count
FROM erp_db.erp_user_module_access
WHERE module_key = 'inventory';

SELECT 'numeric_brand_ids' AS check_name, COUNT(*) AS row_count
FROM erp_db.erp_user_module_access
WHERE module_key = 'inventory' AND brand_id REGEXP '^[0-9]+$';

SELECT 'invalid_brand_or_branch' AS check_name, COUNT(*) AS row_count
FROM erp_db.erp_user_module_access uma
LEFT JOIN factor_db2.brands b ON b.brand_id = uma.brand_id
LEFT JOIN factor_db2.branches br ON br.id = uma.branch_id
WHERE uma.module_key = 'inventory'
  AND uma.access_status = 'active'
  AND (b.id IS NULL OR br.id IS NULL OR br.brand_id <> uma.brand_id);

SELECT 'factor_module_mismatch' AS check_name, COUNT(*) AS row_count
FROM erp_db.erp_user_module_access uma
LEFT JOIN factor_db2.access fa
  ON fa.user_id = uma.user_id AND fa.brand_id = uma.brand_id
WHERE uma.module_key = 'inventory'
  AND uma.access_status = 'active'
  AND (
      fa.id IS NULL
      OR fa.access_status <> 'active'
      OR fa.module_access NOT LIKE '%"inventory"%'
  );

SELECT
    uma.id, uma.user_id, uma.brand_id, uma.branch_id,
    uma.access_status, uma.access_level,
    CASE
        WHEN b.id IS NULL THEN 'invalid_brand'
        WHEN br.id IS NULL THEN 'invalid_branch'
        WHEN br.brand_id <> uma.brand_id THEN 'branch_brand_mismatch'
        WHEN fa.id IS NULL THEN 'missing_factor_membership'
        WHEN fa.access_status <> 'active' THEN 'inactive_factor_membership'
        WHEN fa.module_access NOT LIKE '%"inventory"%' THEN 'inventory_not_enabled_in_factor'
        ELSE 'valid'
    END AS alignment_status
FROM erp_db.erp_user_module_access uma
LEFT JOIN factor_db2.brands b ON b.brand_id = uma.brand_id
LEFT JOIN factor_db2.branches br ON br.id = uma.branch_id
LEFT JOIN factor_db2.access fa
  ON fa.user_id = uma.user_id AND fa.brand_id = uma.brand_id
WHERE uma.module_key = 'inventory'
ORDER BY uma.id;
