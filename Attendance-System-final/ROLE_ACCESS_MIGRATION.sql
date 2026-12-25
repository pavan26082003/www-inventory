-- ============================================================
-- ROLE ACCESS + USER BRAND/BRANCH MIGRATION
-- Compatible with older MySQL versions.
-- ============================================================
USE attendance_db;

-- Ensure every existing user has an assignment before making the
-- fields mandatory. Review the values and change them per user when needed.
UPDATE users SET brand_id = 1 WHERE brand_id IS NULL OR brand_id <= 0;
UPDATE users SET branch_id = 1 WHERE branch_id IS NULL OR branch_id <= 0;

-- Replace the old SET NULL branch FK because branch_id is mandatory.
ALTER TABLE users DROP FOREIGN KEY fk_users_branch;

ALTER TABLE users
    MODIFY brand_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
    MODIFY branch_id BIGINT UNSIGNED NOT NULL DEFAULT 1;

ALTER TABLE users
    ADD CONSTRAINT fk_users_branch
    FOREIGN KEY (branch_id) REFERENCES branches(id)
    ON DELETE RESTRICT
    ON UPDATE CASCADE;

-- Create an owner account if one does not already exist.
-- The temporary table avoids an INSERT/SELECT-from-users collision on older MySQL.
CREATE TEMPORARY TABLE tmp_owner_code AS
SELECT CONCAT(
    'EMP',
    LPAD(COALESCE(MAX(CAST(SUBSTRING(employee_code,4) AS UNSIGNED)),0)+1,3,'0')
) AS employee_code
FROM users
WHERE employee_code REGEXP '^EMP[0-9]+$';

INSERT INTO users
(employee_code, identity_source, display_name, name, email, brand_id, branch_id, user_type, status, password)
SELECT t.employee_code, 'attendance_system', 'Attendance Owner', 'Attendance Owner',
       'owner@attendance.local', 1, 1, 'owner', 'active', 'ChangeMe@123'
FROM tmp_owner_code t
ON DUPLICATE KEY UPDATE id=id;

DROP TEMPORARY TABLE tmp_owner_code;

SELECT id, employee_code, name, email, user_type, status, brand_id, branch_id
FROM users ORDER BY id;
