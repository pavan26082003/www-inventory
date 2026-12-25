<?php

namespace App\Services\finance;

use Config\Finance_Database;

/**
 * Builds live GL breakdown and debit/credit balance checks for financial report rows.
 * PHP 7.4.33 compatible.
 */
class FinanceFinancialReportsRowDetailService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    public function __construct($db = null)
    {
        $this->db = $db ?: Finance_Database::ci();
    }

    public function buildDetail(int $companyId, array $reportRow): array
    {
        $row = $this->normalizeInputRow($reportRow);
        $context = $this->resolveRowContext($row);

        if (!$this->tableExists('finance_gl_ledger_entries')) {
            return $this->emptyDetail($row, $context, 'GL ledger table not found.');
        }

        $accounts = $this->fetchAccountBreakdown($companyId, $context);
        $entries = $this->fetchRecentEntries($companyId, $context, 12);
        $vouchers = $this->fetchVoucherBalanceChecks($companyId, $context, 15);

        $totalDebit = 0.0;
        $totalCredit = 0.0;
        $computedAmount = 0.0;

        foreach ($accounts as $account) {
            $totalDebit += (float) ($account['debit'] ?? 0);
            $totalCredit += (float) ($account['credit'] ?? 0);
            $computedAmount += (float) ($account['net_balance'] ?? 0);
        }

        $unbalanced = 0;
        foreach ($vouchers as $voucher) {
            if (empty($voucher['is_balanced'])) {
                $unbalanced++;
            }
        }

        $reported = (float) ($row['amount_current'] ?? 0);
        $difference = round($computedAmount - $reported, 2);
        $voucherBalanced = $unbalanced === 0;

        $checks = array(
            array(
                'label' => 'Voucher debit/credit balance',
                'status' => $voucherBalanced ? 'pass' : 'fail',
                'detail' => $voucherBalanced
                    ? 'All related vouchers have matching debit and credit totals.'
                    : ($unbalanced . ' voucher(s) have a debit/credit mismatch.'),
            ),
            array(
                'label' => 'Report amount vs GL computed',
                'status' => abs($difference) <= 0.01 ? 'pass' : (abs($difference) <= max(1.0, abs($reported) * 0.05) ? 'warn' : 'fail'),
                'detail' => abs($difference) <= 0.01
                    ? 'Reported amount matches live GL breakdown.'
                    : ('Report shows ' . $this->formatMoney($reported) . ' but GL computes ' . $this->formatMoney($computedAmount) . ' (' . ($difference >= 0 ? '+' : '') . $this->formatMoney($difference) . ').'),
            ),
            array(
                'label' => 'Account movement',
                'status' => ($totalDebit > 0 || $totalCredit > 0) ? 'pass' : 'warn',
                'detail' => ($totalDebit > 0 || $totalCredit > 0)
                    ? ('Total debit ' . $this->formatMoney($totalDebit) . ' · Total credit ' . $this->formatMoney($totalCredit) . ' across ' . count($accounts) . ' account(s).')
                    : 'No GL movement found for this line item.',
            ),
        );

        return array(
            'row' => $row,
            'title' => $context['title'],
            'subtitle' => $context['subtitle'],
            'summary' => array(
                'reported_amount' => $reported,
                'previous_amount' => (float) ($row['amount_previous'] ?? 0),
                'computed_amount' => round($computedAmount, 2),
                'difference' => $difference,
                'total_debit' => round($totalDebit, 2),
                'total_credit' => round($totalCredit, 2),
                'net_balance' => round($computedAmount, 2),
                'account_count' => count($accounts),
                'voucher_count' => count($vouchers),
                'unbalanced_vouchers' => $unbalanced,
                'is_voucher_balanced' => $voucherBalanced,
                'balance_message' => $voucherBalanced
                    ? 'Debit and credit are balanced for all related vouchers.'
                    : 'Some vouchers are not balanced — review the voucher list below.',
            ),
            'accounts' => $accounts,
            'vouchers' => $vouchers,
            'entries' => $entries,
            'checks' => $checks,
            'data_source' => 'finance_gl_ledger_entries',
        );
    }

    protected function normalizeInputRow(array $reportRow): array
    {
        return array(
            'id' => (int) ($reportRow['id'] ?? 0),
            'report_type' => (string) ($reportRow['report_type'] ?? ''),
            'kpi_key' => strtolower(trim((string) ($reportRow['kpi_key'] ?? ''))),
            'section_name' => (string) ($reportRow['section_name'] ?? ''),
            'row_label' => (string) ($reportRow['row_label'] ?? ''),
            'amount_current' => (float) ($reportRow['amount_current'] ?? 0),
            'amount_previous' => (float) ($reportRow['amount_previous'] ?? 0),
            'variance_amount' => (float) ($reportRow['variance_amount'] ?? 0),
            'variance_percent' => (float) ($reportRow['variance_percent'] ?? 0),
            'note' => (string) ($reportRow['note'] ?? ''),
            'status' => (string) ($reportRow['status'] ?? 'normal'),
        );
    }

    protected function resolveRowContext(array $row): array
    {
        $label = strtolower((string) ($row['row_label'] ?? ''));
        $kpi = (string) ($row['kpi_key'] ?? '');
        $type = (string) ($row['report_type'] ?? '');

        $context = array(
            'title' => (string) ($row['row_label'] ?? 'Report line') . ' — Detail',
            'subtitle' => 'Live GL debit/credit breakdown and balance verification.',
            'filter_mode' => 'custom',
            'filter_sql' => '1=1',
            'balance_mode' => 'debit_minus_credit',
        );

        if ($kpi === 'cash_balance' || strpos($label, 'bank') !== false || strpos($label, 'cash') !== false) {
            $context['title'] = ($row['row_label'] ?: 'Bank & Cash') . ' — Balance Breakdown';
            $context['subtitle'] = 'How cash and bank accounts are balanced in the general ledger.';
            $context['filter_mode'] = 'cash_bank';
            $context['filter_sql'] = $this->cashBankConditionSql();
            $context['balance_mode'] = 'debit_minus_credit';
            return $context;
        }

        if ($kpi === 'receivables' || strpos($label, 'receivable') !== false) {
            $context['title'] = ($row['row_label'] ?: 'Receivables') . ' — Balance Breakdown';
            $context['subtitle'] = 'Customer receivable accounts and open balance movement.';
            $context['filter_mode'] = 'receivables';
            $context['filter_sql'] = $this->receivableConditionSql();
            $context['balance_mode'] = 'debit_minus_credit';
            return $context;
        }

        if ($kpi === 'payables' || strpos($label, 'payable') !== false) {
            $context['title'] = ($row['row_label'] ?: 'Payables') . ' — Balance Breakdown';
            $context['subtitle'] = 'Vendor payable accounts and liability movement.';
            $context['filter_mode'] = 'payables';
            $context['filter_sql'] = $this->payableConditionSql();
            $context['balance_mode'] = 'credit_minus_debit';
            return $context;
        }

        if ($kpi === 'revenue' || strpos($label, 'revenue') !== false || strpos($label, 'sales') !== false || strpos($label, 'collection') !== false) {
            $context['title'] = ($row['row_label'] ?: 'Revenue') . ' — GL Breakdown';
            $context['subtitle'] = 'Income accounts contributing to this revenue line.';
            $context['filter_mode'] = 'income';
            $context['filter_sql'] = $this->incomeConditionSql($label);
            $context['balance_mode'] = 'credit_minus_debit';
            return $context;
        }

        if ($kpi === 'expenses' || strpos($label, 'expense') !== false || strpos($label, 'payment') !== false || strpos($label, 'payroll') !== false || strpos($label, 'cost') !== false) {
            $context['title'] = ($row['row_label'] ?: 'Expenses') . ' — GL Breakdown';
            $context['subtitle'] = 'Expense accounts and debit movement for this line.';
            $context['filter_mode'] = 'expense';
            $context['filter_sql'] = $this->expenseConditionSql($label);
            $context['balance_mode'] = 'debit_minus_credit';
            return $context;
        }

        if (strpos($label, 'inventory') !== false) {
            $context['title'] = ($row['row_label'] ?: 'Inventory') . ' — GL Breakdown';
            $context['filter_sql'] = $this->inventoryConditionSql();
            $context['balance_mode'] = 'debit_minus_credit';
            return $context;
        }

        if (strpos($label, 'equity') !== false || strpos($label, 'owner') !== false) {
            $context['title'] = ($row['row_label'] ?: 'Equity') . ' — GL Breakdown';
            $context['filter_sql'] = $this->equityConditionSql();
            $context['balance_mode'] = 'credit_minus_debit';
            return $context;
        }

        if ($kpi === 'net_profit' || strpos($label, 'net profit') !== false || strpos($label, 'profit') !== false) {
            $context['title'] = ($row['row_label'] ?: 'Net Profit') . ' — P&L Check';
            $context['subtitle'] = 'Income minus expense from posted GL entries.';
            $context['filter_mode'] = 'profit';
            $context['filter_sql'] = "(LOWER(COALESCE(ga.account_type, '')) IN ('income', 'expense'))";
            $context['balance_mode'] = 'profit';
            return $context;
        }

        if ($type === 'cash_flow') {
            $context['subtitle'] = 'Cash-flow line movement from GL cash/bank and related accounts.';
            if (strpos($label, 'collection') !== false || strpos($label, 'receipt') !== false) {
                $context['filter_sql'] = $this->cashBankConditionSql();
            } elseif (strpos($label, 'payment') !== false || strpos($label, 'payroll') !== false) {
                $context['filter_sql'] = $this->expenseConditionSql($label);
            } else {
                $context['filter_sql'] = $this->cashBankConditionSql();
            }
        }

        $context['filter_sql'] = $this->labelMatchConditionSql($label);
        return $context;
    }

    protected function fetchAccountBreakdown(int $companyId, array $context): array
    {
        if (($context['filter_mode'] ?? '') === 'profit') {
            return $this->fetchProfitBreakdown($companyId);
        }

        $sql = 'SELECT
            COALESCE(ga.account_code, le.account_code, \'\') AS account_code,
            COALESCE(ga.account_name, le.account_name, \'Unknown\') AS account_name,
            LOWER(COALESCE(ga.account_type, \'asset\')) AS account_type,
            COALESCE(SUM(le.debit), 0) AS debit,
            COALESCE(SUM(le.credit), 0) AS credit
            FROM finance_gl_ledger_entries le
            LEFT JOIN finance_gl_accounts ga ON ga.id = le.account_id
            WHERE le.company_id = ?
            AND (le.deleted_at IS NULL)
            AND (' . ($context['filter_sql'] ?? '1=1') . ')
            GROUP BY le.account_id, ga.account_code, le.account_code, ga.account_name, le.account_name, ga.account_type
            HAVING COALESCE(SUM(le.debit), 0) <> 0 OR COALESCE(SUM(le.credit), 0) <> 0
            ORDER BY account_name ASC';

        $rows = $this->db->query($sql, array($companyId))->getResultArray();
        $out = array();

        foreach ($rows as $row) {
            $debit = (float) ($row['debit'] ?? 0);
            $credit = (float) ($row['credit'] ?? 0);
            $accountType = (string) ($row['account_type'] ?? 'asset');
            $net = $this->netBalance($accountType, $debit, $credit, (string) ($context['balance_mode'] ?? ''));

            $out[] = array(
                'account_code' => (string) ($row['account_code'] ?? ''),
                'account_name' => (string) ($row['account_name'] ?? ''),
                'account_type' => $accountType,
                'debit' => round($debit, 2),
                'credit' => round($credit, 2),
                'net_balance' => round($net, 2),
                'balance_side' => $this->balanceSideLabel($accountType),
            );
        }

        return $out;
    }

    protected function fetchProfitBreakdown(int $companyId): array
    {
        $sql = 'SELECT
            CASE WHEN LOWER(COALESCE(ga.account_type, \'\')) = \'income\' THEN \'Income\' ELSE \'Expense\' END AS account_name,
            LOWER(COALESCE(ga.account_type, \'expense\')) AS account_type,
            COALESCE(SUM(le.debit), 0) AS debit,
            COALESCE(SUM(le.credit), 0) AS credit
            FROM finance_gl_ledger_entries le
            LEFT JOIN finance_gl_accounts ga ON ga.id = le.account_id
            WHERE le.company_id = ?
            AND (le.deleted_at IS NULL)
            AND LOWER(COALESCE(ga.account_type, \'\')) IN (\'income\', \'expense\')
            GROUP BY LOWER(COALESCE(ga.account_type, \'\'))
            ORDER BY account_type DESC';

        $rows = $this->db->query($sql, array($companyId))->getResultArray();
        $out = array();

        foreach ($rows as $row) {
            $debit = (float) ($row['debit'] ?? 0);
            $credit = (float) ($row['credit'] ?? 0);
            $accountType = (string) ($row['account_type'] ?? 'expense');
            $net = $this->netBalance($accountType, $debit, $credit, 'profit');

            $out[] = array(
                'account_code' => strtoupper(substr($accountType, 0, 3)),
                'account_name' => (string) ($row['account_name'] ?? ucfirst($accountType)),
                'account_type' => $accountType,
                'debit' => round($debit, 2),
                'credit' => round($credit, 2),
                'net_balance' => round($net, 2),
                'balance_side' => $accountType === 'income' ? 'Credit balance' : 'Debit balance',
            );
        }

        return $out;
    }

    protected function fetchRecentEntries(int $companyId, array $context, int $limit): array
    {
        $limit = max(1, min(30, (int) $limit));
        $sql = 'SELECT le.ledger_date, le.voucher_no, le.particulars,
            COALESCE(ga.account_name, le.account_name, \'\') AS account_name,
            le.debit, le.credit
            FROM finance_gl_ledger_entries le
            LEFT JOIN finance_gl_accounts ga ON ga.id = le.account_id
            WHERE le.company_id = ?
            AND (le.deleted_at IS NULL)
            AND (' . ($context['filter_sql'] ?? '1=1') . ')
            ORDER BY le.ledger_date DESC, le.id DESC
            LIMIT ' . $limit;

        $rows = $this->db->query($sql, array($companyId))->getResultArray();
        $out = array();

        foreach ($rows as $row) {
            $out[] = array(
                'ledger_date' => (string) ($row['ledger_date'] ?? ''),
                'voucher_no' => (string) ($row['voucher_no'] ?? ''),
                'account_name' => (string) ($row['account_name'] ?? ''),
                'particulars' => (string) ($row['particulars'] ?? ''),
                'debit' => round((float) ($row['debit'] ?? 0), 2),
                'credit' => round((float) ($row['credit'] ?? 0), 2),
            );
        }

        return $out;
    }

    protected function fetchVoucherBalanceChecks(int $companyId, array $context, int $limit): array
    {
        $limit = max(1, min(30, (int) $limit));

        $voucherSql = 'SELECT DISTINCT le.voucher_no
            FROM finance_gl_ledger_entries le
            LEFT JOIN finance_gl_accounts ga ON ga.id = le.account_id
            WHERE le.company_id = ?
            AND (le.deleted_at IS NULL)
            AND le.voucher_no <> \'\'
            AND (' . ($context['filter_sql'] ?? '1=1') . ')
            ORDER BY le.voucher_no DESC
            LIMIT ' . $limit;

        $voucherRows = $this->db->query($voucherSql, array($companyId))->getResultArray();
        if (!$voucherRows) {
            return array();
        }

        $voucherNos = array();
        foreach ($voucherRows as $row) {
            $no = trim((string) ($row['voucher_no'] ?? ''));
            if ($no !== '') {
                $voucherNos[] = $no;
            }
        }

        if (!$voucherNos) {
            return array();
        }

        $placeholders = implode(',', array_fill(0, count($voucherNos), '?'));
        $params = array_merge(array($companyId), $voucherNos);

        $sql = 'SELECT le.voucher_no,
            MIN(le.ledger_date) AS ledger_date,
            COALESCE(SUM(le.debit), 0) AS total_debit,
            COALESCE(SUM(le.credit), 0) AS total_credit,
            COUNT(*) AS line_count
            FROM finance_gl_ledger_entries le
            WHERE le.company_id = ?
            AND (le.deleted_at IS NULL)
            AND le.voucher_no IN (' . $placeholders . ')
            GROUP BY le.voucher_no
            ORDER BY ledger_date DESC, le.voucher_no DESC';

        $rows = $this->db->query($sql, $params)->getResultArray();
        $out = array();

        foreach ($rows as $row) {
            $debit = (float) ($row['total_debit'] ?? 0);
            $credit = (float) ($row['total_credit'] ?? 0);
            $diff = round($debit - $credit, 2);

            $out[] = array(
                'voucher_no' => (string) ($row['voucher_no'] ?? ''),
                'ledger_date' => (string) ($row['ledger_date'] ?? ''),
                'total_debit' => round($debit, 2),
                'total_credit' => round($credit, 2),
                'difference' => $diff,
                'line_count' => (int) ($row['line_count'] ?? 0),
                'is_balanced' => abs($diff) <= 0.01,
            );
        }

        return $out;
    }

    protected function netBalance(string $accountType, float $debit, float $credit, string $mode): float
    {
        if ($mode === 'credit_minus_debit' || $accountType === 'liability' || $accountType === 'equity' || $accountType === 'income') {
            return $credit - $debit;
        }

        if ($mode === 'profit') {
            if ($accountType === 'income') {
                return $credit - $debit;
            }
            return $debit - $credit;
        }

        return $debit - $credit;
    }

    protected function balanceSideLabel(string $accountType): string
    {
        if (in_array($accountType, array('liability', 'equity', 'income'), true)) {
            return 'Credit balance';
        }

        return 'Debit balance';
    }

    protected function cashBankConditionSql(): string
    {
        return "(LOWER(COALESCE(ga.account_code, le.account_code, '')) LIKE 'cash%'
            OR LOWER(COALESCE(ga.account_code, le.account_code, '')) LIKE 'bank%'
            OR LOWER(COALESCE(ga.account_code, le.account_code, '')) LIKE '%bank%'
            OR LOWER(COALESCE(ga.account_name, le.account_name, '')) LIKE '%cash%'
            OR LOWER(COALESCE(ga.account_name, le.account_name, '')) LIKE '%bank%'
            OR LOWER(COALESCE(ga.account_name, le.account_name, '')) LIKE '%hdfc%'
            OR LOWER(COALESCE(ga.account_name, le.account_name, '')) LIKE '%current account%')";
    }

    protected function receivableConditionSql(): string
    {
        return "(LOWER(COALESCE(ga.account_type, '')) = 'asset'
            AND (LOWER(COALESCE(ga.account_name, le.account_name, '')) LIKE '%receivable%'
                OR LOWER(COALESCE(ga.account_code, le.account_code, '')) LIKE 'ar%'))";
    }

    protected function payableConditionSql(): string
    {
        return "(LOWER(COALESCE(ga.account_type, '')) = 'liability'
            AND (LOWER(COALESCE(ga.account_name, le.account_name, '')) LIKE '%payable%'
                OR LOWER(COALESCE(ga.account_code, le.account_code, '')) LIKE 'ap%'))";
    }

    protected function incomeConditionSql(string $label): string
    {
        $extra = $this->labelKeywordSql($label, array('sales', 'service', 'revenue', 'collection'));
        return "(LOWER(COALESCE(ga.account_type, '')) = 'income'" . ($extra !== '' ? ' AND ' . $extra : '') . ')';
    }

    protected function expenseConditionSql(string $label): string
    {
        $extra = $this->labelKeywordSql($label, array('payroll', 'vendor', 'operating', 'cost', 'purchase', 'expense', 'payment'));
        return "(LOWER(COALESCE(ga.account_type, '')) = 'expense'" . ($extra !== '' ? ' AND ' . $extra : '') . ')';
    }

    protected function inventoryConditionSql(): string
    {
        return "(LOWER(COALESCE(ga.account_name, le.account_name, '')) LIKE '%inventory%'
            OR LOWER(COALESCE(ga.account_code, le.account_code, '')) LIKE 'inv%')";
    }

    protected function equityConditionSql(): string
    {
        return "(LOWER(COALESCE(ga.account_type, '')) = 'equity'
            OR LOWER(COALESCE(ga.account_name, le.account_name, '')) LIKE '%equity%'
            OR LOWER(COALESCE(ga.account_name, le.account_name, '')) LIKE '%capital%')";
    }

    protected function labelMatchConditionSql(string $label): string
    {
        $label = trim($label);
        if ($label === '') {
            return '1=1';
        }

        $parts = preg_split('/\s+/', $label);
        $conditions = array();
        foreach ($parts as $part) {
            $part = trim($part);
            if (strlen($part) < 3) {
                continue;
            }
            $like = '%' . strtolower($part) . '%';
            $conditions[] = "(LOWER(COALESCE(ga.account_name, le.account_name, '')) LIKE " . $this->db->escape($like) . "
                OR LOWER(COALESCE(le.particulars, '')) LIKE " . $this->db->escape($like) . ')';
        }

        return $conditions ? '(' . implode(' OR ', $conditions) . ')' : '1=1';
    }

    protected function labelKeywordSql(string $label, array $keywords): string
    {
        $conditions = array();
        foreach ($keywords as $keyword) {
            if (strpos($label, $keyword) !== false) {
                $like = '%' . $keyword . '%';
                $conditions[] = "(LOWER(COALESCE(ga.account_name, le.account_name, '')) LIKE " . $this->db->escape($like)
                    . " OR LOWER(COALESCE(le.particulars, '')) LIKE " . $this->db->escape($like) . ")";
            }
        }

        return $conditions ? '(' . implode(' OR ', $conditions) . ')' : '';
    }

    protected function emptyDetail(array $row, array $context, string $message): array
    {
        return array(
            'row' => $row,
            'title' => $context['title'] ?? ((string) ($row['row_label'] ?? 'Row') . ' — Detail'),
            'subtitle' => $message,
            'summary' => array(
                'reported_amount' => (float) ($row['amount_current'] ?? 0),
                'previous_amount' => (float) ($row['amount_previous'] ?? 0),
                'computed_amount' => 0,
                'difference' => 0,
                'total_debit' => 0,
                'total_credit' => 0,
                'net_balance' => 0,
                'account_count' => 0,
                'voucher_count' => 0,
                'unbalanced_vouchers' => 0,
                'is_voucher_balanced' => true,
                'balance_message' => $message,
            ),
            'accounts' => array(),
            'vouchers' => array(),
            'entries' => array(),
            'checks' => array(),
            'data_source' => 'none',
        );
    }

    protected function formatMoney(float $amount): string
    {
        return '₹' . number_format(abs($amount), 2);
    }

    protected function tableExists(string $table): bool
    {
        try {
            return $this->db->tableExists($table);
        } catch (\Throwable $e) {
            return false;
        }
    }
}
