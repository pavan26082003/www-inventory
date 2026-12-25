-- HRMS Work Hive integration tables (hrms_db)
-- Run once in phpMyAdmin or: mysql -u root -pmysql hrms_db < database/hrms_work_hive_schema.sql

CREATE TABLE IF NOT EXISTS hrms_work_progress_snapshots (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  employee_code VARCHAR(50) DEFAULT NULL,
  period_key VARCHAR(20) NOT NULL,
  period_start DATE DEFAULT NULL,
  period_end DATE DEFAULT NULL,
  work_score DECIMAL(6,2) NOT NULL DEFAULT 0,
  attendance_score DECIMAL(6,2) NOT NULL DEFAULT 0,
  combined_score DECIMAL(6,2) NOT NULL DEFAULT 0,
  tasks_assigned INT UNSIGNED NOT NULL DEFAULT 0,
  tasks_completed INT UNSIGNED NOT NULL DEFAULT 0,
  tasks_overdue INT UNSIGNED NOT NULL DEFAULT 0,
  tickets_assigned INT UNSIGNED NOT NULL DEFAULT 0,
  tickets_closed INT UNSIGNED NOT NULL DEFAULT 0,
  tickets_sla_breaches INT UNSIGNED NOT NULL DEFAULT 0,
  manager_rating DECIMAL(4,2) DEFAULT NULL,
  quality_score DECIMAL(6,2) DEFAULT NULL,
  source_code VARCHAR(50) NOT NULL DEFAULT 'work_hive_api',
  external_employee_id VARCHAR(100) DEFAULT NULL,
  payload_json LONGTEXT DEFAULT NULL,
  synced_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_wh_progress_brand_user_period (brand_id, user_id, period_key),
  KEY idx_wh_progress_brand_period (brand_id, period_key),
  KEY idx_wh_progress_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS hrms_work_transition_queue (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  transition_type ENUM(
    'intern_to_fulltime',
    'probation_confirm',
    'probation_extend',
    'promotion',
    'appraisal_snapshot'
  ) NOT NULL,
  status ENUM('pending','approved','rejected','applied','cancelled') NOT NULL DEFAULT 'pending',
  priority TINYINT UNSIGNED NOT NULL DEFAULT 50,
  work_score DECIMAL(6,2) NOT NULL DEFAULT 0,
  attendance_score DECIMAL(6,2) NOT NULL DEFAULT 0,
  combined_score DECIMAL(6,2) NOT NULL DEFAULT 0,
  due_date DATE DEFAULT NULL,
  reason_text VARCHAR(500) DEFAULT NULL,
  rule_code VARCHAR(80) DEFAULT NULL,
  payload_json LONGTEXT DEFAULT NULL,
  reviewed_by_user_id INT UNSIGNED DEFAULT NULL,
  reviewed_at DATETIME DEFAULT NULL,
  review_notes TEXT DEFAULT NULL,
  applied_at DATETIME DEFAULT NULL,
  applied_by_user_id INT UNSIGNED DEFAULT NULL,
  lifecycle_event_id BIGINT UNSIGNED DEFAULT NULL,
  progress_snapshot_id BIGINT UNSIGNED DEFAULT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_wh_queue_brand_status (brand_id, status, transition_type),
  KEY idx_wh_queue_user (user_id),
  KEY idx_wh_queue_due (brand_id, due_date, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS hrms_external_employee_mappings (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id INT UNSIGNED NOT NULL,
  source_code VARCHAR(50) NOT NULL DEFAULT 'work_hive_api',
  external_employee_id VARCHAR(100) NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  employee_code_snapshot VARCHAR(50) DEFAULT NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_ext_emp_map (brand_id, source_code, external_employee_id),
  KEY idx_ext_emp_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS hrms_work_sync_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id INT UNSIGNED NOT NULL,
  period_key VARCHAR(20) NOT NULL,
  source_code VARCHAR(50) NOT NULL DEFAULT 'work_hive_api',
  api_action VARCHAR(80) NOT NULL,
  employees_fetched INT UNSIGNED NOT NULL DEFAULT 0,
  snapshots_saved INT UNSIGNED NOT NULL DEFAULT 0,
  queue_created INT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('success','partial','failed') NOT NULL DEFAULT 'success',
  message TEXT DEFAULT NULL,
  payload_json LONGTEXT DEFAULT NULL,
  synced_by_user_id INT UNSIGNED DEFAULT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_wh_sync_brand_date (brand_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
