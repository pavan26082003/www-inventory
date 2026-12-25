-- HRMS ERP branch identity map.
-- Local/staging only. Additive. MySQL 5.7.44 and 8.0 compatible.
-- Does not change existing branch, employee, attendance, or payroll rows.
--
-- Rollback:
--   DROP TABLE IF EXISTS hrms_erp_branch_links;
-- HRMS branches created from ERP remain in hrms_branches. Deactivate them
-- from Settings → Branches & Locations if the feature is removed. Do not
-- delete branches that employees or history already reference.

SET @hrms_branch_map_schema := DATABASE();

SET @hrms_branch_map_exists := (
    SELECT COUNT(*)
    FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = @hrms_branch_map_schema
      AND TABLE_NAME = 'hrms_erp_branch_links'
);

SET @hrms_branch_map_sql := IF(
    @hrms_branch_map_exists = 0,
    'CREATE TABLE hrms_erp_branch_links (
        erp_brand_id BIGINT UNSIGNED NOT NULL,
        erp_branch_id BIGINT UNSIGNED NOT NULL,
        hrms_brand_id BIGINT UNSIGNED NOT NULL,
        hrms_branch_id BIGINT UNSIGNED NOT NULL,
        status ENUM(''active'',''inactive'') NOT NULL DEFAULT ''active'',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (erp_branch_id),
        UNIQUE KEY uq_hrms_erp_branch_local (hrms_branch_id),
        KEY idx_hrms_erp_branch_hrms_brand (hrms_brand_id, status),
        KEY idx_hrms_erp_branch_erp_brand (erp_brand_id, status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
    'SELECT ''hrms_erp_branch_links already installed'' AS hrms_branch_map_status'
);

PREPARE hrms_branch_map_stmt FROM @hrms_branch_map_sql;
EXECUTE hrms_branch_map_stmt;
DEALLOCATE PREPARE hrms_branch_map_stmt;
