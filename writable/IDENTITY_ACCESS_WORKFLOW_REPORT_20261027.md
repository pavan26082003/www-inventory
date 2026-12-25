# Factor → ERP → HRMS Identity & Access Workflow Report

**Date:** 2026-10-27  
**Environment:** Local AMPPS (PHP CLI 8.2; app target PHP 7.4-compatible code)  
**Scope:** Control Center company onboarding, ERP grants, HRMS first-login provisioning, employee create/enable access, login gates, multi-branch permissions

---

## 1. Root-cause report

| # | Issue | Cause | Fix |
|---|--------|--------|-----|
| 1 | Enable Access rejected valid Factor branches | `EmployeeDigitalAccessService` used `$hrmsBranchId <= 0` after reading alphanumeric `BH…` IDs. On PHP 7.4/8 string→int coercion makes the check fail closed incorrectly. | Compare with `FactorBranchId::normalize(...) === ''` |
| 2 | New company branches stored wrong company key | `createBranch` overwrote canonical `brand_id` with numeric `brands.id` | Persist `factorBrandCode()` / `brands.brand_id` only |
| 3 | Default HO branch create reported failure after success | `insertRow` can return alphanumeric Branch ID; `if ($insertOk > 0)` coerces `BH…` to `0` | Treat non-empty insert / `branchIdExists` as success |
| 4 | New company had no HO / owner seed | `createBrand` stopped after Factor brand insert | Auto `ensureDefaultHeadOfficeBranch` + `ensureOwnerCompanyAccessSeed` |
| 5 | Control Center access did not authorize HRMS login | `saveUserModuleAccess` / `replaceUserBrandAccess` wrote only `factor_db2.access`; HRMS uses `erp_user_module_access` | `syncErpModuleGrantsFromAccess` via `ErpFactorUserProvisionService` |
| 6 | HRMS-disabled employee could still enter | Login gate treated any active non-admin user as loginable; ignored `can_login` | Employees require `status=active` **and** `can_login=1`; system/brand_admin still ERP-driven |
| 7 | Multi-branch primary role pick ignored branch | `getUserPermissions` subquery selected primary role by brand/module only | Add `ur2.branch_id = ur.branch_id` |
| 8 | Owner/Admin first HRMS actor missing branch | `provisionAuthorizedErpActor` inserted system user without branch | Copy Factor branch from ERP context |
| 9 | Client could influence create brand | Employee create accepted client brand fields | Strip client brand keys; force `getHrmsBrandId()`; validate branch belongs to company |
| 10 | Owner grant demotion risk on re-grant | Existing preserve logic in provisioner (prior fix) | Re-verified: viewer re-sync does not demote owner |

No redundant `hrms_brands` / `hrms_branches` tables were recreated. October 27 multi-branch migrations were not reverted.

---

## 2. Changed files

| Path | Module | Reason |
|------|--------|--------|
| `app/Services/HRMS/Employees/EmployeeDigitalAccessService.php` | HRMS | Alphanumeric branch validation for enable/repair access |
| `app/Controllers/HRMS/HRMSBaseController.php` | HRMS | Employee `can_login` gate |
| `app/Models/HRMS/HRMSBaseModel.php` | HRMS | First-login actor gets Factor branch |
| `app/Models/ERP/ERPBaseModel.php` | ERP | Branch-scoped primary role + override brand key |
| `app/Models/ControlCenter/ControlCenterModel.php` | Factor/CC | Canonical branch brand, HO bootstrap, ERP grant sync, BH insert success check |
| `API/V1/HRMS/HRMSEmployeesApiController.php` | HRMS | Server-side brand authority + branch validation on create |
| `tests/hrms/hrms_identity_access_workflow_test.php` | Tests | Integration coverage A/B/C/F/G |

---

## 3. Database changes

**No schema migration required.**  
Operational data written only through existing tables (`factor_db2.brands/branches/access/subscriptions`, `erp_user_*`, `hrms_users`). Disposable workflow-test companies are cleaned up by the test harness.

---

## 4. Test results

Script: `tests/hrms/hrms_identity_access_workflow_test.php`  
Latest run: **11 PASS / 0 FAIL / 0 BLOCKED**

| Scenario | Result |
|----------|--------|
| A New company + Head Office + owner access seed | PASS |
| A ERP HRMS owner grant sync | PASS |
| A Owner not demoted on viewer re-sync | PASS |
| B Create employee without access | PASS |
| B Duplicate save (no second row) | PASS |
| C Link Factor identity + enable access | PASS |
| F HRMS disable with ERP grant still present (local login blocked) | PASS |
| G Unauthorized/invalid branch denied | PASS |
| Cleanup retains baseline Artic Fox grants (17) | PASS |

### Not fully verified in this run (remaining)

| Scenario | Status | Reason |
|----------|--------|--------|
| D New Factor identity via invitation + SMTP delivery | BLOCKED | Local SMTP / live invitation mailbox not exercised; create+invite failure path previously verified separately |
| A Live browser Factor login → Open HRMS dashboard | BLOCKED | Requires interactive Factor session cookie; provisioning path covered at service/API layer |
| E Full invitation delivery failure UI | PARTIAL | Covered earlier in employee create fixtures; not re-driven in UI |
| Multi-branch different roles live UI switch | PARTIAL | SQL permission resolver fixed; UI branch switch not browser-automated here |
| Subscription suspended live deny | NOT RUN | Policy path exists in ERP context; not fixture-driven this pass |

---

## 5. Remaining risks

1. **CLI PHP is 8.2** while app targets 7.4 — code avoids 8-only syntax; re-run critical paths under AMPPS PHP 7.4.33 if available.
2. **Control Center access save now fails closed** if ERP sync fails after Factor access write — Factor row may exist without ERP grant until retry (message instructs retry).
3. **Inventory** still contains alphanumeric `branchId <= 0` patterns; out of scope (explicitly excluded).
4. Interactive Control Center UI click-path for brand create was not browser-automated; model/API path was.

---

## 6. Deployment order

1. Deploy PHP files listed in §2 (no SQL migration).
2. Recycle PHP / clear opcode cache if enabled.
3. Smoke: Control Center → create company → confirm HO branch (`BH…`) under canonical `BR…` → grant HRMS access with active subscription → open HRMS as owner (auto actor provision).
4. Smoke: Employee Management → create without access → link identity → Save & Enable Access → employee login with `can_login=1`.
5. Smoke: Disable employee login → confirm HRMS entry denied while reviewing ERP grant separately.

### Rollback

Restore the six application files from the previous zip/backup. No DB schema rollback required. Disposable test brands can be deleted by `brand_id` if any remain.
