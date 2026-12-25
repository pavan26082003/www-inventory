# Attendance V3 API Audit

**Scope:** Read-only audit of the latest local HRMS Attendance V3 implementation.  
**Date:** 2026-11-11  
**Source of truth:** `app/Config/HRMS_Routes.php`, `API/V1/HRMS/*Attendance*`, `app/Services/HRMS/Attendance/*`  
**No controllers, routes, schema, or data were modified.**

---

## 1. Findings summary

| Topic | Result |
|---|---|
| Proposed URL `GET /hrms/admin/attendance/employee-directory` | **Missing** — HTTP **404** verified |
| Working employee directory URL | `GET /hrms/admin/attendance/employees/{hrmsEmployeeId}/directory` — HTTP **401** without session (route exists) |
| Auth model | Browser HRMS session (`ci_session`) + `X-Requested-With: XMLHttpRequest`; brand/branch come from session context, not query params |
| Face JPEG storage root | `files/attendance/Face_Recognition/` |
| DB image paths | Relative to that root, e.g. `BR26…/BH26…/3222/enroll/2/s1.jpg` |
| Direct public image access | HTTP **403** verified |
| Production external device punch APIs | **Not registered** as inbound device endpoints; local Face Attendance Test is the recognition/punch surface |
| Encrypted templates in directory API | **Never returned**; only encrypted blobs via separately authorized `face-templates/sync` |

---

## 2. Investigation: employee-directory 404

### Proposed (does not exist)

```
GET http://localhost/index.php/hrms/admin/attendance/employee-directory
```

- **HTTP 404** verified without authentication.
- No matching `$routes->…` entry in `HRMS_Routes.php`.
- Not renamed elsewhere; no alias under `api/v1/hrms/…`.

### Actual registered route

```
GET http://localhost/index.php/hrms/admin/attendance/employees/(:num)/directory
```

Example for employee 3222:

```
GET http://localhost/index.php/hrms/admin/attendance/employees/3222/directory
```

- Controller: `Api\V1\HRMS\AttendanceEmployeeApiController::directory`
- Service: `AttendanceEmployeeRegistry::directoryEntry`
- Unauthenticated probe: HTTP **401** `Session expired. Please sign in again.` (proves the route is registered)

**Recommendation for Insomnia:** use the per-employee directory URL above. Do **not** add a duplicate `employee-directory` route unless product intentionally wants a list endpoint (none exists today).

---

## 3. Employee 3222 / Attendance user 1 (local data)

| Field | Value |
|---|---|
| HRMS employee ID | 3222 |
| Attendance user ID | 1 |
| Employee code (HRMS business) | `PMS-DEMO-SALES-EX2` (via directory API from `hrms_users`) |
| Attendance surrogate code | `HRMS-3222` |
| Display name | Ananya Kapoor |
| Brand | `BR26W3Z5V8AD` |
| Branch | `BH26NDX76FG5` |
| Mapping | `hrms_external_employee_mappings` `attendance_system` → external `1` ↔ HRMS `3222` |
| Face enrollment | Active enrollment id `2`, 3 samples |
| Profile photo relpath | `BR26W3Z5V8AD/BH26NDX76FG5/3222/profile/photo_….jpg` |
| Enrollment JPEG relpaths | `…/3222/enroll/2/s{1,2,3}.jpg` under Face_Recognition |

### API that returns the consolidated employee + attendance + face status

`GET /hrms/admin/attendance/employees/3222/directory`

Returns (structure):

- `hrms_employee_id`, `employee_code`, `display_name`
- `brand_id`, `branch_id`, department/designation/status
- `attendance.registered`, `attendance.attendance_user_id`, `attendance.attendance_status`
- `photo.has_photo`, `photo.relative_path`, `photo.protected_url`
- `face_enrollment.enrolled`, `status`, `enrollment_id`, `sample_count`, `enrolled_at`
- `face_enrollment.images[]` with `relative_path`, `protected_url`, dimensions, sha256

**Does not return:** plaintext descriptors, encryption keys, or decrypted biometric templates.

Related read-only endpoints:

- `…/status` — registration + face enrollment flags
- `…/face` — face metadata only
- `…/face-image/{1|2|3}` — JPEG bytes (auth required)
- `…/photo` — profile JPEG bytes (auth required)

---

## 4. JPEG storage verification

| Check | Result |
|---|---|
| Physical root | `C:\Program Files\Ampps\www\files\attendance\Face_Recognition\` |
| Service | `AttendanceJpegStorage::root()` |
| DB paths | Relative brand/branch/employee paths (no absolute Windows paths) |
| Files on disk for 3222 | enroll/2/s1–s3.jpg + profile photo present |
| Protected GET | `/hrms/admin/attendance/employees/3222/face-image/1` (session) |
| Direct URL | `/files/attendance/Face_Recognition/.../s1.jpg` → **HTTP 403** |

---

## 5. Recognition and punch APIs

### Local / staging Face Attendance Test (HRMS browser admin)

| Action | Method | URL |
|---|---|---|
| Health | GET | `/hrms/admin/attendance/face-test/health` |
| Recognize | POST | `/hrms/admin/attendance/face-test/verify` |
| Check In / Out | POST | `/hrms/admin/attendance/face-test/punch` (`punch_type`: `check_in` \| `check_out`) |

Guards (from `HRMSFaceAttendanceTestController` + services):

- HRMS session + face enroll / settings permission
- Face test enabled (local/staging scope)
- Single selected Factor branch in session
- Fresh server-side recognition on every punch (browser cannot pick employee id)
- Device must exist in `attendance_devices` for brand/branch (`hrms-face-attendance`)
- Duplicate same-day action → idempotent `duplicate: true`
- Wrong brand/branch identity rejected
- Optional recognition age window (~90s) against replayed `recognized_at`
- Successful punches import into HRMS Daily Attendance

**Audience:** local/staging HRMS administrators — **not** a production external device API.

### Production-style inbound device punch APIs

**Not present** in current routes. Prior inbound `/attendance/integration/*` clients were removed. Device/event ingestion currently uses admin-triggered sync helpers (`external-sync`, `device-db-sync` / `face-sync/run`) under HRMS session auth.

**This audit did not fire Check In/Out punches.**

---

## 6. Auth / headers (all Attendance admin JSON APIs)

| Item | Requirement |
|---|---|
| Cookie | `ci_session=<LOCAL_SESSION_COOKIE>` |
| Header | `X-Requested-With: XMLHttpRequest` |
| Header | `Accept: application/json` |
| JSON writes | `Content-Type: application/json` |
| Multipart photo | `multipart/form-data` field `photo` |
| Brand / branch | Taken from authenticated HRMS session context (not required as query params on V3 employee APIs) |
| CSRF | Browser UI may send `X-CSRF-TOKEN`; include if your local shell enforces it |

Typical unauthenticated JSON result: HTTP **401** with `{"success":false,"message":"Session expired. Please sign in again."}`

---

## 7. Verification legend used in inventory

| Code | Meaning |
|---|---|
| **HTTP** | Probed with an actual HTTP request during this audit |
| **ROUTE** | Confirmed registered in `HRMS_Routes.php` + controller method exists |
| **SVC** | Behavior confirmed from service/controller source (no HTTP call this audit) |
| **UNTESTED** | Registered but not exercised in this audit |

HTTP probes performed without a live session cookie (except where noted as public deny):

| URL | Status |
|---|---|
| `…/attendance/employee-directory` | **404** |
| `…/attendance/employees/3222/directory` | **401** |
| `…/attendance/db-health` | **401** |
| `…/attendance/employees/3222/status` | **401** |
| `…/attendance/employees/3222/face` | **401** |
| `…/attendance/face-test/health` | **401** |
| `…/attendance/daily-data` | **401** |
| Direct Face_Recognition JPEG URL | **403** |

Authenticated **200** for `db-health` was previously confirmed by the team with a live session; this audit did not reuse session cookies.
