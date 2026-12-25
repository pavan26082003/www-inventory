# Database Reconciliation

## Live database

The pre-change dump was restored to inventory_putaway_reconcile_before_20260731_115645 and compared with inventory_db.

| Measure | Before | After | Difference |
| --- | ---: | ---: | ---: |
| Active balance rows | 669 | 669 | 0 |
| On hand | 61,796 | 61,796 | 0 |
| Reserved | 0 | 0 | 0 |
| Available | 61,796 | 61,796 | 0 |
| Warehouses | 6 | 6 | 0 |
| Locations | 25 | 25 | 0 |
| Inbound deliveries | 0 | 0 | 0 |

Schema verification found all four new tables and all expected inbound/location columns. It returned no invalid assigned inbound and no failed completed-allocation reconciliation row.

The live database intentionally has zero completed allocations and zero putaway_allocation vouchers. No operational stock transaction was created merely to demonstrate the feature.

## Isolated service database

Database: inventory_putaway_test_20260731_115645

Test tag: WMSV1-31F07572

- Accepted quantity: 100
- Split allocation: 60 / 30 / 10
- Confirmed voucher rows: one per allocation
- Voucher, ledger and destination balances reconciled to 100
- Duplicate confirmation returned already_confirmed and did not increase voucher count
- Damaged/rejected exception quantity: 3
- Quantity made available from exceptions: 0

The detailed machine-readable evidence is service_validation_results.json. The before/after live totals are in stock_before_after.tsv and schema output is in schema_verification.txt.

Both disposable databases used for validation/reconciliation were removed after the evidence was captured. inventory_db was retained.

## Stock authority

Putaway code does not directly insert or update inventory_stock_balances, inventory_stock_ledger or inventory_stock_vouchers. It calls InventoryStockPostingService. Allocation rows store the returned voucher, voucher-item and ledger identifiers for reconciliation and retry recovery.

Known limitation: the existing official central posting path does not persist batch_id and serial_id from a generic stock-in payload. Batch/serial putaway is therefore a recorded validation and workflow field, but not yet end-to-end stock-dimension posting.
