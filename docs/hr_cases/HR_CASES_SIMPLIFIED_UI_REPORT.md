# HR Cases — Simplified UI Report

**Date:** 2026-08-08  
**Prefix preserved:** `HRCASE-MANUAL-UAT-20260808-`

---

## A. Verdict

```text
SIMPLIFIED UI READY FOR MANUAL UAT
```

---

## B. Before vs After

```text
9 Employee Relations sidebar items
→
5 Employee Relations functional areas
```

| Before | After |
| --- | --- |
| Overview | Overview |
| Insights | Overview (Case patterns) |
| My Cases | Cases |
| Manager Concerns | Cases |
| HR Case Inbox | Cases |
| Investigations | Investigations |
| Decisions & Actions | Decisions & Actions |
| Settings | Administration |
| Audit Log | Administration |

No inner module tab strip was reintroduced. Case workspace tabs remain case-scoped only.

---

## C. Actual navigation matrix

| Persona | Sidebar |
| --- | --- |
| Alice (no self-visible case) | Employee Relations **hidden**; Requests visible |
| Bob | Cases only when a self-visible case exists |
| Manager / SubjectManager | Cases |
| HROps | Overview · Cases · Investigations · Decisions & Actions |
| Investigator | Cases · Investigations · Decisions & Actions |
| NormalHR / ConfidentialHR | Overview · Cases · Investigations · Decisions & Actions |
| Approver1/2/3 | Cases · Decisions & Actions |
| HRAdmin | All five including Administration |
| NoAccess | Employee Relations absent |

Browser confirmation (HROps after full reload): Overview / Cases / Investigations / Decisions & Actions — no Administration.

---

## D. Combined Cases behavior

| Role | Behavior |
| --- | --- |
| Employee (self) | Cases = My Cases; status/type filters only; no intake/all-org modes |
| Manager | Cases = manager-scoped concerns; subject-of-case never listed |
| HR Ops | Modes: **Needs Intake** · **My Work** · **All Permitted** |
| Investigator | Cases available via `hr_cases.view`; Investigations remains primary operational queue |

Server-side filters/pagination/authorization preserved. Legacy hashes `#hr-cases-my|manager|inbox` map into Cases modes.

---

## E. Overview

- Single page heading: **Overview** + short description (no nested “Insights → Insights”)
- KPIs: Open / Untriaged / Overdue / Critical / Awaiting / Decision pending
- Needs attention + Recently updated
- **Case patterns** (former Insights): by type / status / severity
- Insights API remains; Overview callers with triage/view/manage may load aggregates
- Highly confidential rows excluded from aggregates when actor lacks `confidential.view`

---

## F. Decisions & Actions

- Remains its own sidebar page
- Case workspace **Decision** tab groups: Finding · Recommendation · Approval · Final decision & actions
- Approvals stay sequential; no new top-level Approvals page

---

## G. Administration

- Single sidebar item with internal tabs: **Configuration** | **Audit**
- Configuration = case types / settings surface
- Audit = administrative ledger (distinct from case Activity timeline)

---

## H. Case workspace simplification

```text
Summary | Investigation | Decision | Activity
```

| Tab | Contents |
| --- | --- |
| Summary | Identity, people, allegation (as permitted), related links |
| Investigation | Evidence, statements, findings, contact attempts |
| Decision | Finding, recommendation, approval levels, actions |
| Activity | Chronological events |

Employee/manager-safe roles hide Investigation/Decision tabs when not authorized.

---

## I. Native dialog audit

```text
alert before = 0 (already cleaned in prior stabilization)
alert after = 0

confirm before = 0
confirm after = 0

prompt before = 0
prompt after = 0
```

---

## J. Browser console/network

- HROps Overview and Cases loaded without permanent spinners
- Cases modes request scoped lists (`queue=inbox` for Needs Intake)
- Legacy `#hr-cases-inbox` still resolves via alias mapping
- No native alerts observed

---

## K. Light/dark

- Page continues to use `--ems-*` / `--hrc-*` tokens
- HROps Cases verified in light theme after theme toggle
- Mode tabs / chips / tables use theme variables

---

## L. Files changed

```text
app/Views/Hrms/index.php
app/Views/Hrms/pages/index.php
app/Views/Hrms/pages/hr_cases/dashboard.php
app/Controllers/HRMS/HRMSController.php
app/Controllers/HRMS/HRMSBaseController.php
API/V1/HRMS/HrCases/HrCasesApiController.php
app/Models/HRMS/HrCases/HrCaseModel.php
writable/hr-cases-manual-uat/MANUAL_UAT_NAVIGATION.md
writable/hr-cases-manual-uat/MANUAL_UAT_START_HERE.md
docs/hr_cases/HR_CASES_SIMPLIFIED_UI_REPORT.md
```

---

## M. Manual fixture integrity

| Case | Status preserved |
| --- | --- |
| ERC-2026-005145 | triage |
| ERC-2026-005146 | investigation |
| ERC-2026-005147 | investigation |
| ERC-2026-005148 | assigned (highly_confidential) |
| ERC-2026-005149 | decision_pending |
| ERC-2026-005150 | investigation |
| ERC-2026-005151 | submitted |

Alice grievance / resignation / Exit remain absent (not created). No workflow progression performed.

---

## N. Regression totals

```text
run_hr_cases_audit.php         → 6 PASS / 0 FAIL
run_hr_cases_security_uat.php  → 9 PASS / 0 FAIL
run_hr_cases_uat.php           → 23 PASS / 0 FAIL
```

---

## O. Cleanup

```text
CLEANUP NOT EXECUTED
```
