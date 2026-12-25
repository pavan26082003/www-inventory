# Field Operations — Full QA Report

**Date:** 2026-09-22  
**QA run ID:** `FIELDOPS_QA_20260922_051923` (latest green model harness)  
**Environment:** AMPPS local (`MySQL:open`, `HTTP:open`), PHP 8.2.31 CLI, brand_id=`1`  
**Scope:** Audit → test → minimal defect fix → regression → report  
**Not in scope:** New product features, page redesigns, broad refactors

---

## Executive summary

| Area | Verdict |
| --- | --- |
| Manager navigation / modes | **PASS** (static + prior suites) |
| Employee navigation / My Field Work layout | **PASS** (static) |
| Permissions / page-route separation | **PASS WITH FIX** |
| Field team eligibility | **PASS** (model) |
| Create assignment + scoping | **PASS** (model) |
| Employee self-create + source flag | **PASS WITH FIX** |
| Start / stop ownership & invalid transitions | **PASS** (model) |
| Travel Budget request → approve | **PASS** (model + MVP suites) |
| Monthly claims domain contracts | **PASS** (static + workspace API shape) |
| Live Tracking GPS UI / browser maps | **NOT TESTED** (no authenticated browser session) |
| Proof upload / Check-in UX | **NOT TESTED** / **BLOCKED** (see below) |
| Manager review UI / Attendance UI | **NOT TESTED** (browser) |
| Responsive visual QA | **NOT TESTED** (browser) |

**Bottom line:** Backend authorization, assignment ownership, eligibility, Travel Budget, and employee self-create source persistence are verified at model/API-contract level. Browser end-to-end (maps, GPS, proof files, drawers) remains manual.

---

## Architecture map (audited)

| UI | Route / API | Controller | Model / service | State |
| --- | --- | --- | --- | --- |
| Manager Overview | `page/field-operations-overview` | `overview()` → `renderWorkspacePage(..., overview)` | `getPageData` | Mode `overview` |
| Field Work | `page/field-operations-field-work` | `field_work()` | same | Mode `fieldwork` |
| Live Tracking | `page/field-operations-live-tracking` | `live_tracking()` | same + route/location APIs | Mode `live` |
| Travel & Claims | `page/field-operations-travel-claims` | `travel_claims()` | FO model + `HRMSFieldTravelBudgetModel` | Mode `travelbudget` |
| Settings | `page/field-operations-settings` | `settings()` | profiles / work types / policies | Mode `configs` |
| My Field Work | `page/field-operations-my-work` | `my_work()` | scoped `my_assignments` | Mode `mywork` → `field-operations-self.php` |
| My Travel & Claims | `page/field-operations-my-claims` | `my_claims()` | budget + monthly claim APIs | Mode `myclaims` |
| Start Work | `POST .../start-work` | `start_work` + `guardAssignmentAction(start)` | `employeeStartWork` | Ready / recover |
| Link tracking | `POST .../tracking/link-secure` | `link_tracking_secure` | session ownership + link | `tracking_active` |
| Complete | `POST .../end-work` | `end_work` | `employeeEndWork` + policy | submitted / review |
| Travel Budget | `travel-budget/*` | preview/submit/review | `HRMSFieldTravelBudgetModel` | submitted → approved → allocated |
| Monthly claim | `travel-claims/*` | workspace/submit/review/expense/odometer | monthly claim tables | draft → submitted → review → approved / finance handoff |

**Nav:** `app/Views/Hrms/index.php` — `foShowEmployeeSelfNav` vs `foShowManagerNav`; Settings link requires `field_operations.manage`.

---

## Defects found and fixed

### 1. Manager/Settings pages reachable via `guardView` only (security)

- **Symptom:** Any Field Operations opener (including field-agent-only) could load Overview / Field Work / Live Tracking / Travel & Claims / Settings HTML via direct page routes. Nav hid links; authorization did not.
- **Root cause:** `renderWorkspacePage()` always called `guardView()`.
- **Fix:** Mode-aware guards:
  - `guardSettings()` for `configs`
  - `guardManagerWorkspace()` for manager modes (manage / managed-work / review / `field_operations.view`)
  - `guardView()` for employee self modes
- **Files:** `API/V1/HRMS/HRMSFieldOperationsApiController.php`
- **Classification:** **PASS WITH FIX**

### 2. Self-created assignments did not persist `assignment_source` / `approval_policy`

- **Symptom:** `saveEmployeeSelfAssignment()` set `employee_self` + `auto` on input, but `saveAssignment()` never wrote those columns (DB defaulted source to `manager`).
- **Root cause:** Missing optional column mapping in `saveAssignment`.
- **Fix:** Persist `assignment_source` and `approval_policy` when columns exist.
- **Files:** `app/Models/HRMS/HRMSFieldOperationsModel.php`
- **Classification:** **PASS WITH FIX** (verified `SELF_CREATE_SOURCE_PERSISTED`)

### No schema migrations

None. Existing columns only.

---

## Workflow results (A–Y)

| Phase | Result | Evidence |
| --- | --- | --- |
| A Routing / nav | **PASS** | Workspace + employee + settings + overview-map static suites |
| B Permissions | **PASS WITH FIX** | New page guards + model scoping (no foreign queue) |
| C Field team eligibility | **PASS** | Active/inactive profile toggles `isFieldWorkEnabled` |
| D Manager create FW | **PASS** | `CREATE_MANAGER_ASSIGNMENT` + location/owner persist |
| E Self-create | **PASS WITH FIX** | Self create + `employee_self` source |
| F My Field Work UI | **PASS** (static) | Map \| Assignments \| Detail; no Next Actions |
| G Start Travel | **PASS WITH LIMIT** | Product action is **Start Work** → tracking link; no separate Start Travel API |
| H Live Tracking | **NOT TESTED** | Needs live GPS + browser; route/map static guards exist |
| I Check-in | **BLOCKED** | No dedicated Check-in API; geofence/`destination_reached` is evidence-based |
| J Start / perform work | **PASS** (model) | Owner start OK; wrong user / completed rejected |
| K Proof | **NOT TESTED** | Endpoints exist; no file upload in this harness |
| L Complete work | **PASS** (partial) | End rejected when not active; full complete+session stop needs tracking runtime |
| M Manager review | **NOT TESTED** | Review endpoint exists; UI browser needed |
| N Attendance boundary | **PASS** (static) | Documented independent; start/end do not mutate Attendance |
| O Travel Budget | **PASS** | Submit, duplicate block, approve (full QA + MVP 14/14) |
| P Monthly trip accumulation | **PASS** (contract) | Travel claims static suite; live multi-trip browser still needed |
| Q Odometer | **PASS** (contract) | Static `ODOMETER_EVIDENCE` |
| R Expenses | **PASS** (contract) | Static expense adjustment markers |
| S Monthly claim submit | **PASS** (contract) | Duplicate guard present; full submit left for manual |
| T Manager claim review | **PASS** (contract) | Static review/adjust markers |
| U Finance boundary | **PASS** | No HRMS ledger; Finance handoff messaging retained |
| V Settings | **PASS** | Card hub static 16/16; server `guardSettings` added |
| W Responsive | **NOT TESTED** | Manual checklist covers breakpoints |
| X Data integrity | **PASS** (partial) | Brand/employee scoping + ownership tests; orphan GPS not exercised |
| Y Regression | **PASS** | All listed suites green after fixes |

---

## Regression results

| Suite | Result |
| --- | --- |
| `field_operations_workspace_static_verify.php` | 15/15 |
| `field_operations_employee_self_service_static_verify.php` | 36/36 |
| `field_operations_settings/run_static_verify.php` | 16/16 |
| `field_operations_travel_claims/run_static_verify.php` | 17/17 |
| `field_operations_routing_overview_map/run_static_verify.php` | 15/15 |
| `run_field_travel_budget_mvp_verify.php` | 14/14 |
| `run_field_travel_budget_ui_restructure_verify.php` | 12/12 |
| `field_operations_full_qa/run_verify.php` | 41/41 |
| PHP lint (controller + model) | OK |

---

## Changed files

| File | Change |
| --- | --- |
| `API/V1/HRMS/HRMSFieldOperationsApiController.php` | `guardManagerWorkspace`, `guardSettings`, mode-aware `renderWorkspacePage` |
| `app/Models/HRMS/HRMSFieldOperationsModel.php` | Persist `assignment_source` / `approval_policy` on save |
| `tests/hrms/field_operations_employee_self_service_static_verify.php` | Layout + guard regression asserts |
| `tests/hrms/field_operations_full_qa/run_verify.php` | **New** full QA harness (static + model; QA-tagged cleanup) |
| `docs/field_operations/FIELD_OPERATIONS_FULL_QA_REPORT.md` | This report |
| `docs/field_operations/FIELD_OPERATIONS_MANUAL_ACCEPTANCE_CHECKLIST.md` | Browser checklist |

---

## Test data / cleanup

- Harness tags titles/reasons with `FIELDOPS_QA_<timestamp>`.
- Cleanup deletes only matching QA assignments, budget requests, and policies; profiles only if created in that run.
- Re-run: `php tests/hrms/field_operations_full_qa/run_verify.php`

---

## Security results

| Check | Result |
| --- | --- |
| Employee cannot open Settings page (server) | Fixed via `guardSettings` |
| Employee cannot open manager workspaces (server) | Fixed via `guardManagerWorkspace` |
| Assignment detail / start / stop ownership | Existing `guardAssignmentAction` + model checks — PASS |
| Travel budget only own assignment | Model-enforced — PASS |
| Team budget dashboard requires manage/managed-work | Existing — PASS |
| Hidden nav ≠ authorization | Explicitly addressed for page routes |

---

## Runtime limitations (honest)

1. No authenticated browser session in this pass → maps, drawers, responsive layout, proof file MIME, live GPS freshness **NOT TESTED**.
2. **Check-in** is not a distinct employee API; destination reach is derived from GPS/geofence evidence.
3. **Start Travel** in product language maps to **Start Work + secure tracking link** in code.
4. Full Complete → Manager Review → Approve chain with real tracking points needs device GPS or injected tracking fixtures (not added beyond ownership/status tests).
5. Monthly claim **submit 409** verified in code/static suites; this harness did not leave a permanent monthly claim row.

---

## Manual tests still required

See `FIELD_OPERATIONS_MANUAL_ACCEPTANCE_CHECKLIST.md`.
