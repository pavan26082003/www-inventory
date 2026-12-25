-- HRMS Attendance V3 — fresh attendance_db schema
-- PHP 7.4.33 / MySQL compatible
-- Canonical Factor brand_id / branch_id are VARCHAR(60) everywhere.
-- HRMS remains authoritative for employees; this DB stores attendance mapping + biometrics + punches.

SET NAMES utf8mb4;
SET time_zone = '+05:30';
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `comparison_logs`;
DROP TABLE IF EXISTS `attendance_events`;
DROP TABLE IF EXISTS `attendance_sessions`;
DROP TABLE IF EXISTS `face_images`;
DROP TABLE IF EXISTS `face_templates`;
DROP TABLE IF EXISTS `face_enrollments`;
DROP TABLE IF EXISTS `face_data`;
DROP TABLE IF EXISTS `hrms_face_enrollment_audit`;
DROP TABLE IF EXISTS `attendance_devices`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `hrms_employee_id` INT UNSIGNED NOT NULL,
  `employee_code` VARCHAR(80) NOT NULL COMMENT 'Same employee_code as HRMS hrms_users; fallback HRMS-{hrms_employee_id} only when HRMS code is blank',
  `display_name` VARCHAR(180) NOT NULL,
  `first_name` VARCHAR(100) DEFAULT NULL,
  `last_name` VARCHAR(100) DEFAULT NULL,
  `email` VARCHAR(180) DEFAULT NULL,
  `phone` VARCHAR(50) DEFAULT NULL,
  `brand_id` VARCHAR(60) NOT NULL,
  `branch_id` VARCHAR(60) NOT NULL,
  `department` VARCHAR(120) DEFAULT NULL,
  `designation` VARCHAR(120) DEFAULT NULL,
  `employment_type` VARCHAR(80) DEFAULT NULL,
  `joined_at` DATE DEFAULT NULL,
  `profile_photo_relpath` VARCHAR(255) DEFAULT NULL COMMENT 'Relative to files/attendance/',
  `status` ENUM('active','inactive','suspended','archived') NOT NULL DEFAULT 'active',
  `last_synced_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_brand_hrms` (`brand_id`, `hrms_employee_id`),
  UNIQUE KEY `uq_users_employee_code` (`employee_code`),
  KEY `idx_users_brand_branch_status` (`brand_id`, `branch_id`, `status`),
  KEY `idx_users_status` (`status`),
  KEY `idx_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `face_enrollments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `brand_id` VARCHAR(60) NOT NULL,
  `branch_id` VARCHAR(60) NOT NULL,
  `hrms_employee_id` INT UNSIGNED NOT NULL,
  `status` ENUM('active','replaced','revoked') NOT NULL DEFAULT 'active',
  `consent_reference` VARCHAR(120) NOT NULL,
  `sample_count` TINYINT UNSIGNED NOT NULL DEFAULT 3,
  `enrolled_by_hrms_user_id` INT UNSIGNED NOT NULL,
  `enrolled_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `revoked_at` DATETIME DEFAULT NULL,
  `revoke_reason` VARCHAR(250) DEFAULT NULL,
  `replaced_by_enrollment_id` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_face_enroll_user_status` (`user_id`, `status`),
  KEY `idx_face_enroll_brand_employee` (`brand_id`, `hrms_employee_id`, `status`),
  CONSTRAINT `fk_face_enroll_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `face_templates` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `enrollment_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `brand_id` VARCHAR(60) NOT NULL,
  `descriptor_encrypted` LONGTEXT NOT NULL COMMENT 'AES-256-GCM encrypted JSON of 128 floats',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_face_tpl_enrollment` (`enrollment_id`),
  KEY `idx_face_tpl_user_active` (`user_id`, `is_active`),
  KEY `idx_face_tpl_brand_active` (`brand_id`, `is_active`),
  CONSTRAINT `fk_face_tpl_enrollment` FOREIGN KEY (`enrollment_id`) REFERENCES `face_enrollments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_face_tpl_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `face_images` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `enrollment_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `brand_id` VARCHAR(60) NOT NULL,
  `branch_id` VARCHAR(60) NOT NULL,
  `hrms_employee_id` INT UNSIGNED NOT NULL,
  `sample_index` TINYINT UNSIGNED NOT NULL,
  `relative_path` VARCHAR(255) NOT NULL COMMENT 'Relative to files/attendance/',
  `mime_type` VARCHAR(40) NOT NULL DEFAULT 'image/jpeg',
  `width` SMALLINT UNSIGNED DEFAULT NULL,
  `height` SMALLINT UNSIGNED DEFAULT NULL,
  `byte_size` INT UNSIGNED DEFAULT NULL,
  `sha256` CHAR(64) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_face_img_sample` (`enrollment_id`, `sample_index`),
  KEY `idx_face_img_user` (`user_id`),
  KEY `idx_face_img_brand_employee` (`brand_id`, `hrms_employee_id`),
  CONSTRAINT `fk_face_img_enrollment` FOREIGN KEY (`enrollment_id`) REFERENCES `face_enrollments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_face_img_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Compatibility projection used by upgraded FaceTest/Enrollment services.
-- Active template rows only; no image blobs.
CREATE TABLE `face_data` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `enrollment_id` INT UNSIGNED DEFAULT NULL,
  `descriptor` LONGTEXT NOT NULL COMMENT 'Encrypted mean descriptor',
  `face_confidence` FLOAT DEFAULT NULL,
  `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_face_user` (`user_id`),
  KEY `idx_face_primary` (`user_id`, `is_primary`),
  KEY `idx_face_enrollment` (`enrollment_id`),
  CONSTRAINT `fk_face_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_face_data_enrollment` FOREIGN KEY (`enrollment_id`) REFERENCES `face_enrollments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `hrms_face_enrollment_audit` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `brand_id` VARCHAR(60) NOT NULL,
  `branch_id` VARCHAR(60) NOT NULL,
  `attendance_user_id` INT UNSIGNED NOT NULL,
  `hrms_employee_id` INT UNSIGNED NOT NULL,
  `actor_hrms_user_id` INT UNSIGNED NOT NULL,
  `action` ENUM('enrolled','replaced','revoked') NOT NULL,
  `enrollment_id` INT UNSIGNED DEFAULT NULL,
  `face_id` INT UNSIGNED DEFAULT NULL,
  `consent_reference` VARCHAR(120) DEFAULT NULL,
  `reason` VARCHAR(250) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_face_audit_tenant_employee` (`brand_id`, `hrms_employee_id`, `created_at`),
  KEY `idx_hrms_face_audit_attendance_user` (`attendance_user_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `attendance_devices` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `brand_id` VARCHAR(60) NOT NULL,
  `branch_id` VARCHAR(60) NOT NULL,
  `device_uid` VARCHAR(120) NOT NULL,
  `device_name` VARCHAR(180) NOT NULL,
  `device_type` ENUM('face_web','face_kiosk','mobile','fingerprint','rfid','qr','manual','api','hybrid') NOT NULL DEFAULT 'face_web',
  `source_system` VARCHAR(80) NOT NULL DEFAULT 'attendance_system',
  `location_name` VARCHAR(180) DEFAULT NULL,
  `latitude` DECIMAL(12,8) DEFAULT NULL,
  `longitude` DECIMAL(12,8) DEFAULT NULL,
  `timezone` VARCHAR(80) NOT NULL DEFAULT 'Asia/Kolkata',
  `status` ENUM('active','inactive','maintenance','retired') NOT NULL DEFAULT 'active',
  `last_seen_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_device_uid` (`brand_id`, `device_uid`),
  KEY `idx_device_brand_branch` (`brand_id`, `branch_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `attendance_sessions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `session_uid` VARCHAR(180) NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `brand_id` VARCHAR(60) NOT NULL,
  `branch_id` VARCHAR(60) NOT NULL,
  `event_date` DATE NOT NULL,
  `check_in_at` DATETIME NOT NULL,
  `check_out_at` DATETIME DEFAULT NULL,
  `check_in_latitude` DECIMAL(12,8) DEFAULT NULL,
  `check_in_longitude` DECIMAL(12,8) DEFAULT NULL,
  `check_in_location` VARCHAR(180) DEFAULT NULL,
  `check_out_latitude` DECIMAL(12,8) DEFAULT NULL,
  `check_out_longitude` DECIMAL(12,8) DEFAULT NULL,
  `check_out_location` VARCHAR(180) DEFAULT NULL,
  `duration_seconds` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` ENUM('open','completed','cancelled','corrected') NOT NULL DEFAULT 'open',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_session_uid` (`session_uid`),
  KEY `idx_session_user_date` (`user_id`, `event_date`),
  KEY `idx_session_open` (`user_id`, `event_date`, `status`),
  KEY `idx_session_brand_branch_date` (`brand_id`, `branch_id`, `event_date`),
  CONSTRAINT `fk_session_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `attendance_events` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `source_event_uid` VARCHAR(180) NOT NULL,
  `batch_uid` VARCHAR(180) DEFAULT NULL,
  `brand_id` VARCHAR(60) NOT NULL,
  `branch_id` VARCHAR(60) DEFAULT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `session_id` BIGINT UNSIGNED DEFAULT NULL,
  `device_uid` VARCHAR(120) NOT NULL,
  `device_user_code` VARCHAR(120) DEFAULT NULL,
  `employee_code_snapshot` VARCHAR(80) DEFAULT NULL,
  `employee_name_snapshot` VARCHAR(180) DEFAULT NULL,
  `timezone` VARCHAR(80) NOT NULL DEFAULT 'Asia/Kolkata',
  `event_at` DATETIME NOT NULL,
  `event_date` DATE NOT NULL,
  `event_type` ENUM('check_in','check_out','break_in','break_out','unknown') NOT NULL,
  `verification_method` ENUM('face','fingerprint','rfid','pin','mobile','qr','manual','api') NOT NULL DEFAULT 'face',
  `confidence` DECIMAL(6,2) DEFAULT NULL,
  `latitude` DECIMAL(12,8) DEFAULT NULL,
  `longitude` DECIMAL(12,8) DEFAULT NULL,
  `location_name` VARCHAR(180) DEFAULT NULL,
  `event_status` ENUM('valid','duplicate','voided','corrected','failed') NOT NULL DEFAULT 'valid',
  `hrms_import_status` ENUM('pending','processed','unmatched','failed','skipped') NOT NULL DEFAULT 'pending',
  `hrms_synced_at` DATETIME DEFAULT NULL,
  `hrms_error_message` TEXT,
  `raw_payload` LONGTEXT,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_event_brand_source` (`brand_id`, `source_event_uid`),
  KEY `idx_event_user_date` (`brand_id`, `user_id`, `event_date`),
  KEY `idx_event_branch_date` (`brand_id`, `branch_id`, `event_date`),
  KEY `idx_event_device_date` (`brand_id`, `device_uid`, `event_date`),
  KEY `idx_event_status_date` (`brand_id`, `event_status`, `event_date`),
  KEY `idx_event_hrms_status` (`brand_id`, `hrms_import_status`, `event_date`),
  KEY `idx_event_at` (`brand_id`, `event_at`),
  CONSTRAINT `fk_event_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_event_session` FOREIGN KEY (`session_id`) REFERENCES `attendance_sessions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `comparison_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `brand_id` VARCHAR(60) DEFAULT NULL,
  `branch_id` VARCHAR(60) DEFAULT NULL,
  `match_percentage` FLOAT DEFAULT NULL,
  `is_match` TINYINT(1) DEFAULT NULL,
  `mode` ENUM('live','upload') NOT NULL DEFAULT 'live',
  `liveness_passed` TINYINT(1) DEFAULT NULL,
  `compared_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `latitude` DECIMAL(12,8) DEFAULT NULL,
  `longitude` DECIMAL(12,8) DEFAULT NULL,
  `location_name` VARCHAR(180) DEFAULT NULL,
  `evidence_relpath` VARCHAR(255) DEFAULT NULL COMMENT 'Optional relative JPEG under files/attendance/',
  `request_ip` VARCHAR(64) DEFAULT NULL,
  `context` VARCHAR(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_compare_user_time` (`user_id`, `compared_at`),
  KEY `idx_compare_match_time` (`is_match`, `compared_at`),
  CONSTRAINT `fk_compare_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
