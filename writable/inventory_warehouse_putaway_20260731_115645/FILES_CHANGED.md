# Files Changed

The package contains 20 application/SQL/test files: 8 changed and 12 new.

## Changed

| File | Purpose |
| --- | --- |
| API/V1/Inventory/InventoryLogisticsApiController.php | Enforce backend inbound permissions on write endpoints. |
| app/Config/Inventory_Routes.php | Register pages and Inventory putaway APIs. |
| app/Controllers/Inventory/InventoryBaseController.php | Add page mappings, titles and minimum role permission mappings. |
| app/Models/Inventory/InventoryLogisticsModel.php | Require explicit inbound warehouse/staging, hold normal stock until putaway, and preserve protected replacement behavior. |
| app/Models/Inventory/InventoryMastersModel.php | Route warehouse/location master mutations through the new integrity service. |
| app/Views/Inventory/index.php | Add Storage Profiles, Item Locator and Inbound Putaway navigation. |
| app/Views/Inventory/Pages/Logistics/inbound-deliveries.php | Add warehouse/receiving assignment and putaway actions; use Storage destination wording. |
| app/Views/Inventory/Pages/Masters/locations.php | Replace the flat location screen with hierarchy/capability management. |

## New

| File | Purpose |
| --- | --- |
| API/V1/Inventory/InventoryWarehousePutawayApiController.php | Permission-enforced API surface. |
| Inventory_Assets/css/warehouse-putaway.css | Theme-aware responsive shared styling. |
| Inventory_Assets/js/warehouse-putaway.js | Vanilla JavaScript for locations, profiles, putaway and locator. |
| app/Models/Inventory/InventoryWarehousePutawayModel.php | Inventory-owned master, profile, putaway, barcode and locator service. |
| app/Views/Inventory/Pages/Logistics/putaway.php | Putaway queue and split allocation UI. |
| app/Views/Inventory/Pages/Masters/storage-profiles.php | Item storage profile UI. |
| app/Views/Inventory/Pages/Tracking/item-locator.php | Multi-location stock search UI. |
| database/inventory_warehouse_putaway_v1/01-precheck.sql | Read-only precheck. |
| database/inventory_warehouse_putaway_v1/02-apply.sql | Additive schema migration. |
| database/inventory_warehouse_putaway_v1/03-verify.sql | Post-install schema and reconciliation checks. |
| database/inventory_warehouse_putaway_v1/04-rollback.sql | Guarded rollback guidance. |
| tests/inventory/warehouse_putaway/run_foundation_validation.php | Isolated service/database validation harness. |

CHANGED_FILES_MANIFEST.txt contains SHA-256 and byte size for each file. EXACT_APPLICATION.diff is the unified exact diff. The reconstructed before copy for InventoryLogisticsApiController.php was produced by removing the four known permission insertions from the final file because that file was inadvertently omitted from the initial before-copy set; all other modified-file baselines are direct pre-change copies.
