# Root Cause and Design Report

## Confirmed root causes

1. Candidate stage changes and related workflows treated email as a separate manual UI action. The backend business services did not create a durable communication event when their transactions succeeded.
2. Existing communication delivery was synchronous and action-specific. It could not reliably preserve the business action while representing provider failure, retries, suppression, disabled configuration, or missing templates.
3. There was no stable idempotency boundary across UI retries, API repeats, refreshes, or double-clicks.
4. Communication history was not the primary Candidate Pipeline experience, so routine delivery status and exceptional resend/custom-message actions were not presented as one chronology.
5. The active HRMS database still grants several brands legacy `talent.*` permissions. The page/navigation permission checks and Recruitment APIs did not consistently interpret those aliases, causing pages such as Hiring & Jobs and Onboarding to appear inaccessible for legitimate non-admin users. Read aliases also needed to remain strictly read-only.
6. Candidate Pipeline uses the `/hrms/admin/...` endpoint family, while the first communication-history implementation registered only `/api/v1/...` routes. Authenticated browser reproduction confirmed a 404 until equivalent admin routes were registered.

## Implemented architecture

### Transactional enqueue

The owning Recruitment workflow validates permissions, brand, current state, transition rules, and required business data. It then saves the business change and calls `RecruitmentCommunicationOutboxService::enqueueEvent()` before committing the same MySQL transaction. The outbox row contains immutable recipient, template, subject, rendered HTML, event payload, template version, schedule, retry policy, and actor snapshots.

Immediate delivery is invoked only after the workflow commits. Any post-commit exception is logged and returned as an additive communication result; it does not undo the application stage, interview, offer, or onboarding change. Delayed and retrying rows are processed by `php spark recruitment:communications`.

### Idempotency

The service hashes brand, event type, entity type, entity ID, event version, normalized recipient, and template version. `hrms_recruitment_communication_outbox` enforces a unique `(brand_id, idempotency_key)` index. Repeated automatic requests reuse the existing row and increment only the returned duplicate count. Explicit resend creates a new row with a unique key and `resend_of_id` pointing to the original.

Recipient email addresses are normalized before idempotency and role-overlap deduplication. A person who is both recruiter and panelist receives one copy for that event version.

### Delivery states and attempts

Outbox states are `pending`, `sending`, `sent`, `failed`, `retrying`, `skipped`, `suppressed`, `disabled`, and `cancelled`. Every provider attempt has a child row in `hrms_recruitment_communication_attempts`. Missing or unsafe templates/merge fields are `skipped`; invalid or absent recipients are `suppressed`; inactive or filtered configuration is `disabled`; obsolete reminders are `cancelled`; transient provider failures become `retrying` until `max_attempts`, then `failed`.

### Configuration authority

Recruitment Setup → Communications is the authority for the 20 supported event keys. Each brand/event row controls active status, candidate/panel/recruiter recipients, immediate/delayed scheduling, stage/job/branch/employment-type filters, CC/BCC rules, retry count/delay, internal-only behavior, candidate visibility, subject, HTML body, version, and approved merge fields.

Server-side rendering uses the per-event field registry. Rendered history is immutable: subsequent edits to a reusable template cannot change a queued or sent snapshot.

### Workflow integration

- Application creation: `application_received`.
- Governed stage change: internal `application_stage_changed` plus a specific `shortlisted`, `screening_requested`, `selected`, or `rejected` event where applicable.
- Interview scheduling: scheduled notice plus 24-hour and one-hour reminders.
- Interview rescheduling: old reminders cancelled, updated notice and reminders queued.
- Interview cancellation: obsolete reminders cancelled and cancellation queued.
- Offer approval/send/response: `offer_approved`, `offer_sent`, optional scheduled `offer_expiring`, `offer_accepted`, and `offer_declined`.
- Onboarding: `onboarding_started`, `document_request`, optional `joining_reminder`, acknowledgement request, and `employee_created` after the governed Employee Master handoff.

Offer send records the immutable approved offer business action even when SMTP fails. A later operator resend is explicit history, not a second offer-send transition.

## UI and API behavior

Candidate Pipeline now labels the routine footer action `Communication History`. The drawer lists chronological event, recipient, template, status, sent time, sanitized snapshot preview, and safe failure reason. Resend and Custom Message remain permission-governed exceptional actions. Stage/reject success feedback reports the committed business result and the additive communication outcome.

The established successful API envelopes were preserved. Communication fields are additive. The existing compatibility communicate endpoint accepts only custom/retry behavior and is no longer required for routine stage movement.

Both route families are registered for history, retry, and custom message:

- `/hrms/admin/recruitment/applications/communications...`
- `/api/v1/hrms/recruitment/applications/communications...`

Every controller call resolves the authenticated brand and scoped application before returning history or mutating a communication. Cross-brand identifiers do not expose another brand's records.

## Permission design

`RecruitmentPermissionResolver` is now used by Recruitment navigation, page intent resolution, and APIs. Canonical `recruitment.*` keys remain preferred. Active legacy `talent.*` aliases are recognized only for the equivalent current capability during migration. A legacy view grant never maps to create/manage/approve/send/convert. Focused tests prove that legacy Talent read aliases cannot retry communications or convert onboarding to an employee.

Movements remains Employee Master-owned and was not modified. Its absence for a Recruitment-only persona is an external permission expectation, not a Recruitment defect.

## Database design

The applied migration adds 16 delivery/configuration columns to `hrms_recruitment_communication_templates` and creates two InnoDB tables with brand, worker, entity, application, resend, and foreign-key indexes. It seeds only missing brand/event rows; existing non-archived configuration wins. `04_ROLLBACK.sql` is deliberately destructive to communication history and must be reviewed before use.

## Scope control

No shared authentication contract, Employee Master workforce table, Attendance implementation, Finance, Payroll, Assets, Exit, Appraisals, or other module source was changed. Database cleanup retained anything with unique evidence, an owner outside Recruitment, a database dependency, or insufficient proof.
