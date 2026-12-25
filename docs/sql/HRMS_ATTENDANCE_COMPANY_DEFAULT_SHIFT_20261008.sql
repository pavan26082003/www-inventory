-- HRMS Attendance: company default shift for brands that have an active
-- General Shift template but no active company shift_assignment.
-- Idempotent. Does not create a new shift, does not write punches,
-- does not change existing employee/department/branch overrides.
--
-- WHY: shift precedence is Employee -> Department -> Branch -> Company.
-- Brand 2 (MET) has active templates (including General Shift id 5,
-- 09:30-18:30) and no company shift_assignment, so eligible employees
-- with no legacy row do not resolve a shift.
--
-- PRE-CHECK
-- SELECT r.brand_id, rs.scope_type, r.status, r.config_json
-- FROM hrms_org_rules r
-- JOIN hrms_org_rule_sets rs ON rs.id = r.rule_set_id
-- WHERE r.rule_type = 'shift_assignment' AND rs.scope_type = 'company';
--
-- SELECT id, brand_id, shift_name, shift_code, start_time, end_time, status
-- FROM hrms_shifts WHERE brand_id = 2 AND status = 'active';

INSERT INTO hrms_org_rules (
    brand_id,
    rule_set_id,
    rule_type,
    rule_code,
    rule_name,
    config_json,
    status,
    notes,
    created_at
)
SELECT
    2,
    rs.id,
    'shift_assignment',
    'SHIFT-COMPANY-DEFAULT-MET-GEN',
    'Company default shift',
    JSON_OBJECT('shift_id', s.id),
    'active',
    'Company default uses existing General Shift. No per-employee rows created.',
    NOW()
FROM hrms_org_rule_sets rs
INNER JOIN hrms_shifts s
    ON s.brand_id = rs.brand_id
   AND s.id = 5
   AND s.shift_code = 'MET-GEN'
   AND s.status = 'active'
WHERE rs.brand_id = 2
  AND rs.scope_type = 'company'
  AND rs.status = 'active'
  AND rs.id = 3
  AND NOT EXISTS (
      SELECT 1
      FROM hrms_org_rules existing
      INNER JOIN hrms_org_rule_sets existing_set ON existing_set.id = existing.rule_set_id
      WHERE existing.brand_id = 2
        AND existing.rule_type = 'shift_assignment'
        AND existing.status = 'active'
        AND existing_set.scope_type = 'company'
        AND existing_set.status = 'active'
        AND existing_set.effective_from <= CURDATE()
        AND (existing_set.effective_to IS NULL OR existing_set.effective_to >= CURDATE())
  );

-- POST-CHECK
-- SELECT r.id, r.brand_id, r.rule_type, r.status, r.config_json, rs.rule_set_name
-- FROM hrms_org_rules r
-- JOIN hrms_org_rule_sets rs ON rs.id = r.rule_set_id
-- WHERE r.brand_id = 2 AND r.rule_type = 'shift_assignment';
