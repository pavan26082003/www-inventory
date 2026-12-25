-- HRMS Attendance V3 — local cleanup/reset for obsolete Attendance integration records.
-- Preserves HRMS employees, org settings, leave policies, payroll config, and unrelated modules.
-- Authorized for local development/demo only.

SET NAMES utf8mb4;
SET time_zone = '+05:30';

-- Remove Attendance-system employee mappings (will be recreated on fresh registration).
DELETE FROM hrms_external_employee_mappings
 WHERE source_code = 'attendance_system';

-- Clear face-sourced daily attendance rows that depended on the old attendance_db punches.
-- Keep manual / leave / system rows that are unrelated to Attendance face demo punches.
DELETE FROM hrms_daily_attendance
 WHERE source = 'device'
   AND (
        attendance_source_key IN ('attendance_system', 'face', 'hrms_face_attendance', 'attendance_api')
        OR attendance_source_key LIKE 'HRMS-FACE%'
        OR notes LIKE '%Face Attendance%'
        OR notes LIKE '%hrms_face_attendance%'
   );

-- Optional: clear today's device-imported rows for the V3 test employee so punch tests start clean.
DELETE FROM hrms_daily_attendance
 WHERE user_id = 3222
   AND brand_id = 'BR26W3Z5V8AD'
   AND source = 'device'
   AND attendance_date = CURDATE();
