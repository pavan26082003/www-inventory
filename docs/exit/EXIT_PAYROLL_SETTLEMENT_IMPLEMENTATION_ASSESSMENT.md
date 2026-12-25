# Exit Management → Payroll → Exit Settlement
## Implementation Assessment (READ-ONLY)

**Date:** 2026-09-30  
**Scope:** Local latest HRMS source inspection only — **no code or schema changes applied**  
**Stack:** CodeIgniter 4 / PHP 7.4 / MySQL / existing HRMS MVC  
**Finance posting:** explicitly out of scope  

---

## 1. Executive Summary

The HRMS currently has **two Exit systems** and **one Payroll eligibility rule**.

| Layer | Active in primary UI? | Payroll coupling today |
|-------|----------------------|-------------------------|
| **Exit Management V2** (`#exit-management-v2`) | **Yes** — Talent nav `talent-exit-management` → V2 | **None on approval.** Employee leaves Payroll only **after completion** (Employee Master `status` ≠ `active`) |
| **Exit Management V1** (`#exit-dashboard` + related hashes) | Still present (routes, views, settlement UI) | Settlement worksheet exists but is **manual / not Payroll-integrated**. Approval does **not** exclude from Payroll |
| **Payroll** | Single eligibility path for draft generation | `hrms_users.user_type = 'employee' AND status = 'active'` — **no Exit-case check** |
| **Settlement / F&F** | Tables + V1 services exist | **PARTIAL / LEGACY relative to V2** — standalone manual worksheet on V1 cases; **not** a salary-through-LWD calculator |

**Critical gap vs target rule:**  
An **approved / offboarding** employee remains `hrms_users.status = 'active'` and is still included in **Monthly Payroll** until Exit is **completed**. There is **no** Exit Settlement that automatically computes salary through Last Working Date from Attendance + Salary Structure.

**Recommendation:** Treat Exit V2 as the operational source of truth for the live UI; design Phase-1 Settlement as a **new governed payroll-adjacent worksheet** keyed to Exit V2 case + LWD, with Payroll exclusion driven by Exit status (not premature Employee Master exit). Reuse V1 settlement table concepts carefully or introduce V2-linked settlement tables — **decision required** (see §20).

---

## 2. Current Exit Workflow

### 2.1 Which version the UI uses

**Primary / active navigation**

- `HRMS_Assets/js/hrms.js`: `"talent-exit-management": { hash: "exit-management-v2" }`
- Partial: `exit-management-v2` → view `app/Views/Hrms/pages/exit-v2/index.php`
- Assets: `HRMS_Assets/js/exit-v2.js`, `HRMS_Assets/css/exit-v2.css`
- API prefix: `hrms/admin/exit-v2/*` → `API/V1/HRMS/ExitManagementV2/ExitManagementV2ApiController.php`

**Legacy / still shipped**

- Many hashes under group `"exit"` (`exit-dashboard`, `exit-my-exit`, `exit-case-settlement`, …) map to V1 `pages/exit/dashboard.php` and V1 APIs `hrms/admin/exit/*`
- V1 remains fully wired (settlement, withdrawal, clearance, ERP access cutoff on complete)

### 2.2 Exit V2 — architecture map

| Layer | Path |
|-------|------|
| Controller | `API/V1/HRMS/ExitManagementV2/ExitManagementV2ApiController.php` (+ `ExitV2BaseApiController.php`) |
| Model | `app/Models/HRMS/ExitManagementV2/ExitManagementV2Model.php` |
| Services | `ExitWorkflowService`, `ExitCompletionService`, `ExitTaskService`, `ExitReadinessService`, `ExitRequestIntakeService` |
| Views | `app/Views/Hrms/pages/exit-v2/index.php` |
| Tables | `hrms_exit_v2_cases`, `hrms_exit_v2_tasks`, `hrms_exit_v2_task_templates`, `hrms_exit_v2_approvals`, `hrms_exit_v2_activity` |

**Actual V2 case statuses (code + schema):**

| Status | Meaning in code |
|--------|-----------------|
| `draft` | Created, not submitted |
| `submitted` | Awaiting HR approve/reject |
| `offboarding` | Approved; tasks active |
| `on_hold` | Held from `submitted` or `offboarding` |
| `completed` | Finished; Employee Master updated |
| `rejected` | Rejected from `submitted` |
| `cancelled` | Cancelled from active statuses |
| `withdrawn` | Listed in filters/UI labels only — **no V2 code path writes this status** |

Model comment: *“draft → submitted → offboarding → completed”* with hold/reject/cancel exceptions (`ExitManagementV2Model`).

**Intake dual-guard:** V2 request intake blocks creating/taking a new case if the employee already has an **active V2 case** *or* a **non-terminal V1** `hrms_exit_records` row.

**V2 transitions (actual):**

```
draft → submit → submitted
submitted → approve → offboarding (+ tasks + confirmed_LWD + approved_at/by)
submitted → reject → rejected
submitted|offboarding → hold → on_hold
on_hold → resume → submitted|offboarding (from held_from_status)
active → cancel → cancelled
offboarding → complete → completed (after readiness + LWD reached + tasks done)
```

Linked exit **requests** (intake): statuses include `pending`, `returned_for_information`, `rejected`, and completion sync to `completed` / `cancelled` / etc. via intake service.

### 2.3 Exit V1 — architecture map (still important)

| Layer | Path |
|-------|------|
| Controller | `API/V1/HRMS/ExitManagement/ExitManagementApiController.php` |
| Models | `ExitManagementModel`, `ExitCaseWorkspaceModel` |
| Services | State machine, withdrawal, settlement, offboarding, readiness, access, documents, KT, notifications, permissions, … |
| Views | `app/Views/Hrms/pages/exit/dashboard.php` (large SPA-like page) |
| Core table | `hrms_exit_records` (+ many child tables) |

**Actual V1 statuses (state machine `ExitStateMachineService`):**

Operational / review:

- `draft`, `submitted`, `under_review`, `manager_review`, `hr_review`, `approval_pending`, `returned`

Post-approval / execution:

- `approved`, `notice_period`, `notice_active`, `clearance_pending`, `offboarding_active`
- `final_day_review`, `final_settlement_pending`, `settlement_pending`, `disputed`
- `ready_to_exit`, `closure_ready`

Control:

- `on_hold`, `withdrawal_pending`

Terminal:

- `rejected`, `withdrawn`, `cancelled`, `completed`, `reversed` (+ `failed` as recovery)

**Observed DB counts (local sample, read-only):**  
V2: 1× `offboarding`. V1: mix of `completed`, `offboarding_active`, `settlement_pending`, `withdrawn`, `manager_review`.

### 2.4 Permissions (V1 resolver; V2 uses its own API guards)

V1 `ExitPermissionResolver` includes (among others):

- `exit.self.view`, `exit.self.create`, `exit.self.withdraw`
- `exit.manage` / approve capabilities via broader permission sets

V2 actions are gated in `ExitManagementV2ApiController` / base (HR manage vs employee scope) — exact permission keys should be confirmed at implementation time from that controller’s assert helpers.

---

## 3. Current Withdrawal Workflow

### 3.1 Exit V1 — complete withdrawal flow (working in code)

| Question | Answer |
|----------|--------|
| **A. Can employee request withdrawal?** | **Yes** — resignation only; from statuses in `withdrawalRequestableStatuses()`: `submitted` … `offboarding_active`. UI: My Exit “Request withdrawal” → transition to `withdrawal_pending`. Permission: `exit.self.withdraw`. |
| **B. Can HR approve/decline?** | **Yes** — `ExitWithdrawalService::approve` / `decline`; API via `transitionExitCase` targets `withdrawn` / restore prior status (`withdrawal_declined` path). |
| **C. Exit case?** | Approve → status `withdrawn` (terminal). Decline → restore `pre_withdrawal_status` (or event history). |
| **D. Offboarding tasks?** | On approve: open tasks → `cancelled`; checklist notes updated; audit `exit.withdrawal.offboarding_stopped`. |
| **E. Employee master?** | Withdrawal service **does not** re-activate a completed exit employee (completion already changed master). Pre-completion withdrawal keeps employee active. |
| **F. Payroll?** | **No payroll change** on withdrawal. |
| **G. Version mismatch?** | **Yes — major.** V2 is the **primary UI**, but **full withdrawal + settlement live on V1**. |

### 3.2 Exit V2 — withdrawal / cancel

| Capability | Present? |
|------------|----------|
| Employee “request withdrawal” API | **Not found** in `exit-v2` routes |
| HR cancel case | **Yes** — `POST .../cases/{id}/cancel` → status `cancelled` (from `draft|submitted|offboarding|on_hold`) |
| Status label `withdrawn` | Exists in JS map/filters only — **never persisted by V2** |
| Task cleanup on cancel | Case cancelled only — **open `hrms_exit_v2_tasks` are not explicitly cancelled** (unlike V1 withdrawal approve) |

**Assessment:** The **visible** Exit system (V2) does **not** currently offer the same employee-request → HR-approve withdrawal product as V1. V2 **cancel** is HR/admin-oriented, not employee My Exit withdrawal. New Requests convert only to **V2**, so the working V1 withdrawal UX is effectively **orphaned for new cases**.

---

## 4. Current Payroll Eligibility Logic

### 4.1 Source of truth method

`app/Models/HRMS/HRMSPayrollModel.php` → private `getPayrollEligibleEmployees($brandId, $monthStart)`

**Exact filter (WHERE clause):**

```sql
WHERE u.brand_id = ?
  AND u.user_type = 'employee'
  AND u.status = 'active'
```

Joined (LEFT):

- Active salary structure effective on month start (`hrms_employee_salary_structures`, `status='active'`, date window)
- Monthly attendance summary for that month (`hrms_monthly_attendance_summaries`)

**There is no join/filter on:**

- `hrms_exit_v2_cases`
- `hrms_exit_records`
- Exit status / LWD
- `employment_stage`
- `hrms_users.exit_date`

**Important mismatch with Attendance readiness:**  
`HRMSAttendanceModel::getMonthlyPayrollReadiness` population can shrink by `exit_date` (and joining-date window), but **Payroll draft eligibility ignores `exit_date`**. An employee still `status='active'` on notice remains in the payroll run even if attendance readiness treated them differently.

**Run item status (schema):** includes `excluded` — useful for future skip-with-audit, but **not used today** for Exit.

### 4.2 Paths that use this eligibility

| Path | Method | Notes |
|------|--------|-------|
| Draft / recalculate | `generatePayrollDraft()` | Requires Attendance **locked** first; then loads **all** eligible employees via `getPayrollEligibleEmployees` |
| Overview counts | Queries with `u.status = 'active'` | Same active-employee definition |
| Process / review | Run items already persisted | Eligibility applied at generation time |
| Employee payroll detail | Run item by id | Not a second population path |

**Implication:** Any screen that generates/recalculates payroll uses the **same** private method — good consistency inside Payroll — but that method **does not** know about Exit.

### 4.3 When an exiting employee drops out of Payroll today

Only when Employee Master `status` leaves `active`, which V2 does on **`completeCase`** (`resigned` / `terminated` / `retired` / `contract_completed` / `inactive`) — **not** on approve.

Therefore **approved/offboarding employees are still payroll-eligible**.

---

## 5. Current Settlement / F&F Capabilities

### Classification: **PARTIAL (V1 ACTIVE worksheet) / LEGACY relative to V2 UI / NOT a payroll engine**

**Evidence of existence:**

| Artifact | Role |
|----------|------|
| `hrms_exit_settlements` | Header: amounts, status, payment refs, finance_status |
| `hrms_exit_settlement_lines` | Manual lines: direction, category, amount, source |
| `ExitSettlementService` | “Standalone-first Exit settlement worksheet. Records approved amounts only — **not a payroll/finance engine**.” |
| `ExitSettlementIntegrationService` | Optional finance probe via `hrms_exit_integration_links` (`finance_payroll` / `final_settlement`) |
| V1 routes | `final-settlement`, `settlement/line/save|delete`, `settlement/transition` |
| V1 UI | `exit-case-settlement`, dashboard settlement endpoints |

**V1 settlement statuses (service transitions):**  
`draft` → `under_review` → `approved` → `settled` / `no_payment_due` (also outcomes `paid`, `adjusted`, `no_payment_due`).

**Line categories (manual):**  
Earnings: `salary_payable`, `leave_encashment`, `bonus_incentive`, `reimbursement`, `gratuity`, `other_earning`  
Deductions: `notice_recovery`, `salary_advance_recovery`, `loan_recovery`, `asset_recovery`, `other_deduction`

**What it does *not* do:**

- Auto-calculate salary through LWD from Attendance + Salary Structure  
- Exclude employee from Monthly Payroll  
- Attach to Exit V2 cases (`exit_record_id` → V1 `hrms_exit_records`)  
- Finance posting (optional link status only)

**Payroll “gratuity” / “leave_encashment”:** exist as **monthly payroll component flags/amounts** in salary statutory/component config — not Exit F&F automation.

---

## 6. Existing Attendance / Salary / Payroll Components Reusable for Settlement

### 6.1 Attendance → Payroll contract (reuse — do not rebuild)

Payroll already consumes from `hrms_monthly_attendance_summaries` (via eligibility join):

| Field used | Purpose |
|------------|---------|
| `lop_days` (fallback absent + half-day) | LOP deduction |
| `paid_leave_days` / `leave_days` | Payable construction |
| `approved_overtime_minutes` | Hourly OT |
| `full_day_overtime_days` | Full-day OT |
| `weighted_overtime_minutes` / `weighted_full_day_overtime_days` | Weighted OT money |
| `payable_days`, `working_days`, present/late/absent/half/week_off/holiday | Denominator / payable |
| `status` | Overview readiness; draft requires month **locked** via `HRMSAttendanceModel::getMonthlyPayrollReadiness` |

**Draft gate:** `generatePayrollDraft` refuses unless monthly attendance readiness `locked === true`.

**Reuse for Exit Settlement Phase 1:** same summary row (or date-bounded subset through LWD) + same money conversion in `calculateEmployeePayroll` (or a shared calculator extracted later).

### 6.2 Salary structure

Table: `hrms_employee_salary_structures`  
Key columns: `monthly_ctc`, `monthly_gross`, component amounts, statutory/component JSON, `effective_from` / `effective_to`, `status`, bank fields.

Payroll picks the structure **active on month start** (not “as of LWD” specially). Settlement through LWD should explicitly pick structure effective on/before LWD.

### 6.3 Payroll calculation (money engine)

`calculateEmployeePayroll`:

- Full monthly gross as base (`earned_gross = monthly_gross`)
- LOP deduction = `lop_days * (monthly_gross / working_days)`
- OT = weighted minutes/days × per-minute / per-day rates when `overtime_enabled`
- Statutory PF/ESI/PT/TDS/etc. from structure flags + JSON

**Gap for LWD proration:** current engine is **month-oriented**, not “pay only through LWD day.” Phase 1 needs either:

- Attendance summaries already reflecting days after LWD as non-payable/LOP, **or**
- An explicit LWD proration rule on top of the same units.

---

## 7. Current Database Tables (evidence)

### EXIT V2

**`hrms_exit_v2_cases`** — important fields:  
`id`, `brand_id`, `case_number`, `employee_id`, `exit_type`, `reason_*`, `requested_last_working_date`, `confirmed_last_working_date`, `notice_*`, `status`, `held_from_status`, `submitted_at/by`, `approved_at`, `approved_by_user_id`, `rejected_*`, `completed_at/by`, `cancelled_*`, `version_no`

Related: `hrms_exit_v2_tasks`, `hrms_exit_v2_task_templates`, `hrms_exit_v2_approvals`, `hrms_exit_v2_activity`

### EXIT V1

**`hrms_exit_records`** — important fields:  
`id`, `brand_id`, `user_id`, `exit_type`, `requested_last_working_date`, `approved_last_working_date`, `notice_start_date`, `notice_end_date`, `access_cutoff_at`, `status`, `current_stage`, `withdrawal_requested_*`, `pre_withdrawal_status`, `completed_at/by`, `rehire_*`, …

Children include: tasks, checklist, settlements, settlement_lines, clearance_*, documents, interviews, KT, access_actions, integration_links, case_events, …

### SETTLEMENT (V1-linked)

**`hrms_exit_settlements`:** `exit_record_id`, `status`, `gross_earnings`, `total_deductions`, `net_settlement`, `settlement_outcome`, payment/finance fields, `approved_at/by`, `settled_at/by`  

**`hrms_exit_settlement_lines`:** `direction`, `category`, `amount`, `source` (`manual|payroll|finance|other`)

### PAYROLL

**`hrms_payroll_runs.status` enum:**  
`draft`, `calculated`, `pending_approval`, `approved`, `locked`, `sent_to_erp`, `erp_processing`, `erp_confirmed`, `partially_paid`, `paid`, `failed`, `cancelled`, `reopened`

Also: `hrms_payroll_run_items`, `hrms_payroll_run_item_components`, adjustments, audit, finance/erp export tables.

### SALARY

`hrms_employee_salary_structures`, `hrms_salary_templates`, `hrms_salary_template_components`, `hrms_employee_salary_components`

### ATTENDANCE (payroll contract)

`hrms_monthly_attendance_summaries` (+ view `hrms_v_monthly_attendance_summaries`)

---

## 8. Gaps (vs target business rule)

1. **No Payroll exclusion on Exit approve/offboarding** (V2 or V1).  
2. **V2 has no Settlement** and no salary-through-LWD engine.  
3. **V1 Settlement is manual**, keyed to V1 records, not used by primary V2 UI.  
4. **V2 withdrawal UX incomplete** vs V1 (employee request + HR approve); V2 never persists `withdrawn`.  
5. **Dual Exit SOTs** risk inconsistent payroll policy if both remain writable; new intake is V2-only.  
6. **Completion already mutates Employee Master** (status/login/assignments) — target says approve must **not** remove from Employee Master (today approve already respects that; completion does cut over).  
7. **Month-boundary / draft conflict rules** for Exit ↔ Payroll **do not exist**.  
8. **No shared “settlement eligibility” flag** on employee or payroll run item.  
9. **Attendance readiness vs Payroll eligibility mismatch** on `exit_date` (attendance may shrink; payroll does not).  
10. **No LWD / calendar-day gross proration** in `calculateEmployeePayroll` (full-month gross − LOP + OT).

---

## 9. Risks

| Risk | Severity |
|------|----------|
| Double pay: Monthly Payroll pays full month **and** Settlement pays LWD period | High |
| Implementing exclusion only on one Payroll screen while draft generation still includes employee | High (mitigated if only `getPayrollEligibleEmployees` is changed) |
| Extending V1 settlement while UI is V2 → orphaned worksheets | High |
| Excluding on approve without Settlement ready → unpaid days | High |
| Completing Exit early to force payroll exclusion → irreversible Employee Master / login cut | High |
| Attendance unlocked / partial month for mid-month LWD | Medium |
| Locked/paid payroll already contains exiting employee | Medium–High |
| Cancelling V2 without task cleanup / settlement cancel semantics | Medium |

---

## 10. Proposed Target Architecture (for approval — not implemented)

```
Employee Master (identity / employment)
        ↑ complete-only lifecycle cutover
Exit V2 Case (SOT for separation workflow + LWD)
        ↓ on approve/offboarding
Payroll Eligibility Gate (exclude from Monthly Payroll)
        ↓
Exit Settlement Phase 1 (calc from Attendance + Salary through LWD)
        ↓ finalize
Settlement record (audit) — Finance later
```

- **Do not** invent a second attendance engine.  
- **Do not** remove employee from Employee Master on approve.  
- Prefer **one** Exit SOT for new work: **V2**.

---

## 11. Proposed Status Flow (target overlay)

| Exit state | Monthly Payroll | Settlement |
|------------|-----------------|------------|
| None / draft / submitted / pending | Include | None |
| Approved / offboarding / on_hold (post-approve) | **Exclude** | Draft/open settlement for exit month through LWD |
| Withdrawn / cancelled (before settlement final) | **Restore include** | Cancel open settlement |
| Completed | Exclude (also `status≠active`) | Finalized / historical |
| Settlement finalized | Exclude | Locked |

Exact V2 status names to treat as “approved family”: at minimum `offboarding` (and `on_hold` when `approved_at` set). Confirm whether `submitted` stays in normal payroll (**yes per target**).

---

## 12. Proposed Payroll Exclusion Logic

Centralize in **`HRMSPayrollModel::getPayrollEligibleEmployees`** (and any overview count that must match):

Exclude employee if an Exit V2 case exists with:

- `brand_id` match  
- `employee_id` match  
- `status IN ('offboarding','completed')`  
  OR (`status='on_hold' AND approved_at IS NOT NULL`)  
- optionally: `confirmed_last_working_date` overlaps payroll month (see §15)

**Do not** rely only on `hrms_users.status` for mid-exit exclusion.

Also apply the same predicate anywhere employees are listed for “who will be paid this month” if discovered outside this method during implementation.

---

## 13. Proposed Withdrawal Restoration Logic

For V2 product parity (future build):

1. Employee requests withdraw → `withdrawal_pending` (new) **or** reuse cancel-with-reason only if product accepts HR-only cancel.  
2. HR approve → `withdrawn`/`cancelled`; cancel open Settlement; **re-include** in Payroll eligibility.  
3. If Payroll draft already calculated with employee excluded, **require recalculation** before lock.  
4. If Settlement was finalized, **block** silent withdraw — require finance/HR exception path.

Today V1 already cancels tasks on withdrawal approve; V2 needs an equivalent explicit design.

---

## 14. Proposed Phase 1 Settlement Scope (feasibility)

**Feasible by reusing existing pieces:**

| Include | Source |
|---------|--------|
| Salary payable through LWD | Salary structure + day proration / attendance payable |
| LOP | Monthly attendance `lop_days` (bounded to LWD window) |
| Approved hourly OT | `approved_overtime_minutes` / weighted |
| Approved full-day OT | `full_day_overtime_days` / weighted |
| Existing structure earnings/deductions already in `calculateEmployeePayroll` | Same calculator |
| Settlement total | Sum of lines |
| States | `draft` / `ready` / `finalized` / `cancelled` (map carefully vs V1’s draft/under_review/approved/settled) |

**Out of scope (confirm):** Finance posting, bank payment, ERP journals, auto gratuity, auto leave encashment, asset recovery automation, reimbursements, statutory F&F automation.

**Feasibility note:** V1 worksheet UI/categories can inspire UX, but Phase 1 calculator should sit next to **Payroll**, keyed to **V2 case id** (schema decision in §18).

---

## 15. Month-boundary examples (recommended safest behaviors)

| Scenario | Recommended behavior |
|----------|----------------------|
| **A. LWD before payroll month** | Exclude from that month’s Monthly Payroll; Settlement (if any) belongs to prior month / already finalized |
| **B. LWD inside payroll month** | Exclude from Monthly Payroll; Settlement covers 1st→LWD using attendance through LWD |
| **C. LWD = last day of month** | Prefer Settlement-only for that month **or** allow Monthly Payroll full month **only if** Settlement is skipped — **pick one policy** (approval needed). Safest default: **Settlement owns exit month** whenever Exit approved before payroll lock |
| **D. Exit approved after draft exists** | Mark run `needs_recalculation`; remove employee on next generate; create/open Settlement |
| **E. Exit withdrawn after draft** | Recalculate to re-include; cancel open Settlement |
| **F. Payroll locked/finalized/paid** | **Do not auto-remove**; require reopen/`reopened` + controlled correction; Settlement may need adjustment lines only with audit |

---

## 16. Locked / finalized payroll behavior

Existing run statuses allow progression through `locked` → ERP → `paid`.  
`generatePayrollDraft` already blocks recalc when status ∈ `locked|sent_to_erp|erp_processing|paid|partially_paid|completed`.

**Recommendation:**

- Before `locked`: auto-adjust eligibility on regenerate.  
- After `locked`: Exit approve/withdraw must surface a **blocker** on Exit readiness (“Payroll run locked for month X”) and require Payroll reopen.  
- After `paid`: Settlement-only corrections; no silent payroll rewrite.

---

## 17. Exact files likely to require modification *(DO NOT CHANGE YET)*

**Payroll exclusion / calc reuse**

- `app/Models/HRMS/HRMSPayrollModel.php` (`getPayrollEligibleEmployees`, possibly `generatePayrollDraft`, overview)
- `API/V1/HRMS/HRMSPayrollApiController.php`
- Payroll views under `app/Views/Hrms/pages/payroll/*` (readiness messaging only)

**Exit V2 (status hooks, settlement entry points)**

- `app/Models/HRMS/ExitManagementV2/ExitManagementV2Model.php`
- `app/Services/HRMS/ExitManagementV2/ExitWorkflowService.php`
- `app/Services/HRMS/ExitManagementV2/ExitCompletionService.php`
- `app/Services/HRMS/ExitManagementV2/ExitReadinessService.php`
- `API/V1/HRMS/ExitManagementV2/ExitManagementV2ApiController.php`
- `HRMS_Assets/js/exit-v2.js`
- `app/Views/Hrms/pages/exit-v2/index.php`
- `app/Config/HRMS_Routes.php`

**Possibly reuse / adapt (not duplicate blindly)**

- `app/Services/HRMS/ExitManagement/ExitSettlementService.php`
- `app/Services/HRMS/ExitManagement/ExitWithdrawalService.php`
- V1 dashboard settlement UI patterns in `pages/exit/dashboard.php`

**Attendance**

- `app/Models/HRMS/HRMSAttendanceModel.php` (`getMonthlyPayrollReadiness` and summary fields)

---

## 18. Exact schema changes likely required *(DO NOT APPLY)*

**Minimum viable options (choose one):**

### Option A — New V2-linked settlement tables (cleaner)

- `hrms_exit_v2_settlements` (FK `exit_case_id`, status, totals, payroll_month, lwd, links to optional `payroll_run_id`)
- `hrms_exit_v2_settlement_lines` (calc/manual lines, component keys aligned to payroll)

### Option B — Extend V1 settlement tables

- Add nullable `exit_v2_case_id` to `hrms_exit_settlements`
- Risk: dual keys / dual UIs

### Supporting columns / indexes (likely)

- Index on `hrms_exit_v2_cases (brand_id, employee_id, status, confirmed_last_working_date)` (partially exists)
- Optional: `hrms_payroll_run_items.exclusion_reason` / `settlement_id` for audit when skipped
- Optional V2: `withdrawal_requested_at/by`, `pre_withdrawal_status` if employee withdrawal is ported

**No Finance tables required for Phase 1.**

---

## 19. Recommended implementation phases

| Phase | Scope |
|-------|-------|
| **0 — Decision lock** | Approve SOT (V2), settlement table option, LWD=month-end policy, withdraw product on V2 |
| **1 — Payroll exclusion** | Gate `getPayrollEligibleEmployees` + overview parity + Exit approve messaging |
| **2 — Settlement draft calc** | Create worksheet from Attendance+Salary through LWD; states draft/ready/finalized/cancelled |
| **3 — Withdrawal / cancel safety** | Cancel open settlement; force payroll recalc; block after finalized |
| **4 — Locked payroll handling** | Readiness blockers + reopen SOP |
| **5 — Finance (later)** | Explicitly deferred |

---

## 20. Questions / decisions requiring approval

1. **Confirm Exit V2 as the only SOT** for new Payroll/Settlement work; freeze V1 for legacy cases only?  
2. **Settlement storage:** new V2 tables (A) vs extend V1 settlements (B)?  
3. When **LWD = last calendar day** of payroll month: Settlement-only vs allow full Monthly Payroll?  
4. Should **`submitted`** Exit ever exclude from Payroll? (Target says no — confirm.)  
5. Should **`on_hold` after approve** stay excluded? (Recommended: yes.)  
6. Port **employee withdrawal request** to V2, or accept HR **cancel** as the only undo?  
7. If Exit approved **after** payroll `paid`: allow Settlement top-up only, or require reverse+rebuild?  
8. Phase 1: auto-create Settlement on approve, or HR opens Settlement manually?  
9. Should exclusion be **month-overlap with LWD** or **any approved exit regardless of LWD month**?  
10. Keep V1 settlement UI reachable, or hide to avoid dual workflows?

---

## Appendix A — Approval / Completion / Payroll impact (quick answers)

### Does Exit **approval** currently affect Payroll?

**No.**  

- V2 `approveAndStartOffboarding`: updates case LWD/notice/`approved_at`/`approved_by_user_id`, status `offboarding`, creates tasks — **no** `hrms_users` / payroll writes.  
- V1 `approveExitRecord`: dates + checklist + state → `offboarding_active`; approval actor stored as **`reviewed_at` / `reviewed_by_user_id`** (not `approved_at`) — **no** payroll exclusion.

### Does Exit **completion** affect Payroll?

**Indirectly yes (V2):** private `completeEmployeeMasterHandoff` sets `hrms_users.status` to `resigned|terminated|retired|contract_completed|inactive`, `employment_stage='exited'`, **`can_login=0`**, closes employment/job/position assignments → employee fails `status='active'` filter → **drops out of Monthly Payroll**.

**V1 completion:** `ExitAccessService::applyHrmsCutoff` (ERP module grants) + shared `ExitEmployeeHandoffService::completeExit` (Employee Master status / `employment_stage='exited'` / end assignments). **V1 handoff does not set `can_login=0`** (V2 does). Still **not** a Settlement calculator; Finance F&F API remains stubbed (`integration_unavailable`).

### Audit sources
Cross-checked with parallel read-only audits: [Exit Management architecture](eb9ee282-dd82-4001-a1a1-d41624bc0aec), [Payroll eligibility and settlement](bafb76c0-27c5-45da-8c6d-481a0d5f435a).

### Settlement classification summary

| Area | Class |
|------|-------|
| V1 settlement tables + service | **PARTIAL / ACTIVE worksheet** |
| V2 settlement | **NONE** |
| Auto F&F from Attendance/Salary | **NONE** |
| Finance-posted F&F | **NONE** (optional integration stub only) |

---

*End of read-only assessment. No implementation performed.*
