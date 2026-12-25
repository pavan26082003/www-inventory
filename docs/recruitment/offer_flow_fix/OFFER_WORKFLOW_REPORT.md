# Recruitment Offer Workflow Report

## Governed workflow

```text
Selected application (or authorized audited exception)
  → Save draft
  → Server-rendered review
  → Submit for approval (approval version N)
  → Approve or return for changes
  → Generate immutable HTML + real PDF
  → Send and enqueue offer_sent atomically
  → Attempt delivery after commit
  → Candidate views secure offer
  → Candidate accepts or declines once
  → Accepted offer opens/reuses onboarding handoff
```

Draft save never sends email. Approval, generation, and send remain distinct operations and successful API response envelopes are unchanged.

## Validation and governance

- Only a same-brand selected application is eligible by default.
- Direct offer is independently permissioned, requires at least 20 useful characters, records actor/time/reason/prior selection state, and does not bypass approval.
- Compensation must be positive and within the persisted decimal range.
- Currency must be an allowed ISO 4217 code.
- Dates use strict `Y-m-d`; deadline cannot be in the past or after joining.
- Probation must be a whole number from 0–36.
- Reporting manager must be active and same-brand.
- Workforce assignment respects the configured authority. Under positions authority, the offer must reserve an approved vacant same-brand seat. Under the current legacy authority, Recruitment stores approved dimensions only and creates no headcount master.
- Template must be active, approved, same-brand, branch/employment applicable, and merge-ready. No fallback silently replaces an explicitly selected invalid template.

## Approval and version integrity

Submission increments `approval_version`. Approval stores the material term snapshot, template HTML/version/name, merge values, approver, decision time, and SHA-256. Material edits invalidate approval and current generated pointers; internal-note-only edits preserve them.

Generation renders only from the approved snapshot. Each version stores immutable HTML, final hash, template identity/version, merge values, terms, path, and PDF hash. Sending and public document access verify integrity before exposing or delivering the document.

Legacy versions without the newly added PDF hash continue to use the existing HTML integrity check so the additive migration does not make historical letters unreadable. New governed versions require PDF hash verification whenever that hash is present.

## Communication

Send starts a transaction, obtains the delivery guard, creates a high-entropy response token, enqueues `offer_sent` and the optional expiry reminder, marks the offer sent, updates the application, records the timeline, and commits. Delivery is attempted after commit. Provider failure cannot undo the offer.

Communication detail shows event, recipient, subject snapshot, template version, status, attempts, failure, preview, and governed resend. Resend creates a linked outbox item (`resend_of_id`) and never creates another offer. Duplicate Send returns the existing sent row without a second event.

Candidate response cancels pending expiry reminders and queues the configured accepted/declined event. Public tokens are stored only as hashes, checked for expiry/state/use, and cannot enumerate candidates or cross brands.

An authorized HR user may now record the same terminal Accepted/Declined business outcome from the sent offer when confirmation was received outside the public page. HR must enter how and when confirmation was received. The action uses the existing offer-management permission and brand/scope guard, verifies the immutable letter, closes the public response token, persists the final snapshot hash, and writes an explicitly HR-attributed timeline entry. It does not permit terminal response reversal.

## Recruitment-to-onboarding handoff

Only an accepted, integrity-valid offer can open the handoff. The existing idempotent handoff/onboarding service is reused. The offer, application, candidate, job, workforce authority, position/seat where applicable, joining date, and immutable snapshot hash remain linked. No Employee Master source file or shared integration contract was changed.

Both offer-list and offer-detail read models now expose the created onboarding ID. The Offer Desk therefore changes from **Start onboarding** to **Open onboarding** after creation and opens the exact matching onboarding drawer.

## Database dependency

The governed runtime now requires the 22 additive columns documented in `database/recruitment_offer_flow/02_APPLY.sql`. Runtime writes fail closed with a migration/readiness message if those columns are unavailable.

Verification result after apply:

| Check | Result |
|---|---:|
| Missing required columns | 0 |
| Selectable template governance failures | 0 |
| Invalid direct-exception audit rows | 0 |
| Legacy incomplete generated snapshots | 5 (report-only) |
