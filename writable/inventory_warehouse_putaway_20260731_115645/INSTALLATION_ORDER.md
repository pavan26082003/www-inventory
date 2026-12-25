# Installation Order

Use this order in another environment.

1. Confirm the target is the intended Inventory database and take a full database and application backup.
2. Run database/inventory_warehouse_putaway_v1/01-precheck.sql. Resolve or formally accept reported warehouse/location scope problems; do not auto-move stock.
3. Deploy only the 20 files listed in CHANGED_FILES_MANIFEST.txt.
4. Run database/inventory_warehouse_putaway_v1/02-apply.sql once. The script is additive and uses information_schema guards for columns/indexes.
5. Run database/inventory_warehouse_putaway_v1/03-verify.sql. It must show all four tables and no invalid assigned inbound/reconciliation exception.
6. Clear the CodeIgniter route/view cache if that environment uses caching.
7. Verify Inventory permissions for warehouse/location management, inbound, putaway view/assign/confirm, locator view and storage-profile management.
8. Configure at least one active receiving-staging location for each warehouse that will receive normal inbound. Do not select a default warehouse silently.
9. Review WAREHOUSE_LOCATION_AUDIT.csv. Fix the eight pre-existing branch mismatches through an approved master-data correction.
10. Review ITEM_STORAGE_PROFILE_GAPS.csv. Keep flexible defaults until business owners confirm restrictions, especially batch, serial, expiry and large-item requirements.
11. Generate location barcodes where operationally needed.
12. Run the validation harness only against a disposable database whose name begins with inventory_putaway_test_.
13. Perform environment-specific Request Center, Outbound and PRN regression transactions before production release.

The live local schema for this run has already had 02-apply.sql applied and 03-verify.sql passed.
