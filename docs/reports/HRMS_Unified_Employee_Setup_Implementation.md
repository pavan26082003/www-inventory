# HRMS Unified Employee Setup

Date: 2026-11-21

This change consolidates Employee Details into one Employee Setup tab. It does not repeat the Factor bank or document migration, and it does not change Factor APIs, database configuration, or the payroll calculation engine.

## 1. Files modified

- `app/Views/Hrms/pages/employees/details.php`
- `app/Views/Hrms/pages/employees/statutory-salary.php`
- `app/Views/Hrms/pages/employees/payroll-readiness.php`

No Factor, Inventory, Control Center, Sales, or Tracking files were edited. No SQL was executed.

## 2. Components reused

- `app/Views/Hrms/pages/employees/employee-setup-state.php` for the real section counts, Not Applicable state, and the next incomplete section.
- Existing document and bank modals and `data-er-asset-open` handlers in `details.php`.
- Existing statutory save route and `HRMSStatutoryProfileService` fields, including PF, ESI, PT, LWF, PAN, tax regime, coverage, and exemption note.
- Existing salary save route `hrms/admin/payroll/salary-structure/save` and `HRMSPayrollModel::saveEmployeeSalaryStructure()`.
- Existing payroll history rows from `listEmployeePayrollHistory()`.
- Payroll shortcut in `app/Views/Hrms/pages/payroll/salary-structure.php`, which already stores `hrms_employee_open_tab=salary` and opens Employee Details.

The layout follows the Inventory codes and labels workspace: a compact hero, a four-card status row, expandable panels, and compact tables. Colors and type stay on the HRMS `--er-*` variables. Inventory files were not copied or changed.

## 3. Old tabs removed

The main Employee Details tab bar is:

1. Overview
2. Employment
3. Employee Setup
4. Identity & Access
5. HR Insights
6. Attendance & Face
7. Activity

Documents, Bank Details, Statutory & Tax, and Salary & Payroll are no longer separate tab buttons. Statutory and salary markup is no longer rendered as hidden `data-er-panel` sections. Those panels now render inside Employee Setup.

Old jump targets `documents`, `bank`, `statutory`, and `salary` open Employee Setup and expand that section. The payroll salary page deep link uses the same path.

## 4. Employee Setup structure

Inside Employee Setup:

- Hero title **Employee Setup** and the description “Manage employee documents, banking, statutory information, and salary in one place.”
- Overall status and **Continue Setup** when an applicable section is still incomplete.
- Four status buttons: Documents, Bank Details, Statutory & Tax, Salary Structure.
- A progress bar from applicable sections only. Not Applicable sections are excluded from the count.
- Expandable cards, in this order:
  1. Documents
  2. Bank Details
  3. Statutory & Tax
  4. Salary Structure
- Payroll Readiness card after the four sections.

Only one section body is open at a time. Opening a section does not navigate away. Overview keeps a summary card with **Open Employee Setup**.

## 5. Documents

The existing document register, empty state, upload, replace, and file links stay in the Documents card. The empty state says “No employee documents uploaded.” Upload still uses the existing Factor document modal and save URL. No new document table and no direct Factor SQL were added.

Not runtime-tested in this pass: upload, preview, download, verification, and cross-brand filtering. Those still depend on the existing Factor document API and the signed-in user’s Factor identity.

## 6. Bank details

The existing masked account list, payroll destination chip, add, edit, and select actions stay in the Bank Details card. Destination selection still posts to the existing Factor bank API. This pass did not change brand isolation or masking.

Not runtime-tested in this pass: account edit, destination selection, and multi-brand isolation.

## 7. Statutory

The statutory form is grouped into Provident Fund, Employee State Insurance, Professional Tax & LWF, and Income Tax. Save posts to the existing statutory endpoint. A draft status is available, so every field is not required. Company PF and ESI rates remain in payroll settings.

Not runtime-tested in this pass: save, refresh, and persistence.

## 8. Salary

When no structure exists, the section says “No salary structure has been assigned.” and shows **Assign salary**. The employee id is already on the form.

When a structure exists, the section shows monthly CTC, monthly gross, last processed deductions, and last processed net, then a basic / HRA / other-allowance table, the assign or revise form, salary history, and payroll history.

Draft save clears `revision_of_id`. An active save keeps it so the existing revision and payroll-lock rules still apply. Other allowance is still calculated so basic + HRA + allowance equals monthly gross.

Gap: the employee payload does not include salary templates. Template selection remains on the payroll salary screen’s data, and that screen now sends the user here. This pass does not add a second calculation path.

Gap: employer contribution is not returned by `listEmployeePayrollHistory()`. The card therefore shows the last processed deduction and net, and it says employer contributions stay on the payroll run. It does not invent an estimate.

Not runtime-tested in this pass: assign, draft, activate, revision, history, or payroll lock.

## 9. Payroll readiness

`payroll-readiness.php` is rendered after the four sections. It is separate from the setup progress count. Statuses used are Ready, Missing, Needs Review, and Not Applicable. Documents, bank, statutory, and salary rows can open the matching section. Missing bank is a warning, not a salary-draft blocker. The note states that a completed setup does not mean payroll has been processed.

Not runtime-tested against a live employee.

## 10. Permissions

No permission flags were widened. Compensation, statutory edit, bank, and document blocks still depend on the existing payload flags. Salary and statutory forms render only when `can_manage_compensation` and the save URL are present. Users without compensation view permission do not receive salary, statutory, or payroll history in the employee payload. The setup script does not request those records on its own.

## 11. Tests

PHP syntax check passed:

- `php -l app/Views/Hrms/pages/employees/details.php`
- `php -l app/Views/Hrms/pages/employees/statutory-salary.php`
- `php -l app/Views/Hrms/pages/employees/payroll-readiness.php`
- `php -l app/Views/Hrms/pages/employees/employee-setup-state.php`

No browser session was available, so these still need a signed-in check:

- Employee Details opens and the tab bar fits without the four old tabs.
- Continue Setup and Overview → Open Employee Setup expand the next incomplete section.
- Document upload, preview, and verification.
- Bank edit and payroll destination, including two brands.
- Statutory draft save and reload.
- Salary assign, draft, activate, and revision.
- Light mode, dark mode, desktop, laptop, and tablet widths.
- An employee account cannot save salary. A manager without payroll permission does not see compensation.

## 12. Known gaps

- Salary save still refreshes the Employee Details route through `HRMS_ADMIN.renderCurrentRoute()`. That is the existing shell refresh. Inline errors remain on the form when the API rejects the save.
- Salary template selection is not in the employee payload.
- Indicative employee deductions, employer contributions, and estimated net are not calculated in the view. Processed payroll figures are shown when a payroll row exists.
- `insertFactorAssetLog()` can still write a Factor verification log directly. This UI pass did not change that.
- The finance bridge still does not send encrypted account numbers. Factor must resolve payment numbers.

## 13. Server deployment file list

Copy these three files only:

- `app/Views/Hrms/pages/employees/details.php`
- `app/Views/Hrms/pages/employees/statutory-salary.php`
- `app/Views/Hrms/pages/employees/payroll-readiness.php`

`employee-setup-state.php` is already part of the previous employee setup work. Deploy it as well if that earlier file is not already on the server. No database script is part of this change.
