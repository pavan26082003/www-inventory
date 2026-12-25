-- Read-only verification for Inventory Inbound Expected Lines and Putaway Corrections v1
SELECT TABLE_NAME
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN (
    'inventory_inbound_delivery_items',
    'inventory_inbound_receipt_events',
    'inventory_inbound_receipt_event_lines',
    'inventory_inbound_deliveries',
    'inventory_inbound_receiving_lines',
    'inventory_putaway_tasks'
  )
ORDER BY TABLE_NAME;

SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND (
       (TABLE_NAME = 'inventory_inbound_deliveries' AND COLUMN_NAME IN ('assignment_status','source_delivery_key','source_reference_no','manual_receipt_reason','remarks','row_version'))
    OR (TABLE_NAME = 'inventory_inbound_receiving_lines' AND COLUMN_NAME IN ('inbound_delivery_item_id','source_line_id','uom_id','unit_cost','exception_posted_quantity','quarantine_location_id','row_version'))
    OR (TABLE_NAME = 'inventory_putaway_tasks' AND COLUMN_NAME = 'wave_no')
  )
ORDER BY TABLE_NAME, ORDINAL_POSITION;

SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS columns_in_index
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('inventory_inbound_delivery_items','inventory_inbound_receipt_events','inventory_inbound_receipt_event_lines','inventory_inbound_receiving_lines','inventory_putaway_tasks')
GROUP BY TABLE_NAME, INDEX_NAME, NON_UNIQUE
ORDER BY TABLE_NAME, INDEX_NAME;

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
  ON el.id = rl.inbound_delivery_item_id AND el.brand_id = rl.brand_id
WHERE rl.inbound_delivery_item_id IS NOT NULL AND el.id IS NULL;

SELECT t.inbound_delivery_id, t.wave_no, COUNT(*) AS duplicate_count
FROM inventory_putaway_tasks t
GROUP BY t.brand_id, t.inbound_delivery_id, t.wave_no
HAVING COUNT(*) > 1;


SELECT e.inbound_delivery_id, e.wave_no, COUNT(*) AS duplicate_count
FROM inventory_inbound_receipt_events e
GROUP BY e.brand_id, e.inbound_delivery_id, e.wave_no
HAVING COUNT(*) > 1;

SELECT l.id, l.receipt_event_id, l.inbound_delivery_item_id
FROM inventory_inbound_receipt_event_lines l
LEFT JOIN inventory_inbound_receipt_events e ON e.id = l.receipt_event_id AND e.brand_id = l.brand_id
LEFT JOIN inventory_inbound_delivery_items el ON el.id = l.inbound_delivery_item_id AND el.brand_id = l.brand_id
WHERE e.id IS NULL OR el.id IS NULL;

SELECT rl.id, rl.inbound_delivery_item_id,
       rl.received_qty AS aggregate_received,
       COALESCE(SUM(rel.received_quantity),0) AS event_received,
       rl.accepted_qty AS aggregate_accepted,
       COALESCE(SUM(rel.accepted_quantity),0) AS event_accepted,
       rl.damaged_qty AS aggregate_damaged,
       COALESCE(SUM(rel.damaged_quantity),0) AS event_damaged,
       rl.rejected_qty AS aggregate_rejected,
       COALESCE(SUM(rel.rejected_quantity),0) AS event_rejected
FROM inventory_inbound_receiving_lines rl
LEFT JOIN inventory_inbound_receipt_event_lines rel
  ON rel.brand_id = rl.brand_id
 AND rel.inbound_delivery_id = rl.inbound_delivery_id
 AND rel.inbound_delivery_item_id = rl.inbound_delivery_item_id
GROUP BY rl.id
HAVING ABS(aggregate_received-event_received) > 0.0001
    OR ABS(aggregate_accepted-event_accepted) > 0.0001
    OR ABS(aggregate_damaged-event_damaged) > 0.0001
    OR ABS(aggregate_rejected-event_rejected) > 0.0001;
