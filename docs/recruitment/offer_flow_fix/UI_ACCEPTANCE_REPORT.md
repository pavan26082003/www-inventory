# Recruitment Offer UI Acceptance Report

## Scope and result

Authenticated acceptance covered only the active Recruitment Selection & Offers Offer tab and its public candidate offer page. The redesigned workspace passed desktop, tablet, mobile, light/dark, modal, focus, overflow, Lucide, console, and API-state checks.

## Design implemented

- Compact page header with New offer and Reload actions.
- Five useful lifecycle KPIs; no decorative chart or filler panel.
- Working asynchronous search, offer-state filter, approval-state filter, and reload.
- Balanced Offer queue / Offer workspace at desktop; controlled queue scrolling shows roughly four to five cards before scrolling.
- Responsive stacked layout below 1100px and one-column controls below 760px.
- Six contextual detail tabs: Summary, Letter, Approval, Communication, Response, Audit.
- State/permission-aware actions, including preview/download, submit, approve/return, generate, send, resend, withdraw/expire, and onboarding.
- Sent-offer **Record response** action with Accepted/Declined choices, required confirmation evidence, a terminal-action warning, and contextual candidate/offer summary.
- Four-step editor: Basics, Terms, Template, Review. Server preview shows the exact letter and material summary.
- Persistent inline errors, error summary, first-error focus, preserved input, unsaved-close confirmation, and focus restoration.
- Scoped `.rof` CSS/JavaScript, global theme variables, Outfit, Lucide, theme-aware slim internal scrollbars, 5px chips, 6px controls, and 8px panels.

## Breakpoint and theme evidence

| Viewport | Theme | Body horizontal overflow | Layout evidence | Result |
|---|---|---:|---|---|
| 1440×900 | Light | -15px (none) | 274px queue + 805px detail; 570px balanced workspace | PASS |
| 1440×900 | Dark | -15px (none) | Queue client 520px / scroll 843px; dark surface/text tokens resolved | PASS |
| 1024×768 | Dark | -15px (none) | Workspace stacked to one 679px column; queue scrolls internally | PASS |
| 390×844 | Dark | -15px (none) | One 334px content column; shell/mobile navigation remains contained | PASS |
| 390×844 | Light | -15px (none) | KPIs and filters collapse to one column; controls remain fully visible | PASS |
| 390×844 editor | Light | -15px (none) | 337×844 dialog; internal editor body; first application field focused | PASS |

Negative overflow values reflect the browser's vertical scrollbar reservation; no body/shell/main horizontal scrollbar was present.

## Interaction evidence

- Invalid response deadline: dialog stayed open; two exact inline errors appeared; focus moved to `expires_on`.
- Valid preview: approved template rendered server-side with candidate/job/terms/manager values.
- Notes-only edit: approval remained Approved.
- Compensation edit: approval returned to Not submitted with material-change evidence.
- Reapproval: approval version advanced.
- Generate: immutable letter and real PDF became available.
- Send: offer became Sent and Communication showed automatic outbox status.
- Resend: linked resend appeared without a second offer.
- Candidate public page: metadata, letter, acknowledgement, Accept/Decline worked; Accept without acknowledgement was blocked.
- Accepted reload: terminal accepted state displayed and repeat response was blocked.
- Start onboarding: existing idempotent onboarding handoff opened.
- HR-recorded acceptance: offer moved from Sent to Accepted; the success state exposed Start onboarding immediately.
- Response/Audit: immutable hash evidence, confirmation note, HR-recorded event, and authenticated HR actor were visible.
- Completed handoff: the Offer Desk changed to Open onboarding and opened the exact candidate onboarding drawer.

## Technical checks

- Browser console errors/warnings during final acceptance: 0.
- Unexpected failed Offer API requests during valid lifecycle: 0.
- Expected invalid preview request: one HTTP 422 with structured field errors.
- PHP-generated/JavaScript inline style attributes under `#recruitment-offers`: 0.
- Inline hardcoded theme colours under `#recruitment-offers`: 0.
- JavaScript compilation: PASS.
- Visible icon rendering: PASS (Lucide SVGs visible at all tested sizes).

## Focused responsive response-form evidence

| Viewport | Theme | Evidence | Result |
|---|---|---|---|
| 390x844 | Light | Dialog stayed within viewport; radio choices collapsed to one column; body overflow false | PASS |
| 390x844 | Dark | Dialog surface resolved to dark token; dialog stayed within viewport; body overflow false | PASS |
| 1440x900 | Dark | Offer-to-onboarding workflow completed; body overflow false | PASS |

Browser console errors during the focused flow: **0**.

## Limitations

Acceptance used the signed-in in-app Chromium session. Firefox/Safari and exact PHP 7.4 execution were not available. No production candidate received a message; all disposable recipients used `.invalid`.
