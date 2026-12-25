# HRMS Payroll V3 — Structural Cleanup Implementation

Date: 2026-11-21  
Scope: Structural cleanup and simplified monthly workflow on the original HRMS Payroll module.  
No new payroll engine. No Factor / Tracking / Sales / Inventory changes. PHP 7.4 compatible.

## Redundant UI removed / stopped as primary surface

- Multi-tab Payroll workspace (Overview / Process / Records / Configuration) is no longer the primary UX.
- Duplicate month selectors are hidden when Process Payroll is embedded in the V3 workspace.
- Duplicate Process Payroll header is hidden in embedded mode.
- Overview “Missing Salary Setup” as the salary editor path is replaced by register actions that open Employee Details → Employee Setup → Salary Structure.
- Payslip guidance no longer sends users to a separate Records page as the only next step.
- Sidebar / shortcut labels now point to the single `#payroll` workspace.

## New Payroll workflow

One sidebar entry: **Payroll**.

One selected month at the top of the workspace.

Four summaries for the selected period:

1. Employees in scope
2. Payroll-ready
3. Exceptions
4. Calculated net payable (shows `—` until a draft/run exists; paid total is labeled separately when payment is recorded)

Five stage strip:

1. Prepare Employees
2. Calculate Payroll
3. Review & Finalize
4. Confirm Payment
5. Generate & Release Payslips

One employee register:

- Before calculation: salary / attendance / bank / gross / open Salary Setup
- After calculation: gross / deductions / net / payment / view

Secondary panels:

- **Payroll History** — inspect prior runs; open a month into the workflow
- **Company Settings** — loads existing salary-structure config mode (`payroll_config=1`) for components/templates, not employee salary editing

## Exact modified files

- `app/Views/Hrms/pages/payroll/workspace.php`
- `app/Views/Hrms/pages/payroll/process-payroll.php`
- `API/V1/HRMS/HRMSPayrollApiController.php`
- `app/Models/HRMS/HRMSPayrollModel.php` (`markPayrollPaymentDone` payment method/source)
- `HRMS_Assets/js/hrms.js`
- `app/Views/Hrms/index.php` (shortcuts)
- `docs/sql/optional_local_payroll_demo_cleanup_20261121.sql` (optional, not auto-run)
- `docs/reports/HRMS_Payroll_V3_Cleanup_Implementation.md`

## Existing APIs and calculations preserved

Still used, unchanged in calculation logic:

- `StandalonePayrollV2Service::getPageData` / `state` / `execute`
- `HRMSPayrollModel::generatePayrollDraft`
- `HRMSPayrollModel::lockPayroll`
- `HRMSPayrollModel::markPayrollPaymentDone`
- `HRMSPayrollModel::generatePayslips` / `releasePayslips`
- `POST hrms/admin/payroll-v2/action`
- Register download, Finance/ERP handoff routes remain available for legacy/external runs

## APIs updated

- `HRMSPayrollApiController::payroll_workspace`
  - Loads V2 page data into the unified workspace
  - Maps legacy `overview|process|records|configuration` query values to `workflow|history|settings`
- `HRMSPayrollModel::markPayrollPaymentDone`
  - Accepts supported `payment_method` / `payment_source`
  - Records confirmation as HRMS-recorded payment metadata

## Local demo cleanup script

`docs/sql/optional_local_payroll_demo_cleanup_20261121.sql`

- Preview queries only by default
- Example draft-only delete is commented
- Not executed by this task
- Does not target paid / Finance-exported runs

## Test results

- `php -l` planned on modified PHP files
- Frontend hash rewrite updated for `#payroll`
- Browser click-through of Prepare → Calculate → Finalize → Payment → Payslips was **not** fully exercised in a live authenticated admin session (local admin still returns 401 without a session)
- Local DB inspection found an existing calculated draft month (`2026-09-01`) suitable for browser verification after login

## Remaining limitations

- Company statutory-settings editor still does not exist as a dedicated UI; calculator continues to apply `hrms_payroll_statutory_settings`
- Salary templates remain listed/read-only in configuration mode
- Legacy overview/records/process-payroll-v2 routes still resolve for compatibility; active UX is the V3 workspace
- Permanent right-side employee detail sheet still opens only on demand (not a permanent drawer)
- Clear Payroll Run remains admin-gated and config-flagged; not a production reset tool

## Exact server deployment list

Deploy these files over Ampps/www (or the target server document root):

1. `app/Views/Hrms/pages/payroll/workspace.php`
2. `app/Views/Hrms/pages/payroll/process-payroll.php`
3. `API/V1/HRMS/HRMSPayrollApiController.php`
4. `app/Models/HRMS/HRMSPayrollModel.php`
5. `HRMS_Assets/js/hrms.js`
6. `app/Views/Hrms/index.php`
7. Optional docs only: `docs/sql/optional_local_payroll_demo_cleanup_20261121.sql`
8. Optional docs only: `docs/reports/HRMS_Payroll_V3_Cleanup_Implementation.md`

Do not import the cleanup SQL unless intentionally reviewing local demo drafts.
