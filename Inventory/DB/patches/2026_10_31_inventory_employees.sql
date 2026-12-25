-- Inventory employees and branch operational roles.
-- brand_id and branch_id are Factor canonical ids.
-- Creating a row does not grant Factor module access.

CREATE TABLE IF NOT EXISTS inventory_employees (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id VARCHAR(60) NOT NULL,
  branch_id VARCHAR(60) NOT NULL,
  factor_user_id INT UNSIGNED NOT NULL,
  employee_code VARCHAR(40) NOT NULL DEFAULT '',
  first_name VARCHAR(80) NOT NULL DEFAULT '',
  last_name VARCHAR(80) NOT NULL DEFAULT '',
  email VARCHAR(190) NOT NULL DEFAULT '',
  mobile VARCHAR(40) NOT NULL DEFAULT '',
  status VARCHAR(20) NOT NULL DEFAULT 'active',
  access_status VARCHAR(20) NOT NULL DEFAULT 'none',
  created_by INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_inv_employee_brand_factor (brand_id, factor_user_id),
  KEY idx_inv_employee_branch (brand_id, branch_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS inventory_employee_roles (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  employee_id INT UNSIGNED NOT NULL,
  brand_id VARCHAR(60) NOT NULL,
  branch_id VARCHAR(60) NOT NULL,
  role_key VARCHAR(60) NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_inv_employee_role (employee_id, branch_id, role_key),
  KEY idx_inv_employee_role_brand (brand_id, branch_id, role_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
