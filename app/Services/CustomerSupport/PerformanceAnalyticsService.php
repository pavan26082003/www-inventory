<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\AnalyticsTicketModel;

/**
 * Agent and team performance from operational tickets + SLA/CSAT joins.
 *
 * Current workload uses current assignment. Historical CSAT uses the survey
 * snapshot agent/team. Ticket volume/resolution uses current assigned_person_id.
 *
 * PHP 7.4.33 compatible.
 */
class PerformanceAnalyticsService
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

    public function getAgents(array $filters)
    {
        $rows = $this->ticketModel->getAgentPerformance($filters);
        $sla = $this->indexBreakdown($this->ticketModel->getSlaBreakdown('agent', $filters));
        $csat = array();
        if ($this->analyticsService->modules()['csat']) {
            $reports = $this->csatReportService->getReports($this->analyticsService->csatFilters($filters));
            $csat = $this->indexCsat(isset($reports['by_agent']) ? $reports['by_agent'] : array());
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
                'group_label' => isset($row['group_label']) ? (string) $row['group_label'] : 'Unassigned',
                'assigned_tickets' => isset($row['assigned_tickets']) ? (int) $row['assigned_tickets'] : 0,
                'resolved_tickets' => isset($row['resolved_tickets']) ? (int) $row['resolved_tickets'] : 0,
                'open_workload' => isset($row['open_workload']) ? (int) $row['open_workload'] : 0,
                'avg_first_response' => isset($row['avg_first_response']) && $row['avg_first_response'] !== null
                    ? round((float) $row['avg_first_response'], 1)
                    : 0,
                'avg_resolution' => isset($row['avg_resolution']) && $row['avg_resolution'] !== null
                    ? round((float) $row['avg_resolution'], 1)
                    : 0,
                'sla_compliance' => $evaluated > 0 ? round(($met / $evaluated) * 100, 1) : 0,
                'sla_breached' => isset($slaRow['breached']) ? (int) $slaRow['breached'] : 0,
                'csat_percent' => isset($csatRow['csat_percent']) ? $csatRow['csat_percent'] : null,
                'csat_average' => isset($csatRow['average_rating']) ? $csatRow['average_rating'] : null,
                'csat_responses' => isset($csatRow['response_count']) ? (int) $csatRow['response_count'] : 0
            );
        }

        return array(
            'rows' => $out,
            'reassigned' => $this->ticketModel->countReassigned($filters),
            'reopened' => $this->ticketModel->countReopened($filters),
            'attribution_note' => 'Current open workload uses the ticket\'s current assigned agent. Period assigned/resolved counts also use current assignment, not assignment-history reconstruction. CSAT uses the agent snapshot stored on the survey at send time.'
        );
    }

    public function getTeams(array $filters)
    {
        $rows = $this->ticketModel->getTeamPerformance($filters);
        $sla = $this->indexBreakdown($this->ticketModel->getSlaBreakdown('team', $filters));
        $csat = array();
        if ($this->analyticsService->modules()['csat']) {
            $reports = $this->csatReportService->getReports($this->analyticsService->csatFilters($filters));
            $csat = $this->indexCsat(isset($reports['by_team']) ? $reports['by_team'] : array());
        }

        $out = array();
        foreach ($rows as $row) {
            $id = isset($row['group_id']) ? (int) $row['group_id'] : 0;
            $slaRow = isset($sla[$id]) ? $sla[$id] : array();
            $csatRow = isset($csat[$id]) ? $csat[$id] : array();
            $evaluated = isset($slaRow['evaluated']) ? (int) $slaRow['evaluated'] : 0;
            $met = isset($slaRow['met']) ? (int) $slaRow['met'] : 0;
            $incoming = isset($row['incoming']) ? (int) $row['incoming'] : 0;
            $backlog = isset($row['backlog']) ? (int) $row['backlog'] : 0;

            $out[] = array(
                'group_id' => $id,
                'group_label' => isset($row['group_label']) ? (string) $row['group_label'] : 'Unassigned',
                'incoming' => $incoming,
                'resolved' => isset($row['resolved']) ? (int) $row['resolved'] : 0,
                'backlog' => $backlog,
                'unassigned' => isset($row['unassigned']) ? (int) $row['unassigned'] : 0,
                'avg_workload' => $incoming > 0 ? round($backlog / max(1, $incoming), 2) : $backlog,
                'avg_first_response' => isset($row['avg_first_response']) && $row['avg_first_response'] !== null
                    ? round((float) $row['avg_first_response'], 1)
                    : 0,
                'avg_resolution' => isset($row['avg_resolution']) && $row['avg_resolution'] !== null
                    ? round((float) $row['avg_resolution'], 1)
                    : 0,
                'sla_compliance' => $evaluated > 0 ? round(($met / $evaluated) * 100, 1) : 0,
                'sla_breached' => isset($slaRow['breached']) ? (int) $slaRow['breached'] : 0,
                'csat_percent' => isset($csatRow['csat_percent']) ? $csatRow['csat_percent'] : null,
                'csat_response_rate' => isset($csatRow['response_rate']) ? $csatRow['response_rate'] : null
            );
        }

        return array(
            'rows' => $out,
            'trend' => $this->ticketModel->getCreatedResolvedTrend($filters),
            'by_priority' => $this->ticketModel->getDistribution('priority', $filters),
            'by_product' => $this->ticketModel->getDistribution('product', $filters),
            'by_source' => $this->ticketModel->getDistribution('source', $filters)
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
