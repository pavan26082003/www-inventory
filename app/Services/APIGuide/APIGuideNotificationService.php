<?php

namespace App\Services\APIGuide;

use App\Models\APIGuide\APIGuideAdminModel;
use App\Models\APIGuide\APIGuideAdminNotificationReadModel;
use App\Models\APIGuide\APIGuideAuditModel;
use App\Models\APIGuide\APIGuideUserModel;

/**
 * Admin notifications derived from ag_audit_logs.
 *
 * Read/navigation events are ignored. Each Admin has a separate read state.
 *
 * PHP 7.4.33 compatible.
 */
class APIGuideNotificationService
{
    const DROPDOWN_LIMIT = 12;

    /**
     * Meaningful catalogue and access changes already written to history.
     *
     * @return array<int, string>
     */
    public static function notificationActions()
    {
        return array(
            'module.create',
            'module.update',
            'module.delete',
            'module.permanent_delete',
            'group.create',
            'group.delete',
            'endpoint.create',
            'endpoint.update',
            'endpoint.delete',
            'endpoint.archive',
            'endpoint.restore',
            'endpoint.bulk_import',
            'access.role_update',
            'access.permissions_update',
            'developer.role_change',
            'developer.permissions_update',
            'developer.deactivate',
            'developer.reactivate',
            'customer.create',
            'customer.deactivate',
            'customer.reactivate',
        );
    }

    /**
     * @param string $action
     * @return bool
     */
    public static function isAdminNotificationEvent($action)
    {
        return in_array(
            strtolower(trim((string) $action)),
            self::notificationActions(),
            true
        );
    }

    /**
     * @param array $context
     * @return array<string, mixed>
     */
    public function summary(array $context)
    {
        $empty = array(
            'unread' => 0,
            'items' => array(),
        );

        $userId = (int) ($context['api_guide_user_id'] ?? 0);
        if ($userId <= 0) {
            return $empty;
        }

        try {
            $audit = new APIGuideAuditModel();
            $reads = new APIGuideAdminNotificationReadModel();
            $reads->ensureTable();

            $actorErpId = (int) ($context['erp_user_id'] ?? 0);
            $actorMainId = (int) ($context['main_user_id'] ?? 0);
            $rows = $audit->latestNotificationEvents(
                self::notificationActions(),
                $actorErpId,
                $actorMainId,
                self::DROPDOWN_LIMIT
            );
            $unread = $audit->countUnreadNotificationEvents(
                self::notificationActions(),
                $actorErpId,
                $actorMainId,
                $userId
            );

            $ids = array();
            foreach ($rows as $row) {
                $ids[] = (int) ($row['id'] ?? 0);
            }

            $readMap = $reads->readMap($userId, $ids);
            $items = array();

            foreach ($rows as $row) {
                $item = $this->present($row);
                $auditId = (int) ($row['id'] ?? 0);
                $item['unread'] = empty($readMap[$auditId]);
                $item['open_url'] = site_url(
                    'api-guide/admin/notifications/' . $auditId . '/open'
                );
                $items[] = $item;
            }

            return array(
                'unread' => $unread,
                'items' => $items,
            );
        } catch (\Throwable $e) {
            log_message('error', 'API Guide notifications failed: ' . $e->getMessage());
            return $empty;
        }
    }

    /**
     * @param array $context
     * @param int   $auditId
     * @return array<string, mixed>
     */
    public function visibleEvent(array $context, $auditId)
    {
        $auditId = (int) $auditId;
        if ($auditId <= 0) {
            return array();
        }

        $audit = new APIGuideAuditModel();
        $row = $audit->findById($auditId);

        if (
            empty($row)
            || !self::isAdminNotificationEvent((string) ($row['action'] ?? ''))
            || strtolower((string) ($row['status'] ?? 'success')) !== 'success'
            || $this->isOwnEvent($row, $context)
        ) {
            return array();
        }

        $item = $this->present($row);
        $item['href'] = $this->destination($row);

        return $item;
    }

    /**
     * @param int $userId
     * @param int $auditId
     * @return bool
     */
    public function markRead($userId, $auditId)
    {
        return (new APIGuideAdminNotificationReadModel())->markRead(
            (int) $userId,
            (int) $auditId
        );
    }

    /**
     * @param array $context
     * @return bool
     */
    public function markAllRead(array $context)
    {
        $userId = (int) ($context['api_guide_user_id'] ?? 0);
        if ($userId <= 0) {
            return false;
        }

        $reads = new APIGuideAdminNotificationReadModel();
        if (!$reads->ensureTable()) {
            return false;
        }

        return (new APIGuideAuditModel())->markAllNotificationEventsRead(
            self::notificationActions(),
            (int) ($context['erp_user_id'] ?? 0),
            (int) ($context['main_user_id'] ?? 0),
            $userId
        );
    }

    /**
     * @param array $row
     * @param array $context
     * @return bool
     */
    public function isOwnEvent(array $row, array $context)
    {
        $erpId = (int) ($context['erp_user_id'] ?? 0);
        $mainId = (int) ($context['main_user_id'] ?? 0);
        $actorErp = (int) ($row['actor_erp_user_id'] ?? 0);
        $actorMain = (int) ($row['actor_main_user_id'] ?? 0);

        if ($erpId > 0 && $actorErp === $erpId) {
            return true;
        }

        if ($mainId > 0 && $actorMain === $mainId) {
            return true;
        }

        return false;
    }

    /**
     * @param array $row
     * @return array<string, string>
     */
    public function present(array $row)
    {
        $action = strtolower(trim((string) ($row['action'] ?? '')));
        $after = $this->decodeJson($row['after_json'] ?? '');
        $before = $this->decodeJson($row['before_json'] ?? '');
        $metadata = $this->decodeJson($row['metadata_json'] ?? '');
        $actor = trim((string) ($row['actor_name'] ?? ''));
        if ($actor === '') {
            $actor = 'Someone';
        }

        $endpoint = array();
        $module = array();
        $group = array();
        $resourceId = (int) ($row['resource_id'] ?? 0);
        $moduleSlug = trim((string) ($row['module_slug'] ?? ''));

        if ((string) ($row['resource_type'] ?? '') === 'endpoint' && $resourceId > 0) {
            $endpoint = (new APIGuideAdminModel())->getEndpointById($resourceId);
        }
        if ((string) ($row['resource_type'] ?? '') === 'group' && $resourceId > 0) {
            $group = (new APIGuideAdminModel())->getGroupById($resourceId);
        }
        if ($moduleSlug !== '') {
            $module = (new APIGuideAdminModel())->getModuleBySlug($moduleSlug);
        } elseif (!empty($endpoint['module_slug'])) {
            $module = (new APIGuideAdminModel())->getModuleBySlug(
                (string) $endpoint['module_slug']
            );
        } elseif (!empty($group['module_id'])) {
            $module = (new APIGuideAdminModel())->getModuleById(
                (int) $group['module_id']
            );
        } elseif ((string) ($row['resource_type'] ?? '') === 'module' && $resourceId > 0) {
            $module = (new APIGuideAdminModel())->getModuleById($resourceId);
        }

        $apiTitle = $this->firstText(array(
            $endpoint['name'] ?? '',
            $after['name'] ?? '',
            $before['name'] ?? '',
        ));
        $moduleTitle = $this->firstText(array(
            $group['name'] ?? '',
            $after['name'] ?? '',
            $before['name'] ?? '',
        ));
        $softwareTitle = $this->firstText(array(
            $module['name'] ?? '',
            $endpoint['module_name'] ?? '',
        ));
        $groupTitle = $this->firstText(array(
            $endpoint['group_name'] ?? '',
            $group['name'] ?? '',
        ));

        $title = $actor . ' changed the API Guide';
        $contextLine = '';

        if ($action === 'module.create') {
            $title = $actor . ' added software' . $this->quoted($softwareTitle !== '' ? $softwareTitle : $moduleTitle);
        } elseif ($action === 'module.delete') {
            $title = $actor . ' archived software' . $this->quoted($softwareTitle !== '' ? $softwareTitle : $moduleTitle);
        } elseif ($action === 'module.permanent_delete') {
            $title = $actor . ' deleted software' . $this->quoted($this->firstText(array(
                $before['name'] ?? '',
                $softwareTitle,
            )));
        } elseif ($action === 'module.update') {
            $restored = strtolower((string) ($before['status'] ?? '')) === 'archived'
                && strtolower((string) ($after['status'] ?? '')) === 'active';
            $title = $actor . ($restored ? ' restored software' : ' updated software')
                . $this->quoted($softwareTitle !== '' ? $softwareTitle : $moduleTitle);
        } elseif ($action === 'group.create') {
            $title = $actor . ' added module' . $this->quoted($groupTitle !== '' ? $groupTitle : $moduleTitle);
            $contextLine = $softwareTitle;
        } elseif ($action === 'group.delete') {
            $title = $actor . ' deleted module' . $this->quoted($this->firstText(array(
                $before['name'] ?? '',
                $groupTitle,
                $moduleTitle,
            )));
            $contextLine = $softwareTitle;
        } elseif ($action === 'endpoint.create') {
            $title = $actor . ' added API' . $this->quoted($apiTitle);
            $contextLine = $this->contextLine($softwareTitle, $groupTitle);
        } elseif ($action === 'endpoint.update') {
            $title = $actor . ' edited API' . $this->quoted($apiTitle);
            $contextLine = $this->contextLine($softwareTitle, $groupTitle);
        } elseif ($action === 'endpoint.archive') {
            $title = $actor . ' archived API' . $this->quoted($apiTitle);
            $contextLine = $this->contextLine($softwareTitle, $groupTitle);
        } elseif ($action === 'endpoint.restore') {
            $title = $actor . ' restored API' . $this->quoted($apiTitle);
            $contextLine = $this->contextLine($softwareTitle, $groupTitle);
        } elseif ($action === 'endpoint.delete') {
            $title = $actor . ' deleted API' . $this->quoted($this->firstText(array(
                $before['name'] ?? '',
                $apiTitle,
            )));
            $contextLine = $this->contextLine($softwareTitle, $groupTitle);
        } elseif ($action === 'endpoint.bulk_import') {
            $imported = (int) ($metadata['imported'] ?? 0);
            $title = $actor . ' imported'
                . ($imported > 0 ? ' ' . $imported : '')
                . ' API' . ($imported === 1 ? '' : 's');
            $contextLine = $softwareTitle;
        } elseif ($action === 'developer.deactivate') {
            $title = $actor . ' deactivated a Developer';
        } elseif ($action === 'developer.reactivate') {
            $title = $actor . ' reactivated a Developer';
        } elseif ($action === 'developer.role_change' || $action === 'developer.permissions_update') {
            $title = $actor . ' updated Developer access';
        } elseif ($action === 'customer.create') {
            $title = $actor . ' added a Customer';
        } elseif ($action === 'customer.deactivate') {
            $title = $actor . ' deactivated a Customer';
        } elseif ($action === 'customer.reactivate') {
            $title = $actor . ' reactivated a Customer';
        } elseif ($action === 'access.role_update' || $action === 'access.permissions_update') {
            $title = $actor . ' updated account access';
        }

        if (
            $contextLine === ''
            && in_array($action, array('module.create', 'module.update', 'module.delete'), true)
        ) {
            $contextLine = '';
        }

        return array(
            'id' => (int) ($row['id'] ?? 0),
            'title' => $title,
            'context' => $contextLine,
            'time' => $this->relativeTime((string) ($row['created_at'] ?? '')),
        );
    }

    /**
     * @param array $row
     * @return string
     */
    public function destination(array $row)
    {
        $history = site_url('api-guide/history');
        $resourceType = (string) ($row['resource_type'] ?? '');
        $resourceId = (int) ($row['resource_id'] ?? 0);
        $moduleSlug = trim((string) ($row['module_slug'] ?? ''));
        $admin = new APIGuideAdminModel();

        if ($resourceType === 'endpoint' && $resourceId > 0) {
            $endpoint = $admin->getEndpointById($resourceId);
            if (!empty($endpoint['id'])) {
                return site_url('api-guide/admin/endpoint/' . (int) $endpoint['id'] . '/edit');
            }

            if ($moduleSlug !== '' && !empty($admin->getModuleBySlug($moduleSlug))) {
                return site_url('api-guide/admin?module=' . rawurlencode($moduleSlug));
            }

            return $history;
        }

        if ($resourceType === 'group' && $resourceId > 0) {
            $group = $admin->getGroupById($resourceId);
            $module = !empty($group['module_id'])
                ? $admin->getModuleById((int) $group['module_id'])
                : array();
            if (!empty($module['slug'])) {
                $url = site_url('api-guide/admin?module=' . rawurlencode((string) $module['slug']));
                if (!empty($group['slug'])) {
                    $url .= '&group=' . rawurlencode((string) $group['slug']);
                }
                return $url;
            }
        }

        if ($moduleSlug !== '' && !empty($admin->getModuleBySlug($moduleSlug))) {
            return site_url('api-guide/admin?module=' . rawurlencode($moduleSlug));
        }

        if ($resourceType === 'module' && $resourceId > 0) {
            $module = $admin->getModuleById($resourceId);
            if (!empty($module['slug'])) {
                return site_url('api-guide/admin?module=' . rawurlencode((string) $module['slug']));
            }
            return site_url('api-guide/admin');
        }

        if ($resourceType === 'api_guide_user' && $resourceId > 0) {
            $user = (new APIGuideUserModel())->findById($resourceId);
            if (!empty($user['id'])) {
                return site_url('api-guide/admin/roles-permissions?user=' . (int) $user['id']);
            }
        }

        return $history;
    }

    /**
     * @param string $raw
     * @return array
     */
    private function decodeJson($raw)
    {
        if (!is_string($raw) || trim($raw) === '') {
            return array();
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : array();
    }

    /**
     * @param array $values
     * @return string
     */
    private function firstText(array $values)
    {
        foreach ($values as $value) {
            $value = trim(preg_replace('/\s+/', ' ', (string) $value));
            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }

    /**
     * @param string $value
     * @return string
     */
    private function quoted($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }

        return ' "' . $value . '"';
    }

    /**
     * @param string $software
     * @param string $module
     * @return string
     */
    private function contextLine($software, $module)
    {
        $software = trim((string) $software);
        $module = trim((string) $module);

        if ($software !== '' && $module !== '') {
            return $software . ' / ' . $module;
        }

        return $software !== '' ? $software : $module;
    }

    /**
     * @param string $createdAt
     * @return string
     */
    private function relativeTime($createdAt)
    {
        $stamp = strtotime((string) $createdAt);
        if ($stamp === false) {
            return '';
        }

        $diff = time() - $stamp;
        if ($diff < 60) {
            return 'just now';
        }
        if ($diff < 3600) {
            $minutes = (int) floor($diff / 60);
            return $minutes . ' min ago';
        }
        if ($diff < 86400) {
            $hours = (int) floor($diff / 3600);
            return $hours . ' hour' . ($hours === 1 ? '' : 's') . ' ago';
        }
        if ($diff < 604800) {
            $days = (int) floor($diff / 86400);
            return $days . ' day' . ($days === 1 ? '' : 's') . ' ago';
        }

        return date('j M Y', $stamp);
    }
}
