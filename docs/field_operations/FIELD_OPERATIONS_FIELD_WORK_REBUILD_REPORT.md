# Field Operations Field Work Rebuild

## Scope

Only the `fieldwork` presentation mode in
`app/Views/Hrms/pages/field-operations.php` was rebuilt. Overview, Live
Tracking, Travel & Claims, Settings, tracking APIs, permissions, attendance,
Finance integration, and database schema were not changed.

## Existing source/action to split-workspace mapping

| Existing functionality | Field Work workspace use |
| --- | --- |
| Active scoped assignment payload | Upcoming, Active, Needs Review, and All list items |
| Existing scoped history payload | Completed and historical items in the same work list |
| Existing assignment ID/detail API | Persistent selected-work detail panel |
| Existing filters and lookup data | Search, date, employee, status, and work-type controls |
| Existing assignment states | All, Upcoming, Active, Completed, Needs Review status tabs |
| Existing route summary endpoint | Tracking timeline, route availability, authenticated proof summary |
| Existing tracking start/end logic | Contextual Start and Complete actions for an eligible employee-owned assignment |
| Existing review drawer/action | Contextual Review action for reviewable work |
| Existing map and navigation actions | View on Map, Navigate, and destination-map preview |
| Existing assignment day records | Schedule tab session history |
| Existing attendance boundary | Read-only Attendance relationship tab; no second attendance workflow |

## Replaced visible UI

The active Field Work route no longer renders the old full-width assignment
table as its primary UI. It now renders a 38/62 master-detail split workspace:

1. Compact header, operational filters, and real-status tabs.
2. Scrollable field-work list with current status, tracking state, schedule,
   employee, and site/customer context.
3. Persistent selected-work detail panel with Overview, Schedule, Location,
   Tracking, Proof, and Attendance tabs.

The existing legacy assignment table remains available only to the older
non-Field-Work compatibility panels; it is not the rendered Field Work route.

## Validation

- `php -l app/Views/Hrms/pages/field-operations.php` — pass
- Extracted inline JavaScript checked with `node --check` — pass
- `php tests/hrms/field_operations_workspace_static_verify.php` — 15 pass, 0 fail
- Field Work route confirmed with `php spark routes`

The work used the local PHP 8.2.31 CLI for linting; exact PHP 7.4.33 execution
and browser runtime acceptance testing were not available in this workspace.
