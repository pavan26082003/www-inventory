<?php

namespace App\Services\finance;

use Config\Finance_Database;
use CodeIgniter\Database\BaseConnection;
use RuntimeException;

/**
 * Live P&L, balance sheet and KPIs from finance_gl_ledger_entries.
 * PHP 7.4.33 compatible.
 */
class FinanceGlReportService
{
    /** @var BaseConnection */
    protected $db;

    public function __construct(BaseConnection $db = null)
    {
        $this->db = $db ?: Finance_Database::ci();
    }

    public function hasGlData(int $companyId): bool
    {
        if (!$this->db->tableExists('finance_gl_ledger_entries')) {
            return false;
        }

        return (int) $this->db->table('finance_gl_ledger_entries')
            ->where('company_id', (int) $companyId)
            ->countAllResults() > 0;
    }

    public function getPeriodRange(int $companyId): array
    {
        $fyStart = $this->resolveFyStartMonth($companyId);
        $now = time();
        $year = (int) date('Y', $now);
        $month = (int) date('n', $now);

        if ($month < $fyStart) {
            $fromYear = $year - 1;
        } else {
            $fromYear = $year;
        }

        $from = sprintf('%04d-%02d-01', $fromYear, $fyStart);
        $to = date('Y-m-d');

        return array('from' => $from, 'to' => $to, 'label' => 'FY ' . $fromYear . '-' . substr((string) ($fromYear + 1), -2));
    }

    public function getKpis(int $companyId): array
    {
        $range = $this->getPeriodRange($companyId);
        $current = $this->periodMetrics($companyId, $range['from'], $range['to']);
        $prevRange = $this->previousPeriodRange($range['from'], $range['to']);
        $previous = $this->periodMetrics($companyId, $prevRange['from'], $prevRange['to']);

        $revenue = (float) ($current['revenue'] ?? 0);
        $expenses = (float) ($current['expenses'] ?? 0);
        $netProfit = $revenue - $expenses;
        $prevRevenue = (float) ($previous['revenue'] ?? 0);
        $prevExpenses = (float) ($previous['expenses'] ?? 0);
        $prevProfit = $prevRevenue - $prevExpenses;

        $assets = $this->balanceSheetTotal($companyId, 'asset', $range['to']);
        $liabilities = $this->balanceSheetTotal($companyId, 'liability', $range['to']);
        $equity = $this->balanceSheetTotal($companyId, 'equity', $range['to']);

        $operational = $this->operationalBalanceSheet($companyId, $range['to']);
        if ($assets <= 0 && $operational['assets'] > 0) {
            $assets = $operational['assets'];
        }
        if ($liabilities <= 0 && $operational['liabilities'] > 0) {
            $liabilities = $operational['liabilities'];
        }
        // Do not plug Equity = Assets − Liabilities. A CA must see a real gap.

        return array(
            $this->kpiRow('total_revenue', 'Total Revenue', $revenue, $prevRevenue, $range['label'], 'trending-up'),
            $this->kpiRow('total_expenses', 'Total Expenses', $expenses, $prevExpenses, $range['label'], 'trending-down'),
            $this->kpiRow('net_profit', 'Net Profit', $netProfit, $prevProfit, $range['label'], 'wallet'),
            $this->kpiRow('total_assets', 'Total Assets', $assets, 0, 'As of ' . $range['to'], 'landmark', $operational['assets_note']),
            $this->kpiRow('total_liabilities', 'Total Liabilities', $liabilities, 0, 'As of ' . $range['to'], 'scale', $operational['liabilities_note']),
            $this->kpiRow('total_equity', 'Total Equity', $equity, 0, 'As of ' . $range['to'], 'pie-chart', $operational['equity_note']),
        );
    }

    public function getReportTables(int $companyId): array
    {
        $range = $this->getPeriodRange($companyId);
        $prevRange = $this->previousPeriodRange($range['from'], $range['to']);

        $tables = array();
        $builders = array(
            function () use ($companyId, $range) {
                return $this->buildTrialBalance($companyId, $range['from'], $range['to']);
            },
            function () use ($companyId, $range, $prevRange) {
                return $this->buildIncomeStatement($companyId, $range, $prevRange);
            },
            function () use ($companyId, $range) {
                return $this->buildBalanceSheet($companyId, $range['to']);
            },
            function () use ($companyId) {
                return $this->buildAnnualAssetDisposals($companyId);
            },
        );
        $titles = array('Trial Balance (Live GL)', 'Profit & Loss (Live GL)', 'Balance Sheet (Live GL)', 'Annual Asset Disposals');
        $types = array('trial_balance', 'income_statement', 'balance_sheet', 'annual_asset_disposals');
        foreach ($builders as $i => $builder) {
            try {
                $tables[] = $builder();
            } catch (\Throwable $e) {
                log_message('error', $titles[$i] . ' failed: ' . $e->getMessage());
                $tables[] = $this->failedLiveReport(
                    $types[$i],
                    $titles[$i],
                    $range['from'],
                    $range['to'],
                    $e->getMessage()
                );
            }
        }

        return array_values(array_filter($tables));
    }

    /**
     * Live Trial Balance from finance_gl_ledger_entries (+ COA opening balances).
     * Public so standalone/report APIs can call it directly.
     */
    public function buildTrialBalance(int $companyId, string $fromDate = '', string $asOfDate = ''): array
    {
        if ($fromDate === '' || $asOfDate === '') {
            $range = $this->getPeriodRange($companyId);
            $fromDate = $fromDate !== '' ? $fromDate : $range['from'];
            $asOfDate = $asOfDate !== '' ? $asOfDate : $range['to'];
        }

        $rows = array();
        $sort = 1;
        $totalDebit = 0.0;
        $totalCredit = 0.0;

        $accounts = $this->trialBalanceAccounts($companyId, $fromDate, $asOfDate);
        foreach ($accounts as $line) {
            $opening = (float) ($line['opening_balance'] ?? 0);
            $periodDebit = round((float) ($line['period_debit'] ?? 0), 2);
            $periodCredit = round((float) ($line['period_credit'] ?? 0), 2);
            $closing = round($opening + $periodDebit - $periodCredit, 2);

            $debitClose = $closing >= 0 ? $closing : 0.0;
            $creditClose = $closing < 0 ? abs($closing) : 0.0;

            if (abs($opening) < 0.005 && $periodDebit < 0.005 && $periodCredit < 0.005) {
                continue;
            }

            $totalDebit += $debitClose;
            $totalCredit += $creditClose;

            $code = (string) ($line['account_code'] ?? '');
            $name = (string) ($line['account_name'] ?? $code);

            $rows[] = array(
                'id' => 0,
                'report_type' => 'trial_balance',
                'kpi_key' => 'trial_balance',
                'section_name' => ucfirst((string) ($line['account_type'] ?? 'general')),
                'row_label' => $code !== '' ? ($code . ' · ' . $name) : $name,
                'amount_current' => $debitClose,
                'amount_previous' => $creditClose,
                'variance_amount' => $closing,
                'variance_percent' => 0,
                'note' => 'Live GL · Opening ' . number_format($opening, 2) . ' · Dr ' . number_format($periodDebit, 2) . ' · Cr ' . number_format($periodCredit, 2),
                'status' => 'normal',
                'sort_order' => $sort++,
                'account_code' => $code,
                'account_name' => $name,
                'account_type' => (string) ($line['account_type'] ?? ''),
                'opening_balance' => round($opening, 2),
                'period_debit' => $periodDebit,
                'period_credit' => $periodCredit,
                'closing_debit' => round($debitClose, 2),
                'closing_credit' => round($creditClose, 2),
                'closing_balance' => $closing,
            );
        }

        $difference = round($totalDebit - $totalCredit, 2);
        $rows[] = array(
            'id' => 0,
            'report_type' => 'trial_balance',
            'kpi_key' => 'trial_balance',
            'section_name' => 'Summary',
            'row_label' => 'Total',
            'amount_current' => round($totalDebit, 2),
            'amount_previous' => round($totalCredit, 2),
            'variance_amount' => $difference,
            'variance_percent' => 0,
            'note' => abs($difference) < 0.01
                ? 'Trial Balance is balanced (' . $fromDate . ' to ' . $asOfDate . ')'
                : 'Trial Balance difference ' . number_format($difference, 2),
            'status' => abs($difference) < 0.01 ? 'normal' : 'warn',
            'sort_order' => $sort,
            'closing_debit' => round($totalDebit, 2),
            'closing_credit' => round($totalCredit, 2),
            'is_balanced' => abs($difference) < 0.01,
        );

        return array(
            'report_type' => 'trial_balance',
            'title' => 'Trial Balance (Live GL)',
            'from_date' => $fromDate,
            'to_date' => $asOfDate,
            'summary' => array(
                'total_debit' => round($totalDebit, 2),
                'total_credit' => round($totalCredit, 2),
                'difference' => $difference,
                'is_balanced' => abs($difference) < 0.01,
            ),
            'rows' => $rows,
        );
    }

    protected function trialBalanceAccounts(int $companyId, string $fromDate, string $asOfDate): array
    {
        $map = array();

        if ($this->db->tableExists('finance_gl_accounts')) {
            $accountBuilder = $this->db->table('finance_gl_accounts')
                ->where('company_id', (int) $companyId);
            if ($this->db->fieldExists('deleted_at', 'finance_gl_accounts')) {
                $accountBuilder->where('deleted_at', null);
            }
            $accounts = $accountBuilder
                ->orderBy('account_code', 'ASC')
                ->get()
                ->getResultArray();

            foreach ($accounts as $account) {
                $id = (int) ($account['id'] ?? 0);
                if ($id <= 0) {
                    continue;
                }
                $status = strtolower(trim((string) ($account['status'] ?? 'active')));
                if ($status !== '' && $status !== 'active') {
                    continue;
                }
                $key = 'id:' . $id;
                $map[$key] = array(
                    'account_id' => $id,
                    'account_code' => (string) ($account['account_code'] ?? ''),
                    'account_name' => (string) ($account['account_name'] ?? ''),
                    'account_type' => strtolower((string) ($account['account_type'] ?? 'asset')),
                    'opening_balance' => 0.0,
                    'period_debit' => 0.0,
                    'period_credit' => 0.0,
                );
            }
        }

        if (!$this->db->tableExists('finance_gl_ledger_entries')) {
            return array_values($map);
        }

        $join = $this->accountsJoinSql();
        $liveWhere = $this->glLiveWhereSql('le');
        $sql = 'SELECT
            COALESCE(le.account_id, 0) AS account_id,
            COALESCE(ga.account_code, le.account_code, \'\') AS account_code,
            COALESCE(ga.account_name, le.account_name, \'Account\') AS account_name,
            LOWER(COALESCE(ga.account_type, \'asset\')) AS account_type,
            COALESCE(SUM(CASE WHEN le.ledger_date < ? THEN le.debit - le.credit ELSE 0 END), 0) AS prior_net,
            COALESCE(SUM(CASE WHEN le.ledger_date >= ? AND le.ledger_date <= ? THEN le.debit ELSE 0 END), 0) AS period_debit,
            COALESCE(SUM(CASE WHEN le.ledger_date >= ? AND le.ledger_date <= ? THEN le.credit ELSE 0 END), 0) AS period_credit
            FROM finance_gl_ledger_entries le
            ' . $join . '
            WHERE le.company_id = ?
            AND le.ledger_date <= ?
            ' . $liveWhere . '
            GROUP BY COALESCE(le.account_id, 0), COALESCE(ga.account_code, le.account_code, \'\'), COALESCE(ga.account_name, le.account_name, \'Account\'), LOWER(COALESCE(ga.account_type, \'asset\'))
            ORDER BY account_code ASC';

        $ledgerRows = $this->queryGlOrFail($sql, array(
            $fromDate,
            $fromDate,
            $asOfDate,
            $fromDate,
            $asOfDate,
            (int) $companyId,
            $asOfDate,
        ), 'Trial Balance');

        foreach ($ledgerRows as $row) {
            $accountId = (int) ($row['account_id'] ?? 0);
            $code = (string) ($row['account_code'] ?? '');
            $key = $accountId > 0 ? ('id:' . $accountId) : ('code:' . $code);
            if (!isset($map[$key])) {
                $map[$key] = array(
                    'account_id' => $accountId,
                    'account_code' => $code,
                    'account_name' => (string) ($row['account_name'] ?? $code),
                    'account_type' => strtolower((string) ($row['account_type'] ?? 'asset')),
                    'opening_balance' => 0.0,
                    'period_debit' => 0.0,
                    'period_credit' => 0.0,
                );
            }

            $map[$key]['opening_balance'] = round(
                (float) ($map[$key]['opening_balance'] ?? 0) + (float) ($row['prior_net'] ?? 0),
                2
            );
            $map[$key]['period_debit'] = round((float) ($row['period_debit'] ?? 0), 2);
            $map[$key]['period_credit'] = round((float) ($row['period_credit'] ?? 0), 2);
            if ($code !== '' && empty($map[$key]['account_code'])) {
                $map[$key]['account_code'] = $code;
            }
            if (!empty($row['account_name'])) {
                $map[$key]['account_name'] = (string) $row['account_name'];
            }
            if (!empty($row['account_type'])) {
                $map[$key]['account_type'] = strtolower((string) $row['account_type']);
            }
        }

        return array_values($map);
    }

    public function getCharts(int $companyId): array
    {
        $range = $this->getPeriodRange($companyId);
        if (!$this->db->tableExists('finance_gl_ledger_entries')) {
            return array();
        }

        $join = $this->accountsJoinSql();
        $sql = 'SELECT DATE_FORMAT(le.ledger_date, \'%Y-%m\') AS period_label,
            COALESCE(SUM(CASE WHEN LOWER(COALESCE(ga.account_type, \'\')) = \'income\' THEN le.credit ELSE 0 END), 0) AS revenue,
            COALESCE(SUM(CASE WHEN LOWER(COALESCE(ga.account_type, \'\')) = \'expense\' THEN le.debit ELSE 0 END), 0) AS expenses
            FROM finance_gl_ledger_entries le
            ' . $join . '
            WHERE le.company_id = ?
            AND le.ledger_date >= ?
            AND le.ledger_date <= ?
            ' . $this->glLiveWhereSql('le') . '
            GROUP BY DATE_FORMAT(le.ledger_date, \'%Y-%m\')
            ORDER BY period_label ASC';

        $rows = $this->queryGlOrFail($sql, array((int) $companyId, $range['from'], $range['to']), 'P&L chart');
        $charts = array();
        $sort = 1;

        foreach ($rows as $row) {
            $label = (string) ($row['period_label'] ?? '');
            $revenue = (float) ($row['revenue'] ?? 0);
            $expenses = (float) ($row['expenses'] ?? 0);
            if ($revenue <= 0 && $expenses <= 0) {
                continue;
            }

            $charts[] = array(
                'id' => 0,
                'chart_key' => 'gl_profit_trend',
                'chart_type' => 'bar',
                'label' => $label,
                'value_one' => $revenue,
                'value_two' => $expenses,
                'value_three' => $revenue - $expenses,
                'series_one_label' => 'Revenue',
                'series_two_label' => 'Expenses',
                'series_three_label' => 'Net Profit',
                'sort_order' => $sort++,
            );
        }

        return $charts;
    }

    protected function buildIncomeStatement(int $companyId, array $range, array $prevRange): array
    {
        $lines = $this->accountTypeBreakdown($companyId, array('income', 'expense'), $range['from'], $range['to']);
        $prevLines = $this->accountTypeBreakdown($companyId, array('income', 'expense'), $prevRange['from'], $prevRange['to']);
        $prevMap = array();
        foreach ($prevLines as $line) {
            $prevMap[(string) $line['account_code']] = (float) $line['amount'];
        }

        $rows = array();
        $sort = 1;
        $totalIncome = 0.0;
        $totalExpense = 0.0;

        foreach ($lines as $line) {
            $type = strtolower((string) ($line['account_type'] ?? ''));
            $amount = (float) ($line['amount'] ?? 0);
            if ($amount <= 0) {
                continue;
            }

            if ($type === 'income') {
                $totalIncome += $amount;
            } else {
                $totalExpense += $amount;
            }

            $code = (string) ($line['account_code'] ?? '');
            $prev = isset($prevMap[$code]) ? (float) $prevMap[$code] : 0.0;
            $variance = round($amount - $prev, 2);
            $varPct = $prev > 0 ? round(($variance / $prev) * 100, 2) : 0.0;

            $rows[] = array(
                'id' => 0,
                'report_type' => 'income_statement',
                'kpi_key' => $type === 'income' ? 'total_revenue' : 'total_expenses',
                'section_name' => $type === 'income' ? 'Revenue' : 'Expenses',
                'row_label' => (string) ($line['account_name'] ?? $code),
                'amount_current' => $amount,
                'amount_previous' => $prev,
                'variance_amount' => $variance,
                'variance_percent' => $varPct,
                'note' => 'Live GL · ' . $code,
                'status' => 'normal',
                'sort_order' => $sort++,
            );
        }

        $net = round($totalIncome - $totalExpense, 2);
        $rows[] = array(
            'id' => 0,
            'report_type' => 'income_statement',
            'kpi_key' => 'net_profit',
            'section_name' => 'Summary',
            'row_label' => 'Net Profit / (Loss)',
            'amount_current' => $net,
            'amount_previous' => 0,
            'variance_amount' => $net,
            'variance_percent' => 0,
            'note' => 'Computed from posted GL entries (' . $range['label'] . ')',
            'status' => $net >= 0 ? 'normal' : 'warn',
            'sort_order' => $sort,
        );

        return array(
            'report_type' => 'income_statement',
            'title' => 'Income Statement (Live GL)',
            'rows' => $rows,
        );
    }

    protected function buildBalanceSheet(int $companyId, string $asOfDate): array
    {
        $types = array(
            'asset' => 'Assets',
            'liability' => 'Liabilities',
            'equity' => 'Equity',
        );

        $rows = array();
        $sort = 1;

        foreach ($types as $type => $section) {
            $lines = $this->balanceSheetAccounts($companyId, $type, $asOfDate);
            foreach ($lines as $line) {
                $amount = (float) ($line['amount'] ?? 0);
                if (abs($amount) < 0.01) {
                    continue;
                }

                $rows[] = array(
                    'id' => 0,
                    'report_type' => 'balance_sheet',
                    'kpi_key' => 'total_' . $type . 's',
                    'section_name' => $section,
                    'row_label' => (string) ($line['account_name'] ?? ''),
                    'amount_current' => abs($amount),
                    'amount_previous' => 0,
                    'variance_amount' => 0,
                    'variance_percent' => 0,
                    'note' => 'Live GL · ' . (string) ($line['account_code'] ?? ''),
                    'status' => 'normal',
                    'sort_order' => $sort++,
                );
            }
        }

        return array(
            'report_type' => 'balance_sheet',
            'title' => 'Balance Sheet (Live GL)',
            'rows' => $rows,
        );
    }

    protected function periodMetrics(int $companyId, string $from, string $to): array
    {
        if (!$this->db->tableExists('finance_gl_ledger_entries')) {
            return array('revenue' => 0, 'expenses' => 0);
        }

        $join = $this->accountsJoinSql();
        $sql = 'SELECT
            COALESCE(SUM(CASE WHEN LOWER(COALESCE(ga.account_type, \'\')) = \'income\' THEN le.credit ELSE 0 END), 0) AS revenue,
            COALESCE(SUM(CASE WHEN LOWER(COALESCE(ga.account_type, \'\')) = \'expense\' THEN le.debit ELSE 0 END), 0) AS expenses
            FROM finance_gl_ledger_entries le
            ' . $join . '
            WHERE le.company_id = ?
            AND le.ledger_date >= ?
            AND le.ledger_date <= ?
            ' . $this->glLiveWhereSql('le');

        $metrics = $this->queryGlOrFail($sql, array((int) $companyId, $from, $to), 'P&L metrics');
        $row = isset($metrics[0]) ? $metrics[0] : array();

        return array(
            'revenue' => round((float) ($row['revenue'] ?? 0), 2),
            'expenses' => round((float) ($row['expenses'] ?? 0), 2),
        );
    }

    protected function accountTypeBreakdown(int $companyId, array $types, string $from, string $to): array
    {
        if (!$this->db->tableExists('finance_gl_ledger_entries')) {
            return array();
        }

        $placeholders = implode(',', array_fill(0, count($types), '?'));
        $join = $this->accountsJoinSql();
        $params = array((int) $companyId, $from, $to);
        foreach ($types as $type) {
            $params[] = strtolower($type);
        }

        $sql = 'SELECT
            COALESCE(ga.account_code, le.account_code, \'\') AS account_code,
            COALESCE(ga.account_name, le.account_name, \'Account\') AS account_name,
            LOWER(COALESCE(ga.account_type, \'expense\')) AS account_type,
            COALESCE(SUM(CASE WHEN LOWER(COALESCE(ga.account_type, \'\')) = \'income\' THEN le.credit ELSE le.debit END), 0) AS amount
            FROM finance_gl_ledger_entries le
            ' . $join . '
            WHERE le.company_id = ?
            AND le.ledger_date >= ?
            AND le.ledger_date <= ?
            ' . $this->glLiveWhereSql('le') . '
            AND LOWER(COALESCE(ga.account_type, \'\')) IN (' . $placeholders . ')
            GROUP BY COALESCE(le.account_id, 0), COALESCE(ga.account_code, le.account_code, \'\'), COALESCE(ga.account_name, le.account_name, \'Account\'), LOWER(COALESCE(ga.account_type, \'expense\'))
            HAVING amount > 0
            ORDER BY account_type DESC, account_code ASC';

        return $this->queryGlOrFail($sql, $params, 'P&L breakdown');
    }

    protected function balanceSheetAccounts(int $companyId, string $accountType, string $asOfDate): array
    {
        if (!$this->db->tableExists('finance_gl_ledger_entries')) {
            return array();
        }

        $join = $this->accountsJoinSql();
        $sql = 'SELECT
            COALESCE(ga.account_code, le.account_code, \'\') AS account_code,
            COALESCE(ga.account_name, le.account_name, \'Account\') AS account_name,
            COALESCE(SUM(le.debit), 0) - COALESCE(SUM(le.credit), 0) AS amount
            FROM finance_gl_ledger_entries le
            ' . $join . '
            WHERE le.company_id = ?
            AND le.ledger_date <= ?
            ' . $this->glLiveWhereSql('le') . '
            AND LOWER(COALESCE(ga.account_type, \'\')) = ?
            GROUP BY COALESCE(le.account_id, 0), COALESCE(ga.account_code, le.account_code, \'\'), COALESCE(ga.account_name, le.account_name, \'Account\')
            HAVING ABS(amount) >= 0.01
            ORDER BY account_code ASC';

        return $this->queryGlOrFail($sql, array((int) $companyId, $asOfDate, strtolower($accountType)), 'Balance Sheet');
    }

    protected function buildAnnualAssetDisposals(int $companyId): array
    {
        $annual = (new FinanceAssetLifecycleService($this->db))->annualDisposalReport($companyId, '');
        $items = array(
            array('Assets disposed', (float) ($annual['assets_disposed'] ?? 0), 'Posted disposal count for ' . (string) ($annual['fiscal_year'] ?? '')),
            array('Original cost', (float) ($annual['original_cost'] ?? 0), 'Gross acquisition cost removed'),
            array('Accumulated depreciation', (float) ($annual['accumulated_depreciation'] ?? 0), 'Depreciation written off'),
            array('Net book value', (float) ($annual['net_book_value'] ?? 0), 'NBV at disposal'),
            array('Gross proceeds', (float) ($annual['gross_proceeds'] ?? 0), 'Sale / scrap / other proceeds'),
            array('Disposal expenses', (float) ($annual['disposal_expenses'] ?? 0), 'Costs of disposal'),
            array('Net proceeds', (float) ($annual['net_proceeds'] ?? 0), 'Gross proceeds minus expenses'),
            array('Total gain', (float) ($annual['total_gain'] ?? 0), 'Where net proceeds exceed NBV'),
            array('Total loss', (float) ($annual['total_loss'] ?? 0), 'Where NBV exceeds net proceeds'),
            array('Net gain/loss', (float) ($annual['net_gain_loss'] ?? 0), 'Net proceeds − NBV'),
        );
        $rows = array();
        $sort = 1;
        foreach ($items as $item) {
            $rows[] = array(
                'id' => $sort,
                'report_type' => 'annual_asset_disposals',
                'kpi_key' => 'annual_asset_disposals',
                'section_name' => (string) ($annual['fiscal_year'] ?? 'Fiscal Year'),
                'row_label' => $item[0],
                'amount_current' => $item[1],
                'amount_previous' => 0,
                'variance_amount' => 0,
                'variance_percent' => 0,
                'note' => $item[2],
                'status' => 'normal',
                'sort_order' => $sort,
                'period_label' => (string) ($annual['fiscal_year'] ?? ''),
            );
            $sort++;
        }
        return array(
            'report_type' => 'annual_asset_disposals',
            'title' => (string) ($annual['fiscal_year'] ?? 'FY') . ' Asset Disposals',
            'from_date' => (string) ($annual['from_date'] ?? ''),
            'to_date' => (string) ($annual['to_date'] ?? ''),
            'summary' => $annual,
            'rows' => $rows,
        );
    }

    protected function operationalBalanceSheet(int $companyId, string $asOfDate): array
    {
        $cashBank = $this->cashAndBankBalance($companyId, $asOfDate);
        $receivables = $this->sumOpenBalance($companyId, 'finance_ar_receivables', 'balance_due');
        $payables = $this->sumOpenBalance($companyId, 'finance_ap_payables', 'balance_due');
        $inventory = $this->sumColumn($companyId, 'finance_inv_valuation', 'stock_value');
        $fixedAssets = $this->sumColumn($companyId, 'finance_assets_register', 'book_value');

        $assets = round($cashBank + $receivables + $inventory + $fixedAssets, 2);
        $liabilities = round($payables, 2);
        $equity = round(max(0, $assets - $liabilities), 2);

        $assetParts = array();
        if ($cashBank > 0) {
            $assetParts[] = 'Cash/Bank';
        }
        if ($receivables > 0) {
            $assetParts[] = 'Receivables';
        }
        if ($inventory > 0) {
            $assetParts[] = 'Inventory';
        }
        if ($fixedAssets > 0) {
            $assetParts[] = 'Fixed assets';
        }

        return array(
            'assets' => $assets,
            'liabilities' => $liabilities,
            'equity' => $equity,
            'assets_note' => $assets > 0
                ? ('Includes ' . implode(' + ', $assetParts))
                : 'Post asset vouchers or add AR / inventory / bank balances',
            'liabilities_note' => $liabilities > 0
                ? 'Includes open Accounts Payable'
                : 'Post liability vouchers or add AP balances',
            'equity_note' => $equity > 0
                ? 'Assets minus liabilities'
                : ($assets > 0 ? 'Derived from assets − liabilities' : 'Equity builds as you post capital / retained earnings'),
        );
    }

    protected function cashAndBankBalance(int $companyId, string $asOfDate): float
    {
        if (!$this->db->tableExists('finance_gl_ledger_entries')) {
            return 0.0;
        }

        $join = $this->accountsJoinSql();
        $sql = 'SELECT COALESCE(SUM(account_balance), 0) AS balance FROM (
            SELECT SUM(le.debit) - SUM(le.credit) AS account_balance
            FROM finance_gl_ledger_entries le
            ' . $join . '
            WHERE le.company_id = ?
            AND le.ledger_date <= ?
            ' . $this->glLiveWhereSql('le') . '
            AND (' . $this->cashBankConditionSql() . ')
            GROUP BY COALESCE(le.account_id, 0), COALESCE(le.account_code, \'\'), COALESCE(le.account_name, \'\')
        ) cash_accounts';

        $cashRows = $this->queryGlOrFail($sql, array((int) $companyId, $asOfDate), 'Cash/Bank');
        $row = isset($cashRows[0]) ? $cashRows[0] : array();

        return round(max(0, (float) ($row['balance'] ?? 0)), 2);
    }

    protected function cashBankConditionSql(): string
    {
        return "(LOWER(COALESCE(ga.account_code, le.account_code, '')) LIKE 'cash%'
            OR LOWER(COALESCE(ga.account_code, le.account_code, '')) LIKE 'bank%'
            OR LOWER(COALESCE(ga.account_code, le.account_code, '')) LIKE '%bank%'
            OR LOWER(COALESCE(ga.account_name, le.account_name, '')) LIKE '%cash%'
            OR LOWER(COALESCE(ga.account_name, le.account_name, '')) LIKE '%bank%'
            OR LOWER(COALESCE(ga.account_name, le.account_name, '')) LIKE '%hdfc%'
            OR LOWER(COALESCE(ga.account_name, le.account_name, '')) LIKE '%icici%'
            OR LOWER(COALESCE(ga.account_name, le.account_name, '')) LIKE '%sbi%'
            OR LOWER(COALESCE(ga.account_name, le.account_name, '')) LIKE '%current account%')";
    }

    protected function sumOpenBalance(int $companyId, string $table, string $column): float
    {
        if (!$this->db->tableExists($table)) {
            return 0.0;
        }

        $builder = $this->db->table($table)->select('COALESCE(SUM(' . $column . '), 0) AS total', false)
            ->where('company_id', (int) $companyId);

        if ($this->db->fieldExists('deleted_at', $table)) {
            $builder->where('deleted_at', null);
        }

        $row = $builder->get()->getRowArray();

        return round(max(0, (float) ($row['total'] ?? 0)), 2);
    }

    protected function sumColumn(int $companyId, string $table, string $column): float
    {
        if (!$this->db->tableExists($table) || !$this->db->fieldExists($column, $table)) {
            return 0.0;
        }

        $builder = $this->db->table($table)->select('COALESCE(SUM(' . $column . '), 0) AS total', false)
            ->where('company_id', (int) $companyId);

        if ($this->db->fieldExists('deleted_at', $table)) {
            $builder->where('deleted_at', null);
        }

        $row = $builder->get()->getRowArray();

        return round(max(0, (float) ($row['total'] ?? 0)), 2);
    }

    protected function balanceSheetTotal(int $companyId, string $accountType, string $asOfDate): float
    {
        $lines = $this->balanceSheetAccounts($companyId, $accountType, $asOfDate);
        $total = 0.0;
        foreach ($lines as $line) {
            $total += abs((float) ($line['amount'] ?? 0));
        }
        return round($total, 2);
    }

    /**
     * Visible failure payload — never Debit 0 / Credit 0 / Balanced after a dead query.
     */
    protected function failedLiveReport($reportType, $title, $fromDate, $toDate, $message)
    {
        $message = trim((string) $message);
        if ($message === '') {
            $message = $title . ' query failed.';
        }

        return array(
            'report_type' => (string) $reportType,
            'title' => $title . ' — QUERY FAILED',
            'from_date' => (string) $fromDate,
            'to_date' => (string) $toDate,
            'query_failed' => true,
            'summary' => array(
                'total_debit' => 0,
                'total_credit' => 0,
                'difference' => 0,
                'is_balanced' => false,
                'error' => $message,
            ),
            'rows' => array(
                array(
                    'id' => 0,
                    'report_type' => (string) $reportType,
                    'kpi_key' => (string) $reportType,
                    'section_name' => 'Error',
                    'row_label' => $title . ' could not be produced',
                    'amount_current' => 0,
                    'amount_previous' => 0,
                    'variance_amount' => 0,
                    'variance_percent' => 0,
                    'note' => $message,
                    'status' => 'error',
                    'sort_order' => 1,
                    'is_balanced' => false,
                    'closing_debit' => 0,
                    'closing_credit' => 0,
                ),
            ),
        );
    }

    /**
     * Posted, non-deleted GL only. Never compare DATETIME deleted_at to ''.
     */
    protected function glLiveWhereSql(string $alias = 'le'): string
    {
        $sql = '';
        if ($this->db->fieldExists('deleted_at', 'finance_gl_ledger_entries')) {
            $sql .= ' AND ' . $alias . '.deleted_at IS NULL';
        }
        if ($this->db->fieldExists('status', 'finance_gl_ledger_entries')) {
            $sql .= ' AND LOWER(' . $alias . '.status) = \'posted\'';
        }
        return $sql;
    }

    /**
     * @param array<int,mixed> $binds
     * @return array<int,array<string,mixed>>
     */
    protected function queryGlOrFail(string $sql, array $binds, string $reportName)
    {
        try {
            $query = $this->db->query($sql, $binds);
        } catch (\Throwable $e) {
            throw new RuntimeException($reportName . ' query failed: ' . $e->getMessage());
        }
        if ($query === false) {
            $err = $this->db->error();
            throw new RuntimeException(
                $reportName . ' query failed. MySQL #' . (string) ($err['code'] ?? '0') . ': ' . (string) ($err['message'] ?? 'unknown error')
            );
        }
        $err = $this->db->error();
        if (!empty($err['code']) && (int) $err['code'] !== 0) {
            throw new RuntimeException(
                $reportName . ' query failed. MySQL #' . (string) $err['code'] . ': ' . (string) ($err['message'] ?? 'unknown error')
            );
        }

        return $query->getResultArray();
    }

    protected function accountsJoinSql(): string
    {
        if ($this->db->tableExists('finance_gl_accounts')) {
            return 'LEFT JOIN finance_gl_accounts ga ON ga.id = le.account_id AND ga.company_id = le.company_id';
        }
        if ($this->db->tableExists('finance_accounts')) {
            return 'LEFT JOIN finance_accounts ga ON ga.id = le.account_id AND ga.company_id = le.company_id';
        }
        return 'LEFT JOIN (SELECT NULL AS id, NULL AS company_id, NULL AS account_code, NULL AS account_name, NULL AS account_type) ga ON 1=0';
    }

    protected function resolveFyStartMonth(int $companyId): int
    {
        if (!$this->db->tableExists('finance_settings_preferences')) {
            return 4;
        }

        $row = $this->db->table('finance_settings_preferences')
            ->where('company_id', (int) $companyId)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        $start = strtolower(trim((string) ($row['financial_year_start'] ?? 'april')));
        $map = array(
            'january' => 1, 'february' => 2, 'march' => 3, 'april' => 4,
            'may' => 5, 'june' => 6, 'july' => 7, 'august' => 8,
            'september' => 9, 'october' => 10, 'november' => 11, 'december' => 12,
        );

        return isset($map[$start]) ? (int) $map[$start] : 4;
    }

    protected function previousPeriodRange(string $from, string $to): array
    {
        $fromTs = strtotime($from);
        $toTs = strtotime($to);
        $days = max(1, (int) round(($toTs - $fromTs) / 86400) + 1);

        return array(
            'from' => date('Y-m-d', strtotime('-' . $days . ' days', $fromTs)),
            'to' => date('Y-m-d', strtotime('-1 day', $fromTs)),
        );
    }

    protected function kpiRow(string $key, string $label, float $amount, float $previous, string $periodLabel, string $icon, string $detailSummary = ''): array
    {
        $change = $previous > 0 ? round((($amount - $previous) / $previous) * 100, 2) : 0.0;
        $trend = $amount > $previous ? 'up' : ($amount < $previous ? 'down' : 'stable');

        return array(
            'id' => 0,
            'company_id' => 0,
            'period_label' => $periodLabel,
            'kpi_key' => $key,
            'kpi_label' => $label,
            'amount' => round($amount, 2),
            'previous_amount' => round($previous, 2),
            'change_percent' => $change,
            'trend' => $trend,
            'currency_code' => 'INR',
            'card_icon' => $icon,
            'detail_title' => $label . ' (Live GL)',
            'detail_summary' => $detailSummary !== '' ? $detailSummary : 'Computed from posted finance_gl_ledger_entries.',
            'sort_order' => 0,
        );
    }
}
