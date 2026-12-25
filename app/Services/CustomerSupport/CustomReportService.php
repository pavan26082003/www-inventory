<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\AnalyticsReportModel;
use App\Models\CustomerSupport\AnalyticsTicketModel;

/**
 * Constrained custom reports. Users never submit SQL.
 *
 * PHP 7.4.33 compatible.
 */
class CustomReportService
{
    const EXPORT_LIMIT = 5000;

    const VISIBILITY = array('PRIVATE', 'TEAM', 'SHARED');

    /** @var AnalyticsReportModel */
    protected $reportModel;

    /** @var AnalyticsTicketModel */
    protected $ticketModel;

    /** @var AnalyticsService */
    protected $analyticsService;

    public function __construct()
    {
        $this->reportModel = new AnalyticsReportModel();
        $this->ticketModel = new AnalyticsTicketModel();
        $this->analyticsService = new AnalyticsService();
    }

    public function isReady()
    {
        return $this->reportModel->isReady();
    }

    public function datasets()
    {
        $modules = $this->analyticsService->modules();
        $list = array(
            'tickets' => array(
                'label' => 'Tickets',
                'dimensions' => array(
                    'status' => 'Status',
                    'priority' => 'Priority',
                    'source' => 'Source',
                    'source_module' => 'Source module',
                    'product' => 'Product',
                    'category' => 'Category',
                    'customer_company' => 'Customer company',
                    'team' => 'Team',
                    'agent' => 'Agent',
                    'created_date' => 'Created date'
                ),
                'metrics' => array(
                    'ticket_count' => 'Ticket count',
                    'resolved_count' => 'Resolved count',
                    'open_count' => 'Open count',
                    'average_resolution' => 'Average resolution (calendar minutes)'
                )
            ),
            'agents' => array(
                'label' => 'Agents',
                'dimensions' => array('agent' => 'Agent'),
                'metrics' => array(
                    'assigned_tickets' => 'Assigned tickets',
                    'resolved_tickets' => 'Resolved tickets',
                    'open_workload' => 'Current open workload'
                )
            ),
            'teams' => array(
                'label' => 'Teams',
                'dimensions' => array('team' => 'Team'),
                'metrics' => array(
                    'incoming' => 'Incoming tickets',
                    'resolved' => 'Resolved tickets',
                    'backlog' => 'Current backlog'
                )
            ),
            'products' => array(
                'label' => 'Products',
                'dimensions' => array('product' => 'Product'),
                'metrics' => array(
                    'ticket_count' => 'Ticket count',
                    'open_count' => 'Open count',
                    'resolved_count' => 'Resolved count'
                )
            ),
            'customers' => array(
                'label' => 'Customers',
                'dimensions' => array('customer_company' => 'Customer company'),
                'metrics' => array(
                    'ticket_count' => 'Ticket count',
                    'open_count' => 'Open count',
                    'resolved_count' => 'Resolved count'
                )
            )
        );

        if (!empty($modules['sla'])) {
            $list['sla'] = array(
                'label' => 'SLA',
                'dimensions' => array(
                    'policy' => 'Policy',
                    'priority' => 'Priority',
                    'product' => 'Product',
                    'team' => 'Team',
                    'agent' => 'Agent',
                    'company' => 'Customer company'
                ),
                'metrics' => array(
                    'evaluated' => 'Evaluated',
                    'met' => 'Met',
                    'breached' => 'Breached',
                    'compliance' => 'Compliance %'
                )
            );
        }

        if (!empty($modules['csat'])) {
            $list['csat'] = array(
                'label' => 'CSAT',
                'dimensions' => array(
                    'agent' => 'Agent',
                    'team' => 'Team',
                    'product' => 'Product',
                    'company' => 'Customer company'
                ),
                'metrics' => array(
                    'response_count' => 'Rated responses',
                    'average_rating' => 'Average rating',
                    'csat_percent' => 'CSAT %'
                )
            );
        }

        return $list;
    }

    public function listReports($actorId, $canAdmin)
    {
        return $this->reportModel->listReports($actorId, $canAdmin);
    }

    public function getReport($id)
    {
        return $this->reportModel->getReport($id);
    }

    public function canAccess(array $report, $actorId, $canAdmin)
    {
        if ($canAdmin) {
            return true;
        }

        $visibility = strtoupper((string) $report['visibility']);
        if ($visibility === 'SHARED' || $visibility === 'TEAM') {
            return true;
        }

        return (string) $report['owner_user_id'] === (string) $actorId;
    }

    public function save(array $post, $actorId)
    {
        $datasets = $this->datasets();
        $name = trim((string) (isset($post['name']) ? $post['name'] : ''));
        $dataset = isset($post['dataset']) ? strtolower(trim((string) $post['dataset'])) : '';
        $visibility = strtoupper(trim((string) (isset($post['visibility']) ? $post['visibility'] : 'PRIVATE')));

        if ($name === '' || strlen($name) > 190) {
            throw new \InvalidArgumentException('Report name is required.');
        }
        if (!isset($datasets[$dataset])) {
            throw new \InvalidArgumentException('Dataset is not allowed.');
        }
        if (!in_array($visibility, self::VISIBILITY, true)) {
            $visibility = 'PRIVATE';
        }

        $groupBy = isset($post['group_by']) ? (string) $post['group_by'] : '';
        if (!isset($datasets[$dataset]['dimensions'][$groupBy])) {
            $keys = array_keys($datasets[$dataset]['dimensions']);
            $groupBy = $keys[0];
        }

        $allowedMetrics = $datasets[$dataset]['metrics'];
        $metrics = isset($post['metrics']) && is_array($post['metrics']) ? $post['metrics'] : array();
        $cleanMetrics = array();
        foreach ($metrics as $metric) {
            $metric = (string) $metric;
            if (isset($allowedMetrics[$metric])) {
                $cleanMetrics[] = $metric;
            }
        }
        if (empty($cleanMetrics)) {
            $cleanMetrics[] = array_keys($allowedMetrics)[0];
        }

        $definition = array(
            'group_by' => $groupBy,
            'metrics' => $cleanMetrics,
            'sort' => $cleanMetrics[0],
            'filters' => $this->sanitizeStoredFilters($post)
        );

        return $this->reportModel->saveReport(array(
            'id' => isset($post['id']) ? (int) $post['id'] : 0,
            'name' => $name,
            'dataset' => $dataset,
            'definition_json' => json_encode($definition),
            'visibility' => $visibility,
            'owner_user_id' => $actorId,
            'actor_id' => $actorId
        ));
    }

    public function overlayDefinitionFilters(array $input, array $definition)
    {
        $stored = isset($definition['filters']) && is_array($definition['filters'])
            ? $definition['filters']
            : array();

        foreach ($this->allowedFilterKeys() as $key) {
            $hasInput = isset($input[$key]) && $input[$key] !== '' && $input[$key] !== null;
            if ($hasInput) {
                continue;
            }
            if (isset($stored[$key]) && $stored[$key] !== '' && $stored[$key] !== null) {
                $input[$key] = $stored[$key];
            }
        }

        return $input;
    }

    public function sanitizeStoredFilters(array $input)
    {
        $normalized = (new AnalyticsFilterService())->normalize($input);
        unset($normalized['scope'], $normalized['date_from_sql'], $normalized['date_to_sql'], $normalized['group_grain']);

        $out = array();
        foreach ($this->allowedFilterKeys() as $key) {
            if (isset($normalized[$key]) && $normalized[$key] !== '' && $normalized[$key] !== null) {
                $out[$key] = $normalized[$key];
            }
        }

        return $out;
    }

    protected function allowedFilterKeys()
    {
        return array(
            'preset',
            'date_from',
            'date_to',
            'product_id',
            'team_id',
            'assigned_person_id',
            'customer_id',
            'customer_company_id',
            'priority',
            'status',
            'source',
            'source_module',
            'category',
            'subcategory',
            'sla_policy_id',
            'sla_state',
            'rating',
            'classification'
        );
    }

    public function delete($id, $actorId)
    {
        return $this->reportModel->softDeleteReport($id, $actorId);
    }

    public function run($dataset, array $filters, $groupBy, array $metrics, $actorId = null, $reportId = null)
    {
        $datasets = $this->datasets();
        if (!isset($datasets[$dataset])) {
            throw new \InvalidArgumentException('Dataset is not allowed.');
        }

        $allowedDimensions = $datasets[$dataset]['dimensions'];
        $allowedMetrics = $datasets[$dataset]['metrics'];
        if (!isset($allowedDimensions[$groupBy])) {
            $keys = array_keys($allowedDimensions);
            $groupBy = $keys[0];
        }

        $cleanMetrics = array();
        foreach ($metrics as $metric) {
            if (isset($allowedMetrics[(string) $metric])) {
                $cleanMetrics[] = (string) $metric;
            }
        }
        if (empty($cleanMetrics)) {
            $cleanMetrics[] = array_keys($allowedMetrics)[0];
        }

        $rows = $this->execute($dataset, $filters, $groupBy, $cleanMetrics);
        if (count($rows) > self::EXPORT_LIMIT) {
            throw new \RuntimeException(
                'This report has more than ' . self::EXPORT_LIMIT . ' grouped rows. Narrow the filters and try again.'
            );
        }

        $this->reportModel->recordRun($reportId, $dataset, 'VIEW', $actorId, count($rows));

        return array(
            'dataset' => $dataset,
            'group_by' => $groupBy,
            'metrics' => $cleanMetrics,
            'columns' => $this->columns($dataset, $groupBy, $cleanMetrics),
            'rows' => $rows
        );
    }

    public function recordExport($reportId, $dataset, $actorId, $rowCount)
    {
        $this->reportModel->recordRun($reportId, $dataset, 'EXPORT', $actorId, $rowCount);
    }

    protected function execute($dataset, array $filters, $groupBy, array $metrics)
    {
        if ($dataset === 'tickets') {
            return $this->ticketModel->groupedCustom($filters, $groupBy, $metrics);
        }

        if ($dataset === 'sla') {
            $rows = $this->ticketModel->getSlaBreakdown($groupBy === 'customer_company' ? 'company' : $groupBy, $filters);
            return $this->projectSla($rows, $metrics);
        }

        if ($dataset === 'csat') {
            $map = array(
                'agent' => 'agent',
                'team' => 'team',
                'product' => 'product',
                'company' => 'company',
                'customer_company' => 'company'
            );
            $dimension = isset($map[$groupBy]) ? $map[$groupBy] : 'team';
            $reports = (new CsatReportService())->getReports($this->analyticsService->csatFilters($filters));
            $key = 'by_' . $dimension;
            $rows = isset($reports[$key]) ? $reports[$key] : array();
            return $this->projectCsat($rows, $metrics);
        }

        if ($dataset === 'agents') {
            return $this->projectGeneric($this->ticketModel->getAgentPerformance($filters), $metrics, 'group_label');
        }
        if ($dataset === 'teams') {
            return $this->projectGeneric($this->ticketModel->getTeamPerformance($filters), $metrics, 'group_label');
        }
        if ($dataset === 'products') {
            return $this->projectGeneric($this->ticketModel->getProductStats($filters), $metrics, 'group_label');
        }
        if ($dataset === 'customers') {
            return $this->projectGeneric($this->ticketModel->getCustomerCompanyStats($filters), $metrics, 'group_label');
        }

        return array();
    }

    protected function columns($dataset, $groupBy, array $metrics)
    {
        $datasets = $this->datasets();
        $columns = array(
            array('key' => 'group_label', 'label' => $datasets[$dataset]['dimensions'][$groupBy])
        );
        foreach ($metrics as $metric) {
            $columns[] = array(
                'key' => $metric,
                'label' => $datasets[$dataset]['metrics'][$metric]
            );
        }
        return $columns;
    }

    protected function projectSla(array $rows, array $metrics)
    {
        $out = array();
        foreach ($rows as $row) {
            $evaluated = isset($row['evaluated']) ? (int) $row['evaluated'] : 0;
            $met = isset($row['met']) ? (int) $row['met'] : 0;
            $item = array('group_label' => isset($row['group_label']) ? $row['group_label'] : '');
            foreach ($metrics as $metric) {
                if ($metric === 'compliance') {
                    $item[$metric] = $evaluated > 0 ? round(($met / $evaluated) * 100, 1) : 0;
                } else {
                    $item[$metric] = isset($row[$metric]) ? $row[$metric] : 0;
                }
            }
            $out[] = $item;
        }
        return $out;
    }

    protected function projectCsat(array $rows, array $metrics)
    {
        $out = array();
        foreach ($rows as $row) {
            $item = array('group_label' => isset($row['group_label']) ? $row['group_label'] : '');
            foreach ($metrics as $metric) {
                $item[$metric] = isset($row[$metric]) ? $row[$metric] : 0;
            }
            $out[] = $item;
        }
        return $out;
    }

    protected function projectGeneric(array $rows, array $metrics, $labelKey)
    {
        $out = array();
        foreach ($rows as $row) {
            $item = array('group_label' => isset($row[$labelKey]) ? $row[$labelKey] : '');
            foreach ($metrics as $metric) {
                $item[$metric] = isset($row[$metric]) ? $row[$metric] : 0;
            }
            $out[] = $item;
        }
        return $out;
    }
}
