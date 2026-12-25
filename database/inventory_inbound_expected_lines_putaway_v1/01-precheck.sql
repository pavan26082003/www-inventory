-- Inventory Inbound Expected Lines and Putaway Corrections v1
-- Read-only precheck. Target: inventory_db / MySQL 8.

SELECT DATABASE() AS current_database, VERSION() AS mysql_version, NOW() AS checked_at;

SELECT required_table,
       CASE WHEN t.TABLE_NAME IS NULL THEN 'MISSING' ELSE 'OK' END AS status
FROM (
    SELECT 'inventory_inbound_deliveries' AS required_table
    UNION ALL SELECT 'inventory_inbound_receiving_lines'
    UNION ALL SELECT 'inventory_putaway_tasks'
    UNION ALL SELECT 'inventory_putaway_task_lines'
    UNION ALL SELECT 'inventory_putaway_allocations'
    UNION ALL SELECT 'inventory_stock_vouchers'
    UNION ALL SELECT 'inventory_stock_voucher_items'
    UNION ALL SELECT 'inventory_stock_ledger'
    UNION ALL SELECT 'inventory_stock_balances'
) required
LEFT JOIN information_schema.TABLES t
  ON t.TABLE_SCHEMA = DATABASE()
 AND t.TABLE_NAME = required.required_table
ORDER BY required_table;

SELECT required.table_name, required.required_column,
       CASE WHEN c.COLUMN_NAME IS NULL THEN 'MISSING_FOUNDATION_PATCH' ELSE 'OK' END AS status
FROM (
    SELECT 'inventory_inbound_deliveries' AS table_name, 'warehouse_id' AS required_column
    UNION ALL SELECT 'inventory_inbound_deliveries', 'receiving_location_id'
    UNION ALL SELECT 'inventory_inbound_deliveries', 'putaway_status'
    UNION ALL SELECT 'inventory_inbound_receiving_lines', 'posted_quantity'
    UNION ALL SELECT 'inventory_putaway_tasks', 'inbound_delivery_id'
) required
LEFT JOIN information_schema.COLUMNS c
  ON c.TABLE_SCHEMA = DATABASE()
 AND c.TABLE_NAME = required.table_name
 AND c.COLUMN_NAME = required.required_column
ORDER BY required.table_name, required.required_column;

SELECT
  (SELECT COUNT(*) FROM inventory_inbound_deliveries) AS inbound_headers,
  (SELECT COUNT(*) FROM inventory_inbound_receiving_lines) AS receiving_lines,
  (SELECT COUNT(*) FROM inventory_putaway_tasks) AS putaway_tasks,
  (SELECT COUNT(*) FROM inventory_putaway_allocations) AS putaway_allocations,
  (SELECT COUNT(*) FROM inventory_stock_balances) AS stock_balance_rows,
  (SELECT COALESCE(SUM(quantity_on_hand),0) FROM inventory_stock_balances WHERE status = 'active') AS on_hand,
  (SELECT COALESCE(SUM(reserved_quantity),0) FROM inventory_stock_balances WHERE status = 'active') AS reserved,
  (SELECT COALESCE(SUM(available_quantity),0) FROM inventory_stock_balances WHERE status = 'active') AS available;

SELECT w.id AS warehouse_id, w.warehouse_code, w.warehouse_name, w.branch_id,
       SUM(CASE WHEN l.status='active' AND l.is_receiving_staging=1 THEN 1 ELSE 0 END) AS receiving_staging_count,
       SUM(CASE WHEN l.status='active' AND l.is_qc_hold=1 THEN 1 ELSE 0 END) AS qc_hold_count,
       SUM(CASE WHEN l.status='active' AND l.is_quarantine=1 THEN 1 ELSE 0 END) AS quarantine_count
FROM inventory_warehouses w
LEFT JOIN inventory_warehouse_locations l
  ON l.brand_id=w.brand_id AND l.warehouse_id=w.id
WHERE w.status='active'
GROUP BY w.id
ORDER BY w.brand_id, w.branch_id, w.id;

SELECT l.id, l.location_code, l.location_name, l.branch_id AS location_branch_id,
       w.id AS warehouse_id, w.warehouse_code, w.branch_id AS warehouse_branch_id
FROM inventory_warehouse_locations l
JOIN inventory_warehouses w ON w.id=l.warehouse_id AND w.brand_id=l.brand_id
WHERE COALESCE(l.branch_id,0) <> COALESCE(w.branch_id,0)
ORDER BY l.id;
