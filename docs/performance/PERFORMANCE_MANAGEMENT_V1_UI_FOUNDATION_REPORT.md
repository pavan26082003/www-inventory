# Performance Management V1 UI Foundation

## Scope and isolation

This phase adds a mock-data, local-interaction Performance workspace. It does not read or write a Performance/Appraisals API, service, model, or database table. The legacy Appraisals module remains present and independent.

## Implemented workspace

- Role-aware Overview for Employee, Manager, and HR/Admin.
- Goals & Objectives with My Objectives, Team Objectives, Assign Objectives, History, objective detail drawer, and local progress updates.
- Team Performance with Team Overview, Needs Attention, Reviews Due, and an employee Performance Profile covering Overview, Objectives, Check-ins, Reviews, and Development.
- Performance Reviews with role-aware queues, review context, comments, ratings, and employment-stage-specific recommendations.
- Outcomes with Pending, Approved, Completed and local HR decisions.
- Settings limited to Metrics, Scorecards, and Rules.
- One top-level Performance sidebar entry; module pages use internal navigation.

All mutation-like actions explicitly update mock browser state only and disclose that no server save occurred.

## Routes for testing

- `#performance`
- `#performance-objectives`
- `#performance-team`
- `#performance-reviews`
- `#performance-outcomes`
- `#performance-settings`

The role preview in the page header switches between Employee, Manager, and HR/Admin states.

## Validation

- PHP lint: controller, view, shared shell, and route configuration passed.
- Final inline JavaScript syntax compilation passed.
- CodeIgniter route discovery confirmed all eight Performance partial routes.
- Focused static suite validates isolation, role states, screens, interactions, responsive rules, and absence of live API calls.

Authenticated visual browser acceptance was not available in this implementation pass. The route list above is the handoff for desktop, tablet, mobile, light, and dark review.

## Backend integration remaining

- Introduce dedicated Performance permissions and replace the temporary role preview.
- Define persisted objectives, comments, progress history, verification and check-ins.
- Add review cycles, assignments, stage-aware recommendations and immutable review history.
- Add HR outcome decision records without automatic Employee/Payroll execution.
- Replace local mutations with dedicated, brand-scoped Performance APIs using optimistic validation and audit events.
- Map real direct reports and employment stages from Employee Master through approved read contracts.

No database change was made in this UI phase.

## Files

Created:

- `app/Controllers/HRMS/Performance/PerformanceController.php`
- `app/Views/Hrms/pages/performance/index.php`
- `tests/hrms/performance_ui_foundation_static_verify.php`
- `docs/performance/PERFORMANCE_MANAGEMENT_V1_UI_FOUNDATION_REPORT.md`

Modified shared registration files:

- `app/Config/HRMS_Routes.php` — added only new Performance page routes.
- `app/Views/Hrms/index.php` — added one top-level Performance navigation item.
- `HRMS_Assets/js/hrms.js` — registered the new Performance shell routes.

Existing Appraisals controllers, models, services, views, database files, and route definitions touched: **none**.

## Assumptions

- Any authenticated HRMS user may open the prototype while it is under UX review; the temporary in-page role selector controls only mock visibility.
- The shared HRMS shell supplies Outfit typography, theme tokens, Lucide, light/dark state, and the authenticated partial-page loader.
- Current Achievement represents objective progress only until a formal review is finalized.
