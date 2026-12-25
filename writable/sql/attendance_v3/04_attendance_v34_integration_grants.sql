-- Attendance V3.4 integration grants.
-- HRMS-local authorization for an existing static token id.
-- Does not copy Factor brand or branch master data and does not store token secrets.
-- The two inserts preserve the company already used by the external attendance app.

CREATE TABLE IF NOT EXISTS hrms_attendance_integration_grants (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  token_id VARCHAR(80) NOT NULL,
  brand_id VARCHAR(60) NOT NULL,
  branch_id VARCHAR(60) NOT NULL,
  status ENUM('active','revoked') NOT NULL DEFAULT 'active',
  authorized_by_user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
  authorized_at DATETIME NOT NULL,
  revoked_by_user_id BIGINT UNSIGNED NULL,
  revoked_at DATETIME NULL,
  revoke_reason VARCHAR(250) NULL,
  note VARCHAR(250) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_att_integration_scope (token_id, brand_id, branch_id),
  KEY idx_att_integration_lookup (token_id, brand_id, branch_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO hrms_attendance_integration_grants
  (token_id, brand_id, branch_id, status, authorized_by_user_id, authorized_at, note, created_at)
SELECT 'face-app-primary', 'BR26W3Z5V8AD', 'BH26NDX76FG5', 'active', 0, NOW(),
       'Initial V3.4 grant for the existing external attendance application', NOW()
WHERE NOT EXISTS (
  SELECT 1 FROM hrms_attendance_integration_grants
   WHERE token_id = 'face-app-primary' AND brand_id = 'BR26W3Z5V8AD' AND branch_id = 'BH26NDX76FG5'
);

INSERT INTO hrms_attendance_integration_grants
  (token_id, brand_id, branch_id, status, authorized_by_user_id, authorized_at, note, created_at)
SELECT 'face-app-read-only', 'BR26W3Z5V8AD', 'BH26NDX76FG5', 'active', 0, NOW(),
       'Initial V3.4 read-only grant for the existing external attendance application', NOW()
WHERE NOT EXISTS (
  SELECT 1 FROM hrms_attendance_integration_grants
   WHERE token_id = 'face-app-read-only' AND brand_id = 'BR26W3Z5V8AD' AND branch_id = 'BH26NDX76FG5'
);
