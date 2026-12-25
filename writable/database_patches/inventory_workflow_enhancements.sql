-- Inventory workflow enhancements: line-level inbound receiving QC
-- Run against inventory_db

CREATE TABLE IF NOT EXISTS inventory_inbound_receiving_lines (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    brand_id INT UNSIGNED NOT NULL,
    inbound_delivery_id BIGINT UNSIGNED NOT NULL,
    item_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    item_code VARCHAR(80) NULL,
    item_name VARCHAR(180) NULL,
    ordered_qty DECIMAL(18,3) NOT NULL DEFAULT 0,
    received_qty DECIMAL(18,3) NOT NULL DEFAULT 0,
    accepted_qty DECIMAL(18,3) NOT NULL DEFAULT 0,
    damaged_qty DECIMAL(18,3) NOT NULL DEFAULT 0,
    rejected_qty DECIMAL(18,3) NOT NULL DEFAULT 0,
    line_status VARCHAR(40) NOT NULL DEFAULT 'pending',
    expected_resolution VARCHAR(40) NULL,
    notes VARCHAR(500) NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_inbound_item (brand_id, inbound_delivery_id, item_id),
    KEY idx_inbound_delivery (inbound_delivery_id),
    KEY idx_brand (brand_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
