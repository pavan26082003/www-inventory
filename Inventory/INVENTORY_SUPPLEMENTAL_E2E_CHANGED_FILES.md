# Inventory Supplemental E2E — Changed Files

## Created
- `Inventory/CLI/run_inventory_supplemental_e2e.php`
- `Inventory/INVENTORY_SUPPLEMENTAL_E2E_REPORT.md`
- `Inventory/INVENTORY_SUPPLEMENTAL_E2E_RESULTS.json`
- `Inventory/INVENTORY_SUPPLEMENTAL_E2E_CHANGED_FILES.md`

## Modified (confirmed Inventory backend defects for OS-02 / TR-02)
- `app/Models/Inventory/InventoryMastersModel.php` — tracked opening stock (batch/expiry/serial), idempotency, and batch/serial-aware `increaseStockBalance`
- `app/Models/Inventory/InventoryLogisticsModel.php` — `createExpectedInboundFromTransferDispatch` + transfer preview builder; table map for outbound lines/context
- `app/Models/Inventory/InventoryOutboundExecutionTrait.php` — after warehouse_transfer stock-out, set `to_warehouse_id` and create destination expected inbound once

## Why
- OS-02: `saveOpeningStock` previously forced `batch_id`/`serial_id` null and ignored expiry/serials/idempotency, contradicting Tracking guidance that active serials may be created via official opening.
- TR-02: controlled transfer outbound existed, but destination expected inbound was never auto-created from stock-out, blocking the controlled custody loop.

## Safety
- Fixtures ran only on disposable Inventory clone `inventory_sup_e2e_20261002_115932`.
- Live inventory fingerprints matched before vs after.
- No Procurement / Manufacturing / Finance databases were cloned.

