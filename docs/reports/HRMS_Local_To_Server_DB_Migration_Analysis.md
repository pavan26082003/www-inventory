# HRMS Local-to-Server Database Migration Analysis

**Date:** 2026-11-23  
**Local dump:** `hrms_db (17).sql` (MySQL 8.0.46 reference)  
**Server dump:** `hrms_db (18).sql` (production export; MySQL 5.7.44 target)  
**Collation standard for production DDL:** `utf8mb4_unicode_ci`  
**Production DB target:** `hrms_db` only  
**Factor sync:** intentionally excluded (`factor_db2` local vs `factor_db1` production)

---

## Verdict

Independent schema comparison confirms **9 missing tables** and **4 missing columns** on the server relative to the latest local HRMS code. No type/null/default/index mismatches on shared tables. Staging migration from the server dump succeeded twice (idempotent), preserved all operational row counts, used only `utf8mb4_unicode_ci`, and did not import local demo data or touch Factor.

**Deliverables (manual production execution only):**

| File | Role |
|------|------|
| `docs/sql/server_migration_20261123/HRMS_Server_Preflight_Check.sql` | Read-only preflight |
| `docs/sql/server_migration_20261123/HRMS_Server_Final_Schema_Update.sql` | Schema migration |
| `docs/sql/server_migration_20261123/HRMS_Server_Post_Migration_Verification.sql` | Post checks |
| `docs/sql/server_migration_20261123/schema_diff.json` | Machine-readable diff |

Production was **not** modified by this work.

---

## 1. Complete local/server schema comparison

| Metric | Local `(17)` | Server `(18)` |
|--------|--------------|---------------|
| MySQL version (dump origin) | 8.0.46 | 5.7.44 |
| Base tables | 309 | 300 |
| Views (`hrms_v_*`) | 0 | 4 (in dump; join `factor_db1`) |
| Object count (tables + views) | 309 | 304 |
| Collation on new local objects | some `utf8mb4_0900_ai_ci` | N/A |
| Server dump collation usage | — | `utf8mb4_unicode_ci` (2279 hits); **0** `0900` |

**Shared tables:** column types, nullability, defaults, and indexes match (0 diffs in `schema_diff.json`).

**Server has more business data than local:**

| Entity | Server staging | Local ref |
|--------|----------------|-----------|
| Employees (`user_type=employee`) | 70 | 55 |
| Salary structures | 84 | 54 |
| Users total | 77 | (lower) |
| Daily attendance | 2239 | — |
| Payroll runs / items / payslips | 2 / 42 / 4 | — |

Replacing production tables with local data would lose employees and salary history. Local dump is used as **schema reference only**.

---

## 2. Missing server tables (9)

Verified against dumps and current application code:

1. `hrms_company_documents`
2. `hrms_company_document_versions`
3. `hrms_company_document_views`
4. `hrms_company_document_acknowledgments`
5. `hrms_company_document_notifications`
6. `hrms_company_document_publish_events`
7. `hrms_employee_statutory_profiles`
8. `hrms_employee_statutory_audit`
9. `hrms_payroll_payslip_preferences`

These cover Company Documents & Policies, Employee statutory profiles, and Payslip Management preferences. No additional local-only HRMS base tables were found beyond this set.

---

## 3. Missing server columns (4)

| Table | Column | Type | Nullable |
|-------|--------|------|----------|
| `hrms_payroll_runs` | `payslip_template_key` | `varchar(20)` | YES |
| `hrms_payslips` | `template_key` | `varchar(20)` | YES |
| `hrms_payslips` | `template_version` | `varchar(10)` | YES |
| `hrms_payslips` | `document_sha256` | `char(64)` | YES |

Code (`HRMSPayrollModel`) already guards missing columns and tables; after migration, template selection and PDF hash metadata work without fabricated history.

---

## 4. Index and foreign-key differences

- **Indexes on shared tables:** no missing/extra index diffs in the automated compare.
- **New objects:** migration creates PKs/unique/ordinary indexes required by company-doc, statutory, and preference tables (verified in post-migration `INDEX_CHECK`).
- **FK local-only / Factor-coupled:**  
  `fk_hrms_work_location_settings_branch` → `factor_db*.branches`  
  - Present in local dump (Factor `factor_db2` context).  
  - Present in server dump as `REFERENCES factor_db1.branches(id)` (line ~26012).  
  - Staging import fails without `factor_db1` (expected).  
  - **Not added or altered by migration.** HRMS continues to use Factor HTTP APIs for identity/company access; do not couple migration to Factor table layout.

---

## 5. MySQL 5.7 compatibility corrections

| Issue | Handling |
|-------|----------|
| `utf8mb4_0900_ai_ci` (MySQL 8-only) | All new DDL uses `utf8mb4_unicode_ci` |
| No `ADD COLUMN IF NOT EXISTS` on 5.7 | Guarded dynamic SQL via `information_schema` + `PREPARE` |
| Qualified `` `hrms_db`.`table` `` in dynamic ALTER | Avoided; uses current `DATABASE()` + unqualified table names |
| `CREATE TABLE IF NOT EXISTS` | Idempotent table create |
| Views / Factor | Not rewritten; production keeps `factor_db1` |

Staging ran on Ampps MySQL 8.0.46 against a server-dump schema; SQL itself avoids 8-only syntax so production 5.7.44 can execute the same files.

---

## 6. Existing server records preserved

Staging before/after (clean re-import of `(18)`, then migrate ×2):

| Metric | Before | After |
|--------|--------|-------|
| `hrms_users` | 77 | 77 |
| Employees | 70 | 70 |
| Salary structures | 84 | 84 |
| Daily attendance | 2239 | 2239 |
| Payroll runs | 2 | 2 |
| Payroll items | 42 | 42 |
| Payslips | 4 | 4 |

`COUNTS_UNCHANGED OK`. Orphan payslip/item checks remained 0. No truncate, no demo import, no ID remapping.

---

## 7. Server-only objects preserved

Four attendance views exist in the server dump and are **not** in local:

- `hrms_v_attendance_corrections`
- `hrms_v_daily_attendance`
- `hrms_v_manual_attendance_items`
- `hrms_v_monthly_attendance_summaries`

Each joins `factor_db1.branches` (and related HRMS tables), `DEFINER=root@localhost`, `SQL SECURITY DEFINER`.

**Migration does not DROP, CREATE, or rewrite these views.**  
On local staging, views are `MISSING` because `factor_db1` is absent—expected and acceptable for staging. On production they must remain as deployed.

---

## 8. Data backfills required

| Backfill | Status | Rule |
|----------|--------|------|
| Payslip preferences | **Safe optional seed** in migration | `INSERT … SELECT DISTINCT brand_id` from existing `hrms_payroll_runs` where preference missing; template `classic` only. Staging result: **2 rows** (`BR269RFS4LKP`, `BR26W3Z5V8AD`). |
| `payslip_template_key` / payslip template fields / `document_sha256` | **NULL left as-is** | Existing runs/payslips stay NULL; app fills on new generate/release. Staging: 2 runs NULL key; 4 payslips NULL template/hash. |
| Statutory profiles | **Not auto-populated** | Would fabricate PF/ESI/enrollment. Admins configure via Employee Setup. Staging count: **0**. |
| Company documents | **Empty tables only** | No local policies imported; no auto-ack. Staging documents: **0**. |
| Bank / identity / payments / release flags | **Not backfilled** | No invention of bank details, payment completion, or payslip release. |

Administrator follow-up after deploy:

1. Confirm payslip template preference per brand (defaults to classic where payroll already exists).
2. Complete statutory profiles in Employee Setup where payroll readiness requires them.
3. Publish Company Documents & Policies as needed (empty until content is created in production UI).

---

## 9. Factor-related differences deliberately excluded

| Topic | Action |
|-------|--------|
| `factor_db2` (local) vs `factor_db1` (prod) | No sync |
| Factor users / brands / memberships / Owner | Untouched |
| Control Center / ERP DBs | Untouched |
| View SQL `factor_db1` references | Preserved; not rewritten to `factor_db2` |
| Cross-DB FK to Factor `branches` | Not created/altered by this migration |
| Unauthorized Factor identities in HRMS | Preserve HRMS row; report; do not invent replacements |

HRMS continues to authorize via Factor HTTP APIs.

---

## 10. Existing Owner role concerns (report only; unchanged)

Preflight flagged (server dump data):

| id | display_name | user_type | status | factor_user_id |
|----|--------------|-----------|--------|----------------|
| 1 | Praful Shah | brand_admin | active | 177 |
| 3378 | Owner | system | active | 715 |
| 3380 | Owner | system | active | 766 |
| 3381 | Owner | system | active | 743 |
| 3393 | Owner | system | active | 712 |
| 3394 | Owner | system | active | 788 |
| 3395 | Owner | system | active | 794 |

These likely relate to historical ownership / Control Center changes. **Migration does not delete them, does not grant Owner from HRMS admin rows, and does not change Factor Owner assignments.** Treat Owner reconciliation as a separate Factor-authoritative task.

---

## 11. Exact SQL changes

### A) Create 6 company-document tables  
`hrms_company_documents`, `_versions`, `_views`, `_acknowledgments`, `_notifications`, `_publish_events`  
Engine InnoDB, `utf8mb4_unicode_ci`, indexes/uniques as in local schema (0900 collation rewritten).

### B) Create statutory tables  
`hrms_employee_statutory_profiles`, `hrms_employee_statutory_audit`

### C) Create  
`hrms_payroll_payslip_preferences` (unique on `brand_id`)

### D) Guarded ADD COLUMN  
- `hrms_payroll_runs.payslip_template_key`  
- `hrms_payslips.template_key`  
- `hrms_payslips.template_version`  
- `hrms_payslips.document_sha256`

### E) Optional preference seed  
Classic template for brands that already have payroll runs and no preference row.

### Explicitly not done  
- No DROP of server views  
- No Factor DDL/DML  
- No demo employee/payroll/attendance/document import  
- No truncate of populated tables  
- No `fk_hrms_work_location_settings_branch` changes  

---

## 12. Actual staging test results

**Environment:** Ampps local MySQL 8.0.46  
**Database:** `hrms_db_server_stage` (fresh import of `hrms_db (18).sql` with `--force`; view create failed without `factor_db1`—preserved policy)  
**Runner:** `writable/tests/hrms_run_server_migration_staging.php`

| Step | Result |
|------|--------|
| Fresh import | 300 base tables, 77 users |
| Preflight | 9 tables MISSING, 4 columns MISSING |
| Migration run 1 | `MIGRATION_COMPLETE`, exit 0 |
| Migration run 2 | Column skips (`skip …`), `MIGRATION_COMPLETE` — idempotent |
| Verification | All required tables/columns **PASS**; collation **PASS** (no 0900) |
| Counts | Unchanged |
| Schema objects | **OK** |
| Preference seed | 2 rows |

**Application flow limitation on staging:** full Factor login/authorization against production `factor_db1` identities cannot be completed locally without Factor API/prod Factor DB. No fake ownership was created to force a pass. Schema readiness for Employee Setup, Payroll, Payslips, Company Documents, Recruitment, and related modules is covered by table/column presence matching code expectations.

---

## 13. Preflight results (staging baseline)

- MySQL version gate: `OK_STAGING_OR_LOCAL_8` (production expect `OK_PRODUCTION_EXPECTED` on 5.7.x)
- Missing tables: all 9 `MISSING` before first migrate
- Missing columns: all 4 `MISSING`
- Server views: `MISSING` on staging (expected); must show as VIEW on production
- Owner-like users: listed above
- Payslip/payroll orphans: 0

---

## 14. Post-migration verification results (staging)

- Required tables: **PASS** + `utf8mb4_unicode_ci`
- Required columns: **PASS**
- Collation guard: **PASS**
- Indexes: present for company docs + preferences
- Record counts: unchanged vs preflight
- Orphans: 0
- Company docs empty: 0/0/0/0 (correct)
- Server views: still missing only on staging

---

## 15. Deployment instructions (manual)

1. **Backup** production `hrms_db` (mysqldump + confirm restore tested).
2. **Capture pre-migration counts** (or run preflight and save output).
3. Run **`HRMS_Server_Preflight_Check.sql`** on production `hrms_db`. Confirm expected MISSING tables/columns; confirm `hrms_v_*` views exist; note Owner-like rows.
4. Run **`HRMS_Server_Final_Schema_Update.sql`**.
5. Run **`HRMS_Server_Post_Migration_Verification.sql`**. Compare counts to step 2; all REQUIRED_* must PASS; collation must not be 0900.
6. Deploy latest HRMS application code ZIP **excluding**: SQL dumps, docs, DB configs, `.env`/secrets, local uploads, temp test artifacts. Ship SQL **separately**.
7. Clear applicable application caches.
8. Smoke-test: login/auth (Factor), Employee Directory/Details/Setup, Attendance, Payroll readiness/calc, Payslip Management, Company Documents, Recruitment, My Profile, Notifications.
9. Confirm existing employees, attendance, and payroll/payslips still load.

---

## 16. Rollback plan

MySQL DDL is generally **not** transactional. Prefer restore-from-backup for full rollback.

| Change | Rollback (if needed without full restore) |
|--------|-------------------------------------------|
| New empty company-doc / statutory / preference tables | `DROP TABLE` only if still empty / unused in prod UI |
| Preference seed rows | `DELETE` preference rows created at migrate time (by brand_id) if unwanted |
| Added nullable columns on `hrms_payroll_runs` / `hrms_payslips` | `ALTER TABLE … DROP COLUMN` only if no production writes depend on them; safer to leave nullable columns |
| Server views | Never dropped by this migration — no view rollback needed |
| Factor / Owner | No changes — nothing to roll back |

**Primary rollback:** restore the pre-migration `hrms_db` backup, then redeploy previous application build if code was already switched.

---

## 17. Remaining risks

1. **Statutory profiles empty** until admins enter real data — payroll readiness may prompt setup for employees without profiles (code already handles absence).
2. **Historical payslips** lack `template_*` / `document_sha256` until regenerated — download of old PDFs relies on existing file paths, not new hash columns.
3. **Owner/system rows** still present — access must be validated in Factor, not assumed from HRMS labels.
4. **Staging cannot prove Factor auth** end-to-end against `factor_db1`.
5. **Production MySQL 5.7** should be used for a final dry-run if available; staging validated SQL compatibility but ran under 8.0.46.
6. **Cross-DB Factor FK** on work locations remains environment-specific; do not “fix” by pointing at local Factor.
7. **Re-running migration** is safe for schema (idempotent); preference seed will not duplicate brands (LEFT JOIN guard).

---

## Acceptance checklist

| Criterion | Status |
|-----------|--------|
| Server schema supports latest HRMS code | Yes (after applying SQL) |
| Existing employee/attendance/payroll data intact | Yes (staging proven) |
| No local test records imported | Yes |
| No Factor DB modifications | Yes |
| No Owner access changes | Yes |
| No drop of server-only attendance views | Yes |
| No automatic production DB operations | Yes |

---

## Appendix — File locations

```
docs/sql/server_migration_20261123/
  HRMS_Server_Preflight_Check.sql
  HRMS_Server_Final_Schema_Update.sql
  HRMS_Server_Post_Migration_Verification.sql
  schema_diff.json

docs/reports/
  HRMS_Local_To_Server_DB_Migration_Analysis.md

writable/tests/
  hrms_run_server_migration_staging.php   (local staging only; not for production)
```
