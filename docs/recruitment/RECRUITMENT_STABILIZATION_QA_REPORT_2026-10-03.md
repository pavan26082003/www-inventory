# HRMS Recruitment Stabilization and QA Report

Date: 2026-10-03  
Scope: Current Recruitment V1 workflow from Employee Master vacancy through Employee Master creation  
Target: CodeIgniter 4, PHP 7.4.33, MySQL

## A. Overall status

**PASS WITH FIXES**

The current Recruitment architecture was retained. The review found and fixed integration defects in the Joining / Onboarding placement handoff, Employee Master conversion validation, and route handling. No Recruitment redesign, replacement workflow, destructive schema change, or Talent Pool expansion was introduced.

Automated tests passed for the active Hiring, Candidate, Interview, Decision, Offer, Onboarding, permission, communication, secure-file, placement, and Employee Master handoff paths. Visual browser testing and execution under the exact PHP 7.4.33 binary remain manual environment checks.

## B. End-to-end flow result

| Workflow stage | Result | Evidence |
|---|---|---|
| Employee Master vacancy to Hiring / Job | Pass | Capacity, approval, cross-brand, publish, and over-allocation regression tests passed. Recruitment remains a consumer of Employee Master vacancy authority. |
| Candidate and Application | Pass | Candidate identity and job application remain separate; duplicate application, invalid email, cross-brand, and public-form checks passed. |
| Shortlist / Hold / Reject | Pass | Direct action workflow and milestone communication checks passed; no generic stage selector was added. |
| Interviews and scorecards | Pass | Panel scope, assigned-interviewer permission, required criteria, pending-scorecard decision gate, and submitted-scorecard immutability passed. |
| Decision | Pass | Selection gate and later Offer workflow locking were validated by the workflow regression suite. Existing candidate-pool behavior was not redesigned. |
| LOI / document request | Pass by code/test audit | Governed document routes, brand ownership, secure storage, required-document truth, and correction workflow were verified. Logged-out visual link testing remains manual. |
| Offer upload / send / response | Pass by code/test audit | HR-uploaded immutable PDF is enforced; HRMS Offer generation is retired; integrity, public response headers, accepted-state gate, and lineage checks passed. |
| Joining / Onboarding | Pass with fixes | Full-page workspace has governed placement editing, Reporting Manager, permission-guarded APIs, refresh persistence, and placement-aware list/detail output. |
| Joining readiness | Pass with fixes | Corrected onboarding placement now takes precedence without rewriting an accepted Offer; eFactor is optional; manual Mark Ready is not a conversion gate. |
| Create Employee | Pass with fixes | Disposable live-local test created exactly one employee, preserved placement/manager, kept login disabled, replayed idempotently, and cleaned all fixtures. |
| Employee Master after conversion | Pass | Handoff returns and verifies the active assignment; Employee Master remains the source of truth after conversion. |

## C. Issues found and fixes

### C1. Joining placement UI called APIs that did not exist

- Severity: High
- Root cause: The full-page Joining workspace exposed final Employee Master placement concepts, but there were no canonical placement-options and update-placement endpoints.
- Changed files:
  - `app/Services/HRMS/Recruitment/RecruitmentOnboardingWorkflowService.php`
  - `API/V1/HRMS/Recruitment/RecruitmentOnboardingApiController.php`
  - `app/Config/HRMS_Routes.php`
  - `app/Views/Hrms/pages/recruitment/onboarding-workspace.php`
- Fix:
  - Added permission-guarded read and update endpoints.
  - Added active, same-brand Branch -> Department -> Designation validation.
  - Added optional active same-brand Reporting Manager validation.
  - Added responsive cascading selectors and persistence from the full-page workspace.
  - Kept the accepted Offer placement immutable; the saved value is an onboarding-to-Employee-Master override.
- Validation:
  - Route table contains both endpoints.
  - Placement options resolve against current local data.
  - Transactional save/reload test passed.
  - Permission guard assertions passed.
  - Workspace inline JavaScript syntax passed.

### C2. Readiness and list/detail output ignored corrected onboarding placement

- Severity: High
- Root cause: Readiness and queue/detail queries continued to prefer the accepted Offer or Job placement, even after HR corrected the final Employee Master placement in Onboarding.
- Changed files:
  - `app/Services/HRMS/Recruitment/RecruitmentReadinessService.php`
  - `app/Models/HRMS/Recruitment/RecruitmentOnboardingModel.php`
- Fix:
  - Readiness now resolves placement in this order: saved onboarding override, accepted Offer, then Job.
  - Onboarding list/detail queries display the effective placement and Reporting Manager.
  - Queries remain compatible with databases where the new optional columns have not yet been installed.
- Validation:
  - Placement-aware list/detail query test passed.
  - Saved override survived reload and was reported as `onboarding_override`.
  - Existing unconverted onboarding cases resolved successfully.

### C3. Reporting Manager was lost before Employee Master creation

- Severity: High
- Root cause: Reporting Manager was not part of the final placement SQL/UI/API/readiness chain and was not passed consistently into the Employee Master handoff.
- Changed files:
  - `app/Databases/hrms_recruitment_onboarding_placement_20261003.sql`
  - `app/Services/HRMS/Recruitment/RecruitmentOnboardingWorkflowService.php`
  - `app/Services/HRMS/Recruitment/RecruitmentReadinessService.php`
  - `app/Models/HRMS/Recruitment/RecruitmentOnboardingModel.php`
  - `app/Views/Hrms/pages/recruitment/onboarding-workspace.php`
- Fix:
  - Added optional final Reporting Manager placement.
  - Carried it through readiness and `reporting_manager_user_id` into Employee Master.
  - Supported an intentional no-manager selection without falling back to the Offer manager after an override is saved.
  - Reused Employee Master reporting-chain validation when placement is saved, so an existing circular/invalid manager chain is rejected before readiness and conversion.
- Validation:
  - Static handoff and early manager-chain validation assertions passed.
  - Live-local Employee Master test verified the active assignment points to the selected manager.

### C4. Employee creation could report success without proving assignment persistence

- Severity: High
- Root cause: Employee creation returned success even though its assignment-history helper only logged a failed assignment write. The Recruitment handoff returned `assignment_id = 0`, and replay validation compared current Employee fields but not the Reporting Manager assignment.
- Changed files:
  - `app/Services/HRMS/Employees/RecruitmentEmployeeHandoffService.php`
  - `tests/recruitment/stabilization/run_employee_handoff_e2e.php`
- Fix:
  - The Recruitment transaction now verifies an active assignment exists with the exact Branch, Department, Designation, and Reporting Manager before commit.
  - A mismatch rolls back the new employee instead of returning partial success.
  - Successful creation and idempotent replay return the real assignment ID.
  - Replay now rejects a candidate/ERP identity whose assignment does not match the governed handoff.
- Validation:
  - Disposable local test created one employee without eFactor, verified the exact placement and manager, verified `can_login = 0`, replayed the request without a duplicate, and removed all fixture records.

### C5. Unknown and retired UI routes could silently open Dashboard or obsolete Recruitment pages

- Severity: Medium
- Root cause: The shell used Dashboard as a fallback for unknown hashes, while legacy Recruitment V2 page hashes/routes remained reachable from old links.
- Changed files:
  - `HRMS_Assets/js/hrms.js`
  - `app/Config/HRMS_Routes.php`
- Fix:
  - Unknown routes now show an explicit Page Not Found result instead of silently returning Dashboard.
  - Known retired page hashes are normalized to current canonical Recruitment routes.
  - Old server-side Recruitment V2 page routes issue redirects to canonical current pages; historical APIs were not destructively removed.
- Validation:
  - Canonical route registration, CTAs, detail/back navigation, and unknown-route behavior assertions passed.
  - `node --check HRMS_Assets/js/hrms.js` passed.
  - `php spark routes` confirmed the new Onboarding endpoints.

### C6. Recruitment regression tests described obsolete behavior

- Severity: Medium (QA reliability)
- Root cause: Several assertions still expected the retired generated-Offer/template architecture, a larger legacy communication event set, generic stage moves, or obsolete UI selectors.
- Changed files:
  - `tests/recruitment/automatic_communications/run_automatic_communication_audit.php`
  - `tests/recruitment/setup_overview/run_setup_overview_validation.php`
  - `tests/recruitment/offer_onboarding/run_offer_onboarding_audit.php`
  - `tests/recruitment/offer_onboarding/check_inline_js.js`
  - `tests/recruitment/stabilization/run_stabilization_audit.php`
- Fix:
  - Tests now validate the current 12 milestone communication events, current permission/UI gates, HR-uploaded immutable Offer PDF, full-page Joining workspace, placement APIs, canonical routing, and current readiness model.
  - Added the full-page Joining workspace to the inline JavaScript compilation check.
- Validation:
  - All updated suites completed with zero failed assertions.

## D. Database changes

SQL patch required on environments that do not already have the six placement fields:

`app/Databases/hrms_recruitment_onboarding_placement_20261003.sql`

It idempotently adds nullable fields to `hrms_onboarding_records`:

- `placement_branch_id`
- `placement_department_id`
- `placement_designation_id`
- `placement_reporting_manager_id`
- `placement_updated_by_user_id`
- `placement_updated_at`

Reason: HR must be able to correct final Employee Master placement during Joining without mutating an accepted Offer.

Safety:

- Additive only.
- No table drops.
- No column drops.
- No deletes or historical-data rewrite.
- Compatible with MySQL 5.7/8 dynamic prepared statements.
- Applied and verified on the local `hrms_db`; the onboarding row count was unchanged.

Recommended server order: back up the database, deploy the changed code, run this SQL once against the HRMS database, clear framework/opcode caches if enabled, then complete the manual smoke tests below.

## E. Tests executed

| Test / command | Result |
|---|---|
| PHP lint on all 12 changed PHP files | 12 passed, 0 failed |
| `tests/recruitment/stabilization/run_stabilization_audit.php` | 19 passed, 0 failed |
| `tests/recruitment/stabilization/run_employee_handoff_e2e.php --write-fixtures --confirm-live-local` | 8 passed, 0 failed; fixture residue 0 |
| `tests/recruitment/completion/workflow_regression.php --fixtures` | 29 passed, 0 failed |
| `tests/recruitment/automatic_communications/run_automatic_communication_audit.php --write` | 20 displayed checks passed, 0 failed; queued test-mail residue 0 |
| `tests/recruitment/setup_overview/run_setup_overview_validation.php` | 13 passed, 0 failed |
| `tests/recruitment/offer_onboarding/run_offer_onboarding_audit.php` | 17 passed, 0 failed, 2 not run, 1 known historical exception |
| `tests/recruitment/final_v1_read_only.php` | 6 passed, 0 failed, 1 environment-dependent skip |
| `node --check HRMS_Assets/js/hrms.js` | Passed |
| Recruitment Offer/Onboarding inline JavaScript compiler | 7 scripts passed, 0 failed |
| Recruitment/Talent retirement inline JavaScript compiler | 19 scripts passed, 0 failed |
| PHP 7.4 incompatibility pattern scan on changed PHP | No PHP >7.4-only syntax patterns found |
| Route inspection with `php spark routes` | Placement GET/POST routes present |
| Post-test residue query | 0 disposable employees, 0 disposable candidates, 0 queued `.invalid` test emails |

No real external candidate email was sent. Communication QA used safe `.invalid` recipients and verified duplicate prevention, suppression, resend linkage, cross-brand isolation, and permission denial.

## F. Remaining manual tests

1. Run the changed PHP files and the full flow under the production target PHP 7.4.33 binary. The available local CLI is PHP 8.2.31; lint and compatibility scans passed, but they do not replace exact-runtime execution.
2. Browser click-through with authenticated HR, interviewer, and candidate contexts:
   - desktop 1440px;
   - tablet width;
   - reasonable mobile width;
   - light and dark themes;
   - browser refresh/back/forward on Job detail, Candidate, Offers, Onboarding list, and full Joining workspace.
3. Logged-out candidate smoke test using newly issued non-production document-upload and Offer-response links: valid, invalid, expired, refresh, terminal response immutability, and cross-candidate isolation.
4. Mail transport smoke test in a sandbox mailbox for rendered URLs and attachments. Do not use real candidate addresses.
5. Owner review of the historical accepted-offer / legacy-onboarding exceptions identified by the read-only audit before deciding whether any record-specific remediation is appropriate.

The in-app browser runtime reported no connected browser, so visual/runtime browser evidence could not be collected in this pass. No alternative automation was used to pretend those checks occurred.

## G. Remaining blockers

No code blocker remains for deploying the fixes.

Environment limitations:

- No connected in-app browser was available for visual click-through.
- Exact PHP 7.4.33 runtime was unavailable locally.
- Historical accepted-offer / legacy-onboarding exception rows were deliberately not auto-modified; they require business-owner review.

## H. Exact files changed

Product code and database patch:

1. `app/Databases/hrms_recruitment_onboarding_placement_20261003.sql`
2. `app/Services/HRMS/Recruitment/RecruitmentOnboardingWorkflowService.php`
3. `app/Services/HRMS/Recruitment/RecruitmentReadinessService.php`
4. `app/Services/HRMS/Employees/RecruitmentEmployeeHandoffService.php`
5. `app/Models/HRMS/Recruitment/RecruitmentOnboardingModel.php`
6. `API/V1/HRMS/Recruitment/RecruitmentOnboardingApiController.php`
7. `app/Config/HRMS_Routes.php`
8. `app/Views/Hrms/pages/recruitment/onboarding-workspace.php`
9. `HRMS_Assets/js/hrms.js`

Tests and documentation:

10. `tests/recruitment/stabilization/run_stabilization_audit.php`
11. `tests/recruitment/stabilization/run_employee_handoff_e2e.php`
12. `tests/recruitment/automatic_communications/run_automatic_communication_audit.php`
13. `tests/recruitment/setup_overview/run_setup_overview_validation.php`
14. `tests/recruitment/offer_onboarding/run_offer_onboarding_audit.php`
15. `tests/recruitment/offer_onboarding/check_inline_js.js`
16. `docs/recruitment/RECRUITMENT_STABILIZATION_QA_REPORT_2026-10-03.md`

## I. Explicit confirmations

- Employee Master was **not** unnecessarily redesigned.
- eFactor remains **optional** before Employee creation.
- Start Joining / Open Joining is impossible through the governed workflow before the Offer is **Accepted**.
- Create Employee does **not** require a manual Mark Ready approval.
- Route fallback-to-Dashboard issues were checked and invalid routes now fail clearly.
- No destructive database changes were made.
- No unnecessary new Recruitment workflow was introduced.
- HRMS does not generate the final Offer Letter; HR uploads the externally prepared final PDF.
- The accepted Offer is not rewritten when HR corrects final Employee Master placement.
- Employee Master becomes the source of truth after successful conversion.
