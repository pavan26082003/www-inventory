# Warehouse Location and Inbound Putaway Foundation v1

Run ID: 20260731_115645

## Outcome

The Inventory-owned warehouse-location and inbound-putaway foundation is implemented, schema-verified and passing its isolated service/database tests. The UI and HTTP APIs were exercised against the running local application.

It is not yet appropriate to claim full production readiness. Master-data setup and cross-module regression work remain, and batch/serial identifiers are not persisted by the existing official generic stock-posting authority.

## What is working

| Area | Status | Notes |
| --- | --- | --- |
| Flexible hierarchy | Working | Warehouse, receiving, zone, rack, shelf, bin, pallet, floor, bulk, yard, secure, cold, QC and quarantine types are supported. A valid stock-holding zone can be final; a bin is not mandatory. |
| Master integrity | Working | Brand/branch/parent/type/cycle/status/occupancy/child/open-operation checks are enforced in the backend. |
| Default warehouse control | Working | Application validation plus a database unique guard prevents multiple defaults per branch. |
| Inbound assignment | Working | Normal inbound requires explicit warehouse and active receiving staging in the same branch/warehouse. |
| Availability gate | Working | Accepted normal inbound cannot post or become received until putaway confirmation completes. |
| Split/partial putaway | Working | 60/30/10 split, partial status and excess-quantity rejection passed. |
| Official stock posting | Working for non-batch/serial dimension | Confirmation calls InventoryStockPostingService; allocation stores voucher, voucher-item and ledger IDs. |
| Idempotency | Working | Duplicate confirmation reconciles to the existing voucher and does not duplicate stock. |
| Locator | Working | Returns every matching balance/location with flexible path and operational fields. |
| Location barcodes | Working foundation | Inventory barcode records can target locations and are searchable. |
| Permissions | Working | New writes and touched inbound writes enforce backend permissions. |
| UI | Working | Light/dark, responsive, no document-level horizontal overflow, no captured console errors. |

## What is not connected or configured correctly yet

| Finding | Impact | Required action |
| --- | --- | --- |
| Inventory(3).zip was unavailable | The current extracted Inventory tree, not the named archive, was the only available source baseline. | Compare this package with Inventory(3).zip before promotion if the archive becomes available. |
| Five warehouses lack receiving staging | Normal inbound assignment for those warehouses is intentionally blocked. | Create active receiving-staging locations per receiving warehouse. |
| Eight pre-existing location/warehouse branch mismatches | Those locations fail valid destination and hierarchy scope checks. | Correct master data after business confirmation; do not auto-move stock. |
| 669 storage profiles are unconfirmed | Items remain safely flexible, but secure/cold/hazardous/floor/pallet rules are not fully governed. | Review ITEM_STORAGE_PROFILE_GAPS.csv. |
| 24 active locations lack barcode | Barcode lookup/scan cannot cover all active locations. | Generate labels/records as sites are commissioned. |
| Batch/serial persistence gap in official stock service | Putaway records validate/carry batch and serial, but the generic official posting path merges balances without those dimensions. | Enhance the official stock authority in a separately approved Inventory change, then add batch/serial reconciliation tests. |
| No live inbound records | The live UI queue is empty and no live stock was mutated. | Run controlled UAT with real expected/received inbound. |
| Request Center, Outbound and PRN tests were static | Protected code is byte-identical and seams are preserved, but no cross-module transaction was executed. | Run environment-specific regression scenarios before release. |
| PHP 7.4 runtime unavailable | Code was written to PHP 7.4 syntax but executed on PHP 8.2.31. | Run the package under the deployment PHP 7.4 binary. |

## Modules intentionally not added

- No industrial printer driver or ZPL/TSPL integration.
- No physical RFID reader or live-zone tracking.
- No fake RFID behavior.
- No Procurement, Finance, integration-worker, shared request-contract, Outbound or PRN workflow redesign.
- No automatic stock movement, deletion or blanket restrictive profile population.

## Validation summary

- Mandatory service/database scenarios 1–16: passed in the isolated clone.
- Scenarios 17–20: passed at static boundary/hash level; not represented as end-to-end operational proof.
- Additional occupied-location, barcode, locator and direct-post-bypass checks: passed.
- HTTP: workspace and locator returned 200; invalid write returned 422.
- Browser: locations, profiles, putaway, locator and inbound assignment checked; light/dark/responsive checked; no captured warning/error.
- Protected boundary: 248/248 baseline files unchanged and zero new protected files.
- Live stock totals: unchanged at 61,796 on hand, 0 reserved, 61,796 available.

## Deliverables

The run directory includes all requested reports, CSV audits, SQL patches, exact application diff, validation evidence, screenshots, database backup and the changed-files-only package Inventory_Warehouse_Putaway_Foundation_v1_20260731_115645.zip.
