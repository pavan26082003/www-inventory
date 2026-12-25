-- Branch-scoped HRMS permission overrides.
-- Legacy rows keep factor_branch_id NULL and remain company-wide.
-- New rows are unique per Factor branch.
-- MySQL 5.7 compatible. Do not run this script twice.
-- Do not rerun 2026_10_26_hrms_factor_organization.sql.
-- Do not rerun 2026_10_26_hrms_remove_unverified_company_9.sql.

ALTER TABLE hrms_user_permission_overrides
    ADD COLUMN factor_branch_id VARCHAR(60) NULL AFTER user_id;

ALTER TABLE hrms_user_permission_overrides
    DROP INDEX uq_hrms_user_permission_override,
    ADD UNIQUE KEY uq_hrms_user_permission_override_branch (brand_id, user_id, permission_id, factor_branch_id),
    ADD KEY idx_hrms_user_permission_override_branch (factor_branch_id);
