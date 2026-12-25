-- HRMS performance rules (Work Hive + Appraisals combined scoring)
-- Run: mysql -u root -pmysql hrms_db < database/hrms_performance_rules_schema.sql

CREATE TABLE IF NOT EXISTS hrms_performance_rules (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id INT UNSIGNED NOT NULL,
  work_weight DECIMAL(5,4) NOT NULL DEFAULT 0.6000,
  attendance_weight DECIMAL(5,4) NOT NULL DEFAULT 0.4000,
  intern_conversion_min_combined DECIMAL(5,2) NOT NULL DEFAULT 70.00,
  probation_confirm_min_combined DECIMAL(5,2) NOT NULL DEFAULT 65.00,
  probation_extend_below DECIMAL(5,2) NOT NULL DEFAULT 55.00,
  promotion_min_combined DECIMAL(5,2) NOT NULL DEFAULT 80.00,
  probation_due_days INT UNSIGNED NOT NULL DEFAULT 14,
  intern_min_months INT UNSIGNED NOT NULL DEFAULT 3,
  default_appraisal_period_type VARCHAR(20) NOT NULL DEFAULT 'monthly',
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_performance_rules_brand (brand_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
