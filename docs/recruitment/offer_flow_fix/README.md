# Recruitment Offer Flow Repair

## Outcome

The active Recruitment Offer Desk now provides a governed draft → approval → immutable generation → automatic send → candidate response → onboarding workflow. Invalid drafts still return HTTP 422, but the response now identifies the exact fields and the editor keeps the entered values, highlights the fields, displays a concise summary, and focuses the first invalid control.

The implementation stayed inside Recruitment offer-specific controllers, model/service, renderer, routes, views, tests, and reviewed SQL. Employee Master, Attendance, Exit, Appraisals, Payroll, Finance, Assets, global navigation, global theme, and shared authentication were not modified.

Authorized HR users can now record an Accepted or Declined confirmation directly from a sent offer. The governed form requires confirmation evidence, closes the candidate link, binds the response to the immutable offer snapshot, records the HR actor, and makes an Accepted offer immediately available for onboarding. Once the handoff exists, the detail action changes from **Start onboarding** to **Open onboarding**. See `MANUAL_RESPONSE_IMPLEMENTATION_REPORT.md`.

## 1. Exact cause of HTTP 422

The reproduced payload sent `joining_date=2026-08-15` and `expires_on=2026-09-01`. The response deadline was after the joining date. The pre-change service correctly rejected that combination at `OfferWorkflowService.php:432` with `Offer expiry must not be after the joining date.`

The defect was the error contract and editor behavior: the controller returned only a generic message and the old editor reduced the failure to a transient toast. No field map, inline message, focus movement, or preserved review workflow existed.

## 2. Request payload before repair

```json
{
  "application_id": 76,
  "offered_ctc": "600000",
  "currency_code": "INR",
  "joining_date": "2026-08-15",
  "expires_on": "2026-09-01",
  "employment_type": "full_time",
  "probation_months": "6",
  "reporting_manager_user_id": 402,
  "offer_template_id": 1,
  "notes": "Authenticated disposable reproduction"
}
```

Request: authenticated `POST /index.php/hrms/admin/recruitment/offers/create`, JSON body, `X-Requested-With: XMLHttpRequest`.

## 3. Response before repair

HTTP 422, 88-byte JSON body:

```json
{"success":false,"message":"Offer expiry must not be after the joining date.","data":[]}
```

Apache recorded six identical 422 responses immediately before the backup and the authenticated browser reproduction at 18:17:12 on 31 July 2026.

## 4. Files modified

See `CHANGED_FILES.txt`. Eight existing Recruitment files were modified; one validation exception, four reviewed SQL scripts, one repeatable E2E harness, and seven reports were added.

## 5. Schema changes

The additive, idempotent migration adds:

- Template governance: description, version, approval evidence, optional branch scope, and employment-type applicability.
- Offer governance: candidate-visible terms, approval version/decision evidence, material-change reason, direct-exception actor/time/prior state, template version, and PDF SHA-256.
- Version immutability: template version/name, merge-value snapshot, term snapshot, and PDF SHA-256.

The migration was applied to the local `hrms_db` only after the timestamped source/database backup. The reviewed SQL remains separately available under `database/recruitment_offer_flow/`.

## 6. New validation contract

```json
{
  "success": false,
  "message": "Please correct the highlighted fields.",
  "errors": {
    "expires_on": "Response deadline must not be after the joining date.",
    "joining_date": "Joining date must be on or after the response deadline."
  },
  "data": []
}
```

Unexpected exceptions are logged internally and return a generic 500 response. Brand/scoped misses remain non-enumerating 404/403 responses through the existing controller guards.

## 7. Offer state flow

`draft / not_requested` → `draft / pending` → `draft / approved` → immutable HTML/PDF version → `sent` → `accepted` or `rejected`; expiry and withdrawal remain governed terminal actions. Onboarding is opened only from an accepted offer.

## 8. Approval behavior

Draft, approval request, approval decision, final generation, and sending remain separate actions. Approval records requester, version, approver/rejector, decision time, reason, approved terms, merge values, and reusable template version. Generate and Send reject unapproved offers.

## 9. Material-change behavior

Changes to workforce assignment, manager, compensation, currency, dates, employment/stage terms, probation/contract terms, template/version, candidate-visible terms, or direct-exception terms invalidate current approval and generated-current pointers. Internal-note-only edits preserve the approval and immutable historical versions.

## 10. PDF generation result

A real PDF was generated through the existing `OfferDocumentService`. The final HTML hash and PDF SHA-256 were persisted and verified. Send/public-document access now verifies the HTML hash and, for new governed versions, the stored PDF hash and contained file path.

## 11. Automatic communication result

Sending commits the offer state and `offer_sent` outbox event in one business transaction, then attempts delivery after commit. The disposable `.invalid` address was safely suppressed while the offer remained sent. Retry/resend created a linked outbox row without creating another offer. Duplicate Send was idempotent.

## 12. Candidate response result

The public page displays company, job, employment type, compensation, joining date, deadline, immutable letter, candidate-visible terms, and acknowledgement. High-entropy tokens are stored hashed, expire, are one-time for response, and are rejected for expired, reused, declined, withdrawn, cancelled, or superseded states. Acceptance evidence and response snapshot hash are persisted.

## 13. UI changes

The Offer tab is now a compact enterprise workspace with useful KPIs, working search/filters, internally scrolling queue, state-aware detail actions, six detail tabs, communication preview/resend, and a four-step large editor for Basics, Terms, Template, and Review. It uses the existing Outfit/theme tokens, Lucide icons, 5/6/8px radii, scoped CSS/JavaScript, light/dark modes, responsive one-column behavior, inline validation, accessible focus, and unsaved-close confirmation.

## 14. Permissions

The existing Recruitment permission resolver remains authoritative. View, manage, approve, direct override, communication retry, and onboarding handoff actions are checked independently. The direct-offer control is hidden without permission and manipulated requests are rejected.

## 15. Brand isolation

Applications, offers, managers, templates, workforce assignment, documents, history, outbox rows, and onboarding handoffs are resolved with the authenticated brand. Cross-brand manager/template/offer fixtures were denied.

## 16. Tests passed/failed

- Offer-flow E2E: 49 PASS, 0 FAIL, 1 NOT RUN.
- Existing offer/onboarding audit: 14 PASS, 0 FAIL, 2 NOT RUN, 1 known legacy exception.
- PHP lint: 10/10 changed PHP files passed on PHP 8.2.31.
- Inline JavaScript compilation: all six Recruitment scripts passed; the changed Offer Desk and public response scripts passed.
- Routes: canonical and `/api/v1` offer endpoints are registered.
- Browser acceptance: cases 43–51 passed at 1440×900, 1024×768, and 390×844 in light/dark themes.

## 17. Test records removed

The final automated run `RECRUIT-OFFER-E2E-20260801-041659-a43eeaa0`, the authenticated manual run `RECRUIT-OFFER-E2E-20260731-181240`, and browser persona IDs HRMS 402 / Factor 9192 were removed. The generated manual PDF and all fixture-owned onboarding/outbox dependencies were also removed.

## 18. Residual verification

Residual counts for both offer fixtures are zero. The browser persona residual counts in Factor, ERP, and HRMS are zero. The recorded participating-table estimates match the pre-run snapshot after cleanup.

## 19. PHP 7.4 status

Production changes use PHP 7.4-compatible syntax. Exact PHP 7.4.33 execution was **NOT RUN** because the binary is unavailable; the installed CLI is PHP 8.2.31. This limitation is not simulated or overstated.

## 20. Known limitations

- Five pre-existing generated offers fail the new completeness query because their legacy snapshots lack one or more of HTML hash/path data. They were not regenerated or altered because doing so would rewrite real immutable history.
- Brand 1 is configured with `legacy_headcount` workforce authority. The Offer flow displays and respects that configuration and does not create a competing headcount record; changing the authority belongs outside this offer-specific repair.
- Delivery was tested with `.invalid` recipients and the configured local provider path; no real email was sent.
- Browser acceptance used the authenticated in-app Chromium browser, not a multi-browser lab.

## 21. Rollback procedure

1. Stop offer writes.
2. Restore the eight modified source files from `writable/backups/recruitment-offer-flow-fix-20260731-180916/source/`.
3. Export all post-migration offer/template/version governance data.
4. Review and run `database/recruitment_offer_flow/04_ROLLBACK.sql`; it deliberately drops additive columns and therefore can discard post-migration governance metadata.
5. Run the route, lint, and SQL verification checks before reopening writes.

Backup manifest SHA-256: `67FB81133C39A12C995AA169B9ABFCF088C7ECDE6125034C2D2A5D10594117A8`.

## 22. Focused HR response addition

Focused browser acceptance passed Record response, required evidence, immutable/audit display, Start onboarding, Open onboarding, exact drawer opening, responsive light/dark, zero body overflow, and zero console errors.

The 1 August 2026 addition required no database change. Its pre-change source backup is `writable/backups/recruitment-manual-offer-response-20260801-102446/`; the exact focused file list and hashes are recorded in `CHANGED_FILES.txt`.
