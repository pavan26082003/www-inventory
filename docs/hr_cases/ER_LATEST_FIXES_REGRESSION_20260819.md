# Employee Relations latest-fixes regression — 2026-08-19

QA / integration / security test only. Product PHP, JavaScript, CSS, views, models, controllers, services, routes, schema, migrations, and production configuration were not modified.

Harness (outside product tree): `%TEMP%\er_fix_uat_20260819.php`  
Prefix: `ER-FIX-UAT-20260819-040425-`  
PHP runtime: **8.2.31**  
PHP 7.4.33: **NOT_RUN** (AMPPS CLI binary is 8.2.31)  
WRITEPATH used for evidence: `C:\Program Files\Ampps\www\writable\` (not a public web directory)

HR intake/investigator: HRMS user **41**  
Warning approver: HRMS user **1** (reporter cannot approve)

This run used governed services plus a CodeIgniter-compatible upload mock that calls the same `HrCaseEvidenceStorageService::storeUploadedFile()` path as `HrCasesApiController::addEvidence()`. Live ERP browser login was not available for synthetic `can_login=0` users.

## 1. Executive verdict

**PASS WITH GAPS**

The three targeted fixes behave as designed:

| Fix | Result |
|---|---|
| A. Withdrawal after `offboarding_active` | **PASS** — employee request → `withdrawal_pending` → HR approve/reject |
| B. Subject-only ER discovery + redacted self workspace | **PASS** at nav SQL + `self_subject` workspace; live browser click **not run** |
| C. Actual evidence file upload / hash / view path | **PASS** via storage API; PDF/PNG/TXT stored under writable evidence tree |

Gaps (do not block a manual toxic-colleague UAT, but are not a full browser certification):

- PHP 7.4.33 was not executed.
- Employee self-service was proven through `getCaseWorkspace` / statement submit / warning ack services, not a logged-in browser session.
- Physical evidence files are **not** auto-removed by deleting an HR Case row; the QA harness deleted them. Residual after this test: **0**.

`EXIT-2026-000650` unchanged.

## 2. Withdrawal after offboarding

Employee A submitted `exit_request` with reason **Personal reasons**. HR converted it to Exit `1112`, completed manager/HR review, notice, approval, then `startExitClearance()`.

Before withdrawal:

- Exit type: `resignation`
- Status: **`offboarding_active`**
- Workstreams present: **10**
- Not completed

Exit-linked ER case opened (`from_exit`). Retention review: Considering → **Accepted**. Exit remained `offboarding_active`.

Employee A then requested withdrawal. Transition **`offboarding_active` → `withdrawal_pending`** succeeded.

Employment was **not** restored before HR approval (`active` / `confirmed` unchanged while pending).

**PASS**

## 3. Withdrawal approval

HR approved via `ExitWithdrawalService::approve()`.

| Check | Result |
|---|---|
| Exit status | `withdrawn` |
| Employee Master | `active`, stage not `exited`, `exit_date` null |
| Retention action | `completed` |
| Open Exit tasks | 8 → **0** (cancelled) |
| Completed/waived tasks | retained historically |
| Audit | `exit.withdrawal.offboarding_stopped` plus withdrawal transition |
| ER readiness | `can_resolve=true` (independent of Exit) |

**PASS**

## 4. Withdrawal rejection

Second synthetic Exit (Employee A2) reached `offboarding_active`, employee requested withdrawal, HR **declined**.

Restored status: **`offboarding_active`** (previous governed stage from `before_json`, not an unrelated review state). Employee remained in Exit (not withdrawn/completed).

**PASS** — previous stage restored: **YES**

## 5. Late-stage withdrawal protection

`ExitStateMachineService::withdrawalRequestableStatuses()`:

Allowed: `submitted`, `under_review`, `manager_review`, `hr_review`, `approval_pending`, `approved`, `notice_period`, `notice_active`, `clearance_pending`, **`offboarding_active`**

Blocked (also runtime-probed on synthetic Exit A3):

| Status | Can request withdrawal? |
|---|---|
| `final_day_review` | NO |
| `settlement_pending` / `final_settlement_pending` | NO |
| `ready_to_exit` | NO |
| `closure_ready` | NO — `Exit cannot move from closure_ready to withdrawal_pending` |
| `completed` | NO — `Exit cannot move from completed to withdrawal_pending` |
| `disputed` | NO |

Access cutoff already executed still blocks **approval** in `ExitWithdrawalService` (`suspend_hrms_module_access` completed).

**PASS**

## 6. Subject-only ER discovery

Employee B = `primary_subject_user_id` only (not reporter, not affected).

`app/Views/Hrms/index.php` self-nav probe now counts:

`reporter_user_id OR primary_affected_user_id OR primary_subject_user_id`

SQL count for B on the live case: **1**. Discovery does not require B to be reporter/affected.

Note: visibility is tied to being primary subject on a non-cancelled case, not only to a pending statement/warning. That is broader than the minimum “legitimate self action” rule and is acceptable for this fix.

**PASS**

## 7. Subject privacy

`HrCaseModel::assertAccess` + workspace redaction mode **`self_subject`**:

| Must not see | Observed |
|---|---|
| Allegation | null |
| Evidence | empty |
| Findings / decisions / approvals | empty |
| Exit link / retention | empty |
| Other participants | only B |
| Employee A Exit (self scope) | 0 rows |

Allowed: own statement request; after issue, own disciplinary notice fields.

Unauthorized actor: workspace throws “HR Case was not found.”  
Manager hierarchy-only (`hr_cases.manager.view`, not reporter/participant): **denied**.

**PASS**

## 8. Subject statement self-service

Requested statement type: **`subject`** (UI label: Subject response).

B submitted body through `submitStatement()`. Row status **submitted**. HR can read via full workspace.

UI path exists: `ownPendingStatements` + statement submit on `hr_cases/dashboard.php`. Live browser submit as B was **not** clicked (`can_login=0`, no ERP session).

**PARTIAL** (backend + UI present; browser path not live-clicked)

## 9. Warning acknowledgement

Written Warning issued to B (medium severity, approver user 1).

Subject workspace (`self_subject`) showed 1 disciplinary action, warning wording without allegation dump. UI copy: acknowledgement **does not mean agreement**.

Backend `acknowledgeDisciplinaryWarning()` as B:

- action `completed`
- event `hr_case.action.warning_acknowledged`
- receipt-only metadata (`receipt_only=1`)

**PARTIAL** for live UI click; **PASS** for governed visibility + ack service.

Scorecard maps:

- Warning visible to subject: **PASS**
- Warning acknowledgement: **PARTIAL** (service yes; browser not clicked)

## 10. Evidence upload

`HrCasesApiController::addEvidence()` reads `evidence_file` and calls `HrCaseEvidenceStorageService::storeUploadedFile()`, then `HrCaseInvestigationService::addEvidence()` with `document_id` + `content_hash`. Failed inserts call `discardStoredDocument()`.

Harness uploaded via that storage service (CI `UploadedFile`-compatible mock):

| File | document_id | content_hash | retrieved |
|---|---|---|---|
| meeting-notes.pdf | 13 | sha256 present | yes |
| screenshot.png | 14 | sha256 present | yes |
| interview.txt | 15 | sha256 present | yes |

Original display filename retained (`meeting-notes.pdf`). `uploaded_by_user_id=41`. Related participant = subject B. HR workspace `file_available >= 3`.

**PASS**

## 11. Storage security

Pattern (no secrets):

`writable/hr_cases/evidence/{brandId}/{caseId}/{uuid}/evidence_{timestamp}_{random}.{ext}`

- Under **WRITEPATH**, not a public web folder
- Original client name is **not** the filesystem name
- `..` rejected in path resolver
- PHP upload rejected by extension before store
- Stream API sets `X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store`, governed `Content-Disposition`

**PASS**

## 12. Type / size validation

| Probe | Result | Orphan docs/files |
|---|---|---|
| `shell.php` | “Unsupported evidence file type…” | none |
| 26 MB TXT (size override) | “Evidence file must be 25 MB or smaller.” | none |

Allowed in code: pdf, jpg/jpeg, png, webp, doc/docx, xls/xlsx, csv, txt, eml, mp3/m4a/wav, mp4/webm. Max **25 MB**. Empty file rejected.

**Rejected upload leaves no orphan: YES**

## 13. Evidence view / download

HR/investigator workspace joins `hrms_documents` and exposes `file_available`, `file_name`, size. UI: **View** (`disposition=inline`) and **Download** (`attachment`) through `hrms/admin/hr-cases/cases/evidence/{id}/file`.

`getEvidenceFile()` returned readable bytes from the secure absolute path. Direct public filesystem URL is not required.

Live HTTP stream as logged-in HR was not browser-clicked; controller headers and storage retrieval were verified.

**PASS** (service + UI wiring)

## 14. Evidence permissions

| Actor | Result |
|---|---|
| HR/Admin (`hr_cases.manage`) | workspace lists files |
| Assigned investigator | source allows stream (`investigate` / `evidence.manage` / `manage`) |
| Employee self | evidence array emptied; `evidenceFile()` permission list does **not** include `hr_cases.self.view` → 403 |
| Subject B | evidence hidden in `self_subject` |
| Manager (hierarchy only) | case not found |
| NoAccess | case not found |
| Highly confidential attachment | row `highly_confidential`; controller requires `hr_cases.confidential.view` unless investigator mode |

Unauthorized workspace access fail-closed (“HR Case was not found.”).

**PASS**

## 15. Evidence cleanup

QA cleanup deleted evidence rows, `hrms_documents` (`owner_type=hr_case`, `document_type=employee_relations_evidence`), and physical files under `writable/hr_cases/evidence/{brand}/{case}`.

After cleanup: DB residual **0**, physical files **0**.

Product behaviour: failed uploads are discarded by `discardStoredDocument()`. There is **no** automatic filesystem cascade when an HR Case is deleted via SQL/admin; this test removed files in the QA harness.

Physical-file cleanup for this run: **PASS** (harness-managed). Production case-delete file GC is still manual/harness-like unless a future job is added.

## 16. Narrow regression

| Item | Result |
|---|---|
| Request → Exit | PASS |
| Exit register / open case (service) | PASS (`offboarding_active` with workstreams) |
| Exit → ER link | one `from_exit` link |
| Request reason still Personal reasons | PASS |
| ER workspace / triage / investigation / finding | PASS |
| Written Warning | PASS |
| ER → Exit referral still available | `referToExit` + termination vocabulary present (not executed) |
| Privacy boundary | Exit reason unchanged; ER allegation not on Exit |

**PASS**

## 17. P0 / P1 / P2 / P3

### P0

None.

### P1

None for the three fixes.

### P2

1. **Physical evidence files are not deleted by HR Case row deletion.** Recommended: on case/evidence delete, call `discardStoredDocument()` (or a cleanup job under `writable/hr_cases/evidence/{brand}/{caseId}`). Not implemented here.  
2. Live **browser** subject statement submit / warning acknowledge / evidence View-Download as authenticated HR were not executed (no ERP session / synthetic `can_login=0`). UI paths exist.

### P3

1. PHP 7.4.33 exact runtime **NOT_RUN**.  
2. Subject nav shows ER for any non-cancelled case where the user is primary subject, even with no pending self-action. Optional tighten: require pending statement or issued warning.

## 18. Cleanup proof

Prefix family `ER-FIX-UAT-20260819-%`:

| Store | Residual |
|---|---|
| `hrms_users` | 0 |
| `hrms_hr_cases` | 0 |
| `hrms_exit_records` | 0 |
| `hrms_requests` | 0 |
| `hrms_documents` ER evidence | 0 |
| Physical `writable/hr_cases/evidence/**` for test cases | 0 |

Temp upload fixtures under `%TEMP%\erfix_*` removed.

**Synthetic residual DB rows = 0**  
**Synthetic uploaded physical files remaining = 0**

## 19. Real-data safety

`EXIT-2026-000650`: id 650, completed, version 9, `updated_at` 2026-08-13 00:13:02 — identical before/after.

No real employees, grants, or production cases deleted. Exit deletes guarded with `case_number <> 'EXIT-2026-000650'`.

**EXIT-2026-000650 unchanged: YES**  
Product source modified: **NO**  
Database schema modified: **NO**

## 20. Production recommendation

**READY FOR MANUAL TOXIC-COLLEAGUE UAT**

Re-run the toxic-colleague scenario with a real HR browser session, including:

1. Start clearance, accept retention, employee withdrawal from My Exit, HR approve.  
2. Log in as a subject-only employee (with `hr_cases.self.view`) and complete statement + warning acknowledgement in the UI.  
3. Upload one evidence file from the Add evidence form and View/Download it as HR.

Do not treat PHP 8.2.31 as PHP 7.4.33 certification.
