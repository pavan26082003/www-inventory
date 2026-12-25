# Automatic Communication Event Matrix

Defaults below are the seed values applied only where a brand had no non-archived row for the event. Administrators can change them in Recruitment Setup → Communications. `C`, `P`, and `R` mean candidate, panel/interviewer, and recruiter/HR.

| Event | Business trigger | Default recipients | Delivery | Visibility / default state |
|---|---|---:|---|---|
| `application_received` | New application committed | C | Immediate; 3 attempts/15 min | Candidate-visible; active |
| `application_stage_changed` | Any governed stage transition | R | Immediate; 3/15 | Internal-only; active |
| `shortlisted` | Transition to shortlisted | C | Immediate; 3/15 | Candidate-visible; active |
| `screening_requested` | Transition to screening | C | Immediate; 3/15 | Candidate-visible; active |
| `interview_scheduled` | Interview schedule committed | C + P | Immediate; 3/15 | Candidate-visible; active |
| `interview_rescheduled` | Revised schedule committed | C + P | Immediate; 3/15 | Candidate-visible; active |
| `interview_cancelled` | Cancellation committed | C + P | Immediate; 3/15 | Candidate-visible; active |
| `interview_reminder` | 24h and 1h schedule derived from interview | C + P | Scheduled; 3/15 | Candidate-visible; active |
| `selected` | Final selection committed | C | Immediate; 3/15 | Candidate-visible; active |
| `rejected` | Governed rejection committed | C | Immediate; 3/15 | Candidate-visible; active |
| `offer_approved` | Immutable offer approval committed | R | Immediate; 3/15 | Internal-only; active |
| `offer_sent` | Approved offer marked sent | C | Immediate; 3/15 | Candidate-visible; active |
| `offer_expiring` | One day before configured expiry | C | Scheduled; 3/30 | Candidate-visible; inactive |
| `offer_accepted` | Secure candidate/authorized HR acceptance | R | Immediate; 3/15 | Internal-only; active |
| `offer_declined` | Secure candidate/authorized HR decline | R | Immediate; 3/15 | Internal-only; active |
| `onboarding_started` | Accepted offer creates/reuses onboarding | C | Immediate; 3/15 | Candidate-visible; active |
| `document_request` | Onboarding document requirements issued | C | Immediate; 3/15 | Candidate-visible; active |
| `acknowledgement_request` | Single-use acknowledgement link created | C | Immediate; 3/15 | Candidate-visible; active |
| `joining_reminder` | One day before joining date | C | Scheduled; 3/30 | Candidate-visible; inactive |
| `employee_created` | Employee Master handoff succeeds | R | Immediate; 3/15 | Internal-only; active |

## Filter and recipient rules

Each event can additionally restrict stage, job, branch, and employment type. Candidate delivery is forcibly disabled for `internal_only` rows even if a malformed client requests it. Candidate, panel, and recruiter recipients are resolved from the committed entity snapshot; invalid addresses are recorded as `suppressed`. Normalized duplicate mailboxes across roles are emitted once. Approved static CC/BCC address rules are snapshot into each outbox row.

## Merge-field groups

- Common: candidate name/first name, job, department, company, current/previous stage, recruiter, recipient.
- Interview: round, start/end, timezone, mode, location/link, previous schedule, cancellation reason, scorecard link/deadline.
- Application/selection: recruiter-approved message and candidate-safe rejection reason.
- Offer: joining date, immutable offer letter/action/link/expiry, response reason.
- Onboarding: joining date, onboarding link, acknowledgement name/link, document names, employee code.

Missing approved fields prevent a fallback send and create a `skipped` history row. Later edits never alter the subject/body/recipient snapshot already queued.
