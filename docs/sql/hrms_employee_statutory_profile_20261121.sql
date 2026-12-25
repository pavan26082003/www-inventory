-- HRMS additive migration: employee statutory profile, separate from salary revisions.
-- Do not run automatically against production.

CREATE TABLE IF NOT EXISTS hrms_employee_statutory_profiles (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id VARCHAR(80) NOT NULL,
  user_id INT NOT NULL,
  status VARCHAR(40) NOT NULL DEFAULT 'draft',
  effective_from DATE NULL,
  effective_to DATE NULL,
  pf_applicable TINYINT(1) NULL,
  uan VARCHAR(20) NULL,
  pf_member_id VARCHAR(40) NULL,
  pf_enrollment_date DATE NULL,
  eps_eligible TINYINT(1) NULL,
  pf_verification_status VARCHAR(40) NOT NULL DEFAULT 'pending',
  esi_applicable TINYINT(1) NULL,
  esi_number VARCHAR(30) NULL,
  esi_enrollment_date DATE NULL,
  esi_coverage_status VARCHAR(40) NULL,
  esi_verification_status VARCHAR(40) NOT NULL DEFAULT 'pending',
  work_state VARCHAR(80) NULL,
  pt_applicable TINYINT(1) NULL,
  lwf_applicable TINYINT(1) NULL,
  pt_exemption_note VARCHAR(255) NULL,
  pan VARCHAR(12) NULL,
  tax_regime VARCHAR(20) NULL,
  tax_declaration_submitted TINYINT(1) NOT NULL DEFAULT 0,
  tax_financial_year VARCHAR(9) NULL,
  vpf_applicable TINYINT(1) NULL,
  gratuity_applicable TINYINT(1) NULL,
  statutory_bonus_applicable TINYINT(1) NULL,
  notes VARCHAR(500) NULL,
  created_by_user_id INT NULL,
  updated_by_user_id INT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_statutory_brand_user (brand_id, user_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hrms_employee_statutory_audit (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id VARCHAR(80) NOT NULL,
  user_id INT NOT NULL,
  profile_id BIGINT UNSIGNED NOT NULL,
  action VARCHAR(40) NOT NULL,
  actor_user_id INT NULL,
  snapshot_json JSON NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_statutory_audit_user (brand_id, user_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
