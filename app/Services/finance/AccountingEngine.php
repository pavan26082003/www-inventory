<?php

namespace App\Services\finance;

use CodeIgniter\Database\BaseConnection;
use Config\Finance_Database;
use App\Models\finance\FinanceVouchersModel;
use RuntimeException;

/**
 * AccountingEngine
 *
 * Backend accounting calculation, validation and ledger posting engine.
 * Keep final accounting logic here, not in the UI.
 *
 * PHP 7.4.33 compatible.
 */
class AccountingEngine
{
    /**
     * @var BaseConnection
     */
    protected $db;

    public function __construct(BaseConnection $db = null)
    {
        $this->db = $db ?: Finance_Database::ci();
    }

    /**
     * Post a balanced voucher into the ledger.
     *
     * Payload example:
     * array(
     *   'company_id' => 1,
     *   'branch_id' => null,
     *   'voucher_type' => 'payment',
     *   'voucher_date' => '2026-06-12',
     *   'reference_no' => 'REF-001',
     *   'narration' => 'Office expense paid',
     *   'created_by' => 177,
     *   'lines' => array(
     *      array('account_id' => 8, 'debit' => 1000, 'credit' => 0),
     *      array('account_id' => 1, 'debit' => 0, 'credit' => 1000),
     *   )
     * )
     */
    public function postVoucher(array $payload)
    {
        try {
            $this->validateVoucherPayload($payload);
            $companyId = (int) $payload['company_id'];
            $voucherDate = (string) $payload['voucher_date'];
            $createdBy = isset($payload['created_by']) && $payload['created_by'] !== '' ? (int) $payload['created_by'] : 0;
            $totals = $this->calculateVoucherTotals($payload['lines']);

            $periodLock = new FinancePeriodLockService($this->db);
            $periodLock->assertDatePostable($companyId, $voucherDate, 'post');

            $postingControl = new FinancePostingControlService($this->db, $periodLock);
            $postingControl->assertCanPost($companyId, array(
                'status' => 'draft',
                'voucher_date' => $voucherDate,
                'total_debit' => $totals['debit'],
                'total_credit' => $totals['credit'],
                'lines' => $payload['lines'],
            ), $createdBy, true);

            $taxCompliance = new FinanceTaxComplianceService($this->db);
            $taxCompliance->assertVoucherTaxCompliance($companyId, $payload);

            $budgetEnforcement = new FinanceBudgetEnforcementService($this->db);
            $budgetEnforcement->assertVoucherWithinBudget($companyId, array_merge($payload, array(
                'total_debit' => $totals['debit'],
            )));
        } catch (\Throwable $e) {
            return array(
                'success' => false,
                'message' => $e->getMessage(),
            );
        }

        $companyId   = (int)$payload['company_id'];
        $branchId    = isset($payload['branch_id']) && $payload['branch_id'] !== '' ? (int)$payload['branch_id'] : null;
        $voucherType = strtolower(trim((string)$payload['voucher_type']));
        $voucherDate = (string)$payload['voucher_date'];
        $createdBy   = isset($payload['created_by']) && $payload['created_by'] !== '' ? (int)$payload['created_by'] : null;
        $totals      = $this->calculateVoucherTotals($payload['lines']);

        // Ensure series + idempotency_key column exist before lookup/allocate.
        $voucherModel = new FinanceVouchersModel($this->db);

        // Idempotency: same key / source → return existing voucher (no second insert or GL post).
        $existing = $this->findIdempotentVoucher($companyId, $payload);
        if ($existing) {
            $existingId = (int) ($existing['id'] ?? 0);
            $glCount = $existingId > 0 ? $this->countGlRowsForVoucher($companyId, $existingId) : 0;
            return array(
                'success' => true,
                'message' => 'Existing voucher returned (idempotent replay).',
                'voucher_id' => $existingId,
                'voucher_no' => (string) ($existing['voucher_no'] ?? ''),
                'totals' => array(
                    'debit' => $this->money($existing['total_debit'] ?? $totals['debit']),
                    'credit' => $this->money($existing['total_credit'] ?? $totals['credit']),
                ),
                'idempotent' => true,
                'duplicate_posting' => (strtolower((string) ($existing['status'] ?? '')) === 'posted' && $glCount > 0),
            );
        }

        $this->db->transBegin();

        try {
            $voucherNo = $voucherModel->allocateVoucherNo($companyId, $voucherType);

            $idempotencyKey = $this->resolveIdempotencyKey($payload);
            $voucherData = array(
                'company_id'    => $companyId,
                'branch_id'     => $branchId,
                'voucher_no'    => $voucherNo,
                'voucher_type'  => $voucherType,
                'voucher_date'  => $voucherDate,
                'party_name'    => isset($payload['party_name']) ? trim((string)$payload['party_name']) : null,
                'reference_no'  => isset($payload['reference_no']) ? trim((string)$payload['reference_no']) : null,
                'payment_mode'  => isset($payload['payment_mode']) ? trim((string)$payload['payment_mode']) : null,
                'amount'        => $totals['debit'],
                'narration'     => isset($payload['narration']) ? trim((string)$payload['narration']) : null,
                'source_module' => isset($payload['source_module']) ? trim((string)$payload['source_module']) : null,
                'source_type'   => isset($payload['source_type']) ? trim((string)$payload['source_type']) : null,
                'source_id'     => isset($payload['source_id']) && $payload['source_id'] !== '' ? (int)$payload['source_id'] : null,
                'idempotency_key' => $idempotencyKey !== '' ? $idempotencyKey : null,
                'total_debit'   => $totals['debit'],
                'total_credit'  => $totals['credit'],
                'status'        => 'posted',
                'created_by'    => $createdBy,
                'posted_by'     => $createdBy,
                'posted_at'     => date('Y-m-d H:i:s'),
                'created_at'    => date('Y-m-d H:i:s'),
                'updated_at'    => date('Y-m-d H:i:s'),
            );

            $this->db->table('finance_vouchers')->insert($this->filterTableData('finance_vouchers', $voucherData));
            $voucherId = (int)$this->db->insertID();

            if ($voucherId <= 0) {
                throw new RuntimeException('Voucher header could not be created.');
            }

            $lineNo = 1;
            foreach ($payload['lines'] as $line) {
                $accountId = (int)$line['account_id'];
                $debit     = $this->money(isset($line['debit']) ? $line['debit'] : 0);
                $credit    = $this->money(isset($line['credit']) ? $line['credit'] : 0);
                $account   = $this->getActiveAccount($companyId, $accountId);

                if (!$account) {
                    throw new RuntimeException('Invalid or inactive account selected while inserting voucher line.');
                }

                $lineNarration = isset($line['line_narration']) ? trim((string)$line['line_narration']) : (isset($line['description']) ? trim((string)$line['description']) : null);

                $lineData = array(
                    'voucher_id'     => $voucherId,
                    'line_no'        => $lineNo,
                    'company_id'      => $companyId,
                    'branch_id'       => $branchId,
                    'account_id'      => $accountId,
                    'account_name'    => (string)($account['account_name'] ?? ''),
                    'account_code'    => (string)($account['account_code'] ?? ''),
                    'description'     => $lineNarration,
                    'line_narration'  => $lineNarration,
                    'debit'           => $debit,
                    'credit'          => $credit,
                    'subledger_id'    => !empty($line['subledger_id']) ? (int) $line['subledger_id'] : null,
                    'subledger_type'  => !empty($line['subledger_type']) ? trim((string) $line['subledger_type']) : null,
                    'bill_reference_type' => !empty($line['bill_reference_type']) ? trim((string) $line['bill_reference_type']) : null,
                    'bill_reference_id' => !empty($line['bill_reference_id']) ? (int) $line['bill_reference_id'] : null,
                    'bill_reference_no' => !empty($line['bill_reference_no']) ? trim((string) $line['bill_reference_no']) : null,
                    'created_at'      => date('Y-m-d H:i:s'),
                );

                $this->db->table('finance_voucher_lines')->insert($this->filterTableData('finance_voucher_lines', $lineData));

                if ($this->db->error()['code']) {
                    $error = $this->db->error();
                    throw new RuntimeException('Voucher line insert failed. MySQL #' . $error['code'] . ': ' . $error['message']);
                }

                $voucherLineId = (int)$this->db->insertID();
                $this->insertLedgerEntry($voucherData, $voucherId, $voucherLineId, $lineNo, $account, $lineNarration, $debit, $credit, $createdBy, $line);
                $this->updateAccountBalance($companyId, $branchId, $accountId, $voucherDate, $debit, $credit);
                $lineNo++;
            }

            $this->writeAuditLog(
                $companyId,
                $branchId,
                $voucherId,
                'voucher_posted',
                'Voucher posted through Finance Accounting Engine.',
                $payload,
                $createdBy
            );

            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Database transaction failed while posting voucher.');
            }

            $this->db->transCommit();

            (new FinanceAuditService($this->db))->log($companyId, 'voucher', $voucherId, 'posted', array(), array(
                'voucher_no' => $voucherNo,
                'source' => 'accounting_engine',
                'totals' => $totals,
            ), $createdBy);

            (new FinanceTaxComplianceService($this->db))->recordVoucherTaxLines($companyId, $voucherId, $payload, (int) ($createdBy ?? 0));

            $expenseDebit = (new FinanceBudgetEnforcementService($this->db))
                ->getExpenseDebitAmount($companyId, array_merge($payload, array('total_debit' => $totals['debit'])));
            if ($expenseDebit > 0) {
                (new FinanceBudgetEnforcementService($this->db))->recordActualSpend($companyId, $payload, $expenseDebit);
            }

            $moduleSync = (new FinanceVoucherModuleSyncService($this->db))->syncVoucherById($companyId, $voucherId, $createdBy);

            return array(
                'success'     => true,
                'message'     => 'Voucher posted successfully and synced to related modules.',
                'voucher_id'  => $voucherId,
                'voucher_no'  => $voucherNo,
                'totals'      => $totals,
                'module_sync' => $moduleSync,
            );
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'Accounting Engine postVoucher failed: ' . $e->getMessage());

            return array(
                'success' => false,
                'message' => $e->getMessage(),
            );
        }
    }

    public function getTrialBalance($companyId, $fiscalYear = null, $periodKey = null)
    {
        $companyId = (int)$companyId;

        $builder = $this->db->table('finance_account_balances b');
        $builder->select('
            a.id AS account_id,
            a.account_code,
            a.account_name,
            a.account_type,
            SUM(b.debit_total) AS debit_total,
            SUM(b.credit_total) AS credit_total,
            SUM(b.net_balance) AS net_balance
        ');
        $builder->join('finance_accounts a', 'a.id = b.account_id', 'inner');
        $builder->where('b.company_id', $companyId);

        if ($fiscalYear !== null && $fiscalYear !== '') {
            $builder->where('b.fiscal_year', $fiscalYear);
        }

        if ($periodKey !== null && $periodKey !== '') {
            $builder->where('b.period_key', $periodKey);
        }

        $builder->groupBy('a.id, a.account_code, a.account_name, a.account_type');
        $builder->orderBy('a.account_code', 'ASC');

        $rows = $builder->get()->getResultArray();

        $totalDebit = 0.00;
        $totalCredit = 0.00;

        foreach ($rows as $key => $row) {
            $rows[$key]['debit_total'] = $this->money($row['debit_total']);
            $rows[$key]['credit_total'] = $this->money($row['credit_total']);
            $rows[$key]['net_balance'] = $this->money($row['net_balance']);

            $totalDebit += $rows[$key]['debit_total'];
            $totalCredit += $rows[$key]['credit_total'];
        }

        return array(
            'success' => true,
            'rows' => $rows,
            'summary' => array(
                'total_debit' => $this->money($totalDebit),
                'total_credit' => $this->money($totalCredit),
                'difference' => $this->money($totalDebit - $totalCredit),
                'is_balanced' => $this->money($totalDebit) === $this->money($totalCredit),
            ),
        );
    }

    public function getAccountLedger($companyId, $accountId, $dateFrom = null, $dateTo = null)
    {
        $builder = $this->db->table('finance_voucher_lines vl');
        $builder->select('
            vl.id,
            vl.account_id,
            vl.debit,
            vl.credit,
            vl.line_narration,
            v.voucher_no,
            v.voucher_type,
            v.voucher_date,
            v.reference_no,
            v.narration
        ');
        $builder->join('finance_vouchers v', 'v.id = vl.voucher_id', 'inner');
        $builder->where('v.company_id', (int)$companyId);
        $builder->where('vl.account_id', (int)$accountId);
        $builder->where('v.status', 'posted');

        if ($dateFrom !== null && $dateFrom !== '') {
            $builder->where('v.voucher_date >=', $dateFrom);
        }

        if ($dateTo !== null && $dateTo !== '') {
            $builder->where('v.voucher_date <=', $dateTo);
        }

        $builder->orderBy('v.voucher_date', 'ASC');
        $builder->orderBy('vl.id', 'ASC');

        return array(
            'success' => true,
            'rows' => $builder->get()->getResultArray(),
        );
    }

    protected function validateVoucherPayload(array $payload)
    {
        if (empty($payload['company_id'])) {
            throw new RuntimeException('Company is required.');
        }

        if (empty($payload['voucher_type'])) {
            throw new RuntimeException('Voucher type is required.');
        }

        if (empty($payload['voucher_date']) || strtotime((string)$payload['voucher_date']) === false) {
            throw new RuntimeException('Valid voucher date is required.');
        }

        if (empty($payload['lines']) || !is_array($payload['lines']) || count($payload['lines']) < 2) {
            throw new RuntimeException('At least two voucher lines are required.');
        }

        $allowedTypes = array(
            'payment',
            'receipt',
            'journal',
            'contra',
            'purchase',
            'sales',
            'debit_note',
            'credit_note',
            'opening',
        );

        $voucherType = strtolower(trim((string)$payload['voucher_type']));

        if (!in_array($voucherType, $allowedTypes, true)) {
            throw new RuntimeException('Invalid voucher type.');
        }

        $totals = $this->calculateVoucherTotals($payload['lines']);

        if ($totals['debit'] <= 0 || $totals['credit'] <= 0) {
            throw new RuntimeException('Debit and credit totals must be greater than zero.');
        }

        if (abs($totals['debit'] - $totals['credit']) > 0.001) {
            throw new RuntimeException('Voucher is not balanced. Debit and credit must be equal.');
        }

        foreach ($payload['lines'] as $line) {
            if (empty($line['account_id'])) {
                throw new RuntimeException('Account is required for every voucher line.');
            }

            $debit = $this->money(isset($line['debit']) ? $line['debit'] : 0);
            $credit = $this->money(isset($line['credit']) ? $line['credit'] : 0);

            if ($debit > 0 && $credit > 0) {
                throw new RuntimeException('One voucher line cannot have both debit and credit.');
            }

            if ($debit <= 0 && $credit <= 0) {
                throw new RuntimeException('Each voucher line must have either debit or credit.');
            }

            $account = $this->getActiveAccount((int)$payload['company_id'], (int)$line['account_id']);

            if (!$account) {
                throw new RuntimeException('Invalid or inactive account selected.');
            }
        }
    }

    protected function calculateVoucherTotals(array $lines)
    {
        $totalDebit = 0.00;
        $totalCredit = 0.00;

        foreach ($lines as $line) {
            $totalDebit += $this->money(isset($line['debit']) ? $line['debit'] : 0);
            $totalCredit += $this->money(isset($line['credit']) ? $line['credit'] : 0);
        }

        return array(
            'debit' => $this->money($totalDebit),
            'credit' => $this->money($totalCredit),
        );
    }

    protected function insertLedgerEntry(array $voucherData, $voucherId, $voucherLineId, $lineNo, array $account, $particulars, $debit, $credit, $createdBy, array $line = array())
    {
        if (!$this->db->tableExists('finance_gl_ledger_entries')) {
            return;
        }

        $fiscalYear = !empty($voucherData['fiscal_year'])
            ? (string) $voucherData['fiscal_year']
            : $this->resolveFiscalYearForVoucher((int) $voucherData['company_id'], $voucherData);

        $entry = array(
            'company_id'      => (int)$voucherData['company_id'],
            'branch_id'       => isset($voucherData['branch_id']) && $voucherData['branch_id'] !== '' ? (int)$voucherData['branch_id'] : null,
            'ledger_date'     => (string)$voucherData['voucher_date'],
            'fiscal_year'     => $fiscalYear,
            'voucher_no'      => (string)$voucherData['voucher_no'],
            'voucher_id'      => (int)$voucherId,
            'voucher_line_id' => $voucherLineId > 0 ? (int)$voucherLineId : null,
            'account_id'      => (int)($account['id'] ?? 0),
            'subledger_id'    => !empty($line['subledger_id']) ? (int) $line['subledger_id'] : null,
            'subledger_type'  => !empty($line['subledger_type']) ? trim((string) $line['subledger_type']) : null,
            'account_code'    => (string)($account['account_code'] ?? ''),
            'account_name'    => (string)($account['account_name'] ?? ''),
            'particulars'     => $particulars !== null && $particulars !== '' ? (string)$particulars : (string)($voucherData['narration'] ?? ''),
            'debit'           => $this->money($debit),
            'credit'          => $this->money($credit),
            'balance'         => $this->money($debit - $credit),
            'status'          => 'posted',
            'source_module'   => !empty($voucherData['source_module']) ? (string)$voucherData['source_module'] : 'accounting_engine',
            'source_type'     => !empty($voucherData['source_type']) ? (string)$voucherData['source_type'] : 'voucher_post',
            'source_id'       => !empty($voucherData['source_id']) ? (int)$voucherData['source_id'] : (int)$voucherId,
            'created_by'      => $createdBy !== null ? (int)$createdBy : null,
            'updated_by'      => $createdBy !== null ? (int)$createdBy : null,
            'created_at'      => date('Y-m-d H:i:s'),
            'updated_at'      => date('Y-m-d H:i:s'),
            'deleted_at'      => null,
        );

        $this->db->table('finance_gl_ledger_entries')->insert($this->filterTableData('finance_gl_ledger_entries', $entry));
        if ($this->db->error()['code']) {
            $error = $this->db->error();
            throw new RuntimeException('GL ledger entry insert failed. MySQL #' . $error['code'] . ': ' . $error['message']);
        }
    }

    protected function updateAccountBalance($companyId, $branchId, $accountId, $voucherDate, $debit, $credit)
    {
        $account = $this->getActiveAccount($companyId, $accountId);

        if (!$account) {
            throw new RuntimeException('Account not found while updating balance.');
        }

        $fiscalYear = $this->getFiscalYear($voucherDate);
        $periodKey = date('Y-m', strtotime($voucherDate));
        $balanceImpact = $this->calculateNetImpact($account['account_type'], $debit, $credit);

        $builder = $this->db->table('finance_account_balances')
            ->where('company_id', $companyId)
            ->where('account_id', $accountId)
            ->where('fiscal_year', $fiscalYear)
            ->where('period_key', $periodKey);

        if ($branchId === null) {
            $builder->where('branch_id IS NULL', null, false);
        } else {
            $builder->where('branch_id', $branchId);
        }

        $existing = $builder->get()->getRowArray();

        if ($existing) {
            $this->db->table('finance_account_balances')
                ->where('id', (int)$existing['id'])
                ->update(array(
                    'debit_total'  => $this->money($existing['debit_total'] + $debit),
                    'credit_total' => $this->money($existing['credit_total'] + $credit),
                    'net_balance'  => $this->money($existing['net_balance'] + $balanceImpact),
                    'updated_at'   => date('Y-m-d H:i:s'),
                ));

            return;
        }

        $this->db->table('finance_account_balances')->insert(array(
            'company_id'    => $companyId,
            'branch_id'     => $branchId,
            'account_id'    => $accountId,
            'fiscal_year'   => $fiscalYear,
            'period_key'    => $periodKey,
            'debit_total'   => $debit,
            'credit_total'  => $credit,
            'net_balance'   => $balanceImpact,
            'updated_at'    => date('Y-m-d H:i:s'),
        ));
    }

    protected function calculateNetImpact($accountType, $debit, $credit)
    {
        $accountType = strtolower((string)$accountType);

        if ($accountType === 'asset' || $accountType === 'expense') {
            return $this->money($debit - $credit);
        }

        if ($accountType === 'liability' || $accountType === 'equity' || $accountType === 'income') {
            return $this->money($credit - $debit);
        }

        throw new RuntimeException('Invalid account type for balance calculation.');
    }

    /**
     * Resolve an active account for posting.
     * Prefers canonical COA (finance_gl_accounts); falls back to legacy finance_accounts
     * only when no GL row exists for that id (keeps bank-payment ensureAccount paths working).
     */
    protected function getActiveAccount($companyId, $accountId)
    {
        $companyId = (int) $companyId;
        $accountId = (int) $accountId;
        if ($accountId <= 0) {
            return null;
        }

        if ($this->db->tableExists('finance_gl_accounts')) {
            $builder = $this->db->table('finance_gl_accounts')
                ->where('company_id', $companyId)
                ->where('id', $accountId);
            if ($this->db->fieldExists('deleted_at', 'finance_gl_accounts')) {
                $builder->where('deleted_at', null);
            }
            $glRow = $builder->get()->getRowArray();
            if (is_array($glRow) && !empty($glRow['id'])) {
                $status = strtolower(trim((string) ($glRow['status'] ?? 'active')));
                if ($status !== '' && $status !== 'active') {
                    return null;
                }
                if ($this->db->fieldExists('posting_allowed', 'finance_gl_accounts')
                    && array_key_exists('posting_allowed', $glRow)
                    && $glRow['posting_allowed'] !== null
                    && (int) $glRow['posting_allowed'] === 0
                ) {
                    return null;
                }
                return $glRow;
            }
        }

        if ($this->db->tableExists('finance_accounts')) {
            return $this->db->table('finance_accounts')
                ->where('company_id', $companyId)
                ->where('id', $accountId)
                ->where('is_active', 1)
                ->get()
                ->getRowArray();
        }

        return null;
    }

    /**
     * Allocate the next voucher number via the canonical series engine.
     * Preserves production prefixes (PV/RV/JV/…). Does not rewrite historical numbers.
     * $voucherDate is unused — series uses calendar year like FinanceVouchersModel::generateVoucherNo.
     */
    protected function generateVoucherNumber($companyId, $voucherType, $voucherDate)
    {
        $model = new FinanceVouchersModel($this->db);
        return $model->allocateVoucherNo((int) $companyId, strtolower(trim((string) $voucherType)));
    }

    /**
     * @return array|null Existing non-cancelled voucher for the same idempotency/source key
     */
    protected function findIdempotentVoucher($companyId, array $payload)
    {
        if (!$this->db->tableExists('finance_vouchers')) {
            return null;
        }

        $companyId = (int) $companyId;
        $key = $this->resolveIdempotencyKey($payload);

        try {
            if ($key !== '' && $this->db->fieldExists('idempotency_key', 'finance_vouchers')) {
                $byKey = $this->db->table('finance_vouchers')
                    ->where('company_id', $companyId)
                    ->where('idempotency_key', $key)
                    ->where('status !=', 'cancelled')
                    ->orderBy('id', 'DESC')
                    ->get(1)
                    ->getRowArray();
                if (is_array($byKey) && !empty($byKey['id'])) {
                    return $byKey;
                }
            }

            $sourceModule = isset($payload['source_module']) ? trim((string) $payload['source_module']) : '';
            $sourceType = isset($payload['source_type']) ? trim((string) $payload['source_type']) : '';
            $sourceId = isset($payload['source_id']) && $payload['source_id'] !== '' ? (int) $payload['source_id'] : 0;
            if ($sourceModule !== '' && $sourceType !== '' && $sourceId > 0) {
                $bySource = $this->db->table('finance_vouchers')
                    ->where('company_id', $companyId)
                    ->where('source_module', $sourceModule)
                    ->where('source_type', $sourceType)
                    ->where('source_id', $sourceId)
                    ->where('status !=', 'cancelled')
                    ->orderBy('id', 'DESC')
                    ->get(1)
                    ->getRowArray();
                if (is_array($bySource) && !empty($bySource['id'])) {
                    return $bySource;
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'AccountingEngine idempotency lookup failed: ' . $e->getMessage());
        }

        return null;
    }

    protected function resolveIdempotencyKey(array $payload)
    {
        if (isset($payload['idempotency_key']) && trim((string) $payload['idempotency_key']) !== '') {
            return trim((string) $payload['idempotency_key']);
        }
        $sourceModule = isset($payload['source_module']) ? trim((string) $payload['source_module']) : '';
        $sourceType = isset($payload['source_type']) ? trim((string) $payload['source_type']) : '';
        $sourceId = isset($payload['source_id']) && $payload['source_id'] !== '' ? (int) $payload['source_id'] : 0;
        if ($sourceModule !== '' && $sourceType !== '' && $sourceId > 0) {
            return $sourceModule . ':' . $sourceType . ':' . $sourceId;
        }
        return '';
    }

    protected function getFiscalYear($date)
    {
        $timestamp = strtotime($date);
        $year = (int)date('Y', $timestamp);
        $month = (int)date('m', $timestamp);

        if ($month >= 4) {
            return $year . '-' . ($year + 1);
        }

        return ($year - 1) . '-' . $year;
    }

    protected function writeAuditLog($companyId, $branchId, $voucherId, $action, $description, array $payload, $createdBy = null)
    {
        $this->db->table('finance_engine_audit_logs')->insert(array(
            'company_id'   => $companyId,
            'branch_id'    => $branchId,
            'voucher_id'   => $voucherId,
            'action'       => $action,
            'description'  => $description,
            'payload_json' => json_encode($payload),
            'created_by'   => $createdBy,
            'created_at'   => date('Y-m-d H:i:s'),
        ));
    }

    protected function filterTableData($table, array $data)
    {
        $fields = $this->db->getFieldNames((string)$table);
        $filtered = array();

        foreach ($data as $key => $value) {
            if (in_array((string)$key, $fields, true)) {
                $filtered[$key] = $value;
            }
        }

        return $filtered;
    }

    protected function money($value)
    {
        return round((float)$value, 2);
    }

    public function rebuildAccountBalancesFromLedger($companyId)
    {
        $companyId = (int) $companyId;

        if (!$this->db->tableExists('finance_gl_ledger_entries') || !$this->db->tableExists('finance_account_balances')) {
            return array(
                'success' => false,
                'message' => 'Ledger or balance tables are not installed.',
            );
        }

        try {
            return (new FinanceVoucherModuleSyncService($this->db))->rebuildAccountBalancesFromLedger($companyId);
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => $e->getMessage());
        }
    }

    /**
     * Post an existing draft/approved voucher through the unified Finance posting engine.
     * Manual vouchers and module-created drafts share this path (section 8).
     *
     * @return array{success:bool,message:string,voucher?:array,posting_summary?:array}
     */
    public function postExistingVoucher($companyId, $voucherId, $userId = 0, array $options = array())
    {
        $companyId = (int) $companyId;
        $voucherId = (int) $voucherId;
        $userId = (int) $userId;
        $this->ensureGlFiscalYearColumn();

        $voucher = $this->loadVoucherWithLines($companyId, $voucherId);
        if (!$voucher) {
            return array('success' => false, 'message' => 'Voucher not found.');
        }

        $status = strtolower((string) ($voucher['status'] ?? 'draft'));
        $existingGl = $this->countGlRowsForVoucher($companyId, $voucherId);

        if ($status === 'posted' && $existingGl > 0) {
            return array(
                'success' => false,
                'message' => 'Voucher is already posted. Duplicate posting is blocked. Use reverse or an adjustment voucher for corrections.',
                'voucher_id' => $voucherId,
                'duplicate_posting' => true,
                'posting_summary' => $this->buildPostingSummary($companyId, $voucherId, $voucher, $existingGl, array()),
            );
        }

        if ($status === 'cancelled' || $status === 'reversed') {
            return array('success' => false, 'message' => 'Cancelled or reversed vouchers cannot be posted.');
        }

        try {
            $approvalBypass = !empty($options['approval_bypass']);
            $periodLock = new FinancePeriodLockService($this->db);
            $periodLock->assertDatePostable($companyId, (string) ($voucher['voucher_date'] ?? ''), 'post');

            $postingControl = new FinancePostingControlService($this->db, $periodLock);
            $postingControl->assertCanPost($companyId, $voucher, $userId, $approvalBypass);

            $taxCompliance = new FinanceTaxComplianceService($this->db);
            $taxCompliance->assertVoucherTaxCompliance($companyId, $voucher);
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => $e->getMessage());
        }

        $sourceType = trim((string) ($voucher['source_type'] ?? ''));
        if ($sourceType === '') {
            $sourceType = 'manual';
        }
        $sourceModule = trim((string) ($voucher['source_module'] ?? ''));
        if ($sourceModule === '') {
            $sourceModule = 'finance';
        }

        $fiscalYear = $this->resolveFiscalYearForVoucher($companyId, $voucher);
        $now = date('Y-m-d H:i:s');

        $this->db->transBegin();

        try {
            $update = array(
                'status' => 'posted',
                'posted_at' => $now,
                'posted_by' => $userId > 0 ? $userId : null,
                'updated_by' => $userId > 0 ? $userId : null,
                'updated_at' => $now,
                'source_type' => $sourceType,
                'source_module' => $sourceModule,
            );
            if ($this->db->fieldExists('fiscal_year', 'finance_vouchers') && empty($voucher['fiscal_year'])) {
                $update['fiscal_year'] = $fiscalYear;
            }

            $this->db->table('finance_vouchers')
                ->where('company_id', $companyId)
                ->where('id', $voucherId)
                ->update($this->filterTableData('finance_vouchers', $update));

            $voucher = $this->loadVoucherWithLines($companyId, $voucherId);
            $glCreated = $this->writeGlEntriesForExistingVoucher($voucher, $userId, $sourceType, $sourceModule, $fiscalYear);

            $taxCompliance = new FinanceTaxComplianceService($this->db);
            $taxCompliance->recordVoucherTaxLines($companyId, $voucherId, $voucher, $userId);

            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Database transaction failed while posting voucher.');
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'AccountingEngine postExistingVoucher failed: ' . $e->getMessage());
            return array('success' => false, 'message' => $e->getMessage());
        }

        (new FinanceAuditService($this->db))->log(
            $companyId,
            'voucher',
            $voucherId,
            'posted',
            array('status' => $status),
            array(
                'status' => 'posted',
                'voucher_no' => (string) ($voucher['voucher_no'] ?? ''),
                'total_debit' => (float) ($voucher['total_debit'] ?? 0),
                'total_credit' => (float) ($voucher['total_credit'] ?? 0),
                'source' => 'unified_posting_engine',
                'gl_entries_created' => $glCreated,
            ),
            $userId
        );

        $moduleSync = (new FinanceVoucherModuleSyncService($this->db))->syncVoucherById($companyId, $voucherId, $userId > 0 ? $userId : null);
        $voucher = $this->loadVoucherWithLines($companyId, $voucherId);
        $glCount = $this->countGlRowsForVoucher($companyId, $voucherId);

        return array(
            'success' => true,
            'message' => 'Voucher posted through unified Finance posting engine.',
            'voucher' => $voucher,
            'voucher_id' => $voucherId,
            'voucher_no' => (string) ($voucher['voucher_no'] ?? ''),
            'locked' => true,
            'posting_summary' => $this->buildPostingSummary($companyId, $voucherId, $voucher, $glCount, is_array($moduleSync) ? $moduleSync : array()),
        );
    }

    public function getPostingSummaryForVoucher($companyId, $voucherId)
    {
        $companyId = (int) $companyId;
        $voucherId = (int) $voucherId;
        $voucher = $this->loadVoucherWithLines($companyId, $voucherId);
        if (!$voucher) {
            throw new RuntimeException('Voucher not found.');
        }
        $glCount = $this->countGlRowsForVoucher($companyId, $voucherId);
        return $this->buildPostingSummary($companyId, $voucherId, $voucher, $glCount, array());
    }

    protected function loadVoucherWithLines($companyId, $voucherId)
    {
        $voucher = $this->db->table('finance_vouchers')
            ->where('company_id', (int) $companyId)
            ->where('id', (int) $voucherId)
            ->get()
            ->getRowArray();
        if (!$voucher) {
            return null;
        }
        $voucher['lines'] = $this->db->table('finance_voucher_lines')
            ->where('voucher_id', (int) $voucherId)
            ->orderBy('line_no', 'ASC')
            ->get()
            ->getResultArray();
        return $voucher;
    }

    protected function countGlRowsForVoucher($companyId, $voucherId)
    {
        if (!$this->db->tableExists('finance_gl_ledger_entries')) {
            return 0;
        }
        $builder = $this->db->table('finance_gl_ledger_entries')
            ->where('company_id', (int) $companyId)
            ->where('voucher_id', (int) $voucherId);
        if ($this->db->fieldExists('deleted_at', 'finance_gl_ledger_entries')) {
            $builder->where('deleted_at', null);
        }
        return (int) $builder->countAllResults();
    }

    protected function writeGlEntriesForExistingVoucher(array $voucher, $userId, $sourceType, $sourceModule, $fiscalYear)
    {
        if (!$this->db->tableExists('finance_gl_ledger_entries')) {
            throw new RuntimeException('finance_gl_ledger_entries table is missing.');
        }

        $companyId = (int) ($voucher['company_id'] ?? 0);
        $voucherId = (int) ($voucher['id'] ?? 0);
        if ($this->countGlRowsForVoucher($companyId, $voucherId) > 0) {
            throw new RuntimeException('Posted General Ledger entries already exist for this voucher. Never delete them; reverse or adjust instead.');
        }

        $created = 0;
        $now = date('Y-m-d H:i:s');
        $lines = isset($voucher['lines']) && is_array($voucher['lines']) ? $voucher['lines'] : array();
        $totalDebit = 0.0;
        $totalCredit = 0.0;

        foreach ($lines as $line) {
            $debit = $this->money(isset($line['debit']) ? $line['debit'] : 0);
            $credit = $this->money(isset($line['credit']) ? $line['credit'] : 0);
            if ($debit <= 0 && $credit <= 0) {
                continue;
            }
            $totalDebit += $debit;
            $totalCredit += $credit;

            $entry = array(
                'company_id' => $companyId,
                'branch_id' => isset($voucher['branch_id']) && $voucher['branch_id'] !== '' ? (int) $voucher['branch_id'] : null,
                'ledger_date' => isset($voucher['voucher_date']) ? $voucher['voucher_date'] : date('Y-m-d'),
                'voucher_no' => (string) ($voucher['voucher_no'] ?? ''),
                'voucher_id' => $voucherId,
                'voucher_line_id' => isset($line['id']) ? (int) $line['id'] : null,
                'account_id' => isset($line['account_id']) && $line['account_id'] !== '' ? (int) $line['account_id'] : null,
                'subledger_id' => !empty($line['subledger_id']) ? (int) $line['subledger_id'] : null,
                'subledger_type' => !empty($line['subledger_type']) ? trim((string) $line['subledger_type']) : null,
                'account_code' => isset($line['account_code']) ? $line['account_code'] : null,
                'account_name' => isset($line['account_name']) ? $line['account_name'] : '',
                'particulars' => isset($line['description']) && $line['description'] !== ''
                    ? $line['description']
                    : (isset($voucher['narration']) ? $voucher['narration'] : null),
                'debit' => $debit,
                'credit' => $credit,
                'balance' => $this->money($debit - $credit),
                'status' => 'posted',
                'source_module' => $sourceModule,
                'source_type' => $sourceType,
                'source_id' => $voucherId > 0 ? $voucherId : null,
                'fiscal_year' => $fiscalYear,
                'created_by' => $userId > 0 ? $userId : null,
                'updated_by' => $userId > 0 ? $userId : null,
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            );

            $this->db->table('finance_gl_ledger_entries')->insert($this->filterTableData('finance_gl_ledger_entries', $entry));
            if ($this->db->error()['code']) {
                $error = $this->db->error();
                throw new RuntimeException('GL ledger entry insert failed. MySQL #' . $error['code'] . ': ' . $error['message']);
            }
            $created++;
        }

        if ($created < 2) {
            throw new RuntimeException('Posting requires at least two General Ledger lines.');
        }
        if (abs($totalDebit - $totalCredit) > 0.01) {
            throw new RuntimeException('Cannot post unbalanced voucher to General Ledger.');
        }

        return $created;
    }

    protected function buildPostingSummary($companyId, $voucherId, array $voucher, $glCount, array $moduleSync)
    {
        $glRows = array();
        if ($this->db->tableExists('finance_gl_ledger_entries')) {
            $builder = $this->db->table('finance_gl_ledger_entries')
                ->where('company_id', (int) $companyId)
                ->where('voucher_id', (int) $voucherId);
            if ($this->db->fieldExists('deleted_at', 'finance_gl_ledger_entries')) {
                $builder->where('deleted_at', null);
            }
            $glRows = $builder->orderBy('id', 'ASC')->get()->getResultArray();
        }

        return array(
            'voucher_id' => (int) $voucherId,
            'voucher_no' => (string) ($voucher['voucher_no'] ?? ''),
            'voucher_date' => (string) ($voucher['voucher_date'] ?? ''),
            'status' => (string) ($voucher['status'] ?? ''),
            'locked' => strtolower((string) ($voucher['status'] ?? '')) === 'posted',
            'total_debit' => round((float) ($voucher['total_debit'] ?? 0), 2),
            'total_credit' => round((float) ($voucher['total_credit'] ?? 0), 2),
            'gl_entry_count' => (int) $glCount,
            'gl_entries' => $glRows,
            'source_type' => (string) ($voucher['source_type'] ?? 'manual'),
            'source_module' => (string) ($voucher['source_module'] ?? 'finance'),
            'company_id' => (int) ($voucher['company_id'] ?? $companyId),
            'branch_id' => isset($voucher['branch_id']) ? $voucher['branch_id'] : null,
            'fiscal_year' => (string) ($voucher['fiscal_year'] ?? ''),
            'module_sync' => $moduleSync,
            'correction_options' => array('reverse', 'cancel_before_post_with_approval', 'adjustment_voucher'),
        );
    }

    protected function resolveFiscalYearForVoucher($companyId, array $voucher)
    {
        if (!empty($voucher['fiscal_year'])) {
            return (string) $voucher['fiscal_year'];
        }
        $date = (string) ($voucher['voucher_date'] ?? date('Y-m-d'));
        if ($this->db->tableExists('finance_fiscal_periods')) {
            $row = $this->db->table('finance_fiscal_periods')
                ->select('fiscal_year')
                ->where('company_id', (int) $companyId)
                ->where('period_start <=', $date)
                ->where('period_end >=', $date)
                ->orderBy('id', 'DESC')
                ->get()
                ->getRowArray();
            if (!empty($row['fiscal_year'])) {
                return (string) $row['fiscal_year'];
            }
        }
        return $this->getFiscalYear($date);
    }

    protected function ensureGlFiscalYearColumn()
    {
        static $done = false;
        if ($done || !$this->db->tableExists('finance_gl_ledger_entries')) {
            return;
        }
        $done = true;
        try {
            if (!$this->db->fieldExists('fiscal_year', 'finance_gl_ledger_entries')) {
                $this->db->query("ALTER TABLE `finance_gl_ledger_entries` ADD COLUMN `fiscal_year` VARCHAR(20) NULL DEFAULT NULL AFTER `ledger_date`");
            }
        } catch (\Throwable $e) {
            // Non-fatal.
        }
        if (method_exists($this->db, 'resetDataCache')) {
            $this->db->resetDataCache();
        }
    }

}
