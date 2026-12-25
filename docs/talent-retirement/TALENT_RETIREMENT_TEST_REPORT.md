# Talent Retirement Cutover Test Report

## Environment

- Test date: 2026-07-28 (Asia/Calcutta)
- Application stack: CodeIgniter 4, MySQL, Vanilla JavaScript, Lucide
- Available PHP CLI: 8.2.31
- Required production target: PHP 7.4.33
- Exact PHP 7.4.33 runtime: **NOT RUN — no PHP 7.4.33 binary is installed**
- Git metadata: absent
- Product cutover SQL: not applied

## Results

| Suite | Result | Evidence |
|---|---|---|
| Talent retirement static audit | PASS 13, FAIL 0, WARN 1, NOT RUN 1 | `php tests/recruitment/talent_retirement/run_talent_retirement_audit.php` |
| Active inline JavaScript syntax | PASS 18, FAIL 0 | `node tests/recruitment/talent_retirement/check_inline_js.js` |
| Every current changed PHP file lint | PASS 50, FAIL 0 | Parsed from `TALENT_RETIREMENT_CHANGED_FILES.md` and checked individually with `php -l` |
| Broader scoped PHP lint | PASS 72, FAIL 0 | Canonical Recruitment/Exit, routes, services, views and harness files |
| Every current changed JavaScript file syntax | PASS 3, FAIL 0 | Parsed from the change ledger and checked individually with `node --check` |
| PHP 7.4 compatibility scan | PASS (static) | No nullsafe operator, PHP 8 string helpers, attributes, `match`, `mixed`/`never`, static return types or readonly classes in the cutover scope; HTML `readonly` was the only textual match |
| Recruitment offer/onboarding audit | PASS 14, FAIL 0, NOT RUN 2, KNOWN EXCEPTION 1 | `tests/recruitment/offer_onboarding/run_offer_onboarding_audit.php` |
| Recruitment phase-one disposable clone | PASS 11, FAIL 0 | Job/candidate/interview/decision/offer pipeline harness on clone `codex_recruitment_offer_20260728_120229` |
| Governed offer/onboarding disposable clone | PASS 12, FAIL 0, NOT RUN 2 | Token, offer, identity/readiness, documents, idempotency, isolation and cleanup |
| Exit disposable clone | PASS 9, FAIL 0 | Employee-only creation, brand isolation, timeline, duplicate/premature completion guards, department-task isolation, Employee Master seat/assignment handoff and cleanup |
| SQL apply/verify/rollback clone | PASS | First apply, idempotent second apply, verify, rollback, reapply, verify and final rollback on `codex_talent_cutover_20260728_120006` |
| Final exact SQL clone | PASS with cleanup | Post-edit sequence on `codex_talent_cutover_20260728_122149`; clone and temporary script directory confirmed absent afterward |
| Authenticated browser Recruitment/Exit acceptance | NOT RUN | In-app browser had no authenticated HRMS session and redirected every admin page to sign-in; no credentials were created or extracted |
| Legacy route static resolution | PASS | Every route target/controller method resolves; required 302 mappings exist |
| Legacy route authenticated redirect | NOT RUN | Shared authentication intercepted unauthenticated requests before a signed-in redirect could be observed |

## Focused workflow coverage

The disposable Recruitment clone exercised job/candidate/application/interview/decision/offer processing, accepted-offer onboarding, secure response token behavior, immutable PDF evidence, readiness gating, verified-identity denial and repeat conversion idempotency. A real Employee Master conversion was deliberately not executed because an isolated paired eFactor + ERP identity database was unavailable.

The disposable Exit clone exercised employee-to-exit-case creation, task isolation, clearance completion guards, final completion, assignment end and seat release through the Employee Master handoff. Cross-brand case creation/read was rejected and all fixture rows were cleaned.

## Authorization and isolation checks

- Recruitment view-only permission cannot mutate.
- Exit view-only and department-task permissions cannot complete/administer cases.
- Department-task data is assignment-scoped and sensitive case fields are excluded.
- Recruitment and Exit model queries apply the authenticated brand, not URL/query brand hints.
- Cross-brand offer, onboarding, exit case and employee references were denied in disposable tests.
- Identity verification/readiness blocks Employee conversion, and repeat conversion is stable/idempotent.
- No active browser code calls a Talent mutation endpoint.
- Canonical controllers/models/services have no dependency on the removed Talent controller/model.

## Cleanup and data safety

- Disposable databases created during this cutover were dropped after verification.
- Temporary clone SQL directories/files were removed.
- Production cutover permission rows, audit ledger and department-assignment column remain absent, proving `02-apply.sql` was not applied to production.
- Production record counts/exception records were only read; none were normalized or deleted.
- Older pre-existing disposable databases `codex_recruitment_offer_20260726_2015` and `codex_recruitment_offer_full_20260726_2030` were left untouched because they were not owned by this run.

## NOT RUN and warnings

1. PHP 7.4.33 execution: binary unavailable; compatibility is static evidence only.
2. Authenticated desktop/tablet/mobile light/dark smoke: no valid authenticated browser session.
3. SMTP delivery: no isolated mail sandbox.
4. Real Employee Master conversion: no isolated paired Factor/ERP identity fixture environment.
5. Existing employee authenticated-foundation harness: the stored session was invalid and all protected calls returned the sign-in HTML. Its output at `writable/employee-master-stabilization/final-20260728-065043/final_validation.json` is classified as NOT RUN for this cutover, not as a product failure.
6. External DMS permission alias: static warning, documented separately.

## Acceptance conclusion

All available in-scope automated and disposable-database tests pass. No failing cutover test remains. The task is ready for review, SQL approval and an authenticated acceptance pass in an environment that provides PHP 7.4.33 and test personas.
