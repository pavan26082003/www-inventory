-- Inventory Warehouse Location and Putaway Foundation v1 rollback.
-- Take a fresh database backup first. This rollback intentionally refuses to discard operational data.

SET @putaway_rows := (
    SELECT
        (SELECT COUNT(*) FROM inventory_putaway_tasks)
      + (SELECT COUNT(*) FROM inventory_putaway_task_lines)
      + (SELECT COUNT(*) FROM inventory_putaway_allocations)
);

SELECT @putaway_rows AS operational_rows_requiring_export_or_reversal;

-- Run the DROP statements below only when the count above is zero and the application files
-- have already been restored. Confirmed stock must be reversed through the official Inventory
-- stock service; never delete its voucher, ledger, or balance rows.

-- DROP TABLE IF EXISTS inventory_putaway_allocations;
-- DROP TABLE IF EXISTS inventory_putaway_task_lines;
-- DROP TABLE IF EXISTS inventory_putaway_tasks;
-- DROP TABLE IF EXISTS inventory_item_storage_profiles;
-- ALTER TABLE inventory_inbound_receiving_lines DROP COLUMN serial_id, DROP COLUMN batch_id, DROP COLUMN posted_quantity;
-- ALTER TABLE inventory_inbound_deliveries DROP COLUMN putaway_status, DROP COLUMN receiving_location_id, DROP COLUMN warehouse_id;
-- ALTER TABLE inventory_warehouse_locations
--   DROP COLUMN hazardous_storage, DROP COLUMN cold_storage, DROP COLUMN secure_storage,
--   DROP COLUMN capacity_pallets, DROP COLUMN capacity_area, DROP COLUMN capacity_volume,
--   DROP COLUMN capacity_weight, DROP COLUMN capacity_quantity, DROP COLUMN capacity_type,
--   DROP COLUMN is_putaway_enabled, DROP COLUMN is_pickable, DROP COLUMN is_quarantine,
--   DROP COLUMN is_qc_hold, DROP COLUMN is_receiving_staging, DROP COLUMN is_stock_holding;
-- ALTER TABLE inventory_warehouses DROP INDEX uq_inv_warehouse_default_branch, DROP COLUMN default_branch_guard;
