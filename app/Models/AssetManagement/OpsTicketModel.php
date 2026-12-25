<?php

namespace App\Models\AssetManagement;

/**
 * Operational lifecycle tickets (transfer, return, maintenance, damage/loss, etc.).
 * PHP 7.4 compatible — no typed properties.
 */
class OpsTicketModel extends AssetManagementBaseModel
{
    protected $table = 'amserp_ops_tickets';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $allowedFields = array();

    /** @var array */
    protected static $typePrefixes = array(
        'transfer' => 'TRF',
        'return' => 'RET',
        'maintenance' => 'MNT',
        'damage_loss' => 'DMG',
        'warranty' => 'WAR',
        'disposal' => 'DSP',
        'audit' => 'AUD',
        'exit_clearance' => 'EXT',
    );

    /** @var array */
    protected static $validTypes = array(
        'transfer', 'return', 'maintenance', 'damage_loss',
        'warranty', 'disposal', 'audit', 'exit_clearance',
    );

    /** @var array */
    protected static $staffCreatable = array(
        'transfer', 'return', 'maintenance', 'exit_clearance',
    );

    /** @var array */
    protected static $openStatuses = array(
        'draft', 'submitted', 'pending_lead', 'in_progress', 'disposal_in_progress', 'finance_pending', 'approved', 'acknowledged', 'pending',
        'under_review', 'more_info_required', 'waiting_handover', 'received_for_repair',
        'under_diagnosis', 'waiting_warranty', 'waiting_finance',
        'waiting_procurement',         'waiting_parts', 'under_repair', 'vendor_service',
        'testing', 'on_hold', 'finance_rejected', 'returned_to_service', 'repair_work_completed',
    );

    /** Extended statuses used by maintenance / repair / warranty tickets. */
    protected static $allStatuses = array(
        'submitted', 'pending_lead', 'under_review', 'more_info_required', 'approved', 'rejected',
        'waiting_handover', 'received_for_repair', 'under_diagnosis',
        'waiting_warranty', 'waiting_finance', 'waiting_procurement',
        'waiting_parts', 'under_repair', 'vendor_service', 'testing',
        'resolved', 'returned_to_service', 'repair_work_completed', 'beyond_repair', 'cancelled', 'closed',
        'completed', 'in_progress', 'disposal_in_progress', 'finance_pending', 'acknowledged', 'on_hold', 'finance_rejected', 'pending',
    );

    /** Resolve employee by AMS user id or Grid / employee code. */
    public function resolveEmployee(array $user, $employeeUserId = 0, $gridOrCode = '', $nameHint = '')
    {
        $brandId = $this->brandId($user);
        $employees = (new AssetManagementUserModel())->employees($brandId, trim((string) $gridOrCode) !== '' ? trim((string) $gridOrCode) : trim((string) $nameHint));
        $employeeUserId = (int) $employeeUserId;
        $gridOrCode = trim((string) $gridOrCode);
        $nameHint = strtolower(trim((string) $nameHint));

        foreach ($employees as $emp) {
            if ($employeeUserId > 0 && (int) ($emp['id'] ?? 0) === $employeeUserId) {
                return $emp;
            }
        }
        if ($gridOrCode !== '') {
            $needle = strtolower($gridOrCode);
            foreach ($employees as $emp) {
                $code = strtolower((string) ($emp['employee_code'] ?? $emp['grid_id'] ?? ''));
                $tag = strtolower((string) ($emp['tag_uid'] ?? ''));
                if ($code === $needle || $tag === $needle) {
                    return $emp;
                }
            }
        }
        if ($nameHint !== '') {
            foreach ($employees as $emp) {
                if (strtolower((string) ($emp['name'] ?? '')) === $nameHint) {
                    return $emp;
                }
            }
        }
        return null;
    }

    public function ensureSchema()
    {
        return (new SchemaInstaller())->assertCompatible();
    }

    public function validTypes()
    {
        return self::$validTypes;
    }

    public function staffCreatableTypes()
    {
        return self::$staffCreatable;
    }

    public function normalizeType($type)
    {
        $type = strtolower(trim((string) $type));
        if ($type === 'repair' || $type === 'repairs' || $type === 'maintenance-repair') {
            $type = 'maintenance';
        }
        if ($type === 'damage' || $type === 'loss' || $type === 'damage-loss') {
            $type = 'damage_loss';
        }
        if ($type === 'exit' || $type === 'exit-clearance') {
            $type = 'exit_clearance';
        }
        if ($type === 'returns' || $type === 'returns-recovery' || $type === 'recovery') {
            $type = 'return';
        }
        return in_array($type, self::$validTypes, true) ? $type : '';
    }

    public function listTickets($brandId, $type, $filters = array(), $user = null)
    {
        $this->ensureSchema();
        $type = $this->normalizeType($type);
        if ($type === '') {
            throw new \InvalidArgumentException('A valid ticket type is required.');
        }

        try {
            if (!$this->db->tableExists($this->table)) {
                return array('rows' => array(), 'summary' => $this->emptySummary());
            }
        } catch (\Throwable $e) {
            return array('rows' => array(), 'summary' => $this->emptySummary());
        }

        $builder = $this->db->table($this->table)
            ->where('brand_id', (int) $brandId)
            ->where('ticket_type', $type)
            ->where('deleted', 0);

        if ($this->isStaffUser($user)) {
            $actorId = $this->actorId($user);
            $isLead = $this->isTeamLeadUser($user);
            $departmentId = (int) (is_array($user) ? ($user['department_id'] ?? 0) : 0);
            // Staff see their own requests. Team Leads also see pending requests
            // from their department; destination acknowledgment is not part of this workflow.
            if ($type === 'return') {
                $builder->groupStart()
                    ->where('employee_user_id', $actorId)
                    ->orWhere('created_by_user_id', $actorId)
                    ->orLike('details_json', '"return_requested_by_user_id":' . $actorId)
                    ->groupEnd();
            } elseif ($type === 'transfer') {
                // Members cannot raise transfers, but they must see tickets their
                // Team Lead (or Admin) created for assets they hold or receive.
                $builder->groupStart()
                    ->where('employee_user_id', $actorId)
                    ->orWhere('created_by_user_id', $actorId);
                foreach ($this->jsonIntMatchFragments('from_employee_user_id', $actorId) as $fragment) {
                    $builder->orLike('details_json', $fragment);
                }
                foreach ($this->jsonIntMatchFragments('to_employee_user_id', $actorId) as $fragment) {
                    $builder->orLike('details_json', $fragment);
                }
                if ($isLead) {
                    $builder->orGroupStart()
                        ->where('status', 'pending_lead');
                    if ($departmentId > 0) {
                        $builder->like('details_json', '"requester_department_id":' . $departmentId);
                    }
                    $builder->groupEnd();
                }
                $builder->groupEnd();
            } else {
                $builder->groupStart()
                    ->where('employee_user_id', $actorId);
                // Physical repairs from team members awaiting Lead review belong in
                // Team Requests — not in the Lead's personal Repairs list.
                $builder->groupEnd();
            }
        } elseif (!empty($filters['employee_user_id'])) {
            $builder->where('employee_user_id', (int) $filters['employee_user_id']);
        }

        // Admin Physical Repairs: pending_lead stays in Team Requests until Lead forwards
        // (except when explicitly requesting history or a single status).
        $queue = strtolower(trim((string) ($filters['queue'] ?? 'active')));
        if ($queue === '' || $queue === 'open') {
            $queue = 'active';
        }
        if ($type === 'exit_clearance') {
            if ($queue === 'history') {
                $builder->whereIn('status', array('completed', 'closed', 'cancelled', 'rejected'));
            } elseif ($queue === 'active') {
                $builder->whereNotIn('status', array('completed', 'closed', 'cancelled', 'rejected'));
            }
        }
        if (!$this->isStaffUser($user) && $type === 'maintenance' && $queue === 'active') {
            $builder->whereNotIn('status', array('pending_lead', 'more_info_required'));
        }

        $status = strtolower(trim((string) ($filters['status'] ?? '')));
        if ($type === 'maintenance' && !empty($filters['repair_only'])) {
            if ($queue === 'history') {
                $statusList = RrWorkflowStatus::repairTerminalStatuses();
                if ($status !== '') {
                    $expanded = RrWorkflowStatus::expandHistoryOutcomeFilter($status);
                    if (is_array($expanded) && $expanded) {
                        $statusList = array_values(array_intersect($statusList, $expanded));
                        if (!$statusList) {
                            $statusList = $expanded;
                        }
                    }
                }
                $builder->whereIn('status', $statusList);
            } elseif ($queue === 'active') {
                $statusList = $status !== ''
                    ? RrWorkflowStatus::expandRepairStatusFilter($status)
                    : RrWorkflowStatus::repairActiveStatuses();
                // Admin active queue excludes lead-stage rows (Team Requests owns them).
                if (!$this->isStaffUser($user)) {
                    $statusList = array_values(array_diff($statusList, array('pending_lead', 'more_info_required')));
                }
                if ($statusList) {
                    $builder->whereIn('status', $statusList);
                } else {
                    $builder->where('id', 0);
                }
            } elseif ($status !== '') {
                $builder->where('status', $status);
            }
        } elseif ($status !== '') {
            $builder->where('status', $status);
        }

        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if ($dateFrom !== '') {
            $builder->where('created_at >=', $dateFrom . ' 00:00:00');
        }
        if ($dateTo !== '') {
            $builder->where('created_at <=', $dateTo . ' 23:59:59');
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $builder->groupStart()
                ->like('ticket_no', $search)
                ->orLike('asset_id', $search)
                ->orLike('asset_name', $search)
                ->orLike('employee_name', $search)
                ->orLike('reason', $search)
                ->groupEnd();
        }

        $rows = $builder->orderBy('id', 'DESC')->limit(300)->get()->getResultArray();
        foreach ($rows as &$row) {
            $row = $this->hydrateRow($row);
            if (is_array($user)) {
                $row = $type === 'maintenance'
                    ? $this->decorateRepairRow($user, $row)
                    : $this->decorateOperationalRow($user, $row);
            }
        }
        unset($row);

        $rows = $this->filterTicketRows($rows, $type, $filters);

        // Staff keep transfers they requested or that move assets they hold/receive.
        // Team Leads also retain their departmental pending_lead review queue.
        if ($this->isStaffUser($user) && $type === 'transfer') {
            $actorId = $this->actorId($user);
            $isLead = $this->isTeamLeadUser($user);
            $departmentId = (int) (is_array($user) ? ($user['department_id'] ?? 0) : 0);
            $rows = array_values(array_filter($rows, function ($row) use ($actorId, $isLead, $departmentId) {
                if ($this->transferTicketInvolvesUser($row, $actorId)) {
                    return true;
                }
                $status = strtolower((string) ($row['status'] ?? ''));
                $requestDepartmentId = (int) ($row['details']['requester_department_id'] ?? 0);
                return $isLead
                    && $status === 'pending_lead'
                    && $departmentId > 0
                    && $requestDepartmentId === $departmentId;
            }));
        }

        $summary = $this->summarizeRows($rows);
        if ($type === 'maintenance' && !empty($filters['repair_only']) && is_array($user)) {
            $summary = array_merge($summary, $this->repairQueueKpis((int) $brandId, $user, $filters));
        }

        return array(
            'rows' => $rows,
            'summary' => $summary,
            'ticket_type' => $type,
            'queue' => $queue,
            'total' => count($rows),
        );
    }

    /**
     * Team Lead inbox: physical repairs raised by team members (not the Lead's own).
     * Used by Team Requests — never mixed into the Lead's personal Repairs list.
     *
     * @param array $filters Optional: search, approval_status, asset_type, limit, page
     */
    public function listTeamLeadRepairs(array $user, array $filters = array())
    {
        $this->ensureSchema();
        $limit = max(1, min(100, (int) ($filters['limit'] ?? 50)));
        $page = max(1, (int) ($filters['page'] ?? 1));
        $empty = array(
            'rows' => array(),
            'summary' => array(
                'total' => 0,
                'pending_lead' => 0,
                'forwarded' => 0,
                'rejected' => 0,
                'in_progress' => 0,
                'completed' => 0,
            ),
            'pagination' => array('page' => 1, 'pages' => 1, 'total' => 0, 'limit' => $limit),
        );

        if (!$this->isTeamLeadUser($user)) {
            return $empty;
        }

        try {
            if (!$this->db->tableExists($this->table)) {
                return $empty;
            }
        } catch (\Throwable $e) {
            return $empty;
        }

        $brandId = $this->brandId($user);
        $deptId = (int) ($user['department_id'] ?? 0);
        $teamIds = (new AssetManagementUserModel())->teamMemberIds(
            $brandId,
            $deptId,
            $this->actorId($user)
        );
        if (empty($teamIds)) {
            return $empty;
        }

        $builder = $this->db->table($this->table)
            ->where('brand_id', $brandId)
            ->where('ticket_type', 'maintenance')
            ->where('deleted', 0)
            ->whereIn('employee_user_id', $teamIds);

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $builder->groupStart()
                ->like('ticket_no', $search)
                ->orLike('asset_id', $search)
                ->orLike('asset_name', $search)
                ->orLike('employee_name', $search)
                ->orLike('reason', $search)
                ->groupEnd();
        }

        $assetType = strtolower(trim((string) ($filters['asset_type'] ?? '')));
        if ($assetType === 'physical' || $assetType === 'digital') {
            $builder->where('asset_nature', $assetType);
        }

        $all = $builder->orderBy('id', 'DESC')->limit(500)->get()->getResultArray();
        $mapped = array();
        $summary = $empty['summary'];

        foreach ($all as $raw) {
            $row = $this->hydrateRow($raw);
            $row = $this->decorateRepairRow($user, $row);
            $status = strtolower((string) ($row['status'] ?? ''));
            $nature = strtolower((string) ($row['asset_nature'] ?? ($row['details']['asset_nature'] ?? 'physical')));
            $issue = strtolower((string) (($row['details']['issue_type'] ?? 'repair')));
            if ($nature === 'digital' || $issue === 'preventive') {
                continue;
            }

            $approval = 'in_progress';
            $fulfill = $status;
            if (in_array($status, array('pending_lead', 'more_info_required'), true)) {
                $approval = 'pending_lead';
            } elseif (in_array($status, array('submitted', 'under_review'), true)) {
                $approval = 'pending';
            } elseif (in_array($status, array('rejected', 'cancelled'), true)) {
                $approval = 'rejected';
            } elseif (in_array($status, array('completed', 'closed', 'resolved'), true)) {
                $approval = 'approved';
                $fulfill = 'completed';
            } elseif (in_array($status, array('beyond_repair'), true)) {
                $approval = 'approved';
                $fulfill = 'beyond_repair';
            } else {
                $approval = 'approved';
            }

            $summary['total']++;
            if ($approval === 'pending_lead') {
                $summary['pending_lead']++;
            } elseif ($approval === 'pending') {
                $summary['forwarded']++;
            } elseif ($approval === 'rejected') {
                $summary['rejected']++;
            } elseif ($fulfill === 'completed') {
                $summary['completed']++;
            } else {
                $summary['in_progress']++;
            }

            $approvalFilter = strtolower(trim((string) ($filters['approval_status'] ?? '')));
            if ($approvalFilter !== '') {
                $ok = false;
                if ($approvalFilter === 'pending_lead' && $approval === 'pending_lead') {
                    $ok = true;
                } elseif (in_array($approvalFilter, array('forwarded', 'pending'), true) && $approval === 'pending') {
                    $ok = true;
                } elseif ($approvalFilter === 'rejected' && $approval === 'rejected') {
                    $ok = true;
                } elseif (in_array($approvalFilter, array('in_progress', 'approved'), true)
                    && $approval === 'approved' && $fulfill !== 'completed'
                ) {
                    $ok = true;
                } elseif ($approvalFilter === 'completed' && $fulfill === 'completed') {
                    $ok = true;
                }
                if (!$ok) {
                    continue;
                }
            }

            $details = is_array($row['details'] ?? null) ? $row['details'] : array();
            $mapped[] = array(
                'id' => (int) $row['id'],
                'inbox_type' => 'repair',
                'request_kind' => 'Physical repair',
                'request_no' => (string) ($row['ticket_no'] ?? ''),
                'requester_name' => (string) ($details['raised_by_name'] ?? $row['employee_name'] ?? ''),
                'employee_code' => (string) ($row['employee_code'] ?? ''),
                'department_name' => (string) ($details['department_name'] ?? ''),
                'asset_name' => (string) ($row['asset_name'] ?? ''),
                'asset_category' => (string) ($row['asset_id'] ?? ''),
                'asset_type' => $nature === 'digital' ? 'digital' : 'physical',
                'quantity' => null,
                'priority' => (string) ($row['priority'] ?? 'normal'),
                'approval_status' => $approval,
                'fulfillment_status' => $fulfill === 'completed' ? 'completed' : (string) ($row['staff_status'] ?? $status),
                'can_lead_review' => in_array($status, array('pending_lead', 'more_info_required'), true),
                'submitted_at' => (string) ($row['created_at'] ?? ''),
                'created_at' => (string) ($row['created_at'] ?? ''),
                'updated_at' => (string) ($row['updated_at'] ?? ''),
                'ops_ticket' => $row,
            );
        }

        $total = count($mapped);
        $pages = max(1, (int) ceil($total / max(1, $limit)));
        $slice = array_slice($mapped, ($page - 1) * $limit, $limit);

        return array(
            'rows' => $slice,
            'summary' => $summary,
            'pagination' => array(
                'page' => $page,
                'pages' => $pages,
                'total' => $total,
                'limit' => $limit,
            ),
        );
    }

    /**
     * Unified Team Lead inbox: asset requests + team physical repairs.
     */
    public function listTeamLeadInbox(array $user, array $filters = array())
    {
        $limit = max(1, min(100, (int) ($filters['limit'] ?? 25)));
        $page = max(1, (int) ($filters['page'] ?? 1));
        $kind = strtolower(trim((string) ($filters['request_type'] ?? '')));
        $includeAsset = ($kind === '' || $kind === 'asset_request' || $kind === 'asset');
        $includeRepair = ($kind === '' || $kind === 'repair' || $kind === 'physical_repair');
        $includeRenewal = ($kind === '' || $kind === 'digital_renewal' || $kind === 'renewal' || $kind === 'upgrade');

        $fetchFilters = $filters;
        $fetchFilters['limit'] = 500;
        $fetchFilters['page'] = 1;

        $assetRows = array();
        $assetSummary = array(
            'total' => 0, 'pending_lead' => 0, 'forwarded' => 0, 'rejected' => 0, 'in_progress' => 0, 'completed' => 0,
        );
        if ($includeAsset) {
            $assetData = (new AssetRequestModel())->listTeamRequests($user, $fetchFilters);
            $assetSummary = is_array($assetData['summary'] ?? null) ? $assetData['summary'] : $assetSummary;
            foreach (($assetData['rows'] ?? array()) as $r) {
                $r['inbox_type'] = 'asset_request';
                $r['request_kind'] = 'Asset request';
                $r['sort_at'] = (string) ($r['submitted_at'] ?? $r['created_at'] ?? $r['updated_at'] ?? '');
                $assetRows[] = $r;
            }
        }

        $repairRows = array();
        $repairSummary = array(
            'total' => 0, 'pending_lead' => 0, 'forwarded' => 0, 'rejected' => 0, 'in_progress' => 0, 'completed' => 0,
        );
        if ($includeRepair) {
            $repairData = $this->listTeamLeadRepairs($user, $fetchFilters);
            $repairSummary = is_array($repairData['summary'] ?? null) ? $repairData['summary'] : $repairSummary;
            foreach (($repairData['rows'] ?? array()) as $r) {
                $r['sort_at'] = (string) ($r['submitted_at'] ?? $r['created_at'] ?? $r['updated_at'] ?? '');
                $repairRows[] = $r;
            }
        }

        $renewalRows = array();
        $renewalSummary = array(
            'total' => 0, 'pending_lead' => 0, 'forwarded' => 0, 'rejected' => 0, 'in_progress' => 0, 'completed' => 0,
        );
        if ($includeRenewal) {
            $renewalData = (new RenewalRequestModel())->listTeamLeadRenewals($user, $fetchFilters);
            $renewalSummary = is_array($renewalData['summary'] ?? null) ? $renewalData['summary'] : $renewalSummary;
            foreach (($renewalData['rows'] ?? array()) as $r) {
                $r['sort_at'] = (string) ($r['submitted_at'] ?? $r['created_at'] ?? $r['updated_at'] ?? '');
                $renewalRows[] = $r;
            }
        }

        $merged = array_merge($assetRows, $repairRows, $renewalRows);
        usort($merged, static function ($a, $b) {
            return strcmp((string) ($b['sort_at'] ?? ''), (string) ($a['sort_at'] ?? ''));
        });

        $summary = array(
            'total' => (int) ($assetSummary['total'] ?? 0) + (int) ($repairSummary['total'] ?? 0) + (int) ($renewalSummary['total'] ?? 0),
            'pending_lead' => (int) ($assetSummary['pending_lead'] ?? 0) + (int) ($repairSummary['pending_lead'] ?? 0) + (int) ($renewalSummary['pending_lead'] ?? 0),
            'forwarded' => (int) ($assetSummary['forwarded'] ?? 0) + (int) ($repairSummary['forwarded'] ?? 0) + (int) ($renewalSummary['forwarded'] ?? 0),
            'rejected' => (int) ($assetSummary['rejected'] ?? 0) + (int) ($repairSummary['rejected'] ?? 0) + (int) ($renewalSummary['rejected'] ?? 0),
            'in_progress' => (int) ($assetSummary['in_progress'] ?? 0) + (int) ($repairSummary['in_progress'] ?? 0) + (int) ($renewalSummary['in_progress'] ?? 0),
            'completed' => (int) ($assetSummary['completed'] ?? 0) + (int) ($repairSummary['completed'] ?? 0) + (int) ($renewalSummary['completed'] ?? 0),
        );

        // When filtering by stage, totals in summary above are unfiltered source totals for
        // asset/repair buckets; prefer count of merged filtered rows for total displayed.
        $filteredTotal = count($merged);
        if (trim((string) ($filters['approval_status'] ?? '')) !== '' || trim((string) ($filters['search'] ?? '')) !== '') {
            $summary['total'] = $filteredTotal;
        }

        $pages = max(1, (int) ceil($filteredTotal / max(1, $limit)));
        $slice = array_slice($merged, ($page - 1) * $limit, $limit);

        return array(
            'rows' => $slice,
            'summary' => $summary,
            'pagination' => array(
                'page' => $page,
                'pages' => $pages,
                'total' => $filteredTotal,
                'limit' => $limit,
            ),
        );
    }

    public function createTicket($user, $type, $data)
    {
        $this->ensureSchema();
        $type = $this->normalizeType($type);
        if ($type === '') {
            throw new \InvalidArgumentException('A valid ticket type is required.');
        }

        $brandId = $this->brandId($user);
        if ($brandId <= 0) {
            throw new \InvalidArgumentException('Brand context is required.');
        }

        $isStaff = $this->isStaffUser($user);
        if ($isStaff && !in_array($type, self::$staffCreatable, true)) {
            throw new \RuntimeException('You are not allowed to create this ticket type.');
        }

        $assetId = trim((string) ($data['asset_id'] ?? ''));
        $assetName = trim((string) ($data['asset_name'] ?? ''));
        $reason = trim((string) ($data['reason'] ?? ''));
        if ($reason === '' && $type !== 'exit_clearance') {
            throw new \InvalidArgumentException('Reason is required.');
        }

        $nature = strtolower(trim((string) ($data['asset_nature'] ?? 'physical')));
        if (!in_array($nature, array('physical', 'digital'), true)) {
            $nature = 'physical';
        }

        $priority = strtolower(trim((string) ($data['priority'] ?? 'normal')));
        if (!in_array($priority, array('low', 'normal', 'high', 'urgent'), true)) {
            $priority = 'normal';
        }

        $employeeUserId = (int) ($data['employee_user_id'] ?? 0);
        $employeeName = trim((string) ($data['employee_name'] ?? ''));
        $employeeCode = trim((string) ($data['employee_code'] ?? ''));

        if ($isStaff) {
            $employeeUserId = $this->actorId($user);
            $employeeName = $this->actorName($user);
            $employeeCode = (string) ($user['employee_code'] ?? $user['external_user_id'] ?? $user['id'] ?? '');
        } elseif ($employeeUserId <= 0) {
            $employeeUserId = $this->actorId($user);
            if ($employeeName === '') {
                $employeeName = $this->actorName($user);
            }
        }

        $details = isset($data['details']) && is_array($data['details'])
            ? $data['details']
            : (isset($data['details_json']) ? $data['details_json'] : array());
        if (is_string($details)) {
            $decoded = json_decode($details, true);
            $details = is_array($decoded) ? $decoded : array();
        }
        if (!is_array($details)) {
            $details = array();
        }
        if ($type === 'transfer') {
            $details['requester_department_id'] = (int) ($user['department_id'] ?? 0);
            $details['requester_department_name'] = (string) ($user['department_name'] ?? '');
            $details['requester_branch_id'] = (int) ($user['branch_id'] ?? 0);
            $details['requester_branch_name'] = (string) ($user['branch_name'] ?? '');
        }

        // Merge common optional detail keys from the flat payload.
        foreach (array(
            'to_location', 'to_employee', 'to_employee_user_id', 'to_employee_grid_id', 'to_employee_name',
            'to_department', 'to_branch', 'from_assignment_id',
            'incident_type', 'return_condition', 'issue_type', 'preferred_date',
            'claim_type', 'vendor', 'disposal_method', 'residual_value',
            'audit_scope', 'findings', 'checklist',
            'incident_at', 'incident_location', 'police_reference', 'witnesses', 'immediate_action',
            'disposal_reason', 'eligibility_notes', 'data_bearing',
            'last_working_date', 'clearance_checklist',
            'problem_type', 'severity', 'issue_started_at', 'asset_usability', 'symptoms',
            'service_route', 'assignment_scope', 'department_name', 'location_name',
            'building', 'floor', 'room_area', 'registration_id', 'from_assignment_id',
            'warranty_status', 'on_site_service',
        ) as $key) {
            if (isset($data[$key]) && !isset($details[$key])) {
                $details[$key] = $data[$key];
            }
        }

        if ($type === 'transfer') {
            $details = $this->normalizeTransferDetails($user, $details, $assetId, $isStaff);
            $assetId = (string) ($details['asset_id'] ?? $assetId);
            $assetName = (string) ($details['asset_name'] ?? $assetName);
            $nature = (string) ($details['asset_nature'] ?? $nature);
        }
        if ($type === 'return') {
            $details = $this->normalizeReturnDetails($user, $details, $assetId, $assetName, $nature, $isStaff, $employeeUserId);
            $assetId = (string) ($details['asset_id'] ?? $assetId);
            $assetName = (string) ($details['asset_name'] ?? $assetName);
            $nature = (string) ($details['asset_nature'] ?? $nature);
            if (!empty($details['employee_user_id'])) {
                $employeeUserId = (int) $details['employee_user_id'];
                $employeeName = (string) ($details['employee_name'] ?? $employeeName);
                $employeeCode = (string) ($details['employee_code'] ?? $employeeCode);
            }
        }
        if ($type === 'maintenance' || $type === 'warranty') {
            // Staff/leads may only raise physical REPAIR tickets — never scheduled/preventive maintenance.
            if ($type === 'maintenance') {
                $reqKind = strtolower(trim((string) ($data['request_kind'] ?? $details['request_kind'] ?? $data['issue_type'] ?? $details['issue_type'] ?? '')));
                $blockedKinds = array(
                    'scheduled', 'scheduled_maintenance', 'preventive', 'preventive_maintenance',
                    'maintenance_schedule', 'routine', 'service_contract',
                );
                if (in_array($reqKind, $blockedKinds, true)) {
                    throw new \RuntimeException('Scheduled maintenance is automatic and cannot be requested. Use Repair for physical issues, or Digital Renewals for subscriptions.');
                }
                $details['repair_only'] = true;
                $details['ticket_kind'] = 'repair';
                if ($isStaff) {
                    $details['staff_may_not_request_scheduled_maintenance'] = true;
                }
            }
            $details = $this->normalizeMaintenanceDetails($user, $details, $assetId, $assetName, $nature, $isStaff, $type);
            $assetId = (string) ($details['asset_id'] ?? $assetId);
            $assetName = (string) ($details['asset_name'] ?? $assetName);
            $nature = (string) ($details['asset_nature'] ?? $nature);
            if (!empty($details['from_employee_user_id'])) {
                $employeeUserId = (int) $details['from_employee_user_id'];
                $employeeName = (string) ($details['from_employee_name'] ?? $employeeName);
                $employeeCode = (string) ($details['from_employee_code'] ?? $employeeCode);
            }
            if (!empty($details['severity'])) {
                $mapPri = array('low' => 'low', 'medium' => 'normal', 'high' => 'high', 'critical' => 'urgent');
                $sev = strtolower((string) $details['severity']);
                if (isset($mapPri[$sev])) {
                    $priority = $mapPri[$sev];
                }
            }
        }
        if ($type === 'damage_loss') {
            $incidentType = strtolower(trim((string) ($details['incident_type'] ?? 'damage')));
            if (!in_array($incidentType, array('damage', 'loss', 'theft'), true)) {
                throw new \InvalidArgumentException('Incident type must be Damage, Loss, or Theft.');
            }
            if ($assetId === '') {
                throw new \InvalidArgumentException('Select the affected asset.');
            }
            $registration = (new AssetRegistryModel())->findRegistration($brandId, $assetId);
            if (!$registration) {
                throw new \RuntimeException('The incident asset is not registered in Asset Tracking.');
            }
            if ($isStaff) {
                $assigned = (new AssetRegistryModel())->listAssignedToUser($brandId, $this->actorId($user), 200);
                $allowed = false;
                foreach ($assigned as $candidate) {
                    if ((string) ($candidate['asset_id'] ?? '') === (string) ($registration['display_asset_id'] ?? $assetId)) {
                        $allowed = true;
                        break;
                    }
                }
                if (!$allowed) {
                    throw new \RuntimeException('You may report an incident only for an asset assigned to you.');
                }
            }
            $assetId = (string) ($registration['display_asset_id'] ?? $assetId);
            $assetName = (string) ($registration['asset_name'] ?? $assetName);
            $nature = (string) ($registration['asset_nature'] ?? $nature);
            $details['incident_type'] = $incidentType;
            $details['registration_id'] = (int) ($registration['id'] ?? 0);
            $details['lifecycle_label'] = 'Reported';
        }
        if ($type === 'disposal') {
            if ($assetId === '') {
                throw new \InvalidArgumentException('Select an asset for disposal review.');
            }
            $registration = (new AssetRegistryModel())->findRegistration($brandId, $assetId);
            if (!$registration) {
                throw new \RuntimeException('The disposal asset is not registered in Asset Tracking.');
            }
            if (in_array(strtolower((string) ($registration['lifecycle_status'] ?? '')), array('disposal_pending', 'disposed', 'retired', 'lost'), true)) {
                throw new \RuntimeException('This asset is not eligible for a new disposal case.');
            }
            $assetId = (string) ($registration['display_asset_id'] ?? $assetId);
            $assetName = (string) ($registration['asset_name'] ?? $assetName);
            $nature = (string) ($registration['asset_nature'] ?? $nature);
            $details['registration_id'] = (int) ($registration['id'] ?? 0);
            $details['lifecycle_label'] = 'Disposal Requested';
            $duplicate = $this->db->table($this->table)
                ->select('id, ticket_no')
                ->where('brand_id', $brandId)
                ->where('ticket_type', 'disposal')
                ->where('asset_id', $assetId)
                ->where('deleted', 0)
                ->whereNotIn('status', array('completed', 'closed', 'rejected', 'cancelled'))
                ->get(1)->getRowArray();
            if ($duplicate) {
                throw new \RuntimeException(
                    'An active disposal case already exists for this asset'
                    . (!empty($duplicate['ticket_no']) ? ': ' . $duplicate['ticket_no'] : '.')
                );
            }
        }
        if ($type === 'exit_clearance') {
            $lastWorkingDate = trim((string) ($details['last_working_date'] ?? ''));
            if ($employeeUserId <= 0) {
                throw new \InvalidArgumentException('Select an employee for Asset Exit Clearance.');
            }
            // AMS owns Asset Exit Clearance. HRMS is an optional linked source, not
            // a prerequisite for an Asset Admin to start the workflow.
            if (empty($details['hrms_source'])) {
                (new ExitClearanceModel())->assertMayCreateLocal($user);
            } elseif ((int) ($details['erp_request_id'] ?? 0) <= 0
                || strtolower((string) ($details['source_module'] ?? '')) !== 'hrms'
            ) {
                throw new \RuntimeException('A valid HRMS common-request link is required.');
            } elseif ($lastWorkingDate === '') {
                throw new \InvalidArgumentException('HRMS Exit Clearance is missing the last working date.');
            }
            $duplicate = $this->db->table($this->table)
                ->select('id, ticket_no')
                ->where('brand_id', $brandId)
                ->where('ticket_type', 'exit_clearance')
                ->where('employee_user_id', $employeeUserId)
                ->where('deleted', 0)
                ->whereNotIn('status', array('completed', 'closed', 'rejected', 'cancelled'))
                ->get(1)->getRowArray();
            if ($duplicate) {
                throw new \RuntimeException(
                    'An active exit-clearance case already exists for this employee'
                    . (!empty($duplicate['ticket_no']) ? ': ' . $duplicate['ticket_no'] : '.')
                );
            }
            $details['clearance_employee_user_id'] = $employeeUserId;
            $details['clearance_employee_name'] = $employeeName;
            $details['asset_snapshot'] = (new AssetRegistryModel())->listExitClearanceAssignments($brandId, $employeeUserId, 200);
            $details['clearance_assets'] = array();
            $requestedAt = date('Y-m-d H:i:s');
            foreach ($details['asset_snapshot'] as $clearanceAsset) {
                if (!is_array($clearanceAsset) || (int) ($clearanceAsset['assignment_id'] ?? 0) <= 0) {
                    continue;
                }
                $clearanceAsset['clearance_status'] = 'requested';
                $clearanceAsset['requested_at'] = $requestedAt;
                $details['clearance_assets'][] = $clearanceAsset;
            }
            $details['clearance_progress'] = array(
                'total' => count($details['clearance_assets']),
                'pending' => count($details['clearance_assets']),
                'submitted' => 0,
                'received' => 0,
            );
            $details['clearance_stage'] = count($details['clearance_assets']) > 0 ? 'awaiting_employee_submission' : 'ready_to_close';
            $details['submission_requested_at'] = $requestedAt;
            $details['submission_requested_by_user_id'] = $this->actorId($user);
            $details['submission_requested_by_name'] = $this->actorName($user);
            $details['lifecycle_label'] = count($details['clearance_assets']) > 0
                ? 'Awaiting Employee Submission'
                : 'No Assigned Assets — Ready to Close';
        }

        $now = date('Y-m-d H:i:s');
        $prefix = self::$typePrefixes[$type];
        $ticketNo = $this->nextNumber($this->table, 'ticket_no', $prefix . '-', $brandId);

        $initialStatus = 'submitted';
        // Only Team Leads may create staff transfer requests; they go straight to Admin.
        if ($type === 'transfer' && $isStaff && empty($details['admin_direct'])) {
            if (!$this->isTeamLeadUser($user)) {
                throw new \RuntimeException('Only a Team Lead can request asset transfers for themselves or their team.');
            }
            $initialStatus = 'submitted';
            $details['request_origin'] = 'team_lead_request';
            $details['lead_initiated'] = true;
            $details['lead_reviewed_at'] = $now;
            $details['lead_reviewed_by_user_id'] = $this->actorId($user);
            $details['lead_reviewed_by_name'] = $this->actorName($user);
        }
        // Physical repair:
        // - Normal staff → Team Lead first (pending_lead)
        // - Team Lead / Manager (self or for team) → Admin directly (submitted)
        if ($type === 'maintenance' && $isStaff) {
            $holderId = (int) ($details['from_employee_user_id'] ?? $employeeUserId);
            $isLead = $this->isTeamLeadUser($user);
            $actorId = $this->actorId($user);
            $details['raised_by_user_id'] = $actorId;
            $details['raised_by_name'] = $this->actorName($user);
            $details['raised_for_user_id'] = $holderId > 0 ? $holderId : $actorId;
            $details['raised_for_name'] = (string) ($details['from_employee_name'] ?? $employeeName);
            $details['requester_department_id'] = (int) ($user['department_id'] ?? $details['requester_department_id'] ?? 0);
            $details['requester_department_name'] = (string) ($user['department_name'] ?? $details['requester_department_name'] ?? '');
            if ($isLead) {
                $initialStatus = 'submitted';
                $forSelf = $holderId <= 0 || $holderId === $actorId;
                $details['request_origin'] = $forSelf ? 'team_lead_self' : 'team_lead_for_member';
                $details['lead_initiated'] = true;
                $details['lead_reviewed_at'] = $now;
                $details['lead_reviewed_by_user_id'] = $actorId;
                $details['lead_reviewed_by_name'] = $this->actorName($user);
                $details['lifecycle_label'] = 'Pending Admin Review';
            } else {
                $initialStatus = 'pending_lead';
                $details['request_origin'] = 'employee_request';
                $details['lifecycle_label'] = 'Pending Lead Review';
            }
            $details['timeline'] = is_array($details['timeline'] ?? null) ? $details['timeline'] : array();
            $details['timeline'][] = array(
                'at' => $now,
                'event' => 'created',
                'status' => $initialStatus,
                'by' => $this->actorName($user),
                'by_user_id' => $actorId,
                'note' => $isLead
                    ? ($holderId > 0 && $holderId !== $actorId
                        ? 'Team Lead raised repair for team member — sent directly to Asset Admin.'
                        : 'Team Lead raised repair — sent directly to Asset Admin.')
                    : 'Repair request submitted for Team Lead review.',
            );
        }
        // Admin-initiated recovery: notify the holder; staff returns, then Admin unassigns.
        if ($type === 'return' && !$isStaff && (($details['initiated_by'] ?? '') === 'admin_recovery')) {
            $initialStatus = 'approved';
            $details['admin_requested_return'] = true;
            $details['return_requested_by_user_id'] = $this->actorId($user);
            $details['return_requested_by_name'] = $this->actorName($user);
            $details['admin_notified_staff_at'] = $now;
        }
        if ($type === 'transfer' && !$isStaff && !empty($details['admin_direct'])) {
            $initialStatus = 'approved';
        }
        if (!isset($details['timeline']) || !is_array($details['timeline'])) {
            $details['timeline'] = array();
        }
        if (!$details['timeline']) {
            $details['timeline'][] = array(
                'at' => $now,
                'event' => 'created',
                'status' => $initialStatus,
                'by' => $this->actorName($user),
                'by_user_id' => $this->actorId($user),
                'note' => $type === 'damage_loss'
                    ? 'Incident reported for investigation.'
                    : ($type === 'disposal' ? 'Disposal review requested.' : ($type === 'exit_clearance' ? 'Asset submission requested from the employee.' : 'Ticket created.')),
            );
        }

        $row = array(
            'brand_id' => $brandId,
            'ticket_no' => $ticketNo,
            'ticket_type' => $type,
            'asset_id' => $assetId !== '' ? $assetId : null,
            'asset_name' => $assetName,
            'asset_nature' => $nature,
            'employee_user_id' => $employeeUserId > 0 ? $employeeUserId : null,
            'employee_name' => $employeeName,
            'employee_code' => $employeeCode,
            'status' => $initialStatus,
            'priority' => $priority,
            'reason' => $reason,
            'details_json' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'resolution' => null,
            'erp_request_id' => $type === 'exit_clearance' && !empty($details['erp_request_id'])
                ? (int) $details['erp_request_id'] : null,
            'source_module' => $type === 'exit_clearance' && !empty($details['source_module'])
                ? strtolower((string) $details['source_module']) : null,
            'source_reference' => $type === 'exit_clearance'
                ? (string) ($details['erp_request_no'] ?? '') : null,
            'integration_sync_status' => $type === 'exit_clearance' && !empty($details['hrms_source'])
                ? 'pending' : 'not_required',
            'integration_last_error' => null,
            'integration_last_attempt_at' => null,
            'created_by_user_id' => $this->actorId($user),
            'updated_by_user_id' => $this->actorId($user),
            'created_at' => $now,
            'updated_at' => $now,
            'deleted' => 0,
        );

        $this->db->table($this->table)->insert($row);
        $id = (int) $this->db->insertID();
        return $this->findTicket($brandId, $id);
    }

    public function updateStatus($user, $id, $status, $data = array())
    {
        $this->ensureSchema();
        $brandId = $this->brandId($user);
        $id = (int) $id;
        $status = strtolower(trim((string) $status));

        if (!in_array($status, self::$allStatuses, true)) {
            throw new \InvalidArgumentException('Invalid status.');
        }

        $existing = $this->findTicket($brandId, $id);
        if (!$existing) {
            throw new \RuntimeException('Ticket not found.');
        }

        $ticketType = (string) ($existing['ticket_type'] ?? '');
        $current = strtolower((string) ($existing['status'] ?? ''));
        $details = is_array($existing['details'] ?? null) ? $existing['details'] : array();
        $actorId = $this->actorId($user);
        $isStaff = $this->isStaffUser($user);

        if ($isStaff) {
            $isOwner = (int) ($existing['employee_user_id'] ?? 0) === $actorId;
            $isLead = $this->isTeamLeadUser($user);

            if ($status === 'cancelled') {
                $requestedBy = (int) ($details['return_requested_by_user_id'] ?? 0);
                $createdBy = (int) ($existing['created_by_user_id'] ?? 0);
                $isAdminRecovery = ($details['initiated_by'] ?? '') === 'admin_recovery'
                    || !empty($details['admin_requested_return']);
                if ($ticketType === 'return' && $isAdminRecovery) {
                    throw new \RuntimeException('Admin-raised return requests can only be cancelled by Admin.');
                }
                $mayCancel = $isOwner
                    || $requestedBy === $actorId
                    || $createdBy === $actorId;
                if ($ticketType === 'return' && $mayCancel) {
                    // Staff holder, requester, or Team Lead who raised the return may cancel.
                } elseif (!$isOwner) {
                    throw new \RuntimeException('You can only cancel your own tickets.');
                }
            } elseif ($ticketType === 'transfer' && $isLead && $current === 'pending_lead'
                && !$isOwner && in_array($status, array('submitted', 'rejected'), true)
            ) {
                $leadDepartmentId = (int) ($user['department_id'] ?? 0);
                $requestDepartmentId = (int) ($details['requester_department_id'] ?? 0);
                if ($leadDepartmentId <= 0 || $requestDepartmentId <= 0
                    || $leadDepartmentId !== $requestDepartmentId
                ) {
                    throw new \RuntimeException('You can review transfer requests only for your department.');
                }
                $details['lead_reviewed_at'] = date('Y-m-d H:i:s');
                $details['lead_reviewed_by_user_id'] = $actorId;
                $details['lead_reviewed_by_name'] = $this->actorName($user);
                if ($status === 'rejected') {
                    $reason = trim((string) ($data['resolution'] ?? $data['rejection_reason'] ?? ''));
                    if ($reason === '') {
                        throw new \InvalidArgumentException('A rejection reason is required.');
                    }
                    if (!isset($data['resolution']) || trim((string) $data['resolution']) === '') {
                        $data['resolution'] = $reason;
                    }
                    $details['rejection_reason'] = $reason;
                }
                // Persist the Team Lead gate metadata used by the Admin completion check.
                $data['details'] = $details;
            } elseif ($ticketType === 'maintenance' && $isLead && $current === 'pending_lead'
                && in_array($status, array('submitted', 'rejected', 'more_info_required'), true)
            ) {
                $holderId = (int) ($details['from_employee_user_id'] ?? $existing['employee_user_id'] ?? 0);
                $deptId = (int) ($user['department_id'] ?? 0);
                $teamIds = $deptId > 0
                    ? (new AssetManagementUserModel())->teamMemberIds($brandId, $deptId, 0)
                    : array();
                $inTeam = $holderId === $actorId || ($holderId > 0 && in_array($holderId, $teamIds, true));
                if (!$inTeam) {
                    throw new \RuntimeException('You can review repair requests only for your team.');
                }
                $details['lead_reviewed_at'] = date('Y-m-d H:i:s');
                $details['lead_reviewed_by_user_id'] = $actorId;
                $details['lead_reviewed_by_name'] = $this->actorName($user);
                if ($status === 'rejected') {
                    $reason = trim((string) ($data['resolution'] ?? $data['rejection_reason'] ?? ''));
                    if ($reason === '') {
                        throw new \InvalidArgumentException('A rejection reason is required.');
                    }
                    $details['rejection_reason'] = $reason;
                    $details['lifecycle_label'] = 'Rejected by Team Lead';
                    if (!isset($data['resolution']) || trim((string) $data['resolution']) === '') {
                        $data['resolution'] = $reason;
                    }
                } elseif ($status === 'more_info_required') {
                    $reason = trim((string) ($data['resolution'] ?? $data['reason'] ?? ''));
                    if ($reason === '') {
                        throw new \InvalidArgumentException('A reason is required when requesting information.');
                    }
                    $details['info_request_reason'] = $reason;
                    $details['info_request_stage'] = 'lead';
                    $details['lifecycle_label'] = 'Information Requested';
                    $data['resolution'] = $reason;
                } else {
                    $details['lifecycle_label'] = 'Pending Admin Review';
                    $details['lead_forwarded_to_admin'] = true;
                }
                $details['timeline'] = is_array($details['timeline'] ?? null) ? $details['timeline'] : array();
                $details['timeline'][] = array(
                    'at' => date('Y-m-d H:i:s'),
                    'event' => $status === 'rejected' ? 'lead_rejected' : ($status === 'more_info_required' ? 'lead_request_info' : 'lead_approved'),
                    'status' => $status,
                    'by' => $this->actorName($user),
                    'by_user_id' => $actorId,
                    'note' => $status === 'rejected'
                        ? ('Team Lead rejected: ' . ($details['rejection_reason'] ?? ''))
                        : ($status === 'more_info_required'
                            ? ('Team Lead requested information: ' . $reason)
                            : 'Team Lead approved and forwarded to Asset Admin.'),
                );
                $data['details'] = $details;
            } elseif ($ticketType === 'maintenance' && $isLead && $current === 'more_info_required'
                && in_array($status, array('submitted', 'rejected'), true)
                && (($details['info_request_stage'] ?? '') === 'lead')
            ) {
                // After lead requested info, lead may forward or reject.
                $details['lead_reviewed_at'] = date('Y-m-d H:i:s');
                $details['lead_reviewed_by_user_id'] = $actorId;
                $details['lead_reviewed_by_name'] = $this->actorName($user);
                if ($status === 'rejected') {
                    $reason = trim((string) ($data['resolution'] ?? $data['rejection_reason'] ?? ''));
                    if ($reason === '') {
                        throw new \InvalidArgumentException('A rejection reason is required.');
                    }
                    $details['rejection_reason'] = $reason;
                    $details['lifecycle_label'] = 'Rejected by Team Lead';
                    $data['resolution'] = $reason;
                } else {
                    $details['lifecycle_label'] = 'Pending Admin Review';
                    $details['lead_forwarded_to_admin'] = true;
                }
                $data['details'] = $details;
            } elseif ($ticketType === 'return' && $status === 'in_progress'
                && $current === 'approved'
            ) {
                $holderId = (int) ($details['from_employee_user_id'] ?? $existing['employee_user_id'] ?? 0);
                if ($holderId <= 0 || $holderId !== $actorId) {
                    throw new \RuntimeException('Only the employee who currently holds the asset can submit it for return.');
                }
                // Asset holder confirms hand-in after Admin approval.
            } elseif (in_array($ticketType, array('maintenance', 'warranty'), true)
                && in_array($current, array('returned_to_service', 'testing'), true)
                && in_array($status, array('acknowledged', 'completed', 'under_repair', 'submitted'), true)
            ) {
                $holderId = (int) ($details['from_employee_user_id'] ?? $existing['employee_user_id'] ?? 0);
                $isHolder = $holderId === $actorId || $isOwner;
                if (!$isHolder) {
                    throw new \RuntimeException('Only the assigned staff member can acknowledge or reopen this repair.');
                }
                if (in_array($status, array('under_repair', 'submitted'), true)) {
                    $details['reopened_at'] = date('Y-m-d H:i:s');
                    $details['reopened_by_user_id'] = $actorId;
                    $details['reopened_by_name'] = $this->actorName($user);
                    $details['reopen_reason'] = trim((string) ($data['resolution'] ?? $data['reason'] ?? 'Still defective after return.'));
                    $data['details'] = $details;
                    if ($status === 'submitted') {
                        $status = 'under_repair';
                    }
                }
                if (in_array($status, array('acknowledged', 'completed'), true)) {
                    $details['staff_acknowledged_at'] = date('Y-m-d H:i:s');
                    $details['staff_acknowledged_by_user_id'] = $actorId;
                    $details['staff_acknowledged_by_name'] = $this->actorName($user);
                    $data['details'] = $details;
                    $status = 'completed';
                }
            } else {
                throw new \RuntimeException('You are not allowed to set this status.');
            }
        }
        if (!$isStaff && $ticketType === 'return') {
            if ($status === 'approved' && !in_array($current, array('submitted', 'pending'), true)) {
                throw new \RuntimeException('Only a submitted return request can be approved.');
            }
            if ($status === 'completed' && $current !== 'in_progress') {
                throw new \RuntimeException('Mark Received only after the asset holder has submitted the asset.');
            }
            if (!in_array($status, array('approved', 'completed', 'rejected', 'cancelled'), true)) {
                throw new \RuntimeException('Admin may Approve, mark Received, Reject, or Cancel a return request.');
            }
        }
        if (!$isStaff && $ticketType === 'transfer'
            && !in_array($status, array('completed', 'rejected', 'cancelled'), true)
        ) {
            throw new \RuntimeException('Admin must either approve & transfer, reject, or cancel the transfer request.');
        }

        if (in_array($current, array('completed', 'closed', 'rejected', 'cancelled', 'beyond_repair'), true)
            && !in_array($status, array('closed', 'under_repair', 'submitted'), true)
        ) {
            throw new \RuntimeException('This ticket is already closed.');
        }

        // Physical repairs: Admin must use stage actions — no free-form status dropdown.
        if ($ticketType === 'maintenance' && !$isStaff && empty($data['_repair_action'])) {
            throw new \RuntimeException('Physical repairs must use stage actions (Approve, Start Repair, Update, Complete, Finance handoff). Status cannot be set freely.');
        }
        if (in_array($ticketType, array('damage_loss', 'disposal', 'exit_clearance'), true)) {
            throw new \RuntimeException('Use the valid workflow action for this case. Status cannot be set freely.');
        }

        // Maintenance rejection must capture reason.
        if (in_array($ticketType, array('maintenance', 'warranty'), true) && $status === 'rejected') {
            $reason = trim((string) ($data['rejection_reason'] ?? $data['resolution'] ?? $details['rejection_reason'] ?? ''));
            if ($reason === '') {
                throw new \InvalidArgumentException('Rejection reason is required.');
            }
            $details['rejection_reason'] = $reason;
            $details['rejected_by'] = $this->actorName($user);
            $details['rejected_by_user_id'] = $actorId;
            $details['rejected_at'] = date('Y-m-d H:i:s');
            if (!isset($data['resolution']) || trim((string) $data['resolution']) === '') {
                $data['resolution'] = $reason;
            }
        }

        $update = array(
            'status' => $status,
            'updated_by_user_id' => $actorId,
            'updated_at' => date('Y-m-d H:i:s'),
        );

        if (isset($data['resolution'])) {
            $update['resolution'] = trim((string) $data['resolution']);
        }
        if (isset($data['priority'])) {
            $priority = strtolower(trim((string) $data['priority']));
            if (in_array($priority, array('low', 'normal', 'high', 'urgent'), true)) {
                $update['priority'] = $priority;
            }
        }
        if (isset($data['details']) && is_array($data['details'])) {
            $details = array_merge($details, $data['details']);
            $update['details_json'] = json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        // Admin approval is the final gate and executes custody immediately.
        if ($ticketType === 'transfer' && $status === 'completed' && !$isStaff) {
            if (!empty($data['asset_request_id'])) {
                $details['asset_request_id'] = (int) $data['asset_request_id'];
            }
            $existing['details'] = $details;
            $adminDirect = !empty($details['admin_direct']);
            $legacyReady = in_array($current, array('approved', 'acknowledged', 'in_progress', 'pending'), true);
            if (!$adminDirect && !$legacyReady) {
                if ($current !== 'submitted') {
                    throw new \RuntimeException('Only a Team Lead-approved request can be transferred.');
                }
                if (empty($details['lead_reviewed_by_user_id']) || empty($details['lead_reviewed_at'])) {
                    throw new \RuntimeException('Team Lead approval is required before Admin can transfer this asset.');
                }
            }
            $transferResult = $this->executeTransferTicket($user, $existing, $data);
            $resolution = trim((string) ($update['resolution'] ?? ''));
            $note = $adminDirect
                ? 'Admin direct transfer to ' . (string) ($transferResult['to_employee_name'] ?? 'employee') . '.'
                : 'Admin approved and transferred custody to ' . (string) ($transferResult['to_employee_name'] ?? 'employee') . '.';
            $update['resolution'] = $resolution !== '' ? ($resolution . "\n" . $note) : $note;
            $details['executed_transfer'] = $transferResult;
            $update['details_json'] = json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        // Return / recovery: release custody only when Admin marks Received (completed)
        // after the asset holder has submitted (in_progress).
        if ($ticketType === 'return' && $status === 'completed' && !$isStaff) {
            $returnResult = $this->executeReturnTicket($user, $existing, $data);
            $resolution = trim((string) ($update['resolution'] ?? ''));
            $note = 'Admin marked asset received; custody released.';
            $update['resolution'] = $resolution !== '' ? ($resolution . "\n" . $note) : $note;
            $details['executed_return'] = $returnResult;
            $details['admin_received_at'] = date('Y-m-d H:i:s');
            $details['admin_received_by_user_id'] = $actorId;
            $details['admin_received_by_name'] = $this->actorName($user);
            $update['details_json'] = json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        if ($ticketType === 'return' && $status === 'approved' && !$isStaff) {
            $details['admin_approved_at'] = date('Y-m-d H:i:s');
            $details['admin_approved_by_user_id'] = $actorId;
            $details['admin_approved_by_name'] = $this->actorName($user);
            $update['details_json'] = json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $resolution = trim((string) ($update['resolution'] ?? ''));
            $note = 'Admin approved. Waiting for the asset holder to submit the asset.';
            $update['resolution'] = $resolution !== '' ? ($resolution . "\n" . $note) : $note;
        }

        if ($ticketType === 'return' && $status === 'in_progress' && $isStaff) {
            $details['staff_submitted_at'] = date('Y-m-d H:i:s');
            $details['staff_submitted_by_user_id'] = $actorId;
            $details['staff_submitted_by_name'] = $this->actorName($user);
            $update['details_json'] = json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $resolution = trim((string) ($update['resolution'] ?? ''));
            $note = 'Asset holder submitted the asset for return.';
            $update['resolution'] = $resolution !== '' ? ($resolution . "\n" . $note) : $note;
        }

        // Maintenance / repair / warranty lifecycle side-effects.
        if (in_array($ticketType, array('maintenance', 'warranty'), true) && !$isStaff) {
            $maintResult = $this->executeMaintenanceStatusChange($user, $existing, $status, $data, $details);
            if (is_array($maintResult)) {
                $details = $maintResult['details'];
                $update['details_json'] = json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                if (!empty($maintResult['status'])) {
                    $update['status'] = $maintResult['status'];
                    $status = $maintResult['status'];
                }
                if (!empty($maintResult['resolution_note'])) {
                    $resolution = trim((string) ($update['resolution'] ?? ''));
                    $update['resolution'] = $resolution !== ''
                        ? ($resolution . "\n" . $maintResult['resolution_note'])
                        : $maintResult['resolution_note'];
                }
            }
        }

        // Staff acknowledgment / reopen after quality return.
        if (in_array($ticketType, array('maintenance', 'warranty'), true) && $isStaff) {
            $details = isset($update['details_json'])
                ? (json_decode((string) $update['details_json'], true) ?: $details)
                : $details;
            $assetId = trim((string) ($existing['asset_id'] ?? $details['asset_id'] ?? ''));
            $details['timeline'] = is_array($details['timeline'] ?? null) ? $details['timeline'] : array();
            if ($status === 'completed' && !empty($details['staff_acknowledged_at'])) {
                $details['timeline'][] = array(
                    'event' => 'staff_acknowledged',
                    'at' => date('Y-m-d H:i:s'),
                    'by' => $this->actorName($user),
                    'note' => 'Assignee confirmed the asset works after repair.',
                );
                $note = 'Staff acknowledged repair — ticket closed.';
                $resolution = trim((string) ($update['resolution'] ?? ''));
                $update['resolution'] = $resolution !== '' ? ($resolution . "\n" . $note) : $note;
                $update['details_json'] = json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            } elseif ($status === 'under_repair' && !empty($details['reopened_at'])) {
                $details['timeline'][] = array(
                    'event' => 'reopened',
                    'at' => date('Y-m-d H:i:s'),
                    'by' => $this->actorName($user),
                    'note' => (string) ($details['reopen_reason'] ?? 'Still defective'),
                );
                unset($details['staff_acknowledged_at'], $details['quality_verified_at']);
                $life = new AssetLifecycleService();
                if ($assetId !== '') {
                    $life->setAssetUnderMaintenance($user, $assetId, array(
                        'open_repair' => (string) ($existing['ticket_no'] ?? ''),
                        'current_status' => 'Under Maintenance',
                    ));
                }
                $note = 'Staff reported asset still defective — repair reopened.';
                $resolution = trim((string) ($update['resolution'] ?? ''));
                $update['resolution'] = $resolution !== '' ? ($resolution . "\n" . $note) : $note;
                $update['details_json'] = json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        }

        $this->db->table($this->table)
            ->where('id', $id)
            ->where('brand_id', $brandId)
            ->where('deleted', 0)
            ->update($update);

        return $this->findTicket($brandId, $id);
    }

    /**
     * State-driven repair actions (no free-form status jumping).
     * Maps explicit actions → validated status transitions.
     */
    public function applyRepairAction($user, $id, $action, $data = array())
    {
        $this->ensureSchema();
        $brandId = $this->brandId($user);
        $id = (int) $id;
        $action = strtolower(trim((string) $action));
        $existing = $this->findTicket($brandId, $id);
        if (!$existing) {
            throw new \RuntimeException('Ticket not found.');
        }
        if ((string) ($existing['ticket_type'] ?? '') !== 'maintenance') {
            throw new \RuntimeException('This action applies only to physical repair tickets.');
        }

        $allowed = $this->availableRepairActions($user, $existing);
        $codes = array();
        foreach ($allowed as $a) {
            $codes[] = (string) ($a['code'] ?? '');
        }
        if (!in_array($action, $codes, true)) {
            throw new \RuntimeException('Action "' . $action . '" is not allowed in the current repair stage.');
        }

        $status = '';
        $payload = is_array($data) ? $data : array();

        switch ($action) {
            case 'forward_to_admin':
                $status = 'submitted';
                $payload['resolution'] = trim((string) ($payload['resolution'] ?? $payload['notes'] ?? 'Forwarded to Asset Admin.'));
                break;
            case 'approve_repair':
                $expectedDate = trim((string) ($payload['expected_repair_date'] ?? $payload['expected_completion'] ?? ''));
                if ($expectedDate === '') {
                    throw new \InvalidArgumentException('Expected repair date is required to approve.');
                }
                $status = 'approved';
                $payload['resolution'] = trim((string) ($payload['resolution'] ?? $payload['admin_notes'] ?? $payload['notes'] ?? 'Repair approved.'));
                $payload['details'] = array_merge(is_array($payload['details'] ?? null) ? $payload['details'] : array(), array(
                    'expected_repair_date' => $expectedDate,
                    'expected_completion' => $expectedDate,
                    'admin_assessment' => (string) ($payload['admin_assessment'] ?? ($payload['details']['admin_assessment'] ?? '')),
                    'lifecycle_label' => 'Approved',
                    'admin_approved_at' => date('Y-m-d H:i:s'),
                    'admin_approved_by' => $this->actorName($user),
                    'admin_approved_by_user_id' => $this->actorId($user),
                ));
                // Service / finance fields must not be set at approval.
                unset($payload['service_route'], $payload['service_type'], $payload['estimated_cost'], $payload['outcome'], $payload['request_finance']);
                break;
            case 'request_info':
                // Lead-only (kept for pending_lead). Admin pending review is Approve / Reject only.
                $reason = trim((string) ($payload['reason'] ?? $payload['resolution'] ?? $payload['notes'] ?? ''));
                if ($reason === '') {
                    throw new \InvalidArgumentException('A reason is required when requesting information.');
                }
                if (strtolower((string) ($existing['status'] ?? '')) !== 'pending_lead') {
                    throw new \RuntimeException('Request Information is only available during Team Lead review.');
                }
                $status = 'more_info_required';
                $payload['resolution'] = $reason;
                $payload['details'] = array_merge(is_array($payload['details'] ?? null) ? $payload['details'] : array(), array(
                    'info_requested_at' => date('Y-m-d H:i:s'),
                    'info_requested_by' => $this->actorName($user),
                    'info_request_reason' => $reason,
                    'info_request_stage' => 'lead',
                    'lifecycle_label' => 'Information Requested',
                ));
                break;
            case 'reject':
                $reason = trim((string) ($payload['reason'] ?? $payload['rejection_reason'] ?? $payload['resolution'] ?? ''));
                if ($reason === '') {
                    throw new \InvalidArgumentException('A rejection reason is required.');
                }
                $status = 'rejected';
                $payload['rejection_reason'] = $reason;
                $payload['resolution'] = $reason;
                $payload['details'] = array_merge(is_array($payload['details'] ?? null) ? $payload['details'] : array(), array(
                    'lifecycle_label' => 'Rejected',
                ));
                break;
            case 'start_repair':
                if (strtolower((string) ($existing['status'] ?? '')) !== 'approved') {
                    throw new \RuntimeException('Approve the repair before starting work.');
                }
                $serviceType = $this->normalizeRepairServiceType($payload['service_type'] ?? $payload['service_route'] ?? '');
                if ($serviceType === '') {
                    throw new \InvalidArgumentException('Select Warranty Service or Paid Service to start repair.');
                }
                $route = $serviceType === 'paid' ? 'external' : 'warranty';
                $estCost = (float) ($payload['estimated_cost'] ?? 0);
                if ($serviceType === 'paid' && $estCost <= 0) {
                    throw new \InvalidArgumentException('Estimated cost is required for Paid Service.');
                }
                $status = 'under_repair';
                $payload['service_route'] = $route;
                $payload['details'] = array_merge(is_array($payload['details'] ?? null) ? $payload['details'] : array(), array(
                    'service_type' => $serviceType,
                    'service_route' => $route,
                    'vendor' => (string) ($payload['vendor'] ?? ''),
                    'expected_completion' => (string) ($payload['expected_completion'] ?? ($existing['details']['expected_repair_date'] ?? '')),
                    'estimated_cost' => $estCost,
                    'repair_notes' => (string) ($payload['repair_notes'] ?? $payload['notes'] ?? ''),
                    'warranty_used' => $serviceType === 'warranty' ? 'yes' : 'no',
                    'warranty_claim' => is_array($payload['warranty_claim'] ?? null) ? $payload['warranty_claim'] : array(
                        'claim_no' => (string) ($payload['warranty_claim_no'] ?? ''),
                        'notes' => (string) ($payload['warranty_claim_notes'] ?? ''),
                    ),
                    'lifecycle_label' => 'In Repair',
                    'repair_started_at' => date('Y-m-d H:i:s'),
                    // Finance is created only after Paid Service work is completed + handoff.
                    'finance_required' => $serviceType === 'paid' ? 1 : 0,
                    'finance_status' => $serviceType === 'paid' ? 'not_started' : 'not_required',
                ));
                unset($payload['request_finance']);
                break;
            case 'update_repair':
                $status = 'under_repair';
                $payload['details'] = array_merge(is_array($payload['details'] ?? null) ? $payload['details'] : array(), array(
                    'progress_notes' => (string) ($payload['progress_notes'] ?? $payload['notes'] ?? ''),
                    'expected_completion' => (string) ($payload['expected_completion'] ?? ($existing['details']['expected_completion'] ?? '')),
                    'vendor_documents_note' => (string) ($payload['vendor_documents_note'] ?? ($existing['details']['vendor_documents_note'] ?? '')),
                    'lifecycle_label' => 'In Repair',
                ));
                $payload['resolution'] = trim((string) ($payload['progress_notes'] ?? $payload['notes'] ?? 'Repair progress updated.'));
                break;
            case 'complete_repair':
                return $this->completeRepairWork($user, $id, $existing, $payload);
            case 'confirm_return':
                $status = 'completed';
                $payload['resolution'] = trim((string) ($payload['resolution'] ?? 'Asset works after repair.'));
                break;
            case 'reopen_repair':
                $reason = trim((string) ($payload['reason'] ?? $payload['resolution'] ?? ''));
                if ($reason === '') {
                    throw new \InvalidArgumentException('Describe what is still defective.');
                }
                $status = 'under_repair';
                $payload['reason'] = $reason;
                $payload['resolution'] = $reason;
                break;
            case 'move_to_pool':
                throw new \RuntimeException('This action is not part of the configured repair workflow.');
            case 'send_receipt_to_finance':
                return $this->sendRepairReceiptToFinance($user, $id, $payload);
            case 'sync_finance':
                return $this->syncRepairFinance($user, $id);
            case 'attach_payment_receipt':
                throw new \InvalidArgumentException('Upload the payment receipt file using the Finance handoff panel.');
            default:
                throw new \InvalidArgumentException('Unknown repair action.');
        }

        $payload['_repair_action'] = $action;
        return $this->updateStatus($user, $id, $status, $payload);
    }

    /**
     * Normalize the two supported repair services: warranty or paid.
     */
    protected function normalizeRepairServiceType($value)
    {
        $v = strtolower(trim((string) $value));
        if (in_array($v, array('warranty', 'warranty_service'), true)) {
            return 'warranty';
        }
        if (in_array($v, array('paid', 'paid_service', 'external', 'paid_vendor', 'vendor'), true)) {
            return 'paid';
        }
        return '';
    }

    /**
     * Mark repair work completed.
     * Warranty → Completed (no Finance). Paid → repair_work_completed (Finance Handoff Pending).
     */
    protected function completeRepairWork(array $user, $id, array $existing, array $payload)
    {
        $details = is_array($existing['details'] ?? null) ? $existing['details'] : array();
        $serviceType = $this->normalizeRepairServiceType($details['service_type'] ?? $details['service_route'] ?? '');
        if ($serviceType === '') {
            throw new \RuntimeException('Service type is missing. Start Repair with Warranty or Paid Service first.');
        }

        $diagnosis = trim((string) ($payload['diagnosis'] ?? $details['diagnosis'] ?? ''));
        $workDone = trim((string) ($payload['work_performed'] ?? $payload['work_done'] ?? $payload['work_completed'] ?? ''));
        $completionDate = trim((string) ($payload['completion_date'] ?? date('Y-m-d')));
        $testing = trim((string) ($payload['testing_result'] ?? $payload['quality_check'] ?? ''));
        $condition = trim((string) ($payload['asset_condition'] ?? ''));
        $completionNotes = trim((string) ($payload['completion_notes'] ?? $payload['notes'] ?? ''));
        if ($workDone === '') {
            throw new \InvalidArgumentException('Work performed is required to mark repair work completed.');
        }

        $actualCost = (float) ($payload['actual_cost'] ?? $details['actual_cost'] ?? $details['estimated_cost'] ?? 0);
        if ($serviceType === 'paid' && $actualCost <= 0) {
            throw new \InvalidArgumentException('Actual cost is required for Paid Service completion.');
        }

        $warrantyClaim = is_array($payload['warranty_claim'] ?? null) ? $payload['warranty_claim'] : array(
            'claim_no' => (string) ($payload['warranty_claim_no'] ?? ($details['warranty_claim']['claim_no'] ?? '')),
            'notes' => (string) ($payload['warranty_claim_notes'] ?? ($details['warranty_claim']['notes'] ?? '')),
            'result' => (string) ($payload['warranty_claim_result'] ?? $payload['claim_result'] ?? ''),
        );
        $replacementWarranty = array(
            'provider' => (string) ($payload['warranty_provider'] ?? ''),
            'start' => (string) ($payload['warranty_start'] ?? ''),
            'end' => (string) ($payload['warranty_end'] ?? ''),
            'status' => (string) ($payload['warranty_status'] ?? ''),
        );

        $merged = array_merge($details, array(
            'diagnosis' => $diagnosis !== '' ? $diagnosis : (string) ($details['diagnosis'] ?? ''),
            'work_done' => $workDone,
            'work_performed' => $workDone,
            'completion_date' => $completionDate,
            'testing_result' => $testing,
            'asset_condition' => $condition,
            'completion_notes' => $completionNotes,
            'actual_cost' => $actualCost,
            'invoice_no' => (string) ($payload['invoice_no'] ?? $payload['invoice'] ?? ($details['invoice_no'] ?? '')),
            'warranty_claim' => $warrantyClaim,
            'replacement_warranty' => $replacementWarranty,
            'quality_verified_at' => date('Y-m-d H:i:s'),
            'quality_verified_by' => $this->actorName($user),
            'service_type' => $serviceType,
            'service_route' => $serviceType === 'paid' ? 'external' : 'warranty',
            'finance_required' => $serviceType === 'paid' ? 1 : 0,
        ));

        $assetId = trim((string) ($existing['asset_id'] ?? ''));
        $life = new AssetLifecycleService();

        if ($serviceType === 'warranty') {
            $merged['lifecycle_label'] = 'Completed';
            $merged['finance_status'] = 'not_required';
            $merged['outcome'] = 'repaired';
            $historyEntry = array(
                'source_ref' => (string) ($existing['ticket_no'] ?? ''),
                'ticket_no' => (string) ($existing['ticket_no'] ?? ''),
                'event' => 'completed',
                'service_type' => 'warranty',
                'outcome' => 'warranty_service_completed',
                'work' => $workDone,
                'diagnosis' => $merged['diagnosis'],
                'completion_date' => $completionDate,
                'warranty_claim' => $warrantyClaim,
                'at' => date('Y-m-d H:i:s'),
            );
            if ($assetId !== '') {
                $ctx = array(
                    'last_maintenance' => $completionDate,
                    'current_status' => 'In Service',
                    'open_repair' => '',
                    'repair_cost' => '0',
                    'vendor' => (string) ($merged['vendor'] ?? ''),
                    'history_entry' => $historyEntry,
                );
                if ($replacementWarranty['provider'] !== '' || $replacementWarranty['end'] !== '') {
                    $ctx['warranty'] = array_filter(array(
                        'provider' => $replacementWarranty['provider'] !== '' ? $replacementWarranty['provider'] : null,
                        'start' => $replacementWarranty['start'] !== '' ? $replacementWarranty['start'] : null,
                        'end' => $replacementWarranty['end'] !== '' ? $replacementWarranty['end'] : null,
                        'status' => $replacementWarranty['status'] !== '' ? $replacementWarranty['status'] : 'active',
                    ));
                }
                $life->restoreAssetAfterService($user, $assetId, $ctx);
            }
            $payload['force_close'] = 1;
            $payload['_repair_action'] = 'complete_repair';
            $payload['details'] = $merged;
            $payload['resolution'] = $completionNotes !== '' ? $completionNotes : 'Warranty service completed.';
            $payload['outcome'] = 'repaired';
            return $this->updateStatus($user, $id, 'completed', $payload);
        }

        // Paid Service — operational work done; Finance handoff still required before Completed.
        $merged['lifecycle_label'] = 'Finance Handoff Pending';
        $merged['finance_status'] = 'documents_pending';
        $merged['outcome'] = 'repaired';
        $merged['repair_work_completed_at'] = date('Y-m-d H:i:s');
        if ($assetId !== '') {
            $life->restoreAssetAfterService($user, $assetId, array(
                'last_maintenance' => $completionDate,
                'current_status' => 'In Service',
                'open_repair' => '',
                'repair_cost' => (string) $actualCost,
                'vendor' => (string) ($merged['vendor'] ?? ''),
                'history_entry' => array(
                    'ticket_no' => (string) ($existing['ticket_no'] ?? ''),
                    'service_type' => 'paid',
                    'outcome' => 'repair_work_completed_awaiting_finance',
                    'work' => $workDone,
                    'actual_cost' => $actualCost,
                    'completion_date' => $completionDate,
                    'at' => date('Y-m-d H:i:s'),
                ),
            ));
        }
        $payload['_repair_action'] = 'complete_repair';
        $payload['details'] = $merged;
        $payload['resolution'] = $completionNotes !== '' ? $completionNotes : 'Repair work completed — Finance handoff pending.';
        $payload['outcome'] = 'repaired';
        unset($payload['request_finance'], $payload['force_close']);
        return $this->updateStatus($user, $id, 'repair_work_completed', $payload);
    }

    /** Paid Service only (warranty never creates Finance handoff). */
    protected function isPaidServiceRoute($route, $cost = 0.0)
    {
        $type = $this->normalizeRepairServiceType($route);
        if ($type === 'paid') {
            return true;
        }
        // Also honour finance_required flag on details when route is already paid.
        return false;
    }

    /**
     * Attach payment receipt for a paid repair and mark Finance as ready to send.
     */
    public function attachRepairPaymentReceipt(array $user, $id, array $file)
    {
        $this->ensureSchema();
        $brandId = $this->brandId($user);
        $row = $this->findTicket($brandId, (int) $id);
        if (!$row || (string) ($row['ticket_type'] ?? '') !== 'maintenance') {
            throw new \RuntimeException('Repair ticket not found.');
        }
        $details = is_array($row['details'] ?? null) ? $row['details'] : array();
        $route = (string) ($details['service_type'] ?? $details['service_route'] ?? '');
        $cost = (float) ($details['actual_cost'] ?? $details['estimated_cost'] ?? 0);
        if (!$this->isPaidServiceRoute($route, $cost) && empty($details['finance_required'])) {
            throw new \RuntimeException('Payment receipt is only for Paid Service repairs.');
        }
        if (empty($file['tmp_name']) || !is_file($file['tmp_name'])) {
            throw new \InvalidArgumentException('Payment receipt file is required.');
        }
        if ((int) ($file['size'] ?? 0) > 10485760) {
            throw new \InvalidArgumentException('File exceeds 10 MB limit.');
        }

        $storedFile = \App\Libraries\AssetManagement\AmsFileStorage::storeUploadAsPdf($file, $user, 'repairs', (int) $row['id'], 'receipt');
        $rel = $storedFile['relative_path'];
        $details['payment_receipt_path'] = $rel;
        $details['payment_receipt_name'] = (string) ($storedFile['original_name'] ?? ($file['name'] ?? $storedFile['stored_name']));
        $details['payment_receipt_attached_at'] = date('Y-m-d H:i:s');
        $details['payment_receipt_attached_by'] = $this->actorName($user);
        $details['finance_required'] = 1;
        $curFin = strtolower((string) ($details['finance_status'] ?? ''));
        if (!in_array($curFin, array('sent', 'acknowledged', 'rejected'), true)) {
            $details['finance_status'] = 'ready_to_send';
        }
        $details['timeline'] = is_array($details['timeline'] ?? null) ? $details['timeline'] : array();
        $details['timeline'][] = array(
            'event' => 'payment_receipt_attached',
            'at' => date('Y-m-d H:i:s'),
            'by' => $this->actorName($user),
            'note' => 'Payment receipt attached: ' . $details['payment_receipt_name'],
        );

        $this->db->table($this->table)->where('id', (int) $id)->where('brand_id', $brandId)->update(array(
            'details_json' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'updated_by_user_id' => $this->actorId($user),
            'updated_at' => date('Y-m-d H:i:s'),
        ));

        try {
            $assetId = (string) ($row['asset_id'] ?? '');
            if ($assetId !== '') {
                (new AssetRegistryModel())->registerStoredAssetDocument($user, $assetId, array(
                    'doc_type' => 'receipt',
                    'file_name' => $details['payment_receipt_name'],
                    'stored_name' => (string) $storedFile['stored_name'],
                    'relative_path' => $rel,
                    'mime_type' => (string) ($storedFile['mime'] ?? 'application/pdf'),
                    'file_size' => (int) ($storedFile['size'] ?? 0),
                    'notes' => 'Repair payment receipt · ' . (string) ($row['ticket_no'] ?? ('#' . $id)),
                    'ops_ticket_id' => (int) $id,
                    'source' => 'repair',
                    'source_id' => (int) $id,
                ));
            }
        } catch (\Throwable $e) {
        }

        return $this->decorateRepairRow($user, $this->findTicket($brandId, (int) $id));
    }

    /**
     * Upload receipt + send Paid Service handoff to Finance (idempotent).
     * On success: Finance status = Sent, operational status = Completed.
     * On failure: keep repair_work_completed so Admin can retry.
     */
    public function sendRepairReceiptToFinance(array $user, $id, array $data = array())
    {
        $this->ensureSchema();
        $financeCap = $this->knownFinanceCapability($user);
        $hasFinance = !empty($financeCap['available']);
        $brandId = $this->brandId($user);
        $row = $this->findTicket($brandId, (int) $id);
        if (!$row || (string) ($row['ticket_type'] ?? '') !== 'maintenance') {
            throw new \RuntimeException('Repair ticket not found.');
        }
        $status = strtolower((string) ($row['status'] ?? ''));
        if (!in_array($status, array('repair_work_completed', 'returned_to_service'), true)) {
            throw new \RuntimeException('Mark Repair Work Completed before sending the Finance handoff.');
        }
        $details = is_array($row['details'] ?? null) ? $row['details'] : array();
        $route = (string) ($details['service_type'] ?? $details['service_route'] ?? '');
        $amount = (float) ($data['actual_cost'] ?? $details['actual_cost'] ?? $details['estimated_cost'] ?? 0);
        if (!$this->isPaidServiceRoute($route, $amount) && empty($details['finance_required'])) {
            throw new \RuntimeException('Finance handoff applies only to Paid Service repairs.');
        }
        if (strtolower((string) ($details['finance_status'] ?? '')) === 'sent'
            && !empty($details['finance_request_id'])
            && in_array(strtolower((string) ($row['status'] ?? '')), array('completed', 'closed'), true)
        ) {
            throw new \RuntimeException('Finance handoff already sent (' . ($details['finance_request_no'] ?? '') . '). Case is already completed.');
        }
        if (trim((string) ($details['payment_receipt_path'] ?? '')) === '') {
            throw new \RuntimeException('Attach the payment receipt before sending it to Finance.');
        }
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Enter the actual repair amount before sending to Finance.');
        }

        if (!empty($data['invoice'])) {
            $details['invoice_no'] = (string) $data['invoice'];
        }
        if (!empty($data['finance_notes'])) {
            $details['finance_notes'] = (string) $data['finance_notes'];
        }
        $details['actual_cost'] = $amount;
        $this->db->table($this->table)->where('id', (int) $id)->where('brand_id', $brandId)->update(array(
            'details_json' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'updated_at' => date('Y-m-d H:i:s'),
        ));

        try {
            $financeService = new AssetLifecycleFinanceService();
            $result = $financeService->sendToFinance($user, 'repair', (int) $id, array_merge($data, array(
                'notes' => (string) ($data['finance_notes'] ?? $details['finance_notes'] ?? $details['completion_notes'] ?? ''),
            )));
            if (!empty($financeCap['unavailable']) && empty($result['ams_self_confirmed'])) {
                $financeService->amsConfirmHandoff($user, 'repair', (int) $id, array(
                    'notes' => 'Confirmed in Asset Management (Finance module not connected for this brand).',
                ));
                $result['ams_self_confirmed'] = true;
            }
        } catch (\Throwable $e) {
            $details['finance_status'] = 'documents_pending';
            $details['finance_handoff_error'] = $e->getMessage();
            $details['timeline'] = is_array($details['timeline'] ?? null) ? $details['timeline'] : array();
            $details['timeline'][] = array(
                'event' => 'finance_handoff_failed',
                'at' => date('Y-m-d H:i:s'),
                'by' => $this->actorName($user),
                'note' => $e->getMessage(),
            );
            $this->db->table($this->table)->where('id', (int) $id)->where('brand_id', $brandId)->update(array(
                'status' => 'repair_work_completed',
                'details_json' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'updated_by_user_id' => $this->actorId($user),
                'updated_at' => date('Y-m-d H:i:s'),
            ));
            throw new \RuntimeException(
                AmsModuleCapabilities::copy(
                    $hasFinance,
                    'Finance handoff failed: ',
                    'Payment evidence recording failed: '
                ) . $e->getMessage() . AmsModuleCapabilities::copy(
                    $hasFinance,
                    ' Request remains at Finance Handoff Pending — retry when ready.',
                    ' Request remains at Payment Evidence Pending — retry when ready.'
                )
            );
        }

        $now = date('Y-m-d H:i:s');
        $row = $this->findTicket($brandId, (int) $id);
        $details = is_array($row['details'] ?? null) ? $row['details'] : array();
        $details['payment'] = array(
            'actual_amount' => $amount,
            'currency' => (string) ($data['currency'] ?? 'INR'),
            'invoice' => (string) ($data['invoice'] ?? $details['invoice_no'] ?? ''),
            'vendor' => (string) ($details['vendor'] ?? ''),
            'payment_slip_path' => (string) ($details['payment_receipt_path'] ?? ''),
            'payment_slip_name' => (string) ($details['payment_receipt_name'] ?? ''),
            'service_type' => 'paid',
            'ticket_no' => (string) ($row['ticket_no'] ?? ''),
            'sent_at' => $now,
            'sent_by' => $this->actorName($user),
        );
        $financeConfirmed = !empty($result['ams_self_confirmed'])
            || strtolower((string) ($result['finance_status'] ?? '')) === 'confirmed';
        $details['finance_status'] = $financeConfirmed ? 'confirmed' : 'sent';
        $details['finance_receipt_sent_at'] = $now;
        $details['finance_request_id'] = (int) ($result['erp_finance_request_id'] ?? 0);
        $details['finance_request_no'] = (string) ($result['erp_finance_request_no'] ?? '');
        $details['lifecycle_label'] = $financeConfirmed ? 'Completed' : 'Finance Decision Pending';
        unset($details['finance_handoff_error']);
        $details['timeline'] = is_array($details['timeline'] ?? null) ? $details['timeline'] : array();
        $details['timeline'][] = array(
            'event' => 'finance_handoff_sent',
            'at' => $now,
            'by' => $this->actorName($user),
            'note' => ($financeConfirmed ? 'Payment recorded in Asset Management' : 'Sent to Finance')
                . ($details['finance_request_no'] !== '' ? (' (' . $details['finance_request_no'] . ')') : '')
                . ($financeConfirmed ? '. Repair completed.' : '. Repair remains open until Finance completes the shared request.'),
        );
        if ($financeConfirmed) {
            $details['timeline'][] = array(
                'event' => 'completed',
                'at' => $now,
                'by' => $this->actorName($user),
                'note' => 'Paid repair closed after the Finance requirement completed.',
            );
        }

        $this->db->table($this->table)->where('id', (int) $id)->where('brand_id', $brandId)->update(array(
            'status' => $financeConfirmed ? 'completed' : 'repair_work_completed',
            'resolution' => trim((string) ($row['resolution'] ?? '') . "\nFinance request " . $details['finance_request_no']),
            'details_json' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'updated_by_user_id' => $this->actorId($user),
            'updated_at' => $now,
        ));
        return $this->decorateRepairRow($user, $this->findTicket($brandId, (int) $id));
    }

    protected function syncRepairFinance(array $user, $id)
    {
        $brandId = $this->brandId($user);
        $row = $this->findTicket($brandId, (int) $id);
        if (!$row || (string) ($row['ticket_type'] ?? '') !== 'maintenance') {
            throw new \RuntimeException('Repair ticket not found.');
        }
        $result = (new AssetLifecycleFinanceService())->syncHandoff($user, 'repair', (int) $id);
        $details = is_array($row['details'] ?? null) ? $row['details'] : array();
        $details['finance_status'] = !empty($result['rejected']) ? 'rejected' : (!empty($result['confirmed']) ? 'confirmed' : 'sent');
        $details['finance_request_id'] = (int) ($result['erp_finance_request_id'] ?? 0);
        $details['finance_request_no'] = (string) ($result['erp_finance_request_no'] ?? '');
        $details['lifecycle_label'] = !empty($result['confirmed'])
            ? 'Completed'
            : (!empty($result['rejected']) ? 'Finance Rejected – Action Required' : 'Finance Decision Pending');
        $details['timeline'] = is_array($details['timeline'] ?? null) ? $details['timeline'] : array();
        $details['timeline'][] = array(
            'event' => 'finance_status_refreshed',
            'at' => date('Y-m-d H:i:s'),
            'by' => $this->actorName($user),
            'note' => !empty($result['confirmed']) ? 'Finance completed the shared request.' : (!empty($result['rejected']) ? 'Finance rejected the shared request.' : 'Finance request is still pending.'),
        );
        $this->db->table($this->table)->where('id', (int) $id)->where('brand_id', $brandId)->update(array(
            'status' => !empty($result['confirmed']) ? 'completed' : 'repair_work_completed',
            'details_json' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'updated_by_user_id' => $this->actorId($user),
            'updated_at' => date('Y-m-d H:i:s'),
        ));
        return $this->decorateRepairRow($user, $this->findTicket($brandId, (int) $id));
    }

    /**
     * Explicit actions available for the current user + repair stage.
     */
    public function availableRepairActions($user, array $row)
    {
        $status = strtolower((string) ($row['status'] ?? ''));
        $isStaff = $this->isStaffUser($user);
        $isLead = $this->isTeamLeadUser($user);
        $isAdmin = in_array(strtolower((string) ($user['role'] ?? '')), array('owner', 'admin', 'manager'), true);
        $actions = array();
        $details = is_array($row['details'] ?? null) ? $row['details'] : array();
        $pendingAdmin = in_array($status, array('submitted', 'under_review'), true);
        $inRepair = in_array($status, array(
            'under_repair', 'under_diagnosis', 'vendor_service', 'waiting_handover', 'received_for_repair',
            'waiting_warranty', 'waiting_parts', 'waiting_finance', 'testing', 'in_progress', 'on_hold',
        ), true);

        if ($status === 'pending_lead' && $isLead) {
            $actions[] = array('code' => 'forward_to_admin', 'label' => 'Approve & forward', 'tone' => 'primary');
            $actions[] = array('code' => 'request_info', 'label' => 'Request information', 'tone' => 'secondary');
            $actions[] = array('code' => 'reject', 'label' => 'Reject', 'tone' => 'danger');
        }
        if ($status === 'more_info_required' && $isLead && (($details['info_request_stage'] ?? '') === 'lead')) {
            $actions[] = array('code' => 'forward_to_admin', 'label' => 'Approve & forward', 'tone' => 'primary');
            $actions[] = array('code' => 'reject', 'label' => 'Reject', 'tone' => 'danger');
        }
        if ($pendingAdmin && $isAdmin) {
            $actions[] = array('code' => 'approve_repair', 'label' => 'Approve', 'tone' => 'primary');
            $actions[] = array('code' => 'reject', 'label' => 'Reject', 'tone' => 'danger');
        }
        if ($status === 'approved' && $isAdmin) {
            $actions[] = array('code' => 'start_repair', 'label' => 'Start Repair', 'tone' => 'primary');
        }
        if ($inRepair && $isAdmin) {
            $actions[] = array('code' => 'update_repair', 'label' => 'Update Repair', 'tone' => 'secondary');
            $actions[] = array('code' => 'complete_repair', 'label' => 'Mark Repair Work Completed', 'tone' => 'primary');
        }
        if ($isAdmin && in_array($status, array('repair_work_completed', 'returned_to_service'), true)) {
            $serviceType = $this->normalizeRepairServiceType($details['service_type'] ?? $details['service_route'] ?? '');
            $fin = strtolower((string) ($details['finance_status'] ?? ''));
            if ($serviceType === 'paid' && !in_array($fin, array('sent', 'acknowledged'), true)) {
                $financeCap = $this->financeCapability($user);
                if (empty($financeCap['unknown'])) {
                    $actions[] = array(
                        'code' => 'send_receipt_to_finance',
                        'label' => AmsModuleCapabilities::labels($financeCap)['upload_and_send'],
                        'tone' => 'primary',
                    );
                }
            }
            if ($serviceType === 'paid' && $fin === 'sent') {
                $actions[] = array('code' => 'sync_finance', 'label' => 'Refresh Finance Status', 'tone' => 'secondary');
            }
        }
        if ($isStaff && $status === 'returned_to_service') {
            $holderId = (int) ($details['from_employee_user_id'] ?? $row['employee_user_id'] ?? 0);
            if ($holderId > 0 && $holderId === $this->actorId($user)) {
                $actions[] = array('code' => 'confirm_return', 'label' => 'Works OK', 'tone' => 'primary');
                $actions[] = array('code' => 'reopen_repair', 'label' => 'Still Defective', 'tone' => 'secondary');
            }
        }

        return $actions;
    }

    /**
     * Validate transfer request details and ensure staff may only transfer assets they hold
     * (or that they requested for others as Team Lead).
     */
    protected function normalizeTransferDetails(array $user, array $details, $assetId, $isStaff)
    {
        $assetId = trim((string) $assetId);
        if ($assetId === '') {
            throw new \InvalidArgumentException('Select the asset to transfer.');
        }

        $toUserId = (int) ($details['to_employee_user_id'] ?? 0);
        $toGrid = trim((string) ($details['to_employee_grid_id'] ?? $details['to_employee'] ?? ''));
        $toName = trim((string) ($details['to_employee_name'] ?? ''));
        $toEmp = $this->resolveEmployee($user, $toUserId, $toGrid, $toName !== '' ? $toName : $toGrid);
        if (!$toEmp) {
            throw new \InvalidArgumentException('Destination employee not found. Enter a valid Grid ID or select an employee.');
        }

        $details['to_employee_user_id'] = (int) $toEmp['id'];
        $details['to_employee_name'] = (string) ($toEmp['name'] ?? '');
        $details['to_employee_grid_id'] = (string) ($toEmp['grid_id'] ?? $toEmp['employee_code'] ?? '');
        $details['to_employee'] = $details['to_employee_name'] . ' (' . $details['to_employee_grid_id'] . ')';
        $details['to_employee_email'] = (string) ($toEmp['email'] ?? '');

        $registry = new AssetRegistryModel();
        $reg = $registry->findRegistration($this->brandId($user), $assetId);
        if (!$reg) {
            throw new \RuntimeException('Only AMS-registered assets can be transferred. Register the asset first.');
        }

        $life = strtolower((string) ($reg['lifecycle_status'] ?? ''));
        if (in_array($life, array('maintenance', 'incident_under_review', 'missing', 'lost', 'damaged_unusable', 'disposal_pending', 'beyond_repair', 'disposed', 'retired'), true)) {
            throw new \RuntimeException('This asset cannot be transferred while in ' . $life . ' status.');
        }

        $active = $registry->listActiveAssignments($this->brandId($user), $assetId);
        if (count($active) < 1) {
            throw new \RuntimeException('This asset has no active assignment to transfer.');
        }

        $fromAssignmentId = (int) ($details['from_assignment_id'] ?? 0);
        $actorId = $this->actorId($user);
        $ownAssignment = null;
        foreach ($active as $asg) {
            if ($fromAssignmentId > 0 && (int) $asg['assignment_id'] === $fromAssignmentId) {
                $ownAssignment = $asg;
                break;
            }
            if ((int) ($asg['employee_user_id'] ?? 0) === $actorId) {
                $ownAssignment = $asg;
            }
        }

        if ($isStaff) {
            if (!$ownAssignment) {
                throw new \RuntimeException('Select the current assignment to transfer.');
            }
            $holderId = (int) ($ownAssignment['employee_user_id'] ?? 0);
            if ($holderId !== $actorId && !$this->userMayRequestTransferForAsset($user, $reg, $active, $ownAssignment)) {
                throw new \RuntimeException('You can only request transfer for your own assets or assets held by your team members.');
            }
        } else {
            $ownAssignment = $ownAssignment ?: $active[0];
        }

        $details['from_assignment_id'] = (int) ($ownAssignment['assignment_id'] ?? 0);
        $details['from_employee_user_id'] = (int) ($ownAssignment['employee_user_id'] ?? 0);
        $details['from_employee_name'] = (string) ($ownAssignment['employee_name'] ?? '');
        $details['registration_id'] = (int) ($reg['id'] ?? 0);
        $details['asset_nature'] = (string) ($reg['asset_nature'] ?? 'physical');
        $details['asset_id'] = (string) ($reg['display_asset_id'] ?? $assetId);
        $details['asset_name'] = (string) ($reg['asset_name'] ?? '');

        if ((int) $details['to_employee_user_id'] === (int) $details['from_employee_user_id']) {
            throw new \InvalidArgumentException('Destination employee is already the current holder.');
        }

        if ($isStaff && empty($details['admin_direct'])) {
            $duplicate = $this->db->table($this->table)
                ->select('id, ticket_no')
                ->where('brand_id', $this->brandId($user))
                ->where('ticket_type', 'transfer')
                ->where('asset_id', (string) ($reg['display_asset_id'] ?? $assetId))
                ->where('employee_user_id', $actorId)
                ->where('deleted', 0)
                ->whereIn('status', array('pending_lead', 'submitted', 'approved', 'acknowledged', 'in_progress', 'pending'))
                ->like('details_json', '"from_assignment_id":' . (int) $details['from_assignment_id'])
                ->get(1)
                ->getRowArray();
            if ($duplicate) {
                throw new \RuntimeException(
                    'An open transfer request already exists for this assignment'
                    . (!empty($duplicate['ticket_no']) ? ': ' . $duplicate['ticket_no'] : '.')
                );
            }
        }

        return $details;
    }

    protected function userMayRequestTransferForAsset(array $user, array $reg, array $active, array $chosenAssignment = null)
    {
        $actorId = $this->actorId($user);
        foreach ($active as $asg) {
            if ((int) ($asg['employee_user_id'] ?? 0) === $actorId) {
                return true;
            }
        }

        // Team Lead may request transfer for assets held by members of the same department.
        if ($this->isTeamLeadUser($user)) {
            $deptId = (int) ($user['department_id'] ?? 0);
            if ($deptId > 0) {
                $teamIds = (new AssetManagementUserModel())->teamMemberIds(
                    $this->brandId($user),
                    $deptId,
                    0
                );
                $holderId = (int) (($chosenAssignment['employee_user_id'] ?? 0) ?: ($active[0]['employee_user_id'] ?? 0));
                if ($holderId > 0 && in_array($holderId, $teamIds, true)) {
                    return true;
                }
            }
        }

        // Linked ERP asset request created by this user (e.g. TL requested for team).
        $erpId = (int) ($reg['erp_request_id'] ?? 0);
        if ($erpId <= 0) {
            return false;
        }
        try {
            $erp = $this->erpDb();
            $row = $erp->table('erp_requests')
                ->select('id, requested_by_user_id, created_by_user_id')
                ->where('id', $erpId)
                ->where('brand_id', $this->brandId($user))
                ->get(1)->getRowArray();
            if (!$row) {
                return false;
            }
            return (int) ($row['requested_by_user_id'] ?? 0) === $actorId
                || (int) ($row['created_by_user_id'] ?? 0) === $actorId;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Validate return / recovery request against active AMS assignment.
     */
    protected function normalizeReturnDetails(array $user, array $details, $assetId, $assetName, $nature, $isStaff, $employeeUserId)
    {
        $assetId = trim((string) $assetId);
        if ($assetId === '') {
            throw new \InvalidArgumentException('Select the asset to return.');
        }

        $registry = new AssetRegistryModel();
        $brandId = $this->brandId($user);
        $reg = $registry->findRegistration($brandId, $assetId);
        if (!$reg) {
            throw new \RuntimeException('Only AMS-registered assets can be returned. Register the asset first.');
        }

        $active = $registry->listActiveAssignments($brandId, $assetId);
        if (count($active) < 1) {
            throw new \RuntimeException('This asset has no active assignment to return.');
        }

        $actorId = $this->actorId($user);
        $fromAssignmentId = (int) ($details['from_assignment_id'] ?? 0);
        $chosenAssignment = null;
        foreach ($active as $asg) {
            if ($fromAssignmentId > 0 && (int) $asg['assignment_id'] === $fromAssignmentId) {
                $chosenAssignment = $asg;
                break;
            }
            if ($isStaff && (
                (int) ($asg['employee_user_id'] ?? 0) === $actorId
                || (int) ($asg['responsible_head_user_id'] ?? 0) === $actorId
            )) {
                $chosenAssignment = $asg;
            }
        }

        if ($isStaff) {
            if (!$chosenAssignment && $fromAssignmentId > 0) {
                foreach ($active as $asg) {
                    if ((int) $asg['assignment_id'] === $fromAssignmentId) {
                        $chosenAssignment = $asg;
                        break;
                    }
                }
            }
            if (!$chosenAssignment) {
                throw new \RuntimeException('Select the assignment to return.');
            }
            $holderId = (int) ($chosenAssignment['employee_user_id'] ?? 0);
            $headId = (int) ($chosenAssignment['responsible_head_user_id'] ?? 0);
            $isAccountability = $headId > 0 && $headId === $actorId;
            $isHolder = $holderId > 0 && $holderId === $actorId;
            if (!$isHolder && !$isAccountability && !$this->userMayReturnAssetForUser($user, $holderId > 0 ? $holderId : $headId)) {
                // Team Lead may also return department-shared assets in their department.
                $scope = strtolower((string) ($chosenAssignment['assignment_scope'] ?? ''));
                $asgDept = (int) ($chosenAssignment['department_id'] ?? 0);
                $userDept = (int) ($user['department_id'] ?? 0);
                $deptSharedOk = $this->isTeamLeadUser($user)
                    && in_array($scope, array('department', 'location'), true)
                    && $userDept > 0
                    && ($asgDept === $userDept || $asgDept <= 0);
                if (!$deptSharedOk) {
                    throw new \RuntimeException('You can only return your own assets, accountability assets, or assets held by your team.');
                }
            }
            $details['initiated_by'] = (!$isHolder && !$isAccountability && $this->isTeamLeadUser($user))
                ? 'team_lead_return'
                : ($isAccountability ? 'accountability_return' : 'staff_return');
            $details['return_requested_by_user_id'] = $actorId;
            $details['return_requested_by_name'] = $this->actorName($user);
            $details['requester_department_id'] = (int) ($user['department_id'] ?? 0);
            $details['requester_department_name'] = (string) ($user['department_name'] ?? '');
            $details['responsible_head_user_id'] = $headId;
            $details['responsible_head_name'] = (string) ($chosenAssignment['responsible_head_name'] ?? '');
            $details['assignment_scope'] = (string) ($chosenAssignment['assignment_scope'] ?? 'employee');
            $details['department_id'] = (int) ($chosenAssignment['department_id'] ?? 0);
        } else {
            $holderId = (int) ($details['employee_user_id'] ?? $employeeUserId);
            if ($fromAssignmentId > 0) {
                foreach ($active as $asg) {
                    if ((int) $asg['assignment_id'] === $fromAssignmentId) {
                        $chosenAssignment = $asg;
                        break;
                    }
                }
            }
            if (!$chosenAssignment && $holderId > 0) {
                foreach ($active as $asg) {
                    if ((int) ($asg['employee_user_id'] ?? 0) === $holderId) {
                        $chosenAssignment = $asg;
                        break;
                    }
                }
            }
            $chosenAssignment = $chosenAssignment ?: $active[0];
            $details['initiated_by'] = 'admin_recovery';
        }

        $details['asset_id'] = (string) ($reg['display_asset_id'] ?? $assetId);
        $details['asset_name'] = $assetName !== '' ? $assetName : (string) ($reg['asset_name'] ?? '');
        $details['asset_nature'] = (string) ($reg['asset_nature'] ?? $nature);
        $details['from_assignment_id'] = (int) ($chosenAssignment['assignment_id'] ?? 0);
        $details['from_employee_user_id'] = (int) ($chosenAssignment['employee_user_id'] ?? 0);
        $details['from_employee_name'] = (string) ($chosenAssignment['employee_name'] ?? '');
        $details['employee_user_id'] = (int) ($chosenAssignment['employee_user_id'] ?? 0);
        $details['employee_name'] = (string) ($chosenAssignment['employee_name'] ?? '');
        $details['employee_code'] = (string) ($chosenAssignment['employee_grid_id'] ?? '');
        $details['return_condition'] = trim((string) ($details['return_condition'] ?? 'good'));
        $details['registration_id'] = (int) ($reg['id'] ?? 0);

        if ((int) $details['from_assignment_id'] <= 0) {
            throw new \RuntimeException('Unable to resolve the active assignment for this return.');
        }

        if ($isStaff) {
            $duplicate = $this->db->table($this->table)
                ->select('id, ticket_no')
                ->where('brand_id', $brandId)
                ->where('ticket_type', 'return')
                ->where('asset_id', (string) ($reg['display_asset_id'] ?? $assetId))
                ->where('deleted', 0)
                ->whereIn('status', array('submitted', 'approved', 'acknowledged', 'in_progress', 'pending'))
                ->like('details_json', '"from_assignment_id":' . (int) $details['from_assignment_id'])
                ->get(1)
                ->getRowArray();
            if ($duplicate) {
                throw new \RuntimeException(
                    'An open return request already exists for this assignment'
                    . (!empty($duplicate['ticket_no']) ? ': ' . $duplicate['ticket_no'] : '.')
                );
            }
        }

        return $details;
    }

    /** Staff may return own assets; Team Leads may return assets held by department members. */
    protected function userMayReturnAssetForUser(array $user, $holderId)
    {
        $holderId = (int) $holderId;
        $actorId = $this->actorId($user);
        if ($holderId <= 0) {
            return false;
        }
        if ($holderId === $actorId) {
            return true;
        }
        if (!$this->isTeamLeadUser($user)) {
            return false;
        }
        $deptId = (int) ($user['department_id'] ?? 0);
        if ($deptId <= 0) {
            return false;
        }
        $teamIds = (new AssetManagementUserModel())->teamMemberIds(
            $this->brandId($user),
            $deptId,
            0
        );
        return in_array($holderId, $teamIds, true);
    }

    protected function executeReturnTicket(array $admin, array $ticket, array $data = array())
    {
        $details = is_array($ticket['details'] ?? null) ? $ticket['details'] : array();
        if (isset($data['details']) && is_array($data['details'])) {
            $details = array_merge($details, $data['details']);
        }
        $assetId = trim((string) ($ticket['asset_id'] ?? $details['asset_id'] ?? ''));
        if ($assetId === '') {
            throw new \RuntimeException('Return ticket is missing the asset id.');
        }

        $result = (new AssetRegistryModel())->returnCustody($admin, $assetId, array(
            'from_assignment_id' => (int) ($details['from_assignment_id'] ?? 0),
            'from_employee_user_id' => (int) ($details['from_employee_user_id'] ?? $ticket['employee_user_id'] ?? 0),
            'return_condition' => (string) ($details['return_condition'] ?? ''),
            'ops_ticket_id' => (int) ($ticket['id'] ?? 0),
            'condition' => (string) ($details['return_condition'] ?? ''),
        ));

        return array(
            'asset_id' => $assetId,
            'from_employee_user_id' => (int) ($details['from_employee_user_id'] ?? $ticket['employee_user_id'] ?? 0),
            'from_employee_name' => (string) ($details['from_employee_name'] ?? $ticket['employee_name'] ?? ''),
            'returned_at' => date('Y-m-d H:i:s'),
            'registration' => $result,
        );
    }

    protected function executeTransferTicket(array $admin, array $ticket, array $data = array())
    {
        $details = is_array($ticket['details'] ?? null) ? $ticket['details'] : array();
        if (isset($data['details']) && is_array($data['details'])) {
            $details = array_merge($details, $data['details']);
        }
        $assetId = trim((string) ($ticket['asset_id'] ?? ''));
        if ($assetId === '') {
            throw new \RuntimeException('Transfer ticket is missing the asset id.');
        }

        $toUserId = (int) ($details['to_employee_user_id'] ?? 0);
        $toEmp = $this->resolveEmployee(
            $admin,
            $toUserId,
            (string) ($details['to_employee_grid_id'] ?? $details['to_employee'] ?? ''),
            (string) ($details['to_employee_name'] ?? '')
        );
        if (!$toEmp) {
            throw new \RuntimeException('Cannot execute transfer: destination employee is invalid.');
        }

        $result = (new AssetRegistryModel())->transferCustody($admin, $assetId, array(
            'user_id' => (int) $toEmp['id'],
            'name' => (string) ($toEmp['name'] ?? ''),
            'email' => (string) ($toEmp['email'] ?? ''),
            'grid_id' => (string) ($toEmp['grid_id'] ?? $toEmp['employee_code'] ?? ''),
            'employee_code' => (string) ($toEmp['employee_code'] ?? ''),
            'department' => (string) ($toEmp['department_name'] ?? ''),
        ), array(
            'from_assignment_id' => (int) ($details['from_assignment_id'] ?? 0),
            'from_employee_user_id' => (int) ($details['from_employee_user_id'] ?? 0),
            'reason' => (string) ($ticket['reason'] ?? ''),
            'details' => array(
                'notes' => 'Executed from transfer request ' . (string) ($ticket['ticket_no'] ?? ''),
                'ops_ticket_id' => (int) ($ticket['id'] ?? 0),
                'ops_ticket_no' => (string) ($ticket['ticket_no'] ?? ''),
                'asset_request_id' => (int) ($details['asset_request_id'] ?? 0),
            ),
        ));

        $fulfilledRequest = null;
        $assetRequestId = (int) ($details['asset_request_id'] ?? $data['asset_request_id'] ?? 0);
        if ($assetRequestId > 0) {
            $fulfilledRequest = (new AssetRequestModel())->fulfillAfterCustodyTransfer(
                $assetRequestId,
                $admin,
                $assetId,
                array(
                    'asset_name' => (string) ($ticket['asset_name'] ?? ''),
                    'to_employee_user_id' => (int) $toEmp['id'],
                    'to_employee_name' => (string) ($toEmp['name'] ?? ''),
                    'to_employee_grid_id' => (string) ($toEmp['grid_id'] ?? $toEmp['employee_code'] ?? ''),
                    'ops_ticket_id' => (int) ($ticket['id'] ?? 0),
                    'ops_ticket_no' => (string) ($ticket['ticket_no'] ?? ''),
                )
            );
        }

        return array(
            'to_employee_user_id' => (int) $toEmp['id'],
            'to_employee_name' => (string) ($toEmp['name'] ?? ''),
            'to_employee_grid_id' => (string) ($toEmp['grid_id'] ?? $toEmp['employee_code'] ?? ''),
            'assignment_id' => (int) ($result['assignment']['id'] ?? $result['id'] ?? 0),
            'asset_id' => $assetId,
            'asset_request_id' => $assetRequestId,
            'asset_request_fulfilled' => $fulfilledRequest ? true : false,
            'executed_at' => date('Y-m-d H:i:s'),
        );
    }

    /**
     * Validate repair / maintenance / warranty ticket against registered asset + open-duplicate guard.
     */
    protected function normalizeMaintenanceDetails(array $user, array $details, $assetId, $assetName, $nature, $isStaff, $type)
    {
        $assetId = trim((string) $assetId);
        if ($assetId === '') {
            throw new \InvalidArgumentException('Select a registered asset for this request.');
        }

        $brandId = $this->brandId($user);
        $registry = new AssetRegistryModel();
        $life = new AssetLifecycleService();
        $reg = $registry->findRegistration($brandId, $assetId);
        if (!$reg) {
            throw new \RuntimeException('Only AMS-registered assets can be reported. Register the asset first.');
        }

        $lifeStatus = strtolower((string) ($reg['lifecycle_status'] ?? ''));
        $incidentLinkedRepair = !empty($details['linked_incident_id']);
        if (in_array($lifeStatus, array('incident_under_review', 'missing', 'lost', 'damaged_unusable'), true) && !$incidentLinkedRepair) {
            throw new \RuntimeException('This asset is blocked by an unresolved incident. Create the repair from the Incident workspace.');
        }
        if (in_array($lifeStatus, array('disposal_pending', 'disposed', 'retired'), true)) {
            throw new \RuntimeException('Assets in disposal, disposed, or retired cannot enter maintenance/repair.');
        }

        if ($life->hasOpenRepair($brandId, (string) ($reg['display_asset_id'] ?? $assetId))) {
            throw new \RuntimeException('An open repair / maintenance request already exists for this asset.');
        }

        // Staff must be authorized (personal custody, team custody for Team Lead, or department/location asset).
        if ($isStaff) {
            $reportable = $life->listReportableAssets($user, (string) ($reg['asset_nature'] ?? ''));
            $ok = false;
            $matchAsset = (string) ($reg['display_asset_id'] ?? $assetId);
            foreach ($reportable as $r) {
                if ((string) ($r['asset_id'] ?? '') === $matchAsset
                    || (string) ($r['asset_id'] ?? '') === $assetId
                    || (int) ($r['registration_id'] ?? 0) === (int) $reg['id']
                ) {
                    $ok = true;
                    $details['assignment_scope'] = (string) ($r['assignment_scope'] ?? $details['assignment_scope'] ?? 'employee');
                    $details['department_name'] = (string) ($r['department_name'] ?? $details['department_name'] ?? '');
                    $details['location_name'] = (string) ($r['location_name'] ?? $details['location_name'] ?? '');
                    $details['from_assignment_id'] = (int) ($r['assignment_id'] ?? $details['from_assignment_id'] ?? 0);
                    $holderId = (int) ($r['employee_user_id'] ?? 0);
                    if ($holderId > 0) {
                        $details['from_employee_user_id'] = $holderId;
                        $details['from_employee_name'] = (string) ($r['employee_name'] ?? '');
                    }
                    break;
                }
            }
            if (!$ok) {
                throw new \RuntimeException('You can only report assets assigned to you, your team (Team Lead), or shared assets in your department.');
            }
            // Prefer active assignment holder for acknowledgment ownership.
            if (empty($details['from_employee_user_id'])) {
                $active = $registry->listActiveAssignments($brandId, $matchAsset);
                foreach ($active as $asg) {
                    $hid = (int) ($asg['employee_user_id'] ?? 0);
                    if ($hid > 0) {
                        $details['from_employee_user_id'] = $hid;
                        $details['from_employee_name'] = (string) ($asg['employee_name'] ?? '');
                        $details['from_assignment_id'] = (int) ($asg['id'] ?? $details['from_assignment_id'] ?? 0);
                        break;
                    }
                }
            }
            if (empty($details['from_employee_user_id'])) {
                $details['from_employee_user_id'] = $this->actorId($user);
                $details['from_employee_name'] = $this->actorName($user);
            }
            if ($this->isTeamLeadUser($user) && (int) $details['from_employee_user_id'] !== $this->actorId($user)) {
                $details['lead_initiated'] = true;
                $details['lead_requested_by_user_id'] = $this->actorId($user);
                $details['lead_requested_by_name'] = $this->actorName($user);
            }
        }

        $meta = array();
        if (!empty($reg['digital_meta_json'])) {
            $decoded = json_decode((string) $reg['digital_meta_json'], true);
            $meta = is_array($decoded) ? $decoded : array();
        }
        $resolvedNature = strtolower((string) ($reg['asset_nature'] ?? $nature));
        if ($type === 'maintenance' && $resolvedNature === 'digital') {
            throw new \InvalidArgumentException('Digital assets renew on the Renewals tab — use Repair tickets for physical assets only.');
        }
        $warranty = is_array($meta['warranty'] ?? null) ? $meta['warranty'] : array();
        $maint = is_array($meta['maintenance'] ?? null) ? $meta['maintenance'] : array();

        $details['asset_id'] = (string) ($reg['display_asset_id'] ?? $assetId);
        $details['asset_name'] = $assetName !== '' ? $assetName : (string) ($reg['asset_name'] ?? '');
        $details['asset_nature'] = (string) ($reg['asset_nature'] ?? $nature);
        $details['registration_id'] = (int) $reg['id'];
        $details['category'] = (string) ($reg['category'] ?? '');
        $details['asset_type'] = (string) ($reg['asset_type'] ?? '');
        $details['department_name'] = (string) ($details['department_name'] ?? $reg['department_name'] ?? '');
        $details['location_name'] = (string) ($details['location_name'] ?? $reg['location_name'] ?? '');
        $details['warranty_snapshot'] = $warranty;
        $details['maintenance_snapshot'] = $maint;
        $details['warranty_status'] = (string) ($warranty['status'] ?? '');
        $details['timeline'] = is_array($details['timeline'] ?? null) ? $details['timeline'] : array();
        $details['timeline'][] = array(
            'event' => 'reported',
            'at' => date('Y-m-d H:i:s'),
            'by' => $this->actorName($user),
            'type' => $type,
        );

        if (empty($details['issue_type'])) {
            $details['issue_type'] = $type === 'warranty' ? 'warranty' : 'repair';
        }
        $details['severity'] = strtolower(trim((string) ($details['severity'] ?? 'medium')));
        if (!in_array($details['severity'], array('low', 'medium', 'high', 'critical'), true)) {
            $details['severity'] = 'medium';
        }
        $details['asset_usability'] = strtolower(trim((string) ($details['asset_usability'] ?? 'partially_usable')));
        if (!in_array($details['asset_usability'], array('usable', 'partially_usable', 'not_usable'), true)) {
            $details['asset_usability'] = 'partially_usable';
        }
        $details['on_site_service'] = !empty($details['on_site_service'])
            || in_array(strtolower((string) ($details['assignment_scope'] ?? '')), array('department', 'location'), true);

        return $details;
    }

    /**
     * Admin status transitions for maintenance / warranty — updates registry lifecycle, finance, outcomes.
     */
    protected function executeMaintenanceStatusChange(array $admin, array $ticket, $status, array $data, array $details)
    {
        $life = new AssetLifecycleService();
        $assetId = trim((string) ($ticket['asset_id'] ?? $details['asset_id'] ?? ''));
        $note = '';
        $nextStatus = $status;

        if (isset($data['details']) && is_array($data['details'])) {
            $details = array_merge($details, $data['details']);
        }

        // Service type (Warranty | Paid) is set only via Start Repair after approval.
        if (!empty($data['service_route']) || !empty($data['service_type'])) {
            $rawRoute = (string) ($data['service_type'] ?? $data['service_route'] ?? '');
            $serviceType = $this->normalizeRepairServiceType($rawRoute);
            if ($serviceType === '') {
                throw new \InvalidArgumentException('Invalid service type. Choose Warranty Service or Paid Service.');
            }
            if (!in_array((string) ($ticket['status'] ?? ''), array(
                'approved', 'waiting_handover', 'waiting_warranty', 'under_diagnosis', 'under_repair',
                'waiting_finance', 'waiting_parts', 'vendor_service', 'testing', 'in_progress',
            ), true) && !in_array($status, array('under_repair', 'under_diagnosis', 'vendor_service'), true)
            ) {
                throw new \RuntimeException('Approve the repair before starting work or selecting a service type.');
            }
            $details['service_type'] = $serviceType;
            $details['service_route'] = $serviceType === 'paid' ? 'external' : 'warranty';
            if (in_array($status, array('under_repair', 'under_diagnosis', 'vendor_service'), true)) {
                $details['lifecycle_label'] = 'In Repair';
            }
            $note = 'Service type set to ' . ($serviceType === 'paid' ? 'Paid Service' : 'Warranty Service') . '.';
        }

        if ($status === 'approved' && empty($data['service_type']) && empty($data['service_route'])) {
            // Approved — Start Repair (service type) comes next. No service/cost/finance at this stage.
            if (!in_array((string) ($ticket['status'] ?? ''), array('submitted', 'under_review', 'more_info_required'), true)) {
                throw new \RuntimeException('Only requests pending Admin review can be approved.');
            }
            $nextStatus = 'approved';
            $details['lifecycle_label'] = 'Approved';
            $details['admin_approved_at'] = date('Y-m-d H:i:s');
            $details['admin_approved_by'] = $this->actorName($admin);
            $details['admin_approved_by_user_id'] = $this->actorId($admin);
            $note = 'Repair approved — use Start Repair to choose Warranty Service or Paid Service.';
        }

        // Explicit Start Repair / Awaiting Repair after approval.
        if (in_array($status, array('waiting_handover', 'received_for_repair', 'awaiting_repair'), true)) {
            if (!in_array((string) ($ticket['status'] ?? ''), array('approved', 'waiting_handover', 'received_for_repair'), true)
                && empty($details['admin_approved_at'])
            ) {
                throw new \RuntimeException('Do not start repair until Admin has approved the request.');
            }
            $nextStatus = $status === 'awaiting_repair' ? 'waiting_handover' : $status;
            $details['lifecycle_label'] = 'Awaiting Repair';
            $details['repair_started_at'] = $details['repair_started_at'] ?? date('Y-m-d H:i:s');
            $note = $note !== '' ? $note : 'Asset marked Awaiting Repair.';
        }

        if (in_array($status, array('under_repair', 'under_diagnosis', 'vendor_service'), true)) {
            if (!in_array((string) ($ticket['status'] ?? ''), array(
                'approved', 'waiting_handover', 'received_for_repair', 'under_diagnosis', 'waiting_warranty',
                'waiting_finance', 'waiting_parts', 'under_repair', 'vendor_service', 'testing',
            ), true) && empty($details['admin_approved_at'])) {
                throw new \RuntimeException('Do not start repair until Admin has approved the request.');
            }
            $details['lifecycle_label'] = 'In Repair';
        }

        // Start under-maintenance lifecycle when work begins (not on mere approve/reject).
        $startWork = array(
            'waiting_handover', 'received_for_repair', 'under_diagnosis', 'waiting_warranty',
            'waiting_parts', 'under_repair', 'vendor_service', 'testing', 'in_progress',
        );
        if (in_array($nextStatus, $startWork, true) && $assetId !== '') {
            try {
                $life->setAssetUnderMaintenance($admin, $assetId, array(
                    'open_repair' => (string) ($ticket['ticket_no'] ?? ''),
                    'current_status' => 'Under Maintenance',
                    'vendor' => (string) ($details['vendor'] ?? ''),
                ));
            } catch (\Throwable $e) {
                log_message('error', 'AMS setAssetUnderMaintenance: {message}', array('message' => $e->getMessage()));
                $note = ($note !== '' ? $note . ' ' : '') . 'Repair started (asset tracking update deferred).';
            }
        }

        // Paid/warranty markers only. Real Finance erp_requests are created at handoff after work completed.
        $routeNow = strtolower((string) ($details['service_type'] ?? $details['service_route'] ?? $data['service_route'] ?? ''));
        if (in_array($routeNow, array('paid_vendor', 'vendor', 'paid', 'external'), true)) {
            $details['service_route'] = 'external';
            $details['service_type'] = 'paid';
            $routeNow = 'paid';
        }
        if (in_array($routeNow, array('warranty', 'warranty_service'), true)) {
            $details['service_type'] = 'warranty';
            $details['service_route'] = 'warranty';
            $routeNow = 'warranty';
        }
        $amountHint = (float) ($data['estimated_cost'] ?? $details['estimated_cost'] ?? $details['actual_cost'] ?? 0);
        $paidRoute = $routeNow === 'paid' || !empty($details['finance_required']);

        if ($status === 'repair_work_completed') {
            $nextStatus = 'repair_work_completed';
            $details['lifecycle_label'] = 'Finance Handoff Pending';
            if ($paidRoute) {
                $details['finance_required'] = 1;
                $curFin = strtolower((string) ($details['finance_status'] ?? ''));
                if (!in_array($curFin, array('sent', 'acknowledged', 'ready_to_send'), true)) {
                    $details['finance_status'] = 'documents_pending';
                }
            }
            $note = $note !== '' ? $note : 'Repair work completed — Finance handoff pending.';
        } elseif ($paidRoute && in_array($status, array('under_repair', 'approved'), true)) {
            $details['finance_required'] = 1;
            if (empty($details['finance_status']) || in_array((string) $details['finance_status'], array('not_required', 'none'), true)) {
                $details['finance_status'] = 'not_started';
            }
            if ($amountHint > 0) {
                $details['estimated_cost'] = $amountHint;
            }
        } elseif ($routeNow === 'warranty') {
            $details['finance_required'] = 0;
            if (empty($details['finance_request_id'])) {
                $details['finance_status'] = 'not_required';
            }
        }

        // Finance rejection is linked-only — never becomes an operational repair status.
        if ($status === 'finance_rejected' || (!empty($data['finance_decision']) && strtolower((string) $data['finance_decision']) === 'rejected')) {
            $reason = trim((string) ($data['rejection_reason'] ?? $data['resolution'] ?? ''));
            if ($reason === '') {
                throw new \InvalidArgumentException('Finance rejection reason is required.');
            }
            $details['finance_status'] = 'rejected';
            $details['finance_rejection_reason'] = $reason;
            $details['finance_rejected_at'] = date('Y-m-d H:i:s');
            $currentOps = strtolower((string) ($ticket['status'] ?? 'under_repair'));
            if ($currentOps === 'finance_rejected' || $currentOps === 'waiting_finance') {
                $nextStatus = 'under_repair';
            } else {
                $nextStatus = $currentOps !== '' ? $currentOps : 'under_repair';
            }
            $details['lifecycle_label'] = 'In Repair';
            $note = 'Finance rejected (linked status only): ' . $reason . '. Operational repair continues.';
        }

        if (!empty($data['finance_decision']) && strtolower((string) $data['finance_decision']) === 'approved') {
            $details['finance_status'] = 'acknowledged';
            if (strtolower((string) ($ticket['status'] ?? '')) === 'waiting_finance') {
                $nextStatus = 'under_repair';
            } else {
                $nextStatus = strtolower((string) ($ticket['status'] ?? 'under_repair'));
            }
            $details['lifecycle_label'] = 'In Repair';
            $note = 'Finance acknowledged — operational repair continues.';
        }

        // Creating a finance child must not replace operational status with waiting_finance as the only path.
        if ($nextStatus === 'waiting_finance') {
            $details['finance_status'] = $details['finance_status'] ?? 'pending';
            $details['lifecycle_label'] = 'In Repair';
            $nextStatus = 'under_repair';
            $note = ($note !== '' ? $note . ' ' : '') . 'Finance request linked; repair remains In Repair.';
        }

        // Completion / quality return — asset is restored and awaits staff acknowledgment.
        $completeStatuses = array('completed', 'resolved', 'returned_to_service', 'closed');
        if (in_array($status, $completeStatuses, true) || in_array($nextStatus, $completeStatuses, true)) {
            $awaitingAck = empty($data['force_close']) && empty($details['staff_acknowledged_at'])
                && !in_array((string) ($ticket['status'] ?? ''), array('completed', 'closed'), true);
            // Admin finishing work returns asset for staff acknowledgment (unless already acknowledged).
            if (!$this->isStaffUser($admin) && $awaitingAck && in_array($status, array('completed', 'resolved', 'returned_to_service', 'closed'), true)) {
                $outcome = strtolower(trim((string) ($data['outcome'] ?? $details['outcome'] ?? 'repaired')));
                $details['outcome'] = $outcome;
                $details['quality_verified_at'] = date('Y-m-d H:i:s');
                $details['quality_verified_by'] = $this->actorName($admin);
                $details['work_done'] = (string) ($data['work_done'] ?? $details['work_done'] ?? '');
                $details['diagnosis'] = (string) ($data['diagnosis'] ?? $details['diagnosis'] ?? '');
                if (isset($data['actual_cost'])) {
                    $details['actual_cost'] = (float) $data['actual_cost'];
                }
                if ($assetId !== '') {
                    $life->restoreAssetAfterService($admin, $assetId, array(
                        'last_maintenance' => date('Y-m-d'),
                        'current_status' => 'In Service',
                        'open_repair' => '',
                        'repair_cost' => (string) ($details['actual_cost'] ?? $details['estimated_cost'] ?? ''),
                        'vendor' => (string) ($details['vendor'] ?? ''),
                        'history_entry' => array(
                            'ticket_no' => (string) ($ticket['ticket_no'] ?? ''),
                            'outcome' => $outcome,
                            'at' => date('Y-m-d H:i:s'),
                            'route' => (string) ($details['service_route'] ?? ''),
                            'awaiting_ack' => true,
                        ),
                    ));
                }
                $nextStatus = 'returned_to_service';
                $details['lifecycle_label'] = 'Repaired';
                $note = 'Repair completed and quality verified. Returned to assignee — awaiting acknowledgment.';
            } elseif (in_array((string) ($ticket['status'] ?? ''), array('completed', 'closed'), true)) {
                throw new \RuntimeException('Repair is already completed.');
            } else {
                $outcome = strtolower(trim((string) ($data['outcome'] ?? $details['outcome'] ?? 'repaired')));
                $details['outcome'] = $outcome;
                $details['completed_at'] = date('Y-m-d H:i:s');
                $details['work_done'] = (string) ($data['work_done'] ?? $details['work_done'] ?? '');
                $details['lifecycle_label'] = 'Completed';
                $nextStatus = 'completed';
                if (!empty($data['force_close'])) {
                    $svc = $this->normalizeRepairServiceType($details['service_type'] ?? $details['service_route'] ?? '');
                    $note = $svc === 'warranty'
                        ? 'Warranty service completed. No Finance handoff.'
                        : ('Repair completed. Outcome: ' . $outcome . '.');
                } else {
                    $note = 'Repair closed after staff acknowledgment. Outcome: ' . $outcome . '.';
                }
            }
        }

        if ($status === 'beyond_repair' || $nextStatus === 'beyond_repair') {
            $details['outcome'] = 'beyond_economic_repair';
            $details['beyond_repair_reason'] = (string) ($data['reason'] ?? $data['resolution'] ?? $details['beyond_repair_reason'] ?? '');
            $details['beyond_repair_at'] = date('Y-m-d H:i:s');
            if ($assetId !== '') {
                $life->markBeyondRepair($admin, $assetId, array(
                    'open_repair' => (string) ($ticket['ticket_no'] ?? ''),
                    'history_entry' => array(
                        'ticket_no' => (string) ($ticket['ticket_no'] ?? ''),
                        'outcome' => 'beyond_economic_repair',
                        'reason' => $details['beyond_repair_reason'],
                        'at' => date('Y-m-d H:i:s'),
                    ),
                ));
            }
            $nextStatus = 'beyond_repair';
            $note = 'Marked beyond economic repair. Use Disposal or Replacement — not automatic delete.';
        }

        // Rejection must NOT put asset under maintenance.
        if ($status === 'rejected') {
            $note = 'Repair rejected: ' . (string) ($details['rejection_reason'] ?? '');
        }

        $details['timeline'] = is_array($details['timeline'] ?? null) ? $details['timeline'] : array();
        $details['timeline'][] = array(
            'event' => $nextStatus,
            'at' => date('Y-m-d H:i:s'),
            'by' => $this->actorName($admin),
            'note' => $note,
            'previous' => (string) ($ticket['status'] ?? ''),
        );

        return array(
            'details' => $details,
            'status' => $nextStatus,
            'resolution_note' => $note,
        );
    }

    /** Role- and state-aware actions for Incident, Disposal, and Exit Clearance. */
    public function decorateOperationalRow(array $user, array $row)
    {
        $type = (string) ($row['ticket_type'] ?? '');
        if (!in_array($type, array('damage_loss', 'disposal', 'exit_clearance'), true)) {
            return $row;
        }
        $status = strtolower((string) ($row['status'] ?? 'submitted'));
        $terminal = in_array($status, array('completed', 'closed', 'rejected', 'cancelled'), true);
        $row['is_terminal'] = $terminal ? 1 : 0;
        $row['read_only'] = $terminal ? 1 : 0;
        $row['lifecycle_label'] = (string) (($row['details']['lifecycle_label'] ?? '') ?: ucwords(str_replace('_', ' ', $status)));
        $row['available_actions'] = array();

        if ($this->isStaffUser($user)) {
            $row['read_only'] = 1;
            if ($type === 'exit_clearance') {
                $details = is_array($row['details'] ?? null) ? $row['details'] : array();
                $clearanceAssets = is_array($details['clearance_assets'] ?? null)
                    ? $details['clearance_assets']
                    : (is_array($details['asset_snapshot'] ?? null) ? $details['asset_snapshot'] : array());
                $hasPending = false;
                foreach ($clearanceAssets as $clearanceAsset) {
                    if (strtolower((string) ($clearanceAsset['clearance_status'] ?? 'requested')) === 'requested') {
                        $hasPending = true;
                        break;
                    }
                }
                $row['read_only'] = (!$terminal && $hasPending) ? 0 : 1;
                $row['available_actions'] = (!$terminal && $hasPending) ? array('employee_submit_asset') : array();
                $row['staff_view'] = array(
                    'reference' => (string) ($row['ticket_no'] ?? ''),
                    'last_working_date' => (string) ($details['last_working_date'] ?? ''),
                    'status' => $status,
                    'lifecycle_label' => (string) ($row['lifecycle_label'] ?? ''),
                    'assets' => $clearanceAssets,
                    'outstanding' => !$terminal,
                    'progress' => is_array($details['clearance_progress'] ?? null) ? $details['clearance_progress'] : array(),
                );
            }
            return $row;
        }

        if ($terminal) {
            return $row;
        }

        $maps = array(
            'damage_loss' => array(
                'submitted' => array('start_investigation', 'request_information', 'reject'),
                'more_info_required' => array('resume_investigation', 'reject'),
                'under_review' => array('confirm_damage', 'confirm_lost', 'resolve_no_action', 'reject'),
                'in_progress' => array('create_repair', 'confirm_lost', 'recover_asset', 'resolve_no_action'),
                'resolved' => array('close_incident', 'recover_asset'),
            ),
            'disposal' => array(
                'submitted' => array('start_review', 'reject'),
                'under_review' => array('approve_disposal', 'reject'),
                'approved' => array('start_disposal', 'cancel'),
                'in_progress' => array('complete_disposal', 'cancel'),
                'disposal_in_progress' => array('complete_disposal'),
                'finance_pending' => array(),
            ),
            'exit_clearance' => array(
                'submitted' => array('admin_receive_asset', 'cancel_clearance'),
                'in_progress' => array('admin_receive_asset', 'close_clearance'),
            ),
        );
        $row['available_actions'] = $maps[$type][$status] ?? array();
        if ($type === 'damage_loss' && $status === 'resolved'
            && (string) ($row['details']['incident_outcome'] ?? '') === 'lost'
        ) {
            $row['available_actions'] = !empty($row['details']['finance_request_id'])
                ? array('close_incident', 'recover_asset')
                : array('send_loss_to_finance', 'recover_asset');
        }
        return $row;
    }

    public function applyOperationalAction(array $user, $id, $action, array $data = array())
    {
        $brandId = $this->brandId($user);
        $row = $this->findTicket($brandId, (int) $id);
        if (!$row) {
            throw new \RuntimeException('Operational case not found.');
        }
        $type = (string) ($row['ticket_type'] ?? '');
        if (!in_array($type, array('damage_loss', 'disposal', 'exit_clearance'), true)) {
            throw new \RuntimeException('This action is not valid for the selected ticket.');
        }
        if ($type === 'exit_clearance') {
            throw new \RuntimeException('Asset Exit Clearance uses dedicated per-asset Submit/Receive actions and a separate Close action.');
        }
        if ($this->isStaffUser($user)) {
            throw new \RuntimeException('Only Asset Admin can perform this workflow action.');
        }

        $decorated = $this->decorateOperationalRow($user, $row);
        $action = strtolower(trim((string) $action));
        if (!in_array($action, $decorated['available_actions'] ?? array(), true)) {
            throw new \RuntimeException('This action is not allowed in the current stage.');
        }

        $details = is_array($row['details'] ?? null) ? $row['details'] : array();
        $status = strtolower((string) ($row['status'] ?? 'submitted'));
        $next = $status;
        $label = '';
        $note = trim((string) ($data['reason'] ?? $data['notes'] ?? $data['resolution'] ?? ''));
        $assetId = trim((string) ($row['asset_id'] ?? ''));
        $life = new AssetLifecycleService();

        if (in_array($action, array('reject', 'cancel', 'request_information', 'place_on_hold'), true) && $note === '') {
            throw new \InvalidArgumentException('A reason is required for this action.');
        }

        if ($type === 'damage_loss') {
            if ($action === 'start_investigation' || $action === 'resume_investigation') {
                $next = 'under_review';
                $label = 'Under Investigation';
            } elseif ($action === 'request_information') {
                $next = 'more_info_required';
                $label = 'Information Required';
            } elseif ($action === 'confirm_damage') {
                $next = 'in_progress';
                $label = 'Damage Confirmed';
                $details['incident_outcome'] = 'damage_confirmed';
                if ($assetId !== '') {
                    $life->updateAssetLifecycle($user, $assetId, 'unavailable', array('current_status' => 'Incident — Damage Confirmed'));
                }
            } elseif ($action === 'confirm_lost') {
                $next = 'resolved';
                $label = 'Loss Confirmed — Finance Handoff Required';
                $details['incident_outcome'] = 'lost';
                $details['police_reference'] = (string) ($data['police_reference'] ?? $details['police_reference'] ?? '');
                if ($assetId !== '') {
                    $life->updateAssetLifecycle($user, $assetId, 'lost', array('current_status' => 'Lost / Stolen'));
                }
            } elseif ($action === 'send_loss_to_finance') {
                $bookValue = (float) ($data['book_value'] ?? $details['book_value'] ?? 0);
                if ($bookValue < 0) {
                    throw new \InvalidArgumentException('Book value cannot be negative.');
                }
                if (!empty($details['finance_request_id'])) {
                    throw new \RuntimeException('This loss is already linked to Finance.');
                }
                $finance = $life->createFinanceChildRequest($user, $row, array(
                    'kind' => 'asset_loss_writeoff',
                    'title' => 'Asset loss write-off — ' . (string) ($row['asset_name'] ?? $assetId),
                    'problem' => (string) ($row['reason'] ?? 'Lost or stolen asset'),
                    'justification' => $note !== '' ? $note : 'Record the loss and clear the remaining asset book value.',
                    'estimated_amount' => $bookValue,
                    'currency' => (string) ($data['currency'] ?? 'INR'),
                ));
                $details['book_value'] = $bookValue;
                $details['finance_request_id'] = (int) ($finance['id'] ?? 0);
                $details['finance_request_no'] = (string) ($finance['request_no'] ?? '');
                $details['finance_status'] = 'sent';
                $details['finance_sent_at'] = date('Y-m-d H:i:s');
                $next = 'resolved';
                $label = 'Loss Confirmed — Sent to Finance';
            } elseif ($action === 'create_repair') {
                $repair = $this->createTicket($user, 'maintenance', array(
                    'asset_id' => $assetId,
                    'asset_name' => (string) ($row['asset_name'] ?? ''),
                    'asset_nature' => 'physical',
                    'employee_user_id' => (int) ($row['employee_user_id'] ?? 0),
                    'employee_name' => (string) ($row['employee_name'] ?? ''),
                    'reason' => $note !== '' ? $note : (string) ($row['reason'] ?? 'Repair required after damage incident.'),
                    'details' => array(
                        'repair_only' => true,
                        'ticket_kind' => 'repair',
                        'linked_incident_id' => (int) $row['id'],
                        'linked_incident_no' => (string) ($row['ticket_no'] ?? ''),
                        'problem_type' => 'incident_damage',
                    ),
                ));
                $details['linked_repair_id'] = (int) ($repair['id'] ?? 0);
                $details['linked_repair_no'] = (string) ($repair['ticket_no'] ?? '');
                $details['incident_outcome'] = 'repair_created';
                $next = 'resolved';
                $label = 'Repair Created';
            } elseif ($action === 'recover_asset') {
                $registration = (new AssetRegistryModel())->findRegistration($brandId, $assetId);
                $restore = (string) ($registration['employee_assignment_status'] ?? '') === 'assigned' ? 'assigned' : 'available';
                if ($assetId !== '') {
                    $life->updateAssetLifecycle($user, $assetId, $restore, array('current_status' => 'Recovered'));
                }
                $details['incident_outcome'] = 'recovered';
                $next = 'completed';
                $label = 'Asset Recovered';
            } elseif ($action === 'resolve_no_action') {
                $details['incident_outcome'] = 'resolved_no_further_action';
                $next = 'resolved';
                $label = 'Resolved';
            } elseif ($action === 'close_incident') {
                $next = 'completed';
                $label = 'Closed';
            } elseif ($action === 'reject') {
                $next = 'rejected';
                $label = 'Rejected';
            }
        } elseif ($type === 'disposal') {
            if ($action === 'start_review') {
                $next = 'under_review';
                $label = 'Under Review';
            } elseif ($action === 'approve_disposal') {
                $method = strtolower(trim((string) ($data['disposal_method'] ?? $details['disposal_method'] ?? '')));
                if (!in_array($method, array('scrap', 'sell', 'donate', 'recycle', 'secure_destruction'), true)) {
                    throw new \InvalidArgumentException('Select a valid disposal method.');
                }
                $details['disposal_method'] = $method;
                $details['approval_reason'] = $note;
                $next = 'approved';
                $label = 'Approved for Disposal';
            } elseif ($action === 'start_disposal') {
                $next = 'in_progress';
                $label = 'Disposal In Progress';
            } elseif ($action === 'complete_disposal') {
                $method = strtolower(trim((string) ($data['disposal_method'] ?? $details['disposal_method'] ?? '')));
                $date = trim((string) ($data['disposal_date'] ?? ''));
                if ($method === '' || $date === '') {
                    throw new \InvalidArgumentException('Disposal method and completion date are required.');
                }
                if (empty($data['data_sanitized'])) {
                    throw new \InvalidArgumentException('Confirm data sanitization before completing disposal.');
                }
                $bookValue = (float) ($data['book_value'] ?? $details['residual_value'] ?? 0);
                if ($bookValue < 0) {
                    throw new \InvalidArgumentException('Book value cannot be negative.');
                }
                $details = array_merge($details, array(
                    'disposal_method' => $method,
                    'disposal_date' => $date,
                    'data_sanitized' => 1,
                    'certificate_reference' => (string) ($data['certificate_reference'] ?? ''),
                    'service_provider' => (string) ($data['service_provider'] ?? ''),
                    'proceeds' => (float) ($data['proceeds'] ?? 0),
                    'fees' => (float) ($data['fees'] ?? 0),
                    'final_condition' => (string) ($data['final_condition'] ?? ''),
                    'book_value' => $bookValue,
                ));
                if (empty($details['finance_request_id'])) {
                    $finance = $life->createFinanceChildRequest($user, $row, array(
                        'kind' => 'asset_disposal_writeoff',
                        'title' => 'Asset disposal accounting — ' . (string) ($row['asset_name'] ?? $assetId),
                        'problem' => 'Asset disposal by ' . str_replace('_', ' ', $method),
                        'justification' => $note !== '' ? $note : 'Clear the disposed asset from the financial register.',
                        'estimated_amount' => $bookValue,
                        'currency' => (string) ($data['currency'] ?? 'INR'),
                    ));
                    $details['finance_request_id'] = (int) ($finance['id'] ?? 0);
                    $details['finance_request_no'] = (string) ($finance['request_no'] ?? '');
                    $details['finance_status'] = 'sent';
                    $details['finance_sent_at'] = date('Y-m-d H:i:s');
                }
                try {
                    (new AssetRegistryModel())->returnCustody($user, $assetId, array('condition' => 'Released for disposal'));
                } catch (\Throwable $e) {
                    // Unassigned assets are valid disposal candidates.
                }
                if ($assetId !== '') {
                    $life->updateAssetLifecycle($user, $assetId, 'disposed', array(
                        'current_status' => 'Disposed',
                        'history_entry' => array(
                            'source_ref' => (string) ($row['ticket_no'] ?? ''),
                            'event' => 'disposed',
                            'method' => $method,
                            'date' => $date,
                        ),
                    ));
                }
                $next = 'completed';
                $label = 'Disposed';
            } elseif ($action === 'reject') {
                $next = 'rejected';
                $label = 'Rejected';
            } elseif ($action === 'cancel') {
                $next = 'cancelled';
                $label = 'Cancelled';
            }
        } else {
            if ($action === 'start_clearance') {
                $next = 'in_progress';
                $label = 'Clearance In Progress';
            } elseif ($action === 'place_on_hold') {
                $next = 'on_hold';
                $label = 'On Hold';
            } elseif ($action === 'update_clearance' || $action === 'complete_clearance') {
                $checklist = is_array($data['checklist'] ?? null) ? $data['checklist'] : array();
                $details['clearance_checklist'] = array_merge(
                    is_array($details['clearance_checklist'] ?? null) ? $details['clearance_checklist'] : array(),
                    $checklist
                );
                if ($action === 'complete_clearance') {
                    foreach (array('physical_assets_returned', 'digital_access_revoked', 'finance_cleared') as $required) {
                        if (empty($details['clearance_checklist'][$required])) {
                            throw new \RuntimeException('Complete every clearance checkpoint before closing the case.');
                        }
                    }
                    $remaining = (new AssetRegistryModel())->listAssignedToUser(
                        $brandId,
                        (int) ($row['employee_user_id'] ?? 0),
                        200
                    );
                    if ($remaining) {
                        throw new \RuntimeException('Exit clearance cannot close while assets remain assigned to the employee.');
                    }
                    $next = 'completed';
                    $label = 'Exit Cleared';
                } else {
                    $next = 'in_progress';
                    $label = 'Clearance Updated';
                }
            } elseif ($action === 'reject') {
                $next = 'rejected';
                $label = 'Rejected';
            }
        }

        $now = date('Y-m-d H:i:s');
        $details['lifecycle_label'] = $label;
        $details['timeline'] = is_array($details['timeline'] ?? null) ? $details['timeline'] : array();
        $details['timeline'][] = array(
            'at' => $now,
            'event' => $action,
            'status' => $next,
            'by' => $this->actorName($user),
            'by_user_id' => $this->actorId($user),
            'note' => $note,
        );
        $details['last_action'] = $action;
        $details['last_action_at'] = $now;

        $this->db->table($this->table)
            ->where('id', (int) $id)
            ->where('brand_id', $brandId)
            ->update(array(
                'status' => $next,
                'resolution' => $note !== '' ? $note : (string) ($row['resolution'] ?? ''),
                'details_json' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'updated_by_user_id' => $this->actorId($user),
                'updated_at' => $now,
            ));
        $this->event(
            $brandId,
            $assetId,
            'ops_ticket',
            (int) $id,
            'ops.' . $type . '.' . $action,
            $next,
            $user,
            array('ticket_no' => (string) ($row['ticket_no'] ?? ''), 'note' => $note)
        );
        $updated = $this->decorateOperationalRow($user, $this->findTicket($brandId, (int) $id));
        if ($type === 'exit_clearance') {
            // The integration service records a retryable state and detailed server log
            // when the common request cannot be updated; local progress is preserved.
            (new ExitClearanceModel())->syncTicketStatusToErp($user, $updated);
            $updated = $this->decorateOperationalRow($user, $this->findTicket($brandId, (int) $id));
        }
        return $updated;
    }

    /** Brand-scoped ticket lookup (not CI BaseModel::find). */
    public function findTicket($brandId, $id)
    {
        $this->ensureSchema();
        try {
            if (!$this->db->tableExists($this->table)) {
                return null;
            }
        } catch (\Throwable $e) {
            return null;
        }

        $row = $this->db->table($this->table)
            ->where('brand_id', (int) $brandId)
            ->where('id', (int) $id)
            ->where('deleted', 0)
            ->get(1)
            ->getRowArray();

        return $row ? $this->hydrateRow($row) : null;
    }

    public function summary($brandId, $type)
    {
        $this->ensureSchema();
        $type = $this->normalizeType($type);
        if ($type === '') {
            return $this->emptySummary();
        }

        try {
            if (!$this->db->tableExists($this->table)) {
                return $this->emptySummary();
            }
        } catch (\Throwable $e) {
            return $this->emptySummary();
        }

        $rows = $this->db->table($this->table)
            ->select('status')
            ->where('brand_id', (int) $brandId)
            ->where('ticket_type', $type)
            ->where('deleted', 0)
            ->get()
            ->getResultArray();

        return $this->summarizeRows($rows);
    }

    public function dashboardStats($brandId, $user)
    {
        $this->ensureSchema();
        $brandId = (int) $brandId;
        $stats = array(
            'open_tickets' => 0,
            'my_open' => 0,
            'by_type' => array(),
            'submitted' => 0,
            'in_progress' => 0,
            'completed' => 0,
            'high_priority' => 0,
        );

        foreach (self::$validTypes as $type) {
            $stats['by_type'][$type] = array('total' => 0, 'open' => 0);
        }

        try {
            if (!$this->db->tableExists($this->table)) {
                return $stats;
            }
        } catch (\Throwable $e) {
            return $stats;
        }

        $builder = $this->db->table($this->table)
            ->select('ticket_type, status, priority, employee_user_id')
            ->where('brand_id', $brandId)
            ->where('deleted', 0);

        if ($this->isStaffUser($user)) {
            $builder->where('employee_user_id', $this->actorId($user));
        }

        $rows = $builder->get()->getResultArray();
        $actorId = $this->actorId($user);

        foreach ($rows as $row) {
            $type = (string) ($row['ticket_type'] ?? '');
            $status = strtolower((string) ($row['status'] ?? ''));
            $priority = strtolower((string) ($row['priority'] ?? ''));
            $isOpen = in_array($status, self::$openStatuses, true);

            if (isset($stats['by_type'][$type])) {
                $stats['by_type'][$type]['total']++;
                if ($isOpen) {
                    $stats['by_type'][$type]['open']++;
                }
            }

            if ($isOpen) {
                $stats['open_tickets']++;
                if ((int) ($row['employee_user_id'] ?? 0) === $actorId) {
                    $stats['my_open']++;
                }
            }
            if ($status === 'submitted') {
                $stats['submitted']++;
            }
            if ($status === 'in_progress') {
                $stats['in_progress']++;
            }
            if (in_array($status, array('completed', 'closed'), true)) {
                $stats['completed']++;
            }
            if (in_array($priority, array('high', 'urgent'), true) && $isOpen) {
                $stats['high_priority']++;
            }
        }

        return $stats;
    }

    /**
     * KPI counts for Physical Repairs workspace — uses shared Active/History classification.
     * Finance Pending is NOT an operational status; it counts paid work awaiting Finance handoff.
     */
    protected function repairQueueKpis($brandId, array $user, array $filters = array())
    {
        $brandId = (int) $brandId;
        $isStaff = $this->isStaffUser($user);
        $actorId = $this->actorId($user);

        // Match listTickets visibility: staff/lead see own repairs only.
        // Team pending_lead repairs live in Team Requests, so they must not inflate these KPIs.
        $activeStatuses = RrWorkflowStatus::repairActiveStatuses();
        if (!$isStaff) {
            $activeStatuses = array_values(array_diff($activeStatuses, array('pending_lead', 'more_info_required')));
        }

        $activeCount = 0;
        $financePending = 0;
        $completed = 0;
        $rejected = 0;
        try {
            $scoped = function () use ($brandId, $isStaff, $actorId) {
                $builder = $this->db->table($this->table)
                    ->where('brand_id', $brandId)
                    ->where('ticket_type', 'maintenance')
                    ->where('deleted', 0);
                if ($isStaff) {
                    $builder->where('employee_user_id', $actorId);
                }
                return $builder;
            };

            // Count physical repairs only (same as repair_only list filter).
            $countPhysical = function ($builder, array $statuses) {
                $rows = $builder->select('id, status, asset_nature, details_json')
                    ->whereIn('status', $statuses)
                    ->get()->getResultArray();
                $hydrated = array();
                foreach ($rows as $row) {
                    $hydrated[] = $this->hydrateRow($row);
                }
                return count($this->filterTicketRows($hydrated, 'maintenance', array('repair_only' => 1)));
            };

            $activeCount = $countPhysical($scoped(), $activeStatuses);
            $completed = $countPhysical($scoped(), array('completed', 'closed', 'resolved', 'acknowledged'));
            $rejected = $countPhysical($scoped(), array('rejected', 'cancelled', 'beyond_repair'));

            // Finance Pending: operational handoff stage, finance not yet sent.
            $handoffRows = $scoped()
                ->select('id, details_json, status, asset_nature')
                ->whereIn('status', array('repair_work_completed', 'returned_to_service', 'finance_rejected'))
                ->get()->getResultArray();
            $handoffRows = $this->filterTicketRows(
                array_map(function ($row) {
                    return $this->hydrateRow($row);
                }, $handoffRows),
                'maintenance',
                array('repair_only' => 1)
            );
            foreach ($handoffRows as $hr) {
                $d = is_array($hr['details'] ?? null) ? $hr['details'] : array();
                $route = strtolower((string) ($d['service_type'] ?? $d['service_route'] ?? ''));
                $paid = $this->normalizeRepairServiceType($route) === 'paid' || !empty($d['finance_required']);
                $fin = strtolower((string) ($d['finance_status'] ?? ''));
                if ($paid && !in_array($fin, array('sent', 'acknowledged', 'payment_completed'), true)) {
                    $financePending++;
                }
            }
        } catch (\Throwable $e) {
        }

        return array(
            'active' => $activeCount,
            'finance_pending' => $financePending,
            'completed' => $completed,
            'rejected' => $rejected,
            'total' => $activeCount,
            'submitted' => $activeCount,
            'in_progress' => $activeCount,
            // Keep legacy keys for existing KPI cards until UI is updated.
        );
    }

    protected function isStaffUser($user)
    {
        $role = strtolower((string) (is_array($user) ? ($user['role'] ?? 'viewer') : 'viewer'));
        return in_array($role, array('viewer', 'staff', 'employee', 'operator', 'restricted'), true);
    }

    protected function isTeamLeadUser($user)
    {
        $role = strtolower((string) (is_array($user) ? ($user['role'] ?? 'viewer') : 'viewer'));
        return $role === 'operator';
    }

    /**
     * JSON integer fragments that avoid prefix matches (id 6 vs 61).
     *
     * @return string[]
     */
    protected function jsonIntMatchFragments($key, $id)
    {
        $id = (int) $id;
        $prefix = '"' . $key . '":' . $id;
        return array($prefix . ',', $prefix . '}');
    }

    /** True when the actor requested the transfer or is the current/destination holder. */
    public function transferTicketInvolvesUser(array $row, $actorId)
    {
        $actorId = (int) $actorId;
        if ($actorId <= 0) {
            return false;
        }
        $details = isset($row['details']) && is_array($row['details']) ? $row['details'] : array();
        return (int) ($row['employee_user_id'] ?? 0) === $actorId
            || (int) ($row['created_by_user_id'] ?? 0) === $actorId
            || (int) ($details['from_employee_user_id'] ?? 0) === $actorId
            || (int) ($details['to_employee_user_id'] ?? 0) === $actorId
            || (int) ($details['lead_requested_by_user_id'] ?? 0) === $actorId;
    }

    /** How this transfer relates to the signed-in staff user. */
    public function transferInvolvement(array $row, $actorId)
    {
        $actorId = (int) $actorId;
        $details = isset($row['details']) && is_array($row['details']) ? $row['details'] : array();
        $fromId = (int) ($details['from_employee_user_id'] ?? 0);
        $toId = (int) ($details['to_employee_user_id'] ?? 0);
        $requestedBy = (int) ($row['employee_user_id'] ?? $row['created_by_user_id'] ?? 0);
        if ($toId === $actorId) {
            return 'incoming';
        }
        if ($fromId === $actorId) {
            return 'your_asset';
        }
        if ($requestedBy === $actorId) {
            return 'requested';
        }
        return 'related';
    }

    protected function filterTicketRows(array $rows, $type, array $filters)
    {
        $natureFilter = strtolower(trim((string) ($filters['asset_nature'] ?? '')));
        $repairOnly = !empty($filters['repair_only']);

        if ($natureFilter !== 'physical' && $natureFilter !== 'digital' && !$repairOnly) {
            return $rows;
        }

        return array_values(array_filter($rows, static function ($row) use ($type, $natureFilter, $repairOnly) {
            $nature = strtolower((string) ($row['asset_nature'] ?? ($row['details']['asset_nature'] ?? 'physical')));
            if ($repairOnly && $type === 'maintenance') {
                if ($nature === 'digital') {
                    return false;
                }
                $issue = strtolower((string) (($row['details']['issue_type'] ?? 'repair')));
                if ($issue === 'preventive') {
                    return false;
                }
            }
            if ($natureFilter === 'physical' || $natureFilter === 'digital') {
                return $nature === $natureFilter;
            }
            return true;
        }));
    }

    protected function hydrateRow(array $row)
    {
        $details = array();
        if (!empty($row['details_json'])) {
            $decoded = json_decode((string) $row['details_json'], true);
            if (is_array($decoded)) {
                $details = $decoded;
            }
        }
        $row['details'] = $details;
        $row['id'] = (int) ($row['id'] ?? 0);
        $row['brand_id'] = (int) ($row['brand_id'] ?? 0);
        $row['employee_user_id'] = (int) ($row['employee_user_id'] ?? 0);
        if (in_array((string) ($row['ticket_type'] ?? ''), array('maintenance', 'warranty'), true)) {
            $st = strtolower((string) ($row['status'] ?? ''));
            $row['staff_status'] = AssetLifecycleService::staffStatusLabel($st);
            $row['lifecycle_label'] = (string) ($details['lifecycle_label'] ?? $row['staff_status']);
            $row['operational_label'] = RrWorkflowStatus::repairOperationalLabel($st);
            $row['is_terminal'] = RrWorkflowStatus::isRepairTerminal($st) ? 1 : 0;
            $row['read_only'] = $row['is_terminal'] ? 1 : 0;
            $fin = (string) ($details['finance_status'] ?? '');
            $route = strtolower((string) ($details['service_type'] ?? $details['service_route'] ?? ''));
            $paid = $this->normalizeRepairServiceType($route) === 'paid'
                || !empty($details['finance_required']);
            if ($fin === '' || $fin === 'none') {
                if ($paid) {
                    $fin = in_array($st, array('repair_work_completed', 'returned_to_service'), true)
                        ? 'documents_pending'
                        : 'not_started';
                } else {
                    $fin = 'not_required';
                }
            } elseif ($fin === 'pending' || $fin === 'sent') {
                // keep as-is for label mapping
            }
            $row['finance_link_status'] = $fin;
            $financeCap = $this->financeCapability((int) ($row['brand_id'] ?? 0));
            $hasFinance = !empty($financeCap['available']);
            $row['has_finance'] = $hasFinance;
            $row['finance_unknown'] = !empty($financeCap['unknown']);
            $row['staff_status'] = AssetLifecycleService::staffStatusLabel($st, $hasFinance);
            if (trim((string) ($details['lifecycle_label'] ?? '')) === '') {
                $row['lifecycle_label'] = $row['staff_status'];
            }
            $row['finance_link_label'] = AssetLifecycleService::financeLinkLabel($fin, $hasFinance);
            if (!$hasFinance && empty($financeCap['unknown'])) {
                $life = (string) ($row['lifecycle_label'] ?? '');
                if ($life !== '') {
                    $row['lifecycle_label'] = str_replace(
                        array('Finance Handoff Pending', 'Send to Finance', 'Send Receipt to Finance'),
                        array('Payment Evidence Pending', 'Record payment evidence', 'Record payment evidence'),
                        $life
                    );
                }
                if (!empty($row['details']['lifecycle_label'])) {
                    $row['details']['lifecycle_label'] = str_replace(
                        array('Finance Handoff Pending', 'Send to Finance', 'Send Receipt to Finance'),
                        array('Payment Evidence Pending', 'Record payment evidence', 'Record payment evidence'),
                        (string) $row['details']['lifecycle_label']
                    );
                }
            }
            $row['finance_required'] = $paid ? 1 : 0;
            $row['service_type'] = $this->normalizeRepairServiceType($route);
            $row['has_payment_receipt'] = trim((string) ($details['payment_receipt_path'] ?? '')) !== '';
            $row['payment_receipt_name'] = (string) ($details['payment_receipt_name'] ?? '');
            $row['can_attach_repair_receipt'] = $paid && !$row['is_terminal']
                && in_array($st, array('repair_work_completed', 'returned_to_service'), true);
            $row['can_send_repair_receipt'] = $row['can_attach_repair_receipt'] && $row['has_payment_receipt']
                && !in_array($fin, array('sent', 'acknowledged'), true)
                && empty($financeCap['unknown']);
        }
        return $row;
    }

    /** Attach role-aware repair actions for list/detail responses. */
    public function decorateRepairRow(array $user, array $row)
    {
        if ((string) ($row['ticket_type'] ?? '') !== 'maintenance') {
            return $row;
        }
        if (!empty($row['is_terminal']) || RrWorkflowStatus::isRepairTerminal($row['status'] ?? '')) {
            $row['available_actions'] = array();
            $row['is_terminal'] = 1;
            $row['read_only'] = 1;
            return $row;
        }
        $row['available_actions'] = $this->availableRepairActions($user, $row);
        $row['read_only'] = 0;
        return $row;
    }

    protected function emptySummary()
    {
        return array(
            'total' => 0,
            'submitted' => 0,
            'pending_lead' => 0,
            'in_progress' => 0,
            'approved' => 0,
            'acknowledged' => 0,
            'completed' => 0,
            'rejected' => 0,
            'cancelled' => 0,
            'open' => 0,
        );
    }

    protected function summarizeRows(array $rows)
    {
        $summary = $this->emptySummary();
        $summary['total'] = count($rows);
        foreach ($rows as $row) {
            $status = strtolower((string) ($row['status'] ?? ''));
            if (isset($summary[$status])) {
                $summary[$status]++;
            }
            if (in_array($status, self::$openStatuses, true)) {
                $summary['open']++;
            }
        }
        return $summary;
    }
}
