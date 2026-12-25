<?php

namespace Api\V1\customerSupport\Dashboard;

use Api\V1\customerSupport\Base\CustomerSupportApiController;
use App\Services\CustomerSupport\DashboardService;

/**
 * Structured dashboard metrics. Does not render the dashboard page.
 * PHP 7.4.33 compatible.
 */
class DashboardDataApiController extends CustomerSupportApiController
{
    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function index()
    {
        if (!$this->canCustomerSupport('dashboard.view')) {
            return $this->jsonFail('You do not have permission to view the dashboard.', 403);
        }

        try {
            $request = $this->request;
            $dashboard = (new DashboardService())->getDashboardData(array(
                'team' => $request->getGet('team'),
                'source' => $request->getGet('source'),
                'status' => $request->getGet('status'),
                'agent' => $request->getGet('agent'),
                'range' => $request->getGet('range'),
                'from' => $request->getGet('from'),
                'to' => $request->getGet('to')
            ));

            return $this->jsonData(array(
                'summary' => isset($dashboard['summary']) ? $dashboard['summary'] : array(),
                'comparisons' => isset($dashboard['comparisons']) ? $dashboard['comparisons'] : array(),
                'team_workload' => isset($dashboard['team_workload']) ? $dashboard['team_workload'] : array(),
                'recent_tickets' => isset($dashboard['recent_tickets']) ? $dashboard['recent_tickets'] : array(),
                'unassigned_tickets' => isset($dashboard['unassigned_tickets']) ? $dashboard['unassigned_tickets'] : array(),
                'sla_alerts' => isset($dashboard['sla_alerts']) ? $dashboard['sla_alerts'] : array(),
                'operational_snapshot' => isset($dashboard['operational_snapshot']) ? $dashboard['operational_snapshot'] : array(),
                'filters' => isset($dashboard['filters']) ? $dashboard['filters'] : array(),
                'filter_options' => isset($dashboard['filter_options']) ? $dashboard['filter_options'] : array(),
                'sources' => isset($dashboard['sources']) ? $dashboard['sources'] : array(),
                'support_performance' => isset($dashboard['support_performance']) ? $dashboard['support_performance'] : array()
            ));
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support dashboard data API failed: ' . $e->getMessage());

            return $this->jsonFail('Unable to load dashboard data.', 500);
        }
    }
}
