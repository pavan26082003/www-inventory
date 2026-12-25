# SQL Patches

Location: `database/integration_runtime_foundation/`

| File | Purpose | Write behavior |
|---|---|---|
| `01-precheck.sql` | Baseline message, module and business counts | Read-only |
| `02-apply.sql` | Runtime state/history tables, item reference table, Finance subscription insert | Idempotent DDL/data insert |
| `03-verify.sql` | Verify tables, subscriptions and empty runtime counts | Read-only |
| `04-rollback.sql` | Remove exact subscription IDs from this run and drop new tables | Destructive rollback; do not run after production use without export |

## Applied changes

Created if missing:

- `erp_db.erp_integration_runtime_states`
- `erp_db.erp_integration_attempt_history`
- `procurement_db.proc_item_references`

Inserted Finance subscriptions IDs 7, 8 and 9 for brands 1, 2 and 3. The insert derives eligible scopes from existing active/trial Procurement subscriptions and global Finance availability. It is not brand-specific and does not overwrite an existing row.

## Safety properties

- MySQL 8-compatible InnoDB tables.
- No TRUNCATE, DELETE, foreign-key disable, or auto-increment reset.
- No posted Finance or Inventory tables altered.
- No MIR status changed.
- Per-message foreign keys use `RESTRICT`.
- Apply can be rerun without duplicate subscription or runtime table creation.
- Runtime queue data is separated from existing MIR business/audit fields.

The patch was executed only after four database backups were captured and hashed.
