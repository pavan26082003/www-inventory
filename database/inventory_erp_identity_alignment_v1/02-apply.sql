-- Reversible Inventory-only repair. No rows are deleted.
CREATE TABLE IF NOT EXISTS erp_db.erp_inventory_grant_backup_20261030 AS
SELECT uma.*, CAST('' AS CHAR(64)) AS backup_reason, CURRENT_TIMESTAMP AS backup_at
FROM erp_db.erp_user_module_access uma
WHERE 1 = 0;

INSERT INTO erp_db.erp_inventory_grant_backup_20261030
SELECT uma.*, 'identity_alignment_v1', CURRENT_TIMESTAMP
FROM erp_db.erp_user_module_access uma
WHERE uma.module_key = 'inventory'
  AND NOT EXISTS (
      SELECT 1 FROM erp_db.erp_inventory_grant_backup_20261030 bak
      WHERE bak.id = uma.id
  )
  AND (
      uma.brand_id REGEXP '^[0-9]+$'
      OR uma.access_status = 'active'
  );

START TRANSACTION;

UPDATE erp_db.erp_user_module_access uma
INNER JOIN factor_db2.brands b
    ON CAST(b.id AS CHAR) = uma.brand_id
   AND b.brand_id IS NOT NULL
   AND b.brand_id <> ''
INNER JOIN factor_db2.branches br
    ON br.id = uma.branch_id
   AND br.brand_id = b.brand_id
SET uma.brand_id = b.brand_id,
    uma.updated_at = CURRENT_TIMESTAMP
WHERE uma.module_key = 'inventory'
  AND uma.brand_id REGEXP '^[0-9]+$';

UPDATE erp_db.erp_user_module_access uma
LEFT JOIN factor_db2.brands b ON b.brand_id = uma.brand_id
LEFT JOIN factor_db2.branches br ON br.id = uma.branch_id
LEFT JOIN factor_db2.access fa
    ON fa.user_id = uma.user_id AND fa.brand_id = uma.brand_id
SET uma.access_status = 'suspended',
    uma.updated_at = CURRENT_TIMESTAMP
WHERE uma.module_key = 'inventory'
  AND uma.access_status = 'active'
  AND (
      b.id IS NULL
      OR br.id IS NULL
      OR br.brand_id <> uma.brand_id
      OR fa.id IS NULL
      OR fa.access_status <> 'active'
      OR fa.module_access NOT LIKE '%"inventory"%'
  );

COMMIT;
