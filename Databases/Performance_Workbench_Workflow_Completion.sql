-- Performance Workbench workflow completion (additive and rerunnable)
-- Keeps recommendation, authorized decision and execution as separate states.

SET @schema_name := DATABASE();

SET @sql := IF(
  EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='hrms_performance_recommendations' AND COLUMN_NAME='recommendation_type'),
  "ALTER TABLE hrms_performance_recommendations MODIFY recommendation_type ENUM('increment','promotion','bonus','role_change','esop','training','pip','recognition','no_action','confirm_probation','extend_probation','do_not_confirm','complete_internship','extend_internship','convert_intern','do_not_continue','contract_renewal','extend_contract','convert_permanent','contract_non_renewal','pip_completed','pip_extend','further_action','other') NOT NULL",
  'SELECT 1'
); PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(NOT EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='hrms_performance_recommendations' AND COLUMN_NAME='details_json'),
  'ALTER TABLE hrms_performance_recommendations ADD COLUMN details_json LONGTEXT NULL AFTER recommended_value','SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(NOT EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='hrms_performance_recommendations' AND COLUMN_NAME='effective_date'),
  'ALTER TABLE hrms_performance_recommendations ADD COLUMN effective_date DATE NULL AFTER details_json','SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(NOT EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='hrms_performance_outcomes' AND COLUMN_NAME='approved_details_json'),
  'ALTER TABLE hrms_performance_outcomes ADD COLUMN approved_details_json LONGTEXT NULL AFTER approved_value','SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(NOT EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='hrms_performance_outcomes' AND COLUMN_NAME='effective_date'),
  'ALTER TABLE hrms_performance_outcomes ADD COLUMN effective_date DATE NULL AFTER approved_details_json','SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(NOT EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='hrms_performance_appraisal_verifications' AND COLUMN_NAME='component_adjustments_json'),
  'ALTER TABLE hrms_performance_appraisal_verifications ADD COLUMN component_adjustments_json LONGTEXT NULL AFTER adjusted_final_score','SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
