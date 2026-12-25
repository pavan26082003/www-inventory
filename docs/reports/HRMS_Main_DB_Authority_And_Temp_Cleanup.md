# HRMS Main Database Authority & Temporary DB Cleanup

**Date:** 2026-11-23  
**Local MySQL:** Ampps (`127.0.0.1`)  
**Authoritative HRMS DB:** `hrms_db`  
**Authoritative Factor DB:** `factor_db2`  
**Temporary DBs (safe to remove after backup):** `hrms_db_local_ref`, `hrms_db_server_stage`

---

## 1. Main HRMS connection verification

| Check | Evidence | Result |
|-------|----------|--------|
| HRMS config default | `app/Config/HRMS_Database.php` → `DEFAULT_DATABASE = 'hrms_db'` | Pass |
| Env override | `getenv('HRMS_DB_DATABASE')` = false (unset) | Pass — uses default |
| Live connect | `SELECT DATABASE()` after connect = `hrms_db` | Pass |
| Factor default | `app/Config/Database.php` → `'database' => 'factor_db2'` | Pass |
| Live Factor | `SELECT DATABASE()` = `factor_db2` | Pass |
| Runtime refs to temp DBs | No hits under `API/`; only `writable/tests/*` + one docs report | Pass |
| Factor data path | Documents/bank/statutory via Factor HTTP → `factor_db2` | Pass (architecture) |

**Conclusion:** Normal HRMS pages, APIs, Roles & Permissions, Employee Setup (HRMS-owned), and Payroll use **`hrms_db`**. Factor-owned assets use Factor APIs against **`factor_db2`**. No application runtime depends on the temporary HRMS databases.

---

## 2. Schema comparison (three HRMS databases)

| Database | Tables | Role vs main |
|----------|--------|--------------|
| `hrms_db` | **313** | Authoritative local app DB |
| `hrms_db_local_ref` | 309 | Near snapshot of main; missing 4 attendance views |
| `hrms_db_server_stage` | 309 | Server-import staging snapshot; missing same 4 views |

### Tables only on main (not in temps)

- `hrms_v_attendance_corrections`
- `hrms_v_daily_attendance`
- `hrms_v_manual_attendance_items`
- `hrms_v_monthly_attendance_summaries`

### Tables only on temps

**None.** Temps have no tables that main lacks.

### Critical column compare

| Table | Result |
|-------|--------|
| `hrms_user_roles` | COLUMNS_MATCH (9) |
| `hrms_employee_statutory_profiles` | COLUMNS_MATCH (33) |
| `hrms_company_documents` | COLUMNS_MATCH (17) |
| `hrms_payslips` | COLUMNS_MATCH (19) |
| `hrms_employee_salary_structures` | COLUMNS_MATCH (32) |

Indexes on `hrms_user_roles` (including `uq_hrms_user_roles_scope`) match across all three.

### Operational counts

| Table | hrms_db | local_ref | server_stage |
|-------|---------|-----------|--------------|
| `hrms_users` | 56 | 56 | **77** |
| `hrms_user_roles` | 3 | 2 | 65 |
| `hrms_employee_statutory_profiles` | **54** | 54 | **0** |
| `hrms_employee_salary_structures` | 54 | 54 | 84 |
| Brands | `BR26W3Z5V8AD` only | (same family) | server mix |

**Interpretation**

- `hrms_db` / `hrms_db_local_ref` ≈ local Artic Fox working set; main is **ahead** (views + current role rows).
- `hrms_db_server_stage` is a **different** staged server dump (more users, no statutory profiles). It must **not** be copied wholesale into `hrms_db`.

### Feature presence on `hrms_db`

| Feature | Present |
|---------|---------|
| Company Documents & Policies | Yes (`hrms_company_documents`) |
| Statutory profiles + audit | Yes |
| Payslip / payroll runs | Yes (`hrms_payslips`, `hrms_payroll_runs`) |
| Roles & Permissions tables | Yes |
| Salary structures | Yes |

**No missing schema/data fix was found that exists only in a temp DB and must be applied to main.**

---

## 3. Role-assignment fix status (on `hrms_db`)

| Requirement | Status |
|-------------|--------|
| Repeated Save no duplicate effective primary | Pass (smoke) |
| Same-role reuse | Pass |
| Role change deactivates prior actives | Pass |
| Permissions use primary only | Pass (code + smoke) |
| User Access page load writes DB | **Fixed** — `retireDuplicatePrimaryRoles` removed from `getUsersWithRoles` |
| Multi-primary conflicts on `hrms_db` | **0** |
| MH users 3397 / 3398 | **Not present** on local `hrms_db` (server-only conflict) |

Smoke: `php writable/tests/hrms_roles_assignment_smoke.php` → **SMOKE_OK pass=12 fail=0**

---

## 4. Conflicting records audit

- Local brands audited: **1** (`BR26W3Z5V8AD`).
- Active primary conflicts: **0**.
- Active non-primary leftovers: **0** (2 active primary + 1 inactive from test churn).
- Ambiguous MH Enterprise cases remain a **production** Preflight item, not local.

---

## 5. Missing fixes applied to main

**None required.** Main already contains required feature tables and is schema-superset of both temps.

Optional future: re-run Roles Preflight/Reconciliation SQL on **production** `hrms_db` only (already prepared under `docs/sql/hrms_roles_20261123/`).

---

## 6. Database backups (created)

Location:

`C:\Users\ADMIN\Downloads\hrms_temp_db_backups_20261123\`

| File | Size | Purpose |
|------|------|---------|
| `hrms_db_local_ref.sql` | ~13.4 MB | Full backup of temp ref |
| `hrms_db_server_stage.sql` | ~10.1 MB | Full backup of temp stage |
| `hrms_db_pre_cleanup_snapshot.sql` | ~13.4 MB | Safety snapshot of main |

### Restoreability evidence

Imported `hrms_db_local_ref.sql` into disposable `hrms_restore_probe`:

- `tables_restored = 309`
- `users = 56`
- Probe database **dropped** after verification.

---

## 7. Regression / dependency checks

| Check | Result |
|-------|--------|
| Role assignment smoke | Pass |
| Cross-DB views on main/factor referencing temp DBs | None found |
| Cross-DB routines/triggers on main/factor referencing temp DBs | None found |
| App/API runtime string refs to temp DB names | None (only tests/docs) |

---

## 8. Temporary databases safe to delete

After the backups above, these are **safe to remove manually**:

1. `hrms_db_local_ref`
2. `hrms_db_server_stage`

### Never delete

- `hrms_db`
- `factor_db2`
- Any other module databases (`messaging_db`, `procurement_db`, etc.)

---

## 9. Unresolved dependencies preventing cleanup

**None for local Ampps.**

Notes:

- Keep the SQL backup folder until you are satisfied.
- `writable/tests/hrms_run_server_migration_staging.php` and `hrms_schema_compare_20261123.php` mention the temp names for offline comparison only — they are not runtime.
- Server MH role conflicts (3397/3398) are unrelated to deleting local temp DBs.

---

## phpMyAdmin cleanup steps (manual)

1. Open phpMyAdmin → select database **`hrms_db_local_ref`**.
2. Confirm the backup file exists in Downloads (`hrms_db_local_ref.sql`).
3. Operations → **Drop the database** (or SQL: `DROP DATABASE hrms_db_local_ref;`).
4. Repeat for **`hrms_db_server_stage`**.
5. Confirm **`hrms_db`** and **`factor_db2`** remain listed.
6. Reload HRMS in the browser (Roles, Employees, Payroll) to confirm normal operation.

Alternative SQL (run only after backup confirmation):

```sql
DROP DATABASE hrms_db_local_ref;
DROP DATABASE hrms_db_server_stage;
-- DO NOT run: DROP DATABASE hrms_db;
-- DO NOT run: DROP DATABASE factor_db2;
```

---

## Final verdict

Local HRMS authority is **`hrms_db` only**. Temporary databases hold no unapplied schema required by main, are fully backed up, restore-tested (`local_ref`), and have no active application dependency. They may be deleted manually in phpMyAdmin.
