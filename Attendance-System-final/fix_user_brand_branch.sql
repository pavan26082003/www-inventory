-- ============================================================
-- USER BRAND / BRANCH + OWNER ROLE MIGRATION
-- Compatible with older MySQL versions.
-- ============================================================

USE attendance_db;

-- Review existing user assignments first.
SELECT
    id,
    employee_code,
    name,
    email,
    brand_id,
    branch_id,
    user_type,
    status
FROM users
ORDER BY id;

-- Every user must have a valid assignment before the columns become mandatory.
-- Change these values per employee when needed before running this migration.
UPDATE users
SET brand_id = 1
WHERE brand_id IS NULL OR brand_id <= 0;

UPDATE users
SET branch_id = 1
WHERE branch_id IS NULL OR branch_id <= 0;

-- The previous FK used ON DELETE SET NULL. That cannot coexist with
-- a NOT NULL branch_id, so replace it with ON DELETE RESTRICT.
ALTER TABLE users
    DROP FOREIGN KEY fk_users_branch;

ALTER TABLE users
    MODIFY brand_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
    MODIFY branch_id BIGINT UNSIGNED NOT NULL DEFAULT 1;

ALTER TABLE users
    ADD CONSTRAINT fk_users_branch
    FOREIGN KEY (branch_id)
    REFERENCES branches(id)
    ON DELETE RESTRICT
    ON UPDATE CASCADE;

-- ------------------------------------------------------------
-- Create an owner account for user management when one does not
-- already exist. The employee code is generated from the current
-- highest EMP number to avoid collisions with existing employees.
-- ------------------------------------------------------------
CREATE TEMPORARY TABLE tmp_owner_code AS
SELECT CONCAT(
    'EMP',
    LPAD(
        COALESCE(MAX(CAST(SUBSTRING(employee_code,4) AS UNSIGNED)),0) + 1,
        3,
        '0'
    ) AS employee_code
FROM users
WHERE employee_code REGEXP '^EMP[0-9]+$';

INSERT INTO users
(employee_code, identity_source, display_name, name, email, brand_id, branch_id, user_type, status, password)
SELECT
    t.employee_code,
    'attendance_system',
    'Attendance Owner',
    'Attendance Owner',
    'owner@attendance.local',
    1,
    1,
    'owner',
    'active',
    'ChangeMe@123'
FROM tmp_owner_code t
WHERE NOT EXISTS (
    SELECT 1 FROM users WHERE email='owner@attendance.local'
);

DROP TEMPORARY TABLE tmp_owner_code;

-- Final verification.
SELECT
    id,
    employee_code,
    name,
    email,
    user_type,
    status,
    brand_id,
    branch_id
FROM users
ORDER BY id;
