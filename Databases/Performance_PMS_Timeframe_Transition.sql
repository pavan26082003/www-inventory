-- PMS timeframe transition (additive, rerunnable, legacy-safe)
-- New KRAs are ongoing and need no Performance Period. Appraisal frameworks own
-- their evaluation and review dates. Existing period-linked rows stay readable.

SET @schema_name := DATABASE();

SET @sql := IF(
  EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='hrms_performance_objectives' AND COLUMN_NAME='performance_period_id' AND IS_NULLABLE='NO'),
  'ALTER TABLE hrms_performance_objectives MODIFY performance_period_id BIGINT UNSIGNED NULL',
  'SELECT 1'
); PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  NOT EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='hrms_performance_objectives' AND COLUMN_NAME='completed_at'),
  'ALTER TABLE hrms_performance_objectives ADD COLUMN completed_at DATETIME NULL AFTER last_verified_at',
  'SELECT 1'
); PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='hrms_performance_reviews' AND COLUMN_NAME='performance_period_id' AND IS_NULLABLE='NO'),
  'ALTER TABLE hrms_performance_reviews MODIFY performance_period_id BIGINT UNSIGNED NULL',
  'SELECT 1'
); PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(NOT EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='hrms_performance_frameworks' AND COLUMN_NAME='evaluation_from'),
  'ALTER TABLE hrms_performance_frameworks ADD COLUMN evaluation_from DATE NULL AFTER annual_period_count','SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql := IF(NOT EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='hrms_performance_frameworks' AND COLUMN_NAME='evaluation_to'),
  'ALTER TABLE hrms_performance_frameworks ADD COLUMN evaluation_to DATE NULL AFTER evaluation_from','SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql := IF(NOT EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='hrms_performance_frameworks' AND COLUMN_NAME='review_start'),
  'ALTER TABLE hrms_performance_frameworks ADD COLUMN review_start DATE NULL AFTER evaluation_to','SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql := IF(NOT EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='hrms_performance_frameworks' AND COLUMN_NAME='review_deadline'),
  'ALTER TABLE hrms_performance_frameworks ADD COLUMN review_deadline DATE NULL AFTER review_start','SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql := IF(NOT EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='hrms_performance_frameworks' AND COLUMN_NAME='kra_weighting_mode'),
  "ALTER TABLE hrms_performance_frameworks ADD COLUMN kra_weighting_mode ENUM('equal','weighted') NOT NULL DEFAULT 'equal' AFTER review_deadline",'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(NOT EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='hrms_performance_reviews' AND COLUMN_NAME='evaluation_from_snapshot'),
  'ALTER TABLE hrms_performance_reviews ADD COLUMN evaluation_from_snapshot DATE NULL AFTER framework_id','SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql := IF(NOT EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='hrms_performance_reviews' AND COLUMN_NAME='evaluation_to_snapshot'),
  'ALTER TABLE hrms_performance_reviews ADD COLUMN evaluation_to_snapshot DATE NULL AFTER evaluation_from_snapshot','SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql := IF(NOT EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='hrms_performance_reviews' AND COLUMN_NAME='review_start_snapshot'),
  'ALTER TABLE hrms_performance_reviews ADD COLUMN review_start_snapshot DATE NULL AFTER evaluation_to_snapshot','SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql := IF(NOT EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='hrms_performance_reviews' AND COLUMN_NAME='review_deadline_snapshot'),
  'ALTER TABLE hrms_performance_reviews ADD COLUMN review_deadline_snapshot DATE NULL AFTER review_start_snapshot','SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE hrms_performance_objectives
SET completed_at=COALESCE(last_verified_at,updated_at,created_at)
WHERE status='completed' AND completed_at IS NULL;

UPDATE hrms_performance_frameworks f
LEFT JOIN hrms_performance_periods p
  ON p.brand_id=f.brand_id AND p.status='active'
SET f.evaluation_from=COALESCE(f.evaluation_from,p.start_date),
    f.evaluation_to=COALESCE(f.evaluation_to,p.end_date),
    f.review_start=COALESCE(f.review_start,p.end_date),
    f.review_deadline=COALESCE(f.review_deadline,DATE_ADD(p.end_date,INTERVAL 30 DAY))
WHERE f.purpose='appraisal' AND (f.evaluation_from IS NULL OR f.evaluation_to IS NULL);

UPDATE hrms_performance_reviews r
LEFT JOIN hrms_performance_frameworks f ON f.id=r.framework_id AND f.brand_id=r.brand_id
LEFT JOIN hrms_performance_periods p ON p.id=r.performance_period_id AND p.brand_id=r.brand_id
SET r.evaluation_from_snapshot=COALESCE(r.evaluation_from_snapshot,f.evaluation_from,p.start_date),
    r.evaluation_to_snapshot=COALESCE(r.evaluation_to_snapshot,f.evaluation_to,p.end_date),
    r.review_start_snapshot=COALESCE(r.review_start_snapshot,f.review_start,p.end_date),
    r.review_deadline_snapshot=COALESCE(r.review_deadline_snapshot,f.review_deadline,r.due_date)
WHERE r.review_type='annual';
