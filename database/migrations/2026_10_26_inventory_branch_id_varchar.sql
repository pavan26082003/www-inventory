-- Local inventory_db. Changes branch_id to VARCHAR(60).
-- Numeric values are left as digit strings. They are not Factor branch ids and are not set to NULL.
-- NULL is not used as company-wide permission. factor_db2 is not modified.

ALTER TABLE inventory_warehouses DROP INDEX uq_inv_warehouse_default_branch;
ALTER TABLE inventory_warehouses DROP COLUMN default_branch_guard;
ALTER TABLE inventory_warehouses MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE inventory_warehouses ADD COLUMN default_branch_guard VARCHAR(60) GENERATED ALWAYS AS (CASE WHEN is_default = 1 AND status <> 'archived' THEN IFNULL(branch_id, '') ELSE NULL END) STORED;
ALTER TABLE inventory_warehouses ADD UNIQUE KEY uq_inv_warehouse_default_branch (brand_id, default_branch_guard);

ALTER TABLE `inventory_adjustments` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_audit_logs` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_demo_serial_reconciliation_authority_20260805` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_gate_passes` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_handling_units` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_inbound_deliveries` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_inbound_received_units` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_manufacturing_callback_inbox` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_manufacturing_integration_links` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_manufacturing_integration_settings` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_opening_stock` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_outbound_demands` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_outbound_destinations` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_outbound_dispatches` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_outbound_releases` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_outbound_returns` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_phase1_dispatch64_header_backup_20260804` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_phase1_dispatch_backup_20260804` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_phase1_stock_ledger_backup_20260804` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_phase2a_batch_map_20260804` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_phase2a_ledger_backup_20260804` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_phase2a_stock_balances_backup_20260804` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_physical_counts` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_purchase_suggestions` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_putaway_allocations` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_putaway_tasks` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_remaining_stock_balances_backup_20260805` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_reorder_rules` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_request_supply_plans` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_reservations` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_serial_reconciliation_authority_20260805` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_settings` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_stock_balances` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_stock_ledger` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_stock_vouchers` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_transfers` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_warehouse_location_roles_legacy_20261002` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_warehouse_location_settings_legacy_20261002` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_warehouse_locations` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_warehouse_routes_legacy_20261002` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_wms_dispatch_attempts` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_wms_request_line_checks` MODIFY branch_id VARCHAR(60) NULL;
ALTER TABLE `inventory_workflow_stages` MODIFY branch_id VARCHAR(60) NULL;
