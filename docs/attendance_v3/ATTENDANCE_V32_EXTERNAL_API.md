# HRMS Attendance V3.2 — External Bearer API

V3.3 adds profile photos, face-image retrieval, enrollment revocation, and raw punch history. Use `docs/attendance_v3/ATTENDANCE_V33_EXTERNAL_API.md` for the current route list. The token value did not change.

External Face Attendance applications call HRMS with one static Bearer token. The token is an application grant for one Factor brand and one Factor branch. It is not an HRMS user, not an Owner session, and not a device key.

Browser admin routes still use the HRMS session cookie. Device routes still use device id, key, nonce, and timestamp. Those credentials were not removed.

## Token setup (local only)

1. On the HRMS server, open `writable/attendance-external-api/tokens.local.txt`.
2. Copy the `primary` value into the external application's private backend configuration.
3. Do not put that value in `.env`, frontend JavaScript, Git, logs, or this guide.
4. The PHP config stores only SHA-256 hashes. Incoming tokens are hashed and compared with `hash_equals()`.
5. The token does not expire. To replace it, generate at least 32 bytes with `random_bytes()`, store the new plaintext only in the external backend and in the local token file, and replace `token_sha256` in `app/Config/AttendanceExternalApi.php`.
6. Set `enabled` to false on a token, or set the master `enabled` flag to false, to revoke access. There is no token-generation endpoint.
7. `writable/attendance-external-api/.htaccess` denies web access to that folder. Do not upload `tokens.local.txt` to production unless you intend that server to hold the plaintext copy. The production config file needs the hash, not the plaintext.

The initial token is scoped to brand `BR26W3Z5V8AD` and branch `BH26NDX76FG5`. A request cannot change that scope. `brand_id` or `branch_id` query values that differ from the token are rejected with `403 OUT_OF_SCOPE`.

A second local hash, `face-app-read-only`, has only `employees.read` and `attendance.read`. It exists so permission denial can be tested. Do not give that credential to the face application.

Additional independently scoped tokens can be added later as more entries in `$tokens`. This release does not add a token-management UI or database table.

## Authorization header

```http
Authorization: Bearer YOUR_FIXED_API_TOKEN
Accept: application/json
```

The filter reads `Authorization`, then `HTTP_AUTHORIZATION`, then `REDIRECT_HTTP_AUTHORIZATION`, then `apache_request_headers()`. `index.php` copies `REDIRECT_HTTP_AUTHORIZATION` into `HTTP_AUTHORIZATION` before CodeIgniter boots. The root `.htaccess` copies a present Authorization header into the request environment without changing routing.

Production calls must use HTTPS. `localhost`, `127.0.0.1`, `::1`, `.local`, and `.test` are exempt so local Ampps can be tested. Every other host receives `403 HTTPS_REQUIRED`.

## Error envelope

```json
{
  "success": false,
  "message": "Invalid API access token.",
  "error_code": "INVALID_API_TOKEN",
  "data": []
}
```

| Situation | HTTP | error_code |
|---|---|---|
| Missing header | 401 | `MISSING_API_TOKEN` |
| Wrong scheme | 401 | `MALFORMED_API_TOKEN` |
| Unknown token | 401 | `INVALID_API_TOKEN` |
| Token or master switch disabled | 403 | `API_TOKEN_DISABLED` or `EXTERNAL_API_DISABLED` |
| Permission missing | 403 | `PERMISSION_DENIED` |
| Client brand or branch override | 403 | `OUT_OF_SCOPE` |
| Employee outside the token branch | 404 | `EMPLOYEE_NOT_IN_SCOPE` |
| Validation | 422 | `VALIDATION_FAILED` or a specific code |
| Rate limit | 429 | `RATE_LIMITED` |

Responses are JSON. These routes do not redirect to the HRMS login page.

## Routes

Base path: `https://efactor.tech/api/v1/hrms/attendance`

| Method | Path | Permission |
|---|---|---|
| GET | `/employees` | `employees.read` |
| GET | `/employees/{hrms_employee_id}` | `employees.read` |
| POST | `/employees/{hrms_employee_id}/register` | `employees.register` |
| POST | `/employees/{hrms_employee_id}/face` | `face.enroll` |
| POST | `/face/verify` | `face.verify` |
| POST | `/punch` | `attendance.punch` |
| GET | `/records` | `attendance.read` |

`{hrms_employee_id}` is the HRMS employee id. It is not the Attendance user id.

Standard limit is 60 requests per minute per token. Face enroll, verify, and punch share a separate limit of 20 per minute. Counters are files under `writable/attendance-external-api/rate/` and store the token id, not the secret.

### GET /employees

Query: `employee_id`, `employee_code`, `search`, `status`, `face_enrolled`, `page`, `limit` (max 100).

Uses the existing attendance employee directory. Results are forced to the token brand and branch. The payload includes identity, department, designation, employment status, registration, enrollment status, and photo availability. It does not include descriptors, image bytes, or protected admin image URLs.

### GET /employees/{id}

Returns one directory record for an employee in the token branch. An unknown or other-branch id returns 404 with a generic scope message.

### POST /employees/{id}/register

Calls the existing Attendance registration service. Repeating it does not create another Attendance user when the employee is already registered. The HRMS id remains the mapping key (`HRMS-{id}`).

### POST /employees/{id}/face

```json
{
  "consent_confirmed": true,
  "replace": false,
  "samples": [
    {"descriptor": [128], "image": "data:image/jpeg;base64,..."}
  ]
}
```

The body must contain exactly three samples. Each descriptor is 128 finite numbers. Identical descriptors are rejected. Each image must be a `data:image/jpeg;base64,` URL no larger than 2 MB. Windows paths, UNC paths, and `file://` values are rejected. The whole body must be 8 MB or smaller.

`consent_confirmed` must be JSON `true`. The employee must already be registered in Attendance and belong to the token branch. `replace: false` returns 409 `ENROLLMENT_EXISTS` when an active enrollment is present and does not write a new one. `replace: true` uses the existing enrollment service, which retires the previous active enrollment instead of silently overwriting it. Storage and template encryption stay in that service. The response returns enrollment metadata only.

### POST /face/verify

```json
{"consent_confirmed": true, "descriptor": [128]}
```

Uses the existing branch-scoped matcher. A match returns the HRMS employee, Attendance user, distance, timestamp, and a `verification_reference`. `punch_recorded` is always false. No attendance row is written.

Descriptor comparison is not liveness detection. A compromised client can replay a previously captured descriptor. The punch path still rejects recognition evidence older than 90 seconds, but verify itself does not consume a one-time challenge. Do not treat a verify result as proof that a live person is at the camera.

### POST /punch

```json
{
  "consent_confirmed": true,
  "punch_type": "check_in",
  "client_event_id": "unique-event-identifier",
  "descriptor": [128]
}
```

`punch_type` is `check_in` or `check_out`. The server recognizes the face and ignores any client-supplied employee id (`422 CLIENT_IDENTITY_REJECTED` if one is sent). The existing punch service validates the active device `hrms-face-attendance`, duplicate `client_event_id`, and check-in/check-out state, then syncs HRMS Daily Attendance. An unmatched face does not write a punch.

### GET /records

Query: `from`, `to` (`YYYY-MM-DD`, required, maximum 31 days), optional `employee_id`, `page`, `limit`.

Returns stored `hrms_daily_attendance` rows for the token branch, labeled `record_type: daily_summary`. Fields include employee identity, check-in, check-out, status, work minutes, and source. Missing days are not invented. This is not the raw punch-event history. Raw events remain on the device punches API.

## What was left unchanged

- `/hrms/admin/attendance/employees` and the admin register, face, photo, and daily attendance routes still require an HRMS session.
- `/api/v1/hrms/attendance/device/employees`, `/verify`, `/punch`, and `/punches` still require device credentials.
- CSRF is excluded only for the seven new paths plus the existing device prefix. It is not disabled globally.
- No Factor, Control Center, ERP, Inventory, or Tracking files were changed.
- No database migration was added.

## Factor authorization

This codebase has no Factor HTTP client that a machine token can use without an HRMS user session. `FactorAuthorizationService` reads Factor tables directly, which this integration must not do. The external API therefore fails closed to the brand and branch written in the token config, and every employee lookup is checked against `hrms_users` for that pair. It does not invent Factor user permissions. If the Factor module grant is later revoked, disable the token in `AttendanceExternalApi.php`. The static token will not discover that revocation by itself.
