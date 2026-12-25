# HRMS Employee Relations — Payroll UI Alignment Report

**Date:** 2026-08-29  
**Module:** Employee Relations (`hr_cases`)  
**Scope:** Visual/UX consistency with Payroll only — no workflow redesign, no backend rebuild, no Payroll edits  
**Verdict:** **ALIGNED (non-blocking polish gaps remain)**

---

## Summary

Employee Relations now reuses the same compact enterprise visual language as Payroll Process / Overview: shared `--ems-*` surfaces, Outfit typography, header-card hierarchy, KPI cards, stage strip, filled active tabs, primary/secondary buttons, and restrained semantic chips. The HR-owned workflow (Review → Finding → Decision → Actions & Closure → Done) is unchanged.

---

## UI files changed

| Path | Change |
| --- | --- |
| `app/Views/Hrms/pages/hr_cases/dashboard.php` | Full ER SPA CSS + presentation JS refined to Payroll patterns (Overview, Cases, Workspace, modals). Default header subtitle updated. Stage chips de-colored. Context-rail fluff removed. |

**Not modified (by design):**

- Payroll views (`app/Views/Hrms/pages/payroll/*`)
- ER services / models / API / routes / DB schema

---

## Payroll patterns reused

Primary reference: `app/Views/Hrms/pages/payroll/process-payroll.php` (also Overview header/KPI language).

| Pattern | Payroll source | Applied in ER |
| --- | --- | --- |
| Page canvas | `--ems-*` bg/surface/border, Outfit, `overflow-x:hidden` | `.er-simple` / panels |
| Header card | Uppercase eyebrow + title + subtitle + controls | Overview / Cases hero |
| Stage strip | Numbered compact steps; done / active / upcoming | `.er-flow` / `.er-flow-step` |
| KPI cards | Equal height, small label, strong value, icon tile | Overview metrics row |
| Tabs | Compact row; active = primary fill | Review / Decision / Actions / Timeline |
| Buttons | Dark primary, bordered secondary, danger only when destructive | `.er-btn` hierarchy |
| Inputs | Shared height / radius (~6px) / focus | Filters + Decision / Statement forms |
| Cards/panels | 8px radius, 1px border, light hierarchy | Panels, preview, readiness |
| Chips | ~5px radius; semantic only | Status / severity / confidentiality |
| Case-open header | Avoid redundant page chrome | `.er-case-open > .er-head { display:none }` |

---

## ER Overview

- Stacked Payroll-style header: `EMPLOYEE RELATIONS` eyebrow, title, subtitle *Manage HR-owned employee relations cases from review through closure.*, Refresh + New ER Case.
- KPI row: Open Cases | Needs Attention | HR Review | Decision Pending | Actions Open | On Hold — compact Payroll card treatment.
- Needs Attention + Recent Cases panels use Payroll list-row density (no decorative charts).

---

## ER Cases

- Same header language for triage workspace.
- Stage filter chips + search + severity filter aligned to Payroll control density.
- Queue + selected preview: compact rows (case ID, subject, type, stage, due, next action); preview shows identity/meta/next action + Open Case without confidential narrative.

---

## Case Workspace

- Compact case header: Back → case ID · title → employee · type · severity; stage chip + Hold/Resume.
- Progress strip: **1 HR Review** / **2 Decision** / **3 Actions** / **4 Done** with descriptions; done = green check text; active = soft primary emphasis; no rainbow stage blocks.
- Tabs styled like Payroll internal tabs (primary fill when active).
- Right rail: Case Context + Next Action only (philosophical “single-owner workspace…” copy removed).

---

## Statements / Add Statement

- Statements modal: header with **+ Add Statement** + close; compact rows (participant, role, status, method, recorded by/date, View/Edit).
- Add Statement form: Payroll-like selects/textarea; HR-on-behalf outcomes (Recorded by HR, etc.); not oversized.

---

## Decision

- Finding gated distinctly from Decision (“Record the finding first…” when missing).
- When available: finding summary → Decision type → Decision summary → optional Justification → **Confirm HR Decision**.
- Labels/control heights/focus match Payroll form panels; no fake multi-approver chrome.

---

## Actions & Closure

- Compact required-actions list (status + Issue Warning / Cancel controls as applicable).
- Closure Readiness checklist (Finding / Decision / Required actions / Referrals) without colorful decoration.
- Resolve & Close remains behind readiness gates.

---

## Modals

Audited overlays (Statements, Add Statement, Participants, Evidence, Contact Attempts, Notes, Finding, Warning/Action paths) share compact header, close control, predictable footer, and Payroll-like controls. Nested leftover backdrop cleared during browser pass when Cancel left residual state in one interaction.

---

## Light / Dark verification

| Mode | Result |
| --- | --- |
| Dark | Surfaces, borders, muted text, active tabs (light fill), stage strip, modals OK vs Payroll dark language |
| Light | White cards, navy primary buttons/tabs, KPI icons, stage strip OK vs Process Payroll light |

No pure hardcoded black/white overrides introduced where `--ems-*` tokens apply.

---

## Responsive verification

| Width | Result |
| --- | --- |
| Wide desktop (~1920) | No page horizontal overflow |
| Narrow / tablet (~820) | Shell collapses to hamburger; KPIs stack; stage strip adapts (vertical when needed); no page horizontal overflow on Overview or open Case Workspace |

Right rail stacks under main content via existing grid breakpoints.

---

## Functional regression

Confirmed via fixture HR login (`CODEX-ER-BROWSER-20260829-080953-dbf2e4-*`, cases **5594** review / **5595** actions):

- Overview / Cases / Workspace load
- Review rows + Statements modal + Add Statement form
- Decision gate (finding-first) on review case
- Actions & Closure + Closure Readiness on actions case
- Timeline
- Hold control present
- HR-owned flow not reintroduced with employee/manager/investigator blocking gates

Static checks:

- `php -l app/Views/Hrms/pages/hr_cases/dashboard.php` → OK  
- Embedded JS `new Function` syntax → `JS_OK`

---

## DB changes

**None.** UI-only. Browser fixture cleaned after verification:

```text
php tests/hr_cases/run_hr_cases_browser_fixture.php cleanup
→ CLEANUP_REMAINING all 0, BASELINE_RESTORED YES, STATE_FILE_REMOVED YES
Cases removed: 5594, 5595
```

---

## Remaining UI gaps

| Priority | Gap |
| --- | --- |
| **P1** | Light-mode active tab fill is navy (Payroll Process) while ER dark-mode active tab is inverted white fill — intentional for contrast, but worth a shared token if Payroll dark tabs differ slightly. |
| **P2** | Stage strip at ~820px becomes vertical; readable but denser than Payroll’s still-horizontal strip at the same width. |
| **P2** | Confirmed Decision banner uses success-tint surface; acceptable semantically, slightly stronger than Payroll readiness notes. |
| **P3** | Case queue selected-row / preview meta grid could still tighten vertically by ~4–8px for perfect Payroll density. |
| **P3** | Long synthetic titles wrap heavily in narrow widths (fixture artifact; real titles shorter). |
| **P3** | Accessibility tree still exposes hidden Overview/Cases page title when case-open (visually hidden via CSS). |

**P0:** None observed for this alignment pass.

---

## Final target check

| Criterion | Status |
| --- | --- |
| Same canvas / density / typography as Payroll | Met |
| Same control / card / stage / tab / modal language | Met |
| Same light/dark behavior | Met |
| ER business workflow & terminology preserved | Met |
| No Payroll source edits | Met |
| No DB / backend redesign | Met |

Switching between **Payroll → Employee Relations** should now read as one HRMS product with different domain content, not a separately designed SaaS module.
