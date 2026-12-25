<?php

namespace App\Models\CustomerSupport;

use App\Services\CustomerSupport\BrandContext;

/**
 * Build 13 per-ticket advanced SLA metrics and SLA reporting.
 *
 * cs_ticket_sla remains the authoritative Build 08 timer store.
 * cs_ticket_sla_metrics is a 1:1 companion that adds the concepts the
 * existing table cannot represent: next-response cycles, SLA state,
 * consumed working time, calendar binding and pause accounting.
 *
 * Report aggregation happens in SQL. Ticket data scope is delegated to the
 * existing TicketModel authorization scope so reports can never widen
 * visibility.
 *
 * PHP 7.4.33 compatible.
 */
class SlaMetricsModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_ticket_sla_metrics';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;

    const STATE_ON_TRACK = 'ON_TRACK';
    const STATE_AT_RISK = 'AT_RISK';
    const STATE_BREACHED = 'BREACHED';
    const STATE_PAUSED = 'PAUSED';
    const STATE_COMPLETED = 'COMPLETED';

    const METRIC_PENDING = 'PENDING';
    const METRIC_IDLE = 'IDLE';
    const METRIC_RUNNING = 'RUNNING';
    const METRIC_AT_RISK = 'AT_RISK';
    const METRIC_BREACHED = 'BREACHED';
    const METRIC_MET = 'MET';
    const METRIC_BREACHED_MET = 'MET_LATE';

    /** @var TicketModel */
    protected $ticketModel;

    public function __construct()
    {
        parent::__construct();
        $this->ticketModel = new TicketModel();
    }

    public static function states()
    {
        return array(
            self::STATE_ON_TRACK,
            self::STATE_AT_RISK,
            self::STATE_BREACHED,
            self::STATE_PAUSED,
            self::STATE_COMPLETED
        );
    }

    protected function brandId()
    {
        return (int) BrandContext::current()->getBrandId();
    }

    public function isReady()
    {
        return $this->db->tableExists('cs_ticket_sla_metrics');
    }

    public function getByTicketId($ticketId)
    {
        $ticketId = (int) $ticketId;

        if ($ticketId <= 0 || !$this->isReady()) {
            return null;
        }

        $row = $this->db->table('cs_ticket_sla_metrics')
            ->where('ticket_id', $ticketId)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    public function create(array $data)
    {
        if (!$this->isReady()) {
            return 0;
        }

        $now = date('Y-m-d H:i:s');

        if (!isset($data['support_brand_id'])) {
            $data['workspace_id'] = $this->requireWorkspaceId();
        }

        $data['created_at'] = $now;
        $data['updated_at'] = $now;

        $this->db->table('cs_ticket_sla_metrics')->insert($data);

        return (int) $this->db->insertID();
    }

    /**
     * Named updateMetrics, not update, so the CodeIgniter\Model signature is
     * never overridden.
     */
    public function updateMetrics($metricsId, array $data)
    {
        $metricsId = (int) $metricsId;

        if ($metricsId <= 0 || empty($data) || !$this->isReady()) {
            return false;
        }

        $data['updated_at'] = date('Y-m-d H:i:s');

        return (bool) $this->db->table('cs_ticket_sla_metrics')
            ->where('id', $metricsId)
            ->update($data);
    }

    /**
     * Worker batch: rows that still have a running timer.
     *
     * Paused rows and fully completed rows are skipped in SQL so the worker
     * never loads the whole ticket table.
     */
    public function listEvaluationBatch($limit = 100, $lastId = 0)
    {
        if (!$this->isReady()) {
            return array();
        }

        $limit = max(1, min(500, (int) $limit));

        return $this->db->table('cs_ticket_sla_metrics m')
            ->select(
                'm.*, t.ticket_number, t.status AS ticket_status, '
                . 't.priority AS ticket_priority, t.team_id, t.product_id',
                false
            )
            ->join('cs_tickets t', 't.id = m.ticket_id', 'inner')
            ->where('m.deleted_at IS NULL', null, false)
            ->where('t.deleted_at IS NULL', null, false)
            ->where('m.workspace_id', $this->brandId())
            ->where('m.paused', 0)
            ->where('m.id >', (int) $lastId)
            ->groupStart()
            ->whereIn('m.first_response_state', array(self::METRIC_PENDING, self::METRIC_AT_RISK))
            ->orWhereIn('m.next_response_state', array(self::METRIC_RUNNING, self::METRIC_AT_RISK))
            ->orWhereIn('m.resolution_state', array(self::METRIC_PENDING, self::METRIC_AT_RISK))
            ->groupEnd()
            ->orderBy('m.id', 'ASC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    /**
     * Open tickets without a metrics row yet, so the worker can adopt them.
     *
     * Keyset pagination, not OFFSET: the caller passes the highest ticket ID it
     * has already examined and gets the next page after it. Without this, a
     * first page full of tickets that match no SLA policy would be returned
     * again on every run and permanently hide the eligible tickets behind it.
     *
     * @param int $limit rows per page
     * @param int $afterTicketId exclusive cs_tickets.id cursor, 0 = from start
     * @return array rows of ticket_id + ticket_number, ordered by ticket_id ASC
     */
    public function listUntrackedTickets($limit = 50, $afterTicketId = 0)
    {
        if (!$this->isReady()) {
            return array();
        }

        $limit = max(1, min(200, (int) $limit));
        $afterTicketId = max(0, (int) $afterTicketId);

        return $this->db->table('cs_tickets t')
            ->select('t.id AS ticket_id, t.ticket_number', false)
            ->join(
                'cs_ticket_sla_metrics m',
                'm.ticket_id = t.id AND m.deleted_at IS NULL',
                'left'
            )
            ->where('t.workspace_id', $this->brandId())
            ->where('t.deleted_at IS NULL', null, false)
            ->whereNotIn('t.status', array('Resolved', 'Closed'))
            ->where('m.id IS NULL', null, false)
            ->where('t.id >', $afterTicketId)
            ->orderBy('t.id', 'ASC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    /* ------------------------------------------------------------------
     | Reporting
     |------------------------------------------------------------------ */

    /**
     * Shared report builder: brand boundary, soft deletes and the existing
     * RBAC ticket data scope, plus the Build 13 report filters.
     */
    protected function reportBuilder(array $filters, array $scopeContext = null)
    {
        $builder = $this->db->table('cs_ticket_sla_metrics m')
            ->join('cs_tickets t', 't.id = m.ticket_id', 'inner')
            ->where('m.deleted_at IS NULL', null, false)
            ->where('t.deleted_at IS NULL', null, false)
            ->where('t.workspace_id', $this->brandId());

        $this->ticketModel->applyReportTicketScope($builder, $scopeContext, 't');

        if (!empty($filters['date_from'])) {
            $builder->where('t.created_at >=', (string) $filters['date_from'] . ' 00:00:00');
        }

        if (!empty($filters['date_to'])) {
            $builder->where('t.created_at <=', (string) $filters['date_to'] . ' 23:59:59');
        }

        if (!empty($filters['product_id'])) {
            $builder->where('t.product_id', (int) $filters['product_id']);
        }

        if (!empty($filters['team_id'])) {
            $builder->where('t.team_id', (int) $filters['team_id']);
        }

        if (!empty($filters['priority'])) {
            $builder->where('t.priority', (string) $filters['priority']);
        }

        if (!empty($filters['customer_company_id'])) {
            $builder->where('t.customer_company_id', (int) $filters['customer_company_id']);
        }

        if (!empty($filters['branch_id'])) {
            $builder->where('t.branch_id', (int) $filters['branch_id']);
        }

        if (!empty($filters['sla_policy_id'])) {
            $builder->where('m.sla_policy_id', (int) $filters['sla_policy_id']);
        }

        if (!empty($filters['sla_state'])) {
            $builder->where('m.sla_state', (string) $filters['sla_state']);
        }

        return $builder;
    }

    /**
     * SQL fragment identifying a ticket whose SLA breached any metric.
     * The *_breached_at columns are the single source of truth: they are set
     * both by the worker and by a late completion.
     */
    protected function breachExpression()
    {
        return '(m.first_response_breached_at IS NOT NULL'
            . ' OR m.resolution_breached_at IS NOT NULL'
            . ' OR m.next_response_breach_count > 0)';
    }

    /**
     * SLA compliance totals. Aggregated in SQL, never in PHP loops.
     *
     * met       = resolution completed and no metric ever breached
     * breached  = any metric breached
     * evaluated = met + breached, i.e. tickets with a concluded SLA outcome
     * compliance_percent = met / evaluated
     */
    public function getComplianceSummary(array $filters, array $scopeContext = null)
    {
        $empty = array(
            'total' => 0,
            'met' => 0,
            'breached' => 0,
            'in_progress' => 0,
            'evaluated' => 0,
            'compliance_percent' => 0.0
        );

        if (!$this->isReady()) {
            return $empty;
        }

        $breach = $this->breachExpression();

        $row = $this->reportBuilder($filters, $scopeContext)
            ->select(
                'COUNT(*) AS total_count,'
                . ' SUM(CASE WHEN ' . $breach . ' THEN 1 ELSE 0 END) AS breached_count,'
                . ' SUM(CASE WHEN m.resolution_completed_at IS NOT NULL'
                . ' THEN 1 ELSE 0 END) AS resolved_count,'
                . ' SUM(CASE WHEN m.resolution_completed_at IS NOT NULL'
                . ' AND NOT ' . $breach . ' THEN 1 ELSE 0 END) AS met_count',
                false
            )
            ->get()
            ->getRowArray();

        if (!$row) {
            return $empty;
        }

        $total = (int) $row['total_count'];
        $met = (int) $row['met_count'];
        $breached = (int) $row['breached_count'];
        $evaluated = $met + $breached;

        return array(
            'total' => $total,
            'met' => $met,
            'breached' => $breached,
            'in_progress' => max(0, $total - (int) $row['resolved_count'] - $breached),
            'evaluated' => $evaluated,
            'compliance_percent' => $evaluated > 0
                ? round(($met / $evaluated) * 100, 2)
                : 0.0
        );
    }

    /**
     * Paginated breached ticket list.
     */
    public function getBreachedTickets(array $filters, array $scopeContext = null, $limit = 25, $offset = 0)
    {
        if (!$this->isReady()) {
            return array('rows' => array(), 'total' => 0);
        }

        $limit = max(1, min(200, (int) $limit));
        $offset = max(0, (int) $offset);

        $countBuilder = $this->reportBuilder($filters, $scopeContext);
        $countBuilder->where($this->breachExpression(), null, false);

        $total = (int) $countBuilder->countAllResults(false);

        $rows = $countBuilder
            ->select(
                't.ticket_number, t.subject, t.status, t.priority, t.created_at,'
                . ' t.product_id, t.team_id, t.customer_company_id, t.customer_id,'
                . ' m.sla_policy_id, m.sla_state, m.first_response_state,'
                . ' m.next_response_state, m.next_response_breach_count,'
                . ' m.resolution_state, m.first_response_breached_at,'
                . ' m.next_response_breached_at, m.resolution_breached_at',
                false
            )
            ->orderBy('t.created_at', 'DESC')
            ->limit($limit, $offset)
            ->get()
            ->getResultArray();

        return array('rows' => $rows, 'total' => $total);
    }

    /**
     * First response performance. Averages use consumed working minutes.
     */
    public function getFirstResponsePerformance(array $filters, array $scopeContext = null)
    {
        $empty = array(
            'count' => 0,
            'met' => 0,
            'breached' => 0,
            'average_minutes' => 0.0,
            'median_minutes' => null,
            'met_percent' => 0.0,
            'breached_percent' => 0.0
        );

        if (!$this->isReady()) {
            return $empty;
        }

        $row = $this->reportBuilder($filters, $scopeContext)
            ->select(
                'COUNT(*) AS total_count,'
                . ' SUM(CASE WHEN m.first_response_completed_at IS NOT NULL'
                . ' AND m.first_response_breached_at IS NULL THEN 1 ELSE 0 END) AS met_count,'
                . ' SUM(CASE WHEN m.first_response_breached_at IS NOT NULL'
                . ' THEN 1 ELSE 0 END) AS breached_count,'
                . ' AVG(m.first_response_working_minutes) AS average_minutes',
                false
            )
            ->groupStart()
            ->where('m.first_response_completed_at IS NOT NULL', null, false)
            ->orWhere('m.first_response_breached_at IS NOT NULL', null, false)
            ->groupEnd()
            ->get()
            ->getRowArray();

        if (!$row) {
            return $empty;
        }

        $total = (int) $row['total_count'];

        return array(
            'count' => $total,
            'met' => (int) $row['met_count'],
            'breached' => (int) $row['breached_count'],
            'average_minutes' => $row['average_minutes'] !== null
                ? round((float) $row['average_minutes'], 1)
                : 0.0,
            'median_minutes' => $this->medianWorkingMinutes(
                'first_response_working_minutes',
                $filters,
                $scopeContext
            ),
            'met_percent' => $total > 0
                ? round(((int) $row['met_count'] / $total) * 100, 2)
                : 0.0,
            'breached_percent' => $total > 0
                ? round(((int) $row['breached_count'] / $total) * 100, 2)
                : 0.0
        );
    }

    /**
     * Next-response performance. Averages use consumed working minutes.
     */
    public function getNextResponsePerformance(array $filters, array $scopeContext = null)
    {
        $empty = array(
            'count' => 0,
            'met' => 0,
            'breached' => 0,
            'average_minutes' => 0.0,
            'median_minutes' => null,
            'met_percent' => 0.0,
            'breached_percent' => 0.0
        );

        if (!$this->isReady()) {
            return $empty;
        }

        $row = $this->reportBuilder($filters, $scopeContext)
            ->select(
                'COUNT(*) AS total_count,'
                . ' SUM(CASE WHEN m.next_response_completed_at IS NOT NULL'
                . ' AND m.next_response_breached_at IS NULL THEN 1 ELSE 0 END) AS met_count,'
                . ' SUM(CASE WHEN m.next_response_breached_at IS NOT NULL'
                . ' THEN 1 ELSE 0 END) AS breached_count,'
                . ' AVG(m.next_response_working_minutes) AS average_minutes',
                false
            )
            ->groupStart()
            ->where('m.next_response_completed_at IS NOT NULL', null, false)
            ->orWhere('m.next_response_breached_at IS NOT NULL', null, false)
            ->orWhere('m.next_response_breach_count > 0', null, false)
            ->groupEnd()
            ->get()
            ->getRowArray();

        if (!$row) {
            return $empty;
        }

        $total = (int) $row['total_count'];

        return array(
            'count' => $total,
            'met' => (int) $row['met_count'],
            'breached' => (int) $row['breached_count'],
            'average_minutes' => $row['average_minutes'] !== null
                ? round((float) $row['average_minutes'], 1)
                : 0.0,
            'median_minutes' => $this->medianWorkingMinutes(
                'next_response_working_minutes',
                $filters,
                $scopeContext
            ),
            'met_percent' => $total > 0
                ? round(((int) $row['met_count'] / $total) * 100, 2)
                : 0.0,
            'breached_percent' => $total > 0
                ? round(((int) $row['breached_count'] / $total) * 100, 2)
                : 0.0
        );
    }

    /**
     * Resolution performance based on consumed working minutes.
     */
    public function getResolutionPerformance(array $filters, array $scopeContext = null)
    {
        $empty = array(
            'count' => 0,
            'met' => 0,
            'breached' => 0,
            'average_minutes' => 0.0,
            'median_minutes' => null,
            'met_percent' => 0.0,
            'breached_percent' => 0.0
        );

        if (!$this->isReady()) {
            return $empty;
        }

        $row = $this->reportBuilder($filters, $scopeContext)
            ->select(
                'COUNT(*) AS total_count,'
                . ' SUM(CASE WHEN m.resolution_completed_at IS NOT NULL'
                . ' AND m.resolution_breached_at IS NULL THEN 1 ELSE 0 END) AS met_count,'
                . ' SUM(CASE WHEN m.resolution_breached_at IS NOT NULL'
                . ' THEN 1 ELSE 0 END) AS breached_count,'
                . ' AVG(m.resolution_working_minutes) AS average_minutes',
                false
            )
            ->groupStart()
            ->where('m.resolution_completed_at IS NOT NULL', null, false)
            ->orWhere('m.resolution_breached_at IS NOT NULL', null, false)
            ->groupEnd()
            ->get()
            ->getRowArray();

        if (!$row) {
            return $empty;
        }

        $total = (int) $row['total_count'];

        return array(
            'count' => $total,
            'met' => (int) $row['met_count'],
            'breached' => (int) $row['breached_count'],
            'average_minutes' => $row['average_minutes'] !== null
                ? round((float) $row['average_minutes'], 1)
                : 0.0,
            'median_minutes' => $this->medianWorkingMinutes(
                'resolution_working_minutes',
                $filters,
                $scopeContext
            ),
            'met_percent' => $total > 0
                ? round(((int) $row['met_count'] / $total) * 100, 2)
                : 0.0,
            'breached_percent' => $total > 0
                ? round(((int) $row['breached_count'] / $total) * 100, 2)
                : 0.0
        );
    }

    /**
     * Median without loading every ticket: count first, then fetch the
     * middle row(s) with LIMIT/OFFSET.
     */
    protected function medianWorkingMinutes($column, array $filters, array $scopeContext = null)
    {
        $allowed = array(
            'first_response_working_minutes',
            'resolution_working_minutes',
            'next_response_working_minutes'
        );

        if (!in_array($column, $allowed, true)) {
            return null;
        }

        $countBuilder = $this->reportBuilder($filters, $scopeContext);
        $countBuilder->where('m.' . $column . ' IS NOT NULL', null, false);
        $total = (int) $countBuilder->countAllResults();

        if ($total <= 0) {
            return null;
        }

        $offset = (int) floor(($total - 1) / 2);
        $take = ($total % 2 === 0) ? 2 : 1;

        $rows = $this->reportBuilder($filters, $scopeContext)
            ->select('m.' . $column . ' AS metric_value', false)
            ->where('m.' . $column . ' IS NOT NULL', null, false)
            ->orderBy('m.' . $column, 'ASC')
            ->limit($take, $offset)
            ->get()
            ->getResultArray();

        if (empty($rows)) {
            return null;
        }

        $sum = 0;

        foreach ($rows as $row) {
            $sum += (int) $row['metric_value'];
        }

        return round($sum / count($rows), 1);
    }

    /**
     * SLA state distribution for the Overview tab.
     */
    public function getStateDistribution(array $filters, array $scopeContext = null)
    {
        if (!$this->isReady()) {
            return array();
        }

        $rows = $this->reportBuilder($filters, $scopeContext)
            ->select('m.sla_state, COUNT(*) AS state_count', false)
            ->groupBy('m.sla_state')
            ->get()
            ->getResultArray();

        $distribution = array();

        foreach (self::states() as $state) {
            $distribution[$state] = 0;
        }

        foreach ($rows as $row) {
            $state = (string) $row['sla_state'];
            $distribution[$state] = (int) $row['state_count'];
        }

        return $distribution;
    }
}
