-- Inventory Warehouse Location and Putaway Foundation v1 verification.

SELECT table_name
FROM information_schema.tables
WHERE table_schema = DATABASE()
  AND table_name IN (
      'inventory_item_storage_profiles',
      'inventory_putaway_tasks',
      'inventory_putaway_task_lines',
      'inventory_putaway_allocations'
  )
ORDER BY table_name;

SELECT table_name, column_name, column_type, is_nullable
FROM information_schema.columns
WHERE table_schema = DATABASE()
  AND (
      (table_name = 'inventory_inbound_deliveries' AND column_name IN ('warehouse_id', 'receiving_location_id', 'putaway_status'))
      OR (table_name = 'inventory_warehouse_locations' AND column_name IN (
          'location_type', 'is_stock_holding', 'is_receiving_staging', 'is_qc_hold', 'is_quarantine',
          'is_pickable', 'is_putaway_enabled', 'capacity_type', 'capacity_quantity', 'capacity_weight',
          'capacity_volume', 'capacity_area', 'capacity_pallets', 'secure_storage', 'cold_storage', 'hazardous_storage'
      ))
  )
ORDER BY table_name, ordinal_position;

SELECT 'invalid_inbound_assignment' AS check_name, d.id, d.delivery_no
FROM inventory_inbound_deliveries d
LEFT JOIN inventory_warehouses w
  ON w.id = d.warehouse_id
 AND w.brand_id = d.brand_id
 AND COALESCE(w.branch_id, 0) = COALESCE(d.branch_id, 0)
LEFT JOIN inventory_warehouse_locations l
  ON l.id = d.receiving_location_id
 AND l.brand_id = d.brand_id
 AND l.warehouse_id = d.warehouse_id
 AND COALESCE(l.branch_id, 0) = COALESCE(d.branch_id, 0)
WHERE d.warehouse_id IS NOT NULL
  AND (w.id IS NULL OR l.id IS NULL OR l.status <> 'active' OR l.is_receiving_staging <> 1);

SELECT 'putaway_voucher_ledger_balance_reconciliation' AS check_name,
       a.id AS allocation_id,
       a.confirmed_quantity,
       COALESCE(vi.quantity, 0) AS voucher_quantity,
       COALESCE(sl.quantity_in, 0) AS ledger_quantity,
       sb.quantity_on_hand,
       vi.to_location_id AS voucher_location_id,
       sl.location_id AS ledger_location_id,
       sb.location_id AS balance_location_id
FROM inventory_putaway_allocations a
LEFT JOIN inventory_stock_voucher_items vi ON vi.id = a.stock_voucher_item_id
LEFT JOIN inventory_stock_ledger sl ON sl.id = a.stock_ledger_id
LEFT JOIN inventory_stock_balances sb
  ON sb.brand_id = a.brand_id
 AND sb.warehouse_id = (SELECT warehouse_id FROM inventory_putaway_tasks WHERE id = a.putaway_task_id)
 AND sb.location_id = a.target_location_id
 AND sb.item_id = a.item_id
 AND sb.status = 'active'
WHERE a.status = 'completed'
  AND (
      vi.id IS NULL
      OR sl.id IS NULL
      OR ABS(a.confirmed_quantity - vi.quantity) > 0.0001
      OR ABS(a.confirmed_quantity - sl.quantity_in) > 0.0001
      OR vi.to_location_id <> a.target_location_id
      OR sl.location_id <> a.target_location_id
      OR sb.location_id <> a.target_location_id
  );
