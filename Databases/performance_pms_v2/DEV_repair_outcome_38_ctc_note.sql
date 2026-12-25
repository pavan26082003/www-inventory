-- LOCAL / DEV only: repair outcome #38 execution note to CTC baseline (not gross).
-- Authoritative revision is salary structure #58 (30000 -> 34500 CTC).

UPDATE hrms_performance_outcomes
SET
  execution_notes = CONCAT(
    'Salary revision applied: ',
    CHAR(0xE2,0x82,0xB9), '30,000.00',
    ' ', CHAR(0xE2,0x86,0x92), ' ',
    CHAR(0xE2,0x82,0xB9), '34,500.00',
    ' effective 30 Sep 2026 (salary structure #58).'
  ),
  approved_details_json = JSON_SET(
    COALESCE(approved_details_json, '{}'),
    '$.salary_revision',
    CAST('{
      "previous_monthly_ctc": 30000,
      "previous_annual_ctc": 360000,
      "previous_salary_structure_id": 51,
      "increase_percentage": 15,
      "increase_amount": 4500,
      "new_monthly_ctc": 34500,
      "new_annual_ctc": 414000,
      "salary_structure_id": 58,
      "effective_date": "2026-09-30",
      "approval_mode": "percentage"
    }' AS JSON)
  )
WHERE id = 38
  AND employee_id = 3268
  AND execution_status = 'completed';

SELECT id, execution_status, execution_notes, approved_details_json
FROM hrms_performance_outcomes
WHERE id = 38\G
