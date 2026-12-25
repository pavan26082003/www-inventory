# Exit Approval Workflow Verification

**Date:** 2026-07-25  
**Scope:** Voluntary resignation path through Approval / Notice readiness  
**Real case (read-only):** `EXIT-2026-000650`  
**Synthetic suite:** `tests/exit_management/run_exit_approval_workflow_verification.php` (PASS 15 / FAIL 0)

---

## Actual workflow

Authoritative services (source, not UI labels):

| Concern | Authority |
|---|---|
| State transitions | `ExitStateMachineService` via review/approve/clearance actions |
| Review save / versioning | `ExitCaseWorkspaceModel::saveReview()` |
| Approval readiness | `ExitCaseWorkspaceModel::buildReadiness()` + `assertApprovalReady()` |
| Notice / approved LWD | `ExitCaseWorkspaceModel::saveNoticeDetails()` |
| Final approval | `ExitManagementModel::approveExitRecord()` (API always calls `assertApprovalReady` first) |
| Permissions | `ExitPermissionResolver` / `ExitManagementApiController::capabilities()` |

### Voluntary resignation path

```text
Request (submitted)
→ Manager Review (manager_review)          [actor: Manager]
→ HR Policy Review (hr_review → approval_pending)  [actor: HR]
→ Notice plan: set Approved LWD            [actor: HR]  ← pre-approval gate
→ Approval (approve → notice_active)       [actor: HR Approver]
→ Offboarding / Clearance
→ Settlement coordination (owner modules)
→ Closure
```

Journey UI steps (aligned):

`Request → Manager → HR review → Notice → Approval → Clearance → Settlement → Closure`

---

## Current case diagnosis (`EXIT-2026-000650`)

Observed (read-only):

| Field | Value |
|---|---|
| Status | `approval_pending` |
| Manager review | Submitted, `recommend_approve` |
| HR review | Submitted, `approve`, policy `compliant`, rehire `review_required` |
| Employee statement | Not submitted |
| Notice row | Absent / no approved LWD |
| Case approved LWD | `null` |
| Case rehire | `review_required` |

### Root blocker (only remaining)

| BLOCKER | SOURCE FIELD | BUSINESS RULE | EXPECTED ACTOR | EXPECTED ACTION |
|---|---|---|---|---|
| Approved last working date is not confirmed in the notice plan | `hrms_exit_notice_details.approved_last_working_date` (also mirrored to exit record on save) | `buildReadiness()` requires `notice.approved_last_working_date` before `approval_ready` | HR (with `exit.cases.approve` / notice capability) | Open **Notice** tab → set **Approved last working date** → **Save notice plan** → then **Approve exit** |

### Non-blockers (confirmed)

| Item | Blocks approval? | Notes |
|---|---|---|
| Employee statement pending | **NO** | Optional; never added to `$blockers` |
| Rehire = Review Required | **NO** | Captured in HR review; confirmable again on Approve modal; does not gate readiness |

---

## Expected approval prerequisites

**Required**

1. Manager review submitted with `recommend_approve`
2. HR review submitted with `approve` and policy `compliant`
3. Notice plan has `approved_last_working_date`

**Optional**

- Employee statement (`employee_submission`)

**Not an approval gate**

- Rehire classification value (`review_required` / `eligible` / `not_eligible`) — owned by HR review + final Approve payload

---

## Rehire ownership

- **Captured in:** HR Policy Review (`rehire_eligibility`, `rehire_note`)
- **Synced to case record on HR submit** (fix applied this session)
- **Confirmable/overridable at:** final Approve (`approveExitRecord` payload)
- **Does not block:** approval readiness
- **After HR submit:** review is locked; changing rehire requires Return for changes (new version) or final override at Approve

---

## LWD ownership

- **Requested LWD:** set at request create
- **Approved LWD:** owned by HR on the **Notice plan** tab (`saveNoticeDetails`)
- **Required before:** Approve (API readiness gate)
- **Also accepted on:** Approve modal (defaults from notice via `getApprovalPayloadDefaults`)
- **No circular dependency:** Notice is editable while `approval_pending`; Approval does not require notice stage *status*, only the approved date field

---

## Employee statement behavior

| Rule | Value |
|---|---|
| Required for approval | **OPTIONAL** |
| Blocks approval | **NO** |
| Who may submit | Exiting employee only (`user_id` must equal actor) |
| HR/Admin UI | View / read context only — no Submit control unless `scope_mode === 'self'` |
| Server enforcement | `saveReview()` rejects non-employee actors for `employee_submission` |

---

## UI guidance changes

Added authoritative `readiness.guidance` from `buildWorkflowGuidance()` and surfaced in the case workspace:

- **Next action** panel: current stage, next actor, next action, blockers, CTA
- Hero metrics: display stage + next actor + approved LWD
- Journey: explicit **Approval** step; current highlight follows guidance CTA
- Approval CTA: no longer vague “Complete reviews first” when reviews are done — shows **Confirm notice plan** when LWD is the blocker
- Decision tab: lock submitted reviews; employee statement self-only

---

## Defects found

| Severity | Defect | Root cause | Fix | Files | Retest |
|---|---|---|---|---|---|
| P1 UX / operator blocker clarity | CTA said “Complete reviews first” while both reviews were done; journey highlighted Notice while status said Approval Pending without explaining why | UI did not expose readiness guidance; journey lacked Approval step | Next-action model + journey Approval step + blocker-aware CTA | `dashboard.php`, `ExitCaseWorkspaceModel.php` | Synthetic PASS; real case diagnosis shows `cta_key=notice_plan` |
| P2 permission / impersonation | HR/Admin could see Submit Employee statement when holding `exit.self.create` | Capability alone gated the form | UI: self scope only; server: employee actor check | `dashboard.php`, `ExitCaseWorkspaceModel.php` | `NEG_HR_EMPLOYEE_STATEMENT` PASS |
| P2 locking | Submitted reviews could create silent new versions while still under review | No lock after submit | Reject re-submit unless case `returned` | `ExitCaseWorkspaceModel.php` | `NEG_MANAGER_LOCKED` PASS |
| P3 data consistency | Case rehire stayed stale after HR review set classification | HR review JSON not synced to `hrms_exit_records` | Sync on HR review submit | `ExitCaseWorkspaceModel.php` | Synthetic HR step PASS |
| — | Employee statement Optional + Pending looked contradictory | Label vs pending chip without explanation | Explicit optional copy; readiness text clarifies non-blocking | `dashboard.php` | Optional statement tests PASS |

**Not a defect:** requiring Approved LWD before Approve is intentional product rule (notice plan is a pre-approval gate).

---

## Synthetic regression results

Suite: `run_exit_approval_workflow_verification.php`  
Result: **PASS 15 / FAIL 0**

Covered:

- Request → Manager → HR → Notice LWD → Approval ready → Approve
- Missing manager / HR / LWD blockers with explicit messages
- Optional employee statement does not block
- Rehire `review_required` does not block; syncs to case
- Submitted review lock
- Unauthorized HR employee-statement submit blocked
- Real case unchanged hash proof

---

## Current case unchanged proof

| Check | Result |
|---|---|
| Before/after snapshot hash | Identical |
| Suite assertion `REAL_CASE_UNCHANGED` | PASS |
| Actions performed on 650 | Read-only workspace diagnosis only |

Artifact: `writable/exit-approval-workflow-verification/latest.json`

---

## Operator continuation for `EXIT-2026-000650`

```text
CURRENT STAGE
Notice plan (before approval)

NEXT ACTOR
HR

NEXT ACTION
Confirm notice plan and set approved last working date

BLOCKERS
• Approved last working date is not confirmed in the notice plan.

WHAT TO DO
Open Notice tab → set Approved LWD → Save notice plan → Approve exit
```
