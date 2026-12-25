-- Masters-only cleanup for inventory_db.
-- Drops structures that belonged only to the removed Packaging BOM editor
-- and the removed item-import jobs. Does not reset the database.
--
-- Retained because live stock, requests, inwards, outwards, or planning read them:
--   inventory_items, inventory_categories, inventory_units, inventory_item_uoms
--   inventory_warehouses, inventory_warehouse_locations
--   inventory_boms, inventory_bom_versions, inventory_bom_version_lines
--   inventory_stock_balances, inventory_stock_ledger, and the rest of the stock voucher tables
--
-- Retained retired snapshots (no live foreign keys, not used by operational PHP).
-- They are not dropped here because they still hold historical item and warehouse rows:
--   *_legacy_20261002 and inventory_master_cleanup_*_20261002

USE inventory_db;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS inventory_packaging_bom_lines;
DROP TABLE IF EXISTS inventory_packaging_bom_versions;
DROP TABLE IF EXISTS inventory_packaging_boms;
DROP TABLE IF EXISTS inventory_item_import_maps;
DROP TABLE IF EXISTS inventory_item_import_jobs;

SET FOREIGN_KEY_CHECKS = 1;

SELECT 'packaging_or_import_tables_remaining' AS check_name, COUNT(*) AS result_count
FROM information_schema.tables
WHERE table_schema = 'inventory_db'
  AND table_name IN (
    'inventory_packaging_boms',
    'inventory_packaging_bom_versions',
    'inventory_packaging_bom_lines',
    'inventory_item_import_maps',
    'inventory_item_import_jobs'
  );

SELECT 'shared_master_tables_present' AS check_name, COUNT(*) AS result_count
FROM information_schema.tables
WHERE table_schema = 'inventory_db'
  AND table_name IN (
    'inventory_items',
    'inventory_categories',
    'inventory_units',
    'inventory_item_uoms',
    'inventory_warehouses',
    'inventory_warehouse_locations',
    'inventory_boms',
    'inventory_bom_versions',
    'inventory_bom_version_lines',
    'inventory_stock_balances',
    'inventory_stock_ledger'
  );
