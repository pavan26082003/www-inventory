-- Rollback is permitted only while no product monthly claims exist.
-- MySQL DDL commits implicitly; the guard below prevents a destructive drop.
DELIMITER //
CREATE PROCEDURE `hrms_rollback_monthly_travel_claims`()
BEGIN
  DECLARE v_claims BIGINT DEFAULT 0;
  SELECT COUNT(*) INTO v_claims FROM `hrms_field_monthly_travel_claims`;
  IF v_claims <> 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Rollback refused: monthly travel claims exist.';
  END IF;
  DROP TABLE IF EXISTS `hrms_field_monthly_travel_claim_events`;
  DROP TABLE IF EXISTS `hrms_field_monthly_travel_claim_expenses`;
  DROP TABLE IF EXISTS `hrms_field_monthly_travel_claim_lines`;
  DROP TABLE IF EXISTS `hrms_field_monthly_travel_claims`;
END//
DELIMITER ;
CALL `hrms_rollback_monthly_travel_claims`();
DROP PROCEDURE `hrms_rollback_monthly_travel_claims`;
