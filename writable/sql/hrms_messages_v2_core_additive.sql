-- =============================================================================
-- HRMS Messages V2 Core — additive schema only
-- File: writable/sql/hrms_messages_v2_core_additive.sql
--
-- DOES NOT drop/rebuild messaging tables.
-- Existing message data survives.
-- DOES NOT modify hrms_users or unrelated HRMS tables.
--
-- Target: MySQL 5.7+ / 8.x
-- =============================================================================

USE `hrms_db`;

-- -----------------------------------------------------------------------------
-- hrms_messages: reply + edit support
-- -----------------------------------------------------------------------------
SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_messages' AND COLUMN_NAME = 'reply_to_message_id'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE `hrms_messages` ADD COLUMN `reply_to_message_id` bigint unsigned DEFAULT NULL AFTER `body`, ADD KEY `idx_hrms_messages_reply_to` (`reply_to_message_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_messages' AND COLUMN_NAME = 'edited_at'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE `hrms_messages` ADD COLUMN `edited_at` datetime DEFAULT NULL AFTER `updated_at`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_messages' AND COLUMN_NAME = 'deleted_by_factor_user_id'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE `hrms_messages` ADD COLUMN `deleted_by_factor_user_id` bigint unsigned DEFAULT NULL AFTER `deleted_at`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Fulltext for conversation search (body) — ignore failure on engines without FULLTEXT
-- Optional; LIKE fallback remains in application code.
-- ALTER TABLE `hrms_messages` ADD FULLTEXT KEY `ft_hrms_messages_body` (`body`);

-- -----------------------------------------------------------------------------
-- hrms_message_thread_members: pin (mute/archive already exist)
-- -----------------------------------------------------------------------------
SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_message_thread_members' AND COLUMN_NAME = 'is_pinned'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE `hrms_message_thread_members` ADD COLUMN `is_pinned` tinyint(1) NOT NULL DEFAULT 0 AFTER `is_muted`, ADD KEY `idx_hrms_msg_member_pinned` (`brand_id`,`factor_user_id`,`is_pinned`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- -----------------------------------------------------------------------------
-- Reactions
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `hrms_message_reactions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `thread_id` bigint unsigned NOT NULL,
  `message_id` bigint unsigned NOT NULL,
  `factor_user_id` bigint unsigned NOT NULL COMMENT 'E-Factor users.id',
  `reaction` varchar(32) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_msg_reaction` (`message_id`,`factor_user_id`,`reaction`),
  KEY `idx_hrms_msg_reaction_thread` (`thread_id`),
  KEY `idx_hrms_msg_reaction_brand` (`brand_id`),
  KEY `idx_hrms_msg_reaction_user` (`factor_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SHOW COLUMNS FROM `hrms_messages` LIKE 'reply_to_message_id';
SHOW COLUMNS FROM `hrms_messages` LIKE 'edited_at';
SHOW COLUMNS FROM `hrms_message_thread_members` LIKE 'is_pinned';
SHOW TABLES LIKE 'hrms_message_reactions';
