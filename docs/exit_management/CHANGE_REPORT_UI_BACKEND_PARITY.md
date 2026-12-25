# Exit Management — Consistency Fix Report

**Date:** 2026-08-07  
**Scope:** Align Exit UI workflow with the v2 backend state machine, fix permission capability mapping, normalize legacy case statuses, and keep settlement/integration honesty intact.

## Verdict

Exit Management already had a solid v2 backend. The remaining gaps were mostly **UI gates and capability flags that still spoke legacy workflow language**, plus a few **status/permission mismatches** that blocked the real manager → HR → notice → offboarding path in the browser even when the API allowed it.

Audit harness after changes: **17 PASS / 0 FAIL / 1 NOT_RUN** (exact PHP 7.4.33 runtime unavailable).

---

## What was wrong

### 1. Manager / employee decision UI was effectively locked for v2 statuses
- Decision forms only enabled editing for `submitted` / `under_review`.
- Backend already allowed `manager_review`, `hr_review`, and `returned`.
- Result: managers and employees could open the Decision tab but could not submit inputs once the case left the legacy review label.

### 2. Capability flags did not match API intents
| Capability | Was mapped to | API / role reality |
|---|---|---|
| `can_submit_manager_review` | `exit.cases.approve` | Manager review uses `exit.manager.review` |
| `can_capture_employee_input` | `exit.cases.create` | Employee statement uses `exit.self.create` |

Managers with queue permissions but without HR approve rights could not edit manager review in the UI.

### 3. Notice plan edit window was too narrow
UI only allowed notice edits on `submitted` / `under_review` / `notice_period`.  
Backend allows review stages through `notice_active`.

### 4. Status filter and journey UI lagged the state machine
Filters still emphasized legacy stages (`clearance_pending`, `final_settlement_pending`, `ready_to_exit`) and omitted `manager_review`, `hr_review`, `approval_pending`, `offboarding_active`, withdrawal / hold states.

Journey “Clearance / Settlement started” markers ignored `offboarding_active` and `settlement_pending`.

### 5. Withdrawal / hold actions incomplete vs state machine
- Withdrawal button stopped at `approval_pending`; SM also allows `approved`, notice, and offboarding for resignation withdrawal.
- Hold button omitted several legal source states (legacy + final-day / settlement).
- Withdrawal decline restore targets were incomplete for legacy pre-withdrawal statuses.

### 6. Live data had status / stage drift
Examples before normalize:
- `#2` `final_settlement_pending` with stage `settlement_pending`
- `#3` `clearance_pending` with stage `offboarding_active`
- `#5` `under_review` with stage `manager_review`

UI filters and action buttons keyed off `status`, so cards looked wrong even when stage was already v2.

### 7. HR approve recommendation did not advance to `approval_pending`
HR “approve” recommendation previously parked the case on `hr_review`. Approval still worked via multi-step approve path, but the visible stage did not match the Decision → Approval Pending workflow the UI describes.

---

## What changed and why

### Backend

| File | Change | Why |
|---|---|---|
| `API/V1/HRMS/Exit/ExitManagementApiController.php` | Capability mapping fixed for employee input + manager review | UI flags must authorize the same intents the endpoints already guard |
| `app/Models/HRMS/Exit/ExitCaseWorkspaceModel.php` | HR approve recommendation advances `… → hr_review → approval_pending` | Stage matches readiness / Approve CTA |
| `app/Services/HRMS/Exit/ExitStateMachineService.php` | Broader restore targets from `withdrawal_pending` | Decline can restore legacy + modern pre-withdrawal stages |
| `app/Services/HRMS/Exit/ExitWithdrawalService.php` | Matching allowed restore statuses | Prevent silent fallback to `submitted` when history had a richer prior status |
| `app/Services/HRMS/Exit/ExitStatusCompatibility.php` | New canonicalizer for legacy aliases | Single place to map old labels → v2 vocabulary |
| `writable/scripts/normalize_exit_legacy_statuses.php` | One-time / repeatable data normalize | Persist canonical statuses so UI and SM agree |

### UI (`app/Views/Hrms/pages/exit/dashboard.php`)

| Area | Change | Why |
|---|---|---|
| Status filter | Full v2 + labeled legacy options | Operators can find cases by real stages |
| Decision forms | Editable on `submitted`, `under_review`, `manager_review`, `hr_review`, `returned` | Matches backend `saveReview` |
| Notice form | Editable through review + `notice_active` | Matches backend `saveNoticeDetails` |
| Action buttons | Withdrawal / hold windows expanded; resignation-only withdraw | Exact SM workflow in the chrome, not only API |
| Next actions / attention | Manager-only cue, withdrawal/hold priorities, modern statuses | Queue guidance matches role + stage |
| Case journey | Offboarding / settlement markers include v2 statuses | Overview reflects actual progress |
| Clearance controls | Editable during `final_day_review` as well | Checklist work continues through final-day review |
| Handover coordination | Honors manager review capability | Managers can add KT items without HR approve rights |

### Data normalize (applied)

```
#2 EXIT-2026-000002  final_settlement_pending → settlement_pending
#3 EXIT-2026-000003  clearance_pending → offboarding_active
#5 EXIT-2026-000005  under_review → manager_review
```

---

## Explicitly unchanged (by design)

- Finance / Payroll / Assets / DMS still report **integration unavailable** and block closure. No fake “settlement paid” path was added.
- Direct reversal remains **HTTP 409** until governed Employee Master compensation exists.
- Generic Requests module can still mutate Exit outside the state machine (external owner defect; documented in known limitations).

---

## Manual test checklist

1. **Create** resignation as HR and as employee self-service → case lands `submitted`.
2. **Manager Queue** → open Decision → submit manager review → status becomes `manager_review`.
3. **HR** → submit HR approve recommendation → status becomes `approval_pending`; Approve CTA unlocks only when readiness is green (manager + HR + notice).
4. **Notice** tab editable through approval / notice-active; shortfall action required when dates create shortfall.
5. **Start offboarding** from approved / notice-active → `offboarding_active`; clearance / handover / waivers work.
6. **Settlement** request stays blocked with truthful unavailable owner status.
7. **Withdrawal** on resignation mid-flow → `withdrawal_pending` → approve / decline restores prior stage.
8. **Hold / Resume** with reason and target stage.
9. Confirm filters and KPIs count both modern and any remaining legacy labels.

---

## Verification

```text
php tests/exit_management/run_exit_management_audit.php
→ 17 PASS, 0 FAIL, 1 NOT_RUN (PHP 7.4.33 runtime)
```
