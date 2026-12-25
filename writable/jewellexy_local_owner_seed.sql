-- ============================================================
-- LOCAL ONLY: Jewellexy Factor user 731 as Inventory owner
-- Brand 184 / JEWELLEXY-F184 — mirrors live access for local test
-- Login (factor_db2): jewellexysrm.acc@gmail.com / Jewellexy@Test1
-- ============================================================

SET NAMES utf8mb4;
SET @FACTOR_USER_ID := 731;
SET @ERP_EMAIL := 'jewellexysrm.acc@gmail.com';
SET @BRAND_ID := 184;
SET @LOCAL_PASSWORD := 'Jewellexy@Test1';

-- ------------------------------------------------------------
-- 1) Rise / Factor login user (factor_db2.users)
-- ------------------------------------------------------------
USE factor_db2;

INSERT INTO users (
  id, first_name, last_name, user_type, user_type_1, is_admin, role_id,
  email, password, status, client_id, job_title, disable_login, deleted, created_at
) VALUES (
  @FACTOR_USER_ID, 'Jewellexy', 'SRM', 'User', 'staff', 0, 0,
  @ERP_EMAIL, @LOCAL_PASSWORD, 'active', 0, 'Inventory Owner', 0, 0, NOW()
)
ON DUPLICATE KEY UPDATE
  email = VALUES(email),
  password = VALUES(password),
  first_name = VALUES(first_name),
  last_name = VALUES(last_name),
  user_type_1 = 'staff',
  status = 'active',
  deleted = 0,
  disable_login = 0;

-- ------------------------------------------------------------
-- 2) ERP identity + Jewellexy brand/branch + owner access
-- ------------------------------------------------------------
USE erp_db;

INSERT INTO erp_users (
  id, external_user_id, identity_source, external_email, display_name,
  first_name, last_name, email, user_type, status, last_synced_at, created_at, updated_at
) VALUES (
  @FACTOR_USER_ID, @FACTOR_USER_ID, 'efactor', @ERP_EMAIL, 'Jewellexy SRM',
  'Jewellexy', 'SRM', @ERP_EMAIL, 'owner', 'active', NOW(), NOW(), NOW()
)
ON DUPLICATE KEY UPDATE
  external_user_id = @FACTOR_USER_ID,
  identity_source = 'efactor',
  external_email = @ERP_EMAIL,
  email = @ERP_EMAIL,
  display_name = 'Jewellexy SRM',
  first_name = 'Jewellexy',
  last_name = 'SRM',
  user_type = 'owner',
  status = 'active',
  updated_at = NOW();

INSERT INTO erp_brands (
  id, brand_name, legal_name, brand_code, email, timezone,
  current_owner_user_id, status, created_by_user_id, updated_by_user_id, created_at, updated_at
) VALUES (
  @BRAND_ID, 'jewellexy', 'Jewellexy', 'JEWELLEXY-F184', @ERP_EMAIL, 'Asia/Kolkata',
  @FACTOR_USER_ID, 'active', @FACTOR_USER_ID, @FACTOR_USER_ID, NOW(), NOW()
)
ON DUPLICATE KEY UPDATE
  brand_name = 'jewellexy',
  brand_code = 'JEWELLEXY-F184',
  email = @ERP_EMAIL,
  current_owner_user_id = @FACTOR_USER_ID,
  status = 'active',
  updated_by_user_id = @FACTOR_USER_ID,
  updated_at = NOW();

-- Head-office branch (reuse if already present for this brand)
SET @BRANCH_ID := (
  SELECT id FROM erp_branches
  WHERE brand_id = @BRAND_ID AND branch_code = 'JEWEL-HO'
  ORDER BY id LIMIT 1
);

INSERT INTO erp_branches (
  brand_id, branch_name, branch_code, email, city, state, country, timezone,
  is_head_office, status, created_by_user_id, updated_by_user_id, created_at, updated_at
)
SELECT
  @BRAND_ID, 'Jewellexy Head Office', 'JEWEL-HO', @ERP_EMAIL,
  'Hyderabad', 'Telangana', 'India', 'Asia/Kolkata',
  1, 'active', @FACTOR_USER_ID, @FACTOR_USER_ID, NOW(), NOW()
WHERE @BRANCH_ID IS NULL;

SET @BRANCH_ID := COALESCE(@BRANCH_ID, (
  SELECT id FROM erp_branches
  WHERE brand_id = @BRAND_ID AND branch_code = 'JEWEL-HO'
  ORDER BY id LIMIT 1
));

INSERT INTO erp_user_brand_access (
  user_id, brand_id, branch_id, access_status, is_default,
  created_by_user_id, updated_by_user_id, created_at, updated_at
) VALUES (
  @FACTOR_USER_ID, @BRAND_ID, @BRANCH_ID, 'active', 1,
  @FACTOR_USER_ID, @FACTOR_USER_ID, NOW(), NOW()
)
ON DUPLICATE KEY UPDATE
  access_status = 'active',
  is_default = 1,
  updated_by_user_id = @FACTOR_USER_ID,
  updated_at = NOW();

INSERT INTO erp_user_module_access (
  user_id, brand_id, branch_id, module_key, access_status, access_level,
  created_by_user_id, updated_by_user_id, created_at, updated_at
) VALUES (
  @FACTOR_USER_ID, @BRAND_ID, @BRANCH_ID, 'inventory', 'active', 'owner',
  @FACTOR_USER_ID, @FACTOR_USER_ID, NOW(), NOW()
)
ON DUPLICATE KEY UPDATE
  access_status = 'active',
  access_level = 'owner',
  updated_by_user_id = @FACTOR_USER_ID,
  updated_at = NOW();

-- Ensure inventory_owner role exists (code maps it to inv_admin)
INSERT INTO erp_roles (
  brand_id, module_key, role_key, role_name, description, is_system, status,
  created_by_user_id, created_at, updated_at
)
SELECT NULL, 'inventory', 'inventory_owner', 'Inventory Owner',
       'Full inventory owner access for brand.', 1, 'active',
       @FACTOR_USER_ID, NOW(), NOW()
WHERE NOT EXISTS (
  SELECT 1 FROM erp_roles WHERE role_key = 'inventory_owner' AND module_key = 'inventory' LIMIT 1
);

SET @ERP_OWNER_ROLE_ID := (SELECT id FROM erp_roles WHERE role_key = 'erp_owner' ORDER BY id LIMIT 1);
SET @INV_OWNER_ROLE_ID := (
  SELECT id FROM erp_roles
  WHERE role_key = 'inventory_owner' AND module_key = 'inventory'
  ORDER BY id LIMIT 1
);

INSERT INTO erp_user_roles (
  user_id, brand_id, branch_id, module_key, role_id, is_primary, status,
  assigned_by_user_id, assigned_at, created_at, updated_at
) VALUES (
  @FACTOR_USER_ID, @BRAND_ID, @BRANCH_ID, NULL, @ERP_OWNER_ROLE_ID, 1, 'active',
  @FACTOR_USER_ID, NOW(), NOW(), NOW()
)
ON DUPLICATE KEY UPDATE
  status = 'active',
  is_primary = 1,
  updated_at = NOW();

INSERT INTO erp_user_roles (
  user_id, brand_id, branch_id, module_key, role_id, is_primary, status,
  assigned_by_user_id, assigned_at, created_at, updated_at
) VALUES (
  @FACTOR_USER_ID, @BRAND_ID, @BRANCH_ID, 'inventory', @INV_OWNER_ROLE_ID, 1, 'active',
  @FACTOR_USER_ID, NOW(), NOW(), NOW()
)
ON DUPLICATE KEY UPDATE
  status = 'active',
  is_primary = 1,
  updated_at = NOW();

-- Quick verify
SELECT 'seed_done' AS step,
       @FACTOR_USER_ID AS factor_user_id,
       @BRAND_ID AS brand_id,
       @BRANCH_ID AS branch_id,
       @ERP_OWNER_ROLE_ID AS erp_owner_role_id,
       @INV_OWNER_ROLE_ID AS inv_owner_role_id;
