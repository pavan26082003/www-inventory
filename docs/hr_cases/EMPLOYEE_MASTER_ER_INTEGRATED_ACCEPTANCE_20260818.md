# Employee Master + Employee Relations
# Integrated UI / Workflow Acceptance
**Date:** 2026-08-18  
**Project:** `C:\Program Files\Ampps\www`  
**Mode:** Read-only QA. Product source was not modified.  
**Synthetic prefix:** `EMER-UAT-20260818-110626-`  
**PHP runtime used:** 8.2.31 (cli)  
**PHP 7.4.33 exact runtime:** NOT_RUN  

---

## 1. Executive verdict

**READY WITH GAPS**

Employee Relations, used as its own module, can run a governed grievance-to-warning and misconduct-to-Exit-referral workflow for Employee Master people: intake, triage, investigation, statements, metadata evidence, contact attempts, findings, approvals, written warning issue/acknowledgement (backend), and privacy-safe Exit referral.

It does **not** yet work as one Employee Master ↔ Employee Relations enterprise surface.

The live Employee Master page (`app/Views/Hrms/pages/employees/details.php`, routed as `#employee-details`) has **no Employee Relations entry, no View ER cases, no Open ER case, and no formal disciplinary history**. A Subject/Affected prefill modal exists only on an **unrouted** view (`app/Views/Hrms/pages/employee-details.php`). HR cannot start an ER matter from Employee Master through the UI that actually loads.

ER case people (reporter / affected / subject) also have **no action to open Employee Master**.

**Key question:** *Can an authorized HR user start, investigate, decide and complete an ER matter for an Employee Master employee entirely through the UI, while preserving confidentiality and employment boundaries?*

- Investigate / decide / complete **inside Employee Relations:** YES, for authorized HR.
- Start from Employee Master: **NO**.
- Formal history on Employee Master: **NO**.
- Confidentiality and Exit boundary: **YES** in the ER/Exit services tested.

---

## 2. Employee Master ↔ ER architecture

Intended ownership matches the current backend split:

| Domain | Role |
|---|---|
| Employee Master | Authoritative identity, employment, assignment |
| Employee Relations | Concerns, investigation, findings, decisions, approvals, corrective actions |
| Exit Management | Separation execution only after approved ER separation |

**Live wiring**

| Direction | Current state |
|---|---|
| Employee Master → ER | **Not wired** on the routed profile page. Orphan view has `data-edd-open-er` + Subject/Affected radios + `er_employee_id` / `er_role` / `er_open_create` query handoff into ER Cases. |
| ER Cases consume EM context | **Wired** in `hr_cases/dashboard.php` `consumeEmployeeMasterContext()` / `prefillCreatePerson()`. Dead until the live EM page sends those params. |
| ER → Employee Master | **Missing.** Person cards show name + employee code only. No `#employee-details` / profile action. |
| ER → Exit | **Wired.** Referral creates a new Exit for the **subject**. Reason is high-level: `Employer-initiated separation following a finalized Employee Relations decision.` |
| Exit → Employee Master | Not retested to completion in this run. ER decision + referral left Employee C `status=active`, `employment_stage=confirmed`. |

Routed view map (`HRMSBaseController::resolveHrmsPageView`):

- `employee-details` → `employees/details` (**live**)
- `hr-cases-*` → `hr_cases/dashboard`

---

## 3. Roles and actors

| Actor | Used as | Result |
|---|---|---|
| HR Admin / HR with `hr_cases.manage` | Harness actor HRMS user **41** (ERP `external_user_id=2`, active). Browser identity in a prior same-day session was `user_id=2`. | Full ER workspace. |
| Second approver | HRMS user **1** (active, `hr_cases.manage` / `approve`) | High-severity termination chain. |
| Employee A | Reporter + affected (synthetic) | Grievance requester; dual participant roles allowed. |
| Employee B | Subject | Case-level subject promoted from participant; warning target; acknowledgement actor. |
| Employee C | Witness on grievance; subject of misconduct | New Exit created for C only. |
| Manager participant | Explicit `manager` role | Added; hierarchy alone does not grant case workspace. |
| NoAccess | Empty permissions | Workspace denied (`HR Case was not found.`). |
| Subject as manager | `hr_cases.manager.view` while being the subject | Denied: managers cannot access cases where they are the subject. |

This browser session was blocked at ERP `/signin` (no active web session). Employee Master / ER shell behaviour is taken from **current source** plus the same-day hardening retest browser pass on `#hr-cases-cases`, `#exit-case-queues`, and `#requests`.

---

## 4. EM → ER entry

**FAIL on the live page.**

Live `employees/details.php` actions include Directory, Message, Edit Profile, Start Movement, **Initiate Exit**, attendance, requests, appraisals, salary. There is **no** Employee Relations control.

Unrouted `employee-details.php` *does* implement the intended UX:

- Button: Employee Relations
- Modal copy: creating a case does not assume wrongdoing
- Radios: **Subject of the concern** (default) / **Affected employee**
- Actions: View permitted cases / Open new ER case
- Handoff: `er_employee_id`, `er_employee_name`, `er_employee_code`, `er_role`, `er_open_create` → `#hr-cases-cases`

**Likely source:** `app/Views/Hrms/pages/employees/details.php` never received the ER modal that was built on `employee-details.php`. Route map points at `employees/details`.

**Recommended fix (do not implement):** Port the orphan EM ER modal and permission flags onto the routed Employee Master page, gated by `hr_cases.*` (not `users.view` alone). Keep Subject vs Affected explicit. Do not default the employee to Subject without a choice.

Employee Master shows ER entry: **NO**  
View ER cases works: **NO** (no live entry)  
Open ER case works: **NO** (no live entry)  
Affected prefill works: **NO** live / **YES** in unrouted + ER consume code  
Subject prefill works: **NO** live / **YES** in unrouted + ER consume code  

---

## 5. ER → EM navigation

**UI MISSING.**

`hr_cases/dashboard.php` renders reporter / affected / subject as text (`personText(name, employeeCode)`). There is no `employee-details` route, `data-open-employee`, or “Open profile” control.

HR can identify the employee by name and code, then search Employee Master separately. That is not a usable in-case navigation action.

**Recommended fix:** Permission-gated “Open Employee Master” on reporter / affected / subject that opens `#employee-details` with `employee_id` and does **not** pass allegation text.

---

## 6. ER history on Employee Master

**MISSING.**

Live Employee Master has no ER summary: no active cases, completed cases, open corrective actions, or formal disciplinary outcomes. Unsubstantiated cases therefore also do not appear as disciplinary history — by omission, not by a governed filter.

Orphan `employee-details.php` also has no disciplinary history panel; it only launches ER.

**Desired vs actual**

| Item | Actual |
|---|---|
| Active permitted ER cases | Missing on EM |
| Completed ER cases | Missing on EM |
| Open corrective actions | Missing on EM |
| Formal outcomes (coaching, written warning, final warning, PIP) | Missing on EM |
| Allegation-as-history protection | Not applicable on EM (nothing shown). Backend does not write EM disciplinary rows for unsubstantiated / no-action. |

Formal disciplinary history displayed appropriately: **NO**  
Unsubstantiated cases do not appear as disciplinary history: **YES** (nothing is shown on EM; no-action case created zero warning actions)

---

## 7. Basic grievance

**PASS** (Requests → ER, not EM → ER).

Flow executed:

1. Synthetic Employee A submitted `grievance_request` (`HRMSRequestModel::createRequest`).
2. HR converted with `HrCaseRequestIntakeService::convertRequestToHrCase`.
3. Resulting case:
   - Reporter = A
   - Affected = A
   - Subject = blank
4. Triage (medium, restricted, owner + investigator = HR) → Assigned → Start investigation.

SLA timestamps after investigation start:

| Field | Value |
|---|---|
| Case / triage due (`due_at`) | 2026-08-19 11:06:26 |
| Investigation due | 2026-08-26 11:06:26 |
| Decision due | 2026-08-29 11:06:26 |

Order holds: case due **<** investigation due **<** decision due.  
Implementation: `HrCaseModel::seedSlaDueDates()` chains stage durations (investigation starts after triage due; decision after investigation due).

---

## 8. Participants

**PASS**

- A already held reporter + affected; adding affected again was allowed (role-specific participant rows).
- Adding B as **Subject** promoted `primary_subject_user_id` to B (`HrCaseModel::addParticipant`).
- Manager participant and witness (C) added.
- UI: Add participant form supports subject / affected / witness / manager / other with Employee Master person picker.

---

## 9. Statements

**PARTIAL** (request/type/backend submit PASS; employee self-service PARTIAL)

Server derives type from participant role (`HrCaseInvestigationService::statementTypeForParticipantRole`):

| Person | Role | Statement type |
|---|---|---|
| A | affected | `affected` (not witness) |
| B | subject | `subject` |
| C | witness | `witness` |

Also verified: response due, instructions (`summary`), `mark_awaiting_response` moved the case to `awaiting_response`, submit via `submitStatement` as A and B.

**Employee self-service UI**

- Present **inside** ER case workspace: `statement_submit` (“Submit requested statement”) when `can_self_view` and the actor has a pending statement.
- Employee Relations sidebar for self-only users is shown only if the person is **reporter or affected** (`index.php` count query). **Subject is not included.**
- Employee A (reporter/affected) can reach ER Cases after conversion.
- Employee B (subject) may be unable to open ER from the sidebar to submit a statement or acknowledge a warning, even though `getCaseWorkspace` supports `self_subject`.

Classification: **BACKEND_PRESENT / UI_PARTIAL** (workspace forms exist; subject nav into ER is incomplete).

This browser session did not log in as A or B (ERP sign-in). Statement submit was proven on the service.

---

## 10. Evidence

**METADATA_ONLY**

Current UI (`openAction('evidence')`):

- Title: “Add evidence / reference”
- Subtitle: **“This form does not upload a file.”**
- Fields: type, confidentiality, related person, source, document/reference text, description
- Display can show `Doc #` + `document_id` if one is supplied; there is no file input, no DMS picker, no local module upload.

Backend `addEvidence()` stores metadata and optional `document_id`. No file bytes were created in this test. Fake document ids were not entered.

**FUNCTIONAL GAP:** ER evidence file upload is not implemented through the UI.

---

## 11. Investigation

**PASS**

Triage notes, confidentiality, owner, investigator, Start investigation, statements, evidence metadata, contact attempts, Resume investigation path, and finding-readiness material checks exist in UI and services.

---

## 12. Findings

**PASS**

- Invalid code `totally_made_up` rejected server-side (`HrCaseVocabularyService`).
- Controlled vocabulary: substantiated, partially substantiated, unsubstantiated, inconclusive, insufficient evidence.
- Substantiated finding recorded on the handover case with the required summary.

UI records findings only after investigation material or an explicit justification (`investigationMaterialSummary()`).

---

## 13. No-action outcome

**PASS**

Separate case: unsubstantiated finding → `no_action` decision → finalized.  
Zero `written_warning` / `final_warning` actions for Employee B from that case.  
Restricted workspace denied to NoAccess.  
Employee Master would not show a warning because EM has no ER history panel.

---

## 14. Written warning

**PASS** (backend + HR UI present)

Medium severity requires **1** approver (`approvalLevelsForSeverity`).

Conflict checks (`assertApproverNoConflict`):

- Subject B as approver: blocked
- Reporter/affected A as approver: blocked
- Active HR 41: accepted

After approval, `createAction(written_warning)` targeted case subject B (not owner/investigator/reporter). UI copy states the Subject is the recipient and the action owner is the issuer.

---

## 15. Warning issue

**PASS** (HR UI + backend)

`issueDisciplinaryWarning()`:

- Warning message required
- Optional policy/reference
- Action moves to in progress
- Restricted audit `hr_case.action.warning_issued`
- Notification **row** `disciplinary_warning_issued_{actionId}` queued `in_app` to the subject

Observed notification status: `delivery_unavailable` — *“No approved HR Cases notification delivery adapter is configured for this installation.”*  
A generic Messages message was not used as proof. The governed record exists; **delivery is not implemented**.

UI: “Issue written warning” / “Issue final warning”, recipient = Subject, acknowledgement-is-receipt copy.

---

## 16. Employee acknowledgement

**PARTIAL**

Backend:

- Only the subject can acknowledge.
- A as actor rejected.
- B acknowledgement stored; action `status=completed` with `completed_at`.
- Copy is receipt-only, not agreement.

UI for acknowledgement exists in the ER workspace (`warning_acknowledge`, “I acknowledge that I have received and reviewed this disciplinary notice.”).

Gap: self-only sidebar does not treat **subject** as a reason to show Employee Relations. Subject B may never see the notice in a privacy-safe employee UI.

Employee Master HR-only disciplinary summary: **does not exist**, so it cannot reflect the finalized warning.

This persona login was **NOT_RUN** in the browser (ERP sign-in).

---

## 17. Final warning / escalation

**PARTIAL** (vocabulary + UI exist; second-incident escalation not run)

Decision/action vocab includes coaching, mediation, training, transfer, written warning, final warning, PIP referral, monitoring, separation codes.

HR must record a **new** finding/decision. There is no automatic written-warning → termination escalate.

Final Warning UI reuses warning issue/ack with `final_warning` labelling. A separate final-warning case was not driven end-to-end.

---

## 18. Policy violation

**PARTIAL**

- Case type `policy_violation` exists and is active.
- Warning issue has free-text **Policy / reference**.
- No Policy Master id, clause picker, or policy-module join was found.

Do not claim formal Policy Master integration. It does not exist.

---

## 19. Corrective actions

**PASS** for backend + HR UI; employee interaction only for warnings.

Vocab UI: coaching, mediation, written/final warning, monitoring, training, transfer, PIP, separation actions, other.  
States: pending / start / complete / cancel.  
Open pending or in-progress actions block resolve (`HrCaseReadinessService`: “Complete or cancel all open corrective actions.”).

PIP referral remains a coordination link (UI states no PIP module success is invented). Retention review is Exit-origin / resignation-only (out of scope for this grievance).

---

## 20. Approvals

**PASS**

- Medium: 1 independent approver (proven).
- High (termination): 2 distinct approvers required (users 41 and 1).
- Subject / reporter / affected cannot approve.
- Approver must be an **active** brand employee with `hr_cases.approve` or `hr_cases.manage` (resigned HRMS user id 2 is rejected).
- Completing the last approval auto-finalizes the decision.

UI: approver person picker on recommendation; “Record approval decision”.

---

## 21. Serious misconduct

**PASS** through Exit referral (Exit not completed)

Employee C:

- Highly confidential misconduct case
- Substantiated
- Termination recommendation + two approvals + finalize + termination action
- `referToExit` created Exit **1105** for **C**, not A
- Exit reason privacy-safe (no allegation, no witness, no synthetic prefix)
- Employee C remained employed until Exit completion (not performed)

---

## 22. ER → Exit

**PASS** for referral rules already hardened:

- Non-separation decisions do not get Refer to Exit (prior D3).
- Separation + finalized + approved action shows Refer to Exit until a link exists.
- This run: new Exit for subject C; reporter/affected Exit not involved.

---

## 23. Exit → Employee Master

**NOT_RUN** for completion handoff. **Boundary YES** before completion.

After ER termination + referral, Employee C: `status=active`, `employment_stage=confirmed`.  
ER decision did **not** set `exited` / terminated.

Full Exit completion (assignment end, brand grant suspend, ERP identity preserved) was not executed, to avoid extra employment mutation beyond referral proof.

---

## 24. Confidentiality

**PASS** at the ER workspace helper

| Role | Restricted / HC synthetic cases |
|---|---|
| NoAccess | Denied; no redacted workspace |
| Subject as manager | Denied |
| Hierarchy-only manager | Denied unless explicit participant / reporter / authorized |
| HR manage | Workspace loads |
| Subject self | Redacted `self_subject` path (allegation hidden) |

Employee Master ER summary cannot leak confidential cases because **no EM ER summary exists**. That is a gap, not a pass of a filter.

Sidebar still omits subject-only employees from ER visibility unless they are reporter/affected.

---

## 25. Permissions

**PASS** for ER module; **PARTIAL** for EM because EM does not consult `hr_cases.*` for an ER button (the button is absent for everyone).

Live EM ER permission filtering: not testable on the routed page (control missing).  
Orphan view: `can_view` / `can_create` and hidden on own profile — unused.

Ordinary managers / employees with `users.view` do not get an ER dump on Employee Master today.

---

## 26. UI completeness

**About 64%** for the combined EM + ER experience.

**ER module (stronger):** consolidated sidebar; Cases workbench modes; case drawer; warning/statement/contact/evidence forms; semantic actions; Outfit/Lucide; 5–8px radius language in the ER pass.

**Problems (report only):**

1. Live Employee Master has Initiate Exit but not Employee Relations.
2. Two Employee Details views; the routed one is the wrong one for ER.
3. No ER → profile navigation.
4. Evidence form still tells the user it does not upload a file.
5. Evidence list may show raw `Doc #` if `document_id` is set.
6. In-app warning notification record is not delivered (`delivery_unavailable`).
7. Subject employees may have no sidebar path to the acknowledgement UI.
8. This session could not re-open the HRMS shell (ERP sign-in). Workbench tabs/search/status were confirmed in source and in the same-day ER hardening browser run: Needs Intake, My Work, Investigations, Awaiting Response, Decisions & Actions, All Permitted, Closed; search; status filter; row opens workspace.

---

## 27. Backend completeness

**About 86%** of the governed ER workflow.

Present: request conversion, SLA ordering, participants + primary subject promotion, statement types, evidence metadata, contact attempts, finding vocabulary, no-action, written warning + issue + ack, approvals/conflicts, readiness close gate, highly confidential deny, Exit referral privacy, employment boundary until Exit completes.

Missing / thin: file evidence, policy master, notification delivery, EM history query API, Exit completion in this run.

---

## 28. Backend-only capabilities

Count: **6**

1. Employee statement submit (service proven; subject may lack nav).
2. Disciplinary warning acknowledgement (service proven; subject nav gap).
3. Warning notification row without a working delivery adapter.
4. Optional `document_id` on evidence without upload/DMS UI.
5. EM Subject/Affected prefill (implemented on unrouted view + ER consumer only).
6. `self_subject` workspace redaction (no EM history surface to apply the same rules).

---

## 29. UI-only gaps

Count of important missing UI capabilities: **7**

1. Live Employee Master → View permitted ER cases  
2. Live Employee Master → Open new ER case with Subject vs Affected  
3. Employee Master ER / disciplinary summary (finalized outcomes only)  
4. ER workspace → Open Employee Master  
5. Evidence file upload / DMS link UI  
6. Policy Master picker  
7. Subject-visible ER entry for pending statement / warning acknowledgement  

---

## 30. P0 / P1 / P2 / P3

### P0
None that break authorized HR working **inside** Employee Relations.

### P1
1. **Live Employee Master has no Employee Relations entry.** HR cannot start or view ER from the authoritative profile. Source: `employees/details.php` vs unused `employee-details.php`; route in `HRMSBaseController`.
2. **No governed disciplinary / ER summary on Employee Master.** Formal written warning is invisible on the profile after issue/ack.
3. **Evidence remains metadata/reference only.** UI explicitly does not upload files.
4. **Subject employee may not see Employee Relations** in the sidebar, so warning acknowledgement / subject statement self-service can be backend-only.

### P2
1. No ER → Employee Master profile action.
2. Warning `in_app` notification has no delivery adapter (`delivery_unavailable`).
3. No Policy Master linkage (free-text reference only).
4. Duplicate/unrouted Employee Details view will keep confusing future patches.
5. Exit completion → EM handoff not re-executed in this run (boundary before completion holds).

### P3
1. Evidence “Doc #” presentation if `document_id` is used.
2. Same-day browser retest of EM was blocked by ERP sign-in; rely on source + prior ER shell pass.
3. PHP 7.4.33 exact runtime not available.

---

## 31. Cleanup proof

| Item | Result |
|---|---|
| Prefix | `EMER-UAT-20260818-%` |
| Deleted | 3 HR cases, 5 users, 1 Exit (1105), requests, participants, statements, evidence, contacts, findings, decisions, approvals, actions, events, notifications, links |
| Residual rows | **0** |
| EXIT-2026-000650 | Unchanged: id 650, completed, version 9, user 1627, `updated_at` 2026-08-13 00:13:02 |
| Product source modified | **NO** |
| Database schema modified | **NO** |

Harness lived in `%TEMP%` only.

---

## 32. Production-readiness recommendation

**Do not freeze Employee Master + Employee Relations as one workflow.**

Employee Relations as a standalone HR operations module is close to production for authorized HR (intake through warning and Exit referral), with evidence-upload and notification-delivery still incomplete.

Employee Master integration is **not** ready: no live ER entry, no Subject/Affected choice on the page users actually open, no formal history, no return navigation.

Ship ER for HR ops use if those module gaps are accepted. Treat combined EM + ER as **FIX REQUIRED** until P1 items 1–2 (and ideally 3–4) are closed.

**Recommended next fixes (do not implement in this QA):**

1. Move the orphan ER modal onto routed `employees/details.php` with `hr_cases` permission gates.
2. Add an HR-only EM summary of **finalized formal actions** only (never allegations / unsubstantiated).
3. Add ER person → Employee Master links.
4. Include **subject** in the self-visibility rule when a pending statement or issued warning exists.
5. Replace evidence metadata-only with a real upload or DMS link, or keep the gap explicit in ops docs.
6. Configure or build an HR Cases notification delivery adapter.

---

## Outcome matrix

| Outcome | Backend | UI | Employee interaction | Audit/history |
|---|---|---|---|---|
| Unsubstantiated / no action / close | YES | COMPLETE in ER | NO | YES in ER; NO on EM |
| Coaching / mediation / training / transfer | YES | COMPLETE (create/track in ER) | NO | YES in ER; NO on EM |
| Written warning | YES | COMPLETE for HR issue; PARTIAL for employee ack nav | PARTIAL | YES restricted ER; NO on EM |
| Final warning | YES | COMPLETE for HR; not end-to-end in this run | PARTIAL | YES in ER |
| PIP referral | YES (coordination) | PARTIAL (no PIP module) | NO | PARTIAL |
| Retention review | YES (resignation-from-Exit only) | COMPLETE when eligible | NO | YES |
| Termination / dismissal / absconding | YES | COMPLETE Refer to Exit | NO | YES; Exit reason high-level |

---

## Browser / source notes

- ER sidebar in `index.php` is only **Overview / Cases / Administration**. Old hashes `#hr-cases-investigations` and `#hr-cases-decisions` remap into the Cases workbench (`ROUTE_ALIASES`).
- Same-day prior browser pass already showed Requests dual routing (“Take into Exit Management” / “Open Employee Relations Case”), Exit Cases register, and ER Cases workbench.
- Current MCP browser: redirected to `/signin`; EM live page therefore confirmed from **authoritative routed source**, not a fresh authenticated screenshot.
