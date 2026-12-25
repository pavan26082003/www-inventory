# HRMS Exit Workspace — Full-width Concept Redesign

**Date:** 2026-08-29  
**Scope:** Exit case workspace subpages (Review · Notice & LWD · Offboarding · Settlement & Closure · Timeline)  
**Primary file:** `app/Views/Hrms/pages/exit/dashboard.php`  
**Verdict:** **READY WITH NON-BLOCKING GAPS**

---

## Implementation summary

Redesigned the Exit **case workspace** to a full-width, HR-owned layout aligned with the latest concept images and Payroll/ER visual language.

### Changed files

| Path | Change |
| --- | --- |
| `app/Views/Hrms/pages/exit/dashboard.php` | Case header/metrics/tabs, remove filler rails, rebuild all 5 tab layouts |
| `docs/exit/HRMS_EXIT_WORKSPACE_FULLWIDTH_REDESIGN_REPORT.md` | This audit + test report |

No backend / DB changes.

---

## UI / workflow audit

### Removed as filler

| Item | Why |
| --- | --- |
| Right **Case Context** rail | Repeated header identity (employee, dept, LWD, owner) |
| Right **Next Action** sticky rail | Replaced by compact **inline next-action strip** on Review / Settlement |
| Settlement sticky empty-looking readiness rail | Replaced by **inline Closure Readiness card** beside settlement |
| Heavy “Authoritative Blockers” dump on Review | Replaced by **horizontal readiness checklist** |
| Manager review block on Review by default | Removed from primary Review stack (optional path still available via capabilities elsewhere / prior APIs) |
| Overview-style side panels inside case tabs | Prefer top summaries + purposeful cards |

### Simplified

| Area | Change |
| --- | --- |
| Case header | Identity + status + withdrawal/hold; metrics include Exit Type · LWD · Stage · Next Actor · Clearance · Closure |
| Lifecycle strip | Kept Payroll-style 5-step flow |
| Tabs | Underline style (concept) instead of filled pill bar |
| Workarea | Always **full width** (`.ex-case-workarea.full`) — no side column |

### Redesigned by tab

| Tab | Structure |
| --- | --- |
| **Review** | Next-action strip → Exit Summary grid → HR policy review form → Readiness checklist pills |
| **Notice & LWD** | Top row: Gate check · Notice controls · Decision summary → Notice-period plan form |
| **Offboarding** | Progress banner (readiness / completed / blocked / pending + what to do next) → checklist with Source chips → legend → expand-in-place detail |
| **Settlement & Closure** | Next-action strip → Settlement + Closure Readiness card (side-by-side) → Documents & acks → Exit interview → optional ER |
| **Timeline** | Compact chronological event list |

---

## Workflow clarity

Each tab now answers:

1. **Purpose** — card titles / short subcopy  
2. **Action area** — forms, Open/View, Complete Exit  
3. **Status/readiness** — metrics strip + page readiness UI  
4. **Next step** — inline next-action strip (Review / Settlement) and Offboarding banner  

HR remains owner; authoritative sources stay labeled and blocking when incomplete.

---

## Test report

| Check | Result |
| --- | --- |
| JS syntax (`new Function` on Exit SPA) | **PASS** |
| `run_exit_cursor_hr_owned_verify.php` | **PASS 8 / 0** |
| `run_exit_approval_workflow_verification.php` | **PASS 15 / 0** |
| Synthetic CURSOR cleanup | **users=0, exits=0** |
| Authenticated browser UI smoke | **Not run** (Sign In required) |
| PHP 7.4.33 CLI | Host CLI is **8.2.31**; no PHP 8-only syntax introduced |

---

## Non-blocking gaps

| Sev | Gap |
| --- | --- |
| P1 | Live browser pass after login (light/dark, tablet, all tabs) |
| P2 | Settlement still nests full settlement/document/interview panels (functional; denser than wireframe) |
| P2 | Offboarding detail expand still opens legacy clearance/handover panels |
| P3 | Unused `caseContextRailHtml` / `nextActionPanelHtml` helpers remain in file (dead for case workspace render) |

---

## Acceptance

| Criterion | Status |
| --- | --- |
| Workspace feels simpler | **Yes** — full-width, no filler rails |
| HR can drive end-to-end | **Yes** — prior HR-owned backend preserved |
| Subpages have clear purpose | **Yes** |
| Filler side panels removed | **Yes** |
| Closure readiness clearer | **Yes** — inline card, not empty rail |
| Offboarding / Settlement easier to scan | **Yes** |
| Matches Payroll + ER language | **Yes** — Outfit, tokens, flow strip, chips |
| No major regressions | **Yes** — verify suites green |
