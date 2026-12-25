<?php

namespace App\Models\CustomerSupport;

/**
 * TeamModel
 *
 * Database-backed Customer Support teams and team members.
 *
 * Tables:
 *     cs_teams
 *     cs_team_members
 *
 * PHP 7.4 compatible.
 */
class TeamModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_teams';

    protected $primaryKey = 'id';

    protected $returnType = 'array';

    protected $allowedFields = array(
        'branch_id',
        'branch_scope',
        'workspace_id',
        'team_code',
        'name',
        'description',
        'team_level',
        'product_id',
        'product_coverage',
        'team_lead_person_id',
        'status',
        'assignment_enabled',
        'escalation_enabled',
        'escalate_to_team_id',
        'escalation_method',
        'created_by_id',
        'updated_by_id',
        'created_at',
        'updated_at',
        'deleted_at'
    );

    protected $useTimestamps = true;

    protected $createdField = 'created_at';

    protected $updatedField = 'updated_at';


    /**
     * Get teams owned by the current Customer Support brand.
     *
     * Build 10D deliberately removes the old NULL-brand fallback from team
     * execution paths so E-Factor support cannot accidentally consume legacy
     * or customer-scoped teams.
     */
    public function getTeams($brandId = null)
    {
        $builder = $this->builder();

        $builder->where(
            'deleted_at IS NULL',
            null,
            false
        );

        if ($brandId !== null) {
            $builder->where('workspace_id',
                (int) $brandId
            );
        }

        return $builder
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();
    }


    /**
     * Get one team by ID.
     */
    public function getTeamById($teamId, $brandId = null)
    {
        if ($teamId === null || $teamId === '') {
            return null;
        }

        $builder = $this->builder()
            ->where('id', (int) $teamId)
            ->where(
                'deleted_at IS NULL',
                null,
                false
            );

        if ($brandId !== null) {
            $builder->where('workspace_id',
                (int) $brandId
            );
        }

        $team = $builder
            ->get()
            ->getRowArray();

        return $team ?: null;
    }


    /**
     * Check whether a team code exists.
     * Includes soft-deleted rows because uq_cs_team_code is brand+code for all rows.
     */
    public function teamCodeExists(
        $teamCode,
        $brandId = null,
        $ignoreId = null
    ) {
        $builder = $this->builder()
            ->where(
                'team_code',
                trim((string) $teamCode)
            );

        if ($brandId !== null) {
            $builder->where('workspace_id',
                (int) $brandId
            );
        } else {
            $builder->where(
                'workspace_id IS NULL',
                null,
                false
            );
        }

        if ($ignoreId !== null) {
            $builder->where(
                'id !=',
                (int) $ignoreId
            );
        }

        return $builder->countAllResults() > 0;
    }


    /**
     * Insert team.
     *
     * @throws \RuntimeException
     */
    public function createTeamRecord(array $data)
    {
        $ok = $this->insert($data);
        $id = (int) $this->getInsertID();
        if (!$ok || $id <= 0) {
            $dbError = $this->db->error();
            $message = 'Team could not be saved.';
            if (is_array($dbError) && !empty($dbError['message'])) {
                $message .= ' ' . (string) $dbError['message'];
            }
            $this->logTeamLifecycle(
                'create',
                0,
                isset($data['created_by_id']) ? $data['created_by_id'] : null,
                'failed',
                array(
                    'name' => isset($data['name']) ? (string) $data['name'] : '',
                    'product_coverage' => isset($data['product_coverage']) ? (string) $data['product_coverage'] : ''
                )
            );
            throw new \RuntimeException($message);
        }

        $this->logTeamLifecycle(
            'create',
            $id,
            isset($data['created_by_id']) ? $data['created_by_id'] : null,
            'ok',
            array(
                'name' => isset($data['name']) ? (string) $data['name'] : '',
                'product_coverage' => isset($data['product_coverage']) ? (string) $data['product_coverage'] : '',
                'team_level' => isset($data['team_level']) ? (string) $data['team_level'] : '',
                'branch_scope' => isset($data['branch_scope']) ? (string) $data['branch_scope'] : '',
                'status' => isset($data['status']) ? (string) $data['status'] : ''
            )
        );

        return $id;
    }


    /**
     * Update team.
     */
    public function updateTeamRecord(
        $teamId,
        array $data
    ) {
        return $this->update(
            (int) $teamId,
            $data
        );
    }


    /**
     * Soft-delete / deactivate a team for a brand.
     * Never hard-deletes. Disables assignment and sets deleted_at.
     *
     * @param int|string $teamId
     * @param string|null $updatedBy
     * @param int|null $brandId
     * @return bool
     */
    public function softDeleteTeam(
        $teamId,
        $updatedBy = null,
        $brandId = null
    ) {
        // Block probe/CLI cleanup from wiping newly created teams unless explicitly armed.
        // Browser Remove Team runs under Apache/FPM (non-CLI) and remains allowed.
        if (PHP_SAPI === 'cli' && getenv('CS_ALLOW_TEAM_DISPOSE') !== '1') {
            $this->logTeamLifecycle(
                'soft_delete_blocked',
                (int) $teamId,
                $updatedBy,
                'cli_cleanup_disabled',
                array('workspace_id' => $this->resolveWorkspaceId($brandId))
            );
            throw new \RuntimeException(
                'CLI team soft-delete is disabled. Set CS_ALLOW_TEAM_DISPOSE=1 only for proven probe-owned IDs.'
            );
        }

        $data = array(
            'status' => 'Inactive',
            'assignment_enabled' => 0,
            'deleted_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        );

        if ($updatedBy !== null && $updatedBy !== '') {
            $data['updated_by_id'] =
                (string) $updatedBy;
        }

        $builder = $this->builder()
            ->where('id', (int) $teamId)
            ->where(
                'deleted_at IS NULL',
                null,
                false
            );

        if ($brandId !== null) {
            $builder->where('workspace_id',
                (int) $brandId
            );
        }

        $ok = (bool) $builder->update($data);
        $this->logTeamLifecycle(
            'soft_delete',
            (int) $teamId,
            $updatedBy,
            $ok ? 'updated' : 'no_row',
            array('workspace_id' => $this->resolveWorkspaceId($brandId))
        );

        return $ok;
    }

    /**
     * Narrow lifecycle audit for team create/delete (no secrets).
     *
     * @param string $action
     * @param int $teamId
     * @param string|null $actor
     * @param string $outcome
     * @param array $meta
     * @return void
     */
    protected function logTeamLifecycle($action, $teamId, $actor, $outcome, array $meta = array())
    {
        $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 8);
        $frames = array();
        foreach ($trace as $frame) {
            if (empty($frame['file'])) {
                continue;
            }
            $file = str_replace('\\', '/', (string) $frame['file']);
            // Keep Customer Support + local probe callers only.
            if (strpos($file, '/CustomerSupport/') === false
                && strpos($file, '/customerSupport/') === false
                && strpos($file, '/writable/tmp_cs_') === false
            ) {
                continue;
            }
            $frames[] = basename($file)
                . ':'
                . (isset($frame['line']) ? (int) $frame['line'] : 0)
                . (isset($frame['function']) ? (' ' . $frame['function']) : '');
            if (count($frames) >= 5) {
                break;
            }
        }

        $line = '[' . date('Y-m-d H:i:s') . '] '
            . $action
            . ' team_id=' . (int) $teamId
            . ' actor=' . ($actor !== null && $actor !== '' ? (string) $actor : '-')
            . ' outcome=' . (string) $outcome
            . ' meta=' . json_encode($meta)
            . ' via=' . implode(' <- ', $frames)
            . PHP_EOL;

        $path = WRITEPATH . 'logs/cs_teams_lifecycle.log';
        @file_put_contents($path, $line, FILE_APPEND);
    }


    /**
     * Get team members.
     */
    public function getMembers(
        $teamId,
        $brandId = null
    ) {
        $builder = $this->db->table('cs_team_members');

        $builder
            ->select(
                'cs_team_members.*,
                 cs_people.display_name,
                 cs_people.work_email,
                 cs_people.factor_user_id,
                 cs_people.erp_user_id,
                 cs_people.employee_code,
                 cs_people.department_name,
                 cs_people.designation_name,
                 cs_people.status AS person_status,
                 cs_people.workspace_id AS person_support_brand_id,
                 cs_roles.role_key,
                 cs_roles.role_name'
            )
            ->join(
                'cs_people',
                'cs_people.id = cs_team_members.person_id',
                'inner'
            )
            ->join(
                'cs_roles',
                'cs_roles.id = cs_team_members.role_id',
                'left'
            )
            ->where(
                'cs_team_members.team_id',
                (int) $teamId
            )
            ->where(
                'cs_team_members.deleted_at IS NULL',
                null,
                false
            )
            ->where(
                'cs_people.deleted_at IS NULL',
                null,
                false
            )
            ->where(
                'cs_people.status',
                'Active'
            );

        if ($brandId !== null) {
            $builder
                ->where(
                    'cs_team_members.workspace_id',
                    (int) $brandId
                )
                ->where(
                    'cs_people.workspace_id',
                    (int) $brandId
                );
        }

        return $builder
            ->orderBy(
                'cs_people.display_name',
                'ASC'
            )
            ->get()
            ->getResultArray();
    }


    /**
     * Members for several teams in one query.
     *
     * @param array $teamIds
     * @param int|null $brandId
     * @return array
     */
    public function getMembersForTeams(array $teamIds, $brandId = null)
    {
        $teamIds = array_values(array_unique(array_filter(array_map('intval', $teamIds))));
        if (empty($teamIds)) {
            return array();
        }

        $builder = $this->db->table('cs_team_members');
        $builder
            ->select(
                'cs_team_members.*,
                 cs_people.display_name,
                 cs_people.work_email,
                 cs_people.factor_user_id,
                 cs_people.erp_user_id,
                 cs_people.employee_code,
                 cs_people.department_name,
                 cs_people.designation_name,
                 cs_people.status AS person_status,
                 cs_people.workspace_id AS person_support_brand_id,
                 cs_roles.role_key,
                 cs_roles.role_name'
            )
            ->join('cs_people', 'cs_people.id = cs_team_members.person_id', 'inner')
            ->join('cs_roles', 'cs_roles.id = cs_team_members.role_id', 'left')
            ->whereIn('cs_team_members.team_id', $teamIds)
            ->where('cs_team_members.deleted_at IS NULL', null, false)
            ->where('cs_people.deleted_at IS NULL', null, false)
            ->where('cs_people.status', 'Active');

        if ($brandId !== null) {
            $builder
                ->where('cs_team_members.workspace_id', (int) $brandId)
                ->where('cs_people.workspace_id', (int) $brandId);
        }

        return $builder
            ->orderBy('cs_people.display_name', 'ASC')
            ->get()
            ->getResultArray();
    }


    /**
     * Get one member.
     */
    public function getMember(
        $teamId,
        $memberId,
        $brandId = null
    ) {
        $builder = $this->db->table('cs_team_members');

        $builder
            ->select(
                'cs_team_members.*,
                 cs_people.display_name,
                 cs_people.work_email,
                 cs_people.factor_user_id,
                 cs_people.erp_user_id,
                 cs_people.employee_code,
                 cs_people.department_name,
                 cs_people.designation_name,
                 cs_people.status AS person_status,
                 cs_people.workspace_id AS person_support_brand_id,
                 cs_roles.role_key,
                 cs_roles.role_name'
            )
            ->join(
                'cs_people',
                'cs_people.id = cs_team_members.person_id',
                'inner'
            )
            ->join(
                'cs_roles',
                'cs_roles.id = cs_team_members.role_id',
                'left'
            )
            ->where(
                'cs_team_members.team_id',
                (int) $teamId
            )
            ->where(
                'cs_team_members.id',
                (int) $memberId
            )
            ->where(
                'cs_team_members.deleted_at IS NULL',
                null,
                false
            )
            ->where(
                'cs_people.deleted_at IS NULL',
                null,
                false
            )
            ->where(
                'cs_people.status',
                'Active'
            );

        if ($brandId !== null) {
            $builder
                ->where(
                    'cs_team_members.workspace_id',
                    (int) $brandId
                )
                ->where(
                    'cs_people.workspace_id',
                    (int) $brandId
                );
        }

        $member = $builder
            ->get()
            ->getRowArray();

        return $member ?: null;
    }


    /**
     * Check membership.
     */
    public function membershipExists(
        $teamId,
        $personId,
        $brandId = null
    ) {
        $builder = $this->db
            ->table('cs_team_members')
            ->where(
                'team_id',
                (int) $teamId
            )
            ->where(
                'person_id',
                (int) $personId
            )
            ->where(
                'deleted_at IS NULL',
                null,
                false
            );

        if ($brandId !== null) {
            $builder->where('workspace_id',
                (int) $brandId
            );
        }

        return $builder->countAllResults() > 0;
    }


    /**
     * Add member.
     */
    public function addMember(
        array $data
    ) {
        $builder =
            $this->db->table(
                'cs_team_members'
            );

        $builder->insert($data);

        return (int)
            $this->db->insertID();
    }


    /**
     * Update member.
     */
    public function updateMember(
        $memberId,
        array $data,
        $brandId = null
    ) {
        $builder = $this->db
            ->table('cs_team_members')
            ->where(
                'id',
                (int) $memberId
            );

        if ($brandId !== null) {
            $builder->where('workspace_id',
                (int) $brandId
            );
        }

        return $builder->update($data);
    }


    /**
     * Soft delete member.
     */
    public function softDeleteMember(
        $memberId,
        $updatedBy = null,
        $brandId = null
    ) {
        $data = array(
            'status' => 'Inactive',
            'eligible_for_assignment' => 0,
            'deleted_at' => date('Y-m-d H:i:s')
        );

        if ($updatedBy !== null && $updatedBy !== '') {
            $data['updated_by_id'] =
                (string) $updatedBy;
        }

        return $this->updateMember(
            $memberId,
            $data,
            $brandId
        );
    }


    /**
     * Find a Customer Support person.
     *
     * Supports:
     *
     * - numeric person ID
     * - factor_user_id
     * - erp_user_id
     * - employee_code
     */
    public function findPerson(
        $identifier,
        $brandId = null
    ) {
        if (
            $identifier === null ||
            $identifier === ''
        ) {
            return null;
        }

        $builder = $this->db->table('cs_people');

        $builder->groupStart()
            ->where(
                'id',
                is_numeric($identifier)
                    ? (int) $identifier
                    : 0
            )
            ->orWhere(
                'factor_user_id',
                (string) $identifier
            )
            ->orWhere(
                'erp_user_id',
                (string) $identifier
            )
            ->orWhere(
                'employee_code',
                (string) $identifier
            )
            ->groupEnd();

        $builder
            ->where(
                'deleted_at IS NULL',
                null,
                false
            )
            ->where(
                'status',
                'Active'
            );

        if ($brandId !== null) {
            $builder->where('workspace_id',
                (int) $brandId
            );
        }

        $person = $builder
            ->get()
            ->getRowArray();

        return $person ?: null;
    }


    /**
     * Return active people that can be added.
     */
    public function getAvailablePeople(
        $teamId,
        $brandId = null
    ) {
        $builder = $this->db->table('cs_people p');

        $builder
            ->select(
                'p.id,
                 p.display_name,
                 p.work_email,
                 p.factor_user_id,
                 p.erp_user_id,
                 p.employee_code,
                 p.status,
                 p.department_name,
                 p.designation_name'
            )
            ->where(
                'p.deleted_at IS NULL',
                null,
                false
            )
            ->where(
                'p.status',
                'Active'
            );

        if ($brandId !== null) {
            $builder->where(
                'p.workspace_id',
                (int) $brandId
            );
        }

        $subQuery = $this->db
            ->table('cs_team_members tm')
            ->select('tm.person_id')
            ->where(
                'tm.team_id',
                (int) $teamId
            )
            ->where(
                'tm.deleted_at IS NULL',
                null,
                false
            );

        if ($brandId !== null) {
            $subQuery->where(
                'tm.workspace_id',
                (int) $brandId
            );
        }

        $compiled = $subQuery->getCompiledSelect();

        $builder->where(
            'p.id NOT IN (' . $compiled . ')',
            null,
            false
        );

        return $builder
            ->orderBy(
                'p.display_name',
                'ASC'
            )
            ->get()
            ->getResultArray();
    }


    /**
     * Find role by role name.
     */
    public function findRole(
        $roleName,
        $brandId = null
    ) {
        $builder =
            $this->db->table(
                'cs_roles'
            );

        $builder
            ->where(
                'role_name',
                trim((string) $roleName)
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

        if ($brandId !== null) {
            $builder->groupStart()
                ->where('workspace_id',
                    (int) $brandId
                )
                ->orWhere(
                    'workspace_id IS NULL',
                    null,
                    false
                )
                ->groupEnd();
        }

        $role =
            $builder
                ->get()
                ->getRowArray();

        return $role ?: null;
    }

    /**
     * Read the persistent round-robin pointer for a team.
     *
     * Returns NULL when Build 10D schema has not been installed yet.
     */
    public function getRoundRobinLastMemberId(
        $teamId,
        $brandId
    ) {
        if (
            !$this->db->tableExists(
                'cs_team_assignment_state'
            )
        ) {
            return null;
        }

        $row = $this->db
            ->table('cs_team_assignment_state')
            ->select('last_member_id')
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('team_id', (int) $teamId)
            ->get()
            ->getRowArray();

        if (
            !$row ||
            empty($row['last_member_id'])
        ) {
            return null;
        }

        return (int) $row['last_member_id'];
    }


    /**
     * Persist the round-robin pointer.
     */
    public function saveRoundRobinLastMemberId(
        $teamId,
        $memberId,
        $brandId,
        $updatedBy = null
    ) {
        if (
            !$this->db->tableExists(
                'cs_team_assignment_state'
            )
        ) {
            return false;
        }

        $table = $this->db->table(
            'cs_team_assignment_state'
        );

        $existing = $table
            ->select('id')
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('team_id', (int) $teamId)
            ->get()
            ->getRowArray();

        $data = array(
            'last_member_id' => (int) $memberId,
            'updated_by_id' => $updatedBy !== null
                ? (string) $updatedBy
                : null,
            'updated_at' => date('Y-m-d H:i:s')
        );

        if ($existing && !empty($existing['id'])) {
            return $this->db
                ->table('cs_team_assignment_state')
                ->where('id', (int) $existing['id'])
                ->update($data);
        }

        $data['workspace_id'] = $this->resolveWorkspaceId($brandId);
        $data['team_id'] = (int) $teamId;
        $data['created_at'] = date('Y-m-d H:i:s');

        return (bool) $this->db
            ->table('cs_team_assignment_state')
            ->insert($data);
    }


    /**
     * Count active tickets assigned to one person.
     */
    public function countActiveTicketsForPerson(
        $personId,
        $brandId
    ) {
        return (int) $this->db
            ->table('cs_tickets')
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('assigned_person_id', (int) $personId)
            ->where('deleted_at IS NULL', null, false)
            ->whereNotIn(
                'status',
                array('Resolved', 'Closed')
            )
            ->countAllResults();
    }

    /**
     * @return bool
     */
    public function teamProductsTableReady()
    {
        static $ready = null;
        if ($ready !== null) {
            return $ready;
        }
        try {
            $ready = $this->db->tableExists('cs_team_products');
        } catch (\Throwable $e) {
            $ready = false;
        }
        return (bool) $ready;
    }

    /**
     * @return bool
     */
    public function teamBranchesTableReady()
    {
        static $ready = null;
        if ($ready !== null) {
            return $ready;
        }
        try {
            $ready = $this->db->tableExists('cs_team_branches');
        } catch (\Throwable $e) {
            $ready = false;
        }
        return (bool) $ready;
    }

    /**
     * @param int $teamId
     * @param int|null $brandId
     * @return array
     */
    public function getTeamProductIds($teamId, $brandId = null)
    {
        if (!$this->teamProductsTableReady()) {
            return array();
        }
        $builder = $this->db->table('cs_team_products')
            ->select('product_id')
            ->where('team_id', (int) $teamId);
        if ($brandId !== null) {
            $builder->where('workspace_id', $this->resolveWorkspaceId($brandId));
        }
        $ids = array();
        foreach ($builder->get()->getResultArray() as $row) {
            $id = isset($row['product_id']) ? (int) $row['product_id'] : 0;
            if ($id > 0) {
                $ids[] = $id;
            }
        }
        return array_values(array_unique($ids));
    }

    /**
     * @param int $teamId
     * @param int $brandId
     * @param array $productIds
     * @param string|null $actorId
     * @return void
     */
    public function replaceTeamProducts($teamId, $brandId, array $productIds, $actorId = null)
    {
        if (!$this->teamProductsTableReady()) {
            return;
        }
        $teamId = (int) $teamId;
        $brandId = (int) $brandId;
        $this->db->table('cs_team_products')->where('team_id', $teamId)->delete();
        $now = date('Y-m-d H:i:s');
        $seen = array();
        foreach ($productIds as $productId) {
            $productId = (int) $productId;
            if ($productId <= 0 || isset($seen[$productId])) {
                continue;
            }
            $seen[$productId] = true;
            $this->db->table('cs_team_products')->insert(array(
                'workspace_id' => $this->resolveWorkspaceId($brandId),
                'team_id' => $teamId,
                'product_id' => $productId,
                'created_at' => $now,
                'created_by_id' => $actorId !== null && $actorId !== '' ? (string) $actorId : null
            ));
        }
    }

    /**
     * @param int $teamId
     * @param int|null $brandId
     * @return array
     */
    public function getTeamBranchIds($teamId, $brandId = null)
    {
        if (!$this->teamBranchesTableReady()) {
            return array();
        }
        $select = $this->db->fieldExists('branch_id', 'cs_team_branches')
            ? 'branch_id, legacy_factor_branch_id'
            : 'factor_branch_id';
        $builder = $this->db->table('cs_team_branches')
            ->select($select)
            ->where('team_id', (int) $teamId);
        if ($brandId !== null) {
            $builder->where('workspace_id', $this->resolveWorkspaceId($brandId));
        }
        $ids = array();
        foreach ($builder->get()->getResultArray() as $row) {
            if (!empty($row['branch_id']) && \App\Services\CustomerSupport\OrganizationId::isFactorBranchCode($row['branch_id'])) {
                $ids[] = \App\Services\CustomerSupport\OrganizationId::normalizeBranch($row['branch_id']);
                continue;
            }
            // Unresolved legacy numeric probes are not Factor BH codes — omit from active scope.
        }
        return array_values(array_unique($ids));
    }

    /**
     * @param int $teamId
     * @param int $brandId
     * @param array $branchIds Factor BH… codes
     * @param string|null $actorId
     * @return void
     */
    public function replaceTeamBranches($teamId, $brandId, array $branchIds, $actorId = null)
    {
        if (!$this->teamBranchesTableReady()) {
            return;
        }
        $teamId = (int) $teamId;
        $brandId = (int) $brandId;
        $this->db->table('cs_team_branches')->where('team_id', $teamId)->delete();
        $now = date('Y-m-d H:i:s');
        $seen = array();
        foreach ($branchIds as $branchId) {
            $bh = \App\Services\CustomerSupport\OrganizationId::normalizeBranch($branchId);
            if ($bh === '' || $bh === 'all' || isset($seen[$bh])) {
                continue;
            }
            $seen[$bh] = true;
            $payload = array(
                'workspace_id' => $this->resolveWorkspaceId($brandId),
                'team_id' => $teamId,
                'created_at' => $now,
                'created_by_id' => $actorId !== null && $actorId !== '' ? (string) $actorId : null
            );
            if ($this->db->fieldExists('branch_id', 'cs_team_branches')) {
                $payload['branch_id'] = $bh;
            } else {
                // Pre-Build-53 schema only accepted numeric Factor branch ids.
                continue;
            }
            $this->db->table('cs_team_branches')->insert($payload);
        }
    }

    /**
     * Active support-enabled products for a brand (and shared/global Active rows when brand-scoped).
     *
     * @param int|null $brandId
     * @return array
     */
    public function listAssignableProducts($brandId = null)
    {
        $builder = $this->db->table('cs_products')
            ->select('id, product_code, product_name, workspace_id, status')
            ->where('deleted_at IS NULL', null, false)
            ->where('status', 'Active');
        if ($brandId !== null && (int) $brandId > 0) {
            $builder->groupStart()
                ->where('workspace_id', $this->resolveWorkspaceId($brandId))
                ->orWhere('workspace_id IS NULL', null, false)
                ->groupEnd();
        }
        return $builder->orderBy('product_name', 'ASC')->get()->getResultArray();
    }
}
