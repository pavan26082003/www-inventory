# Attendance V3 — exact deployment paths

## SQL (local Ampps)

- Schema: `writable/sql/attendance_v3/01_attendance_db_v3_schema.sql` → apply to `attendance_db`
- Cleanup: `writable/sql/attendance_v3/02_hrms_db_attendance_cleanup.sql` → apply to `hrms_db`

## Private JPEG root

- `C:\Program Files\Ampps\www\files\attendance\Face_Recognition\`
- Layout: `{brand_id}/{branch_id}/{hrms_employee_id}/enroll/{enrollment_id}/s{1-3}.jpg`
- Profile photos: `{brand_id}/{branch_id}/{hrms_employee_id}/profile/photo_*.jpg`
- Database stores paths relative to that Face_Recognition root (no absolute Windows paths)
- Access control: `files/attendance/.htaccess`, `files/attendance/Face_Recognition/.htaccess`, and `files/.htaccess` rewrite deny

## Modified HRMS PHP / JS

- `app/Services/HRMS/Attendance/AttendanceJpegStorage.php` (new)
- `app/Services/HRMS/Attendance/AttendanceEmployeeRegistry.php`
- `app/Services/HRMS/Attendance/AttendanceFaceEnrollment.php`
- `app/Services/HRMS/Attendance/AttendanceFaceTestService.php`
- `app/Services/HRMS/Attendance/AttendanceFacePunchService.php`
- `API/V1/HRMS/AttendanceEmployeeApiController.php`
- `app/Config/HRMS_Routes.php`
- `app/Views/Hrms/pages/employees/details.php` (capture JPEG with descriptors)
- `app/Views/Hrms/pages/attendance/settings.php` (health table list)
- `files/.htaccess`
- `files/attendance/.htaccess`
- `files/attendance/Face_Recognition/.htaccess`

## Verification

- Script: `tests/hrms/attendance_v3_rebuild_verify.php`
- Results: `docs/attendance_v3/AUTOMATED_TEST_RESULTS.txt`

## Runtime requirements

- Local Ampps MySQL databases `attendance_db` and `hrms_db`
- PHP GD with JPEG support (`extension=gd`)
- OpenSSL for AES-256-GCM face template encryption
- Face Attendance Test scope file for punch terminal: `writable/hrms-face-test.scope` → `local`
