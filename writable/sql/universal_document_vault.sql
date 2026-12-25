-- Universal ERP Document Vault migration
-- IMPORTANT: Run ERP section on erp_db and HRMS section on hrms_db separately.

-- =============================================================================
-- DMS_SECTION_ERP_BEGIN
-- =============================================================================

CREATE TABLE IF NOT EXISTS `dms_document_types` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `brand_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `module_key` VARCHAR(40) DEFAULT NULL,
    `document_code` VARCHAR(80) NOT NULL,
    `document_name` VARCHAR(180) NOT NULL,
    `description` VARCHAR(500) DEFAULT NULL,
    `allowed_extensions` VARCHAR(120) NOT NULL DEFAULT 'pdf,jpg,jpeg,png',
    `max_file_size_mb` INT UNSIGNED NOT NULL DEFAULT 5,
    `needs_document_number` TINYINT(1) NOT NULL DEFAULT 0,
    `needs_expiry_date` TINYINT(1) NOT NULL DEFAULT 0,
    `needs_verification` TINYINT(1) NOT NULL DEFAULT 1,
    `is_confidential` TINYINT(1) NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_dms_doc_type_brand_code` (`brand_id`, `document_code`),
    KEY `idx_dms_doc_type_module` (`module_key`),
    KEY `idx_dms_doc_type_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `dms_documents` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `brand_id` INT UNSIGNED NOT NULL,
    `branch_id` INT UNSIGNED DEFAULT NULL,
    `document_uid` VARCHAR(80) NOT NULL,
    `document_type_id` INT UNSIGNED DEFAULT NULL,
    `title` VARCHAR(255) NOT NULL,
    `description` VARCHAR(500) DEFAULT NULL,
    `source_module` VARCHAR(40) NOT NULL,
    `document_category` VARCHAR(80) DEFAULT NULL,
    `subject_user_id` INT UNSIGNED DEFAULT NULL,
    `owner_user_id` INT UNSIGNED DEFAULT NULL,
    `uploaded_by_user_id` INT UNSIGNED DEFAULT NULL,
    `document_number` VARCHAR(120) DEFAULT NULL,
    `issue_date` DATE DEFAULT NULL,
    `expiry_date` DATE DEFAULT NULL,
    `verification_status` VARCHAR(30) NOT NULL DEFAULT 'pending',
    `verified_by_user_id` INT UNSIGNED DEFAULT NULL,
    `verified_at` DATETIME DEFAULT NULL,
    `rejected_reason` VARCHAR(500) DEFAULT NULL,
    `confidentiality_level` VARCHAR(30) NOT NULL DEFAULT 'internal',
    `status` VARCHAR(30) NOT NULL DEFAULT 'active',
    `current_version_id` INT UNSIGNED DEFAULT NULL,
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_dms_document_uid` (`document_uid`),
    KEY `idx_dms_doc_subject_user` (`subject_user_id`),
    KEY `idx_dms_doc_source_module` (`source_module`),
    KEY `idx_dms_doc_type` (`document_type_id`),
    KEY `idx_dms_doc_brand` (`brand_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `dms_document_versions` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `document_id` INT UNSIGNED NOT NULL,
    `version_no` INT UNSIGNED NOT NULL DEFAULT 1,
    `file_original_name` VARCHAR(255) NOT NULL,
    `file_stored_name` VARCHAR(255) NOT NULL,
    `file_path` VARCHAR(500) NOT NULL,
    `file_mime` VARCHAR(120) DEFAULT NULL,
    `file_size` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `file_hash` VARCHAR(128) DEFAULT NULL,
    `uploaded_by_user_id` INT UNSIGNED DEFAULT NULL,
    `uploaded_at` DATETIME NOT NULL,
    `created_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_dms_version_document` (`document_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `dms_document_links` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `document_id` INT UNSIGNED NOT NULL,
    `linked_module` VARCHAR(40) NOT NULL,
    `reference_type` VARCHAR(80) NOT NULL,
    `reference_id` INT UNSIGNED NOT NULL,
    `relation_type` VARCHAR(80) NOT NULL DEFAULT 'attachment',
    `created_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_dms_link_ref` (`linked_module`, `reference_type`, `reference_id`),
    KEY `idx_dms_link_document` (`document_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed default document types for brand_id=0 (global template) and brand_id=1
INSERT INTO `dms_document_types`
    (`brand_id`, `module_key`, `document_code`, `document_name`, `description`, `allowed_extensions`, `max_file_size_mb`, `needs_document_number`, `needs_expiry_date`, `needs_verification`, `is_confidential`, `is_active`, `created_at`, `updated_at`)
SELECT * FROM (
    SELECT 0 AS brand_id, 'hrms' AS module_key, 'pan_card' AS document_code, 'PAN Card' AS document_name, 'Permanent Account Number card' AS description, 'pdf,jpg,jpeg,png' AS allowed_extensions, 5 AS max_file_size_mb, 1 AS needs_document_number, 0 AS needs_expiry_date, 1 AS needs_verification, 1 AS is_confidential, 1 AS is_active, NOW() AS created_at, NOW() AS updated_at
    UNION ALL SELECT 0, 'hrms', 'aadhaar_card', 'Aadhaar Card', 'Government identity card', 'pdf,jpg,jpeg,png', 5, 1, 0, 1, 1, 1, NOW(), NOW()
    UNION ALL SELECT 0, 'hrms', 'passport', 'Passport', 'Passport copy', 'pdf,jpg,jpeg,png', 5, 1, 1, 1, 1, 1, NOW(), NOW()
    UNION ALL SELECT 0, 'hrms', 'offer_letter', 'Offer Letter', 'Signed offer letter', 'pdf,jpg,jpeg,png', 5, 0, 0, 1, 0, 1, NOW(), NOW()
    UNION ALL SELECT 0, 'hrms', 'appointment_letter', 'Appointment Letter', 'Signed appointment letter', 'pdf,jpg,jpeg,png', 5, 0, 0, 1, 0, 1, NOW(), NOW()
    UNION ALL SELECT 0, 'finance', 'payslip', 'Payslip', 'Monthly payslip', 'pdf', 5, 0, 0, 0, 1, 1, NOW(), NOW()
    UNION ALL SELECT 0, 'finance', 'tax_declaration', 'Tax Declaration', 'Employee tax declaration', 'pdf,jpg,jpeg,png', 5, 0, 0, 1, 1, 1, NOW(), NOW()
    UNION ALL SELECT 0, 'finance', 'reimbursement_bill', 'Reimbursement Bill', 'Expense reimbursement proof', 'pdf,jpg,jpeg,png', 5, 0, 0, 1, 0, 1, NOW(), NOW()
    UNION ALL SELECT 0, 'procurement', 'procurement_attachment', 'Procurement Attachment', 'Request or approval attachment', 'pdf,jpg,jpeg,png,doc,docx', 10, 0, 0, 0, 0, 1, NOW(), NOW()
    UNION ALL SELECT 0, NULL, 'custom_form', 'Custom Company Form', 'Configurable custom document', 'pdf,jpg,jpeg,png', 5, 0, 0, 1, 0, 1, NOW(), NOW()
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM dms_document_types WHERE brand_id = 0 AND document_code = seed.document_code LIMIT 1);

-- =============================================================================
-- DMS_SECTION_HRMS_BEGIN
-- =============================================================================

CREATE TABLE IF NOT EXISTS `hrms_onboarding_document_requirements` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `brand_id` INT UNSIGNED NOT NULL,
    `branch_id` INT UNSIGNED DEFAULT NULL,
    `department_id` INT UNSIGNED DEFAULT NULL,
    `designation_id` INT UNSIGNED DEFAULT NULL,
    `employment_type` VARCHAR(40) DEFAULT NULL,
    `document_type_id` INT UNSIGNED NOT NULL,
    `is_required` TINYINT(1) NOT NULL DEFAULT 1,
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_hrms_onb_doc_req_brand` (`brand_id`),
    KEY `idx_hrms_onb_doc_req_scope` (`brand_id`, `branch_id`, `department_id`, `designation_id`),
    KEY `idx_hrms_onb_doc_req_type` (`document_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `hrms_onboarding_document_checklist` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `onboarding_id` INT UNSIGNED NOT NULL,
    `candidate_id` INT UNSIGNED DEFAULT NULL,
    `subject_user_id` INT UNSIGNED DEFAULT NULL,
    `document_type_id` INT UNSIGNED NOT NULL,
    `dms_document_id` INT UNSIGNED DEFAULT NULL,
    `requirement_status` VARCHAR(40) NOT NULL DEFAULT 'missing',
    `verification_status` VARCHAR(40) NOT NULL DEFAULT 'pending',
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_hrms_onb_chk_onboarding` (`onboarding_id`),
    KEY `idx_hrms_onb_chk_candidate` (`candidate_id`),
    KEY `idx_hrms_onb_chk_subject` (`subject_user_id`),
    KEY `idx_hrms_onb_chk_dms` (`dms_document_id`),
    KEY `idx_hrms_onb_chk_type` (`document_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
