-- ============================================================
-- Field Operations: Field Agent profile reconciliation
-- Target: MySQL 5.7+ / MariaDB 10.2+
-- Safe to re-run (idempotent).
-- Run against: hrms_db
--
-- Purpose:
--   After Attendance ↔ Field Operations separation, Field Agent
--   eligibility is owned by hrms_field_employee_profiles.
--   Legitimate active Attendance profiles with
--   profile_type='field_work' are copied into the new table when
--   a Field Ops profile does not already exist.
--
-- Guards:
--   - employee must exist in same brand
--   - employee must be user_type='employee'
--   - employee must be status='active'
--   - old profile must be profile_type='field_work' AND status='active'
--   - does NOT overwrite existing Field Ops profiles
--   - uniqueness: (brand_id, user_id)
-- ============================================================

CREATE TABLE IF NOT EXISTS `hrms_field_employee_profiles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `brand_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `profile_name` VARCHAR(180) NOT NULL DEFAULT 'Field Agent',
  `tracking_required` TINYINT(1) NOT NULL DEFAULT 1,
  `proof_required` TINYINT(1) NOT NULL DEFAULT 1,
  `geofence_required` TINYINT(1) NOT NULL DEFAULT 1,
  `manager_review_required` TINYINT(1) NOT NULL DEFAULT 1,
  `default_radius_meters` DECIMAL(10,2) DEFAULT 100.00,
  `status` ENUM('active','inactive','archived') NOT NULL DEFAULT 'active',
  `notes` TEXT NULL,
  `created_by_user_id` BIGINT UNSIGNED NULL,
  `updated_by_user_id` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_field_employee_profile` (`brand_id`, `user_id`),
  KEY `idx_hrms_field_employee_profiles_status` (`brand_id`, `status`),
  KEY `idx_hrms_field_employee_profiles_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `hrms_field_employee_profiles` (
  `brand_id`,
  `user_id`,
  `profile_name`,
  `tracking_required`,
  `proof_required`,
  `geofence_required`,
  `manager_review_required`,
  `default_radius_meters`,
  `status`,
  `notes`,
  `created_at`,
  `updated_at`
)
SELECT
  p.`brand_id`,
  p.`user_id`,
  COALESCE(NULLIF(TRIM(p.`profile_name`), ''), 'Field Agent') AS profile_name,
  1 AS tracking_required,
  1 AS proof_required,
  1 AS geofence_required,
  1 AS manager_review_required,
  100.00 AS default_radius_meters,
  'active' AS status,
  'Reconciled from Attendance field_work profile' AS notes,
  NOW() AS created_at,
  NOW() AS updated_at
FROM `hrms_employee_attendance_profiles` p
INNER JOIN `hrms_users` u
  ON u.`id` = p.`user_id`
 AND u.`brand_id` = p.`brand_id`
LEFT JOIN `hrms_field_employee_profiles` n
  ON n.`brand_id` = p.`brand_id`
 AND n.`user_id` = p.`user_id`
WHERE p.`profile_type` = 'field_work'
  AND p.`status` = 'active'
  AND u.`user_type` = 'employee'
  AND u.`status` = 'active'
  AND n.`id` IS NULL;
