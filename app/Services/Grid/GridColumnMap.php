<?php

namespace App\Services\Grid;

/**
 * Factor-identity columns and the nullable GRID companion for each one.
 * Local employee, attendance, and HRMS user primary keys are intentionally absent.
 * PHP 7.4 compatible.
 */
class GridColumnMap
{
    /**
     * @return array<string,array<string,array<string,string>>>
     */
    public static function databases()
    {
        return array(
            'hrms_db' => self::hrms(),
            'inventory_db' => self::inventory(),
            'tracking_db' => self::tracking(),
            'messaging_db' => self::messaging(),
        );
    }

    /**
     * @param string $table
     * @return array<string,string>
     */
    public static function forTable($table)
    {
        $table = self::bareTable($table);
        $groups = array(self::hrms(), self::inventory(), self::tracking(), self::messaging());
        foreach ($groups as $tables) {
            if (isset($tables[$table])) {
                return $tables[$table];
            }
        }
        return array();
    }

    /**
     * @param string $table
     * @return string
     */
    public static function bareTable($table)
    {
        $table = str_replace('`', '', trim((string) $table));
        $pos = strrpos($table, '.');
        if ($pos !== false) {
            $table = substr($table, $pos + 1);
        }
        return $table;
    }

    /**
     * @param string $column
     * @return string
     */
    public static function companion($column)
    {
        $column = trim((string) $column);
        if ($column === 'factor_user_id' || $column === 'user_id' || $column === 'main_user_id') {
            return 'grid_id';
        }
        if ($column === 'created_by') {
            return 'created_by_grid_id';
        }
        if (strlen($column) > 8 && substr($column, -8) === '_user_id') {
            return substr($column, 0, -8) . '_grid_id';
        }
        return '';
    }

    /**
     * Non-unique lookup indexes. Factor users.grid_id is unique and handled separately.
     *
     * @return array<string,array<int,string>>
     */
    public static function secondaryIndexes()
    {
        return array(
            'hrms_db' => array('hrms_users' => 'grid_id'),
            'inventory_db' => array('inventory_employees' => 'grid_id'),
            'tracking_db' => array('tracking_subjects' => 'grid_id'),
            'messaging_db' => array('msg_directory_profiles' => 'grid_id'),
        );
    }

    /**
     * @return array<string,array<string,string>>
     */
    public static function hrms()
    {
        return array(
            'hrms_users' => array('factor_user_id' => 'grid_id'),
            'hrms_appraisal_evidence_files' => array('factor_user_id' => 'grid_id'),
            'hrms_employee_documents' => array('factor_user_id' => 'grid_id'),
            'hrms_main_user_sync_logs' => array('main_user_id' => 'grid_id'),
            'hrms_onboarding_records' => array('main_user_id' => 'grid_id'),
            'hrms_public_form_submissions' => array('factor_user_id' => 'grid_id'),
            'hrms_rec_v2_onboarding_identity_links' => array('factor_user_id' => 'grid_id'),
            'hrms_messages' => array(
                'sender_factor_user_id' => 'sender_grid_id',
                'deleted_by_factor_user_id' => 'deleted_by_grid_id',
            ),
            'hrms_message_attachments' => array('uploaded_by_factor_user_id' => 'uploaded_by_grid_id'),
            'hrms_message_reactions' => array('factor_user_id' => 'grid_id'),
            'hrms_message_threads' => array('created_by_factor_user_id' => 'created_by_grid_id'),
            'hrms_message_thread_members' => array('factor_user_id' => 'grid_id'),
        ) + self::messaging();
    }

    /**
     * @return array<string,array<string,string>>
     */
    public static function messaging()
    {
        return array(
            'msg_messages' => array(
                'sender_factor_user_id' => 'sender_grid_id',
                'deleted_by_factor_user_id' => 'deleted_by_grid_id',
            ),
            'msg_message_attachments' => array('uploaded_by_factor_user_id' => 'uploaded_by_grid_id'),
            'msg_message_reactions' => array('factor_user_id' => 'grid_id'),
            'msg_conversations' => array('created_by_factor_user_id' => 'created_by_grid_id'),
            'msg_conversation_members' => array('factor_user_id' => 'grid_id'),
            'msg_directory_profiles' => array('factor_user_id' => 'grid_id'),
        );
    }

    /**
     * @return array<string,array<string,string>>
     */
    public static function tracking()
    {
        return array(
            'tracking_daily_summaries' => array('factor_user_id' => 'grid_id'),
            'tracking_heartbeats' => array('factor_user_id' => 'grid_id'),
            'tracking_location_points' => array('factor_user_id' => 'grid_id'),
            'tracking_proofs' => array('factor_user_id' => 'grid_id'),
            'tracking_sessions' => array('factor_user_id' => 'grid_id'),
            'tracking_subjects' => array('factor_user_id' => 'grid_id'),
            'tracking_sync_queue_logs' => array('factor_user_id' => 'grid_id'),
            'tracking_geofences' => array('created_by_user_id' => 'created_by_grid_id'),
        );
    }

    /**
     * Operational Inventory actor columns. Legacy and backup tables are excluded.
     * created_by on inventory_employees is the acting Factor user.
     *
     * @return array<string,array<string,string>>
     */
    public static function inventory()
    {
        $columns = array(
            'inventory_adjustments' => array('approved_by_user_id', 'created_by_user_id'),
            'inventory_audit_logs' => array('user_id'),
            'inventory_barcode_tags' => array('created_by_user_id'),
            'inventory_batches' => array('created_by_user_id'),
            'inventory_bom_version_lines' => array('created_by_user_id', 'updated_by_user_id'),
            'inventory_bom_versions' => array('approved_by_user_id', 'created_by_user_id', 'updated_by_user_id'),
            'inventory_boms' => array('created_by_user_id', 'updated_by_user_id'),
            'inventory_categories' => array('created_by_user_id', 'updated_by_user_id'),
            'inventory_document_links' => array('created_by_user_id'),
            'inventory_documents' => array('uploaded_by_user_id'),
            'inventory_employees' => array('factor_user_id', 'created_by'),
            'inventory_handling_units' => array('created_by_user_id', 'updated_by_user_id'),
            'inventory_identifier_events' => array('performed_by_user_id'),
            'inventory_identifiers' => array('assigned_by_user_id', 'updated_by_user_id', 'verified_by_user_id'),
            'inventory_inward_batch_captures' => array('created_by_user_id'),
            'inventory_inward_posting_runs' => array('created_by_user_id', 'posted_by_user_id'),
            'inventory_inward_receipts' => array('assigned_user_id', 'created_by_user_id', 'posted_by_user_id', 'reviewed_by_user_id', 'submitted_by_user_id'),
            'inventory_inward_rejected_events' => array('actor_user_id'),
            'inventory_inward_rejected_goods' => array('created_by_user_id', 'decided_by_user_id', 'placed_by_user_id', 'resolved_by_user_id'),
            'inventory_inward_task_events' => array('actor_user_id', 'from_user_id', 'to_user_id'),
            'inventory_item_import_jobs' => array('created_by_user_id'),
            'inventory_item_import_maps' => array('created_by_user_id', 'updated_by_user_id'),
            'inventory_item_uoms' => array('created_by_user_id', 'updated_by_user_id'),
            'inventory_items' => array('created_by_user_id', 'updated_by_user_id'),
            'inventory_manufacturing_integration_settings' => array('created_by_user_id', 'updated_by_user_id'),
            'inventory_notification_reads' => array('user_id'),
            'inventory_notifications' => array('created_by_user_id', 'target_user_id'),
            'inventory_opening_stock' => array('created_by_user_id', 'posted_by_user_id'),
            'inventory_outward_issues' => array('assigned_user_id', 'cancelled_by_user_id', 'created_by_user_id', 'issued_by_user_id', 'reviewed_by_user_id', 'submitted_by_user_id'),
            'inventory_outward_pick_allocations' => array('picked_by_user_id'),
            'inventory_outward_task_events' => array('actor_user_id', 'from_user_id', 'to_user_id'),
            'inventory_packaging_bom_versions' => array('approved_by_user_id', 'created_by_user_id', 'updated_by_user_id'),
            'inventory_packaging_boms' => array('created_by_user_id', 'updated_by_user_id'),
            'inventory_physical_counts' => array('approved_by_user_id', 'created_by_user_id'),
            'inventory_reorder_rules' => array('created_by_user_id', 'updated_by_user_id'),
            'inventory_request_comments' => array('created_by_user_id'),
            'inventory_request_supply_plans' => array('generated_by_user_id'),
            'inventory_reservations' => array('released_by_user_id', 'reserved_by_user_id'),
            'inventory_rfid_tags' => array('created_by_user_id'),
            'inventory_serial_numbers' => array('created_by_user_id'),
            'inventory_settings' => array('created_by_user_id', 'updated_by_user_id'),
            'inventory_stock_audit_lines' => array('counted_by_user_id'),
            'inventory_stock_audits' => array('opened_by_user_id', 'posted_by_user_id', 'submitted_by_user_id'),
            'inventory_stock_ledger' => array('created_by_user_id'),
            'inventory_stock_posting_idempotency' => array('created_by_user_id'),
            'inventory_stock_vouchers' => array('approved_by_user_id', 'created_by_user_id', 'posted_by_user_id'),
            'inventory_transfers' => array('approved_by_user_id', 'created_by_user_id', 'dispatched_by_user_id', 'received_by_user_id'),
            'inventory_units' => array('created_by_user_id', 'updated_by_user_id'),
            'inventory_warehouse_locations' => array('created_by_user_id', 'updated_by_user_id'),
            'inventory_warehouses' => array('created_by_user_id', 'manager_user_id', 'updated_by_user_id'),
        );
        $out = array();
        foreach ($columns as $table => $names) {
            $pairs = array();
            foreach ($names as $name) {
                $companion = self::companion($name);
                if ($companion !== '') {
                    $pairs[$name] = $companion;
                }
            }
            $out[$table] = $pairs;
        }
        return $out;
    }
}
