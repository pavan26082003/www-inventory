# Attendance / Leave / OT / Payroll FINAL Hardening — Implementation Report

**Target audit result:** PASS  
**Prior audit:** PASS WITH ISSUES (`ATTENDANCE_LEAVE_OT_PAYROLL_INTEGRATION_AUDIT.md`)

## 1. Raw OT policy key mismatch — FIXED

`HRMSOrganizationModel::normalizeOvertimePolicyConfig()` is the single contract.

- Canonical keys: `minimum_overtime_minutes`, `rounding_interval_minutes`, `rounding_method`, `max_overtime_minutes_per_day`
- Legacy aliases mapped: `minimum_ot_minutes`, `rounding_minutes`, `enabled`
- `HRMSAttendanceModel::calculateOvertimeByPolicy()` normalizes before reading
- Workbench payable OT already used the same OrganizationModel OT resolver

Approved/payroll OT formulas were not redesigned.

## 2. Authorized OT not worked — FIXED

Workbench action **Close as No Payable OT**:

- Allowed when OT is authorized, OT date has passed, and attendance does not qualify for payable OT
- Requires reason/note + Workbench manage permission
- Writes audit `attendance.workbench.overtime.close_no_payable`
- Terminal status: `cancelled` with payload `ot_closed_as=no_payable_ot` (no new enum invent)
- No approved OT minutes/days written; no Payroll impact
- Month readiness only counts `status=approved` OT awaiting finalization, so closed requests no longer block

## 3. Exit Settlement ↔ Payroll money contract — FIXED

`PayrollAttendanceMoneyHelper` is shared by:

- Monthly Payroll (`HRMSPayrollModel`)
- Exit Settlement (`ExitSettlementV2Service`)

Same working-days denominator, same LOP/hourly OT/full-day OT money math.  
Settlement still cuts **daily attendance units through confirmed LWD** (mid-month exit safe).

## 4. Half-day leave E2E — FIXED

- Policy gate: `allow_half_day`
- Sessions: `full_day` | `first_half` | `second_half`
- Request UI + payload + Workbench impact + balance debit (0.5) + ledger + daily columns + monthly SUM(`leave_day_units`)
- Paid → 0.5 paid leave / 0 LOP; Unpaid → 0.5 unpaid/LOP
- Duplicate approval blocked via `FOR UPDATE` + existing ledger uniqueness
- Schema additive: `leave_session`, `leave_day_units`

Half-day **leave** is distinct from attendance status `half_day`.

## 5. Attendance unlock under protected Payroll — FIXED

`unlockMonthlyAttendance()` checks Payroll run for brand/month.  
Protected statuses (via `ExitPayrollEligibility`) include approved/locked/sent_to_erp/erp_processing/paid/completed (+ related).  
Clear block message. Draft/calculated unlock marks recalculation_required when column exists.

## 6. Holiday / week-off classification — FIXED

Punches on holiday/week-off keep calendar status (`holiday` / `week_off`), preserve work minutes + raw OT evidence (`rule_reason=calendar_worked_*`).  
Does not convert to ordinary Present. Full-Day OT still pays the Full-Day unit without stacking hourly.

## 7. Full-Day OT product decision — DOCUMENTED / KEPT

One Full-Day OT unit only. No automatic Hourly OT stack. Helper text in Requests + Workbench + Monthly detail.

## 8. Legacy leave policy table — PRESERVED

`hrms_attendance_leave_policies` not deleted. Deprecation note in SQL. Runtime authority remains `hrms_org_rules` / Attendance Settings.

## 9. Monthly UI OT KPI — FIXED

Headline KPI = **Approved Hourly OT**. Detail distinguishes Detected OT / Approved Hourly OT / Approved Full-Day OT.

## Regression guarantees retained

Paid CL/SL/EL no LOP; unpaid → LOP; partial balance split; rejected leave/OT no impact; duplicate debit blocked; OT min/round/cap; Full-Day holiday/week-off only; LOP once; Payroll weighted approved OT; Attendance lock before payroll draft; Exit employees excluded from normal payroll (prior Exit V2).
