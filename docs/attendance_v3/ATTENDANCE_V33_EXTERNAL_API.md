# HRMS Attendance V3.3 — External Bearer API

V3.4 makes brand and branch request parameters with an explicit integration grant. Use `docs/attendance_v3/ATTENDANCE_V34_EXTERNAL_API.md`. The token value did not change.

External Face Attendance applications call these routes with the existing static Bearer token. The token value in `app/Config/AttendanceExternalApi.php` was not changed. New permissions were added to the primary token only.

Local AMPPS base:

`http://localhost/index.php`

The URL must include `/index.php`. Without it, Apache returns the AMPPS HTML 404 page and CodeIgniter never runs.

No `ci_session` cookie and no CSRF token are required. Localhost HTTP is allowed. Any other host must use HTTPS.

## Headers

JSON requests:

```http
Authorization: Bearer YOUR_FIXED_TOKEN
Accept: application/json
```

POST and DELETE bodies also send `Content-Type: application/json`.

JPEG requests:

```http
Authorization: Bearer YOUR_FIXED_TOKEN
Accept: image/jpeg
```

## Permissions

| Permission | Used by |
|---|---|
| `employees.read` | Employee list and one employee |
| `employees.register` | Attendance registration |
| `employees.photo.read` | Profile photo |
| `face.read` | Enrollment status |
| `face.enroll` | Create or replace an enrollment |
| `face.images.read` | Sample metadata and JPEG bytes |
| `face.revoke` | Revoke an enrollment |
| `face.verify` | Descriptor verification |
| `attendance.punch` | Check-in and check-out |
| `attendance.read` | Daily attendance summaries |
| `attendance.punches.read` | Raw punch events |

The read-only local test token does not have the photo, image, revoke, enroll, verify, or punch permissions. A client cannot change the token's brand `BR26W3Z5V8AD` or branch `BH26NDX76FG5`.

Image reads are rate-limited with the other biometric operations and written to the application log with the token id, employee id, and sample number. The log does not contain the token or a file path. The enrollment audit table remains limited to enroll, replace, and revoke.

## Routes

| Method | Path | Permission |
|---|---|---|
| GET | `/api/v1/hrms/attendance/employees` | `employees.read` |
| GET | `/api/v1/hrms/attendance/employees/{id}` | `employees.read` |
| POST | `/api/v1/hrms/attendance/employees/{id}/register` | `employees.register` |
| GET | `/api/v1/hrms/attendance/employees/{id}/photo` | `employees.photo.read` |
| GET | `/api/v1/hrms/attendance/employees/{id}/face` | `face.read` |
| POST | `/api/v1/hrms/attendance/employees/{id}/face` | `face.enroll` |
| DELETE | `/api/v1/hrms/attendance/employees/{id}/face` | `face.revoke` |
| GET | `/api/v1/hrms/attendance/employees/{id}/face-images` | `face.images.read` |
| GET | `/api/v1/hrms/attendance/employees/{id}/face-images/{sample}` | `face.images.read` |
| POST | `/api/v1/hrms/attendance/face/verify` | `face.verify` |
| POST | `/api/v1/hrms/attendance/punch` | `attendance.punch` |
| GET | `/api/v1/hrms/attendance/records` | `attendance.read` |
| GET | `/api/v1/hrms/attendance/punches` | `attendance.punches.read` |

`{id}` is the HRMS employee id. `{sample}` is 1, 2, or 3.

### Employees

`GET http://localhost/index.php/api/v1/hrms/attendance/employees`

Params: `page`, `limit` (max 100), and optional `employee_id`, `employee_code`, `search`, `status`, `face_enrolled`.

Success **200** returns `data.employees` for the token branch. Descriptors, image bytes, and storage paths are not included.

When the token has `face.images.read`, each active enrollment sample is listed in `face.images` with `sample_index`, `mime_type`, `width`, `height`, `byte_size`, and `url`. The URL is the protected face-image route and does not contain the token. A token without that permission still receives enrollment status, with `face.images` empty. An employee who is not enrolled also has `face.images: []`.

`photo.available` is true only when a managed profile photo exists. `photo.url` is added only when that photo exists and the token has `employees.photo.read`. Local links use `http://localhost/index.php/...`. Production links for `efactor.tech` use `https://efactor.tech/...`. Any other Host is not copied into the link.

`GET http://localhost/index.php/api/v1/hrms/attendance/employees/3302`

Success **200** returns one employee, registration state, and enrollment state, including the same `photo` and `face.images` fields as the list. Unknown or other-branch ids return **404** `EMPLOYEE_NOT_IN_SCOPE`.

`POST http://localhost/index.php/api/v1/hrms/attendance/employees/3302/register`

Body: `{}`

Repeating registration does not create a second Attendance user.

### Photos and face images

`GET http://localhost/index.php/api/v1/hrms/attendance/employees/3302/photo`

Success **200** is the stored image with `Cache-Control: no-store`. Missing photo is **404** JSON `PHOTO_NOT_FOUND`, not an HTML page. Employee 3302 currently has no managed profile photo.

`GET http://localhost/index.php/api/v1/hrms/attendance/employees/3302/face`

Success **200** returns enrollment id, status, sample count, and enrolled time. It does not return sample bytes or storage paths.

`GET http://localhost/index.php/api/v1/hrms/attendance/employees/3302/face-images`

Success **200** returns `data.samples` with `sample_index`, `mime_type`, `width`, `height`, and `byte_size`.

`GET http://localhost/index.php/api/v1/hrms/attendance/employees/3302/face-images/1`

Success **200** is `image/jpeg` with `Cache-Control: no-store`. A sample outside 1–3 is **422**. A missing sample is **404** JSON `FACE_IMAGE_NOT_FOUND`.

### Enrollment changes

`POST http://localhost/index.php/api/v1/hrms/attendance/employees/3302/face`

```json
{
  "consent_confirmed": true,
  "replace": false,
  "samples": [
    {"descriptor": [], "image": "data:image/jpeg;base64,REPLACE"},
    {"descriptor": [], "image": "data:image/jpeg;base64,REPLACE"},
    {"descriptor": [], "image": "data:image/jpeg;base64,REPLACE"}
  ]
}
```

Each descriptor needs 128 finite numbers. Each image must be a JPEG data URL. Windows paths are rejected. `replace: false` returns **409** when an enrollment already exists.

`DELETE http://localhost/index.php/api/v1/hrms/attendance/employees/3302/face`

```json
{"confirm": true, "reason": "Employee requested removal of biometric enrollment"}
```

This reuses the existing revocation service. The reason must be 8–250 characters. Do not send this for employee 3302 unless revocation is intended.

### Verification, punch, and history

`POST http://localhost/index.php/api/v1/hrms/attendance/face/verify`

```json
{"consent_confirmed": true, "descriptor": []}
```

A match returns employee mapping, distance, and `verification_reference`. `punch_recorded` is false. Descriptor matching is not liveness detection.

`POST http://localhost/index.php/api/v1/hrms/attendance/punch`

```json
{
  "consent_confirmed": true,
  "punch_type": "check_in",
  "client_event_id": "evt-example-0001",
  "descriptor": []
}
```

`punch_type` is `check_in` or `check_out`. A client-supplied employee id is **422** `CLIENT_IDENTITY_REJECTED`. The same `client_event_id` is ignored as a duplicate by the existing punch service.

`GET http://localhost/index.php/api/v1/hrms/attendance/records?from=2026-11-11&to=2026-11-11&employee_id=3302&page=1&limit=50`

Returns calculated Daily Attendance rows labeled `daily_summary`. The range cannot exceed 31 days. Missing days are not invented.

`GET http://localhost/index.php/api/v1/hrms/attendance/punches?from=2026-11-11&to=2026-11-11&employee_id=3302&page=1&limit=50`

Returns raw punch events labeled `punch_event`. Optional params: `event_type` (`check_in` or `check_out`) and `device_id`. This is not the daily summary.

## Errors

| Situation | HTTP | error_code |
|---|---|---|
| Missing token | 401 | `MISSING_API_TOKEN` |
| Invalid token | 401 | `INVALID_API_TOKEN` |
| Permission missing | 403 | `PERMISSION_DENIED` |
| Other brand or branch | 403 | `OUT_OF_SCOPE` |
| Employee outside the token branch | 404 | `EMPLOYEE_NOT_IN_SCOPE` |
| Validation | 422 | `VALIDATION_FAILED` or a specific code |

## Deployment files

- `app/Config/AttendanceExternalApi.php`
- `app/Config/HRMS_Routes.php`
- `app/Config/Rise.php`
- `app/Services/HRMS/Attendance/AttendanceExternalAuthService.php`
- `API/V1/HRMS/AttendanceExternalApiController.php`

No database migration is required. Do not upload `writable/attendance-external-api/tokens.local.txt`.

## Limitations

The static token does not learn about a later Factor module revocation. Disable it in the config if that grant is removed. Descriptor comparison does not prove a live capture. A successful duplicate-punch write and an authorized revocation were not executed, because both would change employee 3302.
