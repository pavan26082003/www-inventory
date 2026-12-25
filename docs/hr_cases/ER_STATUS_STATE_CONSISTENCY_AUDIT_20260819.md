# Employee Relations status / state / queue consistency audit — 2026-08-19

Read-only QA. Product PHP, JavaScript, CSS, views, controllers, models, services, routes, schema, migrations, and production configuration were **not** modified. Manual-test rows were **not** repaired or status-changed.

PHP runtime used for reads: **8.2.31**.  
Harnesses (outside product tree): `%TEMP%\er_status_audit_dump.php`, `%TEMP%\er_wb_counts.php`.

HR Admin actor used for list/workspace reads: HRMS user **41** (Balaji Kumar), with `hr_cases.manage` plus confidential view.

`EXIT-2026-000650` snapshot (unchanged): `id=650`, `status=completed`, `version_no=9`, `user_id=1627`, `updated_at=2026-08-13 00:13:02`, `completed_at=2026-08-13 00:13:02`.

---

## 1. Executive verdict

**PASS WITH UI GAPS**

The toxic-colleague ER case is **authoritatively correct**. ERC-2026-005480 is `action_pending`, retention is **completed** after Exit withdrawal, the written warning remains **in progress / issued / unacknowledged**, resolution is **not ready** solely because that warning is open, and EXIT-2026-001115 is **withdrawn** without closing ER.

Confusing screens are **not** a bad ER state machine. They come from:

- Exit Overview still rendering **approval-readiness blockers** on a withdrawn case.
- Exit workstream **projection refresh** putting streams back to `in_progress` after withdrawal cancelled them.
- HR **next action** staying the generic status string `Complete corrective actions`.
- The workbench **Closed** tab meaning `status=closed` only, while the label/empty copy sound like all terminal cases.

No P0/P1 workflow corruption was found. Exit withdrawal does **not** close ER.

---

## 2. ERC-2026-005480 authoritative state

| Field | DB / service | Expected | Result |
|---|---|---|---|
| Case number | `hrms_hr_cases.id=5480` | ERC-2026-005480 | PASS |
| Status | `hrms_hr_cases.status` | `action_pending` | **CORRECT** |
| Next action (stored) | `hrms_hr_cases.next_action` via `HrCaseStateMachineService::nextActionFor` | corrective-action family, not investigation/intake | **CORRECT family, generic wording** |
| Linked Exit | `hrms_hr_case_links` `from_exit` → `exit_case` 1115 | EXIT-2026-001115 | PASS |
| Affected | user 94 Levi Ackerman EMP-2026-0004 | retained / active | PASS (`status=active`, `exit_date=null`, `can_login=1`) |
| Subject | user 431 Exit Fixture APPROVER | warning target only | PASS |
| Owner / investigator | user 41 | assigned | PASS |
| Finding | `hrms_hr_case_findings` 177 `substantiated` current | substantiated | PASS |
| Decision | `hrms_hr_case_decisions` 197 `written_warning` `finalized` | finalized WW | PASS |
| Approval | `hrms_hr_case_approvals` 214 `approved` | approved | PASS |
| `resolved_at` / `closed_at` | null / null | not resolved/closed | PASS |
| Workspace `allowed_transitions` | state machine | `resolved`, `investigation`, `on_hold`, `cancelled` | PASS (resolve still **gated** by readiness) |

Classification of the live status: **A. correct and expected.** Not a stale projection, not a bad transition, not a backend/data mismatch.

People, source, timestamps:

- Reporter: Praful Shah (user 1)
- Source: `exit_management` / `EXIT-2026-001115`
- Opened: 2026-08-19 00:06:53
- Decision finalized / case moved to action pending: 2026-08-19 00:37:01
- Warning issued: 2026-08-19 00:43:42
- Retention completed (withdrawal): 2026-08-19 01:04:01

---

## 3. Retention state

Authoritative rows:

| Item | Value |
|---|---|
| Action 153 | `retention_review` / `Retention review · Team transfer` |
| Status | **`completed`** |
| `completed_at` | 2026-08-19 01:04:01 (same second as Exit withdrawal) |
| Employee decision (latest event) | **`accepted`** |
| Workspace `retained` | **true** |
| Workspace `requires_employee_withdrawal` | **false** |
| Workspace `withdrawal_pending` | **false** |
| Linked Exit in retention payload | `exit_status=withdrawn` |

`ExitWithdrawalService::completeLinkedRetentionAfterWithdrawal()` completed the open retention action and wrote `hr_case.retention.employee_retained`. It does **not** transition the ER case.

Live projection in `HrCaseModel::buildRetentionWorkspace()` is **CORRECT**. Historical events 11707/11708 still contain `"requires_employee_withdrawal":1` and `"linked_exit_status":"approval_pending"` from the pre-withdrawal decision. Those are **ledger history**, not the live workspace flag.

UI copy uses `retention.retained` first (`Employee retained.`), then `requires_employee_withdrawal`. With the live flags above, the drawer must **not** still say “withdrawal confirmation required”.

**Retention action: CORRECT**

---

## 4. Written Warning state

| Item | Value |
|---|---|
| Decision 197 | `written_warning`, `finalized` |
| Action 152 | `written_warning`, status **`in_progress`**, `completed_at=null` |
| Target | `target_user_id=431` (subject only) |
| Warning state | **`issued`** |
| Issued | 2026-08-19 00:43:42 by user 1 |
| `acknowledged_at` | **null** |
| Issue does **not** complete the action | `HrCaseDecisionService::issueDisciplinaryWarning()` moves the action to `in_progress` and requires a separate acknowledge call |

Manual complete of a warning is blocked: *“A disciplinary warning completes when the subject acknowledges receipt.”*

**Written Warning action: CORRECT** — issued, awaiting acknowledgement, not treated as completed.

---

## 5. Resolution readiness

`HrCaseReadinessService::evaluate(1, 5480)`:

```
can_resolve = false
work_ready  = false
can_close   = false
blockers    = ["Complete or cancel all open corrective actions."]
actions     = pending 0 / in_progress 1 / completed 1
```

The open action is **written warning 152**. Completed retention **does not** appear as a blocker.

`can_resolve` requires `action_pending` **and** no `pending`/`in_progress` actions. That is the intended gate until acknowledgement.

The blocker text is generic (it does not say “await warning acknowledgement”), but the boolean is correct.

**Resolution readiness: CORRECT**

---

## 6. EXIT-2026-001115 state

| Item | Authoritative value |
|---|---|
| Status | **`withdrawn`** |
| Type | `resignation` |
| Employee 94 | `active`, `exit_date=null`, `can_login=1` |
| `approved_last_working_date` | **null** (never confirmed; expected for this path) |
| `completed_at` | null |
| Tasks | 8 **cancelled** (withdrawal cleanup) |
| Exit `next_action` / `current_blocker` columns | null |
| Guidance `next_action` | `No action required` |
| Workflow CTAs | Approve / Start offboarding / Complete are **not** offered on `withdrawn` |

Employee retained / HRMS access active: **CORRECT**.

### Withdrawn Exit stale blockers — YES

`ExitCaseWorkspaceModel::buildReadiness()` always computes approval blockers (manager/HR/notice LWD) **regardless of status**. `buildWorkflowGuidance()` treats `rejected` / `cancelled` / `completed` as terminal and clears `blocked`, but **omits `withdrawn`**.

Live workspace for 1115 therefore still returns:

- `approval_ready: false`
- `notice_ready: false`
- `blocked: true`
- blocker: **“Approved last working date is not confirmed in the notice plan.”**
- `approved_lwd.set: false`

Exit Overview **always** paints the Approval readiness card (`Blocked`) plus that blocker list. Next-action chip also uses `guidance.blocked`.

Those are **not** active workflow gates (`actionButtons` does not offer Approve on `withdrawn`). They are **incorrect active-looking blockers** (class B + C): historical notice-plan fields rendered as current blockers because `withdrawn` is missing from the terminal-guidance list.

### Workstream projection (related stale UI)

`ExitWithdrawalService::approve()` sets non-completed workstreams to `cancelled`. Opening the workspace then runs `ExitOffboardingService::refreshProjection()` → `syncWorkstreamStatuses()`, which **does not special-case `withdrawn`**. Domain/task math puts several streams back to **`in_progress`** (`knowledge_transfer`, `asset_return`, `hr`, `payroll`). Timestamps (`2026-08-19 01:04:02–03`) match withdrawal-time refresh, not a later ER write.

This does not reopen Exit workflow actions, but the operational chips look live on a retained employee.

**EXIT-2026-001115: CORRECT status / STALE approval-readiness and workstream projection**

---

## 7. ER ↔ Exit independence

Link 168: ERC-2026-005480 `from_exit` → EXIT-2026-001115.

| Side | Status | Valid together? |
|---|---|---|
| ER | `action_pending` | Yes — warning still open |
| Exit | `withdrawn` | Yes — employee retained |

`ExitWithdrawalService` completes retention only. No code path sets ER to `resolved`/`closed` on withdrawal. ER `allowed_transitions` still include `resolved`, but readiness blocks it.

**Independence: PASS.** Combination is valid. No “Exit Withdrawn → ER Closed” defect.

---

## 8. Workbench tab membership

Filters (HR Admin / `hr_cases.manage`):

| Mode | Filter | 5480 | 5460 | 5459 |
|---|---|---|---|---|
| Needs Intake | `queue=inbox` → `submitted`,`triage` | no | no | no |
| My Work | `owner_user_id` = actor 41 (owner **or** investigator) | **yes** (owner=41) | **yes** (owner=41) | no |
| Investigations | `queue=investigations` → `assigned`,`investigation`,`awaiting_response` | **no** | **yes** | no |
| Awaiting Response | `status=awaiting_response` | no | no | no |
| Decisions & Actions | `queue=decisions` → `decision_pending`,`action_pending` | **yes** | no | no |
| All Permitted | no status/queue filter | **yes** | **yes** | **yes** |
| Closed | `status=closed` **exactly** | no | no | **no** |

5480 Investigations membership: **CORRECT** (absent).  
5480 Decisions & Actions membership: **CORRECT** (present).  
5480 must not be Closed: **CORRECT**.

### Closed tab semantics — MISLEADING

Implementation: Closed = `c.status = 'closed'` only.

Product empty copy: *“Resolved Employee Relations cases will appear here after closure.”*

Cancelled (`ERC-2026-005459`) is **terminal** but appears only under **All Permitted** (or an explicit Cancelled status filter). `resolved` is also **not** in Closed until a further close transition.

Intended code meaning: Closed tab = fully closed cases, **not** all terminal states. The tab label and empty copy oversell that and hide Cancelled.

---

## 9. Counts

For HR Admin user 41, `getCaseList` pagination totals **equal** page rows in this tenant:

| Queue | API total | Rows | Notes |
|---|---|---|---|
| Inbox | 0 | 0 | match |
| Investigations | 1 | 1 | 5460 only |
| Awaiting | 0 | 0 | match |
| Decisions | 1 | 1 | 5480 only |
| Closed | 0 | 0 | match; 5459 excluded by design |
| All Permitted | 3 | 3 | 5480 + 5460 + 5459 |
| Attention | 1 | 1 | 5460 (investigation + `due_at` already passed) |
| `status=cancelled` | 1 | includes 5459 | not a mode tab |

Mode tabs have **no numeric badges**. The visible count is `pagination.total` in the list header (`N case(s)`), fed from the same list API.

Overview KPI “Decision pending” counts **`status=decision_pending` only** (`HrCaseModel` dashboard SQL). It **excludes** `action_pending` 5480. That is a KPI vocabulary gap, not a stale tab count.

No evidence of leftover counts after retention completion, withdrawal, cancellation, or warning issue.

**Workbench counts: PASS** (for the Cases mode filters). KPI “Decision pending” is narrower than the Decisions tab.

---

## 10. ERC-2026-005460

| Item | Value |
|---|---|
| DB status | **`investigation`** |
| Next action | `Collect evidence and findings` |
| Investigator / owner | user 41 |
| Findings | none |
| Evidence | 0 |
| Decisions / actions | none |
| Statements | affected statement **submitted** |
| Source | `hrms_requests` / `REQ-20260818-030542-733` |
| Queue | Investigations **yes**; Decisions **no**; Closed **no**; Attention **yes** (overdue `due_at` 2026-08-19 03:05:58) |

Investigation is the **current** governed status, not a stale leftover from 5480’s path. Next action matches `nextActionFor('investigation')`.

Readiness blocker “Finalize the HR Case decision.” is expected: no finalized decision yet. It is a resolve-gate message, not an investigation-queue error.

**ERC-2026-005460: CORRECT**

---

## 11. ERC-2026-005459

| Item | Value |
|---|---|
| DB status | **`cancelled`** |
| Next action | `null` |
| Owner / investigator | null |
| Actions / decisions / findings / statements / evidence | none |
| Allowed transitions | none |
| Closed tab | **not a member** |
| All Permitted | member |

No open corrective action. Escalation service includes `cancelled` in its watched-status list in source, but this case has no investigation/decision work and `closed_at` is null (cancelled, not closed). SLA dates remain on the row as historical seeds; they are not an active workbench queue because cancelled is excluded from attention.

Readiness still returns `Finalize the HR Case decision.` because `HrCaseReadinessService` does **not** short-circuit on `cancelled`. That payload is misleading if the cancelled workspace shows Resolution readiness; it does not drive a live CTA (`allowed_transitions` empty).

**ERC-2026-005459: CORRECT status; Closed-tab exclusion is by current filter, not data error.**

---

## 12. SLA / due semantics

`due_at` is seeded as **triage SLA** from `opened_at` (`seedSlaDueDates`: triage hours → `due_at`, then investigation, then decision). It is **not** rewritten when the case enters `action_pending`, and it is **not** switched to the warning action due (`2026-08-21 11:09:00`).

5480 display:

| UI label | Column | Value | After action_pending |
|---|---|---|---|
| Case due | `due_at` | 2026-08-20 00:06:53 | Original triage SLA, still labelled current |
| Investigation due | `investigation_due_at` | 2026-08-27 00:06:53 | Historical milestone, still shown |
| Decision due | `decision_due_at` | 2026-08-30 00:06:53 | Historical milestone, still shown |

They are **not** resolution blockers. Attention/overdue uses `due_at < NOW()` for non-closed/cancelled/resolved statuses, so after 20 Aug 00:06 this action-pending case would look **overdue** while waiting only for warning acknowledgement.

Current rule: **A** — remain original case SLA (`due_at` = triage seed). Displayed 20 Aug 2026 is that value, so it is **not a wrong date**, but it is **not** the remaining warning due and is still presented as the live Case due.

Investigation/Decision due: historical, displayed, not treated as active readiness blockers.

**SLA/due display: PARTIAL**

---

## 13. Next-action logic

Source of truth for HR/list/workspace (non-subject):

1. On each governed transition, `HrCaseStateMachineService` writes `hrms_hr_cases.next_action` from a **status map**.
2. `action_pending` → **`Complete corrective actions`**.
3. Workspace/list render that stored string (`labelize` is not applied to next action).

It is **not** recomputed from open vs completed actions. After retention completed, the string did not change — still correct for “open corrective work remains”, but it does not name the warning.

Subject-only override (`redactCaseForMode` `self_subject`): pending issued warning → **`Review and acknowledge disciplinary warning`**. HR UI does **not** ignore a richer backend field; the richer string exists only on the subject projection.

So “Complete corrective actions” is **correct and too generic** for HR, not a stale “Collect evidence…” / “Start retention…” / “Request withdrawal” string.

**Next-action logic: PARTIAL**

---

## 14. Refresh / stale UI behaviour

ER dashboard (`hr_cases/dashboard.php`):

- After in-drawer actions: `openCase()` reloads workspace, then `reloadCurrentView()` reloads the list/KPIs as applicable. Status chip, next action, counts, retention block refresh from API.
- `closeDrawer()` clears local `workspace` **without** reloading the list (list already refreshed on the action).
- `sessionStorage` is used only to deep-link `hrms.hrCases.openCaseId` / `hrms_exit_case_id`, not to cache status.

Cross-module gap: Exit withdrawal is approved on the **Exit** workspace. Retention completion is server-side. An ER drawer left open in another tab would keep the pre-withdrawal retention copy until the user reopens/refreshes. That is incomplete cross-module refresh, not a cached wrong DB status.

Exit Overview always re-fetches workspace; the **Blocked / LWD** chips are fresh API fields, not browser cache.

**UI refresh/state synchronization: PARTIAL** (same-module ER actions PASS; Exit→ER and withdrawn Exit overview remaining “blocked” are not cache bugs).

---

## 15. Status source-of-truth map

| Concern | Authoritative source | Competing / derived |
|---|---|---|
| ER case status | `hrms_hr_cases.status` via `HrCaseStateMachineService` | UI `labelize(status)` (Title Case). Invariant across permitted users. |
| ER next action | `hrms_hr_cases.next_action` written at transition | Subject-mode override in `redactCaseForMode`. Not recomputed from actions. |
| Resolution readiness | `HrCaseReadinessService::evaluate` live SQL | UI Resolution readiness panel. Cancelled cases still evaluated. |
| Corrective action status | `hrms_hr_case_actions.status` | Warning **state** from events (`issued` / `acknowledged`) in `HrCaseDecisionService::disciplinaryWarningState`. Issue ≠ complete. |
| Retention status | Action row + latest `hr_case.retention.employee_decision` + Exit status in `buildRetentionWorkspace` | Historical event JSON (`requires_employee_withdrawal`) is not live. Withdrawal service completes the action. |
| Exit status | `hrms_exit_records.status` via `ExitStateMachineService` | — |
| Exit approval readiness | `ExitCaseWorkspaceModel::buildReadiness` (always) | Guidance should clear blockers on terminal statuses; **`withdrawn` omitted**. Overview always renders the card. |
| Exit workstreams | Intended: cancelled on withdrawal | **Competing:** `refreshProjection` / `syncWorkstreamStatuses` from tasks/domains, ignores `withdrawn`. |
| Workbench membership | `HrCaseModel::getCaseList` queue/status filters | Mode tabs in `applyCasesModeToFilters`. Investigator-only Investigations additionally scopes to owner/investigator. |
| UI display | List/drawer JS from API rows | `labelize` for status chips. Next action shown raw. |

Permission: status is **not** scoped. Only actions, visibility, and some queue scope (investigator Investigations / My Work owner filter) vary.

Status vocabulary (`labelize` = snake_case → Title Case): Submitted, Triage, Assigned, Investigation, Awaiting Response, Decision Pending, Action Pending, Resolved, Closed, On Hold, Cancelled. No raw snake_case in the chip. List and drawer use the same helper.

---

## 16. P0 / P1 / P2 / P3

### P0

None.

### P1

None. ER/Exit statuses, warning completion rules, and withdrawal→ER independence are consistent. Withdrawn Exit does not offer Approve/Complete.

### P2

1. **Withdrawn Exit still shows active Approval readiness = Blocked and “Approved LWD not confirmed”.** Cause: `buildWorkflowGuidance` terminal list omits `withdrawn`; Overview always renders the approval card. Class: UI-only mismatch on a correct `withdrawn` row.
2. **Workstream chips return to `in_progress` after withdrawal** via projection refresh competing with `ExitWithdrawalService` cancellation.
3. **HR next action stays generic** after mixed open/closed actions (open warning + completed retention). Not a wrong-family string, but it under-specifies the remaining required work.
4. **Case due remains triage SLA** and will age into overdue/attention while the only open work is warning acknowledgement.

### P3

1. **Closed tab** = `status=closed` only; Cancelled (and Resolved-not-yet-closed) omitted; empty copy talks about resolved-after-closure. Label is **misleading**.
2. Overview KPI **Decision pending** excludes `action_pending`.
3. Cancelled-case readiness still says **Finalize the HR Case decision.**
4. Historical retention event metadata still shows `requires_employee_withdrawal:1` (ledger only).

---

## 17. Recommended fixes

Do **not** apply in this audit.

1. Treat `withdrawn` like other terminal Exit statuses in `buildWorkflowGuidance` (`blocked=false`, no LWD blocker). Hide or relabel Overview “Approval readiness” as historical when status is withdrawn/cancelled/rejected.
2. Skip `syncWorkstreamStatuses` domain resurrection when Exit is `withdrawn`/`cancelled`/`rejected` (keep cancelled/completed as left by withdrawal).
3. Optionally derive HR `next_action` from remaining open actions (e.g. issued unacked warning → “Await subject acknowledgement”).
4. Either keep Case due as original SLA and label it “Triage SLA / case SLA (historical after decision)”, or stop treating `due_at` as overdue for `action_pending` when only warning ack remains.
5. Rename Closed tab / empty copy to “Closed (`status=closed`)” or include `cancelled` (and maybe `resolved`) if the product meaning is “terminal”.
6. Short-circuit `HrCaseReadinessService` for `cancelled`/`closed`.
7. After Exit withdrawal from the Exit UI, if an ER workspace id is known, invalidate/reload it (optional).

---

## 18. Final recommendation

**Keep the manual toxic-colleague records. Do not repair statuses.**

ERC-2026-005480 is in the right business state: Action Pending, warning open, retention done, Levi retained, Exit withdrawn, ER still independent. Operators should complete **subject acknowledgement** of the written warning before expecting resolve/close.

Treat the withdrawn Exit **Blocked / Approved LWD** chips as a known UI defect, not as work still required. Treat Closed as `closed` only when hunting Cancelled cases.

Ready for continued manual UAT on warning acknowledgement; not a data-repair event.

---

## Safety

| Item | Value |
|---|---|
| Product source modified | **NO** |
| Database modified | **NO** (no status/data repairs; no synthetic rows) |
| EXIT-2026-000650 unchanged | **YES** |
| Manual records mutated | **NO** |
