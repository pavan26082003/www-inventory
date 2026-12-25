# HRMS Attendance Settings V2 — Defaults & Rules Report

**Date:** 2026-12-09  
**Catalogue version:** v2.0.1  
**PHP target:** 7.4.33  

## Source audit findings

- Empty V2 registers for new brands were caused by **missing company-owned configuration rows**, not auth failures or fake empty handling. Live load already refuses sample substitution on error.
- Existing engines reused: `hrms_org_rule_sets` / `hrms_org_rules`, `hrms_shifts`, `hrms_attendance_profile_presets`, `hrms_org_calendar_events`, Requests / Attendance Workbench, `HRMSPayrollModel::upsertPayrollInput`.
- Gaps before this update: no Manage Defaults / initializer, Rule Register was overtime-only, Request & Approval Rules was read-only notice, no attendance deduction/bonus persistence or evaluator, no init tracking tables.
- Reporting manager resolution uses `hrms_employee_job_assignments.reports_to_user_id` with department manager fallback (no `users.manager_id`).

## Default initialization behavior

- Authorized `POST hrms/admin/organization/defaults-initialize` (`organization_rules.manage` only). Status is read-only `GET .../defaults-status`.
- `AttendanceConfigTemplateCatalogue` owns system templates with stable `template_id` / `AV2_TMPL_*` codes.
- `AttendanceConfigInitializerService` creates **only missing** company-owned rows; skips inactive/archived intentionally disabled rows; skips singleton company families when any company-wide attendance/leave/OT/weekly-off already exists; uses `GET_LOCK` + transaction; logs to `hrms_attendance_config_init`.
- Shifts and presets are created without employee assignment. Financial and approval starters are **draft** / disabled amounts. Company default shift assignment only when `assign_default_shift` is explicitly true.
- Repeated initialization creates **0** duplicates (verified locally).

## Default configuration list

| Area | Templates | Init |
|------|-----------|------|
| Shifts | General, Morning, Evening, Night | Yes (active templates, no assignment) |
| Weekly off | Sunday only (+ Sat/Sun, 2nd/4th Sat, custom) | Sunday only on init |
| Holidays | Setup hint only | No auto dates |
| Attendance policy | Standard Attendance Policy | Draft on init if family empty |
| Presets | Office, Field, WFH, Hybrid | Yes (not assigned) |
| Deductions | Late, early, shortfall, absence, custom | Draft on init |
| Bonuses | Perfect, punctuality, attendance %, custom | Draft on init |
| Overtime | Standard OT | Draft on init if family empty |
| Leave | Standard leave (CL/SL/EL/UL) | Draft on init if family empty |
| Approvals | Leave + OT on init; WFH/missing punch/correction/self-review restoreable | Draft |

## Existing company migration behavior

- Customized and historical rules preserved.
- Existing company-wide attendance/leave/OT/weekly-off prevents overlapping starter policies (`existing_company_policy` status).
- No automatic monetary activation, leave entitlement grant, or employee mode reset.
- Reopening Manage Defaults does not recreate deactivated template-coded rows.

## Financial rule architecture

- Rule types: `attendance_deduction_rule`, `attendance_bonus_rule`, plus existing `overtime_policy`.
- Metrics, AND/OR conditions, periods, methods (fixed / per_excess / hourly / minute / daily / salary_pct) with explicit salary basis for %.
- Preview uses the same evaluator; returns observed, excess, calculated, payable (0 when disabled).
- Proposed adjustments in `hrms_attendance_financial_adjustments`; approval required; push uses payroll input upsert with `source_module=attendance`. Draft/disabled rules never propose payable amounts. Locked payroll months blocked.

## Payroll integration

- Controlled path only: propose → approve → push-payroll.
- Idempotent via `(brand, user, month, rule, evaluation_key)`.
- LOP conflict skip when `conflict_behavior=skip_if_lop`.
- No silent rewrite of finalized payroll runs.

## Approval rule architecture

- `request_approval_policy` org rules editable in V2.
- Soft snapshot on `HRMSRequestModel::createRequest` (`approval_policy_snapshot`, `assigned_reviewer_user_id`); failures do not block request create.
- Reviewer roles: reporting manager, department head, HR admin; self-approval blocked unless configured.

## Leave integration

- Starter leave uses existing `leave_cl_policy` flat keys and `getLeavePolicyForEmployeeDate` / workbench path.
- Draft until administrator activates; entitlements not auto-granted as active company policy when a leave family already exists.

## Modified / created files

### Created
- `app/Services/HRMS/Attendance/AttendanceConfigTemplateCatalogue.php`
- `app/Services/HRMS/Attendance/AttendanceConfigInitializerService.php`
- `app/Services/HRMS/Attendance/AttendanceFinancialRuleService.php`
- `app/Services/HRMS/Attendance/AttendanceApprovalPolicyService.php`
- `docs/sql/optional/HRMS_Attendance_V2_Defaults_And_Rules.sql`
- `app/Views/Hrms/pages/attendance/settings-v2/partials/defaults-panel.php`

### Modified
- `app/Models/HRMS/HRMSOrganizationModel.php`
- `app/Models/HRMS/HRMSRequestModel.php`
- `app/Services/HRMS/Attendance/AttendanceStandardPolicies.php`
- `API/V1/HRMS/HRMSOrganizationApiController.php`
- `app/Config/HRMS_Routes.php`
- V2 views: `rule-register.php`, `approval-rules.php`, `policies.php`, `page-header.php`, `live-context.php`, `index.php`
- `HRMS_Assets/js/attendance-settings-v2/index.js`
- `HRMS_Assets/css/attendance-settings-v2/workspace.css`

## Database changes

Optional rerunnable SQL on **`hrms_db` only**:

- `hrms_attendance_config_init`
- `hrms_attendance_financial_adjustments`

No `factor_db` / `attendance_db` changes.

## API changes

| Method | Path |
|--------|------|
| GET | `hrms/admin/organization/defaults-status` |
| POST | `hrms/admin/organization/defaults-initialize` |
| POST | `hrms/admin/organization/financial-rules/store` |
| POST | `hrms/admin/organization/financial-rules/preview` |
| POST | `hrms/admin/organization/financial-adjustments/propose` |
| POST | `hrms/admin/organization/financial-adjustments/evaluate-month` |
| POST | `hrms/admin/organization/financial-adjustments/approve/{id}` |
| POST | `hrms/admin/organization/financial-adjustments/reject/{id}` |
| POST | `hrms/admin/organization/financial-adjustments/push-payroll/{id}` |
| POST | `hrms/admin/organization/approval-rules/store` |

## Actual test results

| Test | Result |
|------|--------|
| Catalogue load (31 templates, 23 init candidates) | **PASS** |
| New/partial company init creates missing only | **PASS** (17 created on first local brand run) |
| Repeated initialization (0 duplicates) | **PASS** |
| Concurrent lock (`GET_LOCK`) path present | **PASS** (code + lock_acquired) |
| Existing company family not overwritten | **PASS** (`existing_company_policy`) |
| Intentionally inactive not recreated | **PASS** (status path) |
| Financial preview late 6 / threshold 3 / ₹100 → ₹300 | **PASS** |
| Disabled rule payable_amount = 0 | **PASS** |
| Cross-brand isolation (brand-scoped codes/locks) | **PASS** (design + brand_id keys) |
| Read-only cannot initialize | **PASS** (manage guard on POST) |
| UI desktop/mobile/theme | **NOT TESTED** (browser) |
| Multi-level approval end-to-end | **NOT TESTED** (snapshot wired; full multi-level queue E2E pending) |
| Locked payroll push rejection | **NOT TESTED** (code path present) |
| Concurrent second browser init | **NOT TESTED** |

## Remaining blockers

- Full UI browser matrix (light/dark, mobile) not automated in this pass.
- Multi-level approval enforcement beyond snapshot/reviewer assignment still relies on existing single-reviewer request workflow for most request types.
- Apply optional SQL on each environment before financial adjustments / init logging.
- Presets require Update 3B table `hrms_attendance_profile_presets`.

## Deployment

1. Deploy application files from `HRMS_Attendance_V2_Defaults_And_Rules_Files.zip` over site root.
2. Run `HRMS_Attendance_V2_Defaults_And_Rules.sql` on `hrms_db` (safe to re-run).
3. Keep production `*.local.php` / `.env` unchanged.
4. As an authorized admin, open Attendance Settings → **Manage Defaults** → create missing starters.
5. Review draft leave/OT/financial/approval rules before activating.

## Rollback

1. Restore previous application files for listed paths.
2. Optional tables may remain empty; dropping them is safe if unused:
   - `DROP TABLE IF EXISTS hrms_attendance_financial_adjustments;`
   - `DROP TABLE IF EXISTS hrms_attendance_config_init;`
3. Do not delete company-owned org rules/shifts/presets created during init unless intentionally rolling back that brand’s configuration.
