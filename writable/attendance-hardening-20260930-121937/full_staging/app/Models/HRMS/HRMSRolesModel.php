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
        $brandId = (int) $brandId;
        $actorUserId = (int) $actorUserId;

        $this->ensureWorkHivePermissionCatalog();
        $this->ensureAppraisalsPermissionCatalog();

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
        $brandId = (int) $brandId;

        return array(
            'roles' => $this->countRows('hrms_roles', array('status' => 'active')),
            'permissions' => $this->countRows('hrms_permissions', array('status' => 'active')),
            'users' => $this->countRows('hrms_users', array('brand_id' => $brandId, 'status' => 'active')),
            'audits' => $this->countRows('hrms_permission_audit_logs', array('brand_id' => $brandId)),
        );
    }

    public function getRoles($brandId)
    {
        $brandId = (int) $brandId;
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
                    'module_name' => $this->humanize($module),
                    'items' => array(),
                );
            }
            $grouped[$module]['items'][] = $row;
        }

        return array_values($grouped);
    }

    public function getPermissionsFlat()
    {
        $this->ensureWorkHivePermissionCatalog();
        $this->ensureAppraisalsPermissionCatalog();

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
        $brandId = (int) $brandId;

        $rows = $this->db->table('hrms_users u')
            ->select('u.id, u.brand_id, u.branch_id, u.department_id, u.designation_id, u.employee_code, u.display_name, u.work_email, u.mobile, u.user_type, u.can_login, u.status, br.branch_name, d.department_name, de.designation_name, ur.role_id, r.role_key, r.role_name')
            ->join('hrms_user_roles ur', 'ur.user_id = u.id AND ur.brand_id = u.brand_id AND ur.status = "active" AND ur.is_primary = 1', 'left')
            ->join('hrms_roles r', 'r.id = ur.role_id', 'left')
            ->join('hrms_branches br', 'br.id = u.branch_id', 'left')
            ->join('hrms_departments d', 'd.id = u.department_id', 'left')
            ->join('hrms_designations de', 'de.id = u.designation_id', 'left')
            ->where('u.brand_id', $brandId)
            ->whereIn('u.status', array('active', 'inactive', 'blocked'))
            ->orderBy('u.display_name', 'ASC')
            ->get()
            ->getResultArray();

        $users = array();
        foreach ($rows as $row) {
            $row['id'] = (int) ($row['id'] ?? 0);
            $row['brand_id'] = (int) ($row['brand_id'] ?? 0);
            $row['role_id'] = !empty($row['role_id']) ? (int) $row['role_id'] : 0;
            $row['can_login'] = (int) ($row['can_login'] ?? 0);
            $users[] = $row;
        }

        return $users;
    }

    public function getUserOverrideMap($brandId)
    {
        $brandId = (int) $brandId;

        try {
            $rows = $this->db->table('hrms_user_permission_overrides upo')
                ->select('upo.user_id, upo.allowed, p.permission_key')
                ->join('hrms_permissions p', 'p.id = upo.permission_id', 'inner')
                ->where('upo.brand_id', $brandId)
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
        $brandId = (int) $brandId;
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
        $brandId = (int) $brandId;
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

            return array('success' => true, 'message' => 'Role updated successfully.');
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

        $this->db->table('hrms_roles')->insert($insert);
        $newId = (int) $this->db->insertID();
        $this->audit($brandId, $actorUserId, 0, $newId, 0, 'role.create', 'role', '', json_encode($insert), 'Role created.');
        $this->syncRoleToErp($brandId, $actorUserId, $newId);

        return array('success' => true, 'message' => 'Role created successfully.', 'role_id' => $newId);
    }

    public function disableRole($brandId, $actorUserId, $roleId)
    {
        $brandId = (int) $brandId;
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

        return array('success' => true, 'message' => 'Role disabled successfully.');
    }

    public function saveRolePermissions($brandId, $actorUserId, $roleId, array $permissionKeys)
    {
        $brandId = (int) $brandId;
        $actorUserId = (int) $actorUserId;
        $roleId = (int) $roleId;

        $role = $this->getRoleById($roleId);
        if (empty($role)) {
            return array('success' => false, 'message' => 'Role not found.');
        }
        if (!$this->roleBelongsToBrandScope($role, $brandId)) {
            return array('success' => false, 'message' => 'This role does not belong to your company scope.');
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

        return array('success' => true, 'message' => 'Role permissions saved successfully.');
    }

    public function assignUserRole($brandId, $actorUserId, $targetUserId, $roleId)
    {
        $brandId = (int) $brandId;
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

        $old = $this->db->table('hrms_user_roles ur')
            ->select('ur.*, r.role_key, r.role_name')
            ->join('hrms_roles r', 'r.id = ur.role_id', 'left')
            ->where('ur.brand_id', $brandId)
            ->where('ur.user_id', $targetUserId)
            ->where('ur.status', 'active')
            ->where('ur.is_primary', 1)
            ->get()
            ->getRowArray();

        $branchId = !empty($user['branch_id']) ? (int) $user['branch_id'] : null;

        $this->db->transStart();
        $this->db->table('hrms_user_roles')
            ->where('brand_id', $brandId)
            ->where('user_id', $targetUserId)
            ->update(array('is_primary' => 0, 'updated_at' => date('Y-m-d H:i:s')));

        $existing = $this->db->table('hrms_user_roles')
            ->where('brand_id', $brandId)
            ->where('user_id', $targetUserId)
            ->where('role_id', $roleId)
            ->get()
            ->getRowArray();

        if ($existing) {
            $this->db->table('hrms_user_roles')
                ->where('id', (int) $existing['id'])
                ->update(array(
                    'branch_id' => $branchId,
                    'is_primary' => 1,
                    'status' => 'active',
                    'updated_at' => date('Y-m-d H:i:s'),
                ));
        } else {
            $this->db->table('hrms_user_roles')->insert(array(
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'user_id' => $targetUserId,
                'role_id' => $roleId,
                'is_primary' => 1,
                'status' => 'active',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => null,
            ));
        }

        $this->audit($brandId, $actorUserId, $targetUserId, $roleId, 0, 'user.role.assign', 'user_role', json_encode($old), json_encode($role), 'User role assigned.');
        $this->db->transComplete();

        if (!$this->db->transStatus()) {
            return array('success' => false, 'message' => 'Unable to assign role.');
        }

        $this->syncUserRoleToErp($brandId, $actorUserId, $targetUserId, $roleId);

        return array('success' => true, 'message' => 'User role assigned successfully.');
    }

    public function saveUserPermissionOverrides($brandId, $actorUserId, $targetUserId, array $overrides)
    {
        $brandId = (int) $brandId;
        $actorUserId = (int) $actorUserId;
        $targetUserId = (int) $targetUserId;

        $user = $this->getUserById($brandId, $targetUserId);
        if (empty($user)) {
            return array('success' => false, 'message' => 'User not found in this company.');
        }

        $permissions = $this->getPermissionsFlat();
        $idByKey = array();
        foreach ($permissions as $permission) {
            $idByKey[(string) $permission['permission_key']] = (int) $permission['id'];
        }

        $old = $this->getUserOverrideMap($brandId);
        $oldForUser = isset($old[(string) $targetUserId]) ? $old[(string) $targetUserId] : array();

        $this->db->transStart();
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
                    ->delete();
                continue;
            }

            $allowed = $state === 'allow' ? 1 : 0;
            $existing = $this->db->table('hrms_user_permission_overrides')
                ->where('brand_id', $brandId)
                ->where('user_id', $targetUserId)
                ->where('permission_id', $permissionId)
                ->get()
                ->getRowArray();

            if ($existing) {
                $this->db->table('hrms_user_permission_overrides')
                    ->where('id', (int) $existing['id'])
                    ->update(array(
                        'allowed' => $allowed,
                        'updated_by_user_id' => $actorUserId,
                        'updated_at' => date('Y-m-d H:i:s'),
                    ));
            } else {
                $this->db->table('hrms_user_permission_overrides')->insert(array(
                    'brand_id' => $brandId,
                    'user_id' => $targetUserId,
                    'permission_id' => $permissionId,
                    'allowed' => $allowed,
                    'created_by_user_id' => $actorUserId,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => null,
                ));
            }
        }

        $this->audit($brandId, $actorUserId, $targetUserId, 0, 0, 'user.permissions.override', 'user_permission_override', json_encode($oldForUser), json_encode($overrides), 'User permission overrides updated.');
        $this->db->transComplete();

        if (!$this->db->transStatus()) {
            return array('success' => false, 'message' => 'Unable to save user permission overrides.');
        }

        $this->syncUserPermissionOverridesToErp($brandId, $actorUserId, $targetUserId, $overrides);

        return array('success' => true, 'message' => 'User permission overrides saved successfully.');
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
            ->where('brand_id', (int) $brandId)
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
                'brand_id' => (int) $brandId,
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

    protected function syncRoleToErp($brandId, $actorUserId, $roleId): void
    {
        if (!$this->erpReady()) {
            return;
        }

        try {
            $role = $this->getRoleById((int) $roleId);
            if (empty($role)) {
                return;
            }

            $erpRoleKey = $this->toErpRoleKey((string) ($role['role_key'] ?? ''), (int) $brandId);
            if ($erpRoleKey === '') {
                return;
            }

            $status = ((string) ($role['status'] ?? 'active') === 'active') ? 'active' : 'inactive';
            $isSystem = (int) ($role['is_system'] ?? 0) === 1 ? 1 : 0;
            $erpBrandId = $isSystem === 1 ? null : (int) $brandId;
            $description = (string) ($role['description'] ?? '');
            $roleName = (string) ($role['role_name'] ?? $erpRoleKey);

            $existing = $this->findErpRole($erpRoleKey, (int) $brandId);
            if (!empty($existing['id'])) {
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
        if (!$this->erpReady()) {
            return;
        }

        try {
            $role = $this->getRoleById((int) $roleId);
            if (empty($role)) {
                return;
            }

            $this->syncRoleToErp((int) $brandId, (int) $actorUserId, (int) $roleId);
            $erpRole = $this->findErpRole($this->toErpRoleKey((string) ($role['role_key'] ?? ''), (int) $brandId), (int) $brandId);
            if (empty($erpRole['id'])) {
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

    protected function syncUserRoleToErp($brandId, $actorUserId, $targetUserId, $roleId): void
    {
        if (!$this->erpReady()) {
            return;
        }

        try {
            $user = $this->getUserById((int) $brandId, (int) $targetUserId);
            $role = $this->getRoleById((int) $roleId);
            if (empty($user) || empty($role) || empty($user['external_user_id'])) {
                return;
            }

            $externalUserId = (int) $user['external_user_id'];
            $branchId = !empty($user['branch_id']) ? (int) $user['branch_id'] : null;
            $erpRole = $this->findErpRole($this->toErpRoleKey((string) ($role['role_key'] ?? ''), (int) $brandId), (int) $brandId);
            if (empty($erpRole['id'])) {
                $this->syncRoleToErp((int) $brandId, (int) $actorUserId, (int) $roleId);
                $erpRole = $this->findErpRole($this->toErpRoleKey((string) ($role['role_key'] ?? ''), (int) $brandId), (int) $brandId);
            }
            if (empty($erpRole['id'])) {
                return;
            }

            $this->erpDb->table('erp_user_roles')
                ->where('user_id', $externalUserId)
                ->where('brand_id', (int) $brandId)
                ->where('module_key', 'hrms')
                ->update(array('is_primary' => 0, 'updated_at' => date('Y-m-d H:i:s')));

            $existing = $this->erpDb->table('erp_user_roles')
                ->where('user_id', $externalUserId)
                ->where('brand_id', (int) $brandId)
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
                    'brand_id' => (int) $brandId,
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
        } catch (\Throwable $e) {
            log_message('warning', 'ERP user role mirror failed: ' . $e->getMessage());
        }
    }

    protected function syncUserPermissionOverridesToErp($brandId, $actorUserId, $targetUserId, array $overrides): void
    {
        if (!$this->erpReady()) {
            return;
        }

        try {
            $user = $this->getUserById((int) $brandId, (int) $targetUserId);
            if (empty($user) || empty($user['external_user_id'])) {
                return;
            }

            $externalUserId = (int) $user['external_user_id'];
            $branchId = !empty($user['branch_id']) ? (int) $user['branch_id'] : null;
            foreach ($overrides as $permissionKey => $state) {
                $permissionKey = trim((string) $permissionKey);
                $state = trim((string) $state);
                if ($permissionKey === '') {
                    continue;
                }

                $permissionId = $this->ensureErpPermission($permissionKey);
                if ($permissionId <= 0) {
                    continue;
                }

                if ($state === 'inherit' || $state === '') {
                    $this->erpDb->table('erp_user_permission_overrides')
                        ->where('user_id', $externalUserId)
                        ->where('brand_id', (int) $brandId)
                        ->where('permission_id', $permissionId)
                        ->delete();
                    continue;
                }

                $allowed = $state === 'allow' ? 1 : 0;
                $existing = $this->erpDb->table('erp_user_permission_overrides')
                    ->where('user_id', $externalUserId)
                    ->where('brand_id', (int) $brandId)
                    ->where('branch_id', $branchId)
                    ->where('permission_id', $permissionId)
                    ->get()
                    ->getRowArray();

                if ($existing) {
                    $this->erpDb->table('erp_user_permission_overrides')->where('id', (int) $existing['id'])->update(array(
                        'allowed' => $allowed,
                        'reason' => 'Mirrored from HRMS user permission override.',
                        'updated_by_user_id' => $this->actorExternalUserId((int) $actorUserId),
                        'updated_at' => date('Y-m-d H:i:s'),
                    ));
                } else {
                    $this->erpDb->table('erp_user_permission_overrides')->insert(array(
                        'user_id' => $externalUserId,
                        'brand_id' => (int) $brandId,
                        'branch_id' => $branchId,
                        'permission_id' => $permissionId,
                        'allowed' => $allowed,
                        'reason' => 'Mirrored from HRMS user permission override.',
                        'created_by_user_id' => $this->actorExternalUserId((int) $actorUserId),
                        'updated_by_user_id' => $this->actorExternalUserId((int) $actorUserId),
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s'),
                    ));
                }
            }
        } catch (\Throwable $e) {
            log_message('warning', 'ERP user permission override mirror failed: ' . $e->getMessage());
        }
    }

    protected function findErpRole($erpRoleKey, $brandId): array
    {
        if (!$this->erpReady() || trim((string) $erpRoleKey) === '') {
            return array();
        }

        try {
            $row = $this->erpDb->table('erp_roles')
                ->where('module_key', 'hrms')
                ->where('role_key', (string) $erpRoleKey)
                ->groupStart()
                    ->where('brand_id', (int) $brandId)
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
        $hrmsUserId = (int) $hrmsUserId;
        if ($hrmsUserId <= 0) {
            return null;
        }

        try {
            $row = $this->db->table('hrms_users')
                ->select('external_user_id')
                ->where('id', $hrmsUserId)
                ->get()
                ->getRowArray();
            return !empty($row['external_user_id']) ? (int) $row['external_user_id'] : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function getRoleUserCounts($brandId)
    {
        try {
            $rows = $this->db->table('hrms_user_roles')
                ->select('role_id, COUNT(*) AS total')
                ->where('brand_id', (int) $brandId)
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

        $prefix = 'custom_' . (int) $brandId . '_';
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

        $base = 'custom_' . (int) $brandId . '_' . $slug;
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
}
