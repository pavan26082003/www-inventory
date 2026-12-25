# Exit Management v2 Test Report

## Result

The final disposable database/integration harness passed all 17 executed checks with zero failures. Exact PHP 7.4.33 execution and authenticated visual browser acceptance were not available and are not overstated.

| Result | Count |
|---|---:|
| PASS | 17 |
| FAIL | 0 |
| NOT RUN | 1 harness runtime check |
| Known exception created by test | 0 |

Evidence: `writable/exit-management-audit/latest.json`, generated 2026-08-01T10:36:03Z.

## Environment

- Project: `C:\Program Files\Ampps\www`
- Framework/runtime: CodeIgniter 4, CLI PHP 8.2.31
- Required compatibility target: PHP 7.4.33
- Exact PHP 7.4.33 binary: not found; runtime test `NOT RUN`
- Database: MySQL 8.0.46, `hrms_db`; ERP identity/access data in `erp_db`
- Browser target: local Apache at `http://localhost/index.php`
- UI: Vanilla JavaScript, Lucide, Outfit, existing HRMS light/dark tokens

## Automated harness results

| Check | Result | Evidence |
|---|---|---|
| Normalized schema | PASS | All 14 harness-critical normalized tables present; SQL verifier passed all 16 v2 entities |
| Permission intents | PASS | View-only keys could not mutate; self and waiver intents resolved explicitly |
| Create resignation | PASS | Brand-scoped case number created in submitted state |
| Duplicate active case | PASS | Second active case rejected |
| Cross-brand case read | PASS | Same case ID was unreadable from decoy brand |
| Manager/HR/notice state machine | PASS | Governed transitions reached `offboarding_active` |
| Structured handover | PASS | Employee progress, recipient verification, manager sign-off |
| Waiver separation of authority | PASS | Separate authorized actor approved; self-approval blocked |
| Locked system task | PASS | HRMS cutoff could not be manually completed |
| Missing Finance/Payroll contract | PASS | Recorded unavailable and remained blocking; no fake payment |
| Server closure gates | PASS | Completion readiness passed only after fixture-owned owner signals |
| HRMS-only access and Employee handoff | PASS | Correct outcome, ERP identity active, HRMS suspended, Inventory active |
| Cutoff idempotency | PASS | Repeated request made no second mutation |
| Resignation withdrawal | PASS | Original case retained; related work safely cancelled |
| Outcome mapping | PASS | Contract, retirement, termination, absconding, mutual, death mappings verified |
| Immutable events | PASS | 22 fixture events were written before cleanup |
| Fixture cleanup | PASS | All tracked HRMS and ERP counts restored; zero fixture rows remained |

## Requested scenario coverage

| Requested scenario | Status | Notes |
|---|---|---|
| Employee resignation | PASS | Disposable fixture |
| Manager review | PASS | Reporting workflow fixture |
| HR review and approval | PASS | Controlled transition fixture |
| Notice planning | PASS | Approved dates and transition fixture |
| Knowledge transfer | PASS | Multi-actor structured KT fixture |
| Department clearances | PASS | Scoped task ownership and readiness fixture |
| Settlement handoff | PASS — expected block | Missing owner adapter recorded unavailable; success was not fabricated |
| Document readiness | PARTIAL | Tables/gates and visibility exist; approved DMS/upload adapter unavailable |
| HRMS-only access cutoff | PASS | ERP identity and unrelated Inventory grant remained active |
| Final completion | PASS | Server gates plus access/handoff orchestration |
| Resignation withdrawal | PASS | Preserved history and cancellation behavior |
| Rejection / returned request | STATIC/PARTIAL | Controlled targets and reason requirements inspected; no dedicated disposable runtime branch in final harness |
| Contract completion | PASS | Outcome mapping fixture |
| Retirement | PASS | Outcome mapping fixture |
| Involuntary termination | PASS | Restricted classification/outcome fixture; visual restricted-page test not run |
| Absconding | PASS/PARTIAL | Outcome and restricted classification covered; full contact-attempt/show-cause subworkflow not implemented |
| Reversal/correction | PASS — safely blocked | Direct partial reversal disabled with 409 pending approved compensation design |
| Cross-brand rejection | PASS | Disposable second-brand read denial; SQL task invariant passed |
| Permission rejection | PASS | Intent and scoped ownership assertions |
| Duplicate case/transition protection | PASS | Active-case guard and versioned state authority |
| Failed integration | PASS | Finance/Payroll unavailable path |
| Dark mode and responsive UI | NOT RUN | Authenticated session unavailable in the in-app browser |
| Search and filters | STATIC/PARTIAL | Functional JS paths and syntax verified; authenticated acceptance not run |
| Error/retry states | STATIC/PARTIAL | Scoped loading/error/retry UI present; integration failure runtime covered |

## Static and route verification

- PHP lint: 21 changed PHP files, 0 failures.
- PHP 7.4 risk scan: 0 uses of enums, readonly, nullsafe operator, `match`, PHP 8 string helpers, `array_is_list`, or `get_debug_type` in changed Exit code.
- Inline JavaScript parse: 1 block, 0 syntax failures.
- UI policy scan after final modal change: no hardcoded hexadecimal colors, inline `style=`, native prompt/confirm, 12px+ radii, or 700–900 font weights. The HTML escape entity `&#039;` is data escaping, not a color.
- Source registration: 21 canonical Exit API routes plus page/compatibility routes.
- HTTP route dispatch: representative page/cases/lookups/audit/settings URLs returned the expected unauthenticated 302 sign-in redirect, not 404.
- SQL precheck/verify: all required structures and invariants passed; one pre-existing cross-brand employee link remains documented.

## Browser acceptance

The Browser testing skill opened `http://localhost/index.php/hrms/admin/#exit-dashboard`. The application redirected to sign-in. No existing signed-in browser tab or test credentials were available, and authentication was not bypassed. Therefore desktop 1440x900, tablet 1024x768, mobile 390x844, light/dark, keyboard, console, and failed-network authenticated acceptance are `NOT RUN — sign-in required`.

## Data safety

- Fixture IDs were prefixed `EXITV2_20260801103600_5833`.
- Only `.example.test` fixture identities were used.
- No email was sent.
- No pre-existing Exit, employee, assignment, identity, or entitlement record was deleted by the harness.
- Cleanup result is detailed in `TEST_RECORD_CLEANUP_REPORT.md`.
