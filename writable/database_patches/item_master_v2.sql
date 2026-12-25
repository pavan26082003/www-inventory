-- Item Master v2 — additive migration (inventory_db)
-- Safe to re-run: uses IF NOT EXISTS / conditional patterns where supported

USE inventory_db;

-- ---------------------------------------------------------------------------
-- inventory_items extensions
-- ---------------------------------------------------------------------------
ALTER TABLE inventory_items
  ADD COLUMN IF NOT EXISTS template_id BIGINT UNSIGNED NULL AFTER category_id,
  ADD COLUMN IF NOT EXISTS product_family_id BIGINT UNSIGNED NULL AFTER template_id,
  ADD COLUMN IF NOT EXISTS parent_item_id BIGINT UNSIGNED NULL AFTER product_family_id,
  ADD COLUMN IF NOT EXISTS supply_policy VARCHAR(40) NOT NULL DEFAULT 'buy' AFTER item_type,
  ADD COLUMN IF NOT EXISTS is_stockable TINYINT(1) NOT NULL DEFAULT 1 AFTER is_asset_item,
  ADD COLUMN IF NOT EXISTS is_purchasable TINYINT(1) NOT NULL DEFAULT 1 AFTER is_stockable,
  ADD COLUMN IF NOT EXISTS is_saleable TINYINT(1) NOT NULL DEFAULT 0 AFTER is_purchasable,
  ADD COLUMN IF NOT EXISTS is_manufacturable TINYINT(1) NOT NULL DEFAULT 0 AFTER is_saleable,
  ADD COLUMN IF NOT EXISTS is_returnable TINYINT(1) NOT NULL DEFAULT 1 AFTER is_manufacturable,
  ADD COLUMN IF NOT EXISTS is_qc_required TINYINT(1) NOT NULL DEFAULT 0 AFTER is_returnable,
  ADD COLUMN IF NOT EXISTS safety_stock DECIMAL(18,4) NOT NULL DEFAULT 0.0000 AFTER lead_time_days,
  ADD COLUMN IF NOT EXISTS order_multiple DECIMAL(18,4) NOT NULL DEFAULT 0.0000 AFTER safety_stock,
  ADD COLUMN IF NOT EXISTS tax_category VARCHAR(80) NULL AFTER hsn_code,
  ADD COLUMN IF NOT EXISTS weight_kg DECIMAL(18,4) NULL AFTER tax_category,
  ADD COLUMN IF NOT EXISTS length_cm DECIMAL(18,4) NULL AFTER weight_kg,
  ADD COLUMN IF NOT EXISTS width_cm DECIMAL(18,4) NULL AFTER length_cm,
  ADD COLUMN IF NOT EXISTS height_cm DECIMAL(18,4) NULL AFTER width_cm;

CREATE INDEX IF NOT EXISTS idx_inv_items_template ON inventory_items (brand_id, template_id);
CREATE INDEX IF NOT EXISTS idx_inv_items_family ON inventory_items (brand_id, product_family_id);
CREATE INDEX IF NOT EXISTS idx_inv_items_parent ON inventory_items (brand_id, parent_item_id);
CREATE INDEX IF NOT EXISTS idx_inv_items_supply ON inventory_items (brand_id, supply_policy);

-- ---------------------------------------------------------------------------
-- inventory_categories extensions
-- ---------------------------------------------------------------------------
ALTER TABLE inventory_categories
  ADD COLUMN IF NOT EXISTS default_item_type VARCHAR(60) NULL AFTER sort_order,
  ADD COLUMN IF NOT EXISTS default_template_id BIGINT UNSIGNED NULL AFTER default_item_type,
  ADD COLUMN IF NOT EXISTS default_unit_id BIGINT UNSIGNED NULL AFTER default_template_id,
  ADD COLUMN IF NOT EXISTS default_supply_policy VARCHAR(40) NULL AFTER default_unit_id,
  ADD COLUMN IF NOT EXISTS default_is_stockable TINYINT(1) NULL AFTER default_supply_policy,
  ADD COLUMN IF NOT EXISTS default_is_purchasable TINYINT(1) NULL AFTER default_is_stockable,
  ADD COLUMN IF NOT EXISTS default_is_saleable TINYINT(1) NULL AFTER default_is_purchasable,
  ADD COLUMN IF NOT EXISTS default_is_manufacturable TINYINT(1) NULL AFTER default_is_saleable,
  ADD COLUMN IF NOT EXISTS default_is_returnable TINYINT(1) NULL AFTER default_is_manufacturable,
  ADD COLUMN IF NOT EXISTS default_is_qc_required TINYINT(1) NULL AFTER default_is_returnable,
  ADD COLUMN IF NOT EXISTS default_hsn_code VARCHAR(80) NULL AFTER default_is_qc_required,
  ADD COLUMN IF NOT EXISTS default_valuation_method VARCHAR(40) NULL AFTER default_hsn_code,
  ADD COLUMN IF NOT EXISTS numbering_prefix VARCHAR(40) NULL AFTER default_valuation_method,
  ADD COLUMN IF NOT EXISTS defaults_json LONGTEXT NULL AFTER numbering_prefix;

-- ---------------------------------------------------------------------------
-- inventory_item_attributes extensions
-- ---------------------------------------------------------------------------
ALTER TABLE inventory_item_attributes
  ADD COLUMN IF NOT EXISTS is_searchable TINYINT(1) NOT NULL DEFAULT 0 AFTER is_required,
  ADD COLUMN IF NOT EXISTS is_filterable TINYINT(1) NOT NULL DEFAULT 0 AFTER is_searchable,
  ADD COLUMN IF NOT EXISTS is_variant_dimension TINYINT(1) NOT NULL DEFAULT 0 AFTER is_filterable,
  ADD COLUMN IF NOT EXISTS is_quality_spec TINYINT(1) NOT NULL DEFAULT 0 AFTER is_variant_dimension,
  ADD COLUMN IF NOT EXISTS is_unique_per_item TINYINT(1) NOT NULL DEFAULT 0 AFTER is_quality_spec,
  ADD COLUMN IF NOT EXISTS unit_label VARCHAR(60) NULL AFTER is_unique_per_item,
  ADD COLUMN IF NOT EXISTS min_value DECIMAL(18,6) NULL AFTER unit_label,
  ADD COLUMN IF NOT EXISTS max_value DECIMAL(18,6) NULL AFTER min_value,
  ADD COLUMN IF NOT EXISTS validation_regex VARCHAR(255) NULL AFTER max_value,
  ADD COLUMN IF NOT EXISTS sort_order INT NOT NULL DEFAULT 0 AFTER validation_regex,
  ADD COLUMN IF NOT EXISTS default_value TEXT NULL AFTER sort_order;

-- ---------------------------------------------------------------------------
-- New tables
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS inventory_item_templates (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id BIGINT UNSIGNED NOT NULL,
  template_code VARCHAR(100) NOT NULL,
  template_name VARCHAR(180) NOT NULL,
  description TEXT NULL,
  default_item_type VARCHAR(60) NULL,
  default_supply_policy VARCHAR(40) NULL,
  default_is_stockable TINYINT(1) NULL,
  default_is_purchasable TINYINT(1) NULL,
  default_is_saleable TINYINT(1) NULL,
  default_is_manufacturable TINYINT(1) NULL,
  default_is_returnable TINYINT(1) NULL,
  default_is_qc_required TINYINT(1) NULL,
  status ENUM('active','inactive','archived') NOT NULL DEFAULT 'active',
  created_by_user_id BIGINT UNSIGNED NULL,
  updated_by_user_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_inv_tpl_brand_code (brand_id, template_code),
  KEY idx_inv_tpl_brand (brand_id),
  KEY idx_inv_tpl_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inventory_item_template_attributes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id BIGINT UNSIGNED NOT NULL,
  template_id BIGINT UNSIGNED NOT NULL,
  attribute_id BIGINT UNSIGNED NOT NULL,
  is_required TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  default_value TEXT NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_inv_tpl_attr (template_id, attribute_id),
  KEY idx_inv_tpl_attr_brand (brand_id),
  KEY idx_inv_tpl_attr_template (template_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inventory_item_template_categories (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id BIGINT UNSIGNED NOT NULL,
  template_id BIGINT UNSIGNED NOT NULL,
  category_id BIGINT UNSIGNED NOT NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_inv_tpl_cat (template_id, category_id),
  KEY idx_inv_tpl_cat_brand (brand_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inventory_product_families (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id BIGINT UNSIGNED NOT NULL,
  family_code VARCHAR(100) NOT NULL,
  family_name VARCHAR(180) NOT NULL,
  description TEXT NULL,
  default_template_id BIGINT UNSIGNED NULL,
  status ENUM('active','inactive','archived') NOT NULL DEFAULT 'active',
  created_by_user_id BIGINT UNSIGNED NULL,
  updated_by_user_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_inv_family_brand_code (brand_id, family_code),
  KEY idx_inv_family_brand (brand_id),
  KEY idx_inv_family_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inventory_item_uoms (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id BIGINT UNSIGNED NOT NULL,
  item_id BIGINT UNSIGNED NOT NULL,
  uom_id BIGINT UNSIGNED NOT NULL,
  usage_role VARCHAR(40) NOT NULL,
  conversion_to_stock DECIMAL(18,8) NOT NULL DEFAULT 1.00000000,
  is_default_for_role TINYINT(1) NOT NULL DEFAULT 0,
  precision_scale TINYINT UNSIGNED NOT NULL DEFAULT 4,
  rounding_rule VARCHAR(30) NOT NULL DEFAULT 'round_half_up',
  barcode VARCHAR(180) NULL,
  pack_description VARCHAR(255) NULL,
  effective_from DATE NULL,
  effective_to DATE NULL,
  status ENUM('active','inactive','archived') NOT NULL DEFAULT 'active',
  created_by_user_id BIGINT UNSIGNED NULL,
  updated_by_user_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_inv_item_uoms_item (item_id),
  KEY idx_inv_item_uoms_brand (brand_id),
  KEY idx_inv_item_uoms_role (item_id, usage_role, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inventory_item_import_maps (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id BIGINT UNSIGNED NOT NULL,
  map_name VARCHAR(120) NOT NULL,
  map_json LONGTEXT NOT NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_by_user_id BIGINT UNSIGNED NULL,
  updated_by_user_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_inv_import_map_brand (brand_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inventory_item_import_jobs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id BIGINT UNSIGNED NOT NULL,
  map_id BIGINT UNSIGNED NULL,
  file_name VARCHAR(255) NULL,
  job_status VARCHAR(40) NOT NULL DEFAULT 'draft',
  preview_json LONGTEXT NULL,
  result_json LONGTEXT NULL,
  created_by_user_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  completed_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_inv_import_job_brand (brand_id),
  KEY idx_inv_import_job_status (job_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Voucher line audit columns (UOM)
ALTER TABLE inventory_stock_voucher_items
  ADD COLUMN IF NOT EXISTS transaction_qty DECIMAL(18,4) NULL AFTER quantity,
  ADD COLUMN IF NOT EXISTS transaction_uom_id BIGINT UNSIGNED NULL AFTER transaction_qty,
  ADD COLUMN IF NOT EXISTS conversion_factor_applied DECIMAL(18,8) NULL AFTER transaction_uom_id;

-- Voucher idempotency (also used by transfer repair)
ALTER TABLE inventory_stock_vouchers
  ADD COLUMN IF NOT EXISTS idempotency_key VARCHAR(180) NULL AFTER reference_id;

CREATE UNIQUE INDEX IF NOT EXISTS uk_inv_voucher_idempotency ON inventory_stock_vouchers (brand_id, idempotency_key);
