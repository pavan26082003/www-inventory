-- Production Factor migration for factor_db1 (MySQL 5.7.44).
-- Review and run manually on the production Factor database.
-- Do not import a full database dump. Do not run the local factor_db2 script.
--
-- The 2 November 2026 production export already has:
--   access.branch_id default 'All branches'
--   access.module_access JSON
--   brands.current_owner_user_id
--   subscriptions.module_plan_status
--   subscriptions unique (brand_id, branch_id)
--   user_module_access.branch_id default 'All branches'
-- No ALTER of those tables is required.
--
-- This statement only adds the grant/revoke audit table when it is missing.
-- It does not update users, brands, branches, memberships, or subscriptions.

CREATE TABLE IF NOT EXISTS `access_module_audit` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `actor_user_id` bigint(20) unsigned NOT NULL,
  `target_user_id` bigint(20) unsigned NOT NULL,
  `brand_id` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `branch_id` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `module_key` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `action` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `modules_before` longtext COLLATE utf8mb4_unicode_ci,
  `modules_after` longtext COLLATE utf8mb4_unicode_ci,
  `changed` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_access_module_audit_actor` (`actor_user_id`),
  KEY `idx_access_module_audit_target` (`target_user_id`),
  KEY `idx_access_module_audit_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Verification, read only:
-- SHOW COLUMNS FROM subscriptions LIKE 'module_plan_status';
-- SHOW COLUMNS FROM access LIKE 'branch_id';
-- SELECT id, brand_id, branch_id, JSON_CONTAINS(module_plan_status, '{"module_key":"hrms","status":"active"}') AS hrms_active, expires_at
--   FROM subscriptions WHERE brand_id = 'BR26W3Z5V8AD';
