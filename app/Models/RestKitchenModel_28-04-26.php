<?php
declare(strict_types=1);

namespace App\Models;

use RuntimeException;
use Throwable;

final class RestKitchenModel extends RestBaseModel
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
        return $this->entityIdOrNull($value) ?? strtolower(trim($default));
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

    protected function normalizeItemStatus(string $status): string
    {
        $status = strtolower(trim($status));

        switch ($status) {
            case 'pending':
            case 'placed':
            case 'new':
                return 'pending';

            case 'accepted':
                return 'accepted';

            case 'preparing':
            case 'cooking':
                return 'preparing';

            case 'ready':
                return 'ready';

            case 'served':
                return 'served';

            case 'cancelled':
                return 'cancelled';

            default:
                return 'pending';
        }
    }

    protected function normalizeOrderBucket(string $status): string
    {
        $status = strtolower(trim($status));

        switch ($status) {
            case 'accepted':
                return 'accepted';
            case 'preparing':
                return 'preparing';
            case 'ready':
                return 'ready';
            case 'delayed':
                return 'delayed';
            case 'new':
            default:
                return 'new';
        }
    }

    protected function elapsedLabel(?string $datetime): string
    {
        $datetime = trim((string)$datetime);
        if ($datetime === '') {
            return 'Now';
        }

        $timestamp = strtotime($datetime);
        if ($timestamp === false) {
            return 'Now';
        }

        $diff = time() - $timestamp;

        if ($diff < 60) {
            return '30 sec';
        }

        if ($diff < 3600) {
            return floor($diff / 60) . ' min';
        }

        return floor($diff / 3600) . ' hr';
    }

    protected function statusLabel(string $status): string
    {
        switch ($this->normalizeOrderBucket($status)) {
            case 'accepted':
                return 'Accepted';
            case 'preparing':
                return 'Preparing';
            case 'ready':
                return 'Ready for Pickup';
            case 'delayed':
                return 'Delayed';
            case 'new':
            default:
                return 'New Order';
        }
    }

    protected function priorityFromItems(array $items): string
    {
        $hasDelayed = false;
        $hasNotes = false;

        foreach ($items as $item) {
            $note = trim((string)($item['special_instructions'] ?? ''));
            if ($note !== '') {
                $hasNotes = true;
            }

            $prep = (int)($item['preparation_time_mins'] ?? 0);
            $sentToKitchenAt = (string)($item['sent_to_kitchen_at'] ?? '');
            $createdAt = (string)($item['created_at'] ?? '');
            $baseTime = $sentToKitchenAt !== '' ? $sentToKitchenAt : $createdAt;
            $ts = $baseTime !== '' ? strtotime($baseTime) : false;
            $minutes = $ts ? (int)floor((time() - $ts) / 60) : 0;
            $delayLimit = max(15, $prep + 7);

            $status = $this->normalizeItemStatus((string)($item['status'] ?? 'pending'));
            if (!in_array($status, ['ready', 'served', 'cancelled'], true) && $minutes >= $delayLimit) {
                $hasDelayed = true;
            }
        }

        if ($hasDelayed) {
            return 'urgent';
        }

        if ($hasNotes) {
            return 'high';
        }

        return 'normal';
    }

    protected function orderBucketFromItems(array $items): string
    {
        $hasReady = false;
        $hasPreparing = false;
        $hasAccepted = false;
        $hasNew = false;
        $hasDelayed = false;

        foreach ($items as $item) {
            $status = $this->normalizeItemStatus((string)($item['status'] ?? 'pending'));
            $prep = (int)($item['preparation_time_mins'] ?? 0);
            $sentToKitchenAt = (string)($item['sent_to_kitchen_at'] ?? '');
            $createdAt = (string)($item['created_at'] ?? '');
            $baseTime = $sentToKitchenAt !== '' ? $sentToKitchenAt : $createdAt;
            $ts = $baseTime !== '' ? strtotime($baseTime) : false;
            $minutes = $ts ? (int)floor((time() - $ts) / 60) : 0;
            $delayLimit = max(15, $prep + 7);

            if (!in_array($status, ['ready', 'served', 'cancelled'], true) && $minutes >= $delayLimit) {
                $hasDelayed = true;
            }

            if ($status === 'ready') {
                $hasReady = true;
            } elseif ($status === 'preparing') {
                $hasPreparing = true;
            } elseif ($status === 'accepted') {
                $hasAccepted = true;
            } elseif ($status === 'pending') {
                $hasNew = true;
            }
        }

        if ($hasDelayed && !$hasReady) {
            return 'delayed';
        }

        if ($hasReady && !$hasPreparing && !$hasAccepted && !$hasNew) {
            return 'ready';
        }

        if ($hasPreparing) {
            return 'preparing';
        }

        if ($hasAccepted) {
            return 'accepted';
        }

        return 'new';
    }

    protected function sortOrders(array &$orders): void
    {
        $statusRank = [
            'delayed' => 1,
            'new' => 2,
            'accepted' => 3,
            'preparing' => 4,
            'ready' => 5,
        ];

        $priorityRank = [
            'urgent' => 1,
            'high' => 2,
            'normal' => 3,
        ];

        usort($orders, static function (array $a, array $b) use ($statusRank, $priorityRank): int {
            $aStatus = (string)($a['status'] ?? 'new');
            $bStatus = (string)($b['status'] ?? 'new');
            $aPriority = (string)($a['priority'] ?? 'normal');
            $bPriority = (string)($b['priority'] ?? 'normal');

            $rankA = $statusRank[$aStatus] ?? 99;
            $rankB = $statusRank[$bStatus] ?? 99;
            if ($rankA !== $rankB) {
                return $rankA <=> $rankB;
            }

            $pA = $priorityRank[$aPriority] ?? 99;
            $pB = $priorityRank[$bPriority] ?? 99;
            if ($pA !== $pB) {
                return $pA <=> $pB;
            }

            $tA = strtotime((string)($a['sort_time'] ?? '')) ?: PHP_INT_MAX;
            $tB = strtotime((string)($b['sort_time'] ?? '')) ?: PHP_INT_MAX;

            return $tA <=> $tB;
        });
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
            [$brandId, $branchId, $eventType, $entityType, $entityId, $jsonPayload, $this->now()]
        );
    }

    public function getBrand(string $brandId): ?array
    {
        if (!$this->tableExists('brands')) {
            return null;
        }

        return $this->one(
            "SELECT * FROM brands WHERE id = ? LIMIT 1",
            [$brandId]
        );
    }

    public function getBranch(string $brandId, string $branchId): ?array
    {
        if (!$this->tableExists('branches')) {
            return null;
        }

        return $this->one(
            "SELECT * FROM branches WHERE id = ? AND brand_id = ? LIMIT 1",
            [$branchId, $brandId]
        );
    }

    public function getKitchenStations(string $branchId): array
    {
        if (!$this->tableExists('kitchen_stations')) {
            return [];
        }

        return $this->all(
            "SELECT id, name, is_active
             FROM kitchen_stations
             WHERE branch_id = ?
               AND is_active = 1
             ORDER BY name ASC",
            [$branchId]
        );
    }

    public function getLiveOrderItems(string $brandId, string $branchId): array
    {
        if (!$this->tableExists('order_items') || !$this->tableExists('orders')) {
            return [];
        }

        $joinKitchen = $this->tableExists('kitchen_stations')
            ? "LEFT JOIN kitchen_stations ks ON ks.id = oi.kitchen_station_id"
            : "";

        $selectKitchen = $this->tableExists('kitchen_stations')
            ? ", ks.name AS kitchen_station_name"
            : ", NULL AS kitchen_station_name";

        return $this->all(
            "SELECT
                oi.id,
                oi.order_id,
                oi.menu_item_id,
                oi.kitchen_station_id,
                oi.item_name_snapshot,
                oi.price_snapshot,
                oi.quantity,
                oi.line_total,
                oi.special_instructions,
                oi.status,
                oi.status_changed_at,
                oi.sent_to_kitchen_at,
                oi.served_at,
                oi.created_at,
                oi.updated_at,

                o.order_number,
                o.table_id,
                o.status AS order_status,
                o.customer_count,
                o.notes AS order_notes,
                o.grand_total,
                o.created_at AS order_created_at,
                o.updated_at AS order_updated_at,

                t.table_code,

                mi.preparation_time_mins,
                mi.is_veg
                {$selectKitchen}

             FROM order_items oi
             INNER JOIN orders o
                ON o.id = oi.order_id
             LEFT JOIN tables t
                ON t.id = o.table_id
             LEFT JOIN menu_items mi
                ON mi.id = oi.menu_item_id
             {$joinKitchen}
             WHERE o.brand_id = ?
               AND o.branch_id = ?
               AND o.is_active = 1
               AND o.status NOT IN ('closed', 'paid', 'cancelled')
               AND oi.status NOT IN ('served', 'cancelled')
             ORDER BY o.created_at ASC, oi.created_at ASC",
            [$brandId, $branchId]
        );
    }

    public function getOrderItemsByOrderId(string $brandId, string $branchId, string $orderId): array
    {
        if (!$this->tableExists('order_items') || !$this->tableExists('orders')) {
            return [];
        }

        $joinKitchen = $this->tableExists('kitchen_stations')
            ? "LEFT JOIN kitchen_stations ks ON ks.id = oi.kitchen_station_id"
            : "";

        $selectKitchen = $this->tableExists('kitchen_stations')
            ? ", ks.name AS kitchen_station_name"
            : ", NULL AS kitchen_station_name";

        return $this->all(
            "SELECT
                oi.id,
                oi.order_id,
                oi.menu_item_id,
                oi.kitchen_station_id,
                oi.item_name_snapshot,
                oi.price_snapshot,
                oi.quantity,
                oi.line_total,
                oi.special_instructions,
                oi.status,
                oi.status_changed_at,
                oi.sent_to_kitchen_at,
                oi.served_at,
                oi.created_at,
                oi.updated_at,

                o.order_number,
                o.table_id,
                o.status AS order_status,
                o.customer_count,
                o.notes AS order_notes,
                o.grand_total,
                o.created_at AS order_created_at,
                o.updated_at AS order_updated_at,

                t.table_code,

                mi.preparation_time_mins,
                mi.is_veg
                {$selectKitchen}

             FROM order_items oi
             INNER JOIN orders o
                ON o.id = oi.order_id
             LEFT JOIN tables t
                ON t.id = o.table_id
             LEFT JOIN menu_items mi
                ON mi.id = oi.menu_item_id
             {$joinKitchen}
             WHERE o.brand_id = ?
               AND o.branch_id = ?
               AND o.id = ?
               AND o.is_active = 1
             ORDER BY oi.created_at ASC",
            [$brandId, $branchId, $orderId]
        );
    }

    public function getOpenPickupRequestMap(string $brandId, string $branchId): array
    {
        if (!$this->tableExists('service_requests')) {
            return [];
        }

        $rows = $this->all(
            "SELECT
                id,
                order_id,
                table_id,
                status,
                request_type,
                requested_at,
                created_at
             FROM service_requests
             WHERE brand_id = ?
               AND branch_id = ?
               AND request_type = 'pickup'
               AND status IN ('pending', 'accepted', 'in_progress')
             ORDER BY requested_at DESC, created_at DESC",
            [$brandId, $branchId]
        );

        $map = [];
        foreach ($rows as $row) {
            $orderId = (string)($row['order_id'] ?? '');
            if ($orderId !== '' && !isset($map[$orderId])) {
                $map[$orderId] = $row;
            }
        }

        return $map;
    }

    public function getOrderForBranch(string $brandId, string $branchId, string $orderId): ?array
    {
        if (!$this->tableExists('orders')) {
            return null;
        }

        return $this->one(
            "SELECT
                id,
                brand_id,
                branch_id,
                table_id,
                order_number,
                status,
                is_active
             FROM orders
             WHERE id = ?
               AND brand_id = ?
               AND branch_id = ?
               AND is_active = 1
             LIMIT 1",
            [$orderId, $brandId, $branchId]
        );
    }

    public function updateOrderSummaryStatus(string $orderId, string $status): bool
    {
        $bucket = $this->normalizeOrderBucket($status);

        if ($bucket === 'accepted') {
            $normalizedStatus = 'accepted';
        } elseif ($bucket === 'preparing' || $bucket === 'delayed') {
            $normalizedStatus = 'preparing';
        } elseif ($bucket === 'ready') {
            $normalizedStatus = 'ready';
        } else {
            $normalizedStatus = 'new';
        }

        return $this->execute(
            "UPDATE orders
             SET status = ?,
                 updated_at = ?
             WHERE id = ?",
            [$normalizedStatus, $this->now(), $orderId]
        );
    }

    public function hasOpenPickupRequest(string $orderId): bool
    {
        if (!$this->tableExists('service_requests')) {
            return false;
        }

        $row = $this->one(
            "SELECT id
             FROM service_requests
             WHERE order_id = ?
               AND request_type = 'pickup'
               AND status IN ('pending', 'accepted', 'in_progress')
             LIMIT 1",
            [$orderId]
        );

        return $row !== null;
    }

    public function buildKitchenSnapshot(string $brandId, string $branchId, string $userId = ''): ?array
    {
        $branch = $this->getBranch($brandId, $branchId);
        if (!$branch) {
            return null;
        }

        $stations = $this->getKitchenStations($branchId);
        $liveItems = $this->getLiveOrderItems($brandId, $branchId);
        $pickupMap = $this->getOpenPickupRequestMap($brandId, $branchId);

        $ordersMap = [];
        $stationLoadMap = [];

        foreach ($stations as $station) {
            $stationId = (string)($station['id'] ?? '');
            if ($stationId === '') {
                continue;
            }

            $stationLoadMap[$stationId] = [
                'id' => $stationId,
                'name' => (string)($station['name'] ?? 'Kitchen'),
                'count' => 0,
                'class' => 'low',
                'load' => 'Low',
            ];
        }

        foreach ($liveItems as $row) {
            $orderId = (string)($row['order_id'] ?? '');
            if ($orderId === '') {
                continue;
            }

            $sentToKitchenAt = (string)($row['sent_to_kitchen_at'] ?? '');
            $orderCreatedAt = (string)($row['order_created_at'] ?? '');
            $itemCreatedAt = (string)($row['created_at'] ?? '');
            $sortTime = $sentToKitchenAt !== ''
                ? $sentToKitchenAt
                : ($orderCreatedAt !== '' ? $orderCreatedAt : $itemCreatedAt);

            if (!isset($ordersMap[$orderId])) {
                $orderNumber = trim((string)($row['order_number'] ?? 'ORDER'));

                $ordersMap[$orderId] = [
                    'order_id' => $orderId,
                    'kot' => '#' . $orderNumber,
                    'table' => (string)($row['table_code'] ?? 'Table'),
                    'table_id' => (string)($row['table_id'] ?? ''),
                    'items_count' => 0,
                    'status' => 'new',
                    'status_label' => 'New Order',
                    'elapsed' => $this->elapsedLabel($sortTime),
                    'priority' => 'normal',
                    'order_status' => (string)($row['order_status'] ?? ''),
                    'grand_total' => (float)($row['grand_total'] ?? 0),
                    'customer_count' => (int)($row['customer_count'] ?? 0),
                    'waiter_called' => isset($pickupMap[$orderId]),
                    'sort_time' => $sortTime,
                    'items' => [],
                    'raw_items' => [],
                ];
            }

            $ordersMap[$orderId]['items_count'] += (int)($row['quantity'] ?? 0);
            $ordersMap[$orderId]['items'][] = [
                'id' => (string)($row['id'] ?? ''),
                'name' => (string)($row['item_name_snapshot'] ?? 'Item'),
                'qty' => (int)($row['quantity'] ?? 0),
                'note' => (string)($row['special_instructions'] ?? ''),
                'status' => $this->normalizeItemStatus((string)($row['status'] ?? 'pending')),
                'station' => (string)($row['kitchen_station_name'] ?? 'Kitchen'),
            ];
            $ordersMap[$orderId]['raw_items'][] = $row;

            $stationId = (string)($row['kitchen_station_id'] ?? '');
            if ($stationId !== '') {
                if (!isset($stationLoadMap[$stationId])) {
                    $stationLoadMap[$stationId] = [
                        'id' => $stationId,
                        'name' => (string)($row['kitchen_station_name'] ?? 'Kitchen'),
                        'count' => 0,
                        'class' => 'low',
                        'load' => 'Low',
                    ];
                }

                $stationLoadMap[$stationId]['count'] += 1;
            }
        }

        $summary = [
            'new_orders' => 0,
            'accepted' => 0,
            'preparing' => 0,
            'ready_to_serve' => 0,
            'delayed' => 0,
        ];

        foreach ($ordersMap as $orderId => $order) {
            $status = $this->orderBucketFromItems($order['raw_items']);
            $priority = $this->priorityFromItems($order['raw_items']);

            $ordersMap[$orderId]['status'] = $status;
            $ordersMap[$orderId]['status_label'] = $this->statusLabel($status);
            $ordersMap[$orderId]['priority'] = $priority;
            unset($ordersMap[$orderId]['raw_items']);

            if ($status === 'new') {
                $summary['new_orders']++;
            } elseif ($status === 'accepted') {
                $summary['accepted']++;
            } elseif ($status === 'preparing') {
                $summary['preparing']++;
            } elseif ($status === 'ready') {
                $summary['ready_to_serve']++;
            } elseif ($status === 'delayed') {
                $summary['delayed']++;
            }
        }

        foreach ($stationLoadMap as $id => $station) {
            $count = (int)($station['count'] ?? 0);

            if ($count >= 10) {
                $stationLoadMap[$id]['class'] = 'high';
                $stationLoadMap[$id]['load'] = 'High';
            } elseif ($count >= 6) {
                $stationLoadMap[$id]['class'] = 'busy';
                $stationLoadMap[$id]['load'] = 'Busy';
            } elseif ($count >= 3) {
                $stationLoadMap[$id]['class'] = 'normal';
                $stationLoadMap[$id]['load'] = 'Normal';
            } else {
                $stationLoadMap[$id]['class'] = 'low';
                $stationLoadMap[$id]['load'] = 'Low';
            }
        }

        $orders = array_values($ordersMap);
        $this->sortOrders($orders);

        $selectedOrder = !empty($orders) ? $orders[0] : null;

        return [
            'context' => [
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'user_id' => $userId,
                'kitchen_name' => 'Central Kitchen',
                'branch_name' => (string)($branch['name'] ?? 'Branch'),
                'shift_name' => 'Live Queue',
            ],
            'summary' => $summary,
            'stations' => array_values($stationLoadMap),
            'orders' => $orders,
            'selected_order' => $selectedOrder,
            'server_time' => $this->now(),
        ];
    }

    public function getKitchenOrderDetail(string $brandId, string $branchId, string $orderId): ?array
    {
        $target = $this->getOrderItemsByOrderId($brandId, $branchId, $orderId);
        if (empty($target)) {
            return null;
        }

        $pickupMap = $this->getOpenPickupRequestMap($brandId, $branchId);
        $first = $target[0];

        $sentToKitchenAt = (string)($first['sent_to_kitchen_at'] ?? '');
        $orderCreatedAt = (string)($first['order_created_at'] ?? '');
        $baseTime = $sentToKitchenAt !== '' ? $sentToKitchenAt : $orderCreatedAt;

        $status = $this->orderBucketFromItems($target);

        $detail = [
            'order_id' => $orderId,
            'kot' => '#' . (string)($first['order_number'] ?? 'ORDER'),
            'table' => (string)($first['table_code'] ?? 'Table'),
            'table_id' => (string)($first['table_id'] ?? ''),
            'status' => $status,
            'status_label' => $this->statusLabel($status),
            'priority' => $this->priorityFromItems($target),
            'elapsed' => $this->elapsedLabel($baseTime),
            'grand_total' => (float)($first['grand_total'] ?? 0),
            'customer_count' => (int)($first['customer_count'] ?? 0),
            'waiter_called' => isset($pickupMap[$orderId]),
            'items_count' => 0,
            'items' => [],
        ];

        foreach ($target as $row) {
            $detail['items_count'] += (int)($row['quantity'] ?? 0);
            $detail['items'][] = [
                'id' => (string)($row['id'] ?? ''),
                'name' => (string)($row['item_name_snapshot'] ?? 'Item'),
                'qty' => (int)($row['quantity'] ?? 0),
                'note' => (string)($row['special_instructions'] ?? ''),
                'status' => $this->normalizeItemStatus((string)($row['status'] ?? 'pending')),
                'station' => (string)($row['kitchen_station_name'] ?? 'Kitchen'),
                'prep_time' => (int)($row['preparation_time_mins'] ?? 0),
            ];
        }

        return $detail;
    }

    public function acceptOrder(string $brandId, string $branchId, string $orderId, string $userId = ''): bool
    {
        $order = $this->getOrderForBranch($brandId, $branchId, $orderId);
        if (!$order) {
            return false;
        }

        $this->begin();

        try {
            $now = $this->now();

            $ok = $this->execute(
                "UPDATE order_items
                 SET status = 'accepted',
                     sent_to_kitchen_at = COALESCE(sent_to_kitchen_at, ?),
                     status_changed_at = ?,
                     updated_at = ?
                 WHERE order_id = ?
                   AND status IN ('pending', 'placed')",
                [$now, $now, $now, $orderId]
            );

            if (!$ok) {
                throw new RuntimeException('Unable to update kitchen items.');
            }

            if (!$this->updateOrderSummaryStatus($orderId, 'accepted')) {
                throw new RuntimeException('Unable to update order status.');
            }

            $this->pushRealtimeEvent(
                $brandId,
                $branchId,
                'kitchen.order.accepted',
                'order',
                $orderId,
                [
                    'order_id' => $orderId,
                    'table_id' => (string)($order['table_id'] ?? ''),
                    'user_id'  => $userId,
                ]
            );

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollback();
            error_log('RestKitchenModel::acceptOrder failed: ' . $e->getMessage());
            return false;
        }
    }

    public function startPreparing(string $brandId, string $branchId, string $orderId, string $userId = ''): bool
    {
        $order = $this->getOrderForBranch($brandId, $branchId, $orderId);
        if (!$order) {
            return false;
        }

        $this->begin();

        try {
            $now = $this->now();

            $ok = $this->execute(
                "UPDATE order_items
                 SET status = 'preparing',
                     sent_to_kitchen_at = COALESCE(sent_to_kitchen_at, ?),
                     status_changed_at = ?,
                     updated_at = ?
                 WHERE order_id = ?
                   AND status IN ('pending', 'placed', 'accepted', 'cooking')",
                [$now, $now, $now, $orderId]
            );

            if (!$ok) {
                throw new RuntimeException('Unable to update kitchen items.');
            }

            if (!$this->updateOrderSummaryStatus($orderId, 'preparing')) {
                throw new RuntimeException('Unable to update order status.');
            }

            $this->pushRealtimeEvent(
                $brandId,
                $branchId,
                'kitchen.order.preparing',
                'order',
                $orderId,
                [
                    'order_id' => $orderId,
                    'table_id' => (string)($order['table_id'] ?? ''),
                    'user_id'  => $userId,
                ]
            );

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollback();
            error_log('RestKitchenModel::startPreparing failed: ' . $e->getMessage());
            return false;
        }
    }

    public function markReady(string $brandId, string $branchId, string $orderId, string $userId = ''): bool
    {
        $order = $this->getOrderForBranch($brandId, $branchId, $orderId);
        if (!$order) {
            return false;
        }

        $this->begin();

        try {
            $now = $this->now();

            $ok = $this->execute(
                "UPDATE order_items
                 SET status = 'ready',
                     status_changed_at = ?,
                     updated_at = ?
                 WHERE order_id = ?
                   AND status IN ('pending', 'placed', 'accepted', 'preparing', 'cooking')",
                [$now, $now, $orderId]
            );

            if (!$ok) {
                throw new RuntimeException('Unable to update kitchen items.');
            }

            if (!$this->updateOrderSummaryStatus($orderId, 'ready')) {
                throw new RuntimeException('Unable to update order status.');
            }

            $this->pushRealtimeEvent(
                $brandId,
                $branchId,
                'kitchen.order.ready',
                'order',
                $orderId,
                [
                    'order_id' => $orderId,
                    'table_id' => (string)($order['table_id'] ?? ''),
                    'user_id'  => $userId,
                ]
            );

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollback();
            error_log('RestKitchenModel::markReady failed: ' . $e->getMessage());
            return false;
        }
    }

    public function callWaiter(string $brandId, string $branchId, string $orderId, string $userId = ''): bool
    {
        $order = $this->getOrderForBranch($brandId, $branchId, $orderId);
        if (!$order) {
            return false;
        }

        if ($this->hasOpenPickupRequest($orderId)) {
            return true;
        }

        if (!$this->tableExists('service_requests')) {
            return false;
        }

        $requestId = $this->uuid();
        $now = $this->now();
        $message = 'Order is ready for pickup from kitchen.';
        $tableId = (string)($order['table_id'] ?? '');

        $ok = $this->execute(
            "INSERT INTO service_requests (
                id, brand_id, branch_id, table_id, order_id,
                request_type, message, status, requested_at, created_at
             ) VALUES (?, ?, ?, ?, ?, 'pickup', ?, 'pending', ?, ?)",
            [$requestId, $brandId, $branchId, $tableId, $orderId, $message, $now, $now]
        );

        if ($ok) {
            $this->pushRealtimeEvent(
                $brandId,
                $branchId,
                'kitchen.waiter_called',
                'service_request',
                $requestId,
                [
                    'order_id'      => $orderId,
                    'table_id'      => $tableId,
                    'request_type'  => 'pickup',
                    'user_id'       => $userId,
                ]
            );
        }

        return $ok;
    }

    public function getKitchenPageData(string $brandId, string $branchId, string $userId): array
    {
        $brand = $this->getBrand($brandId) ?? [];
        $branch = $this->getBranch($brandId, $branchId) ?? [];
        $snapshot = $this->buildKitchenSnapshot($brandId, $branchId, $userId) ?? [];

        return [
            'brandId'       => $brandId,
            'branchId'      => $branchId,
            'userId'        => $userId,
            'brand'         => $brand,
            'branch'        => $branch,
            'snapshot'      => $snapshot,
            'summary'       => $snapshot['summary'] ?? [],
            'stations'      => $snapshot['stations'] ?? [],
            'orders'        => $snapshot['orders'] ?? [],
            'selectedOrder' => $snapshot['selected_order'] ?? null,
            'context'       => $snapshot['context'] ?? [
                'kitchen_name' => 'Central Kitchen',
                'branch_name'  => (string)($branch['name'] ?? 'Branch'),
                'shift_name'   => 'Live Queue',
            ],
        ];
    }
}