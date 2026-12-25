-- Inventory Inbound Expected Lines and Putaway Corrections v1 verification.

SELECT expected.required_table,
       CASE WHEN t.TABLE_NAME IS NULL THEN 'MISSING' ELSE 'OK' END AS status
FROM (
    SELECT 'inventory_inbound_delivery_items' AS required_table
    UNION ALL SELECT 'inventory_inbound_receipt_events'
    UNION ALL SELECT 'inventory_inbound_receipt_event_lines'
) expected
LEFT JOIN information_schema.TABLES t
  ON t.TABLE_SCHEMA=DATABASE()
 AND t.TABLE_NAME=expected.required_table
ORDER BY expected.required_table;

SELECT expected.table_name, expected.column_name,
       CASE WHEN c.COLUMN_NAME IS NULL THEN 'MISSING' ELSE 'OK' END AS status,
       c.COLUMN_TYPE, c.IS_NULLABLE, c.COLUMN_DEFAULT
FROM (
    SELECT 'inventory_inbound_deliveries' AS table_name, 'assignment_status' AS column_name
    UNION ALL SELECT 'inventory_inbound_deliveries', 'source_delivery_key'
    UNION ALL SELECT 'inventory_inbound_deliveries', 'source_reference_no'
    UNION ALL SELECT 'inventory_inbound_deliveries', 'manual_receipt_reason'
    UNION ALL SELECT 'inventory_inbound_deliveries', 'remarks'
    UNION ALL SELECT 'inventory_inbound_deliveries', 'row_version'
    UNION ALL SELECT 'inventory_inbound_receiving_lines', 'inbound_delivery_item_id'
    UNION ALL SELECT 'inventory_inbound_receiving_lines', 'source_line_id'
    UNION ALL SELECT 'inventory_inbound_receiving_lines', 'uom_id'
    UNION ALL SELECT 'inventory_inbound_receiving_lines', 'unit_cost'
    UNION ALL SELECT 'inventory_inbound_receiving_lines', 'exception_posted_quantity'
    UNION ALL SELECT 'inventory_inbound_receiving_lines', 'quarantine_location_id'
    UNION ALL SELECT 'inventory_inbound_receiving_lines', 'row_version'
    UNION ALL SELECT 'inventory_putaway_tasks', 'wave_no'
) expected
LEFT JOIN information_schema.COLUMNS c
  ON c.TABLE_SCHEMA=DATABASE()
 AND c.TABLE_NAME=expected.table_name
 AND c.COLUMN_NAME=expected.column_name
ORDER BY expected.table_name, expected.column_name;

SELECT expected.table_name, expected.index_name,
       CASE WHEN s.INDEX_NAME IS NULL THEN 'MISSING' ELSE 'OK' END AS status,
       GROUP_CONCAT(s.COLUMN_NAME ORDER BY s.SEQ_IN_INDEX) AS columns_in_index
FROM (
    SELECT 'inventory_inbound_receiving_lines' AS table_name, 'uq_inv_inbound_receiving_expected' AS index_name
    UNION ALL SELECT 'inventory_inbound_receiving_lines', 'idx_inv_receiving_source_line'
    UNION ALL SELECT 'inventory_inbound_receiving_lines', 'idx_inv_receiving_post_state'
    UNION ALL SELECT 'inventory_putaway_tasks', 'uq_inv_putaway_task_wave'
    UNION ALL SELECT 'inventory_inbound_deliveries', 'idx_inv_inbound_assignment'
    UNION ALL SELECT 'inventory_inbound_deliveries', 'idx_inv_inbound_source_delivery'
) expected
LEFT JOIN information_schema.STATISTICS s
  ON s.TABLE_SCHEMA=DATABASE()
 AND s.TABLE_NAME=expected.table_name
 AND s.INDEX_NAME=expected.index_name
GROUP BY expected.table_name, expected.index_name,
         CASE WHEN s.INDEX_NAME IS NULL THEN 'MISSING' ELSE 'OK' END
ORDER BY expected.table_name, expected.index_name;

SELECT
  (SELECT COUNT(*) FROM inventory_inbound_deliveries) AS inbound_headers,
  (SELECT COUNT(*) FROM inventory_inbound_delivery_items) AS expected_lines,
  (SELECT COUNT(*) FROM inventory_inbound_receipt_events) AS receipt_waves,
  (SELECT COUNT(*) FROM inventory_inbound_receipt_event_lines) AS receipt_wave_lines,
  (SELECT COUNT(*) FROM inventory_inbound_receiving_lines) AS receiving_lines,
  (SELECT COUNT(*) FROM inventory_putaway_tasks) AS putaway_tasks,
  (SELECT COUNT(*) FROM inventory_putaway_allocations) AS putaway_allocations;

SELECT id, delivery_no, source_module, reference_type, reference_id,
       branch_id, warehouse_id, receiving_location_id, assignment_status,
       inbound_status, putaway_status
FROM inventory_inbound_deliveries
WHERE (assignment_status = 'assigned' AND (COALESCE(warehouse_id,0)=0 OR COALESCE(receiving_location_id,0)=0))
   OR (assignment_status = 'pending' AND COALESCE(warehouse_id,0)>0 AND COALESCE(receiving_location_id,0)>0);

SELECT rl.id, rl.inbound_delivery_id, rl.item_id
FROM inventory_inbound_receiving_lines rl
LEFT JOIN inventory_inbound_delivery_items el
  ON el.id=rl.inbound_delivery_item_id AND el.brand_id=rl.brand_id
WHERE rl.inbound_delivery_item_id IS NOT NULL AND el.id IS NULL;

SELECT t.brand_id, t.inbound_delivery_id, t.wave_no, COUNT(*) AS duplicate_count
FROM inventory_putaway_tasks t
GROUP BY t.brand_id, t.inbound_delivery_id, t.wave_no
HAVING COUNT(*) > 1;

SELECT e.brand_id, e.inbound_delivery_id, e.wave_no, COUNT(*) AS duplicate_count
FROM inventory_inbound_receipt_events e
GROUP BY e.brand_id, e.inbound_delivery_id, e.wave_no
HAVING COUNT(*) > 1;

SELECT l.id, l.receipt_event_id, l.inbound_delivery_item_id
FROM inventory_inbound_receipt_event_lines l
LEFT JOIN inventory_inbound_receipt_events e
  ON e.id=l.receipt_event_id AND e.brand_id=l.brand_id
LEFT JOIN inventory_inbound_delivery_items el
  ON el.id=l.inbound_delivery_item_id AND el.brand_id=l.brand_id
WHERE e.id IS NULL OR el.id IS NULL;
