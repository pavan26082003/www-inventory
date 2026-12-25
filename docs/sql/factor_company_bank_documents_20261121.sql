-- Factor additive migration: company payroll destination and document scope.
-- Do not run automatically against production.
-- Safe to re-run the CREATE TABLE. ALTER statements fail if the column already exists; skip those lines on a second run.

CREATE TABLE IF NOT EXISTS user_bank_payroll_destinations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT NOT NULL,
  brand_id VARCHAR(80) NOT NULL,
  bank_account_id BIGINT UNSIGNED NOT NULL,
  purpose_code VARCHAR(40) NOT NULL DEFAULT 'payroll',
  effective_from DATE NOT NULL,
  effective_to DATE NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_by_user_id INT NULL,
  updated_by_user_id INT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_payroll_dest_user_brand (user_id, brand_id, purpose_code, is_active),
  KEY idx_payroll_dest_account (bank_account_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE user_documents
  ADD COLUMN brand_id VARCHAR(80) NULL AFTER user_id,
  ADD COLUMN visibility_scope VARCHAR(20) NOT NULL DEFAULT 'personal' AFTER brand_id,
  ADD COLUMN hrms_user_id INT NULL AFTER visibility_scope;

ALTER TABLE user_documents
  ADD KEY idx_user_documents_brand_scope (user_id, brand_id, visibility_scope, status);
