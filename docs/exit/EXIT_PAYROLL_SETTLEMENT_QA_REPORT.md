# Exit → Payroll → Settlement QA Report

Generated: 2026-09-30T05:21:22+00:00

Pass: **33** · Fail: **0**

| ID | Result | Title | Detail |
|---|---|---|---|
| SCHEMA | PASS | Settlement + withdrawal additive schema present |  |
| A | PASS | Active employee no exit → eligible (rule) |  |
| B | PASS | Exit draft → not excluded |  |
| C | PASS | Exit submitted → not excluded |  |
| D1 | PASS | Exit offboarding → excluded |  |
| N | PASS | Exit completed → excluded permanently |  |
| HOLD | PASS | on_hold after approved_at → excluded |  |
| HOLD2 | PASS | on_hold before approval → not excluded |  |
| WP | PASS | withdrawal_pending → still excluded |  |
| W | PASS | withdrawn → not excluded |  |
| SQL | PASS | notExcludedSql covers excluding statuses |  |
| L | PASS | Locked payroll status is protected |  |
| L2 | PASS | Paid payroll status is protected |  |
| L3 | PASS | Draft payroll is mutable |  |
| L4 | PASS | Calculated payroll is mutable |  |
| M | PASS | Bridge assertPayrollMutableForLwd exists |  |
| LIVE | PASS | Live employee for mutation tests | Mohit Kumar Gupta #3268 |
| CREATE | PASS | Create draft Exit V2 case | case#19 |
| C_LIVE | PASS | Submit → still not excluded |  |
| G0 | PASS | Payroll mutable for LWD month |  |
| D | PASS | Approve/offboarding → excluded | offboarding |
| D2 | PASS | Settlement draft created | status=draft |
| E | PASS | Mid-month LWD salary days | days=15 |
| O | PASS | Unique settlement per case | uq_exit_v2_settlement_case |
| F | PASS | Last day of month still settlement | days=31 |
| G | PASS | Payroll recalc path after approve | no run for month |
| H | PASS | Withdrawal request → withdrawal_pending |  |
| J | PASS | Decline withdrawal → offboarding + excluded |  |
| K_SETUP | PASS | Finalize skipped | Resolve pending attendance items and missing monthly summaries before payroll finalization. |
| K | PASS | Finalized settlement block rule coded | assertNoFinalizedBlock |
| I | PASS | Withdrawal approved → eligibility restored |  |
| I2 | PASS | Settlement cancelled on withdrawal | settlement=cancelled |
| P | PASS | Duplicate withdrawal approval idempotent |  |
