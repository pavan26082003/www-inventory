-- Roll back the 2026-10-02 simplified master cleanup.
-- Deploy the pre-cleanup PHP code in the same maintenance window.
USE `inventory_db`;
DELIMITER $$
DROP PROCEDURE IF EXISTS `inv_cleanup_rb_exec`$$
CREATE PROCEDURE `inv_cleanup_rb_exec`(IN p_sql LONGTEXT)
BEGIN SET @s=p_sql; PREPARE x FROM @s; EXECUTE x; DEALLOCATE PREPARE x; END$$
DROP PROCEDURE IF EXISTS `inv_cleanup_rollback`$$
CREATE PROCEDURE `inv_cleanup_rollback`()
main_block: BEGIN
  DECLARE v_exists INT DEFAULT 0;
  DECLARE v_source VARCHAR(128); DECLARE v_target VARCHAR(128);
  SELECT COUNT(*) INTO v_exists FROM inventory_schema_migrations
   WHERE migration_key='20261002_inventory_simplified_master_cleanup_v1';
  IF v_exists=0 THEN LEAVE main_block; END IF;

  -- Restore the exact legacy tables first.
  BEGIN
    DECLARE done INT DEFAULT 0;
    DECLARE cur CURSOR FOR SELECT archive_name,source_name FROM (
      SELECT 'inventory_item_templates_legacy_20261002' archive_name,'inventory_item_templates' source_name UNION ALL
      SELECT 'inventory_item_template_categories_legacy_20261002','inventory_item_template_categories' UNION ALL
      SELECT 'inventory_item_template_attributes_legacy_20261002','inventory_item_template_attributes' UNION ALL
      SELECT 'inventory_item_attributes_legacy_20261002','inventory_item_attributes' UNION ALL
      SELECT 'inventory_item_attribute_options_legacy_20261002','inventory_item_attribute_options' UNION ALL
      SELECT 'inventory_item_attribute_values_legacy_20261002','inventory_item_attribute_values' UNION ALL
      SELECT 'inventory_family_attribute_values_legacy_20261002','inventory_family_attribute_values' UNION ALL
      SELECT 'inventory_product_families_legacy_20261002','inventory_product_families' UNION ALL
      SELECT 'inventory_item_governance_legacy_20261002','inventory_item_governance' UNION ALL
      SELECT 'inventory_item_storage_profiles_legacy_20261002','inventory_item_storage_profiles' UNION ALL
      SELECT 'inventory_storage_profile_assignments_legacy_20261002','inventory_storage_profile_assignments' UNION ALL
      SELECT 'inventory_storage_profile_masters_legacy_20261002','inventory_storage_profile_masters' UNION ALL
      SELECT 'inventory_warehouse_governance_legacy_20261002','inventory_warehouse_governance' UNION ALL
      SELECT 'inventory_warehouse_capabilities_legacy_20261002','inventory_warehouse_capabilities' UNION ALL
      SELECT 'inventory_location_profiles_legacy_20261002','inventory_location_profiles' UNION ALL
      SELECT 'inventory_warehouse_location_settings_legacy_20261002','inventory_warehouse_location_settings' UNION ALL
      SELECT 'inventory_warehouse_location_roles_legacy_20261002','inventory_warehouse_location_roles' UNION ALL
      SELECT 'inventory_warehouse_routes_legacy_20261002','inventory_warehouse_routes'
    ) names;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done=1;
    OPEN cur; restore_loop: LOOP FETCH cur INTO v_source,v_target; IF done THEN LEAVE restore_loop; END IF;
      SELECT COUNT(*) INTO v_exists FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=v_source;
      IF v_exists=1 THEN
        SELECT COUNT(*) INTO v_exists FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=v_target;
        IF v_exists=0 THEN CALL inv_cleanup_rb_exec(CONCAT('RENAME TABLE `',v_source,'` TO `',v_target,'`')); END IF;
      END IF;
    END LOOP; CLOSE cur;
  END;

  ALTER TABLE inventory_items
    ADD COLUMN template_id BIGINT UNSIGNED NULL AFTER updated_at,
    ADD COLUMN product_family_id BIGINT UNSIGNED NULL AFTER template_id,
    ADD COLUMN parent_item_id BIGINT UNSIGNED NULL AFTER product_family_id,
    ADD COLUMN variant_signature VARCHAR(640) COLLATE utf8mb4_unicode_ci NULL AFTER parent_item_id,
    ADD COLUMN variant_label VARCHAR(255) COLLATE utf8mb4_unicode_ci NULL AFTER variant_signature;
  UPDATE inventory_items i JOIN inventory_master_cleanup_item_links_20261002 s ON s.item_id=i.id AND s.brand_id=i.brand_id
     SET i.template_id=s.template_id,i.product_family_id=s.product_family_id,
         i.parent_item_id=s.parent_item_id,i.variant_signature=s.variant_signature,
         i.variant_label=s.variant_label;
  ALTER TABLE inventory_items ADD UNIQUE KEY uq_inv_family_variant_signature(brand_id,product_family_id,variant_signature);

  ALTER TABLE inventory_categories
    ADD COLUMN default_item_type VARCHAR(60) NULL,
    ADD COLUMN default_template_id BIGINT UNSIGNED NULL,
    ADD COLUMN default_unit_id BIGINT UNSIGNED NULL,
    ADD COLUMN default_supply_policy VARCHAR(40) NULL,
    ADD COLUMN default_is_stockable TINYINT(1) NULL,
    ADD COLUMN default_is_purchasable TINYINT(1) NULL,
    ADD COLUMN default_is_saleable TINYINT(1) NULL,
    ADD COLUMN default_is_manufacturable TINYINT(1) NULL,
    ADD COLUMN default_is_returnable TINYINT(1) NULL,
    ADD COLUMN default_is_qc_required TINYINT(1) NULL,
    ADD COLUMN default_hsn_code VARCHAR(80) NULL,
    ADD COLUMN default_valuation_method VARCHAR(40) NULL,
    ADD COLUMN numbering_prefix VARCHAR(40) NULL,
    ADD COLUMN defaults_json LONGTEXT NULL;
  UPDATE inventory_categories c JOIN inventory_master_cleanup_category_defaults_20261002 s
       ON s.category_id=c.id AND s.brand_id=c.brand_id
     SET c.default_item_type=s.default_item_type,c.default_template_id=s.default_template_id,
         c.default_unit_id=s.default_unit_id,c.default_supply_policy=s.default_supply_policy,
         c.default_is_stockable=s.default_is_stockable,c.default_is_purchasable=s.default_is_purchasable,
         c.default_is_saleable=s.default_is_saleable,c.default_is_manufacturable=s.default_is_manufacturable,
         c.default_is_returnable=s.default_is_returnable,c.default_is_qc_required=s.default_is_qc_required,
         c.default_hsn_code=s.default_hsn_code,c.default_valuation_method=s.default_valuation_method,
         c.numbering_prefix=s.numbering_prefix,c.defaults_json=s.defaults_json;

  -- Never delete rollback-created locations. Archive only those that have no stock.
  UPDATE inventory_warehouse_locations l
  JOIN inventory_master_cleanup_created_locations_20261002 c ON c.location_id=l.id
  LEFT JOIN inventory_stock_balances b ON b.location_id=l.id AND b.brand_id=l.brand_id AND b.quantity_on_hand<>0
     SET l.status='archived'
   WHERE b.id IS NULL;
  ALTER TABLE inventory_warehouse_locations DROP INDEX idx_inv_locations_outbound_stage, DROP COLUMN is_outbound_staging;
  DELETE FROM inventory_schema_migrations WHERE migration_key='20261002_inventory_simplified_master_cleanup_v1';
END$$
CALL `inv_cleanup_rollback`()$$
DROP PROCEDURE `inv_cleanup_rollback`$$
DROP PROCEDURE `inv_cleanup_rb_exec`$$
DELIMITER ;
