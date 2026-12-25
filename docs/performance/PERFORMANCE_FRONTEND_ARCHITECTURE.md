# Performance frontend architecture migration

## Why this migration exists

The former `app/Views/Hrms/pages/performance/index.php` was a 435 KB mini-SPA. It owned module CSS, all route state, all page renderers, all action handlers, modals, drawers, settings builders, obsolete quarterly presentation, and detail-page rendering in one closure. A change to Appraisal Setup therefore shared runtime and presentation state with Team Performance, Workbench, and employee pages.

## Migration map

| Classification | Former responsibility | Current owner |
|---|---|---|
| Shared | request/CSRF, escaping, labels, icons, status tones, basic cards, modal shell, reusable workflow component styling | `performance-common.js`, `performance-common.css`, `workflow-components.css`, `partials/action_modal.php` |
| Overview | employee/manager summary, attention queue, manager actions | `overview.php`, `overview.js` |
| KRA/KPI | assignment wizard, KPI evidence/progress/verification | `kras_kpis.php`; transitional write runtime |
| Team Performance | scoped employee list, filters, status, detail navigation | `team_performance.php`, `team-performance.js` |
| Employee Performance | employee profile and KRA/appraisal history | `employee_performance.php`; transitional write runtime |
| Appraisals | launch queue, employee workflow, reviewer/verification queues | `appraisals.php`; transitional write runtime |
| Appraisal Detail | components, reviewer inputs, self/manager submission, HR verification history | `appraisal_detail.php`, `appraisal-detail.js` |
| Workbench | recommendation and decision queues | `workbench.php`, `workbench.js` |
| Workbench Detail | recommendation → decision → execution workflow | `workbench_detail.php`, `workbench-detail.js` |
| Settings | settings landing page and configuration workspaces | `settings/*`, `partials/settings_nav.php`; transitional write runtime |
| Legacy compatibility | old direct include aliases and historical backend endpoints | small `index.php` dispatcher; backend/database compatibility retained |

## Server route ownership

The controller exposes page-specific actions for Overview, KRAs/KPIs, Team Performance, Employee Performance, Appraisals, Appraisal Detail, Workbench, Workbench Detail, and Settings. Permission evaluation remains centralized in `renderWorkspace()`.

Settings has independent routes for Overview, Appraisal Setup, KRA/KPI Rules, Recommendation Rules, and General. Employee, appraisal, and Workbench detail routes accept stable path IDs while the existing query-string aliases remain compatible with the HRMS hash router.

## CSS ownership

The original ~66 KB inline stylesheet is now external and split into:

- `performance-common.css`
- `kras-kpis.css`
- `team-performance.css`
- `appraisals.css`
- `workbench.css`
- `settings.css`
- `detail-pages.css`

Obsolete quarterly and large-drawer presentation CSS was not migrated.

## Safe transition boundary

The high-risk write-heavy KRAs/KPIs, employee profile actions, Appraisals launch workflow, and Settings builders continue to use `performance-legacy-runtime.js` during the next extraction stages. It is loaded only for those routes. Overview, Team Performance, Workbench, Workbench Detail, and Appraisal Detail do not load it.

This boundary is intentional: removing it before individually porting and exercising evidence uploads, manager verification, appraisal launching, template publishing, and settings persistence would trade architectural cleanliness for workflow regressions.

## Invariants

- No PMS scoring, attendance, reviewer, Employee Master hierarchy, Workbench policy, API contract, or database schema was changed.
- Global HRMS sidebar/topbar remains unchanged.
- The old `index.php` contains no module CSS or JavaScript and exists only as a compatibility dispatcher.
- Main workspace navigation uses real HRMS routes instead of swapping `state.section`.
- Performance Period and quarterly presentation are not part of the extracted visible UI.
