# Field Operations Routing and Overview Map Correction

Date: 2026-09-22

## Settings route root cause

The browser router, route registration, and controller were already correct:

- `#field-operations-settings` resolves to the `field-operations-settings` partial.
- The controller calls `settings()` and supplies `field_operations_page_mode = 'configs'`.

The Settings wrapper then overwrote that valid value with `'settings'`. The shared `field-operations.php` view only recognizes `configs`, so it normalized the unknown value to `overview`. This produced the observed mismatch: the sidebar correctly highlighted Settings while the loaded partial rendered Operational Overview.

The wrapper now uses `configs`, matching the controller and shared-view mode contract. No router alias, API contract, or cache workaround was added.

## Overview map correction

- The Overview map initializes when the Overview workspace activates, before the field-team request resolves.
- Markers are removed on every refresh before processing the current authorized locations.
- When no authorized marker exists, the Leaflet base map remains visible and usable with the overlay: “No active field locations for the selected date.”
- Marker locations fit the map when present. Otherwise the center preference is assignment destination, then any existing supplied company/branch context location, then the neutral application fallback.
- No synthetic marker, route, tracking request, authorization change, or schema change was introduced.

## Validation

- PHP lint: `field-operations-settings.php`, `field-operations.php`, and the new static test — pass.
- Inline JavaScript syntax — pass.
- Routing/map static suite — 15/15 pass.
- Field Operations workspace suite — 15/15 pass.
- Settings suite — 16/16 pass.
- Travel & Claims suite — 17/17 pass.
- PHP 7.4 compatibility scan — 337 files scanned, 0 issues.
- Routes verified: Overview, Field Work, Live Tracking, Travel & Claims, and Settings.

## Runtime limitation

No in-app browser session is available in this environment, so authenticated navigation and zero-marker rendering were not executed in-browser. The code path and route/partial contracts are statically covered; browser acceptance should verify Settings, back/forward navigation, zero locations, and real markers after deployment.

Database changes: none.
