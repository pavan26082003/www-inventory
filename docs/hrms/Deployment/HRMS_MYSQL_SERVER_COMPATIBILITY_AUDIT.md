# HRMS MySQL/MariaDB Server Compatibility Audit

**Audit date:** 2026-08-26  
**Scope:** HRMS database (`hrms_db`) and HRMS-related SQL/configuration only  
**Target baseline:** `utf8mb4` / `utf8mb4_general_ci`

> Normalized for broad legacy MySQL/MariaDB compatibility using `utf8mb4_general_ci`.  
> Exact production runtime compatibility still requires verification against the production DB version.

---

## Local DB

| Item | Value |
|------|-------|
| Engine | MySQL |
| Version | 8.0.46 |
| Database | `hrms_db` (from `app/Config/HRMS_Database.php` / env `HRMS_DB_DATABASE`) |
| Charset | `utf8mb4` |
| Collation | `utf8mb4_general_ci` |

Connection config:

- `HRMS_DB_CHARSET` default: `utf8mb4`
- `HRMS_DB_COLLATION` default (new): `utf8mb4_general_ci`
- Host default: `127.0.0.1:3306`

No `.env` file was present in the workspace root at audit time; defaults from `HRMS_Database.php` were active.

---

## Collation inventory

### Before normalization

**Database default**

- `utf8mb4` / `utf8mb4_general_ci` (already correct; changing default alone does not convert existing objects)

**Tables (221 total including 4 views)**

| Collation | Count | Notes |
|-----------|------:|-------|
| `utf8mb4_unicode_ci` | 199 | Majority of HRMS tables |
| `utf8mb4_0900_ai_ci` | 13 | MySQL 8-only; import/runtime risk on older servers |
| `utf8mb4_general_ci` | 5 | `backup_demo_*` snapshot tables |
| `NULL` | 4 | Views (`hrms_v_*`) |

**Notable `utf8mb4_0900_ai_ci` tables**

- `dms_document_links`, `dms_document_types`, `dms_document_versions`, `dms_documents` (DMS tables co-located in `hrms_db`)
- `hrms_exit_checklist_requirements`
- `hrms_external_employee_mappings`
- `hrms_onboarding_document_checklist`, `hrms_onboarding_document_requirements`, `hrms_onboarding_task_requirements`
- `hrms_payroll_finance_exports`
- `hrms_work_progress_snapshots`, `hrms_work_sync_logs`, `hrms_work_transition_queue`

**Text columns (1,279)**

| Collation | Count |
|-----------|------:|
| `utf8mb4_unicode_ci` | 1,207 |
| `utf8mb4_0900_ai_ci` | 68 |
| `ascii_bin` | 2 |
| `utf8mb3_general_ci` | 2 (view-derived display columns) |

**Engines**

| Engine | Count |
|--------|------:|
| InnoDB | 217 |
| NULL | 4 (views) |

No MyISAM or MEMORY HRMS base tables were found.

### After normalization

**Tables**

| Collation | Count |
|-----------|------:|
| `utf8mb4_general_ci` | 217 |
| `NULL` | 4 (views) |

**Text columns**

| Collation | Count |
|-----------|------:|
| `utf8mb4_general_ci` | 1,277 |
| `ascii_bin` | 2 |

**Non-target column count:** 0

---

## Source/configuration audit

### CodeIgniter / HRMS connection

| File | Finding | Action |
|------|---------|--------|
| `app/Config/HRMS_Database.php` | `charset` already `utf8mb4`; `DBCollat` was hardcoded `utf8mb4_unicode_ci` | Updated to `utf8mb4_general_ci` with env override `HRMS_DB_COLLATION` |
| `app/Config/Database.php` | Main ERP connection uses `utf8mb4_unicode_ci` | **Not changed** (outside HRMS scope) |

### HRMS models with inline DDL

| File | Finding | Action |
|------|---------|--------|
| `app/Models/HRMS/HRMSFieldTravelBudgetModel.php` | Runtime `CREATE TABLE` used `utf8mb4_unicode_ci` | Updated to `utf8mb4_general_ci` |

### HRMS SQL / migrations / schema files

Updated from `utf8mb4_unicode_ci` (or implicit charset-only) to explicit `utf8mb4_general_ci`:

- `database/hrms_performance_rules_schema.sql`
- `database/hrms_appraisal_enterprise_workflow_schema.sql`
- `database/hrms_appraisal_letters_native.sql`
- `database/hrms_appraisal_backend_hardening.sql`
- `database/hrms_appraisal_integrity_phase1.sql`
- `database/hrms_appraisal_letters_optional_dms_cleanup.sql`
- `database/hrms_work_hive_schema.sql`
- `database/hr_cases/02-apply.sql`
- `database/exit_management_v2/02-apply.sql`
- `database/exit_standalone_settlement/02-apply.sql`
- `database/recruitment_communication_outbox/02_APPLY.sql`
- `database/recruitment_to_employee_e2e/02-apply.sql`
- `database/recruitment_offer_onboarding/02-apply.sql`
- `database/recruitment_offer_flow/02_APPLY.sql`
- `database/migrations/field_operations_travel_fuel_budget_mvp.sql`
- `database/migrations/field_operations_field_agent_reconciliation.sql`
- `database/integration_runtime_foundation/02-apply.sql`
- `database/talent_retirement_cutover/02-apply.sql`

**Intentionally not modified (non-HRMS module SQL):**

- `database/inventory_*`
- Other ERP module databases/config

No `utf8mb4_0900_*` literals were found in HRMS deployment SQL sources; the live DB had acquired `0900` collations from MySQL 8 default behavior on newer table creates.

---

## Compatibility issues found

### P0 — Blocks older-server import/runtime

| Issue | Detail |
|-------|--------|
| `utf8mb4_0900_ai_ci` on 13 base tables | Collation unavailable on MySQL 5.7 and many MariaDB versions; causes `CREATE TABLE` / `ALTER TABLE` failures during import |

### P1 — Deployment drift / connection mismatch

| Issue | Detail |
|-------|--------|
| HRMS CI connection collation mismatch | `HRMS_Database::ci()` used `utf8mb4_unicode_ci` while deployment target is `utf8mb4_general_ci` |
| HRMS SQL artifacts used `utf8mb4_unicode_ci` | Fresh installs/migrations would recreate non-target collations |

### P2 — Derived collation on views

| Issue | Detail |
|-------|--------|
| `hrms_v_daily_attendance` display columns | `TIME_FORMAT()` exposed `utf8mb4_0900_ai_ci` on MySQL 8 even after base tables were normalized |

### P3 — Informational / verify on production

| Issue | Detail |
|-------|--------|
| Sort/compare semantics | `utf8mb4_general_ci` vs `utf8mb4_unicode_ci` sorting differs slightly; acceptable for HRMS general text |
| Indexed VARCHAR length | No indexed `utf8mb4` `VARCHAR(>191)` columns found; index-length risk appears low |
| FK on string columns | 192 FKs found; all on integer columns — collation conversion did not require FK drops |
| DMS tables inside `hrms_db` | Converted because they live in the HRMS database and shared the `0900` problem |

---

## Changes applied

### Database (local `hrms_db`)

1. **Backup created:** `writable/backups/hrms_mysql_compat/hrms_db_pre_compat_20260826_103955.sql` (~11.6 MB)
2. **`ALTER DATABASE hrms_db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci`**
3. **`ALTER TABLE ... CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci`** on 212 base tables
4. **Restored intentional hash columns:**
   - `hrms_location_attendance_events.live_photo_sha256`
   - `hrms_location_attendance_events.evidence_hash`
   - kept as `ascii` / `ascii_bin`
5. **Recreated view** `hrms_v_daily_attendance` with explicit `utf8mb4_general_ci` on `check_in_display` / `check_out_display`

### Row-count verification (before = after)

| Table | Rows |
|-------|-----:|
| `hrms_users` | 38 |
| `hrms_daily_attendance` | 413 |
| `hrms_attendance_punches` | 79 |
| `hrms_departments` | 29 |
| `hrms_requests` | 20 |
| `hrms_payroll_runs` | 3 |
| `hrms_recruitment_candidates` | 21 |
| `hrms_exit_records` | 10 |

No data loss observed during conversion.

---

## Intentionally retained special collations

| Table | Column | Collation | Reason |
|-------|--------|-----------|--------|
| `hrms_location_attendance_events` | `live_photo_sha256` | `ascii_bin` | SHA-256 hex digest; case-sensitive/binary comparison |
| `hrms_location_attendance_events` | `evidence_hash` | `ascii_bin` | SHA-256 hex digest; case-sensitive/binary comparison |

---

## Old-server risks still unknown

Requires production output of:

```sql
SELECT VERSION();
```

Additional production checks recommended:

1. Confirm server supports `utf8mb4` (not legacy 3-byte `utf8`)
2. Confirm `utf8mb4_general_ci` exists (`SHOW COLLATION LIKE 'utf8mb4_general_ci';`)
3. Confirm `innodb_large_prefix`/index limits if production is very old (local audit found no risky indexed long VARCHAR columns)
4. Run `database/hrms_mysql_legacy_compatibility.sql` on staging first
5. Re-run verification queries from that file after import

---

## Deployment helper

Use:

```text
database/hrms_mysql_legacy_compatibility.sql
```

This script:

- Sets database default
- Converts only tables not already on `utf8mb4_general_ci`
- Restores `ascii_bin` hash columns
- Recreates the attendance daily view with legacy-safe derived collations
- Includes post-run verification queries (commented)

---

## Audit tooling used (local)

Read-only / maintenance helpers under `tests/hrms/`:

- `mysql_compat_audit.php`
- `mysql_compat_convert.php`
- `mysql_compat_fix_view.php`
- `mysql_compat_fix_remaining.php`

These are developer utilities, not production runtime code.

---

## Final validation summary

| Check | Result |
|-------|--------|
| DB default | `utf8mb4` / `utf8mb4_general_ci` |
| Base tables | 217 / 217 on `utf8mb4_general_ci` |
| Ordinary text columns | 1,277 / 1,277 on `utf8mb4_general_ci` |
| Special binary columns | 2 retained (`ascii_bin`) |
| HRMS SQL sources | No remaining `utf8mb4_unicode_ci` / `utf8mb4_0900_*` in scoped HRMS files |
| HRMS app config | `DBCollat` aligned to `utf8mb4_general_ci` |

**Local verdict:** normalized and ready for legacy deployment **with warnings** until production `SELECT VERSION();` is confirmed.
