# HRMS Attendance API Inventory (2026-11-10)

Never invent endpoints. Items below were verified in source routes/controllers.

## A) External integration (NEW — service token)

Controller: `API/V1/HRMS/AttendanceIntegrationApiController.php`  
Auth: `X-HRMS-Attendance-Integration-Token` / Bearer  

| Method | Registered URL | Method | Auth | Status |
|--------|----------------|--------|------|--------|
| GET | `/api/v1/hrms/attendance/integration/health` | health | inbound token | Implemented |
| GET | `/api/v1/hrms/attendance/integration/employees` | employees | inbound token + brand | Implemented |
| GET | `/api/v1/hrms/attendance/integration/employees/(:num)` | employee | inbound token + brand | Implemented |
| GET | `/api/v1/hrms/attendance/integration/employees/(:num)/status` | status | inbound token | Implemented |
| POST | `/api/v1/hrms/attendance/integration/employees/(:num)/register` | register | inbound token + branch | Implemented |
| GET | `/api/v1/hrms/attendance/integration/employees/(:num)/face` | faceMetadata | inbound token | Implemented |
| POST | `/api/v1/hrms/attendance/integration/employees/(:num)/face` | enrollFace | inbound token + branch | Implemented |
| DELETE | `/api/v1/hrms/attendance/integration/employees/(:num)/face` | revokeFace | inbound token + branch | Implemented |
| POST | `/api/v1/hrms/attendance/integration/verify` | verify | inbound token + branch | Implemented |
| POST | `/api/v1/hrms/attendance/integration/punches` | punch | inbound token + branch | Implemented |
| GET | `/api/v1/hrms/attendance/integration/punches` | punches | inbound token + branch | Implemented |
| GET | `/api/v1/hrms/attendance/integration/daily` | daily | inbound token + branch | Implemented |
| GET | `/api/v1/hrms/attendance/integration/monthly` | monthly | inbound token + branch | Implemented |

Tables: `hrms_users`, `hrms_departments`, `hrms_designations`, `hrms_external_employee_mappings`, `hrms_daily_attendance`, attendance_db `users`, `face_data`, `attendance_events`, `attendance_sessions`, `hrms_face_enrollment_audit`.

## B) Browser admin Attendance employee / face (session)

Controller: `AttendanceEmployeeApiController`  
Auth: HRMS AJAX session + directory permissions  

| Method | URL | Method |
|--------|-----|--------|
| GET | `/hrms/admin/attendance/db-health` | health |
| GET | `/hrms/admin/attendance/employees/(:num)/status` | status |
| POST | `/hrms/admin/attendance/employees/(:num)/register` | register |
| GET/POST/DELETE | `/hrms/admin/attendance/employees/(:num)/photo` | photo / uploadPhoto / removePhoto |
| GET/POST/DELETE | `/hrms/admin/attendance/employees/(:num)/face` | faceMetadata / enrollFace / revokeFace |

Functional for HR UI. **Not** suitable for external device clients (requires interactive login).

## C) Face Attendance Test terminal (local/staging session)

Controller: `HRMSFaceAttendanceTestController`  
Auth: session + face enroll/settings permission + `HRMSFaceTest::enabled()`  

| Method | URL | Method |
|--------|-----|--------|
| GET | `/hrms/admin/page/face-attendance-test` | page |
| GET | `/hrms/admin/attendance/face-test/health` | health |
| POST | `/hrms/admin/attendance/face-test/verify` | verify |
| POST | `/hrms/admin/attendance/face-test/punch` | punch |

## D) Daily / monthly / external sync (session)

Controller: `HRMSAttendanceApiController`  

| Method | URL | Notes |
|--------|-----|-------|
| GET | `/hrms/admin/attendance/daily-data` (+ `/api/v1/hrms/attendance/daily`) | UI daily |
| GET | `/hrms/admin/attendance/monthly-data` (+ `/api/v1/hrms/attendance/monthly`) | UI monthly |
| POST | `/hrms/admin/attendance/external-sync` | HRMS pulls from external filter API |
| GET | `/hrms/admin/attendance/external-health` | outbound filter API health |
| GET | `/hrms/admin/attendance/external-preview` | preview |
| GET/POST | device-db / face-sync routes | legacy/device DB sync |

## E) Self attendance (session employee)

| Method | URL |
|--------|-----|
| GET | `/hrms/admin/attendance/self/context` |
| POST | `/hrms/admin/attendance/self/punch` |
| GET | `/hrms/admin/attendance/self/evidence/(:num)` |

GPS / live-camera evidence path — not the device face integration path.

## Gaps closed by this task

| Gap | Resolution |
|-----|------------|
| No service-token inbound device API | Integration controller + inbound token |
| No device employee list | `/integration/employees` |
| Punch required browser Face Test | `/integration/punches` with server-side verify + event_id |
| No integration Postman pack | `tests/postman/HRMS_Attendance_Integration.*` |

## Intentionally not claimed

- Liveness detection
- Client `recognized=true` as proof of identity
- Separate employee master in attendance_db as authority
