<?php

namespace App\Models\Inventory;

use RuntimeException;

class InventoryLogisticsModel extends InventoryBaseModel
{
    public function __construct()
    {
        parent::__construct();
        $this->inventoryTables['outbound_dispatches'] = 'inventory_outbound_dispatches';
        $this->inventoryTables['inbound_deliveries'] = 'inventory_inbound_deliveries';
        $this->inventoryTables['gate_passes'] = 'inventory_gate_passes';
        $this->inventoryTables['delivery_proofs'] = 'inventory_delivery_proofs';
    }

    protected function ctxInt(array $context, string $key, int $fallback = 0): int
    {
        return isset($context[$key]) && is_numeric($context[$key]) ? (int) $context[$key] : $fallback;
    }

    protected function cleanText($value): string
    {
        return trim((string) $value);
    }

    protected function selectedBranchId(array $context, array $filters = array()): int
    {
        if (isset($filters['logistics_branch_id']) && is_numeric($filters['logistics_branch_id'])) {
            return (int) $filters['logistics_branch_id'];
        }

        if (isset($filters['branch_id']) && is_numeric($filters['branch_id'])) {
            return (int) $filters['branch_id'];
        }

        return $this->ctxInt($context, 'branch_id', 0);
    }

    protected function branchLabel(int $branchId, int $currentBranchId = 0): string
    {
        if ($branchId <= 0) {
            return 'All branches';
        }

        return $branchId === $currentBranchId ? 'Current Branch #' . $branchId : 'Branch #' . $branchId;
    }

    protected function makeNo(string $prefix): string
    {
        return $prefix . '-' . date('Ymd-His') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
    }

    protected function statusProgress(string $status): int
    {
        $map = array(
            'draft' => 12,
            'packed' => 42,
            'dispatched' => 62,
            'in_transit' => 78,
            'delivered' => 100,
            'failed' => 35,
            'cancelled' => 0,
        );

        return isset($map[$status]) ? $map[$status] : 10;
    }

    protected function statusStage(string $status): string
    {
        $map = array(
            'draft' => 'Dispatch draft created',
            'packed' => 'Picked and packed at warehouse',
            'dispatched' => 'Gate out completed',
            'in_transit' => 'Vehicle currently in transit',
            'delivered' => 'Delivered and awaiting closure',
            'failed' => 'Delivery exception reported',
            'cancelled' => 'Dispatch cancelled',
        );

        return isset($map[$status]) ? $map[$status] : 'Dispatch in progress';
    }

    protected function etaText(string $status): string
    {
        if ($status === 'delivered') {
            return 'Delivered';
        }

        if ($status === 'failed' || $status === 'cancelled') {
            return 'No ETA';
        }

        if ($status === 'draft' || $status === 'packed') {
            return 'Ready today';
        }

        return 'ETA unavailable (GPS not connected)';
    }

    protected function buildTrackingMeta(array $row): array
    {
        $status = (string) ($row['dispatch_status'] ?? 'draft');
        $progress = $this->statusProgress($status);

        // No GPS device/driver-app integration yet: report status-derived progress and stage
        // only. lat/lng are intentionally null (not simulated) until real GPS pings are wired up.
        return array(
            'progress' => $progress,
            'stage' => $this->statusStage($status),
            'eta' => $this->etaText($status),
            'current_location' => $status === 'delivered' ? 'Delivery point' : ($status === 'draft' ? 'Warehouse dock' : ($status === 'packed' ? 'Loading bay' : 'In transit (GPS not connected)')),
            'lat' => null,
            'lng' => null,
            'pickup_point' => !empty($row['warehouse_name']) ? (string) $row['warehouse_name'] : 'Warehouse pickup',
            'drop_point' => $this->dropPointLabel($row),
            'last_ping_at' => !empty($row['updated_at']) ? (string) $row['updated_at'] : (!empty($row['created_at']) ? (string) $row['created_at'] : $this->now()),
            'live_mode' => 'manual',
        );
    }

    protected function dropPointLabel(array $row): string
    {
        $type = (string) ($row['reference_type'] ?? 'dispatch');

        if ($type === 'vendor_return') {
            return 'Vendor return counter';
        }

        if ($type === 'stock_transfer') {
            return 'Destination warehouse';
        }

        if ($type === 'internal_request') {
            return 'Requesting department';
        }

        return 'Delivery location';
    }

    public function getOutboundDispatchDashboard(array $context, array $filters = array()): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 0);
        $currentBranchId = $this->ctxInt($context, 'branch_id', 0);
        $branchId = $this->selectedBranchId($context, $filters);
        $status = $this->cleanText($filters['status'] ?? '');
        $search = $this->cleanText($filters['search'] ?? '');
        $warehouseId = isset($filters['warehouse_id']) && is_numeric($filters['warehouse_id']) ? (int) $filters['warehouse_id'] : 0;

        $rows = $this->getOutboundDispatchRows($brandId, $branchId, $status, $search, $warehouseId);
        $summary = $this->getOutboundDispatchSummary($brandId, $branchId);
        $dropdowns = $this->getOutboundDropdowns($brandId, $currentBranchId);

        $hydrated = array();
        foreach ($rows as $row) {
            $hydrated[] = $this->hydrateDispatchRow($row);
        }
        $active = isset($hydrated[0]) ? $hydrated[0] : null;

        return array(
            'meta' => array(
                'logistics_version' => 'outbound_delivery_register_v2',
                'brand_id' => $brandId,
                'branch_id' => $currentBranchId,
                'scope_branch_id' => $branchId,
                'scope_label' => $this->branchLabel($branchId, $currentBranchId),
                'note' => 'Brand is always enforced. This workspace handles outbound deliverables; Live Tracking remains a separate page.',
            ),
            'summary' => $summary,
            'dropdowns' => $dropdowns,
            'rows' => $hydrated,
            'active_trip' => $active,
        );
    }

    protected function getOutboundDispatchRows(int $brandId, int $branchId = 0, string $status = '', string $search = '', int $warehouseId = 0): array
    {
        $params = array($brandId);
        $where = array('d.brand_id = ?');

        if ($branchId > 0) {
            $where[] = 'd.branch_id = ?';
            $params[] = $branchId;
        }

        if ($warehouseId > 0) {
            $where[] = 'd.warehouse_id = ?';
            $params[] = $warehouseId;
        }

        if ($status !== '' && $status !== 'all') {
            $where[] = 'd.dispatch_status = ?';
            $params[] = $status;
        }

        if ($search !== '') {
            $where[] = '(d.dispatch_no LIKE ? OR d.vehicle_no LIKE ? OR d.driver_name LIKE ? OR d.driver_phone LIKE ? OR d.reference_type LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql = "SELECT
                    d.*,
                    w.warehouse_code,
                    w.warehouse_name,
                    w.city AS warehouse_city,
                    w.state AS warehouse_state,
                    gp.id AS gate_pass_id,
                    gp.gate_pass_no,
                    gp.gate_status,
                    gp.checked_out_at,
                    gp.checked_in_at,
                    COALESCE(dp.proof_count, 0) AS proof_count,
                    dp.last_proof_at
                FROM " . $this->tableName('outbound_dispatches') . " d
                LEFT JOIN " . $this->tableName('warehouses') . " w
                    ON w.id = d.warehouse_id AND w.brand_id = d.brand_id
                LEFT JOIN " . $this->tableName('gate_passes') . " gp
                    ON gp.brand_id = d.brand_id AND gp.reference_type = 'outbound_dispatch' AND gp.reference_id = d.id
                LEFT JOIN (
                    SELECT brand_id, dispatch_id, COUNT(*) AS proof_count, MAX(uploaded_at) AS last_proof_at
                    FROM " . $this->tableName('delivery_proofs') . "
                    GROUP BY brand_id, dispatch_id
                ) dp ON dp.brand_id = d.brand_id AND dp.dispatch_id = d.id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY d.dispatch_date DESC, d.id DESC
                LIMIT 80";

        return $this->fetchAll($sql, $params);
    }

    protected function getOutboundDispatchSummary(int $brandId, int $branchId = 0): array
    {
        $params = array($brandId);
        $where = array('brand_id = ?');

        if ($branchId > 0) {
            $where[] = 'branch_id = ?';
            $params[] = $branchId;
        }

        $row = $this->fetchOne("SELECT
                    COUNT(*) AS total_dispatches,
                    SUM(CASE WHEN dispatch_status IN ('draft','packed') THEN 1 ELSE 0 END) AS preparing,
                    SUM(CASE WHEN dispatch_status IN ('dispatched','in_transit') THEN 1 ELSE 0 END) AS in_transit,
                    SUM(CASE WHEN dispatch_status = 'delivered' THEN 1 ELSE 0 END) AS delivered,
                    SUM(CASE WHEN vehicle_no IS NOT NULL AND vehicle_no <> '' THEN 1 ELSE 0 END) AS assigned_vehicles
                FROM " . $this->tableName('outbound_dispatches') . "
                WHERE " . implode(' AND ', $where), $params);

        return array(
            'total_dispatches' => (int) ($row['total_dispatches'] ?? 0),
            'preparing' => (int) ($row['preparing'] ?? 0),
            'in_transit' => (int) ($row['in_transit'] ?? 0),
            'delivered' => (int) ($row['delivered'] ?? 0),
            'assigned_vehicles' => (int) ($row['assigned_vehicles'] ?? 0),
            'scope_branch_id' => $branchId,
        );
    }

    protected function getOutboundDropdowns(int $brandId, int $currentBranchId = 0): array
    {
        $warehouses = $this->fetchAll("SELECT id, branch_id, warehouse_code, warehouse_name, warehouse_type, city, status
            FROM " . $this->tableName('warehouses') . "
            WHERE brand_id = ? AND status = 'active'
            ORDER BY is_default DESC, warehouse_name ASC", array($brandId));

        $branches = $this->getBranchesFromWarehouseAndDispatch($brandId, $currentBranchId);

        return array(
            'warehouses' => $warehouses,
            'branches' => $branches,
            'statuses' => array('all', 'draft', 'packed', 'dispatched', 'in_transit', 'delivered', 'failed', 'cancelled'),
            'dispatch_types' => array(
                array('value' => 'internal_request', 'label' => 'Internal Request'),
                array('value' => 'stock_transfer', 'label' => 'Stock Transfer'),
                array('value' => 'vendor_return', 'label' => 'Vendor Return'),
                array('value' => 'customer_dispatch', 'label' => 'Customer Dispatch'),
                array('value' => 'manual_dispatch', 'label' => 'Manual Dispatch'),
            ),
        );
    }

    protected function getBranchesFromWarehouseAndDispatch(int $brandId, int $currentBranchId = 0): array
    {
        $rows = $this->fetchAll("SELECT DISTINCT branch_id FROM (
                SELECT branch_id FROM " . $this->tableName('warehouses') . " WHERE brand_id = ? AND branch_id IS NOT NULL
                UNION
                SELECT branch_id FROM " . $this->tableName('outbound_dispatches') . " WHERE brand_id = ? AND branch_id IS NOT NULL
            ) x ORDER BY branch_id ASC", array($brandId, $brandId));

        $branches = array(array(
            'id' => 0,
            'branch_name' => 'All branches',
            'is_current' => 0,
        ));

        if ($currentBranchId > 0) {
            $branches[] = array(
                'id' => $currentBranchId,
                'branch_name' => 'Current Branch #' . $currentBranchId,
                'is_current' => 1,
            );
        }

        foreach ($rows as $row) {
            $id = (int) ($row['branch_id'] ?? 0);
            if ($id <= 0 || $id === $currentBranchId) {
                continue;
            }

            $branches[] = array(
                'id' => $id,
                'branch_name' => 'Branch #' . $id,
                'is_current' => 0,
            );
        }

        return $branches;
    }

    protected function hydrateDispatchRow(array $row): array
    {
        $brandId = (int) ($row['brand_id'] ?? 0);
        $dispatchId = (int) ($row['id'] ?? 0);
        $warehouseId = (int) ($row['warehouse_id'] ?? 0);
        $branchId = (int) ($row['branch_id'] ?? 0);

        $row['stock_issue_status'] = $this->stockIssueStatus($row);
        $bundle = $this->getDispatchItemsBundle($brandId, $dispatchId, $warehouseId, $branchId, $row);
        $row['items_preview'] = $bundle['items'];
        $row['items_preview_source'] = (string) ($bundle['source'] ?? 'none');
        $row['items_confirmed'] = !empty($bundle['confirmed']);
        $row['source_context'] = isset($bundle['source_context']) && is_array($bundle['source_context'])
            ? $bundle['source_context']
            : array();
        $row['item_count'] = (int) ($bundle['item_count'] ?? count($row['items_preview']));
        $row['total_quantity'] = (float) ($bundle['total_quantity'] ?? 0);
        $row['total_value'] = (float) ($bundle['total_value'] ?? 0);
        $row['reference_label'] = $this->outboundReferenceLabel((string) ($row['reference_type'] ?? ''));
        $row['reference_no'] = (string) ($row['source_context']['request_no'] ?? '');
        if ($row['reference_no'] === '' && !empty($row['reference_id'])) {
            $row['reference_no'] = '#' . (int) $row['reference_id'];
        }
        $row['can_post_stock_out'] = $row['stock_issue_status'] === 'pending'
            && $row['items_confirmed']
            && $row['item_count'] > 0
            && in_array((string) ($row['dispatch_status'] ?? ''), array('draft', 'packed'), true);
        $row['tracking'] = $this->buildTrackingMeta($row);
        $row['pod_status'] = ((int) ($row['proof_count'] ?? 0)) > 0 ? 'submitted' : 'pending';
        $row['gate_pass_status'] = !empty($row['gate_status']) ? $row['gate_status'] : 'not_created';
        $row['next_action'] = $this->outboundNextAction($row);
        $row['readiness_status'] = $this->outboundReadinessStatus($row);
        $row['timeline'] = $this->buildTimeline($row);

        return $row;
    }

    protected function outboundReferenceLabel(string $type): string
    {
        $map = array(
            'internal_request' => 'Internal Request',
            'inventory_request' => 'Inventory Request',
            'erp_request' => 'ERP Request',
            'stock_transfer' => 'Stock Transfer',
            'vendor_return' => 'Vendor Return',
            'customer_dispatch' => 'Customer Dispatch',
            'manual_dispatch' => 'Manual Dispatch',
            'demo_sales_order' => 'Sales Order',
        );

        if (isset($map[$type])) {
            return $map[$type];
        }

        return $type !== '' ? ucwords(str_replace('_', ' ', $type)) : 'Outbound Dispatch';
    }

    protected function outboundReadinessStatus(array $row): string
    {
        $status = (string) ($row['dispatch_status'] ?? 'draft');
        if (in_array($status, array('cancelled', 'failed'), true)) {
            return 'hold';
        }
        if ($status === 'delivered') {
            return ((int) ($row['proof_count'] ?? 0)) > 0 ? 'completed' : 'pod_pending';
        }
        if (in_array($status, array('dispatched', 'in_transit'), true)) {
            return 'delivery_in_progress';
        }
        if ((string) ($row['stock_issue_status'] ?? '') === 'posted' && empty($row['gate_pass_id'])) {
            return 'ready_for_gate_out';
        }
        if (!empty($row['items_confirmed'])) {
            return $status === 'packed' ? 'ready_for_stock_issue' : 'preparing';
        }

        return 'items_not_confirmed';
    }

    protected function outboundNextAction(array $row): string
    {
        $status = (string) ($row['dispatch_status'] ?? 'draft');
        $stockStatus = (string) ($row['stock_issue_status'] ?? 'pending');
        $hasGatePass = !empty($row['gate_pass_id']) || !empty($row['gate_pass_no']);
        $hasProof = ((int) ($row['proof_count'] ?? 0)) > 0;

        if ($status === 'cancelled') {
            return 'Dispatch cancelled';
        }
        if ($status === 'failed') {
            return 'Review delivery exception';
        }
        if ($status === 'delivered') {
            return $hasProof ? 'Delivery completed' : 'Capture proof of delivery';
        }
        if ($status === 'in_transit') {
            return 'Record proof of delivery';
        }
        if ($status === 'dispatched') {
            return 'Mark in transit';
        }
        if (!$row['items_confirmed']) {
            return 'Link a supported source request with item lines';
        }
        if ($status === 'draft') {
            return 'Confirm packing';
        }
        if ($status === 'packed' && $stockStatus !== 'posted') {
            return 'Post stock-out';
        }
        if ($stockStatus === 'posted' && !$hasGatePass) {
            return 'Generate gate pass';
        }

        return 'Review dispatch';
    }

    protected function getDispatchItemsPreview(int $brandId, int $dispatchId, int $warehouseId, int $branchId = 0): array
    {
        $bundle = $this->getDispatchItemsBundle($brandId, $dispatchId, $warehouseId, $branchId);

        return isset($bundle['items']) && is_array($bundle['items']) ? $bundle['items'] : array();
    }

    protected function getDispatchItemsBundle(int $brandId, int $dispatchId, int $warehouseId, int $branchId = 0, array $dispatch = array()): array
    {
        $voucherRows = $this->fetchAll("SELECT
                    vi.item_id,
                    i.item_code,
                    i.sku,
                    i.item_name,
                    vi.quantity,
                    vi.unit_cost,
                    vi.total_value,
                    b.batch_no,
                    s.serial_no,
                    COALESCE(fl.location_code, tl.location_code) AS location_code,
                    COALESCE(fl.location_name, tl.location_name) AS location_name
                FROM " . $this->tableName('stock_vouchers') . " v
                INNER JOIN " . $this->tableName('stock_voucher_items') . " vi ON vi.voucher_id = v.id AND vi.brand_id = v.brand_id
                INNER JOIN " . $this->tableName('items') . " i ON i.id = vi.item_id AND i.brand_id = v.brand_id
                LEFT JOIN " . $this->tableName('batches') . " b ON b.id = vi.batch_id AND b.brand_id = v.brand_id
                LEFT JOIN " . $this->tableName('serials') . " s ON s.id = vi.serial_id AND s.brand_id = v.brand_id
                LEFT JOIN " . $this->tableName('locations') . " fl ON fl.id = vi.from_location_id AND fl.brand_id = v.brand_id
                LEFT JOIN " . $this->tableName('locations') . " tl ON tl.id = vi.to_location_id AND tl.brand_id = v.brand_id
                WHERE v.brand_id = ?
                  AND v.reference_type = 'outbound_dispatch'
                  AND v.reference_id = ?
                ORDER BY vi.id ASC
                LIMIT 120", array($brandId, $dispatchId));

        if (!empty($voucherRows)) {
            return $this->summarizeDispatchItemsBundle($voucherRows, 'stock_voucher', true, array());
        }

        if (empty($dispatch) && $dispatchId > 0) {
            $dispatch = $this->fetchOne(
                "SELECT id, brand_id, branch_id, source_module, reference_type, reference_id, warehouse_id
                 FROM " . $this->tableName('outbound_dispatches') . "
                 WHERE brand_id = ? AND id = ? LIMIT 1",
                array($brandId, $dispatchId)
            );
        }

        $referenceType = strtolower(trim((string) ($dispatch['reference_type'] ?? '')));
        $referenceId = (int) ($dispatch['reference_id'] ?? 0);
        $requestTypes = array('internal_request', 'inventory_request', 'erp_request', 'customer_dispatch');
        if ($referenceId > 0 && in_array($referenceType, $requestTypes, true)) {
            $requestBundle = $this->getErpRequestDispatchItems($brandId, $referenceId);
            if (!empty($requestBundle['items'])) {
                return $this->summarizeDispatchItemsBundle(
                    $requestBundle['items'],
                    'erp_request',
                    true,
                    isset($requestBundle['source_context']) && is_array($requestBundle['source_context'])
                        ? $requestBundle['source_context']
                        : array()
                );
            }
        }

        // Deliberately do not fall back to arbitrary warehouse stock balances. A dispatch
        // must show only source-linked lines or posted stock-voucher lines.
        return $this->summarizeDispatchItemsBundle(array(), 'none', false, array());
    }

    protected function getErpRequestDispatchItems(int $brandId, int $requestId): array
    {
        if ($brandId <= 0 || $requestId <= 0) {
            return array('items' => array(), 'source_context' => array());
        }

        try {
            $erpDb = \Config\ERP_Database::connect();
            $headerResult = $erpDb->query(
                "SELECT id, request_no, request_title, request_type, request_category,
                        source_module, source_reference_type, source_reference_id, source_reference_no,
                        request_status, approval_status, fulfillment_status, required_date
                 FROM erp_requests
                 WHERE id = " . (int) $requestId . "
                   AND brand_id = " . (int) $brandId . "
                   AND status = 'active'
                 LIMIT 1"
            );
            $header = ($headerResult && ($headerRow = $headerResult->fetch_assoc())) ? $headerRow : array();
            if (empty($header)) {
                return array('items' => array(), 'source_context' => array());
            }

            $result = $erpDb->query(
                "SELECT id, item_source_module, item_reference_type, item_reference_id, item_code, item_name, unit_name,
                        requested_qty, approved_qty, reserved_qty, issued_qty,
                        estimated_unit_price, estimated_total, item_status
                 FROM erp_request_items
                 WHERE request_id = " . (int) $requestId . "
                   AND brand_id = " . (int) $brandId . "
                   AND status = 'active'
                 ORDER BY line_no ASC, id ASC"
            );

            $items = array();
            if ($result) {
                while ($line = $result->fetch_assoc()) {
                    $itemSourceModule = strtolower(trim((string) ($line['item_source_module'] ?? '')));
                    $itemReferenceType = strtolower(trim((string) ($line['item_reference_type'] ?? '')));
                    $itemId = ($itemSourceModule === 'inventory' || $itemReferenceType === 'inventory_item')
                        ? (int) ($line['item_reference_id'] ?? 0)
                        : 0;
                    $itemCode = trim((string) ($line['item_code'] ?? ''));
                    if ($itemId <= 0 && $itemCode !== '') {
                        $item = $this->fetchOne(
                            "SELECT id FROM " . $this->tableName('items') . "
                             WHERE brand_id = ? AND (item_code = ? OR sku = ?) LIMIT 1",
                            array($brandId, $itemCode, $itemCode)
                        );
                        $itemId = (int) ($item['id'] ?? 0);
                    }

                    $requested = (float) ($line['requested_qty'] ?? 0);
                    $approved = (float) ($line['approved_qty'] ?? 0);
                    $reserved = (float) ($line['reserved_qty'] ?? 0);
                    $issued = (float) ($line['issued_qty'] ?? 0);
                    $target = $reserved > 0 ? $reserved : ($approved > 0 ? $approved : $requested);
                    $quantity = max($target - $issued, 0);
                    if ($itemId <= 0 || $quantity <= 0) {
                        continue;
                    }

                    $unitCost = (float) ($line['estimated_unit_price'] ?? 0);
                    $items[] = array(
                        'source_line_id' => (int) ($line['id'] ?? 0),
                        'item_id' => $itemId,
                        'item_code' => $itemCode,
                        'sku' => $itemCode,
                        'item_name' => (string) ($line['item_name'] ?? 'Request item'),
                        'quantity' => $quantity,
                        'requested_qty' => $requested,
                        'approved_qty' => $approved,
                        'reserved_qty' => $reserved,
                        'issued_qty' => $issued,
                        'unit_name' => (string) ($line['unit_name'] ?? ''),
                        'unit_cost' => $unitCost,
                        'total_value' => $quantity * $unitCost,
                        'batch_no' => '',
                        'serial_no' => '',
                        'location_code' => '',
                        'location_name' => '',
                        'item_status' => (string) ($line['item_status'] ?? ''),
                    );
                }
            }

            return array(
                'items' => $items,
                'source_context' => array(
                    'request_id' => (int) ($header['id'] ?? 0),
                    'request_no' => (string) ($header['request_no'] ?? ''),
                    'request_title' => (string) ($header['request_title'] ?? ''),
                    'request_type' => (string) ($header['request_type'] ?? ''),
                    'request_category' => (string) ($header['request_category'] ?? ''),
                    'source_module' => (string) ($header['source_module'] ?? ''),
                    'source_reference_type' => (string) ($header['source_reference_type'] ?? ''),
                    'source_reference_id' => (int) ($header['source_reference_id'] ?? 0),
                    'source_reference_no' => (string) ($header['source_reference_no'] ?? ''),
                    'request_status' => (string) ($header['request_status'] ?? ''),
                    'approval_status' => (string) ($header['approval_status'] ?? ''),
                    'fulfillment_status' => (string) ($header['fulfillment_status'] ?? ''),
                    'required_date' => (string) ($header['required_date'] ?? ''),
                ),
            );
        } catch (\Throwable $e) {
            return array('items' => array(), 'source_context' => array());
        }
    }

    protected function summarizeDispatchItemsBundle(array $items, string $source, bool $confirmed, array $sourceContext): array
    {
        $quantity = 0.0;
        $value = 0.0;
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $quantity += (float) ($item['quantity'] ?? 0);
            $value += (float) ($item['total_value'] ?? 0);
        }

        return array(
            'items' => array_values($items),
            'source' => $source,
            'confirmed' => $confirmed,
            'source_context' => $sourceContext,
            'item_count' => count($items),
            'total_quantity' => $quantity,
            'total_value' => $value,
        );
    }

    protected function stockIssueStatus(array $row): string
    {
        $brandId = (int) ($row['brand_id'] ?? 0);
        $dispatchId = (int) ($row['id'] ?? 0);

        if ($dispatchId > 0 && $brandId > 0 && $this->hasPostedStockMovement($brandId, 'outbound_dispatch', $dispatchId, 'stock_out')) {
            return 'posted';
        }

        $status = (string) ($row['dispatch_status'] ?? 'draft');

        if ($status === 'draft' || $status === 'packed') {
            return 'pending';
        }

        if ($status === 'cancelled' || $status === 'failed') {
            return 'hold';
        }

        return 'pending';
    }

    protected function buildTimeline(array $row): array
    {
        $status = (string) ($row['dispatch_status'] ?? 'draft');
        $gateStatus = (string) ($row['gate_status'] ?? '');
        $proofCount = (int) ($row['proof_count'] ?? 0);
        $stockStatus = (string) ($row['stock_issue_status'] ?? 'pending');

        return array(
            array('key' => 'created', 'label' => 'Dispatch Created', 'state' => 'done', 'time' => (string) ($row['created_at'] ?? '')),
            array('key' => 'packed', 'label' => 'Picked & Packed', 'state' => in_array($status, array('packed', 'dispatched', 'in_transit', 'delivered'), true) ? 'done' : 'pending', 'time' => $status === 'packed' ? (string) ($row['updated_at'] ?? '') : ''),
            array('key' => 'stock_issue', 'label' => 'Stock Issued', 'state' => $stockStatus === 'posted' ? 'done' : (in_array($status, array('cancelled', 'failed'), true) ? 'blocked' : ($status === 'packed' ? 'active' : 'pending')), 'time' => $stockStatus === 'posted' ? (string) ($row['updated_at'] ?? '') : ''),
            array('key' => 'gate', 'label' => 'Gate Pass / Gate Out', 'state' => in_array($gateStatus, array('checked_out', 'checked_in'), true) || in_array($status, array('dispatched', 'in_transit', 'delivered'), true) ? 'done' : ($stockStatus === 'posted' ? 'active' : 'pending'), 'time' => (string) ($row['checked_out_at'] ?? '')),
            array('key' => 'transit', 'label' => 'In Transit', 'state' => in_array($status, array('in_transit', 'delivered'), true) ? 'done' : ($status === 'dispatched' ? 'active' : 'pending'), 'time' => ''),
            array('key' => 'pod', 'label' => 'Proof of Delivery', 'state' => $proofCount > 0 ? 'done' : ($status === 'delivered' ? 'active' : 'pending'), 'time' => (string) ($row['last_proof_at'] ?? '')),
        );
    }

    public function saveOutboundDispatch(array $context, array $payload): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 0);
        $branchId = isset($payload['branch_id']) && is_numeric($payload['branch_id']) ? (int) $payload['branch_id'] : $this->ctxInt($context, 'branch_id', 0);
        $userId = $this->ctxInt($context, 'user_id', 0);
        $id = isset($payload['id']) && is_numeric($payload['id']) ? (int) $payload['id'] : 0;

        $warehouseId = isset($payload['warehouse_id']) && is_numeric($payload['warehouse_id']) ? (int) $payload['warehouse_id'] : 0;
        if ($warehouseId <= 0) {
            throw new RuntimeException('Please select a warehouse.');
        }

        $data = array(
            'brand_id' => $brandId,
            'branch_id' => $branchId > 0 ? $branchId : null,
            'dispatch_no' => $this->cleanText($payload['dispatch_no'] ?? '') !== '' ? $this->cleanText($payload['dispatch_no']) : $this->makeNo('DSP'),
            'dispatch_date' => $this->cleanText($payload['dispatch_date'] ?? '') !== '' ? $this->cleanText($payload['dispatch_date']) : $this->today(),
            'source_module' => $this->cleanText($payload['source_module'] ?? '') !== '' ? $this->cleanText($payload['source_module']) : 'inventory',
            'reference_type' => $this->cleanText($payload['reference_type'] ?? '') !== '' ? $this->cleanText($payload['reference_type']) : 'manual_dispatch',
            'reference_id' => isset($payload['reference_id']) && is_numeric($payload['reference_id']) ? (int) $payload['reference_id'] : null,
            'warehouse_id' => $warehouseId,
            'vehicle_no' => $this->cleanText($payload['vehicle_no'] ?? ''),
            'driver_name' => $this->cleanText($payload['driver_name'] ?? ''),
            'driver_phone' => $this->cleanText($payload['driver_phone'] ?? ''),
            'dispatch_status' => $this->normalizeDispatchStatus($payload['dispatch_status'] ?? 'draft'),
            'updated_at' => $this->now(),
        );

        if ($id > 0) {
            $existing = $this->fetchOne("SELECT id FROM " . $this->tableName('outbound_dispatches') . " WHERE id = ? AND brand_id = ?", array($id, $brandId));
            if (empty($existing)) {
                throw new RuntimeException('Dispatch not found.');
            }
            $this->updateRows($this->tableName('outbound_dispatches'), $data, array('id' => $id, 'brand_id' => $brandId));
        } else {
            $data['created_by_user_id'] = $userId > 0 ? $userId : null;
            $data['created_at'] = $this->now();
            $id = $this->insertRow($this->tableName('outbound_dispatches'), $data);
        }

        return array('id' => $id, 'dispatch_no' => $data['dispatch_no']);
    }

    protected function normalizeDispatchStatus($status): string
    {
        $status = $this->cleanText($status);
        $allowed = array('draft', 'packed', 'dispatched', 'in_transit', 'delivered', 'failed', 'cancelled');
        return in_array($status, $allowed, true) ? $status : 'draft';
    }

    public function updateOutboundDispatchStatus(array $context, array $payload): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 0);
        $userId = $this->ctxInt($context, 'user_id', 0);
        $id = isset($payload['id']) && is_numeric($payload['id']) ? (int) $payload['id'] : 0;
        $status = $this->normalizeDispatchStatus($payload['status'] ?? 'draft');

        if ($id <= 0) {
            throw new RuntimeException('Dispatch id is required.');
        }

        $data = array(
            'dispatch_status' => $status,
            'updated_at' => $this->now(),
        );

        if (in_array($status, array('dispatched', 'in_transit'), true)) {
            $data['dispatched_by_user_id'] = $userId > 0 ? $userId : null;
        }

        if ($status === 'delivered') {
            $data['delivered_at'] = $this->now();
        }

        $this->updateRows($this->tableName('outbound_dispatches'), $data, array('id' => $id, 'brand_id' => $brandId));

        return array('id' => $id, 'status' => $status);
    }

    public function createOutboundGatePass(array $context, array $payload): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 0);
        $branchId = $this->ctxInt($context, 'branch_id', 0);
        $userId = $this->ctxInt($context, 'user_id', 0);
        $dispatchId = isset($payload['dispatch_id']) && is_numeric($payload['dispatch_id']) ? (int) $payload['dispatch_id'] : 0;

        if ($dispatchId <= 0) {
            throw new RuntimeException('Dispatch id is required.');
        }

        $dispatch = $this->fetchOne("SELECT * FROM " . $this->tableName('outbound_dispatches') . " WHERE id = ? AND brand_id = ?", array($dispatchId, $brandId));
        if (empty($dispatch)) {
            throw new RuntimeException('Dispatch not found.');
        }

        $existing = $this->fetchOne("SELECT id, gate_pass_no FROM " . $this->tableName('gate_passes') . " WHERE brand_id = ? AND reference_type = 'outbound_dispatch' AND reference_id = ?", array($brandId, $dispatchId));
        if (!empty($existing)) {
            return array('id' => (int) $existing['id'], 'gate_pass_no' => (string) $existing['gate_pass_no'], 'already_exists' => true);
        }

        $id = $this->insertRow($this->tableName('gate_passes'), array(
            'brand_id' => $brandId,
            'branch_id' => isset($dispatch['branch_id']) ? (int) $dispatch['branch_id'] : ($branchId > 0 ? $branchId : null),
            'gate_pass_no' => $this->makeNo('GP-OUT'),
            'gate_pass_type' => 'outward',
            'reference_type' => 'outbound_dispatch',
            'reference_id' => $dispatchId,
            'vehicle_no' => (string) ($dispatch['vehicle_no'] ?? ''),
            'driver_name' => (string) ($dispatch['driver_name'] ?? ''),
            'driver_phone' => (string) ($dispatch['driver_phone'] ?? ''),
            'checked_out_at' => $this->now(),
            'gate_status' => 'checked_out',
            'created_by_user_id' => $userId > 0 ? $userId : null,
            'created_at' => $this->now(),
        ));

        $this->updateRows($this->tableName('outbound_dispatches'), array(
            'dispatch_status' => 'dispatched',
            'dispatched_by_user_id' => $userId > 0 ? $userId : null,
            'updated_at' => $this->now(),
        ), array('id' => $dispatchId, 'brand_id' => $brandId));

        return array('id' => $id, 'gate_pass_no' => $this->fetchOne("SELECT gate_pass_no FROM " . $this->tableName('gate_passes') . " WHERE id = ?", array($id))['gate_pass_no'] ?? '');
    }

    public function saveDeliveryProof(array $context, array $payload): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 0);
        $userId = $this->ctxInt($context, 'user_id', 0);
        $dispatchId = isset($payload['dispatch_id']) && is_numeric($payload['dispatch_id']) ? (int) $payload['dispatch_id'] : 0;

        if ($dispatchId <= 0) {
            throw new RuntimeException('Dispatch id is required.');
        }

        $dispatch = $this->fetchOne("SELECT id FROM " . $this->tableName('outbound_dispatches') . " WHERE id = ? AND brand_id = ?", array($dispatchId, $brandId));
        if (empty($dispatch)) {
            throw new RuntimeException('Dispatch not found.');
        }

        $proofType = $this->cleanText($payload['proof_type'] ?? 'remarks');
        if (!in_array($proofType, array('photo', 'signature', 'otp', 'document', 'remarks'), true)) {
            $proofType = 'remarks';
        }

        $id = $this->insertRow($this->tableName('delivery_proofs'), array(
            'brand_id' => $brandId,
            'dispatch_id' => $dispatchId,
            'reference_type' => 'outbound_dispatch',
            'reference_id' => $dispatchId,
            'proof_type' => $proofType,
            'document_id' => isset($payload['document_id']) && is_numeric($payload['document_id']) ? (int) $payload['document_id'] : null,
            'proof_value' => $this->cleanText($payload['proof_value'] ?? ''),
            'uploaded_by_user_id' => $userId > 0 ? $userId : null,
            'uploaded_at' => $this->now(),
        ));

        $this->updateRows($this->tableName('outbound_dispatches'), array(
            'dispatch_status' => 'delivered',
            'delivered_at' => $this->now(),
            'updated_at' => $this->now(),
        ), array('id' => $dispatchId, 'brand_id' => $brandId));

        return array('id' => $id, 'dispatch_id' => $dispatchId);
    }

    protected function inboundProgress(string $status): int
    {
        $map = array(
            'expected' => 14,
            'arrived' => 38,
            'checking' => 62,
            'received' => 100,
            'rejected' => 58,
            'cancelled' => 0,
        );

        return isset($map[$status]) ? $map[$status] : 12;
    }

    protected function inboundStage(string $status, bool $ownPickup = false): string
    {
        $map = array(
            'expected' => $ownPickup ? 'Pickup trip planned / driver not yet arrived' : 'Vendor delivery expected at warehouse',
            'arrived' => $ownPickup ? 'Vehicle reached warehouse gate' : 'Vendor vehicle reached gate',
            'checking' => 'Warehouse team is checking quantity and documents',
            'received' => 'Goods received and ready for Stock In link',
            'rejected' => 'Delivery rejected / return decision needed',
            'cancelled' => 'Inbound delivery cancelled',
        );

        return isset($map[$status]) ? $map[$status] : 'Inbound delivery in progress';
    }

    protected function inboundEtaText(string $status, bool $ownPickup = false): string
    {
        if ($status === 'received') {
            return 'Received';
        }

        if ($status === 'rejected' || $status === 'cancelled') {
            return 'No ETA';
        }

        if ($status === 'expected') {
            return $ownPickup ? 'Pickup today' : 'Vendor ETA today';
        }

        if ($status === 'arrived') {
            return 'At gate';
        }

        return 'Checking';
    }

    protected function isOwnPickup(array $row): bool
    {
        $type = strtolower((string) ($row['reference_type'] ?? ''));
        if (in_array($type, array('our_pickup', 'vendor_pickup', 'pickup_from_vendor', 'return_pickup'), true)) {
            return true;
        }

        return trim((string) ($row['vehicle_no'] ?? '')) !== '' || trim((string) ($row['driver_name'] ?? '')) !== '';
    }

    protected function inboundSourceLabel(array $row): string
    {
        $type = (string) ($row['reference_type'] ?? '');
        if ($type === 'our_pickup' || $type === 'pickup_from_vendor') {
            return 'Our pickup from vendor';
        }
        if ($type === 'vendor_delivery') {
            return 'Vendor delivery';
        }
        if ($type === 'stock_transfer_in') {
            return 'Transfer receiving';
        }
        if ($type === 'replacement_receipt' || $type === 'prn_replacement') {
            return 'PRN replacement inbound';
        }
        if ($type === 'return_receipt') {
            return 'Return receiving';
        }
        if ($type !== '') {
            return ucwords(str_replace('_', ' ', $type));
        }

        return 'Inbound delivery';
    }

    protected function buildInboundTrackingMeta(array $row): array
    {
        $status = (string) ($row['inbound_status'] ?? 'expected');
        $ownPickup = $this->isOwnPickup($row);
        $progress = $this->inboundProgress($status);

        // No GPS device/driver-app integration yet: report status-derived progress and stage
        // only. lat/lng are intentionally null (not simulated) until real GPS pings are wired up.
        return array(
            'progress' => $progress,
            'stage' => $this->inboundStage($status, $ownPickup),
            'eta' => $this->inboundEtaText($status, $ownPickup),
            'mode' => $ownPickup ? 'our_pickup' : 'vendor_delivery',
            'mode_label' => $ownPickup ? 'Our Pickup' : 'Vendor Delivery',
            'current_location' => $status === 'received' ? 'Receiving dock' : ($status === 'checking' ? 'Warehouse checking area' : ($ownPickup ? 'In transit (GPS not connected)' : 'Vendor delivery route')),
            'lat' => null,
            'lng' => null,
            'pickup_point' => $ownPickup ? 'Vendor pickup point' : 'Vendor dispatch point',
            'drop_point' => 'Warehouse receiving dock',
            'last_ping_at' => !empty($row['updated_at']) ? (string) $row['updated_at'] : (!empty($row['created_at']) ? (string) $row['created_at'] : $this->now()),
            'live_mode' => $ownPickup ? 'manual_pickup' : 'arrival_monitoring',
        );
    }

    public function getInboundDeliveriesDashboard(array $context, array $filters = array()): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 0);
        $currentBranchId = $this->ctxInt($context, 'branch_id', 0);
        $branchId = $this->selectedBranchId($context, $filters);
        $status = $this->cleanText($filters['status'] ?? '');
        $search = $this->cleanText($filters['search'] ?? '');

        $rows = $this->getInboundDeliveryRows($brandId, $branchId, $status, $search);
        $summary = $this->getInboundDeliverySummary($brandId, $branchId);
        $dropdowns = $this->getInboundDropdowns($brandId, $currentBranchId);

        $hydrated = array();
        foreach ($rows as $row) {
            $hydrated[] = $this->hydrateInboundListRow($row);
        }

        $summary = array_merge($summary, $this->computeInboundExtendedSummary($hydrated));

        return array(
            'meta' => array(
                'logistics_version' => 'inbound_receiving_workspace_v2',
                'brand_id' => $brandId,
                'branch_id' => $currentBranchId,
                'scope_branch_id' => $branchId,
                'scope_label' => $this->branchLabel($branchId, $currentBranchId),
                'note' => 'Inbound list loads summary cards. Open a delivery for full PO, receiving, invoice and payment detail.',
            ),
            'summary' => $summary,
            'dropdowns' => $dropdowns,
            'rows' => $hydrated,
        );
    }

    public function getInboundDeliveryDetail(array $context, int $deliveryId): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 0);
        if ($brandId <= 0 || $deliveryId <= 0) {
            throw new RuntimeException('Inbound delivery id is required.');
        }

        $row = $this->fetchOne(
            "SELECT d.*, gp.id AS gate_pass_id, gp.gate_pass_no, gp.gate_status, gp.checked_in_at, gp.checked_out_at
             FROM " . $this->tableName('inbound_deliveries') . " d
             LEFT JOIN " . $this->tableName('gate_passes') . " gp
                ON gp.brand_id = d.brand_id AND gp.reference_type = 'inbound_delivery' AND gp.reference_id = d.id
             WHERE d.brand_id = ? AND d.id = ?
             LIMIT 1",
            array($brandId, $deliveryId)
        );

        if (empty($row)) {
            throw new RuntimeException('Inbound delivery not found.');
        }

        $hydrated = $this->hydrateInboundRow($row);
        $po = $this->resolveProcurementPoContext($brandId, $hydrated);
        $poId = !empty($po['id']) ? (int) $po['id'] : 0;
        $this->refreshProcurementInvoicePaymentStatus($brandId, $poId);
        $vendor = $this->resolveProcurementVendor((int) ($hydrated['vendor_id'] ?? ($po['vendor_id'] ?? 0)));
        $erpRequestId = (int) ($po['erp_inventory_request_id'] ?? ($po['erp_request_id'] ?? 0));
        $invoices = $this->resolveProcurementInvoicesForPo($brandId, $poId);
        $invoice = $this->pickPrimaryInvoiceForInbound($invoices, $hydrated);
        $payment = $this->resolvePaymentDetailForInbound($brandId, $erpRequestId, $invoice, $invoices, $po);
        $request = $this->resolveErpRequestSummary($erpRequestId);
        $items = $this->buildInboundItemsForDetail($hydrated['items_preview'] ?? array());
        $proof = $this->getInboundProofOfDeliveryDetail($brandId, $hydrated);
        $stockPosted = $this->hasInboundStockPosted($brandId, $deliveryId);
        $timeline = $this->buildInboundEnterpriseTimeline($hydrated, $po, $invoice, $payment, $stockPosted);
        $activity = $this->buildInboundActivityLog($brandId, $hydrated, $po, $erpRequestId, $invoice, $payment);
        $documents = $this->buildInboundDocuments($brandId, $hydrated, $po, $invoices, $proof, $stockPosted);
        $exceptions = $this->buildInboundExceptions($brandId, $hydrated, $items, $po);
        $diagnostics = $this->buildInboundDiagnostics($brandId, $hydrated, $po, $items, $invoices, $payment);
        $warehouseId = (int) ($hydrated['warehouse_id'] ?? 0);
        if ($warehouseId <= 0 && !empty($po['warehouse_id'])) {
            $warehouseId = (int) $po['warehouse_id'];
        }
        $items = $this->enrichInboundItemsWithTracking($brandId, $items);
        $itemBatches = $this->getInboundBatchesByItem($brandId, $items);
        $storageLocations = $this->getInboundStorageLocations($brandId, $warehouseId);

        $stockStatus = $this->inboundStockStatusLabel($hydrated, $items, $stockPosted);
        $invoiceStatus = $this->inboundInvoiceStatusLabel($invoices, $invoice);
        $paymentStatusLabel = $this->inboundPaymentStatusLabel($payment);

        return array(
            'inbound' => array_merge($hydrated, array(
                'receiving_status_label' => $this->inboundReceivingStatusLabel($hydrated, $items, $stockPosted),
                'stock_in_posted' => $stockPosted,
                'stock_status' => $stockStatus,
                'invoice_status' => $invoiceStatus,
                'payment_status_label' => $paymentStatusLabel,
                'next_action' => $this->inboundNextActionLabel($hydrated, $this->buildInboundProcurementContext($brandId, $hydrated), $po, $invoice, $payment, $stockPosted, $items),
                'list_card' => $this->buildInboundListCard($hydrated, $this->buildInboundProcurementContext($brandId, $hydrated)),
            )),
            'po' => $this->buildInboundPoDetail($po, $vendor, $invoices, $payment),
            'vendor' => $this->buildInboundVendorDetail($vendor),
            'po_resolution' => $this->buildInboundPoResolutionDiagnostic($brandId, $hydrated, $po),
            'diagnostics' => $diagnostics,
            'request' => $request,
            'items' => array_values($items),
            'receiving_lines' => array_values($hydrated['receiving_lines'] ?? array()),
            'invoice' => $invoice,
            'invoices' => array_values($invoices),
            'payment' => $payment,
            'documents' => array_values($documents),
            'proof_of_delivery' => $proof,
            'storage_locations' => array_values($storageLocations),
            'item_batches' => $itemBatches,
            'timeline' => array_values($timeline),
            'activity' => array_values($activity),
            'exceptions' => $exceptions,
        );
    }

    protected function hydrateInboundListRow(array $row): array
    {
        $brandId = (int) ($row['brand_id'] ?? 0);
        $row['source_label'] = $this->inboundSourceLabel($row);
        $row['tracking'] = $this->buildInboundTrackingMeta($row);
        $ctx = $this->buildInboundProcurementContext($brandId, $row);
        $row['procurement_context'] = $ctx;
        $row['list_card'] = $this->buildInboundListCard($row, $ctx);
        $row['gate_pass_status'] = !empty($row['gate_status']) ? $row['gate_status'] : 'not_created';
        $row['receiving_status'] = $this->receivingStatus($row);
        $row['stock_in_posted'] = $this->hasInboundStockPosted($brandId, (int) ($row['id'] ?? 0));

        return $row;
    }

    protected function hasInboundStockPosted(int $brandId, int $deliveryId): bool
    {
        if ($brandId <= 0 || $deliveryId <= 0) {
            return false;
        }

        return $this->hasPostedStockMovement($brandId, 'inbound_delivery', $deliveryId, 'stock_in')
            || $this->hasPostedStockMovement($brandId, 'inbound_quarantine', $deliveryId, 'stock_in');
    }

    protected function buildInboundListCard(array $row, array $ctx): array
    {
        $invoice = isset($ctx['invoice']) && is_array($ctx['invoice']) ? $ctx['invoice'] : array();
        $invoices = isset($ctx['invoices']) && is_array($ctx['invoices']) ? $ctx['invoices'] : array();
        $paymentStatus = $this->inboundPaymentStatusLabel(isset($ctx['payment']) && is_array($ctx['payment']) ? $ctx['payment'] : array('payment_status' => ($invoice['payment_status'] ?? 'not_requested')));
        if ($paymentStatus === 'not_requested') {
            $paymentStatus = strtolower(trim((string) ($invoice['payment_status'] ?? 'not_requested')));
        }
        $invoiceStatus = $this->inboundInvoiceStatusLabel($invoices, $invoice);
        $stockPosted = !empty($row['stock_in_posted']);
        $stockStatus = $stockPosted ? 'stock_in_completed' : ((string) ($row['inbound_status'] ?? '') === 'received' ? 'partial_stock_in' : 'not_posted');

        return array(
            'inbound_no' => (string) ($row['delivery_no'] ?? ''),
            'po_no' => (string) ($ctx['po_no'] ?? ''),
            'request_no' => (string) ($ctx['erp_request_no'] ?? ''),
            'vendor_id' => (int) ($row['vendor_id'] ?? ($ctx['vendor_id'] ?? 0)),
            'vendor_name' => (string) ($ctx['vendor_name'] ?? ''),
            'vehicle_ref' => (string) ($row['vehicle_no'] ?? ''),
            'challan_ref' => (string) ($row['challan_no'] ?? ($row['reference_no'] ?? '')),
            'expected_date' => (string) ($row['delivery_date'] ?? ''),
            'receiving_status' => (string) ($row['inbound_status'] ?? 'expected'),
            'stock_status' => $stockStatus,
            'payment_status' => $paymentStatus !== '' ? $paymentStatus : 'not_requested',
            'invoice_status' => $invoiceStatus,
            'po_status' => (string) ($ctx['po_status'] ?? ''),
            'next_action' => $this->inboundNextActionLabel($row, $ctx, array('po_id' => (int) ($ctx['po_id'] ?? 0), 'po_number' => (string) ($ctx['po_no'] ?? ''), 'vendor_accept_status' => (string) ($ctx['po_status'] ?? '')), $invoice, array('payment_status' => $paymentStatus), $stockPosted, array()),
        );
    }

    protected function inboundNextActionLabel(array $row, array $ctx = array(), array $po = array(), array $invoice = array(), array $payment = array(), bool $stockPosted = false, array $items = array()): string
    {
        $refType = strtolower(trim((string) ($row['reference_type'] ?? '')));
        if ($refType === 'prn_replacement') {
            $st = (string) ($row['inbound_status'] ?? 'expected');
            if ($stockPosted) {
                return 'PRN replacement received — Procurement can close PRN';
            }
            if ($st === 'received') {
                return 'PRN replacement — post stock-in';
            }
            if ($st === 'checking') {
                return 'PRN replacement — receive qty and post stock-in';
            }
            if (in_array($st, array('expected', 'arrived'), true)) {
                return 'PRN replacement — mark gate in and receive';
            }

            return 'PRN replacement inbound';
        }

        $st = (string) ($row['inbound_status'] ?? 'expected');
        $poNo = (string) ($ctx['po_no'] ?? ($po['po_number'] ?? ''));
        $vendorAccepted = strtolower(trim((string) ($po['vendor_accept_status'] ?? '')));
        $payStatus = strtolower(trim((string) ($payment['payment_status'] ?? ($ctx['invoice']['payment_status'] ?? ''))));
        $hasInvoice = !empty($invoice['invoice_no']);
        $hasRejected = $this->itemsHaveRejection($items);

        if ($poNo === '' && empty($po['po_id'])) {
            return 'Fix PO linkage';
        }
        if ($poNo !== '' && !in_array($vendorAccepted, array('accepted', 'approved'), true)) {
            return 'Waiting for vendor acceptance';
        }
        if ($st === 'expected' && empty($row['gate_pass_no'])) {
            return $this->isOwnPickup($row) ? 'Mark gate in' : 'Wait for vendor arrival';
        }
        if (in_array($st, array('expected', 'arrived'), true) && empty($row['gate_pass_no'])) {
            return 'Mark gate in';
        }
        if ($st === 'arrived') {
            return 'Start receiving check';
        }
        if ($st === 'checking') {
            if (empty($items)) {
                return 'PO items missing, check PO mapping';
            }
            if ($hasRejected) {
                return 'Raise PRN for rejected/damaged';
            }
            return 'Save receiving lines / mark received';
        }
        if ($st === 'received' && !$stockPosted) {
            return 'Post stock-in';
        }
        if ($stockPosted && $hasRejected) {
            return 'Raise PRN for exceptions';
        }
        if ($stockPosted && !$hasInvoice) {
            return 'Await vendor invoice';
        }
        if ($hasInvoice && $payStatus !== '' && !in_array($payStatus, array('paid', 'not_requested'), true)) {
            $invoiceSent = strtolower(trim((string) ($invoice['finance_send_status'] ?? ''))) === 'sent';
            $ctxInvoices = isset($ctx['invoices']) && is_array($ctx['invoices']) ? $ctx['invoices'] : array();
            if (!$invoiceSent && !empty($ctxInvoices)) {
                foreach ($ctxInvoices as $inv) {
                    if (is_array($inv) && strtolower(trim((string) ($inv['finance_send_status'] ?? ''))) === 'sent') {
                        $invoiceSent = true;
                        break;
                    }
                }
            }
            if ($invoiceSent) {
                return 'Waiting for Finance payment';
            }
            return 'Await vendor invoice submission to Finance';
        }
        if ($stockPosted && $payStatus === 'paid') {
            return 'Close request';
        }
        if ($st === 'rejected') {
            return 'Resolve exception / raise PRN';
        }
        if ($st === 'cancelled') {
            return 'Cancelled';
        }

        return 'View details';
    }

    protected function computeInboundExtendedSummary(array $rows): array
    {
        $today = $this->today();
        $counters = array(
            'expected_today' => 0,
            'gate_in_pending' => 0,
            'checking_in_progress' => 0,
            'partially_received' => 0,
            'stock_in_completed' => 0,
            'exceptions_prn' => 0,
            'payment_pending' => 0,
        );

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            if ((string) ($row['delivery_date'] ?? '') === $today) {
                $counters['expected_today']++;
            }
            $st = (string) ($row['inbound_status'] ?? '');
            if (in_array($st, array('expected', 'arrived'), true) && empty($row['gate_pass_no'])) {
                $counters['gate_in_pending']++;
            }
            if ($st === 'checking') {
                $counters['checking_in_progress']++;
                $counters['partially_received']++;
            }
            if (!empty($row['stock_in_posted']) || $st === 'received') {
                $counters['stock_in_completed']++;
            }
            if (in_array($st, array('rejected', 'cancelled'), true)) {
                $counters['exceptions_prn']++;
            }
            $card = isset($row['list_card']) && is_array($row['list_card']) ? $row['list_card'] : array();
            $pay = strtolower(trim((string) ($card['payment_status'] ?? '')));
            if ($pay !== '' && !in_array($pay, array('paid', 'not_requested', 'rejected', 'cancelled'), true)) {
                $counters['payment_pending']++;
            }
        }

        return $counters;
    }

    protected function inboundReceivingStatusLabel(array $row, array $items, bool $stockPosted): string
    {
        $st = (string) ($row['inbound_status'] ?? 'expected');
        if ($stockPosted || ($st === 'received' && $this->itemsFullyAccepted($items))) {
            return 'stock_in_completed';
        }
        if ($st === 'received') {
            return 'received';
        }
        if ($st === 'checking' && $this->itemsPartiallyAccepted($items)) {
            return 'partially_received';
        }
        if (in_array($st, array('rejected', 'cancelled'), true)) {
            return 'exception';
        }
        if ($this->itemsHaveRejection($items)) {
            return 'receiving_exception';
        }

        return $st;
    }

    protected function itemsFullyAccepted(array $items): bool
    {
        if (empty($items)) {
            return false;
        }
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $ordered = (float) ($item['ordered_qty'] ?? ($item['quantity'] ?? 0));
            $accepted = (float) ($item['accepted_qty'] ?? 0);
            if ($ordered > 0 && $accepted + 0.0001 < $ordered) {
                return false;
            }
        }

        return true;
    }

    protected function itemsPartiallyAccepted(array $items): bool
    {
        $hasAccepted = false;
        $hasPending = false;
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $ordered = (float) ($item['ordered_qty'] ?? ($item['quantity'] ?? 0));
            $accepted = (float) ($item['accepted_qty'] ?? 0);
            if ($accepted > 0) {
                $hasAccepted = true;
            }
            if ($ordered > $accepted + 0.0001) {
                $hasPending = true;
            }
        }

        return $hasAccepted && $hasPending;
    }

    protected function itemsHaveRejection(array $items): bool
    {
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            if ((float) ($item['damaged_qty'] ?? 0) > 0 || (float) ($item['rejected_qty'] ?? 0) > 0) {
                return true;
            }
        }

        return false;
    }

    protected function buildInboundItemsForDetail(array $itemsPreview): array
    {
        $items = array();
        foreach ($itemsPreview as $row) {
            if (!is_array($row)) {
                continue;
            }
            $ordered = (float) ($row['ordered_qty'] ?? ($row['quantity'] ?? 0));
            $accepted = (float) ($row['accepted_qty'] ?? 0);
            $damaged = (float) ($row['damaged_qty'] ?? 0);
            $rejected = (float) ($row['rejected_qty'] ?? 0);
            $received = (float) ($row['received_qty'] ?? 0);
            $already = max($accepted, 0);
            $pending = max($ordered - $accepted - $damaged - $rejected, 0);
            $lineStatus = (string) ($row['line_status'] ?? 'pending');
            if ($ordered > 0 && $accepted >= $ordered) {
                $lineStatus = 'fulfilled';
            } elseif ($accepted > 0) {
                $lineStatus = 'partial';
            } elseif ($damaged > 0 || $rejected > 0) {
                $lineStatus = 'exception';
            }

            $items[] = array(
                'item_id' => (int) ($row['item_id'] ?? 0),
                'item_code' => (string) ($row['item_code'] ?? ($row['sku'] ?? '')),
                'item_name' => (string) ($row['item_name'] ?? 'Item'),
                'uom' => (string) ($row['uom'] ?? ($row['unit_of_measure'] ?? 'EA')),
                'ordered_qty' => $ordered,
                'already_received_qty' => $already,
                'pending_qty' => $pending,
                'current_accepted_qty' => $accepted,
                'rejected_damaged_qty' => $damaged + $rejected,
                'damaged_qty' => $damaged,
                'rejected_qty' => $rejected,
                'received_qty' => $received,
                'receiving_status' => $lineStatus,
                'unit_cost' => (float) ($row['unit_cost'] ?? 0),
                'notes' => (string) ($row['notes'] ?? ''),
                'reject_reason' => (string) ($row['notes'] ?? ($row['reject_reason'] ?? '')),
                'batch_no' => (string) ($row['batch_no'] ?? ''),
                'location_code' => (string) ($row['storage_location'] ?? ($row['location_code'] ?? '')),
                'storage_location' => (string) ($row['storage_location'] ?? ($row['location_code'] ?? '')),
                'storage_location_id' => (int) ($row['storage_location_id'] ?? 0),
                'receiving_remarks' => (string) ($row['receiving_remarks'] ?? ''),
                'mapping_status' => (string) ($row['mapping_status'] ?? ((int) ($row['item_id'] ?? 0) > 0 ? 'mapped' : 'not_mapped')),
                'mapping_note' => (string) ($row['mapping_note'] ?? ''),
            );
        }

        return $items;
    }

    protected function refreshProcurementInvoicePaymentStatus(int $brandId, int $poId): void
    {
        if ($brandId <= 0 || $poId <= 0) {
            return;
        }

        try {
            $invoiceModel = new \App\Models\Procurement\ProcurementInvoiceModel();
            $invoiceModel->syncFinancePaymentStatusesForPo(null, $brandId, $poId);
            return;
        } catch (\Throwable $e) {
            // Fall through to native refresh when CI models are unavailable.
        }

        try {
            $proc = \Config\Procurement_Native_Database::connect();
            $finance = \Config\Finance_Database::connect();
            $res = $proc->query("SELECT id FROM proc_pm_vendor_invoices
                WHERE brand_id = {$brandId} AND po_id = {$poId}
                  AND finance_send_status = 'sent'
                  AND finance_payment_status NOT IN ('paid','rejected','cancelled')");
            if (!$res) {
                return;
            }
            while ($row = $res->fetch_assoc()) {
                $invoiceId = (int) ($row['id'] ?? 0);
                if ($invoiceId <= 0) {
                    continue;
                }
                $bridge = $finance->query("SELECT finance_request_id FROM finance_module_bridge_requests
                    WHERE source_module = 'procurement' AND reference_type = 'proc_pm_vendor_invoice'
                      AND reference_id = {$invoiceId} ORDER BY id DESC LIMIT 1");
                $bridgeRow = ($bridge && ($b = $bridge->fetch_assoc())) ? $b : array();
                $financeRequestId = (int) ($bridgeRow['finance_request_id'] ?? 0);
                if ($financeRequestId <= 0) {
                    continue;
                }
                $payRes = $finance->query("SELECT status, bank_reference_no, paid_at, amount FROM finance_bank_payment_requests
                    WHERE finance_request_id = {$financeRequestId} ORDER BY id DESC LIMIT 1");
                $payRow = ($payRes && ($p = $payRes->fetch_assoc())) ? $p : array();
                if (strtolower((string) ($payRow['status'] ?? '')) !== 'paid') {
                    continue;
                }
                \App\Services\finance\ProcurementPaymentWritebackNative::applyInvoicePaymentStatus($invoiceId, $brandId, array(
                    'status' => 'paid',
                    'bank_reference_no' => (string) ($payRow['bank_reference_no'] ?? ''),
                    'paid_at' => (string) ($payRow['paid_at'] ?? date('Y-m-d H:i:s')),
                    'amount' => (float) ($payRow['amount'] ?? 0),
                ));
            }
        } catch (\Throwable $e) {
            // Non-blocking.
        }
    }


    protected function resolveProcurementInvoicesForPo(int $brandId, int $poId): array
    {
        if ($brandId <= 0 || $poId <= 0) {
            return array();
        }

        try {
            $db = $this->procurementNativeDb();
            $hasStatus = $this->procurementTableHasColumnNative('proc_pm_vendor_invoices', 'status');
            $sql = 'SELECT * FROM proc_pm_vendor_invoices WHERE po_id = ?';
            if ($hasStatus) {
                $sql .= " AND status != 'deleted'";
            }
            $sql .= ' ORDER BY id DESC';
            $stmt = $db->prepare($sql);
            if (!$stmt) {
                return array();
            }
            $stmt->bind_param('i', $poId);
            $stmt->execute();
            $result = $stmt->get_result();
            $rows = array();
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $rows[] = $row;
                }
            }
            $stmt->close();

            $out = array();
            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $out[] = array_merge($row, $this->normalizeInboundInvoiceDetail($row));
            }

            return $out;
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function pickPrimaryInvoiceForInbound(array $invoices, array $delivery): array
    {
        if (empty($invoices)) {
            return array();
        }

        $final = null;
        $advance = null;
        foreach ($invoices as $inv) {
            if (!is_array($inv)) {
                continue;
            }
            $type = strtolower(trim((string) ($inv['invoice_type'] ?? 'final')));
            if ($type === 'advance' && $advance === null) {
                $advance = $inv;
            }
            if (in_array($type, array('final', 'balance', 'partial'), true) && $final === null) {
                $final = $inv;
            }
        }

        $picked = $final ?: ($advance ?: $invoices[0]);

        return $this->normalizeInboundInvoiceDetail($picked);
    }

    protected function normalizeInboundInvoiceDetail(array $inv): array
    {
        if (empty($inv)) {
            return array();
        }

        $type = strtolower(trim((string) ($inv['invoice_type'] ?? 'final')));
        $docQuality = strtolower(trim((string) ($inv['document_quality'] ?? ($inv['verification_status'] ?? ''))));
        $verification = strtolower(trim((string) ($inv['invoice_status'] ?? ($inv['verification_status'] ?? ''))));
        $attachment = $this->resolveDocumentAttachment($inv);

        return array(
            'invoice_id' => (int) ($inv['id'] ?? 0),
            'invoice_no' => (string) ($inv['invoice_no'] ?? ''),
            'invoice_type' => $type !== '' ? $type : 'final',
            'invoice_date' => (string) ($inv['invoice_date'] ?? ($inv['created_at'] ?? '')),
            'invoice_amount' => (float) ($inv['total_amount'] ?? 0),
            'tax_amount' => (float) ($inv['tax_amount'] ?? ($inv['gst_amount'] ?? 0)),
            'total_amount' => (float) ($inv['total_amount'] ?? 0),
            'document_quality' => $docQuality !== '' ? $docQuality : 'unknown',
            'verification_status' => $verification !== '' ? $verification : 'pending',
            'finance_send_status' => (string) ($inv['finance_send_status'] ?? 'not_sent'),
            'finance_payment_status' => (string) ($inv['finance_payment_status'] ?? 'not_requested'),
            'payment_status' => (string) ($inv['finance_payment_status'] ?? 'not_requested'),
            'attachment_path' => (string) $attachment['path'],
            'attachment_url' => (string) $attachment['url'],
            'attachment_file_name' => (string) $attachment['file_name'],
            'attachment_status' => (string) $attachment['status'],
            'attachment_message' => (string) $attachment['message'],
            'advance_amount' => (float) ($inv['advance_amount'] ?? 0),
            'finance_sent_at' => (string) ($inv['finance_sent_at'] ?? ''),
            'payment_advice_status' => (string) ($inv['payment_advice_status'] ?? 'not_generated'),
            'vendor_payment_mail_status' => (string) ($inv['vendor_payment_mail_status'] ?? 'not_sent'),
            'vendor_payment_receipt_sent' => in_array(strtolower(trim((string) ($inv['vendor_payment_mail_status'] ?? ''))), array('sent', 'resent'), true) ? 'yes' : 'no',
            'vendor_payment_mail_sent_at' => (string) ($inv['vendor_payment_mail_sent_at'] ?? ''),
            'warning' => ($type === 'final' && strtolower((string) ($inv['invoice_status'] ?? '')) === 'sent_to_finance')
                ? ''
                : '',
        );
    }

    protected function resolvePaymentDetailForInbound(int $brandId, int $erpRequestId, array $invoice, array $invoices, array $po): array
    {
        $paymentStatus = strtolower(trim((string) ($invoice['finance_payment_status'] ?? 'not_requested')));
        $financeApproval = 'not_requested';
        $advancePaid = 0.0;
        $finalPaid = 0.0;
        $paymentDate = '';
        $paymentRef = '';
        $balancePayable = (float) ($po['total_amount'] ?? ($po['grand_total'] ?? 0));

        foreach ($invoices as $inv) {
            if (!is_array($inv)) {
                continue;
            }
            $type = strtolower(trim((string) ($inv['invoice_type'] ?? '')));
            $pay = strtolower(trim((string) ($inv['finance_payment_status'] ?? '')));
            $amount = (float) ($inv['total_amount'] ?? 0);
            if ($type === 'advance' && $pay === 'paid') {
                $advancePaid += $amount;
            }
            if (in_array($type, array('final', 'balance', 'partial'), true) && $pay === 'paid') {
                $finalPaid += $amount;
            }
            if ($pay === 'paid' && $paymentDate === '') {
                $paymentDate = (string) ($inv['finance_paid_at'] ?? ($inv['updated_at'] ?? ''));
                $paymentRef = (string) ($inv['payment_reference_no'] ?? ($inv['payment_reference'] ?? ($inv['finance_payment_ref'] ?? '')));
            }
        }

        $paymentAdviceStatus = strtolower(trim((string) ($invoice['payment_advice_status'] ?? 'not_generated')));
        $vendorMailStatus = strtolower(trim((string) ($invoice['vendor_payment_mail_status'] ?? 'not_sent')));
        $vendorReceiptSent = in_array($vendorMailStatus, array('sent', 'resent'), true) ? 'yes' : 'no';
        $mailSentAt = (string) ($invoice['vendor_payment_mail_sent_at'] ?? '');

        if ($paymentStatus === 'paid') {
            $financeApproval = 'paid';
        } elseif (in_array($paymentStatus, array('pending_finance', 'under_review', 'on_hold'), true)) {
            $financeApproval = 'under_review';
        } elseif (in_array($paymentStatus, array('approved_awaiting_bank', 'sent_to_bank', 'payment_scheduled'), true)) {
            $financeApproval = 'approved';
        } elseif ($paymentStatus === 'rejected') {
            $financeApproval = 'rejected';
        } elseif ((string) ($invoice['finance_send_status'] ?? '') === 'sent') {
            $financeApproval = 'sent_to_finance';
        }

        if ($erpRequestId > 0) {
            try {
                $erpDb = \Config\ERP_Database::connect();
                $erpRow = $erpDb->query("SELECT response_payload_json FROM erp_requests WHERE id = " . (int) $erpRequestId . " LIMIT 1");
                if ($erpRow && ($row = $erpRow->fetch_assoc())) {
                    $response = json_decode((string) ($row['response_payload_json'] ?? ''), true);
                    if (is_array($response) && !empty($response['invoice_payment']) && is_array($response['invoice_payment'])) {
                        $ip = $response['invoice_payment'];
                        $paymentStatus = strtolower(trim((string) ($ip['finance_payment_status'] ?? ($ip['payment_status'] ?? $paymentStatus))));
                        $paymentRef = (string) ($ip['payment_reference'] ?? ($ip['bank_reference'] ?? $paymentRef));
                        $paymentDate = (string) ($ip['paid_at'] ?? ($ip['payment_date'] ?? $paymentDate));
                        $advancePaid = (float) ($ip['paid_advance_amount'] ?? $advancePaid);
                        $finalPaid = (float) ($ip['paid_final_amount'] ?? ($ip['paid_amount'] ?? $finalPaid));
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        $poAmount = (float) ($po['total_amount'] ?? ($po['grand_total'] ?? 0));
        if ($poAmount > 0) {
            $balancePayable = max($poAmount - $advancePaid - $finalPaid, 0);
        }

        return array(
            'finance_approval_status' => $financeApproval,
            'payment_status' => $paymentStatus !== '' ? $paymentStatus : 'not_requested',
            'advance_paid_amount' => $advancePaid,
            'final_paid_amount' => $finalPaid,
            'balance_payable' => $balancePayable,
            'payment_date' => $paymentDate,
            'payment_reference_no' => $paymentRef,
            'payment_advice_status' => $paymentAdviceStatus !== '' ? $paymentAdviceStatus : 'not_generated',
            'vendor_payment_mail_status' => $vendorMailStatus !== '' ? $vendorMailStatus : 'not_sent',
            'vendor_payment_receipt_sent' => $vendorReceiptSent,
            'vendor_payment_mail_sent_at' => $mailSentAt,
            'read_only' => true,
        );
    }

    protected function buildInboundPoDetail(array $po, array $vendor, array $invoices, array $payment): array
    {
        if (empty($po)) {
            return array();
        }

        $advanceRequired = false;
        $advancePaid = false;
        $advanceAmount = 0.0;
        foreach ($invoices as $inv) {
            if (!is_array($inv)) {
                continue;
            }
            if (strtolower(trim((string) ($inv['invoice_type'] ?? ''))) === 'advance') {
                $advanceRequired = true;
                $advanceAmount = (float) ($inv['total_amount'] ?? ($inv['advance_amount'] ?? 0));
                if (strtolower(trim((string) ($inv['finance_payment_status'] ?? ''))) === 'paid') {
                    $advancePaid = true;
                }
            }
        }

        return array(
            'po_id' => (int) ($po['id'] ?? 0),
            'po_number' => (string) ($po['po_no'] ?? ''),
            'po_date' => (string) ($po['po_date'] ?? ($po['created_at'] ?? '')),
            'vendor_name' => (string) ($vendor['vendor_name'] ?? ($po['vendor_name'] ?? '')),
            'po_amount' => (float) ($po['total_amount'] ?? ($po['grand_total'] ?? 0)),
            'payment_terms' => (string) ($po['payment_terms'] ?? ($po['payment_term'] ?? '')),
            'delivery_location' => (string) ($po['delivery_location'] ?? ($po['ship_to'] ?? '')),
            'expected_delivery_date' => (string) ($po['expected_delivery_date'] ?? ($po['delivery_date'] ?? '')),
            'procurement_reference' => (string) ($po['sourcing_request_id'] ?? ''),
            'finance_approval_reference' => (string) ($po['finance_handoff_id'] ?? ''),
            'vendor_accept_status' => (string) ($po['vendor_accept_status'] ?? ''),
            'advance_required' => $advanceRequired,
            'advance_paid' => $advancePaid,
            'advance_amount' => $advanceAmount,
            'balance_payable' => (float) ($payment['balance_payable'] ?? 0),
        );
    }


    protected function buildInboundPoResolutionDiagnostic(int $brandId, array $delivery, array $po): array
    {
        $resolved = !empty($po['id']);
        return array(
            'resolved' => $resolved,
            'message' => $resolved
                ? ('PO resolved by ' . (string) ($po['_resolved_by'] ?? 'purchase_order_id'))
                : 'No matching Procurement PO was found for this inbound delivery. Check source_module, reference_type and reference_id.',
            'source_module' => (string) ($delivery['source_module'] ?? ''),
            'reference_type' => (string) ($delivery['reference_type'] ?? ''),
            'reference_id' => (int) ($delivery['reference_id'] ?? 0),
            'vendor_id' => (int) ($delivery['vendor_id'] ?? 0),
            'delivery_date' => (string) ($delivery['delivery_date'] ?? ''),
            'resolve_reason' => $resolved ? (string) ($po['_resolved_by'] ?? '') : '',
            'po_id' => (int) ($po['id'] ?? 0),
            'brand_id' => $brandId,
        );
    }

    protected function buildInboundVendorDetail(array $vendor): array
    {
        if (empty($vendor)) {
            return array();
        }

        return array(
            'vendor_id' => (int) ($vendor['id'] ?? 0),
            'vendor_name' => (string) ($vendor['vendor_name'] ?? ''),
            'contact_person' => (string) ($vendor['contact_person'] ?? ($vendor['primary_contact'] ?? '')),
            'phone' => (string) ($vendor['phone'] ?? ($vendor['mobile'] ?? '')),
            'email' => (string) ($vendor['email'] ?? ''),
        );
    }

    protected function resolveErpRequestSummary(int $erpRequestId): array
    {
        if ($erpRequestId <= 0) {
            return array();
        }

        try {
            $erpDb = \Config\ERP_Database::connect();
            $erpRow = $erpDb->query("SELECT id, request_no, request_type, status, fulfillment_status, created_at FROM erp_requests WHERE id = " . (int) $erpRequestId . " LIMIT 1");
            if ($erpRow && ($row = $erpRow->fetch_assoc())) {
                return array(
                    'erp_request_id' => (int) ($row['id'] ?? 0),
                    'request_no' => (string) ($row['request_no'] ?? ''),
                    'request_type' => (string) ($row['request_type'] ?? ''),
                    'status' => (string) ($row['status'] ?? ''),
                    'fulfillment_status' => (string) ($row['fulfillment_status'] ?? ''),
                    'created_at' => (string) ($row['created_at'] ?? ''),
                );
            }
        } catch (\Throwable $e) {
        }

        return array();
    }

    protected function getInboundProofOfDeliveryDetail(int $brandId, array $delivery): array
    {
        $proofs = array();
        try {
            $proofs = $this->fetchAll(
                "SELECT * FROM " . $this->tableName('delivery_proofs') . "
                 WHERE brand_id = ? AND reference_type = 'inbound_delivery' AND reference_id = ?
                 ORDER BY id DESC LIMIT 5",
                array($brandId, (int) ($delivery['id'] ?? 0))
            );
        } catch (\Throwable $e) {
            $proofs = array();
        }

        $latest = isset($proofs[0]) ? $proofs[0] : array();
        $parsed = $this->parseProofReceiver((string) ($latest['proof_value'] ?? ''));

        return array(
            'delivery_challan_no' => (string) ($delivery['challan_no'] ?? ($delivery['reference_no'] ?? '')),
            'vehicle_no' => (string) ($delivery['vehicle_no'] ?? ''),
            'driver_name' => (string) ($delivery['driver_name'] ?? ''),
            'gate_pass_reference' => (string) ($delivery['gate_pass_no'] ?? ''),
            'proof_file' => (string) ($latest['proof_value'] ?? ''),
            'proof_type' => (string) ($latest['proof_type'] ?? ''),
            'received_by' => (string) ($parsed['receiver_name'] ?? ''),
            'received_at' => (string) ($latest['uploaded_at'] ?? ($delivery['checked_in_at'] ?? '')),
            'remarks' => (string) ($parsed['remarks'] ?? ''),
            'has_proof' => !empty($latest),
            'can_upload' => false,
            'upload_note' => 'Proof upload is not enabled yet.',
        );
    }

    protected function inboundStockStatusLabel(array $row, array $items, bool $stockPosted): string
    {
        if ($stockPosted) {
            return 'stock_in_completed';
        }
        if ((string) ($row['inbound_status'] ?? '') === 'received') {
            return 'partial_stock_in';
        }

        return 'not_posted';
    }

    protected function inboundInvoiceStatusLabel(array $invoices, array $primaryInvoice = array()): string
    {
        if (!empty($invoices)) {
            foreach ($invoices as $inv) {
                if (!is_array($inv)) {
                    continue;
                }
                $pay = strtolower(trim((string) ($inv['finance_payment_status'] ?? '')));
                if ($pay === 'paid') {
                    return 'paid';
                }
                $send = strtolower(trim((string) ($inv['finance_send_status'] ?? '')));
                if ($send === 'sent') {
                    return 'sent_to_finance';
                }
            }
            return 'final_received';
        }
        if (!empty($primaryInvoice['invoice_no'])) {
            $type = strtolower(trim((string) ($primaryInvoice['invoice_type'] ?? 'final')));
            if ($type === 'advance') {
                return 'advance_received';
            }
            return 'final_received';
        }

        return 'not_received';
    }

    protected function inboundPaymentStatusLabel(array $payment): string
    {
        $status = strtolower(trim((string) ($payment['payment_status'] ?? 'not_requested')));
        return $status !== '' ? $status : 'not_requested';
    }

    protected function buildInboundDiagnostics(int $brandId, array $delivery, array $po, array $items, array $invoices, array $payment): array
    {
        $poDiag = $this->buildInboundPoResolutionDiagnostic($brandId, $delivery, $po);

        return array_merge($poDiag, array(
            'items_count' => count($items),
            'invoices_count' => count($invoices),
            'has_payment' => strtolower(trim((string) ($payment['payment_status'] ?? ''))) !== '' && strtolower(trim((string) ($payment['payment_status'] ?? ''))) !== 'not_requested',
            'erp_request_id' => (int) ($po['erp_inventory_request_id'] ?? 0),
            'po_id' => (int) ($po['id'] ?? 0),
        ));
    }

    protected function buildInboundDocuments(int $brandId, array $delivery, array $po, array $invoices, array $proof, bool $stockPosted): array
    {
        $docs = array();

        $docs[] = $this->buildInboundDocumentCard('delivery_challan', 'Delivery Challan', array(
            'status' => !empty($proof['delivery_challan_no']) ? 'available' : 'missing',
            'reference' => (string) ($proof['delivery_challan_no'] ?? ($delivery['vehicle_no'] ?? '')),
            'message' => !empty($proof['delivery_challan_no']) ? '' : 'No delivery challan recorded yet.',
            'source' => 'proof_of_delivery',
        ));

        $docs[] = $this->buildInboundDocumentCard('gate_pass', 'Gate Pass', array(
            'status' => !empty($delivery['gate_pass_no']) ? 'available' : 'missing',
            'reference' => (string) ($delivery['gate_pass_no'] ?? ''),
            'uploaded_at' => (string) ($delivery['checked_in_at'] ?? ''),
            'message' => !empty($delivery['gate_pass_no']) ? '' : 'Gate pass not created yet.',
            'source' => 'gate_pass',
        ));

        $podAttachment = $this->resolveDocumentAttachment(array(
            'attachment_path' => (string) ($proof['proof_file'] ?? ''),
            'attachment_original_name' => (string) ($proof['proof_type'] ?? 'proof_of_delivery'),
        ));
        if ($podAttachment['status'] === 'available') {
            $docs[] = $this->buildInboundDocumentCard('proof_of_delivery', 'Proof of Delivery', array(
                'status' => 'available',
                'reference' => (string) ($proof['delivery_challan_no'] ?? ''),
                'path' => $podAttachment['path'],
                'url' => $podAttachment['url'],
                'file_name' => $podAttachment['file_name'],
                'uploaded_at' => (string) ($proof['received_at'] ?? ''),
                'uploaded_by' => (string) ($proof['received_by'] ?? ''),
                'source' => 'proof_of_delivery',
            ));
        } else {
            $docs[] = $this->buildInboundDocumentCard('proof_of_delivery', 'Proof of Delivery', array(
                'status' => 'not_enabled',
                'message' => 'Proof upload is not enabled yet.',
                'source' => 'proof_of_delivery',
            ));
        }

        $vendorInvoiceCard = null;
        foreach ($invoices as $inv) {
            if (!is_array($inv)) {
                continue;
            }
            $attachment = $this->resolveDocumentAttachment($inv);
            $candidate = $this->buildInboundDocumentCard('vendor_invoice', 'Vendor Invoice', array(
                'status' => !empty($inv['invoice_no']) ? $attachment['status'] : 'missing',
                'reference' => (string) ($inv['invoice_no'] ?? ''),
                'path' => $attachment['path'],
                'url' => $attachment['url'],
                'file_name' => $attachment['file_name'],
                'message' => !empty($inv['invoice_no'])
                    ? ($attachment['message'] !== '' ? $attachment['message'] : ($attachment['status'] === 'missing' ? 'Invoice record found, but no file attached.' : ''))
                    : 'No vendor invoice recorded yet.',
                'source' => 'procurement_invoice',
            ));
            if ($vendorInvoiceCard === null || $candidate['status'] === 'available') {
                $vendorInvoiceCard = $candidate;
            }
            if ($candidate['status'] === 'available') {
                break;
            }
        }
        $docs[] = $vendorInvoiceCard ?: $this->buildInboundDocumentCard('vendor_invoice', 'Vendor Invoice', array(
            'status' => 'missing',
            'message' => 'No vendor invoice recorded yet.',
            'source' => 'procurement_invoice',
        ));

        $docs[] = $this->buildInboundDocumentCard('grn', 'GRN / Stock-In', array(
            'status' => $stockPosted ? 'available' : 'missing',
            'reference' => (string) ($delivery['delivery_no'] ?? ''),
            'message' => $stockPosted ? '' : 'Stock-in not posted yet.',
            'source' => 'inventory_stock_in',
        ));

        $docs[] = $this->buildInboundDocumentCard('damage_photos', 'Damage Photos', array(
            'status' => 'not_enabled',
            'message' => 'Damage photo upload is not enabled yet.',
            'source' => 'receiving_exception',
        ));

        $docs[] = $this->buildInboundDocumentCard('return_prn', 'Return / PRN Document', array(
            'status' => 'missing',
            'message' => 'PRN document will appear after purchase return is raised.',
            'source' => 'purchase_return',
        ));

        return $docs;
    }

    protected function buildInboundExceptions(int $brandId, array $delivery, array $items, array $po): array
    {
        $lineExceptions = array();
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $rejected = (float) ($item['rejected_qty'] ?? 0);
            $damaged = (float) ($item['damaged_qty'] ?? 0);
            if ($rejected <= 0 && $damaged <= 0) {
                continue;
            }
            $lineExceptions[] = array(
                'item_code' => (string) ($item['item_code'] ?? ''),
                'item_name' => (string) ($item['item_name'] ?? ''),
                'rejected_qty' => $rejected,
                'damaged_qty' => $damaged,
                'reason' => (string) ($item['notes'] ?? ''),
                'type' => $damaged > 0 ? 'damaged_goods' : 'quality_rejected',
            );
        }

        $inboundStatus = (string) ($delivery['inbound_status'] ?? '');
        $hasException = !empty($lineExceptions) || in_array($inboundStatus, array('rejected', 'cancelled'), true);
        $prnAllowed = in_array($inboundStatus, array('arrived', 'checking', 'rejected', 'received'), true) || !empty($lineExceptions);

        $openPrn = array();
        $deliveryId = (int) ($delivery['id'] ?? 0);
        if ($deliveryId > 0) {
            try {
                $requestsModel = new InventoryRequestsModel();
                $openPrn = $requestsModel->findPurchaseReturnForInbound($brandId, $deliveryId);
            } catch (\Throwable $e) {
                $openPrn = array();
            }
        }
        $hasOpenPrn = !empty($openPrn['id'])
            && !in_array(strtolower((string) ($openPrn['request_status'] ?? '')), array('closed', 'cancelled', 'completed'), true);

        $guidance = $hasException
            ? 'Rejected or damaged quantity detected. Raise PRN or request vendor replacement/refund.'
            : 'No receiving exceptions found.';
        if ($hasOpenPrn && in_array($inboundStatus, array('received'), true)) {
            $guidance = 'Main receiving completed with open PRN. PRN ' . ($openPrn['request_no'] ?? '') . ' is still pending settlement.';
        }

        return array(
            'has_exception' => $hasException,
            'inbound_hold' => in_array($inboundStatus, array('rejected', 'cancelled'), true),
            'line_exceptions' => $lineExceptions,
            'prn_available' => $prnAllowed && !$hasOpenPrn,
            'open_prn' => $hasOpenPrn ? array(
                'erp_request_id' => (int) ($openPrn['id'] ?? 0),
                'request_no' => (string) ($openPrn['request_no'] ?? ''),
                'request_status' => (string) ($openPrn['request_status'] ?? ''),
                'fulfillment_status' => (string) ($openPrn['fulfillment_status'] ?? ''),
            ) : null,
            'has_open_prn' => $hasOpenPrn,
            'guidance' => $guidance,
            'exception_types' => array(
                'short_received', 'excess_received', 'damaged_goods', 'wrong_item',
                'quality_hold', 'missing_invoice', 'missing_delivery_challan',
                'vehicle_document_mismatch', 'partial_delivery',
            ),
        );
    }

    protected function buildInboundEnterpriseTimeline(array $row, array $po, array $invoice, array $payment, bool $stockPosted = false): array
    {
        $inboundStatus = (string) ($row['inbound_status'] ?? 'expected');
        $gateStatus = (string) ($row['gate_status'] ?? '');
        $vendorAccepted = strtolower(trim((string) ($po['vendor_accept_status'] ?? '')));
        $invoiceSent = (string) ($invoice['finance_send_status'] ?? '') === 'sent';
        $payStatus = strtolower(trim((string) ($payment['payment_status'] ?? '')));

        $steps = array(
            array('key' => 'po_created', 'label' => 'PO Created', 'state' => !empty($po) ? 'done' : 'pending', 'at' => (string) ($po['created_at'] ?? ''), 'module' => 'Procurement'),
            array('key' => 'vendor_accepted', 'label' => 'Vendor Accepted', 'state' => in_array($vendorAccepted, array('accepted', 'approved'), true) ? 'done' : (!empty($po) ? 'current' : 'pending'), 'at' => (string) ($po['vendor_accepted_at'] ?? ($po['updated_at'] ?? '')), 'module' => 'Vendor'),
            array('key' => 'expected_delivery', 'label' => 'Expected Delivery', 'state' => $inboundStatus === 'expected' ? 'current' : 'done', 'at' => (string) ($row['delivery_date'] ?? ''), 'module' => 'Procurement'),
            array('key' => 'gate_in', 'label' => 'Gate In', 'state' => in_array($gateStatus, array('checked_in'), true) || in_array($inboundStatus, array('arrived', 'checking', 'received'), true) ? 'done' : ($inboundStatus === 'expected' ? 'pending' : 'current'), 'at' => (string) ($row['checked_in_at'] ?? ''), 'module' => 'Gate'),
            array('key' => 'receiving_check', 'label' => 'Receiving Check', 'state' => in_array($inboundStatus, array('checking', 'received'), true) ? ($inboundStatus === 'checking' ? 'current' : 'done') : 'pending', 'at' => in_array($inboundStatus, array('checking', 'received'), true) ? (string) ($row['updated_at'] ?? '') : '', 'module' => 'Inventory'),
            array('key' => 'exception', 'label' => 'Exception / Hold', 'state' => in_array($inboundStatus, array('rejected', 'cancelled'), true) ? 'blocked' : 'pending', 'at' => in_array($inboundStatus, array('rejected', 'cancelled'), true) ? (string) ($row['updated_at'] ?? '') : '', 'module' => 'Inventory'),
            array('key' => 'stock_in', 'label' => 'Stock-In Posted', 'state' => $stockPosted ? 'done' : 'pending', 'at' => $stockPosted ? (string) ($row['updated_at'] ?? '') : '', 'module' => 'Inventory', 'remarks' => 'Derived from stock movement status'),
            array('key' => 'invoice_received', 'label' => 'Invoice Received', 'state' => !empty($invoice['invoice_no']) ? 'done' : 'pending', 'at' => (string) ($invoice['invoice_date'] ?? ($invoice['created_at'] ?? '')), 'module' => 'Procurement'),
            array('key' => 'finance_payment', 'label' => 'Finance Payment', 'state' => $payStatus === 'paid' ? 'done' : ($invoiceSent ? 'current' : 'pending'), 'at' => (string) ($payment['payment_date'] ?? ''), 'module' => 'Finance', 'remarks' => $invoiceSent ? '' : 'Workflow status — invoice not sent to Finance yet'),
            array('key' => 'closed', 'label' => 'Closed', 'state' => ($payStatus === 'paid' && $inboundStatus === 'received') ? 'done' : 'pending', 'at' => ($payStatus === 'paid' && $inboundStatus === 'received') ? (string) ($payment['payment_date'] ?? '') : '', 'module' => 'ERP'),
        );

        if (!in_array($inboundStatus, array('rejected', 'cancelled'), true)) {
            foreach ($steps as $i => $step) {
                if ($step['key'] === 'exception') {
                    $steps[$i]['state'] = 'pending';
                }
            }
        }

        return $steps;
    }

    protected function buildInboundActivityLog(int $brandId, array $delivery, array $po, int $erpRequestId, array $invoice, array $payment): array
    {
        $events = array();
        if (!empty($po['vendor_accept_status']) && strtolower((string) $po['vendor_accept_status']) === 'accepted') {
            $events[] = array('label' => 'PO accepted by vendor', 'at' => (string) ($po['vendor_accepted_at'] ?? ($po['updated_at'] ?? '')));
        }
        if (!empty($delivery['created_at'])) {
            $events[] = array('label' => 'Inbound created', 'at' => (string) $delivery['created_at']);
        }
        if (!empty($delivery['gate_pass_no'])) {
            $events[] = array('label' => 'Gate pass generated', 'at' => (string) ($delivery['checked_in_at'] ?? ''));
        }
        if (in_array((string) ($delivery['inbound_status'] ?? ''), array('checking', 'received'), true)) {
            $events[] = array('label' => 'Goods receiving started', 'at' => (string) ($delivery['updated_at'] ?? ''));
        }
        if (!empty($invoice['invoice_no'])) {
            $events[] = array('label' => 'Invoice uploaded (' . $invoice['invoice_no'] . ')', 'at' => (string) ($invoice['finance_sent_at'] ?? ''));
        }
        if (strtolower(trim((string) ($payment['payment_status'] ?? ''))) === 'paid') {
            $events[] = array('label' => 'Finance payment recorded', 'at' => (string) ($payment['payment_date'] ?? ''));
        }
        if ((string) ($delivery['inbound_status'] ?? '') === 'received') {
            $events[] = array('label' => 'Stock-in posted / received', 'at' => (string) ($delivery['updated_at'] ?? ''));
        }

        if ($erpRequestId > 0) {
            try {
                $erpDb = \Config\ERP_Database::connect();
                $result = $erpDb->query("SELECT event_type, event_label, created_at FROM erp_request_events WHERE request_id = " . (int) $erpRequestId . " ORDER BY id DESC LIMIT 8");
                if ($result) {
                    while ($ev = $result->fetch_assoc()) {
                        $events[] = array(
                            'label' => (string) ($ev['event_label'] ?? ($ev['event_type'] ?? 'Event')),
                            'at' => (string) ($ev['created_at'] ?? ''),
                        );
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        usort($events, function ($a, $b) {
            return strcmp((string) ($b['at'] ?? ''), (string) ($a['at'] ?? ''));
        });

        return array_slice($events, 0, 12);
    }

    protected function getInboundDeliveryRows(int $brandId, int $branchId = 0, string $status = '', string $search = ''): array
    {
        $params = array($brandId);
        $where = array('d.brand_id = ?');

        if ($branchId > 0) {
            $where[] = 'd.branch_id = ?';
            $params[] = $branchId;
        }

        if ($status !== '' && $status !== 'all') {
            $where[] = 'd.inbound_status = ?';
            $params[] = $status;
        }

        if ($search !== '') {
            $where[] = '(d.delivery_no LIKE ? OR d.vehicle_no LIKE ? OR d.driver_name LIKE ? OR d.driver_phone LIKE ? OR d.reference_type LIKE ? OR d.source_module LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql = "SELECT
                    d.*,
                    gp.id AS gate_pass_id,
                    gp.gate_pass_no,
                    gp.gate_status,
                    gp.checked_in_at,
                    gp.checked_out_at
                FROM " . $this->tableName('inbound_deliveries') . " d
                LEFT JOIN " . $this->tableName('gate_passes') . " gp
                    ON gp.brand_id = d.brand_id AND gp.reference_type = 'inbound_delivery' AND gp.reference_id = d.id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY d.delivery_date DESC, d.id DESC
                LIMIT 80";

        return $this->fetchAll($sql, $params);
    }

    protected function getInboundDeliverySummary(int $brandId, int $branchId = 0): array
    {
        $params = array($brandId);
        $where = array('brand_id = ?');

        if ($branchId > 0) {
            $where[] = 'branch_id = ?';
            $params[] = $branchId;
        }

        $row = $this->fetchOne("SELECT
                    COUNT(*) AS total_inbound,
                    SUM(CASE WHEN inbound_status = 'expected' THEN 1 ELSE 0 END) AS expected,
                    SUM(CASE WHEN inbound_status IN ('arrived','checking') THEN 1 ELSE 0 END) AS checking,
                    SUM(CASE WHEN inbound_status = 'received' THEN 1 ELSE 0 END) AS received,
                    SUM(CASE WHEN vehicle_no IS NOT NULL AND vehicle_no <> '' THEN 1 ELSE 0 END) AS pickup_trips,
                    SUM(CASE WHEN delivery_date = CURDATE() THEN 1 ELSE 0 END) AS expected_today
                FROM " . $this->tableName('inbound_deliveries') . "
                WHERE " . implode(' AND ', $where), $params);

        return array(
            'total_inbound' => (int) ($row['total_inbound'] ?? 0),
            'expected' => (int) ($row['expected'] ?? 0),
            'checking' => (int) ($row['checking'] ?? 0),
            'received' => (int) ($row['received'] ?? 0),
            'pickup_trips' => (int) ($row['pickup_trips'] ?? 0),
            'expected_today' => (int) ($row['expected_today'] ?? 0),
            'scope_branch_id' => $branchId,
        );
    }

    protected function getInboundDropdowns(int $brandId, int $currentBranchId = 0): array
    {
        $warehouses = $this->fetchAll("SELECT id, branch_id, warehouse_code, warehouse_name, warehouse_type, city, status
            FROM " . $this->tableName('warehouses') . "
            WHERE brand_id = ? AND status = 'active'
            ORDER BY is_default DESC, warehouse_name ASC", array($brandId));

        $items = $this->fetchAll("SELECT id, item_code, sku, item_name, item_type, standard_cost, status
            FROM " . $this->tableName('items') . "
            WHERE brand_id = ? AND status = 'active'
            ORDER BY item_name ASC
            LIMIT 150", array($brandId));

        $receivingLocations = $this->fetchAll("SELECT id, branch_id, warehouse_id, location_code, location_name, location_type
            FROM " . $this->tableName('locations') . "
            WHERE brand_id = ? AND status = 'active' AND is_receiving_staging = 1
            ORDER BY warehouse_id, location_name", array($brandId));

        return array(
            'warehouses' => $warehouses,
            'receiving_locations' => $receivingLocations,
            'items' => $items,
            'branches' => $this->getBranchesFromWarehouseInboundAndDispatch($brandId, $currentBranchId),
            'statuses' => array('all', 'expected', 'arrived', 'checking', 'received', 'rejected', 'cancelled'),
            'delivery_modes' => array(
                array('value' => 'vendor_delivery', 'label' => 'Vendor Delivery'),
                array('value' => 'our_pickup', 'label' => 'Our Pickup'),
                array('value' => 'stock_transfer_in', 'label' => 'Transfer Receiving'),
                array('value' => 'replacement_receipt', 'label' => 'Vendor Replacement'),
                array('value' => 'return_receipt', 'label' => 'Return Receiving'),
            ),
            'payment_statuses' => array('all', 'not_requested', 'pending_finance', 'approved_awaiting_bank', 'sent_to_bank', 'paid', 'rejected'),
            'vendors' => $this->getInboundVendorDropdown($brandId),
        );
    }

    protected function getInboundVendorDropdown(int $brandId): array
    {
        if ($brandId <= 0) {
            return array();
        }

        try {
            $db = $this->procurementNativeDb();
            $stmt = $db->prepare('SELECT id, vendor_name FROM proc_vendors WHERE brand_id = ? ORDER BY vendor_name ASC LIMIT 80');
            if (!$stmt) {
                return array(array('id' => 0, 'vendor_name' => 'All vendors'));
            }
            $stmt->bind_param('i', $brandId);
            $stmt->execute();
            $result = $stmt->get_result();
            $rows = array();
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $rows[] = $row;
                }
            }
            $stmt->close();

            $vendors = array(array('id' => 0, 'vendor_name' => 'All vendors'));
            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $vendors[] = array(
                    'id' => (int) ($row['id'] ?? 0),
                    'vendor_name' => (string) ($row['vendor_name'] ?? ''),
                );
            }

            return $vendors;
        } catch (\Throwable $e) {
            return array(array('id' => 0, 'vendor_name' => 'All vendors'));
        }
    }

    protected function getBranchesFromWarehouseInboundAndDispatch(int $brandId, int $currentBranchId = 0): array
    {
        $rows = $this->fetchAll("SELECT DISTINCT branch_id FROM (
                SELECT branch_id FROM " . $this->tableName('warehouses') . " WHERE brand_id = ? AND branch_id IS NOT NULL
                UNION
                SELECT branch_id FROM " . $this->tableName('outbound_dispatches') . " WHERE brand_id = ? AND branch_id IS NOT NULL
                UNION
                SELECT branch_id FROM " . $this->tableName('inbound_deliveries') . " WHERE brand_id = ? AND branch_id IS NOT NULL
            ) x ORDER BY branch_id ASC", array($brandId, $brandId, $brandId));

        $branches = array(array(
            'id' => 0,
            'branch_name' => 'All branches',
            'is_current' => 0,
        ));

        if ($currentBranchId > 0) {
            $branches[] = array(
                'id' => $currentBranchId,
                'branch_name' => 'Current Branch #' . $currentBranchId,
                'is_current' => 1,
            );
        }

        foreach ($rows as $row) {
            $id = (int) ($row['branch_id'] ?? 0);
            if ($id <= 0 || $id === $currentBranchId) {
                continue;
            }

            $branches[] = array(
                'id' => $id,
                'branch_name' => 'Branch #' . $id,
                'is_current' => 0,
            );
        }

        return $branches;
    }

    protected function hydrateInboundRow(array $row): array
    {
        $brandId = (int) ($row['brand_id'] ?? 0);
        $deliveryId = (int) ($row['id'] ?? 0);

        $row['source_label'] = $this->inboundSourceLabel($row);
        $row['tracking'] = $this->buildInboundTrackingMeta($row);
        $row['items_preview'] = $this->getInboundItemsPreview($brandId, $deliveryId);
        $row['receiving_lines'] = $this->getOrBootstrapReceivingLines($brandId, $deliveryId, $row['items_preview']);
        $row['items_preview'] = $this->mergeReceivingIntoItemsPreview($row['items_preview'], $row['receiving_lines']);
        $row['procurement_context'] = $this->buildInboundProcurementContext($brandId, $row);
        $row['timeline'] = $this->buildInboundTimeline($row);
        $row['gate_pass_status'] = !empty($row['gate_status']) ? $row['gate_status'] : 'not_created';
        $row['receiving_status'] = $this->receivingStatus($row);

        return $row;
    }


    protected function getInboundItemsPreview(int $brandId, int $deliveryId): array
    {
        $voucherRows = $this->fetchAll("SELECT
                    vi.item_id,
                    i.item_code,
                    i.sku,
                    i.item_name,
                    vi.quantity,
                    vi.unit_cost,
                    vi.total_value,
                    b.batch_no,
                    s.serial_no,
                    COALESCE(tl.location_code, fl.location_code) AS location_code,
                    COALESCE(tl.location_name, fl.location_name) AS location_name
                FROM " . $this->tableName('stock_vouchers') . " v
                INNER JOIN " . $this->tableName('stock_voucher_items') . " vi ON vi.voucher_id = v.id AND vi.brand_id = v.brand_id
                INNER JOIN " . $this->tableName('items') . " i ON i.id = vi.item_id AND i.brand_id = v.brand_id
                LEFT JOIN " . $this->tableName('batches') . " b ON b.id = vi.batch_id AND b.brand_id = v.brand_id
                LEFT JOIN " . $this->tableName('serials') . " s ON s.id = vi.serial_id AND s.brand_id = v.brand_id
                LEFT JOIN " . $this->tableName('locations') . " fl ON fl.id = vi.from_location_id AND fl.brand_id = v.brand_id
                LEFT JOIN " . $this->tableName('locations') . " tl ON tl.id = vi.to_location_id AND tl.brand_id = v.brand_id
                WHERE v.brand_id = ?
                  AND v.reference_type = 'inbound_delivery'
                  AND v.reference_id = ?
                ORDER BY vi.id ASC
                LIMIT 80", array($brandId, $deliveryId));

        if (!empty($voucherRows)) {
            return $voucherRows;
        }

        $delivery = $this->fetchOne(
            "SELECT *
             FROM " . $this->tableName('inbound_deliveries') . "
             WHERE brand_id = ? AND id = ?
             LIMIT 1",
            array($brandId, $deliveryId)
        );

        if (!empty($delivery)) {
            $refType = strtolower(trim((string) ($delivery['reference_type'] ?? '')));
            $procReturnId = (int) ($delivery['reference_id'] ?? 0);
            if ($refType === 'prn_replacement' && $procReturnId > 0) {
                $prnItems = $this->getPrnReplacementItemsPreviewFromProcurement($brandId, $procReturnId);
                if (!empty($prnItems)) {
                    return $prnItems;
                }
            }

            $po = $this->resolveProcurementPoContext($brandId, $delivery);
            $poId = (int) ($po['id'] ?? 0);
            if ($poId > 0) {
                $poItems = $this->getPoItemsPreviewFromProcurement($brandId, $poId);
                if (!empty($poItems)) {
                    return $poItems;
                }
            }
        }

        return array();
    }

    protected function receivingStatus(array $row): string
    {
        $status = (string) ($row['inbound_status'] ?? 'expected');
        if ($status === 'received') {
            return 'stock_in_ready_or_linked';
        }
        if (in_array($status, array('rejected', 'cancelled'), true)) {
            return 'hold';
        }
        return 'pending';
    }

    protected function buildInboundTimeline(array $row): array
    {
        $status = (string) ($row['inbound_status'] ?? 'expected');
        $gateStatus = (string) ($row['gate_status'] ?? '');
        $ownPickup = $this->isOwnPickup($row);

        return array(
            array('key' => 'created', 'label' => 'Inbound Created', 'state' => 'done', 'time' => (string) ($row['created_at'] ?? '')),
            array('key' => 'pickup', 'label' => $ownPickup ? 'Pickup / Vendor Loading' : 'Vendor Dispatch', 'state' => in_array($status, array('arrived','checking','received'), true) ? 'done' : ($status === 'expected' ? 'active' : 'pending'), 'time' => ''),
            array('key' => 'gatein', 'label' => 'Gate In', 'state' => in_array($gateStatus, array('checked_in'), true) || in_array($status, array('arrived','checking','received'), true) ? 'done' : 'pending', 'time' => (string) ($row['checked_in_at'] ?? '')),
            array('key' => 'checking', 'label' => 'Quantity / Document Check', 'state' => in_array($status, array('checking','received'), true) ? 'done' : ($status === 'arrived' ? 'active' : 'pending'), 'time' => ''),
            array('key' => 'stockin', 'label' => 'Stock In / GRN Link', 'state' => $status === 'received' ? 'done' : 'pending', 'time' => ''),
        );
    }

    public function createExpectedInboundFromPurchaseOrder(array $poPayload)
    {
        $brandId = (int) ($poPayload['brand_id'] ?? 0);
        $branchId = (int) ($poPayload['branch_id'] ?? 0);
        $poId = (int) ($poPayload['po_id'] ?? 0);

        if ($brandId <= 0 || $poId <= 0) {
            throw new RuntimeException('Purchase order context is required to create inbound delivery.');
        }

        $existing = $this->fetchOne(
            "SELECT id, delivery_no, inbound_status
             FROM " . $this->tableName('inbound_deliveries') . "
             WHERE brand_id = ?
               AND source_module = 'procurement'
               AND reference_type = 'purchase_order'
               AND reference_id = ?
             ORDER BY id DESC
             LIMIT 1",
            array($brandId, $poId)
        );

        if (!empty($existing['id'])) {
            return array(
                'id' => (int) $existing['id'],
                'delivery_no' => (string) ($existing['delivery_no'] ?? ''),
                'inbound_status' => (string) ($existing['inbound_status'] ?? 'expected'),
                'already_exists' => true,
            );
        }

        $context = array(
            'brand_id' => $brandId,
            'branch_id' => $branchId > 0 ? $branchId : null,
            'user_id' => 0,
        );

        $deliveryDate = $this->cleanText($poPayload['expected_delivery_date'] ?? '');
        if ($deliveryDate === '') {
            $deliveryDate = $this->today();
        }

        $saved = $this->saveInboundDelivery($context, array(
            'delivery_date' => $deliveryDate,
            'source_module' => 'procurement',
            'reference_type' => 'purchase_order',
            'reference_id' => $poId,
            'vendor_id' => isset($poPayload['vendor_id']) ? (int) $poPayload['vendor_id'] : null,
            'inbound_status' => 'expected',
        ));

        return array(
            'id' => (int) ($saved['id'] ?? 0),
            'delivery_no' => (string) ($saved['delivery_no'] ?? ''),
            'inbound_status' => 'expected',
            'already_exists' => false,
        );
    }

    public function createReplacementInboundFromPrn(array $context)
    {
        $brandId = (int) ($context['brand_id'] ?? 0);
        $poId = (int) ($context['po_id'] ?? 0);
        $procReturnId = (int) ($context['procurement_return_id'] ?? 0);

        if ($brandId <= 0 || $poId <= 0 || $procReturnId <= 0) {
            throw new RuntimeException('PO and procurement return context required for replacement inbound.');
        }

        $existing = $this->fetchOne(
            "SELECT id, delivery_no, inbound_status
             FROM " . $this->tableName('inbound_deliveries') . "
             WHERE brand_id = ?
               AND source_module = 'procurement'
               AND reference_type = 'prn_replacement'
               AND reference_id = ?
             ORDER BY id DESC
             LIMIT 1",
            array($brandId, $procReturnId)
        );

        if (!empty($existing['id'])) {
            return array(
                'id' => (int) $existing['id'],
                'delivery_no' => (string) ($existing['delivery_no'] ?? ''),
                'inbound_status' => (string) ($existing['inbound_status'] ?? 'expected'),
                'already_exists' => true,
            );
        }

        $ctx = array(
            'brand_id' => $brandId,
            'branch_id' => (int) ($context['branch_id'] ?? 0) ?: null,
            'user_id' => 0,
        );

        $remarks = 'Replacement inbound for PRN ' . trim((string) ($context['return_no'] ?? ''));
        $saved = $this->saveInboundDelivery($ctx, array(
            'delivery_date' => $this->today(),
            'source_module' => 'procurement',
            'reference_type' => 'prn_replacement',
            'reference_id' => $procReturnId,
            'vendor_id' => isset($context['vendor_id']) ? (int) $context['vendor_id'] : null,
            'inbound_status' => 'expected',
            'remarks' => $remarks,
            'erp_request_id' => (int) ($context['erp_request_id'] ?? 0) ?: null,
        ));

        return array(
            'id' => (int) ($saved['id'] ?? 0),
            'delivery_no' => (string) ($saved['delivery_no'] ?? ''),
            'inbound_status' => 'expected',
            'already_exists' => false,
            'original_po_id' => $poId,
            'original_inbound_id' => (int) ($context['inbound_delivery_id'] ?? 0),
            'procurement_return_id' => $procReturnId,
            'erp_request_id' => (int) ($context['erp_request_id'] ?? 0),
        );
    }

    public function seedReplacementReceivingLinesFromPrn(int $brandId, int $inboundDeliveryId, int $procReturnId): array
    {
        $brandId = (int) $brandId;
        $inboundDeliveryId = (int) $inboundDeliveryId;
        $procReturnId = (int) $procReturnId;

        if ($brandId <= 0 || $inboundDeliveryId <= 0 || $procReturnId <= 0) {
            throw new RuntimeException('Brand, inbound delivery, and PRN id are required to seed replacement lines.');
        }

        $existing = $this->getInboundReceivingLines($brandId, $inboundDeliveryId);
        if (!empty($existing)) {
            return array('seeded' => 0, 'lines' => $existing, 'already_exists' => true);
        }

        $db = $this->procurementNativeDb();
        $items = array();
        $res = $db->query("SELECT item_id, item_code, item_name, uom, return_qty, replacement_qty, unit_price
            FROM proc_pm_purchase_return_items
            WHERE return_id = " . $procReturnId . "
            ORDER BY line_no ASC, id ASC");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $items[] = $row;
            }
        }

        if (empty($items)) {
            throw new RuntimeException('No PRN return items found to seed replacement receiving lines.');
        }

        $lines = array();
        foreach ($items as $item) {
            $itemCode = trim((string) ($item['item_code'] ?? ''));
            $itemName = trim((string) ($item['item_name'] ?? ''));
            $itemId = (int) ($item['item_id'] ?? 0);
            if ($itemId <= 0) {
                $itemId = $this->resolveInventoryItemId($brandId, $itemCode, $itemName);
            }
            $qty = (float) ($item['replacement_qty'] ?? 0);
            if ($qty <= 0) {
                $qty = (float) ($item['return_qty'] ?? 0);
            }
            if ($itemId <= 0 || $qty <= 0) {
                continue;
            }

            $lines[] = array(
                'item_id' => $itemId,
                'item_code' => $itemCode !== '' ? $itemCode : (string) ($item['item_code'] ?? ''),
                'item_name' => $itemName !== '' ? $itemName : (string) ($item['item_name'] ?? 'Item'),
                'ordered_qty' => $qty,
                'received_qty' => 0,
                'accepted_qty' => $qty,
                'damaged_qty' => 0,
                'rejected_qty' => 0,
                'unit_cost' => (float) ($item['unit_price'] ?? 0),
                'receiving_remarks' => 'Replacement for PRN #' . $procReturnId,
            );
        }

        if (empty($lines)) {
            throw new RuntimeException('PRN items have no replacement quantity to receive.');
        }

        $context = array('brand_id' => $brandId, 'branch_id' => null, 'user_id' => 0);
        $saved = $this->saveInboundReceivingLines($context, array(
            'delivery_id' => $inboundDeliveryId,
            'lines' => $lines,
        ));

        return array(
            'seeded' => (int) ($saved['saved_lines'] ?? count($lines)),
            'lines' => $this->getInboundReceivingLines($brandId, $inboundDeliveryId),
            'already_exists' => false,
        );
    }

    public function getPurchaseReturnsWorkspace(array $context, array $filters = array())
    {
        $brandId = $this->ctxInt($context, 'brand_id', 0);
        if ($brandId <= 0) {
            return array('items' => array(), 'kpis' => array());
        }

        $rows = array();
        try {
            $erpDb = \Config\ERP_Database::connect();
            $res = $erpDb->query("SELECT id, request_no, request_type, request_status, fulfillment_status, created_at
                FROM erp_requests WHERE brand_id = " . (int) $brandId . "
                  AND request_type = 'purchase_return_request'
                  AND request_status NOT IN ('deleted')
                ORDER BY id DESC LIMIT 200");
            if ($res) {
                while ($r = $res->fetch_assoc()) {
                    $rows[] = $r;
                }
            }
        } catch (\Throwable $e) {
            $rows = array();
        }

        $integration = array();
        try {
            $erpDb = \Config\ERP_Database::connect();
            $res = $erpDb->query("SELECT mir.request_id, mir.request_status, mir.error_message, mir.processed_at, mir.created_at
                FROM erp_module_integration_requests mir
                INNER JOIN (
                    SELECT request_id, MAX(id) AS max_id
                    FROM erp_module_integration_requests
                    WHERE source_module = 'inventory'
                      AND target_module = 'procurement'
                      AND request_key = 'inventory.purchase_return_request.procurement_requested'
                    GROUP BY request_id
                ) latest ON latest.max_id = mir.id");
            if ($res) {
                while ($r = $res->fetch_assoc()) {
                    $integration[(int) ($r['request_id'] ?? 0)] = $r;
                }
            }
        } catch (\Throwable $e) {
            $integration = array();
        }

        $proc = array();
        try {
            $db = $this->procurementNativeDb();
            $res = $db->query("SELECT id, return_no, erp_request_id, vendor_name, return_status, prn_status,
                physical_return_status, financial_settlement_status, replacement_status, return_reason, return_type,
                expected_resolution, return_value, vendor_accept_status, inventory_status, dispatch_date,
                dispatch_tracking_no, dispatch_challan_no, inventory_payload_json, created_at
                FROM proc_pm_purchase_returns WHERE brand_id = {$brandId} AND status != 'deleted' ORDER BY id DESC LIMIT 200");
            if ($res) {
                while ($r = $res->fetch_assoc()) {
                    $proc[(int) $r['erp_request_id']] = $r;
                }
            }
        } catch (\Throwable $e) {
        }

        $items = array();
        $kpis = array(
            'total' => 0, 'pending_procurement' => 0, 'vendor_accepted' => 0,
            'return_dispatched' => 0, 'replacement_pending' => 0, 'refund_pending' => 0,
            'credit_note_pending' => 0, 'closed' => 0,
        );

        foreach ($rows as $row) {
            $erpId = (int) ($row['id'] ?? 0);
            $procRow = isset($proc[$erpId]) ? $proc[$erpId] : array();
            $mirRow = isset($integration[$erpId]) ? $integration[$erpId] : array();
            $procPayload = json_decode((string) ($procRow['inventory_payload_json'] ?? ''), true);
            $procPoNo = is_array($procPayload)
                ? (string) ($procPayload['po_no'] ?? ($procPayload['return_details']['original_po_no'] ?? ''))
                : '';
            $prnStatus = strtolower((string) ($procRow['prn_status'] ?? ($procRow['return_status'] ?? ($row['fulfillment_status'] ?? 'submitted'))));
            $item = array(
                'erp_request_id' => $erpId,
                'request_no' => (string) ($row['request_no'] ?? ''),
                'prn_no' => (string) ($procRow['return_no'] ?? ($row['request_no'] ?? '')),
                'po_no' => $procPoNo,
                'vendor_name' => (string) ($procRow['vendor_name'] ?? ''),
                'prn_status' => $prnStatus,
                'physical_return_status' => (string) ($procRow['physical_return_status'] ?? 'not_required'),
                'financial_settlement_status' => (string) ($procRow['financial_settlement_status'] ?? 'not_required'),
                'replacement_status' => (string) ($procRow['replacement_status'] ?? 'not_required'),
                'vendor_accept_status' => (string) ($procRow['vendor_accept_status'] ?? 'pending'),
                'inventory_status' => (string) ($procRow['inventory_status'] ?? ''),
                'return_reason' => (string) ($procRow['return_reason'] ?? ''),
                'expected_resolution' => (string) ($procRow['expected_resolution'] ?? ($procRow['return_type'] ?? '')),
                'procurement_return_id' => (int) ($procRow['id'] ?? 0),
                'return_value' => (float) ($procRow['return_value'] ?? 0),
                'dispatch_date' => (string) ($procRow['dispatch_date'] ?? ''),
                'dispatch_tracking_no' => (string) ($procRow['dispatch_tracking_no'] ?? ''),
                'dispatch_challan_no' => (string) ($procRow['dispatch_challan_no'] ?? ''),
                'integration_status' => (string) ($mirRow['request_status'] ?? 'not_queued'),
                'integration_error' => (string) ($mirRow['error_message'] ?? ''),
                'integration_processed_at' => (string) ($mirRow['processed_at'] ?? ''),
                'created_at' => (string) ($row['created_at'] ?? ''),
                'next_action' => $this->resolvePrnNextAction($prnStatus, $procRow),
            );
            $items[] = $item;
            $kpis['total']++;
            if (in_array($prnStatus, array('submitted', 'sent_to_procurement', 'procurement_review', 'under_procurement_review'), true)) {
                $kpis['pending_procurement']++;
            }
            if ($prnStatus === 'vendor_accepted') {
                $kpis['vendor_accepted']++;
            }
            if (in_array(strtolower((string) ($procRow['physical_return_status'] ?? '')), array('dispatched', 'in_transit'), true)) {
                $kpis['return_dispatched']++;
            }
            if (in_array($prnStatus, array('replacement_pending'), true) || strtolower((string) ($procRow['replacement_status'] ?? '')) === 'expected') {
                $kpis['replacement_pending']++;
            }
            if (in_array(strtolower((string) ($procRow['financial_settlement_status'] ?? '')), array('refund_pending'), true)) {
                $kpis['refund_pending']++;
            }
            if (in_array(strtolower((string) ($procRow['financial_settlement_status'] ?? '')), array('credit_note_pending'), true)) {
                $kpis['credit_note_pending']++;
            }
            if ($prnStatus === 'closed' || strtolower((string) ($procRow['return_status'] ?? '')) === 'closed') {
                $kpis['closed']++;
            }
        }

        return array('items' => $items, 'kpis' => $kpis);
    }

    public function postPurchaseReturnDispatch(array $context, array $payload): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 0);
        $returnId = (int) ($payload['procurement_return_id'] ?? ($payload['return_id'] ?? 0));
        if ($brandId <= 0 || $returnId <= 0) {
            throw new RuntimeException('Procurement return id is required.');
        }

        $db = $this->procurementNativeDb();
        $stmt = $db->prepare(
            "SELECT * FROM proc_pm_purchase_returns
             WHERE id = ? AND brand_id = ? AND status != 'deleted'
             LIMIT 1"
        );
        if (!$stmt) {
            throw new RuntimeException('Unable to read the Procurement return.');
        }
        $stmt->bind_param('ii', $returnId, $brandId);
        $stmt->execute();
        $result = $stmt->get_result();
        $return = $result ? $result->fetch_assoc() : null;
        $stmt->close();
        if (!is_array($return)) {
            throw new RuntimeException('Purchase return not found.');
        }

        $vendorStatus = strtolower(trim((string) ($return['vendor_accept_status'] ?? '')));
        if (!in_array($vendorStatus, array('accepted', 'partially_accepted'), true)) {
            throw new RuntimeException('Vendor must accept the PRN before damaged goods are dispatched.');
        }

        $items = $this->fetchProcurementReturnItems($returnId);
        if (empty($items)) {
            throw new RuntimeException('The PRN has no return item lines.');
        }

        $deliveryId = (int) ($return['inbound_delivery_id'] ?? 0);
        if ($deliveryId <= 0) {
            $inventoryPayload = json_decode((string) ($return['inventory_payload_json'] ?? ''), true);
            if (is_array($inventoryPayload)) {
                $deliveryId = (int) (
                    $inventoryPayload['return_details']['inbound_delivery_id']
                    ?? $inventoryPayload['inbound_delivery_id']
                    ?? $inventoryPayload['source_reference_id']
                    ?? 0
                );
            }
        }

        $delivery = $deliveryId > 0
            ? $this->fetchOne(
                "SELECT * FROM " . $this->tableName('inbound_deliveries') . " WHERE id = ? AND brand_id = ? LIMIT 1",
                array($deliveryId, $brandId)
            )
            : array();
        $branchId = (int) ($return['branch_id'] ?? ($delivery['branch_id'] ?? $this->ctxInt($context, 'branch_id', 0)));
        $warehouseId = (int) ($payload['warehouse_id'] ?? 0);
        if ($warehouseId <= 0) {
            $warehouseId = (int) ($delivery['warehouse_id'] ?? 0);
        }
        if ($warehouseId <= 0) {
            $warehouseId = $this->resolveDefaultWarehouseId($brandId, $branchId);
        }
        if ($warehouseId <= 0) {
            throw new RuntimeException('Unable to resolve the warehouse holding the quarantined goods.');
        }

        $quarantineLocationId = $this->resolveOrCreateQuarantineLocation($context, $warehouseId, $branchId);
        $posting = new InventoryStockPostingService();
        $posted = array();
        $skipped = 0;
        foreach ($items as $item) {
            $itemId = (int) ($item['item_id'] ?? 0);
            $qty = (float) ($item['return_qty'] ?? 0);
            $action = strtolower(trim((string) ($item['action_type'] ?? '')));
            if ($itemId <= 0 || $qty <= 0 || $action === 'scrap') {
                continue;
            }
            if ($this->hasPostedStockMovementForItem($brandId, 'purchase_return', $returnId, 'stock_out', $itemId)) {
                $skipped++;
                continue;
            }

            $posted[] = $posting->postMovement($context, array(
                'item_id' => $itemId,
                'warehouse_id' => $warehouseId,
                'location_id' => $quarantineLocationId,
                'quantity' => $qty,
                'unit_cost' => (float) ($item['unit_price'] ?? 0),
                'voucher_date' => $this->cleanText($payload['dispatch_date'] ?? '') ?: $this->today(),
                'reference_type' => 'purchase_return',
                'reference_id' => $returnId,
                'remarks' => 'Quarantine dispatch for PRN ' . ($return['return_no'] ?? $returnId),
            ), 'stock_out');
        }

        if (empty($posted) && $skipped <= 0) {
            throw new RuntimeException('No dispatchable PRN item lines were found.');
        }

        $dispatchQty = 0.0;
        foreach ($items as $item) {
            if (strtolower(trim((string) ($item['action_type'] ?? ''))) !== 'scrap') {
                $dispatchQty += (float) ($item['return_qty'] ?? 0);
            }
        }
        $this->updateProcurementReturnDispatch($db, $returnId, array(
            'dispatch_date' => $this->cleanText($payload['dispatch_date'] ?? '') ?: $this->today(),
            'dispatched_qty' => $dispatchQty,
            'dispatch_courier' => $this->cleanText($payload['dispatch_courier'] ?? ($payload['courier'] ?? '')),
            'dispatch_vehicle_no' => $this->cleanText($payload['dispatch_vehicle_no'] ?? ''),
            'dispatch_tracking_no' => $this->cleanText($payload['dispatch_tracking_no'] ?? ($payload['tracking_no'] ?? '')),
            'dispatch_challan_no' => $this->cleanText($payload['dispatch_challan_no'] ?? ($payload['challan_no'] ?? '')),
            'dispatch_remarks' => $this->cleanText($payload['dispatch_remarks'] ?? ($payload['remarks'] ?? '')),
            'dispatched_by_user_id' => $this->ctxInt($context, 'user_id', 0) ?: null,
            'return_status' => 'material_dispatched',
            'physical_return_status' => 'dispatched',
            'inventory_status' => 'return_stock_out_posted',
            'updated_at' => $this->now(),
        ));

        return array(
            'procurement_return_id' => $returnId,
            'dispatched_qty' => $dispatchQty,
            'posted_count' => count($posted),
            'already_posted_count' => $skipped,
            'vouchers' => $posted,
        );
    }

    protected function fetchProcurementReturnItems(int $returnId): array
    {
        if ($returnId <= 0) {
            return array();
        }
        return $this->fetchProcurementPoRows(
            'SELECT item_id, item_code, item_name, return_qty, unit_price, action_type
             FROM proc_pm_purchase_return_items WHERE return_id = ? ORDER BY line_no ASC',
            'i',
            array($returnId),
            500
        );
    }

    protected function updateProcurementReturnDispatch(\mysqli $db, int $returnId, array $data): void
    {
        $sets = array();
        $values = array();
        $types = '';
        foreach ($data as $column => $value) {
            if (!$this->procurementTableHasColumnNative('proc_pm_purchase_returns', $column)) {
                continue;
            }
            $sets[] = '`' . str_replace('`', '', $column) . '` = ?';
            $values[] = $value;
            if (is_int($value)) {
                $types .= 'i';
            } elseif (is_float($value)) {
                $types .= 'd';
            } else {
                $types .= 's';
            }
        }
        if (empty($sets)) {
            return;
        }

        $values[] = $returnId;
        $types .= 'i';
        $stmt = $db->prepare('UPDATE proc_pm_purchase_returns SET ' . implode(', ', $sets) . ' WHERE id = ? LIMIT 1');
        if (!$stmt) {
            throw new RuntimeException('Unable to update the Procurement return dispatch status.');
        }
        $bind = array($types);
        foreach ($values as $index => $value) {
            $bind[] = &$values[$index];
        }
        call_user_func_array(array($stmt, 'bind_param'), $bind);
        if (!$stmt->execute()) {
            $message = $stmt->error;
            $stmt->close();
            throw new RuntimeException('Unable to update the Procurement return dispatch status: ' . $message);
        }
        $stmt->close();
    }

    public function resolvePrnNextAction($prnStatus, array $procRow = array())
    {
        $prnStatus = strtolower(trim((string) $prnStatus));
        $physical = strtolower(trim((string) ($procRow['physical_return_status'] ?? 'not_required')));
        $financial = strtolower(trim((string) ($procRow['financial_settlement_status'] ?? 'not_required')));
        $replacement = strtolower(trim((string) ($procRow['replacement_status'] ?? 'not_required')));

        $map = array(
            'submitted' => 'Waiting for Procurement review',
            'sent_to_procurement' => 'Waiting for Procurement review',
            'procurement_review' => 'Procurement to contact vendor',
            'under_procurement_review' => 'Procurement to contact vendor',
            'sent_to_vendor' => 'Waiting for vendor response',
            'vendor_accepted' => ($physical === 'pending_dispatch') ? 'Inventory to dispatch return' : 'Review vendor agreement',
            'vendor_rejected' => 'Procurement review / dispute',
            'disputed' => 'Procurement review / dispute',
            'finance_settlement_pending' => 'Waiting for Finance settlement',
            'replacement_pending' => 'Waiting replacement inbound',
            'settled' => 'Ready to close',
            'closed' => 'Closed',
        );

        if (isset($map[$prnStatus])) {
            return $map[$prnStatus];
        }
        if (in_array($financial, array('refund_pending', 'credit_note_pending', 'sent_to_finance'), true)) {
            return 'Waiting for Finance settlement';
        }
        if (in_array($replacement, array('expected', 'pending'), true)) {
            return 'Waiting replacement inbound';
        }
        if ($replacement === 'received') {
            return 'Inventory to stock-in replacement';
        }

        return 'Review PRN status';
    }

    public function hasOpenPrnForInbound(array $context, $deliveryId)
    {
        $brandId = $this->ctxInt($context, 'brand_id', 0);
        $deliveryId = (int) $deliveryId;
        if ($brandId <= 0 || $deliveryId <= 0) {
            return false;
        }

        $requestsModel = new InventoryRequestsModel();
        $existing = $requestsModel->findPurchaseReturnForInbound($brandId, $deliveryId);
        if (empty($existing['id'])) {
            return false;
        }

        $status = strtolower((string) ($existing['request_status'] ?? ''));
        $fulfillment = strtolower((string) ($existing['fulfillment_status'] ?? ''));

        return !in_array($status, array('closed', 'cancelled', 'completed'), true)
            && !in_array($fulfillment, array('closed'), true);
    }


    protected function getPoItemsPreviewFromProcurement(int $brandId, int $poId): array
    {
        $brandId = (int) $brandId;
        $poId = (int) $poId;

        if ($brandId <= 0 || $poId <= 0) {
            return array();
        }

        try {
            $db = $this->procurementNativeDb();
            $sql = "SELECT poi.id AS po_item_id, poi.item_code, poi.item_name, poi.uom, poi.ordered_qty AS quantity, poi.unit_price AS unit_cost, poi.line_total AS total_value
                FROM proc_pm_purchase_order_items poi
                INNER JOIN proc_pm_purchase_orders po ON po.id = poi.po_id
                WHERE po.brand_id = ? AND po.id = ?
                ORDER BY poi.line_no ASC";
            $stmt = $db->prepare($sql);
            if (!$stmt) {
                return array();
            }
            $stmt->bind_param('ii', $brandId, $poId);
            $stmt->execute();
            $result = $stmt->get_result();
            $rows = array();
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $rows[] = $row;
                }
            }
            $stmt->close();

            if (empty($rows)) {
                return array();
            }

            $preview = array();
            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }

                $itemCode = trim((string) ($row['item_code'] ?? ''));
                $itemName = trim((string) ($row['item_name'] ?? ''));
                $itemId = 0;
                if ($itemCode !== '') {
                    $invItem = $this->fetchOne(
                        "SELECT id FROM " . $this->tableName('items') . " WHERE brand_id = ? AND (item_code = ? OR sku = ?) LIMIT 1",
                        array($brandId, $itemCode, $itemCode)
                    );
                    $itemId = (int) ($invItem['id'] ?? 0);
                }
                if ($itemId <= 0 && $itemName !== '') {
                    $invItem = $this->fetchOne(
                        "SELECT id FROM " . $this->tableName('items') . " WHERE brand_id = ? AND item_name = ? LIMIT 1",
                        array($brandId, $itemName)
                    );
                    $itemId = (int) ($invItem['id'] ?? 0);
                }

                $preview[] = array(
                    'item_id' => $itemId,
                    'po_item_id' => (int) ($row['po_item_id'] ?? 0),
                    'item_code' => $itemCode,
                    'sku' => $itemCode,
                    'item_name' => $itemName !== '' ? $itemName : 'PO item',
                    'uom' => (string) ($row['uom'] ?? 'EA'),
                    'quantity' => (float) ($row['quantity'] ?? 0),
                    'ordered_qty' => (float) ($row['quantity'] ?? 0),
                    'unit_cost' => (float) ($row['unit_cost'] ?? 0),
                    'total_value' => (float) ($row['total_value'] ?? 0),
                    'location_code' => 'Receiving Dock',
                    'location_name' => 'Expected from PO',
                    'mapping_status' => $itemId > 0 ? 'mapped' : 'not_mapped',
                    'mapping_note' => $itemId > 0 ? '' : 'This PO item is not mapped to Inventory item master. Map item code/name before stock-in.',
                );
            }

            return $preview;
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function getPrnReplacementItemsPreviewFromProcurement(int $brandId, int $procReturnId): array
    {
        $brandId = (int) $brandId;
        $procReturnId = (int) $procReturnId;

        if ($brandId <= 0 || $procReturnId <= 0) {
            return array();
        }

        try {
            $db = $this->procurementNativeDb();
            $res = $db->query("SELECT item_id, item_code, item_name, uom, return_qty, replacement_qty, unit_price
                FROM proc_pm_purchase_return_items
                WHERE return_id = " . $procReturnId . "
                ORDER BY line_no ASC, id ASC");
            $rows = array();
            if ($res) {
                while ($row = $res->fetch_assoc()) {
                    $rows[] = $row;
                }
            }

            if (empty($rows)) {
                return array();
            }

            $preview = array();
            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }

                $itemCode = trim((string) ($row['item_code'] ?? ''));
                $itemName = trim((string) ($row['item_name'] ?? ''));
                $itemId = (int) ($row['item_id'] ?? 0);
                if ($itemId <= 0) {
                    $itemId = $this->resolveInventoryItemId($brandId, $itemCode, $itemName);
                }

                $qty = (float) ($row['replacement_qty'] ?? 0);
                if ($qty <= 0) {
                    $qty = (float) ($row['return_qty'] ?? 0);
                }
                if ($qty <= 0) {
                    continue;
                }

                $unitCost = (float) ($row['unit_price'] ?? 0);
                $preview[] = array(
                    'item_id' => $itemId,
                    'item_code' => $itemCode,
                    'sku' => $itemCode,
                    'item_name' => $itemName !== '' ? $itemName : 'Replacement item',
                    'uom' => (string) ($row['uom'] ?? 'EA'),
                    'quantity' => $qty,
                    'ordered_qty' => $qty,
                    'unit_cost' => $unitCost,
                    'total_value' => $qty * $unitCost,
                    'location_code' => 'Receiving Dock',
                    'location_name' => 'PRN replacement qty',
                    'mapping_status' => $itemId > 0 ? 'mapped' : 'not_mapped',
                    'mapping_note' => $itemId > 0 ? '' : 'Map this PRN item to Inventory item master before stock-in.',
                );
            }

            return $preview;
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function resolveInventoryItemId(int $brandId, string $itemCode, string $itemName = ''): int
    {
        $brandId = (int) $brandId;
        $itemCode = trim($itemCode);
        $itemName = trim($itemName);

        if ($brandId <= 0) {
            return 0;
        }

        if ($itemCode !== '') {
            $invItem = $this->fetchOne(
                "SELECT id FROM " . $this->tableName('items') . " WHERE brand_id = ? AND item_code = ? LIMIT 1",
                array($brandId, $itemCode)
            );
            $itemId = (int) ($invItem['id'] ?? 0);
            if ($itemId > 0) {
                return $itemId;
            }

            $invItem = $this->fetchOne(
                "SELECT id FROM " . $this->tableName('items') . " WHERE brand_id = ? AND sku = ? LIMIT 1",
                array($brandId, $itemCode)
            );
            $itemId = (int) ($invItem['id'] ?? 0);
            if ($itemId > 0) {
                return $itemId;
            }
        }

        if ($itemName !== '') {
            $invItem = $this->fetchOne(
                "SELECT id FROM " . $this->tableName('items') . " WHERE brand_id = ? AND item_name = ? LIMIT 1",
                array($brandId, $itemName)
            );
            return (int) ($invItem['id'] ?? 0);
        }

        return 0;
    }

    public function saveInboundDelivery(array $context, array $payload): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 0);
        $branchId = isset($payload['branch_id']) && is_numeric($payload['branch_id']) ? (int) $payload['branch_id'] : $this->ctxInt($context, 'branch_id', 0);
        $userId = $this->ctxInt($context, 'user_id', 0);
        $id = isset($payload['id']) && is_numeric($payload['id']) ? (int) $payload['id'] : 0;

        $referenceType = $this->cleanText($payload['reference_type'] ?? 'vendor_delivery');
        if ($referenceType === '') {
            $referenceType = 'vendor_delivery';
        }

        $warehouseId = isset($payload['warehouse_id']) && is_numeric($payload['warehouse_id']) ? (int) $payload['warehouse_id'] : 0;
        $receivingLocationId = isset($payload['receiving_location_id']) && is_numeric($payload['receiving_location_id']) ? (int) $payload['receiving_location_id'] : 0;
        (new InventoryWarehousePutawayModel($this->db))->validateInboundAssignment(
            $context,
            $warehouseId,
            $receivingLocationId,
            $branchId
        );

        $data = array(
            'brand_id' => $brandId,
            'branch_id' => $branchId > 0 ? $branchId : null,
            'warehouse_id' => $warehouseId,
            'receiving_location_id' => $receivingLocationId,
            'delivery_no' => $this->cleanText($payload['delivery_no'] ?? '') !== '' ? $this->cleanText($payload['delivery_no']) : $this->makeNo('INB'),
            'delivery_date' => $this->cleanText($payload['delivery_date'] ?? '') !== '' ? $this->cleanText($payload['delivery_date']) : $this->today(),
            'source_module' => $this->cleanText($payload['source_module'] ?? '') !== '' ? $this->cleanText($payload['source_module']) : 'procurement',
            'reference_type' => $referenceType,
            'reference_id' => isset($payload['reference_id']) && is_numeric($payload['reference_id']) ? (int) $payload['reference_id'] : null,
            'vendor_id' => isset($payload['vendor_id']) && is_numeric($payload['vendor_id']) ? (int) $payload['vendor_id'] : null,
            'vehicle_no' => $this->cleanText($payload['vehicle_no'] ?? ''),
            'driver_name' => $this->cleanText($payload['driver_name'] ?? ''),
            'driver_phone' => $this->cleanText($payload['driver_phone'] ?? ''),
            'inbound_status' => $this->normalizeInboundStatus($payload['inbound_status'] ?? 'expected'),
            'updated_at' => $this->now(),
        );

        if ($id > 0) {
            $existing = $this->fetchOne("SELECT id FROM " . $this->tableName('inbound_deliveries') . " WHERE id = ? AND brand_id = ?", array($id, $brandId));
            if (empty($existing)) {
                throw new RuntimeException('Inbound delivery not found.');
            }
            $this->updateRows($this->tableName('inbound_deliveries'), $data, array('id' => $id, 'brand_id' => $brandId));
        } else {
            $data['created_by_user_id'] = $userId > 0 ? $userId : null;
            $data['created_at'] = $this->now();
            $id = $this->insertRow($this->tableName('inbound_deliveries'), $data);
        }

        return array('id' => $id, 'delivery_no' => $data['delivery_no']);
    }

    protected function normalizeInboundStatus($status): string
    {
        $status = $this->cleanText($status);
        $allowed = array('expected', 'arrived', 'checking', 'received', 'rejected', 'cancelled');
        return in_array($status, $allowed, true) ? $status : 'expected';
    }

    public function updateInboundDeliveryStatus(array $context, array $payload): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 0);
        $id = isset($payload['id']) && is_numeric($payload['id']) ? (int) $payload['id'] : 0;
        $status = $this->normalizeInboundStatus($payload['status'] ?? 'expected');

        if ($id <= 0) {
            throw new RuntimeException('Inbound delivery id is required.');
        }

        if ($status === 'received') {
            $delivery = $this->fetchOne(
                "SELECT id, reference_type, putaway_status FROM " . $this->tableName('inbound_deliveries') . " WHERE id = ? AND brand_id = ? LIMIT 1",
                array($id, $brandId)
            );
            $referenceType = strtolower(trim((string) ($delivery['reference_type'] ?? '')));
            $protectedLegacy = in_array($referenceType, array('prn_replacement', 'replacement_receipt'), true);
            if (!$protectedLegacy && (string) ($delivery['putaway_status'] ?? '') !== 'completed') {
                throw new RuntimeException('Accepted stock remains pending putaway. Complete the putaway task before marking the inbound received.');
            }
        }

        $this->updateRows($this->tableName('inbound_deliveries'), array(
            'inbound_status' => $status,
            'updated_at' => $this->now(),
        ), array('id' => $id, 'brand_id' => $brandId));

        $delivery = $this->fetchOne("SELECT * FROM " . $this->tableName('inbound_deliveries') . " WHERE id = ? AND brand_id = ?", array($id, $brandId));
        if (!empty($delivery)) {
            $lines = $this->getInboundReceivingLines($brandId, $id);
            $this->writebackLinkedErpRequestFromInbound($brandId, $delivery, $lines, 'status');
        }

        return array('id' => $id, 'status' => $status);
    }

    public function createInboundGatePass(array $context, array $payload): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 0);
        $branchId = $this->ctxInt($context, 'branch_id', 0);
        $userId = $this->ctxInt($context, 'user_id', 0);
        $deliveryId = isset($payload['delivery_id']) && is_numeric($payload['delivery_id']) ? (int) $payload['delivery_id'] : 0;

        if ($deliveryId <= 0) {
            throw new RuntimeException('Inbound delivery id is required.');
        }

        $delivery = $this->fetchOne("SELECT * FROM " . $this->tableName('inbound_deliveries') . " WHERE id = ? AND brand_id = ?", array($deliveryId, $brandId));
        if (empty($delivery)) {
            throw new RuntimeException('Inbound delivery not found.');
        }

        $receivingLocation = array();
        $receivingLocationId = (int) ($delivery['receiving_location_id'] ?? 0);
        $referenceType = strtolower(trim((string) ($delivery['reference_type'] ?? '')));
        $protectedLegacy = in_array($referenceType, array('prn_replacement', 'replacement_receipt'), true);
        if (!$protectedLegacy) {
            (new InventoryWarehousePutawayModel($this->db))->validateInboundAssignment(
                $context,
                (int) ($delivery['warehouse_id'] ?? 0),
                $receivingLocationId,
                (int) ($delivery['branch_id'] ?? 0)
            );
            $receivingLocation = $this->fetchOne(
                "SELECT location_code, location_name FROM " . $this->tableName('locations') . " WHERE id = ? AND brand_id = ? LIMIT 1",
                array($receivingLocationId, $brandId)
            );
        }

        $existing = $this->fetchOne("SELECT id, gate_pass_no FROM " . $this->tableName('gate_passes') . " WHERE brand_id = ? AND reference_type = 'inbound_delivery' AND reference_id = ?", array($brandId, $deliveryId));
        if (!empty($existing)) {
            return array('id' => (int) $existing['id'], 'gate_pass_no' => (string) $existing['gate_pass_no'], 'already_exists' => true);
        }

        $id = $this->insertRow($this->tableName('gate_passes'), array(
            'brand_id' => $brandId,
            'branch_id' => isset($delivery['branch_id']) ? (int) $delivery['branch_id'] : ($branchId > 0 ? $branchId : null),
            'gate_pass_no' => $this->makeNo('GP-IN'),
            'gate_pass_type' => 'inward',
            'reference_type' => 'inbound_delivery',
            'reference_id' => $deliveryId,
            'vehicle_no' => (string) ($delivery['vehicle_no'] ?? ''),
            'driver_name' => (string) ($delivery['driver_name'] ?? ''),
            'driver_phone' => (string) ($delivery['driver_phone'] ?? ''),
            'checked_in_at' => $this->now(),
            'gate_status' => 'checked_in',
            'created_by_user_id' => $userId > 0 ? $userId : null,
            'created_at' => $this->now(),
        ));

        $this->updateRows($this->tableName('inbound_deliveries'), array(
            'inbound_status' => 'arrived',
            'updated_at' => $this->now(),
        ), array('id' => $deliveryId, 'brand_id' => $brandId));

        $gate = $this->fetchOne("SELECT gate_pass_no FROM " . $this->tableName('gate_passes') . " WHERE id = ?", array($id));
        return array('id' => $id, 'gate_pass_no' => (string) ($gate['gate_pass_no'] ?? ''));
    }


    protected function normalizeGateStatus($status): string
    {
        $status = $this->cleanText($status);
        $allowed = array('created', 'checked_in', 'checked_out', 'cancelled');
        return in_array($status, $allowed, true) ? $status : 'created';
    }

    protected function normalizeGateType($type): string
    {
        $type = $this->cleanText($type);
        $allowed = array('inward', 'outward', 'returnable', 'non_returnable');
        return in_array($type, $allowed, true) ? $type : 'outward';
    }

    protected function gateTypeLabel(string $type): string
    {
        $map = array(
            'inward' => 'Inward Gate Pass',
            'outward' => 'Outward Gate Pass',
            'returnable' => 'Returnable Gate Pass',
            'non_returnable' => 'Non-returnable Gate Pass',
        );
        return isset($map[$type]) ? $map[$type] : 'Gate Pass';
    }

    protected function gateProgress(string $status): int
    {
        $map = array('created' => 22, 'checked_out' => 72, 'checked_in' => 100, 'cancelled' => 0);
        return isset($map[$status]) ? $map[$status] : 20;
    }

    protected function gateStage(string $status, string $type = 'outward'): string
    {
        if ($status === 'cancelled') return 'Gate pass cancelled';
        if ($status === 'checked_in') return $type === 'inward' ? 'Vehicle entered warehouse gate' : 'Vehicle returned / pass closed at gate';
        if ($status === 'checked_out') return 'Vehicle checked out from gate';
        return 'Gate pass created and waiting at security gate';
    }

    public function getGatePassDashboard(array $context, array $filters = array()): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 0);
        $currentBranchId = $this->ctxInt($context, 'branch_id', 0);
        $branchId = $this->selectedBranchId($context, $filters);
        $status = $this->cleanText($filters['status'] ?? '');
        $search = $this->cleanText($filters['search'] ?? '');
        $type = $this->cleanText($filters['gate_pass_type'] ?? ($filters['type'] ?? ''));
        $rows = $this->getGatePassRows($brandId, $branchId, $status, $type, $search);
        $hydrated = array();
        foreach ($rows as $row) $hydrated[] = $this->hydrateGatePassRow($row);
        return array(
            'meta' => array(
                'logistics_version' => 'gate_pass_v1_brand_safe',
                'brand_id' => $brandId,
                'branch_id' => $currentBranchId,
                'scope_branch_id' => $branchId,
                'scope_label' => $this->branchLabel($branchId, $currentBranchId),
                'note' => 'Gate pass is brand-scoped. It controls gate in/out status and does not change stock quantity.',
            ),
            'summary' => $this->getGatePassSummary($brandId, $branchId),
            'dropdowns' => $this->getGatePassDropdowns($brandId, $currentBranchId),
            'rows' => $hydrated,
            'active_gate_pass' => isset($hydrated[0]) ? $hydrated[0] : null,
        );
    }

    protected function getGatePassRows(int $brandId, int $branchId = 0, string $status = '', string $type = '', string $search = ''): array
    {
        $params = array($brandId);
        $where = array('gp.brand_id = ?');
        if ($branchId > 0) { $where[] = 'gp.branch_id = ?'; $params[] = $branchId; }
        if ($status !== '' && $status !== 'all') { $where[] = 'gp.gate_status = ?'; $params[] = $status; }
        if ($type !== '' && $type !== 'all') { $where[] = 'gp.gate_pass_type = ?'; $params[] = $type; }
        if ($search !== '') {
            $where[] = '(gp.gate_pass_no LIKE ? OR gp.vehicle_no LIKE ? OR gp.driver_name LIKE ? OR gp.driver_phone LIKE ? OR d.dispatch_no LIKE ? OR ib.delivery_no LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like;
        }
        $sql = "SELECT gp.*, d.dispatch_no, d.dispatch_status, d.reference_type AS dispatch_reference_type, d.warehouse_id AS dispatch_warehouse_id, ib.delivery_no, ib.inbound_status, ib.reference_type AS inbound_reference_type, w.warehouse_code, w.warehouse_name, w.city AS warehouse_city
                FROM " . $this->tableName('gate_passes') . " gp
                LEFT JOIN " . $this->tableName('outbound_dispatches') . " d ON d.brand_id = gp.brand_id AND gp.reference_type = 'outbound_dispatch' AND d.id = gp.reference_id
                LEFT JOIN " . $this->tableName('inbound_deliveries') . " ib ON ib.brand_id = gp.brand_id AND gp.reference_type = 'inbound_delivery' AND ib.id = gp.reference_id
                LEFT JOIN " . $this->tableName('warehouses') . " w ON w.brand_id = gp.brand_id AND w.id = d.warehouse_id
                WHERE " . implode(' AND ', $where) . " ORDER BY gp.created_at DESC, gp.id DESC LIMIT 100";
        return $this->fetchAll($sql, $params);
    }

    protected function getGatePassSummary(int $brandId, int $branchId = 0): array
    {
        $params = array($brandId); $where = array('brand_id = ?');
        if ($branchId > 0) { $where[] = 'branch_id = ?'; $params[] = $branchId; }
        $row = $this->fetchOne("SELECT COUNT(*) AS total_gate_passes, SUM(CASE WHEN gate_status = 'created' THEN 1 ELSE 0 END) AS waiting, SUM(CASE WHEN gate_status = 'checked_out' THEN 1 ELSE 0 END) AS gate_out, SUM(CASE WHEN gate_status = 'checked_in' THEN 1 ELSE 0 END) AS gate_in, SUM(CASE WHEN gate_pass_type = 'returnable' THEN 1 ELSE 0 END) AS returnable_count FROM " . $this->tableName('gate_passes') . " WHERE " . implode(' AND ', $where), $params);
        return array(
            'total_gate_passes' => (int) ($row['total_gate_passes'] ?? 0),
            'waiting' => (int) ($row['waiting'] ?? 0),
            'gate_out' => (int) ($row['gate_out'] ?? 0),
            'gate_in' => (int) ($row['gate_in'] ?? 0),
            'returnable_count' => (int) ($row['returnable_count'] ?? 0),
            'scope_branch_id' => $branchId,
        );
    }

    protected function getGatePassDropdowns(int $brandId, int $currentBranchId = 0): array
    {
        $outbound = $this->fetchAll("SELECT id, dispatch_no, dispatch_status, vehicle_no, driver_name FROM " . $this->tableName('outbound_dispatches') . " WHERE brand_id = ? ORDER BY dispatch_date DESC, id DESC LIMIT 80", array($brandId));
        $inbound = $this->fetchAll("SELECT id, delivery_no, inbound_status, vehicle_no, driver_name FROM " . $this->tableName('inbound_deliveries') . " WHERE brand_id = ? ORDER BY delivery_date DESC, id DESC LIMIT 80", array($brandId));
        return array(
            'branches' => $this->getBranchesFromWarehouseInboundAndDispatch($brandId, $currentBranchId),
            'statuses' => array('all', 'created', 'checked_out', 'checked_in', 'cancelled'),
            'gate_types' => array(
                array('value' => 'inward', 'label' => 'Inward Gate Pass'),
                array('value' => 'outward', 'label' => 'Outward Gate Pass'),
                array('value' => 'returnable', 'label' => 'Returnable Gate Pass'),
                array('value' => 'non_returnable', 'label' => 'Non-returnable Gate Pass'),
            ),
            'outbound_dispatches' => $outbound,
            'inbound_deliveries' => $inbound,
        );
    }

    protected function hydrateGatePassRow(array $row): array
    {
        $type = (string) ($row['gate_pass_type'] ?? 'outward');
        $status = (string) ($row['gate_status'] ?? 'created');
        $referenceType = (string) ($row['reference_type'] ?? '');
        $referenceNo = 'Manual / Walk-in'; $referenceLabel = 'Manual Gate Pass'; $sourceStatus = '';
        if ($referenceType === 'outbound_dispatch') { $referenceNo = (string) ($row['dispatch_no'] ?? 'Outbound Dispatch'); $referenceLabel = 'Outbound Dispatch'; $sourceStatus = (string) ($row['dispatch_status'] ?? ''); }
        elseif ($referenceType === 'inbound_delivery') { $referenceNo = (string) ($row['delivery_no'] ?? 'Inbound Delivery'); $referenceLabel = 'Inbound Delivery'; $sourceStatus = (string) ($row['inbound_status'] ?? ''); }
        $row['gate_type_label'] = $this->gateTypeLabel($type);
        $row['reference_no'] = $referenceNo;
        $row['reference_label'] = $referenceLabel;
        $row['source_status'] = $sourceStatus;
        $row['progress'] = $this->gateProgress($status);
        $row['stage'] = $this->gateStage($status, $type);
        $row['direction_label'] = $type === 'inward' ? 'Inbound / Gate In' : 'Outbound / Gate Out';
        $row['items_preview'] = $this->getGatePassItemsPreview($row);
        $row['timeline'] = $this->buildGatePassTimeline($row);
        return $row;
    }

    protected function getGatePassItemsPreview(array $row): array
    {
        $brandId = (int) ($row['brand_id'] ?? 0); $referenceType = (string) ($row['reference_type'] ?? ''); $referenceId = (int) ($row['reference_id'] ?? 0);
        if ($referenceType === 'outbound_dispatch' && $referenceId > 0) return $this->getDispatchItemsPreview($brandId, $referenceId, (int) ($row['dispatch_warehouse_id'] ?? 0), (int) ($row['branch_id'] ?? 0));
        if ($referenceType === 'inbound_delivery' && $referenceId > 0) return $this->getInboundItemsPreview($brandId, $referenceId);
        return array();
    }

    protected function buildGatePassTimeline(array $row): array
    {
        $status = (string) ($row['gate_status'] ?? 'created'); $type = (string) ($row['gate_pass_type'] ?? 'outward');
        return array(
            array('key' => 'created', 'label' => 'Gate Pass Created', 'state' => 'done', 'time' => (string) ($row['created_at'] ?? '')),
            array('key' => 'security', 'label' => 'Security Verification', 'state' => $status === 'created' ? 'active' : ($status === 'cancelled' ? 'hold' : 'done'), 'time' => ''),
            array('key' => 'gateout', 'label' => $type === 'inward' ? 'Gate In' : 'Gate Out', 'state' => in_array($status, array('checked_out','checked_in'), true) ? 'done' : ($status === 'cancelled' ? 'hold' : 'pending'), 'time' => $type === 'inward' ? (string) ($row['checked_in_at'] ?? '') : (string) ($row['checked_out_at'] ?? '')),
            array('key' => 'close', 'label' => 'Pass Closure', 'state' => $status === 'checked_in' ? 'done' : ($status === 'cancelled' ? 'hold' : 'pending'), 'time' => (string) ($row['checked_in_at'] ?? '')),
        );
    }

    public function saveGatePass(array $context, array $payload): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 0); $branchId = isset($payload['branch_id']) && is_numeric($payload['branch_id']) ? (int) $payload['branch_id'] : $this->ctxInt($context, 'branch_id', 0); $userId = $this->ctxInt($context, 'user_id', 0);
        $id = isset($payload['id']) && is_numeric($payload['id']) ? (int) $payload['id'] : 0;
        $referenceType = $this->cleanText($payload['reference_type'] ?? 'manual_gate_pass');
        $referenceId = isset($payload['reference_id']) && is_numeric($payload['reference_id']) ? (int) $payload['reference_id'] : null;
        $gateType = $this->normalizeGateType($payload['gate_pass_type'] ?? 'outward');
        $source = array();
        if ($referenceType === 'outbound_dispatch' && $referenceId) { $source = $this->fetchOne("SELECT * FROM " . $this->tableName('outbound_dispatches') . " WHERE id = ? AND brand_id = ?", array($referenceId, $brandId)); if (empty($source)) throw new RuntimeException('Linked outbound dispatch not found.'); if ($gateType === 'inward') $gateType = 'outward'; $branchId = isset($source['branch_id']) ? (int) $source['branch_id'] : $branchId; }
        elseif ($referenceType === 'inbound_delivery' && $referenceId) { $source = $this->fetchOne("SELECT * FROM " . $this->tableName('inbound_deliveries') . " WHERE id = ? AND brand_id = ?", array($referenceId, $brandId)); if (empty($source)) throw new RuntimeException('Linked inbound delivery not found.'); $gateType = 'inward'; $branchId = isset($source['branch_id']) ? (int) $source['branch_id'] : $branchId; }
        $data = array('brand_id'=>$brandId,'branch_id'=>$branchId>0?$branchId:null,'gate_pass_no'=>$this->cleanText($payload['gate_pass_no']??'')!==''?$this->cleanText($payload['gate_pass_no']):$this->makeNo($gateType==='inward'?'GP-IN':'GP-OUT'),'gate_pass_type'=>$gateType,'reference_type'=>$referenceType!==''?$referenceType:null,'reference_id'=>$referenceId,'vehicle_no'=>$this->cleanText($payload['vehicle_no']??'')!==''?$this->cleanText($payload['vehicle_no']):(string)($source['vehicle_no']??''),'driver_name'=>$this->cleanText($payload['driver_name']??'')!==''?$this->cleanText($payload['driver_name']):(string)($source['driver_name']??''),'driver_phone'=>$this->cleanText($payload['driver_phone']??'')!==''?$this->cleanText($payload['driver_phone']):(string)($source['driver_phone']??''),'gate_status'=>$this->normalizeGateStatus($payload['gate_status']??'created'),'updated_at'=>$this->now());
        if ($data['gate_status'] === 'checked_out') $data['checked_out_at'] = $this->now();
        if ($data['gate_status'] === 'checked_in') $data['checked_in_at'] = $this->now();
        if ($id > 0) { $existing = $this->fetchOne("SELECT id FROM " . $this->tableName('gate_passes') . " WHERE id = ? AND brand_id = ?", array($id, $brandId)); if (empty($existing)) throw new RuntimeException('Gate pass not found.'); $this->updateRows($this->tableName('gate_passes'), $data, array('id'=>$id,'brand_id'=>$brandId)); }
        else { $duplicate = array(); if ($referenceType !== '' && $referenceType !== 'manual_gate_pass' && $referenceId) $duplicate = $this->fetchOne("SELECT id, gate_pass_no FROM " . $this->tableName('gate_passes') . " WHERE brand_id = ? AND reference_type = ? AND reference_id = ?", array($brandId, $referenceType, $referenceId)); if (!empty($duplicate)) return array('id'=>(int)$duplicate['id'],'gate_pass_no'=>(string)$duplicate['gate_pass_no'],'already_exists'=>true); $data['created_by_user_id']=$userId>0?$userId:null; $data['created_at']=$this->now(); $id=$this->insertRow($this->tableName('gate_passes'), $data); }
        $this->syncGatePassSourceStatus($brandId, $referenceType, (int) $referenceId, (string) $data['gate_status'], $userId);
        return array('id'=>$id,'gate_pass_no'=>$data['gate_pass_no']);
    }

    public function updateGatePassStatus(array $context, array $payload): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 0); $userId = $this->ctxInt($context, 'user_id', 0); $id = isset($payload['id']) && is_numeric($payload['id']) ? (int) $payload['id'] : 0; $status = $this->normalizeGateStatus($payload['status'] ?? 'created');
        if ($id <= 0) throw new RuntimeException('Gate pass id is required.');
        $gatePass = $this->fetchOne("SELECT * FROM " . $this->tableName('gate_passes') . " WHERE id = ? AND brand_id = ?", array($id, $brandId));
        if (empty($gatePass)) throw new RuntimeException('Gate pass not found.');
        $data = array('gate_status'=>$status, 'updated_at'=>$this->now());
        if ($status === 'checked_out') $data['checked_out_at'] = $this->now();
        if ($status === 'checked_in') $data['checked_in_at'] = $this->now();
        $this->updateRows($this->tableName('gate_passes'), $data, array('id'=>$id,'brand_id'=>$brandId));
        $this->syncGatePassSourceStatus($brandId, (string)($gatePass['reference_type']??''), (int)($gatePass['reference_id']??0), $status, $userId);
        return array('id'=>$id,'status'=>$status);
    }

    protected function syncGatePassSourceStatus(int $brandId, string $referenceType, int $referenceId, string $gateStatus, int $userId = 0): void
    {
        if ($referenceId <= 0) return;
        if ($referenceType === 'outbound_dispatch' && $gateStatus === 'checked_out') { $data = array('dispatch_status'=>'dispatched','updated_at'=>$this->now()); if ($userId > 0) $data['dispatched_by_user_id'] = $userId; $this->updateRows($this->tableName('outbound_dispatches'), $data, array('id'=>$referenceId,'brand_id'=>$brandId)); }
        if ($referenceType === 'inbound_delivery' && $gateStatus === 'checked_in') { $this->updateRows($this->tableName('inbound_deliveries'), array('inbound_status'=>'arrived','updated_at'=>$this->now()), array('id'=>$referenceId,'brand_id'=>$brandId)); }
    }


    public function getProofOfDeliveryDashboard(array $context, array $filters = array()): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 0);
        $currentBranchId = $this->ctxInt($context, 'branch_id', 0);
        $branchId = $this->selectedBranchId($context, $filters);
        $status = $this->cleanText($filters['status'] ?? '');
        $search = $this->cleanText($filters['search'] ?? '');
        $warehouseId = isset($filters['warehouse_id']) && is_numeric($filters['warehouse_id']) ? (int) $filters['warehouse_id'] : 0;

        $rows = $this->getProofOfDeliveryRows($brandId, $branchId, $status, $search, $warehouseId);
        $hydrated = array();
        foreach ($rows as $row) {
            $hydrated[] = $this->hydrateProofOfDeliveryRow($row);
        }

        $active = isset($hydrated[0]) ? $hydrated[0] : null;

        return array(
            'meta' => array(
                'logistics_version' => 'proof_of_delivery_v1_brand_safe',
                'brand_id' => $brandId,
                'branch_id' => $currentBranchId,
                'scope_branch_id' => $branchId,
                'scope_label' => $this->branchLabel($branchId, $currentBranchId),
                'note' => 'Proof of Delivery is brand-scoped. It confirms dispatch delivery and does not change stock quantity.',
            ),
            'summary' => $this->getProofOfDeliverySummary($hydrated, $branchId),
            'dropdowns' => $this->getProofOfDeliveryDropdowns($brandId, $currentBranchId),
            'rows' => $hydrated,
            'active_pod' => $active,
        );
    }

    protected function getProofOfDeliveryRows(int $brandId, int $branchId = 0, string $podStatus = '', string $search = '', int $warehouseId = 0): array
    {
        $params = array($brandId);
        $where = array('d.brand_id = ?');

        if ($branchId > 0) {
            $where[] = 'd.branch_id = ?';
            $params[] = $branchId;
        }

        if ($warehouseId > 0) {
            $where[] = 'd.warehouse_id = ?';
            $params[] = $warehouseId;
        }

        if ($search !== '') {
            $where[] = '(d.dispatch_no LIKE ? OR d.vehicle_no LIKE ? OR d.driver_name LIKE ? OR d.driver_phone LIKE ? OR gp.gate_pass_no LIKE ? OR lp.proof_value LIKE ?)';
            $like = '%' . $search . '%';
            for ($i = 0; $i < 6; $i++) {
                $params[] = $like;
            }
        }

        $sql = "SELECT
                    d.*,
                    w.warehouse_code,
                    w.warehouse_name,
                    w.city AS warehouse_city,
                    w.state AS warehouse_state,
                    gp.id AS gate_pass_id,
                    gp.gate_pass_no,
                    gp.gate_status,
                    gp.checked_out_at,
                    gp.checked_in_at,
                    COALESCE(pc.proof_count, 0) AS proof_count,
                    pc.last_proof_at,
                    lp.id AS latest_proof_id,
                    lp.proof_type AS latest_proof_type,
                    lp.proof_value AS latest_proof_value,
                    lp.uploaded_by_user_id AS latest_uploaded_by,
                    lp.uploaded_at AS latest_uploaded_at
                FROM " . $this->tableName('outbound_dispatches') . " d
                LEFT JOIN " . $this->tableName('warehouses') . " w
                    ON w.id = d.warehouse_id AND w.brand_id = d.brand_id
                LEFT JOIN " . $this->tableName('gate_passes') . " gp
                    ON gp.brand_id = d.brand_id AND gp.reference_type = 'outbound_dispatch' AND gp.reference_id = d.id
                LEFT JOIN (
                    SELECT brand_id, dispatch_id, COUNT(*) AS proof_count, MAX(uploaded_at) AS last_proof_at
                    FROM " . $this->tableName('delivery_proofs') . "
                    GROUP BY brand_id, dispatch_id
                ) pc ON pc.brand_id = d.brand_id AND pc.dispatch_id = d.id
                LEFT JOIN " . $this->tableName('delivery_proofs') . " lp
                    ON lp.id = (
                        SELECT MAX(dp2.id)
                        FROM " . $this->tableName('delivery_proofs') . " dp2
                        WHERE dp2.brand_id = d.brand_id AND dp2.dispatch_id = d.id
                    )
                WHERE " . implode(' AND ', $where) . "
                ORDER BY d.dispatch_date DESC, d.id DESC
                LIMIT 120";

        $rows = $this->fetchAll($sql, $params);

        if ($podStatus !== '' && $podStatus !== 'all') {
            $rows = array_values(array_filter($rows, function ($row) use ($podStatus) {
                return $this->podStatusFromRow($row) === $podStatus;
            }));
        }

        return $rows;
    }

    protected function hydrateProofOfDeliveryRow(array $row): array
    {
        $podStatus = $this->podStatusFromRow($row);
        $row['pod_status'] = $podStatus;
        $row['pod_label'] = $this->podStatusLabel($podStatus);
        $row['progress'] = $this->podProgress($podStatus, (string) ($row['dispatch_status'] ?? ''));
        $row['stage'] = $this->podStage($podStatus, (string) ($row['dispatch_status'] ?? ''));
        $row['receiver'] = $this->parseProofReceiver((string) ($row['latest_proof_value'] ?? ''));
        $row['proof_preview'] = $this->proofPreview((string) ($row['latest_proof_value'] ?? ''));
        $row['items_preview'] = $this->getDispatchItemsPreview((int) ($row['brand_id'] ?? 0), (int) ($row['id'] ?? 0), (int) ($row['warehouse_id'] ?? 0), (int) ($row['branch_id'] ?? 0));
        $row['timeline'] = $this->buildProofOfDeliveryTimeline($row);
        $row['gate_pass_status'] = !empty($row['gate_status']) ? (string) $row['gate_status'] : 'not_created';
        return $row;
    }

    protected function podStatusFromRow(array $row): string
    {
        $proofCount = (int) ($row['proof_count'] ?? 0);
        $dispatchStatus = (string) ($row['dispatch_status'] ?? '');
        if ($proofCount <= 0) {
            return 'pending';
        }
        if ($dispatchStatus === 'delivered') {
            return 'verified';
        }
        return 'submitted';
    }

    protected function podStatusLabel(string $status): string
    {
        $map = array(
            'pending' => 'Pending POD',
            'submitted' => 'POD Submitted',
            'verified' => 'Verified / Delivered',
            'rejected' => 'Rejected',
        );
        return isset($map[$status]) ? $map[$status] : 'POD Status';
    }

    protected function podProgress(string $podStatus, string $dispatchStatus): int
    {
        if ($podStatus === 'verified') return 100;
        if ($podStatus === 'submitted') return 78;
        if (in_array($dispatchStatus, array('dispatched', 'in_transit'), true)) return 55;
        if ($dispatchStatus === 'packed') return 34;
        return 18;
    }

    protected function podStage(string $podStatus, string $dispatchStatus): string
    {
        if ($podStatus === 'verified') return 'Delivery confirmed and dispatch marked delivered';
        if ($podStatus === 'submitted') return 'Proof captured and waiting final verification';
        if (in_array($dispatchStatus, array('dispatched', 'in_transit'), true)) return 'Vehicle in delivery route / waiting receiver proof';
        if ($dispatchStatus === 'packed') return 'Packed dispatch waiting gate out';
        return 'Dispatch not ready for proof yet';
    }

    protected function buildProofOfDeliveryTimeline(array $row): array
    {
        $dispatchStatus = (string) ($row['dispatch_status'] ?? 'draft');
        $podStatus = (string) ($row['pod_status'] ?? 'pending');
        return array(
            array('key' => 'dispatch', 'label' => 'Dispatch Created', 'state' => 'done', 'time' => (string) ($row['created_at'] ?? '')),
            array('key' => 'gate', 'label' => 'Gate Out', 'state' => !empty($row['checked_out_at']) ? 'done' : (in_array($dispatchStatus, array('dispatched','in_transit','delivered'), true) ? 'done' : 'pending'), 'time' => (string) ($row['checked_out_at'] ?? '')),
            array('key' => 'route', 'label' => 'In Transit', 'state' => in_array($dispatchStatus, array('in_transit','delivered'), true) ? 'done' : (in_array($dispatchStatus, array('dispatched'), true) ? 'active' : 'pending'), 'time' => ''),
            array('key' => 'proof', 'label' => 'Proof Captured', 'state' => in_array($podStatus, array('submitted','verified'), true) ? 'done' : 'pending', 'time' => (string) ($row['latest_uploaded_at'] ?? $row['last_proof_at'] ?? '')),
            array('key' => 'verified', 'label' => 'Delivery Verified', 'state' => $podStatus === 'verified' ? 'done' : 'pending', 'time' => (string) ($row['delivered_at'] ?? '')),
        );
    }

    protected function parseProofReceiver(string $proofValue): array
    {
        $receiver = array('name' => '', 'phone' => '', 'location' => '', 'remarks' => '');
        if ($proofValue === '') {
            return $receiver;
        }
        $decoded = json_decode($proofValue, true);
        if (is_array($decoded)) {
            $receiver['name'] = (string) ($decoded['receiver_name'] ?? $decoded['name'] ?? '');
            $receiver['phone'] = (string) ($decoded['receiver_phone'] ?? $decoded['phone'] ?? '');
            $receiver['location'] = (string) ($decoded['delivery_location'] ?? $decoded['location'] ?? '');
            $receiver['remarks'] = (string) ($decoded['remarks'] ?? $decoded['proof_note'] ?? '');
            return $receiver;
        }
        $receiver['remarks'] = $proofValue;
        return $receiver;
    }

    protected function proofPreview(string $proofValue): string
    {
        if ($proofValue === '') return 'No proof captured yet.';
        $decoded = json_decode($proofValue, true);
        if (is_array($decoded)) {
            $parts = array();
            if (!empty($decoded['receiver_name'])) $parts[] = 'Receiver: ' . $decoded['receiver_name'];
            if (!empty($decoded['receiver_phone'])) $parts[] = 'Phone: ' . $decoded['receiver_phone'];
            if (!empty($decoded['delivery_location'])) $parts[] = 'Location: ' . $decoded['delivery_location'];
            if (!empty($decoded['remarks'])) $parts[] = 'Remarks: ' . $decoded['remarks'];
            return implode(' · ', $parts) ?: 'Proof captured.';
        }
        return $proofValue;
    }

    protected function getProofOfDeliverySummary(array $rows, int $branchId = 0): array
    {
        $summary = array(
            'total_dispatches' => count($rows),
            'pending_pod' => 0,
            'submitted_pod' => 0,
            'verified_pod' => 0,
            'with_gate_pass' => 0,
            'scope_branch_id' => $branchId,
        );
        foreach ($rows as $row) {
            $status = (string) ($row['pod_status'] ?? 'pending');
            if ($status === 'pending') $summary['pending_pod']++;
            elseif ($status === 'verified') $summary['verified_pod']++;
            else $summary['submitted_pod']++;
            if (!empty($row['gate_pass_id'])) $summary['with_gate_pass']++;
        }
        return $summary;
    }

    protected function getProofOfDeliveryDropdowns(int $brandId, int $currentBranchId = 0): array
    {
        $base = $this->getOutboundDropdowns($brandId, $currentBranchId);
        $dispatches = $this->fetchAll("SELECT id, dispatch_no, dispatch_status, vehicle_no, driver_name
            FROM " . $this->tableName('outbound_dispatches') . "
            WHERE brand_id = ?
            ORDER BY dispatch_date DESC, id DESC
            LIMIT 120", array($brandId));
        $base['outbound_dispatches'] = $dispatches;
        $base['pod_statuses'] = array('all', 'pending', 'submitted', 'verified');
        $base['proof_types'] = array('photo', 'signature', 'otp', 'document', 'remarks');
        return $base;
    }

    public function markProofOfDelivery(array $context, array $payload): array
    {
        if (!isset($payload['proof_value']) || $this->cleanText($payload['proof_value']) === '') {
            $payload['proof_value'] = json_encode(array(
                'receiver_name' => $this->cleanText($payload['receiver_name'] ?? 'Receiver'),
                'receiver_phone' => $this->cleanText($payload['receiver_phone'] ?? ''),
                'delivery_location' => $this->cleanText($payload['delivery_location'] ?? ''),
                'remarks' => $this->cleanText($payload['remarks'] ?? 'Proof of delivery verified from POD page.'),
            ));
        }
        if (!isset($payload['proof_type']) || $this->cleanText($payload['proof_type']) === '') {
            $payload['proof_type'] = 'remarks';
        }
        return $this->saveDeliveryProof($context, $payload);
    }

    public function postStockInFromInbound(array $context, array $payload): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 0);
        $deliveryId = isset($payload['delivery_id']) && is_numeric($payload['delivery_id']) ? (int) $payload['delivery_id'] : (int) ($payload['id'] ?? 0);

        if ($deliveryId <= 0) {
            throw new RuntimeException('Inbound delivery id is required.');
        }

        $delivery = $this->fetchOne(
            "SELECT * FROM " . $this->tableName('inbound_deliveries') . " WHERE id = ? AND brand_id = ?",
            array($deliveryId, $brandId)
        );

        if (empty($delivery)) {
            throw new RuntimeException('Inbound delivery not found.');
        }

        $referenceType = strtolower(trim((string) ($delivery['reference_type'] ?? '')));
        $protectedLegacy = in_array($referenceType, array('prn_replacement', 'replacement_receipt'), true);
        if (!$protectedLegacy) {
            throw new RuntimeException('Direct inbound stock posting is disabled. Create, allocate and confirm an Inventory putaway task.');
        }

        $warehouseId = (int) ($delivery['warehouse_id'] ?? 0);
        $requestedWarehouseId = (int) ($payload['warehouse_id'] ?? 0);
        if ($requestedWarehouseId > 0 && $warehouseId > 0 && $requestedWarehouseId !== $warehouseId) {
            throw new RuntimeException('Stock posting warehouse must match the inbound warehouse assignment.');
        }
        if ($warehouseId <= 0) {
            throw new RuntimeException('Inbound warehouse must be explicitly assigned before stock posting.');
        }

        $storedLines = $this->getInboundReceivingLines($brandId, $deliveryId);
        $lines = array();
        $quarantineLines = array();

        if (!empty($storedLines)) {
            foreach ($storedLines as $stored) {
                $itemId = (int) ($stored['item_id'] ?? 0);
                $accepted = (float) ($stored['accepted_qty'] ?? 0);
                $damaged = (float) ($stored['damaged_qty'] ?? 0);
                $rejected = (float) ($stored['rejected_qty'] ?? 0);
                $exceptionQty = $damaged + $rejected;

                if ($itemId <= 0) {
                    continue;
                }

                // Once a receiving check records an exception, accepted quantity is mandatory.
                // Falling back to received_qty here would incorrectly make damaged goods available.
                $received = (float) ($stored['received_qty'] ?? 0);
                if ($exceptionQty > 0 && $accepted <= 0 && $received > ($exceptionQty + 0.0001)) {
                    throw new RuntimeException(
                        'Complete the receiving check before stock-in. Accepted quantity is required for '
                        . ($stored['item_name'] ?? 'an item')
                        . ' because damaged/rejected quantity was recorded.'
                    );
                }

                if ($accepted > 0) {
                    $lines[] = array(
                        'item_id' => $itemId,
                        'quantity' => $accepted,
                        'unit_cost' => (float) ($stored['unit_cost'] ?? 0),
                        'location_id' => (int) ($stored['storage_location_id'] ?? 0),
                    );
                } elseif ($exceptionQty <= 0 && $received > 0) {
                    // Legacy clean receipts may not have accepted_qty populated.
                    $lines[] = array(
                        'item_id' => $itemId,
                        'quantity' => $received,
                        'unit_cost' => (float) ($stored['unit_cost'] ?? 0),
                        'location_id' => (int) ($stored['storage_location_id'] ?? 0),
                    );
                }

                if ($exceptionQty > 0) {
                    $quarantineLines[] = array(
                        'item_id' => $itemId,
                        'quantity' => $exceptionQty,
                        'unit_cost' => (float) ($stored['unit_cost'] ?? 0),
                        'remarks' => trim((string) ($stored['notes'] ?? '')),
                    );
                }
            }
        } else {
            $payloadLines = isset($payload['items']) && is_array($payload['items']) ? $payload['items'] : array();
            $lines = array_values(array_filter($payloadLines, function ($line) {
                return is_array($line) && (int) ($line['item_id'] ?? 0) > 0 && (float) ($line['quantity'] ?? 0) > 0;
            }));
        }

        if (empty($lines) && empty($quarantineLines)) {
            throw new RuntimeException('Item lines are required to post stock in. Save receiving lines with accepted quantities first.');
        }

        $posting = new InventoryStockPostingService();
        $results = array();
        $quarantineResults = array();
        $voucherDate = $this->cleanText($payload['voucher_date'] ?? '') ?: $this->today();

        foreach ($lines as $line) {
            if (!is_array($line)) {
                continue;
            }

            $itemId = (int) ($line['item_id'] ?? 0);
            $qty = (float) ($line['quantity'] ?? 0);
            if ($itemId <= 0 || $qty <= 0) {
                continue;
            }
            if ($this->hasPostedStockMovementForItem($brandId, 'inbound_delivery', $deliveryId, 'stock_in', $itemId)) {
                continue;
            }

            $results[] = $posting->postMovement($context, array(
                'item_id' => $itemId,
                'warehouse_id' => $warehouseId,
                'location_id' => (int) ($line['location_id'] ?? ($payload['location_id'] ?? 0)),
                'quantity' => $qty,
                'unit_cost' => (float) ($line['unit_cost'] ?? ($payload['unit_cost'] ?? 0)),
                'voucher_date' => $voucherDate,
                'reference_type' => 'inbound_delivery',
                'reference_id' => $deliveryId,
                'remarks' => 'Stock in from inbound delivery ' . ($delivery['delivery_no'] ?? $deliveryId),
            ), 'stock_in');
        }

        if (!empty($quarantineLines)) {
            $quarantineLocationId = $this->resolveOrCreateQuarantineLocation(
                $context,
                $warehouseId,
                (int) ($delivery['branch_id'] ?? 0)
            );

            foreach ($quarantineLines as $line) {
                $itemId = (int) ($line['item_id'] ?? 0);
                $qty = (float) ($line['quantity'] ?? 0);
                if ($itemId <= 0 || $qty <= 0) {
                    continue;
                }
                if ($this->hasPostedStockMovementForItem($brandId, 'inbound_quarantine', $deliveryId, 'stock_in', $itemId)) {
                    continue;
                }

                $quarantineResults[] = $posting->postMovement($context, array(
                    'item_id' => $itemId,
                    'warehouse_id' => $warehouseId,
                    'location_id' => $quarantineLocationId,
                    'quantity' => $qty,
                    'unit_cost' => (float) ($line['unit_cost'] ?? 0),
                    'voucher_date' => $voucherDate,
                    'reference_type' => 'inbound_quarantine',
                    'reference_id' => $deliveryId,
                    'remarks' => 'Quarantined from inbound delivery '
                        . ($delivery['delivery_no'] ?? $deliveryId)
                        . ($line['remarks'] !== '' ? ' — ' . $line['remarks'] : ''),
                ), 'stock_in');
            }
        }

        $alreadyPosted = $this->hasPostedStockMovement($brandId, 'inbound_delivery', $deliveryId, 'stock_in')
            || $this->hasPostedStockMovement($brandId, 'inbound_quarantine', $deliveryId, 'stock_in');
        if (empty($results) && empty($quarantineResults) && !$alreadyPosted) {
            throw new RuntimeException('No valid item lines to post stock in.');
        }

        $this->updateRows($this->tableName('inbound_deliveries'), array(
            'inbound_status' => 'received',
            'updated_at' => $this->now(),
        ), array('id' => $deliveryId, 'brand_id' => $brandId));

        $storedLines = $this->getInboundReceivingLines($brandId, $deliveryId);
        $this->writebackLinkedErpRequestFromInbound($brandId, $delivery, $storedLines, 'stock_in');
        // Phase 1: publish PO receipt updates to Procurement (idempotent MIR).
        $this->emitInventoryPurchaseOrderReceiptUpdatedMIR($brandId, $delivery, $storedLines);

        if (strtolower(trim((string) ($delivery['reference_type'] ?? ''))) === 'prn_replacement') {
            $procReturnId = (int) ($delivery['reference_id'] ?? 0);
            if ($procReturnId > 0) {
                try {
                    if ($this->integrationConsumersEnabled()) {
                        $this->emitInventoryReplacementReceivedMIR($brandId, $delivery, $storedLines);
                    } else {
                        $returnModel = new \App\Models\Procurement\ProcurementReturnModel();
                        $returnModel->markReplacementInboundReceived($brandId, $procReturnId, $deliveryId);
                    }
                } catch (\Throwable $e) {
                    log_message('error', 'PRN replacement stock-in sync failed: ' . $e->getMessage());
                }
            }
        }

        return array(
            'delivery_id' => $deliveryId,
            'posted_count' => count($results) + count($quarantineResults),
            'vouchers' => array_merge($results, $quarantineResults),
            'accepted_vouchers' => $results,
            'quarantine_vouchers' => $quarantineResults,
            'already_posted' => empty($results) && empty($quarantineResults) && $alreadyPosted,
        );
    }

    public function postStockOutFromDispatch(array $context, array $payload): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 0);
        $dispatchId = isset($payload['dispatch_id']) && is_numeric($payload['dispatch_id']) ? (int) $payload['dispatch_id'] : (int) ($payload['id'] ?? 0);

        if ($dispatchId <= 0) {
            throw new RuntimeException('Dispatch id is required.');
        }

        $dispatch = $this->fetchOne(
            "SELECT * FROM " . $this->tableName('outbound_dispatches') . " WHERE id = ? AND brand_id = ?",
            array($dispatchId, $brandId)
        );

        if (empty($dispatch)) {
            throw new RuntimeException('Dispatch not found.');
        }

        if ($this->hasPostedStockMovement($brandId, 'outbound_dispatch', $dispatchId, 'stock_out')) {
            throw new RuntimeException('Stock out has already been posted for this dispatch.');
        }

        $warehouseId = (int) ($dispatch['warehouse_id'] ?? ($payload['warehouse_id'] ?? 0));
        if ($warehouseId <= 0) {
            throw new RuntimeException('Dispatch warehouse is required.');
        }

        $lines = isset($payload['items']) && is_array($payload['items']) ? $payload['items'] : array();
        $lines = array_values(array_filter($lines, function ($line) {
            return is_array($line) && (int) ($line['item_id'] ?? 0) > 0 && (float) ($line['quantity'] ?? 0) > 0;
        }));

        if (empty($lines)) {
            throw new RuntimeException('Item lines are required to post stock out. Confirm dispatch lines before posting.');
        }

        $posting = new InventoryStockPostingService();
        $results = array();

        foreach ($lines as $line) {
            if (!is_array($line)) {
                continue;
            }

            $itemId = (int) ($line['item_id'] ?? 0);
            $qty = (float) ($line['quantity'] ?? 0);
            if ($itemId <= 0 || $qty <= 0) {
                continue;
            }

            $results[] = $posting->postMovement($context, array(
                'item_id' => $itemId,
                'warehouse_id' => $warehouseId,
                'location_id' => (int) ($line['location_id'] ?? 0),
                'quantity' => $qty,
                'voucher_date' => $this->cleanText($payload['voucher_date'] ?? '') ?: $this->today(),
                'reference_type' => 'outbound_dispatch',
                'reference_id' => $dispatchId,
                'remarks' => 'Stock out from dispatch ' . ($dispatch['dispatch_no'] ?? $dispatchId),
            ), 'stock_out');
        }

        if (empty($results)) {
            throw new RuntimeException('No valid item lines to post stock out.');
        }

        $this->updateRows($this->tableName('outbound_dispatches'), array(
            'dispatch_status' => in_array((string) ($dispatch['dispatch_status'] ?? ''), array('delivered'), true) ? 'delivered' : 'dispatched',
            'updated_at' => $this->now(),
        ), array('id' => $dispatchId, 'brand_id' => $brandId));

        return array(
            'dispatch_id' => $dispatchId,
            'posted_count' => count($results),
            'vouchers' => $results,
        );
    }

    public function getPurchaseReturnPrefillFromInbound(array $context, $deliveryId, array $options = array())
    {
        $brandId = $this->ctxInt($context, 'brand_id', 0);
        $deliveryId = (int) $deliveryId;

        if ($brandId <= 0 || $deliveryId <= 0) {
            throw new RuntimeException('Inbound delivery id is required.');
        }

        $delivery = $this->fetchOne(
            "SELECT * FROM " . $this->tableName('inbound_deliveries') . " WHERE id = ? AND brand_id = ?",
            array($deliveryId, $brandId)
        );

        if (empty($delivery)) {
            throw new RuntimeException('Inbound delivery not found.');
        }

        $status = (string) ($delivery['inbound_status'] ?? '');
        if (!in_array($status, array('arrived', 'checking', 'rejected', 'received'), true)) {
            throw new RuntimeException('Purchase return can be raised when inbound is at gate, checking, rejected/hold, or after stock-in with exceptions.');
        }

        $requestsModel = new InventoryRequestsModel();
        $existing = $requestsModel->findPurchaseReturnForInbound($brandId, $deliveryId);

        $itemsPreview = $this->getInboundItemsPreview($brandId, $deliveryId);
        $receivingLines = $this->getInboundReceivingLines($brandId, $deliveryId);
        if (!empty($receivingLines)) {
            $itemsPreview = $this->mergeReceivingIntoItemsPreview($itemsPreview, $receivingLines);
        }
        $returnReason = $this->cleanText($options['return_reason'] ?? 'quality_rejected');
        if ($returnReason === '') {
            $returnReason = $status === 'rejected' ? 'quality_rejected' : 'quality_rejected';
        }

        $expectedResolution = $this->cleanText($options['expected_resolution'] ?? 'replacement');
        if ($expectedResolution === '') {
            $expectedResolution = 'replacement';
        }

        $vendor = $this->resolveProcurementVendor((int) ($delivery['vendor_id'] ?? 0));
        $po = $this->resolveProcurementPoContext($brandId, $delivery);

        $deliveryNo = (string) ($delivery['delivery_no'] ?? ('INB-' . $deliveryId));
        $vendorName = trim((string) ($vendor['vendor_name'] ?? ''));
        $poNo = trim((string) ($po['po_no'] ?? ''));

        $warehouseId = $this->resolveDefaultWarehouseId($brandId, (int) ($delivery['branch_id'] ?? 0));

        $hasReceivingData = !empty($receivingLines);
        $items = array();
        foreach ($itemsPreview as $row) {
            if (!is_array($row)) {
                continue;
            }

            $itemId = (int) ($row['item_id'] ?? 0);
            $returnQty = (float) ($row['rejected_qty'] ?? 0) + (float) ($row['damaged_qty'] ?? 0);
            if ($returnQty <= 0) {
                $returnQty = (float) ($row['quantity'] ?? 0);
            }
            $qty = $returnQty;

            if ($itemId <= 0 || $qty <= 0) {
                continue;
            }
            if ($hasReceivingData && ((float) ($row['rejected_qty'] ?? 0) + (float) ($row['damaged_qty'] ?? 0)) <= 0) {
                continue;
            }

            $unitCost = (float) ($row['unit_cost'] ?? 0);
            $items[] = array(
                'item_id' => $itemId,
                'item_source_module' => 'inventory',
                'item_reference_type' => 'inventory_item',
                'item_reference_id' => $itemId,
                'item_code' => (string) ($row['item_code'] ?? ($row['sku'] ?? '')),
                'item_name' => (string) ($row['item_name'] ?? 'Inventory item'),
                'requested_qty' => $qty,
                'required_qty' => $qty,
                'return_qty' => $qty,
                'estimated_unit_price' => $unitCost,
                'estimated_total' => $qty * $unitCost,
                'preferred_warehouse_id' => $warehouseId > 0 ? $warehouseId : null,
                'return_reason' => $returnReason,
                'expected_resolution' => $this->cleanText($row['expected_resolution'] ?? '') ?: $expectedResolution,
            );
        }

        if (empty($items)) {
            throw new RuntimeException('No receivable item lines found on this inbound delivery.');
        }

        $title = 'Purchase return for inbound ' . $deliveryNo;

        return array(
            'inbound_delivery_id' => $deliveryId,
            'inbound_delivery_no' => $deliveryNo,
            'inbound_status' => $status,
            'existing_request' => $existing,
            'request_title' => $title,
            'request_description' => 'Quality / receiving exception from inbound delivery ' . $deliveryNo . '. Procurement should coordinate vendor return, replacement, or credit note.',
            'request_type' => 'purchase_return_request',
            'request_category' => 'vendor_return',
            'source_module' => 'inventory',
            'source_reference_type' => 'inbound_delivery',
            'source_reference_id' => $deliveryId,
            'source_reference_no' => $deliveryNo,
            'target_module' => 'procurement',
            'target_reference_type' => 'procurement_purchase_return_request',
            'priority' => 'high',
            'request_reason' => $returnReason,
            'required_date' => date('Y-m-d', strtotime('+7 days')),
            'return_details' => array(
                'vendor_name' => $vendorName,
                'vendor_id' => (int) ($vendor['id'] ?? ($delivery['vendor_id'] ?? 0)),
                'original_po_no' => $poNo,
                'original_grn_no' => $deliveryNo,
                'inbound_delivery_id' => $deliveryId,
                'inbound_delivery_no' => $deliveryNo,
                'return_reason' => $returnReason,
                'expected_resolution' => $expectedResolution,
                'pickup_note' => 'Return raised from inbound receiving check on ' . $deliveryNo,
            ),
            'items' => $items,
        );
    }

    public function createPurchaseReturnFromInbound(array $context, $deliveryId, array $overrides = array())
    {
        $prefill = $this->getPurchaseReturnPrefillFromInbound($context, $deliveryId, $overrides);

        if (!empty($prefill['existing_request']['id'])) {
            return array(
                'success' => true,
                'message' => 'Purchase return request already exists for this inbound delivery.',
                'data' => $prefill['existing_request'],
                'already_exists' => true,
            );
        }

        unset($prefill['existing_request'], $prefill['inbound_delivery_id'], $prefill['inbound_delivery_no'], $prefill['inbound_status']);

        $payload = array_merge($prefill, $overrides);
        $payload['purpose'] = $payload['request_description'] ?? '';
        $payload['route_label'] = 'Inventory → Procurement';

        if (isset($overrides['items']) && is_array($overrides['items']) && !empty($overrides['items'])) {
            $payload['items'] = $this->normalizePurchaseReturnItems($overrides['items'], $prefill['items'] ?? array());
        }

        $headerResolution = $this->resolvePurchaseReturnHeaderResolution(
            $payload['items'] ?? array(),
            $overrides['expected_resolution'] ?? ($payload['expected_resolution'] ?? 'replacement')
        );
        $payload['expected_resolution'] = $headerResolution;
        $payload['return_details'] = array_merge(
            is_array($payload['return_details'] ?? null) ? $payload['return_details'] : array(),
            array('expected_resolution' => $headerResolution)
        );

        $requestsModel = new InventoryRequestsModel();
        $created = $requestsModel->createRequest($context, $payload);

        return array(
            'success' => true,
            'message' => 'Purchase return request created and sent to Procurement.',
            'data' => $created,
            'already_exists' => false,
        );
    }

    protected function normalizePurchaseReturnItems(array $items, array $fallbackItems = array()): array
    {
        $fallbackByItem = array();
        foreach ($fallbackItems as $fallback) {
            if (is_array($fallback) && (int) ($fallback['item_reference_id'] ?? ($fallback['item_id'] ?? 0)) > 0) {
                $fallbackByItem[(int) ($fallback['item_reference_id'] ?? $fallback['item_id'])] = $fallback;
            }
        }

        $allowed = array('replacement', 'refund', 'credit_note', 'repair', 'vendor_review', 'scrap');
        $normalized = array();
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $itemId = (int) ($item['item_reference_id'] ?? ($item['item_id'] ?? 0));
            $base = isset($fallbackByItem[$itemId]) ? $fallbackByItem[$itemId] : array();
            $row = array_merge($base, $item);
            $row['item_id'] = $itemId;
            $resolution = strtolower(trim((string) ($row['expected_resolution'] ?? 'replacement')));
            if (!in_array($resolution, $allowed, true)) {
                $resolution = 'replacement';
            }
            $row['expected_resolution'] = $resolution;
            $row['action_type'] = $resolution;
            $normalized[] = $row;
        }

        return $normalized;
    }

    protected function resolvePurchaseReturnHeaderResolution(array $items, $fallback): string
    {
        $resolutions = array();
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $resolution = strtolower(trim((string) ($item['expected_resolution'] ?? '')));
            if ($resolution !== '') {
                $resolutions[$resolution] = true;
            }
        }

        if (count($resolutions) > 1) {
            return 'mixed';
        }
        if (count($resolutions) === 1) {
            return (string) array_keys($resolutions)[0];
        }

        $fallback = strtolower(trim((string) $fallback));
        return $fallback !== '' ? $fallback : 'replacement';
    }

    protected function hasPostedStockMovementForItem(
        int $brandId,
        string $referenceType,
        int $referenceId,
        string $voucherType,
        int $itemId
    ): bool {
        if ($brandId <= 0 || $referenceId <= 0 || $itemId <= 0) {
            return false;
        }

        $row = $this->fetchOne(
            "SELECT v.id
             FROM " . $this->tableName('stock_vouchers') . " v
             INNER JOIN " . $this->tableName('stock_voucher_items') . " vi
                ON vi.voucher_id = v.id AND vi.brand_id = v.brand_id
             WHERE v.brand_id = ?
               AND v.reference_type = ?
               AND v.reference_id = ?
               AND v.voucher_type = ?
               AND v.status = 'posted'
               AND vi.item_id = ?
             LIMIT 1",
            array($brandId, $referenceType, $referenceId, $voucherType, $itemId)
        );

        return !empty($row['id']);
    }

    protected function resolveOrCreateQuarantineLocation(array $context, int $warehouseId, int $branchId = 0): int
    {
        $brandId = $this->ctxInt($context, 'brand_id', 0);
        if ($brandId <= 0 || $warehouseId <= 0) {
            throw new RuntimeException('Warehouse context is required for quarantine stock.');
        }

        $table = $this->tableName('locations');
        $existing = $this->fetchOne(
            "SELECT id FROM {$table}
             WHERE brand_id = ? AND warehouse_id = ?
               AND (UPPER(location_code) = 'QUARANTINE' OR UPPER(location_name) = 'QUARANTINE')
               AND status != 'archived'
             ORDER BY id ASC LIMIT 1",
            array($brandId, $warehouseId)
        );
        if (!empty($existing['id'])) {
            return (int) $existing['id'];
        }

        $now = $this->now();
        $locationId = $this->insertRow($table, array(
            'brand_id' => $brandId,
            'branch_id' => $branchId > 0 ? $branchId : null,
            'warehouse_id' => $warehouseId,
            'parent_id' => null,
            'location_type' => 'floor_area',
            'location_code' => 'QUARANTINE-' . $warehouseId,
            'location_name' => 'Quarantine',
            'zone_name' => 'Quality Hold',
            'rack_name' => null,
            'bin_name' => null,
            'capacity_qty' => 0,
            'status' => 'active',
            'created_by_user_id' => $this->ctxInt($context, 'user_id', 0) ?: null,
            'updated_by_user_id' => $this->ctxInt($context, 'user_id', 0) ?: null,
            'created_at' => $now,
        ));

        if ($locationId <= 0) {
            // A concurrent request may have created the same location.
            $existing = $this->fetchOne(
                "SELECT id FROM {$table}
                 WHERE brand_id = ? AND warehouse_id = ?
                   AND (UPPER(location_code) = 'QUARANTINE'
                        OR UPPER(location_code) = ?
                        OR UPPER(location_name) = 'QUARANTINE')
                 LIMIT 1",
                array($brandId, $warehouseId, 'QUARANTINE-' . $warehouseId)
            );
            $locationId = (int) ($existing['id'] ?? 0);
        }
        if ($locationId <= 0) {
            throw new RuntimeException('Unable to create or resolve the warehouse quarantine location.');
        }

        return $locationId;
    }

    protected function resolveDefaultWarehouseId($brandId, $branchId = 0)
    {
        $brandId = (int) $brandId;
        $branchId = (int) $branchId;

        if ($brandId <= 0) {
            return 0;
        }

        $where = "brand_id = ? AND status = 'active'";
        $params = array($brandId);

        if ($branchId > 0) {
            $where .= ' AND (branch_id = ? OR branch_id IS NULL)';
            $params[] = $branchId;
        }

        $row = $this->fetchOne(
            "SELECT id FROM " . $this->tableName('warehouses') . " WHERE {$where} ORDER BY is_default DESC, id ASC LIMIT 1",
            $params
        );

        return (int) ($row['id'] ?? 0);
    }

    protected function procurementNativeDb(): \mysqli
    {
        return \Config\Procurement_Native_Database::connect();
    }

    protected function procurementPoLookupColumns(): array
    {
        return array('id', 'erp_inventory_request_id', 'erp_request_id', 'sourcing_request_id', 'finance_handoff_id', 'quotation_id');
    }

    protected function procurementTableColumnsNative(string $table): array
    {
        static $cache = array();
        if (isset($cache[$table])) {
            return $cache[$table];
        }

        $cols = array();
        try {
            $db = $this->procurementNativeDb();
            $safeTable = str_replace('`', '', $table);
            $result = $db->query('SHOW COLUMNS FROM `' . $safeTable . '`');
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    if (isset($row['Field'])) {
                        $cols[strtolower((string) $row['Field'])] = true;
                    }
                }
            }
        } catch (\Throwable $e) {
            $cols = array();
        }

        $cache[$table] = $cols;

        return $cols;
    }

    protected function procurementTableHasColumnNative(string $table, string $column): bool
    {
        $cols = $this->procurementTableColumnsNative($table);
        return isset($cols[strtolower($column)]);
    }

    protected function findProcurementPoByColumn(int $brandId, string $column, int $value): array
    {
        if ($brandId <= 0 || $value <= 0 || !in_array($column, $this->procurementPoLookupColumns(), true)) {
            return array();
        }
        if (!$this->procurementTableHasColumnNative('proc_pm_purchase_orders', $column)) {
            return array();
        }

        try {
            $db = $this->procurementNativeDb();
            $sql = 'SELECT * FROM proc_pm_purchase_orders WHERE brand_id = ? AND `' . $column . '` = ? ORDER BY id DESC LIMIT 1';
            $stmt = $db->prepare($sql);
            if (!$stmt) {
                return array();
            }
            $stmt->bind_param('ii', $brandId, $value);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result ? $result->fetch_assoc() : null;
            $stmt->close();

            return is_array($row) ? $row : array();
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function fetchProcurementPoRows(string $sql, string $types, array $values, int $limit = 2): array
    {
        try {
            $db = $this->procurementNativeDb();
            $sql .= ' LIMIT ' . (int) $limit;
            $stmt = $db->prepare($sql);
            if (!$stmt) {
                return array();
            }
            if ($types !== '' && !empty($values)) {
                $bind = array($types);
                foreach ($values as $index => $value) {
                    $bind[] = &$values[$index];
                }
                call_user_func_array(array($stmt, 'bind_param'), $bind);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $rows = array();
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $rows[] = $row;
                }
            }
            $stmt->close();

            return $rows;
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function resolveProcurementVendor($vendorId)
    {
        $vendorId = (int) $vendorId;

        if ($vendorId <= 0) {
            return array();
        }

        try {
            $db = $this->procurementNativeDb();
            $stmt = $db->prepare('SELECT * FROM proc_vendors WHERE id = ? LIMIT 1');
            if (!$stmt) {
                return array();
            }
            $stmt->bind_param('i', $vendorId);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result ? $result->fetch_assoc() : null;
            $stmt->close();

            return is_array($row) ? $row : array();
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function resolveProcurementPoContext($brandId, array $delivery)
    {
        $brandId = (int) $brandId;
        $referenceId = (int) ($delivery['reference_id'] ?? 0);
        $referenceType = strtolower(trim((string) ($delivery['reference_type'] ?? '')));
        $vendorId = (int) ($delivery['vendor_id'] ?? 0);
        $deliveryDate = trim((string) ($delivery['delivery_date'] ?? ''));

        if ($brandId <= 0) {
            return array();
        }

        if ($referenceType === 'prn_replacement' && $referenceId > 0) {
            try {
                $db = $this->procurementNativeDb();
                $prnRes = $db->query('SELECT po_id FROM proc_pm_purchase_returns WHERE id = ' . (int) $referenceId . ' LIMIT 1');
                $prn = ($prnRes && ($prnRow = $prnRes->fetch_assoc())) ? $prnRow : array();
                if (!empty($prn['po_id'])) {
                    $row = $this->findProcurementPoByColumn($brandId, 'id', (int) $prn['po_id']);
                    if (!empty($row)) {
                        $row['_resolved_by'] = 'prn_replacement.po_id';
                        $row['_inbound_reference_type'] = $referenceType;
                        $row['_procurement_return_id'] = $referenceId;
                        return $row;
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        try {
            $typeColumnMap = array(
                'purchase_order' => 'id',
                'po' => 'id',
                'proc_pm_purchase_order' => 'id',
                'erp_request' => 'erp_inventory_request_id',
                'inventory_request' => 'erp_inventory_request_id',
                'sourcing_request' => 'sourcing_request_id',
                'quotation' => 'quotation_id',
                'finance_handoff' => 'finance_handoff_id',
            );

            if ($referenceId > 0 && isset($typeColumnMap[$referenceType])) {
                $column = $typeColumnMap[$referenceType];
                $row = $this->findProcurementPoByColumn($brandId, $column, $referenceId);
                if (!empty($row)) {
                    $row['_resolved_by'] = $column;
                    $row['_inbound_reference_type'] = $referenceType;
                    return $row;
                }
                if (in_array($referenceType, array('erp_request', 'inventory_request'), true)) {
                    $row = $this->findProcurementPoByColumn($brandId, 'erp_request_id', $referenceId);
                    if (!empty($row)) {
                        $row['_resolved_by'] = 'erp_request_id';
                        $row['_inbound_reference_type'] = $referenceType;
                        return $row;
                    }
                }
            }

            if ($referenceId > 0 && in_array($referenceType, array('purchase_order', 'po', 'proc_pm_purchase_order', ''), true)) {
                $row = $this->findProcurementPoByColumn($brandId, 'id', $referenceId);
                if (!empty($row)) {
                    $row['_resolved_by'] = 'id';
                    $row['_inbound_reference_type'] = $referenceType;
                    return $row;
                }
            }

            if ($referenceId > 0 && $referenceType === '') {
                $ambiguous = array();
                foreach (array('id', 'erp_inventory_request_id', 'erp_request_id') as $column) {
                    $row = $this->findProcurementPoByColumn($brandId, $column, $referenceId);
                    if (!empty($row)) {
                        $ambiguous[] = $row;
                    }
                }
                if (count($ambiguous) === 1) {
                    $ambiguous[0]['_resolved_by'] = 'legacy_reference_id';
                    $ambiguous[0]['_inbound_reference_type'] = $referenceType;
                    return $ambiguous[0];
                }
            }

            if ($vendorId > 0 && $deliveryDate !== '' && $this->procurementTableHasColumnNative('proc_pm_purchase_orders', 'expected_delivery_date')) {
                $rows = $this->fetchProcurementPoRows(
                    'SELECT * FROM proc_pm_purchase_orders WHERE brand_id = ? AND vendor_id = ? AND expected_delivery_date = ? ORDER BY id DESC',
                    'iis',
                    array($brandId, $vendorId, $deliveryDate),
                    2
                );
                if (count($rows) === 1) {
                    $rows[0]['_resolved_by'] = 'vendor_id+expected_delivery_date';
                    $rows[0]['_inbound_reference_type'] = $referenceType;
                    return $rows[0];
                }
            }

            if ($vendorId > 0 && in_array($referenceType, array('purchase_order', 'po', 'proc_pm_purchase_order'), true)) {
                $rows = $this->fetchProcurementPoRows(
                    'SELECT * FROM proc_pm_purchase_orders WHERE brand_id = ? AND vendor_id = ? ORDER BY id DESC',
                    'ii',
                    array($brandId, $vendorId),
                    2
                );
                if (count($rows) === 1) {
                    $rows[0]['_resolved_by'] = 'single_vendor_purchase_order';
                    $rows[0]['_inbound_reference_type'] = $referenceType;
                    return $rows[0];
                }
            }
        } catch (\Throwable $e) {
        }

        return array();
    }

    protected function receivingLinesTable(): string
    {
        $this->ensureReceivingLinesTable();

        return 'inventory_inbound_receiving_lines';
    }

    protected function ensureReceivingLinesTable(): void
    {
        static $ensured = false;
        if ($ensured) {
            return;
        }
        $ensured = true;

        $sql = "CREATE TABLE IF NOT EXISTS inventory_inbound_receiving_lines (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            brand_id INT UNSIGNED NOT NULL,
            inbound_delivery_id BIGINT UNSIGNED NOT NULL,
            item_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            item_code VARCHAR(80) NULL,
            item_name VARCHAR(180) NULL,
            ordered_qty DECIMAL(18,3) NOT NULL DEFAULT 0,
            received_qty DECIMAL(18,3) NOT NULL DEFAULT 0,
            accepted_qty DECIMAL(18,3) NOT NULL DEFAULT 0,
            damaged_qty DECIMAL(18,3) NOT NULL DEFAULT 0,
            rejected_qty DECIMAL(18,3) NOT NULL DEFAULT 0,
            line_status VARCHAR(40) NOT NULL DEFAULT 'pending',
            expected_resolution VARCHAR(40) NULL,
            notes VARCHAR(500) NULL,
            created_at DATETIME NULL,
            updated_at DATETIME NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_inbound_item (brand_id, inbound_delivery_id, item_id),
            KEY idx_inbound_delivery (inbound_delivery_id),
            KEY idx_brand (brand_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        try {
            $this->db->query($sql);
            $this->ensureReceivingLineExtraColumns();
        } catch (\Throwable $e) {
            log_message('error', 'Unable to ensure receiving lines table: ' . $e->getMessage());
        }
    }

    protected function ensureReceivingLineExtraColumns(): void
    {
        static $ensured = false;
        if ($ensured) {
            return;
        }
        $ensured = true;

        $table = $this->receivingLinesTable();
        $columns = array(
            'batch_no' => "ALTER TABLE {$table} ADD COLUMN batch_no VARCHAR(100) NULL AFTER notes",
            'storage_location' => "ALTER TABLE {$table} ADD COLUMN storage_location VARCHAR(120) NULL AFTER batch_no",
            'storage_location_id' => "ALTER TABLE {$table} ADD COLUMN storage_location_id INT UNSIGNED NULL AFTER storage_location",
            'receiving_remarks' => "ALTER TABLE {$table} ADD COLUMN receiving_remarks TEXT NULL AFTER storage_location_id",
        );

        foreach ($columns as $column => $ddl) {
            if ($this->inventoryColumnExists($table, $column)) {
                continue;
            }
            try {
                $this->db->query($ddl);
            } catch (\Throwable $e) {
                log_message('error', 'Unable to add receiving line column ' . $column . ': ' . $e->getMessage());
            }
        }
    }

    protected function inventoryColumnExists(string $table, string $column): bool
    {
        try {
            $row = $this->fetchOne(
                'SELECT COUNT(*) AS cnt FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
                array($table, $column)
            );
            return (int) ($row['cnt'] ?? 0) > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function extractInvoiceAttachmentRawPath(array $invoice): string
    {
        $fields = array(
            'attachment_url', 'upload_url', 'attachment_path', 'file_path',
            'invoice_file_path', 'invoice_file', 'document_path',
        );
        foreach ($fields as $field) {
            $value = trim((string) ($invoice[$field] ?? ''));
            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }

    protected function makeDocumentUrl($path): string
    {
        $path = trim((string) $path);
        if ($path === '') {
            return '';
        }

        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        $normalized = str_replace('\\', '/', $path);
        $normalized = preg_replace('#^[a-z]:/#i', '', $normalized);
        $normalized = preg_replace('#^.*?/www/public/#i', '', $normalized);
        $normalized = preg_replace('#^.*?/www/#i', '', $normalized);
        $normalized = ltrim($normalized, '/');

        if (stripos($normalized, 'writable/') === 0) {
            return '';
        }

        if (stripos($normalized, 'public/') === 0) {
            $normalized = substr($normalized, 7);
        }

        if ($normalized === '') {
            return '';
        }

        if (function_exists('base_url')) {
            return base_url($normalized);
        }

        return '/' . $normalized;
    }

    protected function resolveDocumentAttachment(array $source, string $fileNameField = 'attachment_original_name'): array
    {
        $path = $this->extractInvoiceAttachmentRawPath($source);
        $fileName = trim((string) ($source[$fileNameField] ?? ''));
        if ($fileName === '' && $path !== '') {
            $fileName = basename(str_replace('\\', '/', $path));
        }

        if ($path === '') {
            return array(
                'path' => '',
                'url' => '',
                'file_name' => '',
                'status' => 'missing',
                'message' => 'No file attached.',
            );
        }

        $normalized = str_replace('\\', '/', $path);
        if (stripos($normalized, 'writable/') === 0 || preg_match('#(^|/)(writable)/#i', $normalized)) {
            return array(
                'path' => $path,
                'url' => '',
                'file_name' => $fileName,
                'status' => 'stored_not_accessible',
                'message' => 'File path exists but is outside public uploads.',
            );
        }

        $url = $this->makeDocumentUrl($path);
        if ($url === '') {
            return array(
                'path' => $path,
                'url' => '',
                'file_name' => $fileName,
                'status' => 'stored_not_accessible',
                'message' => 'Invoice file path exists but cannot be opened from browser.',
            );
        }

        return array(
            'path' => $path,
            'url' => $url,
            'file_name' => $fileName,
            'status' => 'available',
            'message' => '',
        );
    }

    protected function buildInboundDocumentCard(string $type, string $label, array $opts = array()): array
    {
        $status = (string) ($opts['status'] ?? 'missing');
        $url = (string) ($opts['url'] ?? ($opts['view_url'] ?? ''));
        $path = (string) ($opts['path'] ?? '');
        $message = (string) ($opts['message'] ?? '');

        if ($status === 'missing' && $url !== '') {
            $status = 'available';
        }
        if ($status === 'available' && $url === '' && $path !== '') {
            $status = 'stored_not_accessible';
            if ($message === '') {
                $message = 'File path exists but cannot be opened from browser.';
            }
        }

        return array(
            'type' => $type,
            'label' => $label,
            'status' => $status,
            'reference' => (string) ($opts['reference'] ?? ''),
            'file_name' => (string) ($opts['file_name'] ?? ''),
            'path' => $path,
            'url' => $url,
            'view_url' => $url,
            'source' => (string) ($opts['source'] ?? ''),
            'message' => $message,
            'uploaded_at' => (string) ($opts['uploaded_at'] ?? ''),
            'uploaded_by' => (string) ($opts['uploaded_by'] ?? ''),
            'can_view' => $status === 'available' && $url !== '',
            'can_download' => $status === 'available' && $url !== '',
            'can_upload' => false,
        );
    }

    protected function enrichInboundItemsWithTracking(int $brandId, array $items): array
    {
        $ids = array_values(array_unique(array_filter(array_map(static function ($row) {
            return (int) ($row['item_id'] ?? 0);
        }, $items))));

        if ($brandId <= 0 || empty($ids)) {
            return $items;
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $params = array_merge(array($brandId), $ids);
        $rows = $this->fetchAll(
            "SELECT id, batch_tracking_enabled
             FROM " . $this->tableName('items') . "
             WHERE brand_id = ? AND id IN ({$placeholders})",
            $params
        );

        $map = array();
        foreach ($rows as $row) {
            $map[(int) ($row['id'] ?? 0)] = (int) ($row['batch_tracking_enabled'] ?? 0) === 1;
        }

        foreach ($items as $idx => $item) {
            $itemId = (int) ($item['item_id'] ?? 0);
            $items[$idx]['batch_tracking_enabled'] = !empty($map[$itemId]);
        }

        return $items;
    }

    protected function getInboundBatchesByItem(int $brandId, array $items): array
    {
        $ids = array_values(array_unique(array_filter(array_map(static function ($row) {
            return (int) ($row['item_id'] ?? 0);
        }, $items))));

        if ($brandId <= 0 || empty($ids)) {
            return array();
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $params = array_merge(array($brandId), $ids);
        $rows = $this->fetchAll(
            "SELECT id, item_id, batch_no, expiry_date, status
             FROM " . $this->tableName('batches') . "
             WHERE brand_id = ? AND item_id IN ({$placeholders}) AND status <> 'archived'
             ORDER BY batch_no ASC
             LIMIT 500",
            $params
        );

        $grouped = array();
        foreach ($rows as $row) {
            $itemId = (int) ($row['item_id'] ?? 0);
            if ($itemId <= 0) {
                continue;
            }
            if (!isset($grouped[$itemId])) {
                $grouped[$itemId] = array();
            }
            $grouped[$itemId][] = array(
                'id' => (int) ($row['id'] ?? 0),
                'batch_no' => (string) ($row['batch_no'] ?? ''),
                'expiry_date' => (string) ($row['expiry_date'] ?? ''),
                'status' => (string) ($row['status'] ?? 'active'),
            );
        }

        return $grouped;
    }

    protected function getInboundStorageLocations(int $brandId, int $warehouseId): array
    {
        if ($brandId <= 0 || $warehouseId <= 0) {
            return array();
        }

        try {
            $table = $this->tableName('locations');
            return $this->fetchAll(
                "SELECT id, warehouse_id, location_code, location_name, zone_name, rack_name, bin_name
                 FROM {$table}
                 WHERE brand_id = ? AND warehouse_id = ? AND status = 'active'
                   AND UPPER(location_code) NOT LIKE 'QUARANTINE%'
                   AND UPPER(location_name) != 'QUARANTINE'
                 ORDER BY location_name ASC, location_code ASC
                 LIMIT 200",
                array($brandId, $warehouseId)
            );
        } catch (\Throwable $e) {
            return array();
        }
    }

    public function getInboundReceivingLines(int $brandId, int $deliveryId): array
    {
        $brandId = (int) $brandId;
        $deliveryId = (int) $deliveryId;
        if ($brandId <= 0 || $deliveryId <= 0) {
            return array();
        }

        $this->ensureReceivingLinesTable();

        return $this->fetchAll(
            "SELECT * FROM " . $this->receivingLinesTable() . " WHERE brand_id = ? AND inbound_delivery_id = ? ORDER BY id ASC",
            array($brandId, $deliveryId)
        );
    }

    protected function getOrBootstrapReceivingLines(int $brandId, int $deliveryId, array $itemsPreview): array
    {
        $existing = $this->getInboundReceivingLines($brandId, $deliveryId);
        if (!empty($existing)) {
            return $existing;
        }

        if (empty($itemsPreview) || $deliveryId <= 0) {
            return array();
        }

        $lines = array();
        foreach ($itemsPreview as $row) {
            if (!is_array($row)) {
                continue;
            }
            $itemId = (int) ($row['item_id'] ?? 0);
            $ordered = (float) ($row['ordered_qty'] ?? ($row['quantity'] ?? 0));
            if ($itemId <= 0 || $ordered <= 0) {
                continue;
            }
            $lines[] = array(
                'item_id' => $itemId,
                'item_code' => (string) ($row['item_code'] ?? ($row['sku'] ?? '')),
                'item_name' => (string) ($row['item_name'] ?? 'Item'),
                'ordered_qty' => $ordered,
                'received_qty' => $ordered,
                'accepted_qty' => 0,
                'damaged_qty' => 0,
                'rejected_qty' => 0,
                'line_status' => 'pending',
                'unit_cost' => (float) ($row['unit_cost'] ?? 0),
            );
        }

        return $lines;
    }

    protected function mergeReceivingIntoItemsPreview(array $itemsPreview, array $receivingLines): array
    {
        if (empty($receivingLines)) {
            return $itemsPreview;
        }

        $byItem = array();
        foreach ($receivingLines as $line) {
            $itemId = (int) ($line['item_id'] ?? 0);
            if ($itemId > 0) {
                $byItem[$itemId] = $line;
            }
        }

        $merged = array();
        foreach ($itemsPreview as $row) {
            if (!is_array($row)) {
                continue;
            }
            $itemId = (int) ($row['item_id'] ?? 0);
            $recv = isset($byItem[$itemId]) ? $byItem[$itemId] : array();
            $merged[] = array_merge($row, array(
                'ordered_qty' => (float) ($recv['ordered_qty'] ?? ($row['quantity'] ?? 0)),
                'received_qty' => (float) ($recv['received_qty'] ?? ($row['quantity'] ?? 0)),
                'accepted_qty' => (float) ($recv['accepted_qty'] ?? 0),
                'damaged_qty' => (float) ($recv['damaged_qty'] ?? 0),
                'rejected_qty' => (float) ($recv['rejected_qty'] ?? 0),
                'line_status' => (string) ($recv['line_status'] ?? 'pending'),
                'expected_resolution' => (string) ($recv['expected_resolution'] ?? ''),
                'notes' => (string) ($recv['notes'] ?? ''),
                'reject_reason' => (string) ($recv['notes'] ?? ''),
                'batch_no' => (string) ($recv['batch_no'] ?? ''),
                'location_code' => (string) ($recv['storage_location'] ?? ''),
                'storage_location' => (string) ($recv['storage_location'] ?? ''),
                'storage_location_id' => (int) ($recv['storage_location_id'] ?? 0),
                'receiving_remarks' => (string) ($recv['receiving_remarks'] ?? ''),
            ));
        }

        if (!empty($merged)) {
            return $merged;
        }

        foreach ($receivingLines as $line) {
            $merged[] = array(
                'item_id' => (int) ($line['item_id'] ?? 0),
                'item_code' => (string) ($line['item_code'] ?? ''),
                'item_name' => (string) ($line['item_name'] ?? ''),
                'quantity' => (float) ($line['ordered_qty'] ?? 0),
                'ordered_qty' => (float) ($line['ordered_qty'] ?? 0),
                'received_qty' => (float) ($line['received_qty'] ?? 0),
                'accepted_qty' => (float) ($line['accepted_qty'] ?? 0),
                'damaged_qty' => (float) ($line['damaged_qty'] ?? 0),
                'rejected_qty' => (float) ($line['rejected_qty'] ?? 0),
                'unit_cost' => (float) ($line['unit_cost'] ?? 0),
                'total_value' => (float) ($line['ordered_qty'] ?? 0) * (float) ($line['unit_cost'] ?? 0),
                'line_status' => (string) ($line['line_status'] ?? 'pending'),
            );
        }

        return $merged;
    }

    public function saveInboundReceivingLines(array $context, array $payload): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 0);
        $deliveryId = (int) ($payload['delivery_id'] ?? ($payload['id'] ?? 0));
        $lines = isset($payload['lines']) && is_array($payload['lines']) ? $payload['lines'] : array();

        if ($brandId <= 0 || $deliveryId <= 0) {
            throw new RuntimeException('Inbound delivery id is required.');
        }

        $delivery = $this->fetchOne("SELECT * FROM " . $this->tableName('inbound_deliveries') . " WHERE id = ? AND brand_id = ?", array($deliveryId, $brandId));
        if (empty($delivery)) {
            throw new RuntimeException('Inbound delivery not found.');
        }

        $receivingLocation = array();
        $receivingLocationId = (int) ($delivery['receiving_location_id'] ?? 0);
        $referenceType = strtolower(trim((string) ($delivery['reference_type'] ?? '')));
        $protectedLegacy = in_array($referenceType, array('prn_replacement', 'replacement_receipt'), true);
        if (!$protectedLegacy) {
            (new InventoryWarehousePutawayModel($this->db))->validateInboundAssignment(
                $context,
                (int) ($delivery['warehouse_id'] ?? 0),
                $receivingLocationId,
                (int) ($delivery['branch_id'] ?? 0)
            );
            $receivingLocation = $this->fetchOne(
                "SELECT location_code, location_name FROM " . $this->tableName('locations') . " WHERE id = ? AND brand_id = ? LIMIT 1",
                array($receivingLocationId, $brandId)
            );
        }

        if (empty($lines)) {
            throw new RuntimeException('Receiving lines are required.');
        }

        $this->ensureReceivingLinesTable();
        $table = $this->receivingLinesTable();
        $now = $this->now();
        $saved = 0;

        foreach ($lines as $line) {
            if (!is_array($line)) {
                continue;
            }
            $itemId = (int) ($line['item_id'] ?? 0);
            if ($itemId <= 0) {
                continue;
            }

            $ordered = (float) ($line['ordered_qty'] ?? ($line['quantity'] ?? 0));
            $received = (float) ($line['received_qty'] ?? $ordered);
            $accepted = (float) ($line['accepted_qty'] ?? 0);
            $damaged = (float) ($line['damaged_qty'] ?? 0);
            $rejected = (float) ($line['rejected_qty'] ?? 0);

            if ($accepted < 0 || $received < 0 || $damaged < 0 || $rejected < 0) {
                throw new RuntimeException('Receiving quantities cannot be negative.');
            }

            if ($ordered > 0 && ($accepted + $damaged + $rejected) > ($ordered + 0.0001)) {
                throw new RuntimeException('Accepted + damaged/rejected quantity cannot exceed ordered quantity for ' . ($line['item_name'] ?? 'item') . '.');
            }

            if (($damaged > 0 || $rejected > 0) && $this->cleanText($line['notes'] ?? ($line['reject_reason'] ?? '')) === '') {
                throw new RuntimeException('Rejected or damaged quantity requires remarks for ' . ($line['item_name'] ?? 'item') . '.');
            }

            $lineStatus = 'pending';
            if ($accepted > 0 && ($damaged > 0 || $rejected > 0)) {
                $lineStatus = 'partial';
            } elseif ($accepted > 0) {
                $lineStatus = 'accepted';
            } elseif ($damaged > 0 || $rejected > 0) {
                $lineStatus = 'exception';
            }

            $row = array(
                'brand_id' => $brandId,
                'inbound_delivery_id' => $deliveryId,
                'item_id' => $itemId,
                'item_code' => $this->cleanText($line['item_code'] ?? ''),
                'item_name' => $this->cleanText($line['item_name'] ?? 'Item'),
                'ordered_qty' => $ordered,
                'received_qty' => $received,
                'accepted_qty' => $accepted,
                'damaged_qty' => $damaged,
                'rejected_qty' => $rejected,
                'line_status' => $lineStatus,
                'expected_resolution' => $this->cleanText($line['expected_resolution'] ?? ''),
                'notes' => $this->cleanText($line['notes'] ?? ($line['reject_reason'] ?? '')),
                'batch_no' => substr($this->cleanText($line['batch_no'] ?? ''), 0, 100),
                'storage_location' => $protectedLegacy
                    ? substr($this->cleanText($line['storage_location'] ?? ($line['location_code'] ?? '')), 0, 120)
                    : substr((string) ($receivingLocation['location_code'] ?? ($receivingLocation['location_name'] ?? '')), 0, 120),
                'storage_location_id' => $protectedLegacy
                    ? (int) ($line['storage_location_id'] ?? 0)
                    : $receivingLocationId,
                'receiving_remarks' => substr($this->cleanText($line['receiving_remarks'] ?? ($line['remarks'] ?? '')), 0, 2000),
                'updated_at' => $now,
            );

            $existing = $this->fetchOne("SELECT id FROM {$table} WHERE brand_id = ? AND inbound_delivery_id = ? AND item_id = ? LIMIT 1", array($brandId, $deliveryId, $itemId));
            if (!empty($existing['id'])) {
                $this->updateRows($table, $row, array('id' => (int) $existing['id']));
            } else {
                $row['created_at'] = $now;
                $this->insertRow($table, $row);
            }
            $saved++;
        }

        if ((string) ($delivery['inbound_status'] ?? '') === 'arrived') {
            $this->updateRows($this->tableName('inbound_deliveries'), array(
                'inbound_status' => 'checking',
                'updated_at' => $now,
            ), array('id' => $deliveryId, 'brand_id' => $brandId));
            $delivery['inbound_status'] = 'checking';
        }

        $stored = $this->getInboundReceivingLines($brandId, $deliveryId);
        $this->writebackLinkedErpRequestFromInbound($brandId, $delivery, $stored, 'receiving');
        // Phase 1: publish PO receipt updates to Procurement (idempotent MIR).
        $this->emitInventoryPurchaseOrderReceiptUpdatedMIR($brandId, $delivery, $stored);

        return array(
            'delivery_id' => $deliveryId,
            'saved_lines' => $saved,
            'lines' => $stored,
        );
    }

    protected function buildInboundProcurementContext(int $brandId, array $delivery): array
    {
        $po = $this->resolveProcurementPoContext($brandId, $delivery);
        $vendor = $this->resolveProcurementVendor((int) ($delivery['vendor_id'] ?? ($po['vendor_id'] ?? 0)));
        $erpRequestId = (int) ($po['erp_inventory_request_id'] ?? ($po['erp_request_id'] ?? 0));
        $erpRequestNo = '';
        $invoice = array();
        $financeLabel = '';

        if ($erpRequestId > 0) {
            try {
                $erpDb = \Config\ERP_Database::connect();
                $erpRow = $erpDb->query("SELECT request_no, response_payload_json FROM erp_requests WHERE id = " . (int) $erpRequestId . " LIMIT 1");
                if ($erpRow && ($row = $erpRow->fetch_assoc())) {
                    $erpRequestNo = (string) ($row['request_no'] ?? '');
                    $response = json_decode((string) ($row['response_payload_json'] ?? ''), true);
                    if (is_array($response) && !empty($response['invoice_payment']) && is_array($response['invoice_payment'])) {
                        $inv = $response['invoice_payment'];
                        $invoice = array(
                            'invoice_no' => (string) ($inv['invoice_no'] ?? ''),
                            'invoice_id' => (int) ($inv['invoice_id'] ?? 0),
                            'amount' => (float) ($inv['total_amount'] ?? 0),
                            'payment_status' => (string) ($inv['finance_payment_status'] ?? ($inv['payment_status'] ?? '')),
                        );
                        $pay = strtolower(trim((string) $invoice['payment_status']));
                        $labels = array(
                            'pending_finance' => 'With Finance — pending approval',
                            'approved_awaiting_bank' => 'Finance approved — bank queued',
                            'sent_to_bank' => 'Sent to bank',
                            'paid' => 'Paid',
                            'rejected' => 'Rejected',
                        );
                        $financeLabel = isset($labels[$pay]) ? $labels[$pay] : ($pay !== '' ? ucwords(str_replace('_', ' ', $pay)) : '');
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        if (empty($invoice) && !empty($po['id'])) {
            try {
                $db = $this->procurementNativeDb();
                $poId = (int) $po['id'];
                $hasStatus = $this->procurementTableHasColumnNative('proc_pm_vendor_invoices', 'status');
                $sql = 'SELECT * FROM proc_pm_vendor_invoices WHERE po_id = ?';
                if ($hasStatus) {
                    $sql .= " AND status != 'deleted'";
                }
                $sql .= ' ORDER BY id DESC LIMIT 1';
                $stmt = $db->prepare($sql);
                if ($stmt) {
                    $stmt->bind_param('i', $poId);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $invRow = $result ? $result->fetch_assoc() : null;
                    $stmt->close();
                    if (!empty($invRow)) {
                        $invoice = array(
                            'invoice_no' => (string) ($invRow['invoice_no'] ?? ''),
                            'invoice_id' => (int) ($invRow['id'] ?? 0),
                            'amount' => (float) ($invRow['total_amount'] ?? 0),
                            'payment_status' => (string) ($invRow['finance_payment_status'] ?? ''),
                            'finance_send_status' => (string) ($invRow['finance_send_status'] ?? ''),
                            'invoice_type' => (string) ($invRow['invoice_type'] ?? ''),
                        );
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        $resolvedPoId = !empty($po['id']) ? (int) $po['id'] : 0;
        $invoicesList = $resolvedPoId > 0 ? $this->resolveProcurementInvoicesForPo($brandId, $resolvedPoId) : array();
        $paymentStatus = strtolower(trim((string) ($invoice['payment_status'] ?? 'not_requested')));

        return array(
            'po_id' => $resolvedPoId,
            'po_no' => (string) ($po['po_no'] ?? ''),
            'po_status' => (string) ($po['vendor_accept_status'] ?? ''),
            'vendor_id' => (int) ($vendor['id'] ?? ($po['vendor_id'] ?? ($delivery['vendor_id'] ?? 0))),
            'vendor_name' => (string) ($vendor['vendor_name'] ?? ''),
            'erp_request_id' => $erpRequestId,
            'erp_request_no' => $erpRequestNo,
            'invoice' => $invoice,
            'invoices' => $invoicesList,
            'payment' => array('payment_status' => $paymentStatus),
            'finance_payment_label' => $financeLabel,
            'requests_url' => $erpRequestId > 0 ? ('?page=requests&request_id=' . $erpRequestId) : '?page=requests',
        );
    }

    protected function writebackLinkedErpRequestFromInbound(int $brandId, array $delivery, array $receivingLines, $event = 'receiving')
    {
        // Phase 1: when MIR consumers are enabled, the shared erp_requests / erp_request_items
        // tables (owned jointly with HRMS/Finance) are left untouched. Procurement now learns of
        // receipt progress exclusively through emitInventoryPurchaseOrderReceiptUpdatedMIR() below,
        // which only writes to proc_pm_purchase_orders and erp_module_integration_requests.
        if ($this->integrationConsumersEnabled()) {
            return false;
        }

        $po = $this->resolveProcurementPoContext($brandId, $delivery);
        $erpRequestId = (int) ($po['erp_inventory_request_id'] ?? ($po['erp_request_id'] ?? 0));
        if ($erpRequestId <= 0) {
            return false;
        }

        $requestsModel = new InventoryRequestsModel();
        return $requestsModel->applyProcurementInboundProgress($erpRequestId, $brandId, $delivery, $receivingLines, $event);
    }

    private function integrationConsumersEnabled(): bool
    {
        $v = getenv('ERP_INTEGRATION_CONSUMERS');
        if ($v === false || $v === null) {
            return false;
        }

        $v = strtolower(trim((string) $v));
        return in_array($v, array('1', 'true', 'on', 'enabled', 'yes'), true);
    }

    /**
     * Inventory consumer: procurement.purchase_order.vendor_accepted
     * Creates the expected inbound delivery from the PO payload and completes the MIR row.
     */
    public function consumeProcurementPurchaseOrderVendorAcceptedMIR(int $mirId): array
    {
        $mirId = (int) $mirId;
        if ($mirId <= 0) {
            return array('success' => false, 'message' => 'Invalid MIR id.');
        }

        if (!$this->integrationConsumersEnabled()) {
            return array('success' => false, 'message' => 'Integration consumers flag is disabled.');
        }

        $erpDb = null;
        try {
            $erpDb = \Config\ERP_Database::connect();
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'ERP database connection failed.');
        }

        try {
            $mir = $erpDb->query("SELECT id, request_key, request_status, source_module, target_module, brand_id, branch_id, payload_json, response_json FROM erp_module_integration_requests WHERE id = " . $mirId . " LIMIT 1");
            $mir = ($mir && ($row = $mir->fetch_assoc())) ? $row : array();
        } catch (\Throwable $e) {
            $mir = array();
        }

        if (empty($mir)) {
            return array('success' => false, 'message' => 'MIR row not found.');
        }

        $requestKey = strtolower(trim((string) ($mir['request_key'] ?? '')));
        $sourceModule = strtolower(trim((string) ($mir['source_module'] ?? '')));
        $targetModule = strtolower(trim((string) ($mir['target_module'] ?? '')));

        if ($requestKey !== 'procurement.purchase_order.vendor_accepted') {
            return array('success' => false, 'message' => 'Unexpected request_key.');
        }
        if ($sourceModule !== 'procurement' || $targetModule !== 'inventory') {
            return array('success' => false, 'message' => 'Unexpected source/target modules.');
        }

        $status = strtolower(trim((string) ($mir['request_status'] ?? '')));
        if (in_array($status, array('completed', 'accepted', 'processed'), true)) {
            $response = array();
            try {
                $response = json_decode((string) ($mir['response_json'] ?? ''), true);
                if (!is_array($response)) {
                    $response = array();
                }
            } catch (\Throwable $e) {
                $response = array();
            }

            return array(
                'success' => true,
                'message' => 'MIR already completed.',
                'data' => array_merge(array('already_exists' => true), is_array($response) ? $response : array())
            );
        }

        $payload = array();
        try {
            $payload = json_decode((string) ($mir['payload_json'] ?? ''), true);
            if (!is_array($payload)) {
                $payload = array();
            }
        } catch (\Throwable $e) {
            $payload = array();
        }

        $brandId = (int) ($payload['brand_id'] ?? ($mir['brand_id'] ?? 0));
        $branchId = (int) ($payload['branch_id'] ?? ($mir['branch_id'] ?? 0));
        $poId = (int) ($payload['po_id'] ?? ($payload['reference_id'] ?? 0));

        if ($brandId <= 0 || $poId <= 0) {
            return array('success' => false, 'message' => 'PO payload context is missing.');
        }

        if ($brandId !== (int) ($mir['brand_id'] ?? 0)) {
            return array('success' => false, 'message' => 'Brand mismatch for MIR.');
        }
        if ($branchId > 0 && $branchId !== (int) ($mir['branch_id'] ?? 0)) {
            return array('success' => false, 'message' => 'Branch mismatch for MIR.');
        }

        try {
            $inbound = $this->createExpectedInboundFromPurchaseOrder(array_merge($payload, array(
                'po_id' => $poId,
                'brand_id' => $brandId,
                'branch_id' => $branchId,
            )));
        } catch (\Throwable $e) {
            $inbound = array();
        }

        $response = array(
            'inbound_delivery_id' => (int) ($inbound['id'] ?? 0),
            'inbound_delivery_no' => (string) ($inbound['delivery_no'] ?? ''),
            'already_exists' => !empty($inbound['already_exists']) ? true : false,
        );

        if ((int) ($response['inbound_delivery_id'] ?? 0) <= 0) {
            return array('success' => false, 'message' => 'Unable to create expected inbound delivery.', 'data' => $response);
        }

        $responseJson = json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $responseJson = $erpDb->real_escape_string($responseJson);

        try {
            $erpDb->query("UPDATE erp_module_integration_requests
                SET request_status = 'completed',
                    response_json = '{$responseJson}',
                    processed_at = NOW(),
                    error_message = NULL
                WHERE id = {$mirId}");
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'MIR completion update failed.');
        }

        return array(
            'success' => true,
            'message' => 'Vendor accepted → expected inbound created.',
            'data' => $response,
        );
    }

    private function emitInventoryPurchaseOrderReceiptUpdatedMIR(int $brandId, array $delivery, array $receivingLines): void
    {
        if (!$this->integrationConsumersEnabled()) {
            return;
        }

        $deliveryId = (int) ($delivery['id'] ?? 0);
        if ($deliveryId <= 0) {
            return;
        }

        $referenceType = strtolower(trim((string) ($delivery['reference_type'] ?? '')));
        $referenceId = (int) ($delivery['reference_id'] ?? 0);

        // This Phase 1 consumer is for PO receipts only.
        if ($referenceId <= 0 || !in_array($referenceType, array('purchase_order', 'po'), true)) {
            return;
        }

        $po = $this->resolveProcurementPoContext($brandId, $delivery);
        $poId = (int) ($po['id'] ?? 0);
        if ($poId <= 0) {
            return;
        }

        $poNo = (string) ($po['po_no'] ?? '');
        $deliveryNo = (string) ($delivery['delivery_no'] ?? '');

        $orderedQty = 0.0;
        $receivedQty = 0.0;
        $acceptedQty = 0.0;
        $rejectedQty = 0.0;
        $damagedQty = 0.0;
        $pendingQty = 0.0;

        $normalizedLines = array();
        foreach ($receivingLines as $line) {
            if (!is_array($line)) {
                continue;
            }
            $ordered = (float) ($line['ordered_qty'] ?? ($line['quantity'] ?? 0));
            $received = (float) ($line['received_qty'] ?? $ordered);
            $accepted = (float) ($line['accepted_qty'] ?? 0);
            $damaged = (float) ($line['damaged_qty'] ?? 0);
            $rejected = (float) ($line['rejected_qty'] ?? 0);

            // Pending = remaining quantity still to allocate on this delivery line.
            $pending = max(0.0, $ordered - $accepted - $damaged - $rejected);

            $orderedQty += $ordered;
            $receivedQty += $received;
            $acceptedQty += $accepted;
            $damagedQty += $damaged;
            $rejectedQty += $rejected;
            $pendingQty += $pending;

            $normalizedLines[] = array(
                'item_id' => (int) ($line['item_id'] ?? 0),
                'ordered_qty' => $ordered,
                'received_qty' => $received,
                'accepted_qty' => $accepted,
                'damaged_qty' => $damaged,
                'rejected_qty' => $rejected,
                'pending_qty' => $pending,
            );
        }

        // Receipt status mapping (Phase 1):
        // accepted_qty = 0 -> not_started
        // accepted_qty > 0 && pending_qty > 0 -> partially_received
        // pending_qty = 0 -> fully_received
        $receiptStatus = 'not_started';
        if ($acceptedQty > 0.0 && $pendingQty > 0.0) {
            $receiptStatus = 'partially_received';
        } elseif ($acceptedQty > 0.0 && $pendingQty <= 0.0) {
            $receiptStatus = 'fully_received';
        }

        if (empty($normalizedLines)) {
            return;
        }

        usort($normalizedLines, function ($a, $b) {
            return ((int) ($a['item_id'] ?? 0)) <=> ((int) ($b['item_id'] ?? 0));
        });

        $revisionHash = sha1(json_encode($normalizedLines, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $idempotencyKey = 'inventory:po:' . $poId . ':inbound:' . $deliveryId . ':receipt:' . $revisionHash;

        $erpPayload = array(
            'schema_version' => '1.0',
            'po_id' => $poId,
            'po_no' => $poNo,
            'inbound_delivery_id' => $deliveryId,
            'inbound_delivery_no' => $deliveryNo,
            'receipt_event' => 'receiving_updated',
            'receipt_status' => $receiptStatus,
            'summary' => array(
                'ordered_qty' => $orderedQty,
                'received_qty' => $receivedQty,
                'accepted_qty' => $acceptedQty,
                'rejected_qty' => $rejectedQty,
                'damaged_qty' => $damagedQty,
                'pending_qty' => $pendingQty,
            ),
            'lines' => array(),
            'idempotency_key' => $idempotencyKey,
        );

        // Build PO line mapping (receiving item_id -> PO purchase_order_item_id).
        $procDb = $this->procurementNativeDb();
        foreach ($normalizedLines as $nl) {
            $itemId = (int) ($nl['item_id'] ?? 0);
            $purchaseOrderItemId = 0;
            if ($itemId > 0) {
                try {
                    $stmt = $procDb->prepare('SELECT id FROM proc_pm_purchase_order_items WHERE po_id = ? AND item_id = ? ORDER BY line_no ASC, id ASC LIMIT 1');
                    if ($stmt) {
                        $stmt->bind_param('ii', $poId, $itemId);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $row = $result ? $result->fetch_assoc() : null;
                        $purchaseOrderItemId = (int) ($row['id'] ?? 0);
                        $stmt->close();
                    }
                } catch (\Throwable $e) {
                    $purchaseOrderItemId = 0;
                }
            }

            $erpPayload['lines'][] = array(
                'purchase_order_item_id' => $purchaseOrderItemId,
                'item_reference_id' => $itemId,
                'ordered_qty' => $nl['ordered_qty'],
                'received_qty' => $nl['received_qty'],
                'accepted_qty' => $nl['accepted_qty'],
                'rejected_qty' => $nl['rejected_qty'],
                'damaged_qty' => $nl['damaged_qty'],
                'pending_qty' => $nl['pending_qty'],
            );
        }

        $payloadJson = json_encode($erpPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $erpDb = null;
        try {
            $erpDb = \Config\ERP_Database::connect();
        } catch (\Throwable $e) {
            return;
        }

        $payloadJsonEsc = $erpDb->real_escape_string($payloadJson);

        $hasIdem = false;
        try {
            $colRes = $erpDb->query("SELECT COUNT(*) AS c FROM information_schema.columns
                WHERE table_schema = DATABASE()
                  AND table_name = 'erp_module_integration_requests'
                  AND column_name = 'idempotency_key' LIMIT 1");
            $colRow = ($colRes && ($r = $colRes->fetch_assoc())) ? $r : array();
            $hasIdem = ((int) ($colRow['c'] ?? 0)) > 0;
        } catch (\Throwable $e) {
            $hasIdem = false;
        }

        $requestKey = 'inventory.purchase_order.receipt_updated';
        $sourceModule = 'inventory';
        $targetModule = 'procurement';
        $referenceTypeMir = 'proc_pm_purchase_order';

        $mirId = 0;
        try {
            if ($hasIdem) {
                $idemEsc = $erpDb->real_escape_string($idempotencyKey);
                $existing = $erpDb->query("SELECT id, request_status FROM erp_module_integration_requests
                    WHERE request_key = '" . $erpDb->real_escape_string($requestKey) . "'
                      AND idempotency_key = '{$idemEsc}'
                    ORDER BY id DESC LIMIT 1");
                $existingRow = ($existing && ($row = $existing->fetch_assoc())) ? $row : array();
                if (!empty($existingRow)) {
                    $mirId = (int) ($existingRow['id'] ?? 0);
                    if (strtolower(trim((string) ($existingRow['request_status'] ?? ''))) === 'completed') {
                        return;
                    }
                }
            }
        } catch (\Throwable $e) {
            // If dedupe lookup fails, we still try to insert and let the consumer be idempotent.
        }

        if ($mirId <= 0) {
            $requestId = (int) ($po['erp_inventory_request_id'] ?? ($po['erp_request_id'] ?? 0));
            $requestIdSql = $requestId > 0 ? (string) $requestId : 'NULL';

            $brandIdSql = (int) $brandId;
            $branchIdSql = (int) ($po['branch_id'] ?? ($delivery['branch_id'] ?? 0));

            $createdAt = $this->now();

            $idempotencyPart = '';
            $idempotencyValue = '';
            if ($hasIdem) {
                $idempotencyValue = "'" . $erpDb->real_escape_string($idempotencyKey) . "'";
                $idempotencyPart = ", idempotency_key";
            }

            // Insert as pending; Procurement consumer completes it.
            $sql = "INSERT INTO erp_module_integration_requests
                (request_id, brand_id, branch_id, source_module, target_module, request_key, reference_type, reference_id,
                 request_status, payload_json, response_json, created_by_user_id, created_at, processed_at, error_message"
                . $idempotencyPart . ")
                VALUES
                ({$requestIdSql}, {$brandIdSql}, {$branchIdSql}, '" . $erpDb->real_escape_string($sourceModule) . "', '" . $erpDb->real_escape_string($targetModule) . "',
                 '" . $erpDb->real_escape_string($requestKey) . "', '" . $erpDb->real_escape_string($referenceTypeMir) . "', " . (int) $poId . ",
                 'pending', '{$payloadJsonEsc}', NULL, NULL, '{$erpDb->real_escape_string($createdAt)}', NULL, NULL"
                . ($hasIdem ? ", {$idempotencyValue}" : '') . ")";

            $ok = false;
            try {
                $ok = (bool) $erpDb->query($sql);
            } catch (\Throwable $e) {
                $ok = false;
            }

            if (!$ok) {
                return;
            }

            $mirId = (int) ($erpDb->insert_id ?? 0);
        }

        if ($mirId <= 0) {
            return;
        }

        try {
            $procPo = new \App\Models\Procurement\ProcurementPurchaseOrderModel();
            $procPo->consumeInventoryPurchaseOrderReceiptUpdatedMIR($mirId);
        } catch (\Throwable $e) {
            // Keep receipt callback non-fatal for Phase 1.
        }
    }

    /**
     * Phase 1 Stage 6 producer: publishes inventory.replacement.received whenever a
     * PRN-replacement inbound delivery has receiving lines saved or stock is posted.
     * Idempotent per delivery revision; only runs when ERP_INTEGRATION_CONSUMERS is enabled.
     */
    private function emitInventoryReplacementReceivedMIR(int $brandId, array $delivery, array $receivingLines): void
    {
        if (!$this->integrationConsumersEnabled()) {
            return;
        }

        $deliveryId = (int) ($delivery['id'] ?? 0);
        $procReturnId = (int) ($delivery['reference_id'] ?? 0);
        if ($deliveryId <= 0 || $procReturnId <= 0) {
            return;
        }

        if (strtolower(trim((string) ($delivery['reference_type'] ?? ''))) !== 'prn_replacement') {
            return;
        }

        $po = $this->resolveProcurementPoContext($brandId, $delivery);
        $poId = (int) ($po['id'] ?? 0);
        $poNo = (string) ($po['po_no'] ?? '');
        $deliveryNo = (string) ($delivery['delivery_no'] ?? '');

        $expectedQty = 0.0;
        $receivedQty = 0.0;
        $acceptedQty = 0.0;
        $rejectedQty = 0.0;
        $remainingQty = 0.0;

        $normalizedLines = array();
        foreach ($receivingLines as $line) {
            if (!is_array($line)) {
                continue;
            }
            $expected = (float) ($line['ordered_qty'] ?? ($line['quantity'] ?? 0));
            $received = (float) ($line['received_qty'] ?? $expected);
            $accepted = (float) ($line['accepted_qty'] ?? 0);
            $rejected = (float) ($line['rejected_qty'] ?? 0) + (float) ($line['damaged_qty'] ?? 0);
            $remaining = max(0.0, $expected - $accepted - $rejected);

            $expectedQty += $expected;
            $receivedQty += $received;
            $acceptedQty += $accepted;
            $rejectedQty += $rejected;
            $remainingQty += $remaining;

            $normalizedLines[] = array(
                'item_id' => (int) ($line['item_id'] ?? 0),
                'expected_qty' => $expected,
                'received_qty' => $received,
                'accepted_qty' => $accepted,
                'rejected_qty' => $rejected,
                'remaining_qty' => $remaining,
            );
        }

        if (empty($normalizedLines)) {
            return;
        }

        // Receipt status mapping (Stage 6):
        // accepted_qty = 0 and rejected_qty > 0 -> rejected (case stays open, no auto-completion)
        // accepted_qty > 0 and remaining_qty > 0 -> partially_received
        // remaining_qty = 0 and accepted_qty > 0 -> fully_received
        $receiptStatus = 'not_started';
        if ($acceptedQty > 0.0 && $remainingQty > 0.0) {
            $receiptStatus = 'partially_received';
        } elseif ($acceptedQty > 0.0 && $remainingQty <= 0.0) {
            $receiptStatus = 'fully_received';
        } elseif ($acceptedQty <= 0.0 && $rejectedQty > 0.0) {
            $receiptStatus = 'rejected';
        }

        usort($normalizedLines, function ($a, $b) {
            return ((int) ($a['item_id'] ?? 0)) <=> ((int) ($b['item_id'] ?? 0));
        });

        $revisionHash = sha1(json_encode($normalizedLines, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $idempotencyKey = 'inventory:return:' . $procReturnId . ':replacement:' . $deliveryId . ':receipt:' . $revisionHash;

        $erpPayload = array(
            'schema_version' => '1.0',
            'procurement_return_id' => $procReturnId,
            'po_id' => $poId,
            'po_no' => $poNo,
            'replacement_inbound_id' => $deliveryId,
            'replacement_inbound_no' => $deliveryNo,
            'grn_id' => $deliveryId,
            'grn_no' => $deliveryNo,
            'receipt_status' => $receiptStatus,
            'summary' => array(
                'expected_qty' => $expectedQty,
                'received_qty' => $receivedQty,
                'accepted_qty' => $acceptedQty,
                'rejected_qty' => $rejectedQty,
                'remaining_qty' => $remainingQty,
            ),
            'lines' => $normalizedLines,
            'idempotency_key' => $idempotencyKey,
        );

        $payloadJson = json_encode($erpPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $erpDb = null;
        try {
            $erpDb = \Config\ERP_Database::connect();
        } catch (\Throwable $e) {
            return;
        }

        $payloadJsonEsc = $erpDb->real_escape_string($payloadJson);

        $hasIdem = false;
        try {
            $colRes = $erpDb->query("SELECT COUNT(*) AS c FROM information_schema.columns
                WHERE table_schema = DATABASE()
                  AND table_name = 'erp_module_integration_requests'
                  AND column_name = 'idempotency_key' LIMIT 1");
            $colRow = ($colRes && ($r = $colRes->fetch_assoc())) ? $r : array();
            $hasIdem = ((int) ($colRow['c'] ?? 0)) > 0;
        } catch (\Throwable $e) {
            $hasIdem = false;
        }

        $requestKey = 'inventory.replacement.received';
        $sourceModule = 'inventory';
        $targetModule = 'procurement';
        $referenceTypeMir = 'proc_pm_purchase_return';

        $mirId = 0;
        try {
            if ($hasIdem) {
                $idemEsc = $erpDb->real_escape_string($idempotencyKey);
                $existing = $erpDb->query("SELECT id, request_status FROM erp_module_integration_requests
                    WHERE request_key = '" . $erpDb->real_escape_string($requestKey) . "'
                      AND idempotency_key = '{$idemEsc}'
                    ORDER BY id DESC LIMIT 1");
                $existingRow = ($existing && ($row = $existing->fetch_assoc())) ? $row : array();
                if (!empty($existingRow)) {
                    $mirId = (int) ($existingRow['id'] ?? 0);
                    if (strtolower(trim((string) ($existingRow['request_status'] ?? ''))) === 'completed') {
                        return;
                    }
                }
            }
        } catch (\Throwable $e) {
            // If dedupe lookup fails, still try to insert and let the consumer be idempotent.
        }

        if ($mirId <= 0) {
            $brandIdSql = (int) $brandId;
            $branchIdSql = (int) ($po['branch_id'] ?? ($delivery['branch_id'] ?? 0));
            $createdAt = $this->now();

            $idempotencyPart = '';
            $idempotencyValue = '';
            if ($hasIdem) {
                $idempotencyValue = "'" . $erpDb->real_escape_string($idempotencyKey) . "'";
                $idempotencyPart = ", idempotency_key";
            }

            $sql = "INSERT INTO erp_module_integration_requests
                (request_id, brand_id, branch_id, source_module, target_module, request_key, reference_type, reference_id,
                 request_status, payload_json, response_json, created_by_user_id, created_at, processed_at, error_message"
                . $idempotencyPart . ")
                VALUES
                (NULL, {$brandIdSql}, {$branchIdSql}, '" . $erpDb->real_escape_string($sourceModule) . "', '" . $erpDb->real_escape_string($targetModule) . "',
                 '" . $erpDb->real_escape_string($requestKey) . "', '" . $erpDb->real_escape_string($referenceTypeMir) . "', " . (int) $procReturnId . ",
                 'pending', '{$payloadJsonEsc}', NULL, NULL, '{$erpDb->real_escape_string($createdAt)}', NULL, NULL"
                . ($hasIdem ? ", {$idempotencyValue}" : '') . ")";

            $ok = false;
            try {
                $ok = (bool) $erpDb->query($sql);
            } catch (\Throwable $e) {
                $ok = false;
            }

            if (!$ok) {
                return;
            }

            $mirId = (int) ($erpDb->insert_id ?? 0);
        }

        if ($mirId <= 0) {
            return;
        }

        try {
            $procReturn = new \App\Models\Procurement\ProcurementReturnModel();
            $procReturn->consumeInventoryReplacementReceivedMIR($mirId);
        } catch (\Throwable $e) {
            // Keep replacement receipt callback non-fatal for Phase 1.
        }
    }

}
