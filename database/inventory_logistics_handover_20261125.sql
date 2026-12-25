-- Inventory Logistics Phase 1: handover register.
-- Does not drop existing tables and does not create a second stock ledger.
-- PHP 7.4 / MySQL 8. Run once against inventory_db.

CREATE TABLE IF NOT EXISTS inventory_logistics_movements (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id VARCHAR(80) NOT NULL,
  branch_id VARCHAR(80) NOT NULL,
  movement_no VARCHAR(40) NOT NULL,
  movement_type VARCHAR(40) NOT NULL,
  purpose VARCHAR(40) NOT NULL,
  status VARCHAR(40) NOT NULL,
  source_outward_id BIGINT UNSIGNED NULL,
  source_request_id BIGINT UNSIGNED NULL,
  warehouse_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
  issuer_user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
  receiver_kind VARCHAR(32) NOT NULL,
  receiver_factor_user_id BIGINT UNSIGNED NULL,
  receiver_name VARCHAR(160) NOT NULL DEFAULT '',
  receiver_department VARCHAR(160) NOT NULL DEFAULT '',
  destination VARCHAR(200) NOT NULL DEFAULT '',
  notes VARCHAR(3000) NOT NULL DEFAULT '',
  stock_treatment VARCHAR(40) NOT NULL,
  stock_voucher_id BIGINT UNSIGNED NULL,
  outward_posted_by_handover TINYINT NOT NULL DEFAULT 0,
  idempotency_key VARCHAR(120) NOT NULL,
  acknowledged_by_user_id BIGINT UNSIGNED NULL,
  acknowledged_at DATETIME NULL,
  handed_over_at DATETIME NULL,
  created_by_user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_logistics_movement_no (brand_id, movement_no),
  UNIQUE KEY uq_logistics_idem (brand_id, idempotency_key),
  KEY idx_logistics_scope (brand_id, branch_id, status),
  KEY idx_logistics_outward (source_outward_id),
  KEY idx_logistics_receiver (receiver_factor_user_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inventory_logistics_movement_lines (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  movement_id BIGINT UNSIGNED NOT NULL,
  outward_line_id BIGINT UNSIGNED NULL,
  outward_pick_id BIGINT UNSIGNED NULL,
  item_id BIGINT UNSIGNED NOT NULL,
  item_name VARCHAR(220) NOT NULL DEFAULT '',
  item_code VARCHAR(120) NOT NULL DEFAULT '',
  batch_id BIGINT UNSIGNED NULL,
  serial_id BIGINT UNSIGNED NULL,
  stock_balance_id BIGINT UNSIGNED NULL,
  planned_qty DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
  handed_qty DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
  scanned_code VARCHAR(120) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_log_line_move (movement_id),
  KEY idx_log_line_item (item_id),
  CONSTRAINT fk_log_line_movement FOREIGN KEY (movement_id) REFERENCES inventory_logistics_movements (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inventory_logistics_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  movement_id BIGINT UNSIGNED NOT NULL,
  event_type VARCHAR(40) NOT NULL,
  actor_user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
  from_status VARCHAR(40) NOT NULL DEFAULT '',
  to_status VARCHAR(40) NOT NULL DEFAULT '',
  note VARCHAR(1000) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_log_event_move (movement_id, id),
  CONSTRAINT fk_log_event_movement FOREIGN KEY (movement_id) REFERENCES inventory_logistics_movements (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
