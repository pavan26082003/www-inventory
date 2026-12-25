SELECT i.id AS item_id,
       i.brand_id,
       i.item_code,
       i.sku,
       i.item_name,
       i.item_type,
       i.batch_tracking_enabled,
       i.serial_tracking_enabled,
       i.expiry_tracking_enabled,
       i.is_qc_required,
       i.weight_kg,
       i.length_cm,
       i.width_cm,
       i.height_cm,
       p.id AS storage_profile_id,
       COALESCE(p.storage_mode, 'flexible') AS effective_storage_mode,
       p.preferred_location_type,
       p.allowed_location_types,
       COALESCE(p.requires_secure_storage, 0) AS requires_secure_storage,
       COALESCE(p.requires_cold_storage, 0) AS requires_cold_storage,
       COALESCE(p.requires_hazardous_storage, 0) AS requires_hazardous_storage,
       COALESCE(p.requires_floor_space, 0) AS requires_floor_space,
       COALESCE(p.requires_pallet, 0) AS requires_pallet,
       COALESCE(p.lot_separation_required, 0) AS lot_separation_required,
       COALESCE(p.serial_separation_required, 0) AS serial_separation_required,
       CASE WHEN p.id IS NULL THEN 'PENDING_BUSINESS_CONFIRMATION' ELSE 'CONFIGURED' END AS confirmation_status,
       CONCAT_WS(';',
           IF(p.id IS NULL, 'NO_PROFILE_UNRESTRICTED_DEFAULT', NULL),
           IF(p.id IS NULL AND i.batch_tracking_enabled = 1, 'CONFIRM_LOT_SEPARATION', NULL),
           IF(p.id IS NULL AND i.serial_tracking_enabled = 1, 'CONFIRM_SERIAL_SEPARATION', NULL),
           IF(p.id IS NULL AND i.expiry_tracking_enabled = 1, 'CONFIRM_EXPIRY_STORAGE_POLICY', NULL),
           IF(p.id IS NULL AND i.is_qc_required = 1, 'CONFIRM_QC_ROUTING', NULL),
           IF(p.id IS NULL AND (i.weight_kg IS NOT NULL OR i.length_cm IS NOT NULL OR i.width_cm IS NOT NULL OR i.height_cm IS NOT NULL), 'CONFIRM_CAPACITY_REQUIREMENTS', NULL)
       ) AS profile_gap
FROM inventory_items i
LEFT JOIN inventory_item_storage_profiles p
  ON p.brand_id = i.brand_id
 AND p.item_id = i.id
 AND p.status = 'active'
WHERE i.status = 'active'
  AND i.is_stockable = 1
ORDER BY i.brand_id, i.item_code, i.id;
