<?php

namespace App\Models\CustomerSupport;

use App\Services\CustomerSupport\BrandContext;
use App\Services\CustomerSupport\TicketLifecycleService;

/**
 * Build 16 ticket aggregations.
 *
 * Reads cs_tickets (and related operational tables) only. Ticket data scope
 * is always applied through TicketModel::applyReportTicketScope.
 *
 * PHP 7.4.33 compatible.
 */
class AnalyticsTicketModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_tickets';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;

    const EXPORT_LIMIT = 5000;

    /** @var TicketModel */
    protected $ticketModel;

    public function __construct()
    {
        parent::__construct();
        $this->ticketModel = new TicketModel();
    }

    protected function brandId()
    {
        return (int) BrandContext::current()->getBrandId();
    }

    public function isReady()
    {
        return $this->db->tableExists('cs_tickets');
    }

    /**
     * Period volume + current snapshot.
     */
    public function getTicketSummary(array $filters)
    {
        $empty = array(
            'created' => 0,
            'resolved' => 0,
            'closed' => 0,
            'open' => 0,
            'pending' => 0,
            'unassigned' => 0,
            'backlog' => 0,
            'reopened' => 0,
            'reassigned' => 0,
            'average_age_hours' => 0,
            'average_first_response_minutes' => 0,
            'average_resolution_minutes' => 0
        );

        if (!$this->isReady()) {
            return $empty;
        }

        $scope = $this->scope($filters);
        $from = $filters['date_from_sql'];
        $to = $filters['date_to_sql'];

        $period = $this->ticketBuilder($filters, $scope)
            ->select(
                'SUM(CASE WHEN t.created_at BETWEEN ' . $this->db->escape($from)
                . ' AND ' . $this->db->escape($to) . ' THEN 1 ELSE 0 END) AS created_count,'
                . ' SUM(CASE WHEN t.resolved_at BETWEEN ' . $this->db->escape($from)
                . ' AND ' . $this->db->escape($to) . ' THEN 1 ELSE 0 END) AS resolved_count,'
                . ' SUM(CASE WHEN t.closed_at BETWEEN ' . $this->db->escape($from)
                . ' AND ' . $this->db->escape($to) . ' THEN 1 ELSE 0 END) AS closed_count',
                false
            )
            ->get()
            ->getRowArray();

        $snapshot = $this->ticketBuilder($filters, $scope, false)
            ->select(
                'SUM(CASE WHEN t.status = ' . $this->db->escape(TicketLifecycleService::STATUS_OPEN)
                . ' OR t.status = ' . $this->db->escape(TicketLifecycleService::STATUS_NEW)
                . ' OR t.status = ' . $this->db->escape(TicketLifecycleService::STATUS_IN_PROGRESS)
                . ' THEN 1 ELSE 0 END) AS open_count,'
                . ' SUM(CASE WHEN t.status = ' . $this->db->escape(TicketLifecycleService::STATUS_PENDING_CUSTOMER)
                . ' THEN 1 ELSE 0 END) AS pending_count,'
                . ' SUM(CASE WHEN t.assigned_person_id IS NULL AND t.status NOT IN ('
                . $this->db->escape(TicketLifecycleService::STATUS_RESOLVED) . ','
                . $this->db->escape(TicketLifecycleService::STATUS_CLOSED) . ') THEN 1 ELSE 0 END) AS unassigned_count,'
                . ' SUM(CASE WHEN t.status NOT IN ('
                . $this->db->escape(TicketLifecycleService::STATUS_RESOLVED) . ','
                . $this->db->escape(TicketLifecycleService::STATUS_CLOSED) . ') THEN 1 ELSE 0 END) AS backlog_count,'
                . ' AVG(CASE WHEN t.status NOT IN ('
                . $this->db->escape(TicketLifecycleService::STATUS_RESOLVED) . ','
                . $this->db->escape(TicketLifecycleService::STATUS_CLOSED)
                . ') THEN TIMESTAMPDIFF(HOUR, t.created_at, NOW()) END) AS average_age_hours',
                false
            )
            ->get()
            ->getRowArray();

        $empty['created'] = $period ? (int) $period['created_count'] : 0;
        $empty['resolved'] = $period ? (int) $period['resolved_count'] : 0;
        $empty['closed'] = $period ? (int) $period['closed_count'] : 0;
        $empty['open'] = $snapshot ? (int) $snapshot['open_count'] : 0;
        $empty['pending'] = $snapshot ? (int) $snapshot['pending_count'] : 0;
        $empty['unassigned'] = $snapshot ? (int) $snapshot['unassigned_count'] : 0;
        $empty['backlog'] = $snapshot ? (int) $snapshot['backlog_count'] : 0;
        $empty['average_age_hours'] = $snapshot && $snapshot['average_age_hours'] !== null
            ? round((float) $snapshot['average_age_hours'], 1)
            : 0;
        $empty['reopened'] = $this->countReopened($filters);
        $empty['reassigned'] = $this->countReassigned($filters);

        return $empty;
    }

    public function getDistribution($dimension, array $filters)
    {
        $map = array(
            'status' => 't.status',
            'priority' => 't.priority',
            'source' => 'COALESCE(NULLIF(t.source, \'\'), \'Unknown\')',
            'source_module' => 'COALESCE(NULLIF(integ.source_module, \'\'), \'None\')',
            'product' => 'COALESCE(p.product_name, \'No product\')',
            'category' => 'COALESCE(NULLIF(t.category, \'\'), \'Uncategorized\')',
            'company' => 'COALESCE(cc.name, \'No company\')',
            'team' => 'COALESCE(team.name, \'Unassigned\')',
            'agent' => 'COALESCE(person.display_name, \'Unassigned\')'
        );

        if (!isset($map[$dimension]) || !$this->isReady()) {
            return array();
        }
        if ($dimension === 'source_module' && !$this->db->tableExists('cs_ticket_integrations')) {
            return array();
        }

        $builder = $this->ticketBuilder($filters, $this->scope($filters))
            ->select(
                $map[$dimension] . ' AS label, COUNT(*) AS total',
                false
            );

        if ($dimension === 'product') {
            $builder->join('cs_products p', 'p.id = t.product_id', 'left');
        } elseif ($dimension === 'source_module') {
            if ($this->db->tableExists('cs_ticket_integrations')) {
                $builder->join(
                    'cs_ticket_integrations integ',
                    'integ.ticket_id = t.id AND integ.is_primary = 1',
                    'left'
                );
            }
        } elseif ($dimension === 'company') {
            $this->excludeInternalRequesters($builder);
            $builder->join('cs_customer_companies cc', 'cc.id = t.customer_company_id', 'left');
        } elseif ($dimension === 'team') {
            $builder->join('cs_teams team', 'team.id = t.team_id', 'left');
        } elseif ($dimension === 'agent') {
            $builder->join('cs_people person', 'person.id = t.assigned_person_id', 'left');
        }

        return $builder
            ->groupBy('label', false)
            ->orderBy('total', 'DESC')
            ->limit(25)
            ->get()
            ->getResultArray();
    }

    public function getCreatedResolvedTrend(array $filters)
    {
        if (!$this->isReady()) {
            return array();
        }

        $grain = isset($filters['group_grain']) ? $filters['group_grain'] : 'day';
        $bucket = $this->bucketSql('t.created_at', $grain);
        $from = $this->db->escape($filters['date_from_sql']);
        $to = $this->db->escape($filters['date_to_sql']);

        $created = $this->ticketBuilder($filters, $this->scope($filters))
            ->select($bucket . ' AS bucket, COUNT(*) AS created_count', false)
            ->where('t.created_at >=', $filters['date_from_sql'])
            ->where('t.created_at <=', $filters['date_to_sql'])
            ->groupBy('bucket', false)
            ->orderBy('bucket', 'ASC')
            ->get()
            ->getResultArray();

        $resolvedBuilder = $this->ticketBuilder($filters, $this->scope($filters), false);
        $resolved = $resolvedBuilder
            ->select($this->bucketSql('t.resolved_at', $grain) . ' AS bucket, COUNT(*) AS resolved_count', false)
            ->where('t.resolved_at >=', $filters['date_from_sql'])
            ->where('t.resolved_at <=', $filters['date_to_sql'])
            ->groupBy('bucket', false)
            ->orderBy('bucket', 'ASC')
            ->get()
            ->getResultArray();

        $out = array();
        foreach ($created as $row) {
            $key = (string) $row['bucket'];
            $out[$key] = array(
                'bucket' => $key,
                'created' => (int) $row['created_count'],
                'resolved' => 0
            );
        }
        foreach ($resolved as $row) {
            $key = (string) $row['bucket'];
            if (!isset($out[$key])) {
                $out[$key] = array('bucket' => $key, 'created' => 0, 'resolved' => 0);
            }
            $out[$key]['resolved'] = (int) $row['resolved_count'];
        }
        ksort($out);

        return array_values($out);
    }

    public function getBacklogAging(array $filters)
    {
        $buckets = array(
            '0-4h' => 0,
            '4-24h' => 0,
            '1-3d' => 0,
            '3-7d' => 0,
            '7-14d' => 0,
            '14-30d' => 0,
            '30d+' => 0
        );

        if (!$this->isReady()) {
            return $buckets;
        }

        $row = $this->ticketBuilder($filters, $this->scope($filters), false)
            ->select(
                'SUM(CASE WHEN TIMESTAMPDIFF(HOUR, t.created_at, NOW()) < 4 THEN 1 ELSE 0 END) AS b0,'
                . ' SUM(CASE WHEN TIMESTAMPDIFF(HOUR, t.created_at, NOW()) >= 4 AND TIMESTAMPDIFF(HOUR, t.created_at, NOW()) < 24 THEN 1 ELSE 0 END) AS b1,'
                . ' SUM(CASE WHEN TIMESTAMPDIFF(HOUR, t.created_at, NOW()) >= 24 AND TIMESTAMPDIFF(HOUR, t.created_at, NOW()) < 72 THEN 1 ELSE 0 END) AS b2,'
                . ' SUM(CASE WHEN TIMESTAMPDIFF(HOUR, t.created_at, NOW()) >= 72 AND TIMESTAMPDIFF(HOUR, t.created_at, NOW()) < 168 THEN 1 ELSE 0 END) AS b3,'
                . ' SUM(CASE WHEN TIMESTAMPDIFF(HOUR, t.created_at, NOW()) >= 168 AND TIMESTAMPDIFF(HOUR, t.created_at, NOW()) < 336 THEN 1 ELSE 0 END) AS b4,'
                . ' SUM(CASE WHEN TIMESTAMPDIFF(HOUR, t.created_at, NOW()) >= 336 AND TIMESTAMPDIFF(HOUR, t.created_at, NOW()) < 720 THEN 1 ELSE 0 END) AS b5,'
                . ' SUM(CASE WHEN TIMESTAMPDIFF(HOUR, t.created_at, NOW()) >= 720 THEN 1 ELSE 0 END) AS b6',
                false
            )
            ->whereNotIn('t.status', array(
                TicketLifecycleService::STATUS_RESOLVED,
                TicketLifecycleService::STATUS_CLOSED
            ))
            ->get()
            ->getRowArray();

        if (!$row) {
            return $buckets;
        }

        $buckets['0-4h'] = (int) $row['b0'];
        $buckets['4-24h'] = (int) $row['b1'];
        $buckets['1-3d'] = (int) $row['b2'];
        $buckets['3-7d'] = (int) $row['b3'];
        $buckets['7-14d'] = (int) $row['b4'];
        $buckets['14-30d'] = (int) $row['b5'];
        $buckets['30d+'] = (int) $row['b6'];

        return $buckets;
    }

    public function getChannelPerformance(array $filters)
    {
        if (!$this->isReady()) {
            return array();
        }

        $from = $this->db->escape($filters['date_from_sql']);
        $to = $this->db->escape($filters['date_to_sql']);
        $builder = $this->ticketBuilder($filters, $this->scope($filters))
            ->select(
                'COALESCE(NULLIF(t.source, \'\'), \'Unknown\') AS source_label,'
                . ' COUNT(*) AS ticket_count,'
                . ' AVG(CASE WHEN t.first_response_at IS NOT NULL THEN TIMESTAMPDIFF(MINUTE, t.created_at, t.first_response_at) END) AS avg_first_response,'
                . ' AVG(CASE WHEN t.resolved_at IS NOT NULL THEN TIMESTAMPDIFF(MINUTE, t.created_at, t.resolved_at) END) AS avg_resolution',
                false
            )
            ->groupBy('source_label', false)
            ->orderBy('ticket_count', 'DESC');

        return $builder->get()->getResultArray();
    }

    public function getAgentPerformance(array $filters)
    {
        if (!$this->isReady()) {
            return array();
        }

        $from = $this->db->escape($filters['date_from_sql']);
        $to = $this->db->escape($filters['date_to_sql']);

        $builder = $this->ticketBuilder($filters, $this->scope($filters), false)
            ->select(
                't.assigned_person_id AS group_id,'
                . ' COALESCE(person.display_name, \'Unassigned\') AS group_label,'
                . ' SUM(CASE WHEN t.created_at BETWEEN ' . $from . ' AND ' . $to . ' THEN 1 ELSE 0 END) AS assigned_tickets,'
                . ' SUM(CASE WHEN t.resolved_at BETWEEN ' . $from . ' AND ' . $to . ' THEN 1 ELSE 0 END) AS resolved_tickets,'
                . ' SUM(CASE WHEN t.status NOT IN ('
                . $this->db->escape(TicketLifecycleService::STATUS_RESOLVED) . ','
                . $this->db->escape(TicketLifecycleService::STATUS_CLOSED)
                . ') THEN 1 ELSE 0 END) AS open_workload,'
                . ' AVG(CASE WHEN t.first_response_at IS NOT NULL AND t.created_at BETWEEN ' . $from . ' AND ' . $to
                . ' THEN TIMESTAMPDIFF(MINUTE, t.created_at, t.first_response_at) END) AS avg_first_response,'
                . ' AVG(CASE WHEN t.resolved_at BETWEEN ' . $from . ' AND ' . $to
                . ' THEN TIMESTAMPDIFF(MINUTE, t.created_at, t.resolved_at) END) AS avg_resolution',
                false
            )
            ->join('cs_people person', 'person.id = t.assigned_person_id', 'left')
            ->where('t.assigned_person_id IS NOT NULL', null, false)
            ->groupBy('group_id, group_label', false)
            ->orderBy('resolved_tickets', 'DESC')
            ->limit(100);

        return $builder->get()->getResultArray();
    }

    public function getTeamPerformance(array $filters)
    {
        if (!$this->isReady()) {
            return array();
        }

        $from = $this->db->escape($filters['date_from_sql']);
        $to = $this->db->escape($filters['date_to_sql']);

        return $this->ticketBuilder($filters, $this->scope($filters), false)
            ->select(
                't.team_id AS group_id,'
                . ' COALESCE(team.name, \'Unassigned\') AS group_label,'
                . ' SUM(CASE WHEN t.created_at BETWEEN ' . $from . ' AND ' . $to . ' THEN 1 ELSE 0 END) AS incoming,'
                . ' SUM(CASE WHEN t.resolved_at BETWEEN ' . $from . ' AND ' . $to . ' THEN 1 ELSE 0 END) AS resolved,'
                . ' SUM(CASE WHEN t.status NOT IN ('
                . $this->db->escape(TicketLifecycleService::STATUS_RESOLVED) . ','
                . $this->db->escape(TicketLifecycleService::STATUS_CLOSED)
                . ') THEN 1 ELSE 0 END) AS backlog,'
                . ' SUM(CASE WHEN t.assigned_person_id IS NULL AND t.status NOT IN ('
                . $this->db->escape(TicketLifecycleService::STATUS_RESOLVED) . ','
                . $this->db->escape(TicketLifecycleService::STATUS_CLOSED)
                . ') THEN 1 ELSE 0 END) AS unassigned,'
                . ' AVG(CASE WHEN t.first_response_at IS NOT NULL AND t.created_at BETWEEN ' . $from . ' AND ' . $to
                . ' THEN TIMESTAMPDIFF(MINUTE, t.created_at, t.first_response_at) END) AS avg_first_response,'
                . ' AVG(CASE WHEN t.resolved_at BETWEEN ' . $from . ' AND ' . $to
                . ' THEN TIMESTAMPDIFF(MINUTE, t.created_at, t.resolved_at) END) AS avg_resolution',
                false
            )
            ->join('cs_teams team', 'team.id = t.team_id', 'left')
            ->groupBy('group_id, group_label', false)
            ->orderBy('incoming', 'DESC')
            ->limit(100)
            ->get()
            ->getResultArray();
    }

    public function getCustomerCompanyStats(array $filters)
    {
        if (!$this->isReady()) {
            return array();
        }

        $from = $this->db->escape($filters['date_from_sql']);
        $to = $this->db->escape($filters['date_to_sql']);

        return $this->excludeInternalRequesters($this->ticketBuilder($filters, $this->scope($filters)))
            ->select(
                't.customer_company_id AS group_id,'
                . ' COALESCE(cc.name, \'No company\') AS group_label,'
                . ' COUNT(*) AS ticket_count,'
                . ' SUM(CASE WHEN t.status NOT IN ('
                . $this->db->escape(TicketLifecycleService::STATUS_RESOLVED) . ','
                . $this->db->escape(TicketLifecycleService::STATUS_CLOSED)
                . ') THEN 1 ELSE 0 END) AS open_count,'
                . ' SUM(CASE WHEN t.resolved_at BETWEEN ' . $from . ' AND ' . $to . ' THEN 1 ELSE 0 END) AS resolved_count,'
                . ' AVG(CASE WHEN t.resolved_at IS NOT NULL THEN TIMESTAMPDIFF(MINUTE, t.created_at, t.resolved_at) END) AS avg_resolution',
                false
            )
            ->join('cs_customer_companies cc', 'cc.id = t.customer_company_id', 'left')
            ->groupBy('group_id, group_label', false)
            ->orderBy('ticket_count', 'DESC')
            ->limit(50)
            ->get()
            ->getResultArray();
    }

    public function getRepeatIssues(array $filters)
    {
        if (!$this->isReady()) {
            return array();
        }

        return $this->excludeInternalRequesters($this->ticketBuilder($filters, $this->scope($filters)))
            ->select(
                'COALESCE(cc.name, \'No company\') AS company_name,'
                . ' COALESCE(p.product_name, \'No product\') AS product_name,'
                . ' COALESCE(NULLIF(t.category, \'\'), \'Uncategorized\') AS category_name,'
                . ' COUNT(*) AS ticket_count',
                false
            )
            ->join('cs_customer_companies cc', 'cc.id = t.customer_company_id', 'left')
            ->join('cs_products p', 'p.id = t.product_id', 'left')
            ->groupBy('company_name, product_name, category_name', false)
            ->having('ticket_count >=', 2)
            ->orderBy('ticket_count', 'DESC')
            ->limit(40)
            ->get()
            ->getResultArray();
    }

    public function getProductStats(array $filters)
    {
        if (!$this->isReady()) {
            return array();
        }

        $from = $this->db->escape($filters['date_from_sql']);
        $to = $this->db->escape($filters['date_to_sql']);

        return $this->ticketBuilder($filters, $this->scope($filters))
            ->select(
                't.product_id AS group_id,'
                . ' COALESCE(p.product_name, \'No product\') AS group_label,'
                . ' COUNT(*) AS ticket_count,'
                . ' SUM(CASE WHEN t.status NOT IN ('
                . $this->db->escape(TicketLifecycleService::STATUS_RESOLVED) . ','
                . $this->db->escape(TicketLifecycleService::STATUS_CLOSED)
                . ') THEN 1 ELSE 0 END) AS open_count,'
                . ' SUM(CASE WHEN t.resolved_at BETWEEN ' . $from . ' AND ' . $to . ' THEN 1 ELSE 0 END) AS resolved_count,'
                . ' AVG(CASE WHEN t.first_response_at IS NOT NULL THEN TIMESTAMPDIFF(MINUTE, t.created_at, t.first_response_at) END) AS avg_first_response,'
                . ' AVG(CASE WHEN t.resolved_at IS NOT NULL THEN TIMESTAMPDIFF(MINUTE, t.created_at, t.resolved_at) END) AS avg_resolution',
                false
            )
            ->join('cs_products p', 'p.id = t.product_id', 'left')
            ->groupBy('group_id, group_label', false)
            ->orderBy('ticket_count', 'DESC')
            ->limit(50)
            ->get()
            ->getResultArray();
    }

    public function getCategoryStats(array $filters)
    {
        if (!$this->isReady()) {
            return array();
        }

        return $this->ticketBuilder($filters, $this->scope($filters))
            ->select(
                'COALESCE(NULLIF(t.category, \'\'), \'Uncategorized\') AS category_name,'
                . ' COALESCE(NULLIF(t.subcategory, \'\'), \'—\') AS subcategory_name,'
                . ' COUNT(*) AS ticket_count,'
                . ' SUM(CASE WHEN t.status NOT IN ('
                . $this->db->escape(TicketLifecycleService::STATUS_RESOLVED) . ','
                . $this->db->escape(TicketLifecycleService::STATUS_CLOSED)
                . ') THEN 1 ELSE 0 END) AS open_count,'
                . ' SUM(CASE WHEN t.resolved_at IS NOT NULL THEN 1 ELSE 0 END) AS resolved_count,'
                . ' AVG(CASE WHEN t.resolved_at IS NOT NULL THEN TIMESTAMPDIFF(MINUTE, t.created_at, t.resolved_at) END) AS avg_resolution',
                false
            )
            ->groupBy('category_name, subcategory_name', false)
            ->orderBy('ticket_count', 'DESC')
            ->limit(50)
            ->get()
            ->getResultArray();
    }

    public function getSlaBreakdown($dimension, array $filters)
    {
        if (!$this->isReady() || !$this->db->tableExists('cs_ticket_sla_metrics')) {
            return array();
        }

        $map = array(
            'policy' => array('m.sla_policy_id', 'COALESCE(CONCAT(\'Policy #\', m.sla_policy_id), \'Unassigned\')'),
            'priority' => array('t.priority', 't.priority'),
            'product' => array('t.product_id', 'COALESCE(p.product_name, \'No product\')'),
            'team' => array('t.team_id', 'COALESCE(team.name, \'Unassigned\')'),
            'agent' => array('t.assigned_person_id', 'COALESCE(person.display_name, \'Unassigned\')'),
            'company' => array('t.customer_company_id', 'COALESCE(cc.name, \'No company\')'),
            'source' => array('t.source', 'COALESCE(NULLIF(t.source, \'\'), \'Unknown\')')
        );

        if (!isset($map[$dimension])) {
            return array();
        }

        $idExpr = $map[$dimension][0];
        $labelExpr = $map[$dimension][1];

        $builder = $this->db->table('cs_ticket_sla_metrics m')
            ->join('cs_tickets t', 't.id = m.ticket_id', 'inner')
            ->where('m.deleted_at IS NULL', null, false)
            ->where('t.deleted_at IS NULL', null, false)
            ->where('t.workspace_id', $this->brandId());

        $this->ticketModel->applyReportTicketScope($builder, $this->scope($filters), 't');
        $this->applyCommonFilters($builder, $filters, true);

        if (!empty($filters['sla_policy_id'])) {
            $builder->where('m.sla_policy_id', (int) $filters['sla_policy_id']);
        }
        if (!empty($filters['sla_state'])) {
            $builder->where('m.sla_state', (string) $filters['sla_state']);
        }
        if ($dimension === 'company') {
            $this->excludeInternalRequesters($builder);
        }

        if ($dimension === 'product') {
            $builder->join('cs_products p', 'p.id = t.product_id', 'left');
        } elseif ($dimension === 'team') {
            $builder->join('cs_teams team', 'team.id = t.team_id', 'left');
        } elseif ($dimension === 'agent') {
            $builder->join('cs_people person', 'person.id = t.assigned_person_id', 'left');
        } elseif ($dimension === 'company') {
            $builder->join('cs_customer_companies cc', 'cc.id = t.customer_company_id', 'left');
        }

        $breach = '(m.first_response_breached_at IS NOT NULL OR m.resolution_breached_at IS NOT NULL OR m.next_response_breach_count > 0)';

        return $builder
            ->select(
                $idExpr . ' AS group_id, '
                . $labelExpr . ' AS group_label, '
                . 'COUNT(*) AS evaluated,'
                . ' SUM(CASE WHEN m.resolution_completed_at IS NOT NULL AND NOT ' . $breach . ' THEN 1 ELSE 0 END) AS met,'
                . ' SUM(CASE WHEN ' . $breach . ' THEN 1 ELSE 0 END) AS breached,'
                . ' AVG(m.first_response_working_minutes) AS avg_first_response,'
                . ' AVG(m.next_response_working_minutes) AS avg_next_response,'
                . ' AVG(m.resolution_working_minutes) AS avg_resolution',
                false
            )
            ->groupBy('group_id, group_label', false)
            ->orderBy('evaluated', 'DESC')
            ->limit(50)
            ->get()
            ->getResultArray();
    }

    public function groupedCustom(array $filters, $groupBy, array $metrics)
    {
        $dimensions = array(
            'status' => 't.status',
            'priority' => 't.priority',
            'source' => 'COALESCE(NULLIF(t.source, \'\'), \'Unknown\')',
            'source_module' => 'COALESCE(NULLIF(integ.source_module, \'\'), \'None\')',
            'product' => 'COALESCE(p.product_name, \'No product\')',
            'category' => 'COALESCE(NULLIF(t.category, \'\'), \'Uncategorized\')',
            'customer_company' => 'COALESCE(cc.name, \'No company\')',
            'team' => 'COALESCE(team.name, \'Unassigned\')',
            'agent' => 'COALESCE(person.display_name, \'Unassigned\')',
            'created_date' => 'DATE(t.created_at)'
        );

        if (!isset($dimensions[$groupBy]) || !$this->isReady()) {
            return array();
        }

        $select = array($dimensions[$groupBy] . ' AS group_label');
        $metricMap = array(
            'ticket_count' => 'COUNT(*) AS ticket_count',
            'resolved_count' => 'SUM(CASE WHEN t.resolved_at IS NOT NULL THEN 1 ELSE 0 END) AS resolved_count',
            'open_count' => 'SUM(CASE WHEN t.status NOT IN ('
                . $this->db->escape(TicketLifecycleService::STATUS_RESOLVED) . ','
                . $this->db->escape(TicketLifecycleService::STATUS_CLOSED)
                . ') THEN 1 ELSE 0 END) AS open_count',
            'average_resolution' => 'AVG(CASE WHEN t.resolved_at IS NOT NULL THEN TIMESTAMPDIFF(MINUTE, t.created_at, t.resolved_at) END) AS average_resolution',
            'reopen_count' => '0 AS reopen_count'
        );

        foreach ($metrics as $metric) {
            if (isset($metricMap[$metric])) {
                $select[] = $metricMap[$metric];
            }
        }

        $hasTicketCount = in_array('ticket_count', $metrics, true);
        if (!$hasTicketCount) {
            $select[] = $metricMap['ticket_count'];
        }

        if (count($select) < 2) {
            $select[] = $metricMap['ticket_count'];
        }

        $builder = $this->ticketBuilder($filters, $this->scope($filters))
            ->select(implode(', ', $select), false);

        if ($groupBy === 'product') {
            $builder->join('cs_products p', 'p.id = t.product_id', 'left');
        } elseif ($groupBy === 'source_module' && $this->db->tableExists('cs_ticket_integrations')) {
            $builder->join(
                'cs_ticket_integrations integ',
                'integ.ticket_id = t.id AND integ.is_primary = 1',
                'left'
            );
        } elseif ($groupBy === 'customer_company') {
            $this->excludeInternalRequesters($builder);
            $builder->join('cs_customer_companies cc', 'cc.id = t.customer_company_id', 'left');
        } elseif ($groupBy === 'team') {
            $builder->join('cs_teams team', 'team.id = t.team_id', 'left');
        } elseif ($groupBy === 'agent') {
            $builder->join('cs_people person', 'person.id = t.assigned_person_id', 'left');
        }

        return $builder
            ->groupBy('group_label', false)
            ->orderBy('ticket_count', 'DESC')
            ->limit(200)
            ->get()
            ->getResultArray();
    }

    public function countReopened(array $filters)
    {
        if (!$this->db->tableExists('cs_ticket_status_history')) {
            return 0;
        }

        $builder = $this->db->table('cs_ticket_status_history h')
            ->join('cs_tickets t', 't.id = h.ticket_id', 'inner')
            ->where('t.deleted_at IS NULL', null, false)
            ->where('t.workspace_id', $this->brandId())
            ->whereIn('h.from_status', array(
                TicketLifecycleService::STATUS_RESOLVED,
                TicketLifecycleService::STATUS_CLOSED
            ))
            ->where('h.to_status', TicketLifecycleService::STATUS_OPEN)
            ->where('h.created_at >=', $filters['date_from_sql'])
            ->where('h.created_at <=', $filters['date_to_sql']);

        $this->ticketModel->applyReportTicketScope($builder, $this->scope($filters), 't');
        $this->applyCommonFilters($builder, $filters, false);

        return (int) $builder->countAllResults();
    }

    public function countReassigned(array $filters)
    {
        if (!$this->db->tableExists('cs_activity_logs')) {
            return 0;
        }

        $builder = $this->db->table('cs_activity_logs al')
            ->join('cs_tickets t', 't.id = al.object_id', 'inner')
            ->where('al.object_type', 'ticket')
            ->where('al.action_key', 'ticket.reassigned')
            ->where('t.deleted_at IS NULL', null, false)
            ->where('t.workspace_id', $this->brandId())
            ->where('al.created_at >=', $filters['date_from_sql'])
            ->where('al.created_at <=', $filters['date_to_sql']);

        $this->ticketModel->applyReportTicketScope($builder, $this->scope($filters), 't');
        $this->applyCommonFilters($builder, $filters, false);

        return (int) $builder->countAllResults();
    }

    public function listAssignedAgents(array $filters)
    {
        if (!$this->isReady() || !$this->db->tableExists('cs_people')) {
            return array();
        }

        return $this->ticketBuilder($filters, $this->scope($filters), false)
            ->select('person.id, person.display_name', false)
            ->join('cs_people person', 'person.id = t.assigned_person_id', 'inner')
            ->where('t.assigned_person_id IS NOT NULL', null, false)
            ->groupBy('person.id, person.display_name')
            ->orderBy('person.display_name', 'ASC')
            ->limit(200)
            ->get()
            ->getResultArray();
    }

    public function listSources(array $filters)
    {
        if (!$this->isReady()) {
            return array();
        }

        $rows = $this->ticketBuilder($filters, $this->scope($filters), false)
            ->select('DISTINCT t.source', false)
            ->where('t.source IS NOT NULL', null, false)
            ->where('t.source !=', '')
            ->orderBy('t.source', 'ASC')
            ->get()
            ->getResultArray();

        $out = array();
        foreach ($rows as $row) {
            if (!empty($row['source'])) {
                $out[] = (string) $row['source'];
            }
        }

        return $out;
    }

    public function listSourceModules(array $filters)
    {
        if (!$this->isReady() || !$this->db->tableExists('cs_ticket_integrations')) {
            return array();
        }

        $rows = $this->db->table('cs_ticket_integrations i')
            ->select('DISTINCT i.source_module', false)
            ->where('i.source_module !=', '')
            ->orderBy('i.source_module', 'ASC')
            ->get()
            ->getResultArray();

        $out = array();
        foreach ($rows as $row) {
            if (!empty($row['source_module'])) {
                $out[] = (string) $row['source_module'];
            }
        }

        return $out;
    }

    /**
     * @param bool $applyCreatedRange when true, restrict to created_at in range
     */
    protected function excludeInternalRequesters($builder)
    {
        return $builder
            ->where('t.requester_factor_user_id IS NULL', null, false)
            ->where('t.customer_id IS NOT NULL', null, false);
    }

    protected function ticketBuilder(array $filters, $scopeContext, $applyCreatedRange = true)
    {
        $builder = $this->db->table('cs_tickets t')
            ->where('t.deleted_at IS NULL', null, false)
            ->where('t.workspace_id', $this->brandId());

        $this->ticketModel->applyReportTicketScope($builder, $scopeContext, 't');
        $this->applyCommonFilters($builder, $filters, $applyCreatedRange);

        return $builder;
    }

    protected function applyCommonFilters($builder, array $filters, $applyCreatedRange)
    {
        if ($applyCreatedRange) {
            if (!empty($filters['date_from_sql'])) {
                $builder->where('t.created_at >=', $filters['date_from_sql']);
            }
            if (!empty($filters['date_to_sql'])) {
                $builder->where('t.created_at <=', $filters['date_to_sql']);
            }
        }

        if (!empty($filters['product_id'])) {
            $builder->where('t.product_id', (int) $filters['product_id']);
        }
        if (!empty($filters['team_id'])) {
            $builder->where('t.team_id', (int) $filters['team_id']);
        }
        if (!empty($filters['assigned_person_id'])) {
            $builder->where('t.assigned_person_id', (int) $filters['assigned_person_id']);
        }
        if (!empty($filters['customer_id'])) {
            $builder->where('t.customer_id', (int) $filters['customer_id']);
        }
        if (!empty($filters['customer_company_id'])) {
            $builder->where('t.customer_company_id', (int) $filters['customer_company_id']);
        }
        if (!empty($filters['branch_id'])) {
            $builder->where('t.branch_id', (int) $filters['branch_id']);
        }
        if (!empty($filters['priority'])) {
            $builder->where('t.priority', (string) $filters['priority']);
        }
        if (!empty($filters['status'])) {
            $builder->where('t.status', (string) $filters['status']);
        }
        if (!empty($filters['source'])) {
            $builder->where('t.source', (string) $filters['source']);
        }
        if (!empty($filters['source_module']) && $this->db->tableExists('cs_ticket_integrations')) {
            $builder->where(
                'EXISTS (SELECT 1 FROM cs_ticket_integrations i WHERE i.ticket_id = t.id AND i.source_module = '
                . $this->db->escape((string) $filters['source_module'])
                . ')',
                null,
                false
            );
        }
        if (!empty($filters['category'])) {
            $builder->where('t.category', (string) $filters['category']);
        }
        if (!empty($filters['subcategory'])) {
            $builder->where('t.subcategory', (string) $filters['subcategory']);
        }

        return $builder;
    }

    protected function scope(array $filters)
    {
        return isset($filters['scope']) && is_array($filters['scope'])
            ? $filters['scope']
            : array('scope_types' => array(), 'team_ids' => array());
    }

    protected function bucketSql($column, $grain)
    {
        if ($grain === 'hour') {
            return 'DATE_FORMAT(' . $column . ', \'%Y-%m-%d %H:00\')';
        }
        if ($grain === 'week') {
            return 'DATE(DATE_SUB(' . $column . ', INTERVAL WEEKDAY(' . $column . ') DAY))';
        }
        if ($grain === 'month') {
            return 'DATE_FORMAT(' . $column . ', \'%Y-%m-01\')';
        }

        return 'DATE(' . $column . ')';
    }
}
