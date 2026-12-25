<?php

namespace App\Models\CustomerSupport;

use App\Services\CustomerSupport\BrandContext;

/**
 * Build 15 CSAT reporting.
 *
 * Aggregation happens in SQL. Ticket data scope is delegated to the existing
 * TicketModel authorization scope so reports can never widen visibility.
 * Snapshot columns on cs_csat_surveys are used for agent/team/product so
 * later reassignment cannot rewrite history.
 *
 * PHP 7.4.33 compatible.
 */
class CsatReportModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_csat_surveys';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;

    const PAGE_SIZE = 25;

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
        return $this->db->tableExists('cs_csat_surveys')
            && $this->db->tableExists('cs_csat_responses');
    }

    /**
     * CSAT % = satisfied (rating >= happy_min) / submitted responses.
     * Unanswered surveys are excluded from the CSAT denominator.
     */
    public function getOverview(array $filters, array $scopeContext = null, $happyMin = 4)
    {
        if (!$this->isReady()) {
            return $this->emptyOverview();
        }

        $happyMin = max(3, min(5, (int) $happyMin));
        $builder = $this->surveyBuilder($filters, $scopeContext);

        $row = $builder
            ->select(
                'COUNT(s.id) AS survey_count, '
                . 'SUM(CASE WHEN s.status IN (\'SENT\',\'SUBMITTED\',\'EXPIRED\') THEN 1 ELSE 0 END) AS sent_count, '
                . 'SUM(CASE WHEN s.status = \'SUBMITTED\' THEN 1 ELSE 0 END) AS response_count, '
                . 'SUM(CASE WHEN r.rating IS NOT NULL THEN 1 ELSE 0 END) AS rated_count, '
                . 'AVG(r.rating) AS average_rating, '
                . 'SUM(CASE WHEN r.rating >= ' . $happyMin . ' THEN 1 ELSE 0 END) AS satisfied_count, '
                . 'SUM(CASE WHEN r.classification = \'HAPPY\' THEN 1 ELSE 0 END) AS happy_count, '
                . 'SUM(CASE WHEN r.classification = \'NEUTRAL\' THEN 1 ELSE 0 END) AS neutral_count, '
                . 'SUM(CASE WHEN r.classification = \'UNHAPPY\' THEN 1 ELSE 0 END) AS unhappy_count, '
                . 'SUM(CASE WHEN s.follow_up_status IN (\'OPEN\',\'IN_PROGRESS\') THEN 1 ELSE 0 END) AS follow_up_open',
                false
            )
            ->get()
            ->getRowArray();

        $surveyCount = $row && isset($row['survey_count']) ? (int) $row['survey_count'] : 0;
        $sentCount = $row && isset($row['sent_count']) ? (int) $row['sent_count'] : 0;
        $responseCount = $row && isset($row['response_count']) ? (int) $row['response_count'] : 0;
        $ratedCount = $row && isset($row['rated_count']) ? (int) $row['rated_count'] : 0;
        $satisfied = $row && isset($row['satisfied_count']) ? (int) $row['satisfied_count'] : 0;
        $average = $row && $row['average_rating'] !== null ? round((float) $row['average_rating'], 2) : 0;

        $csatPercent = $ratedCount > 0
            ? round(($satisfied / $ratedCount) * 100, 1)
            : 0;
        $responseRate = $sentCount > 0
            ? round(($responseCount / $sentCount) * 100, 1)
            : 0;

        return array(
            'survey_count' => $surveyCount,
            'sent_count' => $sentCount,
            'response_count' => $responseCount,
            'rated_count' => $ratedCount,
            'satisfied_count' => $satisfied,
            'average_rating' => $average,
            'csat_percent' => $csatPercent,
            'response_rate' => $responseRate,
            'happy_count' => $row && isset($row['happy_count']) ? (int) $row['happy_count'] : 0,
            'neutral_count' => $row && isset($row['neutral_count']) ? (int) $row['neutral_count'] : 0,
            'unhappy_count' => $row && isset($row['unhappy_count']) ? (int) $row['unhappy_count'] : 0,
            'follow_up_open' => $row && isset($row['follow_up_open']) ? (int) $row['follow_up_open'] : 0
        );
    }

    public function getRatingDistribution(array $filters, array $scopeContext = null)
    {
        $distribution = array(1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0);

        if (!$this->isReady()) {
            return $distribution;
        }

        $rows = $this->surveyBuilder($filters, $scopeContext)
            ->select('r.rating, COUNT(r.id) AS total', false)
            ->where('r.id IS NOT NULL', null, false)
            ->groupBy('r.rating')
            ->get()
            ->getResultArray();

        foreach ($rows as $row) {
            $rating = (int) $row['rating'];
            if ($rating >= 1 && $rating <= 5) {
                $distribution[$rating] = (int) $row['total'];
            }
        }

        return $distribution;
    }

    public function getTrend(array $filters, array $scopeContext = null, $period = 'daily', $happyMin = 4)
    {
        if (!$this->isReady()) {
            return array();
        }

        $happyMin = max(3, min(5, (int) $happyMin));
        $period = strtolower(trim((string) $period));

        if ($period === 'weekly') {
            $bucket = 'DATE(DATE_SUB(r.submitted_at, INTERVAL WEEKDAY(r.submitted_at) DAY))';
        } elseif ($period === 'monthly') {
            $bucket = 'DATE_FORMAT(r.submitted_at, \'%Y-%m-01\')';
        } else {
            $bucket = 'DATE(r.submitted_at)';
        }

        return $this->surveyBuilder($filters, $scopeContext)
            ->select(
                $bucket . ' AS bucket, '
                . 'COUNT(DISTINCT s.id) AS survey_count, '
                . 'COUNT(r.id) AS response_count, '
                . 'AVG(r.rating) AS average_rating, '
                . 'SUM(CASE WHEN r.rating >= ' . $happyMin . ' THEN 1 ELSE 0 END) AS satisfied_count, '
                . 'SUM(CASE WHEN s.status IN (\'SENT\',\'SUBMITTED\',\'EXPIRED\') THEN 1 ELSE 0 END) AS sent_count',
                false
            )
            ->where('r.submitted_at IS NOT NULL', null, false)
            ->groupBy('bucket')
            ->orderBy('bucket', 'ASC')
            ->limit(90)
            ->get()
            ->getResultArray();
    }

    public function listFeedback(array $filters, array $scopeContext = null, $limit = 25, $offset = 0)
    {
        $limit = max(1, min(100, (int) $limit));
        $offset = max(0, (int) $offset);

        if (!$this->isReady()) {
            return array('rows' => array(), 'total' => 0);
        }

        $countBuilder = $this->surveyBuilder($filters, $scopeContext);
        $total = (int) $countBuilder
            ->where('r.id IS NOT NULL', null, false)
            ->countAllResults();

        $rows = $this->surveyBuilder($filters, $scopeContext)
            ->select(
                's.id AS survey_id, s.ticket_id, s.ticket_number, s.resolution_cycle, '
                . 's.assigned_agent_id, s.team_id, s.product_id, s.customer_id, s.customer_company_id, '
                . 's.follow_up_status, s.follow_up_note, '
                . 'r.rating, r.feedback AS comment, r.classification, r.source, r.submitted_at, '
                . 'c.name AS customer_name, cc.name AS company_name, '
                . 'person.display_name AS agent_name, team.name AS team_name, '
                . 'p.product_name AS product_name',
                false
            )
            ->join('cs_customers c', 'c.id = s.customer_id', 'left')
            ->join('cs_customer_companies cc', 'cc.id = s.customer_company_id', 'left')
            ->join('cs_people person', 'person.id = s.assigned_agent_id', 'left')
            ->join('cs_teams team', 'team.id = s.team_id', 'left')
            ->join('cs_products p', 'p.id = s.product_id', 'left')
            ->where('r.id IS NOT NULL', null, false)
            ->orderBy('r.submitted_at', 'DESC')
            ->limit($limit, $offset)
            ->get()
            ->getResultArray();

        return array(
            'rows' => $rows,
            'total' => $total
        );
    }

    public function groupByDimension($dimension, array $filters, array $scopeContext = null, $happyMin = 4)
    {
        $map = array(
            'agent' => array(
                'id' => 's.assigned_agent_id',
                'label' => 'COALESCE(person.display_name, \'Unassigned\')',
                'join' => array('cs_people person', 'person.id = s.assigned_agent_id', 'left')
            ),
            'team' => array(
                'id' => 's.team_id',
                'label' => 'COALESCE(team.name, \'Unassigned\')',
                'join' => array('cs_teams team', 'team.id = s.team_id', 'left')
            ),
            'product' => array(
                'id' => 's.product_id',
                'label' => 'COALESCE(p.product_name, \'No product\')',
                'join' => array('cs_products p', 'p.id = s.product_id', 'left')
            ),
            'customer' => array(
                'id' => 's.customer_id',
                'label' => 'COALESCE(c.name, \'Unknown customer\')',
                'join' => array('cs_customers c', 'c.id = s.customer_id', 'left')
            ),
            'company' => array(
                'id' => 's.customer_company_id',
                'label' => 'COALESCE(cc.name, \'No company\')',
                'join' => array('cs_customer_companies cc', 'cc.id = s.customer_company_id', 'left')
            )
        );

        if (!isset($map[$dimension]) || !$this->isReady()) {
            return array();
        }

        $happyMin = max(3, min(5, (int) $happyMin));
        $meta = $map[$dimension];
        $builder = $this->surveyBuilder($filters, $scopeContext)
            ->select(
                $meta['id'] . ' AS group_id, '
                . $meta['label'] . ' AS group_label, '
                . 'COUNT(DISTINCT s.id) AS survey_count, '
                . 'SUM(CASE WHEN s.status IN (\'SENT\',\'SUBMITTED\',\'EXPIRED\') THEN 1 ELSE 0 END) AS sent_count, '
                . 'COUNT(r.id) AS response_count, '
                . 'AVG(r.rating) AS average_rating, '
                . 'SUM(CASE WHEN r.rating >= ' . $happyMin . ' THEN 1 ELSE 0 END) AS satisfied_count, '
                . 'SUM(CASE WHEN r.rating = 5 THEN 1 ELSE 0 END) AS star_5, '
                . 'SUM(CASE WHEN r.rating = 4 THEN 1 ELSE 0 END) AS star_4, '
                . 'SUM(CASE WHEN r.rating = 3 THEN 1 ELSE 0 END) AS star_3, '
                . 'SUM(CASE WHEN r.rating = 2 THEN 1 ELSE 0 END) AS star_2, '
                . 'SUM(CASE WHEN r.rating = 1 THEN 1 ELSE 0 END) AS star_1, '
                . 'SUM(CASE WHEN r.classification = \'HAPPY\' THEN 1 ELSE 0 END) AS happy_count, '
                . 'SUM(CASE WHEN r.classification = \'NEUTRAL\' THEN 1 ELSE 0 END) AS neutral_count, '
                . 'SUM(CASE WHEN r.classification = \'UNHAPPY\' THEN 1 ELSE 0 END) AS unhappy_count, '
                . 'MAX(r.submitted_at) AS latest_submitted_at, '
                . 'SUBSTRING_INDEX(GROUP_CONCAT(r.rating ORDER BY r.submitted_at DESC), \',\', 1) AS latest_rating',
                false
            )
            ->join($meta['join'][0], $meta['join'][1], $meta['join'][2])
            ->groupBy($meta['id'], false)
            ->groupBy($meta['label'], false)
            ->orderBy('response_count', 'DESC')
            ->limit(100);

        return $builder->get()->getResultArray();
    }

    public function getAgentPerformance(array $filters, array $scopeContext = null, $happyMin = 4)
    {
        if (!$this->isReady()) {
            return array();
        }

        $happyMin = max(3, min(5, (int) $happyMin));

        $builder = $this->surveyBuilder($filters, $scopeContext)
            ->select(
                's.assigned_agent_id AS group_id, '
                . 'COALESCE(person.display_name, \'Unassigned\') AS group_label, '
                . 'SUBSTRING_INDEX(GROUP_CONCAT(team.name ORDER BY r.submitted_at DESC SEPARATOR \'||\'), \'||\', 1) AS team_name, '
                . 'COUNT(DISTINCT s.id) AS survey_count, '
                . 'SUM(CASE WHEN s.status IN (\'SENT\',\'SUBMITTED\',\'EXPIRED\') THEN 1 ELSE 0 END) AS sent_count, '
                . 'COUNT(r.id) AS response_count, '
                . 'AVG(r.rating) AS average_rating, '
                . 'SUM(CASE WHEN r.rating >= ' . $happyMin . ' THEN 1 ELSE 0 END) AS satisfied_count, '
                . 'SUM(CASE WHEN r.rating = 5 THEN 1 ELSE 0 END) AS star_5, '
                . 'SUM(CASE WHEN r.rating = 4 THEN 1 ELSE 0 END) AS star_4, '
                . 'SUM(CASE WHEN r.rating = 3 THEN 1 ELSE 0 END) AS star_3, '
                . 'SUM(CASE WHEN r.rating = 2 THEN 1 ELSE 0 END) AS star_2, '
                . 'SUM(CASE WHEN r.rating = 1 THEN 1 ELSE 0 END) AS star_1, '
                . 'SUBSTRING_INDEX(GROUP_CONCAT(DISTINCT role.role_name ORDER BY role.role_name SEPARATOR \'||\'), \'||\', 1) AS agent_level',
                false
            )
            ->join('cs_people person', 'person.id = s.assigned_agent_id', 'left')
            ->join('cs_teams team', 'team.id = s.team_id', 'left')
            ->join(
                'cs_team_members m',
                'm.person_id = s.assigned_agent_id AND m.team_id = s.team_id AND m.deleted_at IS NULL',
                'left'
            )
            ->join('cs_roles role', 'role.id = m.role_id', 'left')
            ->where('r.id IS NOT NULL', null, false);

        if (!empty($filters['agent_q'])) {
            $builder->like('person.display_name', (string) $filters['agent_q']);
        }
        if (!empty($filters['agent_level'])) {
            if ($filters['agent_level'] === 'other') {
                $builder->groupStart()
                    ->where('role.role_key IS NULL', null, false)
                    ->orWhereNotIn('role.role_key', array('support_agent', 'support_specialist', 'product_expert'))
                    ->groupEnd();
            } else {
                $builder->where('role.role_key', (string) $filters['agent_level']);
            }
        }

        return $builder
            ->groupBy('s.assigned_agent_id', false)
            ->groupBy('person.display_name', false)
            ->orderBy('response_count', 'DESC')
            ->limit(100)
            ->get()
            ->getResultArray();
    }

    public function getAgentLevelMix(array $filters, array $scopeContext = null)
    {
        if (!$this->isReady()) {
            return array();
        }

        $levelKey = 'COALESCE(role.role_key, \'other\')';
        $rows = $this->surveyBuilder($filters, $scopeContext)
            ->select(
                $levelKey . ' AS level_key, '
                . 'COALESCE(role.role_name, \'Other\') AS level_name, '
                . 'COUNT(r.id) AS response_count',
                false
            )
            ->join(
                'cs_team_members m',
                'm.person_id = s.assigned_agent_id AND m.team_id = s.team_id AND m.deleted_at IS NULL',
                'left'
            )
            ->join('cs_roles role', 'role.id = m.role_id', 'left')
            ->where('r.id IS NOT NULL', null, false)
            ->groupBy($levelKey, false)
            ->groupBy('role.role_name', false)
            ->get()
            ->getResultArray();

        $buckets = array(
            'support_agent' => array('label' => 'Support Agent', 'response_count' => 0),
            'support_specialist' => array('label' => 'Support Specialist', 'response_count' => 0),
            'product_expert' => array('label' => 'Product Expert', 'response_count' => 0),
            'other' => array('label' => 'Other', 'response_count' => 0)
        );
        foreach ($rows as $row) {
            $key = isset($row['level_key']) ? (string) $row['level_key'] : 'other';
            if (!isset($buckets[$key])) {
                $key = 'other';
            }
            $buckets[$key]['response_count'] += (int) $row['response_count'];
        }

        $total = 0;
        foreach ($buckets as $bucket) {
            $total += $bucket['response_count'];
        }
        $out = array();
        foreach ($buckets as $key => $bucket) {
            $out[] = array(
                'key' => $key,
                'label' => $bucket['label'],
                'response_count' => $bucket['response_count'],
                'share_percent' => $total > 0 ? round(($bucket['response_count'] / $total) * 100, 1) : 0
            );
        }

        return $out;
    }

    public function getAgentPeriodRows(array $filters, array $scopeContext = null, $period = 'daily', $happyMin = 4)
    {
        if (!$this->isReady()) {
            return array();
        }

        $happyMin = max(3, min(5, (int) $happyMin));
        $period = strtolower(trim((string) $period));
        if ($period === 'weekly') {
            $bucket = 'DATE(DATE_SUB(r.submitted_at, INTERVAL WEEKDAY(r.submitted_at) DAY))';
        } elseif ($period === 'monthly') {
            $bucket = 'DATE_FORMAT(r.submitted_at, \'%Y-%m-01\')';
        } else {
            $bucket = 'DATE(r.submitted_at)';
        }

        $builder = $this->surveyBuilder($filters, $scopeContext)
            ->select(
                $bucket . ' AS bucket, '
                . 's.assigned_agent_id AS group_id, '
                . 'COUNT(r.id) AS response_count, '
                . 'SUM(CASE WHEN r.rating >= ' . $happyMin . ' THEN 1 ELSE 0 END) AS satisfied_count',
                false
            )
            ->join('cs_people person', 'person.id = s.assigned_agent_id', 'left')
            ->where('r.id IS NOT NULL', null, false)
            ->where('r.submitted_at IS NOT NULL', null, false)
            ->where('s.assigned_agent_id IS NOT NULL', null, false);

        if (!empty($filters['agent_q'])) {
            $builder->like('person.display_name', (string) $filters['agent_q']);
        }

        return $builder
            ->groupBy($bucket, false)
            ->groupBy('s.assigned_agent_id', false)
            ->orderBy('bucket', 'ASC')
            ->limit(800)
            ->get()
            ->getResultArray();
    }

    public function getTeamPeriodRows(array $filters, array $scopeContext = null, $period = 'daily', $happyMin = 4)
    {
        if (!$this->isReady()) {
            return array();
        }

        $happyMin = max(3, min(5, (int) $happyMin));
        $period = strtolower(trim((string) $period));
        if ($period === 'weekly') {
            $bucket = 'DATE(DATE_SUB(r.submitted_at, INTERVAL WEEKDAY(r.submitted_at) DAY))';
        } elseif ($period === 'monthly') {
            $bucket = 'DATE_FORMAT(r.submitted_at, \'%Y-%m-01\')';
        } else {
            $bucket = 'DATE(r.submitted_at)';
        }

        return $this->surveyBuilder($filters, $scopeContext)
            ->select(
                $bucket . ' AS bucket, '
                . 's.team_id AS group_id, '
                . 'COUNT(r.id) AS response_count, '
                . 'SUM(CASE WHEN r.rating >= ' . $happyMin . ' THEN 1 ELSE 0 END) AS satisfied_count',
                false
            )
            ->where('r.id IS NOT NULL', null, false)
            ->where('r.submitted_at IS NOT NULL', null, false)
            ->where('s.team_id IS NOT NULL', null, false)
            ->groupBy($bucket, false)
            ->groupBy('s.team_id', false)
            ->orderBy('bucket', 'ASC')
            ->limit(800)
            ->get()
            ->getResultArray();
    }

    public function findTeamIdsByName($query)
    {
        $query = trim((string) $query);
        if ($query === '' || !$this->db->tableExists('cs_teams')) {
            return array();
        }

        $rows = $this->db->table('cs_teams')
            ->select('id')
            ->where('workspace_id', $this->brandId())
            ->where('deleted_at IS NULL', null, false)
            ->like('name', $query)
            ->limit(100)
            ->get()
            ->getResultArray();

        $ids = array();
        foreach ($rows as $row) {
            $ids[] = (int) $row['id'];
        }

        return $ids;
    }

    public function listTeamFeedbackSnippets(array $filters, array $scopeContext = null)
    {
        if (!$this->isReady()) {
            return array();
        }

        $rows = $this->surveyBuilder($filters, $scopeContext)
            ->select('s.team_id, s.ticket_number, r.rating, r.feedback', false)
            ->where('r.id IS NOT NULL', null, false)
            ->where('s.team_id IS NOT NULL', null, false)
            ->orderBy('r.submitted_at', 'DESC')
            ->limit(120)
            ->get()
            ->getResultArray();

        $map = array();
        foreach ($rows as $row) {
            $teamId = (int) $row['team_id'];
            if (!isset($map[$teamId])) {
                $map[$teamId] = array();
            }
            if (count($map[$teamId]) >= 3) {
                continue;
            }
            $comment = trim((string) $row['feedback']);
            if (function_exists('mb_strimwidth')) {
                $comment = mb_strimwidth($comment, 0, 80, '…');
            } elseif (strlen($comment) > 80) {
                $comment = substr($comment, 0, 80) . '…';
            }
            $map[$teamId][] = (string) $row['ticket_number'] . ' · ' . (int) $row['rating'] . ' star'
                . ($comment !== '' ? ' · ' . $comment : '');
        }

        return $map;
    }

    public function countResolvedByTeam(array $filters, array $scopeContext = null)
    {
        if (!$this->isReady()) {
            return array();
        }

        $builder = $this->db->table('cs_csat_surveys s')
            ->select('s.team_id AS group_id, COUNT(DISTINCT s.ticket_id) AS resolved_count', false)
            ->join('cs_tickets t', 't.id = s.ticket_id', 'inner')
            ->where('t.deleted_at IS NULL', null, false)
            ->where('t.workspace_id', $this->brandId())
            ->where('s.workspace_id', $this->brandId())
            ->where('s.status !=', 'CANCELLED')
            ->where('s.team_id IS NOT NULL', null, false)
            ->where('t.resolved_at IS NOT NULL', null, false);

        $this->ticketModel->applyReportTicketScope($builder, $scopeContext, 't');

        if (!empty($filters['branch_id'])) {
            $builder->where('t.branch_id', (int) $filters['branch_id']);
        }
        if (!empty($filters['team_id'])) {
            $builder->where('s.team_id', (int) $filters['team_id']);
        }
        if (!empty($filters['team_ids']) && is_array($filters['team_ids'])) {
            if (empty($filters['team_ids'])) {
                $builder->where('s.id', 0);
            } else {
                $builder->whereIn('s.team_id', $filters['team_ids']);
            }
        }
        if (!empty($filters['date_from'])) {
            $builder->where('t.resolved_at >=', $filters['date_from'] . ' 00:00:00');
        }
        if (!empty($filters['date_to'])) {
            $builder->where('t.resolved_at <=', $filters['date_to'] . ' 23:59:59');
        }

        $rows = $builder
            ->groupBy('s.team_id', false)
            ->get()
            ->getResultArray();

        $map = array();
        foreach ($rows as $row) {
            $map[(int) $row['group_id']] = (int) $row['resolved_count'];
        }

        return $map;
    }

    public function listTeamContributors(array $filters, array $scopeContext = null)
    {
        if (!$this->isReady()) {
            return array();
        }

        $rows = $this->surveyBuilder($filters, $scopeContext)
            ->select(
                's.team_id AS team_id, '
                . 'COALESCE(person.display_name, \'Unassigned\') AS agent_name, '
                . 'COUNT(r.id) AS response_count',
                false
            )
            ->join('cs_people person', 'person.id = s.assigned_agent_id', 'left')
            ->where('r.id IS NOT NULL', null, false)
            ->where('s.team_id IS NOT NULL', null, false)
            ->groupBy('s.team_id', false)
            ->groupBy('person.display_name', false)
            ->orderBy('response_count', 'DESC')
            ->limit(400)
            ->get()
            ->getResultArray();

        $map = array();
        foreach ($rows as $row) {
            $teamId = (int) $row['team_id'];
            if (!isset($map[$teamId])) {
                $map[$teamId] = array();
            }
            if (count($map[$teamId]) >= 8) {
                continue;
            }
            $map[$teamId][] = $row['agent_name'] . ' (' . (int) $row['response_count'] . ')';
        }

        return $map;
    }

    public function countActiveAgents()
    {
        if (!$this->db->tableExists('cs_team_members')) {
            return 0;
        }

        $row = $this->db->table('cs_team_members')
            ->select('COUNT(DISTINCT person_id) AS total', false)
            ->where('workspace_id', $this->brandId())
            ->where('deleted_at IS NULL', null, false)
            ->where('status !=', 'Inactive')
            ->get()
            ->getRowArray();

        return $row && isset($row['total']) ? (int) $row['total'] : 0;
    }

    public function countResolvedByAgent(array $filters, array $scopeContext = null)
    {
        if (!$this->isReady()) {
            return array();
        }

        $builder = $this->db->table('cs_csat_surveys s')
            ->select('s.assigned_agent_id AS group_id, COUNT(DISTINCT s.ticket_id) AS resolved_count', false)
            ->join('cs_tickets t', 't.id = s.ticket_id', 'inner')
            ->where('t.deleted_at IS NULL', null, false)
            ->where('t.workspace_id', $this->brandId())
            ->where('s.workspace_id', $this->brandId())
            ->where('s.status !=', 'CANCELLED')
            ->where('s.assigned_agent_id IS NOT NULL', null, false)
            ->where('t.resolved_at IS NOT NULL', null, false);

        $this->ticketModel->applyReportTicketScope($builder, $scopeContext, 't');

        if (!empty($filters['branch_id'])) {
            $builder->where('t.branch_id', (int) $filters['branch_id']);
        }
        if (!empty($filters['team_id'])) {
            $builder->where('s.team_id', (int) $filters['team_id']);
        }
        if (!empty($filters['date_from'])) {
            $builder->where('t.resolved_at >=', $filters['date_from'] . ' 00:00:00');
        }
        if (!empty($filters['date_to'])) {
            $builder->where('t.resolved_at <=', $filters['date_to'] . ' 23:59:59');
        }

        $rows = $builder
            ->groupBy('s.assigned_agent_id', false)
            ->get()
            ->getResultArray();

        $map = array();
        foreach ($rows as $row) {
            $map[(int) $row['group_id']] = (int) $row['resolved_count'];
        }

        return $map;
    }

    public function getChannelMix(array $filters, array $scopeContext = null, $happyMin = 4)
    {
        if (!$this->isReady()) {
            return array();
        }

        $happyMin = max(3, min(5, (int) $happyMin));
        $sourceExpr = 'COALESCE(NULLIF(t.source, \'\'), \'Unknown\')';
        $rows = $this->surveyBuilder($filters, $scopeContext)
            ->select(
                $sourceExpr . ' AS source_name, '
                . 'COUNT(r.id) AS response_count, '
                . 'SUM(CASE WHEN r.rating >= ' . $happyMin . ' THEN 1 ELSE 0 END) AS satisfied_count',
                false
            )
            ->where('r.id IS NOT NULL', null, false)
            ->groupBy($sourceExpr, false)
            ->orderBy('response_count', 'DESC')
            ->get()
            ->getResultArray();

        $total = 0;
        foreach ($rows as $row) {
            $total += (int) $row['response_count'];
        }

        $out = array();
        foreach ($rows as $row) {
            $count = (int) $row['response_count'];
            $out[] = array(
                'source' => (string) $row['source_name'],
                'response_count' => $count,
                'satisfied_count' => (int) $row['satisfied_count'],
                'share_percent' => $total > 0 ? round(($count / $total) * 100, 1) : 0
            );
        }

        return $out;
    }

    public function weeklySparklines($column, array $filters, array $scopeContext = null, $happyMin = 4)
    {
        $allowed = array('s.team_id', 's.assigned_agent_id');
        if (!in_array($column, $allowed, true) || !$this->isReady()) {
            return array();
        }

        $happyMin = max(3, min(5, (int) $happyMin));
        $bucket = 'DATE(DATE_SUB(r.submitted_at, INTERVAL WEEKDAY(r.submitted_at) DAY))';
        $rows = $this->surveyBuilder($filters, $scopeContext)
            ->select(
                $column . ' AS group_id, '
                . $bucket . ' AS bucket, '
                . 'COUNT(r.id) AS response_count, '
                . 'SUM(CASE WHEN r.rating >= ' . $happyMin . ' THEN 1 ELSE 0 END) AS satisfied_count',
                false
            )
            ->where('r.id IS NOT NULL', null, false)
            ->where($column . ' IS NOT NULL', null, false)
            ->groupBy($column, false)
            ->groupBy($bucket, false)
            ->orderBy('bucket', 'ASC')
            ->limit(800)
            ->get()
            ->getResultArray();

        $map = array();
        foreach ($rows as $row) {
            $id = (int) $row['group_id'];
            $responses = (int) $row['response_count'];
            if ($id <= 0 || $responses <= 0) {
                continue;
            }
            if (!isset($map[$id])) {
                $map[$id] = array();
            }
            $map[$id][] = round((((int) $row['satisfied_count']) / $responses) * 100, 1);
        }

        return $map;
    }

    public function countResolvedTickets(array $filters, array $scopeContext = null)
    {
        if (!$this->db->tableExists('cs_tickets')) {
            return 0;
        }

        $builder = $this->db->table('cs_tickets t')
            ->where('t.deleted_at IS NULL', null, false)
            ->where('t.workspace_id', $this->brandId())
            ->where('t.resolved_at IS NOT NULL', null, false);

        $this->ticketModel->applyReportTicketScope($builder, $scopeContext, 't');

        if (!empty($filters['branch_id'])) {
            $builder->where('t.branch_id', (int) $filters['branch_id']);
        }
        if (!empty($filters['team_id'])) {
            $builder->where('t.team_id', (int) $filters['team_id']);
        }
        if (!empty($filters['date_from'])) {
            $builder->where('t.resolved_at >=', $filters['date_from'] . ' 00:00:00');
        }
        if (!empty($filters['date_to'])) {
            $builder->where('t.resolved_at <=', $filters['date_to'] . ' 23:59:59');
        }

        return (int) $builder->countAllResults();
    }

    public function listLowFollowUp(array $filters, array $scopeContext = null, $limit = 15)
    {
        $limit = max(1, min(50, (int) $limit));

        if (!$this->isReady()) {
            return array();
        }

        $filters['follow_up'] = 'open';

        $result = $this->listFeedback($filters, $scopeContext, $limit, 0);

        return $result['rows'];
    }

    /**
     * Shared builder: brand boundary + existing ticket RBAC scope + CSAT filters.
     * Snapshot columns on the survey are used for agent/team/product filters so
     * historical reports stay correct after later reassignment.
     */
    protected function surveyBuilder(array $filters, array $scopeContext = null)
    {
        $builder = $this->db->table('cs_csat_surveys s')
            ->join('cs_tickets t', 't.id = s.ticket_id', 'inner')
            ->join('cs_csat_responses r', 'r.survey_id = s.id', 'left')
            ->where('t.deleted_at IS NULL', null, false)
            ->where('t.workspace_id', $this->brandId())
            ->where('s.workspace_id', $this->brandId());

        $this->ticketModel->applyReportTicketScope($builder, $scopeContext, 't');

        if (!empty($filters['branch_id'])) {
            $builder->where('t.branch_id', (int) $filters['branch_id']);
        }

        if (!empty($filters['date_from'])) {
            $from = $this->db->escape((string) $filters['date_from'] . ' 00:00:00');
            $builder->where('COALESCE(r.submitted_at, s.created_at) >= ' . $from, null, false);
        }

        if (!empty($filters['date_to'])) {
            $to = $this->db->escape((string) $filters['date_to'] . ' 23:59:59');
            $builder->where('COALESCE(r.submitted_at, s.created_at) <= ' . $to, null, false);
        }

        if (!empty($filters['rating'])) {
            $builder->where('r.rating', (int) $filters['rating']);
        }

        if (!empty($filters['classification'])) {
            $builder->where('r.classification', strtoupper((string) $filters['classification']));
        }

        if (!empty($filters['assigned_agent_id'])) {
            $builder->where('s.assigned_agent_id', (int) $filters['assigned_agent_id']);
        }

        if (!empty($filters['team_id'])) {
            $builder->where('s.team_id', (int) $filters['team_id']);
        }

        if (!empty($filters['require_team'])) {
            $builder->where('s.team_id IS NOT NULL', null, false);
        }

        if (isset($filters['team_ids']) && is_array($filters['team_ids'])) {
            if (empty($filters['team_ids'])) {
                $builder->where('s.id', 0);
            } else {
                $builder->whereIn('s.team_id', array_map('intval', $filters['team_ids']));
            }
        }

        if (!empty($filters['product_id'])) {
            $builder->where('s.product_id', (int) $filters['product_id']);
        }

        if (!empty($filters['customer_company_id'])) {
            $builder->where('s.customer_company_id', (int) $filters['customer_company_id']);
        }

        if (!empty($filters['customer_id'])) {
            $builder->where('s.customer_id', (int) $filters['customer_id']);
        }

        if (!empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $builder->groupStart()
                ->like('s.ticket_number', $search)
                ->orLike('r.feedback', $search)
                ->groupEnd();
        }

        if (!empty($filters['follow_up']) && $filters['follow_up'] === 'open') {
            $builder->whereIn('s.follow_up_status', array('OPEN', 'IN_PROGRESS'));
        }

        return $builder;
    }

    protected function emptyOverview()
    {
        return array(
            'survey_count' => 0,
            'sent_count' => 0,
            'response_count' => 0,
            'rated_count' => 0,
            'satisfied_count' => 0,
            'average_rating' => 0,
            'csat_percent' => 0,
            'response_rate' => 0,
            'happy_count' => 0,
            'neutral_count' => 0,
            'unhappy_count' => 0,
            'follow_up_open' => 0
        );
    }
}
