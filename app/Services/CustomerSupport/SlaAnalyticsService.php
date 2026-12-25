<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\AnalyticsTicketModel;
use App\Models\CustomerSupport\SlaMetricsModel;

/**
 * SLA analytics wrapping Build 13 stored metrics. No new SLA calculation.
 *
 * PHP 7.4.33 compatible.
 */
class SlaAnalyticsService
{
    /** @var SlaReportService */
    protected $reportService;

    /** @var SlaMetricsModel */
    protected $metricsModel;

    /** @var AnalyticsTicketModel */
    protected $ticketModel;

    /** @var AnalyticsService */
    protected $analyticsService;

    /** @var AuthorizationService */
    protected $authorizationService;

    public function __construct()
    {
        $this->reportService = new SlaReportService();
        $this->metricsModel = new SlaMetricsModel();
        $this->ticketModel = new AnalyticsTicketModel();
        $this->analyticsService = new AnalyticsService();
        $this->authorizationService = new AuthorizationService();
    }

    public function isReady()
    {
        return $this->reportService->isReady();
    }

    public function getReports(array $filters)
    {
        if (!$this->isReady()) {
            return array(
                'ready' => false,
                'firstResponse' => array(),
                'nextResponse' => array(),
                'resolution' => array(),
                'compliance' => array(),
                'stateDistribution' => array(),
                'by_policy' => array(),
                'by_priority' => array(),
                'by_product' => array(),
                'by_team' => array(),
                'by_agent' => array(),
                'by_company' => array()
            );
        }

        $slaFilters = $this->analyticsService->slaFilters($filters);
        $page = isset($filters['page']) ? (int) $filters['page'] : 1;
        $base = $this->reportService->getReports($slaFilters, $page);
        $scope = isset($filters['scope']) ? $filters['scope'] : $this->authorizationService->getTicketScopeContext();

        $base['ready'] = true;
        $base['nextResponse'] = $this->metricsModel->getNextResponsePerformance($slaFilters, $scope);
        $base['by_policy'] = $this->decorateSla($this->ticketModel->getSlaBreakdown('policy', $filters));
        $base['by_priority'] = $this->decorateSla($this->ticketModel->getSlaBreakdown('priority', $filters));
        $base['by_product'] = $this->decorateSla($this->ticketModel->getSlaBreakdown('product', $filters));
        $base['by_team'] = $this->decorateSla($this->ticketModel->getSlaBreakdown('team', $filters));
        $base['by_agent'] = $this->decorateSla($this->ticketModel->getSlaBreakdown('agent', $filters));
        $base['by_company'] = $this->decorateSla($this->ticketModel->getSlaBreakdown('company', $filters));
        $base['time_note'] = 'Average times are stored Build 13 working minutes. They are not recalculated in Analytics.';

        return $base;
    }

    protected function decorateSla(array $rows)
    {
        $out = array();
        foreach ($rows as $row) {
            $evaluated = isset($row['evaluated']) ? (int) $row['evaluated'] : 0;
            $met = isset($row['met']) ? (int) $row['met'] : 0;
            $breached = isset($row['breached']) ? (int) $row['breached'] : 0;
            $out[] = array(
                'group_id' => isset($row['group_id']) ? $row['group_id'] : null,
                'group_label' => isset($row['group_label']) ? (string) $row['group_label'] : '',
                'evaluated' => $evaluated,
                'met' => $met,
                'breached' => $breached,
                'compliance' => $evaluated > 0 ? round(($met / $evaluated) * 100, 1) : 0,
                'avg_first_response' => isset($row['avg_first_response']) && $row['avg_first_response'] !== null
                    ? round((float) $row['avg_first_response'], 1)
                    : 0,
                'avg_next_response' => isset($row['avg_next_response']) && $row['avg_next_response'] !== null
                    ? round((float) $row['avg_next_response'], 1)
                    : 0,
                'avg_resolution' => isset($row['avg_resolution']) && $row['avg_resolution'] !== null
                    ? round((float) $row['avg_resolution'], 1)
                    : 0
            );
        }

        return $out;
    }
}
