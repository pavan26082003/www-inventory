-- Inventory Warehouse Location and Putaway Foundation v1
-- MySQL 8.0; idempotent schema-only patch. No stock is moved or reposted.

SET @inventory_wms_previous_sql_mode := @@SESSION.sql_mode;
SET SESSION sql_mode = CONCAT_WS(',', @@SESSION.sql_mode, 'STRICT_TRANS_TABLES');

DELIMITER $$

DROP PROCEDURE IF EXISTS inventory_wms_add_column$$
CREATE PROCEDURE inventory_wms_add_column(
    IN p_table VARCHAR(128),
    IN p_column VARCHAR(128),
    IN p_ddl TEXT
)
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM information_schema.columns
        WHERE table_schema = DATABASE()
          AND table_name = p_table
          AND column_name = p_column
    ) THEN
        SET @inventory_wms_ddl := p_ddl;
        PREPARE inventory_wms_stmt FROM @inventory_wms_ddl;
        EXECUTE inventory_wms_stmt;
        DEALLOCATE PREPARE inventory_wms_stmt;
    END IF;
END$$

DROP PROCEDURE IF EXISTS inventory_wms_add_index$$
CREATE PROCEDURE inventory_wms_add_index(
    IN p_table VARCHAR(128),
    IN p_index VARCHAR(128),
    IN p_ddl TEXT
)
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM information_schema.statistics
        WHERE table_schema = DATABASE()
          AND table_name = p_table
          AND index_name = p_index
    ) THEN
        SET @inventory_wms_ddl := p_ddl;
        PREPARE inventory_wms_stmt FROM @inventory_wms_ddl;
        EXECUTE inventory_wms_stmt;
        DEALLOCATE PREPARE inventory_wms_stmt;
    END IF;
END$$

DELIMITER ;

CALL inventory_wms_add_column(
    'inventory_warehouses',
    'default_branch_guard',
    'ALTER TABLE inventory_warehouses ADD COLUMN default_branch_guard BIGINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN is_default = 1 AND status <> ''archived'' THEN COALESCE(branch_id, 0) ELSE NULL END) STORED AFTER is_default'
);

CALL inventory_wms_add_index(
    'inventory_warehouses',
    'uq_inv_warehouse_default_branch',
    'ALTER TABLE inventory_warehouses ADD UNIQUE KEY uq_inv_warehouse_default_branch (brand_id, default_branch_guard)'
);

-- A VARCHAR type deliberately keeps the hierarchy configurable instead of forcing bins.
ALTER TABLE inventory_warehouse_locations
    MODIFY COLUMN location_type VARCHAR(40) NOT NULL DEFAULT 'bin';

CALL inventory_wms_add_column('inventory_warehouse_locations', 'is_stock_holding',
    'ALTER TABLE inventory_warehouse_locations ADD COLUMN is_stock_holding TINYINT(1) NOT NULL DEFAULT 0 AFTER location_name');
CALL inventory_wms_add_column('inventory_warehouse_locations', 'is_receiving_staging',
    'ALTER TABLE inventory_warehouse_locations ADD COLUMN is_receiving_staging TINYINT(1) NOT NULL DEFAULT 0 AFTER is_stock_holding');
CALL inventory_wms_add_column('inventory_warehouse_locations', 'is_qc_hold',
    'ALTER TABLE inventory_warehouse_locations ADD COLUMN is_qc_hold TINYINT(1) NOT NULL DEFAULT 0 AFTER is_receiving_staging');
CALL inventory_wms_add_column('inventory_warehouse_locations', 'is_quarantine',
    'ALTER TABLE inventory_warehouse_locations ADD COLUMN is_quarantine TINYINT(1) NOT NULL DEFAULT 0 AFTER is_qc_hold');
CALL inventory_wms_add_column('inventory_warehouse_locations', 'is_pickable',
    'ALTER TABLE inventory_warehouse_locations ADD COLUMN is_pickable TINYINT(1) NOT NULL DEFAULT 0 AFTER is_quarantine');
CALL inventory_wms_add_column('inventory_warehouse_locations', 'is_putaway_enabled',
    'ALTER TABLE inventory_warehouse_locations ADD COLUMN is_putaway_enabled TINYINT(1) NOT NULL DEFAULT 0 AFTER is_pickable');
CALL inventory_wms_add_column('inventory_warehouse_locations', 'capacity_type',
    'ALTER TABLE inventory_warehouse_locations ADD COLUMN capacity_type VARCHAR(30) NULL AFTER capacity_qty');
CALL inventory_wms_add_column('inventory_warehouse_locations', 'capacity_quantity',
    'ALTER TABLE inventory_warehouse_locations ADD COLUMN capacity_quantity DECIMAL(18,4) NULL AFTER capacity_type');
CALL inventory_wms_add_column('inventory_warehouse_locations', 'capacity_weight',
    'ALTER TABLE inventory_warehouse_locations ADD COLUMN capacity_weight DECIMAL(18,4) NULL AFTER capacity_quantity');
CALL inventory_wms_add_column('inventory_warehouse_locations', 'capacity_volume',
    'ALTER TABLE inventory_warehouse_locations ADD COLUMN capacity_volume DECIMAL(18,4) NULL AFTER capacity_weight');
CALL inventory_wms_add_column('inventory_warehouse_locations', 'capacity_area',
    'ALTER TABLE inventory_warehouse_locations ADD COLUMN capacity_area DECIMAL(18,4) NULL AFTER capacity_volume');
CALL inventory_wms_add_column('inventory_warehouse_locations', 'capacity_pallets',
    'ALTER TABLE inventory_warehouse_locations ADD COLUMN capacity_pallets INT UNSIGNED NULL AFTER capacity_area');
CALL inventory_wms_add_column('inventory_warehouse_locations', 'secure_storage',
    'ALTER TABLE inventory_warehouse_locations ADD COLUMN secure_storage TINYINT(1) NOT NULL DEFAULT 0 AFTER capacity_pallets');
CALL inventory_wms_add_column('inventory_warehouse_locations', 'cold_storage',
    'ALTER TABLE inventory_warehouse_locations ADD COLUMN cold_storage TINYINT(1) NOT NULL DEFAULT 0 AFTER secure_storage');
CALL inventory_wms_add_column('inventory_warehouse_locations', 'hazardous_storage',
    'ALTER TABLE inventory_warehouse_locations ADD COLUMN hazardous_storage TINYINT(1) NOT NULL DEFAULT 0 AFTER cold_storage');

-- Preserve existing operational behaviour without inventing restrictive item profiles.
UPDATE inventory_warehouse_locations
SET is_stock_holding = CASE
        WHEN location_type IN ('bin', 'shelf', 'floor_area', 'floor_position', 'pallet_position', 'bulk_zone', 'yard_position', 'secure_cage', 'cold_storage') THEN 1
        ELSE is_stock_holding
    END,
    is_pickable = CASE
        WHEN location_type IN ('bin', 'shelf', 'floor_area', 'floor_position', 'pallet_position', 'bulk_zone', 'secure_cage', 'cold_storage') THEN 1
        ELSE is_pickable
    END,
    is_putaway_enabled = CASE
        WHEN location_type IN ('bin', 'shelf', 'floor_area', 'floor_position', 'pallet_position', 'bulk_zone', 'yard_position', 'secure_cage', 'cold_storage') THEN 1
        ELSE is_putaway_enabled
    END,
    capacity_quantity = CASE
        WHEN capacity_quantity IS NULL AND capacity_qty > 0 THEN capacity_qty
        ELSE capacity_quantity
    END;

UPDATE inventory_warehouse_locations
SET location_type = 'receiving_staging',
    is_receiving_staging = 1,
    is_stock_holding = 1,
    is_pickable = 0,
    is_putaway_enabled = 0
WHERE UPPER(location_code) LIKE '%RCV%'
   OR UPPER(location_name) LIKE '%RECEIV%';

UPDATE inventory_warehouse_locations
SET location_type = 'qc_hold',
    is_qc_hold = 1,
    is_stock_holding = 1,
    is_pickable = 0,
    is_putaway_enabled = 0
WHERE UPPER(location_code) LIKE 'QC%'
   OR UPPER(location_name) LIKE 'QC %';

UPDATE inventory_warehouse_locations
SET location_type = 'quarantine',
    is_quarantine = 1,
    is_stock_holding = 1,
    is_pickable = 0,
    is_putaway_enabled = 0
WHERE UPPER(location_code) LIKE 'QUARANTINE%'
   OR UPPER(location_name) LIKE 'QUARANTINE%';

UPDATE inventory_warehouse_locations
SET location_type = 'floor_position'
WHERE location_type = 'floor_area';

CALL inventory_wms_add_index('inventory_warehouse_locations', 'idx_inv_locations_putaway',
    'ALTER TABLE inventory_warehouse_locations ADD KEY idx_inv_locations_putaway (brand_id, branch_id, warehouse_id, status, is_stock_holding, is_putaway_enabled)');

CALL inventory_wms_add_column('inventory_inbound_deliveries', 'warehouse_id',
    'ALTER TABLE inventory_inbound_deliveries ADD COLUMN warehouse_id BIGINT UNSIGNED NULL AFTER branch_id');
CALL inventory_wms_add_column('inventory_inbound_deliveries', 'receiving_location_id',
    'ALTER TABLE inventory_inbound_deliveries ADD COLUMN receiving_location_id BIGINT UNSIGNED NULL AFTER warehouse_id');
CALL inventory_wms_add_column('inventory_inbound_deliveries', 'putaway_status',
    'ALTER TABLE inventory_inbound_deliveries ADD COLUMN putaway_status VARCHAR(40) NOT NULL DEFAULT ''not_started'' AFTER inbound_status');
CALL inventory_wms_add_index('inventory_inbound_deliveries', 'idx_inv_inbound_warehouse',
    'ALTER TABLE inventory_inbound_deliveries ADD KEY idx_inv_inbound_warehouse (brand_id, branch_id, warehouse_id, receiving_location_id)');

CALL inventory_wms_add_column('inventory_inbound_receiving_lines', 'posted_quantity',
    'ALTER TABLE inventory_inbound_receiving_lines ADD COLUMN posted_quantity DECIMAL(18,4) NOT NULL DEFAULT 0 AFTER accepted_qty');
CALL inventory_wms_add_column('inventory_inbound_receiving_lines', 'batch_id',
    'ALTER TABLE inventory_inbound_receiving_lines ADD COLUMN batch_id BIGINT UNSIGNED NULL AFTER batch_no');
CALL inventory_wms_add_column('inventory_inbound_receiving_lines', 'serial_id',
    'ALTER TABLE inventory_inbound_receiving_lines ADD COLUMN serial_id BIGINT UNSIGNED NULL AFTER batch_id');

CREATE TABLE IF NOT EXISTS inventory_item_storage_profiles (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    brand_id BIGINT UNSIGNED NOT NULL,
    item_id BIGINT UNSIGNED NOT NULL,
    storage_mode VARCHAR(40) NOT NULL DEFAULT 'flexible',
    preferred_location_type VARCHAR(40) NULL,
    allowed_location_types JSON NULL,
    preferred_zone_id BIGINT UNSIGNED NULL,
    requires_secure_storage TINYINT(1) NOT NULL DEFAULT 0,
    requires_cold_storage TINYINT(1) NOT NULL DEFAULT 0,
    requires_hazardous_storage TINYINT(1) NOT NULL DEFAULT 0,
    requires_floor_space TINYINT(1) NOT NULL DEFAULT 0,
    requires_pallet TINYINT(1) NOT NULL DEFAULT 0,
    stackable TINYINT(1) NOT NULL DEFAULT 1,
    maximum_stack_height DECIMAL(18,4) NULL,
    unit_weight DECIMAL(18,4) NULL,
    unit_volume DECIMAL(18,4) NULL,
    lot_separation_required TINYINT(1) NOT NULL DEFAULT 0,
    serial_separation_required TINYINT(1) NOT NULL DEFAULT 0,
    status VARCHAR(30) NOT NULL DEFAULT 'active',
    created_by_user_id BIGINT UNSIGNED NULL,
    updated_by_user_id BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_inv_storage_profile_item (brand_id, item_id),
    KEY idx_inv_storage_profile_zone (preferred_zone_id),
    KEY idx_inv_storage_profile_status (brand_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inventory_putaway_tasks (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    brand_id BIGINT UNSIGNED NOT NULL,
    branch_id BIGINT UNSIGNED NOT NULL,
    task_no VARCHAR(120) NOT NULL,
    inbound_delivery_id BIGINT UNSIGNED NOT NULL,
    warehouse_id BIGINT UNSIGNED NOT NULL,
    source_location_id BIGINT UNSIGNED NOT NULL,
    assigned_user_id BIGINT UNSIGNED NULL,
    status VARCHAR(40) NOT NULL DEFAULT 'pending',
    idempotency_key VARCHAR(180) NOT NULL,
    exception_reason VARCHAR(500) NULL,
    created_by_user_id BIGINT UNSIGNED NULL,
    updated_by_user_id BIGINT UNSIGNED NULL,
    started_at DATETIME NULL,
    completed_at DATETIME NULL,
    cancelled_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_inv_putaway_task_no (brand_id, task_no),
    UNIQUE KEY uq_inv_putaway_task_inbound (brand_id, inbound_delivery_id),
    UNIQUE KEY uq_inv_putaway_task_idempotency (brand_id, idempotency_key),
    KEY idx_inv_putaway_task_queue (brand_id, branch_id, warehouse_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inventory_putaway_task_lines (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    brand_id BIGINT UNSIGNED NOT NULL,
    putaway_task_id BIGINT UNSIGNED NOT NULL,
    inbound_receiving_line_id BIGINT UNSIGNED NOT NULL,
    item_id BIGINT UNSIGNED NOT NULL,
    accepted_quantity DECIMAL(18,4) NOT NULL DEFAULT 0,
    planned_quantity DECIMAL(18,4) NOT NULL DEFAULT 0,
    confirmed_quantity DECIMAL(18,4) NOT NULL DEFAULT 0,
    posted_quantity DECIMAL(18,4) NOT NULL DEFAULT 0,
    batch_id BIGINT UNSIGNED NULL,
    serial_id BIGINT UNSIGNED NULL,
    status VARCHAR(40) NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_inv_putaway_task_receiving_line (putaway_task_id, inbound_receiving_line_id),
    KEY idx_inv_putaway_line_item (brand_id, item_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inventory_putaway_allocations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    brand_id BIGINT UNSIGNED NOT NULL,
    branch_id BIGINT UNSIGNED NOT NULL,
    putaway_task_id BIGINT UNSIGNED NOT NULL,
    putaway_task_line_id BIGINT UNSIGNED NOT NULL,
    inbound_delivery_id BIGINT UNSIGNED NOT NULL,
    inbound_receiving_line_id BIGINT UNSIGNED NOT NULL,
    item_id BIGINT UNSIGNED NOT NULL,
    source_location_id BIGINT UNSIGNED NOT NULL,
    target_location_id BIGINT UNSIGNED NOT NULL,
    planned_quantity DECIMAL(18,4) NOT NULL DEFAULT 0,
    confirmed_quantity DECIMAL(18,4) NOT NULL DEFAULT 0,
    batch_id BIGINT UNSIGNED NULL,
    serial_id BIGINT UNSIGNED NULL,
    assigned_user_id BIGINT UNSIGNED NULL,
    status VARCHAR(40) NOT NULL DEFAULT 'pending',
    confirmed_at DATETIME NULL,
    exception_reason VARCHAR(500) NULL,
    idempotency_key VARCHAR(180) NOT NULL,
    stock_voucher_id BIGINT UNSIGNED NULL,
    stock_voucher_item_id BIGINT UNSIGNED NULL,
    stock_ledger_id BIGINT UNSIGNED NULL,
    created_by_user_id BIGINT UNSIGNED NULL,
    updated_by_user_id BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_inv_putaway_allocation_key (brand_id, idempotency_key),
    KEY idx_inv_putaway_allocation_task (putaway_task_id, putaway_task_line_id, status),
    KEY idx_inv_putaway_allocation_target (brand_id, target_location_id, status),
    KEY idx_inv_putaway_allocation_inbound (brand_id, inbound_delivery_id, item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP PROCEDURE IF EXISTS inventory_wms_add_index;
DROP PROCEDURE IF EXISTS inventory_wms_add_column;

SET SESSION sql_mode = @inventory_wms_previous_sql_mode;
