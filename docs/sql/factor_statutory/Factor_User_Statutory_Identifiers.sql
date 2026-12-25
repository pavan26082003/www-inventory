-- =============================================================================
-- Factor: user_statutory_identifiers
-- Person-level PAN / UAN / ESIC insurance numbers (encrypted at rest).
-- MySQL 5.7 compatible · utf8mb4_unicode_ci
-- Apply to the Factor schema in use (factor_db2 local / factor_db1 production).
-- Idempotent: CREATE TABLE IF NOT EXISTS only. No truncates. No HRMS changes.
-- =============================================================================

CREATE TABLE IF NOT EXISTS `user_statutory_identifiers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `pan_encrypted` varbinary(1024) DEFAULT NULL,
  `pan_hash` char(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pan_last4` char(4) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `uan_encrypted` varbinary(1024) DEFAULT NULL,
  `uan_hash` char(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `uan_last4` char(4) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `esi_encrypted` varbinary(1024) DEFAULT NULL,
  `esi_hash` char(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `esi_last4` char(4) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by_user_id` int(11) DEFAULT NULL,
  `updated_by_user_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_factor_stat_id_user` (`user_id`),
  KEY `idx_factor_stat_id_pan_hash` (`pan_hash`),
  KEY `idx_factor_stat_id_uan_hash` (`uan_hash`),
  KEY `idx_factor_stat_id_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
