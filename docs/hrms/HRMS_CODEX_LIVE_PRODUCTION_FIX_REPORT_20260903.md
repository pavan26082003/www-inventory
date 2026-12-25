# HRMS Production Failure Investigation and Deployment Repair — 2026-09-03

## 1. Final verdict

**NOT READY**

The corrected source and a path-correct deployment ZIP are ready, and the three core flows pass on the local AMPPS stack. Production is not declared fixed because the user explicitly requested no further login or live requests to `efactor.tech`; production logs, active-file hashes, OPcache state, response bodies, database writes, and storage writes were therefore not inspected.

## 2. Was the previous patch actually active?

**PARTIAL — archive contents are partly current; production activation is not proven.**

Evidence:

- Uploaded archive: `C:\Users\ADMIN\Desktop\HRMS_latest.zip`
- SHA-256: `B9AE3848FEAEAA0BCA2A72258AD56CD333C412DC630569B94BBE30A1BC30B622`
- Size: 6,657,089 bytes
- Files: 554, all below `HRMS_Inventory_V4/`
- There are zero project-root entries for `API/...`, `app/Models/...`, `app/Views/...`, or `HRMS_Assets/...`.
- Examples: `HRMS_Inventory_V4/Models/HRMS/HRMSEmployeeModel.php` should be `app/Models/HRMS/HRMSEmployeeModel.php`; `HRMS_Inventory_V4/Views/Hrms/pages/attendance/daily.php` should be `app/Views/Hrms/pages/attendance/daily.php`.
- The archive contains the current core Employee Directory/Daily Attendance controller, model, and view contents, but direct extraction at the website root cannot replace the active files because of both the wrapper and missing `app/` segment.
- The archive's `Config/HRMS_Routes.php` is stale relative to this workspace and was intentionally excluded from the corrected ZIP.

This proves a deployment-package path defect. It does not prove the exact hashes currently executing on production because the server was not accessed.

## 3. Root cause table

| Issue | Actual production root cause | Fix in current source/package | Live verification |
|---|---|---|---|
| Employee Directory HTTP 500 | **Not established without the production response/log/stack.** Confirmed persistence blocker: direct extraction of the supplied ZIP cannot replace the active controller/model/view paths. | Repackage the locally passing Directory controller, guarded model, base-model portable fetch, and active view at exact CodeIgniter paths. | **NOT RUN** by user request. Local page HTTP 200; data HTTP 200 with 19 rows. |
| Daily Attendance shows 26/26 but no rows | **The exact production rendering failure is not established.** Screenshot confirms external sync HTTP 403 and an empty body. The uploaded archive contains the corrected fallback view but cannot place it at the active path when directly extracted. | Deploy the active `attendance/daily.php` at the correct path. It always loads HRMS-owned daily data after optional external-sync failure and preserves last good rows only for an inconsistent empty-row/positive-count response. | **NOT RUN** on production. Local page HTTP 200; API returned 26 rows/26 filtered, no-match returned 0/0, clear restored 26. |
| Self Check-In POST HTTP 403 | The production filter/body was not captured, so the server-side failure layer is **not proven**. A matching source defect is confirmed: the active My Profile view sent GPS/photo `FormData` without the application's CSRF token/header, which can be rejected before the controller when production CSRF is enabled. | Render the current CSRF name/hash into the page; add it to JSON and multipart writes and to `X-CSRF-TOKEN`/`X-CSRF-HASH`; refresh rotated values without changing successful API payload shapes. | **NOT RUN** on production. Local rendered page exposes a non-empty token; model transaction/file path passed. |
| HRMS footer logo HTTP 404 | **Confirmed:** active shell requested `Efactor-logo.png`; repository file is `EFactor-logo.png`. Linux paths are case-sensitive. | Correct active shell URL and include the case-exact asset. | **NOT RUN** on production; source/path check PASS locally. |

## 4. Self Check-In failure-layer evidence

### Production screenshot request

| Layer | Result |
|---|---|
| HTTP response | 403 Forbidden |
| Evidence file created | Unknown — production storage was not accessed |
| Attendance event row | Unknown — production database was not accessed |
| Punch row | Unknown — production database was not accessed |
| Daily row created/updated | Unknown — production database was not accessed |
| Transaction rolled back | Unknown — production logs/database were not accessed |

The browser's generic message instead of the controller's JSON business message is consistent with a pre-controller HTML/empty 403 response, but this is supporting evidence rather than a claimed production fact.

### Controlled localhost regression

Run ID: `HRMS_LIVE_TEST_20260901_20260903051001`

| Layer | Result |
|---|---|
| Evidence file created | **YES**, in `files/users/217/hrms/attendance/evidence/2026/09/` |
| Attendance event row | **YES**, id 28 |
| Punch row | **YES**, id 197 |
| Daily row | **YES**, id 531 |
| Audit row | **YES**, id 980 |
| Transaction rollback | **NO**; transaction completed successfully |
| HTTP camera/GPS employee submission | **NOT RUN**; no disposable employee browser login was available |

## 5. Database status

**NO DB CHANGE REQUIRED**

No SQL was executed or included. The local schema already contains the optional daily-attendance evidence columns and `mobile_gps` punch source used by current code. The production schema was not inspected; do not import any `Databases/*.sql` from the uploaded archive. If a post-deployment request returns a database error, inspect the exact schema and log first.

## 6. Storage status

**STORAGE PATH PASS — localhost only**

Resolved pattern: `files/users/{factor_user_id}/hrms/attendance/evidence/{YYYY}/{MM}/...`

The local controlled write created a readable evidence file for Factor user 217 and removed it after verification. Production ownership/permissions were not tested, so no `chmod`, ownership, or server permission change is prescribed.

## 7. Files changed in this pass

| Path | Change | Before SHA-256 | After SHA-256 | Reason |
|---|---|---|---|---|
| `app/Views/Hrms/pages/index.php` | Modified | `6A1E0D4DE27E92F74C5327C8B1A5A5B0DE078A657DB772F9EAF2A3CEAF85674F` | `1F9D444D21A312F194B17E77ABC2E124539C5FBD6AB46F5B640A34E0C17C4F95` | Fix case-sensitive EFactor logo URL. |
| `app/Views/Hrms/pages/employees/details.php` | Modified | `031D8DE8F9126BFDC1311823F8EADF97211A2C6C4E66446DC0F2821316A8190A` | `35AC8EA25BCACF1A2039E243C7975A697F687209AFABFE2028864265C24A2B8F` | Apply the existing CSRF contract to My Profile/self-service writes and GPS/photo punch. |
| `tests/hrms/hrms_server_deploy_audit_20260903.php` | Added | Missing | `ED301C48B4AB93CD840D6CEB3968DB3E651426E7634ACDB176D62DC882783B07` | Repeatable read-only source/route/path/PHP 7.4 compatibility checks. |
| `tests/hrms/check_employee_details_inline_js.js` | Added | Missing | `CA4711CDD0ED8D07021E366B25216A4DDFA1921B4E14685983A17AAEEEC3E31A` | Parse the active details-page inline JavaScript. |
| `docs/hrms/HRMS_CODEX_LIVE_FIX_DEPLOY_MANIFEST_20260903.md` | Added | Missing | `F02533509684C9F7279CE223E9E61B65FA62355F8E57A8098771A804ECAE4359` | Exact deploy paths, file hashes, exclusions, and safe sequence. |
| `docs/hrms/HRMS_CODEX_LIVE_PRODUCTION_FIX_REPORT_20260903.md` | Added | Missing | Self | This investigation report. |
| `HRMS_CODEX_LIVE_FIX_DEPLOY_20260903.zip` | Added | Missing | `D0E4446D280E1A0927E55FD06C16C1149698A4ED0E6D6DC016F9E27D2FA19B01` | Minimal path-correct runtime deployment package. |

No Recruitment, Exit, Appraisals, Payroll, Finance, Assets, Tracking, shared-authentication, route, or database files were modified in this pass.

## 8. Deployment package contents

The corrected ZIP contains exactly 13 files. Its top-level entries are only `API/`, `app/`, and `HRMS_Assets/`; all archive-vs-source SHA-256 comparisons passed.

1. `API/V1/HRMS/HRMSEmployeesApiController.php`
2. `API/V1/HRMS/HRMSAttendanceApiController.php`
3. `API/V1/HRMS/HRMSSelfAttendanceApiController.php`
4. `app/Models/HRMS/HRMSBaseModel.php`
5. `app/Models/HRMS/HRMSEmployeeModel.php`
6. `app/Models/HRMS/HRMSSelfAttendanceModel.php`
7. `app/Views/Hrms/pages/index.php`
8. `app/Views/Hrms/pages/employees/list.php`
9. `app/Views/Hrms/pages/employees/details.php`
10. `app/Views/Hrms/pages/attendance/daily.php`
11. `app/Config/HRMS_Storage.php`
12. `app/Services/HRMS/HRMSStorageService.php`
13. `HRMS_Assets/images/EFactor-logo.png`

## 9. Server actions

1. Back up the 13 exact live destination files.
2. Extract `HRMS_CODEX_LIVE_FIX_DEPLOY_20260903.zip` at the CodeIgniter project root with paths preserved and no extra wrapper.
3. Compare live SHA-256 values with `HRMS_CODEX_LIVE_FIX_DEPLOY_MANIFEST_20260903.md`.
4. Invalidate OPcache/reload the applicable PHP service from the hosting panel, then hard-refresh once.
5. Re-run the exact affected requests. If any fails, capture its response body and matching CodeIgniter/PHP log before making a database or permission change.

No configuration/permission change is currently proven necessary.

## 10. Test execution

| Test | Result |
|---|---|
| Read-only deploy/source audit | **PASS**, 0 failures |
| PHP lint on all packaged PHP files and new PHP test | **PASS** |
| PHP 7.4 static syntax/API token scan | **PASS** |
| Exact PHP 7.4.33 runtime | **NOT RUN**; installed CLI is PHP 8.2.31 |
| Employee Details inline JavaScript parse | **PASS**, 1 executable script block |
| Authenticated localhost Employee Details render | **PASS**, HTTP 200, CSRF name/hash present, punch URL present |
| Employee Directory localhost page/data | **PASS**, HTTP 200, 19 rows |
| Daily Attendance localhost data | **PASS**, 26/26 rows; 0/0 no-match; clear restores 26 |
| Self-attendance local model transaction/storage | **PASS** |
| Broader localhost smoke | **PARTIAL**: Dashboard, Directory, Daily, Monthly, Requests, Payroll, Field Operations passed; My Profile API without explicit target returned 422 |
| Production login/request/browser verification | **NOT RUN** by explicit user request |

Machine-readable localhost evidence: `writable/logs/hrms_live_regression_20260901/report_20260903051001.json`.

## 11. Test cleanup

| Artifact | Cleanup |
|---|---|
| Attendance event id 28 | Removed by exact brand/user/id match |
| Punch id 197 | Removed by exact brand/user/id match |
| Daily attendance id 531 | Removed by exact brand/user/id match |
| User-owned evidence file | Removed by exact generated path |
| Local synthetic input JPEG | Removed from the exact run-specific test-log path |
| Local authenticated test cookie | Removed from the exact harness cookie path |
| Audit id 980 | Retained by design as immutable local audit evidence |

Post-cleanup counts: events 0, punches 0, daily rows 0; all matched the pre-run baseline. No production records or files were created, changed, or deleted.

## 12. External/report-only findings

- Field Operations requests to `/API/V1/Tracking/...` return HTTP 401. This is a separate Tracking authentication/integration issue and was not changed.
- Daily Attendance external sync returns HTTP 403. The corrected Daily view treats this integration failure as non-fatal and still loads HRMS-owned rows; the external endpoint/permission owner was not changed.
- The browser `Permissions policy violation: unload is not allowed` message is browser-policy noise and is not the cause of the three HRMS failures.
- A separate profile-related GET in the screenshot returns 403, but its full route/response was not captured. It was not guessed at or changed.

## 13. Remaining issues

1. Production active-file hashes and OPcache state remain unverified.
2. The original production Employee Directory exception/stack remains unavailable.
3. Production Daily Attendance JSON and console execution remain unavailable.
4. Production Self Check-In response body/log/database/storage state remains unavailable.
5. Exact PHP 7.4.33 runtime verification remains unavailable locally.
6. Final production acceptance must remain pending until the corrected ZIP is deployed and the exact live requests pass.

No files or folders should be deleted automatically. If a server-side `HRMS_Inventory_V4/` folder exists from an earlier extraction, first confirm it is an unused accidental staging tree, then archive/remove it through the normal deployment process.
