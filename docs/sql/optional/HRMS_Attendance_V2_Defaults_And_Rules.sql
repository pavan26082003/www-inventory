-- HRMS Attendance Settings V2 — Defaults & Financial Rules (Phase 2–5)
-- Target: hrms_db only. Rerunnable. No brand seeds.
USE `hrms_db`;

SELECT DATABASE() AS target_database;

CREATE TABLE IF NOT EXISTS `hrms_attendance_config_init` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `template_id` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `action` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'created',
  `actor_user_id` bigint unsigned DEFAULT NULL,
  `meta_json` json DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_att_cfg_init_brand_template` (`brand_id`,`template_id`),
  KEY `idx_hrms_att_cfg_init_brand` (`brand_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hrms_attendance_financial_adjustments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `payroll_month` date NOT NULL,
  `rule_id` bigint unsigned NOT NULL,
  `evaluation_key` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `adjustment_type` enum('deduction','bonus') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'deduction',
  `amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `status` enum('proposed','approved','rejected','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'proposed',
  `metrics_json` json DEFAULT NULL,
  `payroll_input_id` bigint unsigned DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `reviewed_by_user_id` bigint unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `pushed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_att_fin_adj_eval` (`brand_id`,`user_id`,`payroll_month`,`rule_id`,`evaluation_key`),
  KEY `idx_hrms_att_fin_adj_status` (`brand_id`,`status`,`payroll_month`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SELECT 'HRMS_Attendance_V2_Defaults_And_Rules applied (CREATE IF NOT EXISTS)' AS migration_note;