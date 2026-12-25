<?php

namespace App\Models\finance;


/**
 * Finance Dashboard Model
 *
 * Dashboard cards prefer live module data (GL, AR, AP, banking, budget,
 * inventory, assets). Snapshot tables are used only when module data is absent.
 * PHP 7.4.33 compatible.
 *
 * Important:
 * - branch_id = 0 means "All Branches" (consolidated).
 * - Selecting a specific branch does not fall back to company-level snapshots.
 */
class FinanceDashboardModel extends FinanceBaseModel
{
    protected $table = 'finance_dashboard_kpi_snapshots';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    private $fallback = array(
        'branch_requested' => 0,
        'branch_effective' => 0,
        'branch_fallback' => false,
        'period_fallback' => false,
    );

    private $periodScale = 1.0;

    /**
     * Use the same finance DB helper as all other finance module models.
     * Do not set DBGroup = finance, because this project uses Config\Finance_Database
     * instead of a CodeIgniter database group named "finance".
     */
    private function db()
    {
        return $this->financeDb();
    }

    /**
     * Return complete dashboard payload.
     */
    public function getDashboardData($filters)
    {
        $filters = $this->normalizeFilters($filters);
        $this->fallback = array(
            'branch_requested' => (int) $filters['branch_id'],
            'branch_effective' => (int) $filters['branch_id'],
            'branch_fallback' => false,
            'period_fallback' => false,
        );
        $this->periodScale = 1.0;

        $livePayload = null;
        $aggregationClass = 'App\\Services\\finance\\FinanceDashboardAggregationService';
        if (!class_exists($aggregationClass, false)) {
            $aggregationFiles = array(
                APPPATH . 'Services/finance/FinanceDashboardAggregationService.php',
                APPPATH . 'Services/Finance/FinanceDashboardAggregationService.php',
            );
            foreach ($aggregationFiles as $aggregationFile) {
                if (is_file($aggregationFile)) {
                    require_once $aggregationFile;
                    break;
                }
            }
        }
        if (class_exists($aggregationClass, false)) {
            $livePayload = (new $aggregationClass())->build($filters);
        }
        if (is_array($livePayload) && !empty($livePayload['kpis'])) {
            $summary = $this->getSummary($filters);
            $summary['data_source'] = 'modules';
            if (!empty($livePayload['gl_reconciliation']) && is_array($livePayload['gl_reconciliation'])) {
                $summary['gl_reconciliation'] = $livePayload['gl_reconciliation'];
            }

            return array(
                'companies' => $this->getCompanies(),
                'branches' => $this->getBranches((int) $filters['company_id']),
                'kpis' => $livePayload['kpis'],
                'charts' => $livePayload['charts'],
                'aging' => $livePayload['aging'],
                'modules' => $livePayload['modules'],
                'summary' => $summary,
            );
        }

        $charts = $this->getCharts($filters);
        $kpis = $this->applyPeriodKpiValues($filters, $this->getKpis($filters), $charts);
        $aging = $this->applyPeriodAgingValues($filters, $this->getAging($filters), $kpis, $charts);
        $modules = $this->applyPeriodModuleValues($filters, $this->getModuleCards($filters), $kpis, $charts);

        return array(
            'companies' => $this->getCompanies(),
            'branches' => $this->getBranches((int) $filters['company_id']),
            'kpis' => $kpis,
            'charts' => $charts,
            'aging' => $aging,
            'modules' => $modules,
            'summary' => $this->getSummary($filters),
        );
    }

    /**
     * Return companies for dropdown.
     */
    public function getCompanies()
    {
        if (!$this->db()->tableExists('finance_companies')) {
            return array();
        }

        $builder = $this->db()->table('finance_companies');
        $builder->select('id, company_name, legal_name, status');
        $builder->where('status !=', 'deleted');
        $builder->orderBy('id', 'ASC');

        return $builder->get()->getResultArray();
    }

    /**
     * Return branches for selected company.
     */
    public function getBranches($companyId)
    {
        if (!$this->db()->tableExists('finance_branches')) {
            return array();
        }

        $builder = $this->db()->table('finance_branches');
        $builder->select('id, company_id, branch_name, branch_code, status');
        $builder->where('company_id', $companyId);
        $builder->where('status !=', 'deleted');
        $builder->orderBy('id', 'ASC');

        return $builder->get()->getResultArray();
    }

    /**
     * Latest KPI values for current filter.
     */
    private function getKpis($filters)
    {
        if (!$this->db()->tableExists('finance_dashboard_kpi_snapshots')) {
            return array();
        }

        $rows = $this->fetchDashboardRows('finance_dashboard_kpi_snapshots', $filters, 'record_date', function ($builder) {
            $builder->where('status', 'active');
            $builder->where('deleted_at IS NULL', null, false);
            $builder->orderBy('sort_order', 'ASC');
            $builder->orderBy('record_date', 'DESC');
            $builder->orderBy('id', 'DESC');
        });

        $seen = array();
        $out = array();

        foreach ($rows as $row) {
            $key = (string) $row['metric_key'];

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $out[] = $this->formatKpiRow($row);
        }

        return $out;
    }

    /**
     * Chart point data grouped by chart_key.
     */
    private function getCharts($filters)
    {
        $charts = array(
            'profit_trend' => array(),
            'cash_flow' => array(),
        );

        if (!$this->db()->tableExists('finance_dashboard_chart_points')) {
            return $charts;
        }

        $rows = $this->fetchDashboardRows('finance_dashboard_chart_points', $filters, 'record_date', function ($builder) {
            $builder->where('status', 'active');
            $builder->where('deleted_at IS NULL', null, false);
            $builder->orderBy('chart_key', 'ASC');
            $builder->orderBy('sort_order', 'ASC');
            $builder->orderBy('record_date', 'ASC');
        });

        foreach ($rows as $row) {
            $key = (string) $row['chart_key'];

            if (!isset($charts[$key])) {
                $charts[$key] = array();
            }

            $charts[$key][] = array(
                'label' => $row['label_text'],
                'primary' => (float) $row['value_primary'],
                'secondary' => (float) $row['value_secondary'],
                'tertiary' => (float) $row['value_tertiary'],
            );
        }

        return $charts;
    }

    /**
     * Aging buckets grouped by receivables/payables.
     */
    private function getAging($filters)
    {
        $aging = array(
            'receivables' => array('total' => 0, 'buckets' => array()),
            'payables' => array('total' => 0, 'buckets' => array()),
        );

        if (!$this->db()->tableExists('finance_dashboard_aging_buckets')) {
            return $aging;
        }

        $rows = $this->fetchDashboardRows('finance_dashboard_aging_buckets', $filters, 'record_date', function ($builder) {
            $builder->where('status', 'active');
            $builder->where('deleted_at IS NULL', null, false);
            $builder->orderBy('aging_key', 'ASC');
            $builder->orderBy('sort_order', 'ASC');
        });

        foreach ($rows as $row) {
            $key = (string) $row['aging_key'];

            if (!isset($aging[$key])) {
                $aging[$key] = array('total' => 0, 'buckets' => array());
            }

            $amount = (float) $row['amount'];
            $aging[$key]['total'] += $amount;
            $aging[$key]['buckets'][] = array(
                'label' => $row['bucket_label'],
                'amount' => $amount,
                'percentage' => (float) $row['percentage_value'],
                'color' => $row['color_key'],
            );
        }

        return $aging;
    }

    /**
     * Module cards at bottom of dashboard.
     */
    private function getModuleCards($filters)
    {
        if (!$this->db()->tableExists('finance_dashboard_module_cards')) {
            return array();
        }

        $rows = $this->fetchDashboardRows('finance_dashboard_module_cards', $filters, 'record_date', function ($builder) {
            $builder->where('status', 'active');
            $builder->where('deleted_at IS NULL', null, false);
            $builder->orderBy('sort_order', 'ASC');
        });

        $out = array();

        foreach ($rows as $row) {
            $out[] = array(
                'card_key' => $row['card_key'],
                'title' => $row['card_title'],
                'route' => $row['route_key'],
                'metrics' => array(
                    array('label' => $row['metric_1_label'], 'value' => $row['metric_1_value'], 'type' => $row['metric_1_type']),
                    array('label' => $row['metric_2_label'], 'value' => $row['metric_2_value'], 'type' => $row['metric_2_type']),
                    array('label' => $row['metric_3_label'], 'value' => $row['metric_3_value'], 'type' => $row['metric_3_type']),
                ),
            );
        }

        return $out;
    }

    /**
     * Summary numbers for dashboard details.
     */
    private function getSummary($filters)
    {
        return array(
            'company_id' => (int) $filters['company_id'],
            'branch_id' => (int) $filters['branch_id'],
            'effective_branch_id' => (int) $this->fallback['branch_effective'],
            'branch_fallback' => (bool) $this->fallback['branch_fallback'],
            'period_fallback' => (bool) $this->fallback['period_fallback'],
            'period' => $filters['period'],
            'fiscal_year' => isset($filters['fiscal_year']) ? (string) $filters['fiscal_year'] : '',
            'generated_at' => date('Y-m-d H:i:s'),
        );
    }

    /**
     * Rows behind KPI cards.
     */
    public function getDetailRows($metricKey, $filters)
    {
        $filters = $this->normalizeFilters($filters);
        $metricKey = trim((string) $metricKey);

        $rows = array();
        if ($this->db()->tableExists('finance_dashboard_detail_rows')) {
            $rows = $this->fetchDashboardRows('finance_dashboard_detail_rows', $filters, 'record_date', function ($builder) use ($metricKey) {
                $builder->where('metric_key', $metricKey);
                $builder->where('status !=', 'deleted');
                $builder->where('deleted_at IS NULL', null, false);
                $builder->orderBy('record_date', 'DESC');
                $builder->orderBy('id', 'DESC');
                $builder->limit(100);
            });
        }

        // Prefer live expense-related rows so Total Expenses never opens stale AP snapshot routes.
        if ($metricKey === 'total_expenses') {
            $live = $this->liveExpenseDetailRows($filters);
            if (!empty($live)) {
                $rows = $live;
            } else {
                // Rewrite any AP route keys from old snapshots.
                foreach ($rows as &$row) {
                    if (isset($row['route_key']) && in_array((string) $row['route_key'], array('accounts-payable', 'general-ledger'), true)) {
                        $row['route_key'] = 'expenses';
                    }
                }
                unset($row);
            }
        }

        return array(
            'metric_key' => $metricKey,
            'title' => $this->metricTitle($metricKey),
            'rows' => $rows,
        );
    }

    /**
     * Live Total Expenses drill-down: expense claims + recent GL expense postings.
     *
     * @param array $filters
     * @return array
     */
    private function liveExpenseDetailRows(array $filters)
    {
        $db = $this->db();
        $companyId = (int) ($filters['company_id'] ?? 0);
        $rows = array();
        $range = array('from' => '', 'to' => '');
        try {
            if (class_exists('\\App\\Services\\finance\\FinancePeriodRangeService')) {
                $range = \App\Services\finance\FinancePeriodRangeService::resolve($filters);
            }
        } catch (\Throwable $e) {
            $range = array('from' => '', 'to' => '');
        }
        $from = (string) ($range['from'] ?? ($filters['from_date'] ?? $filters['custom_from'] ?? ''));
        $to = (string) ($range['to'] ?? ($filters['to_date'] ?? $filters['custom_to'] ?? ''));

        if ($db->tableExists('finance_expense_claims')) {
            $b = $db->table('finance_expense_claims')
                ->where('company_id', $companyId)
                ->where('deleted_at', null)
                ->orderBy('claim_date', 'DESC')
                ->orderBy('id', 'DESC')
                ->limit(40);
            if ($from !== '') {
                $b->where('claim_date >=', $from);
            }
            if ($to !== '') {
                $b->where('claim_date <=', $to);
            }
            foreach ($b->get()->getResultArray() as $claim) {
                $rows[] = array(
                    'record_date' => (string) ($claim['claim_date'] ?? ''),
                    'reference_no' => (string) ($claim['claim_no'] ?? ''),
                    'title' => trim((string) ($claim['business_purpose'] ?? 'Expense claim')),
                    'source_module' => 'expenses',
                    'party_name' => (string) ($claim['employee_name'] ?? ''),
                    'amount' => (float) ($claim['total_claimed'] ?? 0),
                    'status' => (string) ($claim['status'] ?? ''),
                    'route_key' => 'expenses',
                );
            }
        }

        // Append recent GL expense/cost debit lines when available.
        if ($db->tableExists('finance_gl_ledger_entries')) {
            try {
                $accountJoin = '';
                $typeExpr = "LOWER(COALESCE(a.account_type, a.type, ''))";
                if ($db->tableExists('finance_gl_accounts')) {
                    $accountJoin = 'LEFT JOIN finance_gl_accounts a ON a.id = le.account_id';
                } elseif ($db->tableExists('finance_accounts')) {
                    $accountJoin = 'LEFT JOIN finance_accounts a ON a.id = le.account_id';
                }
                if ($accountJoin !== '') {
                    $sql = "SELECT le.entry_date AS record_date, le.voucher_no AS reference_no,
                        COALESCE(le.narration, le.description, a.account_name, 'GL expense') AS title,
                        'general-ledger' AS source_module,
                        COALESCE(le.party_name, '') AS party_name,
                        le.debit AS amount,
                        COALESCE(le.status, 'posted') AS status
                        FROM finance_gl_ledger_entries le
                        {$accountJoin}
                        WHERE le.company_id = ?
                          AND le.debit > 0
                          AND {$typeExpr} IN ('expense', 'cost')";
                    $params = array($companyId);
                    if ($from !== '') {
                        $sql .= ' AND le.entry_date >= ?';
                        $params[] = $from;
                    }
                    if ($to !== '') {
                        $sql .= ' AND le.entry_date <= ?';
                        $params[] = $to;
                    }
                    $sql .= ' ORDER BY le.entry_date DESC, le.id DESC LIMIT 40';
                    foreach ($db->query($sql, $params)->getResultArray() as $gl) {
                        $rows[] = array(
                            'record_date' => (string) ($gl['record_date'] ?? ''),
                            'reference_no' => (string) ($gl['reference_no'] ?? ''),
                            'title' => (string) ($gl['title'] ?? 'GL expense'),
                            'source_module' => 'general-ledger',
                            'party_name' => (string) ($gl['party_name'] ?? ''),
                            'amount' => (float) ($gl['amount'] ?? 0),
                            'status' => (string) ($gl['status'] ?? 'posted'),
                            'route_key' => 'expenses',
                        );
                    }
                }
            } catch (\Throwable $e) {
                log_message('error', 'Dashboard live expense details failed: ' . $e->getMessage());
            }
        }

        return $rows;
    }

    /**
     * Fetch rows for selected branch only. branch_id = 0 is consolidated All Branches.
     */
    private function fetchDashboardRows($table, $filters, $dateColumn, $queryCallback)
    {
        $branchId = (int) $filters['branch_id'];
        $rows = $this->queryDashboardRows($table, $filters, $dateColumn, $queryCallback, $branchId);

        if (empty($rows) && $this->isConstrainedPeriod($filters)) {
            $rows = $this->queryDashboardRowsWithPeriodFallback(
                $table,
                $filters,
                $dateColumn,
                $queryCallback,
                $branchId
            );
            if (!empty($rows)) {
                $this->fallback['period_fallback'] = true;
            }
        }

        return $rows;
    }

    /**
     * When a strict period window has no rows, use the latest available
     * snapshot on or before the selected period end date.
     */
    private function queryDashboardRowsWithPeriodFallback($table, $filters, $dateColumn, $queryCallback, $branchId)
    {
        $range = $this->dateRange($filters);
        $periodEnd = $range['to'] !== '' ? $range['to'] : date('Y-m-d');
        $periodStart = $range['from'] !== '' ? $range['from'] : $periodEnd;
        $period = (string) ($filters['period'] ?? 'all');

        if ($table === 'finance_dashboard_chart_points') {
            return $this->queryChartRowsWithPeriodFallback(
                $filters,
                $dateColumn,
                $queryCallback,
                $branchId,
                $period,
                $periodStart,
                $periodEnd
            );
        }

        $latestDate = $this->resolveLatestRecordDate($table, $filters, $branchId, $periodEnd);
        if ($latestDate === '') {
            return array();
        }

        return $this->queryDashboardRowsForDateRange(
            $table,
            $filters,
            $dateColumn,
            $queryCallback,
            $branchId,
            $latestDate,
            $latestDate
        );
    }

    /**
     * Chart points need a series. Reuse the latest available dates up to period end.
     */
    private function queryChartRowsWithPeriodFallback($filters, $dateColumn, $queryCallback, $branchId, $period, $periodStart, $periodEnd)
    {
        $rows = $this->queryDashboardRowsForDateRange(
            'finance_dashboard_chart_points',
            $filters,
            $dateColumn,
            $queryCallback,
            $branchId,
            '2000-01-01',
            $periodEnd
        );

        if (empty($rows)) {
            return array();
        }

        if ($period === 'today') {
            $latestDate = $this->resolveLatestRecordDate('finance_dashboard_chart_points', $filters, $branchId, $periodEnd);
            if ($latestDate === '') {
                return array();
            }

            return $this->filterRowsByRecordDate($rows, $latestDate);
        }

        if ($period === 'week') {
            return $this->limitRowsToRecentDates($rows, 7);
        }

        if ($period === 'month') {
            return $this->limitRowsToRecentDates($rows, 8);
        }

        if ($period === 'year') {
            return $this->limitRowsToRecentDates($rows, 12);
        }

        if ($period === 'custom') {
            $customRows = $this->filterRowsToDateRange($rows, $periodStart, $periodEnd);
            if (!empty($customRows)) {
                return $customRows;
            }

            return $this->limitRowsToRecentDates($rows, 8);
        }

        return $this->limitRowsToRecentDates($rows, 8);
    }

    private function filterRowsToDateRange(array $rows, $fromDate, $toDate)
    {
        $fromDate = (string) $fromDate;
        $toDate = (string) $toDate;
        $filtered = array();

        foreach ($rows as $row) {
            $date = (string) ($row['record_date'] ?? '');
            if ($date === '') {
                continue;
            }
            if ($fromDate !== '' && $date < $fromDate) {
                continue;
            }
            if ($toDate !== '' && $date > $toDate) {
                continue;
            }
            $filtered[] = $row;
        }

        return $filtered;
    }

    private function queryDashboardRowsForDateRange($table, $filters, $dateColumn, $queryCallback, $branchId, $fromDate, $toDate)
    {
        $scopedFilters = $filters;
        $scopedFilters['period'] = 'custom';
        $scopedFilters['custom_from'] = $fromDate;
        $scopedFilters['custom_to'] = $toDate;

        return $this->queryDashboardRows($table, $scopedFilters, $dateColumn, $queryCallback, $branchId);
    }

    private function resolveLatestRecordDate($table, $filters, $branchId, $maxDate)
    {
        if (!$this->db()->tableExists($table)) {
            return '';
        }

        $builder = $this->db()->table($table);
        $builder->selectMax('record_date', 'latest_date');
        $builder->where('company_id', (int) $filters['company_id']);

        if ((int) $branchId > 0) {
            $builder->where('branch_id', (int) $branchId);
        } else {
            $builder->where('branch_id', 0);
        }

        if ($maxDate !== '') {
            $builder->where('record_date <=', $maxDate);
        }

        if ($this->db()->fieldExists('status', $table)) {
            $builder->where('status', 'active');
        }

        if ($this->db()->fieldExists('deleted_at', $table)) {
            $builder->where('deleted_at IS NULL', null, false);
        }

        $row = $builder->get()->getRowArray();

        return !empty($row['latest_date']) ? (string) $row['latest_date'] : '';
    }

    private function filterRowsByRecordDate(array $rows, $recordDate)
    {
        $recordDate = (string) $recordDate;
        $filtered = array();

        foreach ($rows as $row) {
            if ((string) ($row['record_date'] ?? '') === $recordDate) {
                $filtered[] = $row;
            }
        }

        return $filtered;
    }

    private function limitRowsToRecentDates(array $rows, $maxDates)
    {
        $maxDates = max(1, (int) $maxDates);
        $dates = array();

        foreach ($rows as $row) {
            $date = (string) ($row['record_date'] ?? '');
            if ($date !== '') {
                $dates[$date] = true;
            }
        }

        if (empty($dates)) {
            return array();
        }

        $dateList = array_keys($dates);
        rsort($dateList, SORT_STRING);
        $allowed = array_flip(array_slice($dateList, 0, $maxDates));
        $filtered = array();

        foreach ($rows as $row) {
            $date = (string) ($row['record_date'] ?? '');
            if (isset($allowed[$date])) {
                $filtered[] = $row;
            }
        }

        usort($filtered, function ($left, $right) {
            return strcmp((string) ($left['record_date'] ?? ''), (string) ($right['record_date'] ?? ''));
        });

        return $filtered;
    }

    private function isConstrainedPeriod($filters)
    {
        $period = isset($filters['period']) ? (string) $filters['period'] : 'all';

        return $period !== '' && $period !== 'all';
    }

    /**
     * Actual row query.
     */
    private function queryDashboardRows($table, $filters, $dateColumn, $queryCallback, $branchId)
    {
        $builder = $this->db()->table($table);
        $builder->where('company_id', (int) $filters['company_id']);

        if ((int) $branchId > 0) {
            $builder->where('branch_id', (int) $branchId);
        } else {
            $builder->where('branch_id', 0);
        }

        $range = $this->dateRange($filters);

        if ($range['from'] !== '') {
            $builder->where($dateColumn . ' >=', $range['from']);
        }

        if ($range['to'] !== '') {
            $builder->where($dateColumn . ' <=', $range['to']);
        }

        if (is_callable($queryCallback)) {
            $queryCallback($builder);
        }

        return $builder->get()->getResultArray();
    }

    /**
     * Apply branch and period filters to a query builder.
     * Kept for backwards compatibility with older methods.
     */
    private function applyCommonFilters($builder, $filters, $dateColumn)
    {
        $branchId = isset($filters['branch_id']) ? (int) $filters['branch_id'] : 0;

        if ($branchId > 0) {
            $builder->where('branch_id', $branchId);
        } else {
            $builder->where('branch_id', 0);
        }

        $range = $this->dateRange($filters);

        if ($range['from'] !== '') {
            $builder->where($dateColumn . ' >=', $range['from']);
        }

        if ($range['to'] !== '') {
            $builder->where($dateColumn . ' <=', $range['to']);
        }
    }

    /**
     * Normalize incoming filter values.
     */
    private function normalizeFilters($filters)
    {
        if (!is_array($filters)) {
            $filters = array();
        }

        $filters['company_id'] = isset($filters['company_id']) ? (int) $filters['company_id'] : 1;
        if ($filters['company_id'] <= 0) {
            $filters['company_id'] = 1;
        }

        $filters['branch_id'] = isset($filters['branch_id']) ? (int) $filters['branch_id'] : 0;
        if ($filters['branch_id'] < 0) {
            $filters['branch_id'] = 0;
        }

        $filters['period'] = isset($filters['period']) ? (string) $filters['period'] : 'all';
        if (!in_array($filters['period'], array('all', 'today', 'week', 'month', 'year', 'custom'), true)) {
            $filters['period'] = 'all';
        }

        $filters['custom_from'] = isset($filters['custom_from']) ? (string) $filters['custom_from'] : '';
        $filters['custom_to'] = isset($filters['custom_to']) ? (string) $filters['custom_to'] : '';
        $filters['fiscal_year'] = isset($filters['fiscal_year']) ? (string) $filters['fiscal_year'] : '';

        return $filters;
    }

    /**
     * Build date range from period filter.
     */
    private function dateRange($filters)
    {
        return \App\Services\finance\FinancePeriodRangeService::resolve($filters);
    }

    /**
     * Validate date string.
     */
    private function safeDate($value)
    {
        $value = trim((string) $value);

        if ($value === '') {
            return '';
        }

        $time = strtotime($value);

        if ($time === false) {
            return '';
        }

        return date('Y-m-d', $time);
    }

    /**
     * Format kpi response row.
     */
    private function formatKpiRow($row)
    {
        return array(
            'metric_key' => $row['metric_key'],
            'label' => $row['metric_label'],
            'route' => $row['route_key'],
            'icon' => $row['icon_key'],
            'color' => $row['color_key'],
            'value' => (float) $row['metric_value'],
            'type' => $row['metric_type'],
            'delta' => $row['delta_label'],
            'delta_direction' => $row['delta_direction'],
            'note' => $row['note'],
        );
    }

    /**
     * Human title for clicked KPI.
     */
    private function metricTitle($metricKey)
    {
        $map = array(
            'total_revenue' => 'Total Revenue Details',
            'total_expenses' => 'Total Expenses Details',
            'net_profit' => 'Net Profit Details',
            'cash_bank' => 'Cash & Bank Details',
            'receivables' => 'Receivables Details',
            'payables' => 'Payables Details',
            'budget_used' => 'Budget Used Details',
        );

        return isset($map[$metricKey]) ? $map[$metricKey] : 'Dashboard Details';
    }

    /**
     * Recompute KPI card values from chart points inside the active period.
     * Snapshot KPI rows are often stored once per month, while chart points carry
     * the date series that should drive period filters on the dashboard.
     */
    private function applyPeriodKpiValues(array $filters, array $kpis, array $charts)
    {
        if (!$this->isConstrainedPeriod($filters) || empty($kpis)) {
            return $kpis;
        }

        $profitPoints = isset($charts['profit_trend']) && is_array($charts['profit_trend']) ? $charts['profit_trend'] : array();
        $cashPoints = isset($charts['cash_flow']) && is_array($charts['cash_flow']) ? $charts['cash_flow'] : array();
        $profitSlices = $this->excludeCloseChartPoints($profitPoints);
        $cashSlices = $this->excludeCloseChartPoints($cashPoints);

        $revenueTotal = 0.0;
        $expenseTotal = 0.0;
        foreach ($profitSlices as $point) {
            $revenueTotal += (float) ($point['primary'] ?? 0);
            $expenseTotal += (float) ($point['secondary'] ?? 0);
        }

        $cashIn = 0.0;
        $cashOut = 0.0;
        foreach ($cashSlices as $point) {
            $cashIn += (float) ($point['primary'] ?? 0);
            $cashOut += (float) ($point['secondary'] ?? 0);
        }

        if ($revenueTotal <= 0.0 && $expenseTotal <= 0.0) {
            $closePoint = $this->findCloseChartPoint($profitPoints);
            if (is_array($closePoint)) {
                $revenueTotal = (float) ($closePoint['primary'] ?? 0);
                $expenseTotal = (float) ($closePoint['secondary'] ?? 0);
            }
        }

        if ($cashIn <= 0.0 && $cashOut <= 0.0) {
            $closeCash = $this->findCloseChartPoint($cashPoints);
            if (is_array($closeCash)) {
                $cashIn = (float) ($closeCash['primary'] ?? 0);
                $cashOut = (float) ($closeCash['secondary'] ?? 0);
            }
        }

        $netProfit = $revenueTotal - $expenseTotal;
        $cashBank = $cashIn - $cashOut;
        $baseRevenue = $this->findKpiValue($kpis, 'total_revenue');
        $this->periodScale = ($revenueTotal > 0.0 && $baseRevenue > 0.0) ? ($revenueTotal / $baseRevenue) : 1.0;
        $scale = $this->periodScale;
        $periodNote = $this->periodLabel($filters);

        foreach ($kpis as &$kpi) {
            $key = (string) ($kpi['metric_key'] ?? '');

            if ($key === 'total_revenue' && $revenueTotal > 0.0) {
                $kpi['value'] = $revenueTotal;
            } elseif ($key === 'total_expenses' && $expenseTotal > 0.0) {
                $kpi['value'] = $expenseTotal;
            } elseif ($key === 'net_profit' && ($revenueTotal > 0.0 || $expenseTotal > 0.0)) {
                $kpi['value'] = $netProfit;
            } elseif ($key === 'cash_bank' && ($cashIn > 0.0 || $cashOut > 0.0)) {
                $kpi['value'] = abs($cashBank) > 0.0 ? abs($cashBank) : $cashIn;
            } elseif (in_array($key, array('receivables', 'payables', 'budget_used'), true)) {
                $kpi['value'] = $this->scalePeriodValue((float) ($kpi['value'] ?? 0), $scale, $key);
            }

            $kpi['note'] = $periodNote;
            $kpi['delta'] = $this->formatPeriodDelta($filters, $profitSlices, $key);
        }
        unset($kpi);

        return $kpis;
    }

    private function applyPeriodAgingValues(array $filters, array $aging, array $kpis, array $charts)
    {
        if (!$this->isConstrainedPeriod($filters) || empty($aging)) {
            return $aging;
        }

        $scale = $this->periodScale;

        foreach (array('receivables', 'payables') as $agingKey) {
            if (!isset($aging[$agingKey]['buckets']) || !is_array($aging[$agingKey]['buckets'])) {
                continue;
            }

            $total = 0.0;
            foreach ($aging[$agingKey]['buckets'] as &$bucket) {
                $bucket['amount'] = $this->scalePeriodValue((float) ($bucket['amount'] ?? 0), $scale, $agingKey);
                $total += (float) $bucket['amount'];
            }
            unset($bucket);

            $aging[$agingKey]['total'] = $total;
        }

        return $aging;
    }

    private function applyPeriodModuleValues(array $filters, array $modules, array $kpis, array $charts)
    {
        if (!$this->isConstrainedPeriod($filters) || empty($modules)) {
            return $modules;
        }

        $scale = $this->periodScale;

        foreach ($modules as &$module) {
            if (!isset($module['metrics']) || !is_array($module['metrics'])) {
                continue;
            }

            foreach ($module['metrics'] as &$metric) {
                $type = (string) ($metric['type'] ?? '');
                if ($type === 'money') {
                    $metric['value'] = $this->scalePeriodValue((float) ($metric['value'] ?? 0), $scale, 'money');
                } elseif ($type === 'percent') {
                    $metric['value'] = round($this->scalePeriodValue((float) ($metric['value'] ?? 0), $scale, 'budget_used'), 2);
                }
            }
            unset($metric);
        }
        unset($module);

        return $modules;
    }

    private function excludeCloseChartPoints(array $points)
    {
        $filtered = array();

        foreach ($points as $point) {
            $label = strtolower((string) ($point['label'] ?? ''));
            if ($label === 'close' || strpos($label, 'close') !== false) {
                continue;
            }
            $filtered[] = $point;
        }

        return $filtered;
    }

    private function findCloseChartPoint(array $points)
    {
        $fallback = null;

        foreach ($points as $point) {
            $label = strtolower((string) ($point['label'] ?? ''));
            if ($label === 'close' || strpos($label, 'close') !== false) {
                return $point;
            }
            $fallback = $point;
        }

        return $fallback;
    }

    private function findKpiValue(array $kpis, $metricKey)
    {
        foreach ($kpis as $kpi) {
            if ((string) ($kpi['metric_key'] ?? '') === (string) $metricKey) {
                return (float) ($kpi['value'] ?? 0);
            }
        }

        return 0.0;
    }

    private function scalePeriodValue($value, $scale, $metricKey)
    {
        $value = (float) $value;
        $scale = (float) $scale;

        if ($value <= 0.0 || $scale <= 0.0) {
            return $value;
        }

        if ($metricKey === 'budget_used') {
            return min(100.0, round($value * $scale, 2));
        }

        return round($value * $scale, 2);
    }

    private function periodLabel(array $filters)
    {
        $period = (string) ($filters['period'] ?? 'all');

        if ($period === 'custom') {
            $from = trim((string) ($filters['custom_from'] ?? ''));
            $to = trim((string) ($filters['custom_to'] ?? ''));
            if ($from !== '' && $to !== '') {
                return $from . ' to ' . $to;
            }
        }

        $labels = array(
            'today' => 'Today',
            'week' => 'This week',
            'month' => 'This month',
            'year' => 'This year',
        );

        return isset($labels[$period]) ? $labels[$period] : 'Selected period';
    }

    private function formatPeriodDelta(array $filters, array $profitSlices, $metricKey)
    {
        $pointCount = count($profitSlices);
        $label = $this->periodLabel($filters);

        if ($pointCount <= 0) {
            return 'No movement in ' . strtolower($label);
        }

        if ($pointCount === 1) {
            return '1 point in ' . strtolower($label);
        }

        return $pointCount . ' points in ' . strtolower($label);
    }
}
