-- Inwards V2 receipt tables required by InventoryInwardsModel.
-- Outwards V2 tables already exist. This does not touch stock balances or ledger rows.
-- Database: inventory_db only.

USE inventory_db;

CREATE TABLE IF NOT EXISTS inventory_inward_receipts (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  brand_id varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  branch_id varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  receipt_no varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  source_type varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manual',
  source_reference varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  warehouse_id bigint unsigned NOT NULL,
  status varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  assigned_user_id bigint unsigned DEFAULT NULL,
  has_discrepancy tinyint(1) NOT NULL DEFAULT 0,
  stock_voucher_id bigint unsigned DEFAULT NULL,
  stock_voucher_no varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  created_by_user_id bigint unsigned NOT NULL,
  posted_by_user_id bigint unsigned DEFAULT NULL,
  posted_at datetime DEFAULT NULL,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at datetime DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_inward_brand_no (brand_id, receipt_no),
  KEY idx_inward_scope_status (brand_id, branch_id, status),
  KEY idx_inward_assigned (brand_id, branch_id, assigned_user_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inventory_inward_receipt_lines (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  brand_id varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  branch_id varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  receipt_id bigint unsigned NOT NULL,
  item_id bigint unsigned NOT NULL,
  expected_qty decimal(18,4) NOT NULL,
  accepted_qty decimal(18,4) NOT NULL DEFAULT 0.0000,
  rejected_qty decimal(18,4) NOT NULL DEFAULT 0.0000,
  received_qty decimal(18,4) NOT NULL DEFAULT 0.0000,
  location_id bigint unsigned DEFAULT NULL,
  notes varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at datetime DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_inward_lines_receipt (receipt_id),
  KEY idx_inward_lines_item (brand_id, item_id),
  CONSTRAINT fk_inward_lines_receipt FOREIGN KEY (receipt_id) REFERENCES inventory_inward_receipts (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inventory_inward_posting_runs (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  brand_id varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  branch_id varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  receipt_id bigint unsigned NOT NULL,
  sequence_no int unsigned NOT NULL,
  posting_key varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  status varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  items_json mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  stock_voucher_id bigint unsigned DEFAULT NULL,
  stock_voucher_no varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  created_by_user_id bigint unsigned NOT NULL,
  posted_by_user_id bigint unsigned DEFAULT NULL,
  posted_at datetime DEFAULT NULL,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at datetime DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_inward_posting_key (posting_key),
  KEY idx_inward_runs_receipt (receipt_id, status),
  CONSTRAINT fk_inward_runs_receipt FOREIGN KEY (receipt_id) REFERENCES inventory_inward_receipts (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
