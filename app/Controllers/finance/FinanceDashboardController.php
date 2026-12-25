<?php

namespace App\Controllers\finance;

use App\Models\finance\FinanceDashboardModel;

/**
 * Finance Dashboard Controller
 *
 * DB-driven dashboard APIs for FinCore Finance.
 * PHP 7.4.33 compatible.
 */
class FinanceDashboardController extends Finance_BaseController
{
    /**
     * Lightweight JSON health check for route/API debugging.
     * GET /finance/dashboard/ping
     */
    public function ping()
    {
        return $this->jsonResponse(array(
            'success' => true,
            'message' => 'Finance dashboard API route is working.',
            'time' => date('Y-m-d H:i:s'),
        ));
    }

    /**
     * Return full dashboard data.
     * GET /finance/dashboard/data
     */
    public function data()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('dashboard', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        $model = new FinanceDashboardModel();
        $filters = $this->collectFilters();

        try {
            $payload = $model->getDashboardData($filters);
            $payload = $this->filterDashboardPayloadByPermissions($payload);

            return $this->jsonResponse(array(
                'success' => true,
                'message' => 'Dashboard data loaded.',
                'data' => $payload,
                'filters' => $filters,
            ));
        } catch (\Throwable $e) {
            return $this->jsonResponse(array(
                'success' => false,
                'message' => $e->getMessage(),
            ), 500);
        }
    }

    /**
     * Return KPI/detail rows for clicked cards.
     * GET /finance/dashboard/details?metric=total_revenue
     */
    public function details()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('dashboard', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        $model = new FinanceDashboardModel();
        $filters = $this->collectFilters();
        $metricKey = trim((string) $this->request->getGet('metric'));

        if ($metricKey === '') {
            return $this->jsonResponse(array(
                'success' => false,
                'message' => 'Metric key is required.',
            ), 422);
        }

        try {
            if (!$this->canViewDashboardMetric($metricKey)) {
                return $this->jsonResponse(array(
                    'success' => false,
                    'message' => 'You do not have permission to view this dashboard metric.',
                ), 403);
            }

            $payload = $model->getDetailRows($metricKey, $filters);

            return $this->jsonResponse(array(
                'success' => true,
                'message' => 'Detail rows loaded.',
                'data' => $payload,
                'filters' => $filters,
            ));
        } catch (\Throwable $e) {
            return $this->jsonResponse(array(
                'success' => false,
                'message' => $e->getMessage(),
            ), 500);
        }
    }

    /**
     * Collect and normalize request filters.
     */
    private function collectFilters()
    {
        $companyId = (int) $this->request->getGet('company_id');

        if ($companyId <= 0 && method_exists($this, 'getFinanceCompanyId')) {
            $companyId = (int) $this->getFinanceCompanyId();
        }

        if ($companyId <= 0) {
            $companyId = 1;
        }

        $branchId = (int) $this->request->getGet('branch_id');
        if ($branchId < 0) {
            $branchId = 0;
        }

        /*
         * FY is accepted from the shell topbar for future fiscal filters.
         * The dashboard seed currently stores record_date values, so fiscal_year is
         * returned in filters/summary but period/custom dates remain the active filter.
         */
        $fiscalYear = trim((string) $this->request->getGet('fiscal_year'));
        if ($fiscalYear === '') {
            $fiscalYear = 'FY-2024-25';
        }

        $period = trim((string) $this->request->getGet('period'));
        $customFrom = trim((string) $this->request->getGet('custom_from'));
        $customTo = trim((string) $this->request->getGet('custom_to'));

        if ($period === '') {
            $period = 'all';
        }

        if (!in_array($period, array('all', 'today', 'week', 'month', 'year', 'custom'), true)) {
            $period = 'all';
        }

        return array(
            'company_id' => $companyId,
            'branch_id' => $branchId,
            'period' => $period,
            'custom_from' => $customFrom,
            'custom_to' => $customTo,
            'fiscal_year' => $fiscalYear,
        );
    }

    /**
     * Always return valid JSON with correct headers.
     */
    private function jsonResponse($payload, $statusCode = 200)
    {
        $this->response->setStatusCode((int) $statusCode);
        $this->response->setHeader('Content-Type', 'application/json; charset=UTF-8');
        $this->response->setBody(json_encode($payload));

        return $this->response;
    }

    private function filterDashboardPayloadByPermissions(array $payload): array
    {
        $kpis = is_array($payload['kpis'] ?? null) ? $payload['kpis'] : array();
        $payload['kpis'] = array_values(array_filter($kpis, function ($kpi) {
            $route = trim((string) ($kpi['route'] ?? 'dashboard'));
            return $this->canAccessFinanceModule($route !== '' ? $route : 'dashboard', 'view');
        }));

        $modules = is_array($payload['modules'] ?? null) ? $payload['modules'] : array();
        $payload['modules'] = array_values(array_filter($modules, function ($module) {
            $route = trim((string) ($module['route'] ?? 'dashboard'));
            return $this->canAccessFinanceModule($route !== '' ? $route : 'dashboard', 'view');
        }));

        $aging = is_array($payload['aging'] ?? null) ? $payload['aging'] : array();
        if (isset($aging['receivables']) && !$this->canAccessFinanceModule('accounts-receivable', 'view')) {
            $aging['receivables'] = array();
        }
        if (isset($aging['payables']) && !$this->canAccessFinanceModule('accounts-payable', 'view')) {
            $aging['payables'] = array();
        }
        $payload['aging'] = $aging;

        return $payload;
    }

    private function canViewDashboardMetric(string $metricKey): bool
    {
        $metricModuleMap = array(
            'total_revenue' => 'general-ledger',
            'total_expenses' => 'expenses',
            'net_profit' => 'financial-reports',
            'cash_bank' => 'banking-cash',
            'receivables' => 'accounts-receivable',
            'payables' => 'accounts-payable',
            'budget_used' => 'budget-controls',
        );
        $module = $metricModuleMap[$metricKey] ?? 'dashboard';
        return $this->canAccessFinanceModule($module, 'view');
    }

}
