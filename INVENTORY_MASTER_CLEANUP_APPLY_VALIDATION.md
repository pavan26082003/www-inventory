# Inventory Simplified-Master Cleanup — Apply Validation

Validation date: 2026-10-02

## 1. Database actually tested

- Environment: local/UAT AMPPS installation
- Application connection: `127.0.0.1:3306`
- MySQL host/version: `DESKTOP-RS4BIDG`, MySQL 8.0.46
- Database/user: `inventory_db`, `root`
- Data directory: `C:\Program Files\Ampps\mysql\data\`
- No `INVENTORY_DB_*` environment or `.env` override was present.

This is the local AMPPS server. No remote/production endpoint was used.

## 2. Backup/snapshot status

Full pre-migration logical backup completed successfully:

- `writable/backup/inventory_db_before_simplified_master_cleanup_20261002_173437.sql`
- 22,162,782 bytes
- SHA-256: `ECFC4E77752CAC10B5FE5DEF0178C6CFE43ABC94EE16295D19CA8CFE9B31FF34`
- Single transaction; routines, triggers, events and hex blobs included.

## 3. Migration apply result

`2026_10_02_inventory_simplified_master_cleanup.sql` completed with exit code 0.
Migration `20261002_inventory_simplified_master_cleanup_v1` is recorded at
`2026-10-02 17:37:20`. MySQL emitted only expected missing-procedure notes for
`DROP PROCEDURE IF EXISTS` and deprecation warnings for integer display widths.

## 4. Migration rerun/idempotency result

Immediate second execution completed with exit code 0. It created no extra
staging rows, did not rename anything twice and left all master fingerprints
unchanged.

## 5. Active master architecture

Active masters are Items, Categories, Units, BOM, Warehouses and Locations.
Operational role/tracking fields, BOM versions, UOM conversions and system
staging remain internal.

## 6. Archived legacy structures

Eighteen tables were renamed with suffix `_legacy_20261002`; zero original
legacy names remain active:

- item templates, template categories and template attributes;
- item attributes, options, values and family attribute values;
- product families and item governance;
- item/reusable storage profiles and assignments;
- warehouse governance/capabilities;
- location profiles/settings/roles and warehouse routes.

The five item link columns and category default/config columns were removed
after their snapshot tables were populated. `is_outbound_staging` is active.

## 7. ID integrity results

Pre/post fingerprints (`count / min / max / sum(id) / XOR(CRC32(id))`) match:

| Master | Pre and post fingerprint |
|---|---|
| Items | `1335 / 90 / 1424 / 1010595 / 4050820550` |
| Categories | `61 / 27 / 87 / 3477 / 336913281` |
| Units | `10 / 1 / 12 / 59 / 2547177864` |
| BOMs | `8 / 4 / 11 / 60 / 0` |
| Warehouses | `6 / 1 / 6 / 21 / 2657392035` |
| Locations | `36 / 1 / 67 / 964 / 2659074077` |

No master or location was renumbered. Transaction counts also stayed at stock
ledger 3,934, balances 1,333, batches 34, serials 111, reservations 1,
inbound deliveries 4, dispatches 2 and BOM lines 40.

## 8. FK/orphan validation

Zero orphans were found in 24 pre/post checks covering:

- ledger → item/warehouse/location;
- balances → item/location;
- BOM → output item and component lines → component items;
- batch/serial/reservation → item and location;
- inbound → warehouse/receiving location/item;
- transfer → warehouses/locations/items;
- outbound demand/dispatch → items/warehouses/locations.

The schema relies substantially on application relationships rather than formal
foreign keys, so explicit joins were used.

## 9. Staging-location results

All six active warehouses have exactly one active inbound and outbound stage.
The migration created zero new stages because valid stages already existed.
The second apply created no duplicates.

| Warehouse | Inbound ID | Outbound ID |
|---|---:|---:|
| `WH-MAIN` | 22 | 62 |
| `WH-PROD` | 55 | 63 |
| `WH-BRANCH` | 56 | 64 |
| `WH-RETURNS` | 57 | 65 |
| `MAIN-WH` | 26 | 66 |
| `WH-TRANSIT` | 58 | 67 |

Inbound assignment resolves the receiving flag. The warehouse system-location
service resolves outbound staging. Putaway, direct posting and outbound stock
eligibility exclude both staging types. Current outbound execution posts direct
issues; it does not perform a separate physical stock-transfer step through the
outbound stage.

## 10. Route/API results

`php spark routes` reports zero retired routes. No active route remains for
templates, families, attributes, storage profiles, foundation/governance,
warehouse capabilities/routes or location profiles. Item, Category, Unit, BOM,
Warehouse, Location and all transactional APIs remain registered.

Targeted scanning of the active master, stock, inbound, outbound, planning,
manufacturing, reports/dashboard and identifier models found zero references to
archived table names or indirect archived table-map keys.

## 11. PHP 7.4.33 validation status

Only `C:\Program Files\Ampps\php82\php.exe` exists locally (PHP 8.2.31).
All 20 changed PHP/view/test files passed lint under PHP 8.2.31. The existing
Inventory PHP-7.4 compatibility scanner passed and no PHP-8-only construct was
introduced. Execution under an actual PHP 7.4.33 binary remains a production
release check.

## 12. Item tests

PASS: list, purchased, manufactured, buy-or-make, internal/consumable and
service creation; none/batch/serial/batch+expiry tracking; edit; read after
save; activate/inactivate; simplified response without legacy links.

## 13. Category tests

PASS: list, create, edit, parent/child relationship and activate/inactivate.

## 14. Unit tests

PASS: list, create, edit, decimal behavior and activate/inactivate. UOM
conversion storage remains available internally.

## 15. BOM tests

PASS: create, component add, component quantity update, edit/read,
submit/approve and manufacturing summary. Full E2E BOM explosion passed.

## 16. Warehouse tests

PASS: list, create, edit, activate/inactivate and automatic inbound/outbound
staging. Existing default-warehouse behavior remained unchanged.

## 17. Location tests

PASS: list, create, edit, warehouse association, simple location type and
activate/inactivate. System staging cannot be edited or toggled independently.

## 18. Import/export tests

PASS:

- valid simplified preview/commit;
- new simple category and new UOM creation;
- Purchased, Manufactured, Internal, Service use mappings;
- None, Batch, Serial and Batch+Expiry tracking;
- rejection of missing name, invalid use, malformed tracking, invalid UOM and
  nonnumeric opening quantity;
- export-header round trip for identity, category, UOM, use, tracking,
  description, status, costs and HSN/SAC.

The client auto-mapper was corrected so `CATEGORY` maps to the simple category,
punctuated HSN/SAC and selling-price headers round-trip, and exported
`AVAILABLE QTY` is skipped instead of being misread as opening stock. JavaScript
function extraction executed successfully under Node 24.20.0.

## 19. Stock workflow results

PASS: opening voucher, ledger and balance; exact stock-out; idempotent stock-out
retry; concurrency; reconciliation. Static suite: 38 passed, 0 failed. Core
runtime suite: 47 passed, 0 failed.

## 20. Inbound results

PASS: procurement expected inbound, untracked receipt, receiving staging,
putaway, delivery closure, mixed damaged disposition and closure block while an
exception remains pending.

## 21. Transfer results

PASS: quick warehouse transfer and supplemental controlled inter-warehouse
custody/partial-wave validation. Destination balances and reconciliation passed.

## 22. Outbound results

PASS: reservation/release, FEFO allocation, reallocation, multi-serial
allocation, pick/pack, transport, stock-out retry, gate pass, POD, dispatch and
accepted return/over-return rejection. Outbound stage identity/exclusion passed;
the current direct-issue workflow does not post a physical staging transfer.

## 23. Batch/serial/expiry results

Supplemental suite passed 6/6: batch opening/idempotency, expiry required and
expired-batch rejection, serial custody/uniqueness, tracked reconciliation and
controlled transfer custody. Core runtime FEFO and expired-batch exclusion also
passed.

## 24. Manufacturing results

PASS: manufacturable item, approved BOM, component lookup, BOM explosion,
availability planning and manufacturing handoff where available. The repository
still documents work-order issue/consumption/finished-output execution as an
unimplemented external manufacturing capability; it was not fabricated as a
pass and no Manufacturing architecture was changed.

## 25. Rollback-on-clone result

PASS on disposable migrated clone:

- all 18 legacy table names restored;
- archived-name count returned to zero;
- all five item legacy columns restored;
- item and location fingerprints were identical before/after rollback;
- snapshot relationship mismatch count was zero;
- cleanup migration record was removed.

The clone was dropped. Primary local/UAT `inventory_db` remains migrated.

## 26. Purge protection result

The purge patch was inspected and was **not executed**. It defaults approval to
zero, raises SQLSTATE `45000`, carries an irreversible-purge warning, and may be
reviewed only after UAT, production validation, verified backup/restore and the
rollback-retention window.

## 27. Files changed during this validation

Code/test fixes:

- `app/Models/Inventory/InventoryStockControlModel.php`
- `app/Models/Inventory/InventoryItemMasterModel.php`
- `app/Models/Inventory/InventoryItemMasterPolicy.php`
- `app/Views/Inventory/Pages/Masters/item-import.php`
- `tests/inventory/master_cleanup/run_simplified_master_cleanup_validation.php`
- `Inventory/CLI/run_inventory_full_e2e_validation.php`
- `Inventory/CLI/smoke_item_import_unit_map.php`
- `INVENTORY_MASTER_CLEANUP_APPLY_VALIDATION.md`

Regenerated evidence:

- `Inventory/INVENTORY_CORE_WORKFLOW_RUNTIME_RESULTS.json`
- `Inventory/INVENTORY_CORE_WORKFLOW_RUNTIME_VALIDATION_REPORT.md`
- `Inventory/INVENTORY_FULL_E2E_RESULTS.json`
- `Inventory/INVENTORY_FULL_E2E_VALIDATION_REPORT.md`
- `Inventory/INVENTORY_FULL_E2E_CHANGED_FILES.md`
- `Inventory/INVENTORY_SUPPLEMENTAL_E2E_RESULTS.json`
- `Inventory/INVENTORY_SUPPLEMENTAL_E2E_REPORT.md`
- `Inventory/INVENTORY_SUPPLEMENTAL_E2E_CHANGED_FILES.md`
- `Inventory/CLI/_core_workflow_validation_last.json`
- `Inventory/CLI/_migration_preflight_last.json`

The import smoke script was made clone-only after it exposed that its old form
could write to the selected database. Its two tagged UAT items, opening voucher,
ledger/balance, import job, UOM rows and matching audit rows were identified and
removed transactionally; original category 69 was preserved. Final UAT master
and transaction fingerprints match the recorded baseline.

## 28. Remaining blockers / release notes

- Actual PHP 7.4.33 runtime validation is pending because that executable is not
  installed locally.
- Browser/session UI automation was not run; route registration, backend model
  calls, import/export mapping JavaScript and page PHP syntax were validated.
- Manufacturing work-order consumption/output execution and finance callbacks
  are external/unimplemented capabilities, not regressions caused by cleanup.
- Operator UAT should explicitly exercise the signed-in UI and decide whether
  direct issue is sufficient or a future physical outbound-staging transfer is
  required.

Automated summary:

- Simplified master/import: 15 passed, 0 failed.
- Core runtime: 47 passed, 0 failed.
- Full E2E: 19 runtime passed, 0 failed; 2 structural passed; 5 explicitly not
  executed/documented.
- Supplemental tracked custody: 6 passed, 0 failed.
- Static core: 38 passed, 0 failed, 35 runtime cases skipped in that static pass
  (covered separately by isolated runtime suites where implemented).
- Primary UAT database after all tests: migration present, 18 archives present,
  zero active legacy tables, zero checked orphans, baseline fingerprints intact,
  and zero disposable test databases remaining.

**UAT READY**
