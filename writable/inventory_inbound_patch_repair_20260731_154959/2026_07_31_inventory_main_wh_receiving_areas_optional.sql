-- OPTIONAL pilot commissioning for the current operational MAIN-WH warehouse.
-- Target: inventory_db / brand 1 / branch 1 / warehouse code MAIN-WH.
-- Review names/capacities before running. This script does not move or post stock.

SET NAMES utf8mb4;
SET @brand_id := 1;
SET @branch_id := 1;
SET @warehouse_id := (
    SELECT id FROM inventory_warehouses
    WHERE brand_id = @brand_id AND branch_id = @branch_id
      AND warehouse_code = 'MAIN-WH' AND status = 'active'
    ORDER BY id LIMIT 1
);

SELECT @warehouse_id AS pilot_warehouse_id,
       CASE WHEN @warehouse_id IS NULL THEN 'STOP: MAIN-WH was not found.' ELSE 'Warehouse resolved.' END AS precheck;

INSERT INTO inventory_warehouse_locations
(brand_id, branch_id, warehouse_id, parent_id, location_type, location_code, location_name,
 is_stock_holding, is_receiving_staging, is_qc_hold, is_quarantine, is_pickable, is_putaway_enabled,
 zone_name, capacity_qty, capacity_type, capacity_quantity,
 secure_storage, cold_storage, hazardous_storage, status, created_by_user_id, created_at)
SELECT @brand_id, @branch_id, @warehouse_id, NULL, 'receiving_staging', 'MAIN-RCV', 'Main Receiving Staging',
       1, 1, 0, 0, 0, 0, 'Receiving', 0, NULL, NULL,
       0, 0, 0, 'active', 177, NOW()
WHERE @warehouse_id IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM inventory_warehouse_locations
      WHERE brand_id = @brand_id AND warehouse_id = @warehouse_id
        AND status = 'active' AND is_receiving_staging = 1
  );

INSERT INTO inventory_warehouse_locations
(brand_id, branch_id, warehouse_id, parent_id, location_type, location_code, location_name,
 is_stock_holding, is_receiving_staging, is_qc_hold, is_quarantine, is_pickable, is_putaway_enabled,
 zone_name, capacity_qty, capacity_type, capacity_quantity,
 secure_storage, cold_storage, hazardous_storage, status, created_by_user_id, created_at)
SELECT @brand_id, @branch_id, @warehouse_id, NULL, 'qc_hold', 'MAIN-QC-HOLD', 'Main QC Hold',
       1, 0, 1, 0, 0, 0, 'Quality Control', 0, NULL, NULL,
       0, 0, 0, 'active', 177, NOW()
WHERE @warehouse_id IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM inventory_warehouse_locations
      WHERE brand_id = @brand_id AND warehouse_id = @warehouse_id
        AND status = 'active' AND is_qc_hold = 1
  );

INSERT INTO inventory_warehouse_locations
(brand_id, branch_id, warehouse_id, parent_id, location_type, location_code, location_name,
 is_stock_holding, is_receiving_staging, is_qc_hold, is_quarantine, is_pickable, is_putaway_enabled,
 zone_name, capacity_qty, capacity_type, capacity_quantity,
 secure_storage, cold_storage, hazardous_storage, status, created_by_user_id, created_at)
SELECT @brand_id, @branch_id, @warehouse_id, NULL, 'quarantine', 'MAIN-QUARANTINE', 'Main Quarantine',
       1, 0, 0, 1, 0, 0, 'Quality Control', 0, NULL, NULL,
       0, 0, 0, 'active', 177, NOW()
WHERE @warehouse_id IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM inventory_warehouse_locations
      WHERE brand_id = @brand_id AND warehouse_id = @warehouse_id
        AND status = 'active' AND is_quarantine = 1
  );

SELECT id, warehouse_id, branch_id, location_code, location_name, location_type,
       is_receiving_staging, is_qc_hold, is_quarantine, status
FROM inventory_warehouse_locations
WHERE brand_id = @brand_id AND warehouse_id = @warehouse_id
  AND (is_receiving_staging = 1 OR is_qc_hold = 1 OR is_quarantine = 1)
ORDER BY id;
