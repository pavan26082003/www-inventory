<?php

namespace App\Models\finance;

use App\Services\finance\FinanceApPurchaseOrderService;
use App\Services\finance\FinanceHybridCapabilityService;

/**
 * FinanceAccountsPayableModel
 * Accounts Payable connected to posted General Ledger entries.
 * PHP 7.4.33 compatible.
 */
class FinanceAccountsPayableModel extends FinanceBaseModel
{
    private $defaultPerPage = 8;

    /** @var array<string,mixed>|null */
    private $hybridCaps = null;

    public function getPageData(int $companyId, array $filters): array
    {
        $this->hybridCaps = $this->resolveHybridCaps($companyId, $filters);
            $poBackfill = null;
        if (!empty($this->hybridCaps['show_po_tab'])) {
            $poService = new FinanceApPurchaseOrderService($this->financeDb());
            $poService->ensureTable();
            // When Procurement owns POs, pull recently approved/generated POs into the Finance mirror.
            if (!empty($this->hybridCaps['has_procurement']) || !empty($this->hybridCaps['po_read_only'])) {
                try {
                    $brandId = (int) ($this->hybridCaps['brand_id'] ?? $companyId);
                    $userId = (int) ($filters['user_id'] ?? 0);
                    $poBackfill = $poService->backfillRecentApprovedFromProcurement($companyId, $userId, $brandId, 50);
                } catch (\Throwable $e) {
                    log_message('error', 'Finance AP PO backfill failed: ' . $e->getMessage());
                    $poBackfill = array('success' => false, 'synced' => 0, 'message' => $e->getMessage());
                }
            }
        }

        // Apply bank-paid amounts onto payable register (source_ref_no = FIN-REQ / invoice no).
        $paidSync = null;
        try {
            $paidSync = $this->reconcilePayablePaidAmounts($companyId);
        } catch (\Throwable $e) {
            log_message('error', 'Finance AP paid-amount reconcile failed: ' . $e->getMessage());
            $paidSync = array('success' => false, 'updated' => 0, 'message' => $e->getMessage());
        }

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
            'hybrid' => $this->hybridCaps,
            'combination_audit' => $this->combinationAuditSnapshot($companyId, $filters),
            'po_backfill' => $poBackfill,
            'paid_sync' => $paidSync,
            'generated_at' => date('Y-m-d H:i:s'),
        );
    }

    public function saveRecord(int $companyId, int $userId, string $tab, array $payload): array
    {
        $this->hybridCaps = $this->resolveHybridCaps($companyId, $payload);
        $tab = $this->safeTab($tab);
        $cfg = $this->tabConfig()[$tab];

        if ($tab === 'po' && (empty($this->hybridCaps['allow_local_po_create']) || !empty($cfg['read_only']))) {
            return array(
                'success' => false,
                'message' => 'Procurement owns purchase orders for this company. Finance shows a read-only mirror — edit the PO in Procurement.',
                'row' => array()
            );
        }

        if (!empty($cfg['read_only'])) {
            return array(
                'success' => false,
                'message' => 'This tab is calculated from posted vouchers and cannot be edited here. Create/post vendor invoice or payment vouchers from the Vouchers module.',
                'row' => array()
            );
        }

        $db = $this->financeDb();
        if (!$db->tableExists($cfg['table'])) {
            return array('success' => false, 'message' => 'Accounts Payable table is missing: ' . $cfg['table'], 'row' => array());
        }

        $id = $this->positiveInt($payload['id'] ?? ($payload['_id'] ?? 0));
        if ($tab === 'po' && $id > 0) {
            $existingPo = $db->table($cfg['table'])
                ->select('id, source_module, ownership_mode')
                ->where('company_id', $companyId)
                ->where('id', $id)
                ->get()
                ->getRowArray();
            if (!empty($existingPo) && strtolower((string) ($existingPo['source_module'] ?? '')) === 'procurement') {
                return array(
                    'success' => false,
                    'message' => 'This purchase order is a Procurement mirror and is read-only in Finance.',
                    'row' => array()
                );
            }
        }

        $now = date('Y-m-d H:i:s');

        $data = array(
            'company_id' => $companyId,
            'updated_by' => $userId > 0 ? $userId : null,
            'updated_at' => $now,
        );

        foreach ($cfg['save_columns'] as $column => $type) {
            if (array_key_exists($column, $payload)) {
                $data[$column] = $this->castValue($payload[$column], $type);
            }
        }

        if ($tab === 'po') {
            $data['source_module'] = 'finance';
            $data['ownership_mode'] = 'finance_local';
            if ($id <= 0 && empty($data['source_reference_no']) && !empty($data['po_number'])) {
                $data['source_reference_no'] = $data['po_number'];
            }
        }

        if (array_key_exists('branch_id', $cfg['save_columns']) && empty($data['branch_id'])) {
            $data['branch_id'] = null;
        }

        $this->applyCompanyStatutoryTaxes($companyId, 'accounts-payable', $tab, $data);
        $data = $this->normalizeCalculatedColumns($tab, $data);

        $referenceColumn = (string)$cfg['reference_column'];
        if ($referenceColumn !== '' && empty($data[$referenceColumn])) {
            $data[$referenceColumn] = $this->nextReference($companyId, $tab);
        }

        if ($id > 0) {
            $exists = $db->table($cfg['table'])
                ->where('id', $id)
                ->where('company_id', $companyId)
                ->where('deleted_at', null)
                ->get()
                ->getRowArray();

            if (!is_array($exists)) {
                return array('success' => false, 'message' => 'Record was not found or already deleted.', 'row' => array());
            }

            $db->table($cfg['table'])
                ->where('id', $id)
                ->where('company_id', $companyId)
                ->update($data);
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
            'accounts-payable',
            $tab,
            (string) $cfg['table'],
            $id
        );

        return array(
            'success' => true,
            'message' => $this->appendGlPostingMessage('Accounts Payable record saved successfully.', $glResult),
            'row' => $this->getSingleRow($companyId, $tab, $id),
            'gl_posting' => $glResult,
        );
    }

    public function deleteRecord(int $companyId, string $tab, int $id, int $userId): array
    {
        $this->hybridCaps = $this->resolveHybridCaps($companyId);
        $tab = $this->safeTab($tab);
        $cfg = $this->tabConfig()[$tab];

        if (!empty($cfg['read_only'])) {
            return array('success' => false, 'message' => 'Posted ledger rows cannot be deleted from Accounts Payable.');
        }

        if ($id <= 0) {
            return array('success' => false, 'message' => 'Invalid record ID.');
        }

        $db = $this->financeDb();
        if (!$db->tableExists($cfg['table'])) {
            return array('success' => false, 'message' => 'Accounts Payable table is missing: ' . $cfg['table']);
        }

        $postedBlock = $this->refuseDeleteIfPostedToGl($companyId, (string) $cfg['table'], $id);
        if ($postedBlock !== null) {
            return $postedBlock;
        }

        if ($tab === 'po') {
            $existingPo = $db->table($cfg['table'])
                ->select('id, source_module')
                ->where('company_id', $companyId)
                ->where('id', $id)
                ->get()
                ->getRowArray();
            if (!empty($existingPo) && strtolower((string) ($existingPo['source_module'] ?? '')) === 'procurement') {
                return array('success' => false, 'message' => 'Procurement-mirrored purchase orders cannot be deleted from Finance.');
            }
        }

        $db->table($cfg['table'])
            ->where('id', $id)
            ->where('company_id', $companyId)
            ->update(array(
                'deleted_at' => date('Y-m-d H:i:s'),
                'updated_by' => $userId > 0 ? $userId : null,
                'updated_at' => date('Y-m-d H:i:s'),
            ));

        $this->logActivity($companyId, $userId, 'delete', $id, $tab);

        return array('success' => true, 'id' => $id);
    }

    public function duplicateRecord(int $companyId, string $tab, int $id, int $userId): array
    {
        $this->hybridCaps = $this->resolveHybridCaps($companyId);
        $tab = $this->safeTab($tab);
        $cfg = $this->tabConfig()[$tab];

        if (!empty($cfg['read_only'])) {
            return array('success' => false, 'message' => 'Posted ledger rows cannot be duplicated from Accounts Payable.');
        }

        if ($tab === 'po' && empty($this->hybridCaps['allow_local_po_create'])) {
            return array('success' => false, 'message' => 'Procurement owns purchase orders — Finance cannot duplicate the mirror.', 'row' => array());
        }

        if ($id <= 0) {
            return array('success' => false, 'message' => 'Invalid record ID.', 'row' => array());
        }

        $db = $this->financeDb();
        if (!$db->tableExists($cfg['table'])) {
            return array('success' => false, 'message' => 'Accounts Payable table is missing: ' . $cfg['table'], 'row' => array());
        }

        $row = $db->table($cfg['table'])
            ->where('id', $id)
            ->where('company_id', $companyId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        if (!is_array($row)) {
            return array('success' => false, 'message' => 'Source record was not found.', 'row' => array());
        }

        unset($row['id']);
        $row['created_by'] = $userId > 0 ? $userId : null;
        $row['updated_by'] = $userId > 0 ? $userId : null;
        $row['created_at'] = date('Y-m-d H:i:s');
        $row['updated_at'] = date('Y-m-d H:i:s');
        $row['deleted_at'] = null;

        $referenceColumn = (string)$cfg['reference_column'];
        if ($referenceColumn !== '' && array_key_exists($referenceColumn, $row)) {
            $row[$referenceColumn] = $this->nextReference($companyId, $tab);
        }

        $db->table($cfg['table'])->insert($row);
        $newId = (int)$db->insertID();

        $this->logActivity($companyId, $userId, 'duplicate', $newId, $tab);

        return array(
            'success' => true,
            'message' => 'Accounts Payable record duplicated.',
            'row' => $this->getSingleRow($companyId, $tab, $newId),
        );
    }

    public function importRecords(int $companyId, int $userId, string $tab, array $payload): array
    {
        $this->hybridCaps = $this->resolveHybridCaps($companyId, $payload);
        $tab = $this->safeTab($tab);
        $cfg = $this->tabConfig()[$tab];

        if (!empty($cfg['read_only'])) {
            return array('success' => false, 'message' => 'Import is available only for editable AP register tabs, not the posted ledger tab.');
        }

        if ($tab === 'po' && empty($this->hybridCaps['allow_local_po_create'])) {
            return array(
                'success' => false,
                'message' => 'Procurement owns purchase orders for this company. Finance cannot import local POs while Procurement is installed.',
            );
        }

        $db = $this->financeDb();
        if (!$db->tableExists($cfg['table'])) {
            return array('success' => false, 'message' => 'Accounts Payable table is missing: ' . $cfg['table']);
        }

        $rows = $this->recordsFromCsv((string)($payload['csv_text'] ?? ''));
        if (empty($rows)) {
            return array('success' => false, 'message' => 'No import rows were found. Paste CSV with a header row.');
        }

        $inserted = 0;
        $now = date('Y-m-d H:i:s');

        foreach ($rows as $row) {
            $data = array('company_id' => $companyId, 'created_by' => $userId > 0 ? $userId : null, 'updated_by' => $userId > 0 ? $userId : null, 'created_at' => $now, 'updated_at' => $now, 'deleted_at' => null);

            foreach ($cfg['save_columns'] as $column => $type) {
                if (array_key_exists($column, $row)) {
                    $data[$column] = $this->castValue($row[$column], $type);
                }
            }

            if ($tab === 'po') {
                $data['source_module'] = 'finance';
                $data['ownership_mode'] = 'finance_local';
                if (empty($data['source_reference_no']) && !empty($data['po_number'])) {
                    $data['source_reference_no'] = $data['po_number'];
                }
            }

            if (array_key_exists('branch_id', $cfg['save_columns']) && empty($data['branch_id'])) {
                $data['branch_id'] = null;
            }

            $this->applyCompanyStatutoryTaxes($companyId, 'accounts-payable', $tab, $data);
            $data = $this->normalizeCalculatedColumns($tab, $data);

            $referenceColumn = (string)$cfg['reference_column'];
            if ($referenceColumn !== '' && empty($data[$referenceColumn])) {
                $data[$referenceColumn] = $this->nextReference($companyId, $tab);
            }

            $db->table($cfg['table'])->insert($data);
            $inserted++;
        }

        $this->logActivity($companyId, $userId, 'import', $inserted, $tab);

        return array('success' => true, 'message' => $inserted . ' Accounts Payable row(s) imported.', 'inserted' => $inserted);
    }

    private function getRows(int $companyId, string $tab, array $filters, int $page, int $perPage): array
    {
        if ($tab === 'ledger') {
            return $this->getLedgerRows($companyId, $filters, $page, $perPage);
        }

        $cfg = $this->tabConfig()[$tab];
        $db = $this->financeDb();

        if (!$db->tableExists($cfg['table'])) {
            return array('rows' => array(), 'pagination' => $this->pagination($page, $perPage, 0));
        }

        $total = (int)$this->rowsBuilder($companyId, $tab, $filters, false)->countAllResults();
        $rows = $this->rowsBuilder($companyId, $tab, $filters, true)
            ->limit($perPage, ($page - 1) * $perPage)
            ->get()
            ->getResultArray();

        $formatted = array();
        foreach ($rows as $row) {
            $formatted[] = $this->formatRow($tab, $row);
        }

        return array('rows' => $formatted, 'pagination' => $this->pagination($page, $perPage, $total));
    }

    private function getLedgerRows(int $companyId, array $filters, int $page, int $perPage): array
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_gl_ledger_entries')) {
            return array('rows' => array(), 'pagination' => $this->pagination($page, $perPage, 0));
        }

        $where = $this->ledgerWhereSql($companyId, $filters);
        $countRow = $db->query(
            'SELECT COUNT(*) AS row_count FROM finance_gl_ledger_entries le LEFT JOIN finance_gl_accounts ga ON ga.id = le.account_id ' . $where['sql'],
            $where['params']
        )->getRowArray();
        $total = (int)($countRow['row_count'] ?? 0);

        $limit = max(1, (int)$perPage);
        $offset = max(0, ((int)$page - 1) * $limit);

        $sql = 'SELECT le.*, ga.account_type, ga.parent_account
                FROM finance_gl_ledger_entries le
                LEFT JOIN finance_gl_accounts ga ON ga.id = le.account_id
                ' . $where['sql'] . '
                ORDER BY le.ledger_date DESC, le.id DESC
                LIMIT ' . $limit . ' OFFSET ' . $offset;

        $rows = $db->query($sql, $where['params'])->getResultArray();

        $formatted = array();
        foreach ($rows as $row) {
            $formatted[] = $this->formatLedgerRow($row);
        }

        return array('rows' => $formatted, 'pagination' => $this->pagination($page, $perPage, $total));
    }

    private function ledgerWhereSql(int $companyId, array $filters): array
    {
        $sql = 'WHERE le.company_id = ? AND le.deleted_at IS NULL AND le.status = ? AND (
                    le.account_name LIKE ? OR le.account_name LIKE ? OR le.account_name LIKE ? OR le.account_name LIKE ?
                    OR ga.account_name LIKE ? OR ga.account_name LIKE ? OR ga.account_name LIKE ? OR ga.account_name LIKE ?
                    OR ga.parent_account LIKE ?
                    OR (ga.account_type = ? AND le.account_name NOT LIKE ? AND le.account_name NOT LIKE ? AND le.account_name NOT LIKE ?)
                )';
        $params = array(
            $companyId,
            'posted',
            '%Payable%', '%payable%', '%Creditors%', '%Sundry Creditors%',
            '%Payable%', '%payable%', '%Creditors%', '%Sundry Creditors%',
            '%Liabilities%',
            'liability', '%GST%', '%TDS%', '%Tax%'
        );

        $branchId = $this->positiveInt($filters['branch_id'] ?? 0);
        if ($branchId > 0) {
            $sql .= ' AND le.branch_id = ?';
            $params[] = $branchId;
        }

        $status = trim((string)($filters['status'] ?? ''));
        if ($status !== '' && strtolower($status) !== 'all') {
            $sql .= ' AND le.status = ?';
            $params[] = $status;
        }

        $this->appendPeriodSql($sql, $params, 'le.ledger_date', $filters);

        $search = trim((string)($filters['search'] ?? ''));
        if ($search !== '') {
            $sql .= ' AND (le.voucher_no LIKE ? OR le.account_name LIKE ? OR le.account_code LIKE ? OR le.particulars LIKE ? OR le.source_module LIKE ? OR le.source_type LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like, $like, $like);
        }

        return array('sql' => $sql, 'params' => $params);
    }

    private function ledgerRowsRaw(int $companyId, array $filters, int $limit = 25): array
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_gl_ledger_entries')) {
            return array();
        }

        $where = $this->ledgerWhereSql($companyId, $filters);
        $sql = 'SELECT le.*, ga.account_type, ga.parent_account
                FROM finance_gl_ledger_entries le
                LEFT JOIN finance_gl_accounts ga ON ga.id = le.account_id
                ' . $where['sql'] . '
                ORDER BY le.ledger_date DESC, le.id DESC
                LIMIT ' . max(1, (int)$limit);

        return $db->query($sql, $where['params'])->getResultArray();
    }

    private function rowsBuilder(int $companyId, string $tab, array $filters, bool $withOrder)
    {
        $cfg = $this->tabConfig()[$tab];
        $db = $this->financeDb();

        $builder = $db->table($cfg['table'] . ' t')
            ->select('t.*')
            ->where('t.company_id', $companyId)
            ->where('t.deleted_at', null);

        // Mirror mode: show Procurement-owned POs only (hide legacy Finance sample/local rows).
        if ($tab === 'po' && is_array($this->hybridCaps) && !empty($this->hybridCaps['po_read_only'])) {
            $builder->groupStart()
                ->where('t.source_module', 'procurement')
                ->orWhere('t.ownership_mode', 'procurement_mirror')
                ->groupEnd();
        }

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

        $this->applyPeriod($builder, 't.' . $cfg['date_column'], $filters);

        $search = trim((string)($filters['search'] ?? ''));
        if ($search !== '') {
            $builder->groupStart();
            foreach ($cfg['search_columns'] as $idx => $column) {
                if ($idx === 0) {
                    $builder->like('t.' . $column, $search);
                } else {
                    $builder->orLike('t.' . $column, $search);
                }
            }
            $builder->groupEnd();
        }

        if ($withOrder) {
            $builder->orderBy('t.' . $cfg['date_column'], 'DESC');
            $builder->orderBy('t.id', 'DESC');
        }

        return $builder;
    }

    private function getSingleRow(int $companyId, string $tab, int $id): array
    {
        if ($id <= 0 || $tab === 'ledger') {
            return array();
        }

        $cfg = $this->tabConfig()[$tab];
        $db = $this->financeDb();

        if (!$db->tableExists($cfg['table'])) {
            return array();
        }

        $row = $db->table($cfg['table'])
            ->where('id', $id)
            ->where('company_id', $companyId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        return is_array($row) ? $this->formatRow($tab, $row) : array();
    }

    private function formatLedgerRow(array $row): array
    {
        $debit = (float)($row['debit'] ?? 0);
        $credit = (float)($row['credit'] ?? 0);
        $net = $credit - $debit;
        $row['net_payable'] = $net;
        $row['source_label'] = $this->sourceLabel($row);

        $cells = array(
            'Date' => $this->dateOut($row['ledger_date'] ?? ''),
            'Voucher No' => (string)($row['voucher_no'] ?? ''),
            'Account Code' => (string)($row['account_code'] ?? ''),
            'Payable Account' => (string)($row['account_name'] ?? ''),
            'Particulars' => (string)($row['particulars'] ?? ''),
            'Debit' => $this->money($debit),
            'Credit' => $this->money($credit),
            'Net Payable' => $this->money($net),
            'Source' => (string)$row['source_label'],
            'Status' => (string)($row['status'] ?? 'posted'),
        );

        return array(
            'id' => (int)($row['id'] ?? 0),
            'tab' => 'ledger',
            'cells' => $cells,
            'status' => (string)($row['status'] ?? 'posted'),
            'priority' => '',
            'date' => (string)($row['ledger_date'] ?? ''),
            'branch_id' => (int)($row['branch_id'] ?? 0),
            'raw' => $row,
            'read_only' => 1,
        );
    }

    private function formatRow(string $tab, array $row): array
    {
        $cfg = $this->tabConfig()[$tab];
        $cells = array();

        foreach ($cfg['columns'] as $label => $column) {
            $value = $row[$column] ?? '';
            if (in_array($column, $cfg['money_columns'], true)) {
                $value = $this->money($value);
            } elseif (in_array($column, $cfg['date_columns'], true)) {
                $value = $this->dateOut($value);
            }
            $cells[$label] = (string)$value;
        }

        return array(
            'id' => (int)($row['id'] ?? 0),
            'tab' => $tab,
            'cells' => $cells,
            'status' => (string)($row[$cfg['status_column']] ?? ''),
            'priority' => !empty($cfg['priority_column']) ? (string)($row[$cfg['priority_column']] ?? '') : '',
            'date' => (string)($row[$cfg['date_column']] ?? ''),
            'branch_id' => (int)($row['branch_id'] ?? 0),
            'raw' => $row,
        );
    }

    private function getKpis(int $companyId, array $filters): array
    {
        $tab = $this->safeTab((string)($filters['tab'] ?? 'ledger'));

        if ($tab !== 'ledger') {
            return $this->registerKpis($companyId, $tab, $filters);
        }

        $gl = $this->ledgerSummary($companyId, $filters);
        $reg = $this->sumPayables($companyId, array('open_only' => true));
        $payments = $this->paymentsMtd($companyId);

        return array(
            array('key' => 'gl_payable_balance', 'label' => 'GL Payable Balance', 'value' => $this->money($gl['balance']), 'raw_value' => $gl['balance'], 'note' => 'Credit minus debit from posted AP ledger', 'icon' => 'scale', 'color' => $gl['balance'] >= 0 ? 'blue' : 'red'),
            array('key' => 'gl_payable_credits', 'label' => 'Payable Credits', 'value' => $this->money($gl['credit']), 'raw_value' => $gl['credit'], 'note' => $gl['credit_count'] . ' payable credit line(s)', 'icon' => 'arrow-up-circle', 'color' => 'orange'),
            array('key' => 'gl_payable_debits', 'label' => 'Payment Debits', 'value' => $this->money($gl['debit']), 'raw_value' => $gl['debit'], 'note' => $gl['debit_count'] . ' payment/reduction line(s)', 'icon' => 'arrow-down-circle', 'color' => 'green'),
            array('key' => 'gl_payable_accounts', 'label' => 'AP Accounts', 'value' => (string)$gl['accounts'], 'raw_value' => $gl['accounts'], 'note' => 'Payable accounts detected', 'icon' => 'landmark', 'color' => 'blue'),
            array('key' => 'ap_register_open', 'label' => 'Register Open', 'value' => $this->money($reg['amount']), 'raw_value' => $reg['amount'], 'note' => $reg['count'] . ' register item(s)', 'icon' => 'receipt-text', 'color' => 'orange'),
            array('key' => 'payments_mtd', 'label' => 'Payments MTD', 'value' => $this->money($payments['amount']), 'raw_value' => $payments['amount'], 'note' => $payments['count'] . ' payment record(s)', 'icon' => 'wallet-cards', 'color' => 'green'),
        );
    }

    private function registerKpis(int $companyId, string $tab, array $filters): array
    {
        $cfg = $this->tabConfig()[$tab];
        $db = $this->financeDb();

        if (empty($cfg['table']) || !$db->tableExists($cfg['table'])) {
            return array(
                array('key' => 'records', 'label' => $cfg['title'] ?? 'Records', 'value' => '0', 'note' => 'Table missing or empty', 'icon' => 'database', 'color' => 'orange')
            );
        }

        $amountColumn = (string)($cfg['amount_column'] ?? '');
        $dateColumn = (string)($cfg['date_column'] ?? '');
        $statusColumn = (string)($cfg['status_column'] ?? '');
        $priorityColumn = (string)($cfg['priority_column'] ?? '');

        $base = $db->table($cfg['table'])
            ->where('company_id', $companyId)
            ->where('deleted_at', null);

        $count = (int)(clone $base)->countAllResults();

        $amount = 0.0;
        if ($amountColumn !== '') {
            $row = (clone $base)->select('SUM(' . $amountColumn . ') AS amount_value', false)->get()->getRowArray();
            $amount = (float)($row['amount_value'] ?? 0);
        }

        $monthAmount = 0.0;
        if ($amountColumn !== '' && $dateColumn !== '') {
            $row = (clone $base)
                ->select('SUM(' . $amountColumn . ') AS amount_value', false)
                ->where($dateColumn . ' >=', date('Y-m-01'))
                ->where($dateColumn . ' <=', date('Y-m-t'))
                ->get()
                ->getRowArray();
            $monthAmount = (float)($row['amount_value'] ?? 0);
        }

        $openCount = 0;
        if ($statusColumn !== '') {
            $openCount = (int)(clone $base)
                ->groupStart()
                ->where($statusColumn, 'Open')
                ->orWhere($statusColumn, 'Draft')
                ->orWhere($statusColumn, 'Pending Approval')
                ->orWhere($statusColumn, 'Overdue')
                ->orWhere($statusColumn, 'Partially Paid')
                ->groupEnd()
                ->countAllResults();
        }

        $critical = 0;
        if ($priorityColumn !== '') {
            $critical = (int)(clone $base)->where($priorityColumn, 'Critical')->countAllResults();
        }

        return array(
            array('key' => 'records', 'label' => $cfg['title'], 'value' => (string)$count, 'raw_value' => $count, 'note' => 'Records in this tab', 'icon' => 'database', 'color' => 'blue'),
            array('key' => 'amount', 'label' => 'Tab Amount', 'value' => $this->money($amount), 'raw_value' => $amount, 'note' => $amountColumn !== '' ? $amountColumn : 'No amount column', 'icon' => 'indian-rupee', 'color' => 'green'),
            array('key' => 'month_amount', 'label' => 'This Month', 'value' => $this->money($monthAmount), 'raw_value' => $monthAmount, 'note' => $dateColumn !== '' ? 'Filtered by ' . $dateColumn : 'No date column', 'icon' => 'calendar-days', 'color' => 'orange'),
            array('key' => 'open_items', 'label' => 'Open / Pending', 'value' => (string)$openCount, 'raw_value' => $openCount, 'note' => 'Needs review or closure', 'icon' => 'clock-3', 'color' => 'orange'),
            array('key' => 'critical', 'label' => 'Critical', 'value' => (string)$critical, 'raw_value' => $critical, 'note' => 'Priority = Critical', 'icon' => 'flame', 'color' => 'red'),
            array('key' => 'active_tab', 'label' => 'Active Tab', 'value' => $cfg['title'], 'raw_value' => 0, 'note' => 'KPIs change with selected tab', 'icon' => 'layout-grid', 'color' => 'blue'),
        );
    }

    private function getAnalytics(int $companyId, array $filters): array
    {
        $gl = $this->ledgerSummary($companyId, $filters);
        $open = $this->sumPayables($companyId, array('open_only' => true));
        $payments = $this->paymentsMtd($companyId);

        return array(
            'payable_health' => array(
                array('label' => 'Posted payable balance', 'value' => $this->money($gl['balance'])),
                array('label' => 'Payable credits', 'value' => $this->money($gl['credit'])),
                array('label' => 'Payment debits', 'value' => $this->money($gl['debit'])),
                array('label' => 'AP register open', 'value' => $this->money($open['amount'])),
            ),
            'aging' => $this->agingBuckets($companyId),
            'payment_flow' => array(
                array('label' => 'GL payable', 'value' => $this->money($gl['balance']), 'percent' => 100),
                array('label' => 'Register open', 'value' => $this->money($open['amount']), 'percent' => $gl['balance'] > 0 ? min(100, round(($open['amount'] / $gl['balance']) * 100, 2)) : 0),
                array('label' => 'Payments MTD', 'value' => $this->money($payments['amount']), 'percent' => $open['amount'] > 0 ? min(100, round(($payments['amount'] / $open['amount']) * 100, 2)) : 0),
            ),
            'top_vendors' => $this->topLedgerAccounts($companyId, $filters),
        );
    }

    private function getKpiDetail(int $companyId, array $filters): array
    {
        $key = trim((string)($filters['detail_key'] ?? ''));
        if ($key === '') {
            return array('key' => '', 'title' => '', 'columns' => array(), 'rows' => array());
        }

        if (strpos($key, 'gl_payable_') === 0) {
            return $this->ledgerDetail($companyId, $filters, $key);
        }

        if ($key === 'ap_register_open') {
            return $this->payableDetail($companyId, 'AP Register Open Items');
        }

        if ($key === 'payments_mtd') {
            return $this->paymentDetail($companyId);
        }

        return $this->ledgerDetail($companyId, $filters, 'gl_payable_balance');
    }

    private function ledgerDetail(int $companyId, array $filters, string $key): array
    {
        $rows = array();

        foreach ($this->ledgerRowsRaw($companyId, $filters, 25) as $row) {
            if ($key === 'gl_payable_debits' && (float)($row['debit'] ?? 0) <= 0) {
                continue;
            }
            if ($key === 'gl_payable_credits' && (float)($row['credit'] ?? 0) <= 0) {
                continue;
            }

            $rows[] = array(
                'Date' => $this->dateOut($row['ledger_date'] ?? ''),
                'Voucher No' => (string)($row['voucher_no'] ?? ''),
                'Account Code' => (string)($row['account_code'] ?? ''),
                'Payable Account' => (string)($row['account_name'] ?? ''),
                'Particulars' => (string)($row['particulars'] ?? ''),
                'Debit' => $this->money($row['debit'] ?? 0),
                'Credit' => $this->money($row['credit'] ?? 0),
                'Net Payable' => $this->money(((float)($row['credit'] ?? 0)) - ((float)($row['debit'] ?? 0))),
                'Source' => $this->sourceLabel($row),
            );
        }

        return array(
            'key' => $key,
            'title' => 'Posted Payable Ledger Detail',
            'columns' => array('Date', 'Voucher No', 'Account Code', 'Payable Account', 'Particulars', 'Debit', 'Credit', 'Net Payable', 'Source'),
            'rows' => $rows
        );
    }

    private function payableDetail(int $companyId, string $title): array
    {
        $db = $this->financeDb();

        if (!$db->tableExists('finance_ap_payables')) {
            return array('key' => 'ap_register_open', 'title' => $title, 'columns' => array(), 'rows' => array());
        }

        $rows = array();
        $data = $db->table('finance_ap_payables')
            ->select('invoice_number, vendor_name, due_date, currency, total_amount, paid_amount, balance_due, priority, payable_status')
            ->where('company_id', $companyId)
            ->where('deleted_at', null)
            ->where('balance_due >', 0)
            ->orderBy('due_date', 'ASC')
            ->limit(25)
            ->get()
            ->getResultArray();

        foreach ($data as $row) {
            $rows[] = array(
                'Invoice No' => (string)($row['invoice_number'] ?? ''),
                'Vendor' => (string)($row['vendor_name'] ?? ''),
                'Due Date' => $this->dateOut($row['due_date'] ?? ''),
                'Currency' => (string)($row['currency'] ?? 'INR'),
                'Total Amount' => $this->money($row['total_amount'] ?? 0),
                'Amount Paid' => $this->money($row['paid_amount'] ?? 0),
                'Balance Due' => $this->money($row['balance_due'] ?? 0),
                'Priority' => (string)($row['priority'] ?? ''),
                'Status' => (string)($row['payable_status'] ?? ''),
            );
        }

        return array(
            'key' => 'ap_register_open',
            'title' => $title,
            'columns' => array('Invoice No', 'Vendor', 'Due Date', 'Currency', 'Total Amount', 'Amount Paid', 'Balance Due', 'Priority', 'Status'),
            'rows' => $rows
        );
    }

    private function paymentDetail(int $companyId): array
    {
        $db = $this->financeDb();

        if (!$db->tableExists('finance_ap_vendor_payments')) {
            return array('key' => 'payments_mtd', 'title' => 'Payments MTD Detail', 'columns' => array(), 'rows' => array());
        }

        $rows = array();
        $data = $db->table('finance_ap_vendor_payments')
            ->select('payment_number, payment_date, vendor_name, payment_method, amount, reference_number, payment_status')
            ->where('company_id', $companyId)
            ->where('deleted_at', null)
            ->where('payment_date >=', date('Y-m-01'))
            ->where('payment_date <=', date('Y-m-t'))
            ->orderBy('payment_date', 'DESC')
            ->limit(25)
            ->get()
            ->getResultArray();

        foreach ($data as $row) {
            $rows[] = array(
                'Payment No' => (string)($row['payment_number'] ?? ''),
                'Payment Date' => $this->dateOut($row['payment_date'] ?? ''),
                'Vendor' => (string)($row['vendor_name'] ?? ''),
                'Method' => (string)($row['payment_method'] ?? ''),
                'Amount' => $this->money($row['amount'] ?? 0),
                'Reference No' => (string)($row['reference_number'] ?? ''),
                'Status' => (string)($row['payment_status'] ?? ''),
            );
        }

        return array(
            'key' => 'payments_mtd',
            'title' => 'Payments MTD Detail',
            'columns' => array('Payment No', 'Payment Date', 'Vendor', 'Method', 'Amount', 'Reference No', 'Status'),
            'rows' => $rows
        );
    }

    private function ledgerSummary(int $companyId, array $filters): array
    {
        $db = $this->financeDb();

        if (!$db->tableExists('finance_gl_ledger_entries')) {
            return array('debit' => 0.0, 'credit' => 0.0, 'balance' => 0.0, 'debit_count' => 0, 'credit_count' => 0, 'accounts' => 0, 'lines' => 0);
        }

        $where = $this->ledgerWhereSql($companyId, $filters);

        $row = $db->query(
            'SELECT
                SUM(le.debit) AS total_debit,
                SUM(le.credit) AS total_credit,
                SUM(CASE WHEN le.debit > 0 THEN 1 ELSE 0 END) AS debit_count,
                SUM(CASE WHEN le.credit > 0 THEN 1 ELSE 0 END) AS credit_count,
                COUNT(DISTINCT COALESCE(le.account_id, le.account_name)) AS account_count,
                COUNT(*) AS line_count
             FROM finance_gl_ledger_entries le
             LEFT JOIN finance_gl_accounts ga ON ga.id = le.account_id ' . $where['sql'],
            $where['params']
        )->getRowArray();

        $debit = (float)($row['total_debit'] ?? 0);
        $credit = (float)($row['total_credit'] ?? 0);

        return array(
            'debit' => $debit,
            'credit' => $credit,
            'balance' => $credit - $debit,
            'debit_count' => (int)($row['debit_count'] ?? 0),
            'credit_count' => (int)($row['credit_count'] ?? 0),
            'accounts' => (int)($row['account_count'] ?? 0),
            'lines' => (int)($row['line_count'] ?? 0),
        );
    }

    private function topLedgerAccounts(int $companyId, array $filters): array
    {
        $db = $this->financeDb();

        if (!$db->tableExists('finance_gl_ledger_entries')) {
            return array();
        }

        $where = $this->ledgerWhereSql($companyId, $filters);
        $rows = $db->query(
            'SELECT le.account_name, SUM(le.credit - le.debit) AS balance
             FROM finance_gl_ledger_entries le
             LEFT JOIN finance_gl_accounts ga ON ga.id = le.account_id
             ' . $where['sql'] . '
             GROUP BY le.account_name
             ORDER BY balance DESC
             LIMIT 5',
            $where['params']
        )->getResultArray();

        $max = 0.0;
        foreach ($rows as $row) {
            $max = max($max, abs((float)($row['balance'] ?? 0)));
        }

        $out = array();
        foreach ($rows as $row) {
            $amount = (float)($row['balance'] ?? 0);
            $out[] = array(
                'name' => (string)($row['account_name'] ?? ''),
                'label' => (string)($row['account_name'] ?? ''),
                'amount' => $amount,
                'value' => $this->money($amount),
                'percent' => $max > 0 ? round((abs($amount) / $max) * 100, 2) : 0,
            );
        }

        return $out;
    }

    private function sumPayables(int $companyId, array $mode): array
    {
        $db = $this->financeDb();

        if (!$db->tableExists('finance_ap_payables')) {
            return array('amount' => 0.0, 'count' => 0);
        }

        $builder = $db->table('finance_ap_payables')
            ->select('SUM(balance_due) AS amount, COUNT(*) AS row_count')
            ->where('company_id', $companyId)
            ->where('deleted_at', null);

        if (!empty($mode['open_only'])) {
            $builder->where('balance_due >', 0);
        }

        if (!empty($mode['overdue'])) {
            $builder->where('due_date <', date('Y-m-d'));
            $builder->where('balance_due >', 0);
        }

        if (!empty($mode['due_week'])) {
            $builder->where('due_date >=', date('Y-m-d'));
            $builder->where('due_date <=', date('Y-m-d', strtotime('+7 days')));
            $builder->where('balance_due >', 0);
        }

        $row = $builder->get()->getRowArray();

        return array('amount' => (float)($row['amount'] ?? 0), 'count' => (int)($row['row_count'] ?? 0));
    }

    private function paymentsMtd(int $companyId): array
    {
        $db = $this->financeDb();

        if (!$db->tableExists('finance_ap_vendor_payments')) {
            return array('amount' => 0.0, 'count' => 0);
        }

        $row = $db->table('finance_ap_vendor_payments')
            ->select('SUM(amount) AS amount, COUNT(*) AS row_count')
            ->where('company_id', $companyId)
            ->where('deleted_at', null)
            ->where('payment_date >=', date('Y-m-01'))
            ->where('payment_date <=', date('Y-m-t'))
            ->get()
            ->getRowArray();

        return array('amount' => (float)($row['amount'] ?? 0), 'count' => (int)($row['row_count'] ?? 0));
    }

    private function agingBuckets(int $companyId): array
    {
        $buckets = array(
            'Current' => 0.0,
            '1-30' => 0.0,
            '31-60' => 0.0,
            '61-90' => 0.0,
            '90+' => 0.0,
        );

        $db = $this->financeDb();
        if (!$db->tableExists('finance_ap_payables')) {
            return $this->bucketOutput($buckets);
        }

        $rows = $db->table('finance_ap_payables')
            ->select('due_date, balance_due')
            ->where('company_id', $companyId)
            ->where('deleted_at', null)
            ->where('balance_due >', 0)
            ->get()
            ->getResultArray();

        $today = strtotime(date('Y-m-d'));
        foreach ($rows as $row) {
            $due = strtotime((string)($row['due_date'] ?? ''));
            $amount = (float)($row['balance_due'] ?? 0);

            if ($due === false || $due >= $today) {
                $buckets['Current'] += $amount;
                continue;
            }

            $days = (int)floor(($today - $due) / 86400);
            if ($days <= 30) {
                $buckets['1-30'] += $amount;
            } elseif ($days <= 60) {
                $buckets['31-60'] += $amount;
            } elseif ($days <= 90) {
                $buckets['61-90'] += $amount;
            } else {
                $buckets['90+'] += $amount;
            }
        }

        return $this->bucketOutput($buckets);
    }

    private function bucketOutput(array $buckets): array
    {
        $max = 0.0;
        foreach ($buckets as $amount) {
            $max = max($max, (float)$amount);
        }

        $out = array();
        foreach ($buckets as $label => $amount) {
            $out[] = array(
                'label' => $label,
                'amount' => (float)$amount,
                'value' => $this->money($amount),
                'percent' => $max > 0 ? round(((float)$amount / $max) * 100, 2) : 0,
            );
        }

        return $out;
    }

    private function publicTabs(): array
    {
        $tabs = array();

        foreach ($this->tabConfig() as $key => $cfg) {
            $columns = array_keys($cfg['columns']);
            if (empty($cfg['read_only'])) {
                $columns[] = 'Action';
            }

            $tabs[] = array(
                'key' => $key,
                'title' => $cfg['title'],
                'subtitle' => $cfg['subtitle'],
                'columns' => $columns,
                'fields' => $cfg['fields'],
                'status_options' => $cfg['status_options'] ?? array(),
                'read_only' => !empty($cfg['read_only']) ? 1 : 0,
            );
        }

        return $tabs;
    }

    private function tabConfig(): array
    {
        $tabs = array(
            'ledger' => array(
                'title' => 'Payable Ledger',
                'subtitle' => 'Read-only AP movement from posted vouchers and General Ledger entries.',
                'table' => '',
                'reference_column' => 'voucher_no',
                'date_column' => 'ledger_date',
                'status_column' => 'status',
                'priority_column' => '',
                'amount_column' => 'net_payable',
                'search_columns' => array('voucher_no', 'account_name', 'account_code', 'particulars'),
                'columns' => array(
                    'Date' => 'ledger_date',
                    'Voucher No' => 'voucher_no',
                    'Account Code' => 'account_code',
                    'Payable Account' => 'account_name',
                    'Particulars' => 'particulars',
                    'Debit' => 'debit',
                    'Credit' => 'credit',
                    'Net Payable' => 'net_payable',
                    'Source' => 'source_label',
                    'Status' => 'status',
                ),
                'money_columns' => array('debit', 'credit', 'net_payable'),
                'date_columns' => array('ledger_date'),
                'save_columns' => array(),
                'fields' => array(),
                'status_options' => array('posted'),
                'read_only' => true,
            ),
            'payable' => array(
                'title' => 'Payable Register',
                'subtitle' => 'Open supplier liability with ageing, priority and payment status.',
                'table' => 'finance_ap_payables',
                'reference_column' => 'invoice_number',
                'date_column' => 'due_date',
                'status_column' => 'payable_status',
                'priority_column' => 'priority',
                'amount_column' => 'balance_due',
                'search_columns' => array('invoice_number', 'vendor_name', 'currency', 'aging_bucket', 'priority', 'payable_status'),
                'columns' => array(
                    'Invoice No' => 'invoice_number',
                    'Vendor' => 'vendor_name',
                    'Due Date' => 'due_date',
                    'Currency' => 'currency',
                    'Total Amount' => 'total_amount',
                    'Amount Paid' => 'paid_amount',
                    'Balance Due' => 'balance_due',
                    'Due Days' => 'due_days',
                    'Ageing' => 'aging_bucket',
                    'Priority' => 'priority',
                    'Status' => 'payable_status',
                ),
                'money_columns' => array('total_amount', 'paid_amount', 'balance_due'),
                'date_columns' => array('due_date'),
                'save_columns' => array(
                    'branch_id' => 'int', 'invoice_number' => 'text', 'vendor_id' => 'int', 'vendor_name' => 'text', 'due_date' => 'date', 'currency' => 'text',
                    'total_amount' => 'number', 'paid_amount' => 'number', 'balance_due' => 'number', 'due_days' => 'int', 'aging_bucket' => 'text', 'priority' => 'text', 'payable_status' => 'text', 'notes' => 'text'
                ),
                'fields' => array(
                    array('key' => 'branch_id', 'label' => 'Branch', 'type' => 'branch'),
                    array('key' => 'invoice_number', 'label' => 'Invoice No', 'type' => 'text'),
                    array('key' => 'vendor_name', 'label' => 'Vendor', 'type' => 'text'),
                    array('key' => 'due_date', 'label' => 'Due Date', 'type' => 'date'),
                    array('key' => 'currency', 'label' => 'Currency', 'type' => 'select', 'options' => array('INR', 'USD', 'EUR')),
                    array('key' => 'total_amount', 'label' => 'Total Amount', 'type' => 'number'),
                    array('key' => 'paid_amount', 'label' => 'Amount Paid', 'type' => 'number'),
                    array('key' => 'balance_due', 'label' => 'Balance Due', 'type' => 'number'),
                    array('key' => 'due_days', 'label' => 'Due Days', 'type' => 'number'),
                    array('key' => 'priority', 'label' => 'Priority', 'type' => 'select', 'options' => array('Critical', 'High', 'Normal', 'Low')),
                    array('key' => 'payable_status', 'label' => 'Status', 'type' => 'select', 'options' => array('Open', 'Partially Paid', 'Paid', 'Overdue', 'Pending Approval')),
                    array('key' => 'notes', 'label' => 'Notes', 'type' => 'textarea'),
                ),
                'status_options' => array('Open', 'Partially Paid', 'Paid', 'Overdue', 'Pending Approval'),
            ),
            'invoices' => array(
                'title' => 'Purchase Invoices',
                'subtitle' => 'Supplier invoices with PO reference, tax, due date and payable balance.',
                'table' => 'finance_ap_purchase_invoices',
                'reference_column' => 'invoice_number',
                'date_column' => 'invoice_date',
                'status_column' => 'invoice_status',
                'priority_column' => 'priority',
                'amount_column' => 'balance_due',
                'search_columns' => array('invoice_number', 'vendor_name', 'po_reference', 'approval_status', 'invoice_status', 'priority'),
                'columns' => array(
                    'Invoice Number' => 'invoice_number',
                    'Supplier' => 'vendor_name',
                    'Invoice Date' => 'invoice_date',
                    'Due Date' => 'due_date',
                    'PO Reference' => 'po_reference',
                    'Subtotal' => 'subtotal_amount',
                    'Tax' => 'tax_amount',
                    'Total' => 'total_amount',
                    'Paid' => 'paid_amount',
                    'Balance Due' => 'balance_due',
                    'Approval' => 'approval_status',
                    'Status' => 'invoice_status',
                    'Priority' => 'priority',
                ),
                'money_columns' => array('subtotal_amount', 'tax_amount', 'total_amount', 'paid_amount', 'balance_due'),
                'date_columns' => array('invoice_date', 'due_date'),
                'save_columns' => array(
                    'branch_id' => 'int', 'invoice_number' => 'text', 'vendor_id' => 'int', 'vendor_name' => 'text', 'invoice_date' => 'date', 'due_date' => 'date',
                    'payment_terms' => 'text', 'po_reference' => 'text', 'expense_ledger_id' => 'int', 'expense_ledger_name' => 'text',
                    'subtotal_amount' => 'number', 'tax_amount' => 'number', 'tds_percent' => 'number', 'tds_amount' => 'number', 'tds_section' => 'text',
                    'total_amount' => 'number', 'paid_amount' => 'number', 'advance_adjusted' => 'number', 'debit_note_adjusted' => 'number', 'balance_due' => 'number',
                    'approval_status' => 'text', 'invoice_status' => 'text', 'priority' => 'text', 'notes' => 'text',
                    'attachment_name' => 'text', 'attachment_path' => 'text',
                    'source_type' => 'text', 'source_module' => 'text'
                ),
                'fields' => array(
                    array('key' => 'branch_id', 'label' => 'Branch', 'type' => 'branch'),
                    array('key' => 'invoice_number', 'label' => 'Invoice Number', 'type' => 'text', 'placeholder' => 'PINV-0001'),
                    array('key' => 'vendor_id', 'label' => 'Vendor ID', 'type' => 'number'),
                    array('key' => 'vendor_name', 'label' => 'Supplier / Vendor', 'type' => 'text'),
                    array('key' => 'invoice_date', 'label' => 'Invoice Date', 'type' => 'date'),
                    array('key' => 'due_date', 'label' => 'Due Date', 'type' => 'date'),
                    array('key' => 'payment_terms', 'label' => 'Payment Terms', 'type' => 'text', 'placeholder' => 'Net 30'),
                    array('key' => 'po_reference', 'label' => 'PO Reference (optional)', 'type' => 'text'),
                    array('key' => 'expense_ledger_id', 'label' => 'Expense / Purchase Ledger ID', 'type' => 'number'),
                    array('key' => 'expense_ledger_name', 'label' => 'Expense Ledger Name', 'type' => 'text'),
                    array('key' => 'subtotal_amount', 'label' => 'Subtotal', 'type' => 'number'),
                    array('key' => 'tax_amount', 'label' => 'Tax Allocation', 'type' => 'number'),
                    array('key' => 'tds_percent', 'label' => 'TDS %', 'type' => 'number'),
                    array('key' => 'tds_amount', 'label' => 'TDS Deduction', 'type' => 'number'),
                    array('key' => 'tds_section', 'label' => 'TDS Section', 'type' => 'text', 'placeholder' => '194C / 194J'),
                    array('key' => 'total_amount', 'label' => 'Total', 'type' => 'number'),
                    array('key' => 'paid_amount', 'label' => 'Paid', 'type' => 'number'),
                    array('key' => 'advance_adjusted', 'label' => 'Advance Adjusted', 'type' => 'number'),
                    array('key' => 'debit_note_adjusted', 'label' => 'Debit Note Adjusted', 'type' => 'number'),
                    array('key' => 'balance_due', 'label' => 'Balance Due', 'type' => 'number'),
                    array('key' => 'approval_status', 'label' => 'Approval', 'type' => 'select', 'options' => array('Draft', 'Pending Approval', 'Approved', 'Rejected')),
                    array('key' => 'invoice_status', 'label' => 'Status', 'type' => 'select', 'options' => array('Draft', 'Open', 'Partially Paid', 'Paid', 'Overdue', 'Cancelled')),
                    array('key' => 'priority', 'label' => 'Priority', 'type' => 'select', 'options' => array('Critical', 'High', 'Normal', 'Low')),
                    array('key' => 'attachment_name', 'label' => 'Bill Attachment Name', 'type' => 'text'),
                    array('key' => 'attachment_path', 'label' => 'Bill Attachment Path / URL', 'type' => 'text'),
                    array('key' => 'notes', 'label' => 'Notes', 'type' => 'textarea'),
                ),
                'status_options' => array('Draft', 'Open', 'Partially Paid', 'Paid', 'Overdue', 'Cancelled'),
            ),
            'payments' => array(
                'title' => 'Vendor Payments',
                'subtitle' => 'Payment register for vendor settlement through bank, cash, UPI or cheque.',
                'table' => 'finance_ap_vendor_payments',
                'reference_column' => 'payment_number',
                'date_column' => 'payment_date',
                'status_column' => 'payment_status',
                'priority_column' => 'priority',
                'amount_column' => 'amount',
                'search_columns' => array('payment_number', 'vendor_name', 'payment_method', 'bank_account', 'invoice_reference', 'reference_number', 'approval_status', 'payment_status', 'priority'),
                'columns' => array(
                    'Payment No' => 'payment_number',
                    'Payment Date' => 'payment_date',
                    'Vendor' => 'vendor_name',
                    'Payment Method' => 'payment_method',
                    'Bank Account' => 'bank_account',
                    'Invoice' => 'invoice_reference',
                    'Amount' => 'amount',
                    'Reference No' => 'reference_number',
                    'Approval' => 'approval_status',
                    'Status' => 'payment_status',
                    'Priority' => 'priority',
                ),
                'money_columns' => array('amount'),
                'date_columns' => array('payment_date'),
                'save_columns' => array(
                    'branch_id' => 'int', 'payment_number' => 'text', 'payment_date' => 'date', 'vendor_id' => 'int', 'vendor_name' => 'text', 'payment_method' => 'text',
                    'bank_account' => 'text', 'invoice_reference' => 'text', 'amount' => 'number', 'reference_number' => 'text', 'approval_status' => 'text', 'payment_status' => 'text', 'priority' => 'text', 'notes' => 'text'
                ),
                'fields' => array(
                    array('key' => 'branch_id', 'label' => 'Branch', 'type' => 'branch'),
                    array('key' => 'payment_number', 'label' => 'Payment No', 'type' => 'text', 'placeholder' => 'PAY-0001'),
                    array('key' => 'payment_date', 'label' => 'Payment Date', 'type' => 'date'),
                    array('key' => 'vendor_name', 'label' => 'Vendor', 'type' => 'text'),
                    array('key' => 'payment_method', 'label' => 'Payment Method', 'type' => 'select', 'options' => array('Bank Transfer', 'UPI', 'Cheque', 'Cash')),
                    array('key' => 'bank_account', 'label' => 'Bank Account', 'type' => 'text'),
                    array('key' => 'invoice_reference', 'label' => 'Invoice Reference', 'type' => 'text'),
                    array('key' => 'amount', 'label' => 'Amount', 'type' => 'number'),
                    array('key' => 'reference_number', 'label' => 'Reference No', 'type' => 'text'),
                    array('key' => 'approval_status', 'label' => 'Approval', 'type' => 'select', 'options' => array('Draft', 'Pending Approval', 'Approved', 'Rejected')),
                    array('key' => 'payment_status', 'label' => 'Status', 'type' => 'select', 'options' => array('Draft', 'Pending Approval', 'Paid', 'Failed', 'Cancelled')),
                    array('key' => 'priority', 'label' => 'Priority', 'type' => 'select', 'options' => array('Critical', 'High', 'Normal', 'Low')),
                    array('key' => 'notes', 'label' => 'Notes', 'type' => 'textarea'),
                ),
                'status_options' => array('Draft', 'Pending Approval', 'Paid', 'Failed', 'Cancelled'),
            ),
        );

        if ($this->hybridCaps === null || !empty($this->hybridCaps['show_po_tab'])) {
            $poReadOnly = is_array($this->hybridCaps) ? !empty($this->hybridCaps['po_read_only']) : false;
            $tabs['po'] = array(
                'title' => $poReadOnly ? 'Purchase Orders (Mirror)' : 'Purchase Orders',
                'subtitle' => $poReadOnly
                    ? 'Read-only Finance mirror of Procurement-owned purchase orders.'
                    : 'Finance-owned local purchase commitments (Procurement not installed).',
                'table' => 'finance_ap_purchase_orders',
                'reference_column' => 'po_number',
                'date_column' => 'order_date',
                'status_column' => 'po_status',
                'priority_column' => 'priority',
                'amount_column' => 'total_amount',
                'search_columns' => array('po_number', 'vendor_name', 'items_summary', 'linked_invoice_no', 'approval_status', 'po_status', 'priority', 'source_module', 'source_reference_no'),
                'columns' => array(
                    'PO Number' => 'po_number',
                    'Supplier' => 'vendor_name',
                    'Order Date' => 'order_date',
                    'Expected Date' => 'expected_date',
                    'Items' => 'items_summary',
                    'Qty' => 'quantity_total',
                    'Subtotal' => 'subtotal_amount',
                    'Tax' => 'tax_amount',
                    'Total' => 'total_amount',
                    'Linked Invoice' => 'linked_invoice_no',
                    'Source' => 'source_module',
                    'Approval' => 'approval_status',
                    'Status' => 'po_status',
                    'Priority' => 'priority',
                ),
                'money_columns' => array('subtotal_amount', 'tax_amount', 'total_amount'),
                'date_columns' => array('order_date', 'expected_date'),
                'save_columns' => array(
                    'branch_id' => 'int', 'po_number' => 'text', 'vendor_id' => 'int', 'vendor_name' => 'text', 'order_date' => 'date', 'expected_date' => 'date',
                    'items_summary' => 'text', 'quantity_total' => 'number', 'subtotal_amount' => 'number', 'tax_amount' => 'number', 'total_amount' => 'number',
                    'linked_invoice_no' => 'text', 'approval_status' => 'text', 'po_status' => 'text', 'priority' => 'text', 'notes' => 'text',
                    'source_module' => 'text', 'source_record_id' => 'int', 'source_reference_no' => 'text', 'erp_request_no' => 'text',
                    'correlation_id' => 'text', 'ownership_mode' => 'text'
                ),
                'fields' => $poReadOnly ? array() : array(
                    array('key' => 'branch_id', 'label' => 'Branch', 'type' => 'branch'),
                    array('key' => 'po_number', 'label' => 'PO Number', 'type' => 'text', 'placeholder' => 'PO-0001'),
                    array('key' => 'vendor_name', 'label' => 'Supplier', 'type' => 'text', 'placeholder' => 'Apex Raw Materials'),
                    array('key' => 'order_date', 'label' => 'Order Date', 'type' => 'date'),
                    array('key' => 'expected_date', 'label' => 'Expected Date', 'type' => 'date'),
                    array('key' => 'items_summary', 'label' => 'Items', 'type' => 'text', 'placeholder' => 'Heating coil, thermostat'),
                    array('key' => 'quantity_total', 'label' => 'Quantity', 'type' => 'number'),
                    array('key' => 'subtotal_amount', 'label' => 'Subtotal', 'type' => 'number'),
                    array('key' => 'tax_amount', 'label' => 'Tax', 'type' => 'number'),
                    array('key' => 'total_amount', 'label' => 'Total Amount', 'type' => 'number'),
                    array('key' => 'linked_invoice_no', 'label' => 'Linked Invoice', 'type' => 'text'),
                    array('key' => 'approval_status', 'label' => 'Approval', 'type' => 'select', 'options' => array('Draft', 'Pending Approval', 'Approved', 'Rejected')),
                    array('key' => 'po_status', 'label' => 'Status', 'type' => 'select', 'options' => array('Draft', 'Open', 'Approved', 'Closed', 'Cancelled')),
                    array('key' => 'priority', 'label' => 'Priority', 'type' => 'select', 'options' => array('Critical', 'High', 'Normal', 'Low')),
                    array('key' => 'notes', 'label' => 'Notes', 'type' => 'textarea'),
                ),
                'status_options' => array('Draft', 'Open', 'Approved', 'Closed', 'Cancelled'),
                'read_only' => $poReadOnly,
            );
        }

        return $tabs;
    }

    private function normalizeCalculatedColumns(string $tab, array $data): array
    {
        if ($tab === 'po') {
            $subtotal = (float)($data['subtotal_amount'] ?? 0);
            $tax = (float)($data['tax_amount'] ?? 0);
            if (empty($data['total_amount']) && ($subtotal > 0 || $tax > 0)) {
                $data['total_amount'] = $subtotal + $tax;
            }
            if (empty($data['po_status'])) {
                $data['po_status'] = 'Draft';
            }
            if (empty($data['source_module'])) {
                $data['source_module'] = 'finance';
            }
            if (empty($data['ownership_mode'])) {
                $data['ownership_mode'] = 'finance_local';
            }
        }

        if ($tab === 'invoices') {
            $subtotal = (float)($data['subtotal_amount'] ?? 0);
            $tax = (float)($data['tax_amount'] ?? 0);
            $tdsPercent = (float)($data['tds_percent'] ?? 0);
            $tds = (float)($data['tds_amount'] ?? 0);
            if ($tds <= 0 && $tdsPercent > 0 && $subtotal > 0) {
                $tds = round(($subtotal * $tdsPercent) / 100, 2);
                $data['tds_amount'] = $tds;
            }
            // Keep total aligned with subtotal + tax − TDS (statutory tax may set tax after payload total).
            if ($subtotal > 0 || $tax > 0 || $tds > 0) {
                $data['total_amount'] = max(0, $subtotal + $tax - $tds);
            }
            $total = (float)($data['total_amount'] ?? 0);
            $paid = (float)($data['paid_amount'] ?? 0);
            $advance = (float)($data['advance_adjusted'] ?? 0);
            $dn = (float)($data['debit_note_adjusted'] ?? 0);
            $cn = (float)($data['credit_note_adjusted'] ?? 0);
            $data['balance_due'] = max(0, $total - $paid - $advance - $dn - $cn);
            if (empty($data['invoice_status'])) {
                $balance = (float)($data['balance_due'] ?? 0);
                $data['invoice_status'] = $balance <= 0 ? 'Paid' : (($paid + $advance + $dn) > 0 ? 'Partially Paid' : 'Open');
            }
        }

        if ($tab === 'payments' && empty($data['payment_status'])) {
            $data['payment_status'] = 'Pending';
        }

        if ($tab === 'payable') {
            $total = (float)($data['total_amount'] ?? 0);
            $paid = (float)($data['paid_amount'] ?? 0);
            if (!array_key_exists('balance_due', $data) || $data['balance_due'] === null || $data['balance_due'] === '') {
                $data['balance_due'] = max(0, $total - $paid);
            }
            if (!empty($data['due_date'])) {
                $due = strtotime((string)$data['due_date']);
                if ($due !== false) {
                    $data['due_days'] = (int)floor(($due - strtotime(date('Y-m-d'))) / 86400);
                }
            }
            $data['aging_bucket'] = $this->agingLabel((int)($data['due_days'] ?? 0));
            if (empty($data['currency'])) {
                $data['currency'] = 'INR';
            }
            if (empty($data['payable_status'])) {
                $balance = (float)($data['balance_due'] ?? 0);
                $data['payable_status'] = $balance <= 0 ? 'Paid' : (((int)($data['due_days'] ?? 0) < 0) ? 'Overdue' : ($paid > 0 ? 'Partially Paid' : 'Open'));
            }
        }

        return $data;
    }

    private function recordsFromCsv(string $csv): array
    {
        $csv = trim($csv);
        if ($csv === '') {
            return array();
        }

        $lines = preg_split('/\r\n|\r|\n/', $csv);
        if (!is_array($lines) || count($lines) < 2) {
            return array();
        }

        $headers = str_getcsv((string)array_shift($lines));
        $normalized = array();
        foreach ($headers as $header) {
            $normalized[] = $this->normalizeKey((string)$header);
        }

        $rows = array();
        foreach ($lines as $line) {
            if (trim((string)$line) === '') {
                continue;
            }
            $values = str_getcsv((string)$line);
            $row = array();
            foreach ($normalized as $idx => $key) {
                $row[$key] = $values[$idx] ?? '';
            }
            $rows[] = $row;
        }

        return $rows;
    }

    private function normalizeKey(string $value): string
    {
        $value = strtolower(trim($value));
        $value = str_replace(array(' ', '-', '/', '.', '#'), '_', $value);
        $value = preg_replace('/[^a-z0-9_]/', '', $value);
        return (string)$value;
    }

    private function nextReference(int $companyId, string $tab): string
    {
        $cfg = $this->tabConfig()[$tab];
        $db = $this->financeDb();
        $prefix = array('po' => 'PO', 'invoices' => 'PINV', 'payments' => 'PAY', 'payable' => 'AP')[$tab] ?? 'AP';
        $count = 0;

        if (!empty($cfg['table']) && $db->tableExists($cfg['table'])) {
            $count = (int)$db->table($cfg['table'])->where('company_id', $companyId)->countAllResults();
        }

        return $prefix . '-' . str_pad((string)($count + 1), 4, '0', STR_PAD_LEFT);
    }

    private function getCompanies(int $selectedCompanyId): array
    {
        $db = $this->financeDb();

        if (!$db->tableExists('finance_companies')) {
            return array(array('id' => $selectedCompanyId, 'company_name' => 'Current Company', 'company_code' => 'COMP'));
        }

        $rows = $db->table('finance_companies')
            ->select('id, company_code, company_name, status')
            ->where('status', 'active')
            ->orderBy('company_name', 'ASC')
            ->get()
            ->getResultArray();

        return is_array($rows) ? $rows : array();
    }

    private function getBranches(int $companyId): array
    {
        $db = $this->financeDb();

        if (!$db->tableExists('finance_branches')) {
            return array();
        }

        $rows = $db->table('finance_branches')
            ->select('id, branch_code, branch_name, status')
            ->where('company_id', $companyId)
            ->where('status', 'active')
            ->orderBy('branch_name', 'ASC')
            ->get()
            ->getResultArray();

        return is_array($rows) ? $rows : array();
    }

    private function normalizeFilters(array $filters): array
    {
        return array(
            'tab' => $this->safeTab((string)($filters['tab'] ?? 'ledger')),
            'search' => trim((string)($filters['search'] ?? '')),
            'branch_id' => $this->positiveInt($filters['branch_id'] ?? 0),
            'period' => trim((string)($filters['period'] ?? 'all')) ?: 'all',
            'status' => trim((string)($filters['status'] ?? 'all')) ?: 'all',
            'priority' => trim((string)($filters['priority'] ?? 'all')) ?: 'all',
            'from_date' => $this->safeDate((string)($filters['from_date'] ?? '')),
            'to_date' => $this->safeDate((string)($filters['to_date'] ?? '')),
            'detail_key' => trim((string)($filters['detail_key'] ?? '')),
        );
    }

    private function diagnostics(int $companyId): array
    {
        $db = $this->financeDb();
        $out = array();

        foreach ($this->tabConfig() as $key => $cfg) {
            if (!empty($cfg['read_only'])) {
                $summary = $this->ledgerSummary($companyId, array());
                $out[$key] = array('table' => 'finance_gl_ledger_entries', 'exists' => $db->tableExists('finance_gl_ledger_entries') ? 1 : 0, 'company_count' => (int)$summary['lines']);
                continue;
            }

            $exists = $db->tableExists($cfg['table']);
            $count = 0;
            if ($exists) {
                $count = (int)$db->table($cfg['table'])
                    ->where('company_id', $companyId)
                    ->where('deleted_at', null)
                    ->countAllResults();
            }
            $out[$key] = array('table' => $cfg['table'], 'exists' => $exists ? 1 : 0, 'company_count' => $count);
        }

        return $out;
    }

    private function logActivity(int $companyId, int $userId, string $action, int $referenceId, string $tab): void
    {
        try {
            $db = $this->financeDb();
            if (!$db->tableExists('finance_activity_logs')) {
                return;
            }

            $db->table('finance_activity_logs')->insert(array(
                'company_id' => $companyId,
                'user_id' => $userId > 0 ? $userId : null,
                'module_key' => 'accounts-payable',
                'action_key' => $action,
                'reference_id' => $referenceId > 0 ? $referenceId : null,
                'message' => 'Accounts Payable ' . $tab . ' ' . $action,
                'ip_address' => isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : null,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) {
            log_message('error', 'Finance AP activity log failed: ' . $e->getMessage());
        }
    }

    private function applyPeriod($builder, string $dateColumn, array $filters): void
    {
        $period = strtolower(trim((string)($filters['period'] ?? 'all')));
        if ($period === '' || $period === 'all') {
            return;
        }

        $start = '';
        $end = '';
        $today = date('Y-m-d');

        if ($period === 'today') {
            $start = $today;
            $end = $today;
        } elseif ($period === 'week') {
            $start = date('Y-m-d', strtotime('monday this week'));
            $end = date('Y-m-d', strtotime('sunday this week'));
        } elseif ($period === 'month') {
            $start = date('Y-m-01');
            $end = date('Y-m-t');
        } elseif ($period === 'year') {
            $start = date('Y-01-01');
            $end = date('Y-12-31');
        } elseif ($period === 'custom') {
            $start = $this->safeDate((string)($filters['from_date'] ?? ''));
            $end = $this->safeDate((string)($filters['to_date'] ?? ''));
        }

        if ($start !== '') {
            $builder->where($dateColumn . ' >=', $start);
        }
        if ($end !== '') {
            $builder->where($dateColumn . ' <=', $end);
        }
    }

    private function appendPeriodSql(string &$sql, array &$params, string $dateColumn, array $filters): void
    {
        $period = strtolower(trim((string)($filters['period'] ?? 'all')));
        if ($period === '' || $period === 'all') {
            return;
        }

        $start = '';
        $end = '';
        $today = date('Y-m-d');

        if ($period === 'today') {
            $start = $today;
            $end = $today;
        } elseif ($period === 'week') {
            $start = date('Y-m-d', strtotime('monday this week'));
            $end = date('Y-m-d', strtotime('sunday this week'));
        } elseif ($period === 'month') {
            $start = date('Y-m-01');
            $end = date('Y-m-t');
        } elseif ($period === 'year') {
            $start = date('Y-01-01');
            $end = date('Y-12-31');
        } elseif ($period === 'custom') {
            $start = $this->safeDate((string)($filters['from_date'] ?? ''));
            $end = $this->safeDate((string)($filters['to_date'] ?? ''));
        }

        if ($start !== '') {
            $sql .= ' AND ' . $dateColumn . ' >= ?';
            $params[] = $start;
        }
        if ($end !== '') {
            $sql .= ' AND ' . $dateColumn . ' <= ?';
            $params[] = $end;
        }
    }

    private function pagination(int $page, int $perPage, int $total): array
    {
        return array(
            'page' => max(1, (int)$page),
            'per_page' => max(1, (int)$perPage),
            'total' => max(0, (int)$total),
            'total_pages' => max(1, (int)ceil(max(0, (int)$total) / max(1, (int)$perPage))),
        );
    }

    private function sourceLabel(array $row): string
    {
        $module = trim((string)($row['source_module'] ?? ''));
        $type = trim((string)($row['source_type'] ?? ''));

        if ($module !== '' || $type !== '') {
            return trim($module . ' / ' . $type, ' /');
        }

        return 'Voucher';
    }

    private function safeTab(string $tab): string
    {
        $tab = strtolower(trim($tab));
        return array_key_exists($tab, $this->tabConfig()) ? $tab : 'ledger';
    }

    /**
     * Sync paid_amount / balance_due on finance_ap_payables from paid bank payments
     * and vendor payment register rows. Bank payments store FIN-REQ in source_ref_no
     * while vendor payments often store BP-* — both paths are covered.
     *
     * @param int $companyId
     * @return array<string,mixed>
     */
    private function reconcilePayablePaidAmounts(int $companyId): array
    {
        $companyId = (int) $companyId;
        $db = $this->financeDb();
        if ($companyId <= 0 || !$db->tableExists('finance_ap_payables')) {
            return array('success' => false, 'updated' => 0, 'message' => 'Payables table missing.');
        }

        $paidByInvoice = array();

        if ($db->tableExists('finance_bank_payment_requests')) {
            $rows = $db->table('finance_bank_payment_requests')
                ->select('source_ref_no, callback_reference, amount, status')
                ->where('company_id', $companyId)
                ->whereIn('status', array('paid', 'completed'))
                ->get()
                ->getResultArray();
            foreach ($rows as $row) {
                $amount = (float) ($row['amount'] ?? 0);
                if ($amount <= 0) {
                    continue;
                }
                $refs = array();
                foreach (array('source_ref_no', 'callback_reference') as $key) {
                    $inv = trim((string) ($row[$key] ?? ''));
                    if ($inv !== '') {
                        $refs[$inv] = true;
                    }
                }
                foreach (array_keys($refs) as $inv) {
                    if (!isset($paidByInvoice[$inv])) {
                        $paidByInvoice[$inv] = 0.0;
                    }
                    $paidByInvoice[$inv] += $amount;
                }
            }
        }

        if ($db->tableExists('finance_ap_vendor_payments')) {
            $rows = $db->table('finance_ap_vendor_payments')
                ->select('invoice_reference, amount, payment_status')
                ->where('company_id', $companyId)
                ->where('deleted_at', null)
                ->whereIn('payment_status', array('Paid', 'paid', 'Completed', 'completed'))
                ->get()
                ->getResultArray();
            foreach ($rows as $row) {
                $inv = trim((string) ($row['invoice_reference'] ?? ''));
                $amount = (float) ($row['amount'] ?? 0);
                if ($inv === '' || $amount <= 0) {
                    continue;
                }
                // Skip BP-* refs here — those are bank payment numbers, not payable invoice numbers.
                if (preg_match('/^BP-/i', $inv)) {
                    continue;
                }
                if (!isset($paidByInvoice[$inv])) {
                    $paidByInvoice[$inv] = 0.0;
                }
                $paidByInvoice[$inv] += $amount;
            }
        }

        if (empty($paidByInvoice)) {
            return array('success' => true, 'updated' => 0, 'message' => 'No paid bank/vendor payments to apply.');
        }

        $updated = 0;
        $now = date('Y-m-d H:i:s');
        foreach ($paidByInvoice as $invoiceNo => $paidRaw) {
            $payable = $db->table('finance_ap_payables')
                ->select('id, total_amount, paid_amount, balance_due, payable_status')
                ->where('company_id', $companyId)
                ->where('invoice_number', $invoiceNo)
                ->where('deleted_at', null)
                ->orderBy('id', 'DESC')
                ->get()
                ->getRowArray();
            if (empty($payable['id'])) {
                continue;
            }

            $total = (float) ($payable['total_amount'] ?? 0);
            $paid = round(min(max(0, (float) $paidRaw), $total > 0 ? $total : (float) $paidRaw), 2);
            $balance = round(max(0, $total - $paid), 2);
            $status = $balance <= 0.009 ? 'Paid' : ($paid > 0 ? 'Partially Paid' : 'Open');

            $currentPaid = round((float) ($payable['paid_amount'] ?? 0), 2);
            $currentBal = round((float) ($payable['balance_due'] ?? 0), 2);
            if (abs($currentPaid - $paid) < 0.009 && abs($currentBal - $balance) < 0.009
                && strcasecmp((string) ($payable['payable_status'] ?? ''), $status) === 0) {
                continue;
            }

            $db->table('finance_ap_payables')
                ->where('id', (int) $payable['id'])
                ->where('company_id', $companyId)
                ->update(array(
                    'paid_amount' => $paid,
                    'balance_due' => $balance,
                    'payable_status' => $status,
                    'updated_at' => $now,
                ));

            // Keep purchase invoice register aligned when the same invoice number exists.
            if ($db->tableExists('finance_ap_purchase_invoices')) {
                $db->table('finance_ap_purchase_invoices')
                    ->where('company_id', $companyId)
                    ->where('invoice_number', $invoiceNo)
                    ->where('deleted_at', null)
                    ->update(array(
                        'paid_amount' => $paid,
                        'balance_due' => $balance,
                        'invoice_status' => $status === 'Paid' ? 'Paid' : ($paid > 0 ? 'Partially Paid' : 'Open'),
                        'updated_at' => $now,
                    ));
            }

            $updated++;
        }

        return array(
            'success' => true,
            'updated' => $updated,
            'matched_refs' => count($paidByInvoice),
            'message' => $updated > 0 ? ('Updated paid amounts on ' . $updated . ' payable(s).') : 'Payable paid amounts already current.',
        );
    }

    /**
     * @param int $companyId
     * @param array $context
     * @return array<string,mixed>
     */
    private function resolveHybridCaps(int $companyId, array $context = array()): array
    {
        $brandId = (int) ($context['brand_id'] ?? $context['erp_brand_id'] ?? 0);
        $branchId = (int) ($context['branch_id'] ?? 0);
        try {
            return (new FinanceHybridCapabilityService())->resolve($companyId, $brandId, $branchId);
        } catch (\Throwable $e) {
            log_message('error', 'Finance AP hybrid caps failed: ' . $e->getMessage());
            return array(
                'mode_key' => 'finance_only',
                'has_finance' => true,
                'has_procurement' => false,
                'has_inventory' => false,
                'show_po_tab' => true,
                'finance_owns_po' => true,
                'po_read_only' => false,
                'allow_local_po_create' => true,
                'po_mode' => 'finance_local',
                'call_inventory_api' => false,
                'skip_grn_when_no_inventory' => true,
                'accept_manual_grn_reference' => true,
                'use_procurement_prn' => false,
                'use_finance_vendor_return' => true,
            );
        }
    }

    /**
     * @param int $companyId
     * @param array $context
     * @return array<int,array<string,mixed>>
     */
    private function combinationAuditSnapshot(int $companyId, array $context = array()): array
    {
        try {
            $brandId = (int) ($context['brand_id'] ?? $context['erp_brand_id'] ?? 0);
            return (new FinanceHybridCapabilityService())->combinationAudit($companyId, $brandId);
        } catch (\Throwable $e) {
            log_message('error', 'Finance AP combination audit failed: ' . $e->getMessage());
            return array();
        }
    }

    private function castValue($value, string $type)
    {
        if ($type === 'int') {
            $int = (int)$value;
            return $int > 0 ? $int : null;
        }

        if ($type === 'number') {
            return (float)preg_replace('/[^0-9.\-]/', '', (string)$value);
        }

        if ($type === 'date') {
            $date = $this->safeDate((string)$value);
            return $date !== '' ? $date : null;
        }

        return trim((string)$value);
    }

    private function positiveInt($value): int
    {
        $value = (int)$value;
        return $value > 0 ? $value : 0;
    }

    private function safeDate(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }

        $timestamp = strtotime($value);
        if ($timestamp === false) {
            return '';
        }

        return date('Y-m-d', $timestamp);
    }

    private function dateOut($value): string
    {
        $date = $this->safeDate((string)$value);
        if ($date === '') {
            return '-';
        }

        return date('d M Y', strtotime($date));
    }

    private function money($value): string
    {
        return '₹' . number_format((float)$value, 2);
    }

    private function agingLabel(int $dueDays): string
    {
        if ($dueDays >= 0) {
            return 'Current';
        }

        $days = abs($dueDays);
        if ($days <= 30) {
            return '1-30';
        }
        if ($days <= 60) {
            return '31-60';
        }
        if ($days <= 90) {
            return '61-90';
        }

        return '90+';
    }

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
