# Performance UI Reference Reconciliation

## Scope

The Desktop `index.php` supplied on 28 September 2026 was used only as the pre-separation visual and interaction reference. The route-owned Performance architecture remains in place; the monolithic file was not restored into the application.

## Visual reconciliation

- Restored the shared workflow styles that were lost when the original stylesheet was divided by route: stepper states, appraisal review blocks, automatic/manual scoring cards, reviewer groups, and structured detail rows.
- Kept large legacy drawers and the retired quarterly presentation out of the shared workspace. Employee, appraisal, and Workbench details continue to use their dedicated routes.
- Restored the fuller Team Performance information hierarchy: five useful KPI cards, department/role context, official score, appraisal state, governed status, and the original four-filter workflow.
- Restored Workbench guidance and scope context, preserved the status queues, and surfaced both the governed Review action and the related Employee page.
- Added the Team toolbar stylesheet as an explicit Workbench dependency so its filters retain the approved spacing after asset separation.

## Frontend workflow coverage checked

- KRA assignment: full-page three-step flow.
- KPI workflow: create, update progress, attach note/link/file evidence, submit, verify/return, complete KRA, and history.
- Appraisals: launch, employee self-input, manager assessment, reviewer tasks, HR verification/calibration, finalize, and recommendation.
- Team Performance: filter, open employee detail, assign KRA, check-in/development actions, and recommendation.
- Workbench: inspect recommendation, record an authorized decision, and record execution separately.
- Settings: appraisal setup, KRA/KPI rules, recommendation rules, and general controls.

Performance Period administration remains intentionally absent from the current PMS UI, matching the approved timeframe-transition direction. The older objective progress/verification routes remain compatibility endpoints; the visible workflow uses the KRA/KPI endpoints.

## Files changed

- `app/Views/Hrms/pages/performance/partials/workspace.php`
- `HRMS_Assets/css/performance/workflow-components.css`
- `HRMS_Assets/js/performance/team-performance.js`
- `HRMS_Assets/js/performance/workbench.js`
- `docs/performance/PERFORMANCE_FRONTEND_ARCHITECTURE.md`
- `docs/performance/PERFORMANCE_REFERENCE_UI_RECONCILIATION.md`

## Validation

- PHP lint: workspace partial passed.
- Node syntax: shared, legacy, Team Performance, and Workbench runtimes passed.
- Frontend architecture suite: 29/29 passed.
- PMS V2 acceptance: 27/27 passed; database mutation fixtures were not requested.
- Bootstrap runtime smoke: 10/10 passed.
- Performance V1 acceptance: 5/5 passed; database mutation fixtures were not requested.
