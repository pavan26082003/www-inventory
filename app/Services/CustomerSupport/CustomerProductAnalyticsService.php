<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\AnalyticsTicketModel;

/**
 * Customer/company, product and category analytics from operational tickets.
 *
 * PHP 7.4.33 compatible.
 */
class CustomerProductAnalyticsService
{
    /** @var AnalyticsTicketModel */
    protected $ticketModel;

    /** @var AnalyticsService */
    protected $analyticsService;

    /** @var CsatReportService */
    protected $csatReportService;

    public function __construct()
    {
        $this->ticketModel = new AnalyticsTicketModel();
        $this->analyticsService = new AnalyticsService();
        $this->csatReportService = new CsatReportService();
    }

    public function getCustomers(array $filters)
    {
        $rows = $this->ticketModel->getCustomerCompanyStats($filters);
        $sla = $this->indexBreakdown($this->ticketModel->getSlaBreakdown('company', $filters));
        $csat = array();
        if ($this->analyticsService->modules()['csat']) {
            $reports = $this->csatReportService->getReports($this->analyticsService->csatFilters($filters));
            $csat = $this->indexCsat(isset($reports['by_company']) ? $reports['by_company'] : array());
        }

        $out = array();
        foreach ($rows as $row) {
            $id = isset($row['group_id']) ? (int) $row['group_id'] : 0;
            $slaRow = isset($sla[$id]) ? $sla[$id] : array();
            $csatRow = isset($csat[$id]) ? $csat[$id] : array();
            $evaluated = isset($slaRow['evaluated']) ? (int) $slaRow['evaluated'] : 0;
            $met = isset($slaRow['met']) ? (int) $slaRow['met'] : 0;

            $out[] = array(
                'group_id' => $id,
                'group_label' => isset($row['group_label']) ? (string) $row['group_label'] : 'No company',
                'ticket_count' => isset($row['ticket_count']) ? (int) $row['ticket_count'] : 0,
                'open_count' => isset($row['open_count']) ? (int) $row['open_count'] : 0,
                'resolved_count' => isset($row['resolved_count']) ? (int) $row['resolved_count'] : 0,
                'avg_resolution' => isset($row['avg_resolution']) && $row['avg_resolution'] !== null
                    ? round((float) $row['avg_resolution'], 1)
                    : 0,
                'sla_breached' => isset($slaRow['breached']) ? (int) $slaRow['breached'] : 0,
                'sla_compliance' => $evaluated > 0 ? round(($met / $evaluated) * 100, 1) : 0,
                'csat_percent' => isset($csatRow['csat_percent']) ? $csatRow['csat_percent'] : null
            );
        }

        return array(
            'rows' => $out,
            'repeat_issues' => $this->ticketModel->getRepeatIssues($filters),
            'repeat_note' => 'Repeat issues are grouped by company + product + category. Free-text subjects are not treated as the same issue.',
            'trend' => $this->ticketModel->getCreatedResolvedTrend($filters)
        );
    }

    public function getProducts(array $filters)
    {
        $rows = $this->ticketModel->getProductStats($filters);
        $sla = $this->indexBreakdown($this->ticketModel->getSlaBreakdown('product', $filters));
        $csat = array();
        if ($this->analyticsService->modules()['csat']) {
            $reports = $this->csatReportService->getReports($this->analyticsService->csatFilters($filters));
            $csat = $this->indexCsat(isset($reports['by_product']) ? $reports['by_product'] : array());
        }

        $out = array();
        foreach ($rows as $row) {
            $id = isset($row['group_id']) ? (int) $row['group_id'] : 0;
            $slaRow = isset($sla[$id]) ? $sla[$id] : array();
            $csatRow = isset($csat[$id]) ? $csat[$id] : array();
            $evaluated = isset($slaRow['evaluated']) ? (int) $slaRow['evaluated'] : 0;
            $met = isset($slaRow['met']) ? (int) $slaRow['met'] : 0;
            $tickets = isset($row['ticket_count']) ? (int) $row['ticket_count'] : 0;
            $open = isset($row['open_count']) ? (int) $row['open_count'] : 0;

            $out[] = array(
                'group_id' => $id,
                'group_label' => isset($row['group_label']) ? (string) $row['group_label'] : 'No product',
                'ticket_count' => $tickets,
                'open_count' => $open,
                'resolved_count' => isset($row['resolved_count']) ? (int) $row['resolved_count'] : 0,
                'backlog' => $open,
                'avg_first_response' => isset($row['avg_first_response']) && $row['avg_first_response'] !== null
                    ? round((float) $row['avg_first_response'], 1)
                    : 0,
                'avg_resolution' => isset($row['avg_resolution']) && $row['avg_resolution'] !== null
                    ? round((float) $row['avg_resolution'], 1)
                    : 0,
                'sla_compliance' => $evaluated > 0 ? round(($met / $evaluated) * 100, 1) : 0,
                'sla_breached' => isset($slaRow['breached']) ? (int) $slaRow['breached'] : 0,
                'csat_percent' => isset($csatRow['csat_percent']) ? $csatRow['csat_percent'] : null
            );
        }

        return array(
            'rows' => $out,
            'categories' => $this->ticketModel->getCategoryStats($filters),
            'companies' => $this->ticketModel->getDistribution('company', $filters)
        );
    }

    protected function indexBreakdown(array $rows)
    {
        $out = array();
        foreach ($rows as $row) {
            $id = isset($row['group_id']) ? (int) $row['group_id'] : 0;
            $out[$id] = $row;
        }
        return $out;
    }

    protected function indexCsat(array $rows)
    {
        $out = array();
        foreach ($rows as $row) {
            $id = isset($row['group_id']) ? (int) $row['group_id'] : 0;
            $out[$id] = $row;
        }
        return $out;
    }
}
