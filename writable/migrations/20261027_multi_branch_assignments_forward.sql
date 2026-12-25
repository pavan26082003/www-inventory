-- Multi-branch employee assignments (MySQL 5.7-safe)
CREATE TABLE IF NOT EXISTS hrms_employee_branch_assignments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id VARCHAR(80) NOT NULL,
  employee_user_id BIGINT UNSIGNED NOT NULL,
  branch_id VARCHAR(60) NOT NULL,
  assignment_type ENUM('primary','additional') NOT NULL DEFAULT 'additional',
  effective_from DATE NOT NULL,
  effective_to DATE NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_by_user_id BIGINT UNSIGNED NULL,
  updated_by_user_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_eba_brand_emp_status (brand_id, employee_user_id, status),
  KEY idx_eba_brand_branch_status (brand_id, branch_id, status),
  KEY idx_eba_emp_branch_status (employee_user_id, branch_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed primary rows for Artic Fox employees with non-empty branch_id
INSERT INTO hrms_employee_branch_assignments
  (brand_id, employee_user_id, branch_id, assignment_type, effective_from, status, created_at)
SELECT
  u.brand_id,
  u.id,
  u.branch_id,
  'primary',
  COALESCE(DATE(u.joining_date), DATE(u.created_at), CURDATE()),
  'active',
  NOW()
FROM hrms_users u
WHERE u.brand_id = 'BR26W3Z5V8AD'
  AND u.user_type = 'employee'
  AND u.branch_id IS NOT NULL
  AND TRIM(u.branch_id) <> ''
  AND NOT EXISTS (
    SELECT 1 FROM hrms_employee_branch_assignments a
    WHERE a.brand_id = u.brand_id
      AND a.employee_user_id = u.id
      AND a.assignment_type = 'primary'
      AND a.status = 'active'
  );

-- Dual-write mirror: factor_branch_id = branch_id where assigned
UPDATE hrms_users
SET factor_branch_id = branch_id
WHERE brand_id = 'BR26W3Z5V8AD'
  AND user_type = 'employee'
  AND branch_id IS NOT NULL
  AND TRIM(branch_id) <> ''
  AND (factor_branch_id IS NULL OR factor_branch_id = '' OR factor_branch_id <> branch_id);
