INSERT INTO erp_permissions (module_key, permission_key, permission_name, description, status)
SELECT 'inventory', 'inventory.masters.import', 'Import Inventory Items',
       'Allow CSV/Excel item import with optional opening stock', 'active'
WHERE NOT EXISTS (
  SELECT 1 FROM erp_permissions WHERE permission_key = 'inventory.masters.import'
);
