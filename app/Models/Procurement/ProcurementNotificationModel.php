<?php

namespace App\Models\Procurement;

class ProcurementNotificationModel extends ProcurementBaseModel
{
    protected $table = 'proc_pm_notifications';

    public function ensureTable()
    {
        try {
            $this->db->query("CREATE TABLE IF NOT EXISTS `proc_pm_notifications` (
                `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
                `brand_id` bigint UNSIGNED NOT NULL,
                `user_id` bigint UNSIGNED DEFAULT NULL,
                `event_key` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
                `title` varchar(220) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
                `message` text COLLATE utf8mb4_unicode_ci,
                `link_page` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
                `reference_type` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
                `reference_id` bigint UNSIGNED DEFAULT NULL,
                `is_read` tinyint(1) NOT NULL DEFAULT 0,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_proc_notifications_brand_read` (`brand_id`,`is_read`,`created_at`),
                KEY `idx_proc_notifications_event` (`event_key`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        } catch (\Throwable $e) {
        }
    }

    public function record($brandId, $eventKey, $title, $message, array $options = array())
    {
        $brandId = (int)$brandId;
        if ($brandId <= 0) {
            return 0;
        }

        $this->ensureTable();

        $payload = array(
            'brand_id' => $brandId,
            'user_id' => isset($options['user_id']) ? (int)$options['user_id'] : null,
            'event_key' => trim((string)$eventKey),
            'title' => trim((string)$title),
            'message' => trim((string)$message),
            'link_page' => isset($options['link_page']) ? trim((string)$options['link_page']) : null,
            'reference_type' => isset($options['reference_type']) ? trim((string)$options['reference_type']) : null,
            'reference_id' => isset($options['reference_id']) ? (int)$options['reference_id'] : null,
            'is_read' => 0,
            'created_at' => date('Y-m-d H:i:s')
        );

        try {
            $this->db->table($this->table)->insert($payload);
            return (int)$this->db->insertID();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function feed($brandId, $limit = 5)
    {
        $brandId = (int)$brandId;
        $limit = max(1, min(20, (int)$limit));
        $this->ensureTable();

        if ($brandId <= 0) {
            return array();
        }

        try {
            $rows = $this->db->table($this->table)
                ->where('brand_id', $brandId)
                ->orderBy('id', 'DESC')
                ->limit($limit)
                ->get()
                ->getResultArray();

            foreach ($rows as $i => $row) {
                $rows[$i]['time_ago'] = $this->timeAgo(isset($row['created_at']) ? $row['created_at'] : '');
            }

            return $rows;
        } catch (\Throwable $e) {
            return array();
        }
    }

    public function unreadCount($brandId)
    {
        $brandId = (int)$brandId;
        $this->ensureTable();

        if ($brandId <= 0) {
            return 0;
        }

        try {
            return (int)$this->db->table($this->table)
                ->where('brand_id', $brandId)
                ->where('is_read', 0)
                ->countAllResults();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function markRead($brandId, $notificationId)
    {
        $this->ensureTable();

        try {
            $this->db->table($this->table)
                ->where('brand_id', (int)$brandId)
                ->where('id', (int)$notificationId)
                ->update(array('is_read' => 1));
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function markAllRead($brandId)
    {
        $this->ensureTable();

        try {
            $this->db->table($this->table)
                ->where('brand_id', (int)$brandId)
                ->where('is_read', 0)
                ->update(array('is_read' => 1));
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function syncIncomingNotifications($brandId)
    {
        $brandId = (int)$brandId;
        if ($brandId <= 0) {
            return;
        }

        try {
            $incoming = new ProcurementIncomingModel();
            $settings = new ProcurementSettingsModel();
            $rows = $incoming->incomingPurchaseRequests($brandId);

            foreach ($rows as $row) {
                $erpId = (int)($row['erp_request_id'] ?? $row['id'] ?? 0);
                if ($erpId <= 0 || $this->eventExists($brandId, 'inventory_incoming', 'erp_request', $erpId)) {
                    continue;
                }

                $requestNo = trim((string)($row['tracking_request_no'] ?? $row['request_no'] ?? ''));
                $title = trim((string)($row['request_title'] ?? $row['title'] ?? 'Inventory purchase request'));

                $settings->notify(
                    $brandId,
                    'inventory_incoming',
                    'New incoming request',
                    ($requestNo !== '' ? $requestNo . ': ' : '') . $title,
                    array(
                        'link_page' => 'incoming-requests',
                        'reference_type' => 'erp_request',
                        'reference_id' => $erpId
                    )
                );
            }
        } catch (\Throwable $e) {
        }
    }

    private function eventExists($brandId, $eventKey, $referenceType, $referenceId)
    {
        $this->ensureTable();

        try {
            return (int)$this->db->table($this->table)
                ->where('brand_id', (int)$brandId)
                ->where('event_key', (string)$eventKey)
                ->where('reference_type', (string)$referenceType)
                ->where('reference_id', (int)$referenceId)
                ->countAllResults() > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function timeAgo($datetime)
    {
        $timestamp = strtotime((string)$datetime);
        if ($timestamp === false) {
            return '';
        }

        $diff = time() - $timestamp;
        if ($diff < 60) {
            return 'Just now';
        }
        if ($diff < 3600) {
            return (int)floor($diff / 60) . 'm ago';
        }
        if ($diff < 86400) {
            return (int)floor($diff / 3600) . 'h ago';
        }

        return date('d M, H:i', $timestamp);
    }
}
