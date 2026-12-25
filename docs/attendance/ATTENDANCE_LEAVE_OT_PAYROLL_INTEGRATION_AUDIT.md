# Attendance · Leave · OT · Payroll Integration Audit

**Status:** READ-ONLY — no code, schema, or data was modified.  
**Source of truth:** Current local HRMS codebase + live `hrms_db` DESCRIBE/SHOW (SELECT-only).  
**Generated:** 2026-09-30  
**Stack:** CodeIgniter 4 · PHP 7.4.33 · MySQL

---

## 1. Executive Summary

### Overall result: **PASS WITH ISSUES**

The intended architecture is largely implemented:

```
Attendance Settings → Leave/OT Request → Attendance Workbench
  → Daily Attendance → Monthly Attendance → Finalize/Lock → Payroll
```

**What works correctly (verified in code):**

- Attendance Settings (`leave_cl_policy` / `overtime_policy` org rules) is the **runtime** policy authority for CL/SL/EL/Unpaid and OT.
- Leave approve/reject happens only in Attendance Workbench (Request Center is blocked).
- Paid leave writes `payroll_treatment='paid'` and does **not** enter LOP.
- Unpaid / exhausted balance (when LOP-after-exhaustion) writes `payroll_treatment='lop'`.
- Partial paid + partial LOP (e.g. balance 2 / request 3) splits **by whole working day** into separate Daily rows.
- Leave ledger uses ENUM-safe `used` / `earned` (prior `debit`/`credit` truncation risk is cleared on write paths).
- Duplicate leave debit guarded by `FOR UPDATE` + ledger pre-check + unique key `uq_awb_leave_tx_reference`.
- Hourly / Full-Day OT require request + Workbench auth + finalize into `approved_*` fields.
- Payroll pays **weighted approved OT** only; raw OT is not used for money.
- Full-Day OT does not also pay Hourly OT for the same request (one `overtime_request_id` per day).
- LOP is deducted **once**: full monthly gross − `(lop_days × perDay)` (no double proration).
- Paid leave does not reduce salary.
- Payroll draft **requires** monthly attendance `locked`.
- Self-approval of Workbench leave/OT is denied.

**Material issues:**

| Sev | Issue |
|---|---|
| **High** | Raw OT detection uses policy keys `minimum_ot_minutes` / `rounding_minutes`, while Settings stores `minimum_overtime_minutes` / `rounding_interval_minutes` — raw detection ignores Settings min/round. |
| **High** | Authorized OT that never becomes payable (`authorized_ot_awaiting_finalization`) permanently blocks month finalize. |
| **High** | Exit Settlement V2 **re-sums daily attendance through LWD** and uses **calendar-day** rates — does **not** reuse locked monthly payroll units / `working_days` denom. |
| **Medium** | Half-day leave is policy-flagged but **not** requestable/applied end-to-end. |
| **Medium** | Attendance unlock does not check locked payroll → stale locked payroll risk. |
| **Medium** | Full-Day OT never pays excess hours as Hourly OT on the same day. |
| **Low** | Legacy table `hrms_attendance_leave_policies` still exists (8 rows) but is not consulted. |
| **Low** | Monthly overview KPI can show raw OT while payroll uses approved/weighted. |

---

## 2. Leave Architecture

Leave is **not** a standalone module. It is embedded in Requests + Attendance Workbench.

### Controllers / API
| Component | Path |
|---|---|
| Workbench decide | `API/V1/HRMS/HRMSAttendanceApiController.php` → `workbench_leave_decision` |
| Requests intake | `API/V1/HRMS/HRMSRequestsApiController.php` → `store` (approve/reject blocked for leave) |
| Settings | `API/V1/HRMS/HRMSOrganizationApiController.php` → attendance rules |
| Page shell | `app/Controllers/HRMS/HRMSController.php` |

### Models
| Model | Role |
|---|---|
| `HRMSAttendanceWorkbenchModel` | `decideLeave`, `leaveImpact`, balance debit, ledger |
| `HRMSOrganizationModel` | `getLeavePolicyForEmployeeDate` — sole policy resolver |
| `HRMSRequestModel` | create leave; block Request-Center approve |
| `HRMSAttendanceModel` | `applyWorkbenchLeaveDay`, monthly recalc, lock |
| `HRMSPayrollModel` | consumes monthly paid/unpaid/LOP |
| `HRMSEmployeeModel` | leave snapshot for employee UI |

### Views
- `app/Views/Hrms/pages/requests.php`
- `app/Views/Hrms/pages/attendance/workbench.php`
- `app/Views/Hrms/pages/organization/attendance-rules.php`
- `app/Views/Hrms/pages/attendance/monthly.php`

### Routes (selected)
- `POST hrms/admin/requests/store`
- `GET hrms/admin/attendance/workbench/data`
- `POST hrms/admin/attendance/workbench/leave/decision`
- `GET hrms/admin/page/attendance-rules`

### Tables
| Table | Role |
|---|---|
| `hrms_requests` | Leave intake (`request_type='leave'`) |
| `hrms_org_rules` | `rule_type='leave_cl_policy'` config |
| `hrms_leave_balances` | Annual balances |
| `hrms_leave_transactions` | Ledger |
| `hrms_daily_attendance` | `on_leave` + `payroll_treatment` |
| `hrms_monthly_attendance_summaries` | Aggregates |

### Parallel legacy (not Workbench/Payroll path)
- RiseCRM-style `Leaves` / `Leave_types` controllers — gated by `module_leave`; **not** wired into Workbench `payroll_treatment`.

---

## 3. Leave Policy Source of Truth

**Verdict: Attendance Settings is the SINGLE runtime policy source.**

```php
// HRMSAttendanceWorkbenchModel::leavePolicy
// Attendance Settings / Organization Rules is the only policy authority.
// the legacy hidden leave-policy table is intentionally not consulted.
return $this->organizationModel->getLeavePolicyForEmployeeDate(...);
```

- Persisted as `hrms_org_rules.rule_type = 'leave_cl_policy'` (name historical; config holds CL/SL/EL/Unpaid).
- Legacy table `hrms_attendance_leave_policies` **exists** in `hrms_db` (8 rows) but has **no active PHP runtime reads** under modern HRMS leave path.

### Policy fields (per type `casual_leave` / `sick_leave` / `earned_leave` / `unpaid_leave`)

| Field | Config key | Notes |
|---|---|---|
| enabled | `{type}_enabled` | |
| paid/unpaid | `{type}_is_paid` | Unpaid forced unpaid |
| balance required | `{type}_balance_required` | Unpaid forced 0 |
| entitlement | `{type}_annual_entitlement` | |
| accrual | `{type}_monthly_accrual` | |
| carry-forward | `{type}_carry_forward` | |
| max carry-forward | `{type}_max_carry_forward` | |
| LOP after exhaustion | `{type}_lop_after_exhaustion` | |
| half-day allowed | `{type}_allow_half_day` | UI often hardcoded; **not applied** |
| approval required | `{type}_requires_approval` | Forced Workbench path; cosmetic |

**Code paths that read policy:** Workbench `leaveImpact` / `decideLeave`; Requests create (type validation); Organization Settings save/load; employee leave snapshot.

---

## 4. Leave Balance / Ledger

### Tables
- `hrms_leave_balances` — `available_days`, `used_days`, `leave_type`, `balance_year`, `status`
- `hrms_leave_transactions` — ledger

### `transaction_type` ENUM (live DB)
```
enum('earned','used','reversed','adjustment','carry_forward','rewarded')
```

### Current write values
| Path | Value |
|---|---|
| Accrual / init credit | `earned` |
| Workbench approve debit | `used` |

**“Data truncated for column transaction_type”:** prior risk from `debit`/`credit` — **resolved** on current write paths (static QA asserts no debit/credit). Live ENUM matches writers.

### Duplicate protection
1. `SELECT … FROM hrms_requests … FOR UPDATE` — status must be pending-like  
2. Pre-check ledger by `reference_type='attendance_workbench_leave'` + `reference_id`  
3. Unique key `uq_awb_leave_tx_reference (brand_id, reference_type, reference_id)` — **present in live DB**

### Behaviors
| Event | Balance / ledger |
|---|---|
| Sufficient balance approve | Debit once (`used` = paid days) |
| Partial LOP | Debit only paid portion |
| Reject | No debit |
| Duplicate approve | Blocked |
| Withdrawal/cancel after approve | **No dedicated reverse path found** in Workbench leave (gap if business needs post-approve cancel) |

---

## 5. Paid Leave Payroll Behavior

When CL/SL/EL are configured paid:

1. Daily: `status='on_leave'`, `payroll_treatment='paid'`
2. Monthly: `paid_leave_days` += 1 per such day; **not** in `unpaid_leave_days` / LOP portion from leave
3. Payroll: `earned_gross = monthly_gross` (full); LOP deduction uses `lop_days` only — **paid leave does not reduce salary**

### Field chain
| Layer | Fields |
|---|---|
| Daily | `payroll_treatment` (`paid` \| `lop`) |
| Monthly | `paid_leave_days`, `unpaid_leave_days`, `leave_days` (total on_leave), `lop_days` |
| Payroll | Reads `paid_leave_days` / `unpaid_leave_days` / `lop_days`; `leave_days` is snapshot only |

**Ambiguous `leave_days`:** still selected into payroll employee row, but money path does **not** deduct from it when `paid_leave_days` / `lop_days` columns exist. Fallback if `paid_leave_days` missing: treats all `leave_days` as paid (schema currently has the columns).

---

## 6. LOP Behavior

Monthly:
```
lop_days = absent_days + 0.5×half_days + unpaid_leave_days
unpaid_leave_days = on_leave AND payroll_treatment='lop'
```

Contributors: **Absent**, **Half-day attendance**, **Unpaid / LOP leave**.

Unpaid Leave does **not** count as paid leave when treatment is `lop`.

---

## 7. Partial LOP Behavior

`leaveImpact` (strict approve):

- `paidDays = min(requested, available)`
- shortfall → `lop` if `lop_after_exhaustion`, else block
- Each working date assigned whole-day `paid` then `lop`

**Example balance=2, request=3 working days:**  
Daily: 2× `paid` + 1× `lop` → Monthly `paid_leave_days=2`, unpaid/LOP leave +1 → Payroll deducts **1** LOP day (plus any absences).

**Limitation:** no intra-day split (cannot be 0.5 paid + 0.5 LOP on one calendar date via leave request).

---

## 8. Half-Day Leave

| Layer | Status |
|---|---|
| Policy `allow_half_day` | Present |
| Request UI | **No** half-day control |
| `leaveImpact` | Whole working days only |
| Daily leave apply | Full-day `on_leave` only |
| Attendance `half_day` status | Separate punch/threshold concept |

**Verdict:** Half-day leave is **not end-to-end supported**. Half-day **attendance** LOP (0.5 in `lop_days`) is supported separately.

---

## 9. Hourly OT Architecture

```
Request (hrms_requests, overtime_type=hourly)
  → Workbench decideOvertime (authorize → approved)
  → [optional auto-finalize if evidence ready]
  → finalizeOvertime → daily approved_overtime_minutes + multiplier + overtime_request_id
  → monthly weighted_overtime_minutes
  → Payroll money
```

### Key methods
- `HRMSRequestModel` overtime create/validate  
- `HRMSAttendanceWorkbenchModel::decideOvertime`, `finalizeOvertime`, `overtimeImpact`, `eligibleHourlyOvertime`  
- `HRMSAttendanceModel::applyWorkbenchOvertime`, `calculateOvertimeByPolicy` (raw)  
- `HRMSPayrollModel::calculateEmployeePayroll`

### Stages
`pending_authorization` → `authorized_awaiting_attendance` → `ready_to_finalize` → `finalized` | `closed`

---

## 10. Hourly OT Policy

From Attendance Settings `overtime_policy` via `getOvertimePolicyForEmployeeDate`:

| Setting | Used by payable (`eligibleHourlyOvertime`) | Used by raw (`calculateOvertimeByPolicy`) |
|---|---|---|
| `minimum_overtime_minutes` (default 60) | **Yes** | **No** — reads `minimum_ot_minutes` |
| `rounding_interval_minutes` (default 30) | **Yes** | **No** — reads `rounding_minutes` |
| `rounding_method` (`down`/`up`/`nearest`) | **Yes** | Raw always floor if rounding key present |
| `max_overtime_minutes_per_day` (240) | **Yes** | No (request validation only) |
| `hourly_multiplier` (1.5) | Yes → approved multiplier | No |
| `overtime_after_minutes` | Indirect (raw base) | **Yes** — threshold for raw |
| `requires_approval` | Forced 1 | — |

### Example (Settings path — payable)
Actual raw 2h43m = 163m; min 60; round 30 down; max 4h:  
`eligible = floor(min(163,240)/30)*30 = 150` → **2h30m** — **implemented correctly for payable finalize**.

Raw detection may still show unrounded/unfiltered minutes because of key mismatch (**High** issue).

---

## 11. Full-Day OT Architecture

| Rule | Actual |
|---|---|
| Eligibility | Calendar `week_off` or `holiday` + flags `full_day_allow_week_off` / `full_day_allow_holiday` |
| Normal weekday | Rejected at request and finalize |
| Request required | Yes |
| Min worked | `full_day_min_minutes` (default 420) |
| Payable | Flat `1.0` day × `full_day_multiplier` |
| Excess hours | **Not** converted to Hourly OT |

---

## 12. OT Double-Counting Review

| Scenario | Actual |
|---|---|
| Full-Day finalized | `payable_minutes=0`, `approved_full_day_overtime=1` |
| Second OT same day | Blocked — another `overtime_request_id` already set |
| Sunday Full-Day 09:00–18:00 | 1 Full-Day OT; 0 Hourly from that request |
| 09:00–21:00 same Full-Day request | Still **only** 1 Full-Day OT — **no excess hourly** |

Payroll uses separate buckets: `weighted_overtime_minutes` + `weighted_full_day_overtime_days` — no automatic double pay from one finalize.

---

## 13. Raw OT vs Approved OT

| Consumer | Raw `overtime_minutes` / monthly `total_overtime_minutes` | Approved / weighted |
|---|---|---|
| Daily evidence | Written by punch rules | Written only by Workbench finalize |
| Monthly money fields | Stored separately | `approved_overtime_minutes`, `weighted_*`, `full_day_*` |
| Payroll | **Not used for money** | Uses weighted (fallback to approved unweighted) |

---

## 14. Monthly Attendance Contract

Populated by `HRMSAttendanceModel::recalculateMonthlySummaryForUser`:

| Field (actual name) | Meaning |
|---|---|
| `present_days` | present + late + WFH |
| `paid_leave_days` | on_leave + treatment paid |
| `unpaid_leave_days` | on_leave + treatment lop |
| `absent_days` | absent |
| `half_days` | half_day status |
| `lop_days` | absent + 0.5×half + unpaid_leave (**not** named `total_lop_days` / `absent_lop_days`) |
| `holiday_days` / `week_off_days` | calendar statuses |
| `payable_days` | present + 0.5×half + paid_leave |
| `approved_overtime_minutes` | SUM daily approved hourly |
| `weighted_overtime_minutes` | SUM approved × multiplier |
| `full_day_overtime_days` | SUM approved full-day units |
| `weighted_full_day_overtime_days` | SUM full-day × multiplier |
| `total_overtime_minutes` | SUM **raw** |
| `status` | `draft` / `calculated` / `locked` |
| `locked_by_user_id` / `locked_at` | Finalize markers (**not** `finalized_by` / `finalized_at`) |

There are **no** columns named `absent_lop_days`, `half_day_lop_days`, `total_lop_days`, `approved_hourly_ot_minutes`, `approved_full_day_ot_days` — equivalents above are used.

---

## 15. Attendance Finalization / Lock

`getMonthlyPayrollReadiness` / `lockMonthlyAttendance`:

**Blocks finalize while:**
- Missing monthly summaries vs active employees
- Pending corrections
- Pending leave/OT (`pending` / `under_intake_review` / `returned_for_information`)
- Approved OT without matching daily `overtime_request_id` (`authorized_ot_awaiting_finalization`)
- Already fully locked (idempotent success)

**Stored:** `status='locked'`, `locked_by_user_id`, `locked_at`, audit `attendance.month.finalize`.

Payroll: `generatePayrollDraft` requires `attendanceReadiness.locked === true`.

---

## 16. Lock Protection

`isMonthlyAttendanceLocked` blocks (among others):
- New leave / OT / correction requests for that month  
- OT authorize / finalize  
- Leave apply / manual attendance / correction approve  
- Monthly recalc (returns existing locked row)

**Gap:** `unlockMonthlyAttendance` does **not** verify whether a payroll run for that month is already locked/paid — attendance can reopen under protected payroll (**Medium**).

Punch ingest may still write device data, but daily classification/upsert is frozen when locked.

---

## 17. Payroll Attendance Input

| Item | Location |
|---|---|
| Controller/API | Payroll generate via admin payroll APIs → `HRMSPayrollModel` |
| Method | `generatePayrollDraft` → `getPayrollEligibleEmployees` → `calculateEmployeePayroll` |
| Source | `hrms_monthly_attendance_summaries` LEFT JOIN by month |
| LOP | `ms.lop_days` |
| Hourly OT | `ms.weighted_overtime_minutes` (fallback approved minutes) |
| Full-Day OT | `ms.weighted_full_day_overtime_days` |
| Paid leave | `ms.paid_leave_days` (payable context; not deducted) |
| Gate | Requires monthly attendance locked |

---

## 18. LOP Formula Trace

```text
earnedGross = monthlyGross                    // NOT prorated by payable_days
perDay      = monthlyGross / workingDays
lopDeduction = lopDays × perDay               // once
net         = earnedGross + OT + … − (… + lopDeduction)
```

**Example:** Gross ₹30,000 · denom 30 · LOP 2  
→ perDay ₹1,000 → LOP ₹2,000 → pay base ₹28,000 before other statutory/OT.

**No double deduction** with payable-day proration (explicitly removed; comments in `calculateEmployeePayroll`).

---

## 19. Hourly OT Money Trace

```text
perDay    = monthlyGross / workingDays
perMinute = perDay / 480
hourly$   = weighted_overtime_minutes × perMinute
```

Multiplier baked into `weighted_overtime_minutes` at monthly recalc (`approved_minutes × GREATEST(1, multiplier)`), multiplier from Workbench policy (`hourly_multiplier`, default 1.5).

**Example:** rate ₹200/hour (= ₹200/60 per minute) with weighted 150 min @ already-applied 1.5:  
If caller means unweighted 2.5h × 1.5 × ₹200 = ₹750 — matches when weighted minutes = 150 and perMinute = 200/60.

With gross-based rate: ₹30,000/30/480 × (2.5×60×1.5) = ₹1000/480 × 225 = **₹468.75** (different from fixed ₹200/h example — rate is **derived from salary**, not a separate hourly bank rate).

---

## 20. Full-Day OT Money Trace

```text
fullDay$ = weighted_full_day_overtime_days × perDay
```

**Example:** daily rate ₹1,000 · 1 Full-Day @ 1.5× → weighted 1.5 → **₹1,500**.

---

## 21. Paid Leave Money Check

Gross ₹30,000 · 1 Casual Leave paid · 0 LOP → `lop_days` unchanged by that leave → **no salary reduction** from that day. Confirmed.

---

## 22. Finalization → Payroll Readiness

| Case | Behavior |
|---|---|
| A. Not finalized | Generate draft throws; UI shows attendance not finalized |
| B. Finalized/locked | Draft allowed (subject to other payroll gates) |
| C. Reopened after draft | Unlock → `calculated`; re-generate blocked until re-lock; existing draft can be stale |
| D. Payroll already locked | `generatePayrollDraft` refuses mutation; attendance unlock still possible (**gap**) |

---

## 23. Request / Workbench Status Consistency

- Leave/OT decisions update `hrms_requests.status` via `reviewAttendanceWorkbenchRequest` (`approved` / `rejected`).
- Request Center cannot independently approve leave/OT.
- OT has Workbench **stage** derived from request status + daily finalize evidence (`authorized_awaiting_attendance` / `ready_to_finalize` / `finalized`) — not a separate DB status column.
- Risk: request can stay `approved` while OT never finalizes → blocks month lock (**High** operational trap).

---

## 24. Idempotency

| Concern | Guard |
|---|---|
| Double leave debit | FOR UPDATE + ledger check + unique `(brand_id, reference_type, reference_id)` |
| Duplicate Daily leave day | Upsert by user/date unique `uq_hrms_daily_attendance_user_date` + conflict checks |
| Duplicate OT finalize | One `overtime_request_id` per day; second request blocked |
| Month lock | Idempotent if already locked |
| Duplicate Monthly | Recalc replaces summary fields for user/month |

---

## 25. Permission / Role Flow

| Actor | Keys / behavior |
|---|---|
| Employee | `requests.create` / view own; **cannot** Workbench-act on own row (`canActOnRow` denies self) |
| Manager | Inbox assignee (`is_inbox`) or scoped permissions |
| HR/Admin | `attendance.workbench.manage` / `attendance.corrections.manage` / `requests.manage` / admin roles |
| Settings | `organization_rules.view` / `.manage` |
| Payroll | `payroll.view` / `payroll.process` |

No dedicated `leave.approve` / `ot.approve` keys — Workbench permissions cover both.

---

## 26. Exit Settlement Interaction

`ExitSettlementV2Service`:

- Sums **daily** attendance from month-start through LWD (`attendanceUnitsThroughLwd`)
- Uses **approved_*** OT fields (good — not raw)
- LOP from absent / half_day / on_leave with treatment `lop`|`unpaid`
- Day rate = `monthly_gross / days_in_month` (**calendar**), not payroll `working_days`
- Base = prorate through LWD − LOP + OT

**Does NOT read `hrms_monthly_attendance_summaries` locked units.**  
Same Attendance **tables/fields** for OT/LOP evidence, but **independent recalculation** and **different money denominator** vs Monthly Payroll.

Exiting employees are excluded from monthly payroll via `ExitPayrollEligibility` (separate concern).

---

## 27. Database Contract Audit

| Code value | table.column | Accepted DB | Result |
|---|---|---|---|
| `used` / `earned` | `hrms_leave_transactions.transaction_type` | ENUM earned/used/reversed/adjustment/carry_forward/rewarded | **PASS** |
| `debit` / `credit` (legacy) | same | Not in ENUM | Would FAIL — **not written anymore** |
| leave/ot request statuses | `hrms_requests.status` | pending/approved/rejected/cancelled/under_intake_review/returned_for_information/… | **PASS** |
| `on_leave` + `paid`/`lop` | `hrms_daily_attendance.status` + `payroll_treatment` | status ENUM includes on_leave; treatment varchar | **PASS** |
| approved OT minutes/days | daily `approved_overtime_minutes`, `approved_full_day_overtime`, multipliers | int/decimal present | **PASS** |
| monthly paid/unpaid/lop/OT | monthly summary columns listed in §14 | present | **PASS** |
| finalize lock | `status` locked + `locked_by_user_id`/`locked_at` | ENUM draft/calculated/locked | **PASS** (names ≠ finalized_*) |
| `leave_cl_policy` rule type | `hrms_org_rules.rule_type` | varchar + config_json | **PASS** (naming legacy) |
| legacy leave policies table | `hrms_attendance_leave_policies` | exists, unused at runtime | **ISSUE** (orphan data) |

---

## 28. Scenario Matrix

| Scenario | Expected | Actual (code) | Result |
|----------|----------|---------------|--------|
| CL sufficient balance | paid, no LOP | paid treatment; ledger used | **PASS** |
| CL partial LOP | paid + LOP split | whole-day split paid then lop | **PASS** |
| Unpaid Leave | full LOP | all days lop | **PASS** |
| SL paid | no deduction | paid leave → no LOP | **PASS** |
| EL paid | no deduction | paid leave → no LOP | **PASS** |
| Leave rejected | no impact | no ledger / no daily apply | **PASS** |
| Duplicate leave approval | no duplicate | FOR UPDATE + unique ledger | **PASS** |
| Half-day paid leave | correct payable | **not implemented** | **FAIL** |
| Half-day unpaid leave | 0.5 LOP | **not via leave request**; attendance half_day = 0.5 LOP | **PARTIAL** |
| Hourly OT below minimum | 0 payable | eligible=0 | **PASS** (payable path) |
| Hourly OT rounded down | correct eligible | floor to interval | **PASS** (payable) |
| Hourly OT max/day | capped | min(raw,max) then round | **PASS** (payable) |
| OT rejected | no payroll | no approved_* write | **PASS** |
| OT approved no attendance | no payable OT | awaiting attendance; blocks finalize | **PASS** / ops trap |
| Full-Day Sunday OT | payable full day | if week_off + min work | **PASS** |
| Full-Day holiday OT | payable full day | if holiday allowed + min work | **PASS** |
| Full-Day normal weekday | rejected | request + finalize reject | **PASS** |
| Full-Day + hourly overlap | no duplicate | blocked / minutes=0 on FD | **PASS** |
| Monthly aggregation | correct | paid/unpaid/lop/weighted OT | **PASS** |
| Finalize with pending | blocked | readiness unresolved | **PASS** |
| Finalize clean month | success | lock when ready | **PASS** |
| Locked month mutation | blocked | isMonthlyAttendanceLocked | **PASS** (with unlock/payroll gap) |
| LOP payroll deduction | once only | full gross − lop×perDay | **PASS** |
| Hourly OT payroll earning | correct | weighted × perMinute | **PASS** |
| Full-Day OT earning | correct | weighted days × perDay | **PASS** |
| Paid leave payroll | no deduction | confirmed | **PASS** |
| Exit Settlement same Attendance | same units/source | daily re-sum; calendar denom ≠ payroll | **ISSUE** |

---

## 29. Gaps / Bugs Found (severity)

1. **High — Raw OT policy key mismatch** (`minimum_ot_minutes` vs `minimum_overtime_minutes`, `rounding_minutes` vs `rounding_interval_minutes`) in `calculateOvertimeByPolicy`.
2. **High — Authorized-but-unpayable OT blocks month lock forever** until request cancelled/rejected or evidence appears.
3. **High — Exit Settlement does not reuse locked monthly payroll units**; calendar-day money can diverge from Monthly Payroll.
4. **Medium — Half-day leave not implemented** despite policy flag.
5. **Medium — Attendance unlock under locked payroll** allowed.
6. **Medium — Full-Day OT ignores excess hours** (may be intentional; document as product decision).
7. **Medium — Punch on holiday/week-off can reclassify status to present**, skewing present/payable metrics (OT still separate).
8. **Low — Legacy `hrms_attendance_leave_policies` orphan table**.
9. **Low — UI KPI raw vs approved OT inconsistency**.
10. **Low — No leave reverse/withdraw after approve** in modern Workbench path.
11. **Info — `requires_approval` / `allow_half_day` partly cosmetic**.

---

## 30. Recommended Fixes (do not implement until approved)

### Priority 1
1. Align raw OT policy keys with Settings (`minimum_overtime_minutes`, `rounding_interval_minutes`, optional max).
2. Add Workbench action to **cancel/close authorized OT** that cannot finalize, or auto-expire, so month lock is not stuck.
3. Make Exit Settlement consume **locked monthly units through LWD** (or same `working_days` denom + cut daily approved units) to match Payroll.

### Priority 2
4. Implement half-day leave end-to-end **or** hide `allow_half_day` until ready.
5. Block attendance unlock when payroll run is protected; or force payroll recalculation flag.
6. Product decision + code for Full-Day excess → optional Hourly remainder.

### Priority 3
7. Deprecate/hide legacy leave-policy table; document orphan.
8. Align Monthly UI KPIs to approved/weighted OT.
9. Optional leave reverse (`reversed` transaction_type already in ENUM).

### Files likely to change (when approved)
- `app/Models/HRMS/HRMSAttendanceModel.php` — raw OT keys, unlock guards  
- `app/Models/HRMS/HRMSAttendanceWorkbenchModel.php` — OT close path, half-day leave  
- `app/Models/HRMS/HRMSOrganizationModel.php` — policy key aliases  
- `app/Views/Hrms/pages/organization/attendance-rules.php` / requests UI — half-day  
- `app/Services/HRMS/ExitManagementV2/ExitSettlementV2Service.php` — unit source alignment  
- Possibly additive SQL only if new statuses/columns for OT close reason

### Schema changes likely needed
- Possibly none for P1 key alias (code-only).  
- Optional: OT request close reason / stage column; half-day leave payload fields.  
- No change required for `transaction_type` ENUM (already correct).

---

## 31. Final Conclusion

### **PASS WITH ISSUES**

| Question | Answer |
|---|---|
| Leave affects Payroll correctly? | **Yes** for full-day paid/unpaid/partial LOP when finalized |
| Hourly OT affects Payroll correctly? | **Yes** via weighted approved minutes (raw key mismatch is detection/UI, not pay) |
| Full-Day OT affects Payroll correctly? | **Yes** for eligible WO/holiday; weekday blocked; no hourly double |
| LOP deducted exactly once? | **Yes** |
| Paid leave remains fully payable? | **Yes** |
| Exit Settlement reuses same Attendance values? | **Partially** — same daily approved fields, **not** locked monthly summary / same denom |

**Recommended implementation priority:** (1) raw OT key alignment, (2) unblock stuck authorized OT, (3) Exit Settlement ↔ Payroll unit alignment, (4) half-day leave product decision, (5) unlock-vs-locked-payroll guard.

---

## HARDENING FOLLOW-UP (2026-09-30)

Approved fixes 1–9 implemented. Contract/formula QA: **47 PASS / 0 FAIL**.

**Updated overall result: PASS**

See:

- `docs/attendance/ATTENDANCE_LEAVE_OT_PAYROLL_HARDENING_IMPLEMENTATION.md`
- `docs/attendance/ATTENDANCE_LEAVE_OT_PAYROLL_FINAL_QA.md`
- `docs/attendance/ATTENDANCE_DB_CONTRACT_HARDENING.md`
- `docs/attendance/ATTENDANCE_HARDENING_REMAINING_LIMITATIONS.md`

---

*Original section above remains the read-only audit snapshot. Hardening follow-up supersedes the PASS WITH ISSUES verdict.*
