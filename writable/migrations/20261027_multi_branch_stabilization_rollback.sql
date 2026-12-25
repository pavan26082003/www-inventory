-- Rollback multi-branch stabilization uniqueness columns only.
-- Does not drop hrms_employee_branch_assignments or Factor cutover state.

ALTER TABLE hrms_employee_branch_assignments
  DROP INDEX uk_eba_active_scope,
  DROP INDEX uk_eba_active_primary,
  DROP COLUMN active_primary_key,
  DROP COLUMN active_scope_key;
