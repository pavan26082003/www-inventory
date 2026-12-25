-- Additive, idempotent Employee Master state. MySQL DDL auto-commits.
-- Back up hrms_db before running in production. No existing rows are updated.
CREATE TABLE IF NOT EXISTS hrms_db.hrms_employee_invitations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id BIGINT UNSIGNED NOT NULL,
  employee_id BIGINT UNSIGNED NOT NULL,
  status ENUM('sent','resent','registered','linked') NOT NULL DEFAULT 'sent',
  invitation_email VARCHAR(150) NOT NULL,
  sent_at DATETIME NOT NULL,
  sent_by_user_id BIGINT UNSIGNED NULL,
  resend_count INT UNSIGNED NOT NULL DEFAULT 0,
  last_sent_at DATETIME NOT NULL,
  linked_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_hrms_employee_invitation (brand_id, employee_id),
  KEY ix_hrms_employee_invitation_status (brand_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hrms_db.hrms_employee_import_batches (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id BIGINT UNSIGNED NOT NULL,
  actor_user_id BIGINT UNSIGNED NOT NULL,
  original_filename VARCHAR(255) NOT NULL,
  source_sha256 CHAR(64) NOT NULL,
  total_rows INT UNSIGNED NOT NULL DEFAULT 0,
  ready_rows INT UNSIGNED NOT NULL DEFAULT 0,
  warning_rows INT UNSIGNED NOT NULL DEFAULT 0,
  error_rows INT UNSIGNED NOT NULL DEFAULT 0,
  created_rows INT UNSIGNED NOT NULL DEFAULT 0,
  failed_rows INT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('previewed','completed','partial','failed') NOT NULL DEFAULT 'previewed',
  result_json LONGTEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  completed_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY ix_hrms_employee_import_brand_time (brand_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
