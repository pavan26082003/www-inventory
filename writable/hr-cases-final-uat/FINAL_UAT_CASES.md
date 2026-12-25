# HR Cases Manual UAT — Case Manifest

**Prefix:** `HRCASE-FINAL-UAT-20260808-ce48d5-`

## MANUAL CASE 1

- **Manifest state:** `READY_FOR_EMPLOYEE_INTAKE`
- **Case number:** `— (not created)`
- **Case id:** `—`
- **Type:** grievance (via Requests)
- **Title:** (not created — Alice will submit via Requests)
- **Reporter:** HRCASE-FINAL-UAT-20260808-ce48d5-Alice
- **Subject(s):** HRCASE-FINAL-UAT-20260808-ce48d5-Manager (suggested)
- **Severity:** —
- **Confidentiality:** —
- **Current status:** `NOT_CREATED`
- **Next persona:** `alice`
- **Expected next action:** Login as Alice → Requests → create Grievance / HR Concern
- **Must NOT yet exist:**
  - HR Case for this grievance
  - Exit for Alice

## MANUAL CASE 2

- **Manifest state:** `READY_FOR_DUAL_INTAKE`
- **Case number:** `— (not created)`
- **Case id:** `—`
- **Type:** resignation Request + workplace conflict HR Case (manual)
- **Title:** (not created — Alice resignation + Bob ER case to be created manually)
- **Reporter:** HRCASE-FINAL-UAT-20260808-ce48d5-Alice
- **Subject(s):** HRCASE-FINAL-UAT-20260808-ce48d5-Bob (for HR Case)
- **Severity:** —
- **Confidentiality:** —
- **Current status:** `NOT_CREATED`
- **Next persona:** `alice`
- **Expected next action:** Login as Alice → Requests → Resignation (toxic colleague). Then HROps: Take into Exit + create/convert HR Case (subject Bob).
- **Must NOT yet exist:**
  - Alice Exit
  - Alice resignation Request
  - Bob Exit
  - Bob HR Case from this flow

## MANUAL CASE 3

- **Manifest state:** `READY_FOR_TRIAGE`
- **Case number:** `ERC-2026-005200`
- **Case id:** `5200`
- **Type:** manager_conduct
- **Title:** HRCASE-FINAL-UAT-20260808-ce48d5-MC3 Complaint against SubjectManager
- **Reporter:** HRCASE-FINAL-UAT-20260808-ce48d5-Alice
- **Subject(s):** HRCASE-FINAL-UAT-20260808-ce48d5-SubjectManager
- **Owner:** HRCASE-FINAL-UAT-20260808-ce48d5-HROps
- **Severity:** high
- **Confidentiality:** restricted
- **Current status:** `triage`
- **Next persona:** `hr_ops`
- **Expected next action:** Login as HROps → Employee Relations → HR Case Inbox → open case → assign Investigator; verify SubjectManager denied
- **Must NOT yet exist:**
  - Final finding
  - Approvals finalized
  - Exit

## MANUAL CASE 4

- **Manifest state:** `READY_FOR_FINDING`
- **Case number:** `ERC-2026-005201`
- **Case id:** `5201`
- **Type:** misconduct
- **Title:** HRCASE-FINAL-UAT-20260808-ce48d5-MC4 Serious misconduct Bob
- **Reporter:** HRCASE-FINAL-UAT-20260808-ce48d5-Manager
- **Subject(s):** HRCASE-FINAL-UAT-20260808-ce48d5-Bob
- **Owner:** HRCASE-FINAL-UAT-20260808-ce48d5-HROps
- **Investigator:** HRCASE-FINAL-UAT-20260808-ce48d5-Investigator
- **Severity:** high
- **Confidentiality:** restricted
- **Current status:** `investigation`
- **Next persona:** `investigator`
- **Expected next action:** Login as Investigator → open case → Record finding (substantiated) → separation recommendation → Approvers → Refer to Exit
- **Must NOT yet exist:**
  - Final finding
  - Finalized decision
  - Bob Exit

## MANUAL CASE 5

- **Manifest state:** `READY_FOR_CONTACT_ATTEMPTS`
- **Case number:** `ERC-2026-005202`
- **Case id:** `5202`
- **Type:** absconding_investigation
- **Title:** HRCASE-FINAL-UAT-20260808-ce48d5-MC5 Absconding investigation
- **Reporter:** HRCASE-FINAL-UAT-20260808-ce48d5-HROps
- **Subject(s):** HRCASE-FINAL-UAT-20260808-ce48d5-AbscondingEmployee
- **Owner:** HRCASE-FINAL-UAT-20260808-ce48d5-HROps
- **Investigator:** HRCASE-FINAL-UAT-20260808-ce48d5-Investigator
- **Severity:** high
- **Confidentiality:** restricted
- **Current status:** `investigation`
- **Next persona:** `hr_ops`
- **Expected next action:** Add contact attempts 2–3 → finding → approval → absconding action → Exit referral
- **Must NOT yet exist:**
  - Exit for AbscondingEmployee
  - Finalized absconding decision
- **Contact attempts preloaded:** 1

## MANUAL CASE 6

- **Manifest state:** `READY_FOR_CONFIDENTIALITY_TEST`
- **Case number:** `ERC-2026-005203`
- **Case id:** `5203`
- **Type:** harassment
- **Title:** HRCASE-FINAL-UAT-20260808-ce48d5-MC6 Highly confidential harassment
- **Reporter:** HRCASE-FINAL-UAT-20260808-ce48d5-Alice
- **Subject(s):** HRCASE-FINAL-UAT-20260808-ce48d5-HCSubject
- **Owner:** HRCASE-FINAL-UAT-20260808-ce48d5-ConfidentialHR
- **Investigator:** HRCASE-FINAL-UAT-20260808-ce48d5-ConfidentialHR
- **Severity:** critical
- **Confidentiality:** highly_confidential
- **Current status:** `assigned`
- **Next persona:** `confidential_hr`
- **Expected next action:** Compare access: Alice, Manager, NormalHR, HROps, ConfidentialHR, Investigator, NoAccess
- **Must NOT yet exist:**
  - Sensitive payload for NormalHR / Manager / NoAccess

## MANUAL CASE 7

- **Manifest state:** `READY_FOR_APPROVAL_LEVEL_1`
- **Case number:** `ERC-2026-005204`
- **Case id:** `5204`
- **Type:** disciplinary
- **Title:** HRCASE-FINAL-UAT-20260808-ce48d5-MC7 Critical multi-level approval
- **Reporter:** HRCASE-FINAL-UAT-20260808-ce48d5-Manager
- **Subject(s):** HRCASE-FINAL-UAT-20260808-ce48d5-Bob
- **Owner:** HRCASE-FINAL-UAT-20260808-ce48d5-HROps
- **Investigator:** HRCASE-FINAL-UAT-20260808-ce48d5-Investigator
- **Severity:** critical
- **Confidentiality:** restricted
- **Current status:** `decision_pending`
- **Next persona:** `approver1`
- **Expected next action:** Try Approver2 first (expect block) → Approver1 → Approver2 → Approver3 → finalize
- **Must NOT yet exist:**
  - Any approved approval row
  - Finalized decision
  - Exit
- **Approvals (all pending):**
  - Level 1 id=100 status=pending approver_user_id=1250
  - Level 2 id=101 status=pending approver_user_id=1251
  - Level 3 id=102 status=pending approver_user_id=1252

## MANUAL CASE 8

- **Manifest state:** `READY_FOR_FINDING`
- **Case number:** `ERC-2026-005205`
- **Case id:** `5205`
- **Type:** policy_violation
- **Title:** HRCASE-FINAL-UAT-20260808-ce48d5-MC8 Policy violation — ready for unsubstantiated
- **Reporter:** HRCASE-FINAL-UAT-20260808-ce48d5-Manager
- **Subject(s):** HRCASE-FINAL-UAT-20260808-ce48d5-Bob
- **Owner:** HRCASE-FINAL-UAT-20260808-ce48d5-HROps
- **Investigator:** HRCASE-FINAL-UAT-20260808-ce48d5-Investigator
- **Severity:** low
- **Confidentiality:** standard
- **Current status:** `investigation`
- **Next persona:** `investigator`
- **Expected next action:** Finding=unsubstantiated → Action=no_action → resolved → closed (no PIP/Exit)
- **Must NOT yet exist:**
  - PIP link
  - Exit link
  - Disciplinary action

## MANUAL CASE 9 (optional)

- **Manifest state:** `KNOWN_LIMITATION_DEMO`
- **Case number:** `ERC-2026-005206`
- **Case id:** `5206`
- **Type:** misconduct
- **Title:** HRCASE-FINAL-UAT-20260808-ce48d5-MC9 Multi-subject KNOWN_LIMITATION_DEMO
- **Reporter:** HRCASE-FINAL-UAT-20260808-ce48d5-Alice
- **Subject(s):** HRCASE-FINAL-UAT-20260808-ce48d5-MultiSubjectA (primary) + MultiSubjectB (participant)
- **Severity:** medium
- **Confidentiality:** restricted
- **Current status:** `submitted`
- **Next persona:** `hr_ops`
- **Expected next action:** Inspect UI participant list only. Do NOT Exit-refer unless testing primary_subject limitation.
- **Must NOT yet exist:**
  - Exit (unless you intentionally test limitation)
