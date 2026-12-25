<?php

namespace App\Models\APIGuide;

/**
 * API Guide Developer → Software (ag_modules) assignment.
 *
 * Authoritative Junior Developer software scope for documentation
 * (Dashboard, ERP sidebar, search, endpoints) and Manage Catalogue.
 * Not Customer subscriptions. Not ERP / Factor DB module access.
 *
 * PHP 7.4.33 compatible.
 */
class APIGuideDeveloperModuleAccessModel extends APIGuideBaseModel
{
    public function tableReady()
    {
        if (!method_exists($this->db, 'tableExists')) {
            return true;
        }

        return (bool) $this->db->tableExists('ag_developer_module_access');
    }

    /**
     * Active assigned software IDs for one ag_users.id.
     *
     * @param int $userId
     * @return int[]
     */
    public function getActiveModuleIdsForUser($userId)
    {
        $userId = (int) $userId;
        if ($userId <= 0 || !$this->tableReady()) {
            return array();
        }

        $rows = $this->db->table('ag_developer_module_access')
            ->select('module_id')
            ->where('user_id', $userId)
            ->where('status', 'active')
            ->get()
            ->getResultArray();

        $ids = array();
        foreach ($rows as $row) {
            $moduleId = (int) ($row['module_id'] ?? 0);
            if ($moduleId > 0) {
                $ids[$moduleId] = $moduleId;
            }
        }

        return array_values($ids);
    }

    /**
     * Replace active software assignments for a Developer.
     *
     * @param int   $userId
     * @param int[] $moduleIds
     * @return bool
     */
    public function replaceAssignments($userId, array $moduleIds)
    {
        $userId = (int) $userId;
        if ($userId <= 0 || !$this->tableReady()) {
            return false;
        }

        $wanted = array();
        foreach ($moduleIds as $moduleId) {
            $moduleId = (int) $moduleId;
            if ($moduleId > 0) {
                $wanted[$moduleId] = $moduleId;
            }
        }

        $this->db->transStart();

        $existing = $this->db->table('ag_developer_module_access')
            ->where('user_id', $userId)
            ->get()
            ->getResultArray();

        $now = date('Y-m-d H:i:s');
        $seen = array();

        foreach ($existing as $row) {
            $id = (int) ($row['id'] ?? 0);
            $moduleId = (int) ($row['module_id'] ?? 0);
            if ($id <= 0 || $moduleId <= 0) {
                continue;
            }

            if (isset($wanted[$moduleId])) {
                $this->db->table('ag_developer_module_access')
                    ->where('id', $id)
                    ->update(array(
                        'status' => 'active',
                        'updated_at' => $now,
                    ));
                $seen[$moduleId] = true;
            } else {
                $this->db->table('ag_developer_module_access')
                    ->where('id', $id)
                    ->update(array(
                        'status' => 'inactive',
                        'updated_at' => $now,
                    ));
            }
        }

        foreach ($wanted as $moduleId) {
            if (!empty($seen[$moduleId])) {
                continue;
            }

            $this->db->table('ag_developer_module_access')->insert(array(
                'user_id' => $userId,
                'module_id' => $moduleId,
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ));
        }

        $this->db->transComplete();

        return $this->db->transStatus();
    }

    /**
     * Soft-clear assignments (kept for reactivation history).
     *
     * @param int $userId
     * @return bool
     */
    public function deactivateAllForUser($userId)
    {
        $userId = (int) $userId;
        if ($userId <= 0 || !$this->tableReady()) {
            return false;
        }

        $this->db->table('ag_developer_module_access')
            ->where('user_id', $userId)
            ->where('status', 'active')
            ->update(array(
                'status' => 'inactive',
                'updated_at' => date('Y-m-d H:i:s'),
            ));

        return true;
    }

    /**
     * Ensure one software stays active for a Junior Developer without clearing others.
     *
     * @param int $userId
     * @param int $moduleId
     * @return bool
     */
    public function ensureActiveAssignment($userId, $moduleId)
    {
        $userId = (int) $userId;
        $moduleId = (int) $moduleId;
        if ($userId <= 0 || $moduleId <= 0 || !$this->tableReady()) {
            return false;
        }

        $ids = $this->getActiveModuleIdsForUser($userId);
        if (in_array($moduleId, $ids, true)) {
            return true;
        }

        $ids[] = $moduleId;

        return $this->replaceAssignments($userId, $ids);
    }
}
