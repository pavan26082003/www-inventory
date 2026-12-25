# Exit Interview & Case Workspace Routing Fix Report

**Date:** 2026-08-11  
**Real case (read-only):** `EXIT-2026-000650` — Employee: M rambabu  
**PHP CLI used:** 8.2.31 (exact PHP 7.4.33 runtime = NOT RUN)  
**Synthetic prefix:** `EXIT-INTERVIEW-UI-UAT-20260811-<RUNID>-`

---

## 1. Reproduced behavior

Inside an open Exit case, clicking the workspace tab that targeted `#exit-case-interview` redirected the HRMS shell to the generic **Dashboard** (`#dashboard`). Other case tabs that were registered in shell `ROUTES` stayed on the Exit case; Interview did not.

Browser reproduction (Cursor IDE browser, disposable HR session):

1. Opened `EXIT-2026-000650` → **Open full case**
2. Confirmed tab label **Exit Interview** and hash `#exit-case-interview`
3. Walked Overview → Decision → Notice → Handover → Clearance → Settlement → Documents → Exit Interview → Closure → Timeline → Overview
4. Result: **no dashboard fallback**, case context retained, Exit Interview panel rendered

---

## 2. Root cause

**Architecture finding: A — interview backend + UI exist; shell route registration + local-tab click handling were broken.**

1. Case tabs are anchors: `href="#exit-case-interview"` with `data-case-tab="interview"`.
2. Exit dashboard click handler switched `state.caseTab` but did **not** `preventDefault` / `stopPropagation`.
3. HRMS shell `resolveRoute()` in `HRMS_Assets/js/hrms.js` had **no** `ROUTES["exit-case-interview"]` entry and no sidebar `[data-route="exit-case-interview"]`, so unknown keys fell back to **dashboard**.
4. Server partial map already pointed `exit-case-interview` → `exit/dashboard`; interview panel/API (`ExitInterviewService`, save endpoint, privacy redaction) already existed.

**Not** a missing interview page, rename-only mismatch, or permission-triggered dashboard fallback.

---

## 3. Actual Interview architecture

| Layer | Location / behavior |
|--------|---------------------|
| Shell route | `exit-case-interview` → Exit Interview title / partial |
| Page ACL | `HRMSController` allows `exit.self.view`, `exit.cases.view`, `exit.cases.approve`, `exit.view`, `exit.manage` |
| Partial | `exit/dashboard` (same SPA as other case tabs) |
| UI | `interviewPanelHtml()` — questionnaire, status (draft/scheduled/in progress/completed/waived/not required) |
| API | `hrms/admin/exit/cases/interview/save` |
| Service | `App\Services\HRMS\Exit\ExitInterviewService` |
| Privacy | `redactForMode(..., 'self')` strips non-`employee_visible` fields and rebuilds safe `responses_json` |
| Workflow | Conducted during offboarding; **not** required before separation approval; waive / not-required supported |

---

## 4. Workspace tab routing map

| Tab label | Hash / route key | Local `data-case-tab` | Shell ROUTES | Partial map |
|-----------|------------------|------------------------|--------------|-------------|
| Overview | `exit-case-overview` | `overview` | yes | `exit/dashboard` |
| Decision | `exit-case-decision` | `inputs` | yes | `exit/dashboard` |
| Notice | `exit-case-notice` | `notice` | yes | `exit/dashboard` |
| Handover | `exit-case-handover` | `handover` | yes | `exit/dashboard` |
| Clearance | `exit-case-clearance` | `clearance` | yes | `exit/dashboard` |
| Settlement | `exit-case-settlement` | `settlement` | yes | `exit/dashboard` |
| Documents | `exit-case-documents` | `documents` | yes | `exit/dashboard` |
| Exit Interview | `exit-case-interview` | `interview` | **added** | already present |
| Closure | `exit-case-closure` | `closure` | yes | `exit/dashboard` |
| Timeline | `exit-case-timeline` | `timeline` | yes | `exit/dashboard` |

**Click behavior after fix:** `preventDefault` + `stopPropagation` + `history.replaceState('#route')` + `renderCaseWorkspace()` so the shell does not remount on every tab click. Deep-link restore still uses `sessionStorage` `hrms_exit_case_id` + `configureRoute` `caseMap`.

---

## 5. Role behavior

- **HR/Admin:** can open Exit Interview section; manage via `exit.interview.manage` / case permissions (server-enforced).
- **Employee:** employee-safe fields only via `redactForMode('self')` on workspace/API payloads (authenticated UI UAT privacy PASS).
- **Manager:** no confidential HR interview fields in self/manager-safe payloads.
- **NoAccess:** page ACL denies Exit routes without Exit permissions.

---

## 6. Privacy test

- Unit: `ExitInterviewService::redactForMode` strips `hr_confidential_notes` and other non-visible keys.
- Suite: Exit audit / full UAT / final E2E / authenticated UI all PASS interview privacy cases.
- Raw network expectation unchanged: unauthorized/employee-safe payloads must not contain HR-only notes or restricted response JSON.

---

## 7. System-controlled clearance CTA fix

Items:

- `hrms_access_cutoff` — Verify brand-scoped HRMS access cutoff  
- `exit_closure_confirmation` — Confirm final exit closure  

**Before:** Complete button shown; backend threw *“This system-controlled closure task cannot be updated manually.”*  
**After:** Non-interactive chip: **System controlled · Waiting for final Exit completion**  
Backend prohibition unchanged (`ExitManagementModel` / task services).

---

## 8. Settlement lifecycle UI

**Findings (confirmed defect):** draft/under_review previously exposed Mark settled + Paid / Bank transfer defaults simultaneously with Submit/Approve.

**Fix:**

| Status | UI actions |
|--------|------------|
| No worksheet | Open worksheet |
| Draft | Submit for review, No payment due (+ line edit) |
| Under review | Approve, No payment due |
| Approved | Mark settled + payment form (empty outcome/mode placeholders) |
| Settled / No payment due | Read-only note |

Business rules in `ExitSettlementService` unchanged.

---

## 9. Settlement ↔ clearance sync

**Intended behavior (kept):** Standalone settlement reaching `no_payment_due` / `settled` satisfies the **settlement readiness domain**, but **Payroll final settlement review** remains a separate human clearance checklist confirmation when still open.

UI copy when settlement is satisfied and a payroll/settlement checklist item is still actionable:

> Settlement completed — final clearance confirmation required.

No automatic checklist completion was found in readiness/clearance architecture; inventing auto-sync would change policy.

---

## 10. Files changed

- `HRMS_Assets/js/hrms.js` — register `exit-case-interview` (+ related Exit aliases already present)
- `app/Views/Hrms/pages/exit/dashboard.php` — tab click hardening, rename Exit Interview, system-controlled CTAs, settlement action gating, clearance hint
- `app/Controllers/HRMS/HRMSController.php` — closure/timeline/interview page ACL alignment
- `tests/exit_management/run_exit_interview_workspace_routing_verification.php` — new routing/UI harness
- `tests/exit_management/setup_exit_interview_ui_browser_session.php` / `cleanup_exit_interview_ui_browser_session.php` — disposable browser session
- `tests/exit_management/run_exit_approval_workflow_verification.php` — real-case diagnosis updated for post-approval status `offboarding_active` (case advanced during manual acceptance; not a weakened gate test)
- `docs/exit_management/EXIT_INTERVIEW_AND_WORKSPACE_ROUTING_FIX_REPORT.md` — this report

---

## 11. Regressions (executed core suites)

| Suite | Result |
|-------|--------|
| Exit audit | PASS (0 FAIL) |
| Exit full UAT | PASS (0 FAIL) |
| Exit request intake UAT | PASS (0 FAIL) |
| Exit authenticated UI UAT | PASS (0 FAIL) |
| Exit final E2E UAT | PASS (0 FAIL) |
| Standalone settlement verification | PASS (0 FAIL) |
| Approval workflow verification | PASS (0 FAIL) |
| Interview/workspace routing verification | PASS (0 FAIL) |

**Core Exit regressions: 0 FAIL**

---

## 12. Current real case unchanged proof

Snapshots: `writable/exit-interview-ui-uat/case650_pre.json` / `case650_post.json`

| Field | Pre | Post |
|-------|-----|------|
| status | `offboarding_active` | `offboarding_active` |
| version_no | 7 | 7 |
| updated_at | 2026-08-11 01:34:31 | 2026-08-11 01:34:31 |
| checklist | 8 / 5 done / 3 pending | same |
| tasks | 8 / 5 done | same |
| settlement | `no_payment_due` | `no_payment_due` |
| reviews | manager+hr submitted | same |
| notice | confirmed | confirmed |
| interview rows | 0 | 0 |
| timeline max id | 2168 (count 24) | 2168 (count 24) |

**Current real case modified: NO**

---

## 13. Synthetic cleanup

Disposable browser HR user removed (`cleanup_exit_interview_ui_browser_session.php`). Suite fixtures cleaned by their own harnesses. **Synthetic cleanup: PASS**

---

## 14. Operator note

Ready for operator to continue **EXIT-2026-000650** manually. Exit Interview tab opens the Exit Interview workspace without leaving the case. System-controlled clearance tasks no longer show misleading Complete buttons. Settlement UI reflects lifecycle state.
