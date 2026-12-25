# Manual UAT — Start Here

Login: `http://localhost/index.php/signin`  
Password (all personas): `ManualUat!Hr08`

Guides: `MANUAL_UAT_ACCESS.md` · `MANUAL_UAT_CASES.md` · `MANUAL_UAT_NAVIGATION.md`

**Do not delete this dataset until testing is explicitly complete.**

## Recommended order

### 0. Navigation / persona visibility
- Login: `NoAccess`, `Alice`, `Manager`, `HROps`, `Investigator`, `ConfidentialHR`, `HRAdmin`
- Page: HRMS Admin shell
- Expect simplified Employee Relations (max 5 items): Overview · Cases · Investigations · Decisions & Actions · Administration
- Expect: NoAccess has no Employee Relations; Alice has no ER until a self-visible case exists (Requests still visible); HRAdmin may see Administration

### 1. Employee grievance
- Login: **Alice** (`hrcase_manual_uat_20260808_alice@example.test`)
- Page: Requests
- Case: _(none yet)_ — `READY_FOR_EMPLOYEE_INTAKE`
- Next: Submit Grievance / HR Concern → then HROps convert to HR Case → triage → … → coaching → close

### 2. Toxic colleague + resignation
- Login: **Alice**
- Page: Requests → Resignation (workplace conflict / toxic colleague)
- Case: _(none yet)_ — `READY_FOR_DUAL_INTAKE`
- Next: HROps Take into Exit (Alice resignation). Separately create/convert HR Case reporter Alice / subject Bob. Confirm no Bob Exit yet.

### 3. Complaint against manager
- Login: **HROps** (also try **SubjectManager** — expect deny)
- Page: Employee Relations → **Cases** → Needs Intake
- Case: `ERC-2026-005145` — `READY_FOR_TRIAGE`
- Next: Assign Investigator; confirm SubjectManager cannot open/approve

### 4. Serious misconduct → termination
- Login: **Investigator**
- Page: Employee Relations → **Investigations** / open case
- Case: `ERC-2026-005146` — `READY_FOR_FINDING`
- Next: Finding substantiated → separation → Approver chain → Refer to Exit (Bob termination). Confirm Exit did not exist before referral.

### 5. Absconding
- Login: **HROps** / **Investigator**
- Page: open case
- Case: `ERC-2026-005147` — `READY_FOR_CONTACT_ATTEMPTS` (1 attempt preloaded)
- Next: Add attempts → finding → approval → absconding action → Exit referral

### 6. Highly confidential
- Login: compare **Alice / Manager / NormalHR / HROps / ConfidentialHR / Investigator / NoAccess**
- Page: Employee Relations → Cases / open case (or try list search)
- Case: `ERC-2026-005148` — `READY_FOR_CONFIDENTIALITY_TEST`
- Next: Confirm only ConfidentialHR (and HRAdmin via manage) receive sensitive allegation content

### 7. Critical multi-level approval
- Login: **Approver2** first (expect block), then **Approver1** → **Approver2** → **Approver3**
- Page: Employee Relations → **Decisions & Actions** / open case
- Case: `ERC-2026-005149` — `READY_FOR_APPROVAL_LEVEL_1`
- Next: Sequential approvals only; do not finalize until Level 3 complete

### 8. Unsubstantiated → no action
- Login: **Investigator** / **HROps**
- Page: open case
- Case: `ERC-2026-005150` — `READY_FOR_FINDING`
- Next: Finding=unsubstantiated → Action=no_action → resolved → closed (no PIP/Exit)

### Optional — Multi-subject UI
- Case: `ERC-2026-005151` — `KNOWN_LIMITATION_DEMO`
- Inspect participants only; Exit referral uses primary subject.

---

Cleanup later (only when you say testing is complete):
`php tests/hr_cases/cleanup_hr_cases_manual_uat.php`
