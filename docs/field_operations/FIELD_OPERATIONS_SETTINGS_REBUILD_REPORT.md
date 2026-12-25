# Field Operations Settings — Card Hub Rebuild

Date: 2026-09-22

## Scope

Only the Field Operations Settings route was changed. Overview, Field Work, Live Tracking, Travel & Claims, tracking APIs, Attendance, Finance, Employee Master, and database schema were not modified.

## Existing configuration audit and mapping

| Existing configuration | Settings card | Existing owner / workflow |
| --- | --- | --- |
| Brand-scoped field-agent profile, default radius, tracking/proof/geofence/review rules, enabled state | Field Team; Tracking Policy; Proof & Completion; Approvals | `HRMSFieldOperationsModel`, field-profile store/status endpoints, focused Field Team drawer |
| Brand-scoped work-type defaults: duration, radius, tracking/proof/geofence/review and status | Work Types; Tracking Policy; Proof & Completion; Approvals | `HRMSFieldOperationsModel::saveWorkType`, existing work-type store endpoint, focused Work Types drawer |
| Brand-scoped travel-policy formula and profile assignment | Travel & Claims | `HRMSFieldTravelBudgetModel`, existing policy and assignment endpoints, focused Travel Policy drawer |
| Existing work-review and monthly-claim review workflows | Approvals | Existing Field Work Reviews and Travel & Claims workflows; no parallel approval engine |
| Attendance remains its own policy/evidence workflow | Attendance Integration | Read-only boundary card; no Attendance mutation or new policy store |
| Existing HRMS role/permission assignment | Permissions | Read-only access-model card; configuration requires `field_operations.manage` |

## Implemented UI

- Replaced the active Settings landing view with the Option 2 responsive card hub.
- Added searchable cards for Field Team, Work Types, Tracking Policy, Travel & Claims, Proof & Completion, Approvals, Attendance Integration, and Permissions.
- Preserved real profile, work-type, and travel-policy forms in focused drawers rather than placing forms on the landing page.
- Added an enabled-field-team table inside the Field Team drawer, using existing Employee Master identity, department, manager, profile state, and current profile actions.
- Added supported edit controls to the existing Work Types drawer; the existing save endpoint already accepts the edited values and status.
- Added factual information drawers for policy areas that have no separate configuration model. These do not claim unsupported tracking, attendance, claim-cycle, expense-category, or permission settings.

## Permission behavior

The Settings route/link remains gated by the existing `can_configure_profiles` value. That value is true only for `field_operations.manage` or the existing wildcard. The controller and model continue to derive this server-side; client-side card visibility is not authorization.

## Database changes

None. No table, migration, or configuration store was added.

## Validation

- `php -l app/Views/Hrms/pages/field-operations.php` — pass
- `php -l tests/hrms/field_operations_settings/run_static_verify.php` — pass
- `node tests/hrms/field_operations_settings/check_inline_js.js` — pass
- `php tests/hrms/field_operations_settings/run_static_verify.php` — 16/16 pass
- `php tests/hrms/field_operations_workspace_static_verify.php` — 15/15 pass
- `php tests/hrms/field_operations_travel_claims/run_static_verify.php` — 17/17 pass
- `php tests/hrms/check_hrms_php74_compat.php` — 337 files scanned, 0 compatibility issues
- `php spark routes` confirms `GET hrms/admin/page/field-operations-settings`.

## Runtime limitation

No authenticated browser session or disposable Field Operations fixture was available in this environment. Static validation verifies route registration, source-level permission gating, syntax, and that the completed workspaces retain their mode guards. Browser acceptance testing should still be run with a user who has `field_operations.manage` and a non-manager user to confirm the server returns the expected restricted access response.
