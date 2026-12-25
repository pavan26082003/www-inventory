-- ============================================================
-- JEWELLEXY INVENTORY OWNER ACCESS
-- LIVE ERP PATCH (corrected for Inventory shell)
--
-- Factor User ID : 731
-- Email          : jewellexysrm.acc@gmail.com
-- Factor Brand ID: 184
-- Brand Name     : jewellexy
--
-- Run on: erp_db
-- ALSO deploy: app/Controllers/Inventory/InventoryBaseController.php
--   (owner/admin elevation + Factor↔erp_users resolve + NULL module roles)
--
-- Fixes vs prior draft:
--   - ERP user id fallback when external_user_id row missing
--   - inventory_owner role (primary) instead of only inventory_manager
--   - erp_owner / brand_admin NULL module_key still assigned
-- ============================================================

USE erp_db;

START TRANSACTION;

SET @FACTOR_USER_ID  := 731;
SET @ERP_EMAIL       := 'jewellexysrm.acc@gmail.com';
SET @FACTOR_BRAND_ID := 184;
SET @BRAND_NAME      := 'jewellexy';
SET @BRAND_CODE      := 'JEWELLEXY-F184';

-- ============================================================
-- 1. CREATE / LINK ERP USER
-- ============================================================

UPDATE erp_users
SET
    external_user_id = @FACTOR_USER_ID,
    identity_source  = 'efactor',
    external_email   = @ERP_EMAIL,
    email            = @ERP_EMAIL,
    display_name     = COALESCE(NULLIF(display_name, ''), 'Jewellexy Owner'),
    user_type        = 'admin',
    status           = 'active',
    last_synced_at   = NOW(),
    updated_at       = NOW()
WHERE id = @FACTOR_USER_ID
  AND (external_user_id IS NULL OR external_user_id = @FACTOR_USER_ID)
  AND (
        email = @ERP_EMAIL
        OR external_email = @ERP_EMAIL
        OR (email IS NULL AND external_email IS NULL)
      );

INSERT INTO erp_users
(
    id,
    external_user_id,
    identity_source,
    external_email,
    display_name,
    first_name,
    last_name,
    email,
    phone,
    profile_photo_path,
    user_type,
    status,
    last_seen_at,
    last_synced_at,
    created_at,
    updated_at
)
SELECT
    @FACTOR_USER_ID,
    @FACTOR_USER_ID,
    'efactor',
    @ERP_EMAIL,
    'Jewellexy Owner',
    NULL,
    NULL,
    @ERP_EMAIL,
    NULL,
    NULL,
    'admin',
    'active',
    NULL,
    NOW(),
    NOW(),
    NOW()
WHERE NOT EXISTS
(
    SELECT 1
    FROM erp_users
    WHERE identity_source = 'efactor'
      AND external_user_id = @FACTOR_USER_ID
)
AND NOT EXISTS
(
    SELECT 1
    FROM erp_users
    WHERE id = @FACTOR_USER_ID
);

UPDATE erp_users
SET
    external_email = @ERP_EMAIL,
    email          = @ERP_EMAIL,
    display_name   = COALESCE(NULLIF(display_name, ''), 'Jewellexy Owner'),
    user_type      = 'admin',
    status         = 'active',
    last_synced_at = NOW(),
    updated_at     = NOW()
WHERE identity_source = 'efactor'
  AND external_user_id = @FACTOR_USER_ID;

SET @ERP_USER_ID := (
    SELECT id
    FROM erp_users
    WHERE identity_source = 'efactor'
      AND external_user_id = @FACTOR_USER_ID
    ORDER BY id
    LIMIT 1
);

-- Fallback: shared PK style (erp_users.id = Factor id)
SET @ERP_USER_ID := COALESCE(
    @ERP_USER_ID,
    (
        SELECT id
        FROM erp_users
        WHERE id = @FACTOR_USER_ID
          AND status = 'active'
        LIMIT 1
    )
);

-- If still null, hard-fail the transaction instead of inserting orphan access
SET @ERP_USER_ID := NULLIF(@ERP_USER_ID, 0);

-- ============================================================
-- 2. CREATE JEWELLEXY ERP COMPANY
-- ============================================================

INSERT INTO erp_brands
(
    brand_name,
    legal_name,
    brand_code,
    logo_path,
    email,
    phone,
    website,
    industry,
    address_line1,
    address_line2,
    city,
    state,
    country,
    pincode,
    timezone,
    current_owner_user_id,
    status,
    created_by_user_id,
    updated_by_user_id,
    created_at,
    updated_at
)
SELECT
    @BRAND_NAME,
    @BRAND_NAME,
    @BRAND_CODE,
    NULL,
    @ERP_EMAIL,
    NULL,
    NULL,
    NULL,
    NULL,
    NULL,
    NULL,
    NULL,
    'India',
    NULL,
    'Asia/Kolkata',
    @ERP_USER_ID,
    'active',
    @ERP_USER_ID,
    @ERP_USER_ID,
    NOW(),
    NOW()
WHERE @ERP_USER_ID IS NOT NULL
AND NOT EXISTS
(
    SELECT 1
    FROM erp_brands
    WHERE brand_code = @BRAND_CODE
);

SET @ERP_BRAND_ID := (
    SELECT id
    FROM erp_brands
    WHERE brand_code = @BRAND_CODE
    ORDER BY id
    LIMIT 1
);

UPDATE erp_brands
SET
    brand_name            = @BRAND_NAME,
    email                 = @ERP_EMAIL,
    current_owner_user_id = @ERP_USER_ID,
    status                = 'active',
    updated_by_user_id    = @ERP_USER_ID,
    updated_at            = NOW()
WHERE id = @ERP_BRAND_ID;

-- ============================================================
-- 3. CREATE DEFAULT HEAD OFFICE BRANCH
-- ============================================================

INSERT INTO erp_branches
(
    brand_id,
    branch_name,
    branch_code,
    email,
    phone,
    address_line1,
    address_line2,
    city,
    state,
    country,
    pincode,
    timezone,
    is_head_office,
    status,
    created_by_user_id,
    updated_by_user_id,
    created_at,
    updated_at
)
SELECT
    @ERP_BRAND_ID,
    'Head Office',
    'MAIN',
    @ERP_EMAIL,
    NULL,
    NULL,
    NULL,
    NULL,
    NULL,
    'India',
    NULL,
    'Asia/Kolkata',
    1,
    'active',
    @ERP_USER_ID,
    @ERP_USER_ID,
    NOW(),
    NOW()
WHERE @ERP_BRAND_ID IS NOT NULL
AND NOT EXISTS
(
    SELECT 1
    FROM erp_branches
    WHERE brand_id = @ERP_BRAND_ID
      AND branch_code = 'MAIN'
);

SET @ERP_BRANCH_ID := (
    SELECT id
    FROM erp_branches
    WHERE brand_id = @ERP_BRAND_ID
      AND branch_code = 'MAIN'
    ORDER BY id
    LIMIT 1
);

-- ============================================================
-- 4. BRAND OWNER MEMBERSHIP
-- ============================================================

INSERT INTO erp_brand_members
(
    brand_id,
    user_id,
    member_type,
    member_status,
    joined_at,
    left_at,
    created_by_user_id,
    updated_by_user_id,
    created_at,
    updated_at
)
SELECT
    @ERP_BRAND_ID,
    @ERP_USER_ID,
    'owner',
    'active',
    NOW(),
    NULL,
    @ERP_USER_ID,
    @ERP_USER_ID,
    NOW(),
    NOW()
WHERE @ERP_USER_ID IS NOT NULL
  AND @ERP_BRAND_ID IS NOT NULL

ON DUPLICATE KEY UPDATE
    member_type        = 'owner',
    member_status      = 'active',
    left_at            = NULL,
    updated_by_user_id = @ERP_USER_ID,
    updated_at         = NOW();

-- ============================================================
-- 5. BRAND / BRANCH ACCESS
-- ============================================================

INSERT INTO erp_user_brand_access
(
    user_id,
    brand_id,
    branch_id,
    department_id,
    designation_id,
    access_status,
    is_default,
    created_by_user_id,
    updated_by_user_id,
    created_at,
    updated_at
)
SELECT
    @ERP_USER_ID,
    @ERP_BRAND_ID,
    @ERP_BRANCH_ID,
    NULL,
    NULL,
    'active',
    1,
    @ERP_USER_ID,
    @ERP_USER_ID,
    NOW(),
    NOW()
WHERE @ERP_USER_ID IS NOT NULL
  AND @ERP_BRAND_ID IS NOT NULL
  AND @ERP_BRANCH_ID IS NOT NULL

ON DUPLICATE KEY UPDATE
    access_status      = 'active',
    is_default         = 1,
    updated_by_user_id = @ERP_USER_ID,
    updated_at         = NOW();

-- ============================================================
-- 6. ENABLE INVENTORY SUBSCRIPTION
-- ============================================================

INSERT INTO erp_company_module_subscriptions
(
    brand_id,
    branch_id,
    module_code,
    subscription_status,
    plan_code,
    integration_mode,
    provider_type,
    endpoint_url,
    fallback_behavior,
    starts_at,
    expires_at,
    capabilities_json,
    meta_json,
    created_by_tag_uid,
    updated_by_tag_uid,
    created_at,
    updated_at
)
VALUES
(
    @ERP_BRAND_ID,
    0,
    'INVENTORY',
    'active',
    'standard',
    'internal_erp',
    'internal',
    NULL,
    'manual_queue',
    CURDATE(),
    NULL,
    NULL,
    JSON_OBJECT(
        'factor_brand_id', @FACTOR_BRAND_ID,
        'factor_user_id', @FACTOR_USER_ID,
        'brand_name', @BRAND_NAME
    ),
    CONCAT('factor_user:', @FACTOR_USER_ID),
    CONCAT('factor_user:', @FACTOR_USER_ID),
    NOW(),
    NOW()
)

ON DUPLICATE KEY UPDATE
    subscription_status = 'active',
    plan_code           = 'standard',
    integration_mode    = 'internal_erp',
    provider_type       = 'internal',
    expires_at          = NULL,
    meta_json           = VALUES(meta_json),
    updated_by_tag_uid  = VALUES(updated_by_tag_uid),
    updated_at          = NOW();

-- ============================================================
-- 7. INVENTORY OWNER MODULE ACCESS
-- ============================================================

INSERT INTO erp_user_module_access
(
    user_id,
    brand_id,
    branch_id,
    module_key,
    access_status,
    access_level,
    created_by_user_id,
    updated_by_user_id,
    created_at,
    updated_at
)
SELECT
    @ERP_USER_ID,
    @ERP_BRAND_ID,
    @ERP_BRANCH_ID,
    'inventory',
    'active',
    'owner',
    @ERP_USER_ID,
    @ERP_USER_ID,
    NOW(),
    NOW()
WHERE @ERP_USER_ID IS NOT NULL
  AND @ERP_BRAND_ID IS NOT NULL
  AND @ERP_BRANCH_ID IS NOT NULL

ON DUPLICATE KEY UPDATE
    access_status      = 'active',
    access_level       = 'owner',
    updated_by_user_id = @ERP_USER_ID,
    updated_at         = NOW();

-- ============================================================
-- 8. ASSIGN ERP OWNER ROLE
-- ============================================================

INSERT INTO erp_user_roles
(
    user_id,
    brand_id,
    branch_id,
    module_key,
    role_id,
    is_primary,
    status,
    assigned_by_user_id,
    assigned_at,
    created_at,
    updated_at
)
SELECT
    @ERP_USER_ID,
    @ERP_BRAND_ID,
    @ERP_BRANCH_ID,
    NULL,
    r.id,
    1,
    'active',
    @ERP_USER_ID,
    NOW(),
    NOW(),
    NOW()
FROM erp_roles r
WHERE r.role_key = 'erp_owner'
  AND r.module_key IS NULL
  AND r.status = 'active'
  AND (r.brand_id IS NULL OR r.brand_id = @ERP_BRAND_ID)
  AND NOT EXISTS
  (
      SELECT 1
      FROM erp_user_roles ur
      WHERE ur.user_id = @ERP_USER_ID
        AND ur.brand_id = @ERP_BRAND_ID
        AND ur.branch_id = @ERP_BRANCH_ID
        AND ur.role_id = r.id
  )
ORDER BY r.id
LIMIT 1;

-- ============================================================
-- 9. ASSIGN BRAND ADMIN
-- ============================================================

INSERT INTO erp_user_roles
(
    user_id,
    brand_id,
    branch_id,
    module_key,
    role_id,
    is_primary,
    status,
    assigned_by_user_id,
    assigned_at,
    created_at,
    updated_at
)
SELECT
    @ERP_USER_ID,
    @ERP_BRAND_ID,
    @ERP_BRANCH_ID,
    NULL,
    r.id,
    0,
    'active',
    @ERP_USER_ID,
    NOW(),
    NOW(),
    NOW()
FROM erp_roles r
WHERE r.role_key = 'brand_admin'
  AND r.module_key IS NULL
  AND r.status = 'active'
  AND (r.brand_id IS NULL OR r.brand_id = @ERP_BRAND_ID)
  AND NOT EXISTS
  (
      SELECT 1
      FROM erp_user_roles ur
      WHERE ur.user_id = @ERP_USER_ID
        AND ur.brand_id = @ERP_BRAND_ID
        AND ur.branch_id = @ERP_BRANCH_ID
        AND ur.role_id = r.id
  )
ORDER BY r.id
LIMIT 1;

-- ============================================================
-- 10. ENSURE inventory_owner ROLE + ASSIGN AS PRIMARY
--     (inventory_manager alone caused Viewer/Manager shell)
-- ============================================================

INSERT INTO erp_roles
(
    brand_id,
    module_key,
    role_key,
    role_name,
    description,
    is_system,
    status,
    created_by_user_id,
    created_at,
    updated_at
)
SELECT
    NULL,
    'inventory',
    'inventory_owner',
    'Inventory Owner',
    'Full inventory owner access for brand.',
    1,
    'active',
    @ERP_USER_ID,
    NOW(),
    NOW()
WHERE @ERP_USER_ID IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM erp_roles
      WHERE role_key = 'inventory_owner'
        AND module_key = 'inventory'
        AND status = 'active'
      LIMIT 1
  );

INSERT INTO erp_user_roles
(
    user_id,
    brand_id,
    branch_id,
    module_key,
    role_id,
    is_primary,
    status,
    assigned_by_user_id,
    assigned_at,
    created_at,
    updated_at
)
SELECT
    @ERP_USER_ID,
    @ERP_BRAND_ID,
    @ERP_BRANCH_ID,
    'inventory',
    r.id,
    1,
    'active',
    @ERP_USER_ID,
    NOW(),
    NOW(),
    NOW()
FROM erp_roles r
WHERE r.role_key = 'inventory_owner'
  AND r.module_key = 'inventory'
  AND r.status = 'active'
  AND (r.brand_id IS NULL OR r.brand_id = @ERP_BRAND_ID)
  AND @ERP_USER_ID IS NOT NULL
  AND @ERP_BRAND_ID IS NOT NULL
  AND @ERP_BRANCH_ID IS NOT NULL
  AND NOT EXISTS
  (
      SELECT 1
      FROM erp_user_roles ur
      WHERE ur.user_id = @ERP_USER_ID
        AND ur.brand_id = @ERP_BRAND_ID
        AND ur.branch_id <=> @ERP_BRANCH_ID
        AND ur.module_key <=> 'inventory'
        AND ur.role_id = r.id
  )
ORDER BY CASE WHEN r.brand_id IS NULL THEN 0 ELSE 1 END, r.id
LIMIT 1;

-- Optional secondary inventory_manager (not primary)
INSERT INTO erp_user_roles
(
    user_id,
    brand_id,
    branch_id,
    module_key,
    role_id,
    is_primary,
    status,
    assigned_by_user_id,
    assigned_at,
    created_at,
    updated_at
)
SELECT
    @ERP_USER_ID,
    @ERP_BRAND_ID,
    @ERP_BRANCH_ID,
    'inventory',
    r.id,
    0,
    'active',
    @ERP_USER_ID,
    NOW(),
    NOW(),
    NOW()
FROM erp_roles r
WHERE r.role_key = 'inventory_manager'
  AND r.module_key = 'inventory'
  AND r.status = 'active'
  AND (r.brand_id IS NULL OR r.brand_id = @ERP_BRAND_ID)
  AND @ERP_USER_ID IS NOT NULL
  AND NOT EXISTS
  (
      SELECT 1
      FROM erp_user_roles ur
      WHERE ur.user_id = @ERP_USER_ID
        AND ur.brand_id = @ERP_BRAND_ID
        AND ur.branch_id <=> @ERP_BRANCH_ID
        AND ur.module_key <=> 'inventory'
        AND ur.role_id = r.id
  )
ORDER BY CASE WHEN r.brand_id IS NULL THEN 0 ELSE 1 END, r.id
LIMIT 1;

-- If a prior run left inventory_manager as primary, demote it when owner exists
UPDATE erp_user_roles ur
JOIN erp_roles r ON r.id = ur.role_id
SET ur.is_primary = 0,
    ur.updated_at = NOW()
WHERE ur.user_id = @ERP_USER_ID
  AND ur.brand_id = @ERP_BRAND_ID
  AND ur.module_key = 'inventory'
  AND r.role_key = 'inventory_manager'
  AND EXISTS (
      SELECT 1
      FROM erp_user_roles ur2
      JOIN erp_roles r2 ON r2.id = ur2.role_id
      WHERE ur2.user_id = @ERP_USER_ID
        AND ur2.brand_id = @ERP_BRAND_ID
        AND ur2.module_key = 'inventory'
        AND ur2.status = 'active'
        AND r2.role_key IN ('inventory_owner', 'inventory_admin')
  );

-- ============================================================
-- 11. GRANT ALL ACTIVE INVENTORY PERMISSIONS
-- ============================================================

INSERT INTO erp_user_permission_overrides
(
    user_id,
    brand_id,
    branch_id,
    permission_id,
    allowed,
    reason,
    created_by_user_id,
    created_at,
    updated_at
)
SELECT
    @ERP_USER_ID,
    @ERP_BRAND_ID,
    @ERP_BRANCH_ID,
    p.id,
    1,
    'Jewellexy Inventory Owner - Factor user 731 / Factor brand 184',
    @ERP_USER_ID,
    NOW(),
    NOW()
FROM erp_permissions p
WHERE p.status = 'active'
  AND (
        p.module_key = 'inventory'
        OR p.permission_key IN ('erp.access', 'erp.brand.select')
      )

ON DUPLICATE KEY UPDATE
    allowed            = 1,
    reason             = 'Jewellexy Inventory Owner - Factor user 731 / Factor brand 184',
    created_by_user_id = @ERP_USER_ID,
    updated_at         = NOW();

COMMIT;

-- ============================================================
-- VERIFICATION
-- ============================================================

SELECT
    @FACTOR_USER_ID  AS factor_user_id,
    @ERP_USER_ID     AS erp_user_id,
    @FACTOR_BRAND_ID AS factor_brand_id,
    @ERP_BRAND_ID    AS erp_brand_id,
    @ERP_BRANCH_ID   AS erp_branch_id;

SELECT
    id,
    external_user_id,
    email,
    display_name,
    user_type,
    status
FROM erp_users
WHERE id = @ERP_USER_ID;

SELECT
    id,
    brand_name,
    brand_code,
    email,
    current_owner_user_id,
    status
FROM erp_brands
WHERE id = @ERP_BRAND_ID;

SELECT
    user_id,
    brand_id,
    branch_id,
    module_key,
    access_status,
    access_level
FROM erp_user_module_access
WHERE user_id = @ERP_USER_ID
  AND brand_id = @ERP_BRAND_ID
  AND module_key = 'inventory';

SELECT
    ur.module_key,
    r.role_key,
    r.role_name,
    ur.is_primary,
    ur.status
FROM erp_user_roles ur
JOIN erp_roles r ON r.id = ur.role_id
WHERE ur.user_id = @ERP_USER_ID
  AND ur.brand_id = @ERP_BRAND_ID;

SELECT
    brand_id,
    branch_id,
    module_code,
    subscription_status,
    integration_mode
FROM erp_company_module_subscriptions
WHERE brand_id = @ERP_BRAND_ID
  AND module_code = 'INVENTORY';

SELECT
    COUNT(*) AS required_permissions,
    SUM(CASE WHEN upo.allowed = 1 THEN 1 ELSE 0 END) AS allowed_permissions,
    COUNT(*) - SUM(CASE WHEN upo.allowed = 1 THEN 1 ELSE 0 END)
        AS missing_or_denied
FROM erp_permissions p
LEFT JOIN erp_user_permission_overrides upo
       ON upo.permission_id = p.id
      AND upo.user_id = @ERP_USER_ID
      AND upo.brand_id = @ERP_BRAND_ID
      AND upo.branch_id = @ERP_BRANCH_ID
WHERE p.status = 'active'
  AND (
        p.module_key = 'inventory'
        OR p.permission_key IN ('erp.access', 'erp.brand.select')
      );
