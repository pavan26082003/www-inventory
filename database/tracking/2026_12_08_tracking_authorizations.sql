-- tracking_db incremental authorization grants.
-- Rerunnable. Does not rebuild tracking_sessions or GPS history.
-- PHP 7.4 / MySQL 5.7 and 8 compatible.

CREATE TABLE IF NOT EXISTS `tracking_authorizations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `token_hash` CHAR(64) NOT NULL,
  `source_module` VARCHAR(40) NOT NULL,
  `purpose` VARCHAR(80) NOT NULL DEFAULT '',
  `reference_type` VARCHAR(80) NOT NULL DEFAULT '',
  `reference_id` VARCHAR(64) NOT NULL DEFAULT '',
  `holder_factor_user_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `holder_hrms_user_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `grid_id` VARCHAR(64) NULL,
  `brand_id` VARCHAR(64) NOT NULL DEFAULT '',
  `branch_id` VARCHAR(64) NOT NULL DEFAULT '',
  `operations` VARCHAR(120) NOT NULL DEFAULT 'start',
  `scope` VARCHAR(20) NOT NULL DEFAULT 'owner',
  `subject_ids` TEXT NULL,
  `expires_at` DATETIME NOT NULL,
  `consumed_at` DATETIME NULL,
  `consumed_session_id` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tracking_auth_token` (`token_hash`),
  KEY `idx_tracking_auth_holder` (`holder_factor_user_id`, `expires_at`),
  KEY `idx_tracking_auth_brand` (`brand_id`, `source_module`, `expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Upgrade older installs that created the table without consumed_session_id.
SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tracking_authorizations' AND COLUMN_NAME = 'consumed_session_id');
SET @sql := IF(@col = 0,
  'ALTER TABLE `tracking_authorizations` ADD COLUMN `consumed_session_id` BIGINT UNSIGNED NULL AFTER `consumed_at`',
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tracking_authorizations' AND COLUMN_NAME = 'grid_id');
SET @sql := IF(@col = 0,
  'ALTER TABLE `tracking_authorizations` ADD COLUMN `grid_id` VARCHAR(64) NULL AFTER `holder_hrms_user_id`',
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
