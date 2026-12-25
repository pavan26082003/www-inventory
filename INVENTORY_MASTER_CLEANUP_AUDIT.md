# Inventory Master Cleanup Audit

Audit date: 2026-10-02  
Runtime: CodeIgniter 4; production target PHP 7.4.33  
Scope: Inventory masters and their direct transactional dependencies

## Runtime path decision

`app/Config/Autoload.php` maps namespace `Api` to `ROOTPATH/API`, and
`app/Config/Inventory_Routes.php` routes Inventory APIs under namespace
`Api\V1\Inventory`. Therefore `API/V1/Inventory` is the canonical runtime
controller tree. `V1/Inventory` is a non-autoloaded deployment/export copy and
was not edited. It must not be deployed over the canonical tree.

## Live-data evidence before migration

The audit was read-only against `inventory_db`. No cleanup patch was applied to
the live schema.

| Structure | Rows / usage |
|---|---:|
| Items | 1,335 |
| Categories / units | 61 / 10 |
| Item templates / template-category / template-attribute | 5 / 10 / 88 |
| Item attributes / options / values | 38 / 0 / 2,822 |
| Product families / family attribute values | 15 / 0 |
| Item governance | 1,335 |
| Item storage overrides / reusable profiles / assignments | 3 / 1 / 1 |
| Warehouses / locations | 6 / 36 |
| Warehouse governance / capabilities | 6 / 17 |
| Location profiles / settings / roles / routes | 10 / 36 / 36 / 15 |

Legacy item links: 669 items used `template_id`, 607 used
`product_family_id`, and none used parent/variant signature/variant label.
Category default usage was limited to 30 item-type values and 10 each for unit
and supply policy; `default_template_id` and `defaults_json` were unused. No
foreign keys were found from transactional tables to the legacy structures.

All six active warehouses already had one receiving stage. Existing outbound
route/role rows identified one outbound stage per active warehouse. The cleanup
migrates those identities to `is_outbound_staging` without changing location
IDs.

## Dependency classification

| Table / column / class | References found | Runtime dependency before change | Historical dependency | Class | Migration / action | Reason |
|---|---|---|---|---|---|---|
| `inventory_items` core identity, commercial, role and tracking columns | Masters, stock, inbound, outbound, planning, BOM, manufacturing, reports | Yes | Yes | KEEP | None | Core master and transaction contract |
| Item role flags and `supply_policy` | Stock/planning/BOM/manufacturing | Yes | Yes | SYSTEM-INTERNAL | Derived from `use_case` in policy | Users no longer configure flag matrix |
| Batch/serial/expiry flags | Receiving, putaway, allocation, ledger, tracking | Yes | Yes | SYSTEM-INTERNAL | Preserve | Required for traceability |
| Item UOM/conversion rows | Item import, BOM, posting integrations | Yes | Yes | SYSTEM-INTERNAL | Preserve | Hidden complexity remains operationally required |
| `inventory_item_templates*` | Old `InventoryItemMasterModel`, retired APIs, historical initial-data script | Removed from active routes/models | Yes | REMOVE / ARCHIVE | Rename to `_legacy_20261002` | No transaction FK; links snapshotted |
| `inventory_item_attributes*` and value tables | Old item-master APIs and old attr import mapping | Removed from active import/API | Yes, 2,822 values | REMOVE / ARCHIVE | Rename; retain through UAT | Significant history warrants archive-first handling |
| `inventory_product_families`, family values | Old master API; formerly BOM/outbound filters | BOM/outbound dependency removed | Yes | REMOVE / ARCHIVE | Rename; snapshot item family links | Simplified categories replace master grouping |
| `inventory_item_governance` | Old foundation/storage models; formerly identifier snapshot | Removed from active identifier/master APIs | Yes | REMOVE / ARCHIVE | Rename | Review matrix is not an operational transaction |
| Storage profile tables and `InventoryStorageProfileModel` | Retired APIs; old putaway restrictions/tests | Removed from canonical routes and putaway resolver | Yes | REMOVE / ARCHIVE | Rename all three profile tables | Live rules were trivial; location validity remains enforced directly |
| Item columns `template_id`, `product_family_id`, `parent_item_id`, `variant_signature`, `variant_label` | Old masters; formerly BOM/outbound | Removed from active models | Yes | MIGRATE / REMOVE | Snapshot, drop unique variant index, drop columns | Preserve rollback relationships without active complexity |
| Category default/config columns | Old category inheritance | Removed from save/default preview | Yes | MIGRATE / REMOVE | Snapshot then drop | Category is now classification only |
| Category core columns | Category master and item lookup | Yes | Yes | KEEP | None | Simplified category contract |
| Unit core and conversion columns | Masters/import/BOM/posting | Yes | Yes | KEEP / SYSTEM-INTERNAL | None | Conversion may be hidden but remains useful |
| BOM header/version/line tables and `InventoryBomModel` | BOM, manufacturing lookup, costing | Yes | Yes | KEEP | Remove family joins/filter only | Version history and component requirements remain intact |
| Warehouse/location core tables | Every inventory workflow | Yes | Yes | KEEP | Add outbound staging flag | IDs and history must remain stable |
| `is_receiving_staging` | Inbound/putaway | Yes | Yes | SYSTEM-INTERNAL | Preserve and ensure one per active warehouse | Receiving depends on it |
| `is_outbound_staging` | New system service and outbound eligibility | New runtime dependency | No | SYSTEM-INTERNAL | Add flag; migrate route/role identities | Replaces user-configured outbound route master |
| `inventory_warehouse_governance`, capabilities | Old setup/foundation endpoints | Removed | Yes | REMOVE / ARCHIVE | Rename | Not required for stock movement |
| Location profiles/settings/roles/routes | Old setup and putaway profile resolution | Removed; route identities migrated first | Yes | REMOVE / ARCHIVE | Rename | Direct warehouse/location IDs and system flags are sufficient |
| Capacity/environment columns on locations | Putaway capacity and safety checks | Yes in destination validation | Yes | SYSTEM-INTERNAL | Preserve | Operational rules, not separate masters |
| `InventoryWarehouseSystemLocationService` | Warehouse save/reactivation | New | N/A | SYSTEM-INTERNAL | Ensure exactly one inbound/outbound stage | Makes staging automatic |
| `InventoryIdentifierModel` / identifier tables | Barcode/QR/RFID APIs | Yes | Yes | KEEP | Decouple schema check/snapshot from governance/profile tables | Identifier lifecycle is transactionally useful |
| `InventoryFoundationModel`, `InventoryItemMasterModel` legacy methods, `InventoryStorageProfileModel` | No canonical route after cleanup; some inherited identifier/UOM/import helpers and rollback-era scripts | Only selected helper methods remain active | Yes | SYSTEM-INTERNAL compatibility / inactive legacy surface | Keep files during archive/UAT; routes are removed | Avoid risky bulk deletion while rollback is still supported |

## Transactional dependency conclusion

Stock balances, ledgers, vouchers, reservations, batches, serials, expiry,
receiving, putaway, transfers, issues, dispatches, adjustments, stock counts,
BOM versions/lines, manufacturing integration, identifiers and audit tables are
not renamed or dropped. Core item/category/unit/BOM/warehouse/location IDs are
not rewritten. System staging locations are additive and existing stage IDs are
preserved.
