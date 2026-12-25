# Employee Master V1 Remediation Phase 1

Date: 2026-09-11  
Scope: Employee Master V1 security and permission remediation only  
Result: **PASS with stated runtime limitations**

## Outcome

The authorized Phase 1 defects have been remediated without redesigning Employee Master, changing the database schema, or altering the deferred movement, workforce, Recruitment, Attendance, Payroll, Exit, or legacy-page work.

The implementation now:

- removes the Employee Directory shortcut from a normal employee's own My Profile DOM unless the resolved actor has Employee Directory access;
- prevents Identity & Access, Activity, Bank, and Documents data from being queried or returned when the corresponding permission is denied, and renders explicit restricted states in the view;
- replaces Employee Master document file paths with authenticated, brand-scoped, record-scoped and ownership-checked streaming routes;
- removes sensitive identity/account values recursively from newly saved and returned ordinary document JSON metadata while retaining safe masked/last-four display data;
- rejects full bank-account saves when a valid configured encryption key or OpenSSL encryption is unavailable;
- removes the registered Employee debug routes and hard-disables directly auto-routed debug helpers outside the development environment.

No existing production document metadata was rewritten.

## Defects Fixed

### 1. Self-profile Directory navigation

The details view now requires resolved Employee Directory access before it emits a Directory action. `isOwnProfile` remains available to preserve My Profile behavior, but being the record owner no longer grants an administrative navigation shortcut. This is a server-rendered DOM decision, not a CSS hide.

### 2. Employee Record permission enforcement (EMV1-01)

The controller now creates permission-aware Employee Record payloads and redacts identity and access fields before rendering. Optional activity, document, document-type, and bank queries run only when their specific permission allows them. The details view independently clears denied snapshots and displays clean restricted states.

Self access to intended basic information and self-service bank/document actions remains governed by the existing permission resolver. HR/Admin/manager access is not broadened and continues to use the existing record scope.

### 3. Employee document security (EMV1-02 and EMV1-03)

Document list/save/self-upload responses now provide an authenticated application route instead of a public `files/users/...` URL.

The file-delivery controller requires an authenticated HRMS context and current brand, verifies employee self/department/all record scope, checks document permission, joins file ownership to the requested Factor identity and document, validates the Employee Master storage namespace, rejects traversal, resolves the canonical existing path under the application files root, allowlists supported document MIME types, and sends safe content/disposition/cache headers. Missing, cross-brand, cross-user, or mismatched objects receive non-enumerating not-found responses where appropriate.

A narrow Apache deny rule protects only:

- `users/{id}/hrms/employee-master/employment-documents/...`
- the legacy Employee personal-document location `users/{id}/hrms/personal_docs/...`

The shared `/files` tree is not globally blocked.

For future writes and reads, ordinary JSON metadata recursively omits full sensitive fields such as document, Aadhaar, PAN, passport, national-identity, tax-identity and account numbers. Existing encrypted/hash/last-four fields remain the authoritative safe representation. Existing rows were not bulk changed.

### 4. Bank encryption fail-closed

The hardcoded fallback is no longer an encryption source. Key resolution accepts only configured environment/application values of sufficient length and rejects known placeholder patterns. If no secure key is present, OpenSSL is unavailable, or encryption fails, changing a full account number is rejected with a safe user message and an internal diagnostic that excludes the account number, key, ciphertext and stack trace. Existing masked reads remain unchanged.

### 5. Debug endpoints

The explicit `hrms/admin/db-test`, `hrms/admin/debug-db`, and `hrms/admin/debug-employees` routes were removed. The underlying Employee/API debug helpers and the shared controller's directly reachable database test now return not found outside `development`; development access additionally requires an authenticated brand administrator. This guards against the project's global auto-routing behavior.

## Permission Validation Matrix

| Required case | Result | Evidence |
|---|---:|---|
| Normal employee views own profile without Directory shortcut | PASS | Synthetic rendered DOM contains allowed own-profile information and no `data-er-action="directory"` control |
| Normal employee attempts another employee | PASS | In-memory record-scope test denies a different employee in `self` scope |
| HR/Admin views an employee | PASS | Authorized synthetic rendering preserves Directory navigation and permitted identity/access fields |
| Unauthorized request uses authenticated document route | PASS | Local unauthenticated HTTP request was redirected to login; controller authorization and ownership gates passed static/synthetic inspection |
| Authorized employee accesses own document | PASS (synthetic authorization path) | Self record scope and document permission feed the employee-scoped ownership lookup; no real employee/file was used |
| Authorized HR accesses permitted employee document | PASS (synthetic authorization path) | All/department record scope and document permission feed the same ownership lookup; no real employee/file was used |
| Viewer without bank permission | PASS | Denied bank sentinel is absent from rendered HTML and controller only queries the Factor bank store when `can_view_bank` is true |

Authenticated allow-path HTTP streaming was not exercised because no disposable logged-in HR/employee sessions and database-backed document records were created for this phase. The authorization decisions, response redaction, ownership predicates, traversal rejection, secure URL construction, route registration, and storage deny behavior were exercised without production data.

## Tests Run

| Test | Result | Detail |
|---|---:|---|
| `php tests/employees/run_emv1_remediation_phase1.php` | PASS | 18 PASS, 0 FAIL, 1 NOT RUN (exact PHP 7.4.33 runtime) |
| Changed PHP files: `php -l` | PASS | All seven changed product PHP/view/config files plus the new Phase 1 harness passed |
| `node tests/employees/audit_emv1_javascript.js` | PASS | All 10 active Employee page inline scripts and shell syntax passed; 9/9 Directory filter cases passed |
| `php tests/hrms/check_hrms_php74_compat.php` | PASS | 281 PHP files scanned; 0 PHP 7.4 static compatibility findings |
| `php spark routes` | PASS | Route collection loads; both protected document route families are registered; removed Employee debug routes are absent |
| Unauthenticated protected document request | PASS | Request did not stream a file and redirected to authenticated login flow |
| Direct Employee document storage request | PASS | Isolated probe beneath the protected Employee Master namespace returned HTTP 403; probe file and empty directories were removed |
| Source-manifest comparison | PASS | Six differences in the audit's 281-file source manifest are all Phase 1 files; no unexpected tracked-module differences were found |
| Fixture cleanup | PASS | Isolated `files/users/999999999` probe path is absent; no database fixture was created |

### Runtime status

`STATIC PHP 7.4 COMPATIBILITY = PASS`  
`ACTUAL PHP 7.4.33 RUNTIME = NOT RUN`

The installed CLI used for lint and synthetic execution is PHP 8.2.31. The implementation and test harness avoid syntax newer than PHP 7.4, but this does not substitute for executing the suite with the exact 7.4.33 binary.

Browser/UI acceptance with authenticated personas was not run because no controllable disposable authenticated sessions were available. The changed view was rendered with synthetic data, and its inline JavaScript parsed successfully.

## Database and External Effects

Database changes: **NONE**.

- No schema or SQL file was added or changed.
- No database fixture or production employee was created, updated, or deleted.
- No production document metadata was rewritten.
- No email or external message was sent.
- No persistent test file remains.

## Exact Changed Files

| File | Change | Scope/reason | Before SHA-256 | After SHA-256 |
|---|---|---|---|---|
| `API/V1/HRMS/HRMSEmployeesApiController.php` | Modified | Payload redaction, permission-gated loading, secure document routes/streaming, debug defense | `5D28DFD650B45BDB29782C8B1889082A6BC80D4E5882BFC5E42CC436BB56E91E` | `E8EF328C92064A64F433F5DEC0A45BA3CAC3E4D4FEDF2FE7806AB68EB2F4B373` |
| `API/V1/HRMS/HRMSEmployeeSelfServiceApiController.php` | Modified | Replace self-upload raw document URL with authenticated Employee route | `8970B489C8D94D3817D80817FF261BD9EC6D718E0478474797EF13E8068B997B` | `9ED2F59287409A68E48C902C88A2E71DF13B6660F36599F38196A4341C67F61B` |
| `app/Models/HRMS/HRMSEmployeeModel.php` | Modified | Ownership lookup, safe metadata, and fail-closed bank encryption | `9780C933E5B1C9BF9AE0E705BA1BB4D59DF43B145EC4F44A95504E3331A8F3EE` | `17EA3A0A734C7A75AE3FC6FA83CBE2693BD6ABE518B0148858B475FD7C23987B` |
| `app/Views/Hrms/pages/employees/details.php` | Modified | Permission-safe Record rendering and Directory navigation | `33C21A2DA59899584D31CA8846D757785999FA5957B5E717422B20C1288D5659` | `6E9BD78327C38597CC48292D67876951E766607A1852506F120E61A65AC2B332` |
| `app/Config/HRMS_Routes.php` | Modified | Add protected document routes and remove Employee debug routes | `544B316ED69BC729EAC4D65B9085582B1E1D70EA6B1E7970034430477517BEED` | `7CDC608D092B6719051435F030EB830C519ED9BF44128FC9C33284ECB9C68947` |
| `app/Services/HRMS/HRMSStorageService.php` | Modified | Direct shared dependency: mark only Employee personal-document namespaces as sensitive | `74BBBAD4A1E7D581792089D6FCF01B26FB3012F44C315B0C6A75DAD4A7EE10BA` | `5D12BFD16294B3EB654AB39FE07F5795F432E495EB1810AAC45D7D6C951EEC0E` |
| `files/.htaccess` | Modified | Direct shared dependency: deny direct HTTP access only to Employee personal documents | `6D49E3E65970709E0C8FA44D29C145C93BA6807E801FB1BF1699BF39D0148904` | `4E4A64E8336B8A518815333FD2DC308FD68612BB68806ED4A8560047C25D4916` |
| `app/Controllers/HRMS/HRMSController.php` | Modified | Direct shared dependency: production-disable auto-routed database test helper | `2CAFA986D90EFCD17BDBF9AF387FA06CACA0F60DC1F7E9302F4D98CBE8873D15` | `11BB61408B57489B582F18B024CBEC327733DB5ADDEBB4A739AA1EE15B795885` |
| `tests/employees/run_emv1_remediation_phase1.php` | Added | Repeatable synthetic/static Phase 1 regression harness | Not present | `ABCC3D7E816DFC035E289655C3BCFC131A5FFE6F8E1385204A15BE2B59375597` |
| `docs/hrms/EMPLOYEE_MASTER_V1_REMEDIATION_PHASE1.md` | Added | Required implementation and validation report | Not present | Generated report |

## Deferred Audit Findings Left Untouched

As required, this phase does not address:

- EMV1-04 manual Add Employee transaction/partial-side-effect redesign;
- EMV1-05 movement behavior when a transaction cannot begin;
- EMV1-06 position movement success after secondary history failure;
- EMV1-07 promotion/transfer and governed assignment synchronization;
- EMV1-08 competing headcount/availability formulas;
- EMV1-09 current position/reporting manager enrichment;
- EMV1-10 upload metadata/file compensation ordering beyond the authorized sensitive-metadata and protected-read changes;
- EMV1-11 broader Directory/movement/configuration actor-scope alignment;
- EMV1-12 ambiguous legacy identity/phone matching;
- EMV1-13 verification/upload completion semantics;
- EMV1-14 movement/storage exception-message hardening outside the changed document stream;
- EMV1-15 Attendance policy display/default discrepancy;
- EMV1-16 Organization validation refinements;
- EMV1-17 complete authenticated browser accessibility/scale acceptance.

Legacy Organization and Positions & Workforce files/routes remain present. Recruitment, Attendance, Payroll, Exit, Appraisals, Finance, Assets, and their workflow contracts were not modified.

## Blockers

No blocker prevents completion of the authorized Phase 1 code changes.

The two validation limitations are the unavailable exact PHP 7.4.33 runtime and unavailable disposable authenticated browser personas. Both are explicitly reported above and no result is overstated.

Phase 1 stops here. No movement, position-assignment, headcount, Recruitment, Attendance, Organization, or legacy-deletion work was started.
