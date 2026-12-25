-- ============================================================
-- JEWELLEXY ACCESS DIAGNOSTIC + REPAIR HINTS
-- Run on erp_db after the owner patch
-- Factor user id assumed: 731
-- ============================================================

USE erp_db;

SET @FACTOR_USER_ID := 731;
SET @ERP_EMAIL := 'jewellexysrm.acc@gmail.com';

-- A) Which ERP user row does Factor 731 map to?
SELECT 'A_erp_user_by_id' AS check_name, id, external_user_id, identity_source, email, display_name, user_type, status
FROM erp_users
WHERE id = @FACTOR_USER_ID;

SELECT 'A_erp_user_by_external' AS check_name, id, external_user_id, identity_source, email, display_name, user_type, status
FROM erp_users
WHERE identity_source = 'efactor'
  AND external_user_id = @FACTOR_USER_ID;

SELECT 'A_erp_user_by_email' AS check_name, id, external_user_id, identity_source, email, display_name, user_type, status
FROM erp_users
WHERE email = @ERP_EMAIL OR external_email = @ERP_EMAIL;

-- B) Brand / branch created by patch
SELECT 'B_brand' AS check_name, id, brand_name, brand_code, current_owner_user_id, status
FROM erp_brands
WHERE brand_code = 'JEWELLEXY-F184' OR brand_name = 'jewellexy';

SELECT 'B_branch' AS check_name, br.id, br.brand_id, br.branch_name, br.branch_code, br.is_head_office, br.status
FROM erp_branches br
JOIN erp_brands b ON b.id = br.brand_id
WHERE b.brand_code = 'JEWELLEXY-F184';

-- C) Access rows (must match the SAME erp_users.id Inventory will resolve)
SET @ERP_USER_ID := (
    SELECT id FROM erp_users
    WHERE identity_source = 'efactor' AND external_user_id = @FACTOR_USER_ID
    ORDER BY id LIMIT 1
);
SET @ERP_USER_ID := COALESCE(@ERP_USER_ID, (
    SELECT id FROM erp_users WHERE id = @FACTOR_USER_ID LIMIT 1
));

SELECT @FACTOR_USER_ID AS factor_user_id, @ERP_USER_ID AS resolved_erp_user_id;

SELECT 'C_brand_access' AS check_name, user_id, brand_id, branch_id, access_status, is_default
FROM erp_user_brand_access
WHERE user_id IN (@FACTOR_USER_ID, @ERP_USER_ID);

SELECT 'C_module_access' AS check_name, user_id, brand_id, branch_id, module_key, access_status, access_level
FROM erp_user_module_access
WHERE user_id IN (@FACTOR_USER_ID, @ERP_USER_ID)
  AND module_key = 'inventory';

SELECT 'C_roles' AS check_name, ur.user_id, ur.brand_id, ur.branch_id, ur.module_key, r.role_key, ur.is_primary, ur.status
FROM erp_user_roles ur
JOIN erp_roles r ON r.id = ur.role_id
WHERE ur.user_id IN (@FACTOR_USER_ID, @ERP_USER_ID);

-- D) Simulate Inventory context join (must return rows)
SELECT 'D_context_join' AS check_name,
       uba.user_id, uba.brand_id, uba.branch_id AS uba_branch,
       uma.branch_id AS uma_branch, uma.access_level, b.brand_name, br.branch_name
FROM erp_user_brand_access uba
INNER JOIN erp_user_module_access uma
        ON uma.user_id = uba.user_id
       AND uma.brand_id = uba.brand_id
       AND (uma.branch_id <=> uba.branch_id OR uma.branch_id IS NULL OR uba.branch_id IS NULL)
       AND uma.module_key = 'inventory'
       AND uma.access_status = 'active'
INNER JOIN erp_brands b ON b.id = uba.brand_id AND b.status = 'active'
LEFT JOIN erp_branches br ON br.id = COALESCE(uba.branch_id, uma.branch_id) AND br.brand_id = uba.brand_id AND br.status = 'active'
WHERE uba.user_id = @ERP_USER_ID
  AND uba.access_status = 'active';

-- ============================================================
-- REPAIR (only if A shows Factor 731 != erp_users.id that owns access,
-- OR C/D return empty)
-- ============================================================
/*
-- Example repair: ensure Factor 731 is linked and access uses that erp user id

UPDATE erp_users
SET external_user_id = 731,
    identity_source = 'efactor',
    email = 'jewellexysrm.acc@gmail.com',
    external_email = 'jewellexysrm.acc@gmail.com',
    user_type = 'admin',
    status = 'active',
    updated_at = NOW()
WHERE id = @ERP_USER_ID;

-- Ensure inventory_admin/owner role (module_key = inventory), not only erp_owner (NULL module)
INSERT INTO erp_user_roles
(user_id, brand_id, branch_id, module_key, role_id, is_primary, status, assigned_by_user_id, assigned_at, created_at, updated_at)
SELECT @ERP_USER_ID, uma.brand_id, uma.branch_id, 'inventory', r.id, 1, 'active', @ERP_USER_ID, NOW(), NOW(), NOW()
FROM erp_user_module_access uma
JOIN erp_roles r ON r.role_key IN ('inventory_owner', 'inventory_admin') AND r.module_key = 'inventory' AND r.status = 'active'
WHERE uma.user_id = @ERP_USER_ID AND uma.module_key = 'inventory' AND uma.access_status = 'active'
LIMIT 1;
*/
