# Inventory Stock, Request and BOM Rework Report

Date: 2026-10-02  
Scope: local/UAT Inventory only; production was not accessed or modified.

## 1. Right drawer fixes

Items now use delegated `data-item-id` row/action clicks and a right drawer with Overview, Stock, BOM and Activity. Warehouses and locations use delegated IDs with their required tabs. Categories and units were converted to the same delegated-row pattern. Runtime detail payload checks passed.

## 2. Import/export changes

The master workspace exposes Download Template, Import Data and typed Excel exports for Items, Categories, Units and BOM. Import is Upload → Check Data → Preview → Import, automatically maps known columns, keeps advanced mapping secondary, separates ready/warning/error counts, previews valid/error rows, downloads an error CSV and permits valid-row import. The 15/15 master regression and import smoke test passed.

## 3. BOM changes

BOM output/components continue to come only from active Inventory Item Masters. Component validation rejects inactive, service/non-stock and self items; the item stock UOM remains authoritative. No Component Master was introduced.

## 4. Circular BOM protection

Cycle validation now runs before draft persistence. Traversal uses the approved version when present and otherwise the latest draft/review version, preventing both direct A→A and draft-chain A→B→C→A loops. Both focused runtime cases passed.

## 5. BOM-without-Manufacturing behavior

BOM remains Inventory-owned. Item BOM summaries, component checks and Excel material requirements use Inventory models/endpoints and do not require Manufacturing subscription or execution services.

## 6. Request Center changes

Requests now have New Request, Incoming Requests, My Requests, Fulfillment and Completed tabs. New Request provides searchable POS-style item results, availability, multi-item cart, quantity, department/requested-for context, date and purpose without exposing routing/orchestration choices. Request details open in an Overview/Items/Activity drawer.

## 7. Request BOM/material requirement flow

Manufactured lines show BOM Ready/View/Download/Check Components or Needs BOM/Create BOM. Component planning uses request demand × BOM quantities including stored wastage, and shows Available/Partial/Unavailable from current balances. Full E2E BOM explosion passed.

## 8. BOM download behavior

Request material requirements export to Excel with request identity/source/requested-for, finished item, requested quantity/unit, component identity, quantity per unit, wastage, required/available/shortage quantities and stock status. Inline JavaScript parsing passed; authenticated browser download remains an operator-UAT action.

## 9. Stock In workflow

Stock In uses business reasons, warehouse/item/location/quantity, conditional batch/serial/expiry selectors, reference and notes. Normal selectors exclude receiving/outbound staging and quarantine; a sole valid location auto-selects. Posting continues through `InventoryStockPostingService`.

## 10. Stock Out workflow

Stock Out uses the requested business reasons and canonical posting service. Warehouse + item refreshes source locations from positive available balances only, displays available quantity per location, auto-selects a sole location and retains backend insufficient-stock rejection. Tracking selectors use existing batch/serial identities.

## 11. Request -> Stock Out integration

Request fulfillment now calls `InventoryStockPostingService::postMovement(..., 'stock_out')` with `reference_type=erp_request`, supports partial quantities and synchronizes request-line/request status. The obsolete direct-balance mutation implementation was removed. Focused two-step issue produced exactly two linked ledger rows and a reconciled zero balance.

## 12. Current Stock changes

Current Stock is embedded under the unified Stock Control tabs. It remains read-only, searchable/filterable, uses delegated row clicks, displays item/code, warehouse/location, unit, tracking and available state, and opens balance/activity details in a right drawer.

## 13. Stock Ledger changes

Ledger remains read-only. Main labels are business-friendly (including Request Fulfillment), show date/time, reference, movement, item, warehouse/location, in/out/balance and user. Drawer audit data includes posting ID, before/movement/after, batch, serial, expiry, reference, user/timestamp and notes.

## 14. DB changes, if any

No schema or data migration was required; no SQL patch was created. Tests used disposable Inventory/ERP clones. Live master fingerprints remained Items `1335/1010595/4050820550` and Locations `36/964/2659074077` (count/sum/XOR).

## 15. Routes/endpoints added/changed

Added page route `GET inventory/stock-control`. Existing Stock Control, BOM, tracking and request APIs were reused. `POST api/v1/inventory/requests/issue-stock/{id}` now enters canonical Stock Out without the former quick-counter-only gate.

## 16. Tests run and exact results

- Focused stock/request/BOM rework: 21 passed, 0 failed.
- Changed inline JavaScript: 10 passed, 0 failed; ledger script separately passed after its audit enhancement.
- Simplified master regression: 15 passed, 0 failed.
- Item import unit-map smoke: pass; 2 valid, 0 invalid, 2 created, 1 opening stock posting.
- Core static: 38 passed, 0 failed, 35 intentionally skipped runtime placeholders.
- Core runtime: 47 scenarios, 0 failed; clone dropped.
- Full E2E: 19 runtime passed, 0 failed, 2 structural passed, 5 explicitly not executed; all three clones dropped and live unchanged.
- Supplemental tracked E2E: 6 passed, 0 failed; clone dropped and live unchanged.
- PHP lint: all changed PHP/view/test files passed on PHP 8.2.31.
- An older warehouse foundation harness failed at its first step because it manually creates system staging and uses retired Storage Profiles; this conflicts with the already-approved simplified architecture and is stale test debt, not a regression to restore.
- The inbound correction static suite reported 18/21 because three literal-string/old-UI assertions no longer match the current inbound implementation. Inbound/outbound redesign was explicitly excluded from this phase.

## 17. PHP 7.4 compatibility status

No PHP 8-only syntax was found by the existing compatibility scan or targeted scan. All files lint on installed PHP 8.2.31. An actual PHP 7.4.33 runtime is not installed locally, so execution under PHP 7.4.33 remains pending release validation.

## 18. Files changed

See `INVENTORY_STOCK_REQUEST_BOM_CHANGED_FILES.md`. No SQL files were added.

## 19. Remaining blockers

No blocker was found for UI/UAT. Required UAT actions are authenticated browser interaction/download verification and execution under an actual PHP 7.4.33 runtime. The two stale out-of-scope logistics test harnesses should be modernized separately without restoring retired masters or user-managed staging.

## 20. Final status: READY FOR UI/UAT

Automated scope validation passed. This status is for UI/UAT, not production deployment approval.
