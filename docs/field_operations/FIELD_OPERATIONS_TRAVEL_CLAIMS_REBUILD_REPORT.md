# Field Operations — Travel & Claims rebuild

## Scope

Only the Travel & Claims workspace was changed. Overview, Field Work, Live Tracking, Settings, Tracking APIs, Attendance, and Finance were not redesigned or modified.

## Audit mapping

| Existing implementation | Monthly-claim use |
| --- | --- |
| `hrms_field_travel_policies` and employee policy assignment | Reused; each monthly claim snapshots its policy/rate/currency. |
| Assignment-day `tracking_summary_json` | Reused to derive planned context and raw GPS/road-matched distance. Planned distance is never made payable merely because GPS is missing. |
| Assignment/tracking route summary | Reused through the existing authorized route-summary endpoint; the map draws only two or more actual GPS points. |
| Legacy `hrms_field_travel_budget_requests` | Preserved as assignment-level advance/budget requests; it remains separate from the monthly reimbursement claim. |
| Existing assignment manager scope | Reused for monthly claim list/detail/review authorization. |
| Existing Tracking proofs | Reused by ID only after verifying the proof belongs to the selected assignment tracking session. No filesystem path or public upload endpoint was introduced. |
| Finance allocation/status convention | Monthly claims can enter `sent_to_finance`; no ledger, payable, payment, or settlement posting is created in HRMS. |

## Delivered workflow

- New three-column Travel & Claims workspace: real trip/claim list, authorized route/evidence map, and contextual detail tabs.
- Monthly claim headers, immutable assignment-day line snapshots, expense rows, and claim events were added additively.
- Raw planned/GPS/odometer/employee-claimed/manager-approved distance fields are separate. Manager adjustments never overwrite Tracking history.
- Claims are unique per brand, employee, and month. A duplicate submission receives `409`.
- Managers can approve or adjust an included line's approved distance and an expense's approved amount, with an adjustment reason required where the submitted value changes.
- Employees can only submit, add expenses, and record odometer evidence to their own awaiting-review claim. Managers can only review employees in their existing assignment scope; admin scope remains unchanged.
- Odometer readings may include authenticated start/end proof IDs from the selected assignment tracking session. The system does not treat typed readings as photo-verified.
- Expense categories are stored as a policy-neutral label rather than hard-coded as company policy. Receipts reference authenticated field proof where supplied; no new insecure file upload route was added.

## Schema

Review-only SQL is in [database/field_operations_travel_claims](../../database/field_operations_travel_claims):

- `01-precheck.sql`
- `02-apply.sql`
- `03-verify.sql`
- `04-rollback.sql` — refuses rollback when monthly claim headers exist.

The existing Field Operations model already provisions its own additive tables through `ensureSchema()`. The same idempotent definitions were added there for current local compatibility. Do not run the review SQL against production without the normal backup/change-review process.

## Validation

- PHP lint: passed for all changed PHP files (local PHP 8.2.31).
- Inline Field Operations JavaScript syntax: passed.
- Field Operations static suite: 15/15 passed.
- Legacy travel-budget UI suite: 12/12 passed.
- Legacy travel-budget model suite: 14/14 passed.
- New monthly-claims static contract suite: 17/17 passed.
- PHP 7.4 static compatibility scan: passed; exact PHP 7.4.33 runtime was unavailable.
- Routes registered for workspace, detail, submit, review, expense, and odometer operations.
- Exact PHP 7.4.33 execution and authenticated browser acceptance at desktop breakpoints were not available in this environment. The changed code avoids PHP features newer than 7.4.

## Changed files

| File | Change |
| --- | --- |
| `app/Models/HRMS/HRMSFieldTravelBudgetModel.php` | Additive monthly claim domain, evidence separation, scope checks, duplicate protection, audit events. |
| `API/V1/HRMS/HRMSFieldOperationsApiController.php` | Authorized monthly-claim endpoints. |
| `app/Config/HRMS_Routes.php` | Primary and compatibility routes. |
| `app/Views/Hrms/pages/field-operations.php` | Rebuilt active Travel & Claims workspace only. |
| `database/field_operations_travel_claims/*.sql` | Reviewed additive migration/precheck/verify/guarded rollback. |
| `tests/hrms/field_operations_travel_claims/*` | Static and inline-JS validation. |
| `tests/hrms/run_field_travel_budget_ui_restructure_verify.php` | Legacy-contract assertion adjusted to preserve a meaningful null raw-GPS value. |

## Deliberate boundaries / limitations

- The workspace does not manufacture routes, expenses, receipts, GPS points, odometer photos, or Finance payments.
- Independent receipt-file upload was not added because the audited safe upload flow belongs to Tracking proof storage; expense evidence accepts only authenticated source-proof references.
- “Sent to Finance” records approved reimbursement basis only. A Finance-owned payment/ledger integration was not found and was not created.
