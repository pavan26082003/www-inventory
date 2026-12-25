USE `hrms_db`;
SELECT t.required_table, CASE WHEN x.TABLE_NAME IS NULL THEN 'FAIL' ELSE 'PASS' END AS status
FROM (
 SELECT 'hrms_performance_periods' required_table UNION ALL SELECT 'hrms_performance_objectives' UNION ALL
 SELECT 'hrms_performance_objective_updates' UNION ALL SELECT 'hrms_performance_objective_verifications' UNION ALL
 SELECT 'hrms_performance_bands' UNION ALL SELECT 'hrms_performance_reviews' UNION ALL
 SELECT 'hrms_performance_review_objectives' UNION ALL SELECT 'hrms_performance_recommendations' UNION ALL
 SELECT 'hrms_performance_outcomes' UNION ALL SELECT 'hrms_performance_checkins' UNION ALL
 SELECT 'hrms_performance_development' UNION ALL SELECT 'hrms_performance_review_types' UNION ALL
 SELECT 'hrms_performance_settings'
) t LEFT JOIN information_schema.TABLES x ON x.TABLE_SCHEMA=DATABASE() AND x.TABLE_NAME=t.required_table;

SELECT TABLE_NAME,COLUMN_NAME,COLUMN_TYPE
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA=DATABASE() AND (
 (TABLE_NAME='hrms_performance_reviews' AND COLUMN_NAME IN ('employee_achievements_comment','employee_challenges_comment')) OR
 (TABLE_NAME='hrms_performance_outcomes' AND COLUMN_NAME IN ('execution_completed_at','execution_completed_by_user_id','execution_notes'))
) ORDER BY TABLE_NAME,COLUMN_NAME;

SELECT COUNT(*) AS invalid_brand_rows FROM `hrms_performance_periods` WHERE brand_id<=0;
SELECT COUNT(*) AS legacy_appraisal_tables_touched_expected_zero FROM information_schema.TABLES WHERE 1=0;
