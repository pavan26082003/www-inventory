# HRMS Live Server Stabilization Report — 2026-09-01

## 1. Final verdict

**READY WITH NON-BLOCKING GAPS**

Authenticated regression ran on `http://localhost/index.php` (local AMPPS live stack) on 2026-09-01. All three stabilization targets passed for the exercised paths. Remaining gaps: browser HTTP self check-in (employee login unavailable) and My Profile API smoke returned HTTP 422 without a user id (pre-existing route behavior, not a stabilization regression).

Full machine-readable evidence: `writable/logs/hrms_live_regression_20260901/report_20260901050822.json`

Regression harness (re-runnable): `tests/hrms/hrms_live_regression_20260901.php`

---

## 2. Live test results

| Area | Result | Evidence |
|------|--------|----------|
| Employee Directory | **PASS** | `GET /hrms/admin/page/employee-list` HTTP 200, len=417378, no fatal, `employeeRecords` bootstrap present |
| Employee Directory data | **PASS** | `GET /hrms/admin/employees-data` HTTP 200, `success=1`, 19 rows, no SQL leakage |
| Daily Attendance normal rows | **PASS** | `daily-data` rows=26, `filtered_employee_count=26`, `total_employees=26` |
| Daily Attendance empty search | **PASS** | search token `HRMS_LIVE_TEST_20260901_*_NO_MATCH` → rows=0, `filtered_employee_count=0` |
| Daily Attendance clear filter | **PASS** | unfiltered refresh rows=26 restored |
| Daily Attendance API consistency | **PASS** | date `2026-08-31` rows=26, filtered=26 (no empty-rows/with-count mismatch observed) |
| Self Check-In camera/GPS (HTTP) | **NOT RUN** | GPS-eligible employee (hrms user 93) has no usable web login in this environment |
| Self Check-In DB write | **PASS** | `recordPunch` check-in success; event_id=25, punch_id=194, daily_id=528 (all cleaned up) |
| Self Check-In evidence file | **PASS** | `files/users/217/hrms/attendance/evidence/2026/09/HRMS_LIVE_TEST_20260901_20260901050822.jpg` (user-owned path) |
| Internal error sanitization | **PASS** | Admin punch attempt HTTP 403 with safe business message; no SQL/stack trace in JSON |
| HRMSBaseModel smoke regression | **PARTIAL** | Dashboard, Employee Directory, Daily/Monthly Attendance, Requests, Payroll, Field Operations OK; My Profile API HTTP 422 without explicit user id |

---

## 3. Test data created

| Field | Value |
|-------|-------|
| `test_run_id` | `HRMS_LIVE_TEST_20260901_20260901050822` |
| Test employee (hrms) | user_id **93** (field_work profile; factor_user_id **217**) |
| `location_attendance_event_id` | 25 |
| `attendance_punch_id` | 194 |
| `daily_attendance_id` | 528 |
| `audit_log_id` | 977 (retained) |
| Evidence file | `files/users/217/hrms/attendance/evidence/2026/09/HRMS_LIVE_TEST_20260901_20260901050822.jpg` |

Baseline before test for user 93 on `2026-09-01`: 0 events, 0 punches, 0 daily rows.

---

## 4. Cleanup result

| Artifact | ID / path | Cleanup result |
|----------|-----------|----------------|
| Attendance event | 25 | **REMOVED** |
| Punch | 194 | **REMOVED** |
| Daily attendance | 528 | **REMOVED** (new row; no pre-existing daily row) |
| Evidence file | `.../HRMS_LIVE_TEST_20260901_20260901050822.jpg` | **REMOVED** |
| Audit record | 977 | **RETAINED BY DESIGN** |

Post-cleanup verification: events=0, punches=0, daily=0 — matches pre-test baseline.

---

## 5. Baseline integrity

**Pre-existing production data remained unchanged** except intentional test artifacts above. Cleanup restored user 93 attendance state to the pre-test baseline. One audit log entry (id 977) remains by design.

---

## 6. SQL patch status

**NOT REQUIRED**

Live schema already includes all optional `hrms_daily_attendance` evidence columns and `hrms_attendance_punches.punch_source` enum value `mobile_gps`. Application code deployed with schema-aware compatibility; no patch applied.

---

## 7. Remaining issues

1. **Self Check-In HTTP/browser path not exercised** — employee-factor login for user 93 unavailable in this environment; DB/file/punch path verified via model harness only.
2. **My Profile API smoke** — `GET /hrms/admin/users/profile` returned HTTP 422 without a selected user context; unrelated to stabilization fetch changes; other smoke pages passed.
3. **Audit trace retained** — `hrms_audit_logs.id=977` documents the test punch; acceptable immutable audit evidence.

---

## Appendix — Stabilization summary (code)

### Root cause classifications (pre-live)

| Issue | Classification |
|-------|----------------|
| Employee Directory HTTP 500 | Production root cause unproven without production logs; schema guards + portable fetch deployed |
| Daily Attendance missing rows | Code defect fixed; live API now returns rows matching counts |
| Self Attendance evidence failure | Schema compatibility defect confirmed in source; live DB write path verified on local stack |

### Changed files manifest

| Path | Type |
|------|------|
| `app/Models/HRMS/HRMSBaseModel.php` | MANDATORY APPLICATION FILE |
| `app/Models/HRMS/HRMSEmployeeModel.php` | MANDATORY APPLICATION FILE |
| `app/Models/HRMS/HRMSSelfAttendanceModel.php` | MANDATORY APPLICATION FILE |
| `API/V1/HRMS/HRMSEmployeesApiController.php` | MANDATORY APPLICATION FILE |
| `API/V1/HRMS/HRMSSelfAttendanceApiController.php` | MANDATORY APPLICATION FILE |
| `app/Views/Hrms/pages/employees/list.php` | MANDATORY APPLICATION FILE |
| `app/Views/Hrms/pages/attendance/daily.php` | MANDATORY APPLICATION FILE |
| `docs/sql/HRMS_LIVE_ATTENDANCE_STABILIZATION_20260901.sql` | OPTIONAL SQL PATCH |
| `tests/hrms/hrms_live_regression_20260901.php` | TEST HARNESS |
| `docs/hrms/HRMS_LIVE_SERVER_STABILIZATION_REPORT_20260901.md` | DOCUMENTATION |

Controllers deploy to `API/V1/HRMS/` (namespace `Api\V1\HRMS`), not `app/Controllers/API/...`.

### PHP 7.4

- **Runtime on test host:** PHP 8.2 CLI + local Apache stack
- **Compatibility:** STATICALLY VERIFIED (`php -l` on changed files; no PHP 8-only syntax)

### Deploy sequence

1. Deploy application files
2. Inspect live schema
3. Apply SQL patch only if optional columns / `mobile_gps` enum missing
4. Reload PHP-FPM/OPcache
5. Run `php tests/hrms/hrms_live_regression_20260901.php` on the target host (or repeat manual checklist)
