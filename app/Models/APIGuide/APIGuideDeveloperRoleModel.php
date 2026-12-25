<?php

namespace App\Models\APIGuide;

/**
 * Developer sub-role catalogue for API Guide access defaults.
 *
 * PHP 7.4.33 compatible.
 */
class APIGuideDeveloperRoleModel extends APIGuideBaseModel
{
    public function tablesReady()
    {
        if (!method_exists($this->db, 'tableExists')) {
            return true;
        }

        return (bool) $this->db->tableExists('ag_developer_roles')
            && (bool) $this->db->tableExists('ag_developer_role_permissions');
    }

    /**
     * Active developer roles ordered for Admin dropdowns.
     *
     * @return array
     */
    public function getActiveRoles()
    {
        if (!$this->tablesReady()) {
            return array();
        }

        return $this->db->table('ag_developer_roles')
            ->where('status', 'active')
            ->orderBy('sort_order', 'ASC')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * @param string $roleKey
     * @return array
     */
    public function findActiveByKey($roleKey)
    {
        $roleKey = strtolower(trim((string) $roleKey));

        if ($roleKey === '' || !$this->tablesReady()) {
            return array();
        }

        $row = $this->db->table('ag_developer_roles')
            ->where('role_key', $roleKey)
            ->where('status', 'active')
            ->get(1)
            ->getRowArray();

        return is_array($row) ? $row : array();
    }

    /**
     * Permission map for one developer role key.
     * Missing/inactive role returns empty array (caller falls back).
     *
     * @param string $roleKey
     * @return array
     */
    public function getPermissionMapByKey($roleKey)
    {
        $role = $this->findActiveByKey($roleKey);

        if (empty($role)) {
            return array();
        }

        $roleId = (int) ($role['id'] ?? 0);

        if ($roleId <= 0) {
            return array();
        }

        $rows = $this->db->table('ag_developer_role_permissions')
            ->where('developer_role_id', $roleId)
            ->get()
            ->getResultArray();

        $map = array();

        foreach ($rows as $row) {
            $key = trim((string) ($row['permission_key'] ?? ''));

            if ($key === '' || $key === 'use_preview') {
                continue;
            }

            $map[$key] = !empty($row['allowed']);
        }

        return $map;
    }

    /**
     * Role key => permission map for all active developer roles.
     *
     * @return array
     */
    public function getActiveRolePermissionSets()
    {
        $roles = $this->getActiveRoles();
        $sets = array();

        foreach ($roles as $role) {
            $key = strtolower(trim((string) ($role['role_key'] ?? '')));

            if ($key === '') {
                continue;
            }

            $sets[$key] = $this->getPermissionMapByKey($key);
        }

        return $sets;
    }

    /**
     * Insert missing permission rows for active developer roles.
     * Never updates an existing allowed value (idempotent, non-destructive).
     *
     * @param array<string, array<string, int|bool>> $defaultsByRole
     * @return bool
     */
    public function ensureMissingPermissionDefaults(array $defaultsByRole)
    {
        if (!$this->tablesReady()) {
            return false;
        }

        $roles = $this->getActiveRoles();
        if (!$roles) {
            return true;
        }

        $now = date('Y-m-d H:i:s');
        $newKeys = array('add_software', 'delete_api', 'delete_software');

        foreach ($roles as $role) {
            if (!is_array($role)) {
                continue;
            }
            $roleId = (int) ($role['id'] ?? 0);
            $roleKey = strtolower(trim((string) ($role['role_key'] ?? '')));
            if ($roleId <= 0 || $roleKey === '') {
                continue;
            }

            $existingMap = $this->getPermissionMapByKey($roleKey);
            $roleDefaults = isset($defaultsByRole[$roleKey]) && is_array($defaultsByRole[$roleKey])
                ? $defaultsByRole[$roleKey]
                : array();

            foreach ($newKeys as $permissionKey) {
                if (array_key_exists($permissionKey, $existingMap)) {
                    continue;
                }

                $allowed = 0;
                if (array_key_exists($permissionKey, $roleDefaults)) {
                    $allowed = !empty($roleDefaults[$permissionKey]) ? 1 : 0;
                } elseif ($permissionKey === 'add_software') {
                    $allowed = !empty($existingMap['add_module']) ? 1 : 0;
                } elseif ($permissionKey === 'delete_api') {
                    $allowed = !empty($existingMap['add_api']) ? 1 : 0;
                } elseif ($permissionKey === 'delete_software') {
                    $allowed = 0;
                }

                $ok = $this->db->table('ag_developer_role_permissions')
                    ->insert(array(
                        'developer_role_id' => $roleId,
                        'permission_key' => $permissionKey,
                        'allowed' => $allowed,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ));
                if ($ok === false) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Update only the supplied permission keys for one developer role.
     * Unmentioned keys (for example archive_api) are left unchanged.
     *
     * @param string $roleKey
     * @param array  $permissionMap permission_key => bool
     * @return bool
     */
    public function replacePermissionMap($roleKey, array $permissionMap)
    {
        $role = $this->findActiveByKey($roleKey);

        if (empty($role)) {
            return false;
        }

        $roleId = (int) ($role['id'] ?? 0);

        if ($roleId <= 0 || empty($permissionMap)) {
            return false;
        }

        $now = date('Y-m-d H:i:s');

        foreach ($permissionMap as $key => $allowed) {
            $key = trim((string) $key);

            if ($key === '' || $key === 'use_preview') {
                continue;
            }

            $allowedFlag = !empty($allowed) ? 1 : 0;
            $existing = $this->db->table('ag_developer_role_permissions')
                ->where('developer_role_id', $roleId)
                ->where('permission_key', $key)
                ->get(1)
                ->getRowArray();

            if (is_array($existing) && !empty($existing['id'])) {
                $ok = $this->db->table('ag_developer_role_permissions')
                    ->where('id', (int) $existing['id'])
                    ->update(array(
                        'allowed' => $allowedFlag,
                        'updated_at' => $now,
                    ));

                if ($ok === false) {
                    return false;
                }
            } else {
                $ok = $this->db->table('ag_developer_role_permissions')
                    ->insert(array(
                        'developer_role_id' => $roleId,
                        'permission_key' => $key,
                        'allowed' => $allowedFlag,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ));

                if ($ok === false) {
                    return false;
                }
            }
        }

        return true;
    }
}
