# Payroll

**Menu:** Payroll  
**Open the workspace:** `payroll.view` or `payroll.process`  
**Run a month:** `payroll.process`  
**Look only:** `payroll.view` without process shows History and Payslips. This Month is hidden, and the page opens on History.

The employee role does not include payroll. An employee sees a released payslip on the dashboard, not this workspace. HR holds the payroll permissions in the current matrix, and so does the Payroll role. Admin holds them too, including approve and ERP keys. The live screen does not show a separate Approve button or a Send to Finance button. Those older actions still exist in the API and on historical months.

## Where salary lives

Salary is not typed on the payroll register. HR sets it on the employee:

Employees → Employee Directory → open the person → Employee Setup → **Salary Structure**.

From a payroll row marked **Missing salary**, **Open Salary Setup** jumps there.

On the record, someone who can manage salary sets an optional template, **Save draft** or **Activate**, the effective-from date, monthly CTC, monthly gross, and the breakup (Basic, HRA, Dearness Allowance, Special Allowance, Conveyance, Medical, Shift Allowance, fixed incentive, other earnings). Other allowance fills the gap so the breakup equals monthly gross. Recurring deductions can include loan or advance, insurance, canteen or transport, other deduction, VPF, professional tax, and a flat monthly TDS. Statutory toggles cover employee PF, ESI, professional tax, TDS, VPF, employer LWF, gratuity provision, and overtime eligibility.

**Assign salary** or **Save salary revision** stores it. History keeps status, monthly gross, and the effective dates.

Payroll readiness needs an **active** structure with monthly gross greater than zero. A draft structure will not calculate.

Company components, templates, and the statutory policy summary are on **Company Payroll Settings** (`payroll-company-settings`), not a tab inside the month. Viewing needs `payroll.view` or `payroll.process`. Adding or editing a component needs `payroll.process`. Component statuses are Active or Inactive. Groups are fixed earnings, variable earnings, employee deductions, employer costs, and reimbursements. PF, ESI, professional tax, and TDS on that page are a read-only policy summary. Templates are listed there.

## The month workspace

Tabs:

- **This Month** — process permission
- **Payslips** — view or process
- **History** — process permission; view-only users land here

The header has a month picker. You cannot pick a future month. **Reload** refreshes. One primary button follows the stage you are in.

### 1. See who is in the month

Eligible people are active employees, plus people who left on or after the first of the month, minus people Exit has excluded (last working day or full and final). Excluded people are listed under **Excluded by Exit Management** and are not in the payable total.

Before a draft, each row shows:

- Salary: **Configured** or **Missing salary**
- Attendance: **Summary ready**, **Summary pending**, or **Evidence missing**
- Bank: a status, or **Not configured**
- Monthly gross
- Readiness: **Ready**, **Blocked**, or **Needs Attention**

Filters: Salary missing, Salary configured, Attendance pending, Bank details missing.

### 2. Clear blockers

Calculation waits until every eligible employee has an active salary, monthly attendance is ready, and there are no unresolved attendance evidence cases or other draft blockers.

Missing bank is a warning. It does not stop calculation. It does stop **Confirm Payment**.

Fix salary on the employee record. Fix attendance in Monthly Attendance and the Attendance Workbench. Then return and reload.

### 3. Adjust, then calculate

While the run is still a draft, **Monthly Adjustments** can add a one-time line: employee, type (Bonus, Incentive / arrears, Recovery / deduction, Reimbursement, Penalty), a key, an amount, and a reason. Saved rows are Active and apply on the next calculation.

Buttons:

- **Calculate Payroll**, then later **Recalculate Draft** or **Recalculate Payroll**
- **Confirm Calculation**
- **Download Draft** or **Download Register** (CSV)

Recalculating replaces unlocked draft totals. The draft uses salary, attendance, leave, overtime, and the adjustments you saved. The stage label becomes **Draft Generated**.

### 4. Review and finalize

**Review & Finalize** locks the amounts. A locked period cannot be recalculated from this workspace.

Finalize is refused if attendance changed after the draft, evidence is still open, or any employee line is failed, on hold, or skipped.

The stage label becomes **Finalized**. History stores that run as locked and shows the filter label Finalized.

There is no Approve button on this screen. Older runs can still show Draft, Calculated, Pending Approval, Approved, Locked, Reopened, or Failed if they were produced by the earlier flow.

### 5. Record payment

**Confirm Payment** appears only after the lock, with no blocked lines, and with a payroll bank destination for every employee.

The dialog asks for:

- Payment date (not in the future)
- Method: Bank transfer / NEFT, UPI, Cheque, Cash, or Manual / other recorded payout
- Payment reference
- An optional internal note
- A confirmation that salaries were paid outside HRMS

**Confirm Payment Recorded** stores the fact of payment. HRMS does not move money and does not talk to the bank.

The stage becomes **Payment Confirmed**. Payment labels you will see: Pending, Paid, and on older data Not Started, Processing, Partially Paid, Failed, On Hold.

### 6. Payslips

Shortcuts: Templates, Generate Payslips, Replace Payslips.

Templates: Classic, Modern, Compact, and **Save company default**.

When the run allows it and you can process:

- Generate selected
- Replace selected
- Release selected
- Release all
- Download ZIP

Row statuses: **Not generated**, **Generated**, **Released**, **Failed**.

Replace rewrites a generated slip. A released slip stays. Generation is allowed after payment is confirmed. Release is what makes the slip visible to that employee on their dashboard.

A preview of an unlocked calculated run is marked **DRAFT — NOT FOR RELEASE** and is not stored.

Stages: **Payslips Generated**, then **Payslips Released**.

### 7. History

Columns: Period, Status, Payment, Employees, Net, Open, View Payslips.

Status filter: Calculated, Finalized, Paid, Released.  
Payment filter: Pending, Paid, Not paid.  
Shortcuts: Open Latest Run, Awaiting Payment, All Runs.

## Historical and external months

If a month already has a Finance export, an ERP export, or a legacy status (`sent_to_erp`, `erp_processing`, `erp_confirmed`, `completed`, `partially_paid`), the stage is **Historical / External**. The month is read-only in this workspace. The note tells you to use historical Payroll Records.

**Payroll Records** is the older register: Run Summary, Employee Results, Payslips, with Generate and Release. When Finance integration is on, it shows Finance status (Not Sent, Queued, Sent, Processing, Received, Already Sent, Paid, Failed, Partially Failed). The sidebar Payroll item opens the current month workspace, not this historical screen.

## Clear a run

**Clear Payroll Run** is only for an HRMS company administrator, and only when clear-run is switched on. You must type `CLEAR PAYROLL`. That removes the month’s calculations, the payment mark, and active payslips. Salary structures, attendance, other months, and finance or bank records stay.

Use it when a draft was calculated on the wrong attendance. Do not use it after employees have received released payslips unless you intend to issue them again.

## Suggested monthly close

1. HR finishes leave, corrections, and overtime in the Attendance Workbench.
2. Payroll opens Monthly Attendance and confirms the month is calculated and not full of “Needs review”.
3. HR activates any missing salary structures and bank destinations.
4. Payroll calculates, reviews the register, and finalizes.
5. Finance pays outside HRMS. Payroll records the payment date, method, and reference.
6. Payroll generates payslips, checks one or two, then releases them.
7. Employees see the released slip on the dashboard. They do not see the register.
