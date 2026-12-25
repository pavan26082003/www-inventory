# RECRUITMENT V1 FINAL WORKFLOW AUDIT REPORT

**Audit date:** 2026-09-16  
**Overall verdict:** **NOT READY** for the requested Employee Master seat-governed lifecycle. The current configured brand-1 authority is `legacy_headcount`; changing that authority or migrating live jobs was outside this safe-fix pass. The verified-identity Recruitment-to-Employee path passed on disposable local fixtures, but it does not prove the approved-seat path, provisional-identity path, or authenticated UI acceptance.

## Scope and evidence

The active CodeIgniter 4.1.1 V1 web routes in `app/Config/HRMS_Routes.php` lead to `API/V1/HRMS/Recruitment/*`, `app/Services/HRMS/Recruitment/*`, `app/Models/HRMS/Recruitment/*`, and `app/Views/Hrms/pages/recruitment/*`. The public careers, job, form, offer-response and acknowledgement routes use `RecruitmentPublicApiController`. Legacy `/hrms/admin/talent/*` and `/api/v1/hrms/talent/*` aliases still exist; V2 public routes also exist, but neither was removed or made a new authority. The previous [current-state audit](RECRUITMENT_CURRENT_STATE_AUDIT.md) contains the detailed route and table inventory; active route targets were rechecked with `php spark routes` in this pass.

Local environment: PHP CLI/Apache **8.2.31**, CodeIgniter **4.1.1**, MySQL **8.0.46**, `hrms_db`, `erp_db`, `factor_db2`. The target PHP **7.4.33 binary is unavailable**, so exact-target execution is **NOT RUN**. Changed PHP uses no observed PHP 8-only null-safe, match, enum, readonly, or attribute syntax, and lint passes. The workspace is not a Git worktree; changed-file attribution is based on this audit's edit record, not a repository diff.

The approved Recruitment V1 visual direction was retained. No Employee Master, Exit, Appraisals, Payroll, Attendance, Finance, Assets, shared authentication, or V2 implementation was edited. Required cross-cutting edits were limited to the HRMS route registry, HRMS storage sensitivity rule, and the onboarding-document adapter used by Recruitment.

## Lifecycle and result matrix

`PASS` means the stated core path had executable local evidence; `PARTIAL` means source plus narrower execution or an untested branch; `FAIL` means a confirmed requirement gap. Browser interaction was unavailable, so no row claims complete UI acceptance.

| Area | Result | Evidence and limit |
|---|---|---|
| Headcount / Workforce | **FAIL** | Brand 1 still has `hrms_workforce_authority.authority_source=legacy_headcount`; jobs/requests consume `hrms_headcount_plans`, not approved Employee Master vacant seats. Fixture proved no unauthorized switch. |
| Hiring Need | PARTIAL | Disposable request was created and converted; demand is still numeric legacy headcount. |
| Approval | PARTIAL | Approval and idempotent conversion passed; seat approval/reservation is not the configured path. |
| Job Opening | PARTIAL | Fixture job opened and closed after hire; edit validation and lifecycle controls were repaired; all live statuses were not browser-tested. |
| Publishing | PARTIAL | Open-job source link and active public job/form returned HTTP 200; closed/paused job form guard exists, but no closed-job fixture was available for its focused test. |
| Public Careers | PARTIAL | Controller was restored from retained source; active public form/job and unavailable-token endpoints responded locally. Desktop/mobile browser checks not run. |
| Internal Careers | PARTIAL | Active view, routes, and eligibility logic reviewed; authenticated employee browser run not available. |
| Referrals | PARTIAL | Brand-bound token, attribution and application link traced; no controlled referral submission/reward lifecycle run. No Finance/Payroll payout was inferred. |
| Application Intake | PARTIAL | Public submission saves an inbox submission before HR ingestion; active form GET and invalid-token POST checked. A full browser upload/submit/ingest fixture was not run. |
| Application Forms | PARTIAL | Job/form token binding and answers/required fields traced; paused/closed job access is denied in model. Version-snapshot behavior was not fully exercised. |
| Candidate Pipeline | PARTIAL | One fixture candidate owned two applications and progressed through selection; every filter/action was not browser-tested. |
| Talent Pool | PARTIAL | Installed `recruitment.talent_pool.*` permissions now resolve; classification exists, but dedicated search/return and consent/retention were not proven end to end. |
| Interviews | PARTIAL | Schedule, reschedule, cancel, scorecard, completion, and safe communication attempts passed; multi-panel/browser states not fully exercised. |
| Scorecards | PARTIAL | Final scorecard evidence was enforced in fixture; Settings interview kits are not visibly bound as immutable criteria to the active interview workflow. |
| Candidate Milestones | **FAIL** | No complete candidate-facing application-status/progress surface was established. Internal scorecards remain private; no new portal was invented. |
| Decision | PASS | Final selection used completed interview evidence in the controlled run. |
| Offers | PARTIAL | Material edit invalidated approval, unaccepted/rejected offers could not hand off, and approval-to-acceptance path passed; all offer UI controls not browser-tested. |
| Offer Letters | PASS | Approved HTML/version hash and a real immutable PDF were generated in fixture. |
| Candidate Response | PASS | Single-use, expiring candidate token recorded acceptance; replay and expiry were denied. Manual/offline response remains a distinct audited path. |
| Communications | PARTIAL | Outbox worker and post-commit dispatch exist; `.invalid` recipients produced visible failed attempts without real mail. Production worker schedule/delivery not proven. |
| Onboarding | PARTIAL | Local secure required document, acknowledgement, tamper check, readiness approval and idempotent case passed. Optional DMS table absence no longer crashes local document reads. |
| eFactor Identity | PARTIAL | Exact active Factor/ERP identity and wrong identity rejection passed. Source permits provisional creation when unverified, but provisional conversion was **NOT RUN** in this fixture. |
| Employee Master Handoff | PARTIAL | Employee Master created a verified employee and Recruitment recorded its ID; duplicate conversion and demand closure passed. Seat assignment under `positions` authority was **NOT RUN**. |
| Permissions | PARTIAL | View-only write denial and explicit offer/conversion intent passed; all role/direct-URL combinations were not authenticated-browser tested. |
| Brand Scope | PARTIAL | Cross-brand offer mutation and document resolver denial passed; organization joins and job dimension validation were tightened. Every endpoint has not had a second-brand HTTP persona test. |
| Audit Trail | PARTIAL | Offer response, acknowledgement, communication attempt, handoff and interview history were observed in fixture; full event taxonomy and UI history not exhaustively verified. |

## Confirmed defects and disposition

### P0 — security/data exposure

- **Fixed locally:** `RecruitmentPublicApiController.php` and `CandidateModel.php` were zero-byte active files, breaking public routes and candidate functions. Restored from retained identical historical source, then kept only scoped hardening changes. Public successful response shapes/routes were preserved.
- **Fixed locally:** Candidate resume/intake file display now uses authenticated, brand/scoped streaming instead of a direct public URL. The resolver accepts both current candidate storage and brand-bound legacy `files/hrms/recruitment/<brand>/forms` files, rejects traversal/other brands, and the existing brand-1 legacy forms directory is denied by Apache `.htaccess`. A direct local legacy resume URL returned **403**. **Deployment requirement:** include the dotfile in the zip, verify Apache honors it, and inventory any additional server-side legacy brand form directories; source code alone cannot protect files already publicly served on the server.
- **Fixed:** Missing brand predicates on active hiring, job, application, candidate, selection, referral, sourcing and public joins could attach cross-brand organization or job metadata. Same-brand job dimensions are validated before save. Focused cross-brand offer and document denial passed; broader HTTP matrix remains unrun.

### P1 — core workflow

- **Open / release blocker:** Brand 1 is configured for `legacy_headcount`, and the current request/job schema does not carry a governed seat choice through approval, job, offer and hire. Employee Master Positions/Seats must be made authoritative through a reviewed migration and cutover plan. This audit did not silently rewrite live authority or data.
- **Fixed:** Public-form uploads that fail, including optional attachments, now return field validation errors instead of reporting a successful application while silently dropping the file. Stored files are removed after validation/save failure. Exact browser upload acceptance remains unrun.
- **Fixed:** A candidate application form token cannot submit for a non-open or different-brand job; new sourcing links require an open job. Job edits validate branch/department/designation and material experience/salary changes, and the UI no longer offers an uncontrolled status edit or misleading Publish action.
- **Fixed:** Missing optional `erp_db.dms_document_types` no longer fatals Recruitment local onboarding document reads; DMS remains optional and is not simulated.

### P2 — major but bounded gaps

- Settings interview kits are configured but not proven to supply per-interview immutable scorecard criteria.
- A dedicated candidate-visible application progress surface is absent; internal states must not be exposed directly.
- Talent-pool search/re-entry, referral reward milestones, production communication worker schedule, and provisional-identity conversion need separate controlled acceptance.
- Legacy `uploads/hrms/demo/talent/resumes` references exist in two local document rows, but the referenced files are absent. They were not deleted or rewritten.

### P3 — usability/consistency

- Job code is shown read-only and lifecycle actions are offered in the appropriate state. Broader approved-page visual design was deliberately not changed.
- Authenticated desktop/tablet/mobile, light/dark, modal, focus, and every-button acceptance is **NOT RUN**: the in-app Browser reported no available browser instance. No visual success is claimed.

## Tests and cleanup

Final counted checks: **164 passed, 0 failed, 4 skipped/not applicable**, plus **1 known pre-existing legacy exception**. This combines 76 PHP lint checks, 19 inline-JavaScript parses, 8 read-only schema/API-contract checks, 17 offer/onboarding audit checks, 31 controlled E2E checks, 6 focused read-only boundary checks, and 7 HTTP status checks. The four skips are two offer-audit `NOT_RUN`, one seat-authority E2E `NOT_APPLICABLE`, and one focused closed-job-token case without a local fixture. Authenticated browser and exact PHP 7.4.33 runs are additional runtime limitations, not silently counted as passes.

The final controlled fixture run is `RECRUIT-E2E-20260916-051737-A3BC`: [results](../../writable/recruitment-to-employee-e2e/RECRUIT-E2E-20260916-051737-A3BC/results.json), **31 PASS / 0 FAIL / 1 NOT_APPLICABLE**, including **FIXTURE_CLEANUP PASS** across participating HRMS/ERP/Factor records and fixture-owned files. It used non-login/safe-recipient personas and sent no mail to real recipients. Earlier diagnostic runs exposed the missing optional DMS table and a cleanup-harness path check; those were fixed, their exact residual fixture rows/files were removed, and the final run completed with zero fixture residue. One local job-source click generated by this audit's HTTP GET was identified by exact ID/time/IP/user-agent and removed; post-delete count for that ID was zero. No existing employee, offer, job, or historical audit data was normalized.

Read-only public checks: three invalid GETs returned the unavailable HTML page; an invalid submission POST returned JSON 404; one active public form and job returned HTTP 200; a known legacy resume direct URL returned HTTP 403. The active job GET logged the click noted above. These HTTP checks do **not** substitute for a browser application/attachment submission.

The retained offer/onboarding audit returned **17 PASS / 0 FAIL / 2 NOT_RUN / 1 KNOWN_EXCEPTION**. The read-only Recruitment audit returned **8 PASS**. The inline-script parser returned **19 PASS / 0 FAIL**. PHP lint returned **76 PASS / 0 FAIL**. A static scan found no observed PHP 8-only syntax in the scoped source; exact PHP 7.4.33 execution remains **NOT RUN**.

## Database and deployment

**Product database changes: none.** No DDL, migration, or reviewed SQL was executed or generated. Disposable test rows and the one audit-generated click were cleaned. The existing DMS table gap is handled as an optional integration; this does not constitute a DMS deployment or schema repair.

Before server release, include the protected legacy `.htaccess` and all changed PHP/views/tests as appropriate, verify `AllowOverride`/Apache enforcement with a **403** direct-file probe, enumerate other legacy forms directories for the same protection, confirm the production communication worker schedule, run the public submission/upload and authenticated role/brand UI matrix, and plan a reviewed Employee Master seat-authority cutover. Do not flip `hrms_workforce_authority` on live brand data without mapping requests/jobs/offers and capacity invariants.

## Exact files changed in this audit

| File | Reason |
|---|---|
| `API/V1/HRMS/Recruitment/RecruitmentPublicApiController.php` | Restore active public controller; cleanup and explicit upload errors. |
| `API/V1/HRMS/Recruitment/CandidatePipelineApiController.php` | Authorized candidate/submission document streams. |
| `app/Config/HRMS_Routes.php` | Canonical and alias download routes. |
| `app/Models/HRMS/Recruitment/CandidateModel.php` | Restore active model; brand joins and secure resume link/lookup. |
| `app/Models/HRMS/Recruitment/RecruitmentPublicModel.php` | Open, same-brand job form/token guard and brand joins. |
| `app/Models/HRMS/Recruitment/RecruitmentSourcingModel.php` | Brand joins; open-job source-link gate. |
| `app/Models/HRMS/Recruitment/HiringRequestModel.php` | Brand joins. |
| `app/Models/HRMS/Recruitment/RecruitmentBaseModel.php` | Brand joins. |
| `app/Models/HRMS/Recruitment/JobOpeningModel.php` | Brand joins. |
| `app/Models/HRMS/Recruitment/RecruitmentApplicationFormModel.php` | Brand joins. |
| `app/Models/HRMS/Recruitment/ApplicationModel.php` | Brand join. |
| `app/Models/HRMS/Recruitment/SelectionDecisionModel.php` | Brand join. |
| `app/Models/HRMS/Recruitment/RecruitmentReferralModel.php` | Brand joins. |
| `app/Models/HRMS/HRMSOnboardingDocumentsModel.php` | Optional DMS query failure handling for local onboarding. |
| `app/Services/HRMS/Recruitment/RecruitmentPermissionResolver.php` | Recognize installed talent-pool permissions. |
| `app/Services/HRMS/Recruitment/InterviewWorkflowService.php` | Require a cancellation reason. |
| `app/Services/HRMS/Recruitment/JobOpeningService.php` | Material field edits and brand-owned job dimensions. |
| `app/Services/HRMS/Recruitment/RecruitmentDocumentStorage.php` | Private form storage, safe resolution/deletion, legacy brand path compatibility. |
| `app/Services/HRMS/HRMSStorageService.php` | Mark current and legacy Recruitment forms storage as sensitive. |
| `app/Views/Hrms/pages/recruitment/hiring/job-openings.php` | Governed lifecycle controls without redesign. |
| `app/Views/Hrms/pages/recruitment/candidate-pipeline.php` | Use authenticated document links. |
| `files/hrms/recruitment/1/forms/.htaccess` | Deny direct Apache access to existing local brand-1 legacy candidate documents. |
| `tests/recruitment/offer_onboarding/run_offer_onboarding_audit.php` | Align stale selector assertions with current approved Settings UI. |
| `tests/recruitment/recruitment_to_employee_e2e/run_recruitment_to_employee_e2e.php` | Robust fixture-owned file/database cleanup. |
| `tests/recruitment/final_v1_read_only.php` | Repeatable public token and file-boundary regression checks. |
| `docs/recruitment/RECRUITMENT_V1_FINAL_WORKFLOW_AUDIT_REPORT.md` | This report. |

No legacy or V2 files were deleted. Cleanup candidates **after** acceptance and dependency proof: duplicate/inactive `talent` views, monolithic Talent aliases still serving onboarding/public compatibility, and Recruitment V2 routes/controllers/models not used by the V1 menu. Each must be checked for live routes, JS references, service consumers and migration dependencies before removal.
