# Before State

Run ID: 20260731_115645

## Source and runtime

- Requested authoritative source: Inventory(3).zip.
- Inventory(3).zip was not present in the attachment store or workspace. The implementation used the current extracted Inventory tree in C:\Program Files\Ampps\www, which was the latest Inventory source available locally. Older Inventory files from ERP Modules.zip were not used.
- The workspace is not a Git repository, so a Git branch could not be created. The isolated package is named inventory-warehouse-putaway-v1 as requested.
- Runtime used for validation: CodeIgniter 4 application, PHP 8.2.31, MySQL 8.0.46.
- The new PHP code was kept within PHP 7.4 language features, but an actual PHP 7.4 executable was not available for runtime testing.

## Database baseline

The pre-change backup is inventory_warehouse_putaway_before.sql.

| Measure | Before |
| --- | ---: |
| Warehouses | 6 |
| Warehouse locations | 25 |
| Active locations | 24 |
| Blocked locations | 1 |
| Active stockable items | 669 |
| Active stock-balance rows | 669 |
| On hand | 61,796 |
| Reserved | 0 |
| Available | 61,796 |
| Non-zero stock rows without a location | 0 |
| Inbound deliveries | 0 |

The original location type distribution was 7 zones, 4 racks, 7 bins and 7 floor_area rows. The original schema did not contain explicit receiving-staging, QC/quarantine capability flags, item storage profiles, or putaway task tables.

## Existing data findings

- Eight locations already had a branch that did not match the branch of their warehouse. This was true in the backup and was not silently repaired.
- There was no occupied inactive/blocked location and no non-zero stock row without a location.
- Each of the two branch scopes had exactly one active default warehouse.
- Only one existing location could be conservatively identified as receiving staging; it belongs to branch 2 / WH-MAIN.
- Restrictive storage profiles had not been defined for any of the 669 active stockable items.
- Location barcodes were not complete.

## Protected boundary baseline

SHA-256 hashes were captured for 248 Procurement, Finance, Integration, Outbound and purchase-return files before implementation. See PROTECTED_BEFORE_SHA256.csv.
