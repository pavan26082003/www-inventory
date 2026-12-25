-- IRREVERSIBLE PURGE. Run only after signed UAT, verified backup, and rollback-retention approval.
USE `inventory_db`;
SET @inventory_cleanup_uat_approved = 0;
DELIMITER $$
DROP PROCEDURE IF EXISTS `inv_cleanup_purge`$$
CREATE PROCEDURE `inv_cleanup_purge`()
BEGIN
  IF COALESCE(@inventory_cleanup_uat_approved,0) <> 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Purge blocked: set @inventory_cleanup_uat_approved=1 only after signed UAT and backup verification';
  END IF;
  DROP TABLE IF EXISTS
    inventory_item_templates_legacy_20261002,
    inventory_item_template_categories_legacy_20261002,
    inventory_item_template_attributes_legacy_20261002,
    inventory_item_attributes_legacy_20261002,
    inventory_item_attribute_options_legacy_20261002,
    inventory_item_attribute_values_legacy_20261002,
    inventory_family_attribute_values_legacy_20261002,
    inventory_product_families_legacy_20261002,
    inventory_item_governance_legacy_20261002,
    inventory_item_storage_profiles_legacy_20261002,
    inventory_storage_profile_assignments_legacy_20261002,
    inventory_storage_profile_masters_legacy_20261002,
    inventory_warehouse_governance_legacy_20261002,
    inventory_warehouse_capabilities_legacy_20261002,
    inventory_location_profiles_legacy_20261002,
    inventory_warehouse_location_settings_legacy_20261002,
    inventory_warehouse_location_roles_legacy_20261002,
    inventory_warehouse_routes_legacy_20261002,
    inventory_master_cleanup_item_links_20261002,
    inventory_master_cleanup_category_defaults_20261002,
    inventory_master_cleanup_created_locations_20261002;
END$$
CALL `inv_cleanup_purge`()$$
DROP PROCEDURE `inv_cleanup_purge`$$
DELIMITER ;
