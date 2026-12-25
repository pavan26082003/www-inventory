# HR Cases / Employee Relations — Current Workflow & Manual Test Guide

**Investigation date:** 2026-08-13  
**Scope:** Read-only mapping of live code + schema at `C:\Program Files\Ampps\www`  
**Source changes:** NONE  
**Database changes:** NONE  

---

## 1. Executive summary

Employee Relations is a governed **HR Cases** module. Intended intake is **Requests → Take into Employee Relations → HR Case**. HR then triages, investigates, records findings, decides (with severity-based approvals), runs corrective actions, optionally refers to **Exit** or **PIP stub**, then resolves and closes.

All major UI routes share **one SPA workspace**: `app/Views/Hrms/pages/hr_cases/dashboard.php`. Sidebar “My Cases / Manager / Inbox / Insights / Settings / Audit” legacy hashes alias into that same workspace.

**Live brand currently has 0 HR Cases** (empty operational data). Types, SLA rules, and permissions schema are seeded.

---

## 2. Current architecture

```text
Requests (intake)
  types: hr_case_request | grievance_request | complaint_request
    ↓  HR: "Take into Employee Relations"
HrCaseRequestIntakeService.convertRequestToHrCase()
    ↓  creates hrms_hr_cases (status=submitted) + durable links
Employee Relations / HR Case (authoritative)
    ↓ triage → assign → investigation ↔ awaiting_response
    ↓ finding → recommendation → approvals → finalize → actions
    ↓ optional referrals:
         ├── Exit Management (real Exit case for primary subject)
         └── PIP (coordination_pending stub link only)
    ↓ resolve → close
```

| Layer | Location |
|---|---|
| UI SPA | `app/Views/Hrms/pages/hr_cases/dashboard.php` |
| Shell nav | `app/Views/Hrms/index.php` (Employee Relations) |
| Page ACLs | `app/Controllers/Hrms/HRMSController.php` |
| Page→view map | `HRMSBaseController` → all `hr-cases-*` → `hr_cases/dashboard` |
| API | `API/V1/HRMS/HrCases/HrCasesApiController.php` |
| Model | `app/Models/HRMS/HrCases/HrCaseModel.php` |
| State machine | `HrCaseStateMachineService` |
| Permissions | `HrCasePermissionResolver` |
| Intake | `HrCaseRequestIntakeService` + Requests `convertToHrCase` |
| Investigation | `HrCaseInvestigationService` |
| Decisions | `HrCaseDecisionService` |
| Referrals | `HrCaseReferralService` |
| Readiness | `HrCaseReadinessService` |
| SLA | `HrCaseEscalationService` + `hrms_hr_case_sla_rules` |
| Notifications | `HrCaseNotificationService` → `hrms_hr_case_notifications` |
| Audit | `HrCaseAuditService` → `hrms_hr_case_events` |

Parallel creation paths also exist:

- HR Ops can **Create case** directly in Employee Relations (bypasses Request).
- Exit can open a parallel ER case (`createHrCaseFromExit` / `createFromExit`) without stopping Exit.

---

## 3. Actual page / route map

### Sidebar (current)

Parent: **Employee Relations**

| Sidebar label | Hash / route | View | Purpose | Typical roles |
|---|---|---|---|---|
| Overview | `#hr-cases-overview` | `hr_cases/dashboard` | KPIs / attention / trends | HR Ops / Admin / Insights |
| Cases | `#hr-cases-cases` | same | Scoped case list + create + workspace drawer | Employee / Manager / HR |
| Investigations | `#hr-cases-investigations` | same | Queue filter: assigned / investigation / awaiting_response | Investigator / HR |
| Decisions & Actions | `#hr-cases-decisions` | same | Queue filter: decision_pending / action_pending | Decider / Approver / HR |
| Administration | `#hr-cases-administration` | same | Configuration + audit tabs | Settings / Audit / Admin |

**Important:** Older routes still resolve, but they are **aliases**, not separate pages:

| Legacy hash | Resolves to |
|---|---|
| `#hr-cases-my` | Cases mode `self` |
| `#hr-cases-manager` | Cases mode `manager_concerns` |
| `#hr-cases-inbox` | Cases mode `intake` |
| `#hr-cases-insights` | Overview focus `trends` |
| `#hr-cases-settings` | Administration → configuration |
| `#hr-cases-audit` | Administration → audit |

Shell page URL pattern: `/index.php/hrms/admin/page/{route}`

### Primary APIs

| Method | Path | Role |
|---|---|---|
| GET | `hrms/admin/hr-cases/dashboard` | KPI bootstrap |
| GET | `hrms/admin/hr-cases/cases` | List |
| GET | `hrms/admin/hr-cases/cases/{id}` | Workspace |
| GET | `hrms/admin/hr-cases/people` | Employee Master people search |
| GET | `hrms/admin/hr-cases/types` | Case types |
| GET | `hrms/admin/hr-cases/capabilities` | Capability flags |
| GET | `hrms/admin/hr-cases/insights` | Insights |
| GET | `hrms/admin/hr-cases/audit` | Brand audit |
| POST | `.../cases/create`, `triage`, `assign`, `transition`, participants, evidence, statements, findings, decisions, approvals, actions, contact-attempts, refer/pip, refer/exit, escalations/evaluate | Mutations |
| POST | `hrms/admin/requests/convert-to-hr-case` | Request → Case |

Self-only employees: Employee Relations nav is **hidden until** an employee-visible case exists (reporter/affected, not cancelled). Intake for employees is via **Requests**.

---

## 4. Role matrix (actual)

Permission intents are explicit (`hr_cases.*`). Scope mode is separate from capability (`HrCasePermissionResolver::scopeMode`).

| Capability | Employee | Manager | Subject Manager | Investigator | HR Ops (triage/assign) | Decider | Approver | Confidential HR | HR Admin (`manage`/`*`) | NoAccess |
|---|---|---|---|---|---|---|---|---|---|---|
| Pages visible | Cases (after case exists) / via Requests | Cases | Cases (denied if subject) | Investigations / Cases | Overview / Cases / Inbox alias | Decisions | Decisions | + confidential cases | All | None |
| List scope | self | manager (own concerns / explicit manager participant only) | blocked if subject | assigned owner/investigator only | operations (brand, highly_conf needs confidential.view) | owned cases | approval-assigned cases | operations/full + confidential | full | none |
| Create via Requests | Yes (intake types) | Yes | Yes | — | Review/convert | — | — | — | Yes | No |
| Direct Create case UI | Usually no | if `manager.create` | — | — | if triage/manage | — | — | — | Yes | No |
| Triage / assign | No | No | No | No | Yes | No | No | Yes if permitted | Yes | No |
| Investigate / evidence / findings | No (except submit own statement) | No | No | Yes (assigned) | Often yes | Limited | No | Yes | Yes | No |
| Decide / finalize / actions | No | No | No | No unless also decide | Sometimes | Yes | No | Yes | Yes | No |
| Approve | No | No | No | No | No | No | Yes | Yes | Yes | No |
| Confidential view | No | No (allegation often redacted) | N/A | Assigned grant | Needs `confidential.view` for highly_confidential | Needs flag | Needs flag | Yes | Yes (`manage`) | No |
| Exit / PIP referral | No | No | No | No | if referral perms | if perms | No | if perms | Yes | No |
| Settings / Audit | No | No | No | No | Audit if permitted | No | No | Audit | Yes | No |

**Manager hierarchy note (critical):** Manager scope does **not** open all direct-report ER cases. Visibility is:

1. Cases the manager **personally reported**, or  
2. Cases where HR added them as participant role `manager`.

Managers who are the **subject** are denied list/open through manager scope.

---

## 5. State machine (authoritative)

Source: `HrCaseStateMachineService::transitionMap()`.

### Statuses

`draft`, `submitted`, `triage`, `assigned`, `investigation`, `awaiting_response`, `decision_pending`, `action_pending`, `resolved`, `closed`, `cancelled`, `on_hold`

### Transitions

```text
draft            → submitted, cancelled
submitted        → triage, on_hold, cancelled
triage           → assigned, investigation, on_hold, cancelled
assigned         → investigation, awaiting_response, on_hold, cancelled
investigation    → awaiting_response, decision_pending, on_hold, cancelled
awaiting_response→ investigation, decision_pending, on_hold, cancelled
decision_pending → action_pending, resolved, on_hold, cancelled
action_pending   → resolved, investigation, on_hold, cancelled
resolved         → closed, investigation, on_hold
closed / cancelled → (terminal)
on_hold          → resume to stored prior_status (or cancelled)
```

### Governance extras

- Optimistic locking via `expected_version`.
- Duplicate same-status transition rejected.
- `on_hold` / `cancelled` require reason.
- `resolved` / `closed` also require `HrCaseReadinessService` readiness.
- Next-action strings are stored on the case (`next_action`).

### Who typically advances

| From → To | Typical actor / action |
|---|---|
| Request → submitted case | HR convert |
| submitted → triage | Triage save |
| triage → assigned | Assign investigator/owner |
| assigned → investigation | Transition “Start investigation” |
| investigation ↔ awaiting_response | Transition / statement request workflow |
| → decision_pending | Save recommendation (auto when from investigation/awaiting_response) |
| decision_pending → action_pending | Finalize decision (after approvals) |
| action_pending → resolved | Resolve (readiness) |
| resolved → closed | Close (readiness) |

UI deliberately **hides generic transition** on `decision_pending` / `action_pending` / `resolved` so those stages use dedicated buttons.

---

## 6. Case types (seeded active)

All use the **same state machine**. Differences are defaults + initiation flags + referral flags.

| type_key | Label | Default confidentiality | Default severity | Employee initiate | Manager initiate | PIP / Exit referral allowed |
|---|---|---|---|---|---|---|
| grievance | Grievance | restricted | medium | Y | Y | Y / Y |
| workplace_conflict | Workplace Conflict | restricted | medium | Y | Y | Y / Y |
| bullying | Bullying | restricted | high | Y | Y | Y / Y |
| harassment | Harassment | highly_confidential | critical | Y | N | Y / Y |
| misconduct | Misconduct | restricted | high | N | Y | Y / Y |
| disciplinary | Disciplinary | restricted | high | N | Y | Y / Y |
| policy_violation | Policy Violation | restricted | medium | N | Y | Y / Y |
| manager_conduct | Manager Conduct | highly_confidential | high | Y | N | Y / Y |
| employee_conduct | Employee Conduct | restricted | medium | N | Y | Y / Y |
| absconding_investigation | Absconding Investigation | restricted | high | N | Y | Y / Y |
| attendance_behaviour | Attendance / Behaviour Concern | standard | low | N | Y | Y / Y |
| retaliation | Retaliation Concern | highly_confidential | critical | Y | N | Y / Y |
| workplace_environment | Workplace Environment | restricted | medium | Y | Y | Y / Y |
| other_hr_concern | Other HR Concern | restricted | medium | Y | Y | Y / Y |

Request conversion defaults when payload omits type:

- `grievance_request` → `grievance`
- `complaint_request` → `misconduct`
- `hr_case_request` → `other_hr_concern`

---

## 7. Requests intake

### Request types (UI labels)

| request_type | UI label | Note |
|---|---|---|
| `hr_case_request` | Workplace / HR Concern | Raise workplace concern for HR Case intake |
| `grievance_request` | Grievance Request | Formal grievance |
| `complaint_request` | Complaint Request | Complaint intake |

### Who can create

Any user who can use Requests create for those types (employees/managers). ER concerns are routed only to **HR queue / specific HR** (not department manager routing).

### Fields (intake)

- Title / concern details (description)
- Optional **Person involved** (`subject_user_id`) via Employee Master selector
- Optional attachment/reference note
- Confidential routing target (HR / specific HR)
- Payload may carry `case_type_key`, `confidentiality`, `severity`, `primary_subject_user_id`, etc.

### Request statuses (enum)

`pending`, `under_intake_review`, `returned_for_information`, `converted_to_hr_case`, `converted_to_exit`, `approved`, `rejected`, `cancelled`

Open for conversion: `pending`, `under_intake_review`, `returned_for_information`.

### Convert action

- UI button: **Take into Employee Relations**
- Endpoint: `POST hrms/admin/requests/convert-to-hr-case`
- Service: `HrCaseRequestIntakeService::convertRequestToHrCase`
- Rules:
  - Converter cannot convert **own** request
  - Creates case `status=submitted`
  - Sets request `status=converted_to_hr_case`, `linked_module=hr_cases`, `linked_record_id=case_id`
  - Also stores `source_request_id` on case
  - **Idempotent** if already linked
- Automatic conversion: **No**

Principle confirmed: **Request = intake; HR Case = authoritative workflow.**

---

## 8. Employee self-service

- Primary create path: **Requests** (Workplace / HR Concern, Grievance, Complaint).
- After conversion, employee may see case under **Employee Relations → Cases** (self scope) once a visible case exists.
- Sees case number, status, limited summary; **allegation redacted** in self payloads for non-own identity fields.
- Subject opening via self gets `self_subject` mode: stronger redaction (no summary/findings/decisions/evidence).
- Can **submit requested statements** only for statements assigned to them.
- Cannot triage/investigate/decide/approve/refer.
- Confidential notes / findings / decisions / evidence / internal timeline events are **API-redacted**, not only UI-hidden (`redactCaseForMode`).
- Withdraw/cancel of an open HR Case is an HR transition (`cancelled`), not a self-service cancel of the investigation case (Request cancel is separate pre-conversion).

---

## 9. Manager workflow

- Managers can raise concerns via Requests and (if permitted) direct create.
- **Manager Concerns** mode lists cases where `reporter_user_id = manager` (or explicit manager participant view).
- **Cannot** discover cases solely because the subject reports to them.
- **Cannot** open cases where they are the subject.
- Restricted/highly confidential cases: allegation often hidden without `hr_cases.confidential.view`.
- Cannot triage/decide/approve by default.
- Can add evidence/statements only if they also have investigate/evidence permissions (unusual for pure manager).

---

## 10. HR intake / triage

Typical path:

1. Requests list → open ER intake request → **Take into Employee Relations**
2. Employee Relations → Cases / Inbox alias → open case (`submitted`)
3. **Triage** action sets: type, severity, priority, confidentiality, optional owner/investigator; transitions `submitted → triage`
4. **Assign investigator** (and owner) → typically `assigned`
5. **Start investigation**

Before leaving triage usefully: type, severity, confidentiality, and preferably owner/investigator. Enforcement is soft in places; assign/transition still governed by SM.

---

## 11. Participants

Supported roles (model validation):  
`reporter`, `subject`, `affected`, `witness`, `investigator`, `owner`, `hr`, `approver`, `manager`, `other`

On create, primary reporter/subject/affected are inserted as participants (`is_primary=1`).

Additional participants can be added via **Add participant**.

**Limitation:** Exit referral uses **`primary_subject_user_id` only**. Multiple subjects may exist as participants, but referral targets the primary subject field.

---

## 12. Investigation workflow

Capabilities: investigate / evidence / findings.

Actions available in investigation stages:

- Add evidence (metadata + optional `document_id` / reference — **no file upload UI**; no invented DMS success)
- Request statement (reporter/subject/witness/manager/other)
- Submit statement (participant only)
- Log contact attempt (phone/email/in_person/message/other + result codes)
- Record finding (free-text `finding_code` + summary)
- Transition to `awaiting_response` / back to `investigation` / toward `decision_pending`

Evidence is **metadata-first**, optionally document-linked; not a DMS upload pipeline.

---

## 13. Statements / response requests

1. Investigator: **Request statement** → row `status=requested`, notification queued.
2. Case may move to `awaiting_response` via transition.
3. Participant: **Submit requested statement** (must be the requested user).
4. Investigator resumes via transition back to `investigation` or proceeds to decision.

Privacy: statement body visible to investigation readers; self scope only sees own statements; subject mode further redacts summary.

---

## 14. Findings

**No hard enum** in service. UI asks for free-text **Finding code**.

Common expected values for testing (not enforced):

- `substantiated`
- `partially_substantiated`
- `unsubstantiated`
- `inconclusive`

Latest finding is `is_current=1`; prior marked not current. Action requirement is driven by **decision/actions**, not finding code alone.

---

## 15. Decisions / actions

### Recommendation / decision codes

UI free-text with examples: `warning`, `coaching`, `no_action`, `separation`.

Exit referral recognizes finalized decision/action codes:  
`separation`, `termination`, `absconding`, `dismissal` (+ readiness also treats `management_separation`).

PIP readiness recognizes: `pip`, `pip_referral`, `performance_improvement_plan`, `performance_improvement`.

### Corrective actions

Free-text `action_code` + label. Lifecycle: `pending → in_progress → completed` (or `cancelled`).

UI examples: warning, coaching, mediation, monitoring…

### Finalize

After required approvals (if any), **Finalize decision** moves case toward `action_pending`.

---

## 16. Approvals

`approvalLevelsForSeverity`:

| Severity | Levels |
|---|---|
| low | 0 |
| medium | 1 |
| high | 2 |
| critical | 3 |

Rules:

- Levels governed server-side (client cannot reduce).
- Each level needs distinct assigned approver with approve permission.
- Sequential: earlier levels must complete before later.
- Approver cannot be subject/reporter/affected; conflict flag also blocks participant conflicts.
- Rejection blocks finalize.
- After full approval chain, finalize records final decision.

---

## 17. Confidentiality

Levels: `standard`, `restricted`, `highly_confidential`.

| Level | List visibility | Open / allegation | Investigation artifacts |
|---|---|---|---|
| standard | Normal scope | Visible to scoped actors | Per scope redaction |
| restricted | Normal scope | Managers often cannot see allegation without confidential.view | Self/manager strip evidence/findings/decisions |
| highly_confidential | Hidden from non-confidential scopes (except self/investigator assigned) | operations/full require `hr_cases.confidential.view` | Same; audit filtered without confidential |

Assigned investigator gets case-level grant including allegation even for highly confidential.

---

## 18. SLA / escalation

- Due dates seeded on create: triage / investigation / decision hours from type + severity rules.
- Global SLA rule table seeded (11 rows) for triage/investigation/decision × severities.
- Escalations created by `POST .../escalations/evaluate` (`HrCaseEscalationService`) — idempotent rows in `hrms_hr_case_escalations`.
- Live escalation count at investigation time: **0** (evaluator not continuously running unless invoked).
- Overdue indicators appear in list queues (`overdue` / attention filters).

---

## 19. Notifications

- Written to `hrms_hr_case_notifications`.
- Default status: **`delivery_unavailable`** unless a delivery adapter is configured.
- Channels primarily `in_app` queue records.
- **Do not claim email/SMS delivery** on this install without adapter proof.

---

## 20. HR Case → Exit

Button: **Refer to Exit** (requires `hr_cases.exit_referral`, finalized decision, status `action_pending` or `resolved`).

Server rules (`HrCaseReferralService::referToExit`):

1. Case type must allow exit referral.
2. Must have approved/finalized separation-class decision/action.
3. Requires `primary_subject_user_id`.
4. Creates Exit for **that subject** with high-level reason only (not confidential allegation body).
5. Exit `source_module=hr_cases`, confidentiality `restricted`.
6. Link stored in `hrms_hr_case_links` (`exit` / `exit_referral`).
7. **Idempotent** on repeat.

Exit then owns offboarding. Separation cannot be invented from UI without the decision gate.

Readiness: cases with separation decision codes **cannot resolve** until Exit referral link exists.

---

## 21. PIP referral

Button: **Refer to PIP**.

Actual behavior:

- Creates `hrms_hr_case_links` row `pip_referral` with `linked_entity_id=0`
- Status message: **`coordination_pending`**
- **No PIP module / no real PIP record**
- Idempotent if link exists

---

## 22. Audit / timeline

Append-only `hrms_hr_case_events` via `HrCaseAuditService`.

Recorded for (non-exhaustive): create, create-from-request, create-from-exit, transitions, triage, assignment, evidence, statement request/submit, findings, recommendation, approvals, finalize, actions, contact attempts, referrals, notification queue events, hold/resume.

Visible in:

- Case drawer **Activity** tab (visibility-filtered by scope)
- Administration **Audit** (brand audit; confidential rows filtered without confidential.view)

---

## 23–28. Manual scenario guides

### Scenario A — Simple grievance

| Step | Actor | Page / button | Result | Next |
|---|---|---|---|---|
| 1 | Employee | Requests → **Grievance Request** → submit | Request `pending` | HR |
| 2 | HR Ops | Requests → **Take into Employee Relations** | Case `submitted` (`ERC-YYYY-######`), request `converted_to_hr_case` | Triage |
| 3 | HR Ops | Cases → open → **Triage** (type grievance, severity medium) | `triage` | Assign |
| 4 | HR Ops | **Assign investigator** | `assigned` | Investigator |
| 5 | Investigator | **Start investigation** | `investigation` | Collect |
| 6 | Investigator | Optional evidence/statements; **Record finding** `unsubstantiated` | finding current | Decide |
| 7 | Decider | **Submit recommendation** `no_action` / `coaching` + 1 approver (medium) | `decision_pending` | Approver |
| 8 | Approver | **Record approval decision** → Approved | approvals complete | Decider |
| 9 | Decider | **Finalize decision** | `action_pending` | Optional action |
| 10 | Decider | Add/complete coaching action if any → **Resolve case** → **Close case** | `resolved` → `closed` | Done |

**Checkpoint:** Employee never sees finding/decision bodies in API self payload.

---

### Scenario B — Toxic colleague + voluntary resignation (parallel)

| Track | Actor | Action | Expected |
|---|---|---|---|
| ER | Employee A | Request concern; subject = Employee B | After convert: reporter=A, subject=B |
| Exit | Employee A | Resignation Request → convert to Exit | Exit for **A only** |
| Independence | — | — | B does **not** get Exit from being subject; A Exit does not bind B |
| Continue | HR | Investigate case against B independently | Exit A and Case B proceed separately |

**Stop/checkpoint:** Confirm Exit `user_id` = A; Case `primary_subject_user_id` = B; no accidental Exit for B.

---

### Scenario C — Complaint against manager

| Step | Actor | Action | Expected |
|---|---|---|---|
| 1 | Employee | Workplace/HR Concern or Manager Conduct; subject = reporting manager | Request pending |
| 2 | HR | Convert → triage as `manager_conduct` / highly confidential as needed | Case submitted/triage |
| 3 | Subject Manager | Manager Concerns / open case | **Denied** (subject cannot access via manager scope) |
| 4 | HR / Confidential HR | Investigate | Subject manager not in operational list unless somehow other scope |

**Checkpoint:** Hierarchy alone never exposes the case to the subject manager.

---

### Scenario D — Serious misconduct → termination → Exit

| Step | Actor | Action | Result |
|---|---|---|---|
| 1 | Manager/HR | Misconduct/disciplinary intake → convert | `submitted` |
| 2 | HR | Triage high/critical; assign | investigation path |
| 3 | Investigator | Evidence + finding `substantiated` | current finding |
| 4 | Decider | Recommendation `termination`/`separation`; assign 2–3 approvers | pending approvals |
| 5 | Approvers | Sequential approve | ready to finalize |
| 6 | Decider | Finalize | `action_pending` |
| 7 | HR with exit_referral | **Refer to Exit** | Exit created for **primary subject**; link stored |
| 8 | Exit Ops | Continue Exit offboarding for subject | Exit owns separation |
| 9 | HR Case | Complete actions → Resolve → Close | readiness requires Exit link |

**Stop if:** Refer to Exit before finalize/approvals — server rejects.

---

### Scenario E — Absconding

| Step | Actor | Action | Notes |
|---|---|---|---|
| 1 | Manager/HR | Type `absconding_investigation` | Manager-initiatable |
| 2 | Investigator | **Log contact attempts** (multiple) | Metadata trail; not auto-gated count |
| 3 | Finding / decision `absconding` | Approvals per severity | |
| 4 | Finalize → **Refer to Exit** (`exit_type=absconding`) | Subject Exit | |
| 5 | Resolve/close after Exit link | | |

There is **no separate absconding sub-state machine**; contact attempts are investigative artifacts.

---

### Scenario F — Highly confidential harassment

| Step | Actor | Action | Expected |
|---|---|---|---|
| 1 | Employee | Harassment concern | Type defaults highly_confidential / critical |
| 2 | HR without confidential.view | List/open | Hidden / denied for highly_confidential |
| 3 | Confidential HR / Admin | Triage + assign investigator | Investigator can open by assignment |
| 4 | Decision path | critical → **3 approvals** | Sequential |
| 5 | Privacy check | Self / manager / audit without confidential | Redacted payloads |

---

## 29. UI / workflow quality audit (read-only)

Observed strengths:

- Shared compact SPA; role-scoped queues; Employee Master people pickers; no native `alert/confirm` reliance in the mapped action flow; readiness blockers for resolve/close; honest evidence/DMS and PIP messaging.

Issues / confusion risks (not fixed here):

- Finding / decision / action codes are free-text → easy to mistype Exit/PIP gate codes.
- Legacy route names vs simplified 5-area nav can confuse written test scripts.
- Manager “team cases” expectation vs explicit-only visibility.
- Self nav hidden until case exists (employees must start in Requests).
- Escalation evaluator is on-demand API, not continuous.
- Notifications are queue rows, not delivered mail.
- Empty brand (0 cases) means first manual run creates the first operational history.

---

## 30. Known limitations

| Item | Class |
|---|---|
| PIP is coordination stub only | External / future |
| Notification delivery adapter absent → `delivery_unavailable` | External |
| Evidence metadata only (no upload pipeline) | Known limitation |
| Exit referral keyed to `primary_subject_user_id` | Known limitation |
| Finding/decision/action vocab not enum-enforced | P1 process risk |
| Escalations not auto-cron’d in mapped code | P2 |
| Direct create bypasses Request intake | By design; document in tests |
| Live case volume = 0 at investigation time | Environment |

---

## 31. Workflow gaps (classified)

### Potential P0

1. **Free-text separation codes can block Exit referral / resolve readiness** if operators type labels that don’t match exact codes (`termination` vs “Terminate employment”).  
2. **Resolve/close dead-end** if separation decision finalized but Exit referral permission/button missing for the acting role.

### Potential P1

1. Dual intake (Request vs direct create) may skip Request audit trail if testers use Create Case.  
2. Manager hierarchy non-visibility may be misread as a defect during Scenario C.  
3. Highly confidential list filtering + page ACL nuance for users with `view` but not `confidential.view`.  
4. Statement request does not automatically force `awaiting_response` (manual transition).

### Potential P2

1. On-demand SLA escalation evaluation.  
2. Notification non-delivery.  
3. Thin Administration/settings surface vs full config expectations.  
4. Multiple subjects vs single Exit subject field.

### Potential P3

1. Free-text UX vs controlled vocab dropdowns.  
2. Legacy hash aliases in docs/training.  
3. Label polish / density preferences vs ERP UI rules (visual QA during manual test).

### External / future

- Real PIP module  
- Email/SMS delivery adapter  
- DMS-backed evidence upload  

---

## 32. Recommended manual-test order

1. **Scenario A** (happy path grievance end-to-end) — validates Request→Case→close.  
2. **Scenario C** (subject manager denial) — validates confidentiality/scope.  
3. **Scenario B** (parallel resignation) — validates independence from Exit.  
4. **Scenario F** (highly confidential + 3 approvals) — validates privacy + approval chain.  
5. **Scenario D** (termination → Refer to Exit) — validates Exit handoff.  
6. **Scenario E** (absconding + contact attempts → Exit).  
7. Negative checks: self-convert denied; duplicate convert idempotent; Refer to Exit before finalize rejected; employee payload redaction via network tab.

---

## Quick reference — case drawer tabs

| Tab | Contents |
|---|---|
| Summary | Type/status/severity/confidentiality, people, due dates, allegation (if allowed), participants |
| Investigation | Evidence, statements, findings, contact attempts |
| Decision | Recommendations, approvals, final decision, actions, links |
| Activity | Timeline events (visibility filtered) |

---

*End of read-only investigation guide.*
