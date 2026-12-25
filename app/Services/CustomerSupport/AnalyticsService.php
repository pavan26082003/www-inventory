<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\AnalyticsTicketModel;
use App\Models\CustomerSupport\CustomerCompanyModel;
use App\Models\CustomerSupport\SlaMetricsModel;

/**
 * Build 16 analytics orchestrator.
 *
 * Reads operational tables through scoped reporting services. Does not
 * duplicate ticket/SLA/CSAT/KB rows.
 *
 * PHP 7.4.33 compatible.
 */
class AnalyticsService
{
    /** @var AnalyticsFilterService */
    protected $filterService;

    /** @var AnalyticsTicketModel */
    protected $ticketModel;

    /** @var SlaReportService */
    protected $slaReportService;

    /** @var CsatReportService */
    protected $csatReportService;

    /** @var KnowledgeAnalyticsService */
    protected $knowledgeService;

    /** @var AutomationService */
    protected $automationService;

    public function __construct()
    {
        $this->filterService = new AnalyticsFilterService();
        $this->ticketModel = new AnalyticsTicketModel();
        $this->slaReportService = new SlaReportService();
        $this->csatReportService = new CsatReportService();
        $this->knowledgeService = new KnowledgeAnalyticsService();
        $this->automationService = new AutomationService();
    }

    public function isReady()
    {
        return $this->ticketModel->isReady();
    }

    public function modules()
    {
        return array(
            'sla' => $this->slaReportService->isReady(),
            'csat' => $this->csatReportService->isReady(),
            'kb' => $this->knowledgeService->isReady(),
            'automation' => $this->automationService->isReady()
        );
    }

    public function normalize(array $input)
    {
        return $this->filterService->normalize($input);
    }

    public function filterService()
    {
        return $this->filterService;
    }

    public function getOverview(array $filters)
    {
        $summary = $this->ticketModel->getTicketSummary($filters);
        $trend = $this->ticketModel->getCreatedResolvedTrend($filters);
        $status = $this->ticketModel->getDistribution('status', $filters);
        $priority = $this->ticketModel->getDistribution('priority', $filters);
        $source = $this->ticketModel->getDistribution('source', $filters);
        $products = $this->ticketModel->getProductStats($filters);
        $companies = $this->ticketModel->getCustomerCompanyStats($filters);
        $agents = $this->ticketModel->getAgentPerformance($filters);

        $sla = array();
        $modules = $this->modules();
        if ($modules['sla']) {
            $slaFilters = $this->slaFilters($filters);
            $slaReports = $this->slaReportService->getReports($slaFilters, 1);
            $sla = array(
                'compliance' => isset($slaReports['compliance']) ? $slaReports['compliance'] : array(),
                'firstResponse' => isset($slaReports['firstResponse']) ? $slaReports['firstResponse'] : array(),
                'resolution' => isset($slaReports['resolution']) ? $slaReports['resolution'] : array(),
                'stateDistribution' => isset($slaReports['stateDistribution']) ? $slaReports['stateDistribution'] : array()
            );
            if (!empty($sla['firstResponse']['average_minutes'])) {
                $summary['average_first_response_minutes'] = (float) $sla['firstResponse']['average_minutes'];
            }
            if (!empty($sla['resolution']['average_minutes'])) {
                $summary['average_resolution_minutes'] = (float) $sla['resolution']['average_minutes'];
            }
        }

        $csat = array();
        if ($modules['csat']) {
            $csat = $this->csatReportService->getOverview($this->csatFilters($filters));
        }

        $workload = 0;
        foreach ($agents as $row) {
            $workload += isset($row['open_workload']) ? (int) $row['open_workload'] : 0;
        }

        return array(
            'ready' => $this->isReady(),
            'summary' => $summary,
            'trend' => $trend,
            'status' => $status,
            'priority' => $priority,
            'source' => $source,
            'products' => array_slice($products, 0, 8),
            'companies' => array_slice($companies, 0, 8),
            'agents' => array_slice($agents, 0, 8),
            'agent_workload' => $workload,
            'sla' => $sla,
            'csat' => $csat,
            'modules' => $modules,
            'definitions' => $this->metricDefinitions()
        );
    }

    public function filterOptions(array $filters)
    {
        $brandId = 0;
        try {
            $brandId = (int) BrandContext::current()->getBrandId();
        } catch (\Throwable $e) {
            $brandId = 0;
        }

        $products = array();
        $teams = array();
        $companies = array();
        $policies = array();

        try {
            $products = (new ProductService())->getActiveProducts($brandId);
        } catch (\Throwable $e) {
            $products = array();
        }

        try {
            $teams = (new TeamService())->getManagedTeams();
        } catch (\Throwable $e) {
            $teams = array();
        }

        try {
            $companies = (new CustomerCompanyModel())->getTenantCompanies(300, 0);
        } catch (\Throwable $e) {
            $companies = array();
        }

        try {
            if ($this->slaReportService->isReady()) {
                $policies = (new SlaPolicyService())->listPolicies(true);
            }
        } catch (\Throwable $e) {
            $policies = array();
        }

        return array(
            'presets' => AnalyticsFilterService::presets(),
            'priorities' => AnalyticsFilterService::PRIORITIES,
            'statuses' => AnalyticsFilterService::STATUSES,
            'sources' => $this->ticketModel->listSources($filters),
            'source_modules' => $this->ticketModel->listSourceModules($filters),
            'agents' => $this->ticketModel->listAssignedAgents($filters),
            'products' => is_array($products) ? $products : array(),
            'teams' => is_array($teams) ? $teams : array(),
            'companies' => is_array($companies) ? $companies : array(),
            'sla_policies' => is_array($policies) ? $policies : array(),
            'sla_states' => SlaMetricsModel::states()
        );
    }

    public function slaFilters(array $filters)
    {
        $filters = $this->enforceActorBranchFilter($filters);
        $out = array();
        foreach (array(
            'date_from',
            'date_to',
            'product_id',
            'team_id',
            'customer_company_id',
            'sla_policy_id',
            'priority',
            'sla_state',
            'branch_id',
            'branch_ids'
        ) as $key) {
            if (!empty($filters[$key])) {
                $out[$key] = $filters[$key];
            }
        }

        return $out;
    }

    public function csatFilters(array $filters)
    {
        $filters = $this->enforceActorBranchFilter($filters);
        $out = array();
        foreach (array(
            'date_from',
            'date_to',
            'product_id',
            'team_id',
            'customer_company_id',
            'customer_id',
            'rating',
            'classification',
            'branch_id',
            'branch_ids'
        ) as $key) {
            if (!empty($filters[$key])) {
                $out[$key] = $filters[$key];
            }
        }

        if (!empty($filters['assigned_person_id'])) {
            $out['assigned_agent_id'] = (int) $filters['assigned_person_id'];
        }

        $grain = isset($filters['group_grain']) ? $filters['group_grain'] : 'day';
        if ($grain === 'month') {
            $out['period'] = 'monthly';
        } elseif ($grain === 'week') {
            $out['period'] = 'weekly';
        } else {
            $out['period'] = 'daily';
        }

        return $out;
    }

    public function knowledgeDays(array $filters)
    {
        $from = isset($filters['date_from']) ? strtotime($filters['date_from'] . ' 00:00:00') : false;
        $to = isset($filters['date_to']) ? strtotime($filters['date_to'] . ' 23:59:59') : false;
        if (!$from || !$to) {
            return 30;
        }

        $days = (int) floor(($to - $from) / 86400) + 1;
        return max(1, min(365, $days));
    }

    public static function formatMinutes($minutes)
    {
        if ($minutes === null || $minutes === '') {
            return '—';
        }

        $minutes = (float) $minutes;
        if ($minutes <= 0) {
            return '0m';
        }

        if ($minutes < 60) {
            return round($minutes) . 'm';
        }

        $hours = floor($minutes / 60);
        $remain = round($minutes - ($hours * 60));
        if ($hours < 48) {
            return $remain > 0 ? ($hours . 'h ' . $remain . 'm') : ($hours . 'h');
        }

        $days = floor($hours / 24);
        $hourRemain = $hours % 24;
        return $hourRemain > 0 ? ($days . 'd ' . $hourRemain . 'h') : ($days . 'd');
    }

    public static function formatHours($hours)
    {
        if ($hours === null || $hours === '') {
            return '—';
        }

        return self::formatMinutes(((float) $hours) * 60);
    }

    /**
     * Restrict analytics branch filters to the authenticated actor's authority.
     *
     * @param array $filters
     * @return array
     */
    protected function enforceActorBranchFilter(array $filters)
    {
        try {
            $branchAdmin = new BranchAdministrationService();
            $scope = $branchAdmin->actorScope();
        } catch (\Throwable $e) {
            return $filters;
        }

        $requested = isset($filters['branch_id']) ? (int) $filters['branch_id'] : 0;
        if ($requested > 0) {
            $branchAdmin->requireManageBranch($requested);
            $filters['branch_id'] = $requested;
            unset($filters['branch_ids']);
            return $filters;
        }

        if (!empty($scope['company_wide'])) {
            return $filters;
        }

        $authorized = isset($scope['branch_ids']) && is_array($scope['branch_ids'])
            ? array_map('intval', $scope['branch_ids'])
            : array();
        $filters['branch_ids'] = empty($authorized) ? array(-1) : $authorized;
        unset($filters['branch_id']);
        return $filters;
    }

    public function metricDefinitions()
    {
        return array(
            'created' => 'Tickets whose created_at falls inside the selected date range, after RBAC scope.',
            'resolved' => 'Tickets whose resolved_at falls inside the selected date range.',
            'closed' => 'Tickets whose closed_at falls inside the selected date range.',
            'open' => 'Current snapshot: New, Open, or In Progress. Not limited to the date range.',
            'pending' => 'Current snapshot: Pending Customer.',
            'unassigned' => 'Current unresolved tickets with no assigned agent.',
            'backlog' => 'Current unresolved tickets (not Resolved or Closed). Calendar age, not business hours.',
            'backlog_age' => 'Elapsed calendar time since created_at for unresolved tickets. SLA reports use stored working minutes.',
            'first_response' => 'Average first-response working minutes from Build 13 SLA metrics when available.',
            'resolution' => 'Average resolution working minutes from Build 13 SLA metrics when available.',
            'sla_compliance' => 'Share of evaluated SLA tickets that completed without a stored breach.',
            'csat' => 'Satisfied submitted ratings / submitted ratings. Unrated surveys are excluded, not counted negative.',
            'reopen' => 'Status history transitions from Resolved or Closed to Open in the date range.',
            'agent_history' => 'Agent workload uses current assigned_person_id. CSAT uses the survey snapshot agent. Historical handling is not reconstructed from assignment logs except reassignment counts.',
            'kb_deflection' => 'Help Center views, searches and article-assisted tickets are shown only from recorded events. No deflected-ticket claim is made.'
        );
    }
}
