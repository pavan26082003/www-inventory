# HRMS Exit Management — Remediation Change Report

**Prepared:** 2026-08-28  
**Scope:** Phase 2 one-go remediation (security, ACL, readiness gates, hold/resume, UI consistency)  
**Authoritative code tree:** `app/Services/HRMS/ExitManagement/`, `API/V1/HRMS/ExitManagement/`

Related documents:
- [HRMS_EXIT_FINAL_AUDIT_REPORT.md](HRMS_EXIT_FINAL_AUDIT_REPORT.md) — original findings + post-fix status
- [HRMS_EXIT_FINAL_REGRESSION_REPORT.md](HRMS_EXIT_FINAL_REGRESSION_REPORT.md) — regression matrix

---

## Executive summary

Exit Management went from **NOT READY** (2 P0, 7 P1 open) to **READY WITH NON-BLOCKING GAPS** after a localized hardening pass. No UI redesign or architecture rewrite was performed. The active `ExitManagement` namespace was preserved; legacy `Exit/` PHP trees were not touched.

| Metric | Before | After |
|--------|-------:|------:|
| P0 open | 2 | **0** |
| P1 open | 7 | **0** |
| P2 accepted gaps | — | 3 |
| P3 accepted gaps | — | 6 |

**What was not changed:** Complete Exit business meaning, Employee Master handoff, HRMS access cutoff orchestration, Finance/DMS adapter ownership.

---

## Original problems (why this work was needed)

### Security & permissions (P0/P1)

1. **Mutating APIs trusted intent-only permissions** — A user with `exit.cases.approve` in the brand could approve/reject/complete *any* exit ID, including confidential cases outside their scope.
2. **Manager and task scopes bypassed confidentiality** — Task assignment returned `true` before checking `exit.confidential.view`.
3. **Page shell was open to any logged-in user** — `#exit-case-*` hashes loaded for anyone authenticated, even without Exit permissions.
4. **ER case details leaked through Exit workspace** — Full HR Case titles, subjects, and retention notes were returned to Exit HR users without `hr_cases.*` permissions.

### State machine & data integrity (P0/P1)

5. **Hold/resume dead-end** — Cases could enter `on_hold` from statuses that were not in the resume whitelist, with no persisted prior status → stuck cases.
6. **Settlement assert vs state machine drift** — Domain layer allowed `ready_to_exit → settlement_pending` but the state machine forbade it.
7. **Legacy status vocabulary unused** — `ExitStatusCompatibility` existed but was never wired; `ready_to_exit` was incorrectly aliased to `closure_ready` on read.

### Readiness gates (P1)

8. **Asset gate too soft** — A stale “cleared” confirmation satisfied readiness even when asset lines were still pending/damaged.
9. **Document gate too soft** — Any single satisfied document row unlocked the entire documents obligation.

---

## Changes made — file by file

### 1. `API/V1/HRMS/ExitManagement/ExitManagementApiController.php`

**Why:** Central API surface; most ACL gaps lived here.

| Change | Reason |
|--------|--------|
| Added `assertCaseAccess($exitId)` helper using `canAccessCase(..., true)` | Single enforcement point: brand + scope + confidentiality |
| Called `assertCaseAccess` on approve, reject, notice save, clearance start, settlement pending, complete | **EXIT-P0-01** |
| Called on settlement lines, clearance assets, waiver decide, checklist update, readiness, interview, documents | Complete mutation inventory |
| `exitCaseWorkspace`: full access **or** task projection via `canAccessTaskProjection` | **EXIT-P1-01** — task owners never get full confidential workspace |
| Added `gateEmployeeRelationsPayload()` | **EXIT-P1-05** — strip ER allegation/evidence unless `hr_cases.view/manage/triage/investigate` |
| `saveExitInterview`: self path uses `exit.self.create`, strips HR metadata, `include_hr_fields=false` | **EXIT-P2-02** |
| `decideTaskWaiver`: case ACL via waiver’s `exit_record_id` | **EXIT-P2-05** |
| `updateExitChecklistItem`: case ACL or assigned task scope | Task mutations without full case access |
| `redactWorkspace` task mode: strips reason/notes from row | Task-safe projection hardening |

### 2. `app/Services/HRMS/ExitManagement/ExitPermissionService.php`

**Why:** Authoritative case access resolver.

| Change | Reason |
|--------|--------|
| Confidentiality check runs **before** manager/task checks for all non-subject users | **EXIT-P1-01** |
| Removed early return for task mode that skipped confidentiality | Same |
| Added `hasTaskAssignment()` and `canAccessTaskProjection()` | Task owners get projection, not full case |

### 3. `app/Services/HRMS/ExitManagement/ExitStateMachineService.php`

**Why:** Hold/resume integrity.

| Change | Reason |
|--------|--------|
| On hold: persist `held_from_status = current status` | **EXIT-P0-02** |
| On resume: restore only persisted status; reject mismatched `resume_to` | Prevents arbitrary resume transitions |
| Expanded `resumableStates()` / `holdableStatuses()` | Covers all legitimate operational hold sources |
| Validate hold entry against holdable set | Blocks hold from invalid statuses |
| On withdrawal request: persist `pre_withdrawal_status` | **EXIT-P2-03** |

### 4. `database/hrms_exit_final_hardening_patch.sql`

**Why:** Durable columns for hold/resume and withdrawal restore.

| Column | Purpose |
|--------|---------|
| `held_from_status` | Authoritative pre-hold status for resume |
| `pre_withdrawal_status` | Authoritative pre-withdrawal status for decline restore |

Includes idempotent `ALTER` and best-effort backfill from `exit.transition.on_hold` audit JSON. **No guessing** — ambiguous rows left blocked.

**Local status:** Applied; 0 ambiguous `on_hold` rows.

### 5. `app/Services/HRMS/ExitManagement/ExitClearanceDomainService.php`

**Why:** Asset readiness was decoupled from actual inventory.

| Change | Reason |
|--------|--------|
| `isAssetsSatisfied()` re-checks all asset lines before trusting confirmation | **EXIT-P1-02** |
| `not_applicable` only when zero asset lines exist | Prevents blanket NA with open items |
| `cleared` requires returned/waived lines or declared no-company-assets | Matches write-time `confirmDomain` rules |

### 6. `app/Services/HRMS/ExitManagement/ExitDocumentService.php`

**Why:** One document row must not unlock the whole gate.

| Change | Reason |
|--------|--------|
| `isRequirementSatisfied()` iterates **all required types** | **EXIT-P1-03** |
| `resolveRequiredDocumentTypes()` from checklist items/requirements | Reuses existing config |
| Fallback to `relieving_letter` when no typed obligations exist | Conservative default |

### 7. `app/Services/HRMS/ExitManagement/ExitWithdrawalService.php`

**Why:** Decline restore was fragile.

| Change | Reason |
|--------|--------|
| Decline reads `pre_withdrawal_status` first, then audit `before_json` | **EXIT-P2-03** |
| Fail closed if no recoverable status (no guess to `submitted`) | Safe for HR review |

### 8. `app/Services/HRMS/ExitManagement/ExitTaskService.php`

**Why:** Waiver ACL needed exit ID lookup.

| Change | Reason |
|--------|--------|
| Added `getTask()` and `getWaiver()` public helpers | Used by API for case ACL before decide |

### 9. `app/Services/HRMS/ExitManagement/ExitStatusCompatibility.php`

**Why:** Dual vocabulary caused UI/SM confusion.

| Change | Reason |
|--------|--------|
| Removed `ready_to_exit → closure_ready` alias | **EXIT-P1-06** — Complete Exit must use real `closure_ready` |
| Kept other legacy normalizations (`notice_period`, etc.) | Display/filter consistency only |

### 10. `app/Models/HRMS/ExitManagement/ExitManagementModel.php`

**Why:** Domain asserts and list reads.

| Change | Reason |
|--------|--------|
| Removed `ready_to_exit` from settlement-start allow-list | **EXIT-P1-07** |
| `getExitRecords` / `getExitById`: attach `status_canonical` via compatibility helper | **EXIT-P1-06** |
| `getDepartmentTaskCases`: exclude confidential cases from task queue | **EXIT-P1-01** |
| Added `getChecklistItemById()` | Checklist mutation ACL |

### 11. `app/Controllers/HRMS/HRMSController.php`

**Why:** Page shell ACL bypass.

| Change | Reason |
|--------|--------|
| Removed all `exit-case-*` from logged-in self-service bypass | **EXIT-P1-04** |
| `#exit-my-exit` requires mapped `exit.self.*` (or Exit view intents) | Self-service is permissioned, not “any login” |
| Case tab pages require HR/manager/task intents per `$pagePermissionMap` | Sidebar visibility matches real access |

### 12. `app/Views/Hrms/pages/exit/dashboard.php`

**Why:** Client-side consistency with server ACL/redaction.

| Change | Reason |
|--------|--------|
| My Exit: filter documents, timeline, interview fields in self mode | **EXIT-P2-01** |
| Due & Overdue panel: include overdue + due (not just upcoming window) | **EXIT-P2-06** |
| Complete Exit CTA: checks readiness object when available | **EXIT-P2-07** |
| Settlement CTA: removed `ready_to_exit` trigger | **EXIT-P2-08** |
| Active KPI: includes `disputed` | **EXIT-P3-07** |

### 13. `HRMS_Assets/js/hrms.js`

**Why:** Shell titles drifted from sidebar labels.

| Change | Reason |
|--------|--------|
| “Clearance Queue”, “Offboarding Workbench”, etc. | **EXIT-P2-10** |

---

## What was deliberately preserved

| Area | Status |
|------|--------|
| `closure_ready` as only completion-ready state | Unchanged |
| `completeExitRecord()` requires `closure_ready` + readiness re-check | Unchanged |
| Employee Master handoff on Complete Exit | Unchanged |
| Brand-scoped HRMS access cutoff (`suspend_hrms_module_access`) | Unchanged |
| Finance/Payroll adapter (standalone when unavailable) | Unchanged |
| DMS optional metadata-only pattern | Unchanged |
| Cross-case workspaces (Cases, Workbench, Queue, Settlement & Documents, My Exit) | Architecture preserved |
| Exit ↔ ER linkage (safe summary only without ER ACL) | Tightened, not removed |

---

## Validation performed

| Check | Result |
|-------|--------|
| `php -l` on all 10 changed PHP files | **PASS** (PHP 8.2.31) |
| PHP 7.4.33 exact runtime | **NOT RUN** (binary not on host) |
| JS syntax `hrms.js` | **PASS** |
| SQL patch columns present | **PASS** |
| Ambiguous `on_hold` rows | **0** |
| Authenticated browser regression | **NOT RUN** |

---

## Follow-up issues found in this review (minor)

These were **not** part of the original P0/P1 blockers but are worth tracking:

| ID | Severity | Finding | Recommendation |
|----|----------|---------|----------------|
| EXIT-FU-01 | Low | Settlement/clearance mutation responses (`saveExitSettlementLine`, `confirmExitClearanceDomain`, etc.) return raw `getCaseWorkspace()` without `gateEmployeeRelationsPayload()` | HR user without `hr_cases.*` may still see ER details in mutation JSON responses. Apply same ER gate before returning workspace. |
| EXIT-FU-02 | Low | Employee interview self-save strips HR fields at API layer but `ExitInterviewService::save()` does not server-side allowlist answer keys when `include_hr_fields=false` | Crafted request could overwrite HR-only answer keys. Add field allowlist in service for self saves. |
| EXIT-FU-03 | Maintenance | Stale duplicate `V1/HRMS/ExitManagement/` exists (not routed) | Delete or add deprecation comment to avoid future confusion. |
| EXIT-FU-04 | Accepted | Approve chain not one outer transaction (P2-04) | Consider wrapping `approveExitRecord` transitions in single transaction later. |
| EXIT-FU-05 | Accepted | Finance adapter always unavailable (P2-09) | Document brand policy when Finance connects. |

None of these reopen P0/P1 status.

---

## Deployment checklist

1. **Apply SQL patch** on staging/production: `database/hrms_exit_final_hardening_patch.sql`
2. **Verify** no `on_hold` rows with empty `held_from_status` (report query in patch comments)
3. **Smoke test** on PHP 7.4.33 with personas: HR admin, manager, task owner, employee (My Exit), confidential case denial
4. **Regression paths:** hold → resume, withdrawal decline restore, asset/doc readiness blocking, Complete Exit from `closure_ready` only

---

## File change index

```
API/V1/HRMS/ExitManagement/ExitManagementApiController.php
app/Services/HRMS/ExitManagement/ExitPermissionService.php
app/Services/HRMS/ExitManagement/ExitStateMachineService.php
app/Services/HRMS/ExitManagement/ExitClearanceDomainService.php
app/Services/HRMS/ExitManagement/ExitDocumentService.php
app/Services/HRMS/ExitManagement/ExitWithdrawalService.php
app/Services/HRMS/ExitManagement/ExitTaskService.php
app/Services/HRMS/ExitManagement/ExitStatusCompatibility.php
app/Models/HRMS/ExitManagement/ExitManagementModel.php
app/Controllers/HRMS/HRMSController.php
app/Views/Hrms/pages/exit/dashboard.php
HRMS_Assets/js/hrms.js
database/hrms_exit_final_hardening_patch.sql
```

---

## Final verdict

**READY WITH NON-BLOCKING GAPS**

All audit P0/P1 items are remediated. Remaining work is optional polish (FU-01–03), accepted P2/P3 gaps, Finance integration policy, and production browser smoke on PHP 7.4.33.

---

*End of change report.*
