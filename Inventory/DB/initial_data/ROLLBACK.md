# Rollback — Artic Fox Initial Inventory

## Preferred rollback

Restore the pre-import mysqldump(s) from:

`C:\Program Files\Ampps\backups\inventory_initial_data_ARTICFOX-INITIAL-INVENTORY-20260730-31cbd7a2\`

Example:

```bash
mysql -uroot -pmysql inventory_db < inventory_db_pre_import.sql
mysql -uroot -pmysql erp_db < erp_db_pre_import.sql
```

Use the exact dump filenames present in the backup folder.

## Partial operational cleanup (validation only)

If masters must stay but temporary AFVAL validation rows remain:

```bash
php Inventory/CLI/InitialData/run_validation_suite.php
```

The suite pre/post sweeps remove `AFVAL-%` inventory requests and clears reserved qty. It does **not** delete permanent Item Masters, BOMs, or opening stock.

## Do not

- TRUNCATE operational tables in a live shared DB
- Broad `LIKE '%test%'` deletes
- Global FK disable / auto-increment reset
- Delete unrelated historical `erp_requests` (Phase1 / replenishment) unless explicitly authorised

## Re-import

After full dump restore (or authorised clean masters), re-run `INSTALLATION_ORDER.md` from step 3.
