<?php

namespace App\Models\finance;

use CodeIgniter\Model;
use Config\Finance_Database;

/**
 * FinanceBaseModel
 * Shared finance_db helper, login bridge, permissions, sidebar and activity helpers.
 * PHP 7.4.33 compatible.
 */
class FinanceBaseModel extends Model
{
    protected function financeDb()
    {
        return Finance_Database::ci();
    }

    protected function nowDateTime(): string
    {
        return date('Y-m-d H:i:s');
    }

    public function tableExists(string $table): bool
    {
        try {
            return Finance_Database::tableExists($table);
        } catch (\Throwable $e) {
            log_message('error', 'Finance table check failed for ' . $table . ': ' . $e->getMessage());
            return false;
        }
    }

    public function getDefaultCompanyId(): int
    {
        try {
            $db = $this->financeDb();

            if (!$db->tableExists('finance_companies')) {
                return 0;
            }

            $row = $db->table('finance_companies')
                ->select('id')
                ->where('status', 'active')
                ->orderBy('id', 'ASC')
                ->get()
                ->getRowArray();

            return (int) ($row['id'] ?? 0);
        } catch (\Throwable $e) {
            log_message('error', 'Finance default company failed: ' . $e->getMessage());
            return 0;
        }
    }

    public function getFinanceUserByExternalId(int $externalUserId, string $email = '', int $companyId = 0): array
    {
        $memberships = $this->getFinanceUserMemberships($externalUserId, $email);
        if (empty($memberships)) {
            return array();
        }

        if ($companyId > 0) {
            foreach ($memberships as $row) {
                if ((int) ($row['company_id'] ?? 0) === $companyId) {
                    return $row;
                }
            }
            // Also match via Factor brand when company_id was hydrated from map.
            try {
                $map = (new FinanceTenantFactorMapModel())->findByLocalCompany($companyId, $companyId, 0);
                $wantBrand = strtoupper((string) ($map['factor_brand_id'] ?? ''));
                if ($wantBrand !== '') {
                    foreach ($memberships as $row) {
                        if (strtoupper((string) ($row['factor_brand_id'] ?? '')) === $wantBrand) {
                            return $row;
                        }
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        return is_array($memberships[0] ?? null) ? $memberships[0] : array();
    }

    /**
     * Hydrate operational company_id / external_user_id from Factor fields for app compatibility.
     */
    protected function hydrateFinanceUserFactorScope(array $row): array
    {
        $factorUserId = (int) (($row['user_id'] ?? 0) ?: ($row['external_user_id'] ?? 0));
        if ($factorUserId > 0) {
            $row['user_id'] = $factorUserId;
            $row['external_user_id'] = $factorUserId;
        }
        $factorBrand = strtoupper(trim((string) ($row['factor_brand_id'] ?? ($row['brand_id'] ?? ''))));
        if ($factorBrand !== '' && !preg_match('/^BR[A-Z0-9]+$/', $factorBrand)) {
            $factorBrand = '';
        }
        $factorBranch = trim((string) ($row['factor_branch_id'] ?? ($row['branch_id'] ?? '')));
        if ($factorBranch !== '' && !preg_match('/^BH[A-Z0-9]+$/', $factorBranch)) {
            $factorBranch = '';
        }
        if ($factorBrand !== '') {
            $row['factor_brand_id'] = $factorBrand;
            $row['brand_id'] = $factorBrand;
        }
        if ($factorBranch !== '') {
            $row['factor_branch_id'] = $factorBranch;
        }
        if ($factorBrand !== '' && (int) ($row['company_id'] ?? 0) <= 0) {
            try {
                $map = (new FinanceTenantFactorMapModel())->ensureForAuthorizedFactorBrand($factorBrand, $factorBranch);
                if (!empty($map['company_id'])) {
                    $row['company_id'] = (int) $map['company_id'];
                }
            } catch (\Throwable $e) {
            }
        }
        return $row;
    }

    protected function financeUsersHasField($column): bool
    {
        static $cache = null;
        if ($cache === null) {
            $cache = array();
            try {
                foreach ($this->financeDb()->getFieldNames('finance_users') as $field) {
                    $cache[strtolower((string) $field)] = true;
                }
            } catch (\Throwable $e) {
                $cache = array();
            }
        }
        return !empty($cache[strtolower((string) $column)]);
    }

    /**
     * True when this identity was offboarded from Finance (Delete Employee).
     * Offboarded people must not regain Finance through ERP module leftovers or URL fallback.
     */
    public function isFinanceIdentityOffboarded(int $externalUserId, string $email = '', int $companyId = 0): bool
    {
        if ($externalUserId <= 0 && trim($email) === '') {
            return false;
        }

        try {
            $db = $this->financeDb();
            if (!$db->tableExists('finance_users')) {
                return false;
            }

            $fields = array();
            try {
                foreach ($db->getFieldNames('finance_users') as $field) {
                    $fields[strtolower((string) $field)] = true;
                }
            } catch (\Throwable $e) {
                $fields = array();
            }

            $builder = $db->table('finance_users');
            if ($companyId > 0) {
                if (!empty($fields['company_id'])) {
                    $builder->where('company_id', $companyId);
                } elseif (!empty($fields['factor_brand_id'])) {
                    try {
                        $map = (new FinanceTenantFactorMapModel())->findByLocalCompany($companyId, $companyId, 0);
                        if (!empty($map['factor_brand_id'])) {
                            $builder->where('factor_brand_id', strtoupper((string) $map['factor_brand_id']));
                        }
                    } catch (\Throwable $e) {
                    }
                }
            }
            $builder->groupStart();
            $hasCondition = false;
            if ($externalUserId > 0) {
                if (!empty($fields['external_user_id'])) {
                    $builder->where('external_user_id', $externalUserId);
                    $hasCondition = true;
                }
                if (!empty($fields['user_id'])) {
                    if ($hasCondition) {
                        $builder->orWhere('user_id', $externalUserId);
                    } else {
                        $builder->where('user_id', $externalUserId);
                        $hasCondition = true;
                    }
                }
            }
            $email = strtolower(trim($email));
            if ($email !== '') {
                if ($hasCondition) {
                    $builder->orWhere('work_email', $email);
                    $builder->orWhere('external_email', $email);
                } else {
                    $builder->groupStart()
                        ->where('work_email', $email)
                        ->orWhere('external_email', $email)
                        ->groupEnd();
                }
            }
            $builder->groupEnd();

            $rows = $builder->get()->getResultArray();
            $hasActive = false;
            $hasOffboard = false;
            foreach ($rows as $row) {
                $stamp = (string) ($row['deleted_at'] ?? '');
                $status = strtolower(trim((string) ($row['status'] ?? '')));
                $canLogin = array_key_exists('can_login', $row) ? (int) $row['can_login'] : 1;
                $deleted = $stamp !== '' && $stamp !== '0000-00-00 00:00:00';
                if (!$deleted && $status === 'active' && $canLogin === 1) {
                    $hasActive = true;
                }
                if ($deleted || ($status === 'inactive' && $canLogin === 0)) {
                    $hasOffboard = true;
                }
            }
            return $hasOffboard && !$hasActive;
        } catch (\Throwable $e) {
            log_message('error', 'Finance offboarded identity check failed: ' . $e->getMessage());
        }

        return false;
    }

    /**
     * Active finance_users rows for an external identity, oldest first.
     * Used to pick the correct company when a user is registered under more than one tenant.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getFinanceUserMemberships(int $externalUserId, string $email = ''): array
    {
        if ($externalUserId <= 0 && trim($email) === '') {
            return array();
        }

        try {
            $db = $this->financeDb();

            if (!$db->tableExists('finance_users')) {
                return array();
            }

            $builder = $db->table('finance_users fu');
            $fieldsEarly = array();
            try {
                foreach ($db->getFieldNames('finance_users') as $field) {
                    $fieldsEarly[strtolower((string) $field)] = true;
                }
            } catch (\Throwable $e) {
                $fieldsEarly = array();
            }

            if ($db->tableExists('finance_companies') && !empty($fieldsEarly['company_id'])) {
                $builder->select('fu.*, fu.id AS finance_user_id, fc.company_name, fc.company_code')
                    ->join('finance_companies fc', 'fc.id = fu.company_id', 'left');
            } elseif ($db->tableExists('finance_companies') && !empty($fieldsEarly['factor_brand_id'])) {
                $builder->select('fu.*, fu.id AS finance_user_id, fc.company_name, fc.company_code, fc.id AS mapped_company_id')
                    ->join('finance_companies fc', 'fc.factor_brand_id = fu.brand_id', 'left');
            } else {
                $builder->select('fu.*, fu.id AS finance_user_id');
            }

            if ($externalUserId > 0) {
                $builder->groupStart();
                if (!empty($fieldsEarly['external_user_id'])) {
                    $builder->where('fu.external_user_id', $externalUserId);
                    if (!empty($fieldsEarly['user_id'])) {
                        $builder->orWhere('fu.user_id', $externalUserId);
                    }
                } else {
                    $builder->where('fu.user_id', $externalUserId);
                }
                $builder->groupEnd();
            } elseif (trim($email) !== '') {
                $builder->groupStart()
                    ->where('fu.external_email', trim($email))
                    ->orWhere('fu.work_email', trim($email))
                    ->groupEnd();
            }

            $builder->groupStart()
                ->where('fu.status', 'active')
                ->orWhere('fu.status', null)
                ->orWhere('fu.status', '')
                ->groupEnd();

            $fields = array();
            try {
                foreach ($db->getFieldNames('finance_users') as $field) {
                    $fields[strtolower((string) $field)] = true;
                }
            } catch (\Throwable $e) {
                $fields = array();
            }
            if (!empty($fields['deleted_at'])) {
                $builder->where('fu.deleted_at', null);
            }
            if (!empty($fields['can_login'])) {
                $builder->groupStart()
                    ->where('fu.can_login', 1)
                    ->orWhere('fu.can_login', null)
                    ->groupEnd();
            }

            $rows = $builder->orderBy('fu.id', 'ASC')->get()->getResultArray();
            if (!is_array($rows)) {
                return array();
            }
            $out = array();
            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }
                if ((int) ($row['company_id'] ?? 0) <= 0 && !empty($row['mapped_company_id'])) {
                    $row['company_id'] = (int) $row['mapped_company_id'];
                }
                $out[] = $this->hydrateFinanceUserFactorScope($row);
            }
            return $out;
        } catch (\Throwable $e) {
            log_message('error', 'Finance user memberships load failed: ' . $e->getMessage());
            return array();
        }
    }

    public function resolveFactorBrandFromCompany(int $companyId): string
    {
        if ($companyId <= 0) {
            return '';
        }
        try {
            $map = (new FinanceTenantFactorMapModel())->findByLocalCompany($companyId, $companyId, 0);
            return strtoupper(trim((string) ($map['factor_brand_id'] ?? '')));
        } catch (\Throwable $e) {
            return '';
        }
    }

    public function getFinanceUserRoles(int $financeUserId, int $companyId): array
    {
        if ($financeUserId <= 0 || $companyId <= 0) {
            return array();
        }

        try {
            $db = $this->financeDb();

            if (!$db->tableExists('finance_user_roles') || !$db->tableExists('finance_roles')) {
                return array();
            }

            $builder = $db->table('finance_user_roles fur')
                ->select('fr.id, fr.role_key, fr.role_name')
                ->join('finance_roles fr', 'fr.id = fur.role_id', 'inner')
                ->where('fur.user_id', $financeUserId)
                ->where('fur.status', 'active')
                ->where('fr.status', 'active');
            if ($this->financeTableHasColumn('finance_user_roles', 'brand_id') && !$this->financeTableHasColumn('finance_user_roles', 'company_id')) {
                $brand = $this->resolveFactorBrandFromCompany($companyId);
                if ($brand === '') {
                    return array();
                }
                $builder->where('fur.brand_id', $brand);
                if ($this->financeTableHasColumn('finance_roles', 'factor_brand_id')) {
                    $builder->where('fr.factor_brand_id', $brand);
                }
            } else {
                $builder->where('fur.company_id', $companyId);
            }
            return $builder->orderBy('fr.id', 'ASC')->get()->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'Finance roles load failed: ' . $e->getMessage());
            return array();
        }
    }

    public function getFinanceUserPermissions(int $financeUserId, int $companyId): array
    {
        if ($financeUserId <= 0 || $companyId <= 0) {
            return array();
        }

        try {
            $db = $this->financeDb();

            if (!$db->tableExists('finance_user_roles') || !$db->tableExists('finance_role_permissions') || !$db->tableExists('finance_permissions')) {
                return array();
            }

            $useFactor = $this->financeTableHasColumn('finance_user_roles', 'brand_id')
                && !$this->financeTableHasColumn('finance_user_roles', 'company_id');
            $brand = $useFactor ? $this->resolveFactorBrandFromCompany($companyId) : '';
            if ($useFactor && $brand === '') {
                return array();
            }

            if ($useFactor) {
                $rows = $db->table('finance_user_roles fur')
                    ->select('fp.permission_key')
                    ->join('finance_roles fr', 'fr.id = fur.role_id AND fr.factor_brand_id = fur.brand_id', 'inner')
                    ->join('finance_role_permissions frp', 'frp.role_id = fur.role_id AND frp.factor_brand_id = fur.brand_id', 'inner')
                    ->join('finance_permissions fp', 'fp.id = frp.permission_id', 'inner')
                    ->where('fur.brand_id', $brand)
                    ->where('fur.user_id', $financeUserId)
                    ->where('fur.status', 'active')
                    ->where('fr.status', 'active')
                    ->where('frp.is_allowed', 1)
                    ->where('fp.status', 'active')
                    ->get()
                    ->getResultArray();
            } else {
                $rows = $db->table('finance_user_roles fur')
                    ->select('fp.permission_key')
                    ->join('finance_roles fr', 'fr.id = fur.role_id AND fr.company_id = fur.company_id', 'inner')
                    ->join('finance_role_permissions frp', 'frp.role_id = fur.role_id AND frp.company_id = fur.company_id', 'inner')
                    ->join('finance_permissions fp', 'fp.id = frp.permission_id', 'inner')
                    ->where('fur.company_id', $companyId)
                    ->where('fur.user_id', $financeUserId)
                    ->where('fur.status', 'active')
                    ->where('fr.status', 'active')
                    ->where('frp.is_allowed', 1)
                    ->where('fp.status', 'active')
                    ->get()
                    ->getResultArray();
            }

            $permissions = array();
            foreach ($rows as $row) {
                $permissionKey = trim((string) ($row['permission_key'] ?? ''));
                if ($permissionKey !== '') {
                    $permissions[] = $permissionKey;
                }
            }

            return array_values(array_unique($permissions));
        } catch (\Throwable $e) {
            log_message('error', 'Finance permissions load failed: ' . $e->getMessage());
            return array();
        }
    }

    protected function financeTableHasColumn($table, $column): bool
    {
        static $cache = array();
        $key = strtolower((string) $table . '.' . $column);
        if (array_key_exists($key, $cache)) {
            return $cache[$key];
        }
        try {
            $cache[$key] = $this->financeDb()->fieldExists((string) $column, (string) $table);
        } catch (\Throwable $e) {
            $cache[$key] = false;
        }
        return $cache[$key];
    }

    public function touchLastLogin(int $financeUserId): bool
    {
        if ($financeUserId <= 0) {
            return false;
        }

        try {
            $db = $this->financeDb();

            if (!$db->tableExists('finance_users')) {
                return false;
            }

            $db->table('finance_users')
                ->where('id', $financeUserId)
                ->update(array('last_login_at' => $this->nowDateTime()));

            return true;
        } catch (\Throwable $e) {
            log_message('error', 'Finance last login update failed: ' . $e->getMessage());
            return false;
        }
    }

    public function getSidebarModules(int $companyId, array $permissions): array
    {
        try {
            $db = $this->financeDb();

            if (!$db->tableExists('finance_permissions')) {
                return array();
            }

            $builder = $db->table('finance_permissions')
                ->select('module_key, module_label, MIN(sort_order) AS sort_order')
                ->where('status', 'active')
                ->where('action_key', 'view');

            if (!in_array('*', $permissions, true)) {
                if (empty($permissions)) {
                    return array();
                }
                $builder->whereIn('permission_key', $permissions);
            }

            $rows = $builder
                ->groupBy('module_key, module_label')
                ->orderBy('sort_order', 'ASC')
                ->orderBy('module_label', 'ASC')
                ->get()
                ->getResultArray();

            $modules = array();
            foreach ($rows as $row) {
                $slug = trim((string) ($row['module_key'] ?? ''));
                if ($slug === '') {
                    continue;
                }

                $modules[] = array(
                    'slug' => $slug,
                    'label' => (string) (($row['module_label'] ?? '') ?: ucwords(str_replace('-', ' ', $slug))),
                    'icon' => $this->iconForModule($slug),
                    'sort_order' => (int) ($row['sort_order'] ?? 0),
                );
            }

            return $modules;
        } catch (\Throwable $e) {
            log_message('error', 'Finance sidebar load failed: ' . $e->getMessage());
            return array();
        }
    }

    public function getPageMeta(string $slug): array
    {
        $slug = trim($slug);
        $label = $slug !== '' ? ucwords(str_replace('-', ' ', $slug)) : 'Finance';

        try {
            $db = $this->financeDb();
            if ($slug !== '' && $db->tableExists('finance_permissions')) {
                $row = $db->table('finance_permissions')
                    ->select('module_key, module_label')
                    ->where('module_key', $slug)
                    ->where('status', 'active')
                    ->orderBy('sort_order', 'ASC')
                    ->get()
                    ->getRowArray();

                if (is_array($row) && !empty($row['module_label'])) {
                    $label = (string) $row['module_label'];
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Finance page meta failed: ' . $e->getMessage());
        }

        return array(
            'slug' => $slug,
            'label' => $label,
            'title' => $label,
            'icon' => $this->iconForModule($slug),
        );
    }

    public function getRecentActivityLogs(int $companyId, int $limit = 8): array
    {
        if ($companyId <= 0 || $limit <= 0) {
            return array();
        }

        try {
            $db = $this->financeDb();
            if (!$db->tableExists('finance_activity_logs')) {
                return array();
            }

            return $db->table('finance_activity_logs')
                ->select('id, company_id, user_id, module_key, action_key, reference_id, message, created_at')
                ->where('company_id', $companyId)
                ->orderBy('id', 'DESC')
                ->limit($limit)
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'Finance activity load failed: ' . $e->getMessage());
            return array();
        }
    }

    public function writeActivityLog(int $companyId, int $userId, string $moduleKey, string $actionKey, int $referenceId = 0, string $message = '', string $ipAddress = ''): bool
    {
        if ($companyId <= 0 || trim($moduleKey) === '' || trim($actionKey) === '') {
            return false;
        }

        try {
            $db = $this->financeDb();
            if (!$db->tableExists('finance_activity_logs')) {
                return false;
            }

            $db->table('finance_activity_logs')->insert(array(
                'company_id' => $companyId,
                'user_id' => $userId > 0 ? $userId : null,
                'module_key' => trim($moduleKey),
                'action_key' => trim($actionKey),
                'reference_id' => $referenceId > 0 ? $referenceId : null,
                'message' => trim($message),
                'ip_address' => trim($ipAddress),
                'created_at' => $this->nowDateTime(),
            ));

            return true;
        } catch (\Throwable $e) {
            log_message('error', 'Finance activity write failed: ' . $e->getMessage());
            return false;
        }
    }

    protected function iconForModule(string $slug): string
    {
        $map = array(
            'dashboard' => 'layout-dashboard',
            'company-setup' => 'building-2',
            'general-ledger' => 'book-open-check',
            'accounts-payable' => 'receipt-text',
            'accounts-receivable' => 'hand-coins',
            'banking-cash' => 'landmark',
            'vendor-settlement' => 'hand-coins',
            'vendor-return-settlements' => 'hand-coins',
            'vendor-credits' => 'hand-coins',
            'inventory' => 'boxes',
            'assets' => 'package-check',
            'budget-controls' => 'chart-no-axes-combined',
            'tax-management' => 'badge-percent',
            'payroll-finance' => 'wallet-cards',
            'financial-reports' => 'chart-column-big',
            'settings' => 'settings',
            'parties' => 'users',
            'roles-permissions' => 'shield-check',
        );

        return isset($map[$slug]) ? $map[$slug] : 'circle-dot';
    }

    protected function applyCompanyStatutoryTaxes(int $companyId, string $module, string $tab, array &$data): array
    {
        try {
            $service = new \App\Services\finance\FinanceStatutoryTaxApplicationService($this->financeDb());
            return $service->applyModuleRecord($companyId, $module, $tab, $data);
        } catch (\Throwable $e) {
            log_message('error', 'Company statutory tax apply failed: ' . $e->getMessage());
            return array('applied' => false, 'lines' => array());
        }
    }

    protected function triggerSubLedgerPosting(int $companyId, int $userId, string $module, string $tab, string $table, int $recordId, bool $force = false): array
    {
        if ($companyId <= 0 || $recordId <= 0 || $table === '') {
            return array();
        }

        try {
            $db = $this->financeDb();
            $row = $db->table($table)
                ->where('id', $recordId)
                ->where('company_id', $companyId)
                ->get()
                ->getRowArray();

            if (!is_array($row)) {
                return array(
                    'posted' => false,
                    'success' => false,
                    'message' => 'Record not found for GL posting.',
                );
            }

            $service = new \App\Services\finance\FinanceSubLedgerPostingService($db);
            return $service->afterModuleSave($companyId, $userId, $module, $tab, $table, $recordId, $row, $force);
        } catch (\Throwable $e) {
            log_message('error', 'Sub-ledger GL posting failed for ' . $module . '/' . $tab . ': ' . $e->getMessage());
            return array(
                'posted' => false,
                'success' => false,
                'message' => $e->getMessage(),
            );
        }
    }

    public function postRecordToGl(int $companyId, int $userId, string $module, string $tab, int $recordId): array
    {
        $table = $this->resolveSubLedgerTableForGl($module, $tab);
        if ($table === '') {
            return array('success' => false, 'message' => 'This tab does not support GL posting.');
        }

        return $this->triggerSubLedgerPosting($companyId, $userId, $module, $tab, $table, $recordId, true);
    }

    protected function resolveSubLedgerTableForGl(string $module, string $tab): string
    {
        return '';
    }

    protected function appendGlPostingMessage(string $baseMessage, array $glResult): string
    {
        if (empty($glResult) || !empty($glResult['skipped'])) {
            return $baseMessage;
        }

        $postingMessage = trim((string) ($glResult['message'] ?? ''));
        if ($postingMessage === '') {
            return $baseMessage;
        }

        return $baseMessage . ' ' . $postingMessage;
    }

    /**
     * Posted AP/AR documents must be reversed, not hidden.
     * @return array<string,mixed>|null
     */
    protected function refuseDeleteIfPostedToGl(int $companyId, string $table, int $id)
    {
        $db = $this->financeDb();
        if ($table === '' || $id <= 0 || !$db->tableExists($table)) {
            return null;
        }

        $row = $db->table($table)
            ->where('id', $id)
            ->where('company_id', $companyId)
            ->get()
            ->getRowArray();
        if (!is_array($row)) {
            return array('success' => false, 'message' => 'Record not found.');
        }

        $glStatus = strtolower((string) ($row['gl_posting_status'] ?? ''));
        if ($glStatus === 'posted') {
            return array(
                'success' => false,
                'message' => 'Posted transaction cannot be deleted. Reverse/cancel it instead.',
            );
        }

        $voucherId = (int) ($row['source_voucher_id'] ?? ($row['voucher_id'] ?? 0));
        if ($voucherId > 0 && $db->tableExists('finance_vouchers')) {
            $voucher = $db->table('finance_vouchers')
                ->where('id', $voucherId)
                ->where('company_id', $companyId)
                ->get()
                ->getRowArray();
            $status = strtolower((string) ($voucher['status'] ?? ''));
            if (in_array($status, array('posted', 'reversed'), true)) {
                return array(
                    'success' => false,
                    'message' => 'Posted transaction cannot be deleted. Reverse/cancel it instead.',
                );
            }
        }

        if ($voucherId > 0 && $db->tableExists('finance_gl_ledger_entries')) {
            $gl = $db->table('finance_gl_ledger_entries')
                ->where('company_id', $companyId)
                ->where('voucher_id', $voucherId);
            if ($db->fieldExists('deleted_at', 'finance_gl_ledger_entries')) {
                $gl->where('deleted_at', null);
            }
            if ((int) $gl->countAllResults() > 0) {
                return array(
                    'success' => false,
                    'message' => 'Posted transaction cannot be deleted. Reverse/cancel it instead.',
                );
            }
        }

        return null;
    }
}
