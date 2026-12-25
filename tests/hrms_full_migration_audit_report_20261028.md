# HRMS Full Module Audit & Post-Factor/ERP Migration Repair Report

**Date:** 2026-10-28  
**Scope:** Entire HRMS application after Stages 1–3 Factor/ERP cutover  
**SQL migration required:** None  
**PHP target:** 7.4.33 compatible syntax (validated helpers/services; suite ran on CLI 8.2.31)  
**Regression suite:** `tests/hrms_migration_regression_suite.php` → **29 PASS / 0 FAIL / 2 BLOCKED**

---

## Shared migration root causes

1. **Canonical Factor brand/branch IDs cast with `(int)`** → `0`, emptying lists and failing gates.
2. **mysqli `bind_param('i', $brandId)`** on Factor string brands → coerced to `0`.
3. **Company-wide role/grant filters** requiring `branch_id IS NOT NULL` or exact branch match only → dropped NULL-branch roles/grants.
4. **Exit cutoff** read missing `external_user_id` while SQL selected `factor_user_id`.
5. **Roles location helper** queried non-existent `factor_db2.branches.factor_branch_id` and int-cast Factor `id`.
6. **Workforce plan lookup** used `? = 0` so Factor branch strings matched company-wide NULL plans.
7. **Dead ERP role-sync messaging** still referenced removed ERP role tables in user-facing copy.
8. **Cross-module blockers:** `messaging_db` and `tracking_db` still store `brand_id` as `bigint unsigned`.

---

## Module coverage matrix

| Module | Issues found | Fixes applied | Tests | Remaining blockers |
|---|---|---|---|---|
| Shell / Dashboard | Shell `(int)` brand zeros nav gates & `HRMS_ADMIN.brandId` | `index.php` Factor string brand + JSON context | PASS (static + DB employee counts) | None |
| Employees / Org / Depts / Designations | API `requireBrandId(): int`; branch `<option>` int casts; movement branch compare `> 0`; company verifier excluded NULL-branch owner/admin | `EmployeeBaseApiController`; movement service; employee views; `companyOrganizationVerifier` | PASS | None |
| Attendance | Branch filter options int-cast | monthly/manual/corrections/settings views | PASS (static) | None for HRMS scope |
| Field Operations | Boot context int brand/branch; Tracking summary int brand | FO page context strings; tracking summary fails closed with blocker flag | PASS / BLOCKED | **Tracking bigint brand_id** |
| Payroll | No HIGH int-brand API casts found; filters use Factor helpers | No calculation changes | PASS (schema presence) | None confirmed |
| Careers / Recruitment | Offer `bind_param ii` / unquoted brand SQL; workforce `? = 0`; onboarding JS `Number(branch)` | OfferModel; WorkforcePlanningService; recruitment views | PASS | None |
| Exit | `external_user_id` missing; company-wide grant exclusion; dashboard `numberValue(branch_id)` | ExitAccessService; dashboard scope display | PASS | None for cutoff identity |
| Employee Relations / HrCases | No HIGH brand-int API casts; referral uses Factor helpers | No critical change | PASS (audit) | None |
| Requests | Brand via FactorOrganizationKey | No critical change | PASS (audit) | None |
| Performance / PMS | `brandId(): int`; appraisal formatters int brand; calibration brand cast | PerformanceApiController; Appraisal* formatters/calibration | PASS | None |
| Messages | Shell cast + Messaging bigint | Skip bind/publish; log Factor brand | **BLOCKED** | **Messaging bigint brand_id** |
| Settings / Roles | Location helper wrong column/int; ERP role-table success copy; branch UI int ids | HRMSRolesModel; company-wide role load in HRMSBaseModel; branches view; access copy | PASS | Settings POST to ERP branches remains Factor-owned (hard 403) — UX residue only |
| Appraisals (legacy) | Formatter brand int casts | AppraisalBase/Outcome/Calibration | PASS | Cutover services still hardcode legacy brand `1` (intentional one-time tools) |
| Logs / WorkHive / Appreciation | No Factor int-brand HIGH hits in scan | No change | PASS (audit) | WorkHive nav hidden by design |

---

## Changed source files (deployment patch)

See Downloads ZIP `_patch_docs/CHANGED_FILES.txt`. Core set:

- `API/V1/HRMS/Employees/EmployeeBaseApiController.php`
- `API/V1/HRMS/Performance/PerformanceApiController.php`
- `app/Models/HRMS/HRMSBaseModel.php`
- `app/Models/HRMS/HRMSEmployeeModel.php`
- `app/Models/HRMS/HRMSRolesModel.php`
- `app/Models/HRMS/HRMSFieldOperationsModel.php`
- `app/Models/HRMS/Recruitment/OfferModel.php`
- `app/Models/HRMS/Appraisals/AppraisalCalibrationModel.php`
- `app/Models/HRMS/Appraisals/AppraisalOutcomeModel.php`
- `app/Models/HRMS/Appraisals/AppraisalBaseModel.php`
- `app/Services/HRMS/Employees/SimpleEmployeeMovementService.php`
- `app/Services/HRMS/Employees/EmployeeAccessReverificationService.php`
- `app/Services/HRMS/ExitManagement/ExitAccessService.php`
- `app/Services/HRMS/Recruitment/WorkforcePlanningService.php`
- `app/Views/Hrms/index.php`
- Views: messages, field-operations, employees/*, attendance/*, organization/*, settings/branches, recruitment/*, exit/dashboard

**Not modified:** Factor Control Center, ERP Core authorization, Messaging, Tracking.

---

## Numeric brand/branch conversions corrected (representative)

| Location | Before | After |
|---|---|---|
| EmployeeBaseApiController::requireBrandId | `(int) getHrmsBrandId(): int` | `FactorOrganizationKey::id(...): string` |
| PerformanceApiController::brandId | `(int)` | Factor string |
| Views/Hrms/index.php | `(int) $brand_id` / JS numeric | Factor string + json_encode |
| Branch `<option value>` (many views) | `(int) $branch['id']` | `FactorBranchId::normalize` |
| OfferModel binds / markViewed | `ii` / raw concat | `si` / prepared `si` |
| Appraisal formatters | `(int) brand_id` | FactorOrganizationKey |
| Roles location helper | wrong column + `(int) id` | `branches.id` string |
| Movement dept branch check | `$departmentBranch > 0` | normalize + `!== ''` |

---

## Removed ERP table dependencies corrected

| Item | Status |
|---|---|
| Live queries to erp_roles / erp_user_roles / erp_role_permissions / erp_brands / … | None live in HRMS paths |
| HRMSRolesModel sync bodies | Already early-return no-ops; user message cleaned |
| Access reapply copy claiming “ERP role grants” | Updated to module access wording |
| ERP Core / restored tables | Not restored (by design) |

---

## Authorization / manager-scope corrections

- Company-wide `hrms_user_roles` (`branch_id` NULL) included when branch context is set (`HRMSBaseModel::getHrmsUserRoles` / `getHrmsUserPermissions`).
- Owner/admin company verifier no longer requires non-empty branch grant.
- Exit ERP brand resolution includes company-wide grants.
- PMS `listDirectReports` / permission service already Factor-safe; API brand scope no longer zeroed.
- Employee movement cross-branch validation restored for Factor branch strings.

---

## Cross-module blockers

1. **Messaging** — `messaging_db.*.brand_id` is `bigint unsigned`. HRMS Messages bind/publish skipped to avoid zeroing Factor brands. Requires Messaging migration (out of scope).
2. **Tracking / Live Tracking summary** — `tracking_db.*.brand_id` is `bigint unsigned`. Field Ops HRMS lists use Factor strings; Tracking session summary fails closed until Tracking migrates.

---

## Database SQL

**None required.** No schema change to `hrms_db` for these repairs.

---

## Safe deployment

1. Deploy the patch ZIP preserving paths under the web root.
2. Do **not** deploy the test suite as application code (keep under `tests/` only if desired).
3. Run: `php tests/hrms_migration_regression_suite.php`
4. Smoke on PHP 7.4: shell load, employee directory, PMS team, attendance filters, recruitment offer view, exit cutoff preflight, settings roles.
5. Expect Messages / Tracking live-summary to remain limited until those modules migrate.

---

## Remaining unresolved

- Messaging Factor brand identity (BLOCKED)
- Tracking Factor brand sessions summary (BLOCKED)
- Settings branches UI still shows Factor-owned sync affordances that API 403s (LOW UX)
- Legacy ArcticFox/LegacyDepartment cutover services still keyed to historic numeric brand `1` (one-time tools; leave)
- Browser E2E not executed in this pass (API/DB/static regression only)
