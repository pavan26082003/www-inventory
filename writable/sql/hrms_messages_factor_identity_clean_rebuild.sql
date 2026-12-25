-- =============================================================================
-- HRMS Messages — CLEAN Factor-identity rebuild
-- File: writable/sql/hrms_messages_factor_identity_clean_rebuild.sql
--
-- WARNING:
--   Executing this script DELETES all existing HRMS Messages test data.
--   It drops and recreates ONLY these four tables:
--     hrms_message_attachments
--     hrms_message_thread_members
--     hrms_messages
--     hrms_message_threads
--
-- DOES NOT modify:
--   hrms_users, attendance, roles, permissions, announcements,
--   recruitment, exit, ER, performance, or any other HRMS tables.
--
-- Identity rule:
--   All messaging participant columns store E-Factor factor_user_id
--   (= factor_db2.users.id / hrms_users.factor_user_id).
--   Never store hrms_users.id or external_user_id here.
--
-- Target: MySQL 5.7+ / 8.x
--
-- EXECUTION ORDER:
--   1. Backup hrms_db (optional but recommended).
--   2. USE `hrms_db`;
--   3. Run this entire script.
-- =============================================================================

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `hrms_message_attachments`;
DROP TABLE IF EXISTS `hrms_messages`;
DROP TABLE IF EXISTS `hrms_message_thread_members`;
DROP TABLE IF EXISTS `hrms_message_threads`;

SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------------------------------
-- Conversations / threads
-- direct_key = min(factor_user_id):max(factor_user_id) for direct chats; NULL for groups
-- -----------------------------------------------------------------------------
CREATE TABLE `hrms_message_threads` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `thread_type` enum('direct','group') NOT NULL DEFAULT 'direct',
  `direct_key` varchar(100) DEFAULT NULL COMMENT 'Factor pair key min:max; NULL for groups',
  `title` varchar(180) DEFAULT NULL,
  `created_by_factor_user_id` bigint unsigned NOT NULL COMMENT 'E-Factor users.id',
  `last_message_id` bigint unsigned DEFAULT NULL,
  `last_message_at` datetime DEFAULT NULL,
  `last_message_preview` varchar(500) DEFAULT NULL,
  `status` enum('active','archived','deleted') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_message_direct_key` (`brand_id`,`direct_key`),
  KEY `idx_hrms_msg_threads_brand` (`brand_id`),
  KEY `idx_hrms_msg_threads_type` (`thread_type`),
  KEY `idx_hrms_msg_threads_status` (`status`),
  KEY `idx_hrms_msg_threads_created_by_factor` (`created_by_factor_user_id`),
  KEY `idx_hrms_msg_threads_last` (`brand_id`,`last_message_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Membership (Factor identity only)
-- -----------------------------------------------------------------------------
CREATE TABLE `hrms_message_thread_members` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `thread_id` bigint unsigned NOT NULL,
  `factor_user_id` bigint unsigned NOT NULL COMMENT 'E-Factor users.id',
  `member_role` enum('owner','member') NOT NULL DEFAULT 'member',
  `last_read_message_id` bigint unsigned DEFAULT NULL,
  `last_read_at` datetime DEFAULT NULL,
  `unread_count` int unsigned NOT NULL DEFAULT '0',
  `is_archived` tinyint(1) NOT NULL DEFAULT '0',
  `is_muted` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('pending','active','left','removed') NOT NULL DEFAULT 'active',
  `joined_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_msg_member_factor` (`thread_id`,`factor_user_id`),
  KEY `idx_hrms_msg_member_brand` (`brand_id`),
  KEY `idx_hrms_msg_member_thread` (`thread_id`),
  KEY `idx_hrms_msg_member_factor_user` (`factor_user_id`),
  KEY `idx_hrms_msg_member_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Messages (Factor sender only)
-- -----------------------------------------------------------------------------
CREATE TABLE `hrms_messages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `thread_id` bigint unsigned NOT NULL,
  `sender_factor_user_id` bigint unsigned NOT NULL COMMENT 'E-Factor users.id',
  `message_type` enum('text','attachment','system') NOT NULL DEFAULT 'text',
  `body` text,
  `has_attachments` tinyint(1) NOT NULL DEFAULT '0',
  `is_deleted` tinyint(1) NOT NULL DEFAULT '0',
  `deleted_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_messages_brand` (`brand_id`),
  KEY `idx_hrms_messages_thread` (`thread_id`),
  KEY `idx_hrms_messages_sender_factor` (`sender_factor_user_id`),
  KEY `idx_hrms_messages_thread_created` (`thread_id`,`created_at`),
  KEY `idx_hrms_messages_thread_id` (`thread_id`,`id`),
  KEY `idx_hrms_messages_deleted` (`is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Attachments (Factor uploader only; storage paths unchanged in app)
-- -----------------------------------------------------------------------------
CREATE TABLE `hrms_message_attachments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `thread_id` bigint unsigned NOT NULL,
  `message_id` bigint unsigned NOT NULL,
  `uploaded_by_factor_user_id` bigint unsigned NOT NULL COMMENT 'E-Factor users.id',
  `original_name` varchar(255) NOT NULL,
  `stored_name` varchar(255) NOT NULL,
  `file_path` varchar(600) NOT NULL,
  `mime_type` varchar(150) DEFAULT NULL,
  `extension` varchar(20) DEFAULT NULL,
  `size_bytes` bigint unsigned NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_msg_attach_brand` (`brand_id`),
  KEY `idx_hrms_msg_attach_thread` (`thread_id`),
  KEY `idx_hrms_msg_attach_message` (`message_id`),
  KEY `idx_hrms_msg_attach_uploaded_by_factor` (`uploaded_by_factor_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Smoke checks (read-only)
-- -----------------------------------------------------------------------------
SHOW COLUMNS FROM `hrms_message_threads`;
SHOW COLUMNS FROM `hrms_message_thread_members`;
SHOW COLUMNS FROM `hrms_messages`;
SHOW COLUMNS FROM `hrms_message_attachments`;

SELECT 'hrms_message_threads' AS tbl, COUNT(*) AS c FROM `hrms_message_threads`
UNION ALL SELECT 'hrms_message_thread_members', COUNT(*) FROM `hrms_message_thread_members`
UNION ALL SELECT 'hrms_messages', COUNT(*) FROM `hrms_messages`
UNION ALL SELECT 'hrms_message_attachments', COUNT(*) FROM `hrms_message_attachments`;
