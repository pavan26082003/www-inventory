# Field Operations Overview Rebuild

## Scope

Only the Field Operations **Overview** presentation in
`app/Views/Hrms/pages/field-operations.php` was rebuilt. The existing Field
Work, Live Tracking, Travel & Claims, Settings, review, history, tracking API,
routes, permissions, schemas, and persistence logic remain unchanged.

## Data and action mapping

| Existing source or action | New Overview component |
| --- | --- |
| `stats.today_assignments` | Today’s Work KPI |
| `stats.tracking_active` | Active KPI |
| `stats.completed_assignments` | Completed KPI |
| Active assignments, proof requirement/count, tracking freshness, review queue | Needs Attention KPI and exception list |
| Scoped assignment timestamps and status | Today’s Activity list; each row still opens the existing assignment detail flow |
| Existing `fieldTeam` endpoint | Field Team strip and Field Team Locations markers |
| Existing scoped field-team `tracking` snapshots | Compact map markers, site/work context, freshness, and state |
| Existing `travelBudgetDashboard` endpoint | Manager/team monthly distance, trip-request, claims, and pending-approval summary |
| Existing `travelBudgetMyRequests` endpoint | Employee-safe fallback for personal claim count/amount/status |
| Existing `data-fieldops-open="selfAssignment"` | Create Field Work action |
| Existing `reloadCurrentPage` action | Reload action |
| Existing Field Work, Live Tracking, and Travel & Claims routes | View Full Map, View All, Open Field Work, and Travel & Claims links |

## Replaced presentation

The former Overview’s two-card “Today’s Field Work / Needs Attention” layout
is now inactive legacy markup. The rendered Overview is a separate operational
dashboard with:

1. Compact operational header with date, reload, and create-field-work actions.
2. Five factual KPIs.
3. A map/activity split row.
4. A needs-attention/travel-summary split row.
5. A horizontally contained Field Team strip.

No synthetic values are inserted. A missing or unauthorized live, team, or
travel result renders an explicit unavailable/empty state instead.

## Verification

- `php -l app/Views/Hrms/pages/field-operations.php` — pass
- Extracted inline JavaScript checked with `node --check` — pass
- `php tests/hrms/field_operations_workspace_static_verify.php` — 15 pass, 0 fail
- `php spark routes` confirms the Overview, Field Work, Live Tracking, and
  Travel & Claims partial routes.
- `php tests/hrms/hrms_tracking_php74_scan.php` — pass

Runtime browser validation was not run here because no browser session was
available. The source remains PHP 7.4-compatible; the local CLI runtime used
for linting is PHP 8.2.31.
