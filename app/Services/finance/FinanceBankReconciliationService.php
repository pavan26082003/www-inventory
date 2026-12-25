<?php

namespace App\Services\finance;

use Config\Finance_Database;
use CodeIgniter\Database\BaseConnection;
use RuntimeException;

/**
 * Bank reconciliation: match statement lines, finalize recon, unreconciled report.
 * PHP 7.4.33 compatible.
 */
class FinanceBankReconciliationService
{
    /** @var BaseConnection */
    protected $db;

    /** @var FinanceBankStatementService */
    protected $statements;

    public function __construct(BaseConnection $db = null)
    {
        $this->db = $db ?: Finance_Database::ci();
        $this->statements = new FinanceBankStatementService($this->db);
    }

    public function autoMatchImport(int $companyId, int $importId): array
    {
        return $this->statements->autoMatch($companyId, $importId);
    }

    public function manualMatch(int $companyId, int $statementLineId, int $ledgerEntryId, int $userId = 0): array
    {
        if (!$this->db->tableExists('finance_bank_statement_lines')) {
            throw new RuntimeException('Bank statement lines table not found.');
        }

        $line = $this->db->table('finance_bank_statement_lines')
            ->where('company_id', (int) $companyId)
            ->where('id', (int) $statementLineId)
            ->get()
            ->getRowArray();

        if (!is_array($line)) {
            throw new RuntimeException('Bank statement line not found.');
        }

        $matchStatus = strtolower((string) ($line['match_status'] ?? 'unmatched'));
        if ($matchStatus !== 'unmatched') {
            throw new RuntimeException('Bank statement line is already ' . $matchStatus . '.');
        }
        if ($ledgerEntryId <= 0) {
            throw new RuntimeException('A posted bank/cash ledger entry is required to match.');
        }
        if (!$this->db->tableExists('finance_gl_ledger_entries')) {
            throw new RuntimeException('General Ledger is required for bank matching.');
        }

        $ledger = $this->db->table('finance_gl_ledger_entries')
            ->where('company_id', (int) $companyId)
            ->where('id', (int) $ledgerEntryId)
            ->get()
            ->getRowArray();
        if (!is_array($ledger)) {
            throw new RuntimeException('Ledger entry not found for this company.');
        }

        $this->assertCompatibleBankMatch($companyId, $line, $ledger);

        $this->db->table('finance_bank_statement_lines')
            ->where('id', (int) $statementLineId)
            ->where('company_id', (int) $companyId)
            ->update(array(
                'match_status' => 'matched',
                'matched_ledger_id' => (int) ($ledger['id'] ?? 0),
                'matched_voucher_id' => (int) ($ledger['voucher_id'] ?? 0),
                'updated_at' => date('Y-m-d H:i:s'),
            ));

        return array(
            'statement_line_id' => (int) $statementLineId,
            'ledger_entry_id' => (int) ($ledger['id'] ?? 0),
            'voucher_id' => (int) ($ledger['voucher_id'] ?? 0),
            'message' => 'Bank statement line matched to ledger entry.',
        );
    }

    public function finalizeReconciliation(int $companyId, int $reconId, int $userId = 0): array
    {
        if (!$this->db->tableExists('finance_bc_bank_reconciliations')) {
            throw new RuntimeException('Bank reconciliation table not found.');
        }

        $recon = $this->db->table('finance_bc_bank_reconciliations')
            ->where('company_id', (int) $companyId)
            ->where('id', (int) $reconId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        if (!is_array($recon)) {
            throw new RuntimeException('Reconciliation record not found.');
        }

        $book = round((float) ($recon['book_balance'] ?? 0), 2);
        $bank = round((float) ($recon['bank_balance'] ?? 0), 2);
        $difference = round($bank - $book, 2);

        $status = abs($difference) <= 0.01 ? 'Reconciled' : 'Mismatch';

        $this->db->table('finance_bc_bank_reconciliations')
            ->where('id', (int) $reconId)
            ->update(array(
                'difference_amount' => $difference,
                'status' => $status,
                'reconciled_at' => $status === 'Reconciled' ? date('Y-m-d H:i:s') : null,
                'reconciled_by' => $userId > 0 ? $userId : null,
                'updated_at' => date('Y-m-d H:i:s'),
            ));

        return array(
            'recon_id' => (int) $reconId,
            'book_balance' => $book,
            'bank_balance' => $bank,
            'difference_amount' => $difference,
            'status' => $status,
            'message' => $status === 'Reconciled'
                ? 'Bank account reconciled successfully.'
                : 'Reconciliation saved with outstanding difference.',
        );
    }

    public function getUnreconciledReport(int $companyId, array $filters = array()): array
    {
        $bankAccount = trim((string) ($filters['bank_account'] ?? ''));
        $from = trim((string) ($filters['from_date'] ?? ''));
        $to = trim((string) ($filters['to_date'] ?? ''));

        $statementLines = array();
        if ($this->db->tableExists('finance_bank_statement_lines')) {
            $builder = $this->db->table('finance_bank_statement_lines')
                ->where('company_id', (int) $companyId)
                ->where('match_status', 'unmatched');
            if ($from !== '') {
                $builder->where('txn_date >=', $from);
            }
            if ($to !== '') {
                $builder->where('txn_date <=', $to);
            }
            $statementLines = $builder->orderBy('txn_date', 'DESC')->limit(100)->get()->getResultArray();
        }

        $ledgerLines = array();
        if ($this->db->tableExists('finance_gl_ledger_entries')) {
            $builder = $this->db->table('finance_gl_ledger_entries le')
                ->select('le.*')
                ->where('le.company_id', (int) $companyId);
            if ($this->db->tableExists('finance_gl_accounts')) {
                $builder->join('finance_gl_accounts ga', 'ga.id = le.account_id AND ga.company_id = le.company_id', 'left')
                    ->groupStart()
                        ->like('ga.account_name', 'bank', 'both')
                        ->orLike('ga.parent_account', 'bank', 'both')
                        ->orLike('le.account_name', 'bank', 'both')
                    ->groupEnd();
            }
            if ($bankAccount !== '') {
                $builder->like('le.account_name', $bankAccount, 'both');
            }
            if ($from !== '') {
                $builder->where('le.ledger_date >=', $from);
            }
            if ($to !== '') {
                $builder->where('le.ledger_date <=', $to);
            }
            $ledgerLines = $builder->orderBy('le.ledger_date', 'DESC')->limit(100)->get()->getResultArray();
        }

        $pendingRecons = array();
        if ($this->db->tableExists('finance_bc_bank_reconciliations')) {
            $builder = $this->db->table('finance_bc_bank_reconciliations')
                ->where('company_id', (int) $companyId)
                ->where('deleted_at', null)
                ->whereIn('status', array('Pending', 'Mismatch', 'Draft'));
            if ($bankAccount !== '') {
                $builder->like('bank_account', $bankAccount, 'both');
            }
            $pendingRecons = $builder->orderBy('statement_date', 'DESC')->limit(50)->get()->getResultArray();
        }

        return array(
            'unmatched_statement_lines' => $statementLines,
            'unmatched_statement_count' => count($statementLines),
            'unmatched_ledger_lines' => $ledgerLines,
            'unmatched_ledger_count' => count($ledgerLines),
            'pending_reconciliations' => $pendingRecons,
            'pending_reconciliation_count' => count($pendingRecons),
            'generated_at' => date('Y-m-d H:i:s'),
        );
    }

    /**
     * Require same company, unmatched line, posted bank/cash GL, compatible amount,
     * and a 14-day date window. A ₹1 bank line cannot match a ₹1,18,000 Purchase entry.
     */
    protected function assertCompatibleBankMatch(int $companyId, array $line, array $ledger)
    {
        $lineCompany = (int) ($line['company_id'] ?? 0);
        $ledgerCompany = (int) ($ledger['company_id'] ?? 0);
        if ($lineCompany !== $companyId || $ledgerCompany !== $companyId) {
            throw new RuntimeException('Bank match must stay inside the same company.');
        }

        if ($this->db->fieldExists('deleted_at', 'finance_gl_ledger_entries') && !empty($ledger['deleted_at'])) {
            throw new RuntimeException('Deleted ledger entries cannot be matched.');
        }
        $glStatus = strtolower((string) ($ledger['status'] ?? 'posted'));
        if ($glStatus !== '' && $glStatus !== 'posted') {
            throw new RuntimeException('Only posted ledger entries can be matched. Status is ' . $glStatus . '.');
        }

        $account = $this->loadGlAccount($companyId, (int) ($ledger['account_id'] ?? 0));
        $accountName = strtolower(trim((string) ($account['account_name'] ?? ($ledger['account_name'] ?? ''))));
        $accountCode = strtolower(trim((string) ($account['account_code'] ?? ($ledger['account_code'] ?? ''))));
        $role = strtolower(trim((string) ($account['ledger_role'] ?? '')));
        $isBankCash = in_array($role, array('bank', 'cash'), true)
            || strpos($accountName, 'bank') !== false
            || strpos($accountName, 'cash') !== false
            || strpos($accountName, 'hdfc') !== false
            || strpos($accountName, 'icici') !== false
            || strpos($accountName, 'sbi') !== false
            || strpos($accountCode, 'bank') !== false
            || strpos($accountCode, 'cash') !== false;
        if (!$isBankCash) {
            throw new RuntimeException('Bank statement lines can only match bank or cash ledger entries, not ' . trim((string) ($account['account_name'] ?? 'this account')) . '.');
        }

        $expectedAccountId = $this->resolveStatementBankLedgerId($companyId, $line);
        $ledgerAccountId = (int) ($ledger['account_id'] ?? 0);
        if ($expectedAccountId > 0 && $ledgerAccountId > 0 && $expectedAccountId !== $ledgerAccountId) {
            throw new RuntimeException('Bank line belongs to a different bank account than the selected ledger entry.');
        }

        $stmtDebit = round((float) ($line['debit'] ?? 0), 2);
        $stmtCredit = round((float) ($line['credit'] ?? 0), 2);
        $bookDebit = round((float) ($ledger['debit'] ?? 0), 2);
        $bookCredit = round((float) ($ledger['credit'] ?? 0), 2);
        $compatible = false;
        if ($stmtCredit > 0.009 && abs($stmtCredit - $bookDebit) <= 0.01) {
            $compatible = true;
        }
        if ($stmtDebit > 0.009 && abs($stmtDebit - $bookCredit) <= 0.01) {
            $compatible = true;
        }
        if (!$compatible) {
            throw new RuntimeException(
                'Amount is not compatible. Statement Dr ' . number_format($stmtDebit, 2)
                . ' / Cr ' . number_format($stmtCredit, 2)
                . ' cannot match book Dr ' . number_format($bookDebit, 2)
                . ' / Cr ' . number_format($bookCredit, 2) . '.'
            );
        }

        $stmtDate = (string) ($line['txn_date'] ?? '');
        $bookDate = (string) ($ledger['ledger_date'] ?? '');
        if ($stmtDate !== '' && $bookDate !== '') {
            $stmtTs = strtotime($stmtDate);
            $bookTs = strtotime($bookDate);
            if ($stmtTs && $bookTs && abs($stmtTs - $bookTs) > (14 * 86400)) {
                throw new RuntimeException('Date is outside the 14-day matching window.');
            }
        }

        $stmtRef = strtolower(trim((string) ($line['reference_no'] ?? '')));
        $bookRef = strtolower(trim((string) ($ledger['reference_no'] ?? ($ledger['voucher_no'] ?? ''))));
        if ($stmtRef !== '' && $bookRef !== '' && $stmtRef !== $bookRef && strpos($bookRef, $stmtRef) === false && strpos($stmtRef, $bookRef) === false) {
            // Reference mismatch is a warning only when amounts already match.
        }
    }

    protected function loadGlAccount(int $companyId, int $accountId)
    {
        if ($accountId <= 0 || !$this->db->tableExists('finance_gl_accounts')) {
            return null;
        }
        $builder = $this->db->table('finance_gl_accounts')
            ->where('company_id', $companyId)
            ->where('id', $accountId);
        if ($this->db->fieldExists('deleted_at', 'finance_gl_accounts')) {
            $builder->where('deleted_at', null);
        }

        return $builder->get()->getRowArray();
    }

    protected function resolveStatementBankLedgerId(int $companyId, array $line)
    {
        $importId = (int) ($line['import_id'] ?? 0);
        if ($importId <= 0 || !$this->db->tableExists('finance_bank_statement_imports')) {
            return 0;
        }
        $import = $this->db->table('finance_bank_statement_imports')
            ->where('id', $importId)
            ->where('company_id', $companyId)
            ->get()
            ->getRowArray();
        $bankAccountId = (int) ($import['bank_account_id'] ?? 0);
        if ($bankAccountId <= 0) {
            return 0;
        }
        if ($this->db->tableExists('finance_gl_accounts')) {
            $direct = $this->loadGlAccount($companyId, $bankAccountId);
            if ($direct) {
                return $bankAccountId;
            }
        }
        foreach (array('finance_bank_accounts', 'finance_bc_bank_accounts') as $table) {
            if (!$this->db->tableExists($table)) {
                continue;
            }
            $row = $this->db->table($table)
                ->where('company_id', $companyId)
                ->where('id', $bankAccountId)
                ->get()
                ->getRowArray();
            if (!is_array($row)) {
                continue;
            }
            foreach (array('ledger_id', 'gl_account_id', 'account_id') as $col) {
                $id = (int) ($row[$col] ?? 0);
                if ($id > 0) {
                    return $id;
                }
            }
        }

        return 0;
    }
}
