# Employee Master Stabilization Report

**Date:** 2026-07-24  
**Backup:** `writable/backup/employee-master-stabilization-20260724-104341/`  
**Prior backup preserved:** `writable/backup/employee-master-rearchitecture-20260724-102911/`  
**Service harness:** `tests/employees/run_stabilization_harness.php` → **18 PASS / 0 FAIL** (`writable/employee-master-stabilization/20260724-051818/`)  
**Authenticated final validation:** `tests/employees/run_authenticated_foundation_validation.php` → evidence `writable/employee-master-stabilization/final-20260724-053737/`  
**Companion doc:** [`EMPLOYEE_FOUNDATION_FINAL_VALIDATION.md`](EMPLOYEE_FOUNDATION_FINAL_VALIDATION.md)

---

## Executive Summary

Stabilization + authenticated foundation validation are complete for Employee Master identity.

**Fixed (stabilization)**
- Gate F: `manager_change` no longer falsely succeeds; explicit unsupported; removed from Movements UI.
- Gate G: Directory list ERP enrichment batched via `getUsersByIds`.

**Fixed (final validation pass)**
- Movements `apply` parses JSON; unsupported types fail closed before missing-id 404.
- Client `brand_id` no longer poisons HRMS session brand hint (IDOR probe regression).
- Branch/department/designation refs validated to current brand on create/update/lifecycle/movements.

**Authenticated E2E (Praful / ERP 177 / Brand 1)**
- Directory, create (eFactor→ERP→HR) + idempotency, edit, lifecycle on FV-* only.
- Legacy JSON contracts live.
- Cross-brand IDOR core suite.
- Dependent module page smoke.
- Employee workspaces load; manager change blocked.

**Verdict:** **EMPLOYEE IDENTITY FOUNDATION V1 — STABLE BASELINE**  
Do **not** begin Org Units / Positions / Seats / Employment Periods until product roadmap explicitly starts Organization work (foundation gates are closed).

---

## Completion Gates

| Gate | Status | Notes |
|------|--------|-------|
| A Create/edit stable ids | **PASS** | Authenticated create/edit/lifecycle; stable employee/erp/factor/brand ids; no dupes on repeat |
| B Directory/details/add/edit operational | **PASS** | Pages + list API + details + search; workspaces OK |
| C Dependent smoke | **PASS** | Attendance/Leave/Payroll/Appraisals/Recruitment/Onboarding/Exit load. Shifts + Tracking: **NOT TESTED** |
| D Cross-brand IDOR suite | **PASS** | Detail/list/posted brand/foreign dept + org data. Pickers/exports: **NOT TESTED** |
| E Legacy contract parity | **PASS** | Live verify/store/update/lifecycle/list JSON |
| F Manager change no false success | **PASS** | HTTP 422 unsupported |
| G No critical identity N+1 | **PASS** | Batched ERP enrichment |

---

## Tests Run

| Area | Method | Result |
|------|--------|--------|
| Manager change unsupported | Service + authenticated HTTP | **PASS** |
| Brand IDOR detail/list/masters/movement | Service harness + authenticated HTTP | **PASS** |
| Foreign department relationship | Authenticated transfer with brand2 dept | **PASS** (rejected) |
| Posted brand_id session poison | Authenticated + base controller fix | **PASS** |
| Create idempotency | Authenticated store ×2 | **PASS** |
| Edit employment fields | Authenticated update | **PASS** |
| Lifecycle confirm | Authenticated lifecycle on FV-* | **PASS** |
| Legacy contracts | Authenticated JSON | **PASS** |
| Directory / workspaces | Authenticated pages | **PASS** |
| Dependent modules smoke | Authenticated pages | **PASS** (see NOT TESTED) |
| Restricted manager persona | — | **NOT TESTED** |
| JS console errors | — | **NOT TESTED** |
| Pickers / exports IDOR | — | **NOT TESTED** |
| Identity CONFLICT/ORPHAN rows | Read-only evidence | Unchanged (not auto-fixed) |
| Attendance/Payroll/Tracking fallbacks | Code risk | Unresolved semantics — do not migrate |

---

## PASS / FAIL / NOT TESTED

### PASS
- Gates A, B, C (with explicit skips), D (core), E, F, G
- Authenticated Directory / Add / Edit / Lifecycle
- Brand isolation including foreign org refs
- Manager change blocked
- Batched ERP enrichment

### FAIL
- None in final authenticated run `final-20260724-053737`

### NOT TESTED
- Browser console capture
- Restricted manager / scope exclusion E2E
- Dedicated employee/manager pickers and exports
- Shifts dedicated page
- Tracking actor ID collapse (do not migrate)
- Manual remediation of CONFLICT 9/41/94 and ORPHAN 52/56

---

## Identity Anomalies (read-only; not modified)

Full JSON: `writable/employee-master-stabilization/20260724-051818/identity_anomalies.json`

| employee_id | Class | Notes |
|-------------|-------|-------|
| 9, 41, 94 | **CONFLICT** | Name/email/phone drift vs ERP/Factor — one-way mirror after review only |
| 52, 56 | **ORPHAN_ERP_LINK** | Missing ERP/Factor rows — privileged relink; do not delete history |

**UNIQUE constraint:** not added.

---

## Brand Isolation Results

| Case | Result |
|------|--------|
| Brand2 employee detail under Brand1 session | **PASS** (no leak) |
| List does not return brand2 via filter | **PASS** |
| Posted `brand_id=2` | **PASS** (ignored; session not poisoned) |
| Foreign department on transfer | **PASS** (fail closed) |
| Org departments/designations/branches data | **PASS** |
| Pickers / exports / KPI HTTP | **NOT TESTED** |

---

## Contract Parity Results

| Endpoint | Live session | Notes |
|----------|--------------|-------|
| `POST .../employees/store` | **PASS** | `employee_id` + erp/factor |
| `POST .../employees/verify-efactor` | **PASS** | 200 found |
| `POST .../employees/update` | **PASS** | Requires eFactor triad when identity fields sent |
| `POST .../employees/lifecycle` | **PASS** | |
| `GET .../employees-data` | **PASS** | `{success,message,data}` |

---

## Dependent Module Regression

| Module | Result | Notes |
|--------|--------|-------|
| Attendance | **PASS** (page smoke) | Factor→`external_user_id` fallback risk unresolved |
| Leave | **PASS** (page smoke) | |
| Shifts | **NOT TESTED** | |
| Payroll | **PASS** (page smoke) | Bank Factor fallback risk unresolved |
| Appraisals | **PASS** (page smoke) | |
| Recruitment | **PASS** (page smoke) | Workforce not cut over |
| Onboarding | **PASS** (page smoke) | Ownership unchanged |
| Exit | **PASS** (page smoke) | Ownership unchanged |
| Tracking | **NOT TESTED** | Ambiguous actor IDs — do not migrate |

---

## Performance Findings

- `enrichEmployeeRowsWithErpCommon` → single `getUsersByIds` → **Gate G PASS**

---

## Permission → Brand → Scope

| Gate | Status |
|------|--------|
| Permission | **PASS** (full HR persona exercised) |
| Brand | **PASS** (authenticated IDOR suite) |
| Employee Scope | **NOT TESTED** (restricted manager persona) |
| Business Rule | **PASS** (lifecycle employee-only; manager_change unsupported) |

---

## Remaining non-blocking items

1. Manual CONFLICT/ORPHAN identity remediation.
2. Restricted manager scope E2E when a suitable persona exists.
3. Unresolved Attendance/Payroll/Tracking identity fallback semantics — do not migrate blindly.
4. Manager reporting lines deferred to Organization/Position architecture.

---

## Files changed (stabilization + final validation)

- `app/Services/HRMS/Employees/EmployeeMovementService.php`
- `app/Services/HRMS/Employees/EmployeeProfileService.php`
- `app/Services/HRMS/Employees/EmployeeIdentityResolver.php`
- `API/V1/HRMS/Employees/EmployeeMovementsApiController.php`
- `API/V1/HRMS/Employees/EmployeeBaseApiController.php`
- `app/Controllers/HRMS/HRMSBaseController.php` (brand hint persistence)
- `app/Views/Hrms/pages/employees/movements.php`
- `tests/employees/run_stabilization_harness.php`
- `tests/employees/run_authenticated_foundation_validation.php`
- Docs: this file + `EMPLOYEE_FOUNDATION_FINAL_VALIDATION.md`
