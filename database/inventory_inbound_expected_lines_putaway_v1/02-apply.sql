-- Inventory Inbound Expected Lines and Putaway Corrections v1
-- Target: inventory_db / MySQL 8.
-- Additive and retry-safe. Does not move or post stock.
-- Importer friendly: uses ordinary statements and prepared DDL only.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS inventory_inbound_delivery_items (
  id bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id bigint UNSIGNED NOT NULL,
  inbound_delivery_id bigint UNSIGNED NOT NULL,
  source_module varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'inventory',
  source_line_id bigint UNSIGNED DEFAULT NULL,
  source_line_key varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  line_no int UNSIGNED NOT NULL DEFAULT 1,
  item_id bigint UNSIGNED DEFAULT NULL,
  item_code_snapshot varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  item_name_snapshot varchar(220) COLLATE utf8mb4_unicode_ci NOT NULL,
  expected_quantity decimal(18,4) NOT NULL DEFAULT '0.0000',
  uom_id bigint UNSIGNED DEFAULT NULL,
  uom_code_snapshot varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  unit_cost decimal(18,4) NOT NULL DEFAULT '0.0000',
  line_status varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'expected',
  notes varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  created_by_user_id bigint UNSIGNED DEFAULT NULL,
  updated_by_user_id bigint UNSIGNED DEFAULT NULL,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_inv_inbound_expected_source (brand_id,inbound_delivery_id,source_line_key),
  KEY idx_inv_inbound_expected_delivery (brand_id,inbound_delivery_id,line_status),
  KEY idx_inv_inbound_expected_item (brand_id,item_id),
  KEY idx_inv_inbound_expected_source_line (brand_id,source_module,source_line_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inventory_inbound_receipt_events (
  id bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id bigint UNSIGNED NOT NULL,
  inbound_delivery_id bigint UNSIGNED NOT NULL,
  wave_no int UNSIGNED NOT NULL,
  idempotency_key varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  receipt_reference varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  receipt_status varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'posted',
  received_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_by_user_id bigint UNSIGNED DEFAULT NULL,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_inv_inbound_receipt_idem (brand_id,inbound_delivery_id,idempotency_key),
  UNIQUE KEY uq_inv_inbound_receipt_wave (brand_id,inbound_delivery_id,wave_no),
  KEY idx_inv_inbound_receipt_status (brand_id,receipt_status,received_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inventory_inbound_receipt_event_lines (
  id bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id bigint UNSIGNED NOT NULL,
  receipt_event_id bigint UNSIGNED NOT NULL,
  inbound_delivery_id bigint UNSIGNED NOT NULL,
  inbound_delivery_item_id bigint UNSIGNED NOT NULL,
  item_id bigint UNSIGNED NOT NULL,
  received_quantity decimal(18,4) NOT NULL DEFAULT '0.0000',
  accepted_quantity decimal(18,4) NOT NULL DEFAULT '0.0000',
  damaged_quantity decimal(18,4) NOT NULL DEFAULT '0.0000',
  rejected_quantity decimal(18,4) NOT NULL DEFAULT '0.0000',
  uom_id bigint UNSIGNED DEFAULT NULL,
  unit_cost decimal(18,4) NOT NULL DEFAULT '0.0000',
  batch_no varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  batch_id bigint UNSIGNED DEFAULT NULL,
  serial_id bigint UNSIGNED DEFAULT NULL,
  reason_code varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  remarks varchar(2000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_inv_inbound_receipt_event_line (brand_id,receipt_event_id,inbound_delivery_item_id),
  KEY idx_inv_inbound_receipt_line_expected (brand_id,inbound_delivery_id,inbound_delivery_item_id),
  KEY idx_inv_inbound_receipt_line_item (brand_id,item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Columns. Each ALTER is conditionally prepared so this file is safe to retry.
SET @inv_sql := IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inventory_inbound_deliveries' AND COLUMN_NAME='assignment_status'),
  'SELECT ''inventory_inbound_deliveries.assignment_status already exists'' AS migration_note',
  'ALTER TABLE inventory_inbound_deliveries ADD COLUMN assignment_status varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT ''pending'''
);
PREPARE inv_stmt FROM @inv_sql; EXECUTE inv_stmt; DEALLOCATE PREPARE inv_stmt;

SET @inv_sql := IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inventory_inbound_deliveries' AND COLUMN_NAME='source_delivery_key'),
  'SELECT ''inventory_inbound_deliveries.source_delivery_key already exists'' AS migration_note',
  'ALTER TABLE inventory_inbound_deliveries ADD COLUMN source_delivery_key varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL'
);
PREPARE inv_stmt FROM @inv_sql; EXECUTE inv_stmt; DEALLOCATE PREPARE inv_stmt;

SET @inv_sql := IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inventory_inbound_deliveries' AND COLUMN_NAME='source_reference_no'),
  'SELECT ''inventory_inbound_deliveries.source_reference_no already exists'' AS migration_note',
  'ALTER TABLE inventory_inbound_deliveries ADD COLUMN source_reference_no varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL'
);
PREPARE inv_stmt FROM @inv_sql; EXECUTE inv_stmt; DEALLOCATE PREPARE inv_stmt;

SET @inv_sql := IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inventory_inbound_deliveries' AND COLUMN_NAME='manual_receipt_reason'),
  'SELECT ''inventory_inbound_deliveries.manual_receipt_reason already exists'' AS migration_note',
  'ALTER TABLE inventory_inbound_deliveries ADD COLUMN manual_receipt_reason varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL'
);
PREPARE inv_stmt FROM @inv_sql; EXECUTE inv_stmt; DEALLOCATE PREPARE inv_stmt;

SET @inv_sql := IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inventory_inbound_deliveries' AND COLUMN_NAME='remarks'),
  'SELECT ''inventory_inbound_deliveries.remarks already exists'' AS migration_note',
  'ALTER TABLE inventory_inbound_deliveries ADD COLUMN remarks text COLLATE utf8mb4_unicode_ci'
);
PREPARE inv_stmt FROM @inv_sql; EXECUTE inv_stmt; DEALLOCATE PREPARE inv_stmt;

SET @inv_sql := IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inventory_inbound_deliveries' AND COLUMN_NAME='row_version'),
  'SELECT ''inventory_inbound_deliveries.row_version already exists'' AS migration_note',
  'ALTER TABLE inventory_inbound_deliveries ADD COLUMN row_version int UNSIGNED NOT NULL DEFAULT 1'
);
PREPARE inv_stmt FROM @inv_sql; EXECUTE inv_stmt; DEALLOCATE PREPARE inv_stmt;

SET @inv_sql := IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inventory_inbound_receiving_lines' AND COLUMN_NAME='inbound_delivery_item_id'),
  'SELECT ''inventory_inbound_receiving_lines.inbound_delivery_item_id already exists'' AS migration_note',
  'ALTER TABLE inventory_inbound_receiving_lines ADD COLUMN inbound_delivery_item_id bigint UNSIGNED DEFAULT NULL'
);
PREPARE inv_stmt FROM @inv_sql; EXECUTE inv_stmt; DEALLOCATE PREPARE inv_stmt;

SET @inv_sql := IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inventory_inbound_receiving_lines' AND COLUMN_NAME='source_line_id'),
  'SELECT ''inventory_inbound_receiving_lines.source_line_id already exists'' AS migration_note',
  'ALTER TABLE inventory_inbound_receiving_lines ADD COLUMN source_line_id bigint UNSIGNED DEFAULT NULL'
);
PREPARE inv_stmt FROM @inv_sql; EXECUTE inv_stmt; DEALLOCATE PREPARE inv_stmt;

SET @inv_sql := IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inventory_inbound_receiving_lines' AND COLUMN_NAME='uom_id'),
  'SELECT ''inventory_inbound_receiving_lines.uom_id already exists'' AS migration_note',
  'ALTER TABLE inventory_inbound_receiving_lines ADD COLUMN uom_id bigint UNSIGNED DEFAULT NULL'
);
PREPARE inv_stmt FROM @inv_sql; EXECUTE inv_stmt; DEALLOCATE PREPARE inv_stmt;

SET @inv_sql := IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inventory_inbound_receiving_lines' AND COLUMN_NAME='unit_cost'),
  'SELECT ''inventory_inbound_receiving_lines.unit_cost already exists'' AS migration_note',
  'ALTER TABLE inventory_inbound_receiving_lines ADD COLUMN unit_cost decimal(18,4) NOT NULL DEFAULT ''0.0000'''
);
PREPARE inv_stmt FROM @inv_sql; EXECUTE inv_stmt; DEALLOCATE PREPARE inv_stmt;

SET @inv_sql := IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inventory_inbound_receiving_lines' AND COLUMN_NAME='exception_posted_quantity'),
  'SELECT ''inventory_inbound_receiving_lines.exception_posted_quantity already exists'' AS migration_note',
  'ALTER TABLE inventory_inbound_receiving_lines ADD COLUMN exception_posted_quantity decimal(18,4) NOT NULL DEFAULT ''0.0000'''
);
PREPARE inv_stmt FROM @inv_sql; EXECUTE inv_stmt; DEALLOCATE PREPARE inv_stmt;

SET @inv_sql := IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inventory_inbound_receiving_lines' AND COLUMN_NAME='quarantine_location_id'),
  'SELECT ''inventory_inbound_receiving_lines.quarantine_location_id already exists'' AS migration_note',
  'ALTER TABLE inventory_inbound_receiving_lines ADD COLUMN quarantine_location_id bigint UNSIGNED DEFAULT NULL'
);
PREPARE inv_stmt FROM @inv_sql; EXECUTE inv_stmt; DEALLOCATE PREPARE inv_stmt;

SET @inv_sql := IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inventory_inbound_receiving_lines' AND COLUMN_NAME='row_version'),
  'SELECT ''inventory_inbound_receiving_lines.row_version already exists'' AS migration_note',
  'ALTER TABLE inventory_inbound_receiving_lines ADD COLUMN row_version int UNSIGNED NOT NULL DEFAULT 1'
);
PREPARE inv_stmt FROM @inv_sql; EXECUTE inv_stmt; DEALLOCATE PREPARE inv_stmt;

SET @inv_sql := IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inventory_putaway_tasks' AND COLUMN_NAME='wave_no'),
  'SELECT ''inventory_putaway_tasks.wave_no already exists'' AS migration_note',
  'ALTER TABLE inventory_putaway_tasks ADD COLUMN wave_no int UNSIGNED NOT NULL DEFAULT 1'
);
PREPARE inv_stmt FROM @inv_sql; EXECUTE inv_stmt; DEALLOCATE PREPARE inv_stmt;

UPDATE inventory_inbound_deliveries
SET assignment_status = CASE
    WHEN COALESCE(warehouse_id,0) > 0 AND COALESCE(receiving_location_id,0) > 0 THEN 'assigned'
    ELSE 'pending'
END
WHERE assignment_status IS NULL OR assignment_status = '' OR assignment_status = 'pending';

-- Link legacy aggregate rows only when exactly one expected line matches the item.
UPDATE inventory_inbound_receiving_lines rl
JOIN (
    SELECT brand_id, inbound_delivery_id, item_id, MIN(id) AS expected_line_id
    FROM inventory_inbound_delivery_items
    WHERE item_id IS NOT NULL
    GROUP BY brand_id, inbound_delivery_id, item_id
    HAVING COUNT(*) = 1
) unique_expected
  ON unique_expected.brand_id = rl.brand_id
 AND unique_expected.inbound_delivery_id = rl.inbound_delivery_id
 AND unique_expected.item_id = rl.item_id
JOIN inventory_inbound_delivery_items el
  ON el.id = unique_expected.expected_line_id
 AND el.brand_id = unique_expected.brand_id
SET rl.inbound_delivery_item_id = el.id,
    rl.source_line_id = el.source_line_id,
    rl.uom_id = el.uom_id,
    rl.unit_cost = CASE WHEN rl.unit_cost > 0 THEN rl.unit_cost ELSE el.unit_cost END
WHERE rl.inbound_delivery_item_id IS NULL;

-- Replace legacy uniqueness with expected-line uniqueness.
SET @inv_sql := IF(
  EXISTS (SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inventory_inbound_receiving_lines' AND INDEX_NAME='uq_inbound_item'),
  'ALTER TABLE inventory_inbound_receiving_lines DROP INDEX uq_inbound_item',
  'SELECT ''inventory_inbound_receiving_lines.uq_inbound_item already absent'' AS migration_note'
);
PREPARE inv_stmt FROM @inv_sql; EXECUTE inv_stmt; DEALLOCATE PREPARE inv_stmt;

SET @inv_sql := IF(
  EXISTS (SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inventory_inbound_receiving_lines' AND INDEX_NAME='uq_inv_inbound_receiving_expected'),
  'SELECT ''uq_inv_inbound_receiving_expected already exists'' AS migration_note',
  'ALTER TABLE inventory_inbound_receiving_lines ADD UNIQUE KEY uq_inv_inbound_receiving_expected (brand_id,inbound_delivery_id,inbound_delivery_item_id)'
);
PREPARE inv_stmt FROM @inv_sql; EXECUTE inv_stmt; DEALLOCATE PREPARE inv_stmt;

SET @inv_sql := IF(
  EXISTS (SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inventory_inbound_receiving_lines' AND INDEX_NAME='idx_inv_receiving_source_line'),
  'SELECT ''idx_inv_receiving_source_line already exists'' AS migration_note',
  'ALTER TABLE inventory_inbound_receiving_lines ADD KEY idx_inv_receiving_source_line (brand_id,source_line_id)'
);
PREPARE inv_stmt FROM @inv_sql; EXECUTE inv_stmt; DEALLOCATE PREPARE inv_stmt;

SET @inv_sql := IF(
  EXISTS (SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inventory_inbound_receiving_lines' AND INDEX_NAME='idx_inv_receiving_post_state'),
  'SELECT ''idx_inv_receiving_post_state already exists'' AS migration_note',
  'ALTER TABLE inventory_inbound_receiving_lines ADD KEY idx_inv_receiving_post_state (brand_id,inbound_delivery_id,posted_quantity,exception_posted_quantity)'
);
PREPARE inv_stmt FROM @inv_sql; EXECUTE inv_stmt; DEALLOCATE PREPARE inv_stmt;

-- Allow one putaway task per receipt wave instead of one per inbound header.
SET @inv_sql := IF(
  EXISTS (SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inventory_putaway_tasks' AND INDEX_NAME='uq_inv_putaway_task_inbound'),
  'ALTER TABLE inventory_putaway_tasks DROP INDEX uq_inv_putaway_task_inbound',
  'SELECT ''inventory_putaway_tasks.uq_inv_putaway_task_inbound already absent'' AS migration_note'
);
PREPARE inv_stmt FROM @inv_sql; EXECUTE inv_stmt; DEALLOCATE PREPARE inv_stmt;

SET @inv_sql := IF(
  EXISTS (SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inventory_putaway_tasks' AND INDEX_NAME='uq_inv_putaway_task_wave'),
  'SELECT ''uq_inv_putaway_task_wave already exists'' AS migration_note',
  'ALTER TABLE inventory_putaway_tasks ADD UNIQUE KEY uq_inv_putaway_task_wave (brand_id,inbound_delivery_id,wave_no)'
);
PREPARE inv_stmt FROM @inv_sql; EXECUTE inv_stmt; DEALLOCATE PREPARE inv_stmt;

SET @inv_sql := IF(
  EXISTS (SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inventory_inbound_deliveries' AND INDEX_NAME='idx_inv_inbound_assignment'),
  'SELECT ''idx_inv_inbound_assignment already exists'' AS migration_note',
  'ALTER TABLE inventory_inbound_deliveries ADD KEY idx_inv_inbound_assignment (brand_id,branch_id,assignment_status,inbound_status)'
);
PREPARE inv_stmt FROM @inv_sql; EXECUTE inv_stmt; DEALLOCATE PREPARE inv_stmt;

SET @inv_sql := IF(
  EXISTS (SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inventory_inbound_deliveries' AND INDEX_NAME='idx_inv_inbound_source_delivery'),
  'SELECT ''idx_inv_inbound_source_delivery already exists'' AS migration_note',
  'ALTER TABLE inventory_inbound_deliveries ADD KEY idx_inv_inbound_source_delivery (brand_id,source_module,reference_type,reference_id,source_delivery_key)'
);
PREPARE inv_stmt FROM @inv_sql; EXECUTE inv_stmt; DEALLOCATE PREPARE inv_stmt;

SET @inv_sql := NULL;
