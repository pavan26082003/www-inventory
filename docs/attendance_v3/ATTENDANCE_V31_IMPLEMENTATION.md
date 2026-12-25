# Attendance V3.1 — Employee directory and device APIs

Local Ampps source. PHP runtime on Apache is 8.2.31 (`C:\Program Files\Ampps\php82`). Code stays compatible with PHP 7.4 typed signatures already used by Attendance V3. Attendance V3 data was not rebuilt. Employees 3222 and 3302, their enrollments, and the 2026-11-11 punches were not overwritten.

JPEG root remains `C:\Program Files\Ampps\www\files\attendance\Face_Recognition\`. Direct HTTP to that folder returns 403.

## Routes

Admin routes require the existing HRMS session cookie and `X-Requested-With: XMLHttpRequest`.

| Method | Path | Purpose |
| --- | --- | --- |
| GET | `/hrms/admin/attendance/employees` | Paginated directory |
| GET | `/hrms/admin/attendance/employees/{id}/directory` | Existing single-employee directory |
| GET | `/hrms/admin/attendance/employees/{id}/photo` | Protected profile JPEG |
| GET | `/hrms/admin/attendance/employees/{id}/face-image/{sample}` | Protected enrollment JPEG |
| GET | `/hrms/admin/attendance/devices` | Device list, no secrets |
| POST | `/hrms/admin/attendance/devices` | Provision device, secret once |
| POST | `/hrms/admin/attendance/devices/{id}/rotate-credential` | Rotate secret |
| POST | `/hrms/admin/attendance/devices/{id}/revoke` | Revoke device |

Device routes do not accept an administrator session as authentication.

| Method | Path |
| --- | --- |
| GET | `/api/v1/hrms/attendance/device/employees` |
| POST | `/api/v1/hrms/attendance/device/verify` |
| POST | `/api/v1/hrms/attendance/device/punch` |
| GET | `/api/v1/hrms/attendance/device/punches` |

Headers: `X-Attendance-Device-Id`, `X-Attendance-Device-Key`, `X-Attendance-Nonce` (unique, 8–128 chars), `X-Attendance-Timestamp` (unix seconds, ±120s). HTTPS is required when the host is not localhost, 127.0.0.1, `*.local`, or `*.test`.

## Files

- `API/V1/HRMS/AttendanceEmployeeApiController.php` — bulk directory and admin device provisioning
- `API/V1/HRMS/AttendanceDeviceApiController.php` — device sync, verify, punch, history
- `app/Services/HRMS/Attendance/AttendanceEmployeeRegistry.php` — `directoryList`
- `app/Services/HRMS/Attendance/AttendanceDeviceAuthService.php` — provision, rotate, revoke, nonce, rate limit
- `app/Services/HRMS/Attendance/AttendanceFaceTestService.php` — reused matcher
- `app/Services/HRMS/Attendance/AttendanceFacePunchService.php` — reused punch writer
- `app/Controllers/HRMS/HRMSBaseController.php` — device API skips the session redirect and uses device credentials
- `app/Config/HRMS_Routes.php`
- `app/Config/Rise.php` — CSRF exclude for the device API prefix
- `writable/sql/attendance_v3/03_attendance_v31_device_credentials.sql`

## Authorization

`brand_id` and `branch_id` query parameters filter an already authorized scope. A requested brand that is not the session brand is rejected. A branch-scoped session cannot request another branch. A company-wide session that supplies a branch is checked with `FactorAuthorizationService::listAuthorizedBranches` (existing Factor HTTP/service integration, not a new Factor SQL client in the attendance controller). Device responses use only the brand and branch stored on the device row.

## Directory response

```json
{
  "success": true,
  "message": "Attendance employees loaded.",
  "data": {
    "total": 53,
    "page": 1,
    "limit": 50,
    "employees": [
      {
        "hrms_employee_id": 3302,
        "attendance_user_id": 2,
        "employee_code": "EMP-2026-0010",
        "name": "kiran babu",
        "department": "",
        "designation": "",
        "employment_status": "active",
        "brand_id": "BR26W3Z5V8AD",
        "branch_id": "BH26NDX76FG5",
        "attendance_registered": true,
        "attendance_status": "active",
        "face_enrolled": true,
        "photo": {"relative_path": null, "protected_url": null},
        "face": {
          "enrollment_id": 6,
          "sample_count": 3,
          "enrolled_at": "<from face_enrollments>",
          "images": []
        }
      }
    ]
  }
}
```

Photo and image URLs are set only when the file exists. Employees with no Attendance user stay in the list with `attendance_registered: false` and `attendance_user_id: null`. Descriptors are not included.

Employee 3222 is Attendance user 1, same brand and branch, and is included by the same query.

## Device examples

Provision (admin session) returns `device_key` once. Later GET `/hrms/admin/attendance/devices` returns `credential_hint` and `has_credential` only.

Device employee sync:

```json
{
  "success": true,
  "message": "Device attendance employees loaded.",
  "data": {
    "brand_id": "BR26W3Z5V8AD",
    "branch_id": "BH26NDX76FG5",
    "total": 49,
    "page": 1,
    "limit": 50,
    "employees": []
  }
}
```

A client-supplied `brand_id=BRWRONG00001` on that URL was ignored. HTTP 200 on 2026-11-11 still returned the device brand and branch, including employees 3222 and 3302. The body did not contain `descriptor_encrypted`.

Verify (enrolled-template probe, not a live camera frame) HTTP 200:

```json
{
  "success": true,
  "message": "Face match completed.",
  "data": {
    "matched": true,
    "status": "matched",
    "hrms_employee_id": 3302,
    "attendance_user_id": 2,
    "face_distance": 0,
    "verification_reference": "AVR-…",
    "limitations": {
      "descriptor_only": true,
      "liveness_claimed": false
    }
  }
}
```

Distance 0 is expected when the probe is the stored template itself. That does not prove a new camera capture. Descriptor matching does not claim presentation-attack or liveness detection. Nonce and timestamp rejection stop replay of the HTTP request, not a replay of a face image.

Punch with `hrms_employee_id` in the body returns HTTP 422 and does not write an event. A real check-in still requires a fresh descriptor, `consent_confirmed: true`, `punch_type` of `check_in` or `check_out`, and `client_event_id`. The server runs recognition again and then `AttendanceFacePunchService`. A previous verify response is not accepted as identity.

## SQL

`03_attendance_v31_device_credentials.sql` adds credential columns and `attendance_device_nonces` / `attendance_device_rate_limits` only when missing. On this machine those objects already exist. It does not drop punches, users, or enrollments.

Secrets are stored with `password_hash`. Rate limit is 60 authenticated requests per device per minute.

## Tests actually run on 2026-11-11

`php tests/hrms/attendance_v31_directory_device_verify.php` — 22 passed, 0 failed.

`php tests/hrms/attendance_v31_http_probe.php` — 11 passed, 0 failed.

Covered: directory rows for 3222 and 3302, search, face-enrolled filter, wrong brand, wrong branch, pagination, unenrolled employees retained, device provision, auth, bad key, nonce replay, revoke, HTTP device employee sync, HTTP history read (2 punches for 3302 on 2026-11-11 via `device_id=hrms-face-attendance`), HTTP verify of the stored 3302 template, HTTP rejection of a client employee id, protected JPEG 401 without a session, direct JPEG URL 403.

Not run, so not claimed:

- Admin bulk `GET /hrms/admin/attendance/employees` through a browser session. The service query was executed. Unauthenticated HTTP to that route returned 401.
- A live camera capture.
- Check-in or check-out through the new device punch route. Event count stayed 4 and the 3302 daily row for 2026-11-11 stayed 1.

Test devices `v31-test-*` and `v31-http-*` were revoked after the runs.

## Deploy

The running tree already contains these files. On another V3 host:

1. Copy the files listed above. Do not replace `attendance_db` or the Face_Recognition folder.
2. Run `03_attendance_v31_device_credentials.sql` against `attendance_db`.
3. Confirm Apache can read the updated `HRMSBaseController.php` (opcache revalidation is enough on this Ampps host).
4. Sign in to HRMS and `POST /hrms/admin/attendance/devices` for the kiosk brand and branch. Store the returned key outside the repository.
5. Point the kiosk at the four `/api/v1/hrms/attendance/device/*` routes with the headers above.

Offline template download is not implemented. It would need a separate device key-wrap design before any decrypted descriptor leaves the server.
