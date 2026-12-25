# Inventory DB patches — Request → Outbound reservation link + Core workflow

Target database: `inventory_db` (MySQL 8)  
Do **not** apply these to `erp_db`.

## Install order

1. **v1 — reservation-to-Outbound allocation table**  
   `Inventory/DB/patches/2026_07_30_inventory_request_outbound_reservation_link_v1.sql`

2. **v2 — allocation link uniqueness / idempotency**  
   `Inventory/DB/patches/2026_07_30_inventory_outbound_reservation_allocation_idempotency_v2.sql`

3. **Core workflow v1 — execution + return allocation tables**  
   `Inventory/DB/patches/2026_08_06_inventory_core_workflow_execution_returns_v1.sql`  
   Migration key: `20260806_inventory_core_workflow_execution_returns_v1`  
   Rerun-safe: `CREATE TABLE IF NOT EXISTS` + `INSERT IGNORE` into `inventory_schema_migrations`.

4. **Core workflow alters (columns / indexes)** — run PHP applier (skips existing columns; no INFORMATION_SCHEMA):  
   `php Inventory/DB/patches/apply_2026_08_06_core_workflow.php`  
   Migration key: `20260806_inventory_core_workflow_alters_v1`  
   Adds: dispatch transport fields, inbound `exception_posting_*`, return line identity columns, voucher idempotency unique key where missing.

5. **Deploy updated PHP models** (Outbound planning/operations/execution trait, inbound receiving, tracking, logistics API/routes/views).

6. **Clear application cache and PHP OPcache** (AMPPS / PHP-FPM / Apache restart as used in the environment).

7. Optional rollback notes:  
   `Inventory/DB/patches/2026_07_30_inventory_request_outbound_reservation_link_v1_rollback.sql`  
   (Do not drop allocation rows while active Outbound links exist.)  
   Core workflow tables should not be dropped while open dispatches/returns reference them.

## Copies under `writable/sql/`

Historical copies may remain under `writable/sql/` for local evidence only.  
**Deployment must use `Inventory/DB/patches/`**, not `writable/sql`.

## Verify

```sql
USE inventory_db;
SHOW TABLES LIKE 'inventory_outbound_execution_allocations';
SHOW TABLES LIKE 'inventory_outbound_return_allocations';
SHOW COLUMNS FROM inventory_outbound_dispatches LIKE 'transport_mode';
SHOW COLUMNS FROM inventory_inbound_deliveries LIKE 'exception_posting_status';
SELECT migration_key FROM inventory_schema_migrations
 WHERE migration_key LIKE '20260806_inventory_core_workflow%';
```

Validation runner (static + schema; does not invent demo stock movements):

```bash
php Inventory/CLI/run_core_workflow_validation.php
```

Migration preflight (read-only; no changes):

```bash
php Inventory/CLI/migration_preflight_core_workflow.php
```

Disposable clone runtime suite (never writes demo txns to live `inventory_db`):

```bash
php Inventory/CLI/run_core_workflow_runtime_suite.php
```
