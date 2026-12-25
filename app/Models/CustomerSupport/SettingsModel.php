<?php

namespace App\Models\CustomerSupport;

/**
 * Sparse Customer Support settings store.
 * PHP 7.4.33 compatible.
 */
class SettingsModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_settings';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = array();

    public function isReady()
    {
        return $this->db->tableExists($this->table);
    }

    /**
     * Live cs_settings stores setting_key + setting_value_json.
     * Older code expected setting_group + setting_value.
     *
     * @return bool
     */
    public function usesJsonStore()
    {
        try {
            return $this->isReady()
                && $this->db->fieldExists('setting_value_json', $this->table)
                && !$this->db->fieldExists('setting_group', $this->table);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * @param string $group
     * @param string $key
     * @return string
     */
    public function storageKey($group, $key)
    {
        $group = trim((string) $group);
        $key = trim((string) $key);

        if ($group === '') {
            return $key;
        }

        $prefix = $group . '.';
        if (strpos($key, $prefix) === 0) {
            return $key;
        }

        return $prefix . $key;
    }

    public function getRow($brandId, $group, $key)
    {
        if (!$this->isReady()) {
            return null;
        }

        if ($this->usesJsonStore()) {
            return $this->getJsonRow((int) $brandId, $this->storageKey($group, $key));
        }

        return $this->db->table($this->table)
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('setting_group', (string) $group)
            ->where('setting_key', (string) $key)
            ->get()
            ->getRowArray();
    }

    /**
     * Prefer the active workspace row, then a brand-level row with no workspace.
     *
     * @param int $brandId
     * @param string $storageKey
     * @return array|null
     */
    protected function getJsonRow($brandId, $storageKey)
    {
        $workspaceId = $this->currentWorkspaceId();
        $builder = $this->db->table($this->table)
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('setting_key', (string) $storageKey);

        if ($workspaceId > 0 && $this->db->fieldExists('workspace_id', $this->table)) {
            $builder->groupStart()
                ->where('workspace_id', $workspaceId)
                ->orWhere('workspace_id', null)
                ->groupEnd();
            $builder->orderBy('workspace_id IS NULL', 'ASC', false);
        }

        $row = $builder->orderBy('id', 'DESC')->get()->getRowArray();

        return $row ?: null;
    }

    /**
     * Company workspace id for cs_settings.workspace_id (FK → cs_workspaces).
     * Support workspaces live in cs_support_workspaces and must not be written here.
     *
     * @return int
     */
    protected function currentWorkspaceId(): int
    {
        try {
            $workspace = \App\Services\CustomerSupport\BrandContext::current()->getWorkspace();
            if (!is_array($workspace) || empty($workspace['id'])) {
                return 0;
            }

            $workspaceId = (int) $workspace['id'];
            if ($workspaceId <= 0) {
                return 0;
            }

            // Support-workspace rows share numeric ids with company workspaces but
            // are a different table. Only attach workspace_id when the FK target exists.
            if ($this->db->tableExists('cs_workspaces')) {
                $exists = $this->db->table('cs_workspaces')
                    ->where('id', $workspaceId)
                    ->countAllResults();
                if ($exists < 1) {
                    return 0;
                }
            }

            return $workspaceId;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function listGroup($brandId, $group)
    {
        if (!$this->isReady()) {
            return array();
        }

        if ($this->usesJsonStore()) {
            return $this->db->table($this->table)
                ->where('workspace_id', $this->resolveWorkspaceId($brandId))
                ->like('setting_key', $this->storageKey($group, ''), 'after')
                ->get()
                ->getResultArray();
        }

        return $this->db->table($this->table)
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('setting_group', (string) $group)
            ->get()
            ->getResultArray();
    }

    public function upsert(array $row)
    {
        if ($this->usesJsonStore()) {
            return $this->upsertJson($row);
        }

        $existing = $this->getRow(
            $row['workspace_id'],
            $row['setting_group'],
            $row['setting_key']
        );

        if ($existing) {
            $this->db->table($this->table)
                ->where('id', (int) $existing['id'])
                ->update($row);
            return (int) $existing['id'];
        }

        $this->db->table($this->table)->insert($row);
        return (int) $this->db->insertID();
    }

    /**
     * Map the existing group/key payload onto setting_key + setting_value_json.
     *
     * @param array $row
     * @return int
     */
    protected function upsertJson(array $row)
    {
        $brandId = isset($row['workspace_id']) ? (int) $row['workspace_id'] : 0;
        $group = isset($row['setting_group']) ? (string) $row['setting_group'] : '';
        $key = isset($row['setting_key']) ? (string) $row['setting_key'] : '';
        $storageKey = $this->storageKey($group, $key);
        $existing = $this->getJsonRow($brandId, $storageKey);
        $value = array_key_exists('setting_value', $row) ? $row['setting_value'] : null;
        $encoded = json_encode($value);
        if ($encoded === false) {
            $encoded = 'null';
        }

        $payload = array(
            'workspace_id' => $this->resolveWorkspaceId($brandId),
            'setting_key' => $storageKey,
            'setting_value_json' => $encoded,
            'updated_at' => isset($row['updated_at']) ? $row['updated_at'] : date('Y-m-d H:i:s')
        );

        if ($this->db->fieldExists('workspace_id', $this->table)) {
            $workspaceId = $this->currentWorkspaceId();
            $payload['workspace_id'] = $workspaceId > 0 ? $workspaceId : null;
        }

        if ($this->db->fieldExists('updated_by_id', $this->table)) {
            $actor = isset($row['updated_by_id']) ? $row['updated_by_id'] : (isset($row['updated_by']) ? $row['updated_by'] : null);
            $payload['updated_by_id'] = $actor;
        }

        if ($existing) {
            $ok = $this->db->table($this->table)
                ->where('id', (int) $existing['id'])
                ->update($payload);
            if ($ok === false) {
                $error = $this->db->error();
                throw new \RuntimeException(
                    'Unable to update setting: ' . (isset($error['message']) ? $error['message'] : 'database error')
                );
            }
            return (int) $existing['id'];
        }

        if ($this->db->fieldExists('created_at', $this->table)) {
            $payload['created_at'] = isset($row['created_at']) ? $row['created_at'] : date('Y-m-d H:i:s');
        }

        $ok = $this->db->table($this->table)->insert($payload);
        if ($ok === false) {
            $error = $this->db->error();
            throw new \RuntimeException(
                'Unable to save setting: ' . (isset($error['message']) ? $error['message'] : 'database error')
            );
        }

        return (int) $this->db->insertID();
    }
}
