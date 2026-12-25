# Recruitment Onboarding Document Upload and Workflow Test Report

Date: 2026-08-01  
Scope: active Recruitment onboarding only  
Result: **PASS with documented runtime/integration limitations**

## Outcome

Candidate onboarding documents can now be uploaded, replaced, previewed, downloaded, verified, and rejected from the Recruitment onboarding drawer. New and replacement uploads use the Recruitment-owned secure document store when that reviewed schema is installed; the page no longer selects the shared DMS upload endpoint merely because DMS tables exist.

The wider onboarding check also corrected the document-queue KPI/filter and a locked-control rendering defect. Checklist updates, asset/access handoff, signed acknowledgement upload, readiness enforcement, eFactor ownership gates, offer-to-onboarding handoff, and recruitment-to-employee conversion were exercised with disposable records.

Database changes: none. No product SQL was generated or executed.

## Environment

| Item | Value |
|---|---|
| Application | CodeIgniter 4 HRMS on local Apache/AMMPS |
| Product target | PHP 7.4.33 compatible code |
| Executed CLI | PHP 8.2.31 |
| Database | MySQL, `hrms_db` plus existing ERP/Factor integrations |
| Front end | Vanilla JavaScript, Lucide, global light/dark theme |
| Browser target | `http://localhost/index.php/hrms/admin#recruitment-onboarding` |
| Exact PHP 7.4.33 runtime | NOT RUN; binary unavailable |

The authenticated browser persona had explicit Recruitment/Talent permissions and `users.view`, but no DMS permission. That is the important production-like permission boundary for this reproduction.

## Confirmed Defects and Fixes

### REC-ONB-DOC-001 — new onboarding uploads were routed to DMS by installation state

Before the fix, `vault_available=true` caused the page to post every new or replacement candidate document to the shared DMS route. DMS table presence does not prove the current Recruitment user can use DMS. With the disposable Recruitment-only persona, a valid PDF selection produced `Request failed`, the checklist remained `0 of 1 submitted`, and no Recruitment document version was created.

The documents API now advertises an additive `upload_driver`. It prefers `secure_local` when the reviewed Recruitment document-version schema is installed, falls back to DMS only when secure-local storage is unavailable and DMS exists, and keeps `vault_available` for historical DMS document rendering. Successful payload structures and routes remain unchanged.

### REC-ONB-DOC-002 — failed uploads left stale retry state

The file input and pending upload state were cleared only after success. A failed upload could therefore prevent choosing the same file from firing another change event. Upload state is now visibly busy, disabled while in progress, and reset after both success and failure.

### REC-ONB-UI-003 — Docs Pending did not use document truth

The KPI and its filter counted only `onboarding_status` values. Authoritative checklist rows could be missing or rejected while the case remained `in_progress`, so the page displayed `Docs Pending 0`. The onboarding list query now returns required, verified, and pending document counts from the brand-scoped checklist. The KPI and filter use those counts, with the legacy status labels retained only as fallback.

Browser evidence after rejection showed `Docs Pending 6`, a six-record filtered queue, and the disposable `in_progress` case inside that queue.

### REC-ONB-UI-004 — locked/permission-hidden controls remained visible

Page CSS declared display values that overrode the HTML `hidden` attribute. The Personal Docs panel said `Locked` while still exposing its form and Save button. This also affected forms hidden by capability checks. A page-scoped `[hidden]` rule now makes locked and permission-denied controls non-rendered. The server guards were already intact.

## Test Results

| Area | Result | Evidence |
|---|---|---|
| Pre-fix valid PDF upload | CONFIRMED FAIL | UI returned `Request failed`; checklist stayed 0/1 |
| Post-fix valid PDF upload | PASS | `Document uploaded`; checklist became 1/1 |
| Same-file replacement | PASS | Second secure-local version uploaded successfully |
| Preview and download ownership | PASS | Recruitment-local checklist/onboarding URL resolved in the authenticated session |
| Verify document | PASS | Status changed to `Verified`; readiness document blocker cleared |
| Reject document with reason | PASS | Status changed to `Rejected` / `resubmission required` |
| Docs Pending KPI/filter | PASS | Count derived from brand-scoped checklist; disposable rejected case included |
| Checklist task transition | PASS | 0/5 became 1/5 and the backend readiness result refreshed |
| Asset/access handoff | PASS | Planned laptop record created, evidence recorded, status became `Issued` |
| Signed acknowledgement upload | PASS | Secure PDF upload became `Signed uploaded` with governed download route |
| Unsafe acknowledgement extension | PASS | Full E2E rejected the unsafe file before persistence |
| Personal Docs lock | PASS | Form and Save control absent until verified Factor identity exists |
| eFactor identity gate | PASS | Unknown identity rejected; exact ID + email + mobile passed in full E2E |
| Readiness enforcement | PASS | Create Employee remained disabled/refused until required gates were approved |
| Brand/permission guards | PASS | Read-only permissions cannot mutate; cross-brand offer mutation was rejected |
| Light theme | PASS | Workspace rendered without console errors or body horizontal scrolling |
| Dark theme | PASS | Drawer, tabs, status chips, locked state and actions rendered correctly |
| Console errors | PASS | No errors or warnings recorded after the repaired workflow |
| Exact mobile/tablet viewport emulation | NOT RUN | Browser viewport override did not change the actual 1265px in-app viewport; CSS breakpoints were source-checked but not overstated as device execution |

## Automated Suites

| Suite | Result | Evidence file |
|---|---|---|
| Focused offer/onboarding audit | 17 PASS, 0 FAIL, 2 NOT RUN, 1 KNOWN EXCEPTION | `writable/recruitment-offer-onboarding-audit/latest.json` |
| Full offer flow E2E | 49 PASS, 0 FAIL, 1 NOT RUN | `writable/recruitment-offer-flow-audit/latest.json` |
| Recruitment-to-employee E2E | 31 PASS, 0 FAIL, 1 NOT APPLICABLE | `writable/recruitment-to-employee-e2e/RECRUIT-E2E-20260801-011734-6DCB/results.json` |
| Inline JavaScript compilation | PASS, six active Recruitment views | `tests/recruitment/offer_onboarding/check_inline_js.js` |
| PHP lint | PASS, all changed PHP/view files | CLI output captured during this task |

The recruitment-to-employee harness initially stopped before onboarding because its offer fixture omitted now-required candidate-visible terms and reporting-manager data. The harness now supplies both and reports structured validation errors. The completed rerun passed all applicable workflow checks and cleanup.

## Workflow Review

The following active path was verified:

`Selected application → approved immutable offer → accepted response → canonical handoff → onboarding case → required documents → checklist → asset/access handoff → acknowledgements → exact eFactor identity → readiness approval → Employee Master handoff`

Recruitment did not create or change Organization, Position, Seat, workforce-plan, Payroll, Attendance, Exit, Appraisals, Finance, Assets, or shared authentication records outside the existing governed handoff. The configured workforce authority remained `legacy_headcount`; the test did not switch it.

## External and Report-Only Findings

- Existing historical checklist rows whose file is mastered in DMS still use DMS view/download/verify routes. A Recruitment user without DMS access may still need DMS permission for those historical assets. No disposable historical DMS document was created, and shared DMS code was not changed.
- Live read-only invariants found 5 pre-existing accepted offers without a handoff and 2 legacy onboarding rows without an accepted offer. No normalization or cleanup was attempted.
- Exact PHP 7.4.33 execution remains unavailable. Changed syntax is PHP 7.4 compatible and linted under PHP 8.2.31.
- Email tests used `.invalid` recipients; no real message was sent.

## Cleanup Verification

The browser fixture removed candidate, application, offer, template, handoff, onboarding, checklist, task, acknowledgement, asset-handoff, outbox, timeline, and persona rows. All reported residual counts were zero.

Apache-created test files had Windows ACLs that prevented normal CLI deletion. Three exact fixture files were removed with elevated permission only after validating that both resolved targets were contained under `writable/recruitment`:

- two secure onboarding document versions under onboarding fixture 36;
- one signed acknowledgement under onboarding fixture 36.

Final checks confirmed the offer directory, both onboarding file trees, and both fixture state files are absent. The reusable browser fixture now records an `owned_files` residual so a future ACL cleanup failure cannot be reported as a clean run.

## Database and SQL

Database changes: none.

Only disposable fixture writes were performed, and they were removed. No schema, migration, product seed, or review SQL file was created or altered.
