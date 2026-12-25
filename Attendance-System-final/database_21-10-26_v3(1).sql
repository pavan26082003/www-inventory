-- =============================================================
-- Attendance System database
-- All employee, face, recognition and attendance data is isolated
-- in this new database. No ERP or legacy database is required.
-- =============================================================

CREATE DATABASE IF NOT EXISTS attendance_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE attendance_db;

SET FOREIGN_KEY_CHECKS=0;

DROP VIEW IF EXISTS v_daily_attendance;
DROP TABLE IF EXISTS attendance_event_audit;
DROP TABLE IF EXISTS attendance_events;
DROP TABLE IF EXISTS attendance_sessions;
DROP TABLE IF EXISTS attendance_devices;
DROP TABLE IF EXISTS comparison_logs;
DROP TABLE IF EXISTS face_data;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS system_settings;

SET FOREIGN_KEY_CHECKS=1;

-- -------------------------------------------------------------
-- Brand and branch attributes live in users; no master tables are required.
-- -------------------------------------------------------------
-- Employee/user master.
-- Employee Code is required for employees (validated by PHP), and is always NULL
-- for owner/admin login accounts so reserved codes cannot block CSV imports.
-- Owner/admin users require a password; normal employees do not.
-- Password is intentionally stored as plain text per the current
-- project requirement and is never exposed through APIs.
-- -------------------------------------------------------------
CREATE TABLE users (
    id INT NOT NULL AUTO_INCREMENT,
    employee_code VARCHAR(80) NULL DEFAULT NULL,
    external_user_id BIGINT UNSIGNED DEFAULT NULL,
    identity_source VARCHAR(60) NOT NULL DEFAULT 'attendance_system',
    external_email VARCHAR(180) DEFAULT NULL,
    display_name VARCHAR(180) DEFAULT NULL,
    first_name VARCHAR(100) DEFAULT NULL,
    last_name VARCHAR(100) DEFAULT NULL,
    name VARCHAR(180) NOT NULL,
    email VARCHAR(180) NULL DEFAULT NULL,
    phone VARCHAR(50) DEFAULT NULL,
    profile_photo_path VARCHAR(255) DEFAULT NULL,
    brand VARCHAR(180) DEFAULT NULL,
    branch VARCHAR(180) DEFAULT NULL,
    brand_id VARCHAR(180) DEFAULT NULL,
    branch_id VARCHAR(180) DEFAULT NULL,
    user_type ENUM('owner','admin','employee','vendor','customer','external','system') NOT NULL DEFAULT 'employee',
    employement_type VARCHAR(80) NULL DEFAULT NULL COMMENT 'Employee work arrangement; optional',
    status ENUM('active','inactive','suspended','archived') NOT NULL DEFAULT 'active',
    password VARCHAR(255) DEFAULT NULL,
    department VARCHAR(120) DEFAULT NULL,
    designation VARCHAR(120) DEFAULT NULL,
    joined_at DATE DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    last_seen_at DATETIME DEFAULT NULL,
    last_synced_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_employee_code (employee_code),
    KEY idx_users_email (email),
    UNIQUE KEY uq_users_identity_external (identity_source, external_user_id),
    KEY idx_users_status (status),
    KEY idx_users_brand_branch (brand_id, branch_id, status),
    KEY idx_users_name (name),
    KEY idx_users_department (department)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Development owner/admin account. Change the password before production use.
INSERT INTO users
(identity_source, display_name, name, email, brand, branch, brand_id, branch_id, user_type, status, password)
VALUES
( 'attendance_system', 'Attendance Administrator', 'Attendance Administrator', 'admin@attendance.local', 'Default Brand', 'Main Branch', '1', '1', 'admin', 'active', 'ChangeMe@123');


-- -------------------------------------------------------------
-- Owner account for user management.
-- -------------------------------------------------------------
INSERT INTO users
(identity_source, display_name, name, email, brand, branch, brand_id, branch_id, user_type, status, password)
VALUES
( 'attendance_system', 'Attendance Owner', 'Attendance Owner', 'owner@attendance.local', 'Default Brand', 'Main Branch', '1', '1', 'owner', 'active', 'ChangeMe@123');

-- -------------------------------------------------------------
-- Face data: same logical schema as the original face_data table.
-- This table is the face store used by the unchanged FaceModel.
-- -------------------------------------------------------------
CREATE TABLE face_data (
    id INT NOT NULL AUTO_INCREMENT,
    user_id INT NOT NULL,
    descriptor JSON DEFAULT NULL,
    -- Pure Base64-encoded image content; no data:image/...;base64, prefix.
    image_data LONGTEXT COLLATE utf8mb4_general_ci,
    face_confidence FLOAT DEFAULT NULL,
    is_primary TINYINT(1) DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_face_user (user_id),
    KEY idx_face_primary (user_id, is_primary),
    CONSTRAINT fk_face_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -------------------------------------------------------------
-- Recognition/comparison history. Core FaceModel writes to this.
-- Extra nullable columns allow richer recognition APIs later.
-- -------------------------------------------------------------
CREATE TABLE comparison_logs (
    id INT NOT NULL AUTO_INCREMENT,
    user_id INT NOT NULL,
    match_percentage FLOAT NULL,
    is_match TINYINT(1) NULL,
    mode ENUM('live','upload') NOT NULL DEFAULT 'live',
    liveness_passed TINYINT(1) NULL,
    compared_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    latitude DECIMAL(12,8) NULL,
    longitude DECIMAL(12,8) NULL,
    location_name VARCHAR(180) NULL,
    image_data LONGTEXT NULL,
    request_ip VARCHAR(64) NULL,
    context VARCHAR(50) NULL,
    PRIMARY KEY (id),
    KEY idx_compare_user_time (user_id, compared_at),
    KEY idx_compare_match_time (is_match, compared_at),
    CONSTRAINT fk_compare_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Attendance device metadata.
-- -------------------------------------------------------------
CREATE TABLE attendance_devices (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    brand_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
    branch_id BIGINT UNSIGNED DEFAULT 1,
    device_uid VARCHAR(120) NOT NULL,
    device_name VARCHAR(180) NOT NULL,
    device_type ENUM('face_web','face_kiosk','mobile','fingerprint','rfid','qr','manual','api','hybrid') NOT NULL DEFAULT 'face_web',
    source_system VARCHAR(80) NOT NULL DEFAULT 'attendance_system',
    location_name VARCHAR(180) NULL,
    latitude DECIMAL(12,8) NULL,
    longitude DECIMAL(12,8) NULL,
    timezone VARCHAR(80) NOT NULL DEFAULT 'Asia/Kolkata',
    status ENUM('active','inactive','maintenance','retired') NOT NULL DEFAULT 'active',
    last_seen_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_device_uid (brand_id, device_uid),
    KEY idx_device_brand_branch (brand_id, branch_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO attendance_devices
(brand_id, branch_id, device_uid, device_name, device_type, location_name, timezone)
VALUES
(1,1,'ATTENDANCE-FACE-WEB-01','Face Attendance Web Portal','face_web','Employee Portal / Web Camera','Asia/Kolkata');

-- -------------------------------------------------------------
-- One check-in -> one check-out pair = one session.
-- Multiple sessions can exist on the same date.
-- -------------------------------------------------------------
CREATE TABLE attendance_sessions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    session_uid VARCHAR(180) NOT NULL,
    user_id INT NOT NULL,
    event_date DATE NOT NULL,
    check_in_at DATETIME NOT NULL,
    check_out_at DATETIME NULL,
    check_in_latitude DECIMAL(12,8) NULL,
    check_in_longitude DECIMAL(12,8) NULL,
    check_in_location VARCHAR(180) NULL,
    check_out_latitude DECIMAL(12,8) NULL,
    check_out_longitude DECIMAL(12,8) NULL,
    check_out_location VARCHAR(180) NULL,
    duration_seconds INT UNSIGNED NOT NULL DEFAULT 0,
    status ENUM('open','completed','cancelled','corrected') NOT NULL DEFAULT 'open',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_session_uid (session_uid),
    KEY idx_session_user_date (user_id, event_date),
    KEY idx_session_open (user_id, event_date, status),
    CONSTRAINT fk_session_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Attendance event log. Designed to support the previously
-- developed filter set and future API response shape.
-- -------------------------------------------------------------
CREATE TABLE attendance_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    source_event_uid VARCHAR(180) NOT NULL,
    batch_uid VARCHAR(180) NULL,
    brand_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
    branch_id BIGINT UNSIGNED NULL DEFAULT 1,
    user_id INT NOT NULL,
    session_id BIGINT UNSIGNED NULL,
    device_uid VARCHAR(120) NOT NULL,
    device_user_code VARCHAR(120) NULL,
    employee_code_snapshot VARCHAR(80) NULL,
    employee_name_snapshot VARCHAR(180) NULL,
    timezone VARCHAR(80) NOT NULL DEFAULT 'Asia/Kolkata',
    event_at DATETIME NOT NULL,
    event_date DATE NOT NULL,
    event_type ENUM('check_in','check_out','break_in','break_out','unknown') NOT NULL,
    verification_method ENUM('face','fingerprint','rfid','pin','mobile','qr','manual','api') NOT NULL DEFAULT 'face',
    confidence DECIMAL(6,2) NULL,
    latitude DECIMAL(12,8) NULL,
    longitude DECIMAL(12,8) NULL,
    location_name VARCHAR(180) NULL,
    event_status ENUM('valid','duplicate','voided','corrected','failed') NOT NULL DEFAULT 'valid',
    hrms_import_status ENUM('pending','processed','unmatched','failed','skipped') NOT NULL DEFAULT 'pending',
    hrms_synced_at DATETIME NULL,
    hrms_error_message TEXT NULL,
    raw_payload JSON NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_event_brand_source (brand_id, source_event_uid),
    KEY idx_event_user_date (brand_id, user_id, event_date),
    KEY idx_event_branch_date (brand_id, branch_id, event_date),
    KEY idx_event_device_date (brand_id, device_uid, event_date),
    KEY idx_event_status_date (brand_id, event_status, event_date),
    KEY idx_event_hrms_status (brand_id, hrms_import_status, event_date),
    KEY idx_event_at (brand_id, event_at),
    KEY idx_event_location (location_name),
    CONSTRAINT fk_event_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_event_session FOREIGN KEY (session_id) REFERENCES attendance_sessions(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Audit history for event changes.
-- -------------------------------------------------------------
CREATE TABLE attendance_event_audit (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    attendance_event_id BIGINT UNSIGNED NOT NULL,
    action ENUM('created','updated','voided','corrected','reopened') NOT NULL,
    changed_by_admin_id INT UNSIGNED NULL,
    old_event_json JSON NULL,
    new_event_json JSON NULL,
    changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_audit_event (attendance_event_id),
    CONSTRAINT fk_audit_event FOREIGN KEY (attendance_event_id) REFERENCES attendance_events(id) ON DELETE CASCADE,
    CONSTRAINT fk_audit_admin FOREIGN KEY (changed_by_admin_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Application settings.
-- -------------------------------------------------------------
CREATE TABLE system_settings (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    setting_key VARCHAR(120) NOT NULL,
    setting_value TEXT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_setting_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO system_settings (setting_key, setting_value) VALUES
('match_threshold', '97'),
('duplicate_face_threshold', '97'),
('timezone', 'Asia/Kolkata'),
('location_required', 'true'),
('verification_auto_reset_seconds', '3');

-- -------------------------------------------------------------
-- Reporting view for future APIs/dashboard work.
-- -------------------------------------------------------------
CREATE VIEW v_daily_attendance AS
SELECT
    s.user_id,
    u.employee_code,
    u.name,
    s.event_date,
    COUNT(s.id) AS session_count,
    SUM(CASE WHEN s.status='completed' THEN 1 ELSE 0 END) AS completed_sessions,
    SUM(CASE WHEN s.status='open' THEN 1 ELSE 0 END) AS open_sessions,
    COALESCE(SUM(CASE WHEN s.status='completed' THEN s.duration_seconds ELSE 0 END),0) AS total_work_seconds
FROM attendance_sessions s
JOIN users u ON u.id=s.user_id
GROUP BY s.user_id, u.employee_code, u.name, s.event_date;

COMMIT;
