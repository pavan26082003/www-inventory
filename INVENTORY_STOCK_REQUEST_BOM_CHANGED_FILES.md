# Inventory Stock / Request / BOM Rework — Changed Files

## Application code

- `app/Config/Inventory_Routes.php`
- `app/Controllers/Inventory/InventoryBaseController.php`
- `API/V1/Inventory/InventoryRequestsApiController.php`
- `app/Models/Inventory/InventoryBomModel.php`
- `app/Models/Inventory/InventoryMastersModel.php`
- `app/Models/Inventory/InventoryRequestsModel.php`
- `app/Models/Inventory/InventoryStockControlModel.php`
- `app/Models/Inventory/InventoryWarehouseSetupModel.php`
- `app/Views/Inventory/index.php`
- `app/Views/Inventory/Pages/Masters/categories.php`
- `app/Views/Inventory/Pages/Masters/item-import.php`
- `app/Views/Inventory/Pages/Masters/item-masters.php`
- `app/Views/Inventory/Pages/Masters/items.php`
- `app/Views/Inventory/Pages/Masters/units.php`
- `app/Views/Inventory/Pages/Masters/warehouse-setup.php`
- `app/Views/Inventory/Pages/Requests/requests.php`
- `app/Views/Inventory/Pages/StockControl/stock-control.php` (new)
- `app/Views/Inventory/Pages/StockControl/stock-in.php`
- `app/Views/Inventory/Pages/StockControl/stock-out.php`
- `app/Views/Inventory/Pages/StockControl/stock-ledger.php`

## Tests and deliverables

- `tests/inventory/stock_request_bom_rework/run_stock_request_bom_rework_validation.php` (new)
- `tests/inventory/stock_request_bom_rework/check_inline_js.js` (new)
- `INVENTORY_STOCK_REQUEST_BOM_REWORK_REPORT.md` (new)
- `INVENTORY_STOCK_REQUEST_BOM_CHANGED_FILES.md` (new)

## Database

No database patch or rollback file was required.
