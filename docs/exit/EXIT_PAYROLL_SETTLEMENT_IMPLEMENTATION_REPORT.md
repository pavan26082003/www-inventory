# Exit V2 → Payroll Exclusion → Exit Settlement — Implementation Report

Generated: 2026-09-30

## Verdict

Implemented and wired end-to-end on Exit Management V2 (source of truth). Additive schema applied. Monthly Payroll eligibility is centralized. V2-native Settlement + Withdrawal workflows are live with UI and API. Finance / payment / gratuity / encashment remain out of scope.

## Explicit contract answers

| Question | Answer |
|---|---|
| Payroll eligibility method changed | `HRMSPayrollModel::getPayrollEligibleEmployees()` — appends `ExitPayrollEligibility::notExcludedSql()` |
| V2 status used to trigger exclusion | `offboarding`, `completed`, `withdrawal_pending`, and `on_hold` **when** `approved_at IS NOT NULL` |
| V2 withdrawal workflow | `requestWithdrawal` → `withdrawal_pending` → `approveWithdrawal` (`withdrawn`) / `declineWithdrawal` (restore `pre_withdrawal_status`) |
| Settlement salary source | Active `hrms_employee_salary_structures.monthly_gross` prorated by calendar days 1…LWD |
| Settlement LOP source | `hrms_daily_attendance` through LWD (`absent` / `half_day` / unpaid leave) — not a second rules engine |
| Settlement OT source | Daily attendance **approved** hourly OT minutes + **approved** full-day OT (weighted multipliers) |
| Behavior when Payroll is locked/protected | `ExitPayrollBridgeService::assertPayrollMutableForLwd()` throws; no silent mutation |
| Behavior when Settlement is finalized | Withdrawal approval blocked until Settlement is reopened to draft |

## What was built

### Schema (additive / idempotent)
- `Databases/performance_pms_v2/DEV_Exit_V2_Payroll_Settlement_Schema.sql`
- Withdrawal columns on `hrms_exit_v2_cases`
- `recalculation_required` / `recalculation_reason` on `hrms_payroll_runs`
- `hrms_exit_v2_settlements` + `hrms_exit_v2_settlement_lines` (unique per brand+case)

### Services
- `ExitPayrollEligibility` — single exclusion rule + protected payroll statuses
- `ExitPayrollBridgeService` — mutable assert, recalculation flag, exclusion list for Payroll UI
- `ExitSettlementV2Service` — draft/ready/finalized/cancelled + reopen; calc reuses salary structure + attendance units

### Model / workflow
- Approve → does **not** change `hrms_users.status`; creates Settlement draft; marks payroll recalc; audits exclusion
- Withdrawal request / approve / decline with task skip + settlement cancel + payroll restore
- Cancel case also cancels open settlement / open tasks

### API / routes
- `POST .../withdrawal/request|approve|decline`
- `GET/POST .../settlement`, `ensure`, `recalculate`, `ready`, `finalize`, `reopen`

### UI
- Exit V2: Settlement tab + withdrawal actions
- Process Payroll: Included vs Exit Settlement KPIs + exclusion list with reason / LWD / settlement status

## Changed files

1. `Databases/performance_pms_v2/DEV_Exit_V2_Payroll_Settlement_Schema.sql` (new)
2. `app/Services/HRMS/ExitManagementV2/ExitPayrollEligibility.php` (new)
3. `app/Services/HRMS/ExitManagementV2/ExitPayrollBridgeService.php` (new)
4. `app/Services/HRMS/ExitManagementV2/ExitSettlementV2Service.php` (new)
5. `app/Services/HRMS/ExitManagementV2/ExitWorkflowService.php`
6. `app/Models/HRMS/ExitManagementV2/ExitManagementV2Model.php`
7. `app/Models/HRMS/HRMSPayrollModel.php`
8. `API/V1/HRMS/ExitManagementV2/ExitManagementV2ApiController.php`
9. `app/Config/HRMS_Routes.php`
10. `HRMS_Assets/js/exit-v2.js`
11. `app/Views/Hrms/pages/payroll/process-payroll.php`
12. `writable/exit_v2_payroll_settlement_qa.php` (new)
13. `docs/exit/EXIT_PAYROLL_SETTLEMENT_IMPLEMENTATION_REPORT.md` (this file)
14. `docs/exit/EXIT_PAYROLL_SETTLEMENT_QA_REPORT.md`
15. `docs/exit/EXIT_PAYROLL_SETTLEMENT_DB_CONTRACT.md`

## Remaining limitations

- Phase-1 Settlement does not post to Finance, pay banks, compute gratuity, leave encashment, asset recovery, or statutory F&F automation.
- Settlement Ready/Finalize requires Monthly Attendance finalized/locked for the LWD month (Not Ready otherwise — by design).
- Protected payroll periods must be reopened via existing Payroll reopen/recalculate before Exit approval/withdrawal can apply.
- Finalized Settlement must be explicitly reopened before withdrawal can cancel it.
- V1 Exit / V1 settlement worksheets are untouched (legacy only).
