# Field Operations — Live Tracking Rebuild Report

## Scope

Only the Field Operations **Live Tracking** workspace was rebuilt. Operational Overview, Field Work, Travel & Claims, Settings, tracking APIs, tracking session authorization, database schema, Attendance, and Finance were not changed.

## Replaced UI

The former two-card Live Tracking section (map plus an active-session list) is now an inert legacy panel. The visible workspace is a map-first operational surface containing:

- a compact KPI row for authorized field team count, active field-work sessions, active/recent tracking signal, reported paused sessions, and stale/unavailable locations;
- a dominant real-session map on the left;
- a desktop-side Live Activity / Alerts panel on the right;
- a team-member filter and safe manual refresh control; and
- a compact marker/activity detail drawer with only existing assignment, route, and navigation actions.

The map receives only active-session GPS markers. It does not create source-to-destination lines. The route action draws a route only when the existing route-summary endpoint returns at least two actual GPS points; otherwise the drawer explicitly says that the route is unavailable.

## Existing data/actions reused

| Existing source/action | New component |
| --- | --- |
| `trackingLive` (`API/V1/Tracking/map.php?action=live`) | map markers, activity, alerts, tracking KPI values |
| `fieldTeam` endpoint | authorized field-team KPI and offline/location-unavailable context |
| existing tracking freshness (`live`, `weak_signal`, `unreachable`) | status labels and alert classification |
| existing `routeSummary` endpoint | actual-GPS-only route view in the map/detail context |
| existing assignment detail and navigation actions | detail drawer actions |

No tracking API URL, request parameter, authorization decision, session relationship, or backend state transition was changed.

## Intentional backend limitations

The current tracking session contract has no distinct **travelling** or **on-break** state. The UI therefore labels the supported measures as **Tracking Active** and **Paused** rather than inventing travel/break status. It also has no separate live event-log feed, so activity is restricted to real current-session status, work context, and last-reported time.

## Validation

- `php -l app/Views/Hrms/pages/field-operations.php` — pass.
- Extracted inline JavaScript checked with `node --check` — pass.
- `php tests/hrms/field_operations_workspace_static_verify.php` — 15 pass, 0 fail (including Overview, Field Work, and Live Tracking routes).
- `php tests/hrms/hrms_tracking_php74_scan.php` — pass.
- Existing Live Tracking controller route and endpoint references were inspected; no API/controller file changed.

The installed CLI is PHP 8.2.31. The changed PHP syntax is PHP 7.4-compatible, but an executable PHP 7.4.33 runtime and an authenticated browser session were not available for exact runtime/browser acceptance testing.

## Stabilization pass

- Removed the hidden `legacy-live` map/list markup and its obsolete route/list renderer. The final page contains exactly one `id="fieldopsLiveMap"` element and one `data-fieldops-live-map` attribute.
- Removed unreachable code after `renderLiveSessions()` and removed the unused legacy `renderRouteSummaryPanel()` path.
- Live refresh now sends only `source_module=hrms`; it no longer sends browser-supplied `main_user_id` or `brand_id` hints. The tracking endpoint continues to derive its actor from the server session, filters by that actor's brand, manager scope, HRMS field-assignment reference type, and enabled field-profile scope.
- Map initialization now starts from an existing mapped Field Work destination when one is present. With no mapped work destination, it uses the existing generic national fallback rather than a Hyderabad production centre; marker rendering subsequently fits the map to real session locations.
- Actual-route rendering now validates GPS points once, renders only when two valid points exist, and otherwise reports Route unavailable. The Live Tracking page does not call planned-route drawing.
- The Live Activity feed remains explicitly limited to current tracking-session updates because the live-session payload has no separate chronological event-log stream for travel, check-in, proof, or completion events.
