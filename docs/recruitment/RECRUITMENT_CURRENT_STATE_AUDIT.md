# Recruitment Current-State Audit

**Audit date:** 2026-07-25  
**Scope:** Active HRMS Recruitment and legacy Talent compatibility surfaces  
**Disposition:** **Remediation required**; no application, schema, or data changes were made during this audit  
**Target stack:** PHP 7.4.33, CodeIgniter 4, MySQL, Vanilla JavaScript, Lucide

## 1. Executive conclusion

Recruitment is not currently aligned with the approved workforce authority. The active Hiring & Jobs workspace treats `hrms_headcount_plans`, employee counts, and numeric job openings as its upstream capacity model. It does not select, reserve, or consume Employee Master positions or seats. The live brand-1 snapshot has 8 approved vacant active seats but 22 openings across open/paused jobs (21 remaining by Recruitment's counter); brand 2 has 2 open job openings and no vacant active seats. Recruitment therefore maintains a competing headcount authority and can advertise or commit capacity that Employee Master has not approved.

The audit also confirmed two security boundaries requiring immediate remediation:

1. Active legacy Talent write endpoints include the read-only `talent.view` permission in write guards.
2. Hiring request, job, and offer organization IDs are accepted without same-brand validation, while their organization-label joins omit brand predicates. The Recruitment tables have no foreign keys or triggers to stop cross-brand references.

The canonical candidate, referral, interview, selection, setup, and public-token implementations are substantially more structured and generally scope primary Recruitment entities by `brand_id`. No additional defect was confirmed in those workflows under this audit's no-write constraint. Their integrity nevertheless depends on the job/request organization references being valid and on legacy permission paths being closed.

No successful API response shape was changed. No Employee Master, Exit, Appraisals, Payroll, Attendance, Finance, Assets, authentication, or shared integration file was modified.

## 2. Audit method, baseline, and limitations

### 2.1 Read-only work performed

- Read the active route configuration, page loader, canonical Recruitment controllers/services/models/views, and active legacy Talent controller/model/view compatibility layer.
- Mapped the workflow from workforce planning through employee handoff.
- Ran read-only MySQL metadata and aggregate queries; no `INSERT`, `UPDATE`, `DELETE`, DDL, fixture creation, or cleanup was performed.
- Ran PHP lint over 71 scoped PHP files: **71 passed, 0 failed** under the installed PHP runtime.
- Performed a static PHP 7.4 syntax scan. No PHP 8-only match expressions, union types, null-safe operators, or attributes were found in the scoped source. Exact PHP 7.4.33 execution was **NOT RUN** because that binary is not installed.
- Checked unauthenticated route behavior. Internal Recruitment and Talent endpoints redirect to sign-in; invalid public job/form tokens render the unavailable/expired response without exposing a tenant record.
- Attempted authenticated in-app acceptance. The existing browser session redirected through the shared dashboard and failed with `Undefined property: stdClass::$id` at `app/Controllers/Dashboard.php:494`. That shared authentication/session defect is outside Recruitment ownership and was not changed.

### 2.2 Environment

| Component | Observed |
|---|---|
| Web/CLI PHP | 8.2.31 |
| Required compatibility target | PHP 7.4.33; static compatibility checked, exact runtime **NOT RUN** |
| CodeIgniter | 4.1.1 (`system/CodeIgniter.php`) |
| MySQL | 8.0.46 |
| HRMS database | `hrms_db` |
| Framework CLI | `spark` entry point not present at workspace root |
| Browser acceptance | Blocked by existing shared session/dashboard error |
| Repository state | Workspace is not a Git worktree |

### 2.3 No-change baseline

The scoped application manifest contains 71 files covering the route/page loader, canonical Recruitment implementation, active Talent compatibility implementation, and Recruitment/Talent views. The pre-report SHA-256 aggregate was:

`FEFF98184BC00A33F4967E55BDD48E34FC93F542E8FE74EB151F3F71CE165EB3`

The aggregate is SHA-256 over the sorted relative-path plus per-file SHA-256 manifest. The report itself is excluded. The same aggregate was obtained after the report was written. Database aggregates in section 9 were also re-read after report creation and matched the audit snapshot.

### 2.4 Limitations and confidence labels

- **Confirmed — source path:** a reachable route, guard, service/model write, or missing validation was traced end to end in active source.
- **Confirmed — source and live metadata/data:** the source path was corroborated by current schema or aggregate state.
- **Observed current data:** a current inconsistency exists, but this audit did not repair or destructively test it.
- **NOT RUN:** requires authenticated UI interaction, a PHP 7.4.33 runtime, or mutation fixtures prohibited in this initial audit.

The audit deliberately did not submit applications, create offers, upload documents, send email, generate letters, create employees, or write cross-brand proof records.

## 3. Active architecture and files

### 3.1 Active shell and page entry points

- `app/Config/HRMS_Routes.php` registers page, canonical, public, legacy, and `/api/v1/hrms/*` alias routes.
- `app/Controllers/HRMS/HRMSController.php` is the active Recruitment page loader and page-permission gate.
- `app/Controllers/HRMS/HRMSBaseController.php` supplies shared HRMS brand, login, permission, and JSON helpers. It was reviewed only as an integration boundary.
- `app/Views/Hrms/index.php` is the active shared HRMS shell/navigation. It was reviewed only; it was not changed.
- `app/Views/Hrms/pages/index.php` is not the active shell and was treated as an inactive duplicate.

### 3.2 Canonical controllers

- `API/V1/HRMS/Recruitment/RecruitmentBaseApiController.php`
- `API/V1/HRMS/Recruitment/RecruitmentDashboardApiController.php`
- `API/V1/HRMS/Recruitment/HiringJobsApiController.php`
- `API/V1/HRMS/Recruitment/CandidatePipelineApiController.php`
- `API/V1/HRMS/Recruitment/SelectionOffersApiController.php`
- `API/V1/HRMS/Recruitment/RecruitmentSetupApiController.php`
- `API/V1/HRMS/Recruitment/RecruitmentPublicApiController.php`
- `API/V1/HRMS/Recruitment/RecruitmentReferralApiController.php`

### 3.3 Canonical services

- `CandidateApplicationService.php`
- `CandidateDuplicateService.php`
- `HiringRequestWorkflowService.php`
- `InterviewWorkflowService.php`
- `JobOpeningService.php`
- `OfferWorkflowService.php`
- `RecruitmentApplicationFormService.php`
- `RecruitmentCommunicationService.php`
- `RecruitmentDocumentStorage.php`
- `RecruitmentPermissionResolver.php`
- `RecruitmentReferralService.php`
- `RecruitmentScopeResolver.php`
- `SelectionDecisionService.php`
- `TalentPoolService.php`
- `WorkforcePlanningService.php`

All files above are under `app/Services/HRMS/Recruitment/`.

### 3.4 Canonical models

- `ApplicationModel.php`
- `CandidateModel.php`
- `HiringRequestModel.php`
- `InterviewModel.php`
- `JobOpeningModel.php`
- `OfferModel.php`
- `RecruitmentBaseModel.php`
- `RecruitmentDashboardModel.php`
- `RecruitmentPublicModel.php`
- `RecruitmentReferralModel.php`
- `RecruitmentSetupModel.php`
- `SelectionDecisionModel.php`
- `TalentPoolModel.php`
- `WorkforcePlanModel.php`

All files above are under `app/Models/HRMS/Recruitment/`.

### 3.5 Active canonical views

| Workspace | Active view composition |
|---|---|
| Recruitment Dashboard | `recruitment/dashboard.php` |
| Hiring & Jobs | `recruitment/hiring-jobs.php` includes `hiring/workforce-plan.php`, `hiring/hiring-requests.php`, `hiring/job-openings.php`, and `hiring/sourcing.php` |
| Candidate Pipeline | `recruitment/candidate-pipeline.php` |
| Selection & Offers | `recruitment/selection-offers.php` includes `selection/interviews.php`, `selection/decisions.php`, or `selection/offers.php` by tab |
| Recruitment Setup | `recruitment/setup.php` |
| Employee Careers | `recruitment/employee-careers.php` |

All paths above are under `app/Views/Hrms/pages/`.

The following files are present but are not included by the active consolidated pages: `recruitment/candidates/candidates.php`, `recruitment/setup/public-forms.php`, and `recruitment/sourcing.php`. They are maintenance hazards and must not be edited as substitutes for the active views.

### 3.6 Active legacy/compatibility files

- `API/V1/HRMS/HRMSTalentApiController.php` remains an active monolithic API for overview, legacy interviews/offers, onboarding, employee sync, public forms, and Exit compatibility routes.
- `API/V1/HRMS/HRMSPublicTalentApiController.php` remains present as legacy public implementation/dependency.
- `app/Models/HRMS/HRMSTalentModel.php` remains active for onboarding, legacy offers/interviews/public forms, employee conversion, and canonical sourcing compatibility.
- `app/Models/HRMS/HRMSRecruitmentModel.php` and `app/Models/HRMS/HRMSPublicTalentModel.php` remain legacy dependencies; they are not the primary canonical domain models.
- `app/Views/Hrms/pages/talent/overview.php`, `hiring-requests.php`, `job-openings.php`, `candidates.php`, `interviews.php`, `offers.php`, and `public-forms.php` are active compatibility wrappers to canonical pages.
- `app/Views/Hrms/pages/talent/onboarding.php`, `employee-sync.php`, and `public-form.php` remain independent legacy views.
- `app/Views/Hrms/pages/talent/exit-management.php` is active under a Talent route but belongs to Exit and is outside this audit's modification scope.

## 4. Active route inventory

Internal APIs have parallel `/hrms/admin/*` and `/api/v1/hrms/*` surfaces. The legacy Talent sets are exact mirrors, but the canonical Recruitment sets have the parity differences listed below. Public and page routes exist only on their web paths.

### 4.1 Page routes

| Classification | Exact page slugs under `GET /hrms/admin/page/` |
|---|---|
| Canonical | `employee-careers`, `recruitment-dashboard`, `recruitment-hiring-jobs`, `recruitment-candidate-pipeline`, `recruitment-selection-offers`, `recruitment-setup` |
| Legacy Talent | `talent-overview`, `talent-hiring-requests`, `talent-job-openings`, `talent-candidates`, `talent-interviews`, `talent-offers`, `talent-onboarding`, `talent-employee-sync`, `talent-public-forms` |
| Compatibility shims | `recruitment-jobs`, `recruitment-candidates`, `recruitment-onboarding` |
| External boundary | `talent-exit-management` (Exit-owned) |

### 4.2 Canonical internal APIs

Base path: `/hrms/admin/recruitment/`. This web set contains 83 method/path registrations.

| Area | GET suffixes | POST suffixes |
|---|---|---|
| Dashboard/referrals | `dashboard/data`, `referrals/overview`, `lookups` | — |
| Hiring requests | `hiring-requests`, `hiring-requests/detail`, `hiring-requests/workforce-context` | `hiring-requests/create`, `update-draft`, `submit`, `start-review`, `return`, `approve`, `reject`, `cancel`, `reopen`, `restore-cancelled`, `request-change`, `save-intake`, `complete-intake`, `convert-to-job` |
| Jobs/sourcing | `jobs`, `jobs/source-links/view` | `jobs/create`, `create-unplanned`, `update`, `status`, `source-links` |
| Workforce plan | `workforce-plan/data` (API alias uses `workforce-plan`) | `workforce-plan/save`, `status`, `apply-increase` |
| Candidate pipeline | `candidate-pipeline/summary`, `candidate-pipeline/lookups`, `applications`, `applications/inbox`, `candidates`, `candidates/detail`, `candidates/duplicates` | `applications/create`, `intake-submission`, `stage`, `reject`, `hold`, `talent-pool/update` |
| Selection | `selection/lookups`, `interviews`, `interviews/detail`, `decisions`, `offers` | `interviews/schedule`, `reschedule`, `cancel`, `scorecard`, `decisions/save`, `offers/create`, `update`, `request-approval`, `approve`, `reject-approval`, `generate-letter`, `send`, `response`, `expire`, `cancel`, `handoff` |
| Setup | `setup/overview`, `setup/application-forms` | `setup/careers/save`, `workflow/save`, `interview-kit/save`, `offer-template/save`, `communication/save`, `referral/save`, `source/save`, `sla/save`, `status`, `application-forms/template/save`, `create-link`, `send-email`, `resend-email`, `cancel-email`, `delete-email`, `cancel-link` |

The `/api/v1/hrms/recruitment/` alias set contains 80 registrations and is not exact:

- Web-only: `POST hiring-requests/restore-cancelled`, `POST hiring-requests/request-change`, and `POST jobs/create`.
- Path mismatch: the web route is `GET workforce-plan/data`; the API alias is `GET workforce-plan`.
- All other canonical internal method/path suffixes map to the same controllers.

### 4.3 Canonical public APIs

- `GET /hrms/public/recruitment/careers/(:segment)`
- `GET /hrms/public/recruitment/form/(:segment)`
- `POST /hrms/public/recruitment/form/(:segment)/submit`
- `GET /hrms/public/recruitment/job/(:segment)`

No `/api/v1/hrms/public/recruitment/*` aliases are registered.

### 4.4 Legacy Talent compatibility APIs

Base path: `/hrms/admin/talent/`; all 90 method/path registrations, including the ten Exit-owned registrations, are mirrored under `/api/v1/hrms/talent/` and target the same controllers.

- Canonical-controller aliases: hiring-request list/detail and workflow mutations; job list/create/update/status/source links; workforce-plan apply-increase; candidate create/stage/reject; public-form-to-candidate conversion.
- Monolithic legacy controller: `overview`; interview list/schedule/update/feedback/cancel; offer list/create/update/status/generate-letter/start-onboarding/template create; onboarding list/tasks/documents/assets/acknowledgements/Factor documents/requirements/readiness/cancellation/verification/employee conversion; employee sync; public forms/list/create/email/review/export/delete/cancel/employee conversion.
- Legacy public aliases: `GET/POST /hrms/public/talent/form/(:segment)[/submit]` and `GET /hrms/public/careers/job/(:segment)` target the canonical public controller.
- The ten `/hrms/admin/talent/exits/*` routes are active in the same monolithic controller but are Exit-owned and excluded from Recruitment remediation.

## 5. Workflow map and current behavior

| Stage | Current implementation | Required authority assessment |
|---|---|---|
| Workforce demand | `WorkforcePlanningService` reads/writes `hrms_headcount_plans`; planned headcount is treated as canonical. Active employees come from `hrms_users`. | **Non-compliant.** Must consume Employee Master organization/position/seat availability and must not write a competing plan. |
| Hiring request | Draft → submitted → under review → returned/rejected/approved/cancelled; intake captures manager, recruiter, date, workflow JSON. | Workflow states are reasonable, but request capacity is numeric and has no approved-seat selection/reservation. |
| Request approval | New-position validation compares request vacancies with headcount-plan arithmetic and supports exception/plan-increase paths. | **Non-compliant.** Approval can exceed or mutate the competing plan rather than consume approved vacant seats. |
| Job conversion | Approved/intake-complete request converts idempotently to one job via unique `(brand_id, hiring_request_id)`. Unplanned jobs are also allowed. | One-request/one-job is useful, but no seat lineage exists. Direct/unplanned paths bypass approved seat authority. |
| Sourcing | Source links and public job links are managed; canonical `JobOpeningModel` delegates source-link operations to `HRMSTalentModel`. | Functional legacy dependency; migration needed, but no additional defect confirmed here. |
| Application | Public/manual intake → duplicate check → application/stage/reject/hold/talent pool. | Primary entities are brand-scoped. Integrity inherits the job's organization/seat defects. |
| Referral | Employee career/referral links resolve brand-scoped policies, job, candidate, and application context. | Reviewed; no additional confirmed defect under no-write constraint. |
| Interview | Schedule/reschedule/cancel/scorecard and selection decisions exist in canonical services. Panel/self scope checks are present. | Canonical path is structured; legacy interview writes have the `talent.view` authorization defect. |
| Offer | Draft → approval → letter → send → accepted/declined/expired/cancelled. Only one active offer per application is checked. | No job/seat capacity check at approval, send, or acceptance; can overcommit a vacancy. |
| Canonical handoff | Accepted offer creates `hrms_recruitment_handoffs(status=pending)`. | **Dead end.** No consumer/import route was found. |
| Legacy onboarding | Legacy offer starts `hrms_onboarding_records`; legacy conversion calls Employee model directly. | Separate handoff authority; bypasses a defined Employee seat-assignment contract. Employee Master is external and was not changed. |

## 6. Confirmed defects

### REC-001 — Recruitment maintains a competing workforce authority

**Severity:** Critical / P0  
**Confirmation:** Source and live data

`WorkforcePlanningService` explicitly treats `planned_headcount` in `hrms_headcount_plans` as canonical. It groups active `hrms_users` by branch/department/designation/employment type, subtracts request/job/offer arithmetic, and exposes save/status/apply-increase writes through `HiringJobsApiController`. `WorkforcePlanModel` persists the competing plan. The active UI calls Workforce Plan the upstream hiring control.

No canonical Recruitment request, job, offer, or handoff table has `position_id` or `seat_id`. No service reads `hrms_positions`, `hrms_position_seats`, or `hrms_employee_position_assignments` to select or reserve capacity.

**Live evidence:** brand 1 has 26 approved headcount across 18 active positions, 26 active seats, 18 active assignments, and 8 vacant active seats. Recruitment has 22 openings in open/paused jobs and reports 21 remaining. Brand 2 has 2 open job openings and 0 vacant active seats. Eight active legacy headcount plans remain for brand 1.

**Required direction:** make vacant approved Employee Master seats the only capacity input. Recruitment may hold a request/reservation record referencing approved seat IDs, but must not create or maintain approved headcount.

### REC-002 — `talent.view` authorizes legacy write endpoints

**Severity:** Critical / P0  
**Confirmation:** Source path

`RecruitmentPermissionResolver` correctly documents that `talent.view` must not authorize writes, but `HRMSTalentApiController::guard()` performs a simple any-permission check. Numerous active legacy write methods pass `talent.view` in the allowed array.

Confirmed families include interview schedule/update/feedback/cancel; offer create/update/status/letter/onboarding/template actions; onboarding task, document, asset, acknowledgement, requirements, readiness, cancellation, Factor verification/document, and employee-conversion actions; and public-form link, email, review, conversion, cancellation, and deletion actions. Exit methods have the same pattern, but Exit owns that external issue.

The current Admin role has both read and manage permissions, so the live role assignment does not prove an existing view-only user exploited the route. The authorization contract itself is defective because a custom or future role containing only `talent.view` satisfies these write guards.

### REC-003 — Core canonical Recruitment permission keys are absent

**Severity:** High / P0  
**Confirmation:** Source and live permission catalog

The resolver and page gates reference permission keys that do not exist in `hrms_permissions`:

`headcount.manage`, `headcount.view`, `recruitment.hiring_requests.approve`, `recruitment.hiring_requests.create`, `recruitment.hiring_requests.manage`, `recruitment.hiring_requests.restore`, `recruitment.hiring_requests.review`, `recruitment.hiring_requests.view`, `recruitment.jobs.manage`, `recruitment.jobs.publish`, `recruitment.jobs.unplanned`, `recruitment.jobs.view`, `recruitment.manage`, `recruitment.sourcing.manage`, `recruitment.sourcing.view`, `recruitment.view`, `recruitment.workforce.manage`, and `recruitment.workforce.view`.

The Admin role is assigned the legacy `talent.*` set. `workforce.view/manage` also fall back to `departments.view/manage`, and the Hiring & Jobs page gate includes department permissions. Employee organization permissions can therefore unlock Recruitment workforce visibility or writes, contrary to least privilege.

### REC-004 — Hiring, job, and offer organization IDs are not brand-validated

**Severity:** High / P0  
**Confirmation:** Source path plus schema metadata

- `HiringRequestWorkflowService::create()` and draft/submission paths accept positive branch, department, and designation IDs without requiring those records to belong to the active brand.
- `JobOpeningService::createUnplanned()` and controlled material updates accept the same unverified IDs.
- `OfferModel::createDraft()` accepts offered branch/department/designation IDs without a same-brand lookup.
- `HiringRequestModel`, `JobOpeningModel`, and `OfferModel` join organization labels by ID without `organization.brand_id = entity.brand_id` predicates.
- The relevant Recruitment tables have no foreign keys and no triggers, so the database does not reject the references.

The UI lookups are brand-filtered, but direct API requests do not inherit that protection. A foreign organization ID can be persisted and its label can then be returned in a current-brand payload. The current data scan found zero invalid/cross-brand organization references; this is a reachable defect, not a claim of current contamination.

### REC-005 — No approved-seat selection or reservation exists

**Severity:** High / P1  
**Confirmation:** Source and schema

Hiring requests store department/designation/vacancy counts. Jobs store numeric openings. Offers and handoffs copy organization fields but no position/seat lineage. The `jobs.unplanned` intent also treats general job-management permission as sufficient. Material job edits can change openings or organization after publication using an override note or draft reset, without revalidating Employee Master vacancy.

The UI phrase “Seat commitment” is arithmetic over job openings and accepted offers; it is not an Employee Master seat commitment.

### REC-006 — Offer acceptance can overcommit capacity

**Severity:** High / P1  
**Confirmation:** Source path

`OfferWorkflowService` enforces application state and one active offer per application, but approval, send, and response do not lock or check job capacity and do not reserve an Employee Master seat. No database constraint limits accepted offers per job. The current aggregate did not show a job already over its numeric opening count, but the active path permits it.

### REC-007 — Canonical and legacy handoffs are disconnected

**Severity:** High / P1  
**Confirmation:** Source and live data

The canonical `offers/handoff` path inserts one `hrms_recruitment_handoffs` row for an accepted offer. No active service/controller was found that acknowledges, imports, or converts that handoff. Legacy onboarding instead reads/writes `hrms_onboarding_records` through the Talent controller/model.

Live data has 5 accepted brand-1 offers, 0 canonical handoffs, and all 5 accepted offers linked to legacy onboarding. Recruitment therefore exposes two handoff concepts, with only the legacy track actually consumed.

### REC-008 — Legacy employee conversion bypasses the authoritative seat-assignment contract

**Severity:** High / P1  
**Confirmation:** Cross-module source trace; external Employee Master ownership

`HRMSTalentModel::convertOnboardingToEmployee()` calls `HRMSEmployeeModel::createEmployee()` directly with branch/department/designation fields. The traced method creates the employee/user record and default role but does not atomically consume or assign the approved seat that Recruitment should have reserved.

This is a Recruitment-to-Employee integration defect. Employee Master files must not be modified in Recruitment remediation; the fix should define a handoff contract that passes an approved seat/reservation to Employee Master and lets Employee Master own the assignment transaction.

### REC-009 — A live job references a missing hiring request

**Severity:** Medium / P1  
**Confirmation:** Current data

Brand-1 job ID 20 (`JOB00020`) is open, not marked unplanned, and references `hiring_request_id=31`, which does not exist. The schema has no foreign key to prevent this. No cleanup was performed. A future remediation must use reviewed, guarded data SQL after deciding whether to restore lineage, mark the job legacy/unplanned, or close it.

### REC-010 — Route/view duality increases policy drift

**Severity:** Medium / P2  
**Confirmation:** Source

The canonical controller/services coexist with a 226 KB monolithic Talent model/controller path. Some legacy routes delegate to canonical controllers; interviews, offers, onboarding, employee sync, and public forms still use independent legacy mutations. Canonical sourcing also calls `HRMSTalentModel` directly. This split is the reason the central resolver's write rule is bypassed by active endpoints.

### REC-011 — Modal/drawer keyboard behavior is incomplete

**Severity:** Medium / P2  
**Confirmation:** Static UI review; runtime acceptance NOT RUN

Active drawers/modals commonly toggle `aria-hidden` or use `role="dialog"`, but no consistent focus transfer, focus trap, Escape close, or focus return implementation was found. Responsive breakpoints and shared light/dark tokens are present, and Lucide icons use `data-lucide`, but authenticated desktop/tablet/mobile and light/dark behavior could not be accepted because of the shared session failure.

### REC-012 — Canonical API aliases have route-parity drift

**Severity:** Medium / P2  
**Confirmation:** Active route configuration

The 83-route `/hrms/admin/recruitment/*` set and 80-route `/api/v1/hrms/recruitment/*` set are not exact aliases. Restore-cancelled, request-change, and direct job-create mutations exist only on the web prefix, while workforce-plan data uses different suffixes. Clients can therefore see different capabilities depending on which advertised API prefix they use. Legacy Talent's two 90-route sets are exact mirrors. Public Recruitment has no API-prefix alias.

The fix should first decide which canonical paths are contractual, then add compatibility aliases or document deliberate exclusions without removing a currently successful route or changing its response envelope.

## 7. Legacy dependencies and external report-only issues

### 7.1 Legacy dependencies inside Recruitment

| Dependency | Current use | Recommendation |
|---|---|---|
| `HRMSTalentApiController` | Active legacy interview, offer, onboarding, public-form, employee-sync endpoints | Apply central intents immediately; then migrate one family at a time to canonical services. |
| `HRMSTalentModel` | Legacy domain operations plus canonical sourcing bridge | Extract sourcing first; retain response compatibility while callers migrate. |
| `HRMSPublicTalentApiController` / `HRMSPublicTalentModel` | Historical public implementation/dependency | Confirm route reachability and retire only after token/public URL compatibility tests. |
| Talent view wrappers | Old hashes/pages still load canonical or independent views | Keep temporary aliases, but make them target the same policy/service path. |
| `hrms_headcount_plans` | Active Recruitment workforce authority | Stop all Recruitment writes once seat consumption is implemented; retain read-only migration evidence until approved retirement. |
| `hrms_onboarding_records` | Actual accepted-offer handoff target | Reconcile with canonical `hrms_recruitment_handoffs`; do not keep both as independent authorities. |

### 7.2 External issues — do not change in Recruitment remediation

- **Employee Master:** current `hrms_workforce_authority` for brand 1 reads `legacy_headcount`, with same-timestamp temporary activation and rollback recorded by an Employee harness. The requested target is positions. Recruitment should consume the approved Employee API/contract when Employee Master exposes/activates it; Recruitment must not update this authority row itself.
- **Employee Master:** legacy conversion does not atomically assign a seat. Define the contract with Employee Master; do not patch Employee models from Recruitment.
- **Shared authentication/dashboard:** the browser session failed at `app/Controllers/Dashboard.php:494` due to missing `login_user->id`. Report to the authentication/dashboard owner; do not modify it in this slice.
- **Exit:** legacy Exit write guards in `HRMSTalentApiController` also include `talent.view`. Fix under an Exit/security-owned review, not as a Recruitment side effect.
- **Shared shell:** responsive/theme acceptance remains pending until a valid authenticated session is available. Do not change shared shell behavior merely to work around the session error.

No external owning-module file was changed.

## 8. Permission risks

| Risk | Effect | Required control |
|---|---|---|
| Read permission in legacy write guards | View-only user can satisfy mutation gate | Route every Recruitment/Talent mutation through an explicit resolver write intent; never include `.view` in write intent keys. |
| Missing core permission rows | Intended canonical grants cannot be assigned | Add reviewed, idempotent permission catalog SQL and verify role assignment explicitly. |
| Department/headcount fallback | Employee Organization permission grants Recruitment access | Remove unrelated module fallbacks. Use Recruitment-specific view/manage permissions. |
| `jobs.manage` implies `jobs.unplanned` | General manager can bypass approved requests/seats | Require explicit exceptional permission and an auditable approved exception; preferably remove unplanned creation once seat authority is live. |
| Mixed canonical/legacy guards | Same workflow has different authorization depending on URL | Canonical and compatibility routes must call the same controller/service/intent. |
| Page access broader than API intent | User may enter a workspace based on unrelated permission | Page gate should be a union of valid Recruitment view intents only; buttons and APIs must still enforce specific writes. |
| No DB relationship constraints | Application policy is the only tenant/lineage boundary | Add service validation immediately; propose guarded FKs only after live data is reconciled and reviewed. |

## 9. Database dependencies and current snapshot

### 9.1 Tables referenced by active Recruitment/Talent code

| Domain | Tables |
|---|---|
| Organization/workforce | `hrms_branches`, `hrms_departments`, `hrms_designations`, `hrms_users`, `hrms_positions`, `hrms_position_seats`, `hrms_employee_position_assignments`, `hrms_workforce_authority`, `hrms_headcount_plans` |
| Permissions | `hrms_permissions`, `hrms_roles`, `hrms_role_permissions`, `hrms_user_roles` |
| Requests/jobs/activity | `hrms_hiring_requests`, `hrms_recruitment_jobs`, `hrms_talent_activity_timeline` |
| Candidates/applications/documents | `hrms_recruitment_candidates`, `hrms_recruitment_applications`, `hrms_recruitment_documents`, `hrms_recruitment_talent_pool` |
| Sourcing/referrals | `hrms_talent_job_source_links`, `hrms_talent_job_source_clicks`, `hrms_recruitment_sources`, `hrms_recruitment_referral_links`, `hrms_recruitment_referrals` |
| Interviews/selection | `hrms_recruitment_interviews`, `hrms_recruitment_interview_panelists`, `hrms_recruitment_interview_scorecards`, `hrms_recruitment_selection_decisions` |
| Offers/communications | `hrms_recruitment_offers`, `hrms_offer_letter_templates`, `hrms_recruitment_communication_templates`, `hrms_talent_email_logs` |
| Forms/public careers | `hrms_recruitment_candidate_form_templates`, `hrms_recruitment_candidate_form_fields`, `hrms_recruitment_public_form_links`, `hrms_recruitment_public_form_submissions`, `hrms_recruitment_public_form_email_invites` |
| Setup | `hrms_recruitment_settings`, `hrms_recruitment_workflow_templates`, `hrms_recruitment_interview_kits`, `hrms_recruitment_sla_rules` |
| Handoff/onboarding | `hrms_recruitment_handoffs`, `hrms_onboarding_records`, `hrms_onboarding_tasks`, `hrms_onboarding_acknowledgements`, `hrms_onboarding_assets`, document/task requirement tables used by the Talent model |

Exit tables referenced by the monolithic Talent controller are intentionally omitted from the Recruitment dependency contract and must be reviewed by Exit ownership.

### 9.2 Schema observations

- Recruitment request/job/offer/handoff tables have no position or seat reference.
- No foreign keys were found on `hrms_hiring_requests`, `hrms_recruitment*`, or `hrms_talent*` tables.
- No triggers were found on those tables.
- `hrms_recruitment_jobs` has a unique relationship for `(brand_id, hiring_request_id)`.
- `hrms_recruitment_handoffs` has a unique relationship for `(brand_id, offer_id)`.
- Active Recruitment deployment SQL was found under `writable/sql/recruitment_phase1_hiring_jobs.sql`, not as a versioned, reviewable migration set under `database/`. It includes direct update/alter operations and was treated as historical deployment evidence only.

### 9.3 Current read-only aggregate snapshot

| Metric | Brand 1 | Brand 2 |
|---|---:|---:|
| Active positions | 18 | not used for comparison |
| Approved position headcount | 26 | not used for comparison |
| Active seats | 26 | not used for comparison |
| Vacant active seats | 8 | 0 |
| Active seat assignments | 18 | not used for comparison |
| Active legacy headcount plans | 8 | not used for comparison |
| Open/paused job rows | 10 | 1 |
| Openings on open/paused jobs | 22 | 2 |
| Recruitment remaining counter | 21 | not separately materialized |
| Accepted offers | 5 | 0 |
| Canonical handoffs | 0 total across brands | 0 total across brands |

Status counts at audit time:

- Hiring requests: brand 1 — 3 submitted, 1 approved, 8 converted; brand 2 — 1 approved.
- Jobs: brand 1 — 3 draft, 8 open, 2 paused; brand 2 — 1 open.
- Offers: brand 1 — 2 sent, 5 accepted; brand 2 — 1 draft.
- Legacy onboarding: brand 1 — 1 in progress, 4 ready to join, 1 completed; brand 2 — 1 not started.
- Organization-reference integrity scan: 0 currently invalid request refs, 0 invalid job refs, 0 invalid offer refs.
- Orphan request lineage: 1 job (`JOB00020`, ID 20) references missing request 31.

No data was normalized, deleted, or repaired.

## 10. UI and workflow inconsistencies

- The active Hiring & Jobs screen presents Workforce Plan as upstream authority, contradicting Employee Master positions/seats.
- “Seat commitment” and remaining-seat labels are numeric job arithmetic, not real Employee Master seat reservations.
- Canonical grouped pages coexist with reachable Talent routes and independent legacy onboarding/employee-sync views, producing two workflow vocabularies and policies.
- Three duplicate/orphan Recruitment views can be mistaken for active files during maintenance.
- Setup is implemented as a very large compressed one-line PHP/JavaScript view, making review and safe patching difficult. It remains Vanilla JavaScript but is inconsistent with the other page composition.
- Drawers/modals lack consistent focus entry, trapping, Escape handling, and focus restoration.
- Shared responsive CSS, light/dark variables, and Lucide hooks are present. Authenticated visual verification at 1440×900, 1024×768, and 390×844 in both themes is **NOT RUN** due to the external session failure.
- Console and failed-network acceptance for authenticated workflows is **NOT RUN** for the same reason.

## 11. Recommended implementation order

1. **P0 security boundary slice:** add missing Recruitment permission catalog entries through review-only SQL; remove `talent.view` and unrelated Employee Organization permissions from write/view intent fallbacks; route every active legacy Recruitment mutation through explicit central intents; validate branch/department/designation IDs against the active brand; brand-constrain organization joins. Preserve successful response envelopes and compatibility URLs.
2. **Seat-authority design and migration:** define a Recruitment demand/reservation record that references Employee Master `position_id`/`seat_id`; expose only approved vacant seats; stop all Recruitment writes to `hrms_headcount_plans`; decide migration treatment for existing requests/jobs and the orphan job before applying schema changes.
3. **Capacity transaction slice:** reserve seats transactionally at the approved workflow point; lock capacity at offer approval/acceptance; release on cancellation/decline/expiry; prevent job opening/material changes from exceeding linked seats.
4. **Single handoff contract:** make canonical handoff the sole Recruitment output, carrying approved seat reservation and candidate/offer lineage. Let Employee Master own employee creation and seat assignment. Migrate or map existing `hrms_onboarding_records` without editing Employee Master in the Recruitment slice.
5. **Legacy convergence and route parity:** move sourcing, interviews, offers, onboarding, and forms behind canonical services; retain aliases only as thin delegates; reconcile canonical web/API route parity without removing successful routes; separate Exit-owned routes from the Talent controller.
6. **UI/accessibility pass:** replace headcount terminology with approved-seat terminology, remove duplicate active choices, add consistent modal focus behavior, and run authenticated desktop/tablet/mobile light/dark acceptance.
7. **Data constraints after reconciliation:** only after prechecks pass, propose reviewed foreign keys/unique constraints and guarded repair SQL. Do not infer or silently rewrite existing lineage.

## 12. Exact files proposed for the first remediation slice

No files in this list were changed during this audit. The proposed first slice is intentionally limited to permission and brand boundaries; it does not yet implement the seat schema.

### 12.1 Existing application files to modify

| File | Proposed change |
|---|---|
| `API/V1/HRMS/HRMSTalentApiController.php` | Replace legacy Recruitment write `guard()` arrays with explicit `guardIntent()` calls; leave Exit methods for their owner. Preserve route targets and successful payloads. |
| `app/Services/HRMS/Recruitment/RecruitmentPermissionResolver.php` | Separate read/write intents, remove `departments.*` and `headcount.*` fallbacks, require explicit unplanned authority, and map only real/approved compatibility keys. |
| `app/Controllers/HRMS/HRMSController.php` | Remove unrelated department permissions from Recruitment page access and align page gates with canonical Recruitment view intents. |
| `app/Services/HRMS/Recruitment/HiringRequestWorkflowService.php` | Validate branch, department, designation, hiring manager, and recruiter identities against the active brand before create/update/submit. |
| `app/Services/HRMS/Recruitment/JobOpeningService.php` | Validate all organization/user material fields against the active brand for conversion, unplanned creation, and controlled updates. |
| `app/Services/HRMS/Recruitment/OfferWorkflowService.php` | Validate offered organization fields before draft creation/update and preserve generic API error handling. |
| `app/Models/HRMS/Recruitment/HiringRequestModel.php` | Add brand predicates to organization/requester joins. |
| `app/Models/HRMS/Recruitment/JobOpeningModel.php` | Add brand predicates to organization joins and explicit brand grouping in derived application statistics. |
| `app/Models/HRMS/Recruitment/OfferModel.php` | Add brand predicates to offered organization joins; keep entity and scope joins brand-bound. |

### 12.2 Test file to add

| File | Purpose |
|---|---|
| `tests/recruitment/security/run_permission_brand_boundary_audit.php` | PHP 7.4-compatible transactional harness covering view-only write denial, canonical/legacy permission parity, same-brand organization acceptance, cross-brand ID denial, join non-disclosure, successful response envelope compatibility, and guaranteed rollback/cleanup. |

The existing `tests/recruitment/phase1/run_phase1_e2e.php` should not be used unchanged as the security acceptance harness: it creates and deletes live-brand rows, relies on the competing headcount plan, and describes offer capacity enforcement as deferred.

### 12.3 Review-only SQL files to add

| File | Purpose |
|---|---|
| `database/recruitment/permissions/01-precheck.sql` | Verify permission-table shape, key conflicts, role references, and exact affected counts. |
| `database/recruitment/permissions/02-apply.sql` | Idempotently add the approved Recruitment permission keys only; no role grants by assumption. |
| `database/recruitment/permissions/03-verify.sql` | Verify keys, uniqueness, unchanged unrelated permissions, and explicit role-grant state. |
| `database/recruitment/permissions/04-rollback.sql` | Remove only rows introduced by the reviewed apply script when no role/user references exist; otherwise stop with instructions. |

These SQL files are proposed, not created or executed. The seat-authority schema and data reconciliation require a separate reviewed design after the P0 boundary slice.

## 13. Initial-audit acceptance record

| Requirement | Result |
|---|---|
| Audit active Recruitment and legacy Talent implementation | **Completed** |
| Preserve existing successful response shapes | **Preserved — no code changes** |
| Preserve brand isolation | **Not currently satisfied; REC-004 confirmed** |
| Employee Organization/Positions/Seats authoritative | **Not currently satisfied; REC-001/REC-005 confirmed** |
| Review requests, vacancy, job conversion, sourcing, applications, referrals, interviews, offers, permissions, handoff | **Completed** |
| Do not modify external modules/shared authentication | **Satisfied** |
| No destructive cleanup/schema changes | **Satisfied** |
| PHP 7.4.33 execution | **NOT RUN; binary unavailable** |
| PHP lint | **PASS under PHP 8.2.31: 71/71** |
| Authenticated responsive/theme/browser acceptance | **NOT RUN; external session/dashboard blocker** |
| Database mutation | **None** |
| Application source changes | **None** |
| Audit-created file | `docs/recruitment/RECRUITMENT_CURRENT_STATE_AUDIT.md` only |

## 14. Final boundary statement

This deliverable is an initial, read-only audit. It does not authorize Employee Master changes, shared-authentication changes, live role grants, data repair, headcount cleanup, schema migration, email delivery, or public/candidate fixture creation. The first remediation should begin only after the permission SQL and brand-boundary tests are reviewed, followed by a separate approved design for seat reservation and the Recruitment-to-Employee handoff contract.
