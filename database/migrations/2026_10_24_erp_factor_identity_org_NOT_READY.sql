-- Proposed later stage. This file does not change any table.
-- It exists so the identity and organization drops cannot be applied
-- while Factor integration and the listed consumers are still unresolved.
-- MySQL 5.7 compatible.

DROP PROCEDURE IF EXISTS erp_factor_identity_org_guard;

DELIMITER $$
CREATE PROCEDURE erp_factor_identity_org_guard()
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'factor_identity_and_organization_migration_not_ready';
END$$
DELIMITER ;

CALL erp_factor_identity_org_guard();
DROP PROCEDURE IF EXISTS erp_factor_identity_org_guard;
