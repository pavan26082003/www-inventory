-- =============================================================================
-- CLEANUP_DRY_RUN.sql
-- Batch context: E2E-INV-20260729 audit
-- PURPOSE: SELECT-only candidate report for obsolete demo / phase-1 test data
-- DO NOT DELETE anything with this script.
-- Databases: inventory_db, erp_db, procurement_db, finance_db
-- =============================================================================

SELECT '=== PHASE1 INBOUND DELIVERIES (2026-07-16 integration tests) ===' AS section;
SELECT id, brand_id, delivery_no, inbound_status, reference_type, reference_id, created_at,
       'phase1_automation_test' AS why_obsolete,
       'SAFE_IF_CONFIRMED' AS deletion_safety
FROM inventory_db.inventory_inbound_deliveries
WHERE delivery_no LIKE 'INB-20260716-%'
ORDER BY id;

SELECT '=== RECEIVING LINES FOR PHASE1 INBOUNDS ===' AS section;
SELECT rl.id, rl.inbound_delivery_id, rl.item_id, rl.item_code, rl.accepted_qty, rl.damaged_qty, rl.rejected_qty,
       d.delivery_no
FROM inventory_db.inventory_inbound_receiving_lines rl
INNER JOIN inventory_db.inventory_inbound_deliveries d ON d.id = rl.inbound_delivery_id
WHERE d.delivery_no LIKE 'INB-20260716-%'
ORDER BY rl.id;

SELECT '=== STOCK VOUCHERS LINKED TO PHASE1 INBOUNDS ===' AS section;
SELECT v.id, v.voucher_no, v.voucher_type, v.reference_type, v.reference_id, v.created_at, d.delivery_no
FROM inventory_db.inventory_stock_vouchers v
INNER JOIN inventory_db.inventory_inbound_deliveries d
  ON d.id = v.reference_id
 AND v.reference_type IN ('inbound_delivery','inbound_quarantine','purchase_return')
WHERE d.delivery_no LIKE 'INB-20260716-%'
ORDER BY v.id;

SELECT '=== PROCUREMENT PRN MOCKS FROM PHASE1 LOG (return_id 108-133 range — VERIFY) ===' AS section;
SELECT id, return_no, brand_id, po_id, return_status, prn_status, replacement_status,
       financial_settlement_status, created_at,
       'phase1_mock_prn_candidate' AS why_obsolete,
       'CONFIRM_BEFORE_DELETE' AS deletion_safety
FROM procurement_db.proc_pm_purchase_returns
WHERE created_at >= '2026-07-16 00:00:00' AND created_at < '2026-07-17 00:00:00'
ORDER BY id;

SELECT '=== MIR ROWS ON 2026-07-16 ===' AS section;
SELECT id, source_module, target_module, request_key, reference_type, reference_id,
       request_status, idempotency_key, created_at,
       'phase1_mir_candidate' AS why_obsolete,
       'CONFIRM_BEFORE_DELETE' AS deletion_safety
FROM erp_db.erp_module_integration_requests
WHERE created_at >= '2026-07-16 00:00:00' AND created_at < '2026-07-17 00:00:00'
ORDER BY id;

SELECT '=== DRAFT BOM (FG-MOTOR) — NOT FOR DELETE; FLAG FOR FIX ===' AS section;
SELECT b.id, b.bom_code, b.output_item_id, b.current_approved_version_id, b.status,
       v.id AS version_id, v.status AS version_status,
       'incomplete_demo_bom_keep_and_fix' AS note,
       'DO_NOT_DELETE' AS deletion_safety
FROM inventory_db.inventory_boms b
LEFT JOIN inventory_db.inventory_bom_versions v ON v.bom_id = b.id
WHERE b.bom_code = 'BOM-FG-MOTOR-001';

SELECT '=== AMBIGUOUS HIGH BALANCES (Smart Plug) — DO NOT AUTO-DELETE ===' AS section;
SELECT b.id, i.item_code, i.item_name, b.warehouse_id, b.location_id,
       b.quantity_on_hand, b.reserved_quantity, b.available_quantity,
       'possible_repeated_test_stock_in' AS why_flagged,
       'LEAVE_UNTOUCHED' AS deletion_safety
FROM inventory_db.inventory_stock_balances b
INNER JOIN inventory_db.inventory_items i ON i.id = b.item_id AND i.brand_id = b.brand_id
WHERE i.item_code IN ('ITM-00001','ITM-00002','ITM-00003','ITM-00004','ITM-00005')
  AND b.quantity_on_hand > 100
ORDER BY i.item_code, b.id;

SELECT '=== PRESERVE FOREVER (sanity counts) ===' AS section;
SELECT 'erp_users' AS entity, COUNT(*) AS c FROM erp_db.erp_users
UNION ALL SELECT 'erp_brands', COUNT(*) FROM erp_db.erp_brands
UNION ALL SELECT 'erp_branches', COUNT(*) FROM erp_db.erp_branches
UNION ALL SELECT 'inventory_items_non_e2e', COUNT(*) FROM inventory_db.inventory_items
  WHERE item_code NOT LIKE 'E2E-%';

SELECT '=== EXISTING E2E MARKER ROWS (if any) ===' AS section;
SELECT id, item_code, item_name, brand_id FROM inventory_db.inventory_items
WHERE item_code LIKE 'E2E-%' OR item_name LIKE '%E2E-INV-20260729%';
