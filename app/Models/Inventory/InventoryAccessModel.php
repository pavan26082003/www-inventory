<?php

namespace App\Models\Inventory;

use Config\Database;

/**
 * InventoryAccessModel
 *
 * Factor-based access control data source for the Inventory module.
 * Factor user id is the authenticated identity — no erp_users mirror required.
 * PHP 7.4.33 compatible.
 */
class InventoryAccessModel
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Inventory_Database::ci();
    }

    public function dashboard(array $context): array
    {
        $brandId = $this->canonicalBrandKey($context);
        $branchId = $this->contextBranch($context);

        $roles = $this->getRoles($brandId);
        $permissions = $this->getPermissions();
        $rolePermissionMap = $this->getRolePermissionMap(array_column($roles, 'id'));
        $users = $this->getUsers($brandId, $branchId, $context);
        $userAccess = $this->getUserAccess($brandId, $branchId, $context);

        return array(
            'meta' => array(
                'access_version' => 'inventory_access_v2_factor',
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'scope_label' => 'Inventory module access',
                'generated_at' => date('Y-m-d H:i:s'),
            ),
            'summary' => array(
                'active_users' => $this->countActiveAssignments($userAccess),
                'available_users' => count($users),
                'roles' => count($roles),
                'permissions' => count($permissions),
                'active_assignments' => $this->countActiveAssignments($userAccess),
            ),
            'roles' => $roles,
            'permissions' => $permissions,
            'permission_sections' => $this->groupPermissions($permissions),
            'role_permissions' => $rolePermissionMap,
            'users' => $users,
            'user_access' => $userAccess,
            'directory' => $this->directoryUsers($brandId, $branchId),
            'access_levels' => $this->accessLevels(),
            'statuses' => $this->statuses(),
        );
    }

    public function saveRolePermissions(array $context, array $payload): array
    {
        $roleId = isset($payload['role_id']) ? (int) $payload['role_id'] : 0;
        if ($roleId <= 0) {
            throw new \InvalidArgumentException('Role is required.');
        }
        throw new \RuntimeException('Inventory permissions are now fixed by access level. Change the user access level instead.');
    }

    public function saveUserAccess(array $context, array $payload): array
    {
        $brandId = $this->canonicalBrandKey($context);
        $canonicalBrandId = $brandId;
        $defaultBranchId = $this->contextBranch($context);
        $actorId = $this->contextInt($context, 'user_id', 0);
        $targetUserId = isset($payload['user_id']) ? (int) $payload['user_id'] : 0;
        $branchId = \App\Services\ERP\FactorBranchId::normalize(isset($payload['branch_id']) ? $payload['branch_id'] : $defaultBranchId);
        $accessLevel = $this->safeEnum((string) ($payload['access_level'] ?? 'viewer'), array_keys($this->accessLevels()), 'viewer');
        $status = $this->safeEnum((string) ($payload['access_status'] ?? 'active'), array_keys($this->statuses()), 'active');

        if ($targetUserId <= 0) {
            throw new \InvalidArgumentException('User is required.');
        }
        if ($canonicalBrandId === '' || $branchId === '') {
            throw new \InvalidArgumentException('A Factor company and branch are required.');
        }
        // Access can only be delegated in the current authorized branch.
        if ($branchId !== $defaultBranchId) {
            throw new \InvalidArgumentException('Choose an authorized current branch before changing Inventory access.');
        }
        $grants = new \App\Services\Inventory\InventoryModuleGrantService();
        $oldGrant = $grants->allow($targetUserId, $canonicalBrandId, $branchId);
        $actor = $actorId > 0 ? $actorId : $targetUserId;

        if ($status === 'active') {
            $result = $grants->grant($actor, $targetUserId, $canonicalBrandId, $branchId, $accessLevel);
            if (empty($result['ok'])) {
                throw new \RuntimeException((string) ($result['message'] ?? 'Unable to grant Inventory access.'));
            }
        } else {
            $result = $grants->revoke($actor, $targetUserId, $canonicalBrandId, $branchId);
            if (empty($result['ok'])) {
                throw new \RuntimeException((string) ($result['message'] ?? 'Unable to revoke Inventory access.'));
            }
        }

        // The grant row in user_module_access is the Inventory entry record.
        $this->writeAudit($brandId, $branchId, $actorId, 'inventory.access.module_grant.updated', 'factor.user_module_access', $targetUserId, $oldGrant ?: array(), array(
            'user_id' => $targetUserId,
            'access_status' => $status,
            'requested_access_level' => $accessLevel,
            'branch_id' => $branchId,
            'modules' => isset($result['modules']) ? $result['modules'] : array(),
        ));

        return $this->dashboard($context);
    }

    public function contextOptions(array $context): array
    {
        $userId = $this->contextInt($context, 'user_id', 0);
        $brandId = $this->canonicalBrandKey($context);
        $branchId = $this->contextBranch($context);
        $contexts = $this->getAllowedContexts($userId);

        return array(
            'meta' => array(
                'version' => 'inventory_context_options_v1',
                'user_id' => $userId,
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'generated_at' => date('Y-m-d H:i:s'),
            ),
            'brands' => $this->groupContextBrands($contexts, $brandId),
            'branches' => $this->groupContextBranches($contexts, $brandId, $branchId),
            'contexts' => $contexts,
        );
    }

    public function myProfile(array $context): array
    {
        $userId = $this->contextInt($context, 'user_id', 0);
        if ($userId <= 0) {
            throw new \InvalidArgumentException('User context is required.');
        }

        $user = $this->loadFactorProfile($userId);
        if (empty($user)) {
            throw new \RuntimeException('Factor user profile was not found.');
        }

        $firstName = (string) ($user['first_name'] ?? '');
        $lastName = (string) ($user['last_name'] ?? '');
        $displayName = (string) ($user['display_name'] ?? '');
        if ($displayName === '') {
            $displayName = trim($firstName . ' ' . $lastName);
        }
        if ($displayName === '') {
            $displayName = (string) ($user['email'] ?? ('User #' . $userId));
        }
        $phone = (string) ($user['phone'] ?? '');
        $photoPath = (string) ($user['profile_photo_path'] ?? '');

        $brandId = $this->canonicalBrandKey($context);
        $branchId = $this->contextBranch($context);

        return array(
            'meta' => array(
                'profile_version' => 'inventory_profile_v2_factor',
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'identity_source' => 'factor',
                'profile_managed_externally' => 1,
                'generated_at' => date('Y-m-d H:i:s'),
            ),
            'user' => array(
                'id' => $userId,
                'factor_user_id' => $userId,
                'display_name' => $displayName,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => (string) ($user['email'] ?? ''),
                'external_email' => (string) ($user['email'] ?? ''),
                'phone' => $phone,
                'profile_photo_path' => $photoPath,
                'profile_photo_url' => $this->publicFileUrl($photoPath),
                'user_type' => 'employee',
                'status' => (string) ($user['status'] ?? 'active'),
                'identity_status' => (string) ($user['identity_status'] ?? 'registered'),
                'login_status' => (string) ($user['login_status'] ?? ''),
                'email_verified' => !empty($user['email_verified']) ? 1 : 0,
                'job_title' => (string) ($user['job_title'] ?? ''),
                'last_seen_at' => '',
                'last_synced_at' => '',
            ),
            'current_context' => $context,
            'context_options' => $this->contextOptions($context),
            'roles' => $this->getUserRolesForProfile($context, $userId),
        );
    }

    public function saveMyProfile(array $context, array $payload): array
    {
        throw new \DomainException('Identity details are managed in Factor. Update the Factor account and reload Inventory.');
    }

    public function companyBranches(array $context): array
    {
        $brandId = $this->canonicalBrandKey($context);
        $branchId = trim((string) ($context['branch_id'] ?? ''));
        $userId = $this->contextInt($context, 'user_id', 0);
        $level = strtolower((string) ($context['access_level'] ?? 'viewer'));
        $permissions = isset($context['permissions']) && is_array($context['permissions']) ? $context['permissions'] : array();
        $canManage = false;
        $contexts = $this->getAllowedContexts($userId);

        if (!$this->isAllowedContext($contexts, $brandId, $branchId)) {
            throw new \RuntimeException('Selected company context is not assigned to this user.');
        }

        $organization = new \App\Services\ERP\ErpOrganizationService();
        $company = $organization->getCompany($userId, $this->canonicalBrandKey($context));
        if (empty($company['ok'])) {
            throw new \RuntimeException((string) ($company['error']['message'] ?? 'Current company was not found.'));
        }
        $listed = $organization->listBranches($userId, $this->canonicalBrandKey($context));
        if (empty($listed['ok'])) {
            throw new \RuntimeException((string) ($listed['error']['message'] ?? 'Factor branches could not be loaded.'));
        }
        $brand = array(
            'id' => $brandId,
            'brand_name' => (string) ($company['data']['name'] ?? ''),
            'brand_code' => (string) ($company['data']['brand_code'] ?? ''),
            'city' => (string) ($company['data']['city'] ?? ''),
            'state' => (string) ($company['data']['state'] ?? ''),
            'country' => (string) ($company['data']['country'] ?? ''),
            'status' => (string) ($company['data']['status'] ?? ''),
        );
        $branches = array();
        foreach ((array) $listed['data'] as $branch) {
            $branches[] = array(
                'id' => (string) ($branch['branch_id'] ?? ''),
                'brand_id' => $brandId,
                'branch_name' => (string) ($branch['branch_name'] ?? ''),
                'branch_code' => (string) ($branch['branch_code'] ?? ''),
                'city' => (string) ($branch['city'] ?? ''),
                'state' => (string) ($branch['state'] ?? ''),
                'is_head_office' => !empty($branch['is_head_office']) ? 1 : 0,
                'status' => (string) ($branch['status'] ?? ''),
            );
        }

        $userCount = count($this->getUserAccess($brandId, $branchId !== '' ? $branchId : $this->contextBranch($context)));

        return array(
            'meta' => array(
                'company_version' => 'inventory_company_access_v3_factor',
                'user_id' => $userId,
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'can_manage_company' => $canManage ? 1 : 0,
                'generated_at' => date('Y-m-d H:i:s'),
            ),
            'summary' => array(
                'assigned_contexts' => count($contexts),
                'branches' => count($branches),
                'active_branches' => count(array_filter($branches, function ($row) { return ($row['status'] ?? '') === 'active'; })),
                'assigned_users' => (int) $userCount,
            ),
            'current_brand' => $this->normalizeBrandRow($brand),
            'current_branch_id' => $branchId,
            'branches' => array_map(array($this, 'normalizeBranchRow'), $branches),
            'contexts' => $contexts,
            'context_options' => $this->contextOptions($context),
            'can_manage_company' => $canManage ? 1 : 0,
        );
    }

    public function saveBrand(array $context, array $payload): array
    {
        throw new \DomainException('Companies are managed in Factor Control Center.');
    }

    public function saveBranch(array $context, array $payload): array
    {
        throw new \DomainException('Branches are managed in Factor Control Center.');
    }


    public function saveCompanyLogoPath(array $context, string $relativePath): array
    {
        throw new \DomainException('Company branding is managed in Factor Control Center.');
    }

    public function saveProfilePhotoPath(array $context, string $relativePath): array
    {
        throw new \DomainException('Profile photos are managed in Factor. Update the Factor account and reload Inventory.');
    }

    public function switchContext(array $context, array $payload): array
    {
        $userId = $this->contextInt($context, 'user_id', 0);
        $brandId = \App\Services\ERP\CanonicalBrandId::grantBrandKey($payload['brand_id'] ?? '');
        $branchId = \App\Services\ERP\FactorBranchId::normalize($payload['branch_id'] ?? '');
        $contexts = $this->getAllowedContexts($userId);

        foreach ($contexts as $ctx) {
            $ctxBrand = \App\Services\ERP\CanonicalBrandId::grantBrandKey($ctx['canonical_brand_id'] ?? ($ctx['brand_id'] ?? ''));
            if ($ctxBrand === $brandId && $brandId !== '' && (string) ($ctx['branch_id'] ?? '') === $branchId && $branchId !== '') {
                return array(
                    'selected' => $ctx,
                    'contexts' => $contexts,
                );
            }
        }

        throw new \RuntimeException('You do not have Inventory access to the selected company and branch.');
    }

    protected function canManageCompanyInContext(string $accessLevel, array $permissions): bool
    {
        if (in_array($accessLevel, array('owner', 'admin'), true)) {
            return true;
        }
        if (in_array('inventory.*', $permissions, true)) {
            return true;
        }
        if (in_array('inventory.company.manage', $permissions, true)) {
            return true;
        }
        return false;
    }

    protected function isAllowedContext(array $contexts, string $brandId, $branchId): bool
    {
        $brandId = \App\Services\ERP\CanonicalBrandId::grantBrandKey($brandId);
        $branchId = trim((string) $branchId);
        foreach ($contexts as $ctx) {
            $ctxBrand = \App\Services\ERP\CanonicalBrandId::grantBrandKey($ctx['canonical_brand_id'] ?? ($ctx['brand_id'] ?? ''));
            if ($ctxBrand === $brandId && $brandId !== '' && trim((string) ($ctx['branch_id'] ?? '')) === $branchId) {
                return true;
            }
        }
        return false;
    }

    protected function getRoles(string $brandId): array
    {
        $roles = array();
        $id = 1;
        foreach ((new \App\Services\Inventory\InventoryOperationalRoleCatalog())->assignableRoles() as $role) {
            $roles[] = array(
                'id' => $id++,
                'brand_id' => $brandId,
                'module_key' => 'inventory',
                'role_key' => $role['key'],
                'role_name' => $role['label'],
                'description' => $role['description'],
                'factor_level' => $role['factor_level'],
                'is_system' => 1,
                'status' => 'active',
            );
        }

        return $roles;
    }

    protected function getPermissions(): array
    {
        $permissions = array();
        $id = 1;
        foreach ((new \App\Services\Inventory\InventoryOperationalRoleCatalog())->permissionCatalog() as $permission) {
            $key = (string) $permission['permission_key'];
            $permissions[] = array(
                'id' => $id++,
                'permission_key' => $key,
                'permission_name' => (string) $permission['permission_name'],
                'description' => (string) $permission['permission_name'],
                'section' => (string) $permission['section'],
                'action' => $this->permissionAction($key),
            );
        }

        return $permissions;
    }

    protected function getRolePermissionMap(array $roleIds): array
    {
        $catalog = new \App\Services\Inventory\InventoryOperationalRoleCatalog();
        $permissions = $this->getPermissions();
        $idByKey = array();
        foreach ($permissions as $permission) {
            $idByKey[(string) $permission['permission_key']] = (int) $permission['id'];
        }
        $map = array();
        foreach ($this->getRoles('') as $role) {
            $ids = array();
            foreach ($catalog->permissionsFor((string) $role['role_key']) as $key) {
                if (isset($idByKey[$key])) {
                    $ids[] = $idByKey[$key];
                }
            }
            $map[(int) $role['id']] = $ids;
        }

        return $map;
    }

    protected function getUsers(string $brandId, string $branchId, array $context = array()): array
    {
        $canonicalBrandId = \App\Services\ERP\CanonicalBrandId::grantBrandKey($brandId);
        if ($canonicalBrandId === '' || $branchId === '') {
            return array();
        }
        try {
            $rows = (new InventoryEmployeeModel())->listForScope($canonicalBrandId, $branchId);
        } catch (\Throwable $e) {
            return array();
        }
        $users = array();
        foreach ($rows as $row) {
            $factorUserId = (int) ($row['factor_user_id'] ?? 0);
            if ($factorUserId <= 0) {
                continue;
            }
            $name = trim((string) ($row['first_name'] ?? '') . ' ' . (string) ($row['last_name'] ?? ''));
            if ($name === '') {
                $name = (string) ($row['email'] ?? ('User #' . $factorUserId));
            }

            $users[] = array(
                'id' => $factorUserId,
                'display_name' => $name,
                'email' => (string) ($row['email'] ?? ''),
                'phone' => (string) ($row['mobile'] ?? ''),
                'user_type' => 'employee',
                'status' => (string) ($row['status'] ?? 'active'),
                'last_seen_at' => '',
            );
        }

        $actor = $this->contextActorAccessRow($context, $canonicalBrandId, $branchId);
        if (!empty($actor)) {
            $found = false;
            foreach ($users as $row) {
                if ((int) ($row['id'] ?? 0) === (int) $actor['user_id']) {
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                $users[] = array(
                    'id' => (int) $actor['user_id'],
                    'display_name' => (string) $actor['display_name'],
                    'email' => (string) $actor['email'],
                    'phone' => (string) ($actor['phone'] ?? ''),
                    'user_type' => 'employee',
                    'status' => 'active',
                    'last_seen_at' => '',
                );
            }
        }

        return $users;
    }

    /**
     * Directory rows for role assignment, including people who are not enabled yet.
     *
     * @return array<int,array<string,mixed>>
     */
    protected function directoryUsers(string $brandId, string $branchId): array
    {
        $brandId = \App\Services\ERP\CanonicalBrandId::grantBrandKey($brandId);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($branchId);
        if ($brandId === '' || $branchId === '') {
            return array();
        }
        try {
            $rows = (new InventoryEmployeeModel())->listForScope($brandId, $branchId);
        } catch (\Throwable $e) {
            return array();
        }
        $catalog = new \App\Services\Inventory\InventoryOperationalRoleCatalog();
        $grants = new \App\Services\Inventory\InventoryModuleGrantService();
        $out = array();
        foreach ($rows as $row) {
            $factorUserId = (int) ($row['factor_user_id'] ?? 0);
            $localRoles = isset($row['roles']) && is_array($row['roles']) ? array_values($row['roles']) : array();
            $grant = $factorUserId > 0 ? $grants->allow($factorUserId, $brandId, $branchId) : array();
            $primary = $catalog->primaryRole($localRoles);
            $name = trim((string) ($row['first_name'] ?? '') . ' ' . (string) ($row['last_name'] ?? ''));
            if ($name === '') {
                $name = (string) ($row['email'] ?? ('User #' . (int) ($row['id'] ?? 0)));
            }
            $out[] = array(
                'employee_id' => (int) ($row['id'] ?? 0),
                'user_id' => $factorUserId,
                'display_name' => $name,
                'email' => (string) ($row['email'] ?? ''),
                'status' => (string) ($row['status'] ?? 'active'),
                'access_status' => (string) ($row['access_status'] ?? 'none'),
                'linked' => $factorUserId > 0,
                'access_level' => (string) ($grant['access_level'] ?? ''),
                'role_key' => $primary ? (string) $primary['key'] : '',
                'role_name' => $primary ? (string) $primary['label'] : '',
                'roles' => $localRoles,
            );
        }
        return $out;
    }

    protected function getUserAccess(string $brandId, $branchId, array $context = array()): array
    {
        $canonicalBrandId = \App\Services\ERP\CanonicalBrandId::grantBrandKey($brandId);
        if ($canonicalBrandId === '') {
            return array();
        }
        $branchId = \App\Services\ERP\FactorBranchId::normalize($branchId);
        if ($branchId === '') {
            return array();
        }
        try {
            $rows = (new InventoryEmployeeModel())->listForScope($canonicalBrandId, $branchId);
        } catch (\Throwable $e) {
            return array();
        }
        $access = array();
        foreach ($rows as $row) {
            if ((string) ($row['access_status'] ?? 'none') !== 'active') {
                continue;
            }
            $factorUserId = (int) ($row['factor_user_id'] ?? 0);
            if ($factorUserId <= 0) {
                continue;
            }
            $localRoles = isset($row['roles']) && is_array($row['roles']) ? $row['roles'] : array();
            $grant = (new \App\Services\Inventory\InventoryModuleGrantService())->allow($factorUserId, $canonicalBrandId, $branchId);
            $level = (string) ($grant['access_level'] ?? 'viewer');
            $primary = (new \App\Services\Inventory\InventoryOperationalRoleCatalog())->primaryRole($localRoles);
            $name = trim((string) ($row['first_name'] ?? '') . ' ' . (string) ($row['last_name'] ?? ''));
            if ($name === '') {
                $name = 'User #' . $factorUserId;
            }
            $access[] = array(
                'id' => (int) ($row['id'] ?? 0),
                'user_id' => $factorUserId,
                'display_name' => $name,
                'email' => (string) ($row['email'] ?? ''),
                'user_type' => 'employee',
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'access_status' => 'active',
                'access_level' => $level !== '' ? $level : 'viewer',
                'role_id' => $primary ? 0 : (array_search($level, array_keys($this->accessLevels()), true) + 1),
                'role_name' => $primary ? (string) $primary['label'] : (string) ($this->accessLevels()[$level] ?? 'Viewer'),
                'role_key' => $primary ? (string) $primary['key'] : ('inventory_' . $level),
                'updated_at' => (string) ($row['updated_at'] ?? $row['created_at'] ?? ''),
            );
        }

        $actor = $this->contextActorAccessRow($context, $canonicalBrandId, $branchId);
        if (!empty($actor)) {
            $found = false;
            foreach ($access as $row) {
                if ((int) ($row['user_id'] ?? 0) === (int) $actor['user_id']) {
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                $access[] = $actor;
            }
        }

        return $access;
    }

    protected function contextActorAccessRow(array $context, string $canonicalBrandId, string $branchId): array
    {
        $userId = $this->contextInt($context, 'user_id', 0);
        if ($userId <= 0 || $canonicalBrandId === '' || $branchId === '') {
            return array();
        }
        $grant = (new \App\Services\Inventory\InventoryModuleGrantService())
            ->allow($userId, $canonicalBrandId, $branchId);
        if (empty($grant)) {
            return array();
        }
        $profile = $this->loadFactorProfile($userId);
        $level = (string) ($grant['access_level'] ?? 'viewer');
        return array(
            'id' => 0,
            'user_id' => $userId,
            'display_name' => (string) ($profile['display_name'] ?? ('User #' . $userId)),
            'email' => (string) ($profile['email'] ?? ''),
            'phone' => (string) ($profile['phone'] ?? ''),
            'user_type' => 'employee',
            'brand_id' => $canonicalBrandId,
            'branch_id' => $branchId,
            'access_status' => 'active',
            'access_level' => $level,
            'role_id' => array_search($level, array_keys($this->accessLevels()), true) + 1,
            'role_name' => (string) ($this->accessLevels()[$level] ?? 'Viewer'),
            'role_key' => 'inventory_' . $level,
            'updated_at' => '',
        );
    }

    protected function groupPermissions(array $permissions): array
    {
        $sections = array();
        foreach ($permissions as $permission) {
            $section = (string) ($permission['section'] ?? 'Other');
            if (!isset($sections[$section])) {
                $sections[$section] = array(
                    'section' => $section,
                    'permissions' => array(),
                );
            }
            $sections[$section]['permissions'][] = $permission;
        }

        return array_values($sections);
    }

    protected function permissionSection(string $key): string
    {
        if (strpos($key, 'dashboard') !== false) {
            return 'Dashboard';
        }
        if (strpos($key, 'request') !== false) {
            return 'Requests';
        }
        if (strpos($key, 'master') !== false || strpos($key, 'items') !== false || strpos($key, 'categories') !== false || strpos($key, 'units') !== false || strpos($key, 'warehouse') !== false || strpos($key, 'opening_stock') !== false) {
            return 'Masters';
        }
        if (strpos($key, 'stock') !== false || strpos($key, 'transfer') !== false || strpos($key, 'adjustment') !== false) {
            return 'Stock Control';
        }
        if (strpos($key, 'planning') !== false || strpos($key, 'reorder') !== false || strpos($key, 'purchase') !== false) {
            return 'Planning';
        }
        if (strpos($key, 'tracking') !== false || strpos($key, 'qc') !== false) {
            return 'Tracking & QC';
        }
        if (strpos($key, 'logistics') !== false || strpos($key, 'gatepass') !== false || strpos($key, 'pod') !== false) {
            return 'Logistics';
        }
        if (strpos($key, 'reports') !== false || strpos($key, 'valuation') !== false) {
            return 'Reports';
        }
        if (strpos($key, 'settings') !== false || strpos($key, 'access') !== false || strpos($key, 'company') !== false) {
            return 'Settings';
        }
        return 'Other';
    }

    protected function permissionAction(string $key): string
    {
        $parts = explode('.', $key);
        $last = end($parts);
        return ucwords(str_replace(array('_', '-'), ' ', (string) $last));
    }

    protected function countActiveAssignments(array $access): int
    {
        $count = 0;
        foreach ($access as $row) {
            if (($row['access_status'] ?? '') === 'active') {
                $count += 1;
            }
        }
        return $count;
    }

    protected function accessLevels(): array
    {
        return array(
            'owner' => 'Owner',
            'admin' => 'Admin',
            'manager' => 'Manager',
            'operator' => 'Operator',
            'viewer' => 'Viewer',
            'restricted' => 'Restricted',
        );
    }

    protected function statuses(): array
    {
        return array(
            'active' => 'Active',
            'inactive' => 'Inactive',
            'suspended' => 'Suspended',
            'removed' => 'Removed',
        );
    }

    protected function safeEnum(string $value, array $allowed, string $fallback): string
    {
        return in_array($value, $allowed, true) ? $value : $fallback;
    }

    protected function contextInt(array $context, string $key, int $default = 0): int
    {
        return isset($context[$key]) ? (int) $context[$key] : $default;
    }

    /** Factor brand code. Numeric surrogate ids are mapped and are not stored. */
    protected function canonicalBrandKey(array $context): string
    {
        return \App\Services\ERP\CanonicalBrandId::grantBrandKey($context['canonical_brand_id'] ?? ($context['brand_id'] ?? ''));
    }

    protected function contextBranch(array $context)
    {
        return \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
    }

    protected function getAllowedContexts(int $userId): array
    {
        if ($userId <= 0) {
            return array();
        }

        return (new \App\Services\Inventory\InventoryModuleGrantService())->contexts($userId);
    }

    protected function groupContextBrands(array $contexts, string $currentBrandId): array
    {
        $currentBrandId = \App\Services\ERP\CanonicalBrandId::grantBrandKey($currentBrandId);
        $brands = array();
        foreach ($contexts as $ctx) {
            $id = \App\Services\ERP\CanonicalBrandId::grantBrandKey($ctx['canonical_brand_id'] ?? ($ctx['brand_id'] ?? ''));
            if ($id === '' || isset($brands[$id])) { continue; }
            $brands[$id] = array(
                'id' => $id,
                'brand_name' => (string) ($ctx['brand_name'] ?? $id),
                'brand_code' => (string) ($ctx['brand_code'] ?? $id),
                'logo_path' => (string) ($ctx['logo_path'] ?? ''),
                'logo_url' => (string) ($ctx['logo_url'] ?? ''),
                'is_current' => $id === $currentBrandId ? 1 : 0,
            );
        }
        return array_values($brands);
    }

    protected function groupContextBranches(array $contexts, string $currentBrandId, $currentBranchId): array
    {
        $currentBrandId = \App\Services\ERP\CanonicalBrandId::grantBrandKey($currentBrandId);
        $currentBranchId = \App\Services\ERP\FactorBranchId::normalize($currentBranchId);
        $branches = array();
        foreach ($contexts as $ctx) {
            $brandId = \App\Services\ERP\CanonicalBrandId::grantBrandKey($ctx['canonical_brand_id'] ?? ($ctx['brand_id'] ?? ''));
            $id = \App\Services\ERP\FactorBranchId::normalize($ctx['branch_id'] ?? '');
            if ($brandId !== $currentBrandId || $id === '' || isset($branches[$id])) { continue; }
            $branches[$id] = array(
                'id' => $id,
                'branch_name' => (string) ($ctx['branch_name'] ?? ('Branch #' . $id)),
                'branch_code' => (string) ($ctx['branch_code'] ?? ''),
                'access_level' => (string) ($ctx['access_level'] ?? 'viewer'),
                'is_current' => $id === $currentBranchId ? 1 : 0,
            );
        }
        return array_values($branches);
    }

    protected function publicFileUrl(string $path): string
    {
        $path = trim($path);
        if ($path === '') {
            return '';
        }

        if (preg_match('/^https?:\/\//i', $path)) {
            return $path;
        }

        if (function_exists('base_url')) {
            return base_url(ltrim($path, '/'));
        }

        return '/' . ltrim($path, '/');
    }

    protected function getUserRolesForProfile(array $context, int $userId): array
    {
        $brandId = $this->canonicalBrandKey($context);
        $branchId = $this->contextBranch($context);
        $local = array();
        try {
            $local = (new InventoryEmployeeModel())->activeRoleKeys($brandId, $branchId, $userId);
        } catch (\Throwable $e) {
            $local = array();
        }

        $roles = array();
        $labels = array(
            'warehouse_manager' => 'Warehouse Manager',
            'inventory_viewer' => 'Viewer',
        );
        foreach ($local as $roleKey) {
            $roles[] = array(
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'brand_name' => (string) ($context['brand_name'] ?? ''),
                'branch_name' => (string) ($context['branch_name'] ?? ''),
                'role_key' => (string) $roleKey,
                'role_name' => (string) ($labels[$roleKey] ?? ucwords(str_replace('_', ' ', (string) $roleKey))),
                'source' => 'inventory_local',
                'is_primary' => empty($roles) ? 1 : 0,
                'status' => 'active',
            );
        }

        if (empty($roles)) {
            $level = strtolower((string) ($context['access_level'] ?? 'viewer'));
            $roles[] = array(
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'brand_name' => (string) ($context['brand_name'] ?? ''),
                'branch_name' => (string) ($context['branch_name'] ?? ''),
                'role_key' => 'factor_' . $level,
                'role_name' => (string) ($this->accessLevels()[$level] ?? 'Viewer'),
                'source' => 'factor_access_level',
                'is_primary' => 1,
                'status' => 'active',
            );
        }
        return $roles;
    }

    protected function normalizeBrandRow(array $row): array
    {
        $logoPath = trim((string) ($row['logo_path'] ?? ''));
        $brandCode = (string) ($row['brand_code'] ?? '');
        if ($logoPath === '') {
            $logoPath = (new \App\Services\Inventory\InventoryFactorVisualService())->brandLogoPath($brandCode !== '' ? $brandCode : (string) ($row['id'] ?? ''));
        }
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'brand_name' => (string) ($row['brand_name'] ?? ''),
            'legal_name' => (string) ($row['legal_name'] ?? ''),
            'brand_code' => $brandCode,
            'logo_path' => $logoPath,
            'logo_url' => $this->publicFileUrl($logoPath),
            'email' => (string) ($row['email'] ?? ''),
            'phone' => (string) ($row['phone'] ?? ''),
            'website' => (string) ($row['website'] ?? ''),
            'industry' => (string) ($row['industry'] ?? ''),
            'address_line1' => (string) ($row['address_line1'] ?? ''),
            'address_line2' => (string) ($row['address_line2'] ?? ''),
            'city' => (string) ($row['city'] ?? ''),
            'state' => (string) ($row['state'] ?? ''),
            'country' => (string) ($row['country'] ?? 'India'),
            'pincode' => (string) ($row['pincode'] ?? ''),
            'timezone' => (string) ($row['timezone'] ?? 'Asia/Kolkata'),
            'status' => (string) ($row['status'] ?? 'active'),
        );
    }

    protected function normalizeBranchRow(array $row): array
    {
        return array(
            'id' => (string) ($row['id'] ?? ''),
            'brand_id' => \App\Services\ERP\CanonicalBrandId::grantBrandKey($row['brand_id'] ?? ''),
            'branch_name' => (string) ($row['branch_name'] ?? ''),
            'branch_code' => (string) ($row['branch_code'] ?? ''),
            'email' => (string) ($row['email'] ?? ''),
            'phone' => (string) ($row['phone'] ?? ''),
            'address_line1' => (string) ($row['address_line1'] ?? ''),
            'address_line2' => (string) ($row['address_line2'] ?? ''),
            'city' => (string) ($row['city'] ?? ''),
            'state' => (string) ($row['state'] ?? ''),
            'country' => (string) ($row['country'] ?? 'India'),
            'pincode' => (string) ($row['pincode'] ?? ''),
            'timezone' => (string) ($row['timezone'] ?? 'Asia/Kolkata'),
            'is_head_office' => (int) ($row['is_head_office'] ?? 0),
            'status' => (string) ($row['status'] ?? 'active'),
        );
    }

    protected function writeAudit(string $brandId, $branchId, int $userId, string $actionKey, string $recordTable, $recordId, array $oldData, array $newData): void
    {
        try {
            if (method_exists($this->db, 'tableExists') && !$this->db->tableExists('inventory_audit_logs')) {
                return;
            }

            $this->db->table('inventory_audit_logs')->insert(array(
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'module_key' => 'inventory',
                'user_id' => $userId > 0 ? $userId : null,
                'action_key' => $actionKey,
                'record_table' => $recordTable,
                'record_id' => is_numeric($recordId) && (int) $recordId > 0 ? (int) $recordId : null,
                'old_data_json' => json_encode($oldData),
                'new_data_json' => json_encode($newData),
                'ip_address' => isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : null,
                'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? substr((string) $_SERVER['HTTP_USER_AGENT'], 0, 500) : null,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) {
            // Audit must not block access management.
        }
    }

    protected function resolveErpConnection()
    {
        /*
         * Prefer erp_db for shared ERP operational tables (requests, permissions, audit).
         * Factor identity is authoritative — erp_users is not required.
         */
        foreach (array('erp_db', 'erp', 'core', 'default') as $group) {
            try {
                $db = Database::connect($group);

                if ($this->isValidErpAccessConnection($db)) {
                    return $db;
                }
            } catch (\Throwable $e) {
                // Try next configured group.
            }
        }

        try {
            $config = config('Database');
            $defaultGroup = isset($config->defaultGroup) ? $config->defaultGroup : 'default';
            $base = isset($config->{$defaultGroup}) ? $config->{$defaultGroup} : null;

            if (is_array($base)) {
                $base['database'] = 'erp_db';
                $db = Database::connect($base);

                if ($this->isValidErpAccessConnection($db)) {
                    return $db;
                }
            }
        } catch (\Throwable $e) {
            // Fall through to default connection.
        }

        return Database::connect();
    }

    protected function isValidErpAccessConnection($db): bool
    {
        try {
            if (!method_exists($db, 'tableExists')) {
                return false;
            }
            return $db->tableExists('erp_requests')
                || $db->tableExists('erp_permissions')
                || $db->tableExists('erp_audit_logs');
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * @return array<string,mixed>
     */
    protected function loadFactorProfile(int $userId): array
    {
        if ($userId <= 0) {
            return array();
        }
        try {
            $row = (new \App\Services\Factor\FactorIdentityVerificationService())->lookup($userId, '');
            if (empty($row['exists']) || empty($row['id'])) {
                return array();
            }
            $row['profile_photo_path'] = (new \App\Services\Inventory\InventoryFactorVisualService())->userPhotoPath($userId);
            return $row;
        } catch (\Throwable $e) {
            return array();
        }
    }

}
