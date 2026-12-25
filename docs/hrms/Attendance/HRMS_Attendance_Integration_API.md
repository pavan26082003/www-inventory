# HRMS Attendance Integration API

External face-recognition clients call HRMS. HRMS remains the employee authority. `attendance_db` stores linked users, encrypted face templates and operational punches.

## Authentication

Header (preferred):

```http
X-HRMS-Attendance-Integration-Token: <inbound_token>
```

Also accepted:

```http
Authorization: Bearer <inbound_token>
X-HRMS-Attendance-Token: <inbound_token>
```

Configure in `app/Config/HRMS_AttendanceService.local.php` (never commit):

- `inbound_token` (preferred) or fallback `token`
- optional `allowed_brands`
- optional `scopes`

Service tokens do **not** impersonate HRMS administrators.

## New integration routes

Base: `/api/v1/hrms/attendance/integration`

| Method | URL | Purpose |
|--------|-----|---------|
| GET | `/health` | Attendance DB health |
| GET | `/employees` | Paginated employee list + registration/face flags |
| GET | `/employees/{id}` | Employee detail |
| GET | `/employees/{id}/status` | Registration + face status |
| POST | `/employees/{id}/register` | Idempotent HRMS → attendance_db sync |
| GET | `/employees/{id}/face` | Face enrollment metadata (no descriptors) |
| POST | `/employees/{id}/face` | Enroll / replace face |
| DELETE | `/employees/{id}/face` | Revoke face |
| POST | `/verify` | Server-side face match |
| POST | `/punches` | Check-in / check-out with trusted recognition |
| GET | `/punches` | Raw punch retrieval |
| GET | `/daily` | Daily attendance rows |
| GET | `/monthly` | Monthly aggregate |

Query/body always include `brand_id` (Factor `BR…`). Branch-scoped write/match actions also require `branch_id` (`BH…`).

## Face enrollment descriptor format

Validated by `AttendanceFaceEnrollment`:

```json
{
  "consent_confirmed": true,
  "replace": false,
  "samples": [
    [ /* 128 floats */ ],
    [ /* 128 floats */ ],
    [ /* 128 floats */ ]
  ]
}
```

Rules:

- exactly 3 samples
- each sample = 128 finite floats, `|v| <= 10`, non-zero vector norm
- samples must be mutually similar (≥ 96 similarity score)
- encrypted at rest; responses never return stored descriptors
- **liveness detection is not implemented**

## Punch contract

```json
{
  "brand_id": "BR…",
  "branch_id": "BH…",
  "consent_confirmed": true,
  "punch_type": "check_in",
  "event_id": "device-unique-id",
  "event_at": "2026-11-10 09:05:00",
  "device_uid": "device-lab-01",
  "descriptor": [ /* 128 floats */ ]
}
```

- Server verifies descriptor inside brand/branch before saving
- `recognized=true` alone is rejected
- Optional `hrms_employee_id` may only confirm the server match
- Duplicate `event_id` is idempotent (`duplicate: true`)

## Existing admin / browser APIs (still valid)

These remain session-authenticated for HRMS UI and are **not** the device integration path:

- `GET/POST/DELETE hrms/admin/attendance/employees/{id}/…` (`AttendanceEmployeeApiController`)
- `GET/POST hrms/admin/attendance/face-test/…` (local/staging terminal only)
- `GET hrms/admin/attendance/daily-data`, `monthly-data`, `external-sync`, …

## Attendance User ID 73 note

Staging tests historically used Attendance user `73` mapped to HRMS employee `3222` (`employee_code` `HRMS-3222`). Registry identity is explicit (`identity_source=hrms` + `external_user_id` + synthetic code). Do not match by name/email alone. If a restore/swap creates conflicting rows, reconcile mappings before enroll/punch.

## Postman

- Collection: `tests/postman/HRMS_Attendance_Integration.postman_collection.json`
- Environment: `tests/postman/HRMS_Attendance_Integration.postman_environment.json`

### Test first (order)

1. Unauthorized token rejection
2. Integration health
3. List employees
4. Get employee + registration status
5. Register / sync (idempotent)
6. Face status
7. Invalid enrollment payload rejection
8. Invalid verify descriptor rejection
9. (Authorized staging only) enroll / verify / punch with real descriptors
10. Duplicate punch replay
11. List punches
12. Daily + monthly
13. Cross-brand rejection
