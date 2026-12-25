-- Attendance V3.1 — incremental device credential + replay protection
-- Safe to run on existing attendance_db. Does NOT rebuild tables or wipe data.
-- If a column already exists, skip that ALTER line and continue.

ALTER TABLE attendance_devices
  ADD COLUMN credential_hash VARCHAR(255) NULL AFTER status;
ALTER TABLE attendance_devices
  ADD COLUMN credential_hint VARCHAR(16) NULL AFTER credential_hash;
ALTER TABLE attendance_devices
  ADD COLUMN credential_issued_at DATETIME NULL AFTER credential_hint;
ALTER TABLE attendance_devices
  ADD COLUMN credential_revoked_at DATETIME NULL AFTER credential_issued_at;
ALTER TABLE attendance_devices
  ADD COLUMN last_auth_at DATETIME NULL AFTER last_seen_at;
ALTER TABLE attendance_devices
  ADD COLUMN provisioned_by_hrms_user_id INT UNSIGNED NULL AFTER last_auth_at;
ALTER TABLE attendance_devices
  ADD COLUMN revoked_by_hrms_user_id INT UNSIGNED NULL AFTER provisioned_by_hrms_user_id;
ALTER TABLE attendance_devices
  ADD COLUMN revoke_reason VARCHAR(255) NULL AFTER revoked_by_hrms_user_id;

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
  KEY idx_nonce_expires (expires_at),
  CONSTRAINT fk_device_nonce_device FOREIGN KEY (device_id) REFERENCES attendance_devices(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS attendance_device_rate_limits (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  device_id INT UNSIGNED NOT NULL,
  window_start INT UNSIGNED NOT NULL,
  request_count INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_device_window (device_id, window_start),
  CONSTRAINT fk_device_rate_device FOREIGN KEY (device_id) REFERENCES attendance_devices(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
