-- Optional LOCAL-ONLY payroll demo cleanup.
-- DO NOT run automatically. Review every statement before executing.
-- Preserves: employees, Factor data, salary templates, statutory settings,
--            and any payroll run already marked paid / sent to Finance/ERP.

-- Preview first:
SELECT id, brand_id, payroll_month, status, payment_status, total_employees, net_payable_total, created_at
FROM hrms_payroll_runs
ORDER BY payroll_month DESC, id DESC;

SELECT r.id AS run_id, r.payroll_month, r.status, COUNT(i.id) AS item_count
FROM hrms_payroll_runs r
LEFT JOIN hrms_payroll_items i ON i.payroll_run_id = r.id
GROUP BY r.id, r.payroll_month, r.status
ORDER BY r.payroll_month DESC;

-- Example local draft-only cleanup for ONE brand/month (edit values first):
-- START TRANSACTION;
-- SET @brand := 'BR26W3Z5V8AD';
-- SET @month := '2026-09-01';
-- SET @run_id := (
--   SELECT id FROM hrms_payroll_runs
--   WHERE brand_id = @brand AND payroll_month = @month
--     AND status IN ('draft','calculated','approved','reopened','failed')
--     AND payment_status = 'pending'
--   ORDER BY id DESC LIMIT 1
-- );
-- DELETE FROM hrms_payslips WHERE brand_id = @brand AND payroll_run_id = @run_id;
-- DELETE FROM hrms_payroll_items WHERE brand_id = @brand AND payroll_run_id = @run_id;
-- DELETE FROM hrms_payroll_runs WHERE brand_id = @brand AND id = @run_id;
-- COMMIT;

-- Never delete paid/locked/exported runs from this script unless you intentionally
-- rewrite the filters after a separate financial review.
