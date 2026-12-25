-- Canonical brand identity migration.
-- NOT APPLIED to factor_brand_clone, erp_brand_clone, or hrms_db.
-- Run only against disposable clones after the dependency review.
--
-- brands.id stays the private numeric surrogate.
-- brands.brand_id is the canonical application Brand ID.
-- This script does not rekey hrms_brands.id. That id is the parent of
-- attendance, payroll, and employee foreign keys. Replacing it is a
-- separate migration and is blocked in this phase.
-- Inventory brand_id columns are out of scope.

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

-- 1. Fill only empty Factor business codes. Do not replace a code that exists.
UPDATE factor_brand_clone.brands AS target
LEFT JOIN factor_brand_clone.brands AS existing
    ON existing.brand_id = (CONVERT(CONCAT('BR-', LPAD(target.id, 6, '0')) USING utf8mb4) COLLATE utf8mb4_unicode_ci)
   AND existing.id <> target.id
SET target.brand_id = (CONVERT(CONCAT('BR-', LPAD(target.id, 6, '0')) USING utf8mb4) COLLATE utf8mb4_unicode_ci)
WHERE (target.brand_id IS NULL OR target.brand_id = '')
  AND existing.id IS NULL;

-- 2. Point Factor organization rows that store the numeric surrogate
--    at the canonical code. Branch primary keys are not changed.
--    Run only when every referenced brand has a nonempty unique code.
UPDATE factor_brand_clone.branches AS child
INNER JOIN factor_brand_clone.brands AS brand
    ON child.brand_id REGEXP '^[0-9]+$'
   AND brand.id = CAST(child.brand_id AS UNSIGNED)
SET child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci)
WHERE brand.brand_id IS NOT NULL
  AND brand.brand_id <> '';

UPDATE factor_brand_clone.access AS child
INNER JOIN factor_brand_clone.brands AS brand
    ON child.brand_id REGEXP '^[0-9]+$'
   AND brand.id = CAST(child.brand_id AS UNSIGNED)
SET child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci)
WHERE brand.brand_id IS NOT NULL
  AND brand.brand_id <> '';

UPDATE factor_brand_clone.subscriptions AS child
INNER JOIN factor_brand_clone.brands AS brand
    ON child.brand_id REGEXP '^[0-9]+$'
   AND brand.id = CAST(child.brand_id AS UNSIGNED)
SET child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci)
WHERE brand.brand_id IS NOT NULL
  AND brand.brand_id <> '';

UPDATE factor_brand_clone.brand_owner_history AS child
INNER JOIN factor_brand_clone.brands AS brand
    ON child.brand_id REGEXP '^[0-9]+$'
   AND brand.id = CAST(child.brand_id AS UNSIGNED)
SET child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci)
WHERE brand.brand_id IS NOT NULL
  AND brand.brand_id <> '';

-- 3. ERP organization grants. Widen the column, then replace the
--    surrogate with the verified code. Do not invent grants.
ALTER TABLE erp_brand_clone.erp_user_brand_access
    MODIFY brand_id VARCHAR(80) NOT NULL;
ALTER TABLE erp_brand_clone.erp_user_module_access
    MODIFY brand_id VARCHAR(80) NOT NULL;
ALTER TABLE erp_brand_clone.erp_user_roles
    MODIFY brand_id VARCHAR(80) NOT NULL;
ALTER TABLE erp_brand_clone.erp_user_permission_overrides
    MODIFY brand_id VARCHAR(80) NOT NULL;
ALTER TABLE erp_brand_clone.erp_company_module_subscriptions
    MODIFY brand_id VARCHAR(80) NOT NULL;

UPDATE erp_brand_clone.erp_user_brand_access AS child
INNER JOIN factor_brand_clone.brands AS brand
    ON child.brand_id REGEXP '^[0-9]+$'
   AND brand.id = CAST(child.brand_id AS UNSIGNED)
SET child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci);

UPDATE erp_brand_clone.erp_user_module_access AS child
INNER JOIN factor_brand_clone.brands AS brand
    ON child.brand_id REGEXP '^[0-9]+$'
   AND brand.id = CAST(child.brand_id AS UNSIGNED)
SET child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci);

UPDATE erp_brand_clone.erp_user_roles AS child
INNER JOIN factor_brand_clone.brands AS brand
    ON child.brand_id REGEXP '^[0-9]+$'
   AND brand.id = CAST(child.brand_id AS UNSIGNED)
SET child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci);

UPDATE erp_brand_clone.erp_user_permission_overrides AS child
INNER JOIN factor_brand_clone.brands AS brand
    ON child.brand_id REGEXP '^[0-9]+$'
   AND brand.id = CAST(child.brand_id AS UNSIGNED)
SET child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci);

UPDATE erp_brand_clone.erp_company_module_subscriptions AS child
INNER JOIN factor_brand_clone.brands AS brand
    ON child.brand_id REGEXP '^[0-9]+$'
   AND brand.id = CAST(child.brand_id AS UNSIGNED)
SET child.brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci);

ALTER TABLE hrms_brand_clone.hrms_erp_brand_links
    ADD COLUMN canonical_brand_id VARCHAR(80) NULL AFTER erp_brand_id;

UPDATE hrms_brand_clone.hrms_erp_brand_links AS link
INNER JOIN factor_brand_clone.brands AS brand
    ON brand.id = link.erp_brand_id
SET link.canonical_brand_id = (CONVERT(brand.brand_id USING utf8mb4) COLLATE utf8mb4_unicode_ci)
WHERE brand.brand_id IS NOT NULL
  AND brand.brand_id <> '';
