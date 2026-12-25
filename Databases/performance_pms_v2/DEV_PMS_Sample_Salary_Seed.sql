-- =============================================================================
-- DEV / LOCAL ONLY — Idempotent PMS sample salary seed
-- Does NOT run automatically. Review before applying to hrms_db.
-- Does NOT write to factor_db2.
-- Does NOT overwrite employees that already have a valid active salary
--   (monthly_ctc > 0 or monthly_gross > 0 covering CURDATE()).
-- =============================================================================

USE hrms_db;

-- Target: PMS / appraisal sample employees without a valid active salary baseline.
-- Realistic non-zero CTC using the same hrms_employee_salary_structures table.

INSERT INTO hrms_employee_salary_structures (
  brand_id, user_id, salary_template_id,
  employee_code_snapshot, employee_name_snapshot, structure_name,
  monthly_ctc, monthly_gross, basic_amount, hra_amount, allowance_amount, other_earnings_amount,
  pf_enabled, esi_enabled, professional_tax_enabled, tds_enabled, bonus_enabled, overtime_enabled, unused_cl_reward_enabled,
  effective_from, effective_to, status,
  payroll_payment_mode, bank_verification_required,
  created_at, updated_at
)
SELECT
  u.brand_id,
  u.id,
  NULL,
  u.employee_code,
  u.display_name,
  CONCAT('PMS DEV Salary - ', COALESCE(u.employee_code, u.id)),
  seed.monthly_ctc,
  seed.monthly_gross,
  seed.basic_amount,
  seed.hra_amount,
  seed.allowance_amount,
  seed.other_earnings_amount,
  1, 0, 1, 0, 1, 1, 1,
  '2026-04-01',
  NULL,
  'active',
  'bank_transfer',
  1,
  NOW(),
  NOW()
FROM hrms_users u
INNER JOIN (
  SELECT 3268 AS user_id, 30000.00 AS monthly_ctc, 26600.00 AS monthly_gross, 12000.00 AS basic_amount, 6000.00 AS hra_amount, 6600.00 AS allowance_amount, 2000.00 AS other_earnings_amount
  UNION ALL SELECT 3266, 32000.00, 28400.00, 12800.00, 6400.00, 7200.00, 2000.00
  UNION ALL SELECT 3267, 31000.00, 27500.00, 12400.00, 6200.00, 6900.00, 2000.00
  UNION ALL SELECT 3221, 28000.00, 24800.00, 11200.00, 5600.00, 6000.00, 2000.00
  UNION ALL SELECT 3222, 27500.00, 24400.00, 11000.00, 5500.00, 5900.00, 2000.00
  UNION ALL SELECT 92,   26000.00, 23100.00, 10400.00, 5200.00, 5500.00, 2000.00
) seed ON seed.user_id = u.id
WHERE u.status = 'active'
  AND NOT EXISTS (
    SELECT 1
    FROM hrms_employee_salary_structures s
    WHERE s.brand_id = u.brand_id
      AND s.user_id = u.id
      AND s.status = 'active'
      AND s.effective_from <= CURDATE()
      AND (s.effective_to IS NULL OR s.effective_to >= CURDATE())
      AND (
        COALESCE(s.monthly_ctc, 0) > 0
        OR COALESCE(s.monthly_gross, 0) > 0
      )
  );

-- Verification (read-only)
SELECT u.id, u.display_name, u.employee_code,
       s.id AS salary_structure_id, s.monthly_ctc, s.monthly_gross, s.effective_from, s.status
FROM hrms_users u
LEFT JOIN hrms_employee_salary_structures s
  ON s.user_id = u.id AND s.status = 'active'
 AND s.effective_from <= CURDATE()
 AND (s.effective_to IS NULL OR s.effective_to >= CURDATE())
WHERE u.id IN (3268,3266,3267,3221,3222,92,51)
ORDER BY u.id;
