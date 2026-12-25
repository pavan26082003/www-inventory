<?php

declare(strict_types=1);

namespace App\Services\finance;

use Config\Finance_Database;

/**
 * Builds dashboard KPIs, charts, aging and module cards from live finance modules.
 * The dashboard reads GL first and then falls back to AP/AR/Banking registers for
 * legacy/demo rows that were created before the GL posting engine was enabled.
 * PHP 7.4.33 compatible.
 */
class FinanceDashboardAggregationService
{
    public function build(array $filters): ?array
    {
        $filters = $this->normalizeFilters($filters);
        $companyId = (int) $filters['company_id'];

        if ($companyId <= 0 || !$this->hasLiveSources($companyId)) {
            return null;
        }

        $moduleFilters = $this->toModuleFilters($filters);
        $range = $this->dateRange($filters);
        $previousRange = $this->previousDateRange($range);
        $metrics = $this->ledgerPeriodMetrics($companyId, $moduleFilters, $range);
        $previous = $this->ledgerPeriodMetrics($companyId, $moduleFilters, $previousRange);
        $usedRegisterFallback = false;

        // Only fall back to AP/AR registers when the GL has no posted rows in the period.
        $glTotals = array(
            'total_debit' => (float) ($metrics['total_debit'] ?? 0),
            'total_credit' => (float) ($metrics['total_credit'] ?? 0),
            'entry_count' => (int) ($metrics['entry_count'] ?? 0),
        );
        if ((int) $glTotals['entry_count'] <= 0) {
            $registerMetrics = $this->registerPeriodMetrics($companyId, $moduleFilters, $range);
            if ((int) $registerMetrics['entry_count'] > 0) {
                $metrics = $registerMetrics;
                $previous = $this->registerPeriodMetrics($companyId, $moduleFilters, $previousRange);
                $usedRegisterFallback = true;
            }
        }
        $metrics['total_debit'] = $glTotals['total_debit'];
        $metrics['total_credit'] = $glTotals['total_credit'];
        if ((int) $metrics['entry_count'] <= 0) {
            $metrics['entry_count'] = $glTotals['entry_count'];
        }

        if ((int) $metrics['entry_count'] <= 0 && !$this->hasOperationalBalances($companyId, $moduleFilters)) {
            return null;
        }

        $revenue = (float) $metrics['revenue'];
        $expenses = (float) $metrics['expenses'];
        $totalDebit = (float) ($metrics['total_debit'] ?? 0);
        $totalCredit = (float) ($metrics['total_credit'] ?? 0);
        $netProfit = $revenue - $expenses;
        $glDifference = abs($totalDebit - $totalCredit);
        $cashBank = $this->cashBankBalance($companyId, $moduleFilters, (string) ($range['to'] ?? ''));
        $receivables = $this->sumOpenBalance($companyId, $moduleFilters, 'finance_ar_receivables');
        $payables = $this->sumOpenBalance($companyId, $moduleFilters, 'finance_ap_payables');
        $budgetUsed = $this->budgetUtilization($companyId, $moduleFilters, $range);
        $periodLabel = $this->periodLabel($filters);

        $profitTrend = $this->chartWithFallback(
            $this->profitTrendChart($companyId, $moduleFilters, $range),
            $this->registerProfitTrendChart($companyId, $moduleFilters, $range),
            true
        );
        $cashFlow = $this->chartWithFallback(
            $this->cashFlowChart($companyId, $moduleFilters, $range),
            $this->cashFlowFallbackChart($companyId, $moduleFilters, $range),
            true
        );

        $revenueNote = $usedRegisterFallback
            ? 'Synced AR/register value'
            : ($periodLabel . ' · Income account credits');
        $expenseNote = $usedRegisterFallback
            ? ($periodLabel . ' · Fallback register total — open Expenses for claims')
            : ($periodLabel . ' · GL expense/cost debits');
        $glBalanceNote = $glDifference > 0.004
            ? ('GL Dr/Cr diff ' . $this->money($glDifference))
            : ('GL balanced · Dr ' . $this->money($totalDebit) . ' / Cr ' . $this->money($totalCredit));

        $kpis = array(
            $this->kpi('total_revenue', 'Total Revenue', $revenue, 'trending-up', 'green', $this->deltaText($revenue, (float) $previous['revenue']), $revenueNote, 'general-ledger'),
            $this->kpi('total_expenses', 'Total Expenses', $expenses, 'trending-down', 'orange', $this->deltaText($expenses, (float) $previous['expenses']), $expenseNote, 'expenses'),
            $this->kpi('net_profit', 'Net Profit', $netProfit, 'wallet', $netProfit >= 0 ? 'green' : 'red', $this->deltaText($netProfit, (float) ($previous['revenue'] - $previous['expenses'])), $usedRegisterFallback ? $periodLabel : $glBalanceNote, 'financial-reports'),
            $this->kpi('cash_bank', 'Cash & Bank', $cashBank, 'landmark', 'blue', 'Posted GL cash/bank balance', 'As of period end', 'banking-cash'),
            $this->kpi('receivables', 'Receivables', $receivables, 'arrow-down-left', 'blue', 'Open AR balance', 'Accounts Receivable', 'accounts-receivable'),
            $this->kpi('payables', 'Payables', $payables, 'arrow-up-right', 'red', 'Open AP balance', 'Accounts Payable', 'accounts-payable'),
            $this->kpi('budget_used', 'Budget Used', $budgetUsed, 'pie-chart', $budgetUsed > 90 ? 'red' : 'blue', 'Budget Controls', 'Utilization %', 'budget-controls'),
        );

        return array(
            'kpis' => $kpis,
            'charts' => array(
                'profit_trend' => $profitTrend,
                'cash_flow' => $cashFlow,
            ),
            'aging' => array(
                'receivables' => $this->agingForTable($companyId, $moduleFilters, 'finance_ar_receivables', 'receivables'),
                'payables' => $this->agingForTable($companyId, $moduleFilters, 'finance_ap_payables', 'payables'),
            ),
            'modules' => $this->moduleCards($companyId, $moduleFilters, $range, $revenue, $expenses, $budgetUsed),
            'data_source' => $usedRegisterFallback ? 'modules_fallback' : 'modules',
            'gl_reconciliation' => array(
                'total_debit' => round($totalDebit, 2),
                'total_credit' => round($totalCredit, 2),
                'difference' => round($glDifference, 2),
                'period_from' => (string) ($range['from'] ?? ''),
                'period_to' => (string) ($range['to'] ?? ''),
                'entry_count' => (int) ($metrics['entry_count'] ?? 0),
            ),
        );
    }

    private function db()
    {
        return Finance_Database::ci();
    }

    private function hasLiveSources(int $companyId): bool
    {
        $db = $this->db();
        $tables = array('finance_gl_ledger_entries', 'finance_ar_receivables', 'finance_ap_payables', 'finance_bc_bank_book', 'finance_bc_cash_book');

        foreach ($tables as $table) {
            if (!$db->tableExists($table)) {
                continue;
            }

            $builder = $db->table($table)->where('company_id', $companyId);
            if ($db->fieldExists('deleted_at', $table)) {
                $builder->where('deleted_at', null);
            }
            if ((int) $builder->countAllResults() > 0) {
                return true;
            }
        }

        return false;
    }

    private function hasOperationalBalances(int $companyId, array $filters): bool
    {
        return $this->sumOpenBalance($companyId, $filters, 'finance_ar_receivables') > 0
            || $this->sumOpenBalance($companyId, $filters, 'finance_ap_payables') > 0;
    }

    private function ledgerPeriodMetrics(int $companyId, array $filters, array $range): array
    {
        $db = $this->db();
        $out = array(
            'revenue' => 0.0,
            'expenses' => 0.0,
            'total_debit' => 0.0,
            'total_credit' => 0.0,
            'entry_count' => 0,
        );

        if (!$db->tableExists('finance_gl_ledger_entries')) {
            return $out;
        }

        $where = $this->ledgerWhereSql($companyId, $filters, $range);
        $baseSql = 'SELECT
            COALESCE(SUM(le.debit), 0) AS total_debit,
            COALESCE(SUM(le.credit), 0) AS total_credit,
            COUNT(*) AS entry_count
            FROM finance_gl_ledger_entries le
            ' . $where['sql'];
        $baseRow = $db->query($baseSql, $where['params'])->getRowArray();
        if (is_array($baseRow)) {
            $out['total_debit'] = (float) ($baseRow['total_debit'] ?? 0);
            $out['total_credit'] = (float) ($baseRow['total_credit'] ?? 0);
            $out['entry_count'] = (int) ($baseRow['entry_count'] ?? 0);
        }

        $accountJoin = $this->accountsJoinSql();
        if ($accountJoin === '') {
            return $out;
        }

        $accountType = $this->accountTypeExpression();
        $classSql = 'SELECT
            COALESCE(SUM(CASE WHEN ' . $accountType . ' IN (\'income\', \'revenue\') THEN le.credit ELSE 0 END), 0) AS revenue,
            COALESCE(SUM(CASE WHEN ' . $accountType . ' IN (\'expense\', \'cost\') THEN le.debit ELSE 0 END), 0) AS expenses
            FROM finance_gl_ledger_entries le
            ' . $accountJoin . '
            ' . $where['sql'];
        $classRow = $db->query($classSql, $where['params'])->getRowArray();
        if (is_array($classRow)) {
            $out['revenue'] = (float) ($classRow['revenue'] ?? 0);
            $out['expenses'] = (float) ($classRow['expenses'] ?? 0);
        }

        return $out;
    }

    private function registerPeriodMetrics(int $companyId, array $filters, array $range): array
    {
        $metrics = $this->registerPeriodMetricsStrict($companyId, $filters, $range);
        if ((int) $metrics['entry_count'] <= 0 && (!empty($range['from']) || !empty($range['to']))) {
            $metrics = $this->registerPeriodMetricsStrict($companyId, $filters, array('from' => '', 'to' => ''));
        }
        return $metrics;
    }

    private function registerPeriodMetricsStrict(int $companyId, array $filters, array $range): array
    {
        $revenue = $this->sumRegisterAmount($companyId, $filters, 'finance_ar_receivables', array('total_amount', 'invoice_amount', 'amount'), $range);
        $expenses = $this->sumRegisterAmount($companyId, $filters, 'finance_ap_payables', array('total_amount', 'invoice_amount', 'amount'), $range);
        $count = $this->countRegisterRows($companyId, $filters, 'finance_ar_receivables', $range)
            + $this->countRegisterRows($companyId, $filters, 'finance_ap_payables', $range);

        return array('revenue' => $revenue, 'expenses' => $expenses, 'entry_count' => $count);
    }

    private function sumRegisterAmount(int $companyId, array $filters, string $table, array $amountColumns, array $range): float
    {
        $db = $this->db();
        if (!$db->tableExists($table)) {
            return 0.0;
        }

        $column = '';
        foreach ($amountColumns as $candidate) {
            if ($db->fieldExists($candidate, $table)) {
                $column = $candidate;
                break;
            }
        }
        if ($column === '') {
            return 0.0;
        }

        $builder = $db->table($table)
            ->select('COALESCE(SUM(' . $column . '), 0) AS total', false)
            ->where('company_id', $companyId);
        if ($db->fieldExists('deleted_at', $table)) {
            $builder->where('deleted_at', null);
        }
        $this->applyBranchFilter($builder, $filters, $table);
        $dateColumn = $this->guessRegisterDateColumn($table);
        if ($dateColumn !== '') {
            $this->applyDateRange($builder, $dateColumn, $range);
        }
        $row = $builder->get()->getRowArray();
        return max(0.0, (float) ($row['total'] ?? 0));
    }

    private function countRegisterRows(int $companyId, array $filters, string $table, array $range): int
    {
        $db = $this->db();
        if (!$db->tableExists($table)) {
            return 0;
        }
        $builder = $db->table($table)->where('company_id', $companyId);
        if ($db->fieldExists('deleted_at', $table)) {
            $builder->where('deleted_at', null);
        }
        $this->applyBranchFilter($builder, $filters, $table);
        $dateColumn = $this->guessRegisterDateColumn($table);
        if ($dateColumn !== '') {
            $this->applyDateRange($builder, $dateColumn, $range);
        }
        return (int) $builder->countAllResults();
    }

    private function cashBankBalance(int $companyId, array $filters, string $asOfDate): float
    {
        $db = $this->db();
        $balance = 0.0;

        if ($db->tableExists('finance_gl_ledger_entries')) {
            $range = array('from' => '', 'to' => $asOfDate !== '' ? $asOfDate : date('Y-m-d'));
            $where = $this->ledgerWhereSql($companyId, $filters, $range, true);
            $accountJoin = $this->accountsJoinSql();
            $sql = 'SELECT COALESCE(SUM(account_balance), 0) AS balance FROM (
                SELECT SUM(le.debit) - SUM(le.credit) AS account_balance
                FROM finance_gl_ledger_entries le
                ' . $accountJoin . '
                ' . $where['sql'] . '
                GROUP BY COALESCE(le.account_id, 0), COALESCE(le.account_code, \'\'), COALESCE(le.account_name, \'\')
            ) cash_accounts';
            $row = $db->query($sql, $where['params'])->getRowArray();
            $balance = (float) ($row['balance'] ?? 0);
        }

        if (abs($balance) > 0.004) {
            return $balance;
        }

        // Legacy fallback from Banking & Cash registers if GL cash/bank rows are absent.
        return $this->cashBookBalance($companyId, $filters, $asOfDate);
    }

    private function cashBookBalance(int $companyId, array $filters, string $asOfDate): float
    {
        $db = $this->db();
        $balance = 0.0;
        if ($db->tableExists('finance_bc_bank_book')) {
            $builder = $db->table('finance_bc_bank_book')
                ->select('COALESCE(SUM(deposit_amount), 0) - COALESCE(SUM(withdrawal_amount), 0) AS balance', false)
                ->where('company_id', $companyId);
            if ($db->fieldExists('deleted_at', 'finance_bc_bank_book')) {
                $builder->where('deleted_at', null);
            }
            $this->applyBranchFilter($builder, $filters, 'finance_bc_bank_book');
            if ($asOfDate !== '' && $db->fieldExists('entry_date', 'finance_bc_bank_book')) {
                $builder->where('entry_date <=', $asOfDate);
            }
            $row = $builder->get()->getRowArray();
            $balance += (float) ($row['balance'] ?? 0);
        }
        if ($db->tableExists('finance_bc_cash_book')) {
            $builder = $db->table('finance_bc_cash_book')
                ->select('COALESCE(SUM(receipt_amount), 0) - COALESCE(SUM(payment_amount), 0) AS balance', false)
                ->where('company_id', $companyId);
            if ($db->fieldExists('deleted_at', 'finance_bc_cash_book')) {
                $builder->where('deleted_at', null);
            }
            $this->applyBranchFilter($builder, $filters, 'finance_bc_cash_book');
            if ($asOfDate !== '' && $db->fieldExists('entry_date', 'finance_bc_cash_book')) {
                $builder->where('entry_date <=', $asOfDate);
            }
            $row = $builder->get()->getRowArray();
            $balance += (float) ($row['balance'] ?? 0);
        }
        return $balance;
    }

    private function profitTrendChart(int $companyId, array $filters, array $range): array
    {
        $db = $this->db();
        if (!$db->tableExists('finance_gl_ledger_entries')) {
            return array();
        }

        $where = $this->ledgerWhereSql($companyId, $filters, $range);
        $accountJoin = $this->accountsJoinSql();
        $accountType = $this->accountTypeExpression();
        $sql = 'SELECT le.ledger_date,
            COALESCE(SUM(CASE WHEN ' . $accountType . ' IN (\'income\', \'revenue\') THEN le.credit ELSE 0 END), 0) AS revenue,
            COALESCE(SUM(CASE WHEN ' . $accountType . ' IN (\'expense\', \'cost\') THEN le.debit ELSE 0 END), 0) AS expenses
            FROM finance_gl_ledger_entries le
            ' . $accountJoin . '
            ' . $where['sql'] . '
            GROUP BY le.ledger_date
            ORDER BY le.ledger_date ASC';

        $rows = $db->query($sql, $where['params'])->getResultArray();
        $points = array();
        $index = 1;

        foreach ($rows as $row) {
            $revenue = (float) ($row['revenue'] ?? 0);
            $expenses = (float) ($row['expenses'] ?? 0);
            if ($revenue <= 0.0 && $expenses <= 0.0) {
                continue;
            }
            $label = (string) ($row['ledger_date'] ?? '');
            $points[] = array(
                'label' => $label !== '' ? date('d M', strtotime($label)) : ('D' . $index),
                'primary' => $revenue,
                'secondary' => $expenses,
                'tertiary' => $revenue - $expenses,
            );
            $index++;
        }
        return $points;
    }

    private function registerProfitTrendChart(int $companyId, array $filters, array $range): array
    {
        $points = array();
        $this->addRegisterTrendRows($points, $companyId, $filters, 'finance_ar_receivables', 'revenue', $range);
        $this->addRegisterTrendRows($points, $companyId, $filters, 'finance_ap_payables', 'expenses', $range);
        if (empty($points) && (!empty($range['from']) || !empty($range['to']))) {
            $this->addRegisterTrendRows($points, $companyId, $filters, 'finance_ar_receivables', 'revenue', array('from' => '', 'to' => ''));
            $this->addRegisterTrendRows($points, $companyId, $filters, 'finance_ap_payables', 'expenses', array('from' => '', 'to' => ''));
        }
        ksort($points);
        $out = array();
        foreach ($points as $date => $row) {
            $revenue = (float) ($row['revenue'] ?? 0);
            $expenses = (float) ($row['expenses'] ?? 0);
            $out[] = array('label' => date('d M', strtotime($date)), 'primary' => $revenue, 'secondary' => $expenses, 'tertiary' => $revenue - $expenses);
        }
        return $out;
    }

    private function addRegisterTrendRows(array &$points, int $companyId, array $filters, string $table, string $type, array $range): void
    {
        $db = $this->db();
        if (!$db->tableExists($table)) {
            return;
        }
        $amountColumn = '';
        foreach (array('total_amount', 'invoice_amount', 'amount') as $candidate) {
            if ($db->fieldExists($candidate, $table)) {
                $amountColumn = $candidate;
                break;
            }
        }
        $dateColumn = $this->guessRegisterDateColumn($table);
        if ($amountColumn === '' || $dateColumn === '') {
            return;
        }

        $builder = $db->table($table)
            ->select($dateColumn . ' AS trend_date, COALESCE(SUM(' . $amountColumn . '), 0) AS amount', false)
            ->where('company_id', $companyId);
        if ($db->fieldExists('deleted_at', $table)) {
            $builder->where('deleted_at', null);
        }
        $this->applyBranchFilter($builder, $filters, $table);
        $this->applyDateRange($builder, $dateColumn, $range);
        $rows = $builder->groupBy($dateColumn)->orderBy($dateColumn, 'ASC')->get()->getResultArray();
        foreach ($rows as $row) {
            $date = (string) ($row['trend_date'] ?? '');
            if ($date === '') {
                continue;
            }
            $date = date('Y-m-d', strtotime($date));
            if (!isset($points[$date])) {
                $points[$date] = array('revenue' => 0.0, 'expenses' => 0.0);
            }
            $points[$date][$type] += (float) ($row['amount'] ?? 0);
        }
    }

    private function cashFlowChart(int $companyId, array $filters, array $range): array
    {
        $db = $this->db();
        if (!$db->tableExists('finance_gl_ledger_entries')) {
            return array();
        }

        $where = $this->ledgerWhereSql($companyId, $filters, $range, true);
        $accountJoin = $this->accountsJoinSql();
        $sql = 'SELECT le.ledger_date,
            COALESCE(SUM(le.debit), 0) AS inflow,
            COALESCE(SUM(le.credit), 0) AS outflow
            FROM finance_gl_ledger_entries le
            ' . $accountJoin . '
            ' . $where['sql'] . '
            GROUP BY le.ledger_date
            ORDER BY le.ledger_date ASC';

        $rows = $db->query($sql, $where['params'])->getResultArray();
        return $this->formatCashFlowRows($rows, 'ledger_date', 'inflow', 'outflow');
    }

    private function cashFlowFallbackChart(int $companyId, array $filters, array $range): array
    {
        $points = array();
        $this->addCashBookTrendRows($points, $companyId, $filters, 'finance_bc_bank_book', 'deposit_amount', 'withdrawal_amount', $range);
        $this->addCashBookTrendRows($points, $companyId, $filters, 'finance_bc_cash_book', 'receipt_amount', 'payment_amount', $range);
        if (empty($points) && (!empty($range['from']) || !empty($range['to']))) {
            $this->addCashBookTrendRows($points, $companyId, $filters, 'finance_bc_bank_book', 'deposit_amount', 'withdrawal_amount', array('from' => '', 'to' => ''));
            $this->addCashBookTrendRows($points, $companyId, $filters, 'finance_bc_cash_book', 'receipt_amount', 'payment_amount', array('from' => '', 'to' => ''));
        }
        ksort($points);
        $out = array();
        foreach ($points as $date => $row) {
            $inflow = (float) ($row['inflow'] ?? 0);
            $outflow = (float) ($row['outflow'] ?? 0);
            if ($inflow <= 0.0 && $outflow <= 0.0) {
                continue;
            }
            $out[] = array('label' => date('d M', strtotime($date)), 'primary' => $inflow, 'secondary' => $outflow, 'tertiary' => $inflow - $outflow);
        }
        return $out;
    }

    private function addCashBookTrendRows(array &$points, int $companyId, array $filters, string $table, string $inColumn, string $outColumn, array $range): void
    {
        $db = $this->db();
        if (!$db->tableExists($table) || !$db->fieldExists('entry_date', $table) || !$db->fieldExists($inColumn, $table) || !$db->fieldExists($outColumn, $table)) {
            return;
        }
        $builder = $db->table($table)
            ->select('entry_date AS trend_date, COALESCE(SUM(' . $inColumn . '), 0) AS inflow, COALESCE(SUM(' . $outColumn . '), 0) AS outflow', false)
            ->where('company_id', $companyId);
        if ($db->fieldExists('deleted_at', $table)) {
            $builder->where('deleted_at', null);
        }
        $this->applyBranchFilter($builder, $filters, $table);
        $this->applyDateRange($builder, 'entry_date', $range);
        $rows = $builder->groupBy('entry_date')->orderBy('entry_date', 'ASC')->get()->getResultArray();
        foreach ($rows as $row) {
            $date = (string) ($row['trend_date'] ?? '');
            if ($date === '') {
                continue;
            }
            $date = date('Y-m-d', strtotime($date));
            if (!isset($points[$date])) {
                $points[$date] = array('inflow' => 0.0, 'outflow' => 0.0);
            }
            $points[$date]['inflow'] += (float) ($row['inflow'] ?? 0);
            $points[$date]['outflow'] += (float) ($row['outflow'] ?? 0);
        }
    }

    private function formatCashFlowRows(array $rows, string $dateKey, string $inKey, string $outKey): array
    {
        $points = array();
        $index = 1;
        foreach ($rows as $row) {
            $inflow = (float) ($row[$inKey] ?? 0);
            $outflow = (float) ($row[$outKey] ?? 0);
            if ($inflow <= 0.0 && $outflow <= 0.0) {
                continue;
            }
            $label = (string) ($row[$dateKey] ?? '');
            $points[] = array(
                'label' => $label !== '' ? date('d M', strtotime($label)) : ('D' . $index),
                'primary' => $inflow,
                'secondary' => $outflow,
                'tertiary' => $inflow - $outflow,
            );
            $index++;
        }
        return $points;
    }

    private function chartWithFallback(array $primary, array $fallback, bool $allowFallback): array
    {
        if (!empty($primary) || !$allowFallback) {
            return $primary;
        }
        return $fallback;
    }

    private function sumOpenBalance(int $companyId, array $filters, string $table): float
    {
        $db = $this->db();
        if (!$db->tableExists($table) || !$db->fieldExists('balance_due', $table)) {
            return 0.0;
        }

        $builder = $db->table($table)
            ->select('COALESCE(SUM(balance_due), 0) AS total', false)
            ->where('company_id', $companyId)
            ->where('balance_due >', 0);
        if ($db->fieldExists('deleted_at', $table)) {
            $builder->where('deleted_at', null);
        }
        $this->applyBranchFilter($builder, $filters, $table);
        $row = $builder->get()->getRowArray();
        return (float) ($row['total'] ?? 0);
    }

    private function agingForTable(int $companyId, array $filters, string $table, string $agingKey): array
    {
        $db = $this->db();
        $bucketDefs = array(
            array('label' => '0-30 Days', 'min' => 0, 'max' => 30, 'color' => 'green'),
            array('label' => '31-60 Days', 'min' => 31, 'max' => 60, 'color' => 'orange'),
            array('label' => '61-90 Days', 'min' => 61, 'max' => 90, 'color' => 'orange'),
            array('label' => '90+ Days', 'min' => 91, 'max' => 99999, 'color' => 'red'),
        );
        $amounts = array_fill(0, count($bucketDefs), 0.0);

        if (!$db->tableExists($table) || !$db->fieldExists('due_date', $table) || !$db->fieldExists('balance_due', $table)) {
            return array('total' => 0, 'buckets' => $this->formatAgingBuckets($bucketDefs, $amounts));
        }

        $builder = $db->table($table)
            ->select('due_date, balance_due')
            ->where('company_id', $companyId)
            ->where('balance_due >', 0);
        if ($db->fieldExists('deleted_at', $table)) {
            $builder->where('deleted_at', null);
        }
        $this->applyBranchFilter($builder, $filters, $table);
        $rows = $builder->get()->getResultArray();
        $today = strtotime(date('Y-m-d'));

        foreach ($rows as $row) {
            $amount = (float) ($row['balance_due'] ?? 0);
            $due = strtotime((string) ($row['due_date'] ?? ''));
            $days = ($due === false || $due >= $today) ? 0 : (int) floor(($today - $due) / 86400);

            foreach ($bucketDefs as $index => $bucket) {
                if ($days >= $bucket['min'] && $days <= $bucket['max']) {
                    $amounts[$index] += $amount;
                    break;
                }
            }
        }

        $total = array_sum($amounts);
        return array('total' => $total, 'buckets' => $this->formatAgingBuckets($bucketDefs, $amounts, $total));
    }

    private function formatAgingBuckets(array $bucketDefs, array $amounts, float $total = 0.0): array
    {
        $buckets = array();
        foreach ($bucketDefs as $index => $bucket) {
            $amount = (float) ($amounts[$index] ?? 0);
            $buckets[] = array(
                'label' => (string) $bucket['label'],
                'amount' => $amount,
                'percentage' => $total > 0 ? round(($amount / $total) * 100, 2) : 0.0,
                'color' => (string) $bucket['color'],
            );
        }
        return $buckets;
    }

    private function budgetUtilization(int $companyId, array $filters, array $range): float
    {
        $db = $this->db();
        if (!$db->tableExists('finance_budget_actuals')) {
            return 0.0;
        }

        $builder = $db->table('finance_budget_actuals')
            ->select('COALESCE(SUM(budget_amount), 0) AS budget_total, COALESCE(SUM(actual_amount), 0) AS actual_total', false)
            ->where('company_id', $companyId);
        if ($db->fieldExists('deleted_at', 'finance_budget_actuals')) {
            $builder->where('deleted_at', null);
        }
        $this->applyBranchFilter($builder, $filters, 'finance_budget_actuals');
        if ($db->fieldExists('record_date', 'finance_budget_actuals')) {
            $this->applyDateRange($builder, 'record_date', $range);
        }

        $row = $builder->get()->getRowArray();
        $budget = (float) ($row['budget_total'] ?? 0);
        $actual = (float) ($row['actual_total'] ?? 0);
        return $budget <= 0 ? 0.0 : round(($actual / $budget) * 100, 2);
    }

    private function moduleCards(int $companyId, array $filters, array $range, float $revenue, float $expenses, float $budgetUsed): array
    {
        return array(
            $this->moduleCard('sales_overview', 'Sales Overview', 'accounts-receivable', array(
                array('label' => 'Period Revenue', 'value' => $revenue, 'type' => 'money'),
                array('label' => 'Open Receivables', 'value' => $this->sumOpenBalance($companyId, $filters, 'finance_ar_receivables'), 'type' => 'money'),
                array('label' => 'Receipts MTD', 'value' => $this->sumReceiptsMtd($companyId, $filters), 'type' => 'money'),
            )),
            $this->moduleCard('inventory', 'Inventory', 'inventory', array(
                array('label' => 'Stock Value', 'value' => $this->sumColumn($companyId, $filters, 'finance_inv_stock_valuations', 'stock_value', $range), 'type' => 'money'),
                array('label' => 'Available Qty', 'value' => $this->sumColumn($companyId, $filters, 'finance_inv_warehouse_stock', 'available_qty', array()), 'type' => 'number'),
                array('label' => 'Movement Value', 'value' => $this->sumColumn($companyId, $filters, 'finance_inv_inventory_movements', 'value_amount', $range), 'type' => 'money'),
            )),
            $this->moduleCard('assets', 'Assets', 'assets', array(
                array('label' => 'Book Value', 'value' => $this->sumColumn($companyId, $filters, 'finance_assets_register', 'book_value', array()), 'type' => 'money'),
                array('label' => 'FY Disposals', 'value' => $this->annualDisposalMetric($companyId, $filters, 'assets_disposed'), 'type' => 'number'),
                array('label' => 'FY Net G/L', 'value' => $this->annualDisposalMetric($companyId, $filters, 'net_gain_loss'), 'type' => 'money'),
            )),
            $this->moduleCard('budget', 'Budget', 'budget-controls', array(
                array('label' => 'Budget', 'value' => $this->sumColumn($companyId, $filters, 'finance_budget_actuals', 'budget_amount', $range), 'type' => 'money'),
                array('label' => 'Actual Spend', 'value' => $this->sumColumn($companyId, $filters, 'finance_budget_actuals', 'actual_amount', $range), 'type' => 'money'),
                array('label' => 'Utilization', 'value' => $budgetUsed, 'type' => 'percent'),
            )),
            $this->moduleCard('expenses', 'Expenses', 'expenses', array(
                array('label' => 'GL Expenses', 'value' => $expenses, 'type' => 'money'),
                array('label' => 'Open Claims', 'value' => $this->countExpenseClaims($companyId, $filters, array('draft', 'submitted', 'manager_review', 'finance_review')), 'type' => 'number'),
                array('label' => 'Claimed Amount', 'value' => $this->sumExpenseClaims($companyId, $filters, $range), 'type' => 'money'),
            )),
        );
    }

    private function countExpenseClaims(int $companyId, array $filters, array $statuses): float
    {
        $db = $this->db();
        if (!$db->tableExists('finance_expense_claims')) {
            return 0.0;
        }
        $builder = $db->table('finance_expense_claims')
            ->where('company_id', $companyId)
            ->where('deleted_at', null);
        if (!empty($statuses)) {
            $builder->whereIn('status', $statuses);
        }
        $this->applyBranchFilter($builder, $filters, 'finance_expense_claims');
        return (float) $builder->countAllResults();
    }

    private function sumExpenseClaims(int $companyId, array $filters, array $range): float
    {
        $db = $this->db();
        if (!$db->tableExists('finance_expense_claims')) {
            return 0.0;
        }
        $builder = $db->table('finance_expense_claims')
            ->select('COALESCE(SUM(total_claimed), 0) AS total', false)
            ->where('company_id', $companyId)
            ->where('deleted_at', null);
        $this->applyBranchFilter($builder, $filters, 'finance_expense_claims');
        if (!empty($range['from'])) {
            $builder->where('claim_date >=', $range['from']);
        }
        if (!empty($range['to'])) {
            $builder->where('claim_date <=', $range['to']);
        }
        $row = $builder->get()->getRowArray();
        return (float) ($row['total'] ?? 0);
    }

    private function sumReceiptsMtd(int $companyId, array $filters): float
    {
        $db = $this->db();
        if (!$db->tableExists('finance_ar_customer_receipts')) {
            return 0.0;
        }
        $builder = $db->table('finance_ar_customer_receipts')
            ->select('COALESCE(SUM(amount), 0) AS total', false)
            ->where('company_id', $companyId)
            ->where('receipt_date >=', date('Y-m-01'))
            ->where('receipt_date <=', date('Y-m-t'));
        if ($db->fieldExists('deleted_at', 'finance_ar_customer_receipts')) {
            $builder->where('deleted_at', null);
        }
        $this->applyBranchFilter($builder, $filters, 'finance_ar_customer_receipts');
        $row = $builder->get()->getRowArray();
        return (float) ($row['total'] ?? 0);
    }

    private function sumColumn(int $companyId, array $filters, string $table, string $column, array $range): float
    {
        $db = $this->db();
        if (!$db->tableExists($table) || !$db->fieldExists($column, $table)) {
            return 0.0;
        }
        $builder = $db->table($table)
            ->select('COALESCE(SUM(' . $column . '), 0) AS total', false)
            ->where('company_id', $companyId);
        if ($db->fieldExists('deleted_at', $table)) {
            $builder->where('deleted_at', null);
        }
        $this->applyBranchFilter($builder, $filters, $table);
        $dateColumn = $this->guessDateColumn($db, $table);
        if ($dateColumn !== '' && !empty($range['from'])) {
            $this->applyDateRange($builder, $dateColumn, $range);
        }
        $row = $builder->get()->getRowArray();
        return (float) ($row['total'] ?? 0);
    }

    private function guessDateColumn($db, string $table): string
    {
        foreach (array('record_date', 'ledger_date', 'movement_date', 'depreciation_date', 'transaction_date', 'entry_date', 'invoice_date') as $column) {
            if ($db->fieldExists($column, $table)) {
                return $column;
            }
        }
        return '';
    }

    private function guessRegisterDateColumn(string $table): string
    {
        $db = $this->db();
        foreach (array('invoice_date', 'record_date', 'voucher_date', 'entry_date', 'transaction_date', 'created_at') as $column) {
            if ($db->fieldExists($column, $table)) {
                return $column;
            }
        }
        return '';
    }

    private function ledgerWhereSql(int $companyId, array $filters, array $range, bool $cashBankOnly = false): array
    {
        $db = $this->db();
        $sql = 'WHERE le.company_id = ?';
        $params = array($companyId);
        if ($db->fieldExists('deleted_at', 'finance_gl_ledger_entries')) {
            $sql .= ' AND le.deleted_at IS NULL';
        }
        if ($db->fieldExists('status', 'finance_gl_ledger_entries')) {
            $sql .= ' AND le.status = ?';
            $params[] = 'posted';
        }
        $branchId = (int) ($filters['branch_id'] ?? 0);
        if ($branchId > 0) {
            $sql .= ' AND le.branch_id = ?';
            $params[] = $branchId;
        }
        if (!empty($range['from'])) {
            $sql .= ' AND le.ledger_date >= ?';
            $params[] = $range['from'];
        }
        if (!empty($range['to'])) {
            $sql .= ' AND le.ledger_date <= ?';
            $params[] = $range['to'];
        }
        if ($cashBankOnly) {
            $sql .= ' AND (' . $this->cashBankConditionSql() . ')';
        }
        return array('sql' => $sql, 'params' => $params);
    }

    private function accountsJoinSql(): string
    {
        if ($this->db()->tableExists('finance_gl_accounts')) {
            return 'LEFT JOIN finance_gl_accounts ga ON ga.id = le.account_id AND ga.company_id = le.company_id';
        }
        if ($this->db()->tableExists('finance_accounts')) {
            return 'LEFT JOIN finance_accounts ga ON ga.id = le.account_id AND ga.company_id = le.company_id';
        }

        return '';
    }

    private function accountFieldExpression(string $field): string
    {
        return 'LOWER(COALESCE(ga.' . $field . ', le.' . $field . ", ''))";
    }

    private function accountTypeExpression(): string
    {
        $code = $this->accountFieldExpression('account_code');
        $name = $this->accountFieldExpression('account_name');
        $type = "LOWER(COALESCE(NULLIF(ga.account_type, ''), ''))";
        $fallback = "CASE
            WHEN {$code} LIKE '4%' OR {$name} LIKE '%sales%' OR {$name} LIKE '%revenue%' OR {$name} LIKE '%income%' THEN 'income'
            WHEN {$code} LIKE '5%' OR {$name} LIKE '%purchase%' OR {$name} LIKE '%expense%' OR {$name} LIKE '%cost%' OR {$name} LIKE '%salary%' OR {$name} LIKE '%depreciation%' THEN 'expense'
            WHEN {$name} LIKE '%payable%' OR {$name} LIKE '%creditor%' OR {$name} LIKE '%liability%' THEN 'liability'
            WHEN {$name} LIKE '%receivable%' OR {$name} LIKE '%debtor%' OR {$name} LIKE '%cash%' OR {$name} LIKE '%bank%' OR {$name} LIKE '%asset%' THEN 'asset'
            ELSE '' END";

        return "COALESCE(NULLIF({$type}, ''), {$fallback})";
    }

    private function cashBankConditionSql(): string
    {
        $code = $this->accountFieldExpression('account_code');
        $name = $this->accountFieldExpression('account_name');
        return "({$code} LIKE 'cash%'
            OR {$code} LIKE 'bank%'
            OR {$code} LIKE '%bank%'
            OR {$name} LIKE '%cash%'
            OR {$name} LIKE '%bank%'
            OR {$name} LIKE '%hdfc%'
            OR {$name} LIKE '%icici%'
            OR {$name} LIKE '%sbi%'
            OR {$name} LIKE '%current account%')";
    }

    private function applyBranchFilter($builder, array $filters, string $table = ''): void
    {
        $branchId = (int) ($filters['branch_id'] ?? 0);
        if ($branchId <= 0 || $table === '') {
            return;
        }
        if ($this->db()->fieldExists('branch_id', $table)) {
            $builder->where('branch_id', $branchId);
        }
    }

    private function applyDateRange($builder, string $column, array $range): void
    {
        if (!empty($range['from'])) {
            $builder->where($column . ' >=', $range['from']);
        }
        if (!empty($range['to'])) {
            $builder->where($column . ' <=', $range['to']);
        }
    }

    private function money(float $value): string
    {
        return number_format($value, 2);
    }

    private function kpi(string $metricKey, string $label, float $value, string $icon, string $color, string $delta, string $note, string $route): array
    {
        return array(
            'metric_key' => $metricKey,
            'label' => $label,
            'route' => $route,
            'icon' => $icon,
            'color' => $color,
            'value' => $value,
            'type' => $metricKey === 'budget_used' ? 'percent' : 'money',
            'delta' => $delta,
            'delta_direction' => ($metricKey === 'net_profit' && $value < 0) ? 'down' : (strpos($delta, '▼') === 0 ? 'down' : 'up'),
            'note' => $note,
        );
    }

    private function annualDisposalMetric(int $companyId, array $filters, $key): float
    {
        static $cache = array();
        $fy = (string) ($filters['fiscal_year'] ?? '');
        $cacheKey = $companyId . ':' . $fy . ':' . (int) ($filters['branch_id'] ?? 0);
        if (!isset($cache[$cacheKey])) {
            $cache[$cacheKey] = (new FinanceAssetLifecycleService($this->db()))->annualDisposalReport($companyId, $fy, $filters);
        }
        return (float) ($cache[$cacheKey][$key] ?? 0);
    }

    private function moduleCard(string $cardKey, string $title, string $route, array $metrics): array
    {
        $normalized = array();
        foreach ($metrics as $index => $metric) {
            if ($index > 2) {
                break;
            }
            $normalized[] = array('label' => (string) ($metric['label'] ?? ''), 'value' => $metric['value'] ?? 0, 'type' => (string) ($metric['type'] ?? 'money'));
        }
        while (count($normalized) < 3) {
            $normalized[] = array('label' => '-', 'value' => 0, 'type' => 'money');
        }
        return array('card_key' => $cardKey, 'title' => $title, 'route' => $route, 'metrics' => $normalized);
    }

    private function deltaText(float $current, float $previous): string
    {
        $epsilon = 0.005;
        if (abs($previous) < $epsilon) {
            if (abs($current) < $epsilon) {
                return 'No activity this period';
            }
            return $current > 0 ? '▲ New activity' : '▼ Net loss this period';
        }
        if ($previous < 0) {
            if ($current >= 0) {
                return '▲ Recovered vs prior period';
            }
            $change = (($current - $previous) / abs($previous)) * 100;
            return $change >= 0 ? ('▲ ' . number_format($change, 1) . '% vs prior period') : ('▼ ' . number_format(abs($change), 1) . '% vs prior period');
        }
        $change = (($current - $previous) / $previous) * 100;
        return $change >= 0 ? ('▲ ' . number_format($change, 1) . '% vs prior period') : ('▼ ' . number_format(abs($change), 1) . '% vs prior period');
    }

    private function periodLabel(array $filters): string
    {
        $period = (string) ($filters['period'] ?? 'month');
        if ($period === 'custom') {
            $from = trim((string) ($filters['custom_from'] ?? ''));
            $to = trim((string) ($filters['custom_to'] ?? ''));
            if ($from !== '' && $to !== '') {
                return $from . ' to ' . $to;
            }
        }
        $labels = array('today' => 'Today', 'week' => 'This week', 'month' => 'This month', 'year' => 'This year', 'all' => 'All time');
        return isset($labels[$period]) ? $labels[$period] : 'Selected period';
    }

    private function normalizeFilters(array $filters): array
    {
        $filters['company_id'] = max(1, (int) ($filters['company_id'] ?? 1));
        $filters['branch_id'] = max(0, (int) ($filters['branch_id'] ?? 0));
        $filters['period'] = (string) ($filters['period'] ?? 'month');
        $filters['custom_from'] = (string) ($filters['custom_from'] ?? '');
        $filters['custom_to'] = (string) ($filters['custom_to'] ?? '');
        return $filters;
    }

    private function toModuleFilters(array $filters): array
    {
        $range = FinancePeriodRangeService::resolve($filters);
        $moduleDates = FinancePeriodRangeService::toModuleDates($range);

        return array(
            'company_id' => (int) $filters['company_id'],
            'branch_id' => (int) $filters['branch_id'],
            'period' => (string) $filters['period'],
            'from_date' => (string) $moduleDates['from_date'],
            'to_date' => (string) $moduleDates['to_date'],
            'status' => 'posted',
        );
    }

    private function dateRange(array $filters): array
    {
        return FinancePeriodRangeService::resolve($filters);
    }

    private function previousDateRange(array $range): array
    {
        $from = (string) ($range['from'] ?? '');
        $to = (string) ($range['to'] ?? '');
        if ($from === '' || $to === '') {
            return array('from' => '', 'to' => '');
        }
        $start = strtotime($from);
        $end = strtotime($to);
        if ($start === false || $end === false || $end < $start) {
            return array('from' => '', 'to' => '');
        }
        $days = (int) floor(($end - $start) / 86400) + 1;
        $prevEnd = date('Y-m-d', strtotime($from . ' -1 day'));
        $prevStart = date('Y-m-d', strtotime($prevEnd . ' -' . ($days - 1) . ' days'));
        return array('from' => $prevStart, 'to' => $prevEnd);
    }

    private function safeDate(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        $time = strtotime($value);
        return $time === false ? '' : date('Y-m-d', $time);
    }
}
