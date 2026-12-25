# Field Operations workspace rework

## Scope and outcome

The active Field Operations module had one large, overloaded page and several
registered workspace routes whose controller methods did not exist. The module
now exposes the approved primary navigation while preserving the existing
assignment, tracking, proof, review, attendance-boundary, and travel-request
implementation.

Primary workspaces:

1. Overview
2. Field Work
3. Live Tracking
4. Travel & Claims

Settings is retained as a secondary, manage-permission navigation item.

## Confirmed repair

The following registered routes previously targeted missing controller methods:

- `field-operations-overview`
- `field-operations-reviews`
- `field-operations-records`
- `field-operations-settings`
- `field-operations-my-work`

The controller now implements each compatibility page and the three new
primary-workspace routes. All use the same server-authorized page-data contract
and existing `HRMSFieldOperationsModel`/tracking boundaries.

The legacy `#field-operations` bookmark is rewritten to
`#field-operations-overview`.

## UI and workflow changes

- Replaced the single sidebar item with a Field Operations group containing the
  four primary workspaces; Settings remains secondary and is visible only to
  manage-permission users.
- Added an in-workspace primary navigation bar with the same four destinations.
- Made the existing page mode-aware so each route opens directly to its
  relevant existing workflow: Overview, assignment/self-service Field Work,
  Live Tracking, Travel & Claims, Settings, reviews, history, or My Field Work.
- Added an Overview summary using real active-assignment and review-queue data,
  with working deep links to Field Work, Live Tracking, and Travel & Claims.
- Renamed the existing Travel Budget UI entry to **Travel & Claims**. It still
  uses the existing evidence and reimbursement-request model; it does not
  falsely claim to provide an accounting ledger or Finance payment feature.

## Active implementation audited

| Concern | Active owner |
| --- | --- |
| Page/API bridge | `API/V1/HRMS/HRMSFieldOperationsApiController.php` |
| Field assignments, evidence, field profiles, access scope | `app/Models/HRMS/HRMSFieldOperationsModel.php` |
| Travel policies and reimbursement requests | `app/Models/HRMS/HRMSFieldTravelBudgetModel.php` |
| Field Operations UI | `app/Views/Hrms/pages/field-operations.php` and workspace wrappers |
| Shell navigation and routing | `app/Views/Hrms/index.php`, `HRMS_Assets/js/hrms.js`, `app/Config/HRMS_Routes.php` |
| Reusable secure tracking engine | `API/V1/Tracking/*` |

Attendance remains independent; Tracking only exposes authorized HRMS field
assignment sessions; Finance/payment is not duplicated in this module.

## Database changes

No database schema or product data changes were introduced by this rework.
The existing travel-budget model's schema support and existing tables were
reused. No migration was added or executed.

## Verification

- PHP lint passed for every changed PHP source and wrapper view.
- JavaScript syntax check passed for `HRMS_Assets/js/hrms.js`.
- `php spark routes` confirmed all four primary routes and Settings resolve to
  declared controller methods.
- `tests/hrms/field_operations_workspace_static_verify.php` confirms route
  methods, shell navigation, legacy redirect, mode-aware panel behaviour, and
  Attendance/Finance boundaries without requiring a database.
- Existing Tracking PHP 7.4 compatibility scan passed.

### Runtime limitations

At validation time, local `http://localhost` and the configured HRMS MySQL
service were unavailable. Therefore the authenticated Tracking chain and the
database-backed travel workflow suite could not run. Browser visual acceptance
also could not run because no browser was connected to this session. These are
environment limitations, not claimed passes.

Exact PHP 7.4.33 execution remains not run; the local CLI is PHP 8.2.31. The
new code uses PHP 7.4-compatible syntax.

## Changed files

- `API/V1/HRMS/HRMSFieldOperationsApiController.php`
- `app/Config/HRMS_Routes.php`
- `app/Views/Hrms/index.php`
- `app/Views/Hrms/pages/field-operations.php`
- `app/Views/Hrms/pages/field-operations-field-work.php` (new)
- `app/Views/Hrms/pages/field-operations-live-tracking.php` (new)
- `app/Views/Hrms/pages/field-operations-travel-claims.php` (new)
- `HRMS_Assets/js/hrms.js`
- `tests/hrms/field_operations_workspace_static_verify.php` (new)
- `docs/field_operations/FIELD_OPERATIONS_REWORK_REPORT.md` (new)
