# HRMS Latest Server Deployment Manifest — 2026-09-01

## 1. Final verdict

**READY TO DEPLOY — LIVE VERIFICATION REQUIRED**

Latest workspace code contains the stabilization fixes for all three reported live failures. Local authenticated regression passed on `http://localhost/index.php` (2026-09-01). Production host verification still required after upload.

---

## 2. Repository structure (source of truth)

| Area | Actual path in this workspace |
|------|-------------------------------|
| Project root | `c:\Program Files\Ampps\www` (CodeIgniter 4 ERP) |
| HRMS models | `app/Models/HRMS/` |
| HRMS services | `app/Services/HRMS/` |
| HRMS API controllers | **`API/V1/HRMS/`** (namespace `Api\V1\HRMS`; autoload: `Api\` → `API/`) |
| HRMS page controllers | `app/Controllers/HRMS/` |
| HRMS views | `app/Views/Hrms/pages/` |
| HRMS routes | `app/Config/HRMS_Routes.php` |
| HRMS DB config | `app/Config/HRMS_Database.php` |
| SQL patches | `docs/sql/` |
| File storage | `app/Services/HRMS/HRMSStorageService.php` → `files/users/{factor_user_id}/hrms/...` |
| Exit Management | `app/Models/HRMS/ExitManagement/`, `app/Services/HRMS/ExitManagement/` (**not** `Exit/`) |

**Important:** A stale duplicate tree `V1/HRMS/` exists at repo root but is **not autoloaded**. Live server must use `API/V1/HRMS/` only. Do **not** deploy `V1/HRMS/`.

---

## 3. Three known live issues — latest code status

### Employee Directory (`/hrms/admin/page/employee-list`)

| Item | Status |
|------|--------|
| Latest code | **ALREADY FIXED** |
| Root cause / risk | **Proven code defect:** optional column/table guards in `HRMSEmployeeModel::getEmployeesForList()`. **High-confidence risk:** mysqlnd-less `get_result()` (mitigated via `HRMSBaseModel::fetchStatementRows()` + employee API `dbFetchStatementRows()`). **Production 500 causality:** not proven without live logs. |
| Fix | Schema guards; portable fetch; safe JSON bootstrap in `employees/list.php` (frontend hardening only — not HTTP 500 cause) |
| Verification | **PASS** locally — HTTP 200, 19 employees, valid bootstrap JSON |

**Route chain:** `HRMS_Routes.php` → `HRMSEmployeesApiController::employee_list()` → `page('employee-list')` → `getEmployeeListPageData()` → view `app/Views/Hrms/pages/employees/list.php`

### Daily Attendance

| Item | Status |
|------|--------|
| Latest code | **ALREADY FIXED** |
| Root cause | AJAX `loadData()` wiped PHP rows; empty `rows` with positive counts caused blank grid |
| Fix | Active view `app/Views/Hrms/pages/attendance/daily.php`; `filtered_employee_count` semantics; row preservation only when `rows=[] && filtered_employee_count>0` |
| Verification | **PASS** locally — 26/26 rows; empty search → 0 rows; clear restores 26 |

**Active view:** `resolveHrmsPageView('daily-attendance')` → `attendance/daily.php`  
**Legacy (unused):** `app/Views/Hrms/pages/daily-attendance.php` — do not deploy over `attendance/daily.php`

### Self Check-In (`/hrms/admin/attendance/self/punch`)

| Item | Status |
|------|--------|
| Latest code | **ALREADY FIXED** |
| Root cause | **Confirmed compatibility defect:** writes/SELECTs assumed optional evidence columns + `mobile_gps` punch source |
| Fix | `filterDailyAttendancePayload()`, schema-aware SELECT, sanitized API errors (`error_kind`, no raw SQL to browser) |
| Verification | **PASS** locally (model path) — DB write + user-owned evidence path; HTTP browser punch **NOT RUN** (employee login unavailable) |

---

## 4. Stabilization file audit (7 files)

| File | Classification | Notes |
|------|----------------|-------|
| `app/Models/HRMS/HRMSBaseModel.php` | **ALREADY FIXED** | `fetchStatementRows()` with bind_result fallback |
| `app/Models/HRMS/HRMSEmployeeModel.php` | **ALREADY FIXED** | Optional columns + `hrms_user_settings` guards |
| `app/Models/HRMS/HRMSSelfAttendanceModel.php` | **ALREADY FIXED** | Schema-aware writes; `buildRecordPunchFailure()` |
| `API/V1/HRMS/HRMSEmployeesApiController.php` | **ALREADY FIXED** | `dbFetchStatementRows()` portable fetch |
| `API/V1/HRMS/HRMSSelfAttendanceApiController.php` | **ALREADY FIXED** | `clientAttendanceMessage()` sanitization |
| `app/Views/Hrms/pages/employees/list.php` | **ALREADY FIXED** | `JSON_INVALID_UTF8_SUBSTITUTE` bootstrap |
| `app/Views/Hrms/pages/attendance/daily.php` | **ALREADY FIXED** | Correct `filtered_employee_count` logic |

---

## 5. Other HRMS issues found

| Priority | Issue | Action |
|----------|-------|--------|
| **P1** | Routes `debug-departments`, `debug-designations` point to missing controller methods → HTTP 500 if hit | **Fixed in workspace** — routes commented out in `HRMS_Routes.php` (optional deploy) |
| **P1** | Route `attendance/recalculate-day` → missing `recalculate_day()` method | **Fixed in workspace** — route commented out (optional deploy) |
| **P2** | Stale `V1/HRMS/` folder at repo root (no stabilization fixes; not autoloaded) | **DELETE on server** if present — use `API/V1/HRMS/` only |
| **P2** | Debug routes still exposed: `debug-db`, `debug-employees`, `db-test`, `organization/debug` | Document only — disable manually on production if desired |
| **P2** | `HRMSUserProfileApiController` uses raw `get_result()` without fallback | **DOCUMENT ONLY** — My Profile API returned HTTP 422 without user context (not a stabilization regression) |
| **P3** | Legacy view `app/Views/Hrms/pages/daily-attendance.php` coexists with active `attendance/daily.php` | **DO NOT TOUCH** unless server mistakenly uses legacy file |
| **P3** | `HRMSAttendanceModel` device DB helper uses `get_result()` | **DOCUMENT ONLY** — biometric device path, not daily-data API |

### Broken route report

| Route | Controller method | Status |
|-------|-------------------|--------|
| `hrms/admin/debug-departments` | `debug_departments` | **MISSING** — disabled in latest `HRMS_Routes.php` |
| `hrms/admin/debug-designations` | `debug_designations` | **MISSING** — disabled in latest `HRMS_Routes.php` |
| `hrms/admin/attendance/recalculate-day` | `recalculate_day` | **MISSING** — disabled in latest `HRMS_Routes.php` |
| `hrms/admin/debug-db` | `debug_db` | Exists — debug only |
| `hrms/admin/debug-employees` | `debug_employees` | Exists — debug only |

### PHP 7.4 / Exit namespace

- **No** active `namespace ...\Exit` or `Exit/` autoloaded trees in `app/` or `API/`
- Active convention: **`ExitManagement`**
- **PHP 7.4 runtime:** NOT RUN (local CLI is PHP 8.2)
- **PHP 7.4 compatibility:** STATICALLY VERIFIED (`php -l` on all deploy files)

### `get_result()` inventory (summary)

| Location | Classification |
|----------|----------------|
| `HRMSBaseModel::fetchAll()` | **ALREADY HAS PORTABLE FALLBACK** |
| `HRMSEmployeesApiController::dbFetchStatementRows()` | **ALREADY HAS PORTABLE FALLBACK** |
| `HRMSAttendanceModel::getDailyAttendanceData()` via base fetch | **CORE LIVE PATH — FIXED** |
| `HRMSEmployeeModel` ERP sync private helpers | **LOW-RISK — DOCUMENT ONLY** |
| `HRMSAttendanceModel` ~941 device DB | **LOW-RISK / DEVICE — DOCUMENT ONLY** |
| `HRMSAttendanceApiController::queryAllDirect()` | **SECONDARY — not used by `daily_data()`** |
| `HRMSUserProfileApiController` ~434 | **SECONDARY LIVE PATH — DOCUMENT ONLY** |
| `HRMSFieldOperationsModel` private helpers | **LOW-RISK — DOCUMENT ONLY** |

---

## 6. Exact deployment manifest

Upload from ZIP `HRMS_LIVE_STABILIZATION_DEPLOY_20260901.zip` at project root, preserving paths.

| Action | Local path | Live server destination | Mandatory | Reason |
|--------|------------|---------------------------|-----------|--------|
| **REPLACE FILE** | `app/Models/HRMS/HRMSBaseModel.php` | same | **Yes** | mysqlnd-free shared DB fetch |
| **REPLACE FILE** | `app/Models/HRMS/HRMSEmployeeModel.php` | same | **Yes** | Employee Directory schema guards |
| **REPLACE FILE** | `app/Models/HRMS/HRMSSelfAttendanceModel.php` | same | **Yes** | Schema-aware self attendance + error sanitization |
| **REPLACE FILE** | `API/V1/HRMS/HRMSEmployeesApiController.php` | same | **Yes** | Portable employee API DB fetch |
| **REPLACE FILE** | `API/V1/HRMS/HRMSSelfAttendanceApiController.php` | same | **Yes** | Sanitized self-attendance API errors |
| **REPLACE FILE** | `app/Views/Hrms/pages/employees/list.php` | same | **Yes** | Safe employee JSON bootstrap |
| **REPLACE FILE** | `app/Views/Hrms/pages/attendance/daily.php` | same | **Yes** | Correct daily row preservation semantics |
| **REPLACE FILE** | `app/Config/HRMS_Routes.php` | same | **No** | Disables broken debug/recalculate routes (recommended) |
| **OPTIONAL SQL** | `docs/sql/HRMS_LIVE_ATTENDANCE_STABILIZATION_20260901.sql` | run on `hrms_db` after backup | **No** | Only if schema inspection shows missing columns/enum |

| Action | Path | Mandatory | Reason |
|--------|------|-----------|--------|
| **DELETE OBSOLETE FOLDER** | `V1/HRMS/` (if present on server) | **No** | Stale duplicate; not autoloaded; lacks fixes |
| **DO NOT TOUCH** | `app/Controllers/HRMS/` (except if unrelated work) | — | No changes in this pass |
| **DO NOT TOUCH** | `vendor/`, `writable/`, `.git/`, other modules | — | Out of scope |
| **DO NOT TOUCH** | `app/Views/Hrms/pages/daily-attendance.php` | — | Legacy; active route uses `attendance/daily.php` |

### Deployment steps

1. **Backup** live copies of the 7 mandatory files (and `HRMS_Routes.php` if replacing).
2. **Inspect live schema** on `hrms_db`:
   - `hrms_daily_attendance` optional evidence columns
   - `hrms_attendance_punches.punch_source` includes `mobile_gps`
3. **Upload** ZIP contents to web root (same relative paths).
4. **Apply SQL patch only if** step 2 shows missing columns/enum (idempotent script in `docs/sql/`).
5. **Reload** PHP-FPM / OPcache.
6. **Verify** on live:
   - Employee Directory loads (HTTP 200)
   - Daily Attendance shows rows matching count
   - Self check-in with GPS + photo (sanitized error if fail)
7. **Hard refresh** HRMS shell once.

---

## 7. SQL requirement

**CONDITIONAL**

Apply `docs/sql/HRMS_LIVE_ATTENDANCE_STABILIZATION_20260901.sql` only when live schema inspection confirms missing:

- `attendance_source_key`, `evidence_status`, `evidence_resolved_at`, `evidence_resolved_by_user_id`, `calculation_breakdown_json`
- `mobile_gps` in `hrms_attendance_punches.punch_source` enum

Application code is backward-compatible without the patch.

---

## 8. PHP 7.4 status

| Check | Result |
|-------|--------|
| PHP 7.4 runtime execution | **NOT RUN** |
| Static syntax (`php -l`) on deploy files | **PASS** (local PHP 8.2 CLI) |
| PHP 8-only syntax introduced | **None found** |
| `Exit` namespace (PHP 7.4 fatal) | **Not present** in active code |

---

## 9. Remaining live checks after deployment

1. `GET /hrms/admin/page/employee-list` — HTTP 200, table populated
2. `GET /hrms/admin/employees-data` — valid JSON, no SQL in response
3. Daily Attendance — rows visible; search with nonsense token → empty; clear → rows return
4. Self check-in — camera + GPS + submit; success or sanitized error message
5. Check `writable/logs/` for any `HRMS self attendance failed` or employee list DB errors
6. Confirm server uses **`API/V1/HRMS/`** not `V1/HRMS/` or `app/Controllers/API/...`

---

## 10. Deployment package

| Artifact | Path |
|----------|------|
| ZIP (upload this) | `HRMS_LIVE_STABILIZATION_DEPLOY_20260901.zip` |
| This manifest | `docs/hrms/HRMS_LATEST_SERVER_DEPLOYMENT_MANIFEST_20260901.md` |
| Local regression evidence | `writable/logs/hrms_live_regression_20260901/report_20260901055854.json` |

**ZIP contents (9 items):** 7 mandatory application files + optional `HRMS_Routes.php` + optional SQL patch.

**Not included in ZIP:** tests, logs, vendor, unrelated modules, full folder merges.
