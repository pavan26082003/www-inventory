<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\SlaMetricsModel;

/**
 * Build 13 SLA reporting.
 *
 * Aggregation happens in SQL inside SlaMetricsModel. This service normalises
 * filters and supplies the EXISTING RBAC ticket data scope, so a report can
 * never reveal a ticket the current user is not allowed to see.
 *
 * PHP 7.4.33 compatible.
 */
class SlaReportService
{
    const BREACH_PAGE_SIZE = 25;

    /** @var SlaMetricsModel */
    protected $metricsModel;

    /** @var AuthorizationService */
    protected $authorizationService;

    public function __construct()
    {
        $this->metricsModel = new SlaMetricsModel();
        $this->authorizationService = new AuthorizationService();
    }

    public function isReady()
    {
        return $this->metricsModel->isReady();
    }

    /**
     * Accepted filter keys, all optional.
     */
    public function normalizeFilters(array $input)
    {
        $filters = array();

        foreach (array('date_from', 'date_to') as $key) {
            if (empty($input[$key])) {
                continue;
            }

            $parsed = date_create((string) $input[$key]);

            if ($parsed) {
                $filters[$key] = $parsed->format('Y-m-d');
            }
        }

        foreach (array(
            'product_id',
            'team_id',
            'customer_company_id',
            'sla_policy_id'
        ) as $key) {
            if (!empty($input[$key]) && (int) $input[$key] > 0) {
                $filters[$key] = (int) $input[$key];
            }
        }

        if (!empty($input['priority'])) {
            $priority = trim((string) $input['priority']);

            if (in_array($priority, array('Critical', 'High', 'Medium', 'Low'), true)) {
                $filters['priority'] = $priority;
            }
        }

        if (!empty($input['sla_state'])) {
            $state = strtoupper(trim((string) $input['sla_state']));

            if (in_array($state, SlaMetricsModel::states(), true)) {
                $filters['sla_state'] = $state;
            }
        }

        return $filters;
    }

    /**
     * Every Build 13 report in one call, already scope-restricted.
     */
    public function getReports(array $filters, $page = 1)
    {
        if (!$this->isReady()) {
            return array(
                'ready' => false,
                'filters' => $filters,
                'compliance' => array(),
                'firstResponse' => array(),
                'resolution' => array(),
                'breached' => array('rows' => array(), 'total' => 0),
                'stateDistribution' => array(),
                'page' => 1,
                'pageSize' => self::BREACH_PAGE_SIZE
            );
        }

        $scope = $this->scopeContext();
        $page = max(1, (int) $page);
        $offset = ($page - 1) * self::BREACH_PAGE_SIZE;

        return array(
            'ready' => true,
            'filters' => $filters,
            'compliance' => $this->metricsModel->getComplianceSummary($filters, $scope),
            'firstResponse' => $this->metricsModel->getFirstResponsePerformance($filters, $scope),
            'resolution' => $this->metricsModel->getResolutionPerformance($filters, $scope),
            'breached' => $this->metricsModel->getBreachedTickets(
                $filters,
                $scope,
                self::BREACH_PAGE_SIZE,
                $offset
            ),
            'stateDistribution' => $this->metricsModel->getStateDistribution($filters, $scope),
            'page' => $page,
            'pageSize' => self::BREACH_PAGE_SIZE
        );
    }

    /**
     * Lightweight numbers for the SLA Management overview tab.
     */
    public function getOverview()
    {
        if (!$this->isReady()) {
            return array(
                'ready' => false,
                'compliance' => array(),
                'stateDistribution' => array()
            );
        }

        $scope = $this->scopeContext();

        return array(
            'ready' => true,
            'compliance' => $this->metricsModel->getComplianceSummary(array(), $scope),
            'stateDistribution' => $this->metricsModel->getStateDistribution(array(), $scope)
        );
    }

    /**
     * Reuse the existing authorization data scope. Unrestricted users get null,
     * which the ticket model treats as "no additional restriction".
     */
    protected function scopeContext()
    {
        try {
            $scope = $this->authorizationService->getTicketScopeContext();
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support SLA report scope error: ' . $e->getMessage()
            );

            /* Fail closed: an unresolvable scope must not widen visibility. */
            return array('scope_types' => array(), 'team_ids' => array());
        }

        return is_array($scope) ? $scope : array('scope_types' => array(), 'team_ids' => array());
    }
}
