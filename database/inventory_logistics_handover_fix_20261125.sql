-- Incremental Logistics handover corrections.
-- Does not reload inventory_db and does not create a second stock ledger.
-- Safe to run once. Existing movement rows are kept.

SET @db := DATABASE();

SET @sql := (
  SELECT IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='inventory_logistics_movements' AND COLUMN_NAME='posting_state') = 0,
    'ALTER TABLE inventory_logistics_movements ADD COLUMN posting_state VARCHAR(32) NOT NULL DEFAULT ''pending'' AFTER stock_treatment',
    'SELECT 1'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='inventory_logistics_movements' AND COLUMN_NAME='custody_location_id') = 0,
    'ALTER TABLE inventory_logistics_movements ADD COLUMN custody_location_id BIGINT UNSIGNED NULL AFTER stock_voucher_id',
    'SELECT 1'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='inventory_logistics_movements' AND COLUMN_NAME='acknowledgement_mode') = 0,
    'ALTER TABLE inventory_logistics_movements ADD COLUMN acknowledgement_mode VARCHAR(32) NOT NULL DEFAULT '''' AFTER acknowledged_by_user_id',
    'SELECT 1'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='inventory_logistics_movements' AND COLUMN_NAME='acknowledgement_actor_user_id') = 0,
    'ALTER TABLE inventory_logistics_movements ADD COLUMN acknowledgement_actor_user_id BIGINT UNSIGNED NULL AFTER acknowledgement_mode',
    'SELECT 1'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='inventory_logistics_movements' AND COLUMN_NAME='tracking_session_id') = 0,
    'ALTER TABLE inventory_logistics_movements ADD COLUMN tracking_session_id BIGINT UNSIGNED NULL AFTER acknowledgement_actor_user_id',
    'SELECT 1'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='inventory_logistics_movement_lines' AND COLUMN_NAME='allocation_key') = 0,
    'ALTER TABLE inventory_logistics_movement_lines ADD COLUMN allocation_key VARCHAR(80) NOT NULL DEFAULT '''' AFTER movement_id',
    'SELECT 1'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE inventory_logistics_movement_lines
SET allocation_key = CONCAT('pick:', outward_pick_id)
WHERE allocation_key = '' AND COALESCE(outward_pick_id, 0) > 0;

UPDATE inventory_logistics_movement_lines
SET allocation_key = CONCAT('line:', outward_line_id)
WHERE allocation_key = '' AND COALESCE(outward_line_id, 0) > 0;
