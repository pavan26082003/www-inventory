-- Inventory clean-slate SQL for INV-CLEANSLATE-20260730-51414661
-- brand_id=1
-- Generated 2026-07-30T08:45:29+00:00
-- DO NOT use TRUNCATE / DROP / SET FOREIGN_KEY_CHECKS=0 globally
START TRANSACTION;
DELETE FROM `inventory_delivery_proofs` WHERE brand_id=1; -- expected ~0
DELETE FROM `inventory_outbound_exceptions` WHERE brand_id=1; -- expected ~0
DELETE FROM `inventory_outbound_return_lines` WHERE brand_id=1; -- expected ~0
DELETE FROM `inventory_outbound_returns` WHERE brand_id=1; -- expected ~0
DELETE FROM `inventory_gate_passes` WHERE brand_id=1; -- expected ~11
DELETE FROM `inventory_outbound_package_items` WHERE brand_id=1; -- expected ~0
DELETE FROM `inventory_outbound_packages` WHERE brand_id=1; -- expected ~0
DELETE FROM `inventory_outbound_reservation_allocations` WHERE brand_id=1; -- expected ~2
DELETE FROM `inventory_outbound_events` WHERE brand_id=1; -- expected ~6
DELETE FROM `inventory_outbound_dispatch_lines` WHERE brand_id=1; -- expected ~2
DELETE FROM `inventory_outbound_dispatches` WHERE brand_id=1; -- expected ~3
DELETE FROM `inventory_inbound_receiving_lines` WHERE brand_id=1; -- expected ~69
DELETE FROM `inventory_inbound_deliveries` WHERE brand_id=1; -- expected ~49
DELETE FROM `inventory_request_supply_components` WHERE brand_id=1; -- expected ~0
DELETE FROM `inventory_request_supply_plan_lines` WHERE brand_id=1; -- expected ~13
DELETE FROM `inventory_request_supply_plans` WHERE brand_id=1; -- expected ~7
DELETE FROM `inventory_reservation_items` WHERE brand_id=1; -- expected ~4
DELETE FROM `inventory_reservations` WHERE brand_id=1; -- expected ~9
DELETE FROM `inventory_stock_voucher_items` WHERE brand_id=1; -- expected ~105
DELETE FROM `inventory_stock_vouchers` WHERE brand_id=1; -- expected ~98
DELETE FROM `inventory_stock_ledger` WHERE brand_id=1; -- expected ~112
DELETE FROM `inventory_stock_balances` WHERE brand_id=1; -- expected ~27
DELETE FROM `inventory_batches` WHERE brand_id=1; -- expected ~3
DELETE FROM `inventory_serial_numbers` WHERE brand_id=1; -- expected ~3
DELETE FROM `inventory_adjustment_items` WHERE brand_id=1; -- expected ~1
DELETE FROM `inventory_adjustments` WHERE brand_id=1; -- expected ~1
DELETE FROM `inventory_transfer_items` WHERE brand_id=1; -- expected ~2
DELETE FROM `inventory_transfers` WHERE brand_id=1; -- expected ~1
DELETE FROM `inventory_physical_count_items` WHERE brand_id=1; -- expected ~2
DELETE FROM `inventory_physical_counts` WHERE brand_id=1; -- expected ~1
DELETE FROM `inventory_opening_stock_items` WHERE brand_id=1; -- expected ~12
DELETE FROM `inventory_opening_stock` WHERE brand_id=1; -- expected ~3
DELETE FROM `inventory_bom_version_lines` WHERE brand_id=1; -- expected ~15
DELETE FROM `inventory_bom_versions` WHERE brand_id=1; -- expected ~3
DELETE FROM `inventory_boms` WHERE brand_id=1; -- expected ~3
DELETE FROM `inventory_item_attribute_values` WHERE brand_id=1; -- expected ~161
DELETE FROM `inventory_item_uoms` WHERE brand_id=1; -- expected ~72
DELETE FROM `inventory_item_attribute_options` WHERE brand_id=1; -- expected ~3
DELETE FROM `inventory_barcode_tags` WHERE brand_id=1; -- expected ~3
DELETE FROM `inventory_rfid_tags` WHERE brand_id=1; -- expected ~1
DELETE FROM `inventory_reorder_rules` WHERE brand_id=1; -- expected ~4
DELETE FROM `inventory_purchase_suggestions` WHERE brand_id=1; -- expected ~3
DELETE FROM `inventory_item_import_maps` WHERE brand_id=1; -- expected ~1
DELETE FROM `inventory_item_import_jobs` WHERE brand_id=1; -- expected ~0
DELETE FROM `inventory_items` WHERE brand_id=1; -- expected ~71
DELETE FROM `inventory_family_attribute_values` WHERE brand_id=1; -- expected ~0
DELETE FROM `inventory_product_families` WHERE brand_id=1; -- expected ~8
DELETE FROM `inventory_item_template_attributes` WHERE brand_id=1; -- expected ~10
DELETE FROM `inventory_item_template_categories` WHERE brand_id=1; -- expected ~9
DELETE FROM `inventory_item_templates` WHERE brand_id=1; -- expected ~3
DELETE FROM `inventory_item_attributes` WHERE brand_id=1; -- expected ~13
DELETE FROM `inventory_categories` WHERE brand_id=1; -- expected ~26
DELETE FROM `inventory_audit_logs` WHERE brand_id=1; -- expected ~195
-- erp_db (safe inventory-scoped requests only)
DELETE FROM erp_db.erp_module_integration_requests WHERE brand_id=1 AND request_id IN (4,9,10,11,12,13,14,165,166,172,173,174);
DELETE FROM erp_db.`erp_request_approvals` WHERE request_id IN (4,9,10,11,12,13,14,165,166,172,173,174);
DELETE FROM erp_db.`erp_request_attachments` WHERE request_id IN (4,9,10,11,12,13,14,165,166,172,173,174);
DELETE FROM erp_db.`erp_request_comments` WHERE request_id IN (4,9,10,11,12,13,14,165,166,172,173,174);
DELETE FROM erp_db.`erp_request_documents` WHERE request_id IN (4,9,10,11,12,13,14,165,166,172,173,174);
DELETE FROM erp_db.`erp_request_events` WHERE request_id IN (4,9,10,11,12,13,14,165,166,172,173,174);
DELETE FROM erp_db.`erp_request_items` WHERE request_id IN (4,9,10,11,12,13,14,165,166,172,173,174);
DELETE FROM erp_db.`erp_request_module_links` WHERE request_id IN (4,9,10,11,12,13,14,165,166,172,173,174);
DELETE FROM erp_db.erp_requests WHERE brand_id=1 AND id IN (4,9,10,11,12,13,14,165,166,172,173,174);
COMMIT;
