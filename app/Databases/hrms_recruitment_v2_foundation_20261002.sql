-- Recruitment V2 foundation — isolated from current Recruitment.
-- Employee Master remains the only headcount authority.
-- PHP 7.4 / CodeIgniter 4 compatible schema; no destructive statements.

CREATE TABLE IF NOT EXISTS hrms_rec_v2_settings (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id BIGINT UNSIGNED NOT NULL,
  careers_enabled TINYINT(1) NOT NULL DEFAULT 1,
  careers_title VARCHAR(180) NOT NULL DEFAULT 'Build your career with us',
  careers_subtitle VARCHAR(500) NULL,
  careers_token VARCHAR(80) NOT NULL,
  referral_enabled TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_rec_v2_settings_brand (brand_id),
  UNIQUE KEY uq_rec_v2_settings_careers_token (careers_token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hrms_rec_v2_jobs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id BIGINT UNSIGNED NOT NULL,
  headcount_plan_id BIGINT UNSIGNED NOT NULL,
  job_no VARCHAR(60) NOT NULL,
  public_token VARCHAR(80) NOT NULL,
  title VARCHAR(180) NOT NULL,
  branch_id BIGINT UNSIGNED NULL,
  department_id BIGINT UNSIGNED NULL,
  designation_id BIGINT UNSIGNED NULL,
  employment_type VARCHAR(40) NOT NULL DEFAULT 'full_time',
  work_mode VARCHAR(30) NOT NULL DEFAULT 'onsite',
  openings INT UNSIGNED NOT NULL DEFAULT 1,
  experience_min_years DECIMAL(5,2) NULL,
  experience_max_years DECIMAL(5,2) NULL,
  location_text VARCHAR(255) NULL,
  summary TEXT NULL,
  responsibilities MEDIUMTEXT NULL,
  requirements MEDIUMTEXT NULL,
  target_hire_date DATE NULL,
  hiring_manager_user_id BIGINT UNSIGNED NULL,
  recruiter_user_id BIGINT UNSIGNED NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'draft',
  publish_internal TINYINT(1) NOT NULL DEFAULT 0,
  publish_public TINYINT(1) NOT NULL DEFAULT 0,
  publish_referrals TINYINT(1) NOT NULL DEFAULT 0,
  published_at DATETIME NULL,
  closed_at DATETIME NULL,
  created_by_user_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_rec_v2_job_no (brand_id, job_no),
  UNIQUE KEY uq_rec_v2_job_token (public_token),
  KEY ix_rec_v2_job_scope (brand_id, branch_id, department_id, designation_id, employment_type),
  KEY ix_rec_v2_job_status (brand_id, status),
  KEY ix_rec_v2_job_plan (brand_id, headcount_plan_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hrms_rec_v2_candidates (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id BIGINT UNSIGNED NOT NULL,
  full_name VARCHAR(180) NOT NULL,
  email VARCHAR(255) NOT NULL,
  mobile VARCHAR(50) NULL,
  current_company VARCHAR(180) NULL,
  current_designation VARCHAR(180) NULL,
  total_experience_years DECIMAL(5,2) NULL,
  city VARCHAR(180) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY ix_rec_v2_candidate_email (brand_id, email),
  KEY ix_rec_v2_candidate_mobile (brand_id, mobile)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hrms_rec_v2_applications (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id BIGINT UNSIGNED NOT NULL,
  job_id BIGINT UNSIGNED NOT NULL,
  candidate_id BIGINT UNSIGNED NOT NULL,
  stage_key VARCHAR(40) NOT NULL DEFAULT 'new',
  status VARCHAR(30) NOT NULL DEFAULT 'active',
  source_type VARCHAR(40) NOT NULL DEFAULT 'public_careers',
  source_name VARCHAR(120) NULL,
  source_reference VARCHAR(255) NULL,
  referrer_user_id BIGINT UNSIGNED NULL,
  cover_note TEXT NULL,
  resume_path VARCHAR(700) NULL,
  resume_original_name VARCHAR(255) NULL,
  resume_mime VARCHAR(120) NULL,
  resume_size BIGINT UNSIGNED NULL,
  applied_at DATETIME NOT NULL,
  closed_at DATETIME NULL,
  closed_reason VARCHAR(500) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY ix_rec_v2_application_job (brand_id, job_id, stage_key, status),
  KEY ix_rec_v2_application_candidate (brand_id, candidate_id, status),
  KEY ix_rec_v2_application_source (brand_id, source_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hrms_rec_v2_referral_links (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id BIGINT UNSIGNED NOT NULL,
  job_id BIGINT UNSIGNED NOT NULL,
  referrer_user_id BIGINT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'active',
  expires_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_rec_v2_referral_hash (token_hash),
  KEY ix_rec_v2_referral_owner (brand_id, referrer_user_id, job_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hrms_rec_v2_referrals (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id BIGINT UNSIGNED NOT NULL,
  job_id BIGINT UNSIGNED NOT NULL,
  candidate_id BIGINT UNSIGNED NOT NULL,
  application_id BIGINT UNSIGNED NOT NULL,
  referral_link_id BIGINT UNSIGNED NOT NULL,
  referrer_user_id BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_rec_v2_referral_application (brand_id, application_id),
  KEY ix_rec_v2_referral_user (brand_id, referrer_user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hrms_rec_v2_communications (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id BIGINT UNSIGNED NOT NULL,
  application_id BIGINT UNSIGNED NULL,
  event_key VARCHAR(80) NOT NULL,
  recipient_email VARCHAR(255) NULL,
  subject_snapshot VARCHAR(255) NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'queued',
  attempt_count INT UNSIGNED NOT NULL DEFAULT 0,
  last_error VARCHAR(700) NULL,
  sent_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY ix_rec_v2_comms_application (brand_id, application_id, event_key),
  KEY ix_rec_v2_comms_status (brand_id, status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hrms_rec_v2_activity_log (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id BIGINT UNSIGNED NOT NULL,
  entity_type VARCHAR(50) NOT NULL,
  entity_id BIGINT UNSIGNED NOT NULL,
  action_key VARCHAR(80) NOT NULL,
  title VARCHAR(180) NOT NULL,
  description TEXT NULL,
  actor_user_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY ix_rec_v2_activity_entity (brand_id, entity_type, entity_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
