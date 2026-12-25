# Employee My Travel & Claims Rebuild

## Scope and compatibility

Rebuilt only **Field Operations → My Travel & Claims** in the employee self-service view. Manager Overview, Field Work, Live Tracking, Travel & Claims, Settings, Employee Master, Attendance, and Finance workflows were not redesigned or functionally changed.

The implementation remains compatible with the existing CodeIgniter 4 / PHP 7.4.33 code style, HRMS session, Field Operations authorization, Tracking API, Travel Budget, and Monthly Claims models.

## Audit findings and implementation mapping

| Existing capability | Employee UI component |
|---|---|
| `hrms_field_travel_budget_requests` with assignment ownership | Travel Budget request table, selected-request detail rail, and New Budget Request drawer |
| Budget status / approved / allocated amounts | Advance KPI and factual budget utilization card |
| `monthlyClaimWorkspace()` trip evidence summary | Month selector, eligible-distance and trips KPI cards, pre-submission summary |
| `getMonthlyClaimDetail()` with lines, expenses, and events | Monthly Claim Overview, Trips, Expenses, Documents, and Claim Status sections |
| `addMonthlyClaimExpense()` with `source_proof_id` | Add Expense drawer, real category selector, linked-trip selector, and secure receipt reference |
| Existing Tracking proof API and session-owner authorization | Receipt upload for a selected included trip; proof ID is then submitted to the existing expense endpoint |
| `saveMonthlyClaimOdometer()` | Odometer evidence drawer linked to an included claim trip |
| Existing duplicate claim guard | Submit Monthly Claim confirmation drawer and clean HTTP 409 message handling |

## Selected-design implementation

- Added a compact header with month selector, Refresh, and contextual primary action.
- Added five cards sourced from current employee data: advances actually allocated, included trips, eligible distance, claim value, and current claim status.
- Travel Budget and Monthly Claims remain visibly separate business flows in one employee workspace.
- Travel Budget uses a full data table with request ID, assignment, period, destination, requested/approved values, and status. Selecting a row loads the existing employee-authorized request detail into the right rail.
- Budget utilization intentionally uses only allocated/approved advance and current claim expense data. It does not manufacture a reconciliation with unrelated claims.
- Monthly Claims now provides focused Overview, Trips, Expenses, Documents, and Claim Status sections rather than one long page.
- The Expense drawer uses common travel categories for convenience, but the server still accepts/validates the stored category label; the UI does not create a new hard-coded policy rule.
- The My Field Work workbench now has matching 520px desktop Map and Assignments panel heights. The assignment cards scroll inside their panel rather than extending the page. The selected-assignment drawer remains unchanged.

## Receipt / proof handling and security

- Expense receipts can be selected as JPEG, PNG, WEBP, or PDF and are uploaded through the existing authenticated Tracking proof endpoint.
- A receipt must be linked to a selected included trip in the employee UI. The existing model independently verifies that the claim line belongs to the employee-owned claim and that the submitted proof belongs to that line’s tracking session.
- Strengthened the shared proof endpoint at the in-scope attachment boundary: detected MIME must agree with the permitted extension before the file is persisted. An invalid file is deleted before the request fails.
- No browser-supplied user, employee, or brand identifier is used as authorization for a budget request, claim, expense, or proof.
- No public upload folder, filesystem path UI, or direct unauthenticated file URL was added.

## Deliberate limitations

- The current Tracking proof contract has no authenticated file streaming/download endpoint for an employee-facing preview or download. The Documents section therefore lists factual, owned proof references only; it does not expose storage paths or fake download buttons. A future preview/download feature should be a dedicated server-authorized stream endpoint, not a direct upload path.
- The current budget-request schema does not contain employee-visible budget-document attachments or persisted travel-mode/vendor/invoice fields. The rebuild does not invent those fields.
- Existing Monthly Claim logic creates a claim from GPS-backed eligible trips, then permits expenses while it awaits review. The UI preserves that real lifecycle and does not pretend expenses can be added to a nonexistent draft claim.
- Exact PHP 7.4.33 execution and browser/GPS visual acceptance could not run locally; the installed CLI is PHP 8.2.31. PHP 7.4-compatible syntax/style was retained and static checks passed.

## Database changes

Database changes: none.

The existing claim expense `source_proof_id`, claim-line tracking-session linkage, and Tracking proof tables support the receipt workflow. No schema alteration or product SQL was required.

## UI polish follow-up

- Increased employee Travel & Claims typography, control height, KPI value size, panel spacing, and detail readability to the normal HRMS scale.
- The header is now the only Travel Budget primary-entry location; the duplicate table-level action and redundant Quick Actions sections were removed.
- The desktop Budget table now uses Assignment, Travel Date, concise Destination, Requested, Approved, Status, and View. Request ID is secondary text under Assignment. The table uses a fixed layout with two-line destination clamping rather than a desktop horizontal scrollbar.
- Full destination information remains in the grouped Budget Request Details rail, alongside Travel, Amount, Status, and Manager Response.
- Empty activity is hidden instead of reserving a large card. Supporting Documents now uses the employee-facing empty state, “No supporting documents.”
- Below 900px, the table is replaced by request cards and selecting a request opens the existing-detail treatment as a budget drawer.
- No backend logic, schema, manager page, monthly calculation, policy, approval, or proof security change was made in this polish follow-up.

## Changed files

| File | Change | Reason |
|---|---|---|
| `app/Views/Hrms/pages/field-operations-self.php` | modified | Rebuilt employee My Travel & Claims, added forms/drawers, factual KPIs, claim detail sections, receipt attachment flow, My Field Work equal-height/scroll correction, and the visual polish follow-up |
| `API/V1/Tracking/proof.php` | modified | Require detected MIME to match allowed proof extension before storing an attachment |
| `tests/hrms/field_operations_employee_travel_claims_rebuild_static_verify.php` | added/modified | Static regression checks for employee UI, ownership boundaries, proof linkage, MIME validation, manager isolation, no duplicate Budget action, no backend wording, and responsive request presentation |
| `tests/hrms/field_operations_full_qa/run_verify.php` | modified | Update stale static panel expectation and lifecycle expectation to the approved drawer and Travel → Check In → Work flow |
| `docs/field_operations/FIELD_OPERATIONS_EMPLOYEE_TRAVEL_CLAIMS_REBUILD_REPORT.md` | added | This report |

## Validation

Passed:

- `php -l app/Views/Hrms/pages/field-operations-self.php`
- `php -l API/V1/Tracking/proof.php`
- Employee inline JavaScript syntax check.
- New Employee Travel & Claims static suite: 15/15.
- Existing Travel & Claims static suite: 17/17 and inline JavaScript check.
- Employee lifecycle suite: 15/15.
- Employee self-service suite: 42/42.
- Field Operations workspace suite: 15/15.
- Field Operations navigation suite: 13/13.
- Routing/Overview map suite: 15/15.
- Settings suite: 16/16 and inline JavaScript check.
- Full Field Operations QA: 41/41, including temporary-fixture cleanup.
- UI polish static checks: Employee Travel & Claims suite 20/20; Employee self-service suite 42/42; manager Travel & Claims suite 17/17; full QA 41/41.

## Manual acceptance checklist

1. Sign in as an enabled field employee and open **My Travel & Claims**.
2. Change the month; confirm the five KPIs reflect only the signed-in employee’s real data.
3. Open Travel Budget, select a row, and verify the right rail contains only the selected employee-owned request.
4. Create a budget request for an eligible own assignment; verify a foreign assignment ID is rejected by the existing endpoint.
5. Open Monthly Claims, submit when real eligible GPS trips exist, then add Hotel, Toll, Taxi, Meals, and Other expenses as appropriate.
6. Attach a valid receipt to an included trip. Confirm an unsupported or spoofed file is rejected, and a receipt from another trip/session is rejected.
7. Verify Odometer Evidence only accepts an included line belonging to the signed-in employee’s claim.
8. Sign in as the manager and verify the existing review workspace still receives the expense/proof reference without employee edit controls.
