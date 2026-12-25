# HRMS Attendance External API Contract

## Role

The external Attendance API is a **raw punch/event source only**.

It does **not** decide Present / Absent / Late / Leave / Holiday / OT.
Those classifications stay inside HRMS Daily Attendance (shifts, policies, leave, calendar).

## Data flow

```text
Browser Daily Attendance UI
   → HRMS /hrms/admin/attendance/daily-data (and Refresh → external-sync)
      → AttendanceApiClient (server-side only)
         → attendance-filter-api GET /api/v1/attendance
      → flatten nested records to punch rows
      → upsert hrms_attendance_punches (idempotent via external_punch_id)
      → upsertDailyAttendance (organization rule engine)
      → monthly summary rollup
   → render Daily Attendance from HRMS tables
```

Monthly Attendance / reports / payroll must consume HRMS daily rows, not call the external API.

## URL resolution (domain-independent)

Implemented in `AttendanceApiRuntime::resolveBaseUrl()`:

1. `ATTENDANCE_API_BASE_URL` when set (explicit host/path).
2. Else current request origin + `ATTENDANCE_API_BASE_PATH`
   (default `/attendance-filter-api/api/v1/attendance`).
3. Else local mock `http://127.0.0.1:8765` **only** for non-strict CLI/local
   development when no HTTP host is available.
4. Strict production with no config → not configured (controlled error).

Examples:

| HRMS origin | Resolved attendance endpoint |
| ----------- | ---------------------------- |
| `https://efactor.tech` | `https://efactor.tech/attendance-filter-api/api/v1/attendance` |
| `https://hrms.factor.tech` | `https://hrms.factor.tech/attendance-filter-api/api/v1/attendance` |
| Explicit env | Value of `ATTENDANCE_API_BASE_URL` |

Optional env:

- `ATTENDANCE_API_TOKEN` / `ATTENDANCE_API_KEY` (sent when present; API may ignore today)
- `ATTENDANCE_API_TIMEOUT` (seconds, default 15)
- `ATTENDANCE_API_CONTRACT=filter|legacy`

**Security:** browser never receives credentials; all external calls are server-to-server.
If the filter API has no auth yet, restrict it at network/server level in production.

## Employee mapping

```text
API employee.id / event.factor_user_id
   = erp_db.erp_users.id
   = ad_attendance_events.factor_user_id
        ↓
hrms_users.factor_user_id  (preferred)
   or hrms_users.external_user_id  (legacy fallback)
        ↓
hrms_users.id  (stored on punches / daily attendance)
```

Unmapped events are stored as `unmatched` imports and counted in sync diagnostics.
They are never attached to another employee.

## Idempotency

`external_punch_id = attendance_device_db_{source_event_uid}`

If `source_event_uid` is empty, HRMS builds `attendance_device:{event_id}`.

Re-syncing the same day does not duplicate punches.

## Known root-cause fix (2026-09)

Naive `event_at` values from the filter API are **wall-clock** times.
`normalizeAttendanceApiDateTime()` must NOT treat them as UTC and shift to
`Asia/Kolkata` (+05:30). That bug moved 09:05→14:35, collapsed worked minutes
below half-day, marked Daily as Absent, and cleared check-in/out — which made
Monthly look empty/0%.

Employee mapping order is deterministic:

1. `hrms_users.external_user_id` = API/`erp_users.id`
2. fallback `hrms_users.factor_user_id`


- Today: soft sync unless a successful run finished within ~5 minutes
- Historical: skip unless never synced or Refresh/`force_sync=1`
- Manual Refresh: always forces sync via `external-sync` then reloads daily data

On API failure: keep existing HRMS rows and show a non-destructive warning.

## Absence without punches

Daily Attendance lists active HRMS employees first (`LEFT JOIN` daily rows).
People with no punch still appear (pending/absent/leave/holiday once rules apply).
The API employee list is never the sole population source.
