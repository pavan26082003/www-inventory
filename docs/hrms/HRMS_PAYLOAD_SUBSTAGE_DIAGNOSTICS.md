# HRMS — Employee Directory payload sub-stages + Daily Attendance render diagnostics

Follow-up to the browser diagnostics drop. Live console proved Employee Directory
reaches `HRMSEmployeesApiController` and dies at `stage = payload:getEmployeeListPageData`
(HTTP 500), and that Daily Attendance shows `26 of 26` with an empty grid after a
`POST external-sync → 422`.

No database change. `HRMS_Assets/js/hrms.js` is **not** modified.

---

## 1. Employee Directory

### What `payload:getEmployeeListPageData` actually covered

The mark was set immediately before `loadPagePayload()`, so the single reported
stage spanned three separate things:

```
payload:getEmployeeListPageData
├── HRMSEmployeeModel::getEmployeeListPageData()   ← 11 distinct lookups
├── HRMSEmployeesApiController::enrichEmployeePayload()
└── HRMSEmployeesApiController::getEmployeeDirectoryPermissions()
```

The failure could have been in any of them. It is now split into 13 stages.

### New stages

Model (`getEmployeeListPageData`), in execution order:

| Stage | Method |
| --- | --- |
| `payload:employees` | `getEmployeesForList()` |
| `payload:branches` | `getBranchesForFilter()` |
| `payload:departments` | `getDepartmentsForFilter()` |
| `payload:designations` | `getDesignationsForFilter()` |
| `payload:roles` | `getRolesForFilter()` |
| `payload:branchesRaw` | `getBranchesRaw()` |
| `payload:departmentsRaw` | `getDepartmentsRaw()` |
| `payload:designationsRaw` | `getDesignationsRaw()` |
| `payload:rolesRaw` | `getRolesRaw()` |
| `payload:total` | `getTotalEmployees()` |
| `payload:summary` | `getEmployeeSummary()` |

Controller, after the model returns:

| Stage | Method |
| --- | --- |
| `payload:enrich` | `enrichEmployeePayload()` |
| `payload:permissions` | `getEmployeeDirectoryPermissions()` |

The model records its current step in a private `$payloadStage`. On failure the
controller calls `refineEmployeeStage()`, which replaces the coarse mark with the
model's step. The real exception still goes to `writable/logs` unchanged; only the
fixed stage vocabulary reaches the browser, and every new stage is whitelisted in
`Config\HRMS_Diagnostics::ALLOWED_STAGES`.

Note the `*ForFilter` methods delegate to their `*Raw` counterparts, so a broken
branch lookup surfaces as `payload:branches` (the filter step runs first) rather
than `payload:branchesRaw`.

### Static inspection of each candidate

Checked for the listed defect classes against the whole payload call tree
(`HRMSEmployeeModel`, `HRMSBaseModel`, `ERPBaseModel`, `HRMS_Database`,
`ERP_Database`, `HRMSEmployeesApiController`, `HRMSBaseController`):

| Check | Result |
| --- | --- |
| PHP 8-only functions (`str_contains`, `get_debug_type`, …) | None |
| PHP 8-only syntax (`match`, `?->`, promotion, enums, attributes) | None |
| `get_result()` / mysqlnd on the directory read path | One latent site fixed, see below |
| `GROUP BY` incompatibility | Ruled out — local already runs `ONLY_FULL_GROUP_BY` |
| Missing live columns / optional tables | Guarded via `hasColumn()` / `tableExists()` |
| Optional-table assumptions | `hrms_user_settings`, assignment and review tables all conditional |
| Null / type assumptions | All reads use `??` with casts |
| Linux case sensitivity | `App\Services\HRMS\Employees\EmployeePermissionResolver` matches its path exactly |

### A SQL fault cannot produce this 500

`HRMS_Database::connect()` calls `mysqli_report(MYSQLI_REPORT_OFF)`, and
CodeIgniter only switches mysqli into throwing mode when `DBDebug` is on, which is
`ENVIRONMENT !== 'production'`. On the live server:

```
broken query → prepare() returns false
             → prepareAndExecute() logs and returns null
             → fetchAll() returns []
```

So a missing column or table yields an **empty** Employee Directory, not a 500.
The ERP enrichment calls are all wrapped in `catch (\Throwable)` and degrade to
empty maps. `getEmployeeSummary()` has a separate branch for an empty employee
list, and that branch only issues plain `COUNT(*)` reads.

The live 500 is therefore a PHP-level throwable, not a schema mismatch — which is
why the finer stage breakdown is the right next signal rather than more schema
guessing.

### Targeted fix applied

`HRMSBaseModel::mapErpBrandToHrmsBrandId()` called `$stmt->get_result()` directly.
Without mysqlnd that method does not exist and raises an `Error`; it was only
survivable because an enclosing `catch (\Throwable)` silently degraded brand
mapping. It now goes through the existing portable `fetchStatementRows()` helper,
which falls back to `bind_result()`. Every `get_result()` on the directory read
path is now behind a `method_exists()` probe.

---

## 2. Daily Attendance

### External sync is already non-blocking

`refreshAttendance()` captures the sync error and always continues:

```js
try { syncResult = await syncExternalAttendance(); }
catch (error) { syncError = error; }
await loadData();   // runs regardless
```

Verified locally: with `external-sync` failing, the following `daily-data` request
still returned HTTP 200 with 26 rows. The 422 is **not** what blanks the grid.

### Why `26 of 26` can appear with no rows

`loadData()` updates the footer before it builds the table:

```js
updateStats(state.stats);   // writes "26 of 26"
renderRows(state.rows);     // builds the tbody
```

`renderRows()` assigned `body.innerHTML` from a single `state.rows.map(...)`. If
one row threw inside that callback, the map aborted, `innerHTML` was never
assigned, and the tbody kept its previous (empty) content — a blank grid under an
already-populated footer. The outer `catch` then restored `previousRows`, which is
empty on first load, so nothing rendered.

### Changes

- Row markup extracted into `renderRowHtml(row, index)`.
- Each row renders inside its own `try/catch`. A malformed row is skipped instead
  of destroying the whole grid, and the failure is reported to the console with the
  row count, how many rendered, and the first failing index.
- `syncExternalAttendance()` now reads the body once and logs
  `[HRMS Daily Attendance External Sync]` with status, stage, error id and
  sanitized message on **both** success and failure, before rethrowing as before.
- `daily-data` logs `[HRMS Daily Attendance Data]` with status, `rows.length`,
  `filtered_employee_count`, `total_employees` and message on **every** response.
- The `loadData()` catch now logs `daily-data:client`, distinguishing a
  parse/render fault from a backend fault.

All console output goes through `HRMSDiag.redact()`, unchanged.

### What the next console run will tell us

| Console output | Meaning |
| --- | --- |
| `rows: 0`, `filtered_employee_count: 26` | Backend query problem — trace `daily-data` |
| `rows: 26` then a `[…Render]` warning with `failed_rows` | Row shape problem, now named and non-fatal |
| `rows: 26`, no render warning, grid populated | Fixed by the per-row hardening |

Locally `daily-data` returns `rows=26 / filtered=26 / total=26` and renders, so the
divergence is live-data shaped.

---

## 3. Files changed

| File | Change |
| --- | --- |
| `app/Models/HRMS/HRMSEmployeeModel.php` | 11 payload sub-stages + `getPayloadStage()` |
| `API/V1/HRMS/HRMSEmployeesApiController.php` | `payload:enrich` / `payload:permissions` marks, `refineEmployeeStage()` |
| `app/Config/HRMS_Diagnostics.php` | 13 new stages whitelisted |
| `app/Models/HRMS/HRMSBaseModel.php` | mysqlnd-safe ERP brand lookup |
| `app/Views/Hrms/pages/attendance/daily.php` | Per-row render hardening, external-sync + daily-data console logging |

Not changed: `HRMS_Assets/js/hrms.js`, routes, views other than `daily.php`,
database schema.

## 4. Tests

| Test | Covers |
| --- | --- |
| `tests/hrms/hrms_employee_payload_substage_test.php` | Each of the 11 model stages is reported when that step throws; payload shape unchanged; healthy run ends `payload:done`; all stages pass `safeStage()` |
| `tests/hrms/hrms_employee_payload_php74_scan.php` | PHP 8 syntax/functions, mysqlnd guards, how SQL faults surface |
| `tests/hrms/hrms_daily_attendance_render_test.php` | Render hardening, non-blocking sync, rendered JS parses via `node --check`, `daily-data` counts |
| `tests/hrms/hrms_employee_directory_route_test.php` | Existing — no regression (29 employees, HTTP 200) |
| `tests/hrms/hrms_diagnostics_endpoint_test.php` | Existing — no leakage |
| `tests/hrms/hrms_diagnostics_leak_test.js` | Existing — redaction intact |

All pass locally.

## 5. Deploy

Upload the five files above, preserving paths, then reload PHP-FPM/Apache so
OPcache picks them up. Reproduce Employee Directory once with DevTools → Console
open and send the `Stage:` line.
