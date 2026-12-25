# Inventory Inbound Database Patch Repair

Run ID: 20260731_154959

## Finding

All 12 runtime application files from Inventory_Inbound_Expected_Lines_Putaway_Corrections_v1_20260731_153502 match the installed files byte-for-byte.

The database was still on the earlier Warehouse/Putaway foundation schema. These objects required by the replaced application code were absent:

- inventory_inbound_delivery_items
- inventory_inbound_receipt_events
- inventory_inbound_receipt_event_lines
- inbound expected-line, receipt-wave and assignment columns
- expected-line and receipt-wave indexes

## Why the supplied patch was difficult to import

The supplied SQL uses client-side delimiter directives and creates three temporary stored procedures to perform conditional DDL. The SQL succeeds through the MySQL command-line client, but this structure is rejected or split incorrectly by common browser/database importers and can also require routine privileges.

Its legacy receiving-line backfill also joined directly by item. If the same item appeared on more than one expected line, the selected expected line could be ambiguous.

## Repair

The Inventory module now contains database/inventory_inbound_expected_lines_putaway_v1:

1. 01-precheck.sql
2. 02-apply.sql
3. 03-verify.sql
4. 04-optional-main-wh-receiving-areas.sql
5. 05-rollback.sql
6. README.md

02-apply.sql:

- uses ordinary PREPARE/EXECUTE statements;
- does not depend on delimiter directives or stored routines;
- is additive and retry-safe;
- does not move or post stock;
- only links a legacy receiving row when exactly one expected line matches the item.

The package's missing static validation utility was also added at tests/inventory/inbound_putaway/run_static_validation.php and corrected for this workspace's app/ directory layout.

## Live application

- Backup: inventory_db_before.sql
- Backup SHA-256: 5B5788EE171FCD245E0385DA2895E172142085773789FFD3D900D2BE1F6F235F
- Corrected migration: applied successfully to inventory_db
- Required tables: 3/3 OK
- Required columns: 14/14 OK
- Required indexes: 6/6 OK
- Unexpected helper routines left behind: 0

## Reconciliation

| Measure | Before | After |
| --- | ---: | ---: |
| Active balance rows | 669 | 669 |
| On hand | 61,796 | 61,796 |
| Reserved | 0 | 0 |
| Available | 61,796 | 61,796 |
| Inbound headers | 0 | 0 |
| Receiving lines | 0 | 0 |
| Putaway tasks | 0 | 0 |

No business transaction or stock movement was created.

## Validation

- Corrected migration passed on a fresh disposable database clone.
- Corrected migration passed a second clone run, proving retry safety.
- Live verification SQL passed.
- Static workflow validation: 20/20.
- PHP syntax checks: passed.
- Shared Inventory JavaScript syntax: passed.
- Relevant CodeIgniter routes: registered.
- Warehouse/Putaway workspace API: HTTP 200.
- Inbound deliveries API: HTTP 200.

## Optional location commissioning

04-optional-main-wh-receiving-areas.sql was not applied. It would create MAIN-RCV, MAIN-QC-HOLD and MAIN-QUARANTINE for brand 1 / branch 1 / MAIN-WH. This changes business master data and should be reviewed before execution.

The existing eight location/warehouse branch mismatches were not changed.
