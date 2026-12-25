-- =============================================================================
-- DATA_RECONCILIATION.sql — post-scenario integrity checks
-- Marker filter: E2E-INV-20260729 (where applicable)
-- =============================================================================

SELECT '=== BALANCE vs LEDGER (on_hand) ===' AS section;
SELECT b.brand_id, b.item_id, i.item_code, b.warehouse_id, b.location_id,
       b.quantity_on_hand AS balance_on_hand,
       COALESCE(SUM(l.quantity_in - l.quantity_out), 0) AS ledger_net,
       (b.quantity_on_hand - COALESCE(SUM(l.quantity_in - l.quantity_out), 0)) AS delta
FROM inventory_db.inventory_stock_balances b
LEFT JOIN inventory_db.inventory_items i ON i.id = b.item_id AND i.brand_id = b.brand_id
LEFT JOIN inventory_db.inventory_stock_ledger l
  ON l.brand_id = b.brand_id AND l.item_id = b.item_id
 AND l.warehouse_id = b.warehouse_id
 AND (l.location_id <=> b.location_id)
WHERE b.brand_id = 1
GROUP BY b.id
HAVING ABS(delta) > 0.0001
ORDER BY ABS(delta) DESC
LIMIT 50;

-- NOTE: If ledger column names differ (qty / movement_qty), adjust before relying on results.
SHOW COLUMNS FROM inventory_db.inventory_stock_ledger;

SELECT '=== NEGATIVE AVAILABLE ===' AS section;
SELECT b.*, i.item_code
FROM inventory_db.inventory_stock_balances b
JOIN inventory_db.inventory_items i ON i.id = b.item_id AND i.brand_id = b.brand_id
WHERE b.available_quantity < -0.0001 OR b.quantity_on_hand < -0.0001;

SELECT '=== RESERVATION HEADER vs LINES ===' AS section;
SELECT r.id, r.reservation_no, r.reservation_status, r.brand_id,
       (SELECT COALESCE(SUM(ri.reserved_qty),0) FROM inventory_db.inventory_reservation_items ri WHERE ri.reservation_id = r.id) AS line_reserved
FROM inventory_db.inventory_reservations r
WHERE r.brand_id = 1
ORDER BY r.id DESC
LIMIT 40;

SELECT '=== OPEN RESERVATIONS WITH ZERO LINES ===' AS section;
SELECT r.id, r.reservation_no, r.reservation_status
FROM inventory_db.inventory_reservations r
LEFT JOIN inventory_db.inventory_reservation_items ri ON ri.reservation_id = r.id
WHERE r.brand_id = 1 AND r.reservation_status IN ('active','partially_consumed')
GROUP BY r.id
HAVING COUNT(ri.id) = 0;

SELECT '=== INBOUND ACCEPTED vs STOCK-IN VOUCHERS ===' AS section;
SELECT d.id, d.delivery_no, d.inbound_status,
       (SELECT COALESCE(SUM(rl.accepted_qty),0) FROM inventory_db.inventory_inbound_receiving_lines rl WHERE rl.inbound_delivery_id = d.id) AS accepted_sum,
       (SELECT COALESCE(SUM(vi.quantity),0)
          FROM inventory_db.inventory_stock_vouchers v
          JOIN inventory_db.inventory_stock_voucher_items vi ON vi.voucher_id = v.id
         WHERE v.reference_type = 'inbound_delivery' AND v.reference_id = d.id AND v.voucher_type = 'stock_in') AS stock_in_sum
FROM inventory_db.inventory_inbound_deliveries d
WHERE d.brand_id = 1
ORDER BY d.id DESC
LIMIT 30;

SELECT '=== QUARANTINE vs DAMAGED+REJECTED ===' AS section;
SELECT d.delivery_no,
       (SELECT COALESCE(SUM(rl.damaged_qty + rl.rejected_qty),0) FROM inventory_db.inventory_inbound_receiving_lines rl WHERE rl.inbound_delivery_id = d.id) AS exception_qty,
       (SELECT COALESCE(SUM(vi.quantity),0)
          FROM inventory_db.inventory_stock_vouchers v
          JOIN inventory_db.inventory_stock_voucher_items vi ON vi.voucher_id = v.id
         WHERE v.reference_type = 'inbound_quarantine' AND v.reference_id = d.id) AS quarantine_in_qty
FROM inventory_db.inventory_inbound_deliveries d
WHERE d.brand_id = 1
ORDER BY d.id DESC
LIMIT 30;

SELECT '=== OUTBOUND DISPATCHED vs STOCK-OUT ===' AS section;
SELECT d.id, d.dispatch_no, d.workflow_stage, d.dispatch_status,
       (SELECT COALESCE(SUM(l.dispatched_qty),0) FROM inventory_db.inventory_outbound_dispatch_lines l WHERE l.dispatch_id = d.id) AS line_dispatched,
       (SELECT COALESCE(SUM(vi.quantity),0)
          FROM inventory_db.inventory_stock_vouchers v
          JOIN inventory_db.inventory_stock_voucher_items vi ON vi.voucher_id = v.id
         WHERE v.reference_type IN ('outbound_dispatch','outbound') AND v.reference_id = d.id AND v.voucher_type = 'stock_out') AS stock_out_sum
FROM inventory_db.inventory_outbound_dispatches d
WHERE d.brand_id = 1
ORDER BY d.id DESC
LIMIT 20;

SELECT '=== REQUEST FULFILMENT OVERFLOW ===' AS section;
SELECT ri.id, r.request_no, ri.item_code, ri.requested_qty, ri.approved_qty, ri.issued_qty, ri.fulfilled_qty
FROM erp_db.erp_request_items ri
JOIN erp_db.erp_requests r ON r.id = ri.request_id
WHERE r.brand_id = 1
  AND (
    COALESCE(ri.fulfilled_qty,0) > COALESCE(ri.approved_qty, ri.requested_qty) + 0.0001
    OR COALESCE(ri.issued_qty,0) > COALESCE(ri.approved_qty, ri.requested_qty) + 0.0001
  )
LIMIT 50;

SELECT '=== APPROVED BOM USED BY SUPPLY PLANS ===' AS section;
SELECT pl.id, pl.erp_request_id, pl.item_id, pl.bom_id, pl.bom_version_id, pl.bom_status, pl.fulfillment_route,
       v.status AS version_status
FROM inventory_db.inventory_request_supply_plan_lines pl
LEFT JOIN inventory_db.inventory_bom_versions v ON v.id = pl.bom_version_id
WHERE pl.brand_id = 1 AND pl.bom_version_id IS NOT NULL
ORDER BY pl.id DESC
LIMIT 40;

SELECT '=== DUPLICATE MIR IDEMPOTENCY KEYS ===' AS section;
SELECT idempotency_key, COUNT(*) c
FROM erp_db.erp_module_integration_requests
WHERE idempotency_key IS NOT NULL AND idempotency_key <> ''
GROUP BY idempotency_key
HAVING c > 1
LIMIT 50;
