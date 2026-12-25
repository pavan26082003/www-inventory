# HRMS Attendance — Postman Live Demo (Local)

| Meta | Value |
| ---- | ----- |
| **Purpose** | Postman → local mock → HRMS Daily Attendance Refresh |
| **Mock** | `tests/hrms/attapi_e2e_mock_server.php` on `http://127.0.0.1:8765` |
| **Primary employee** | Harish Kumar — `factor_user_id=1002`, `EMP002` |
| **Demo date** | `2026-08-25` |

---

## Prerequisites

1. **Mock server** running on port **8765**.
2. **HRMS local dev** with `ENVIRONMENT !== 'production'`.
3. **`ATTENDANCE_API_BASE_URL` empty** — HRMS auto-falls back to `http://127.0.0.1:8765` (see below).
4. Logged into HRMS with `attendance.daily` **edit/manage** permission.

### Local HRMS Attendance API resolution

| Condition | Base URL used |
| --------- | ------------- |
| `ATTENDANCE_API_BASE_URL` set | That value (always) |
| Production + empty env | **Not configured** — sync fails |
| Non-production + empty env | **`http://127.0.0.1:8765`** (local mock fallback) |

Implementation: `AttendanceApiClient::allowLocalDevMockFallback()` — never active when `ENVIRONMENT === 'production'`.

---

## Demo sequence

### Step 1 — Start mock server

```powershell
cd "C:\Program Files\Ampps\www"
php -S 127.0.0.1:8765 tests/hrms/attapi_e2e_mock_server.php
```

Leave this terminal open.

---

### Step 2 — Reset mock

**Postman**

```http
POST http://127.0.0.1:8765/__mock/reset
```

**Expected**

```json
{ "success": true, "message": "Mock reset" }
```

> Mock-control routes (`/__mock/*`) work even if a previous test left `force_http >= 400`.

---

### Step 3 — POST raw attendance events

**Postman**

```http
POST http://127.0.0.1:8765/__mock/configure
Content-Type: application/json
```

**Body** (copy from `tests/hrms/postman_live_demo_harish_payload.json`):

```json
{
  "mode": "ok",
  "force_http": 0,
  "invalid_json": false,
  "events": [
    {
      "event_id": 300101,
      "event_uid": "POSTMAN-HARISH-20260825-IN",
      "factor_user_id": 1002,
      "factor_brand_id": "1",
      "factor_branch_id": 1,
      "device_uid": "POSTMAN-TEST-DEVICE",
      "device_user_code": "EMP002",
      "event_at": "2026-08-25T09:04:00+05:30",
      "event_type": "check_in",
      "verification_method": "fingerprint"
    },
    {
      "event_id": 300102,
      "event_uid": "POSTMAN-HARISH-20260825-OUT",
      "factor_user_id": 1002,
      "factor_brand_id": "1",
      "factor_branch_id": 1,
      "device_uid": "POSTMAN-TEST-DEVICE",
      "device_user_code": "EMP002",
      "event_at": "2026-08-25T18:15:00+05:30",
      "event_type": "check_out",
      "verification_method": "fingerprint"
    }
  ]
}
```

**Expected**

```json
{ "success": true, "message": "Mock configured" }
```

---

### Step 4 — Verify what HRMS will GET

```http
GET http://127.0.0.1:8765/api/v1/attendance/events?brand_id=1&branch_id=1&date=2026-08-25&factor_user_id=1002&limit=500
```

**Expected:** two Harish events — `09:04` check_in, `18:15` check_out.

---

### Step 5 — Refresh HRMS Daily Attendance

1. Open **HRMS → Attendance → Daily Attendance**.
2. Select **date = 2026-08-25**, **branch = 1**.
3. Click **Refresh**.

**UI flow**

```text
POST /hrms/admin/attendance/external-sync
  → GET mock /api/v1/attendance/events
  → import/upsert punches + daily row
  → GET /hrms/admin/attendance/daily-data
  → render
```

**Expected row:** Harish / EMP002 — check-in ~**09:04 AM**, check-out ~**06:15 PM**, HRMS-calculated work/late/OT/status.

---

### Step 6 — Verify acknowledgement

```http
GET http://127.0.0.1:8765/__mock/acks
```

Confirm HRMS sent `processed` acknowledgements for the two events.

---

### Step 7 — Repeat Refresh (idempotency)

Refresh Daily Attendance again (same `event_uid` values).

**Expected:** no duplicate punches; one daily row per employee/date; sync shows `updated_count` rather than new duplicates.

---

## Optional — Direct HRMS API (debug)

Requires browser session cookie `ci_session` and attendance permissions.

```http
POST http://localhost/hrms/admin/attendance/external-sync?date=2026-08-25&branch_id=1&factor_user_id=1002
X-Requested-With: XMLHttpRequest
Accept: application/json
Cookie: ci_session=PASTE_FROM_BROWSER
```

```http
GET http://localhost/hrms/admin/attendance/daily-data?date=2026-08-25&branch_id=1&search=Harish&limit=500
X-Requested-With: XMLHttpRequest
Accept: application/json
Cookie: ci_session=PASTE_FROM_BROWSER
```

Main demo path remains: **Postman configure → browser Refresh**.

---

## Read-only DB checks

### Mapped employee

```sql
SELECT id, employee_code, display_name, factor_user_id, brand_id, status
FROM hrms_users
WHERE brand_id = 1 AND factor_user_id = 1002 AND status = 'active';
```

### Imported punches

```sql
SELECT id, punch_type, punch_time, external_punch_id, device_identifier
FROM hrms_attendance_punches
WHERE brand_id = 1
  AND user_id = (SELECT id FROM hrms_users WHERE brand_id = 1 AND factor_user_id = 1002 LIMIT 1)
  AND DATE(punch_time) = '2026-08-25'
ORDER BY punch_time;
```

Expected `external_punch_id` values:

- `attendance_device_db_POSTMAN-HARISH-20260825-IN`
- `attendance_device_db_POSTMAN-HARISH-20260825-OUT`

### Daily attendance row

```sql
SELECT attendance_date, check_in_at, check_out_at, work_minutes, late_minutes,
       overtime_minutes, status, source
FROM hrms_daily_attendance
WHERE brand_id = 1
  AND user_id = (SELECT id FROM hrms_users WHERE brand_id = 1 AND factor_user_id = 1002 LIMIT 1)
  AND attendance_date = '2026-08-25';
```

### Duplicate punch check

```sql
SELECT external_punch_id, COUNT(*) AS cnt
FROM hrms_attendance_punches
WHERE brand_id = 1
  AND external_punch_id LIKE 'attendance_device_db_POSTMAN-HARISH-20260825-%'
GROUP BY external_punch_id
HAVING cnt > 1;
```

Expected: **no rows**.

---

## Recovery after forced-error tests

If E2E tests set `force_http: 503` on the mock:

```http
POST http://127.0.0.1:8765/__mock/reset
```

Then re-run Step 3 configure. Control routes are never blocked by forced HTTP simulation.

---

## Other known test employees (do not create new records)

| Name | factor_user_id | Code |
| ---- | -------------- | ---- |
| Harish Kumar | 1002 | EMP002 |
| Rahul Kumar | 9103 | EMP003 |
| Neha Reddy | 74 | EMP004 |
| Meena Iyer | 9104 | EMP006 |

---

## Production safety

- Production **requires** explicit `ATTENDANCE_API_BASE_URL`.
- Local fallback **never** runs when `ENVIRONMENT === 'production'`.
- `/__mock/*` routes exist **only** in the test mock script under `tests/hrms/`.
- Production Attendance contract unchanged: `GET health`, `GET events`, `POST acknowledge`.

---

## Demo data cleanup (optional)

The demo uses stable UIDs `POSTMAN-HARISH-20260825-IN/OUT`. Re-running sync **upserts** — it does not duplicate.

To remove demo punches/daily row after a session (read-only verification first):

```sql
-- Verify first
SELECT id, external_punch_id FROM hrms_attendance_punches
WHERE brand_id = 1 AND external_punch_id LIKE 'attendance_device_db_POSTMAN-HARISH-20260825-%';

-- Optional cleanup (only if you inserted via this demo)
DELETE FROM hrms_attendance_punches
WHERE brand_id = 1 AND external_punch_id LIKE 'attendance_device_db_POSTMAN-HARISH-20260825-%';

DELETE FROM hrms_daily_attendance
WHERE brand_id = 1 AND attendance_date = '2026-08-25'
  AND user_id = (SELECT id FROM hrms_users WHERE brand_id = 1 AND factor_user_id = 1002 LIMIT 1);
```

Reset mock state: `POST http://127.0.0.1:8765/__mock/reset`

---

## PASS checklist

```text
[ ] Mock /__mock/reset → 200
[ ] Mock /__mock/configure → 200
[ ] Configure works after prior force_http error (reset first)
[ ] GET /events returns Harish pair
[ ] GET /health → healthy
[ ] HRMS resolves http://127.0.0.1:8765 when env empty (non-production)
[ ] Daily Attendance Refresh imports row
[ ] Second Refresh → no duplicate punches
[ ] GET /__mock/acks shows processed acknowledgements
```

---

*See also: `HRMS_ATTENDANCE_POSTMAN_DAILY_UPDATE_GUIDE.md` for full contract and troubleshooting.*
