<?php

namespace App\Services\finance;

use CodeIgniter\Database\BaseConnection;
use Config\Finance_Database;
use RuntimeException;

/**
 * Bank statement CSV import and line-level reconciliation.
 * PHP 7.4.33 compatible.
 */
class FinanceBankStatementService
{
    /** @var BaseConnection */
    protected $db;

    /** @var FinanceAuditService */
    protected $audit;

    public function __construct(BaseConnection $db = null, FinanceAuditService $audit = null)
    {
        $this->db = $db;
        $this->audit = $audit;
    }

    protected function connection(): BaseConnection
    {
        if (!$this->db) {
            $this->db = Finance_Database::ci();
        }

        return $this->db;
    }

    public function importCsv(int $companyId, int $bankAccountId, string $csvContent, int $userId, string $filename = 'statement.csv'): array
    {
        $db = $this->connection();
        $this->ensureTables($db);
        $lines = $this->parseCsv($csvContent);
        if (empty($lines)) {
            throw new RuntimeException('No valid bank statement lines found in CSV.');
        }

        $now = date('Y-m-d H:i:s');
        $importCode = 'BANK-' . date('YmdHis') . '-' . random_int(100, 999);

        if (!$this->audit) {
            $this->audit = new FinanceAuditService($db);
        }

        $db->table('finance_bank_statement_imports')->insert(array(
            'company_id' => $companyId,
            'bank_account_id' => $bankAccountId > 0 ? $bankAccountId : null,
            'import_code' => $importCode,
            'original_filename' => $filename,
            'line_count' => count($lines),
            'status' => 'imported',
            'imported_by' => $userId > 0 ? $userId : null,
            'created_at' => $now,
            'updated_at' => $now,
        ));

        $importId = (int) $db->insertID();
        $lineNo = 1;
        foreach ($lines as $line) {
            $db->table('finance_bank_statement_lines')->insert(array(
                'import_id' => $importId,
                'company_id' => $companyId,
                'line_no' => $lineNo++,
                'txn_date' => $line['txn_date'],
                'description' => $line['description'],
                'reference_no' => $line['reference_no'],
                'debit' => $line['debit'],
                'credit' => $line['credit'],
                'balance' => $line['balance'],
                'match_status' => 'unmatched',
                'created_at' => $now,
            ));
        }

        $this->audit->log($companyId, 'bank_statement', $importId, 'imported', array(), array(
            'import_code' => $importCode,
            'line_count' => count($lines),
            'filename' => $filename,
        ), $userId);

        return array(
            'import_id' => $importId,
            'import_code' => $importCode,
            'line_count' => count($lines),
            'lines' => $lines,
        );
    }

    public function autoMatch(int $companyId, int $importId): array
    {
        $db = $this->connection();
        $this->ensureTables($db);
        if (!$db->tableExists('finance_gl_ledger_entries')) {
            throw new RuntimeException('General Ledger is required for bank statement matching.');
        }

        $stmtLines = $db->table('finance_bank_statement_lines')
            ->where('company_id', $companyId)
            ->where('import_id', $importId)
            ->where('match_status', 'unmatched')
            ->get()
            ->getResultArray();

        $matched = 0;
        foreach ($stmtLines as $stmtLine) {
            $stmtDebit = round((float) ($stmtLine['debit'] ?? 0), 2);
            $stmtCredit = round((float) ($stmtLine['credit'] ?? 0), 2);
            $amount = max($stmtDebit, $stmtCredit);
            if ($amount <= 0) {
                continue;
            }

            $ledgerBuilder = $db->table('finance_gl_ledger_entries le')
                ->select('le.*')
                ->where('le.company_id', $companyId);
            if ($db->fieldExists('deleted_at', 'finance_gl_ledger_entries')) {
                $ledgerBuilder->where('le.deleted_at', null);
            }
            if ($db->fieldExists('status', 'finance_gl_ledger_entries')) {
                $ledgerBuilder->where('le.status', 'posted');
            }
            if ($db->tableExists('finance_gl_accounts')) {
                $ledgerBuilder->join('finance_gl_accounts ga', 'ga.id = le.account_id AND ga.company_id = le.company_id', 'left')
                    ->groupStart()
                        ->like('ga.account_name', 'bank', 'both')
                        ->orLike('ga.account_name', 'cash', 'both')
                        ->orLike('ga.account_name', 'hdfc', 'both')
                        ->orLike('le.account_name', 'bank', 'both')
                        ->orLike('le.account_name', 'cash', 'both')
                    ->groupEnd();
            }
            if ($stmtCredit > 0.009) {
                $ledgerBuilder->where('ROUND(le.debit,2)', round($stmtCredit, 2));
            } else {
                $ledgerBuilder->where('ROUND(le.credit,2)', round($stmtDebit, 2));
            }
            $ledgerBuilder->where('le.ledger_date >=', date('Y-m-d', strtotime((string) ($stmtLine['txn_date'] ?? date('Y-m-d')) . ' -14 days')));
            $ledgerBuilder->where('le.ledger_date <=', date('Y-m-d', strtotime((string) ($stmtLine['txn_date'] ?? date('Y-m-d')) . ' +14 days')));
            $ledger = $ledgerBuilder->orderBy('le.id', 'ASC')->get(1)->getRowArray();

            if (!$ledger) {
                continue;
            }

            $db->table('finance_bank_statement_lines')
                ->where('id', (int) $stmtLine['id'])
                ->update(array(
                    'match_status' => 'matched',
                    'matched_ledger_id' => (int) ($ledger['id'] ?? 0),
                    'matched_voucher_id' => (int) ($ledger['voucher_id'] ?? 0),
                    'updated_at' => date('Y-m-d H:i:s'),
                ));
            $matched++;
        }

        return array('import_id' => $importId, 'matched' => $matched, 'total' => count($stmtLines));
    }

    public function listImports(int $companyId, int $limit = 20): array
    {
        $db = $this->connection();
        $this->ensureTables($db);

        return $db->table('finance_bank_statement_imports')
            ->where('company_id', $companyId)
            ->orderBy('id', 'DESC')
            ->limit(max(1, min(100, $limit)))
            ->get()
            ->getResultArray();
    }

    public function parseCsv(string $csvContent): array
    {
        $csvContent = trim(str_replace("\r\n", "\n", $csvContent));
        if ($csvContent === '') {
            return array();
        }

        $rows = array();
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $csvContent);
        rewind($handle);

        $headers = null;
        while (($data = fgetcsv($handle)) !== false) {
            if ($headers === null) {
                $headers = array_map(function ($h) {
                    return strtolower(trim(preg_replace('/[^a-z0-9_]/', '_', (string) $h)));
                }, $data);
                continue;
            }

            if (count(array_filter($data, function ($v) { return trim((string) $v) !== ''; })) === 0) {
                continue;
            }

            $assoc = array();
            foreach ($headers as $i => $key) {
                $assoc[$key] = isset($data[$i]) ? trim((string) $data[$i]) : '';
            }

            $parsed = $this->mapCsvRow($assoc);
            if ($parsed) {
                $rows[] = $parsed;
            }
        }
        fclose($handle);

        return $rows;
    }

    protected function mapCsvRow(array $row): ?array
    {
        $dateKeys = array('date', 'txn_date', 'transaction_date', 'value_date');
        $descKeys = array('description', 'narration', 'particulars', 'details');
        $refKeys = array('reference', 'reference_no', 'ref', 'cheque_no', 'utr');
        $debitKeys = array('debit', 'withdrawal', 'dr', 'payment');
        $creditKeys = array('credit', 'deposit', 'cr', 'receipt');
        $balanceKeys = array('balance', 'closing_balance', 'running_balance');

        $txnDate = $this->firstValue($row, $dateKeys);
        if ($txnDate === '') {
            return null;
        }

        $txnDate = $this->normalizeDate($txnDate);
        if ($txnDate === '') {
            return null;
        }

        $debit = $this->moneyValue($this->firstValue($row, $debitKeys));
        $credit = $this->moneyValue($this->firstValue($row, $creditKeys));
        if ($debit <= 0 && $credit <= 0) {
            $amount = $this->moneyValue($this->firstValue($row, array('amount')));
            if ($amount < 0) {
                $debit = abs($amount);
            } elseif ($amount > 0) {
                $credit = $amount;
            }
        }

        if ($debit <= 0 && $credit <= 0) {
            return null;
        }

        return array(
            'txn_date' => $txnDate,
            'description' => $this->firstValue($row, $descKeys),
            'reference_no' => $this->firstValue($row, $refKeys),
            'debit' => round($debit, 2),
            'credit' => round($credit, 2),
            'balance' => round($this->moneyValue($this->firstValue($row, $balanceKeys)), 2),
        );
    }

    protected function firstValue(array $row, array $keys): string
    {
        foreach ($keys as $key) {
            if (isset($row[$key]) && trim((string) $row[$key]) !== '') {
                return trim((string) $row[$key]);
            }
        }

        return '';
    }

    protected function moneyValue(string $value): float
    {
        $value = str_replace(array(',', '₹', ' '), '', $value);
        return round((float) $value, 2);
    }

    protected function normalizeDate(string $value): string
    {
        $value = trim($value);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $value;
        }
        if (preg_match('/^(\d{2})[\/\-](\d{2})[\/\-](\d{4})$/', $value, $m)) {
            return $m[3] . '-' . $m[2] . '-' . $m[1];
        }
        $ts = strtotime($value);

        return $ts ? date('Y-m-d', $ts) : '';
    }

    protected function ensureTables(BaseConnection $db = null): void
    {
        $db = $db ?: $this->connection();
        if (!$db->tableExists('finance_bank_statement_imports')) {
            $db->query("CREATE TABLE IF NOT EXISTS finance_bank_statement_imports (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                company_id INT UNSIGNED NOT NULL DEFAULT 0,
                bank_account_id INT UNSIGNED NULL,
                import_code VARCHAR(64) NOT NULL,
                original_filename VARCHAR(255) NULL,
                line_count INT UNSIGNED NOT NULL DEFAULT 0,
                status VARCHAR(32) NOT NULL DEFAULT 'imported',
                imported_by INT UNSIGNED NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY idx_fbsi_company (company_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        if (!$db->tableExists('finance_bank_statement_lines')) {
            $db->query("CREATE TABLE IF NOT EXISTS finance_bank_statement_lines (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                import_id INT UNSIGNED NOT NULL,
                company_id INT UNSIGNED NOT NULL DEFAULT 0,
                line_no INT UNSIGNED NOT NULL DEFAULT 1,
                txn_date DATE NOT NULL,
                description VARCHAR(500) NULL,
                reference_no VARCHAR(128) NULL,
                debit DECIMAL(18,2) NOT NULL DEFAULT 0,
                credit DECIMAL(18,2) NOT NULL DEFAULT 0,
                balance DECIMAL(18,2) NULL,
                match_status ENUM('unmatched','matched','ignored') NOT NULL DEFAULT 'unmatched',
                matched_ledger_id BIGINT UNSIGNED NULL,
                matched_voucher_id INT UNSIGNED NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NULL,
                PRIMARY KEY (id),
                KEY idx_fbsl_import (import_id),
                KEY idx_fbsl_match (company_id, match_status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }
}
