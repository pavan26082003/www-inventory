# E-Factor HRMS Attendance End-to-End QA Report

Date: 2026-09-29  
Runtime: PHP 7.4-compatible CodeIgniter 4, MySQL, Vanilla JavaScript  
Data authority: `hrms_db` (the ERP database `factor_db2` was not modified)

## Outcome

The governed Attendance workflow was exercised from policy evaluation through payroll calculation:

`Attendance Settings -> Employee Request -> Attendance Workbench -> Daily Attendance -> Monthly Attendance -> Finalize/Reopen -> Payroll`

All deterministic workflow scenarios passed. The final local results were:

- Attendance static contract suite: **24 passed, 0 failed**
- Attendance transactional runtime suite: **28 passed, 0 failed**
- Authenticated page/API route suite: **8 passed, 0 failed**
- Daily Attendance rendered-page suite: **PASS**
- PHP lint for every changed PHP/view/test file: **PASS**
- HRMS PHP 7.4 static compatibility scan: **367 files scanned, 0 issues**
- Rendered Daily Attendance JavaScript syntax (`node --check`): **PASS**

The runtime fixture used the existing clearly identified demo employee `PMS-DEMO-WH-FLD` (HRMS user 3226) and January 2030. The suite removes its requests, rules, calendar event, ledger entries, daily rows, monthly summaries, correction rows, and audit rows in `finally`, including after a test failure.

## Known production error

### Error

`Data truncated for column 'transaction_type' at row 1`

### Root cause

`hrms_leave_transactions.transaction_type` is:

`ENUM('earned','used','reversed','adjustment','carry_forward','rewarded') NOT NULL`

Attendance Workbench was writing the unaccepted values `credit` for allocation and `debit` for leave consumption. The same writer also omitted the required `transaction_date` in one path. The database contract was correct; the new Workbench writer was not.

Historical inspection showed four existing rows and all used the accepted value `used`. No historical row required conversion.

### Fix

- Policy allocation writes `earned`.
- Approved paid-leave consumption writes `used`.
- Both writers always write a valid `transaction_date`.
- A failed ledger insertion now throws and rolls back the entire approval transaction.
- Leave approvals are row-locked and revalidate the request state.
- An additive unique key now enforces one leave ledger reference per approved Workbench request.

### Retest

**PASS.** Approval created exactly one `used` ledger row with the correct date, days, before balance, and after balance. A duplicate approval was rejected and did not deduct the balance twice.

Mohit Kumar Gupta's real local request (request ID 135) was deliberately not mutated during QA. After testing it remained `pending`, with no Workbench ledger row and no Daily Attendance mutation. The same approval code path was tested with deterministic data.

## Bugs fixed: before and after

| Area | Before | After |
|---|---|---|
| Leave ledger values | Workbench wrote invalid `credit` / `debit` values | Uses schema-supported `earned` / `used` |
| Leave ledger date | A writer could omit required `transaction_date` | Every credit/use row has the effective transaction date |
| Approval atomicity | Ledger insertion could fail after part of the workflow had changed | Insert failure throws and the approval transaction rolls back |
| Leave idempotency | Concurrent/double approval relied only on application timing | Request is selected `FOR UPDATE`, state is rechecked, and DB unique reference prevents duplicate ledger rows |
| Leave Daily source | Workbench used invalid `source='workbench_leave'` | Uses valid `source='manual'`; provenance remains in request ID, reason, and audit fields |
| Returned requests | `returned_for_information` could inflate manager action counters and show decision actions | It remains visible but is labelled `Waiting for Employee` and is excluded from actionable counts/actions |
| OT decision race | Concurrent manager decisions could both act on an open request | OT request is row-locked and state-revalidated inside the transaction |
| Correction race | Duplicate approve/reject calls could race | Correction approve and reject both lock and revalidate pending state |
| Manager authority bridge | Assigned Attendance managers could fail the generic Request review check | `attendance.workbench.manage` and `attendance.corrections.manage` satisfy Attendance review authority while self-approval stays blocked |
| Finalize/reopen history | Lock state changed without explicit lifecycle audit entries | Finalize and reopen write governed audit records |
| Daily page regression test | Test expected a retired auto-sync function and console marker | Test now verifies the current explicit force-sync and non-blocking HRMS data fallback |

## Required scenario matrix

| Scenario | Expected | Actual | Result |
|---|---|---|---|
| Casual leave, sufficient balance | Paid leave; one balance use; no LOP | Paid SL/CL path creates paid Daily row and one `used` ledger transaction | PASS |
| Casual leave, partial LOP | 2 paid + 1 LOP; balance 2 -> 0 | `paid_days=2`, `lop_days=1`, balance 2 -> 0 | PASS |
| Unpaid leave | No paid balance use; 2 LOP days | Daily rows are `on_leave/lop`; monthly unpaid and LOP both increase | PASS |
| Leave reject | No ledger, Daily, monthly, or payroll impact | No attendance/payroll mutation | PASS |
| Correction approve | Apply requested values and recalculate | Corrected row stored with `source=correction` | PASS |
| Correction duplicate | Second action rejected | Pending-state guard stopped second approval | PASS |
| Correction reject | No Daily mutation | No matching Daily row was created | PASS |
| Hourly OT actual 2h43m | Round down to 2h30m at 1.5x | 150 approved minutes and 225 weighted minutes | PASS |
| Hourly OT below minimum | No payable OT | Approved payable minutes remained zero | PASS |
| Hourly OT max/day | Cap at configured maximum | Cap enforced | PASS |
| Full-Day Sunday OT | One approved day | One full-day OT unit | PASS |
| Full-Day holiday OT | One approved day | One full-day OT unit | PASS |
| Full-Day normal workday | Must not become payable Full-Day OT | Authorization may wait for evidence, but payable full-day value remained zero | PASS |
| OT rejected | No payroll OT | No payable units | PASS |
| OT approved without attendance | Authorization only; no payable OT | Stayed awaiting attendance evidence | PASS |
| No OT double counting | Full-day coverage not repeated as hourly OT | Monthly full-day and hourly units remained independently governed | PASS |
| Monthly aggregation | Paid/unpaid/LOP/approved OT totals from Daily rows | Paid 3, unpaid 3, LOP 3, hourly 150, weighted hourly 225, full-day 2, weighted full-day 3 | PASS |
| Finalize with unresolved evidence | Block lock | Two authorized OT items blocked finalization | PASS |
| Finalize when ready | Lock complete employee population | 37 active employees, no missing summaries, month locked | PASS |
| Locked-month manual mutation | Reject | Rejected with reopen instruction | PASS |
| Locked-month Workbench approval | Reject | Leave approval rejected before attendance mutation | PASS |
| Locked-month recalculation | Preserve locked summary | Recalculation did not rewrite the locked summary | PASS |
| Reopen | Unlock and audit | Finalize and reopen audit entries both present | PASS |
| Payroll LOP | Rs.30,000 / 30 x 2 = Rs.2,000 once | LOP deduction exactly Rs.2,000 | PASS |
| Payroll hourly OT | Rs.200 x 2.5h x 1.5 = Rs.750 | OT earning Rs.750 | PASS |
| Payroll Full-Day OT | Rs.1,000 x 1 day x 1.5 = Rs.1,500 | OT earning Rs.1,500 | PASS |
| Paid leave payroll | No LOP deduction | Zero LOP deduction | PASS |
| Bank independence | Attendance math unchanged by bank ID | Bankless and banked attendance calculations match | PASS |
| Duplicate approval | No double balance/Daily/payroll impact | Second call rejected; unique reference protects ledger | PASS |
| Employee permission | Cannot approve another/self-assigned request | Server rejected the action | PASS |
| Assigned manager permission | Scope-based Attendance review allowed | Assigned manager decision succeeded | PASS |
| HR/Admin permission | All Attendance pages and read APIs available | Five pages and three JSON endpoints returned HTTP 200 | PASS |

## UI, routing, and JavaScript verification

Authenticated brand-admin route checks passed for:

- Attendance Settings
- Requests
- Attendance Workbench
- Daily Attendance
- Monthly Attendance
- Workbench data API
- Daily data API
- Monthly data API

The Workbench now distinguishes employee-response waiting states from manager-action states, refreshes its counters after decisions, disables the submitted modal action, and uses inline toast messages rather than browser alerts.

The Daily page was rendered through Apache, its final interpolated inline JavaScript passed `node --check`, and its 39 returned rows matched `filtered_employee_count=39` and `total_employees=39`. A failed optional device sync still returned parseable JSON and Daily Attendance immediately reloaded the latest HRMS-owned data.

An ordinary employee login was denied direct Workbench access with HTTP 403, while the brand-admin session received HTTP 200. This preserves the company-wide attendance boundary.

## Policy authority

Leave and overtime decisions resolve policy through the current Attendance Settings organization-rule architecture. The Workbench does not evaluate a second hidden leave policy. Legacy tables may remain for compatibility, but they are not the authority for new Workbench decisions.

## Data safety and cleanup

- No SQL was run against `factor_db2` except creation/deletion of a short-lived CodeIgniter QA session in the authenticated HTTP test.
- No employee/payroll business records were written to `factor_db2`.
- The deterministic `ATT-QA-203001-*` records are absent after the final run.
- January 2030 QA Daily and Monthly records are absent after the final run.
- The real Mohit request was not approved or rejected by the test.
- The SQL migration is additive, idempotent, and history-preserving.

## Remaining limitations

1. The configured external attendance-device API returned HTTP 422 locally: all company mappings failed upstream. The application fallback was verified, but a real device import cannot be certified until that external API/configuration is available.
2. The in-app browser was unavailable in this workspace. Route rendering, server HTML, shared UI hooks, permission state, error/empty-state source contracts, and final JavaScript syntax were verified; a human visual pass at 1440/1280/tablet and dark mode remains recommended before production release.
3. The runtime suite exercises the payroll calculation service without committing a real salary disbursement. This is intentional: Attendance readiness and calculation must remain independent of bank/disbursement setup.
4. The local CLI is PHP 8.2.31, not PHP 7.4.33. The complete active HRMS PHP tree passed the dedicated PHP 7.4 compatibility scan (367 files, zero incompatible syntax/API findings), but exact PHP 7.4.33 execution must be repeated on the deployment server.

## Commands used for final acceptance

```text
php tests/hrms/attendance_final_qa_static_verify.php
php tests/hrms/attendance_final_qa_runtime_verify.php
php tests/hrms/attendance_final_http_verify.php
php tests/hrms/hrms_daily_attendance_render_test.php
php tests/hrms/check_hrms_php74_compat.php
php -l <each changed PHP/view/test file>
```
