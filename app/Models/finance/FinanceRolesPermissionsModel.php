<?php

namespace App\Models\finance;

/**
 * FinanceRolesPermissionsModel
 *
 * Database-backed model for FinCore Roles & Permissions.
 * Works with finance_db and CodeIgniter Query Builder.
 *
 * PHP 7.4.33 compatible.
 */
class FinanceRolesPermissionsModel extends FinanceBaseModel
{
    private array $requiredTables = array(
        'finance_companies',
        'finance_branches',
        'finance_users',
        'finance_roles',
        'finance_permissions',
        'finance_role_permissions',
        'finance_user_roles'
    );

    public function tablesReady(): bool
    {
        try {
            $db = $this->financeDb();

            foreach ($this->requiredTables as $table) {
                if (!$db->tableExists($table)) {
                    return false;
                }
            }

            return true;
        } catch (\Throwable $e) {
            log_message('error', 'Finance roles table check failed: ' . $e->getMessage());
            return false;
        }
    }

    public function getPageData(int $companyId, int $branchId = 0): array
    {
        $catalog = new FinancePermissionsCatalogModel();
        $catalog->ensureInstalled($companyId > 0 ? $companyId : 1);

        if (!$this->tablesReady()) {
            return array(
                'setup_required' => true,
                'summary' => array(
                    'active_roles' => 0,
                    'system_roles' => 0,
                    'custom_roles' => 0,
                    'permission_keys' => 0,
                    'finance_modules' => 0,
                    'company_users' => 0,
                    'assigned_users' => 0,
                    'unassigned_users' => 0,
                    'matrix_grants' => 0,
                ),
                'roles' => array(),
                'modules' => array(),
                'users' => array(),
                'companies' => array(),
                'branches' => array(),
            );
        }

        $companyId = $companyId > 0 ? $companyId : $this->getDefaultCompanyId();

        $roles = $this->getRoles($companyId);
        $modules = $this->getPermissionModules($companyId);
        $users = $this->getUsers($companyId);

        return array(
            'setup_required' => false,
            'company_id' => $companyId,
            'branch_id' => $branchId,
            'summary' => $this->buildSummary($roles, $users, $modules),
            'roles' => $roles,
            'modules' => $modules,
            'users' => $users,
            'companies' => $this->getCompanies(),
            'branches' => $this->getBranches($companyId),
        );
    }

    public function buildSummary(array $roles, array $users, array $modules): array
    {
        $permissionActions = 0;
        $matrixGrants = 0;
        $systemRoles = 0;
        $customRoles = 0;

        foreach ($modules as $module) {
            foreach ((array) ($module['permissions'] ?? array()) as $permission) {
                $permissionActions++;
                foreach ((array) ($permission['roles'] ?? array()) as $isAllowed) {
                    if ($isAllowed) {
                        $matrixGrants++;
                    }
                }
            }
        }

        foreach ($roles as $role) {
            if ((int) ($role['is_system'] ?? 0) === 1) {
                $systemRoles++;
            } else {
                $customRoles++;
            }
        }

        $activeUsers = 0;
        $assignedUsers = 0;

        foreach ($users as $user) {
            if (strtolower((string) ($user['status'] ?? 'active')) === 'active') {
                $activeUsers++;
            }

            if (!empty($user['role_ids_array'])) {
                $assignedUsers++;
            }
        }

        $catalog = new FinancePermissionsCatalogModel();

        return array(
            'active_roles' => count($roles),
            'system_roles' => $systemRoles,
            'custom_roles' => $customRoles,
            'permission_keys' => $permissionActions,
            'finance_modules' => count($modules),
            'company_users' => count($users),
            'active_users' => $activeUsers,
            'assigned_users' => $assignedUsers,
            'unassigned_users' => max(0, count($users) - $assignedUsers),
            'matrix_grants' => $matrixGrants,
            'catalog_modules' => $catalog->getCatalogModuleCount(),
        );
    }

    public function getDefaultCompanyId(): int
    {
        try {
            $db = $this->financeDb();

            if (!$db->tableExists('finance_companies')) {
                return 1;
            }

            $row = $db->table('finance_companies')
                ->select('id')
                ->where('status', 'active')
                ->orderBy('id', 'ASC')
                ->get()
                ->getRowArray();

            return (int) ($row['id'] ?? 1);
        } catch (\Throwable $e) {
            return 1;
        }
    }

    public function getCompanies(): array
    {
        $db = $this->financeDb();

        return $db->table('finance_companies')
            ->select('id, company_code, company_name, status')
            ->orderBy('company_name', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getBranches(int $companyId): array
    {
        $db = $this->financeDb();

        return $db->table('finance_branches')
            ->select('id, company_id, branch_code, branch_name, status')
            ->where('company_id', $companyId)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getSummary(int $companyId): array
    {
        return $this->buildSummary(
            $this->getRoles($companyId),
            $this->getUsers($companyId),
            $this->getPermissionModules($companyId)
        );
    }

    public function getRoles(int $companyId): array
    {
        $db = $this->financeDb();

        $select = 'fr.id, fr.role_key, fr.role_name, fr.description, fr.is_system, fr.status, '
            . 'COUNT(DISTINCT fur.user_id) AS user_count, '
            . 'COUNT(DISTINCT CASE WHEN frp.is_allowed = 1 THEN frp.permission_id END) AS permission_count';
        if ($db->fieldExists('company_id', 'finance_roles')) {
            $select = 'fr.id, fr.company_id, fr.role_key, fr.role_name, fr.description, fr.is_system, fr.status, '
                . 'COUNT(DISTINCT fur.user_id) AS user_count, '
                . 'COUNT(DISTINCT CASE WHEN frp.is_allowed = 1 THEN frp.permission_id END) AS permission_count';
        } elseif ($db->fieldExists('factor_brand_id', 'finance_roles')) {
            $select = 'fr.id, fr.factor_brand_id, fr.role_key, fr.role_name, fr.description, fr.is_system, fr.status, '
                . 'COUNT(DISTINCT fur.user_id) AS user_count, '
                . 'COUNT(DISTINCT CASE WHEN frp.is_allowed = 1 THEN frp.permission_id END) AS permission_count';
        }

        $builder = $db->table('finance_roles fr')
            ->select($select, false)
            ->join('finance_user_roles fur', 'fur.role_id = fr.id AND fur.status = "active"', 'left')
            ->join('finance_role_permissions frp', 'frp.role_id = fr.id AND frp.is_allowed = 1', 'left');

        if ($db->fieldExists('factor_brand_id', 'finance_roles') && !$db->fieldExists('company_id', 'finance_roles')) {
            $factorBrand = '';
            try {
                $map = (new FinanceTenantFactorMapModel())->findByLocalCompany($companyId, $companyId, 0);
                $factorBrand = strtoupper(trim((string) ($map['factor_brand_id'] ?? '')));
            } catch (\Throwable $e) {
            }
            if ($factorBrand === '') {
                return array();
            }
            $builder->where('fr.factor_brand_id', $factorBrand);
        } else {
            $builder->where('fr.company_id', $companyId);
        }

        $rows = $builder
            ->where('fr.status', 'active')
            ->groupBy('fr.id')
            ->orderBy('fr.is_system', 'DESC')
            ->orderBy('fr.role_name', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($rows as $index => $row) {
            $rows[$index]['id'] = (int) ($row['id'] ?? 0);
            $rows[$index]['company_id'] = (int) ($row['company_id'] ?? $companyId);
            $rows[$index]['is_system'] = (int) ($row['is_system'] ?? 0);
            $rows[$index]['user_count'] = (int) ($row['user_count'] ?? 0);
            $rows[$index]['permission_count'] = (int) ($row['permission_count'] ?? 0);
        }

        return $rows;
    }

    public function getPermissionModules(int $companyId): array
    {
        $db = $this->financeDb();

        $catalog = new FinancePermissionsCatalogModel();
        $catalogKeys = $catalog->getCatalogPermissionKeys();

        $builder = $db->table('finance_permissions')
            ->select('id, module_key, module_label, permission_key, permission_name, action_key, description, sort_order')
            ->where('status', 'active')
            ->orderBy('sort_order', 'ASC')
            ->orderBy('module_label', 'ASC')
            ->orderBy('action_key', 'ASC');

        if (!empty($catalogKeys)) {
            $builder->whereIn('permission_key', $catalogKeys);
        }

        $permissions = $builder->get()->getResultArray();

        $allowedQ = $db->table('finance_role_permissions')
            ->select('role_id, permission_id, is_allowed');
        if ($db->fieldExists('factor_brand_id', 'finance_role_permissions')
            && !$db->fieldExists('company_id', 'finance_role_permissions')) {
            $brand = $this->resolveFactorBrandFromCompany($companyId);
            if ($brand === '') {
                $allowedRows = array();
            } else {
                $allowedRows = $allowedQ->where('factor_brand_id', $brand)->get()->getResultArray();
            }
        } else {
            $allowedRows = $allowedQ->where('company_id', $companyId)->get()->getResultArray();
        }

        $allowed = array();
        foreach ($allowedRows as $row) {
            $roleId = (int) ($row['role_id'] ?? 0);
            $permissionId = (int) ($row['permission_id'] ?? 0);
            $allowed[$roleId . ':' . $permissionId] = (int) ($row['is_allowed'] ?? 0) === 1;
        }

        $roles = $this->getRoles($companyId);
        $roleIds = array();
        foreach ($roles as $role) {
            $roleIds[] = (int) ($role['id'] ?? 0);
        }

        $modules = array();

        foreach ($permissions as $permission) {
            $moduleKey = (string) ($permission['module_key'] ?? 'other');

            if (!isset($modules[$moduleKey])) {
                $modules[$moduleKey] = array(
                    'module_key' => $moduleKey,
                    'module_label' => (string) ($permission['module_label'] ?? ucwords(str_replace('-', ' ', $moduleKey))),
                    'permissions' => array(),
                );
            }

            $permissionId = (int) ($permission['id'] ?? 0);
            $roleMap = array();

            foreach ($roleIds as $roleId) {
                $roleMap[(string) $roleId] = !empty($allowed[$roleId . ':' . $permissionId]);
            }

            $modules[$moduleKey]['permissions'][] = array(
                'id' => $permissionId,
                'module_key' => $moduleKey,
                'module_label' => (string) ($permission['module_label'] ?? ''),
                'permission_key' => (string) ($permission['permission_key'] ?? ''),
                'permission_name' => (string) ($permission['permission_name'] ?? ''),
                'action_key' => (string) ($permission['action_key'] ?? ''),
                'description' => (string) ($permission['description'] ?? ''),
                'roles' => $roleMap,
            );
        }

        return array_values($modules);
    }

    public function getUsers(int $companyId, int $branchId = 0): array
    {
        $db = $this->financeDb();

        $fieldMap = array();
        try {
            foreach ($db->getFieldNames('finance_users') as $field) {
                $fieldMap[strtolower((string) $field)] = true;
            }
        } catch (\Throwable $e) {
            $fieldMap = array();
        }
        $selectCols = array(
            'fu.id', 'fu.display_name',
            'fu.external_email', 'fu.work_email', 'fu.user_type', 'fu.can_login', 'fu.status', 'fu.last_login_at',
        );
        foreach (array('user_id', 'external_user_id', 'company_id', 'brand_id', 'branch_id', 'phone', 'department', 'designation', 'role_title', 'identity_status', 'invitation_status', 'first_login_at') as $optional) {
            if (!empty($fieldMap[$optional])) {
                $selectCols[] = 'fu.' . $optional;
            }
        }
        $select = implode(', ', $selectCols)
            . ', MAX(fb.branch_name) AS branch_name, '
            . 'GROUP_CONCAT(DISTINCT fr.role_name ORDER BY fr.role_name SEPARATOR ", ") AS role_names, '
            . 'GROUP_CONCAT(DISTINCT fr.id ORDER BY fr.role_name SEPARATOR ",") AS role_ids';

        $factorBrand = '';
        $factorBranch = '';
        try {
            $map = (new FinanceTenantFactorMapModel())->findByLocalCompany($companyId, $companyId, $branchId);
            $factorBrand = strtoupper(trim((string) ($map['brand_id'] ?? $map['factor_brand_id'] ?? '')));
            $factorBranch = trim((string) ($map['branch_id'] ?? $map['factor_branch_id'] ?? ''));
        } catch (\Throwable $e) {
            $factorBrand = '';
            $factorBranch = '';
        }

        $builder = $db->table('finance_users fu')->select($select, false);
        $branchJoin = 'fb.id = 0';
        if ($db->tableExists('finance_branches') && !empty($fieldMap['branch_id'])) {
            if ($db->fieldExists('factor_branch_id', 'finance_branches')) {
                $branchJoin = 'fb.factor_branch_id = fu.branch_id';
            } elseif ($db->fieldExists('branch_id', 'finance_branches')) {
                $branchJoin = 'fb.branch_id = fu.branch_id';
            }
        }
        $builder->join('finance_branches fb', $branchJoin, 'left');

        $rolesUseFactor = $db->fieldExists('brand_id', 'finance_user_roles') && !$db->fieldExists('company_id', 'finance_user_roles');
        if ($rolesUseFactor && $factorBrand !== '') {
            $builder->join('finance_user_roles fur', 'fur.user_id = fu.id AND fur.brand_id = fu.brand_id AND fur.status = "active"', 'left')
                ->join('finance_roles fr', 'fr.id = fur.role_id AND fr.status = "active"', 'left')
                ->where('fu.brand_id', $factorBrand);
        } elseif (!empty($fieldMap['company_id'])) {
            $builder->join('finance_user_roles fur', 'fur.user_id = fu.id AND fur.company_id = fu.company_id AND fur.status = "active"', 'left')
                ->join('finance_roles fr', 'fr.id = fur.role_id AND fr.status = "active"', 'left')
                ->where('fu.company_id', $companyId);
        } else {
            $builder->join('finance_user_roles fur', 'fur.user_id = fu.id AND fur.status = "active"', 'left')
                ->join('finance_roles fr', 'fr.id = fur.role_id AND fr.status = "active"', 'left');
            if ($factorBrand !== '' && !empty($fieldMap['brand_id'])) {
                $builder->where('fu.brand_id', $factorBrand);
            }
        }

        if ($this->financeUsersHasDeletedAt()) {
            $builder->where('fu.deleted_at', null);
        }

        if ($factorBranch !== '' && !empty($fieldMap['branch_id'])) {
            $builder->groupStart()
                ->where('fu.branch_id', $factorBranch)
                ->orWhere('fu.branch_id', null)
                ->orWhere('fu.branch_id', '')
                ->groupEnd();
        }

        $rows = $builder
            ->groupBy('fu.id')
            ->orderBy('fu.status', 'ASC')
            ->orderBy('fu.display_name', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($rows as $index => $row) {
            $rows[$index]['id'] = (int) ($row['id'] ?? 0);
            $rows[$index]['user_id'] = (int) ($row['user_id'] ?? 0);
            $rows[$index]['external_user_id'] = (int) ($row['external_user_id'] ?? 0);
            if ($rows[$index]['external_user_id'] <= 0) {
                $rows[$index]['external_user_id'] = $rows[$index]['user_id'];
            }
            $rows[$index]['company_id'] = (int) ($row['company_id'] ?? 0);
            $rows[$index]['branch_id'] = (int) ($row['branch_id'] ?? 0);
            $rows[$index]['can_login'] = (int) ($row['can_login'] ?? 0);
            $rows[$index]['role_ids_array'] = $this->csvIds((string) ($row['role_ids'] ?? ''));
        }

        return $rows;
    }

    private function csvIds(string $csv): array
    {
        $parts = array_filter(array_map('trim', explode(',', $csv)));
        $ids = array();

        foreach ($parts as $part) {
            $id = (int) $part;
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    public function saveRole(int $companyId, array $payload, int $roleId = 0): array
    {
        $db = $this->financeDb();

        $roleName = trim((string) ($payload['role_name'] ?? ''));
        $description = trim((string) ($payload['description'] ?? ''));
        $status = trim((string) ($payload['status'] ?? 'active'));

        if ($roleName === '') {
            return array('success' => false, 'message' => 'Role name is required.', 'id' => $roleId);
        }

        if (!in_array($status, array('active', 'inactive'), true)) {
            $status = 'active';
        }

        $roleKey = $this->makeRoleKey((string) ($payload['role_key'] ?? $roleName));
        $department = trim((string) ($payload['department'] ?? ''));

        $updateData = array(
            'role_name' => $roleName,
            'description' => $description,
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        );
        if ($this->hasFinanceRolesDepartmentColumn()) {
            $updateData['department'] = $department !== '' ? $department : null;
        }

        $useFactor = $db->fieldExists('factor_brand_id', 'finance_roles') && !$db->fieldExists('company_id', 'finance_roles');
        $factorBrand = $useFactor ? $this->resolveFactorBrandFromCompany($companyId) : '';
        if ($useFactor && $factorBrand === '') {
            return array('success' => false, 'message' => 'Factor brand mapping required for this company.', 'id' => $roleId);
        }

        if ($roleId > 0) {
            $existingQ = $db->table('finance_roles')->where('id', $roleId);
            if ($useFactor) {
                $existingQ->where('factor_brand_id', $factorBrand);
            } else {
                $existingQ->where('company_id', $companyId);
            }
            $existing = $existingQ->get()->getRowArray();

            if (!is_array($existing)) {
                return array('success' => false, 'message' => 'Role not found.', 'id' => $roleId);
            }

            $upd = $db->table('finance_roles')->where('id', $roleId);
            if ($useFactor) {
                $upd->where('factor_brand_id', $factorBrand);
            } else {
                $upd->where('company_id', $companyId);
            }
            $upd->update($updateData);

            return array('success' => true, 'message' => 'Role updated.', 'id' => $roleId);
        }

        $existsQ = $db->table('finance_roles')->where('role_key', $roleKey);
        if ($useFactor) {
            $existsQ->where('factor_brand_id', $factorBrand);
        } else {
            $existsQ->where('company_id', $companyId);
        }
        $exists = $existsQ->countAllResults();

        if ($exists > 0) {
            return array('success' => false, 'message' => 'Role already exists for this company. Choose a different role name.', 'id' => 0);
        }

        $insertData = array(
            'role_key' => $roleKey,
            'role_name' => $roleName,
            'description' => $description,
            'is_system' => 0,
            'status' => $status,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        );
        if ($useFactor) {
            $insertData['factor_brand_id'] = $factorBrand;
        } else {
            $insertData['company_id'] = $companyId;
        }
        if ($this->hasFinanceRolesDepartmentColumn()) {
            $insertData['department'] = $department !== '' ? $department : null;
        }

        try {
            $db->table('finance_roles')->insert($insertData);
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'Role could not be created: ' . $e->getMessage(), 'id' => 0);
        }

        $newId = (int) $db->insertID();
        if ($newId <= 0) {
            return array('success' => false, 'message' => 'Role insert did not return an id. Check finance_roles table.', 'id' => 0);
        }

        $dashboardViewId = $this->getPermissionIdByKey('dashboard.view');
        if ($dashboardViewId > 0) {
            $this->setRolePermission($companyId, $newId, $dashboardViewId, true);
        }

        return array('success' => true, 'message' => 'Role created.', 'id' => $newId);
    }

    private function hasFinanceRolesDepartmentColumn(): bool
    {
        try {
            $fields = $this->financeDb()->getFieldNames('finance_roles');
            foreach ($fields as $field) {
                if (strcasecmp((string) $field, 'department') === 0) {
                    return true;
                }
            }
        } catch (\Throwable $e) {
            return false;
        }
        return false;
    }

    private function makeRoleKey(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9]+/', '_', $value);
        $value = trim((string) $value, '_');

        return $value !== '' ? $value : 'custom_role';
    }

    private function getPermissionIdByKey(string $permissionKey): int
    {
        $db = $this->financeDb();

        $row = $db->table('finance_permissions')
            ->select('id')
            ->where('permission_key', $permissionKey)
            ->get()
            ->getRowArray();

        return (int) ($row['id'] ?? 0);
    }

    public function setRolePermission(int $companyId, int $roleId, int $permissionId, bool $isAllowed): bool
    {
        if ($companyId <= 0 || $roleId <= 0 || $permissionId <= 0) {
            return false;
        }

        $db = $this->financeDb();
        $useFactor = $db->fieldExists('factor_brand_id', 'finance_roles') && !$db->fieldExists('company_id', 'finance_roles');
        $factorBrand = $useFactor ? $this->resolveFactorBrandFromCompany($companyId) : '';
        if ($useFactor && $factorBrand === '') {
            return false;
        }

        $roleQ = $db->table('finance_roles')->where('id', $roleId);
        if ($useFactor) {
            $roleQ->where('factor_brand_id', $factorBrand);
        } else {
            $roleQ->where('company_id', $companyId);
        }
        $roleExists = $roleQ->countAllResults();

        $permissionExists = $db->table('finance_permissions')
            ->where('id', $permissionId)
            ->where('status', 'active')
            ->countAllResults();

        if ($roleExists <= 0 || $permissionExists <= 0) {
            return false;
        }

        $existingQ = $db->table('finance_role_permissions')
            ->where('role_id', $roleId)
            ->where('permission_id', $permissionId);
        if ($useFactor && $db->fieldExists('factor_brand_id', 'finance_role_permissions')) {
            $existingQ->where('factor_brand_id', $factorBrand);
        } elseif ($db->fieldExists('company_id', 'finance_role_permissions')) {
            $existingQ->where('company_id', $companyId);
        }
        $existing = $existingQ->get()->getRowArray();

        if (is_array($existing)) {
            $db->table('finance_role_permissions')
                ->where('id', (int) $existing['id'])
                ->update(array(
                    'is_allowed' => $isAllowed ? 1 : 0,
                    'updated_at' => date('Y-m-d H:i:s'),
                ));
        } else {
            $insert = array(
                'role_id' => $roleId,
                'permission_id' => $permissionId,
                'is_allowed' => $isAllowed ? 1 : 0,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            );
            if ($useFactor && $db->fieldExists('factor_brand_id', 'finance_role_permissions')) {
                $insert['factor_brand_id'] = $factorBrand;
            } elseif ($db->fieldExists('company_id', 'finance_role_permissions')) {
                $insert['company_id'] = $companyId;
            }
            $db->table('finance_role_permissions')->insert($insert);
        }

        return true;
    }

    public function assignUserRole(int $companyId, int $branchId, int $userId, int $roleId): bool
    {
        if ($companyId <= 0 || $userId <= 0 || $roleId <= 0) {
            return false;
        }

        $db = $this->financeDb();
        $factorBrand = '';
        $factorBranch = '';
        try {
            $map = (new FinanceTenantFactorMapModel())->findByLocalCompany($companyId, $companyId, $branchId);
            $factorBrand = strtoupper(trim((string) ($map['brand_id'] ?? $map['factor_brand_id'] ?? '')));
            $factorBranch = trim((string) ($map['branch_id'] ?? $map['factor_branch_id'] ?? ''));
        } catch (\Throwable $e) {
        }

        $userQ = $db->table('finance_users')->where('id', $userId);
        if ($db->fieldExists('brand_id', 'finance_users') && !$db->fieldExists('company_id', 'finance_users')) {
            if ($factorBrand === '') {
                return false;
            }
            $userQ->where('brand_id', $factorBrand);
        } else {
            $userQ->where('company_id', $companyId);
        }
        $userExists = $userQ->countAllResults();

        $roleQ = $db->table('finance_roles')->where('id', $roleId);
        // finance_roles still BLOCKED with company_id + factor_brand_id
        if ($db->fieldExists('factor_brand_id', 'finance_roles') && !$db->fieldExists('company_id', 'finance_roles')) {
            if ($factorBrand === '') {
                return false;
            }
            $roleQ->where('factor_brand_id', $factorBrand);
        } elseif ($db->fieldExists('brand_id', 'finance_roles') && !$db->fieldExists('company_id', 'finance_roles')) {
            if ($factorBrand === '') {
                return false;
            }
            $roleQ->where('brand_id', $factorBrand);
        } else {
            $roleQ->where('company_id', $companyId);
        }
        $roleExists = $roleQ->countAllResults();

        if ($userExists <= 0 || $roleExists <= 0) {
            return false;
        }

        $del = $db->table('finance_user_roles')->where('user_id', $userId);
        if ($db->fieldExists('brand_id', 'finance_user_roles') && !$db->fieldExists('company_id', 'finance_user_roles')) {
            $del->where('brand_id', $factorBrand);
        } else {
            $del->where('company_id', $companyId);
        }
        $del->delete();

        $insert = array(
            'user_id' => $userId,
            'role_id' => $roleId,
            'status' => 'active',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        );
        if ($db->fieldExists('brand_id', 'finance_user_roles')) {
            $insert['brand_id'] = $factorBrand;
        }
        if ($db->fieldExists('branch_id', 'finance_user_roles') && $factorBranch !== '') {
            $insert['branch_id'] = $factorBranch;
        }
        if ($db->fieldExists('company_id', 'finance_user_roles')) {
            $insert['company_id'] = $companyId;
        }
        $db->table('finance_user_roles')->insert($insert);

        return true;
    }

    public function deleteRole(int $companyId, int $roleId): array
    {
        if ($companyId <= 0 || $roleId <= 0) {
            return array('success' => false, 'message' => 'Invalid role.');
        }

        $db = $this->financeDb();
        $useFactor = $db->fieldExists('factor_brand_id', 'finance_roles') && !$db->fieldExists('company_id', 'finance_roles');
        $factorBrand = $useFactor ? $this->resolveFactorBrandFromCompany($companyId) : '';
        if ($useFactor && $factorBrand === '') {
            return array('success' => false, 'message' => 'Factor brand mapping required.');
        }

        $roleQ = $db->table('finance_roles')->where('id', $roleId);
        if ($useFactor) {
            $roleQ->where('factor_brand_id', $factorBrand);
        } else {
            $roleQ->where('company_id', $companyId);
        }
        $role = $roleQ->get()->getRowArray();

        if (!is_array($role)) {
            return array('success' => false, 'message' => 'Role not found.');
        }

        if ((int) ($role['is_system'] ?? 0) === 1) {
            return array('success' => false, 'message' => 'System roles cannot be deleted.');
        }

        $assignedQ = $db->table('finance_user_roles')->where('role_id', $roleId);
        if ($db->fieldExists('brand_id', 'finance_user_roles') && !$db->fieldExists('company_id', 'finance_user_roles')) {
            $assignedQ->where('factor_brand_id', $factorBrand);
        } else {
            $assignedQ->where('company_id', $companyId);
        }
        $assignedUsers = $assignedQ->countAllResults();

        if ($assignedUsers > 0) {
            return array('success' => false, 'message' => 'Remove users from this role before deleting it.');
        }

        $permDel = $db->table('finance_role_permissions')->where('role_id', $roleId);
        if ($db->fieldExists('factor_brand_id', 'finance_role_permissions') && !$db->fieldExists('company_id', 'finance_role_permissions')) {
            $permDel->where('factor_brand_id', $factorBrand);
        } elseif ($db->fieldExists('company_id', 'finance_role_permissions')) {
            $permDel->where('company_id', $companyId);
        }
        $permDel->delete();

        $roleDel = $db->table('finance_roles')->where('id', $roleId);
        if ($useFactor) {
            $roleDel->where('factor_brand_id', $factorBrand);
        } else {
            $roleDel->where('company_id', $companyId);
        }
        $roleDel->delete();

        return array('success' => true, 'message' => 'Role deleted.');
    }

    private function financeUsersHasDeletedAt(): bool
    {
        try {
            foreach ($this->financeDb()->getFieldNames('finance_users') as $field) {
                if (strcasecmp((string) $field, 'deleted_at') === 0) {
                    return true;
                }
            }
        } catch (\Throwable $e) {
            return false;
        }
        return false;
    }
}
