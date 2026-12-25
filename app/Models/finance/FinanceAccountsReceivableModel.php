<?php

namespace App\Models\finance;

/**
 * FinanceAccountsReceivableModel
 * Accounts Receivable connected to posted General Ledger entries.
 * PHP 7.4.33 compatible.
 */
class FinanceAccountsReceivableModel extends FinanceBaseModel
{
    /**
     * Keep CI BaseModel safe even when inherited helpers call builder().
     * Most page queries below use financeDb()->table(...) directly.
     */
    protected $table = 'finance_ar_receivables';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    private $defaultPerPage = 8;

    public function getPageData(int $companyId, array $filters): array
    {
        $tab = $this->safeTab((string)($filters['tab'] ?? 'ledger'));
        $page = max(1, (int)($filters['page'] ?? 1));
        $perPage = max(1, min(100, (int)($filters['per_page'] ?? $this->defaultPerPage)));
        $filters['tab'] = $tab;
        $rowsResult = $this->getRows($companyId, $tab, $filters, $page, $perPage);

        return array(
            'tabs' => $this->publicTabs(),
            'active_tab' => $tab,
            'companies' => $this->getCompanies($companyId),
            'branches' => $this->getBranches($companyId),
            'filters' => $this->normalizeFilters($filters),
            'rows' => $rowsResult['rows'],
            'pagination' => $rowsResult['pagination'],
            'kpis' => $this->getKpis($companyId, $filters),
            'analytics' => $this->getAnalytics($companyId, $filters),
            'detail' => $this->getKpiDetail($companyId, $filters),
            'diagnostics' => $this->diagnostics($companyId),
            'generated_at' => date('Y-m-d H:i:s'),
        );
    }

    public function saveRecord(int $companyId, int $userId, string $tab, array $payload): array
    {
        $tab = $this->safeTab($tab);
        $cfg = $this->tabConfig()[$tab];
        if (!empty($cfg['read_only'])) {
            return array('success' => false, 'message' => 'This tab is calculated from posted vouchers and cannot be edited here. Create/post receipt or sales vouchers from the Vouchers module.', 'row' => array());
        }
        $db = $this->financeDb();
        if (!$db->tableExists($cfg['table'])) {
            return array('success' => false, 'message' => 'Accounts Receivable table is missing: ' . $cfg['table'], 'row' => array());
        }
        $id = $this->positiveInt($payload['id'] ?? ($payload['_id'] ?? 0));
        $now = date('Y-m-d H:i:s');
        $data = array('company_id' => $companyId, 'updated_by' => $userId > 0 ? $userId : null, 'updated_at' => $now);
        foreach ($cfg['save_columns'] as $column => $type) {
            if (array_key_exists($column, $payload)) {
                $data[$column] = $this->castValue($payload[$column], $type);
            }
        }
        if (array_key_exists('branch_id', $cfg['save_columns']) && empty($data['branch_id'])) {
            $data['branch_id'] = null;
        }
        $this->applyCompanyStatutoryTaxes($companyId, 'accounts-receivable', $tab, $data);
        $data = $this->normalizeCalculatedColumns($tab, $data);
        $referenceColumn = (string)$cfg['reference_column'];
        if (empty($data[$referenceColumn])) {
            $data[$referenceColumn] = $this->nextReference($companyId, $tab);
        }
        // Skip columns not yet present (standalone ALTER may still be pending).
        $tableFields = $db->getFieldNames($cfg['table']);
        if (is_array($tableFields) && !empty($tableFields)) {
            $filtered = array();
            foreach ($data as $key => $value) {
                if (in_array($key, $tableFields, true)) {
                    $filtered[$key] = $value;
                }
            }
            $data = $filtered;
        }
        if ($id > 0) {
            $exists = $db->table($cfg['table'])->where('id', $id)->where('company_id', $companyId)->where('deleted_at', null)->get()->getRowArray();
            if (!is_array($exists)) {
                return array('success' => false, 'message' => 'Record was not found or already deleted.', 'row' => array());
            }
            $db->table($cfg['table'])->where('id', $id)->where('company_id', $companyId)->update($data);
        } else {
            $data['created_by'] = $userId > 0 ? $userId : null;
            $data['created_at'] = $now;
            $data['deleted_at'] = null;
            $db->table($cfg['table'])->insert($data);
            $id = (int)$db->insertID();
        }
        $this->logActivity($companyId, $userId, 'save', $id, $tab);

        $glResult = $this->triggerSubLedgerPosting(
            $companyId,
            $userId,
            'accounts-receivable',
            $tab,
            (string) $cfg['table'],
            $id
        );

        return array(
            'success' => true,
            'message' => $this->appendGlPostingMessage('Accounts Receivable record saved successfully.', $glResult),
            'row' => $this->getSingleRow($companyId, $tab, $id),
            'gl_posting' => $glResult,
        );
    }

    public function deleteRecord(int $companyId, string $tab, int $id, int $userId): array
    {
        $tab = $this->safeTab($tab);
        $cfg = $this->tabConfig()[$tab];
        if (!empty($cfg['read_only'])) {
            return array('success' => false, 'message' => 'Posted ledger rows are read-only. Reverse/cancel the voucher instead.');
        }
        if ($id <= 0) {
            return array('success' => false, 'message' => 'Invalid record ID.');
        }
        $db = $this->financeDb();
        if (!$db->tableExists($cfg['table'])) {
            return array('success' => false, 'message' => 'Accounts Receivable table is missing: ' . $cfg['table']);
        }
        $postedBlock = $this->refuseDeleteIfPostedToGl($companyId, (string) $cfg['table'], $id);
        if ($postedBlock !== null) {
            return $postedBlock;
        }
        $db->table($cfg['table'])->where('id', $id)->where('company_id', $companyId)->update(array('deleted_at' => date('Y-m-d H:i:s'), 'updated_by' => $userId > 0 ? $userId : null, 'updated_at' => date('Y-m-d H:i:s')));
        $this->logActivity($companyId, $userId, 'delete', $id, $tab);
        return array('success' => true, 'id' => $id);
    }

    public function duplicateRecord(int $companyId, string $tab, int $id, int $userId): array
    {
        $tab = $this->safeTab($tab);
        $cfg = $this->tabConfig()[$tab];
        if (!empty($cfg['read_only'])) {
            return array('success' => false, 'message' => 'Calculated ledger rows cannot be duplicated.');
        }
        if ($id <= 0) {
            return array('success' => false, 'message' => 'Invalid record ID.');
        }
        $db = $this->financeDb();
        if (!$db->tableExists($cfg['table'])) {
            return array('success' => false, 'message' => 'Accounts Receivable table is missing: ' . $cfg['table']);
        }
        $row = $db->table($cfg['table'])->where('id', $id)->where('company_id', $companyId)->where('deleted_at', null)->get()->getRowArray();
        if (!is_array($row)) {
            return array('success' => false, 'message' => 'Source record was not found.');
        }
        unset($row['id']);
        $row['company_id'] = $companyId;
        $row[$cfg['reference_column']] = $this->nextReference($companyId, $tab);
        $row['created_by'] = $userId > 0 ? $userId : null;
        $row['updated_by'] = $userId > 0 ? $userId : null;
        $row['created_at'] = date('Y-m-d H:i:s');
        $row['updated_at'] = date('Y-m-d H:i:s');
        $row['deleted_at'] = null;
        $db->table($cfg['table'])->insert($row);
        $newId = (int)$db->insertID();
        $this->logActivity($companyId, $userId, 'duplicate', $newId, $tab);
        return array('success' => true, 'id' => $newId, 'row' => $this->getSingleRow($companyId, $tab, $newId));
    }

    public function importRecords(int $companyId, int $userId, string $tab, array $payload): array
    {
        $tab = $this->safeTab($tab);
        if (!empty($this->tabConfig()[$tab]['read_only'])) {
            return array('success' => false, 'message' => 'Import customer/invoice records from editable AR tabs. Posted receivable ledger data must come from vouchers.');
        }
        $records = array();
        if (!empty($payload['records']) && is_array($payload['records'])) {
            $records = $payload['records'];
        } elseif (!empty($payload['csv_text'])) {
            $records = $this->recordsFromCsv((string)$payload['csv_text']);
        }
        if (empty($records)) {
            return array('success' => false, 'message' => 'No import rows were found. Paste CSV with a header row or send records JSON.');
        }
        $saved = 0;
        $errors = array();
        foreach ($records as $index => $record) {
            if (!is_array($record)) {
                continue;
            }
            $result = $this->saveRecord($companyId, $userId, $tab, $record);
            if (!empty($result['success'])) {
                $saved++;
            } else {
                $errors[] = 'Row ' . ((int)$index + 1) . ': ' . (string)($result['message'] ?? 'failed');
            }
        }
        return array('success' => $saved > 0, 'message' => $saved . ' record(s) imported.', 'saved' => $saved, 'errors' => $errors);
    }

    private function getRows(int $companyId, string $tab, array $filters, int $page, int $perPage): array
    {
        try {
        if ($tab === 'ledger') {
            return $this->getLedgerRows($companyId, $filters, $page, $perPage);
        }
        $cfg = $this->tabConfig()[$tab];
        $db = $this->financeDb();
        if (!$db->tableExists($cfg['table'])) {
            return array('rows' => array(), 'pagination' => array('page' => $page, 'per_page' => $perPage, 'total' => 0, 'total_pages' => 1));
        }
        $total = (int)$this->rowsBuilder($companyId, $tab, $filters, false)->countAllResults();
        $rows = $this->rowsBuilder($companyId, $tab, $filters, true)->limit($perPage, ($page - 1) * $perPage)->get()->getResultArray();
        $formatted = array();
        foreach ($rows as $row) {
            $formatted[] = $this->formatRow($tab, $row);
        }
        return array('rows' => $formatted, 'pagination' => array('page' => $page, 'per_page' => $perPage, 'total' => $total, 'total_pages' => max(1, (int)ceil($total / $perPage))));
        } catch (\Throwable $e) {
            log_message('error', 'AR getRows failed: ' . $e->getMessage());
            return array('rows' => array(), 'pagination' => array('page' => $page, 'per_page' => $perPage, 'total' => 0, 'total_pages' => 1), 'error' => $e->getMessage());
        }
    }

    private function getLedgerRows(int $companyId, array $filters, int $page, int $perPage): array
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_gl_ledger_entries')) {
            return array('rows' => array(), 'pagination' => array('page' => $page, 'per_page' => $perPage, 'total' => 0, 'total_pages' => 1));
        }

        $where = $this->ledgerWhereSql($companyId, $filters);
        $countRow = $db->query('SELECT COUNT(*) AS row_count FROM finance_gl_ledger_entries le LEFT JOIN finance_gl_accounts ga ON ga.id = le.account_id ' . $where['sql'], $where['params'])->getRowArray();
        $total = (int)($countRow['row_count'] ?? 0);

        $limit = max(1, (int)$perPage);
        $offset = max(0, ((int)$page - 1) * $limit);
        $sql = 'SELECT le.*, ga.account_type, ga.parent_account FROM finance_gl_ledger_entries le LEFT JOIN finance_gl_accounts ga ON ga.id = le.account_id ' . $where['sql'] . ' ORDER BY le.ledger_date DESC, le.id DESC LIMIT ' . $limit . ' OFFSET ' . $offset;
        $rows = $db->query($sql, $where['params'])->getResultArray();

        $out = array();
        foreach ($rows as $row) {
            $row['net_receivable'] = (float)($row['debit'] ?? 0) - (float)($row['credit'] ?? 0);
            $row['source_label'] = $this->sourceLabel($row);
            $out[] = $this->formatRow('ledger', $row);
        }
        return array('rows' => $out, 'pagination' => array('page' => $page, 'per_page' => $perPage, 'total' => $total, 'total_pages' => max(1, (int)ceil($total / $perPage))));
    }

    private function ledgerWhereSql(int $companyId, array $filters): array
    {
        $where = array('le.company_id = ?', 'le.deleted_at IS NULL', 'le.status = ?');
        $params = array($companyId, 'posted');

        $where[] = '(' . implode(' OR ', array(
            'LOWER(COALESCE(le.account_name, \'\')) LIKE ?',
            'LOWER(COALESCE(le.account_name, \'\')) LIKE ?',
            'LOWER(COALESCE(le.account_name, \'\')) LIKE ?',
            'LOWER(COALESCE(le.account_code, \'\')) LIKE ?',
            'LOWER(COALESCE(le.account_code, \'\')) LIKE ?',
            'LOWER(COALESCE(ga.parent_account, \'\')) LIKE ?'
        )) . ')';
        $params = array_merge($params, array('%receivable%', '%customer%', '%debtor%', '%cus%', '%ar%', '%receivable%'));

        $branchId = $this->positiveInt($filters['branch_id'] ?? 0);
        if ($branchId > 0) {
            $where[] = 'le.branch_id = ?';
            $params[] = $branchId;
        }

        $period = trim((string)($filters['period'] ?? 'all'));
        $today = date('Y-m-d');
        if ($period === 'today') {
            $where[] = 'le.ledger_date = ?';
            $params[] = $today;
        } elseif ($period === 'week') {
            $where[] = 'le.ledger_date BETWEEN ? AND ?';
            $params[] = date('Y-m-d', strtotime('-6 days'));
            $params[] = $today;
        } elseif ($period === 'month') {
            $where[] = 'le.ledger_date BETWEEN ? AND ?';
            $params[] = date('Y-m-01');
            $params[] = date('Y-m-t');
        } elseif ($period === 'year') {
            $where[] = 'le.ledger_date BETWEEN ? AND ?';
            $params[] = date('Y-01-01');
            $params[] = date('Y-12-31');
        } elseif ($period === 'custom') {
            $from = $this->safeDate((string)($filters['from_date'] ?? ''));
            $to = $this->safeDate((string)($filters['to_date'] ?? ''));
            if ($from !== '') { $where[] = 'le.ledger_date >= ?'; $params[] = $from; }
            if ($to !== '') { $where[] = 'le.ledger_date <= ?'; $params[] = $to; }
        }

        $search = trim((string)($filters['search'] ?? ''));
        if ($search !== '') {
            $like = '%' . strtolower($search) . '%';
            $where[] = '(' . implode(' OR ', array(
                'LOWER(COALESCE(le.voucher_no, \'\')) LIKE ?',
                'LOWER(COALESCE(le.account_name, \'\')) LIKE ?',
                'LOWER(COALESCE(le.account_code, \'\')) LIKE ?',
                'LOWER(COALESCE(le.particulars, \'\')) LIKE ?',
                'LOWER(COALESCE(le.source_module, \'\')) LIKE ?'
            )) . ')';
            $params = array_merge($params, array($like, $like, $like, $like, $like));
        }

        return array('sql' => ' WHERE ' . implode(' AND ', $where), 'params' => $params);
    }

    private function ledgerRowsRaw(int $companyId, array $filters, int $limit = 25): array
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_gl_ledger_entries')) return array();
        $where = $this->ledgerWhereSql($companyId, $filters);
        return $db->query('SELECT le.*, ga.account_type, ga.parent_account FROM finance_gl_ledger_entries le LEFT JOIN finance_gl_accounts ga ON ga.id = le.account_id ' . $where['sql'] . ' ORDER BY le.ledger_date DESC, le.id DESC LIMIT ' . max(1, (int)$limit), $where['params'])->getResultArray();
    }

    private function rowsBuilder(int $companyId, string $tab, array $filters, bool $withOrder)
    {
        $cfg = $this->tabConfig()[$tab];
        $db = $this->financeDb();
        $builder = $db->table($cfg['table'] . ' t')->select('t.*')->where('t.company_id', $companyId)->where('t.deleted_at', null);
        $branchId = $this->positiveInt($filters['branch_id'] ?? 0);
        if ($branchId > 0) {
            $builder->where('t.branch_id', $branchId);
        }
        $status = trim((string)($filters['status'] ?? ''));
        if ($status !== '' && strtolower($status) !== 'all') {
            $builder->where('t.' . $cfg['status_column'], $status);
        }
        $priority = trim((string)($filters['priority'] ?? ''));
        if ($priority !== '' && strtolower($priority) !== 'all' && !empty($cfg['priority_column'])) {
            $builder->where('t.' . $cfg['priority_column'], $priority);
        }
        $this->applyPeriodFilter($builder, 't.' . $cfg['date_column'], $filters);
        $search = trim((string)($filters['search'] ?? ''));
        if ($search !== '') {
            $builder->groupStart();
            foreach ($cfg['search_columns'] as $index => $column) {
                if ($index === 0) $builder->like('t.' . $column, $search); else $builder->orLike('t.' . $column, $search);
            }
            $builder->groupEnd();
        }
        if ($withOrder) {
            $builder->orderBy('t.' . $cfg['date_column'], 'DESC')->orderBy('t.id', 'DESC');
        }
        return $builder;
    }

    private function getSingleRow(int $companyId, string $tab, int $id): array
    {
        if ($id <= 0 || $tab === 'ledger') return array();
        $cfg = $this->tabConfig()[$tab];
        $db = $this->financeDb();
        if (!$db->tableExists($cfg['table'])) return array();
        $row = $db->table($cfg['table'])->where('company_id', $companyId)->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
        return is_array($row) ? $this->formatRow($tab, $row) : array();
    }

    private function publicTabs(): array
    {
        $tabs = array();
        foreach ($this->tabConfig() as $key => $cfg) {
            $tabs[$key] = array('title' => $cfg['title'], 'subtitle' => $cfg['subtitle'], 'columns' => $cfg['columns'], 'fields' => $cfg['fields'], 'status_options' => $cfg['status_options'], 'read_only' => !empty($cfg['read_only']) ? 1 : 0);
        }
        return $tabs;
    }

    private function tabConfig(): array
    {
        return array(
            'ledger' => array(
                'title' => 'Receivable Ledger', 'subtitle' => 'Read-only AR movement from posted vouchers and General Ledger entries.', 'table' => '', 'reference_column' => 'voucher_no', 'date_column' => 'ledger_date', 'status_column' => 'status', 'priority_column' => '',
                'amount_column' => 'net_receivable', 'columns' => array('Date', 'Voucher No', 'Account Code', 'Receivable Account', 'Particulars', 'Debit', 'Credit', 'Net Receivable', 'Source', 'Status'),
                'column_map' => array('Date' => 'ledger_date', 'Voucher No' => 'voucher_no', 'Account Code' => 'account_code', 'Receivable Account' => 'account_name', 'Particulars' => 'particulars', 'Debit' => 'debit', 'Credit' => 'credit', 'Net Receivable' => 'net_receivable', 'Source' => 'source_label', 'Status' => 'status'),
                'fields' => array(), 'save_columns' => array(), 'search_columns' => array('voucher_no', 'account_name', 'account_code', 'particulars'), 'status_options' => array('posted'), 'money_columns' => array('Debit', 'Credit', 'Net Receivable'), 'date_columns' => array('Date'), 'read_only' => true,
            ),
            'receivable' => array(
                'title' => 'Receivable Register', 'subtitle' => 'Customer receivable ageing and collection register.', 'table' => 'finance_ar_receivables', 'reference_column' => 'invoice_no', 'date_column' => 'due_date', 'status_column' => 'receivable_status', 'priority_column' => 'priority', 'amount_column' => 'balance_due',
                'columns' => array('Invoice Number', 'Customer', 'Due Date', 'Currency', 'Total Amount', 'Received', 'Balance Due', 'Due Days', 'Ageing', 'Priority', 'Status'),
                'column_map' => array('Invoice Number' => 'invoice_no', 'Customer' => 'customer_name', 'Due Date' => 'due_date', 'Currency' => 'currency_code', 'Total Amount' => 'total_amount', 'Received' => 'amount_received', 'Balance Due' => 'balance_due', 'Due Days' => 'due_days', 'Ageing' => 'aging_bucket', 'Priority' => 'priority', 'Status' => 'receivable_status'),
                'fields' => array(array('name' => 'branch_id', 'label' => 'Branch ID', 'type' => 'number'), array('name' => 'invoice_no', 'label' => 'Invoice Number', 'type' => 'text'), array('name' => 'customer_name', 'label' => 'Customer', 'type' => 'text'), array('name' => 'due_date', 'label' => 'Due Date', 'type' => 'date'), array('name' => 'currency_code', 'label' => 'Currency', 'type' => 'select', 'options' => array('INR', 'USD', 'EUR')), array('name' => 'total_amount', 'label' => 'Total Amount', 'type' => 'number'), array('name' => 'amount_received', 'label' => 'Received', 'type' => 'number'), array('name' => 'balance_due', 'label' => 'Balance Due', 'type' => 'number'), array('name' => 'priority', 'label' => 'Priority', 'type' => 'select', 'options' => array('Critical', 'High', 'Normal', 'Low')), array('name' => 'receivable_status', 'label' => 'Status', 'type' => 'select', 'options' => array('Open', 'Partially Received', 'Received', 'Overdue', 'Pending Approval')), array('name' => 'notes', 'label' => 'Notes', 'type' => 'textarea')),
                'save_columns' => array('branch_id' => 'int', 'invoice_no' => 'text', 'customer_id' => 'int', 'customer_name' => 'text', 'due_date' => 'date', 'currency_code' => 'text', 'total_amount' => 'number', 'amount_received' => 'number', 'balance_due' => 'number', 'due_days' => 'int', 'aging_bucket' => 'text', 'priority' => 'text', 'receivable_status' => 'text', 'notes' => 'text'),
                'search_columns' => array('invoice_no', 'customer_name', 'currency_code', 'aging_bucket', 'priority', 'receivable_status'), 'status_options' => array('Open', 'Partially Received', 'Received', 'Overdue', 'Pending Approval'),
            ),
            'invoices' => array(
                'title' => 'Sales Invoices', 'subtitle' => 'Customer invoices with sales order reference, tax and due date.', 'table' => 'finance_ar_invoices', 'reference_column' => 'invoice_number', 'date_column' => 'invoice_date', 'status_column' => 'invoice_status', 'priority_column' => 'priority', 'amount_column' => 'balance_due',
                'columns' => array('Invoice Number', 'Customer', 'Invoice Date', 'Due Date', 'SO Reference', 'Subtotal', 'Tax', 'Total', 'Received', 'Balance Due', 'Status'),
                'fields' => array(array('name' => 'branch_id', 'label' => 'Branch ID', 'type' => 'number'), array('name' => 'invoice_number', 'label' => 'Invoice Number', 'type' => 'text'), array('name' => 'customer_name', 'label' => 'Customer', 'type' => 'text'), array('name' => 'invoice_date', 'label' => 'Invoice Date', 'type' => 'date'), array('name' => 'due_date', 'label' => 'Due Date', 'type' => 'date'), array('name' => 'so_reference', 'label' => 'SO Reference', 'type' => 'text'), array('name' => 'subtotal_amount', 'label' => 'Subtotal', 'type' => 'number'), array('name' => 'tax_amount', 'label' => 'Tax', 'type' => 'number'), array('name' => 'total_amount', 'label' => 'Total', 'type' => 'number'), array('name' => 'received_amount', 'label' => 'Received', 'type' => 'number'), array('name' => 'balance_due', 'label' => 'Balance Due', 'type' => 'number'), array('name' => 'invoice_status', 'label' => 'Status', 'type' => 'select', 'options' => array('Open', 'Partially Received', 'Received', 'Pending Approval', 'Overdue', 'Draft', 'Approved')), array('name' => 'priority', 'label' => 'Priority', 'type' => 'select', 'options' => array('Critical', 'High', 'Normal', 'Low')), array('name' => 'notes', 'label' => 'Notes', 'type' => 'textarea')),
                'save_columns' => array(
                    'branch_id' => 'int', 'invoice_number' => 'text', 'customer_id' => 'int', 'customer_name' => 'text',
                    'income_ledger_id' => 'int', 'income_ledger_name' => 'text',
                    'invoice_date' => 'date', 'due_date' => 'date', 'payment_terms' => 'text', 'so_reference' => 'text',
                    'subtotal_amount' => 'number', 'tax_amount' => 'number', 'tds_percent' => 'number', 'tds_amount' => 'number', 'tds_section' => 'text',
                    'total_amount' => 'number', 'received_amount' => 'number', 'advance_adjusted' => 'number', 'credit_note_adjusted' => 'number', 'balance_due' => 'number',
                    'approval_status' => 'text', 'invoice_status' => 'text', 'priority' => 'text', 'notes' => 'text',
                    'attachment_name' => 'text', 'attachment_path' => 'text',
                    'source_type' => 'text', 'source_module' => 'text',
                ),
                'search_columns' => array('invoice_number', 'customer_name', 'so_reference', 'invoice_status', 'priority'), 'status_options' => array('Open', 'Partially Received', 'Received', 'Pending Approval', 'Overdue', 'Draft', 'Approved'),
            ),
            'receipts' => array(
                'title' => 'Customer Receipts', 'subtitle' => 'Collections received from customers.', 'table' => 'finance_ar_customer_receipts', 'reference_column' => 'receipt_number', 'date_column' => 'receipt_date', 'status_column' => 'receipt_status', 'priority_column' => '', 'amount_column' => 'amount',
                'columns' => array('Receipt Number', 'Date', 'Customer', 'Method', 'Amount', 'Reference', 'Status'),
                'fields' => array(array('name' => 'branch_id', 'label' => 'Branch ID', 'type' => 'number'), array('name' => 'receipt_number', 'label' => 'Receipt Number', 'type' => 'text'), array('name' => 'customer_name', 'label' => 'Customer', 'type' => 'text'), array('name' => 'receipt_date', 'label' => 'Receipt Date', 'type' => 'date'), array('name' => 'receipt_method', 'label' => 'Method', 'type' => 'select', 'options' => array('Bank Transfer', 'UPI', 'Cheque', 'Cash', 'Card')), array('name' => 'amount', 'label' => 'Amount', 'type' => 'number'), array('name' => 'reference_no', 'label' => 'Reference', 'type' => 'text'), array('name' => 'receipt_status', 'label' => 'Status', 'type' => 'select', 'options' => array('Received', 'Pending Approval', 'Failed', 'Reversed')), array('name' => 'notes', 'label' => 'Notes', 'type' => 'textarea')),
                'save_columns' => array(
                    'branch_id' => 'int', 'receipt_number' => 'text', 'customer_id' => 'int', 'customer_name' => 'text', 'receipt_date' => 'date',
                    'receipt_method' => 'text', 'bank_account' => 'text', 'amount' => 'number', 'reference_no' => 'text', 'invoice_reference' => 'text',
                    'receipt_status' => 'text', 'priority' => 'text', 'notes' => 'text',
                    'source_type' => 'text', 'source_module' => 'text',
                ),
                'search_columns' => array('receipt_number', 'customer_name', 'receipt_method', 'bank_account', 'reference_no', 'receipt_status'), 'status_options' => array('Received', 'Pending Approval', 'Failed', 'Reversed'),
            ),
            'so' => array(
                'title' => 'Sales Orders', 'subtitle' => 'Customer sales commitments before invoice and collection processing.', 'table' => 'finance_ar_sales_orders', 'reference_column' => 'so_number', 'date_column' => 'order_date', 'status_column' => 'order_status', 'priority_column' => 'priority', 'amount_column' => 'total_amount',
                'columns' => array('SO Number', 'Customer', 'Order Date', 'Items', 'Quantity', 'Total Amount', 'Linked Invoice', 'Status'),
                'fields' => array(array('name' => 'branch_id', 'label' => 'Branch ID', 'type' => 'number'), array('name' => 'so_number', 'label' => 'SO Number', 'type' => 'text'), array('name' => 'customer_name', 'label' => 'Customer', 'type' => 'text'), array('name' => 'order_date', 'label' => 'Order Date', 'type' => 'date'), array('name' => 'items_summary', 'label' => 'Items', 'type' => 'text'), array('name' => 'quantity_total', 'label' => 'Quantity', 'type' => 'number'), array('name' => 'subtotal_amount', 'label' => 'Subtotal', 'type' => 'number'), array('name' => 'tax_amount', 'label' => 'Tax', 'type' => 'number'), array('name' => 'total_amount', 'label' => 'Total Amount', 'type' => 'number'), array('name' => 'linked_invoice_no', 'label' => 'Linked Invoice', 'type' => 'text'), array('name' => 'order_status', 'label' => 'Status', 'type' => 'select', 'options' => array('Draft', 'Pending Approval', 'Approved', 'Closed')), array('name' => 'priority', 'label' => 'Priority', 'type' => 'select', 'options' => array('Critical', 'High', 'Normal', 'Low')), array('name' => 'notes', 'label' => 'Notes', 'type' => 'textarea')),
                'save_columns' => array('branch_id' => 'int', 'so_number' => 'text', 'customer_id' => 'int', 'customer_name' => 'text', 'order_date' => 'date', 'items_summary' => 'text', 'quantity_total' => 'number', 'subtotal_amount' => 'number', 'tax_amount' => 'number', 'total_amount' => 'number', 'linked_invoice_no' => 'text', 'approval_status' => 'text', 'order_status' => 'text', 'priority' => 'text', 'notes' => 'text'),
                'search_columns' => array('so_number', 'customer_name', 'items_summary', 'linked_invoice_no', 'order_status', 'priority'), 'status_options' => array('Draft', 'Pending Approval', 'Approved', 'Closed'),
            ),
        );
    }

    private function formatRow(string $tab, array $row): array
    {
        $cfg = $this->tabConfig()[$tab];
        $values = array();
        foreach ($cfg['columns'] as $label) {
            $column = isset($cfg['column_map'][$label]) ? $cfg['column_map'][$label] : $this->columnForLabel($label, $tab);
            $value = $row[$column] ?? '';
            if (in_array($label, $cfg['money_columns'] ?? array(), true)) $value = $this->money($value);
            if (in_array($label, $cfg['date_columns'] ?? array(), true)) $value = $this->dateOut($value);
            $values[$label] = (string)$value;
        }
        return array('id' => (int)($row['id'] ?? 0), 'tab' => $tab, 'values' => $values, 'status' => (string)($row[$cfg['status_column']] ?? ''), 'priority' => !empty($cfg['priority_column']) ? (string)($row[$cfg['priority_column']] ?? '') : '', 'date' => (string)($row[$cfg['date_column']] ?? ''), 'branch_id' => (int)($row['branch_id'] ?? 0), 'raw' => $row);
    }

    private function columnForLabel(string $label, string $tab): string
    {
        $map = array(
            'Invoice Number' => 'invoice_number', 'Customer' => 'customer_name', 'Due Date' => 'due_date', 'Currency' => 'currency_code', 'Total Amount' => 'total_amount', 'Received' => 'amount_received', 'Balance Due' => 'balance_due', 'Due Days' => 'due_days', 'Ageing' => 'aging_bucket', 'Priority' => 'priority', 'Status' => $this->tabConfig()[$tab]['status_column'],
            'Invoice Date' => 'invoice_date', 'SO Reference' => 'so_reference', 'Subtotal' => 'subtotal_amount', 'Tax' => 'tax_amount', 'Total' => 'total_amount', 'Receipt Number' => 'receipt_number', 'Date' => 'receipt_date', 'Method' => 'receipt_method', 'Amount' => 'amount', 'Reference' => 'reference_no',
            'SO Number' => 'so_number', 'Order Date' => 'order_date', 'Items' => 'items_summary', 'Quantity' => 'quantity_total',
        );
        return $map[$label] ?? strtolower(str_replace(' ', '_', $label));
    }

    private function getKpis(int $companyId, array $filters): array
    {
        $tab = $this->safeTab((string)($filters['tab'] ?? 'ledger'));
        if ($tab !== 'ledger') {
            return $this->registerKpis($companyId, $tab, $filters);
        }

        $gl = $this->ledgerSummary($companyId, $filters);
        $reg = $this->sumReceivables($companyId, array('open_only' => true));
        $receipts = $this->receiptsMtd($companyId);
        return array(
            array('key' => 'gl_receivable_balance', 'label' => 'GL Receivable Balance', 'value' => $this->money($gl['balance']), 'raw_value' => $gl['balance'], 'note' => 'Debit minus credit from posted AR ledger', 'icon' => 'scale', 'color' => $gl['balance'] >= 0 ? 'blue' : 'red'),
            array('key' => 'gl_receivable_debits', 'label' => 'Receivable Debits', 'value' => $this->money($gl['debit']), 'raw_value' => $gl['debit'], 'note' => $gl['debit_count'] . ' debit line(s)', 'icon' => 'arrow-up-circle', 'color' => 'orange'),
            array('key' => 'gl_receivable_credits', 'label' => 'Receipt Credits', 'value' => $this->money($gl['credit']), 'raw_value' => $gl['credit'], 'note' => $gl['credit_count'] . ' credit line(s)', 'icon' => 'arrow-down-circle', 'color' => 'green'),
            array('key' => 'gl_receivable_accounts', 'label' => 'AR Accounts', 'value' => (string)$gl['accounts'], 'raw_value' => $gl['accounts'], 'note' => 'Receivable accounts detected', 'icon' => 'landmark', 'color' => 'blue'),
            array('key' => 'ar_register_open', 'label' => 'Register Open', 'value' => $this->money($reg['amount']), 'raw_value' => $reg['amount'], 'note' => $reg['count'] . ' register item(s)', 'icon' => 'receipt-text', 'color' => 'orange'),
            array('key' => 'receipts_mtd', 'label' => 'Receipts MTD', 'value' => $this->money($receipts['amount']), 'raw_value' => $receipts['amount'], 'note' => $receipts['count'] . ' receipt record(s)', 'icon' => 'wallet-cards', 'color' => 'green'),
        );
    }

    private function registerKpis(int $companyId, string $tab, array $filters): array
    {
        $cfg = $this->tabConfig()[$tab];
        $db = $this->financeDb();
        if (empty($cfg['table']) || !$db->tableExists($cfg['table'])) {
            return array(
                array('key' => 'records', 'label' => $cfg['title'] ?? 'Records', 'value' => '0', 'note' => 'Table missing or empty', 'icon' => 'database', 'color' => 'orange'),
                array('key' => 'active_tab', 'label' => 'Active Tab', 'value' => $cfg['title'] ?? 'Accounts Receivable', 'note' => 'KPIs change with selected tab', 'icon' => 'layout-grid', 'color' => 'blue')
            );
        }

        $amountColumn = (string)($cfg['amount_column'] ?? '');
        $dateColumn = (string)($cfg['date_column'] ?? '');
        $statusColumn = (string)($cfg['status_column'] ?? '');
        $priorityColumn = (string)($cfg['priority_column'] ?? '');

        $count = $this->safeCountRows($cfg['table'], $companyId);
        $amount = $amountColumn !== '' ? $this->safeSumColumn($cfg['table'], $companyId, $amountColumn) : 0.0;
        $monthAmount = ($amountColumn !== '' && $dateColumn !== '') ? $this->safeSumColumn($cfg['table'], $companyId, $amountColumn, array(
            array($dateColumn . ' >=', date('Y-m-01')),
            array($dateColumn . ' <=', date('Y-m-t')),
        )) : 0.0;
        $openCount = $statusColumn !== '' ? $this->safeStatusCount($cfg['table'], $companyId, $statusColumn, array('Open', 'Draft', 'Pending Approval', 'Overdue', 'Partially Received')) : 0;
        $critical = $priorityColumn !== '' ? $this->safeCountRows($cfg['table'], $companyId, array(array($priorityColumn, 'Critical'))) : 0;

        return array(
            array('key' => 'records', 'label' => $cfg['title'], 'value' => (string)$count, 'note' => 'Records in this tab', 'icon' => 'database', 'color' => 'blue'),
            array('key' => 'amount', 'label' => 'Tab Amount', 'value' => $this->money($amount), 'note' => $amountColumn !== '' ? $amountColumn : 'No amount column', 'icon' => 'indian-rupee', 'color' => 'green'),
            array('key' => 'month_amount', 'label' => 'This Month', 'value' => $this->money($monthAmount), 'note' => $dateColumn !== '' ? 'Filtered by ' . $dateColumn : 'No date column', 'icon' => 'calendar-days', 'color' => 'orange'),
            array('key' => 'open_items', 'label' => 'Open / Pending', 'value' => (string)$openCount, 'note' => 'Needs review or closure', 'icon' => 'clock-3', 'color' => 'orange'),
            array('key' => 'critical', 'label' => 'Critical', 'value' => (string)$critical, 'note' => 'Priority = Critical', 'icon' => 'flame', 'color' => 'red'),
            array('key' => 'active_tab', 'label' => 'Active Tab', 'value' => $cfg['title'], 'note' => 'KPIs change with selected tab', 'icon' => 'layout-grid', 'color' => 'blue'),
        );
    }

    private function safeCountRows(string $table, int $companyId, array $extraWhere = array()): int
    {
        try {
            $db = $this->financeDb();
            if ($table === '' || !$db->tableExists($table)) return 0;
            $builder = $db->table($table)->where('company_id', $companyId)->where('deleted_at', null);
            foreach ($extraWhere as $condition) {
                if (is_array($condition) && count($condition) >= 2) $builder->where($condition[0], $condition[1]);
            }
            return (int)$builder->countAllResults();
        } catch (\Throwable $e) {
            log_message('error', 'AR safeCountRows failed: ' . $e->getMessage());
            return 0;
        }
    }

    private function safeStatusCount(string $table, int $companyId, string $statusColumn, array $statuses): int
    {
        try {
            $db = $this->financeDb();
            if ($table === '' || !$db->tableExists($table) || $statusColumn === '') return 0;
            $builder = $db->table($table)->where('company_id', $companyId)->where('deleted_at', null)->groupStart();
            foreach ($statuses as $i => $status) {
                if ($i === 0) $builder->where($statusColumn, $status); else $builder->orWhere($statusColumn, $status);
            }
            $builder->groupEnd();
            return (int)$builder->countAllResults();
        } catch (\Throwable $e) {
            log_message('error', 'AR safeStatusCount failed: ' . $e->getMessage());
            return 0;
        }
    }

    private function safeSumColumn(string $table, int $companyId, string $column, array $extraWhere = array()): float
    {
        try {
            $db = $this->financeDb();
            if ($table === '' || $column === '' || !$db->tableExists($table)) return 0.0;
            $builder = $db->table($table)->select('SUM(' . $column . ') AS v', false)->where('company_id', $companyId)->where('deleted_at', null);
            foreach ($extraWhere as $condition) {
                if (is_array($condition) && count($condition) >= 2) $builder->where($condition[0], $condition[1]);
            }
            $row = $builder->get()->getRowArray();
            return (float)($row['v'] ?? 0);
        } catch (\Throwable $e) {
            log_message('error', 'AR safeSumColumn failed: ' . $e->getMessage());
            return 0.0;
        }
    }

    private function getAnalytics(int $companyId, array $filters): array
    {
        $gl = $this->ledgerSummary($companyId, $filters);
        return array(
            'health' => array(array('label' => 'Posted receivable balance', 'value' => $this->money($gl['balance'])), array('label' => 'Receivable debits', 'value' => $this->money($gl['debit'])), array('label' => 'Collection credits', 'value' => $this->money($gl['credit'])), array('label' => 'AR register open', 'value' => $this->money($this->sumReceivables($companyId, array('open_only' => true))['amount']))),
            'aging' => $this->agingBuckets($companyId),
            'customers' => $this->topLedgerAccounts($companyId, $filters),
        );
    }

    private function getKpiDetail(int $companyId, array $filters): array
    {
        $key = trim((string)($filters['detail_key'] ?? ''));
        if ($key === '') return array('key' => '', 'title' => '', 'columns' => array(), 'rows' => array());
        if (strpos($key, 'gl_receivable_') === 0) return $this->ledgerDetail($companyId, $filters, $key);
        if ($key === 'ar_register_open') return $this->receivableDetail($companyId, 'AR Register Open Items');
        if ($key === 'receipts_mtd') return $this->receiptDetail($companyId);
        return $this->ledgerDetail($companyId, $filters, 'gl_receivable_balance');
    }

    private function ledgerDetail(int $companyId, array $filters, string $key): array
    {
        $rows = array();
        foreach ($this->ledgerRowsRaw($companyId, $filters, 25) as $row) {
            if ($key === 'gl_receivable_debits' && (float)($row['debit'] ?? 0) <= 0) continue;
            if ($key === 'gl_receivable_credits' && (float)($row['credit'] ?? 0) <= 0) continue;
            $values = array('Date' => $this->dateOut($row['ledger_date'] ?? ''), 'Voucher No' => (string)($row['voucher_no'] ?? ''), 'Account Code' => (string)($row['account_code'] ?? ''), 'Receivable Account' => (string)($row['account_name'] ?? ''), 'Particulars' => (string)($row['particulars'] ?? ''), 'Debit' => $this->money($row['debit'] ?? 0), 'Credit' => $this->money($row['credit'] ?? 0), 'Net Receivable' => $this->money(((float)($row['debit'] ?? 0)) - ((float)($row['credit'] ?? 0))), 'Source' => $this->sourceLabel($row));
            $rows[] = array('id' => (int)($row['id'] ?? 0), 'values' => $values);
        }
        return array('key' => $key, 'title' => 'Posted Receivable Ledger Detail', 'columns' => array('Date', 'Voucher No', 'Account Code', 'Receivable Account', 'Particulars', 'Debit', 'Credit', 'Net Receivable', 'Source'), 'rows' => $rows);
    }

    private function ledgerSummary(int $companyId, array $filters): array
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_gl_ledger_entries')) return array('debit' => 0.0, 'credit' => 0.0, 'balance' => 0.0, 'debit_count' => 0, 'credit_count' => 0, 'accounts' => 0, 'lines' => 0);
        $where = $this->ledgerWhereSql($companyId, $filters);
        $sql = 'SELECT SUM(le.debit) AS total_debit, SUM(le.credit) AS total_credit, SUM(CASE WHEN le.debit > 0 THEN 1 ELSE 0 END) AS debit_count, SUM(CASE WHEN le.credit > 0 THEN 1 ELSE 0 END) AS credit_count, COUNT(DISTINCT COALESCE(le.account_id, le.account_name)) AS account_count, COUNT(*) AS line_count FROM finance_gl_ledger_entries le LEFT JOIN finance_gl_accounts ga ON ga.id = le.account_id ' . $where['sql'];
        $row = $db->query($sql, $where['params'])->getRowArray();
        $debit = (float)($row['total_debit'] ?? 0);
        $credit = (float)($row['total_credit'] ?? 0);
        return array('debit' => $debit, 'credit' => $credit, 'balance' => $debit - $credit, 'debit_count' => (int)($row['debit_count'] ?? 0), 'credit_count' => (int)($row['credit_count'] ?? 0), 'accounts' => (int)($row['account_count'] ?? 0), 'lines' => (int)($row['line_count'] ?? 0));
    }

    private function topLedgerAccounts(int $companyId, array $filters): array
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_gl_ledger_entries')) return array();
        $where = $this->ledgerWhereSql($companyId, $filters);
        $rows = $db->query('SELECT le.account_name, SUM(le.debit - le.credit) AS balance FROM finance_gl_ledger_entries le LEFT JOIN finance_gl_accounts ga ON ga.id = le.account_id ' . $where['sql'] . ' GROUP BY le.account_name ORDER BY balance DESC LIMIT 5', $where['params'])->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $amount = (float)($row['balance'] ?? 0);
            $out[] = array('name' => (string)($row['account_name'] ?? ''), 'label' => (string)($row['account_name'] ?? ''), 'amount' => $amount, 'value' => $this->money($amount), 'percent' => 100);
        }
        return $out;
    }

    private function receivableDetail(int $companyId, string $title): array
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_ar_receivables')) return array('key' => 'ar_register_open', 'title' => $title, 'columns' => array(), 'rows' => array());
        $rows = array();
        foreach ($db->table('finance_ar_receivables')->select('invoice_no, customer_name, due_date, currency_code, total_amount, amount_received, balance_due, priority, receivable_status')->where('company_id', $companyId)->where('deleted_at', null)->where('balance_due >', 0)->orderBy('due_date', 'ASC')->limit(25)->get()->getResultArray() as $row) {
            $rows[] = array('values' => array('Invoice Number' => (string)($row['invoice_no'] ?? ''), 'Customer' => (string)($row['customer_name'] ?? ''), 'Due Date' => $this->dateOut($row['due_date'] ?? ''), 'Currency' => (string)($row['currency_code'] ?? 'INR'), 'Total Amount' => $this->money($row['total_amount'] ?? 0), 'Received' => $this->money($row['amount_received'] ?? 0), 'Balance Due' => $this->money($row['balance_due'] ?? 0), 'Priority' => (string)($row['priority'] ?? ''), 'Status' => (string)($row['receivable_status'] ?? '')));
        }
        return array('key' => 'ar_register_open', 'title' => $title, 'columns' => array('Invoice Number', 'Customer', 'Due Date', 'Currency', 'Total Amount', 'Received', 'Balance Due', 'Priority', 'Status'), 'rows' => $rows);
    }

    private function receiptDetail(int $companyId): array
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_ar_customer_receipts')) return array('key' => 'receipts_mtd', 'title' => 'Receipts MTD Detail', 'columns' => array(), 'rows' => array());
        $rows = array();
        foreach ($db->table('finance_ar_customer_receipts')->select('receipt_number, receipt_date, customer_name, receipt_method, amount, reference_no, receipt_status')->where('company_id', $companyId)->where('deleted_at', null)->where('receipt_date >=', date('Y-m-01'))->where('receipt_date <=', date('Y-m-t'))->orderBy('receipt_date', 'DESC')->limit(25)->get()->getResultArray() as $row) {
            $rows[] = array('values' => array('Receipt Number' => (string)($row['receipt_number'] ?? ''), 'Date' => $this->dateOut($row['receipt_date'] ?? ''), 'Customer' => (string)($row['customer_name'] ?? ''), 'Method' => (string)($row['receipt_method'] ?? ''), 'Amount' => $this->money($row['amount'] ?? 0), 'Reference' => (string)($row['reference_no'] ?? ''), 'Status' => (string)($row['receipt_status'] ?? '')));
        }
        return array('key' => 'receipts_mtd', 'title' => 'Receipts MTD Detail', 'columns' => array('Receipt Number', 'Date', 'Customer', 'Method', 'Amount', 'Reference', 'Status'), 'rows' => $rows);
    }

    private function sumReceivables(int $companyId, array $mode): array
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_ar_receivables')) return array('amount' => 0.0, 'count' => 0);
        $builder = $db->table('finance_ar_receivables')->select('SUM(balance_due) AS amount, COUNT(*) AS row_count')->where('company_id', $companyId)->where('deleted_at', null);
        if (!empty($mode['open_only'])) $builder->where('balance_due >', 0);
        $row = $builder->get()->getRowArray();
        return array('amount' => (float)($row['amount'] ?? 0), 'count' => (int)($row['row_count'] ?? 0));
    }

    private function receiptsMtd(int $companyId): array
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_ar_customer_receipts')) return array('amount' => 0.0, 'count' => 0);
        $row = $db->table('finance_ar_customer_receipts')->select('SUM(amount) AS amount, COUNT(*) AS row_count')->where('company_id', $companyId)->where('deleted_at', null)->where('receipt_date >=', date('Y-m-01'))->where('receipt_date <=', date('Y-m-t'))->get()->getRowArray();
        return array('amount' => (float)($row['amount'] ?? 0), 'count' => (int)($row['row_count'] ?? 0));
    }

    private function agingBuckets(int $companyId): array
    {
        $buckets = array('Current' => 0.0, '1-30' => 0.0, '31-60' => 0.0, '61-90' => 0.0, '90+' => 0.0);
        $db = $this->financeDb();
        if (!$db->tableExists('finance_ar_receivables')) return $this->agingOutput($buckets);
        $today = strtotime(date('Y-m-d'));
        foreach ($db->table('finance_ar_receivables')->select('due_date, balance_due')->where('company_id', $companyId)->where('deleted_at', null)->where('balance_due >', 0)->get()->getResultArray() as $row) {
            $due = strtotime((string)($row['due_date'] ?? ''));
            $amount = (float)($row['balance_due'] ?? 0);
            if ($due === false || $due >= $today) $buckets['Current'] += $amount; else { $days = (int)floor(($today - $due) / 86400); if ($days <= 30) $buckets['1-30'] += $amount; elseif ($days <= 60) $buckets['31-60'] += $amount; elseif ($days <= 90) $buckets['61-90'] += $amount; else $buckets['90+'] += $amount; }
        }
        return $this->agingOutput($buckets);
    }

    private function agingOutput(array $buckets): array
    {
        $out = array();
        foreach ($buckets as $label => $amount) $out[] = array('label' => $label, 'value' => (float)$amount, 'display' => $this->money($amount));
        return $out;
    }

    private function normalizeCalculatedColumns(string $tab, array $data): array
    {
        if ($tab === 'so') {
            $subtotal = (float)($data['subtotal_amount'] ?? 0);
            $tax = (float)($data['tax_amount'] ?? 0);
            if (empty($data['total_amount']) && ($subtotal > 0 || $tax > 0)) $data['total_amount'] = $subtotal + $tax;
            if (empty($data['order_status'])) $data['order_status'] = 'Draft';
        }
        if ($tab === 'invoices') {
            $subtotal = (float)($data['subtotal_amount'] ?? 0);
            $tax = (float)($data['tax_amount'] ?? 0);
            $tds = (float)($data['tds_amount'] ?? 0);
            if (empty($data['total_amount']) && ($subtotal > 0 || $tax > 0 || $tds > 0)) $data['total_amount'] = max(0, $subtotal + $tax - $tds);
            $total = (float)($data['total_amount'] ?? 0);
            $received = (float)($data['received_amount'] ?? 0);
            $advance = (float)($data['advance_adjusted'] ?? 0);
            $creditNote = (float)($data['credit_note_adjusted'] ?? 0);
            if (!array_key_exists('balance_due', $data) || $data['balance_due'] === null || $data['balance_due'] === '') {
                $data['balance_due'] = max(0, $total - $received - $advance - $creditNote);
            }
            if (empty($data['invoice_status'])) $data['invoice_status'] = ((float)$data['balance_due'] <= 0) ? 'Received' : (($received > 0 || $advance > 0 || $creditNote > 0) ? 'Partially Received' : 'Open');
        }
        if ($tab === 'receipts' && empty($data['receipt_status'])) $data['receipt_status'] = 'Pending';
        if ($tab === 'receivable') {
            $total = (float)($data['total_amount'] ?? 0);
            $received = (float)($data['amount_received'] ?? 0);
            if (!array_key_exists('balance_due', $data) || $data['balance_due'] === null || $data['balance_due'] === '') $data['balance_due'] = max(0, $total - $received);
            if (!empty($data['due_date'])) { $due = strtotime((string)$data['due_date']); if ($due !== false) $data['due_days'] = (int)floor(($due - strtotime(date('Y-m-d'))) / 86400); }
            $data['aging_bucket'] = $this->agingLabel((int)($data['due_days'] ?? 0));
            if (empty($data['currency_code'])) $data['currency_code'] = 'INR';
            if (empty($data['receivable_status'])) { $balance = (float)($data['balance_due'] ?? 0); $data['receivable_status'] = $balance <= 0 ? 'Received' : (((int)($data['due_days'] ?? 0) < 0) ? 'Overdue' : ($received > 0 ? 'Partially Received' : 'Open')); }
        }
        return $data;
    }

    private function recordsFromCsv(string $csv): array
    {
        $csv = trim($csv);
        if ($csv === '') return array();
        $lines = preg_split('/\r\n|\r|\n/', $csv);
        if (!is_array($lines) || count($lines) < 2) return array();
        $headers = str_getcsv((string)array_shift($lines));
        $normalized = array(); foreach ($headers as $header) $normalized[] = $this->normalizeKey((string)$header);
        $rows = array(); foreach ($lines as $line) { if (trim((string)$line) === '') continue; $values = str_getcsv((string)$line); $row = array(); foreach ($normalized as $idx => $key) $row[$key] = $values[$idx] ?? ''; $rows[] = $row; }
        return $rows;
    }

    private function normalizeKey(string $value): string
    {
        $value = strtolower(trim($value));
        $value = str_replace(array(' ', '-', '/', '.', '#'), '_', $value);
        return (string)preg_replace('/[^a-z0-9_]/', '', $value);
    }

    private function nextReference(int $companyId, string $tab): string
    {
        $cfg = $this->tabConfig()[$tab];
        $db = $this->financeDb();
        $prefix = array('so' => 'SO', 'invoices' => 'SINV', 'receipts' => 'REC', 'receivable' => 'AR')[$tab] ?? 'AR';
        $count = $db->tableExists($cfg['table']) ? (int)$db->table($cfg['table'])->where('company_id', $companyId)->countAllResults() : 0;
        return $prefix . '-' . str_pad((string)($count + 1), 4, '0', STR_PAD_LEFT);
    }

    private function getCompanies(int $selectedCompanyId): array
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_companies')) return array(array('id' => $selectedCompanyId, 'company_name' => 'Current Company', 'company_code' => 'COMP'));
        $rows = $db->table('finance_companies')->select('id, company_code, company_name, status')->where('status', 'active')->orderBy('company_name', 'ASC')->get()->getResultArray();
        return is_array($rows) ? $rows : array();
    }

    private function getBranches(int $companyId): array
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_branches')) return array();
        $rows = $db->table('finance_branches')->select('id, branch_code, branch_name, status')->where('company_id', $companyId)->where('status', 'active')->orderBy('branch_name', 'ASC')->get()->getResultArray();
        return is_array($rows) ? $rows : array();
    }

    private function normalizeFilters(array $filters): array
    {
        return array('tab' => $this->safeTab((string)($filters['tab'] ?? 'ledger')), 'search' => trim((string)($filters['search'] ?? '')), 'branch_id' => $this->positiveInt($filters['branch_id'] ?? 0), 'period' => trim((string)($filters['period'] ?? 'all')) ?: 'all', 'status' => trim((string)($filters['status'] ?? 'all')) ?: 'all', 'priority' => trim((string)($filters['priority'] ?? 'all')) ?: 'all', 'from_date' => $this->safeDate((string)($filters['from_date'] ?? '')), 'to_date' => $this->safeDate((string)($filters['to_date'] ?? '')), 'detail_key' => trim((string)($filters['detail_key'] ?? '')));
    }

    private function diagnostics(int $companyId): array
    {
        $db = $this->financeDb();
        $out = array('ledger' => array('table' => 'finance_gl_ledger_entries', 'exists' => $db->tableExists('finance_gl_ledger_entries') ? 1 : 0, 'company_count' => 0));
        if ($db->tableExists('finance_gl_ledger_entries')) $out['ledger']['company_count'] = (int)$db->table('finance_gl_ledger_entries')->where('company_id', $companyId)->where('deleted_at', null)->where('status', 'posted')->countAllResults();
        foreach ($this->tabConfig() as $key => $cfg) { if ($key === 'ledger') continue; $exists = $db->tableExists($cfg['table']); $count = $exists ? (int)$db->table($cfg['table'])->where('company_id', $companyId)->where('deleted_at', null)->countAllResults() : 0; $out[$key] = array('table' => $cfg['table'], 'exists' => $exists ? 1 : 0, 'company_count' => $count); }
        return $out;
    }

    private function logActivity(int $companyId, int $userId, string $action, int $referenceId, string $tab): void
    {
        try { $db = $this->financeDb(); if (!$db->tableExists('finance_activity_logs')) return; $db->table('finance_activity_logs')->insert(array('company_id' => $companyId, 'user_id' => $userId > 0 ? $userId : null, 'module_key' => 'accounts-receivable', 'action_key' => $action, 'reference_id' => $referenceId > 0 ? $referenceId : null, 'message' => 'Accounts Receivable ' . $tab . ' ' . $action, 'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null, 'created_at' => date('Y-m-d H:i:s'))); } catch (\Throwable $e) { log_message('error', 'Finance AR activity log failed: ' . $e->getMessage()); }
    }

    private function sourceLabel(array $row): string
    {
        $module = trim((string)($row['source_module'] ?? ''));
        $type = trim((string)($row['source_type'] ?? ''));
        $id = trim((string)($row['source_id'] ?? ''));
        $label = $module !== '' ? $module : 'finance';
        if ($type !== '') $label .= ' / ' . $type;
        if ($id !== '' && $id !== '0') $label .= ' #' . $id;
        return $label;
    }

    private function safeTab(string $tab): string
    {
        $tab = strtolower(trim($tab));
        return array_key_exists($tab, $this->tabConfig()) ? $tab : 'ledger';
    }

    private function castValue($value, string $type)
    {
        if ($type === 'int') { $int = (int)$value; return $int > 0 ? $int : null; }
        if ($type === 'number') return (float)preg_replace('/[^0-9.\-]/', '', (string)$value);
        if ($type === 'date') { $date = $this->safeDate((string)$value); return $date !== '' ? $date : null; }
        return trim((string)$value);
    }

    private function positiveInt($value): int { $value = (int)$value; return $value > 0 ? $value : 0; }
    private function safeDate(string $value): string { $value = trim($value); if ($value === '') return ''; $timestamp = strtotime($value); return $timestamp === false ? '' : date('Y-m-d', $timestamp); }
    private function dateOut($value): string { $date = $this->safeDate((string)$value); return $date === '' ? '-' : date('d M Y', strtotime($date)); }
    private function money($value): string { return '₹' . number_format((float)$value, 2); }
    private function agingLabel(int $dueDays): string { if ($dueDays >= 0) return 'Current'; $days = abs($dueDays); if ($days <= 30) return '1-30'; if ($days <= 60) return '31-60'; if ($days <= 90) return '61-90'; return '90+'; }

    protected function resolveSubLedgerTableForGl(string $module, string $tab): string
    {
        $tab = $this->safeTab($tab);
        $cfg = $this->tabConfig()[$tab] ?? null;
        if (!is_array($cfg) || !empty($cfg['read_only'])) {
            return '';
        }
        return (string) ($cfg['table'] ?? '');
    }
}
