# Performance Settings General UI Rebuild

Date: 2026-09-29

## Outcome

Performance > Settings > General now uses a dedicated enterprise workspace instead of the previous pair of plain lists. The route, permissions, performance-band data source, modal fields, validation rules, audit behavior, and save endpoint remain unchanged.

## What changed

- Added a page-specific General hero with the requested breadcrumb, title, description, and token-based decorative panel.
- Added four compact summaries calculated from the live `bands` bootstrap payload:
  - total labels;
  - active labels and active percentage;
  - four supported model components;
  - configured/readiness state.
- Rebuilt Performance Labels as a semantic table-like list with label descriptions, score ranges, active/inactive status, edit controls, and the requested green/blue/purple/amber/red visual mapping.
- Rebuilt Simplified Performance Model as four compact informational rows for Employee, Manager, Workbench, and Periodic Review Engine.
- Kept the existing grouped local settings navigation and made General the active System & Access item.
- Removed the duplicated legacy General title block on this route; the new hero is now the single page heading.
- Restored vertical scrolling in the shared Performance Settings workspace. A later high-specificity rule had overridden the intended scroll container with `overflow: hidden`, which could clip General and other settings content.
- Limited horizontal scrolling to the label table wrapper on narrower desktop/tablet widths and switched the table to stacked rows on mobile.

## Preserved behavior

- `data-pv-band` continues to open the existing Add/Edit modal.
- The modal still exposes label, order, minimum, maximum, and active status.
- Saves still use `POST /hrms/admin/performance/bands/save` through the existing request helper.
- Server authorization still uses `PerformancePermissionService::canManageBands()`.
- Existing server validation still enforces required names, numeric 0-100 ranges, minimum <= maximum, and non-overlapping active ranges.
- Band writes remain brand-scoped and audited.

## Scope

No controller, model, route, database schema, or API contract was changed. The implementation is restricted to the shared Performance settings runtime, its scoped stylesheet, verification coverage, and documentation.

