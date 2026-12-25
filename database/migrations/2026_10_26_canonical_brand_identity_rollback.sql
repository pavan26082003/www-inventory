-- Rollback for 2026_10_26_canonical_brand_identity.sql.
-- NOT APPLIED. Restores the numeric surrogate on organization rows
-- from factor_brand_clone.brands.id. It does not delete generated BR-######
-- codes, because those rows had no previous code to restore.
-- Generated codes can be cleared only where brand_id matches
-- CONCAT('BR-', LPAD(id, 6, '0')) and no module references that code.

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

UPDATE factor_brand_clone.branches AS child
INNER JOIN factor_brand_clone.brands AS brand
    ON child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci)
SET child.brand_id = CAST(brand.id AS CHAR)
WHERE child.brand_id NOT REGEXP '^[0-9]+$';

UPDATE factor_brand_clone.access AS child
INNER JOIN factor_brand_clone.brands AS brand
    ON child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci)
SET child.brand_id = CAST(brand.id AS CHAR)
WHERE child.brand_id NOT REGEXP '^[0-9]+$';

UPDATE factor_brand_clone.subscriptions AS child
INNER JOIN factor_brand_clone.brands AS brand
    ON child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci)
SET child.brand_id = CAST(brand.id AS CHAR)
WHERE child.brand_id NOT REGEXP '^[0-9]+$';

UPDATE factor_brand_clone.brand_owner_history AS child
INNER JOIN factor_brand_clone.brands AS brand
    ON child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci)
SET child.brand_id = CAST(brand.id AS CHAR)
WHERE child.brand_id NOT REGEXP '^[0-9]+$';

UPDATE erp_brand_clone.erp_user_brand_access AS child
INNER JOIN factor_brand_clone.brands AS brand
    ON child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci)
SET child.brand_id = CAST(brand.id AS CHAR);

UPDATE erp_brand_clone.erp_user_module_access AS child
INNER JOIN factor_brand_clone.brands AS brand
    ON child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci)
SET child.brand_id = CAST(brand.id AS CHAR);

UPDATE erp_brand_clone.erp_user_roles AS child
INNER JOIN factor_brand_clone.brands AS brand
    ON child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci)
SET child.brand_id = CAST(brand.id AS CHAR);

UPDATE erp_brand_clone.erp_user_permission_overrides AS child
INNER JOIN factor_brand_clone.brands AS brand
    ON child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci)
SET child.brand_id = CAST(brand.id AS CHAR);

UPDATE erp_brand_clone.erp_company_module_subscriptions AS child
INNER JOIN factor_brand_clone.brands AS brand
    ON child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci)
SET child.brand_id = CAST(brand.id AS CHAR);

ALTER TABLE erp_brand_clone.erp_user_brand_access
    MODIFY brand_id BIGINT UNSIGNED NOT NULL;
ALTER TABLE erp_brand_clone.erp_user_module_access
    MODIFY brand_id BIGINT UNSIGNED NOT NULL;
ALTER TABLE erp_brand_clone.erp_user_roles
    MODIFY brand_id BIGINT UNSIGNED NOT NULL;
ALTER TABLE erp_brand_clone.erp_user_permission_overrides
    MODIFY brand_id BIGINT UNSIGNED NOT NULL;
ALTER TABLE erp_brand_clone.erp_company_module_subscriptions
    MODIFY brand_id BIGINT UNSIGNED NOT NULL;

ALTER TABLE hrms_brand_clone.hrms_erp_brand_links
    DROP COLUMN canonical_brand_id;
