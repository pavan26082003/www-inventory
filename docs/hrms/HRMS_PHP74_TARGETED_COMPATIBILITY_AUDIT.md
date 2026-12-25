# HRMS PHP 7.4 Targeted Compatibility Audit — 2026-09-08

## 0. Headline answer

> **Why does the same HRMS work locally but fail on the PHP 7.4 live server?**

**The HRMS source code is PHP 7.4-clean.** A scan of 388 active HRMS files found **zero** PHP 8-only syntax or APIs and **zero** reserved `Exit` namespaces. The code cannot be failing because of PHP language version.

The remaining plausible causes are **environmental, not syntactic**, and only one of them can be confirmed from this workspace:

| Rank | Hypothesis | Status from workspace |
|---|---|---|
| 1 | **Stale bytecode** — files uploaded but OPcache never reloaded (`opcache.validate_timestamps=0`) | **Cannot verify remotely** — probe required |
| 2 | **Files not actually deployed** to the paths the live server loads | **Cannot verify remotely** — probe required |
| 3 | **No mysqlnd** on live → `get_result()` undefined | Code is now portable; **one real unguarded site found and fixed** |
| 4 | Self Check-In 403 = HRMS identity mapping or attendance-profile eligibility | **Confirmed by code reading** — see §6 |
| 5 | CSRF | **Ruled out** — `App::$csrf_protection = false` |

**A server-side probe is the deliverable that closes this out:** `tests/hrms/hrms_live_php74_probe.php`.

---

## 1. Environment comparison

| Item | Local (this workspace) | Live (must be confirmed by probe) |
|---|---|---|
| PHP version | 8.2.31 (ZTS, CLI + Apache) | 7.4.x |
| mysqli | YES | ? |
| **mysqlnd** | **YES** | **? — the decisive unknown** |
| `mysqli_stmt::get_result()` | Available | ? |
| pdo_mysql | YES | ? |
| mbstring / fileinfo / json / openssl / session | YES | ? |
| OPcache | **NOT loaded** | Almost certainly loaded |
| gd | NO | ? |
| Case-sensitive filesystem | NO (Windows) | YES (Linux) |
| MySQL | 8.0.46 | ? |

**PHP 7.4 runtime: NOT RUN.** No PHP 7.4 binary exists on this machine (AMPPS ships 8.2.31 only). All PHP 7.4 conclusions in this document are **static**.

Two differences stand out as the likely explanation, and neither is a code bug:

- **OPcache is not loaded locally but is standard on production.** With `opcache.validate_timestamps=0`, uploading PHP files changes nothing until PHP-FPM/Apache is reloaded. This alone explains "deployed the fix multiple times, still fails".
- **mysqlnd is present locally.** If it is absent on live, any *unguarded* `get_result()` is an instant fatal there and silently fine here.

---

## 2. Findings table

| Area | PHP 7.4 issue | Extension issue | Runtime/deploy issue | Fix needed |
|---|---|---|---|---|
| **Employee Directory** | None found | None remaining — whole chain uses portable fetch | **Likely** — stale OPcache / non-deployed files | **NO** (code); **YES** (verify deploy) |
| **Daily Attendance** | None found | None remaining — `daily-data` uses `HRMSBaseModel::fetchAll()` | **Likely** — same as above | **NO** (code); **YES** (verify deploy) |
| **Self Check-In** | None found | None — model uses portable fetch | **403 is by design**, not a crash | **NO** — configuration/eligibility, see §6 |

### Explicit checklist

```text
PHP 8+ syntax found:            NONE (388 files scanned)
mysqlnd dependency found:       YES — 1 unguarded live site (FIXED), rest guarded or dead code
Exit namespace problem found:   NONE (active code uses ExitManagement)
CSRF issue found:               NONE (csrf_protection = false)
Linux case issue found:         NONE in the three chains
OPcache risk:                   HIGH — prime suspect for "fix deployed but nothing changed"
```

---

## 3. PHP 8+ syntax scan

Scanner: `tests/hrms/php74_compat_scan.php` (runs on PHP >= 7.4).

Scope: `app/Models/HRMS`, `app/Services/HRMS`, `app/Controllers/HRMS`, `app/Views/Hrms`, `API/V1/HRMS`, `app/Config` — **388 files**.

Patterns checked and **not found**:

`str_contains()` · `str_starts_with()` · `str_ends_with()` · `array_is_list()` · `get_debug_type()` · nullsafe `?->` · attributes `#[...]` · `match()` · `readonly` · `enum` · `never`/`mixed`/`static` return types · union types · constructor property promotion · named arguments · trailing comma in parameter lists · `WeakMap` · `ValueError`

**Result: 0 findings.**

Constructs present that are valid in PHP 7.4 and correctly **not** flagged: typed properties, arrow functions (`fn`), null coalescing (`??`, `??=`), spread in arrays, `private const`.

> Note: `app/Views/Hrms/pages/attendance/daily.php` contains `??` inside a `<script>` block. That is **JavaScript** nullish coalescing (ES2020), not PHP, and does not affect PHP 7.4.

---

## 4. Reserved `Exit` namespace (PHP 7.4 `T_EXIT`)

**0 occurrences.** No `namespace ...\Exit;` and no `use ...\Exit\...;` in active code.

Active convention is `ExitManagement`:
- `app/Models/HRMS/ExitManagement/` (2 files)
- `app/Services/HRMS/ExitManagement/` (18 files)

No `Exit/` tree exists in parallel. **No action required.**

---

## 5. mysqlnd dependence inventory

22 `->get_result()` sites in active HRMS code, classified by whether the return value is guarded (`get_result()` returns `false` when mysqlnd is absent).

| Classification | Location | In failing chain? |
|---|---|---|
| **PORTABLE FALLBACK EXISTS** | `HRMSBaseModel.php:64` (`fetchStatementRows`) | Yes — all three chains |
| **PORTABLE FALLBACK EXISTS** | `HRMSEmployeesApiController.php:2118` (`dbFetchStatementRows`) | Yes — Employee Directory |
| **MUST FIX → FIXED** | `EmployeeFactorAssetAccessService.php:144` — `while ($row = $result->fetch_assoc())` on an unguarded return | Employee Details / factor assets (live path) |
| SAFE (guarded) | `HRMSEmployeeModel.php` ×6 (ERP sync) | No — employee create/sync only |
| SAFE (guarded) | `HRMSAttendanceModel.php:941` (device DB) | No — biometric import |
| SAFE (guarded) | `HRMSFieldOperationsModel.php` ×3 | No |
| SAFE (guarded) | `HRMSWorkPresenceModel.php:381`, `HRMSOnboardingDocumentsModel.php:97` | No |
| SAFE (guarded) | `ExitAccessService.php:557,588` | No |
| SAFE (guarded) | `EmployeeIdentityResolver.php:88` | No |
| SAFE (guarded) | `HRMSUserProfileApiController.php:434` | Secondary (My Profile) |
| **DEAD CODE** | `HRMSAttendanceApiController.php:1763` (`queryAllDirect`) — only caller is `getDailyAttendanceDataDirect()`, which **has no callers** | No |
| **DEAD CODE** | `LegacyDepartmentReplacementService.php:604` — class is **never instantiated**; also hardcodes `root`/`mysql` credentials | No |

### Proof the fallback is correct

`tests/hrms/php74_mysqlnd_fallback_parity.php` runs six representative queries from the three failing chains down **both** paths (`get_result()` and the `bind_result()` fallback) and compares row counts, column keys and values.

```text
PASS  EmployeeDirectory: employee list core          get_result=29 bind_result=29  keys=same values=same
PASS  EmployeeDirectory: enrichment (dbFetchAll)     get_result=29 bind_result=29  keys=same values=same
PASS  DailyAttendance: employee rows                 get_result=24 bind_result=24  keys=same values=same
PASS  DailyAttendance: stats aggregate               get_result=1  bind_result=1   keys=same values=same
PASS  SelfCheckIn: attendance profile lookup         get_result=2  bind_result=2   keys=same values=same
PASS  SelfCheckIn: information_schema column probe   get_result=1  bind_result=1   keys=same values=same

PASS=6 FAIL=0
```

A mysqlnd-less host will therefore return **identical data** through these chains.

---

## 6. Self Check-In: the 403 is not CSRF

CSRF is **disabled application-wide**:

- `app/Config/App.php` → `public $csrf_protection = false;`
- `app/Config/Filters.php` only registers the CSRF filter when that flag is true; the explicit `filters` entry covers `project-management/*` only.

HRMS returns HTTP 403 from exactly **two** places, both intentional:

| Source | Response body | Meaning |
|---|---|---|
| `HRMSBaseController::requireHrmsAjaxLogin()` (line ~87) | plain text: `HRMS access denied. The main website user is not mapped to an active HRMS login user.` | Signed-in website user has no `hrms_users` row with `can_login = 1` and `status = 'active'` |
| `HRMSSelfAttendanceApiController::punch()` eligibility branch | JSON: `{"success":false,"message":"GPS attendance is available only when your Attendance profile allows mobile/remote attendance or today has approved WFH."}` | Employee has no active mobile/remote/hybrid attendance profile and no approved WFH request for today |

**Diagnosis rule:** read the 403 response body.
- Plain text → identity/session mapping problem.
- JSON with the GPS message → **attendance-profile eligibility**, which is configuration, not a bug.

This was reproduced locally: the admin account received exactly that 403 JSON, while the employee holding an active `field_work` profile completed a full check-in (event + punch + daily row + evidence file) successfully.

Section 6 of the live probe lists every employee with an active attendance profile, so you can confirm immediately whether the affected employee is eligible.

---

## 7. Three chains — verified paths

| Chain | Route → Controller → Model → View | Fetch implementation |
|---|---|---|
| Employee Directory | `hrms/admin/page/employee-list` → `Api\V1\HRMS\HRMSEmployeesApiController::employee_list()` → `page()` → `loadPagePayload()` → `getEmployeeListPayload()` → `HRMSEmployeeModel::getEmployeeListPageData()` + `enrichEmployeePayload()` → `app/Views/Hrms/pages/employees/list.php` | `HRMSBaseModel::fetchAll()` and `dbFetchAll()` — **both portable** |
| Daily Attendance | `hrms/admin/page/daily-attendance` → `HRMSAttendanceApiController::daily_attendance()` → `resolveHrmsPageView('daily-attendance')` → `app/Views/Hrms/pages/attendance/daily.php`; data via `hrms/admin/attendance/daily-data` → `daily_data()` → `HRMSAttendanceModel::getDailyAttendanceData()` | `HRMSBaseModel::fetchAll()` — **portable**. The `queryAllDirect()` helper is **not** on this path |
| Self Check-In | `hrms/admin/attendance/self/punch` (POST) → `HRMSSelfAttendanceApiController::punch()` → `HRMSSelfAttendanceModel::recordPunch()` → `hrms_location_attendance_events` + `hrms_attendance_punches` + `hrms_daily_attendance` + `hrms_audit_logs` | `HRMSBaseModel::fetchAll()` — **portable**; writes are schema-filtered |

Evidence storage confirmed user-owned: `files/users/{factor_user_id}/hrms/attendance/evidence/{YYYY}/{MM}/`. No `files/brands/...` path is used.

---

## 8. Corrections to the previous manifest

Two statements in `HRMS_LATEST_SERVER_DEPLOYMENT_MANIFEST_20260901.md` were wrong. Both are corrected here.

| Previous claim | Reality | Impact |
|---|---|---|
| "Stale `V1/HRMS/` folder exists — DELETE on server" | **`V1/HRMS/` does not exist.** The top-level `V1/` folder is a **live, legitimate** API tree containing `DMS/`, `ERP/`, `finance/`, `Inventory/`, `Procurement/`, `Tracking/` (102 items) | **Serious** — deleting `V1/` would have broken Finance, Inventory, DMS, Procurement and Tracking APIs. **Do not delete `V1/`.** |
| "Legacy view `app/Views/Hrms/pages/daily-attendance.php` coexists" | **That file does not exist.** The only daily attendance view is `app/Views/Hrms/pages/attendance/daily.php` | Minor — no duplicate view to worry about |

The live probe now checks for `V1/HRMS` specifically and explicitly warns not to delete `V1/`.

---

## 9. Broken route audit

| Route | Target method | Status |
|---|---|---|
| `hrms/admin/debug-departments` | `HRMSEmployeesApiController::debug_departments` | **MISSING** → disabled (commented out) |
| `hrms/admin/debug-designations` | `HRMSEmployeesApiController::debug_designations` | **MISSING** → disabled (commented out) |
| `hrms/admin/attendance/recalculate-day` | `HRMSAttendanceApiController::recalculate_day` | **MISSING** → disabled (commented out) |
| `hrms/admin/debug-db` | `debug_db` | Exists — debug endpoint, still exposed |
| `hrms/admin/debug-employees` | `debug_employees` | Exists — debug endpoint, still exposed |
| `hrms/admin/db-test` | `HRMSController::db_test` | Exists — debug endpoint, still exposed |
| `hrms/admin/organization/debug` | `debug_organization` | Exists — debug endpoint, still exposed |

No front-end code references the three removed routes, so disabling them is behaviour-neutral.

---

## 10. Changes applied in this pass

Only one code defect met the "confirmed / high-confidence blocking compatibility defect" bar.

### `app/Services/HRMS/Employees/EmployeeFactorAssetAccessService.php`

`findEmployeeLinks()` called `$result->fetch_assoc()` directly on the `get_result()` return value. On a host without mysqlnd this is `false`, producing:

```text
Fatal error: Uncaught Error: Call to a member function fetch_assoc() on bool
```

Reachable from `grantVerifiedIdentity()` (eFactor verification) and `authorize()` (factor documents / bank accounts) — both live Employee Details paths.

Fixed with the same portable pattern already used by `HRMSBaseModel`: use `get_result()` when available, otherwise `store_result()` + `bind_result()`. A failed read now throws instead of silently returning an empty link set, so an unlinked-identity check can never be wrongly treated as "no links".

### `app/Config/HRMS_Routes.php`

Three routes pointing at non-existent controller methods commented out (see §9).

**Not changed:** UI, permissions, attendance rules, database schema, storage conventions.

---

## 11. Tests run

| Test | Result |
|---|---|
| `php -l` on every changed file | **PASS** (PHP 8.2 CLI) |
| PHP 8+ syntax scan, 388 files | **PASS** — 0 findings |
| Reserved `Exit` namespace scan | **PASS** — 0 findings |
| `get_result()` guard classification, 22 sites | **PASS** — 1 unguarded live site found and fixed |
| mysqlnd-free fallback data parity, 6 queries | **PASS** — 6/6 identical |
| Authenticated regression (Employee Directory, Daily Attendance ×4 cases, Self Check-In, 8-module smoke) | **PASS** — see below |
| PHP 7.4 runtime | **NOT RUN** — no PHP 7.4 binary available |

Authenticated regression against `http://localhost/index.php`:

```text
PASS  Employee Directory page            HTTP 200
PASS  Employee Directory data            HTTP 200, 19 rows
PASS  Daily Attendance normal rows       rows=26 filtered=26 total=26
PASS  Daily Attendance empty search      rows=0  filtered=0   (no stale rows)
PASS  Daily Attendance clear filter      rows=26 restored
PASS  Daily Attendance API consistency   rows=26 filtered=26
PASS  Self Check-In DB write             event/punch/daily/audit created
PASS  Self Check-In evidence file        files/users/217/hrms/attendance/...
PASS  Internal error sanitization        HTTP 403, safe message, no SQL leak
PARTIAL HRMSBaseModel smoke              7/8 modules OK; My Profile API 422 without user context
PASS  Cleanup verification               baseline restored, 0 residual rows
```

Test data used the tagged run id `HRMS_LIVE_TEST_20260901_*` and was removed by exact primary key. One audit row is retained by design.

**PHP 7.4 runtime: NOT RUN. PHP 7.4 static compatibility: PASS.**

---

## 12. Deployment

| Action | Local path | Server path | Mandatory | Reason |
|---|---|---|---|---|
| REPLACE FILE | `app/Services/HRMS/Employees/EmployeeFactorAssetAccessService.php` | same | **Yes** | Fixes mysqlnd fatal on Employee Details factor assets |
| REPLACE FILE | `app/Config/HRMS_Routes.php` | same | No | Disables 3 routes that 500 when hit |
| UPLOAD TEMPORARILY | `tests/hrms/hrms_live_php74_probe.php` | project root or same path | **Yes** (diagnostic) | Answers the remaining environment questions. **Delete after use** |
| DO NOT TOUCH | `V1/` | — | — | Live API tree for DMS/ERP/finance/Inventory/Procurement/Tracking |
| DO NOT TOUCH | database | — | — | Schema already correct locally; confirm on live via probe |

Previously packaged files (`HRMSBaseModel`, `HRMSEmployeeModel`, `HRMSSelfAttendanceModel`, `HRMSEmployeesApiController`, `HRMSSelfAttendanceApiController`, `employees/list.php`, `attendance/daily.php`) are unchanged in this pass. Include them only if the probe reports them as `STALE/OLD`.

Package: `HRMS_PHP74_TARGETED_FIX_DEPLOY.zip` (exact application paths, no wrapper directory).

### Order of operations

1. Upload `hrms_live_php74_probe.php`, edit `$PROBE_TOKEN`, run it, keep the output.
2. Upload the two changed application files.
3. **Reload PHP-FPM / Apache** — do not skip this; it is the most likely reason previous deployments appeared to do nothing.
4. Re-test the three pages.
5. Delete the probe file.

---

## 13. SQL requirement

**NOT REQUIRED** on the basis of current evidence. The local schema already has all five optional evidence columns and the `mobile_gps` enum value.

Section 6 of the probe reports the live schema. Apply `docs/sql/HRMS_LIVE_ATTENDANCE_STABILIZATION_20260901.sql` **only** if the probe reports a column as `MISSING` or `mobile_gps: NO`. The script is idempotent and `information_schema`-guarded.

---

## 14. Remaining live checks

1. Run the probe and review sections 1, 2, 3 and 6 first.
2. If section 1 shows `mysqlnd: NO`, the portable fallback is now doing the work — confirm `Portable fallback works: YES`.
3. If section 2 shows any file as `STALE/OLD`, the deployment never landed — re-upload and reload PHP-FPM.
4. If OPcache is enabled with `validate_timestamps=0`, reload PHP-FPM after every upload.
5. Employee Directory → expect HTTP 200 with populated table.
6. Daily Attendance → row count must match the footer; nonsense search must show an empty table; clearing it must restore rows.
7. Self Check-In → if it still 403s, read the response body and match it against §6 before investigating storage or the database.
8. Check `writable/logs/` for `HRMS self attendance failed` and any `Call to a member function ... on bool`.
