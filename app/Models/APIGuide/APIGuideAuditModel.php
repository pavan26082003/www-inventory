<?php

namespace App\Models\APIGuide;

class APIGuideAuditModel extends APIGuideBaseModel
{
    public function insertEvent(array $row)
    {
        return (bool) $this->db
            ->table('ag_audit_logs')
            ->insert($row);
    }

    /**
     * @param string $resourceType
     * @param int    $resourceId
     * @param string $action
     * @return array
     */
    public function latestForResource($resourceType, $resourceId, $action)
    {
        $resourceId = (int) $resourceId;
        if ($resourceId <= 0) {
            return array();
        }

        $row = $this->db->table('ag_audit_logs')
            ->where('resource_type', (string) $resourceType)
            ->where('resource_id', (string) $resourceId)
            ->where('action', (string) $action)
            ->where('status', 'success')
            ->orderBy('id', 'DESC')
            ->get(1)
            ->getRowArray();

        return is_array($row) ? $row : array();
    }

    public function latestForBrand($brandId, $limit)
    {
        $limit = max(1, min(500, (int) $limit));

        $builder = $this->db
            ->table('ag_audit_logs')
            ->orderBy('id', 'DESC')
            ->limit($limit);

        if ((int) $brandId > 0) {
            $builder->where('brand_id', (int) $brandId);
        }

        return $builder->get()->getResultArray();
    }

    /**
     * @param int $id
     * @return array
     */
    public function findById($id)
    {
        $id = (int) $id;
        if ($id <= 0) {
            return array();
        }

        $row = $this->db->table('ag_audit_logs')
            ->where('id', $id)
            ->get(1)
            ->getRowArray();

        return is_array($row) ? $row : array();
    }

    /**
     * Latest meaningful changes made by someone else.
     *
     * @param array $actions
     * @param int   $actorErpId
     * @param int   $actorMainId
     * @param int   $limit
     * @return array
     */
    public function latestNotificationEvents(array $actions, $actorErpId, $actorMainId, $limit)
    {
        $actions = $this->cleanActions($actions);
        $limit = max(1, min(20, (int) $limit));

        if (empty($actions)) {
            return array();
        }

        return $this->db->table('ag_audit_logs')
            ->select(
                'id, actor_main_user_id, actor_erp_user_id, actor_name, action, '
                . 'resource_type, resource_id, module_slug, endpoint_slug, status, '
                . 'before_json, after_json, metadata_json, created_at'
            )
            ->whereIn('action', $actions)
            ->where('status', 'success')
            ->where($this->notOwnActorSql($actorErpId, $actorMainId), null, false)
            ->orderBy('id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    /**
     * @param array $actions
     * @param int   $actorErpId
     * @param int   $actorMainId
     * @param int   $adminUserId
     * @return int
     */
    public function countUnreadNotificationEvents(
        array $actions,
        $actorErpId,
        $actorMainId,
        $adminUserId
    ) {
        $actions = $this->cleanActions($actions);
        $adminUserId = (int) $adminUserId;

        if (empty($actions) || $adminUserId <= 0) {
            return 0;
        }

        $row = $this->db->table('ag_audit_logs a')
            ->select('COUNT(a.id) AS unread_count')
            ->join(
                'ag_admin_notification_reads r',
                'r.audit_log_id = a.id AND r.user_id = ' . $adminUserId,
                'left',
                false
            )
            ->whereIn('a.action', $actions)
            ->where('a.status', 'success')
            ->where('r.id', null)
            ->where($this->notOwnActorSql($actorErpId, $actorMainId, 'a'), null, false)
            ->get()
            ->getRowArray();

        return (int) ($row['unread_count'] ?? 0);
    }

    /**
     * @param array $actions
     * @param int   $actorErpId
     * @param int   $actorMainId
     * @param int   $adminUserId
     * @return bool
     */
    public function markAllNotificationEventsRead(
        array $actions,
        $actorErpId,
        $actorMainId,
        $adminUserId
    ) {
        $actions = $this->cleanActions($actions);
        $adminUserId = (int) $adminUserId;

        if (empty($actions) || $adminUserId <= 0) {
            return false;
        }

        $quoted = array();
        foreach ($actions as $action) {
            $quoted[] = $this->db->escape($action);
        }

        $sql = 'INSERT IGNORE INTO ag_admin_notification_reads '
            . '(user_id, audit_log_id, read_at) '
            . 'SELECT ' . $adminUserId . ', a.id, ' . $this->db->escape(date('Y-m-d H:i:s')) . ' '
            . 'FROM ag_audit_logs a '
            . 'LEFT JOIN ag_admin_notification_reads r '
            . 'ON r.audit_log_id = a.id AND r.user_id = ' . $adminUserId . ' '
            . 'WHERE a.status = ' . $this->db->escape('success') . ' '
            . 'AND a.action IN (' . implode(',', $quoted) . ') '
            . 'AND r.id IS NULL AND '
            . $this->notOwnActorSql($actorErpId, $actorMainId, 'a');

        return (bool) $this->db->query($sql);
    }

    /**
     * @param array $actions
     * @return array
     */
    private function cleanActions(array $actions)
    {
        $clean = array();

        foreach ($actions as $action) {
            $action = strtolower(trim((string) $action));
            if (preg_match('/^[a-z0-9_.]{1,80}$/', $action)) {
                $clean[$action] = $action;
            }
        }

        return array_values($clean);
    }

    /**
     * @param int    $actorErpId
     * @param int    $actorMainId
     * @param string $alias
     * @return string
     */
    private function notOwnActorSql($actorErpId, $actorMainId, $alias = '')
    {
        $prefix = $alias !== '' ? $alias . '.' : '';
        $actorErpId = (int) $actorErpId;
        $actorMainId = (int) $actorMainId;

        return 'NOT ('
            . '(' . $actorErpId . ' > 0 AND ' . $prefix . 'actor_erp_user_id = ' . $actorErpId . ') '
            . 'OR (' . $actorMainId . ' > 0 AND ' . $prefix . 'actor_main_user_id = ' . $actorMainId . ')'
            . ')';
    }
}
