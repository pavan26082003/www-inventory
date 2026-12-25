# Attendance System v4 — Schema Mapping

This standalone database keeps the architecture close to the supplied attendance schemas while remaining independent.

## Main masters

- `brands` — brand master.
- `branches` — branch master, linked to `brands`.
- `users` — employee/admin master, including generated `employee_code`, `brand_id`, `branch_id`, `user_type`, `status`, and plain-text password only when `user_type` is `owner` or `admin`.

## Face data

- `face_data` — primary face descriptor store and face-registration history.
- The recognition core continues to use `is_primary=1` rows.
- Every face re-registration inserts a new row and demotes the previous primary row.
- The registration/update path stores only `user_id`, `descriptor`, `face_confidence`, `is_primary`, `created_at`, and `updated_at`; `image_data` remains nullable and is not populated by the update path.

## Recognition logs

- `comparison_logs` — face-comparison history including match percentage, match flag, mode, and comparison time.

## Attendance

- `attendance_devices` — web/kiosk device metadata with brand/branch and location.
- `attendance_sessions` — one Check-In -> Check-Out work session. Multiple sessions may exist on the same date.
- `attendance_events` — normalized attendance event log with brand, branch, employee snapshot, event type, verification method, confidence, latitude, longitude, location, status, and synchronization fields.
- `attendance_event_audit` — immutable change history.

## Event rules

- The next action is determined from the employee's latest valid event for that date.
- No prior event -> `check_in`.
- Latest event `check_in` -> `check_out`.
- Latest event `check_out` -> `check_in`.
- Completed session duration is the difference between its Check-In and Check-Out.
- Daily work time is the sum of completed session durations.
