# HRMS Payroll V3 — Integration, Testing & Cleanup Report

**Date:** 2026-11-21  
**Local project:** `c:\Program Files\Ampps\www`  
**Authority baseline:** `HRMS_Full_Module_20261121_1722.zip` (local tree treated as newer)  
**Fixture marker:** `HRMS_PAYROLL_V3_TEST_20261121`  
**Engine:** existing `HRMSPayrollModel` + `StandalonePayrollV2Service` (no second calculator)

---

## 1. Integration problems found

| Problem | Impact | Resolution |
|---|---|---|
| `pickPayrollBankAccount()` returned `$accounts[0]` when no primary destination existed | Unsafe silent bank fallback across companies | Removed first-account fallback; only explicit salary selection or Factor `is_primary_payroll` destination |
| Invalid explicit bank id still fell through to another account | Cross-account leakage risk | Return empty when selected id is not in the brand-scoped account list |
| Employee Setup salary form only exposed gross / basic / HRA | Payroll engine supports DA, conveyance, medical, special, VPF, PT, TDS, employer costs | Expanded Employee Setup salary form + save payload mapping |
| Salary list API omitted `component_config_json` / statutory detail | UI could not re-edit full breakup | Extended `listEmployeeSalaryStructures()` |
| Readiness vs draft gates could diverge | UI could show Calculate when backend would refuse | Shared `enrichStandalonePayrollReadinessEmployees()` + `summarizePayrollReadiness()`; `can_calculate` / `can_pay` use the same counters |
| Payment readiness ignored missing bank destination | Payment could be confirmed without payroll destination | `can_pay` now requires bank destination for every in-scope employee |
| No controlled Monthly Adjustments UI in This Month workflow | Bonuses/recoveries required indirect paths | Added adjustments panel + `POST hrms/admin/payroll/adjustments/save` |
| Payroll nav still exposed Settings / legacy salary assignment | Redundant configuration clutter | Workspace limited to **This Month** + **History**; legacy salary page redirects to Employee Setup |
| Missing bank labeled vaguely | Operators could assume an account was selected | Label now **Payroll bank account not configured** |

---

## 2. Employee Salary Setup changes

**File:** `app/Views/Hrms/pages/employees/statutory-salary.php` (+ details payload wiring)

HR can now, from Employees → Employee Details → Employee Setup → Salary Structure:

1. Assign / revise salary without opening Payroll  
2. Optionally apply a company template  
3. Configure fixed earnings: Basic, HRA, DA, Special, Conveyance, Medical, Shift, Fixed incentive, Other earnings  
4. Configure recurring deductions: loan/advance, insurance, canteen/transport, other, VPF, PT amount, flat TDS amount  
5. Toggle PF / ESI / PT / TDS / VPF / LWF / Gratuity / Overtime  
6. Preview monthly gross, remainder other-allowance, annual CTC, configured deductions  
7. Save draft or activate with effective date  
8. Create future revisions  

Other allowance is an **explicit remainder** of monthly gross minus configured earnings (never silently invented later). Employer PF/ESI/LWF/gratuity remain employer-cost items.

Backend: `saveEmployeeSalaryStructure()` already supported these fields; form + `listEmployeeSalaryStructures()` + `listSalaryTemplatesForSetup()` were completed to expose them.

---

## 3. Attendance integration corrections

- Draft generation still uses `prepareMonthlyAttendanceForPayroll()` → `generatePayrollDraft()` (unchanged pipeline).  
- Readiness now mirrors attendance unresolved evidence into per-employee blockers (`attendance_evidence`).  
- Overview / register / `can_calculate` share the same readiness enrichment.  
- LOP and approved overtime continue to be applied once inside `calculateEmployeePayroll()` (verified in Scenario 3: LOP ₹3,076.92 + OT ₹384.62, no double application).  
- Missing attendance is reported as **Monthly attendance unresolved** / evidence missing — payroll does not invent daily rows.

---

## 4. Statutory calculation corrections

- Employee statutory profile overlay (`overlayStatutorySources`) preserved.  
- Employee PF and Employer PF both calculated and kept on separate component types (`employee_pf` deduction vs `employer_pf` employer_contribution).  
- Verified locally: emp PF ₹1,800 and employer PF ₹1,800 for the LOP scenario; employer total does not reduce net as an employee deduction.  
- Flat TDS/PT remain configured amounts with UI wording that they are not independently verified legal-compliance calculations.  
- Company policy maintenance remains available at admin route `hrms/admin/page/payroll-company-settings` (not in Payroll sidebar).

---

## 5. Factor bank destination corrections

- `pickPayrollBankAccount()` order: explicit `payroll_bank_account_id` → Factor brand primary (`payroll_primary` / destination) → **empty**.  
- No silent first-account selection.  
- Payment action blocked with: *Payroll bank account not configured…*  
- Multi-brand destinations verified at Factor table level: same Factor user can hold different destinations per `brand_id` without clearing the other.

Factor HTTP APIs unchanged; HRMS continues to use `FactorAssetHttpClient::bankList` / destination flags. No direct SQL to Factor bank tables from HRMS runtime paths.

---

## 6. Monthly Adjustments implementation

- Reuses `hrms_payroll_adjustments` + `HRMSPayrollModel::upsertPayrollInput()`.  
- New endpoint: `POST /hrms/admin/payroll/adjustments/save` (permission `payroll.process`).  
- UI panel on Process Payroll (This Month): employee, type, key, amount, reason/source reference.  
- Idempotent upsert by brand + employee + month + key + source module + source record.  
- Active adjustments apply once on draft; recalculation re-consumes without duplication (Scenario 4).

---

## 7. Unified payroll readiness rules

Authoritative methods:

- `getStandalonePayrollReadinessEmployees()` → `enrichStandalonePayrollReadinessEmployees()`  
- `summarizePayrollReadiness()`

Per employee statuses: `ready` / `needs_attention` / `blocked` with reasons.

Operation split:

| Operation | Blocks on |
|---|---|
| Draft calculation | Missing salary, unresolved attendance/evidence, locked period |
| Finalization | Run-level state + attendance recalculation flags (existing) |
| Payment | Draft blockers **plus** missing payroll bank destination |
| Payslip release | Payment confirmed path (existing) |

Bank missing is a **warning** for draft, a **blocker** for payment.

Attention counts are **unique employees**, not summed overlapping issues.

---

## 8. Removed Payroll configuration clutter

- Payroll workspace nav: **This Month** + **History** only.  
- Settings panel / lazy-load of company settings removed from workspace.  
- Hash rewrites: `salary-structure`, `payroll-company-settings` → workflow (employee salary with `employee_id` still opens Employee Details).  
- `salary_structure` page controller returns a relocation notice to Employee Setup (legacy UI not loaded).  
- Backend catalogs/tables retained (`hrms_payroll_component_definitions`, templates, salary structures, statutory policies, adjustments, runs, payslips).

---

## 9. Exact modified file list

### HRMS (deploy)

- `app/Models/HRMS/HRMSPayrollModel.php`
- `app/Services/HRMS/Payroll/StandalonePayrollV2Service.php`
- `API/V1/HRMS/HRMSPayrollApiController.php`
- `API/V1/HRMS/HRMSEmployeesApiController.php`
- `app/Config/HRMS_Routes.php`
- `app/Views/Hrms/pages/employees/details.php`
- `app/Views/Hrms/pages/employees/statutory-salary.php`
- `app/Views/Hrms/pages/payroll/workspace.php`
- `app/Views/Hrms/pages/payroll/process-payroll.php`
- `HRMS_Assets/js/hrms.js`
- `docs/reports/HRMS_Payroll_V3_Integration_Testing_And_Cleanup_Report.md`
- `docs/reports/HRMS_Payroll_V3_End_To_End_Test_Results.md`
- `docs/reports/HRMS_Payroll_V3_Deployment_Manifest.md`
- `docs/sql/optional/HRMS_Payroll_V3_Local_Fixture_Cleanup_Preview.sql`

### Local-only test artifacts (do not deploy)

- `writable/tests/hrms_payroll_v3_integration_test.php`
- `writable/tests/hrms_payroll_v3_integration_results.json`
- `writable/backups/HRMS_PAYROLL_V3_TEST_20261121_backup_*.json`

### Factor

- **No Factor code changes** for this delivery.

### SQL migrations

- **None required** for production. Schema already supported salary JSON, adjustments, destinations.

---

## 10. New HRMS API endpoints

| Method | Path | Purpose |
|---|---|---|
| POST | `hrms/admin/payroll/adjustments/save` | Create/update monthly payroll adjustment (`upsertPayrollInput`) |

No new Factor endpoints.

---

## 11. SQL migrations

None for production.

Optional local cleanup preview: `docs/sql/optional/HRMS_Payroll_V3_Local_Fixture_Cleanup_Preview.sql` (read-only preview comments + disposable deletes for marker-owned rows). **Do not run on production.**

---

## 12–14. Tests, cleanup, retained records

See companion: `docs/reports/HRMS_Payroll_V3_End_To_End_Test_Results.md`.

Summary: **48/48 PASS**. Fixture marker rows created then deleted. Pre-existing September 2026 run `id=15` retained. Factor user identities and real bank accounts retained. No production SQL executed.

---

## 15. PHP 7.4 compatibility

- `php -l` clean on all modified PHP files.  
- Static scan: no `?->` / `match` in modified sources.  
- Runtime test host was PHP 8.2.31 (Ampps); syntax kept 7.4-compatible (typed properties already used by V2 service).

---

## 16. Remaining issues requiring live verification

1. Browser E2E for light/dark UI modes.  
2. Full UI lifecycle Calculate → Finalize → Confirm Payment → Payslips when daily attendance evidence exists for the month (CLI fixtures used monthly summaries; `prepareMonthlyAttendanceForPayroll` still requires day-level evidence for `ready_for_payroll`).  
3. Live Factor HTTP `bankList` authorization for unauthorized cross-brand rejection (table-level multi-brand destination isolation verified).  
4. Employee self-service payslip access restrictions in browser.  
5. Role matrix smoke for `payroll.view` vs `payroll.process` in the shell.

---

## 17. Exact production deployment files

See `docs/reports/HRMS_Payroll_V3_Deployment_Manifest.md`.

**Do not deploy:** writable test scripts, backups, `.env`, database credentials, optional cleanup SQL as an automatic migration.
