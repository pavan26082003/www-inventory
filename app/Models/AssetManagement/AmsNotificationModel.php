<?php

namespace App\Models\AssetManagement;

/**
 * User-scoped Asset Management notification preferences and activity feed.
 * Notifications are derived from existing immutable asset events and workflow
 * records, so existing business workflows do not need to be rewritten.
 */
class AmsNotificationModel extends AssetManagementBaseModel
{
    protected $preferenceTable = 'amserp_notification_preferences';
    protected $readTable = 'amserp_notification_reads';

    protected $categoryDefaults = array(
        'requests' => true,
        'custody' => true,
        'service' => true,
        'incidents' => true,
        'disposal' => true,
        'finance' => true,
        'audits' => true,
        'system' => true,
    );

    public function __construct()
    {
        parent::__construct();
        $this->ensureSchema();
    }

    public function getPreferences(array $user)
    {
        $brandId = (int) ($user['brand_id'] ?? 0);
        $userId = $this->actorId($user);
        if ($brandId <= 0 || $userId <= 0) {
            throw new \InvalidArgumentException('User and brand are required.');
        }

        $row = $this->db->table($this->preferenceTable)
            ->where('brand_id', $brandId)
            ->where('user_id', $userId)
            ->get(1)->getRowArray();

        $categories = $this->categoryDefaults;
        if ($row && !empty($row['categories_json'])) {
            $decoded = json_decode((string) $row['categories_json'], true);
            if (is_array($decoded)) {
                foreach ($categories as $key => $default) {
                    if (array_key_exists($key, $decoded)) {
                        $categories[$key] = (bool) $decoded[$key];
                    }
                }
            }
        }

        return array(
            'in_app_enabled' => $row ? (bool) ($row['in_app_enabled'] ?? 1) : true,
            'show_badge' => $row ? (bool) ($row['show_badge'] ?? 1) : true,
            'desktop_enabled' => $row ? (bool) ($row['desktop_enabled'] ?? 0) : false,
            'priority_only' => $row ? (bool) ($row['priority_only'] ?? 0) : false,
            'notify_own_actions' => $row ? (bool) ($row['notify_own_actions'] ?? 0) : false,
            'refresh_interval_seconds' => $this->normalizeInterval($row['refresh_interval_seconds'] ?? 60),
            'quiet_hours_enabled' => $row ? (bool) ($row['quiet_hours_enabled'] ?? 0) : false,
            'quiet_from' => $this->timeValue($row['quiet_from'] ?? '20:00:00', '20:00'),
            'quiet_to' => $this->timeValue($row['quiet_to'] ?? '08:00:00', '08:00'),
            'timezone' => trim((string) ($row['timezone'] ?? 'Asia/Kolkata')) ?: 'Asia/Kolkata',
            'categories' => $categories,
            'updated_at' => (string) ($row['updated_at'] ?? ''),
        );
    }

    public function savePreferences(array $user, array $input)
    {
        $brandId = (int) ($user['brand_id'] ?? 0);
        $userId = $this->actorId($user);
        if ($brandId <= 0 || $userId <= 0) {
            throw new \InvalidArgumentException('User and brand are required.');
        }

        $categories = $this->categoryDefaults;
        $incomingCategories = is_array($input['categories'] ?? null) ? $input['categories'] : array();
        foreach ($categories as $key => $default) {
            if (array_key_exists($key, $incomingCategories)) {
                $categories[$key] = $this->boolValue($incomingCategories[$key]);
            }
        }

        $quietFrom = $this->validateTime($input['quiet_from'] ?? '20:00', 'Quiet hours start');
        $quietTo = $this->validateTime($input['quiet_to'] ?? '08:00', 'Quiet hours end');
        $timezone = trim((string) ($input['timezone'] ?? 'Asia/Kolkata'));
        if ($timezone === '' || strlen($timezone) > 80) {
            $timezone = 'Asia/Kolkata';
        }
        try {
            new \DateTimeZone($timezone);
        } catch (\Throwable $e) {
            throw new \InvalidArgumentException('Select a valid timezone.');
        }

        $now = date('Y-m-d H:i:s');
        $data = array(
            'in_app_enabled' => $this->boolValue($input['in_app_enabled'] ?? true) ? 1 : 0,
            'show_badge' => $this->boolValue($input['show_badge'] ?? true) ? 1 : 0,
            'desktop_enabled' => $this->boolValue($input['desktop_enabled'] ?? false) ? 1 : 0,
            'priority_only' => $this->boolValue($input['priority_only'] ?? false) ? 1 : 0,
            'notify_own_actions' => $this->boolValue($input['notify_own_actions'] ?? false) ? 1 : 0,
            'refresh_interval_seconds' => $this->normalizeInterval($input['refresh_interval_seconds'] ?? 60),
            'quiet_hours_enabled' => $this->boolValue($input['quiet_hours_enabled'] ?? false) ? 1 : 0,
            'quiet_from' => $quietFrom . ':00',
            'quiet_to' => $quietTo . ':00',
            'timezone' => $timezone,
            'categories_json' => json_encode($categories, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'updated_by_user_id' => $userId,
            'updated_at' => $now,
        );

        $existing = $this->db->table($this->preferenceTable)
            ->where('brand_id', $brandId)
            ->where('user_id', $userId)
            ->get(1)->getRowArray();

        if ($existing) {
            $this->db->table($this->preferenceTable)->where('id', (int) $existing['id'])->update($data);
        } else {
            $data['brand_id'] = $brandId;
            $data['user_id'] = $userId;
            $data['created_at'] = $now;
            $this->db->table($this->preferenceTable)->insert($data);
        }

        $this->event($brandId, '', 'notification_preferences', $userId, 'notification_preferences_updated', 'saved', $user, array(
            'categories' => $categories,
            'in_app_enabled' => (bool) $data['in_app_enabled'],
            'desktop_enabled' => (bool) $data['desktop_enabled'],
            'priority_only' => (bool) $data['priority_only'],
        ));

        return $this->getPreferences($user);
    }

    public function feed(array $user, $limit = 20)
    {
        $brandId = (int) ($user['brand_id'] ?? 0);
        $userId = $this->actorId($user);
        $limit = min(50, max(5, (int) $limit));
        $preferences = $this->getPreferences($user);

        if (empty($preferences['in_app_enabled'])) {
            return array(
                'rows' => array(),
                'unread_count' => 0,
                'preferences' => $preferences,
                'quiet_mode' => $this->isQuietNow($preferences),
                'disabled' => true,
            );
        }

        $items = array();
        $staff = $this->isStaff($user);
        $ownActions = !empty($preferences['notify_own_actions']);
        $sourceLimit = min(140, max(40, $limit * 4));

        if ($this->db->tableExists('amserp_ops_tickets')) {
            $builder = $this->db->table('amserp_ops_tickets')
                ->select('id,ticket_no,ticket_type,asset_id,asset_name,status,priority,employee_user_id,employee_name,created_by_user_id,updated_by_user_id,created_at,updated_at')
                ->where('brand_id', $brandId)
                ->where('deleted', 0);
            if ($staff) {
                $builder->groupStart()
                    ->where('employee_user_id', $userId)
                    ->orWhere('created_by_user_id', $userId)
                    ->groupEnd();
            } elseif (!$ownActions) {
                $builder->groupStart()
                    ->where('updated_by_user_id !=', $userId)
                    ->orWhere('updated_by_user_id', null)
                    ->groupEnd();
            }
            $tickets = $builder->orderBy('updated_at', 'DESC')->limit($sourceLimit)->get()->getResultArray();
            foreach ($tickets as $row) {
                $item = $this->ticketNotification($row);
                if ($item && $this->allowedByPreferences($item, $preferences)) {
                    $items[] = $item;
                }
            }
        }

        if ($this->db->tableExists('amserp_asset_events')) {
            $builder = $this->db->table('amserp_asset_events')
                ->select('id,asset_id,registration_id,entity_type,entity_id,event_type,status,actor_user_id,actor_name,payload_json,created_at')
                ->where('brand_id', $brandId);

            if ($staff) {
                $assetIds = $this->userAssetIds($brandId, $userId);
                $builder->groupStart()->where('actor_user_id', $userId);
                if ($assetIds) {
                    $builder->orWhereIn('asset_id', $assetIds);
                }
                $builder->groupEnd();
            } elseif (!$ownActions) {
                $builder->groupStart()
                    ->where('actor_user_id !=', $userId)
                    ->orWhere('actor_user_id', null)
                    ->groupEnd();
            }

            $events = $builder->orderBy('created_at', 'DESC')->limit($sourceLimit)->get()->getResultArray();
            foreach ($events as $row) {
                $item = $this->eventNotification($row);
                if ($item && $this->allowedByPreferences($item, $preferences)) {
                    $items[] = $item;
                }
            }
        }

        usort($items, static function ($a, $b) {
            return strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? ''));
        });

        $deduped = array();
        $seen = array();
        foreach ($items as $item) {
            $fingerprint = implode('|', array(
                (string) ($item['category'] ?? ''),
                (string) ($item['reference'] ?? ''),
                (string) ($item['status'] ?? ''),
                substr((string) ($item['created_at'] ?? ''), 0, 16),
            ));
            if (isset($seen[$fingerprint])) {
                continue;
            }
            $seen[$fingerprint] = true;
            $deduped[] = $item;
            if (count($deduped) >= $limit) {
                break;
            }
        }

        $keys = array_values(array_filter(array_map(static function ($row) {
            return (string) ($row['key'] ?? '');
        }, $deduped)));
        $readMap = $this->readMap($brandId, $userId, $keys);
        $unread = 0;
        foreach ($deduped as &$row) {
            $row['read'] = isset($readMap[(string) $row['key']]);
            if (!$row['read']) {
                $unread++;
            }
        }
        unset($row);

        return array(
            'rows' => $deduped,
            'unread_count' => $unread,
            'preferences' => $preferences,
            'quiet_mode' => $this->isQuietNow($preferences),
            'disabled' => false,
        );
    }

    public function markRead(array $user, $key)
    {
        $brandId = (int) ($user['brand_id'] ?? 0);
        $userId = $this->actorId($user);
        $key = trim((string) $key);
        if ($key === '' || strlen($key) > 190 || !preg_match('/^(event|ticket):[A-Za-z0-9:_\-.]+$/', $key)) {
            throw new \InvalidArgumentException('Notification key is invalid.');
        }
        $this->storeReadKey($brandId, $userId, $key);
        return array('key' => $key, 'read' => true);
    }

    public function markAllRead(array $user)
    {
        $feed = $this->feed($user, 50);
        $brandId = (int) ($user['brand_id'] ?? 0);
        $userId = $this->actorId($user);
        $count = 0;
        foreach ($feed['rows'] as $row) {
            if (empty($row['read']) && !empty($row['key'])) {
                $this->storeReadKey($brandId, $userId, (string) $row['key']);
                $count++;
            }
        }
        return array('marked_read' => $count, 'unread_count' => 0);
    }

    protected function storeReadKey($brandId, $userId, $key)
    {
        $existing = $this->db->table($this->readTable)
            ->where('brand_id', (int) $brandId)
            ->where('user_id', (int) $userId)
            ->where('notification_key', (string) $key)
            ->get(1)->getRowArray();
        if ($existing) {
            return;
        }
        $this->db->table($this->readTable)->insert(array(
            'brand_id' => (int) $brandId,
            'user_id' => (int) $userId,
            'notification_key' => (string) $key,
            'read_at' => date('Y-m-d H:i:s'),
            'created_at' => date('Y-m-d H:i:s'),
        ));
    }

    protected function readMap($brandId, $userId, array $keys)
    {
        if (!$keys) {
            return array();
        }
        $rows = $this->db->table($this->readTable)
            ->select('notification_key')
            ->where('brand_id', (int) $brandId)
            ->where('user_id', (int) $userId)
            ->whereIn('notification_key', $keys)
            ->get()->getResultArray();
        $map = array();
        foreach ($rows as $row) {
            $map[(string) ($row['notification_key'] ?? '')] = true;
        }
        return $map;
    }

    protected function userAssetIds($brandId, $userId)
    {
        if (!$this->db->tableExists('amserp_asset_assignments')) {
            return array();
        }
        $rows = $this->db->table('amserp_asset_assignments')
            ->select('display_asset_id')
            ->where('brand_id', (int) $brandId)
            ->where('employee_user_id', (int) $userId)
            ->where('assignment_status', 'active')
            ->where('deleted', 0)
            ->orderBy('id', 'DESC')
            ->limit(250)->get()->getResultArray();
        $ids = array();
        foreach ($rows as $row) {
            $id = trim((string) ($row['display_asset_id'] ?? ''));
            if ($id !== '') {
                $ids[$id] = true;
            }
        }
        return array_keys($ids);
    }

    protected function ticketNotification(array $row)
    {
        $type = strtolower((string) ($row['ticket_type'] ?? 'system'));
        $status = strtolower((string) ($row['status'] ?? 'updated'));
        $category = $this->categoryFor($type . ' ' . $status);
        $reference = trim((string) ($row['ticket_no'] ?? '')) ?: ('Ticket #' . (int) ($row['id'] ?? 0));
        $asset = trim((string) ($row['asset_name'] ?? $row['asset_id'] ?? ''));
        $label = $this->humanize($type);
        $statusLabel = $this->humanize($status);
        $updatedAt = (string) ($row['updated_at'] ?? $row['created_at'] ?? '');
        $title = $label . ' updated';
        $message = $reference . ($asset !== '' ? (' · ' . $asset) : '') . ' is ' . strtolower($statusLabel) . '.';
        if ($type === 'exit_clearance') {
            if ($status === 'submitted') {
                $title = 'Asset submission requested';
                $message = $reference . ' · Submit all assigned company assets to Asset Admin.';
            } elseif ($status === 'in_progress') {
                $title = 'Asset handover in progress';
                $message = $reference . ' · Assets are being submitted and received individually during Exit Clearance.';
            } elseif (in_array($status, array('completed', 'closed'), true)) {
                $title = 'Asset clearance completed';
                $message = $reference . ' · All AMS asset assignments have been cleared.';
            } elseif ($status === 'cancelled') {
                $title = 'Asset clearance cancelled';
                $message = $reference . ' · The Asset Exit Clearance request was cancelled.';
            }
        }

        return array(
            'key' => 'ticket:' . (int) ($row['id'] ?? 0) . ':' . preg_replace('/[^0-9]/', '', $updatedAt) . ':' . $status,
            'category' => $category,
            'priority' => $this->priorityFor((string) ($row['priority'] ?? ''), $status, $type),
            'title' => $title,
            'message' => $message,
            'reference' => $reference,
            'asset_id' => (string) ($row['asset_id'] ?? ''),
            'status' => $status,
            'actor' => (string) ($row['employee_name'] ?? ''),
            'created_at' => $updatedAt,
            'target_page' => $this->targetPage($category, $type),
            'source' => 'workflow',
        );
    }

    protected function eventNotification(array $row)
    {
        $eventType = strtolower(trim((string) ($row['event_type'] ?? 'asset_event')));
        if ($eventType === 'notification_preferences_updated') {
            return null;
        }
        $status = strtolower(trim((string) ($row['status'] ?? 'updated')));
        $category = $this->categoryFor($eventType . ' ' . (string) ($row['entity_type'] ?? ''));
        $reference = trim((string) ($row['asset_id'] ?? ''));
        if ($reference === '') {
            $reference = $this->humanize((string) ($row['entity_type'] ?? 'Asset Management'));
        }
        return array(
            'key' => 'event:' . (int) ($row['id'] ?? 0),
            'category' => $category,
            'priority' => $this->priorityFor('', $status, $eventType),
            'title' => $this->humanize($eventType),
            'message' => $reference . ($status !== '' ? (' · ' . $this->humanize($status)) : ''),
            'reference' => $reference,
            'asset_id' => (string) ($row['asset_id'] ?? ''),
            'status' => $status,
            'actor' => (string) ($row['actor_name'] ?? ''),
            'created_at' => (string) ($row['created_at'] ?? ''),
            'target_page' => $this->targetPage($category, $eventType),
            'source' => 'audit_event',
        );
    }

    protected function allowedByPreferences(array $item, array $preferences)
    {
        $category = (string) ($item['category'] ?? 'system');
        if (empty($preferences['categories'][$category])) {
            return false;
        }
        if (!empty($preferences['priority_only']) && !in_array((string) ($item['priority'] ?? ''), array('high', 'critical'), true)) {
            return false;
        }
        return true;
    }

    protected function categoryFor($text)
    {
        $text = strtolower((string) $text);
        if (preg_match('/disposal|disposed|scrap|write.?off/', $text)) return 'disposal';
        if (preg_match('/incident|damage|loss|lost|stolen|theft|compromis/', $text)) return 'incidents';
        if (preg_match('/finance|payment|receipt|refund|invoice|settlement/', $text)) return 'finance';
        if (preg_match('/repair|maintenance|renewal|warranty|service/', $text)) return 'service';
        if (preg_match('/exit[_\- ]?clearance|assignment|transfer|return|recover|custody/', $text)) return 'custody';
        if (preg_match('/audit|verify|verification/', $text)) return 'audits';
        if (preg_match('/request|procurement|quotation|purchase|approval/', $text)) return 'requests';
        return 'system';
    }

    protected function targetPage($category, $source)
    {
        if (preg_match('/exit[_\- ]?clearance|offboard/', strtolower((string) $source))) {
            return 'exit-clearance';
        }
        switch ($category) {
            case 'requests': return 'asset-requests';
            case 'custody':
                return preg_match('/return|recover/', (string) $source) ? 'returns-recovery' : 'transfers';
            case 'service': return preg_match('/maintenance/', (string) $source) ? 'maintenance' : 'renewal-and-repairs';
            case 'incidents': return 'incidents';
            case 'disposal': return 'disposal';
            case 'audits': return 'audits';
            case 'finance': return 'finance-requests';
            default: return 'dashboard';
        }
    }

    protected function priorityFor($priority, $status, $source)
    {
        $text = strtolower(trim((string) $priority) . ' ' . trim((string) $status) . ' ' . trim((string) $source));
        if (preg_match('/critical|stolen|theft|lost|overdue|failed|rejected|security/', $text)) return 'critical';
        if (preg_match('/high|pending|due|damage|write.?off|finance/', $text)) return 'high';
        return 'normal';
    }

    protected function isStaff(array $user)
    {
        return in_array(strtolower((string) ($user['role'] ?? 'viewer')), array('viewer', 'staff', 'employee', 'operator', 'restricted'), true);
    }

    protected function isQuietNow(array $preferences)
    {
        if (empty($preferences['quiet_hours_enabled'])) {
            return false;
        }
        try {
            $zone = new \DateTimeZone((string) ($preferences['timezone'] ?? 'Asia/Kolkata'));
            $now = new \DateTime('now', $zone);
            $current = $now->format('H:i');
            $from = (string) ($preferences['quiet_from'] ?? '20:00');
            $to = (string) ($preferences['quiet_to'] ?? '08:00');
            if ($from === $to) {
                return true;
            }
            if ($from < $to) {
                return $current >= $from && $current < $to;
            }
            return $current >= $from || $current < $to;
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function normalizeInterval($value)
    {
        $value = (int) $value;
        $allowed = array(60, 120, 300);
        return in_array($value, $allowed, true) ? $value : 60;
    }

    protected function validateTime($value, $label)
    {
        $value = trim((string) $value);
        if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $value)) {
            throw new \InvalidArgumentException($label . ' must use HH:MM.');
        }
        return $value;
    }

    protected function timeValue($value, $fallback)
    {
        $value = trim((string) $value);
        if (preg_match('/^(\d{2}:\d{2})/', $value, $m)) {
            return $m[1];
        }
        return $fallback;
    }

    protected function boolValue($value)
    {
        if (is_bool($value)) return $value;
        if (is_numeric($value)) return (int) $value === 1;
        return in_array(strtolower(trim((string) $value)), array('1', 'true', 'yes', 'on'), true);
    }

    protected function humanize($value)
    {
        return ucwords(str_replace(array('_', '-'), ' ', trim((string) $value)));
    }
}
