# Employee Master V1 — End-to-End Audit

Audit date: 2026-09-10. Repository: `C:\Program Files\Ampps\www`.

## 1. Executive Verdict

**NOT READY**

The active simplified implementation loads its core data locally, but it is not ready for security/workflow sign-off. Executed synthetic tests reproduce permission-blind Employee Record rendering, inconsistent movement transaction handling, and successful position movements despite failed secondary history. Document handling retains full sensitive numbers in plaintext metadata and exposes public-relative file links. Configuration also presents two different meanings of available headcount.

This is an audit, not a remediation release. No product files were changed, no legacy files were deleted, no database/schema changes were made, and no emails were sent. Production was not accessed. The earlier ERP ZIP/database investigation is not the subject of this report.

### Evidence and limits

- `tests/employees/audit_emv1_readonly.php`: loopback-only database reads under read-only transactions; synthetic view rendering; service tests using in-memory doubles. It never calls HTTP, SMTP or a real mutation service with writable persistence.
- `tests/employees/audit_emv1_javascript.js`: syntax checks and actual Directory filter function executed against synthetic DOM doubles.
- `docs/hrms/EMPLOYEE_MASTER_V1_AUDIT_EVIDENCE.json`: schema/index inventory, aggregate counts, checks, captured synthetic failure results, and before/after source hashes. No real employee rows, bank numbers, credentials or document contents are included.
- Installed framework source reports **CodeIgniter 4.1.1** (`system/CodeIgniter.php:47`). Local CLI: **PHP 8.2.31**, MySQL **8.0.46**, Windows. Production target remains PHP 7.4.33.
- Browser setup returned `No browser is available`; discovery returned `[]`. Authenticated browser acceptance, actual persona/API sessions, camera/GPS hardware, SMTP delivery, and persistent CRUD were **NOT RUN**.
- A successful method call is not proof its workflow is correct. Evidence JSON `status: PASS` on `auditCall` means execution completed; returned violation flags and invariant counts are interpreted separately below.
- No previous audit result or archived implementation was treated as current execution evidence. Existing DB-writing E2E harnesses were not run because this request explicitly prohibits database modification.

## 2. Feature Matrix

| Feature | Result | Evidence / qualification |
|---|---|---|
| Simplified three-link Employees navigation | PARTIAL | Source has Directory, Movements, Configuration; visual/click acceptance not run |
| Active Directory data | PASS | `HRMSEmployeeDirectoryModel` returned 30 employees in brand 1 and 7 in brand 2 |
| Directory search and five filters | PASS | Nine cases executed against actual filter function with DOM doubles |
| Directory/Add drawer visual interaction | NOT RUN | No connected browser |
| Optional Factor ID lookup | PARTIAL | Controller branches to email/mobile lookup; live Factor lookup not run |
| Active/deleted/login-disabled identity rules | PASS | Four pure helper cases |
| Verified identity required on creation | PARTIAL | Server re-verification traced; real creation not run; atomicity gap remains |
| Duplicate/relink rules | PARTIAL | Grant ownership checks pass; ambiguous lookup/legacy ID comparison risks remain |
| Verification grant expiry and binding | PASS | In-memory expiry, brand-key and conflicting-link cases |
| Invitation content | PASS | Correct APK URL and HTML escaping verified without sending |
| Invitation endpoint/SMTP delivery | NOT RUN | No real or test email sent |
| Record Overview | PARTIAL | Completion rendering exists; “verified” is inferred from ID presence |
| Record Employment | FAIL | Current position and reporting manager absent from V1 record model/view |
| Record Identity & Access | FAIL | Restricted synthetic identity/role data still rendered |
| Record Bank & Payroll | PARTIAL | Existing Factor architecture and masking reused; persistent bank workflow not run |
| Record Documents | FAIL | Plaintext sensitive metadata and file-access design gaps; uploads not executed |
| Record Activity | FAIL | Permission flag not enforced; synthetic restricted activity rendered |
| Transfer | PARTIAL | Valid synthetic path executes; does not reconcile existing position assignment |
| Promotion | FAIL | Accepts cross-branch department implied by target designation without branch consistency validation |
| Department Change | PARTIAL | Invalid branch/department pairing rejected in memory; persistent path not run |
| Position / Designation Change | FAIL | Synthetic audit failure still returns success after assignment commit |
| Reporting Manager Change | PARTIAL | Self-report rejected with zero writes; complete workflow not run |
| Immediate effective-date design | PARTIAL | Explicit today-only validation traced; no scheduler invented |
| Configuration Organization | PARTIAL | Current read works; mutation guards reviewed, not live-executed |
| Configuration Departments/Designations | PARTIAL | Local reads work; create/edit not run |
| Positions & Headcount | FAIL | Positions availability differs from shared recruiting-capacity calculation |
| Shared capacity example and exception classification | PASS | 10−5−1−2−1=1; request 1 fits; request 2 classified as exception |
| Attendance Modes | PARTIAL | Existing profile contract reused; defaults/display discrepancy remains |
| Employment Types/Statuses | PARTIAL | Reference lists render; these are fixed values, not independent CRUD masters |
| Recruitment-to-employee lifecycle | PARTIAL | Authoritative handoff traced; full lifecycle not executed |
| Self Attendance identity ownership | PARTIAL | Server-session ownership traced; authenticated adversarial HTTP not run |
| GPS validation | PASS | Missing, invalid range, weak accuracy, valid coordinates tested directly |
| Live photo/punch persistence | NOT RUN | No attendance writes/files permitted in this run |
| Department/self permission consistency | FAIL | Record restrictions do not extend consistently to Directory/Movements/Configuration payloads |
| PHP lint and static 7.4 checks | PASS | 281 product PHP files linted; static scanner reports zero findings |
| Actual PHP 7.4.33 execution | NOT RUN | No target runtime available to this audit |
| Light/dark, responsive, focus and Lucide acceptance | NOT RUN | Source review and syntax only, not browser acceptance |
| Cleanup / no product changes | PASS | Zero fixtures; 12 table fingerprints stable; 281 inventoried runtime files unchanged |

## 3. Employee Directory Results

Active flow:

`HRMS_Routes.php:68` → `HRMSEmployeesApiController::employee_list()` → `page()` → `getEmployeeListPayload()` → **`HRMSEmployeeDirectoryModel::getDirectoryPageData()`** → `app/Views/Hrms/pages/employees/list.php`.

The public data endpoint `hrms/admin/employees-data` uses the same V1 payload builder. The older `HRMSEmployeeModel::getEmployeeListPageData()` and `Employees/EmployeeDirectoryApiController` are not the active V1 Directory page implementation. An additional legacy search read was executed but is not counted as V1 filtering acceptance.

The V1 model reads core HRMS users, branches, departments, designations and roles; it does not need positions, attendance or payroll to hydrate the list. Optional Factor/external identity columns have fallbacks. Brand conditions are present. Brand 1 summary: total 30, active 25, inactive 5, “verified” 23, login enabled 21. Brand 2 total: 7.

Filtering is client-side over the loaded list. Executed cases: all, case-insensitive search, no-results, branch, department, designation, employment type, status, combined conflicting filters — all passed. Default server ordering is active-first/name/ID. No interactive sorting or pagination is claimed: V1 loads the full brand list into the page. This is a scale consideration, not a broken fake pagination control.

Permission gap: `getEmployeeListPayload()` passes only brand ID. Unlike Record, it does not apply the actor's department/self scope before returning employee contact/identity/role fields. Hiding rows client-side would not repair this. See EMV1-11.

## 4. Add Employee / eFactor Verification Results

Flow: Add drawer → `verify-efactor` → `verifyEfactorUser()` → optional ID branch or `verifyEfactorUserByEmailMobile()` → Factor `users` via CI **default** connection → usability/duplicate checks → server-session grant → drawer fills canonical Factor ID → `employees/store` → `EmployeeProfileService::createEmployee()` → `prepareEfactorEmployeePayload()` → Factor re-verification → ERP identity sync → HRMS employee insert.

Verified from code/tests:

- A successful browser verification is not the only protection: creation rechecks Factor ID/email/mobile server-side.
- Active identity accepted; inactive, deleted and login-disabled identity helpers rejected synthetic cases.
- Changing identity inputs resets browser verification state.
- Permissions use existing `users.create` / `users.update` as well as legacy aliases; `users.view` alone fails identity/asset intent tests.
- Asset grants are session-owned, 900 seconds, keyed by brand, authenticated HRMS actor and Factor ID. Expired grant removed; other-brand/other-employee link cases rejected in memory. Creation controller clears its grant after successful linkage.
- Create and model force login enabled; this is existing V1 behavior, not an optional login toggle in the Add drawer.

Gaps:

- Email/mobile discovery returns the first matching row among the latest 25 email matches, not an ambiguity error. Phone comparison accepts any equal last ten digits, including different country prefixes. This is broader than exact normalized identity matching; clarify intended international-phone policy before altering a shared Recruitment helper.
- `findDuplicateFactorEmployee()` compares `external_user_id` with a Factor ID even when a canonical Factor link is already present. ERP IDs and Factor IDs are conceptually separate; accidental numeric collisions can falsely report duplicates.
- The grant guard rejects links in other brands, but direct manual creation does not use that global linkage guard; its duplicate helper is current-brand-only. The Recruitment handoff explicitly performs an additional cross-brand linkage check. Do not assume identical direct-create protection. Authenticated exploit reproduction was not run.
- Creation performs ERP synchronization before organization-reference validation finishes, and HRMS insert/role/audit operations lack one mandatory local transaction. A later failure can leave partial side effects. No real creation was attempted.
- Current active employees include eight without Factor IDs. This is pre-existing data, not proof V1 created them, and none were changed.

## 5. Invitation Email Results

`POST hrms/admin/employees/send-invitation` → `sendEmployeeInvitation()` → existing email/mobile lookup → `EmployeeInvitationMailService::send()` → `Config\HRMSRecruitmentEmail` → CI email service.

The template contains `https://efactor.tech/scanme/IoEautoApp.apk`, asks the employee to register/login using the same identity, and does not itself create an employee. Synthetic `.test` recipient/name rendering verified the link and HTML escaping. The transport reuses HRMS email configuration rather than creating new credentials.

Endpoint execution, SMTP availability/delivery and duplicate invitation throttling were not tested. No live delivery is authorized by this audit. A lookup/database outage is currently indistinguishable from “no matching account” in several lookup helpers; the UI can suggest invitation following failures that are not absence of an identity. Invalid/absent input also reaches the `!found`/404 invitation branch rather than consistently returning validation 422.

## 6. Employee Record Results

Active flow: `employee-details` → `getSimpleEmployeeRecordPayload()` → `HRMSEmployeeRecordModel::getEmployeeRecord()` → `employees/details.php`. No target ID defaults to the viewer; requested employee is loaded within current brand, then checked against all/department/self scope. Wrong-brand record lookup returned no row for both sampled brands.

| Tab | Observed behavior |
|---|---|
| Overview | Core identity/branch/department/designation and completion card exist. Restricted bank/doc checks are excluded from denominator rather than exposing their counts. Percentage is viewer-relative, not universally comparable. |
| Employment | Employment type/stage/status/dates displayed. Position and reporting manager are neither selected by the V1 record model nor displayed. Branch/department/designation live elsewhere in the overview rather than completing this tab. |
| Identity & Access | Factor/ERP IDs, external email, verified timestamp, login flag and roles displayed. It is a summary, not role/permission management. `can_view_identity`, `can_view_access` are not enforced here. |
| Bank & Payroll | See section 7. |
| Documents | See section 8. |
| Activity | Controller loads audit snapshot without `can_view_audit`; view always renders it. It shows action/module/time rather than full before/after payloads. |

Executed restricted render: all identity/access/audit permissions false, non-own record, synthetic email/role/activity supplied. All three restricted values appeared in output. This confirms a rendering defect; it does not claim a full authenticated HTTP penetration test.

Completion calls any positive Factor ID “Identity verified,” even with no verification timestamp. A document metadata row alone satisfies “Documents uploaded” even if upload failed before a file was stored. These status labels overstate what they establish.

## 7. Bank & Payroll Results

Reuse confirmed: `HRMSEmployeeModel::getFactorUserBankAccounts()` / `saveFactorUserBankAccount()` use `factor_db2.user_bank_accounts` and `user_bank_account_purposes` through the configured default CI connection. V1 does not introduce salary structures, earnings, deductions, PF/ESI calculations or payroll runs.

The local Factor schema contains 21 bank rows and 21 purpose rows. Account encryption/hash/last-four/masked columns exist. The bank list selects masked/last-four values, not `account_number_encrypted`. Saving normalizes and checks account confirmation, IFSC, ownership and duplicate/primary behavior in code. These writes and concurrency behavior were not run.

Own-profile bank change is routed to `HRMSEmployeeSelfServiceApiController::saveBankChange()`: target resolved server-side, posted bank ID removed, verification forced pending, payroll-credit/primary flags disabled. Admin Factor endpoints require asset-management permission and brand/verified-grant authorization; bank IDs are checked against the authorized Factor user.

Permission inconsistency: Record `can_view_bank` requires own profile, payroll management or `payroll.bank.view`, whereas direct Factor bank routes accept Employee create/update intent. Thus an Employee admin can have a hidden bank list in Record but a permitted direct API. Conversely a payroll-view-only user gets neither bank visibility nor cross-employee scope merely from `payroll.view`. Align the intended HR/Payroll matrix explicitly; do not grant broad access as a convenience.

Encryption implementation uses AES-256-CBC and has a hardcoded fallback key in `encryptSensitiveValue()`. Production key presence/rotation was not inspected. Key management is an external security/configuration issue; no keys were printed or changed. Column existence is not proof existing ciphertext is securely configured.

## 8. Documents Results

Reuse confirmed: `user_document_types`, `user_documents`, `user_document_files`, `user_asset_verification_logs`; physical writes delegate to `HRMSStorageService`. Local counts: 14 types, 2 documents, 3 files, 6 asset-verification logs. No new DMS was introduced.

Ownership is checked by document ID plus Factor user ID for edits; files are fetched through the authorized document IDs. Self upload derives the Factor identity from the logged-in employee. Allowed file extensions/MIME pairing are PDF/JPEG/PNG/WEBP with 10 MB maximum; generated stored names and storage-key validation reduce path-traversal risk. These controls were inspected, not tested with uploaded files.

Confirmed gaps:

1. `collectFactorDocumentTextDetails()` retains full `document_number`, Aadhaar/PAN/passport/account-number fields; `saveFactorUserDocument()` persists this as JSON. `getFactorUserDocuments()` returns the decoded metadata. A synthetic helper test retained both full document and bank-account markers. Masking the visible last-four label does not sanitize the API payload. The schema already has `document_number_encrypted`; this path does not populate it.
2. Metadata insert/update occurs before file validation/move; there is no enclosing transaction/compensation. Failure may leave a new metadata-only document or altered metadata, and later file-row failure may leave a physical file. Required document-type flags are loaded but not comprehensively enforced by this save path.
3. Files are linked with public-relative `files/users/{factor}/hrms/employee-master/...` URLs. Checked `files/.htaccess` and `files/users/.htaccess` prohibit scripts/listing, not HRMS document reads. PMS has a separate deny rule; attendance has evidence-specific protection. No equivalent employee-document controller gate was found for these generated links. This is a confirmed missing application protection path; actual anonymous server retrieval was **NOT RUN**, so hosting-level protections remain unknown. Do not globally deny the shared files tree.
4. Directory creation and Record reuse existing types; category names come from that master, not an independently enforced seven-category taxonomy. Issue/expiry fields display, but strict type requirements and issue-before-expiry need focused tests.
5. Replace/version metadata is supported, but listing includes historical versions, and Record displays returned files without filtering `is_current`. Verification state displays; a complete HR verification action is not supplied in this V1 document drawer.

## 9. Employee Movements Results

`EmployeeMovementsApiController` → `SimpleEmployeeMovementService` → `EmployeeBaseModel`, `EmployeeIdentityResolver`; position changes additionally call `EmployeeAssignmentService`.

All five movement types are present. Current employee must be active; effective date must equal today; reason required; company lookup is server-scoped. Invalid self-report and invalid department/branch pairing rejected synthetic cases without writes. Empty workspace render passed; current local movement history is empty (zero V1 `employee.movement.*` rows), not proof missing earlier history elsewhere.

Executed in-memory failure results:

| Scenario | Actual result | Interpretation |
|---|---|---|
| Promotion with target designation in another department/branch | Success; 3 mock writes; no position service call | Branch consistency not checked; existing position may conflict |
| Transfer with existing position | Success; 3 mock writes; no position service call | Core/job move can disagree with authoritative position |
| Self as manager | Rejected; zero writes | Correct local business guard |
| Department outside current branch | Rejected; zero writes | Correct local reference guard |
| Promotion audit throws | Failure; rollback called; raw synthetic exception returned | Rollback path exists but error detail leaks |
| Position move audit throws after assignment succeeds | Success; position already committed; no rollback | History/job-sync may be incomplete without warning |
| Transaction begin returns false | Success; 3 mock writes | Service fails open to nontransactional changes |

These are executions of production service logic with in-memory dependencies, not MySQL rollback/concurrency acceptance. `correctPrimaryAssignment()` also tolerates transaction-start failure. No database uniqueness constraint enforces single active primary or active seat occupant; the service must provide locking/transaction guarantees. Current data contains no duplicate active primary or seat occupants; race tests were not run.

Same-day job changes overwrite the existing same-day assignment row; separate movement audit snapshots preserve history when their write succeeds. Manager changes affect job-assignment consumers, but old Directory/position-derived manager readers may still disagree. No future scheduling was added.

## 10. Employee Configuration Results

`employee-configuration` and compatibility `employee-setup` routes both use `EmployeeSetupApiController` → `HRMSEmployeeSetupModel` → `employees/setup.php`.

The sidebar contains only the requested three Employee links. Although the shell route map still names `employee-setup`, its `resolveRoute()` fallback resolves visible sidebar links such as `employee-configuration`; absence from the fixed map alone is **not** a confirmed navigation bug.

Organization, designations, positions/headcount, attendance modes, employment types and statuses are present. Departments are exposed within the operational configuration UI. Existing mutation controllers are reused rather than duplicated. Local read and empty-state render succeeded.

Optional org/profile loads are caught individually with warning support; missing tables have empty-data/availability handling. This was code-reviewed; a missing-table database was not created. Core department/designation queries still require their contract columns.

Departments show employee counts and approved plans; designations show department, code, pay grade, level and reporting-designation fields. Employee and Recruitment use the same HRMS department/designation IDs in their queries. ERP common-master mirrors still exist outside these V1 read models; no ID normalization occurred.

Attendance mode editing reuses `HRMSOrganizationApiController::store_profile()` and `HRMSOrganizationModel`, with existing JSON config fields and effective dates. The list describes GPS-only when `live_photo_required` is absent, but the self-attendance backend defaults absent photo policy to required. The edit drawer also defaults absent per-action flags to true rather than inheriting explicit global false. This can show/change a policy incorrectly when saving older profiles.

Employment types and employee statuses are fixed reference lists. No promise of editable new enum values is made. No schema alterations are necessary to render them.

## 11. Organization Hierarchy Results

`OrganizationApiController` → `OrganizationService` → `OrganizationModel` / `OrgUnitModel` → `hrms_org_units` and existing HRMS references. Configuration uses this backend even though its standalone page is hidden.

Local findings: 21 units, zero invalid/out-of-brand parent joins, zero nodes with cycles in ancestry. Source validates self-parent, descendants, parent brand, branch brand, head brand and duplicate department mapping. Update keeps parent changes on the separate move operation; Configuration sends update and then move, so the two HTTP requests are not atomic.

Head validation checks brand membership but does not consistently require an active employee in `normalizePayload()`. Linked department and branch are validated independently, not checked for mutual branch consistency there. These are validation gaps visible in code, not demonstrated bad current rows. Orphan/cycle mutation tests, rollback and concurrent edits were not run.

## 12. Headcount / WorkforcePlanningService Results

The Configuration coverage summary and Hiring Request context call **the same `WorkforcePlanningService`**. Its scope key is branch + department + designation + employment type within a brand.

Actual shared formula:

`Available = max(0, Planned − Active − Joining − RemainingRecruiting − Pending)`

Active counts real active `hrms_users` employee records. Joining uses accepted offers not yet completed/cancelled through onboarding for open/paused jobs. Recruiting is remaining job openings after joined/hired and joining allocations. Pending counts unconverted new-position requests in submitted/under_review/approved. Replacement requests are not included in this new-position bucket.

Executed example: 10 planned, 5 active, 1 joining, 2 recruiting, 1 pending → **1 available**. Request 1 → `WITHIN_PLAN`; request 2 → `WORKFORCE_PLAN_EXCEPTION`. `HiringRequestWorkflowService::approve()` consults the same context and demands exception justification when exceeded. No approval was submitted.

Brand 1 aggregate: Approved 16, Active 25, Joining 5, Recruiting 14, Pending 0, Available 9; 21 unplanned roles, 13 overstaffed roles. This is the **sum of per-scope nonnegative availability**, not subtracting the global totals. Vacancies in one role are not cancelled by overstaffing another; the aggregate is not itself evidence of a formula bug.

**Confirmed discrepancy:** `HRMSEmployeeSetupModel::getPositions()` counts active position assignments (without joining active employee status or primary restriction), then calculates `max(0, position.approved_headcount − assignments)`. It does not subtract Joining/Recruiting/Pending. The Positions table and plan table therefore show different “Available” concepts in one workspace. Position approved count and `hrms_headcount_plans.planned_headcount` are still separate sources, despite shared summary integration. Do not silently change the configured workforce authority to conceal this.

Job `hired_count` is still a fallback in job seat buckets; the Active Employee count itself is not a manually incremented Filled counter. Accepted candidates on closed jobs and stale hired counters are integration edge cases requiring targeted Recruitment fixtures, not yet executed defects.

## 13. Recruitment Integration Results

Traced active chain:

Configuration plan → `HiringJobsApiController::workforceContext()` / `HiringRequestWorkflowService` → hiring request/exception → job → application/interview/offer → accepted offer → `RecruitmentOnboardingWorkflowService` → verified Factor/ERP identity → `RecruitmentEmployeeHandoffService::createEmployeeFromRecruitment()` → EmployeeProfileService + optional approved seat assignment.

The handoff validates brand, identity, candidate/onboarding/handoff IDs and idempotency key, distinguishes `positions` versus `legacy_headcount`, checks position/seat ownership/occupancy and wraps HRMS employee + assignment work in a shared connection transaction. It rejects cross-brand identity linkage explicitly. Legacy mode remains supported; no authority was switched.

Active headcount changes naturally when the resulting employee is active in `hrms_users`. The V1 Configuration read does not increment a Filled counter. Complete candidate/application/interview/offer/onboarding creation and cancellation/rollback scenarios were **NOT RUN** under this no-database-write audit. Existing Recruitment workflows were not rewritten or claimed newly certified.

## 14. Field / WFH Attendance Results

Record supplies existing URLs: `attendance/self/context`, `attendance/self/punch`, `attendance/self/evidence/{id}`. V1 self controls depend on own-record context. Punch controller obtains user and brand from authenticated HRMS context; posted target employee ID is not used as the attendance owner.

`HRMSSelfAttendanceModel` uses active employee status, effective attendance profile and approved WFH request. Field/mobile, remote/WFH and hybrid branches exist; remote-without-request is explicit configuration. Attendance is intentionally independent of Field Operations assignments/tracking.

Direct tests of the real location validator rejected missing values, coordinates outside range and 500 m accuracy against a 150 m limit; valid coordinates returned no error. Photo controller validates upload, MIME/dimensions/size; model requires photo according to the per-action policy and uses transaction/error cleanup. Evidence access is brand + own/reviewer scoped. Live-camera provenance beyond those checks is not claimed cryptographically proven.

Browser payload uses `action`, latitude, longitude, accuracy, device capture time and `live_photo`. No target employee ID is added by this V1 punch builder. Live capture, remote permission prompts, actual check-in/out, evidence retrieval and spoofed-session API tests were **NOT RUN**. Frozen Attendance source was untouched. The separate historical Tracking `session_store_unavailable` issue is not re-certified by this audit.

## 15. Permissions / Security Results

Authentication is inherited from `HRMSBaseController`; main-site authenticated session is authoritative, with subsequent HRMS bridge session context. Raw user/brand query hints are not sufficient authorization by design. No shared login flow was exercised or changed.

| In-memory permission set | Verify/Factor assets | Movements write | Configuration view intent |
|---|---|---|---|
| none (normal employee) | Deny | Deny | Deny |
| `users.view` | Deny | Deny | Allow |
| `users.create` | Allow | Deny | Deny |
| `users.update` | Allow | Allow | Deny |
| `payroll.view` only | Deny | Deny | Deny |

This table tests `EmployeePermissionResolver`, not full effective permissions after shared role normalization or legacy fallback. Actual HR Admin, HR Manager, Line Manager, Normal Employee, Payroll and employee-without-admin sessions were **NOT RUN**.

Important findings:

- Record identity/access/activity permission flags are ignored in V1 rendering (executed reproduction).
- Directory and Movements payloads are brand-wide despite department-scoped Record policy. Configuration's read guard includes `users.view`, so Directory-only permission also grants access to configuration data. This needs an explicit agreed read-scope matrix.
- Factor asset management is write-authority gated and uses current brand/session grant. Route/form Factor ID mismatches are rejected; document/bank mutation IDs are owner-bound in code. Full HTTP IDOR testing was not run.
- Shared `app/Config/App.php:510` has `csrf_protection = false`; `Filters.php` explicitly forces CSRF only for unrelated PMS routes. V1 forms include tokens, but merely including tokens does not enforce them server-side. This is a **shared-security report-only issue**; effective production overrides were not inspected and the global switch was not altered.
- Encryption fallback key and public document links require a security review before deployment. Do not solve this by opening broader permissions or exposing decrypted numbers.

## 16. PHP 7.4.33 Compatibility Results

**STATIC PHP 7.4 COMPATIBILITY PASS**

**ACTUAL PHP 7.4.33 RUNTIME = NOT RUN**

Executed:

1. Existing `php tests/hrms/check_hrms_php74_compat.php`: **281 PHP files**, zero reported compatibility issues. Covers active HRMS controllers/APIs/models/services/views plus five configuration files, including adjacent integration consumers.
2. `php -l`: **276 PHP files** in those runtime directories, plus the **five config files**, no syntax errors under PHP 8.2.31. New audit PHP harness also linted and executed.
3. `node tests/employees/audit_emv1_javascript.js`: ten Employee view script blocks and shell JavaScript parse; nine Directory filter cases pass.
4. Existing Employee Details inline JS syntax test passes.

Scanner checks modern tokens/functions and signatures; it is not equivalent to executing PHP 7.4.33. No newer CI API requirement was positively identified in the reviewed V1 paths. Full application bootstrap on exact production PHP/CI/extensions remains necessary. PHP 7.4 typed properties, nullable types and arrow functions are not inherently PHP 8 defects.

## 17. Linux / Server Portability Risks

- Preserve case: `app/Views/Hrms`, `API/V1/HRMS`, namespace mapping `Api` → `ROOTPATH . 'API'` in `app/Config/Autoload.php`. Do not flatten `app/` or substitute `HRMS` for `Hrms` in view paths.
- CI default DB must point to the Factor identity/asset store; HRMS and ERP business DB configs are distinct dependencies. HRMS-owned class names do not remove ERP DB contracts.
- Active V1 Directory intentionally avoids ERP/position enrichment; server `payload:employees` failure still needs actual server stage/log/schema evidence, not a blanket ERP dump import.
- Core HRMS SQL helpers have mysqlnd fallbacks, but some identity/ERP integration paths still use `get_result()` directly. No non-mysqlnd runtime was tested here.
- Required extensions/configuration include mysqli, fileinfo for uploads, OpenSSL for encryption and correctly configured writable HRMS storage. No live upload permissions were changed or tested.
- Apache `.htaccess` behavior is not portable to nginx automatically; document/evidence protection must be explicitly verified on the real host.
- Date-only movement rules depend on the application/server timezone. Test near midnight in the deployed timezone.
- Source uses scoped `--ems-*` tokens, Outfit inheritance, medium weights and internal scroll containers. No visual sign-off for theme token availability, overflow, focus, Lucide or mobile layout is possible from syntax checks alone.

## 18. Database / Data Findings

All 12 requested HRMS tables exist locally; full columns/indexes are recorded in the evidence JSON. No missing column was demonstrated as a blocker in the executed V1 reads.

| Table | Rows |
|---|---:|
| hrms_users | 39 |
| hrms_branches | 7 |
| hrms_departments | 29 |
| hrms_designations | 44 |
| hrms_org_units | 21 |
| hrms_positions | 18 |
| hrms_position_seats | 29 |
| hrms_employee_position_assignments | 18 |
| hrms_employee_job_assignments | 24 |
| hrms_headcount_plans | 9 |
| hrms_employee_attendance_profiles | 6 |
| hrms_audit_logs | 770 |

Aggregate integrity observations:

- Duplicate positive Factor IDs: 0.
- Duplicate active primary assignments: 0; duplicate active primary seat occupants: 0.
- Invalid organization parents: 0; cyclic ancestry nodes: 0.
- Department/employee branch mismatches: 0.
- Employee/designation department mismatches: **1**.
- Active position vs employee designation conflicts: 0.
- Active job-assignment vs employee core branch/department/designation conflicts: **17**.
- Active employees without a positive Factor ID: **8**.

The latter counts are existing-data findings, not automatic cleanup authorization. Unique indexes cover brand/employee code and brand/external user ID. Factor link and active assignment invariants are not all backed by unique constraints; concurrency verification and authority decisions must precede any index proposal.

## 19. Legacy Employee Master Classification

Classification is based on current references; no file was deleted. “Safe to retire later” means candidate for a separate full dependency/auto-routing review, not permission to remove now.

| Component | Classification | Reason |
|---|---|---|
| V1 `HRMSEmployeeDirectoryModel`, `HRMSEmployeeRecordModel`, `HRMSEmployeeSetupModel`, four V1 views | KEEP | Active page payload/view implementations |
| `HRMSEmployeesApiController`, `HRMSEmployeeModel`, Profile/Identity/FactorAsset services | DANGEROUS TO DELETE | Mutation/identity/asset contracts reused by self-service and Recruitment |
| `Employees/OrganizationApiController`, `OrganizationService`, `OrganizationModel`, `OrgUnitModel` | LEGACY BUT REQUIRED | New Configuration still calls these authoritative hierarchy mutations |
| `employees/organization.php` and standalone route | LEGACY BUT REQUIRED | Hidden but still directly routed; backend/shared callers must be preserved |
| `PositionsWorkforceApiController`, Position/Seat/Assignment models/services | DANGEROUS TO DELETE | Seats, history, reconciliation, Recruitment/Exit handoffs remain consumers |
| `employees/positions-workforce.php` and its route | LEGACY BUT REQUIRED | Hidden but active route still exposes governance tooling |
| `WorkforcePlanningService`, `WorkforceAuthorityService`, `WorkforceDemandService` | DANGEROUS TO DELETE | Headcount/authority/reservation integrations |
| `EmployeeMasterReadinessService`, `WorkforceReconciliationService` | KEEP | Readiness is consumed by reconciliation, not obsolete because V1 has a completion card |
| `RecruitmentEmployeeHandoffService`, `ExitEmployeeHandoffService` | DANGEROUS TO DELETE | Cross-module workforce contracts |
| `HRMSPortalModel` / HRMSBaseModel | DANGEROUS TO DELETE | Existing ERP identity/access adapter and persistence base |
| `Employees/EmployeeDirectoryApiController.php` | DUPLICATE | Not referenced by active V1 Directory routes; retains alternate domain implementation |
| `EmployeeMovementService.php` | SAFE TO RETIRE LATER | Active controller now uses SimpleEmployeeMovementService; no product caller found in searched app/API PHP tree; scripts/tests/dynamic callers still need retirement review |
| `getLegacyEmployeeDetailsPayload()` in HRMSEmployeesApiController | DUPLICATE | Older payload path retained; not the normal simplified record path; controller also has fallback behavior to review before removal |
| `departments.php`, `designations.php`, `branches.php`, `headcount-plan.php` | KEEP | Existing routes/contracts remain; config and recruitment links still depend on operational masters |
| Sidebar/shell `index.php`, `hrms.js`, Autoload/Routes/security config | DANGEROUS TO DELETE | Shared routing/theme/auth contracts, not Employee-only dead files |

## 20. Regression Findings Affecting Other Modules

No regression was introduced: 281 inventoried runtime files have identical hashes before/after. No Recruitment, Exit, Attendance, Appraisals, Payroll, Field Operations, Finance or Assets source was edited.

Report-only integration risks:

- Movement changes to core/job fields without position reconciliation can make Recruitment seats and manager-dependent Field Operations/Attendance review disagree.
- Document/identity helpers in HRMSEmployeeModel are reused by Recruitment; fixes must preserve existing response shapes and ownership checks.
- Shared CSRF and bank-key configuration need their owning security/deployment review.
- ERP identity synchronization remains a database dependency even after HRMS-owned adapter extraction. This audit does not authorize a login rewrite or replacement of production databases.
- Full cross-module regression execution is NOT RUN, not implied by unchanged hashes.

## 21. P0 / P1 / P2 / P3 Issues

P0 = data/security/production blocker; P1 = important workflow blocker; P2 = non-blocking functional issue; P3 = polish/cleanup/debt.

| ID | Priority | Finding | Evidence strength |
|---|---|---|---|
| EMV1-01 | P0 | Record renders denied identity/access/activity | Executed synthetic view reproduction + controller trace |
| EMV1-02 | P0 | Full sensitive document/account numbers retained in plaintext document metadata and returned | Executed collection helper + save/list trace |
| EMV1-03 | P0 | Employee document links lack equivalent application download authorization | Storage/view/Apache-rule trace; anonymous server GET not run |
| EMV1-04 | P1 | Manual employee creation can leave partial ERP/HRMS/role/audit state | Ordered write-path review; real failure injection not run |
| EMV1-05 | P1 | Movement proceeds when transaction cannot begin | Executed memory failure injection |
| EMV1-06 | P1 | Position movement succeeds despite missing secondary history | Executed memory failure injection |
| EMV1-07 | P1 | Promotion/transfer can diverge from branch/position authority | Executed synthetic paths + authority/read comparison |
| EMV1-08 | P1 | Configuration has competing “Available” formulas | Exact source formulas + shared capacity test |
| EMV1-09 | P1 | Record lacks current position and reporting manager | Executed read payload keys + view trace |
| EMV1-10 | P1 | Upload metadata persisted before file validation, no compensation | Exact save ordering review |
| EMV1-11 | P1 | Directory/movement/configuration actor scope inconsistent with Record | Controller/service parameters and guard review; persona HTTP not run |
| EMV1-12 | P2 | Ambiguous identity/legacy ID comparisons and overly broad phone matching | Executed phone helper + lookup trace |
| EMV1-13 | P2 | “Verified”/“uploaded” completion can overstate evidence | Predicate/read/save trace |
| EMV1-14 | P2 | Movement/storage errors expose internal exception text | Executed movement error injection; storage branch review |
| EMV1-15 | P2 | Attendance policy display/edit defaults differ from backend | Matching key/default source comparison |
| EMV1-16 | P2 | Organization head/branch-department consistency checks incomplete | Validation-path review |
| EMV1-17 | P3 | Drawer focus containment/return, tab keyboard semantics and long-list scale need acceptance | Source review; browser validation not run |
| EXT-01 | P0 | Shared CSRF disabled in checked-in default configuration | Config/Filter source; deployed override not checked |
| EXT-02 | P0 | Known encryption fallback key when no environment key configured | Source-confirmed fallback; deployed key state unknown |

No assertion is made that all P0 risks were exploited or are unmitigated by unknown production infrastructure. They block an unconditional readiness verdict until verified/remediated.

## 22. Exact Files Requiring Fixes

These are proposals only. No fix below was applied.

| Defect | File and method/section | Problem / impact | Recommended minimal fix |
|---|---|---|---|
| 01 | `API/V1/HRMS/HRMSEmployeesApiController.php` — `getSimpleEmployeeRecordPayload()`; `app/Views/Hrms/pages/employees/details.php` — Identity & Access / Activity | Permission-blind sensitive payload/rendering | Redact/omit denied fields and skip denied audit loads server-side; show a restricted tab state; add manager/self/payroll regression cases |
| 02 | `app/Models/HRMS/HRMSEmployeeModel.php` — `collectFactorDocumentTextDetails`, `saveFactorUserDocument`, `getFactorUserDocuments` | Full numbers survive visible masking | Use existing encrypted field architecture; remove sensitive JSON keys from read responses. Review existing stored plaintext separately; no blind data rewrite |
| 03 | `app/Models/HRMS/HRMSEmployeeModel.php` — document file URL mapping; `API/V1/HRMS/HRMSEmployeesApiController.php`; `app/Config/HRMS_Routes.php`; `app/Views/Hrms/pages/employees/details.php` | Public link bypasses Employee permission decision | Add/reuse Employee-owned authorized download path and narrowly protect only employee-document storage. Preserve DMS/Factor ownership and shared public assets. Hosting rule location must be verified before choosing an exact deployment-rule file |
| 04 | `app/Services/HRMS/Employees/EmployeeProfileService.php` — `createEmployee`; `app/Models/HRMS/HRMSEmployeeModel.php` — `prepareEfactorEmployeePayload`, `createEmployee` | Non-atomic creation and inconsistent cross-brand direct-create guard | Validate refs/link policy first; mandatory HRMS transaction for employee/role/audit; handle ERP sync idempotently with explicit failure reporting, not a claimed cross-DB rollback |
| 05 | `app/Services/HRMS/Employees/SimpleEmployeeMovementService.php` — `apply`; `app/Services/HRMS/Employees/EmployeeAssignmentService.php` — `correctPrimaryAssignment` | Writes continue after begin failure | Fail before mutation when transaction start fails; define ownership for existing outer transactions and verify commit result |
| 06 | `app/Services/HRMS/Employees/SimpleEmployeeMovementService.php` — `applyPositionMovement`; assignment service above | Position committed before required job/audit writes | Coordinate required HRMS writes in one transaction or explicitly report/reconcile partial history, without silently returning complete success |
| 07 | `app/Services/HRMS/Employees/SimpleEmployeeMovementService.php` — promotion/transfer/department branches | Core state diverges from governed assignment | Validate target branch/department/designation together; when position-governed, require the existing appropriate approved-seat path rather than independently overwriting core fields |
| 08 | `app/Models/HRMS/HRMSEmployeeSetupModel.php` — `getPositions`, `getHiringCapacity`, coverage merge; `app/Views/Hrms/pages/employees/setup.php` — Positions/Capacity | Different authority/formula behind identical labels | Use the agreed authority and shared capacity calculation for recruiting availability; label physical seat vacancy separately; count only valid active primary employee occupants |
| 09 | `app/Models/HRMS/HRMSEmployeeRecordModel.php` — `getEmployeeRecord`; `app/Views/Hrms/pages/employees/details.php` — Employment | Missing position/manager context after movements | Add optional fail-soft authoritative assignment/manager reads and display them; do not reintroduce unrelated payroll/attendance hydration |
| 10 | `app/Models/HRMS/HRMSEmployeeModel.php` — `saveFactorUserDocument`, `saveFactorDocumentFile` | Failed uploads can leave metadata/files | Validate complete metadata/type/files before writes; transaction plus fixture-owned file compensation; check insert/update result and required type flags |
| 11 | `API/V1/HRMS/HRMSEmployeesApiController.php` — Directory payload; `app/Models/HRMS/HRMSEmployeeDirectoryModel.php`; `API/V1/HRMS/Employees/EmployeeMovementsApiController.php`; `app/Services/HRMS/Employees/SimpleEmployeeMovementService.php`; `API/V1/HRMS/Employees/EmployeeSetupApiController.php`; `app/Services/HRMS/Employees/EmployeePermissionResolver.php` | Brand-only reads/overbroad config guard | Apply server actor scope consistently and agree explicit Configuration authority; preserve separate Employee self access |
| 12 | `app/Models/HRMS/HRMSEmployeeModel.php` — identity lookup/duplicate/phone helpers; `API/V1/HRMS/HRMSEmployeesApiController.php` — verify/invite | Ambiguity, numeric ID collisions, false invitation suggestion | Reject ambiguous identities, distinguish storage failure from no-match, use provenance-aware legacy fallback, agree normalized phone contract; retest Recruitment consumers |
| 13 | `app/Models/HRMS/HRMSEmployeeDirectoryModel.php` and `HRMSEmployeeRecordModel.php` — identity status; `app/Views/Hrms/pages/employees/details.php` — completion | ID/metadata existence mislabeled as verification/upload | Distinguish linked from verified and metadata from an actual accessible stored file |
| 14 | `app/Services/HRMS/Employees/SimpleEmployeeMovementService.php` catch; `app/Models/HRMS/HRMSEmployeeModel.php` storage-directory catch | Exception text escapes to client | Generic client message plus internal diagnostic reference/log |
| 15 | `app/Views/Hrms/pages/employees/setup.php` — attendance list and edit data defaults | Defaults can misrepresent/change policy | Mirror existing backend inheritance for global/per-action photo settings; do not change frozen Attendance rules |
| 16 | `app/Services/HRMS/Employees/OrganizationService.php` — `normalizePayload`, `assignHead` | Inactive head and incompatible linked department/branch can pass brand-only checks | Validate existing active-employee/department-branch contracts; preserve intended company-head exceptions |
| 17 | `app/Views/Hrms/pages/employees/list.php`, `details.php`, `setup.php`, `movements.php` — drawer/tab handlers | Focus/keyboard behavior not verified; no focus trap evident | Browser-test then add scoped focus containment/restore and tab keys where actually missing; no redesign |

External proposals, **report only**: `app/Config/App.php` and `app/Config/Filters.php` for a coordinated CSRF rollout; `HRMSEmployeeModel::encryptSensitiveValue()` plus deployment key configuration for encryption-key handling. No shared security configuration change should be bundled silently into Employee cleanup.

## 23. Database Changes Required

**NONE positively proven necessary for the executed V1 reads. Database changes executed: none.**

All requested local HRMS tables and existing Factor asset tables are present. The observed gaps can first be addressed with backward-compatible code, authorization, transaction and validation changes. No SQL migration is proposed or generated solely because application invariants lack database constraints. A concurrency reproduction and agreed authority policy are required before proposing unique active-assignment constraints.

This does not certify an unseen server schema. Do not replace/import a production database or normalize the existing mismatches on the basis of this audit.

## 24. Test Cleanup Proof / Changed Files

- Real fixture rows inserted: **0**. Real employees changed: **0**.
- Uploaded fixture/evidence files created: **0**. Emails sent: **0**.
- Real check-ins/check-outs, Recruitment requests and invitation sends: **0**.
- Both local DB connections were placed in read-only transactions and rolled back in `finally`. Before/after row-content SHA-256 fingerprints for all 12 target HRMS tables matched. Checks ran repeatedly with stable aggregate results.
- Synthetic identities, movement writes, session grants and exception text existed only in memory.
- Product source manifest: **281** runtime files inventoried across HRMS controllers, models, services, views, APIs and assets; **0 changed**, **0 removed**. Full paths/hashes in evidence JSON. Other modules were not edited; the hash inventory is not claimed to cover every file in the whole ERP repository.
- Workspace has no Git repository metadata available; no attribution of pre-existing changes to this audit is made.

Exact audit-created files:

1. `tests/employees/audit_emv1_readonly.php` — repeatable non-mutating read/render/rule/failure-injection evidence.
2. `tests/employees/audit_emv1_javascript.js` — syntax and isolated Directory filter tests.
3. `docs/hrms/EMPLOYEE_MASTER_V1_AUDIT_EVIDENCE.json` — sanitized machine-readable results and hashes.
4. `docs/hrms/EMPLOYEE_MASTER_V1_END_TO_END_AUDIT.md` — this report.

No emergency boot fix was needed. No earlier diagnostic file was deleted or modified during this V1 audit.

## 25. Final Recommended Next Actions

1. Review the security and authority findings before authorizing changes. First slice: Record permission enforcement, sensitive document response sanitization and a verified protected file-delivery plan.
2. Agree the Employee/HR Manager/Payroll read and write scope matrix and which position/headcount authority applies to V1. Preserve existing Recruitment exception/seat contracts.
3. Repair movement atomicity/assignment synchronization and upload/create partial-write behavior with disposable fixtures in a separately authorized test run.
4. Add fail-soft position/manager context to the Record and align Configuration photo/capacity labels; do not redesign the module.
5. Provide a connected **local** authenticated test browser for responsive/light/dark/keyboard acceptance and exact PHP 7.4.33 runtime for target execution. Do not use production employee records as fixtures.
6. Re-run focused failures and the authorized full lifecycle suite, including clean rollback/concurrency, before any deployment or legacy retirement. Keep the standalone Organization/Workforce code until that dependency review is complete.
