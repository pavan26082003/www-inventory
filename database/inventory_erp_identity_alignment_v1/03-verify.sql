SELECT 'numeric_brand_ids_remaining' AS check_name, COUNT(*) AS row_count
FROM erp_db.erp_user_module_access
WHERE module_key = 'inventory' AND brand_id REGEXP '^[0-9]+$';

SELECT 'invalid_active_brand_or_branch' AS check_name, COUNT(*) AS row_count
FROM erp_db.erp_user_module_access uma
LEFT JOIN factor_db2.brands b ON b.brand_id = uma.brand_id
LEFT JOIN factor_db2.branches br ON br.id = uma.branch_id
WHERE uma.module_key = 'inventory'
  AND uma.access_status = 'active'
  AND (b.id IS NULL OR br.id IS NULL OR br.brand_id <> uma.brand_id);

SELECT 'active_factor_module_mismatch' AS check_name, COUNT(*) AS row_count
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

SELECT id, user_id, brand_id, branch_id, access_status, access_level
FROM erp_db.erp_user_module_access
WHERE module_key = 'inventory'
ORDER BY id;
