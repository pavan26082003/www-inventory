<?php

namespace App\Models\finance;

/**
 * FinanceGeneralLedgerModel
 * General Ledger is now voucher-posting driven.
 *
 * Public tabs:
 *  - Ledger Entries: posted rows from finance_gl_ledger_entries
 *  - Chart of Accounts: editable ledger master and account/opening-balance import
 *  - Voucher Status: voucher-to-GL posting audit
 *  - Posting Check: quick GL health checks. Full Trial Balance remains in Reports.
 *
 * PHP 7.4.33 compatible.
 */
class FinanceGeneralLedgerModel extends FinanceBaseModel
{
    private int $defaultPerPage = 10;

    public function getPageData(int $companyId, array $filters): array
    {
        $tab = $this->safeTab((string) ($filters['tab'] ?? 'ledger'));
        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = max(1, min(500, (int) ($filters['per_page'] ?? $this->defaultPerPage)));

        $this->ensureLedgerGroupsTable($companyId);
        $this->seedDefaultLedgerGroups($companyId, 0);
        $this->ensureChartAccountExtraColumns();

        $rowsResult = $this->getRows($companyId, $tab, $filters, $page, $perPage);
        $this->backfillLedgerBranchIds($companyId);
        $diagnostics = $this->getDiagnostics($companyId, $filters);

        return array(
            'tabs' => $this->publicTabs(),
            'active_tab' => $tab,
            'company_id' => $companyId,
            'companies' => $this->getCompanies($companyId),
            'branches' => $this->getBranches($companyId),
            'account_groups' => $this->getAccountGroups($companyId),
            'account_groups_meta' => $this->getAccountGroupsMeta($companyId),
            'filters' => $this->normalizeFilters(array_merge($filters, array('tab' => $tab))),
            'rows' => $rowsResult['rows'],
            'pagination' => $rowsResult['pagination'],
            'kpis' => $this->getKpis($companyId, $filters),
            'analytics' => $this->getAnalytics($companyId, $filters),
            'detail' => $this->getKpiDetail($companyId, $filters),
            'diagnostics' => $diagnostics,
            'data_warning' => $this->makeDataWarning($companyId, $tab, $rowsResult, $diagnostics),
            'generated_at' => date('Y-m-d H:i:s'),
        );
    }

    public function syncMissingLedgerEntries(int $companyId, int $userId): array
    {
        $this->backfillLedgerBranchIds($companyId);
        $vouchersModel = new FinanceVouchersModel();
        return $vouchersModel->syncMissingLedgerEntries($companyId, $userId);
    }

    private function backfillLedgerBranchIds(int $companyId): int
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_gl_ledger_entries') || !$db->tableExists('finance_vouchers')) {
            return 0;
        }

        $rows = $db->table('finance_gl_ledger_entries le')
            ->select('le.id, le.voucher_id, v.branch_id')
            ->join('finance_vouchers v', 'v.id = le.voucher_id AND v.company_id = le.company_id', 'inner')
            ->where('le.company_id', $companyId)
            ->where('le.deleted_at', null)
            ->groupStart()
                ->where('le.branch_id', null)
                ->orWhere('le.branch_id', 0)
            ->groupEnd()
            ->where('v.branch_id IS NOT NULL', null, false)
            ->where('v.branch_id >', 0)
            ->get()
            ->getResultArray();

        $updated = 0;
        foreach ($rows as $row) {
            $branchId = (int) ($row['branch_id'] ?? 0);
            if ($branchId <= 0) {
                continue;
            }
            $db->table('finance_gl_ledger_entries')
                ->where('id', (int) ($row['id'] ?? 0))
                ->where('company_id', $companyId)
                ->update(array('branch_id' => $branchId, 'updated_at' => date('Y-m-d H:i:s')));
            $updated++;
        }

        return $updated;
    }

    public function saveRecord(int $companyId, int $userId, string $tab, array $payload): array
    {
        $tab = $this->safeTab($tab);
        if ($tab === 'groups') {
            return $this->saveLedgerGroup($companyId, $userId, $payload);
        }
        if ($tab === 'parties') {
            return $this->savePartyLedger($companyId, $userId, $payload);
        }

        if (!in_array($tab, array('chart', 'openings'), true)) {
            return array('success' => false, 'message' => 'This tab is generated from posted vouchers and cannot be edited here.', 'row' => array());
        }

        $db = $this->financeDb();
        $table = 'finance_gl_accounts';

        if (!$db->tableExists($table)) {
            return array('success' => false, 'message' => 'Chart of Accounts table is missing: ' . $table, 'row' => array());
        }

        $id = $this->positiveInt($payload['id'] ?? ($payload['_id'] ?? 0));
        $mapped = $this->mapChartToDb($payload, $companyId, $userId);
        if (empty($mapped['success'])) {
            return array('success' => false, 'message' => (string) ($mapped['message'] ?? 'Invalid ledger payload.'), 'row' => array());
        }
        $row = $mapped['row'];

        $validation = $this->validateChartRow($row, $id);
        if (!$validation['success']) {
            return $validation;
        }

        try {
            $db->transBegin();
            $now = date('Y-m-d H:i:s');
            $before = array();

            if ($id > 0) {
                $before = $db->table($table)
                    ->where('id', $id)
                    ->where('company_id', $companyId)
                    ->where('deleted_at', null)
                    ->get(1)
                    ->getRowArray() ?: array();

                $row['updated_by'] = $userId > 0 ? $userId : null;
                $row['updated_at'] = $now;

                $db->table($table)
                    ->where('id', $id)
                    ->where('company_id', $companyId)
                    ->where('deleted_at', null)
                    ->update($row);

                $savedId = $id;
                $action = 'updated';
            } else {
                $row['created_by'] = $userId > 0 ? $userId : null;
                $row['updated_by'] = $userId > 0 ? $userId : null;
                $row['created_at'] = $now;
                $row['updated_at'] = $now;
                $row['deleted_at'] = null;

                $db->table($table)->insert($row);
                $savedId = (int) $db->insertID();
                $action = 'created';
            }

            if ($db->transStatus() === false) {
                $db->transRollback();
                return array('success' => false, 'message' => 'Unable to save account.', 'row' => array());
            }

            $db->transCommit();

            // Opening voucher after ledger commit (avoid nested DB transactions with FinanceVouchersModel).
            $openingLink = $this->ensureOpeningVoucherForLedger($companyId, $userId, $savedId, $row, $before, $action === 'created');
            if (empty($openingLink['success'])) {
                return array(
                    'success' => false,
                    'message' => 'Ledger saved, but opening voucher failed: ' . (string) ($openingLink['message'] ?? 'unknown error') . ' Fix mapping and re-save opening, or create an Opening voucher manually.',
                    'row' => $this->getSingleChartRow($companyId, $savedId),
                    'opening_voucher' => $openingLink,
                );
            }

            $afterRow = $this->getSingleChartRow($companyId, $savedId) ?: array();
            $this->addActivity($companyId, $userId, $action, $savedId, 'Chart of account ' . $action . '.');

            $auditAction = $action === 'created' ? 'ledger_created' : 'ledger_updated';
            $beforeStatus = strtolower(trim((string) ($before['status'] ?? '')));
            $afterStatus = strtolower(trim((string) ($row['status'] ?? ($afterRow['status'] ?? ''))));
            if ($action === 'updated' && in_array($afterStatus, array('inactive', 'blocked'), true) && !in_array($beforeStatus, array('inactive', 'blocked'), true)) {
                $auditAction = 'ledger_deactivated';
            }
            $this->auditLedgerEvent($companyId, $userId, $savedId, $auditAction, $before, $afterRow);

            $message = $tab === 'ledger' ? 'Ledger account created successfully.' : 'Chart account saved successfully.';
            if (!empty($openingLink['voucher_no']) && empty($openingLink['skipped'])) {
                $message .= ' Opening voucher ' . $openingLink['voucher_no'] . ' linked (draft — post from Vouchers when ready).';
            }

            return array(
                'success' => true,
                'message' => $message,
                'row' => $afterRow,
                'opening_voucher' => $openingLink,
            );
        } catch (\Throwable $e) {
            try {
                $db->transRollback();
            } catch (\Throwable $ignored) {
            }
            log_message('error', 'Finance GL account save failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Save failed: ' . $e->getMessage(), 'row' => array());
        }
    }

    public function deleteRecord(int $companyId, int $userId, string $tab, int $id): array
    {
        $tab = $this->safeTab($tab);
        if ($tab === 'groups') {
            return $this->deleteLedgerGroup($companyId, $userId, $id);
        }
        if ($tab === 'parties') {
            return $this->deletePartyLedger($companyId, $userId, $id);
        }

        if (!in_array($tab, array('chart', 'openings'), true)) {
            return array('success' => false, 'message' => 'Only ledger, group and party records can be deleted from this page.');
        }
        if ($id <= 0) {
            return array('success' => false, 'message' => 'Invalid account ID.');
        }

        $db = $this->financeDb();
        if (!$db->tableExists('finance_gl_accounts')) {
            return array('success' => false, 'message' => 'Chart of Accounts table is missing.');
        }

        try {
            $account = $db->table('finance_gl_accounts')
                ->where('id', $id)
                ->where('company_id', $companyId)
                ->where('deleted_at', null)
                ->get()
                ->getRowArray();
            if (!is_array($account) || empty($account)) {
                return array('success' => false, 'message' => 'Ledger not found.');
            }

            $usage = $this->countLedgerUsage($companyId, $id, (string) ($account['account_code'] ?? ''));
            if ($usage > 0) {
                return array(
                    'success' => false,
                    'message' => 'This ledger is used in ' . $usage . ' transaction(s) and cannot be deleted. Set Status to Inactive or Blocked instead.',
                );
            }

            $db->table('finance_gl_accounts')
                ->where('id', $id)
                ->where('company_id', $companyId)
                ->where('deleted_at', null)
                ->update(array(
                    'deleted_at' => date('Y-m-d H:i:s'),
                    'updated_by' => $userId > 0 ? $userId : null,
                    'updated_at' => date('Y-m-d H:i:s'),
                ));

            $this->addActivity($companyId, $userId, 'deleted', $id, 'Chart account deleted.');
            $this->auditLedgerEvent($companyId, $userId, $id, 'ledger_deleted', $account, array('deleted_at' => date('Y-m-d H:i:s')));
            return array('success' => true, 'message' => 'Chart account deleted successfully.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance GL account delete failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Delete failed: ' . $e->getMessage());
        }
    }

    private function countLedgerUsage(int $companyId, int $accountId, string $accountCode): int
    {
        $db = $this->financeDb();
        $total = 0;
        if ($db->tableExists('finance_gl_ledger_entries')) {
            $b = $db->table('finance_gl_ledger_entries')->where('company_id', $companyId);
            $b->groupStart();
            if ($accountId > 0) {
                $b->where('account_id', $accountId);
            }
            if ($accountCode !== '') {
                $b->orWhere('account_code', $accountCode);
            }
            $b->groupEnd();
            $total += (int) $b->countAllResults();
        }
        if ($db->tableExists('finance_voucher_lines') && $db->tableExists('finance_vouchers')) {
            try {
                $b = $db->table('finance_voucher_lines vl')
                    ->join('finance_vouchers v', 'v.id = vl.voucher_id', 'inner')
                    ->where('v.company_id', $companyId);
                $b->groupStart();
                if ($accountId > 0) {
                    $b->where('vl.account_id', $accountId);
                    if ($accountCode !== '') {
                        $b->orWhere('vl.account_code', $accountCode);
                    }
                } elseif ($accountCode !== '') {
                    $b->where('vl.account_code', $accountCode);
                }
                $b->groupEnd();
                $total += (int) $b->countAllResults();
            } catch (\Throwable $e) {
                // ignore voucher-line usage probe failures
            }
        }
        return $total;
    }

    public function duplicateRecord(int $companyId, int $userId, string $tab, int $id): array
    {
        $tab = $this->safeTab($tab);
        if ($tab === 'groups') {
            return $this->duplicateLedgerGroup($companyId, $userId, $id);
        }

        if ($tab !== 'chart') {
            return array('success' => false, 'message' => 'Only Chart of Accounts and Ledger Groups records can be duplicated from this page.', 'row' => array());
        }
        if ($id <= 0) {
            return array('success' => false, 'message' => 'Invalid account ID.', 'row' => array());
        }

        $db = $this->financeDb();
        try {
            $row = $db->table('finance_gl_accounts')
                ->where('id', $id)
                ->where('company_id', $companyId)
                ->where('deleted_at', null)
                ->get()
                ->getRowArray();

            if (!is_array($row) || empty($row)) {
                return array('success' => false, 'message' => 'Account not found.', 'row' => array());
            }

            unset($row['id']);
            $row['account_code'] = substr((string) ($row['account_code'] ?? 'ACC') . '-COPY-' . date('His'), 0, 60);
            $row['account_name'] = substr((string) ($row['account_name'] ?? 'Account') . ' Copy', 0, 180);
            $row['created_by'] = $userId > 0 ? $userId : null;
            $row['updated_by'] = $userId > 0 ? $userId : null;
            $row['created_at'] = date('Y-m-d H:i:s');
            $row['updated_at'] = date('Y-m-d H:i:s');
            $row['deleted_at'] = null;

            $db->table('finance_gl_accounts')->insert($row);
            $newId = (int) $db->insertID();

            $this->addActivity($companyId, $userId, 'duplicated', $newId, 'Chart account duplicated.');
            return array('success' => true, 'message' => 'Chart account duplicated successfully.', 'row' => $this->getSingleChartRow($companyId, $newId));
        } catch (\Throwable $e) {
            log_message('error', 'Finance GL account duplicate failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Duplicate failed: ' . $e->getMessage(), 'row' => array());
        }
    }

    public function importRows(int $companyId, int $userId, string $tab, array $rows): array
    {
        $tab = $this->safeTab($tab);
        if ($tab !== 'chart') {
            return array('success' => false, 'message' => 'Imports are available only for Chart of Accounts.', 'saved' => 0, 'errors' => array());
        }

        $saved = 0;
        $errors = array();

        foreach ($rows as $index => $row) {
            if (!is_array($row)) {
                continue;
            }
            if (!$this->importRowHasAccountName($row)) {
                continue;
            }

            $result = $this->saveRecord($companyId, $userId, 'chart', $row);
            if (!empty($result['success'])) {
                $saved++;
            } else {
                $errors[] = 'Row ' . ($index + 1) . ': ' . (string) ($result['message'] ?? 'Failed');
            }
        }

        return array(
            'success' => $saved > 0 || empty($errors),
            'message' => $saved . ' account(s) imported.' . (!empty($errors) ? ' Some rows failed.' : ''),
            'saved' => $saved,
            'errors' => $errors,
        );
    }

    public function getRecordDetail(int $companyId, string $tab, int $id): array
    {
        $tab = $this->safeTab($tab);
        if ($id <= 0) {
            return array('success' => false, 'message' => 'Invalid record ID.');
        }

        if ($tab === 'groups') {
            return $this->buildLedgerGroupDetail($companyId, $id);
        }
        if ($tab === 'chart') {
            return $this->buildChartAccountDetail($companyId, $id);
        }
        if ($tab === 'voucher_status') {
            return $this->buildVoucherDetail($companyId, $id, 'Voucher Posting Detail');
        }
        if ($tab === 'posting_check') {
            return $this->buildPostingCheckDetail($companyId, $id);
        }

        return $this->buildLedgerEntryDetail($companyId, $id);
    }

    private function getRows(int $companyId, string $tab, array $filters, int $page, int $perPage, array $extra = array()): array
    {
        $tab = $this->safeTab($tab);

        if ($tab === 'groups') {
            return $this->getLedgerGroupRows($companyId, $filters, $page, $perPage, $extra);
        }
        if ($tab === 'chart' || $tab === 'openings') {
            return $this->getChartRows($companyId, $filters, $page, $perPage, $extra);
        }
        if ($tab === 'parties') {
            return $this->getPartyRows($companyId, $filters, $page, $perPage, $extra);
        }
        if ($tab === 'control_recon') {
            return $this->getControlReconRows($companyId, $filters, $page, $perPage, $extra);
        }
        if ($tab === 'voucher_status') {
            return $this->getVoucherStatusRows($companyId, $filters, $page, $perPage, $extra);
        }
        if ($tab === 'posting_check') {
            return $this->getPostingCheckRows($companyId, $filters, $page, $perPage, $extra);
        }

        return $this->getLedgerRows($companyId, $filters, $page, $perPage, $extra);
    }

    private function getPartyRows(int $companyId, array $filters, int $page, int $perPage, array $extra = array()): array
    {
        (new \App\Services\finance\FinanceAccountingWorkspaceSchemaService())->ensure();
        $db = $this->financeDb();
        if (!$db->tableExists('finance_subledgers')) {
            return $this->emptyResult($perPage);
        }

        $builder = $db->table('finance_subledgers sl')
            ->select('sl.*, ga.account_name AS control_account_name')
            ->join('finance_gl_accounts ga', 'ga.id = sl.control_account_id', 'left')
            ->where('sl.company_id', $companyId);
        if ($db->fieldExists('deleted_at', 'finance_subledgers')) {
            $builder->where('sl.deleted_at', null);
        }
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $builder->groupStart()
                ->like('sl.subledger_name', $search)
                ->orLike('sl.subledger_code', $search)
                ->orLike('ga.account_name', $search)
                ->groupEnd();
        }
        $total = (int) $builder->countAllResults(false);
        $page = $this->normalizePage($page, $perPage, $total);
        $rows = $builder->orderBy('ga.account_name', 'ASC')->orderBy('sl.subledger_name', 'ASC')
            ->limit($perPage, ($page - 1) * $perPage)
            ->get()
            ->getResultArray();

        $mapped = array();
        foreach ($rows as $row) {
            $mapped[] = array(
                'id' => (int) ($row['id'] ?? 0),
                '_id' => (int) ($row['id'] ?? 0),
                'Name' => (string) ($row['subledger_name'] ?? ''),
                'Under' => (string) ($row['control_account_name'] ?? ''),
                'Type' => ucfirst((string) ($row['subledger_type'] ?? '')),
                'Opening Balance' => (float) ($row['opening_balance'] ?? 0),
                'Status' => $this->displayStatus((string) ($row['status'] ?? 'active')),
            );
        }
        return $this->result($mapped, $page, $perPage, $total);
    }

    private function getControlReconRows(int $companyId, array $filters, int $page, int $perPage, array $extra = array()): array
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_subledgers') || !$db->tableExists('finance_gl_accounts')) {
            return $this->emptyResult($perPage);
        }

        $controls = $db->table('finance_subledgers sl')
            ->select('sl.control_account_id, ga.account_name, COUNT(sl.id) AS party_count')
            ->join('finance_gl_accounts ga', 'ga.id = sl.control_account_id', 'left')
            ->where('sl.company_id', $companyId)
            ->where('sl.control_account_id >', 0);
        if ($db->fieldExists('deleted_at', 'finance_subledgers')) {
            $controls->where('sl.deleted_at', null);
        }
        $groups = $controls->groupBy('sl.control_account_id, ga.account_name')->get()->getResultArray();

        $mapped = array();
        foreach ($groups as $group) {
            $controlId = (int) ($group['control_account_id'] ?? 0);
            $controlBal = 0.0;
            $partyBal = 0.0;
            if ($db->tableExists('finance_gl_ledger_entries') && $controlId > 0) {
                $gl = $db->table('finance_gl_ledger_entries')
                    ->select('SUM(debit) AS dr, SUM(credit) AS cr')
                    ->where('company_id', $companyId)
                    ->where('account_id', $controlId)
                    ->where('deleted_at', null)
                    ->get()
                    ->getRowArray();
                $controlBal = (float) ($gl['dr'] ?? 0) - (float) ($gl['cr'] ?? 0);
                if ($db->fieldExists('subledger_id', 'finance_gl_ledger_entries')) {
                    $sub = $db->table('finance_gl_ledger_entries')
                        ->select('SUM(debit) AS dr, SUM(credit) AS cr')
                        ->where('company_id', $companyId)
                        ->where('account_id', $controlId)
                        ->where('subledger_id >', 0)
                        ->where('deleted_at', null)
                        ->get()
                        ->getRowArray();
                    $partyBal = (float) ($sub['dr'] ?? 0) - (float) ($sub['cr'] ?? 0);
                }
            }
            $diff = round($controlBal - $partyBal, 2);
            $mapped[] = array(
                'id' => $controlId,
                '_id' => $controlId,
                'Control Ledger' => (string) ($group['account_name'] ?? 'Control'),
                'Parties' => (int) ($group['party_count'] ?? 0),
                'Control Balance' => round($controlBal, 2),
                'Party Total' => round($partyBal, 2),
                'Difference' => $diff,
                'Status' => abs($diff) < 0.01 ? 'Matched' : 'Difference',
            );
        }

        $total = count($mapped);
        $page = $this->normalizePage($page, $perPage, $total);
        $slice = array_slice($mapped, ($page - 1) * $perPage, $perPage);
        return $this->result($slice, $page, $perPage, $total);
    }

    private function savePartyLedger(int $companyId, int $userId, array $payload): array
    {
        $svc = new \App\Services\finance\FinanceSubLedgerService();
        $name = $this->cleanText($this->firstPresent($payload, array('Name', 'name', 'Party', 'subledger_name')));
        $under = $this->cleanText($this->firstPresent($payload, array('Under', 'under', 'Control Ledger', 'Parent Account')));
        $controlId = 0;
        $type = 'vendor';
        $db = $this->financeDb();
        if ($under !== '' && $db->tableExists('finance_gl_accounts')) {
            $control = $db->table('finance_gl_accounts')
                ->where('company_id', $companyId)
                ->where('account_name', $under)
                ->where('deleted_at', null)
                ->orderBy('id', 'ASC')
                ->get(1)
                ->getRowArray();
            if ($control) {
                $controlId = (int) ($control['id'] ?? 0);
                $role = strtolower((string) ($control['ledger_role'] ?? ''));
                $g = strtolower((string) ($control['parent_account'] ?? '') . ' ' . $under);
                if ($role === 'customer' || strpos($g, 'debtor') !== false) {
                    $type = 'customer';
                }
            }
        }
        $result = $svc->create($companyId, $userId, array(
            'name' => $name,
            'subledger_type' => $type,
            'control_account_id' => $controlId,
            'opening_balance' => (float) ($payload['Opening Balance'] ?? ($payload['opening_balance'] ?? 0)),
        ));
        if (!empty($result['row'])) {
            $row = $result['row'];
            $result['row'] = array(
                'id' => (int) ($row['id'] ?? 0),
                '_id' => (int) ($row['id'] ?? 0),
                'Name' => (string) ($row['subledger_name'] ?? $name),
                'Under' => (string) ($row['control_account_name'] ?? $under),
                'Type' => ucfirst((string) ($row['subledger_type'] ?? $type)),
                'Opening Balance' => (float) ($row['opening_balance'] ?? 0),
                'Status' => 'Active',
            );
        }
        return $result;
    }

    private function deletePartyLedger(int $companyId, int $userId, int $id): array
    {
        $db = $this->financeDb();
        if ($id <= 0 || !$db->tableExists('finance_subledgers')) {
            return array('success' => false, 'message' => 'Party ledger not found.');
        }
        $now = date('Y-m-d H:i:s');
        if ($db->fieldExists('deleted_at', 'finance_subledgers')) {
            $db->table('finance_subledgers')->where('company_id', $companyId)->where('id', $id)->update(array(
                'deleted_at' => $now,
                'updated_by' => $userId > 0 ? $userId : null,
                'updated_at' => $now,
            ));
        } else {
            $db->table('finance_subledgers')->where('company_id', $companyId)->where('id', $id)->update(array(
                'status' => 'inactive',
                'updated_at' => $now,
            ));
        }
        return array('success' => true, 'message' => 'Party ledger removed.');
    }

    private function getLedgerGroupRows(int $companyId, array $filters, int $page, int $perPage, array $extra = array()): array
    {
        $this->ensureLedgerGroupsTable($companyId);
        $this->seedDefaultLedgerGroups($companyId, 0);

        $db = $this->financeDb();
        if (!$db->tableExists('finance_gl_account_groups')) {
            return $this->emptyResult($perPage);
        }

        $totalBuilder = $db->table('finance_gl_account_groups');
        $this->applyLedgerGroupFilters($totalBuilder, $companyId, $filters, $extra);
        $total = (int) $totalBuilder->countAllResults();
        $page = $this->normalizePage($page, $perPage, $total);

        $builder = $db->table('finance_gl_account_groups');
        $this->applyLedgerGroupFilters($builder, $companyId, $filters, $extra);
        $rows = $builder
            ->orderBy('sort_order', 'ASC')
            ->orderBy('group_name', 'ASC')
            ->limit($perPage, ($page - 1) * $perPage)
            ->get()
            ->getResultArray();

        $mapped = array();
        foreach ($rows as $row) {
            $mapped[] = $this->ledgerGroupRowToUi($row);
        }

        return $this->result($mapped, $page, $perPage, $total);
    }

    private function getChartRows(int $companyId, array $filters, int $page, int $perPage, array $extra = array()): array
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_gl_accounts')) {
            return $this->emptyResult($perPage);
        }

        $totalBuilder = $db->table('finance_gl_accounts');
        $this->applyChartFilters($totalBuilder, $companyId, $filters, $extra);
        $total = (int) $totalBuilder->countAllResults();
        $page = $this->normalizePage($page, $perPage, $total);

        $builder = $db->table('finance_gl_accounts');
        $this->applyChartFilters($builder, $companyId, $filters, $extra);
        $rows = $builder->orderBy('account_code', 'ASC')->orderBy('id', 'ASC')->limit($perPage, ($page - 1) * $perPage)->get()->getResultArray();

        $mapped = array();
        foreach ($rows as $row) {
            $mapped[] = $this->chartRowToUi($row);
        }

        return $this->result($mapped, $page, $perPage, $total);
    }

    private function getLedgerRows(int $companyId, array $filters, int $page, int $perPage, array $extra = array()): array
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_gl_ledger_entries')) {
            return $this->emptyResult($perPage);
        }

        $totalBuilder = $db->table('finance_gl_ledger_entries le');
        $ledgerExtra = array('alias' => 'le');
        if ($db->tableExists('finance_gl_accounts')) {
            $totalBuilder->join('finance_gl_accounts ga', 'ga.id = le.account_id AND ga.company_id = le.company_id AND ga.deleted_at IS NULL', 'left');
            $ledgerExtra['joined_accounts'] = true;
        }
        $this->applyLedgerFilters($totalBuilder, $companyId, $filters, $ledgerExtra);
        $total = (int) $totalBuilder->countAllResults();
        $page = $this->normalizePage($page, $perPage, $total);

        $builder = $db->table('finance_gl_ledger_entries le');
        if ($db->tableExists('finance_gl_accounts')) {
            $builder->select('le.*, ga.parent_account AS account_group', false)
                ->join('finance_gl_accounts ga', 'ga.id = le.account_id AND ga.company_id = le.company_id AND ga.deleted_at IS NULL', 'left');
        } else {
            $builder->select('le.*');
        }
        $this->applyLedgerFilters($builder, $companyId, $filters, $ledgerExtra);
        $rows = $builder->orderBy('le.ledger_date', 'DESC')->orderBy('le.id', 'DESC')->limit($perPage, ($page - 1) * $perPage)->get()->getResultArray();

        $mapped = array();
        foreach ($rows as $row) {
            $mapped[] = $this->ledgerRowToUi($row);
        }

        return $this->result($mapped, $page, $perPage, $total);
    }

    private function getTrialRows(int $companyId, array $filters, int $page, int $perPage, array $extra = array()): array
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_gl_accounts')) {
            return $this->emptyResult($perPage);
        }

        $range = $this->resolveLedgerDateRange($companyId, $filters);
        $search = trim((string) ($filters['search'] ?? ''));
        $branchId = $this->positiveInt($filters['branch_id'] ?? 0);

        $accountsBuilder = $db->table('finance_gl_accounts')
            ->where('company_id', $companyId)
            ->where('deleted_at', null);
        if ($branchId > 0) {
            $this->applyBranchScopeFilter($accountsBuilder, $branchId, 'branch_id');
        }
        if ($search !== '') {
            $accountsBuilder->groupStart()
                ->orLike('account_code', $search)
                ->orLike('account_name', $search)
                ->orLike('account_type', $search)
                ->orLike('parent_account', $search)
                ->groupEnd();
        }

        $accounts = $accountsBuilder->orderBy('account_code', 'ASC')->get()->getResultArray();
        $accountMap = array();
        foreach ($accounts as $account) {
            $accountMap[(int) $account['id']] = $account;
        }

        $totals = array();
        if (!empty($accountMap) && $db->tableExists('finance_gl_ledger_entries')) {
            $ledgerBuilder = $db->table('finance_gl_ledger_entries')
                ->select('account_id, SUM(debit) AS debit_total, SUM(credit) AS credit_total, MAX(ledger_date) AS last_date')
                ->where('company_id', $companyId)
                ->where('deleted_at', null)
                ->where('status', 'posted')
                ->whereIn('account_id', array_keys($accountMap));
            if ($branchId > 0) {
                $this->applyBranchScopeFilter($ledgerBuilder, $branchId, 'branch_id');
            }
            if (!empty($range['from'])) {
                $ledgerBuilder->where('ledger_date >=', $range['from']);
            }
            if (!empty($range['to'])) {
                $ledgerBuilder->where('ledger_date <=', $range['to']);
            }
            $this->applyFiscalYearColumnFilter($ledgerBuilder, 'fiscal_year', (string) ($filters['fiscal_year'] ?? ''));
            $ledgerRows = $ledgerBuilder->groupBy('account_id')->get()->getResultArray();
            foreach ($ledgerRows as $ledgerRow) {
                $totals[(int) ($ledgerRow['account_id'] ?? 0)] = $ledgerRow;
            }
        }

        $mapped = array();
        foreach ($accounts as $account) {
            $id = (int) $account['id'];
            $type = strtolower((string) ($account['account_type'] ?? 'asset'));
            $opening = (float) ($account['opening_balance'] ?? 0);
            $txDebit = (float) ($totals[$id]['debit_total'] ?? 0);
            $txCredit = (float) ($totals[$id]['credit_total'] ?? 0);
            $isCreditNature = in_array($type, array('liability', 'equity', 'income'), true);
            $net = $isCreditNature ? ($txCredit + $opening - $txDebit) : ($opening + $txDebit - $txCredit);
            $closingDebit = $net >= 0 ? (!$isCreditNature ? $net : 0.0) : ($isCreditNature ? abs($net) : 0.0);
            $closingCredit = $net >= 0 ? ($isCreditNature ? $net : 0.0) : (!$isCreditNature ? abs($net) : 0.0);

            $mapped[] = array(
                'id' => $id,
                '_id' => $id,
                '_company_id' => $companyId,
                '_branch_id' => !empty($account['branch_id']) ? (int) $account['branch_id'] : 0,
                '_date' => (string) ($totals[$id]['last_date'] ?? date('Y-m-d')),
                'Account Code' => (string) ($account['account_code'] ?? ''),
                'Account Name' => (string) ($account['account_name'] ?? ''),
                'Account Type' => $this->displayStatus((string) ($account['account_type'] ?? '')),
                'Opening Debit' => (!$isCreditNature ? $opening : 0.0),
                'Opening Credit' => ($isCreditNature ? $opening : 0.0),
                'Transactions Debit' => $txDebit,
                'Transactions Credit' => $txCredit,
                'Closing Debit' => $closingDebit,
                'Closing Credit' => $closingCredit,
                'Status' => 'Calculated',
            );
        }

        $total = count($mapped);
        $page = $this->normalizePage($page, $perPage, $total);
        $slice = array_slice($mapped, ($page - 1) * $perPage, $perPage);
        return $this->result($slice, $page, $perPage, $total);
    }

    private function getVoucherStatusRows(int $companyId, array $filters, int $page, int $perPage, array $extra = array()): array
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_vouchers')) {
            return $this->emptyResult($perPage);
        }

        $allVouchers = $this->loadVoucherStatusRows($companyId, $filters, $extra);
        $total = count($allVouchers);
        $page = $this->normalizePage($page, $perPage, $total);
        $slice = array_slice($allVouchers, ($page - 1) * $perPage, $perPage);
        return $this->result($slice, $page, $perPage, $total);
    }


    private function getPostingCheckRows(int $companyId, array $filters, int $page, int $perPage, array $extra = array()): array
    {
        $ledgerDebit = $this->sumLedger($companyId, 'debit', $filters);
        $ledgerCredit = $this->sumLedger($companyId, 'credit', $filters);
        $difference = abs($ledgerDebit - $ledgerCredit);
        $postedVouchers = $this->countVouchersByStatus($companyId, 'posted', $filters);
        $draftVouchers = $this->countVouchersByStatus($companyId, 'draft', $filters);
        $matchedVouchers = $this->countMatchedVouchers($companyId, $filters);
        $postingIssues = $this->countPostingIssues($companyId, $filters);
        $unmappedRows = $this->countUnmappedLedgerRows($companyId, $filters);

        $checks = array(
            array(
                'id' => 1,
                '_id' => 1,
                'Check' => 'Posted vouchers matched with GL',
                'Expected' => 'All posted vouchers should match GL debit/credit totals',
                'Actual' => $matchedVouchers . ' matched / ' . $postedVouchers . ' posted',
                'Difference' => (string) $postingIssues,
                'Status' => $postingIssues === 0 ? 'Balanced' : 'Not Matched',
                'Action' => $postingIssues === 0 ? 'No action needed' : 'Open Voucher Status and repost/fix unmatched vouchers',
            ),
            array(
                'id' => 2,
                '_id' => 2,
                'Check' => 'Ledger debit equals ledger credit',
                'Expected' => $this->money($ledgerDebit),
                'Actual' => $this->money($ledgerCredit),
                'Difference' => $this->money($difference),
                'Status' => $difference <= 0.009 ? 'Balanced' : 'Not Matched',
                'Action' => $difference <= 0.009 ? 'No action needed' : 'Check voucher lines with missing opposite entry',
            ),
            array(
                'id' => 3,
                '_id' => 3,
                'Check' => 'Ledger rows mapped to accounts',
                'Expected' => '0 unmapped ledger rows',
                'Actual' => $unmappedRows . ' unmapped row(s)',
                'Difference' => (string) $unmappedRows,
                'Status' => $unmappedRows === 0 ? 'Balanced' : 'Review',
                'Action' => $unmappedRows === 0 ? 'No action needed' : 'Map voucher lines to Chart of Accounts',
            ),
            array(
                'id' => 4,
                '_id' => 4,
                'Check' => 'Draft vouchers excluded from GL',
                'Expected' => 'Draft vouchers must not affect ledger',
                'Actual' => $draftVouchers . ' draft voucher(s)',
                'Difference' => '0',
                'Status' => 'Balanced',
                'Action' => 'Post only after finance review',
            ),
        );

        $total = count($checks);
        $page = $this->normalizePage($page, $perPage, $total);
        $slice = array_slice($checks, ($page - 1) * $perPage, $perPage);
        return $this->result($slice, $page, $perPage, $total);
    }

    private function loadVoucherStatusRows(int $companyId, array $filters, array $extra = array()): array
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_vouchers')) {
            return array();
        }

        $range = $this->resolveLedgerDateRange($companyId, $filters);
        $search = trim((string) ($filters['search'] ?? ''));
        $branchId = $this->positiveInt($filters['branch_id'] ?? 0);
        $status = strtolower(trim((string) ($filters['status'] ?? 'all')));

        $voucherBuilder = $db->table('finance_vouchers v')
            ->select('v.*')
            ->where('v.company_id', $companyId);

        if ($branchId > 0) {
            $this->applyBranchScopeFilter($voucherBuilder, $branchId, 'v.branch_id');
        }
        if (!empty($range['from'])) {
            $voucherBuilder->where('v.voucher_date >=', $range['from']);
        }
        if (!empty($range['to'])) {
            $voucherBuilder->where('v.voucher_date <=', $range['to']);
        }
        $this->applyFiscalYearColumnFilter($voucherBuilder, 'v.fiscal_year', (string) ($filters['fiscal_year'] ?? ''));
        if (!empty($extra['voucher_status_in']) && is_array($extra['voucher_status_in'])) {
            $voucherBuilder->whereIn('v.status', $extra['voucher_status_in']);
        } elseif ($status !== '' && $status !== 'all' && in_array($status, array('draft', 'posted', 'cancelled', 'reversed'), true)) {
            $voucherBuilder->where('v.status', $status);
        }
        if ($search !== '') {
            $voucherBuilder->groupStart()
                ->orLike('v.voucher_no', $search)
                ->orLike('v.voucher_type', $search)
                ->orLike('v.party_name', $search)
                ->orLike('v.reference_no', $search)
                ->orLike('v.narration', $search)
                ->orLike('v.source_module', $search)
                ->groupEnd();
        }

        $voucherRows = $voucherBuilder->orderBy('v.voucher_date', 'DESC')->orderBy('v.id', 'DESC')->get()->getResultArray();
        if (empty($voucherRows)) {
            return array();
        }

        $voucherIds = array();
        foreach ($voucherRows as $row) {
            $voucherIds[] = (int) $row['id'];
        }

        $glTotals = array();
        if ($db->tableExists('finance_gl_ledger_entries')) {
            $glRows = $db->table('finance_gl_ledger_entries')
                ->select('voucher_id, SUM(debit) AS gl_total_debit, SUM(credit) AS gl_total_credit')
                ->where('company_id', $companyId)
                ->where('deleted_at', null)
                ->whereIn('voucher_id', $voucherIds)
                ->groupBy('voucher_id')
                ->get()
                ->getResultArray();
            foreach ($glRows as $glRow) {
                $glTotals[(int) ($glRow['voucher_id'] ?? 0)] = $glRow;
            }
        }

        $mapped = array();
        foreach ($voucherRows as $voucher) {
            $id = (int) ($voucher['id'] ?? 0);
            $vDebit = (float) ($voucher['total_debit'] ?? 0);
            $vCredit = (float) ($voucher['total_credit'] ?? 0);
            $gDebit = (float) ($glTotals[$id]['gl_total_debit'] ?? 0);
            $gCredit = (float) ($glTotals[$id]['gl_total_credit'] ?? 0);
            $voucherStatus = strtolower((string) ($voucher['status'] ?? 'draft'));
            $postingStatus = 'Draft / Not Posted';
            if ($voucherStatus === 'posted') {
                $postingStatus = (round($vDebit, 2) === round($gDebit, 2) && round($vCredit, 2) === round($gCredit, 2)) ? 'Matched' : 'Not Matched';
            } elseif (in_array($voucherStatus, array('cancelled', 'reversed'), true)) {
                $postingStatus = $this->displayStatus($voucherStatus);
            }

            if (!empty($extra['posting_status']) && strtolower(str_replace(' ', '_', $postingStatus)) !== strtolower((string) $extra['posting_status'])) {
                continue;
            }

            $mapped[] = array(
                'id' => $id,
                '_id' => $id,
                '_company_id' => $companyId,
                '_branch_id' => !empty($voucher['branch_id']) ? (int) $voucher['branch_id'] : 0,
                '_date' => (string) ($voucher['voucher_date'] ?? ''),
                'Voucher No' => (string) ($voucher['voucher_no'] ?? ''),
                'Date' => (string) ($voucher['voucher_date'] ?? ''),
                'Type' => $this->displayStatus((string) ($voucher['voucher_type'] ?? '')),
                'Voucher Status' => $this->displayStatus($voucherStatus),
                'Voucher Debit' => $vDebit,
                'Voucher Credit' => $vCredit,
                'GL Debit' => $gDebit,
                'GL Credit' => $gCredit,
                'Posting Status' => $postingStatus,
                'Source' => trim((string) ($voucher['source_module'] ?? '')) !== '' ? (string) ($voucher['source_module'] ?? '') : 'Finance',
            );
        }

        return $mapped;
    }

    private function getSingleChartRow(int $companyId, int $id): array
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_gl_accounts')) {
            return array();
        }

        $row = $db->table('finance_gl_accounts')
            ->where('id', $id)
            ->where('company_id', $companyId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        return is_array($row) ? $this->chartRowToUi($row) : array();
    }

    private function getKpis(int $companyId, array $filters): array
    {
        $tab = $this->safeTab((string) ($filters['tab'] ?? 'ledger'));
        $ledgerDebit = $this->sumLedger($companyId, 'debit', $filters);
        $ledgerCredit = $this->sumLedger($companyId, 'credit', $filters);
        $difference = abs($ledgerDebit - $ledgerCredit);
        $postingIssues = $this->countPostingIssues($companyId, $filters);
        $matchedVouchers = $this->countMatchedVouchers($companyId, $filters);
        $unmappedRows = $this->countUnmappedLedgerRows($companyId, $filters);

        if ($tab === 'chart') {
            $incomeExpense = $this->countChartByTypes($companyId, array('income', 'expense'), $filters);
            return array(
                $this->kpi('total_accounts', 'Total Accounts', (string) $this->countChartRows($companyId, $filters), 'layers', 'blue', 'Chart master', 'chart'),
                $this->kpi('active_accounts', 'Active Accounts', (string) $this->countChartByStatus($companyId, 'active', $filters), 'check-circle-2', 'green', 'Ready for posting', 'chart'),
                $this->kpi('asset_accounts', 'Asset Accounts', (string) $this->countChartByTypes($companyId, array('asset'), $filters), 'landmark', 'blue', 'Cash, bank, receivable', 'chart'),
                $this->kpi('liability_accounts', 'Liabilities', (string) $this->countChartByTypes($companyId, array('liability'), $filters), 'receipt-text', 'orange', 'Payables and taxes', 'chart'),
                $this->kpi('income_expense_accounts', 'Income/Expense', (string) $incomeExpense, 'trending-up', 'green', 'P&L accounts', 'chart'),
                $this->kpi('review_accounts', 'Needs Review', (string) $this->countChartByStatus($companyId, 'review', $filters), 'circle-alert', 'red', 'Account setup check', 'chart'),
            );
        }

        if ($tab === 'voucher_status') {
            return array(
                $this->kpi('posted_vouchers', 'Posted Vouchers', (string) $this->countVouchersByStatus($companyId, 'posted', $filters), 'badge-check', 'green', 'Should match GL', 'voucher_status'),
                $this->kpi('draft_vouchers', 'Draft Vouchers', (string) $this->countVouchersByStatus($companyId, 'draft', $filters), 'clock-3', 'orange', 'No GL impact', 'voucher_status'),
                $this->kpi('matched_vouchers', 'GL Matched', (string) $matchedVouchers, 'shield-check', 'green', 'Voucher and GL agree', 'voucher_status'),
                $this->kpi('posting_issues', 'Not Matched', (string) $postingIssues, 'triangle-alert', $postingIssues > 0 ? 'red' : 'green', 'Needs review', 'voucher_status'),
                $this->kpi('cancelled_vouchers', 'Cancelled/Reversed', (string) ($this->countVouchersByStatus($companyId, 'cancelled', $filters) + $this->countVouchersByStatus($companyId, 'reversed', $filters)), 'ban', 'red', 'Audit only', 'voucher_status'),
                $this->kpi('ledger_difference', 'GL Difference', $this->money($difference), 'scale', $difference > 0 ? 'red' : 'green', $difference > 0 ? 'Needs review' : 'Balanced', 'posting_check'),
            );
        }

        if ($tab === 'posting_check') {
            return array(
                $this->kpi('posting_checks', 'Control Checks', '4', 'clipboard-check', 'blue', 'GL health checks', 'posting_check'),
                $this->kpi('matched_vouchers', 'Matched Vouchers', (string) $matchedVouchers, 'shield-check', 'green', 'Voucher and GL agree', 'voucher_status'),
                $this->kpi('posting_issues', 'Posting Issues', (string) $postingIssues, 'triangle-alert', $postingIssues > 0 ? 'red' : 'green', 'Unmatched vouchers', 'voucher_status'),
                $this->kpi('ledger_difference', 'Debit/Credit Diff', $this->money($difference), 'scale', $difference > 0 ? 'red' : 'green', $difference > 0 ? 'Needs review' : 'Balanced', 'posting_check'),
                $this->kpi('unmapped_ledger_rows', 'Unmapped Rows', (string) $unmappedRows, 'link-2-off', $unmappedRows > 0 ? 'red' : 'green', 'Missing account mapping', 'ledger'),
                $this->kpi('draft_vouchers', 'Draft Excluded', (string) $this->countVouchersByStatus($companyId, 'draft', $filters), 'clock-3', 'orange', 'No GL effect', 'voucher_status'),
            );
        }

        return array(
            $this->kpi('ledger_entries', 'Ledger Entries', (string) $this->countLedgerRows($companyId, $filters), 'list-checks', 'blue', 'Posted GL rows', 'ledger'),
            $this->kpi('ledger_debit', 'Total Debit', $this->money($ledgerDebit), 'arrow-down-left', 'green', 'From posted vouchers', 'ledger'),
            $this->kpi('ledger_credit', 'Total Credit', $this->money($ledgerCredit), 'arrow-up-right', 'orange', 'From posted vouchers', 'ledger'),
            $this->kpi('ledger_difference', 'Difference', $this->money($difference), 'scale', $difference > 0 ? 'red' : 'green', $difference > 0 ? 'Needs review' : 'Balanced', 'posting_check'),
            $this->kpi('posted_vouchers', 'Posted Vouchers', (string) $this->countVouchersByStatus($companyId, 'posted', $filters), 'badge-check', 'green', 'Source vouchers', 'voucher_status'),
            $this->kpi('unmapped_ledger_rows', 'Unmapped Rows', (string) $unmappedRows, 'link-2-off', $unmappedRows > 0 ? 'red' : 'green', 'Account mapping', 'ledger'),
        );
    }

    private function getAnalytics(int $companyId, array $filters): array
    {
        $debit = $this->sumLedger($companyId, 'debit', $filters);
        $credit = $this->sumLedger($companyId, 'credit', $filters);
        $postedVouchers = $this->countVouchersByStatus($companyId, 'posted', $filters);
        $draftVouchers = $this->countVouchersByStatus($companyId, 'draft', $filters);

        return array(
            'posting_health' => array(
                array('label' => 'Ledger Debit', 'value' => $this->money($debit)),
                array('label' => 'Ledger Credit', 'value' => $this->money($credit)),
                array('label' => 'Difference', 'value' => $this->money(abs($debit - $credit))),
            ),
            'summary' => array(
                array('label' => 'Active tab records', 'value' => (string) $this->countRowsForTab($companyId, $this->safeTab((string) ($filters['tab'] ?? 'ledger')), $filters)),
                array('label' => 'Posted vouchers', 'value' => (string) $postedVouchers),
                array('label' => 'Draft vouchers', 'value' => (string) $draftVouchers),
                array('label' => 'Last updated', 'value' => date('d M Y, h:i A')),
            ),
            'type_mix' => $this->accountTypeMix($companyId, $filters),
        );
    }

    private function getKpiDetail(int $companyId, array $filters): array
    {
        $detailKey = trim((string) ($filters['detail_key'] ?? ''));
        if ($detailKey === '') {
            return array();
        }

        $tab = 'ledger';
        $title = 'KPI Detail';
        $subtitle = 'Records behind the selected KPI.';
        $extra = array();
        $detailFilters = $filters;

        if (in_array($detailKey, array('total_accounts', 'active_accounts', 'asset_accounts', 'liability_accounts', 'income_expense_accounts', 'review_accounts'), true)) {
            $tab = 'chart';
            $title = 'Chart of Accounts Detail';
            $subtitle = 'GL accounts included in this KPI.';
            if ($detailKey === 'active_accounts') {
                $extra['chart_status'] = 'active';
            } elseif ($detailKey === 'review_accounts') {
                $extra['chart_status'] = 'review';
            } elseif ($detailKey === 'asset_accounts') {
                $extra['account_type'] = array('asset');
            } elseif ($detailKey === 'liability_accounts') {
                $extra['account_type'] = array('liability');
            } elseif ($detailKey === 'income_expense_accounts') {
                $extra['account_type'] = array('income', 'expense');
            }
        } elseif (in_array($detailKey, array('posting_issues', 'matched_vouchers', 'posted_vouchers', 'draft_vouchers', 'cancelled_vouchers'), true)) {
            $tab = 'voucher_status';
            $title = 'Voucher Posting Detail';
            $subtitle = 'Voucher records compared against General Ledger entries.';
            if ($detailKey === 'posting_issues') {
                $extra['posting_status'] = 'not_matched';
            } elseif ($detailKey === 'matched_vouchers') {
                $extra['posting_status'] = 'matched';
            } elseif ($detailKey === 'posted_vouchers') {
                $detailFilters['status'] = 'posted';
            } elseif ($detailKey === 'draft_vouchers') {
                $detailFilters['status'] = 'draft';
            } elseif ($detailKey === 'cancelled_vouchers') {
                $extra['voucher_status_in'] = array('cancelled', 'reversed');
            }
        } elseif (in_array($detailKey, array('ledger_difference', 'posting_checks'), true)) {
            $tab = 'posting_check';
            $title = 'Posting Check Detail';
            $subtitle = 'Operational checks for GL posting health.';
        } elseif (in_array($detailKey, array('ledger_entries', 'ledger_debit', 'ledger_credit', 'unmapped_ledger_rows'), true)) {
            $tab = 'ledger';
            $title = 'Posted Ledger Entries Detail';
            $subtitle = 'Ledger rows created from posted vouchers.';
            if ($detailKey === 'unmapped_ledger_rows') {
                $extra['unmapped'] = true;
            }
        } else {
            return array();
        }

        $result = $this->getRows($companyId, $tab, array_merge($detailFilters, array('status' => $detailFilters['status'] ?? 'all')), 1, 100, $extra);
        $configs = $this->tabConfig();

        return array(
            'key' => $detailKey,
            'tab' => $tab,
            'title' => $title,
            'subtitle' => $subtitle,
            'columns' => $configs[$tab]['columns'],
            'rows' => $result['rows'],
            'total' => $result['pagination']['total'],
        );
    }

    private function applyBranchScopeFilter($builder, int $branchId, string $column = 'branch_id'): void
    {
        if ($branchId <= 0) {
            return;
        }

        $builder->where($column, $branchId);
    }

    private function applyLedgerGroupFilters($builder, int $companyId, array $filters, array $extra = array()): void
    {
        $builder->where('company_id', $companyId)->where('deleted_at', null);

        $status = strtolower(trim((string) ($filters['status'] ?? 'all')));
        if ($status !== '' && $status !== 'all') {
            $builder->where('status', $status);
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $builder->groupStart()
                ->orLike('group_code', $search)
                ->orLike('group_name', $search)
                ->orLike('account_type', $search)
                ->orLike('parent_group', $search)
                ->orLike('description', $search)
                ->groupEnd();
        }
    }

    private function applyChartFilters($builder, int $companyId, array $filters, array $extra = array()): void
    {
        $builder->where('company_id', $companyId)->where('deleted_at', null);
        $branchId = $this->positiveInt($filters['branch_id'] ?? 0);
        if ($branchId > 0) {
            $this->applyBranchScopeFilter($builder, $branchId, 'branch_id');
        }
        $status = strtolower(trim((string) ($extra['chart_status'] ?? ($filters['status'] ?? 'all'))));
        if ($status !== '' && $status !== 'all') {
            $builder->where('status', $status);
        }
        if (!empty($extra['account_type'])) {
            $types = is_array($extra['account_type']) ? $extra['account_type'] : array($extra['account_type']);
            $builder->whereIn('account_type', array_map('strtolower', $types));
        }
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $builder->groupStart()
                ->orLike('account_code', $search)
                ->orLike('account_name', $search)
                ->orLike('account_type', $search)
                ->orLike('parent_account', $search)
                ->groupEnd();
        }
        // Chart of Accounts is a master table, so period filters should not hide accounts.
    }

    private function applyLedgerFilters($builder, int $companyId, array $filters, array $extra = array()): void
    {
        $prefix = !empty($extra['alias']) ? rtrim((string) $extra['alias'], '.') . '.' : '';
        $joinedAccounts = !empty($extra['joined_accounts']);

        $builder->where($prefix . 'company_id', $companyId)->where($prefix . 'deleted_at', null);
        $branchId = $this->positiveInt($filters['branch_id'] ?? 0);
        if ($branchId > 0) {
            $this->applyBranchScopeFilter($builder, $branchId, $prefix . 'branch_id');
        }
        $status = strtolower(trim((string) ($filters['status'] ?? 'all')));
        if ($status !== '' && $status !== 'all') {
            $builder->where($prefix . 'status', $status);
        } else {
            $builder->where($prefix . 'status', 'posted');
        }
        if (!empty($extra['unmapped'])) {
            $builder->groupStart()
                ->where($prefix . 'account_id', null)
                ->orWhere($prefix . 'account_id <=', 0)
                ->orWhere($prefix . 'account_code', '')
                ->orWhere($prefix . 'account_code', null)
                ->groupEnd();
        }
        $range = $this->resolveLedgerDateRange($companyId, $filters);
        if (!empty($range['from'])) {
            $builder->where($prefix . 'ledger_date >=', $range['from']);
        }
        if (!empty($range['to'])) {
            $builder->where($prefix . 'ledger_date <=', $range['to']);
        }
        $this->applyFiscalYearColumnFilter($builder, $prefix . 'fiscal_year', (string) ($filters['fiscal_year'] ?? ''));
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $builder->groupStart()
                ->orLike($prefix . 'voucher_no', $search)
                ->orLike($prefix . 'account_code', $search)
                ->orLike($prefix . 'account_name', $search)
                ->orLike($prefix . 'particulars', $search)
                ->orLike($prefix . 'source_module', $search)
                ->orLike($prefix . 'status', $search);
            if ($joinedAccounts) {
                $builder->orLike('ga.parent_account', $search);
            }
            $builder->groupEnd();
        }
        $voucherId = $this->positiveInt($filters['voucher_id'] ?? 0);
        if ($voucherId > 0) {
            $builder->where($prefix . 'voucher_id', $voucherId);
        }

        $accountGroup = trim((string) ($filters['account_group'] ?? ''));
        if ($accountGroup !== '' && strtolower($accountGroup) !== 'all') {
            if ($joinedAccounts) {
                $builder->where('ga.parent_account', $accountGroup);
            } else {
                $db = $this->financeDb();
                if ($db->tableExists('finance_gl_accounts')) {
                    $accountRows = $db->table('finance_gl_accounts')
                        ->select('id')
                        ->where('company_id', $companyId)
                        ->where('deleted_at', null)
                        ->where('parent_account', $accountGroup)
                        ->get()
                        ->getResultArray();
                    $accountIds = array();
                    foreach ($accountRows as $accountRow) {
                        $accountIds[] = (int) ($accountRow['id'] ?? 0);
                    }
                    $accountIds = array_values(array_filter($accountIds));
                    if (empty($accountIds)) {
                        $builder->where($prefix . 'id', 0);
                    } else {
                        $builder->whereIn($prefix . 'account_id', $accountIds);
                    }
                }
            }
        }
    }

    private function sumLedger(int $companyId, string $column, array $filters): float
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_gl_ledger_entries') || !in_array($column, array('debit', 'credit'), true)) {
            return 0.0;
        }
        $builder = $db->table('finance_gl_ledger_entries')->select('COALESCE(SUM(' . $column . '), 0) AS total', false);
        $this->applyLedgerFilters($builder, $companyId, array_merge($filters, array('status' => 'posted')), array());
        $row = $builder->get()->getRowArray();
        return (float) ($row['total'] ?? 0);
    }

    private function countLedgerRows(int $companyId, array $filters): int
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_gl_ledger_entries')) {
            return 0;
        }
        $builder = $db->table('finance_gl_ledger_entries');
        $this->applyLedgerFilters($builder, $companyId, array_merge($filters, array('status' => 'posted')), array());
        return (int) $builder->countAllResults();
    }

    private function countChartRows(int $companyId, array $filters): int
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_gl_accounts')) {
            return 0;
        }
        $builder = $db->table('finance_gl_accounts');
        $this->applyChartFilters($builder, $companyId, array_merge($filters, array('status' => 'all')), array());
        return (int) $builder->countAllResults();
    }

    private function countChartByStatus(int $companyId, string $status, array $filters): int
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_gl_accounts')) {
            return 0;
        }
        $builder = $db->table('finance_gl_accounts');
        $this->applyChartFilters($builder, $companyId, array_merge($filters, array('status' => $status)), array('chart_status' => $status));
        return (int) $builder->countAllResults();
    }

    private function countChartByTypes(int $companyId, array $types, array $filters): int
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_gl_accounts')) {
            return 0;
        }
        $builder = $db->table('finance_gl_accounts');
        $this->applyChartFilters($builder, $companyId, array_merge($filters, array('status' => 'all')), array('account_type' => $types));
        return (int) $builder->countAllResults();
    }

    private function countMatchedVouchers(int $companyId, array $filters): int
    {
        $rows = $this->loadVoucherStatusRows($companyId, $filters);
        $count = 0;
        foreach ($rows as $row) {
            if ((string) ($row['Posting Status'] ?? '') === 'Matched') {
                $count++;
            }
        }
        return $count;
    }

    private function countUnmappedLedgerRows(int $companyId, array $filters): int
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_gl_ledger_entries')) {
            return 0;
        }
        $builder = $db->table('finance_gl_ledger_entries');
        $this->applyLedgerFilters($builder, $companyId, array_merge($filters, array('status' => 'posted')), array('unmapped' => true));
        return (int) $builder->countAllResults();
    }

    private function countVouchersByStatus(int $companyId, string $status, array $filters): int
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_vouchers')) {
            return 0;
        }
        $range = $this->resolveLedgerDateRange($companyId, $filters);
        $builder = $db->table('finance_vouchers')->where('company_id', $companyId)->where('status', $status);
        $branchId = $this->positiveInt($filters['branch_id'] ?? 0);
        if ($branchId > 0) {
            $this->applyBranchScopeFilter($builder, $branchId, 'branch_id');
        }
        if (!empty($range['from'])) {
            $builder->where('voucher_date >=', $range['from']);
        }
        if (!empty($range['to'])) {
            $builder->where('voucher_date <=', $range['to']);
        }
        $this->applyFiscalYearColumnFilter($builder, 'fiscal_year', (string) ($filters['fiscal_year'] ?? ''));
        return (int) $builder->countAllResults();
    }

    private function countPostingIssues(int $companyId, array $filters): int
    {
        $rows = $this->loadVoucherStatusRows($companyId, $filters);
        $count = 0;
        foreach ($rows as $row) {
            if ((string) ($row['Posting Status'] ?? '') === 'Not Matched') {
                $count++;
            }
        }
        return $count;
    }

    private function countRowsForTab(int $companyId, string $tab, array $filters): int
    {
        $result = $this->getRows($companyId, $tab, $filters, 1, 1);
        return (int) ($result['pagination']['total'] ?? 0);
    }

    private function accountTypeMix(int $companyId, array $filters): array
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_gl_accounts')) {
            return array();
        }
        $builder = $db->table('finance_gl_accounts')
            ->select('account_type, COUNT(*) AS total')
            ->where('company_id', $companyId)
            ->where('deleted_at', null)
            ->groupBy('account_type')
            ->orderBy('total', 'DESC');
        $rows = $builder->get()->getResultArray();
        $data = array();
        foreach ($rows as $row) {
            $data[] = array('label' => $this->displayStatus((string) ($row['account_type'] ?? 'other')), 'value' => (int) ($row['total'] ?? 0));
        }
        return $data;
    }

    private function saveLedgerGroup(int $companyId, int $userId, array $payload): array
    {
        $this->ensureLedgerGroupsTable($companyId);
        $this->seedDefaultLedgerGroups($companyId, $userId);

        $db = $this->financeDb();
        if (!$db->tableExists('finance_gl_account_groups')) {
            return array('success' => false, 'message' => 'Ledger Groups table is missing: finance_gl_account_groups', 'row' => array());
        }

        $id = $this->positiveInt($payload['id'] ?? ($payload['_id'] ?? 0));
        $row = $this->mapLedgerGroupToDb($payload, $companyId, $userId);
        $validation = $this->validateLedgerGroupRow($row, $id);
        if (!$validation['success']) {
            return $validation;
        }

        try {
            $db->transBegin();
            $now = date('Y-m-d H:i:s');
            $before = array();

            if ($id > 0) {
                $before = $db->table('finance_gl_account_groups')
                    ->where('id', $id)
                    ->where('company_id', $companyId)
                    ->where('deleted_at', null)
                    ->get(1)
                    ->getRowArray() ?: array();

                $row['updated_by'] = $userId > 0 ? $userId : null;
                $row['updated_at'] = $now;

                $db->table('finance_gl_account_groups')
                    ->where('id', $id)
                    ->where('company_id', $companyId)
                    ->where('deleted_at', null)
                    ->update($row);

                $savedId = $id;
                $action = 'updated';
            } else {
                $row['created_by'] = $userId > 0 ? $userId : null;
                $row['updated_by'] = $userId > 0 ? $userId : null;
                $row['created_at'] = $now;
                $row['updated_at'] = $now;
                $row['deleted_at'] = null;

                $db->table('finance_gl_account_groups')->insert($row);
                $savedId = (int) $db->insertID();
                $action = 'created';
            }

            if ($db->transStatus() === false) {
                $db->transRollback();
                return array('success' => false, 'message' => 'Unable to save ledger group.', 'row' => array());
            }

            $db->transCommit();
            $afterRow = $this->getSingleLedgerGroupRow($companyId, $savedId) ?: array();
            $this->addActivity($companyId, $userId, $action, $savedId, 'Ledger group ' . $action . '.');
            $this->auditLedgerEvent(
                $companyId,
                $userId,
                $savedId,
                $action === 'created' ? 'ledger_group_created' : 'ledger_group_updated',
                $before,
                $afterRow,
                'gl_account_group'
            );

            return array(
                'success' => true,
                'message' => 'Ledger group saved successfully.',
                'row' => $afterRow,
            );
        } catch (\Throwable $e) {
            try {
                $db->transRollback();
            } catch (\Throwable $ignored) {
            }
            log_message('error', 'Finance GL group save failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Ledger group save failed: ' . $e->getMessage(), 'row' => array());
        }
    }

    private function deleteLedgerGroup(int $companyId, int $userId, int $id): array
    {
        if ($id <= 0) {
            return array('success' => false, 'message' => 'Invalid ledger group ID.');
        }

        $this->ensureLedgerGroupsTable($companyId);
        $db = $this->financeDb();

        try {
            $row = $db->table('finance_gl_account_groups')
                ->where('id', $id)
                ->where('company_id', $companyId)
                ->where('deleted_at', null)
                ->get()
                ->getRowArray();

            if (!is_array($row) || empty($row)) {
                return array('success' => false, 'message' => 'Ledger group not found.');
            }

            if ($this->fieldExistsSafe('finance_gl_account_groups', 'is_system') && (int) ($row['is_system'] ?? 0) === 1) {
                return array('success' => false, 'message' => 'System-defined ledger groups cannot be deleted.');
            }

            $groupName = trim((string) ($row['group_name'] ?? ''));
            $groupId = (int) ($row['id'] ?? 0);
            if ($groupName !== '' || $groupId > 0) {
                $childBuilder = $db->table('finance_gl_account_groups')
                    ->where('company_id', $companyId)
                    ->where('deleted_at', null);
                if ($this->fieldExistsSafe('finance_gl_account_groups', 'parent_group_id') && $groupId > 0) {
                    $childBuilder->groupStart()
                        ->where('parent_group_id', $groupId)
                        ->orWhere('parent_group', $groupName)
                        ->groupEnd();
                } else {
                    $childBuilder->where('parent_group', $groupName);
                }
                $childGroups = (int) $childBuilder->countAllResults();
                if ($childGroups > 0) {
                    return array('success' => false, 'message' => 'This group has ' . $childGroups . ' child group(s). Move or delete them first.');
                }

                if ($db->tableExists('finance_gl_accounts')) {
                    $usedBuilder = $db->table('finance_gl_accounts')
                        ->where('company_id', $companyId)
                        ->where('deleted_at', null)
                        ->groupStart()
                            ->where('parent_account', $groupName)
                            ->orWhere('group_name', $groupName);
                    if ($this->fieldExistsSafe('finance_gl_accounts', 'group_id') && $groupId > 0) {
                        $usedBuilder->orWhere('group_id', $groupId);
                    }
                    $usedBuilder->groupEnd();
                    $used = (int) $usedBuilder->countAllResults();

                    if ($used > 0) {
                        return array('success' => false, 'message' => 'This group is used by ' . $used . ' ledger account(s). Move those accounts before deleting the group.');
                    }
                }
            }

            $db->table('finance_gl_account_groups')
                ->where('id', $id)
                ->where('company_id', $companyId)
                ->update(array(
                    'deleted_at' => date('Y-m-d H:i:s'),
                    'updated_by' => $userId > 0 ? $userId : null,
                    'updated_at' => date('Y-m-d H:i:s'),
                ));

            $this->addActivity($companyId, $userId, 'deleted', $id, 'Ledger group deleted.');
            $this->auditLedgerEvent(
                $companyId,
                $userId,
                $id,
                'ledger_group_deleted',
                $row,
                array('deleted_at' => date('Y-m-d H:i:s')),
                'gl_account_group'
            );
            return array('success' => true, 'message' => 'Ledger group deleted successfully.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance GL group delete failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Ledger group delete failed: ' . $e->getMessage());
        }
    }

    private function duplicateLedgerGroup(int $companyId, int $userId, int $id): array
    {
        if ($id <= 0) {
            return array('success' => false, 'message' => 'Invalid ledger group ID.', 'row' => array());
        }

        $this->ensureLedgerGroupsTable($companyId);
        $db = $this->financeDb();

        try {
            $row = $db->table('finance_gl_account_groups')
                ->where('id', $id)
                ->where('company_id', $companyId)
                ->where('deleted_at', null)
                ->get()
                ->getRowArray();

            if (!is_array($row) || empty($row)) {
                return array('success' => false, 'message' => 'Ledger group not found.', 'row' => array());
            }

            unset($row['id']);
            $row['group_name'] = substr((string) ($row['group_name'] ?? 'Ledger Group') . ' Copy', 0, 150);
            $row['group_code'] = $this->generateGroupCode($companyId, (string) ($row['account_type'] ?? 'asset'), (string) $row['group_name']);
            $row['created_by'] = $userId > 0 ? $userId : null;
            $row['updated_by'] = $userId > 0 ? $userId : null;
            $row['created_at'] = date('Y-m-d H:i:s');
            $row['updated_at'] = date('Y-m-d H:i:s');
            $row['deleted_at'] = null;

            $db->table('finance_gl_account_groups')->insert($row);
            $newId = (int) $db->insertID();

            $this->addActivity($companyId, $userId, 'duplicated', $newId, 'Ledger group duplicated.');
            return array('success' => true, 'message' => 'Ledger group duplicated successfully.', 'row' => $this->getSingleLedgerGroupRow($companyId, $newId));
        } catch (\Throwable $e) {
            log_message('error', 'Finance GL group duplicate failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Ledger group duplicate failed: ' . $e->getMessage(), 'row' => array());
        }
    }

    private function mapLedgerGroupToDb(array $payload, int $companyId, int $userId): array
    {
        $this->ensureLedgerGroupsTable();

        $groupName = $this->cleanText($this->firstPresent($payload, array('Group Name', 'Ledger Group', 'Group', 'group_name', 'Name', 'name')));
        $accountTypeInput = strtolower($this->cleanText($this->firstPresent($payload, array('Account Type', 'Type', 'Nature', 'account_type', 'account_nature'))));
        $parentGroup = $this->cleanText($this->firstPresent($payload, array('Parent Group', 'Under', 'under', 'parent_group')));
        $parentGroupId = $this->positiveInt($payload['parent_group_id'] ?? ($payload['Parent Group ID'] ?? 0));
        $accountType = $accountTypeInput;
        $db = $this->financeDb();
        $parent = null;
        if ($parentGroupId > 0) {
            $parent = $db->table('finance_gl_account_groups')
                ->where('company_id', $companyId)
                ->where('id', $parentGroupId)
                ->where('deleted_at', null)
                ->get(1)
                ->getRowArray();
        } elseif ($parentGroup !== '') {
            $parent = $db->table('finance_gl_account_groups')
                ->where('company_id', $companyId)
                ->where('group_name', $parentGroup)
                ->where('deleted_at', null)
                ->orderBy('id', 'ASC')
                ->get(1)
                ->getRowArray();
        }
        if ($parent) {
            $parentGroupId = (int) ($parent['id'] ?? $parentGroupId);
            $parentGroup = (string) ($parent['group_name'] ?? $parentGroup);
            if ($accountType === '') {
                $accountType = strtolower((string) ($parent['account_type'] ?? ''));
            }
        }
        if ($accountType === '' || !in_array($accountType, array('asset', 'liability', 'equity', 'income', 'expense'), true)) {
            $accountType = 'asset';
        }
        $groupCode = $this->cleanText($this->firstPresent($payload, array('Group Code', 'Code', 'group_code')));
        if ($groupCode === '') {
            $groupCode = $this->generateGroupCode($companyId, $accountType, $groupName);
        }

        $statementType = strtolower($this->cleanText($this->firstPresent($payload, array('Statement Type', 'Classification', 'statement_type'), '')));
        if ($statementType === '' || !in_array($statementType, array('balance_sheet', 'profit_and_loss'), true)) {
            $statementType = $this->statementTypeFromAccountType($accountType);
        }

        $status = strtolower($this->cleanText($this->firstPresent($payload, array('Status', 'status'), 'active')));
        if (!in_array($status, array('active', 'inactive'), true)) {
            $status = 'active';
        }

        $row = array(
            'company_id' => $companyId,
            'branch_id' => null,
            'group_code' => $groupCode,
            'group_name' => $groupName,
            'account_type' => $accountType,
            'parent_group' => $parentGroup !== '' ? $parentGroup : null,
            'description' => $this->cleanText($this->firstPresent($payload, array('Description', 'description'))),
            'status' => $status,
            'sort_order' => $this->positiveInt($payload['Sort Order'] ?? ($payload['sort_order'] ?? 0)),
        );

        if ($this->fieldExistsSafe('finance_gl_account_groups', 'statement_type')) {
            $row['statement_type'] = $statementType;
        }
        if ($this->fieldExistsSafe('finance_gl_account_groups', 'parent_group_id')) {
            $row['parent_group_id'] = $parentGroupId > 0 ? $parentGroupId : null;
        }
        $alias = $this->cleanText($this->firstPresent($payload, array('Alias', 'alias')));
        if ($alias !== '' && $this->fieldExistsSafe('finance_gl_account_groups', 'alias')) {
            $row['alias'] = $alias;
        }

        return $row;
    }

    private function validateLedgerGroupRow(array $row, int $id): array
    {
        if (trim((string) ($row['group_name'] ?? '')) === '') {
            return array('success' => false, 'message' => 'Group Name is required.', 'row' => array());
        }
        if (!in_array(strtolower((string) ($row['account_type'] ?? '')), array('asset', 'liability', 'equity', 'income', 'expense'), true)) {
            return array('success' => false, 'message' => 'Account Type must be Asset, Liability, Equity, Income, or Expense.', 'row' => array());
        }

        $db = $this->financeDb();
        $companyId = (int) $row['company_id'];

        if ($id > 0 && $this->fieldExistsSafe('finance_gl_account_groups', 'is_system')) {
            $existing = $db->table('finance_gl_account_groups')
                ->where('id', $id)
                ->where('company_id', $companyId)
                ->where('deleted_at', null)
                ->get()
                ->getRowArray();
            if ($existing && (int) ($existing['is_system'] ?? 0) === 1) {
                $origName = trim((string) ($existing['group_name'] ?? ''));
                $newName = trim((string) ($row['group_name'] ?? ''));
                if ($origName !== '' && strcasecmp($origName, $newName) !== 0) {
                    return array('success' => false, 'message' => 'System-defined group names cannot be renamed.', 'row' => array());
                }
            }
        }

        $parentGroup = trim((string) ($row['parent_group'] ?? ''));
        $parentGroupId = (int) ($row['parent_group_id'] ?? 0);
        if ($parentGroup !== '' || $parentGroupId > 0) {
            if ($parentGroup !== '' && strcasecmp($parentGroup, (string) $row['group_name']) === 0) {
                return array('success' => false, 'message' => 'A group cannot be its own parent.', 'row' => array());
            }
            if ($parentGroupId > 0 && $id > 0 && $parentGroupId === $id) {
                return array('success' => false, 'message' => 'A group cannot be its own parent.', 'row' => array());
            }

            $parent = null;
            if ($parentGroupId > 0) {
                $parent = $db->table('finance_gl_account_groups')
                    ->where('company_id', $companyId)
                    ->where('id', $parentGroupId)
                    ->where('deleted_at', null)
                    ->get()
                    ->getRowArray();
            }
            if (!$parent && $parentGroup !== '') {
                $parent = $db->table('finance_gl_account_groups')
                    ->where('company_id', $companyId)
                    ->where('group_name', $parentGroup)
                    ->where('deleted_at', null)
                    ->get()
                    ->getRowArray();
            }
            if (!$parent) {
                return array('success' => false, 'message' => 'Parent group not found: ' . ($parentGroup !== '' ? $parentGroup : '#' . $parentGroupId), 'row' => array());
            }

            if ($this->wouldCreateCircularGroupParent($companyId, $id, (string) $row['group_name'], (string) ($parent['group_name'] ?? $parentGroup), (int) ($parent['id'] ?? 0))) {
                return array('success' => false, 'message' => 'Circular parent relationship is not allowed.', 'row' => array());
            }
        }

        $nameBuilder = $db->table('finance_gl_account_groups')
            ->where('company_id', $companyId)
            ->where('group_name', (string) $row['group_name'])
            ->where('deleted_at', null);
        if ($id > 0) {
            $nameBuilder->where('id !=', $id);
        }
        if ((int) $nameBuilder->countAllResults() > 0) {
            return array('success' => false, 'message' => 'This ledger group already exists.', 'row' => array());
        }

        $codeBuilder = $db->table('finance_gl_account_groups')
            ->where('company_id', $companyId)
            ->where('group_code', (string) $row['group_code'])
            ->where('deleted_at', null);
        if ($id > 0) {
            $codeBuilder->where('id !=', $id);
        }
        if ((int) $codeBuilder->countAllResults() > 0) {
            return array('success' => false, 'message' => 'This ledger group code already exists.', 'row' => array());
        }

        return array('success' => true, 'message' => 'Valid', 'row' => array());
    }

    private function wouldCreateCircularGroupParent(int $companyId, int $groupId, string $groupName, string $parentName, int $parentId = 0): bool
    {
        $db = $this->financeDb();
        $visited = array();
        $currentId = $parentId;
        $currentName = $parentName;
        $guard = 0;
        $useId = $db->fieldExists('parent_group_id', 'finance_gl_account_groups');

        while (($useId ? $currentId > 0 : $currentName !== '') && $guard < 50) {
            $key = $useId ? ('id:' . $currentId) : strtolower($currentName);
            if (isset($visited[$key])) {
                return true;
            }
            $visited[$key] = true;

            if ($groupId > 0 && $currentId === $groupId) {
                return true;
            }
            if ($groupName !== '' && strcasecmp($currentName, $groupName) === 0) {
                return true;
            }

            $builder = $db->table('finance_gl_account_groups')
                ->select('id, group_name, parent_group, parent_group_id')
                ->where('company_id', $companyId)
                ->where('deleted_at', null);
            if ($useId && $currentId > 0) {
                $builder->where('id', $currentId);
            } else {
                $builder->where('group_name', $currentName);
            }
            $row = $builder->get()->getRowArray();
            if (!$row) {
                return false;
            }
            if ($groupId > 0 && (int) ($row['id'] ?? 0) === $groupId) {
                return true;
            }

            $currentId = (int) ($row['parent_group_id'] ?? 0);
            $currentName = trim((string) ($row['parent_group'] ?? ''));
            if ($useId && $currentId <= 0 && $currentName !== '') {
                $parent = $db->table('finance_gl_account_groups')
                    ->select('id')
                    ->where('company_id', $companyId)
                    ->where('group_name', $currentName)
                    ->where('deleted_at', null)
                    ->get()
                    ->getRowArray();
                $currentId = (int) ($parent['id'] ?? 0);
            }
            $guard++;
        }

        return false;
    }

    private function statementTypeFromAccountType(string $accountType): string
    {
        $accountType = strtolower(trim($accountType));
        if (in_array($accountType, array('income', 'expense'), true)) {
            return 'profit_and_loss';
        }
        return 'balance_sheet';
    }

    private function fieldExistsSafe(string $table, string $column): bool
    {
        try {
            $db = $this->financeDb();
            if (method_exists($db, 'resetDataCache')) {
                // Avoid stale false after additive ALTER TABLE in same request.
                // Only reset when probing newly added finance columns.
            }
            return $db->fieldExists($column, $table);
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function mapChartToDb(array $payload, int $companyId, int $userId): array
    {
        $this->ensureChartAccountExtraColumns();

        $branchId = $this->positiveInt($payload['branch_id'] ?? ($payload['_branch_id'] ?? 0));
        if ($branchId <= 0) {
            $branchId = $this->getDefaultBranchId($companyId);
        }

        $accountName = $this->cleanText($this->firstPresent($payload, array('Account Name', 'Name', 'Ledger Name', 'Ledger', 'account_name', 'Short Name', 'short_name')));
        $shortName = $this->cleanText($this->firstPresent($payload, array('Short Name', 'short_name')));
        $description = $this->cleanText($this->firstPresent($payload, array('Description', 'description')));
        $parentAccount = $this->cleanText($this->firstPresent($payload, array('Parent Account', 'Group Name', 'Group', 'Under', 'parent_account', 'group_name', 'Ledger Group')));
        $groupId = $this->positiveInt($payload['group_id'] ?? ($payload['Group ID'] ?? 0));
        $accountTypeInput = strtolower($this->cleanText($this->firstPresent($payload, array('Account Type', 'Type', 'account_type'))));

        $db = $this->financeDb();
        if ($groupId > 0 && $db->tableExists('finance_gl_account_groups')) {
            $group = $db->table('finance_gl_account_groups')
                ->where('company_id', $companyId)
                ->where('id', $groupId)
                ->where('deleted_at', null)
                ->get(1)
                ->getRowArray();
            if ($group) {
                $parentAccount = (string) ($group['group_name'] ?? $parentAccount);
            }
        } elseif ($parentAccount !== '' && $db->tableExists('finance_gl_account_groups')) {
            $group = $db->table('finance_gl_account_groups')
                ->where('company_id', $companyId)
                ->where('group_name', $parentAccount)
                ->where('deleted_at', null)
                ->orderBy('id', 'ASC')
                ->get(1)
                ->getRowArray();
            if ($group) {
                $groupId = (int) ($group['id'] ?? 0);
            }
        }

        if ($groupId <= 0 && $parentAccount === '') {
            return array('success' => false, 'message' => 'Ledger Group is required. Account Type is derived from the group hierarchy.');
        }

        $hierarchy = new \App\Services\finance\FinanceLedgerGroupHierarchyService($db);
        $resolved = $hierarchy->resolveAccountType($companyId, $groupId, $parentAccount);
        if (empty($resolved['success'])) {
            return array('success' => false, 'message' => (string) ($resolved['message'] ?? 'Unable to derive Account Type from Ledger Group.'));
        }

        $groupId = (int) ($resolved['group_id'] ?: $groupId);
        $accountType = strtolower((string) $resolved['account_type']);
        if ($accountTypeInput !== '' && $accountTypeInput !== $accountType) {
            return array(
                'success' => false,
                'message' => 'Account Type "' . $accountTypeInput . '" contradicts Ledger Group hierarchy (derived: "' . $accountType . '"). Account Type is read-only and must match the group.',
            );
        }

        if ($parentAccount === '' && $groupId > 0) {
            $g = $db->table('finance_gl_account_groups')->where('id', $groupId)->get(1)->getRowArray();
            $parentAccount = (string) ($g['group_name'] ?? '');
        }

        $accountCode = $this->cleanText($this->firstPresent($payload, array('Account Code', 'Code', 'Ledger Code', 'account_code')));
        if ($accountCode === '') {
            $accountCode = $this->generateAccountCode($companyId, $accountType, $accountName);
        }

        $openingRaw = $this->firstPresent($payload, array('Opening Balance', 'Opening Amount', 'Ledger - Opening Balance', 'Ledger Opening Balance', 'Opening', 'opening_balance'));
        $openingDebit = $this->numberValue($this->firstPresent($payload, array('Opening Debit', 'opening_debit', 'Debit Opening')));
        $openingCredit = $this->numberValue($this->firstPresent($payload, array('Opening Credit', 'opening_credit', 'Credit Opening')));
        $opening = $this->numberValue($openingRaw);
        $drCr = strtolower($this->cleanText($this->firstPresent($payload, array('Opening Type', 'Opening Dr/Cr', 'Ledger Opening Balance - Dr/Cr', 'Dr/Cr', 'Debit/Credit', 'opening_side'))));
        if ($openingDebit > 0 || $openingCredit > 0) {
            $opening = round($openingDebit - $openingCredit, 2);
            $drCr = $openingDebit >= $openingCredit ? 'debit' : 'credit';
        } else {
            if ($opening > 0 && in_array($drCr, array('cr', 'credit'), true)) {
                $opening = -1 * abs($opening);
            } elseif ($opening > 0 && in_array($drCr, array('dr', 'debit'), true)) {
                $opening = abs($opening);
            }
            if ($opening > 0 && $drCr === '' && in_array($accountType, array('liability', 'equity', 'income'), true)) {
                $opening = -1 * abs($opening);
                $drCr = 'credit';
            }
            if ($opening > 0 && $drCr === '' && in_array($accountType, array('asset', 'expense'), true)) {
                $drCr = 'debit';
            }
        }

        $ledgerRole = strtolower($this->cleanText($this->firstPresent($payload, array(
            'Ledger Role', 'ledger_role', 'Control Account Type', 'control_account_type', 'Role', 'Mark As', 'mark_as', 'ledger_type', 'Ledger Type',
        ))));
        $allowedRoles = array('bank', 'cash', 'customer', 'vendor', 'tax', 'expense', 'income', 'asset', 'liability', 'general');
        if ($ledgerRole === '' || $ledgerRole === 'general' || !in_array($ledgerRole, $allowedRoles, true)) {
            $ledgerRole = $this->inferLedgerRole($accountType, $parentAccount, $accountName);
        }

        $postingAllowed = 1;
        if (array_key_exists('posting_allowed', $payload) || array_key_exists('Posting Allowed', $payload) || array_key_exists('posting_permission', $payload) || array_key_exists('Allow Posting', $payload)) {
            $postingRaw = $payload['posting_allowed'] ?? ($payload['Posting Allowed'] ?? ($payload['posting_permission'] ?? ($payload['Allow Posting'] ?? 1)));
            if (is_bool($postingRaw)) {
                $postingAllowed = $postingRaw ? 1 : 0;
            } else {
                $postingAllowed = in_array(strtolower(trim((string) $postingRaw)), array('1', 'true', 'yes', 'on', 'allowed', 'active'), true) ? 1 : 0;
            }
        }

        $manualPostingAllowed = 1;
        if (array_key_exists('Manual Posting Allowed', $payload) || array_key_exists('manual_posting_allowed', $payload)) {
            $raw = $payload['Manual Posting Allowed'] ?? $payload['manual_posting_allowed'];
            $manualPostingAllowed = in_array(strtolower(trim((string) $raw)), array('1', 'true', 'yes', 'on', 'allowed', 'active'), true) ? 1 : 0;
        }

        $costCentre = $this->cleanText($this->firstPresent($payload, array('Cost Centre', 'Cost Center', 'cost_centre', 'cost_center')));
        $bankName = $this->cleanText($this->firstPresent($payload, array('Bank Name', 'bank_name')));
        $accountHolderName = $this->cleanText($this->firstPresent($payload, array('Account Holder', 'Account Holder Name', 'account_holder_name', 'account_holder')));
        $accountNumber = $this->cleanText($this->firstPresent($payload, array('Account Number', 'account_number', 'Masked Account Number', 'bank_account_number')));
        $ifscCode = strtoupper($this->cleanText($this->firstPresent($payload, array('IFSC', 'IFSC Code', 'ifsc_code', 'ifsc'))));
        $bankBranch = $this->cleanText($this->firstPresent($payload, array('Bank Branch', 'bank_branch', 'Branch Name', 'branch_name')));
        $status = strtolower($this->cleanText($this->firstPresent($payload, array('Status', 'status'), 'active')));
        if (!in_array($status, array('active', 'inactive', 'blocked'), true)) {
            if ($status === 'review') {
                $status = 'active';
            } else {
                $status = 'active';
            }
        }

        $row = array(
            'company_id' => $companyId,
            'branch_id' => $branchId > 0 ? $branchId : null,
            'account_code' => $accountCode,
            'account_name' => $accountName !== '' ? $accountName : $shortName,
            'account_type' => $accountType,
            'parent_account' => $parentAccount,
            'opening_balance' => $opening,
            'status' => $status,
        );

        if ($this->fieldExistsSafe('finance_gl_accounts', 'group_id')) {
            $row['group_id'] = $groupId > 0 ? $groupId : null;
        }
        if ($this->fieldExistsSafe('finance_gl_accounts', 'short_name')) {
            $row['short_name'] = $shortName !== '' ? $shortName : null;
        }
        if ($this->fieldExistsSafe('finance_gl_accounts', 'description')) {
            $row['description'] = $description !== '' ? $description : null;
        }
        if ($this->fieldExistsSafe('finance_gl_accounts', 'ledger_role')) {
            $row['ledger_role'] = $ledgerRole;
        }
        if ($this->fieldExistsSafe('finance_gl_accounts', 'control_account_type')) {
            $row['control_account_type'] = $ledgerRole !== 'general' ? $ledgerRole : null;
        }
        if ($this->fieldExistsSafe('finance_gl_accounts', 'posting_allowed')) {
            $row['posting_allowed'] = $postingAllowed;
        }
        if ($this->fieldExistsSafe('finance_gl_accounts', 'manual_posting_allowed')) {
            $row['manual_posting_allowed'] = $manualPostingAllowed;
        }
        if ($this->fieldExistsSafe('finance_gl_accounts', 'normal_balance')) {
            $row['normal_balance'] = in_array($accountType, array('liability', 'equity', 'income'), true) ? 'credit' : 'debit';
        }
        if ($this->fieldExistsSafe('finance_gl_accounts', 'cost_centre')) {
            $row['cost_centre'] = $costCentre !== '' ? $costCentre : null;
        }
        if ($this->fieldExistsSafe('finance_gl_accounts', 'bank_name')) {
            $row['bank_name'] = $bankName !== '' ? $bankName : null;
        }
        if ($this->fieldExistsSafe('finance_gl_accounts', 'account_holder_name')) {
            $row['account_holder_name'] = $accountHolderName !== '' ? $accountHolderName : null;
        }
        if ($this->fieldExistsSafe('finance_gl_accounts', 'account_number')) {
            $row['account_number'] = $accountNumber !== '' ? $accountNumber : null;
        }
        if ($this->fieldExistsSafe('finance_gl_accounts', 'ifsc_code')) {
            $row['ifsc_code'] = $ifscCode !== '' ? $ifscCode : null;
        }
        if ($this->fieldExistsSafe('finance_gl_accounts', 'bank_branch')) {
            $row['bank_branch'] = $bankBranch !== '' ? $bankBranch : null;
        }
        if ($this->fieldExistsSafe('finance_gl_accounts', 'opening_side')) {
            if ($opening > 0) {
                $row['opening_side'] = 'debit';
            } elseif ($opening < 0) {
                $row['opening_side'] = 'credit';
            } else {
                $row['opening_side'] = in_array($drCr, array('cr', 'credit'), true) ? 'credit' : (in_array($drCr, array('dr', 'debit'), true) ? 'debit' : null);
            }
        }

        $extraMap = array(
            'alias' => $this->cleanText($this->firstPresent($payload, array('Alias', 'alias'))),
            'gstin' => strtoupper($this->cleanText($this->firstPresent($payload, array('GSTIN', 'gstin')))),
            'pan' => strtoupper($this->cleanText($this->firstPresent($payload, array('PAN', 'pan')))),
            'party_address' => $this->cleanText($this->firstPresent($payload, array('Address', 'address', 'party_address'))),
            'party_state' => $this->cleanText($this->firstPresent($payload, array('State', 'state', 'party_state'))),
            'credit_days' => $this->positiveInt($payload['credit_days'] ?? ($payload['Credit Period'] ?? ($payload['Default credit period'] ?? 0))),
            'bill_wise_enabled' => in_array(strtolower((string) ($payload['bill_wise_enabled'] ?? ($payload['Maintain balances bill-by-bill'] ?? ''))), array('1', 'yes', 'true', 'on'), true) ? 1 : 0,
            'tax_type' => $this->cleanText($this->firstPresent($payload, array('Tax Type', 'tax_type'))),
            'gst_component' => $this->cleanText($this->firstPresent($payload, array('GST Component', 'gst_component'))),
            'tax_rate' => $this->numberValue($this->firstPresent($payload, array('Rate', 'tax_rate', 'gst_rate'))),
            'tax_direction' => $this->cleanText($this->firstPresent($payload, array('Input/Output', 'tax_direction'))),
            'reconciliation_enabled' => ($ledgerRole === 'bank' || $ledgerRole === 'cash') ? 1 : 0,
        );
        foreach ($extraMap as $col => $val) {
            if ($this->fieldExistsSafe('finance_gl_accounts', $col)) {
                if ($col === 'credit_days' || $col === 'bill_wise_enabled' || $col === 'reconciliation_enabled' || $col === 'tax_rate') {
                    $row[$col] = $val;
                } elseif ($val !== '' && $val !== null) {
                    $row[$col] = $val;
                }
            }
        }

        return array('success' => true, 'row' => $row, 'message' => 'Mapped');
    }

    private function inferLedgerRole(string $accountType, string $groupName, string $accountName): string
    {
        $text = strtolower($groupName . ' ' . $accountName);
        if (strpos($text, 'bank') !== false) {
            return 'bank';
        }
        if (strpos($text, 'cash') !== false) {
            return 'cash';
        }
        if (strpos($text, 'receivable') !== false || strpos($text, 'debtor') !== false || strpos($text, 'customer') !== false) {
            return 'customer';
        }
        if (strpos($text, 'payable') !== false || strpos($text, 'creditor') !== false || strpos($text, 'vendor') !== false) {
            return 'vendor';
        }
        if (strpos($text, 'tax') !== false || strpos($text, 'gst') !== false || strpos($text, 'tds') !== false) {
            return 'tax';
        }
        if (in_array($accountType, array('expense', 'income', 'asset', 'liability'), true)) {
            return $accountType;
        }
        return 'general';
    }

    private function ensureChartAccountExtraColumns(): void
    {
        try {
            $db = $this->financeDb();
            if (!$db->tableExists('finance_gl_accounts')) {
                return;
            }
            $altered = false;
            if (!$db->fieldExists('ledger_role', 'finance_gl_accounts')) {
                $db->query("ALTER TABLE `finance_gl_accounts` ADD COLUMN `ledger_role` VARCHAR(40) NOT NULL DEFAULT 'general' AFTER `account_type`");
                $altered = true;
            }
            if (!$db->fieldExists('posting_allowed', 'finance_gl_accounts')) {
                $db->query("ALTER TABLE `finance_gl_accounts` ADD COLUMN `posting_allowed` TINYINT(1) NOT NULL DEFAULT 1 AFTER `opening_balance`");
                $altered = true;
            }
            if (!$db->fieldExists('cost_centre', 'finance_gl_accounts')) {
                $db->query("ALTER TABLE `finance_gl_accounts` ADD COLUMN `cost_centre` VARCHAR(100) NULL AFTER `branch_id`");
                $altered = true;
            }
            if (!$db->fieldExists('opening_side', 'finance_gl_accounts')) {
                $db->query("ALTER TABLE `finance_gl_accounts` ADD COLUMN `opening_side` VARCHAR(10) NULL AFTER `opening_balance`");
                $altered = true;
            }
            if (!$db->fieldExists('bank_name', 'finance_gl_accounts')) {
                $db->query("ALTER TABLE `finance_gl_accounts` ADD COLUMN `bank_name` VARCHAR(120) NULL AFTER `cost_centre`");
                $altered = true;
            }
            if (!$db->fieldExists('account_number', 'finance_gl_accounts')) {
                $db->query("ALTER TABLE `finance_gl_accounts` ADD COLUMN `account_number` VARCHAR(60) NULL AFTER `bank_name`");
                $altered = true;
            }
            if (!$db->fieldExists('ifsc_code', 'finance_gl_accounts')) {
                $db->query("ALTER TABLE `finance_gl_accounts` ADD COLUMN `ifsc_code` VARCHAR(20) NULL AFTER `account_number`");
                $altered = true;
            }
            if (!$db->fieldExists('bank_branch', 'finance_gl_accounts')) {
                $db->query("ALTER TABLE `finance_gl_accounts` ADD COLUMN `bank_branch` VARCHAR(120) NULL AFTER `ifsc_code`");
                $altered = true;
            }
            if (!$db->fieldExists('account_holder_name', 'finance_gl_accounts')) {
                $db->query("ALTER TABLE `finance_gl_accounts` ADD COLUMN `account_holder_name` VARCHAR(180) NULL AFTER `bank_name`");
                $altered = true;
            }
            if (!$db->fieldExists('group_id', 'finance_gl_accounts')) {
                $db->query("ALTER TABLE `finance_gl_accounts` ADD COLUMN `group_id` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `parent_account`");
                $db->query("ALTER TABLE `finance_gl_accounts` ADD KEY `idx_fin_gl_group_id` (`company_id`, `group_id`)");
                $altered = true;
            }
            $extraCols = array(
                'short_name' => "ALTER TABLE `finance_gl_accounts` ADD COLUMN `short_name` VARCHAR(80) NULL DEFAULT NULL AFTER `account_name`",
                'description' => "ALTER TABLE `finance_gl_accounts` ADD COLUMN `description` VARCHAR(500) NULL DEFAULT NULL AFTER `short_name`",
                'control_account_type' => "ALTER TABLE `finance_gl_accounts` ADD COLUMN `control_account_type` VARCHAR(40) NULL DEFAULT NULL AFTER `ledger_role`",
                'manual_posting_allowed' => "ALTER TABLE `finance_gl_accounts` ADD COLUMN `manual_posting_allowed` TINYINT(1) NOT NULL DEFAULT 1 AFTER `posting_allowed`",
                'open_item_management' => "ALTER TABLE `finance_gl_accounts` ADD COLUMN `open_item_management` TINYINT(1) NOT NULL DEFAULT 0 AFTER `manual_posting_allowed`",
                'reconciliation_enabled' => "ALTER TABLE `finance_gl_accounts` ADD COLUMN `reconciliation_enabled` TINYINT(1) NOT NULL DEFAULT 0 AFTER `open_item_management`",
                'normal_balance' => "ALTER TABLE `finance_gl_accounts` ADD COLUMN `normal_balance` VARCHAR(10) NULL DEFAULT NULL AFTER `account_type`",
                'account_currency' => "ALTER TABLE `finance_gl_accounts` ADD COLUMN `account_currency` VARCHAR(12) NULL DEFAULT 'INR' AFTER `normal_balance`",
                'branch_scope' => "ALTER TABLE `finance_gl_accounts` ADD COLUMN `branch_scope` VARCHAR(40) NULL DEFAULT 'company' AFTER `branch_id`",
                'effective_from' => "ALTER TABLE `finance_gl_accounts` ADD COLUMN `effective_from` DATE NULL DEFAULT NULL AFTER `status`",
                'effective_to' => "ALTER TABLE `finance_gl_accounts` ADD COLUMN `effective_to` DATE NULL DEFAULT NULL AFTER `effective_from`",
                'opening_voucher_id' => "ALTER TABLE `finance_gl_accounts` ADD COLUMN `opening_voucher_id` INT UNSIGNED NULL DEFAULT NULL AFTER `opening_side`",
                'opening_voucher_no' => "ALTER TABLE `finance_gl_accounts` ADD COLUMN `opening_voucher_no` VARCHAR(60) NULL DEFAULT NULL AFTER `opening_voucher_id`",
            );
            foreach ($extraCols as $col => $sql) {
                if (!$db->fieldExists($col, 'finance_gl_accounts')) {
                    $db->query($sql);
                    $altered = true;
                }
            }
            if ($altered && method_exists($db, 'resetDataCache')) {
                $db->resetDataCache();
            }
        } catch (\Throwable $e) {
            log_message('error', 'Finance GL account column ensure failed: ' . $e->getMessage());
        }
    }

    private function importRowHasAccountName(array $row): bool
    {
        return trim((string) $this->firstPresent($row, array('Account Name', 'Name', 'Ledger Name', 'Ledger', 'account_name'))) !== '';
    }

    private function firstPresent(array $payload, array $keys, string $default = ''): string
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $payload) && trim((string) $payload[$key]) !== '') {
                return (string) $payload[$key];
            }
        }
        return $default;
    }

    private function inferAccountTypeFromGroup(string $groupName, string $accountName = ''): string
    {
        $text = strtolower($groupName . ' ' . $accountName);
        if (strpos($text, 'sundry debtor') !== false || strpos($text, 'bank') !== false || strpos($text, 'cash') !== false || strpos($text, 'asset') !== false || strpos($text, 'receivable') !== false) {
            return 'asset';
        }
        if (strpos($text, 'sundry creditor') !== false || strpos($text, 'duties') !== false || strpos($text, 'tax') !== false || strpos($text, 'liabil') !== false || strpos($text, 'payable') !== false) {
            return 'liability';
        }
        if (strpos($text, 'capital') !== false || strpos($text, 'equity') !== false) {
            return 'equity';
        }
        if (strpos($text, 'sales') !== false || strpos($text, 'income') !== false || strpos($text, 'revenue') !== false) {
            return 'income';
        }
        if (strpos($text, 'purchase') !== false || strpos($text, 'expense') !== false || strpos($text, 'charges') !== false || strpos($text, 'discount') !== false) {
            return 'expense';
        }
        return 'asset';
    }

    private function generateAccountCode(int $companyId, string $accountType, string $accountName): string
    {
        $prefixMap = array(
            'asset' => 'AST',
            'liability' => 'LIA',
            'equity' => 'EQY',
            'income' => 'INC',
            'expense' => 'EXP',
        );
        $prefix = $prefixMap[strtolower($accountType)] ?? 'GL';
        $hash = strtoupper(substr(preg_replace('/[^A-Fa-f0-9]/', '', sha1($companyId . '|' . $accountName . '|' . microtime(true))), 0, 6));
        return $prefix . '-' . $hash;
    }

    private function validateChartRow(array $row, int $id): array
    {
        $this->ensureChartAccountExtraColumns();

        if (trim((string) ($row['account_code'] ?? '')) === '') {
            return array('success' => false, 'message' => 'Account Code is required.', 'row' => array());
        }
        if (trim((string) ($row['account_name'] ?? '')) === '') {
            return array('success' => false, 'message' => 'Account Name is required.', 'row' => array());
        }
        if (!in_array(strtolower((string) ($row['account_type'] ?? '')), array('asset', 'liability', 'equity', 'income', 'expense'), true)) {
            return array('success' => false, 'message' => 'Account Type must be Asset, Liability, Equity, Income, or Expense.', 'row' => array());
        }

        $db = $this->financeDb();
        $parent = trim((string) ($row['parent_account'] ?? ''));
        if ($parent !== '' && $db->tableExists('finance_gl_account_groups')) {
            $parentExists = (int) $db->table('finance_gl_account_groups')
                ->where('company_id', (int) $row['company_id'])
                ->where('group_name', $parent)
                ->where('deleted_at', null)
                ->countAllResults();
            if ($parentExists <= 0) {
                return array('success' => false, 'message' => 'Ledger group not found: ' . $parent, 'row' => array());
            }
        }

        if (isset($row['ledger_role'])) {
            $allowedRoles = array('bank', 'cash', 'customer', 'vendor', 'tax', 'expense', 'income', 'asset', 'liability', 'general');
            if (!in_array(strtolower((string) $row['ledger_role']), $allowedRoles, true)) {
                return array('success' => false, 'message' => 'Invalid ledger role.', 'row' => array());
            }
        }

        $builder = $db->table('finance_gl_accounts')
            ->where('company_id', (int) $row['company_id'])
            ->where('account_code', (string) $row['account_code'])
            ->where('deleted_at', null);
        if ($id > 0) {
            $builder->where('id !=', $id);
        }
        if ((int) $builder->countAllResults() > 0) {
            return array('success' => false, 'message' => 'This account code already exists.', 'row' => array());
        }

        return array('success' => true, 'message' => 'Valid', 'row' => array());
    }

    private function ledgerGroupRowToUi(array $row): array
    {
        $accountType = strtolower((string) ($row['account_type'] ?? ''));
        $statement = strtolower((string) ($row['statement_type'] ?? ''));
        if ($statement === '') {
            $statement = in_array($accountType, array('income', 'expense'), true) ? 'profit_and_loss' : 'balance_sheet';
        }

        return array(
            'id' => (int) ($row['id'] ?? 0),
            '_id' => (int) ($row['id'] ?? 0),
            '_company_id' => (int) ($row['company_id'] ?? 0),
            '_branch_id' => !empty($row['branch_id']) ? (int) $row['branch_id'] : 0,
            '_date' => substr((string) ($row['created_at'] ?? date('Y-m-d')), 0, 10),
            'Group Code' => (string) ($row['group_code'] ?? ''),
            'Group Name' => (string) ($row['group_name'] ?? ''),
            'Account Type' => $this->displayStatus((string) ($row['account_type'] ?? '')),
            'Parent Group' => (string) ($row['parent_group'] ?? ''),
            'Description' => (string) ($row['description'] ?? ''),
            'Status' => $this->displayStatus((string) ($row['status'] ?? '')),
            'group_code' => (string) ($row['group_code'] ?? ''),
            'group_name' => (string) ($row['group_name'] ?? ''),
            'account_type' => $accountType,
            'account_nature' => $accountType,
            'statement_type' => $statement,
            'parent_group' => (string) ($row['parent_group'] ?? ''),
            'parent_group_id' => (int) ($row['parent_group_id'] ?? 0),
            'description' => (string) ($row['description'] ?? ''),
            'status' => strtolower((string) ($row['status'] ?? 'active')),
            'is_system' => (int) ($row['is_system'] ?? 0),
            'sort_order' => (int) ($row['sort_order'] ?? 0),
        );
    }

    private function chartRowToUi(array $row): array
    {
        $opening = (float) ($row['opening_balance'] ?? 0);
        $openingDebit = $opening > 0 ? $opening : 0.0;
        $openingCredit = $opening < 0 ? abs($opening) : 0.0;

        return array(
            'id' => (int) ($row['id'] ?? 0),
            '_id' => (int) ($row['id'] ?? 0),
            '_company_id' => (int) ($row['company_id'] ?? 0),
            '_branch_id' => !empty($row['branch_id']) ? (int) $row['branch_id'] : 0,
            '_date' => substr((string) ($row['created_at'] ?? date('Y-m-d')), 0, 10),
            'Account Code' => (string) ($row['account_code'] ?? ''),
            'Account Name' => (string) ($row['account_name'] ?? ''),
            'Account Type' => $this->displayStatus((string) ($row['account_type'] ?? '')),
            'Parent Account' => (string) ($row['parent_account'] ?? ''),
            'Group Name' => (string) ($row['parent_account'] ?? ''),
            'Short Name' => (string) ($row['short_name'] ?? ''),
            'Description' => (string) ($row['description'] ?? ''),
            'Ledger Role' => $this->displayStatus((string) ($row['ledger_role'] ?? 'general')),
            'Posting Allowed' => ((int) ($row['posting_allowed'] ?? 1) === 1) ? 'Yes' : 'No',
            'Manual Posting Allowed' => ((int) ($row['manual_posting_allowed'] ?? 1) === 1) ? 'Yes' : 'No',
            'Opening Type' => $this->displayStatus((string) ($row['opening_side'] ?? ($opening > 0 ? 'debit' : ($opening < 0 ? 'credit' : '')))),
            'Opening Balance' => abs($opening),
            'Opening Voucher' => (string) ($row['opening_voucher_no'] ?? ''),
            'Status' => $this->displayStatus((string) ($row['status'] ?? '')),
            'account_code' => (string) ($row['account_code'] ?? ''),
            'account_name' => (string) ($row['account_name'] ?? ''),
            'account_type' => strtolower((string) ($row['account_type'] ?? '')),
            'group_name' => (string) ($row['parent_account'] ?? ''),
            'parent_account' => (string) ($row['parent_account'] ?? ''),
            'group_id' => (int) ($row['group_id'] ?? 0),
            'short_name' => (string) ($row['short_name'] ?? ''),
            'description' => (string) ($row['description'] ?? ''),
            'opening_balance' => $opening,
            'opening_debit' => $openingDebit,
            'opening_credit' => $openingCredit,
            'opening_side' => (string) ($row['opening_side'] ?? ($opening > 0 ? 'debit' : ($opening < 0 ? 'credit' : ''))),
            'opening_voucher_id' => (int) ($row['opening_voucher_id'] ?? 0),
            'opening_voucher_no' => (string) ($row['opening_voucher_no'] ?? ''),
            'ledger_role' => strtolower((string) ($row['ledger_role'] ?? 'general')),
            'posting_allowed' => (int) ($row['posting_allowed'] ?? 1),
            'manual_posting_allowed' => (int) ($row['manual_posting_allowed'] ?? 1),
            'cost_centre' => (string) ($row['cost_centre'] ?? ''),
            'bank_name' => (string) ($row['bank_name'] ?? ''),
            'account_holder_name' => (string) ($row['account_holder_name'] ?? ''),
            'account_number' => (string) ($row['account_number'] ?? ''),
            'account_number_masked' => $this->maskAccountNumber((string) ($row['account_number'] ?? '')),
            'ifsc_code' => (string) ($row['ifsc_code'] ?? ''),
            'bank_branch' => (string) ($row['bank_branch'] ?? ''),
            'branch_id' => !empty($row['branch_id']) ? (int) $row['branch_id'] : null,
            'status' => strtolower((string) ($row['status'] ?? 'active')),
        );
    }

    private function maskAccountNumber(string $number): string
    {
        $number = preg_replace('/\s+/', '', $number);
        if ($number === '') {
            return '';
        }
        $len = strlen($number);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }
        return str_repeat('*', max(0, $len - 4)) . substr($number, -4);
    }

    private function ledgerRowToUi(array $row): array
    {
        return array(
            'id' => (int) ($row['id'] ?? 0),
            '_id' => (int) ($row['id'] ?? 0),
            '_company_id' => (int) ($row['company_id'] ?? 0),
            '_branch_id' => !empty($row['branch_id']) ? (int) $row['branch_id'] : 0,
            '_voucher_id' => !empty($row['voucher_id']) ? (int) $row['voucher_id'] : 0,
            '_account_id' => !empty($row['account_id']) ? (int) $row['account_id'] : 0,
            '_date' => (string) ($row['ledger_date'] ?? ''),
            'Date' => (string) ($row['ledger_date'] ?? ''),
            'Voucher No' => (string) ($row['voucher_no'] ?? ''),
            'Account Code' => (string) ($row['account_code'] ?? ''),
            'Account Name' => (string) ($row['account_name'] ?? ''),
            'Group' => trim((string) ($row['account_group'] ?? '')) !== '' ? (string) $row['account_group'] : '—',
            'Particulars' => (string) ($row['particulars'] ?? ''),
            'Debit' => (float) ($row['debit'] ?? 0),
            'Credit' => (float) ($row['credit'] ?? 0),
            'Balance Impact' => (float) ($row['balance'] ?? 0),
            'Source' => trim((string) ($row['source_module'] ?? '')) !== '' ? (string) ($row['source_module'] ?? '') : 'Finance Voucher',
            'Status' => $this->displayStatus((string) ($row['status'] ?? '')),
        );
    }

    private function emptyResult(int $perPage): array
    {
        return array('rows' => array(), 'pagination' => array('page' => 1, 'per_page' => $perPage, 'total' => 0, 'total_pages' => 1));
    }

    private function result(array $rows, int $page, int $perPage, int $total): array
    {
        return array(
            'rows' => $rows,
            'pagination' => array('page' => $page, 'per_page' => $perPage, 'total' => $total, 'total_pages' => max(1, (int) ceil($total / $perPage))),
        );
    }

    private function normalizePage(int $page, int $perPage, int $total): int
    {
        $totalPages = max(1, (int) ceil($total / $perPage));
        return min(max(1, $page), $totalPages);
    }

    private function getDiagnostics(int $companyId, array $filters): array
    {
        $db = $this->financeDb();
        $tables = array();
        $totalForCompany = 0;
        $totalAllCompanies = 0;

        foreach ($this->diagnosticTables() as $key => $table) {
            $exists = false;
            $companyCount = 0;
            $allCount = 0;
            try {
                $exists = $db->tableExists($table);
                if ($exists) {
                    $companyBuilder = $db->table($table)->where('company_id', $companyId);
                    if ($table !== 'finance_vouchers') {
                        $companyBuilder->where('deleted_at', null);
                    }
                    $companyCount = (int) $companyBuilder->countAllResults();

                    $allBuilder = $db->table($table);
                    if ($table !== 'finance_vouchers') {
                        $allBuilder->where('deleted_at', null);
                    }
                    $allCount = (int) $allBuilder->countAllResults();
                }
            } catch (\Throwable $e) {
                log_message('error', 'Finance GL diagnostics failed for ' . $table . ': ' . $e->getMessage());
            }

            $tables[$key] = array('table' => $table, 'exists' => $exists ? 1 : 0, 'company_count' => $companyCount, 'all_count' => $allCount);
            $totalForCompany += $companyCount;
            $totalAllCompanies += $allCount;
        }

        return array('company_id' => $companyId, 'total_for_company' => $totalForCompany, 'total_all_companies' => $totalAllCompanies, 'tables' => $tables, 'posted_vouchers_without_ledger' => $this->countPostedVouchersWithoutLedger($companyId));
    }

    private function countPostedVouchersWithoutLedger(int $companyId): int
    {
        try {
            $vouchersModel = new FinanceVouchersModel();
            return $vouchersModel->countPostedVouchersWithoutLedger($companyId);
        } catch (\Throwable $e) {
            log_message('error', 'Finance GL missing ledger count failed: ' . $e->getMessage());
            return 0;
        }
    }

    private function diagnosticTables(): array
    {
        return array(
            'chart' => 'finance_gl_accounts',
            'ledger' => 'finance_gl_ledger_entries',
            'vouchers' => 'finance_vouchers',
        );
    }

    private function makeDataWarning(int $companyId, string $tab, array $rowsResult, array $diagnostics): string
    {
        $total = (int) ($rowsResult['pagination']['total'] ?? 0);
        $missingLedger = (int) ($diagnostics['posted_vouchers_without_ledger'] ?? 0);

        if ($tab === 'ledger' && $missingLedger > 0) {
            return $missingLedger . ' posted voucher(s) are missing General Ledger rows. Use Sync Vouchers to Ledger to rebuild them.';
        }

        if ($total > 0) {
            return '';
        }

        if ($tab === 'ledger') {
            return 'No posted ledger entries found for this filter. Post a voucher first, then this page will update automatically.';
        }
        if ($tab === 'voucher_status') {
            return 'No vouchers found for this filter.';
        }
        if ($tab === 'posting_check') {
            return 'No posting checks found. Post a voucher first to activate GL controls.';
        }
        if ($tab === 'chart') {
            return 'No chart accounts found. Add/import Chart of Accounts before posting vouchers.';
        }

        return '';
    }

    private function getCompanies(int $companyId): array
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_companies')) {
            return array();
        }

        $rows = $db->table('finance_companies')
            ->select('id, company_name, company_code, status')
            ->orderBy('CASE WHEN id = ' . (int) $companyId . ' THEN 0 ELSE 1 END', '', false)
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
            ->select('id, branch_name, branch_code, status')
            ->where('company_id', $companyId)
            ->orderBy('branch_name', 'ASC')
            ->get()
            ->getResultArray();

        return is_array($rows) ? $rows : array();
    }

    private function ensureLedgerGroupsTable(int $companyId = 0): void
    {
        try {
            $db = $this->financeDb();
            if ($db->tableExists('finance_gl_account_groups')) {
                $this->ensureLedgerGroupExtraColumns($db);
                return;
            }

            $db->query("CREATE TABLE IF NOT EXISTS `finance_gl_account_groups` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `company_id` INT NOT NULL,
                `branch_id` INT NULL,
                `group_code` VARCHAR(60) NOT NULL,
                `group_name` VARCHAR(150) NOT NULL,
                `account_type` VARCHAR(30) NOT NULL DEFAULT 'asset',
                `statement_type` VARCHAR(30) NOT NULL DEFAULT 'balance_sheet',
                `parent_group` VARCHAR(150) NULL,
                `parent_group_id` BIGINT UNSIGNED NULL,
                `description` VARCHAR(255) NULL,
                `is_system` TINYINT(1) NOT NULL DEFAULT 0,
                `status` VARCHAR(20) NOT NULL DEFAULT 'active',
                `sort_order` INT NOT NULL DEFAULT 0,
                `created_by` INT NULL,
                `updated_by` INT NULL,
                `created_at` DATETIME NULL,
                `updated_at` DATETIME NULL,
                `deleted_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_fin_gl_group_company_code` (`company_id`, `group_code`),
                KEY `idx_fin_gl_group_company_name` (`company_id`, `group_name`),
                KEY `idx_fin_gl_group_company_type` (`company_id`, `account_type`),
                KEY `idx_fin_gl_group_status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $this->ensureLedgerGroupExtraColumns($db);
        } catch (\Throwable $e) {
            log_message('error', 'Finance GL group table ensure failed: ' . $e->getMessage());
        }
    }

    private function ensureLedgerGroupExtraColumns($db): void
    {
        try {
            $altered = false;
            if (!$db->fieldExists('statement_type', 'finance_gl_account_groups')) {
                $db->query("ALTER TABLE `finance_gl_account_groups` ADD COLUMN `statement_type` VARCHAR(30) NOT NULL DEFAULT 'balance_sheet' AFTER `account_type`");
                $altered = true;
            }
            if (!$db->fieldExists('is_system', 'finance_gl_account_groups')) {
                $db->query("ALTER TABLE `finance_gl_account_groups` ADD COLUMN `is_system` TINYINT(1) NOT NULL DEFAULT 0 AFTER `description`");
                $altered = true;
            }
            if (!$db->fieldExists('parent_group_id', 'finance_gl_account_groups')) {
                $db->query("ALTER TABLE `finance_gl_account_groups` ADD COLUMN `parent_group_id` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `parent_group`");
                $altered = true;
                try {
                    $db->query("ALTER TABLE `finance_gl_account_groups` ADD KEY `idx_fin_gl_group_parent_id` (`company_id`, `parent_group_id`)");
                } catch (\Throwable $e) {
                    // Index may already exist.
                }
            }
            $groupExtras = array(
                'nature' => "ALTER TABLE `finance_gl_account_groups` ADD COLUMN `nature` VARCHAR(40) NULL DEFAULT NULL AFTER `account_type`",
                'normal_balance' => "ALTER TABLE `finance_gl_account_groups` ADD COLUMN `normal_balance` VARCHAR(10) NULL DEFAULT NULL AFTER `nature`",
                'is_control_group' => "ALTER TABLE `finance_gl_account_groups` ADD COLUMN `is_control_group` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_system`",
                'posting_allowed' => "ALTER TABLE `finance_gl_account_groups` ADD COLUMN `posting_allowed` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_control_group`",
            );
            foreach ($groupExtras as $col => $sql) {
                if (!$db->fieldExists($col, 'finance_gl_account_groups')) {
                    $db->query($sql);
                    $altered = true;
                }
            }
            if ($altered && method_exists($db, 'resetDataCache')) {
                $db->resetDataCache();
            }
            $this->backfillParentGroupIds($db);
        } catch (\Throwable $e) {
            log_message('error', 'Finance GL group column ensure failed: ' . $e->getMessage());
        }
    }

    private function backfillParentGroupIds($db): void
    {
        if (!$db->tableExists('finance_gl_account_groups') || !$db->fieldExists('parent_group_id', 'finance_gl_account_groups')) {
            return;
        }
        try {
            $rows = $db->query(
                "SELECT id, company_id, parent_group, parent_group_id
                 FROM finance_gl_account_groups
                 WHERE deleted_at IS NULL
                   AND (parent_group_id IS NULL OR parent_group_id = 0)
                   AND parent_group IS NOT NULL
                   AND parent_group != ''"
            )->getResultArray();
            foreach ($rows as $row) {
                $parentName = trim((string) ($row['parent_group'] ?? ''));
                if ($parentName === '') {
                    continue;
                }
                $parent = $db->table('finance_gl_account_groups')
                    ->select('id')
                    ->where('company_id', (int) $row['company_id'])
                    ->where('group_name', $parentName)
                    ->where('deleted_at', null)
                    ->get()
                    ->getRowArray();
                if ($parent) {
                    $db->table('finance_gl_account_groups')
                        ->where('id', (int) $row['id'])
                        ->update(array('parent_group_id' => (int) $parent['id']));
                }
            }
        } catch (\Throwable $e) {
            // Non-fatal backfill.
        }
    }

    private function seedDefaultLedgerGroups(int $companyId, int $userId = 0): void
    {
        if ($companyId <= 0) {
            return;
        }

        try {
            $db = $this->financeDb();
            if (!$db->tableExists('finance_gl_account_groups')) {
                return;
            }
            $this->ensureLedgerGroupExtraColumns($db);

            $existing = (int) $db->table('finance_gl_account_groups')
                ->where('company_id', $companyId)
                ->where('deleted_at', null)
                ->countAllResults();

            $now = date('Y-m-d H:i:s');
            // name, account_type, parent, description
            $defaults = array(
                array('Assets', 'asset', '', 'Primary asset classification'),
                array('Current Assets', 'asset', 'Assets', 'Cash, bank, receivables and other current assets'),
                array('Fixed Assets', 'asset', 'Assets', 'Long-term asset ledgers'),
                array('Other Assets', 'asset', 'Assets', 'Other asset ledgers'),
                array('Bank Accounts', 'asset', 'Current Assets', 'Company bank ledgers'),
                array('Cash Accounts', 'asset', 'Current Assets', 'Cash-in-hand ledgers'),
                array('Accounts Receivable', 'asset', 'Current Assets', 'Customer outstanding ledgers'),

                array('Liabilities', 'liability', '', 'Primary liability classification'),
                array('Current Liabilities', 'liability', 'Liabilities', 'Payables, taxes and short-term liabilities'),
                array('Long-Term Liabilities', 'liability', 'Liabilities', 'Long-term borrowings and liabilities'),
                array('Statutory Liabilities', 'liability', 'Liabilities', 'PF, ESI and other statutory liabilities'),
                array('Accounts Payable', 'liability', 'Current Liabilities', 'Vendor outstanding ledgers'),
                array('Duties & Taxes', 'liability', 'Current Liabilities', 'GST, TDS and statutory tax ledgers'),
                array('Loans', 'liability', 'Long-Term Liabilities', 'Loan and borrowing ledgers'),

                array('Equity', 'equity', '', 'Primary equity classification'),
                array('Capital', 'equity', 'Equity', 'Owner capital'),
                array('Capital Account', 'equity', 'Equity', 'Owner capital and retained earnings'),
                array('Reserves and Surplus', 'equity', 'Equity', 'Reserves and retained earnings'),

                array('Income', 'income', '', 'Primary income classification'),
                array('Sales', 'income', 'Income', 'Sales revenue'),
                array('Sales Income', 'income', 'Income', 'Sales and operating revenue'),
                array('Service Income', 'income', 'Income', 'Service and fee revenue'),
                array('Other Income', 'income', 'Income', 'Non-operating income'),

                array('Expenses', 'expense', '', 'Primary expense classification'),
                array('Purchases', 'expense', 'Expenses', 'Purchase accounts'),
                array('Purchase Accounts', 'expense', 'Expenses', 'Purchase and direct cost ledgers'),
                array('Direct Expenses', 'expense', 'Expenses', 'Direct expense ledgers'),
                array('Administrative Expenses', 'expense', 'Expenses', 'Administrative and office expenses'),
                array('Employee Expenses', 'expense', 'Expenses', 'Payroll and employee benefit expenses'),
                array('Finance Costs', 'expense', 'Expenses', 'Interest and finance charges'),
                array('Depreciation', 'expense', 'Expenses', 'Depreciation and amortisation'),
                array('Indirect Expenses', 'expense', 'Expenses', 'Other operating expenses'),
                array('Salary Expense', 'expense', 'Employee Expenses', 'Payroll salary expense'),
            );

            $existingNames = array();
            if ($existing > 0) {
                $nameRows = $db->table('finance_gl_account_groups')
                    ->select('group_name')
                    ->where('company_id', $companyId)
                    ->where('deleted_at', null)
                    ->get()
                    ->getResultArray();
                foreach ($nameRows as $nameRow) {
                    $existingNames[strtolower(trim((string) ($nameRow['group_name'] ?? '')))] = true;
                }
            }

            $sort = 10;
            $hasIsSystem = $db->fieldExists('is_system', 'finance_gl_account_groups');
            $hasStatement = $db->fieldExists('statement_type', 'finance_gl_account_groups');

            foreach ($defaults as $item) {
                $groupName = (string) $item[0];
                $accountType = (string) $item[1];
                $nameKey = strtolower(trim($groupName));

                if ($existing > 0 && isset($existingNames[$nameKey])) {
                    $sort += 10;
                    continue;
                }

                $insert = array(
                    'company_id' => $companyId,
                    'group_code' => $this->generateGroupCode($companyId, $accountType, $groupName),
                    'group_name' => $groupName,
                    'account_type' => $accountType,
                    'parent_group' => (string) $item[2] !== '' ? (string) $item[2] : null,
                    'description' => (string) $item[3],
                    'status' => 'active',
                    'sort_order' => $sort,
                    'created_by' => $userId > 0 ? $userId : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                );
                if ($hasStatement) {
                    $insert['statement_type'] = $this->statementTypeFromAccountType($accountType);
                }
                if ($hasIsSystem) {
                    $insert['is_system'] = 1;
                }

                $db->table('finance_gl_account_groups')->insert($insert);
                $existingNames[$nameKey] = true;
                $sort += 10;
            }

            $this->alignEssentialGroupParents($companyId);

            return;
        } catch (\Throwable $e) {
            log_message('error', 'Finance GL default group seed failed: ' . $e->getMessage());
        }
    }

    /**
     * Additive parent alignment for essential groups that still have empty parents.
     */
    private function alignEssentialGroupParents(int $companyId): void
    {
        $map = array(
            'Current Assets' => 'Assets',
            'Fixed Assets' => 'Assets',
            'Other Assets' => 'Assets',
            'Current Liabilities' => 'Liabilities',
            'Long-Term Liabilities' => 'Liabilities',
            'Statutory Liabilities' => 'Liabilities',
            'Capital' => 'Equity',
            'Capital Account' => 'Equity',
            'Reserves and Surplus' => 'Equity',
            'Sales' => 'Income',
            'Sales Income' => 'Income',
            'Service Income' => 'Income',
            'Other Income' => 'Income',
            'Purchases' => 'Expenses',
            'Purchase Accounts' => 'Expenses',
            'Direct Expenses' => 'Expenses',
            'Administrative Expenses' => 'Expenses',
            'Employee Expenses' => 'Expenses',
            'Finance Costs' => 'Expenses',
            'Depreciation' => 'Expenses',
        );

        $db = $this->financeDb();
        foreach ($map as $child => $parent) {
            $parentExists = (int) $db->table('finance_gl_account_groups')
                ->where('company_id', $companyId)
                ->where('group_name', $parent)
                ->where('deleted_at', null)
                ->countAllResults();
            if ($parentExists <= 0) {
                continue;
            }

            $db->table('finance_gl_account_groups')
                ->where('company_id', $companyId)
                ->where('group_name', $child)
                ->where('deleted_at', null)
                ->groupStart()
                    ->where('parent_group', null)
                    ->orWhere('parent_group', '')
                ->groupEnd()
                ->update(array(
                    'parent_group' => $parent,
                    'updated_at' => date('Y-m-d H:i:s'),
                ));
        }

        if ($db->fieldExists('is_system', 'finance_gl_account_groups')) {
            $systemNames = array('Assets', 'Liabilities', 'Equity', 'Income', 'Expenses', 'Current Assets', 'Fixed Assets', 'Other Assets', 'Current Liabilities', 'Long-Term Liabilities', 'Statutory Liabilities', 'Capital', 'Reserves and Surplus', 'Sales', 'Service Income', 'Other Income', 'Purchases', 'Direct Expenses', 'Administrative Expenses', 'Employee Expenses', 'Finance Costs', 'Depreciation');
            $db->table('finance_gl_account_groups')
                ->where('company_id', $companyId)
                ->whereIn('group_name', $systemNames)
                ->where('deleted_at', null)
                ->update(array('is_system' => 1));
        }

        if ($db->fieldExists('statement_type', 'finance_gl_account_groups')) {
            foreach (array('asset', 'liability', 'equity') as $type) {
                $db->table('finance_gl_account_groups')
                    ->where('company_id', $companyId)
                    ->where('account_type', $type)
                    ->where('deleted_at', null)
                    ->groupStart()
                        ->where('statement_type', null)
                        ->orWhere('statement_type', '')
                    ->groupEnd()
                    ->update(array('statement_type' => 'balance_sheet'));
            }
            foreach (array('income', 'expense') as $type) {
                $db->table('finance_gl_account_groups')
                    ->where('company_id', $companyId)
                    ->where('account_type', $type)
                    ->where('deleted_at', null)
                    ->groupStart()
                        ->where('statement_type', null)
                        ->orWhere('statement_type', '')
                    ->groupEnd()
                    ->update(array('statement_type' => 'profit_and_loss'));
            }
        }
    }

    private function generateGroupCode(int $companyId, string $accountType, string $groupName): string
    {
        $prefixMap = array(
            'asset' => 'GRP-AST',
            'liability' => 'GRP-LIA',
            'equity' => 'GRP-EQY',
            'income' => 'GRP-INC',
            'expense' => 'GRP-EXP',
        );
        $prefix = $prefixMap[strtolower($accountType)] ?? 'GRP-GL';
        $slug = strtoupper(substr(preg_replace('/[^A-Za-z0-9]+/', '', (string) $groupName), 0, 8));
        if ($slug === '') {
            $slug = 'GRP';
        }
        // Soft-deleted rows still hold UNIQUE(company_id, group_code); keep codes unique forever.
        $suffix = strtoupper(substr(sha1($companyId . '|' . $groupName . '|' . microtime(true) . '|' . mt_rand()), 0, 8));
        return substr($prefix . '-' . $slug . '-' . $suffix, 0, 60);
    }

    private function getSingleLedgerGroupRow(int $companyId, int $id): array
    {
        $this->ensureLedgerGroupsTable($companyId);
        $db = $this->financeDb();
        if (!$db->tableExists('finance_gl_account_groups')) {
            return array();
        }

        $row = $db->table('finance_gl_account_groups')
            ->where('id', $id)
            ->where('company_id', $companyId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        return is_array($row) ? $this->ledgerGroupRowToUi($row) : array();
    }

    private function buildLedgerGroupDetail(int $companyId, int $id): array
    {
        $this->ensureLedgerGroupsTable($companyId);
        $db = $this->financeDb();

        if (!$db->tableExists('finance_gl_account_groups')) {
            return array('success' => false, 'message' => 'Ledger Groups table is missing.');
        }

        $row = $db->table('finance_gl_account_groups')
            ->where('id', $id)
            ->where('company_id', $companyId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        if (!is_array($row) || empty($row)) {
            return array('success' => false, 'message' => 'Ledger group not found.');
        }

        $groupName = (string) ($row['group_name'] ?? '');
        $linkedAccounts = 0;
        if ($groupName !== '' && $db->tableExists('finance_gl_accounts')) {
            $linkedAccounts = (int) $db->table('finance_gl_accounts')
                ->where('company_id', $companyId)
                ->where('deleted_at', null)
                ->where('parent_account', $groupName)
                ->countAllResults();
        }

        return array(
            'success' => true,
            'title' => $groupName,
            'subtitle' => 'Ledger Group Master',
            'counts' => array(
                array('label' => 'Linked Accounts', 'value' => (string) $linkedAccounts),
                array('label' => 'Type', 'value' => $this->displayStatus((string) ($row['account_type'] ?? ''))),
                array('label' => 'Status', 'value' => $this->displayStatus((string) ($row['status'] ?? ''))),
            ),
            'meta' => array(
                array('label' => 'Group Code', 'value' => (string) ($row['group_code'] ?? '')),
                array('label' => 'Group Name', 'value' => $groupName),
                array('label' => 'Account Type', 'value' => $this->displayStatus((string) ($row['account_type'] ?? ''))),
                array('label' => 'Parent Group', 'value' => (string) ($row['parent_group'] ?? '')),
                array('label' => 'Description', 'value' => (string) ($row['description'] ?? '')),
                array('label' => 'Created At', 'value' => (string) ($row['created_at'] ?? '')),
            ),
        );
    }

    private function getAccountGroups(int $companyId): array
    {
        $db = $this->financeDb();
        $groups = array();

        $this->ensureLedgerGroupsTable($companyId);
        $this->seedDefaultLedgerGroups($companyId, 0);

        if ($db->tableExists('finance_gl_account_groups')) {
            $rows = $db->table('finance_gl_account_groups')
                ->select('group_name')
                ->distinct()
                ->where('company_id', $companyId)
                ->where('deleted_at', null)
                ->where('status !=', 'inactive')
                ->where('group_name !=', '')
                ->where('group_name IS NOT NULL', null, false)
                ->orderBy('group_name', 'ASC')
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $group = trim((string) ($row['group_name'] ?? ''));
                if ($group !== '') {
                    $groups[] = $group;
                }
            }
        }

        if ($db->tableExists('finance_gl_accounts')) {
            $rows = $db->table('finance_gl_accounts')
                ->select('parent_account')
                ->distinct()
                ->where('company_id', $companyId)
                ->where('deleted_at', null)
                ->where('parent_account !=', '')
                ->where('parent_account IS NOT NULL', null, false)
                ->orderBy('parent_account', 'ASC')
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $group = trim((string) ($row['parent_account'] ?? ''));
                if ($group !== '') {
                    $groups[] = $group;
                }
            }
        }

        sort($groups);
        return array_values(array_unique($groups));
    }

    private function getDefaultBranchId(int $companyId): int
    {
        $branches = $this->getBranches($companyId);
        return !empty($branches[0]['id']) ? (int) $branches[0]['id'] : 0;
    }

    private function publicTabs(): array
    {
        $tabs = array();
        foreach ($this->tabConfig() as $key => $cfg) {
            $tabs[$key] = array(
                'title' => $cfg['title'],
                'subtitle' => $cfg['subtitle'],
                'columns' => $cfg['columns'],
                'fields' => $cfg['fields'],
                'readonly' => !empty($cfg['readonly']) ? 1 : 0,
                'allow_create' => !empty($cfg['allow_create']) ? 1 : 0,
                'allow_import' => !empty($cfg['allow_import']) ? 1 : 0,
                'primary_action' => (string) ($cfg['primary_action'] ?? ''),
            );
        }
        return $tabs;
    }

    private function tabConfig(): array
    {
        $simpleGroupFields = array(
            array('name' => 'Group Name', 'type' => 'text', 'placeholder' => 'Transport Expenses', 'section' => 'Basic'),
            array('name' => 'Parent Group', 'type' => 'group', 'placeholder' => 'Indirect Expenses', 'section' => 'Basic'),
        );
        $simpleLedgerFields = array(
            array('name' => 'Account Name', 'type' => 'text', 'placeholder' => 'HDFC Bank', 'section' => 'Basic'),
            array('name' => 'Parent Account', 'type' => 'group', 'placeholder' => 'Bank Accounts', 'section' => 'Basic'),
            array('name' => 'Opening Type', 'type' => 'select', 'options' => array('Debit', 'Credit'), 'section' => 'Opening'),
            array('name' => 'Opening Balance', 'type' => 'number', 'placeholder' => '0', 'section' => 'Opening'),
        );
        $simplePartyFields = array(
            array('name' => 'Name', 'type' => 'text', 'placeholder' => 'ABC Traders', 'section' => 'Basic'),
            array('name' => 'Under', 'type' => 'group', 'placeholder' => 'Sundry Creditors', 'section' => 'Basic'),
            array('name' => 'Opening Balance', 'type' => 'number', 'placeholder' => '0', 'section' => 'Opening'),
        );

        return array(
            'groups' => array(
                'title' => 'Groups',
                'subtitle' => 'Tally-style groups. Create with Name and Under. Account type is derived from the parent.',
                'columns' => array('Group Name', 'Parent Group', 'Account Type', 'Status'),
                'fields' => $simpleGroupFields,
                'readonly' => false,
                'allow_create' => true,
                'allow_import' => false,
                'primary_action' => 'Create Group',
            ),
            'chart' => array(
                'title' => 'Ledgers',
                'subtitle' => 'Create ledgers with Name, Under and Opening. Classification is derived from the group.',
                'columns' => array('Account Name', 'Parent Account', 'Account Type', 'Opening Balance', 'Status'),
                'fields' => $simpleLedgerFields,
                'readonly' => false,
                'allow_create' => true,
                'allow_import' => false,
                'primary_action' => 'Create Ledger',
            ),
            'parties' => array(
                'title' => 'Sub-ledgers / Party Ledgers',
                'subtitle' => 'Party names post to their control ledger. Vouchers select ABC Traders, not Sundry Creditors.',
                'columns' => array('Name', 'Under', 'Type', 'Opening Balance', 'Status'),
                'fields' => $simplePartyFields,
                'readonly' => false,
                'allow_create' => true,
                'allow_import' => false,
                'primary_action' => 'Create Party Ledger',
            ),
            'openings' => array(
                'title' => 'Opening Balances',
                'subtitle' => 'Opening balances on ledgers. Saved as ledger masters, not as day-to-day vouchers.',
                'columns' => array('Account Name', 'Parent Account', 'Opening Type', 'Opening Balance', 'Status'),
                'fields' => $simpleLedgerFields,
                'readonly' => false,
                'allow_create' => true,
                'allow_import' => false,
                'primary_action' => 'Set Opening Balance',
            ),
            'ledger' => array(
                'title' => 'Ledger Register',
                'subtitle' => 'Posted voucher rows from finance_gl_ledger_entries. This is the accounting source of truth.',
                'columns' => array('Date', 'Voucher No', 'Account Name', 'Particulars', 'Debit', 'Credit', 'Source', 'Status'),
                'fields' => array(),
                'readonly' => true,
                'allow_create' => false,
                'allow_import' => false,
                'primary_action' => '',
            ),
            'voucher_status' => array(
                'title' => 'GL Entries',
                'subtitle' => 'Voucher vs General Ledger posting audit, including who created, approved and posted.',
                'columns' => array('Voucher No', 'Date', 'Type', 'Voucher Status', 'Voucher Debit', 'Voucher Credit', 'GL Debit', 'GL Credit', 'Posting Status', 'Source'),
                'fields' => array(),
                'readonly' => true,
                'allow_import' => false,
                'primary_action' => '',
            ),
            'control_recon' => array(
                'title' => 'Control Reconciliation',
                'subtitle' => 'Control ledger vs party sub-ledgers (Sundry Creditors / Sundry Debtors).',
                'columns' => array('Control Ledger', 'Parties', 'Control Balance', 'Party Total', 'Difference', 'Status'),
                'fields' => array(),
                'readonly' => true,
                'allow_create' => false,
                'allow_import' => false,
                'primary_action' => '',
            ),
            'posting_check' => array(
                'title' => 'Posting Verification',
                'subtitle' => 'Quick GL control checks. Full Trial Balance remains in Financial Reports.',
                'columns' => array('Check', 'Expected', 'Actual', 'Difference', 'Status', 'Action'),
                'fields' => array(),
                'readonly' => true,
                'allow_import' => false,
                'primary_action' => '',
            ),
        );
    }

    private function safeTab(string $tab): string
    {
        $tab = strtolower(trim($tab));
        $aliases = array(
            'ledgers' => 'chart',
            'coa' => 'chart',
            'party' => 'parties',
            'party_ledgers' => 'parties',
            'subledgers' => 'parties',
            'opening' => 'openings',
            'opening_balances' => 'openings',
            'gl_entries' => 'voucher_status',
            'control' => 'control_recon',
            'reconciliation' => 'control_recon',
        );
        if (isset($aliases[$tab])) {
            $tab = $aliases[$tab];
        }
        $configs = $this->tabConfig();
        return isset($configs[$tab]) ? $tab : 'groups';
    }

    private function makeDateRange(array $filters): array
    {
        return \App\Services\finance\FinancePeriodRangeService::resolve($filters);
    }

    /**
     * Shell labels ("FY 2026-27") and stored keys ("2026-2027") must match the same books.
     */
    private function applyFiscalYearColumnFilter($builder, string $column, string $fiscalYear): void
    {
        $fiscalYear = trim($fiscalYear);
        if ($fiscalYear === '' || strtolower($fiscalYear) === 'all') {
            return;
        }

        $aliases = \App\Services\finance\FinancePeriodLockService::fiscalYearAliases($fiscalYear);
        if (empty($aliases)) {
            return;
        }

        $builder->groupStart()
            ->whereIn($column, $aliases)
            ->orWhere($column, null)
            ->orWhere($column, '');
        $builder->groupEnd();
    }

    /**
     * Intersect page period with shell fiscal year so "FY 2026-27" matches stored "2026-2027".
     *
     * @return array{from:string,to:string}
     */
    private function resolveLedgerDateRange(int $companyId, array $filters): array
    {
        $periodRange = $this->makeDateRange($filters);
        $fiscalYear = trim((string) ($filters['fiscal_year'] ?? ''));
        if ($fiscalYear === '' || strtolower($fiscalYear) === 'all') {
            return array(
                'from' => (string) ($periodRange['from'] ?? ''),
                'to' => (string) ($periodRange['to'] ?? ''),
            );
        }

        $lock = new \App\Services\finance\FinancePeriodLockService($this->financeDb());
        $fyRange = $lock->dateRangeForFiscalYear($companyId, $fiscalYear);
        $merged = \App\Services\finance\FinancePeriodLockService::intersectDateRanges($periodRange, $fyRange);
        if (!empty($merged['from']) && !empty($merged['to']) && $merged['from'] > $merged['to']) {
            return array('from' => $merged['from'], 'to' => $merged['from']);
        }
        return $merged;
    }

    private function normalizeFilters(array $filters): array
    {
        $companyId = $this->positiveInt($filters['company_id'] ?? 0);
        $range = $this->resolveLedgerDateRange($companyId, $filters);
        $moduleDates = \App\Services\finance\FinancePeriodRangeService::toModuleDates($range);

        return array(
            'tab' => $this->safeTab((string) ($filters['tab'] ?? 'ledger')),
            'search' => trim((string) ($filters['search'] ?? '')),
            'branch_id' => $this->positiveInt($filters['branch_id'] ?? 0),
            'account_group' => trim((string) ($filters['account_group'] ?? '')),
            'period' => strtolower(trim((string) ($filters['period'] ?? 'all'))),
            'status' => strtolower(trim((string) ($filters['status'] ?? 'all'))),
            'fiscal_year' => trim((string) ($filters['fiscal_year'] ?? '')),
            'from_date' => $moduleDates['from_date'],
            'to_date' => $moduleDates['to_date'],
            'detail_key' => trim((string) ($filters['detail_key'] ?? '')),
        );
    }

    private function kpi(string $key, string $label, string $value, string $icon, string $color, string $note, string $tab): array
    {
        return array('key' => $key, 'label' => $label, 'value' => $value, 'icon' => $icon, 'color' => $color, 'note' => $note, 'tab' => $tab);
    }

    private function getAccountGroupsMeta(int $companyId): array
    {
        $this->ensureLedgerGroupsTable($companyId);
        $db = $this->financeDb();
        if (!$db->tableExists('finance_gl_account_groups')) {
            return array();
        }

        $rows = $db->table('finance_gl_account_groups')
            ->select('id, group_name, account_type, parent_group_id, parent_group')
            ->where('company_id', $companyId)
            ->where('deleted_at', null)
            ->where('status !=', 'inactive')
            ->orderBy('group_name', 'ASC')
            ->get()
            ->getResultArray();

        $hierarchy = new \App\Services\finance\FinanceLedgerGroupHierarchyService($db);
        $meta = array();
        foreach ($rows as $row) {
            $name = trim((string) ($row['group_name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $resolved = $hierarchy->resolveAccountType($companyId, (int) ($row['id'] ?? 0), $name);
            $meta[] = array(
                'id' => (int) ($row['id'] ?? 0),
                'group_name' => $name,
                'account_type' => !empty($resolved['success']) ? (string) $resolved['account_type'] : strtolower((string) ($row['account_type'] ?? '')),
                'derived' => !empty($resolved['success']) ? 1 : 0,
            );
        }
        return $meta;
    }

    /**
     * Create/link an Opening voucher for new (or previously unlinked) opening amounts.
     * Does not rewrite legacy openings that already have history without a voucher.
     */
    private function ensureOpeningVoucherForLedger(int $companyId, int $userId, int $accountId, array $row, array $before, bool $isCreate): array
    {
        $opening = round((float) ($row['opening_balance'] ?? 0), 2);
        if (abs($opening) < 0.005) {
            return array('success' => true, 'skipped' => true, 'message' => 'No opening amount.');
        }

        $db = $this->financeDb();
        $existingVoucherId = (int) ($before['opening_voucher_id'] ?? 0);
        if ($existingVoucherId <= 0 && $this->fieldExistsSafe('finance_gl_accounts', 'opening_voucher_id')) {
            $fresh = $db->table('finance_gl_accounts')->where('id', $accountId)->get(1)->getRowArray();
            $existingVoucherId = (int) ($fresh['opening_voucher_id'] ?? 0);
        }
        if ($existingVoucherId > 0) {
            return array('success' => true, 'skipped' => true, 'voucher_id' => $existingVoucherId, 'message' => 'Opening voucher already linked.');
        }

        // Recover unlinked opening voucher created earlier (e.g. link failed after save).
        $bySource = $this->findOpeningVoucherBySource($companyId, $accountId);
        if (!empty($bySource['id'])) {
            $link = $this->linkOpeningVoucherToAccount($companyId, $accountId, (int) $bySource['id'], (string) ($bySource['voucher_no'] ?? ''));
            if (empty($link['success'])) {
                return $link;
            }
            return array(
                'success' => true,
                'voucher_id' => (int) $bySource['id'],
                'voucher_no' => (string) ($bySource['voucher_no'] ?? ''),
                'recovered' => true,
                'message' => 'Existing opening voucher linked.',
            );
        }

        // Legacy edit: account already existed with opening and no voucher — do not auto-rewrite.
        if (!$isCreate && abs((float) ($before['opening_balance'] ?? 0)) > 0.005) {
            return array('success' => true, 'skipped' => true, 'message' => 'Legacy opening retained; not auto-rewritten.');
        }

        $contra = $this->resolveOrCreateOpeningEquityLedger($companyId, $userId);
        if (empty($contra['id'])) {
            return array('success' => false, 'message' => 'Unable to resolve Opening Balance Equity ledger for opening voucher.');
        }

        $amount = abs($opening);
        $isDebitOpening = $opening > 0;
        $ledgerLine = array(
            'account_id' => $accountId,
            'account_code' => (string) ($row['account_code'] ?? ''),
            'account_name' => (string) ($row['account_name'] ?? ''),
            'debit' => $isDebitOpening ? $amount : 0,
            'credit' => $isDebitOpening ? 0 : $amount,
            'description' => 'Opening balance',
        );
        $contraLine = array(
            'account_id' => (int) $contra['id'],
            'account_code' => (string) ($contra['account_code'] ?? ''),
            'account_name' => (string) ($contra['account_name'] ?? ''),
            'debit' => $isDebitOpening ? 0 : $amount,
            'credit' => $isDebitOpening ? $amount : 0,
            'description' => 'Opening balance offset',
        );

        try {
            $voucherModel = new FinanceVouchersModel();
            $saved = $voucherModel->saveVoucher(array(
                'company_id' => $companyId,
                'branch_id' => (int) ($row['branch_id'] ?? 0),
                'voucher_type' => 'opening',
                'voucher_date' => date('Y-m-d'),
                'status' => 'draft',
                'reference_no' => 'GL-OPEN-' . $companyId . '-' . $accountId,
                'narration' => 'Opening balance for ' . (string) ($row['account_code'] ?? '') . ' ' . (string) ($row['account_name'] ?? ''),
                'source_module' => 'general_ledger',
                'source_type' => 'ledger_opening',
                'source_id' => $accountId,
                'created_by' => $userId,
                'updated_by' => $userId,
                'lines' => array($ledgerLine, $contraLine),
            ));

            $voucherId = (int) ($saved['id'] ?? ($saved['voucher_id'] ?? 0));
            $voucherNo = (string) ($saved['voucher_no'] ?? '');
            if ($voucherId <= 0) {
                $existing = $this->findOpeningVoucherBySource($companyId, $accountId);
                $voucherId = (int) ($existing['id'] ?? 0);
                $voucherNo = (string) ($existing['voucher_no'] ?? '');
            }
            if ($voucherId <= 0) {
                return array('success' => false, 'message' => 'Opening voucher was not created.');
            }

            $link = $this->linkOpeningVoucherToAccount($companyId, $accountId, $voucherId, $voucherNo);
            if (empty($link['success'])) {
                return $link;
            }

            return array(
                'success' => true,
                'voucher_id' => $voucherId,
                'voucher_no' => $voucherNo,
                'message' => 'Opening voucher linked.',
            );
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'Opening voucher failed: ' . $e->getMessage());
        }
    }

    private function findOpeningVoucherBySource(int $companyId, int $accountId): array
    {
        if ($accountId <= 0) {
            return array();
        }
        $db = $this->financeDb();
        if (!$db->tableExists('finance_vouchers')) {
            return array();
        }
        try {
            $row = $db->table('finance_vouchers')
                ->where('company_id', $companyId)
                ->where('source_module', 'general_ledger')
                ->where('source_type', 'ledger_opening')
                ->where('source_id', $accountId)
                ->orderBy('id', 'DESC')
                ->get(1)
                ->getRowArray();
            return is_array($row) ? $row : array();
        } catch (\Throwable $e) {
            return array();
        }
    }

    private function linkOpeningVoucherToAccount(int $companyId, int $accountId, int $voucherId, string $voucherNo): array
    {
        if ($voucherId <= 0 || $accountId <= 0) {
            return array('success' => false, 'message' => 'Invalid opening voucher link.');
        }
        $db = $this->financeDb();
        $update = array('updated_at' => date('Y-m-d H:i:s'));
        if ($this->fieldExistsSafe('finance_gl_accounts', 'opening_voucher_id')) {
            $update['opening_voucher_id'] = $voucherId;
        }
        if ($this->fieldExistsSafe('finance_gl_accounts', 'opening_voucher_no') && $voucherNo !== '') {
            $update['opening_voucher_no'] = $voucherNo;
        }
        if (count($update) <= 1) {
            return array('success' => true, 'message' => 'Opening voucher columns unavailable; link skipped.');
        }
        try {
            $db->table('finance_gl_accounts')->where('id', $accountId)->where('company_id', $companyId)->update($update);
            return array('success' => true, 'message' => 'Opening voucher linked.');
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'Failed to link opening voucher: ' . $e->getMessage());
        }
    }

    private function resolveOrCreateOpeningEquityLedger(int $companyId, int $userId): array
    {
        $db = $this->financeDb();
        $existing = $db->table('finance_gl_accounts')
            ->where('company_id', $companyId)
            ->where('deleted_at', null)
            ->groupStart()
                ->where('account_code', 'OPN-EQUITY')
                ->orWhere('account_name', 'Opening Balance Equity')
            ->groupEnd()
            ->orderBy('id', 'ASC')
            ->get(1)
            ->getRowArray();
        if (is_array($existing) && !empty($existing['id'])) {
            return $existing;
        }

        $this->ensureLedgerGroupsTable($companyId);
        $this->seedDefaultLedgerGroups($companyId, $userId);
        $equityGroup = $db->table('finance_gl_account_groups')
            ->where('company_id', $companyId)
            ->where('deleted_at', null)
            ->groupStart()
                ->where('group_name', 'Capital Account')
                ->orWhere('group_name', 'Equity')
                ->orWhere('account_type', 'equity')
            ->groupEnd()
            ->orderBy('id', 'ASC')
            ->get(1)
            ->getRowArray();

        $now = date('Y-m-d H:i:s');
        $insert = array(
            'company_id' => $companyId,
            'account_code' => 'OPN-EQUITY',
            'account_name' => 'Opening Balance Equity',
            'account_type' => 'equity',
            'parent_account' => (string) ($equityGroup['group_name'] ?? 'Equity'),
            'opening_balance' => 0,
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        );
        if ($this->fieldExistsSafe('finance_gl_accounts', 'group_id') && !empty($equityGroup['id'])) {
            $insert['group_id'] = (int) $equityGroup['id'];
        }
        if ($this->fieldExistsSafe('finance_gl_accounts', 'ledger_role')) {
            $insert['ledger_role'] = 'general';
        }
        if ($this->fieldExistsSafe('finance_gl_accounts', 'posting_allowed')) {
            $insert['posting_allowed'] = 1;
        }
        $db->table('finance_gl_accounts')->insert($insert);
        $id = (int) $db->insertID();
        return $db->table('finance_gl_accounts')->where('id', $id)->get(1)->getRowArray() ?: array('id' => $id);
    }

    private function auditLedgerEvent(int $companyId, int $userId, int $ledgerId, string $action, array $before, array $after, string $entityType = 'gl_account'): void
    {
        try {
            $audit = new \App\Services\finance\FinanceAuditService($this->financeDb());
            $audit->log($companyId, $entityType, $ledgerId, $action, $before, $after, $userId, 'General Ledger ' . $action);
        } catch (\Throwable $e) {
            log_message('error', 'Finance GL audit failed: ' . $e->getMessage());
        }
    }

    private function addActivity(int $companyId, int $userId, string $action, int $referenceId, string $message): void
    {
        try {
            $db = $this->financeDb();
            if (!$db->tableExists('finance_activity_logs')) {
                return;
            }
            $db->table('finance_activity_logs')->insert(array(
                'company_id' => $companyId,
                'user_id' => $userId > 0 ? $userId : null,
                'module_key' => 'general-ledger',
                'action_key' => $action,
                'reference_id' => $referenceId,
                'message' => $message,
                'ip_address' => service('request')->getIPAddress(),
                'created_at' => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) {
            log_message('error', 'Finance GL activity log failed: ' . $e->getMessage());
        }
    }

    private function cleanText($value): string
    {
        return trim(strip_tags((string) $value));
    }

    private function positiveInt($value): int
    {
        $value = filter_var($value, FILTER_VALIDATE_INT);
        return $value !== false && (int) $value > 0 ? (int) $value : 0;
    }

    private function numberValue($value): float
    {
        $value = preg_replace('/[^0-9.\-]/', '', (string) $value);
        return is_numeric($value) ? (float) $value : 0.0;
    }

    private function validDate(string $date): string
    {
        $date = trim($date);
        if ($date === '') {
            return '';
        }
        $timestamp = strtotime($date);
        return $timestamp ? date('Y-m-d', $timestamp) : '';
    }

    private function displayStatus(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        return ucwords(str_replace(array('_', '-'), ' ', strtolower($value)));
    }

    private function money(float $value): string
    {
        return '₹' . number_format($value, 2, '.', ',');
    }

    private function buildLedgerEntryDetail(int $companyId, int $ledgerId): array
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_gl_ledger_entries')) {
            return array('success' => false, 'message' => 'Ledger table is missing.');
        }

        $entry = $db->table('finance_gl_ledger_entries')
            ->where('id', $ledgerId)
            ->where('company_id', $companyId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        if (!is_array($entry) || empty($entry)) {
            return array('success' => false, 'message' => 'Ledger entry not found.');
        }

        $voucherId = (int) ($entry['voucher_id'] ?? 0);
        $bundle = $voucherId > 0 ? $this->loadVoucherDetailBundle($companyId, $voucherId) : null;
        $uiRow = $this->ledgerRowToUi($entry);

        $meta = array(
            array('label' => 'Ledger Date', 'value' => (string) ($entry['ledger_date'] ?? '')),
            array('label' => 'Voucher No', 'value' => (string) ($entry['voucher_no'] ?? '')),
            array('label' => 'Account', 'value' => trim((string) ($entry['account_code'] ?? '') . ' — ' . (string) ($entry['account_name'] ?? ''))),
            array('label' => 'Particulars', 'value' => (string) ($entry['particulars'] ?? '')),
            array('label' => 'Debit', 'value' => $this->money((float) ($entry['debit'] ?? 0))),
            array('label' => 'Credit', 'value' => $this->money((float) ($entry['credit'] ?? 0))),
            array('label' => 'Source Module', 'value' => trim((string) ($entry['source_module'] ?? '')) !== '' ? (string) ($entry['source_module'] ?? '') : 'Finance Voucher'),
            array('label' => 'Status', 'value' => $this->displayStatus((string) ($entry['status'] ?? ''))),
        );

        $counts = array(
            array('label' => 'Voucher Lines', 'value' => (string) ($bundle['line_count'] ?? 0)),
            array('label' => 'GL Ledger Rows', 'value' => (string) ($bundle['ledger_count'] ?? 0)),
            array('label' => 'Related Vouchers', 'value' => $voucherId > 0 ? '1' : '0'),
        );

        $flow = $this->buildPostingFlow($bundle);

        return array(
            'success' => true,
            'detail' => array(
                'type' => 'ledger',
                'title' => 'Ledger Entry #' . $ledgerId,
                'subtitle' => trim((string) ($entry['voucher_no'] ?? 'Standalone entry')) . ' • ' . $this->displayStatus((string) ($entry['status'] ?? '')),
                'meta' => $meta,
                'counts' => $counts,
                'creation_flow' => $flow,
                'voucher' => $bundle['voucher'] ?? array(),
                'voucher_lines' => $bundle['voucher_lines'] ?? array(),
                'ledger_entries' => $bundle['ledger_entries'] ?? array($uiRow),
                'voucher_line_columns' => array('Line', 'Account', 'Description', 'Debit', 'Credit'),
                'ledger_columns' => array('Date', 'Account Code', 'Account Name', 'Particulars', 'Debit', 'Credit', 'Status'),
                'voucher_id' => $voucherId,
                'record' => $uiRow,
            ),
        );
    }

    private function buildChartAccountDetail(int $companyId, int $accountId): array
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_gl_accounts')) {
            return array('success' => false, 'message' => 'Chart of Accounts table is missing.');
        }

        $account = $db->table('finance_gl_accounts')
            ->where('id', $accountId)
            ->where('company_id', $companyId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        if (!is_array($account) || empty($account)) {
            return array('success' => false, 'message' => 'Account not found.');
        }

        $ledgerCount = 0;
        $voucherCount = 0;
        $ledgerEntries = array();

        if ($db->tableExists('finance_gl_ledger_entries')) {
            $ledgerCount = (int) $db->table('finance_gl_ledger_entries')
                ->where('company_id', $companyId)
                ->where('account_id', $accountId)
                ->where('deleted_at', null)
                ->countAllResults();

            $voucherCount = (int) ($db->table('finance_gl_ledger_entries')
                ->select('COUNT(DISTINCT voucher_id) AS c', false)
                ->where('company_id', $companyId)
                ->where('account_id', $accountId)
                ->where('deleted_at', null)
                ->where('voucher_id >', 0)
                ->get()
                ->getRowArray()['c'] ?? 0);

            $rows = $db->table('finance_gl_ledger_entries')
                ->where('company_id', $companyId)
                ->where('account_id', $accountId)
                ->where('deleted_at', null)
                ->orderBy('ledger_date', 'DESC')
                ->orderBy('id', 'DESC')
                ->limit(8)
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $ledgerEntries[] = $this->ledgerRowToUi($row);
            }
        }

        $uiRow = $this->chartRowToUi($account);
        $meta = array(
            array('label' => 'Account Code', 'value' => (string) ($account['account_code'] ?? '')),
            array('label' => 'Account Name', 'value' => (string) ($account['account_name'] ?? '')),
            array('label' => 'Account Type', 'value' => $this->displayStatus((string) ($account['account_type'] ?? ''))),
            array('label' => 'Parent Account', 'value' => (string) ($account['parent_account'] ?? '')),
            array('label' => 'Opening Balance', 'value' => $this->money((float) ($account['opening_balance'] ?? 0))),
            array('label' => 'Status', 'value' => $this->displayStatus((string) ($account['status'] ?? ''))),
            array('label' => 'Created On', 'value' => substr((string) ($account['created_at'] ?? ''), 0, 19)),
            array('label' => 'Last Updated', 'value' => substr((string) ($account['updated_at'] ?? ''), 0, 19)),
        );

        return array(
            'success' => true,
            'detail' => array(
                'type' => 'chart',
                'title' => (string) ($account['account_name'] ?? 'Account'),
                'subtitle' => (string) ($account['account_code'] ?? '') . ' • Chart of Accounts master',
                'meta' => $meta,
                'counts' => array(
                    array('label' => 'GL Ledger Rows', 'value' => (string) $ledgerCount),
                    array('label' => 'Linked Vouchers', 'value' => (string) $voucherCount),
                    array('label' => 'Recent Entries', 'value' => (string) count($ledgerEntries)),
                ),
                'creation_flow' => array(
                    array('step' => 1, 'label' => 'Account Created', 'detail' => 'Master account added to Chart of Accounts.', 'status' => 'done', 'at' => substr((string) ($account['created_at'] ?? ''), 0, 19)),
                    array('step' => 2, 'label' => 'Opening Balance Set', 'detail' => 'Opening balance stored on account master.', 'status' => 'done', 'at' => substr((string) ($account['updated_at'] ?? ''), 0, 19)),
                    array('step' => 3, 'label' => 'Voucher Posting', 'detail' => $ledgerCount > 0 ? $ledgerCount . ' ledger row(s) posted against this account.' : 'No voucher postings yet.', 'status' => $ledgerCount > 0 ? 'done' : 'pending', 'at' => $ledgerCount > 0 ? 'Active' : 'Waiting'),
                ),
                'voucher' => array(),
                'voucher_lines' => array(),
                'ledger_entries' => $ledgerEntries,
                'voucher_line_columns' => array(),
                'ledger_columns' => array('Date', 'Voucher No', 'Particulars', 'Debit', 'Credit', 'Source', 'Status'),
                'record' => $uiRow,
            ),
        );
    }

    private function buildVoucherDetail(int $companyId, int $voucherId, string $titlePrefix = 'Voucher Detail'): array
    {
        $bundle = $this->loadVoucherDetailBundle($companyId, $voucherId);
        if (empty($bundle['voucher'])) {
            return array('success' => false, 'message' => 'Voucher not found.');
        }

        $voucher = $bundle['voucher'];
        $status = $this->displayStatus((string) ($voucher['status'] ?? ''));
        $meta = array(
            array('label' => 'Voucher No', 'value' => (string) ($voucher['voucher_no'] ?? '')),
            array('label' => 'Date', 'value' => (string) ($voucher['voucher_date'] ?? '')),
            array('label' => 'Type', 'value' => $this->displayStatus((string) ($voucher['voucher_type'] ?? ''))),
            array('label' => 'Party', 'value' => (string) ($voucher['party_name'] ?? '')),
            array('label' => 'Reference', 'value' => (string) ($voucher['reference_no'] ?? '')),
            array('label' => 'Payment Mode', 'value' => (string) ($voucher['payment_mode'] ?? '')),
            array('label' => 'Total Debit', 'value' => $this->money((float) ($voucher['total_debit'] ?? 0))),
            array('label' => 'Total Credit', 'value' => $this->money((float) ($voucher['total_credit'] ?? 0))),
            array('label' => 'Narration', 'value' => (string) ($voucher['narration'] ?? '')),
            array('label' => 'Source', 'value' => trim((string) ($voucher['source_module'] ?? '')) !== '' ? (string) ($voucher['source_module'] ?? '') : 'Finance'),
            array('label' => 'Status', 'value' => $status),
        );

        $lineRows = array();
        foreach ($bundle['voucher_lines'] as $line) {
            $lineRows[] = array(
                'Line' => (string) ($line['line_no'] ?? ''),
                'Account' => trim((string) ($line['account_code'] ?? '') . ' ' . (string) ($line['account_name'] ?? '')),
                'Description' => (string) ($line['description'] ?? ''),
                'Debit' => $this->money((float) ($line['debit'] ?? 0)),
                'Credit' => $this->money((float) ($line['credit'] ?? 0)),
            );
        }

        $ledgerUi = array();
        foreach ($bundle['ledger_entries'] as $row) {
            if (is_array($row) && isset($row['Date'])) {
                $ledgerUi[] = $row;
                continue;
            }
            $ledgerUi[] = $this->ledgerRowToUi(is_array($row) ? $row : array());
        }

        return array(
            'success' => true,
            'detail' => array(
                'type' => 'voucher',
                'title' => $titlePrefix . ' — ' . (string) ($voucher['voucher_no'] ?? ('#' . $voucherId)),
                'subtitle' => $this->displayStatus((string) ($voucher['voucher_type'] ?? '')) . ' • ' . $status,
                'meta' => $meta,
                'counts' => array(
                    array('label' => 'Voucher Lines', 'value' => (string) ($bundle['line_count'] ?? 0)),
                    array('label' => 'GL Ledger Rows', 'value' => (string) ($bundle['ledger_count'] ?? 0)),
                    array('label' => 'Posting Match', 'value' => (string) ($bundle['posting_match'] ?? 'Unknown')),
                ),
                'creation_flow' => $this->buildPostingFlow($bundle),
                'voucher' => $voucher,
                'voucher_lines' => $lineRows,
                'ledger_entries' => $ledgerUi,
                'voucher_line_columns' => array('Line', 'Account', 'Description', 'Debit', 'Credit'),
                'ledger_columns' => array('Date', 'Account Code', 'Account Name', 'Particulars', 'Debit', 'Credit', 'Status'),
                'voucher_id' => $voucherId,
                'record' => array(
                    'id' => $voucherId,
                    'Voucher No' => (string) ($voucher['voucher_no'] ?? ''),
                    'Date' => (string) ($voucher['voucher_date'] ?? ''),
                    'Status' => $status,
                ),
            ),
        );
    }

    private function buildPostingCheckDetail(int $companyId, int $checkId): array
    {
        $filters = array('period' => 'all', 'status' => 'all', 'branch_id' => 0);
        $rows = $this->getPostingCheckRows($companyId, $filters, 1, 20);
        $check = null;
        foreach ($rows['rows'] as $row) {
            if ((int) ($row['id'] ?? 0) === $checkId) {
                $check = $row;
                break;
            }
        }

        if ($check === null) {
            return array('success' => false, 'message' => 'Posting check not found.');
        }

        $postedVouchers = $this->countVouchersByStatus($companyId, 'posted', $filters);
        $draftVouchers = $this->countVouchersByStatus($companyId, 'draft', $filters);
        $matchedVouchers = $this->countMatchedVouchers($companyId, $filters);
        $postingIssues = $this->countPostingIssues($companyId, $filters);
        $ledgerDebit = $this->sumLedger($companyId, 'debit', $filters);
        $ledgerCredit = $this->sumLedger($companyId, 'credit', $filters);
        $difference = abs($ledgerDebit - $ledgerCredit);
        $unmappedRows = $this->countUnmappedLedgerRows($companyId, $filters);

        return array(
            'success' => true,
            'detail' => array(
                'type' => 'posting_check',
                'title' => (string) ($check['Check'] ?? 'Posting Check'),
                'subtitle' => 'GL control check • ' . (string) ($check['Status'] ?? ''),
                'meta' => array(
                    array('label' => 'Expected', 'value' => (string) ($check['Expected'] ?? '')),
                    array('label' => 'Actual', 'value' => (string) ($check['Actual'] ?? '')),
                    array('label' => 'Difference', 'value' => (string) ($check['Difference'] ?? '')),
                    array('label' => 'Recommended Action', 'value' => (string) ($check['Action'] ?? '')),
                ),
                'counts' => array(
                    array('label' => 'Posted Vouchers', 'value' => (string) $postedVouchers),
                    array('label' => 'Draft Vouchers', 'value' => (string) $draftVouchers),
                    array('label' => 'GL Difference', 'value' => $this->money($difference)),
                ),
                'creation_flow' => array(
                    array('step' => 1, 'label' => 'Voucher Created', 'detail' => $postedVouchers + $draftVouchers . ' voucher(s) in system.', 'status' => 'done', 'at' => 'Live'),
                    array('step' => 2, 'label' => 'Voucher Posted', 'detail' => $postedVouchers . ' posted voucher(s).', 'status' => $postedVouchers > 0 ? 'done' : 'pending', 'at' => 'Live'),
                    array('step' => 3, 'label' => 'GL Entries Generated', 'detail' => $matchedVouchers . ' matched, ' . $postingIssues . ' issue(s), ' . $unmappedRows . ' unmapped row(s).', 'status' => ($postingIssues === 0 && $unmappedRows === 0) ? 'done' : 'warning', 'at' => 'Live'),
                    array('step' => 4, 'label' => 'Debit/Credit Balance', 'detail' => 'Debit ' . $this->money($ledgerDebit) . ' vs Credit ' . $this->money($ledgerCredit) . '.', 'status' => $difference <= 0.009 ? 'done' : 'warning', 'at' => 'Live'),
                ),
                'voucher' => array(),
                'voucher_lines' => array(),
                'ledger_entries' => array(),
                'voucher_line_columns' => array(),
                'ledger_columns' => array(),
                'record' => $check,
            ),
        );
    }

    private function loadVoucherDetailBundle(int $companyId, int $voucherId): array
    {
        $db = $this->financeDb();
        $bundle = array(
            'voucher' => array(),
            'voucher_lines' => array(),
            'ledger_entries' => array(),
            'line_count' => 0,
            'ledger_count' => 0,
            'posting_match' => 'Unknown',
        );

        if ($voucherId <= 0 || !$db->tableExists('finance_vouchers')) {
            return $bundle;
        }

        $voucher = $db->table('finance_vouchers')
            ->where('company_id', $companyId)
            ->where('id', $voucherId)
            ->get()
            ->getRowArray();

        if (!is_array($voucher) || empty($voucher)) {
            return $bundle;
        }

        $bundle['voucher'] = $voucher;

        if ($db->tableExists('finance_voucher_lines')) {
            $bundle['voucher_lines'] = $db->table('finance_voucher_lines')
                ->where('voucher_id', $voucherId)
                ->orderBy('line_no', 'ASC')
                ->get()
                ->getResultArray();
            $bundle['line_count'] = count($bundle['voucher_lines']);
        }

        if ($db->tableExists('finance_gl_ledger_entries')) {
            $ledgerRows = $db->table('finance_gl_ledger_entries')
                ->where('company_id', $companyId)
                ->where('voucher_id', $voucherId)
                ->where('deleted_at', null)
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();

            $bundle['ledger_count'] = count($ledgerRows);
            foreach ($ledgerRows as $row) {
                $bundle['ledger_entries'][] = $this->ledgerRowToUi($row);
            }
        }

        $vDebit = (float) ($voucher['total_debit'] ?? 0);
        $vCredit = (float) ($voucher['total_credit'] ?? 0);
        $gDebit = 0.0;
        $gCredit = 0.0;
        foreach ($bundle['ledger_entries'] as $entry) {
            $gDebit += (float) ($entry['Debit'] ?? 0);
            $gCredit += (float) ($entry['Credit'] ?? 0);
        }

        $status = strtolower((string) ($voucher['status'] ?? 'draft'));
        if ($status === 'posted') {
            $bundle['posting_match'] = (round($vDebit, 2) === round($gDebit, 2) && round($vCredit, 2) === round($gCredit, 2)) ? 'Matched' : 'Not Matched';
        } elseif (in_array($status, array('cancelled', 'reversed'), true)) {
            $bundle['posting_match'] = ucfirst($status);
        } else {
            $bundle['posting_match'] = 'Draft / Not Posted';
        }

        return $bundle;
    }

    private function buildPostingFlow(?array $bundle): array
    {
        if (empty($bundle) || empty($bundle['voucher'])) {
            return array(
                array('step' => 1, 'label' => 'Manual / Imported Entry', 'detail' => 'This ledger row was not linked to a voucher.', 'status' => 'done', 'at' => 'Direct GL'),
            );
        }

        $voucher = $bundle['voucher'];
        $status = strtolower((string) ($voucher['status'] ?? 'draft'));
        $createdAt = substr((string) ($voucher['created_at'] ?? ''), 0, 19);
        $postedAt = substr((string) ($voucher['posted_at'] ?? ''), 0, 19);

        $flow = array(
            array(
                'step' => 1,
                'label' => 'Voucher Created',
                'detail' => (string) ($voucher['voucher_type'] ?? 'Voucher') . ' ' . (string) ($voucher['voucher_no'] ?? '') . ' saved as draft.',
                'status' => 'done',
                'at' => $createdAt !== '' ? $createdAt : 'Created',
            ),
            array(
                'step' => 2,
                'label' => 'Voucher Lines Added',
                'detail' => ($bundle['line_count'] ?? 0) . ' line(s) with debit/credit distribution.',
                'status' => ($bundle['line_count'] ?? 0) > 0 ? 'done' : 'pending',
                'at' => ($bundle['line_count'] ?? 0) > 0 ? 'Ready' : 'Missing lines',
            ),
            array(
                'step' => 3,
                'label' => 'Voucher Posted',
                'detail' => $status === 'posted' ? 'Voucher approved and posted to accounting.' : 'Voucher is still ' . $this->displayStatus($status) . '.',
                'status' => $status === 'posted' ? 'done' : 'pending',
                'at' => $postedAt !== '' ? $postedAt : 'Not posted',
            ),
            array(
                'step' => 4,
                'label' => 'GL Ledger Generated',
                'detail' => ($bundle['ledger_count'] ?? 0) . ' ledger row(s) created from voucher lines.',
                'status' => ($bundle['ledger_count'] ?? 0) > 0 ? 'done' : ($status === 'posted' ? 'warning' : 'pending'),
                'at' => (string) ($bundle['posting_match'] ?? ''),
            ),
        );

        return $flow;
    }
}
