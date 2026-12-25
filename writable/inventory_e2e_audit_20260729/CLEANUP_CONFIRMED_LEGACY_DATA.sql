-- =============================================================================
-- CLEANUP_CONFIRMED_LEGACY_DATA.sql
-- Batch: E2E-INV-20260729
-- STATUS: NOT EXECUTED by audit agent. Run ONLY after:
--   1) Full mysqldump of inventory_db, erp_db, procurement_db, finance_db
--   2) CLEANUP_DRY_RUN.sql reviewed and IDs confirmed
-- SCOPE: Confirmed phase-1 automation artifacts dated 2026-07-16 ONLY.
-- DOES NOT: drop tables, delete brands/users/branches/permissions, delete
--           ambiguous Smart Plug balances, delete draft BOM header.
-- ROLLBACK: restore from mysqldump taken immediately before this script.
-- =============================================================================

-- PRECHECK
SELECT COUNT(*) AS phase1_inbounds_to_delete
FROM inventory_db.inventory_inbound_deliveries
WHERE delivery_no LIKE 'INB-20260716-%';

START TRANSACTION;

-- 1) Voucher lines for vouchers linked to phase1 inbounds
DELETE vi FROM inventory_db.inventory_stock_voucher_items vi
INNER JOIN inventory_db.inventory_stock_vouchers v ON v.id = vi.voucher_id
INNER JOIN inventory_db.inventory_inbound_deliveries d
  ON d.id = v.reference_id
 AND v.reference_type IN ('inbound_delivery','inbound_quarantine','purchase_return')
WHERE d.delivery_no LIKE 'INB-20260716-%';
SELECT ROW_COUNT() AS deleted_voucher_items;

-- 2) Ledger rows for those vouchers (if ledger stores voucher_id — adjust if column differs)
-- Inspected pattern: many ledgers reference voucher_id. Safe delete by voucher join.
DELETE l FROM inventory_db.inventory_stock_ledger l
INNER JOIN inventory_db.inventory_stock_vouchers v ON v.id = l.voucher_id
INNER JOIN inventory_db.inventory_inbound_deliveries d
  ON d.id = v.reference_id
 AND v.reference_type IN ('inbound_delivery','inbound_quarantine','purchase_return')
WHERE d.delivery_no LIKE 'INB-20260716-%';
SELECT ROW_COUNT() AS deleted_ledger_rows;

-- 3) Vouchers
DELETE v FROM inventory_db.inventory_stock_vouchers v
INNER JOIN inventory_db.inventory_inbound_deliveries d
  ON d.id = v.reference_id
 AND v.reference_type IN ('inbound_delivery','inbound_quarantine','purchase_return')
WHERE d.delivery_no LIKE 'INB-20260716-%';
SELECT ROW_COUNT() AS deleted_vouchers;

-- 4) Receiving lines
DELETE rl FROM inventory_db.inventory_inbound_receiving_lines rl
INNER JOIN inventory_db.inventory_inbound_deliveries d ON d.id = rl.inbound_delivery_id
WHERE d.delivery_no LIKE 'INB-20260716-%';
SELECT ROW_COUNT() AS deleted_receiving_lines;

-- 5) Gate passes tied to those inbounds (if reference_type supports it)
DELETE g FROM inventory_db.inventory_gate_passes g
INNER JOIN inventory_db.inventory_inbound_deliveries d
  ON g.reference_id = d.id AND g.reference_type = 'inbound_delivery'
WHERE d.delivery_no LIKE 'INB-20260716-%';
SELECT ROW_COUNT() AS deleted_gate_passes;

-- 6) Inbound headers
DELETE FROM inventory_db.inventory_inbound_deliveries
WHERE delivery_no LIKE 'INB-20260716-%';
SELECT ROW_COUNT() AS deleted_inbounds;

-- 7) Optional: MIR rows created that day for inventory/procurement phase1 keys
-- CONFIRM IDs from dry-run before uncommenting.
/*
DELETE FROM erp_db.erp_module_integration_requests
WHERE created_at >= '2026-07-16 00:00:00'
  AND created_at < '2026-07-17 00:00:00'
  AND request_key IN (
    'procurement.purchase_order.vendor_accepted',
    'inventory.purchase_order.receipt_updated',
    'inventory.replacement.received'
  );
SELECT ROW_COUNT() AS deleted_mir_rows;
*/

-- 8) Optional: procurement PRNs created that day — CONFIRM no production use
/*
DELETE i FROM procurement_db.proc_pm_purchase_return_items i
INNER JOIN procurement_db.proc_pm_purchase_returns r ON r.id = i.return_id
WHERE r.created_at >= '2026-07-16 00:00:00' AND r.created_at < '2026-07-17 00:00:00';

DELETE FROM procurement_db.proc_pm_purchase_returns
WHERE created_at >= '2026-07-16 00:00:00' AND created_at < '2026-07-17 00:00:00';
SELECT ROW_COUNT() AS deleted_prns;
*/

-- STOP: review ROW_COUNT outputs. Then either:
--   COMMIT;
-- or
--   ROLLBACK;

ROLLBACK; -- default safe ending; change to COMMIT only after review
