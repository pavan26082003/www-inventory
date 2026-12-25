<?php

namespace App\Models\finance;

/**
 * FinanceCompanySetupModel
 * DB-backed Company Setup / Masters model.
 * No browser seed data and no hardcoded sample rows.
 * PHP 7.4.33 compatible.
 */
class FinanceCompanySetupModel extends FinanceBaseModel
{
    public function getPageData(int $companyId, int $branchId, string $activeTab, array $filters = array()): array
    {
        $tabs = $this->availableTabs($companyId);

        if (empty($tabs)) {
            return array(
                'tabs' => array(),
                'active_tab' => '',
                'config' => array(),
                'rows' => array(),
                'summary' => $this->emptySummary(),
                'options' => $this->getOptions($companyId),
                'message' => 'No Finance master tables were found in finance_db.',
            );
        }

        if ($activeTab === '' || !isset($tabs[$activeTab])) {
            $keys = array_keys($tabs);
            $activeTab = (string) ($keys[0] ?? '');
        }

        $config = $tabs[$activeTab];
        $rows = $this->getRows($companyId, $branchId, $activeTab, $filters);

        return array(
            'tabs' => array_values($tabs),
            'active_tab' => $activeTab,
            'config' => $config,
            'rows' => $rows,
            'summary' => $this->getSummary($companyId, $activeTab, $rows),
            'options' => $this->getOptions($companyId),
            'message' => '',
        );
    }

    public function availableTabs(int $companyId): array
    {
        $all = $this->tabRegistry();
        $tabs = array();

        foreach ($all as $key => $config) {
            if (!empty($config['custom_ui']) && (string) $config['custom_ui'] === 'tax_statutory') {
                try {
                    $taxModel = new \App\Models\finance\FinanceTaxStatutoryRuleModel();
                    $taxModel->ensureInstalled($companyId, null);
                } catch (\Throwable $e) {
                    log_message('error', 'Finance tax statutory install failed: ' . $e->getMessage());
                }
            }

            if ($this->tableExists((string) $config['table'])) {
                $tabs[$key] = $config;
            }
        }

        return $tabs;
    }

    public function tabRegistry(): array
    {
        return array(
            'companies' => array(
                'key' => 'companies',
                'label' => 'Company Profile',
                'title' => 'Company profile & legal details',
                'table' => 'finance_companies',
                'primary_key' => 'id',
                'scope' => 'own_company_record',
                'allow_create' => false,
                'allow_delete' => false,
                'uses_settings' => true,
                'columns' => array('id', 'company_code', 'company_name', 'legal_name', 'gstin', 'pan_no', 'email', 'phone', 'city', 'state', 'country', 'base_currency', 'financial_year_start', 'status'),
                'fields' => array(
                    $this->field('company_code', 'Company Code', 'text', true),
                    $this->field('company_name', 'Company Name', 'text', true),
                    $this->field('legal_name', 'Legal Name', 'text', false),
                    $this->field('gstin', 'GST Number', 'text', false),
                    $this->field('pan_no', 'PAN Number', 'text', false),
                    $this->field('email', 'Email', 'email', false),
                    $this->field('phone', 'Phone', 'text', false),
                    $this->field('address_line', 'Address', 'textarea', false),
                    $this->field('city', 'City', 'text', false),
                    $this->field('state', 'State', 'text', false),
                    $this->field('country', 'Country', 'text', false),
                    $this->field('base_currency', 'Base Currency', 'text', true),
                    $this->field('financial_year_start', 'Financial Year Start', 'text', true),
                    $this->field('status', 'Status', 'select', true, $this->statusOptions()),
                ),
            ),
            'branches' => array(
                'key' => 'branches',
                'label' => 'Branches',
                'title' => 'Branch register',
                'table' => 'finance_branches',
                'primary_key' => 'id',
                'scope' => 'company_id',
                'allow_create' => true,
                'allow_delete' => true,
                'columns' => array('id', 'branch_code', 'branch_name', 'city', 'state', 'country', 'status'),
                'fields' => array(
                    $this->field('branch_code', 'Branch Code', 'text', true),
                    $this->field('branch_name', 'Branch Name', 'text', true),
                    $this->field('city', 'City', 'text', false),
                    $this->field('state', 'State', 'text', false),
                    $this->field('country', 'Country', 'text', false),
                    $this->field('status', 'Status', 'select', true, $this->statusOptions()),
                ),
            ),
            'users' => array(
                'key' => 'users',
                'label' => 'Finance Users',
                'title' => 'Finance user register',
                'table' => 'finance_users',
                'primary_key' => 'id',
                'scope' => 'company_id',
                'allow_create' => true,
                'allow_delete' => true,
                'columns' => array('id', 'external_user_id', 'branch_id', 'display_name', 'work_email', 'phone', 'user_type', 'role_title', 'can_login', 'status'),
                'fields' => array(
                    $this->field('external_user_id', 'Main Website User ID', 'number', true),
                    $this->field('branch_id', 'Branch', 'select', false, array(), 'branches'),
                    $this->field('user_name', 'Username', 'text', true),
                    $this->field('display_name', 'Display Name', 'text', true),
                    $this->field('external_email', 'External Email', 'email', false),
                    $this->field('work_email', 'Work Email', 'email', false),
                    $this->field('phone', 'Phone', 'text', false),
                    $this->field('user_type', 'User Type', 'select', true, array(
                        array('value' => 'finance_admin', 'label' => 'Finance Admin'),
                        array('value' => 'finance_user', 'label' => 'Finance User'),
                    )),
                    $this->field('role_title', 'Role Title', 'text', false),
                    $this->field('can_login', 'Can Login', 'select', true, array(
                        array('value' => '1', 'label' => 'Yes'),
                        array('value' => '0', 'label' => 'No'),
                    )),
                    $this->field('status', 'Status', 'select', true, $this->statusOptions()),
                ),
            ),
            'parties' => array(
                'key' => 'parties',
                'label' => 'Customers & Vendors',
                'title' => 'Customer and vendor register',
                'table' => 'finance_parties',
                'primary_key' => 'id',
                'scope' => 'company_id',
                'allow_create' => true,
                'allow_delete' => true,
                'columns' => array(
                    'id', 'party_type', 'party_code', 'party_name', 'factor_user_id', 'gstin', 'pan_no',
                    'contact_name', 'phone', 'city', 'credit_days', 'opening_balance', 'status',
                ),
                'fields' => array(
                    $this->field('party_type', 'Type', 'select', true, array(
                        array('value' => 'customer', 'label' => 'Customer'),
                        array('value' => 'vendor', 'label' => 'Vendor'),
                        array('value' => 'both', 'label' => 'Customer & Vendor'),
                    )),
                    $this->field('factor_user_id', 'eFactor User ID', 'number', false),
                    $this->field('party_code', 'Code', 'text', false),
                    $this->field('party_name', 'Name', 'text', true),
                    $this->field('contact_name', 'Contact Person', 'text', false),
                    $this->field('email', 'Email', 'email', false),
                    $this->field('phone', 'Phone', 'text', false),
                    $this->field('billing_address', 'Billing Address', 'textarea', false),
                    $this->field('city', 'City', 'text', false),
                    $this->field('state', 'State', 'text', false),
                    $this->field('country', 'Country', 'text', false),
                    $this->field('gstin', 'GSTIN', 'text', false),
                    $this->field('pan_no', 'PAN', 'text', false),
                    $this->field('payment_terms', 'Payment Terms', 'text', false),
                    $this->field('credit_days', 'Credit Days', 'number', false),
                    $this->field('opening_balance', 'Opening Balance', 'number', false),
                    $this->field('receivable_ledger_id', 'Receivable Ledger', 'select', false, array(), 'receivable_ledgers'),
                    $this->field('payable_ledger_id', 'Payable Ledger', 'select', false, array(), 'payable_ledgers'),
                    $this->field('status', 'Status', 'select', true, $this->statusOptions()),
                ),
            ),
            'tax_statutory' => array(
                'key' => 'tax_statutory',
                'label' => 'Tax & Statutory',
                'title' => 'Tax & statutory rules',
                'table' => 'finance_tax_statutory_rules',
                'primary_key' => 'id',
                'scope' => 'company_id',
                'allow_create' => false,
                'allow_delete' => false,
                'custom_ui' => 'tax_statutory',
                'columns' => array(),
                'fields' => array(),
            ),
        );
    }

    private function field(string $name, string $label, string $type, bool $required, array $options = array(), string $options_key = ''): array
    {
        return array(
            'name' => $name,
            'label' => $label,
            'type' => $type,
            'required' => $required ? 1 : 0,
            'options' => $options,
            'options_key' => $options_key,
        );
    }

    private function statusOptions(): array
    {
        return array(
            array('value' => 'active', 'label' => 'Active'),
            array('value' => 'inactive', 'label' => 'Inactive'),
            array('value' => 'draft', 'label' => 'Draft'),
            array('value' => 'pending', 'label' => 'Pending'),
        );
    }

    public function getRows(int $companyId, int $branchId, string $tab, array $filters = array()): array
    {
        if ($tab === 'companies') {
            return $this->getCompanyProfileRows($companyId, $filters);
        }

        if ($tab === 'tax_statutory') {
            return array();
        }

        $tabs = $this->availableTabs($companyId);
        if (!isset($tabs[$tab])) {
            return array();
        }

        $config = $tabs[$tab];
        $table = (string) $config['table'];
        $columns = $this->safeColumns($config);
        $search = trim((string) ($filters['search'] ?? ''));
        $status = trim((string) ($filters['status'] ?? ''));
        $period = trim((string) ($filters['period'] ?? ''));
        $fromDate = trim((string) ($filters['from_date'] ?? ''));
        $toDate = trim((string) ($filters['to_date'] ?? ''));

        try {
            $db = $this->financeDb();
            $builder = $db->table($table)->select(implode(',', $columns));

            $this->applyScope($builder, $config, $companyId, $branchId);

            if ($status !== '' && $status !== 'all' && in_array('status', $columns, true)) {
                $builder->where('status', $status);
            }

            if ($search !== '') {
                $searchable = $this->searchableColumns($columns);
                if (!empty($searchable)) {
                    $builder->groupStart();
                    foreach ($searchable as $idx => $column) {
                        if ($idx === 0) {
                            $builder->like($column, $search);
                        } else {
                            $builder->orLike($column, $search);
                        }
                    }
                    $builder->groupEnd();
                }
            }

            if (in_array('created_at', $columns, true)) {
                $this->applyDateFilter($builder, $period, $fromDate, $toDate);
            }

            return $builder->orderBy('id', 'DESC')->limit(1000)->get()->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'Finance company setup rows failed: ' . $e->getMessage());
            return array();
        }
    }

    private function safeColumns(array $config): array
    {
        $columns = isset($config['columns']) && is_array($config['columns']) ? $config['columns'] : array('id');

        if (!in_array('created_at', $columns, true)) {
            $columns[] = 'created_at';
        }
        if (!in_array('updated_at', $columns, true)) {
            $columns[] = 'updated_at';
        }

        return array_values(array_unique($columns));
    }

    private function searchableColumns(array $columns): array
    {
        $blocked = array('id', 'company_id', 'branch_id', 'created_at', 'updated_at', 'can_login', 'is_system');
        $out = array();
        foreach ($columns as $column) {
            if (!in_array($column, $blocked, true)) {
                $out[] = $column;
            }
        }
        return $out;
    }

    private function applyScope($builder, array $config, int $companyId, int $branchId): void
    {
        $scope = (string) ($config['scope'] ?? '');

        if ($scope === 'company_id') {
            $builder->where('company_id', $companyId);
        } elseif ($scope === 'own_company_record') {
            $builder->where('id', $companyId);
        }

        // Finance Users register is company-wide so owners always see every member.
        // Branch remains a column on each user; do not hide rows when the shell
        // branch selector is set to Head Office / another branch.
        if ($branchId > 0
            && (string) ($config['key'] ?? '') !== 'users'
            && !empty($config['filter_by_branch'])
        ) {
            $builder->where('branch_id', $branchId);
        }
    }

    private function applyDateFilter($builder, string $period, string $fromDate, string $toDate): void
    {
        if ($period === '' || $period === 'all') {
            return;
        }

        $today = date('Y-m-d');
        if ($period === 'today') {
            $builder->where('DATE(created_at)', $today);
        } elseif ($period === 'week') {
            $builder->where('DATE(created_at) >=', date('Y-m-d', strtotime('monday this week')));
            $builder->where('DATE(created_at) <=', date('Y-m-d', strtotime('sunday this week')));
        } elseif ($period === 'month') {
            $builder->where('DATE(created_at) >=', date('Y-m-01'));
            $builder->where('DATE(created_at) <=', date('Y-m-t'));
        } elseif ($period === 'year') {
            $builder->where('DATE(created_at) >=', date('Y-01-01'));
            $builder->where('DATE(created_at) <=', date('Y-12-31'));
        } elseif ($period === 'custom') {
            if ($fromDate !== '') {
                $builder->where('DATE(created_at) >=', $fromDate);
            }
            if ($toDate !== '') {
                $builder->where('DATE(created_at) <=', $toDate);
            }
        }
    }

    private function emptySummary(): array
    {
        return array(
            'total_records' => 0,
            'active_records' => 0,
            'inactive_records' => 0,
            'table_name' => '',
        );
    }

    public function getSummary(int $companyId, string $tab, array $filteredRows): array
    {
        $tabs = $this->availableTabs($companyId);
        if (!isset($tabs[$tab])) {
            return $this->emptySummary();
        }

        $config = $tabs[$tab];
        $table = (string) $config['table'];

        try {
            $db = $this->financeDb();
            $totalBuilder = $db->table($table);
            $activeBuilder = $db->table($table);
            $inactiveBuilder = $db->table($table);

            $this->applyScope($totalBuilder, $config, $companyId, 0);
            $this->applyScope($activeBuilder, $config, $companyId, 0);
            $this->applyScope($inactiveBuilder, $config, $companyId, 0);

            $total = (int) $totalBuilder->countAllResults();
            $active = (int) $activeBuilder->where('status', 'active')->countAllResults();
            $inactive = (int) $inactiveBuilder->where('status', 'inactive')->countAllResults();

            return array(
                'total_records' => $total,
                'active_records' => $active,
                'inactive_records' => $inactive,
                'filtered_records' => count($filteredRows),
                'table_name' => $table,
            );
        } catch (\Throwable $e) {
            log_message('error', 'Finance company setup summary failed: ' . $e->getMessage());
            return $this->emptySummary();
        }
    }

    public function getOptions(int $companyId): array
    {
        $options = array(
            'branches' => array(),
            'users' => array(),
            'receivable_ledgers' => array(),
            'payable_ledgers' => array(),
        );

        try {
            $db = $this->financeDb();

            if ($db->tableExists('finance_branches')) {
                $rows = $db->table('finance_branches')
                    ->select('id, branch_code, branch_name')
                    ->where('company_id', $companyId)
                    ->where('status', 'active')
                    ->orderBy('branch_name', 'ASC')
                    ->get()
                    ->getResultArray();
                foreach ($rows as $row) {
                    $label = trim((string) ($row['branch_name'] ?? ''));
                    $code = trim((string) ($row['branch_code'] ?? ''));
                    $options['branches'][] = array('value' => (string) ((int) $row['id']), 'label' => trim($label . ($code !== '' ? ' (' . $code . ')' : '')));
                }
            }

            if ($db->tableExists('finance_users')) {
                $rows = $db->table('finance_users')
                    ->select('id, display_name, work_email')
                    ->where('company_id', $companyId)
                    ->where('status', 'active')
                    ->orderBy('display_name', 'ASC')
                    ->get()
                    ->getResultArray();
                foreach ($rows as $row) {
                    $label = trim((string) ($row['display_name'] ?? ''));
                    $email = trim((string) ($row['work_email'] ?? ''));
                    $options['users'][] = array('value' => (string) ((int) $row['id']), 'label' => trim($label . ($email !== '' ? ' - ' . $email : '')));
                }
            }

            if ($db->tableExists('finance_gl_accounts')) {
                $builder = $db->table('finance_gl_accounts');
                if ($db->fieldExists('deleted_at', 'finance_gl_accounts')) {
                    $builder->where('deleted_at', null);
                }
                $builder->where('company_id', $companyId);
                if ($db->fieldExists('status', 'finance_gl_accounts')) {
                    $builder->where('status', 'active');
                }
                $accounts = $builder->orderBy('account_name', 'ASC')->get()->getResultArray();
                foreach ($accounts as $row) {
                    $id = (string) ((int) ($row['id'] ?? 0));
                    $label = trim((string) (($row['account_code'] ?? '') . ' - ' . ($row['account_name'] ?? '')));
                    $role = strtolower((string) ($row['ledger_role'] ?? ''));
                    $type = strtolower((string) ($row['account_type'] ?? ''));
                    $parent = strtolower((string) ($row['parent_account'] ?? ($row['group_name'] ?? '')));
                    $option = array('value' => $id, 'label' => $label);
                    $isRecv = $role === 'customer' || strpos($parent, 'receivable') !== false || ($type === 'asset' && strpos($parent, 'current') !== false);
                    $isPay = $role === 'vendor' || strpos($parent, 'payable') !== false || $type === 'liability';
                    if ($isRecv || $role === '' || $role === 'general') {
                        $options['receivable_ledgers'][] = $option;
                    }
                    if ($isPay || $role === '' || $role === 'general') {
                        $options['payable_ledgers'][] = $option;
                    }
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Finance options load failed: ' . $e->getMessage());
        }

        return $options;
    }

    public function saveRecord(int $companyId, int $userId, string $tab, array $payload, int $id = 0): array
    {
        if ($tab === 'companies') {
            return $this->saveCompanyProfile($companyId, $userId, $payload, $id);
        }

        $tabs = $this->availableTabs($companyId);
        if (!isset($tabs[$tab])) {
            return array('success' => false, 'message' => 'Invalid company setup register.');
        }

        $config = $tabs[$tab];
        $table = (string) $config['table'];
        $fields = isset($config['fields']) && is_array($config['fields']) ? $config['fields'] : array();
        $now = date('Y-m-d H:i:s');
        $data = array();

        foreach ($fields as $field) {
            $name = (string) ($field['name'] ?? '');
            if ($name === '') {
                continue;
            }

            $required = !empty($field['required']);
            $value = isset($payload[$name]) ? $payload[$name] : null;

            if ($required && ($value === null || trim((string) $value) === '')) {
                return array('success' => false, 'message' => (string) ($field['label'] ?? $name) . ' is required.');
            }

            $data[$name] = $this->castValue($name, $value);
        }

        if (isset($data['status'])) {
            $data['status'] = $this->normalizeStatus((string) $data['status']);
        }

        if ($tab === 'roles') {
            if (empty($data['role_key'])) {
                $data['role_key'] = $this->makeKey((string) ($data['role_name'] ?? ''));
            } else {
                $data['role_key'] = $this->makeKey((string) $data['role_key']);
            }
            if ($id <= 0) {
                $data['is_system'] = 0;
            }
        }

        try {
            $db = $this->financeDb();

            if ($id > 0) {
                $existing = $this->findScopedRecord($companyId, $tab, $id);
                if (empty($existing)) {
                    return array('success' => false, 'message' => 'Record not found or not accessible.');
                }

                if ($tab === 'roles' && (int) ($existing['is_system'] ?? 0) === 1) {
                    unset($data['role_key']);
                    unset($data['status']);
                }

                $data['updated_at'] = $now;
                $db->table($table)->where('id', $id)->update($data);
                $this->writeActivityLog($companyId, $userId, 'company-setup', 'update_' . $tab, $id, 'Updated ' . $config['label'], '');

                return array('success' => true, 'message' => 'Record updated.', 'id' => $id);
            }

            if (empty($config['allow_create'])) {
                return array('success' => false, 'message' => 'Creating records is disabled for this register.');
            }

            if ((string) ($config['scope'] ?? '') === 'company_id') {
                $data['company_id'] = $companyId;
            }

            $data['created_at'] = $now;
            $data['updated_at'] = $now;

            $db->table($table)->insert($data);
            $newId = (int) $db->insertID();
            $this->writeActivityLog($companyId, $userId, 'company-setup', 'create_' . $tab, $newId, 'Created ' . $config['label'], '');

            return array('success' => true, 'message' => 'Record created.', 'id' => $newId);
        } catch (\Throwable $e) {
            log_message('error', 'Finance company setup save failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Database save failed: ' . $e->getMessage());
        }
    }

    public function deleteRecord(int $companyId, int $userId, string $tab, int $id): array
    {
        $tabs = $this->availableTabs($companyId);
        if (!isset($tabs[$tab]) || $id <= 0) {
            return array('success' => false, 'message' => 'Invalid record.');
        }

        $config = $tabs[$tab];
        if (empty($config['allow_delete'])) {
            return array('success' => false, 'message' => 'Deleting is disabled for this register.');
        }

        $existing = $this->findScopedRecord($companyId, $tab, $id);
        if (empty($existing)) {
            return array('success' => false, 'message' => 'Record not found or not accessible.');
        }

        if ($tab === 'roles') {
            if ((int) ($existing['is_system'] ?? 0) === 1) {
                return array('success' => false, 'message' => 'System roles cannot be deleted.');
            }
            if ($this->roleHasUsers($companyId, $id)) {
                return array('success' => false, 'message' => 'Remove users from this role before deleting it.');
            }
        }

        try {
            $db = $this->financeDb();
            $table = (string) $config['table'];

            $db->table($table)
                ->where('id', $id)
                ->update(array('status' => 'inactive', 'updated_at' => date('Y-m-d H:i:s')));

            $this->writeActivityLog($companyId, $userId, 'company-setup', 'deactivate_' . $tab, $id, 'Deactivated ' . $config['label'], '');
            return array('success' => true, 'message' => 'Record deactivated.', 'id' => $id);
        } catch (\Throwable $e) {
            log_message('error', 'Finance company setup delete failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Database delete failed: ' . $e->getMessage());
        }
    }

    public function findScopedRecord(int $companyId, string $tab, int $id): array
    {
        $tabs = $this->availableTabs($companyId);
        if (!isset($tabs[$tab]) || $id <= 0) {
            return array();
        }

        try {
            $db = $this->financeDb();
            $config = $tabs[$tab];
            $builder = $db->table((string) $config['table'])->where('id', $id);
            $this->applyScope($builder, $config, $companyId, 0);
            $row = $builder->get()->getRowArray();
            return is_array($row) ? $row : array();
        } catch (\Throwable $e) {
            log_message('error', 'Finance scoped record failed: ' . $e->getMessage());
            return array();
        }
    }

    private function castValue(string $name, $value)
    {
        if ($value === null || $value === '') {
            if (in_array($name, array('branch_id', 'manager_user_id'), true)) {
                return null;
            }
            return '';
        }

        if (in_array($name, array('external_user_id', 'factor_user_id', 'branch_id', 'manager_user_id', 'can_login', 'credit_days', 'receivable_ledger_id', 'payable_ledger_id'), true)) {
            if ($value === null || $value === '') {
                return in_array($name, array('receivable_ledger_id', 'payable_ledger_id', 'branch_id', 'manager_user_id', 'factor_user_id'), true) ? null : 0;
            }
            return (int) $value;
        }

        if (in_array($name, array('tax_rate', 'purchase_rate', 'sale_rate', 'opening_balance'), true)) {
            return (float) $value;
        }

        return trim((string) $value);
    }

    private function normalizeStatus(string $status): string
    {
        $status = strtolower(trim($status));
        return in_array($status, array('active', 'inactive', 'draft', 'pending'), true) ? $status : 'active';
    }

    private function makeKey(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9]+/', '_', $value);
        $value = trim((string) $value, '_');
        return $value !== '' ? $value : 'record_' . date('YmdHis');
    }

    private function roleHasUsers(int $companyId, int $roleId): bool
    {
        try {
            $db = $this->financeDb();
            if (!$db->tableExists('finance_user_roles')) {
                return false;
            }

            return (int) $db->table('finance_user_roles')
                ->where('company_id', $companyId)
                ->where('role_id', $roleId)
                ->where('status', 'active')
                ->countAllResults() > 0;
        } catch (\Throwable $e) {
            return true;
        }
    }

    private function getCompanyProfileRows(int $companyId, array $filters = array()): array
    {
        if ($companyId <= 0) {
            return array();
        }

        try {
            $db = $this->financeDb();
            $builder = $db->table('finance_companies fc')
                ->select('fc.id, fc.company_code, fc.company_name, fc.legal_name, fc.base_currency, fc.financial_year_start, fc.status, fc.created_at, fc.updated_at')
                ->where('fc.id', $companyId);

            $hasSettings = $db->tableExists('finance_company_settings');
            if ($hasSettings) {
                $builder->select('fcs.gstin, fcs.pan_no, fcs.email, fcs.phone, fcs.address_line, fcs.city, fcs.state, fcs.country')
                    ->join('finance_company_settings fcs', 'fcs.company_id = fc.id', 'left');
            }

            $status = trim((string) ($filters['status'] ?? ''));
            if ($status !== '' && $status !== 'all') {
                $builder->where('fc.status', $status);
            }

            $search = trim((string) ($filters['search'] ?? ''));
            if ($search !== '') {
                $builder->groupStart()
                    ->like('fc.company_code', $search)
                    ->orLike('fc.company_name', $search)
                    ->orLike('fc.legal_name', $search)
                    ->orLike('fc.base_currency', $search);
                if ($hasSettings) {
                    $builder->orLike('fcs.gstin', $search)
                        ->orLike('fcs.pan_no', $search)
                        ->orLike('fcs.email', $search)
                        ->orLike('fcs.phone', $search)
                        ->orLike('fcs.city', $search)
                        ->orLike('fcs.state', $search);
                }
                $builder->groupEnd();
            }

            $rows = $builder->orderBy('fc.id', 'ASC')->limit(10)->get()->getResultArray();
            if (!is_array($rows)) {
                return array();
            }

            if (!$hasSettings) {
                foreach ($rows as $idx => $row) {
                    $rows[$idx]['gstin'] = '';
                    $rows[$idx]['pan_no'] = '';
                    $rows[$idx]['email'] = '';
                    $rows[$idx]['phone'] = '';
                    $rows[$idx]['address_line'] = '';
                    $rows[$idx]['city'] = '';
                    $rows[$idx]['state'] = '';
                    $rows[$idx]['country'] = '';
                }
            }

            return $rows;
        } catch (\Throwable $e) {
            log_message('error', 'Finance company profile rows failed: ' . $e->getMessage());
            return array();
        }
    }

    private function saveCompanyProfile(int $companyId, int $userId, array $payload, int $id = 0): array
    {
        if ($companyId <= 0) {
            return array('success' => false, 'message' => 'Company not found.');
        }

        $recordId = $id > 0 ? $id : $companyId;
        if ($recordId !== $companyId) {
            return array('success' => false, 'message' => 'Record not found or not accessible.');
        }

        $tabs = $this->tabRegistry();
        $config = $tabs['companies'] ?? array();
        $fields = isset($config['fields']) && is_array($config['fields']) ? $config['fields'] : array();
        $now = date('Y-m-d H:i:s');

        $companyFields = array('company_code', 'company_name', 'legal_name', 'base_currency', 'financial_year_start', 'status');
        $settingsFields = array('gstin', 'pan_no', 'email', 'phone', 'address_line', 'city', 'state', 'country');
        $companyData = array();
        $settingsData = array();

        foreach ($fields as $field) {
            $name = (string) ($field['name'] ?? '');
            if ($name === '') {
                continue;
            }

            $required = !empty($field['required']);
            $value = isset($payload[$name]) ? $payload[$name] : null;

            if ($required && ($value === null || trim((string) $value) === '')) {
                return array('success' => false, 'message' => (string) ($field['label'] ?? $name) . ' is required.');
            }

            $cast = $this->castValue($name, $value);
            if (in_array($name, $companyFields, true)) {
                $companyData[$name] = $cast;
            } elseif (in_array($name, $settingsFields, true)) {
                $settingsData[$name] = $cast;
            }
        }

        if (isset($companyData['status'])) {
            $companyData['status'] = $this->normalizeStatus((string) $companyData['status']);
        }

        try {
            $db = $this->financeDb();
            if (!$db->tableExists('finance_companies')) {
                return array('success' => false, 'message' => 'Company table not found.');
            }

            $companyData['updated_at'] = $now;
            $companyData = $this->filterByColumns('finance_companies', $companyData);
            if (!empty($companyData)) {
                $db->table('finance_companies')->where('id', $companyId)->update($companyData);
            }

            if ($db->tableExists('finance_company_settings') && !empty($settingsData)) {
                $settingsData['company_id'] = $companyId;
                $settingsData['updated_at'] = $now;
                $settingsData = $this->filterByColumns('finance_company_settings', $settingsData);

                $existing = $db->table('finance_company_settings')
                    ->where('company_id', $companyId)
                    ->get()
                    ->getRowArray();

                if (is_array($existing) && !empty($existing)) {
                    $db->table('finance_company_settings')->where('company_id', $companyId)->update($settingsData);
                } else {
                    $settingsData['created_at'] = $now;
                    $db->table('finance_company_settings')->insert($settingsData);
                }
            }

            $this->writeActivityLog($companyId, $userId, 'company-setup', 'update_companies', $companyId, 'Updated company profile', '');

            return array('success' => true, 'message' => 'Company profile updated.', 'id' => $companyId);
        } catch (\Throwable $e) {
            log_message('error', 'Finance company profile save failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Database save failed: ' . $e->getMessage());
        }
    }

    private function filterByColumns(string $table, array $data): array
    {
        try {
            $db = $this->financeDb();
            $out = array();
            foreach ($data as $key => $value) {
                if ($db->fieldExists((string) $key, $table)) {
                    $out[$key] = $value;
                }
            }
            return $out;
        } catch (\Throwable $e) {
            return $data;
        }
    }
}
