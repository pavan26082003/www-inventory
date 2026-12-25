# HR Cases — Enterprise Implementation Report

**Date:** 2026-08-07  
**Project:** `C:\Program Files\Ampps\www` (live)  
**UAT prefix:** `HRCASE-UAT-20260807-`  
**Scale prefix:** `HRCASE-SCALE-20260807-`

---

## 1. Final verdict

```text
READY WITH EXTERNAL DEPENDENCIES
```

HR Cases / Employee Relations is operationally coherent: governed state machine, confidentiality redaction, request intake conversion, Exit referral, absconding contact trail, and toxic-colleague dual-track (Exit continues while ER investigates). External blockers that remain truthful and must not be faked:

| Dependency | Status | Honest behavior |
|---|---|---|
| PIP module | **Missing** | `referToPip` returns `coordination_pending` link only (`linked_entity_id=0`) |
| Notification delivery adapter | **Unavailable** | Queue rows persist as `delivery_unavailable` |

---

## 2. Capability matrix

| Capability | Status | Verification |
|---|---|---|
| Case create with `ERC-YYYY-######` number | COMPLETE | UAT `CREATE_CASE_ERC` |
| Triage → assigned → investigation | COMPLETE | UAT path |
| Participants (reporter, subject, affected) | COMPLETE | Auto on create + assign |
| Evidence metadata (no body dump in list APIs) | COMPLETE | Investigation service |
| Statements request / submit | COMPLETE | Metadata omits `body_text` on read helpers |
| Findings | COMPLETE | Current-flagged finding rows |
| Recommendation + severity approval chain + finalize | COMPLETE | Medium = 1 level (UAT) |
| PIP referral | COMPLETE (external) | `coordination_pending` |
| Exit referral after approved separation | COMPLETE | Requires finalized separation/absconding action |
| Toxic colleague Variant A (Alice Exit + Bob ER, no Bob Exit) | COMPLETE | UAT |
| Toxic colleague Variant B (Bob Exit ≠ Alice Exit, both linked) | COMPLETE | UAT |
| Absconding investigation + contact attempts + Exit | COMPLETE | UAT |
| Confidentiality redaction (employee mode) | COMPLETE | Allegation/findings stripped |
| Cross-brand isolation | COMPLETE | `getCaseStrict` brand-scoped |
| Request → HR Case convert (idempotent) | COMPLETE | `source_request_id` + linked module |
| Pagination | COMPLETE | `per_page` capped |
| Security intents (self / manager-subject / investigator / HC / self-approve) | COMPLETE | Security UAT 9/9 |
| Schema + illegal transition + unique case number | COMPLETE | Audit UAT 6/6 |
| Scale fixtures + measured timings | COMPLETE | Scale report |
| Requests UI convert-to-HR-case affordance | COMPLETE | Light patch on `requests.php` |

---

## 3. State machine

Canonical statuses:

```text
draft → submitted → triage → assigned → investigation
  ↔ awaiting_response → decision_pending → action_pending → resolved → closed
```

Side flows:

```text
* → on_hold → resume_to prior (governed)
* → cancelled (from non-terminal where mapped)
closed / cancelled = terminal
```

Illegal jumps (e.g. `submitted → closed`) are rejected by `HrCaseStateMachineService`.

---

## 4. Case types

Seeded global types (`brand_id=0`) include: grievance, workplace_conflict, bullying, harassment, misconduct, disciplinary, policy_violation, manager_conduct, employee_conduct, **absconding_investigation**, attendance_behaviour, retaliation, workplace_environment, other_hr_concern.

Defaults carry confidentiality, severity, SLA hours, and PIP/Exit referral flags.

---

## 5. Permissions

Resolver: `HrCasePermissionResolver` — view-only keys never authorize mutations.

| Intent family | Keys (representative) |
|---|---|
| Self | `hr_cases.self.create`, `hr_cases.self.view` |
| Manager | `hr_cases.manager.create`, `hr_cases.manager.view` |
| Ops | `hr_cases.triage`, `assign`, `investigate`, `decide`, `approve` |
| Confidential | `hr_cases.confidential.view` (required for restricted/HC full access) |
| Referrals | `hr_cases.exit_referral`, `hr_cases.pip_referral` |
| Admin | `hr_cases.manage`, `settings.manage`, `audit.view`, `insights.view` |

Scope modes: `full` / `manager` / `self` / `none`. Manager who is the case subject is denied. Investigators without assignment are denied when access is asserted on the investigator path.

---

## 6. Confidentiality

Levels: `standard`, `restricted`, `highly_confidential`.

- List/workspace redaction strips allegation/findings for unauthorized and employee modes.
- `highly_confidential` requires `hr_cases.confidential.view` (or owner/investigator exception in full mode).
- Exit referral copies high-level reason only — never allegation body.

---

## 7. SLA

- Due dates seeded from `hrms_hr_case_sla_rules` + type defaults on create (`due_at`, `investigation_due_at`, `decision_due_at`).
- Escalation service / `hrms_hr_case_escalations` for overdue handling.
- Dashboard overdue count uses `due_at < NOW()` for open statuses.

---

## 8. Approval

Severity → levels (`HrCaseDecisionService::approvalLevelsForSeverity`):

| Severity | Levels |
|---|---|
| low | 0 |
| medium | 1 |
| high | 2 |
| critical | 3 |

Self-approval blocked: subject / reporter / affected cannot approve. Conflict-of-interest flag further restricts participant approvers.

---

## 9. Requests / Exit / PIP integration

### Requests → HR Case

- Types: `hr_case_request`, `grievance_request`, `complaint_request`
- Service: `HrCaseRequestIntakeService::convertRequestToHrCase`
- Route: `POST hrms/admin/requests/convert-to-hr-case`
- Idempotent via `source_request_id` unique index + linked_module=`hr_cases`
- Status prefers `converted_to_hr_case` when enum supports it (`database/hr_cases/03-request-status.sql`); else `approved` + link

### Exit

- `referToExit` creates Exit for **primary subject** only after finalized separation/absconding/dismissal decision+action
- `createFromExit` opens parallel ER case without stopping Exit
- Toxic colleague: Alice Exit and Bob Exit remain distinct records

### PIP

- No PIP module installed
- `referToPip` → link `pip_referral` with status **`coordination_pending`**

---

## 10. Toxic-colleague scenario

| Variant | Behaviour | UAT |
|---|---|---|
| **A** | Alice Exit created; HR Case on Bob; **no** Bob Exit; Alice Exit status unchanged | PASS |
| **B** | After approved separation action, `referToExit` creates Bob Exit; Alice Exit ≠ Bob Exit; both linked to same HR Case | PASS |

---

## 11. Absconding

- Case type `absconding_investigation`
- Contact attempts recorded (`hrms_hr_case_contact_attempts`)
- Approved absconding decision/action → Exit referral with `exit_type=absconding`

---

## 12. Files changed / added (this delivery)

| Path | Role |
|---|---|
| `tests/hr_cases/run_hr_cases_uat.php` | Functional UAT |
| `tests/hr_cases/run_hr_cases_security_uat.php` | Security UAT |
| `tests/hr_cases/run_hr_cases_audit.php` | Schema/SM/permissions audit |
| `tests/hr_cases/run_hr_cases_scale_test.php` | Scale + measured timings |
| `docs/hr_cases/HR_CASES_ENTERPRISE_IMPLEMENTATION_REPORT.md` | This report |
| `docs/hr_cases/HR_CASES_ENTERPRISE_SCALE_REPORT.md` | Scale report |
| `app/Views/Hrms/pages/requests.php` | typeMeta + Convert to HR Case + hide Approve for intake types |
| `writable/hr-cases-scale/latest.json` | Measured scale output |

Core module (pre-existing, exercised by UAT):

- `app/Models/HRMS/HrCases/HrCaseModel.php`
- `app/Services/HRMS/HrCases/*`
- `API/V1/HRMS/HrCases/*`
- `database/hr_cases/02-apply.sql`, `03-request-status.sql`

---

## 13. Migrations

| Script | Purpose |
|---|---|
| `database/hr_cases/02-apply.sql` | 15 tables + type/SLA seeds |
| `database/hr_cases/03-request-status.sql` | Request status enum for `converted_to_hr_case` |

Expected tables (15): `hrms_hr_case_types`, `hrms_hr_cases`, `hrms_hr_case_participants`, `hrms_hr_case_events`, `hrms_hr_case_evidence`, `hrms_hr_case_statements`, `hrms_hr_case_findings`, `hrms_hr_case_decisions`, `hrms_hr_case_actions`, `hrms_hr_case_approvals`, `hrms_hr_case_escalations`, `hrms_hr_case_links`, `hrms_hr_case_sla_rules`, `hrms_hr_case_contact_attempts`, `hrms_hr_case_notifications`.

---

## 14. Tests (executed 2026-08-07)

| Suite | Result |
|---|---|
| `php tests/hr_cases/run_hr_cases_audit.php` | **6 PASS / 0 FAIL** |
| `php tests/hr_cases/run_hr_cases_security_uat.php` | **9 PASS / 0 FAIL** |
| `php tests/hr_cases/run_hr_cases_uat.php` | **23 PASS / 0 FAIL** |
| `php tests/hr_cases/run_hr_cases_scale_test.php` | **PASS** (cleanup zero; see scale report) |

Runtime note: CLI PHP reported `8.2.31`; source remains PHP 7.4 compatible.

---

## 15. Cleanup

All UAT/scale fixtures use prefixes above. Suites delete child rows then parent cases/exits/requests/users and assert **CLEANUP_ZERO**.

Re-run cleanup by re-executing the suite scripts (they clean on completion). Scale script also writes `writable/hr-cases-scale/latest.json`.
