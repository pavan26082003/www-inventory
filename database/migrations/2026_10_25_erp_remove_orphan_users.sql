-- Local development only. Do not run against production.
-- Removes ERP users that are not Factor users, and their demo grants.
-- Does not modify factor_db2. Does not drop erp_brands or erp_branches.
-- MySQL 5.7 compatible.

DELETE FROM erp_user_module_access
WHERE user_id IN (
    SELECT id FROM (
        SELECT u.id
        FROM erp_users u
        LEFT JOIN factor_db2.users f ON f.id = u.id
        WHERE f.id IS NULL
    ) orphan_users
);

DELETE FROM erp_user_brand_access
WHERE user_id IN (
    SELECT id FROM (
        SELECT u.id
        FROM erp_users u
        LEFT JOIN factor_db2.users f ON f.id = u.id
        WHERE f.id IS NULL
    ) orphan_users
);

DELETE FROM erp_user_roles
WHERE user_id IN (
    SELECT id FROM (
        SELECT u.id
        FROM erp_users u
        LEFT JOIN factor_db2.users f ON f.id = u.id
        WHERE f.id IS NULL
    ) orphan_users
);

DELETE FROM erp_users
WHERE id IN (
    SELECT id FROM (
        SELECT u.id
        FROM erp_users u
        LEFT JOIN factor_db2.users f ON f.id = u.id
        WHERE f.id IS NULL
    ) orphan_users
);
