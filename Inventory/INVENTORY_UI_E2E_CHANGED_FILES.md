# Inventory UI E2E Changed Files

## Harness
- `app/Config/Inventory_Database.php` — writable override for disposable clone (Apache-safe)
- `Inventory/CLI/prepare_inventory_ui_e2e_env.php`
- `Inventory/CLI/cleanup_inventory_ui_e2e_env.php`
- `Inventory/CLI/probe_inventory_ui_e2e_db.php`
- `Inventory/UI_E2E/run_inventory_ui_e2e.mjs`
- `Inventory/UI_E2E/playwright.config.js`
- `Inventory/UI_E2E/package.json`

## Browser-confirmed application fixes
- `app/Views/Inventory/Pages/Masters/opening-stock.php` — added `batch_no`, `expiry_date`, `serials` fields for tracked opening stock (UI-04)
- `app/Views/Inventory/Pages/StockControl/stock-transfer.php` — reject transfer when source and destination warehouses are the same (UI-08 `same_warehouse_rejected_or_deferred`)

## Run
- run_id: INV-UI-E2E-20260807-041756-4a618b
- clone: inventory_ui_e2e_20260807_041756 (dropped after run)
- live_unchanged: true
