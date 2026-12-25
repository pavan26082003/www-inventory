# Inventory Master Cleanup Implementation Report

Implementation date: 2026-10-02

## A. Final active master architecture

- Item masters: Items, Categories, Units, BOM.
- Warehouse masters: Warehouses and physical Locations.
- Item UI contract: name/code/SKU/category/unit/use/tracking/description/status,
  plus optional cost, price, HSN/SAC and tax data.
- `use_case` now derives stockable/purchasable/manufacturable/saleable/returnable
  flags and `supply_policy`. `tracking` derives batch/serial/expiry flags.
- Warehouse activation/save automatically ensures one system inbound staging
  and one system outbound staging location.

## B. Removed from the active architecture

- Item templates, product families, attribute schemas/values and item governance.
- Reusable/item storage profiles.
- Warehouse governance, capability matrices, location profiles/settings/roles,
  and configurable route masters.
- Category-wide operational default inheritance.
- Clone/default/template/family/attribute and storage-profile API surfaces.

The first-stage SQL archives data instead of destroying it.

## C. Kept as system-internal

- Operational item flags, supply policy, UOM conversions, valuation and tracking.
- BOM versions, approval/audit mechanics and normalized component quantities.
- Location capacity/security/environment fields used by destination checks.
- Inbound/outbound staging flags and staging locations.
- Identifiers, stock history, transaction references and audit logs.

## D. Legacy tables archived

The apply patch renames 18 tables with suffix `_legacy_20261002`:

`inventory_item_templates`, `inventory_item_template_categories`,
`inventory_item_template_attributes`, `inventory_item_attributes`,
`inventory_item_attribute_options`, `inventory_item_attribute_values`,
`inventory_family_attribute_values`, `inventory_product_families`,
`inventory_item_governance`, `inventory_item_storage_profiles`,
`inventory_storage_profile_assignments`, `inventory_storage_profile_masters`,
`inventory_warehouse_governance`, `inventory_warehouse_capabilities`,
`inventory_location_profiles`, `inventory_warehouse_location_settings`,
`inventory_warehouse_location_roles`, and `inventory_warehouse_routes`.

## E. Columns removed or migrated

- Snapshotted then removed from `inventory_items`: `template_id`,
  `product_family_id`, `parent_item_id`, `variant_signature`, `variant_label`.
- The associated unique variant index is removed first.
- Snapshotted then removed from `inventory_categories`: all `default_*` fields,
  `numbering_prefix`, and `defaults_json`.
- Added `inventory_warehouse_locations.is_outbound_staging`; values are migrated
  from active outbound route/role rows before those tables are archived.

## F. PHP methods, endpoints and routes removed

- Canonical master controller: default-preview, clone, attribute, template and
  family handlers.
- Warehouse setup controller: operational-review, route-save and profile-save
  handlers.
- Putaway controller/model: public storage-profile handlers and active profile
  resolution.
- Routes: foundation/governance/readiness, template/family/attribute, storage
  profile, warehouse route/profile/operational-review and storage-profile page.
- Warehouse UI no longer calls the retired operational-status endpoint.
- BOM and outbound item searches no longer select/join product families.
- Identifier snapshots no longer query item governance/storage profiles.

`API/V1/Inventory` is canonical. `V1/Inventory` is not autoloaded and was not
mirrored.

## G. Transactional dependencies preserved

No stock, ledger, batch, serial, expiry, reservation, receiving, putaway,
transfer, issue, dispatch, adjustment, count, BOM history, manufacturing, or
audit table is dropped. No core master or location ID is regenerated. Outbound
allocation excludes both inbound and outbound staging from eligible source
stock. Putaway excludes both staging types from final destinations.

## H. SQL patch order

1. Deploy this PHP code.
2. Back up `inventory_db` and verify restore capability.
3. Run `2026_10_02_inventory_simplified_master_cleanup.sql` in a maintenance window.
4. Run application UAT and retain all `_legacy_20261002`/snapshot tables.
5. If rollback is required, deploy the old PHP and run the rollback SQL in the
   same maintenance window.
6. Only after signed UAT and retention approval, manually unlock and run the
   purge-after-UAT patch.

## I. Test results

| Validation | Result |
|---|---|
| Apply on full disposable clone | PASS; 18 tables archived, retired item/category columns zero |
| Apply rerun/idempotency | PASS |
| Rollback on clone | PASS; 18 names restored, 5 item columns restored, zero link mismatches |
| Reapply after rollback | PASS |
| Purge safety gate | PASS; deliberately refused with SQLSTATE 45000 |
| Simplified runtime validation | PASS 12 / FAIL 0 |
| Category and unit create/edit | PASS |
| Purchased/manufactured/buy-or-make/service item create and item edit | PASS |
| Simplified CSV preview/commit import | PASS |
| BOM create/edit/read/submit/approve/manufacturing summary | PASS |
| Outbound item lookup without family columns | PASS |
| Identifier schema without governance profiles | PASS |
| Warehouse/location create and automatic two-stage creation | PASS |
| All active cloned warehouses have exactly one active inbound and outbound stage | PASS |
| Retired-route count from `php spark routes` | PASS; 0 |
| Changed PHP lint | PASS on installed PHP 8.2.31 |
| Existing core workflow static validation | PASS 38, FAIL 0, SKIP 35 runtime scenarios |
| Core workflow migration preflight | PASS; no live changes required/made |

The disposable clone and all demo rows were dropped after testing. The live
`inventory_db` was inspected only; the cleanup patch was not applied.

Not executed in this pass: a complete post-cleanup runtime transaction suite
covering opening stock through receiving, putaway, transfer, reservation,
picking/dispatch, batch/serial/expiry and manufacturing posting. The existing
static suite validated their code/schema contracts, but its 35 live-polluting
runtime scenarios intentionally skipped. UI browser automation and export
download were also not run.

## J. Remaining blockers / limitations

- PHP 7.4.33 CLI is not installed in this workspace; actual lint ran on PHP
  8.2.31. A PHP-8-only token scan found no introduced incompatibility, but
  staging should run one final PHP 7.4 lint/smoke pass.
- Legacy model source remains during archive/UAT because identifier/UOM/import
  helpers share those classes and because rollback remains supported. Its
  endpoints are unreachable. Delete the inactive legacy method bodies only
  after UAT/source-control rollback retention is confirmed.
- Full transactional runtime and browser E2E remain release-gate tests, as
  stated above.

## K. Purge-after-UAT safety

It is **not safe to run immediately**. It becomes safe later only after:

1. signed master, BOM, warehouse and transactional UAT;
2. verified database backup/restore;
3. a repository scan showing no deployed code/worker still uses archived names;
4. approval to permanently discard 2,822 attribute values and other legacy
   configuration history; and
5. expiration of the rollback-retention window.

The purge patch defaults to blocked and requires its approval variable to be
manually changed to `1` in the reviewed execution copy.
