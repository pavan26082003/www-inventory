# Root Cause Report — Recruitment Offer HTTP 422

## Reproduction

- Page: HRMS → Recruitment → Selection & Offers → Offers → Create offer draft.
- Route: `POST /index.php/hrms/admin/recruitment/offers/create`.
- Context: authenticated, explicit Recruitment offer permissions, brand 1, disposable selected application 76.
- Request headers: JSON content type and `X-Requested-With: XMLHttpRequest`; normal authenticated HRMS session/CSRF handling remained intact.
- Relevant payload: `joining_date=2026-08-15`, `expires_on=2026-09-01`.
- Result: HTTP 422 with an 88-byte response: `{"success":false,"message":"Offer expiry must not be after the joining date.","data":[]}`.

The Apache pre-change snapshot contains six identical 422 request entries, and the authenticated reproduction is present at 31 July 2026 18:17:12 local time. No database constraint, request-body parsing, route, brand resolver, or CSRF failure caused this response.

## Exact backend reason

The validation rule was correct: a candidate cannot be asked to respond after the planned joining date. In the backed-up source, `app/Services/HRMS/Recruitment/OfferWorkflowService.php:423-434` parsed the two dates and line 432 threw `InvalidArgumentException('Offer expiry must not be after the joining date.')`.

The application ID, selected decision, compensation, currency, manager, and template were sufficient to reach that rule. The invalid field was `expires_on`, with `joining_date` also participating in the cross-field constraint.

## Why the UI appeared unchanged

The pre-change controller converted all validation exceptions into the generic HRMS error shape without an `errors` member. The pre-change editor's response helper created only `new Error(body.message)` and its save handler showed that text in a 3.6-second toast. It did not associate the message with a control, keep a persistent error summary, focus a field, or provide a review step. The browser therefore showed a failed Network request while the form gave no durable, field-level recovery path.

## Repair

- `OfferValidationException` carries a stable field-to-message map.
- Offer API mutations preserve successful response shapes and return field-aware HTTP 422 only for validation failures.
- The service validates application state, direct exception, compensation, ISO currency, strict dates, probation, employment type, manager/brand/status, workforce assignment, template approval/applicability, merge readiness, and lengths before persistence.
- The editor performs helpful client checks but always displays authoritative server errors, retains the form, moves to the relevant step, and focuses the first invalid field.
- Unexpected exceptions are logged and converted to a generic 500 message.

## Post-repair evidence

The authenticated editor reproduced the date error without closing: both date fields were marked, both messages were visible, and focus moved to Response deadline. Correcting the dates produced a successful server-rendered preview and HTTP 200 update. The full lifecycle then completed through approval, immutable PDF generation, send, resend, candidate acceptance, and onboarding handoff with no offer API 500 response.

