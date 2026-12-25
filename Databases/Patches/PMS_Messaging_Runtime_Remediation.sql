-- PMS Messages runtime remediation
-- Target: project_management_db
-- Scope: only the three enhancement tables required by the installed runtime
-- Safe to rerun: CREATE TABLE IF NOT EXISTS preserves existing rows and IDs.

USE `project_management_db`;

CREATE TABLE IF NOT EXISTS `pm_message_reactions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `brand_id` INT UNSIGNED NOT NULL,
    `thread_id` BIGINT UNSIGNED NOT NULL,
    `message_id` BIGINT UNSIGNED NOT NULL,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `reaction_key` VARCHAR(32) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_pm_message_reaction_user` (`brand_id`, `message_id`, `user_id`, `reaction_key`),
    KEY `idx_pm_message_reactions_thread` (`brand_id`, `thread_id`, `message_id`),
    KEY `idx_pm_message_reactions_user` (`brand_id`, `user_id`, `created_at`),
    CONSTRAINT `fk_pm_message_reactions_thread`
        FOREIGN KEY (`thread_id`) REFERENCES `pm_message_threads` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_pm_message_reactions_message`
        FOREIGN KEY (`message_id`) REFERENCES `pm_messages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pm_message_saves` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `brand_id` INT UNSIGNED NOT NULL,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `thread_id` BIGINT UNSIGNED NOT NULL,
    `message_id` BIGINT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_pm_message_save_user` (`brand_id`, `user_id`, `message_id`),
    KEY `idx_pm_message_saves_user` (`brand_id`, `user_id`, `created_at`, `id`),
    KEY `idx_pm_message_saves_thread` (`brand_id`, `thread_id`, `message_id`),
    CONSTRAINT `fk_pm_message_saves_thread`
        FOREIGN KEY (`thread_id`) REFERENCES `pm_message_threads` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_pm_message_saves_message`
        FOREIGN KEY (`message_id`) REFERENCES `pm_messages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pm_message_pins` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `brand_id` INT UNSIGNED NOT NULL,
    `thread_id` BIGINT UNSIGNED NOT NULL,
    `message_id` BIGINT UNSIGNED NOT NULL,
    `pinned_by_user_id` BIGINT UNSIGNED NOT NULL,
    `pinned_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_pm_message_pin_thread` (`brand_id`, `thread_id`, `message_id`),
    KEY `idx_pm_message_pins_list` (`brand_id`, `thread_id`, `pinned_at`, `id`),
    KEY `idx_pm_message_pins_user` (`brand_id`, `pinned_by_user_id`, `pinned_at`),
    CONSTRAINT `fk_pm_message_pins_thread`
        FOREIGN KEY (`thread_id`) REFERENCES `pm_message_threads` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_pm_message_pins_message`
        FOREIGN KEY (`message_id`) REFERENCES `pm_messages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
