-- Read-only precheck for Inventory Inbound Expected Lines and Putaway Corrections v1.
-- Target: current inventory_db, MySQL 8.

SELECT DATABASE() AS current_database, VERSION() AS mysql_version, NOW() AS checked_at;

SELECT TABLE_NAME
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN (
    'inventory_inbound_deliveries',
    'inventory_inbound_receiving_lines',
    'inventory_putaway_tasks',
    'inventory_putaway_task_lines',
    'inventory_putaway_allocations',
    'inventory_stock_vouchers',
    'inventory_stock_voucher_items',
    'inventory_stock_ledger',
    'inventory_stock_balances'
  )
ORDER BY TABLE_NAME;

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
