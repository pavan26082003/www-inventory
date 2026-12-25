# HRMS Employee Relations — Simplification Audit

**Date:** 2026-08-28  
**Module key:** `hr_cases` (UI label: Employee Relations)

## Active routes (HRMS SPA hashes → same view)

| Hash route | View | Purpose |
| --- | --- | --- |
| `hr-cases-overview` | `app/Views/Hrms/pages/hr_cases/dashboard.php` | ER Overview |
| `hr-cases-cases` | same | ER Cases workbench |
| `hr-cases-my-actions` | same | My ER Actions (assigned work) |
| `hr-cases-settings` / `hr-cases-administration` | same | ER Settings (Configuration + Audit) |
| Legacy aliases | same | `hr-cases-investigations`, `hr-cases-decisions`, `hr-cases-inbox`, etc. → filtered Cases views |

**Controller:** `app/Controllers/HRMS/HRMSController.php` (page ACL)  
**View loader:** `app/Controllers/HRMS/HRMSBaseController.php` → `hr_cases/dashboard`

## API surface (unchanged contract)

**Controller:** `API/V1/HRMS/HrCases/HrCasesApiController.php`  
**Base:** `API/V1/HRMS/HrCases/HrCasesBaseApiController.php`

Key endpoints (`app/Config/HRMS_Routes.php`):

- `GET hrms/admin/hr-cases/dashboard` — overview KPIs + capabilities
- `GET hrms/admin/hr-cases/cases` — case lists (queue filters)
- `GET hrms/admin/hr-cases/cases/{id}` — case workspace
- `POST …/create`, `triage`, `assign`, `transition`
- Investigation: `participants/add`, `evidence/add`, `statements/*`, `contact-attempts/add`, `findings/record`
- Decision: `decisions/save`, `decisions/finalize`, `approvals/decide`
- Actions: `actions/add`, `actions/update`, `actions/warning/issue`, `actions/warning/acknowledge`, `actions/retention-decision`
- Referrals: `refer/pip`, `refer/exit`
- Admin: `types`, `audit`, `insights`, `capabilities`

## Services & models

| File | Role |
| --- | --- |
| `app/Models/HRMS/HrCases/HrCaseModel.php` | Lists, workspace, mutations |
| `app/Services/HRMS/HrCases/HrCaseStateMachineService.php` | Status transitions |
| `app/Services/HRMS/HrCases/HrCasePermissionResolver.php` | Permissions + scope modes |
| `app/Services/HRMS/HrCases/HrCaseReadinessService.php` | Resolve/close gates |
| `app/Services/HRMS/HrCases/HrCaseInvestigationService.php` | Evidence, statements, contacts |
| `app/Services/HRMS/HrCases/HrCaseDecisionService.php` | Findings, decisions, approvals |
| `app/Services/HRMS/HrCases/HrCaseReferralService.php` | PIP + Exit referrals |
| `app/Services/HRMS/HrCases/HrCaseAuditService.php` | Audit ledger |
| `app/Services/HRMS/HrCases/HrCaseVocabularyService.php` | Finding/decision/action vocab |

## Navigation (before simplification)

Primary sidebar (`app/Views/Hrms/index.php`):

1. ER Overview  
2. ER Cases  
3. Investigations *(separate)*  
4. Decisions & Actions *(separate)*  
5. My ER Actions  
6. ER Administration  

**Issue:** Investigations / Decisions duplicated the Cases workbench; extra nav increased page-hopping for single-owner HR workflow.

## Case workspace tabs (before)

| Tab | Contents |
| --- | --- |
| Summary | Identity, allegation (ACL), people, related links |
| Investigation | Evidence, statements, findings, contacts |
| Decision | Finding, decision, approvals, actions, readiness |
| Activity | Timeline |

**Target tabs:** Summary · Investigation · **Decision & Actions** · **Timeline**

## Permission model (unchanged)

Scope modes: `full`, `operations`, `investigator`, `approver`, `decision`, `manager`, `self`, `none`

Key permissions: `hr_cases.view`, `hr_cases.manage`, `hr_cases.triage`, `hr_cases.assign`, `hr_cases.investigate`, `hr_cases.evidence.manage`, `hr_cases.findings.manage`, `hr_cases.decide`, `hr_cases.approve`, `hr_cases.confidential.view`, `hr_cases.settings.manage`, `hr_cases.audit.view`, `hr_cases.exit_referral`, `hr_cases.pip_referral`

## Backend lifecycle (unchanged)

`draft → submitted → triage → assigned → investigation → awaiting_response → decision_pending → action_pending → resolved → closed` (+ `on_hold`, `cancelled`)

**UI lifecycle mapping (target):**

| UI stage | Backend statuses |
| --- | --- |
| Open Case | draft, submitted, triage, assigned |
| Investigation | investigation, awaiting_response |
| Decision | decision_pending |
| Actions | action_pending |
| Resolve | resolved, closed |

## Confidentiality (unchanged)

- List rows: safe metadata only (no allegation body in queues)
- Workspace fields redacted per `HrCasePermissionResolver` + case ACL
- Highly confidential hidden from non-`confidential.view` list scopes (except self/investigator assignment)

## Duplicated pages

- Single SPA view (`dashboard.php`) — duplication was **nav-level**, not separate PHP files
- Legacy hashes route into filtered Cases modes

## Warning / PIP / Exit

- Warning: `issueDisciplinaryWarning` + `acknowledgeDisciplinaryWarning` (employee-safe ack payload)
- PIP: `referPip` — coordination only
- Exit: `referExit` + Exit dashboard ER bridge (`employeeRelationsBridgeHtml`)

## Settings / admin support

- Case types via `GET types`
- Audit via `GET audit`
- No fake settings — configuration reflects active types + vocabularies

## Simplification blockers

**None.** All target UX can be achieved by nav + SPA refinements; backend contracts remain intact.
