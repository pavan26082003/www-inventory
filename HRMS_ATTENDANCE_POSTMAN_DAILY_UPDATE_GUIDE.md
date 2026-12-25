# HRMS Attendance Sync → Daily Attendance Update — Postman Guide

| Meta | Value |
| ---- | ----- |
| **Purpose** | Exact Postman procedure to prove a raw Attendance punch reaches HRMS and updates Daily Attendance |
| **Audience** | You (hands-on UAT) and senior handoff |
| **Source inspected** | `AttendanceApiClient.php`, `HRMSAttendanceModel.php`, `HRMSAttendanceApiController.php`, `HRMS_Routes.php`, `app/Views/Hrms/pages/attendance/daily.php`, mock servers under `tests/hrms/` |
| **Production code changed** | **No** — documentation only |
| **Generated** | 2026-08-28 |

---

## 1. The two actions (read this first)

Daily Attendance does **not** accept raw punches directly. There are **two separate steps**:

### Action A — Make raw events available on the Attendance System

HRMS **pulls** events with:

```http
GET {ATTENDANCE_API_BASE_URL}/api/v1/attendance/events
```

There is **no** production `POST /api/v1/attendance/events` create endpoint in this project’s contract. You cannot “POST a punch to HRMS” and skip the Attendance API.

For local/Postman testing, use one of these **existing test mechanisms**:

| Method | When to use | How |
| ------ | ----------- | --- |
| **Existing-employees mock** (recommended for demo) | Quick visual test with real HRMS employees | Edit `tests/hrms/postman_existing_events.json`, run mock on port **8766** |
| **ATTAPI E2E mock** | Scenario/negative tests, dynamic events | Run mock on port **8765**, POST to `/__mock/configure` |
| **Real Attendance team API** | Staging/production integration | Their ops team inserts device punches; you only GET events |

### Action B — Tell HRMS to sync those events

After events exist on the Attendance side:

```http
POST /hrms/admin/attendance/external-sync?date=YYYY-MM-DD&branch_id=…
```

Then verify:

```http
GET /hrms/admin/attendance/daily-data?date=YYYY-MM-DD&branch_id=…
```

**Summary:** Put events on the Attendance API (Action A) → call HRMS `external-sync` (Action B) → read `daily-data` / UI.

---

## 2. Current architecture

```text
Attendance Device / Hardware
        ↓
Attendance System (owns raw punches)
        ↓
GET /api/v1/attendance/events          ← HRMS pulls (AttendanceApiClient)
        ↓
POST /hrms/admin/attendance/external-sync   ← you trigger in Postman
        ↓
factor_user_id → hrms_users mapping
        ↓
hrms_attendance_punches (upsert by external_punch_id)
        ↓
hrms_daily_attendance (upsert + rule calculation)
        ↓
GET /hrms/admin/attendance/daily-data
        ↓
Daily Attendance UI (app/Views/Hrms/pages/attendance/daily.php)
```

### What HRMS calculates (not the Attendance API)

After raw punches are imported, `upsertDailyAttendance()` runs `calculateRuleBasedAttendance()` using shift + organization rules:

- Check-in / check-out display times  
- Work minutes  
- Late minutes  
- Early leave  
- Overtime  
- Daily status (`present`, `late`, `missed_punch`, etc.)

Attendance must send **raw punches only** (`event_at`, `event_type`, identity fields).

---

## 3. Environment variables (server-side)

Read by `AttendanceApiClient` and `HRMSAttendanceModel` — set on the **HRMS server**, not in Postman for the Attendance API token when using the HRMS proxy health endpoint.

| Variable | Purpose | Default in code |
| -------- | ------- | --------------- |
| `ATTENDANCE_API_BASE_URL` | Base URL of external Attendance API | empty → sync fails with “not configured” |
| `ATTENDANCE_API_TOKEN` | Bearer token for Attendance API | empty → no `Authorization` header sent |
| `ATTENDANCE_API_TIMEOUT` | HTTP timeout (seconds) | `15` (clamped 1–120) |
| `ATTENDANCE_API_BATCH_SIZE` | Default `limit` for event fetch | `500` (clamped 1–5000) |
| `HRMS_DB_TIMEZONE` | Normalize `event_at` to local wall clock | falls back to `Asia/Kolkata` |

Example local `.env` / server config for mock testing:

```env
ATTENDANCE_API_BASE_URL=http://127.0.0.1:8766
ATTENDANCE_API_TOKEN=
ATTENDANCE_API_TIMEOUT=15
ATTENDANCE_API_BATCH_SIZE=500
HRMS_DB_TIMEZONE=Asia/Kolkata
```

---

## 4. Postman collection variables

Create a Postman **Environment** (do not commit secrets):

| Variable | Example | Notes |
| -------- | ------- | ----- |
| `attendance_api_base_url` | `http://127.0.0.1:8766` | Mock or real Attendance API |
| `attendance_api_token` | *(empty for local mock)* | Bearer token if Attendance API requires it |
| `hrms_base_url` | `http://localhost` | Your AMPPS site root |
| `brand_id` | `1` | Sent to Attendance API as query `brand_id`; must match `factor_brand_id` on events |
| `branch_id` | `1` | Optional filter |
| `attendance_date` | `2026-08-30` | `YYYY-MM-DD` |
| `factor_user_id` | `1002` | Replace with a real mapped employee |
| `limit` | `500` | |
| `ci_session` | *(paste after browser login)* | HRMS session cookie value |

### Known test employees (existing mock fixture)

From `tests/hrms/postman_existing_events.json`:

| Employee | `factor_user_id` | `employee_code` | HRMS `user_id` |
| -------- | ---------------- | --------------- | -------------- |
| Harish Kumar | `1002` | EMP002 | 3 |
| Rahul Kumar | `9103` | EMP003 | 4 |
| Neha Reddy | `74` | EMP004 | 5 |
| Meena Iyer | `9104` | EMP006 | 7 |

Always confirm mapping in your database before demoing:

```sql
SELECT id, employee_code, display_name, factor_user_id, external_user_id, brand_id, status
FROM hrms_users
WHERE brand_id = 1 AND status = 'active'
  AND (factor_user_id = 1002 OR external_user_id = 1002);
```

---

## 5. Step 0 — Start the local Attendance mock (Action A setup)

### Option 1 — Existing employees mock (port 8766)

**Terminal:**

```bash
php -S 127.0.0.1:8766 tests/hrms/postman_existing_mock_server.php
```

**Populate / change events:** edit `tests/hrms/postman_existing_events.json` (array under `"events"`).  
There is **no POST create-event API** on this mock — only file edit + server restart (or edit while server runs; file is read per request).

**View acknowledgements received from HRMS:**

```http
GET http://127.0.0.1:8766/__mock/acks
```

### Option 2 — ATTAPI E2E mock (port 8765, dynamic scenarios)

**Terminal:**

```bash
php -S 127.0.0.1:8765 tests/hrms/attapi_e2e_mock_server.php
```

**Configure events (test-only route, not part of production contract):**

```http
POST http://127.0.0.1:8765/__mock/configure
Content-Type: application/json

{
  "mode": "ok",
  "events": [
    {
      "event_id": 300001,
      "event_uid": "POSTMAN-1002-20260830-IN",
      "factor_user_id": 1002,
      "factor_brand_id": "1",
      "factor_branch_id": 1,
      "device_uid": "POSTMAN-TEST-01",
      "event_at": "2026-08-30T09:05:00+05:30",
      "event_type": "check_in"
    },
    {
      "event_id": 300002,
      "event_uid": "POSTMAN-1002-20260830-OUT",
      "factor_user_id": 1002,
      "factor_brand_id": "1",
      "factor_branch_id": 1,
      "device_uid": "POSTMAN-TEST-01",
      "event_at": "2026-08-30T18:10:00+05:30",
      "event_type": "check_out"
    }
  ]
}
```

Set HRMS `ATTENDANCE_API_BASE_URL=http://127.0.0.1:8765` when using this mock.

### Gap statement

If neither mock nor a real Attendance staging API is available, **you cannot complete Action A through Postman alone** without editing a mock JSON file or calling `/__mock/configure`. The production Attendance contract defines only GET events + POST acknowledge + GET health.

---

## 6. Postman requests (exact)

Replace `{{hrms_base_url}}`, IDs, and dates with your environment values.

---

### Request 1 — Attendance API health

| Field | Value |
| ----- | ----- |
| **Method** | `GET` |
| **URL** | `{{attendance_api_base_url}}/api/v1/attendance/health` |
| **Headers** | `Accept: application/json` |
| | `Authorization: Bearer {{attendance_api_token}}` *(omit if token empty)* |
| **Auth** | Bearer token to Attendance API only |
| **Expected HTTP** | `200` |
| **PASS** | Body has `"success": true` and status healthy |
| **Common failures** | Connection refused → mock not running; `401` → wrong token |

**Example response:**

```json
{
  "success": true,
  "service": "attendance",
  "status": "healthy",
  "message": "POSTMAN_HRMS_EXISTING mock healthy",
  "data": { "service": "attendance", "status": "healthy" }
}
```

**Optional HRMS-side proxy** (uses server env, no Attendance token in Postman):

```http
GET {{hrms_base_url}}/hrms/admin/attendance/external-health
Cookie: ci_session={{ci_session}}
X-Requested-With: XMLHttpRequest
Accept: application/json
```

Requires HRMS permission: `attendance.daily` → **view**.

---

### Request 2 — Attendance API raw events (Action A verify)

| Field | Value |
| ----- | ----- |
| **Method** | `GET` |
| **URL** | `{{attendance_api_base_url}}/api/v1/attendance/events` |
| **Query** | `brand_id={{brand_id}}` |
| | `branch_id={{branch_id}}` *(optional)* |
| | `date={{attendance_date}}` |
| | `factor_user_id={{factor_user_id}}` *(optional)* |
| | `limit={{limit}}` |
| **Headers** | Same as Request 1 |
| **Expected HTTP** | `200` |
| **PASS** | `data.events` (or `data` as array) contains your test punches |

**Full example URL:**

```http
GET http://127.0.0.1:8766/api/v1/attendance/events?brand_id=1&branch_id=1&date=2026-08-30&factor_user_id=1002&limit=500
```

#### Required raw event fields (HRMS validation)

Validated in `HRMSAttendanceModel::normalizeAttendanceApiEvents()`:

| Field | Required | Notes |
| ----- | -------- | ----- |
| `event_id` | Yes | Positive integer; also accepted as `id` |
| `event_uid` | Yes | Stable forever for that physical punch |
| `factor_user_id` | Yes | Maps to `hrms_users.factor_user_id` (fallback: `external_user_id`) |
| `factor_brand_id` | Yes | Must match query `brand_id` / external company mapping |
| `device_uid` | Yes | Device identifier |
| `event_at` | Yes | ISO-8601 with timezone, e.g. `2026-08-30T09:05:00+05:30` |
| `event_type` | Optional | `check_in`, `check_out`, `punch`, etc. |
| `factor_branch_id` | Optional | Branch context |

**Common failure responses from Attendance API:**

| HTTP / body | Meaning |
| ----------- | ------- |
| Connection error | Mock/API down |
| `401` / Unauthorized | Bad bearer token |
| `success: false` | HRMS client throws; sync fails |
| Empty `events` | Wrong date/branch/filter or fixture not loaded |

---

### Request 3 — HRMS external sync (Action B)

| Field | Value |
| ----- | ----- |
| **Method** | `POST` |
| **URL** | `{{hrms_base_url}}/hrms/admin/attendance/external-sync` |
| **Query** | `date={{attendance_date}}` |
| | `branch_id={{branch_id}}` *(optional)* |
| | `factor_user_id={{factor_user_id}}` *(optional)* |
| | `sync_mode=manual` *(optional; default `manual`)* |
| | `limit={{limit}}` *(optional)* |
| **Body** | **None required** — controller reads GET/POST params via `getGetPost()` |
| **Headers** | `Accept: application/json` |
| | `X-Requested-With: XMLHttpRequest` |
| | `Cookie: ci_session={{ci_session}}` |
| **Auth** | Active HRMS session (mapped website user) |
| **Permission** | `attendance.daily` → **manage** OR **edit** |
| **Expected HTTP** | `200` |
| **PASS** | `success: true`, `imported_count` and/or `updated_count` > 0 for mapped employee |

**Full example:**

```http
POST http://localhost/hrms/admin/attendance/external-sync?date=2026-08-30&branch_id=1
Accept: application/json
X-Requested-With: XMLHttpRequest
Cookie: ci_session=PASTE_YOUR_SESSION_VALUE
```

**Example success response** (`HRMSAttendanceApiController::sync_external_attendance` → `hrmsJsonSuccess`):

```json
{
  "success": true,
  "message": "Attendance API sync completed. Received 2, valid 2, imported 2, updated 0, unmatched 0, failed 0.",
  "data": {
    "transport": "http_api",
    "source_code": "attendance_device_db",
    "sync_mode": "manual",
    "brand_id": 1,
    "date_from": "2026-08-30",
    "date_to": "2026-08-30",
    "rows_received": 2,
    "rows_valid": 2,
    "imported_count": 2,
    "updated_count": 0,
    "unmatched_count": 0,
    "failed_count": 0,
    "acknowledged_count": 2,
    "partial_failure": false,
    "companies": [ { "external_company_id": "1", "status": "completed", "...": "..." } ]
  }
}
```

**Common failure responses:**

| HTTP | Message (typical) | Cause |
| ---- | ----------------- | ----- |
| `403` | HRMS access denied… | Not logged in / user not mapped to HRMS |
| `403` | Permission error | Missing `attendance.daily` manage/edit |
| `422` | Attendance API is not configured… | `ATTENDANCE_API_BASE_URL` empty |
| `422` | No active attendance company mapping… | Missing `hrms_external_company_mappings` *(fallback: brand_id as external company)* |
| `422` | Attendance API sync failed… | Remote API error; see `data.errors` |
| `500` | Attendance API sync failed: … | Non-production may include exception detail |

**Alternate route alias** (same controller):

```http
POST {{hrms_base_url}}/api/v1/hrms/attendance/external-sync?date=…
```

---

### Request 4 — HRMS Daily Attendance data (verify)

| Field | Value |
| ----- | ----- |
| **Method** | `GET` |
| **URL** | `{{hrms_base_url}}/hrms/admin/attendance/daily-data` |
| **Query** | `date={{attendance_date}}` |
| | `branch_id={{branch_id}}` |
| | `department_id=` *(optional)* |
| | `search=` *(optional — employee name/code)* |
| | `limit=500` |
| **Headers** | Same session headers as Request 3 |
| **Permission** | `attendance.daily` → **view** |
| **Expected HTTP** | `200` |
| **PASS** | Employee row shows updated punch times and calculated fields |

**Example:**

```http
GET http://localhost/hrms/admin/attendance/daily-data?date=2026-08-30&branch_id=1&search=Harish&limit=500
Cookie: ci_session=…
X-Requested-With: XMLHttpRequest
Accept: application/json
```

**Fields that prove the row updated** (from `getDailyAttendanceRows()`):

| JSON field | Meaning |
| ---------- | ------- |
| `user_id` | HRMS internal employee id |
| `employee_code` | e.g. EMP002 |
| `display_name` | Employee name |
| `check_in_at` | Raw datetime `YYYY-MM-DD HH:MM:SS` |
| `check_out_at` | Raw datetime |
| `check_in_display` | UI formatted, e.g. `09:05 AM` |
| `check_out_display` | UI formatted, e.g. `06:10 PM` |
| `work_minutes` | Calculated by HRMS rules |
| `late_minutes` | Calculated vs shift/grace |
| `overtime_minutes` | Calculated by HRMS rules |
| `status` | e.g. `present`, `late`, `missed_punch` |
| `source` | `device` after external sync |

**Example row snippet:**

```json
{
  "user_id": 3,
  "employee_code": "EMP002",
  "display_name": "Harish Kumar",
  "check_in_at": "2026-08-30 09:05:00",
  "check_out_at": "2026-08-30 18:10:00",
  "check_in_display": "09:05 AM",
  "check_out_display": "06:10 PM",
  "work_minutes": 485,
  "late_minutes": 5,
  "overtime_minutes": 10,
  "status": "late",
  "source": "device"
}
```

> **Do not hardcode** `work_minutes` / `late_minutes` / `status` in your PASS criteria unless you know the employee’s shift and grace rules. Assert punch times and that calculated fields are non-null / consistent with policy.

---

## 7. HRMS authentication in Postman

HRMS endpoints use **`requireHrmsAjaxLogin()`** — the main website user must be mapped to an **active** row in `hrms_users` with login permission.

There is **no dedicated JSON login API** documented for HRMS attendance in this codebase. Practical approach:

### Method A — Browser cookie → Postman (recommended)

1. Log in to the main ERP site in Chrome/Edge (same origin as HRMS).
2. Open HRMS → Daily Attendance once (confirms HRMS access works).
3. DevTools → **Application** → **Cookies** → copy `ci_session` value (`app/Config/App.php`: `sessionCookieName = 'ci_session'`).
4. In Postman → request → **Headers**:
   - `Cookie: ci_session=PASTE_VALUE`
   - `X-Requested-With: XMLHttpRequest`
   - `Accept: application/json`
5. Or Postman **Cookies** manager for your `hrms_base_url` domain.

### Method B — Postman Interceptor / Sync cookies

Enable cookie sync from the browser for the same domain.

### CSRF

Current config: **`csrf_protection = false`** in `app/Config/App.php`. HRMS attendance AJAX calls in `daily.php` do **not** send a CSRF header today.

If CSRF is enabled later (`Config\Security.php`: token `rise_csrf_token`, header `X-CSRF-TOKEN`, cookie `rise_csrf_cookie`):

1. After login, read cookie `rise_csrf_cookie` or page meta token.
2. Add header `X-CSRF-TOKEN: <token>` on **POST** `external-sync`.
3. Match the cookie + header pair from the same session.

### Permissions checklist

| Endpoint | Permission |
| -------- | ---------- |
| `POST external-sync` | `attendance.daily` **manage** or **edit** |
| `GET daily-data` | `attendance.daily` **view** |
| `GET external-health` | `attendance.daily` **view** |

---

## 8. Complete working example

**Replace IDs** with values confirmed in your DB.

| Setting | Example value |
| ------- | ------------- |
| `factor_user_id` | `1002` (Harish Kumar) |
| `brand_id` | `1` |
| `branch_id` | `1` |
| `attendance_date` | `2026-08-30` |
| Mock | `8766` + edited JSON **or** `8765` + `/__mock/configure` |

### Canonical test events

```json
[
  {
    "event_id": 300001,
    "event_uid": "POSTMAN-1002-20260830-IN",
    "factor_user_id": 1002,
    "factor_brand_id": "1",
    "factor_branch_id": 1,
    "device_uid": "POSTMAN-TEST-01",
    "event_at": "2026-08-30T09:05:00+05:30",
    "event_type": "check_in"
  },
  {
    "event_id": 300002,
    "event_uid": "POSTMAN-1002-20260830-OUT",
    "factor_user_id": 1002,
    "factor_brand_id": "1",
    "factor_branch_id": 1,
    "device_uid": "POSTMAN-TEST-01",
    "event_at": "2026-08-30T18:10:00+05:30",
    "event_type": "check_out"
  }
]
```

### Execution order

1. Start mock server; load events (JSON edit or `/__mock/configure`).
2. Set HRMS env `ATTENDANCE_API_BASE_URL` to mock URL; restart PHP/Apache if needed.
3. `GET` Attendance health → PASS.
4. `GET` Attendance events → see 2 events.
5. `POST` HRMS `external-sync?date=2026-08-30&branch_id=1` → `imported_count: 2`.
6. `GET` HRMS `daily-data?date=2026-08-30&search=Harish` → check-in/out populated.
7. Open Daily Attendance UI for same date → row matches API.

### Verification table (example employee with 09:00–18:00 shift)

| Check | Expected |
| ----- | -------- |
| Employee mapped | Row for Harish Kumar / EMP002 |
| Check In | ~`09:05 AM` (from `event_at`) |
| Check Out | ~`06:10 PM` |
| Duplicate punch | No second row for same date |
| Worked minutes | HRMS-calculated (> 0 when in+out present) |
| Late | HRMS-calculated (likely > 0 if shift starts 09:00 and grace exhausted) |
| Overtime | HRMS-calculated per policy |
| Daily status | HRMS-calculated (`present` / `late` / etc.) |
| Punch source | `device` |

---

## 9. Idempotency test (run sync twice)

1. Complete the example flow once.
2. Run **the same** `POST external-sync` again (same date, same events, **same `event_uid`**).
3. Expected:
   - `imported_count` → `0` on second run (or lower)
   - `updated_count` → may increment (upsert)
   - Punch count in DB stays **2** (not 4)
   - One `hrms_daily_attendance` row per employee/date

**Idempotency key in DB:**

```text
external_punch_id = "attendance_device_db_" + event_uid
```

**Verify via sync response:**

```json
"imported_count": 0,
"updated_count": 2
```

**Verify via SQL:**

```sql
SELECT COUNT(*) AS punch_count
FROM hrms_attendance_punches
WHERE brand_id = 1
  AND user_id = 3
  AND external_punch_id IN (
    'attendance_device_db_POSTMAN-1002-20260830-IN',
    'attendance_device_db_POSTMAN-1002-20260830-OUT'
  );
-- Expected: 2 after any number of syncs with same event_uid
```

---

## 10. Negative tests (Postman)

Configure ATTAPI mock (`8765`) via `POST /__mock/configure` unless noted.

| Test | Mock / request setup | Expected HRMS behavior |
| ---- | -------------------- | ---------------------- |
| Unknown `factor_user_id` | Event with `factor_user_id: 919991999` | `unmatched_count` ↑; no random employee assigned; ack `unmatched` |
| Wrong `factor_brand_id` | `factor_brand_id: "99"` vs query `brand_id=1` | Event in `failed_count`; error mentions `factor_brand_id_mismatch` |
| Missing `event_uid` | Omit `event_uid` in mock event | `invalid_count` ↑; failed validation |
| Invalid timestamp | `event_at: "not-a-date"` | `invalid_count` ↑; `event_at` in error list |
| Duplicate `event_uid` changed | Same punch, **new** `event_uid` | **New punch row** — duplicates; proves UID must be stable |
| Attendance API down | Stop mock or configure `"force_http": 503` | Sync fails; `daily-data` still returns **last stored** HRMS data |
| Attendance API invalid JSON | Mock `"invalid_json": true` | Sync error; daily page unchanged |
| No HRMS session | Omit `ci_session` cookie | HTTP `403` access denied |
| No permission | User without attendance.daily edit | HTTP `403` permission error |

---

## 11. Safe DB verification queries (read-only)

Tables from `HRMSAttendanceModel` attendance map:

- `hrms_attendance_punches`
- `hrms_daily_attendance`
- `hrms_external_attendance_imports`
- `hrms_external_attendance_sync_runs`

### Mapped employee lookup

```sql
SELECT id, employee_code, display_name, factor_user_id, external_user_id
FROM hrms_users
WHERE brand_id = 1 AND status = 'active' AND factor_user_id = 1002;
```

### Imported punches

```sql
SELECT id, user_id, punch_type, punch_time, device_identifier, external_punch_id, punch_source
FROM hrms_attendance_punches
WHERE brand_id = 1
  AND user_id = 3
  AND DATE(punch_time) = '2026-08-30'
ORDER BY punch_time;
```

### Daily row

```sql
SELECT id, user_id, attendance_date, check_in_at, check_out_at,
       work_minutes, late_minutes, overtime_minutes, status, source
FROM hrms_daily_attendance
WHERE brand_id = 1 AND user_id = 3 AND attendance_date = '2026-08-30';
```

### Duplicate check by external punch id

```sql
SELECT external_punch_id, COUNT(*) AS cnt
FROM hrms_attendance_punches
WHERE brand_id = 1
  AND external_punch_id LIKE 'attendance_device_db_POSTMAN-1002-20260830-%'
GROUP BY external_punch_id
HAVING cnt > 1;
-- Expected: no rows
```

### External import audit

```sql
SELECT external_record_id, external_employee_id, import_status, error_message, check_in_time, check_out_time
FROM hrms_external_attendance_imports
WHERE brand_id = 1 AND external_record_id LIKE 'POSTMAN-1002-20260830-%'
ORDER BY id DESC;
```

---

## 12. Daily Attendance UI behavior (verified)

File: `app/Views/Hrms/pages/attendance/daily.php`

```text
Page load
    ↓
refreshAttendance()  (silent — no toast on first load)
    ↓
POST external-sync?date=…&branch_id=…
    ↓
GET daily-data?date=…&filters…
    ↓
Table + KPI cards render
```

| Behavior | Actual implementation |
| -------- | --------------------- |
| **Page load** | Calls `refreshAttendance({ showSuccessToast: false })` → sync then reload |
| **Refresh button** | Same flow with success/error toasts |
| **Date filter change** | Updates labels → calls **`loadData()` only** (GET daily-data) — **does not** auto-sync external API |
| **Branch in sync** | `collectSyncFilters()` passes selected `branch_id` to external-sync |
| **Concurrent refresh** | Guarded by `attendanceRefreshPromise` — overlapping refreshes coalesce |
| **Sync failure** | Toast warning; **`loadData()` still runs** — UI shows last HRMS data |

Endpoints injected server-side (`HRMSAttendanceApiController::attendanceEndpoints()`):

- `external_sync` → `hrms/admin/attendance/external-sync`
- `daily_data` → `hrms/admin/attendance/daily-data`
- `external_health` → `hrms/admin/attendance/external-health`

---

## 13. Troubleshooting

| Symptom | Likely cause | What to check |
| ------- | ------------ | ------------- |
| `Attendance API is not configured` | Missing `ATTENDANCE_API_BASE_URL` | Server `.env`, restart web server |
| `401` from Attendance API | Bad/missing bearer token | `ATTENDANCE_API_TOKEN` |
| `403` HRMS access denied | Session / HRMS user mapping | `ci_session`, `hrms_users.external_user_id` |
| `403` permission | Role missing attendance.daily edit | HRMS permissions for your user |
| Events empty on GET | Wrong date/branch or fixture | Mock JSON, query params |
| `unmatched_count` > 0 | Wrong `factor_user_id` | `hrms_users.factor_user_id` |
| `factor_brand_id_mismatch` | Event brand ≠ query `brand_id` | External company mapping |
| Check-in only, no check-out | Single event or `missed_punch` | Source events; `event_type` |
| Duplicate punches | Changed `event_uid` between syncs | Stable UID contract |
| `daily-data` unchanged | Wrong date/branch filter or sync failed | Sync response, SQL daily row |
| Times off by 5:30 | Timezone | `HRMS_DB_TIMEZONE`, ISO offset on `event_at` |
| `Another attendance sync is already running` | Concurrent sync lock | Wait; check `hrms_external_attendance_sync_runs` |

---

## 14. Senior handoff summary

### What we test

- Attendance API connectivity (`/health`, `/events`)
- Employee mapping via `factor_user_id`
- HRMS `external-sync` import pipeline
- Daily Attendance update (`daily-data` + UI)
- Duplicate protection (`event_uid` → `external_punch_id`)
- Acknowledgement back to Attendance API
- Failure handling when Attendance API is unavailable

### Architecture (one line)

**Attendance Device → Attendance HTTP API → HRMS external-sync → Daily Attendance**

### Important rule

Attendance sends **raw punches only**. HRMS calculates shift adherence, work duration, late, early departure, overtime, and attendance status.

### Security

- HTTPS in production  
- Bearer token stored server-side (`ATTENDANCE_API_TOKEN`)  
- Browser never calls Attendance API directly  
- No direct Attendance DB access from HRMS (HTTP path)  
- Shared identity = **`factor_user_id`**

### Test assets in repo

| Asset | Path |
| ----- | ---- |
| Postman collection | `tests/postman/HRMS_Attendance_Existing_Employees.postman_collection.json` |
| Existing-employees mock | `tests/hrms/postman_existing_mock_server.php` + `postman_existing_events.json` |
| E2E mock + runner | `tests/hrms/attapi_e2e_mock_server.php`, `attapi_e2e_runner.php` |
| API contract reference | `docs/hrms/Attendance/HRMS_Attendance_External_API_Contract.md` |

---

## 15. PASS / FAIL checklist

Use this when demonstrating to your senior:

```text
[ ] ATTENDANCE_API_BASE_URL configured on HRMS server
[ ] Mock or staging Attendance API running
[ ] GET /api/v1/attendance/health → success
[ ] GET /api/v1/attendance/events → expected raw events visible
[ ] hrms_users.factor_user_id confirmed for test employee
[ ] POST /hrms/admin/attendance/external-sync → success, imported/updated > 0
[ ] GET /hrms/admin/attendance/daily-data → check_in/check_out updated
[ ] Daily Attendance UI shows same row after Refresh
[ ] Second sync with same event_uid → no duplicate punches
[ ] Unknown factor_user_id → unmatched, no wrong employee row
[ ] (Optional) GET /__mock/acks → processed acknowledgements received
```

---

## 16. Related routes (reference)

| Method | HRMS path | Controller method |
| ------ | --------- | ----------------- |
| `POST` | `hrms/admin/attendance/external-sync` | `sync_external_attendance` |
| `GET` | `hrms/admin/attendance/external-health` | `attendance_api_health` |
| `GET` | `hrms/admin/attendance/daily-data` | `daily_data` |
| `GET` | `hrms/admin/page/daily-attendance` | Page shell |
| `POST` | `hrms/admin/attendance/recalculate-day` | Manual recalc (not part of default sync) |

Legacy **device DB** sync (`device-db-sync`, `face-sync/run`) is separate from this HTTP integration — do not use for the HTTP handoff demo.

---

*End of guide. No production code was modified.*
