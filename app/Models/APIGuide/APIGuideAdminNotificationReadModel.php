<?php

namespace App\Models\APIGuide;

/**
 * Per-admin read markers for ag_audit_logs notification events.
 *
 * PHP 7.4.33 compatible.
 */
class APIGuideAdminNotificationReadModel extends APIGuideBaseModel
{
    public function tableReady()
    {
        if (!method_exists($this->db, 'tableExists')) {
            return true;
        }

        return (bool) $this->db->tableExists('ag_admin_notification_reads');
    }

    public function ensureTable()
    {
        if ($this->tableReady()) {
            return true;
        }

        $sql = "CREATE TABLE IF NOT EXISTS `ag_admin_notification_reads` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id` BIGINT UNSIGNED NOT NULL,
            `audit_log_id` BIGINT UNSIGNED NOT NULL,
            `read_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_ag_admin_notification_read` (`user_id`, `audit_log_id`),
            KEY `idx_ag_admin_notification_audit` (`audit_log_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        try {
            $this->db->query($sql);
        } catch (\Throwable $e) {
            return false;
        }

        return $this->tableReady();
    }

    /**
     * @param int   $userId
     * @param int[] $auditIds
     * @return array<int, bool>
     */
    public function readMap($userId, array $auditIds)
    {
        $userId = (int) $userId;
        $ids = array();

        foreach ($auditIds as $auditId) {
            $auditId = (int) $auditId;
            if ($auditId > 0) {
                $ids[$auditId] = $auditId;
            }
        }

        if ($userId <= 0 || empty($ids) || !$this->tableReady()) {
            return array();
        }

        $rows = $this->db->table('ag_admin_notification_reads')
            ->select('audit_log_id')
            ->where('user_id', $userId)
            ->whereIn('audit_log_id', array_values($ids))
            ->get()
            ->getResultArray();

        $map = array();
        foreach ($rows as $row) {
            $auditId = (int) ($row['audit_log_id'] ?? 0);
            if ($auditId > 0) {
                $map[$auditId] = true;
            }
        }

        return $map;
    }

    /**
     * @param int $userId
     * @param int $auditId
     * @return bool
     */
    public function markRead($userId, $auditId)
    {
        $userId = (int) $userId;
        $auditId = (int) $auditId;

        if ($userId <= 0 || $auditId <= 0 || !$this->ensureTable()) {
            return false;
        }

        $existing = $this->db->table('ag_admin_notification_reads')
            ->select('id')
            ->where('user_id', $userId)
            ->where('audit_log_id', $auditId)
            ->get(1)
            ->getRowArray();

        if (is_array($existing) && !empty($existing['id'])) {
            return true;
        }

        return (bool) $this->db->table('ag_admin_notification_reads')->insert(array(
            'user_id' => $userId,
            'audit_log_id' => $auditId,
            'read_at' => date('Y-m-d H:i:s'),
        ));
    }
}
