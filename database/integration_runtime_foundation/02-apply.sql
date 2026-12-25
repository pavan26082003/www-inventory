-- Integration Runtime Foundation apply patch
-- MySQL 8; idempotent; does not replay or change historical business messages.

CREATE TABLE IF NOT EXISTS erp_db.erp_integration_runtime_states (
    message_id BIGINT UNSIGNED NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'pending',
    attempt_count INT UNSIGNED NOT NULL DEFAULT 0,
    next_attempt_at DATETIME NULL,
    lock_owner VARCHAR(160) NULL,
    locked_at DATETIME NULL,
    processing_started_at DATETIME NULL,
    last_error_type VARCHAR(255) NULL,
    last_error_message TEXT NULL,
    completed_at DATETIME NULL,
    dead_lettered_at DATETIME NULL,
    target_reference_type VARCHAR(100) NULL,
    target_reference_id BIGINT UNSIGNED NULL,
    target_reference_no VARCHAR(120) NULL,
    target_response_json LONGTEXT NULL,
    correlation_id VARCHAR(120) NOT NULL,
    idempotency_key VARCHAR(180) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (message_id),
    KEY idx_erp_runtime_due (status, next_attempt_at),
    KEY idx_erp_runtime_lock (status, locked_at),
    KEY idx_erp_runtime_correlation (correlation_id),
    KEY idx_erp_runtime_idempotency (idempotency_key),
    CONSTRAINT fk_erp_runtime_message
        FOREIGN KEY (message_id) REFERENCES erp_db.erp_module_integration_requests (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS erp_db.erp_integration_attempt_history (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    message_id BIGINT UNSIGNED NOT NULL,
    attempt_no INT UNSIGNED NOT NULL,
    outcome VARCHAR(30) NOT NULL,
    is_transient TINYINT(1) NOT NULL DEFAULT 0,
    error_type VARCHAR(255) NULL,
    error_message TEXT NULL,
    response_json LONGTEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_erp_attempt_message (message_id, attempt_no),
    KEY idx_erp_attempt_outcome (outcome, created_at),
    CONSTRAINT fk_erp_attempt_message
        FOREIGN KEY (message_id) REFERENCES erp_db.erp_module_integration_requests (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS procurement_db.proc_item_references (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    brand_id BIGINT UNSIGNED NOT NULL,
    source_module VARCHAR(40) NOT NULL DEFAULT 'inventory',
    source_item_id BIGINT UNSIGNED NOT NULL,
    source_item_code VARCHAR(120) NULL,
    item_name VARCHAR(255) NULL,
    hsn_code VARCHAR(80) NULL,
    uom VARCHAR(80) NULL,
    item_type VARCHAR(80) NULL,
    payload_hash CHAR(64) NOT NULL,
    source_updated_at DATETIME NULL,
    last_event_key VARCHAR(180) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_proc_item_source (brand_id, source_module, source_item_id),
    KEY idx_proc_item_code (brand_id, source_item_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Finance is enabled only for scopes that already have an active/trial
-- Procurement subscription and only while the global Finance module is active.
-- Existing Finance rows, including explicitly disabled rows, are not overwritten.
INSERT IGNORE INTO erp_db.erp_company_module_subscriptions
    (brand_id, branch_id, module_code, subscription_status, integration_mode,
     provider_type, endpoint_url, fallback_behavior, created_at, updated_at)
SELECT p.brand_id, p.branch_id, 'FINANCE', 'active', 'internal_erp',
       'internal', NULL, 'manual_queue', NOW(), NOW()
FROM erp_db.erp_company_module_subscriptions p
INNER JOIN erp_db.erp_modules m
    ON m.module_key = 'finance' AND m.status = 'active'
WHERE p.module_code = 'PROCUREMENT'
  AND p.subscription_status IN ('active', 'trial');
