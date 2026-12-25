<?php

namespace App\Models\CustomerSupport;

/**
 * Customer Support Authorization Model
 *
 * Central data access for:
 * - people / identity resolution
 * - roles
 * - permissions
 * - role data scopes
 * - user scope grants
 *
 * PHP 7.4.33 compatible.
 */
class AuthorizationModel extends CustomerSupportBaseModel
{
    public function isReady()
    {
        foreach (
            array(
                'cs_people',
                'cs_roles',
                'cs_permissions',
                'cs_role_permissions',
                'cs_user_roles',
                'cs_role_data_scopes',
                'cs_user_scope_grants'
            ) as $table
        ) {
            if (!$this->db->tableExists($table)) {
                return false;
            }
        }

        return true;
    }
    public function hasAnyActiveUserRole($brandId)
    {
        return $this->db
            ->table('cs_user_roles ur')
            ->join('cs_roles r', 'r.id = ur.role_id', 'inner')
            ->where('ur.workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('ur.deleted_at IS NULL', null, false)
            ->where('r.deleted_at IS NULL', null, false)
            ->where('ur.status', 'Active')
            ->where('r.status', 'Active')
            ->countAllResults() > 0;
    }

    /**
     * Resolve an internal actor by an authenticated, stable identity.
     * E-Factor/ERP IDs take precedence; matching email must not attach a
     * different account's Customer Support roles to this login.
     */
    public function resolvePerson($brandId, $factorUserId, $erpUserId, $email)
    {
        $brandId = (int) $brandId;
        $factorUserId = trim((string) $factorUserId);
        $erpUserId = trim((string) $erpUserId);
        $email = strtolower(trim((string) $email));

        $workspaceId = (int) $this->resolveWorkspaceId($brandId);
        $builder = $this->db->table('cs_people');
        $builder->where('deleted_at IS NULL', null, false);
        $builder->where('status', 'Active');
        // Home workspace match, global (NULL), or active role assignment in target workspace.
        $builder->groupStart();
        $builder->where('workspace_id', $workspaceId);
        $builder->orWhere('workspace_id IS NULL', null, false);
        if ($workspaceId > 0 && $factorUserId !== '') {
            $builder->orWhere(
                "id IN (SELECT ur.person_id FROM cs_user_roles ur WHERE ur.workspace_id = {$workspaceId} AND ur.status = 'Active' AND ur.deleted_at IS NULL)",
                null,
                false
            );
        }
        $builder->groupEnd();

        if ($factorUserId !== '') {
            // Never fall back to another person's ERP ID or email.
            $builder->where('factor_user_id', $factorUserId);
        } elseif ($erpUserId !== '') {
            $builder->where('erp_user_id', $erpUserId);
        } elseif ($email !== '') {
            // Legacy unlinked accounts only: no immutable ID is available.
            $builder->where('work_email', $email);
            $builder->where('factor_user_id IS NULL', null, false);
            $builder->where('erp_user_id IS NULL', null, false);
        } else {
            return null;
        }

        $builder->orderBy(
            'CASE WHEN workspace_id = ' . $workspaceId . ' THEN 0 WHEN workspace_id IS NULL THEN 1 ELSE 2 END',
            'ASC',
            false
        );
        $builder->orderBy('id', 'ASC');
        $row = $builder->get()->getRowArray();
        return $row ?: null;
    }

    /**
     * Do not create a new person if this Factor identity has been disabled
     * or soft-deleted inside Customer Support (including a global row).
     */
    public function hasDisabledFactorPerson($brandId, $factorUserId)
    {
        $factorUserId = trim((string) $factorUserId);
        if ($factorUserId === '') {
            return true;
        }
        $builder = $this->db->table('cs_people');
        $builder->where('factor_user_id', $factorUserId);
        $builder->groupStart();
        $builder->where('workspace_id', $this->resolveWorkspaceId($brandId));
        $builder->orWhere('workspace_id IS NULL', null, false);
        $builder->groupEnd();
        $builder->groupStart();
        $builder->where('status !=', 'Active');
        $builder->orWhere('identity_status !=', 'Active');
        $builder->orWhere('deleted_at IS NOT NULL', null, false);
        $builder->groupEnd();
        return $builder->countAllResults() > 0;
    }

    public function createBootstrapPerson($brandId, array $identity, $actorId)
    {
        $existing = $this->resolvePerson(
            $brandId,
            isset($identity['factor_user_id']) ? $identity['factor_user_id'] : '',
            isset($identity['erp_user_id']) ? $identity['erp_user_id'] : '',
            isset($identity['email']) ? $identity['email'] : ''
        );

        if ($existing) {
            return $existing;
        }

        $factorUserId = trim((string) (isset($identity['factor_user_id']) ? $identity['factor_user_id'] : ''));
        $erpUserId = trim((string) (isset($identity['erp_user_id']) ? $identity['erp_user_id'] : ''));
        $email = trim((string) (isset($identity['email']) ? $identity['email'] : ''));
        $displayName = trim((string) (isset($identity['display_name']) ? $identity['display_name'] : ''));

        if ($displayName === '') {
            if ($email !== '') {
                $displayName = $email;
            } elseif ($factorUserId !== '') {
                $displayName = 'E-Factor User ' . $factorUserId;
            } elseif ($erpUserId !== '') {
                $displayName = 'ERP User ' . $erpUserId;
            } else {
                $displayName = 'Customer Support Owner';
            }
        }

        $data = array(
            'workspace_id' => $this->resolveWorkspaceId($brandId),
            'factor_user_id' => $factorUserId !== '' ? $factorUserId : null,
            'erp_user_id' => $erpUserId !== '' ? $erpUserId : null,
            'display_name' => $displayName,
            'work_email' => $email !== '' ? $email : null,
            'identity_status' => 'Active',
            'status' => 'Active',
            'source' => 'ERP',
            'created_by_id' => $actorId !== '' ? $actorId : null,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        );

        if (!$this->db->table('cs_people')->insert($data)) {
            $error = $this->db->error();
            throw new \RuntimeException(
                'Unable to create Customer Support person. '
                . (isset($error['message']) ? $error['message'] : '')
            );
        }

        $id = (int) $this->db->insertID();

        return $this->db
            ->table('cs_people')
            ->where('id', $id)
            ->get()
            ->getRowArray();
    }
    public function getActiveRolesForPerson($personId, $brandId)
    {
        $brandId = (int) $brandId;
        $builder = $this->db->table('cs_user_roles ur');
        $builder->select(
            'ur.id AS user_role_id, ur.workspace_id AS assignment_brand_id, '
            . 'ur.person_id, ur.role_id, ur.status AS assignment_status, '
            . 'r.role_key, r.role_name, r.description, r.is_system, r.workspace_id AS role_brand_id',
            false
        );
        $builder->join('cs_roles r', 'r.id = ur.role_id', 'inner');
        $builder->where('ur.person_id', (int) $personId);
        $builder->where('ur.workspace_id', $this->resolveWorkspaceId($brandId));
        $builder->where('ur.deleted_at IS NULL', null, false);
        $builder->where('r.deleted_at IS NULL', null, false);
        $builder->where('ur.status', 'Active');
        $builder->where('r.status', 'Active');

        /*
         * When this company has a brand-scoped role row for a key, ignore the
         * global template so suspended company clones stop granting access.
         */
        $brandKeys = $this->db
            ->table('cs_roles')
            ->select('role_key')
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getResultArray();
        $keys = array();
        foreach ($brandKeys as $row) {
            $key = isset($row['role_key']) ? trim((string) $row['role_key']) : '';
            if ($key !== '') {
                $keys[] = $key;
            }
        }
        $builder->groupStart();
        $builder->where('r.workspace_id', $this->resolveWorkspaceId($brandId));
        $builder->orGroupStart();
        $builder->where('r.workspace_id IS NULL', null, false);
        if (!empty($keys)) {
            $builder->whereNotIn('r.role_key', $keys);
        }
        $builder->groupEnd();
        $builder->groupEnd();

        return $builder
            ->orderBy('r.is_system', 'DESC')
            ->orderBy('r.role_name', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getPermissionsForRoleIds(array $roleIds)
    {
        $roleIds = array_values(array_unique(array_filter(array_map('intval', $roleIds))));

        if (empty($roleIds)) {
            return array();
        }

        return $this->db
            ->table('cs_role_permissions rp')
            ->select('p.id, p.permission_key, p.permission_name, p.module_name, p.description')
            ->join('cs_permissions p', 'p.id = rp.permission_id', 'inner')
            ->whereIn('rp.role_id', $roleIds)
            ->orderBy('p.permission_key', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getRoleDataScopes(array $roleIds, $resourceKey)
    {
        $roleIds = array_values(array_unique(array_filter(array_map('intval', $roleIds))));

        if (empty($roleIds)) {
            return array();
        }

        return $this->db
            ->table('cs_role_data_scopes ds')
            ->select('ds.id, ds.role_id, ds.resource_key, ds.scope_type, ds.scope_reference_id')
            ->whereIn('ds.role_id', $roleIds)
            ->where('ds.resource_key', trim((string) $resourceKey))
            ->where('ds.deleted_at IS NULL', null, false)
            ->orderBy('ds.id', 'ASC')
            ->get()
            ->getResultArray();
    }
    public function getUserScopeGrants($personId, $brandId, $resourceKey)
    {
        return $this->db
            ->table('cs_user_scope_grants')
            ->select('id, workspace_id, person_id, resource_key, scope_type, scope_reference_id')
            ->where('person_id', (int) $personId)
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('resource_key', trim((string) $resourceKey))
            ->where('status', 'Active')
            ->where('deleted_at IS NULL', null, false)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }
    public function getTeamIdsForPerson($personId, $brandId)
    {
        $builder = $this->db->table('cs_team_members tm');
        $builder->select('tm.team_id');
        $builder->join(
            'cs_teams t',
            't.id = tm.team_id AND t.deleted_at IS NULL',
            'inner'
        );
        $builder->where('tm.person_id', (int) $personId);
        $builder->where('tm.deleted_at IS NULL', null, false);

        $builder->groupStart();
        $builder->where('t.workspace_id', $this->resolveWorkspaceId($brandId));
        $builder->orWhere('t.workspace_id IS NULL', null, false);
        $builder->groupEnd();

        $rows = $builder->get()->getResultArray();
        $ids = array();

        foreach ($rows as $row) {
            if (!empty($row['team_id'])) {
                $ids[] = (int) $row['team_id'];
            }
        }

        return array_values(array_unique($ids));
    }

    public function getTicketAccessRow($ticketNumber, $brandId)
    {
        return $this->db
            ->table('cs_tickets')
            ->select('id, workspace_id, team_id, assigned_person_id, created_by_id, customer_id, status')
            ->where('ticket_number', trim((string) $ticketNumber))
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();
    }

    public function getRoleByKey($roleKey, $brandId = null)
    {
        $builder = $this->db->table('cs_roles');
        $builder->where('role_key', trim((string) $roleKey));
        $builder->where('status', 'Active');
        $builder->where('deleted_at IS NULL', null, false);

        if ($brandId !== null) {
            $builder->groupStart();
            $builder->where('workspace_id', $this->resolveWorkspaceId($brandId));
            $builder->orWhere('workspace_id IS NULL', null, false);
            $builder->groupEnd();
            $builder->orderBy('CASE WHEN workspace_id = ' . (int) $this->resolveWorkspaceId($brandId) . ' THEN 0 ELSE 1 END', 'ASC', false);
        } else {
            $builder->where('workspace_id IS NULL', null, false);
        }

        return $builder->orderBy('id', 'ASC')->get()->getRowArray();
    }

    /**
     * Ensure a workspace Owner role has the system Owner permission set.
     * Canonical desks created without cloning permissions otherwise authorize entry but deny all ops.
     *
     * @param int $ownerRoleId
     * @return int number of permissions inserted
     */
    public function ensureOwnerRolePermissions($ownerRoleId)
    {
        $ownerRoleId = (int) $ownerRoleId;
        if ($ownerRoleId <= 0 || !$this->db->tableExists('cs_role_permissions')) {
            return 0;
        }

        $existing = (int) $this->db
            ->table('cs_role_permissions')
            ->where('role_id', $ownerRoleId)
            ->countAllResults();
        if ($existing > 0) {
            return 0;
        }

        $source = $this->db
            ->table('cs_roles r')
            ->select('r.id')
            ->join('cs_role_permissions rp', 'rp.role_id = r.id', 'inner')
            ->where('r.role_key', 'owner')
            ->where('r.status', 'Active')
            ->where('r.deleted_at IS NULL', null, false)
            ->where('r.id !=', $ownerRoleId)
            ->groupBy('r.id')
            ->orderBy('COUNT(rp.id)', 'DESC', false)
            ->orderBy('r.id', 'ASC')
            ->get()
            ->getRowArray();

        if (!$source || empty($source['id'])) {
            return 0;
        }

        $sourceId = (int) $source['id'];
        $rows = $this->db
            ->table('cs_role_permissions')
            ->select('permission_id')
            ->where('role_id', $sourceId)
            ->get()
            ->getResultArray();

        $inserted = 0;
        foreach ($rows as $row) {
            $permissionId = isset($row['permission_id']) ? (int) $row['permission_id'] : 0;
            if ($permissionId <= 0) {
                continue;
            }
            $dup = $this->db
                ->table('cs_role_permissions')
                ->where('role_id', $ownerRoleId)
                ->where('permission_id', $permissionId)
                ->countAllResults();
            if ($dup > 0) {
                continue;
            }
            $this->db->table('cs_role_permissions')->insert(array(
                'role_id' => $ownerRoleId,
                'permission_id' => $permissionId,
                'created_at' => date('Y-m-d H:i:s')
            ));
            $inserted++;
        }

        return $inserted;
    }


    public function getRoleById($roleId)
    {
        $row = $this->db
            ->table('cs_roles')
            ->where('id', (int) $roleId)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    public function getPersonForBrand($personId, $brandId)
    {
        $builder = $this->db->table('cs_people');
        $builder->where('id', (int) $personId);
        $builder->where('deleted_at IS NULL', null, false);
        $builder->where('status', 'Active');
        $builder->groupStart();
        $builder->where('workspace_id', $this->resolveWorkspaceId($brandId));
        $builder->orWhere('workspace_id IS NULL', null, false);
        $builder->groupEnd();

        $row = $builder->get()->getRowArray();

        return $row ?: null;
    }

    public function getRoleForBrand($roleId, $brandId, $activeOnly = true)
    {
        $builder = $this->db->table('cs_roles');
        $builder->where('id', (int) $roleId);
        $builder->where('deleted_at IS NULL', null, false);

        if ($activeOnly) {
            $builder->where('status', 'Active');
        }

        $builder->groupStart();
        $builder->where('workspace_id', $this->resolveWorkspaceId($brandId));
        $builder->orWhere('workspace_id IS NULL', null, false);
        $builder->groupEnd();

        $row = $builder->get()->getRowArray();

        return $row ?: null;
    }

    public function isMutableRoleForBrand($roleId, $brandId)
    {
        $role = $this->getRoleById($roleId);

        if (!$role) {
            return false;
        }

        $workspaceId = (int) $this->resolveWorkspaceId($brandId);
        if (
            !isset($role['workspace_id'])
            || $role['workspace_id'] === null
            || $role['workspace_id'] === ''
            || (int) $role['workspace_id'] !== $workspaceId
        ) {
            return false;
        }

        return empty($role['is_system']);
    }

    protected function requireMutableRoleForBrand($roleId, $brandId)
    {
        $role = $this->getRoleById($roleId);

        if (!$role) {
            throw new \RuntimeException('Role was not found.');
        }

        $workspaceId = (int) $this->resolveWorkspaceId($brandId);
        if (
            !isset($role['workspace_id'])
            || $role['workspace_id'] === null
            || $role['workspace_id'] === ''
            || (int) $role['workspace_id'] !== $workspaceId
            || !empty($role['is_system'])
        ) {
            throw new \RuntimeException(
                'System roles are protected and read-only. Create a custom internal support role if you need a different permission set.'
            );
        }

        return $role;
    }

    /**
     * Roles whose permission matrix may be edited for one company.
     * Built-in (is_system) roles are editable once brand-scoped; the System
     * label alone does not make the matrix read-only.
     *
     * @param int $roleId
     * @param int $brandId
     * @return array
     */
    protected function requireMatrixEditableRoleForBrand($roleId, $brandId)
    {
        $role = $this->ensureBrandScopedMatrixRole((int) $roleId, (int) $brandId);
        $roleKey = isset($role['role_key']) ? strtolower(trim((string) $role['role_key'])) : '';

        if ($roleKey === 'customer') {
            throw new \RuntimeException(
                'The Customer portal role permission matrix is not editable from company administration.'
            );
        }

        $workspaceId = (int) $this->resolveWorkspaceId($brandId);
        if (
            !isset($role['workspace_id'])
            || $role['workspace_id'] === null
            || $role['workspace_id'] === ''
            || (int) $role['workspace_id'] !== $workspaceId
        ) {
            throw new \RuntimeException(
                'Role permissions can only be changed for the current Customer Support company.'
            );
        }

        return $role;
    }

    /**
     * Resolve a brand-local role row for matrix edits.
     * Global system roles (brand_id NULL) are cloned into the company on first
     * edit so one brand never mutates another brand's matrix.
     *
     * @param int $roleId
     * @param int $brandId
     * @return array
     */
    public function ensureBrandScopedMatrixRole($roleId, $brandId)
    {
        $roleId = (int) $roleId;
        $brandId = (int) $brandId;
        if ($roleId <= 0 || $brandId <= 0) {
            throw new \InvalidArgumentException('Invalid role or brand.');
        }

        $role = $this->getRoleById($roleId);
        if (!$role) {
            throw new \RuntimeException('Role was not found.');
        }

        $workspaceId = (int) $this->resolveWorkspaceId($brandId);
        $roleBrand = isset($role['workspace_id']) && $role['workspace_id'] !== null && $role['workspace_id'] !== ''
            ? (int) $role['workspace_id']
            : 0;
        if ($roleBrand === $workspaceId) {
            return $role;
        }
        if ($roleBrand > 0 && $roleBrand !== $workspaceId) {
            throw new \RuntimeException(
                'Access denied. That role belongs to another Customer Support company.'
            );
        }

        $roleKey = isset($role['role_key']) ? trim((string) $role['role_key']) : '';
        if ($roleKey === '') {
            throw new \RuntimeException('Role key is missing.');
        }

        $existing = $this->db
            ->table('cs_roles')
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('role_key', $roleKey)
            ->where('deleted_at IS NULL', null, false)
            ->orderBy('id', 'ASC')
            ->get()
            ->getRowArray();
        if ($existing) {
            $this->remapBrandRoleAssignments($brandId, $roleId, (int) $existing['id']);

            return $existing;
        }

        $now = date('Y-m-d H:i:s');
        $insert = array(
            'workspace_id' => $this->resolveWorkspaceId($brandId),
            'role_key' => $roleKey,
            'role_name' => isset($role['role_name']) ? (string) $role['role_name'] : $roleKey,
            'description' => isset($role['description']) ? $role['description'] : null,
            'is_system' => !empty($role['is_system']) ? 1 : 0,
            'status' => 'Active',
            'created_by_id' => null,
            'updated_by_id' => null,
            'created_at' => $now,
            'updated_at' => $now,
            'deleted_at' => null
        );
        if (!$this->db->table('cs_roles')->insert($insert)) {
            $error = $this->db->error();
            throw new \RuntimeException(
                'Unable to create a company-scoped role for the permission matrix. '
                . (isset($error['message']) ? $error['message'] : '')
            );
        }

        $cloneId = (int) $this->db->insertID();
        $sourcePermissions = $this->db
            ->table('cs_role_permissions')
            ->select('permission_id')
            ->where('role_id', $roleId)
            ->get()
            ->getResultArray();
        foreach ($sourcePermissions as $row) {
            $permissionId = isset($row['permission_id']) ? (int) $row['permission_id'] : 0;
            if ($permissionId <= 0) {
                continue;
            }
            $this->db->table('cs_role_permissions')->insert(array(
                'role_id' => $cloneId,
                'permission_id' => $permissionId,
                'created_at' => $now
            ));
        }

        if ($this->db->tableExists('cs_role_data_scopes')) {
            $scopes = $this->db
                ->table('cs_role_data_scopes')
                ->where('role_id', $roleId)
                ->where('deleted_at IS NULL', null, false)
                ->get()
                ->getResultArray();
            foreach ($scopes as $scope) {
                $this->db->table('cs_role_data_scopes')->insert(array(
                    'role_id' => $cloneId,
                    'resource_key' => isset($scope['resource_key']) ? $scope['resource_key'] : 'ticket',
                    'scope_type' => isset($scope['scope_type']) ? $scope['scope_type'] : 'ASSIGNED',
                    'scope_reference_id' => isset($scope['scope_reference_id'])
                        ? (int) $scope['scope_reference_id']
                        : 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null
                ));
            }
        }

        $this->remapBrandRoleAssignments($brandId, $roleId, $cloneId);
        $clone = $this->getRoleById($cloneId);
        if (!$clone) {
            throw new \RuntimeException('Company-scoped role was created but could not be reloaded.');
        }

        return $clone;
    }

    /**
     * Point this company's active assignments at the brand-scoped role row.
     *
     * @param int $brandId
     * @param int $fromRoleId
     * @param int $toRoleId
     * @return void
     */
    protected function remapBrandRoleAssignments($brandId, $fromRoleId, $toRoleId)
    {
        $brandId = (int) $brandId;
        $fromRoleId = (int) $fromRoleId;
        $toRoleId = (int) $toRoleId;
        if ($brandId <= 0 || $fromRoleId <= 0 || $toRoleId <= 0 || $fromRoleId === $toRoleId) {
            return;
        }

        $this->db
            ->table('cs_user_roles')
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('role_id', $fromRoleId)
            ->where('deleted_at IS NULL', null, false)
            ->update(array(
                'role_id' => $toRoleId,
                'updated_at' => date('Y-m-d H:i:s')
            ));
    }

    protected function validatePermissionIds(array $permissionIds)
    {
        $permissionIds = array_values(array_unique(array_filter(array_map('intval', $permissionIds))));

        if (empty($permissionIds)) {
            return array();
        }

        $rows = $this->db
            ->table('cs_permissions')
            ->select('id')
            ->where('module_name', 'CustomerSupport')
            ->whereIn('id', $permissionIds)
            ->get()
            ->getResultArray();

        $validIds = array();

        foreach ($rows as $row) {
            if (!empty($row['id'])) {
                $validIds[] = (int) $row['id'];
            }
        }

        sort($validIds);
        $expected = $permissionIds;
        sort($expected);

        if ($validIds !== $expected) {
            throw new \RuntimeException(
                'One or more permissions do not belong to the Customer Support permission catalogue.'
            );
        }

        return $validIds;
    }

    protected function validateTeamIdsForBrand(array $teamIds, $brandId)
    {
        $teamIds = array_values(array_unique(array_filter(array_map('intval', $teamIds))));

        if (empty($teamIds)) {
            return array();
        }

        $builder = $this->db->table('cs_teams');
        $builder->select('id');
        $builder->whereIn('id', $teamIds);
        $builder->where('deleted_at IS NULL', null, false);
        $builder->groupStart();
        $builder->where('workspace_id', $this->resolveWorkspaceId($brandId));
        $builder->orWhere('workspace_id IS NULL', null, false);
        $builder->groupEnd();

        $rows = $builder->get()->getResultArray();
        $validIds = array();

        foreach ($rows as $row) {
            if (!empty($row['id'])) {
                $validIds[] = (int) $row['id'];
            }
        }

        sort($validIds);
        $expected = $teamIds;
        sort($expected);

        if ($validIds !== $expected) {
            throw new \RuntimeException(
                'One or more selected teams do not belong to the current Customer Support brand.'
            );
        }

        return $validIds;
    }

    protected function buildCustomRoleKey($brandId, $name)
    {
        $slug = strtolower(trim((string) $name));
        $slug = preg_replace('/[^a-z0-9]+/', '_', $slug);
        $slug = trim((string) $slug, '_');

        if ($slug === '') {
            $slug = 'role';
        }

        $base = 'custom_' . (int) $brandId . '_' . $slug;
        $candidate = $base;
        $suffix = 2;

        while (
            $this->db
                ->table('cs_roles')
                ->where('role_key', $candidate)
                ->where('deleted_at IS NULL', null, false)
                ->countAllResults() > 0
        ) {
            $candidate = $base . '_' . $suffix;
            $suffix++;
        }

        return $candidate;
    }

    public function createCustomRole($brandId, $name, $description, $actorId)
    {
        $brandId = (int) $brandId;
        $name = trim((string) $name);
        $description = trim((string) $description);

        if ($brandId <= 0) {
            throw new \RuntimeException('No Customer Support brand is selected.');
        }

        if ($name === '') {
            throw new \InvalidArgumentException('Role name is required.');
        }

        if (strlen($name) > 255) {
            throw new \InvalidArgumentException('Role name cannot exceed 255 characters.');
        }

        $roleKey = $this->buildCustomRoleKey($brandId, $name);

        $data = array(
            'workspace_id' => $this->resolveWorkspaceId($brandId),
            'role_key' => $roleKey,
            'role_name' => $name,
            'description' => $description !== '' ? $description : null,
            'is_system' => 0,
            'status' => 'Active',
            'created_by_id' => $actorId !== '' ? $actorId : null,
            'updated_by_id' => $actorId !== '' ? $actorId : null,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
            'deleted_at' => null
        );

        if (!$this->db->table('cs_roles')->insert($data)) {
            $error = $this->db->error();
            throw new \RuntimeException(
                'Unable to create custom role. '
                . (isset($error['message']) ? $error['message'] : '')
            );
        }

        $roleId = (int) $this->db->insertID();

        /*
         * Safe default for a newly created role:
         * ticket visibility begins at ASSIGNED until an administrator
         * deliberately broadens the scope.
         */
        $this->db
            ->table('cs_role_data_scopes')
            ->insert(
                array(
                    'role_id' => $roleId,
                    'resource_key' => 'ticket',
                    'scope_type' => 'ASSIGNED',
                    'scope_reference_id' => 0,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                    'deleted_at' => null
                )
            );

        return $roleId;
    }

    public function updateCustomRole($roleId, $brandId, $name, $description, $actorId)
    {
        $role = $this->requireMutableRoleForBrand($roleId, $brandId);
        $name = trim((string) $name);
        $description = trim((string) $description);

        if ($name === '') {
            throw new \InvalidArgumentException('Role name is required.');
        }

        if (strlen($name) > 255) {
            throw new \InvalidArgumentException('Role name cannot exceed 255 characters.');
        }

        return (bool) $this->db
            ->table('cs_roles')
            ->where('id', (int) $role['id'])
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->update(array(
                'role_name' => $name,
                'description' => $description !== '' ? $description : null,
                'updated_by_id' => $actorId !== '' ? $actorId : null,
                'updated_at' => date('Y-m-d H:i:s')
            ));
    }

    public function deactivateCustomRole($roleId, $brandId, $actorId)
    {
        return $this->archiveBrandRole($roleId, $brandId, $actorId);
    }

    /**
     * Suspend a company-scoped role without deleting history.
     * Global system templates are cloned into the company first.
     *
     * @param int $roleId
     * @param int $brandId
     * @param string $actorId
     * @return array
     */
    public function suspendBrandRole($roleId, $brandId, $actorId)
    {
        $role = $this->ensureBrandScopedMatrixRole((int) $roleId, (int) $brandId);
        $this->assertRoleLifecycleAllowed($role, 'suspend');
        $activeAssignments = $this->countActiveAssignmentsForRole((int) $role['id'], (int) $brandId);

        $ok = (bool) $this->db
            ->table('cs_roles')
            ->where('id', (int) $role['id'])
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->update(array(
                'status' => 'Inactive',
                'updated_by_id' => $actorId !== '' ? $actorId : null,
                'updated_at' => date('Y-m-d H:i:s'),
                'deleted_at' => null
            ));
        if (!$ok) {
            throw new \RuntimeException('Unable to suspend the role.');
        }

        return array(
            'role' => $this->getRoleById((int) $role['id']),
            'active_assignments' => $activeAssignments,
            'message' => $activeAssignments > 0
                ? 'Role suspended. ' . $activeAssignments . ' active assignment(s) no longer receive permissions from this role until it is reactivated.'
                : 'Role suspended for this company.'
        );
    }

    /**
     * @param int $roleId
     * @param int $brandId
     * @param string $actorId
     * @return array
     */
    public function reactivateBrandRole($roleId, $brandId, $actorId)
    {
        $role = $this->ensureBrandScopedMatrixRole((int) $roleId, (int) $brandId);
        $this->assertRoleLifecycleAllowed($role, 'reactivate');

        $ok = (bool) $this->db
            ->table('cs_roles')
            ->where('id', (int) $role['id'])
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('deleted_at IS NULL', null, false)
            ->update(array(
                'status' => 'Active',
                'updated_by_id' => $actorId !== '' ? $actorId : null,
                'updated_at' => date('Y-m-d H:i:s')
            ));
        if (!$ok) {
            throw new \RuntimeException('Unable to reactivate the role.');
        }

        return array(
            'role' => $this->getRoleById((int) $role['id']),
            'message' => 'Role reactivated for this company.'
        );
    }

    /**
     * Soft-archive an eligible company custom role.
     *
     * @param int $roleId
     * @param int $brandId
     * @param string $actorId
     * @return array
     */
    public function archiveBrandRole($roleId, $brandId, $actorId)
    {
        $role = $this->ensureBrandScopedMatrixRole((int) $roleId, (int) $brandId);
        $this->assertRoleLifecycleAllowed($role, 'archive');

        if (!empty($role['is_system'])) {
            throw new \RuntimeException(
                'Built-in roles cannot be archived. Suspend the company configuration instead.'
            );
        }

        $activeAssignments = $this->countActiveAssignmentsForRole((int) $role['id'], (int) $brandId);
        if ($activeAssignments > 0) {
            throw new \RuntimeException(
                'This role still has ' . $activeAssignments
                . ' active assignment(s). Change or revoke those assignments before archiving the role.'
            );
        }

        $ok = (bool) $this->db
            ->table('cs_roles')
            ->where('id', (int) $role['id'])
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->update(array(
                'status' => 'Inactive',
                'updated_by_id' => $actorId !== '' ? $actorId : null,
                'updated_at' => date('Y-m-d H:i:s'),
                'deleted_at' => date('Y-m-d H:i:s')
            ));
        if (!$ok) {
            throw new \RuntimeException('Unable to archive the role.');
        }

        return array(
            'role_id' => (int) $role['id'],
            'archived' => true,
            'message' => 'Custom role archived. Historical assignments and audit rows were preserved.'
        );
    }

    /**
     * @param array $role
     * @param string $action
     * @return void
     */
    protected function assertRoleLifecycleAllowed(array $role, $action)
    {
        $roleKey = isset($role['role_key']) ? strtolower(trim((string) $role['role_key'])) : '';
        $verbs = array(
            'suspend' => 'suspended',
            'reactivate' => 'reactivated',
            'archive' => 'archived'
        );
        $label = isset($verbs[$action]) ? $verbs[$action] : ($action . 'ed');
        if ($roleKey === 'owner') {
            throw new \RuntimeException(
                'The Owner role cannot be ' . $label . '. Essential ownership access stays protected.'
            );
        }
        if ($roleKey === 'customer') {
            throw new \RuntimeException(
                'The Customer portal role cannot be managed from Internal Access Control.'
            );
        }
    }

    /**
     * @param int $roleId
     * @param int $brandId
     * @return int
     */
    public function countActiveAssignmentsForRole($roleId, $brandId)
    {
        return (int) $this->db
            ->table('cs_user_roles')
            ->where('role_id', (int) $roleId)
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('status', 'Active')
            ->where('deleted_at IS NULL', null, false)
            ->countAllResults();
    }

    /**
     * Active primary role for one person in one scope.
     *
     * @param int $personId
     * @param int $brandId
     * @param int $branchId
     * @return array
     */
    public function listActiveAssignmentsInScope($personId, $brandId, $branchId = 0)
    {
        $builder = $this->db->table('cs_user_roles ur')
            ->select(
                'ur.id, ur.id AS user_role_id, ur.workspace_id, ur.person_id, ur.role_id, ur.status, ur.assigned_at, '
                . 'ur.branch_id, ur.assignment_scope, r.role_key, r.role_name, r.is_system, p.display_name',
                false
            )
            ->join('cs_roles r', 'r.id = ur.role_id', 'inner')
            ->join('cs_people p', 'p.id = ur.person_id', 'left')
            ->where('ur.workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('ur.person_id', (int) $personId)
            ->where('ur.status', 'Active')
            ->where('ur.deleted_at IS NULL', null, false)
            ->where('r.deleted_at IS NULL', null, false);

        $bh = \App\Services\CustomerSupport\OrganizationId::normalizeBranch($branchId);
        if ($bh === 'all') {
            $bh = '';
        }
        if ($this->db->fieldExists('branch_id', 'cs_user_roles')) {
            if ($bh !== '') {
                $builder->where('ur.branch_id', $bh);
                if ($this->db->fieldExists('assignment_scope', 'cs_user_roles')) {
                    $builder->where('ur.assignment_scope', 'branch');
                }
            } else {
                $builder->groupStart()
                    ->where('ur.branch_id IS NULL', null, false)
                    ->orWhere('ur.branch_id', '')
                    ->orWhere('ur.branch_id', 0)
                    ->groupEnd();
                if ($this->db->fieldExists('assignment_scope', 'cs_user_roles')) {
                    $builder->groupStart()
                        ->where('ur.assignment_scope', 'company')
                        ->orWhere('ur.assignment_scope IS NULL', null, false)
                        ->orWhere('ur.assignment_scope', '')
                        ->groupEnd();
                }
            }
        }

        return $builder->orderBy('ur.id', 'ASC')->get()->getResultArray();
    }

    /**
     * Replace the active primary role in one scope inside a transaction.
     *
     * @param int $personId
     * @param int $roleId
     * @param int $brandId
     * @param string $actorId
     * @param int $branchId
     * @return array
     */
    public function changePrimaryRoleInScope($personId, $roleId, $brandId, $actorId, $branchId = 0)
    {
        $brandId = (int) $brandId;
        $personId = (int) $personId;
        $roleId = (int) $roleId;
        $bh = \App\Services\CustomerSupport\OrganizationId::normalizeBranch($branchId);
        if ($bh === 'all') {
            $bh = '';
        }
        $branchId = $bh;
        $actorId = trim((string) $actorId);
        $now = date('Y-m-d H:i:s');
        $assignmentScope = $branchId !== '' ? 'branch' : 'company';

        $person = $this->getPersonForBrand($personId, $brandId);
        if (!$person) {
            throw new \RuntimeException(
                'The selected person is not available in the current internal Customer Support workspace.'
            );
        }

        $role = $this->getRoleForBrand($roleId, $brandId, true);
        if (!$role) {
            throw new \RuntimeException(
                'The selected role is not available to the current Customer Support workspace.'
            );
        }
        if (isset($role['role_key']) && strtolower(trim((string) $role['role_key'])) === 'customer') {
            throw new \RuntimeException(
                'The Customer role belongs to the external Customer Portal and cannot be assigned from Internal Access Control.'
            );
        }
        if (isset($role['status']) && strtolower((string) $role['status']) !== 'active') {
            throw new \RuntimeException('That role is suspended or archived and cannot be assigned.');
        }

        $this->db->transBegin();
        try {
            $current = $this->listActiveAssignmentsInScope($personId, $brandId, $branchId);
            $previous = array();
            foreach ($current as $row) {
                $previous[] = array(
                    'user_role_id' => isset($row['id']) ? (int) $row['id'] : 0,
                    'role_id' => isset($row['role_id']) ? (int) $row['role_id'] : 0,
                    'role_key' => isset($row['role_key']) ? (string) $row['role_key'] : '',
                    'role_name' => isset($row['role_name']) ? (string) $row['role_name'] : ''
                );
                if ((int) $row['role_id'] === $roleId) {
                    continue;
                }
                $this->db->table('cs_user_roles')->where('id', (int) $row['id'])->update(array(
                    'status' => 'Inactive',
                    'deleted_at' => $now,
                    'updated_at' => $now
                ));
            }

            $existingSame = $this->db
                ->table('cs_user_roles')
                ->where('workspace_id', $this->resolveWorkspaceId($brandId))
                ->where('person_id', $personId)
                ->where('role_id', $roleId)
                ->orderBy('id', 'DESC')
                ->get()
                ->getRowArray();

            if ($existingSame) {
                $assignmentId = (int) $existingSame['id'];
                $payload = array(
                    'status' => 'Active',
                    'assigned_by_id' => $actorId !== '' ? $actorId : null,
                    'assigned_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null
                );
                if ($this->db->fieldExists('branch_id', 'cs_user_roles')) {
                    $bh = \App\Services\CustomerSupport\OrganizationId::normalizeBranch($branchId);
                    $payload['branch_id'] = ($bh !== '' && $bh !== 'all') ? $bh : null;
                }
                if ($this->db->fieldExists('assignment_scope', 'cs_user_roles')) {
                    $payload['assignment_scope'] = $assignmentScope;
                }
                $this->db->table('cs_user_roles')->where('id', $assignmentId)->update($payload);
            } else {
                $insert = array(
                    'workspace_id' => $this->resolveWorkspaceId($brandId),
                    'person_id' => $personId,
                    'role_id' => $roleId,
                    'status' => 'Active',
                    'assigned_by_id' => $actorId !== '' ? $actorId : null,
                    'assigned_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null
                );
                if ($this->db->fieldExists('branch_id', 'cs_user_roles')) {
                    $bh = \App\Services\CustomerSupport\OrganizationId::normalizeBranch($branchId);
                    $insert['branch_id'] = ($bh !== '' && $bh !== 'all') ? $bh : null;
                }
                if ($this->db->fieldExists('assignment_scope', 'cs_user_roles')) {
                    $insert['assignment_scope'] = $assignmentScope;
                }
                if (!$this->db->table('cs_user_roles')->insert($insert)) {
                    throw new \RuntimeException('Unable to save the role assignment.');
                }
                $assignmentId = (int) $this->db->insertID();
            }

            $remaining = $this->listActiveAssignmentsInScope($personId, $brandId, $branchId);
            if (count($remaining) !== 1 || (int) $remaining[0]['role_id'] !== $roleId) {
                throw new \RuntimeException(
                    'Same-scope primary role uniqueness could not be confirmed after the change.'
                );
            }

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('The role change transaction failed.');
            }
            $this->db->transCommit();

            return array(
                'assignment' => $remaining[0],
                'previous' => $previous,
                'changed' => true,
                'assignment_scope' => $assignmentScope,
                'branch_id' => $branchId > 0 ? $branchId : null
            );
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }
    public function assignRoleToPerson($personId, $roleId, $brandId, $actorId)
    {
        $brandId = (int) $brandId;
        $personId = (int) $personId;
        $roleId = (int) $roleId;
        $actorId = trim((string) $actorId);

        if ($brandId <= 0 || $personId <= 0 || $roleId <= 0) {
            throw new \InvalidArgumentException('A valid brand, person and role are required.');
        }

        $person = $this->getPersonForBrand($personId, $brandId);

        if (!$person) {
            throw new \RuntimeException(
                'The selected person is not available in the current internal Customer Support workspace.'
            );
        }

        $role = $this->getRoleForBrand($roleId, $brandId, true);

        if (!$role) {
            throw new \RuntimeException(
                'The selected role is not available to the current Customer Support workspace.'
            );
        }

        if (
            isset($role['role_key'])
            && strtolower(trim((string) $role['role_key'])) === 'customer'
        ) {
            throw new \RuntimeException(
                'The Customer role belongs to the external Customer Portal and cannot be assigned from Internal Access Control.'
            );
        }

        $now = date('Y-m-d H:i:s');

        /*
         * Important:
         * A role assignment may already exist as an inactive/soft-deleted row.
         * Re-activate that row instead of blindly inserting another copy.
         * This also makes Assign Role reliably idempotent.
         */
        $existing = $this->db
            ->table('cs_user_roles')
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('person_id', $personId)
            ->where('role_id', $roleId)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        $this->db->transBegin();

        try {
            $assignmentId = 0;

            if ($existing) {
                $assignmentId = (int) $existing['id'];

                $ok = $this->db
                    ->table('cs_user_roles')
                    ->where('id', $assignmentId)
                    ->where('workspace_id', $this->resolveWorkspaceId($brandId))
                    ->update(array(
                        'status' => 'Active',
                        'assigned_by_id' => $actorId !== '' ? $actorId : null,
                        'assigned_at' => $now,
                        'updated_at' => $now,
                        'deleted_at' => null
                    ));
            } else {
                $ok = $this->db
                    ->table('cs_user_roles')
                    ->insert(array(
                        'workspace_id' => $this->resolveWorkspaceId($brandId),
                        'person_id' => $personId,
                        'role_id' => $roleId,
                        'status' => 'Active',
                        'assigned_by_id' => $actorId !== '' ? $actorId : null,
                        'assigned_at' => $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                        'deleted_at' => null
                    ));

                $assignmentId = $ok ? (int) $this->db->insertID() : 0;
            }

            if (!$ok || $assignmentId <= 0) {
                $error = $this->db->error();

                throw new \RuntimeException(
                    'Unable to save the application role assignment. '
                    . (isset($error['message']) ? $error['message'] : '')
                );
            }

            /*
             * Verify the exact row that the Access Control page reads.
             * This prevents a false "Role assigned successfully" message when
             * the write did not actually produce a visible active assignment.
             */
            $verified = $this->db
                ->table('cs_user_roles ur')
                ->select(
                    'ur.id, ur.workspace_id, ur.person_id, ur.role_id, ur.status, ur.assigned_at, '
                    . 'p.display_name, r.role_key, r.role_name, r.workspace_id AS role_brand_id, r.is_system',
                    false
                )
                ->join('cs_people p', 'p.id = ur.person_id', 'inner')
                ->join('cs_roles r', 'r.id = ur.role_id', 'inner')
                ->where('ur.id', $assignmentId)
                ->where('ur.workspace_id', $this->resolveWorkspaceId($brandId))
                ->where('ur.person_id', $personId)
                ->where('ur.role_id', $roleId)
                ->where('ur.status', 'Active')
                ->where('ur.deleted_at IS NULL', null, false)
                ->where('r.status', 'Active')
                ->where('r.deleted_at IS NULL', null, false)
                ->get()
                ->getRowArray();

            if (!$verified) {
                throw new \RuntimeException(
                    'The role assignment was written but could not be read back as an active application role.'
                );
            }

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('The database transaction for the role assignment failed.');
            }

            $this->db->transCommit();

            return $verified;

        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function removeUserRole($userRoleId, $brandId)
    {
        $userRoleId = (int) $userRoleId;
        $brandId = (int) $brandId;

        $assignment = $this->db
            ->table('cs_user_roles ur')
            ->select('ur.id, ur.workspace_id, ur.person_id, ur.role_id, r.role_key')
            ->join('cs_roles r', 'r.id = ur.role_id', 'inner')
            ->where('ur.id', $userRoleId)
            ->where('ur.workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('ur.deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        if (!$assignment) {
            throw new \RuntimeException(
                'The role assignment was not found in the current internal Customer Support workspace.'
            );
        }

        if (
            isset($assignment['role_key'])
            && $assignment['role_key'] === 'owner'
        ) {
            $builder = $this->db->table('cs_user_roles ur');
            $builder->join('cs_roles r', 'r.id = ur.role_id', 'inner');
            $builder->where('r.role_key', 'owner');
            $builder->where('ur.workspace_id', $this->resolveWorkspaceId($brandId));
            $builder->where('ur.status', 'Active');
            $builder->where('r.status', 'Active');
            $builder->where('ur.deleted_at IS NULL', null, false);
            $builder->where('r.deleted_at IS NULL', null, false);

            if ($builder->countAllResults() <= 1) {
                throw new \RuntimeException(
                    'The last active Owner role assignment for this internal support workspace cannot be removed.'
                );
            }
        }

        return (bool) $this->db
            ->table('cs_user_roles')
            ->where('id', $userRoleId)
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->update(array(
                'status' => 'Inactive',
                'deleted_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ));
    }
    public function replaceRolePermissions($roleId, array $permissionIds, $brandId)
    {
        $roleId = (int) $roleId;
        $brandId = (int) $brandId;

        $role = $this->requireMatrixEditableRoleForBrand($roleId, $brandId);
        $roleId = isset($role['id']) ? (int) $role['id'] : 0;
        $permissionIds = $this->validatePermissionIds($permissionIds);

        $this->db->transBegin();

        try {
            $this->db
                ->table('cs_role_permissions')
                ->where('role_id', $roleId)
                ->delete();

            foreach ($permissionIds as $permissionId) {
                $this->db->table('cs_role_permissions')->insert(array(
                    'role_id' => $roleId,
                    'permission_id' => (int) $permissionId,
                    'created_at' => date('Y-m-d H:i:s')
                ));
            }

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Unable to update role permissions.');
            }

            $this->db->transCommit();

            return array(
                'saved' => true,
                'role_id' => $roleId,
                'role' => $role,
                'permission_count' => count($permissionIds)
            );

        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }
    public function replaceRoleTicketScope($roleId, $scopeType, array $selectedTeamIds, $brandId)
    {
        $roleId = (int) $roleId;
        $brandId = (int) $brandId;
        $scopeType = strtoupper(trim((string) $scopeType));

        $this->requireMutableRoleForBrand($roleId, $brandId);

        $allowed = array(
            'OWN',
            'ASSIGNED',
            'TEAM',
            'SELECTED_TEAMS',
            'BRAND'
        );

        if (!in_array($scopeType, $allowed, true)) {
            throw new \InvalidArgumentException('Invalid ticket data scope.');
        }

        $selectedTeamIds = $this->validateTeamIdsForBrand(
            $selectedTeamIds,
            $brandId
        );

        if (
            $scopeType === 'SELECTED_TEAMS'
            && empty($selectedTeamIds)
        ) {
            throw new \InvalidArgumentException(
                'Select at least one team for SELECTED_TEAMS scope.'
            );
        }

        $this->db->transBegin();

        try {
            $this->db
                ->table('cs_role_data_scopes')
                ->where('role_id', $roleId)
                ->where('resource_key', 'ticket')
                ->update(array(
                    'deleted_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ));

            if ($scopeType === 'SELECTED_TEAMS') {
                foreach ($selectedTeamIds as $teamId) {
                    $this->db->table('cs_role_data_scopes')->insert(array(
                        'role_id' => $roleId,
                        'resource_key' => 'ticket',
                        'scope_type' => 'SELECTED_TEAM',
                        'scope_reference_id' => (int) $teamId,
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s'),
                        'deleted_at' => null
                    ));
                }
            } else {
                $this->db->table('cs_role_data_scopes')->insert(array(
                    'role_id' => $roleId,
                    'resource_key' => 'ticket',
                    'scope_type' => $scopeType,
                    'scope_reference_id' => 0,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                    'deleted_at' => null
                ));
            }

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Unable to update role data scope.');
            }

            $this->db->transCommit();

            return true;

        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }
    public function replaceUserSelectedTeams($personId, $brandId, array $teamIds, $actorId)
    {
        $personId = (int) $personId;
        $brandId = (int) $brandId;

        if (!$this->getPersonForBrand($personId, $brandId)) {
            throw new \RuntimeException(
                'The selected person is not available in the current internal Customer Support workspace.'
            );
        }

        $teamIds = $this->validateTeamIdsForBrand(
            $teamIds,
            $brandId
        );

        $this->db->transBegin();

        try {
            $this->db
                ->table('cs_user_scope_grants')
                ->where('person_id', $personId)
                ->where('workspace_id', $this->resolveWorkspaceId($brandId))
                ->where('resource_key', 'ticket')
                ->where('scope_type', 'SELECTED_TEAM')
                ->update(array(
                    'status' => 'Inactive',
                    'deleted_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ));

            foreach ($teamIds as $teamId) {
                $this->db->table('cs_user_scope_grants')->insert(array(
                    'workspace_id' => $this->resolveWorkspaceId($brandId),
                    'person_id' => $personId,
                    'resource_key' => 'ticket',
                    'scope_type' => 'SELECTED_TEAM',
                    'scope_reference_id' => (int) $teamId,
                    'status' => 'Active',
                    'granted_by_id' => $actorId !== '' ? $actorId : null,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                    'deleted_at' => null
                ));
            }

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Unable to update selected team grants.');
            }

            $this->db->transCommit();

            return true;

        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }
    protected function buildAccessControlPeopleBuilder($brandId, array $filters)
    {
        $brandId = (int) $brandId;

        $builder = $this->db->table('cs_people p');

        $workspaceId = (int) $this->resolveWorkspaceId($brandId);

        $builder->join(
            'cs_user_roles urf',
            "urf.person_id = p.id AND urf.workspace_id = {$workspaceId} AND urf.status = 'Active' AND urf.deleted_at IS NULL",
            'left',
            false
        );

        $builder->join(
            'cs_roles rf',
            "rf.id = urf.role_id AND rf.status = 'Active' AND rf.deleted_at IS NULL "
            . "AND rf.role_key <> 'customer' "
            . "AND (rf.workspace_id = {$workspaceId} OR rf.workspace_id IS NULL)",
            'left',
            false
        );

        $builder->join(
            'cs_team_members tmf',
            'tmf.person_id = p.id AND tmf.deleted_at IS NULL',
            'left',
            false
        );

        $builder->join(
            'cs_teams tf',
            "tf.id = tmf.team_id AND tf.deleted_at IS NULL "
            . "AND (tf.workspace_id = {$workspaceId} OR tf.workspace_id IS NULL)",
            'left',
            false
        );

        $builder->where('p.deleted_at IS NULL', null, false);
        $builder->where('p.status', 'Active');
        $builder->groupStart();
        $builder->where('p.workspace_id', $this->resolveWorkspaceId($brandId));
        $builder->orWhere('p.workspace_id IS NULL', null, false);
        $builder->groupEnd();

        $query = isset($filters['q'])
            ? trim((string) $filters['q'])
            : '';

        if ($query !== '') {
            $builder->groupStart();
            $builder->like('p.display_name', $query);
            $builder->orLike('p.work_email', $query);
            $builder->orLike('p.factor_user_id', $query);
            $builder->orLike('p.erp_user_id', $query);
            $builder->orLike('p.employee_code', $query);
            $builder->orLike('p.department_name', $query);
            $builder->orLike('p.designation_name', $query);
            $builder->orLike('rf.role_name', $query);
            $builder->orLike('tf.name', $query);
            $builder->groupEnd();
        }

        $roleId = isset($filters['role_id'])
            ? (int) $filters['role_id']
            : 0;

        if ($roleId > 0) {
            $builder->where('rf.id', $roleId);
        }

        $teamId = isset($filters['team_id'])
            ? (int) $filters['team_id']
            : 0;

        if ($teamId > 0) {
            $builder->where('tf.id', $teamId);
        }

        $roleState = isset($filters['role_state'])
            ? strtolower(trim((string) $filters['role_state']))
            : 'all';

        if ($roleState === 'with_role') {
            $builder->where('rf.id IS NOT NULL', null, false);
        } elseif ($roleState === 'without_role') {
            $builder->where('rf.id IS NULL', null, false);
        }

        return $builder;
    }

    public function getAccessControlData($brandId, array $peopleFilters = array())
    {
        $brandId = (int) $brandId;

        $query = isset($peopleFilters['q'])
            ? trim((string) $peopleFilters['q'])
            : '';

        $roleId = isset($peopleFilters['role_id'])
            ? max(0, (int) $peopleFilters['role_id'])
            : 0;

        $teamId = isset($peopleFilters['team_id'])
            ? max(0, (int) $peopleFilters['team_id'])
            : 0;

        $roleState = isset($peopleFilters['role_state'])
            ? strtolower(trim((string) $peopleFilters['role_state']))
            : 'all';

        if (!in_array($roleState, array('all', 'with_role', 'without_role'), true)) {
            $roleState = 'all';
        }

        $page = isset($peopleFilters['page'])
            ? max(1, (int) $peopleFilters['page'])
            : 1;

        $perPage = isset($peopleFilters['per_page'])
            ? (int) $peopleFilters['per_page']
            : 25;

        if (!in_array($perPage, array(10, 25, 50, 100), true)) {
            $perPage = 25;
        }

        $normalizedFilters = array(
            'q' => $query,
            'role_id' => $roleId,
            'team_id' => $teamId,
            'role_state' => $roleState,
            'page' => $page,
            'per_page' => $perPage
        );

        $rolesBuilder = $this->db->table('cs_roles');
        $rolesBuilder->where('deleted_at IS NULL', null, false);
        $rolesBuilder->where('role_key !=', 'customer');
        /*
         * Active global/company roles, plus suspended company-scoped roles so
         * Owners can reactivate them. Archived (soft-deleted) roles stay hidden.
         */
        $rolesBuilder->groupStart();
        $rolesBuilder->where('status', 'Active');
        $rolesBuilder->orGroupStart();
        $rolesBuilder->where('status', 'Inactive');
        $rolesBuilder->where('workspace_id', $this->resolveWorkspaceId($brandId));
        $rolesBuilder->groupEnd();
        $rolesBuilder->groupEnd();
        $rolesBuilder->groupStart();
        $rolesBuilder->where('workspace_id', $this->resolveWorkspaceId($brandId));
        $rolesBuilder->orWhere('workspace_id IS NULL', null, false);
        $rolesBuilder->groupEnd();

        $rolesRaw = $rolesBuilder
            ->orderBy('CASE WHEN workspace_id = ' . (int) $this->resolveWorkspaceId($brandId) . ' THEN 0 ELSE 1 END', 'ASC', false)
            ->orderBy('is_system', 'DESC')
            ->orderBy('role_name', 'ASC')
            ->get()
            ->getResultArray();

        /*
         * Prefer company-scoped role rows over global system templates when both
         * share the same role_key. Keeps one Support Agent entry per company.
         */
        $roles = array();
        $seenRoleKeys = array();
        foreach ($rolesRaw as $role) {
            $roleKey = isset($role['role_key']) ? strtolower(trim((string) $role['role_key'])) : '';
            if ($roleKey === '' || isset($seenRoleKeys[$roleKey])) {
                continue;
            }
            $seenRoleKeys[$roleKey] = true;
            $roles[] = $role;
        }

        $visibleRoleIds = array();

        foreach ($roles as $role) {
            if (!empty($role['id'])) {
                $visibleRoleIds[] = (int) $role['id'];
            }
        }

        $teamsBuilder = $this->db->table('cs_teams');
        $teamsBuilder->where('deleted_at IS NULL', null, false);
        $teamsBuilder->groupStart();
        $teamsBuilder->where('workspace_id', $this->resolveWorkspaceId($brandId));
        $teamsBuilder->orWhere('workspace_id IS NULL', null, false);
        $teamsBuilder->groupEnd();

        $teams = $teamsBuilder
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        $countBuilder = $this->buildAccessControlPeopleBuilder(
            $brandId,
            $normalizedFilters
        );

        $countRow = $countBuilder
            ->select('COUNT(DISTINCT p.id) AS total_people', false)
            ->get()
            ->getRowArray();

        $totalPeople = isset($countRow['total_people'])
            ? (int) $countRow['total_people']
            : 0;

        $totalPages = $totalPeople > 0
            ? (int) ceil($totalPeople / $perPage)
            : 1;

        if ($page > $totalPages) {
            $page = $totalPages;
            $normalizedFilters['page'] = $page;
        }

        $offset = ($page - 1) * $perPage;

        $peopleBuilder = $this->buildAccessControlPeopleBuilder(
            $brandId,
            $normalizedFilters
        );

        $people = $peopleBuilder
            ->select('p.*')
            ->groupBy('p.id')
            ->orderBy('p.display_name', 'ASC')
            ->orderBy('p.id', 'ASC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        $visiblePersonIds = array();

        foreach ($people as $person) {
            if (!empty($person['id'])) {
                $visiblePersonIds[] = (int) $person['id'];
            }
        }

        $userRolesBuilder = $this->db->table('cs_user_roles ur');
        $userRoleSelect = 'ur.id, ur.id AS user_role_id, ur.workspace_id, ur.person_id, ur.role_id, ur.status, ur.assigned_at, '
            . 'p.display_name, p.work_email, r.role_key, r.role_name, r.workspace_id AS role_brand_id, r.is_system';
        if ($this->db->fieldExists('branch_id', 'cs_user_roles')) {
            $userRoleSelect .= ', ur.branch_id';
        }
        if ($this->db->fieldExists('assignment_scope', 'cs_user_roles')) {
            $userRoleSelect .= ', ur.assignment_scope';
        }
        if ($this->db->fieldExists('assigned_by_id', 'cs_user_roles')) {
            $userRoleSelect .= ', ur.assigned_by_id';
        }
        $userRolesBuilder->select($userRoleSelect, false);
        $userRolesBuilder->join('cs_people p', 'p.id = ur.person_id', 'left');
        $userRolesBuilder->join('cs_roles r', 'r.id = ur.role_id', 'left');
        $userRolesBuilder->where('ur.deleted_at IS NULL', null, false);
        $userRolesBuilder->where('ur.status', 'Active');
        $userRolesBuilder->where('ur.workspace_id', $this->resolveWorkspaceId($brandId));
        $userRolesBuilder->where('r.deleted_at IS NULL', null, false);
        $userRolesBuilder->where('r.status', 'Active');
        $userRolesBuilder->where('r.role_key !=', 'customer');

        if (!empty($visiblePersonIds)) {
            $userRolesBuilder->whereIn('ur.person_id', $visiblePersonIds);
        } else {
            $userRolesBuilder->where('1 = 0', null, false);
        }

        $rolePermissionRows = array();
        $scopeRows = array();

        if (!empty($visibleRoleIds)) {
            $rolePermissionRows = $this->db
                ->table('cs_role_permissions')
                ->select('role_id, permission_id')
                ->whereIn('role_id', $visibleRoleIds)
                ->get()
                ->getResultArray();

            $scopeRows = $this->db
                ->table('cs_role_data_scopes')
                ->select('id, role_id, resource_key, scope_type, scope_reference_id')
                ->whereIn('role_id', $visibleRoleIds)
                ->where('deleted_at IS NULL', null, false)
                ->get()
                ->getResultArray();
        }

        $userScopeRows = array();

        if (!empty($visiblePersonIds)) {
            $userScopeRows = $this->db
                ->table('cs_user_scope_grants')
                ->select('id, workspace_id, person_id, resource_key, scope_type, scope_reference_id, status')
                ->where('workspace_id', $this->resolveWorkspaceId($brandId))
                ->whereIn('person_id', $visiblePersonIds)
                ->where('status', 'Active')
                ->where('deleted_at IS NULL', null, false)
                ->get()
                ->getResultArray();
        }

        $from = $totalPeople > 0 ? $offset + 1 : 0;
        $to = $totalPeople > 0 ? min($offset + $perPage, $totalPeople) : 0;

        return array(
            'workspace_id' => $this->resolveWorkspaceId($brandId),
            'roles' => $roles,
            'permissions' => $this->db
                ->table('cs_permissions')
                ->where('module_name', 'CustomerSupport')
                ->orderBy('permission_key', 'ASC')
                ->get()
                ->getResultArray(),
            'people' => $people,
            'people_filters' => $normalizedFilters,
            'people_pagination' => array(
                'page' => $page,
                'per_page' => $perPage,
                'total' => $totalPeople,
                'total_pages' => $totalPages,
                'from' => $from,
                'to' => $to
            ),
            'user_roles' => $userRolesBuilder
                ->orderBy('p.display_name', 'ASC')
                ->orderBy('r.role_name', 'ASC')
                ->get()
                ->getResultArray(),
            'role_permissions' => $rolePermissionRows,
            'role_scopes' => $scopeRows,
            'user_scope_grants' => $userScopeRows,
            'teams' => $teams
        );
    }

    /**
     * CS access index keyed by factor_user_id for the employee directory.
     *
     * @param int $brandId
     * @return array
     */
    public function getAccessIndexByFactorUserId($brandId)
    {
        $brandId = (int) $brandId;
        $rows = $this->db
            ->table('cs_people p')
            ->select(
                'p.id AS person_id, p.factor_user_id, p.status, p.identity_status, p.deleted_at,'
                . ' r.id AS role_id, r.role_name, t.id AS team_id, t.name AS team_name',
                false
            )
            ->join(
                'cs_user_roles ur',
                "ur.person_id = p.id AND ur.workspace_id = {$brandId} AND ur.status = 'Active' AND ur.deleted_at IS NULL",
                'left',
                false
            )
            ->join(
                'cs_roles r',
                "r.id = ur.role_id AND r.status = 'Active' AND r.deleted_at IS NULL AND r.role_key <> 'customer'",
                'left',
                false
            )
            ->join(
                'cs_team_members tm',
                'tm.person_id = p.id AND tm.deleted_at IS NULL',
                'left',
                false
            )
            ->join(
                'cs_teams t',
                "t.id = tm.team_id AND t.deleted_at IS NULL AND (t.workspace_id = {$brandId} OR t.workspace_id IS NULL)",
                'left',
                false
            )
            ->where('p.factor_user_id IS NOT NULL', null, false)
            ->where('p.factor_user_id !=', '')
            ->groupStart()
            ->where('p.workspace_id', $this->resolveWorkspaceId($brandId))
            ->orWhere('p.workspace_id IS NULL', null, false)
            ->groupEnd()
            ->get()
            ->getResultArray();

        $index = array();
        foreach ($rows as $row) {
            $factorId = trim((string) $row['factor_user_id']);
            if ($factorId === '') {
                continue;
            }
            if (!isset($index[$factorId])) {
                $personActive = empty($row['deleted_at'])
                    && strtolower((string) $row['status']) === 'active'
                    && strtolower((string) $row['identity_status']) === 'active';
                $index[$factorId] = array(
                    'person_id' => (int) $row['person_id'],
                    'person_active' => $personActive,
                    'role_ids' => array(),
                    'role_names' => array(),
                    'team_ids' => array(),
                    'team_names' => array()
                );
            }
            if (!empty($row['role_id'])) {
                $roleId = (int) $row['role_id'];
                if (!in_array($roleId, $index[$factorId]['role_ids'], true)) {
                    $index[$factorId]['role_ids'][] = $roleId;
                    $index[$factorId]['role_names'][] = (string) $row['role_name'];
                }
            }
            if (!empty($row['team_id'])) {
                $teamId = (int) $row['team_id'];
                if (!in_array($teamId, $index[$factorId]['team_ids'], true)) {
                    $index[$factorId]['team_ids'][] = $teamId;
                    $index[$factorId]['team_names'][] = (string) $row['team_name'];
                }
            }
        }

        return $index;
    }

    /**
     * Stored access audit rows for one workspace. Ticket activity is excluded.
     *
     * @param int $brandId
     * @return array
     */
    public function listAccessAudit($brandId)
    {
        if (!$this->db->tableExists('cs_audit_logs')) {
            return array();
        }

        $rows = $this->db->table('cs_audit_logs')
            ->select('id, actor_person_id, object_type, object_id, action, old_values_json, new_values_json, created_at')
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->groupStart()
            ->whereIn('object_type', array('role', 'permission', 'user_role', 'person', 'access', 'invitation'))
            ->orLike('action', 'role.', 'after')
            ->orLike('action', 'permission.', 'after')
            ->orLike('action', 'invitation.', 'after')
            ->orLike('action', 'branch_admin.', 'after')
            ->orLike('action', 'employee.', 'after')
            ->groupEnd()
            ->orderBy('id', 'DESC')
            ->limit(80)
            ->get()
            ->getResultArray();

        return is_array($rows) ? $rows : array();
    }

    /**
     * @param int $brandId
     * @param string $action
     * @param string $objectType
     * @param int $objectId
     * @param array $after
     * @return void
     */
    public function recordAccessAudit($brandId, $action, $objectType, $objectId, array $after, array $before = array())
    {
        if (!$this->db->tableExists('cs_audit_logs')) {
            return;
        }
        $encoded = json_encode($after);
        if ($encoded === false) {
            $encoded = '{}';
        }
        $row = array(
            'workspace_id' => $this->resolveWorkspaceId($brandId),
            'actor_person_id' => null,
            'object_type' => substr((string) $objectType, 0, 100),
            'object_id' => (int) $objectId > 0 ? (int) $objectId : null,
            'action' => substr((string) $action, 0, 100),
            'new_values_json' => $encoded,
            'created_at' => date('Y-m-d H:i:s')
        );
        if (!empty($before) && $this->db->fieldExists('old_values_json', 'cs_audit_logs')) {
            $previous = json_encode($before);
            $row['old_values_json'] = $previous === false ? '{}' : $previous;
        }
        $this->db->table('cs_audit_logs')->insert($row);
    }

    /**
     * Find a CS person by factor_user_id, including inactive rows.
     *
     * @param int $brandId
     * @param string $factorUserId
     * @return array|null
     */
    public function findPersonByFactorUserId($brandId, $factorUserId)
    {
        $factorUserId = trim((string) $factorUserId);
        if ($factorUserId === '') {
            return null;
        }

        $workspaceId = (int) $this->resolveWorkspaceId($brandId);
        $builder = $this->db->table('cs_people');
        $builder->where('factor_user_id', $factorUserId);
        $builder->groupStart();
        $builder->where('workspace_id', $workspaceId);
        $builder->orWhere('workspace_id IS NULL', null, false);
        if ($workspaceId > 0) {
            $builder->orWhere(
                "id IN (SELECT ur.person_id FROM cs_user_roles ur WHERE ur.workspace_id = {$workspaceId} AND ur.status = 'Active' AND ur.deleted_at IS NULL)",
                null,
                false
            );
        }
        $builder->groupEnd();
        $builder->orderBy(
            'CASE WHEN workspace_id = ' . $workspaceId . ' THEN 0 WHEN workspace_id IS NULL THEN 1 ELSE 2 END',
            'ASC',
            false
        );
        $builder->orderBy('id', 'ASC');

        $row = $builder->get()->getRowArray();
        return $row ?: null;
    }

    /**
     * Create or reactivate the CS projection for an E-Factor employee.
     * Does not write to factor_db2.
     *
     * @param int $brandId
     * @param array $employee
     * @param string $actorId
     * @return array
     */
    /**
     * Deactivate an active role assignment by role_key for one person.
     * Does not delete the person or other roles.
     *
     * @param int $personId
     * @param int $brandId
     * @param string $roleKey
     * @param string $actorId
     * @return bool true when at least one row was deactivated
     */
    public function deactivateRoleKeyForPerson($personId, $brandId, $roleKey, $actorId = '')
    {
        $personId = (int) $personId;
        $brandId = (int) $brandId;
        $roleKey = strtolower(trim((string) $roleKey));
        if ($personId <= 0 || $brandId <= 0 || $roleKey === '') {
            return false;
        }

        $role = $this->getRoleByKey($roleKey, $brandId);
        if (!$role || empty($role['id'])) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $builder = $this->db->table('cs_user_roles')
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('person_id', $personId)
            ->where('role_id', (int) $role['id'])
            ->where('status', 'Active');
        if ($this->db->fieldExists('deleted_at', 'cs_user_roles')) {
            $builder->where('deleted_at', null);
        }
        $updated = $builder->update(array(
            'status' => 'Inactive',
            'updated_at' => $now
        ));

        return (bool) $updated;
    }

    public function upsertPersonFromEfactorEmployee($brandId, array $employee, $actorId)
    {
        $factorUserId = trim((string) (isset($employee['factor_user_id']) ? $employee['factor_user_id'] : ''));
        if ($factorUserId === '' || !ctype_digit($factorUserId)) {
            throw new \InvalidArgumentException('A valid E-Factor user ID is required.');
        }

        $now = $this->setDate();
        $existing = $this->findPersonByFactorUserId($brandId, $factorUserId);
        $payload = array(
            'workspace_id' => $this->resolveWorkspaceId($brandId),
            'factor_user_id' => $factorUserId,
            'display_name' => isset($employee['display_name']) ? (string) $employee['display_name'] : ('E-Factor User ' . $factorUserId),
            'work_email' => !empty($employee['work_email']) ? (string) $employee['work_email'] : null,
            'employee_code' => !empty($employee['employee_code']) ? (string) $employee['employee_code'] : null,
            'department_name' => !empty($employee['department_name']) ? (string) $employee['department_name'] : null,
            'designation_name' => !empty($employee['designation_name']) ? (string) $employee['designation_name'] : null,
            'identity_status' => 'Active',
            'status' => 'Active',
            'source' => 'EFACTOR',
            'last_synced_at' => $now,
            'updated_at' => $now,
            'deleted_at' => null
        );

        if ($existing) {
            $this->db->table('cs_people')
                ->where('id', (int) $existing['id'])
                ->update($payload);
            return $this->db->table('cs_people')->where('id', (int) $existing['id'])->get()->getRowArray();
        }

        $payload['created_by_id'] = $actorId !== '' ? $actorId : null;
        $payload['created_at'] = $now;
        if ($this->db->fieldExists('can_login', 'cs_people') && !isset($payload['can_login'])) {
            $payload['can_login'] = 0;
        }
        if ($this->db->fieldExists('module_access_status', 'cs_people') && !isset($payload['module_access_status'])) {
            $payload['module_access_status'] = 'pending';
        }

        if (!$this->db->table('cs_people')->insert($payload)) {
            $error = $this->db->error();
            if (isset($error['code']) && (int) $error['code'] === 1062) {
                $again = $this->findPersonByFactorUserId($brandId, $factorUserId);
                if ($again) {
                    return $again;
                }
            }
            throw new \RuntimeException(
                'Unable to create the Customer Support person. '
                . (isset($error['message']) ? $error['message'] : '')
            );
        }

        $id = (int) $this->db->insertID();
        return $this->db->table('cs_people')->where('id', $id)->get()->getRowArray();
    }

    /**
     * Directory access flags only. Does not change cs_user_roles.
     *
     * @param int $personId
     * @param int $canLogin
     * @param string $moduleStatus pending|invited|active|removed
     * @return array|null
     */
    public function setPersonDirectoryAccess($personId, $canLogin, $moduleStatus)
    {
        $personId = (int) $personId;
        if ($personId <= 0) {
            return null;
        }
        $moduleStatus = strtolower(trim((string) $moduleStatus));
        if (!in_array($moduleStatus, array('pending', 'invited', 'active', 'removed'), true)) {
            $moduleStatus = 'pending';
        }
        $now = $this->setDate();
        $update = array('updated_at' => $now);
        if ($this->db->fieldExists('can_login', 'cs_people')) {
            $update['can_login'] = $canLogin ? 1 : 0;
        }
        if ($this->db->fieldExists('module_access_status', 'cs_people')) {
            $update['module_access_status'] = $moduleStatus;
        }
        if ($moduleStatus === 'removed' && $this->db->fieldExists('status', 'cs_people')) {
            $update['status'] = 'Suspended';
        }
        if ($moduleStatus === 'active' && $this->db->fieldExists('status', 'cs_people')) {
            $update['status'] = 'Active';
        }
        $this->db->table('cs_people')->where('id', $personId)->update($update);
        return $this->db->table('cs_people')->where('id', $personId)->get()->getRowArray();
    }

    /**
     * Contact fields only. Role rows are left unchanged.
     *
     * @param int $personId
     * @param array $fields
     * @return array|null
     */
    public function updatePersonDirectoryContact($personId, array $fields)
    {
        $personId = (int) $personId;
        if ($personId <= 0) {
            return null;
        }
        $allowed = array('display_name', 'work_email', 'mobile', 'department_name', 'designation_name');
        $update = array('updated_at' => $this->setDate());
        foreach ($allowed as $key) {
            if (array_key_exists($key, $fields) && $this->db->fieldExists($key, 'cs_people')) {
                $value = trim((string) $fields[$key]);
                $update[$key] = $value !== '' ? $value : null;
            }
        }
        $this->db->table('cs_people')->where('id', $personId)->update($update);
        return $this->db->table('cs_people')->where('id', $personId)->get()->getRowArray();
    }

}
