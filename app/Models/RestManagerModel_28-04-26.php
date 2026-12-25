<?php
declare(strict_types=1);

namespace App\Models;

use RuntimeException;
use Throwable;

final class RestManagerModel extends RestBaseModel
{
    protected string $defaultBrandId  = '00000000-0000-0000-0000-000000000001';
    protected string $defaultBranchId = '00000000-0000-0000-0000-000000000101';
    protected string $defaultUserId   = '00000000-0000-0000-0000-000000001003';

    public function entityIdOrNull(?string $value): ?string
    {
        $value = strtolower(trim((string) $value));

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

    public function normalizeCsvList($value): array
    {
        if (is_array($value)) {
            $items = array_map(static function ($item): string {
                return trim((string) $item);
            }, $value);

            $items = array_filter($items, static function (string $item): bool {
                return $item !== '';
            });

            return array_values(array_unique($items));
        }

        $raw = trim((string) $value);
        if ($raw === '') {
            return [];
        }

        $items = array_map('trim', explode(',', $raw));
        $items = array_filter($items, static function (string $item): bool {
            return $item !== '';
        });

        return array_values(array_unique($items));
    }

    public function statusToBoolString(string $status): string
    {
        $status = strtolower(trim($status));

        return in_array($status, ['1', 'true', 'active', 'available', 'open', 'in_stock', 'resolved', 'paid'], true)
            ? '1'
            : '0';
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

    protected function elapsedLabel(?string $datetime): string
    {
        $datetime = trim((string) $datetime);
        if ($datetime === '') {
            return 'Now';
        }

        $timestamp = strtotime($datetime);
        if ($timestamp === false) {
            return 'Now';
        }

        $diff = max(0, time() - $timestamp);

        if ($diff < 60) {
            return 'Now';
        }

        $minutes = (int) floor($diff / 60);
        if ($minutes < 60) {
            return $minutes . ' min';
        }

        $hours = (int) floor($minutes / 60);
        $rem = $minutes % 60;

        return $rem === 0 ? ($hours . ' hr') : ($hours . ' hr ' . $rem . ' min');
    }

    protected function safeRole(string $role): string
    {
        $role = strtolower(trim($role));
        $allowed = ['manager', 'waiter', 'kitchen', 'cashier', 'staff'];

        return in_array($role, $allowed, true) ? $role : 'waiter';
    }

    protected function safeItemType(string $itemType): string
    {
        $itemType = strtolower(trim($itemType));
        $allowed = ['food', 'beverage', 'drink', 'addon', 'combo', 'other'];

        return in_array($itemType, $allowed, true) ? $itemType : 'food';
    }

    protected function safeStockStatus(string $stockStatus): string
    {
        $stockStatus = strtolower(trim($stockStatus));
        $allowed = ['in_stock', 'low_stock', 'out_of_stock'];

        return in_array($stockStatus, $allowed, true) ? $stockStatus : 'in_stock';
    }

    protected function safeTableStatus(string $status): string
    {
        $status = strtolower(trim($status));
        $allowed = ['available', 'occupied', 'reserved', 'payment', 'blocked', 'maintenance'];

        return in_array($status, $allowed, true) ? $status : 'available';
    }

    protected function safeOrderStatus(string $status): string
    {
        $status = strtolower(trim($status));
        $allowed = ['new', 'placed', 'accepted', 'preparing', 'ready', 'served', 'billing', 'paid', 'closed', 'cancelled'];

        return in_array($status, $allowed, true) ? $status : 'new';
    }

    protected function safeRequestStatus(string $status): string
    {
        $status = strtolower(trim($status));
        $allowed = ['pending', 'accepted', 'in_progress', 'resolved', 'rejected'];

        return in_array($status, $allowed, true) ? $status : 'resolved';
    }

    protected function boolToInt($value, int $default = 0): int
    {
        if ($value === null || $value === '') {
            return $default;
        }

        if (is_bool($value)) {
            return $value ? 1 : 0;
        }

        $raw = strtolower(trim((string) $value));

        return in_array($raw, ['1', 'true', 'yes', 'on', 'active'], true) ? 1 : 0;
    }

    protected function jsonEncode($value): ?string
    {
        if ($value === null) {
            return null;
        }

        $json = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $json === false ? null : $json;
    }

    protected function firstExistingTable(array $tables): ?string
    {
        foreach ($tables as $table) {
            if ($this->tableExists($table)) {
                return $table;
            }
        }

        return null;
    }

    protected function branchExists(string $brandId, string $branchId): bool
    {
        if (!$this->tableExists('branches')) {
            return true;
        }

        $row = $this->one(
            "SELECT id
             FROM branches
             WHERE id = ?
               AND brand_id = ?
             LIMIT 1",
            [$branchId, $brandId]
        );

        return $row !== null;
    }

    protected function emailExists(string $brandId, string $email, string $ignoreUserId = ''): bool
    {
        if (!$this->tableExists('users')) {
            return false;
        }

        $sql = "
            SELECT id
            FROM users
            WHERE brand_id = ?
              AND email = ?
              " . ($ignoreUserId !== '' ? "AND id <> ?" : "") . "
            LIMIT 1
        ";

        $row = $ignoreUserId !== ''
            ? $this->one($sql, [$brandId, $email, $ignoreUserId])
            : $this->one($sql, [$brandId, $email]);

        return $row !== null;
    }

    protected function parsePermissionsJson(string $json): array
    {
        $json = trim($json);
        if ($json === '') {
            return [];
        }

        $decoded = json_decode($json, true);

        return is_array($decoded) ? $decoded : [];
    }

    protected function resolveCategoryId(string $brandId, string $branchId, array $payload): string
    {
        $categoryId = trim((string) ($payload['category_id'] ?? ''));
        if ($categoryId !== '') {
            return $categoryId;
        }

        $categoryName = trim((string) ($payload['category_name'] ?? $payload['category'] ?? ''));
        if ($categoryName === '' || !$this->tableExists('menu_categories')) {
            return '';
        }

        $existing = $this->one(
            "SELECT id
             FROM menu_categories
             WHERE brand_id = ?
               AND branch_id = ?
               AND name = ?
             LIMIT 1",
            [$brandId, $branchId, $categoryName]
        );

        if ($existing) {
            return (string) ($existing['id'] ?? '');
        }

        $newId = $this->uuid();

        $this->execute(
            "INSERT INTO menu_categories (
                id, brand_id, branch_id, name, description, sort_order, is_active, created_at
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $newId,
                $brandId,
                $branchId,
                $categoryName,
                '',
                999,
                1,
                $this->now(),
            ]
        );

        return $newId;
    }

    protected function extractTableNumber(string $tableCode): string
    {
        if (preg_match('/(\d+)/', $tableCode, $matches) === 1) {
            return (string) $matches[1];
        }

        return $tableCode;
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

        return $this->execute(
            "INSERT INTO realtime_events (
                brand_id, branch_id, event_type, entity_type, entity_id, payload_json, created_at, is_published
             ) VALUES (?, ?, ?, ?, ?, ?, ?, 0)",
            [
                $brandId,
                $branchId,
                $eventType,
                $entityType,
                $entityId,
                $this->jsonEncode($payload),
                $this->now(),
            ]
        );
    }

    protected function auditLog(
        ?string $brandId,
        ?string $branchId,
        ?string $userId,
        string $entityType,
        ?string $entityId,
        string $action,
        $oldData = null,
        $newData = null
    ): void {
        if (!$this->tableExists('audit_logs')) {
            return;
        }

        $columns = [
            'id',
            'brand_id',
            'branch_id',
            'user_id',
            'module',
            'entity_type',
            'entity_id',
            'action',
            'old_data_json',
            'new_data_json',
            'created_at',
        ];

        $values = [
            $this->uuid(),
            $brandId,
            $branchId,
            $userId,
            'manager',
            $entityType,
            $entityId,
            $action,
            $this->jsonEncode($oldData),
            $this->jsonEncode($newData),
            $this->now(),
        ];

        if ($this->columnExists('audit_logs', 'ip_address')) {
            $columns[] = 'ip_address';
            $values[] = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        }

        if ($this->columnExists('audit_logs', 'user_agent')) {
            $columns[] = 'user_agent';
            $values[] = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        }

        $placeholders = implode(', ', array_fill(0, count($columns), '?'));

        $this->execute(
            "INSERT INTO audit_logs (" . implode(', ', $columns) . ")
             VALUES ({$placeholders})",
            $values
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

    protected function branchContext(string $brandId, string $branchId, string $userId = ''): array
    {
        $context = [
            'brand_name'       => 'Restaurant',
            'brand_logo'       => '',
            'brand_favicon'    => '',
            'currency'         => 'INR',
            'branch_name'      => 'Main Branch',
            'branch_code'      => '',
            'branch_address'   => '',
            'branch_city'      => '',
            'branch_state'     => '',
            'branch_pincode'   => '',
            'branch_phone'     => '',
            'branch_email'     => '',
            'branch_status'    => 'active',
            'branch_opens_at'  => '',
            'branch_closes_at' => '',
            'tax_number'       => '',
            'manager_name'     => 'Branch Manager',
            'manager_role'     => 'manager',
            'manager_email'    => '',
            'manager_phone'    => '',
        ];

        if ($this->tableExists('brands')) {
            $brand = $this->one(
                "SELECT name, logo, favicon, currency
                 FROM brands
                 WHERE id = ?
                 LIMIT 1",
                [$brandId]
            );

            if ($brand) {
                $context['brand_name']    = (string) ($brand['name'] ?? $context['brand_name']);
                $context['brand_logo']    = (string) ($brand['logo'] ?? '');
                $context['brand_favicon'] = (string) ($brand['favicon'] ?? '');
                $context['currency']      = (string) ($brand['currency'] ?? 'INR');
            }
        }

        if ($this->tableExists('branches')) {
            $branch = $this->one(
                "SELECT
                    name,
                    code,
                    address,
                    city,
                    state,
                    pincode,
                    phone,
                    email,
                    status,
                    opens_at,
                    closes_at,
                    tax_number
                 FROM branches
                 WHERE id = ?
                   AND brand_id = ?
                 LIMIT 1",
                [$branchId, $brandId]
            );

            if ($branch) {
                $context['branch_name']      = (string) ($branch['name'] ?? $context['branch_name']);
                $context['branch_code']      = (string) ($branch['code'] ?? '');
                $context['branch_address']   = (string) ($branch['address'] ?? '');
                $context['branch_city']      = (string) ($branch['city'] ?? '');
                $context['branch_state']     = (string) ($branch['state'] ?? '');
                $context['branch_pincode']   = (string) ($branch['pincode'] ?? '');
                $context['branch_phone']     = (string) ($branch['phone'] ?? '');
                $context['branch_email']     = (string) ($branch['email'] ?? '');
                $context['branch_status']    = (string) ($branch['status'] ?? 'active');
                $context['branch_opens_at']  = (string) ($branch['opens_at'] ?? '');
                $context['branch_closes_at'] = (string) ($branch['closes_at'] ?? '');
                $context['tax_number']       = (string) ($branch['tax_number'] ?? '');
            }
        }

        if ($this->tableExists('users') && $this->tableExists('user_access')) {
            if ($userId !== '') {
                $manager = $this->one(
                    "SELECT
                        u.full_name,
                        u.email,
                        u.phone,
                        ua.role_at_branch
                     FROM users u
                     INNER JOIN user_access ua
                        ON ua.user_id = u.id
                       AND ua.branch_id = ?
                     WHERE u.id = ?
                       AND u.brand_id = ?
                     LIMIT 1",
                    [$branchId, $userId, $brandId]
                );

                if ($manager) {
                    $context['manager_name']  = (string) ($manager['full_name'] ?? $context['manager_name']);
                    $context['manager_email'] = (string) ($manager['email'] ?? '');
                    $context['manager_phone'] = (string) ($manager['phone'] ?? '');
                    $context['manager_role']  = (string) ($manager['role_at_branch'] ?? 'manager');
                }
            }

            if ($context['manager_name'] === 'Branch Manager') {
                $manager = $this->one(
                    "SELECT
                        u.full_name,
                        u.email,
                        u.phone,
                        ua.role_at_branch
                     FROM users u
                     INNER JOIN user_access ua
                        ON ua.user_id = u.id
                       AND ua.branch_id = ?
                     WHERE u.brand_id = ?
                       AND ua.role_at_branch = 'manager'
                     ORDER BY u.full_name ASC
                     LIMIT 1",
                    [$branchId, $brandId]
                );

                if ($manager) {
                    $context['manager_name']  = (string) ($manager['full_name'] ?? $context['manager_name']);
                    $context['manager_email'] = (string) ($manager['email'] ?? '');
                    $context['manager_phone'] = (string) ($manager['phone'] ?? '');
                    $context['manager_role']  = (string) ($manager['role_at_branch'] ?? 'manager');
                }
            }
        }

        return $context;
    }

    public function getManagerPageData(string $brandId, string $branchId, string $userId = ''): array
    {
        $brandId  = $this->normalizeEntityIdOrDefault($brandId, $this->defaultBrandId);
        $branchId = $this->normalizeEntityIdOrDefault($branchId, $this->defaultBranchId);
        $userId   = $this->normalizeEntityIdOrDefault($userId, $this->defaultUserId);

        return [
            'brandId'  => $brandId,
            'branchId' => $branchId,
            'userId'   => $userId,
            'brand'    => $this->getBrand($brandId) ?? [],
            'branch'   => $this->getBranch($brandId, $branchId) ?? [],
            'snapshot' => $this->buildDashboardSnapshot($brandId, $branchId, $userId) ?? [],
        ];
    }

    public function buildDashboardSnapshot(string $brandId, string $branchId, string $userId = ''): ?array
    {
        if (!$this->branchExists($brandId, $branchId)) {
            return null;
        }

        $context         = $this->branchContext($brandId, $branchId, $userId);
        $liveOrders      = $this->liveOrders($brandId, $branchId);
        $openBills       = $this->openBills($brandId, $branchId);
        $staff           = $this->staffList($brandId, $branchId);
        $menuItems       = $this->menuItems($brandId, $branchId);
        $tables          = $this->tableList($brandId, $branchId);
        $serviceRequests = $this->serviceRequests($brandId, $branchId);
        $alerts          = $this->alerts($brandId, $branchId);
        $kitchenBoard    = $this->kitchenBoard($brandId, $branchId);
        $waiterBoard     = $this->waiterBoard($brandId, $branchId);
        $recentActivity  = $this->recentActivity($brandId, $branchId);
        $topItems        = $this->topItems($brandId, $branchId);
        $revenueChart    = $this->revenueChart($brandId, $branchId);

        $tableOrderMap = [];
        foreach ($liveOrders as $order) {
            $code = (string) ($order['table_code'] ?? '');
            if ($code !== '' && !isset($tableOrderMap[$code])) {
                $tableOrderMap[$code] = (string) ($order['order_number'] ?? '-');
            }
        }

        $tableBillMap = [];
        foreach ($openBills as $bill) {
            $code = (string) ($bill['table_code'] ?? '');
            if ($code !== '' && !isset($tableBillMap[$code])) {
                $tableBillMap[$code] = (string) ($bill['bill_number'] ?? '-');
            }
        }

        foreach ($tables as &$table) {
            $code = (string) ($table['table_code'] ?? '');
            $table['order_number'] = $tableOrderMap[$code] ?? '-';
            $table['bill_number']  = $tableBillMap[$code] ?? '-';
        }
        unset($table);

        return [
            'context' => $context,
            'summary' => [
                'today_orders'      => $this->todayOrdersCount($brandId, $branchId),
                'live_orders'       => count($liveOrders),
                'open_bills'        => count($openBills),
                'today_revenue'     => $this->todayRevenueTotal($brandId, $branchId),
                'staff_count'       => count($staff),
                'active_menu_items' => count(array_filter($menuItems, static function (array $item): bool {
                    return (string) ($item['is_available'] ?? '1') === '1';
                })),
                'active_tables'     => count($tables),
                'pending_requests'  => count(array_filter($serviceRequests, static function (array $item): bool {
                    return in_array((string) ($item['status'] ?? 'pending'), ['pending', 'new', 'open', 'accepted', 'in_progress'], true);
                })) + count($alerts),
                'kitchen_queue'     => count($kitchenBoard),
                'active_waiters'    => count(array_filter($waiterBoard, static function (array $item): bool {
                    return (string) ($item['status'] ?? 'inactive') === 'active';
                })),
            ],
            'live_orders'      => $liveOrders,
            'open_bills'       => $openBills,
            'staff'            => $staff,
            'menu_items'       => $menuItems,
            'tables'           => $tables,
            'service_requests' => $serviceRequests,
            'alerts'           => $alerts,
            'kitchen_board'    => $kitchenBoard,
            'waiter_board'     => $waiterBoard,
            'recent_activity'  => $recentActivity,
            'top_items'        => $topItems,
            'revenue_chart'    => $revenueChart,
            'server_time'      => $this->now(),
        ];
    }

    protected function tableList(string $brandId, string $branchId): array
    {
        $tableName = $this->firstExistingTable(['tables', 'restaurant_tables']);
        if ($tableName === null) {
            return [];
        }

        $codeColumn = $this->columnExists($tableName, 'table_code') ? 'table_code' : 'id';

        if ($this->columnExists($tableName, 'table_number')) {
            $nameColumn = 'table_number';
        } elseif ($this->columnExists($tableName, 'table_code')) {
            $nameColumn = 'table_code';
        } else {
            $nameColumn = 'id';
        }

        $rows = $this->all(
            "SELECT
                id,
                {$codeColumn} AS table_code,
                {$nameColumn} AS table_name,
                " . ($this->columnExists($tableName, 'status') ? 'status' : "'available'") . " AS status,
                " . ($this->columnExists($tableName, 'capacity') ? 'capacity' : '0') . " AS capacity,
                " . ($this->columnExists($tableName, 'current_order_id') ? 'current_order_id' : "''") . " AS current_order_id,
                " . ($this->columnExists($tableName, 'current_bill_id') ? 'current_bill_id' : "''") . " AS current_bill_id,
                " . ($this->columnExists($tableName, 'status_updated_at') ? 'status_updated_at' : "''") . " AS status_updated_at,
                " . ($this->columnExists($tableName, 'updated_at') ? 'updated_at' : "''") . " AS updated_at,
                " . ($this->columnExists($tableName, 'shape') ? 'shape' : "''") . " AS shape,
                '' AS label,
                '' AS zone,
                '' AS area_name
             FROM {$tableName}
             WHERE branch_id = ?
             ORDER BY {$nameColumn} ASC, id ASC",
            [$branchId]
        );

        return array_map(function (array $row): array {
            $status = (string) ($row['status'] ?? 'available');

            return [
                'id'               => (string) ($row['id'] ?? ''),
                'table_id'         => (string) ($row['id'] ?? ''),
                'table_code'       => (string) ($row['table_code'] ?? ''),
                'table_name'       => (string) ($row['table_name'] ?? ''),
                'status'           => $status,
                'occupancy_status' => $status,
                'capacity'         => (string) ($row['capacity'] ?? '0'),
                'label'            => '',
                'zone'             => '',
                'area_name'        => '',
                'section_name'     => '',
                'shape'            => (string) ($row['shape'] ?? ''),
                'current_order_id' => (string) ($row['current_order_id'] ?? ''),
                'current_bill_id'  => (string) ($row['current_bill_id'] ?? ''),
                'order_number'     => '-',
                'bill_number'      => '-',
            ];
        }, $rows);
    }

    protected function orderItemsMap(string $brandId, string $branchId): array
    {
        if (!$this->tableExists('orders') || !$this->tableExists('order_items')) {
            return [];
        }

        $rows = $this->all(
            "SELECT
                oi.order_id,
                COALESCE(oi.item_name_snapshot, mi.name, 'Item') AS item_name,
                COALESCE(oi.quantity, 0) AS qty_value,
                COALESCE(oi.status, 'placed') AS status,
                COALESCE(oi.special_instructions, '') AS note
             FROM order_items oi
             INNER JOIN orders o
                ON o.id = oi.order_id
             LEFT JOIN menu_items mi
                ON mi.id = oi.menu_item_id
             WHERE o.brand_id = ?
               AND o.branch_id = ?
             ORDER BY oi.created_at ASC, oi.id ASC",
            [$brandId, $branchId]
        );

        $map = [];
        foreach ($rows as $row) {
            $orderId = (string) ($row['order_id'] ?? '');
            if ($orderId === '') {
                continue;
            }

            $map[$orderId][] = [
                'name'   => (string) ($row['item_name'] ?? 'Item'),
                'qty'    => (int) ($row['qty_value'] ?? 0),
                'status' => (string) ($row['status'] ?? 'placed'),
                'note'   => (string) ($row['note'] ?? ''),
            ];
        }

        return $map;
    }

    protected function liveOrders(string $brandId, string $branchId): array
    {
        if (!$this->tableExists('orders')) {
            return [];
        }

        $tablesTable = $this->firstExistingTable(['tables', 'restaurant_tables']);
        $tableCodeExpr = "'Table'";
        $join = '';

        if ($tablesTable !== null) {
            $tableCodeColumn = $this->columnExists($tablesTable, 'table_code') ? 'table_code' : 'id';
            $tableCodeExpr = 't.' . $tableCodeColumn;
            $join = "LEFT JOIN {$tablesTable} t ON t.id = o.table_id";
        }

        $rows = $this->all(
            "SELECT
                o.id,
                COALESCE(o.order_number, o.id) AS order_number,
                COALESCE(o.status, 'new') AS status,
                COALESCE(o.customer_count, 0) AS customer_count,
                COALESCE(o.grand_total, 0) AS grand_total,
                COALESCE(o.created_at, o.updated_at) AS created_at,
                {$tableCodeExpr} AS table_code
             FROM orders o
             {$join}
             WHERE o.brand_id = ?
               AND o.branch_id = ?
               AND COALESCE(o.is_active, 1) = 1
               AND COALESCE(o.status, 'new') NOT IN ('closed', 'paid', 'cancelled')
             ORDER BY COALESCE(o.created_at, o.updated_at) DESC, o.id DESC
             LIMIT 50",
            [$brandId, $branchId]
        );

        $itemsMap = $this->orderItemsMap($brandId, $branchId);

        return array_map(function (array $row) use ($itemsMap): array {
            $orderId = (string) ($row['id'] ?? '');
            $items = $itemsMap[$orderId] ?? [];

            return [
                'order_id'       => $orderId,
                'order_number'   => (string) ($row['order_number'] ?? ('#' . substr($orderId, 0, 8))),
                'table_code'     => (string) ($row['table_code'] ?? 'Table'),
                'status'         => (string) ($row['status'] ?? 'new'),
                'status_label'   => ucfirst((string) ($row['status'] ?? 'new')),
                'customer_count' => (int) ($row['customer_count'] ?? 0),
                'grand_total'    => (float) ($row['grand_total'] ?? 0),
                'created_at'     => (string) ($row['created_at'] ?? ''),
                'elapsed'        => $this->elapsedLabel((string) ($row['created_at'] ?? '')),
                'items'          => $items,
                'items_count'    => array_reduce($items, static function (int $carry, array $item): int {
                    return $carry + (int) ($item['qty'] ?? 0);
                }, 0),
                'waiter_name'    => '-',
            ];
        }, $rows);
    }

    protected function openBills(string $brandId, string $branchId): array
    {
        if (!$this->tableExists('bills')) {
            return [];
        }

        $tablesTable = $this->firstExistingTable(['tables', 'restaurant_tables']);
        $tableCodeExpr = "'Table'";
        $join = '';

        if ($tablesTable !== null) {
            $tableCodeColumn = $this->columnExists($tablesTable, 'table_code') ? 'table_code' : 'id';
            $tableCodeExpr = 't.' . $tableCodeColumn;
            $join = "LEFT JOIN {$tablesTable} t ON t.id = b.table_id";
        }

        $rows = $this->all(
            "SELECT
                b.id,
                COALESCE(b.bill_number, b.id) AS bill_number,
                COALESCE(b.order_id, '') AS order_id,
                COALESCE(b.bill_status, 'generated') AS bill_status,
                COALESCE(b.payment_status, 'unpaid') AS payment_status,
                COALESCE(b.subtotal, 0) AS subtotal,
                COALESCE(b.tax_amount, 0) AS tax_amount,
                COALESCE(b.total_amount, 0) AS total_amount,
                COALESCE(b.generated_at, b.created_at, b.updated_at) AS event_time,
                {$tableCodeExpr} AS table_code
             FROM bills b
             {$join}
             WHERE b.brand_id = ?
               AND b.branch_id = ?
               AND (
                    COALESCE(b.payment_status, 'unpaid') IN ('unpaid', 'partial')
                    OR COALESCE(b.bill_status, 'generated') IN ('generated', 'open', 'pending')
               )
             ORDER BY event_time DESC, b.id DESC
             LIMIT 30",
            [$brandId, $branchId]
        );

        return array_map(static function (array $row): array {
            $paymentStatus = (string) ($row['payment_status'] ?? 'unpaid');
            $billStatus = (string) ($row['bill_status'] ?? 'generated');
            $displayStatus = $paymentStatus === 'paid' ? 'paid' : $billStatus;

            return [
                'bill_id'          => (string) ($row['id'] ?? ''),
                'bill_number'      => (string) ($row['bill_number'] ?? '#BILL'),
                'order_id'         => (string) ($row['order_id'] ?? ''),
                'order_code'       => (string) ($row['order_id'] ?? ''),
                'table_code'       => (string) ($row['table_code'] ?? 'Table'),
                'status'           => $displayStatus,
                'status_label'     => ucfirst($displayStatus),
                'bill_status'      => $billStatus,
                'payment_status'   => $paymentStatus,
                'subtotal'         => (float) ($row['subtotal'] ?? 0),
                'tax_amount'       => (float) ($row['tax_amount'] ?? 0),
                'grand_total'      => (float) ($row['total_amount'] ?? 0),
                'payable_amount'   => (float) ($row['total_amount'] ?? 0),
                'created_at_label' => (string) ($row['event_time'] ?? ''),
                'updated_at'       => (string) ($row['event_time'] ?? ''),
                'generated_at'     => (string) ($row['event_time'] ?? ''),
            ];
        }, $rows);
    }

    protected function staffList(string $brandId, string $branchId): array
    {
        if (!$this->tableExists('users') || !$this->tableExists('user_access')) {
            return [];
        }

        $rows = $this->all(
            "SELECT
                u.id,
                COALESCE(u.default_branch_id, '') AS default_branch_id,
                u.full_name,
                COALESCE(u.email, '') AS email,
                COALESCE(u.phone, '') AS phone,
                COALESCE(u.employee_code, '') AS employee_code,
                COALESCE(u.role_type, ua.role_at_branch, 'waiter') AS role_type,
                COALESCE(u.status, 'active') AS user_status,
                COALESCE(u.is_active, 1) AS is_active,
                COALESCE(ua.role_at_branch, 'waiter') AS role_at_branch,
                COALESCE(ua.assigned_table_codes, '') AS assigned_table_codes,
                COALESCE(ua.permissions_json, '') AS permissions_json,
                COALESCE(ua.shift_start_time, '') AS shift_start_time,
                COALESCE(ua.shift_end_time, '') AS shift_end_time,
                COALESCE(ua.access_status, 'active') AS access_status
             FROM users u
             INNER JOIN user_access ua
                ON ua.user_id = u.id
               AND ua.branch_id = ?
             WHERE u.brand_id = ?
             ORDER BY u.full_name ASC",
            [$branchId, $brandId]
        );

        return array_map(function (array $row): array {
            $codes = $this->normalizeCsvList((string) ($row['assigned_table_codes'] ?? ''));
            $permissions = $this->parsePermissionsJson((string) ($row['permissions_json'] ?? ''));

            return [
                'id'                         => (string) ($row['id'] ?? ''),
                'user_id'                    => (string) ($row['id'] ?? ''),
                'default_branch_id'          => (string) ($row['default_branch_id'] ?? ''),
                'full_name'                  => (string) ($row['full_name'] ?? 'Staff'),
                'name'                       => (string) ($row['full_name'] ?? 'Staff'),
                'email'                      => (string) ($row['email'] ?? ''),
                'phone'                      => (string) ($row['phone'] ?? ''),
                'employee_code'              => (string) ($row['employee_code'] ?? ''),
                'role_type'                  => (string) ($row['role_type'] ?? 'waiter'),
                'role_at_branch'             => (string) ($row['role_at_branch'] ?? 'waiter'),
                'designation'                => (string) ($row['role_at_branch'] ?? 'waiter'),
                'is_active'                  => (string) ($row['is_active'] ?? '1'),
                'user_status'                => (string) ($row['user_status'] ?? 'active'),
                'access_status'              => (string) ($row['access_status'] ?? 'active'),
                'assigned_table_codes'       => $codes,
                'assigned_table_codes_label' => !empty($codes) ? implode(', ', $codes) : 'All',
                'permissions'                => $permissions,
                'permissions_json'           => (string) ($row['permissions_json'] ?? ''),
                'shift_start_time'           => (string) ($row['shift_start_time'] ?? ''),
                'shift_end_time'             => (string) ($row['shift_end_time'] ?? ''),
            ];
        }, $rows);
    }

    protected function menuItems(string $brandId, string $branchId): array
    {
        if (!$this->tableExists('menu_items')) {
            return [];
        }

        $joinCategory = $this->tableExists('menu_categories')
            ? "LEFT JOIN menu_categories mc ON mc.id = mi.category_id"
            : '';

        $joinBranchMenu = $this->tableExists('branch_menu_items')
            ? "LEFT JOIN branch_menu_items bmi
                    ON bmi.menu_item_id = mi.id
                   AND bmi.branch_id = ?"
            : '';

        $sql = "
            SELECT
                mi.id,
                COALESCE(mi.category_id, '') AS category_id,
                COALESCE(mi.default_kitchen_station_id, '') AS default_kitchen_station_id,
                COALESCE(mi.name, '') AS name,
                COALESCE(mi.description, '') AS description,
                COALESCE(mi.image_url, '') AS image_url,
                COALESCE(mi.video_url, '') AS video_url,
                COALESCE(mi.video_type, '') AS video_type,
                COALESCE(mi.item_type, 'food') AS item_type,
                COALESCE(mi.sku, '') AS sku,
                COALESCE(mi.base_price, 0) AS base_price,
                COALESCE(mi.tax_rate, 0) AS tax_rate,
                COALESCE(mi.preparation_time_mins, 0) AS preparation_time_mins,
                COALESCE(mi.is_veg, 0) AS is_veg,
                COALESCE(mi.is_vegan, 0) AS is_vegan,
                COALESCE(mi.is_spicy, 0) AS is_spicy,
                COALESCE(mi.is_available, 1) AS master_is_available,
                " . ($this->tableExists('menu_categories') ? "COALESCE(mc.name, 'General')" : "'General'") . " AS category_name,
                " . ($this->tableExists('branch_menu_items') ? "COALESCE(bmi.id, '')" : "''") . " AS branch_menu_item_id,
                " . ($this->tableExists('branch_menu_items') ? "COALESCE(bmi.selling_price, mi.base_price, 0)" : "COALESCE(mi.base_price, 0)") . " AS selling_price,
                " . ($this->tableExists('branch_menu_items') ? "COALESCE(bmi.is_available, mi.is_available, 1)" : "COALESCE(mi.is_available, 1)") . " AS is_available,
                " . ($this->tableExists('branch_menu_items') ? "COALESCE(bmi.stock_status, 'in_stock')" : "'in_stock'") . " AS stock_status,
                " . ($this->tableExists('branch_menu_items') ? "COALESCE(bmi.available_from, '')" : "''") . " AS available_from,
                " . ($this->tableExists('branch_menu_items') ? "COALESCE(bmi.available_to, '')" : "''") . " AS available_to
            FROM menu_items mi
            {$joinCategory}
            {$joinBranchMenu}
            WHERE mi.brand_id = ?
            ORDER BY category_name ASC, mi.name ASC
        ";

        $rows = $this->tableExists('branch_menu_items')
            ? $this->all($sql, [$branchId, $brandId])
            : $this->all($sql, [$brandId]);

        return array_map(static function (array $row): array {
            return [
                'id'                         => (string) ($row['id'] ?? ''),
                'menu_id'                    => (string) ($row['id'] ?? ''),
                'branch_menu_item_id'        => (string) ($row['branch_menu_item_id'] ?? ''),
                'category_id'                => (string) ($row['category_id'] ?? ''),
                'category_name'              => (string) ($row['category_name'] ?? 'General'),
                'default_kitchen_station_id' => (string) ($row['default_kitchen_station_id'] ?? ''),
                'name'                       => (string) ($row['name'] ?? 'Menu Item'),
                'item_name'                  => (string) ($row['name'] ?? 'Menu Item'),
                'sku'                        => (string) ($row['sku'] ?? ''),
                'description'                => (string) ($row['description'] ?? ''),
                'image_url'                  => (string) ($row['image_url'] ?? ''),
                'video_url'                  => (string) ($row['video_url'] ?? ''),
                'video_type'                 => (string) ($row['video_type'] ?? ''),
                'item_type'                  => (string) ($row['item_type'] ?? 'food'),
                'food_type'                  => (string) ($row['item_type'] ?? 'food'),
                'price'                      => (float) ($row['selling_price'] ?? 0),
                'selling_price'              => (float) ($row['selling_price'] ?? 0),
                'base_price'                 => (float) ($row['base_price'] ?? 0),
                'tax_rate'                   => (float) ($row['tax_rate'] ?? 0),
                'preparation_time_mins'      => (int) ($row['preparation_time_mins'] ?? 0),
                'is_veg'                     => (string) ($row['is_veg'] ?? '0'),
                'is_vegan'                   => (string) ($row['is_vegan'] ?? '0'),
                'is_spicy'                   => (string) ($row['is_spicy'] ?? '0'),
                'is_available'               => (string) ($row['is_available'] ?? '1'),
                'is_active'                  => (string) ($row['is_available'] ?? '1'),
                'stock_status'               => (string) ($row['stock_status'] ?? 'in_stock'),
                'available_from'             => (string) ($row['available_from'] ?? ''),
                'available_to'               => (string) ($row['available_to'] ?? ''),
            ];
        }, $rows);
    }

    protected function serviceRequests(string $brandId, string $branchId): array
    {
        if (!$this->tableExists('service_requests')) {
            return [];
        }

        $tablesTable = $this->firstExistingTable(['tables', 'restaurant_tables']);
        $tableCodeExpr = "'-'";
        $join = '';

        if ($tablesTable !== null) {
            $tableCodeColumn = $this->columnExists($tablesTable, 'table_code') ? 'table_code' : 'id';
            $tableCodeExpr = 't.' . $tableCodeColumn;
            $join = "LEFT JOIN {$tablesTable} t ON t.id = sr.table_id";
        }

        $eventTimeExpr = "COALESCE(sr.requested_at, sr.resolved_at, sr.acknowledged_at, sr.created_at)";

        $rows = $this->all(
            "SELECT
                sr.id,
                COALESCE(sr.order_id, '') AS order_id,
                COALESCE(sr.request_type, 'service') AS request_type,
                COALESCE(sr.status, 'pending') AS status,
                COALESCE(sr.message, '') AS message,
                {$eventTimeExpr} AS created_at,
                {$tableCodeExpr} AS table_code
             FROM service_requests sr
             {$join}
             WHERE sr.brand_id = ?
               AND sr.branch_id = ?
             ORDER BY {$eventTimeExpr} DESC, sr.id DESC
             LIMIT 20",
            [$brandId, $branchId]
        );

        return array_map(function (array $row): array {
            $createdAt = (string) ($row['created_at'] ?? '');

            return [
                'id'               => (string) ($row['id'] ?? ''),
                'request_id'       => (string) ($row['id'] ?? ''),
                'order_id'         => (string) ($row['order_id'] ?? ''),
                'title'            => ucfirst((string) ($row['request_type'] ?? 'Request')),
                'request_type'     => (string) ($row['request_type'] ?? 'service'),
                'status'           => (string) ($row['status'] ?? 'pending'),
                'message'          => (string) ($row['message'] ?? ''),
                'table_code'       => (string) ($row['table_code'] ?? '-'),
                'source'           => 'waiter/customer',
                'created_at'       => $createdAt,
                'created_at_label' => $this->elapsedLabel($createdAt),
            ];
        }, $rows);
    }

    protected function alerts(string $brandId, string $branchId): array
    {
        $alerts = [];

        foreach ($this->liveOrders($brandId, $branchId) as $order) {
            if ((string) ($order['status'] ?? '') === 'ready') {
                $alerts[] = [
                    'id'               => 'alert-order-' . (string) ($order['order_id'] ?? ''),
                    'title'            => 'Order Ready',
                    'alert_type'       => 'order_ready',
                    'status'           => 'pending',
                    'message'          => 'Ready to serve ' . (string) ($order['order_number'] ?? ''),
                    'table_code'       => (string) ($order['table_code'] ?? '-'),
                    'source'           => 'kitchen',
                    'created_at'       => $this->now(),
                    'created_at_label' => 'Now',
                ];
            }
        }

        return $alerts;
    }

    protected function kitchenBoard(string $brandId, string $branchId): array
    {
        $result = [];

        foreach ($this->liveOrders($brandId, $branchId) as $order) {
            if (in_array((string) ($order['status'] ?? ''), ['accepted', 'preparing', 'ready'], true)) {
                $result[] = [
                    'title'            => (string) ($order['order_number'] ?? 'Order'),
                    'order_number'     => (string) ($order['order_number'] ?? 'Order'),
                    'message'          => 'Kitchen flow for ' . (string) ($order['order_number'] ?? 'Order'),
                    'summary'          => 'Preparing items',
                    'status'           => (string) ($order['status'] ?? 'preparing'),
                    'table_code'       => (string) ($order['table_code'] ?? '-'),
                    'items_count'      => (int) ($order['items_count'] ?? 0),
                    'elapsed'          => (string) ($order['elapsed'] ?? 'Now'),
                    'created_at_label' => (string) ($order['elapsed'] ?? 'Now'),
                ];
            }
        }

        return array_slice($result, 0, 20);
    }

    protected function waiterBoard(string $brandId, string $branchId): array
    {
        $staff = $this->staffList($brandId, $branchId);
        $requests = $this->serviceRequests($brandId, $branchId);
        $orders = $this->liveOrders($brandId, $branchId);

        $waiters = [];

        foreach ($staff as $member) {
            if ((string) ($member['role_at_branch'] ?? '') !== 'waiter') {
                continue;
            }

            $assignedTables = is_array($member['assigned_table_codes'] ?? null) ? $member['assigned_table_codes'] : [];
            $ordersCount = 0;
            $requestsCount = 0;

            foreach ($orders as $order) {
                $tableCode = (string) ($order['table_code'] ?? '');
                if (empty($assignedTables) || in_array($tableCode, $assignedTables, true)) {
                    $ordersCount++;
                }
            }

            foreach ($requests as $request) {
                $tableCode = (string) ($request['table_code'] ?? '');
                if (empty($assignedTables) || in_array($tableCode, $assignedTables, true)) {
                    $requestsCount++;
                }
            }

            $waiters[] = [
                'id'                         => (string) ($member['id'] ?? ''),
                'user_id'                    => (string) ($member['id'] ?? ''),
                'full_name'                  => (string) ($member['full_name'] ?? 'Waiter'),
                'waiter_name'                => (string) ($member['full_name'] ?? 'Waiter'),
                'employee_code'              => (string) ($member['employee_code'] ?? ''),
                'role_at_branch'             => 'waiter',
                'status'                     => ((string) ($member['is_active'] ?? '1') === '1') ? 'active' : 'inactive',
                'assigned_table_codes_label' => (string) ($member['assigned_table_codes_label'] ?? 'All'),
                'assigned_tables'            => (string) ($member['assigned_table_codes_label'] ?? 'All'),
                'live_orders'                => $ordersCount,
                'orders_count'               => $ordersCount,
                'pending_requests'           => $requestsCount,
            ];
        }

        return $waiters;
    }

    protected function recentActivity(string $brandId, string $branchId): array
    {
        $activity = [];

        foreach (array_slice($this->liveOrders($brandId, $branchId), 0, 6) as $order) {
            $activity[] = [
                'title'            => 'Order ' . (string) ($order['order_number'] ?? ''),
                'description'      => 'Order is currently ' . strtolower((string) ($order['status_label'] ?? 'Active')),
                'message'          => 'Order update',
                'status'           => (string) ($order['status'] ?? 'active'),
                'source'           => 'orders',
                'actor'            => 'system',
                'table_code'       => (string) ($order['table_code'] ?? '-'),
                'created_at_label' => (string) ($order['elapsed'] ?? 'Now'),
                'elapsed'          => (string) ($order['elapsed'] ?? 'Now'),
            ];
        }

        foreach (array_slice($this->serviceRequests($brandId, $branchId), 0, 4) as $request) {
            $activity[] = [
                'title'            => (string) ($request['title'] ?? 'Request'),
                'description'      => (string) ($request['message'] ?? 'Service request'),
                'message'          => (string) ($request['message'] ?? 'Service request'),
                'status'           => (string) ($request['status'] ?? 'pending'),
                'source'           => (string) ($request['source'] ?? 'service'),
                'actor'            => 'branch',
                'table_code'       => (string) ($request['table_code'] ?? '-'),
                'created_at_label' => (string) ($request['created_at_label'] ?? 'Now'),
                'elapsed'          => (string) ($request['created_at_label'] ?? 'Now'),
            ];
        }

        return array_slice($activity, 0, 10);
    }

    protected function topItems(string $brandId, string $branchId): array
    {
        if (!$this->tableExists('orders') || !$this->tableExists('order_items')) {
            return [];
        }

        return $this->all(
            "SELECT
                COALESCE(oi.item_name_snapshot, mi.name, 'Item') AS item_name,
                SUM(COALESCE(oi.quantity, 0)) AS quantity,
                SUM(COALESCE(oi.line_total, 0)) AS line_total
             FROM order_items oi
             INNER JOIN orders o
                ON o.id = oi.order_id
             LEFT JOIN menu_items mi
                ON mi.id = oi.menu_item_id
             WHERE o.brand_id = ?
               AND o.branch_id = ?
               AND DATE(COALESCE(o.created_at, o.updated_at)) = CURDATE()
             GROUP BY COALESCE(oi.item_name_snapshot, mi.name, 'Item')
             ORDER BY quantity DESC, line_total DESC
             LIMIT 8",
            [$brandId, $branchId]
        );
    }

    protected function revenueChart(string $brandId, string $branchId): array
    {
        $day = array_fill(0, 8, 0.0);
        $week = array_fill(0, 7, 0.0);
        $month = array_fill(0, 12, 0.0);

        if (!$this->tableExists('bills')) {
            return [
                'day'   => $day,
                'week'  => $week,
                'month' => $month,
            ];
        }

        $dayRows = $this->all(
            "SELECT HOUR(COALESCE(paid_at, updated_at, created_at)) AS hour_no,
                    SUM(COALESCE(total_amount, 0)) AS total_amount
             FROM bills
             WHERE brand_id = ?
               AND branch_id = ?
               AND payment_status = 'paid'
               AND DATE(COALESCE(paid_at, updated_at, created_at)) = CURDATE()
             GROUP BY HOUR(COALESCE(paid_at, updated_at, created_at))",
            [$brandId, $branchId]
        );

        $slots = [9, 11, 13, 15, 17, 19, 21, 23];
        foreach ($dayRows as $row) {
            $hour = (int) ($row['hour_no'] ?? -1);
            $index = array_search($hour, $slots, true);
            if ($index !== false) {
                $day[(int) $index] = (float) ($row['total_amount'] ?? 0);
            }
        }

        $weekRows = $this->all(
            "SELECT WEEKDAY(COALESCE(paid_at, updated_at, created_at)) AS weekday_no,
                    SUM(COALESCE(total_amount, 0)) AS total_amount
             FROM bills
             WHERE brand_id = ?
               AND branch_id = ?
               AND payment_status = 'paid'
               AND DATE(COALESCE(paid_at, updated_at, created_at)) >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
             GROUP BY WEEKDAY(COALESCE(paid_at, updated_at, created_at))",
            [$brandId, $branchId]
        );

        foreach ($weekRows as $row) {
            $index = (int) ($row['weekday_no'] ?? -1);
            if ($index >= 0 && $index < 7) {
                $week[$index] = (float) ($row['total_amount'] ?? 0);
            }
        }

        $monthRows = $this->all(
            "SELECT MONTH(COALESCE(paid_at, updated_at, created_at)) AS month_no,
                    SUM(COALESCE(total_amount, 0)) AS total_amount
             FROM bills
             WHERE brand_id = ?
               AND branch_id = ?
               AND payment_status = 'paid'
               AND YEAR(COALESCE(paid_at, updated_at, created_at)) = YEAR(CURDATE())
             GROUP BY MONTH(COALESCE(paid_at, updated_at, created_at))",
            [$brandId, $branchId]
        );

        foreach ($monthRows as $row) {
            $index = (int) ($row['month_no'] ?? 0) - 1;
            if ($index >= 0 && $index < 12) {
                $month[$index] = (float) ($row['total_amount'] ?? 0);
            }
        }

        return [
            'day'   => $day,
            'week'  => $week,
            'month' => $month,
        ];
    }

    protected function todayOrdersCount(string $brandId, string $branchId): int
    {
        if (!$this->tableExists('orders')) {
            return 0;
        }

        return (int) $this->scalar(
            "SELECT COUNT(*)
             FROM orders
             WHERE brand_id = ?
               AND branch_id = ?
               AND DATE(COALESCE(created_at, updated_at)) = CURDATE()",
            [$brandId, $branchId],
            0
        );
    }

    protected function todayRevenueTotal(string $brandId, string $branchId): float
    {
        if (!$this->tableExists('bills')) {
            return 0.0;
        }

        return (float) $this->scalar(
            "SELECT COALESCE(SUM(COALESCE(total_amount, 0)), 0)
             FROM bills
             WHERE brand_id = ?
               AND branch_id = ?
               AND payment_status = 'paid'
               AND DATE(COALESCE(paid_at, updated_at, created_at)) = CURDATE()",
            [$brandId, $branchId],
            0
        );
    }

    public function getStaffDetail(string $brandId, string $branchId, string $userId): ?array
    {
        foreach ($this->staffList($brandId, $branchId) as $staff) {
            if ((string) ($staff['id'] ?? '') === $userId) {
                return $staff;
            }
        }

        return null;
    }

    public function getMenuItemDetail(string $brandId, string $branchId, string $menuId): ?array
    {
        foreach ($this->menuItems($brandId, $branchId) as $item) {
            if ((string) ($item['id'] ?? '') === $menuId) {
                return $item;
            }
        }

        return null;
    }

    public function getOrderDetail(string $brandId, string $branchId, string $orderId): ?array
    {
        foreach ($this->liveOrders($brandId, $branchId) as $order) {
            if ((string) ($order['order_id'] ?? '') === $orderId) {
                return $order;
            }
        }

        if (!$this->tableExists('orders')) {
            return null;
        }

        $tablesTable = $this->firstExistingTable(['tables', 'restaurant_tables']);
        $tableCodeExpr = "'Table'";
        $join = '';

        if ($tablesTable !== null) {
            $tableCodeColumn = $this->columnExists($tablesTable, 'table_code') ? 'table_code' : 'id';
            $tableCodeExpr = 't.' . $tableCodeColumn;
            $join = "LEFT JOIN {$tablesTable} t ON t.id = o.table_id";
        }

        $row = $this->one(
            "SELECT
                o.id,
                COALESCE(o.order_number, o.id) AS order_number,
                COALESCE(o.status, 'new') AS status,
                COALESCE(o.customer_count, 0) AS customer_count,
                COALESCE(o.grand_total, 0) AS grand_total,
                COALESCE(o.created_at, o.updated_at) AS created_at,
                {$tableCodeExpr} AS table_code
             FROM orders o
             {$join}
             WHERE o.id = ?
               AND o.brand_id = ?
               AND o.branch_id = ?
             LIMIT 1",
            [$orderId, $brandId, $branchId]
        );

        if (!$row) {
            return null;
        }

        $itemsMap = $this->orderItemsMap($brandId, $branchId);
        $items = $itemsMap[$orderId] ?? [];

        return [
            'order_id'       => (string) ($row['id'] ?? ''),
            'order_number'   => (string) ($row['order_number'] ?? ('#' . substr($orderId, 0, 8))),
            'table_code'     => (string) ($row['table_code'] ?? 'Table'),
            'status'         => (string) ($row['status'] ?? 'new'),
            'status_label'   => ucfirst((string) ($row['status'] ?? 'new')),
            'customer_count' => (int) ($row['customer_count'] ?? 0),
            'grand_total'    => (float) ($row['grand_total'] ?? 0),
            'created_at'     => (string) ($row['created_at'] ?? ''),
            'elapsed'        => $this->elapsedLabel((string) ($row['created_at'] ?? '')),
            'items'          => $items,
            'items_count'    => array_reduce($items, static function (int $carry, array $item): int {
                return $carry + (int) ($item['qty'] ?? 0);
            }, 0),
        ];
    }

    public function getBillDetail(string $brandId, string $branchId, string $billId): ?array
    {
        if (!$this->tableExists('bills')) {
            return null;
        }

        $tablesTable = $this->firstExistingTable(['tables', 'restaurant_tables']);
        $tableCodeExpr = "'Table'";
        $join = '';

        if ($tablesTable !== null) {
            $tableCodeColumn = $this->columnExists($tablesTable, 'table_code') ? 'table_code' : 'id';
            $tableCodeExpr = 't.' . $tableCodeColumn;
            $join = "LEFT JOIN {$tablesTable} t ON t.id = b.table_id";
        }

        $row = $this->one(
            "SELECT
                b.id,
                COALESCE(b.bill_number, b.id) AS bill_number,
                COALESCE(b.order_id, '') AS order_id,
                COALESCE(b.bill_status, 'generated') AS bill_status,
                COALESCE(b.payment_status, 'unpaid') AS payment_status,
                COALESCE(b.subtotal, 0) AS subtotal,
                COALESCE(b.tax_amount, 0) AS tax_amount,
                COALESCE(b.total_amount, 0) AS total_amount,
                COALESCE(b.generated_at, b.created_at, b.updated_at) AS event_time,
                {$tableCodeExpr} AS table_code
             FROM bills b
             {$join}
             WHERE b.id = ?
               AND b.brand_id = ?
               AND b.branch_id = ?
             LIMIT 1",
            [$billId, $brandId, $branchId]
        );

        if (!$row) {
            return null;
        }

        $paymentStatus = (string) ($row['payment_status'] ?? 'unpaid');
        $billStatus = (string) ($row['bill_status'] ?? 'generated');
        $displayStatus = $paymentStatus === 'paid' ? 'paid' : $billStatus;

        return [
            'bill_id'          => (string) ($row['id'] ?? ''),
            'bill_number'      => (string) ($row['bill_number'] ?? '#BILL'),
            'order_id'         => (string) ($row['order_id'] ?? ''),
            'order_code'       => (string) ($row['order_id'] ?? ''),
            'table_code'       => (string) ($row['table_code'] ?? 'Table'),
            'status'           => $displayStatus,
            'status_label'     => ucfirst($displayStatus),
            'bill_status'      => $billStatus,
            'payment_status'   => $paymentStatus,
            'subtotal'         => (float) ($row['subtotal'] ?? 0),
            'tax_amount'       => (float) ($row['tax_amount'] ?? 0),
            'grand_total'      => (float) ($row['total_amount'] ?? 0),
            'payable_amount'   => (float) ($row['total_amount'] ?? 0),
            'created_at_label' => $this->elapsedLabel((string) ($row['event_time'] ?? '')),
            'updated_at'       => (string) ($row['event_time'] ?? ''),
            'generated_at'     => (string) ($row['event_time'] ?? ''),
        ];
    }

    public function createStaff(string $brandId, string $branchId, array $payload, string $actorUserId = ''): bool
    {
        if (!$this->tableExists('users') || !$this->tableExists('user_access')) {
            return false;
        }

        $fullName = trim((string) ($payload['full_name'] ?? ''));
        $email = strtolower(trim((string) ($payload['email'] ?? '')));
        $phone = trim((string) ($payload['phone'] ?? ''));
        $employeeCode = trim((string) ($payload['employee_code'] ?? ''));
        $role = $this->safeRole((string) ($payload['role_at_branch'] ?? 'waiter'));
        $isActive = $this->boolToInt($payload['is_active'] ?? 1, 1);
        $assignedTableCodes = $this->normalizeCsvList($payload['assigned_table_codes'] ?? []);
        $shiftStart = trim((string) ($payload['shift_start_time'] ?? ''));
        $shiftEnd = trim((string) ($payload['shift_end_time'] ?? ''));
        $permissions = is_array($payload['permissions'] ?? null) ? $payload['permissions'] : [];
        $accessStatus = $isActive === 1 ? 'active' : 'inactive';
        $userStatus = $isActive === 1 ? 'active' : 'inactive';

        if ($fullName === '' || $email === '') {
            return false;
        }

        if ($this->emailExists($brandId, $email)) {
            return false;
        }

        $this->begin();

        try {
            $userId = $this->uuid();
            $accessId = $this->uuid();
            $now = $this->now();

            $ok1 = $this->execute(
                "INSERT INTO users (
                    id, brand_id, default_branch_id, full_name, employee_code, email, phone,
                    role_type, status, is_active, created_at, updated_at
                 ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $userId,
                    $brandId,
                    $branchId,
                    $fullName,
                    $employeeCode,
                    $email,
                    $phone,
                    $role,
                    $userStatus,
                    $isActive,
                    $now,
                    $now,
                ]
            );

            if (!$ok1) {
                throw new RuntimeException('Unable to insert user.');
            }

            $ok2 = $this->execute(
                "INSERT INTO user_access (
                    id, user_id, branch_id, role_at_branch, assigned_table_codes, permissions_json,
                    shift_start_time, shift_end_time, access_status, created_at, updated_at
                 ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $accessId,
                    $userId,
                    $branchId,
                    $role,
                    implode(',', $assignedTableCodes),
                    $this->jsonEncode($permissions),
                    $shiftStart !== '' ? $shiftStart : null,
                    $shiftEnd !== '' ? $shiftEnd : null,
                    $accessStatus,
                    $now,
                    $now,
                ]
            );

            if (!$ok2) {
                throw new RuntimeException('Unable to insert user access.');
            }

            $this->auditLog($brandId, $branchId, $actorUserId, 'staff', $userId, 'create', null, $payload);
            $this->pushRealtimeEvent($brandId, $branchId, 'manager.staff.created', 'staff', $userId, ['user_id' => $userId]);

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollback();
            error_log('RestManagerModel::createStaff failed: ' . $e->getMessage());
            return false;
        }
    }

    public function updateStaff(string $brandId, string $branchId, string $targetUserId, array $payload, string $actorUserId = ''): bool
    {
        if (!$this->tableExists('users') || !$this->tableExists('user_access')) {
            return false;
        }

        $existing = $this->getStaffDetail($brandId, $branchId, $targetUserId);
        if (!$existing) {
            return false;
        }

        $fullName = trim((string) ($payload['full_name'] ?? ''));
        $email = strtolower(trim((string) ($payload['email'] ?? '')));
        $phone = trim((string) ($payload['phone'] ?? ''));
        $employeeCode = trim((string) ($payload['employee_code'] ?? ''));
        $role = $this->safeRole((string) ($payload['role_at_branch'] ?? 'waiter'));
        $isActive = $this->boolToInt($payload['is_active'] ?? 1, 1);
        $assignedTableCodes = $this->normalizeCsvList($payload['assigned_table_codes'] ?? []);
        $shiftStart = trim((string) ($payload['shift_start_time'] ?? ''));
        $shiftEnd = trim((string) ($payload['shift_end_time'] ?? ''));
        $permissions = is_array($payload['permissions'] ?? null) ? $payload['permissions'] : [];
        $accessStatus = $isActive === 1 ? 'active' : 'inactive';
        $userStatus = $isActive === 1 ? 'active' : 'inactive';

        if ($fullName === '' || $email === '') {
            return false;
        }

        if ($this->emailExists($brandId, $email, $targetUserId)) {
            return false;
        }

        $this->begin();

        try {
            $now = $this->now();

            $ok1 = $this->execute(
                "UPDATE users
                 SET full_name = ?,
                     employee_code = ?,
                     email = ?,
                     phone = ?,
                     role_type = ?,
                     status = ?,
                     is_active = ?,
                     updated_at = ?
                 WHERE id = ?
                   AND brand_id = ?",
                [
                    $fullName,
                    $employeeCode,
                    $email,
                    $phone,
                    $role,
                    $userStatus,
                    $isActive,
                    $now,
                    $targetUserId,
                    $brandId,
                ]
            );

            if (!$ok1) {
                throw new RuntimeException('Unable to update user.');
            }

            $accessExists = $this->one(
                "SELECT id FROM user_access WHERE user_id = ? AND branch_id = ? LIMIT 1",
                [$targetUserId, $branchId]
            );

            if ($accessExists) {
                $ok2 = $this->execute(
                    "UPDATE user_access
                     SET role_at_branch = ?,
                         assigned_table_codes = ?,
                         permissions_json = ?,
                         shift_start_time = ?,
                         shift_end_time = ?,
                         access_status = ?,
                         updated_at = ?
                     WHERE user_id = ?
                       AND branch_id = ?",
                    [
                        $role,
                        implode(',', $assignedTableCodes),
                        $this->jsonEncode($permissions),
                        $shiftStart !== '' ? $shiftStart : null,
                        $shiftEnd !== '' ? $shiftEnd : null,
                        $accessStatus,
                        $now,
                        $targetUserId,
                        $branchId,
                    ]
                );
            } else {
                $ok2 = $this->execute(
                    "INSERT INTO user_access (
                        id, user_id, branch_id, role_at_branch, assigned_table_codes, permissions_json,
                        shift_start_time, shift_end_time, access_status, created_at, updated_at
                     ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [
                        $this->uuid(),
                        $targetUserId,
                        $branchId,
                        $role,
                        implode(',', $assignedTableCodes),
                        $this->jsonEncode($permissions),
                        $shiftStart !== '' ? $shiftStart : null,
                        $shiftEnd !== '' ? $shiftEnd : null,
                        $accessStatus,
                        $now,
                        $now,
                    ]
                );
            }

            if (!$ok2) {
                throw new RuntimeException('Unable to update user access.');
            }

            $this->auditLog($brandId, $branchId, $actorUserId, 'staff', $targetUserId, 'update', $existing, $payload);
            $this->pushRealtimeEvent($brandId, $branchId, 'manager.staff.updated', 'staff', $targetUserId, ['user_id' => $targetUserId]);

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollback();
            error_log('RestManagerModel::updateStaff failed: ' . $e->getMessage());
            return false;
        }
    }

    public function toggleStaffStatus(string $brandId, string $branchId, string $targetUserId, string $actorUserId = ''): bool
    {
        $existing = $this->getStaffDetail($brandId, $branchId, $targetUserId);
        if (!$existing) {
            return false;
        }

        $newIsActive = ((string) ($existing['is_active'] ?? '1') === '1') ? 0 : 1;
        $newStatus = $newIsActive === 1 ? 'active' : 'inactive';

        $this->begin();

        try {
            $now = $this->now();

            $ok1 = $this->execute(
                "UPDATE users
                 SET is_active = ?, status = ?, updated_at = ?
                 WHERE id = ? AND brand_id = ?",
                [$newIsActive, $newStatus, $now, $targetUserId, $brandId]
            );

            $ok2 = $this->execute(
                "UPDATE user_access
                 SET access_status = ?, updated_at = ?
                 WHERE user_id = ? AND branch_id = ?",
                [$newStatus, $now, $targetUserId, $branchId]
            );

            if (!$ok1 || !$ok2) {
                throw new RuntimeException('Unable to toggle staff status.');
            }

            $this->auditLog($brandId, $branchId, $actorUserId, 'staff', $targetUserId, 'toggle_status', $existing, ['is_active' => $newIsActive]);
            $this->pushRealtimeEvent($brandId, $branchId, 'manager.staff.status_changed', 'staff', $targetUserId, ['user_id' => $targetUserId, 'is_active' => $newIsActive]);

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollback();
            error_log('RestManagerModel::toggleStaffStatus failed: ' . $e->getMessage());
            return false;
        }
    }

    public function deleteStaff(string $brandId, string $branchId, string $targetUserId, string $actorUserId = ''): bool
    {
        $existing = $this->getStaffDetail($brandId, $branchId, $targetUserId);
        if (!$existing) {
            return false;
        }

        $this->begin();

        try {
            $ok1 = $this->execute(
                "DELETE FROM user_access WHERE user_id = ? AND branch_id = ?",
                [$targetUserId, $branchId]
            );

            $ok2 = $this->execute(
                "DELETE FROM users WHERE id = ? AND brand_id = ?",
                [$targetUserId, $brandId]
            );

            if (!$ok1 || !$ok2) {
                throw new RuntimeException('Unable to delete staff.');
            }

            $this->auditLog($brandId, $branchId, $actorUserId, 'staff', $targetUserId, 'delete', $existing, null);
            $this->pushRealtimeEvent($brandId, $branchId, 'manager.staff.deleted', 'staff', $targetUserId, ['user_id' => $targetUserId]);

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollback();
            error_log('RestManagerModel::deleteStaff failed: ' . $e->getMessage());
            return false;
        }
    }

    public function upsertWaiterAssignment(string $brandId, string $branchId, string $targetUserId, array $payload, string $actorUserId = ''): bool
    {
        $payload['role_at_branch'] = 'waiter';

        $existing = $this->getStaffDetail($brandId, $branchId, $targetUserId);
        if ($existing) {
            return $this->updateStaff($brandId, $branchId, $targetUserId, $payload, $actorUserId);
        }

        $payload['email'] = trim((string) ($payload['email'] ?? ''));
        if ($payload['email'] === '') {
            $payload['email'] = 'waiter_' . substr(str_replace('-', '', $targetUserId), 0, 10) . '@local.restaurant';
        }

        if (trim((string) ($payload['full_name'] ?? '')) === '') {
            $payload['full_name'] = 'Waiter ' . substr($targetUserId, 0, 6);
        }

        $payload['employee_code'] = trim((string) ($payload['employee_code'] ?? ('WT-' . strtoupper(substr(str_replace('-', '', $targetUserId), 0, 4)))));

        return $this->createStaff($brandId, $branchId, $payload, $actorUserId);
    }

    public function createMenuItem(string $brandId, string $branchId, array $payload, string $actorUserId = ''): bool
    {
        if (!$this->tableExists('menu_items')) {
            return false;
        }

        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            return false;
        }

        $categoryId = $this->resolveCategoryId($brandId, $branchId, $payload);
        $menuId = $this->uuid();
        $now = $this->now();
        $itemType = $this->safeItemType((string) ($payload['item_type'] ?? 'food'));
        $stockStatus = $this->safeStockStatus((string) ($payload['stock_status'] ?? 'in_stock'));
        $isAvailable = $this->boolToInt($payload['is_available'] ?? 1, 1);

        $this->begin();

        try {
            $ok1 = $this->execute(
                "INSERT INTO menu_items (
                    id, brand_id, category_id, default_kitchen_station_id, name, sku, description,
                    image_url, video_url, video_type, item_type, base_price, tax_rate,
                    preparation_time_mins, is_veg, is_vegan, is_spicy, is_available, created_at, updated_at
                 ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $menuId,
                    $brandId,
                    $categoryId !== '' ? $categoryId : null,
                    trim((string) ($payload['default_kitchen_station_id'] ?? '')) ?: null,
                    $name,
                    trim((string) ($payload['sku'] ?? '')),
                    trim((string) ($payload['description'] ?? '')),
                    trim((string) ($payload['image_url'] ?? '')),
                    trim((string) ($payload['video_url'] ?? '')),
                    trim((string) ($payload['video_type'] ?? '')),
                    $itemType,
                    (float) ($payload['base_price'] ?? 0),
                    (float) ($payload['tax_rate'] ?? 0),
                    (int) ($payload['preparation_time_mins'] ?? 0),
                    $this->boolToInt($payload['is_veg'] ?? 0, 0),
                    $this->boolToInt($payload['is_vegan'] ?? 0, 0),
                    $this->boolToInt($payload['is_spicy'] ?? 0, 0),
                    $isAvailable,
                    $now,
                    $now,
                ]
            );

            if (!$ok1) {
                throw new RuntimeException('Unable to create menu item.');
            }

            if ($this->tableExists('branch_menu_items')) {
                $ok2 = $this->execute(
                    "INSERT INTO branch_menu_items (
                        id, branch_id, menu_item_id, selling_price, is_available, stock_status,
                        available_from, available_to, created_at, updated_at
                     ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [
                        $this->uuid(),
                        $branchId,
                        $menuId,
                        (float) ($payload['selling_price'] ?? $payload['base_price'] ?? 0),
                        $isAvailable,
                        $stockStatus,
                        trim((string) ($payload['available_from'] ?? '')) ?: null,
                        trim((string) ($payload['available_to'] ?? '')) ?: null,
                        $now,
                        $now,
                    ]
                );

                if (!$ok2) {
                    throw new RuntimeException('Unable to create branch menu item.');
                }
            }

            $this->auditLog($brandId, $branchId, $actorUserId, 'menu_item', $menuId, 'create', null, $payload);
            $this->pushRealtimeEvent($brandId, $branchId, 'manager.menu.created', 'menu_item', $menuId, ['menu_id' => $menuId]);

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollback();
            error_log('RestManagerModel::createMenuItem failed: ' . $e->getMessage());
            return false;
        }
    }

    public function updateMenuItem(string $brandId, string $branchId, string $menuId, array $payload, string $actorUserId = ''): bool
    {
        if (!$this->tableExists('menu_items')) {
            return false;
        }

        $existing = $this->getMenuItemDetail($brandId, $branchId, $menuId);
        if (!$existing) {
            return false;
        }

        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            return false;
        }

        $categoryId = $this->resolveCategoryId($brandId, $branchId, $payload);
        $itemType = $this->safeItemType((string) ($payload['item_type'] ?? 'food'));
        $stockStatus = $this->safeStockStatus((string) ($payload['stock_status'] ?? 'in_stock'));
        $isAvailable = $this->boolToInt($payload['is_available'] ?? 1, 1);

        $this->begin();

        try {
            $now = $this->now();

            $ok1 = $this->execute(
                "UPDATE menu_items
                 SET category_id = ?,
                     default_kitchen_station_id = ?,
                     name = ?,
                     sku = ?,
                     description = ?,
                     image_url = ?,
                     video_url = ?,
                     video_type = ?,
                     item_type = ?,
                     base_price = ?,
                     tax_rate = ?,
                     preparation_time_mins = ?,
                     is_veg = ?,
                     is_vegan = ?,
                     is_spicy = ?,
                     is_available = ?,
                     updated_at = ?
                 WHERE id = ?
                   AND brand_id = ?",
                [
                    $categoryId !== '' ? $categoryId : null,
                    trim((string) ($payload['default_kitchen_station_id'] ?? '')) ?: null,
                    $name,
                    trim((string) ($payload['sku'] ?? '')),
                    trim((string) ($payload['description'] ?? '')),
                    trim((string) ($payload['image_url'] ?? '')),
                    trim((string) ($payload['video_url'] ?? '')),
                    trim((string) ($payload['video_type'] ?? '')),
                    $itemType,
                    (float) ($payload['base_price'] ?? 0),
                    (float) ($payload['tax_rate'] ?? 0),
                    (int) ($payload['preparation_time_mins'] ?? 0),
                    $this->boolToInt($payload['is_veg'] ?? 0, 0),
                    $this->boolToInt($payload['is_vegan'] ?? 0, 0),
                    $this->boolToInt($payload['is_spicy'] ?? 0, 0),
                    $isAvailable,
                    $now,
                    $menuId,
                    $brandId,
                ]
            );

            if (!$ok1) {
                throw new RuntimeException('Unable to update menu item.');
            }

            if ($this->tableExists('branch_menu_items')) {
                $existingBranch = $this->one(
                    "SELECT id FROM branch_menu_items WHERE branch_id = ? AND menu_item_id = ? LIMIT 1",
                    [$branchId, $menuId]
                );

                if ($existingBranch) {
                    $ok2 = $this->execute(
                        "UPDATE branch_menu_items
                         SET selling_price = ?,
                             is_available = ?,
                             stock_status = ?,
                             available_from = ?,
                             available_to = ?,
                             updated_at = ?
                         WHERE branch_id = ?
                           AND menu_item_id = ?",
                        [
                            (float) ($payload['selling_price'] ?? $payload['base_price'] ?? 0),
                            $isAvailable,
                            $stockStatus,
                            trim((string) ($payload['available_from'] ?? '')) ?: null,
                            trim((string) ($payload['available_to'] ?? '')) ?: null,
                            $now,
                            $branchId,
                            $menuId,
                        ]
                    );
                } else {
                    $ok2 = $this->execute(
                        "INSERT INTO branch_menu_items (
                            id, branch_id, menu_item_id, selling_price, is_available, stock_status,
                            available_from, available_to, created_at, updated_at
                         ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                        [
                            $this->uuid(),
                            $branchId,
                            $menuId,
                            (float) ($payload['selling_price'] ?? $payload['base_price'] ?? 0),
                            $isAvailable,
                            $stockStatus,
                            trim((string) ($payload['available_from'] ?? '')) ?: null,
                            trim((string) ($payload['available_to'] ?? '')) ?: null,
                            $now,
                            $now,
                        ]
                    );
                }

                if (!$ok2) {
                    throw new RuntimeException('Unable to update branch menu item.');
                }
            }

            $this->auditLog($brandId, $branchId, $actorUserId, 'menu_item', $menuId, 'update', $existing, $payload);
            $this->pushRealtimeEvent($brandId, $branchId, 'manager.menu.updated', 'menu_item', $menuId, ['menu_id' => $menuId]);

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollback();
            error_log('RestManagerModel::updateMenuItem failed: ' . $e->getMessage());
            return false;
        }
    }

    public function toggleMenuItemStatus(string $brandId, string $branchId, string $menuId, string $actorUserId = ''): bool
    {
        $existing = $this->getMenuItemDetail($brandId, $branchId, $menuId);
        if (!$existing) {
            return false;
        }

        $newIsAvailable = ((string) ($existing['is_available'] ?? '1') === '1') ? 0 : 1;
        $newStockStatus = $newIsAvailable === 1 ? 'in_stock' : 'out_of_stock';

        $this->begin();

        try {
            $now = $this->now();

            $ok1 = $this->execute(
                "UPDATE menu_items
                 SET is_available = ?, updated_at = ?
                 WHERE id = ? AND brand_id = ?",
                [$newIsAvailable, $now, $menuId, $brandId]
            );

            $ok2 = true;
            if ($this->tableExists('branch_menu_items')) {
                $ok2 = $this->execute(
                    "UPDATE branch_menu_items
                     SET is_available = ?, stock_status = ?, updated_at = ?
                     WHERE branch_id = ? AND menu_item_id = ?",
                    [$newIsAvailable, $newStockStatus, $now, $branchId, $menuId]
                );
            }

            if (!$ok1 || !$ok2) {
                throw new RuntimeException('Unable to toggle menu item status.');
            }

            $this->auditLog($brandId, $branchId, $actorUserId, 'menu_item', $menuId, 'toggle_status', $existing, ['is_available' => $newIsAvailable]);
            $this->pushRealtimeEvent($brandId, $branchId, 'manager.menu.status_changed', 'menu_item', $menuId, ['menu_id' => $menuId, 'is_available' => $newIsAvailable]);

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollback();
            error_log('RestManagerModel::toggleMenuItemStatus failed: ' . $e->getMessage());
            return false;
        }
    }

    public function deleteMenuItem(string $brandId, string $branchId, string $menuId, string $actorUserId = ''): bool
    {
        $existing = $this->getMenuItemDetail($brandId, $branchId, $menuId);
        if (!$existing) {
            return false;
        }

        $this->begin();

        try {
            if ($this->tableExists('branch_menu_items')) {
                $this->execute(
                    "DELETE FROM branch_menu_items WHERE branch_id = ? AND menu_item_id = ?",
                    [$branchId, $menuId]
                );
            }

            $ok = $this->execute(
                "DELETE FROM menu_items WHERE id = ? AND brand_id = ?",
                [$menuId, $brandId]
            );

            if (!$ok) {
                throw new RuntimeException('Unable to delete menu item.');
            }

            $this->auditLog($brandId, $branchId, $actorUserId, 'menu_item', $menuId, 'delete', $existing, null);
            $this->pushRealtimeEvent($brandId, $branchId, 'manager.menu.deleted', 'menu_item', $menuId, ['menu_id' => $menuId]);

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollback();
            error_log('RestManagerModel::deleteMenuItem failed: ' . $e->getMessage());
            return false;
        }
    }

    public function updateOrderStatus(string $brandId, string $branchId, string $orderId, string $status, string $note = '', string $actorUserId = ''): bool
    {
        if (!$this->tableExists('orders')) {
            return false;
        }

        $status = $this->safeOrderStatus($status);
        $existing = $this->getOrderDetail($brandId, $branchId, $orderId);

        if (!$existing) {
            return false;
        }

        $this->begin();

        try {
            $now = $this->now();

            $ok1 = $this->execute(
                "UPDATE orders
                 SET status = ?, updated_at = ?
                 WHERE id = ? AND brand_id = ? AND branch_id = ?",
                [$status, $now, $orderId, $brandId, $branchId]
            );

            $ok2 = true;
            if ($this->tableExists('order_items') && in_array($status, ['accepted', 'preparing', 'ready', 'served', 'cancelled'], true)) {
                $ok2 = $this->execute(
                    "UPDATE order_items
                     SET status = ?, status_changed_at = ?, updated_at = ?
                     WHERE order_id = ?
                       AND status NOT IN ('served', 'cancelled')",
                    [$status, $now, $now, $orderId]
                );
            }

            if ($status === 'served') {
                $orderRow = $this->one(
                    "SELECT table_id FROM orders WHERE id = ? LIMIT 1",
                    [$orderId]
                );

                if ($orderRow && $this->tableExists('tables')) {
                    $tableId = (string) ($orderRow['table_id'] ?? '');
                    if ($tableId !== '') {
                        $this->execute(
                            "UPDATE tables
                             SET status = 'occupied',
                                 status_updated_at = ?,
                                 updated_at = ?
                             WHERE id = ?",
                            [$now, $now, $tableId]
                        );
                    }
                }
            }

            if (!$ok1 || !$ok2) {
                throw new RuntimeException('Unable to update order status.');
            }

            $this->auditLog($brandId, $branchId, $actorUserId, 'order', $orderId, 'update_status', $existing, ['status' => $status, 'note' => $note]);
            $this->pushRealtimeEvent($brandId, $branchId, 'manager.order.status_changed', 'order', $orderId, ['order_id' => $orderId, 'status' => $status, 'note' => $note]);

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollback();
            error_log('RestManagerModel::updateOrderStatus failed: ' . $e->getMessage());
            return false;
        }
    }

    public function resolveRequest(string $brandId, string $branchId, string $requestId, string $status = 'resolved', string $note = '', string $actorUserId = ''): bool
    {
        if (!$this->tableExists('service_requests')) {
            return false;
        }

        $status = $this->safeRequestStatus($status);

        $existing = $this->one(
            "SELECT *
             FROM service_requests
             WHERE id = ?
               AND brand_id = ?
               AND branch_id = ?
             LIMIT 1",
            [$requestId, $brandId, $branchId]
        );

        if (!$existing) {
            return false;
        }

        $setParts = ['status = ?'];
        $params = [$status];

        if ($this->columnExists('service_requests', 'assigned_to_user_id') && $actorUserId !== '') {
            $setParts[] = 'assigned_to_user_id = ?';
            $params[] = $actorUserId;
        }

        if ($this->columnExists('service_requests', 'acknowledged_at') && in_array($status, ['accepted', 'in_progress', 'resolved'], true)) {
            $setParts[] = 'acknowledged_at = COALESCE(acknowledged_at, ?)';
            $params[] = $this->now();
        }

        if ($this->columnExists('service_requests', 'resolved_at') && in_array($status, ['resolved', 'rejected'], true)) {
            $setParts[] = 'resolved_at = ?';
            $params[] = $this->now();
        }

        $params[] = $requestId;
        $params[] = $brandId;
        $params[] = $branchId;

        $ok = $this->execute(
            "UPDATE service_requests
             SET " . implode(', ', $setParts) . "
             WHERE id = ?
               AND brand_id = ?
               AND branch_id = ?",
            $params
        );

        if ($ok) {
            $this->auditLog($brandId, $branchId, $actorUserId, 'service_request', $requestId, 'resolve', $existing, ['status' => $status, 'note' => $note]);
            $this->pushRealtimeEvent($brandId, $branchId, 'manager.request.resolved', 'service_request', $requestId, ['request_id' => $requestId, 'status' => $status, 'note' => $note]);
        }

        return $ok;
    }

    public function saveTable(string $brandId, string $branchId, array $payload, string $actorUserId = ''): bool
    {
        $tableName = $this->firstExistingTable(['tables', 'restaurant_tables']);
        if ($tableName === null) {
            return false;
        }

        $tableId   = trim((string) ($payload['table_id'] ?? $payload['id'] ?? ''));
        $tableCode = strtoupper(trim((string) ($payload['table_code'] ?? $payload['code'] ?? '')));
        $status    = $this->safeTableStatus((string) ($payload['status'] ?? 'available'));
        $capacity  = max(0, (int) ($payload['capacity'] ?? $payload['seat_count'] ?? 0));
        $zone      = trim((string) ($payload['zone'] ?? $payload['area_name'] ?? ''));
        $label     = trim((string) ($payload['label'] ?? ''));
        $tableNumber = trim((string) ($payload['table_number'] ?? $this->extractTableNumber($tableCode)));

        if ($tableCode === '') {
            return false;
        }

        $existing = null;
        if ($tableId !== '') {
            $existing = $this->one(
                "SELECT * FROM {$tableName} WHERE id = ? AND branch_id = ? LIMIT 1",
                [$tableId, $branchId]
            );
        }

        if ($existing) {
            $setParts = [];
            $params = [];
            $now = $this->now();

            if ($this->columnExists($tableName, 'table_code')) {
                $setParts[] = "table_code = ?";
                $params[] = $tableCode;
            }

            if ($this->columnExists($tableName, 'table_number')) {
                $setParts[] = "table_number = ?";
                $params[] = $tableNumber;
            }

            if ($this->columnExists($tableName, 'capacity')) {
                $setParts[] = "capacity = ?";
                $params[] = $capacity;
            }

            if ($this->columnExists($tableName, 'status')) {
                $setParts[] = "status = ?";
                $params[] = $status;
            }

            if ($this->columnExists($tableName, 'status_updated_at')) {
                $setParts[] = "status_updated_at = ?";
                $params[] = $now;
            }

            if ($this->columnExists($tableName, 'label')) {
                $setParts[] = "label = ?";
                $params[] = $label;
            }

            if ($this->columnExists($tableName, 'zone')) {
                $setParts[] = "zone = ?";
                $params[] = $zone;
            }

            if ($this->columnExists($tableName, 'area_name')) {
                $setParts[] = "area_name = ?";
                $params[] = $zone;
            }

            if ($this->columnExists($tableName, 'updated_at')) {
                $setParts[] = "updated_at = ?";
                $params[] = $now;
            }

            if ($setParts === []) {
                return false;
            }

            $params[] = $tableId;
            $params[] = $branchId;

            $ok = $this->execute(
                "UPDATE {$tableName}
                 SET " . implode(', ', $setParts) . "
                 WHERE id = ? AND branch_id = ?",
                $params
            );

            if ($ok) {
                $this->auditLog($brandId, $branchId, $actorUserId, 'table', $tableId, 'update', $existing, $payload);
                $this->pushRealtimeEvent($brandId, $branchId, 'manager.table.updated', 'table', $tableId, ['table_id' => $tableId]);
            }

            return $ok;
        }

        $duplicate = null;
        if ($this->columnExists($tableName, 'table_code')) {
            $duplicate = $this->one(
                "SELECT id
                 FROM {$tableName}
                 WHERE branch_id = ?
                   AND table_code = ?
                 LIMIT 1",
                [$branchId, $tableCode]
            );
        }

        if ($duplicate) {
            return false;
        }

        $newId = $tableId !== '' ? $tableId : $this->uuid();
        $now = $this->now();
        $columns = ['id', 'branch_id'];
        $values = [$newId, $branchId];

        if ($this->columnExists($tableName, 'brand_id')) {
            $columns[] = 'brand_id';
            $values[] = $brandId;
        }

        if ($this->columnExists($tableName, 'table_code')) {
            $columns[] = 'table_code';
            $values[] = $tableCode;
        }

        if ($this->columnExists($tableName, 'table_number')) {
            $columns[] = 'table_number';
            $values[] = $tableNumber;
        }

        if ($this->columnExists($tableName, 'capacity')) {
            $columns[] = 'capacity';
            $values[] = $capacity;
        }

        if ($this->columnExists($tableName, 'status')) {
            $columns[] = 'status';
            $values[] = $status;
        }

        if ($this->columnExists($tableName, 'status_updated_at')) {
            $columns[] = 'status_updated_at';
            $values[] = $now;
        }

        if ($this->columnExists($tableName, 'shape')) {
            $columns[] = 'shape';
            $values[] = 'square';
        }

        if ($this->columnExists($tableName, 'is_active')) {
            $columns[] = 'is_active';
            $values[] = 1;
        }

        if ($this->columnExists($tableName, 'is_blocked')) {
            $columns[] = 'is_blocked';
            $values[] = 0;
        }

        if ($this->columnExists($tableName, 'label')) {
            $columns[] = 'label';
            $values[] = $label;
        }

        if ($this->columnExists($tableName, 'zone')) {
            $columns[] = 'zone';
            $values[] = $zone;
        }

        if ($this->columnExists($tableName, 'area_name')) {
            $columns[] = 'area_name';
            $values[] = $zone;
        }

        if ($this->columnExists($tableName, 'created_at')) {
            $columns[] = 'created_at';
            $values[] = $now;
        }

        if ($this->columnExists($tableName, 'updated_at')) {
            $columns[] = 'updated_at';
            $values[] = $now;
        }

        $placeholders = implode(', ', array_fill(0, count($columns), '?'));

        $ok = $this->execute(
            "INSERT INTO {$tableName} (" . implode(', ', $columns) . ")
             VALUES ({$placeholders})",
            $values
        );

        if ($ok) {
            $this->auditLog($brandId, $branchId, $actorUserId, 'table', $newId, 'create', null, $payload);
            $this->pushRealtimeEvent($brandId, $branchId, 'manager.table.created', 'table', $newId, ['table_id' => $newId]);
        }

        return $ok;
    }
}