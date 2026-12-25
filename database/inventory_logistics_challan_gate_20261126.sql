-- Logistics Challans, Gate Passes and Returns.
-- One incremental change. Does not reload inventory_db and does not create a second stock ledger.
-- Existing movement rows stay. A challan is a document linked to one movement.
-- Safe to run more than once.

SET @db := DATABASE();

SET @sql := (
  SELECT IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='inventory_logistics_movements' AND COLUMN_NAME='destination_warehouse_id') = 0,
    'ALTER TABLE inventory_logistics_movements ADD COLUMN destination_warehouse_id BIGINT UNSIGNED NULL AFTER destination',
    'SELECT 1'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='inventory_logistics_movements' AND COLUMN_NAME='destination_branch_id') = 0,
    'ALTER TABLE inventory_logistics_movements ADD COLUMN destination_branch_id VARCHAR(80) NOT NULL DEFAULT '''' AFTER destination_warehouse_id',
    'SELECT 1'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='inventory_logistics_movements' AND COLUMN_NAME='destination_location_id') = 0,
    'ALTER TABLE inventory_logistics_movements ADD COLUMN destination_location_id BIGINT UNSIGNED NULL AFTER destination_branch_id',
    'SELECT 1'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS inventory_logistics_challans (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id VARCHAR(80) NOT NULL,
  branch_id VARCHAR(80) NOT NULL,
  movement_id BIGINT UNSIGNED NOT NULL,
  challan_no VARCHAR(40) NOT NULL,
  challan_date DATE NOT NULL,
  status VARCHAR(40) NOT NULL,
  business_purpose VARCHAR(40) NOT NULL,
  returnable TINYINT NOT NULL DEFAULT 0,
  expected_return_on DATE NULL,
  receiver_kind VARCHAR(32) NOT NULL,
  transport_mode VARCHAR(40) NOT NULL DEFAULT '',
  carrier_name VARCHAR(160) NOT NULL DEFAULT '',
  carrier_phone VARCHAR(40) NOT NULL DEFAULT '',
  vehicle_no VARCHAR(40) NOT NULL DEFAULT '',
  transporter_name VARCHAR(160) NOT NULL DEFAULT '',
  courier_ref VARCHAR(80) NOT NULL DEFAULT '',
  invoice_ref VARCHAR(80) NOT NULL DEFAULT '',
  statutory_challan_ref VARCHAR(80) NOT NULL DEFAULT '',
  eway_bill_ref VARCHAR(80) NOT NULL DEFAULT '',
  remarks VARCHAR(3000) NOT NULL DEFAULT '',
  prepared_by_user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
  approved_by_user_id BIGINT UNSIGNED NULL,
  approved_at DATETIME NULL,
  print_count INT UNSIGNED NOT NULL DEFAULT 0,
  idempotency_key VARCHAR(120) NOT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_challan_no (brand_id, challan_no),
  UNIQUE KEY uq_challan_movement (movement_id),
  UNIQUE KEY uq_challan_idem (brand_id, idempotency_key),
  KEY idx_challan_scope (brand_id, branch_id, status),
  CONSTRAINT fk_challan_movement FOREIGN KEY (movement_id) REFERENCES inventory_logistics_movements (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inventory_logistics_gate_passes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id VARCHAR(80) NOT NULL,
  branch_id VARCHAR(80) NOT NULL,
  challan_id BIGINT UNSIGNED NOT NULL,
  movement_id BIGINT UNSIGNED NOT NULL,
  pass_no VARCHAR(40) NOT NULL,
  pass_type VARCHAR(8) NOT NULL,
  status VARCHAR(40) NOT NULL,
  issue_date DATE NOT NULL,
  valid_until DATETIME NULL,
  exit_gate VARCHAR(80) NOT NULL DEFAULT '',
  carrier_name VARCHAR(160) NOT NULL DEFAULT '',
  carrier_phone VARCHAR(40) NOT NULL DEFAULT '',
  vehicle_no VARCHAR(40) NOT NULL DEFAULT '',
  instructions VARCHAR(1000) NOT NULL DEFAULT '',
  stock_voucher_id BIGINT UNSIGNED NULL,
  exited_at DATETIME NULL,
  verified_by_user_id BIGINT UNSIGNED NULL,
  exit_note VARCHAR(1000) NOT NULL DEFAULT '',
  print_count INT UNSIGNED NOT NULL DEFAULT 0,
  idempotency_key VARCHAR(120) NOT NULL,
  created_by_user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pass_no (brand_id, pass_no),
  UNIQUE KEY uq_pass_idem (brand_id, idempotency_key),
  KEY idx_pass_challan (challan_id, status),
  KEY idx_pass_scope (brand_id, branch_id, status),
  CONSTRAINT fk_pass_challan FOREIGN KEY (challan_id) REFERENCES inventory_logistics_challans (id),
  CONSTRAINT fk_pass_movement FOREIGN KEY (movement_id) REFERENCES inventory_logistics_movements (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inventory_logistics_returns (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id VARCHAR(80) NOT NULL,
  branch_id VARCHAR(80) NOT NULL,
  movement_id BIGINT UNSIGNED NOT NULL,
  challan_id BIGINT UNSIGNED NOT NULL,
  movement_line_id BIGINT UNSIGNED NOT NULL,
  returned_qty DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
  good_qty DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
  damaged_qty DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
  missing_qty DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
  status VARCHAR(40) NOT NULL,
  return_date DATE NOT NULL,
  returning_person VARCHAR(160) NOT NULL DEFAULT '',
  condition_note VARCHAR(300) NOT NULL DEFAULT '',
  remarks VARCHAR(1000) NOT NULL DEFAULT '',
  stock_voucher_id BIGINT UNSIGNED NULL,
  idempotency_key VARCHAR(120) NOT NULL,
  created_by_user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_return_idem (brand_id, idempotency_key),
  KEY idx_return_move (movement_id, status),
  KEY idx_return_line (movement_line_id, status),
  CONSTRAINT fk_return_movement FOREIGN KEY (movement_id) REFERENCES inventory_logistics_movements (id),
  CONSTRAINT fk_return_challan FOREIGN KEY (challan_id) REFERENCES inventory_logistics_challans (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
