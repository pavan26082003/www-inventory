# HR Cases / Employee Relations — Real-Scenario Functional UAT Report

**Date:** 2026-08-08  
**Prefix:** `HRCASE-REAL-UAT-20260808-`  
**Runner:** `tests/hr_cases/run_hr_cases_real_scenario_uat.php`  
**Evidence:** `writable/hr-cases-real-uat/latest.json`

---

## SECTION 1 — FINAL VERDICT

```text
PASS WITH EXTERNAL DEPENDENCIES — READY FOR MANUAL ACCEPTANCE
```

The module can represent, investigate, escalate, decide, and close realistic Employee Relations cases across the seeded case types. Exit referral, Requests conversion, confidentiality, approval chains, absconding contact attempts, and toxic-colleague dual-process behaviour were exercised end-to-end on temporary fixtures.

External dependency: **PIP** remains `coordination_pending` (no PIP module). Outbound notification delivery stays honest (`delivery_unavailable` / queued — no fake send).

This is **not** a claim of finished browser acceptance. The next step is human manual acceptance on a smaller representative set.

---

## SECTION 2 — CASE TYPE COVERAGE

| Case type | Created | Triaged | Investigated | Decision | Approval | Outcome | Exit/PIP Link | Result |
| --------- | ------- | ------- | ------------ | -------- | -------- | ------- | ------------- | ------ |
| grievance | Y | Y | Y | Y | Y (medium) | partially_substantiated / coaching | none | PASS |
| workplace_conflict | Y | Y | Y | Y | Y (high) | written_warning; mediation; inconclusive/monitoring | related_exit (Alice); no Bob Exit in A | PASS |
| bullying | Y | Y | Y | Y | Y (high) | substantiated / written_warning | none | PASS |
| harassment | Y | Y | Y | Y | Y (critical 3-level) | substantiated / final_warning | none | PASS |
| misconduct | Y | Y | Y | Y | Y | separation → Bob Exit | exit referral | PASS |
| disciplinary | Y | Y | Y | Y | Y | termination → Exit | exit referral | PASS |
| policy_violation | Y | Y | Y | Y | low/medium | unsubstantiated / no_action | none | PASS |
| manager_conduct | Y | Y | Y | Y | Y | substantiated / written_warning | none; subject manager denied | PASS |
| employee_conduct | Y | Y | Y | Y | Y | final_warning; pip_referral | PIP coordination_pending | PASS |
| absconding_investigation | Y | Y | Y | Y | Y | absconding → Exit; return → no Exit | exit / none | PASS |
| attendance_behaviour | Y | Y | Y | Y | low (0 levels) | coaching | none | PASS |
| retaliation | Y | — | — | — | — | linked related_case to original | none | PASS |
| workplace_environment | Y | — | — | — | — | multi-affected; Exit interview create/link | related Exit + related case | PASS |
| other_hr_concern | Y | Y | — | — | — | cancelled (not unsubstantiated) | none | PASS |

---

## SECTION 3 — REALISTIC SCENARIO COVERAGE

| Scenario | Status | Notes |
| -------- | ------ | ----- |
| CASE_01 Employee grievance | PASS | Closed with coaching; no Exit/PIP; manager subject denied manager scope |
| CASE_02 Toxic colleague A+B | PASS | Alice Exit continues; Variant A no Bob Exit; Variant B separate Bob Exit |
| CASE_03 Bullying | PASS | Written warning; no Exit/PIP |
| CASE_04 Harassment HC | PASS | API deny for employee/manager/normal HR/no-perm; confidential actor OK; list no leak |
| CASE_05 Manager conduct | PASS | Accused manager access + self-approval denied |
| CASE_06 Misconduct final warning | PASS | No automatic Exit |
| CASE_07 Serious misconduct → termination | PASS | Exit only after approved separation; reason high-level only |
| CASE_08 Unsubstantiated / no action | PASS | |
| CASE_09 Mediation | PASS | No Exit |
| CASE_10 Retaliation linked | PASS | Separate case + related link; subject does not gain confidential access |
| CASE_11 Related repeat cases | PASS | Closing/cancelling one does not close others |
| CASE_12 Duplicate close + link | PASS | Duplicate cancelled; original remains; audit retained |
| CASE_13 Awaiting information | PASS | awaiting_response → investigation without recreate |
| CASE_14 Witness statements | PASS | Individual requests; list APIs omit body dump |
| CASE_15 COI / reassignment | PASS | Investigator reassigned; subject/reporter approval denied |
| CASE_16 Low severity | PASS | 0 extra approval levels |
| CASE_17 Medium approval | PASS | Finalize before approval blocked |
| CASE_18 High sequential | PASS | Skip Level 1 denied |
| CASE_19 Critical 3-level | PASS | Premature finalize blocked |
| CASE_20 Hold / resume | PASS | Restored investigation; unauthorized blocked at access layer |
| CASE_21 Overdue SLA | PASS | Escalation row; no fake delivered email |
| CASE_22 Absconding → Exit | PASS | 3 contact attempts; Exit type absconding after approval |
| CASE_23 Absconding return | PASS | No Exit |
| CASE_24 PIP referral | EXTERNAL | `coordination_pending`, linked_entity_id=0 |
| CASE_25 Coaching only | PASS | No PIP/Exit |
| CASE_26 Exit interview → HR Case | PASS | New case + link; original allegation preserved |
| CASE_27 Anonymous reporter | FUTURE_ENHANCEMENT | Not in schema |
| CASE_28 Multiple subjects | PARTIAL | Participants A+B OK; Exit referral uses `primary_subject` only |
| CASE_29 Multiple affected | PASS | |
| CASE_30 Cross-brand subject | PASS | Create + addParticipant denied |
| CASE_31 Duplicate Exit referral | PASS | Idempotent existing Exit |
| CASE_32 Request convert twice | PASS | One HR Case |
| CASE_33 Cancelled | PASS | Terminal; ≠ unsubstantiated |
| CASE_34 Closed illegal updates | PASS | Finding/decision/Exit rejected |
| CASE_35 Executive HC | PASS | List + direct ID deny for normal HR; confidential OK |
| CASE_36 Reassignment audit | PASS | |
| CASE_37 Inconclusive / monitoring | PASS | |
| CASE_38 Partially substantiated | PASS | Finding ≠ action |
| CASE_39 Evidence multi-stage | PASS | |
| CASE_40 Link Exit no type change | PASS | Resignation remains resignation |

**Assertion totals (runner):** 44 PASS / 0 FAIL  
**Scenarios:** 37 PASS · 1 EXTERNAL · 1 FUTURE_ENHANCEMENT · 1 PARTIAL · 0 FAIL

---

## SECTION 4 — DECISION / OUTCOME COVERAGE

| Outcome / action | Result |
| ---------------- | ------ |
| substantiated | PASS |
| partially_substantiated | PASS |
| unsubstantiated | PASS |
| inconclusive | PASS |
| no_action | PASS |
| coaching | PASS |
| mediation | PASS |
| counseling | PASS |
| informal_warning | PASS |
| written_warning | PASS |
| final_warning | PASS |
| monitoring | PASS |
| further_investigation | PASS |
| disciplinary_recommendation | PASS |
| separation / termination | PASS |
| absconding | PASS |
| pip_referral | PASS (EXTERNAL coordination_pending) |
| cancelled | PASS |
| duplicate (cancel + link) | PASS |
| training | NOT explicitly exercised as action code (free-text action_code supports it) |
| transfer/reassignment recommendation | NOT explicitly exercised (free-text action_code supports it) |

Findings and actions are separate tables/fields; cases can close with `no_action`.

---

## SECTION 5 — ESCALATION / APPROVAL

| Area | Result |
| ---- | ------ |
| Low → 0 approval levels | PASS |
| Medium → 1 level; early finalize blocked | PASS |
| High → 2 levels; skip Level 1 denied | PASS |
| Critical → 3 levels; sequential + audit | PASS |
| Self-approval (subject/reporter/affected) | PASS denied |
| Conflict of interest flag + participant | PASS denied |
| Overdue triage escalation row | PASS |
| Hold / resume prior state | PASS |

---

## SECTION 6 — CONFIDENTIALITY

| Level | Who sees | Who denied |
| ----- | -------- | ---------- |
| standard | HR ops / investigator with view | no-perm |
| restricted | owner/investigator or `hr_cases.confidential.view` | manager-as-subject; normal HR without confidential.view for HC paths |
| highly_confidential | confidential.view / assigned owner-investigator | employee (findings), manager, normal HR list+direct, no-perm |

Payload checks used `assertAccess` + workspace/list APIs (not UI-only hiding). Statement list metadata does not dump `body_text`.

---

## SECTION 7 — REQUESTS / PIP / EXIT INTEGRATIONS

| Integration | Status |
| ----------- | ------ |
| Requests → HR Case | PASS (complaint_request convert idempotent) |
| HR Case → PIP | EXTERNAL (`coordination_pending`, entity id 0) |
| HR Case → Exit | PASS (only after approved separation/absconding/termination action) |
| Exit Interview → HR Case | PASS (`createFromExit` + related link) |
| HR Case ↔ existing Exit | PASS (`related_exit` does not change Exit type) |

---

## SECTION 8 — TOXIC COLLEAGUE FULL SCENARIO

1. **Alice** submitted `exit_request` (workplace conflict / toxic colleague).  
2. HR converted via Exit intake → **Alice Exit** (`resignation`) created; request `converted_to_exit`.  
3. **Variant A:** HR Case (workplace_conflict) reporter Alice / subject Bob, linked to Alice Exit as `related_exit`. Finding did not justify Bob separation → written warning → closed. **Bob Exit count = 0.** Alice Exit remained `resignation`.  
4. **Variant B:** Separate misconduct case on Bob → approved `separation` → **new Bob Exit** (`termination`).  
5. **Alice Exit ID ≠ Bob Exit ID.** Both can link to HR Case roles (`related_exit` vs `exit_referral`). Confidential investigation detail was not copied into Exit reason fields.

---

## SECTION 9 — ABSCONDING FULL SCENARIO

**Confirmed path (CASE_22):**  
Case type `absconding_investigation` → investigation → contact attempts (phone/email/message with datetime, channel, result, notes) → finding substantiated → high-severity approvals → action `absconding` → Exit referral with `exit_type=absconding`. Exit **not** creatable before approved separation action.

**Return-to-work path (CASE_23):**  
Contact reached → finding unsubstantiated → `no_action` → closed → **no Exit**.

---

## SECTION 10 — DEFECTS FOUND AND FIXED

### P0 — Cross-brand participant linkage allowed

- **Scenario:** CASE_30  
- **Expected:** Deny other-brand subject/participant  
- **Actual:** `addParticipant` / `createCase` accepted foreign `user_id`  
- **Root cause:** No brand check on participant users  
- **Files:** `app/Models/HRMS/HrCases/HrCaseModel.php` (`assertUserInBrand` on create, addParticipant, assignment)  
- **Fix:** Reject when `hrms_users.brand_id !== case brand_id`  
- **Retest:** CASE_30 PASS  

### P1 — Approval Level skip possible

- **Scenario:** CASE_18  
- **Expected:** Level 2 cannot approve while Level 1 pending  
- **Actual:** Explicit `approval_id` for Level 2 succeeded  
- **Root cause:** `decideApproval` did not enforce lower-level completion  
- **File:** `app/Services/HRMS/HrCases/HrCaseDecisionService.php`  
- **Fix:** Block when any lower `approval_level` is still `pending` or `rejected`  
- **Retest:** CASE_18 PASS  

### P2 — Exit UI UAT nav expectations stale vs data-aware My Exit

- **Scenario:** Exit authenticated UI regression  
- **Expected (old test):** My Exit visible for employee/manager/HR Admin with self view  
- **Actual:** My Exit hidden until actor has an Exit case (accepted request-first product rule)  
- **File:** `tests/exit_management/run_exit_management_authenticated_ui_uat.php`  
- **Fix:** Align expected matrix `my_exit=false` before fixture cases exist  
- **Retest:** Exit UI UAT 39 PASS / 0 FAIL  

---

## SECTION 11 — DATA INTEGRITY

Prefix sweep before cleanup:

- No duplicate `is_current` findings on UAT cases  
- No duplicate `exit_referral` links  
- No cross-brand participants on prefix cases  
- No orphan evidence titled with prefix  

After cleanup: all counts **0** (cases, requests, Exit fixtures, users).

---

## SECTION 12 — REMAINING LIMITATIONS

### HR CASE DEFECT / PRODUCT LIMIT

- **Multi-subject Exit referral** targets `primary_subject_user_id` only. Subject B-only Exit requires reassignment of primary subject first (CASE_28 PARTIAL).  
- State machine `resume` is permission-agnostic; **API** enforces via permissions + `assertAccess` (documented in CASE_20).

### EXTERNAL DEPENDENCY

- PIP module absent → `coordination_pending`  
- Outbound email/SMS adapter absent → no successful delivery claimed  

### FUTURE ENHANCEMENT

- Anonymous / unknown reporter intake  
- First-class action catalog UI for training / transfer (backend free-text codes already accept them)  
- Subject-scoped Exit referral selection among multiple subjects  

---

## SECTION 13 — CLEANUP

```text
Remaining HRCASE-REAL-UAT cases = 0
Remaining requests = 0
Remaining Exit fixtures = 0
Remaining users = 0
Unexpected real-data modifications = 0
```

Department `manager_user_id` used for CASE_05 was restored after the run.

---

## SECTION 14 — FINAL REGRESSION

| Suite | Result |
| ----- | ------ |
| `run_hr_cases_real_scenario_uat.php` | **44 PASS / 0 FAIL** |
| `run_hr_cases_audit.php` | **6 PASS / 0 FAIL** |
| `run_hr_cases_security_uat.php` | **9 PASS / 0 FAIL** |
| `run_hr_cases_uat.php` | **23 PASS / 0 FAIL** |
| `run_exit_request_intake_uat.php` | **24 PASS / 0 FAIL** |
| `run_exit_management_authenticated_ui_uat.php` | **39 PASS / 0 FAIL** |
| `run_exit_management_full_uat.php` | **47 PASS / 0 FAIL** |
| `run_exit_management_audit.php` | **26 PASS / 0 FAIL** |

---

## MOST IMPORTANT FINAL QUESTION

> Can the current HR Cases module represent, investigate, escalate, decide and close the realistic Employee Relations cases an enterprise HR team encounters, while correctly referring cases to Exit/PIP when required?

```text
YES, WITH LISTED EXTERNAL DEPENDENCIES
```

**Why:** Forty real scenarios were processed through governed workflows with temporary personas. Grievance, bullying, harassment, manager conduct, misconduct, disciplinary termination, absconding (confirm + return), toxic-colleague dual Exit/ER ownership, approvals by severity, confidentiality, Requests conversion, and Exit linkages behaved correctly. PIP referral is truthful but incomplete until a PIP module exists. Anonymous intake and multi-subject Exit targeting remain known gaps, not blockers for manual acceptance of the current baseline.

---

**STOP.** Next phase: human manual browser acceptance (grievance, toxic colleague + resignation, manager misconduct, serious misconduct → termination, absconding → Exit, highly confidential, multi-level approval, unsubstantiated/no-action).
