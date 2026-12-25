# Recruitment-to-Employee end-to-end report

## Executive result

The governed candidate-to-employee workflow completed successfully with a disposable identity and without direct employee SQL insertion. Employee Master created the HRMS employee, Recruitment stored the returned employee ID, a second handoff was idempotent, and the one-opening job was reconciled to closed. The final run recorded 31 PASS, 0 FAIL, and one authority-dependent NOT_APPLICABLE case.

Run key: `RECRUIT-E2E-20260731-042316-053D`  
Execution runtime: PHP 8.2.31 CLI, MySQL 8.0.46, CodeIgniter 4 application  
Target runtime: PHP 7.4.33 (NOT RUN; binary unavailable)  
Brand: 1 disposable development fixtures  
Workforce authority: `legacy_headcount`, preserved

## Backup and baseline

The pre-change backup is `writable/backups/recruitment-to-employee-e2e-20260731-134525/`. It contains 86 source files, full affected schema dumps for `hrms_db`, `erp_db`, and `factor_db2`, participating-row exports, logs, report/evidence directories, and `PRE_CHANGE_MANIFEST.txt`. Backup creation succeeded before application or product-data changes.

The pre-run authority and invariants were captured. No authority cutover was made. Final residual checks were zero for the run key in participating HRMS candidate/user/job/request/email-log tables, ERP users, Factor users, and fixture-owned storage.

## Active implementation map

The loaded shell pages are dispatched by `app/Controllers/HRMS/HRMSController.php`; Recruitment API behavior is under `API/V1/HRMS/Recruitment/`.

| Area | Active controller | Primary active model/service/view |
|---|---|---|
| Dashboard | `RecruitmentDashboardApiController` | `RecruitmentDashboardModel`; `pages/recruitment/dashboard.php` |
| Hiring requests/jobs/vacancy context | `HiringJobsApiController` | `HiringRequestModel`, `JobOpeningModel`, `HiringRequestWorkflowService`, `JobOpeningService`, `WorkforcePlanningService`; `hiring-jobs.php` |
| Candidates/applications/sourcing | `CandidatePipelineApiController` | `CandidateModel`, `ApplicationModel`, `CandidateApplicationService`, `CandidateDuplicateService`, `RecruitmentSourcingModel`; `candidate-pipeline.php` |
| Interviews/decisions/offers | `SelectionOffersApiController` | `InterviewModel`, `SelectionDecisionModel`, `OfferModel`, `InterviewWorkflowService`, `SelectionDecisionService`, `OfferWorkflowService`, `OfferTemplateRenderer`, `OfferDocumentService`; `selection-offers.php` and selection partials |
| Onboarding/readiness/handoff | `RecruitmentOnboardingApiController` | `RecruitmentOnboardingModel`, `RecruitmentOnboardingWorkflowService`, `RecruitmentReadinessService`, `OnboardingAcknowledgementEvidence`, Employee Master handoff service; `onboarding.php` |
| Setup/templates/forms/comms | `RecruitmentSetupApiController` | `RecruitmentSetupModel`, `OnboardingAcknowledgementTemplateRenderer`, `RecruitmentApplicationFormService`, `RecruitmentCommunicationService`; `setup.php` |
| Public careers/forms/offers/acknowledgements | `RecruitmentPublicApiController` | `RecruitmentPublicModel`; public Recruitment views |
| Scope and permissions | all active controllers | `RecruitmentBaseApiController`, `RecruitmentScopeResolver`, `RecruitmentPermissionResolver` |

Routes remain in `app/Config/HRMS_Routes.php`. Active admin routes use `/hrms/admin/recruitment/...`; compatibility/API aliases use `/api/v1/hrms/recruitment/...`; the legacy Talent onboarding page redirects to the active Recruitment onboarding page. Public Talent form and Careers job aliases still depend on `RecruitmentPublicApiController` and were preserved.

## Workflow evidence

| Stage | Result | Evidence |
|---|---|---|
| Governed demand -> request -> job | PASS | Approved temporary demand converted idempotently to one open job. |
| Candidate/application | PASS | One candidate master owned two applications without duplication. |
| Interview | PASS | Schedule, automatic mail attempts, reschedule, safe cancellation, final scorecard, and completion succeeded. |
| Communication | PASS | Nine attempts to `.invalid` recipients were auditable; failure remained visible and retryable. |
| Decision/offer | PASS | Panel-backed selection; material edit invalidated approval; immutable HTML, version hash, and real PDF generated. |
| Candidate response | PASS | Expired token refused; accepted single-use token worked; reuse refused; rejected offer could not onboard. |
| Onboarding | PASS | Canonical case reused idempotently; initial blockers were surfaced. |
| Identity | PASS | Unknown identity refused; exact ID + email + mobile resolved one active Factor identity and canonical ERP user. |
| Documents | PASS | Missing required local document blocked; safe upload and HR verification cleared the gate. |
| Acknowledgements | PASS | Unsafe upload refused, instance snapshot immutable, portal evidence stored, tamper detected, optional items non-blocking. |
| Readiness | PASS | Direct conversion before readiness approval refused. |
| Employee Master handoff | PASS | Employee Master returned employee 392 during the disposable run; no duplicate on retry. Record was later removed. |
| Demand closure | PASS | Fixture job became `closed`, `hired_count=1`, `openings=1`. |
| Ownership | PASS | No position, seat, organization, or workforce-plan row changed. |
| Brand/permission guard | PASS | Cross-brand mutation denied without enumeration; view-only intents could not approve/convert. |
| Cleanup | PASS | Final residual map contained only zeros and no cleanup errors. |

## Confirmed defects and repairs

### Interview normalization failure

`InterviewModel` invoked absent `dateTimeOrNull()` and `decimalOrNull()` helpers. Real schedule/reschedule/scorecard paths could therefore fail before governance checks completed. PHP 7.4-compatible helpers were added and exercised by the full interview workflow.

### Invalid mysqli parameter binding

Four active paths used `mysqli::query($sql, $binds)` as if it were CodeIgniter's query builder. The extra argument produced runtime TypeErrors: interview panel persistence, setup default queries, onboarding asset/acknowledgement deletion, and public acknowledgement acceptance. These now use the established Recruitment query/prepared-query patterns.

### Incomplete acknowledgement governance

The live schema and model did not represent template description/applicability/order/effective date/signature method, immutable instance content/version/merge data, token lifecycle, signer/witness evidence, IP/user agent, or content/file hashes. Additive reviewed SQL supplied those fields. Application code now validates allowed modes, snapshots rendered content, computes/verifies hashes, and performs exact-row post-write checks.

### Incorrect readiness applicability

Optional or non-applicable templates could be treated as blockers, while integrity evidence was not consistently evaluated. Readiness now resolves applicable templates by employment type/branch, blocks only required blocking instances, exposes optional pending items, and blocks modified snapshots.

### Missing post-handoff job reconciliation

After Employee Master returned a successful employee, Recruitment did not consistently update demand completion. The handoff workflow now reconciles `hired_count` and closes the job when openings are filled, without modifying Employee Master workforce ownership.

### Setup UI mismatch

Onboarding Letters exposed stale controls/copy and lacked the complete starter/template governance surface. The active Setup view now displays all five signature methods and the governed editor fields. The active Onboarding view exposes portal-link, witnessed, signed-upload, evidence, and blocker states. No global theme or shell redesign was made.

## Database changes

Database changes were required and executed from the reviewed four-file set in `database/recruitment_to_employee_e2e/`:

- 11 additive governance columns on `hrms_onboarding_ack_templates`.
- 17 additive snapshot/evidence/token columns on `hrms_onboarding_acknowledgements`.
- Existing signature modes normalized to supported values.
- 12 protected brand-0 starter templates inserted idempotently: 6 required/blocking and 6 optional/conditional.

Verification returned template columns 11, acknowledgement columns 17, starter templates 12, required 6, optional/conditional 6, invalid blockers 0, invalid modes 0, and damaged encoding 0. No Employee Master, Organization, Position, Seat, ERP, or Factor schema was changed.

The separate historical cleanup SQL removed only confirmed rows after guards and backup. Its rollback was not executed.

## UI acceptance

Authenticated acceptance covered Recruitment Dashboard, Hiring & Jobs, Candidate Pipeline, Selection & Offers, Onboarding, Setup, the Onboarding Letter Studio, Employee Directory, Employee Details/My Profile, Organization, Positions & Workforce, and Movements. The public Careers page was also searched/filtered and checked in both themes.

At the available 1280x720 viewport, all pages rendered with zero body horizontal overflow, no missing Lucide replacements, no visible server-error state, working page navigation, and functional light/dark toggling. The letter editor opened as a real dialog with focus inside, body scroll locked, and controls for all governed fields. The Careers filter changed the returned result set and continued to work after historical job cleanup.

Exact 1440x900, 1024x768, and 390x844 runs are NOT RUN because the in-app browser did not provide a viewport-resize API. Direct console/network export was also unavailable. CodeIgniter logs, Apache/PHP logs, rendered error states, and request failures were inspected as alternatives.

The explicit non-admin UI persona exposed a shared permission inconsistency: Hiring & Jobs, Onboarding, and Movements returned 403 despite explicit legacy Recruitment/Talent permissions. Switching only the disposable persona to the existing brand-admin type made those pages load. This appears owned by shared shell/auth permission-alias resolution. It was reported, not changed.

## External/report-only findings

- Two retained historical HRMS demo employees reference missing ERP/Factor identities: HRMS 52 -> 9101 and HRMS 56 -> 900099. This is cross-database identity drift and was not repaired without owner approval.
- Five pre-existing accepted offers have no handoff and two legacy onboarding rows do not link to accepted offers. The read-only offer audit reports these as known exceptions; no automatic normalization occurred.
- Shared non-admin shell/auth permission aliases cause the 403 behavior described above. Shared authentication/navigation were outside scope.

## Final conclusion

The current Recruitment workflow can complete candidate-to-employee conversion through Employee Master with governed acknowledgement blocking, immutable offer/onboarding evidence, duplicate prevention, brand isolation, and complete disposable cleanup. Exact PHP 7.4.33 execution, exact desktop/tablet/mobile viewports, and seat-authority edge cases remain explicitly unverified in this environment.
