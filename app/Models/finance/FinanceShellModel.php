<?php

namespace App\Models\finance;

/**
 * FinanceShellModel
 * Loads and saves FinCore shell company/profile/sidebar data from finance_db.
 * PHP 7.4.33 compatible.
 */
class FinanceShellModel extends FinanceBaseModel
{
    private $moduleIcons = array(
        'dashboard' => 'layout-dashboard',
        'company-setup' => 'building-2',
        'general-ledger' => 'book-open',
        'accounts-payable' => 'file-minus-2',
        'accounts-receivable' => 'file-plus-2',
        'banking-cash' => 'landmark',
        'expenses' => 'receipt',
        'inventory' => 'boxes',
        'assets' => 'factory',
        'budget-controls' => 'bar-chart-3',
        'tax-management' => 'receipt',
        'payroll-finance' => 'wallet-cards',
        'financial-reports' => 'line-chart',
        'requests' => 'inbox',
        'vouchers' => 'receipt-text',
        'accounting-controls' => 'shield-check',
        'settings' => 'settings',
        'roles-permissions' => 'shield-check',
        'employee-directory' => 'users',
        'parties' => 'users',
    );

    private $moduleOrder = array(
        'dashboard' => 10,
        'company-setup' => 20,
        'general-ledger' => 30,
        'accounts-payable' => 40,
        'accounts-receivable' => 50,
        'banking-cash' => 60,
        'expenses' => 65,
        'inventory' => 70,
        'assets' => 80,
        'budget-controls' => 90,
        'tax-management' => 100,
        'payroll-finance' => 110,
        'financial-reports' => 120,
        'requests' => 125,
        'vouchers' => 32,
        'accounting-controls' => 135,
        'settings' => 140,
        'roles-permissions' => 150,
        'employee-directory' => 145,
    );

    public function getShellData(array $context): array
    {
        try {
            // Prove finance_db is reachable before any CI tableExists()/listTables() calls.
            \Config\Finance_Database::connect();
        } catch (\Throwable $e) {
            throw new \RuntimeException($e->getMessage(), 0, $e);
        }

        $companyId = (int)($context['company_id'] ?? 0);
        $userId = (int)($context['finance_user_id'] ?? $context['user_id'] ?? 0);

        if ($companyId <= 0) {
            $companyId = 1;
        }

        try {
            $catalog = new FinancePermissionsCatalogModel();
            $catalog->ensureInstalled($companyId);
        } catch (\Throwable $e) {
            log_message('error', 'Finance permissions catalog install skipped: ' . $e->getMessage());
        }

        $company = $this->getCompanyProfile($companyId);
        if (!empty($company['id'])) {
            $companyId = (int)$company['id'];
        }

        $requestedBranchId = (int)($context['branch_id'] ?? $context['branch_hint_id'] ?? 0);
        $activeFiscalYear = trim((string)($context['fiscal_year'] ?? $context['active_fiscal_year'] ?? ''));

        $companies = $this->getAvailableCompaniesForContext($context, $companyId);
        $branches = $this->getBranchesForCompany($companyId, $context);
        $requestedFactorBranch = trim((string) ($context['factor_branch_id'] ?? ''));
        $activeBranchId = $this->resolveActiveBranchId($branches, $requestedBranchId, $requestedFactorBranch);
        $fiscalYears = $this->getFiscalYearOptions((string)($company['financial_year_start'] ?? 'April'));
        if ($activeFiscalYear === '' || !in_array($activeFiscalYear, $fiscalYears, true)) {
            $activeFiscalYear = $fiscalYears[0] ?? '';
        }

        $user = $this->getUserProfile($userId, $companyId, $context);
        $activity = $this->getRecentActivity($companyId, 8);
        $sidebar = $this->getSidebarModulesForContext($companyId, (int)($user['id'] ?? $userId), $context);

        return array(
            'company' => $company,
            'user' => $user,
            'available_companies' => $companies,
            'branches' => $branches,
            'active_branch_id' => $activeBranchId,
            'fiscal_years' => $fiscalYears,
            'active_fiscal_year' => $activeFiscalYear,
            'recent_activity' => $activity,
            'sidebar_modules' => $sidebar,
            'summary' => array(
                'company_id' => $companyId,
                'branch_id' => $activeBranchId,
                'fiscal_year' => $activeFiscalYear,
                'user_id' => (int)($user['id'] ?? $userId),
                'notifications' => count($activity),
                'modules' => count($sidebar),
            ),
        );
    }

    /**
     * Native information_schema check — never uses CI tableExists()/listTables().
     */
    protected function financeTableExists(string $tableName): bool
    {
        return \Config\Finance_Database::tableExists($tableName);
    }

    public function getCompanyProfile(int $companyId): array
    {
        try {
            $db = $this->financeDb();
        } catch (\Throwable $e) {
            throw new \RuntimeException(
                'Finance shell cannot load company profile because finance_db is unreachable. ' . $e->getMessage(),
                0,
                $e
            );
        }

        $company = array();

        if ($this->financeTableExists('finance_companies')) {
            try {
                $builder = $db->table('finance_companies');
                if ($companyId > 0) {
                    $builder->where('id', $companyId);
                }
                $company = $builder->orderBy('id', 'ASC')->get()->getRowArray();
                if (!is_array($company) || empty($company)) {
                    $company = $db->table('finance_companies')->orderBy('id', 'ASC')->get()->getRowArray();
                }
                if (!is_array($company)) {
                    $company = array();
                }
            } catch (\Throwable $e) {
                throw new \RuntimeException(
                    'Finance shell failed while reading finance_companies. ' . $e->getMessage(),
                    0,
                    $e
                );
            }
        }

        $companyId = (int)($company['id'] ?? $companyId);
        $settings = array();

        if ($companyId > 0 && $this->financeTableExists('finance_company_settings')) {
            try {
                $settings = $db->table('finance_company_settings')
                    ->where('company_id', $companyId)
                    ->orderBy('id', 'DESC')
                    ->get()
                    ->getRowArray();
                if (!is_array($settings)) {
                    $settings = array();
                }
            } catch (\Throwable $e) {
                $settings = array();
            }
        }

        $logoPath = $this->normalizePublicPath((string)($settings['logo_path'] ?? ''));

        return array(
            'id' => $companyId,
            'company_code' => (string)($company['company_code'] ?? 'FC'),
            'company_name' => (string)($company['company_name'] ?? 'FinCore ERP'),
            'legal_name' => (string)($company['legal_name'] ?? ''),
            'base_currency' => (string)($company['base_currency'] ?? 'INR'),
            'financial_year_start' => (string)($company['financial_year_start'] ?? 'April'),
            'status' => (string)($company['status'] ?? 'active'),
            'timezone' => (string)($settings['timezone'] ?? 'Asia/Kolkata'),
            'date_format' => (string)($settings['date_format'] ?? 'd M Y'),
            'theme_mode' => (string)($settings['theme_mode'] ?? 'light'),
            'logo_path' => $logoPath,
            'logo_url' => $this->publicUrl($logoPath),
            'phone' => (string)($settings['phone'] ?? ''),
            'email' => (string)($settings['email'] ?? ''),
            'gstin' => (string)($settings['gstin'] ?? ''),
            'pan_no' => (string)($settings['pan_no'] ?? ''),
            'address_line' => (string)($settings['address_line'] ?? ''),
            'city' => (string)($settings['city'] ?? ''),
            'state' => (string)($settings['state'] ?? ''),
            'country' => (string)($settings['country'] ?? 'India'),
        );
    }

    public function getAvailableCompanies(): array
    {
        return $this->buildCompanyOptions(array());
    }

    /**
     * Limit the company switcher to Finance Users register memberships when present.
     *
     * @param array<string, mixed> $context
     * @return array<int, array<string, mixed>>
     */
    public function getAvailableCompaniesForContext(array $context, int $fallbackCompanyId = 0): array
    {
        $allowedIds = array();
        $externalUserId = (int) ($context['external_user_id'] ?? 0);
        $email = trim((string) ($context['email'] ?? ($context['external_email'] ?? '')));

        try {
            if ($externalUserId > 0 || $email !== '') {
                foreach ($this->getFinanceUserMemberships($externalUserId, $email) as $row) {
                    $id = (int) ($row['company_id'] ?? 0);
                    if ($id > 0) {
                        $allowedIds[] = $id;
                    }
                }
            }
        } catch (\Throwable $e) {
            $allowedIds = array();
        }

        $allowedIds = array_values(array_unique($allowedIds));
        if (empty($allowedIds) && $fallbackCompanyId > 0) {
            $allowedIds[] = $fallbackCompanyId;
        }

        return $this->buildCompanyOptions($allowedIds);
    }

    /**
     * @param int[] $allowedCompanyIds empty = all active companies
     * @return array<int, array<string, mixed>>
     */
    protected function buildCompanyOptions(array $allowedCompanyIds = array()): array
    {
        $db = $this->financeDb();
        if (!$this->financeTableExists('finance_companies')) {
            return array();
        }

        $builder = $db->table('finance_companies fc')
            ->select('fc.*, fcs.logo_path, fcs.email, fcs.phone, fcs.gstin, fcs.pan_no, fcs.address_line, fcs.city, fcs.state, fcs.country')
            ->join('finance_company_settings fcs', 'fcs.company_id = fc.id', 'left')
            ->where('fc.status', 'active');

        if (!empty($allowedCompanyIds)) {
            $builder->whereIn('fc.id', $allowedCompanyIds);
        }

        $rows = $builder->orderBy('fc.id', 'ASC')->get()->getResultArray();

        $companies = array();
        foreach ($rows as $row) {
            $logoPath = $this->normalizePublicPath((string)($row['logo_path'] ?? ''));
            $addressParts = array();
            foreach (array('address_line', 'city', 'state', 'country') as $field) {
                $value = trim((string)($row[$field] ?? ''));
                if ($value !== '') {
                    $addressParts[] = $value;
                }
            }

            $companies[] = array(
                'id' => (int)($row['id'] ?? 0),
                'name' => (string)($row['company_name'] ?? 'Company'),
                'subtitle' => 'Finance & Accounting',
                'brand' => (string)($row['company_code'] ?? ''),
                'email' => (string)($row['email'] ?? ''),
                'phone' => (string)($row['phone'] ?? ''),
                'website' => '',
                'address' => implode("\n", $addressParts),
                'tax_id' => (string)(($row['gstin'] ?? '') ?: ($row['pan_no'] ?? '')),
                'logo' => $this->publicUrl($logoPath),
            );
        }

        return $companies;
    }

    /**
     * @param array<string,mixed> $context
     * @return array<int,array<string,mixed>>
     */
    public function getBranchesForCompany(int $companyId, array $context = array()): array
    {
        $factorUserId = (int) ($context['external_user_id'] ?? $context['factor_user_id'] ?? 0);
        $factorBrand = strtoupper(trim((string) ($context['factor_brand_id'] ?? '')));
        if ($factorBrand === '') {
            try {
                $map = (new FinanceTenantFactorMapModel())->findByLocalCompany($companyId);
                $factorBrand = strtoupper(trim((string) ($map['factor_brand_id'] ?? '')));
            } catch (\Throwable $e) {
                $factorBrand = '';
            }
        }
        $factorBranches = (new \App\Services\finance\FinanceFactorBranchCatalog())->listForActor($factorUserId, $factorBrand);
        if ($factorBranches) {
            return $factorBranches;
        }
        return array();
    }

    /**
     * @param array<int,array<string,mixed>> $branches
     * @param mixed $requestedBranchId
     * @param mixed $requestedFactorBranch
     * @return int|string
     */
    private function resolveActiveBranchId(array $branches, $requestedBranchId = 0, $requestedFactorBranch = '')
    {
        $wanted = array();
        $factor = \App\Services\ERP\FactorBranchId::normalize($requestedFactorBranch);
        if ($factor !== '') {
            $wanted[] = $factor;
        }
        $raw = trim((string) $requestedBranchId);
        $normalized = \App\Services\ERP\FactorBranchId::normalize($raw);
        if ($normalized !== '') {
            $wanted[] = $normalized;
        }
        foreach ($wanted as $id) {
            foreach ($branches as $branch) {
                if ((string) ($branch['id'] ?? '') === $id) {
                    return $id;
                }
            }
        }
        foreach ($branches as $branch) {
            $id = trim((string) ($branch['id'] ?? ''));
            if ($id !== '') {
                return $id;
            }
        }
        return '';
    }

    private function getFiscalYearOptions(string $financialYearStart = 'April'): array
    {
        $month = (int)date('n');
        $year = (int)date('Y');
        $startMonth = strtolower(trim($financialYearStart)) === 'january' ? 1 : 4;
        $startYear = $month >= $startMonth ? $year : ($year - 1);

        $years = array();
        for ($i = 0; $i < 4; $i++) {
            $from = $startYear - $i;
            $to = $from + 1;
            $years[] = 'FY ' . $from . '-' . substr((string)$to, -2);
        }

        return $years;
    }

    public function getUserProfile(int $userId, int $companyId, array $context = array()): array
    {
        $db = $this->financeDb();
        $user = array();
        $externalUserId = (int)($context['external_user_id'] ?? 0);
        $contextEmail = strtolower(trim((string)(($context['email'] ?? '') ?: ($context['external_email'] ?? ''))));

        $factorBrand = $companyId > 0 ? $this->resolveFactorBrandFromCompany($companyId) : '';
        $branchJoin = 'fb.id = 0';
        if ($this->financeTableHasColumn('finance_users', 'branch_id')
            && $this->financeTableHasColumn('finance_branches', 'factor_branch_id')) {
            $branchJoin = 'fb.branch_id = fu.branch_id';
        } elseif ($this->financeTableHasColumn('finance_users', 'branch_id')) {
            $branchJoin = 'fb.id = fu.branch_id';
        }

        if ($userId > 0 && $this->financeTableExists('finance_users')) {
            $builder = $db->table('finance_users fu')
                ->select('fu.*, fb.branch_name, fb.branch_code')
                ->join('finance_branches fb', $branchJoin, 'left')
                ->where('fu.id', $userId);
            if ($companyId > 0) {
                if ($this->financeTableHasColumn('finance_users', 'company_id')) {
                    $builder->where('fu.company_id', $companyId);
                } elseif ($factorBrand !== '' && $this->financeTableHasColumn('finance_users', 'brand_id')) {
                    $builder->where('fu.brand_id', $factorBrand);
                }
            }
            $user = $builder->get()->getRowArray();
        }

        if ((!is_array($user) || empty($user)) && $externalUserId > 0 && $this->financeTableExists('finance_users')) {
            $builder = $db->table('finance_users fu')
                ->select('fu.*, fb.branch_name, fb.branch_code')
                ->join('finance_branches fb', $branchJoin, 'left');
            if ($this->financeTableHasColumn('finance_users', 'user_id')) {
                $builder->where('fu.user_id', $externalUserId);
            } elseif ($this->financeTableHasColumn('finance_users', 'external_user_id')) {
                $builder->where('fu.external_user_id', $externalUserId);
            }
            if ($companyId > 0) {
                if ($this->financeTableHasColumn('finance_users', 'company_id')) {
                    $builder->where('fu.company_id', $companyId);
                } elseif ($factorBrand !== '' && $this->financeTableHasColumn('finance_users', 'brand_id')) {
                    $builder->where('fu.brand_id', $factorBrand);
                }
            }
            $user = $builder->get()->getRowArray();
        }

        if ((!is_array($user) || empty($user)) && $contextEmail !== '' && $this->financeTableExists('finance_users')) {
            $emailValue = (string)(($context['email'] ?? '') ?: ($context['external_email'] ?? ''));
            $user = $db->table('finance_users fu')
                ->select('fu.*, fb.branch_name, fb.branch_code')
                ->join('finance_branches fb', $branchJoin, 'left')
                ->groupStart()
                    ->where('fu.external_email', $emailValue)
                    ->orWhere('fu.work_email', $emailValue)
                ->groupEnd()
                ->orderBy('fu.id', 'ASC')
                ->get()
                ->getRowArray();
        }

        if (!is_array($user)) {
            $user = array();
        }

        if (empty($user)) {
            $user = array(
                'id' => 0,
                'external_user_id' => $externalUserId,
                'company_id' => $companyId,
                'display_name' => (string)($context['display_name'] ?? 'Finance User'),
                'external_email' => (string)(($context['email'] ?? '') ?: ($context['external_email'] ?? '')),
                'work_email' => (string)(($context['email'] ?? '') ?: ($context['external_email'] ?? '')),
                'role_title' => (string)($context['role_name'] ?? 'Finance User'),
                'user_type' => (string)($context['user_type'] ?? 'finance_user'),
                'can_login' => 1,
                'status' => 'active',
            );
        }

        $resolvedExternalUserId = (int)($user['external_user_id'] ?? 0);
        $resolvedEmail = strtolower(trim((string)(($user['external_email'] ?? '') ?: ($user['work_email'] ?? ''))));
        $contextName = trim((string)($context['display_name'] ?? ''));

        if ($contextName !== '' && $contextName !== 'Finance Admin' && $contextName !== 'Finance User') {
            if ($resolvedExternalUserId <= 0 || $resolvedExternalUserId === $externalUserId) {
                if ($contextEmail === '' || $resolvedEmail === '' || $resolvedEmail === $contextEmail) {
                    $user['display_name'] = $contextName;
                }
            }
        }

        if ($contextEmail !== '' && ($resolvedEmail === '' || ($externalUserId > 0 && $resolvedExternalUserId === $externalUserId))) {
            $user['external_email'] = (string)(($context['email'] ?? '') ?: ($context['external_email'] ?? ''));
            $user['work_email'] = (string)(($context['email'] ?? '') ?: ($context['external_email'] ?? ''));
        }

        $userId = (int)($user['id'] ?? $userId);
        $settings = array();
        if ($userId > 0 && $companyId > 0 && $this->financeTableExists('finance_user_settings')) {
            $settingsQ = $db->table('finance_user_settings')->where('user_id', $userId);
            if ($this->financeTableHasColumn('finance_user_settings', 'company_id')) {
                $settingsQ->where('company_id', $companyId);
            } elseif ($factorBrand !== '' && $this->financeTableHasColumn('finance_user_settings', 'brand_id')) {
                $settingsQ->where('factor_brand_id', $factorBrand);
            }
            $settings = $settingsQ->orderBy('id', 'DESC')->get()->getRowArray();
            if (!is_array($settings)) {
                $settings = array();
            }
        }

        $roleNames = $this->getRoleNames($userId, $companyId);
        $contextType = strtolower((string) ($context['user_type'] ?? ''));
        $contextRole = strtolower((string) ($context['role_key'] ?? ''));
        if ($contextType === 'owner' || $contextRole === 'owner') {
            $roleLabel = 'Owner';
        } else {
            $roleLabel = $roleNames !== '' ? $roleNames : (string)($user['role_title'] ?? $context['role_name'] ?? 'Finance User');
        }
        $photoPath = $this->normalizePublicPath((string)($settings['profile_photo_path'] ?? ''));

        return array(
            'id' => $userId,
            'external_user_id' => (int)($user['external_user_id'] ?? $context['external_user_id'] ?? 0),
            'company_id' => (int)($user['company_id'] ?? $companyId),
            'branch_id' => (int)($user['branch_id'] ?? 0),
            'branch_name' => (string)($user['branch_name'] ?? ''),
            'branch_code' => (string)($user['branch_code'] ?? ''),
            'user_name' => (string)($user['user_name'] ?? ''),
            'display_name' => (string)($user['display_name'] ?? $context['display_name'] ?? 'Finance Admin'),
            'external_email' => (string)($user['external_email'] ?? ''),
            'work_email' => (string)($user['work_email'] ?? $context['external_email'] ?? ''),
            'phone' => (string)($user['phone'] ?? ''),
            'user_type' => (string)($user['user_type'] ?? 'finance_user'),
            'role_title' => (string)($user['role_title'] ?? ''),
            'role_name' => $roleLabel,
            'can_login' => (int)($user['can_login'] ?? 1),
            'status' => (string)($user['status'] ?? 'active'),
            'last_login_at' => (string)($user['last_login_at'] ?? ''),
            'profile_photo_path' => $photoPath,
            'profile_photo_url' => $this->publicUrl($photoPath),
            'language' => (string)($settings['language'] ?? 'English (India)'),
            'timezone' => (string)($settings['timezone'] ?? 'Asia/Kolkata'),
        );
    }

    public function getRecentActivity(int $companyId, int $limit = 8): array
    {
        $db = $this->financeDb();
        if ($companyId <= 0 || !$this->financeTableExists('finance_activity_logs')) {
            return array();
        }

        return $db->table('finance_activity_logs')
            ->where('company_id', $companyId)
            ->orderBy('created_at', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    public function getSidebarModulesForContext(int $companyId, int $userId, array $context = array()): array
    {
        $db = $this->financeDb();
        if (!$this->financeTableExists('finance_permissions')) {
            return $this->defaultModules();
        }

        $permissions = is_array($context['permissions'] ?? null) ? $context['permissions'] : array();
        $isAdmin = in_array('*', $permissions, true) || in_array('admin', (array)($context['role_keys'] ?? array()), true);

        $builder = $db->table('finance_permissions')
            ->select('module_key, module_label, MIN(sort_order) AS module_sort')
            ->where('status', 'active')
            ->where('action_key', 'view')
            ->groupBy('module_key, module_label');

        if (!$isAdmin && $companyId > 0 && $userId > 0 && $this->financeTableExists('finance_user_roles') && $this->financeTableExists('finance_role_permissions')) {
            $useFactorRoles = $this->financeTableHasColumn('finance_user_roles', 'brand_id')
                && !$this->financeTableHasColumn('finance_user_roles', 'company_id');
            $brand = $useFactorRoles ? $this->resolveFactorBrandFromCompany($companyId) : '';
            $permJoin = $useFactorRoles
                ? 'frp.role_id = fur.role_id AND frp.factor_brand_id = fur.brand_id'
                : 'frp.role_id = fur.role_id AND frp.company_id = fur.company_id';
            $permQ = $db->table('finance_user_roles fur')
                ->select('frp.permission_id')
                ->join('finance_role_permissions frp', $permJoin, 'inner')
                ->where('fur.user_id', $userId)
                ->where('frp.is_allowed', 1);
            if ($useFactorRoles) {
                if ($brand === '') {
                    return $this->defaultModules();
                }
                $permQ->where('fur.brand_id', $brand);
            } else {
                $permQ->where('fur.company_id', $companyId);
            }
            $allowedPermissionIds = $permQ->get()->getResultArray();

            $ids = array();
            foreach ($allowedPermissionIds as $row) {
                $ids[] = (int)($row['permission_id'] ?? 0);
            }
            $ids = array_values(array_filter(array_unique($ids)));

            if (empty($ids)) {
                return $this->defaultModules();
            }
            $builder->whereIn('id', $ids);
        }

        $rows = $builder->orderBy('module_sort', 'ASC')->get()->getResultArray();
        $modules = array();
        foreach ($rows as $row) {
            $slug = (string)($row['module_key'] ?? '');
            if ($slug === '') {
                continue;
            }
            $modules[] = array(
                'slug' => $slug,
                'label' => (string)($row['module_label'] ?? ucwords(str_replace('-', ' ', $slug))),
                'icon' => $this->moduleIcons[$slug] ?? 'circle-dot',
                'sort_order' => (int)($row['module_sort'] ?? ($this->moduleOrder[$slug] ?? 999)),
            );
        }

        if (empty($modules)) {
            return $this->defaultModules();
        }

        usort($modules, function ($a, $b) {
            return (int)$a['sort_order'] <=> (int)$b['sort_order'];
        });

        return $modules;
    }

    public function saveCompanyProfile(int $companyId, array $payload, int $userId = 0): array
    {
        $db = $this->financeDb();
        if ($companyId <= 0 || !$this->financeTableExists('finance_companies')) {
            return array('success' => false, 'message' => 'Company table not found.');
        }

        $now = date('Y-m-d H:i:s');
        $companyData = $this->filterByColumns('finance_companies', array(
            'company_code' => $this->clean($payload['company_code'] ?? ''),
            'company_name' => $this->clean($payload['company_name'] ?? ''),
            'legal_name' => $this->clean($payload['legal_name'] ?? ''),
            'base_currency' => $this->clean($payload['base_currency'] ?? 'INR'),
            'financial_year_start' => $this->clean($payload['financial_year_start'] ?? 'April'),
            'status' => $this->clean($payload['status'] ?? 'active'),
            'updated_at' => $now,
        ));

        if (isset($companyData['company_name']) && $companyData['company_name'] === '') {
            return array('success' => false, 'message' => 'Company name is required.');
        }

        if (!empty($companyData)) {
            $db->table('finance_companies')->where('id', $companyId)->update($companyData);
        }

        if ($this->financeTableExists('finance_company_settings')) {
            $settingsData = $this->filterByColumns('finance_company_settings', array(
                'company_id' => $companyId,
                'logo_path' => $this->normalizePublicPath((string)($payload['logo_path'] ?? '')),
                'phone' => $this->clean($payload['phone'] ?? ''),
                'email' => $this->clean($payload['email'] ?? ''),
                'gstin' => $this->clean($payload['gstin'] ?? ''),
                'pan_no' => $this->clean($payload['pan_no'] ?? ''),
                'address_line' => $this->clean($payload['address_line'] ?? ''),
                'city' => $this->clean($payload['city'] ?? ''),
                'state' => $this->clean($payload['state'] ?? ''),
                'country' => $this->clean($payload['country'] ?? 'India'),
                'timezone' => $this->clean($payload['timezone'] ?? 'Asia/Kolkata'),
                'date_format' => $this->clean($payload['date_format'] ?? 'd M Y'),
                'theme_mode' => $this->clean($payload['theme_mode'] ?? 'light'),
                'updated_at' => $now,
            ));

            $existing = $db->table('finance_company_settings')->where('company_id', $companyId)->get()->getRowArray();
            if (is_array($existing) && !empty($existing)) {
                $db->table('finance_company_settings')->where('company_id', $companyId)->update($settingsData);
            } else {
                $settingsData['created_at'] = $now;
                $db->table('finance_company_settings')->insert($settingsData);
            }
        }

        $this->logActivity($companyId, $userId, 'shell', 'company_profile_update', 'Company profile updated from Finance shell.');

        return array('success' => true, 'message' => 'Company profile saved.', 'company' => $this->getCompanyProfile($companyId));
    }

    public function saveUserProfile(int $companyId, int $userId, array $payload): array
    {
        $db = $this->financeDb();
        if ($companyId <= 0 || $userId <= 0 || !$this->financeTableExists('finance_users')) {
            return array('success' => false, 'message' => 'Finance user not found.');
        }

        $now = date('Y-m-d H:i:s');
        $userData = $this->filterByColumns('finance_users', array(
            'display_name' => $this->clean($payload['display_name'] ?? ''),
            'work_email' => $this->clean($payload['work_email'] ?? ''),
            'phone' => $this->clean($payload['phone'] ?? ''),
            'role_title' => $this->clean($payload['role_title'] ?? ''),
            'updated_at' => $now,
        ));

        if (isset($userData['display_name']) && $userData['display_name'] === '') {
            return array('success' => false, 'message' => 'User name is required.');
        }

        if (!empty($userData)) {
            $db->table('finance_users')
                ->where('id', $userId)
                ->where('company_id', $companyId)
                ->update($userData);
        }

        if ($this->financeTableExists('finance_user_settings')) {
            $settingsData = $this->filterByColumns('finance_user_settings', array(
                'company_id' => $companyId,
                'user_id' => $userId,
                'profile_photo_path' => $this->normalizePublicPath((string)($payload['profile_photo_path'] ?? '')),
                'language' => $this->clean($payload['language'] ?? 'English (India)'),
                'timezone' => $this->clean($payload['timezone'] ?? 'Asia/Kolkata'),
                'updated_at' => $now,
            ));

            $existing = $db->table('finance_user_settings')
                ->where('company_id', $companyId)
                ->where('user_id', $userId)
                ->get()
                ->getRowArray();
            if (is_array($existing) && !empty($existing)) {
                $db->table('finance_user_settings')
                    ->where('company_id', $companyId)
                    ->where('user_id', $userId)
                    ->update($settingsData);
            } else {
                $settingsData['created_at'] = $now;
                $db->table('finance_user_settings')->insert($settingsData);
            }
        }

        $this->logActivity($companyId, $userId, 'shell', 'user_profile_update', 'User profile updated from Finance shell.');

        return array('success' => true, 'message' => 'User profile saved.', 'user' => $this->getUserProfile($userId, $companyId));
    }

    private function getRoleNames(int $userId, int $companyId): string
    {
        $db = $this->financeDb();
        if ($userId <= 0 || $companyId <= 0 || !$this->financeTableExists('finance_user_roles') || !$this->financeTableExists('finance_roles')) {
            return '';
        }

        $builder = $db->table('finance_user_roles fur')
            ->select('fr.role_name')
            ->join('finance_roles fr', 'fr.id = fur.role_id', 'inner')
            ->where('fur.user_id', $userId)
            ->where('fur.status', 'active')
            ->where('fr.status', 'active');
        if ($this->financeTableHasColumn('finance_user_roles', 'brand_id')
            && !$this->financeTableHasColumn('finance_user_roles', 'company_id')) {
            $brand = $this->resolveFactorBrandFromCompany($companyId);
            if ($brand === '') {
                return '';
            }
            $builder->where('fur.brand_id', $brand);
            if ($this->financeTableHasColumn('finance_roles', 'factor_brand_id')) {
                $builder->where('fr.factor_brand_id', $brand);
            }
        } else {
            $builder->where('fur.company_id', $companyId);
        }
        $rows = $builder->orderBy('fr.id', 'ASC')->get()->getResultArray();

        $names = array();
        foreach ($rows as $row) {
            $name = trim((string)($row['role_name'] ?? ''));
            if ($name !== '') {
                $names[] = $name;
            }
        }

        return implode(', ', array_values(array_unique($names)));
    }

    private function defaultModules(): array
    {
        $list = array(
            'dashboard' => 'Dashboard',
            'company-setup' => 'Company Setup',
            'general-ledger' => 'General Ledger',
            'accounts-payable' => 'Accounts Payable',
            'accounts-receivable' => 'Accounts Receivable',
            'banking-cash' => 'Banking & Cash',
            'expenses' => 'Expenses',
            'inventory' => 'Inventory Finance',
            'assets' => 'Assets',
            'budget-controls' => 'Budget & Controls',
            'tax-management' => 'Tax Management',
            'payroll-finance' => 'Payroll Finance',
            'financial-reports' => 'Financial Reports',
            'accounting-controls' => 'Accounting Controls',
            'settings' => 'Settings',
            'employee-directory' => 'Employee Directory',
            'roles-permissions' => 'Roles & Permissions',
            'parties' => 'Parties',
        );

        $modules = array();
        foreach ($list as $slug => $label) {
            $modules[] = array(
                'slug' => $slug,
                'label' => $label,
                'icon' => $this->moduleIcons[$slug] ?? 'circle-dot',
                'sort_order' => $this->moduleOrder[$slug] ?? 999,
            );
        }
        return $modules;
    }

    private function filterByColumns(string $table, array $data): array
    {
        $db = $this->financeDb();
        $columns = array();
        try {
            $columns = $db->getFieldNames($table);
        } catch (\Throwable $e) {
            $columns = array();
        }

        if (empty($columns)) {
            return $data;
        }

        $filtered = array();
        foreach ($data as $key => $value) {
            if (in_array($key, $columns, true)) {
                $filtered[$key] = $value;
            }
        }
        return $filtered;
    }

    private function clean($value): string
    {
        return trim((string)$value);
    }

    private function normalizePublicPath(string $path): string
    {
        $path = trim(str_replace('\\', '/', $path));
        if ($path === '') {
            return '';
        }
        if (preg_match('#^https?://#i', $path)) {
            $urlPath = parse_url($path, PHP_URL_PATH);
            $path = is_string($urlPath) ? $urlPath : '';
        }
        $path = ltrim($path, '/');
        if (strpos($path, 'public/uploads/') === 0) {
            $path = substr($path, strlen('public/'));
        }
        if (strpos($path, 'uploads/') !== 0) {
            return '';
        }
        if (strpos($path, '..') !== false) {
            return '';
        }
        return $path;
    }

    private function publicUrl(string $path): string
    {
        if ($path === '') {
            return '';
        }
        if (function_exists('base_url')) {
            return base_url($path);
        }
        return '/' . ltrim($path, '/');
    }

    private function logActivity(int $companyId, int $userId, string $moduleKey, string $actionKey, string $message): void
    {
        try {
            $db = $this->financeDb();
            if ($companyId <= 0 || !$this->financeTableExists('finance_activity_logs')) {
                return;
            }
            $db->table('finance_activity_logs')->insert(array(
                'company_id' => $companyId,
                'user_id' => $userId > 0 ? $userId : null,
                'module_key' => $moduleKey,
                'action_key' => $actionKey,
                'reference_id' => null,
                'message' => $message,
                'ip_address' => isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : '',
                'created_at' => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) {
            log_message('error', 'Finance shell activity log failed: ' . $e->getMessage());
        }
    }
}
