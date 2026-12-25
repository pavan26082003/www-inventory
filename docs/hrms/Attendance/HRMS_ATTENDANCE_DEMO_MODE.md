# HRMS Demo Attendance (temporary)

## Purpose

When device / external Attendance API data is sparse, HRMS can fill **missing** employee/date punches with deterministic demo punches. The external API is never modified and is not told about demo mode.

## Enable

Set environment variable:

```
HRMS_ATTENDANCE_DEMO_MODE=true
```

Or create `writable/hrms-attendance.local.env`:

```
HRMS_ATTENDANCE_DEMO_MODE=true
```

## Pipeline

```
HRMS AttendanceDemoService
  → hrms_attendance_punches (punch_source=demo, external_punch_id=demo:…)
  → normal Daily Attendance calculation
  → hrms_daily_attendance
  → existing Monthly Attendance aggregation
```

## Behavior

- Daily Refresh (`force_sync`): demo backfill for the selected date, then reload.
- Monthly Refresh: demo backfill from month start through today (or full past month), never future dates.
- Real / manual / correction / approved leave always wins over demo.
- Idempotent via stable `external_punch_id` (`demo:{brand}:{user}:{date}:{seq}`).
- Works when the external API is offline.

## Identification

- `punch_source = demo`
- `external_punch_id` like `demo:1:177:2026-09-17:1`
