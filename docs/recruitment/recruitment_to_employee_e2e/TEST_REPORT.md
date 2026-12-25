# Recruitment-to-Employee test report

## Automated result

Final harness: `tests/recruitment/recruitment_to_employee_e2e/run_recruitment_to_employee_e2e.php`  
Evidence: `writable/recruitment-to-employee-e2e/RECRUIT-E2E-20260731-042316-053D/results.json`

| Status | Count |
|---|---:|
| PASS | 31 |
| FAIL | 0 |
| NOT_APPLICABLE | 1 |
| NOT_RUN | 0 |

The one NOT_APPLICABLE case is occupied/frozen/cross-brand seat testing because brand 1 is configured for `legacy_headcount`. The suite verified that Recruitment did not switch authority or mutate position/seat/organization/workforce data.

## Functional cases

All of the following passed: authority preservation; isolated actor; request-to-job conversion and idempotency; one candidate with two applications; interview schedule/reschedule/cancel/scorecard/complete; automatic communication and visible retry; selection; unaccepted-offer block; material offer edit invalidating approval; immutable HTML/PDF; expired token; one-time candidate acceptance; rejected-offer block; onboarding idempotency; initial readiness blockers; unknown identity rejection; exact Factor/ERP identity; required document gate; invalid acknowledgement file rejection; template snapshot immutability; portal acceptance evidence; tamper blocker; optional acknowledgement non-blocking; readiness approval requirement; Employee Master handoff; duplicate conversion prevention; job closure; preserved legacy ownership; cross-brand service guard; unauthorized intents; and guaranteed cleanup.

## Static/runtime validation

| Check | Result | Notes |
|---|---|---|
| PHP lint, active Recruitment tree | PASS | 68 active Recruitment/public PHP files, zero lint failures. |
| Inline JavaScript syntax | PASS | Six active Recruitment views parsed by Node. |
| CodeIgniter route listing | PASS | Admin, API alias, public offer/form/careers, and new acknowledgement GET/POST routes declared. |
| Offer/onboarding read-only audit | PASS WITH KNOWN EXCEPTION | 14 PASS, 0 FAIL, 2 NOT_RUN, 1 KNOWN_EXCEPTION. |
| Governed schema verify | PASS | 11 template columns, 17 instance columns, 12 starters, valid modes/blockers/encoding. |
| MySQL | PASS | Runtime 8.0.46; scripts are MySQL-compatible and idempotent. |
| PHP 7.4.33 runtime | NOT RUN | Only PHP 8.2.31 was installed. Compatibility was preserved; no result is simulated. |
| CodeIgniter/Apache logs | PASS for in-scope run | No post-fix Recruitment fatal/SQL error in targeted review; sampled Apache errors were unrelated Inventory authorization denials. |

The read-only offer audit's known exception is five pre-existing accepted offers without handoffs plus two legacy onboarding records without accepted-offer lineage. Its two NOT_RUN cases are write-fixture mode and exact PHP 7.4.33.

## Negative and edge matrix

| Case | Result |
|---|---|
| Candidate without accepted offer | PASS: onboarding refused |
| Candidate without verified identity | PASS: readiness/conversion blocked |
| Duplicate ERP/Factor identity | PASS: exact resolver/duplicate conversion guards refused duplication |
| Missing required document | PASS: readiness blocker |
| Missing required acknowledgement | PASS: readiness blocker |
| Expired offer | PASS: token refused |
| Rejected offer | PASS: onboarding refused |
| Occupied/frozen/cross-brand seat | NOT_APPLICABLE under preserved legacy authority |
| Second conversion | PASS: same employee returned, no duplicate |
| Email delivery failure | PASS: visible, logged, retryable |
| Invalid acknowledgement file | PASS: rejected before persistence |
| Modified acknowledgement snapshot/hash | PASS: readiness blocked |
| Unauthorized recruiter/HR write intents | PASS at service/permission resolver |
| Brand-context spoof/cross-brand mutation | PASS: denied without enumeration |

## UI acceptance

Disposable authenticated browser persona: created, explicitly permissioned, exercised, then removed with zero HRMS/ERP/Factor residue.

| Surface | Dark | Light | Workflow observations |
|---|---|---|---|
| Recruitment Dashboard | PASS | PASS | Content loaded; navigation/actions rendered; no overflow. |
| Hiring & Jobs | PASS as brand admin | PASS as brand admin | Requests/jobs/workforce views loaded; no redesign or authority switch. |
| Candidate Pipeline | PASS | PASS | Pipeline data loaded; responsive main region; no missing icons. |
| Selection & Offers | PASS | PASS | Interviews/decisions/offers tabs loaded; no 500 from decisions endpoint. |
| Onboarding | PASS as brand admin | PASS as brand admin | Case workspace and readiness surfaces loaded. |
| Recruitment Setup | PASS | PASS | Studio and Onboarding Letters loaded; 18 total templates including all 12 starters. |
| Letter Studio dialog | PASS | PASS | Focus entered dialog, body scroll locked, no viewport overflow, all governance controls present. |
| Public Careers | PASS | PASS | Search/filter changed result count; page still healthy after historical fixture deletion. |
| Employee Directory | PASS | PASS | Read-only integration verification; no Employee Master change. |
| Employee Details/My Profile | PASS | PASS | Disposable employee context loaded before cleanup. |
| Organization | PASS | PASS | Read-only integration verification. |
| Positions & Workforce | PASS | PASS | Read-only authority/availability surface loaded. |
| Movements | PASS as brand admin | PASS as brand admin | Read-only integration verification. |

At the available 1280x720 viewport, every surface had `scrollWidth - clientWidth = 0` at the page/body level and zero missing Lucide replacements. No visible 500/server-error state was present.

Exact viewport acceptance at 1440x900, 1024x768, and 390x844 is NOT RUN because browser viewport resizing was unavailable. Direct DevTools console/network export is NOT RUN because the browser integration did not expose it. Responsive CSS and controlled table wrappers were reviewed, but this is not represented as equivalent to actual viewport execution.

## UI permission issue (report only)

A non-admin persona with explicit Recruitment/Talent permissions could open Dashboard, Candidate Pipeline, Selection & Offers, and Setup, but received 403 for Hiring & Jobs, Onboarding, and Movements. The disposable brand-admin context loaded them. Service-level unauthorized-write tests still passed. Ownership appears to be shared shell/auth permission aliasing; no shared authentication or navigation file was changed.

## Cleanup assertion

The harness cleanup executed in `finally`, including after a deliberately failed development iteration. Final residual values were all zero for HRMS candidates/users/jobs/requests/email logs, ERP users, Factor users, and fixture files. Browser-persona cleanup separately returned HRMS=0, ERP=0, Factor=0.
