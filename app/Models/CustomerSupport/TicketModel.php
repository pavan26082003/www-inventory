<?php

namespace App\Models\CustomerSupport;

use App\Services\CustomerSupport\BrandContext;

/**
 * TicketModel
 *
 * Uses the existing customer_support.cs_tickets schema.
 *
 * Ticket isolation:
 *     cs_tickets.workspace_id
 *
 * Customer/company isolation:
 *     current Customer Support tenant
 *
 * Assignment persistence:
 *     cs_tickets.team_id
 *     cs_tickets.assigned_person_id
 *
 * PHP 7.4.33 compatible.
 */
class TicketModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_tickets';

    protected $primaryKey = 'id';

    protected $returnType = 'array';

    protected $allowedFields = array(
        'brand_id',
        'branch_id',
        'legacy_branch_id',
        'canonical_branch_id',
        'customer_branch_id',
        'workspace_id',

        'ticket_number',

        'subject',
        'description',

        'customer_company_id',
        'customer_id',
        'contact_id',
        'product_id',

        'team_id',
        'assigned_person_id',

        'status',
        'priority',
        'source',

        'category',
        'subcategory',

        'sla_policy_id',

        'first_response_at',
        'first_response_due_at',
        'resolution_due_at',
        'resolved_at',
        'closed_at',

        'created_by_id',
        'updated_by_id'
    );

    protected $useSoftDeletes = true;

    protected $deletedField = 'deleted_at';
    public function __construct()
    {
        parent::__construct();
    }


    /**
     * Check whether the ticket table exists.
     */
    public function isTableReady()
    {
        return $this->db->tableExists(
            $this->table
        );
    }


    /**
     * Current Customer Support brand (legacy dual-write / session key).
     * Prefer requireWorkspaceId() for query scope after Build 51.
     */
    protected function requireBrandId()
    {
        $brandId =
            BrandContext::current()->getBrandId();

        if (!$brandId) {

            throw new \RuntimeException(
                'No Customer Support brand is currently selected.'
            );
        }

        return (int) $brandId;
    }


    /**
     * Public current-brand helper (legacy support_brand_id).
     */
    public function getCurrentBrandId()
    {
        $brandId =
            BrandContext::current()->getBrandId();

        return $brandId
            ? (int) $brandId
            : null;
    }

    /**
     * Public current workspace helper.
     *
     * @return int|null
     */
    public function getCurrentWorkspaceId()
    {
        $workspaceId = (int) BrandContext::current()->getWorkspaceId();

        return $workspaceId > 0 ? $workspaceId : null;
    }


    /**
     * Apply ticket ownership boundary (workspace_id — Build 51).
     */
    protected function applyTicketScope(
        $builder,
        $alias = 't'
    ) {
        $builder->where(
            $alias . '.workspace_id',
            $this->requireWorkspaceId()
        );

        $builder->where(
            $alias . '.deleted_at',
            null
        );

        return $builder;
    }


    /**
     * Public wrapper so reporting models reuse the exact same RBAC ticket
     * data scope instead of re-implementing it. Build 13 SLA reports call
     * this to guarantee they can never widen ticket visibility.
     */
    public function applyReportTicketScope(
        $builder,
        array $scopeContext = null,
        $alias = 't'
    ) {
        return $this->applyAuthorizationTicketScope(
            $builder,
            $scopeContext,
            $alias
        );
    }


    /**
     * Apply RBAC ticket data scope after the normal brand boundary.
     *
     * Supported scope context:
     * - unrestricted_brand
     * - person_id
     * - factor_user_id
     * - team_ids
     * - scope_types
     */
    protected function applyAuthorizationTicketScope(
        $builder,
        array $scopeContext = null,
        $alias = 't'
    ) {
        if ($scopeContext === null) {
            return $builder;
        }

        if (!empty($scopeContext['unrestricted_brand'])) {
            return $builder;
        }

        $scopeTypes = isset($scopeContext['scope_types']) && is_array($scopeContext['scope_types'])
            ? array_map('strtoupper', $scopeContext['scope_types'])
            : array();

        $personId = isset($scopeContext['person_id'])
            ? (int) $scopeContext['person_id']
            : 0;

        $factorUserId = isset($scopeContext['factor_user_id'])
            ? trim((string) $scopeContext['factor_user_id'])
            : '';

        $teamIds = isset($scopeContext['team_ids']) && is_array($scopeContext['team_ids'])
            ? array_values(array_unique(array_filter(array_map('intval', $scopeContext['team_ids']))))
            : array();

        $conditionCount = 0;

        $builder->groupStart();

        if (
            in_array('ASSIGNED', $scopeTypes, true)
            && $personId > 0
        ) {
            $builder->where(
                $alias . '.assigned_person_id',
                $personId
            );
            $conditionCount++;
        }

        if (
            in_array('OWN', $scopeTypes, true)
            && $factorUserId !== ''
        ) {
            if ($conditionCount > 0) {
                $builder->orWhere(
                    $alias . '.created_by_id',
                    $factorUserId
                );
            } else {
                $builder->where(
                    $alias . '.created_by_id',
                    $factorUserId
                );
            }
            $conditionCount++;
        }

        if (!empty($teamIds)) {
            if ($conditionCount > 0) {
                $builder->orWhereIn(
                    $alias . '.team_id',
                    $teamIds
                );
            } else {
                $builder->whereIn(
                    $alias . '.team_id',
                    $teamIds
                );
            }
            $conditionCount++;
        }

        if ($conditionCount === 0) {
            $builder->where('1 = 0', null, false);
        }

        $builder->groupEnd();

        return $builder;
    }


    /**
     * Shared Ticket Query.
     */
    protected function ticketQueryBuilder()
    {
        $brandId =
            $this->requireBrandId();


        $builder =
            $this->db->table(
                'cs_tickets t'
            );


        $builder->select(
            '
            t.id AS internal_id,

            t.ticket_number,

            t.workspace_id,
            t.branch_id,
            t.customer_branch_id,
            t.workspace_id,

            t.customer_id,
            t.requester_factor_user_id,
            t.customer_company_id,
            t.contact_id,
            t.product_id,

            t.subject,
            t.description,

            t.priority,
            t.status,
            t.source,

            t.sla_policy_id,
            t.first_response_at,
            t.first_response_due_at,
            t.resolution_due_at,

            t.resolved_at,
            t.closed_at,

            t.team_id,
            team.name AS team_name,

            t.assigned_person_id,
            person.display_name AS agent_name,

            t.category,
            t.subcategory,

            t.created_by_id,
            t.updated_by_id,

            t.created_at,
            t.updated_at,

            c.name AS customer_name,
            c.email AS customer_email,

            cc.name AS company_name,
            cc.factor_brand_id AS company_factor_brand_id,

            p.product_name AS product_name,
            p.product_code AS product_code
            ',
            false
        );


        /*
         * Customer belongs to current tenant.
         */
        $builder->join(
            'cs_customers c',
            'c.id = t.customer_id '
            . 'AND c.workspace_id = '
            . (int) $brandId
            . ' '
            . 'AND c.deleted_at IS NULL',
            'left'
        );


        /*
         * Customer Company.
         */
        $builder->join(
            'cs_customer_companies cc',
            'cc.id = t.customer_company_id '
            . 'AND cc.workspace_id = '
            . (int) $brandId
            . ' '
            . 'AND cc.deleted_at IS NULL',
            'left'
        );


        /*
         * Product can be:
         *
         * - current brand product
         * - global NULL-brand product
         */
        $builder->join(
            'cs_products p',
            'p.id = t.product_id '
            . 'AND p.deleted_at IS NULL '
            . 'AND ('
            . 'p.workspace_id = '
            . (int) $brandId
            . ' OR p.workspace_id IS NULL'
            . ')',
            'left'
        );


        /*
         * Persisted team.
         */
        $builder->join(
            'cs_teams team',
            'team.id = t.team_id '
            . 'AND team.deleted_at IS NULL',
            'left'
        );


        /*
         * Persisted assigned person.
         */
        $builder->join(
            'cs_people person',
            'person.id = t.assigned_person_id '
            . 'AND person.deleted_at IS NULL',
            'left'
        );


        $this->applyTicketScope(
            $builder,
            't'
        );


        return $builder;
    }


    /**
     * Get Tickets.
     */
    public function getTenantTickets(
        $limit = null,
        $offset = 0,
        array $scopeContext = null
    ) {
        if (!$this->isTableReady()) {

            return array();
        }


        $builder =
            $this->ticketQueryBuilder();


        $this->applyAuthorizationTicketScope(
            $builder,
            $scopeContext,
            't'
        );


        if ($limit !== null) {

            $builder->limit(
                (int) $limit,
                (int) $offset
            );
        }


        return $builder
            ->orderBy(
                't.updated_at',
                'DESC'
            )
            ->orderBy(
                't.id',
                'DESC'
            )
            ->get()
            ->getResultArray();
    }


    /**
     * Authorized ticket list with SQL filters and pagination.
     *
     * @param array|null $scopeContext
     * @param array $filters
     * @param int $limit
     * @param int $offset
     * @return array
     */
    public function listScopedTickets(
        array $scopeContext = null,
        array $filters = array(),
        $limit = 25,
        $offset = 0
    ) {
        if (!$this->isTableReady()) {
            return array();
        }

        $builder = $this->ticketQueryBuilder();
        $this->applyAuthorizationTicketScope($builder, $scopeContext, 't');
        $this->applyTicketListFilters($builder, $filters);
        $this->applyTicketListSort($builder, $filters);

        $limit = (int) $limit;
        if ($limit > 0) {
            $builder->limit($limit, max(0, (int) $offset));
        }

        return $builder->get()->getResultArray();
    }


    /**
     * @param array|null $scopeContext
     * @param array $filters
     * @return int
     */
    public function countScopedTickets(
        array $scopeContext = null,
        array $filters = array()
    ) {
        if (!$this->isTableReady()) {
            return 0;
        }

        $builder = $this->db->table('cs_tickets t');
        $this->applyTicketScope($builder, 't');
        $this->applyAuthorizationTicketScope($builder, $scopeContext, 't');
        $this->applyTicketListJoins($builder);
        $this->applyTicketListFilters($builder, $filters);

        return (int) $builder->countAllResults();
    }


    /**
     * Status totals for the current filters, ignoring the status tab itself.
     *
     * @param array|null $scopeContext
     * @param array $filters
     * @return array
     */
    public function countScopedStatuses(
        array $scopeContext = null,
        array $filters = array()
    ) {
        $counts = array(
            'All' => 0,
            'New' => 0,
            'Open' => 0,
            'In Progress' => 0,
            'Pending Customer' => 0,
            'Resolved' => 0,
            'Closed' => 0
        );

        if (!$this->isTableReady()) {
            return $counts;
        }

        $filters['status'] = '';
        $builder = $this->db->table('cs_tickets t');
        $builder->select('t.status, COUNT(*) AS total', false);
        $this->applyTicketScope($builder, 't');
        $this->applyAuthorizationTicketScope($builder, $scopeContext, 't');
        $this->applyTicketListJoins($builder);
        $this->applyTicketListFilters($builder, $filters);
        $builder->groupBy('t.status');

        foreach ($builder->get()->getResultArray() as $row) {
            $status = isset($row['status']) ? trim((string) $row['status']) : '';
            $total = isset($row['total']) ? (int) $row['total'] : 0;
            $counts['All'] += $total;
            if (isset($counts[$status])) {
                $counts[$status] += $total;
            }
        }

        return $counts;
    }


    /**
     * Distinct non-empty values for queue filters. Not limited to one page.
     *
     * @param array|null $scopeContext
     * @param string $kind
     * @param int|null $branchId
     * @return array
     */
    public function distinctScopedValues(
        array $scopeContext = null,
        $kind = 'product',
        $branchId = null
    ) {
        if (!$this->isTableReady()) {
            return array();
        }

        $column = 'p.product_name';
        if ($kind === 'team') {
            $column = 'team.name';
        } elseif ($kind === 'agent') {
            $column = 'person.display_name';
        }

        $builder = $this->db->table('cs_tickets t');
        $builder->select('DISTINCT ' . $column . ' AS value', false);
        $this->applyTicketScope($builder, 't');
        $this->applyAuthorizationTicketScope($builder, $scopeContext, 't');
        $this->applyTicketListJoins($builder);
        if ($branchId !== null && trim((string) $branchId) !== '' && trim((string) $branchId) !== '0') {
            \App\Services\CustomerSupport\OrganizationId::applyBranchEquals(
                $builder,
                't',
                $branchId,
                $this->db,
                $this->table
            );
        }
        $builder->where($column . ' IS NOT NULL', null, false);
        $builder->where($column . " <> ''", null, false);
        $builder->orderBy('value', 'ASC');

        $values = array();
        foreach ($builder->get()->getResultArray() as $row) {
            $value = isset($row['value']) ? trim((string) $row['value']) : '';
            if ($value !== '') {
                $values[] = $value;
            }
        }

        return $values;
    }


    /**
     * Dashboard counts for the same authorized ticket scope as the queue.
     *
     * @param array|null $scopeContext
     * @param int|null $branchId
     * @return array
     */
    public function dashboardAggregates(
        array $scopeContext = null,
        $branchId = null
    ) {
        $empty = array(
            'total_tickets' => 0,
            'new_tickets' => 0,
            'open_tickets' => 0,
            'pending_assignment' => 0,
            'resolved_tickets' => 0,
            'sla_breached' => 0
        );

        if (!$this->isTableReady()) {
            return array(
                'summary' => $empty,
                'teams' => array()
            );
        }

        $openList = "'Open','In Progress','Pending Customer'";
        $doneList = "'Resolved','Closed'";
        $builder = $this->db->table('cs_tickets t');
        $builder->select(
            'COUNT(*) AS total_tickets,'
            . " SUM(CASE WHEN t.status = 'New' THEN 1 ELSE 0 END) AS new_tickets,"
            . ' SUM(CASE WHEN t.status IN (' . $openList . ') THEN 1 ELSE 0 END) AS open_tickets,'
            . ' SUM(CASE WHEN t.status IN (' . $doneList . ') THEN 1 ELSE 0 END) AS resolved_tickets,'
            . ' SUM(CASE WHEN t.status NOT IN (' . $doneList . ')'
            . ' AND (t.team_id IS NULL OR t.team_id = 0 OR t.assigned_person_id IS NULL OR t.assigned_person_id = 0)'
            . ' THEN 1 ELSE 0 END) AS pending_assignment',
            false
        );
        $this->applyTicketScope($builder, 't');
        $this->applyAuthorizationTicketScope($builder, $scopeContext, 't');
        if ($branchId !== null && trim((string) $branchId) !== '' && trim((string) $branchId) !== '0') {
            \App\Services\CustomerSupport\OrganizationId::applyBranchEquals(
                $builder,
                't',
                $branchId,
                $this->db,
                $this->table
            );
        }
        $summaryRow = $builder->get()->getRowArray();
        $summary = $empty;
        if (is_array($summaryRow)) {
            foreach ($empty as $key => $ignored) {
                if ($key === 'sla_breached') {
                    continue;
                }
                $summary[$key] = isset($summaryRow[$key]) ? (int) $summaryRow[$key] : 0;
            }
        }

        if ($this->db->tableExists('cs_ticket_sla')) {
            $sla = $this->db->table('cs_tickets t');
            $sla->select('COUNT(DISTINCT t.id) AS total', false);
            $sla->join('cs_ticket_sla s', 's.ticket_id = t.id', 'inner');
            $this->applyTicketScope($sla, 't');
            $this->applyAuthorizationTicketScope($sla, $scopeContext, 't');
            if ($branchId !== null && trim((string) $branchId) !== '' && trim((string) $branchId) !== '0') {
                \App\Services\CustomerSupport\OrganizationId::applyBranchEquals(
                    $sla,
                    't',
                    $branchId,
                    $this->db,
                    $this->table
                );
            }
            $sla->groupStart()
                ->where('s.first_response_breached', 1)
                ->orWhere('s.resolution_breached', 1)
                ->groupEnd();
            $slaRow = $sla->get()->getRowArray();
            $summary['sla_breached'] = $slaRow && isset($slaRow['total']) ? (int) $slaRow['total'] : 0;
        }

        $teams = $this->db->table('cs_tickets t');
        $teams->select(
            'team.name AS name,'
            . ' COUNT(*) AS tickets,'
            . ' SUM(CASE WHEN t.status NOT IN (' . $doneList . ') THEN 1 ELSE 0 END) AS open_count,'
            . " SUM(CASE WHEN t.status = 'Pending Customer' THEN 1 ELSE 0 END) AS pending_count,"
            . ' COUNT(DISTINCT CASE WHEN t.assigned_person_id IS NULL OR t.assigned_person_id = 0 THEN NULL ELSE t.assigned_person_id END) AS agents',
            false
        );
        $teams->join(
            'cs_teams team',
            'team.id = t.team_id AND team.deleted_at IS NULL',
            'inner'
        );
        $this->applyTicketScope($teams, 't');
        $this->applyAuthorizationTicketScope($teams, $scopeContext, 't');
        if ($branchId !== null && trim((string) $branchId) !== '' && trim((string) $branchId) !== '0') {
            \App\Services\CustomerSupport\OrganizationId::applyBranchEquals(
                $teams,
                't',
                $branchId,
                $this->db,
                $this->table
            );
        }
        $teams->where('team.name IS NOT NULL', null, false);
        $teams->where("team.name <> ''", null, false);
        $teams->groupBy('team.id, team.name');
        $teams->orderBy('open_count', 'DESC');
        $teams->orderBy('team.name', 'ASC');

        return array(
            'summary' => $summary,
            'teams' => $teams->get()->getResultArray()
        );
    }


    /**
     * Scoped dashboard aggregates for the owner view.
     * Time bounds filter created_at. Status counts are current status.
     *
     * @param array|null $scopeContext
     * @param int|null $branchId
     * @param array $filters
     * @return array
     */
    public function dashboardBoard(
        array $scopeContext = null,
        $branchId = null,
        array $filters = array()
    ) {
        $emptySummary = array(
            'total_tickets' => 0,
            'new_tickets' => 0,
            'open_tickets' => 0,
            'pending_assignment' => 0,
            'resolved_tickets' => 0,
            'sla_breached' => 0,
            'sla_breached_historical' => 0
        );
        $emptyPerformance = array(
            'first_response_seconds' => null,
            'first_response_samples' => 0,
            'resolution_seconds' => null,
            'resolution_samples' => 0
        );

        if (!$this->isTableReady()) {
            return array(
                'summary' => $emptySummary,
                'performance' => $emptyPerformance,
                'source_status' => array(),
                'source_unassigned' => array(),
                'trend' => array(),
                'teams' => array(),
                'active_agents' => 0,
                'sla_alerts' => array(),
                'sources' => array()
            );
        }

        $listFilters = $filters;
        if ($branchId !== null && trim((string) $branchId) !== '' && trim((string) $branchId) !== '0') {
            $listFilters['branch_id'] = $branchId;
        }

        $doneList = "'Resolved','Closed'";
        $summary = $this->dashboardSummaryCounts($scopeContext, $branchId, $filters);

        if ($this->db->tableExists('cs_ticket_sla')) {

            $perf = $this->db->table('cs_tickets t');
            $perf->join('cs_ticket_sla s', 's.ticket_id = t.id', 'left');
            $perf->select(
                'AVG(CASE WHEN s.first_response_at IS NOT NULL AND s.first_response_at >= t.created_at'
                . ' THEN TIMESTAMPDIFF(SECOND, t.created_at, s.first_response_at) END) AS first_response_seconds,'
                . ' SUM(CASE WHEN s.first_response_at IS NOT NULL AND s.first_response_at >= t.created_at THEN 1 ELSE 0 END) AS first_response_samples,'
                . ' AVG(CASE WHEN t.status IN (' . $doneList . ')'
                . ' AND COALESCE(s.resolution_at, t.resolved_at) IS NOT NULL'
                . ' AND COALESCE(s.resolution_at, t.resolved_at) >= t.created_at'
                . ' THEN TIMESTAMPDIFF(SECOND, t.created_at, COALESCE(s.resolution_at, t.resolved_at)) END) AS resolution_seconds,'
                . ' SUM(CASE WHEN t.status IN (' . $doneList . ')'
                . ' AND COALESCE(s.resolution_at, t.resolved_at) IS NOT NULL'
                . ' AND COALESCE(s.resolution_at, t.resolved_at) >= t.created_at THEN 1 ELSE 0 END) AS resolution_samples',
                false
            );
            $this->bindDashboardQuery($perf, $scopeContext, $listFilters);
            $perfRow = $perf->get()->getRowArray();
            if (is_array($perfRow)) {
                $emptyPerformance['first_response_samples'] = isset($perfRow['first_response_samples'])
                    ? (int) $perfRow['first_response_samples'] : 0;
                $emptyPerformance['resolution_samples'] = isset($perfRow['resolution_samples'])
                    ? (int) $perfRow['resolution_samples'] : 0;
                if ($emptyPerformance['first_response_samples'] > 0 && $perfRow['first_response_seconds'] !== null) {
                    $emptyPerformance['first_response_seconds'] = (int) round((float) $perfRow['first_response_seconds']);
                }
                if ($emptyPerformance['resolution_samples'] > 0 && $perfRow['resolution_seconds'] !== null) {
                    $emptyPerformance['resolution_seconds'] = (int) round((float) $perfRow['resolution_seconds']);
                }
            }
        }

        $statusBuilder = $this->db->table('cs_tickets t');
        $statusBuilder->select('t.source, t.status, COUNT(*) AS total', false);
        $this->bindDashboardQuery($statusBuilder, $scopeContext, $listFilters);
        $statusBuilder->groupBy('t.source, t.status');
        $sourceStatus = $statusBuilder->get()->getResultArray();

        $unassignedBuilder = $this->db->table('cs_tickets t');
        $unassignedBuilder->select('t.source, COUNT(*) AS total', false);
        $this->bindDashboardQuery($unassignedBuilder, $scopeContext, $listFilters);
        $unassignedBuilder->whereNotIn('t.status', array('Resolved', 'Closed'));
        $unassignedBuilder->groupStart()
            ->where('t.team_id', null)
            ->orWhere('t.team_id', 0)
            ->orWhere('t.assigned_person_id', null)
            ->orWhere('t.assigned_person_id', 0)
            ->groupEnd();
        $unassignedBuilder->groupBy('t.source');
        $sourceUnassigned = $unassignedBuilder->get()->getResultArray();

        $bucket = !empty($filters['trend_month']) ? '%Y-%m' : '%Y-%m-%d';
        $trendBuilder = $this->db->table('cs_tickets t');
        $trendBuilder->select(
            't.source, DATE_FORMAT(t.created_at, ' . $this->db->escape($bucket) . ') AS bucket, COUNT(*) AS total',
            false
        );
        $this->bindDashboardQuery($trendBuilder, $scopeContext, $listFilters);
        $trendBuilder->groupBy('t.source, bucket');
        $trendBuilder->orderBy('bucket', 'ASC');
        $trend = $trendBuilder->get()->getResultArray();

        $teamsBuilder = $this->db->table('cs_tickets t');
        $teamsBuilder->select(
            'team.name AS name,'
            . ' COUNT(*) AS tickets,'
            . ' SUM(CASE WHEN t.status NOT IN (' . $doneList . ') THEN 1 ELSE 0 END) AS open_count,'
            . " SUM(CASE WHEN t.status = 'Pending Customer' THEN 1 ELSE 0 END) AS pending_count,"
            . ' COUNT(DISTINCT CASE WHEN t.assigned_person_id IS NULL OR t.assigned_person_id = 0 THEN NULL ELSE t.assigned_person_id END) AS agents',
            false
        );
        $teamsBuilder->join(
            'cs_teams team',
            'team.id = t.team_id AND team.deleted_at IS NULL',
            'inner'
        );
        $this->bindDashboardQuery($teamsBuilder, $scopeContext, $listFilters, true);
        $teamsBuilder->where('team.name IS NOT NULL', null, false);
        $teamsBuilder->where("team.name <> ''", null, false);
        $teamsBuilder->groupBy('team.id, team.name');
        $teamsBuilder->orderBy('open_count', 'DESC');
        $teamsBuilder->orderBy('team.name', 'ASC');
        $teamRows = $teamsBuilder->get()->getResultArray();

        $agentBuilder = $this->db->table('cs_tickets t');
        $agentBuilder->select(
            'COUNT(DISTINCT CASE WHEN t.assigned_person_id IS NULL OR t.assigned_person_id = 0 THEN NULL ELSE t.assigned_person_id END) AS agents',
            false
        );
        $agentBuilder->join(
            'cs_teams team',
            'team.id = t.team_id AND team.deleted_at IS NULL',
            'inner'
        );
        $this->bindDashboardQuery($agentBuilder, $scopeContext, $listFilters, true);
        $agentBuilder->whereNotIn('t.status', array('Resolved', 'Closed'));
        $agentRow = $agentBuilder->get()->getRowArray();
        $activeAgents = $agentRow && isset($agentRow['agents']) ? (int) $agentRow['agents'] : 0;

        $sourceBuilder = $this->db->table('cs_tickets t');
        $sourceBuilder->select('DISTINCT t.source AS source', false);
        $this->applyTicketScope($sourceBuilder, 't');
        $this->applyAuthorizationTicketScope($sourceBuilder, $scopeContext, 't');
        if ($branchId !== null && trim((string) $branchId) !== '' && trim((string) $branchId) !== '0') {
            \App\Services\CustomerSupport\OrganizationId::applyBranchEquals(
                $sourceBuilder,
                't',
                $branchId,
                $this->db,
                $this->table
            );
        }
        $sourceBuilder->orderBy('t.source', 'ASC');

        return array(
            'summary' => $summary,
            'performance' => $emptyPerformance,
            'source_status' => $sourceStatus,
            'source_unassigned' => $sourceUnassigned,
            'trend' => $trend,
            'teams' => $teamRows,
            'active_agents' => $activeAgents,
            'sla_alerts' => $this->dashboardSlaAlerts($scopeContext, $listFilters),
            'sources' => $sourceBuilder->get()->getResultArray()
        );
    }


    /**
     * Same KPI definitions as the dashboard cards.
     * Created-date bounds, current status, and open SLA breach flags.
     *
     * @param array|null $scopeContext
     * @param int|null $branchId
     * @param array $filters
     * @return array
     */
    public function dashboardSummaryCounts(
        array $scopeContext = null,
        $branchId = null,
        array $filters = array()
    ) {
        $summary = array(
            'total_tickets' => 0,
            'new_tickets' => 0,
            'open_tickets' => 0,
            'pending_assignment' => 0,
            'resolved_tickets' => 0,
            'sla_breached' => 0,
            'sla_breached_historical' => 0
        );
        if (!$this->isTableReady()) {
            return $summary;
        }

        $listFilters = $filters;
        if ($branchId !== null && trim((string) $branchId) !== '' && trim((string) $branchId) !== '0') {
            $listFilters['branch_id'] = $branchId;
        }

        $openList = "'Open','In Progress','Pending Customer'";
        $doneList = "'Resolved','Closed'";
        $summaryBuilder = $this->db->table('cs_tickets t');
        $summaryBuilder->select(
            'COUNT(*) AS total_tickets,'
            . " SUM(CASE WHEN t.status = 'New' THEN 1 ELSE 0 END) AS new_tickets,"
            . ' SUM(CASE WHEN t.status IN (' . $openList . ') THEN 1 ELSE 0 END) AS open_tickets,'
            . ' SUM(CASE WHEN t.status IN (' . $doneList . ') THEN 1 ELSE 0 END) AS resolved_tickets,'
            . ' SUM(CASE WHEN t.status NOT IN (' . $doneList . ')'
            . ' AND (t.team_id IS NULL OR t.team_id = 0 OR t.assigned_person_id IS NULL OR t.assigned_person_id = 0)'
            . ' THEN 1 ELSE 0 END) AS pending_assignment',
            false
        );
        $this->bindDashboardQuery($summaryBuilder, $scopeContext, $listFilters);
        $summaryRow = $summaryBuilder->get()->getRowArray();
        if (is_array($summaryRow)) {
            foreach ($summary as $key => $ignored) {
                if ($key === 'sla_breached' || $key === 'sla_breached_historical') {
                    continue;
                }
                $summary[$key] = isset($summaryRow[$key]) ? (int) $summaryRow[$key] : 0;
            }
        }

        if ($this->db->tableExists('cs_ticket_sla')) {
            $summary['sla_breached'] = $this->countDashboardBreaches($scopeContext, $listFilters, true);
            $summary['sla_breached_historical'] = $this->countDashboardBreaches($scopeContext, $listFilters, false);
        }

        return $summary;
    }


    /**
     * @param object $builder
     * @param array|null $scopeContext
     * @param array $filters
     * @param bool $teamAlreadyJoined
     */
    protected function bindDashboardQuery(
        $builder,
        array $scopeContext = null,
        array $filters = array(),
        $teamAlreadyJoined = false
    ) {
        $this->applyTicketScope($builder, 't');
        $this->applyAuthorizationTicketScope($builder, $scopeContext, 't');

        $needsTeam = !$teamAlreadyJoined && trim((string) (isset($filters['team']) ? $filters['team'] : '')) !== '';
        $needsPerson = trim((string) (isset($filters['agent']) ? $filters['agent'] : '')) !== '';
        if ($needsTeam) {
            $builder->join(
                'cs_teams team',
                'team.id = t.team_id AND team.deleted_at IS NULL',
                'left'
            );
        }
        if ($needsPerson) {
            $builder->join(
                'cs_people person',
                'person.id = t.assigned_person_id AND person.deleted_at IS NULL',
                'left'
            );
        }

        $this->applyTicketListFilters($builder, $filters);
    }


    /**
     * @param array|null $scopeContext
     * @param array $filters
     * @param bool $openOnly
     * @return int
     */
    protected function countDashboardBreaches(
        array $scopeContext = null,
        array $filters = array(),
        $openOnly = true
    ) {
        if (!$this->db->tableExists('cs_ticket_sla')) {
            return 0;
        }

        $builder = $this->db->table('cs_tickets t');
        $builder->select('COUNT(DISTINCT t.id) AS total', false);
        $builder->join('cs_ticket_sla s', 's.ticket_id = t.id', 'inner');
        $this->bindDashboardQuery($builder, $scopeContext, $filters);
        if ($openOnly) {
            $builder->whereNotIn('t.status', array('Resolved', 'Closed'));
        }
        $builder->groupStart()
            ->where('s.first_response_breached', 1)
            ->orWhere('s.resolution_breached', 1)
            ->groupEnd();
        $row = $builder->get()->getRowArray();

        return $row && isset($row['total']) ? (int) $row['total'] : 0;
    }


    /**
     * Open tickets that are breached or due within four hours.
     *
     * @param array|null $scopeContext
     * @param array $filters
     * @return array
     */
    protected function dashboardSlaAlerts(array $scopeContext = null, array $filters = array())
    {
        if (!$this->db->tableExists('cs_ticket_sla')) {
            return array();
        }

        $builder = $this->db->table('cs_tickets t');
        $builder->select(
            't.ticket_number, t.subject, t.priority, t.status,'
            . ' s.first_response_due_at, s.resolution_due_at, s.first_response_at, s.resolution_at,'
            . ' s.first_response_breached, s.resolution_breached,'
            . ' LEAST('
            . "IF(s.first_response_at IS NULL, IFNULL(s.first_response_due_at, '9999-12-31'), '9999-12-31'),"
            . "IF(s.resolution_at IS NULL, IFNULL(s.resolution_due_at, '9999-12-31'), '9999-12-31')"
            . ') AS due_sort',
            false
        );
        $builder->join('cs_ticket_sla s', 's.ticket_id = t.id', 'inner');
        $this->bindDashboardQuery($builder, $scopeContext, $filters);
        $builder->whereNotIn('t.status', array('Resolved', 'Closed'));
        $builder->groupStart()
            ->where('s.first_response_breached', 1)
            ->orWhere('s.resolution_breached', 1)
            ->orWhere(
                '(s.first_response_at IS NULL AND s.first_response_due_at IS NOT NULL AND s.first_response_due_at <= DATE_ADD(NOW(), INTERVAL 4 HOUR))',
                null,
                false
            )
            ->orWhere(
                '(s.resolution_at IS NULL AND s.resolution_due_at IS NOT NULL AND s.resolution_due_at <= DATE_ADD(NOW(), INTERVAL 4 HOUR))',
                null,
                false
            )
            ->groupEnd();
        $builder->orderBy('due_sort', 'ASC');
        $builder->limit(6);

        return $builder->get()->getResultArray();
    }


    /**
     * @param object $builder
     */
    protected function applyTicketListJoins($builder)
    {
        $brandId = (int) $this->requireBrandId();

        $builder->join(
            'cs_customers c',
            'c.id = t.customer_id AND c.workspace_id = ' . (int) $this->resolveWorkspaceId($brandId) . ' AND c.deleted_at IS NULL',
            'left'
        );
        $builder->join(
            'cs_customer_companies cc',
            'cc.id = t.customer_company_id AND cc.workspace_id = ' . (int) $this->resolveWorkspaceId($brandId) . ' AND cc.deleted_at IS NULL',
            'left'
        );
        $builder->join(
            'cs_products p',
            'p.id = t.product_id AND p.deleted_at IS NULL AND (p.workspace_id = ' . (int) $this->resolveWorkspaceId($brandId) . ' OR p.workspace_id IS NULL)',
            'left'
        );
        $builder->join(
            'cs_teams team',
            'team.id = t.team_id AND team.deleted_at IS NULL',
            'left'
        );
        $builder->join(
            'cs_people person',
            'person.id = t.assigned_person_id AND person.deleted_at IS NULL',
            'left'
        );
    }


    /**
     * @param object $builder
     * @param array $filters
     */
    protected function applyTicketListFilters($builder, array $filters)
    {
        if (isset($filters['branch_id']) && $filters['branch_id'] !== null && $filters['branch_id'] !== '') {
            \App\Services\CustomerSupport\OrganizationId::applyBranchEquals(
                $builder,
                't',
                $filters['branch_id'],
                $this->db,
                $this->table
            );
        } elseif (!empty($filters['branch_ids']) && is_array($filters['branch_ids'])) {
            $builder->groupStart();
            $matched = false;
            foreach ($filters['branch_ids'] as $id) {
                if ($id === null || $id === '') {
                    continue;
                }
                $matched = true;
                $builder->orGroupStart();
                \App\Services\CustomerSupport\OrganizationId::applyBranchEquals(
                    $builder,
                    't',
                    $id,
                    $this->db,
                    $this->table
                );
                $builder->groupEnd();
            }
            $builder->groupEnd();
            if (!$matched) {
                $builder->where('1 = 0', null, false);
            }
        }

        $status = isset($filters['status']) ? trim((string) $filters['status']) : '';
        if ($status !== '' && strcasecmp($status, 'All') !== 0) {
            $builder->where('t.status', $status);
        }

        $priority = isset($filters['priority']) ? trim((string) $filters['priority']) : '';
        if ($priority !== '') {
            $builder->where('t.priority', $priority);
        }

        $source = isset($filters['source']) ? trim((string) $filters['source']) : '';
        if ($source !== '') {
            $builder->where('t.source', $source);
        }

        $product = isset($filters['product']) ? trim((string) $filters['product']) : '';
        if ($product !== '') {
            $builder->where('p.product_name', $product);
        }

        $team = isset($filters['team']) ? trim((string) $filters['team']) : '';
        if ($team !== '') {
            $builder->where('team.name', $team);
        }

        $agent = isset($filters['agent']) ? trim((string) $filters['agent']) : '';
        if (strcasecmp($agent, 'Unassigned') === 0) {
            $builder->groupStart()
                ->where('t.assigned_person_id', null)
                ->orWhere('t.assigned_person_id', 0)
                ->groupEnd();
        } elseif ($agent !== '') {
            $builder->where('person.display_name', $agent);
        }

        if (!empty($filters['unassigned_only'])) {
            $builder->groupStart()
                ->where('t.team_id', null)
                ->orWhere('t.team_id', 0)
                ->orWhere('t.assigned_person_id', null)
                ->orWhere('t.assigned_person_id', 0)
                ->groupEnd();
            $builder->whereNotIn('t.status', array('Resolved', 'Closed'));
        }

        $module = isset($filters['source_module']) ? trim((string) $filters['source_module']) : '';
        if ($module !== '' && $this->db->tableExists('cs_ticket_integrations')) {
            $builder->where(
                'EXISTS (SELECT 1 FROM cs_ticket_integrations ci WHERE ci.ticket_id = t.id AND ci.source_module = ' . $this->db->escape($module) . ')',
                null,
                false
            );
        }

        if (!empty($filters['sla_attention']) && $this->db->tableExists('cs_ticket_sla')) {
            $builder->join('cs_ticket_sla sla_q', 'sla_q.ticket_id = t.id', 'inner');
            $builder->groupStart()
                ->where('sla_q.first_response_breached', 1)
                ->orWhere('sla_q.resolution_breached', 1)
                ->orWhere('sla_q.first_response_due_at IS NOT NULL', null, false)
                ->orWhere('sla_q.resolution_due_at IS NOT NULL', null, false)
                ->groupEnd();
            $builder->whereNotIn('t.status', array('Resolved', 'Closed'));
        }

        $createdFrom = isset($filters['created_from']) ? trim((string) $filters['created_from']) : '';
        if ($createdFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $createdFrom)) {
            $builder->where('t.created_at >=', $createdFrom . ' 00:00:00');
        }
        $createdTo = isset($filters['created_to']) ? trim((string) $filters['created_to']) : '';
        if ($createdTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $createdTo)) {
            $builder->where('t.created_at <=', $createdTo . ' 23:59:59');
        }

        $customerId = isset($filters['customer_id']) ? (int) $filters['customer_id'] : 0;
        if ($customerId > 0) {
            $builder->where('t.customer_id', $customerId);
        }

        $search = isset($filters['q']) ? trim((string) $filters['q']) : '';
        if ($search !== '') {
            $builder->groupStart()
                ->like('t.ticket_number', $search)
                ->orLike('t.subject', $search)
                ->orLike('c.name', $search)
                ->orLike('cc.name', $search)
                ->orLike('p.product_name', $search)
                ->orLike('team.name', $search)
                ->orLike('person.display_name', $search)
                ->groupEnd();
        }
    }


    /**
     * @param object $builder
     * @param array $filters
     */
    protected function applyTicketListSort($builder, array $filters)
    {
        $allowed = array(
            'updated_at' => 't.updated_at',
            'created_at' => 't.created_at',
            'priority' => 't.priority',
            'status' => 't.status',
            'ticket_number' => 't.ticket_number'
        );
        $sort = isset($filters['sort']) ? (string) $filters['sort'] : 'updated_at';
        $column = isset($allowed[$sort]) ? $allowed[$sort] : 't.updated_at';
        $direction = isset($filters['dir']) && strtolower((string) $filters['dir']) === 'asc'
            ? 'ASC'
            : 'DESC';

        $builder->orderBy($column, $direction);
        $builder->orderBy('t.id', 'DESC');
    }


    /**
     * Get Ticket by Public Ticket Number.
     */
    public function getTenantTicketByNumber(
        $ticketNumber,
        array $scopeContext = null
    ) {
        if (!$this->isTableReady()) {

            return null;
        }


        $ticketNumber =
            trim(
                (string) $ticketNumber
            );


        if ($ticketNumber === '') {

            return null;
        }


        $builder =
            $this->ticketQueryBuilder();

        $this->applyAuthorizationTicketScope(
            $builder,
            $scopeContext,
            't'
        );

        $row =
            $builder
                ->where(
                    't.ticket_number',
                    $ticketNumber
                )
                ->get()
                ->getRowArray();


        return $row ?: null;
    }


    /**
     * Get persisted assignment.
     *
     * agent_id is intentionally returned as
     * cs_team_members.id for compatibility with
     * the current AssignmentService.
     *
     * person_id is the real cs_people.id stored
     * in cs_tickets.assigned_person_id.
     */
    public function getPersistentAssignment(
        $ticketNumber
    ) {
        $ticketNumber =
            trim(
                (string) $ticketNumber
            );


        if ($ticketNumber === '') {

            return array();
        }


        $brandId =
            $this->requireBrandId();


        $builder =
            $this->db->table(
                'cs_tickets t'
            );


        $builder->select(
            '
            t.id AS internal_id,

            t.ticket_number,

            t.team_id,

            t.assigned_person_id AS person_id,

            t.updated_at AS assigned_at,

            team.name AS team,

            person.display_name AS agent,

            membership.id AS agent_id
            ',
            false
        );


        $builder->join(
            'cs_teams team',
            'team.id = t.team_id '
            . 'AND team.deleted_at IS NULL',
            'left'
        );


        $builder->join(
            'cs_people person',
            'person.id = t.assigned_person_id '
            . 'AND person.deleted_at IS NULL',
            'left'
        );


        /*
         * Resolve current cs_team_members row
         * so the UI can keep using member_id.
         */
        $builder->join(
            'cs_team_members membership',
            'membership.team_id = t.team_id '
            . 'AND membership.person_id = t.assigned_person_id '
            . 'AND membership.deleted_at IS NULL',
            'left'
        );


        $row =
            $builder
                ->where(
                    't.ticket_number',
                    $ticketNumber
                )
                ->where(
                    't.workspace_id',
                    $brandId
                )
                ->where(
                    't.deleted_at IS NULL',
                    null,
                    false
                )
                ->get()
                ->getRowArray();


        if (!$row) {

            return array();
        }


        /*
         * Ticket is currently unassigned.
         */
        if (
            empty(
                $row['team_id']
            )
            ||
            empty(
                $row['person_id']
            )
        ) {

            return array();
        }


        return array(

            'ticket_id' =>
                $ticketNumber,


            'team_id' =>
                (int) $row['team_id'],


            'team' =>
                isset(
                    $row['team']
                )
                    ? (string) $row['team']
                    : '',


            /*
             * Compatibility ID:
             * cs_team_members.id
             */
            'agent_id' =>
                isset(
                    $row['agent_id']
                )
                &&
                $row['agent_id'] !== null
                    ? (string) $row['agent_id']
                    : '',


            /*
             * Actual persisted identity:
             * cs_people.id
             */
            'person_id' =>
                (int) $row['person_id'],


            'agent' =>
                isset(
                    $row['agent']
                )
                    ? (string) $row['agent']
                    : '',


            'assigned_at' =>
                isset(
                    $row['assigned_at']
                )
                    ? $row['assigned_at']
                    : null
        );
    }


    /**
     * Persist a team without assigning an individual agent.
     *
     * Build 11 uses this when an email mailbox has a default team but the
     * automatic routing engine cannot currently find an eligible/capacity-ready
     * agent. The ticket remains visible in the correct queue for manual pickup.
     */
    public function persistTeamOnly(
        $ticketNumber,
        $teamId,
        $updatedBy = null,
        $activitySource = 'Email'
    ) {
        $ticketNumber = trim((string) $ticketNumber);
        $teamId = (int) $teamId;

        if ($ticketNumber === '' || $teamId <= 0) {
            return false;
        }

        $brandId = $this->requireBrandId();
        $team = $this->db
            ->table('cs_teams')
            ->where('id', $teamId)
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('status', 'Active')
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        if (!$team) {
            return false;
        }

        $ticket = $this->getTenantTicketByNumber($ticketNumber, null);
        if (!$ticket || empty($ticket['internal_id'])) {
            return false;
        }

        $updated = $this->db
            ->table('cs_tickets')
            ->where('id', (int) $ticket['internal_id'])
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('deleted_at IS NULL', null, false)
            ->update(array(
                'team_id' => $teamId,
                'assigned_person_id' => null,
                'updated_by_id' => $updatedBy !== null ? (string) $updatedBy : null,
                'updated_at' => date('Y-m-d H:i:s')
            ));

        if ($updated) {
            $this->recordTicketActivity(
                $ticketNumber,
                'ticket.team_assigned',
                'Ticket routed to team ' . (isset($team['name']) ? $team['name'] : $teamId) . '.',
                array(
                    'team_id' => $teamId,
                    'team' => isset($team['name']) ? $team['name'] : null,
                    'assignment_type' => 'TeamOnly',
                    'source' => trim((string) $activitySource) !== '' ? trim((string) $activitySource) : 'Email'
                ),
                $updatedBy
            );
        }

        return (bool) $updated;
    }

    /**
     * Persist assignment.
     *
     * Existing AssignmentService supplies:
     *
     *     team name
     *     cs_team_members.id
     *
     * This method converts:
     *
     *     cs_team_members.id
     *
     * into:
     *
     *     cs_team_members.person_id
     *         ↓
     *     cs_people.id
     *         ↓
     *     cs_tickets.assigned_person_id
     */
    public function persistAssignmentFromMember(
        $ticketNumber,
        $teamName,
        $teamMemberId,
        $updatedBy = null
    ) {
        $ticketNumber =
            trim(
                (string) $ticketNumber
            );


        $teamName =
            trim(
                (string) $teamName
            );


        $teamMemberId =
            (int) $teamMemberId;


        if (
            $ticketNumber === ''
            ||
            $teamName === ''
            ||
            $teamMemberId <= 0
        ) {

            return false;
        }


        $brandId =
            $this->requireBrandId();


        /*
         * First prefer a team owned by
         * the current brand.
         */
        $team =
            $this->db
                ->table(
                    'cs_teams'
                )
                ->where(
                    'name',
                    $teamName
                )
                ->where('workspace_id',
                    $brandId
                )
                ->where(
                    'deleted_at IS NULL',
                    null,
                    false
                )
                ->get()
                ->getRowArray();


        /*
         * Global team fallback.
         */
        if (!$team) {

            $team =
                $this->db
                    ->table(
                        'cs_teams'
                    )
                    ->where(
                        'name',
                        $teamName
                    )
                    ->where(
                        'workspace_id IS NULL',
                        null,
                        false
                    )
                    ->where(
                        'deleted_at IS NULL',
                        null,
                        false
                    )
                    ->get()
                    ->getRowArray();
        }


        if (
            !$team
            ||
            empty(
                $team['id']
            )
        ) {

            return false;
        }


        $teamId =
            (int) $team['id'];


        /*
         * Resolve team-member row.
         */
        $memberBuilder =
            $this->db
                ->table(
                    'cs_team_members'
                )
                ->where(
                    'id',
                    $teamMemberId
                )
                ->where(
                    'team_id',
                    $teamId
                )
                ->where(
                    'deleted_at IS NULL',
                    null,
                    false
                );


        $memberBuilder
            ->groupStart()
            ->where('workspace_id',
                $brandId
            )
            ->orWhere(
                'workspace_id IS NULL',
                null,
                false
            )
            ->groupEnd();


        $member =
            $memberBuilder
                ->get()
                ->getRowArray();


        if (
            !$member
            ||
            empty(
                $member['person_id']
            )
        ) {

            return false;
        }


        $personId =
            (int) $member['person_id'];


        /*
         * Validate person exists.
         */
        $person =
            $this->db
                ->table(
                    'cs_people'
                )
                ->where(
                    'id',
                    $personId
                )
                ->where(
                    'deleted_at IS NULL',
                    null,
                    false
                )
                ->get()
                ->getRowArray();


        if (!$person) {

            return false;
        }


        $data =
            array(

                'team_id' =>
                    $teamId,

                'assigned_person_id' =>
                    $personId,

                'updated_at' =>
                    date(
                        'Y-m-d H:i:s'
                    )
            );


        if (
            $updatedBy !== null
            &&
            trim(
                (string) $updatedBy
            ) !== ''
        ) {

            $data['updated_by_id'] =
                trim(
                    (string) $updatedBy
                );
        }


        return (bool)
            $this->db
                ->table(
                    $this->table
                )
                ->where(
                    'ticket_number',
                    $ticketNumber
                )
                ->where('workspace_id',
                    $brandId
                )
                ->where(
                    'deleted_at IS NULL',
                    null,
                    false
                )
                ->update(
                    $data
                );
    }


    /**
     * Clear persistent assignment.
     */
    public function clearPersistentAssignment(
        $ticketNumber,
        $updatedBy = null
    ) {
        $ticketNumber =
            trim(
                (string) $ticketNumber
            );


        if ($ticketNumber === '') {

            return false;
        }


        $brandId =
            $this->requireBrandId();


        $data =
            array(

                'team_id' =>
                    null,

                'assigned_person_id' =>
                    null,

                'updated_at' =>
                    date(
                        'Y-m-d H:i:s'
                    )
            );


        if (
            $updatedBy !== null
            &&
            trim(
                (string) $updatedBy
            ) !== ''
        ) {

            $data['updated_by_id'] =
                trim(
                    (string) $updatedBy
                );
        }


        return (bool)
            $this->db
                ->table(
                    $this->table
                )
                ->where(
                    'ticket_number',
                    $ticketNumber
                )
                ->where('workspace_id',
                    $brandId
                )
                ->where(
                    'deleted_at IS NULL',
                    null,
                    false
                )
                ->update(
                    $data
                );
    }


    /**
     * TKT-YYYY-A + Base36 ticket id, padded to 11 Base36 characters.
     * The year is the ticket's creation year. The id is the AUTO_INCREMENT value.
     *
     * @param string $insertId decimal id, digits only
     * @param string $createdAt
     * @return string
     */
    protected function formatTicketNumber($insertId, $createdAt)
    {
        $insertId = trim((string) $insertId);
        if (!preg_match('/^[1-9][0-9]*$/', $insertId)) {
            throw new \RuntimeException(
                'Ticket was inserted but no ticket ID was returned.'
            );
        }

        $year = substr((string) $createdAt, 0, 4);
        if (!preg_match('/^\d{4}$/', $year)) {
            throw new \RuntimeException(
                'Ticket was created but its creation year could not be read.'
            );
        }

        $base36 = $this->decimalStringToBase36($insertId);
        if (strlen($base36) < 11) {
            $base36 = str_pad($base36, 11, '0', STR_PAD_LEFT);
        }

        $ticketNumber = 'TKT-' . $year . '-A' . $base36;
        if (strlen($ticketNumber) > 100) {
            throw new \RuntimeException(
                'Ticket number exceeds the stored ticket number length.'
            );
        }

        return $ticketNumber;
    }

    /**
     * Exact decimal-string to uppercase Base36 conversion.
     * Does not use float, BCMath, or GMP.
     *
     * @param string $decimal
     * @return string
     */
    protected function decimalStringToBase36($decimal)
    {
        $alphabet = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $decimal = ltrim((string) $decimal, '0');
        if ($decimal === '') {
            return '0';
        }

        $encoded = '';
        while ($decimal !== '0') {
            $remainder = 0;
            $quotient = '';
            $length = strlen($decimal);
            for ($i = 0; $i < $length; $i++) {
                $remainder = ($remainder * 10) + (int) $decimal[$i];
                $digit = intdiv($remainder, 36);
                $remainder = $remainder % 36;
                if ($quotient !== '' || $digit > 0) {
                    $quotient .= (string) $digit;
                }
            }
            $encoded = $alphabet[$remainder] . $encoded;
            $decimal = $quotient === '' ? '0' : $quotient;
        }

        return $encoded;
    }

    /**
     * Create Ticket using existing cs_tickets schema.
     */
    public function createTenantTicket(
        array $data
    ) {
        if (!$this->isTableReady()) {

            throw new \RuntimeException(
                'Customer Support ticket table is not available.'
            );
        }


        $brandId =
            $this->requireBrandId();


        $subject =
            isset(
                $data['subject']
            )
                ? trim(
                    (string) $data['subject']
                )
                : '';


        if ($subject === '') {

            throw new \InvalidArgumentException(
                'Ticket subject is required.'
            );
        }


        /*
         * Existing cs_tickets.ticket_number
         * is NOT NULL.
         *
         * Use temporary number first.
         */
        try {

            $temporaryTicketNumber =
                'TMP-'
                . date(
                    'YmdHis'
                )
                . '-'
                . strtoupper(
                    bin2hex(
                        random_bytes(6)
                    )
                );

        } catch (\Throwable $e) {

            $temporaryTicketNumber =
                'TMP-'
                . date(
                    'YmdHis'
                )
                . '-'
                . strtoupper(
                    uniqid()
                );
        }


        $now =
            \Config\CustomerSupport_Database::now();


        $insertData =
            array(

                'workspace_id' => $this->resolveWorkspaceId($brandId),
                    'workspace_id' => $this->resolveWorkspaceId($brandId),


                'ticket_number' =>
                    $temporaryTicketNumber,


                'customer_id' =>
                    isset(
                        $data['customer_id']
                    )
                    &&
                    $data['customer_id'] !== ''
                    &&
                    $data['customer_id'] !== null
                        ? (int)
                            $data['customer_id']
                        : null,

                'requester_factor_user_id' =>
                    isset($data['requester_factor_user_id'])
                    && (int) $data['requester_factor_user_id'] > 0
                        ? (int) $data['requester_factor_user_id']
                        : null,


                'customer_company_id' =>
                    isset(
                        $data[
                            'customer_company_id'
                        ]
                    )
                    &&
                    $data[
                        'customer_company_id'
                    ] !== ''
                        ? (int)
                            $data[
                                'customer_company_id'
                            ]
                        : null,


                'product_id' =>
                    isset(
                        $data['product_id']
                    )
                    &&
                    $data['product_id'] !== ''
                        ? (int)
                            $data['product_id']
                        : null,


                'subject' =>
                    $subject,


                'description' =>
                    isset(
                        $data['description']
                    )
                        ? trim(
                            (string)
                            $data['description']
                        )
                        : null,


                'category' =>
                    isset($data['category'])
                    && trim((string) $data['category']) !== ''
                        ? trim((string) $data['category'])
                        : null,


                'priority' =>
                    isset(
                        $data['priority']
                    )
                    &&
                    trim(
                        (string)
                        $data['priority']
                    ) !== ''
                        ? trim(
                            (string)
                            $data['priority']
                        )
                        : 'Medium',


                'status' =>
                    isset(
                        $data['status']
                    )
                    &&
                    trim(
                        (string)
                        $data['status']
                    ) !== ''
                        ? trim(
                            (string)
                            $data['status']
                        )
                        : 'New',


                'source' =>
                    isset(
                        $data['source']
                    )
                    &&
                    trim(
                        (string)
                        $data['source']
                    ) !== ''
                        ? trim(
                            (string)
                            $data['source']
                        )
                        : 'Internal',


                'created_by_id' =>
                    isset(
                        $data['created_by_id']
                    )
                    &&
                    trim(
                        (string)
                        $data['created_by_id']
                    ) !== ''
                        ? trim(
                            (string)
                            $data['created_by_id']
                        )
                        : null,


                'updated_by_id' =>
                    isset(
                        $data['created_by_id']
                    )
                    &&
                    trim(
                        (string)
                        $data['created_by_id']
                    ) !== ''
                        ? trim(
                            (string)
                            $data['created_by_id']
                        )
                        : null,

                'created_at' =>
                    $now,

                'updated_at' =>
                    $now
            );

        /*
         * Optional support-branch ownership.
         * Validated by TicketService / BranchValidationService before insert.
         * NULL = brand-level / historical / unspecified.
         */
        if (array_key_exists('branch_id', $data) && $data['branch_id'] !== null && $data['branch_id'] !== '') {
            $branchPayload = \App\Services\CustomerSupport\OrganizationId::branchWritePayload(
                $data['branch_id'],
                $this->db,
                $this->table
            );
            foreach ($branchPayload as $branchKey => $branchValue) {
                $insertData[$branchKey] = $branchValue;
            }
        }

        /*
         * Optional customer branch/site. Never copied from support branch_id.
         * Portal creation validates this before insert. Omitted means NULL.
         */
        if (array_key_exists('customer_branch_id', $data)) {
            $insertData['customer_branch_id'] = (
                $data['customer_branch_id'] !== null
                && $data['customer_branch_id'] !== ''
                && (int) $data['customer_branch_id'] > 0
            ) ? (int) $data['customer_branch_id'] : null;
        }

        /*
         * Optional numeric assignment.
         */
        if (
            isset(
                $data['team_id']
            )
            &&
            is_numeric(
                $data['team_id']
            )
            &&
            (int)
            $data['team_id'] > 0
        ) {

            $insertData[
                'team_id'
            ] =
                (int)
                $data['team_id'];
        }


        if (
            isset(
                $data[
                    'assigned_person_id'
                ]
            )
            &&
            is_numeric(
                $data[
                    'assigned_person_id'
                ]
            )
            &&
            (int)
            $data[
                'assigned_person_id'
            ] > 0
        ) {

            $insertData[
                'assigned_person_id'
            ] =
                (int)
                $data[
                    'assigned_person_id'
                ];
        }


        $this->db
            ->transBegin();


        try {

            $inserted =
                $this->db
                    ->table(
                        $this->table
                    )
                    ->insert(
                        $insertData
                    );


            if (!$inserted) {

                $dbError =
                    $this->db->error();


                $message =
                    'Unable to create the ticket.';


                if (
                    isset(
                        $dbError['message']
                    )
                    &&
                    trim(
                        (string)
                        $dbError['message']
                    ) !== ''
                ) {

                    $message .=
                        ' '
                        . $dbError['message'];
                }


                throw new \RuntimeException(
                    $message
                );
            }


            $idRow =
                $this->db
                    ->table(
                        $this->table
                    )
                    ->select(
                        'CAST(id AS CHAR) AS id',
                        false
                    )
                    ->where('workspace_id',
                        $brandId
                    )
                    ->where(
                        'ticket_number',
                        $temporaryTicketNumber
                    )
                    ->get()
                    ->getRowArray();


            $insertId =
                isset($idRow['id'])
                    ? trim((string) $idRow['id'])
                    : '';


            if (!preg_match('/^[1-9][0-9]*$/', $insertId)) {

                throw new \RuntimeException(
                    'Ticket was inserted but no ticket ID was returned.'
                );
            }


            $ticketNumber =
                $this->formatTicketNumber(
                    $insertId,
                    $now
                );


            $updated =
                $this->db
                    ->table(
                        $this->table
                    )
                    ->where('workspace_id',
                        $brandId
                    )
                    ->where(
                        'ticket_number',
                        $temporaryTicketNumber
                    )
                    ->update(
                        array(

                            'ticket_number' =>
                                $ticketNumber,

                            'updated_at' =>
                                \Config\CustomerSupport_Database::now()
                        )
                    );


            if (!$updated) {

                $dbError =
                    $this->db
                        ->error();


                $message =
                    'Ticket was created but its ticket number could not be finalized.';


                if (
                    isset(
                        $dbError['message']
                    )
                    &&
                    trim(
                        (string)
                        $dbError['message']
                    ) !== ''
                ) {

                    $message .=
                        ' '
                        . $dbError['message'];
                }


                throw new \RuntimeException(
                    $message
                );
            }


            if (
                $this->db
                    ->transStatus()
                === false
            ) {

                throw new \RuntimeException(
                    'Ticket database transaction failed.'
                );
            }


            $this->db
                ->transCommit();


            return array(

                'id' =>
                    $insertId,

                'ticket_number' =>
                    $ticketNumber
            );

        } catch (\Throwable $e) {

            $this->db
                ->transRollback();


            throw $e;
        }
    }



    /**
 * Resolve the logged-in eFactor user to a
 * Customer Support person when possible.
 *
 * actor_person_id is nullable, so failure to
 * resolve an actor must never block an activity log.
 *
 * @param mixed $factorUserId
 * @return int|null
 */
protected function resolveActivityActorPersonId(
    $factorUserId
) {
    $factorUserId =
        trim(
            (string) $factorUserId
        );


    if ($factorUserId === '') {

        return null;
    }


    $brandId =
        $this->requireBrandId();


    /*
     * First try current-brand person.
     */
    $person =
        $this->db
            ->table(
                'cs_people'
            )
            ->select(
                'id'
            )
            ->where(
                'factor_user_id',
                $factorUserId
            )
            ->where('workspace_id',
                $brandId
            )
            ->where(
                'deleted_at IS NULL',
                null,
                false
            )
            ->get()
            ->getRowArray();


    /*
     * Global person fallback.
     */
    if (!$person) {

        $person =
            $this->db
                ->table(
                    'cs_people'
                )
                ->select(
                    'id'
                )
                ->where(
                    'factor_user_id',
                    $factorUserId
                )
                ->where(
                    'workspace_id IS NULL',
                    null,
                    false
                )
                ->where(
                    'deleted_at IS NULL',
                    null,
                    false
                )
                ->get()
                ->getRowArray();
    }


    if (
        !$person
        ||
        empty(
            $person['id']
        )
    ) {

        return null;
    }


    return (int) $person['id'];
}


/**
 * Write a permanent activity event for a ticket.
 *
 * @param string $ticketNumber
 * @param string $actionKey
 * @param string $message
 * @param array $metadata
 * @param mixed $actorFactorUserId
 * @return bool
 */
public function recordTicketActivity(
    $ticketNumber,
    $actionKey,
    $message,
    array $metadata = array(),
    $actorFactorUserId = null
) {
    $ticketNumber =
        trim(
            (string) $ticketNumber
        );


    $actionKey =
        trim(
            (string) $actionKey
        );


    if (
        $ticketNumber === ''
        ||
        $actionKey === ''
    ) {

        return false;
    }


    /*
     * This gives us internal_id while also
     * enforcing current brand visibility.
     */
    $ticket =
        $this->getTenantTicketByNumber(
            $ticketNumber
        );


    if (
        !$ticket
        ||
        empty(
            $ticket['internal_id']
        )
    ) {

        return false;
    }


    $brandId =
        $this->requireBrandId();


    $actorPersonId =
        $this->resolveActivityActorPersonId(
            $actorFactorUserId
        );


    $metadataJson =
        null;


    if (!empty($metadata)) {

        $encoded =
            json_encode(
                $metadata,
                JSON_UNESCAPED_UNICODE
                |
                JSON_UNESCAPED_SLASHES
            );


        if ($encoded !== false) {

            $metadataJson =
                $encoded;
        }
    }


    return (bool)
        $this->db
            ->table(
                'cs_activity_logs'
            )
            ->insert(
                array(

                    'workspace_id' => $this->resolveWorkspaceId($brandId),
                    'workspace_id' => $this->resolveWorkspaceId($brandId),

                    'actor_person_id' =>
                        $actorPersonId,

                    'object_type' =>
                        'ticket',

                    /*
                     * IMPORTANT:
                     * object_id is BIGINT, therefore
                     * store cs_tickets.id, not
                     * TKT-2026-000002.
                     */
                    'object_id' =>
                        (int)
                        $ticket[
                            'internal_id'
                        ],

                    'action_key' =>
                        $actionKey,

                    'message' =>
                        trim(
                            (string) $message
                        ),

                    'metadata_json' =>
                        $metadataJson,

                    'created_at' =>
                        date(
                            'Y-m-d H:i:s'
                        )
                )
            );
}


/**
 * Staff-only ticket timeline event (cs_ticket_activity).
 * Never used by Customer Portal conversation loaders.
 *
 * @param string $ticketNumber
 * @param string $activityType
 * @param string $description
 * @param array $metadata
 * @param mixed $actorFactorUserId
 * @return bool
 */
public function recordSupportTimelineEvent(
    $ticketNumber,
    $activityType,
    $description,
    array $metadata = array(),
    $actorFactorUserId = null
) {
    $ticketNumber = trim((string) $ticketNumber);
    $activityType = trim((string) $activityType);
    $description = trim((string) $description);

    if ($ticketNumber === '' || $activityType === '') {
        return false;
    }

    $ticket = $this->getTenantTicketByNumber($ticketNumber, null);
    if (!$ticket || empty($ticket['internal_id'])) {
        return false;
    }

    if (!$this->db->tableExists('cs_ticket_activity')) {
        return false;
    }

    $metadataJson = null;
    if (!empty($metadata)) {
        $encoded = json_encode(
            $metadata,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        if ($encoded !== false) {
            $metadataJson = $encoded;
        }
    }

    return (bool) $this->db
        ->table('cs_ticket_activity')
        ->insert(array(
            'workspace_id' => $this->requireWorkspaceId(),
            'ticket_id' => (int) $ticket['internal_id'],
            'actor_person_id' => $this->resolveActivityActorPersonId($actorFactorUserId),
            'activity_type' => $activityType,
            'description' => $description,
            'metadata_json' => $metadataJson,
            'created_at' => date('Y-m-d H:i:s')
        ));
}


/**
 * Read permanent assignment activity.
 *
 * @param string $ticketNumber
 * @return array
 */
public function getTicketAssignmentActivity(
    $ticketNumber
) {
    $ticketNumber =
        trim(
            (string) $ticketNumber
        );


    if ($ticketNumber === '') {

        return array();
    }


    $ticket =
        $this->getTenantTicketByNumber(
            $ticketNumber
        );


    if (
        !$ticket
        ||
        empty(
            $ticket['internal_id']
        )
    ) {

        return array();
    }


    $brandId =
        $this->requireBrandId();


    $builder =
        $this->db
            ->table(
                'cs_activity_logs al'
            );


    $builder->select(
        '
        al.id,
        al.action_key,
        al.message,
        al.metadata_json,
        al.created_at,
        al.actor_person_id,
        actor.display_name AS actor_name
        ',
        false
    );


    $builder->join(
        'cs_people actor',
        'actor.id = al.actor_person_id '
        . 'AND actor.deleted_at IS NULL',
        'left'
    );


    $builder->where(
        'al.workspace_id',
        $brandId
    );


    $builder->where(
        'al.object_type',
        'ticket'
    );


    $builder->where(
        'al.object_id',
        (int)
        $ticket[
            'internal_id'
        ]
    );


    /*
     * Only assignment-related events.
     */
    $builder->groupStart();

    $builder->where(
        'al.action_key',
        'ticket.assigned'
    );

    $builder->orWhere(
        'al.action_key',
        'ticket.reassigned'
    );

    $builder->orWhere(
        'al.action_key',
        'ticket.unassigned'
    );

    $builder->groupEnd();


    /*
     * Oldest → newest.
     *
     * ticket-detail.php already reverses
     * the array for display.
     */
    return $builder
        ->orderBy(
            'al.id',
            'ASC'
        )
        ->get()
        ->getResultArray();
}



/**
 * Resolve an eFactor user to cs_people.id.
 *
 * @param mixed $factorUserId
 * @return int|null
 */
protected function resolveMessageSenderPersonId($factorUserId)
{
    $factorUserId =
        trim(
            (string) $factorUserId
        );

    if ($factorUserId === '') {
        return null;
    }

    $brandId =
        $this->requireBrandId();


    /*
     * Current-brand person first.
     */
    $person =
        $this->db
            ->table('cs_people')
            ->select('id')
            ->where(
                'factor_user_id',
                $factorUserId
            )
            ->where('workspace_id',
                $brandId
            )
            ->where(
                'deleted_at IS NULL',
                null,
                false
            )
            ->get()
            ->getRowArray();


    /*
     * Global person fallback.
     */
    if (!$person) {

        $person =
            $this->db
                ->table('cs_people')
                ->select('id')
                ->where(
                    'factor_user_id',
                    $factorUserId
                )
                ->where(
                    'workspace_id IS NULL',
                    null,
                    false
                )
                ->where(
                    'deleted_at IS NULL',
                    null,
                    false
                )
                ->get()
                ->getRowArray();
    }


    if (
        !$person
        ||
        empty($person['id'])
    ) {
        return null;
    }

    return (int) $person['id'];
}


/**
 * Return persisted ticket messages.
 *
 * @param string $ticketNumber
 * @return array
 */
public function getTicketMessages($ticketNumber)
{
    $ticket =
        $this->getTenantTicketByNumber(
            $ticketNumber
        );

    if (
        !$ticket
        ||
        empty($ticket['internal_id'])
    ) {
        return array();
    }

    $brandId =
        $this->requireBrandId();


    return $this->db
        ->table('cs_ticket_messages m')
        ->select(
            '
            m.id,
            m.ticket_id,
            m.sender_type,
            m.sender_person_id,
            m.message_type,
            m.body,
            m.is_internal,
            m.source,
            m.reply_to_message_id,
            m.created_at,
            p.display_name AS sender_name
            ',
            false
        )
        ->join(
            'cs_people p',
            'p.id = m.sender_person_id '
            . 'AND p.deleted_at IS NULL',
            'left'
        )
        ->where(
            'm.ticket_id',
            (int) $ticket['internal_id']
        )
        ->where(
            'm.workspace_id',
            $brandId
        )
        ->where(
            'm.deleted_at IS NULL',
            null,
            false
        )
        ->orderBy(
            'm.id',
            'ASC'
        )
        ->get()
        ->getResultArray();
}


/**
 * Create a Reply or Internal Note.
 *
 * @param string $ticketNumber
 * @param string $body
 * @param bool $isInternal
 * @param mixed $factorUserId
 * @return int
 */
public function createTicketMessage(
    $ticketNumber,
    $body,
    $isInternal = false,
    $factorUserId = null,
    $senderType = 'Agent',
    $allowEmptyBody = false,
    $sourceOverride = null
) {
    $body =
        trim(
            (string) $body
        );

    if (
        $body === ''
        &&
        !$allowEmptyBody
    ) {
        throw new \InvalidArgumentException(
            'Message cannot be empty.'
        );
    }

    $ticket =
        $this->getTenantTicketByNumber(
            $ticketNumber
        );

    if (
        !$ticket
        ||
        empty($ticket['internal_id'])
    ) {
        throw new \RuntimeException(
            'Ticket was not found.'
        );
    }

    $brandId =
        $this->requireBrandId();

    $senderType =
        strtolower(
            trim(
                (string) $senderType
            )
        ) === 'customer'
            ? 'Customer'
            : 'Agent';

    /*
     * Customers can never create Internal Notes.
     */
    if (
        $senderType === 'Customer'
        &&
        $isInternal
    ) {
        throw new \InvalidArgumentException(
            'Customer messages cannot be internal notes.'
        );
    }

    $senderPersonId = null;

    if ($senderType === 'Agent') {
        $senderPersonId =
            $this->resolveMessageSenderPersonId(
                $factorUserId
            );

        /*
         * Development compatibility fallback:
         * when the logged-in eFactor user is not yet represented in
         * cs_people, use the ticket's currently assigned person.
         */
        if (
            !$senderPersonId
            &&
            !empty(
                $ticket['assigned_person_id']
            )
        ) {
            $senderPersonId =
                (int)
                $ticket['assigned_person_id'];
        }
    }

    $messageType =
        $isInternal
            ? 'InternalNote'
            : 'Reply';

    $sourceOverride = trim((string) $sourceOverride);

    if ($sourceOverride !== '') {
        $allowedMessageSources = array(
            'Internal',
            'Portal',
            'Email',
            'Phone',
            'Chat'
        );

        $source = in_array($sourceOverride, $allowedMessageSources, true)
            ? $sourceOverride
            : ($isInternal ? 'Internal' : 'Portal');
    } else {
        $source = $isInternal
            ? 'Internal'
            : 'Portal';
    }

    if ($isInternal) {
        $activityType =
            'ticket.internal_note_added';

        $activityDescription =
            'Internal note added.';

    } elseif ($senderType === 'Customer') {
        $activityType =
            'ticket.customer_reply_added';

        $activityDescription =
            'Customer reply added.';

    } else {
        $activityType =
            'ticket.reply_added';

        $activityDescription =
            'Agent reply added.';
    }

    $this->db->transBegin();

    try {
        $inserted =
            $this->db
                ->table(
                    'cs_ticket_messages'
                )
                ->insert(
                    array(
                        'workspace_id' => $this->resolveWorkspaceId($brandId),
                    'workspace_id' => $this->resolveWorkspaceId($brandId),

                        'ticket_id' =>
                            (int)
                            $ticket[
                                'internal_id'
                            ],

                        'sender_type' =>
                            $senderType,

                        'sender_person_id' =>
                            $senderPersonId,

                        'message_type' =>
                            $messageType,

                        'body' =>
                            $body,

                        'is_internal' =>
                            $isInternal
                                ? 1
                                : 0,

                        'source' =>
                            $source,

                        'reply_to_message_id' =>
                            null,

                        'created_at' =>
                            date(
                                'Y-m-d H:i:s'
                            ),

                        'updated_at' =>
                            date(
                                'Y-m-d H:i:s'
                            )
                    )
                );

        if (!$inserted) {
            $error =
                $this->db->error();

            throw new \RuntimeException(
                'Unable to save ticket message. '
                .
                (
                    isset(
                        $error['message']
                    )
                        ? $error['message']
                        : ''
                )
            );
        }

        $messageId =
            (int)
            $this->db
                ->insertID();

        $metadataJson =
            json_encode(
                array(
                    'message_id' =>
                        $messageId,

                    'message_type' =>
                        $messageType,

                    'sender_type' =>
                        $senderType,

                    'is_internal' =>
                        $isInternal
                            ? 1
                            : 0
                ),
                JSON_UNESCAPED_UNICODE
                |
                JSON_UNESCAPED_SLASHES
            );

        $activityInserted =
            $this->db
                ->table(
                    'cs_ticket_activity'
                )
                ->insert(
                    array(
                        'workspace_id' => $this->resolveWorkspaceId($brandId),
                    'workspace_id' => $this->resolveWorkspaceId($brandId),

                        'ticket_id' =>
                            (int)
                            $ticket[
                                'internal_id'
                            ],

                        'actor_person_id' =>
                            $senderPersonId,

                        'activity_type' =>
                            $activityType,

                        'description' =>
                            $activityDescription,

                        'metadata_json' =>
                            $metadataJson !== false
                                ? $metadataJson
                                : null,

                        'created_at' =>
                            date(
                                'Y-m-d H:i:s'
                            )
                    )
                );

        if (!$activityInserted) {
            $error =
                $this->db->error();

            throw new \RuntimeException(
                'Unable to record ticket activity. '
                .
                (
                    isset(
                        $error['message']
                    )
                        ? $error['message']
                        : ''
                )
            );
        }

        $updated =
            $this->db
                ->table(
                    'cs_tickets'
                )
                ->where(
                    'id',
                    (int)
                    $ticket[
                        'internal_id'
                    ]
                )
                ->where('workspace_id',
                    $brandId
                )
                ->update(
                    array(
                        'updated_at' =>
                            date(
                                'Y-m-d H:i:s'
                            )
                    )
                );

        if (!$updated) {
            throw new \RuntimeException(
                'Unable to update ticket timestamp.'
            );
        }

        if (
            $this->db
                ->transStatus()
            === false
        ) {
            throw new \RuntimeException(
                'Ticket message transaction failed.'
            );
        }

        $this->db
            ->transCommit();

        return $messageId;

    } catch (\Throwable $e) {
        $this->db
            ->transRollback();

        throw $e;
    }
}


/**
 * Remove a newly created message when its attachment batch fails.
 *
 * This is only used as Build 06 rollback protection immediately after
 * message creation. It is not a normal delete-message feature.
 */
public function rollbackCreatedTicketMessage(
    $ticketNumber,
    $messageId
) {
    $messageId =
        (int) $messageId;

    if ($messageId <= 0) {
        return false;
    }

    $ticket =
        $this->getTenantTicketByNumber(
            $ticketNumber
        );

    if (
        !$ticket
        ||
        empty($ticket['internal_id'])
    ) {
        return false;
    }

    $brandId =
        $this->requireBrandId();

    $message =
        $this->db
            ->table(
                'cs_ticket_messages'
            )
            ->select(
                'id'
            )
            ->where(
                'id',
                $messageId
            )
            ->where(
                'ticket_id',
                (int)
                $ticket['internal_id']
            )
            ->where('workspace_id',
                $brandId
            )
            ->where(
                'deleted_at IS NULL',
                null,
                false
            )
            ->get()
            ->getRowArray();

    if (!$message) {
        return false;
    }

    $this->db->transBegin();

    try {
        /*
         * Delete only activity rows whose metadata points to this exact
         * newly created message.
         */
        $activityRows =
            $this->db
                ->table(
                    'cs_ticket_activity'
                )
                ->select(
                    'id, metadata_json'
                )
                ->where(
                    'ticket_id',
                    (int)
                    $ticket['internal_id']
                )
                ->where('workspace_id',
                    $brandId
                )
                ->whereIn(
                    'activity_type',
                    array(
                        'ticket.reply_added',
                        'ticket.internal_note_added',
                        'ticket.customer_reply_added'
                    )
                )
                ->get()
                ->getResultArray();

        $activityIds =
            array();

        foreach ($activityRows as $activityRow) {
            if (
                empty(
                    $activityRow['metadata_json']
                )
            ) {
                continue;
            }

            $metadata =
                json_decode(
                    $activityRow['metadata_json'],
                    true
                );

            if (
                is_array($metadata)
                &&
                isset($metadata['message_id'])
                &&
                (int) $metadata['message_id']
                    === $messageId
            ) {
                $activityIds[] =
                    (int)
                    $activityRow['id'];
            }
        }

        if (!empty($activityIds)) {
            $this->db
                ->table(
                    'cs_ticket_activity'
                )
                ->whereIn(
                    'id',
                    $activityIds
                )
                ->delete();
        }

        $this->db
            ->table(
                'cs_ticket_messages'
            )
            ->where(
                'id',
                $messageId
            )
            ->where(
                'ticket_id',
                (int)
                $ticket['internal_id']
            )
            ->where('workspace_id',
                $brandId
            )
            ->delete();

        if (
            $this->db
                ->transStatus()
            === false
        ) {
            throw new \RuntimeException(
                'Ticket message rollback failed.'
            );
        }

        $this->db
            ->transCommit();

        return true;

    } catch (\Throwable $e) {
        $this->db
            ->transRollback();

        log_message(
            'error',
            'Customer Support Ticket Message Rollback Error ['
            . $ticketNumber
            . ' / '
            . $messageId
            . ']: '
            . $e->getMessage()
        );

        return false;
    }
}


/**
 * Read ticket activity.
 *
 * @param string $ticketNumber
 * @return array
 */
public function getTicketActivityRows(
    $ticketNumber
) {
    $ticket =
        $this->getTenantTicketByNumber(
            $ticketNumber
        );

    if (
        !$ticket
        ||
        empty($ticket['internal_id'])
    ) {
        return array();
    }


    $brandId =
        $this->requireBrandId();


    return $this->customerActivityQuery(
        (int) $ticket['internal_id'],
        $brandId
    );
}

/**
 * Authorized activity for one customer profile.
 * Internal notes are omitted. Ticket visibility uses the same scope as the ticket queue.
 *
 * @param int $customerId
 * @param array|null $scopeContext
 * @param int $limit
 * @return array
 */
public function listCustomerProfileActivity($customerId, array $scopeContext = null, $limit = 40)
{
    $customerId = (int) $customerId;
    if ($customerId <= 0 || !$this->db->tableExists('cs_ticket_activity')) {
        return array();
    }

    $brandId = $this->requireBrandId();
    $limit = (int) $limit;
    if ($limit < 1) {
        $limit = 40;
    }
    if ($limit > 50) {
        $limit = 50;
    }

    $builder = $this->db
        ->table('cs_ticket_activity a')
        ->select(
            'a.id, a.activity_type, a.description, a.created_at, t.ticket_number, t.status, t.subject',
            false
        )
        ->join(
            'cs_tickets t',
            't.id = a.ticket_id AND t.workspace_id = ' . (int) $brandId . ' AND t.deleted_at IS NULL',
            'inner',
            false
        )
        ->where('a.workspace_id', $brandId)
        ->where('t.customer_id', $customerId)
        ->notLike('a.activity_type', 'internal_note')
        ->orderBy('a.created_at', 'DESC')
        ->orderBy('a.id', 'DESC')
        ->limit($limit);

    $this->applyAuthorizationTicketScope($builder, $scopeContext, 't');

    return $builder->get()->getResultArray();
}

/**
 * @param int $ticketId
 * @param int $brandId
 * @return array
 */
protected function customerActivityQuery($ticketId, $brandId)
{
    return $this->db
        ->table('cs_ticket_activity a')
        ->select(
            '
            a.id,
            a.activity_type,
            a.description,
            a.metadata_json,
            a.created_at,
            a.actor_person_id,
            p.display_name AS actor_name
            ',
            false
        )
        ->join(
            'cs_people p',
            'p.id = a.actor_person_id '
            . 'AND p.deleted_at IS NULL',
            'left'
        )
        ->where(
            'a.ticket_id',
            (int) $ticketId
        )
        ->where(
            'a.workspace_id',
            $brandId
        )
        ->orderBy(
            'a.id',
            'ASC'
        )
        ->get()
        ->getResultArray();
}

/**
 * Persist a central ticket lifecycle status transition.
 *
 * This method owns the database transaction only. Transition rules belong in
 * TicketLifecycleService so Agent/Manager/Admin screens do not duplicate them.
 *
 * @param string $ticketNumber
 * @param string $fromStatus
 * @param string $toStatus
 * @param string $reason
 * @param mixed $changedById
 * @param string $activityType
 * @param string $activityDescription
 * @return array|false
 */
public function persistTicketStatusChange(
    $ticketNumber,
    $fromStatus,
    $toStatus,
    $reason,
    $changedById,
    $activityType,
    $activityDescription
) {
    $ticketNumber = trim((string) $ticketNumber);
    $fromStatus = trim((string) $fromStatus);
    $toStatus = trim((string) $toStatus);
    $reason = trim((string) $reason);
    $activityType = trim((string) $activityType);
    $activityDescription = trim((string) $activityDescription);

    if (
        $ticketNumber === ''
        || $fromStatus === ''
        || $toStatus === ''
    ) {
        return false;
    }

    $ticket = $this->getTenantTicketByNumber($ticketNumber);

    if (
        !$ticket
        || empty($ticket['internal_id'])
    ) {
        return false;
    }

    $brandId = $this->requireBrandId();
    $ticketId = (int) $ticket['internal_id'];
    $now = date('Y-m-d H:i:s');

    $updateData = array(
        'status' => $toStatus,
        'updated_by_id' => (
            $changedById === null
            || $changedById === ''
        )
            ? null
            : (string) $changedById,
        'updated_at' => $now
    );

    if ($toStatus === 'Resolved') {
        $updateData['resolved_at'] = $now;
        $updateData['closed_at'] = null;

    } elseif ($toStatus === 'Closed') {
        $updateData['closed_at'] = $now;

    } elseif (
        in_array(
            $fromStatus,
            array('Resolved', 'Closed'),
            true
        )
        && $toStatus === 'Open'
    ) {
        /*
         * Reopen returns the ticket to an active lifecycle state.
         * Historical resolution/closure remains preserved in
         * cs_ticket_status_history and cs_ticket_activity.
         */
        $updateData['resolved_at'] = null;
        $updateData['closed_at'] = null;
    }

    $this->db->transBegin();

    try {
        $updated = $this->db
            ->table('cs_tickets')
            ->where('id', $ticketId)
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('status', $fromStatus)
            ->where('deleted_at IS NULL', null, false)
            ->update($updateData);

        if (!$updated) {
            $error = $this->db->error();

            throw new \RuntimeException(
                'Unable to update ticket status. '
                . (
                    isset($error['message'])
                        ? $error['message']
                        : ''
                )
            );
        }

        if ($this->db->affectedRows() < 1) {
            throw new \RuntimeException(
                'Ticket status changed before this request completed. Refresh the ticket and try again.'
            );
        }

        $historyInserted = $this->db
            ->table('cs_ticket_status_history')
            ->insert(
                array(
                    'workspace_id' => $this->resolveWorkspaceId($brandId),
                    'ticket_id' => $ticketId,
                    'from_status' => $fromStatus,
                    'to_status' => $toStatus,
                    'changed_by_id' => (
                        $changedById === null
                        || $changedById === ''
                    )
                        ? null
                        : (string) $changedById,
                    'reason' => $reason === ''
                        ? null
                        : $reason,
                    'created_at' => $now
                )
            );

        if (!$historyInserted) {
            $error = $this->db->error();

            throw new \RuntimeException(
                'Unable to save ticket status history. '
                . (
                    isset($error['message'])
                        ? $error['message']
                        : ''
                )
            );
        }

        $statusHistoryId = (int) $this->db->insertID();

        $actorPersonId = $this->resolveMessageSenderPersonId(
            $changedById
        );

        $metadataJson = json_encode(
            array(
                'status_history_id' => $statusHistoryId,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'reason' => $reason
            ),
            JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES
        );

        if ($metadataJson === false) {
            $metadataJson = null;
        }

        $activityInserted = $this->db
            ->table('cs_ticket_activity')
            ->insert(
                array(
                    'workspace_id' => $this->resolveWorkspaceId($brandId),
                    'ticket_id' => $ticketId,
                    'actor_person_id' => $actorPersonId,
                    'activity_type' => $activityType !== ''
                        ? $activityType
                        : 'ticket.status_changed',
                    'description' => $activityDescription,
                    'metadata_json' => $metadataJson,
                    'created_at' => $now
                )
            );

        if (!$activityInserted) {
            $error = $this->db->error();

            throw new \RuntimeException(
                'Unable to save ticket lifecycle activity. '
                . (
                    isset($error['message'])
                        ? $error['message']
                        : ''
                )
            );
        }

        if ($this->db->transStatus() === false) {
            throw new \RuntimeException(
                'Ticket lifecycle transaction failed.'
            );
        }

        $this->db->transCommit();

        return array(
            'ticket_id' => $ticketId,
            'ticket_number' => $ticketNumber,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'status_history_id' => $statusHistoryId,
            'changed_at' => $now
        );

    } catch (\Throwable $e) {
        $this->db->transRollback();
        throw $e;
    }
}


/**
 * Read permanent ticket status history.
 *
 * @param string $ticketNumber
 * @return array
 */
public function getTicketStatusHistory($ticketNumber)
{
    $ticket = $this->getTenantTicketByNumber($ticketNumber);

    if (
        !$ticket
        || empty($ticket['internal_id'])
    ) {
        return array();
    }

    $brandId = $this->requireBrandId();

    return $this->db
        ->table('cs_ticket_status_history h')
        ->select(
            '
            h.id,
            h.ticket_id,
            h.from_status,
            h.to_status,
            h.changed_by_id,
            h.reason,
            h.created_at
            ',
            false
        )
        ->where(
            'h.ticket_id',
            (int) $ticket['internal_id']
        )
        ->where('h.workspace_id', $this->resolveWorkspaceId($brandId))
        ->orderBy('h.id', 'DESC')
        ->get()
        ->getResultArray();
}


    /**
     * Normalize outside-customer ticket visibility scope.
     *
     * OWN     = tickets raised by the mapped customer contact.
     * BRANCH  = own tickets, plus same-company tickets on authorized customer branches.
     * COMPANY = all tickets belonging to the mapped customer company.
     *
     * Caller supplies the effective scope and authorized customer branch IDs.
     * This model does not resolve portal mappings or factor branch ownership.
     */
    protected function normalizePortalScope($scope)
    {
        $scope = strtoupper(trim((string) $scope));

        if ($scope === 'COMPANY' || $scope === 'BRANCH') {
            return $scope;
        }

        return 'OWN';
    }

    /**
     * Apply outside-customer ticket boundary.
     *
     * BRANCH with no authorized branch IDs is own-tickets only.
     * An empty ID list never becomes IN ().
     *
     * @param mixed $builder
     * @param int $customerId
     * @param int $customerCompanyId
     * @param string $scope
     * @param string $alias
     * @param array $customerBranchIds
     * @return mixed
     */
    protected function applyPortalCustomerScope(
        $builder,
        $customerId,
        $customerCompanyId,
        $scope,
        $alias = 't',
        array $customerBranchIds = array()
    ) {
        $customerId = (int) $customerId;
        $customerCompanyId = (int) $customerCompanyId;
        $scope = $this->normalizePortalScope($scope);

        $builder->where($alias . '.requester_factor_user_id IS NULL', null, false);
        $builder->where($alias . '.customer_id IS NOT NULL', null, false);

        if ($scope === 'COMPANY') {
            if ($customerCompanyId <= 0) {
                $builder->where('1 = 0', null, false);
                return $builder;
            }

            $builder->where(
                $alias . '.customer_company_id',
                $customerCompanyId
            );

            return $builder;
        }

        if ($customerId <= 0) {
            $builder->where('1 = 0', null, false);
            return $builder;
        }

        if ($scope !== 'BRANCH') {
            $builder->where(
                $alias . '.customer_id',
                $customerId
            );

            return $builder;
        }

        $branchIds = array();
        foreach ($customerBranchIds as $branchId) {
            $branchId = (int) $branchId;
            if ($branchId > 0) {
                $branchIds[$branchId] = $branchId;
            }
        }
        $branchIds = array_values($branchIds);

        if (empty($branchIds) || $customerCompanyId <= 0) {
            $builder->where(
                $alias . '.customer_id',
                $customerId
            );

            return $builder;
        }

        $builder->groupStart()
            ->where($alias . '.customer_id', $customerId)
            ->orGroupStart()
                ->where($alias . '.customer_company_id', $customerCompanyId)
                ->whereIn($alias . '.customer_branch_id', $branchIds)
            ->groupEnd()
            ->groupEnd();

        return $builder;
    }

    /**
     * Apply customer portal queue filters.
     */
    protected function applyPortalFilters($builder, array $filters, $alias = 't')
    {
        $search = isset($filters['search'])
            ? trim((string) $filters['search'])
            : '';

        $status = isset($filters['status'])
            ? trim((string) $filters['status'])
            : '';

        $productId = isset($filters['product_id'])
            ? (int) $filters['product_id']
            : 0;

        if ($search !== '') {
            $builder->groupStart()
                ->like($alias . '.ticket_number', $search)
                ->orLike($alias . '.subject', $search)
                ->orLike($alias . '.description', $search)
                ->groupEnd();
        }

        if ($status !== '') {
            $builder->where($alias . '.status', $status);
        }

        if ($productId > 0) {
            $builder->where($alias . '.product_id', $productId);
        }

        return $builder;
    }

    /**
     * Customer Portal ticket queue.
     */
    public function getPortalTickets(
        $customerId,
        $customerCompanyId,
        $scope = 'OWN',
        array $filters = array(),
        $limit = 25,
        $offset = 0,
        array $customerBranchIds = array()
    ) {
        if (!$this->isTableReady()) {
            return array();
        }

        $builder = $this->ticketQueryBuilder();

        $this->applyPortalCustomerScope(
            $builder,
            $customerId,
            $customerCompanyId,
            $scope,
            't',
            $customerBranchIds
        );

        $this->applyPortalFilters($builder, $filters, 't');

        $limit = max(1, min(100, (int) $limit));
        $offset = max(0, (int) $offset);

        return $builder
            ->orderBy('t.updated_at', 'DESC')
            ->orderBy('t.id', 'DESC')
            ->limit($limit, $offset)
            ->get()
            ->getResultArray();
    }

    /**
     * Count customer portal tickets for pagination.
     */
    public function countPortalTickets(
        $customerId,
        $customerCompanyId,
        $scope = 'OWN',
        array $filters = array(),
        array $customerBranchIds = array()
    ) {
        if (!$this->isTableReady()) {
            return 0;
        }

        $builder = $this->db->table('cs_tickets t');
        $builder->select('COUNT(*) AS total', false);

        $this->applyTicketScope($builder, 't');
        $this->applyPortalCustomerScope(
            $builder,
            $customerId,
            $customerCompanyId,
            $scope,
            't',
            $customerBranchIds
        );
        $this->applyPortalFilters($builder, $filters, 't');

        $row = $builder->get()->getRowArray();

        return $row && isset($row['total'])
            ? (int) $row['total']
            : 0;
    }

    /**
     * Resolve one ticket visible to the customer portal context.
     */
    public function getPortalTicketByNumber(
        $ticketNumber,
        $customerId,
        $customerCompanyId,
        $scope = 'OWN',
        array $customerBranchIds = array()
    ) {
        if (!$this->isTableReady()) {
            return null;
        }

        $ticketNumber = trim((string) $ticketNumber);

        if ($ticketNumber === '') {
            return null;
        }

        $builder = $this->ticketQueryBuilder();

        $this->applyPortalCustomerScope(
            $builder,
            $customerId,
            $customerCompanyId,
            $scope,
            't',
            $customerBranchIds
        );

        $row = $builder
            ->where('t.ticket_number', $ticketNumber)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * Customer Portal dashboard counters.
     */
    public function getPortalTicketStats(
        $customerId,
        $customerCompanyId,
        $scope = 'OWN',
        array $customerBranchIds = array()
    ) {
        if (!$this->isTableReady()) {
            return array(
                'total' => 0,
                'open' => 0,
                'waiting_customer' => 0,
                'resolved' => 0,
                'closed' => 0
            );
        }

        $builder = $this->db->table('cs_tickets t');
        $builder->select('t.status, COUNT(*) AS total', false);

        $this->applyTicketScope($builder, 't');
        $this->applyPortalCustomerScope(
            $builder,
            $customerId,
            $customerCompanyId,
            $scope,
            't',
            $customerBranchIds
        );

        $rows = $builder
            ->groupBy('t.status')
            ->get()
            ->getResultArray();

        $stats = array(
            'total' => 0,
            'open' => 0,
            'waiting_customer' => 0,
            'resolved' => 0,
            'closed' => 0
        );

        foreach ($rows as $row) {
            $status = isset($row['status'])
                ? trim((string) $row['status'])
                : '';
            $count = isset($row['total'])
                ? (int) $row['total']
                : 0;

            $stats['total'] += $count;

            if ($status === 'Pending Customer') {
                $stats['waiting_customer'] += $count;
            } elseif ($status === 'Resolved') {
                $stats['resolved'] += $count;
            } elseif ($status === 'Closed') {
                $stats['closed'] += $count;
            } else {
                $stats['open'] += $count;
            }
        }

        return $stats;
    }

    /**
     * Read metadata from the most recent assignment event.
     *
     * This makes assignment type/rule durable across sessions instead of
     * relying on browser-session compatibility metadata.
     */
    public function getLatestTicketAssignmentMetadata(
        $ticketNumber
    ) {
        $ticketNumber = trim((string) $ticketNumber);

        if ($ticketNumber === '') {
            return array();
        }

        $ticket = $this->getTenantTicketByNumber(
            $ticketNumber
        );

        if (!$ticket || empty($ticket['internal_id'])) {
            return array();
        }

        $brandId = $this->requireBrandId();

        $row = $this->db
            ->table('cs_activity_logs al')
            ->select(
                'al.action_key, al.metadata_json, al.created_at',
                false
            )
            ->where('al.workspace_id', $brandId)
            ->where('al.object_type', 'ticket')
            ->where('al.object_id', (int) $ticket['internal_id'])
            ->whereIn(
                'al.action_key',
                array(
                    'ticket.assigned',
                    'ticket.reassigned'
                )
            )
            ->orderBy('al.id', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        if (!$row) {
            return array();
        }

        $metadata = array();

        if (!empty($row['metadata_json'])) {
            $decoded = json_decode(
                $row['metadata_json'],
                true
            );

            if (is_array($decoded)) {
                $metadata = $decoded;
            }
        }

        $metadata['activity_created_at'] = isset($row['created_at'])
            ? $row['created_at']
            : null;
        $metadata['action_key'] = isset($row['action_key'])
            ? $row['action_key']
            : null;

        return $metadata;
    }

    /**
     * Header search. Brand, branch and ticket scope stay in the query.
     *
     * @param int $brandId
     * @param string $term
     * @param array $scope
     * @param int|null $branchId
     * @param int $limit
     * @return array
     */
    public function searchHeaderTickets($brandId, $term, array $scope, $branchId, $limit = 8)
    {
        $db = \Config\CustomerSupport_Database::ci();
        $builder = $db->table('cs_tickets t')
            ->select('t.ticket_number, t.subject, t.status, t.priority')
            ->where('t.workspace_id', (int) $brandId)
            ->where('t.deleted_at IS NULL', null, false)
            ->groupStart()
                ->like('t.ticket_number', $term)
                ->orLike('t.subject', $term)
            ->groupEnd();
        $this->applyReportTicketScope($builder, $scope, 't');
        if ($branchId !== null && trim((string) $branchId) !== '' && trim((string) $branchId) !== '0') {
            \App\Services\CustomerSupport\OrganizationId::applyBranchEquals(
                $builder,
                't',
                $branchId,
                $this->db,
                $this->table
            );
        }

        return $builder
            ->orderBy('t.updated_at', 'DESC')
            ->orderBy('t.id', 'DESC')
            ->limit((int) $limit)
            ->get()
            ->getResultArray();
    }
}
