-- Inventory simplified master cleanup (MySQL 8.x)
-- Archive-first: preserves legacy data under *_legacy_20261002 names.
USE `inventory_db`;

DELIMITER $$
DROP PROCEDURE IF EXISTS `inv_cleanup_exec`$$
CREATE PROCEDURE `inv_cleanup_exec`(IN p_sql LONGTEXT)
BEGIN
  SET @inv_cleanup_sql = p_sql;
  PREPARE inv_cleanup_stmt FROM @inv_cleanup_sql;
  EXECUTE inv_cleanup_stmt;
  DEALLOCATE PREPARE inv_cleanup_stmt;
END$$

DROP PROCEDURE IF EXISTS `inv_cleanup_main`$$
CREATE PROCEDURE `inv_cleanup_main`()
main_block: BEGIN
  DECLARE v_exists INT DEFAULT 0;
  DECLARE v_archive VARCHAR(128);
  DECLARE v_source VARCHAR(128);

  SELECT COUNT(*) INTO v_exists FROM inventory_schema_migrations
   WHERE migration_key='20261002_inventory_simplified_master_cleanup_v1';
  IF v_exists>0 THEN LEAVE main_block; END IF;

  CREATE TABLE IF NOT EXISTS `inventory_master_cleanup_item_links_20261002` (
    item_id BIGINT UNSIGNED NOT NULL PRIMARY KEY, brand_id BIGINT UNSIGNED NOT NULL,
    template_id BIGINT UNSIGNED NULL, product_family_id BIGINT UNSIGNED NULL,
    parent_item_id BIGINT UNSIGNED NULL, variant_signature VARCHAR(640) NULL,
    variant_label VARCHAR(255) NULL
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
  INSERT IGNORE INTO `inventory_master_cleanup_item_links_20261002`
    SELECT id, brand_id, template_id, product_family_id, parent_item_id,
           variant_signature, variant_label FROM inventory_items;

  CREATE TABLE IF NOT EXISTS `inventory_master_cleanup_category_defaults_20261002` (
    category_id BIGINT UNSIGNED NOT NULL PRIMARY KEY, brand_id BIGINT UNSIGNED NOT NULL,
    default_item_type VARCHAR(60) NULL, default_template_id BIGINT UNSIGNED NULL,
    default_unit_id BIGINT UNSIGNED NULL, default_supply_policy VARCHAR(40) NULL,
    default_is_stockable TINYINT(1) NULL, default_is_purchasable TINYINT(1) NULL,
    default_is_saleable TINYINT(1) NULL, default_is_manufacturable TINYINT(1) NULL,
    default_is_returnable TINYINT(1) NULL, default_is_qc_required TINYINT(1) NULL,
    default_hsn_code VARCHAR(80) NULL, default_valuation_method VARCHAR(40) NULL,
    numbering_prefix VARCHAR(40) NULL, defaults_json LONGTEXT NULL
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
  INSERT IGNORE INTO `inventory_master_cleanup_category_defaults_20261002`
    SELECT id, brand_id, default_item_type, default_template_id, default_unit_id,
           default_supply_policy, default_is_stockable, default_is_purchasable,
           default_is_saleable, default_is_manufacturable, default_is_returnable,
           default_is_qc_required, default_hsn_code, default_valuation_method,
           numbering_prefix, defaults_json FROM inventory_categories;

  SELECT COUNT(*) INTO v_exists FROM information_schema.columns
   WHERE table_schema=DATABASE() AND table_name='inventory_warehouse_locations'
     AND column_name='is_outbound_staging';
  IF v_exists=0 THEN
    CALL inv_cleanup_exec('ALTER TABLE inventory_warehouse_locations ADD COLUMN is_outbound_staging TINYINT(1) NOT NULL DEFAULT 0 AFTER is_receiving_staging, ADD INDEX idx_inv_locations_outbound_stage (brand_id, warehouse_id, status, is_outbound_staging)');
  END IF;

  -- Preserve the currently configured outbound staging identities before archiving routes/roles.
  UPDATE inventory_warehouse_locations l
  INNER JOIN inventory_warehouse_routes r ON r.brand_id=l.brand_id AND r.location_id=l.id
  SET l.is_outbound_staging=1
  WHERE r.status='active' AND r.route_code='outbound_stage';
  UPDATE inventory_warehouse_locations l
  INNER JOIN inventory_warehouse_location_roles r ON r.brand_id=l.brand_id AND r.location_id=l.id
  SET l.is_outbound_staging=1
  WHERE r.status='active' AND r.role_code='outbound_stage';

  CREATE TABLE IF NOT EXISTS `inventory_master_cleanup_created_locations_20261002` (
    location_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    warehouse_id BIGINT UNSIGNED NOT NULL,
    stage_kind VARCHAR(20) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

  -- Missing system stages are added only; existing stage IDs are never renumbered.
  INSERT INTO inventory_warehouse_locations
    (brand_id,branch_id,warehouse_id,parent_id,location_type,location_code,location_name,
     is_stock_holding,is_receiving_staging,is_outbound_staging,is_qc_hold,is_quarantine,
     is_pickable,is_putaway_enabled,status,created_at)
  SELECT w.brand_id,w.branch_id,w.id,NULL,'receiving_staging',CONCAT('SYS-IN-',w.id),
         'System Receiving Staging',1,1,0,0,0,0,0,'active',NOW()
    FROM inventory_warehouses w
   WHERE w.status='active' AND NOT EXISTS (
     SELECT 1 FROM inventory_warehouse_locations l
      WHERE l.brand_id=w.brand_id AND l.warehouse_id=w.id AND l.status='active'
        AND l.is_receiving_staging=1);
  INSERT IGNORE INTO inventory_master_cleanup_created_locations_20261002(location_id,warehouse_id,stage_kind)
    SELECT l.id,l.warehouse_id,'receiving' FROM inventory_warehouse_locations l
     WHERE l.location_code=CONCAT('SYS-IN-',l.warehouse_id);

  INSERT INTO inventory_warehouse_locations
    (brand_id,branch_id,warehouse_id,parent_id,location_type,location_code,location_name,
     is_stock_holding,is_receiving_staging,is_outbound_staging,is_qc_hold,is_quarantine,
     is_pickable,is_putaway_enabled,status,created_at)
  SELECT w.brand_id,w.branch_id,w.id,NULL,'outbound_staging',CONCAT('SYS-OUT-',w.id),
         'System Outbound Staging',1,0,1,0,0,0,0,'active',NOW()
    FROM inventory_warehouses w
   WHERE w.status='active' AND NOT EXISTS (
     SELECT 1 FROM inventory_warehouse_locations l
      WHERE l.brand_id=w.brand_id AND l.warehouse_id=w.id AND l.status='active'
        AND l.is_outbound_staging=1);
  INSERT IGNORE INTO inventory_master_cleanup_created_locations_20261002(location_id,warehouse_id,stage_kind)
    SELECT l.id,l.warehouse_id,'outbound' FROM inventory_warehouse_locations l
     WHERE l.location_code=CONCAT('SYS-OUT-',l.warehouse_id);

  UPDATE inventory_warehouse_locations
     SET is_stock_holding=1,is_pickable=0,is_putaway_enabled=0,
         location_type=CASE WHEN is_receiving_staging=1 THEN 'receiving_staging'
                            WHEN is_outbound_staging=1 THEN 'outbound_staging' ELSE location_type END
   WHERE is_receiving_staging=1 OR is_outbound_staging=1;

  SELECT COUNT(*) INTO v_exists FROM information_schema.statistics
   WHERE table_schema=DATABASE() AND table_name='inventory_items'
     AND index_name='uq_inv_family_variant_signature';
  IF v_exists>0 THEN
    CALL inv_cleanup_exec('ALTER TABLE inventory_items DROP INDEX uq_inv_family_variant_signature');
  END IF;

  SET @item_columns='template_id,product_family_id,parent_item_id,variant_signature,variant_label';
  BEGIN
    DECLARE done INT DEFAULT 0; DECLARE col VARCHAR(64);
    DECLARE cur CURSOR FOR SELECT column_name FROM information_schema.columns
      WHERE table_schema=DATABASE() AND table_name='inventory_items'
        AND FIND_IN_SET(column_name,@item_columns)>0;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done=1;
    OPEN cur; item_loop: LOOP FETCH cur INTO col; IF done THEN LEAVE item_loop; END IF;
      CALL inv_cleanup_exec(CONCAT('ALTER TABLE inventory_items DROP COLUMN `',col,'`'));
    END LOOP; CLOSE cur;
  END;

  SET @category_columns='default_item_type,default_template_id,default_unit_id,default_supply_policy,default_is_stockable,default_is_purchasable,default_is_saleable,default_is_manufacturable,default_is_returnable,default_is_qc_required,default_hsn_code,default_valuation_method,numbering_prefix,defaults_json';
  BEGIN
    DECLARE done INT DEFAULT 0; DECLARE col VARCHAR(64);
    DECLARE cur CURSOR FOR SELECT column_name FROM information_schema.columns
      WHERE table_schema=DATABASE() AND table_name='inventory_categories'
        AND FIND_IN_SET(column_name,@category_columns)>0;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done=1;
    OPEN cur; category_loop: LOOP FETCH cur INTO col; IF done THEN LEAVE category_loop; END IF;
      CALL inv_cleanup_exec(CONCAT('ALTER TABLE inventory_categories DROP COLUMN `',col,'`'));
    END LOOP; CLOSE cur;
  END;

  BEGIN
    DECLARE done INT DEFAULT 0;
    DECLARE cur CURSOR FOR SELECT source_name,archive_name FROM (
      SELECT 'inventory_item_templates' source_name,'inventory_item_templates_legacy_20261002' archive_name UNION ALL
      SELECT 'inventory_item_template_categories','inventory_item_template_categories_legacy_20261002' UNION ALL
      SELECT 'inventory_item_template_attributes','inventory_item_template_attributes_legacy_20261002' UNION ALL
      SELECT 'inventory_item_attributes','inventory_item_attributes_legacy_20261002' UNION ALL
      SELECT 'inventory_item_attribute_options','inventory_item_attribute_options_legacy_20261002' UNION ALL
      SELECT 'inventory_item_attribute_values','inventory_item_attribute_values_legacy_20261002' UNION ALL
      SELECT 'inventory_family_attribute_values','inventory_family_attribute_values_legacy_20261002' UNION ALL
      SELECT 'inventory_product_families','inventory_product_families_legacy_20261002' UNION ALL
      SELECT 'inventory_item_governance','inventory_item_governance_legacy_20261002' UNION ALL
      SELECT 'inventory_item_storage_profiles','inventory_item_storage_profiles_legacy_20261002' UNION ALL
      SELECT 'inventory_storage_profile_assignments','inventory_storage_profile_assignments_legacy_20261002' UNION ALL
      SELECT 'inventory_storage_profile_masters','inventory_storage_profile_masters_legacy_20261002' UNION ALL
      SELECT 'inventory_warehouse_governance','inventory_warehouse_governance_legacy_20261002' UNION ALL
      SELECT 'inventory_warehouse_capabilities','inventory_warehouse_capabilities_legacy_20261002' UNION ALL
      SELECT 'inventory_location_profiles','inventory_location_profiles_legacy_20261002' UNION ALL
      SELECT 'inventory_warehouse_location_settings','inventory_warehouse_location_settings_legacy_20261002' UNION ALL
      SELECT 'inventory_warehouse_location_roles','inventory_warehouse_location_roles_legacy_20261002' UNION ALL
      SELECT 'inventory_warehouse_routes','inventory_warehouse_routes_legacy_20261002'
    ) names;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done=1;
    OPEN cur; archive_loop: LOOP FETCH cur INTO v_source,v_archive; IF done THEN LEAVE archive_loop; END IF;
      SELECT COUNT(*) INTO v_exists FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=v_source;
      IF v_exists=1 THEN
        SELECT COUNT(*) INTO v_exists FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=v_archive;
        IF v_exists=0 THEN CALL inv_cleanup_exec(CONCAT('RENAME TABLE `',v_source,'` TO `',v_archive,'`')); END IF;
      END IF;
    END LOOP; CLOSE cur;
  END;

  INSERT IGNORE INTO inventory_schema_migrations(migration_key,description,applied_at)
  VALUES ('20261002_inventory_simplified_master_cleanup_v1',
          'Archive legacy item/warehouse masters and enable system-managed staging',NOW());
END$$
CALL `inv_cleanup_main`()$$
DROP PROCEDURE `inv_cleanup_main`$$
DROP PROCEDURE `inv_cleanup_exec`$$
DELIMITER ;
