# Recruitment Offer Flow Test Report

## Environment

| Component | Observed |
|---|---|
| Project root | `C:\Program Files\Ampps\www` |
| Framework | CodeIgniter 4 application |
| Database | MySQL 8.0.46, local `hrms_db` |
| PHP CLI | 8.2.31 |
| Target PHP | 7.4.33-compatible source; exact runtime NOT RUN |
| Browser | Authenticated in-app Chromium |
| Final run key | `RECRUIT-OFFER-E2E-20260801-051817-086b1d93` |

## Automated matrix

| Cases | Coverage | Result |
|---|---|---|
| 1–5 | selected draft, missing/unselected application, unauthorized/invalid direct exception | PASS |
| 6–11 | compensation, currency, dates, deadline order, probation | PASS |
| 12–18 | cross-brand/inactive manager, template state/scope, merge readiness | PASS |
| 19–22 | duplicate active offer, persistence, edit, submit | PASS |
| 23–26 | unauthorized approval, approval, material invalidation, reapproval | PASS |
| 27–30 | immutable HTML, real PDF, send, automatic outbox | PASS |
| 31–33 | provider failure isolation, retry, duplicate-send idempotency | PASS |
| 34–39 | valid/expired/reused token, accept, decline, cancelled response | PASS |
| 40–42 | onboarding eligibility, cross-brand denial, view-only mutation denial | PASS |
| Additional | direct-exception audit evidence | PASS |
| Additional | HR-recorded response evidence, immutable hash, token closure, terminal guard | PASS |
| Additional | HR-recorded acceptance to onboarding and detail handoff visibility | PASS |
| Cleanup | rows/files removed in `finally` | PASS |

Harness total: **49 PASS, 0 FAIL, 1 NOT RUN**. Evidence: `writable/recruitment-offer-flow-audit/latest.json`.

## Browser matrix (cases 43–51)

| # | Case | Result |
|---:|---|---|
| 43 | Field-error display, retention, first invalid focus | PASS |
| 44 | Light theme | PASS |
| 45 | Dark theme | PASS |
| 46 | Desktop 1440×900 | PASS |
| 47 | Tablet 1024×768 | PASS |
| 48 | Mobile 390×844 | PASS |
| 49 | No body horizontal overflow | PASS |
| 50 | No browser console errors | PASS |
| 51 | No unexpected failed Offer API requests after repair | PASS |

## Focused HR response browser acceptance

| Case | Result |
|---|---|
| Sent offer exposes one governed Record response action | PASS |
| Form identifies candidate/offer and defaults clearly to Accepted | PASS |
| Required confirmation evidence blocks empty submission and receives focus | PASS |
| Accepted updates offer/application and displays success confirmation | PASS |
| Response tab displays immutable snapshot evidence and HR confirmation note | PASS |
| Audit tab displays HR-recorded event and authenticated actor | PASS |
| Start onboarding creates the linked onboarding record | PASS |
| Offer detail changes to Open onboarding and opens the exact drawer | PASS |
| 390x844 light/dark form has one-column choices and no body overflow | PASS |
| 1440x900 dark Offer/Onboarding flow has no body overflow | PASS |
| Browser console errors | 0 |

## Regression checks

- PHP lint for all ten changed/new PHP files: PASS.
- Inline JavaScript compilation for Offer Desk, public response, and referenced Recruitment pages: PASS.
- `php spark routes` contains all canonical and `/api/v1` offer list/detail/preview/create/update/approval/generate/send/resend/document/response/handoff routes: PASS.
- Existing `run_offer_onboarding_audit.php`: 14 PASS, 0 FAIL, 2 NOT RUN, 1 known legacy exception.
- SQL verification: 0 missing columns, 0 selectable template governance failures, 0 invalid direct-exception audit rows: PASS.
- PHP 8-only syntax pattern review across production changes: PASS for the PHP 7.4 target.

## Expected negative results

HTTP 422 is expected for invalid fields and was not weakened. Security/state negatives intentionally returned 403/404/422 as applicable. A controlled `.invalid` recipient produced suppressed/failed communication while preserving the sent business state.

## Not run / known exception

- Exact PHP 7.4.33 runtime: NOT RUN; binary unavailable.
- Five legacy generated offers lack one or more modern immutable snapshot components: documented, not rewritten.
- No real SMTP delivery or external candidate mailbox was used.
