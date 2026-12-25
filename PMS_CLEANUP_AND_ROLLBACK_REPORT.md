# PMS Cleanup and Safe Rollback Report

Date: 2026-09-07  
Scope: Project Management module only  
Database changes: None

## Executive result

The unwanted Planning Lean Phase 1 was rolled back without changing database state. Three unreachable Lean views and two independently verified legacy/orphaned files were removed. The existing Planning Dashboard, role-aware landing behavior, Teams membership and workload/capacity, Messages, identity sync, permissions, and the established project/work/collaboration pages remain in place.

Before deletion, 64 scoped files (3,292,418 bytes) were copied to a timestamped recovery backup and hashed. After cleanup, the same scope contains 59 files (3,215,835 bytes). The five-file difference exactly matches the approved dead-file set.

Recovery backup: `writable/backup/pms-safe-rollback-20260907-105113/`  
Pre-cleanup inventory: `writable/backup/pms-safe-rollback-20260907-105113/PMS_FILE_INVENTORY_BEFORE.csv`  
Post-cleanup inventory: `docs/pms/PMS_FILE_INVENTORY_AFTER_CLEANUP.csv`

## A. Planning rollback

### Restored files

| File | Restoration |
|---|---|
| `app/Controllers/ProjectManagement/ProjectManagementBaseController.php` | Restored the single Planning navigation group with Overview, Calendar, Timeline, and Milestones; restored the role-aware landing helper used by `ProjectManagementController::index()` and `admin()`. Managers/planning-capable users land on the Planning dashboard, while contributors with work access land on My Work. |
| `app/Models/ProjectManagement/ProjectManagementModel.php` | Restored the additive Planning Dashboard payload fields `summary.decisions_required` and `planning_window`. This was a preservation repair discovered by the existing regression test, not a new Lean feature. No schema or stored data changed. |

The base controller had been overwritten with a version that did not define `getProjectManagementLandingPage()`, although both live entry methods called it. That mismatch would cause a runtime fatal. The restored helper and navigation are the immediate pre-Lean baseline.

### Lean files deleted

- `app/Views/ProjectManagement/pages/planning.php`
- `app/Views/ProjectManagement/pages/dependencies.php`
- `app/Views/ProjectManagement/pages/work-allocation.php`

These files were introduced by the unwanted pass. None was present in the page map, route table, controller rendering paths, asset loader, or external UI navigation. Their only links were among the three unreachable files.

### Preservation evidence

- The existing refined dashboard remains at `app/Views/ProjectManagement/pages/dashboard.php` and still uses the established `dashboard/data` API.
- The Planning Dashboard regression suite initially exposed two missing model payload fields; after the preservation repair it passed 10/10.
- The role-selection helper was executed directly: administrator resolved to `dashboard`; contributor resolved to `my-project-work`.
- Read-only live-data calls passed for Dashboard, Projects, Work, Teams, Team Members, Team Workload, Messages, Meetings, Timesheets, Documents, Reports, Settings, Roles & Permissions, Calendar, Timeline, and Milestones.
- No database command, migration, patch, seed, or write-oriented module method was run.

## B. Deleted dead files

| File | Classification | Why dead | Evidence | Replacement (if any) |
|---|---|---|---|---|
| `app/Views/ProjectManagement/pages/planning.php` | D — Orphaned | Unwanted standalone Lean page with no application entry point. | No route, page-map entry, controller render, asset-loader reference, or live reference outside the deleted Lean set. | Existing `pages/dashboard.php` Planning Overview plus Calendar, Timeline, and Milestones. |
| `app/Views/ProjectManagement/pages/dependencies.php` | D — Orphaned | Unwanted Lean page reachable only from the other orphaned Lean files. | Zero live references after deletion and absent from the dynamic page allowlist. | Existing work-item relationship/dependency runtime and established work views. |
| `app/Views/ProjectManagement/pages/work-allocation.php` | D — Orphaned | Unwanted Lean page reachable only from the other orphaned Lean files. | Zero live references after deletion and absent from the dynamic page allowlist. | Existing Teams Members and Team Workload/Capacity UI in `pages/teams.php`. |
| `API/V1/ProjectManagement/ProjectManagementProfileApiController.php` | C — Legacy/superseded | Unrouted older profile/company controller. | Class had no consumer and none of its five public methods had a route. Settings uses the shared-profile/company methods on `ProjectManagementApiController`. | Active settings routes and shared identity methods in `ProjectManagementApiController`. |
| `API/V1/ProjectManagement/pages/calendar.php` | C — Legacy/superseded | Old view incorrectly retained below the API controller tree. | No route/include/reference; active dynamic view is `app/Views/ProjectManagement/pages/calendar.php`. | `app/Views/ProjectManagement/pages/calendar.php`. |

Post-deletion searches for the removed class name, removed view paths, removed page slugs, `data-pm-page` values, and `loadPage()` calls returned zero live references outside the recovery backup and this report.

## C. Files reviewed but retained

### A — Active

- All remaining routed page and API controllers were retained. Every configured target resolves to an existing controller method.
- All remaining domain models were retained because they are referenced by active controllers/services or are active parent/runtime models.
- `app/Commands/ProjectManagement/DispatchMessagingDue.php` was retained because CodeIgniter command discovery exposes `pms:messages-dispatch-due`.
- `ProjectManagementAssets/css/project-management.css` and `ProjectManagementAssets/js/project-management.js` were retained because the shell loads them through the active asset controller.
- `Databases/Patches/PMS_Messaging_Runtime_Remediation.sql` was retained as an applied historical/runtime remediation patch; it is not an accidental duplicate.
- The Teams capacity schema/runtime was retained because active routes, model methods, and the Teams UI consume it.

### E — Uncertain / intentional compatibility guards

| File | Why retained |
|---|---|
| `app/Models/ProjectManagement/ProjectManagementAccessModel.php` | A deprecated compatibility shell that deliberately fails accidental standalone-auth use clearly. Its comments explicitly require temporary retention. |
| `app/Views/ProjectManagement/auth.php` | A retired, non-interactive authentication fallback retained as a guard against accidental legacy rendering. Deleting it was not high-confidence safe. |

No duplicate `*Model.php` implementations exist in `app/Services/ProjectManagement/`. No other high-confidence B, C, or D candidate remained after the five deletions.

## D. Route audit

Machine-readable matrix: `docs/pms/PMS_ROUTE_CONTROLLER_METHOD_MATRIX.csv`

| Result | Before cleanup | After cleanup |
|---|---:|---:|
| Routes checked | 338 | 338 |
| Broken controller targets | 0 | 0 |
| Broken method targets | 0 | 0 |
| Normalized duplicate groups | 1 | 1 |

The sole normalized duplicate is the intentional pair `GET project-management` and `GET project-management/`; both point to `ProjectManagementController::index`. No conflicting target or verb was found.

## E. Validation

### PHP

- Linted all 56 remaining scoped PMS PHP files: 0 syntax errors.
- CLI used for lint: PHP 8.2.31.
- PHP-code-only compatibility scan across those 56 files checked nullsafe access, attributes, match expressions, enums/readonly classes, PHP 8-only scalar types/functions, union/intersection signatures, and constructor property promotion: 0 PHP 7.4 incompatibility hits.
- Existing source conventions continue to target PHP 7.4.33. A PHP 7.4 binary was not installed, so an actual PHP 7.4 interpreter run was not possible.

### JavaScript and CSS

- `node --check ProjectManagementAssets/js/project-management.js`: passed.
- Parsed 18 non-PHP inline scripts with the JavaScript engine: 0 errors.
- Three server-interpolated inline scripts were not directly JavaScript-parsed because their source contains PHP; their containing PHP views passed PHP lint.
- Confirmed both global PMS assets are loaded by the shell and served by the active asset route/controller. No CSS file was removed based on selector-only analysis.

### Regression and live-data smoke checks actually executed

- `tests/pms/planning/run_planning_dashboard_refinement.php`: 10 passed, 0 failed.
- Administrator live read payloads: Dashboard, Projects, Work, Teams, Team Members, Team Workload/Capacity, Messages, Meetings, Timesheets, Documents, Reports, Settings, Roles & Permissions, Calendar, Timeline, and Milestones all passed.
- Normal-user context live read payloads: Dashboard, My Work, Teams, and Messages all passed.
- Landing behavior execution: administrator -> Planning dashboard; contributor -> My Work.
- CodeIgniter command discovery confirmed the active scheduled Messages command.

These smoke checks exercised application models against the configured live PMS database but did not perform writes. Authenticated browser/UI interaction was not executed, so visual interaction and HTTP session behavior are not marked as passed. The Messages remediation suite was not rerun because it exercises write paths; this cleanup was constrained to make no database changes.

## F. Remaining technical debt

- Decide during a future compatibility-removal window whether the retained standalone-auth guard model/view can be removed; they remain intentionally because current evidence is insufficient for high-confidence deletion.
- Add a PHP 7.4.33 executable to CI if interpreter-level compatibility proof is required rather than static compatibility checks.
- Add non-mutating authenticated HTTP smoke fixtures for both administrator and normal-user roles; current automated coverage here is model-level plus route/method resolution.

## Changed file summary

### Deleted

- `API/V1/ProjectManagement/pages/calendar.php`
- `API/V1/ProjectManagement/ProjectManagementProfileApiController.php`
- `app/Views/ProjectManagement/pages/dependencies.php`
- `app/Views/ProjectManagement/pages/planning.php`
- `app/Views/ProjectManagement/pages/work-allocation.php`

### Modified

- `app/Controllers/ProjectManagement/ProjectManagementBaseController.php`
- `app/Models/ProjectManagement/ProjectManagementModel.php`

### Added audit artifacts

- `PMS_CLEANUP_AND_ROLLBACK_REPORT.md`
- `docs/pms/PMS_FILE_INVENTORY_AFTER_CLEANUP.csv`
- `docs/pms/PMS_ROUTE_CONTROLLER_METHOD_MATRIX.csv`
