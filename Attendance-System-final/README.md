# Attendance System

A standalone PHP/MySQL face-recognition-based attendance system.

## Core principles

- `Models/FaceModel.php` is the existing face-recognition core and is intentionally untouched.
- All employee, face, recognition, session, attendance and audit data lives in `attendance_db`.
- Employees do not maintain separate passwords in this application.
- Administrator controls employee registration and face registration/update.
- Attendance is user-based: each user independently alternates between `check_in` and `check_out` based on their latest valid event for the current day.
- A `check_in` + `check_out` pair forms one work session. Multiple sessions per day are supported, and completed session durations are summed.
- Latitude, longitude and location name are stored with attendance events.

## Database

Run `database.sql` in MySQL/phpMyAdmin.

Database name:

`attendance_db`

## Bootstrap administrator

Development bootstrap account:

- Email: `admin@attendance.local`
- Password: `ChangeMe@123`

Change or replace this account before deployment.

## Local URL

`http://localhost/Attendance-System-clean/login.php`

## Face models

The browser first tries local model files and then the pinned face-api.js 0.22.2 weights URL. The recognition algorithm itself is not modified.

## Next API phase

See `API_SPEC.md`. Once the UI modules are stable, the read-only `/api/v1/*` endpoints should be used as the integration contract for recognition logs and all attendance filters.

## API examples

After administrator login, the filter API is available at:

`GET /Attendance-System-clean/api/v1/attendance?brand_id=1&employee_id=1002&date=2026-09-21`

Recognition logs:

`GET /Attendance-System-clean/api/v1/recognition_logs?employee_id=1002&is_match=1`

The API response groups records by employee and date, with the individual attendance events underneath each date.

### Employee and face-data rules

Employee codes are generated automatically as `EMP001`, `EMP002`, and so on. Brand and branch are stored on every employee and validated against the active master rows. Owner/admin employees must have a plain-text password; other user types do not store a password.

Every face re-registration creates a new `face_data` history row and demotes the previous primary row. The new row stores the 128-value descriptor, confidence, primary flag, and created/updated timestamps. The update path does not persist the captured image.

## Role access

- `admin`: face-recognition attendance kiosk only. Admin cannot register employees, edit users, update faces, or access the management dashboard.
- `owner`: face-recognition attendance kiosk plus employee registration, user detail updates, face registration/updates, and dashboard access.
- Employee accounts do not log into the application; they verify their face at the kiosk.

Role restrictions are enforced both in the UI and server-side APIs.
