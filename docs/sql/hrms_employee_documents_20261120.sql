-- Additive HRMS employee document tables.
-- Run this on the existing HRMS database (local name: hrms_db).
-- It creates the tables only when they are missing.
-- It does not drop data and it does not touch factor_db1 or factor_db2.

CREATE TABLE IF NOT EXISTS hrms_employee_documents (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  document_uuid char(36) NOT NULL,
  brand_id varchar(80) NOT NULL,
  factor_user_id int NOT NULL,
  document_type_id bigint unsigned DEFAULT NULL,
  document_type_code varchar(80) NOT NULL,
  document_type_name varchar(150) NOT NULL,
  document_category enum('identity','address','bank','employment','education','legal','profile','nominee','medical','custom') NOT NULL DEFAULT 'custom',
  document_number_hash char(64) DEFAULT NULL,
  document_number_last4 char(4) DEFAULT NULL,
  document_text_json json DEFAULT NULL,
  issue_date date DEFAULT NULL,
  expiry_date date DEFAULT NULL,
  issue_country varchar(100) DEFAULT NULL,
  issue_state varchar(100) DEFAULT NULL,
  verification_status enum('not_submitted','pending','verified','rejected','expired') NOT NULL DEFAULT 'pending',
  verified_at datetime DEFAULT NULL,
  rejection_reason varchar(500) DEFAULT NULL,
  source_module varchar(50) DEFAULT NULL,
  source_reference_type varchar(80) DEFAULT NULL,
  source_reference_id varchar(100) DEFAULT NULL,
  is_primary tinyint(1) NOT NULL DEFAULT 0,
  status enum('active','inactive','archived','deleted') NOT NULL DEFAULT 'active',
  created_by_user_id int DEFAULT NULL,
  updated_by_user_id int DEFAULT NULL,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_hrms_employee_documents_uuid (document_uuid),
  KEY idx_hrms_employee_documents_owner (brand_id, factor_user_id, deleted)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hrms_employee_document_files (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  document_id bigint unsigned NOT NULL,
  file_uuid char(36) NOT NULL,
  file_label varchar(80) NOT NULL DEFAULT 'single',
  original_name varchar(255) DEFAULT NULL,
  stored_name varchar(255) DEFAULT NULL,
  file_path varchar(700) NOT NULL,
  file_url varchar(700) DEFAULT NULL,
  mime_type varchar(120) DEFAULT NULL,
  extension varchar(20) DEFAULT NULL,
  size_bytes bigint unsigned DEFAULT NULL,
  file_hash char(64) DEFAULT NULL,
  storage_driver varchar(50) NOT NULL DEFAULT 'local',
  version_no int unsigned NOT NULL DEFAULT 1,
  is_current tinyint(1) NOT NULL DEFAULT 1,
  uploaded_by_user_id int DEFAULT NULL,
  uploaded_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status enum('active','inactive','archived','deleted') NOT NULL DEFAULT 'active',
  deleted tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_hrms_employee_document_files_uuid (file_uuid),
  KEY idx_hrms_employee_document_files_document (document_id, is_current, status),
  CONSTRAINT fk_hrms_employee_document_files_document
    FOREIGN KEY (document_id) REFERENCES hrms_employee_documents (id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
