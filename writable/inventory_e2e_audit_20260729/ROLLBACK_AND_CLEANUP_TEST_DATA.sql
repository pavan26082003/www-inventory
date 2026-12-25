-- =============================================================================
-- ROLLBACK_AND_CLEANUP_TEST_DATA.sql
-- Removes ONLY records tagged with E2E-INV-20260729
-- Safe after E2E seed/scenarios. Does NOT touch phase1 2026-07-16 data
-- (use CLEANUP_CONFIRMED_LEGACY_DATA.sql for that).
-- =============================================================================

-- Identify seed items
SELECT id, item_code, item_name FROM inventory_db.inventory_items
WHERE item_code LIKE 'E2E-%' OR item_name LIKE '%E2E-INV-20260729%';

START TRANSACTION;

-- Child operational data referencing E2E items / requests
-- 1) Supply plan components/lines/plans for E2E requests
DELETE c FROM inventory_db.inventory_request_supply_components c
INNER JOIN inventory_db.inventory_request_supply_plans p ON p.id = c.supply_plan_id
INNER JOIN erp_db.erp_requests r ON r.id = p.erp_request_id
WHERE r.request_title LIKE '%E2E-INV-20260729%' OR r.request_no LIKE 'E2E-%';

DELETE l FROM inventory_db.inventory_request_supply_plan_lines l
INNER JOIN inventory_db.inventory_request_supply_plans p ON p.id = l.supply_plan_id
INNER JOIN erp_db.erp_requests r ON r.id = p.erp_request_id
WHERE r.request_title LIKE '%E2E-INV-20260729%' OR r.request_no LIKE 'E2E-%';

DELETE p FROM inventory_db.inventory_request_supply_plans p
INNER JOIN erp_db.erp_requests r ON r.id = p.erp_request_id
WHERE r.request_title LIKE '%E2E-INV-20260729%' OR r.request_no LIKE 'E2E-%';

-- 2) Reservations for E2E requests
DELETE ri FROM inventory_db.inventory_reservation_items ri
INNER JOIN inventory_db.inventory_reservations r ON r.id = ri.reservation_id
WHERE r.reference_type IN ('erp_request','internal_request')
  AND r.reference_id IN (
    SELECT id FROM erp_db.erp_requests WHERE request_title LIKE '%E2E-INV-20260729%' OR request_no LIKE 'E2E-%'
  );
DELETE FROM inventory_db.inventory_reservations
WHERE reference_type IN ('erp_request','internal_request')
  AND reference_id IN (
    SELECT id FROM erp_db.erp_requests WHERE request_title LIKE '%E2E-INV-20260729%' OR request_no LIKE 'E2E-%'
  );

-- 3) Outbound for E2E requests (lines then headers — expand if packages/exceptions exist)
DELETE l FROM inventory_db.inventory_outbound_dispatch_lines l
INNER JOIN inventory_db.inventory_outbound_dispatches d ON d.id = l.dispatch_id
WHERE d.reference_id IN (
  SELECT id FROM erp_db.erp_requests WHERE request_title LIKE '%E2E-INV-20260729%' OR request_no LIKE 'E2E-%'
);

DELETE FROM inventory_db.inventory_outbound_dispatches
WHERE reference_id IN (
  SELECT id FROM erp_db.erp_requests WHERE request_title LIKE '%E2E-INV-20260729%' OR request_no LIKE 'E2E-%'
);

-- 4) ERP request children
DELETE e FROM erp_db.erp_request_events e
INNER JOIN erp_db.erp_requests r ON r.id = e.request_id
WHERE r.request_title LIKE '%E2E-INV-20260729%' OR r.request_no LIKE 'E2E-%';

DELETE i FROM erp_db.erp_request_items i
INNER JOIN erp_db.erp_requests r ON r.id = i.request_id
WHERE r.request_title LIKE '%E2E-INV-20260729%' OR r.request_no LIKE 'E2E-%';

DELETE FROM erp_db.erp_requests
WHERE request_title LIKE '%E2E-INV-20260729%' OR request_no LIKE 'E2E-%';

-- 5) MIR for E2E idempotency keys
DELETE FROM erp_db.erp_module_integration_requests
WHERE idempotency_key LIKE '%E2E-INV-20260729%'
   OR correlation_id LIKE '%E2E-INV-20260729%';

-- 6) BOM lines/versions/headers for E2E BOM codes
DELETE l FROM inventory_db.inventory_bom_version_lines l
INNER JOIN inventory_db.inventory_bom_versions v ON v.id = l.bom_version_id
INNER JOIN inventory_db.inventory_boms b ON b.id = v.bom_id
WHERE b.bom_code LIKE 'E2E-%';

DELETE v FROM inventory_db.inventory_bom_versions v
INNER JOIN inventory_db.inventory_boms b ON b.id = v.bom_id
WHERE b.bom_code LIKE 'E2E-%';

DELETE FROM inventory_db.inventory_boms WHERE bom_code LIKE 'E2E-%';

-- 7) Stock: vouchers/ledger/balances for E2E items — prefer posting reverse in app;
-- raw deletes below are last-resort after voucher identification by remarks/batch marker.
-- LEFT COMMENTED intentionally until seed records voucher remarks = E2E-INV-20260729
/*
DELETE ... 
*/

-- 8) Items last
DELETE FROM inventory_db.inventory_items
WHERE item_code LIKE 'E2E-%';

-- Default safe end:
ROLLBACK;
-- COMMIT; -- only after verifying SELECT counts
