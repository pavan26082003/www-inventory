# Exit Management v2 Route Changes

## HRMS page routes

The existing active page route remains:

- `GET /hrms/admin/page/exit-dashboard`

The HRMS shell now recognizes these internal hashes/partials, all rendered by the active scoped Exit workspace:

- `#exit-overview`
- `#exit-my-exit`
- `#exit-manager-queue`
- `#exit-case-inbox`
- `#exit-offboarding-workbench`
- `#exit-department-clearances`
- `#exit-settlement-documents`
- `#exit-insights`
- `#exit-settings`
- `#exit-audit-log`
- `#exit-case-overview`
- `#exit-case-decision`
- `#exit-case-notice`
- `#exit-case-handover`
- `#exit-case-clearance`
- `#exit-case-settlement`
- `#exit-case-documents`
- `#exit-case-closure`
- `#exit-case-timeline`

The selected case ID is retained in session storage when moving between case-stage hashes. This follows the project's existing single-shell routing convention while providing full-page case workspaces rather than processing a case in a large drawer.

## Compatibility

- The legacy `talent-exit-management` shell hash maps to `exit-dashboard`.
- The legacy page URL redirects to the canonical Exit dashboard.
- No existing successful API URL or response shape was renamed.

## API routes

Twenty-one canonical Exit API routes were registered in `app/Config/HRMS_Routes.php`; see `API_ENDPOINTS.md` for the complete list.

## Route verification

Unauthenticated HTTP requests to the page, cases, lookups, audit, and checklist-settings URLs all resolved through the application and returned the expected 302 sign-in redirect rather than 404. `php spark routes` did not enumerate the application's modular HRMS route registrations in this local configuration, so HTTP dispatch and source registration were used as the route evidence.

Only Exit-specific entries were added to shared route/controller/shell maps.

