-- HRMS Company Documents & Policies (additive, idempotent)
-- Local apply only after inspecting hrms_db. Do not run against production from this workstation.

CREATE TABLE IF NOT EXISTS hrms_company_documents (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id VARCHAR(80) NOT NULL,
  title VARCHAR(180) NOT NULL,
  category VARCHAR(80) NOT NULL,
  description TEXT NULL,
  status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  visibility ENUM('all','branch','department') NOT NULL DEFAULT 'all',
  branch_id VARCHAR(60) NULL,
  department_id BIGINT UNSIGNED NULL,
  acknowledgment_required TINYINT(1) NOT NULL DEFAULT 0,
  current_version_id BIGINT UNSIGNED NULL,
  created_by_user_id BIGINT UNSIGNED NULL,
  updated_by_user_id BIGINT UNSIGNED NULL,
  published_at DATETIME NULL,
  archived_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_hrms_co_docs_brand_status (brand_id, status),
  KEY idx_hrms_co_docs_brand_category (brand_id, category),
  KEY idx_hrms_co_docs_current_version (current_version_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hrms_company_document_versions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id VARCHAR(80) NOT NULL,
  document_id BIGINT UNSIGNED NOT NULL,
  version_label VARCHAR(40) NOT NULL,
  change_summary TEXT NULL,
  employee_message VARCHAR(500) NULL,
  status ENUM('draft','published','superseded') NOT NULL DEFAULT 'draft',
  effective_date DATE NULL,
  acknowledgment_required TINYINT(1) NOT NULL DEFAULT 0,
  original_filename VARCHAR(255) NOT NULL DEFAULT '',
  stored_filename VARCHAR(255) NOT NULL DEFAULT '',
  storage_key VARCHAR(500) NOT NULL DEFAULT '',
  mime_type VARCHAR(120) NOT NULL DEFAULT '',
  file_size INT UNSIGNED NOT NULL DEFAULT 0,
  file_hash CHAR(64) NOT NULL DEFAULT '',
  uploaded_by_user_id BIGINT UNSIGNED NULL,
  published_by_user_id BIGINT UNSIGNED NULL,
  published_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_hrms_co_doc_version (document_id, version_label),
  KEY idx_hrms_co_doc_ver_brand_doc (brand_id, document_id),
  KEY idx_hrms_co_doc_ver_status (brand_id, status),
  CONSTRAINT fk_hrms_co_doc_ver_document
    FOREIGN KEY (document_id) REFERENCES hrms_company_documents(id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hrms_company_document_views (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id VARCHAR(80) NOT NULL,
  document_id BIGINT UNSIGNED NOT NULL,
  version_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  first_viewed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_viewed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  view_count INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_hrms_co_doc_view (version_id, user_id),
  KEY idx_hrms_co_doc_view_brand_user (brand_id, user_id),
  KEY idx_hrms_co_doc_view_document (document_id),
  CONSTRAINT fk_hrms_co_doc_view_version
    FOREIGN KEY (version_id) REFERENCES hrms_company_document_versions(id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hrms_company_document_acknowledgments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id VARCHAR(80) NOT NULL,
  document_id BIGINT UNSIGNED NOT NULL,
  version_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  acknowledged_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  acknowledged_ip VARCHAR(45) NULL,
  user_agent VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_hrms_co_doc_ack (version_id, user_id),
  KEY idx_hrms_co_doc_ack_brand_user (brand_id, user_id),
  KEY idx_hrms_co_doc_ack_document (document_id),
  CONSTRAINT fk_hrms_co_doc_ack_version
    FOREIGN KEY (version_id) REFERENCES hrms_company_document_versions(id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hrms_company_document_notifications (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id VARCHAR(80) NOT NULL,
  document_id BIGINT UNSIGNED NOT NULL,
  version_id BIGINT UNSIGNED NOT NULL,
  recipient_user_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(180) NOT NULL,
  message VARCHAR(500) NOT NULL,
  action_url VARCHAR(255) NOT NULL DEFAULT '',
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  read_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_hrms_co_doc_notify (version_id, recipient_user_id),
  KEY idx_hrms_co_doc_notify_recipient (brand_id, recipient_user_id, is_read),
  KEY idx_hrms_co_doc_notify_document (document_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hrms_company_document_publish_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id VARCHAR(80) NOT NULL,
  document_id BIGINT UNSIGNED NOT NULL,
  version_id BIGINT UNSIGNED NOT NULL,
  event_key VARCHAR(80) NOT NULL,
  actor_user_id BIGINT UNSIGNED NULL,
  recipient_count INT UNSIGNED NOT NULL DEFAULT 0,
  payload_json JSON NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_hrms_co_doc_publish_event (version_id, event_key),
  KEY idx_hrms_co_doc_publish_brand (brand_id, document_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
