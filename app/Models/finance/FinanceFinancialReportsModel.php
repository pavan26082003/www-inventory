<?php

namespace App\Models\finance;

/**
 * FinanceFinancialReportsModel
 * Dynamic DB-backed Financial Reports model.
 * Safe fix: chooses the DB connection that actually contains report rows
 * and falls back to company_id 1/sample company only when current context has no data.
 * PHP 7.4.33 compatible.
 */
class FinanceFinancialReportsModel
{
    protected $db;
    protected $dbGroup = '';
    protected $tableCache = array();
    protected $companyIdUsed = 0;

    public function __construct()
    {
        $this->db = $this->resolveDatabaseConnection();
    }

    public function getDashboard($companyId)
    {
        $companyId = $this->resolveCompanyId((int) $companyId);
        $this->companyIdUsed = $companyId;

        $glService = new \App\Services\finance\FinanceGlReportService($this->db);
        $useGl = $glService->hasGlData($companyId);

        $kpis = $useGl ? $glService->getKpis($companyId) : $this->getKpis($companyId, false);
        $tables = $useGl ? $this->mergeGlReportTables($companyId, $glService) : $this->getReportTables($companyId, false);
        $charts = $useGl ? $this->mergeGlCharts($companyId, $glService) : $this->getCharts($companyId, false);

        $reportError = '';
        foreach ($tables as $table) {
            if (!empty($table['query_failed'])) {
                $reportError = (string) (($table['summary']['error'] ?? '') ?: ($table['title'] ?? 'Report query failed'));
                break;
            }
        }

        return array(
            'company_id_used' => $companyId,
            'kpis' => $kpis,
            'tables' => $tables,
            'charts' => $charts,
            'generated_at' => date('Y-m-d H:i:s'),
            'report_error' => $reportError,
            'debug' => array_merge($this->getDiagnostics(), array(
                'data_source' => $useGl ? 'live_gl' : 'snapshot',
                'report_error' => $reportError,
            )),
        );
    }

    public function getKpis($companyId, $autoResolve)
    {
        if ($autoResolve !== false) {
            $companyId = $this->resolveCompanyId((int) $companyId);
            $this->companyIdUsed = $companyId;
        }

        if (!$this->tableExists('finance_report_kpis')) {
            return array();
        }

        $rows = $this->db->table('finance_report_kpis')
            ->where('company_id', (int) $companyId)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $out = array();
        foreach ($rows as $row) {
            $out[] = $this->normalizeKpi($row);
        }

        return $out;
    }

    public function getKpiDetails($companyId, $kpiKey)
    {
        $companyId = $this->resolveCompanyId((int) $companyId);
        $this->companyIdUsed = $companyId;
        $kpiKey = $this->cleanKey($kpiKey);

        $kpi = null;
        if ($this->tableExists('finance_report_kpis')) {
            $kpiRow = $this->db->table('finance_report_kpis')
                ->where('company_id', $companyId)
                ->where('kpi_key', $kpiKey)
                ->get()
                ->getRowArray();

            if (is_array($kpiRow)) {
                $kpi = $this->normalizeKpi($kpiRow);
            }
        }

        $rows = array();
        if ($this->tableExists('finance_report_rows')) {
            $rawRows = $this->db->table('finance_report_rows')
                ->where('company_id', $companyId)
                ->where('kpi_key', $kpiKey)
                ->orderBy('report_type', 'ASC')
                ->orderBy('sort_order', 'ASC')
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();

            foreach ($rawRows as $row) {
                $rows[] = $this->normalizeReportRow($row);
            }
        }

        return array(
            'company_id_used' => $companyId,
            'kpi' => $kpi,
            'rows' => $rows,
            'debug' => $this->getDiagnostics()
        );
    }

    public function getRowDetails($companyId, $rowId)
    {
        $companyId = $this->resolveCompanyId((int) $companyId);
        $this->companyIdUsed = $companyId;
        $rowId = (int) $rowId;

        if ($rowId <= 0 || !$this->tableExists('finance_report_rows')) {
            return array(
                'company_id_used' => $companyId,
                'row' => null,
                'detail' => null,
            );
        }

        $row = $this->db->table('finance_report_rows')
            ->where('company_id', $companyId)
            ->where('id', $rowId)
            ->get()
            ->getRowArray();

        if (!is_array($row)) {
            return array(
                'company_id_used' => $companyId,
                'row' => null,
                'detail' => null,
            );
        }

        $normalized = $this->normalizeReportRow($row);
        $detailService = new \App\Services\finance\FinanceFinancialReportsRowDetailService($this->db);
        $detail = $detailService->buildDetail($companyId, $normalized);

        return array(
            'company_id_used' => $companyId,
            'row' => $normalized,
            'detail' => $detail,
        );
    }

    public function getReportTables($companyId, $autoResolve)
    {
        if ($autoResolve !== false) {
            $companyId = $this->resolveCompanyId((int) $companyId);
            $this->companyIdUsed = $companyId;
        }

        if (!$this->tableExists('finance_report_rows')) {
            return array();
        }

        $rows = $this->db->table('finance_report_rows')
            ->where('company_id', (int) $companyId)
            ->orderBy('report_type', 'ASC')
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $grouped = array();
        foreach ($rows as $row) {
            $row = $this->normalizeReportRow($row);
            $type = $row['report_type'];

            if (!isset($grouped[$type])) {
                $grouped[$type] = array(
                    'report_type' => $type,
                    'title' => $this->reportTypeTitle($type),
                    'rows' => array()
                );
            }

            $grouped[$type]['rows'][] = $row;
        }

        $ordered = array();
        $preferred = array('income_statement', 'balance_sheet', 'cash_flow');
        foreach ($preferred as $type) {
            if (isset($grouped[$type])) {
                $ordered[] = $grouped[$type];
                unset($grouped[$type]);
            }
        }

        foreach ($grouped as $item) {
            $ordered[] = $item;
        }

        $auditTable = $this->getAuditLogTable($companyId);
        if (isset($auditTable['rows']) && count($auditTable['rows']) > 0) {
            $ordered[] = $auditTable;
        }

        return $ordered;
    }


    protected function getAuditLogTable($companyId)
    {
        $companyId = (int) $companyId;
        $this->ensureAuditLogsTable($companyId);

        if (!$this->tableExists('finance_audit_logs')) {
            return array('report_type' => 'audit_logs', 'title' => 'Audit Logs', 'rows' => array());
        }

        try {
            $rows = $this->db->table('finance_audit_logs')
                ->where('company_id', $companyId)
                ->orderBy('event_time', 'DESC')
                ->orderBy('id', 'DESC')
                ->get(50)
                ->getResultArray();
        } catch (\Throwable $e) {
            $rows = array();
        }

        $out = array();
        foreach ($rows as $row) {
            $out[] = $this->normalizeAuditLogRow($row);
        }

        return array(
            'report_type' => 'audit_logs',
            'title' => 'Audit Logs',
            'rows' => $out
        );
    }

    protected function ensureAuditLogsTable($companyId)
    {
        try {
            if (!$this->tableExists('finance_audit_logs')) {
                $this->db->query("CREATE TABLE IF NOT EXISTS `finance_audit_logs` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `company_id` INT NOT NULL DEFAULT 1,
                    `event_time` DATETIME NOT NULL,
                    `user_name` VARCHAR(120) NOT NULL DEFAULT '',
                    `user_role` VARCHAR(80) NOT NULL DEFAULT '',
                    `module_name` VARCHAR(120) NOT NULL DEFAULT '',
                    `action_type` VARCHAR(80) NOT NULL DEFAULT '',
                    `reference_no` VARCHAR(120) NOT NULL DEFAULT '',
                    `description` TEXT NULL,
                    `status` VARCHAR(40) NOT NULL DEFAULT 'normal',
                    `ip_address` VARCHAR(60) NOT NULL DEFAULT '',
                    `created_at` DATETIME NULL,
                    `updated_at` DATETIME NULL,
                    PRIMARY KEY (`id`),
                    KEY `idx_fin_audit_company_time` (`company_id`, `event_time`),
                    KEY `idx_fin_audit_module` (`module_name`),
                    KEY `idx_fin_audit_status` (`status`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                $this->tableCache['finance_audit_logs'] = true;
            }

            $count = 0;
            try {
                $count = (int) $this->db->table('finance_audit_logs')
                    ->where('company_id', (int) $companyId)
                    ->countAllResults();
            } catch (\Throwable $e) {
                $count = 0;
            }

            if ($count <= 0) {
                // Do not seed mock audit rows — keep empty until real events are logged.
                return;
            }
        } catch (\Throwable $e) {
            log_message('error', 'Finance audit logs ensure failed: ' . $e->getMessage());
        }
    }

    protected function normalizeAuditLogRow($row)
    {
        $eventTime = (string) ($row['event_time'] ?? $row['created_at'] ?? '');
        $periodLabel = '';
        if ($eventTime !== '') {
            $periodLabel = date('M Y', strtotime($eventTime));
        }

        return array(
            'id' => (int) ($row['id'] ?? 0),
            'report_type' => 'audit_logs',
            'event_time' => $eventTime,
            'period_label' => $periodLabel,
            'user_name' => (string) ($row['user_name'] ?? ''),
            'user_role' => (string) ($row['user_role'] ?? ''),
            'module_name' => (string) ($row['module_name'] ?? ''),
            'action_type' => (string) ($row['action_type'] ?? ''),
            'reference_no' => (string) ($row['reference_no'] ?? ''),
            'description' => (string) ($row['description'] ?? ''),
            'status' => (string) ($row['status'] ?? 'normal'),
            'ip_address' => (string) ($row['ip_address'] ?? ''),
            'row_label' => (string) ($row['action_type'] ?? ''),
            'note' => (string) ($row['description'] ?? ''),
            'section_name' => (string) ($row['module_name'] ?? ''),
            'amount_current' => 0,
            'amount_previous' => 0,
            'variance_percent' => 0,
            'sort_order' => 0
        );
    }

    public function getCharts($companyId, $autoResolve)
    {
        if ($autoResolve !== false) {
            $companyId = $this->resolveCompanyId((int) $companyId);
            $this->companyIdUsed = $companyId;
        }

        if (!$this->tableExists('finance_report_chart_points')) {
            return array();
        }

        $rows = $this->db->table('finance_report_chart_points')
            ->where('company_id', (int) $companyId)
            ->orderBy('chart_key', 'ASC')
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $grouped = array();
        foreach ($rows as $row) {
            $row = $this->normalizeChartRow($row);
            $key = $row['chart_key'];

            if (!isset($grouped[$key])) {
                $grouped[$key] = array(
                    'chart_key' => $key,
                    'chart_type' => $row['chart_type'],
                    'title' => $this->chartTitle($key),
                    'series_one_label' => $row['series_one_label'],
                    'series_two_label' => $row['series_two_label'],
                    'series_three_label' => $row['series_three_label'],
                    'points' => array()
                );
            }

            $grouped[$key]['points'][] = $row;
        }

        $ordered = array();
        $preferred = array('monthly_performance', 'cash_flow', 'expense_mix');
        foreach ($preferred as $key) {
            if (isset($grouped[$key])) {
                $ordered[] = $grouped[$key];
                unset($grouped[$key]);
            }
        }

        foreach ($grouped as $item) {
            $ordered[] = $item;
        }

        return $ordered;
    }

    public function getDiagnostics()
    {
        return array(
            'db_group_used' => $this->dbGroup,
            'database_used' => $this->getDatabaseName(),
            'company_id_used' => (int) $this->companyIdUsed,
            'tables' => array(
                'finance_report_kpis' => array(
                    'exists' => $this->tableExists('finance_report_kpis'),
                    'count' => $this->countRows('finance_report_kpis')
                ),
                'finance_report_rows' => array(
                    'exists' => $this->tableExists('finance_report_rows'),
                    'count' => $this->countRows('finance_report_rows')
                ),
                'finance_report_chart_points' => array(
                    'exists' => $this->tableExists('finance_report_chart_points'),
                    'count' => $this->countRows('finance_report_chart_points')
                ),
                'finance_audit_logs' => array(
                    'exists' => $this->tableExists('finance_audit_logs'),
                    'count' => $this->countRows('finance_audit_logs')
                )
            ),
            'available_company_ids' => $this->getAvailableCompanyIds()
        );
    }

    protected function resolveDatabaseConnection()
    {
        /*
         * IMPORTANT:
         * Your project uses a custom app/Config/Finance_Database.php file,
         * not only a normal CodeIgniter database group.
         * Earlier code tried Config\Database::connect('finance') / default first,
         * so it could read another DB and return empty rows even when finance_db
         * had data in phpMyAdmin.
         */
        $bestDb = null;
        $bestGroup = '';
        $bestScore = -1;

        $connections = array();

        try {
            if (class_exists('\Config\Finance_Database')) {
                $connections[] = array(
                    'label' => 'Finance_Database::ci()',
                    'db' => \Config\Finance_Database::ci()
                );
            }
        } catch (\Throwable $e) {
            // Continue to other connections safely.
        }

        $candidates = array('finance', 'finance_db', 'default', '');
        foreach ($candidates as $group) {
            try {
                if ($group === '') {
                    $connections[] = array(
                        'label' => 'default/connect()',
                        'db' => \Config\Database::connect()
                    );
                } else {
                    $connections[] = array(
                        'label' => $group,
                        'db' => \Config\Database::connect($group)
                    );
                }
            } catch (\Throwable $e) {
                // Try next connection safely.
            }
        }

        foreach ($connections as $item) {
            $db = $item['db'];
            $label = $item['label'];

            if (!is_object($db)) {
                continue;
            }

            $score = 0;
            if ($this->tableExistsOnConnection($db, 'finance_report_kpis')) {
                $score += 1000;
                $score += $this->countRowsOnConnection($db, 'finance_report_kpis');
            }
            if ($this->tableExistsOnConnection($db, 'finance_report_rows')) {
                $score += 100;
                $score += $this->countRowsOnConnection($db, 'finance_report_rows');
            }
            if ($this->tableExistsOnConnection($db, 'finance_report_chart_points')) {
                $score += 100;
                $score += $this->countRowsOnConnection($db, 'finance_report_chart_points');
            }

            if ($score > $bestScore) {
                $bestDb = $db;
                $bestGroup = $label;
                $bestScore = $score;
            }
        }

        if ($bestDb === null) {
            try {
                if (class_exists('\Config\Finance_Database')) {
                    $bestDb = \Config\Finance_Database::ci();
                    $bestGroup = 'Finance_Database::ci() fallback';
                }
            } catch (\Throwable $e) {
                $bestDb = null;
            }
        }

        if ($bestDb === null) {
            $bestDb = \Config\Database::connect();
            $bestGroup = 'default/connect() fallback';
        }

        $this->dbGroup = $bestGroup;
        return $bestDb;
    }

    protected function resolveCompanyId($companyId)
    {
        $companyId = (int) $companyId;
        // Prefer the active Finance company context. Never silently swap to company #1.
        if ($companyId > 0) {
            return $companyId;
        }

        if ($this->tableExists('finance_companies')) {
            try {
                $row = $this->db->table('finance_companies')
                    ->select('id')
                    ->where('status', 'active')
                    ->orderBy('id', 'ASC')
                    ->get(1)
                    ->getRowArray();
                if (is_array($row) && (int) ($row['id'] ?? 0) > 0) {
                    return (int) $row['id'];
                }
            } catch (\Throwable $e) {
                // fall through
            }
        }

        return 0;
    }

    protected function hasKpisForCompany($companyId)
    {
        if (!$this->tableExists('finance_report_kpis')) {
            return false;
        }

        try {
            return (int) $this->db->table('finance_report_kpis')
                ->where('company_id', (int) $companyId)
                ->countAllResults() > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function normalizeKpi($row)
    {
        $amount = (float) ($row['amount'] ?? 0);
        $previous = (float) ($row['previous_amount'] ?? 0);
        $change = isset($row['change_percent']) ? (float) $row['change_percent'] : 0;

        if ($previous > 0 && (!isset($row['change_percent']) || (float) $row['change_percent'] == 0.0)) {
            $change = (($amount - $previous) / $previous) * 100;
        }

        return array(
            'id' => (int) ($row['id'] ?? 0),
            'company_id' => (int) ($row['company_id'] ?? 0),
            'period_label' => (string) ($row['period_label'] ?? ''),
            'kpi_key' => (string) ($row['kpi_key'] ?? ''),
            'kpi_label' => (string) ($row['kpi_label'] ?? ''),
            'amount' => $amount,
            'previous_amount' => $previous,
            'change_percent' => round($change, 2),
            'trend' => (string) ($row['trend'] ?? 'stable'),
            'currency_code' => (string) ($row['currency_code'] ?? 'INR'),
            'card_icon' => (string) ($row['card_icon'] ?? 'bar-chart-3'),
            'detail_title' => (string) ($row['detail_title'] ?? ''),
            'detail_summary' => (string) ($row['detail_summary'] ?? ''),
            'sort_order' => (int) ($row['sort_order'] ?? 0)
        );
    }

    protected function normalizeReportRow($row)
    {
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'report_type' => (string) ($row['report_type'] ?? ''),
            'kpi_key' => (string) ($row['kpi_key'] ?? ''),
            'section_name' => (string) ($row['section_name'] ?? ''),
            'row_label' => (string) ($row['row_label'] ?? ''),
            'amount_current' => (float) ($row['amount_current'] ?? 0),
            'amount_previous' => (float) ($row['amount_previous'] ?? 0),
            'variance_amount' => (float) ($row['variance_amount'] ?? 0),
            'variance_percent' => (float) ($row['variance_percent'] ?? 0),
            'note' => (string) ($row['note'] ?? ''),
            'status' => (string) ($row['status'] ?? 'normal'),
            'sort_order' => (int) ($row['sort_order'] ?? 0)
        );
    }

    protected function normalizeChartRow($row)
    {
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'chart_key' => (string) ($row['chart_key'] ?? ''),
            'chart_type' => (string) ($row['chart_type'] ?? 'bar'),
            'label' => (string) ($row['label'] ?? ''),
            'value_one' => (float) ($row['value_one'] ?? 0),
            'value_two' => (float) ($row['value_two'] ?? 0),
            'value_three' => (float) ($row['value_three'] ?? 0),
            'series_one_label' => (string) ($row['series_one_label'] ?? 'Value'),
            'series_two_label' => (string) ($row['series_two_label'] ?? ''),
            'series_three_label' => (string) ($row['series_three_label'] ?? ''),
            'sort_order' => (int) ($row['sort_order'] ?? 0)
        );
    }

    protected function reportTypeTitle($type)
    {
        $map = array(
            'income_statement' => 'Income Statement',
            'balance_sheet' => 'Balance Sheet',
            'cash_flow' => 'Cash Flow',
            'audit_logs' => 'Audit Logs'
        );

        return isset($map[$type]) ? $map[$type] : ucwords(str_replace('_', ' ', (string) $type));
    }

    protected function chartTitle($key)
    {
        $map = array(
            'monthly_performance' => 'Revenue, Expenses & Profit',
            'cash_flow' => 'Cash Flow Movement',
            'expense_mix' => 'Expense Breakdown'
        );

        return isset($map[$key]) ? $map[$key] : ucwords(str_replace('_', ' ', (string) $key));
    }

    protected function cleanKey($key)
    {
        $key = strtolower(trim((string) $key));
        $key = preg_replace('/[^a-z0-9_\-]/', '', $key);
        return $key ? $key : 'revenue';
    }

    protected function tableExists($table)
    {
        if (isset($this->tableCache[$table])) {
            return $this->tableCache[$table];
        }

        $exists = $this->tableExistsOnConnection($this->db, $table);
        $this->tableCache[$table] = $exists;
        return $exists;
    }

    protected function tableExistsOnConnection($db, $table)
    {
        try {
            return (bool) $db->tableExists($table);
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function countRows($table)
    {
        return $this->countRowsOnConnection($this->db, $table);
    }

    protected function countRowsOnConnection($db, $table)
    {
        try {
            if (!$this->tableExistsOnConnection($db, $table)) {
                return 0;
            }
            return (int) $db->table($table)->countAllResults();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    protected function getAvailableCompanyIds()
    {
        if (!$this->tableExists('finance_report_kpis')) {
            return array();
        }

        try {
            $rows = $this->db->table('finance_report_kpis')
                ->select('company_id, COUNT(*) AS total')
                ->groupBy('company_id')
                ->orderBy('company_id', 'ASC')
                ->get()
                ->getResultArray();

            $out = array();
            foreach ($rows as $row) {
                $out[] = array(
                    'company_id' => (int) ($row['company_id'] ?? 0),
                    'total' => (int) ($row['total'] ?? 0)
                );
            }
            return $out;
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function getDatabaseName()
    {
        try {
            if (isset($this->db->database)) {
                return (string) $this->db->database;
            }
        } catch (\Throwable $e) {
            // Ignore safely.
        }

        return '';
    }

    protected function mergeGlReportTables($companyId, \App\Services\finance\FinanceGlReportService $glService)
    {
        $glTables = $glService->getReportTables((int) $companyId);
        $snapshotTables = $this->getReportTables((int) $companyId, false);
        $glTypes = array();
        foreach ($glTables as $table) {
            $glTypes[(string) ($table['report_type'] ?? '')] = true;
        }

        $merged = $glTables;
        foreach ($snapshotTables as $table) {
            $type = (string) ($table['report_type'] ?? '');
            if ($type === '' || isset($glTypes[$type])) {
                continue;
            }
            $merged[] = $table;
        }

        return $merged;
    }

    protected function mergeGlCharts($companyId, \App\Services\finance\FinanceGlReportService $glService)
    {
        $glCharts = $glService->getCharts((int) $companyId);
        if (!empty($glCharts)) {
            return $this->normalizeGlCharts($glCharts);
        }

        return $this->getCharts((int) $companyId, false);
    }

    protected function normalizeGlCharts(array $rows)
    {
        $grouped = array();
        foreach ($rows as $row) {
            $key = (string) ($row['chart_key'] ?? 'gl_profit_trend');
            if (!isset($grouped[$key])) {
                $grouped[$key] = array(
                    'chart_key' => $key,
                    'chart_type' => (string) ($row['chart_type'] ?? 'bar'),
                    'title' => $this->chartTitle($key === 'gl_profit_trend' ? 'monthly_performance' : $key),
                    'series_one_label' => (string) ($row['series_one_label'] ?? 'Revenue'),
                    'series_two_label' => (string) ($row['series_two_label'] ?? 'Expenses'),
                    'series_three_label' => (string) ($row['series_three_label'] ?? 'Net Profit'),
                    'points' => array(),
                );
            }
            $grouped[$key]['points'][] = $this->normalizeChartRow($row);
        }

        return array_values($grouped);
    }
}
