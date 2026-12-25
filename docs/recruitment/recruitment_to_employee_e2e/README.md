# Recruitment-to-Employee E2E package

This package records the controlled Recruitment validation completed on 31 July 2026. The executed workflow was: governed legacy hiring demand -> approved hiring request -> job -> one candidate with two applications -> shortlist -> interview scheduling/rescheduling/cancellation -> automatic communication attempts -> scorecard -> selection -> governed offer approval -> immutable HTML/PDF -> candidate response -> onboarding -> exact eFactor/ERP identity verification -> required documents and acknowledgements -> readiness approval -> Employee Master handoff -> job-demand reconciliation.

## Outcome

- Final run: `RECRUIT-E2E-20260731-042316-053D`.
- Result: 31 PASS, 0 FAIL, 1 NOT_APPLICABLE.
- Employee creation: PASS through the existing Employee Master handoff; a repeated handoff returned the same employee.
- Authority: brand 1 remained on `legacy_headcount`. No position, seat, organization, assignment, or workforce-plan row was created or changed. Seat edge cases were therefore not applicable.
- Vacancy result: the one-opening fixture job moved to `closed` with `hired_count=1` after Employee Master succeeded.
- Current-run cleanup: PASS; the final HRMS, ERP, Factor, email-log, and file residual checks were zero.
- Historical cleanup: 3 jobs, 2 hiring requests, 5 public-form links, 5 source links, and 89 timeline rows were removed only after backup and dependency guards passed.

## Root causes repaired

1. `InterviewModel` called missing date-time and decimal normalizers.
2. Several Recruitment model paths passed bind arrays to raw `mysqli::query()`, producing TypeErrors during interviews, setup defaults, acknowledgement cleanup, and candidate acknowledgement response.
3. The live acknowledgement schema lacked template-governance, immutable snapshot, evidence, and candidate-token fields.
4. The candidate acknowledgement write trusted connection-level affected-row state instead of verifying the exact stored instance.
5. Required/optional applicability and readiness behavior were incomplete, and snapshot tampering was not a governed readiness blocker.
6. Recruitment did not reconcile the fixture job's hired count/status after a successful Employee Master handoff.
7. Setup exposed only six older letters and stale signature guidance instead of the twelve governed starter templates and five supported methods.

## Files and ownership

The code changes are confined to active Recruitment controllers, models, services, views, routes, Recruitment-specific tests, and Recruitment-specific SQL. The shared route file received only the two public acknowledgement route declarations. Employee Master, Organization, Positions, Seats, Exit, Attendance, Payroll, Appraisals, Finance, Assets, shared authentication, navigation, and global theme files were deliberately not changed.

See `CHANGED_FILES.txt` for the exact path/hash inventory and the main report for per-file reasons.

## Acknowledgement templates

Twelve customizable starter templates were added. Six are blocking by default; six are optional or conditional. The UI supports candidate portal acceptance, witnessed acceptance, signed-file upload, portal-or-upload, and no-signature-required. Instances snapshot the rendered body, template version, merge data, applicability, and integrity hash. Evidence stores the signer and timestamp plus the applicable IP, user agent, witness, evidence hash, and upload hash.

Starter content is explicitly customizable and subject to HR/company/legal review; it is not legal advice. See `ACKNOWLEDGEMENT_TEMPLATE_CATALOG.md`.

## Communications and negative coverage

Interview scheduling automatically attempted candidate/panel communication. Safe `.invalid` recipients created visible delivery failures, nine auditable attempts, and a retry path without contacting real recipients. Offer sending/response used one-time expiring tokens. Negative coverage included unaccepted/rejected/expired offers, unknown or duplicate identity, required document/acknowledgement blockers, unsafe acknowledgement upload, snapshot tampering, duplicate conversion, unauthorized write intents, and cross-brand mutation denial. No tested negative path produced HTTP 500.

## Test data lifecycle

All records from the final run used the run key and were removed in the harness `finally` cleanup. The final employee, ERP identity, Factor identity, candidate, applications, interview, offers, onboarding case, documents, acknowledgements, logs, requests, jobs, and generated files were disposable and no longer exist.

The historical audit retained ambiguous `TM-DEMO`, `Test EMP`, and `FoundVal Test` identities when they had operational dependencies, real-looking email addresses, cross-module data, or unclear ownership. It also retained the twelve approved system starter templates. See `PREVIOUS_TEST_RECORD_AUDIT.csv` and `TEST_RECORD_CLEANUP_REPORT.md`.

## Runtime and UI limitations

- PHP target compatibility was preserved and all active Recruitment PHP files linted, but exact PHP 7.4.33 execution was NOT RUN because only PHP 8.2.31 was installed.
- MySQL runtime was 8.0.46.
- Authenticated light/dark acceptance passed at the browser runtime's fixed 1280x720 viewport with zero body horizontal overflow and zero missing Lucide replacements. The requested exact 1440x900, 1024x768, and 390x844 viewport runs were NOT RUN because the available in-app browser did not expose viewport resizing.
- The browser integration did not expose a direct DevTools console/network export. Rendered server errors, failed page loads, application logs, and Apache/PHP logs were checked instead.
- A disposable non-admin persona with explicit Recruitment/Talent permissions received 403 responses on Hiring & Jobs, Onboarding, and Movements, while the same pages worked for the disposable brand-admin context. This is reported as a shared shell/auth permission-alias integration issue; shared authentication/navigation were not changed.

## Rollback

1. Restore changed source files from `writable/backups/recruitment-to-employee-e2e-20260731-134525/source/`.
2. Review and run `database/recruitment_to_employee_e2e/04-rollback.sql` only if the acknowledgement schema/starter data must be reverted. It is guarded and destructive to the added fields, so export current acknowledgement data first.
3. Historical cleanup rollback is separate: run `04_ROLLBACK_PREVIOUS_FIXTURE_CLEANUP.sql` from the project root so its guarded `SOURCE` statements can restore the exact backed-up rows. It was reviewed but not executed.
4. Run both verify scripts and the read-only audit after any rollback.

Recommended next step: provide an actual PHP 7.4.33 runtime and a browser runner with controllable desktop/tablet/mobile viewports, then rerun the existing harness and UI matrix without changing the preserved workforce authority.
