# HRMS Roles — Duplicate Assignments Fix

**Date:** 2026-11-23  
**Database:** local `hrms_db` (Artic Fox `BR26W3Z5V8AD` only)  
**Production note:** MH Enterprise (`BR26T46A378J`) users 3396–3398 are **not** present locally; use Preflight/Reconciliation on the server copy.

---

## 1. Root cause

1. **Permission resolution unioned every `status='active'` role**, not only the primary. Stale Manager/HR rows still elevated access.
2. **User Access list called `retireDuplicatePrimaryRoles()` on every page load** (write-on-read), guessing “newest id wins” without admin confirmation for distinct roles.
3. **`UNIQUE (brand_id, branch_id, user_id, role_id)` treats each `NULL` branch as distinct** in MySQL 5.7, so brand-wide duplicates could accumulate.
4. **Assign path** could leave non-primary active leftovers and was not fully idempotent for repeated same-role saves under concurrent/branch churn.

## 2. Selected role model

**One effective active primary role per HRMS user per brand.**

- User Access shows a single Primary Role selector — matches this model.
- Branch value on the primary row records Factor branch context (`All branches` or a concrete branch id).
- Saving a primary role deactivates all other active assignments for that user/brand.
- Legitimate historical rows are kept as `inactive` (not deleted).
- Factor ownership remains authoritative; HRMS roles never promote Factor Owner.

## 3. Findings by brand (local)

| Brand | Multi-primary conflicts | Duplicate active same-role | Notes |
|-------|-------------------------|----------------------------|-------|
| `BR26W3Z5V8AD` (Artic Fox) | 0 | 0 after normalize | Local already mostly clean; NULL/empty branches normalized in smoke |
| `BR26T46A378J` (MH Enterprise) | n/a locally | n/a | Users 3396/3397/3398 **absent** on local DB |

### Ambiguous (production review required)

From the November 23 server export (re-check IDs on target before acting):

| User | Issue |
|------|--------|
| 3397 Mounika Kavati | Multiple active primaries (Manager + HR) — **do not auto-pick** |
| 3398 Hetal Nasit | Employee + HR both primary — **do not auto-pick** |
| 3396 Chaya R | Single Employee — preserve unless new audit finds conflict |

## 4. Backend code changes

| File | Change |
|------|--------|
| `app/Models/HRMS/HRMSRolesModel.php` | Removed write-on-read; deterministic primary join; rewritten `assignUserRole` (transaction, lock, idempotent same-role, deactivate others); `reconcileDuplicatePrimaryRoles()` for explicit same-role dedupe only |
| `app/Models/HRMS/HRMSBaseModel.php` | `getHrmsUserPermissions` / `getHrmsUserRoles` use **primary only** + newest-primary subquery; safer `assignLocalOwnerRole` |
| `app/Services/HRMS/Employees/EmployeeDigitalAccessService.php` | Deactivate all actives before set; primary-only reads |
| `app/Services/HRMS/Employees/EmployeeAccessReverificationService.php` | Primary-only role check |
| `app/Services/HRMS/Employees/EmployeeBranchAuthorizationService.php` | Primary-only admin role proof |
| `app/Services/HRMS/HrCases/HrCaseDecisionService.php` | Primary-only permission proof |
| `app/Models/HRMS/HrCases/HrCaseModel.php` | Primary-only approve existence check |

## 5. Permission-resolution changes

Effective HRMS feature permissions now derive from:

1. The single newest **active primary** assignment for the user/brand (and allowed branch scopes).
2. Then user-level overrides (`hrms_user_permission_overrides`).
3. Factor/ERP entitlement remains a separate gate (Owner/Admin from Factor, not HRMS role labels).

## 6. Frontend changes

`app/Views/Hrms/pages/roles-permissions.php` (User Access):

- Disable Save while the request is in flight.
- Prevent double-click duplicate submissions.
- Keep existing layout/tabs; toast success/error unchanged via `updateFromResponse`.

## 7. Local records corrected

- Normalized `NULL`/empty `branch_id` → `All branches` during smoke.
- Verified same-role / role-change / reverse-change leave one active primary.
- No MH Enterprise rows to modify locally.

## 8. Records preserved

- Inactive historical assignments retained.
- Audit table structure unused for destructive cleanup.
- No `hrms_users` deletes; no Factor ID changes; no ownership changes.

## 9. Ambiguous assignments requiring confirmation

On production/server DB after Preflight:

- Confirm intended primary for **3397** and **3398**.
- Then Save via User Access (preferred) or a reviewed one-off UPDATE.
- Do not run blind “keep max(id)” across distinct role_keys.

## 10. SQL files

| File | Purpose |
|------|---------|
| `docs/sql/hrms_roles_20261123/HRMS_Role_Assignment_Preflight.sql` | Read-only conflict detection |
| `docs/sql/hrms_roles_20261123/HRMS_Role_Assignment_Reconciliation.sql` | Normalize branches; deactivate duplicate **same-role** actives; clear inactive primaries; **skips** distinct-role conflicts |
| `docs/sql/hrms_roles_20261123/HRMS_Role_Assignment_Verification.sql` | Post-check queries |

## 11. Tests executed

`php writable/tests/hrms_roles_assignment_smoke.php`

```
SMOKE_OK pass=12 fail=0
```

Covered: multi-primary preflight, branch normalize, repeated same-role, Employee→Manager→Employee, stale role inactive, primary-only permission SQL, MH absence, brand scan.

Not executed here: live browser User Access UI, concurrent HTTP stress, production DB apply.

## 12. Remaining issues

1. Production MH conflicts need human role confirmation.
2. MySQL 5.7 cannot add a partial unique index on “one active primary”; enforcement is application + reconciliation.
3. Some secondary modules (e.g. Performance HR pickers) may still list `status=active` without `is_primary` for **directory** purposes; authorization-critical paths above were updated.
4. Optional physical DELETE of redundant inactive duplicates is not included (history preserved).

## 13. Production deployment procedure

1. Deploy HRMS code files listed in §4 and §6 (no `.env`, no DB dumps, no uploads).
2. Backup `hrms_db`.
3. Run **Preflight** on server; export conflict report for admins.
4. Run **Reconciliation** (same-role / NULL branch only).
5. Run **Verification**.
6. For remaining multi-role primaries (3397/3398 if still present), confirm intended role → Save in User Access.
7. Smoke: repeated Save, role change, reverse change, reload (no DB writes on load), Factor Owner unchanged.

---

## Acceptance mapping

| Requirement | Status |
|-------------|--------|
| Consistent effective primary in User Access | Yes |
| Repeated Save no duplicate effective assignment | Yes (code + smoke) |
| Role change revokes stale privileges | Yes (primary-only permissions) |
| Branch context preserved on primary row | Yes (`All branches` / Factor branch) |
| Page load never silently repairs DB | Yes |
| Audit history preserved | Yes |
| Factor ownership authoritative | Unchanged |
| Production migration not auto-run | Yes |
