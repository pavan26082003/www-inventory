-- HRMS-only, idempotent correction for the one verified mirror gap.
-- branch_id is the canonical employee assignment; historical attendance stays untouched.
UPDATE hrms_users AS u
JOIN factor_db2.branches AS b
  ON b.id = u.branch_id AND b.brand_id = u.brand_id AND b.status = 'active'
SET u.factor_branch_id = u.branch_id
WHERE u.id = 1
  AND u.brand_id = 'BR26W3Z5V8AD'
  AND u.branch_id = 'BH26NDX76FG5'
  AND u.factor_branch_id IS NULL;
