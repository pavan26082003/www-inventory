# After State

Run ID: 20260731_115645

## Implemented foundation

- Inventory-owned warehouse and location integrity service with brand, branch, parent, cycle, type, activity, occupancy, child and open-operation validation.
- Database enforcement for at most one non-archived default warehouse per brand/branch.
- Flexible location capabilities for stock holding, receiving staging, QC hold, quarantine, picking, putaway, capacity, secure, cold and hazardous storage.
- Explicit inbound warehouse_id and receiving_location_id assignment.
- Inventory-owned item storage profiles. Missing profiles remain flexible rather than being populated with unverified restrictions.
- Putaway tasks, task lines and split allocations with idempotency keys and statuses.
- Confirmation posts through InventoryStockPostingService and uses the allocation destination consistently for voucher line, ledger and balance.
- Normal direct inbound stock posting is blocked. Protected PRN/replacement references retain their established legacy posting route.
- Inbound cannot be marked received until putaway is completed, except for the protected legacy replacement references.
- Item Locator, location barcode preparation, storage profile, warehouse location and inbound putaway pages.
- Backend permission checks for every new write endpoint and the existing inbound write endpoints touched by this workflow.

## Schema state

The following Inventory-owned tables now exist:

- inventory_item_storage_profiles
- inventory_putaway_tasks
- inventory_putaway_task_lines
- inventory_putaway_allocations

The inbound header now has warehouse_id, receiving_location_id and putaway_status. Receiving lines now have posted_quantity, batch_id and serial_id. Warehouse locations now have the requested capability and capacity fields.

The schema migration conservatively reclassified known existing rows:

- floor_area became floor_position unless a known receiving, QC or quarantine code/name justified a more specific type.
- Existing bin/floor rows became stock-holding destinations.
- Existing racks remained structural.
- Zones remained structural unless explicitly configured later as stock-holding bulk locations.

## Business-data preservation

| Measure | Before | After |
| --- | ---: | ---: |
| Warehouses | 6 | 6 |
| Locations | 25 | 25 |
| Inbound deliveries | 0 | 0 |
| Active balance rows | 669 | 669 |
| On hand | 61,796 | 61,796 |
| Reserved | 0 | 0 |
| Available | 61,796 | 61,796 |

No existing stock was moved, deleted or posted by the live migration. The live database has zero putaway tasks, allocations and putaway stock vouchers because no real inbound was fabricated.

## Configuration still required

- 669 item storage profiles require business confirmation. The safe effective default is flexible/unrestricted.
- Of those items, 34 are batch tracked, 8 serial tracked, 6 expiry tracked and 4 have weight/dimension data that deserves explicit profile review.
- 24 active locations do not have an active location barcode.
- Five of six warehouses do not have an active receiving-staging location.
- The eight pre-existing warehouse/location branch mismatches remain and block those locations from valid new assignments.
- Batch and serial IDs are carried and validated by putaway records, but the current official InventoryStockPostingService/InventoryStockControlModel posting path does not persist batch_id or serial_id to the voucher item, ledger or balance. This foundation therefore must not be called production-complete for batch/serial-tracked putaway until that official stock authority is enhanced through its own approved change.
