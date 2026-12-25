# Recruitment UI Enrichment and Public Careers Redesign Report

Audit/implementation date: 2026-07-25  
Scope: active Recruitment presentation files only  
Database schema changes: none  
Backend, route, permission, API-contract, workforce-authority, and unrelated-module changes: none

## Outcome

The active Recruitment surfaces now use a materially different workspace system: flat underline navigation, connected metric bands, quieter data ledgers, and continuous queue/detail workspaces replace the earlier collection of visually similar cards. Public Careers uses an editorial directory layout, while the candidate application reads as one structured document rather than an admin-style panel dashboard. Secure tokens, referral/source attribution, routes, form field names, upload behavior, and successful response envelopes remain unchanged.

Hiring Requests was deliberately excluded. Its active view remained byte-for-byte unchanged with SHA-256 `B42045AFD106B446A11C7B182B780AC074BDEC7017E2E180112AD7A88C8CB5D8` before and after this slice.

## Revised design direction

- Internal Recruitment: connected KPI strips, underline navigation, flat list/table records, controlled scroll areas, and unified queue/workspace panels.
- Careers listing: compact brand introduction, sticky desktop filter rail, two-column role directory, restrained metadata, and one-column mobile cards.
- Job detail: editorial role brief with a quiet application rail, readable content sections, compact metadata ledger, and timeline-style application steps.
- Candidate application: one full-width document surface with section rails, a compact application-context strip, and an end-of-form review/submit area.
- Unavailable links: compact explanatory notice rather than a centered modal-like empty page.

## Active route, controller, and view map

| Surface | Active route/controller | Active view composition |
|---|---|---|
| Recruitment Dashboard | `GET hrms/admin/page/recruitment-dashboard` -> `HRMSController::page/recruitment-dashboard` | `app/Views/Hrms/pages/recruitment/dashboard.php` |
| Hiring & Jobs | `GET hrms/admin/page/recruitment-hiring-jobs` -> `HRMSController::page/recruitment-hiring-jobs` | `hiring-jobs.php` wrapper -> `hiring/workforce-plan.php`, excluded `hiring/hiring-requests.php`, `hiring/job-openings.php`, and `hiring/sourcing.php` |
| Candidate Pipeline | `GET hrms/admin/page/recruitment-candidate-pipeline` -> `HRMSController::page/recruitment-candidate-pipeline` | `app/Views/Hrms/pages/recruitment/candidate-pipeline.php` |
| Selection & Offers | `GET hrms/admin/page/recruitment-selection-offers` -> `HRMSController::page/recruitment-selection-offers` | `selection-offers.php` wrapper -> `selection/interviews.php`, `selection/decisions.php`, or `selection/offers.php` according to the active tab |
| Recruitment Setup | `GET hrms/admin/page/recruitment-setup` -> `HRMSController::page/recruitment-setup` | `app/Views/Hrms/pages/recruitment/setup.php` |
| Employee Careers | `GET hrms/admin/page/employee-careers` -> `HRMSController::page/employee-careers` | `app/Views/Hrms/pages/recruitment/employee-careers.php` |
| Public Careers | `GET hrms/public/recruitment/careers/{token}` -> `RecruitmentPublicApiController::showCareers` | `app/Views/Hrms/public/recruitment-careers.php`; unavailable input uses `form-expired.php` |
| Public Job | `GET hrms/public/recruitment/job/{token}` -> `RecruitmentPublicApiController::showJob` | `app/Views/Hrms/public/recruitment-career-job.php`; legacy public job route resolves to the same controller |
| Public Application | `GET/POST hrms/public/recruitment/form/{token}` -> `RecruitmentPublicApiController::showForm/submitForm` | `app/Views/Hrms/public/recruitment-public-form.php`; unavailable input uses `form-expired.php` |

The similarly named `app/Views/Hrms/pages/recruitment/sourcing.php` is a legacy duplicate and is not included by the active Hiring & Jobs page. It was inspected and left unchanged.

## Before/after summary

| Page/view | Before | After |
|---|---|---|
| Dashboard | Separate KPI cards and pill-style workspace navigation. | Connected metric strip, underline navigation, flat operational panels, and quieter row/alert treatment improve density and hierarchy. |
| Workforce plan | Independent capacity cards above a conventional panel. | Capacity totals form one planning ledger; the data panel is flatter with a clearer table surface and controlled scrolling. |
| Job Openings | A card grid with tall, vertically stacked opening cards. | Openings render as compact horizontal operational records with connected totals and a flat jobs workspace. |
| Sourcing | Two individually elevated panels and card-like channel rows. | One connected selector/detail desk uses a restrained job rail and table-like source records. |
| Candidate Pipeline | Pill tabs and six separate KPI cards. | Underline tabs, a connected stage-total band, and a flatter directory result surface reduce visual noise. |
| Selection & Offers wrapper | Elevated segmented tab control. | Underline tabs carry semantic interview/decision/offer identity without another surrounding card. |
| Interviews | Independent summary cards and two detached queue/detail panels. | Connected totals sit above one continuous queue/workspace surface with row-like interview records. |
| Selection Decisions | Detached debrief queue and evidence panels. | A continuous evidence workspace makes queue-to-decision movement clearer and keeps amber review emphasis restrained. |
| Offers | Independent KPI and queue/workspace cards. | Connected offer totals and a continuous governance workspace make status review more compact. |
| Recruitment Setup | Pill tabs, elevated cards, and boxed configuration rows. | Flat underline navigation, connected form totals, quieter settings cards, and ledger-like configuration rows. |
| Employee Careers | Separate referral metrics, pill tabs, and two-column opportunity cards. | Connected progress metrics, underline tabs, and a compact single-column opportunity directory. |
| Public Careers listing | Presentation-heavy hero followed by full-width role slabs. | Compact editorial introduction, sticky desktop filter rail, two-column role directory, concise cards, and one-column mobile flow. |
| Public job detail | Multiple nested cards and repeated supporting boxes. | Editorial role brief, compact metadata ledger, readable article sections, quiet sticky apply rail, and timeline-style steps. |
| Public application | Stacked admin panels beside a persistent review sidebar. | One document-like form surface, section rails, compact context strip, styled upload, inline validation, and end-of-form review/submit area. |
| Public unavailable state | Centered modal-like empty card. | Left-aligned explanatory notice with compact guidance, responsive theme support, and safe messaging. |

The public job and application controller payloads do not always expose the same designation and brand fields as the Careers listing. This UI slice uses the approved designation when present and a neutral `Career Opportunity`/`Company` fallback otherwise; it does not invent data or change the backend contract.

## Exact changed files

Only the following product views were changed:

1. `app/Views/Hrms/pages/recruitment/dashboard.php`
2. `app/Views/Hrms/pages/recruitment/hiring/workforce-plan.php`
3. `app/Views/Hrms/pages/recruitment/hiring/job-openings.php`
4. `app/Views/Hrms/pages/recruitment/hiring/sourcing.php`
5. `app/Views/Hrms/pages/recruitment/candidate-pipeline.php`
6. `app/Views/Hrms/pages/recruitment/selection-offers.php`
7. `app/Views/Hrms/pages/recruitment/selection/interviews.php`
8. `app/Views/Hrms/pages/recruitment/selection/decisions.php`
9. `app/Views/Hrms/pages/recruitment/selection/offers.php`
10. `app/Views/Hrms/pages/recruitment/setup.php`
11. `app/Views/Hrms/pages/recruitment/employee-careers.php`
12. `app/Views/Hrms/public/recruitment-careers.php`
13. `app/Views/Hrms/public/recruitment-career-job.php`
14. `app/Views/Hrms/public/recruitment-public-form.php`
15. `app/Views/Hrms/public/form-expired.php`

Audit artifacts added under `docs/recruitment/ui-enrichment/` are the four screenshots, this report, the hash manifest, and the focused ZIP package.

## Inspected and deliberately not changed

- `app/Config/HRMS_Routes.php`
- `app/Config/HRMS_Database.php`
- `app/Controllers/HRMS/HRMSController.php`
- `API/V1/HRMS/Recruitment/RecruitmentPublicApiController.php`
- `app/Models/HRMS/Recruitment/RecruitmentPublicModel.php`
- `app/Models/HRMS/Recruitment/RecruitmentReferralModel.php`
- `app/Services/HRMS/Recruitment/RecruitmentReferralService.php`
- `app/Services/HRMS/Recruitment/RecruitmentDocumentStorage.php`
- `app/Views/Hrms/pages/recruitment/hiring-jobs.php`
- `app/Views/Hrms/pages/recruitment/hiring/hiring-requests.php`
- `app/Views/Hrms/pages/recruitment/sourcing.php` (inactive legacy duplicate)
- `HRMS_Assets/css/hrms.css`

No Employee Master, Exit, Appraisals, Payroll, Attendance, Finance, Assets, shared-authentication, database-schema, route, controller, model, service, or permission file was changed.

## Verification results

### Static verification

| Test | Result | Evidence |
|---|---|---|
| PHP lint | PASS | All 15 changed PHP views returned `No syntax errors detected` under installed PHP 8.2.31. |
| PHP 7.4 compatibility review | PASS (static) | Reviewed PHP blocks contain none of the checked PHP 8-only constructs: match expressions, nullsafe operator, arrow functions, PHP 8 string helpers, or named arguments. |
| Exact PHP 7.4.33 execution | NOT RUN | No PHP 7.4.33 binary is installed; the available CLI is PHP 8.2.31. Compatibility is not overstated. |
| Inline JavaScript syntax | PASS | Every inline script block in all 15 changed views parsed with `new Function` after replacing server-rendered PHP fragments. |
| Hiring Requests exclusion | PASS | Before/after SHA-256 is identical: `B42045AFD106B446A11C7B182B780AC074BDEC7017E2E180112AD7A88C8CB5D8`. |
| Backend/schema/routes | PASS | Intentional changed-file set contains views and audit artifacts only. Database changes: none. |

### Authenticated internal pages

An authenticated in-app browser session could not reach the internal Recruitment partials because shared authentication rejected the current main-site identity with: `HRMS access denied. The main website user is not mapped to an active HRMS login user.` Shared authentication is explicitly out of scope and was not changed.

Accordingly, internal authenticated visual interaction and live internal API-button acceptance are **NOT RUN**. Internal views were covered by active-composition review, PHP lint, JavaScript syntax parsing, responsive CSS review, accessibility-hook review, and exact endpoint/selector preservation. This limitation does not apply to the public Careers tests below.

### Public browser acceptance

| Test | Result |
|---|---|
| Careers listing without referral | PASS: 7 public jobs rendered with dynamic brand, filters, responsive cards, no horizontal overflow, and no console error. |
| Keyword filter and clear action | PASS: searching `Tester` reduced the list to one role and updated the result count; clearing restored all 7. |
| Referral Careers link | PASS: valid referral notice rendered and the referral token remained on all eligible job/application links. |
| Valid public job | PASS: approved designation `HR Executive` was shown instead of an internal recruitment-plan label; Apply URL preserved referral/source context. |
| Valid application form | PASS: source/referral context was preserved; structured sections and candidate-safe role fallback rendered correctly. |
| Invalid/unavailable Careers, job, and form tokens | PASS: safe unavailable state rendered with no token/debug disclosure. |
| Client required-field validation | PASS: five empty required controls were blocked and success remained hidden. |
| Invalid resume type | PASS: `.txt` was rejected inline; no submission was created. |
| Successful disposable submission | PASS: synthetic PDF upload and uniquely identified candidate data were accepted; success appeared only after the API confirmed. |
| Duplicate-submit prevention | PASS: submit control entered a guarded loading state during the request. |
| Referral/source attribution | PASS: the disposable submission was linked to the expected source/form/job/referral context. |
| Light/dark themes | PASS: listing tested in both themes; form tested in dark; theme-control state and labels updated. |
| Responsive layouts | PASS: 1440x900, 1024x768, and 390x844 public listing/job/form checks showed no page-level horizontal overflow. |
| Console/network | PASS: no new browser console errors or unexpected failed requests on tested public flows. |

## Disposable test data and cleanup

The successful fixture used the unique prefix `UIAUDIT Recruitment 20260725` and a synthetic PDF. Test-owned submission/referral rows, exact source-click rows, local temporary files, and the stored upload were removed after path-containment checks. The unique upload directory was removed after it became empty.

Post-cleanup invariants:

- `hrms_public_form_submissions`: 15 rows, equal to pre-run count.
- `hrms_recruitment_referrals`: 0 rows, equal to pre-run count.
- Fixture-owned submission/referral/source-click rows: 0.
- Fixture-owned stored-file references: 0.
- Referral aggregate used by the submission was restored to `conversion_count = 0` and `last_converted_at = NULL`.

Normal referral-link click analytics from the required browser navigation remain legitimate page-visit telemetry; no schema or business record was created for them.

## Screenshots

- `docs/recruitment/ui-enrichment/screenshots/careers-listing-desktop-light.png`
- `docs/recruitment/ui-enrichment/screenshots/careers-listing-mobile-light.png`
- `docs/recruitment/ui-enrichment/screenshots/application-form-desktop-dark.png`
- `docs/recruitment/ui-enrichment/screenshots/application-form-mobile-dark.png`

## Acceptance assessment

The focused UI slice is ready for review. Public Careers acceptance passes. Static validation passes for every changed internal and public view. Hiring Requests and all out-of-scope code are unchanged. The only outstanding acceptance item is authenticated browser interaction on internal Recruitment pages, blocked by the existing shared-auth identity mapping rather than by this UI implementation.
