-- Multi-branch stabilization (MySQL 5.7-safe active uniqueness)
-- Nullable unique keys: multiple inactive history rows keep NULL; only one active scope/primary.

ALTER TABLE hrms_employee_branch_assignments
  ADD COLUMN active_scope_key VARCHAR(160) NULL AFTER status,
  ADD COLUMN active_primary_key VARCHAR(120) NULL AFTER active_scope_key;

-- Backfill active uniqueness keys from current active rows
UPDATE hrms_employee_branch_assignments
SET active_scope_key = CONCAT(brand_id, ':', employee_user_id, ':', branch_id),
    active_primary_key = IF(assignment_type = 'primary', CONCAT(brand_id, ':', employee_user_id), NULL)
WHERE status = 'active';

UPDATE hrms_employee_branch_assignments
SET active_scope_key = NULL,
    active_primary_key = NULL
WHERE status <> 'active';

-- Collapse any accidental duplicate active rows before unique indexes (keep lowest id)
UPDATE hrms_employee_branch_assignments a
INNER JOIN hrms_employee_branch_assignments b
  ON a.brand_id = b.brand_id
 AND a.employee_user_id = b.employee_user_id
 AND a.branch_id = b.branch_id
 AND a.status = 'active'
 AND b.status = 'active'
 AND a.id > b.id
SET a.status = 'inactive',
    a.effective_to = IFNULL(a.effective_to, CURDATE()),
    a.active_scope_key = NULL,
    a.active_primary_key = NULL,
    a.updated_at = NOW();

UPDATE hrms_employee_branch_assignments a
INNER JOIN hrms_employee_branch_assignments b
  ON a.brand_id = b.brand_id
 AND a.employee_user_id = b.employee_user_id
 AND a.assignment_type = 'primary'
 AND b.assignment_type = 'primary'
 AND a.status = 'active'
 AND b.status = 'active'
 AND a.id > b.id
SET a.status = 'inactive',
    a.effective_to = IFNULL(a.effective_to, CURDATE()),
    a.active_scope_key = NULL,
    a.active_primary_key = NULL,
    a.updated_at = NOW();

-- Recompute keys after collapse
UPDATE hrms_employee_branch_assignments
SET active_scope_key = CONCAT(brand_id, ':', employee_user_id, ':', branch_id),
    active_primary_key = IF(assignment_type = 'primary', CONCAT(brand_id, ':', employee_user_id), NULL)
WHERE status = 'active';

ALTER TABLE hrms_employee_branch_assignments
  ADD UNIQUE KEY uk_eba_active_scope (active_scope_key),
  ADD UNIQUE KEY uk_eba_active_primary (active_primary_key);

-- Dual-write mirror reconcile (do not invent branches)
UPDATE hrms_users
SET factor_branch_id = branch_id
WHERE user_type = 'employee'
  AND branch_id IS NOT NULL
  AND TRIM(branch_id) <> ''
  AND (factor_branch_id IS NULL OR factor_branch_id = '' OR factor_branch_id <> branch_id);
