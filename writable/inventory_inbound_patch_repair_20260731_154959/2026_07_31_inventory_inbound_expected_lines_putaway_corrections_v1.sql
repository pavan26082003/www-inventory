-- Inventory Inbound Expected Lines and Putaway Corrections v1
-- Target: inventory_db, MySQL 8
-- Additive/state-safe migration. Does not move or post existing stock.

SET NAMES utf8mb4;
SET @schema_name := DATABASE();

DROP PROCEDURE IF EXISTS inv_add_column_if_missing;
DELIMITER $$
CREATE PROCEDURE inv_add_column_if_missing(
    IN p_table VARCHAR(128),
    IN p_column VARCHAR(128),
    IN p_definition TEXT
)
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table AND COLUMN_NAME = p_column
    ) THEN
        SET @ddl := CONCAT('ALTER TABLE `', p_table, '` ADD COLUMN `', p_column, '` ', p_definition);
        PREPARE stmt FROM @ddl;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS inv_drop_index_if_exists;
DELIMITER $$
CREATE PROCEDURE inv_drop_index_if_exists(IN p_table VARCHAR(128), IN p_index VARCHAR(128))
BEGIN
    IF EXISTS (
        SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table AND INDEX_NAME = p_index
    ) THEN
        SET @ddl := CONCAT('ALTER TABLE `', p_table, '` DROP INDEX `', p_index, '`');
        PREPARE stmt FROM @ddl;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS inv_add_index_if_missing;
DELIMITER $$
CREATE PROCEDURE inv_add_index_if_missing(
    IN p_table VARCHAR(128),
    IN p_index VARCHAR(128),
    IN p_definition TEXT
)
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table AND INDEX_NAME = p_index
    ) THEN
        SET @ddl := CONCAT('ALTER TABLE `', p_table, '` ADD ', p_definition);
        PREPARE stmt FROM @ddl;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END$$
DELIMITER ;

CREATE TABLE IF NOT EXISTS `inventory_inbound_delivery_items` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `brand_id` bigint UNSIGNED NOT NULL,
  `inbound_delivery_id` bigint UNSIGNED NOT NULL,
  `source_module` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'inventory',
  `source_line_id` bigint UNSIGNED DEFAULT NULL,
  `source_line_key` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `line_no` int UNSIGNED NOT NULL DEFAULT 1,
  `item_id` bigint UNSIGNED DEFAULT NULL,
  `item_code_snapshot` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `item_name_snapshot` varchar(220) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expected_quantity` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `uom_id` bigint UNSIGNED DEFAULT NULL,
  `uom_code_snapshot` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unit_cost` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `line_status` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'expected',
  `notes` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by_user_id` bigint UNSIGNED DEFAULT NULL,
  `updated_by_user_id` bigint UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_inv_inbound_expected_source` (`brand_id`,`inbound_delivery_id`,`source_line_key`),
  KEY `idx_inv_inbound_expected_delivery` (`brand_id`,`inbound_delivery_id`,`line_status`),
  KEY `idx_inv_inbound_expected_item` (`brand_id`,`item_id`),
  KEY `idx_inv_inbound_expected_source_line` (`brand_id`,`source_module`,`source_line_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS `inventory_inbound_receipt_events` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `brand_id` bigint UNSIGNED NOT NULL,
  `inbound_delivery_id` bigint UNSIGNED NOT NULL,
  `wave_no` int UNSIGNED NOT NULL,
  `idempotency_key` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `receipt_reference` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `receipt_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'posted',
  `received_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by_user_id` bigint UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_inv_inbound_receipt_idem` (`brand_id`,`inbound_delivery_id`,`idempotency_key`),
  UNIQUE KEY `uq_inv_inbound_receipt_wave` (`brand_id`,`inbound_delivery_id`,`wave_no`),
  KEY `idx_inv_inbound_receipt_status` (`brand_id`,`receipt_status`,`received_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inventory_inbound_receipt_event_lines` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `brand_id` bigint UNSIGNED NOT NULL,
  `receipt_event_id` bigint UNSIGNED NOT NULL,
  `inbound_delivery_id` bigint UNSIGNED NOT NULL,
  `inbound_delivery_item_id` bigint UNSIGNED NOT NULL,
  `item_id` bigint UNSIGNED NOT NULL,
  `received_quantity` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `accepted_quantity` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `damaged_quantity` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `rejected_quantity` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `uom_id` bigint UNSIGNED DEFAULT NULL,
  `unit_cost` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `batch_no` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `batch_id` bigint UNSIGNED DEFAULT NULL,
  `serial_id` bigint UNSIGNED DEFAULT NULL,
  `reason_code` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `remarks` varchar(2000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_inv_inbound_receipt_event_line` (`brand_id`,`receipt_event_id`,`inbound_delivery_item_id`),
  KEY `idx_inv_inbound_receipt_line_expected` (`brand_id`,`inbound_delivery_id`,`inbound_delivery_item_id`),
  KEY `idx_inv_inbound_receipt_line_item` (`brand_id`,`item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CALL inv_add_column_if_missing('inventory_inbound_deliveries', 'assignment_status', "varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending' AFTER `putaway_status`");
CALL inv_add_column_if_missing('inventory_inbound_deliveries', 'source_delivery_key', "varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `reference_id`");
CALL inv_add_column_if_missing('inventory_inbound_deliveries', 'source_reference_no', "varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `source_delivery_key`");
CALL inv_add_column_if_missing('inventory_inbound_deliveries', 'manual_receipt_reason', "varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `source_reference_no`");
CALL inv_add_column_if_missing('inventory_inbound_deliveries', 'remarks', "text COLLATE utf8mb4_unicode_ci AFTER `manual_receipt_reason`");
CALL inv_add_column_if_missing('inventory_inbound_deliveries', 'row_version', "int UNSIGNED NOT NULL DEFAULT 1 AFTER `remarks`");

CALL inv_add_column_if_missing('inventory_inbound_receiving_lines', 'inbound_delivery_item_id', "bigint UNSIGNED DEFAULT NULL AFTER `inbound_delivery_id`");
CALL inv_add_column_if_missing('inventory_inbound_receiving_lines', 'source_line_id', "bigint UNSIGNED DEFAULT NULL AFTER `inbound_delivery_item_id`");
CALL inv_add_column_if_missing('inventory_inbound_receiving_lines', 'uom_id', "bigint UNSIGNED DEFAULT NULL AFTER `item_name`");
CALL inv_add_column_if_missing('inventory_inbound_receiving_lines', 'unit_cost', "decimal(18,4) NOT NULL DEFAULT '0.0000' AFTER `uom_id`");
CALL inv_add_column_if_missing('inventory_inbound_receiving_lines', 'exception_posted_quantity', "decimal(18,4) NOT NULL DEFAULT '0.0000' AFTER `posted_quantity`");
CALL inv_add_column_if_missing('inventory_inbound_receiving_lines', 'quarantine_location_id', "bigint UNSIGNED DEFAULT NULL AFTER `storage_location_id`");
CALL inv_add_column_if_missing('inventory_inbound_receiving_lines', 'row_version', "int UNSIGNED NOT NULL DEFAULT 1 AFTER `receiving_remarks`");

CALL inv_add_column_if_missing('inventory_putaway_tasks', 'wave_no', "int UNSIGNED NOT NULL DEFAULT 1 AFTER `inbound_delivery_id`");

UPDATE inventory_inbound_deliveries
SET assignment_status = CASE
    WHEN COALESCE(warehouse_id,0) > 0 AND COALESCE(receiving_location_id,0) > 0 THEN 'assigned'
    ELSE 'pending'
END
WHERE assignment_status IS NULL OR assignment_status = '' OR assignment_status = 'pending';

-- Existing receiving data can be linked where one unique item row maps safely.
UPDATE inventory_inbound_receiving_lines rl
JOIN inventory_inbound_delivery_items el
  ON el.brand_id = rl.brand_id
 AND el.inbound_delivery_id = rl.inbound_delivery_id
 AND el.item_id = rl.item_id
SET rl.inbound_delivery_item_id = el.id,
    rl.source_line_id = el.source_line_id,
    rl.uom_id = el.uom_id,
    rl.unit_cost = CASE WHEN rl.unit_cost > 0 THEN rl.unit_cost ELSE el.unit_cost END
WHERE rl.inbound_delivery_item_id IS NULL;

CALL inv_drop_index_if_exists('inventory_inbound_receiving_lines', 'uq_inbound_item');
CALL inv_add_index_if_missing('inventory_inbound_receiving_lines', 'uq_inv_inbound_receiving_expected', 'UNIQUE KEY `uq_inv_inbound_receiving_expected` (`brand_id`,`inbound_delivery_id`,`inbound_delivery_item_id`)');
CALL inv_add_index_if_missing('inventory_inbound_receiving_lines', 'idx_inv_receiving_source_line', 'KEY `idx_inv_receiving_source_line` (`brand_id`,`source_line_id`)');
CALL inv_add_index_if_missing('inventory_inbound_receiving_lines', 'idx_inv_receiving_post_state', 'KEY `idx_inv_receiving_post_state` (`brand_id`,`inbound_delivery_id`,`posted_quantity`,`exception_posted_quantity`)');

CALL inv_drop_index_if_exists('inventory_putaway_tasks', 'uq_inv_putaway_task_inbound');
CALL inv_add_index_if_missing('inventory_putaway_tasks', 'uq_inv_putaway_task_wave', 'UNIQUE KEY `uq_inv_putaway_task_wave` (`brand_id`,`inbound_delivery_id`,`wave_no`)');
CALL inv_add_index_if_missing('inventory_inbound_deliveries', 'idx_inv_inbound_assignment', 'KEY `idx_inv_inbound_assignment` (`brand_id`,`branch_id`,`assignment_status`,`inbound_status`)');
CALL inv_add_index_if_missing('inventory_inbound_deliveries', 'idx_inv_inbound_source_delivery', 'KEY `idx_inv_inbound_source_delivery` (`brand_id`,`source_module`,`reference_type`,`reference_id`,`source_delivery_key`)');

DROP PROCEDURE IF EXISTS inv_add_column_if_missing;
DROP PROCEDURE IF EXISTS inv_drop_index_if_exists;
DROP PROCEDURE IF EXISTS inv_add_index_if_missing;
