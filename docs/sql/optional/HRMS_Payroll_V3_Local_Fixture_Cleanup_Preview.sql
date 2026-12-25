-- HRMS Payroll V3 — OPTIONAL local fixture cleanup preview
-- Marker: HRMS_PAYROLL_V3_TEST_20261121
-- SAFETY:
--   1. Confirm DATABASE() is the local development hrms_db (not production).
--   2. Review the SELECT previews before any DELETE.
--   3. Do NOT run automatically against production.
--   4. Prefer php writable/tests/hrms_payroll_v3_integration_test.php --cleanup-only

SELECT DATABASE() AS active_database;

-- Preview disposable marker salaries
SELECT id, brand_id, user_id, structure_name, status, monthly_gross, effective_from
FROM hrms_employee_salary_structures
WHERE structure_name LIKE '%HRMS_PAYROLL_V3_TEST_20261121%';

-- Preview disposable marker adjustments
SELECT id, brand_id, user_id, payroll_month, adjustment_key, amount, status, notes
FROM hrms_payroll_adjustments
WHERE notes LIKE '%HRMS_PAYROLL_V3_TEST_20261121%';

-- Preview October summaries that have no daily evidence (fixture pattern)
SELECT ms.id, ms.brand_id, ms.user_id, ms.attendance_month, ms.status, ms.payable_days
FROM hrms_monthly_attendance_summaries ms
WHERE ms.attendance_month = '2026-10-01'
  AND ms.locked_at IS NULL
  AND NOT EXISTS (
      SELECT 1 FROM hrms_daily_attendance d
      WHERE d.brand_id = ms.brand_id
        AND d.user_id = ms.user_id
        AND d.attendance_date BETWEEN '2026-10-01' AND '2026-10-31'
  );

-- Preview disposable second-brand Factor destinations (Factor DB)
-- USE factor_db2;
-- SELECT * FROM user_bank_payroll_destinations WHERE brand_id = 'BR_TEST_SECOND_BRAND';

-- === DELETES (local only, after preview) ===
-- DELETE FROM hrms_payroll_adjustments WHERE notes LIKE '%HRMS_PAYROLL_V3_TEST_20261121%';
-- DELETE FROM hrms_employee_salary_structures WHERE structure_name LIKE '%HRMS_PAYROLL_V3_TEST_20261121%';
-- DELETE ms FROM hrms_monthly_attendance_summaries ms
--  WHERE ms.attendance_month = '2026-10-01'
--    AND ms.locked_at IS NULL
--    AND NOT EXISTS (
--      SELECT 1 FROM hrms_daily_attendance d
--      WHERE d.brand_id = ms.brand_id AND d.user_id = ms.user_id
--        AND d.attendance_date BETWEEN '2026-10-01' AND '2026-10-31'
--    );
-- DELETE FROM hrms_employee_statutory_profiles WHERE notes LIKE '%HRMS_PAYROLL_V3_TEST_20261121%';
