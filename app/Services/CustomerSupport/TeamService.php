<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\TeamModel;

/**
 * Customer Support Team Service
 *
 * Database-backed implementation.
 *
 * PHP 7.4 compatible.
 */
class TeamService
{
    protected $teamModel;

    protected $brandId;

    protected $agentRoutingService;

    public function __construct()
    {
        $this->teamModel =
            new TeamModel();

        $this->brandId =
            $this->resolveBrandId();

        $this->agentRoutingService =
            new AgentRoutingService(
                $this->brandId
            );
    }


    /**
     * Current brand.
     */
    protected function resolveBrandId()
    {
        try {
            return BrandContext::current()->getBrandId();
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support Team Context Error: '
                . $e->getMessage()
            );

            return null;
        }
    }

    /**
     * Branch Admins see selected-branch teams overlapping their scope,
     * and may view company-wide teams (read-only at write gate).
     *
     * @param array $teams
     * @return array
     */
    protected function filterTeamsForActor(array $teams)
    {
        try {
            $branchAdmin = new BranchAdministrationService();
            $scope = $branchAdmin->actorScope();
        } catch (\Throwable $e) {
            return $teams;
        }

        if (!empty($scope['company_wide'])) {
            return $teams;
        }

        $allowed = array();
        foreach (isset($scope['branch_ids']) ? $scope['branch_ids'] : array() as $branchId) {
            $allowed[(int) $branchId] = true;
        }

        $filtered = array();
        foreach ($teams as $team) {
            $enriched = $this->attachCoverageMeta($team);
            $branchScope = isset($enriched['branch_scope']) ? (string) $enriched['branch_scope'] : 'company';
            if ($branchScope === 'company') {
                // Visible for awareness; mutations remain blocked for Branch Admins.
                $filtered[] = $enriched;
                continue;
            }
            $teamBranches = isset($enriched['branch_ids']) && is_array($enriched['branch_ids'])
                ? $enriched['branch_ids']
                : array();
            if (empty($teamBranches)) {
                $legacy = isset($enriched['branch_id']) ? (int) $enriched['branch_id'] : 0;
                if ($legacy > 0) {
                    $teamBranches = array($legacy);
                }
            }
            foreach ($teamBranches as $teamBranch) {
                if (isset($allowed[(int) $teamBranch])) {
                    $filtered[] = $enriched;
                    break;
                }
            }
        }

        return $filtered;
    }

    /**
     * @param mixed $branchId
     * @param string $branchScope company|selected
     * @param array $branchIds
     * @return void
     */
    protected function requireActorBranchForWrite($branchId, $branchScope = null, array $branchIds = array())
    {
        $branchId = ($branchId === null || $branchId === '') ? 0 : (int) $branchId;
        $branchAdmin = new BranchAdministrationService();
        $scope = $branchAdmin->actorScope();
        if (!empty($scope['company_wide'])) {
            return;
        }

        $branchScope = $branchScope !== null
            ? strtolower(trim((string) $branchScope))
            : ($branchId > 0 ? 'selected' : 'company');

        if ($branchScope === 'company' || $branchId <= 0 && empty($branchIds)) {
            throw new \RuntimeException('Access denied. Branch Admins cannot create or change company-wide teams.');
        }

        $targets = !empty($branchIds) ? $branchIds : array($branchId);
        foreach ($targets as $target) {
            $target = (int) $target;
            if ($target <= 0) {
                throw new \RuntimeException('Access denied. Branch Admins must manage teams inside an authorized branch.');
            }
            $branchAdmin->requireManageBranch($target);
        }
    }

    /**
     * listManagedBranches() returns a status wrapper with a nested branches list.
     * Team forms need a flat [{id,name}, ...] array only.
     *
     * @param mixed $branchOptions
     * @return array
     */
    protected function normalizeBranchOptionList($branchOptions)
    {
        if (!is_array($branchOptions)) {
            return array();
        }

        if (isset($branchOptions['branches']) && is_array($branchOptions['branches'])) {
            $branchOptions = $branchOptions['branches'];
        }

        $normalized = array();
        foreach ($branchOptions as $branch) {
            if (!is_array($branch)) {
                continue;
            }
            $id = isset($branch['id'])
                ? (int) $branch['id']
                : (isset($branch['factor_branch_id']) ? (int) $branch['factor_branch_id'] : 0);
            if ($id <= 0) {
                continue;
            }
            $normalized[] = array(
                'id' => $id,
                'name' => isset($branch['name'])
                    ? (string) $branch['name']
                    : (isset($branch['branch_name'])
                        ? (string) $branch['branch_name']
                        : ('Branch #' . $id)),
                'branch_code' => isset($branch['branch_code']) ? (string) $branch['branch_code'] : '',
                'factor_branch_id' => $id
            );
        }

        return $normalized;
    }

    /**
     * @param string $level
     * @return string
     */
    protected function normalizeTeamLevel($level)
    {
        $level = strtolower(trim((string) $level));
        $allowed = array('l1', 'l2', 'l3', 'development', 'general');
        return in_array($level, $allowed, true) ? $level : 'general';
    }

    /**
     * @param string $mode
     * @return string
     */
    protected function normalizeProductCoverage($mode)
    {
        $mode = strtolower(trim((string) $mode));
        $allowed = array('single', 'selected', 'all', 'legacy');
        return in_array($mode, $allowed, true) ? $mode : 'single';
    }

    /**
     * @param string $scope
     * @return string
     */
    protected function normalizeBranchScope($scope)
    {
        $scope = strtolower(trim((string) $scope));
        return $scope === 'selected' ? 'selected' : 'company';
    }

    /**
     * Attach Plan B coverage metadata for API/UI consumers.
     *
     * @param array $team
     * @return array
     */
    protected function attachCoverageMeta(array $team)
    {
        $teamId = isset($team['id']) ? (int) $team['id'] : 0;
        $coverage = isset($team['product_coverage']) && $team['product_coverage'] !== ''
            ? $this->normalizeProductCoverage($team['product_coverage'])
            : ((isset($team['product_id']) && (int) $team['product_id'] > 0) ? 'single' : 'legacy');
        $branchScope = isset($team['branch_scope']) && $team['branch_scope'] !== ''
            ? $this->normalizeBranchScope($team['branch_scope'])
            : ((isset($team['branch_id']) && (int) $team['branch_id'] > 0) ? 'selected' : 'company');
        $level = isset($team['team_level']) && $team['team_level'] !== ''
            ? $this->normalizeTeamLevel($team['team_level'])
            : 'general';

        $productIds = $teamId > 0
            ? $this->teamModel->getTeamProductIds($teamId, $this->brandId)
            : array();
        if (empty($productIds) && $coverage === 'single' && !empty($team['product_id'])) {
            $productIds = array((int) $team['product_id']);
        }

        $branchIds = $teamId > 0
            ? $this->teamModel->getTeamBranchIds($teamId, $this->brandId)
            : array();
        if (empty($branchIds) && $branchScope === 'selected' && !empty($team['branch_id'])) {
            $branchIds = array((int) $team['branch_id']);
        }

        $team['team_level'] = $level;
        $team['team_level_label'] = $this->teamLevelLabel($level);
        $team['product_coverage'] = $coverage;
        $team['product_ids'] = $productIds;
        $team['products'] = $this->resolveProductSummaries($productIds, $coverage);
        $team['product'] = $this->formatProductCoverageLabel($coverage, $team['products'], isset($team['product_id']) ? $team['product_id'] : null);
        $team['branch_scope'] = $branchScope;
        $team['branch_ids'] = $branchIds;
        $team['branches_label'] = $branchScope === 'company'
            ? 'All Branches'
            : ('Branches: ' . (empty($branchIds) ? 'None' : implode(', ', $branchIds)));

        $team['escalation_enabled'] = !empty($team['escalation_enabled']) ? 1 : 0;
        $team['escalate_to_team_id'] = isset($team['escalate_to_team_id']) && (int) $team['escalate_to_team_id'] > 0
            ? (int) $team['escalate_to_team_id']
            : null;
        $team['escalation_method'] = $this->normalizeEscalationMethod(
            isset($team['escalation_method']) ? $team['escalation_method'] : 'both'
        );
        $team['escalate_to_team_name'] = '';
        if (!empty($team['escalate_to_team_id'])) {
            $dest = $this->teamModel->getTeamById((int) $team['escalate_to_team_id'], $this->brandId);
            if (!empty($dest) && empty($dest['deleted_at'])) {
                $team['escalate_to_team_name'] = isset($dest['name']) ? (string) $dest['name'] : '';
            }
        }
        $team['escalation_method_label'] = $this->escalationMethodLabel($team['escalation_method']);

        return $team;
    }

    /**
     * @param string $method
     * @return string
     */
    protected function normalizeEscalationMethod($method)
    {
        $method = strtolower(trim((string) $method));
        if ($method === 'manual' || $method === 'automatic') {
            return $method;
        }
        return 'both';
    }

    /**
     * @param string $method
     * @return string
     */
    protected function escalationMethodLabel($method)
    {
        $method = $this->normalizeEscalationMethod($method);
        if ($method === 'manual') {
            return 'Manual Only';
        }
        if ($method === 'automatic') {
            return 'Automatic Only';
        }
        return 'Both';
    }

    /**
     * Active teams eligible as escalation destinations (same brand/workspace).
     *
     * @param int $excludeTeamId
     * @return array
     */
    public function listEscalationDestinationOptions($excludeTeamId = 0)
    {
        $excludeTeamId = (int) $excludeTeamId;
        $teams = $this->getManagedTeams();
        $options = array();

        foreach ($teams as $team) {
            $teamId = isset($team['id']) ? (int) $team['id'] : 0;
            if ($teamId <= 0 || $teamId === $excludeTeamId) {
                continue;
            }
            if (
                isset($team['status'])
                && strcasecmp((string) $team['status'], 'Active') !== 0
            ) {
                continue;
            }
            $meta = $this->attachCoverageMeta($team);
            $options[] = array(
                'id' => $teamId,
                'name' => isset($meta['name']) ? (string) $meta['name'] : '',
                'team_level' => isset($meta['team_level']) ? (string) $meta['team_level'] : 'general',
                'product' => isset($meta['product']) ? (string) $meta['product'] : '',
                'status' => isset($meta['status']) ? (string) $meta['status'] : 'Active'
            );
        }

        return $options;
    }

    /**
     * @param string $level
     * @return string
     */
    protected function teamLevelLabel($level)
    {
        $map = array(
            'l1' => 'L1 — First Level Support',
            'l2' => 'L2 — Technical Support',
            'l3' => 'L3 — Advanced Support',
            'development' => 'Development',
            'general' => 'General / Other'
        );
        $level = $this->normalizeTeamLevel($level);
        return isset($map[$level]) ? $map[$level] : $map['general'];
    }

    /**
     * @param array $productIds
     * @param string $coverage
     * @return array
     */
    protected function resolveProductSummaries(array $productIds, $coverage)
    {
        if ($coverage === 'all') {
            return array(array('id' => 0, 'name' => 'All Eligible Products'));
        }
        if ($coverage === 'legacy' && empty($productIds)) {
            return array(array('id' => 0, 'name' => 'General'));
        }
        $summaries = array();
        foreach ($productIds as $productId) {
            $name = $this->resolveProductName($productId);
            $summaries[] = array(
                'id' => (int) $productId,
                'name' => $name !== '' ? $name : ('Product #' . (int) $productId)
            );
        }
        return $summaries;
    }

    /**
     * @param string $coverage
     * @param array $products
     * @param mixed $legacyProductId
     * @return string
     */
    protected function formatProductCoverageLabel($coverage, array $products, $legacyProductId = null)
    {
        if ($coverage === 'all') {
            return 'All Products';
        }
        if ($coverage === 'legacy' && empty($products)) {
            return $this->resolveProductName($legacyProductId);
        }
        $names = array();
        foreach ($products as $product) {
            if (!empty($product['name'])) {
                $names[] = (string) $product['name'];
            }
        }
        if (empty($names)) {
            return $this->resolveProductName($legacyProductId);
        }
        return implode(', ', $names);
    }

    /**
     * Whether a team may receive a ticket for the given product.
     *
     * @param array $team
     * @param mixed $ticketProductId
     * @return array{ok:bool,message:string}
     */
    public function validateTeamProductMatch(array $team, $ticketProductId)
    {
        $ticketProductId = ($ticketProductId === null || $ticketProductId === '')
            ? 0
            : (int) $ticketProductId;
        $team = $this->attachCoverageMeta($team);
        $coverage = isset($team['product_coverage']) ? (string) $team['product_coverage'] : 'legacy';

        if ($ticketProductId <= 0) {
            return array('ok' => true, 'message' => 'Ticket has no product constraint.');
        }

        if ($coverage === 'all') {
            if (!$this->isAssignableProductId($ticketProductId)) {
                return array('ok' => false, 'message' => 'Product is not an eligible support product for this workspace.');
            }
            return array('ok' => true, 'message' => 'All-products team.');
        }

        if ($coverage === 'legacy') {
            // Preserve historical assign behavior: no hard product gate.
            return array('ok' => true, 'message' => 'Legacy general team.');
        }

        $productIds = isset($team['product_ids']) && is_array($team['product_ids'])
            ? $team['product_ids']
            : array();
        foreach ($productIds as $productId) {
            if ((int) $productId === $ticketProductId) {
                return array('ok' => true, 'message' => 'Team product coverage matches ticket.');
            }
        }

        return array(
            'ok' => false,
            'message' => 'This team is not eligible for the ticket product.'
        );
    }

    /**
     * Multi-branch aware team vs ticket branch check.
     *
     * @param array $team
     * @param mixed $ticketBranchId
     * @return array{ok:bool,message:string}
     */
    public function validateTeamBranchCoverage(array $team, $ticketBranchId)
    {
        $team = $this->attachCoverageMeta($team);
        $branchScope = isset($team['branch_scope']) ? (string) $team['branch_scope'] : 'company';
        $ticketBranchId = ($ticketBranchId === null || $ticketBranchId === '')
            ? 0
            : (int) $ticketBranchId;

        if ($branchScope === 'company') {
            return array('ok' => true, 'message' => 'Company-wide team.');
        }

        $branchIds = isset($team['branch_ids']) && is_array($team['branch_ids'])
            ? $team['branch_ids']
            : array();
        if (empty($branchIds) && !empty($team['branch_id'])) {
            $branchIds = array((int) $team['branch_id']);
        }

        if ($ticketBranchId <= 0) {
            // Historical unspecified branch: preserve explicit allow for branch teams.
            return array('ok' => true, 'message' => 'Ticket branch unspecified; branch team remains eligible under existing rules.');
        }

        foreach ($branchIds as $branchId) {
            if ((int) $branchId === $ticketBranchId) {
                return array('ok' => true, 'message' => 'Team branch coverage matches ticket.');
            }
        }

        return array(
            'ok' => false,
            'message' => 'This branch-specific team cannot handle tickets for another branch.'
        );
    }

    /**
     * @param int $productId
     * @return bool
     */
    protected function isAssignableProductId($productId)
    {
        $productId = (int) $productId;
        if ($productId <= 0) {
            return false;
        }
        foreach ($this->teamModel->listAssignableProducts($this->brandId) as $row) {
            if ((int) $row['id'] === $productId) {
                return true;
            }
        }
        return false;
    }

    /**
     * @param mixed $raw
     * @return array
     */
    protected function normalizeIdList($raw)
    {
        if ($raw === null || $raw === '') {
            return array();
        }
        if (!is_array($raw)) {
            $raw = preg_split('/\s*,\s*/', (string) $raw);
        }
        $ids = array();
        foreach ($raw as $value) {
            if (is_array($value) && isset($value['id'])) {
                $value = $value['id'];
            }
            $value = (int) $value;
            if ($value > 0) {
                $ids[$value] = $value;
            }
        }
        return array_values($ids);
    }


    /**
     * Current user.
     */
    protected function currentUserId()
    {
        $userId = session()->get('factor_user_id');

        if ($userId === null || $userId === '') {
            $userId = session()->get('user_id');
        }

        if ($userId === null || $userId === '') {
            $userId = session()->get('login_user_id');
        }

        if ($userId === null || $userId === '') {
            return null;
        }

        return (string) $userId;
    }


    /**
     * Get managed teams.
     */
    public function getManagedTeams()
    {
        $teams =
            $this->teamModel->getTeams(
                $this->brandId
            );
        $teams = $this->filterTeamsForActor($teams);

        foreach ($teams as $index => $team) {

            $teamId =
                (int) $team['id'];

            $members =
                $this->teamModel->getMembers(
                    $teamId,
                    $this->brandId
                );

            $teams[$index]['members_count'] =
                count($members);

            $teams[$index]['open_tickets'] =
                $this->getOpenTicketCount(
                    $teamId
                );

            $teams[$index]['pending_tickets'] =
                $this->getPendingTicketCount(
                    $teamId
                );

            $teams[$index]['total_tickets'] =
                $this->getTotalTicketCount(
                    $teamId
                );

            $teams[$index]['resolved_tickets'] =
                $this->getResolvedTicketCount(
                    $teamId
                );

            /*
             * UI compatibility.
             */
            $teams[$index] = $this->attachCoverageMeta($teams[$index]);

            $teams[$index]['lead'] =
                $this->resolveLeadName(
                    $team['team_lead_person_id']
                );

            $teams[$index]['assignment_enabled'] =
                !empty(
                    $team['assignment_enabled']
                );
        }

        return $teams;
    }


    /**
     * Teams and members for assignment controls, without ticket statistics.
     *
     * @return array
     */
    public function getAssignmentCatalog()
    {
        $teams = $this->filterTeamsForActor($this->teamModel->getTeams($this->brandId));
        $ids = array();
        foreach ($teams as $index => $team) {
            $teams[$index] = $this->attachCoverageMeta($team);
            if (!empty($teams[$index]['id'])) {
                $ids[] = (int) $teams[$index]['id'];
            }
        }

        $grouped = array();
        foreach ($this->teamModel->getMembersForTeams($ids, $this->brandId) as $member) {
            $teamId = isset($member['team_id']) ? (int) $member['team_id'] : 0;
            if ($teamId <= 0) {
                continue;
            }
            if (!isset($grouped[$teamId])) {
                $grouped[$teamId] = array();
            }
            $grouped[$teamId][] = $member;
        }

        $members = array();
        foreach ($teams as $team) {
            $teamId = isset($team['id']) ? (string) $team['id'] : '';
            if ($teamId === '') {
                continue;
            }
            $members[$teamId] = isset($grouped[(int) $teamId]) ? $grouped[(int) $teamId] : array();
        }

        return array(
            'teams' => $teams,
            'members' => $members
        );
    }


    /**
     * Team filters.
     */
    public function getFilterOptions()
    {
        $products = array();
        $people = array();

        try {
            $db = $this->teamModel->customerSupportDb();

            $builder = $db
                ->table('cs_products')
                ->select('id, product_code, product_name')
                ->where('deleted_at IS NULL', null, false)
                ->where('status', 'Active');

            if ($this->brandId !== null) {
                $builder->where(
                    'support_brand_id',
                    (int) $this->brandId
                );
            }

            $rows = $builder
                ->orderBy('product_name', 'ASC')
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $label = !empty($row['product_name'])
                    ? (string) $row['product_name']
                    : (string) $row['product_code'];

                if ($label !== '') {
                    $products[] = $label;
                }
            }
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support Team Product Filter Error: '
                . $e->getMessage()
            );
        }

        try {
            $people = $this->getActivePeopleOptions();
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support Team People Filter Error: '
                . $e->getMessage()
            );
        }

        $productRows = array();
        try {
            foreach ($this->teamModel->listAssignableProducts($this->brandId) as $row) {
                $label = !empty($row['product_name'])
                    ? (string) $row['product_name']
                    : (string) $row['product_code'];
                if ($label === '') {
                    continue;
                }
                $productRows[] = array(
                    'id' => (int) $row['id'],
                    'name' => $label,
                    'code' => isset($row['product_code']) ? (string) $row['product_code'] : ''
                );
            }
        } catch (\Throwable $e) {
            $productRows = array();
        }

        $branchOptions = array();
        $actorCompanyWide = false;
        try {
            $branchAdmin = new BranchAdministrationService();
            $scope = $branchAdmin->actorScope();
            $actorCompanyWide = !empty($scope['company_wide']);
            if (method_exists($branchAdmin, 'listManagedBranches')) {
                $branchOptions = $branchAdmin->listManagedBranches();
            } elseif (method_exists($branchAdmin, 'listAssignableBranches')) {
                $branchOptions = $branchAdmin->listAssignableBranches();
            }
        } catch (\Throwable $e) {
            $branchOptions = array();
        }

        return array(
            'products' => $products,
            'product_options' => $productRows,
            'branch_options' => $this->normalizeBranchOptionList($branchOptions),
            'team_levels' => array(
                array('value' => 'l1', 'label' => 'L1 — First Level Support'),
                array('value' => 'l2', 'label' => 'L2 — Technical Support'),
                array('value' => 'l3', 'label' => 'L3 — Advanced Support'),
                array('value' => 'development', 'label' => 'Development'),
                array('value' => 'general', 'label' => 'General / Other')
            ),
            'product_coverage_modes' => array(
                array('value' => 'single', 'label' => 'Single Product'),
                array('value' => 'selected', 'label' => 'Selected Products'),
                array('value' => 'all', 'label' => 'All Eligible Products')
            ),
            'branch_scopes' => array(
                array('value' => 'company', 'label' => 'All Branches (Company-wide)'),
                array('value' => 'selected', 'label' => 'Specific Branch(es)')
            ),
            'people' => $people,
            'statuses' => array(
                'Active',
                'Inactive'
            ),
            'actor_company_wide' => $actorCompanyWide
        );
    }


    /**
     * Get team.
     */
    public function getTeamById($teamId, $includeDetails = false)
    {
        $team =
            $this->teamModel->getTeamById(
                $teamId,
                $this->brandId
            );

        if (!$team) {
            return array();
        }

        $visible = $this->filterTeamsForActor(array($team));
        if (empty($visible)) {
            throw new \RuntimeException('Access denied. That team is outside your Customer Support branch authority.');
        }

        $team = $this->attachCoverageMeta($team);

        $team['lead'] =
            $this->resolveLeadName(
                $team['team_lead_person_id']
            );

        $team['assignment_enabled'] =
            !empty(
                $team['assignment_enabled']
            );

        $members =
            $this->teamModel->getMembers(
                $team['id'],
                $this->brandId
            );

        $team['members_count'] =
            count($members);

        $team['open_tickets'] =
            $this->getOpenTicketCount(
                $team['id']
            );

        $team['pending_tickets'] =
            $this->getPendingTicketCount(
                $team['id']
            );

        $team['total_tickets'] =
            $this->getTotalTicketCount(
                $team['id']
            );

        $team['resolved_tickets'] =
            $this->getResolvedTicketCount(
                $team['id']
            );

        if ($includeDetails) {
            $team['members'] =
                $this->getTeamMembers(
                    $team['id']
                );

            $filters =
                $this->getFilterOptions();

            $team['lead_options'] =
                isset($filters['people'])
                && is_array($filters['people'])
                    ? $filters['people']
                    : array();

            $team['product_options'] =
                isset($filters['product_options'])
                && is_array($filters['product_options'])
                    ? $filters['product_options']
                    : array();
            $team['branch_options'] =
                isset($filters['branch_options'])
                && is_array($filters['branch_options'])
                    ? $filters['branch_options']
                    : array();
            $team['actor_company_wide'] = !empty($filters['actor_company_wide']);
            $team['escalation_team_options'] =
                $this->listEscalationDestinationOptions((int) $team['id']);
        }

        return $team;
    }


    /**
     * Active E-Factor people available to be selected as team leads.
     *
     * Build 10D keeps the team-management UI on the central support brand
     * and removes the old hard-coded sample employee names.
     */
    protected function getActivePeopleOptions()
    {
        $db =
            $this->teamModel
                ->customerSupportDb();

        $builder =
            $db->table('cs_people')
                ->select(
                    'id,
                     factor_user_id,
                     display_name,
                     work_email,
                     employee_code,
                     department_name,
                     designation_name'
                )
                ->where(
                    'deleted_at IS NULL',
                    null,
                    false
                )
                ->where(
                    'status',
                    'Active'
                );

        if ($this->brandId !== null) {
            $builder->where(
                'support_brand_id',
                (int) $this->brandId
            );
        }

        $rows =
            $builder
                ->orderBy(
                    'display_name',
                    'ASC'
                )
                ->get()
                ->getResultArray();

        $people = array();

        foreach ($rows as $row) {
            $name =
                isset($row['display_name'])
                    ? trim(
                        (string) $row['display_name']
                    )
                    : '';

            if ($name === '') {
                continue;
            }

            $people[] = array(
                'person_id' =>
                    isset($row['id'])
                        ? (int) $row['id']
                        : 0,

                'factor_user_id' =>
                    isset($row['factor_user_id'])
                        ? (string) $row['factor_user_id']
                        : '',

                'name' =>
                    $name,

                'email' =>
                    isset($row['work_email'])
                        ? (string) $row['work_email']
                        : '',

                'employee_code' =>
                    isset($row['employee_code'])
                        ? (string) $row['employee_code']
                        : '',

                'department' =>
                    isset($row['department_name'])
                        ? (string) $row['department_name']
                        : '',

                'designation' =>
                    isset($row['designation_name'])
                        ? (string) $row['designation_name']
                        : ''
            );
        }

        return $people;
    }


    /**
     * Create team.
     */
    public function createTeam($data)
    {
        $name =
            isset($data['name'])
                ? trim((string) $data['name'])
                : '';

        if ($name === '') {
            return array();
        }

        $status =
            isset($data['status']) &&
            $data['status'] !== ''
                ? trim((string) $data['status'])
                : 'Active';

        $teamCode =
            isset($data['team_code'])
                ? trim((string) $data['team_code'])
                : '';

        if ($teamCode === '') {
            $teamCode =
                $this->generateTeamCode(
                    $name
                );
        }

        if (
            $this->teamModel->teamCodeExists(
                $teamCode,
                $this->brandId
            )
        ) {
            $teamCode =
                $this->generateTeamCode(
                    $name,
                    true
                );
        }

        $coverage = $this->normalizeProductCoverage(
            isset($data['product_coverage']) ? $data['product_coverage'] : 'single'
        );
        if ($coverage === 'legacy') {
            $coverage = 'single';
        }
        $productIds = $this->normalizeIdList(
            isset($data['product_ids']) ? $data['product_ids'] : (isset($data['products']) ? $data['products'] : array())
        );
        if (empty($productIds) && isset($data['product'])) {
            $resolved = $this->resolveProductId($data['product']);
            if ($resolved) {
                $productIds = array((int) $resolved);
            }
        }
        if ($coverage === 'single') {
            if (count($productIds) < 1) {
                throw new \RuntimeException('Select one product for a single-product team.');
            }
            $productIds = array((int) $productIds[0]);
        } elseif ($coverage === 'selected') {
            if (count($productIds) < 1) {
                throw new \RuntimeException('Select at least one product for a selected-products team.');
            }
        } else {
            $productIds = array();
        }
        foreach ($productIds as $productId) {
            if (!$this->isAssignableProductId($productId)) {
                throw new \RuntimeException('One or more selected products are not eligible for this workspace.');
            }
        }

        $branchScope = $this->normalizeBranchScope(
            isset($data['branch_scope']) ? $data['branch_scope'] : 'company'
        );
        $branchIds = $this->normalizeIdList(
            isset($data['branch_ids']) ? $data['branch_ids'] : (isset($data['branches']) ? $data['branches'] : array())
        );
        if (empty($branchIds) && array_key_exists('branch_id', $data) && $data['branch_id'] !== null && $data['branch_id'] !== '') {
            $branchIds = array((int) $data['branch_id']);
        }
        if ($branchScope === 'selected') {
            if (count($branchIds) < 1) {
                throw new \RuntimeException('Select at least one branch for a branch-specific team.');
            }
            foreach ($branchIds as $branchId) {
                $branchValidation = (new BranchValidationService())->validateWritableBranch(
                    (int) $this->brandId,
                    $branchId,
                    $this->currentUserId()
                );
                if (empty($branchValidation['ok'])) {
                    throw new \RuntimeException(
                        isset($branchValidation['message'])
                            ? (string) $branchValidation['message']
                            : 'One or more selected branches are not writable.'
                    );
                }
            }
        } else {
            $branchIds = array();
        }

        $this->requireActorBranchForWrite(
            $branchScope === 'selected' ? (int) $branchIds[0] : 0,
            $branchScope,
            $branchIds
        );

        $leadPersonId =
            $this->resolvePersonId(
                isset($data['lead'])
                    ? $data['lead']
                    : null
            );

        $primaryProductId = ($coverage === 'single' && !empty($productIds))
            ? (int) $productIds[0]
            : null;
        $primaryBranchId = ($branchScope === 'selected' && !empty($branchIds))
            ? (int) $branchIds[0]
            : null;

        $record = array(
            'support_brand_id' => $this->brandId,
            'team_code' => $teamCode,
            'name' => $name,
            'description' => isset($data['description'])
                ? trim((string) $data['description'])
                : null,
            'team_level' => $this->normalizeTeamLevel(
                isset($data['team_level']) ? $data['team_level'] : 'general'
            ),
            'product_id' => $primaryProductId,
            'product_coverage' => $coverage,
            'branch_id' => $primaryBranchId,
            'branch_scope' => $branchScope,
            'team_lead_person_id' => $leadPersonId,
            'status' => $status,
            'assignment_enabled' => isset($data['assignment_enabled'])
                ? ($data['assignment_enabled'] ? 1 : 0)
                : 1,
            'created_by_id' => $this->currentUserId(),
            'updated_by_id' => $this->currentUserId()
        );

        $db = $this->teamModel->customerSupportDb();
        $db->transStart();
        try {
            $id = $this->teamModel->createTeamRecord($record);
            if ($coverage === 'single' || $coverage === 'selected') {
                $this->teamModel->replaceTeamProducts($id, (int) $this->brandId, $productIds, $this->currentUserId());
            } else {
                $this->teamModel->replaceTeamProducts($id, (int) $this->brandId, array(), $this->currentUserId());
            }
            if ($branchScope === 'selected') {
                $this->teamModel->replaceTeamBranches($id, (int) $this->brandId, $branchIds, $this->currentUserId());
            } else {
                $this->teamModel->replaceTeamBranches($id, (int) $this->brandId, array(), $this->currentUserId());
            }
            $db->transComplete();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
        if ($db->transStatus() === false) {
            throw new \RuntimeException('Team could not be created because the database transaction failed.');
        }

        $created = $this->getTeamById($id);
        if (empty($created) || empty($created['id'])) {
            throw new \RuntimeException('Team was saved but could not be reloaded for this workspace.');
        }

        return $created;
    }


    /**
     * Update team.
     */
    public function updateTeam(
        $teamId,
        $data
    ) {
        $existing =
            $this->teamModel->getTeamById(
                $teamId,
                $this->brandId
            );

        if (!$existing) {
            return array();
        }

        $existingMeta = $this->attachCoverageMeta($existing);
        $this->requireActorBranchForWrite(
            isset($existingMeta['branch_id']) ? $existingMeta['branch_id'] : 0,
            isset($existingMeta['branch_scope']) ? $existingMeta['branch_scope'] : 'company',
            isset($existingMeta['branch_ids']) && is_array($existingMeta['branch_ids'])
                ? $existingMeta['branch_ids']
                : array()
        );

        $update = array();

        if (isset($data['name'])) {
            $name = trim((string) $data['name']);
            if ($name !== '') {
                $update['name'] = $name;
            }
        }

        if (isset($data['description'])) {
            $update['description'] = trim((string) $data['description']);
        }

        if (isset($data['team_level'])) {
            $update['team_level'] = $this->normalizeTeamLevel($data['team_level']);
        }

        if (isset($data['lead'])) {
            $update['team_lead_person_id'] = $this->resolvePersonId($data['lead']);
        }

        if (isset($data['status'])) {
            $update['status'] = trim((string) $data['status']);
        }

        if (isset($data['assignment_enabled'])) {
            $update['assignment_enabled'] = $data['assignment_enabled'] ? 1 : 0;
        }

        if (
            isset($data['escalation_enabled'])
            || array_key_exists('escalate_to_team_id', $data)
            || isset($data['escalation_method'])
        ) {
            $escalationEnabled = isset($data['escalation_enabled'])
                ? (!empty($data['escalation_enabled']) ? 1 : 0)
                : (!empty($existingMeta['escalation_enabled']) ? 1 : 0);
            $escalateToTeamId = array_key_exists('escalate_to_team_id', $data)
                ? (
                    $data['escalate_to_team_id'] === null || $data['escalate_to_team_id'] === ''
                        ? null
                        : (int) $data['escalate_to_team_id']
                )
                : (
                    isset($existingMeta['escalate_to_team_id']) && (int) $existingMeta['escalate_to_team_id'] > 0
                        ? (int) $existingMeta['escalate_to_team_id']
                        : null
                );
            $escalationMethod = $this->normalizeEscalationMethod(
                isset($data['escalation_method'])
                    ? $data['escalation_method']
                    : (isset($existingMeta['escalation_method']) ? $existingMeta['escalation_method'] : 'both')
            );

            if ($escalateToTeamId !== null && $escalateToTeamId > 0) {
                if ($escalateToTeamId === (int) $teamId) {
                    throw new \RuntimeException('A team cannot escalate to itself.');
                }
                $destination = $this->teamModel->getTeamById($escalateToTeamId, $this->brandId);
                if (empty($destination) || !empty($destination['deleted_at'])) {
                    throw new \RuntimeException('Default escalation team was not found in this workspace.');
                }
                if (
                    isset($destination['status'])
                    && strcasecmp((string) $destination['status'], 'Active') !== 0
                ) {
                    throw new \RuntimeException('Default escalation team must be Active.');
                }
                $destVisible = $this->filterTeamsForActor(array($destination));
                if (empty($destVisible)) {
                    throw new \RuntimeException(
                        'Default escalation team is outside your Customer Support branch authority.'
                    );
                }
            } else {
                $escalateToTeamId = null;
            }

            if ($escalationEnabled && ($escalateToTeamId === null || $escalateToTeamId <= 0)) {
                throw new \RuntimeException('Select a default escalation team when escalation is enabled.');
            }

            $update['escalation_enabled'] = $escalationEnabled;
            $update['escalate_to_team_id'] = $escalateToTeamId;
            $update['escalation_method'] = $escalationMethod;
        }

        $coverage = isset($existingMeta['product_coverage'])
            ? (string) $existingMeta['product_coverage']
            : 'legacy';
        $productIds = isset($existingMeta['product_ids']) && is_array($existingMeta['product_ids'])
            ? $existingMeta['product_ids']
            : array();
        $syncProducts = false;
        if (isset($data['product_coverage']) || isset($data['product_ids']) || isset($data['products']) || isset($data['product'])) {
            $syncProducts = true;
            $coverage = $this->normalizeProductCoverage(
                isset($data['product_coverage']) ? $data['product_coverage'] : $coverage
            );
            $productIds = $this->normalizeIdList(
                isset($data['product_ids']) ? $data['product_ids'] : (isset($data['products']) ? $data['products'] : array())
            );
            if (empty($productIds) && isset($data['product'])) {
                $resolved = $this->resolveProductId($data['product']);
                if ($resolved) {
                    $productIds = array((int) $resolved);
                }
            }
            if ($coverage === 'legacy') {
                // Preserve historical General Support semantics; do not invent product rows.
                $productIds = array();
            } elseif ($coverage === 'single') {
                if (count($productIds) < 1) {
                    throw new \RuntimeException('Select one product for a single-product team.');
                }
                $productIds = array((int) $productIds[0]);
            } elseif ($coverage === 'selected') {
                if (count($productIds) < 1) {
                    throw new \RuntimeException('Select at least one product for a selected-products team.');
                }
            } else {
                $productIds = array();
            }
            foreach ($productIds as $productId) {
                if (!$this->isAssignableProductId($productId)) {
                    throw new \RuntimeException('One or more selected products are not eligible for this workspace.');
                }
            }
            $update['product_coverage'] = $coverage;
            $update['product_id'] = ($coverage === 'single' && !empty($productIds))
                ? (int) $productIds[0]
                : null;
        }

        $branchScope = isset($existingMeta['branch_scope'])
            ? (string) $existingMeta['branch_scope']
            : 'company';
        $branchIds = isset($existingMeta['branch_ids']) && is_array($existingMeta['branch_ids'])
            ? $existingMeta['branch_ids']
            : array();
        $syncBranches = false;
        if (isset($data['branch_scope']) || isset($data['branch_ids']) || isset($data['branches']) || array_key_exists('branch_id', $data)) {
            $syncBranches = true;
            $branchScope = $this->normalizeBranchScope(
                isset($data['branch_scope']) ? $data['branch_scope'] : $branchScope
            );
            $branchIds = $this->normalizeIdList(
                isset($data['branch_ids']) ? $data['branch_ids'] : (isset($data['branches']) ? $data['branches'] : array())
            );
            if (empty($branchIds) && array_key_exists('branch_id', $data) && $data['branch_id'] !== null && $data['branch_id'] !== '') {
                $branchIds = array((int) $data['branch_id']);
            }
            if ($branchScope === 'selected') {
                if (count($branchIds) < 1) {
                    throw new \RuntimeException('Select at least one branch for a branch-specific team.');
                }
                foreach ($branchIds as $branchId) {
                    $branchValidation = (new BranchValidationService())->validateWritableBranch(
                        (int) $this->brandId,
                        $branchId,
                        $this->currentUserId()
                    );
                    if (empty($branchValidation['ok'])) {
                        throw new \RuntimeException(
                            isset($branchValidation['message'])
                                ? (string) $branchValidation['message']
                                : 'One or more selected branches are not writable.'
                        );
                    }
                }
            } else {
                $branchIds = array();
            }
            $update['branch_scope'] = $branchScope;
            $update['branch_id'] = ($branchScope === 'selected' && !empty($branchIds))
                ? (int) $branchIds[0]
                : null;
        }

        $this->requireActorBranchForWrite(
            $branchScope === 'selected' && !empty($branchIds) ? (int) $branchIds[0] : 0,
            $branchScope,
            $branchIds
        );

        if ($syncProducts || $syncBranches) {
            $proposed = $existingMeta;
            $proposed['product_coverage'] = $coverage;
            $proposed['product_ids'] = $productIds;
            $proposed['product_id'] = ($coverage === 'single' && !empty($productIds))
                ? (int) $productIds[0]
                : null;
            $proposed['branch_scope'] = $branchScope;
            $proposed['branch_ids'] = $branchIds;
            $proposed['branch_id'] = ($branchScope === 'selected' && !empty($branchIds))
                ? (int) $branchIds[0]
                : null;
            $this->assertCoverageUpdateCompatible((int) $teamId, $proposed);
        }

        $update['updated_by_id'] = $this->currentUserId();

        $db = $this->teamModel->customerSupportDb();
        $db->transStart();
        $success = $this->teamModel->updateTeamRecord($teamId, $update);
        if (!$success) {
            $db->transRollback();
            return array();
        }
        if ($syncProducts) {
            if ($coverage === 'single' || $coverage === 'selected') {
                $this->teamModel->replaceTeamProducts((int) $teamId, (int) $this->brandId, $productIds, $this->currentUserId());
            } else {
                // all + legacy: no selected-product junction rows
                $this->teamModel->replaceTeamProducts((int) $teamId, (int) $this->brandId, array(), $this->currentUserId());
            }
        }
        if ($syncBranches) {
            if ($branchScope === 'selected') {
                $this->teamModel->replaceTeamBranches((int) $teamId, (int) $this->brandId, $branchIds, $this->currentUserId());
            } else {
                $this->teamModel->replaceTeamBranches((int) $teamId, (int) $this->brandId, array(), $this->currentUserId());
            }
        }
        $db->transComplete();
        if ($db->transStatus() === false) {
            return array();
        }

        return $this->getTeamById($teamId);
    }


    /**
     * Safe team removal (soft-delete) with active-ticket protection.
     *
     * Does not hard-delete the team, members, or historical tickets.
     *
     * @param int|string $teamId
     * @param string|null $actorFactorUserId
     * @return array{success:bool,message:string,active_ticket_count:int}
     */
    public function removeTeam($teamId, $actorFactorUserId = null)
    {
        if ($this->brandId === null || (int) $this->brandId <= 0) {
            return array(
                'success' => false,
                'message' => 'No Customer Support brand is currently selected.',
                'active_ticket_count' => 0
            );
        }

        $existing = $this->teamModel->getTeamById(
            $teamId,
            $this->brandId
        );

        if (!$existing) {
            return array(
                'success' => false,
                'message' => 'Team not found.',
                'active_ticket_count' => 0
            );
        }

        $this->requireActorBranchForWrite(isset($existing['branch_id']) ? $existing['branch_id'] : 0);

        $activeCount = $this->getOpenTicketCount($teamId);
        if ($activeCount > 0) {
            return array(
                'success' => false,
                'message' => 'This team cannot be removed because it still has '
                    . $activeCount
                    . ' active tickets. Reassign or resolve those tickets first.',
                'active_ticket_count' => $activeCount
            );
        }

        $actor = $actorFactorUserId !== null && trim((string) $actorFactorUserId) !== ''
            ? (string) $actorFactorUserId
            : $this->currentUserId();

        $removed = $this->teamModel->softDeleteTeam(
            $teamId,
            $actor,
            $this->brandId
        );

        if (!$removed) {
            return array(
                'success' => false,
                'message' => 'Team could not be removed.',
                'active_ticket_count' => 0
            );
        }

        $teamName = isset($existing['name']) ? (string) $existing['name'] : '';
        log_message(
            'info',
            'Customer Support TEAM_REMOVED'
            . ' team_id=' . (int) $teamId
            . ' team_name=' . $teamName
            . ' brand_id=' . (int) $this->brandId
            . ' actor=' . ($actor !== null ? $actor : '')
        );

        return array(
            'success' => true,
            'message' => 'Team removed successfully. Historical tickets and members were preserved.',
            'active_ticket_count' => 0
        );
    }

    /**
     * Legacy boolean wrapper around removeTeam().
     *
     * @param int|string $teamId
     * @return bool
     */
    public function deleteTeam($teamId)
    {
        $result = $this->removeTeam($teamId);
        return !empty($result['success']);
    }


    /**
     * Team members with Build 10E routing readiness.
     */
    public function getTeamMembers($teamId)
    {
        $this->getTeamById($teamId);

        $members = $this->teamModel->getMembers(
            $teamId,
            $this->brandId
        );

        $result = array();

        foreach ($members as $member) {
            $personId = isset($member['person_id'])
                ? (int) $member['person_id']
                : 0;

            $result[] = array(
                'id' => (string) $member['id'],
                'person_id' => $personId,
                'name' => isset($member['display_name'])
                    ? $member['display_name']
                    : 'Unknown',
                'role' => isset($member['role_name']) && $member['role_name'] !== ''
                    ? $member['role_name']
                    : 'Support Agent',
                'role_key' => isset($member['role_key'])
                    ? (string) $member['role_key']
                    : '',
                'status' => isset($member['status'])
                    ? $member['status']
                    : 'Available',
                'presence_status' => isset($member['presence_status'])
                    ? $member['presence_status']
                    : null,
                'max_active_tickets' => isset($member['max_active_tickets'])
                    ? $member['max_active_tickets']
                    : 10,
                'is_primary_team' => !empty($member['is_primary_team']),
                'person_status' => isset($member['person_status'])
                    ? $member['person_status']
                    : null,
                'expertise' => isset($member['expertise']) && trim((string) $member['expertise']) !== ''
                    ? $member['expertise']
                    : (!empty($member['department_name'])
                        ? $member['department_name']
                        : 'General'),
                'department' => isset($member['department_name'])
                    ? $member['department_name']
                    : null,
                'designation' => isset($member['designation_name'])
                    ? $member['designation_name']
                    : null,
                'email' => isset($member['work_email'])
                    ? $member['work_email']
                    : null,
                'eligible_for_assignment' => !empty(
                    $member['eligible_for_assignment']
                ),
                'factor_user_id' => isset($member['factor_user_id'])
                    ? $member['factor_user_id']
                    : null,
                'employee_code' => isset($member['employee_code'])
                    ? $member['employee_code']
                    : null
            );
        }

        return $this->agentRoutingService
            ->decorateMembers($result);
    }


    /**
     * Available roles.
     */
    public function getMemberRoles()
    {
        return array(
            'Support Agent',
            'Support Specialist',
            'Product Expert'
        );
    }


    /**
     * Available statuses.
     */
    public function getMemberStatuses()
    {
        return $this->agentRoutingService
            ->getPresenceStatuses();
    }


    /**
     * Build 10E skill editor options.
     */
    public function getSkillOptions()
    {
        return $this->agentRoutingService
            ->getSkillOptions();
    }


    /**
     * Available users.
     */
    public function getAvailableMemberUsers(
        $teamId
    ) {
        $people = $this->teamModel->getAvailablePeople(
            $teamId,
            $this->brandId
        );

        $result = array();

        foreach ($people as $person) {
            $result[] = array(
                'id' => !empty($person['factor_user_id'])
                    ? $person['factor_user_id']
                    : (string) $person['id'],
                'person_id' => (int) $person['id'],
                'name' => $person['display_name'],
                'status' => $person['status'],
                'expertise' => !empty($person['department_name'])
                    ? $person['department_name']
                    : 'General',
                'department' => isset($person['department_name'])
                    ? $person['department_name']
                    : null,
                'designation' => isset($person['designation_name'])
                    ? $person['designation_name']
                    : null,
                'email' => isset($person['work_email'])
                    ? $person['work_email']
                    : null
            );
        }

        return $result;
    }


    /**
     * Add member.
     */
    public function addTeamMember(
        $teamId,
        $userId,
        $role,
        $eligibleForAssignment = false,
        array $routingData = array()
    ) {
        $team = $this->teamModel->getTeamById(
            $teamId,
            $this->brandId
        );

        if (!$team) {
            return array(
                'success' => false,
                'message' => 'Team not found.'
            );
        }

        $teamMeta = $this->attachCoverageMeta($team);
        $this->requireActorBranchForWrite(
            isset($teamMeta['branch_id']) ? $teamMeta['branch_id'] : 0,
            isset($teamMeta['branch_scope']) ? $teamMeta['branch_scope'] : 'company',
            isset($teamMeta['branch_ids']) && is_array($teamMeta['branch_ids'])
                ? $teamMeta['branch_ids']
                : array()
        );

        $role = trim((string) $role);
        if ($role === '') {
            $role = 'Support Agent';
        }
        if (!in_array($role, $this->getMemberRoles(), true)) {
            return array(
                'success' => false,
                'message' => 'Invalid member role.'
            );
        }

        $person = $this->teamModel->findPerson(
            $userId,
            $this->brandId
        );

        if (!$person) {
            return array(
                'success' => false,
                'message' =>
                    'The selected E-Factor employee is not available in the central support workspace.'
            );
        }

        if ($this->teamModel->membershipExists($teamId, $person['id'], $this->brandId)) {
            return array(
                'success' => false,
                'message' => 'This employee is already a member of this team.'
            );
        }

        $roleRecord = $this->teamModel->findRole(
            $role,
            $this->brandId
        );

        $presence = isset($routingData['presence_status'])
            ? $this->agentRoutingService->normalizePresence($routingData['presence_status'])
            : 'Available';

        $data = array(
            'support_brand_id' => $this->brandId,
            'team_id' => (int) $teamId,
            'person_id' => (int) $person['id'],
            'role_id' => $roleRecord ? (int) $roleRecord['id'] : null,
            'status' => $this->agentRoutingService->legacyStatusForPresence($presence),
            'expertise' => !empty($person['department_name'])
                ? $person['department_name']
                : 'General',
            'eligible_for_assignment' => $eligibleForAssignment ? 1 : 0,
            'joined_at' => date('Y-m-d H:i:s'),
            'created_by_id' => $this->currentUserId(),
            'updated_by_id' => $this->currentUserId()
        );

        try {
            $memberId = $this->teamModel->addMember($data);

            if (!$memberId) {
                return array(
                    'success' => false,
                    'message' => 'Unable to add team member.'
                );
            }

            $routingData['presence_status'] = $presence;

            $this->agentRoutingService->initializeMember(
                $teamId,
                $memberId,
                (int) $person['id'],
                $routingData,
                $this->currentUserId()
            );

        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support Add Team Member Error: ' . $e->getMessage()
            );

            return array(
                'success' => false,
                'message' => 'Unable to add team member.'
            );
        }

        return array(
            'success' => true,
            'member' => $this->getTeamMemberById($teamId, $memberId)
        );
    }


    /**
     * Get one member.
     */
    public function getTeamMemberById($teamId, $memberId)
    {
        $member = $this->teamModel->getMember(
            $teamId,
            $memberId,
            $this->brandId
        );

        if (!$member) {
            return array();
        }

        $base = array(
            'id' => (string) $member['id'],
            'person_id' => (int) $member['person_id'],
            'name' => isset($member['display_name']) ? $member['display_name'] : 'Unknown',
            'role' => !empty($member['role_name']) ? $member['role_name'] : 'Support Agent',
            'status' => isset($member['status']) ? $member['status'] : 'Available',
            'presence_status' => isset($member['presence_status']) ? $member['presence_status'] : null,
            'max_active_tickets' => isset($member['max_active_tickets']) ? $member['max_active_tickets'] : 10,
            'is_primary_team' => !empty($member['is_primary_team']),
            'person_status' => isset($member['person_status']) ? $member['person_status'] : null,
            'expertise' => !empty($member['expertise']) ? $member['expertise'] : 'General',
            'department' => isset($member['department_name']) ? $member['department_name'] : null,
            'designation' => isset($member['designation_name']) ? $member['designation_name'] : null,
            'email' => isset($member['work_email']) ? $member['work_email'] : null,
            'eligible_for_assignment' => !empty($member['eligible_for_assignment']),
            'factor_user_id' => isset($member['factor_user_id']) ? $member['factor_user_id'] : null,
            'employee_code' => isset($member['employee_code']) ? $member['employee_code'] : null
        );

        $decorated = $this->agentRoutingService
            ->decorateMembers(array($base));

        return isset($decorated[0]) ? $decorated[0] : array();
    }


    /**
     * Update member and Build 10E routing profile.
     */
    public function updateTeamMember($teamId, $memberId, $data)
    {
        $team = $this->teamModel->getTeamById($teamId, $this->brandId);
        if (!$team) {
            return array();
        }
        $this->requireActorBranchForWrite(isset($team['branch_id']) ? $team['branch_id'] : 0);

        $member = $this->teamModel->getMember(
            $teamId,
            $memberId,
            $this->brandId
        );

        if (!$member) {
            return array();
        }

        $update = array();

        if (isset($data['role']) && in_array($data['role'], $this->getMemberRoles(), true)) {
            $role = $this->teamModel->findRole(
                $data['role'],
                $this->brandId
            );
            $update['role_id'] = $role ? (int) $role['id'] : null;
        }

        if (isset($data['status'])) {
            $presence = trim((string) $data['status']);
            if (in_array($presence, $this->getMemberStatuses(), true)) {
                $update['status'] = $this->agentRoutingService
                    ->legacyStatusForPresence($presence);
                $data['presence_status'] = $presence;
            }
        }

        if (isset($data['eligible_for_assignment'])) {
            $update['eligible_for_assignment'] = $data['eligible_for_assignment'] ? 1 : 0;
        }

        $update['updated_by_id'] = $this->currentUserId();

        if (!empty($update)) {
            $success = $this->teamModel->updateMember(
                $memberId,
                $update,
                $this->brandId
            );

            if (!$success) {
                return array();
            }
        }

        $routingPayload = array();
        foreach (array('presence_status', 'max_active_tickets', 'is_primary_team', 'skills') as $field) {
            if (array_key_exists($field, $data)) {
                $routingPayload[$field] = $data[$field];
            }
        }

        if (!empty($routingPayload)) {
            if (!$this->agentRoutingService->updateMemberProfile(
                $teamId,
                $member,
                $routingPayload,
                $this->currentUserId()
            )) {
                return array();
            }
        }

        return $this->getTeamMemberById(
            $teamId,
            $memberId
        );
    }


    /**
     * Remove member.
     */
    public function removeTeamMember(
        $teamId,
        $memberId
    ) {
        $team = $this->teamModel->getTeamById($teamId, $this->brandId);
        if (!$team) {
            return false;
        }
        $this->requireActorBranchForWrite(isset($team['branch_id']) ? $team['branch_id'] : 0);

        $member = $this->teamModel->getMember(
            $teamId,
            $memberId,
            $this->brandId
        );

        if (!$member) {
            return false;
        }

        $personId = isset($member['person_id'])
            ? (int) $member['person_id']
            : 0;

        if (
            $personId > 0 &&
            $this->teamModel->countActiveTicketsForPerson(
                $personId,
                $this->brandId
            ) > 0
        ) {
            return false;
        }

        return $this->teamModel->softDeleteMember(
            $memberId,
            $this->currentUserId(),
            $this->brandId
        );
    }


    /**
     * Generate team code.
     */
    protected function generateTeamCode(
        $name,
        $retry = false
    ) {
        $base =
            strtoupper(
                preg_replace(
                    '/[^A-Z0-9]+/i',
                    '-',
                    trim($name)
                )
            );

        $base =
            trim(
                $base,
                '-'
            );

        if ($base === '') {
            $base = 'SUPPORT';
        }

        $prefix =
            'TEAM-' .
            substr(
                $base,
                0,
                20
            );

        if (!$retry) {
            $prefix .= '-';
        }

        $number = 1;

        do {

            $code =
                $prefix .
                str_pad(
                    (string) $number,
                    3,
                    '0',
                    STR_PAD_LEFT
                );

            $number++;

        } while (
            $this->teamModel->teamCodeExists(
                $code,
                $this->brandId
            )
        );

        return $code;
    }


    /**
     * Resolve product ID.
     */
    protected function resolveProductId(
        $value
    ) {
        if ($value === null || $value === '') {
            return null;
        }

        $db = $this->teamModel->customerSupportDb();
        $builder = $db->table('cs_products');

        if (is_numeric($value)) {
            $builder->where('id', (int) $value);
        } else {
            $builder->groupStart()
                ->where(
                    'product_code',
                    trim((string) $value)
                )
                ->orWhere(
                    'product_name',
                    trim((string) $value)
                )
                ->groupEnd();
        }

        $builder
            ->where('deleted_at IS NULL', null, false)
            ->where('status', 'Active');

        if ($this->brandId !== null) {
            $builder->where(
                'support_brand_id',
                (int) $this->brandId
            );
        }

        $product = $builder
            ->get()
            ->getRowArray();

        return $product
            ? (int) $product['id']
            : null;
    }


    /**
     * Resolve person ID.
     */
    protected function resolvePersonId(
        $value
    ) {
        if (
            $value === null ||
            trim((string) $value) === ''
        ) {
            return null;
        }

        $person =
            $this->teamModel->findPerson(
                $value,
                $this->brandId
            );

        return $person
            ? (int) $person['id']
            : null;
    }


    /**
     * Product display name.
     */
    protected function resolveProductName(
        $productId
    ) {
        if (!$productId) {
            return 'General';
        }

        $db = $this->teamModel->customerSupportDb();
        $builder = $db
            ->table('cs_products')
            ->where('id', (int) $productId)
            ->where('deleted_at IS NULL', null, false);

        if ($this->brandId !== null) {
            $builder->where(
                'support_brand_id',
                (int) $this->brandId
            );
        }

        $product = $builder
            ->get()
            ->getRowArray();

        if (!$product) {
            return 'General';
        }

        return !empty($product['product_name'])
            ? $product['product_name']
            : $product['product_code'];
    }


    /**
     * Lead display name.
     */
    protected function resolveLeadName(
        $personId
    ) {
        if (!$personId) {
            return '';
        }

        $db = $this->teamModel->customerSupportDb();
        $builder = $db
            ->table('cs_people')
            ->where('id', (int) $personId)
            ->where('deleted_at IS NULL', null, false)
            ->where('status', 'Active');

        if ($this->brandId !== null) {
            $builder->where(
                'support_brand_id',
                (int) $this->brandId
            );
        }

        $person = $builder
            ->get()
            ->getRowArray();

        return $person
            ? $person['display_name']
            : '';
    }


    /**
     * Open tickets for team.
     */
    protected function getOpenTicketCount(
        $teamId
    ) {
        return $this->ticketCount(
            $teamId,
            array(
                'New',
                'Open',
                'In Progress',
                'Pending Customer'
            )
        );
    }


    /**
     * Pending tickets for team.
     */
    protected function getPendingTicketCount(
        $teamId
    ) {
        return $this->ticketCount(
            $teamId,
            array(
                'Pending Customer'
            )
        );
    }


    /**
     * Resolved tickets for team.
     */
    protected function getResolvedTicketCount(
        $teamId
    ) {
        return $this->ticketCount(
            $teamId,
            array(
                'Resolved'
            )
        );
    }


    /**
     * Total tickets.
     */
    protected function getTotalTicketCount(
        $teamId
    ) {
        return $this->ticketCount(
            $teamId,
            null
        );
    }


    /**
     * Block coverage/branch narrowing that would leave open tickets ineligible.
     * Does not delete or move tickets; requires reassignment first.
     *
     * @param int $teamId
     * @param array $proposedTeam
     * @return void
     */
    protected function assertCoverageUpdateCompatible($teamId, array $proposedTeam)
    {
        $db = $this->teamModel->customerSupportDb();
        $builder = $db->table('cs_tickets')
            ->select('id, ticket_number, product_id, branch_id, status')
            ->where('team_id', (int) $teamId)
            ->where('deleted_at IS NULL', null, false)
            ->whereIn('status', array('New', 'Open', 'In Progress', 'Pending Customer'));
        if ($this->brandId !== null) {
            $builder->where('workspace_id', \App\Services\CustomerSupport\BrandContext::current()->resolveWorkspaceIdFor($this->brandId));
        }
        $tickets = $builder->get()->getResultArray();
        if (empty($tickets)) {
            return;
        }

        $conflicts = array();
        foreach ($tickets as $ticket) {
            $productCheck = $this->validateTeamProductMatch(
                $proposedTeam,
                isset($ticket['product_id']) ? $ticket['product_id'] : null
            );
            $branchCheck = $this->validateTeamBranchCoverage(
                $proposedTeam,
                isset($ticket['branch_id']) ? $ticket['branch_id'] : null
            );
            if (empty($productCheck['ok']) || empty($branchCheck['ok'])) {
                $conflicts[] = isset($ticket['ticket_number']) && $ticket['ticket_number'] !== ''
                    ? (string) $ticket['ticket_number']
                    : ('#' . (int) $ticket['id']);
            }
        }

        if (!empty($conflicts)) {
            $sample = array_slice($conflicts, 0, 5);
            throw new \RuntimeException(
                'Cannot narrow team product or branch coverage while '
                . count($conflicts)
                . ' open ticket(s) would become ineligible ('
                . implode(', ', $sample)
                . (count($conflicts) > 5 ? ', …' : '')
                . '). Reassign or resolve those tickets first.'
            );
        }
    }

    /**
     * Ticket count.
     */
    protected function ticketCount(
        $teamId,
        $statuses = null
    ) {
        $db =
            $this->teamModel
                ->customerSupportDb();

        $builder =
            $db->table(
                'cs_tickets'
            )
            ->where(
                'team_id',
                (int) $teamId
            )
            ->where(
                'deleted_at IS NULL',
                null,
                false
            );

        if ($this->brandId !== null) {
            $builder->where(
                'support_brand_id',
                $this->brandId
            );
        }

        if ($statuses !== null) {
            $builder->whereIn(
                'status',
                $statuses
            );
        }

        return (int)
            $builder->countAllResults();
    }


    /**
     * Person open tickets.
     */
    protected function getPersonOpenTicketCount(
        $personId
    ) {
        return $this->personTicketCount(
            $personId,
            array(
                'New',
                'Open',
                'In Progress',
                'Pending Customer'
            )
        );
    }


    /**
     * Person assigned tickets.
     */
    protected function getPersonAssignedTicketCount(
        $personId
    ) {
        return $this->personTicketCount(
            $personId,
            null
        );
    }


    /**
     * Person ticket count.
     */
    protected function personTicketCount(
        $personId,
        $statuses = null
    ) {
        $db =
            $this->teamModel
                ->customerSupportDb();

        $builder =
            $db->table(
                'cs_tickets'
            )
            ->where(
                'assigned_person_id',
                (int) $personId
            )
            ->where(
                'deleted_at IS NULL',
                null,
                false
            );

        if ($this->brandId !== null) {
            $builder->where(
                'support_brand_id',
                $this->brandId
            );
        }

        if ($statuses !== null) {
            $builder->whereIn(
                'status',
                $statuses
            );
        }

        return (int)
            $builder->countAllResults();
    }

    /**
     * Read the durable round-robin pointer.
     */
    public function getRoundRobinLastMemberId($teamId)
    {
        if ($this->brandId === null) {
            return null;
        }

        return $this->teamModel->getRoundRobinLastMemberId(
            $teamId,
            $this->brandId
        );
    }


    /**
     * Save the durable round-robin pointer.
     */
    public function saveRoundRobinLastMemberId(
        $teamId,
        $memberId
    ) {
        if ($this->brandId === null) {
            return false;
        }

        return $this->teamModel->saveRoundRobinLastMemberId(
            $teamId,
            $memberId,
            $this->brandId,
            $this->currentUserId()
        );
    }
}
