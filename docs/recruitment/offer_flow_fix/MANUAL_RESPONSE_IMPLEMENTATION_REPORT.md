# HR-Recorded Offer Response Implementation Report

## Outcome

The active Recruitment Offer Desk now lets an authorized HR user record a confirmed candidate response against a sent offer. Selecting **Accepted** updates the offer and application, closes the candidate response link, records the evidence and HR actor against the immutable offer version, and immediately exposes **Start onboarding**. After the handoff is created, the action changes to **Open onboarding** and opens the matching onboarding record.

No product database or schema change was required. Existing routes and successful JSON response envelopes were preserved.

## Confirmed defects fixed

1. Sent offers had a working internal response endpoint but no Offer Desk action or form, so HR could not record acceptance or decline from the active UI.
2. The internal response path did not explicitly close the one-time candidate token or link the response to the immutable final snapshot.
3. The response timeline copy could imply that the candidate used the public link when an HR user recorded the response.
4. After a successful onboarding handoff, the offer detail read model omitted `onboarding_id`; the UI therefore kept showing **Start onboarding** instead of **Open onboarding**.

## Implemented workflow

1. Open **Recruitment -> Selection & Offers -> Offers**.
2. Select a sent offer and choose **Record response**.
3. Select **Accepted** or **Declined**.
4. Enter at least 10 characters describing how and when the candidate confirmed.
5. Submit the final response action.
6. For Accepted, choose **Start onboarding**; after creation the action becomes **Open onboarding**.

The form has a candidate/offer summary, explicit terminal-action warning, responsive radio choices, required evidence, inline error handling, busy-state controls, focus restoration, Lucide icons, and existing theme tokens. It uses the scoped Offer Desk CSS/JavaScript and 5/6/8px radius system.

## Governance and security

- Uses the existing `recruitment.offers.manage` intent and the existing same-brand/scope guard.
- Accepts only `accepted` or `rejected` for an offer currently in `sent` state.
- Requires a 10-1000 character evidence note for either outcome.
- Verifies immutable final-letter integrity before recording the result.
- Persists the final snapshot hash as response evidence and consumes the candidate token.
- Updates the application to `offer_accepted` or `offer_rejected` through the existing workflow.
- Attributes the timeline entry to the authenticated HR actor and labels it as HR-recorded.
- Keeps responses terminal; the response action cannot casually reverse Accepted to Declined or vice versa.
- Keeps the existing accepted/declined communication outbox behavior.
- Preserves the idempotent Recruitment-to-onboarding service and Employee Master boundary.

## Verification

- Disposable offer-flow harness: **49 PASS, 0 FAIL, 1 NOT RUN**.
- Final run: `RECRUIT-OFFER-E2E-20260801-051817-086b1d93`.
- PHP lint: PASS for all changed/new PHP files.
- Inline JavaScript compilation: PASS for all six active Recruitment scripts checked.
- Route parity: canonical and `/api/v1` response endpoints remain registered.
- Signed-in browser flow: PASS for Record response, required evidence, Accepted state, response/audit tabs, Start onboarding, Open onboarding, and opening the exact onboarding drawer.
- Responsive/theme checks: PASS at 390x844 and 1440x900 in light/dark; no body horizontal overflow.
- Browser console errors: 0.
- Disposable cleanup: candidate, application, offer, version, generated PDF, outbox, timeline, handoff, onboarding, Factor/ERP/HRMS persona, and recovery-state files removed; exact residual counts were zero.

Exact PHP 7.4.33 execution remains **NOT RUN** because the local binary is PHP 8.2.31. Production source remains PHP 7.4-compatible.

## Database changes

Database changes: none.

No schema SQL was created or executed for this focused addition.

## Source and test files changed

- `app/Models/HRMS/Recruitment/OfferModel.php`
- `app/Services/HRMS/Recruitment/OfferWorkflowService.php`
- `app/Views/Hrms/pages/recruitment/selection/offers.php`
- `tests/recruitment/offer_flow/run_offer_flow_e2e.php`
- `tests/recruitment/offer_flow/manage_manual_response_browser_fixture.php` (new disposable browser fixture helper)

Documentation updates are listed in `CHANGED_FILES.txt`.
