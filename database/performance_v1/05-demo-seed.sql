-- OPTIONAL Performance V1 demo seed. Review and set these variables before running.
-- This script never creates Employee Master people and never updates existing employee records.
USE `hrms_db`;
SET @brand_id := 0;
SET @actor_user_id := 0;
SET @regular_strong_employee_id := 0;
SET @regular_attention_employee_id := 0;
SET @probation_employee_id := 0;
SET @intern_employee_id := 0;
SET @pip_employee_id := 0;

-- Guard: keep all variables at 0 unless a DBA intentionally configures valid, same-brand employee IDs.
INSERT INTO `hrms_performance_periods`
 (`brand_id`,`name`,`description`,`period_type`,`weighting_mode`,`start_date`,`end_date`,`status`,`created_by_user_id`,`updated_by_user_id`,`created_at`,`updated_at`)
SELECT @brand_id,'PERFV1-DEMO FY 2026','Optional Performance V1 demo period','annual','equal','2026-01-01','2026-12-31','active',@actor_user_id,@actor_user_id,NOW(),NOW()
WHERE @brand_id>0 AND @actor_user_id>0
 AND EXISTS(SELECT 1 FROM `hrms_users` WHERE id=@actor_user_id AND brand_id=@brand_id)
 AND NOT EXISTS(SELECT 1 FROM `hrms_performance_periods` WHERE brand_id=@brand_id AND name='PERFV1-DEMO FY 2026');

SET @period_id := (SELECT id FROM `hrms_performance_periods` WHERE brand_id=@brand_id AND name='PERFV1-DEMO FY 2026' LIMIT 1);

-- Add one generic objective per configured persona. Re-running is idempotent by title/period/employee checks.
INSERT INTO `hrms_performance_objectives`
 (`brand_id`,`performance_period_id`,`employee_id`,`manager_id`,`title`,`description`,`start_date`,`due_date`,`weight`,`employee_progress`,`manager_verified_progress`,`status`,`manager_verification_status`,`last_progress_at`,`last_verified_at`,`created_by_user_id`,`updated_by_user_id`,`created_at`,`updated_at`)
SELECT @brand_id,@period_id,v.employee_id,NULL,v.title,v.description,'2026-01-01','2026-12-15',NULL,v.progress,v.verified_progress,
 CASE WHEN v.progress=100 THEN 'completed' WHEN v.progress=0 THEN 'not_started' ELSE 'in_progress' END,
 CASE WHEN v.verified_progress IS NULL THEN 'pending' WHEN v.verified_progress=v.progress THEN 'verified' ELSE 'adjusted' END,
 NOW(),CASE WHEN v.verified_progress IS NULL THEN NULL ELSE NOW() END,@actor_user_id,@actor_user_id,NOW(),NOW()
FROM (
 SELECT @regular_strong_employee_id employee_id,'Deliver annual role objectives' title,'Strong regular employee demo objective' description,95.00 progress,92.00 verified_progress UNION ALL
 SELECT @regular_attention_employee_id,'Recover delayed deliverables','Needs-attention regular employee demo objective',45.00,NULL UNION ALL
 SELECT @probation_employee_id,'Complete probation objectives','Probation employee demo objective',82.00,80.00 UNION ALL
 SELECT @intern_employee_id,'Complete internship deliverables','Intern employee demo objective',88.00,85.00 UNION ALL
 SELECT @pip_employee_id,'Meet PIP improvement milestones','PIP employee demo objective',40.00,38.00
) v
WHERE @brand_id>0 AND @actor_user_id>0 AND @period_id>0 AND v.employee_id>0
 AND EXISTS(SELECT 1 FROM `hrms_users` u WHERE u.id=v.employee_id AND u.brand_id=@brand_id AND u.status='active')
 AND NOT EXISTS(SELECT 1 FROM `hrms_performance_objectives` o WHERE o.brand_id=@brand_id AND o.performance_period_id=@period_id AND o.employee_id=v.employee_id AND o.title=v.title);

SELECT 'Optional seed complete. Rows are inserted only when all configured IDs are valid.' AS result;
