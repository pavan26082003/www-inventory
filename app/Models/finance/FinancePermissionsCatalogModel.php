<?php

namespace App\Models\finance;

/**
 * FinancePermissionsCatalogModel
 *
 * Installs and seeds finance_roles, finance_permissions, finance_role_permissions
 * so Roles & Permissions changes apply across the whole FinCore ERP.
 *
 * PHP 7.4.33 compatible.
 */
class FinancePermissionsCatalogModel extends FinanceBaseModel
{
    public function ensureInstalled(int $companyId = 1): bool
    {
        try {
            $this->createTablesIfMissing();
            $this->seedPermissions();
            $this->reconcilePermissions();
            $this->seedSystemRoles($companyId > 0 ? $companyId : 1);
            $this->reconcileLegacyModuleRoles($companyId > 0 ? $companyId : 1);
            $this->revokeAccountantDisallowedGrants($companyId > 0 ? $companyId : 1);

            return true;
        } catch (\Throwable $e) {
            log_message('error', 'Finance permissions install failed: ' . $e->getMessage());
            return false;
        }
    }

    public function createTablesIfMissing(): void
    {
        $db = $this->financeDb();

        if (!$db->tableExists('finance_roles')) {
            $db->query("CREATE TABLE IF NOT EXISTS `finance_roles` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `company_id` INT UNSIGNED NOT NULL,
                `role_key` VARCHAR(80) NOT NULL,
                `role_name` VARCHAR(120) NOT NULL,
                `description` VARCHAR(255) DEFAULT NULL,
                `is_system` TINYINT(1) NOT NULL DEFAULT 0,
                `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
                `created_at` DATETIME DEFAULT NULL,
                `updated_at` DATETIME DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_fin_roles_company_key` (`company_id`, `role_key`),
                KEY `idx_fin_roles_company` (`company_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }

        if (!$db->tableExists('finance_permissions')) {
            $db->query("CREATE TABLE IF NOT EXISTS `finance_permissions` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `module_key` VARCHAR(80) NOT NULL,
                `module_label` VARCHAR(120) NOT NULL,
                `permission_key` VARCHAR(120) NOT NULL,
                `permission_name` VARCHAR(160) NOT NULL,
                `action_key` VARCHAR(40) NOT NULL,
                `description` VARCHAR(255) DEFAULT NULL,
                `sort_order` INT NOT NULL DEFAULT 0,
                `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
                `created_at` DATETIME DEFAULT NULL,
                `updated_at` DATETIME DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_fin_permissions_key` (`permission_key`),
                KEY `idx_fin_permissions_module` (`module_key`, `action_key`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }

        if (!$db->tableExists('finance_role_permissions')) {
            $db->query("CREATE TABLE IF NOT EXISTS `finance_role_permissions` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `company_id` INT UNSIGNED NOT NULL,
                `role_id` INT UNSIGNED NOT NULL,
                `permission_id` INT UNSIGNED NOT NULL,
                `is_allowed` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME DEFAULT NULL,
                `updated_at` DATETIME DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_fin_role_perm` (`company_id`, `role_id`, `permission_id`),
                KEY `idx_fin_role_perm_role` (`role_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }

        if (!$db->tableExists('finance_user_roles')) {
            $db->query("CREATE TABLE IF NOT EXISTS `finance_user_roles` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `company_id` INT UNSIGNED NOT NULL,
                `branch_id` INT UNSIGNED DEFAULT NULL,
                `user_id` INT UNSIGNED NOT NULL,
                `role_id` INT UNSIGNED NOT NULL,
                `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
                `created_at` DATETIME DEFAULT NULL,
                `updated_at` DATETIME DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_fin_user_roles_user` (`company_id`, `user_id`),
                KEY `idx_fin_user_roles_role` (`role_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
    }

    public function seedPermissions(): void
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_permissions')) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $sort = 0;

        foreach ($this->getCatalog() as $moduleKey => $module) {
            $moduleLabel = (string) ($module['label'] ?? ucwords(str_replace('-', ' ', $moduleKey)));
            $moduleSort = (int) ($module['sort'] ?? ($sort + 10));

            foreach ((array) ($module['actions'] ?? array()) as $actionKey => $actionLabel) {
                $sort += 10;
                $permissionKey = $moduleKey . '.' . $actionKey;

                $existing = $db->table('finance_permissions')
                    ->where('permission_key', $permissionKey)
                    ->get()
                    ->getRowArray();

                $row = array(
                    'module_key' => $moduleKey,
                    'module_label' => $moduleLabel,
                    'permission_key' => $permissionKey,
                    'permission_name' => (string) $actionLabel,
                    'action_key' => (string) $actionKey,
                    'description' => $moduleLabel . ' — ' . (string) $actionLabel,
                    'sort_order' => $moduleSort + $sort,
                    'status' => 'active',
                    'updated_at' => $now,
                );

                if (is_array($existing) && !empty($existing['id'])) {
                    $db->table('finance_permissions')
                        ->where('id', (int) $existing['id'])
                        ->update($row);
                } else {
                    $row['created_at'] = $now;
                    $db->table('finance_permissions')->insert($row);
                }
            }
        }
    }

    public function getCatalogModuleCount(): int
    {
        return count($this->getCatalog());
    }

    public function getCatalogPermissionKeys(): array
    {
        $keys = array();

        foreach ($this->getCatalog() as $moduleKey => $module) {
            foreach (array_keys((array) ($module['actions'] ?? array())) as $actionKey) {
                $keys[] = $moduleKey . '.' . $actionKey;
            }
        }

        return array_values(array_unique($keys));
    }

    public function getDefaultRoleKeys(): array
    {
        return array_keys($this->getDefaultRoles());
    }

    public function reconcilePermissions(): void
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_permissions')) {
            return;
        }

        $allowedKeys = $this->getCatalogPermissionKeys();
        if (empty($allowedKeys)) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $rows = $db->table('finance_permissions')
            ->select('id, permission_key, status')
            ->get()
            ->getResultArray();

        foreach ($rows as $row) {
            $permissionKey = (string) ($row['permission_key'] ?? '');
            if ($permissionKey === '') {
                continue;
            }

            $shouldBeActive = in_array($permissionKey, $allowedKeys, true);
            $currentStatus = (string) ($row['status'] ?? 'active');

            if ($shouldBeActive && $currentStatus !== 'active') {
                $db->table('finance_permissions')
                    ->where('id', (int) ($row['id'] ?? 0))
                    ->update(array('status' => 'active', 'updated_at' => $now));
            } elseif (!$shouldBeActive && $currentStatus === 'active') {
                $db->table('finance_permissions')
                    ->where('id', (int) ($row['id'] ?? 0))
                    ->update(array('status' => 'inactive', 'updated_at' => $now));
            }
        }
    }

    public function reconcileLegacyModuleRoles(int $companyId): void
    {
        $db = $this->financeDb();
        if ($companyId <= 0 || !$db->tableExists('finance_roles')) {
            return;
        }

        $legacyKeys = array(
            'accounts_payable',
            'accounts_receivable',
            'accounts-payable',
            'accounts-receivable',
            'purchase_payables',
            'sales_receivables',
        );

        $db->table('finance_roles')
            ->where('company_id', $companyId)
            ->where('is_system', 0)
            ->whereIn('role_key', $legacyKeys)
            ->update(array(
                'status' => 'inactive',
                'updated_at' => date('Y-m-d H:i:s'),
            ));
    }

    public function seedSystemRoles(int $companyId): void
    {
        $db = $this->financeDb();
        if ($companyId <= 0 || !$db->tableExists('finance_roles') || !$db->tableExists('finance_permissions')) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $roles = $this->getDefaultRoles();

        foreach ($roles as $roleKey => $roleDef) {
            $existing = $db->table('finance_roles')
                ->where('company_id', $companyId)
                ->where('role_key', $roleKey)
                ->get()
                ->getRowArray();

            if (is_array($existing) && !empty($existing['id'])) {
                $roleId = (int) $existing['id'];
            } else {
                $db->table('finance_roles')->insert(array(
                    'company_id' => $companyId,
                    'role_key' => $roleKey,
                    'role_name' => (string) ($roleDef['name'] ?? ucwords(str_replace('_', ' ', $roleKey))),
                    'description' => (string) ($roleDef['description'] ?? ''),
                    'is_system' => !empty($roleDef['is_system']) ? 1 : 0,
                    'status' => 'active',
                    'created_at' => $now,
                    'updated_at' => $now,
                ));
                $roleId = (int) $db->insertID();
            }

            if ($roleId <= 0) {
                continue;
            }

            $permissionKeys = (array) ($roleDef['permissions'] ?? array());
            if (in_array('*', $permissionKeys, true)) {
                $permissionRows = $db->table('finance_permissions')
                    ->select('id')
                    ->where('status', 'active')
                    ->get()
                    ->getResultArray();
                $permissionIds = array();
                foreach ($permissionRows as $permissionRow) {
                    $permissionIds[] = (int) ($permissionRow['id'] ?? 0);
                }
            } else {
                $permissionIds = $this->resolvePermissionIds($permissionKeys);
            }

            foreach ($permissionIds as $permissionId) {
                if ($permissionId <= 0) {
                    continue;
                }

                $existingLink = $db->table('finance_role_permissions')
                    ->where('company_id', $companyId)
                    ->where('role_id', $roleId)
                    ->where('permission_id', $permissionId)
                    ->get()
                    ->getRowArray();

                if (is_array($existingLink) && !empty($existingLink['id'])) {
                    continue;
                }

                $db->table('finance_role_permissions')->insert(array(
                    'company_id' => $companyId,
                    'role_id' => $roleId,
                    'permission_id' => $permissionId,
                    'is_allowed' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ));
            }
        }
    }

    /**
     * Safely revoke only clearly disallowed Accountant grants for system accountant roles.
     * Does not touch custom roles or unrelated permissions.
     */
    public function revokeAccountantDisallowedGrants(int $companyId): void
    {
        $db = $this->financeDb();
        if ($companyId <= 0 || !$db->tableExists('finance_roles') || !$db->tableExists('finance_permissions') || !$db->tableExists('finance_role_permissions')) {
            return;
        }

        $disallowed = array(
            'vouchers.post',
            'vouchers.approve',
            'vouchers.reject',
            'banking-cash.view',
            'banking-cash.create',
            'banking-cash.edit',
            'banking-cash.approve',
            'banking-cash.reject',
            'banking-cash.delete',
            'general-ledger.create',
            'general-ledger.edit',
            'general-ledger.delete',
            'requests.approve',
            'requests.reject',
            'requests.post',
            'masters.view',
        );

        $permissionIds = $this->resolvePermissionIds($disallowed);
        if (empty($permissionIds)) {
            return;
        }

        $roles = $db->table('finance_roles')
            ->select('id')
            ->where('company_id', $companyId)
            ->where('role_key', 'accountant')
            ->where('is_system', 1)
            ->get()
            ->getResultArray();

        foreach ($roles as $role) {
            $roleId = (int) ($role['id'] ?? 0);
            if ($roleId <= 0) {
                continue;
            }

            $db->table('finance_role_permissions')
                ->where('company_id', $companyId)
                ->where('role_id', $roleId)
                ->whereIn('permission_id', $permissionIds)
                ->delete();
        }
    }

    private function resolvePermissionIds(array $permissionKeys): array
    {
        $db = $this->financeDb();
        $ids = array();

        foreach ($permissionKeys as $permissionKey) {
            $permissionKey = trim((string) $permissionKey);
            if ($permissionKey === '') {
                continue;
            }

            $row = $db->table('finance_permissions')
                ->select('id')
                ->where('permission_key', $permissionKey)
                ->where('status', 'active')
                ->get()
                ->getRowArray();

            if (is_array($row) && !empty($row['id'])) {
                $ids[] = (int) $row['id'];
            }
        }

        return array_values(array_unique(array_filter($ids)));
    }

    private function getCatalog(): array
    {
        return array(
            'dashboard' => array(
                'label' => 'Dashboard',
                'sort' => 10,
                'actions' => array('view' => 'View dashboard'),
            ),
            'company-setup' => array(
                'label' => 'Company Setup',
                'sort' => 20,
                'actions' => array(
                    'view' => 'View company setup',
                    'create' => 'Create records',
                    'edit' => 'Edit records',
                    'delete' => 'Delete records',
                ),
            ),
            'general-ledger' => array(
                'label' => 'General Ledger',
                'sort' => 30,
                'actions' => array(
                    'view' => 'View ledger',
                    'create' => 'Create accounts / entries',
                    'edit' => 'Edit accounts / entries',
                    'delete' => 'Delete accounts / entries',
                ),
            ),
            'vouchers' => array(
                'label' => 'Vouchers',
                'sort' => 35,
                'actions' => array(
                    'view' => 'View vouchers',
                    'create' => 'Create vouchers',
                    'edit' => 'Edit vouchers',
                    'delete' => 'Delete vouchers',
                    'approve' => 'Approve vouchers',
                    'reject' => 'Reject vouchers',
                    'post' => 'Post vouchers',
                ),
            ),
            'accounts-payable' => array(
                'label' => 'Accounts Payable',
                'sort' => 40,
                'actions' => array(
                    'view' => 'View payables',
                    'create' => 'Create payables',
                    'edit' => 'Edit payables',
                    'delete' => 'Delete payables',
                    'approve' => 'Approve payables',
                    'reject' => 'Reject payables',
                ),
            ),
            'accounts-receivable' => array(
                'label' => 'Accounts Receivable',
                'sort' => 50,
                'actions' => array(
                    'view' => 'View receivables',
                    'create' => 'Create receivables',
                    'edit' => 'Edit receivables',
                    'delete' => 'Delete receivables',
                    'approve' => 'Approve receivables',
                    'reject' => 'Reject receivables',
                ),
            ),
            'banking-cash' => array(
                'label' => 'Banking & Cash',
                'sort' => 60,
                'actions' => array(
                    'view' => 'View banking',
                    'create' => 'Create payments / receipts',
                    'edit' => 'Edit payments / receipts',
                    'delete' => 'Delete payments / receipts',
                    'approve' => 'Approve bank actions',
                    'reject' => 'Reject bank actions',
                ),
            ),
            'expenses' => array(
                'label' => 'Expenses',
                'sort' => 65,
                'actions' => array(
                    'view' => 'View expenses',
                    'create' => 'Create expense claims',
                    'edit' => 'Edit expense claims',
                    'delete' => 'Delete expense drafts',
                    'approve' => 'Approve / reject expenses',
                    'reject' => 'Reject expenses',
                ),
            ),
            'inventory' => array(
                'label' => 'Inventory Finance',
                'sort' => 70,
                'actions' => array(
                    'view' => 'View inventory finance',
                    'create' => 'Create inventory finance records',
                    'edit' => 'Edit inventory finance records',
                    'delete' => 'Delete inventory finance records',
                ),
            ),
            'assets' => array(
                'label' => 'Assets',
                'sort' => 80,
                'actions' => array(
                    'view' => 'View assets',
                    'create' => 'Create assets',
                    'edit' => 'Edit assets',
                    'delete' => 'Delete assets',
                ),
            ),
            'budget-controls' => array(
                'label' => 'Budget Controls',
                'sort' => 90,
                'actions' => array(
                    'view' => 'View budgets',
                    'create' => 'Create budgets',
                    'edit' => 'Edit budgets',
                    'delete' => 'Delete budgets',
                    'approve' => 'Approve budgets',
                ),
            ),
            'tax-management' => array(
                'label' => 'Tax Management',
                'sort' => 100,
                'actions' => array(
                    'view' => 'View tax records',
                    'create' => 'Create tax records',
                    'edit' => 'Edit tax records',
                    'delete' => 'Delete tax records',
                ),
            ),
            'payroll-finance' => array(
                'label' => 'Payroll Finance',
                'sort' => 110,
                'actions' => array(
                    'view' => 'View payroll finance',
                    'create' => 'Create payroll finance records',
                    'edit' => 'Edit payroll finance records',
                    'delete' => 'Delete payroll finance records',
                    'approve' => 'Approve payroll finance',
                ),
            ),
            'financial-reports' => array(
                'label' => 'Financial Reports',
                'sort' => 120,
                'actions' => array(
                    'view' => 'View reports',
                    'export' => 'Export reports',
                ),
            ),
            'requests' => array(
                'label' => 'Requests',
                'sort' => 125,
                'actions' => array(
                    'view' => 'View requests',
                    'create' => 'Create requests',
                    'edit' => 'Edit / review requests',
                    'approve' => 'Approve requests',
                    'reject' => 'Reject requests',
                    'post' => 'Post approved requests',
                ),
            ),
            'settings' => array(
                'label' => 'Settings',
                'sort' => 130,
                'actions' => array(
                    'view' => 'View settings',
                    'edit' => 'Edit settings',
                ),
            ),
            'accounting-controls' => array(
                'label' => 'Accounting Controls',
                'sort' => 135,
                'actions' => array(
                    'view' => 'View controls',
                    'edit' => 'Edit controls',
                ),
            ),
            'employee-directory' => array(
                'label' => 'Employee Directory',
                'sort' => 138,
                'actions' => array(
                    'view' => 'View finance employees',
                    'create' => 'Add employees and roles',
                    'edit' => 'Edit employees and roles',
                    'delete' => 'Offboard / delete employees',
                ),
            ),
            'roles-permissions' => array(
                'label' => 'Roles & Permissions',
                'sort' => 140,
                'actions' => array(
                    'view' => 'View roles & permissions',
                    'create' => 'Create roles',
                    'edit' => 'Edit roles / matrix / user access',
                    'delete' => 'Delete custom roles',
                ),
            ),
        );
    }

    private function getDefaultRoles(): array
    {
        return array(
            'admin' => array(
                'name' => 'Finance Admin',
                'description' => 'Full access to all finance modules and actions.',
                'is_system' => 1,
                'permissions' => array('*'),
            ),
            'finance_manager' => array(
                'name' => 'Finance Manager',
                'description' => 'Operational finance access with approval rights.',
                'is_system' => 1,
                'permissions' => array(
                    'dashboard.view',
                    'company-setup.view',
                    'general-ledger.view', 'general-ledger.create', 'general-ledger.edit',
                    'vouchers.view', 'vouchers.create', 'vouchers.edit', 'vouchers.approve', 'vouchers.reject', 'vouchers.post',
                    'accounts-payable.view', 'accounts-payable.create', 'accounts-payable.edit', 'accounts-payable.approve',
                    'accounts-receivable.view', 'accounts-receivable.create', 'accounts-receivable.edit', 'accounts-receivable.approve',
                    'banking-cash.view', 'banking-cash.create', 'banking-cash.edit', 'banking-cash.approve',
                    'expenses.view', 'expenses.create', 'expenses.edit', 'expenses.delete', 'expenses.approve', 'expenses.reject',
                    'inventory.view', 'assets.view', 'budget-controls.view', 'budget-controls.approve',
                    'tax-management.view', 'payroll-finance.view', 'payroll-finance.approve',
                    'financial-reports.view', 'financial-reports.export',
                    'requests.view', 'requests.create', 'requests.edit', 'requests.approve', 'requests.reject', 'requests.post',
                    'settings.view',
                    'employee-directory.view', 'employee-directory.create', 'employee-directory.edit',
                    'roles-permissions.view', 'roles-permissions.create', 'roles-permissions.edit',
                ),
            ),
            'accountant' => array(
                'name' => 'Accountant',
                'description' => 'Day-to-day vouchers and requests; no direct post, banking, or GL mutate.',
                'is_system' => 1,
                'permissions' => array(
                    'dashboard.view',
                    'general-ledger.view',
                    'vouchers.view', 'vouchers.create', 'vouchers.edit',
                    'accounts-payable.view', 'accounts-receivable.view',
                    'expenses.view', 'expenses.create', 'expenses.edit',
                    'tax-management.view', 'financial-reports.view',
                    'requests.view', 'requests.create',
                ),
            ),
            'approver' => array(
                'name' => 'Approver',
                'description' => 'Can review, approve and reject finance requests.',
                'is_system' => 1,
                'permissions' => array(
                    'dashboard.view',
                    'financial-reports.view',
                    'requests.view', 'requests.edit', 'requests.approve', 'requests.reject', 'requests.post',
                    'vouchers.view', 'vouchers.approve', 'vouchers.reject',
                    'expenses.view', 'expenses.approve', 'expenses.reject',
                ),
            ),
            'employee' => array(
                'name' => 'Employee',
                'description' => 'Can raise finance requests only.',
                'is_system' => 1,
                'permissions' => array(
                    'dashboard.view',
                    'requests.view', 'requests.create',
                    'expenses.view', 'expenses.create', 'expenses.edit',
                ),
            ),
            'viewer' => array(
                'name' => 'Viewer',
                'description' => 'Read-only access to selected modules.',
                'is_system' => 1,
                'permissions' => array(
                    'dashboard.view',
                    'financial-reports.view',
                    'expenses.view',
                ),
            ),
        );
    }
}
