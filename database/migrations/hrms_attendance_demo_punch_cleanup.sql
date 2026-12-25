-- SAFE one-time cleanup for temporary HRMS demo attendance punches.
-- DO NOT run automatically at application startup.
-- Review counts first, then execute in a maintenance window.
--
-- Identifies:
--   punch_source = 'demo'
--   OR external_punch_id LIKE 'demo:%'
--
-- Observed (local snapshot around 2026-09-22 cutover):
--   ~1634 demo punch rows across brand_id=1
--   ~896 distinct employee/date combinations
--
-- After cleanup, recalculate Daily Attendance for affected dates via
-- HRMS Daily Refresh (force_sync=1) or:
--   php tests/hrms/attendance_production_sync_verify.php
--
-- Reconciliation process:
--   1) Run preview SELECTs below and keep the result sets
--   2) DELETE demo punches inside an explicit transaction
--   3) For each distinct attendance_date affected, call
--      syncAttendanceApiEvents(brandId, {date: YYYY-MM-DD, sync_mode: manual})
--      then ensurePopulationDailyAttendanceForDate(brandId, date)
--   4) Spot-check Daily Attendance UI for a known real employee/date

-- 1) Preview demo punch volume
SELECT
  brand_id,
  COUNT(*) AS demo_punch_count,
  COUNT(DISTINCT user_id) AS affected_employees,
  MIN(DATE(punch_time)) AS first_date,
  MAX(DATE(punch_time)) AS last_date
FROM hrms_attendance_punches
WHERE punch_source = 'demo'
   OR (external_punch_id IS NOT NULL AND external_punch_id LIKE 'demo:%')
GROUP BY brand_id;

-- 2) Preview affected employee/dates
SELECT
  brand_id,
  user_id,
  DATE(punch_time) AS attendance_date,
  COUNT(*) AS demo_punches
FROM hrms_attendance_punches
WHERE punch_source = 'demo'
   OR (external_punch_id IS NOT NULL AND external_punch_id LIKE 'demo:%')
GROUP BY brand_id, user_id, DATE(punch_time)
ORDER BY brand_id, attendance_date, user_id
LIMIT 500;

-- 3) Daily rows that may be demo-derived only (no device punches same day)
SELECT
  da.brand_id,
  da.user_id,
  da.attendance_date,
  da.status,
  da.check_in_at,
  da.check_out_at,
  da.notes
FROM hrms_daily_attendance da
WHERE EXISTS (
    SELECT 1 FROM hrms_attendance_punches p
    WHERE p.brand_id = da.brand_id
      AND p.user_id = da.user_id
      AND DATE(p.punch_time) = da.attendance_date
      AND (p.punch_source = 'demo' OR p.external_punch_id LIKE 'demo:%')
)
AND NOT EXISTS (
    SELECT 1 FROM hrms_attendance_punches p2
    WHERE p2.brand_id = da.brand_id
      AND p2.user_id = da.user_id
      AND DATE(p2.punch_time) = da.attendance_date
      AND p2.punch_source = 'device'
      AND (p2.external_punch_id IS NULL OR p2.external_punch_id NOT LIKE 'demo:%')
)
LIMIT 500;

-- 4) DELETE demo punches only (explicit; review before running)
-- START TRANSACTION;
-- DELETE FROM hrms_attendance_punches
-- WHERE punch_source = 'demo'
--    OR (external_punch_id IS NOT NULL AND external_punch_id LIKE 'demo:%');
-- -- COMMIT;  -- or ROLLBACK;

-- 5) After delete: force real API sync + daily recalculation for each affected date
-- via HRMS Daily Attendance Refresh (force_sync=1) or CLI harness:
--   php tests/hrms/attendance_production_sync_verify.php
