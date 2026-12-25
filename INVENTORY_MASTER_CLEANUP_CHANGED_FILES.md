# Inventory Master Cleanup Changed Files

Date: 2026-10-02

## Runtime PHP

- `app/Models/Inventory/InventoryItemMasterPolicy.php`
- `app/Models/Inventory/InventoryMastersModel.php`
- `app/Models/Inventory/InventoryItemMasterModel.php`
- `app/Models/Inventory/InventoryBomModel.php`
- `app/Models/Inventory/InventoryWarehouseSetupModel.php`
- `app/Models/Inventory/InventoryWarehousePutawayModel.php`
- `app/Models/Inventory/InventoryWarehouseSystemLocationService.php` (new)
- `app/Models/Inventory/InventoryOutboundPlanningModel.php`
- `app/Models/Inventory/InventoryOutboundStockEligibilityTrait.php`
- `app/Models/Inventory/InventoryIdentifierModel.php`
- `app/Models/Inventory/InventoryStockControlModel.php`
- `API/V1/Inventory/InventoryMastersApiController.php`
- `API/V1/Inventory/InventoryWarehouseSetupApiController.php`
- `API/V1/Inventory/InventoryWarehousePutawayApiController.php`
- `app/Config/Inventory_Routes.php`

## UI

- `app/Views/Inventory/Pages/Masters/warehouse-setup.php`
- `app/Views/Inventory/Pages/Masters/item-import.php`

## Database patches

- `Inventory/DB/patches/2026_10_02_inventory_simplified_master_cleanup.sql` (new)
- `Inventory/DB/patches/2026_10_02_inventory_simplified_master_cleanup_rollback.sql` (new)
- `Inventory/DB/patches/2026_10_02_inventory_simplified_master_cleanup_purge_after_uat.sql` (new)

## Validation

- `tests/inventory/master_cleanup/run_simplified_master_cleanup_validation.php` (new)
- `Inventory/CLI/run_inventory_full_e2e_validation.php`
- `Inventory/CLI/smoke_item_import_unit_map.php`
- `Inventory/CLI/_core_workflow_validation_last.json` (regenerated test evidence)
- `Inventory/CLI/_migration_preflight_last.json` (regenerated test evidence)
- `Inventory/INVENTORY_CORE_WORKFLOW_RUNTIME_RESULTS.json` (regenerated test evidence)
- `Inventory/INVENTORY_CORE_WORKFLOW_RUNTIME_VALIDATION_REPORT.md` (regenerated test evidence)
- `Inventory/INVENTORY_FULL_E2E_RESULTS.json` (regenerated test evidence)
- `Inventory/INVENTORY_FULL_E2E_VALIDATION_REPORT.md` (regenerated test evidence)
- `Inventory/INVENTORY_FULL_E2E_CHANGED_FILES.md` (regenerated test evidence)
- `Inventory/INVENTORY_SUPPLEMENTAL_E2E_RESULTS.json` (regenerated test evidence)
- `Inventory/INVENTORY_SUPPLEMENTAL_E2E_REPORT.md` (regenerated test evidence)
- `Inventory/INVENTORY_SUPPLEMENTAL_E2E_CHANGED_FILES.md` (regenerated test evidence)

## Reports

- `INVENTORY_MASTER_CLEANUP_AUDIT.md` (new)
- `INVENTORY_MASTER_CLEANUP_IMPLEMENTATION_REPORT.md` (new)
- `INVENTORY_MASTER_CLEANUP_CHANGED_FILES.md` (new)
- `INVENTORY_MASTER_CLEANUP_APPLY_VALIDATION.md` (new)

## Deliberately not changed

- `V1/Inventory/*`: non-autoloaded deployment/export duplicate; not canonical.
- Core transactional database tables and transaction identifiers.
- Live `inventory_db`: cleanup SQL was tested only on a disposable clone.
