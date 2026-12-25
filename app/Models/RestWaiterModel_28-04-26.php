<?php

declare(strict_types=1);

namespace App\Models;

use RuntimeException;
use Throwable;

final class RestWaiterModel extends RestBaseModel
{
    protected string $defaultBrandId = '00000000-0000-0000-0000-000000000001';
    protected string $defaultBranchId = '00000000-0000-0000-0000-000000000101';
    protected string $defaultUserId = '00000000-0000-0000-0000-000000001001';

    public function entityIdOrNull(?string $value): ?string
    {
        $value = strtolower(trim((string)$value));

        if ($value === '') {
            return null;
        }

        if (preg_match('/^[a-f0-9]{32}$/', $value) === 1) {
            return $value;
        }

        if (preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/', $value) === 1) {
            return $value;
        }

        return null;
    }

    public function normalizeEntityIdOrDefault(?string $value, string $default): string
    {
        $normalized = $this->entityIdOrNull($value);
        if ($normalized !== null) {
            return $normalized;
        }

        return strtolower(trim($default));
    }

    public function begin(): void
    {
        $this->db()->begin_transaction();
    }

    public function commit(): void
    {
        $this->db()->commit();
    }

    public function rollback(): void
    {
        $this->db()->rollback();
    }

    protected function uuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    protected function now(): string
    {
        return date('Y-m-d H:i:s');
    }

    protected function parseJson(?string $json): array
    {
        $decoded = json_decode((string)$json, true);
        return is_array($decoded) ? $decoded : array();
    }

    protected function parseTableCodes(?string $csv): array
    {
        $csv = trim((string)$csv);
        if ($csv === '') {
            return array();
        }

        $parts = array_map('trim', explode(',', $csv));
        $parts = array_filter($parts, static function ($value) {
            return $value !== '';
        });

        return array_values(array_unique($parts));
    }

    protected function timeAgo(?string $datetime, string $fallback = 'Now'): string
    {
        $datetime = trim((string)$datetime);
        if ($datetime === '') {
            return $fallback;
        }

        $timestamp = strtotime($datetime);
        if ($timestamp === false) {
            return $fallback;
        }

        $diff = time() - $timestamp;

        if ($diff < 60) {
            return 'Just now';
        }

        if ($diff < 3600) {
            return floor($diff / 60) . ' min ago';
        }

        if ($diff < 86400) {
            return floor($diff / 3600) . ' hr ago';
        }

        return floor($diff / 86400) . ' day ago';
    }

    protected function formatShift(?string $start, ?string $end): string
    {
        $start = trim((string)$start);
        $end = trim((string)$end);

        if ($start === '' || $end === '') {
            return 'Shift Not Set';
        }

        $startTs = strtotime($start);
        $endTs = strtotime($end);

        if ($startTs === false || $endTs === false) {
            return 'Shift Not Set';
        }

        return date('g:i A', $startTs) . ' - ' . date('g:i A', $endTs);
    }

    protected function mapPriority(string $requestType): string
    {
        $requestType = strtolower(trim($requestType));

        if (in_array($requestType, array('bill', 'bill_request', 'assistance'), true)) {
            return 'high';
        }

        return 'normal';
    }

    protected function mapTableState(string $tableStatus, ?array $order, bool $hasRequest, bool $isBillRequest, bool $isReady): array
    {
        $tableStatus = strtolower(trim($tableStatus));
        $orderStatus = strtolower(trim((string)($order['status'] ?? '')));

        if ($isReady) {
            return array('occupied', 'Food Ready');
        }

        if ($isBillRequest) {
            return array('payment', 'Bill Requested');
        }

        if ($hasRequest) {
            return array('waiting', 'Needs Service');
        }

        if ($order !== null) {
            if (in_array($orderStatus, array('billing', 'payment_pending'), true)) {
                return array('payment', 'Payment Pending');
            }

            return array('occupied', 'Dining');
        }

        if ($tableStatus === 'occupied') {
            return array('occupied', 'Occupied');
        }

        return array('available', 'Available');
    }

    public function getBrand(string $brandId): ?array
    {
        if (!$this->tableExists('brands')) {
            return null;
        }

        return $this->one(
            "SELECT * FROM brands WHERE id = ? LIMIT 1",
            array($brandId)
        );
    }

    public function pushRealtimeEvent(
        string $brandId,
        string $branchId,
        string $eventType,
        ?string $entityType = null,
        ?string $entityId = null,
        ?array $payload = null
    ): bool {
        if (!$this->tableExists('realtime_events')) {
            return true;
        }

        $jsonPayload = $payload !== null
            ? json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : null;

        return $this->execute(
            "INSERT INTO realtime_events (
                brand_id, branch_id, event_type, entity_type, entity_id, payload_json, created_at, is_published
             ) VALUES (?, ?, ?, ?, ?, ?, ?, 0)",
            array($brandId, $branchId, $eventType, $entityType, $entityId, $jsonPayload, $this->now())
        );
    }

    public function getWaiterContext(string $brandId, string $branchId, string $userId): ?array
    {
        if (!$this->tableExists('users') || !$this->tableExists('user_access')) {
            return null;
        }

        $row = $this->one(
            "SELECT
                u.id AS user_id,
                u.brand_id,
                u.default_branch_id,
                u.full_name,
                u.employee_code,
                u.email,
                u.phone,
                u.role_type,
                u.status AS user_status,
                u.is_active,
                ua.id AS user_access_id,
                ua.branch_id,
                ua.role_at_branch,
                ua.shift_start_time,
                ua.shift_end_time,
                ua.assigned_table_codes,
                ua.permissions_json,
                ua.access_status,
                b.name AS branch_name
             FROM users u
             INNER JOIN user_access ua
                ON ua.user_id = u.id
             LEFT JOIN branches b
                ON b.id = ua.branch_id
             WHERE u.id = ?
               AND u.brand_id = ?
               AND ua.branch_id = ?
               AND u.is_active = 1
               AND u.status = 'active'
               AND ua.access_status = 'active'
             LIMIT 1",
            array($userId, $brandId, $branchId)
        );

        if (!$row) {
            return null;
        }

        $row['permissions'] = $this->parseJson($row['permissions_json'] ?? '{}');
        $row['assigned_tables'] = $this->parseTableCodes($row['assigned_table_codes'] ?? '');

        return $row;
    }

    public function getAssignedTables(string $branchId, array $assignedTableCodes): array
    {
        if (empty($assignedTableCodes) || !$this->tableExists('tables')) {
            return array();
        }

        $placeholders = implode(',', array_fill(0, count($assignedTableCodes), '?'));
        $params = array_merge(array($branchId), array_values($assignedTableCodes));

        return $this->all(
            "SELECT
                t.id,
                t.brand_id,
                t.branch_id,
                t.table_number,
                t.table_code,
                t.capacity,
                t.shape,
                t.status,
                t.current_order_id,
                t.current_bill_id,
                t.status_updated_at,
                t.updated_at,
                t.is_active,
                t.is_blocked,
                t.block_reason
             FROM tables t
             WHERE t.branch_id = ?
               AND t.is_active = 1
               AND (t.is_blocked = 0 OR t.is_blocked IS NULL)
               AND t.table_code IN ($placeholders)
             ORDER BY t.table_code ASC",
            $params
        );
    }

    public function getActiveOrdersForTables(array $tableIds): array
    {
        if (empty($tableIds) || !$this->tableExists('orders')) {
            return array();
        }

        $placeholders = implode(',', array_fill(0, count($tableIds), '?'));
        $rows = $this->all(
            "SELECT
                o.id,
                o.brand_id,
                o.branch_id,
                o.table_id,
                o.assigned_waiter_id,
                o.bill_id,
                o.order_number,
                o.order_source,
                o.order_type,
                o.status,
                o.is_active,
                o.customer_count,
                o.notes,
                o.subtotal,
                o.tax_amount,
                o.service_charge,
                o.discount_amount,
                o.grand_total,
                o.bill_requested_at,
                o.opened_at,
                o.created_at,
                o.updated_at
             FROM orders o
             WHERE o.table_id IN ($placeholders)
               AND o.is_active = 1
               AND o.status NOT IN ('closed', 'paid', 'cancelled')
             ORDER BY o.created_at DESC",
            array_values($tableIds)
        );

        $map = array();
        foreach ($rows as $row) {
            $tableId = (string)($row['table_id'] ?? '');
            if ($tableId !== '' && !isset($map[$tableId])) {
                $map[$tableId] = $row;
            }
        }

        return $map;
    }

    public function getOpenServiceRequestsForTables(array $tableIds): array
    {
        if (empty($tableIds) || !$this->tableExists('service_requests')) {
            return array();
        }

        $placeholders = implode(',', array_fill(0, count($tableIds), '?'));

        return $this->all(
            "SELECT
                sr.id,
                sr.brand_id,
                sr.branch_id,
                sr.table_id,
                sr.order_id,
                sr.assigned_to_user_id,
                sr.request_type,
                sr.message,
                sr.status,
                sr.requested_at,
                sr.acknowledged_at,
                sr.resolved_at,
                sr.created_at,
                t.table_code
             FROM service_requests sr
             INNER JOIN tables t
                ON t.id = sr.table_id
             WHERE sr.table_id IN ($placeholders)
               AND sr.status IN ('pending', 'accepted', 'in_progress')
             ORDER BY sr.requested_at DESC, sr.created_at DESC",
            array_values($tableIds)
        );
    }

    public function getLatestOpenRequestMap(array $requests): array
    {
        $map = array();

        foreach ($requests as $row) {
            $tableId = (string)($row['table_id'] ?? '');
            if ($tableId !== '' && !isset($map[$tableId])) {
                $map[$tableId] = $row;
            }
        }

        return $map;
    }

    public function getReadyPickupsForTables(array $tableIds): array
    {
        if (empty($tableIds) || !$this->tableExists('orders') || !$this->tableExists('order_items')) {
            return array();
        }

        $placeholders = implode(',', array_fill(0, count($tableIds), '?'));

        return $this->all(
            "SELECT
                o.id AS order_id,
                o.table_id,
                o.order_number,
                o.updated_at,
                t.table_code,
                COUNT(oi.id) AS item_count
             FROM orders o
             INNER JOIN tables t
                ON t.id = o.table_id
             INNER JOIN order_items oi
                ON oi.order_id = o.id
             WHERE o.table_id IN ($placeholders)
               AND oi.status = 'ready'
             GROUP BY o.id, o.table_id, o.order_number, o.updated_at, t.table_code
             ORDER BY o.updated_at DESC",
            array_values($tableIds)
        );
    }

    public function getTableModalData(string $brandId, string $branchId, string $tableId): ?array
    {
        if (!$this->tableExists('tables')) {
            return null;
        }

        $table = $this->one(
            "SELECT
                t.*,
                b.name AS branch_name
             FROM tables t
             LEFT JOIN branches b
                ON b.id = t.branch_id
             WHERE t.id = ?
               AND t.brand_id = ?
               AND t.branch_id = ?
             LIMIT 1",
            array($tableId, $brandId, $branchId)
        );

        if (!$table) {
            return null;
        }

        $order = null;
        if (!empty($table['current_order_id'])) {
            $order = $this->getOrderDetail((string)$table['current_order_id']);
        }

        if ($order === null) {
            $order = $this->getLatestActiveOrderForTable((string)$table['id']);
        }

        $bill = null;
        if (!empty($table['current_bill_id'])) {
            $bill = $this->getBillDetail((string)$table['current_bill_id']);
        } elseif (!empty($order['id'])) {
            $bill = $this->getBillByOrderId((string)$order['id']);
        }

        $requests = $this->getRequestsForTable((string)$table['id']);
        $orderItems = !empty($order['id']) ? $this->getOrderItemsDetail((string)$order['id']) : array();

        return array(
            'table'       => $table,
            'order'       => $order,
            'bill'        => $bill,
            'requests'    => $requests,
            'order_items' => $orderItems,
        );
    }

    public function getLatestActiveOrderForTable(string $tableId): ?array
    {
        if (!$this->tableExists('orders')) {
            return null;
        }

        return $this->one(
            "SELECT *
             FROM orders
             WHERE table_id = ?
               AND is_active = 1
               AND status NOT IN ('closed', 'paid', 'cancelled')
             ORDER BY created_at DESC
             LIMIT 1",
            array($tableId)
        );
    }

    public function getOrderDetail(string $orderId): ?array
    {
        if (!$this->tableExists('orders')) {
            return null;
        }

        return $this->one(
            "SELECT * FROM orders WHERE id = ? LIMIT 1",
            array($orderId)
        );
    }

    public function getOrderItemsDetail(string $orderId): array
    {
        if (!$this->tableExists('order_items')) {
            return array();
        }

        $joinKitchen = $this->tableExists('kitchen_stations')
            ? "LEFT JOIN kitchen_stations ks ON ks.id = oi.kitchen_station_id"
            : "";

        $selectKitchen = $this->tableExists('kitchen_stations')
            ? ", ks.name AS kitchen_station_name"
            : ", NULL AS kitchen_station_name";

        return $this->all(
            "SELECT
                oi.*
                {$selectKitchen},
                mi.preparation_time_mins,
                mi.tax_rate
             FROM order_items oi
             LEFT JOIN menu_items mi
                ON mi.id = oi.menu_item_id
             {$joinKitchen}
             WHERE oi.order_id = ?
             ORDER BY oi.created_at ASC",
            array($orderId)
        );
    }

    public function getBillDetail(string $billId): ?array
    {
        if (!$this->tableExists('bills')) {
            return null;
        }

        return $this->one(
            "SELECT * FROM bills WHERE id = ? LIMIT 1",
            array($billId)
        );
    }

    public function getBillByOrderId(string $orderId): ?array
    {
        if (!$this->tableExists('bills')) {
            return null;
        }

        return $this->one(
            "SELECT *
             FROM bills
             WHERE order_id = ?
             ORDER BY created_at DESC
             LIMIT 1",
            array($orderId)
        );
    }

    public function getRequestsForTable(string $tableId): array
    {
        if (!$this->tableExists('service_requests')) {
            return array();
        }

        $rows = $this->all(
            "SELECT *
            FROM service_requests
            WHERE table_id = ?
            ORDER BY requested_at DESC, created_at DESC
            LIMIT 20",
            array($tableId)
        );

        foreach ($rows as &$row) {
            $row['time'] = $this->timeAgo((string)($row['requested_at'] ?? $row['created_at'] ?? ''), 'Now');
        }
        unset($row);

        return $rows;
    }

    public function acknowledgeServiceRequest(string $requestId, string $waiterUserId): bool
    {
        $now = $this->now();

        $request = $this->one(
            "SELECT id, brand_id, branch_id, table_id, order_id, request_type
             FROM service_requests
             WHERE id = ?
             LIMIT 1",
            array($requestId)
        );

        $ok = $this->execute(
            "UPDATE service_requests
             SET assigned_to_user_id = ?,
                 status = 'accepted',
                 acknowledged_at = ?,
                 resolved_at = NULL
             WHERE id = ?
               AND status IN ('pending', 'accepted', 'in_progress')",
            array($waiterUserId, $now, $requestId)
        );

        if ($ok && $request) {
            $this->pushRealtimeEvent(
                (string)$request['brand_id'],
                (string)$request['branch_id'],
                'service_request.accepted',
                'service_request',
                (string)$request['id'],
                array(
                    'table_id'   => (string)$request['table_id'],
                    'order_id'   => (string)($request['order_id'] ?? ''),
                    'request_type' => (string)($request['request_type'] ?? ''),
                    'waiter_user_id' => $waiterUserId,
                )
            );
        }

        return $ok;
    }

    public function resolveServiceRequest(string $requestId, string $waiterUserId): bool
    {
        $now = $this->now();

        $request = $this->one(
            "SELECT id, brand_id, branch_id, table_id, order_id, request_type
             FROM service_requests
             WHERE id = ?
             LIMIT 1",
            array($requestId)
        );

        $ok = $this->execute(
            "UPDATE service_requests
             SET assigned_to_user_id = ?,
                 status = 'resolved',
                 acknowledged_at = COALESCE(acknowledged_at, ?),
                 resolved_at = ?
             WHERE id = ?
               AND status IN ('pending', 'accepted', 'in_progress')",
            array($waiterUserId, $now, $now, $requestId)
        );

        if ($ok && $request) {
            $this->pushRealtimeEvent(
                (string)$request['brand_id'],
                (string)$request['branch_id'],
                'service_request.resolved',
                'service_request',
                (string)$request['id'],
                array(
                    'table_id'   => (string)$request['table_id'],
                    'order_id'   => (string)($request['order_id'] ?? ''),
                    'request_type' => (string)($request['request_type'] ?? ''),
                    'waiter_user_id' => $waiterUserId,
                )
            );
        }

        return $ok;
    }

    public function markOrderServed(string $orderId, string $waiterUserId): bool
    {
        $this->begin();

        try {
            $order = $this->getOrderDetail($orderId);
            if (!$order) {
                throw new RuntimeException('Order not found.');
            }

            $now = $this->now();

            $this->execute(
                "UPDATE order_items
                 SET status = 'served',
                     served_at = ?,
                     status_changed_at = ?,
                     updated_at = ?
                 WHERE order_id = ?
                   AND status IN ('ready', 'preparing', 'placed', 'accepted', 'cooking')",
                array($now, $now, $now, $orderId)
            );

            $this->execute(
                "UPDATE orders
                 SET status = 'served',
                     assigned_waiter_id = COALESCE(assigned_waiter_id, ?),
                     updated_at = ?
                 WHERE id = ?",
                array($waiterUserId, $now, $orderId)
            );

            $this->execute(
                "UPDATE tables
                 SET status = 'occupied',
                     status_updated_at = ?,
                     updated_at = ?
                 WHERE id = ?",
                array($now, $now, (string)$order['table_id'])
            );

            $this->pushRealtimeEvent(
                (string)$order['brand_id'],
                (string)$order['branch_id'],
                'order.served',
                'order',
                (string)$order['id'],
                array(
                    'table_id'       => (string)$order['table_id'],
                    'waiter_user_id' => $waiterUserId,
                )
            );

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollback();
            error_log('RestWaiterModel::markOrderServed failed: ' . $e->getMessage());
            return false;
        }
    }

    protected function nextBillNumber(string $branchId): string
    {
        $prefix = 'BILL-' . date('Ymd') . '-';
        $total = (int)$this->scalar(
            "SELECT COUNT(*)
             FROM bills
             WHERE branch_id = ?
               AND DATE(created_at) = CURDATE()",
            array($branchId),
            0
        );

        return $prefix . str_pad((string)($total + 1), 4, '0', STR_PAD_LEFT);
    }

    public function createBillFromOrder(string $brandId, string $branchId, string $tableId, string $orderId): ?string
    {
        $order = $this->getOrderDetail($orderId);
        if (!$order || !$this->tableExists('bills')) {
            return null;
        }

        $billId = $this->uuid();
        $now = $this->now();

        $subtotal = (float)($order['subtotal'] ?? 0);
        $taxAmount = (float)($order['tax_amount'] ?? 0);
        $serviceCharge = (float)($order['service_charge'] ?? 0);
        $discountAmount = (float)($order['discount_amount'] ?? 0);
        $roundoffAmount = 0.0;
        $totalAmount = (float)($order['grand_total'] ?? 0);

        $ok = $this->execute(
            "INSERT INTO bills (
                id, brand_id, branch_id, order_id, table_id, bill_number,
                bill_status, payment_status, subtotal, tax_amount,
                service_charge, discount_amount, roundoff_amount, total_amount,
                generated_at, created_at, updated_at
             ) VALUES (?, ?, ?, ?, ?, ?, 'generated', 'unpaid', ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            array(
                $billId,
                $brandId,
                $branchId,
                $orderId,
                $tableId,
                $this->nextBillNumber($branchId),
                $subtotal,
                $taxAmount,
                $serviceCharge,
                $discountAmount,
                $roundoffAmount,
                $totalAmount,
                $now,
                $now,
                $now
            )
        );

        if (!$ok) {
            return null;
        }

        if ($this->tableExists('bill_items')) {
            $items = $this->getOrderItemsDetail($orderId);

            foreach ($items as $item) {
                $billItemId = $this->uuid();
                $itemName = (string)($item['item_name_snapshot'] ?? 'Menu Item');
                $qty = (int)($item['quantity'] ?? 1);
                $unitPrice = (float)($item['price_snapshot'] ?? 0);
                $lineTotal = (float)($item['line_total'] ?? ($qty * $unitPrice));
                $taxRate = (float)($item['tax_rate'] ?? 0);
                $taxItemAmount = round(($lineTotal * $taxRate) / 100, 2);

                $this->execute(
                    "INSERT INTO bill_items (
                        id, bill_id, order_item_id, item_name, quantity,
                        unit_price, tax_rate, tax_amount, total_amount, created_at
                     ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    array(
                        $billItemId,
                        $billId,
                        (string)$item['id'],
                        $itemName,
                        $qty,
                        $unitPrice,
                        $taxRate,
                        $taxItemAmount,
                        $lineTotal,
                        $now
                    )
                );

                $this->execute(
                    "UPDATE order_items
                     SET bill_id = ?, is_billed = 1, updated_at = ?
                     WHERE id = ?",
                    array($billId, $now, (string)$item['id'])
                );
            }
        }

        return $billId;
    }

    public function markOrderBillRequested(string $orderId, string $billId): bool
    {
        $now = $this->now();

        return $this->execute(
            "UPDATE orders
             SET bill_id = ?,
                 bill_requested_at = ?,
                 status = 'billing',
                 updated_at = ?
             WHERE id = ?",
            array($billId, $now, $now, $orderId)
        );
    }

    public function assignBillToTable(string $tableId, string $billId): bool
    {
        $now = $this->now();

        return $this->execute(
            "UPDATE tables
             SET current_bill_id = ?,
                 status = 'payment',
                 status_updated_at = ?,
                 updated_at = ?
             WHERE id = ?",
            array($billId, $now, $now, $tableId)
        );
    }

    public function generateBillForTable(string $brandId, string $branchId, string $userId, string $tableId): ?array
    {
        $order = $this->getLatestActiveOrderForTable($tableId);
        if (!$order || empty($order['id'])) {
            return null;
        }

        $orderId = (string)$order['id'];
        $existingBill = $this->getBillByOrderId($orderId);
        if ($existingBill) {
            return $existingBill;
        }

        $this->begin();

        try {
            $billId = $this->createBillFromOrder($brandId, $branchId, $tableId, $orderId);
            if ($billId === null) {
                throw new RuntimeException('Unable to create bill.');
            }

            if (!$this->markOrderBillRequested($orderId, $billId)) {
                throw new RuntimeException('Unable to update order bill reference.');
            }

            if (!$this->assignBillToTable($tableId, $billId)) {
                throw new RuntimeException('Unable to assign bill to table.');
            }

            $this->pushRealtimeEvent(
                $brandId,
                $branchId,
                'bill.generated',
                'bill',
                $billId,
                array(
                    'table_id'       => $tableId,
                    'order_id'       => $orderId,
                    'generated_by'   => $userId,
                    'total_amount'   => (float)($order['grand_total'] ?? 0),
                )
            );

            $this->commit();

            return $this->getBillDetail($billId);
        } catch (Throwable $e) {
            $this->rollback();
            error_log('RestWaiterModel::generateBillForTable failed: ' . $e->getMessage());
            return null;
        }
    }

    public function buildDashboardSnapshot(string $brandId, string $branchId, string $userId): ?array
    {
        $context = $this->getWaiterContext($brandId, $branchId, $userId);
        if (!$context) {
            return null;
        }

        $assignedTableCodes = $context['assigned_tables'] ?? array();
        $permissions = $context['permissions'] ?? array();

        $rawTables = $this->getAssignedTables($branchId, $assignedTableCodes);
        $tableIds = array_values(array_filter(array_map(static function ($row) {
            return (string)($row['id'] ?? '');
        }, $rawTables)));

        $ordersByTable = $this->getActiveOrdersForTables($tableIds);
        $openRequests = $this->getOpenServiceRequestsForTables($tableIds);
        $latestRequestMap = $this->getLatestOpenRequestMap($openRequests);
        $readyPickups = $this->getReadyPickupsForTables($tableIds);

        $readyPickupTableMap = array();
        foreach ($readyPickups as $pickup) {
            $readyPickupTableMap[(string)($pickup['table_id'] ?? '')] = true;
        }

        $tables = array();
        foreach ($rawTables as $tableRow) {
            $tableId = (string)($tableRow['id'] ?? '');
            $order = $ordersByTable[$tableId] ?? null;
            $request = $latestRequestMap[$tableId] ?? null;
            $requestType = strtolower((string)($request['request_type'] ?? ''));
            $hasRequest = $request !== null;
            $isBillRequest = in_array($requestType, array('bill', 'bill_request'), true);
            $isReady = isset($readyPickupTableMap[$tableId]);

            $stateData = $this->mapTableState(
                (string)($tableRow['status'] ?? 'available'),
                $order,
                $hasRequest,
                $isBillRequest,
                $isReady
            );

            $guests = (int)($order['customer_count'] ?? 0);
            if ($guests <= 0) {
                $guests = (int)($tableRow['capacity'] ?? 0);
            }

            $tables[] = array(
                'id'               => $tableId,
                'code'             => (string)($tableRow['table_code'] ?? 'Table'),
                'capacity'         => (int)($tableRow['capacity'] ?? 0),
                'guests'           => max(0, $guests),
                'status'           => $stateData[0],
                'status_label'     => $stateData[1],
                'amount'           => (float)($order['grand_total'] ?? 0),
                'current_order_id' => (string)($order['id'] ?? ''),
                'current_bill_id'  => (string)($tableRow['current_bill_id'] ?? ''),
                'request_id'       => (string)($request['id'] ?? ''),
                'request_type'     => (string)($request['request_type'] ?? ''),
                'updated_at'       => (string)($tableRow['status_updated_at'] ?? $tableRow['updated_at'] ?? ''),
                'elapsed'          => $this->timeAgo((string)($tableRow['status_updated_at'] ?? $tableRow['updated_at'] ?? ''), 'Now'),
            );
        }

        $serviceRequests = array_map(function (array $row): array {
            return array(
                'id'                  => (string)($row['id'] ?? ''),
                'table_id'            => (string)($row['table_id'] ?? ''),
                'table'               => (string)($row['table_code'] ?? ''),
                'type'                => (string)($row['request_type'] ?? 'waiter'),
                'message'             => (string)($row['message'] ?? ''),
                'status'              => (string)($row['status'] ?? 'pending'),
                'priority'            => $this->mapPriority((string)($row['request_type'] ?? 'waiter')),
                'requested_at'        => (string)($row['requested_at'] ?? ''),
                'assigned_to_user_id' => (string)($row['assigned_to_user_id'] ?? ''),
                'time'                => $this->timeAgo((string)($row['requested_at'] ?? $row['created_at'] ?? ''), 'Now'),
            );
        }, $openRequests);

        $pickupOrders = array_map(function (array $row): array {
            return array(
                'id'           => (string)($row['order_id'] ?? ''),
                'order_id'     => (string)($row['order_id'] ?? ''),
                'order_number' => (string)($row['order_number'] ?? ''),
                'kot'          => '#' . (string)($row['order_number'] ?? 'ORDER'),
                'table'        => (string)($row['table_code'] ?? ''),
                'items'        => (int)($row['item_count'] ?? 0),
                'updated_at'   => (string)($row['updated_at'] ?? ''),
                'time'         => $this->timeAgo((string)($row['updated_at'] ?? ''), 'Ready now'),
                'chef_note'    => 'Ready to serve',
            );
        }, $readyPickups);

        $activeTables = 0;
        $pendingBills = 0;
        foreach ($tables as $table) {
            if (($table['status'] ?? 'available') !== 'available') {
                $activeTables++;
            }
            if (($table['status'] ?? '') === 'payment') {
                $pendingBills++;
            }
        }

        return array(
            'context' => array(
                'user_id'          => (string)$context['user_id'],
                'brand_id'         => (string)$context['brand_id'],
                'branch_id'        => (string)$context['branch_id'],
                'branch_name'      => (string)($context['branch_name'] ?? 'Branch'),
                'waiter_name'      => (string)($context['full_name'] ?? 'Waiter'),
                'shift_start_time' => (string)($context['shift_start_time'] ?? ''),
                'shift_end_time'   => (string)($context['shift_end_time'] ?? ''),
                'assigned_tables'  => $assignedTableCodes,
                'permissions'      => $permissions,
            ),
            'summary' => array(
                'active_tables' => $activeTables,
                'waiting_calls' => count($serviceRequests),
                'ready_pickups' => count($pickupOrders),
                'pending_bills' => $pendingBills,
            ),
            'tables'            => $tables,
            'service_requests'  => $serviceRequests,
            'pickup_orders'     => $pickupOrders,
            'server_time'       => $this->now(),
        );
    }

    public function getWaiterPageData(string $brandId, string $branchId, string $userId): array
    {
        $context = $this->getWaiterContext($brandId, $branchId, $userId) ?? array();
        $snapshot = $this->buildDashboardSnapshot($brandId, $branchId, $userId) ?? array();

        $summary = $snapshot['summary'] ?? array(
            'active_tables' => 0,
            'waiting_calls' => 0,
            'ready_pickups' => 0,
            'pending_bills' => 0,
        );

        $brand = $this->getBrand($brandId) ?? array();
        $tables = $snapshot['tables'] ?? array();
        $serviceRequests = $snapshot['service_requests'] ?? array();
        $pickupOrders = $snapshot['pickup_orders'] ?? array();
        $permissions = $context['permissions'] ?? array();

        $quickActions = array(
            array(
                'key'     => 'take_order',
                'label'   => 'Take Order',
                'icon'    => 'fa-utensils',
                'class'   => 'is-google',
                'enabled' => array_key_exists('take_order', $permissions) ? (bool)$permissions['take_order'] : true,
            ),
            array(
                'key'     => 'generate_bill',
                'label'   => 'Generate Bill',
                'icon'    => 'fa-receipt',
                'class'   => '',
                'enabled' => array_key_exists('generate_bill', $permissions) ? (bool)$permissions['generate_bill'] : true,
            ),
            array(
                'key'     => 'collect_payment',
                'label'   => 'Collect Payment',
                'icon'    => 'fa-hand-holding-dollar',
                'class'   => '',
                'enabled' => array_key_exists('collect_payment', $permissions) ? (bool)$permissions['collect_payment'] : false,
            ),
            array(
                'key'     => 'manage_service_request',
                'label'   => 'Call Support',
                'icon'    => 'fa-bell-concierge',
                'class'   => '',
                'enabled' => array_key_exists('manage_service_request', $permissions) ? (bool)$permissions['manage_service_request'] : true,
            ),
        );

        $shiftMetrics = array(
            'tables_handled'   => count($tables),
            'orders_closed'    => 0,
            'average_response' => count($serviceRequests) > 0 ? '2m 00s' : '—',
            'pending_actions'  => count($serviceRequests) + count($pickupOrders),
        );

        return array(
            'brandId'         => $brandId,
            'branchId'        => $branchId,
            'userId'          => $userId,
            'brand'           => $brand,
            'context'         => $context,
            'permissions'     => $permissions,
            'waiterName'      => (string)($context['full_name'] ?? 'Waiter'),
            'branchName'      => (string)($context['branch_name'] ?? 'Branch'),
            'shiftName'       => $this->formatShift($context['shift_start_time'] ?? null, $context['shift_end_time'] ?? null),
            'tables'          => $tables,
            'serviceRequests' => $serviceRequests,
            'pickupOrders'    => $pickupOrders,
            'summary'         => $summary,
            'quickActions'    => $quickActions,
            'shiftMetrics'    => $shiftMetrics,
        );
    }
}
