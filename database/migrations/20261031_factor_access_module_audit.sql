-- Factor module grant/revoke audit.
-- Safe to run more than once. Does not change existing rows.
-- Apply on the Factor database selected by the application's default connection
-- (local factor_db2, production factor_db1). Do not hardcode a schema name.

CREATE TABLE IF NOT EXISTS `access_module_audit` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `actor_user_id` bigint unsigned NOT NULL,
  `target_user_id` bigint unsigned NOT NULL,
  `brand_id` varchar(60) NOT NULL,
  `branch_id` varchar(60) NOT NULL DEFAULT '',
  `module_key` varchar(80) NOT NULL,
  `action` varchar(20) NOT NULL,
  `modules_before` longtext NULL,
  `modules_after` longtext NULL,
  `changed` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_access_module_audit_actor` (`actor_user_id`),
  KEY `idx_access_module_audit_target` (`target_user_id`),
  KEY `idx_access_module_audit_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
