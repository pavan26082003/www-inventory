# HR Cases / Employee Relations — UI Stabilization Report

**Date:** 2026-08-08  
**Prefix preserved:** `HRCASE-MANUAL-UAT-20260808-`  
**Cleanup executed:** NOT EXECUTED

---

## 1. Verdict

```text
MANUAL UAT UI READY
```

---

## 2. UI architecture before/after

### Before

- HRMS shell (header + sidebar) **plus** an inner module tab strip:
  `Overview | My Cases | Manager | Inbox | Investigations | Decisions | Insights | Settings | Audit`
- Same destinations already existed under **Employee Relations** in the left sidebar → duplicate navigation / mini-app feel
- Case list/dashboard API calls could recurse and return HTML → browser `alert("The server returned an invalid response.")` and permanent “Loading cases…”
- Overview reused the full queue panel (inbox-like), not an operational snapshot

### After

- Single shell: HRMS header + permission-aware Employee Relations sidebar + page content
- Inner module tabs removed
- Case workspace drawer still has case-level sections (Overview / People / Timeline / Evidence / …) — acceptable
- In-page toast helper (`data-hrc-toast`) with fallbacks to `HRMSApp.toast` / `HRMS_ADMIN.showToast` — **no** `window.alert`
- Overview is KPI + attention + recently updated (not a full inbox clone)
- Queue pages keep page-specific filters, empty/error/retry states, and human-readable labels

---

## 3. Page map

| Sidebar item | Route / hash | View | Purpose | Permissions (nav) |
|---|---|---|---|---|
| Overview | `#hr-cases-overview` | `app/Views/Hrms/pages/hr_cases/dashboard.php` | Operational snapshot / attention | `hr_cases.view` / manage / insights |
| My Cases | `#hr-cases-my` | same | Employee-safe personal cases | `hr_cases.self.view` / self.create / manage |
| Manager Concerns | `#hr-cases-manager` | same | Manager-scoped team concerns | `hr_cases.manager.view` / manager.create / manage |
| HR Case Inbox | `#hr-cases-inbox` | same | Submitted + triage intake | `hr_cases.triage` / assign / view / manage |
| Investigations | `#hr-cases-investigations` | same | Active investigation workload | investigate / evidence / findings / manage |
| Decisions & Actions | `#hr-cases-decisions` | same | Decision pending / actions | decide / approve / manage |
| Insights | `#hr-cases-insights` | same | Aggregates only | insights.view / manage |
| Settings | `#hr-cases-settings` | same | Case type config | settings.manage / manage |
| Audit Log | `#hr-cases-audit` | same | Admin event ledger | audit.view / manage |

**API surface (unchanged URLs):**  
`hrms/admin/hr-cases/{capabilities,dashboard,cases,types,insights,audit,...}` → `API/V1/HRMS/HrCases/HrCasesApiController.php`

---

## 4. Native dialog audit

Searched Employee Relations frontend (`app/Views/Hrms/pages/hr_cases/**`).

```text
alert before = 1
alert after = 0

confirm before = 0
confirm after = 0

prompt before = 0
prompt after = 0
```

Destructive / important actions continue to use the existing ERP action modal (`data-action-modal`) with Confirm/Cancel — not silent.

---

## 5. Broken API/request defects

### 5.1 Capability helper recursion (P1 — root cause of invalid JSON / stuck loading)

| Field | Detail |
|---|---|
| Page | All ER queues / overview / workspace |
| Request | `GET .../hr-cases/cases`, `.../dashboard`, `.../cases/{id}`, `.../capabilities` |
| HTTP status | Often 200 with HTML error body (fatal recursion) |
| Old response | HTML → frontend `SyntaxError` → alert: “The server returned an invalid response.” |
| Root cause | Public action `capabilities()` overrode protected helper `capabilities($scope)`, so `$this->capabilities($scope)` recursed |
| Fix | Renamed helper to `capabilityMap()`; all call sites updated |
| Browser retest | Alice My Cases empty state OK; HROps Inbox loads 2 cases; no permanent loading |

### 5.2 Restricted vs highly confidential list/access contract (P1)

| Field | Detail |
|---|---|
| Page | Inbox / Investigations / Overview KPIs |
| Request | Case list + `assertAccess` |
| Old behavior | Without `confidential.view`, **all** non-`standard` cases were hidden and workspace denied — emptying HR Ops inbox for default `restricted` cases |
| Root cause | List/`assertAccess` treated `restricted` the same as `highly_confidential` |
| Fix | Only `highly_confidential` requires `confidential.view` (or owner/investigator). Restricted remains operable for HR ops scopes. List/dashboard KPI filters updated accordingly |
| Browser retest | HROps Inbox shows ERC-2026-005151 + ERC-2026-005145; NormalHR still denied HC ERC-2026-005148 |

### 5.3 Queue filters unused (P2)

| Field | Detail |
|---|---|
| Page | Inbox / Investigations / Decisions / Overview |
| Request | `GET .../cases?queue=...` |
| Old | Frontend sent `queue` but model ignored it (investigations status group never applied) |
| Fix | Server-side `queue` = `inbox` / `investigations` / `decisions` / `attention` / `overdue`; investigator-without-triage focuses assigned workload |
| Retest | Investigator queue includes ERC-2026-005146; inbox totals correct |

---

## 6. Persona navigation matrix

Observed via browser (Alice, HROps) + read-only model access checks (remaining personas). No workflow progression.

| Persona | ER sidebar | Page load | Notes |
|---|---|---|---|
| Alice | My Cases only (+ Requests) | My Cases empty state | No Overview/Inbox/Settings/Audit; no alerts |
| Manager | Manager Concerns (+ create as granted) | Model list scoped | Subject cases excluded by server |
| SubjectManager | Manager Concerns | **Denied** ERC-2026-005145 | Hierarchy does not expose complaint against self |
| HROps | Overview, Inbox, Investigations, Decisions | Inbox **2 cases** | No Settings/Insights/Audit; labels humanized |
| Investigator | Overview + Investigations (+ decide as granted) | Can open ERC-2026-005146 | Assigned investigation visible |
| NormalHR | Ops pages without confidential | **Denied** ERC-2026-005148 | HC hidden from list/workspace |
| ConfidentialHR | Ops + confidential | **Open** ERC-2026-005148 | HC accessible |
| Approver1 | Overview + Decisions | **Open** ERC-2026-005149 | Approvals still all `pending` |
| HRAdmin | Broad ER incl. Insights/Settings/Audit | Caps include manage | — |
| NoAccess | Employee Relations **absent** | API denied | — |

---

## 7. Loading / empty / error states

- Loading: temporary spinner only, then SUCCESS / EMPTY / ERROR
- Empty copy is page-specific (e.g. My Cases → “No cases for you… Use Requests…”)
- Errors: in-page state + toast + **Retry** (`data-refresh`)
- Removed generic “invalid response” alert copy; contextual messages instead

---

## 8. Light/dark results

- Tokens use `--ems-*` / `--hrc-*` variables (no hardcoded purple/cream theme)
- HROps Inbox verified in dark, then toggled to light (`Switch to dark mode` control after toggle)
- Tables, chips, filters, panels remain readable in both modes

---

## 9. Console/network findings

- After capabilityMap fix: cases/dashboard/capabilities return JSON `success: true`
- No fetch storms observed on Inbox / My Cases
- Pagination `per_page` honored (server-side)
- Expected 403/deny paths remain for HC / subject-manager / NoAccess

---

## 10. Confidentiality retest

| Case | Actor | Result |
|---|---|---|
| ERC-2026-005148 (HC) | ConfidentialHR | Allowed |
| ERC-2026-005148 | NormalHR | Denied + absent from list |
| ERC-2026-005148 | Manager path | Not exposed via manager scope |
| ERC-2026-005145 | SubjectManager | Denied (subject of case) |
| ERC-2026-005146 | Investigator | Allowed / in investigations queue |

Backend redaction for self mode unchanged (allegation/findings hidden for employee-safe views).

---

## 11. Files changed

```text
API/V1/HRMS/HrCases/HrCasesBaseApiController.php
API/V1/HRMS/HrCases/HrCasesApiController.php
app/Models/HRMS/HrCases/HrCaseModel.php
app/Views/Hrms/pages/hr_cases/dashboard.php
docs/hr_cases/HR_CASES_UI_STABILIZATION_REPORT.md
```

---

## 12. Regression totals

```text
php tests/hr_cases/run_hr_cases_audit.php       → 6 PASS / 0 FAIL
php tests/hr_cases/run_hr_cases_security_uat.php → 9 PASS / 0 FAIL
php tests/hr_cases/run_hr_cases_uat.php         → 23 PASS / 0 FAIL
```

Manual fixture prefix cases were not consumed by these suites (separate `HRCASE-UAT-20260807-` prefix with suite cleanup).

---

## 13. Manual fixture integrity

Verified post-fixization (read-only):

| Case | Status | Notes |
|---|---|---|
| ERC-2026-005145 | triage | unchanged |
| ERC-2026-005146 | investigation | unchanged; no finding recorded |
| ERC-2026-005147 | investigation | unchanged |
| ERC-2026-005148 | assigned | highly_confidential unchanged |
| ERC-2026-005149 | decision_pending | approvals L1/L2/L3 all `pending` |
| ERC-2026-005150 | investigation | unchanged |
| ERC-2026-005151 | submitted | unchanged |

From setup state guide:

- Alice grievance request = absent (not created)
- Alice resignation request = absent (not created)
- Alice Exit = absent
- Bob termination Exit = absent

---

## 14. Cleanup status

```text
NOT EXECUTED
```

`php tests/hr_cases/cleanup_hr_cases_manual_uat.php` was **not** run.
