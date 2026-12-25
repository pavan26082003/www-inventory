-- Attendance V3.1 incremental device credentials (do not rebuild attendance_db).
-- Safe to re-run: adds columns/tables only when missing.

SET NAMES utf8mb4;

SET @db := DATABASE();

-- credential columns on attendance_devices
SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='attendance_devices' AND COLUMN_NAME='credential_hash'),
    'SELECT 1',
    'ALTER TABLE attendance_devices
       ADD COLUMN credential_hash VARCHAR(255) NULL AFTER status,
       ADD COLUMN credential_hint VARCHAR(16) NULL AFTER credential_hash,
       ADD COLUMN credential_issued_at DATETIME NULL AFTER credential_hint,
       ADD COLUMN credential_revoked_at DATETIME NULL AFTER credential_issued_at,
       ADD COLUMN last_auth_at DATETIME NULL AFTER last_seen_at,
       ADD COLUMN provisioned_by_hrms_user_id INT UNSIGNED NULL AFTER last_auth_at,
       ADD COLUMN revoked_by_hrms_user_id INT UNSIGNED NULL AFTER provisioned_by_hrms_user_id,
       ADD COLUMN revoke_reason VARCHAR(255) NULL AFTER revoked_by_hrms_user_id'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS attendance_device_nonces (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  device_id INT UNSIGNED NOT NULL,
  brand_id VARCHAR(60) NOT NULL,
  nonce_hash CHAR(64) NOT NULL,
  request_path VARCHAR(180) NOT NULL,
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_device_nonce (device_id, nonce_hash),
  KEY idx_nonce_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS attendance_device_rate_limits (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  device_id INT UNSIGNED NOT NULL,
  window_start INT UNSIGNED NOT NULL,
  request_count INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_device_window (device_id, window_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
