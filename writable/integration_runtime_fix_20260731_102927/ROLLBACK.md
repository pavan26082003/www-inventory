# Rollback

## Application files

Restore the files listed in `CHANGED_FILES_MANIFEST.txt` from the deployment backup/source snapshot. This workspace is not a Git worktree, so `git checkout`/`git reset` must not be used here.

The most important reversions are:

1. Restore the prior Finance controller namespaces and route namespace only if the old autoload mapping is also restored. Partial namespace rollback will cause 404/fatal errors.
2. Restore Procurement connection classes together. Do not restore only the misspelled default.
3. Remove the Spark commands/services only after no worker process is running.
4. Restore `app/Config/App.php` only if CLI warnings are acceptable.

## Database rollback

Before rollback, stop any integration worker and take fresh backups.

Run:

```text
mysql --host=<host> --user=<user> erp_db < database/integration_runtime_foundation/04-rollback.sql
```

The rollback deletes only exact Finance subscription IDs 7, 8 and 9 with the creation timestamp and attributes from this run, then drops the three new empty tables.

Do not run the DROP statements after real messages/items have been processed unless those tables have first been exported and the operational impact approved.

## Full database restore

If an exact before-state restore is required, use the four hashed dumps in `database_backups/`. Restoring a full database overwrites all changes made after the backup time and therefore requires a maintenance window and explicit business approval.

Example with secure credential prompting:

```powershell
mysql --host=127.0.0.1 --port=3306 --user=<user> inventory_db  < inventory_db_before.sql
mysql --host=127.0.0.1 --port=3306 --user=<user> procurement_db < procurement_db_before.sql
mysql --host=127.0.0.1 --port=3306 --user=<user> finance_db < finance_db_before.sql
mysql --host=127.0.0.1 --port=3306 --user=<user> erp_db < erp_db_before.sql
```

## Post-rollback verification

- Procurement health selects the intended database.
- Finance health and one protected GET route resolve.
- Subscription rows match the desired entitlement state.
- MIR status counts match the pre-rollback snapshot.
- Inventory ledger/voucher and Finance voucher/GL counts are unchanged.
