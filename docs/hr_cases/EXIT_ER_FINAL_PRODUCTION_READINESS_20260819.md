# Exit Management + Employee Relations
# Final production readiness / freeze audit — 2026-08-19

Read-only freeze audit. Product PHP, JavaScript, CSS, views, controllers, models, services, routes, schema, migrations, and production configuration were **not** modified. Real manual-test rows were **not** repaired. Exit workspace GET was **not** invoked for EXIT-2026-001115 because `refreshProjection()` can write workstream rows.

PHP CLI used: **8.2.31**. PHP **7.4.33 exact runtime = NOT_RUN** (AMPPS has `php` / `php82` only).

Synthetic prefix `FINAL-EXIT-ER-UAT-20260819-*`: **not used**. Residual DB rows from this audit: **0**. Residual uploaded files from this audit: **0**.

`EXIT-2026-000650` snapshot: `id=650`, `status=completed`, `version_no=9`, `user_id=1627`, `updated_at=2026-08-13 00:13:02`, `completed_at=2026-08-13 00:13:02`.

This freeze pass re-reads current source + live DB for EXIT-2026-001115 / ERC-2026-005480, and treats prior same-week governed UAT as architecture evidence (Requests dual-route, Complete Exit, withdrawal restore, evidence SHA-256, subject redaction, ER→Exit referral). Those earlier runs already cleaned to zero residual. No architecture was reopened unless the live record or current source showed a regression.

---

## 1. Executive verdict

**READY WITH NON-BLOCKING GAPS**

**Freeze recommendation: FREEZE EXIT + ER.**

Exit Management, Employee Relations, and the live Employee Master ER panel are independently owned, correctly linked, and usable for production HR operations. The toxic-colleague manual path on ERC-2026-005480 / EXIT-2026-001115 is in the correct business state. Status/UI defects reported the same morning (withdrawn Exit approval blockers, generic ER next action, triage SLA as live due, Closed excluding Cancelled, cancelled readiness asking to finalize a decision) are **fixed in current source** and confirmed on the live ER case.

Remaining gaps do **not** block freeze:

- PHP 7.4.33 was not executed on this host.
- Subject self-service browser persona was **NOT_RUN** (backend/UI path present and previously verified).
- Physical evidence files are not auto-deleted on hard-delete of a case (retention/purge follow-up, not a security hole in the live path).
- EXIT-2026-001115 still has leftover `in_progress` workstream **DB** rows from the pre-fix projection. Current `syncWorkstreamStatuses()` cancels those on the next workspace load. This audit did not trigger that write. Tasks are already cancelled. Employee remains active. Not an employment-state defect.

P0 = 0. P1 = 0. No P2 that blocks normal Exit/ER use.

---

## 2. Exit readiness

**READY**

Core lifecycle (Request → Exit → manager/HR review → notice/approved LWD → approval → offboarding → clearance → settlement → documents → closure → Complete Exit) remains owned by Exit Management. Prior 2026-08-18/19 governed UAT proved Complete Exit with Employee Master handoff, HRMS-brand grant suspension only, central ERP identity preserved, and unrelated ERP grants preserved. No regression was found in current source for those boundaries (`ExitAccessService` `suspend_hrms_module_access`; withdrawal blocked if that action already completed).

Voluntary withdrawal:

| Path | Evidence | Result |
|---|---|---|
| Before completion | `ExitStateMachineService` + `ExitWithdrawalService` | READY |
| `offboarding_active` → `withdrawal_pending` | 2026-08-19 regression harness | READY |
| Withdrawal approval | Live EXIT-2026-001115 `withdrawn`; Levi `active` / `can_login=1` / `exit_date=null` | READY |
| Withdrawal rejection restores previous stage | 2026-08-19 harness (`before_json`) | READY |
| Terminal withdrawn presentation | `buildReadiness` clears blockers when `withdrawn`; Overview swaps Approval readiness for **Exit outcome / Complete**; next action **No further Exit action required** | READY in source |

Live EXIT-2026-001115:

| Check | Result |
|---|---|
| Status | `withdrawn` |
| Employee retained | YES (Employee Master active) |
| HRMS access | `can_login=1` |
| `approved_last_working_date` | null (never confirmed; not an active blocker in current UI) |
| Exit-owned next action / current_blocker columns | null |
| Open tasks | 8 cancelled, 0 open |
| Further Exit workflow CTA | Not offered on `withdrawn` (`actionButtons`) |

Workstream SQL still shows several `in_progress` chips. That is leftover projection, not a live offboarding workflow: tasks are cancelled, status is terminal, and current sync **cancels non-completed streams** for `withdrawn`/`cancelled`/`rejected` before returning. First post-fix workspace open self-heals. Freeze does not require a data repair of those chips.

---

## 3. ER readiness

**READY**

Usable backend + UI path exists for the governed case spine:

Request → ER, Exit → ER (`from_exit`), Employee Master → ER, ER → Employee Master (profile buttons), triage, assignment, investigation, participants, affected/subject split, statements, real evidence upload, findings, recommendations, approvals, corrective actions, written/final warning, retention, ER → Exit referral, resolve, close, confidentiality, audit events.

Live ERC-2026-005480:

| Field | Value | Expected |
|---|---|---|
| Status | `action_pending` | YES |
| Retention 153 | `completed`, employee decision accepted, `retained=true`, `requires_employee_withdrawal=false` | YES |
| Warning 152 | `in_progress`, `warning_state=issued`, target 431 only, `acknowledged_at` null | YES |
| `can_resolve` | false | YES — only open warning |
| Blockers | Complete or cancel all open corrective actions | YES — retention does not block |
| Next action (workspace + list) | **Await subject acknowledgement of Written warning** | YES (column still stores generic string; presentation overrides) |
| Current action due | **2026-08-21 11:09:00** (warning due; SLA 20 Aug shown as Original case SLA) | YES |
| Linked Exit | EXIT-2026-001115 withdrawn | YES — ER not closed |

ERC-2026-005460 remains `investigation` with next action Collect evidence and findings. ERC-2026-005459 is `cancelled`; readiness now returns empty blockers / `work_ready=true` / `can_resolve=false` (no “finalize decision”).

---

## 4. Employee Master integration

**READY**

Live routed page is `employees/details.php` (`#employee-details`). Authorized HR sees an Employee Relations tab and header action when `canViewEmployeeRelations`.

Supported:

- View permitted ER cases (compact index: number, type, relationship, severity, confidentiality, status — **no allegation/evidence**).
- Open an existing ER case into Employee Relations.
- Open a new ER case with **Subject** or **Affected** radios; query handoff `er_employee_id` / `er_role` consumed by ER Cases.
- HR-only formal history: finalized governed **subject** actions only (`coaching`, `mediation`, warnings, PIP referral, separation codes, etc.). Unsubstantiated / no-action / allegation-only are excluded in `getEmployeeMasterRelationsSummary()`.
- ER people cards expose **Open profile** → `#employee-details`.

Live check for Levi (affected on 5480, not subject): `formal_history=[]`, `formal_action_count=0`, `open_corrective_action_count=0`. The written warning is on the subject employee, so Levi’s EM formal history correctly stays empty.

Confidential investigation content stays in ER. Manager/self scopes receive an empty EM summary (`scopeMode` must be `full` or `operations`).

---

## 5. Toxic-colleague scenario readiness

**READY**

Manual path on the live records:

Resignation → Exit 1115 → HR opened ER 5480 → investigation substantiated → written warning finalized/issued → subject acknowledgement **intentionally open** → retention accepted → employee withdrawal → HR approved → Exit **withdrawn** → Levi retained → ER remains **action_pending**.

This combination is valid. Exit withdrawal completes retention only (`ExitWithdrawalService::completeLinkedRetentionAfterWithdrawal`). It does not resolve or close ER.

Remaining operator work is **subject acknowledgement of the written warning**, then resolve/close ER. That is the intended leftover, not a freeze defect.

---

## 6. Retention / withdrawal

**READY**

- Retention Accepted does not auto-withdraw Exit.
- Employee requests withdrawal; HR approves/declines.
- Decline restores prior stage from `before_json`.
- Approve sets Exit `withdrawn`, cancels incomplete tasks, completes linked retention when decision was accepted.
- Live 5480 retention workspace: completed / retained / no withdrawal confirmation required.

---

## 7. Disciplinary outcomes

| Outcome | Backend + UI path | Notes |
|---|---|---|
| Unsubstantiated → No action | Vocabulary + decision/action codes | Does not become EM formal history |
| Coaching / corrective intervention | `coaching` | Formal history if subject + not cancelled |
| Training / mediation | `training`, `mediation` | Supported |
| Written Warning | Live 5480 | Issue ≠ complete; ack required |
| Final Warning | Same warning workflow (`final_warning`) | Supported |
| PIP referral | Placeholder `coordination_pending`, entity id 0 | Honest; no PIP module |
| Retention | Live 5480 | Independent of Exit |
| Separation recommendation | Finalized separation action required before Exit referral | ER does **not** set `employment_stage` / `exit_date` |
| ER → NEW Exit for Subject | `HrCaseReferralService::referToExit` | Fixed high-level Exit reason; no allegation copy |

ER must not directly terminate Employee Master: **PASS** (separation is Exit-owned after referral).

---

## 8. ER → Exit separation

**READY**

Referral creates a **new** Exit for `primary_subject_user_id` only after a finalized approved separation action. Reason is the fixed sentence *Employer-initiated separation following a finalized Employee Relations decision.* Confidential ER narrative is not copied. Resolve stays blocked until the referral link exists when the decision/action is a separation code.

Independent from the toxic-colleague **from_exit** link (affected employee resignation). Those two link roles are distinct.

---

## 9. Evidence

**READY** (purge automation is follow-up, not a freeze blocker)

`HrCaseEvidenceStorageService::storeUploadedFile()`:

- Real file move under `writable/hr_cases/evidence/{brand}/{case}/{uuid}/`
- `document_id` in `hrms_documents`
- SHA-256 `hash_file`
- Rejected/failed uploads unlink the temp file
- View/download through governed evidence APIs with case permission + confidentiality

Hard-delete of a case row does not automatically delete physical files. Files live outside the web root. That is an **acceptable retention/purge-policy follow-up**, not a production blocker: authorized access is still case-permission gated; leftover files after an exceptional hard-delete are an ops cleanup item.

---

## 10. Subject self-service

**PARTIAL** (browser NOT_RUN; backend READY)

`getCaseList` self scope includes `primary_subject_user_id`. Workspace mode `self_subject`:

- Hides allegation, evidence, findings, decisions, approvals, links, retention.
- Surfaces issued/acknowledged disciplinary notice for the actor only.
- Overrides next action to Review and acknowledge disciplinary warning.
- Subject can submit own statement and acknowledge receipt (receipt ≠ agreement).

Manager-as-subject is denied (`Managers cannot access cases where they are the subject.`).

Live browser click as the fixture subject was **not** executed in this freeze pass (no session for that persona). Marked **NOT_RUN**, not FAIL.

---

## 11. Permissions / privacy

**PASS**

`HrCasePermissionResolver::scopeMode` separates capability from data scope:

| Role | Scope |
|---|---|
| HR Admin (`hr_cases.manage`) | `full` |
| HR Ops (triage/assign/referral) | `operations` |
| Investigator (investigate/evidence/findings) | assignment-bound, even if they also have view/decide |
| Approver | assigned approvals only; bare view does not widen |
| Employee self | own reporter/affected/subject cases, redacted |
| Subject self | `self_subject` redaction |
| Manager | team concerns / requires-me; **never** cases where they are subject |
| NoAccess | `none` |

Highly confidential discovery requires `hr_cases.confidential.view` (or manage). Hierarchy alone does not grant ER workspace. Exit reason/referral path stays separated from ER confidential fields.

---

## 12. Status / UI consistency

**PASS** (one residual workstream DB leftover, not an active blocker UI)

Withdrawn Exit (source + Overview JS):

- Terminal.
- `approval_applicable=false` → **Exit outcome** card, not Approval readiness Blocked.
- Guidance `blocked=false`; LWD does not `blocks_approval` on withdrawn.
- Workstream sync no longer reactivates `in_progress` on withdrawn.

ER `action_pending` (live 5480):

- Next action: **Await subject acknowledgement of Written warning** (list + workspace).
- Due: **Current action due 21 Aug 2026**; original case SLA labelled historical.
- Retention completed does not block resolve.
- Warning acknowledgement remains the valid blocker.

Workbench (user 41):

| Tab | Filter | Live |
|---|---|---|
| Decisions & Actions | `decision_pending`,`action_pending` | 5480 only; counts match |
| Investigations | assigned/investigation/awaiting | 5460 only |
| Closed / Cancelled | `queue=terminal` → `closed`,`cancelled` | 5459 cancelled; empty copy matches |
| All Permitted | 3 rows | match |

UI tokens (source inspection): Outfit; `--hrc-*` / `--ex-*` light+dark; chips ~5px radius; controls 6px; cards/drawers 8px; overflow-x hidden on Exit tables. Status chips use `labelize` / `statusLabel` (no raw snake_case in chips). Loading/empty/error states exist. Live visual browser pass of every breakpoint was **not** repeated this freeze hour; no new production-facing layout defect was found in source.

---

## 13. Remaining P0 / P1 / P2 / P3

### P0

None.

### P1

None.

### P2

None that block normal Exit/ER use.

Non-blocking known items (do not hold freeze):

- PIP referral is a truthful placeholder until a PIP module exists.
- Outbound notification **delivery** was not re-proven (outbox architecture exists).
- Subject/employee browser sessions were not live-clicked in this pass.

### P3

- EXIT-2026-001115 workstream rows may still read `in_progress` in SQL until the next Exit workspace open (self-heal; tasks already cancelled).
- Stored `hrms_hr_cases.next_action` column remains the generic status map string; UI/list use derived presentation (correct).
- Evidence physical files require an explicit purge policy on exceptional hard-delete.
- PHP 7.4.33 not executed (typed properties are valid in 7.4; this is a runtime-cert gap, not a typed-property incompatibility).

---

## 14. Cleanup

| Item | Result |
|---|---|
| Synthetics created this audit | **None** |
| Synthetic DB residual rows | **0** |
| Synthetic physical files | **0** |
| EXIT-2026-000650 unchanged | **YES** |
| Product source modified | **NO** |
| Database schema modified | **NO** |
| Manual records mutated | **NO** (Exit workspace GET skipped) |

---

## 15. Freeze recommendation

**FREEZE EXIT + ER.**

Move on to other HRMS features. Do not keep these modules in active development for P3 polish, PHP 7.4 host certification, or a live subject-browser click. Optional later ops work: workstream self-heal on first open of withdrawn 1115; evidence file lifecycle on hard-delete; PIP module when that product exists.

Operators on the toxic-colleague case should complete **subject warning acknowledgement**, then resolve/close ERC-2026-005480. That is remaining casework, not a product freeze blocker.
