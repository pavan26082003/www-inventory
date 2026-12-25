-- HRMS Self Attendance: allow Office / On-site punches.
-- Symptom: Data truncated for column 'attendance_mode' at row 1
-- Cause: hrms_location_attendance_events.attendance_mode ENUM lacked 'office'
-- while HRMSSelfAttendanceModel writes mode = 'office' for office employees.
-- Database: hrms_db (not Tracking / Factor / Inventory).

-- Preflight
SELECT COLUMN_TYPE
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'hrms_location_attendance_events'
  AND COLUMN_NAME = 'attendance_mode';

-- Fix
ALTER TABLE hrms_location_attendance_events
  MODIFY COLUMN attendance_mode ENUM('office','field','remote','hybrid') NOT NULL;

-- Verify
SELECT COLUMN_TYPE
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'hrms_location_attendance_events'
  AND COLUMN_NAME = 'attendance_mode';
-- Expected: enum('office','field','remote','hybrid')
