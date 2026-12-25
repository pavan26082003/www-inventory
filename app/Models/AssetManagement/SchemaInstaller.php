<?php

namespace App\Models\AssetManagement;

use Config\AssetManagement_Database;
use Config\Database;

/**
 * Controlled installer/upgrader for AMS operational tables on amserp_db.
 */
class SchemaInstaller
{
    /** @var bool */
    protected static $ready = false;

    public function ensure()
    {
        if (self::$ready) {
            return true;
        }

        try {
            $cfg = new AssetManagement_Database();
            $db = Database::connect($cfg->asset_management, false);

            $db->query("CREATE TABLE IF NOT EXISTS `amserp_ops_tickets` (
              `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
              `brand_id` bigint UNSIGNED NOT NULL,
              `ticket_no` varchar(40) NOT NULL,
              `ticket_type` enum('transfer','return','maintenance','damage_loss','warranty','disposal','audit','exit_clearance') NOT NULL,
              `asset_id` varchar(80) DEFAULT NULL,
              `asset_name` varchar(180) DEFAULT NULL,
              `asset_nature` enum('physical','digital') NOT NULL DEFAULT 'physical',
              `employee_user_id` int UNSIGNED DEFAULT NULL,
              `employee_name` varchar(180) DEFAULT NULL,
              `employee_code` varchar(80) DEFAULT NULL,
              `status` varchar(40) NOT NULL DEFAULT 'submitted',
              `priority` varchar(20) NOT NULL DEFAULT 'normal',
              `reason` text,
              `details_json` longtext,
              `resolution` text,
              `erp_request_id` bigint UNSIGNED DEFAULT NULL,
              `source_module` varchar(80) DEFAULT NULL,
              `source_reference` varchar(120) DEFAULT NULL,
              `integration_sync_status` varchar(32) NOT NULL DEFAULT 'not_required',
              `integration_last_error` varchar(1000) DEFAULT NULL,
              `integration_last_attempt_at` datetime DEFAULT NULL,
              `created_by_user_id` int UNSIGNED DEFAULT NULL,
              `updated_by_user_id` int UNSIGNED DEFAULT NULL,
              `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              `deleted` tinyint(1) NOT NULL DEFAULT 0,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uniq_amserp_ops_ticket_no` (`brand_id`,`ticket_no`),
              KEY `idx_amserp_ops_brand` (`brand_id`),
              KEY `idx_amserp_ops_type` (`ticket_type`),
              KEY `idx_amserp_ops_status` (`status`),
              KEY `idx_amserp_ops_asset` (`asset_id`),
              KEY `idx_amserp_ops_employee` (`employee_user_id`),
              UNIQUE KEY `uniq_ams_exit_erp_request` (`brand_id`,`ticket_type`,`erp_request_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $db->query("CREATE TABLE IF NOT EXISTS `amserp_asset_registrations` (
              `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
              `brand_id` bigint UNSIGNED NOT NULL,
              `registration_no` varchar(40) NOT NULL,
              `asset_nature` enum('physical','digital') NOT NULL,
              `external_asset_id` varchar(80) DEFAULT NULL,
              `external_tag_id` varchar(120) DEFAULT NULL,
              `digital_asset_id` varchar(40) DEFAULT NULL,
              `display_asset_id` varchar(80) NOT NULL,
              `asset_name` varchar(220) NOT NULL,
              `category` varchar(160) DEFAULT NULL,
              `asset_type` varchar(160) DEFAULT NULL,
              `brand_name` varchar(120) DEFAULT NULL,
              `branch_name` varchar(120) DEFAULT NULL,
              `location_name` varchar(180) DEFAULT NULL,
              `serial_or_license` varchar(180) DEFAULT NULL,
              `source_module` varchar(80) DEFAULT NULL,
              `source_reference` varchar(120) DEFAULT NULL,
              `erp_request_id` bigint UNSIGNED DEFAULT NULL,
              `erp_request_no` varchar(60) DEFAULT NULL,
              `inventory_reference` varchar(120) DEFAULT NULL,
              `received_event_at` datetime DEFAULT NULL,
              `intended_user_id` int UNSIGNED DEFAULT NULL,
              `intended_user_code` varchar(80) DEFAULT NULL,
              `intended_user_name` varchar(180) DEFAULT NULL,
              `registration_status` varchar(40) NOT NULL DEFAULT 'registered',
              `lifecycle_status` varchar(40) NOT NULL DEFAULT 'available',
              `employee_assignment_status` enum('unassigned','assigned') NOT NULL DEFAULT 'unassigned',
              `active_assignment_id` bigint UNSIGNED DEFAULT NULL,
              `digital_meta_json` longtext,
              `notes` text,
              `registered_by_user_id` int UNSIGNED DEFAULT NULL,
              `registered_by_name` varchar(180) DEFAULT NULL,
              `registered_at` datetime NOT NULL,
              `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              `deleted` tinyint(1) NOT NULL DEFAULT 0,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uniq_ams_reg_no` (`brand_id`,`registration_no`),
              UNIQUE KEY `uniq_ams_phys_external` (`brand_id`,`external_asset_id`),
              UNIQUE KEY `uniq_ams_digital_id` (`brand_id`,`digital_asset_id`),
              KEY `idx_ams_reg_brand` (`brand_id`),
              KEY `idx_ams_reg_nature` (`asset_nature`),
              KEY `idx_ams_reg_display` (`display_asset_id`),
              KEY `idx_ams_reg_request` (`erp_request_id`),
              KEY `idx_ams_reg_assign` (`employee_assignment_status`),
              KEY `idx_ams_reg_life` (`lifecycle_status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $db->query("CREATE TABLE IF NOT EXISTS `amserp_asset_assignments` (
              `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
              `brand_id` bigint UNSIGNED NOT NULL,
              `registration_id` bigint UNSIGNED NOT NULL,
              `display_asset_id` varchar(80) NOT NULL,
              `employee_user_id` int UNSIGNED NOT NULL,
              `employee_grid_id` varchar(80) DEFAULT NULL,
              `employee_name` varchar(180) NOT NULL,
              `employee_email` varchar(180) DEFAULT NULL,
              `employee_department` varchar(120) DEFAULT NULL,
              `employee_designation` varchar(120) DEFAULT NULL,
              `employee_branch` varchar(120) DEFAULT NULL,
              `employee_location` varchar(180) DEFAULT NULL,
              `assignment_type` varchar(40) NOT NULL DEFAULT 'permanent',
              `assignment_status` varchar(40) NOT NULL DEFAULT 'active',
              `assigned_at` datetime NOT NULL,
              `expected_return_date` date DEFAULT NULL,
              `duration_days` int DEFAULT NULL,
              `custodian_name` varchar(180) DEFAULT NULL,
              `location_name` varchar(180) DEFAULT NULL,
              `condition_note` varchar(255) DEFAULT NULL,
              `erp_request_id` bigint UNSIGNED DEFAULT NULL,
              `erp_request_no` varchar(60) DEFAULT NULL,
              `seat_index` int DEFAULT NULL,
              `access_level` varchar(80) DEFAULT NULL,
              `notes` text,
              `details_json` longtext,
              `assigned_by_user_id` int UNSIGNED DEFAULT NULL,
              `assigned_by_name` varchar(180) DEFAULT NULL,
              `ended_at` datetime DEFAULT NULL,
              `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              `deleted` tinyint(1) NOT NULL DEFAULT 0,
              PRIMARY KEY (`id`),
              KEY `idx_ams_asg_brand` (`brand_id`),
              KEY `idx_ams_asg_reg` (`registration_id`),
              KEY `idx_ams_asg_emp` (`employee_user_id`),
              KEY `idx_ams_asg_status` (`assignment_status`),
              KEY `idx_ams_asg_asset` (`display_asset_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $db->query("CREATE TABLE IF NOT EXISTS `amserp_asset_events` (
              `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
              `brand_id` bigint UNSIGNED NOT NULL,
              `asset_id` varchar(80) DEFAULT NULL,
              `registration_id` bigint UNSIGNED DEFAULT NULL,
              `entity_type` varchar(40) NOT NULL DEFAULT 'registration',
              `entity_id` bigint UNSIGNED DEFAULT NULL,
              `event_type` varchar(80) NOT NULL,
              `status` varchar(40) DEFAULT NULL,
              `actor_user_id` int UNSIGNED DEFAULT NULL,
              `actor_name` varchar(180) DEFAULT NULL,
              `payload_json` longtext,
              `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              KEY `idx_ams_evt_brand` (`brand_id`),
              KEY `idx_ams_evt_asset` (`asset_id`),
              KEY `idx_ams_evt_reg` (`registration_id`),
              KEY `idx_ams_evt_type` (`event_type`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $db->query("CREATE TABLE IF NOT EXISTS `amserp_employee_tags` (
              `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
              `brand_id` bigint UNSIGNED NOT NULL,
              `user_id` int UNSIGNED NOT NULL,
              `tag_uid` varchar(80) NOT NULL,
              `display_name` varchar(180) DEFAULT NULL,
              `email` varchar(180) DEFAULT NULL,
              `status` varchar(20) NOT NULL DEFAULT 'active',
              `source_module` varchar(80) DEFAULT NULL,
              `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uniq_ams_emp_tag` (`brand_id`,`tag_uid`),
              KEY `idx_ams_emp_tag_user` (`brand_id`,`user_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $db->query("CREATE TABLE IF NOT EXISTS `amserp_audit_items` (
              `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
              `brand_id` bigint UNSIGNED NOT NULL,
              `audit_ticket_id` bigint UNSIGNED NOT NULL,
              `registration_id` bigint UNSIGNED NOT NULL,
              `asset_id` varchar(80) NOT NULL,
              `asset_name` varchar(220) NOT NULL,
              `asset_nature` enum('physical','digital') NOT NULL,
              `category_name` varchar(160) DEFAULT NULL,
              `expected_assignee_user_id` int UNSIGNED DEFAULT NULL,
              `expected_assignee_name` varchar(180) DEFAULT NULL,
              `expected_department` varchar(160) DEFAULT NULL,
              `expected_location` varchar(180) DEFAULT NULL,
              `verification_status` varchar(30) NOT NULL DEFAULT 'pending',
              `observed_assignee` varchar(180) DEFAULT NULL,
              `observed_location` varchar(180) DEFAULT NULL,
              `observed_condition` varchar(120) DEFAULT NULL,
              `remarks` text,
              `verified_by_user_id` int UNSIGNED DEFAULT NULL,
              `verified_by_name` varchar(180) DEFAULT NULL,
              `verified_at` datetime DEFAULT NULL,
              `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uniq_ams_audit_asset` (`audit_ticket_id`,`registration_id`),
              KEY `idx_ams_audit_item_brand` (`brand_id`),
              KEY `idx_ams_audit_item_audit` (`audit_ticket_id`,`verification_status`),
              KEY `idx_ams_audit_item_asset` (`brand_id`,`asset_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $db->query("CREATE TABLE IF NOT EXISTS `amserp_notification_preferences` (
              `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
              `brand_id` bigint UNSIGNED NOT NULL,
              `user_id` int UNSIGNED NOT NULL,
              `in_app_enabled` tinyint(1) NOT NULL DEFAULT 1,
              `show_badge` tinyint(1) NOT NULL DEFAULT 1,
              `desktop_enabled` tinyint(1) NOT NULL DEFAULT 0,
              `priority_only` tinyint(1) NOT NULL DEFAULT 0,
              `notify_own_actions` tinyint(1) NOT NULL DEFAULT 0,
              `refresh_interval_seconds` int UNSIGNED NOT NULL DEFAULT 60,
              `quiet_hours_enabled` tinyint(1) NOT NULL DEFAULT 0,
              `quiet_from` time DEFAULT '20:00:00',
              `quiet_to` time DEFAULT '08:00:00',
              `timezone` varchar(80) NOT NULL DEFAULT 'Asia/Kolkata',
              `categories_json` longtext,
              `updated_by_user_id` int UNSIGNED DEFAULT NULL,
              `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uniq_ams_notify_pref` (`brand_id`,`user_id`),
              KEY `idx_ams_notify_pref_brand` (`brand_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $db->query("CREATE TABLE IF NOT EXISTS `amserp_notification_reads` (
              `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
              `brand_id` bigint UNSIGNED NOT NULL,
              `user_id` int UNSIGNED NOT NULL,
              `notification_key` varchar(190) NOT NULL,
              `read_at` datetime NOT NULL,
              `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uniq_ams_notify_read` (`brand_id`,`user_id`,`notification_key`),
              KEY `idx_ams_notify_read_user` (`brand_id`,`user_id`,`read_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $this->ensureIntegrationOutbox($db);
            $this->ensureReferenceCounters($db);

            $this->ensureRequestEnhancements($db);
            $this->ensureProcurementTables($db);
            $this->ensureLifecycleTables($db);

            $this->migrateExistingColumns($db);
            $this->migrateProcurementPortalColumns($db);

            self::$ready = true;
            return true;
        } catch (\Throwable $e) {
            try {
                log_message('error', 'AMS SchemaInstaller ensure failed: {message}', array('message' => $e->getMessage()));
            } catch (\Throwable $ignored) {
            }
            return false;
        }
    }

    /**
     * Runtime compatibility check only â€” never CREATE/ALTER on ordinary request paths.
     * Call ensure()/ensureInstall for controlled install/upgrade.
     *
     * @throws \RuntimeException
     */
    public function assertCompatible()
    {
        try {
            $cfg = new AssetManagement_Database();
            $db = Database::connect($cfg->asset_management, false);
        } catch (\Throwable $e) {
            throw new \RuntimeException('AMS database is not available: ' . $e->getMessage(), 0, $e);
        }

        $critical = array(
            'amserp_ops_tickets',
            'amserp_asset_registrations',
            'amserp_asset_assignments',
            'amserp_asset_events',
            'amserp_integration_outbox',
            'amserp_reference_counters',
            'amserp_branding_settings',
            'amserp_maintenance_cycles',
            'amserp_procurement_vendors',
            'amserp_purchase_orders',
            'amserp_procurement_returns',
        );
        $missing = array();
        foreach ($critical as $table) {
            try {
                if (!$db->tableExists($table)) {
                    $missing[] = $table;
                }
            } catch (\Throwable $e) {
                $missing[] = $table;
            }
        }
        if ($missing) {
            throw new \RuntimeException(
                'AMS schema is incomplete. Missing table(s): ' . implode(', ', $missing)
                . '. Run SchemaInstaller::ensure() / install upgrade before using the module.'
            );
        }

        $requiredColumns = array(
            'amserp_ops_tickets' => array(
                'erp_request_id', 'source_module', 'source_reference',
                'integration_sync_status', 'integration_last_error', 'integration_last_attempt_at',
            ),
            'amserp_integration_outbox' => array('lease_token', 'lease_expires_at'),
            'amserp_maintenance_cycles' => array('asset_nature'),
            'amserp_procurement_vendors' => array('public_token_hash', 'token_expires_at'),
            'amserp_purchase_orders' => array('vendor_token_hash', 'token_expires_at'),
            'amserp_procurement_returns' => array('vendor_token_hash', 'token_expires_at'),
        );
        $missingColumns = array();
        foreach ($requiredColumns as $table => $columns) {
            $fields = $db->getFieldNames($table);
            foreach ($columns as $column) {
                if (!in_array($column, $fields, true)) {
                    $missingColumns[] = $table . '.' . $column;
                }
            }
        }
        if ($missingColumns) {
            throw new \RuntimeException(
                'AMS schema upgrade is required. Missing column(s): ' . implode(', ', $missingColumns)
                . '. Run the controlled Asset Management install/upgrade before serving requests.'
            );
        }
        return true;
    }

    /** Alias for controlled install/upgrade entry points. */
    public function ensureInstall()
    {
        return $this->ensure();
    }

    /** Atomic reference allocation table. Install/upgrade only. */
    protected function ensureReferenceCounters($db)
    {
        $db->query("CREATE TABLE IF NOT EXISTS `amserp_reference_counters` (
          `brand_id` bigint UNSIGNED NOT NULL,
          `counter_key` char(40) NOT NULL,
          `reference_prefix` varchar(80) NOT NULL,
          `next_value` bigint UNSIGNED NOT NULL,
          `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
          `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`brand_id`,`counter_key`),
          KEY `idx_ams_reference_prefix` (`brand_id`,`reference_prefix`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    /**
     * Durable AMS â†’ AssetsTag sync outbox. Install/upgrade only.
     */
    protected function ensureIntegrationOutbox($db)
    {
        $db->query("CREATE TABLE IF NOT EXISTS `amserp_integration_outbox` (
          `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
          `brand_id` bigint UNSIGNED NOT NULL,
          `entity_type` varchar(40) NOT NULL,
          `entity_id` varchar(120) NOT NULL,
          `operation` varchar(80) NOT NULL,
          `payload_json` longtext,
          `status` enum('pending','processing','synced','failed') NOT NULL DEFAULT 'pending',
          `attempts` int UNSIGNED NOT NULL DEFAULT 0,
          `last_error` varchar(1000) DEFAULT NULL,
          `lease_token` varchar(64) DEFAULT NULL,
          `lease_expires_at` datetime DEFAULT NULL,
          `idempotency_key` varchar(190) NOT NULL,
          `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
          `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          `synced_at` datetime DEFAULT NULL,
          PRIMARY KEY (`id`),
          UNIQUE KEY `uniq_ams_outbox_idem` (`idempotency_key`),
          KEY `idx_ams_outbox_status` (`status`,`attempts`,`id`),
          KEY `idx_ams_outbox_brand` (`brand_id`,`entity_type`,`entity_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    /**
     * CREATE TABLE IF NOT EXISTS does not upgrade legacy schemas.
     * Add any columns/indexes required by the current AMS registration flow.
     */
    protected function migrateExistingColumns($db)
    {
        $this->ensureColumn($db, 'amserp_asset_events', 'registration_id',
            "ADD COLUMN `registration_id` bigint UNSIGNED DEFAULT NULL AFTER `asset_id`");
        $this->ensureIndex($db, 'amserp_asset_events', 'idx_ams_evt_reg',
            "ADD KEY `idx_ams_evt_reg` (`registration_id`)");

        $this->ensureIndex($db, 'amserp_ops_tickets', 'idx_ams_disposal_lookup',
            "ADD KEY `idx_ams_disposal_lookup` (`brand_id`,`ticket_type`,`asset_id`,`status`,`deleted`)");
        $this->ensureColumn($db, 'amserp_ops_tickets', 'erp_request_id',
            "ADD COLUMN `erp_request_id` bigint UNSIGNED NULL AFTER `resolution`");
        $this->ensureColumn($db, 'amserp_ops_tickets', 'source_module',
            "ADD COLUMN `source_module` varchar(80) NULL AFTER `erp_request_id`");
        $this->ensureColumn($db, 'amserp_ops_tickets', 'source_reference',
            "ADD COLUMN `source_reference` varchar(120) NULL AFTER `source_module`");
        $this->ensureColumn($db, 'amserp_ops_tickets', 'integration_sync_status',
            "ADD COLUMN `integration_sync_status` varchar(32) NOT NULL DEFAULT 'not_required' AFTER `source_reference`");
        $this->ensureColumn($db, 'amserp_ops_tickets', 'integration_last_error',
            "ADD COLUMN `integration_last_error` varchar(1000) NULL AFTER `integration_sync_status`");
        $this->ensureColumn($db, 'amserp_ops_tickets', 'integration_last_attempt_at',
            "ADD COLUMN `integration_last_attempt_at` datetime NULL AFTER `integration_last_error`");
        $this->ensureIndex($db, 'amserp_ops_tickets', 'uniq_ams_exit_erp_request',
            "ADD UNIQUE KEY `uniq_ams_exit_erp_request` (`brand_id`,`ticket_type`,`erp_request_id`)");
        $this->ensureColumn($db, 'amserp_integration_outbox', 'lease_token',
            "ADD COLUMN `lease_token` varchar(64) NULL AFTER `last_error`");
        $this->ensureColumn($db, 'amserp_integration_outbox', 'lease_expires_at',
            "ADD COLUMN `lease_expires_at` datetime NULL AFTER `lease_token`");
        // Controlled upgrade: extend the existing status enum for worker leases.
        try {
            $db->query("ALTER TABLE `amserp_integration_outbox` MODIFY `status` enum('pending','processing','synced','failed') NOT NULL DEFAULT 'pending'");
        } catch (\Throwable $e) {
            throw new \RuntimeException('Could not upgrade the AssetsTag outbox status enum.', 0, $e);
        }
        $this->ensureIndex($db, 'amserp_asset_documents', 'idx_ams_doc_ops_ticket',
            "ADD KEY `idx_ams_doc_ops_ticket` (`brand_id`,`ops_ticket_id`,`deleted`)");

        $this->ensureColumn($db, 'amserp_asset_registrations', 'display_asset_id',
            "ADD COLUMN `display_asset_id` varchar(80) NOT NULL DEFAULT '' AFTER `digital_asset_id`");
        $this->ensureColumn($db, 'amserp_asset_registrations', 'employee_assignment_status',
            "ADD COLUMN `employee_assignment_status` enum('unassigned','assigned') NOT NULL DEFAULT 'unassigned' AFTER `lifecycle_status`");
        $this->ensureColumn($db, 'amserp_asset_registrations', 'active_assignment_id',
            "ADD COLUMN `active_assignment_id` bigint UNSIGNED DEFAULT NULL AFTER `employee_assignment_status`");
        $this->ensureColumn($db, 'amserp_asset_registrations', 'digital_meta_json',
            "ADD COLUMN `digital_meta_json` longtext NULL AFTER `active_assignment_id`");
        $this->ensureColumn($db, 'amserp_asset_registrations', 'department_id',
            "ADD COLUMN `department_id` int UNSIGNED DEFAULT NULL AFTER `branch_name`");
        $this->ensureColumn($db, 'amserp_asset_registrations', 'department_name',
            "ADD COLUMN `department_name` varchar(160) DEFAULT NULL AFTER `department_id`");
        $this->ensureColumn($db, 'amserp_asset_registrations', 'branch_id',
            "ADD COLUMN `branch_id` int UNSIGNED DEFAULT NULL AFTER `department_name`");
        $this->ensureColumn($db, 'amserp_asset_registrations', 'assignment_scope',
            "ADD COLUMN `assignment_scope` varchar(40) NOT NULL DEFAULT 'unassigned' AFTER `employee_assignment_status`");

        $this->ensureColumn($db, 'amserp_asset_assignments', 'assignment_scope',
            "ADD COLUMN `assignment_scope` varchar(40) NOT NULL DEFAULT 'employee' AFTER `display_asset_id`");
        $this->ensureColumn($db, 'amserp_asset_assignments', 'department_id',
            "ADD COLUMN `department_id` int UNSIGNED DEFAULT NULL AFTER `employee_location`");
        $this->ensureColumn($db, 'amserp_asset_assignments', 'department_name',
            "ADD COLUMN `department_name` varchar(160) DEFAULT NULL AFTER `department_id`");
        $this->ensureColumn($db, 'amserp_asset_assignments', 'building',
            "ADD COLUMN `building` varchar(160) DEFAULT NULL AFTER `location_name`");
        $this->ensureColumn($db, 'amserp_asset_assignments', 'floor',
            "ADD COLUMN `floor` varchar(80) DEFAULT NULL AFTER `building`");
        $this->ensureColumn($db, 'amserp_asset_assignments', 'room_area',
            "ADD COLUMN `room_area` varchar(160) DEFAULT NULL AFTER `floor`");
        $this->ensureColumn($db, 'amserp_asset_assignments', 'full_address',
            "ADD COLUMN `full_address` varchar(500) DEFAULT NULL AFTER `room_area`");
        $this->ensureColumn($db, 'amserp_asset_assignments', 'responsible_head_name',
            "ADD COLUMN `responsible_head_name` varchar(180) DEFAULT NULL AFTER `full_address`");
        $this->ensureColumn($db, 'amserp_asset_assignments', 'responsible_head_user_id',
            "ADD COLUMN `responsible_head_user_id` int UNSIGNED DEFAULT NULL AFTER `responsible_head_name`");
    }

    protected function migrateProcurementPortalColumns($db)
    {
        // Non-destructive procurement upgrades for installations created before the PRN workflow.
        $this->ensureColumn($db, 'amserp_procurements', 'return_adjustment_amount',
            "ADD COLUMN `return_adjustment_amount` decimal(14,2) NOT NULL DEFAULT 0 AFTER `total_paid`");
        $this->ensureColumn($db, 'amserp_procurements', 'net_payable_amount',
            "ADD COLUMN `net_payable_amount` decimal(14,2) NOT NULL DEFAULT 0 AFTER `return_adjustment_amount`");

        $this->ensureColumn($db, 'amserp_purchase_orders', 'replacement_terms',
            "ADD COLUMN `replacement_terms` text NULL AFTER `return_terms`");

        $this->ensureColumn($db, 'amserp_procurement_grns', 'replacement_terms',
            "ADD COLUMN `replacement_terms` text NULL AFTER `condition_notes`");
        $this->ensureColumn($db, 'amserp_procurement_grns', 'grn_type',
            "ADD COLUMN `grn_type` varchar(30) NOT NULL DEFAULT 'purchase' AFTER `replacement_terms`");
        $this->ensureColumn($db, 'amserp_procurement_grns', 'source_grn_id',
            "ADD COLUMN `source_grn_id` bigint UNSIGNED DEFAULT NULL AFTER `grn_type`");
        $this->ensureColumn($db, 'amserp_procurement_grns', 'return_id',
            "ADD COLUMN `return_id` bigint UNSIGNED DEFAULT NULL AFTER `source_grn_id`");
        $this->ensureIndex($db, 'amserp_procurement_grns', 'idx_ams_grn_return',
            "ADD KEY `idx_ams_grn_return` (`return_id`)");

        $this->ensureColumn($db, 'amserp_procurement_returns', 'prn_date',
            "ADD COLUMN `prn_date` date DEFAULT NULL AFTER `return_type`");
        $this->ensureColumn($db, 'amserp_procurement_returns', 'quantity_basis',
            "ADD COLUMN `quantity_basis` varchar(30) NOT NULL DEFAULT 'rejected' AFTER `quantity`");
        $this->ensureColumn($db, 'amserp_procurement_returns', 'accepted_return_quantity',
            "ADD COLUMN `accepted_return_quantity` int NOT NULL DEFAULT 0 AFTER `quantity_basis`");
        $this->ensureColumn($db, 'amserp_procurement_returns', 'rejected_return_quantity',
            "ADD COLUMN `rejected_return_quantity` int NOT NULL DEFAULT 0 AFTER `accepted_return_quantity`");
        $db->query("UPDATE `amserp_procurement_returns` SET `accepted_return_quantity`=COALESCE(`quantity`,0) WHERE `quantity_basis`='accepted' AND `accepted_return_quantity`=0 AND `rejected_return_quantity`=0");
        $db->query("UPDATE `amserp_procurement_returns` SET `rejected_return_quantity`=COALESCE(`quantity`,0) WHERE `quantity_basis`='rejected' AND `accepted_return_quantity`=0 AND `rejected_return_quantity`=0");
        $this->ensureColumn($db, 'amserp_procurement_returns', 'reason_code',
            "ADD COLUMN `reason_code` varchar(40) DEFAULT NULL AFTER `quantity_basis`");
        $this->ensureColumn($db, 'amserp_procurement_returns', 'condition_status',
            "ADD COLUMN `condition_status` varchar(40) DEFAULT NULL AFTER `reason`");
        $this->ensureColumn($db, 'amserp_procurement_returns', 'serial_numbers',
            "ADD COLUMN `serial_numbers` text NULL AFTER `condition_status`");
        $this->ensureColumn($db, 'amserp_procurement_returns', 'commercial_reference_type',
            "ADD COLUMN `commercial_reference_type` varchar(30) DEFAULT NULL AFTER `rma_no`");
        $this->ensureColumn($db, 'amserp_procurement_returns', 'commercial_reference_no',
            "ADD COLUMN `commercial_reference_no` varchar(160) DEFAULT NULL AFTER `commercial_reference_type`");
        $this->ensureColumn($db, 'amserp_procurement_returns', 'replacement_policy_snapshot',
            "ADD COLUMN `replacement_policy_snapshot` text NULL AFTER `return_policy_snapshot`");
        $this->ensureColumn($db, 'amserp_procurement_returns', 'replacement_due_date',
            "ADD COLUMN `replacement_due_date` date DEFAULT NULL AFTER `replacement_reference`");
        $this->ensureColumn($db, 'amserp_procurement_returns', 'replacement_received_date',
            "ADD COLUMN `replacement_received_date` date DEFAULT NULL AFTER `replacement_due_date`");
        $this->ensureColumn($db, 'amserp_procurement_returns', 'replacement_grn_id',
            "ADD COLUMN `replacement_grn_id` bigint UNSIGNED DEFAULT NULL AFTER `replacement_received_date`");
        $this->ensureColumn($db, 'amserp_procurement_returns', 'dispatch_date',
            "ADD COLUMN `dispatch_date` date DEFAULT NULL AFTER `replacement_grn_id`");
        $this->ensureColumn($db, 'amserp_procurement_returns', 'dispatch_method',
            "ADD COLUMN `dispatch_method` varchar(80) DEFAULT NULL AFTER `dispatch_date`");
        $this->ensureColumn($db, 'amserp_procurement_returns', 'dispatch_reference',
            "ADD COLUMN `dispatch_reference` varchar(160) DEFAULT NULL AFTER `dispatch_method`");
        $this->ensureColumn($db, 'amserp_procurement_returns', 'vendor_acknowledged_at',
            "ADD COLUMN `vendor_acknowledged_at` datetime DEFAULT NULL AFTER `dispatch_reference`");
        $this->ensureColumn($db, 'amserp_procurement_returns', 'settled_on',
            "ADD COLUMN `settled_on` date DEFAULT NULL AFTER `vendor_acknowledged_at`");
        $this->ensureColumn($db, 'amserp_procurement_returns', 'settlement_reference',
            "ADD COLUMN `settlement_reference` varchar(160) DEFAULT NULL AFTER `settled_on`");
        $this->ensureColumn($db, 'amserp_procurement_returns', 'resolution_notes',
            "ADD COLUMN `resolution_notes` text NULL AFTER `settlement_reference`");
        $this->ensureColumn($db, 'amserp_procurement_returns', 'resolved_quantity',
            "ADD COLUMN `resolved_quantity` int NOT NULL DEFAULT 0 AFTER `resolution_notes`");
        $this->ensureColumn($db, 'amserp_procurement_returns', 'vendor_token',
            "ADD COLUMN `vendor_token` varchar(80) DEFAULT NULL AFTER `vendor_status`");
        $this->ensureColumn($db, 'amserp_procurement_returns', 'vendor_portal_url',
            "ADD COLUMN `vendor_portal_url` varchar(500) DEFAULT NULL AFTER `vendor_token`");
        $this->ensureColumn($db, 'amserp_procurement_returns', 'vendor_email_status',
            "ADD COLUMN `vendor_email_status` varchar(30) NOT NULL DEFAULT 'not_sent' AFTER `vendor_portal_url`");
        $this->ensureColumn($db, 'amserp_procurement_returns', 'vendor_email_error',
            "ADD COLUMN `vendor_email_error` text NULL AFTER `vendor_email_status`");
        $this->ensureColumn($db, 'amserp_procurement_returns', 'vendor_email_sent_at',
            "ADD COLUMN `vendor_email_sent_at` datetime DEFAULT NULL AFTER `vendor_email_error`");
        $this->ensureColumn($db, 'amserp_procurement_returns', 'vendor_response_at',
            "ADD COLUMN `vendor_response_at` datetime DEFAULT NULL AFTER `vendor_acknowledged_at`");
        $this->ensureColumn($db, 'amserp_procurement_returns', 'vendor_rejection_reason',
            "ADD COLUMN `vendor_rejection_reason` text NULL AFTER `vendor_response_at`");
        $this->ensureColumn($db, 'amserp_procurement_returns', 'vendor_acknowledgement_no',
            "ADD COLUMN `vendor_acknowledgement_no` varchar(100) DEFAULT NULL AFTER `vendor_rejection_reason`");
        $this->ensureIndex($db, 'amserp_procurement_returns', 'idx_ams_return_vendor_token',
            "ADD KEY `idx_ams_return_vendor_token` (`vendor_token`)");

        // Public vendor portal token hardening (install/upgrade only).
        $this->ensureColumn($db, 'amserp_purchase_orders', 'vendor_token_hash',
            "ADD COLUMN `vendor_token_hash` char(64) DEFAULT NULL AFTER `vendor_token`");
        $this->ensureColumn($db, 'amserp_purchase_orders', 'token_expires_at',
            "ADD COLUMN `token_expires_at` datetime DEFAULT NULL AFTER `vendor_token_hash`");
        $this->ensureIndex($db, 'amserp_purchase_orders', 'idx_ams_po_token_hash',
            "ADD KEY `idx_ams_po_token_hash` (`vendor_token_hash`)");

        $this->ensureColumn($db, 'amserp_procurement_vendors', 'public_token_hash',
            "ADD COLUMN `public_token_hash` char(64) DEFAULT NULL AFTER `public_token`");
        $this->ensureColumn($db, 'amserp_procurement_vendors', 'token_expires_at',
            "ADD COLUMN `token_expires_at` datetime DEFAULT NULL AFTER `public_token_hash`");
        $this->ensureIndex($db, 'amserp_procurement_vendors', 'idx_ams_prc_vnd_token_hash',
            "ADD KEY `idx_ams_prc_vnd_token_hash` (`public_token_hash`)");

        $this->ensureColumn($db, 'amserp_procurement_returns', 'vendor_token_hash',
            "ADD COLUMN `vendor_token_hash` char(64) DEFAULT NULL AFTER `vendor_token`");
        $this->ensureColumn($db, 'amserp_procurement_returns', 'token_expires_at',
            "ADD COLUMN `token_expires_at` datetime DEFAULT NULL AFTER `vendor_token_hash`");
        $this->ensureIndex($db, 'amserp_procurement_returns', 'idx_ams_return_token_hash',
            "ADD KEY `idx_ams_return_token_hash` (`vendor_token_hash`)");

        // Shared public-portal base URL.
        $this->ensureColumn($db, 'amserp_email_settings', 'public_base_url',
            "ADD COLUMN `public_base_url` varchar(500) NULL AFTER `smtp_pass`");
    }

    protected function ensureProcurementTables($db)
    {
        $db->query("CREATE TABLE IF NOT EXISTS `amserp_vendors` (
          `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
          `brand_id` bigint UNSIGNED NOT NULL,
          `vendor_code` varchar(40) NOT NULL,
          `name` varchar(180) NOT NULL,
          `email` varchar(180) NOT NULL,
          `phone` varchar(40) DEFAULT NULL,
          `contact_person` varchar(120) DEFAULT NULL,
          `tax_id` varchar(80) DEFAULT NULL,
          `address` text,
          `bank_reference` varchar(180) DEFAULT NULL,
          `notes` text,
          `status` varchar(20) NOT NULL DEFAULT 'active',
          `created_at` datetime NOT NULL,
          `updated_at` datetime NOT NULL,
          `deleted` tinyint(1) NOT NULL DEFAULT 0,
          PRIMARY KEY (`id`),
          UNIQUE KEY `uniq_ams_vnd_code` (`brand_id`,`vendor_code`),
          KEY `idx_ams_vnd_brand` (`brand_id`),
          KEY `idx_ams_vnd_email` (`brand_id`,`email`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $db->query("CREATE TABLE IF NOT EXISTS `amserp_procurements` (
          `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
          `brand_id` bigint UNSIGNED NOT NULL,
          `procurement_no` varchar(40) NOT NULL,
          `asset_type` varchar(20) NOT NULL DEFAULT 'physical',
          `sourcing_method` varchar(30) NOT NULL DEFAULT 'competitive_rfq',
          `source_type` varchar(30) NOT NULL DEFAULT 'admin',
          `source_request_id` bigint UNSIGNED DEFAULT NULL,
          `source_request_no` varchar(80) DEFAULT NULL,
          `product_name` varchar(220) NOT NULL,
          `category` varchar(160) NOT NULL,
          `subcategory` varchar(160) DEFAULT NULL,
          `manufacturer` varchar(160) DEFAULT NULL,
          `model_name` varchar(160) DEFAULT NULL,
          `specifications` text,
          `quantity` int NOT NULL DEFAULT 1,
          `seat_count` int DEFAULT NULL,
          `received_qty` int NOT NULL DEFAULT 0,
          `currency` varchar(10) NOT NULL DEFAULT 'INR',
          `budget_amount` decimal(14,2) NOT NULL DEFAULT 0,
          `required_by` date DEFAULT NULL,
          `delivery_address` text,
          `delivery_contact` varchar(180) DEFAULT NULL,
          `billing_entity` varchar(220) DEFAULT NULL,
          `department_id` int UNSIGNED DEFAULT NULL,
          `department_name` varchar(160) DEFAULT NULL,
          `requester_user_id` int UNSIGNED DEFAULT NULL,
          `requester_name` varchar(180) DEFAULT NULL,
          `business_reason` text,
          `digital_plan_name` varchar(180) DEFAULT NULL,
          `digital_billing_cycle` varchar(40) DEFAULT NULL,
          `digital_subscription_ref` varchar(180) DEFAULT NULL,
          `digital_admin_email` varchar(180) DEFAULT NULL,
          `digital_start_date` date DEFAULT NULL,
          `digital_renewal_date` date DEFAULT NULL,
          `auto_renew` tinyint(1) NOT NULL DEFAULT 0,
          `activated_at` datetime DEFAULT NULL,
          `rfq_no` varchar(60) DEFAULT NULL,
          `rfq_response_deadline` date DEFAULT NULL,
          `rfq_terms` text,
          `selected_vendor_id` bigint UNSIGNED DEFAULT NULL,
          `selected_quotation_id` bigint UNSIGNED DEFAULT NULL,
          `approved_amount` decimal(14,2) NOT NULL DEFAULT 0,
          `current_finance_request_id` bigint UNSIGNED DEFAULT NULL,
          `current_finance_request_no` varchar(80) DEFAULT NULL,
          `finance_status` varchar(30) NOT NULL DEFAULT 'not_requested',
          `finance_comment` text,
          `current_po_id` bigint UNSIGNED DEFAULT NULL,
          `invoice_no` varchar(80) DEFAULT NULL,
          `invoice_amount` decimal(14,2) NOT NULL DEFAULT 0,
          `total_paid` decimal(14,2) NOT NULL DEFAULT 0,
          `return_adjustment_amount` decimal(14,2) NOT NULL DEFAULT 0,
          `net_payable_amount` decimal(14,2) NOT NULL DEFAULT 0,
          `outstanding_amount` decimal(14,2) NOT NULL DEFAULT 0,
          `status` varchar(40) NOT NULL DEFAULT 'draft',
          `stage` varchar(40) NOT NULL DEFAULT 'requirement',
          `close_reason` text,
          `closed_at` datetime DEFAULT NULL,
          `created_by_user_id` int UNSIGNED DEFAULT NULL,
          `created_by_name` varchar(180) DEFAULT NULL,
          `created_at` datetime NOT NULL,
          `updated_at` datetime NOT NULL,
          `deleted` tinyint(1) NOT NULL DEFAULT 0,
          PRIMARY KEY (`id`),
          UNIQUE KEY `uniq_ams_prc_no` (`brand_id`,`procurement_no`),
          KEY `idx_ams_prc_brand_status` (`brand_id`,`status`),
          KEY `idx_ams_prc_type` (`brand_id`,`asset_type`),
          KEY `idx_ams_prc_source_request` (`brand_id`,`source_request_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $db->query("CREATE TABLE IF NOT EXISTS `amserp_procurement_vendors` (
          `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
          `brand_id` bigint UNSIGNED NOT NULL,
          `procurement_id` bigint UNSIGNED NOT NULL,
          `vendor_id` bigint UNSIGNED NOT NULL,
          `rfq_no` varchar(60) DEFAULT NULL,
          `rfq_status` varchar(20) NOT NULL DEFAULT 'pending',
          `rfq_sent_at` datetime DEFAULT NULL,
          `rfq_error` varchar(500) DEFAULT NULL,
          `public_token` varchar(80) DEFAULT NULL,
          `public_token_hash` char(64) DEFAULT NULL,
          `public_url` varchar(500) DEFAULT NULL,
          `token_expires_at` datetime DEFAULT NULL,
          `response_status` varchar(20) NOT NULL DEFAULT 'not_sent',
          `quotation_submitted_at` datetime DEFAULT NULL,
          `created_at` datetime NOT NULL,
          `updated_at` datetime NOT NULL,
          PRIMARY KEY (`id`),
          UNIQUE KEY `uniq_ams_prc_vnd` (`procurement_id`,`vendor_id`),
          KEY `idx_ams_prc_vnd_case` (`procurement_id`),
          KEY `idx_ams_prc_vnd_token` (`public_token`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $db->query("CREATE TABLE IF NOT EXISTS `amserp_procurement_quotations` (
          `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
          `brand_id` bigint UNSIGNED NOT NULL,
          `procurement_id` bigint UNSIGNED NOT NULL,
          `vendor_id` bigint UNSIGNED NOT NULL,
          `quotation_no` varchar(60) NOT NULL,
          `vendor_quotation_ref` varchar(80) DEFAULT NULL,
          `quantity_quoted` int NOT NULL DEFAULT 1,
          `unit_price` decimal(14,2) NOT NULL DEFAULT 0,
          `subtotal_amount` decimal(14,2) NOT NULL DEFAULT 0,
          `discount_amount` decimal(14,2) NOT NULL DEFAULT 0,
          `tax_amount` decimal(14,2) NOT NULL DEFAULT 0,
          `freight_amount` decimal(14,2) NOT NULL DEFAULT 0,
          `total_amount` decimal(14,2) NOT NULL DEFAULT 0,
          `currency` varchar(10) NOT NULL DEFAULT 'INR',
          `delivery_days` int DEFAULT NULL,
          `payment_terms` varchar(255) DEFAULT NULL,
          `advance_percent` decimal(6,2) NOT NULL DEFAULT 0,
          `advance_amount` decimal(14,2) NOT NULL DEFAULT 0,
          `warranty_months` int NOT NULL DEFAULT 0,
          `warranty_terms` text,
          `return_policy` text,
          `replacement_policy` text,
          `valid_until` date DEFAULT NULL,
          `notes` text,
          `attachment_document_id` bigint UNSIGNED DEFAULT NULL,
          `submission_type` varchar(20) NOT NULL DEFAULT 'manual',
          `is_selected` tinyint(1) NOT NULL DEFAULT 0,
          `status` varchar(20) NOT NULL DEFAULT 'received',
          `received_at` datetime DEFAULT NULL,
          `created_at` datetime NOT NULL,
          `updated_at` datetime NOT NULL,
          `deleted` tinyint(1) NOT NULL DEFAULT 0,
          PRIMARY KEY (`id`),
          UNIQUE KEY `uniq_ams_prc_quote_no` (`brand_id`,`quotation_no`),
          KEY `idx_ams_prc_quote_case` (`procurement_id`),
          KEY `idx_ams_prc_quote_vendor` (`vendor_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $db->query("CREATE TABLE IF NOT EXISTS `amserp_purchase_orders` (
          `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
          `brand_id` bigint UNSIGNED NOT NULL,
          `procurement_id` bigint UNSIGNED NOT NULL,
          `vendor_id` bigint UNSIGNED NOT NULL,
          `quotation_id` bigint UNSIGNED NOT NULL,
          `po_no` varchar(60) NOT NULL,
          `amount` decimal(14,2) NOT NULL DEFAULT 0,
          `currency` varchar(10) NOT NULL DEFAULT 'INR',
          `billing_entity` varchar(220) DEFAULT NULL,
          `payment_terms` varchar(255) DEFAULT NULL,
          `advance_amount` decimal(14,2) NOT NULL DEFAULT 0,
          `balance_amount` decimal(14,2) NOT NULL DEFAULT 0,
          `delivery_address` text,
          `delivery_days` int DEFAULT NULL,
          `warranty_terms` text,
          `return_terms` text,
          `replacement_terms` text,
          `company_bank_name` varchar(160) DEFAULT NULL,
          `company_account_masked` varchar(80) DEFAULT NULL,
          `payment_instructions` text,
          `vendor_token` varchar(80) DEFAULT NULL,
          `vendor_token_hash` char(64) DEFAULT NULL,
          `token_expires_at` datetime DEFAULT NULL,
          `vendor_portal_url` varchar(500) DEFAULT NULL,
          `print_url` varchar(500) DEFAULT NULL,
          `vendor_accept_status` varchar(20) NOT NULL DEFAULT 'pending',
          `acknowledgement_no` varchar(80) DEFAULT NULL,
          `advance_invoice_no` varchar(80) DEFAULT NULL,
          `advance_invoice_amount` decimal(14,2) NOT NULL DEFAULT 0,
          `expected_delivery_date` date DEFAULT NULL,
          `rejection_reason` text,
          `status` varchar(20) NOT NULL DEFAULT 'draft',
          `sent_at` datetime DEFAULT NULL,
          `accepted_at` datetime DEFAULT NULL,
          `rejected_at` datetime DEFAULT NULL,
          `created_by_user_id` int UNSIGNED DEFAULT NULL,
          `created_at` datetime NOT NULL,
          `updated_at` datetime NOT NULL,
          `deleted` tinyint(1) NOT NULL DEFAULT 0,
          PRIMARY KEY (`id`),
          UNIQUE KEY `uniq_ams_po_no` (`brand_id`,`po_no`),
          KEY `idx_ams_po_case` (`procurement_id`),
          KEY `idx_ams_po_token` (`vendor_token`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $db->query("CREATE TABLE IF NOT EXISTS `amserp_procurement_finance_links` (
          `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
          `brand_id` bigint UNSIGNED NOT NULL,
          `procurement_id` bigint UNSIGNED NOT NULL,
          `po_id` bigint UNSIGNED DEFAULT NULL,
          `return_id` bigint UNSIGNED DEFAULT NULL,
          `purpose` varchar(30) NOT NULL,
          `erp_request_id` bigint UNSIGNED NOT NULL,
          `erp_request_no` varchar(80) NOT NULL,
          `amount` decimal(14,2) NOT NULL DEFAULT 0,
          `currency` varchar(10) NOT NULL DEFAULT 'INR',
          `status` varchar(30) NOT NULL DEFAULT 'pending',
          `finance_note` text,
          `receipt_document_id` bigint UNSIGNED DEFAULT NULL,
          `requested_at` datetime NOT NULL,
          `approved_at` datetime DEFAULT NULL,
          `paid_at` datetime DEFAULT NULL,
          `created_by_user_id` int UNSIGNED DEFAULT NULL,
          `created_at` datetime NOT NULL,
          `updated_at` datetime NOT NULL,
          PRIMARY KEY (`id`),
          KEY `idx_ams_pfin_case` (`procurement_id`),
          KEY `idx_ams_pfin_erp` (`erp_request_id`),
          KEY `idx_ams_pfin_purpose` (`purpose`,`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $db->query("CREATE TABLE IF NOT EXISTS `amserp_procurement_grns` (
          `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
          `brand_id` bigint UNSIGNED NOT NULL,
          `procurement_id` bigint UNSIGNED NOT NULL,
          `po_id` bigint UNSIGNED NOT NULL,
          `grn_no` varchar(60) NOT NULL,
          `delivery_date` date NOT NULL,
          `delivery_challan_no` varchar(80) DEFAULT NULL,
          `invoice_no` varchar(80) DEFAULT NULL,
          `invoice_amount` decimal(14,2) NOT NULL DEFAULT 0,
          `ordered_qty` int NOT NULL DEFAULT 0,
          `received_qty` int NOT NULL DEFAULT 0,
          `accepted_qty` int NOT NULL DEFAULT 0,
          `rejected_qty` int NOT NULL DEFAULT 0,
          `received_by` varchar(180) DEFAULT NULL,
          `condition_notes` text,
          `replacement_terms` text,
          `grn_type` varchar(30) NOT NULL DEFAULT 'purchase',
          `source_grn_id` bigint UNSIGNED DEFAULT NULL,
          `return_id` bigint UNSIGNED DEFAULT NULL,
          `status` varchar(30) NOT NULL DEFAULT 'accepted',
          `created_by_user_id` int UNSIGNED DEFAULT NULL,
          `created_at` datetime NOT NULL,
          `updated_at` datetime NOT NULL,
          `deleted` tinyint(1) NOT NULL DEFAULT 0,
          PRIMARY KEY (`id`),
          UNIQUE KEY `uniq_ams_grn_no` (`brand_id`,`grn_no`),
          KEY `idx_ams_grn_case` (`procurement_id`),
          KEY `idx_ams_grn_po` (`po_id`),
          KEY `idx_ams_grn_return` (`return_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $db->query("CREATE TABLE IF NOT EXISTS `amserp_procurement_payments` (
          `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
          `brand_id` bigint UNSIGNED NOT NULL,
          `procurement_id` bigint UNSIGNED NOT NULL,
          `po_id` bigint UNSIGNED NOT NULL,
          `payment_no` varchar(60) NOT NULL,
          `payment_type` varchar(30) NOT NULL,
          `amount` decimal(14,2) NOT NULL DEFAULT 0,
          `currency` varchar(10) NOT NULL DEFAULT 'INR',
          `payment_date` date NOT NULL,
          `payment_method` varchar(60) DEFAULT NULL,
          `payment_reference` varchar(160) DEFAULT NULL,
          `notes` text,
          `receipt_document_id` bigint UNSIGNED DEFAULT NULL,
          `recorded_by_user_id` int UNSIGNED DEFAULT NULL,
          `created_at` datetime NOT NULL,
          `updated_at` datetime NOT NULL,
          `deleted` tinyint(1) NOT NULL DEFAULT 0,
          PRIMARY KEY (`id`),
          UNIQUE KEY `uniq_ams_payment_no` (`brand_id`,`payment_no`),
          KEY `idx_ams_payment_case` (`procurement_id`),
          KEY `idx_ams_payment_po` (`po_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $db->query("CREATE TABLE IF NOT EXISTS `amserp_procurement_returns` (
          `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
          `brand_id` bigint UNSIGNED NOT NULL,
          `procurement_id` bigint UNSIGNED NOT NULL,
          `po_id` bigint UNSIGNED DEFAULT NULL,
          `grn_id` bigint UNSIGNED DEFAULT NULL,
          `return_no` varchar(60) NOT NULL,
          `return_type` varchar(30) NOT NULL,
          `prn_date` date DEFAULT NULL,
          `quantity` int DEFAULT NULL,
          `quantity_basis` varchar(30) NOT NULL DEFAULT 'rejected',
          `accepted_return_quantity` int NOT NULL DEFAULT 0,
          `rejected_return_quantity` int NOT NULL DEFAULT 0,
          `reason_code` varchar(40) DEFAULT NULL,
          `reason` text NOT NULL,
          `condition_status` varchar(40) DEFAULT NULL,
          `serial_numbers` text,
          `resolution` varchar(30) NOT NULL,
          `vendor_status` varchar(30) NOT NULL DEFAULT 'requested',
          `vendor_token` varchar(80) DEFAULT NULL,
          `vendor_token_hash` char(64) DEFAULT NULL,
          `token_expires_at` datetime DEFAULT NULL,
          `vendor_portal_url` varchar(500) DEFAULT NULL,
          `vendor_email_status` varchar(30) NOT NULL DEFAULT 'not_sent',
          `vendor_email_error` text,
          `vendor_email_sent_at` datetime DEFAULT NULL,
          `rma_no` varchar(100) DEFAULT NULL,
          `commercial_reference_type` varchar(30) DEFAULT NULL,
          `commercial_reference_no` varchar(160) DEFAULT NULL,
          `return_policy_snapshot` text,
          `replacement_policy_snapshot` text,
          `refund_amount` decimal(14,2) NOT NULL DEFAULT 0,
          `credit_amount` decimal(14,2) NOT NULL DEFAULT 0,
          `replacement_reference` varchar(160) DEFAULT NULL,
          `replacement_due_date` date DEFAULT NULL,
          `replacement_received_date` date DEFAULT NULL,
          `replacement_grn_id` bigint UNSIGNED DEFAULT NULL,
          `dispatch_date` date DEFAULT NULL,
          `dispatch_method` varchar(80) DEFAULT NULL,
          `dispatch_reference` varchar(160) DEFAULT NULL,
          `vendor_acknowledged_at` datetime DEFAULT NULL,
          `vendor_response_at` datetime DEFAULT NULL,
          `vendor_rejection_reason` text,
          `vendor_acknowledgement_no` varchar(100) DEFAULT NULL,
          `settled_on` date DEFAULT NULL,
          `settlement_reference` varchar(160) DEFAULT NULL,
          `resolution_notes` text,
          `resolved_quantity` int NOT NULL DEFAULT 0,
          `status` varchar(40) NOT NULL DEFAULT 'requested',
          `requested_at` datetime NOT NULL,
          `resolved_at` datetime DEFAULT NULL,
          `created_by_user_id` int UNSIGNED DEFAULT NULL,
          `created_at` datetime NOT NULL,
          `updated_at` datetime NOT NULL,
          `deleted` tinyint(1) NOT NULL DEFAULT 0,
          PRIMARY KEY (`id`),
          UNIQUE KEY `uniq_ams_return_no` (`brand_id`,`return_no`),
          KEY `idx_ams_return_case` (`procurement_id`),
          KEY `idx_ams_return_status` (`status`),
          KEY `idx_ams_return_vendor_token` (`vendor_token`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $db->query("CREATE TABLE IF NOT EXISTS `amserp_procurement_warranties` (
          `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
          `brand_id` bigint UNSIGNED NOT NULL,
          `procurement_id` bigint UNSIGNED NOT NULL,
          `po_id` bigint UNSIGNED DEFAULT NULL,
          `grn_id` bigint UNSIGNED DEFAULT NULL,
          `record_type` varchar(30) NOT NULL DEFAULT 'coverage',
          `warranty_type` varchar(80) DEFAULT NULL,
          `provider` varchar(180) DEFAULT NULL,
          `start_date` date DEFAULT NULL,
          `end_date` date DEFAULT NULL,
          `coverage` text,
          `claim_reference` varchar(120) DEFAULT NULL,
          `claim_status` varchar(40) DEFAULT NULL,
          `document_id` bigint UNSIGNED DEFAULT NULL,
          `notes` text,
          `created_at` datetime NOT NULL,
          `updated_at` datetime NOT NULL,
          `deleted` tinyint(1) NOT NULL DEFAULT 0,
          PRIMARY KEY (`id`),
          KEY `idx_ams_warranty_case` (`procurement_id`),
          KEY `idx_ams_warranty_claim` (`claim_reference`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $db->query("CREATE TABLE IF NOT EXISTS `amserp_procurement_documents` (
          `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
          `brand_id` bigint UNSIGNED NOT NULL,
          `procurement_id` bigint UNSIGNED NOT NULL,
          `po_id` bigint UNSIGNED DEFAULT NULL,
          `grn_id` bigint UNSIGNED DEFAULT NULL,
          `finance_link_id` bigint UNSIGNED DEFAULT NULL,
          `return_id` bigint UNSIGNED DEFAULT NULL,
          `entity_type` varchar(40) NOT NULL DEFAULT 'procurement',
          `entity_id` bigint UNSIGNED DEFAULT NULL,
          `doc_type` varchar(40) NOT NULL,
          `file_name` varchar(255) NOT NULL,
          `file_path` varchar(500) NOT NULL,
          `mime_type` varchar(120) DEFAULT NULL,
          `file_size` bigint UNSIGNED DEFAULT NULL,
          `source` varchar(20) NOT NULL DEFAULT 'admin',
          `uploaded_by_user_id` int UNSIGNED DEFAULT NULL,
          `uploaded_by_name` varchar(180) DEFAULT NULL,
          `created_at` datetime NOT NULL,
          `deleted` tinyint(1) NOT NULL DEFAULT 0,
          PRIMARY KEY (`id`),
          KEY `idx_ams_pdoc_case` (`procurement_id`),
          KEY `idx_ams_pdoc_po` (`po_id`),
          KEY `idx_ams_pdoc_type` (`doc_type`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $db->query("CREATE TABLE IF NOT EXISTS `amserp_procurement_events` (
          `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
          `brand_id` bigint UNSIGNED NOT NULL,
          `procurement_id` bigint UNSIGNED NOT NULL,
          `event_type` varchar(80) NOT NULL,
          `status` varchar(40) DEFAULT NULL,
          `actor_user_id` int UNSIGNED DEFAULT NULL,
          `actor_name` varchar(180) DEFAULT NULL,
          `payload_json` longtext,
          `created_at` datetime NOT NULL,
          PRIMARY KEY (`id`),
          KEY `idx_ams_pevt_case` (`procurement_id`),
          KEY `idx_ams_pevt_type` (`event_type`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $db->query("CREATE TABLE IF NOT EXISTS `amserp_email_settings` (
          `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
          `brand_id` bigint UNSIGNED NOT NULL,
          `from_name` varchar(180) DEFAULT NULL,
          `from_email` varchar(180) DEFAULT NULL,
          `smtp_host` varchar(180) DEFAULT NULL,
          `smtp_port` int UNSIGNED NOT NULL DEFAULT 587,
          `smtp_crypto` varchar(20) DEFAULT 'tls',
          `smtp_user` varchar(180) DEFAULT NULL,
          `smtp_pass` varchar(255) DEFAULT NULL,
          `public_base_url` varchar(500) DEFAULT NULL,
          `updated_by_user_id` int UNSIGNED DEFAULT NULL,
          `created_at` datetime NOT NULL,
          `updated_at` datetime NOT NULL,
          PRIMARY KEY (`id`),
          UNIQUE KEY `uniq_ams_email_brand` (`brand_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $db->query("CREATE TABLE IF NOT EXISTS `amserp_branding_settings` (
          `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
          `brand_id` bigint UNSIGNED NOT NULL,
          `company_name` varchar(180) DEFAULT NULL,
          `logo_path` varchar(500) DEFAULT NULL,
          `updated_by_user_id` int UNSIGNED DEFAULT NULL,
          `created_at` datetime NOT NULL,
          `updated_at` datetime NOT NULL,
          PRIMARY KEY (`id`),
          UNIQUE KEY `uniq_ams_branding_brand` (`brand_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    /**
     * Maintenance schedules, renewal requests, and configurable lifecycle policies.
     * Non-destructive â€” CREATE IF NOT EXISTS only.
     */
    protected function ensureLifecycleTables($db)
    {
        $db->query("CREATE TABLE IF NOT EXISTS `amserp_maintenance_schedules` (
          `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
          `brand_id` bigint UNSIGNED NOT NULL,
          `registration_id` bigint UNSIGNED NOT NULL,
          `display_asset_id` varchar(80) NOT NULL,
          `asset_name` varchar(220) DEFAULT NULL,
          `department_id` int UNSIGNED DEFAULT NULL,
          `department_name` varchar(160) DEFAULT NULL,
          `location_name` varchar(180) DEFAULT NULL,
          `maintenance_type` varchar(40) NOT NULL DEFAULT 'preventive',
          `frequency` varchar(40) NOT NULL DEFAULT 'quarterly',
          `interval_days` int UNSIGNED DEFAULT NULL,
          `provider` varchar(180) DEFAULT NULL,
          `responsible_user_id` int UNSIGNED DEFAULT NULL,
          `responsible_name` varchar(180) DEFAULT NULL,
          `checklist_json` longtext,
          `estimated_duration_hours` decimal(8,2) DEFAULT NULL,
          `last_maintenance_at` date DEFAULT NULL,
          `next_scheduled_at` date DEFAULT NULL,
          `due_status` varchar(40) NOT NULL DEFAULT 'upcoming',
          `status` varchar(40) NOT NULL DEFAULT 'active',
          `notes` text,
          `created_by_user_id` int UNSIGNED DEFAULT NULL,
          `updated_by_user_id` int UNSIGNED DEFAULT NULL,
          `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
          `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          `deleted` tinyint(1) NOT NULL DEFAULT 0,
          PRIMARY KEY (`id`),
          KEY `idx_ams_ms_brand` (`brand_id`),
          KEY `idx_ams_ms_reg` (`registration_id`),
          KEY `idx_ams_ms_next` (`next_scheduled_at`),
          KEY `idx_ams_ms_due` (`due_status`),
          KEY `idx_ams_ms_asset` (`display_asset_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $db->query("CREATE TABLE IF NOT EXISTS `amserp_renewal_requests` (
          `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
          `brand_id` bigint UNSIGNED NOT NULL,
          `renewal_no` varchar(40) NOT NULL,
          `renewal_type` varchar(40) NOT NULL DEFAULT 'digital',
          `registration_id` bigint UNSIGNED NOT NULL,
          `display_asset_id` varchar(80) NOT NULL,
          `asset_name` varchar(220) DEFAULT NULL,
          `asset_nature` enum('physical','digital') NOT NULL DEFAULT 'digital',
          `department_id` int UNSIGNED DEFAULT NULL,
          `department_name` varchar(160) DEFAULT NULL,
          `assigned_user_id` int UNSIGNED DEFAULT NULL,
          `assigned_user_name` varchar(180) DEFAULT NULL,
          `product_plan` varchar(220) DEFAULT NULL,
          `provider` varchar(180) DEFAULT NULL,
          `current_expiry` date DEFAULT NULL,
          `requested_expiry` date DEFAULT NULL,
          `renewal_duration` varchar(80) DEFAULT NULL,
          `estimated_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
          `actual_amount` decimal(14,2) DEFAULT NULL,
          `currency` varchar(10) NOT NULL DEFAULT 'INR',
          `auto_renewal` tinyint(1) NOT NULL DEFAULT 0,
          `status` varchar(40) NOT NULL DEFAULT 'upcoming',
          `finance_status` varchar(40) NOT NULL DEFAULT 'not_required',
          `payment_status` varchar(40) NOT NULL DEFAULT 'not_started',
          `erp_finance_request_id` bigint UNSIGNED DEFAULT NULL,
          `erp_finance_request_no` varchar(60) DEFAULT NULL,
          `procurement_id` bigint UNSIGNED DEFAULT NULL,
          `details_json` longtext,
          `history_json` longtext,
          `rejection_reason` text,
          `rejected_by_user_id` int UNSIGNED DEFAULT NULL,
          `rejected_at` datetime DEFAULT NULL,
          `completed_at` datetime DEFAULT NULL,
          `created_by_user_id` int UNSIGNED DEFAULT NULL,
          `updated_by_user_id` int UNSIGNED DEFAULT NULL,
          `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
          `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          `deleted` tinyint(1) NOT NULL DEFAULT 0,
          PRIMARY KEY (`id`),
          UNIQUE KEY `uniq_ams_ren_no` (`brand_id`,`renewal_no`),
          KEY `idx_ams_ren_brand` (`brand_id`),
          KEY `idx_ams_ren_reg` (`registration_id`),
          KEY `idx_ams_ren_status` (`status`),
          KEY `idx_ams_ren_expiry` (`current_expiry`),
          KEY `idx_ams_ren_asset` (`display_asset_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $db->query("CREATE TABLE IF NOT EXISTS `amserp_lifecycle_policies` (
          `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
          `brand_id` bigint UNSIGNED NOT NULL,
          `policy_key` varchar(80) NOT NULL,
          `policy_value` varchar(255) NOT NULL,
          `updated_by_user_id` int UNSIGNED DEFAULT NULL,
          `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          UNIQUE KEY `uniq_ams_life_pol` (`brand_id`,`policy_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->ensureAssetDocumentsTable($db);

        // Scheduled-maintenance enhancements.
        $this->ensureColumn($db, 'amserp_maintenance_schedules', 'maintenance_required',
            'ADD COLUMN `maintenance_required` tinyint(1) NOT NULL DEFAULT 1 AFTER `maintenance_type`');
        $this->ensureColumn($db, 'amserp_maintenance_schedules', 'start_date',
            'ADD COLUMN `start_date` date DEFAULT NULL AFTER `interval_days`');
        $this->ensureColumn($db, 'amserp_maintenance_schedules', 'reminder_days',
            'ADD COLUMN `reminder_days` int UNSIGNED NOT NULL DEFAULT 7 AFTER `next_scheduled_at`');
        $this->ensureColumn($db, 'amserp_maintenance_schedules', 'estimated_cost',
            'ADD COLUMN `estimated_cost` decimal(14,2) NOT NULL DEFAULT 0.00 AFTER `estimated_duration_hours`');
        $this->ensureColumn($db, 'amserp_maintenance_schedules', 'instructions',
            'ADD COLUMN `instructions` text AFTER `notes`');
        $this->ensureColumn($db, 'amserp_maintenance_schedules', 'source',
            'ADD COLUMN `source` varchar(40) NOT NULL DEFAULT \'admin\' AFTER `instructions`');

        $db->query("CREATE TABLE IF NOT EXISTS `amserp_maintenance_cycles` (
          `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
          `brand_id` bigint UNSIGNED NOT NULL,
          `cycle_no` varchar(40) NOT NULL,
          `schedule_id` bigint UNSIGNED NOT NULL,
          `registration_id` bigint UNSIGNED NOT NULL,
          `display_asset_id` varchar(80) NOT NULL,
          `asset_name` varchar(220) DEFAULT NULL,
          `asset_nature` varchar(20) NOT NULL DEFAULT 'physical',
          `due_date` date NOT NULL,
          `scheduled_for` date DEFAULT NULL,
          `status` varchar(40) NOT NULL DEFAULT 'upcoming',
          `provider` varchar(180) DEFAULT NULL,
          `technician_name` varchar(180) DEFAULT NULL,
          `technician_contact` varchar(180) DEFAULT NULL,
          `work_performed` text,
          `parts_replaced` text,
          `checklist_json` longtext,
          `checklist_result` varchar(80) DEFAULT NULL,
          `asset_condition` varchar(80) DEFAULT NULL,
          `estimated_cost` decimal(14,2) NOT NULL DEFAULT 0.00,
          `actual_cost` decimal(14,2) DEFAULT NULL,
          `tax_amount` decimal(14,2) DEFAULT NULL,
          `total_amount` decimal(14,2) DEFAULT NULL,
          `currency` varchar(10) NOT NULL DEFAULT 'INR',
          `invoice_no` varchar(120) DEFAULT NULL,
          `documents_json` longtext,
          `finance_status` varchar(40) NOT NULL DEFAULT 'not_required',
          `erp_finance_request_id` bigint UNSIGNED DEFAULT NULL,
          `erp_finance_request_no` varchar(60) DEFAULT NULL,
          `completion_notes` text,
          `next_maintenance_date` date DEFAULT NULL,
          `started_at` datetime DEFAULT NULL,
          `completed_at` datetime DEFAULT NULL,
          `history_json` longtext,
          `details_json` longtext,
          `created_by_user_id` int UNSIGNED DEFAULT NULL,
          `updated_by_user_id` int UNSIGNED DEFAULT NULL,
          `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
          `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          `deleted` tinyint(1) NOT NULL DEFAULT 0,
          PRIMARY KEY (`id`),
          UNIQUE KEY `uniq_ams_mc_cycle` (`brand_id`,`cycle_no`),
          UNIQUE KEY `uniq_ams_mc_due` (`brand_id`,`registration_id`,`due_date`),
          KEY `idx_ams_mc_brand` (`brand_id`),
          KEY `idx_ams_mc_sched` (`schedule_id`),
          KEY `idx_ams_mc_status` (`status`),
          KEY `idx_ams_mc_due` (`due_date`),
          KEY `idx_ams_mc_asset` (`display_asset_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->ensureColumn($db, 'amserp_maintenance_cycles', 'asset_nature',
            "ADD COLUMN `asset_nature` varchar(20) NOT NULL DEFAULT 'physical' AFTER `asset_name`");

        $db->query("CREATE TABLE IF NOT EXISTS `amserp_finance_handoffs` (
          `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
          `brand_id` bigint UNSIGNED NOT NULL,
          `source_type` varchar(40) NOT NULL,
          `source_id` bigint UNSIGNED NOT NULL,
          `idempotency_key` varchar(120) NOT NULL,
          `erp_request_id` bigint UNSIGNED DEFAULT NULL,
          `erp_request_no` varchar(60) DEFAULT NULL,
          `status` varchar(40) NOT NULL DEFAULT 'sent',
          `amount` decimal(14,2) NOT NULL DEFAULT 0.00,
          `currency` varchar(10) NOT NULL DEFAULT 'INR',
          `payload_json` longtext,
          `submitted_at` datetime DEFAULT NULL,
          `submitted_by_user_id` int UNSIGNED DEFAULT NULL,
          `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
          `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          UNIQUE KEY `uniq_ams_fin_handoff` (`brand_id`,`idempotency_key`),
          KEY `idx_ams_fin_src` (`brand_id`,`source_type`,`source_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Renewal source / raise-for columns.
        $this->ensureColumn($db, 'amserp_renewal_requests', 'request_source',
            'ADD COLUMN `request_source` varchar(40) NOT NULL DEFAULT \'staff_request\' AFTER `renewal_type`');
        $this->ensureColumn($db, 'amserp_renewal_requests', 'raised_by_user_id',
            'ADD COLUMN `raised_by_user_id` int UNSIGNED DEFAULT NULL AFTER `assigned_user_name`');
        $this->ensureColumn($db, 'amserp_renewal_requests', 'raised_by_name',
            'ADD COLUMN `raised_by_name` varchar(180) DEFAULT NULL AFTER `raised_by_user_id`');
        $this->ensureColumn($db, 'amserp_renewal_requests', 'raised_for_user_id',
            'ADD COLUMN `raised_for_user_id` int UNSIGNED DEFAULT NULL AFTER `raised_by_name`');
        $this->ensureColumn($db, 'amserp_renewal_requests', 'raised_for_name',
            'ADD COLUMN `raised_for_name` varchar(180) DEFAULT NULL AFTER `raised_for_user_id`');
        $this->ensureColumn($db, 'amserp_renewal_requests', 'lead_user_id',
            'ADD COLUMN `lead_user_id` int UNSIGNED DEFAULT NULL AFTER `raised_for_name`');
        $this->ensureColumn($db, 'amserp_renewal_requests', 'cycle_key',
            'ADD COLUMN `cycle_key` varchar(120) DEFAULT NULL AFTER `lead_user_id`');
        $this->ensureColumn($db, 'amserp_renewal_requests', 'defer_until',
            'ADD COLUMN `defer_until` date DEFAULT NULL AFTER `cycle_key`');
        $this->ensureColumn($db, 'amserp_renewal_requests', 'tax_amount',
            'ADD COLUMN `tax_amount` decimal(14,2) DEFAULT NULL AFTER `actual_amount`');
        $this->ensureColumn($db, 'amserp_renewal_requests', 'total_amount',
            'ADD COLUMN `total_amount` decimal(14,2) DEFAULT NULL AFTER `tax_amount`');
        $this->ensureIndex($db, 'amserp_renewal_requests', 'idx_ams_ren_cycle',
            'ADD KEY `idx_ams_ren_cycle` (`brand_id`,`registration_id`,`current_expiry`)');

        // Seed configurable approval / alert windows (never hardcode in business logic).
        $defaults = array(
            'department_approval_limit' => '5000',
            'finance_approval_limit' => '25000',
            'procurement_required_above' => '100000',
            'quotation_count_required' => '2',
            'renewal_alert_days' => '60,30,15,7',
            'maintenance_alert_days' => '60,30,15,7',
            'warranty_alert_days' => '60,30,15,7',
        );
        $now = date('Y-m-d H:i:s');
        foreach ($defaults as $key => $value) {
            try {
                $exists = $db->table('amserp_lifecycle_policies')
                    ->where('brand_id', 1)
                    ->where('policy_key', $key)
                    ->countAllResults();
                if ((int) $exists === 0) {
                    $db->table('amserp_lifecycle_policies')->insert(array(
                        'brand_id' => 1,
                        'policy_key' => $key,
                        'policy_value' => $value,
                        'updated_at' => $now,
                    ));
                }
            } catch (\Throwable $e) {
                // Ignore seed failures on fresh installs without brand 1.
            }
        }
    }

    /**
     * Idempotent documents ledger. Safe to call from document list/upload on production
     * when SchemaInstaller::ensure() was never run after deploy.
     *
     * @param object|null $db
     * @return bool
     */
    public function ensureAssetDocumentsTable($db = null)
    {
        static $done = false;
        if ($done) {
            return true;
        }
        try {
            if ($db === null) {
                $cfg = new AssetManagement_Database();
                $db = Database::connect($cfg->asset_management, false);
            }
            $db->query("CREATE TABLE IF NOT EXISTS `amserp_asset_documents` (
              `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
              `brand_id` bigint UNSIGNED NOT NULL,
              `registration_id` bigint UNSIGNED NOT NULL,
              `display_asset_id` varchar(80) NOT NULL,
              `doc_type` varchar(40) NOT NULL DEFAULT 'other',
              `file_name` varchar(220) NOT NULL,
              `stored_name` varchar(220) NOT NULL,
              `relative_path` varchar(500) NOT NULL,
              `mime_type` varchar(120) DEFAULT NULL,
              `file_size` int UNSIGNED DEFAULT NULL,
              `notes` varchar(500) DEFAULT NULL,
              `ops_ticket_id` bigint UNSIGNED DEFAULT NULL,
              `source` varchar(40) NOT NULL DEFAULT 'manual',
              `source_id` bigint UNSIGNED DEFAULT NULL,
              `uploaded_by_user_id` int UNSIGNED DEFAULT NULL,
              `uploaded_by_name` varchar(180) DEFAULT NULL,
              `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `deleted` tinyint(1) NOT NULL DEFAULT 0,
              PRIMARY KEY (`id`),
              KEY `idx_ams_adoc_brand` (`brand_id`),
              KEY `idx_ams_adoc_reg` (`registration_id`),
              KEY `idx_ams_adoc_asset` (`display_asset_id`),
              KEY `idx_ams_adoc_type` (`doc_type`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $this->ensureColumn($db, 'amserp_asset_documents', 'source',
                "ADD COLUMN `source` varchar(40) NOT NULL DEFAULT 'manual' AFTER `ops_ticket_id`");
            $this->ensureColumn($db, 'amserp_asset_documents', 'source_id',
                'ADD COLUMN `source_id` bigint UNSIGNED DEFAULT NULL AFTER `source`');
            $this->ensureColumn($db, 'amserp_asset_documents', 'deleted',
                'ADD COLUMN `deleted` tinyint(1) NOT NULL DEFAULT 0');
            $this->ensureIndex($db, 'amserp_asset_documents', 'idx_ams_adoc_source',
                'ADD KEY `idx_ams_adoc_source` (`brand_id`,`source`,`source_id`)');
            $this->ensureIndex($db, 'amserp_asset_documents', 'idx_ams_adoc_created',
                'ADD KEY `idx_ams_adoc_created` (`brand_id`,`registration_id`,`created_at`)');
            $this->ensureIndex($db, 'amserp_asset_documents', 'idx_ams_adoc_path',
                'ADD KEY `idx_ams_adoc_path` (`brand_id`,`relative_path`(191))');
            $done = true;
            return true;
        } catch (\Throwable $e) {
            log_message('error', 'AMS ensureAssetDocumentsTable: {message}', array('message' => $e->getMessage()));
            return false;
        }
    }

    protected function ensureColumn($db, $table, $column, $alterFragment)
    {
        try {
            $rows = $db->query("SHOW COLUMNS FROM `{$table}` LIKE " . $db->escape($column))->getResultArray();
            if ($rows) {
                return;
            }
            $db->query("ALTER TABLE `{$table}` {$alterFragment}");
        } catch (\Throwable $e) {
            log_message('error', 'AMS SchemaInstaller ensureColumn {table}.{column}: {message}', array(
                'table' => $table,
                'column' => $column,
                'message' => $e->getMessage(),
            ));
        }
    }

    protected function ensureIndex($db, $table, $indexName, $alterFragment)
    {
        try {
            $rows = $db->query("SHOW INDEX FROM `{$table}` WHERE Key_name = " . $db->escape($indexName))->getResultArray();
            if ($rows) {
                return;
            }
            $db->query("ALTER TABLE `{$table}` {$alterFragment}");
        } catch (\Throwable $e) {
            log_message('error', 'AMS SchemaInstaller ensureIndex {table}.{index}: {message}', array(
                'table' => $table,
                'index' => $indexName,
                'message' => $e->getMessage(),
            ));
        }
    }

    public function ensureRequestEnhancements($db = null)
    {
        try {
            if ($db === null) {
                $cfg = new AssetManagement_Database();
                $db = Database::connect($cfg->asset_management, false);
            }

            // Local AMS source-of-truth for Staff/Lead/Manager <-> Asset Admin requests.
            // No normal staff/admin request is created in erp_db.
            $db->query("CREATE TABLE IF NOT EXISTS `amserp_asset_requests` (
              `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
              `brand_id` bigint UNSIGNED NOT NULL,
              `branch_id` bigint UNSIGNED DEFAULT NULL,
              `department_id` bigint UNSIGNED DEFAULT NULL,
              `request_no` varchar(80) NOT NULL,
              `request_title` varchar(220) NOT NULL DEFAULT '',
              `request_description` text,
              `request_type` varchar(100) NOT NULL DEFAULT 'asset_request',
              `request_category` varchar(100) DEFAULT NULL,
              `source_module` varchar(80) NOT NULL DEFAULT 'asset_management',
              `source_reference_type` varchar(120) DEFAULT 'asset_request',
              `source_reference_id` bigint UNSIGNED DEFAULT NULL,
              `source_reference_no` varchar(120) DEFAULT NULL,
              `target_module` varchar(80) DEFAULT NULL,
              `target_reference_type` varchar(120) DEFAULT NULL,
              `target_reference_id` bigint UNSIGNED DEFAULT NULL,
              `target_reference_no` varchar(120) DEFAULT NULL,
              `workflow_instance_id` bigint UNSIGNED DEFAULT NULL,
              `requested_by_user_id` bigint UNSIGNED DEFAULT NULL,
              `assigned_to_user_id` bigint UNSIGNED DEFAULT NULL,
              `assigned_role_id` bigint UNSIGNED DEFAULT NULL,
              `priority` varchar(30) NOT NULL DEFAULT 'normal',
              `request_status` varchar(60) NOT NULL DEFAULT 'draft',
              `approval_status` varchar(60) NOT NULL DEFAULT 'pending',
              `fulfillment_status` varchar(60) NOT NULL DEFAULT 'not_started',
              `required_date` date DEFAULT NULL,
              `needed_by_date` date DEFAULT NULL,
              `submitted_at` datetime DEFAULT NULL,
              `approved_at` datetime DEFAULT NULL,
              `rejected_at` datetime DEFAULT NULL,
              `closed_at` datetime DEFAULT NULL,
              `cancelled_at` datetime DEFAULT NULL,
              `total_estimated_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
              `currency_code` varchar(10) NOT NULL DEFAULT 'INR',
              `request_payload_json` longtext,
              `response_payload_json` longtext,
              `meta_json` longtext,
              `status` varchar(20) NOT NULL DEFAULT 'active',
              `created_by_user_id` bigint UNSIGNED DEFAULT NULL,
              `updated_by_user_id` bigint UNSIGNED DEFAULT NULL,
              `requested_by_tag_uid` varchar(80) DEFAULT NULL,
              `purpose` text,
              `payment_status` varchar(60) NOT NULL DEFAULT 'not_required',
              `requester_user_id` bigint UNSIGNED NOT NULL DEFAULT 0,
              `requester_external_user_id` bigint UNSIGNED NOT NULL DEFAULT 0,
              `requester_name` varchar(191) NOT NULL DEFAULT '',
              `requester_email` varchar(191) NOT NULL DEFAULT '',
              `employee_code` varchar(100) NOT NULL DEFAULT '',
              `department_name` varchar(191) NOT NULL DEFAULT '',
              `branch_name` varchar(191) NOT NULL DEFAULT '',
              `asset_type` varchar(30) NOT NULL DEFAULT 'physical',
              `asset_category` varchar(120) NOT NULL DEFAULT '',
              `asset_name` varchar(191) NOT NULL DEFAULT '',
              `asset_details` text,
              `quantity` int UNSIGNED NOT NULL DEFAULT 1,
              `required_by` date DEFAULT NULL,
              `usage_location` varchar(191) NOT NULL DEFAULT '',
              `digital_access_type` varchar(100) NOT NULL DEFAULT '',
              `digital_duration` varchar(100) NOT NULL DEFAULT '',
              `business_justification` text,
              `admin_comment` text,
              `reviewed_by_user_id` bigint UNSIGNED NOT NULL DEFAULT 0,
              `reviewed_by_name` varchar(191) NOT NULL DEFAULT '',
              `reviewed_at` datetime DEFAULT NULL,
              `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at` datetime DEFAULT NULL,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_ams_request_no` (`brand_id`,`request_no`),
              KEY `idx_ams_req_actor` (`brand_id`,`requested_by_user_id`,`created_at`),
              KEY `idx_ams_req_status2` (`brand_id`,`request_status`,`created_at`),
              KEY `idx_ams_req_type2` (`brand_id`,`request_type`,`request_category`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            // Upgrade the legacy amserp_asset_requests shape in place.
            $columns = array(
                'request_title' => "ADD COLUMN `request_title` varchar(220) NOT NULL DEFAULT '' AFTER `request_no`",
                'request_description' => "ADD COLUMN `request_description` text NULL AFTER `request_title`",
                'request_type' => "ADD COLUMN `request_type` varchar(100) NOT NULL DEFAULT 'asset_request' AFTER `request_description`",
                'request_category' => "ADD COLUMN `request_category` varchar(100) NULL AFTER `request_type`",
                'source_module' => "ADD COLUMN `source_module` varchar(80) NOT NULL DEFAULT 'asset_management' AFTER `request_category`",
                'source_reference_type' => "ADD COLUMN `source_reference_type` varchar(120) NULL DEFAULT 'asset_request' AFTER `source_module`",
                'source_reference_id' => "ADD COLUMN `source_reference_id` bigint UNSIGNED NULL AFTER `source_reference_type`",
                'source_reference_no' => "ADD COLUMN `source_reference_no` varchar(120) NULL AFTER `source_reference_id`",
                'target_module' => "ADD COLUMN `target_module` varchar(80) NULL AFTER `source_reference_no`",
                'target_reference_type' => "ADD COLUMN `target_reference_type` varchar(120) NULL AFTER `target_module`",
                'target_reference_id' => "ADD COLUMN `target_reference_id` bigint UNSIGNED NULL AFTER `target_reference_type`",
                'target_reference_no' => "ADD COLUMN `target_reference_no` varchar(120) NULL AFTER `target_reference_id`",
                'workflow_instance_id' => "ADD COLUMN `workflow_instance_id` bigint UNSIGNED NULL AFTER `target_reference_no`",
                'requested_by_user_id' => "ADD COLUMN `requested_by_user_id` bigint UNSIGNED NULL AFTER `workflow_instance_id`",
                'assigned_to_user_id' => "ADD COLUMN `assigned_to_user_id` bigint UNSIGNED NULL AFTER `requested_by_user_id`",
                'assigned_role_id' => "ADD COLUMN `assigned_role_id` bigint UNSIGNED NULL AFTER `assigned_to_user_id`",
                'request_status' => "ADD COLUMN `request_status` varchar(60) NOT NULL DEFAULT 'draft' AFTER `priority`",
                'required_date' => "ADD COLUMN `required_date` date NULL AFTER `fulfillment_status`",
                'needed_by_date' => "ADD COLUMN `needed_by_date` date NULL AFTER `required_date`",
                'approved_at' => "ADD COLUMN `approved_at` datetime NULL AFTER `submitted_at`",
                'rejected_at' => "ADD COLUMN `rejected_at` datetime NULL AFTER `approved_at`",
                'closed_at' => "ADD COLUMN `closed_at` datetime NULL AFTER `rejected_at`",
                'cancelled_at' => "ADD COLUMN `cancelled_at` datetime NULL AFTER `closed_at`",
                'total_estimated_amount' => "ADD COLUMN `total_estimated_amount` decimal(15,2) NOT NULL DEFAULT 0.00 AFTER `cancelled_at`",
                'currency_code' => "ADD COLUMN `currency_code` varchar(10) NOT NULL DEFAULT 'INR' AFTER `total_estimated_amount`",
                'request_payload_json' => "ADD COLUMN `request_payload_json` longtext NULL AFTER `currency_code`",
                'response_payload_json' => "ADD COLUMN `response_payload_json` longtext NULL AFTER `request_payload_json`",
                'meta_json' => "ADD COLUMN `meta_json` longtext NULL AFTER `response_payload_json`",
                'created_by_user_id' => "ADD COLUMN `created_by_user_id` bigint UNSIGNED NULL AFTER `status`",
                'updated_by_user_id' => "ADD COLUMN `updated_by_user_id` bigint UNSIGNED NULL AFTER `created_by_user_id`",
                'requested_by_tag_uid' => "ADD COLUMN `requested_by_tag_uid` varchar(80) NULL AFTER `updated_by_user_id`",
                'purpose' => "ADD COLUMN `purpose` text NULL AFTER `requested_by_tag_uid`",
                'payment_status' => "ADD COLUMN `payment_status` varchar(60) NOT NULL DEFAULT 'not_required' AFTER `purpose`"
            );
            foreach ($columns as $column => $alter) {
                $this->ensureColumn($db, 'amserp_asset_requests', $column, $alter);
            }

            // Legacy installs created branch_id/department_id as NOT NULL.
            // Staff requests often have no branch/department yet; allow NULL.
            try {
                $db->query("ALTER TABLE `amserp_asset_requests`
                    MODIFY `branch_id` bigint UNSIGNED NULL DEFAULT NULL,
                    MODIFY `department_id` bigint UNSIGNED NULL DEFAULT NULL");
            } catch (\Throwable $e) {
                try {
                    log_message('error', 'AMS request branch/department nullability upgrade failed: {message}', array(
                        'message' => $e->getMessage()
                    ));
                } catch (\Throwable $ignored) {
                }
            }

            // Legacy table used status=draft/submitted/etc. Move that state to request_status;
            // status is now only the row lifecycle flag used by the model.
            $db->query("UPDATE `amserp_asset_requests`
                        SET `request_status` = `status`
                        WHERE `status` IN ('draft','submitted','under_review','approved','processing','completed','closed','cancelled','rejected')
                          AND (`request_status` IS NULL OR `request_status` = '' OR `request_status` = 'draft')");
            $db->query("UPDATE `amserp_asset_requests`
                        SET `requested_by_user_id` = `requester_user_id`
                        WHERE (`requested_by_user_id` IS NULL OR `requested_by_user_id` = 0) AND `requester_user_id` > 0");
            $db->query("UPDATE `amserp_asset_requests` SET `status`='active'
                        WHERE `status` IS NULL OR `status` NOT IN ('active','inactive','archived','deleted')");
            $db->query("ALTER TABLE `amserp_asset_requests`
                        MODIFY `request_no` varchar(80) NOT NULL,
                        MODIFY `status` varchar(20) NOT NULL DEFAULT 'active',
                        CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

            $db->query("CREATE TABLE IF NOT EXISTS `amserp_asset_request_items` (
              `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
              `request_id` bigint UNSIGNED NOT NULL,
              `brand_id` bigint UNSIGNED DEFAULT NULL,
              `line_no` int UNSIGNED NOT NULL DEFAULT 1,
              `item_source_module` varchar(80) DEFAULT NULL,
              `item_reference_type` varchar(120) DEFAULT NULL,
              `item_reference_id` bigint UNSIGNED DEFAULT NULL,
              `item_code` varchar(100) DEFAULT NULL,
              `item_name` varchar(255) NOT NULL,
              `item_description` text,
              `category_id` bigint UNSIGNED DEFAULT NULL,
              `unit_id` bigint UNSIGNED DEFAULT NULL,
              `unit_name` varchar(80) DEFAULT NULL,
              `requested_qty` decimal(15,3) NOT NULL DEFAULT 0.000,
              `approved_qty` decimal(15,3) NOT NULL DEFAULT 0.000,
              `available_qty` decimal(15,3) NOT NULL DEFAULT 0.000,
              `reserved_qty` decimal(15,3) NOT NULL DEFAULT 0.000,
              `issued_qty` decimal(15,3) NOT NULL DEFAULT 0.000,
              `shortage_qty` decimal(15,3) NOT NULL DEFAULT 0.000,
              `estimated_unit_price` decimal(15,2) NOT NULL DEFAULT 0.00,
              `estimated_total` decimal(15,2) NOT NULL DEFAULT 0.00,
              `currency_code` varchar(10) NOT NULL DEFAULT 'INR',
              `item_status` varchar(60) NOT NULL DEFAULT 'pending',
              `item_snapshot_json` longtext,
              `status` varchar(20) NOT NULL DEFAULT 'active',
              `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at` datetime DEFAULT NULL,
              `erp_request_id` bigint UNSIGNED DEFAULT NULL,
              `item_type` varchar(60) DEFAULT 'asset',
              `asset_tag_uid` varchar(80) DEFAULT NULL,
              `user_tag_uid` varchar(80) DEFAULT NULL,
              `quantity` decimal(15,4) NOT NULL DEFAULT 1.0000,
              `uom` varchar(30) DEFAULT 'NOS',
              `line_status` varchar(60) DEFAULT 'pending',
              `line_payload_json` longtext,
              PRIMARY KEY (`id`),
              KEY `idx_ams_req_item_req` (`request_id`,`line_no`,`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $db->query("CREATE TABLE IF NOT EXISTS `amserp_asset_request_events` (
              `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
              `request_id` bigint UNSIGNED NOT NULL,
              `brand_id` bigint UNSIGNED DEFAULT NULL,
              `event_key` varchar(160) NOT NULL,
              `event_title` varchar(220) DEFAULT NULL,
              `event_note` text,
              `old_request_status` varchar(60) DEFAULT NULL,
              `new_request_status` varchar(60) DEFAULT NULL,
              `old_approval_status` varchar(60) DEFAULT NULL,
              `new_approval_status` varchar(60) DEFAULT NULL,
              `event_payload_json` longtext,
              `created_by_module` varchar(80) DEFAULT NULL,
              `created_by_user_id` bigint UNSIGNED DEFAULT NULL,
              `erp_request_id` bigint UNSIGNED DEFAULT NULL,
              `event_type` varchar(160) DEFAULT NULL,
              `old_status` varchar(60) DEFAULT NULL,
              `new_status` varchar(60) DEFAULT NULL,
              `actor_module` varchar(80) DEFAULT NULL,
              `actor_user_id` bigint UNSIGNED DEFAULT NULL,
              `status` varchar(20) NOT NULL DEFAULT 'active',
              `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              KEY `idx_ams_req_evt_req` (`request_id`,`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            // Compatibility aliases used by existing reports and timelines.
            // Older installs may have only the canonical event_* columns.
            $eventColumns = array(
                'erp_request_id' => "ADD COLUMN `erp_request_id` bigint UNSIGNED NULL AFTER `created_by_user_id`",
                'event_type' => "ADD COLUMN `event_type` varchar(160) NULL AFTER `erp_request_id`",
                'old_status' => "ADD COLUMN `old_status` varchar(60) NULL AFTER `event_type`",
                'new_status' => "ADD COLUMN `new_status` varchar(60) NULL AFTER `old_status`",
                'actor_module' => "ADD COLUMN `actor_module` varchar(80) NULL AFTER `new_status`",
                'actor_user_id' => "ADD COLUMN `actor_user_id` bigint UNSIGNED NULL AFTER `actor_module`"
            );
            foreach ($eventColumns as $column => $alter) {
                $this->ensureColumn($db, 'amserp_asset_request_events', $column, $alter);
            }

            $db->query("CREATE TABLE IF NOT EXISTS `amserp_asset_request_links` (
              `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
              `request_id` bigint UNSIGNED NOT NULL,
              `brand_id` bigint UNSIGNED DEFAULT NULL,
              `module_key` varchar(80) NOT NULL,
              `reference_type` varchar(120) NOT NULL,
              `reference_id` bigint UNSIGNED DEFAULT NULL,
              `reference_no` varchar(120) DEFAULT NULL,
              `link_type` varchar(80) NOT NULL DEFAULT 'related',
              `link_status` varchar(80) NOT NULL DEFAULT 'active',
              `snapshot_json` longtext,
              `status` varchar(20) NOT NULL DEFAULT 'active',
              `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at` datetime DEFAULT NULL,
              PRIMARY KEY (`id`),
              KEY `idx_ams_req_link_req` (`request_id`,`module_key`,`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $db->query("CREATE TABLE IF NOT EXISTS `amserp_asset_request_approvals` (
              `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
              `request_id` bigint UNSIGNED NOT NULL,
              `brand_id` bigint UNSIGNED DEFAULT NULL,
              `workflow_instance_id` bigint UNSIGNED DEFAULT NULL,
              `workflow_action_id` bigint UNSIGNED DEFAULT NULL,
              `approval_level` int UNSIGNED NOT NULL DEFAULT 1,
              `approval_role_id` bigint UNSIGNED DEFAULT NULL,
              `approval_role_key` varchar(120) DEFAULT NULL,
              `approver_user_id` bigint UNSIGNED DEFAULT NULL,
              `approval_status` varchar(60) NOT NULL DEFAULT 'pending',
              `approval_note` text,
              `approved_amount` decimal(15,2) DEFAULT NULL,
              `approved_at` datetime DEFAULT NULL,
              `rejected_at` datetime DEFAULT NULL,
              `status` varchar(20) NOT NULL DEFAULT 'active',
              `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at` datetime DEFAULT NULL,
              PRIMARY KEY (`id`),
              KEY `idx_ams_req_appr_req` (`request_id`,`approval_role_key`,`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $this->ensureIndex($db, 'amserp_asset_requests', 'idx_ams_req_actor',
                "ADD KEY `idx_ams_req_actor` (`brand_id`,`requested_by_user_id`,`created_at`)");
            $this->ensureIndex($db, 'amserp_asset_requests', 'idx_ams_req_status2',
                "ADD KEY `idx_ams_req_status2` (`brand_id`,`request_status`,`created_at`)");

            return true;
        } catch (\Throwable $e) {
            try {
                log_message('error', 'AMS request schema ensure failed: {message}', array('message' => $e->getMessage()));
            } catch (\Throwable $ignored) {
            }
            return false;
        }
    }
}
