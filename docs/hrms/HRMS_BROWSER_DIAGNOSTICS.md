# HRMS Temporary Browser Diagnostics

**Date:** 2026-09-09
**Purpose:** Diagnose the three live HRMS failures from Chrome DevTools alone, with no SSH or `writable/logs` access.
**Scope:** Diagnostics only. No database change, no UI change, no permission change, no route change.

---

## 1. What you get

Open DevTools (`F12`) → **Console**, reproduce a failure, and you get a collapsed group per event.

**Employee Directory failure**

```text
[HRMS Employee Directory]  stage=payload:getEmployeeListPageData  HTTP 500
  URL: /index.php/hrms/admin/page/employee-list
  Method: GET
  HTTP: 500
  Content-Type: text/html
  Stage: payload:getEmployeeListPageData
  Error ID: HRMS-ED-20260909-104233-a71c
  Message: Employee Directory data could not be loaded.
```

**Daily Attendance inconsistency** (`26 of 26` over a blank grid)

```text
[HRMS Daily Attendance]  stage=daily-data  HTTP 200
  URL: /index.php/hrms/admin/attendance/daily-data?date=2026-09-09
  HTTP: 200
  Stage: daily-data
  rows: 0
  filtered_employee_count: 26
  total_employees: 26
  Warning: API returned positive filtered count with zero rows
```

**Self Check-In failure**

```text
[HRMS Self Check-In]  stage=attendance-profile  HTTP 403
  URL: /index.php/hrms/admin/attendance/self/punch
  Method: POST
  HTTP: 403
  Stage: attendance-profile
  Message: GPS attendance is available only when your Attendance profile allows mobile/remote attendance or today has approved WFH.
```

Healthy requests also log a one-line `info` snapshot for Daily Attendance and Self Check-In, so a working run can be compared against a broken one.

---

## 2. Stage vocabulary

`stage` is a **fixed vocabulary**, never interpolated with data. Anything outside the list is reported as `unknown`.

| Area | Stages, in order |
|---|---|
| Shared | `start`, `auth`, `brand`, `commit` |
| Employee Directory | `payload:start`, `payload:getEmployeeListPageData`, `payload:done`, `render:start`, `render:done` |
| Daily Attendance | `daily-data`, `daily-data:query`, `daily-data:done` |
| Self Check-In | `attendance-profile`, `evidence:validate`, `storage`, `event-write`, `punch-write`, `daily-write` |

Reading the stage tells you where it died:

| Stage reached | Interpretation |
|---|---|
| `auth` | Failed at login/permission — not a data problem |
| `brand` | Brand context could not be resolved |
| `payload:getEmployeeListPageData` | The directory query itself failed — schema or driver |
| `payload:done` then `render:start` | Data loaded fine; the **view** is failing |
| `attendance-profile` | Employee is not eligible — configuration, not a bug |
| `storage` | Evidence photo could not be written — permissions or path |
| `event-write` / `punch-write` / `daily-write` | Names the exact table insert that failed |

---

## 3. Error ID

Format: `HRMS-<AREA>-<YYYYMMDD>-<HHMMSS>-<4 hex>` — e.g. `HRMS-ED-20260909-104233-a71c`
Areas: `ED` Employee Directory, `DA` Daily Attendance, `SC` Self Check-In.

The same id is written to `writable/logs` alongside the full exception, so a console screenshot can be matched to a server log line later. Ids are issued **only for genuine internal failures** — a business rejection such as the Self Check-In 403 gets a stage but no id.

---

## 4. What is never sent to the browser

Guaranteed by two independent layers.

**Server side** — the response only ever carries a whitelisted `stage` and an opaque `error_id`. Exception class, message, file, line and trail go to `writable/logs` only.

**Client side** — `HRMSDiag.redactText()` scrubs any raw body that reaches the console:

| Blocked | Replaced with |
|---|---|
| SQL statements (`SELECT`/`INSERT`/`UPDATE`/`DELETE`/`FROM`/`WHERE`/`JOIN`) | `[sql redacted]` |
| `SQLSTATE[...]` | `[sqlstate redacted]` |
| Absolute paths (`/var/`, `/home/`, `/usr/`, `/etc/`, `/opt/`, `C:\...`) | `[path redacted]` |
| Stack frames (`#0 /path/file.php(12)`) | `[trace redacted]` |
| `password`, `csrf_token`, `api_key`, `session_id`, `PHPSESSID` and compound forms | `[credential redacted]` |
| Hex strings of 32+ chars (hashes, tokens) | `[hash redacted]` |

Verified by `tests/hrms/hrms_diagnostics_leak_test.js`, which feeds real-world hostile bodies through the actual shipped code:

```text
PASS  MySQL exception HTML
PASS  PDO SQLSTATE JSON
PASS  stack trace body
PASS  credentials in body
PASS  windows path
PASS  sha256 hash
PASS  well-formed sanitized JSON (should pass through)
PASS  sanitized HTML with reference lines
PASS  stage survives sanitization
PASS  error_id survives sanitization
PASS  daily attendance counts printed
RESULT: PASS
```

Stage sanitization verified directly:

```text
payload:getEmployeeListPageData  -> payload:getEmployeeListPageData
attendance-profile               -> attendance-profile
SELECT * FROM hrms_users         -> unknown
/var/www/html/app/X.php          -> unknown
brand=1 user=93                  -> unknown
<script>alert(1)</script>        -> unknown
```

---

## 5. The other half of the fix

`hrms.js` previously did this:

```js
var text = await res.text();
if (!res.ok) throw new Error("Page request failed with status " + res.status);
```

It **read the server's error body and threw it away**, which is why every failure looked identical. Both `fetchPartial()` (Employee Directory) and the Daily Attendance `loadData()` now parse the body — JSON first, then HTML/text — and log it before throwing. The Self Check-In handler already read the body but did not surface it; it now logs too.

---

## 6. Turning it off

Three levels, least invasive first.

**Disable on the server without editing code** — set the environment variable:

```bash
HRMS_DIAGNOSTICS=0
```

Accepts `0`, `false`, `off`, `no` (case-insensitive). Verified:

```text
HRMS_DIAGNOSTICS=unset  -> enabled=true
HRMS_DIAGNOSTICS=0      -> enabled=FALSE
HRMS_DIAGNOSTICS=false  -> enabled=FALSE
HRMS_DIAGNOSTICS=off    -> enabled=FALSE
HRMS_DIAGNOSTICS=no     -> enabled=FALSE
```

**Disable in code** — `app/Config/HRMS_Diagnostics.php`, set `ENABLED = false`. The `diagnostic` block then disappears from all responses. To silence the console as well, set `ENABLED = false` in the `HRMSDiag` block at the top of `HRMS_Assets/js/hrms.js`.

**Remove entirely** — delete `app/Config/HRMS_Diagnostics.php`, the `hrmsDiag*` block in `HRMSBaseController`, the `hrmsDiag*` calls in the three controllers, and the `HRMSDiag` block in `hrms.js`. Every frontend call site is written as `window.HRMSDiag && window.HRMSDiag.x(...)`, so deleting the JS block alone is safe and cannot throw.

---

## 7. Files changed

| Action | Path | Purpose |
|---|---|---|
| ADD | `app/Config/HRMS_Diagnostics.php` | Master switch + stage whitelist |
| MODIFY | `app/Controllers/HRMS/HRMSBaseController.php` | Shared `hrmsDiag*` helpers; `hrmsJsonError()`/`hrmsHtmlException()` accept a diagnostic block |
| MODIFY | `API/V1/HRMS/HRMSEmployeesApiController.php` | Stages in `page()` and `jsonPagePayload()` |
| MODIFY | `API/V1/HRMS/HRMSAttendanceApiController.php` | Stages + row/count diagnostics in `daily_data()` |
| MODIFY | `API/V1/HRMS/HRMSSelfAttendanceApiController.php` | Stages across auth, eligibility, storage and writes |
| MODIFY | `app/Models/HRMS/HRMSSelfAttendanceModel.php` | Reports the failing write stage |
| MODIFY | `HRMS_Assets/js/hrms.js` | `HRMSDiag` console logger; stops discarding failed bodies |
| MODIFY | `app/Views/Hrms/pages/attendance/daily.php` | Logs rows vs filtered vs total on every load |
| MODIFY | `app/Views/Hrms/pages/employees/details.php` | Logs Self Check-In request outcome |
| ADD | `tests/hrms/hrms_diagnostics_leak_test.js` | Sanitization proof |
| ADD | `tests/hrms/hrms_diagnostics_endpoint_test.php` | Endpoint shape + leakage proof |

**Not changed:** database, routes, permissions, UI layout, business logic.

One behaviour note: Daily Attendance previously kept stale rows only when previous rows existed. It still does, but the inconsistency is now **always** logged to the console even on a first load with no previous rows — that case used to pass silently.

---

## 8. Test results

`tests/hrms/hrms_diagnostics_endpoint_test.php` — **RESULT: PASS**

```text
PASS  Employee Directory page                        HTTP 200
PASS  Employee Directory page: no leakage            clean
PASS  employees-data                                 HTTP 200
PASS  employees-data: no leakage                     clean
PASS  employees-data: no diagnostic on success       absent as expected
PASS  daily-data                                     HTTP 200
PASS  daily-data: diagnostic block present           {"stage":"daily-data:done","rows":26,"filtered_employee_count":26,"total_employees":26}
PASS  daily-data: diagnostic keys are whitelist only stage,rows,filtered_employee_count,total_employees
PASS  daily-data: rows consistent with filtered count rows=26 filtered=26 total=26
PASS  daily-data: no leakage                         clean
PASS  self/punch returns 403 for ineligible user     HTTP 403
PASS  self/punch: stage identifies eligibility       stage=attendance-profile
PASS  self/punch: no error_id on a business 403      absent as expected
PASS  self/punch: no leakage                         clean
```

`tests/hrms/hrms_employee_directory_route_test.php` — **RESULT: PASS** (route unchanged, diagnostics wired, 0 bytes of new log noise on a healthy run)

Full HRMS regression — **LIVE VERIFIED — READY**, no regressions, test data cleaned to baseline.

`php -l` clean on all nine changed PHP files; `node --check` clean on `hrms.js`. No PHP 8-only syntax introduced — everything is PHP 7.4 compatible.

---

## 9. How to use it on live

1. Deploy the package.
2. **Reload PHP-FPM / Apache.** With `opcache.validate_timestamps=0`, uploads do nothing until reload.
3. **Hard-refresh the browser (Ctrl+F5)** so the new `hrms.js` loads instead of the cached copy.
4. Open DevTools → Console, and tick **Preserve log** so entries survive the SPA navigation.
5. Reproduce each failure once: open Employee Directory, open Daily Attendance, attempt a Self Check-In.
6. Expand each `[HRMS ...]` group and send the contents.

The output is already sanitized, so the console can be screenshotted or pasted as-is.

If a group does **not** appear, that itself is informative: it means the request never reached the HRMS code — a web-server-level 500, a redirect to sign-in, or the stale cached `hrms.js` still running. Check the Network tab for the request's status and response in that case.
