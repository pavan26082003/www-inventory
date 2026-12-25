WITH RECURSIVE location_paths AS (
    SELECT l.id,
           CAST(CONCAT(w.warehouse_code, ' / ', l.location_code) AS CHAR(2000)) AS complete_path,
           0 AS depth
    FROM inventory_warehouse_locations l
    JOIN inventory_warehouses w ON w.id = l.warehouse_id
    WHERE l.parent_id IS NULL
    UNION ALL
    SELECT c.id,
           CAST(CONCAT(p.complete_path, ' / ', c.location_code) AS CHAR(2000)) AS complete_path,
           p.depth + 1 AS depth
    FROM inventory_warehouse_locations c
    JOIN location_paths p ON p.id = c.parent_id
    WHERE p.depth < 25
),
stock AS (
    SELECT location_id,
           SUM(quantity_on_hand) AS quantity_on_hand,
           SUM(reserved_quantity) AS quantity_reserved,
           SUM(available_quantity) AS quantity_available,
           COUNT(DISTINCT item_id) AS stocked_item_count
    FROM inventory_stock_balances
    WHERE status = 'active'
    GROUP BY location_id
),
open_operations AS (
    SELECT location_id, COUNT(*) AS open_operation_count
    FROM (
        SELECT source_location_id AS location_id
        FROM inventory_putaway_tasks
        WHERE status NOT IN ('completed', 'cancelled')
        UNION ALL
        SELECT target_location_id AS location_id
        FROM inventory_putaway_allocations
        WHERE status NOT IN ('completed', 'cancelled')
        UNION ALL
        SELECT receiving_location_id AS location_id
        FROM inventory_inbound_deliveries
        WHERE receiving_location_id IS NOT NULL
          AND inbound_status NOT IN ('received', 'rejected', 'cancelled')
    ) operations
    GROUP BY location_id
),
barcodes AS (
    SELECT location_id, GROUP_CONCAT(DISTINCT barcode_value ORDER BY id SEPARATOR '|') AS barcode_values
    FROM inventory_barcode_tags
    WHERE location_id IS NOT NULL AND status = 'active'
    GROUP BY location_id
)
SELECT l.id AS location_id,
       l.brand_id,
       l.branch_id,
       w.id AS warehouse_id,
       w.warehouse_code,
       w.warehouse_name,
       w.is_default AS warehouse_is_default,
       l.parent_id,
       p.location_code AS parent_code,
       COALESCE(lp.complete_path, CONCAT(w.warehouse_code, ' / [UNRESOLVED] / ', l.location_code)) AS complete_path,
       l.location_code,
       l.location_name,
       l.location_type,
       l.status,
       l.is_stock_holding,
       l.is_receiving_staging,
       l.is_qc_hold,
       l.is_quarantine,
       l.is_pickable,
       l.is_putaway_enabled,
       l.secure_storage,
       l.cold_storage,
       l.hazardous_storage,
       l.capacity_type,
       l.capacity_quantity,
       l.capacity_weight,
       l.capacity_volume,
       l.capacity_area,
       l.capacity_pallets,
       COALESCE(s.quantity_on_hand, 0) AS quantity_on_hand,
       COALESCE(s.quantity_reserved, 0) AS quantity_reserved,
       COALESCE(s.quantity_available, 0) AS quantity_available,
       COALESCE(s.stocked_item_count, 0) AS stocked_item_count,
       COALESCE(o.open_operation_count, 0) AS open_operation_count,
       COALESCE(b.barcode_values, '') AS barcode_values,
       CONCAT_WS(';',
           IF(w.id IS NULL, 'ORPHAN_WAREHOUSE', NULL),
           IF(w.id IS NOT NULL AND (w.brand_id <> l.brand_id OR COALESCE(w.branch_id, 0) <> COALESCE(l.branch_id, 0)), 'WAREHOUSE_SCOPE_MISMATCH', NULL),
           IF(l.parent_id IS NOT NULL AND p.id IS NULL, 'ORPHAN_PARENT', NULL),
           IF(p.id IS NOT NULL AND (p.brand_id <> l.brand_id OR p.warehouse_id <> l.warehouse_id OR COALESCE(p.branch_id, 0) <> COALESCE(l.branch_id, 0)), 'PARENT_SCOPE_MISMATCH', NULL),
           IF(lp.id IS NULL, 'UNRESOLVED_HIERARCHY_OR_CYCLE', NULL),
           IF(COALESCE(s.quantity_on_hand, 0) <> 0 AND l.is_stock_holding <> 1, 'STOCK_ON_NON_HOLDING_LOCATION', NULL),
           IF(COALESCE(s.quantity_on_hand, 0) <> 0 AND l.status <> 'active', 'OCCUPIED_NON_ACTIVE_LOCATION', NULL),
           IF(l.location_type = 'receiving_staging' AND l.is_receiving_staging <> 1, 'RECEIVING_TYPE_FLAG_MISSING', NULL),
           IF(l.is_receiving_staging = 1 AND l.location_type <> 'receiving_staging', 'RECEIVING_FLAG_TYPE_MISMATCH', NULL),
           IF(l.location_type = 'qc_hold' AND l.is_qc_hold <> 1, 'QC_TYPE_FLAG_MISSING', NULL),
           IF(l.location_type = 'quarantine' AND l.is_quarantine <> 1, 'QUARANTINE_TYPE_FLAG_MISSING', NULL),
           IF(l.is_putaway_enabled = 1 AND (l.is_stock_holding <> 1 OR l.is_receiving_staging = 1 OR l.is_qc_hold = 1 OR l.is_quarantine = 1), 'INVALID_PUTAWAY_DESTINATION_FLAGS', NULL),
           IF(l.is_pickable = 1 AND l.is_stock_holding <> 1, 'PICKABLE_NON_HOLDING_LOCATION', NULL),
           IF(l.location_type IN ('rack') AND l.is_stock_holding = 1, 'STRUCTURAL_LOCATION_MARKED_STOCK_HOLDING', NULL),
           IF(l.status = 'active' AND b.location_id IS NULL, 'BARCODE_NOT_ASSIGNED', NULL)
       ) AS audit_findings
FROM inventory_warehouse_locations l
LEFT JOIN inventory_warehouses w ON w.id = l.warehouse_id
LEFT JOIN inventory_warehouse_locations p ON p.id = l.parent_id
LEFT JOIN location_paths lp ON lp.id = l.id
LEFT JOIN stock s ON s.location_id = l.id
LEFT JOIN open_operations o ON o.location_id = l.id
LEFT JOIN barcodes b ON b.location_id = l.id
ORDER BY l.brand_id, l.branch_id, w.warehouse_code, complete_path, l.id;
