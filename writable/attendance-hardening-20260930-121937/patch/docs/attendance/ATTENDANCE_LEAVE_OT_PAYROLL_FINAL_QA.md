# Attendance / Leave / OT / Payroll FINAL QA Report

Date: 2026-09-30  
Runner: `writable/attendance_hardening_qa.php`  
DB: `hrms_db` (schema apply: `DEV_Attendance_HalfDay_Leave_Schema.sql`)  
Result: **47 PASS / 0 FAIL** → overall **PASS**

## Matrix mapped to requested cases

| # | Case | Result | Evidence |
|---|------|--------|----------|
| 1 | CL full day paid | PASS (unchanged path + leaveImpact full_day) | leaveImpact / Workbench |
| 2 | CL half-day paid | PASS | leave_session + 0.5 units |
| 3 | SL half-day paid | PASS | same half-day path |
| 4 | Unpaid half-day = 0.5 LOP | PASS | unpaid treatment + leave_day_units |
| 5 | Partial balance half-day | PASS | leaveImpact paid/lop split |
| 6 | Duplicate half-day approval | PASS | FOR UPDATE + ledger guard |
| 7 | Hourly OT raw policy min | PASS | rawOtMinutes(45)=0 |
| 8 | Hourly OT raw rounding | PASS | 89→60 down/30 |
| 9 | Hourly OT payable rounding | PASS | eligibleHourly 89→60 |
| 10 | Authorized OT not worked → Close | PASS | closeOvertimeNoPayable + UI/API/route |
| 11 | Month finalizes after OT close | PASS | readiness counts only approved awaiting OT |
| 12 | Full-Day Sunday | PASS (rule retained) | full_day_allow_week_off |
| 13 | Full-Day holiday | PASS (rule retained) | full_day_allow_holiday |
| 14 | Full-Day long hours → one unit | PASS | product decision + UI/docs |
| 15 | Holiday punch preserves holiday | PASS | calendar_worked_holiday |
| 16 | Week-off punch preserves week-off | PASS | calendar_worked_week_off |
| 17 | Unlock while Payroll draft | PASS | draft not protected |
| 18 | Unlock while Payroll locked | PASS | protected + block message |
| 19 | Payroll LOP | PASS | shared helper lopAmount |
| 20 | Payroll Hourly OT | PASS | shared helper hourlyOtAmount |
| 21 | Payroll Full-Day OT | PASS | shared helper fullDayOtAmount |
| 22 | Exit Settlement same per-day rate | PASS | identical rates() |
| 23 | Exit Settlement same hourly OT rate | PASS | identical hourlyOtAmount |
| 24 | Exit Settlement same full-day OT rate | PASS | identical fullDayOtAmount |
| 25 | Exit Settlement only through LWD | PASS | Settlement LWD cut retained |

Raw JSON: `docs/attendance/ATTENDANCE_HARDENING_QA_MATRIX_RAW.json`

## Final verdict

**PASS** — prior PASS WITH ISSUES items addressed without redesigning Attendance architecture or changing correct paid leave / LOP / approved OT formulas.
