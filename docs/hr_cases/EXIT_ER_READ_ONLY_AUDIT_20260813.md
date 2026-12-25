# Exit Management + Employee Relations — Read-Only Integrated Audit

**Date:** 2026-08-13  
**Project:** `C:\Program Files\Ampps\www`  
**Mode:** QA / audit only — **no source or database mutations by this audit**  
**Authoritative source:** Current restored project files  

| Safety check | Result |
|---|---|
| Source modified by auditor | **NO** |
| Real DB records modified | **NO** |
| `EXIT-2026-000650` touched | **NO** (observed read-only: `status=completed`, `version_no=9`) |
| Synthetic fixtures created | **NO** |

**Live snapshot (read-only):** Exit cases = 9; HR Cases = 0.

---

## 1. Executive verdict

The restored codebase shows a **coherent dual-module design**: Exit Management and Employee Relations remain separate records with governed links. Cases register trapping appears **fixed**. Exit→ER referral, retention (accepted → employee withdrawal → HR approve), and ER→subject Exit referral are **implemented as designed** in source.

Highest residual risk is **Complete Exit multi-system saga incompleteness** (HRMS cutoff + Employee Master handoff can succeed while later steps fail, leaving Exit still not `completed`). Secondary operational risks: workstream projection lag, free-text decision/action codes, and soft ER→Exit reason confidentiality.

**Overall current verdict:** Conditionally ready for manual acceptance of Exit+ER integration paths, with P1 saga / code-vocab risks known before production Complete Exit stress testing.

---

## 2. Module boundaries (confirmed)

| Module | Owns |
|---|---|
| **Requests** | Common intake (resignation, ER concerns, etc.) |
| **Exit Management** | Separation execution, reviews, notice, KT, clearance, settlement, documents, interview, closure, EM handoff, HRMS cutoff, withdrawal |
| **Employee Relations** | Investigation casework, participants, evidence, statements, findings, decisions, approvals, actions, retention review |

They **link**; they must not become the same record — **confirmed** via `hrms_hr_case_links` + separate `hrms_exit_records` / `hrms_hr_cases`.

---

## 3. Navigation structures (confirmed)

### Exit

Sidebar: Overview · Cases · My Exit · (My Clearance Tasks) · Administration  
Canonical Cases hash: `#exit-case-queues`  
Case workspace tabs: Overview · Decision · Notice · Handover · Clearance · Settlement · Documents · Exit Interview · Closure · Timeline  
SPA: `app/Views/Hrms/pages/exit/dashboard.php`

### Employee Relations

Sidebar: Overview · Cases · Investigations · Decisions & Actions · Administration  
SPA: `app/Views/Hrms/pages/hr_cases/dashboard.php`  
Legacy hashes (`#hr-cases-my`, `#hr-cases-inbox`, etc.) alias into the same SPA.

---

## 4. Area verdicts

| Area | Verdict |
|---|---|
| Exit Cases register | **PASS** |
| Cases → Case → Back | **PASS** |
| Normal resignation contract (code) | **PASS** (with P1 complete-saga caveat) |
| Exit completion / preflight | **PASS** preflight · **ISSUE** post-handoff saga |
| Workstreams | **ISSUE FOUND** |
| Exit permissions / scopeMode | **PASS** (named feature keys do not grant brand-wide case list) |
| Exit → ER | **PASS** |
| ER investigation / state UI | **PASS** with P2 vocab/transition nuances |
| Retention workflow | **PASS** |
| Accepted → withdrawal | **PASS** |
| ER → subject Exit | **PASS** (soft reason confidentiality = P2) |
| Privacy / confidentiality | **PASS** for employee/manager Exit vs ER allegation |
| Request → ER intake | **PASS** |
| Browser interactive coverage | **NOT_RUN** (code audit preferred; no synthetic create) |

---

## 5. Defect register

### EXIT-ER-AUDIT-001

**Severity:** P1  

**Module:** Exit Management  
**Page/workflow:** Closure → Complete Exit  

**Reproduction steps (code-path):**
1. Case reaches `closure_ready` with readiness.ready = true (preflight passes).
2. Operator clicks Complete Exit.
3. `applyHrmsCutoff` succeeds; `ExitEmployeeHandoffService::completeExit` succeeds.
4. A later step fails (checklist update, `syncLegacyTasks`, exit-row update, or SM transition to `completed`).

**Expected:** Atomic completion or full compensation of cutoff + EM handoff.  
**Actual:** Cutoff compensation runs only when handoff returns `success=false`. After successful handoff, later exceptions can leave Employee Master exited / HRMS suspended while Exit status remains `closure_ready` / `ready_to_exit`.

**Root cause:** Multi-system saga without compensating transaction after irreversible side effects.  

**Exact files:**
- `app/Models/HRMS/Exit/ExitManagementModel.php`
- `app/Services/HRMS/Exit/ExitAccessService.php`
- `app/Services/HRMS/Employees/ExitEmployeeHandoffService.php`
- `app/Services/HRMS/Exit/ExitStateMachineService.php`

**Exact class/function:** `ExitManagementModel::completeExitRecord`  

**Relevant route/API:** `POST hrms/admin/exit/cases/complete` (and transition `completed` forced through complete path)  

**Database tables:** `hrms_exit_records`, `hrms_users`, `hrms_employee_position_assignments`, `erp_user_module_access`, `hrms_exit_access_actions`, checklist/task tables  

**Recommended minimal fix:** After any failure past cutoff/handoff, compensate cutoff **and** reverse EM cutover; or reorder so SM `completed` / durable Exit completion marker is last with compensate-on-failure for prior steps.  

**Regression risk:** High — touches irreversible employment/access state.  

**Suggested tests after fix:** Synthetic complete with injected failure after handoff; verify compensation; happy-path Complete Exit UAT; EXIT-650 not used.

---

### EXIT-ER-AUDIT-002

**Severity:** P2  

**Module:** Exit Management  
**Page/workflow:** Overview / workstreams vs Closure readiness  

**Reproduction steps:**
1. Satisfy domain gates (KT / assets / settlement / docs / attendance) via domain services.
2. Observe workstream chips still `not_started` / `in_progress` while Closure shows Ready.

**Expected:** Workstreams reflect domain completion consistently.  
**Actual:** Sync is derived via `ExitOffboardingService::syncWorkstreamStatuses` only when workspace `refreshProjection` succeeds; domain writes do not always sync atomically; documents/attendance mapping incomplete; refresh errors swallowed in `getCaseWorkspace`.

**Root cause:** Projection-only workstreams, incomplete domain→stream mapping, best-effort refresh.  

**Exact files:**
- `app/Services/HRMS/Exit/ExitOffboardingService.php` (`syncWorkstreamStatuses`, `combineDomainAndTasks`, `refreshProjection`)
- `app/Models/HRMS/Exit/ExitCaseWorkspaceModel.php` (`getCaseWorkspace`)
- `app/Services/HRMS/Exit/ExitClearanceDomainService.php`

**Recommended minimal fix:** Call `syncWorkstreamStatuses` at end of domain confirm / KT outcome / settlement apply; surface refresh failures; map docs/attendance into streams or HR aggregate.  

**Regression risk:** Medium.  

**Suggested tests:** Domain confirm then workspace workstream status assertions.

---

### EXIT-ER-AUDIT-003

**Severity:** P2  

**Module:** Employee Relations → Exit  
**Page/workflow:** Refer to Exit  

**Reproduction steps:**
1. Finalize separation decision; open Refer to Exit.
2. Operator pastes detailed allegation into “Reason”.

**Expected:** Exit stores only high-level reason; confidential body never lands on Exit.  
**Actual:** Soft UI guidance only; client `reason` accepted (truncated to 500) and stored on Exit (employee-visible field class).

**Root cause:** No server allowlist / forced template for referral reason.  

**Exact files:**
- `app/Services/HRMS/HrCases/HrCaseReferralService.php` (`referToExit`)
- `app/Views/Hrms/pages/hr_cases/dashboard.php` (refer_exit modal)

**Recommended minimal fix:** Ignore/override client reason with template `Separation following HR Case {case_number}`; never copy allegation/findings.  

**Regression risk:** Low.  

**Suggested tests:** Refer Exit with malicious long reason; assert stored Exit.reason template-only.

---

### EXIT-ER-AUDIT-004

**Severity:** P2  

**Module:** Exit → Employee Relations  
**Page/workflow:** Open Employee Relations case (duplicate after cancel)  

**Reproduction steps:**
1. Open ER from Exit (`from_exit` link).
2. Cancel that ER case.
3. Attempt Open Employee Relations again from same Exit.

**Expected:** New ER intake allowed after cancelled prior case (or explicit re-open).  
**Actual:** Idempotent lookup returns existing case regardless of cancelled status — blocks forever.

**Root cause:** Duplicate query does not filter cancelled ER cases.  

**Exact files:**
- `app/Services/HRMS/HrCases/HrCaseReferralService.php` (`createFromExit`)

**Recommended minimal fix:** Treat duplicate only when linked case status ∉ {cancelled}; else allow new link/case.  

**Regression risk:** Low–medium.  

**Suggested tests:** Exit→ER → cancel ER → second Open ER succeeds.

---

### EXIT-ER-AUDIT-005

**Severity:** P2  

**Module:** Exit Management UI  
**Page/workflow:** Cases navigation  

**Reproduction steps:**
1. Open a case (uses `history.replaceState` to case-stage hash).
2. Use browser Back instead of in-UI Back.

**Expected:** Return to Cases register.  
**Actual:** Browser history often skips register; in-UI Back/Escape works.

**Root cause:** `replaceState` for case open intentionally avoids shell remount.  

**Exact files:**
- `app/Views/Hrms/pages/exit/dashboard.php` (`loadCaseWorkspace`, `closeCaseWorkspace`)

**Recommended minimal fix (product choice):** Optional `pushState` for case open, or document that operators must use in-UI Back.  

**Regression risk:** Low (UX).  

**Suggested tests:** Browser Back matrix documented in UAT.

---

### EXIT-ER-AUDIT-006

**Severity:** P2  

**Module:** Employee Relations / Exit referral readiness  
**Page/workflow:** Decision codes / resolve readiness  

**Reproduction steps:**
1. Record free-text finding/decision like “Terminate employment” instead of `termination`.
2. Attempt Refer to Exit / Resolve.

**Expected:** Controlled vocabulary prevents dead ends.  
**Actual:** Free-text codes; Exit referral and readiness require exact codes (`separation|termination|absconding|dismissal`, etc.).

**Root cause:** UI text fields without enum enforcement.  

**Exact files:**
- `app/Views/Hrms/pages/hr_cases/dashboard.php` (finding/decision/action forms)
- `app/Services/HRMS/HrCases/HrCaseDecisionService.php` (`hasApprovedSeparationAction`)
- `app/Services/HRMS/HrCases/HrCaseReadinessService.php`

**Recommended minimal fix:** Select lists for finding/decision/action codes aligned to server allowlists.  

**Regression risk:** Medium (operator training).  

**Suggested tests:** Invalid code rejected; valid separation path opens Refer to Exit.

---

### EXIT-ER-AUDIT-007

**Severity:** P3  

**Module:** Exit Management  
**Page/workflow:** Complete Exit status allow-list  

**Finding:** Complete Exit still allows `ready_to_exit` as well as `closure_ready` (legacy). Product may want single path.  

**Exact function:** `ExitManagementModel::completeExitRecord`  

**Recommended minimal fix:** Drop `ready_to_exit` if product requires Mark Ready for Closure always.  

**Regression risk:** Low if no live `ready_to_exit` cases remain.

---

### EXIT-ER-AUDIT-008

**Severity:** P3  

**Module:** Exit permissions hygiene  

**Finding:** `ExitPermissionResolver::keysFor('exit.view')` still aliases documents/audit/insights keys so those perms can pass `guardIntent('exit.view')`, but `scopeMode` correctly returns `none` for brand-wide list — empty list, not leak.  

**Recommended minimal fix:** Remove feature-only keys from `exit.view` intent map.  

**Regression risk:** Low.

---

## 6. Detailed area notes

### 6.1 Exit Cases register & Cases → Case → Back — PASS

Historical prefix trap (`exit-case-queues` matching `exit-case-`) is fixed via `isDedicatedCaseStageRoute()`. Register shows list filters (client-side chips). Back clears `sessionStorage hrms_exit_case_id` and restores Cases. List API is not single-case by chip.

### 6.2 Normal resignation contract — PASS (code)

Path: Requests resignation → convert → manager/HR reviews → notice → approve → offboarding workstreams → Mark Ready for Closure → Complete Exit.  
Handoff mappings for all listed exit types are present in `ExitEmployeeHandoffService::employeeStatusForExitType`. HRMS-only cutoff + EM assignment close designed; ERP identity preserved by design.

### 6.3 Completion preflight — PASS; saga — ISSUE (001)

`ExitReadinessService` + `ExitAccessService::preflightHrmsCutoff` gate ERP identity, brand mapping, HRMS grant, assignment conflict **before** Mark Ready / Complete. Preflight itself is sound.

### 6.4 Workstreams — ISSUE (002)

See defect 002.

### 6.5 Exit permissions — PASS

`ExitPermissionService::scopeMode` explicitly excludes documents/audit/insights/confidential/waivers from brand-wide case discovery.

### 6.6 Exit → ER — PASS

- UI: Open Employee Relations case  
- Route: `POST hrms/admin/exit/cases/create-hr-case`  
- Service: `HrCaseReferralService::createFromExit`  
- Subject optional; affected = resigning employee; reporter = HR actor  
- Exit not mutated; durable `from_exit` link  
- Duplicate caveat = defect 004  

### 6.7 ER case flow — PASS with nuances

State machine matches expected statuses. UI uses dedicated actions for decision/action stages (generic transition hidden there — good). Statement request does not auto-force `awaiting_response` (operator transition) — process nuance, not hard dead-end.

### 6.8 Investigation — PASS

Participants, evidence (metadata), statements, contact attempts, findings, confidentiality redaction (`redactCaseForMode`) present. Subject can be unknown at Exit→ER open. Employee Master people search used.

### 6.9 Decision / approval / action — PASS with 006

Severity approvals: low 0 / medium 1 / high 2 / critical 3. Sequential enforcement and conflict rules present. Resolve/close readiness gates Exit/PIP referrals when decision codes require them.

### 6.10 Retention — PASS

Start Retention Review (`action_code=retention_review`) only for Exit-origin resignation with active Exit. Decisions: considering / accepted / declined. **Never silently cancels Exit.** Accepted requires employee My Exit withdrawal + HR approve; then retention action completed. Completed Exit blocks retention.

### 6.11 Accepted → withdrawal — PASS

`ExitWithdrawalService::approve` → `completeLinkedRetentionAfterWithdrawal`. EM stays active until withdrawal path (Exit withdrawn); retention records outcome.

### 6.12 ER → subject Exit — PASS (reason soft = 003)

Requires primary subject + approved separation action; creates new Exit for subject; does not mutate reporter’s Exit; idempotent link.

### 6.13 Request → ER — PASS

`HrCaseRequestIntakeService` + Requests **Take into Employee Relations** unchanged by Exit referral design.

### 6.14 Privacy — PASS

Exit self/manager workspace redacts ER allegation/evidence; keeps coarse retention summary only. ER self/self_subject redacts allegation/findings/decisions. Subject-manager denied. Highly confidential requires `hr_cases.confidential.view` (investigator assignment exception).

### 6.15 UI quality — partial NOT_RUN

Code scan: no `alert`/`confirm`/`prompt` in Exit or ER dashboards. Live visual/responsive/dark-theme matrix **NOT_RUN** in browser this audit. Known P2: browser Back vs in-UI Back.

---

## 7. Exit type → Employee Master mapping (code)

| Exit type | EM status | Verdict |
|---|---|---|
| resignation | resigned | supported |
| termination | terminated | supported |
| management_separation | terminated | supported |
| retirement | retired | supported |
| contract_completion | contract_completed | supported |
| internship_completion | internship_completed | supported |
| mutual_separation | mutually_separated | supported |
| absconding | separated_absconding | supported |
| death_in_service | deceased | supported |
| redundancy | terminated | supported |
| administrative_correction | inactive | supported (case `separation_outcome` may differ as `separated`) |

---

## 8. Browser / NOT_RUN

**Browser coverage:** Code-path and schema inspection only. No authenticated browser click-through of Cases register, retention end-to-end, or ER create (HR Cases count = 0; avoiding synthetic create per audit preference).

**NOT_RUN:**
- Live browser Cases → Case → Back click-through (code PASS; UI not re-clicked)
- Full resignation create E2E (real case EXIT-650 already completed; not recreated)
- Retention accepted → My Exit withdraw live path (requires ER+Exit fixtures)
- ER investigation create / approval chain live path
- Visual dark-theme / horizontal-scroll matrix
- Cross-brand IDOR live HTTP matrix (resolver/scope reviewed in code)

---

## 9. Top issues to fix first (for development team)

1. **EXIT-ER-AUDIT-001** — Complete Exit compensating saga after cutoff/handoff  
2. **EXIT-ER-AUDIT-006** — Controlled vocab for ER decision/action codes (prevent referral/resolve dead ends)  
3. **EXIT-ER-AUDIT-003** — Server-enforce high-level-only Exit referral reason  

Then: workstream sync (002), Exit→ER re-open after cancel (004).

---

## 10. Recommended manual acceptance order (operators)

1. Exit Cases register open/back/open-another (confirm PASS live)  
2. Scenario A grievance (Request → ER → close)  
3. Exit → Open ER (subject optional) on a non-completed resignation fixture  
4. Retention considering / declined  
5. Retention accepted → My Exit withdraw → HR approve  
6. ER separation → Refer to Exit for subject B while Exit A untouched  
7. Complete Exit on a disposable fixture (watch for saga errors)

Do **not** use `EXIT-2026-000650` for mutation tests (already completed).

---

*End of read-only audit. No fixes applied.*
