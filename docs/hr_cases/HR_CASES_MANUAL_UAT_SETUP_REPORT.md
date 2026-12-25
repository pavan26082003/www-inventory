# HR Cases Manual UAT — Setup Report

**Date:** 2026-08-08  
**Prefix:** `HRCASE-MANUAL-UAT-20260808-`  
**Setup script:** `tests/hr_cases/setup_hr_cases_manual_uat.php`  
**State:** `writable/hr-cases-manual-uat/state.json`

---

## Final status

```text
MANUAL UAT DATA READY — DO NOT CLEAN UP
```

---

## Personas created

17 identities (13 login-enabled + 4 subject-only). Shared password documented in access guide only (local test).

| Persona | Display | HRMS ID | Factor ID | Role intent |
| ------- | ------- | ------- | --------- | ----------- |
| Alice | HRCASE-MANUAL-UAT-20260808-Alice | 1174 | 9271 | Employee / complainant |
| Bob | …Bob | 1175 | 9272 | Subject |
| Manager | …Manager | 1176 | 9273 | Reporting manager (Alice/Bob) |
| SubjectManager | …SubjectManager | 1177 | 9274 | Manager-as-subject |
| HROps | …HROps | 1178 | 9275 | Intake / triage / ops (no HC) |
| Investigator | …Investigator | 1179 | 9276 | Investigation |
| NormalHR | …NormalHR | 1180 | 9277 | Ops without confidential.view |
| ConfidentialHR | …ConfidentialHR | 1181 | 9278 | HC access |
| Approver1–3 | …Approver1/2/3 | 1182–1184 | 9279–9281 | Sequential approval |
| HRAdmin | …HRAdmin | 1185 | 9282 | Admin / settings / audit |
| NoAccess | …NoAccess | 1186 | 9283 | No HR Case perms |
| AbscondingEmployee | …AbscondingEmployee | 1187 | — | Absconding subject (no login) |
| MultiSubjectA/B | … | 1188–1189 | — | Optional multi-subject demo |
| HCSubject | …HCSubject | 1190 | — | HC case subject (no login) |

**Org:** Temporary department `HRCASE-MANUAL-UAT-20260808-Test Department` (id 73). Manager = Manager; Alice & Bob assigned. **No real department manager overrides.**

---

## Cases prepared

| # | State | Case number | Status |
| - | ----- | ----------- | ------ |
| 1 | READY_FOR_EMPLOYEE_INTAKE | — | Not created (Alice Requests grievance) |
| 2 | READY_FOR_DUAL_INTAKE | — | Not created (Alice resignation + Bob ER) |
| 3 | READY_FOR_TRIAGE | ERC-2026-005145 | triage — manager_conduct |
| 4 | READY_FOR_FINDING | ERC-2026-005146 | investigation — misconduct (Bob); evidence + statement; **no finding/Exit** |
| 5 | READY_FOR_CONTACT_ATTEMPTS | ERC-2026-005147 | investigation — absconding; **1 contact attempt**; **no Exit** |
| 6 | READY_FOR_CONFIDENTIALITY_TEST | ERC-2026-005148 | assigned/triage path — harassment **highly_confidential** |
| 7 | READY_FOR_APPROVAL_LEVEL_1 | ERC-2026-005149 | decision_pending — **3 pending approvals** |
| 8 | READY_FOR_FINDING | ERC-2026-005150 | investigation — policy_violation |
| 9 optional | KNOWN_LIMITATION_DEMO | ERC-2026-005151 | submitted — MultiSubject A+B |

---

## Initial workflow state

- Alice Exit count = **0** → My Exit **hidden**
- Bob / AbscondingEmployee prefix Exits = **0**
- Case 7 approvals = Level 1/2/3 all **pending**
- NoAccess has **0** `hr_cases.*` permissions
- NormalHR / HROps lack `hr_cases.confidential.view`
- SubjectManager **denied** on Case 3 via `assertAccess` (manager-as-subject)

---

## Navigation

Active shell: **`app/Views/Hrms/index.php`** (not `pages/index.php`).

During setup validation, Employee Relations was missing from the live shell even though it existed under `pages/index.php`. **Nav was added to the active shell** so Manual UAT can open ER routes. Observed after fix:

- Alice: Employee Relations → My Cases; Requests; My Exit hidden  
- Manager: Manager Concerns  
- HROps / Investigator / ConfidentialHR / Approvers: Overview / Inbox / Investigations / Decisions as permitted  
- HRAdmin: full ER including Settings  
- NoAccess: Employee Relations **absent**

---

## My Exit initial state

```text
Alice Exit case = none
Alice My Exit nav = hidden
```

---

## Data safety

```text
Real employee modifications = 0
Real HR Case modifications = 0
Real Exit modifications = 0
Real Request modifications = 0
Real department manager overrides = 0
```

Temporary department + temporary users/grants/cases only. Emails use `@example.test`.

---

## Cleanup utility

```text
tests/hr_cases/cleanup_hr_cases_manual_uat.php
```

Preview: `php tests/hr_cases/cleanup_hr_cases_manual_uat.php --preview`

```text
CLEANUP SCRIPT CREATED
CLEANUP SCRIPT NOT EXECUTED
```

---

## External dependencies

- PIP module: unavailable (`coordination_pending` if referred during manual test)
- Outbound notification adapter: leave truthful / non-delivered

---

## Guides

| Guide | Path |
| ----- | ---- |
| Start here | `writable/hr-cases-manual-uat/MANUAL_UAT_START_HERE.md` |
| Access | `writable/hr-cases-manual-uat/MANUAL_UAT_ACCESS.md` |
| Cases | `writable/hr-cases-manual-uat/MANUAL_UAT_CASES.md` |
| Navigation | `writable/hr-cases-manual-uat/MANUAL_UAT_NAVIGATION.md` |

---

**STOP.** Dataset left in place for human manual testing. Run cleanup only after you explicitly confirm testing is complete.
