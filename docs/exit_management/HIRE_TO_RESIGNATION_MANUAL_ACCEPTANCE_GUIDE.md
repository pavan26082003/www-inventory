# Hire → Resignation → Exit — Manual Acceptance Guide

**Purpose:** Click-by-click guide for one **normal voluntary resignation** lifecycle using the **current live HRMS UI**.  
**Project:** `C:\Program Files\Ampps\www`  
**Date:** 2026-08-11  
**Audience:** Operator guided by ChatGPT (no code/API required)

**This first test is ONLY:**

Recruitment → Employee Master → Employee login → Resignation Request → Exit Management → Completion (as far as readiness allows)

**Do NOT include in this run:**

- Grievance / toxic colleague / HR Cases  
- Termination / absconding / disciplinary / PIP  

---

## How to use this guide

1. Complete steps in order.
2. At every **DO NOT CONTINUE IF** / **STOP** point, pause and ask ChatGPT before changing data.
3. Use only the **suggested sample values** below (or close variants). Do not use real personal data.
4. Prefer **one dedicated HR Admin account** that already has Recruitment + Employee + Requests + Exit permissions, plus a **Reporting Manager** account for manager review, and the **new employee** account after hire.

---

## Suggested safe sample identity

| Item | Suggested value |
|---|---|
| Candidate / employee display name | `EXIT ACCEPTANCE EMPLOYEE 01` |
| First name | `Exit` |
| Last name | `Acceptance01` |
| Email | `exit.acceptance.employee01@example.test` |
| Mobile | Use a unique test mobile that matches an **existing active eFactor/ERP identity** you control for verification |
| Resignation reason | `Personal reasons / career decision` |
| Requested last working day | A date **today or in the past** (simplest for completion readiness), or a near future date if you only want to walk up to offboarding |

**Critical identity rule (current implementation):**  
Onboarding **Create Employee** requires **Verify exact identity** against an **active** eFactor/ERP user matching email + mobile + user ID. Unverified identity **cannot** become an Employee Master employee.

Before you start Recruitment, identify (or create outside HRMS if your org process requires it) a real **test eFactor user** whose email/mobile you will use for this candidate. Do **not** invent a Factor ID that does not exist.

---

## Roles (business actor vs who may click)

| Business actor | Typical login | Notes |
|---|---|---|
| HR Admin / Recruiter / HR Ops | HR Admin | One privileged account can perform most Recruitment + Exit HR steps |
| Interviewer | Same HR Admin or panel member | Panel selection on interview form |
| Hiring Manager | Reporting manager or HR | Offer needs a reporting manager user |
| Employee | New hire Factor login | Requests + My Exit |
| Reporting Manager | Manager Factor login | Manager Queue / Manager review |
| Clearance owner | Dept/IT/Finance task assignee | Completes clearance tasks if assigned |
| HR Approver | Same as HR Ops if same person holds `exit.cases.approve` | Approve exit is a **separate** button after HR policy review |

---

## Required setup (before Recruitment)

Confirm these already exist for your brand (do **not** invent duplicate org structures):

1. **Brand** access for your HR Admin (you can open HRMS).
2. **Branch / Department / Designation** used by hiring (Employees → Departments / Designations, or existing lists).
3. **Reporting Manager** — an active HRMS employee who will manage the hire and later review resignation.
4. **Recruitment permissions** on HR Admin (Hiring & Jobs, Candidate Pipeline, Selection & Offers, Onboarding).
5. **Workforce authority** — check:

   **Navigation:** `Employees` → `Positions & Workforce` → Authority panel  

   - If authority shows **`positions`**: you need a **vacant seat** before Offer (and again at Create Employee). Prefer raising capacity / vacant seat on an existing position rather than inventing a parallel headcount plan.  
   - If authority shows **`legacy_headcount`**: Offer uses branch/department/designation from the job; vacant seat is **not** required.

6. **Workforce Plan / Hiring Request path (recommended)** when you want capacity-governed hiring:  
   `Recruitment` → `Hiring & Jobs` → tab **Workforce Plan** (capacity) → tab **Hiring Requests**.

7. **Exit permissions** on HR Admin (`exit.*`) and Manager (`exit.manager.review` / queue).  
8. **Requests** visible to the future employee.

### Vacancy / seat question (A)

| Question | Current answer |
|---|---|
| Must a seat exist before creating a Job? | **No** (job can be planned or unplanned) |
| Must a vacant seat exist before Offer / Employee create when authority = `positions`? | **Yes** |
| Does Recruitment derive hiring need from Organization Positions? | **When authority = `positions`**, offer/conversion require vacant seat; Hiring Requests still also use Workforce Plan capacity for planned hires |

**Simplest first test recommendation:**

- Prefer **Hiring Request → Create Job Opening** if Workforce Plan already has capacity.  
- Or **Job Openings → Create Unplanned Job** (requires business justification) if you need a fast path and your permissions include unplanned jobs.  
- If Offer form demands a vacant position/seat, fix vacancy in **Positions & Workforce** before continuing — do not skip.

---

# PART A — Recruitment to Employee Master

## STEP 1 — Open HRMS as HR Admin

**Login as:** HR Admin  

**Navigation:** Main ERP → open HRMS (your usual HRMS launch)  

**Page:** HRMS shell (sidebar visible)

**Expected result:**

- Sidebar shows **Recruitment**, **Employees**, **Requests**, **Exit Management** (according to permissions)

**DO NOT CONTINUE IF:**

- HRMS shows access denied / wrong brand  
- Recruitment group is missing  

**Verification:** Note brand name shown in HRMS header/profile.

---

## STEP 2 — (If needed) Ensure vacancy / capacity

**Login as:** HR Admin  

**Navigation:**

- Positions path: `Employees` → `Positions & Workforce`  
- Or planned capacity: `Recruitment` → `Hiring & Jobs` → **Workforce Plan**

**Click:** Inspect authority; confirm vacant seat **or** plan capacity for the department/designation you will hire into.

**Expected result:**

- You know whether Offer will ask for **Employee Master vacant position / seat**

**DO NOT CONTINUE IF:**

- Authority is `positions` and there is **zero** vacant seat you are allowed to use  

**STOP → ask ChatGPT** before creating a new position unless ChatGPT confirms it is safe.

---

## STEP 3 — Create Hiring Request (preferred) OR Unplanned Job

### Option 3A — Hiring Request (preferred)

**Login as:** HR Admin / Recruiter  

**Navigation:** `Recruitment` → `Hiring & Jobs` → tab **Hiring Requests**

**Click:** Create / New hiring request (exact create control on that tab)

**Enter:**

- Request Title → `EXIT ACCEPTANCE HIRE 01`  
- Hiring Type → as applicable (e.g. new / planned — follow UI options)  
- Vacancies → `1`  
- Department → existing department  
- Designation → existing designation  
- Business Reason → `Manual acceptance hire for resignation lifecycle test`

**Expected result:**

- Hiring request saved  
- Moves through review/approve if your process requires Approve  

**Then Click:** Approve (if shown) → Hiring Intake → **Create Job Opening**

### Option 3B — Unplanned Job (exception path)

**Navigation:** `Recruitment` → `Hiring & Jobs` → tab **Job Openings**

**Click:** **Create Unplanned Job** / **Create Draft Unplanned Job**

**Enter:**

- Job title → `EXIT ACCEPTANCE ROLE 01`  
- Business justification → `Manual acceptance unplanned hire`  
- Department / Designation / Branch as required by form  
- Openings → `1`

**Expected result:**

- Draft/open job exists  

**DO NOT CONTINUE IF:**

- Job cannot be opened/published and application cannot be attached  

---

## STEP 4 — Open / Publish Job (if still draft)

**Login as:** HR Admin  

**Navigation:** `Recruitment` → `Hiring & Jobs` → **Job Openings**

**Click:** Open / Publish (as available on the job row)

**Expected result:**

- Job is selectable when adding an application  

---

## STEP 5 — Add Candidate Application

**Login as:** HR Admin / Recruiter  

**Navigation:** `Recruitment` → `Candidate Pipeline` → Application Pipeline / Add Application

**Click:** **Add Application** (or equivalent create control)

**Enter:**

- Job Opening → the job from Step 3/4  
- Display Name → `EXIT ACCEPTANCE EMPLOYEE 01`  
- Email → `exit.acceptance.employee01@example.test`  
- Mobile → **same mobile as the eFactor identity you will verify later**

**Expected result:**

- Application appears in pipeline (typically **New** / applied)

**DO NOT CONTINUE IF:**

- Email/mobile do not match the Factor identity you plan to verify  

---

## STEP 6 — Move application through screening stages

**Login as:** HR Admin  

**Navigation:** `Recruitment` → `Candidate Pipeline` → open the application drawer

**Click:** **Move Stage** (repeat as needed)

**Suggested stage path (do not skip randomly):**

1. Screening  
2. Shortlisted  
3. Assessment (if used)  
4. Interview scheduled (may also be set by scheduling interview)

**Enter:** reason when UI requires skip reason.

**Expected result:**

- Stage chips update  
- Application remains on the correct job  

**DO NOT CONTINUE IF:**

- Application rejected / withdrawn by mistake  

---

## STEP 7 — Schedule Interview

**Login as:** HR Admin / Interviewer  

**Navigation:** `Recruitment` → `Selection & Offers` → tab **Interviews** (Structured Interviews)

**Click:** **Schedule Interview** → **Save Interview**

**Enter:**

- Application → EXIT ACCEPTANCE EMPLOYEE 01  
- Round name → `Technical / Final`  
- Starts / Ends / Time zone  
- Interview panel → yourself or manager  
- Meeting link **or** Location (required by mode)

**Expected result:**

- Interview status **Scheduled**  
- Communication may show **queued / sent / failed / disabled / suppressed** (see Email section) — do **not** assume email was delivered

**DO NOT CONTINUE IF:**

- Interview save fails  

---

## STEP 8 — Record Interview Scorecard

**Login as:** Interviewer / HR Admin  

**Navigation:** same Interviews workspace → open the interview

**Click:** **Submit Scorecard** / **Submit Independent Scorecard**

**Enter:**

- Overall rating → positive (e.g. 4/5)  
- Recommendation → Strong Yes / Yes (per UI options)

**Expected result:**

- Interview can proceed to decision evidence  

---

## STEP 9 — Record Selection Decision

**Login as:** HR Admin / Hiring Manager  

**Navigation:** `Recruitment` → `Selection & Offers` → tab **Decisions / Debriefs**

**Click:** **Record Selection Decision** → **Save Decision**

**Enter:**

- Decision → **Select**  
- Outcome classification → **Selected**  
- Decision reason → `Selected for manual acceptance hire`  
- Debrief notes → optional  

**Expected result:**

- Candidate is selected for offer  

**DO NOT CONTINUE IF:**

- Decision is Hold/Reject  

---

## STEP 10 — Create Offer Draft

**Login as:** HR Admin  

**Navigation:** `Recruitment` → `Selection & Offers` → tab **Offers** (Offer Desk)

**Click:** **New offer** → create draft

**Enter (required fields as shown):**

- Candidate application → EXIT ACCEPTANCE EMPLOYEE 01  
- **Employee Master vacant position / seat** → only if authority = `positions`  
- Employment type → e.g. Full time / Permanent (per UI)  
- Reporting manager → the manager who will later do Exit manager review  
- Joining date → today or recent past (simplifies later Exit LWD testing)  
- Response deadline → a few days ahead  
- Offered compensation + Currency  
- Offer template → pick an existing template  

**Expected result:**

- Offer draft exists  

**DO NOT CONTINUE IF:**

- Vacant seat required but missing  

---

## STEP 11 — Approve, Generate, Send Offer

**Login as:** HR Admin / Approver  

**Navigation:** Offer Desk → open the draft

**Click in order (exact labels):**

1. **Submit for approval** (if required)  
2. **Approve**  
3. **Generate final letter**  
4. **Send offer**

**Expected result:**

- Offer status progresses to sent/issued  
- Communication status may be queued/sent/failed — check UI honesty; do not assume mailbox delivery  

**Email / communication behavior (current):**

Recruitment uses a transactional outbox. Statuses you may see: **queued, pending, sent, failed, retrying, suppressed, disabled, skipped, cancelled**.  
There is **Retry failed delivery** on interviews/offers where applicable.  
This is **not** the Exit `delivery_unavailable` queue.

---

## STEP 12 — Record Offer Acceptance

**Login as:** HR Admin  

**Navigation:** Offer Desk → the sent offer

**Click:** **Record response**

**Enter:**

- Response → **Accepted**  
- Confirmation evidence / note → `Manual acceptance recorded for EXIT ACCEPTANCE EMPLOYEE 01`

**Expected result:**

- Offer accepted  
- **Start onboarding** becomes available  

---

## STEP 13 — Start Onboarding

**Login as:** HR Admin  

**Navigation:** Offer Desk  

**Click:** **Start onboarding** (then **Open onboarding** if prompted)

**Page:** `Recruitment` → `Onboarding` (H1: **Onboarding Control**)

**Expected result:**

- Onboarding record opens for this candidate  

---

## STEP 14 — Complete onboarding prerequisites

**Login as:** HR Admin  

**Navigation:** Onboarding Control → the onboarding record

**Do:**

- Complete / waive checklist items that are **not** locked identity/create tasks (documents, acknowledgements, handovers as shown)  
- Ensure joining date is valid  

**Expected result:**

- Readiness checklist progresses  
- Locked items remain: eFactor register/verify and Create Employee until identity is verified  

**DO NOT CONTINUE IF:**

- Blocking exceptions remain and you cannot waive with permission  

---

## STEP 15 — Verify exact eFactor / ERP identity

**Login as:** HR Admin  

**Navigation:** Onboarding → tab **eFactor**

**Click:** **Verify exact identity**

**Enter:**

- eFactor user ID → ID of your prepared test Factor user  
- Verified email → must match Factor **and** candidate email  
- Verified mobile → must match Factor **and** candidate mobile  

**Expected result:**

- Toast similar to **eFactor registration verified**  
- Identity status shows verified; Create Employee unlocks only after readiness approval  

**DO NOT CONTINUE IF:**

- Verification fails (mismatch / inactive / not unique)  
- You are tempted to type unmatched values — **STOP**

**Architecture check (confirmed in source):**

Unverified identity **must not** convert to Employee Master. Current code enforces this via readiness rule `identity` and `convertToEmployee` / handoff requiring Factor + ERP IDs.

---

## STEP 16 — Approve readiness → Create Employee

**Login as:** HR Admin  

**Navigation:** Onboarding Control footer

**Click:**

1. **Approve readiness** → confirm **Approve Readiness** / **Approve joining readiness?**  
2. **Create Employee** → confirm **Create employee?** / **Create Employee**

**Expected result:**

- Employee Master employee created  
- Message references employee # / legacy or positions completion note  

**DO NOT CONTINUE IF:**

- Create Employee remains disabled  
- Conversion says readiness not approved / identity incomplete  

---

## STEP 17 — Employee Master checkpoint

**Login as:** HR Admin  

**Navigation:** `Employees` → `Employee List` (Employee Directory)  
Open the employee **EXIT ACCEPTANCE EMPLOYEE 01** (details drawer/page as UI provides)

**Verify and record:**

| Check | Where / what |
|---|---|
| HRMS employee ID | Directory row / details header |
| Display name | `EXIT ACCEPTANCE EMPLOYEE 01` |
| Work email | `exit.acceptance.employee01@example.test` |
| Factor / eFactor link | Verified Factor user ID on record |
| Brand | Current HRMS brand |
| Branch / Department / Designation | Match offer |
| Position / seat | If positions authority |
| Reporting manager | Manager chosen on offer |
| Joining date | Offer joining date |
| Employment status / stage | Active / confirmed (or current active labels) |
| Active assignment | Present (positions) or legacy dimensions intact |
| HRMS access | Employee can later sign in; ERP module grant for HRMS expected after conversion path |

**Also useful:** `Employees` → `Organization` / `Positions & Workforce` to confirm seat occupancy if applicable.

**DO NOT CONTINUE IF:**

- Duplicate employee created  
- Factor ID missing  
- Wrong manager  

---

# PART B — Employee login & Resignation Request

## STEP 18 — Employee login checkpoint

**Login as:** Employee (Factor identity linked in Step 15)

**Navigation:** Open HRMS as that user

**Expected result:**

- Correct name shown  
- **Requests** visible  
- HR Admin / Recruitment / Exit Setup generally **hidden** (unless over-permissioned — note it)  
- **My Exit** hidden **or** empty with message that My Exit opens after conversion  

**Exact empty My Exit copy (current):**  
*My Exit is not available yet* / submit Exit/Resignation Request from Requests; My Exit opens after Manager or HR takes it into Exit Management.

**DO NOT CONTINUE IF:**

- Cannot authenticate  
- Already sees an active Exit case for this person  

---

## STEP 19 — Submit Resignation Request

**Login as:** Employee  

**Navigation:** Sidebar → **Requests** (`#requests`)

**Click:** Create / New request → type **Exit / Resignation**

**Enter:**

- Title → default **Exit / Resignation Request** is fine  
- **Reason for resignation** → `Personal reasons / career decision`  
- **Requested last working day** → choose a simple date (today or past for easiest later completion; or +7 days if you only want to exercise notice)  
- Attachment / reference → optional  
- Send request to → **Department Manager** (default for exit) or Auto HR Queue  

**Click:** **Submit Request**

**Expected result:**

| Item | Expected |
|---|---|
| Request exists | **YES** — status **Submitted** (`pending`) |
| Exit case | **NO** |
| My Exit active case | **NO** / still unavailable |
| Duplicate active resignation request | Blocked if already open |

**DO NOT CONTINUE IF:**

- An Exit case already appeared at submit (unexpected — STOP)  
- You entered toxic/harassment language (restart with personal reasons)

---

## STEP 20 — Take into Exit Management

**Login as:** Reporting Manager **or** HR Ops/Admin with convert permission (`exit.intake.convert` or request review scope)

**Navigation:** **Requests** → Inbox → filter Type/Status to find **Exit / Resignation** for EXIT ACCEPTANCE EMPLOYEE 01

**Click:** **Take into Exit Management**

**Modal:**

- Title: **Take into Exit Management**  
- Subtitle: *Creates an Exit case for review. This is not resignation approval.*  
- Note → `Acceptance convert to Exit`  
- Confirm → **Confirm**

**Then Click:** **Open Exit Case** (appears after convert) → opens `#exit-my-exit` / case workspace

**Expected result:**

| Item | Expected |
|---|---|
| Request status | **Converted to Exit Management** |
| Exit cases for this request | **Exactly one** |
| Exit type | Resignation |
| Exit status | **Pending Review** (`submitted`) |
| My Exit (employee) | **Available** after refresh/login |
| Duplicate convert | Returns same case (idempotent) |

**DO NOT CONTINUE IF:**

- Two Exit cases created  
- Request not linked  

---

# PART C — Exit workflow

## STEP 21 — Manager Review

**Login as:** Reporting Manager  

**Navigation:** `Exit Management` → **Case Queues** (`#exit-case-queues`) → **Manager Queue** (`#exit-manager-queue`)  
Or open case from **Open Exit Case**

**Page:** Case workspace → **Decision** tab / **Manager review** card

**Click:** fill form → **Submit Manager review**

**Enter:**

- Recommendation → **Recommend approval**  
- Proposed last working date → align with request LWD  
- Business impact → `Covered by team; acceptance test`  
- Knowledge-transfer owner → manager or assignee if required  
- Replacement required → unchecked (simplest)  
- Manager review summary → `Recommend approval for voluntary resignation`

**Expected result:**

- Manager review chip **Submitted**  
- Case progresses toward HR (status often **Manager Review** / onward depending on transitions)

**DO NOT CONTINUE IF:**

- Manager cannot see the case (wrong manager / scope)  
- Recommendation is not approval but you intended happy path  

---

## STEP 22 — HR Policy Review (separate from Approval)

**Login as:** HR Ops / HR Admin  

**Navigation:** `Exit Management` → **Case Queues** → **HR Case Inbox**  
Open the case → **Decision** tab → **HR policy review** card

**Click:** **Submit HR policy review** / **Submit HR review**

**Enter:**

- HR recommendation → **Approve**  
- Policy validation → **compliant**  
- Confidentiality → **standard**  
- Rehire eligibility → **eligible** (simplest)  
- HR review summary → `Policy OK — voluntary resignation acceptance test`

**Expected result:**

- HR review submitted  
- Approval readiness may still show blockers until notice LWD confirmed  

**Note:** **HR review** and **Approve exit** are **separate** steps/buttons in current UI.

---

## STEP 23 — Notice / LWD (simple path)

**Login as:** HR Ops / HR Admin  

**Navigation:** Case workspace → **Notice** tab → **Notice-period plan**

**Click:** **Save notice plan**

**Recommended simple values (avoid shortfall exceptions):**

| Field | Suggested |
|---|---|
| Notice start date | Same as requested LWD or today |
| Proposed last working date | Same as employee request |
| **Approved last working date** | **Same as proposed** (required for approval readiness) |
| Required notice days | `0` if policy allows for this test |
| Waived notice days | as needed so shortfall is not created |
| Shortfall / notice pay action | **No action** / `none` |
| Early release / leave options | Off |

**Expected result:**

- Notice plan saved  
- Approval readiness no longer blocks on “Approved last working date is not confirmed”

**DO NOT CONTINUE IF:**

- Shortfall validation errors appear — simplify dates/days; do not invent buyout unless ChatGPT guides  

---

## STEP 24 — Approve Exit

**Login as:** HR Approver / HR Admin with `exit.cases.approve`

**Navigation:** Case workspace  

**Click:** **Approve exit** (confirm modal **Approve exit case** if shown)

**Expected result:**

- Status → **Approved** (then often **Notice Active** after approval path)

**DO NOT CONTINUE IF:**

- Button shows **Complete reviews first** (locked) — finish Steps 21–23  

---

## STEP 25 — Start Offboarding

**Login as:** HR Ops / HR Admin  

**Navigation:** Case workspace  

**Click:** **Start offboarding**

**Expected result:**

- Status → **Offboarding Active**  
- Workbench / clearance tasks appear  

**Navigation for work:**

- `Exit Management` → **Offboarding Work** → **Workbench** (`#exit-offboarding-workbench`)  
- **Clearances** (`#exit-department-clearances`)

---

## STEP 26 — Knowledge Transfer

**Login as:** Manager / HR / assigned KT actors  

**Navigation:** Case workspace → **Handover** tab

**Do:**

- Create/save KT item(s) if UI prompts  
- Progress employee → recipient verify → manager sign-off until plan **completed** (or **waived** if policy/UI allows)

**Mandatory?**  
If the case has a required Knowledge Transfer workstream (`is_required=1`), readiness blocks until plan completed/waived. Complete it for this test.

**DO NOT CONTINUE IF:**

- KT remains incomplete and readiness later cites “Knowledge-transfer plan is incomplete”

---

## STEP 27 — Department Clearances / Offboarding tasks

**Login as:** Clearance owners / HR Ops  

**Navigation:**

- Case → **Clearance** tab  
- and/or **Department Clearances** / **Workbench**

**Click:** Complete mandatory tasks (Complete / update status). Use waiver only with proper request + separate approver if needed.

**System tasks note:**  
`hrms_access_cutoff` and exit closure confirmation are **system-orchestrated** at Complete Exit — do not expect to manually “finish” access cutoff as a normal clearance.

**Expected result:**

- Mandatory non-system tasks → completed/waived  

---

## STEP 28 — Exit Interview + privacy check

**Login as:** HR Ops  

**Navigation:** Case → **Interview** tab

**Click:** save/complete interview (Save interview control)

**Enter employee-visible answers** (examples):

- Overall experience → positive score  
- Primary reason → career growth / personal  
- Recommend employer → yes  
- What worked well / improve → short notes  

**HR-only fields (suffix · HR only):**

- HR confidential notes → `ACCEPTANCE HR-ONLY NOTE — not for employee`  
- HR rehire-related feedback → internal only  

**Privacy verification:**

1. Stay as HR — confirm HR-only fields visible.  
2. **Login as Employee** → **My Exit** → open case → Interview  
3. Confirm employee sees employee-visible answers **without** the HR-only confidential notes.

**DO NOT CONTINUE IF:**

- Employee can see HR confidential notes  

---

## STEP 29 — Documents

**Login as:** HR Ops  

**Navigation:** Case → **Documents** tab / Settlement & Closure documents area

**Do:**

- Create/release an employee-visible document if UI allows (e.g. relieving/acceptance metadata)  
- Have employee **acknowledge** if acknowledgement is created  

**DMS note (truthful):**  
Binary DMS storage is **not** fully integrated. Exit stores **document metadata** lifecycle. Do not expect a full DMS vault.

**Expected result:**

- At least one document in status generated/issued/released (needed for readiness documents gate)  
- Pending acknowledgements cleared  

---

## STEP 30 — Settlement coordination (external)

**Login as:** HR Ops  

**Navigation:**

- Case → **Settlement** tab  
- and/or `Exit Management` → **Settlement & Closure**

**Click:** **Request owner settlement** (optional probe)

**Expected current behavior:**

- Status chips may show **Integration Unavailable** / owner confirmation required  
- Requesting settlement reports that **no approved Finance/Payroll final-settlement API** is installed  
- **Do NOT** mark fake Finance payment as completed  

**What to do:**

- Document the blocker honestly  
- Continue completing Exit-owned tasks (KT, clearances, interview, documents, acks)  
- At readiness, expect Finance/Assets/Attendance owner gates unless your environment already has real owner signals  

---

## STEP 31 — Readiness inspection

**Login as:** HR Ops  

**Navigation:** Case workspace → **Closure** tab / readiness panel (and Complete exit availability)

**Actual readiness blockers from `ExitReadinessService` (when failing):**

1. Separation decision is not approved.  
2. Approved last working date has not been reached and immediate exit is not authorized.  
3. Mandatory offboarding tasks remain open.  
4. Knowledge-transfer plan is incomplete.  
5. Finance/Payroll settlement has not reached the required owner-confirmed state.  
6. Asset owner confirmation is missing.  
7. Attendance/Leave closure confirmation is missing.  
8. Required Exit documents are not generated by DMS.  
9. Required employee acknowledgements are pending.  
10. Employee has multiple active primary assignments; Employee Master review is required.

**DO NOT CONTINUE IF:**

- Readiness is unexpectedly fully green while Finance still shows Integration Unavailable (ask ChatGPT — may indicate environment-specific owner rows)  
- You are asked to fake Finance paid status  

---

## STEP 32 — Complete Exit (when ready)

**Login as:** HR Admin with `exit.cases.complete`

**Navigation:** Case workspace  

**Click:** **Complete exit**  

**Modal:** **Complete employee exit** — confirm Final last working date, Rehire eligibility, Final note → confirm

**Expected result (when readiness truly passes):**

- Status → **Completed**  
- Employee Master handoff runs  
- Brand-scoped **HRMS** module access suspended  
- Factor/ERP identity **remains**  

**If Complete is blocked:** STOP — paste readiness blockers to ChatGPT. Do not force SQL or fake owner APIs.

---

## STEP 33 — Post-completion Employee Master verification

**Login as:** HR Admin  

**Navigation:** `Employees` → `Employee List` → open EXIT ACCEPTANCE EMPLOYEE 01

**Verify:**

| Check | Expected |
|---|---|
| Separation / employment status | Resigned / separated outcome consistent with resignation |
| Exit / separation date | Approved LWD / exit_date set |
| Active primary assignment | Ended (not still active) |
| Position / seat | Released / no longer occupied by this employee (positions authority) |
| History | Employee row still exists (not deleted) |

---

## STEP 34 — Access post-exit verification

**Login as:** HR Admin (ERP access tools / module access view your org uses) **and** attempt employee HRMS login

**Verify:**

| Check | Expected |
|---|---|
| HRMS module grant for mapped brand | Suspended / ended |
| Factor / eFactor central identity | **Still present** — do **not** delete |
| Other ERP module grants (e.g. inventory) | Unchanged |
| Employee HRMS shell | Should no longer get normal HRMS access for that brand |

**DO NOT:**

- Delete Factor user  
- Globally disable the person across unrelated products  

---

## STEP 35 — Audit trail

**Login as:** HR Admin  

**Navigation:** `Exit Management` → **Exit Setup** / **Audit Log** (`#exit-audit-log`)  
Also case workspace → **Timeline**

**Click:** **Reload events**; search employee/case number

**Trace should include (titles vary):**

Request convert / case created → manager review → HR review → approval → notice → offboarding → access cutoff → completion

Also confirm on **Requests** that the resignation request remains **Converted to Exit Management** with link to the Exit case.

---

# Email / communication summary

| Area | Behavior |
|---|---|
| Recruitment interview/offer/onboarding mail | Outbox: queued/sent/failed/suppressed/disabled…; retry where offered |
| Exit notifications | Often queued as delivery unavailable without delivery adapter |
| Operator rule | Believe UI status; do not assume inbox delivery |

---

# Major stage checklist

1. Setup / vacancy  
2. Job (Hiring Request or Unplanned)  
3. Application + stages  
4. Interview + scorecard  
5. Selection decision  
6. Offer → approve → send → accept  
7. Onboarding + identity verify  
8. Create Employee + Employee Master check  
9. Employee login  
10. Resignation Request (no Exit yet)  
11. Take into Exit Management  
12. Manager review  
13. HR policy review  
14. Notice / LWD  
15. Approve exit  
16. Start offboarding  
17. KT + clearances + interview + documents  
18. Settlement coordination (external)  
19. Readiness  
20. Complete Exit (if unblocked)  
21. Post-exit Employee Master + access + audit  

**Total major stages: 21**

---

# Global STOP points (ask ChatGPT)

- Identity verify fails or Create Employee without verify  
- Duplicate employee or duplicate Exit case  
- Exit case exists **before** Take into Exit Management  
- Manager cannot see case  
- Approve exit locked behind “Complete reviews first”  
- Notice shortfall / invalid dates  
- Employee sees HR-only interview notes  
- Readiness green despite Integration Unavailable (unexpected)  
- Complete Exit succeeds but Factor identity was deleted (wrong)  
- HRMS access still fully active after successful completion  
- Unrelated ERP modules disabled  

---

# POTENTIAL ISSUES FOUND (source review — not fixed)

### ISSUE 1 — Exit completion blocked by external owner integrations

| Field | Value |
|---|---|
| Severity | P1 for **manual completion** in environments without Finance/Assets/Attendance adapters |
| Current behavior | `ExitReadinessService` requires Finance settlement (`approved`/`paid`/…), Assets, and Attendance/Leave owner statuses. UI **Request owner settlement** remains unavailable without adapter; statuses show Integration Unavailable |
| Expected for acceptance | Operator can walk Exit through offboarding/documents; **true Complete Exit** may remain blocked until owner systems confirm — this matches designed fail-closed behavior |
| Likely files | `app/Services/HRMS/Exit/ExitReadinessService.php`, `ExitSettlementIntegrationService.php`, Exit dashboard Settlement UI |
| Operator action | Do **not** fake paid settlement. Stop at readiness blockers and report them |

### ISSUE 2 — Model-level employee termination create may not equal UI policy

| Field | Value |
|---|---|
| Severity | P3 (out of scope for this voluntary resignation test) |
| Current behavior | UI paths emphasize request-first resignation and HR-created employer exits; service-layer create rules should be confirmed if testing termination later |
| Expected | Employee must not self-serve employer termination via My Exit |
| Likely files | Exit create APIs / My Exit capabilities |
| Operator action | Not part of this guide |

### ISSUE 3 — Recruitment email delivery is not guaranteed

| Field | Value |
|---|---|
| Severity | P3 / environment |
| Current behavior | Outbox may queue/fail/suppress; not the same as Exit `delivery_unavailable` |
| Expected | Operator checks UI delivery status; does not assume email arrived |
| Likely files | `RecruitmentCommunicationOutboxService.php` |

---

## Related Exit freeze report

For Exit module readiness context:  
`docs/exit_management/EXIT_MANAGEMENT_FINAL_END_TO_END_STABILIZATION_REPORT.md`

---

**End of guide.** No source changes. No database changes. No test records created by this documentation task.
