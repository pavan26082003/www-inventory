<?php

namespace App\Models\Inventory;

use mysqli;
use RuntimeException;

/**
 * InventoryNotificationsModel
 *
 * Navbar notification source for Inventory.
 * Notifications live in inventory_db. The fallback list reads erp_requests.
 * PHP 7.4.33 compatible.
 */
class InventoryNotificationsModel
{
    /** @var mysqli */
    protected $db;

    /** @var array */
    protected $tables = array(
        'notifications' => 'inventory_notifications',
        'notification_reads' => 'inventory_notification_reads',
        'requests' => 'erp_requests',
        'request_items' => 'erp_request_items',
    );

    /** @var array<string,bool> */
    protected $inventoryOwnedTables = array(
        'notifications' => true,
        'notification_reads' => true,
    );

    /** @var string */
    protected $inventoryDbName = 'inventory_db';

    public function __construct()
    {
        $envDb = getenv('INVENTORY_DB_DATABASE');
        if (is_string($envDb) && $envDb !== '') {
            $this->inventoryDbName = $envDb;
        } elseif (!empty($_ENV['INVENTORY_DB_DATABASE'])) {
            $this->inventoryDbName = (string) $_ENV['INVENTORY_DB_DATABASE'];
        }
        $this->db = $this->connectErpDatabase();
    }

    protected function scopeBrand(array $context): string
    {
        return \App\Services\ERP\CanonicalBrandId::grantBrandKey($context['canonical_brand_id'] ?? ($context['brand_id'] ?? ''));
    }

    protected function brandMissing($brandId): bool
    {
        return \App\Services\ERP\CanonicalBrandId::grantBrandKey($brandId) === '';
    }

    protected function connectErpDatabase()
    {
        $candidates = array(
            'Config\\ERP_Database',
            'Config\\Erp_Database',
            'Config\\ERPDatabase',
            'Config\\ErpDatabase',
        );

        foreach ($candidates as $className) {
            if (class_exists($className) && method_exists($className, 'connect')) {
                $conn = $className::connect();
                if ($conn instanceof mysqli) {
                    return $conn;
                }
            }
        }

        throw new RuntimeException('ERP database connection class not found. Create Config\\ERP_Database::connect() for erp_db.');
    }

    protected function tableName($key)
    {
        if (!isset($this->tables[$key])) {
            throw new RuntimeException('Unknown notification table key: ' . $key);
        }

        $name = $this->tables[$key];
        if (!empty($this->inventoryOwnedTables[$key])) {
            return $this->inventoryDbName . '`.`' . $name;
        }

        return $name;
    }

    protected function now()
    {
        return date('Y-m-d H:i:s');
    }

    protected function prepareAndExecute($sql, array $params = array())
    {
        $stmt = $this->db->prepare($sql);

        if (!$stmt) {
            log_message('error', 'Inventory notification SQL prepare failed: ' . $this->db->error . ' SQL: ' . $sql);
            return null;
        }

        if (!empty($params)) {
            $types = $this->getParamTypes($params);
            $bindParams = array($types);

            foreach ($params as $key => $value) {
                $bindParams[] = &$params[$key];
            }

            call_user_func_array(array($stmt, 'bind_param'), $bindParams);
        }

        if (!$stmt->execute()) {
            log_message('error', 'Inventory notification SQL execute failed: ' . $stmt->error . ' SQL: ' . $sql);
            $stmt->close();
            return null;
        }

        return $stmt;
    }

    protected function getParamTypes(array $params)
    {
        $types = '';

        foreach ($params as $param) {
            if (is_int($param)) {
                $types .= 'i';
            } elseif (is_float($param)) {
                $types .= 'd';
            } else {
                $types .= 's';
            }
        }

        return $types;
    }

    protected function fetchAll($sql, array $params = array())
    {
        $stmt = $this->prepareAndExecute($sql, $params);
        if (!$stmt) {
            return array();
        }

        $result = $stmt->get_result();
        if (!$result) {
            $stmt->close();
            return array();
        }

        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $rows;
    }

    protected function executeStatement($sql, array $params = array())
    {
        $stmt = $this->prepareAndExecute($sql, $params);
        if (!$stmt) {
            return false;
        }

        $ok = $stmt->affected_rows >= 0;
        $stmt->close();

        return $ok;
    }

    protected function tableExists($table)
    {
        // NOTE: previously this used "SHOW TABLES LIKE ?". Binding a placeholder
        // into a SHOW statement is unreliable across MySQL/MariaDB versions —
        // mysqli::prepare() can return false for it, which made this method
        // always report "false" even when the table existed, silently
        // short-circuiting fetchNotificationRows()/fetchFallbackRows() to
        // return empty arrays. information_schema.tables is a normal SELECT,
        // so placeholder binding works correctly here.
        $name = $table;
        $schema = '';
        if (strpos($table, '`.`') !== false) {
            $parts = explode('`.`', $table, 2);
            $schema = $parts[0];
            $name = $parts[1];
        }
        if ($schema === '') {
            $rows = $this->fetchAll(
                "SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ? LIMIT 1",
                array($name)
            );
        } else {
            $rows = $this->fetchAll(
                "SELECT 1 FROM information_schema.tables WHERE table_schema = ? AND table_name = ? LIMIT 1",
                array($schema, $name)
            );
        }
        return !empty($rows);
    }

    protected function decodeJson($json)
    {
        if (!is_string($json) || trim($json) === '') {
            return array();
        }

        $data = json_decode($json, true);
        return is_array($data) ? $data : array();
    }

    protected function formatRelativeTime($dateTime)
    {
        $time = strtotime((string) $dateTime);
        if (!$time) {
            return '';
        }

        $diff = time() - $time;
        if ($diff < 60) {
            return 'Just now';
        }
        if ($diff < 3600) {
            return floor($diff / 60) . ' min ago';
        }
        if ($diff < 86400) {
            return floor($diff / 3600) . ' hr ago';
        }
        if ($diff < 604800) {
            return floor($diff / 86400) . ' day' . (floor($diff / 86400) === 1 ? '' : 's') . ' ago';
        }

        return date('d M Y', $time);
    }

    protected function severityFrom($priority, $requestStatus = '', $fulfillmentStatus = '', $notificationType = '')
    {
        $priority = strtolower((string) $priority);
        $requestStatus = strtolower((string) $requestStatus);
        $fulfillmentStatus = strtolower((string) $fulfillmentStatus);
        $notificationType = strtolower((string) $notificationType);

        if ($priority === 'urgent' || in_array($requestStatus, array('shortage', 'rejected', 'cancelled'), true) || strpos($fulfillmentStatus, 'shortage') !== false || strpos($notificationType, 'critical') !== false) {
            return 'critical';
        }

        if ($priority === 'high' || in_array($requestStatus, array('submitted', 'under_review'), true) || in_array($fulfillmentStatus, array('pending', 'not_started'), true)) {
            return 'warning';
        }

        if (in_array($requestStatus, array('approved', 'completed', 'closed'), true) || strpos($notificationType, 'approved') !== false) {
            return 'success';
        }

        return 'info';
    }

    protected function normalizeNotificationRow(array $row)
    {
        $payload = $this->decodeJson($row['payload_json'] ?? '');
        $requestId = (int) ($row['request_id'] ?? 0);
        if ($requestId <= 0) {
            $requestId = (int) ($row['reference_id'] ?? 0);
        }
        if ($requestId <= 0 && isset($payload['request_id'])) {
            $requestId = (int) $payload['request_id'];
        }

        $requestNo = (string) ($row['request_no'] ?? '');
        $requestTitle = (string) ($row['request_title'] ?? '');
        $priority = (string) ($row['priority'] ?? ($row['request_priority'] ?? 'normal'));
        $requestStatus = (string) ($row['request_status'] ?? '');
        $fulfillmentStatus = (string) ($row['fulfillment_status'] ?? '');
        $title = trim((string) ($row['title'] ?? 'Request update'));
        $message = trim((string) ($row['message'] ?? ''));

        if ($message === '' && ($requestNo !== '' || $requestTitle !== '')) {
            $message = trim($requestNo . ' - ' . $requestTitle, ' -');
        }

        return array(
            'id' => 'notification_' . (int) ($row['id'] ?? 0),
            'notification_id' => (int) ($row['id'] ?? 0),
            'request_id' => $requestId,
            'request_no' => $requestNo,
            'request_title' => $requestTitle,
            'title' => $title !== '' ? $title : 'Request update',
            'message' => $message,
            'type' => (string) ($row['notification_type'] ?? 'request'),
            'severity' => $this->severityFrom($priority, $requestStatus, $fulfillmentStatus, $row['notification_type'] ?? ''),
            'priority' => $priority,
            'request_status' => $requestStatus,
            'approval_status' => (string) ($row['approval_status'] ?? ''),
            'fulfillment_status' => $fulfillmentStatus,
            'target_page' => 'requests',
            'target_url' => (string) ($row['action_url'] ?? ('inventory?page=requests&request_id=' . $requestId)),
            'created_at' => (string) ($row['created_at'] ?? ''),
            'time_label' => $this->formatRelativeTime($row['created_at'] ?? ''),
            'is_read' => !empty($row['read_id']),
            'is_actionable' => empty($row['read_id']) && !in_array(strtolower($requestStatus), array('completed', 'closed', 'cancelled', 'rejected'), true),
        );
    }

    protected function fallbackRequestNotification(array $row)
    {
        $createdAt = !empty($row['updated_at']) ? $row['updated_at'] : ($row['created_at'] ?? '');
        $requestId = (int) ($row['id'] ?? 0);
        $priority = (string) ($row['priority'] ?? 'normal');
        $requestStatus = (string) ($row['request_status'] ?? '');
        $fulfillmentStatus = (string) ($row['fulfillment_status'] ?? '');
        $requestNo = (string) ($row['request_no'] ?? '');
        $requestTitle = (string) ($row['request_title'] ?? 'Request');
        $itemCount = (int) ($row['item_count'] ?? 0);
        $shortageQty = (float) ($row['total_shortage_qty'] ?? 0);

        $title = 'Request needs review';
        if ($shortageQty > 0 || strtolower($requestStatus) === 'shortage') {
            $title = 'Shortage request';
        } elseif (strtolower($requestStatus) === 'submitted') {
            $title = 'New request submitted';
        } elseif (strtolower($requestStatus) === 'approved') {
            $title = 'Approved request';
        } elseif (strtolower($fulfillmentStatus) === 'not_started') {
            $title = 'Stock action pending';
        }

        $message = trim($requestNo . ' - ' . $requestTitle, ' -');
        if ($itemCount > 0) {
            $message .= ' · ' . $itemCount . ' item' . ($itemCount === 1 ? '' : 's');
        }

        return array(
            'id' => 'request_' . $requestId,
            'notification_id' => 0,
            'request_id' => $requestId,
            'request_no' => $requestNo,
            'request_title' => $requestTitle,
            'title' => $title,
            'message' => $message,
            'type' => 'request_fallback',
            'severity' => $this->severityFrom($priority, $requestStatus, $fulfillmentStatus, ''),
            'priority' => $priority,
            'request_status' => $requestStatus,
            'approval_status' => (string) ($row['approval_status'] ?? ''),
            'fulfillment_status' => $fulfillmentStatus,
            'target_page' => 'requests',
            'target_url' => 'inventory?page=requests&request_id=' . $requestId,
            'created_at' => (string) $createdAt,
            'time_label' => $this->formatRelativeTime($createdAt),
            'is_read' => false,
            'is_actionable' => true,
        );
    }

    protected function fetchNotificationRows(array $context, $limit)
    {
        if (!$this->tableExists($this->tableName('notifications')) || !$this->tableExists($this->tableName('notification_reads'))) {
            return array();
        }

        $notifications = $this->tableName('notifications');
        $reads = $this->tableName('notification_reads');
        $requests = $this->tableName('requests');
        $items = $this->tableName('request_items');
        $brandId = $this->scopeBrand($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? 0);
        $userId = (int) ($context['user_id'] ?? 0);

        $sql = "
            SELECT
                n.*,
                nr.id AS read_id,
                nr.is_dismissed,
                r.id AS request_id,
                r.request_no,
                r.request_title,
                r.request_status,
                r.approval_status,
                r.fulfillment_status,
                r.priority AS request_priority,
                r.updated_at AS request_updated_at,
                (
                    SELECT COUNT(*)
                    FROM `{$items}` ri
                    WHERE ri.request_id = r.id
                      AND ri.status != 'deleted'
                ) AS item_count
            FROM `{$notifications}` n
            LEFT JOIN `{$reads}` nr
                   ON nr.notification_id = n.id
                  AND nr.user_id = ?
                  AND nr.status = 'active'
                  AND nr.is_dismissed = 0
            LEFT JOIN `{$requests}` r
                   ON n.reference_type IN ('erp_request', 'request')
                  AND n.reference_id = r.id
            WHERE n.status = 'active'
              AND (n.expires_at IS NULL OR n.expires_at >= NOW())
              AND n.brand_id = ?
              AND n.branch_id = ?
              AND (n.target_user_id IS NULL OR n.target_user_id = 0 OR n.target_user_id = ? OR n.is_broadcast = 1)
              AND (
                    n.reference_type IN ('erp_request', 'request')
                    OR n.module_key IN ('inventory', 'requests', 'procurement', 'finance', 'erp')
                    OR n.module_key IS NULL
                  )
            ORDER BY
                CASE WHEN nr.id IS NULL THEN 0 ELSE 1 END ASC,
                n.created_at DESC,
                n.id DESC
            LIMIT " . (int) $limit;

        return $this->fetchAll($sql, array($userId, $brandId, $branchId, $userId));
    }

    protected function fetchFallbackRows(array $context, $limit)
    {
        if (!$this->tableExists($this->tableName('requests'))) {
            return array();
        }

        $requests = $this->tableName('requests');
        $items = $this->tableName('request_items');
        $brandId = $this->scopeBrand($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? 0);

        $where = array(
            'r.brand_id = ?',
            "r.status != 'deleted'",
            "r.request_status NOT IN ('completed', 'closed', 'cancelled', 'rejected')",
            "(r.source_module = 'inventory' OR r.target_module = 'inventory' OR r.request_type LIKE '%stock%' OR r.request_category LIKE '%inventory%')"
        );
        $params = array($brandId);

        $branchId = \App\Services\ERP\FactorBranchId::normalize($branchId);
        if ($branchId === '') {
            $where[] = '1 = 0';
        } else {
            $where[] = 'r.branch_id = ?';
            $params[] = $branchId;
        }

        $sql = "
            SELECT
                r.*,
                (
                    SELECT COUNT(*)
                    FROM `{$items}` ri
                    WHERE ri.request_id = r.id
                      AND ri.status != 'deleted'
                ) AS item_count,
                (
                    SELECT COALESCE(SUM(ri.shortage_qty), 0)
                    FROM `{$items}` ri
                    WHERE ri.request_id = r.id
                      AND ri.status != 'deleted'
                ) AS total_shortage_qty
            FROM `{$requests}` r
            WHERE " . implode(' AND ', $where) . "
            ORDER BY
                FIELD(r.priority, 'urgent', 'high', 'normal', 'low'),
                CASE
                    WHEN r.request_status IN ('submitted', 'under_review', 'shortage') THEN 0
                    WHEN r.fulfillment_status IN ('not_started', 'pending') THEN 1
                    ELSE 2
                END ASC,
                COALESCE(r.updated_at, r.created_at) DESC,
                r.id DESC
            LIMIT " . (int) $limit;

        return $this->fetchAll($sql, $params);
    }

    public function getNavbarNotifications(array $context, array $filters = array())
    {
        $limit = (int) ($filters['limit'] ?? 12);
        if ($limit <= 0 || $limit > 30) {
            $limit = 12;
        }

        $items = array();
        $rows = $this->fetchNotificationRows($context, $limit);

        foreach ($rows as $row) {
            $item = $this->normalizeNotificationRow($row);
            if (!empty($item['request_id']) || $item['message'] !== '') {
                $items[] = $item;
            }
        }

        if (empty($items)) {
            $fallbackRows = $this->fetchFallbackRows($context, $limit);
            foreach ($fallbackRows as $row) {
                $items[] = $this->fallbackRequestNotification($row);
            }
        }

        $unreadCount = 0;
        foreach ($items as $item) {
            if (empty($item['is_read'])) {
                $unreadCount++;
            }
        }

        return array(
            'unread_count' => $unreadCount,
            'items' => array_slice($items, 0, $limit),
            'source' => !empty($rows) ? 'inventory_notifications' : 'erp_requests_fallback',
        );
    }

    public function markRead(array $context, $notificationId)
    {
        $notificationId = (int) $notificationId;
        $userId = (int) ($context['user_id'] ?? 0);

        if ($notificationId <= 0 || $userId <= 0) {
            return array('read' => false, 'reason' => 'No notification record to mark.');
        }

        if (!$this->tableExists($this->tableName('notification_reads'))) {
            return array('read' => false, 'reason' => 'Notification read table is not available.');
        }

        $reads = $this->tableName('notification_reads');
        $sql = "
            INSERT INTO `{$reads}`
                (`notification_id`, `user_id`, `read_at`, `is_dismissed`, `dismissed_at`, `status`)
            VALUES
                (?, ?, ?, 0, NULL, 'active')
            ON DUPLICATE KEY UPDATE
                `read_at` = VALUES(`read_at`),
                `is_dismissed` = 0,
                `dismissed_at` = NULL,
                `status` = 'active'
        ";

        $ok = $this->executeStatement($sql, array($notificationId, $userId, $this->now()));
        return array('read' => $ok);
    }

    public function markAllRead(array $context)
    {
        $rows = $this->fetchNotificationRows($context, 30);
        $count = 0;

        foreach ($rows as $row) {
            if (empty($row['read_id']) && !empty($row['id'])) {
                $result = $this->markRead($context, (int) $row['id']);
                if (!empty($result['read'])) {
                    $count++;
                }
            }
        }

        return array('read_count' => $count);
    }
}