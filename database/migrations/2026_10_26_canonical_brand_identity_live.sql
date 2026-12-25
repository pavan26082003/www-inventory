-- Local development cutover for canonical Brand IDs.
-- Targets the active local schemas only. Do not run against production.
-- brands.id stays the numeric surrogate. Branch primary keys are not changed.
-- Inventory stock brand_id columns, erp_brand_members, finance periods,
-- audit logs, and HRMS operational brand_id foreign keys are not altered.

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
USE factor_db2;

UPDATE factor_db2.brands AS target
LEFT JOIN factor_db2.brands AS existing
    ON existing.brand_id = (CONVERT(CONCAT('BR-', LPAD(target.id, 6, '0')) USING utf8mb4) COLLATE utf8mb4_unicode_ci)
   AND existing.id <> target.id
SET target.brand_id = (CONVERT(CONCAT('BR-', LPAD(target.id, 6, '0')) USING utf8mb4) COLLATE utf8mb4_unicode_ci)
WHERE (target.brand_id IS NULL OR target.brand_id = '')
  AND existing.id IS NULL;

DROP PROCEDURE IF EXISTS canonical_brand_cutover_guard;
DELIMITER //
CREATE PROCEDURE canonical_brand_cutover_guard()
BEGIN
    DECLARE missing_codes INT DEFAULT 0;
    DECLARE duplicate_codes INT DEFAULT 0;
    SELECT COUNT(*) INTO missing_codes
      FROM factor_db2.brands
     WHERE brand_id IS NULL OR TRIM(brand_id) = '';
    SELECT COUNT(*) INTO duplicate_codes
      FROM (
          SELECT UPPER(TRIM(brand_id)) AS code
            FROM factor_db2.brands
           GROUP BY UPPER(TRIM(brand_id))
          HAVING COUNT(*) > 1
      ) d;
    IF missing_codes > 0 OR duplicate_codes > 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Canonical brand codes are incomplete or duplicated. Shared grant tables were not changed.';
    END IF;
END//
DELIMITER ;
CALL canonical_brand_cutover_guard();
DROP PROCEDURE IF EXISTS canonical_brand_cutover_guard;

UPDATE factor_db2.branches AS child
INNER JOIN factor_db2.brands AS brand
    ON child.brand_id REGEXP '^[0-9]+$'
   AND brand.id = CAST(child.brand_id AS UNSIGNED)
SET child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci)
WHERE brand.brand_id IS NOT NULL
  AND brand.brand_id <> '';

UPDATE factor_db2.access AS child
INNER JOIN factor_db2.brands AS brand
    ON child.brand_id REGEXP '^[0-9]+$'
   AND brand.id = CAST(child.brand_id AS UNSIGNED)
SET child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci)
WHERE brand.brand_id IS NOT NULL
  AND brand.brand_id <> '';

UPDATE factor_db2.subscriptions AS child
INNER JOIN factor_db2.brands AS brand
    ON child.brand_id REGEXP '^[0-9]+$'
   AND brand.id = CAST(child.brand_id AS UNSIGNED)
SET child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci)
WHERE brand.brand_id IS NOT NULL
  AND brand.brand_id <> '';

UPDATE factor_db2.brand_owner_history AS child
INNER JOIN factor_db2.brands AS brand
    ON child.brand_id REGEXP '^[0-9]+$'
   AND brand.id = CAST(child.brand_id AS UNSIGNED)
SET child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci)
WHERE brand.brand_id IS NOT NULL
  AND brand.brand_id <> '';

ALTER TABLE erp_db.erp_user_brand_access
    MODIFY brand_id VARCHAR(80) NOT NULL;
ALTER TABLE erp_db.erp_user_module_access
    MODIFY brand_id VARCHAR(80) NOT NULL;
ALTER TABLE erp_db.erp_user_roles
    MODIFY brand_id VARCHAR(80) NOT NULL;
ALTER TABLE erp_db.erp_user_permission_overrides
    MODIFY brand_id VARCHAR(80) NOT NULL;
ALTER TABLE erp_db.erp_company_module_subscriptions
    MODIFY brand_id VARCHAR(80) NOT NULL;

UPDATE erp_db.erp_user_brand_access AS child
INNER JOIN factor_db2.brands AS brand
    ON child.brand_id REGEXP '^[0-9]+$'
   AND brand.id = CAST(child.brand_id AS UNSIGNED)
SET child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci);

UPDATE erp_db.erp_user_module_access AS child
INNER JOIN factor_db2.brands AS brand
    ON child.brand_id REGEXP '^[0-9]+$'
   AND brand.id = CAST(child.brand_id AS UNSIGNED)
SET child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci);

UPDATE erp_db.erp_user_roles AS child
INNER JOIN factor_db2.brands AS brand
    ON child.brand_id REGEXP '^[0-9]+$'
   AND brand.id = CAST(child.brand_id AS UNSIGNED)
SET child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci);

UPDATE erp_db.erp_user_permission_overrides AS child
INNER JOIN factor_db2.brands AS brand
    ON child.brand_id REGEXP '^[0-9]+$'
   AND brand.id = CAST(child.brand_id AS UNSIGNED)
SET child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci);

UPDATE erp_db.erp_company_module_subscriptions AS child
INNER JOIN factor_db2.brands AS brand
    ON child.brand_id REGEXP '^[0-9]+$'
   AND brand.id = CAST(child.brand_id AS UNSIGNED)
SET child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci);

SET @canonical_column := (
    SELECT COUNT(*)
      FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = 'hrms_db'
       AND TABLE_NAME = 'hrms_erp_brand_links'
       AND COLUMN_NAME = 'canonical_brand_id'
);
SET @canonical_sql := IF(
    @canonical_column = 0,
    'ALTER TABLE hrms_db.hrms_erp_brand_links ADD COLUMN canonical_brand_id VARCHAR(80) NULL AFTER erp_brand_id',
    'SELECT 1'
);
PREPARE canonical_stmt FROM @canonical_sql;
EXECUTE canonical_stmt;
DEALLOCATE PREPARE canonical_stmt;

UPDATE hrms_db.hrms_erp_brand_links AS link
INNER JOIN factor_db2.brands AS brand
    ON brand.id = link.erp_brand_id
SET link.canonical_brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci)
WHERE brand.brand_id IS NOT NULL
  AND brand.brand_id <> '';
