<?php

namespace App\Services\APIGuide;

/**
 * Realistic simulator examples for Inventory GET endpoints whose
 * response contract is intentionally not closed.
 *
 * These examples are not official contracts. They use field names
 * proven by current source, with static dummy values.
 */
class InventoryOpenGetExamples
{
    public static function isOpen($endpointId)
    {
        return in_array((int) $endpointId, self::endpointIds(), true);
    }

    public static function endpointIds()
    {
        return array(
            85, 90, 91, 92,
            111, 112, 113, 114, 115, 117, 118, 119, 120,
            122, 125, 126, 127, 128,
            132, 133, 134, 135, 136, 137, 138, 139, 140,
            145, 147, 152,
        );
    }

    public static function exampleJson($endpointId)
    {
        $body = self::example((int) $endpointId);
        if ($body === null) {
            return '';
        }

        $encoded = json_encode(
            $body,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );

        return $encoded !== false ? $encoded : '';
    }

    public static function example($endpointId)
    {
        $samples = self::samples();
        if (!isset($samples[$endpointId])) {
            return null;
        }

        return $samples[$endpointId];
    }

    private static function ok($message, array $data)
    {
        return array(
            'success' => true,
            'message' => $message,
            'data' => $data,
        );
    }

    private static function reportMeta($version)
    {
        return array(
            'reports_version' => $version,
            'brand_id' => 1,
            'branch_id' => 1,
            'scope_label' => 'All branches',
            'generated_at' => '2026-09-28 12:00:00',
        );
    }

    private static function report($version, array $summary, array $row)
    {
        return self::ok('Success.', array(
            'meta' => self::reportMeta($version),
            'summary' => $summary,
            'rows' => array($row),
        ));
    }

    private static function samples()
    {
        $item = array(
            'id' => 8,
            'item_code' => 'ITM-00008',
            'item_name' => 'Motor Assembly',
            'item_type' => 'finished_goods',
            'hsn_code' => '8501',
            'status' => 'active',
            'category_name' => 'Finished Goods',
            'quantity_on_hand' => 24,
        );
        $warehouse = array(
            'id' => 1,
            'warehouse_code' => 'WH-01',
            'warehouse_name' => 'Main Warehouse',
            'warehouse_type' => 'main',
            'status' => 'active',
            'location_count' => 2,
        );
        $location = array(
            'id' => 3,
            'warehouse_id' => 1,
            'location_code' => 'LOC-A1',
            'location_name' => 'Rack A1',
            'location_type' => 'rack',
            'status' => 'active',
            'warehouse_name' => 'Main Warehouse',
        );
        $requestRow = array(
            'id' => 1,
            'request_no' => 'REQ-INV-2026-000001',
            'request_title' => 'Reorder motor assembly',
            'request_type' => 'stock_request',
            'request_status' => 'submitted',
            'priority' => 'normal',
        );

        return array(
            85 => self::ok('Success.', array(
                'summary' => array(
                    'categories' => 4,
                    'units' => 3,
                    'items' => 12,
                    'warehouses' => 2,
                    'locations' => 6,
                    'stock_value' => 186000,
                    'low_stock' => 1,
                ),
                'items' => array($item),
                'warehouses' => array($warehouse),
                'locations' => array($location),
            )),
            90 => self::ok('Success.', array($item)),
            91 => self::ok('Success.', array($warehouse)),
            92 => self::ok('Success.', array($location)),
            111 => self::ok('Success.', array(
                'meta' => array(
                    'tracking_version' => 'scan_lookup_v1_brand_safe_scanner_ready',
                    'brand_id' => 1,
                    'branch_id' => 1,
                    'note' => 'Scan lookup is brand-scoped. Branch filter limits stock location results inside the same brand.',
                ),
                'summary' => array(
                    'total_searchable' => 18,
                    'barcode_count' => 6,
                    'item_count' => 8,
                    'scope_label' => 'Current Branch #1',
                ),
                'result' => array(
                    'found' => true,
                    'code' => 'RM-MOTOR-001',
                    'match_type' => 'item',
                    'display_title' => 'Motor Assembly',
                    'status' => 'active',
                    'item_code' => 'RM-MOTOR-001',
                    'warehouse_code' => 'WH-01',
                ),
                'rows' => array(
                    array(
                        'source' => 'item',
                        'code' => 'RM-MOTOR-001',
                        'title' => 'Motor Assembly',
                        'status' => 'active',
                    ),
                ),
            )),
            112 => self::ok('Success.', array(
                'meta' => array(
                    'logistics_version' => 'inbound_receiving_workspace_v2',
                    'brand_id' => 1,
                    'branch_id' => 1,
                    'scope_label' => 'Current Branch #1',
                ),
                'summary' => array(
                    'total_inbound' => 3,
                    'expected' => 1,
                    'received' => 1,
                ),
                'rows' => array(
                    array(
                        'id' => 1,
                        'delivery_no' => 'INB-20260928-0001',
                        'inbound_status' => 'arrived',
                        'vehicle_no' => 'MH12AB1234',
                        'driver_name' => 'Ravi Kumar',
                        'gate_pass_no' => 'GP-IN-20260928-0001',
                    ),
                ),
            )),
            113 => self::ok('Success.', array(
                'inbound' => array(
                    'id' => 1,
                    'delivery_no' => 'INB-20260928-0001',
                    'inbound_status' => 'arrived',
                    'vehicle_no' => 'MH12AB1234',
                    'stock_status' => 'Not posted',
                ),
                'po' => array(
                    'po_no' => 'PO-1008',
                ),
                'vendor' => array(
                    'vendor_name' => 'Northwind Supplies',
                ),
                'items' => array(
                    array(
                        'item_id' => 8,
                        'item_code' => 'ITM-00008',
                        'item_name' => 'Motor Assembly',
                        'ordered_qty' => 10,
                        'already_received_qty' => 0,
                    ),
                ),
            )),
            114 => self::ok('Success.', array(
                'delivery_id' => 1,
                'lines' => array(
                    array(
                        'item_id' => 8,
                        'item_code' => 'ITM-00008',
                        'item_name' => 'Motor Assembly',
                        'received_qty' => 8,
                        'rejected_qty' => 2,
                        'line_status' => 'partial',
                    ),
                ),
            )),
            115 => self::ok('Success.', array(
                'inbound_delivery_id' => 1,
                'inbound_delivery_no' => 'INB-20260928-0001',
                'inbound_status' => 'arrived',
                'request_type' => 'purchase_return_request',
                'request_title' => 'Purchase return for inbound INB-20260928-0001',
                'priority' => 'high',
                'items' => array(
                    array(
                        'item_code' => 'ITM-00008',
                        'item_name' => 'Motor Assembly',
                        'return_qty' => 2,
                        'return_reason' => 'quality_rejected',
                    ),
                ),
            )),
            117 => self::ok('Success.', array(
                'erp_request_id' => 1,
                'request_no' => 'REQ-INV-2026-000041',
                'prn_no' => 'PRN-1001',
                'po_no' => 'PO-1008',
                'vendor_name' => 'Northwind Supplies',
                'prn_status' => 'submitted',
                'return_reason' => 'quality_rejected',
                'expected_resolution' => 'replacement',
            )),
            118 => self::ok('Success.', array(
                'meta' => array(
                    'logistics_version' => 'outbound_vehicle_tracking_v1',
                    'brand_id' => 1,
                    'branch_id' => 1,
                    'scope_label' => 'Current Branch #1',
                ),
                'summary' => array(
                    'total_dispatches' => 2,
                    'preparing' => 1,
                    'in_transit' => 1,
                ),
                'rows' => array(
                    array(
                        'id' => 7,
                        'dispatch_no' => 'DSP-20260928-0001',
                        'dispatch_status' => 'in_transit',
                        'vehicle_no' => 'MH14CD5678',
                        'driver_name' => 'Amit Shah',
                        'warehouse_code' => 'WH-01',
                    ),
                ),
            )),
            119 => self::ok('Success.', array(
                'meta' => array(
                    'logistics_version' => 'gate_pass_v1_brand_safe',
                    'brand_id' => 1,
                    'branch_id' => 1,
                    'note' => 'Gate pass is brand-scoped. It controls gate in/out status and does not change stock quantity.',
                ),
                'summary' => array(
                    'total_gate_passes' => 2,
                    'waiting' => 1,
                    'gate_out' => 1,
                ),
                'rows' => array(
                    array(
                        'id' => 4,
                        'gate_pass_no' => 'GP-OUT-20260928-0001',
                        'gate_status' => 'checked_out',
                        'gate_pass_type' => 'returnable',
                        'dispatch_no' => 'DSP-20260928-0001',
                    ),
                ),
            )),
            120 => self::ok('Success.', array(
                'meta' => array(
                    'logistics_version' => 'proof_of_delivery_v1_brand_safe',
                    'brand_id' => 1,
                    'branch_id' => 1,
                    'note' => 'Proof of Delivery is brand-scoped. It confirms dispatch delivery and does not change stock quantity.',
                ),
                'summary' => array(
                    'total_dispatches' => 1,
                    'pending_pod' => 1,
                    'verified_pod' => 0,
                ),
                'rows' => array(
                    array(
                        'id' => 7,
                        'dispatch_no' => 'DSP-20260928-0001',
                        'vehicle_no' => 'MH14CD5678',
                        'driver_name' => 'Amit Shah',
                        'pod_status' => 'pending',
                    ),
                ),
            )),
            122 => self::ok('Request Center loaded.', array(
                'summary' => array(
                    'total_requests' => 4,
                    'pending_requests' => 1,
                    'urgent_requests' => 0,
                ),
                'requests' => array(
                    'rows' => array($requestRow),
                    'pagination' => array(
                        'page' => 1,
                        'per_page' => 10,
                        'total' => 1,
                        'total_pages' => 1,
                    ),
                ),
            )),
            125 => self::requestList($requestRow),
            126 => self::requestList($requestRow),
            127 => self::requestDetail($requestRow),
            128 => self::requestDetail($requestRow),
            132 => self::ok('Success.', array(
                'warehouses' => array(
                    array(
                        'id' => 1,
                        'warehouse_code' => 'WH-01',
                        'warehouse_name' => 'Main Warehouse',
                        'warehouse_type' => 'main',
                    ),
                ),
                'items' => array(
                    array(
                        'id' => 8,
                        'item_code' => 'ITM-00008',
                        'item_name' => 'Motor Assembly',
                        'item_type' => 'finished_goods',
                    ),
                ),
                'statuses' => array(
                    array('key' => 'healthy', 'label' => 'Healthy'),
                    array('key' => 'low', 'label' => 'Low stock'),
                ),
            )),
            133 => self::report(
                'stock_summary_v2_unit_column_fix',
                array(
                    'total_items' => 1,
                    'quantity_on_hand' => 24,
                    'total_value' => 48000,
                ),
                array(
                    'item_id' => 8,
                    'item_code' => 'ITM-00008',
                    'item_name' => 'Motor Assembly',
                    'category_name' => 'Finished Goods',
                    'quantity_on_hand' => 24,
                    'available_quantity' => 20,
                    'total_value' => 48000,
                    'stock_status' => 'healthy',
                )
            ),
            134 => self::report(
                'stock_ledger_report_v1_brand_safe_branch_filter',
                array(
                    'total_movements' => 1,
                    'quantity_in' => 10,
                    'quantity_out' => 2,
                ),
                array(
                    'id' => 40,
                    'item_id' => 8,
                    'warehouse_id' => 1,
                    'movement_date' => '2026-09-28 10:15:00',
                    'movement_type' => 'stock_in',
                    'quantity_in' => 10,
                    'reference_type' => 'inbound_delivery',
                )
            ),
            135 => self::report(
                'warehouse_stock_report_v1_location_safe',
                array(
                    'stock_rows' => 1,
                    'warehouse_count' => 1,
                    'quantity_on_hand' => 24,
                    'total_value' => 48000,
                ),
                array(
                    'item_code' => 'ITM-00008',
                    'item_name' => 'Motor Assembly',
                    'warehouse_code' => 'WH-01',
                    'warehouse_name' => 'Main Warehouse',
                    'location_code' => 'LOC-A1',
                    'quantity_on_hand' => 24,
                    'stock_status' => 'healthy',
                )
            ),
            136 => self::report(
                'item_movement_report_v1_ledger_aggregate',
                array(
                    'item_count' => 1,
                    'total_movements' => 3,
                    'quantity_in' => 10,
                ),
                array(
                    'item_id' => 8,
                    'item_code' => 'ITM-00008',
                    'item_name' => 'Motor Assembly',
                    'movement_count' => 3,
                    'quantity_in' => 10,
                    'quantity_out' => 2,
                    'net_quantity' => 8,
                )
            ),
            137 => self::report(
                'low_stock_report_v1_real_balances',
                array(
                    'alert_items' => 1,
                    'low_stock_items' => 1,
                    'suggested_order_qty' => 20,
                ),
                array(
                    'item_code' => 'ITM-00008',
                    'item_name' => 'Motor Assembly',
                    'available_quantity' => 4,
                    'stock_status' => 'low',
                    'priority' => 'medium',
                    'priority_label' => 'Medium',
                )
            ),
            138 => self::report(
                'valuation_report_v1_weighted_average',
                array(
                    'total_inventory_value' => 48000,
                    'quantity_on_hand' => 24,
                    'valued_items' => 1,
                ),
                array(
                    'item_code' => 'ITM-00008',
                    'item_name' => 'Motor Assembly',
                    'warehouse_code' => 'WH-01',
                    'valuation_method' => 'weighted_average',
                    'quantity_on_hand' => 24,
                    'average_cost' => 2000,
                    'stock_value' => 48000,
                )
            ),
            139 => self::report(
                'transfer_report_v1_line_level',
                array(
                    'total_transfers' => 1,
                    'transfer_lines' => 1,
                    'transfer_quantity' => 5,
                ),
                array(
                    'transfer_id' => 6,
                    'transfer_no' => 'TRF-20260928-0001',
                    'transfer_date' => '2026-09-28',
                    'transfer_status' => 'dispatched',
                    'item_code' => 'ITM-00008',
                    'item_name' => 'Motor Assembly',
                )
            ),
            140 => self::report(
                'adjustment_report_v1_audit_lines',
                array(
                    'total_adjustments' => 1,
                    'adjustment_lines' => 1,
                    'value_impact' => -500,
                ),
                array(
                    'adjustment_id' => 3,
                    'adjustment_no' => 'ADJ-20260928-0001',
                    'adjustment_type' => 'decrease',
                    'approval_status' => 'approved',
                    'item_code' => 'ITM-00008',
                    'difference_qty' => -1,
                    'warehouse_code' => 'WH-01',
                )
            ),
            145 => self::ok('Success.', array(
                'meta' => array(
                    'access_version' => 'inventory_access_v1_erp_users',
                    'brand_id' => 1,
                    'branch_id' => 1,
                    'scope_label' => 'Inventory module access',
                ),
                'summary' => array(
                    'roles' => 1,
                    'permissions' => 2,
                    'active_assignments' => 1,
                ),
                'roles' => array(
                    array(
                        'id' => 1,
                        'role_key' => 'inventory_admin',
                        'role_name' => 'Inventory Admin',
                        'status' => 'active',
                    ),
                ),
                'role_permissions' => array(
                    '1' => array(11, 12),
                ),
            )),
            147 => self::ok('Success.', array(
                'meta' => array(
                    'profile_version' => 'inventory_profile_v1',
                    'brand_id' => 1,
                    'branch_id' => 1,
                ),
                'user' => array(
                    'id' => 1,
                    'display_name' => 'Inventory User',
                    'email' => 'inventory.user@example.com',
                    'user_type' => 'employee',
                    'status' => 'active',
                ),
                'current_context' => array(
                    'user_id' => 1,
                    'brand_id' => 1,
                    'branch_id' => 1,
                    'access_level' => 'admin',
                    'dashboard_variant' => 'admin',
                ),
            )),
            152 => self::ok('Success.', array(
                'meta' => array(
                    'dashboard_version' => 'inventory_dashboard_v1_role_dynamic',
                    'brand_id' => 1,
                    'branch_id' => 1,
                    'role_key' => 'inventory_admin',
                    'role_name' => 'Inventory Admin',
                    'dashboard_variant' => 'admin',
                ),
                'kpis' => array(
                    array(
                        'label' => 'Total Stock Value',
                        'value' => '48000',
                        'hint' => 'Across stock balances',
                        'tone' => 'violet',
                    ),
                ),
                'summary' => array(
                    'total_stock_value' => 48000,
                    'quantity_on_hand' => 24,
                    'open_requests' => 1,
                    'low_stock_items' => 1,
                ),
            )),
        );
    }

    private static function requestList(array $requestRow)
    {
        return self::ok('Requests loaded.', array(
            'rows' => array($requestRow),
            'pagination' => array(
                'page' => 1,
                'per_page' => 10,
                'total' => 1,
                'total_pages' => 1,
            ),
        ));
    }

    private static function requestDetail(array $requestRow)
    {
        return self::ok('Request details loaded.', array(
            'request' => $requestRow,
            'items' => array(
                array(
                    'item_name' => 'Motor Assembly',
                    'requested_qty' => 10,
                    'item_code' => 'ITM-00008',
                ),
            ),
        ));
    }
}
