<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\AnalyticsTicketModel;

/**
 * Ticket volume, backlog aging, trends and channel analytics.
 *
 * PHP 7.4.33 compatible.
 */
class TicketAnalyticsService
{
    /** @var AnalyticsTicketModel */
    protected $ticketModel;

    /** @var AnalyticsService */
    protected $analyticsService;

    public function __construct()
    {
        $this->ticketModel = new AnalyticsTicketModel();
        $this->analyticsService = new AnalyticsService();
    }

    public function getTickets(array $filters)
    {
        $summary = $this->ticketModel->getTicketSummary($filters);
        $resolved = max(1, (int) $summary['resolved']);
        $reopenRate = ((int) $summary['reopened'] / $resolved) * 100;

        return array(
            'summary' => $summary,
            'reopen_rate' => ((int) $summary['resolved'] > 0) ? round($reopenRate, 1) : 0,
            'trend' => $this->ticketModel->getCreatedResolvedTrend($filters),
            'aging' => $this->ticketModel->getBacklogAging($filters),
            'aging_note' => 'Backlog age uses elapsed calendar time for unresolved tickets. SLA working-time age is reported on the SLA tab.',
            'by_status' => $this->ticketModel->getDistribution('status', $filters),
            'by_priority' => $this->ticketModel->getDistribution('priority', $filters),
            'by_source' => $this->ticketModel->getDistribution('source', $filters),
            'by_source_module' => $this->ticketModel->getDistribution('source_module', $filters),
            'by_product' => $this->ticketModel->getDistribution('product', $filters),
            'by_category' => $this->ticketModel->getDistribution('category', $filters),
            'by_company' => $this->ticketModel->getDistribution('company', $filters),
            'by_team' => $this->ticketModel->getDistribution('team', $filters),
            'by_agent' => $this->ticketModel->getDistribution('agent', $filters)
        );
    }

    public function getChannels(array $filters)
    {
        $rows = $this->ticketModel->getChannelPerformance($filters);
        $slaRows = $this->ticketModel->getSlaBreakdown('source', $filters);
        $slaMap = array();
        foreach ($slaRows as $row) {
            $label = isset($row['group_label']) ? (string) $row['group_label'] : '';
            $evaluated = isset($row['evaluated']) ? (int) $row['evaluated'] : 0;
            $met = isset($row['met']) ? (int) $row['met'] : 0;
            $slaMap[$label] = array(
                'sla_evaluated' => $evaluated,
                'sla_breached' => isset($row['breached']) ? (int) $row['breached'] : 0,
                'sla_compliance' => $evaluated > 0 ? round(($met / $evaluated) * 100, 1) : 0
            );
        }

        $csatMap = array();
        $modules = $this->analyticsService->modules();
        if ($modules['csat']) {
            $csatMap = $this->channelCsat($filters);
        }

        $out = array();
        foreach ($rows as $row) {
            $label = isset($row['source_label']) ? (string) $row['source_label'] : 'Unknown';
            $item = array(
                'source' => $label,
                'ticket_count' => isset($row['ticket_count']) ? (int) $row['ticket_count'] : 0,
                'avg_first_response' => isset($row['avg_first_response']) && $row['avg_first_response'] !== null
                    ? round((float) $row['avg_first_response'], 1)
                    : 0,
                'avg_resolution' => isset($row['avg_resolution']) && $row['avg_resolution'] !== null
                    ? round((float) $row['avg_resolution'], 1)
                    : 0,
                'sla_compliance' => isset($slaMap[$label]) ? $slaMap[$label]['sla_compliance'] : 0,
                'sla_breached' => isset($slaMap[$label]) ? $slaMap[$label]['sla_breached'] : 0,
                'csat_percent' => isset($csatMap[$label]) ? $csatMap[$label]['csat_percent'] : null,
                'csat_average' => isset($csatMap[$label]) ? $csatMap[$label]['average_rating'] : null
            );
            $out[] = $item;
        }

        return array(
            'rows' => $out,
            'note' => 'Channel values are the actual ticket source field. Average first response and resolution here are calendar minutes from ticket timestamps. SLA compliance uses stored Build 13 metrics.'
        );
    }

    protected function channelCsat(array $filters)
    {
        $report = $this->csatByTicketSource($filters);
        return $report;
    }

    /**
     * CSAT grouped by the ticket's current source. Snapshot CSAT tables do
     * not store source, so this joins the live ticket row.
     */
    protected function csatByTicketSource(array $filters)
    {
        try {
            $model = new \App\Models\CustomerSupport\CsatReportModel();
            if (!$model->isReady()) {
                return array();
            }
        } catch (\Throwable $e) {
            return array();
        }

        $db = \Config\CustomerSupport_Database::ci();
        if (!$db->tableExists('cs_csat_surveys') || !$db->tableExists('cs_csat_responses')) {
            return array();
        }

        $happyMin = 4;
        try {
            $settings = (new CsatService())->getSettings();
            if (!empty($settings['happy_min_rating'])) {
                $happyMin = (int) $settings['happy_min_rating'];
            }
        } catch (\Throwable $e) {
            $happyMin = 4;
        }

        $builder = $db->table('cs_csat_surveys s')
            ->select(
                'COALESCE(NULLIF(t.source, \'\'), \'Unknown\') AS source_label,'
                . ' COUNT(r.id) AS response_count,'
                . ' AVG(r.rating) AS average_rating,'
                . ' SUM(CASE WHEN r.rating >= ' . (int) $happyMin . ' THEN 1 ELSE 0 END) AS satisfied_count',
                false
            )
            ->join('cs_tickets t', 't.id = s.ticket_id', 'inner')
            ->join('cs_csat_responses r', 'r.survey_id = s.id', 'inner')
            ->where('t.deleted_at IS NULL', null, false)
            ->where('s.brand_id', BrandContext::current()->getBrandId());

        (new \App\Models\CustomerSupport\TicketModel())->applyReportTicketScope(
            $builder,
            isset($filters['scope']) ? $filters['scope'] : array(),
            't'
        );

        if (!empty($filters['date_from'])) {
            $builder->where('r.submitted_at >=', $filters['date_from'] . ' 00:00:00');
        }
        if (!empty($filters['date_to'])) {
            $builder->where('r.submitted_at <=', $filters['date_to'] . ' 23:59:59');
        }

        $rows = $builder
            ->groupBy('source_label', false)
            ->get()
            ->getResultArray();

        $out = array();
        foreach ($rows as $row) {
            $label = (string) $row['source_label'];
            $responses = (int) $row['response_count'];
            $out[$label] = array(
                'average_rating' => $row['average_rating'] !== null ? round((float) $row['average_rating'], 2) : 0,
                'csat_percent' => $responses > 0
                    ? round(((int) $row['satisfied_count'] / $responses) * 100, 1)
                    : 0
            );
        }

        return $out;
    }
}
