-- Inventory workflow removal
-- Database: inventory_db only
-- Removes the retired Inwards, Outwards, putaway, gate-pass and proof-of-delivery tables.
-- Reverses the on-hand and available quantities posted by those workflow vouchers.
-- Reservation ledger rows are left untouched.
-- Does not modify Factor, ERP, HRMS, Procurement or core master tables.

USE inventory_db;

SET @schema_name = DATABASE();
SET SESSION sql_safe_updates = 0;

DROP TEMPORARY TABLE IF EXISTS tmp_wf_moves;
CREATE TEMPORARY TABLE tmp_wf_moves AS
SELECT brand_id, warehouse_id, location_id, item_id, batch_id, serial_id,
       SUM(quantity_in) AS qty_in,
       SUM(quantity_out) AS qty_out
FROM inventory_stock_ledger
WHERE reference_type IN (
    'outbound_dispatch',
    'putaway_allocation',
    'inbound_delivery',
    'inbound_quarantine',
    'inbound_receiving_exception_unit',
    'inbound_receipt'
)
GROUP BY brand_id, warehouse_id, location_id, item_id, batch_id, serial_id;

UPDATE inventory_stock_balances b
INNER JOIN tmp_wf_moves m
    ON m.brand_id = b.brand_id
   AND m.warehouse_id = b.warehouse_id
   AND IFNULL(m.location_id, 0) = IFNULL(b.location_id, 0)
   AND m.item_id = b.item_id
   AND IFNULL(m.batch_id, 0) = IFNULL(b.batch_id, 0)
   AND IFNULL(m.serial_id, 0) = IFNULL(b.serial_id, 0)
SET b.quantity_on_hand = b.quantity_on_hand - m.qty_in + m.qty_out,
    b.available_quantity = GREATEST(b.available_quantity - m.qty_in + m.qty_out, 0),
    b.updated_at = NOW();

DELETE vi
FROM inventory_stock_voucher_items vi
INNER JOIN inventory_stock_vouchers v ON v.id = vi.voucher_id
WHERE v.reference_type IN (
    'outbound_dispatch',
    'putaway_allocation',
    'inbound_delivery',
    'inbound_quarantine',
    'inbound_receiving_exception_unit',
    'inbound_receipt'
);

DELETE FROM inventory_stock_ledger
WHERE reference_type IN (
    'outbound_dispatch',
    'putaway_allocation',
    'inbound_delivery',
    'inbound_quarantine',
    'inbound_receiving_exception_unit',
    'inbound_receipt'
);

DELETE FROM inventory_stock_vouchers
WHERE reference_type IN (
    'outbound_dispatch',
    'putaway_allocation',
    'inbound_delivery',
    'inbound_quarantine',
    'inbound_receiving_exception_unit',
    'inbound_receipt'
);

DROP TEMPORARY TABLE IF EXISTS tmp_wf_moves;

UPDATE inventory_handling_units
SET inbound_delivery_id = NULL,
    receipt_event_id = NULL,
    receipt_event_line_id = NULL,
    status = IF(status IN ('released_to_putaway', 'putaway_completed'), 'created', status);

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS
    inventory_putaway_received_unit_links,
    inventory_putaway_allocations,
    inventory_putaway_task_lines,
    inventory_putaway_tasks,
    inventory_inbound_receipt_lot_links,
    inventory_inbound_receipt_line_details,
    inventory_inbound_receipt_event_lines,
    inventory_inbound_receipt_events,
    inventory_inbound_received_units,
    inventory_inbound_receiving_lines,
    inventory_inbound_delivery_items,
    inventory_inbound_deliveries,
    inventory_outbound_return_allocations,
    inventory_outbound_return_lines,
    inventory_outbound_returns,
    inventory_outbound_package_items,
    inventory_outbound_packages,
    inventory_outbound_execution_allocations,
    inventory_outbound_reservation_allocations,
    inventory_outbound_exceptions,
    inventory_outbound_events,
    inventory_outbound_line_context,
    inventory_outbound_dispatch_context,
    inventory_outbound_dispatch_lines,
    inventory_outbound_dispatches,
    inventory_outbound_release_lines,
    inventory_outbound_releases,
    inventory_outbound_demand_lines,
    inventory_outbound_demands,
    inventory_outbound_purpose_settings,
    inventory_outbound_destinations,
    inventory_wms_dispatch_attempts,
    inventory_wms_request_line_checks,
    inventory_wms_stage_events,
    inventory_workflow_stages,
    inventory_delivery_proofs,
    inventory_gate_passes;

SET FOREIGN_KEY_CHECKS = 1;

DELETE FROM inventory_schema_migrations
WHERE migration_key IN (
    '20260801_inventory_inbound_receiving_phase4a_v1',
    '20260801_inventory_inbound_routing_v1',
    '20260801_inventory_outbound_workflow_correction_v1',
    '20260801_inventory_receipt_internal_lot_fix_v1',
    '20260805_inventory_core_serial_putaway_v1',
    '20260806_inventory_core_workflow_alters_v1',
    '20260806_inventory_core_workflow_execution_returns_v1'
);

DROP TEMPORARY TABLE IF EXISTS tmp_wf_moves;

-- Validation
SELECT 'retired_tables_remaining' AS check_name, COUNT(*) AS result_count
FROM information_schema.tables
WHERE table_schema = 'inventory_db'
  AND table_name IN (
    'inventory_inbound_deliveries','inventory_outbound_dispatches','inventory_putaway_tasks',
    'inventory_workflow_stages','inventory_gate_passes','inventory_delivery_proofs',
    'inventory_wms_stage_events'
  );

SELECT 'workflow_ledger_rows' AS check_name, COUNT(*) AS result_count
FROM inventory_stock_ledger
WHERE reference_type IN (
    'outbound_dispatch','putaway_allocation','inbound_delivery','inbound_quarantine',
    'inbound_receiving_exception_unit','inbound_receipt'
);

SELECT 'core_tables_present' AS check_name, COUNT(*) AS result_count
FROM information_schema.tables
WHERE table_schema = 'inventory_db'
  AND table_name IN (
    'inventory_items','inventory_warehouses','inventory_warehouse_locations',
    'inventory_stock_balances','inventory_stock_ledger','inventory_stock_vouchers',
    'inventory_handling_units','inventory_reservations'
  );

SELECT 'negative_on_hand' AS check_name, COUNT(*) AS result_count
FROM inventory_stock_balances
WHERE quantity_on_hand < 0 OR available_quantity < 0;
