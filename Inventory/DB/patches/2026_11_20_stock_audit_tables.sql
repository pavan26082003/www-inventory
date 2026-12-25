-- Stock audit sessions. Lines freeze system quantity. Variances post through physical count vouchers.
-- Database: inventory_db only.

USE inventory_db;

CREATE TABLE IF NOT EXISTS inventory_stock_audits (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  brand_id varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  branch_id varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  audit_no varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  warehouse_id bigint unsigned NOT NULL,
  audit_date date NOT NULL,
  status varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'counting',
  notes varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  opened_by_user_id bigint unsigned DEFAULT NULL,
  submitted_by_user_id bigint unsigned DEFAULT NULL,
  submitted_at datetime DEFAULT NULL,
  posted_by_user_id bigint unsigned DEFAULT NULL,
  posted_at datetime DEFAULT NULL,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at datetime DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_stock_audit_no (brand_id, audit_no),
  KEY idx_stock_audit_scope (brand_id, branch_id, warehouse_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inventory_stock_audit_lines (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  brand_id varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  branch_id varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  audit_id bigint unsigned NOT NULL,
  balance_id bigint unsigned NOT NULL,
  item_id bigint unsigned NOT NULL,
  warehouse_id bigint unsigned NOT NULL,
  location_id bigint unsigned NOT NULL,
  batch_id bigint unsigned NOT NULL DEFAULT 0,
  system_qty decimal(18,4) NOT NULL,
  reserved_qty decimal(18,4) NOT NULL DEFAULT 0.0000,
  unit_cost decimal(18,4) NOT NULL DEFAULT 0.0000,
  counted_qty decimal(18,4) DEFAULT NULL,
  variance_qty decimal(18,4) DEFAULT NULL,
  line_status varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  post_error varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  posted_voucher_id bigint unsigned DEFAULT NULL,
  posted_voucher_no varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  counted_by_user_id bigint unsigned DEFAULT NULL,
  counted_at datetime DEFAULT NULL,
  posted_at datetime DEFAULT NULL,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at datetime DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_stock_audit_balance (audit_id, balance_id),
  KEY idx_stock_audit_lines_audit (audit_id, line_status),
  CONSTRAINT fk_stock_audit_lines_audit FOREIGN KEY (audit_id) REFERENCES inventory_stock_audits (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
