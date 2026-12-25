<?php

namespace App\Models\HRMS;

use Config\HRMS_Database;
use Config\ERP_Database;

/**
 * HRMS_RolesModel
 *
 * Roles & Permissions module model.
 * Uses the separate HRMS database through Config\HRMS_Database.
 * PHP 7.4.33 compatible.
 */
class HRMSRolesModel
{
    protected $db;
    protected $erpDb = null;

    public function __construct()
    {
        $this->db = HRMS_Database::ci();

        try {
            $this->erpDb = ERP_Database::ci();
        } catch (\Throwable $e) {
            $this->erpDb = null;
            log_message('warning', 'ERP roles DB unavailable; HRMS roles fallback active: ' . $e->getMessage());
        }
    }

    public function getPagePayload($brandId, $actorUserId)
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $actorUserId = (int) $actorUserId;

        $this->ensureLivePermissionCatalog();
        $this->retirePermissionsForHiddenModules();

        return array(
            'summary' => $this->getSummary($brandId),
            'roles' => $this->getRoles($brandId),
            'permissions' => $this->getPermissionsGrouped(),
            'flat_permissions' => $this->getPermissionsFlat(),
            'role_permissions' => $this->getRolePermissionMap($brandId),
            'users' => $this->getUsersWithRoles($brandId),
            'user_overrides' => $this->getUserOverrideMap($brandId),
            'audit_logs' => $this->getAuditLogs($brandId, 25),
            'actor_user_id' => $actorUserId,
            'brand_id' => $brandId,
        );
    }

    public function getSummary($brandId)
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);

        return array(
            'roles' => count(array_filter($this->getRoles($brandId), static function ($role) { return ($role['status'] ?? '') === 'active'; })),
            'permissions' => $this->countRows('hrms_permissions', array('status' => 'active')),
            'users' => $this->countRows('hrms_users', array('brand_id' => $brandId, 'status' => 'active')),
            'audits' => $this->countRows('hrms_permission_audit_logs', array('brand_id' => $brandId)),
        );
    }

    public function getRoles($brandId)
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $customPrefix = 'custom_' . $brandId . '_';

        $userCounts = $this->getRoleUserCounts($brandId);
        $permissionCounts = $this->getRolePermissionCounts();

        $rows = $this->db->table('hrms_roles r')
            ->select('r.id, r.role_key, r.role_name, r.description, r.is_system, r.status, r.created_at, r.updated_at')
            ->groupStart()
                ->where('r.is_system', 1)
                ->orLike('r.role_key', $customPrefix, 'after')
            ->groupEnd()
            ->orderBy('r.is_system', 'DESC')
            ->orderBy('r.role_name', 'ASC')
            ->get()
            ->getResultArray();

        $roles = array();
        foreach ($rows as $row) {
            $roleId = (int) ($row['id'] ?? 0);
            $row['id'] = $roleId;
            $row['is_system'] = (int) ($row['is_system'] ?? 0);
            $row['user_count'] = isset($userCounts[$roleId]) ? (int) $userCounts[$roleId] : 0;
            $row['permission_count'] = isset($permissionCounts[$roleId]) ? (int) $permissionCounts[$roleId] : 0;
            $roles[] = $row;
        }

        return $roles;
    }

    public function getPermissionsGrouped()
    {
        $rows = $this->getPermissionsFlat();
        $grouped = array();

        foreach ($rows as $row) {
            $module = (string) ($row['module_key'] ?? 'general');
            if (!isset($grouped[$module])) {
                $grouped[$module] = array(
                    'module_key' => $module,
                    'module_name' => $this->permissionModuleLabel($module),
                    'items' => array(),
                );
            }
            $grouped[$module]['items'][] = $row;
        }

        return array_values($grouped);
    }

    public function getPermissionsFlat()
    {
        $this->ensureLivePermissionCatalog();
        $this->retirePermissionsForHiddenModules();

        $rows = $this->db->table('hrms_permissions')
            ->select('id, permission_key, permission_name, module_key, description, status')
            ->where('status', 'active')
            ->orderBy('module_key', 'ASC')
            ->orderBy('permission_key', 'ASC')
            ->get()
            ->getResultArray();

        $items = array();
        foreach ($rows as $row) {
            $row['id'] = (int) ($row['id'] ?? 0);
            $items[] = $row;
        }

        return $items;
    }

    public function getRolePermissionMap($brandId)
    {
        $roles = $this->getRoles($brandId);
        $roleIds = array();
        foreach ($roles as $role) {
            $roleIds[] = (int) $role['id'];
        }

        if (empty($roleIds)) {
            return array();
        }

        $rows = $this->db->table('hrms_role_permissions rp')
            ->select('rp.role_id, p.permission_key')
            ->join('hrms_permissions p', 'p.id = rp.permission_id', 'inner')
            ->whereIn('rp.role_id', $roleIds)
            ->where('p.status', 'active')
            ->orderBy('p.permission_key', 'ASC')
            ->get()
            ->getResultArray();

        $map = array();
        foreach ($roleIds as $roleId) {
            $map[(string) $roleId] = array();
        }

        foreach ($rows as $row) {
            $roleId = (string) ((int) ($row['role_id'] ?? 0));
            if ($roleId === '0' || empty($row['permission_key'])) {
                continue;
            }
            if (!isset($map[$roleId])) {
                $map[$roleId] = array();
            }
            $map[$roleId][] = (string) $row['permission_key'];
        }

        foreach ($map as $key => $values) {
            $map[$key] = array_values(array_unique($values));
        }

        return $map;
    }

    public function getUsersWithRoles($brandId)
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        // Read-only: never repair/deactivate assignments while listing User Access.

        $currentOwnerFactorId = $this->resolveFactorCurrentOwnerUserId($brandId);

        // Effective primary: an HR or admin assignment outranks a leftover employee primary.
        $primaryJoin = 'ur.id = (
            SELECT urx.id
            FROM hrms_user_roles urx
            INNER JOIN hrms_roles rx ON rx.id = urx.role_id AND rx.status = \'active\'
            WHERE urx.user_id = u.id
              AND urx.brand_id = u.brand_id
              AND urx.status = \'active\'
              AND urx.is_primary = 1
            ORDER BY ' . HRMSBaseModel::effectivePrimaryRankSql('rx.role_key') . ',
                COALESCE(urx.updated_at, urx.created_at) DESC, urx.id DESC
            LIMIT 1
        )';

        $rows = $this->db->table('hrms_users u')
            ->select('u.id, u.brand_id, u.branch_id, u.department_id, u.designation_id, u.factor_user_id, u.employee_code, u.display_name, u.work_email, u.external_email, u.mobile, u.user_type, u.can_login, u.status, br.branch_name, d.department_name, de.designation_name, ur.role_id, r.role_key, r.role_name, ur.id AS user_role_assignment_id, ur.branch_id AS role_branch_id')
            ->join('hrms_user_roles ur', $primaryJoin, 'left', false)
            ->join('hrms_roles r', 'r.id = ur.role_id', 'left')
            ->join(\App\Services\HRMS\Authorization\FactorSchema::name() . '.branches br', 'br.id = u.branch_id', 'left')
            ->join('hrms_departments d', 'd.id = u.department_id', 'left')
            ->join('hrms_designations de', 'de.id = u.designation_id', 'left')
            ->where('u.brand_id', $brandId)
            ->whereIn('u.status', array('active', 'inactive', 'blocked'))
            ->orderBy('u.display_name', 'ASC')
            ->get()
            ->getResultArray();

        $users = array();
        $seen = array();
        foreach ($rows as $row) {
            $row['id'] = (int) ($row['id'] ?? 0);
            if ($row['id'] > 0 && isset($seen[$row['id']])) {
                continue;
            }
            if ($row['id'] > 0) {
                $seen[$row['id']] = true;
            }
            // Inactive historical Owner / system shadows stay in the DB for audit
            // but must not appear in the active Roles & Permissions user list.
            if (\App\Services\HRMS\Authorization\HrmsAccessDecision::isInactiveHistoricalSystemActor($row)) {
                continue;
            }
            $row['brand_id'] = \App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? '');
            $row['role_id'] = !empty($row['role_id']) ? (int) $row['role_id'] : 0;
            $row['can_login'] = (int) ($row['can_login'] ?? 0);
            $factorUid = (int) ($row['factor_user_id'] ?? 0);
            $row['factor_user_id'] = $factorUid;
            $row['is_factor_owner'] = ($currentOwnerFactorId > 0 && $factorUid === $currentOwnerFactorId) ? 1 : 0;
            // Cosmetic: never present a non-Factor-owner system shadow as "Owner".
            if (
                strtolower(trim((string) ($row['user_type'] ?? ''))) === 'system'
                && empty($row['is_factor_owner'])
                && strcasecmp(trim((string) ($row['display_name'] ?? '')), 'Owner') === 0
            ) {
                $row['display_name'] = 'System actor';
            }
            $users[] = $row;
        }

        return $users;
    }

    /**
     * Factor brands.current_owner_user_id is the only company Owner identity.
     * Returns 0 when Factor is unavailable — never invent an Owner from HRMS rows.
     */
    protected function resolveFactorCurrentOwnerUserId($brandId)
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if ($brandId === '') {
            return 0;
        }
        try {
            $row = $this->db->query(
                'SELECT current_owner_user_id FROM ' . \App\Services\HRMS\Authorization\FactorSchema::name() . '.brands
                 WHERE brand_id = ? AND status = \'active\' LIMIT 1',
                array($brandId)
            )->getRowArray();
            return (int) ($row['current_owner_user_id'] ?? 0);
        } catch (\Throwable $e) {
            log_message('warning', 'HRMS Factor current owner lookup unavailable: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * A person has one primary role. Older saves left a second active primary
     * when the branch id did not match, and the assignment list showed both.
     */
    /**
     * Explicit reconciliation helper — never call from page/list reads.
     * Returns users that still have ambiguous multi-primary conflicts after
     * deactivating non-canonical duplicates that share the same role_id.
     * Does not guess between different privileged roles (e.g. HR vs Manager).
     *
     * @return array{fixed:array<int,array>,ambiguous:array<int,array>}
     */
    public function reconcileDuplicatePrimaryRoles($brandId, $actorUserId = 0)
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $actorUserId = (int) $actorUserId;
        $fixed = array();
        $ambiguous = array();
        if ($brandId === '') {
            return array('fixed' => $fixed, 'ambiguous' => $ambiguous);
        }

        $rows = $this->db->table('hrms_user_roles ur')
            ->select('ur.id, ur.user_id, ur.role_id, ur.branch_id, ur.is_primary, ur.status, ur.created_at, ur.updated_at, r.role_key, r.role_name')
            ->join('hrms_roles r', 'r.id = ur.role_id', 'left')
            ->where('ur.brand_id', $brandId)
            ->where('ur.status', 'active')
            ->where('ur.is_primary', 1)
            ->orderBy('ur.user_id', 'ASC')
            ->orderBy('ur.id', 'ASC')
            ->get()
            ->getResultArray();

        $byUser = array();
        foreach ($rows as $row) {
            $userId = (int) ($row['user_id'] ?? 0);
            if ($userId <= 0) {
                continue;
            }
            if (!isset($byUser[$userId])) {
                $byUser[$userId] = array();
            }
            $byUser[$userId][] = $row;
        }

        $now = date('Y-m-d H:i:s');
        foreach ($byUser as $userId => $assignments) {
            if (count($assignments) <= 1) {
                continue;
            }
            $roleIds = array();
            foreach ($assignments as $assignment) {
                $roleIds[(int) ($assignment['role_id'] ?? 0)] = true;
            }
            if (count($roleIds) > 1) {
                $ambiguous[] = array(
                    'brand_id' => $brandId,
                    'user_id' => (int) $userId,
                    'assignments' => $assignments,
                    'reason' => 'Multiple distinct active primary roles; administrator confirmation required.',
                );
                continue;
            }

            // Same role duplicated across branches / NULL scopes — keep newest, deactivate rest.
            usort($assignments, function ($a, $b) {
                $ta = strtotime((string) (($a['updated_at'] ?? '') !== '' && ($a['updated_at'] ?? null) !== null ? $a['updated_at'] : ($a['created_at'] ?? '')));
                $tb = strtotime((string) (($b['updated_at'] ?? '') !== '' && ($b['updated_at'] ?? null) !== null ? $b['updated_at'] : ($b['created_at'] ?? '')));
                if ($ta === $tb) {
                    return ((int) ($b['id'] ?? 0)) <=> ((int) ($a['id'] ?? 0));
                }
                return $tb <=> $ta;
            });
            $keep = $assignments[0];
            $retireIds = array();
            for ($i = 1; $i < count($assignments); $i++) {
                $retireIds[] = (int) $assignments[$i]['id'];
            }
            if ($retireIds) {
                $this->db->table('hrms_user_roles')
                    ->whereIn('id', $retireIds)
                    ->update(array(
                        'is_primary' => 0,
                        'status' => 'inactive',
                        'updated_at' => $now,
                    ));
                $this->audit(
                    $brandId,
                    $actorUserId,
                    (int) $userId,
                    (int) ($keep['role_id'] ?? 0),
                    0,
                    'user.role.reconcile',
                    'user_role',
                    json_encode($assignments),
                    json_encode(array('kept_id' => (int) ($keep['id'] ?? 0), 'retired_ids' => $retireIds)),
                    'Deactivated duplicate same-role primary assignments.'
                );
                $fixed[] = array(
                    'brand_id' => $brandId,
                    'user_id' => (int) $userId,
                    'kept_id' => (int) ($keep['id'] ?? 0),
                    'retired_ids' => $retireIds,
                    'role_id' => (int) ($keep['role_id'] ?? 0),
                );
            }
        }

        return array('fixed' => $fixed, 'ambiguous' => $ambiguous);
    }

    public function getUserOverrideMap($brandId)
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);

        try {
            $rows = $this->db->table('hrms_user_permission_overrides upo')
                ->select('upo.user_id, upo.allowed, p.permission_key')
                ->join('hrms_permissions p', 'p.id = upo.permission_id', 'inner')
                ->where('upo.brand_id', $brandId)
                ->where('upo.factor_branch_id IS NULL', null, false)
                ->where('p.status', 'active')
                ->orderBy('upo.user_id', 'ASC')
                ->orderBy('p.permission_key', 'ASC')
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
            return array();
        }

        $map = array();
        foreach ($rows as $row) {
            $userId = (string) ((int) ($row['user_id'] ?? 0));
            if ($userId === '0' || empty($row['permission_key'])) {
                continue;
            }
            if (!isset($map[$userId])) {
                $map[$userId] = array();
            }
            $map[$userId][(string) $row['permission_key']] = ((int) ($row['allowed'] ?? 0) === 1) ? 'allow' : 'deny';
        }

        return $map;
    }

    public function getAuditLogs($brandId, $limit = 50)
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $limit = max(1, min(200, (int) $limit));

        try {
            $rows = $this->db->table('hrms_permission_audit_logs al')
                ->select('al.id, al.brand_id, al.actor_user_id, al.target_user_id, al.target_role_id, al.permission_id, al.entity_type, al.action_key, al.old_value, al.new_value, al.note, al.ip_address, al.created_at, actor.display_name AS actor_name, target.display_name AS target_user_name, r.role_name AS target_role_name, p.permission_key')
                ->join('hrms_users actor', 'actor.id = al.actor_user_id', 'left')
                ->join('hrms_users target', 'target.id = al.target_user_id', 'left')
                ->join('hrms_roles r', 'r.id = al.target_role_id', 'left')
                ->join('hrms_permissions p', 'p.id = al.permission_id', 'left')
                ->where('al.brand_id', $brandId)
                ->orderBy('al.created_at', 'DESC')
                ->limit($limit)
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
            return array();
        }

        return is_array($rows) ? $rows : array();
    }

    public function saveRole($brandId, $actorUserId, array $input)
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $actorUserId = (int) $actorUserId;
        $roleId = isset($input['id']) ? (int) $input['id'] : 0;
        $roleName = $this->cleanString(isset($input['role_name']) ? $input['role_name'] : '', 120);
        $description = $this->cleanString(isset($input['description']) ? $input['description'] : '', 500);
        $status = isset($input['status']) && (string) $input['status'] === 'inactive' ? 'inactive' : 'active';

        if ($roleName === '') {
            return array('success' => false, 'message' => 'Role name is required.');
        }

        if ($roleId > 0) {
            $role = $this->getRoleById($roleId);
            if (empty($role)) {
                return array('success' => false, 'message' => 'Role not found.');
            }

            if (!$this->roleBelongsToBrandScope($role, $brandId)) {
                return array('success' => false, 'message' => 'This role does not belong to your company scope.');
            }

            if ((int) ($role['is_system'] ?? 0) === 1) {
                return array('success' => false, 'message' => 'Shared system roles are read-only. Create a company role to customize access.');
            }
            $update = array(
                'description' => $description,
                'status' => $status,
                'updated_at' => date('Y-m-d H:i:s'),
            );

            if ((int) ($role['is_system'] ?? 0) !== 1) {
                $update['role_name'] = $roleName;
            }

            $this->db->table('hrms_roles')->where('id', $roleId)->update($update);
            $this->audit($brandId, $actorUserId, 0, $roleId, 0, 'role.update', 'role', json_encode($role), json_encode($update), 'Role updated.');
            $this->syncRoleToErp($brandId, $actorUserId, $roleId);

            return array('success' => true, 'message' => 'HRMS role updated. ERP module access levels are managed separately.');
        }

        $copyRoleId = (int) ($input['copy_role_id'] ?? 0);
        $copyPermissionIds = array();
        if ($copyRoleId > 0) {
            $source = $this->getRoleById($copyRoleId);
            if (empty($source) || !$this->roleBelongsToBrandScope($source, $brandId)) {
                return array('success' => false, 'message' => 'Source role is outside your company scope.');
            }
            // Use only the permission keys the API already checked against the actor.
            $copyPermissionIds = $this->permissionIdsByKeys((array) ($input['_authorized_copy_keys'] ?? array()));
        }
        $roleKey = $this->makeCustomRoleKey($brandId, $roleName);
        $insert = array(
            'role_key' => $roleKey,
            'role_name' => $roleName,
            'description' => $description,
            'is_system' => 0,
            'status' => $status,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => null,
        );

        $this->db->transStart();
        $this->db->table('hrms_roles')->insert($insert);
        $newId = (int) $this->db->insertID();
        if ($newId > 0) {
            foreach ($copyPermissionIds as $permissionId) {
                $this->db->table('hrms_role_permissions')->insert(array('role_id' => $newId, 'permission_id' => $permissionId, 'created_at' => date('Y-m-d H:i:s')));
            }
        }
        $this->db->transComplete();
        if ($newId <= 0 || !$this->db->transStatus()) {
            return array('success' => false, 'message' => 'Unable to create company role.');
        }
        $this->audit($brandId, $actorUserId, 0, $newId, 0, 'role.create', 'role', '', json_encode($insert), 'Role created.');
        $this->syncRoleToErp($brandId, $actorUserId, $newId);

        return array('success' => true, 'message' => 'HRMS role created. ERP module access levels are managed separately.', 'role_id' => $newId);
    }

    public function disableRole($brandId, $actorUserId, $roleId)
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $actorUserId = (int) $actorUserId;
        $roleId = (int) $roleId;

        $role = $this->getRoleById($roleId);
        if (empty($role)) {
            return array('success' => false, 'message' => 'Role not found.');
        }
        if ((int) ($role['is_system'] ?? 0) === 1) {
            return array('success' => false, 'message' => 'System roles cannot be disabled.');
        }
        if (!$this->roleBelongsToBrandScope($role, $brandId)) {
            return array('success' => false, 'message' => 'This role does not belong to your company scope.');
        }

        $assigned = $this->db->table('hrms_user_roles')
            ->where('brand_id', $brandId)
            ->where('role_id', $roleId)
            ->where('status', 'active')
            ->countAllResults();

        if ((int) $assigned > 0) {
            return array('success' => false, 'message' => 'Remove this role from users before disabling it.');
        }

        $this->db->table('hrms_roles')
            ->where('id', $roleId)
            ->update(array('status' => 'inactive', 'updated_at' => date('Y-m-d H:i:s')));

        $this->audit($brandId, $actorUserId, 0, $roleId, 0, 'role.disable', 'role', json_encode($role), 'inactive', 'Role disabled.');
        $this->syncRoleToErp($brandId, $actorUserId, $roleId);

        return array('success' => true, 'message' => 'HRMS role disabled. ERP module access levels are managed separately.');
    }

    public function saveRolePermissions($brandId, $actorUserId, $roleId, array $permissionKeys)
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $actorUserId = (int) $actorUserId;
        $roleId = (int) $roleId;

        $role = $this->getRoleById($roleId);
        if (empty($role)) {
            return array('success' => false, 'message' => 'Role not found.');
        }
        if (!$this->roleBelongsToBrandScope($role, $brandId)) {
            return array('success' => false, 'message' => 'This role does not belong to your company scope.');
        }

        if ((int) ($role['is_system'] ?? 0) === 1) {
            return array('success' => false, 'message' => 'Shared system permissions are read-only. Use a company-specific role.');
        }
        $permissionKeys = $this->normalizePermissionKeys($permissionKeys);
        $oldMap = $this->getRolePermissionMap($brandId);
        $oldValues = isset($oldMap[(string) $roleId]) ? $oldMap[(string) $roleId] : array();
        $permissionIds = $this->permissionIdsByKeys($permissionKeys);

        $this->db->transStart();
        $this->db->table('hrms_role_permissions')->where('role_id', $roleId)->delete();

        foreach ($permissionIds as $permissionId) {
            $this->db->table('hrms_role_permissions')->insert(array(
                'role_id' => $roleId,
                'permission_id' => (int) $permissionId,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        }

        $this->audit($brandId, $actorUserId, 0, $roleId, 0, 'role.permissions.update', 'role_permission', json_encode($oldValues), json_encode($permissionKeys), 'Role permissions updated.');
        $this->db->transComplete();

        if (!$this->db->transStatus()) {
            return array('success' => false, 'message' => 'Unable to save role permissions.');
        }

        $this->syncRolePermissionsToErp($brandId, $actorUserId, $roleId, $permissionKeys);

        return array('success' => true, 'message' => 'HRMS role permissions saved. This does not change ERP module authorization.');
    }

    public function assignUserRole($brandId, $actorUserId, $targetUserId, $roleId, $factorBranchId = '')
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $actorUserId = (int) $actorUserId;
        $targetUserId = (int) $targetUserId;
        $roleId = (int) $roleId;

        $user = $this->getUserById($brandId, $targetUserId);
        if (empty($user)) {
            return array('success' => false, 'message' => 'User not found in this company.');
        }

        $role = $this->getRoleById($roleId);
        if (empty($role) || !$this->roleBelongsToBrandScope($role, $brandId)) {
            return array('success' => false, 'message' => 'Role not found in your company scope.');
        }
        $plan = $this->resolveAdministeredFactorBranch($actorUserId, $brandId, $targetUserId, $factorBranchId);
        if (empty($plan['ok'])) {
            return array('success' => false, 'message' => (string) ($plan['message'] ?? 'This branch cannot be changed.'));
        }
        $locationId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($plan['location_id'] ?? '');
        $factorBranch = (string) $plan['branch_id'];
        if ($locationId === '') {
            return array('success' => false, 'message' => 'Authorized Factor branch context is missing.');
        }

        // HRMS-local roles cannot authorize an eFactor person to enter HRMS.
        // Prevent an apparent admin assignment when ERP has not granted that identity.
        $roleKey = (string) ($role['role_key'] ?? '');
        if (in_array($roleKey, array('admin','brand_admin','hrms_admin'), true)) {
            $erpUser = $this->resolveErpUserForHrmsUser($user);
            if (!$this->hrmsGrantCoversBranch($erpUser, $plan['company_id'], $factorBranch, true)) {
                return array('success' => false,
                    'message' => 'Admin entry must first be expressly granted by ERP HRMS Owner/Admin on this branch.');
            }
        }

        if (!$this->db->transBegin()) {
            return array('success' => false, 'message' => 'Unable to assign role.');
        }

        // Serialize concurrent saves for this user/brand.
        try {
            $this->db->query(
                'SELECT id FROM hrms_user_roles WHERE brand_id = ? AND user_id = ? FOR UPDATE',
                array($brandId, $targetUserId)
            );
        } catch (\Throwable $e) {
            // FOR UPDATE may be unavailable on some engines; continue with transaction.
        }

        $activePrimaries = $this->db->table('hrms_user_roles ur')
            ->select('ur.*, r.role_key, r.role_name')
            ->join('hrms_roles r', 'r.id = ur.role_id', 'left')
            ->where('ur.brand_id', $brandId)
            ->where('ur.user_id', $targetUserId)
            ->where('ur.status', 'active')
            ->where('ur.is_primary', 1)
            ->orderBy('ur.id', 'DESC')
            ->get()
            ->getResultArray();
        $old = !empty($activePrimaries[0]) ? $activePrimaries[0] : array();

        // Idempotent same-role save: already sole effective primary for this role.
        if (
            count($activePrimaries) === 1
            && (int) ($activePrimaries[0]['role_id'] ?? 0) === $roleId
        ) {
            $keepId = (int) ($activePrimaries[0]['id'] ?? 0);
            $currentBranch = \App\Services\HRMS\Authorization\FactorBranchId::normalize($activePrimaries[0]['branch_id'] ?? '');
            if ($keepId > 0 && $currentBranch !== $locationId) {
                $this->db->table('hrms_user_roles')
                    ->where('id', $keepId)
                    ->update(array(
                        'branch_id' => $locationId,
                        'updated_at' => date('Y-m-d H:i:s'),
                    ));
            }
            // Still deactivate any non-primary active leftovers so permissions cannot union.
            $this->db->table('hrms_user_roles')
                ->where('brand_id', $brandId)
                ->where('user_id', $targetUserId)
                ->where('status', 'active')
                ->where('id !=', $keepId)
                ->update(array(
                    'is_primary' => 0,
                    'status' => 'inactive',
                    'updated_at' => date('Y-m-d H:i:s'),
                ));

            $synced = $this->syncUserRoleToErp($brandId, $actorUserId, $targetUserId, $roleId, $factorBranch);
            if (empty($synced['ok'])) {
                $this->db->transRollback();
                return array('success' => false, 'message' => (string) ($synced['message'] ?? 'ERP role synchronization failed.'));
            }
            if (!$this->db->transCommit() || !$this->db->transStatus()) {
                return array('success' => false, 'message' => 'Unable to assign role.');
            }
            return array(
                'success' => true,
                'unchanged' => true,
                'message' => 'Primary role unchanged.',
                'role_id' => $roleId,
                'factor_branch_id' => $factorBranch,
            );
        }

        // One effective primary role per user per brand.
        // Prefer reusing an existing row for the selected role (any branch/status).
        $sameRole = $this->db->table('hrms_user_roles')
            ->select('id, branch_id, status, is_primary')
            ->where('brand_id', $brandId)
            ->where('user_id', $targetUserId)
            ->where('role_id', $roleId)
            ->orderBy('status', 'ASC') // active before inactive if enum order differs; also order by id
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();
        $keepId = 0;
        foreach ($sameRole as $candidate) {
            $candBranch = \App\Services\HRMS\Authorization\FactorBranchId::normalize($candidate['branch_id'] ?? '');
            if ($candBranch === $locationId) {
                $keepId = (int) ($candidate['id'] ?? 0);
                break;
            }
        }
        if ($keepId <= 0 && !empty($sameRole[0]['id'])) {
            $keepId = (int) $sameRole[0]['id'];
        }
        $now = date('Y-m-d H:i:s');

        $demote = $this->db->table('hrms_user_roles')
            ->where('brand_id', $brandId)
            ->where('user_id', $targetUserId)
            ->where('status', 'active');
        if ($keepId > 0) {
            $demote->where('id !=', $keepId);
        }
        $demote->update(array(
            'is_primary' => 0,
            'status' => 'inactive',
            'updated_at' => $now,
        ));

        if ($keepId > 0) {
            $this->db->table('hrms_user_roles')
                ->where('id', $keepId)
                ->update(array(
                    'branch_id' => $locationId,
                    'is_primary' => 1,
                    'status' => 'active',
                    'updated_at' => $now,
                ));
        } else {
            $this->db->table('hrms_user_roles')->insert(array(
                'brand_id' => $brandId,
                'branch_id' => $locationId,
                'user_id' => $targetUserId,
                'role_id' => $roleId,
                'is_primary' => 1,
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => null,
            ));
            $keepId = (int) $this->db->insertID();
        }

        $synced = $this->syncUserRoleToErp($brandId, $actorUserId, $targetUserId, $roleId, $factorBranch);
        if (empty($synced['ok'])) {
            $this->db->transRollback();
            return array('success' => false, 'message' => (string) ($synced['message'] ?? 'ERP role synchronization failed.'));
        }

        $this->audit($brandId, $actorUserId, $targetUserId, $roleId, 0, 'user.role.assign', 'user_role', json_encode($old), json_encode(array(
            'role' => $role,
            'assignment_id' => $keepId,
            'branch_id' => $locationId,
        )), 'User primary role assigned on ' . $factorBranch . '.');
        if (!$this->db->transCommit() || !$this->db->transStatus()) {
            return array('success' => false, 'message' => 'Unable to assign role.');
        }

        return array(
            'success' => true,
            'unchanged' => false,
            'message' => 'HRMS user role assigned. ERP module access level is unchanged.',
            'role_id' => $roleId,
            'assignment_id' => $keepId,
            'factor_branch_id' => $factorBranch,
        );
    }

    public function saveUserPermissionOverrides($brandId, $actorUserId, $targetUserId, array $overrides, $factorBranchId = '')
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $actorUserId = (int) $actorUserId;
        $targetUserId = (int) $targetUserId;

        $user = $this->getUserById($brandId, $targetUserId);
        if (empty($user)) {
            return array('success' => false, 'message' => 'User not found in this company.');
        }

        $plan = $this->resolveAdministeredFactorBranch($actorUserId, $brandId, $targetUserId, $factorBranchId);
        if (empty($plan['ok'])) {
            return array('success' => false, 'message' => (string) ($plan['message'] ?? 'This branch cannot be changed.'));
        }
        $factorBranch = (string) $plan['branch_id'];

        $permissions = $this->getPermissionsFlat();
        $idByKey = array();
        foreach ($permissions as $permission) {
            $idByKey[(string) $permission['permission_key']] = (int) $permission['id'];
        }

        foreach ($overrides as $permissionKey => $state) {
            $permissionKey = trim((string) $permissionKey);
            if ($permissionKey !== '' && !isset($idByKey[$permissionKey])) {
                return array('success' => false, 'message' => 'Unknown permission: ' . $permissionKey);
            }
        }

        $old = $this->getUserOverrideMap($brandId);
        $oldForUser = isset($old[(string) $targetUserId]) ? $old[(string) $targetUserId] : array();

        if (!$this->db->transBegin()) {
            return array('success' => false, 'message' => 'Unable to save user permission overrides.');
        }
        foreach ($overrides as $permissionKey => $state) {
            $permissionKey = trim((string) $permissionKey);
            $state = trim((string) $state);

            if ($permissionKey === '' || !isset($idByKey[$permissionKey])) {
                continue;
            }

            $permissionId = (int) $idByKey[$permissionKey];

            if ($state === 'inherit' || $state === '') {
                $this->db->table('hrms_user_permission_overrides')
                    ->where('brand_id', $brandId)
                    ->where('user_id', $targetUserId)
                    ->where('permission_id', $permissionId)
                    ->where('factor_branch_id', $factorBranch)
                    ->delete();
                continue;
            }

            $allowed = $state === 'allow' ? 1 : 0;
            $existing = $this->db->table('hrms_user_permission_overrides')
                ->where('brand_id', $brandId)
                ->where('user_id', $targetUserId)
                ->where('permission_id', $permissionId)
                ->where('factor_branch_id', $factorBranch)
                ->get()
                ->getRowArray();

            if ($existing) {
                $this->db->table('hrms_user_permission_overrides')
                    ->where('id', (int) $existing['id'])
                    ->where('factor_branch_id', $factorBranch)
                    ->update(array(
                        'allowed' => $allowed,
                        'updated_by_user_id' => $actorUserId,
                        'updated_at' => date('Y-m-d H:i:s'),
                    ));
            } else {
                $this->db->table('hrms_user_permission_overrides')->insert(array(
                    'brand_id' => $brandId,
                    'user_id' => $targetUserId,
                    'factor_branch_id' => $factorBranch,
                    'permission_id' => $permissionId,
                    'allowed' => $allowed,
                    'created_by_user_id' => $actorUserId,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => null,
                ));
            }
        }

        $synced = $this->syncUserPermissionOverridesToErp($brandId, $actorUserId, $targetUserId, $overrides, $factorBranch);
        if (empty($synced['ok'])) {
            $this->db->transRollback();
            return array('success' => false, 'message' => (string) ($synced['message'] ?? 'ERP permission synchronization failed.'));
        }

        $this->audit($brandId, $actorUserId, $targetUserId, 0, 0, 'user.permissions.override', 'user_permission_override', json_encode($oldForUser), json_encode($overrides), 'User permission overrides updated on ' . $factorBranch . '.');
        if (!$this->db->transCommit() || !$this->db->transStatus()) {
            return array('success' => false, 'message' => 'Unable to save user permission overrides.');
        }

        return array('success' => true, 'message' => 'HRMS permission overrides saved. ERP module authorization is unchanged.', 'factor_branch_id' => $factorBranch);
    }

    public function getRoleById($roleId)
    {
        $roleId = (int) $roleId;
        if ($roleId <= 0) {
            return array();
        }

        $row = $this->db->table('hrms_roles')
            ->where('id', $roleId)
            ->get()
            ->getRowArray();

        return is_array($row) ? $row : array();
    }

    public function getUserById($brandId, $userId)
    {
        $row = $this->db->table('hrms_users')
            ->where('brand_id', \App\Services\HRMS\FactorOrganizationKey::id($brandId))
            ->where('id', (int) $userId)
            ->get()
            ->getRowArray();

        return is_array($row) ? $row : array();
    }

    public function permissionIdsByKeys(array $permissionKeys)
    {
        $permissionKeys = $this->normalizePermissionKeys($permissionKeys);
        if (empty($permissionKeys)) {
            return array();
        }

        $rows = $this->db->table('hrms_permissions')
            ->select('id, permission_key')
            ->whereIn('permission_key', $permissionKeys)
            ->where('status', 'active')
            ->get()
            ->getResultArray();

        $ids = array();
        foreach ($rows as $row) {
            $ids[] = (int) $row['id'];
        }

        return array_values(array_unique($ids));
    }

    public function normalizePermissionKeys(array $permissionKeys)
    {
        $out = array();
        foreach ($permissionKeys as $key) {
            $key = trim((string) $key);
            if ($key === '') {
                continue;
            }
            if (!preg_match('/^[a-z0-9_\.\-]+$/', $key)) {
                continue;
            }
            $out[] = $key;
        }
        return array_values(array_unique($out));
    }

    public function audit($brandId, $actorUserId, $targetUserId, $targetRoleId, $permissionId, $actionKey, $entityType, $oldValue, $newValue, $note = '')
    {
        try {
            $request = service('request');
            $this->db->table('hrms_permission_audit_logs')->insert(array(
                'brand_id' => \App\Services\HRMS\FactorOrganizationKey::id($brandId),
                'actor_user_id' => $actorUserId > 0 ? (int) $actorUserId : null,
                'target_user_id' => $targetUserId > 0 ? (int) $targetUserId : null,
                'target_role_id' => $targetRoleId > 0 ? (int) $targetRoleId : null,
                'permission_id' => $permissionId > 0 ? (int) $permissionId : null,
                'entity_type' => $this->cleanString($entityType, 40),
                'action_key' => $this->cleanString($actionKey, 80),
                'old_value' => $oldValue !== null ? (string) $oldValue : null,
                'new_value' => $newValue !== null ? (string) $newValue : null,
                'note' => $this->cleanString($note, 255),
                'ip_address' => $request ? $this->cleanString($request->getIPAddress(), 80) : null,
                'user_agent' => $request ? $this->cleanString((string) $request->getUserAgent(), 255) : null,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) {
            log_message('warning', 'HRMS permission audit failed: ' . $e->getMessage());
        }
    }


    protected function erpReady(): bool
    {
        return $this->erpDb !== null;
    }

    /** Canonical Factor Brand ID. Numeric tenant ids are not an authorization identity. */
    protected function requireLinkedErpBrandId($hrmsBrandId): string
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($hrmsBrandId);
        if (!$this->erpReady() || $brandId === '') {
            return '';
        }
        $row = $this->db->query(
            "SELECT brand_id FROM " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".brands WHERE brand_id = ? AND status = 'active' LIMIT 1",
            array($brandId)
        )->getRowArray();
        return !empty($row['brand_id']) ? (string) $row['brand_id'] : '';
    }

    /** Resolve the canonical Factor id using a verified eFactor identity. */
    protected function resolveErpUserForHrmsUser(array $user): int
    {
        $factorId = (int) ($user['factor_user_id'] ?? 0);
        if ($factorId <= 0) {
            return 0;
        }
        $proof = (new \App\Services\HRMS\Authorization\ErpFactorIdentityVerifier())->verify($factorId);
        if (empty($proof['verified'])) {
            return 0;
        }
        return $factorId;
    }

    /** Only an ERP HRMS Owner/Admin on a verified Factor branch (or company-wide Owner/Admin) may write. */
    protected function actorMayWriteErpHrms(int $actorHrmsId, $hrmsBrandId): bool
    {
        $erpBrandId = $this->requireLinkedErpBrandId($hrmsBrandId);
        if (\App\Services\HRMS\FactorOrganizationKey::id($erpBrandId) === '' || $actorHrmsId <= 0) { return false; }
        $row = $this->getUserById($hrmsBrandId, $actorHrmsId);
        $erpActorId = $this->resolveErpUserForHrmsUser($row);
        if ($erpActorId <= 0) { return false; }
        $branchId = $this->verifiedMembershipBranch($erpActorId, $erpBrandId);
        if ($branchId !== '') {
            return $this->actorMayWriteErpHrmsBranch($actorHrmsId, $hrmsBrandId, $branchId);
        }
        // Company-wide Owner/Admin grants have NULL/empty branch_id and still authorize writes
        // once Factor company membership and module eligibility are verified.
        return $this->hasCompanyWideHrmsOwnerAdminGrant($erpActorId, $erpBrandId)
            && $this->factorHrmsEligible($erpActorId, $erpBrandId);
    }

    /** The actor's owner/admin grant must cover the Factor branch being changed. */
    protected function actorMayWriteErpHrmsBranch(int $actorHrmsId, $hrmsBrandId, string $branchId): bool
    {
        $erpBrandId = $this->requireLinkedErpBrandId($hrmsBrandId);
        if (\App\Services\HRMS\FactorOrganizationKey::id($erpBrandId) === '' || $actorHrmsId <= 0) { return false; }
        $row = $this->getUserById($hrmsBrandId, $actorHrmsId);
        $erpActorId = $this->resolveErpUserForHrmsUser($row);
        $branchId = $this->verifiedFactorBranch($erpActorId, $erpBrandId, $branchId);
        if ($erpActorId <= 0 || $branchId === '') { return false; }
        if (!$this->membershipIncludesBranch($erpActorId, $erpBrandId, $branchId)) { return false; }
        return $this->hrmsGrantCoversBranch($erpActorId, $erpBrandId, $branchId, true);
    }

    /** A Factor branch is usable only when Factor confirms it for this user and company. */
    protected function verifiedFactorBranch(int $factorUserId, $companyId, $branchId): string
    {
        $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($branchId);
        $companyId = \App\Services\HRMS\FactorOrganizationKey::id($companyId);
        if ($factorUserId <= 0 || $companyId === '' || $branchId === '') {
            return '';
        }
        try {
            $check = (new \App\Services\HRMS\Authorization\ErpOrganizationService())->branchBelongsToCompany($factorUserId, $companyId, $branchId);
        } catch (\Throwable $error) {
            return '';
        }
        return !empty($check['ok']) ? $branchId : '';
    }

    protected function verifiedMembershipBranch(int $erpUserId, $erpBrandId): string
    {
        $membership = $this->activeErpMembershipBranch($erpUserId, $erpBrandId);
        if (empty($membership)) {
            return '';
        }
        return $this->verifiedFactorBranch($erpUserId, $erpBrandId, $membership['branch_id'] ?? '');
    }

    protected function membershipIncludesBranch(int $erpUserId, $erpBrandId, string $branchId): bool
    {
        if ($erpUserId <= 0 || \App\Services\HRMS\FactorOrganizationKey::id($erpBrandId) === '' || $branchId === '') {
            return false;
        }
        if (!$this->factorHrmsEligible($erpUserId, $erpBrandId)) {
            return false;
        }
        return $this->hrmsGrantCoversBranch($erpUserId, $erpBrandId, $branchId, false);
    }

    /**
     * Exact branch grants stay branch-scoped.
     * Only verified company-wide Owner/Admin (NULL/empty branch_id) covers other Factor branches.
     * Company-wide viewer/operator/manager is never treated as unrestricted.
     */
    protected function hrmsGrantCoversBranch(int $erpUserId, $erpBrandId, string $branchId, bool $writer): bool
    {
        $erpBrandId = \App\Services\HRMS\FactorOrganizationKey::id($erpBrandId);
        $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($branchId);
        if ($erpUserId <= 0 || $erpBrandId === '' || $branchId === '') {
            return false;
        }

        $door = new \App\Services\HRMS\Authorization\FactorApiV1Client();
        if ($writer) {
            return $door->mayOnboardMembership($erpUserId, $erpBrandId, $branchId, 'hrms');
        }

        $decision = $door->allow($erpUserId, $erpBrandId, $branchId, 'hrms');
        return !empty($decision['allowed']);
    }

    protected function hasCompanyWideHrmsOwnerAdminGrant(int $erpUserId, $erpBrandId): bool
    {
        $erpBrandId = \App\Services\HRMS\FactorOrganizationKey::id($erpBrandId);
        if ($erpUserId <= 0 || $erpBrandId === '') {
            return false;
        }
        $factorAuth = new \App\Services\HRMS\Authorization\FactorApiV1Client();
        return $factorAuth->isBrandOwner($erpUserId, $erpBrandId)
            || $factorAuth->isControlCenterSuperAdmin($erpUserId);
    }

    protected function factorHrmsEligible(int $factorUserId, $brandId): bool
    {
        $modules = (new \App\Services\HRMS\Employees\FactorHrmsModuleEligibilityService())
            ->readModules($factorUserId, $brandId);
        return in_array('hrms', $modules, true);
    }

    /** Prefer a concrete Factor membership/HRMS branch; never invent one from hrms_users.branch_id. */
    protected function activeErpMembershipBranch(int $erpUserId, $erpBrandId): array
    {
        $erpBrandId = \App\Services\HRMS\FactorOrganizationKey::id($erpBrandId);
        if ($erpUserId <= 0 || $erpBrandId === '') {
            return array();
        }
        $listed = (new \App\Services\HRMS\Authorization\FactorApiV1Client())->listAssignedModules($erpUserId, $erpBrandId);
        if (empty($listed['ok']) || strtolower((string) ($listed['access_status'] ?? '')) !== 'active') {
            return array();
        }
        $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($listed['branch_id'] ?? '');
        if ($branchId !== '') {
            return array('branch_id' => $branchId);
        }
        $authorized = (new \App\Services\HRMS\Authorization\FactorApiV1Client())->listAuthorizedBranches($erpUserId, $erpBrandId);
        $branchList = isset($authorized['branches']) && is_array($authorized['branches']) ? $authorized['branches'] : array();
        if (!empty($authorized['ok']) && !empty($branchList[0])) {
            $first = \App\Services\HRMS\Authorization\FactorBranchId::normalize(
                is_array($branchList[0]) ? ($branchList[0]['branch_id'] ?? $branchList[0]['id'] ?? '') : $branchList[0]
            );
            if ($first !== '') {
                return array('branch_id' => $first);
            }
        }
        return array();
    }

    protected function syncRoleToErp($brandId, $actorUserId, $roleId): void
    {
        // Local HRMS roles remain authoritative for HRMS UI; Factor owns module assignment.
        return;
        if (!$this->erpReady() || !$this->actorMayWriteErpHrms((int) $actorUserId, \App\Services\HRMS\FactorOrganizationKey::id($brandId))) {
            return;
        }

        try {
            $role = $this->getRoleById((int) $roleId);
            if (empty($role)) {
                return;
            }

            $erpRoleKey = $this->toErpRoleKey((string) ($role['role_key'] ?? ''), \App\Services\HRMS\FactorOrganizationKey::id($brandId));
            if ($erpRoleKey === '') {
                return;
            }

            $status = ((string) ($role['status'] ?? 'active') === 'active') ? 'active' : 'inactive';
            $isSystem = (int) ($role['is_system'] ?? 0) === 1 ? 1 : 0;
            $mappedBrand = $this->requireLinkedErpBrandId(\App\Services\HRMS\FactorOrganizationKey::id($brandId));
            if (\App\Services\HRMS\FactorOrganizationKey::id($mappedBrand) === '') { return; }
            $erpBrandId = $isSystem === 1 ? null : $mappedBrand;
            $description = (string) ($role['description'] ?? '');
            $roleName = (string) ($role['role_name'] ?? $erpRoleKey);

            $existing = $this->findErpRole($erpRoleKey, \App\Services\HRMS\FactorOrganizationKey::id($brandId));
            if (!empty($existing['id'])) {
                // System-wide roles are managed by ERP, not overwritten from one tenant.
                if (empty($existing['brand_id'])) { return; }
                $this->erpDb->table('erp_roles')
                    ->where('id', (int) $existing['id'])
                    ->update(array(
                        'role_name' => $roleName,
                        'description' => $description,
                        'is_system' => $isSystem,
                        'status' => $status === 'active' ? 'active' : 'inactive',
                        'updated_by_user_id' => $this->actorExternalUserId((int) $actorUserId),
                        'updated_at' => date('Y-m-d H:i:s'),
                    ));
                return;
            }

            if ($isSystem === 1) { return; } // Shared ERP role templates are ERP owned.
            $this->erpDb->table('erp_roles')->insert(array(
                'brand_id' => $erpBrandId,
                'module_key' => 'hrms',
                'role_key' => $erpRoleKey,
                'role_name' => $roleName,
                'description' => $description,
                'is_system' => $isSystem,
                'status' => $status === 'active' ? 'active' : 'inactive',
                'created_by_user_id' => $this->actorExternalUserId((int) $actorUserId),
                'updated_by_user_id' => $this->actorExternalUserId((int) $actorUserId),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) {
            log_message('warning', 'ERP role mirror failed: ' . $e->getMessage());
        }
    }

    protected function syncRolePermissionsToErp($brandId, $actorUserId, $roleId, array $permissionKeys): void
    {
        // erp_role_permissions removed — local HRMS permission matrix only.
        return;
        if (!$this->erpReady() || !$this->actorMayWriteErpHrms((int) $actorUserId, \App\Services\HRMS\FactorOrganizationKey::id($brandId))) {
            return;
        }

        try {
            $role = $this->getRoleById((int) $roleId);
            if (empty($role)) {
                return;
            }

            $this->syncRoleToErp(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $actorUserId, (int) $roleId);
            $erpRole = $this->findErpRole($this->toErpRoleKey((string) ($role['role_key'] ?? ''), \App\Services\HRMS\FactorOrganizationKey::id($brandId)), \App\Services\HRMS\FactorOrganizationKey::id($brandId));
            if (empty($erpRole['id']) || empty($erpRole['brand_id'])) {
                // A tenant must never rewrite permissions on a shared ERP role template.
                return;
            }

            $erpRoleId = (int) $erpRole['id'];
            $this->erpDb->table('erp_role_permissions')->where('role_id', $erpRoleId)->delete();

            foreach ($permissionKeys as $permissionKey) {
                $permissionId = $this->ensureErpPermission((string) $permissionKey);
                if ($permissionId <= 0) {
                    continue;
                }

                try {
                    $this->erpDb->table('erp_role_permissions')->insert(array(
                        'role_id' => $erpRoleId,
                        'permission_id' => $permissionId,
                        'created_at' => date('Y-m-d H:i:s'),
                    ));
                } catch (\Throwable $ignore) {
                    // Unique duplicate is safe.
                }
            }
        } catch (\Throwable $e) {
            log_message('warning', 'ERP role permission mirror failed: ' . $e->getMessage());
        }
    }

    /**
     * The Factor branch an actor may administer for this employee.
     * A branch without an HRMS work location is not replaced with another location.
     *
     * @param mixed $requestedBranch
     * @return array{ok:bool,message:string,branch_id:string,location_id:string,company_id:string}
     */
    protected function resolveAdministeredFactorBranch(int $actorHrmsId, $brandId, int $targetUserId, $requestedBranch): array
    {
        $fail = function (string $message): array {
            return array('ok' => false, 'message' => $message, 'branch_id' => '', 'location_id' => '', 'company_id' => '');
        };
        if (!$this->erpReady()) {
            return $fail('ERP authorization is unavailable.');
        }
        $user = $this->getUserById($brandId, $targetUserId);
        if (empty($user)) {
            return $fail('User not found in this company.');
        }
        $companyId = $this->requireLinkedErpBrandId($brandId);
        $erpUserId = $this->resolveErpUserForHrmsUser($user);
        if (\App\Services\HRMS\FactorOrganizationKey::id($companyId) === '' || $erpUserId <= 0) {
            return $fail('This employee has no verified Factor identity for the company.');
        }
        $memberships = $this->activeFactorMembershipBranches($erpUserId, $companyId);
        $requestedRaw = trim((string) $requestedBranch);
        $requested = \App\Services\HRMS\Authorization\FactorBranchId::normalize($requestedBranch);
        if ($requestedRaw !== '' && $requested === '') {
            return $fail('The branch id is not a Factor branch.');
        }
        $employmentBranch = $this->hrmsLocationForFactorBranch($brandId, (string) ($user['branch_id'] ?? ''));
        if ($requested !== '' && !in_array($requested, $memberships, true) && $requested !== $employmentBranch) {
            return $fail('The employee is not a member of that Factor branch.');
        }

        // Local role assignment follows the employee's HRMS work location.
        // A Factor module grant is not required for that local role. Admin roles
        // still require an express grant in assignUserRole().
        if ($requested !== '') {
            $branchId = $requested;
        } elseif ($employmentBranch !== '') {
            $branchId = $employmentBranch;
        } elseif (count($memberships) === 1) {
            $branchId = $memberships[0];
        } elseif (count($memberships) === 0) {
            return $fail('No authorized Factor branch is available for this employee.');
        } else {
            return $fail('Choose one Factor branch. This employee belongs to more than one branch you can administer.');
        }

        if (!$this->actorMayWriteErpHrmsBranch($actorHrmsId, $brandId, $branchId)) {
            return $fail('You cannot change access on this branch.');
        }
        $locationId = $this->hrmsLocationForFactorBranch($brandId, $branchId);
        if ($locationId === '') {
            return $fail('This Factor branch has no HRMS work location.');
        }

        return array(
            'ok' => true,
            'message' => '',
            'branch_id' => $branchId,
            'location_id' => $locationId,
            'company_id' => $companyId,
        );
    }

    protected function activeFactorMembershipBranches(int $erpUserId, $companyId): array
    {
        $companyId = \App\Services\HRMS\FactorOrganizationKey::id($companyId);
        if ($erpUserId <= 0 || $companyId === '') {
            return array();
        }
        $branches = array();
        $authorized = (new \App\Services\HRMS\Authorization\FactorApiV1Client())->listAuthorizedBranches($erpUserId, $companyId);
        $branchList = (!empty($authorized['ok']) && isset($authorized['branches']) && is_array($authorized['branches']))
            ? $authorized['branches'] : array();
        foreach ($branchList as $row) {
            $raw = is_array($row) ? ($row['branch_id'] ?? $row['id'] ?? '') : $row;
            $branchId = $this->verifiedFactorBranch($erpUserId, $companyId, $raw);
            if ($branchId !== '') {
                $branches[$branchId] = $branchId;
            }
        }

        // Brand owners: enumerate verified Factor company branches.
        if ($this->hasCompanyWideHrmsOwnerAdminGrant($erpUserId, $companyId)
            && $this->factorHrmsEligible($erpUserId, $companyId)) {
            try {
                $companyBranches = $this->db->table(\App\Services\HRMS\Authorization\FactorSchema::name() . '.branches')
                    ->select('id')
                    ->where('brand_id', $companyId)
                    ->where('status', 'active')
                    ->get()
                    ->getResultArray();
            } catch (\Throwable $e) {
                $companyBranches = array();
            }
            foreach ($companyBranches as $row) {
                $branchId = $this->verifiedFactorBranch($erpUserId, $companyId, $row['id'] ?? '');
                if ($branchId !== '') {
                    $branches[$branchId] = $branchId;
                }
            }
        }

        return array_values($branches);
    }

    /**
     * Factor branch ids are canonical strings on ' . \App\Services\HRMS\Authorization\FactorSchema::name() . '.branches.id.
     * There is no separate numeric HRMS work-location id for Factor branches.
     */
    protected function hrmsLocationForFactorBranch($brandId, string $factorBranchId): string
    {
        $factorBranchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($factorBranchId);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $factorBranchId === '') {
            return '';
        }
        $row = $this->db->table(\App\Services\HRMS\Authorization\FactorSchema::name() . '.branches')
            ->select('id')
            ->where('brand_id', $brandId)
            ->where('id', $factorBranchId)
            ->where('status', 'active')
            ->get()
            ->getRowArray();
        return \App\Services\HRMS\Authorization\FactorBranchId::normalize($row['id'] ?? '');
    }

    protected function syncUserRoleToErp($brandId, $actorUserId, $targetUserId, $roleId, $factorBranchId = ''): array
    {
        // erp_roles / erp_user_roles removed. Local HRMS role assignment remains; ERP uses module access_level.
        return array(
            'ok' => true,
            'message' => 'Local HRMS role saved.',
        );
        $fail = function (string $message): array {
            return array('ok' => false, 'message' => $message);
        };
        if (!$this->erpReady()) {
            return $fail('ERP authorization is unavailable.');
        }

        try {
            $plan = $this->resolveAdministeredFactorBranch((int) $actorUserId, \App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $targetUserId, $factorBranchId);
            if (empty($plan['ok'])) {
                return $fail((string) $plan['message']);
            }
            $branchId = (string) $plan['branch_id'];
            $user = $this->getUserById(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $targetUserId);
            $role = $this->getRoleById((int) $roleId);
            if (empty($user) || empty($role)) {
                return $fail('User or role was not found.');
            }
            $erpBrandId = \App\Services\HRMS\FactorOrganizationKey::id($plan['company_id']);
            $externalUserId = $this->resolveErpUserForHrmsUser($user);
            if ($externalUserId <= 0) {
                return $fail('This employee has no verified Factor identity.');
            }
            $erpRole = $this->findErpRole($this->toErpRoleKey((string) ($role['role_key'] ?? ''), \App\Services\HRMS\FactorOrganizationKey::id($brandId)), \App\Services\HRMS\FactorOrganizationKey::id($brandId));
            if (empty($erpRole['id'])) {
                $this->syncRoleToErp(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $actorUserId, (int) $roleId);
                $erpRole = $this->findErpRole($this->toErpRoleKey((string) ($role['role_key'] ?? ''), \App\Services\HRMS\FactorOrganizationKey::id($brandId)), \App\Services\HRMS\FactorOrganizationKey::id($brandId));
            }
            if (empty($erpRole['id'])) {
                return $fail('ERP role synchronization failed.');
            }
            $erpRoleKey = (string) ($erpRole['role_key'] ?? $this->toErpRoleKey((string) ($role['role_key'] ?? ''), \App\Services\HRMS\FactorOrganizationKey::id($brandId)));
            if ($erpRoleKey === 'hrms_admin' && !$this->hrmsGrantCoversBranch($externalUserId, $erpBrandId, $branchId, true)) {
                return $fail('Admin entry must first be expressly granted on this branch.');
            }

            if (!$this->erpDb->transBegin()) {
                return $fail('ERP role synchronization failed.');
            }
            $this->erpDb->table('erp_user_roles')
                ->where('user_id', $externalUserId)
                ->where('brand_id', $erpBrandId)
                ->where('branch_id', $branchId)
                ->where('module_key', 'hrms')
                ->update(array('is_primary' => 0, 'updated_at' => date('Y-m-d H:i:s')));

            $existing = $this->erpDb->table('erp_user_roles')
                ->where('user_id', $externalUserId)
                ->where('brand_id', $erpBrandId)
                ->where('branch_id', $branchId)
                ->where('module_key', 'hrms')
                ->where('role_id', (int) $erpRole['id'])
                ->get()
                ->getRowArray();

            if ($existing) {
                $this->erpDb->table('erp_user_roles')->where('id', (int) $existing['id'])->update(array(
                    'is_primary' => 1,
                    'status' => 'active',
                    'assigned_by_user_id' => $this->actorExternalUserId((int) $actorUserId),
                    'assigned_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ));
            } else {
                $this->erpDb->table('erp_user_roles')->insert(array(
                    'user_id' => $externalUserId,
                    'brand_id' => $erpBrandId,
                    'branch_id' => $branchId,
                    'module_key' => 'hrms',
                    'role_id' => (int) $erpRole['id'],
                    'is_primary' => 1,
                    'status' => 'active',
                    'assigned_by_user_id' => $this->actorExternalUserId((int) $actorUserId),
                    'assigned_at' => date('Y-m-d H:i:s'),
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ));
            }
            if (!$this->erpDb->transStatus() || !$this->erpDb->transCommit()) {
                $this->erpDb->transRollback();
                return $fail('ERP role synchronization failed.');
            }
            return array('ok' => true, 'message' => 'ERP role synchronized.', 'branch_id' => $branchId);
        } catch (\Throwable $e) {
            if ($this->erpDb) {
                $this->erpDb->transRollback();
            }
            log_message('warning', 'ERP user role mirror failed: ' . $e->getMessage());
            return $fail('ERP role synchronization failed.');
        }
    }

    protected function syncUserPermissionOverridesToErp($brandId, $actorUserId, $targetUserId, array $overrides, $factorBranchId = ''): array
    {
        // erp_user_permission_overrides removed — local HRMS overrides only.
        return array('ok' => true, 'message' => 'Local permission overrides saved. ERP override table was removed.');

        $fail = function (string $message): array {
            return array('ok' => false, 'message' => $message);
        };
        if (!$this->erpReady()) {
            return $fail('ERP authorization is unavailable.');
        }

        try {
            $plan = $this->resolveAdministeredFactorBranch((int) $actorUserId, \App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $targetUserId, $factorBranchId);
            if (empty($plan['ok'])) {
                return $fail((string) $plan['message']);
            }
            $branchId = (string) $plan['branch_id'];
            $user = $this->getUserById(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $targetUserId);
            if (empty($user)) {
                return $fail('User not found in this company.');
            }
            $erpBrandId = \App\Services\HRMS\FactorOrganizationKey::id($plan['company_id']);
            $externalUserId = $this->resolveErpUserForHrmsUser($user);
            if ($externalUserId <= 0) {
                return $fail('This employee has no verified Factor identity.');
            }

            if (!$this->erpDb->transBegin()) {
                return $fail('ERP permission synchronization failed.');
            }
            foreach ($overrides as $permissionKey => $state) {
                $permissionKey = trim((string) $permissionKey);
                $state = trim((string) $state);
                if ($permissionKey === '') {
                    continue;
                }

                $permissionId = $this->ensureErpPermission($permissionKey);
                if ($permissionId <= 0) {
                    $this->erpDb->transRollback();
                    return $fail('ERP permission synchronization failed.');
                }

                if ($state === 'inherit' || $state === '') {
                    $this->erpDb->table('erp_user_permission_overrides')
                        ->where('user_id', $externalUserId)
                        ->where('brand_id', $erpBrandId)
                        ->where('branch_id', $branchId)
                        ->where('permission_id', $permissionId)
                        ->delete();
                    continue;
                }

                $allowed = $state === 'allow' ? 1 : 0;
                $existing = $this->erpDb->table('erp_user_permission_overrides')
                    ->where('user_id', $externalUserId)
                    ->where('brand_id', $erpBrandId)
                    ->where('branch_id', $branchId)
                    ->where('permission_id', $permissionId)
                    ->get()
                    ->getRowArray();

                if ($existing) {
                    $this->erpDb->table('erp_user_permission_overrides')->where('id', (int) $existing['id'])->where('branch_id', $branchId)->update(array(
                        'allowed' => $allowed,
                        'reason' => 'Mirrored from HRMS user permission override.',
                        'updated_at' => date('Y-m-d H:i:s'),
                    ));
                } else {
                    $this->erpDb->table('erp_user_permission_overrides')->insert(array(
                        'user_id' => $externalUserId,
                        'brand_id' => $erpBrandId,
                        'branch_id' => $branchId,
                        'permission_id' => $permissionId,
                        'allowed' => $allowed,
                        'reason' => 'Mirrored from HRMS user permission override.',
                        'created_by_user_id' => $this->actorExternalUserId((int) $actorUserId),
                        'created_at' => date('Y-m-d H:i:s'),
                    ));
                }
            }
            if (!$this->erpDb->transStatus() || !$this->erpDb->transCommit()) {
                $this->erpDb->transRollback();
                return $fail('ERP permission synchronization failed.');
            }
            return array('ok' => true, 'message' => 'ERP permission overrides synchronized.', 'branch_id' => $branchId);
        } catch (\Throwable $e) {
            if ($this->erpDb) {
                $this->erpDb->transRollback();
            }
            log_message('warning', 'ERP user permission override mirror failed: ' . $e->getMessage());
            return $fail('ERP permission synchronization failed.');
        }
    }

    protected function findErpRole($erpRoleKey, $brandId): array
    {
        if (!$this->erpReady() || trim((string) $erpRoleKey) === '') {
            return array();
        }

        try {
            $erpBrandId = $this->requireLinkedErpBrandId(\App\Services\HRMS\FactorOrganizationKey::id($brandId));
            if (\App\Services\HRMS\FactorOrganizationKey::id($erpBrandId) === '') { return array(); }
            $row = $this->erpDb->table('erp_roles')
                ->where('module_key', 'hrms')
                ->where('role_key', (string) $erpRoleKey)
                ->groupStart()
                    ->where('brand_id', $erpBrandId)
                    ->orWhere('brand_id', null)
                ->groupEnd()
                ->orderBy('brand_id IS NULL', 'ASC', false)
                ->limit(1)
                ->get()
                ->getRowArray();

            return is_array($row) ? $row : array();
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function ensureErpPermission($legacyPermissionKey): int
    {
        if (!$this->erpReady()) {
            return 0;
        }

        $legacyPermissionKey = trim((string) $legacyPermissionKey);
        if ($legacyPermissionKey === '') {
            return 0;
        }

        $erpPermissionKey = $this->toErpPermissionKey($legacyPermissionKey);

        try {
            $existing = $this->erpDb->table('erp_permissions')
                ->select('id')
                ->where('permission_key', $erpPermissionKey)
                ->get()
                ->getRowArray();

            if (!empty($existing['id'])) {
                return (int) $existing['id'];
            }

            $permissionName = $this->humanize($legacyPermissionKey);
            $moduleKey = 'hrms';
            $description = 'Mirrored HRMS permission: ' . $legacyPermissionKey;

            $this->erpDb->table('erp_permissions')->insert(array(
                'module_key' => $moduleKey,
                'permission_key' => $erpPermissionKey,
                'permission_name' => $permissionName,
                'description' => $description,
                'status' => 'active',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ));

            return (int) $this->erpDb->insertID();
        } catch (\Throwable $e) {
            log_message('warning', 'ERP permission ensure failed: ' . $e->getMessage());
            return 0;
        }
    }

    protected function toErpPermissionKey($legacyPermissionKey): string
    {
        $legacyPermissionKey = trim((string) $legacyPermissionKey);
        if ($legacyPermissionKey === '') {
            return '';
        }
        if ($legacyPermissionKey === '*') {
            return 'hrms.access';
        }
        if (strpos($legacyPermissionKey, 'hrms.') === 0) {
            return $legacyPermissionKey;
        }
        return 'hrms.' . $legacyPermissionKey;
    }

    protected function toErpRoleKey($roleKey, $brandId): string
    {
        $roleKey = trim((string) $roleKey);
        if ($roleKey === '') {
            return '';
        }

        $map = array(
            'admin' => 'hrms_admin',
            'hr' => 'hrms_hr',
            'manager' => 'hrms_manager',
            'payroll' => 'hrms_payroll',
            'employee' => 'hrms_employee',
            'viewer' => 'hrms_viewer',
        );

        if (isset($map[$roleKey])) {
            return $map[$roleKey];
        }

        if (strpos($roleKey, 'hrms_') === 0) {
            return $roleKey;
        }

        return 'hrms_custom_' . $roleKey;
    }

    protected function actorExternalUserId($hrmsUserId): ?int
    {
        if ((int) $hrmsUserId <= 0 || !$this->erpReady()) { return null; }
        try {
            $row = $this->db->table('hrms_users')->select('factor_user_id')
                ->where('id', (int) $hrmsUserId)->get()->getRowArray();
            $id = $this->resolveErpUserForHrmsUser((array) $row);
            return $id > 0 ? $id : null;
        } catch (\Throwable $e) { return null; }
    }

    protected function getRoleUserCounts($brandId)
    {
        try {
            $rows = $this->db->table('hrms_user_roles')
                ->select('role_id, COUNT(*) AS total')
                ->where('brand_id', \App\Services\HRMS\FactorOrganizationKey::id($brandId))
                ->where('status', 'active')
                ->groupBy('role_id')
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
            log_message('warning', 'HRMS role user count failed: ' . $e->getMessage());
            return array();
        }

        $map = array();
        foreach ($rows as $row) {
            $map[(int) $row['role_id']] = (int) $row['total'];
        }
        return $map;
    }

    protected function getRolePermissionCounts()
    {
        try {
            $rows = $this->db->table('hrms_role_permissions')
                ->select('role_id, COUNT(*) AS total')
                ->groupBy('role_id')
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
            log_message('warning', 'HRMS role permission count failed: ' . $e->getMessage());
            return array();
        }

        $map = array();
        foreach ($rows as $row) {
            $map[(int) $row['role_id']] = (int) $row['total'];
        }
        return $map;
    }

    /**
     * Hide permission groups for screens that are not in the live HRMS shell.
     * Talent access is copied onto recruitment.view / recruitment.manage first,
     * because those talent keys are what currently open Recruitment.
     */
    protected function retirePermissionsForHiddenModules()
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        try {
            $this->copyTalentGrantsOntoRecruitment();

            $this->db->table('hrms_permissions')
                ->groupStart()
                    ->whereIn('module_key', array('work_hive', 'appraisals', 'talent', 'branches'))
                    ->orLike('permission_key', 'work_hive.', 'after')
                    ->orLike('permission_key', 'appraisals.', 'after')
                    ->orLike('permission_key', 'appreciation.', 'after')
                    ->orLike('permission_key', 'talent.', 'after')
                    ->orLike('permission_key', 'performance_rules.', 'after')
                    ->orWhere('permission_key', 'recruitment.talent_pool.view')
                    ->orWhere('permission_key', 'recruitment.talent_pool.manage')
                    ->orWhere('permission_key', 'messages.requests.manage')
                ->groupEnd()
                ->where('status', 'active')
                ->update(array('status' => 'inactive'));
        } catch (\Throwable $e) {
            log_message('warning', 'HRMS hidden permission retirement failed: ' . $e->getMessage());
        }
    }

    protected function copyTalentGrantsOntoRecruitment()
    {
        $this->ensurePermissionRow(
            'recruitment.view',
            'View Recruitment',
            'recruitment',
            'Can open the recruitment workspaces.'
        );
        $this->ensurePermissionRow(
            'recruitment.manage',
            'Manage Recruitment',
            'recruitment',
            'Can create and update recruitment records.'
        );

        $this->copyRoleGrants(array(
            'talent.view',
            'talent.jobs.view',
            'talent.candidates.view',
            'talent.interviews.view',
            'talent.offers.view',
            'talent.onboarding.view',
            'talent.hiring_requests.view',
            'talent.public_forms.view',
        ), 'recruitment.view');

        $this->copyRoleGrants(array(
            'talent.jobs.manage',
            'talent.candidates.manage',
            'talent.interviews.manage',
            'talent.offers.manage',
            'talent.offers.approve',
            'talent.onboarding.manage',
            'talent.hiring_requests.manage',
            'talent.hiring_requests.approve',
            'talent.public_forms.manage',
            'talent.employee_sync.manage',
        ), 'recruitment.manage');
    }

    protected function ensurePermissionRow($permissionKey, $permissionName, $moduleKey, $description)
    {
        $permissionKey = trim((string) $permissionKey);
        if ($permissionKey === '') {
            return;
        }

        $existing = $this->db->table('hrms_permissions')
            ->select('id, status')
            ->where('permission_key', $permissionKey)
            ->get()
            ->getRowArray();

        if (!empty($existing['id'])) {
            if ((string) ($existing['status'] ?? '') !== 'active') {
                $this->db->table('hrms_permissions')
                    ->where('id', (int) $existing['id'])
                    ->update(array('status' => 'active'));
            }
            return;
        }

        $this->db->table('hrms_permissions')->insert(array(
            'permission_key' => $permissionKey,
            'permission_name' => (string) $permissionName,
            'module_key' => (string) $moduleKey,
            'description' => (string) $description,
            'status' => 'active',
            'created_at' => date('Y-m-d H:i:s'),
        ));
    }

    protected function copyRoleGrants(array $sourceKeys, $targetKey)
    {
        $sourceKeys = array_values(array_filter($sourceKeys));
        if (empty($sourceKeys)) {
            return;
        }

        $target = $this->db->table('hrms_permissions')
            ->select('id')
            ->where('permission_key', (string) $targetKey)
            ->where('status', 'active')
            ->get()
            ->getRowArray();
        $targetId = (int) ($target['id'] ?? 0);
        if ($targetId <= 0) {
            return;
        }

        $sourceRows = $this->db->table('hrms_permissions')
            ->select('id')
            ->whereIn('permission_key', $sourceKeys)
            ->get()
            ->getResultArray();
        $sourceIds = array();
        foreach ($sourceRows as $row) {
            $sourceId = (int) ($row['id'] ?? 0);
            if ($sourceId > 0) {
                $sourceIds[] = $sourceId;
            }
        }
        if (empty($sourceIds)) {
            return;
        }

        $grants = $this->db->table('hrms_role_permissions')
            ->select('role_id')
            ->whereIn('permission_id', $sourceIds)
            ->groupBy('role_id')
            ->get()
            ->getResultArray();

        foreach ($grants as $grant) {
            $roleId = (int) ($grant['role_id'] ?? 0);
            if ($roleId <= 0) {
                continue;
            }

            $exists = $this->db->table('hrms_role_permissions')
                ->where('role_id', $roleId)
                ->where('permission_id', $targetId)
                ->countAllResults();
            if ((int) $exists > 0) {
                continue;
            }

            $this->db->table('hrms_role_permissions')->insert(array(
                'role_id' => $roleId,
                'permission_id' => $targetId,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        }
    }

    /**
     * Keep newly-added WorkHive permissions visible in Roles & Permissions.
     *
     * The permissions module reads from hrms_permissions, so a new sidebar/page
     * will not appear in the matrix until its permission keys exist there.
     * This lightweight catalog seeder only creates missing permission rows.
     * It also grants new WorkHive permissions to the system Admin role so the
     * admin does not lose access after deployment. Other roles can be assigned
     * manually from the matrix.
     */
    protected function ensureWorkHivePermissionCatalog()
    {
        // WorkHive is not in the live shell. Do not recreate or grant these keys.
        return;
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        $catalog = $this->workHivePermissionCatalog();
        if (empty($catalog)) {
            return;
        }

        try {
            foreach ($catalog as $row) {
                $key = (string) ($row['permission_key'] ?? '');
                if ($key === '') {
                    continue;
                }

                $existing = $this->db->table('hrms_permissions')
                    ->select('id, status')
                    ->where('permission_key', $key)
                    ->get()
                    ->getRowArray();

                if (!empty($existing['id'])) {
                    if ((string) ($existing['status'] ?? '') !== 'active') {
                        $this->db->table('hrms_permissions')
                            ->where('id', (int) $existing['id'])
                            ->update(array('status' => 'active'));
                    }
                    continue;
                }

                $this->db->table('hrms_permissions')->insert(array(
                    'permission_key' => $key,
                    'permission_name' => (string) ($row['permission_name'] ?? $this->humanize($key)),
                    'module_key' => (string) ($row['module_key'] ?? 'work_hive'),
                    'description' => (string) ($row['description'] ?? ''),
                    'status' => 'active',
                    'created_at' => date('Y-m-d H:i:s'),
                ));
            }

            $this->grantWorkHiveCatalogToAdminRole();
        } catch (\Throwable $e) {
            log_message('warning', 'HRMS WorkHive permission catalog ensure failed: ' . $e->getMessage());
        }
    }

    /**
     * Ensure Appraisals permissions exist before the Roles page/data endpoints build
     * the permission matrix. getPagePayload() and getPermissionsFlat() call this
     * method, so it must exist even when the database was seeded before Appraisals
     * was added.
     */
    protected function ensureAppraisalsPermissionCatalog()
    {
        // The live appraisals screen is Performance. Do not recreate the old appraisal keys.
        return;
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        $catalog = $this->appraisalsPermissionCatalog();
        if (empty($catalog)) {
            return;
        }

        try {
            foreach ($catalog as $row) {
                $key = (string) ($row['permission_key'] ?? '');
                if ($key === '') {
                    continue;
                }

                $existing = $this->db->table('hrms_permissions')
                    ->select('id, status')
                    ->where('permission_key', $key)
                    ->get()
                    ->getRowArray();

                if (!empty($existing['id'])) {
                    if ((string) ($existing['status'] ?? '') !== 'active') {
                        $this->db->table('hrms_permissions')
                            ->where('id', (int) $existing['id'])
                            ->update(array('status' => 'active'));
                    }
                    continue;
                }

                $this->db->table('hrms_permissions')->insert(array(
                    'permission_key' => $key,
                    'permission_name' => (string) ($row['permission_name'] ?? $this->humanize($key)),
                    'module_key' => (string) ($row['module_key'] ?? 'appraisals'),
                    'description' => (string) ($row['description'] ?? ''),
                    'status' => 'active',
                    'created_at' => date('Y-m-d H:i:s'),
                ));
            }

            $this->grantAppraisalsCatalogToAdminRole();
        } catch (\Throwable $e) {
            log_message('warning', 'HRMS Appraisals permission catalog ensure failed: ' . $e->getMessage());
        }
    }

    protected function appraisalsPermissionCatalog()
    {
        return array(
            array('permission_key' => 'appraisals.view', 'permission_name' => 'View Appraisals', 'module_key' => 'appraisals', 'description' => 'Can open legacy appraisal pages.'),
            array('permission_key' => 'appraisals.manage', 'permission_name' => 'Manage Appraisals', 'module_key' => 'appraisals', 'description' => 'Can manage appraisal workflow records.'),
            array('permission_key' => 'appraisals.overview.view', 'permission_name' => 'View Appraisal Overview', 'module_key' => 'appraisals', 'description' => 'Can view the appraisal overview page.'),
            array('permission_key' => 'appraisals.self_review.view', 'permission_name' => 'View Self Review', 'module_key' => 'appraisals', 'description' => 'Can access own self-review workspace.'),
            array('permission_key' => 'appraisals.team_reviews.view', 'permission_name' => 'View Team Reviews', 'module_key' => 'appraisals', 'description' => 'Can view team review workspace.'),
            array('permission_key' => 'appraisals.team_reviews.manage', 'permission_name' => 'Manage Team Reviews', 'module_key' => 'appraisals', 'description' => 'Can save and submit manager reviews.'),
            array('permission_key' => 'appraisals.cycles.view', 'permission_name' => 'View Appraisal Cycles', 'module_key' => 'appraisals', 'description' => 'Can view appraisal cycles.'),
            array('permission_key' => 'appraisals.cycles.manage', 'permission_name' => 'Manage Appraisal Cycles', 'module_key' => 'appraisals', 'description' => 'Can create, publish, close and archive appraisal cycles.'),
            array('permission_key' => 'appraisals.cycles.force_close', 'permission_name' => 'Force Close Appraisal Cycles', 'module_key' => 'appraisals', 'description' => 'Can force-close cycles with incomplete workflow after explicit acknowledgement.'),
            array('permission_key' => 'appraisals.assignments.reopen_after_completed_action', 'permission_name' => 'Reopen After Completed Actions', 'module_key' => 'appraisals', 'description' => 'Can reopen assignments after downstream actions have already completed.'),
            array('permission_key' => 'appraisals.templates.view', 'permission_name' => 'View Appraisal Templates', 'module_key' => 'appraisals', 'description' => 'Can view appraisal form templates.'),
            array('permission_key' => 'appraisals.templates.manage', 'permission_name' => 'Manage Appraisal Templates', 'module_key' => 'appraisals', 'description' => 'Can create and update appraisal templates.'),
            array('permission_key' => 'appraisals.calibration.view', 'permission_name' => 'View HR Calibration', 'module_key' => 'appraisals', 'description' => 'Can view HR calibration records.'),
            array('permission_key' => 'appraisals.calibration.manage', 'permission_name' => 'Manage HR Calibration', 'module_key' => 'appraisals', 'description' => 'Can calibrate and finalize appraisal ratings.'),
            array('permission_key' => 'appraisals.approvals.view', 'permission_name' => 'View Appraisal Approvals', 'module_key' => 'appraisals', 'description' => 'Can open the Appraisal Approval Desk.'),
            array('permission_key' => 'appraisals.approvals.manage', 'permission_name' => 'Manage Appraisal Approvals', 'module_key' => 'appraisals', 'description' => 'Broad/admin permission to manage all appraisal approval steps.'),
            array('permission_key' => 'appraisals.approvals.department.manage', 'permission_name' => 'Manage Department Appraisal Approvals', 'module_key' => 'appraisals', 'description' => 'Can approve or reject Department / Functional Head appraisal steps.'),
            array('permission_key' => 'appraisals.approvals.management.manage', 'permission_name' => 'Manage Management Appraisal Approvals', 'module_key' => 'appraisals', 'description' => 'Can approve or reject Management final appraisal steps.'),
            array('permission_key' => 'appraisals.results.view_own', 'permission_name' => 'View Own Appraisal Results', 'module_key' => 'appraisals', 'description' => 'Can view own published appraisal results.'),
            array('permission_key' => 'appraisals.results.view_team', 'permission_name' => 'View Team Appraisal Results', 'module_key' => 'appraisals', 'description' => 'Can view team appraisal results.'),
            array('permission_key' => 'appraisals.results.view_all', 'permission_name' => 'View All Appraisal Results', 'module_key' => 'appraisals', 'description' => 'Can view all appraisal results.'),
            array('permission_key' => 'appraisals.results.manage', 'permission_name' => 'Manage Appraisal Results', 'module_key' => 'appraisals', 'description' => 'Can manage final appraisal results, letters, and action requests.'),
            array('permission_key' => 'appraisals.results.publish', 'permission_name' => 'Publish Appraisal Results', 'module_key' => 'appraisals', 'description' => 'Can publish final appraisal results.'),
            array('permission_key' => 'appraisals.results.override_score', 'permission_name' => 'Override Appraisal Final Score', 'module_key' => 'appraisals', 'description' => 'Can manually override the weighted final score with a mandatory reason and audit.'),
            array('permission_key' => 'appraisals.history.view_all', 'permission_name' => 'View All Appraisal History', 'module_key' => 'appraisals', 'description' => 'Can view appraisal history across employees without reviewer-scope limits.'),
            array('permission_key' => 'appraisals.settings.view', 'permission_name' => 'View Appraisal Settings', 'module_key' => 'appraisals', 'description' => 'Can view appraisal settings.'),
            array('permission_key' => 'appraisals.settings.manage', 'permission_name' => 'Manage Appraisal Settings', 'module_key' => 'appraisals', 'description' => 'Can update appraisal settings.'),
            array('permission_key' => 'appreciation.view', 'permission_name' => 'View Appreciation', 'module_key' => 'appraisals', 'description' => 'Can view appreciation pages connected to appraisals.'),
        );
    }

    protected function grantAppraisalsCatalogToAdminRole()
    {
        try {
            $roleRows = $this->db->table('hrms_roles')
                ->select('id, role_key')
                ->whereIn('role_key', array('admin', 'hr', 'hr_admin'))
                ->where('status', 'active')
                ->get()
                ->getResultArray();

            if (empty($roleRows)) {
                return;
            }

            $keys = array();
            foreach ($this->appraisalsPermissionCatalog() as $row) {
                $keys[] = (string) $row['permission_key'];
            }

            if (empty($keys)) {
                return;
            }

            $permissions = $this->db->table('hrms_permissions')
                ->select('id, permission_key')
                ->whereIn('permission_key', $keys)
                ->where('status', 'active')
                ->get()
                ->getResultArray();

            foreach ($roleRows as $adminRole) {
                foreach ($permissions as $permission) {
                    $permissionId = (int) ($permission['id'] ?? 0);
                    if ($permissionId <= 0) {
                        continue;
                    }

                    $exists = $this->db->table('hrms_role_permissions')
                        ->where('role_id', (int) $adminRole['id'])
                        ->where('permission_id', $permissionId)
                        ->countAllResults();

                    if ((int) $exists > 0) {
                        continue;
                    }

                    $this->db->table('hrms_role_permissions')->insert(array(
                        'role_id' => (int) $adminRole['id'],
                        'permission_id' => $permissionId,
                        'created_at' => date('Y-m-d H:i:s'),
                    ));
                }
            }
        } catch (\Throwable $e) {
            log_message('warning', 'HRMS Appraisals admin permission grant failed: ' . $e->getMessage());
        }
    }



    protected function workHivePermissionCatalog()
    {
        return array(
            array(
                'permission_key' => 'work_hive.self.view',
                'permission_name' => 'View Own WorkHive',
                'module_key' => 'work_hive',
                'description' => 'Can view own WorkHive summary, activity and transition status where available.',
            ),
            array(
                'permission_key' => 'work_hive.view',
                'permission_name' => 'View WorkHive',
                'module_key' => 'work_hive',
                'description' => 'Can open the WorkHive module.',
            ),
            array(
                'permission_key' => 'work_hive.team.view',
                'permission_name' => 'View Team WorkHive',
                'module_key' => 'work_hive',
                'description' => 'Can view team-scoped WorkHive performance and transition information.',
            ),
            array(
                'permission_key' => 'work_hive.transitions.view',
                'permission_name' => 'View WorkHive Transitions',
                'module_key' => 'work_hive',
                'description' => 'Can view intern conversion, probation, promotion and transition queue items.',
            ),
            array(
                'permission_key' => 'work_hive.manual_transition.create',
                'permission_name' => 'Create Manual Transitions',
                'module_key' => 'work_hive',
                'description' => 'Can create manual intern conversion, probation confirmation, extension and promotion requests.',
            ),
            array(
                'permission_key' => 'work_hive.transitions.review',
                'permission_name' => 'Review WorkHive Transitions',
                'module_key' => 'work_hive',
                'description' => 'Can approve or reject WorkHive transition recommendations and manual transition requests.',
            ),
            array(
                'permission_key' => 'work_hive.transitions.apply',
                'permission_name' => 'Apply WorkHive Transitions',
                'module_key' => 'work_hive',
                'description' => 'Can apply approved WorkHive transitions to employee lifecycle/profile records.',
            ),
            array(
                'permission_key' => 'work_hive.sync',
                'permission_name' => 'Sync WorkHive',
                'module_key' => 'work_hive',
                'description' => 'Can sync WorkHive signals and refresh lifecycle recommendations.',
            ),
            array(
                'permission_key' => 'work_hive.audit.view',
                'permission_name' => 'View WorkHive Audit',
                'module_key' => 'work_hive',
                'description' => 'Can view WorkHive transition history and audit signals.',
            ),
            array(
                'permission_key' => 'work_hive.performance_rules.view',
                'permission_name' => 'View Performance Rules',
                'module_key' => 'work_hive',
                'description' => 'Can view WorkHive and appraisal performance rules.',
            ),
            array(
                'permission_key' => 'work_hive.performance_rules.manage',
                'permission_name' => 'Manage Performance Rules',
                'module_key' => 'work_hive',
                'description' => 'Can create and update WorkHive and appraisal performance rules.',
            ),
        );
    }

    protected function grantWorkHiveCatalogToAdminRole()
    {
        try {
            $adminRole = $this->db->table('hrms_roles')
                ->select('id')
                ->where('role_key', 'admin')
                ->where('status', 'active')
                ->get()
                ->getRowArray();

            if (empty($adminRole['id'])) {
                return;
            }

            $keys = array();
            foreach ($this->workHivePermissionCatalog() as $row) {
                $keys[] = (string) $row['permission_key'];
            }

            if (empty($keys)) {
                return;
            }

            $permissions = $this->db->table('hrms_permissions')
                ->select('id')
                ->whereIn('permission_key', $keys)
                ->where('status', 'active')
                ->get()
                ->getResultArray();

            foreach ($permissions as $permission) {
                $permissionId = (int) ($permission['id'] ?? 0);
                if ($permissionId <= 0) {
                    continue;
                }

                $exists = $this->db->table('hrms_role_permissions')
                    ->where('role_id', (int) $adminRole['id'])
                    ->where('permission_id', $permissionId)
                    ->countAllResults();

                if ((int) $exists > 0) {
                    continue;
                }

                $this->db->table('hrms_role_permissions')->insert(array(
                    'role_id' => (int) $adminRole['id'],
                    'permission_id' => $permissionId,
                    'created_at' => date('Y-m-d H:i:s'),
                ));
            }
        } catch (\Throwable $e) {
            log_message('warning', 'HRMS WorkHive admin permission grant failed: ' . $e->getMessage());
        }
    }

    protected function countRows($table, array $where)
    {
        try {
            $builder = $this->db->table($table);
            foreach ($where as $key => $value) {
                $builder->where($key, $value);
            }
            return (int) $builder->countAllResults();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    protected function roleBelongsToBrandScope(array $role, $brandId)
    {
        if ((int) ($role['is_system'] ?? 0) === 1) {
            return true;
        }

        $prefix = 'custom_' . \App\Services\HRMS\FactorOrganizationKey::id($brandId) . '_';
        $roleKey = (string) ($role['role_key'] ?? '');
        return strpos($roleKey, $prefix) === 0;
    }

    protected function makeCustomRoleKey($brandId, $roleName)
    {
        $slug = strtolower(trim((string) $roleName));
        $slug = preg_replace('/[^a-z0-9]+/', '_', $slug);
        $slug = trim((string) $slug, '_');
        if ($slug === '') {
            $slug = 'role';
        }

        $base = 'custom_' . \App\Services\HRMS\FactorOrganizationKey::id($brandId) . '_' . $slug;
        $key = $base;
        $i = 1;

        while ($this->roleKeyExists($key)) {
            $i++;
            $key = $base . '_' . $i;
        }

        return $key;
    }

    protected function roleKeyExists($key)
    {
        return (int) $this->db->table('hrms_roles')
            ->where('role_key', (string) $key)
            ->countAllResults() > 0;
    }

    protected function cleanString($value, $maxLength = 255)
    {
        $value = trim(strip_tags((string) $value));
        $maxLength = (int) $maxLength;
        if ($maxLength > 0 && strlen($value) > $maxLength) {
            $value = substr($value, 0, $maxLength);
        }
        return $value;
    }

    protected function humanize($value)
    {
        $value = str_replace(array('_', '-', '.'), ' ', (string) $value);
        return ucwords(trim($value));
    }

    /**
     * Friendly Permission Matrix group titles. Keys stay stable for authorization.
     */
    protected function permissionModuleLabel($moduleKey)
    {
        $moduleKey = strtolower(trim((string) $moduleKey));
        $labels = array(
            'users' => 'Employees',
            'employees' => 'Employees',
            'departments' => 'Departments',
            'designations' => 'Designations',
            'attendance' => 'Attendance',
            'field_operations' => 'Field Operations',
            'payroll' => 'Payroll',
            'recruitment' => 'Recruitment',
            'exit' => 'Exit Management',
            'hr_cases' => 'Employee Relations',
            'requests' => 'Requests',
            'performance' => 'Performance',
            'messages' => 'Messages',
            'organization_rules' => 'Organization Rules',
            'roles_permissions' => 'Roles & Permissions',
            'roles' => 'Roles & Permissions',
            'settings' => 'Settings',
            'dashboard' => 'Dashboard',
        );
        if (isset($labels[$moduleKey])) {
            return $labels[$moduleKey];
        }
        return $this->humanize($moduleKey);
    }

    /**
     * Keep Permission Matrix labels aligned with live HRMS screens.
     * Permission keys are not renamed; only names, descriptions, module groups,
     * and a few missing keys used by the shell are refreshed.
     */
    protected function ensureLivePermissionCatalog()
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        try {
            foreach ($this->livePermissionCatalog() as $row) {
                $key = trim((string) ($row['permission_key'] ?? ''));
                if ($key === '') {
                    continue;
                }
                $name = (string) ($row['permission_name'] ?? $this->humanize($key));
                $module = (string) ($row['module_key'] ?? 'general');
                $description = (string) ($row['description'] ?? '');
                $status = !empty($row['inactive']) ? 'inactive' : 'active';

                $existing = $this->db->table('hrms_permissions')
                    ->select('id, permission_name, module_key, description, status')
                    ->where('permission_key', $key)
                    ->get()
                    ->getRowArray();

                if (!empty($existing['id'])) {
                    $update = array();
                    if ((string) ($existing['permission_name'] ?? '') !== $name) {
                        $update['permission_name'] = $name;
                    }
                    if ((string) ($existing['module_key'] ?? '') !== $module) {
                        $update['module_key'] = $module;
                    }
                    if ((string) ($existing['description'] ?? '') !== $description) {
                        $update['description'] = $description;
                    }
                    if ((string) ($existing['status'] ?? '') !== $status) {
                        $update['status'] = $status;
                    }
                    if (!empty($update)) {
                        $this->db->table('hrms_permissions')
                            ->where('id', (int) $existing['id'])
                            ->update($update);
                    }
                    continue;
                }

                $this->db->table('hrms_permissions')->insert(array(
                    'permission_key' => $key,
                    'permission_name' => $name,
                    'module_key' => $module,
                    'description' => $description,
                    'status' => $status,
                    'created_at' => date('Y-m-d H:i:s'),
                ));
            }

            // Keep Edit alias aligned with Update. Full Manage stays Admin-only unless
            // assigned intentionally from the matrix or overrides.
            // Alias entries are catalogued, not silently granted to existing roles.
            // Register Employee Setup permission keys only. Do not assign them.
            // An Owner removal must survive the next Roles & Permissions page load.
            $this->grantCatalogKeysToAdminRole(array(
                'users.manage',
                'users.edit',
                'attendance.corrections.view',
                'attendance.corrections.manage',
                'attendance.face.enroll',
                'attendance.settings.manage',
                'organization_rules.view',
                'organization_rules.manage',
            ));
            // Existing HR permission assignments are preserved. Do not restore revoked
            // permissions on a read request. Company roles are configured explicitly.
            // attendance.face.duplicate_review is catalogued only. Enrollment does not grant it.
        } catch (\Throwable $e) {
            log_message('warning', 'HRMS live permission catalog ensure failed: ' . $e->getMessage());
        }
    }

    /**
     * @return array<int,array{permission_key:string,permission_name:string,module_key:string,description:string,inactive?:bool}>
     */
    protected function livePermissionCatalog()
    {
        return array(
            array(
                'permission_key' => 'employees.documents.view',
                'permission_name' => 'View Employee Documents',
                'module_key' => 'employees',
                'description' => 'View employee documents in Employee Setup.',
            ),
            array(
                'permission_key' => 'employees.documents.upload',
                'permission_name' => 'Upload Employee Documents',
                'module_key' => 'employees',
                'description' => 'Upload and replace employee documents.',
            ),
            array(
                'permission_key' => 'employees.documents.verify',
                'permission_name' => 'Verify Employee Documents',
                'module_key' => 'employees',
                'description' => 'Verify or archive employee documents.',
            ),
            array(
                'permission_key' => 'employees.bank.view',
                'permission_name' => 'View Bank Details',
                'module_key' => 'employees',
                'description' => 'View masked employee bank details.',
            ),
            array(
                'permission_key' => 'employees.bank.manage',
                'permission_name' => 'Manage Bank Details',
                'module_key' => 'employees',
                'description' => 'Add, edit, and select the payroll bank account.',
            ),
            array(
                'permission_key' => 'employees.statutory.view',
                'permission_name' => 'View Statutory & Tax',
                'module_key' => 'employees',
                'description' => 'View employee statutory and tax details.',
            ),
            array(
                'permission_key' => 'employees.statutory.manage',
                'permission_name' => 'Manage Statutory & Tax',
                'module_key' => 'employees',
                'description' => 'Save employee statutory and tax details.',
            ),
            array(
                'permission_key' => 'employees.salary.view',
                'permission_name' => 'View Salary Structure',
                'module_key' => 'employees',
                'description' => 'View an employee salary structure.',
            ),
            array(
                'permission_key' => 'employees.salary.manage',
                'permission_name' => 'Manage Salary Structure',
                'module_key' => 'employees',
                'description' => 'Assign and revise an employee salary structure.',
            ),
            array(
                'permission_key' => 'users.view',
                'permission_name' => 'View Employees',
                'module_key' => 'employees',
                'description' => 'Open Employee Directory and Employee Details.',
            ),
            array(
                'permission_key' => 'users.create',
                'permission_name' => 'Add Employee',
                'module_key' => 'employees',
                'description' => 'Show Add Employee and create new employee records.',
            ),
            array(
                'permission_key' => 'users.update',
                'permission_name' => 'Edit Employees',
                'module_key' => 'employees',
                'description' => 'Update employee profile, employment, setup, and related records.',
            ),
            array(
                'permission_key' => 'users.edit',
                'permission_name' => 'Edit Employees (Legacy Key)',
                'module_key' => 'employees',
                'description' => 'Legacy alias of Edit Employees. Prefer users.update for new grants.',
            ),
            array(
                'permission_key' => 'users.delete',
                'permission_name' => 'Deactivate Employees',
                'module_key' => 'employees',
                'description' => 'Deactivate or remove employee access from the directory.',
            ),
            array(
                'permission_key' => 'users.manage',
                'permission_name' => 'Manage Employees (Full Access)',
                'module_key' => 'employees',
                'description' => 'Full employee directory authority, including add, edit, and deactivate.',
            ),
            array(
                'permission_key' => 'departments.view',
                'permission_name' => 'View Departments',
                'module_key' => 'departments',
                'description' => 'Open the Departments setup page.',
            ),
            array(
                'permission_key' => 'departments.manage',
                'permission_name' => 'Manage Departments',
                'module_key' => 'departments',
                'description' => 'Create, update, and deactivate departments.',
            ),
            array(
                'permission_key' => 'designations.view',
                'permission_name' => 'View Designations',
                'module_key' => 'designations',
                'description' => 'Open the Designations setup page.',
            ),
            array(
                'permission_key' => 'designations.manage',
                'permission_name' => 'Manage Designations',
                'module_key' => 'designations',
                'description' => 'Create, update, and deactivate designations.',
            ),
            array(
                'permission_key' => 'attendance.view',
                'permission_name' => 'View Attendance Overview',
                'module_key' => 'attendance',
                'description' => 'Open Attendance overview screens.',
            ),
            array(
                'permission_key' => 'attendance.daily.view',
                'permission_name' => 'View Daily Attendance',
                'module_key' => 'attendance',
                'description' => 'Open Daily Attendance.',
            ),
            array(
                'permission_key' => 'attendance.daily.manage',
                'permission_name' => 'Manage Daily Attendance',
                'module_key' => 'attendance',
                'description' => 'Edit and manage daily attendance records.',
            ),
            array(
                'permission_key' => 'attendance.monthly.view',
                'permission_name' => 'View Monthly Attendance',
                'module_key' => 'attendance',
                'description' => 'Open Monthly Attendance summaries.',
            ),
            array(
                'permission_key' => 'attendance.monthly.manage',
                'permission_name' => 'Manage Monthly Attendance',
                'module_key' => 'attendance',
                'description' => 'Calculate and lock monthly attendance.',
            ),
            array(
                'permission_key' => 'attendance.manual.view',
                'permission_name' => 'View Manual Attendance',
                'module_key' => 'attendance',
                'description' => 'Open Manual Attendance.',
            ),
            array(
                'permission_key' => 'attendance.manual.manage',
                'permission_name' => 'Manage Manual Attendance',
                'module_key' => 'attendance',
                'description' => 'Add, edit, and bulk-import manual attendance.',
            ),
            array(
                'permission_key' => 'attendance.manual_mark',
                'permission_name' => 'Mark Attendance Manually',
                'module_key' => 'attendance',
                'description' => 'Mark attendance for an employee manually.',
            ),
            array(
                'permission_key' => 'attendance.corrections.view',
                'permission_name' => 'View Attendance Corrections',
                'module_key' => 'attendance',
                'description' => 'Open Attendance Corrections.',
            ),
            array(
                'permission_key' => 'attendance.corrections.manage',
                'permission_name' => 'Manage Attendance Corrections',
                'module_key' => 'attendance',
                'description' => 'Review and process attendance correction requests.',
            ),
            array(
                'permission_key' => 'attendance.reports.download',
                'permission_name' => 'Download Attendance Reports',
                'module_key' => 'attendance',
                'description' => 'Download attendance reports.',
            ),
            array(
                'permission_key' => 'attendance.face.enroll',
                'permission_name' => 'Enroll Employee Face Biometrics',
                'module_key' => 'attendance',
                'description' => 'Register Attendance identity and enroll face biometrics on Employee Details.',
            ),
            array(
                'permission_key' => 'attendance.face.duplicate_review',
                'permission_name' => 'Review Duplicate Face Enrollments',
                'module_key' => 'attendance',
                'description' => 'Review a suspected duplicate face enrollment. This permission does not enroll a face or approve a conflicting template.',
            ),
            array(
                'permission_key' => 'attendance.settings.manage',
                'permission_name' => 'Manage Attendance Settings',
                'module_key' => 'attendance',
                'description' => 'Manage attendance integration and face-attendance settings.',
            ),
            array(
                'permission_key' => 'payroll.view',
                'permission_name' => 'View Payroll Workspace',
                'module_key' => 'payroll',
                'description' => 'Open Payroll overview, records, and configuration sections.',
            ),
            array(
                'permission_key' => 'payroll.process',
                'permission_name' => 'Process Payroll',
                'module_key' => 'payroll',
                'description' => 'Run draft, calculation, review, and lock steps in Process Payroll.',
            ),
            array(
                'permission_key' => 'payroll.approve',
                'permission_name' => 'Approve Payroll',
                'module_key' => 'payroll',
                'description' => 'Approve and lock payroll runs.',
            ),
            array(
                'permission_key' => 'payroll.manage',
                'permission_name' => 'Manage Payroll',
                'module_key' => 'payroll',
                'description' => 'Broad payroll management beyond view-only access.',
            ),
            array(
                'permission_key' => 'payroll.salary.manage',
                'permission_name' => 'Manage Payroll Configuration',
                'module_key' => 'payroll',
                'description' => 'Manage company salary components and payroll configuration. Employee salary stays on Employee Details.',
            ),
            array(
                'permission_key' => 'payroll.payslips.manage',
                'permission_name' => 'Manage Payslips',
                'module_key' => 'payroll',
                'description' => 'Generate and release payslips.',
            ),
            array(
                'permission_key' => 'payslips.view',
                'permission_name' => 'View Payslips',
                'module_key' => 'payroll',
                'description' => 'View generated payslips.',
            ),
            array(
                'permission_key' => 'payslips.manage',
                'permission_name' => 'Manage Payslips (Legacy Key)',
                'module_key' => 'payroll',
                'description' => 'Legacy payslip management key. Prefer payroll.payslips.manage for new grants.',
            ),
            array(
                'permission_key' => 'payroll.erp_export',
                'permission_name' => 'Send Payroll to ERP',
                'module_key' => 'payroll',
                'description' => 'Export or send approved payroll data to Finance/ERP.',
            ),
            array(
                'permission_key' => 'payroll.erp.manage',
                'permission_name' => 'Manage Payroll ERP Handoff',
                'module_key' => 'payroll',
                'description' => 'Retry payroll ERP handoff and review ERP responses.',
            ),
            array(
                'permission_key' => 'roles_permissions.view',
                'permission_name' => 'View Roles & Permissions',
                'module_key' => 'roles_permissions',
                'description' => 'Open Roles, Permission Matrix, User Access, and Audit Logs.',
            ),
            array(
                'permission_key' => 'roles_permissions.roles.create',
                'permission_name' => 'Create Roles',
                'module_key' => 'roles_permissions',
                'description' => 'Create custom HRMS roles.',
            ),
            array(
                'permission_key' => 'roles_permissions.roles.edit',
                'permission_name' => 'Edit Roles',
                'module_key' => 'roles_permissions',
                'description' => 'Edit custom HRMS role names and status.',
            ),
            array(
                'permission_key' => 'roles_permissions.roles.delete',
                'permission_name' => 'Disable Roles',
                'module_key' => 'roles_permissions',
                'description' => 'Disable custom HRMS roles that are not in use.',
            ),
            array(
                'permission_key' => 'roles_permissions.assign_permissions',
                'permission_name' => 'Edit Permission Matrix',
                'module_key' => 'roles_permissions',
                'description' => 'Grant or remove role permissions in the matrix.',
            ),
            array(
                'permission_key' => 'roles_permissions.assign_users',
                'permission_name' => 'Assign Employee Roles',
                'module_key' => 'roles_permissions',
                'description' => 'Assign primary roles on User Access.',
            ),
            array(
                'permission_key' => 'roles_permissions.user_overrides',
                'permission_name' => 'Manage Permission Overrides',
                'module_key' => 'roles_permissions',
                'description' => 'Allow or deny individual permissions for one employee without changing the role.',
            ),
            array(
                'permission_key' => 'roles_permissions.audit.view',
                'permission_name' => 'View Permission Audit Logs',
                'module_key' => 'roles_permissions',
                'description' => 'View role and permission change history.',
            ),
            array(
                'permission_key' => 'roles.manage',
                'permission_name' => 'Manage Roles (Legacy Key)',
                'module_key' => 'roles_permissions',
                'description' => 'Legacy combined roles key. Prefer the Roles & Permissions keys above.',
            ),
            array(
                'permission_key' => 'field_operations.view',
                'permission_name' => 'View Field Operations',
                'module_key' => 'field_operations',
                'description' => 'Open Field Operations assignments and evidence.',
            ),
            array(
                'permission_key' => 'field_operations.manage',
                'permission_name' => 'Manage Field Operations',
                'module_key' => 'field_operations',
                'description' => 'Create assignments, review evidence, and save attendance recommendations.',
            ),
            array(
                'permission_key' => 'hr_cases.view',
                'permission_name' => 'View Employee Relations',
                'module_key' => 'hr_cases',
                'description' => 'Open Employee Relations / HR Cases workspaces.',
            ),
            array(
                'permission_key' => 'hr_cases.manage',
                'permission_name' => 'Manage Employee Relations',
                'module_key' => 'hr_cases',
                'description' => 'Manage HR Cases and Employee Relations workflows.',
            ),
            array(
                'permission_key' => 'requests.view',
                'permission_name' => 'View Requests',
                'module_key' => 'requests',
                'description' => 'Open the Requests center and own requests.',
            ),
            array(
                'permission_key' => 'requests.create',
                'permission_name' => 'Submit Requests',
                'module_key' => 'requests',
                'description' => 'Submit new HRMS requests.',
            ),
            array(
                'permission_key' => 'requests.manage',
                'permission_name' => 'Manage Requests',
                'module_key' => 'requests',
                'description' => 'Approve and reject HRMS requests.',
            ),
            array(
                'permission_key' => 'requests.approve.assigned',
                'permission_name' => 'Approve Assigned Requests',
                'module_key' => 'requests',
                'description' => 'Approve or reject request inbox items assigned to you.',
            ),
            array(
                'permission_key' => 'performance.view',
                'permission_name' => 'View Performance',
                'module_key' => 'performance',
                'description' => 'Open Performance workspace and permitted records.',
            ),
            array(
                'permission_key' => 'performance.team.view',
                'permission_name' => 'View Team Performance',
                'module_key' => 'performance',
                'description' => 'View performance for direct reports.',
            ),
            array(
                'permission_key' => 'messages.view',
                'permission_name' => 'View Messages',
                'module_key' => 'messages',
                'description' => 'Open the Messages module.',
            ),
            array(
                'permission_key' => 'messages.send',
                'permission_name' => 'Send Messages',
                'module_key' => 'messages',
                'description' => 'Send messages in HRMS.',
            ),
            array(
                'permission_key' => 'messages.announcements.manage',
                'permission_name' => 'Manage Announcements',
                'module_key' => 'messages',
                'description' => 'Create and manage HRMS announcements.',
            ),
            array(
                'permission_key' => 'dashboard.view',
                'permission_name' => 'View Dashboard',
                'module_key' => 'dashboard',
                'description' => 'Open the HRMS dashboard.',
            ),
            array(
                'permission_key' => 'settings.manage',
                'permission_name' => 'Manage Settings',
                'module_key' => 'settings',
                'description' => 'Manage company HRMS settings.',
            ),
            array(
                'permission_key' => 'settings.company.view',
                'permission_name' => 'View Company Settings',
                'module_key' => 'settings',
                'description' => 'View company details in Settings.',
            ),
            array(
                'permission_key' => 'settings.company.edit',
                'permission_name' => 'Edit Company Settings',
                'module_key' => 'settings',
                'description' => 'Update company details and logo.',
            ),
            array(
                'permission_key' => 'organization_rules.view',
                'permission_name' => 'View Organization Rules',
                'module_key' => 'organization_rules',
                'description' => 'View company, attendance, payroll, holiday, and off-day rules.',
            ),
            array(
                'permission_key' => 'organization_rules.manage',
                'permission_name' => 'Manage Organization Rules',
                'module_key' => 'organization_rules',
                'description' => 'Create and update organization rules.',
            ),
            array(
                'permission_key' => 'organization_rules.audit',
                'permission_name' => 'View Organization Rule Audit',
                'module_key' => 'organization_rules',
                'description' => 'View organization rule change history.',
            ),
            array(
                'permission_key' => 'recruitment.view',
                'permission_name' => 'View Recruitment',
                'module_key' => 'recruitment',
                'description' => 'Open Recruitment workspaces.',
            ),
            array(
                'permission_key' => 'recruitment.manage',
                'permission_name' => 'Manage Recruitment',
                'module_key' => 'recruitment',
                'description' => 'Create and update recruitment records.',
            ),
            array(
                'permission_key' => 'exit.view',
                'permission_name' => 'View Exit Management',
                'module_key' => 'exit',
                'description' => 'Open Exit Management.',
            ),
            array(
                'permission_key' => 'exit.manage',
                'permission_name' => 'Manage Exit Management',
                'module_key' => 'exit',
                'description' => 'Manage Exit cases and offboarding workflows.',
            ),
        );
    }

    /**
     * Public bootstrap used by HRMS session context so HR defaults exist without
     * requiring an admin to open Roles & Permissions first.
     */
    public function ensureHrOperationalDefaults(): void
    {
        $this->ensureLivePermissionCatalog();
    }

    protected function grantCatalogKeysToAdminRole(array $permissionKeys)
    {
        $this->grantCatalogKeysToRole('admin', $permissionKeys);
    }

    /**
     * Default operational grants for every active HR-family system role.
     * Idempotent: only inserts missing role_permission rows.
     *
     * @param array<int,string> $permissionKeys
     */
    protected function grantCatalogKeysToHrRoles(array $permissionKeys)
    {
        foreach (array('hr', 'hr_admin', 'human_resources', 'hr_manager') as $roleKey) {
            $this->grantCatalogKeysToRole($roleKey, $permissionKeys);
        }
    }

    protected function grantCatalogKeysToRole($roleKey, array $permissionKeys)
    {
        $permissionKeys = array_values(array_filter(array_map('strval', $permissionKeys)));
        if (empty($permissionKeys)) {
            return;
        }

        $roles = $this->db->table('hrms_roles')
            ->select('id')
            ->where('role_key', (string) $roleKey)
            ->where('status', 'active')
            ->get()
            ->getResultArray();
        if (empty($roles)) {
            return;
        }

        $rows = $this->db->table('hrms_permissions')
            ->select('id, permission_key')
            ->whereIn('permission_key', $permissionKeys)
            ->where('status', 'active')
            ->get()
            ->getResultArray();

        foreach ($roles as $role) {
            $roleId = (int) ($role['id'] ?? 0);
            if ($roleId <= 0) {
                continue;
            }
            foreach ($rows as $row) {
                $permissionId = (int) ($row['id'] ?? 0);
                if ($permissionId <= 0) {
                    continue;
                }
                $exists = $this->db->table('hrms_role_permissions')
                    ->where('role_id', $roleId)
                    ->where('permission_id', $permissionId)
                    ->countAllResults();
                if ((int) $exists > 0) {
                    continue;
                }
                $this->db->table('hrms_role_permissions')->insert(array(
                    'role_id' => $roleId,
                    'permission_id' => $permissionId,
                    'created_at' => date('Y-m-d H:i:s'),
                ));
            }
        }
    }
}
