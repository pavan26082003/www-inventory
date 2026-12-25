# Employee Foundation — Final Authenticated Validation

**Date:** 2026-07-24  
**Persona:** Praful Shah (ERP `177` / HRMS `brand_admin` id `1`, Brand 1 Artic Fox)  
**Harness:** `tests/employees/run_authenticated_foundation_validation.php`  
**Evidence:** `writable/employee-master-stabilization/final-20260724-053737/`  
**Verdict:** **EMPLOYEE IDENTITY FOUNDATION V1 — STABLE BASELINE**

---

## Final gates

| Gate | Status | Evidence summary |
|------|--------|------------------|
| **A** Create/edit stable IDs | **PASS** | Create returned `employee_id` + `erp_user_id` + `factor_user_id` + `brand_id=1`; repeat create no duplicate HR/ERP rows; edit kept stable IDs; lifecycle → `confirmed` on FV-* test employee only |
| **B** Directory/details/add/edit operational | **PASS** | Directory page + `employees-data` + details emp4 + search `q`; workspaces load; create/edit/lifecycle via authenticated HTTP |
| **C** Dependent smoke | **PASS** | Attendance, Leave/Requests, Payroll, Appraisals, Recruitment, Onboarding, Exit pages load under session. Shifts / Tracking actor IDs: **NOT TESTED** (explicit) |
| **D** Cross-brand IDOR | **PASS** | Brand2 detail does not leak; list filter / posted `brand_id=2` ignored; foreign `department_id` rejected and not persisted; org data endpoints brand-scoped. Pickers/exports: **NOT TESTED** (no distinct routes) |
| **E** Legacy contract parity | **PASS** | Live JSON for verify-efactor, store, update, lifecycle, employees-data under session |
| **F** Manager false-success fixed | **PASS** | `POST movements/apply` `manager_change` → `success=false`, `unsupported`, 422; no write |
| **G** No identity N+1 | **PASS** | Batched `getUsersByIds` still present; directory list does not Factor-per-row |

**Stability rule:** A, B, D, E, F, G all **PASS**; C has no critical FAIL (only explicit NOT TESTED items).

---

## 1. Employee Directory

| Check | Result |
|-------|--------|
| Page loads | **PASS** (`employee-list` 200) |
| List API | **PASS** (`employees-data`, brand1 rows) |
| Details open | **PASS** (`employee-details?employee_id=4`) |
| Search/filter | **PASS** (`?q=Rahul` 200) |
| Brand only | **PASS** (no brand2 rows in list) |
| JS console | **NOT TESTED** (HTTP harness; no browser console capture) |
| No 404/500 | **PASS** on exercised Employee routes |

---

## 2. Add Employee

Controlled Factor identity with real email+phone (unlinked in brand 1).

| Step | Result |
|------|--------|
| eFactor verify | **PASS** |
| ERP identity resolve/sync | **PASS** (`erp_user_id` set) |
| HR employee create | **PASS** (`employee_id` created, `brand_id=1`) |
| Assert IDs | **PASS** `employee_id`, `erp_user_id`, `factor_user_id`, `brand_id` |
| Repeat create | **PASS** — no duplicate ERP user, no duplicate HR employee |
| Cleanup | Deactivated FV-* test employees only (`*-CLEANED`) |

---

## 3. Edit Employee

| Field / assert | Result |
|----------------|--------|
| employee_code | **PASS** (`FV-EDIT-*`) |
| joining / employment fields | **PASS** |
| branch/dept/desig (same-brand) | **PASS** |
| Stable `employee_id` + ERP mapping | **PASS** |
| Identity fields via UI | Exercised only through required eFactor triad on update (existing contract) |

---

## 4. Lifecycle

| Check | Result |
|-------|--------|
| Safe transition on FV-* only | **PASS** → `employment_stage=confirmed`, `status=active` |
| Correct employee + brand | **PASS** |
| No production historical employees mutated | **PASS** |

---

## 5. Legacy contract parity (authenticated)

| Endpoint | HTTP | Notes |
|----------|------|-------|
| `POST .../verify-efactor` | 200 | success + found payload |
| `POST .../store` | 200 | `data.employee_id` (+ erp/factor) |
| `POST .../update/{id}` | 200 | success shape |
| `POST .../lifecycle/{id}` | 200 | success shape |
| `GET .../employees-data` | 200 | `{success,message,data}` |

Artifacts: `verify_efactor.json`, `create_employee.json`, `update_employee.json`, `lifecycle.json`, `employees_data.json` under evidence dir.

---

## 6. Brand IDOR

| Probe | Result |
|-------|--------|
| Employee detail brand2 id | **PASS** (no name leak) |
| List/search brand2 id | **PASS** (not returned) |
| Posted `brand_id=2` | **PASS** (no brand2 mix; session no longer poisoned — see fixes) |
| Foreign department on transfer | **PASS** (rejected; not persisted) |
| departments/designations/branches data | **PASS** |
| Employee / manager picker | **NOT TESTED** |
| Exports / KPI aggregates | **NOT TESTED** |

---

## 7. Permission / Scope

| Persona | Result |
|---------|--------|
| Full HR (`brand_admin` Praful) | **PASS** |
| Restricted manager/view | **NOT TESTED** (no isolated manager cookie persona in harness) |

Permission / brand / scope are independently enforced in code paths exercised; manager scope exclusion remains **NOT TESTED**.

---

## 8. Dependent module smoke

| Module | Result |
|--------|--------|
| Attendance (`daily-attendance`) | **PASS** |
| Leave (`requests`) | **PASS** |
| Payroll (`payroll-overview`) | **PASS** |
| Appraisals (`appraisal-dashboard`) | **PASS** |
| Recruitment (`recruitment-hiring-jobs`) | **PASS** |
| Onboarding (`talent-onboarding`) | **PASS** |
| Exit (`talent-exit-management`) | **PASS** |
| Shifts | **NOT TESTED** |
| Tracking actor IDs | **NOT TESTED** (ambiguous; not migrated) |

No critical regression observed on smoked pages.

---

## 9. Functional employee workspaces

| Workspace | Result |
|-----------|--------|
| Employee Directory | **PASS** |
| Organization | **PASS** |
| Positions & Workforce | **PASS** |
| Employee Movements | **PASS** |
| Employee Setup / Branches | **PASS** |
| Manager Change false-success | **PASS** (blocked) |

UI quality not judged.

---

## Fixes applied during this validation pass

1. **Movements JSON body** — `EmployeeBaseApiController::getRequestData()`; unsupported `manager_change` short-circuits before missing-id 404.
2. **Session brand poison** — client `brand_id` no longer written blindly into session; hint persisted only after authorized resolve (`HRMSBaseController`).
3. **Cross-brand org refs** — `EmployeeIdentityResolver::assertOrgRefsInBrand()` on create/update/lifecycle/movements.
4. **Harness** — Factor pick requires phone; update sends eFactor triad; dashboard warm before HRMS shell.

---

## Explicit NOT TESTED (does not block baseline)

- Browser JS console errors
- Restricted manager persona / scope exclusion E2E
- Dedicated employee/manager pickers and exports (no distinct routes found)
- Shifts page slug
- Tracking actor ID semantics (do not migrate)
- Attendance Factor→`external_user_id` fallbacks; Payroll bank Factor fallbacks (documented risks, unchanged)
- Manual CONFLICT/ORPHAN identity remediation (9, 41, 94, 52, 56)

---

## Declaration

**EMPLOYEE IDENTITY FOUNDATION V1 — STABLE BASELINE**

Do **not** start Organization Units / Positions / Seats / Employment Periods development in this pass; foundation gates required for that work are closed.
