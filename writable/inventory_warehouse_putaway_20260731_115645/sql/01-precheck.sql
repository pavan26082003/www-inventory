-- Inventory Warehouse Location and Putaway Foundation v1
-- Read-only precheck. Run against inventory_db before 02-apply.sql.

SELECT DATABASE() AS active_database, VERSION() AS mysql_version;

SELECT 'warehouse_defaults_per_branch' AS check_name,
       brand_id,
       branch_id,
       SUM(is_default = 1 AND status <> 'archived') AS default_count
FROM inventory_warehouses
GROUP BY brand_id, branch_id
HAVING default_count > 1;

SELECT 'location_brand_or_branch_mismatch' AS check_name,
       l.id AS location_id,
       l.brand_id AS location_brand_id,
       l.branch_id AS location_branch_id,
       w.brand_id AS warehouse_brand_id,
       w.branch_id AS warehouse_branch_id
FROM inventory_warehouse_locations l
LEFT JOIN inventory_warehouses w ON w.id = l.warehouse_id
WHERE w.id IS NULL
   OR w.brand_id <> l.brand_id
   OR COALESCE(w.branch_id, 0) <> COALESCE(l.branch_id, 0);

SELECT 'parent_location_mismatch' AS check_name,
       c.id AS child_id,
       c.parent_id,
       c.warehouse_id AS child_warehouse_id,
       p.warehouse_id AS parent_warehouse_id,
       c.branch_id AS child_branch_id,
       p.branch_id AS parent_branch_id
FROM inventory_warehouse_locations c
JOIN inventory_warehouse_locations p ON p.id = c.parent_id
WHERE p.brand_id <> c.brand_id
   OR p.warehouse_id <> c.warehouse_id
   OR COALESCE(p.branch_id, 0) <> COALESCE(c.branch_id, 0);

SELECT 'occupied_inactive_location' AS check_name,
       l.id AS location_id,
       l.location_code,
       l.status,
       SUM(sb.quantity_on_hand) AS quantity_on_hand
FROM inventory_warehouse_locations l
JOIN inventory_stock_balances sb
  ON sb.location_id = l.id
 AND sb.brand_id = l.brand_id
 AND sb.status = 'active'
GROUP BY l.id, l.location_code, l.status
HAVING quantity_on_hand <> 0 AND l.status <> 'active';

SELECT 'stock_without_location' AS check_name,
       brand_id,
       branch_id,
       warehouse_id,
       item_id,
       quantity_on_hand
FROM inventory_stock_balances
WHERE status = 'active'
  AND location_id IS NULL
  AND quantity_on_hand <> 0;

SELECT 'inbound_rows_before_extension' AS check_name, COUNT(*) AS row_count
FROM inventory_inbound_deliveries;
