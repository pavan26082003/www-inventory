# PMS End-to-End Final Audit

| Audit metadata | Value |
|---|---|
| Audit date/time | 7 September 2026; local inspection and final verification through approximately 15:35 IST (Asia/Calcutta, UTC+05:30). |
| Authoritative source | C:\Program Files\Ampps\www; runtime app, API, system and ProjectManagementAssets directories. |
| Git branch / commit | Unavailable: no usable Git executable/repository metadata was obtained. File-level SHA-256 inventory is supplied instead. |
| PHP used | PHP 8.2.31 CLI/local HTTP. Production target remains PHP 7.4.33; that interpreter was not available for execution. |
| Database/schema source | Read-only inspection of the configured local MySQL 8.0.46 project_management_db, information_schema, and configured ERP database; current source schema-readiness checks and available incremental SQL. |
| Live HTTP testing | Yes: anonymous shell/API requests, browser sign-in redirect, static-file headers and test-directory exposure. No authenticated browser session was available. |
| Database write tests | No persisted test writes were performed. Model probes used SESSION TRANSACTION READ ONLY on both PMS and ERP connections. Fault simulations overrode write/transaction methods in memory. The message write/dispatcher harness was deliberately not executed. |
| Environment limitations | No signed-in Administrator/Manager/Member/Viewer browser fixtures, no production host, no PHP 7.4 interpreter, no disposable seeded database. Sparse local data cannot demonstrate complete workflows. Responsive review is static/conceptual, not signed-in screenshots at five viewport sizes. |
| Scope and integrity | Audit only. No PMS source fixes, schema changes, real messages, role changes, uploads or deletes. Only this report and its JSON supplement are deliverables. |

Evidence labels used throughout: **Observed** = this audit's HTTP/DB/runtime result; **Code-traced** = implemented path inspected, not a completed user workflow; **Simulated** = actual method/function exercised with controlled in-memory substitutes; **Unknown** = live verification still required. PASS in a narrow check does not mean the whole module is release-certified.

The machine-readable supplement, [PMS_END_TO_END_FINAL_AUDIT.json](<C:/Program Files/Ampps/www/PMS_END_TO_END_FINAL_AUDIT.json>), contains the 60-file snapshot, all 338 explicit route declarations, handler existence/locations, permission and model-guard evidence, UI-consumer candidates, schema metadata and exact table counts. UI prefix matching is deliberately labeled as a candidate, not proof of actual execution. Dynamic permission expressions still require the role tests in section 14.

## 1. Executive Verdict

**BLOCKED BY CRITICAL DEFECTS**

PMS already contains substantial project-execution functionality. Projects, work, teams, planning, messaging, meetings, time entry, documents and reports are connected to real backend models and an installed schema. A new architecture or more modules are not the finish line.

Release is nevertheless a no-go for this snapshot:

- **SEC-01:** the local deployed webroot exposes test-harness discovery and backup/SQL artifacts without login. The discoverable Messages test script contains privileged fixture contexts and write/dispatcher operations without a CLI-only guard. Execution was not attempted.
- **AUTH-01:** project detail can return feature-specific data even when that user's module permissions exclude the feature. A restricted-context probe returned a milestone and timesheet summary through project detail.
- **DOC-01:** document creation/version responses can fail after persistence; API cleanup can then delete the uploaded file although its database record has committed. This was demonstrated with an in-memory post-commit fault.
- **MSG-01:** out-of-order conversation responses can display conversation A while the selected send target remains B. The actual view function reproduced this state mismatch.

These are concrete blockers, not a claim that every module is broken. Broad signed-in E2E, upload, worker and PHP 7.4 release acceptance remains **UNKNOWN**. The smallest route to completion is to fix these defects, finish consistency/reliability gaps in existing workflows, verify on a disposable representative dataset, and stop adding scope.

## 2. Overall Scorecard

Scores combine implementation maturity and demonstrated release assurance; they are not percentages of lines completed.

| Dimension | /10 | Reason |
|---|---:|---|
| Architecture | 6 | Correct ERP identity boundary and useful specialized services, but very large core model/global assets and read-time security bootstrap. |
| Core Functionality | 7 | Broad real CRUD/query implementation; full create-to-complete workflows not demonstrated. |
| Data Integrity | 4 | Installed FK structure is clean on current data; document commit/cleanup, role replacement and scheduled-send atomicity need repair. |
| Security | 3 | Strong membership/private-storage primitives coexist with confirmed local deployment exposure and aggregate permission leakage. |
| Permissions | 4 | Three layers exist; feature ceilings are bypassed in some aggregates and reads mutate catalogs. |
| UI Consistency | 6 | Shared enterprise tokens and page structures exist; several accumulated inline override layers remain. |
| UX / Workflow | 5 | Real actions and empty/error states, but conversation races, partial-send handling and navigation regression are material. |
| Responsive Design | 5 | Explicit desktop/tablet/mobile rules; no signed-in viewport certification, dense tables and competing sizing rules. |
| PHP 7.4 Compatibility | 6 | No PHP 8-only constructs found in bounded scans; PHP 8 lint is clean; exact target execution is missing. |
| Deployment Readiness | 3 | Local installed schema works; secure packaging, reproducible patches, scheduler operation and target-runtime acceptance are not established. |
| **Total readiness** | **49/100 = 49%** | Conservative release-readiness score; not a claim that only half the features exist. |

### Architecture map established before module judgments

| Layer | Authoritative implementation and responsibility |
|---|---|
| Bootstrap | [index.php](<C:/Program Files/Ampps/www/index.php>) loads [Paths.php](<C:/Program Files/Ampps/www/app/Config/Paths.php>); appDirectory is app and systemDirectory is system. app_19-05-26 is a backup, not the active application. |
| Framework / routing | CodeIgniter 4.1.1 from [CodeIgniter.php](<C:/Program Files/Ampps/www/system/CodeIgniter.php:47>). [Autoload.php](<C:/Program Files/Ampps/www/app/Config/Autoload.php>) maps Api to API. [Routes.php](<C:/Program Files/Ampps/www/app/Config/Routes.php:152>) includes [ProjectManagementRoutes.php](<C:/Program Files/Ampps/www/app/Config/ProjectManagementRoutes.php>). |
| Shell/auth/context | [Base controller:51](<C:/Program Files/Ampps/www/app/Controllers/ProjectManagement/ProjectManagementBaseController.php:51>) defines page permissions and navigation; inherited ERP Security_Controller provides session identity. ProjectManagementController serves the shell/page fragments; WorkItemController serves item detail. |
| Core API | [API controller:1](<C:/Program Files/Ampps/www/API/V1/ProjectManagement/ProjectManagementApiController.php:1>) owns projects, work, people, teams, milestones, agile/release, meetings, timesheets, documents, reports, settings and roles. Specialized API controllers cover Messages, Calendar, Timeline, relationships, custom fields, saved views, search, notifications and collaboration. |
| Models | ProjectManagementModel owns most domain and ERP-role integration logic. Fourteen PMS model classes include the base model and retired standalone-access compatibility shell. Calendar/Timeline project existing domain records; they do not need a new planning database. |
| Services | ProjectManagementStorageService, ProjectManagementCollaborationService and ProjectManagementNotificationService provide storage/cross-context discussion/notification orchestration. No inspected active model is misplaced under Services. |
| Presentation | 25 PHP view files plus [project-management.js](<C:/Program Files/Ampps/www/ProjectManagementAssets/js/project-management.js>) and [project-management.css](<C:/Program Files/Ampps/www/ProjectManagementAssets/css/project-management.css>). Many pages also own inline script/style. |
| Worker | [DispatchMessagingDue.php](<C:/Program Files/Ampps/www/app/Commands/ProjectManagement/DispatchMessagingDue.php>) exposes pms:messages-dispatch-due for scheduled messages and reminders. Installation/running schedule is unknown. |
| Persistence | 62 live PMS tables, 803 columns, 293 indexes and 46 declared FK relationships, all InnoDB. Shared ERP records remain authoritative for users/company/module access. |
| Available incremental SQL | [PMS_Messaging_Runtime_Remediation.sql](<C:/Program Files/Ampps/www/Databases/Patches/PMS_Messaging_Runtime_Remediation.sql>) reconciles three messaging enhancement tables. It is not a complete deployment baseline. |
| Storage | Normal uploader-owned files follow files/users/{factor_user_id}/pms/...; private Messages storage is outside the webroot and resolved through authorization. |

The focused inventory is 60 files: 57 PHP files, two static assets and one SQL patch. Shared ERP/auth/framework/server configuration was inspected as supporting scope, not treated as an independently audited ERP product.

### Explicit route inventory

| Controller | Declarations including aliases |
|---|---:|
| [ProjectManagementController.php](<C:/Program Files/Ampps/www/app/Controllers/ProjectManagement/ProjectManagementController.php>) | 8 |
| [ProjectManagementWorkItemController.php](<C:/Program Files/Ampps/www/app/Controllers/ProjectManagement/ProjectManagementWorkItemController.php>) | 1 |
| [ProjectManagementApiController.php](<C:/Program Files/Ampps/www/API/V1/ProjectManagement/ProjectManagementApiController.php>) | 233 |
| [ProjectManagementWorkItemRelationshipsApiController.php](<C:/Program Files/Ampps/www/API/V1/ProjectManagement/ProjectManagementWorkItemRelationshipsApiController.php>) | 6 |
| [ProjectManagementCustomFieldsApiController.php](<C:/Program Files/Ampps/www/API/V1/ProjectManagement/ProjectManagementCustomFieldsApiController.php>) | 10 |
| [ProjectManagementCalendarApiController.php](<C:/Program Files/Ampps/www/API/V1/ProjectManagement/ProjectManagementCalendarApiController.php>) | 2 |
| [ProjectManagementTimelineApiController.php](<C:/Program Files/Ampps/www/API/V1/ProjectManagement/ProjectManagementTimelineApiController.php>) | 2 |
| [ProjectManagementSearchApiController.php](<C:/Program Files/Ampps/www/API/V1/ProjectManagement/ProjectManagementSearchApiController.php>) | 2 |
| [ProjectManagementSavedViewsApiController.php](<C:/Program Files/Ampps/www/API/V1/ProjectManagement/ProjectManagementSavedViewsApiController.php>) | 10 |
| [ProjectManagementMessagesApiController.php](<C:/Program Files/Ampps/www/API/V1/ProjectManagement/ProjectManagementMessagesApiController.php>) | 44 |
| [ProjectManagementCollaborationApiController.php](<C:/Program Files/Ampps/www/API/V1/ProjectManagement/ProjectManagementCollaborationApiController.php>) | 12 |
| [ProjectManagementNotificationsApiController.php](<C:/Program Files/Ampps/www/API/V1/ProjectManagement/ProjectManagementNotificationsApiController.php>) | 8 |
| **Total** | **338** |

All 338 declarations resolve to existing controller methods. The root and trailing-slash GET entries normalize to the same path and handler; this is redundant, not a conflicting implementation. Canonical /api/v1/project-management/... routes coexist with local /project-management/... UI routes. Do not delete aliases simply because the current UI prefers the local route.

First-hop model evidence was mechanically resolved for 295 declarations; 315 have literal/prefix UI-consumer candidates. Remaining cases include shell handlers, dynamic URLs and aliases: **no consumer found is not proof of dead code**. The supplement records these limits per route. The common runtime access checks and feature-specific exceptions are explained in section 8.

Actual anonymous GET requests to /index.php/api/v1/project-management/projects and /index.php/api/v1/project-management/messages/init both returned 302 to ERP sign-in. This proves those requests did not return domain data anonymously; it does not prove every verb/route is secure. An API client expecting JSON must handle this inherited redirect behavior. Global auto-routing remains enabled at [Routes.php](<C:/Program Files/Ampps/www/app/Config/Routes.php:25>), so explicit-route inventory alone does not establish the complete HTTP attack surface.

## 3. What Is Working Well

| Feature | Evidence this audit | Why it matters |
|---|---|---|
| ERP-owned identity boundary | Base controller constructs context from ERP access; shared profile endpoints call ERPProfileModel. [ProjectManagementAccessModel.php](<C:/Program Files/Ampps/www/app/Models/ProjectManagement/ProjectManagementAccessModel.php:5>) explicitly disables standalone PMS authentication/bootstrap/user creation. | Avoids a second active user/company authority and keeps PMS independent of HRMS employee workflows. |
| Real core data sources | Administrator-context read-only probes returned 3 projects, 4 work items and a live dashboard payload. Manager scope returned 1 accessible project. | The core UI is not merely a set of static mockup views. These are model reads, not signed-in UI passes. |
| Project permission ceiling primitive | [Core model:9717](<C:/Program Files/Ampps/www/app/Models/ProjectManagement/ProjectManagementModel.php:9717>) checks the mapped module capability before project role permissions; projects.manage broadens project scope without generally bypassing feature-specific ceilings. | Correct foundation for layered access, when all callers actually use it. |
| Scoped channels | [Messaging model:2139](<C:/Program Files/Ampps/www/app/Models/ProjectManagement/ProjectManagementMessagingModel.php:2139>) and [Messaging model:2158](<C:/Program Files/Ampps/www/app/Models/ProjectManagement/ProjectManagementMessagingModel.php:2158>) check active direct membership or current team/project source membership; an administrative module role does not automatically open somebody else's DM. | Private conversations are not intended to become company-wide admin-readable channels. Live negative tests still needed. |
| Messages for active PMS users | [Messaging model:2558](<C:/Program Files/Ampps/www/app/Models/ProjectManagement/ProjectManagementMessagingModel.php:2558>) through hasActivePmsAccess and the Messages page access rule use active PMS access rather than requiring a special paid/privileged message role. | Matches the stated product policy. |
| Private attachment design | [ProjectManagementStorageService.php](<C:/Program Files/Ampps/www/app/Services/ProjectManagement/ProjectManagementStorageService.php>) prefixes private references, checks private-root placement and uses realpath containment for reads; Messages API validates the target and checks membership on download. | Good architectural separation from public/static user files. |
| Planning reuses execution records | Calendar and Timeline models query projects/work/milestones and optional sprint/release data. Dashboard reads existing execution summaries. | No duplicate planning entities are needed for v1. |
| Decision-focused Overview content | Existing Planning test: LIVE_PAYLOAD, DECISION_TOTAL, PLANNING_WINDOW, SCOPE_ENFORCED, EXCEPTION_FIRST_UI, PROJECT_WATCHLIST, REUSE_EXISTING_API and VISUAL_TOKENS passed. | Preserve the “What needs a decision this week?” hero; repair navigation instead of adding another dashboard. |
| Relationship model | [ProjectManagementWorkItemRelationshipModel.php](<C:/Program Files/Ampps/www/app/Models/ProjectManagement/ProjectManagementWorkItemRelationshipModel.php:91>) contains same-context validation, dependency-path checks and completion-blocker logic. | Dependencies are an implemented backend feature, not a missing speculative module. Mutation acceptance is untested. |
| Timesheet workflow exists | [Core model:6295](<C:/Program Files/Ampps/www/app/Models/ProjectManagement/ProjectManagementModel.php:6295>), [Core model:6405](<C:/Program Files/Ampps/www/app/Models/ProjectManagement/ProjectManagementModel.php:6405>), [Core model:6512](<C:/Program Files/Ampps/www/app/Models/ProjectManagement/ProjectManagementModel.php:6512>) and [Core model:6563](<C:/Program Files/Ampps/www/app/Models/ProjectManagement/ProjectManagementModel.php:6563>) implement create/edit/submit/review, identity checks, daily limits and work/project association validation. | Timesheets are not “not implemented”; finish their existing UX/data semantics. |
| Reports use SQL-derived execution data | [Core model:696](<C:/Program Files/Ampps/www/app/Models/ProjectManagement/ProjectManagementModel.php:696>) dispatches eight report types; workload/time/status sources are real tables. | Useful v1 reporting exists without a new analytics platform. |
| Installed schema readiness | Core schema readiness reported phase14j ready; Messaging readiness reported all 11 required messaging tables ready. All 46 declared FK orphan checks returned zero. | Current environment has the expected installed structure, though this does not prove deployability elsewhere. |
| Current syntax baseline | 57/57 PHP files linted on PHP 8.2; global JavaScript and 19 PHP-free inline scripts parsed without syntax errors. | A useful baseline before targeted fixes; not a PHP 7.4 or browser-runtime certificate. |

### Test ledger — results from this audit, not inherited audit claims

| Check | Result and interpretation |
|---|---|
| Browser shell | ERP sign-in redirect; no PMS DOM available for signed-in interaction. |
| Canonical API anonymous GET | Projects and Messages init returned sign-in redirects, not domain JSON. |
| Deployment artifact access | Tests/Messages directory GET 200; backup inventory HEAD 200; incremental SQL HEAD 200. |
| Live schema | 62 tables / 803 columns / 293 indexes / 46 FKs; zero orphan rows for the 46 declared references; zero cross-brand mismatches for declared relationships where both tables have brand_id. |
| Core read-only administrator probe | Dashboard, projects, work, My Work, teams/detail/capacity, Messages init, reports, calendar, timeline, milestones, settings returned payloads. Some nested project-role reads were suppressed/warned by read-only enforcement. |
| Core read-only manager probe | Projects returned one scoped project; teams/detail/capacity, Messages init, reports and settings returned payloads. Project detail/work/My Work/calendar/timeline were blocked by attempted catalog UPDATEs under the harness's read-only constraint. This is evidence of hidden writes, **not proof those GETs fail on the ordinary read/write connection**. |
| Restricted project-detail probe | Simulated limited permission context; real project read with catalog writes suppressed. Milestone data and timesheet summary returned although the feature module grants were absent. |
| Document post-commit fault | Simulated transaction/write events; injected exception on the second getDocumentDetail call produced failure after COMMIT. No real file or document row was created/deleted. |
| Conversation response race | Actual openThread function extracted into Node VM with deferred responses: final selected thread 22, displayed thread 11. No real message sent. |
| Existing Planning test | 8 passed, 2 failed; test ran against read-only connections. |
| PHP 8.2 lint | 57 passed, zero failures. |
| PHP 7.4 static compatibility scan | No PHP 8-only token/function/signature candidates found within stated scope; target runtime execution absent. |
| JavaScript parse | Global asset + 19 PHP-free inline scripts passed. Three PHP-interpolated inline scripts skipped: shell, Meetings, Timesheets. An initial naive extraction misread a PHP-containing script src attribute; corrected PHP-aware extraction removed that false alarm. |
| Messages runtime write harness | Not run: it can write files/rows, embeds privileged fixtures and invokes the dispatcher; existing rollback comments are not a safe isolated-test guarantee. |
| Full authenticated CRUD/role/file/worker E2E | UNKNOWN — LIVE TEST REQUIRED. |

## 4. Critical Blockers

### SEC-01 — Web deployment exposes development/test and backup surfaces

- **Severity:** Critical release blocker for this deployment configuration.
- **Module:** Deployment/security, with Messages as a concrete unsafe test entry point.
- **Files:** [run_messages_runtime_remediation.php](<C:/Program Files/Ampps/www/tests/pms/messages/run_messages_runtime_remediation.php:11>); [PMS_FILE_INVENTORY_BEFORE.csv](<C:/Program Files/Ampps/www/writable/backup/pms-safe-rollback-20260907-105113/PMS_FILE_INVENTORY_BEFORE.csv>); [PMS_Messaging_Runtime_Remediation.sql](<C:/Program Files/Ampps/www/Databases/Patches/PMS_Messaging_Runtime_Remediation.sql>); local Apache DocumentRoot configuration.
- **Route / method:** anonymous GET /tests/pms/messages/; HEAD /writable/backup/pms-safe-rollback-20260907-105113/PMS_FILE_INVENTORY_BEFORE.csv; HEAD /Databases/Patches/PMS_Messaging_Runtime_Remediation.sql.
- **Problem:** directory listing exposes the test script name; backup inventory and SQL are directly retrievable. The Messages harness has no CLI/auth gate, constructs privileged user fixtures, starts/opens a DM before its outer transaction and later executes global due messaging.
- **Reproduction:** all three safe HTTP checks returned 200; the directory listing links the PHP harness. Inspect its context block around lines 76–93, startDirect at 148, transaction at 158 and dispatcher call around 295. **Do not reproduce by executing this script against live data.** PHP execution was deliberately not requested by this audit.
- **Root cause:** application/development artifacts share a publicly served root; no effective deny rule protects these paths on the inspected Apache deployment. A script outside the normal app controller boundary does not inherit ERP authentication.
- **Smallest safe fix:** deny/exclude tests, database artifacts, backups and nonpublic writable content from deployed HTTP access; disable directory indexes; add CLI-only and explicit isolated-environment guards to mutation harnesses. Audit normal uploads for script execution/direct authorization bypass too. Preserve useful backups outside served paths.
- **Effort:** Small for immediate deny rules/guards; Medium for a verified deployment allowlist and test-fixture isolation.
- **Boundary:** confirmed locally, not evidence of exploitation or proof the production host has identical rules.

### AUTH-01 — Project aggregate bypasses feature-level permissions

- **Severity:** High security defect; release-blocking permission exposure.
- **Module:** Projects, with Documents/Milestones/Meetings/Timesheet summaries as affected aggregate paths.
- **Files / methods:** [Core model:986](<C:/Program Files/Ampps/www/app/Models/ProjectManagement/ProjectManagementModel.php:986>) getProjectDetail; [Core model:10311](<C:/Program Files/Ampps/www/app/Models/ProjectManagement/ProjectManagementModel.php:10311>) getReadableProjectIds; [Core model:5125](<C:/Program Files/Ampps/www/app/Models/ProjectManagement/ProjectManagementModel.php:5125>) getMilestones; [Core model:5510](<C:/Program Files/Ampps/www/app/Models/ProjectManagement/ProjectManagementModel.php:5510>) getMeetings; [Core model:6200](<C:/Program Files/Ampps/www/app/Models/ProjectManagement/ProjectManagementModel.php:6200>) getTimesheetSummary; [Core model:6769](<C:/Program Files/Ampps/www/app/Models/ProjectManagement/ProjectManagementModel.php:6769>) getDocuments.
- **Route:** GET project-management/projects/(:num), through the main API project-detail handler; canonical alias has the same model behavior.
- **Problem:** project.view is checked once, then several section queries only restrict readable project IDs. They do not consistently apply their feature module gate before inclusion in the aggregate. Standalone page/API restrictions do not repair the aggregate.
- **Reproduction:** a simulated brand-1 context for an existing project member with only project_management.access and project_management.projects.view could view project 1. With catalog writes intercepted, getProjectDetail returned one milestone and a timesheet_summary while canModule for milestones/documents was false. Seventy-five catalog UPDATE/statement attempts were suppressed by that harness. This is a controlled permission test, not a login as a real restricted account.
- **Root cause:** project membership/scope and permission to read a feature are treated as interchangeable. They are separate decisions.
- **Smallest safe fix:** gate each aggregate section using the same module capability and applicable project role/feature rule as its standalone operation; return omitted/explicitly unauthorized sections, never hidden data in JSON. Reuse these scoped read guards in other aggregates. Do not remove the module ceiling or grant contributors broad project-management rights to mask the issue.
- **Effort:** Medium, including negative tests across project detail/dashboard/planning/search/reports.
- **Boundary:** milestone/summary leakage is reproduced. Empty local document/meeting tables mean actual sensitive document/meeting rows were not observed leaking; their similar read path is code-traced.

### DOC-01 — Post-persistence response failure can delete committed file content

- **Severity:** High data-loss risk; release blocker.
- **Module:** Documents, initial upload and version upload.
- **Files / methods:** [Core model:6874](<C:/Program Files/Ampps/www/app/Models/ProjectManagement/ProjectManagementModel.php:6874>) createDocument; [Core model:7004](<C:/Program Files/Ampps/www/app/Models/ProjectManagement/ProjectManagementModel.php:7004>) createDocumentVersion; [API controller:894](<C:/Program Files/Ampps/www/API/V1/ProjectManagement/ProjectManagementApiController.php:894>) uploadDocument; [API controller:928](<C:/Program Files/Ampps/www/API/V1/ProjectManagement/ProjectManagementApiController.php:928>) uploadDocumentVersion; API removeStoredDocumentFile.
- **Route:** POST document upload/version endpoints recorded in the route supplement.
- **Problem:** a version is committed before response-detail hydration. A later exception is caught as if the operation had failed before commit. The API interprets failure as permission to delete the already stored upload. Initial upload similarly has post-insert detail work without an all-or-nothing persistence boundary.
- **Reproduction:** exercise the actual createDocumentVersion method with in-memory writes/transaction methods and a getDocumentDetail override that succeeds initially but throws on its post-commit read. Observed event order: BEGIN → deactivate prior current → insert new version → COMMIT → activity attempt → ROLLBACK attempt; result success=false. The controller cleanup branch then applies to that failure result. No real data was lost in the test.
- **Root cause:** persistence success and response enrichment success share one catch/cleanup contract. A rollback after a real commit cannot undo the committed row.
- **Smallest safe fix:** make persistence outcome explicit; complete validation before persistence; keep database work in a defined transaction; only remove upload bytes if the associated persistence definitely did not commit. Build safe success data before commit or treat post-commit hydration failure separately. Log/reconcile genuinely ambiguous outcomes rather than deleting their file.
- **Effort:** Medium. Add rollback, post-commit and missing-file tests before changing upload behavior.

### MSG-01 — Displayed conversation and send target can diverge

- **Severity:** High confidentiality/major-workflow risk; release blocker.
- **Module:** Messages frontend state.
- **Files / methods:** [Messages view:915](<C:/Program Files/Ampps/www/app/Views/ProjectManagement/pages/messages.php:915>) openThread; [Messages view:1112](<C:/Program Files/Ampps/www/app/Views/ProjectManagement/pages/messages.php:1112>) send; searchThread and silentRefreshActiveThread have related stale-response exposure.
- **Routes:** GET messages/thread/{id}; POST messages/send.
- **Problem:** openThread sets activeThreadId before fetch, then applies any completed response to activeThread without checking the requested ID/generation. Send uses activeThreadId, not the visible conversation payload.
- **Reproduction:** actual extracted openThread function with deferred network responses: open 11, open 22, resolve 22, then resolve 11. Render log becomes selected=22/shown=22, then selected=22/shown=11. Sending at that point targets 22 while the user sees 11.
- **Root cause:** independently mutable selected ID and displayed data without a response-generation check.
- **Smallest safe fix:** use an incrementing request generation or cancellation; only apply current-thread responses while the page is active. Disable send during unresolved thread transitions and assert displayed ID equals send ID. Scope reply/files/drafts deliberately on conversation changes.
- **Effort:** Small to Medium, including rapid-switch, polling and slow-upload interaction tests.

## 5. High-Priority Fixes

These should be finished before v1 but are not separately labeled critical deployment blockers. P0 items above remain first.

| ID / priority | Evidence, problem and smallest fix | Effort |
|---|---|---|
| PERM-02 / High | [Core model:12986](<C:/Program Files/Ampps/www/app/Models/ProjectManagement/ProjectManagementModel.php:12986>) ensureProjectRoleCatalog and [Core model:13333](<C:/Program Files/Ampps/www/app/Models/ProjectManagement/ProjectManagementModel.php:13333>) ensureErpPmsSecurityCatalog are invoked from reads. Existing system-role metadata and timestamps are rewritten; permission reads can trigger repeated catalog mutations and settings reads can run ERP catalog/assignment repair. Move seeding/repair to an explicit idempotent migration/admin action; make ordinary permission reads read-only. System-role description/default-access edits accepted by saveProjectRole can be reset on the next ensure. Do not claim the UI can disable system roles: the save guard already prohibits that. | Medium |
| PERM-03 / High | [Core model:8993](<C:/Program Files/Ampps/www/app/Models/ProjectManagement/ProjectManagementModel.php:8993>) saveModuleRolePermissions deletes and reinserts ERP permissions without an atomic checked transaction. erpExecute/erpInsert failures can return false/0 and be ignored before “saved” is returned. [Core model:9519](<C:/Program Files/Ampps/www/app/Models/ProjectManagement/ProjectManagementModel.php:9519>) has a similar non-atomic project-role replacement. Check every write, transact on the correct connection, preserve old matrix on failure, and audit only the committed result. Validate the policy for brand-null/global roles before allowing a brand admin to edit shared assignments. | Medium |
| DOC-02 / High | createDocumentVersion calculates nextVersion from the previously loaded record before locking. pm_documents has no unique (brand_id, root_document_id, version_no) index. Concurrent uploads can choose the same number and compete for is_current. Lock a stable root row, allocate next version inside the transaction and add an incremental uniqueness guard after duplicate preflight. | Medium |
| MSG-02 / High | [Messages view:1097](<C:/Program Files/Ampps/www/app/Views/ProjectManagement/pages/messages.php:1097>)–[Messages view:1211](<C:/Program Files/Ampps/www/app/Views/ProjectManagement/pages/messages.php:1211>) keep interval/visibility/resize callbacks without a page-dispose contract. [project-management.js](<C:/Program Files/Ampps/www/ProjectManagementAssets/js/project-management.js:513>) executes page scripts on navigation, and loadPage replaces the host. Returning creates a new closure while old polling can survive. getThread marks read, so detached page polling can clear unread state for a conversation no longer viewed. Add dispose, root.isConnected guards and generation checks; only mark read for the active visible conversation. | Small/Medium |
| MSG-03 / High | [Messages view:1096](<C:/Program Files/Ampps/www/app/Views/ProjectManagement/pages/messages.php:1096>) and [Messages view:1112](<C:/Program Files/Ampps/www/app/Views/ProjectManagement/pages/messages.php:1112>) persist the text message before sequential file uploads. Attachment failure reports “Message not sent” and leaves the original composer available to resend; retry can duplicate an already-delivered message. Preserve the message ID, distinguish text sent/file failed, and retry only failed attachments. Test switching conversation while send/upload is in flight. | Medium |
| MSG-04 / High | [Messaging model:1190](<C:/Program Files/Ampps/www/app/Models/ProjectManagement/ProjectManagementMessagingModel.php:1190>) sends and then marks a scheduled row sent; stale processing rows reset after ten minutes. Crash between message persistence and schedule marking can cause duplicate delivery. Claiming prevents ordinary concurrent claims, not crash-after-send duplication. Add a durable unique schedule-to-message idempotency key or one carefully bounded transaction. Worker failures need a nonzero exit/failure signal, not only green summaries/logging. Verify an installed scheduler and re-check revoked senders/memberships. | Medium |
| DATA-01 / High | [Core model:6136](<C:/Program Files/Ampps/www/app/Models/ProjectManagement/ProjectManagementModel.php:6136>) caps timesheet rows at 250; [timesheets.php](<C:/Program Files/Ampps/www/app/Views/ProjectManagement/pages/timesheets.php:147>) loads that subset and applies filters/week totals client-side. Old matching entries/totals can disappear once data grows. Timeline silently clips readable projects to 150 before its separate row-limit truncated flag ([ProjectManagementTimelineModel.php](<C:/Program Files/Ampps/www/app/Models/ProjectManagement/ProjectManagementTimelineModel.php:47>)). Reports also use bounded query limits. Push filtering/aggregates to the server; paginate or disclose partial results before export/decision totals. | Medium |
| EFFORT-01 / High | [Core model:3295](<C:/Program Files/Ampps/www/app/Models/ProjectManagement/ProjectManagementModel.php:3295>) combines user-wide weekly capacity with only work explicitly assigned to the currently selected team. Other-team/personal assignments do not count there. Either label it “this team's allocation” and avoid implying total availability, or show the cross-team total beside the team slice. Team utilization returns 0 for zero total capacity even with allocation, while member utilization uses 999%; make both show explicit over-capacity/no-capacity. No forecasting engine is needed. | Small/Medium |
| EFFORT-02 / High | Work logged minutes and workload report include all non-rejected time, not approved-only effort ([Core model:6756](<C:/Program Files/Ampps/www/app/Models/ProjectManagement/ProjectManagementModel.php:6756>), [Core model:9987](<C:/Program Files/Ampps/www/app/Models/ProjectManagement/ProjectManagementModel.php:9987>)). Report workload has logged hours and work counts but no clear estimate-versus-actual comparison. Keep provisional logged and approved actual distinct; add a small planned/actual/variance projection using existing estimate/time records. Add an explicit week selector/My vs review scope to the existing Timesheets view, not an attendance system. | Medium |
| DEPLOY-02 / High | Installed schema is ahead of the available reproducible patch set. Current code references capacity, relationships, saved views and other features without a located complete incremental deployment chain. Document prerequisite baseline, create only missing incremental deltas, prove clean install/upgrade in a scratch database and retain rollback/backup instructions. Never solve this by rerunning a full live dump. | Medium |
| ERR-01 / Medium–High | Model catches that return fail($e->getMessage()) bypass the central exception sanitizer because projectManagementResultResponse forwards the supplied message. Replace raw DB/runtime detail in user responses with stable public errors and log correlation IDs. Keep actionable validation messages. | Small |
| NAV-01 / Medium | Current dashboard is a separate navigation group; Planning contains Calendar/Timeline/Milestones but not Overview. getProjectManagementLandingPage returns the default dashboard. Existing regression fails both expected behaviors. Group the existing dashboard as Planning → Overview and restore the agreed role-aware default while honoring saved preferences. The global JS still applies saved landing preferences; they are not wholly ignored. | Small |

Acceptance/test harness repair is itself release work: fixed IDs and live dispatch do not belong in a routine test run. Convert tests to isolated fixtures before broad mutation testing.

## 6. Module-by-Module Audit

Matrix shorthand: P = implementation present/partial; B = reproduced or code-traced broken behavior; U = live verification unknown; S = installed schema present for inspected requirements. “Responsive P/U” means rules exist but visible operation is unverified.

| Module | UI | Backend | DB | Permissions | Responsive | E2E | Verdict |
|---|---|---|---|---|---|---|---|
| Dashboard | P | P | S | P | P/U | U | PARTIAL |
| Projects | P | P | S | B | P/U | U | PARTIAL |
| Work | P | P | S | P | P/U | U | PARTIAL |
| Agile | P | P | S | P | P/U | U | DEFER as v1 requirement |
| People | P | P | S/ERP | P | P/U | U | PARTIAL |
| Teams | P | P | S | P | P/U | U | PARTIAL |
| Messages | B | P | S | P | P/U | B/U | BROKEN in rapid-switch/failure paths |
| Planning | P | P | S | P | P/U | P/U | PARTIAL |
| Meetings | P | P | S | P | P/U | U | PARTIAL |
| Timesheets | P | P | S | P | P/U | U | PARTIAL |
| Documents | P | B | S | P | P/U | B/U | BROKEN under post-persistence failure |
| Reports | P | P | S | P | P/U | U | PARTIAL |
| Settings | P | P | S/ERP | P | P/U | U | PARTIAL |
| Roles & Permissions | P | B | S/ERP | B | P/U | B/U | BROKEN in catalog/write-failure semantics |

No entire module is awarded PASS without its mutation/negative-access workflow. BROKEN above identifies a specific unsafe path, not an assertion that every action fails.

### Dashboard — PARTIAL

- **Working:** real summary, scoped projects, priority work, milestones/activity, decision hero/watchlist; administrator read and eight narrow Planning assertions passed.
- **Broken/missing:** intended Overview navigation/default regression; decision count and displayed queue need one explicit definition. Current summary adds risk/block/review/milestone categories, while the queue is a separately limited selection, so the displayed count is not a guaranteed count of unique rendered decisions.
- **UI/UX:** retain the decision-first question; explain “showing top N” and date boundaries rather than adding widgets.
- **Permissions/security:** project scope is present; AUTH-01 warrants negative testing of every aggregate section. Broad dashboard access must not imply all feature grants.
- **Database:** real records, not a new dashboard entity; read-time role bootstrap must leave this read path.
- **Required v1:** NAV-01, consistent counts/window semantics and restricted-role acceptance.
- **Defer:** extra analytics/forecasting/another Overview page.

### Projects — PARTIAL

- **Working:** create/edit/detail, owner, project configuration/features, member/role helpers, activity and related work/milestones/documents/time queries. Three projects exist.
- **Broken/missing:** AUTH-01; manager read probe is affected by catalog writes under read-only enforcement. Create-to-archive and owner transfer were not executed.
- **UI/UX:** project detail aggregates many sections; hide unavailable feature tabs/actions consistently and show per-section failures instead of a misleading empty/successful entire project.
- **Permissions/security:** module ceiling plus project roles exist, but project.view alone currently opens excessive aggregate sections.
- **Database:** members/roles/configurations and FK relationships exist; no current FK orphan observed. Multi-step membership/ownership changes need atomicity tests.
- **Required v1:** fix aggregate guards; exercise create → member → role → work → complete/archive, including a removed member and another brand.
- **Defer:** portfolio forecasting, additional risk registers and duplicate project settings centers.

### Work — PARTIAL

- **Working:** work list, My Work, board, detail, assignment/team association, dates/priority/workflow, estimate/story-point fields, checklist/acceptance/definition-of-done, comment/attachment paths and dependency model. Four live work items loaded under admin context.
- **Broken/missing:** no full assignment/status/comment/file/checklist/dependency chain was executed. No current “assignee runtime failure” was reproduced; an older task title is not current evidence. Permission catalog writes obstruct read-only non-admin probes.
- **UI/UX:** list/board/detail overlap needs consistent filters and navigation state; verify unsaved forms and permission-sensitive controls. Keyboard status movement must remain available when drag/drop is not.
- **Permissions/security:** canProject supports module ceilings; detail/relationship candidate scopes must be tested with nonmembers, removed assignees and cross-project IDs.
- **Database:** relationship/checklist/acceptance/definition-of-done tables exist but have zero local rows. Tags/watchers and other JSON/config-backed details need persisted round-trip tests rather than assuming a dedicated table.
- **Required v1:** certify existing assignment/status/completion-blocker behavior and file/comment failure recovery; preserve selected filters after mutations.
- **Defer:** more work item taxonomies, workflow engines and broad automation.

### Agile — DEFER as a mandatory v1 scope

- **Working:** sprint/backlog/release/story-point/burndown-related backend and schema are present within project execution. This is not an unimplemented idea.
- **Broken/missing:** zero sprints/releases/burndown snapshots locally; full backlog → sprint start → completion/carryover → burndown is untested.
- **UI/UX:** optional project features should not dominate non-agile project navigation or imply charts have live measurements without history.
- **Permissions/security:** agile/release feature flags and module/project gates require negative tests if enabled.
- **Database:** existing sprint/release linkage tables should be reused; do not add a second agile model.
- **Required v1:** either certify the currently exposed optional flow on seeded data or keep it disabled/clearly optional without breaking ordinary work/planning.
- **Defer:** making advanced agile planning/burndown mandatory for all projects.

### People — PARTIAL

- **Working:** ERP-backed directory and profile access; profile-shadow synchronization is named explicitly in the core model. Two pm_people rows are local metadata, not proof of duplicate login masters.
- **Broken/missing:** real user/profile edit round-trip, branch scoping and removal/revocation propagation remain untested.
- **UI/UX:** use People for shared identity and project participation; explain which changes are shared ERP changes versus PMS metadata.
- **Permissions/security:** view/manage-person guards require Member/Viewer checks; no self-service user-ID substitution should update somebody else.
- **Database:** shared ERP identity remains authoritative; legacy pm_users/pm_organizations each still contain one row and cannot simply be dropped.
- **Required v1:** verify profile edit by self, forbidden other-user edit, and updated name/photo propagation to shell, selectors and existing detail views.
- **Defer:** skills matrices, HR employee tracking and appraisal evidence.

### Teams — PARTIAL

- **Working:** directory/detail, members/lead, project-assignment paths, work/activity/settings and capacity query. One team/two memberships loaded. Project unlink/removal UI explicitly preserves historical membership/work rather than silently deleting it.
- **Broken/missing:** EFFORT-01 can overstate personal availability; no team-to-project mappings or saved weekly capacities exist locally, so assignment/capacity mutation is unverified.
- **UI/UX:** member/project/settings/workload tabs are real; dense split directory/workspace and nested scrolling need viewport acceptance. Explain that removing a team-project link preserves project membership.
- **Permissions/security:** teams.manage and project-assignment permissions are separate; company team directory visibility is not equivalent to team-channel read permission.
- **Database:** team/project/member and weekly-capacity structures are installed. Capacity is user/week/brand-wide, not inherently per team.
- **Required v1:** add/change lead, selective project participants, removal/archive and channel revocation test; label/fix capacity semantics and zero-capacity summary.
- **Defer:** resource forecasting, scenarios and productivity scoring.

### Messages — BROKEN in specific critical paths

- **Working:** real DM/channel/read-state models; replies, mentions, reaction/save/pin/context paths; protected storage helpers; schedule/reminder model and CLI. Init payloads load for both tested ERP-resolved contexts.
- **Broken/missing:** MSG-01 race reproduced; MSG-02 retained polling, MSG-03 partial sends and MSG-04 crash idempotency are code-traced. Worker execution/notification delivery/two-user browser flow not certified.
- **UI/UX:** composer/search/detail state must follow the selected conversation; failure messages must identify the operation that failed. Responsive rules already use dvh and mobile list/chat modes—do not describe the page as having no mobile implementation.
- **Permissions/security:** active PMS access is correctly the common entry policy; direct/channel/download membership is model-checked. Test removed users and direct-file denial, not admin-only happy paths.
- **Database:** 5 threads, 8 thread memberships, 4 messages and 1 attachment; no schedules/reminders/reactions/saves/pins in the local dataset.
- **Required v1:** repair four Messages defects and run two-user/unauthorized/file/worker acceptance on fixtures.
- **Defer:** bots, integrations and an automation engine; scheduling new attachments is explicitly not supported by the current composer and need not be added for v1.

### Planning — PARTIAL

- **Working:** Calendar/Timeline/Milestones use real backend projections and scoped source IDs; live administrator probes load. Existing dashboard contains the intended Overview content.
- **Broken/missing:** NAV-01; silent pre-row Timeline project clipping; model/permission-read dependency; no live dependency/date-edit cross-view reconciliation was performed.
- **UI/UX:** four destinations should be Overview, Calendar, Timeline, Milestones. Orphan planning.php should not become a second Overview. Show partial-result indicators and keep source-record navigation.
- **Permissions/security:** per-entity enabled types and source project scope are implemented; test all aggregates under feature-denied roles after AUTH-01.
- **Database:** no additional planning entities required. pm_project_plans is a legacy/optional concept; do not revive it just to support these projections.
- **Required v1:** canonical Overview grouping, date/filter/terminal-status consistency, explicit truncation and narrow-screen use.
- **Defer:** standalone dependency dashboard, allocation dashboard, scenario and risk systems.

### Meetings — PARTIAL

- **Working:** list/detail/create/edit, attendee/action-item tables, agenda/minutes/decision/follow-up fields and work-creation path; Calendar supports meeting records.
- **Broken/missing:** zero meetings/attendees/actions locally; not tested from creation through minutes/action conversion and calendar refresh.
- **UI/UX:** test meaningful empty state and the whole editor at short height; PHP-generated inline script remains unexecuted in browser.
- **Permissions/security:** standalone meeting gates exist; project-detail aggregate must not bypass them. Validate attendee/source IDs against selected project/company.
- **Database:** meeting, attendee and action-item linkage tables/FKs installed. Validate dates and follow-up work links atomically.
- **Required v1:** one created meeting, attendee update, minutes/decision save and one action-to-work conversion with permission denial cases.
- **Defer:** meeting recording, transcription and external calendar integrations.

### Timesheets — PARTIAL

- **Working:** own entry, project/work association, submit/approve/reject, daily limits, reviewer checks, filtered weekly KPI and work logged-time refresh.
- **Broken/missing:** empty local time data; client-filtered first 250 rows are not a complete weekly view; no clearly complete planned-vs-approved-actual report.
- **UI/UX:** “This week” is a KPI calculated from currently loaded/filtered entries. Finish week navigation and clearly separate My Timesheet from manager review; a new complex grid is not mandatory.
- **Permissions/security:** own draft/rejected edit and no self-review are enforced in model paths; approvals require module/project review authority. Test forged member/user/work IDs and revoked membership.
- **Database:** timesheet schema exists; status aggregates need agreed semantics and consistency with logged_minutes.
- **Required v1:** EFFORT-02, complete server-filtered totals, log → submit → other-user review → report reconciliation.
- **Defer:** attendance, clock-in/out, payroll, surveillance and billing automation.

### Documents — BROKEN under persistence failure

- **Working:** metadata, local uploader-owned storage, authorization-aware detail/download, version records, linked work/milestone/meeting validation and missing-path resolver.
- **Broken/missing:** DOC-01/DOC-02; no actual document row/physical file lifecycle validated. DMS-style storage-provider/reference fields are hooks, not proof of an operational external DMS integration.
- **UI/UX:** version failure must not imply nothing persisted; distinguish missing bytes from an empty library, and keep authorized current/version downloads explicit.
- **Permissions/security:** standalone upload/manage/download guards and MIME/extension restrictions exist; aggregate and direct public URL bypass need closure.
- **Database:** no unique root/version pair; no current document data to expose duplicates/orphans yet.
- **Required v1:** atomic persistence/cleanup, concurrency guard, unauthorized download/direct-file denial and missing-file tests.
- **Defer:** external DMS synchronization and enterprise retention engines.

### Reports — PARTIAL

- **Working:** project_health, delayed_work, milestone_progress, workload, template_usage, work_completion, timesheet_summary and blocked_work are dispatched to real queries.
- **Broken/missing:** workload reports counts and logged hours rather than a clear planned/actual variance. Bounds/filters may produce partial results; empty source modules do not demonstrate correct aggregates.
- **UI/UX:** report labels must state date basis (due date versus work date), time approval basis and partial-result status. Exports must match the visible scope and full filtered dataset.
- **Permissions/security:** reports.view is not permission to bypass company/project scope; decide and test feature-data exposure within reports explicitly.
- **Database:** reuse existing work/time/milestone tables; inspect execution plans on representative volume before speculative indexing.
- **Required v1:** source-to-report reconciliation, minimal planned/actual projection and complete filtered export semantics.
- **Defer:** new analytics dashboards/forecasting.

### Settings — PARTIAL

- **Working:** preferences/company PMS configuration plus shared ERP profile/company endpoints and photo/logo media endpoints. Successful profile updates attempt PMS shadow sync.
- **Broken/missing:** settings reads invoke security catalog repair; actual profile/company/photo propagation is code-traced, not saved/refreshed in this audit. Two databases/shadow sync are not a distributed atomic transaction.
- **UI/UX:** self-service Profile/Preferences should remain available to active users while Company/admin controls are separately gated; label shared ERP edits clearly.
- **Permissions/security:** shared-company writes use pmCanManageSharedCompany; identity comes from session context rather than submitted user ID. Negative live tests remain required.
- **Database:** ERP is source of truth; shadow-sync failures are logged, requiring a recoverable refresh/reconciliation path.
- **Required v1:** remove read-time repair; verify self/company permissions and immediate shell propagation plus refresh/persistence.
- **Defer:** another configuration center or duplicate company master.

### Roles & Permissions — BROKEN in persistence semantics

- **Working:** ERP module roles, PMS project roles, permission mapping, member roles and permission audit rows. Two active local ERP fixtures have admin/manager assignments.
- **Broken/missing:** PERM-02/03; model reads overwrite system-role metadata and role-matrix replacement can partially apply/claim success. Restricted aggregate bypass remains AUTH-01.
- **UI/UX:** clearly distinguish module role, project role and effective permission; retain protected admin/owner behavior and explain it. Do not represent UI checkbox state as proof of backend enforcement.
- **Permissions/security:** effective scope is layered; global/brand-null role edit policy needs explicit review. No live Member/Viewer UI/API test was possible.
- **Database:** 6 project roles and 96 role-permission rows; 5 permission audit rows. Legacy local module-role tables are empty but not the active authority.
- **Required v1:** atomic role writes, read-only effective-permission computation, persistence after refresh/relogin and cross-brand negative cases.
- **Defer:** a full RBAC redesign, custom policy language and new permission hierarchy.

## 7. End-to-End Workflow Audit

The table traces actual UI → route → backend → persistence boundaries. “Code-traced / U” does not certify the mutation.

| Workflow | Connected chain / current evidence | Where flow fails or remains unverified |
|---|---|---|
| User access | ERP session → Base context → page allowlist and API wrappers → ERP module assignment/permissions. Anonymous shell/API redirect observed; real ERP-resolved admin/manager contexts used for model reads. | No four-role signed-in sidebar/direct-URL/API test; role defaults and read-time mutation need repair. |
| Project creation | Projects editor → projects/store → createProject → pm_projects/config/membership/template logic. | Code-traced / U. Validate owner identity and rollback when membership/config initialization fails. |
| Project membership | Project detail/member controls → member endpoints → add/update/remove member/role → pm_project_members and roles. | Code-traced / U. Catalog writes interfere with read purity; feature aggregates leak after basic project.view. |
| Work assignment | Work editor/detail → work-items/store/update/move → canProject/assignee validation/workflow → pm_work_items and related structures. | Admin list read works; no complete assignment/status/comment/file round-trip. Test inactive/removed/mismatched assignees, not merely dropdown loading. |
| Team management | Teams workspace → teams/member/project/capacity endpoints → core team methods → team/member/project links and capacity rows. | Directory/detail read works; no current team-project/capacity data. Unlink preserves project members, so source-team revocation and project access must be distinguished. |
| Planning | Source project/work/milestone records → Calendar/Timeline models and milestone API → pages/source links. | Administrator query passes; Overview grouping fails; >150 projects can be silently omitted. Date/dependency view synchronization untested. |
| Messaging | Messages init/thread/send → Messages controller → MessagingModel → threads/messages/unread/notifications; attachments through storage service. | Wrong-conversation state reproduced; detached polling and partial-upload retry are unsafe; two-user delivery/read/notification acceptance absent. |
| Meetings | Meetings form → create/edit/action routes → meeting model methods → meeting/attendee/action rows; action conversion links work. | No live rows or end-to-end mutation. Must verify follow-up work and Calendar agree after editing. |
| Timesheets | Entry form → store/update/submit/review → owner/reviewer validation → pm_timesheets → work logged totals and reports. | Existing backend is present; zero data. First-250 local filtering and provisional/approved time semantics break confidence in weekly/report totals. |
| Documents | Upload → authorized file storage → metadata/version persistence → response detail → list/download. | Post-persistence detail failure can trigger physical cleanup of a committed row; parallel version creation is not serialized. |
| Reports | Report selector/filter → reports/data → scoped report query → source project/work/milestone/time data. | Read response works, not aggregate accuracy at volume. Planned/actual and total/export bounds need explicit acceptance. |
| Project completion | Work statuses/dependency blockers → project update/archive → dashboard/planning/report queries and channel source validation. | Code-traced / U. Certify terminal work, incomplete dependencies, historical time/docs, archived-channel policy and removal of active planning work together. |

Minimal acceptance fixture: one company with Admin, Manager, Member and Viewer, plus a second company and an unrelated user; two teams; two projects with different memberships; estimated/unestimated, blocked/overdue/terminal work; two milestones; one meeting with action; draft/submitted/approved/rejected time; two document versions; two DM users and scoped team/project channels. Use a disposable database/storage root, not this live sparse dataset.

## 8. Permissions & Access Matrix Findings

### Effective permission model

1. ERP session identifies the real ERP user and company/branch context.
2. ERP module assignment determines active PMS access.
3. ERP-owned PMS module permissions set the feature ceiling.
4. Project owner/member role and project feature settings determine permitted actions within that scope.
5. Object-specific checks add conversation membership, own timesheet/message ownership and file/source validation.

[Core model:9717](<C:/Program Files/Ampps/www/app/Models/ProjectManagement/ProjectManagementModel.php:9717>) is a sound ceiling primitive: administrative wildcard is explicit; ordinary projects.manage expands project scope but still requires mapped feature permissions. [Core model:10311](<C:/Program Files/Ampps/www/app/Models/ProjectManagement/ProjectManagementModel.php:10311>) only produces readable project IDs and must not replace feature authorization. UI navigation is convenience, never enforcement.

| Surface/action | Intended/implemented guard | Finding / required verification |
|---|---|---|
| Enter PMS | ERP session plus active PMS access/context; aliases normalized. | Anonymous redirect observed; revoked/expired session JSON behavior needs live testing. |
| Dashboard | Any-of dashboard.view/access plus scoped data. | Dashboard access is intentionally broad; aggregate data must remain feature-safe. |
| Projects list/detail | projects.view/project.view and company/project scope. | AUTH-01 allows feature sections via the broader project aggregate. |
| Work create/update/move | Mapped module work capability + project permission, identity/workflow checks. | Correct primitives; role-matrix reads have side effects. All direct routes/aliases need negative tests. |
| Manage project members | Project/member management and active ERP-user validation. | Persistence/revocation checks not executed. Team unlink is not automatically project-member removal. |
| Team directory/manage | teams.view versus teams.manage; assignment additionally checks project authority. | Directory visibility does not authorize channel contents. |
| DM view/send | Active PMS access and thread membership; sender/action ownership. | No admin DM bypass seen; MSG-01 can still misaddress a legitimate authorized send from the UI. |
| Team/project messages | Active source, source membership/lead/owner rules and active PMS context. | Test membership removal/archive and scheduled sender revalidation; do not require an extra message-only role. |
| Message attachment download | Login → attachment lookup → thread/source access → private path resolution. | Code-traced positive architecture; unauthenticated/nonmember/cross-brand negative tests still U. |
| Timesheet edit | Own identity, editable status, valid project/work and daily limit. | Do not allow client member/user IDs to select another user's identity. |
| Timesheet review | Module/project review capability; self-review blocked. | Test mixed-role managers and rejected→edited→submitted lifecycle. |
| Documents | Module and project upload/manage/access checks plus scoped link validation. | Standalone checks do not cover aggregate/direct-public-file exposure by themselves. |
| Self profile/preferences | Current ERP user/context; self-service allowed without company-admin privileges. | Save-to-shell propagation not live-certified. |
| Shared company | pmCanManageSharedCompany; session-derived company/user. | Test Member/Viewer denied through both local/canonical routes and direct URLs. |
| Module/project roles | roles.view/manage plus protected admin/owner/system-role rules. | Non-atomic writes and read-time reset; global-role edit boundary requires explicit policy. |
| Reports/search/planning | Module/feature-type access plus readable source projects. | Re-test all aggregate field sets against feature-denied context; a visible feature selector is not sufficient. |

Available local role evidence: one active PMS Administrator/owner and one PMO Manager/manager assignment. There was no usable Member/Viewer browser fixture. The limited-permission aggregate probe was deliberately constructed in memory and is not claimed to be an actual saved role assignment.

Important distinctions:

- System roles cannot be disabled through the current save guard. This audit does **not** claim that supported disabling is later undone.
- Empty project-role matrices are generally forced to include project.view; failed partial replacement can still interact dangerously with “seed if no permissions” behavior.
- PMS Admin retains full module permissions intentionally. Do not make an admin checkbox-edit expectation the acceptance criterion.
- Branch and brand-null/global ERP role behavior needs fixture coverage. The code permits selecting roles with matching brand or NULL; a cross-company exploit was not demonstrated.
- Role changes must persist after page refresh, new request, relogin and another user's permission read, without silently reseeding or mutating administrator choices.

## 9. Database & Migration Findings

### Observed schema/data

All 62 tables are InnoDB. The 293 indexes include primary/unique/ordinary indexes; this count alone is not evidence of good query plans. Forty-six declared FK reference checks found no orphan rows. Where both referenced tables have brand_id, mismatch queries also found zero. These checks do not cover undeclared logical references or missing business-level same-project constraints.

| Exact current counts | Rows |
|---|---:|
| Projects / work items / milestones | 3 / 4 / 2 |
| Teams / team members / project members | 1 / 2 / 4 |
| Project roles / role permissions | 6 / 96 |
| Threads / thread members / messages / message attachments | 5 / 8 / 4 / 1 |
| Meetings / timesheets / documents | 0 / 0 / 0 |
| Team-project links / capacity weeks / work relationships | 0 / 0 / 0 |
| Sprints / releases / burndown snapshots | 0 / 0 / 0 |
| Scheduled messages / reminders / reactions / pins / saves | 0 / 0 / 0 / 0 / 0 |
| Legacy pm_users / pm_organizations / pm_people | 1 / 1 / 2 |
| Local pm_module_roles / pm_module_permissions / pm_module_role_permissions | 0 / 0 / 0 |
| Activity logs / permission audit logs | 7 / 5 |

Exact counts come from SELECT COUNT(*), not information_schema TABLE_ROWS estimates. Complete per-table counts and structural metadata are in the supplement. No business record bodies, credentials or private attachment bytes are reproduced there.

### Database risks

| Severity | Risk | Minimal remediation |
|---|---|---|
| Critical consequence | DOC-01 couples committed document metadata to subsequent destructive file cleanup. | Correct commit/cleanup contract; repair any detected historical missing-file rows by evidence, not bulk deletion. |
| High | DOC-02 lacks unique root/version and a stable version-allocation lock. | Preflight duplicates; serialize root updates and add the exact constraint with an incremental patch. |
| High | Role delete/insert operations are not atomic and some ERP write errors are ignored. | Correct-connection transactions, checked writes, durable before/after audit and failure rollback. |
| High | Runtime GETs update role catalogs/ERP assignments, requiring write privileges and obscuring real administration. | Explicit versioned catalog migration/repair, pure reads afterward. |
| High | Reproducible migration history is incomplete in the located workspace artifacts. | Document supported baseline and required incremental sequence; validate in scratch database. |
| High | Scheduled send persistence is not durably idempotent relative to schedule status. | Unique schedule delivery identity and crash-recovery test. |
| Medium | Many PMS logical relationships rely on brand/project predicates in code, not composite FK guarantees; message/team/custom-field/notification structures have varying FK coverage. | Enumerate undeclared references, run targeted orphan/same-project checks and add only useful constraints after preflight. Absence of a FK is not by itself a broken workflow. |
| Medium | Timesheet/report/Timeline result limits can hide valid records, especially when filtering after a capped fetch. | Server-side filter/totals, pagination and explicit truncation metadata. |
| Medium | Free-text estimate parsing and non-rejected logged totals represent different measurement bases. | Normalize/label effort consistently; preserve historic values with additive migration only if needed. |
| Low | Some single-column FK indexes coexist with brand-prefixed indexes. | Evaluate actual EXPLAIN plans and FK support before removing “duplicates.” No index deletion justified by names alone. |

Schema readiness verifies the installed local snapshot; it does not guarantee an upgrade can reproduce it or exercise every optional column. No missing table/column was reported by the current core/Messaging readiness checks. No full live rebuild is warranted.

The available messaging remediation SQL contains table creation for message saves, pins and reactions, not the entire 62-table model. Capacity, relationships, saved views and the full feature baseline need an auditable deployment artifact chain. Do not create an oversized replacement dump as a shortcut.

### Safe-to-remove / legacy DB artifacts

**No database table is approved for deletion by this audit.**

- pm_users and pm_organizations are legacy standalone-identity candidates, but each contains a row. Archive/ownership/reference checks and an explicit migration are required.
- Empty pm_module_roles, pm_module_permissions, pm_module_role_permissions, pm_user_module_roles and pm_user_permission_overrides appear superseded by ERP authority. Search external jobs/older clients, then deprecate deliberately; emptiness alone is insufficient.
- pm_people is used for PMS profile metadata/shadow behavior and is **not** safe to remove merely because ERP owns login identity.
- Empty pm_project_plans, sprint/release, custom-field and saved-view tables may support optional existing code. Do not equate no local rows with dead schema.
- Patch and backup artifacts should be moved out of HTTP reach/packaging, not destroyed; preserve recoverability.

## 10. Security Findings

### Critical

- **SEC-01:** unauthenticated access to test/backup/SQL surfaces is confirmed locally. The test script's unguarded privileged operations are code-traced; no live exploitation was attempted.
- The release package must not expose this report's detailed diagnostics either. These audit deliverables are created at the user-requested workspace path; exclude them from served/deployed public artifacts.

### High

- **AUTH-01:** feature data can leak through project aggregates despite unavailable standalone features.
- **MSG-01:** wrong displayed conversation can cause a user to send confidential content to another authorized but unintended conversation.
- **PERM-02/03:** security metadata changes on reads and unchecked partial role writes undermine trustworthy effective permission/audit behavior.
- Normal document/comment uploads use the required users/.../pms path beneath a typically public files root. The source's authenticated download handler cannot protect a directly served static URL. No actual document file was present to demonstrate content exposure, so this is a **configuration/code-derived risk**, not a tested document disclosure. Deny direct protected document/comment domains or enforce equivalent web-server authorization; keep intentional profile/logo media policy separate.
- Private Messages storage must remain outside every served root/alias. Its application check is good, but production aliases/symlinks/server mappings still need deployment verification.

### Medium

- **Exception output:** raw caught exception messages in failure arrays can reach clients. Central sanitization exists but is not consistently used.
- **CSRF:** PMS-specific filters are configured for project-management, project-management/* and api/v1/project-management/* at [Filters.php](<C:/Program Files/Ampps/www/app/Config/Filters.php:76>). Do **not** conclude PMS lacks CSRF from the global disabled setting. Token rejection/rotation, multipart upload and direct auto-routed variants need live tests. GET catalog writes and thread mark-read are additional side-effect concerns.
- **Uploads:** extension allowlist, byte-size limits, random server names and MIME active-content denylist are present. Messaging max is 10 MB; documents default to 25 MB within configured bounds. MIME inspection falls back to client MIME and allows unknown/empty MIME; this is not full content validation or malware scanning. Require server-side inspection for accepted types, reject known executables and prevent script execution under files.
- **Path traversal:** existing-path resolution uses normalized keys, rejects traversal and enforces realpath containment. This is a positive code finding, not proof against every platform/symlink configuration. Test canonical/private/legacy roots with malicious separators, traversal and symlinks.
- **SQL injection:** inspected PMS helpers use bound values, safe numeric limits and constrained table names. No confirmed injection was found. Dynamic filters/order/identifier paths still need adversarial tests; “all SQL safe” is not asserted.
- **XSS:** Messages text rendering generally escapes content; the app also builds extensive HTML strings and inserts page HTML. No stored-XSS payload was executed. Test names/comments/filenames/mentions/URLs/custom-field values and rich-text paths; MIME denial alone is not output escaping.
- **Auto-routing:** global enablement means verb/route allowlists cannot be assumed from the PMS route file alone. Test alternate controller URLs and ensure no write action is callable through an unprotected verb/path.
- **Audit logs:** activity and permission log models exist; some activity/shadow-sync failures are intentionally swallowed/logged. Security changes must only produce success/audit-after-state following confirmed persistence.
- **Worker/test isolation:** a harness that dispatches all due records cannot be considered safely rolled back just because some fixture inserts occur in a transaction.

### Low / operational hardening

- Anonymous API requests currently redirect to HTML sign-in, creating a poor expired-session JSON contract. Central request handling should recognize this and direct the user to reauthenticate.
- [index.php](<C:/Program Files/Ampps/www/app/Views/ProjectManagement/index.php:265>) loads lucide@latest from an external CDN. Pin/package the dependency for reproducible/offline builds and define a reasonable content-security policy. No upstream vulnerability claim is made here.
- Verify production cookie flags, TLS, error-display settings, log access/rotation and request/upload size alignment. Local inspection is not production TLS/cookie certification.
- Avoid leaking private attachment storage references in unnecessary client payloads; expose authorized download identifiers/URLs where possible.

## 11. PHP 7.4.33 Compatibility

### Confirmed safe areas within the inspected source

- All 57 focused PMS PHP files parse on local PHP 8.2.31.
- Token scan found no attributes, match expressions, nullsafe operator, enum or readonly tokens in those files.
- Scanned calls did not reveal unguarded PHP-8-only str_contains, str_starts_with, str_ends_with, array_is_list, get_debug_type, fdiv or preg_last_error_msg use in the focused PMS files.
- A PHP-tokenized, comment/string-stripped signature scan of PMS controllers/models/services/commands found no candidate union/intersection types, constructor promotion, named arguments, catch-without-variable, trailing parameter-declaration comma, mixed or never types.
- Existing typed properties, scalar/nullable return types, arrow functions, null coalescing and array syntax observed here are compatible with the specified 7.4 language baseline. These are language-surface observations, not dependency acceptance.
- Messaging worker/storage changes use ordinary PHP constructs and mysqli patterns rather than requiring a new PHP-8-only framework.

### Confirmed incompatible syntax/functions

**None found in the focused static scans.** This is not the same as a successful PHP 7.4 run. The scans are bounded and do not emulate the interpreter or analyze every transitive ERP/vendor library.

### Uncertain dependencies and execution

- The loaded CodeIgniter/ERP/shared-profile stack and installed vendor dependencies were not fully executed on PHP 7.4.33.
- Required extensions/configuration must match production: mysqli/mysqlnd behavior, fileinfo, mbstring where used, JSON, random_bytes, date/timezone, upload limits and filesystem rights.
- Newer local PHP/MySQL defaults can differ from the target host in exception behavior, SQL modes and date handling.
- PHP-interpolated shell/Meeting/Timesheet inline JavaScript was not rendered under an authenticated request for syntax execution.
- No dependency install/update was performed in this audit.

### Release verification required

Run PHP 7.4.33 lint on focused PMS plus touched shared ERP dependencies; run the isolated E2E/negative tests with the actual target extensions/SQL mode; invoke the CLI worker under the same executable used by the scheduler; verify all HTTP uploads/downloads on the deployed server. Preserve PHP 7.4 in every fix. Any future interpreter upgrade is a separately authorized ERP/platform decision, not a reason to slip PHP-8-only syntax into PMS.

## 12. UI/UX & Responsive Findings

This is a **static/conceptual audit**. A browser reached sign-in only. No statement below should be read as a captured visual defect unless a deterministic code issue is identified. Later CSS overrides were inspected; earlier superseded rules were not treated as the final layout.

### Viewport acceptance plan

| Size | Existing behavior / concrete risk to verify | Required pass condition |
|---|---|---|
| 1920×1080 | Messages opens details automatically from 1500 px; Teams and Timeline use dense multi-panel layouts. Main shell consumes part of viewport width. | Primary content remains legible with shell + details; long names/files do not displace Send or primary actions. |
| 1536×864 | Messages still uses desktop detail behavior close to threshold; available workspace width is not the same as viewport width. | Composer, thread title/search and details close control fit; no competing page/inner scroll prevents reaching the last item. |
| 1366×768 | Messages details become overlay below 1500; Teams later rules specify 390 px + 520 px minimum columns below 1500 until 1180. Browser/shell padding reduces remaining space. | No page-level horizontal overflow; overlay does not obstruct active composer; Teams filters and actions remain accessible. |
| Tablet (e.g. 1024×768 and 820×1180) | Teams stacks below 1180; Messages uses split panels until mobile breakpoint; shell becomes drawer around tablet width. | Directory → detail → Back navigation works, focus/drawer state clears, and short-height landscape retains action/footer access. |
| Mobile (e.g. 390×844 and 360×640) | Messages switches conversation/chat modes and dvh sizing; Timeline retains horizontal canvas with a 260 px sticky label panel. Tables/editors must fit or have deliberate internal scrolling. | No body overflow or cut-off primary control; keyboard-open Send/save/close remains reachable; Timeline can expose dates despite the label panel; dialogs trap/restore focus. |

### Global PMS shell

- The runtime navigation does not match the lean Planning IA: Overview content is labeled Dashboard outside Planning. Fix NAV-01 using existing content.
- Default landing is no longer role-aware. Saved user preferences are still applied later in global JS; preserve that behavior and avoid a confusing initial flash of a different page.
- Fragment replacement executes inline scripts without a uniform teardown protocol. Messages proves the consequence; add page lifecycle cleanup, not a framework rewrite.
- The global JS (~660 KB / 9,268 lines) and CSS (~229 KB / 9,632 lines) coexist with substantial inline assets. Duplicate selector layers make final sizing dependent on order.
- Standardize expired-session, loading, denied, empty and failed-save states. Verify browser Back/Forward and dirty-editor navigation without assuming a page refresh is acceptable.

### Dashboard

- Keep “What needs a decision this week?” and the watchlist.
- Different counting/queue-selection logic needs clear totals versus displayed top items; the “Next 7 days” window boundaries must be explicitly tested (today through today+7 inclusive spans eight calendar dates).
- Ensure card actions open the correct source record and respect feature permissions.
- Do not fill the screen with duplicate capacity/risk panels.

### Projects

- Project detail exposes many feature sections at once; unauthorized sections must be omitted from payload and tabs, not merely hidden after receiving data.
- Keep member role/owner controls visually distinct from general profile/People edits.
- Test long project names, large membership lists, section-level errors and multi-column detail at 1366 and mobile.
- Empty work/documents/milestones must offer only actions the viewer can perform.

### Work

- List, Board, My Work and detail should share consistent status/priority/filter labels and retain scope on return.
- An action rendered on a work card must not fail solely because the UI used broader module visibility than project permission; validate each action with server-provided effective capability.
- Provide keyboard/select-based status changes alongside drag/drop and test failed move rollback.
- Dense detail panels and relationship pickers need narrow-width/long-title and empty-candidate checks.

### Teams

- Split directory + workspace creates two content/scroll regions; later CSS has explicit minimum columns. Verify final computed widths with the real shell.
- Project assignment uses role/member selection and intentionally preserves historical project membership on unlink. Explain that preservation before action; “remove team” must not imply “revoke every project member.”
- Label capacity as team slice or whole-user total; do not show “available” as a trustworthy staffing recommendation when other work was excluded.
- At tablet/mobile, confirm selected team remains obvious after stacking and primary tab/action remains reachable.

### Messages

- MSG-01/02/03 are functional UX defects, not aesthetic preferences.
- Current later CSS uses dvh, min-height overrides, :has support rules, breakpoints and full-width mobile chat. Do not “fix” only the earlier 100vh declaration without considering the cascade.
- Details are desktop columns at large width and overlays at narrower sizes; test close/focus behavior, keyboard occlusion and scrolling to the latest message.
- Polling failures are intentionally silent, but sustained disconnect should not appear like a healthy live conversation indefinitely.
- Scheduled composer disallows files explicitly; retain clear copy. Retry failed files without resending text.

### Planning

- Use one Overview, Calendar, Timeline and Milestones hierarchy. planning.php is not presently the authoritative Overview.
- Timeline has intentional internal horizontal scroll, a later 420 px desktop label panel, 340 px at ≤1120 and 260 px at ≤720. On a 360 px screen, the label leaves little immediate track visibility; verify collapse/scroll affordance rather than promising a fully visible Gantt.
- Show truncation at the project and row levels; Calendar's 2,500-event flag is a useful existing pattern.
- Confirm entity date changes show identically in all three views; distinguish missing dates from empty results and denied types.

### Meetings

- Empty register cannot establish that the agenda/minutes/action editor is usable at short height. Exercise create/edit/save/follow-up controls with representative long content.
- Agenda, minutes, decisions and action items should be differentiated in labels; actions must link to the created work item and Calendar meeting.
- PHP-interpolated page script requires rendered syntax/runtime testing.

### Timesheets

- The weekly KPI is computed from the client-loaded subset and active filters. Present a deliberate selected week with complete server totals, not an unqualified “this week” number from capped rows.
- Clarify My versus Team/Project review scope and who can approve/reject.
- Existing save/submit/review flows use alert/confirm-style feedback in places; use consistent inline/toast validation while retaining rejection reasons and preventing double submits.
- Keep table actions reachable on narrow screens; PHP-generated script must be tested after rendering.

### Documents

- Show current versus historical version clearly, including uploader/time/size.
- Missing physical content is an operational error, not “no documents.”
- Post-commit upload failure must offer refresh/recovery without encouraging duplicate versions.
- Authorized users need a reliable download action; direct static file URLs must not be the security model.

### Reports

- Clearly label work due-date filtering versus timesheet work-date filtering and provisional versus approved time.
- The existing workload report has counts and logged hours, not a complete plan/actual comparison; add the minimum missing columns/scope explanation.
- A CSV/export of a capped or locally filtered subset must say so, or be changed to a full filtered server export.
- Wide data tables need visible horizontal-scroll affordance, keyboard access and retained headers, not shrunken text.

### Settings

- Self profile/preferences and shared company/admin controls serve different audiences; retain separate capability checks and labels.
- Verify successful name/photo/logo saves update sidebar/navbar and survive a fresh request; cached media URLs need deliberate refresh behavior.
- Permission matrix editing needs unsaved-change feedback and a reliable backend result. Do not show a success toast when role inserts failed.
- Reuse the established white/light surfaces, ink/slate text and blue/indigo action tokens. Consolidating competing gradients/radii can be P2; it is not grounds for redesigning otherwise working pages.

## 13. Dead / Duplicate / Legacy Code

| File/artifact | Why it looks stale or duplicative | Safe to remove now? | Recommended timing/action |
|---|---|---|---|
| [planning.php](<C:/Program Files/Ampps/www/app/Views/ProjectManagement/pages/planning.php>) | Present again (20,168 bytes) but absent from current Base page allowlist/navigation; dashboard holds the intended Overview. | Candidate only; no deletion in this audit. | After reference check, remove/archive as part of NAV-01. Do not revive it as a second dashboard. |
| [ProjectManagementAccessModel.php](<C:/Program Files/Ampps/www/app/Models/ProjectManagement/ProjectManagementAccessModel.php>) | Explicitly deprecated standalone-auth shell; methods intentionally fail closed. | No; protective compatibility behavior may still be useful. | Keep through v1 unless all callers are proven gone; delete only with regression coverage. |
| [auth.php](<C:/Program Files/Ampps/www/app/Views/ProjectManagement/auth.php>) | Legacy standalone-auth presentation, not active ERP sign-in path. | Not approved without reference verification. | Post-v1 or a small packaging cleanup after proving no route uses it. |
| [coming-soon.php](<C:/Program Files/Ampps/www/app/Views/ProjectManagement/pages/coming-soon.php>) | Placeholder view/legacy aliases, not a v1 feature. | Candidate after alias/reference check. | Do not expose speculative navigation; removing harmless unused placeholder is not a release prerequisite. |
| [app_19-05-26](<C:/Program Files/Ampps/www/app_19-05-26>) | Full older app snapshot; current bootstrap points to app. | Not a blanket deletion approval. | Exclude from serving/package; preserve outside webroot for recovery. |
| [backup](<C:/Program Files/Ampps/www/writable/backup>) | Rollback/inventory material under served root. | Do not destroy. | P0: block HTTP/move recoverably outside served paths. |
| [run_messages_runtime_remediation.php](<C:/Program Files/Ampps/www/tests/pms/messages/run_messages_runtime_remediation.php>) | Hard-coded users, privileged context and live dispatcher make it unsafe as a general regression harness. | Not dead; unsafe deployment/test scope. | P0 guard/exclude; P1 convert to isolated fixtures. |
| [run_planning_dashboard_refinement.php](<C:/Program Files/Ampps/www/tests/pms/planning/run_planning_dashboard_refinement.php>) | Useful current regression with two failing expectations; tied to a fixed local admin fixture. | No. | Keep and parameterize/seed; repair intended behavior, not delete failing assertions blindly. |
| Local/canonical route aliases | Large route count reflects aliases, not necessarily duplicate business logic. | No automatic removal. | Keep through v1; map callers and deprecate intentionally afterward. |
| Global JS/CSS and inline overrides | Very large files and multiple competing selector layers, particularly Teams/Messages/Timeline. | Not safe for wholesale pruning. | Must fix page lifecycle now; incremental page-scoping/consolidation after behavioral coverage. |

No missing dependency/work-allocation standalone views were found in the authoritative inventory. Earlier cleanup reports and stale file counts must not override today's file hashes. Giant model/view files are technical debt, not a mandate for a rewrite.

## 14. Missing Tests

Implement named regressions against isolated fixtures. These are exact acceptance cases, not “add more tests” suggestions.

| Test ID | Required action and assertion |
|---|---|
| SEC-HTTP-01 | Anonymous GET/HEAD to tests, backups, Databases, nonpublic writable and audit artifacts returns 403/404; no directory index or executable test entry point. |
| SEC-HTTP-02 | Enumerate every explicit route/verb plus viable auto-route variants; no domain payload or mutation without ERP session/active PMS access. Mutation through GET/unsupported verbs denied. |
| AUTH-01A | Admin, Manager, Member, Viewer sidebar/page/API/direct-URL matrix; denied actions stay denied when called manually. |
| AUTH-01B | Context with project.view but no documents/milestones/meetings/timesheets grants receives no corresponding aggregate payload. Repeat dashboard/search/calendar/timeline/reports field checks. |
| AUTH-01C | Different company, branch, nonmember, removed member and disabled ERP user cannot read/mutate project/work/source files. |
| ROLE-READ-01 | Invoke settings/lookups/project/detail/effective-permission GETs with query logging or a SELECT-only connection; no role/catalog/assignment writes. |
| ROLE-SAVE-01 | Save custom/system-role allowed metadata/permissions, reload, log in again and trigger another user's permission read; authorized saved choices persist. |
| ROLE-FAIL-01 | Inject failure on second permission insertion and on ERP delete; old matrix remains intact, response fails, no false successful audit. |
| ROLE-GLOBAL-01 | Brand admin cannot change another company's permissions through a brand-null/shared role unless explicitly authorized by policy. |
| PROJECT-01 | Create project with owner/config/template, edit lifecycle, add/remove members and transfer role; assert all linked records/permissions and rollback on intermediate error. |
| ASSIGNEE-01 | Assign active ERP project member; reject inactive/nonmember/cross-brand user and stale project_member_id; reopening detail shows the correct assignee. |
| WORK-01 | Create → assign → priority/dates/estimate → allowed status transition → comment/file/checklist/tag/watcher round trip; list, board and My Work agree. |
| WORK-DEP-01 | Add/remove dependency; reject self/cycle/cross-project unauthorized edge; incomplete blocker prevents completion; valid completion succeeds and Planning updates. |
| TEAM-01 | Create team, add/remove member, change lead, selectively assign project and archive; counts/roles persist; historical work remains intact. |
| TEAM-CAP-01 | Save 0/40/168 hours and reject invalid capacity; compare zero-capacity with positive work, cross-team/personal work, unestimated/unscheduled/overdue/terminal items. |
| TEAM-REVOKE-01 | Remove team membership/project link; verify exact intended project membership preservation and immediate source-channel access revocation. |
| MSG-RACE-01 | Resolve A/B thread requests in reverse order; visible ID, selected ID and send payload always match. Repeat for search, polling and message-context jumps. |
| MSG-LIFE-01 | Enter/leave Messages ten times; exactly one active poller while mounted, zero detached read-state mutations/listeners afterward. |
| MSG-PAIR-01 | A sends to B; B's unread/notification increments; B opens and clears only that thread; reply/mention/reaction/pin/save update both users appropriately. |
| MSG-FILE-01 | Valid private attachment upload/download; nonmember/other-brand/anonymous/direct URL denied; MIME spoof, oversized/zero-byte and traversal rejected; missing file returns controlled response. |
| MSG-PARTIAL-01 | Fail second of multiple attachments after text persisted; no duplicate text on retry; failed-file state and target remain correct across thread switch. |
| MSG-WORKER-01 | Two workers claim same due schedule; one delivery. Crash immediately after send commit and before schedule marker; restart still yields one message. |
| MSG-WORKER-02 | Revoke sender/module/channel access before due time; no delivery. Reminder fires once with correct timezone/source notification. Worker error is detectable by scheduler/exit status. |
| PLAN-NAV-01 | Overview/Calendar/Timeline/Milestones share one Planning group; agreed role default and saved allowed preference work on first load/refresh. |
| PLAN-DATE-01 | Edit project/work/milestone dates; Calendar and Timeline match source values across timezone/day boundaries, unscheduled dates and terminal statuses. |
| PLAN-LIMIT-01 | More than 150 readable projects and row/event limits produce explicit truncation/pagination; selecting a previously clipped project still works. |
| MEET-01 | Create/edit meeting with attendees, agenda/minutes/decision; create one follow-up work action; project detail/Calendar/work links agree; unauthorized edits denied. |
| TIME-01 | Own entry → edit → submit → other-user approve/reject → revise/resubmit; self-review/forged owner/project/work rejected. |
| TIME-LIMIT-01 | Daily max/fractional hours/date boundaries; >250 rows with filters and selected week produce complete server totals and full-scope export. |
| TIME-REPORT-01 | Draft/submitted/approved/rejected totals reconcile separately; approved actual vs planned estimate/variance matches source work and report. |
| DOC-COMMIT-01 | Inject persistence failure before commit and response-detail failure after commit; rollback removes only uncommitted bytes, committed rows retain valid files. |
| DOC-VERSION-01 | Two simultaneous version uploads produce distinct sequential versions and exactly one current version; failed attempt preserves prior current. |
| DOC-ACCESS-01 | Valid download + nonmember/cross-brand/anonymous/direct-static denial; missing path, legacy reference and traversal handled safely. |
| PROFILE-01 | Self edit allowed, other-user edit denied; company edit admin-only; name/photo/logo appears immediately in shell and after fresh login, with recoverable shadow-sync failure. |
| REPORT-01 | Each of eight report types reconciles fixture records, filters/statuses/project scope and CSV/export; limits never silently imply a complete total. |
| COMPLETE-01 | Complete/archive project with work/dependencies/time/docs; active planning changes correctly, historical records remain readable only to allowed users, channel policy is consistent. |
| UI-RESP-01 | All major pages at 1920×1080, 1536×864, 1366×768, tablet portrait/landscape and mobile; no unreachable save/send/close or body-level overflow; mobile keyboard tested. |
| UI-A11Y-01 | Keyboard navigation, dialog focus trap/restore, escape/back behavior, accessible names for icon buttons, status controls without drag/drop and clear loading/error announcements. |
| PHP74-01 | PHP 7.4.33 lint and isolated E2E on exact production extensions/SQL mode; rendered shell/Meetings/Timesheets JS parses; worker uses the same runtime. |
| MIGRATE-01 | Supported baseline → incremental upgrade on scratch database; reapply is safe; readiness passes; rollback/backup recovery rehearsal and no data-destructive full dump rerun. |

Existing Messages tests do not replace these requirements. Fixed live user IDs, outer rollback assumptions and global due dispatch must be replaced or isolated before using the harness in release acceptance.

## 15. PMS V1 Finish Line

This is the bounded release checklist. It intentionally fixes existing functionality rather than expanding the product.

### P0 — Must fix

- [ ] **SEC-01:** close HTTP access to tests/backups/SQL/nonpublic writable and audit artifacts; block script execution in uploads; prove private and protected document files cannot bypass application authorization.
- [ ] **AUTH-01:** enforce feature/module/project ceilings on every project-detail section and other affected aggregate readers; add negative role/company tests.
- [ ] **DOC-01:** separate committed persistence from response failure; never delete a committed document's bytes during generic failure cleanup.
- [ ] **MSG-01:** make visible conversation, selected thread and send target inseparable under out-of-order responses.

### P1 — Finish before release

- [ ] **PERM-02/03:** remove read-time catalog repair; make role matrix writes checked/atomic and choices persistent; settle global-role edit policy without redesigning RBAC.
- [ ] **DOC-02:** serialize document version allocation and enforce uniqueness through a preflighted incremental patch.
- [ ] **MSG-02/03:** clean up page listeners/polling and fix partial text/file retry semantics, including thread switching during send.
- [ ] **MSG-04:** idempotent scheduled delivery, correct membership revalidation, detectable worker failures and verified scheduler/reminder operation.
- [ ] **DATA-01:** complete filtered weekly/report datasets or explicit limits; no false full totals/exports; disclose Timeline project clipping.
- [ ] **EFFORT-01/02:** honest team capacity scope/zero-capacity handling; selected-week My/review time flow; distinguish provisional/approved effort and supply a minimal planned/actual comparison.
- [ ] **NAV-01:** restore the lean four-item Planning group using the existing dashboard hero; preserve saved landing preferences and agreed role default.
- [ ] **ERR-01:** sanitize unexpected model failure messages and give consistent expired-session/failed-save responses.
- [ ] **DEPLOY-02:** produce/rehearse the missing incremental deployment chain, safe storage configuration and isolated test fixtures; do not rerun the full live database.
- [ ] **Acceptance:** complete existing project/work/team/meeting/time/document/report/profile/message workflows with positive and negative roles, responsive checks, then exact PHP 7.4.33 production-equivalent verification.

### P2 — Polish if time permits

- [ ] Unify duplicated alert/toast/filter labels and make partial/empty/denied states clearer.
- [ ] Consolidate proven superseded CSS rules/page assets; keep visual changes small and regression-tested.
- [ ] Remove reference-proven orphan planning/legacy presentation files while preserving backups.
- [ ] Pin/package volatile frontend dependencies and refine keyboard/focus affordances beyond release-critical reachability.
- [ ] Improve query/index efficiency from actual representative EXPLAIN/performance evidence.

### Deferred After V1

- AI assistant, bots and automation engine.
- Portfolio/scenario/resource forecasting and deep risk systems.
- Complex skills matrices and additional analytics dashboards.
- Billing automation, attendance, payroll, surveillance and appraisal/performance evidence.
- External DMS/calendar/meeting recording integrations.
- Making advanced Agile/sprint analytics mandatory; existing optional features can stay enabled only if their current exposed flow is verified, otherwise keep them safely optional.
- Wholesale framework/SPA/model rewrite or a new RBAC policy engine.
- Additional standalone Planning/dependency/work-allocation dashboards.

Do not “finish Timesheets” by rebuilding it: its backend already exists. Complete weekly review/effort semantics and prove the lifecycle. Do not “finish Messages” by adding features: repair lifecycle, targeting, failure recovery and delivery guarantees.

## 16. Recommended Implementation Order

1. **Contain deployment exposure first.** Deny unsafe paths and make test execution CLI/isolation-only before running mutation tests. Establish a disposable fixture database/private storage root.
2. **Repair authorization foundations.** Remove read-time catalog writes, make role replacement atomic, then fix aggregate ceilings and prove Member/Viewer/company boundaries. Doing this first prevents later workflow tests from passing with accidentally broadened roles.
3. **Repair document persistence.** Fix commit/cleanup and version concurrency together; create only the required preflighted incremental uniqueness delta.
4. **Repair Messages state and delivery.** Thread generation/target guard → page disposal → partial attachment recovery → worker idempotency/error signaling.
5. **Align existing effort/planning/report semantics.** Server-side totals/limits, clear capacity scope, selected-week review and approved actual; then restore the lean Planning navigation/default.
6. **Run the full existing execution chain.** Projects/membership/assignment/team/meeting/time/docs/report/completion plus ERP profile/company propagation. Fix only failures found in those existing flows.
7. **Perform targeted responsive and failure-state cleanup.** Start with composer/dialog/action reachability at 1366/tablet/mobile; preserve current enterprise styling and working layouts.
8. **Prove deployment reproducibility and target runtime.** Scratch baseline upgrade, production-equivalent PHP 7.4.33 HTTP/CLI tests, protected storage/downloads, scheduler and backup recovery.
9. **Release only after section 17 is green.** Record the verified source version, schema version and test results; keep optional/new scope outside the release.

No meaningful “days to finish” estimate is defensible before a writable isolated fixture environment and authenticated test access exist. Individual fixes are sized above; the uncertainty is primarily integration/acceptance, not missing module design.

## 17. Final Go/No-Go Criteria

PMS v1 is complete only when **all** of the following are demonstrably true:

- [ ] No P0 remains; tests/backups/SQL/audit artifacts and private/protected uploads are not publicly reachable or executable.
- [ ] Administrator, Manager, Member, Viewer, removed user, unrelated project user and second-company negative tests pass through UI, canonical API, local aliases and viable direct URLs.
- [ ] Project aggregates do not contain data from denied features. Navigation and backend capability results agree.
- [ ] Permission reads perform no writes; role updates are atomic, truthful and stable across reload/relogin/other users' reads.
- [ ] Project → member/role → work/assignee/status/comment/file/checklist/dependency/milestone → Planning/Reports → completion/archive works without manual database edits.
- [ ] Team membership/lead/project participation/capacity updates persist and reconcile with Work/Projects/Messages; preserved historical membership is explicit.
- [ ] Two-user Messages delivery/unread/notifications/replies/mentions/reactions/pins/saves and authorized private attachment operations pass; fast switching never misaddresses content; detached pages never mark conversations read.
- [ ] Partial uploads recover without duplicate sends; schedules/reminders execute once under concurrent/crashed worker scenarios and revoked access is respected.
- [ ] Meeting attendees/minutes/decisions/actions round-trip and created follow-up work/Calendar links remain correct.
- [ ] Own weekly effort submission and other-user approve/reject work; complete totals, approved actual and planned variance reconcile with work/reports.
- [ ] Document initial/version uploads survive before/after-commit failures and concurrency; exactly one current version is maintained, authorized bytes remain available, missing bytes produce controlled errors.
- [ ] All eight enabled report types match fixture sources, project scope and stated date/status/time semantics; exports are complete or unambiguously labeled partial.
- [ ] Shared ERP user/company/profile/photo/logo changes obey the correct authority and visibly persist in shell/selection views; no new duplicate identity master is introduced.
- [ ] All primary actions, composers and dialogs operate at the five required viewport classes, including keyboard/mobile-keyboard behavior and Back navigation.
- [ ] PHP 7.4.33 HTTP/CLI and dependency acceptance passes on the actual release configuration, not just PHP 8.2 lint.
- [ ] A supported baseline upgrades using documented incremental patches; storage, scheduler, logging and backup/recovery steps are verified.
- [ ] Release source/schema identifiers and current passing test results are recorded, with optional Agile/advanced scope either explicitly verified or safely deferred.

**Current decision: NO-GO.** The implementation is broad enough to finish through focused remediation and verification. The next task should implement the bounded P0/P1 fixes above—not expand PMS.

