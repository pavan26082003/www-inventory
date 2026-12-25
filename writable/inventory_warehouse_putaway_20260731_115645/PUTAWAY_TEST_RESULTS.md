# Putaway Test Results

Run ID: 20260731_115645

## Mandatory scenarios

| # | Scenario | Layer | Result | Evidence |
| ---: | --- | --- | --- | --- |
| 1 | Small component stored in a bin | Service | PASS | Compatible bin destination accepted. |
| 2 | Packaging cartons stored in a pallet position | Service | PASS | Pallet-only profile accepted a pallet_position. |
| 3 | Large equipment stored in a floor position | Service | PASS | Floor-space profile accepted a floor_position. |
| 4 | Bulk item stored directly in a stock-holding zone | Service | PASS | Stock-holding bulk_zone accepted without a bin. |
| 5 | One item split across three destinations | Service + DB | PASS | Allocations 60 / 30 / 10 created and reconciled. |
| 6 | Partial putaway | Service + DB | PASS | Task remained partially_putaway after first confirmation. |
| 7 | Wrong warehouse destination rejected | Service | PASS | Rejected before allocation. |
| 8 | Wrong branch destination rejected | Service | PASS | Rejected before allocation. |
| 9 | Structural non-stock-holding zone rejected | Service | PASS | Structural destination rejected. |
| 10 | Inactive destination rejected | Service | PASS | Inactive status rejected. |
| 11 | Blocked destination rejected | Service | PASS | Blocked status rejected. |
| 12 | Item/storage incompatibility rejected | Service | PASS | Profile/type mismatch rejected. |
| 13 | Duplicate confirmation is idempotent | Service + DB | PASS | Duplicate returned already_confirmed; voucher count remained 1. |
| 14 | Quantity above accepted amount rejected | Service | PASS | Excess planned quantity rejected. |
| 15 | Voucher, ledger and balance reconcile | Database | PASS | Three destinations reconciled to 100 accepted units. |
| 16 | Damaged and rejected quantities remain unavailable | Database | PASS | Only 100 accepted posted; 3 exception units did not become available. |
| 17 | Existing Request Center workflow remains unchanged | Static boundary | PASS, static only | Putaway completion reuses InventoryLogisticsModel::updateInboundDeliveryStatus; Integration and Procurement files are byte-identical. No live Request Center transaction was available for E2E execution. |
| 18 | Existing Outbound workflow remains unchanged | Static boundary | PASS, static only | Dedicated outbound model and view hashes are unchanged; no outbound route or schema was modified. |
| 19 | Existing PRN/return/replacement flow remains unchanged | Static boundary | PASS, static only | Procurement/purchase-return files are unchanged. prn_replacement and replacement_receipt remain explicitly whitelisted on the established legacy posting route. |
| 20 | No Procurement, Finance or ERP shared contract files changed | Static hash | PASS | 248 of 248 protected baseline files are unchanged; no new file exists in protected roots. |

## Additional validation

- Occupied location deactivation was rejected.
- Location barcode creation returned an Inventory location barcode record.
- Item Locator returned all three split destinations by storage path.
- Normal direct inbound stock posting was rejected before putaway.
- All changed PHP files passed php -l.
- Shared JavaScript passed node --check.
- New routes were listed successfully by php spark routes.

## HTTP/API validation

| Request | Result |
| --- | --- |
| GET warehouse-putaway/workspace | HTTP 200; 6 warehouses and 25 locations |
| GET warehouse-putaway/item-locator?search=PLC-DMD-WF-0046 | HTTP 200; one matching row |
| POST warehouse-putaway/locations/save with empty payload | HTTP 422 with required-field validation |

Responses are retained as api_workspace.json, api_item_locator.json and api_invalid_location_save.json.

## Browser validation

Actual in-app browser testing was performed. See BROWSER_VALIDATION.md and the PNG evidence files.

## Scope of confidence

The service and database workflow passed in an isolated clone. Live business stock was not mutated. Request Center, Outbound and PRN boundaries were checked statically and by file hashes, not with production-like cross-module transactions. The runtime executable was PHP 8.2.31, so PHP 7.4 compatibility is by language-level review rather than execution on PHP 7.4.
