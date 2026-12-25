# ERP Module Access Comparison & HRMS Employee Create Verification

**Date:** 2026-10-27  
**Scope:** Local AMPPS only. Server SQL used for comparison only — local `erp_user_module_access` was **not** replaced.

## 1. Server-reference vs local comparison

| Metric | Count |
|--------|------:|
| Local grants (before cleanup) | 32 |
| Server dump rows parsed | 92 |
| Server Artic Fox mapped (legacy brand `1` → `BR26W3Z5V8AD`) | 69 |
| Matched same status+level (key: user/brand/branch/module) | 26 |
| Level/status conflicts | 1 |
| Local-only grants | 5 |
| Server-only Artic Fox (not imported) | 42 |
| Server-only other orgs (not imported) | 23 |
| Invalid company/branch refs (local) | 0 |

**Conflict (retained local, not overwritten):**

| Key | Local | Server |
|-----|-------|--------|
| `2\|BR26W3Z5V8AD\|BH26NDX76FG5\|hrms` | manager | viewer |

**Mapping note:** Server dump uses legacy bigint `brand_id`/`branch_id`. Only brand `1` was mapped to `BR26W3Z5V8AD`. Branch map (best-effort): `1`→Main Factory `BH26NDX76FG5`, `2`→Corporate `BH26DLHS95Z5`, `3`→Manufacturing `BH26E6Y2K6KY`. Other server brands are reference-only.

Artifacts: `comparison_summary.json`, `conflicts.json`, `local_only.json`, `server_only_*.json`, `retain_grants.json`, `confirmed_demo_deletes.json`.

## 2. Demo grants removed

Backup: `backups/erp_access_related_before.sql`, `backups/hrms_employee_related_before.sql`, archive table `erp_db._erp_user_module_access_demo_deleted_20261027`.

| ID | user_id | module | Reason |
|----|--------:|--------|--------|
| 15, 16 | 207 | production, inventory | `production.user@demo.com` demo identity |
| 25 | 1002 | hrms | `@efactor-payroll-demo.local` |
| 54 | 280 | hrms | Display name `Test EMP` fixture |
| 58, 61, 63, 65, 66 | 9103–9109 | hrms | `@efactor-payroll-demo.local` |
| 73, 74, 75 | 353, 352, 351 | hrms | FoundVal test-fixture display names |
| 11023 | 9108 | inventory | demo.local inventory grant |
| 11071 | 74 | inventory | demo.local inventory grant |
| 11076 | 2 | hrms | Multi-branch stabilization test side-effect (Corporate manager for user 2) |

**Not deleted:** ERP user identities, brand memberships, roles (except incidental cleanup of fixture-only rows created during tests). AUTO_INCREMENT left at `11077` (not reset).

## 3. Valid grants retained (17)

Owner 177 (inventory/procurement/finance/hrms/project_management/dms/asset_management); user 2 Factory HRMS manager + asset operator; user 6 suspended HRMS viewer + asset viewer; viewers 173, 178, 184, 219, 240; user 219 inventory admin.

All on brand `BR26W3Z5V8AD` with authorized Factor branches.

## 4. Before / after counts

| | Before | After |
|--|-------:|------:|
| `erp_user_module_access` rows | 32 | 17 |
| Active | 31 | 16 |
| Suspended | 1 | 1 |
| Deleted (archived) | — | 15 |

## 5. Employee creation workflow audit

**Path:** `HRMSEmployeesApiController::create` → `EmployeeProfileService::createEmployee` → `HRMSEmployeeModel` (+ lock) → job history (`EmployeeJobAssignmentService`) + branch assignments (`EmployeeBranchAssignmentService`) in one mysqli transaction → post-commit invitation / `EmployeeDigitalAccessService::setAccess` → `ErpFactorUserProvisionService::provisionEmployeeHrmsAccess`.

| Check | Result |
|-------|--------|
| Brand ID canonical (`FactorOrganizationKey` rejects pure ints) | OK |
| Branch/dept/designation brand + branch/dept cohesion | OK via `assertOrgRefsInBrand` |
| Single transaction for mandatory HRMS records | OK |
| Duplicate Save / code conflict | No second row; recent same-person+code now reuses |
| Provisional unverified create | OK |
| Invitation failure after create | Non-transactional; employee kept |
| ERP access failure after create | Caught in controller; employee kept |
| Safe retry Save & Enable Access | OK (idempotent ESS grant) |
| No silent Owner/Admin elevation | OK (blocked); viewer/manager preserve-or-set fixed |
| Identity relink protected (`confirm_replace` + detach compensate) | OK |

## 6. Defects fixed

1. **`ErpFactorUserProvisionService`**: `ensureModuleAccess` and employee HRMS grant UPDATE no longer silently overwrite an existing *active* higher (or equal) `access_level` — preserves level on retry/upsert (`preserveAccessLevel`).
2. **`HRMSEmployeeModel::findEmployeeCreateConflict`**: recent same-person create with matching employee code reuses without requiring `create_request_id` (safer double-Save).

No incremental schema changes required (indexes/uniques already adequate).

## 7. Fixture scenarios A–I

Script: `tests/hrms/hrms_employee_create_access_fixtures_test.php`  
Result: **15 PASS / 0 FAIL** (see `fixture_results_*/results.json`).

Disposable `FIXCREATE_*` employees and any grants inserted during the run were removed. Retained grant count stayed **17**. No `factor_db2` writes. Legitimate users’ permissions unchanged.

## 8. Rollback

```sql
-- Restore deleted demo grants from archive (does not touch retained rows)
INSERT INTO erp_db.erp_user_module_access
SELECT * FROM erp_db._erp_user_module_access_demo_deleted_20261027
ON DUPLICATE KEY UPDATE id=id;

-- Or full table restore from backup:
-- mysql -uroot erp_db < writable/erp_access_cleanup_20261027/backups/erp_access_related_before.sql
```

Code rollback: restore prior versions of:

- `app/Services/ERP/ErpFactorUserProvisionService.php`
- `app/Models/HRMS/HRMSEmployeeModel.php`
