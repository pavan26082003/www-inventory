-- READ-ONLY validation queries for Employee Master Data Reconciliation
-- Brand scoped to 1

SELECT status, employment_stage, COUNT(*) c FROM hrms_users WHERE brand_id=1 AND user_type='employee' GROUP BY status, employment_stage;
SELECT COUNT(*) roots FROM hrms_org_units WHERE brand_id=1 AND (parent_id IS NULL OR parent_id=0);
SELECT p.id, p.position_code, p.approved_headcount,
 (SELECT COUNT(*) FROM hrms_position_seats s WHERE s.position_id=p.id AND s.control_status IN ('active','frozen','future')) countable
FROM hrms_positions p WHERE p.brand_id=1;
SELECT employee_id, COUNT(*) c FROM hrms_employee_position_assignments
 WHERE brand_id=1 AND status='active' AND is_primary=1 GROUP BY employee_id HAVING c>1;
SELECT authority_source FROM hrms_workforce_authority WHERE brand_id=1;
