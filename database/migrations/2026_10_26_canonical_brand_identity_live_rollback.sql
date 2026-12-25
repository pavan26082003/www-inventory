-- Rollback for the local canonical Brand ID cutover.
-- Restores Factor relationship parents and ERP grant brand_id values to the
-- numeric surrogate. Does not delete generated BR-###### codes.
-- Does not change brands.id or branch primary keys.
-- Restore the mysqldump first if this script cannot be applied cleanly.

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
USE factor_db2;

UPDATE factor_db2.branches AS child
INNER JOIN factor_db2.brands AS brand
    ON child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci)
SET child.brand_id = CAST(brand.id AS CHAR);

UPDATE factor_db2.access AS child
INNER JOIN factor_db2.brands AS brand
    ON child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci)
SET child.brand_id = CAST(brand.id AS CHAR);

UPDATE factor_db2.subscriptions AS child
INNER JOIN factor_db2.brands AS brand
    ON child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci)
SET child.brand_id = CAST(brand.id AS CHAR);

UPDATE factor_db2.brand_owner_history AS child
INNER JOIN factor_db2.brands AS brand
    ON child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci)
SET child.brand_id = CAST(brand.id AS CHAR);

UPDATE erp_db.erp_user_brand_access AS child
INNER JOIN factor_db2.brands AS brand
    ON child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci)
SET child.brand_id = CAST(brand.id AS CHAR);

UPDATE erp_db.erp_user_module_access AS child
INNER JOIN factor_db2.brands AS brand
    ON child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci)
SET child.brand_id = CAST(brand.id AS CHAR);

UPDATE erp_db.erp_user_roles AS child
INNER JOIN factor_db2.brands AS brand
    ON child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci)
SET child.brand_id = CAST(brand.id AS CHAR);

UPDATE erp_db.erp_user_permission_overrides AS child
INNER JOIN factor_db2.brands AS brand
    ON child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci)
SET child.brand_id = CAST(brand.id AS CHAR);

UPDATE erp_db.erp_company_module_subscriptions AS child
INNER JOIN factor_db2.brands AS brand
    ON child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci)
SET child.brand_id = CAST(brand.id AS CHAR);

ALTER TABLE erp_db.erp_user_brand_access
    MODIFY brand_id BIGINT UNSIGNED NOT NULL;
ALTER TABLE erp_db.erp_user_module_access
    MODIFY brand_id BIGINT UNSIGNED NOT NULL;
ALTER TABLE erp_db.erp_user_roles
    MODIFY brand_id BIGINT UNSIGNED NOT NULL;
ALTER TABLE erp_db.erp_user_permission_overrides
    MODIFY brand_id BIGINT UNSIGNED NOT NULL;
ALTER TABLE erp_db.erp_company_module_subscriptions
    MODIFY brand_id BIGINT UNSIGNED NOT NULL;

SET @canonical_column := (
    SELECT COUNT(*)
      FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = 'hrms_db'
       AND TABLE_NAME = 'hrms_erp_brand_links'
       AND COLUMN_NAME = 'canonical_brand_id'
);
SET @canonical_sql := IF(
    @canonical_column = 1,
    'ALTER TABLE hrms_db.hrms_erp_brand_links DROP COLUMN canonical_brand_id',
    'SELECT 1'
);
PREPARE canonical_stmt FROM @canonical_sql;
EXECUTE canonical_stmt;
DEALLOCATE PREPARE canonical_stmt;
