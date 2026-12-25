<?php

namespace Api\V1\customerSupport;

use App\Services\CustomerSupport\AnalyticsFilterService;
use App\Services\CustomerSupport\AnalyticsService;
use App\Services\CustomerSupport\AutomationAnalyticsService;
use App\Services\CustomerSupport\CsatReportService;
use App\Services\CustomerSupport\CustomReportService;
use App\Services\CustomerSupport\CustomerProductAnalyticsService;
use App\Services\CustomerSupport\KnowledgeAnalyticsService;
use App\Services\CustomerSupport\PerformanceAnalyticsService;
use App\Services\CustomerSupport\SlaAnalyticsService;
use App\Services\CustomerSupport\TicketAnalyticsService;

/**
 * Build 16 Analytics & Reports. Internal only.
 *
 * PHP 7.4.33 compatible.
 */
class AnalyticsController extends CustomerSupportBaseController
{
    const TABS = array(
        'overview',
        'tickets',
        'agents',
        'teams',
        'sla',
        'csat',
        'customers',
        'products',
        'knowledge',
        'automation',
        'channels',
        'custom'
    );

    protected function actorId()
    {
        if (isset($this->login_user) && isset($this->login_user->id)) {
            return (string) $this->login_user->id;
        }

        return null;
    }

    protected function canViewAnalytics()
    {
        return $this->canCustomerSupport('analytics.view')
            || $this->canCustomerSupport('analytics.report')
            || $this->canCustomerSupport('analytics.export')
            || $this->canCustomerSupport('analytics.custom_report')
            || $this->canCustomerSupport('analytics.admin');
    }

    protected function tabUrl($tab, array $filters = array())
    {
        $query = (new AnalyticsFilterService())->queryString($filters, array('tab' => $tab));
        return site_url('customer-support/analytics' . ($query !== '' ? '?' . $query : ''));
    }

    public function index()
    {
        if (!$this->canViewAnalytics()) {
            return redirect()->to(site_url('customer-support/dashboard'))
                ->with('customer_support_error', 'Access denied.');
        }

        if (!\App\Services\CustomerSupport\FeatureFlagService::enabled('analytics')) {
            return redirect()->to(site_url('customer-support/dashboard'))
                ->with('customer_support_error', 'Analytics is disabled.');
        }

        $this->requireCustomerSupportBrandId();
        $pageData = $this->pagePayload();

        return $this->customerSupportUiResponse( array_merge($pageData, array(
            'page' => 'analytics',
            'pageTitle' => 'Analytics & Reports',
            'authorization' => $this->getCustomerSupportAuthorizationContext(),
            'customer_support_success' => session()->getFlashdata('customer_support_success'),
            'customer_support_error' => session()->getFlashdata('customer_support_error')
        )));
    }

    /**
     * Authorized analytics dataset for the selected tab and filters.
     *
     * @return array
     */
    public function pagePayload()
    {
        $analytics = new AnalyticsService();
        $modules = $analytics->modules();
        $input = $this->overlaySavedReportInput($this->request->getGet() ?: array());
        $filters = $analytics->normalize($input);
        $tabs = $this->visibleTabs($modules);

        $tab = trim((string) (isset($input['tab']) ? $input['tab'] : ''));
        if (!in_array($tab, $tabs, true)) {
            $tab = 'overview';
        }

        $pageData = array(
            'analyticsReady' => $analytics->isReady(),
            'analyticsTab' => $tab,
            'analyticsTabs' => $tabs,
            'analyticsFilters' => $filters,
            'analyticsOptions' => $analytics->filterOptions($filters),
            'analyticsModules' => $modules,
            'analyticsOverview' => array(),
            'analyticsTickets' => array(),
            'analyticsAgents' => array(),
            'analyticsTeams' => array(),
            'analyticsSla' => array(),
            'analyticsCsat' => array(),
            'analyticsCustomers' => array(),
            'analyticsProducts' => array(),
            'analyticsKnowledge' => array(),
            'analyticsAutomation' => array(),
            'analyticsChannels' => array(),
            'analyticsCustom' => array(),
            'analyticsDefinitions' => $analytics->metricDefinitions(),
            'analyticsCanExport' => $this->canCustomerSupport('analytics.export'),
            'analyticsCanCustom' => $this->canCustomerSupport('analytics.custom_report'),
            'analyticsCanAdmin' => $this->canCustomerSupport('analytics.admin')
        );

        try {
            $pageData = array_merge($pageData, $this->tabPayload($tab, $filters, $modules, $analytics));
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support Analytics page error: ' . $e->getMessage());
            $pageData['analyticsLoadError'] = true;
            session()->setFlashdata('customer_support_error', 'Unable to load report.');
        }

        return $pageData;
    }


    protected function visibleTabs(array $modules)
    {
        $tabs = array('overview', 'tickets', 'agents', 'teams', 'customers', 'products', 'channels');
        if (!empty($modules['sla'])) {
            $tabs[] = 'sla';
        }
        if (!empty($modules['csat'])) {
            $tabs[] = 'csat';
        }
        if (!empty($modules['kb'])) {
            $tabs[] = 'knowledge';
        }
        if (!empty($modules['automation'])) {
            $tabs[] = 'automation';
        }
        if ($this->canCustomerSupport('analytics.custom_report')
            || $this->canCustomerSupport('analytics.admin')
        ) {
            $tabs[] = 'custom';
        }

        return $tabs;
    }

    protected function tabPayload($tab, array $filters, array $modules, AnalyticsService $analytics)
    {
        $data = array();

        if ($tab === 'tickets') {
            $data['analyticsTickets'] = (new TicketAnalyticsService())->getTickets($filters);
        } elseif ($tab === 'agents') {
            $data['analyticsAgents'] = (new PerformanceAnalyticsService())->getAgents($filters);
        } elseif ($tab === 'teams') {
            $data['analyticsTeams'] = (new PerformanceAnalyticsService())->getTeams($filters);
        } elseif ($tab === 'sla' && !empty($modules['sla'])) {
            $data['analyticsSla'] = (new SlaAnalyticsService())->getReports($filters);
        } elseif ($tab === 'csat' && !empty($modules['csat'])) {
            $reportService = new CsatReportService();
            $csatFilters = $analytics->csatFilters($filters);
            $reports = $reportService->getReports($csatFilters);
            $overview = $reportService->getOverview($csatFilters);
            $reports['overview'] = $overview;
            $reports['distribution'] = isset($overview['distribution']) ? $overview['distribution'] : array();
            $data['analyticsCsat'] = $reports;
        } elseif ($tab === 'customers') {
            $data['analyticsCustomers'] = (new CustomerProductAnalyticsService())->getCustomers($filters);
        } elseif ($tab === 'products') {
            $data['analyticsProducts'] = (new CustomerProductAnalyticsService())->getProducts($filters);
        } elseif ($tab === 'knowledge' && !empty($modules['kb'])) {
            $data['analyticsKnowledge'] = (new KnowledgeAnalyticsService())->getAnalytics(array(
                'days' => $analytics->knowledgeDays($filters),
                'zero_page' => (int) $this->request->getGet('zero_page')
            ));
        } elseif ($tab === 'automation' && !empty($modules['automation'])) {
            $data['analyticsAutomation'] = (new AutomationAnalyticsService())->getReports($filters);
        } elseif ($tab === 'channels') {
            $data['analyticsChannels'] = (new TicketAnalyticsService())->getChannels($filters);
        } elseif ($tab === 'custom') {
            $data['analyticsCustom'] = $this->customPayload($filters);
        } else {
            $data['analyticsOverview'] = $analytics->getOverview($filters);
        }

        return $data;
    }

    protected function overlaySavedReportInput(array $input)
    {
        $reportId = isset($input['report_id']) ? (int) $input['report_id'] : 0;
        if ($reportId <= 0) {
            return $input;
        }

        $service = new CustomReportService();
        $report = $service->getReport($reportId);
        if (!$report || !$service->canAccess(
            $report,
            $this->actorId(),
            $this->canCustomerSupport('analytics.admin')
        )) {
            return $input;
        }

        $decoded = json_decode((string) $report['definition_json'], true);
        if (!is_array($decoded)) {
            $decoded = array();
        }

        return $service->overlayDefinitionFilters($input, $decoded);
    }

    protected function customPayload(array $filters)
    {
        $service = new CustomReportService();
        $actorId = $this->actorId();
        $canAdmin = $this->canCustomerSupport('analytics.admin');
        $saved = $service->listReports($actorId, $canAdmin);
        $datasets = $service->datasets();
        $reportId = (int) $this->request->getGet('report_id');
        $selected = $reportId > 0 ? $service->getReport($reportId) : null;
        if ($reportId > 0 && (!$selected || !$service->canAccess($selected, $actorId, $canAdmin))) {
            $selected = null;
            return array(
                'saved' => $saved,
                'datasets' => $datasets,
                'selected' => null,
                'result' => array(
                    'error' => 'You do not have access to this report.',
                    'rows' => array(),
                    'columns' => array()
                )
            );
        }

        $dataset = $this->request->getGet('dataset');
        $groupBy = $this->request->getGet('group_by');
        $metrics = $this->request->getGet('metrics');
        if (!is_array($metrics)) {
            $metrics = $metrics ? array($metrics) : array();
        }

        $definition = array();
        if ($selected) {
            $decoded = json_decode((string) $selected['definition_json'], true);
            if (is_array($decoded)) {
                $definition = $decoded;
            }
            if (!$dataset) {
                $dataset = $selected['dataset'];
            }
            if (!$groupBy && !empty($definition['group_by'])) {
                $groupBy = $definition['group_by'];
            }
            if (empty($metrics) && !empty($definition['metrics'])) {
                $metrics = $definition['metrics'];
            }
        }

        $result = array();
        if ($dataset) {
            try {
                $result = $service->run(
                    (string) $dataset,
                    $filters,
                    (string) $groupBy,
                    $metrics,
                    $actorId,
                    $selected ? (int) $selected['id'] : null
                );
            } catch (\Throwable $e) {
                log_message('error', 'Customer Support Analytics custom report error: ' . $e->getMessage());
                $result = array(
                    'error' => $this->publicAnalyticsError($e, 'Unable to load report.'),
                    'rows' => array(),
                    'columns' => array()
                );
            }
        }

        return array(
            'saved' => $saved,
            'datasets' => $datasets,
            'selected' => $selected,
            'result' => $result
        );
    }

    protected function buildCsv($tab, array $payload, array $filters)
    {
        $handle = fopen('php://temp', 'r+');
        $this->writeCsvRow($handle, array(
            'Customer Support Analytics',
            $tab,
            (isset($filters['date_from']) ? $filters['date_from'] : '')
            . ' to '
            . (isset($filters['date_to']) ? $filters['date_to'] : '')
        ));
        $this->writeCsvRow($handle, array());

        if ($tab === 'overview' && !empty($payload['analyticsOverview']['summary'])) {
            $summary = $payload['analyticsOverview']['summary'];
            $this->writeCsvRow($handle, array('Metric', 'Value'));
            foreach ($summary as $key => $value) {
                if (!is_array($value)) {
                    $this->writeCsvRow($handle, array($key, $value));
                }
            }
            $this->csvRows($handle, 'Created vs resolved', array('bucket', 'created', 'resolved'), isset($payload['analyticsOverview']['trend']) ? $payload['analyticsOverview']['trend'] : array());
        } elseif ($tab === 'tickets' && !empty($payload['analyticsTickets'])) {
            $this->csvAssoc($handle, 'Summary', $payload['analyticsTickets']['summary']);
            $this->csvRows($handle, 'Trend', array('bucket', 'created', 'resolved'), $payload['analyticsTickets']['trend']);
            $this->csvPairs($handle, 'Backlog aging (calendar)', $payload['analyticsTickets']['aging']);
        } elseif ($tab === 'agents' && !empty($payload['analyticsAgents']['rows'])) {
            $this->csvRows(
                $handle,
                'Agents',
                array('group_label', 'assigned_tickets', 'resolved_tickets', 'open_workload', 'avg_first_response', 'avg_resolution', 'sla_compliance', 'sla_breached', 'csat_percent'),
                $payload['analyticsAgents']['rows']
            );
        } elseif ($tab === 'teams' && !empty($payload['analyticsTeams']['rows'])) {
            $this->csvRows(
                $handle,
                'Teams',
                array('group_label', 'incoming', 'resolved', 'backlog', 'unassigned', 'avg_first_response', 'avg_resolution', 'sla_compliance', 'sla_breached', 'csat_percent'),
                $payload['analyticsTeams']['rows']
            );
        } elseif ($tab === 'channels' && !empty($payload['analyticsChannels']['rows'])) {
            $this->csvRows(
                $handle,
                'Channels',
                array('source', 'ticket_count', 'avg_first_response', 'avg_resolution', 'sla_compliance', 'sla_breached', 'csat_percent'),
                $payload['analyticsChannels']['rows']
            );
        } elseif ($tab === 'customers' && !empty($payload['analyticsCustomers']['rows'])) {
            $this->csvRows(
                $handle,
                'Companies',
                array('group_label', 'ticket_count', 'open_count', 'resolved_count', 'avg_resolution', 'sla_breached', 'csat_percent'),
                $payload['analyticsCustomers']['rows']
            );
            $this->csvRows(
                $handle,
                'Repeat issues',
                array('company_name', 'product_name', 'category_name', 'ticket_count'),
                $payload['analyticsCustomers']['repeat_issues']
            );
        } elseif ($tab === 'products' && !empty($payload['analyticsProducts']['rows'])) {
            $this->csvRows(
                $handle,
                'Products',
                array('group_label', 'ticket_count', 'open_count', 'resolved_count', 'backlog', 'avg_first_response', 'avg_resolution', 'sla_compliance', 'csat_percent'),
                $payload['analyticsProducts']['rows']
            );
            $this->csvRows(
                $handle,
                'Categories',
                array('category_name', 'subcategory_name', 'ticket_count', 'open_count', 'resolved_count', 'avg_resolution'),
                $payload['analyticsProducts']['categories']
            );
        } elseif ($tab === 'sla' && !empty($payload['analyticsSla'])) {
            $this->csvAssoc($handle, 'First response', isset($payload['analyticsSla']['firstResponse']) ? $payload['analyticsSla']['firstResponse'] : array());
            $this->csvAssoc($handle, 'Next response', isset($payload['analyticsSla']['nextResponse']) ? $payload['analyticsSla']['nextResponse'] : array());
            $this->csvAssoc($handle, 'Resolution', isset($payload['analyticsSla']['resolution']) ? $payload['analyticsSla']['resolution'] : array());
        } elseif ($tab === 'csat' && !empty($payload['analyticsCsat']['overview'])) {
            $this->csvAssoc($handle, 'CSAT', $payload['analyticsCsat']['overview']);
            $this->csvRows($handle, 'By agent', array('group_label', 'response_count', 'average_rating', 'csat_percent'), isset($payload['analyticsCsat']['by_agent']) ? $payload['analyticsCsat']['by_agent'] : array());
        } elseif ($tab === 'automation' && !empty($payload['analyticsAutomation']['summary'])) {
            $this->csvAssoc($handle, 'Automation', $payload['analyticsAutomation']['summary']);
            $this->csvRows($handle, 'Top rules', array('rule_name', 'event_key', 'total', 'failed'), isset($payload['analyticsAutomation']['summary']['top_rules']) ? $payload['analyticsAutomation']['summary']['top_rules'] : array());
            $this->csvRows($handle, 'Macros (from Build 16)', array('macro_name', 'usage_count', 'agent_count', 'ticket_count', 'last_used_at'), isset($payload['analyticsAutomation']['macros']) ? $payload['analyticsAutomation']['macros'] : array());
        } elseif ($tab === 'knowledge' && !empty($payload['analyticsKnowledge']['overview'])) {
            $this->csvAssoc($handle, 'Knowledge Base', $payload['analyticsKnowledge']['overview']);
        } elseif ($tab === 'custom' && !empty($payload['analyticsCustom']['result']['rows'])) {
            $result = $payload['analyticsCustom']['result'];
            $keys = array('group_label');
            if (!empty($result['metrics'])) {
                $keys = array_merge($keys, $result['metrics']);
            }
            $this->csvRows($handle, 'Custom report', $keys, $result['rows']);
            (new CustomReportService())->recordExport(
                !empty($payload['analyticsCustom']['selected']['id']) ? (int) $payload['analyticsCustom']['selected']['id'] : null,
                isset($result['dataset']) ? $result['dataset'] : 'custom',
                $this->actorId(),
                count($result['rows'])
            );
        } else {
            $this->writeCsvRow($handle, array('No exportable rows for this tab and filter set.'));
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        if (strlen($csv) > 8 * 1024 * 1024) {
            throw new \RuntimeException('Export is too large. Narrow the date range or filters.');
        }

        return $csv;
    }

    protected function csvRows($handle, $title, array $keys, array $rows)
    {
        $this->writeCsvRow($handle, array());
        $this->writeCsvRow($handle, array($title));
        $this->writeCsvRow($handle, $keys);
        $count = 0;
        foreach ($rows as $row) {
            $count++;
            if ($count > CustomReportService::EXPORT_LIMIT) {
                $this->writeCsvRow($handle, array('Export stopped at ' . CustomReportService::EXPORT_LIMIT . ' rows. Narrow filters.'));
                break;
            }
            $line = array();
            foreach ($keys as $key) {
                $line[] = is_array($row) && array_key_exists($key, $row) ? $row[$key] : '';
            }
            $this->writeCsvRow($handle, $line);
        }
    }

    protected function csvAssoc($handle, $title, array $data)
    {
        $this->writeCsvRow($handle, array());
        $this->writeCsvRow($handle, array($title));
        $this->writeCsvRow($handle, array('Metric', 'Value'));
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                continue;
            }
            $this->writeCsvRow($handle, array($key, $value));
        }
    }

    protected function csvPairs($handle, $title, array $data)
    {
        $this->writeCsvRow($handle, array());
        $this->writeCsvRow($handle, array($title));
        $this->writeCsvRow($handle, array('Bucket', 'Count'));
        foreach ($data as $key => $value) {
            $this->writeCsvRow($handle, array($key, $value));
        }
    }

    protected function writeCsvRow($handle, array $row)
    {
        $safe = array();
        foreach ($row as $value) {
            $safe[] = $this->csvCell($value);
        }
        fputcsv($handle, $safe);
    }

    /**
     * Neutralize spreadsheet formula injection for CSV cells.
     */
    protected function csvCell($value)
    {
        if (is_array($value) || is_object($value)) {
            return '';
        }
        if ($value === null) {
            return '';
        }

        $text = (string) $value;
        $check = ltrim($text, " \t\r\n");
        if ($check === '') {
            return $text;
        }

        $first = $check[0];
        if ($first === '=' || $first === '+' || $first === '-' || $first === '@') {
            return "'" . $text;
        }

        return $text;
    }

    protected function publicAnalyticsError(\Throwable $e, $fallback)
    {
        $message = trim($e->getMessage());
        $allowed = array(
            'Report name is required.',
            'Dataset is not allowed.',
            'Export is too large. Narrow the date range or filters.',
            'Invalid date range.',
            'You do not have access to this report.',
            'Unable to load report.',
            'Access denied.'
        );

        if (in_array($message, $allowed, true)) {
            return $message;
        }

        if (strpos($message, 'Narrow the filters') !== false
            || strpos($message, 'Narrow the date range') !== false
        ) {
            return $message;
        }

        return $fallback;
    }
}
