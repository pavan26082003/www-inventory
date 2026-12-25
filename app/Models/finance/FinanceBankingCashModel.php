<?php

namespace App\Models\finance;

/**
 * FinanceBankingCashModel
 * Banking & Cash connected to posted voucher / GL ledger data.
 * PHP 7.4.33 compatible.
 */
class FinanceBankingCashModel extends FinanceBaseModel
{
    protected $table = 'finance_bc_cash_book';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    private $defaultPerPage = 8;

    private function tabs()
    {
        return array(
            'ledger' => array(
                'title' => 'Cash & Bank Ledger',
                'subtitle' => 'Read-only cash and bank movement from posted vouchers and General Ledger entries.',
                'read_only' => true,
                'columns' => array('Ledger Date', 'Voucher No', 'Voucher Type', 'Account', 'Particulars', 'Inflow', 'Outflow', 'Balance Impact', 'Status'),
                'fields' => array(),
                'amount_labels' => array('Inflow', 'Outflow', 'Balance Impact'),
            ),
            'accounts' => array(
                'title' => 'Bank & Cash Accounts',
                'subtitle' => 'Bank and cash account masters linked to General Ledger accounts.',
                'table' => 'finance_gl_accounts',
                'api_master' => 'bank_cash_accounts',
                'columns' => array('Type', 'Bank Name', 'Account Holder', 'Account Name', 'Account No', 'IFSC', 'Branch', 'Opening Balance', 'Status'),
                'amount_labels' => array('Opening Balance'),
                'fields' => array(
                    array('name' => 'Type', 'key' => 'account_kind', 'type' => 'select', 'options' => array('bank', 'cash')),
                    array('name' => 'Bank Name', 'key' => 'bank_name', 'type' => 'text', 'placeholder' => 'HDFC Bank'),
                    array('name' => 'Account Holder', 'key' => 'account_holder_name', 'type' => 'text', 'placeholder' => 'Company Legal Name'),
                    array('name' => 'Account Name', 'key' => 'account_name', 'type' => 'text', 'placeholder' => 'HDFC Current A/c'),
                    array('name' => 'Account Number', 'key' => 'account_number', 'type' => 'text', 'placeholder' => 'Full account number'),
                    array('name' => 'IFSC', 'key' => 'ifsc_code', 'type' => 'text', 'placeholder' => 'HDFC0001234'),
                    array('name' => 'Bank Branch', 'key' => 'bank_branch', 'type' => 'text', 'placeholder' => 'MG Road'),
                    array('name' => 'Opening Balance', 'key' => 'opening_balance', 'type' => 'number', 'placeholder' => '0'),
                    array('name' => 'Status', 'key' => 'status', 'type' => 'select', 'options' => array('active', 'inactive')),
                ),
                'search' => array('account_name', 'bank_name', 'account_holder_name', 'ifsc_code', 'account_number'),
            ),
            'cash' => array(
                'title' => 'Cash Book',
                'subtitle' => 'Operational cash register for manual cash book records and petty cash movement.',
                'table' => 'finance_bc_cash_book',
                'date' => 'entry_date',
                'number' => 'entry_no',
                'status_column' => 'status',
                'reference_column' => 'entry_no',
                'amount_labels' => array('Receipt', 'Payment', 'Balance'),
                'columns' => array('Entry No', 'Date', 'Particulars', 'Receipt', 'Payment', 'Balance', 'Status'),
                'map' => array(
                    'Entry No' => 'entry_no', 'Date' => 'entry_date', 'Particulars' => 'particulars',
                    'Receipt' => 'receipt_amount', 'Payment' => 'payment_amount', 'Balance' => 'balance_amount', 'Status' => 'status'
                ),
                'save_columns' => array(
                    'branch_id' => 'int', 'entry_no' => 'string', 'entry_date' => 'date', 'particulars' => 'string',
                    'receipt_amount' => 'money', 'payment_amount' => 'money', 'balance_amount' => 'money', 'status' => 'string', 'notes' => 'string'
                ),
                'fields' => array(
                    array('name' => 'Entry No', 'key' => 'entry_no', 'type' => 'text', 'placeholder' => 'CB-001'),
                    array('name' => 'Date', 'key' => 'entry_date', 'type' => 'date'),
                    array('name' => 'Particulars', 'key' => 'particulars', 'type' => 'text', 'placeholder' => 'Cash sales received'),
                    array('name' => 'Receipt', 'key' => 'receipt_amount', 'type' => 'number', 'placeholder' => '12500'),
                    array('name' => 'Payment', 'key' => 'payment_amount', 'type' => 'number', 'placeholder' => '0'),
                    array('name' => 'Balance', 'key' => 'balance_amount', 'type' => 'number', 'placeholder' => '12500'),
                    array('name' => 'Status', 'key' => 'status', 'type' => 'select', 'options' => array('Draft', 'Approved', 'Posted', 'Cleared', 'Pending')),
                    array('name' => 'Notes', 'key' => 'notes', 'type' => 'textarea', 'placeholder' => 'Optional internal note'),
                ),
                'search' => array('entry_no', 'particulars', 'status'),
            ),
            'bank' => array(
                'title' => 'Bank Book',
                'subtitle' => 'Operational bank register for deposits, withdrawals and bank-wise balances.',
                'table' => 'finance_bc_bank_book',
                'date' => 'entry_date',
                'number' => 'entry_no',
                'status_column' => 'status',
                'reference_column' => 'entry_no',
                'amount_labels' => array('Deposit', 'Withdrawal', 'Balance'),
                'columns' => array('Entry No', 'Date', 'Bank Account', 'Particulars', 'Deposit', 'Withdrawal', 'Balance', 'Status'),
                'map' => array(
                    'Entry No' => 'entry_no', 'Date' => 'entry_date', 'Bank Account' => 'bank_account', 'Particulars' => 'particulars',
                    'Deposit' => 'deposit_amount', 'Withdrawal' => 'withdrawal_amount', 'Balance' => 'balance_amount', 'Status' => 'status'
                ),
                'save_columns' => array(
                    'branch_id' => 'int', 'entry_no' => 'string', 'entry_date' => 'date', 'bank_account' => 'string', 'particulars' => 'string',
                    'deposit_amount' => 'money', 'withdrawal_amount' => 'money', 'balance_amount' => 'money', 'status' => 'string', 'notes' => 'string'
                ),
                'fields' => array(
                    array('name' => 'Entry No', 'key' => 'entry_no', 'type' => 'text', 'placeholder' => 'BB-001'),
                    array('name' => 'Date', 'key' => 'entry_date', 'type' => 'date'),
                    array('name' => 'Bank Account', 'key' => 'bank_account', 'type' => 'text', 'placeholder' => 'HDFC Current 4821'),
                    array('name' => 'Particulars', 'key' => 'particulars', 'type' => 'text', 'placeholder' => 'Customer NEFT received'),
                    array('name' => 'Deposit', 'key' => 'deposit_amount', 'type' => 'number', 'placeholder' => '85000'),
                    array('name' => 'Withdrawal', 'key' => 'withdrawal_amount', 'type' => 'number', 'placeholder' => '0'),
                    array('name' => 'Balance', 'key' => 'balance_amount', 'type' => 'number', 'placeholder' => '85000'),
                    array('name' => 'Status', 'key' => 'status', 'type' => 'select', 'options' => array('Draft', 'Approved', 'Posted', 'Cleared', 'Pending')),
                    array('name' => 'Notes', 'key' => 'notes', 'type' => 'textarea', 'placeholder' => 'Optional internal note'),
                ),
                'search' => array('entry_no', 'bank_account', 'particulars', 'status'),
            ),
            'transfer' => array(
                'title' => 'Fund Transfers',
                'subtitle' => 'Internal movement between cash, bank and branch accounts.',
                'table' => 'finance_bc_fund_transfers',
                'date' => 'transfer_date',
                'number' => 'transfer_no',
                'status_column' => 'status',
                'reference_column' => 'transfer_no',
                'amount_labels' => array('Amount'),
                'columns' => array('Transfer No', 'Date', 'From Account', 'To Account', 'Amount', 'Reference No', 'Status'),
                'map' => array(
                    'Transfer No' => 'transfer_no', 'Date' => 'transfer_date', 'From Account' => 'from_account', 'To Account' => 'to_account',
                    'Amount' => 'amount', 'Reference No' => 'reference_no', 'Status' => 'status'
                ),
                'save_columns' => array(
                    'branch_id' => 'int', 'transfer_no' => 'string', 'transfer_date' => 'date', 'from_account' => 'string', 'to_account' => 'string',
                    'amount' => 'money', 'reference_no' => 'string', 'status' => 'string', 'notes' => 'string'
                ),
                'fields' => array(
                    array('name' => 'Transfer No', 'key' => 'transfer_no', 'type' => 'text', 'placeholder' => 'FT-001'),
                    array('name' => 'Date', 'key' => 'transfer_date', 'type' => 'date'),
                    array('name' => 'From Account', 'key' => 'from_account', 'type' => 'text', 'placeholder' => 'HDFC Current 4821'),
                    array('name' => 'To Account', 'key' => 'to_account', 'type' => 'text', 'placeholder' => 'Cash in Hand'),
                    array('name' => 'Amount', 'key' => 'amount', 'type' => 'number', 'placeholder' => '75000'),
                    array('name' => 'Reference No', 'key' => 'reference_no', 'type' => 'text', 'placeholder' => 'INT-FT-001'),
                    array('name' => 'Status', 'key' => 'status', 'type' => 'select', 'options' => array('Draft', 'Approved', 'Posted', 'Cleared', 'Pending')),
                    array('name' => 'Notes', 'key' => 'notes', 'type' => 'textarea', 'placeholder' => 'Optional internal note'),
                ),
                'search' => array('transfer_no', 'from_account', 'to_account', 'reference_no', 'status'),
            ),
            'recon' => array(
                'title' => 'Bank Reconciliation',
                'subtitle' => 'Compare book balance and bank statement balance, then track differences.',
                'table' => 'finance_bc_bank_reconciliations',
                'date' => 'statement_date',
                'number' => 'recon_no',
                'status_column' => 'status',
                'reference_column' => 'recon_no',
                'amount_labels' => array('Book Balance', 'Bank Balance', 'Difference'),
                'columns' => array('Recon ID', 'Bank Account', 'Statement Date', 'Book Balance', 'Bank Balance', 'Difference', 'Status'),
                'map' => array(
                    'Recon ID' => 'recon_no', 'Bank Account' => 'bank_account', 'Statement Date' => 'statement_date', 'Book Balance' => 'book_balance',
                    'Bank Balance' => 'bank_balance', 'Difference' => 'difference_amount', 'Status' => 'status'
                ),
                'save_columns' => array(
                    'branch_id' => 'int', 'recon_no' => 'string', 'bank_account' => 'string', 'statement_date' => 'date',
                    'book_balance' => 'money', 'bank_balance' => 'money', 'difference_amount' => 'money', 'status' => 'string', 'notes' => 'string'
                ),
                'fields' => array(
                    array('name' => 'Recon ID', 'key' => 'recon_no', 'type' => 'text', 'placeholder' => 'BR-001'),
                    array('name' => 'Bank Account', 'key' => 'bank_account', 'type' => 'text', 'placeholder' => 'HDFC Current 4821'),
                    array('name' => 'Statement Date', 'key' => 'statement_date', 'type' => 'date'),
                    array('name' => 'Book Balance', 'key' => 'book_balance', 'type' => 'number', 'placeholder' => '255000'),
                    array('name' => 'Bank Balance', 'key' => 'bank_balance', 'type' => 'number', 'placeholder' => '255000'),
                    array('name' => 'Difference', 'key' => 'difference_amount', 'type' => 'number', 'placeholder' => '0'),
                    array('name' => 'Status', 'key' => 'status', 'type' => 'select', 'options' => array('Reconciled', 'Pending', 'Mismatch', 'Draft')),
                    array('name' => 'Notes', 'key' => 'notes', 'type' => 'textarea', 'placeholder' => 'Optional internal note'),
                ),
                'search' => array('recon_no', 'bank_account', 'status'),
            ),
        );
    }

    public function getPageData($companyId, $filters)
    {
        $tab = $this->safeTab((string)($filters['tab'] ?? 'ledger'));
        $page = max(1, (int)($filters['page'] ?? 1));
        $perPage = (int)($filters['per_page'] ?? $this->defaultPerPage);
        if ($perPage < 5 || $perPage > 100) {
            $perPage = $this->defaultPerPage;
        }
        $filters['tab'] = $tab;
        $filters['period'] = $this->normalizePeriod((string)($filters['period'] ?? 'all'));
        $dateRange = $this->periodToDateRange($filters['period'], (string)($filters['from_date'] ?? ''), (string)($filters['to_date'] ?? ''));
        $rows = $this->getRows($companyId, $tab, $filters, $dateRange, $page, $perPage);

        return array(
            'tabs' => $this->publicTabs(),
            'active_tab' => $tab,
            'active_config' => $this->publicTab($this->tabs()[$tab]),
            'companies' => $this->getCompanies($companyId),
            'branches' => $this->getBranches($companyId),
            'filters' => $this->normalizeFilters($companyId, $filters, $dateRange),
            'rows' => $rows['rows'],
            'pagination' => $rows['pagination'],
            'kpis' => $this->getKpis($companyId, $filters, $dateRange),
            'analytics' => $this->getAnalytics($companyId, $filters, $dateRange),
            'detail' => $this->getKpiDetail($companyId, (string)($filters['detail_key'] ?? ''), $filters, $dateRange),
            'diagnostics' => $this->diagnostics($companyId),
            'generated_at' => date('Y-m-d H:i:s'),
        );
    }

    public function saveRecord($companyId, $userId, $tab, $payload)
    {
        $tab = $this->safeTab($tab);
        if ($tab === 'accounts') {
            $ops = new \App\Services\finance\FinanceStandaloneAccountingService();
            $id = $this->positiveInt($payload['id'] ?? 0);
            try {
                $result = $ops->saveBankCashAccount((int) $companyId, is_array($payload) ? $payload : array(), (int) $userId, $id);
                return array(
                    'success' => true,
                    'message' => (string) ($result['message'] ?? 'Bank/cash account saved.'),
                    'id' => (int) ($result['id'] ?? 0),
                    'row' => isset($result['account']) ? $this->formatBankCashAccountRow($result['account']) : array(),
                );
            } catch (\Throwable $e) {
                return array('success' => false, 'message' => $e->getMessage());
            }
        }
        $cfg = $this->tabs()[$tab];
        if (!empty($cfg['read_only'])) {
            return array('success' => false, 'message' => 'Cash & Bank Ledger is generated from posted vouchers. Create/post vouchers from the Vouchers module.');
        }
        $db = $this->financeDb();
        if (!$db->tableExists($cfg['table'])) {
            return array('success' => false, 'message' => 'Database table does not exist: ' . $cfg['table']);
        }

        $id = $this->positiveInt($payload['id'] ?? 0);
        $now = date('Y-m-d H:i:s');
        $data = array('company_id' => $companyId, 'updated_by' => $userId > 0 ? $userId : null, 'updated_at' => $now);
        foreach ($cfg['save_columns'] as $column => $type) {
            if (array_key_exists($column, $payload)) {
                $data[$column] = $this->castValue($payload[$column], $type);
            }
        }
        if (empty($data['branch_id'])) {
            $data['branch_id'] = null;
        }
        if (empty($data[$cfg['date']])) {
            $data[$cfg['date']] = date('Y-m-d');
        }
        if (empty($data[$cfg['number']])) {
            $data[$cfg['number']] = $this->nextNumber($companyId, $tab);
        }
        $data = $this->normalizeCalculatedColumns($tab, $data);

        if ($id > 0) {
            $existing = $db->table($cfg['table'])
                ->where('id', $id)
                ->where('company_id', $companyId)
                ->where('deleted_at IS NULL', null, false)
                ->get()->getRowArray();
            if (!is_array($existing)) {
                return array('success' => false, 'message' => 'Record was not found or already deleted.');
            }
            $db->table($cfg['table'])->where('id', $id)->where('company_id', $companyId)->update($data);
            $message = 'Banking & Cash record updated.';
        } else {
            $data['created_by'] = $userId > 0 ? $userId : null;
            $data['created_at'] = $now;
            $data['deleted_at'] = null;
            $db->table($cfg['table'])->insert($data);
            $id = (int)$db->insertID();
            $message = 'Banking & Cash record created.';
        }
        $this->logActivity($companyId, $userId, 'save', $id, $tab);
        return array('success' => true, 'message' => $message, 'id' => $id, 'tab' => $tab);
    }

    public function deleteRecord($companyId, $tab, $id, $userId)
    {
        $tab = $this->safeTab($tab);
        if ($tab === 'accounts') {
            try {
                $ops = new \App\Services\finance\FinanceStandaloneAccountingService();
                $result = $ops->deleteBankCashAccount((int) $companyId, (int) $id, (int) $userId);
                return array(
                    'success' => true,
                    'message' => (string) ($result['message'] ?? 'Bank/cash account deactivated.'),
                    'id' => (int) $id,
                );
            } catch (\Throwable $e) {
                return array('success' => false, 'message' => $e->getMessage());
            }
        }
        $cfg = $this->tabs()[$tab];
        if (!empty($cfg['read_only'])) {
            return array('success' => false, 'message' => 'Posted ledger rows cannot be deleted here. Cancel/reverse the voucher instead.');
        }
        if ($id <= 0) {
            return array('success' => false, 'message' => 'Invalid record id.');
        }
        $db = $this->financeDb();
        if (!$db->tableExists($cfg['table'])) {
            return array('success' => false, 'message' => 'Database table does not exist.');
        }
        $db->table($cfg['table'])->where('id', $id)->where('company_id', $companyId)->update(array(
            'deleted_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
            'updated_by' => $userId > 0 ? $userId : null,
        ));
        $this->logActivity($companyId, $userId, 'delete', $id, $tab);
        return array('success' => true, 'id' => $id, 'tab' => $tab);
    }

    public function duplicateRecord($companyId, $tab, $id, $userId)
    {
        $tab = $this->safeTab($tab);
        $cfg = $this->tabs()[$tab];
        if (!empty($cfg['read_only'])) {
            return array('success' => false, 'message' => 'Posted ledger rows cannot be duplicated here.');
        }
        if ($id <= 0) {
            return array('success' => false, 'message' => 'Invalid record id.');
        }
        $db = $this->financeDb();
        if (!$db->tableExists($cfg['table'])) {
            return array('success' => false, 'message' => 'Database table does not exist.');
        }
        $row = $db->table($cfg['table'])->where('id', $id)->where('company_id', $companyId)->where('deleted_at IS NULL', null, false)->get()->getRowArray();
        if (!is_array($row)) {
            return array('success' => false, 'message' => 'Record was not found.');
        }
        unset($row['id']);
        $row[$cfg['number']] = $this->nextNumber($companyId, $tab);
        $row['status'] = 'Draft';
        $row['created_by'] = $userId > 0 ? $userId : null;
        $row['updated_by'] = $userId > 0 ? $userId : null;
        $row['created_at'] = date('Y-m-d H:i:s');
        $row['updated_at'] = date('Y-m-d H:i:s');
        $row['deleted_at'] = null;
        $db->table($cfg['table'])->insert($row);
        $newId = (int)$db->insertID();
        $this->logActivity($companyId, $userId, 'duplicate', $newId, $tab);
        return array('success' => true, 'id' => $newId, 'tab' => $tab);
    }

    public function importRecords($companyId, $userId, $tab, $payload)
    {
        $tab = $this->safeTab($tab);
        $cfg = $this->tabs()[$tab];
        if (!empty($cfg['read_only'])) {
            return array('success' => false, 'message' => 'Import is available only for editable cash, bank, transfer and reconciliation tabs. Posted ledger rows must come from vouchers.');
        }
        $records = array();
        if (!empty($payload['rows']) && is_array($payload['rows'])) {
            $records = $payload['rows'];
        } elseif (!empty($payload['records']) && is_array($payload['records'])) {
            $records = $payload['records'];
        } elseif (!empty($payload['csv_text'])) {
            $records = $this->recordsFromCsv((string)$payload['csv_text']);
        }
        if (empty($records)) {
            return array('success' => false, 'message' => 'No import rows were received. Paste CSV with a header row.');
        }
        $count = 0;
        $errors = array();
        foreach ($records as $index => $record) {
            if (!is_array($record)) {
                continue;
            }
            $normalized = $this->normalizeImportRow($record, $cfg);
            $normalized['branch_id'] = $payload['branch_id'] ?? 0;
            $normalized['id'] = 0;
            $saved = $this->saveRecord($companyId, $userId, $tab, $normalized);
            if (!empty($saved['success'])) {
                $count++;
            } else {
                $errors[] = 'Row ' . ((int)$index + 1) . ': ' . (string)($saved['message'] ?? 'failed');
            }
        }
        return array('success' => $count > 0, 'message' => $count . ' record(s) imported.', 'imported' => $count, 'errors' => $errors, 'tab' => $tab);
    }

    private function getRows($companyId, $tab, $filters, $dateRange, $page, $perPage)
    {
        if ($tab === 'ledger') {
            return $this->getLedgerRows($companyId, $filters, $dateRange, $page, $perPage);
        }
        if ($tab === 'accounts') {
            return $this->getBankCashAccountRows($companyId, $filters, $page, $perPage);
        }
        $cfg = $this->tabs()[$tab];
        $db = $this->financeDb();
        if (!$db->tableExists($cfg['table'])) {
            return array('rows' => array(), 'pagination' => $this->pagination($page, $perPage, 0));
        }
        try {
            $total = (int)$this->rowsBuilder($companyId, $tab, $filters, $dateRange, true)->countAllResults();
            $rawRows = $this->rowsBuilder($companyId, $tab, $filters, $dateRange, false)
                ->orderBy($cfg['date'], 'DESC')
                ->orderBy($cfg['table'] . '.id', 'DESC')
                ->limit($perPage, ($page - 1) * $perPage)
                ->get()->getResultArray();
            $rows = array();
            foreach ($rawRows as $row) {
                $rows[] = $this->formatOperationalRow($tab, $row);
            }
            return array('rows' => $rows, 'pagination' => $this->pagination($page, $perPage, $total));
        } catch (\Throwable $e) {
            log_message('error', 'Banking Cash getRows failed: ' . $e->getMessage());
            return array('rows' => array(), 'pagination' => $this->pagination($page, $perPage, 0), 'error' => $e->getMessage());
        }
    }

    private function getBankCashAccountRows($companyId, $filters, $page, $perPage)
    {
        try {
            $ops = new \App\Services\finance\FinanceStandaloneAccountingService();
            $data = $ops->listBankCashAccounts((int) $companyId, array(
                'search' => (string) ($filters['search'] ?? ''),
                'status' => (string) ($filters['status'] ?? ''),
                'branch_id' => (int) ($filters['branch_id'] ?? 0),
                'per_page' => 500,
            ));
            $all = array();
            foreach (($data['rows'] ?? array()) as $row) {
                $all[] = $this->formatBankCashAccountRow($row);
            }
            $total = count($all);
            $page = max(1, (int) $page);
            $perPage = max(1, (int) $perPage);
            $slice = array_slice($all, ($page - 1) * $perPage, $perPage);
            return array('rows' => $slice, 'pagination' => $this->pagination($page, $perPage, $total));
        } catch (\Throwable $e) {
            log_message('error', 'Bank/cash account rows failed: ' . $e->getMessage());
            return array('rows' => array(), 'pagination' => $this->pagination($page, $perPage, 0), 'error' => $e->getMessage());
        }
    }

    private function formatBankCashAccountRow(array $row)
    {
        $kind = strtolower((string) ($row['account_kind'] ?? 'bank'));
        $status = strtolower((string) ($row['status'] ?? 'active'));
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'Type' => $kind,
            'Bank Name' => (string) ($row['bank_name'] ?? ''),
            'Account Holder' => (string) ($row['account_holder_name'] ?? ''),
            'Account Name' => (string) ($row['account_name'] ?? ''),
            'Account No' => (string) ($row['account_number_masked'] ?? ''),
            'IFSC' => (string) ($row['ifsc_code'] ?? ''),
            'Branch' => (string) ($row['bank_branch'] ?? ''),
            'Opening Balance' => (float) ($row['opening_balance'] ?? 0),
            'Status' => $status,
            'account_kind' => $kind,
            'bank_name' => (string) ($row['bank_name'] ?? ''),
            'account_holder_name' => (string) ($row['account_holder_name'] ?? ''),
            'account_name' => (string) ($row['account_name'] ?? ''),
            'account_number' => (string) ($row['account_number'] ?? ''),
            'ifsc_code' => (string) ($row['ifsc_code'] ?? ''),
            'bank_branch' => (string) ($row['bank_branch'] ?? ''),
            'opening_balance' => (float) ($row['opening_balance'] ?? 0),
            'status' => $status,
            'account_code' => (string) ($row['account_code'] ?? ''),
        );
    }

    private function getLedgerRows($companyId, $filters, $dateRange, $page, $perPage)
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_gl_ledger_entries')) {
            return array('rows' => array(), 'pagination' => $this->pagination($page, $perPage, 0));
        }
        try {
            $where = $this->ledgerWhereSql($companyId, $filters, $dateRange);
            $count = $db->query('SELECT COUNT(*) AS c FROM finance_gl_ledger_entries le LEFT JOIN finance_gl_accounts ga ON ga.id = le.account_id LEFT JOIN finance_vouchers v ON v.id = le.voucher_id ' . $where['sql'], $where['params'])->getRowArray();
            $total = (int)($count['c'] ?? 0);
            $limit = max(1, (int)$perPage);
            $offset = max(0, ((int)$page - 1) * $limit);
            $sql = 'SELECT le.id, le.company_id, le.branch_id, le.ledger_date, le.voucher_no, le.voucher_id, le.account_id, le.account_code, le.account_name, le.particulars, le.debit, le.credit, le.status, le.source_module, le.source_type, le.source_id, ga.account_type, ga.parent_account, v.voucher_type, v.party_name, v.payment_mode FROM finance_gl_ledger_entries le LEFT JOIN finance_gl_accounts ga ON ga.id = le.account_id LEFT JOIN finance_vouchers v ON v.id = le.voucher_id ' . $where['sql'] . ' ORDER BY le.ledger_date DESC, le.id DESC LIMIT ' . $limit . ' OFFSET ' . $offset;
            $rawRows = $db->query($sql, $where['params'])->getResultArray();
            $rows = array();
            foreach ($rawRows as $row) {
                $inflow = (float)($row['debit'] ?? 0);
                $outflow = (float)($row['credit'] ?? 0);
                $rows[] = array(
                    'id' => (int)($row['id'] ?? 0),
                    'readonly' => 1,
                    'Ledger Date' => (string)($row['ledger_date'] ?? ''),
                    'Voucher No' => (string)($row['voucher_no'] ?? ''),
                    'Voucher Type' => ucfirst((string)($row['voucher_type'] ?? 'Ledger')),
                    'Account' => trim((string)($row['account_code'] ?? '') . ' ' . (string)($row['account_name'] ?? '')),
                    'Particulars' => (string)($row['particulars'] ?? ($row['party_name'] ?? '')),
                    'Inflow' => $inflow,
                    'Outflow' => $outflow,
                    'Balance Impact' => $inflow - $outflow,
                    'Status' => ucfirst((string)($row['status'] ?? 'posted')),
                    'account_name' => (string)($row['account_name'] ?? ''),
                    'voucher_id' => (int)($row['voucher_id'] ?? 0),
                );
            }
            return array('rows' => $rows, 'pagination' => $this->pagination($page, $perPage, $total));
        } catch (\Throwable $e) {
            log_message('error', 'Banking Cash ledger rows failed: ' . $e->getMessage());
            return array('rows' => array(), 'pagination' => $this->pagination($page, $perPage, 0), 'error' => $e->getMessage());
        }
    }

    private function rowsBuilder($companyId, $tab, $filters, $dateRange, $forCount)
    {
        $cfg = $this->tabs()[$tab];
        $db = $this->financeDb();
        $table = $cfg['table'];
        $builder = $db->table($table);
        if (!$forCount) {
            $builder->select($table . '.*, fb.branch_name');
            if ($db->tableExists('finance_branches')) {
                $builder->join('finance_branches fb', 'fb.id = ' . $table . '.branch_id', 'left');
            }
        }
        $builder->where($table . '.company_id', $companyId)->where($table . '.deleted_at IS NULL', null, false);
        $branchId = (int)($filters['branch_id'] ?? 0);
        if ($branchId > 0) {
            $builder->where($table . '.branch_id', $branchId);
        }
        $status = trim((string)($filters['status'] ?? 'all'));
        if ($status !== '' && strtolower($status) !== 'all') {
            $builder->where($table . '.' . $cfg['status_column'], $status);
        }
        if (!empty($dateRange['from_date'])) {
            $builder->where($table . '.' . $cfg['date'] . ' >=', $dateRange['from_date']);
        }
        if (!empty($dateRange['to_date'])) {
            $builder->where($table . '.' . $cfg['date'] . ' <=', $dateRange['to_date']);
        }
        $search = trim((string)($filters['search'] ?? ''));
        if ($search !== '') {
            $builder->groupStart();
            foreach ($cfg['search'] as $index => $column) {
                if ($index === 0) {
                    $builder->like($table . '.' . $column, $search);
                } else {
                    $builder->orLike($table . '.' . $column, $search);
                }
            }
            $builder->groupEnd();
        }
        return $builder;
    }

    private function ledgerWhereSql($companyId, $filters, $dateRange)
    {
        $params = array((int)$companyId);
        $sql = ' WHERE le.company_id = ? AND le.status = \'posted\' AND ' . $this->cashBankConditionSql();
        $branchId = (int)($filters['branch_id'] ?? 0);
        if ($branchId > 0) {
            $sql .= ' AND le.branch_id = ?';
            $params[] = $branchId;
        }
        if (!empty($dateRange['from_date'])) {
            $sql .= ' AND le.ledger_date >= ?';
            $params[] = $dateRange['from_date'];
        }
        if (!empty($dateRange['to_date'])) {
            $sql .= ' AND le.ledger_date <= ?';
            $params[] = $dateRange['to_date'];
        }
        $search = trim((string)($filters['search'] ?? ''));
        if ($search !== '') {
            $like = '%' . strtolower($search) . '%';
            $sql .= ' AND (LOWER(COALESCE(le.voucher_no,\'\')) LIKE ? OR LOWER(COALESCE(le.account_name,\'\')) LIKE ? OR LOWER(COALESCE(le.particulars,\'\')) LIKE ? OR LOWER(COALESCE(v.party_name,\'\')) LIKE ?)';
            $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like;
        }
        return array('sql' => $sql, 'params' => $params);
    }

    private function cashBankConditionSql()
    {
        return "(LOWER(COALESCE(ga.account_code, le.account_code, '')) LIKE 'cash%' OR LOWER(COALESCE(ga.account_code, le.account_code, '')) LIKE 'bank%' OR LOWER(COALESCE(ga.account_name, le.account_name, '')) LIKE '%cash%' OR LOWER(COALESCE(ga.account_name, le.account_name, '')) LIKE '%bank%' OR LOWER(COALESCE(ga.account_name, le.account_name, '')) LIKE '%hdfc%' OR LOWER(COALESCE(ga.account_name, le.account_name, '')) LIKE '%icici%' OR LOWER(COALESCE(ga.account_name, le.account_name, '')) LIKE '%sbi%' OR LOWER(COALESCE(ga.parent_account, '')) LIKE '%bank%' OR LOWER(COALESCE(ga.parent_account, '')) LIKE '%cash%')";
    }

    private function getKpis($companyId, $filters, $dateRange)
    {
        $tab = $this->safeTab((string)($filters['tab'] ?? 'ledger'));
        if ($tab === 'ledger') {
            $summary = $this->ledgerSummary($companyId, $filters, $dateRange);
            return array(
                array('key' => 'ledger_balance', 'label' => 'Cash/Bank Balance', 'value' => $summary['balance'], 'format' => 'money', 'icon' => 'landmark', 'color' => $summary['balance'] >= 0 ? 'green' : 'red', 'note' => 'Debit minus credit from posted GL'),
                array('key' => 'ledger_inflow', 'label' => 'Total Inflows', 'value' => $summary['inflow'], 'format' => 'money', 'icon' => 'arrow-down-left', 'color' => 'green', 'note' => 'Debit movement into cash/bank'),
                array('key' => 'ledger_outflow', 'label' => 'Total Outflows', 'value' => $summary['outflow'], 'format' => 'money', 'icon' => 'arrow-up-right', 'color' => 'orange', 'note' => 'Credit movement out of cash/bank'),
                array('key' => 'ledger_accounts', 'label' => 'Cash/Bank Accounts', 'value' => $summary['accounts'], 'format' => 'number', 'icon' => 'wallet-cards', 'color' => 'blue', 'note' => 'Accounts detected from ledger'),
            );
        }
        $s = $this->operationalSummary($companyId, $tab, $filters, $dateRange);
        if ($tab === 'cash') {
            return array(
                array('key' => 'cash_balance', 'label' => 'Cash Balance', 'value' => $s['balance'], 'format' => 'money', 'icon' => 'wallet', 'color' => $s['balance'] >= 0 ? 'green' : 'red', 'note' => 'Receipt minus payment'),
                array('key' => 'cash_receipts', 'label' => 'Cash Receipts', 'value' => $s['receipt_amount'], 'format' => 'money', 'icon' => 'arrow-down-left', 'color' => 'green', 'note' => $s['count'] . ' cash record(s)'),
                array('key' => 'cash_payments', 'label' => 'Cash Payments', 'value' => $s['payment_amount'], 'format' => 'money', 'icon' => 'arrow-up-right', 'color' => 'orange', 'note' => 'Manual cash outflow'),
                array('key' => 'cash_records', 'label' => 'Cash Records', 'value' => $s['count'], 'format' => 'number', 'icon' => 'list-checks', 'color' => 'blue', 'note' => 'Cash book entries'),
            );
        }
        if ($tab === 'bank') {
            return array(
                array('key' => 'bank_balance', 'label' => 'Bank Balance', 'value' => $s['balance'], 'format' => 'money', 'icon' => 'landmark', 'color' => $s['balance'] >= 0 ? 'green' : 'red', 'note' => 'Deposit minus withdrawal'),
                array('key' => 'bank_deposits', 'label' => 'Deposits', 'value' => $s['deposit_amount'], 'format' => 'money', 'icon' => 'arrow-down-left', 'color' => 'green', 'note' => 'Manual deposits'),
                array('key' => 'bank_withdrawals', 'label' => 'Withdrawals', 'value' => $s['withdrawal_amount'], 'format' => 'money', 'icon' => 'arrow-up-right', 'color' => 'orange', 'note' => 'Manual withdrawals'),
                array('key' => 'bank_accounts', 'label' => 'Bank Accounts', 'value' => $s['distinct_accounts'], 'format' => 'number', 'icon' => 'building-2', 'color' => 'blue', 'note' => 'Accounts in bank book'),
            );
        }
        if ($tab === 'transfer') {
            return array(
                array('key' => 'transfer_amount', 'label' => 'Transfer Amount', 'value' => $s['amount'], 'format' => 'money', 'icon' => 'repeat-2', 'color' => 'blue', 'note' => 'Internal movement'),
                array('key' => 'transfer_records', 'label' => 'Transfer Records', 'value' => $s['count'], 'format' => 'number', 'icon' => 'list-checks', 'color' => 'green', 'note' => 'Fund transfer rows'),
                array('key' => 'transfer_cleared', 'label' => 'Cleared/Posted', 'value' => $s['cleared_count'], 'format' => 'number', 'icon' => 'check-circle-2', 'color' => 'green', 'note' => 'Confirmed transfers'),
                array('key' => 'transfer_pending', 'label' => 'Pending/Draft', 'value' => $s['pending_count'], 'format' => 'number', 'icon' => 'clock-3', 'color' => 'orange', 'note' => 'Needs confirmation'),
            );
        }
        return array(
            array('key' => 'recon_difference', 'label' => 'Net Difference', 'value' => $s['difference_amount'], 'format' => 'money', 'icon' => 'triangle-alert', 'color' => abs($s['difference_amount']) > 0 ? 'red' : 'green', 'note' => 'Book vs bank difference'),
            array('key' => 'recon_mismatch', 'label' => 'Open Issues', 'value' => $s['mismatch_count'], 'format' => 'number', 'icon' => 'alert-circle', 'color' => 'orange', 'note' => 'Mismatch or pending'),
            array('key' => 'recon_reconciled', 'label' => 'Reconciled', 'value' => $s['reconciled_count'], 'format' => 'number', 'icon' => 'check-circle-2', 'color' => 'green', 'note' => 'Matched statements'),
            array('key' => 'recon_accounts', 'label' => 'Bank Accounts', 'value' => $s['distinct_accounts'], 'format' => 'number', 'icon' => 'landmark', 'color' => 'blue', 'note' => 'Accounts reconciled'),
        );
    }

    private function ledgerSummary($companyId, $filters, $dateRange)
    {
        $db = $this->financeDb();
        $out = array('inflow' => 0, 'outflow' => 0, 'balance' => 0, 'accounts' => 0);
        if (!$db->tableExists('finance_gl_ledger_entries')) {
            return $out;
        }
        try {
            $where = $this->ledgerWhereSql($companyId, $filters, $dateRange);
            $sql = 'SELECT COALESCE(SUM(le.debit),0) AS inflow, COALESCE(SUM(le.credit),0) AS outflow, COUNT(DISTINCT COALESCE(CAST(le.account_id AS CHAR), le.account_name)) AS accounts FROM finance_gl_ledger_entries le LEFT JOIN finance_gl_accounts ga ON ga.id = le.account_id LEFT JOIN finance_vouchers v ON v.id = le.voucher_id ' . $where['sql'];
            $row = $db->query($sql, $where['params'])->getRowArray();
            $out['inflow'] = (float)($row['inflow'] ?? 0);
            $out['outflow'] = (float)($row['outflow'] ?? 0);
            $out['balance'] = $out['inflow'] - $out['outflow'];
            $out['accounts'] = (int)($row['accounts'] ?? 0);
        } catch (\Throwable $e) {
            log_message('error', 'Banking Cash ledger summary failed: ' . $e->getMessage());
        }
        return $out;
    }

    private function operationalSummary($companyId, $tab, $filters, $dateRange)
    {
        $db = $this->financeDb();
        $cfg = $this->tabs()[$tab];
        $out = array(
            'count' => 0, 'receipt_amount' => 0, 'payment_amount' => 0, 'deposit_amount' => 0, 'withdrawal_amount' => 0,
            'balance' => 0, 'amount' => 0, 'difference_amount' => 0, 'mismatch_count' => 0, 'reconciled_count' => 0,
            'pending_count' => 0, 'cleared_count' => 0, 'distinct_accounts' => 0
        );
        if (!$db->tableExists($cfg['table'])) {
            return $out;
        }
        try {
            $builder = $this->summaryBuilder($companyId, $tab, $filters, $dateRange);
            if ($tab === 'cash') {
                $builder->select('COUNT(*) AS row_count, COALESCE(SUM(receipt_amount),0) AS receipt_amount, COALESCE(SUM(payment_amount),0) AS payment_amount', false);
            } elseif ($tab === 'bank') {
                $builder->select('COUNT(*) AS row_count, COALESCE(SUM(deposit_amount),0) AS deposit_amount, COALESCE(SUM(withdrawal_amount),0) AS withdrawal_amount, COUNT(DISTINCT bank_account) AS distinct_accounts', false);
            } elseif ($tab === 'transfer') {
                $builder->select("COUNT(*) AS row_count, COALESCE(SUM(amount),0) AS amount, SUM(CASE WHEN status IN ('Cleared','Posted','Approved') THEN 1 ELSE 0 END) AS cleared_count, SUM(CASE WHEN status IN ('Draft','Pending') THEN 1 ELSE 0 END) AS pending_count", false);
            } else {
                $builder->select("COUNT(*) AS row_count, COALESCE(SUM(difference_amount),0) AS difference_amount, SUM(CASE WHEN status IN ('Mismatch','Pending') OR difference_amount <> 0 THEN 1 ELSE 0 END) AS mismatch_count, SUM(CASE WHEN status = 'Reconciled' THEN 1 ELSE 0 END) AS reconciled_count, COUNT(DISTINCT bank_account) AS distinct_accounts", false);
            }
            $row = $builder->get()->getRowArray();
            foreach ($out as $key => $value) {
                if (array_key_exists($key, (array)$row)) {
                    $out[$key] = is_numeric($row[$key]) ? (float)$row[$key] : $row[$key];
                }
            }
            $out['count'] = (int)($row['row_count'] ?? 0);
            if ($tab === 'cash') {
                $out['balance'] = (float)$out['receipt_amount'] - (float)$out['payment_amount'];
            } elseif ($tab === 'bank') {
                $out['balance'] = (float)$out['deposit_amount'] - (float)$out['withdrawal_amount'];
            }
        } catch (\Throwable $e) {
            log_message('error', 'Banking Cash operational summary failed: ' . $e->getMessage());
        }
        return $out;
    }

    private function summaryBuilder($companyId, $tab, $filters, $dateRange)
    {
        $cfg = $this->tabs()[$tab];
        $table = $cfg['table'];
        $db = $this->financeDb();
        $builder = $db->table($table)->where('company_id', $companyId)->where('deleted_at IS NULL', null, false);
        $branchId = (int)($filters['branch_id'] ?? 0);
        if ($branchId > 0) {
            $builder->where('branch_id', $branchId);
        }
        if (!empty($dateRange['from_date'])) {
            $builder->where($cfg['date'] . ' >=', $dateRange['from_date']);
        }
        if (!empty($dateRange['to_date'])) {
            $builder->where($cfg['date'] . ' <=', $dateRange['to_date']);
        }
        return $builder;
    }

    private function getAnalytics($companyId, $filters, $dateRange)
    {
        return array(
            'movement' => $this->movementChart($companyId, $filters, $dateRange),
            'accounts' => $this->accountChart($companyId, $filters, $dateRange),
            'reconciliation' => $this->reconciliationChart($companyId, $filters, $dateRange),
        );
    }

    private function movementChart($companyId, $filters, $dateRange)
    {
        $s = $this->ledgerSummary($companyId, $filters, $dateRange);
        if ((float)$s['inflow'] > 0 || (float)$s['outflow'] > 0) {
            return array(
                array('label' => 'Inflow', 'value' => (float)$s['inflow']),
                array('label' => 'Outflow', 'value' => (float)$s['outflow']),
            );
        }
        $cash = $this->operationalSummary($companyId, 'cash', $filters, $dateRange);
        $bank = $this->operationalSummary($companyId, 'bank', $filters, $dateRange);
        return array(
            array('label' => 'Cash Receipt', 'value' => (float)$cash['receipt_amount']),
            array('label' => 'Cash Payment', 'value' => (float)$cash['payment_amount']),
            array('label' => 'Bank Deposit', 'value' => (float)$bank['deposit_amount']),
            array('label' => 'Bank Withdrawal', 'value' => (float)$bank['withdrawal_amount']),
        );
    }

    private function accountChart($companyId, $filters, $dateRange)
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_gl_ledger_entries')) {
            return array();
        }
        try {
            $where = $this->ledgerWhereSql($companyId, $filters, $dateRange);
            $sql = 'SELECT COALESCE(le.account_name,\'Unknown\') AS label, COALESCE(SUM(le.debit - le.credit),0) AS value FROM finance_gl_ledger_entries le LEFT JOIN finance_gl_accounts ga ON ga.id = le.account_id LEFT JOIN finance_vouchers v ON v.id = le.voucher_id ' . $where['sql'] . ' GROUP BY COALESCE(le.account_name,\'Unknown\') ORDER BY ABS(value) DESC LIMIT 6';
            return $db->query($sql, $where['params'])->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'Banking Cash account chart failed: ' . $e->getMessage());
            return array();
        }
    }

    private function reconciliationChart($companyId, $filters, $dateRange)
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_bc_bank_reconciliations')) {
            return array();
        }
        try {
            $rows = $this->summaryBuilder($companyId, 'recon', $filters, $dateRange)
                ->select('status AS label, COUNT(*) AS value', false)
                ->groupBy('status')
                ->orderBy('value', 'DESC')
                ->get()->getResultArray();
            return is_array($rows) ? $rows : array();
        } catch (\Throwable $e) {
            return array();
        }
    }

    private function getKpiDetail($companyId, $detailKey, $filters, $dateRange)
    {
        if ($detailKey === '') {
            return array('key' => '', 'title' => '', 'rows' => array(), 'columns' => array());
        }
        $map = array(
            'ledger_balance' => array('tab' => 'ledger', 'title' => 'Cash/Bank Ledger Balance Details'),
            'ledger_inflow' => array('tab' => 'ledger', 'title' => 'Cash/Bank Inflow Details'),
            'ledger_outflow' => array('tab' => 'ledger', 'title' => 'Cash/Bank Outflow Details'),
            'ledger_accounts' => array('tab' => 'ledger', 'title' => 'Cash/Bank Accounts'),
            'cash_balance' => array('tab' => 'cash', 'title' => 'Cash Balance Details'),
            'cash_receipts' => array('tab' => 'cash', 'title' => 'Cash Receipt Details'),
            'cash_payments' => array('tab' => 'cash', 'title' => 'Cash Payment Details'),
            'bank_balance' => array('tab' => 'bank', 'title' => 'Bank Balance Details'),
            'bank_deposits' => array('tab' => 'bank', 'title' => 'Bank Deposit Details'),
            'bank_withdrawals' => array('tab' => 'bank', 'title' => 'Bank Withdrawal Details'),
            'transfer_amount' => array('tab' => 'transfer', 'title' => 'Fund Transfer Details'),
            'recon_difference' => array('tab' => 'recon', 'title' => 'Bank Reconciliation Difference Details'),
            'recon_mismatch' => array('tab' => 'recon', 'title' => 'Reconciliation Open Issues'),
        );
        if (!isset($map[$detailKey])) {
            return array('key' => '', 'title' => '', 'rows' => array(), 'columns' => array());
        }
        $tab = $map[$detailKey]['tab'];
        $detailFilters = $filters;
        $detailFilters['tab'] = $tab;
        $rows = $this->getRows($companyId, $tab, $detailFilters, $dateRange, 1, 100);
        $columns = $this->publicTab($this->tabs()[$tab])['columns'];
        return array('key' => $detailKey, 'title' => $map[$detailKey]['title'], 'tab' => $tab, 'columns' => $columns, 'rows' => $rows['rows']);
    }

    private function formatOperationalRow($tab, $row)
    {
        $cfg = $this->tabs()[$tab];
        $out = array('id' => (int)($row['id'] ?? 0), 'readonly' => 0, 'branch_id' => (int)($row['branch_id'] ?? 0), 'branch_name' => (string)($row['branch_name'] ?? ''));
        foreach ($cfg['map'] as $label => $column) {
            $value = $row[$column] ?? '';
            if (in_array($label, $cfg['amount_labels'], true)) {
                $value = (float)$value;
            }
            $out[$label] = $value;
            $out[$column] = $value;
        }
        if (isset($row['notes'])) {
            $out['notes'] = (string)$row['notes'];
        }
        return $out;
    }

    private function normalizeCalculatedColumns($tab, $data)
    {
        if ($tab === 'cash') {
            $receipt = (float)($data['receipt_amount'] ?? 0);
            $payment = (float)($data['payment_amount'] ?? 0);
            if (!isset($data['balance_amount']) || (float)$data['balance_amount'] == 0) {
                $data['balance_amount'] = $receipt - $payment;
            }
        } elseif ($tab === 'bank') {
            $deposit = (float)($data['deposit_amount'] ?? 0);
            $withdrawal = (float)($data['withdrawal_amount'] ?? 0);
            if (!isset($data['balance_amount']) || (float)$data['balance_amount'] == 0) {
                $data['balance_amount'] = $deposit - $withdrawal;
            }
        } elseif ($tab === 'recon') {
            $book = (float)($data['book_balance'] ?? 0);
            $bank = (float)($data['bank_balance'] ?? 0);
            if (!isset($data['difference_amount']) || (float)$data['difference_amount'] == 0) {
                $data['difference_amount'] = $book - $bank;
            }
        }
        if (isset($data['status']) && trim((string)$data['status']) === '') {
            $data['status'] = 'Draft';
        }
        return $data;
    }

    private function normalizeImportRow($row, $cfg)
    {
        $out = array();
        foreach ($cfg['save_columns'] as $column => $type) {
            foreach (array($column, str_replace('_', ' ', $column), ucwords(str_replace('_', ' ', $column))) as $key) {
                if (array_key_exists($key, $row)) {
                    $out[$column] = $row[$key];
                    break;
                }
            }
        }
        return $out;
    }

    private function recordsFromCsv($csvText)
    {
        $csvText = trim((string)$csvText);
        if ($csvText === '') {
            return array();
        }
        $lines = preg_split('/\r\n|\n|\r/', $csvText);
        $headers = null;
        $records = array();
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $cols = str_getcsv($line);
            if ($headers === null) {
                $headers = array();
                foreach ($cols as $h) {
                    $headers[] = trim((string)$h);
                }
                continue;
            }
            $row = array();
            foreach ($headers as $i => $h) {
                $row[$h] = isset($cols[$i]) ? trim((string)$cols[$i]) : '';
            }
            $records[] = $row;
        }
        return $records;
    }

    private function castValue($value, $type)
    {
        if ($type === 'money') {
            return $this->money($value);
        }
        if ($type === 'int') {
            $n = (int)$value;
            return $n > 0 ? $n : null;
        }
        if ($type === 'date') {
            return $this->dateOrToday($value);
        }
        return trim((string)$value);
    }

    private function publicTabs()
    {
        $out = array();
        foreach ($this->tabs() as $key => $cfg) {
            $out[$key] = $this->publicTab($cfg);
        }
        return $out;
    }

    private function publicTab($cfg)
    {
        return array(
            'title' => $cfg['title'],
            'subtitle' => $cfg['subtitle'],
            'columns' => $cfg['columns'],
            'fields' => $cfg['fields'],
            'read_only' => !empty($cfg['read_only']) ? 1 : 0,
            'amount_labels' => isset($cfg['amount_labels']) ? $cfg['amount_labels'] : array(),
        );
    }

    private function safeTab($tab)
    {
        $tabs = $this->tabs();
        return isset($tabs[$tab]) ? $tab : 'ledger';
    }

    private function normalizeFilters($companyId, $filters, $dateRange)
    {
        return array(
            'company_id' => $companyId,
            'branch_id' => (int)($filters['branch_id'] ?? 0),
            'period' => $this->normalizePeriod((string)($filters['period'] ?? 'all')),
            'from_date' => $dateRange['from_date'],
            'to_date' => $dateRange['to_date'],
            'status' => (string)($filters['status'] ?? 'all'),
            'search' => (string)($filters['search'] ?? ''),
        );
    }

    private function pagination($page, $perPage, $total)
    {
        return array('page' => (int)$page, 'per_page' => (int)$perPage, 'total' => (int)$total, 'total_pages' => max(1, (int)ceil(((int)$total) / max(1, (int)$perPage))));
    }

    private function getCompanies($companyId)
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_companies')) {
            return array(array('id' => $companyId, 'company_name' => 'Company #' . $companyId, 'company_code' => 'COMP'));
        }
        $builder = $db->table('finance_companies')->select('id, company_name, company_code, status');
        if ($db->fieldExists('deleted_at', 'finance_companies')) {
            $builder->where('deleted_at IS NULL', null, false);
        }
        if ($db->fieldExists('is_default', 'finance_companies')) {
            $builder->orderBy('is_default', 'DESC');
        }
        return $builder->orderBy('company_name', 'ASC')->get()->getResultArray();
    }

    private function getBranches($companyId)
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_branches')) {
            return array();
        }
        $builder = $db->table('finance_branches')->select('id, branch_name, branch_code, status')->where('company_id', $companyId);
        if ($db->fieldExists('deleted_at', 'finance_branches')) {
            $builder->where('deleted_at IS NULL', null, false);
        }
        return $builder->orderBy('branch_name', 'ASC')->get()->getResultArray();
    }

    private function periodToDateRange($period, $fromDate, $toDate)
    {
        $today = date('Y-m-d');
        $range = array('from_date' => '', 'to_date' => '');
        if ($period === 'today') {
            $range['from_date'] = $today; $range['to_date'] = $today;
        } elseif ($period === 'week') {
            $range['from_date'] = date('Y-m-d', strtotime('monday this week')); $range['to_date'] = date('Y-m-d', strtotime('sunday this week'));
        } elseif ($period === 'month') {
            $range['from_date'] = date('Y-m-01'); $range['to_date'] = date('Y-m-t');
        } elseif ($period === 'year') {
            $range['from_date'] = date('Y-01-01'); $range['to_date'] = date('Y-12-31');
        } elseif ($period === 'custom') {
            $range['from_date'] = $this->dateOrEmpty($fromDate); $range['to_date'] = $this->dateOrEmpty($toDate);
        }
        return $range;
    }

    private function normalizePeriod($period)
    {
        return in_array($period, array('all', 'today', 'week', 'month', 'year', 'custom'), true) ? $period : 'all';
    }

    private function dateOrEmpty($value)
    {
        $value = trim((string)$value);
        if ($value === '') { return ''; }
        $ts = strtotime($value);
        return $ts ? date('Y-m-d', $ts) : '';
    }

    private function dateOrToday($value)
    {
        $d = $this->dateOrEmpty($value);
        return $d !== '' ? $d : date('Y-m-d');
    }

    private function money($value)
    {
        return (float)str_replace(array(',', '₹', ' '), '', (string)$value);
    }

    private function positiveInt($value)
    {
        $n = (int)$value;
        return $n > 0 ? $n : 0;
    }

    private function nextNumber($companyId, $tab)
    {
        $cfg = $this->tabs()[$tab];
        $prefixMap = array('cash' => 'CB', 'bank' => 'BB', 'transfer' => 'FT', 'recon' => 'BR');
        $prefix = isset($prefixMap[$tab]) ? $prefixMap[$tab] : 'BC';
        $db = $this->financeDb();
        if (!$db->tableExists($cfg['table'])) {
            return $prefix . '-' . date('YmdHis');
        }
        $count = (int)$db->table($cfg['table'])->where('company_id', $companyId)->countAllResults();
        return $prefix . '-' . str_pad((string)($count + 1), 4, '0', STR_PAD_LEFT);
    }

    private function logActivity($companyId, $userId, $action, $referenceId, $tab)
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_activity_logs')) {
            return;
        }
        try {
            $db->table('finance_activity_logs')->insert(array(
                'company_id' => $companyId,
                'user_id' => $userId > 0 ? $userId : null,
                'module_key' => 'banking-cash',
                'action_key' => $action,
                'reference_id' => $referenceId,
                'message' => 'Banking & Cash ' . $tab . ' ' . $action,
                'ip_address' => '',
                'created_at' => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) {
            log_message('error', 'Banking Cash activity log failed: ' . $e->getMessage());
        }
    }

    private function diagnostics($companyId)
    {
        $db = $this->financeDb();
        $out = array();
        foreach ($this->tabs() as $key => $cfg) {
            if ($key === 'ledger') {
                $out[$key] = array('table' => 'finance_gl_ledger_entries', 'exists' => $db->tableExists('finance_gl_ledger_entries') ? 1 : 0);
                continue;
            }
            $exists = $db->tableExists($cfg['table']);
            $out[$key] = array('table' => $cfg['table'], 'exists' => $exists ? 1 : 0, 'company_count' => 0);
            if ($exists) {
                $out[$key]['company_count'] = (int)$db->table($cfg['table'])->where('company_id', $companyId)->where('deleted_at IS NULL', null, false)->countAllResults();
            }
        }
        return $out;
    }
}
