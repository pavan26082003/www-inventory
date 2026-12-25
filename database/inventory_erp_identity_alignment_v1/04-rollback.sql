-- Restores only rows captured by identity_alignment_v1.
START TRANSACTION;

UPDATE erp_db.erp_user_module_access uma
INNER JOIN erp_db.erp_inventory_grant_backup_20261030 bak ON bak.id = uma.id
SET uma.brand_id = bak.brand_id,
    uma.branch_id = bak.branch_id,
    uma.access_status = bak.access_status,
    uma.access_level = bak.access_level,
    uma.updated_by_user_id = bak.updated_by_user_id,
    uma.updated_at = bak.updated_at
WHERE bak.backup_reason = 'identity_alignment_v1';

COMMIT;
