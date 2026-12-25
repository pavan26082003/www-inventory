<?php

namespace App\Models\AssetManagement;

/**
 * Asset Management-owned staff/admin request workflow.
 *
 * Canonical local tables in amserp_db:
 * - amserp_asset_requests
 * - amserp_asset_request_items
 * - amserp_asset_request_events
 * - amserp_asset_request_links
 * - amserp_asset_request_approvals
 *
 * Only explicit Asset Management -> Finance handoffs are written to erp_db via
 * AssetFinanceRequestModel.
 */
class AssetRequestModel extends AssetManagementBaseModel
{
    protected $requestTable = 'amserp_asset_requests';
    protected $itemTable = 'amserp_asset_request_items';
    protected $eventTable = 'amserp_asset_request_events';
    protected $linkTable = 'amserp_asset_request_links';
    protected $approvalTable = 'amserp_asset_request_approvals';
    protected $erpColumnsCache = array();
    protected $erpColumnMetaCache = array();

    /**
     * Load any ERP request row for a brand (not limited to staff asset_request type).
     */
    public function findErpRequestRow($id, $brandId)
    {
        return (new AssetFinanceRequestModel())->findErpRequestRow($id, $brandId);
    }

    protected function erpTableColumns($table)
    {
        $table = (string) $table;
        if (isset($this->erpColumnsCache[$table])) {
            return $this->erpColumnsCache[$table];
        }
        $metadata = $this->erpTableColumnMetadata($table);
        $cols = array_keys($metadata);
        $this->erpColumnsCache[$table] = $cols;
        return $cols;
    }

    protected function erpTableColumnMetadata($table)
    {
        $table = (string) $table;
        if (isset($this->erpColumnMetaCache[$table])) {
            return $this->erpColumnMetaCache[$table];
        }
        $metadata = array();
        try {
            $rows = $this->db->query('SHOW COLUMNS FROM `' . str_replace('`', '', $table) . '`')->getResultArray();
            foreach ($rows as $row) {
                if (!empty($row['Field'])) {
                    $metadata[(string) $row['Field']] = $row;
                }
            }
        } catch (\Throwable $e) {
            $metadata = array();
        }
        $this->erpColumnMetaCache[$table] = $metadata;
        return $metadata;
    }

    protected function compatibleColumnValue(array $column, $value)
    {
        $type = strtolower((string) ($column['Type'] ?? ''));
        $nullable = strtoupper((string) ($column['Null'] ?? 'NO')) === 'YES';
        $hasDefault = array_key_exists('Default', $column) && $column['Default'] !== null;

        if (strpos($type, 'enum(') === 0 && $value !== null) {
            $inside = substr($type, 5, -1);
            $allowed = str_getcsv($inside, ',', "'", '\\');
            if (in_array((string) $value, $allowed, true)) {
                return array('include' => true, 'value' => $value);
            }

            // A legacy enum must never redirect an AMS-owned request to an
            // unrelated module. Prefer NULL/default; otherwise omit the field and
            // let the installed table apply its own compatible default.
            if ($nullable) {
                return array('include' => true, 'value' => null);
            }
            if ($hasDefault) {
                return array('include' => true, 'value' => $column['Default']);
            }
            return array('include' => false, 'value' => null);
        }

        // Legacy AMS request tables often mark branch_id/department_id as
        // NOT NULL. Never send SQL NULL into those columns under STRICT mode.
        if ($value === null && !$nullable) {
            if ($hasDefault) {
                return array('include' => true, 'value' => $column['Default']);
            }
            if (preg_match('/^(tiny|small|medium|big)?int|decimal|float|double|bit/', $type)) {
                return array('include' => true, 'value' => 0);
            }
            if (strpos($type, 'datetime') === 0 || strpos($type, 'timestamp') === 0) {
                return array('include' => true, 'value' => date('Y-m-d H:i:s'));
            }
            if (strpos($type, 'date') === 0) {
                return array('include' => false, 'value' => null);
            }
            return array('include' => true, 'value' => '');
        }

        return array('include' => true, 'value' => $value);
    }

    protected function onlyErpColumns($table, array $data)
    {
        $metadata = $this->erpTableColumnMetadata($table);
        // If metadata lookup itself is unavailable, preserve the original
        // database error instead of turning the write into an empty insert.
        if (!$metadata) {
            return $data;
        }
        $clean = array();
        foreach ($data as $key => $value) {
            if (!isset($metadata[$key])) {
                continue;
            }
            $compatible = $this->compatibleColumnValue($metadata[$key], $value);
            if (!empty($compatible['include'])) {
                $clean[$key] = $compatible['value'];
            }
        }
        return $clean;
    }

    public function meta(array $user = array())
    {
        $department = strtolower(trim((string) ($user['department_name'] ?? '')));
        $role = strtolower((string) ($user['role'] ?? 'viewer'));

        $catalog = $this->departmentCategoryCatalog();
        $pack = isset($catalog[$department]) ? $catalog[$department] : $catalog['default'];

        // Always allow Other + free-typed asset name on the form.
        $physical = $pack['physical'];
        $digital = $pack['digital'];
        if (!in_array('Other', $physical, true)) {
            $physical[] = 'Other';
        }
        if (!in_array('Other', $digital, true)) {
            $digital[] = 'Other';
        }

        $requestFor = array('myself');
        if (in_array($role, array('operator', 'manager', 'admin', 'owner'), true)) {
            $requestFor = array_merge($requestFor, array('another_employee', 'team'));
        }
        if (in_array($role, array('manager', 'admin', 'owner'), true)) {
            $requestFor = array_merge($requestFor, array('department', 'location'));
        }

        return array(
            'department_id' => (int) ($user['department_id'] ?? 0),
            'department_name' => (string) ($user['department_name'] ?? ''),
            'branch_name' => (string) ($user['branch_name'] ?? ''),
            'role' => $role,
            'role_label' => (string) ($user['role_label'] ?? $role),
            'request_for_options' => $requestFor,
            'physical_categories' => $physical,
            'digital_categories' => $digital,
            'digital_durations' => array(
                'Permanent', '30 Days', '90 Days', '6 Months', '1 Year', 'Project Duration', 'Custom'
            )
        );
    }

    /** Department-specific AMS request categories. */
    protected function departmentCategoryCatalog()
    {
        return array(
            'it' => array(
                'physical' => array(
                    'Laptop / Notebook',
                    'Desktop / Workstation',
                    'Monitor / Display',
                    'Mobile / Tablet',
                    'Server / Rack Equipment',
                    'Network Device',
                    'Storage Device',
                    'Printer / Scanner',
                    'Accessory / Peripheral',
                    'UPS / Power',
                    'Other'
                ),
                'digital' => array(
                    'Software License',
                    'SaaS Subscription',
                    'Cloud Resource',
                    'Developer Tool / IDE',
                    'API / Developer Access',
                    'Security / VPN Access',
                    'User Account / Application Access',
                    'Domain / Hosting',
                    'Digital Certificate',
                    'Other'
                ),
            ),
            'finance' => array(
                'physical' => array('Desktop / Workstation', 'Laptop / Notebook', 'Printer / Scanner', 'Office Equipment', 'Other'),
                'digital' => array('Accounting Software', 'SaaS Subscription', 'Banking / Payment Access', 'Reporting Tool', 'Other'),
            ),
            'human resources' => array(
                'physical' => array('Laptop / Notebook', 'Desktop / Workstation', 'Furniture', 'Office Equipment', 'Other'),
                'digital' => array('HRMS Access', 'SaaS Subscription', 'Learning Platform', 'User Account / Application Access', 'Other'),
            ),
            'default' => array(
                'physical' => array(
                    'Laptop / Notebook', 'Desktop / Workstation', 'Monitor / Display', 'Mobile / Tablet',
                    'Printer / Scanner', 'Network Device', 'Office Equipment', 'Furniture', 'Other'
                ),
                'digital' => array(
                    'Software License', 'SaaS Subscription', 'Cloud Resource', 'User Account / Application Access', 'Other'
                ),
            ),
        );
    }

    public function saveDraft(array $user, array $payload)
    {
        $data = $this->normalizedData($user, $payload, false);
        $requestId = (int) ($payload['request_id'] ?? 0);

        if ($requestId > 0) {
            return $this->updateDraft($requestId, $user, $data);
        }

        return $this->insertRequest($user, $data, false);
    }

    public function submit(array $user, array $payload)
    {
        $this->validateSubmission($payload);
        $data = $this->normalizedData($user, $payload, true);
        $this->assertMemberLeadRouting($user);
        $requestId = (int) ($payload['request_id'] ?? 0);

        if ($requestId > 0) {
            return $this->submitExistingDraft($requestId, $user, $data);
        }

        return $this->insertRequest($user, $data, true);
    }

    public function listForUser(array $user, $limit = 25)
    {
        $limit = max(1, min(100, (int) $limit));
        $builder = $this->baseRequestBuilder()
            ->where('r.brand_id', $this->brandId($user))
            ->where('r.requested_by_user_id', $this->actorId($user));
        $this->excludeAdminAdvanceFinanceFromBuilder($builder);
        $rows = $builder
            ->orderBy('r.id', 'DESC')
            ->limit($limit)
            ->get()->getResultArray();

        return $this->enrichRows($rows, false);
    }

    public function summaryForUser(array $user)
    {
        $builder = $this->db->table($this->requestTable)
            ->where('brand_id', $this->brandId($user))
            ->where('requested_by_user_id', $this->actorId($user))
            ->where('source_module', 'asset_management')
            ->where('request_type', 'asset_request')
            ->where('status', 'active');
        $this->excludeAdminAdvanceFinanceFromTable($builder, '');

        return $this->summaryBuilder($builder, true);
    }

    public function findOwned($id, array $user)
    {
        $row = $this->baseRequestBuilder()
            ->where('r.id', (int) $id)
            ->where('r.brand_id', $this->brandId($user))
            ->where('r.requested_by_user_id', $this->actorId($user))
            ->get(1)->getRowArray();

        return $row ? $this->enrichRow($row, true) : null;
    }

    /** Requester can cancel only before Asset Management admin/manager approval. */
    public function cancel($id, array $user)
    {
        $row = $this->findOwned((int) $id, $user);
        if (!$row) {
            throw new \RuntimeException('Asset request not found.');
        }

        if ($this->hasAssetManagementApproval((int) $row['id'])) {
            throw new \RuntimeException('This request has already been approved by Asset Management and can no longer be cancelled.');
        }

        if (in_array(strtolower((string) $row['request_status']), array('cancelled', 'rejected', 'completed', 'closed'), true)) {
            throw new \RuntimeException('This request can no longer be cancelled.');
        }

        return $this->transactionResult(function () use ($row, $user) {
            $now = date('Y-m-d H:i:s');
            $this->db->table($this->requestTable)->where('id', (int) $row['id'])->update(array(
                'request_status' => 'cancelled',
                'approval_status' => 'cancelled',
                'fulfillment_status' => 'cancelled',
                'cancelled_at' => $now,
                'updated_by_user_id' => $this->actorId($user),
                'updated_at' => $now
            ));

            $this->db->table($this->itemTable)->where('request_id', (int) $row['id'])->update(array(
                'item_status' => 'cancelled',
                'line_status' => 'cancelled',
                'updated_at' => $now
            ));

            $this->archiveTargetLinks((int) $row['id'], $now);

            $this->appendEvent(
                (int) $row['id'],
                (int) $row['brand_id'],
                'asset_request.cancelled',
                'Asset request cancelled',
                'The requester cancelled the request before Asset Management approval.',
                (string) $row['request_status'],
                'cancelled',
                (string) $row['approval_status'],
                'cancelled',
                'asset_management',
                $this->actorId($user),
                array('cancelled_by_requester' => true)
            );

            return $this->findOwned((int) $row['id'], $user);
        });
    }

    /** Admin overview: all submitted/non-draft Asset Management requests for the brand. */
    public function adminList(array $user, array $filters = array())
    {
        return $this->listForScope($user, null, $filters);
    }

    /**
     * Team Lead inbox: asset requests from department team members awaiting lead approval.
     * Lead-originated requests skip this queue and go straight to Admin.
     */
    public function listPendingLeadReview(array $user, $limit = 50)
    {
        $result = $this->listTeamRequests($user, array(
            'approval_status' => 'pending_lead',
            'limit' => $limit,
        ));
        $pending = (int) ($result['summary']['pending_lead'] ?? count($result['rows'] ?? array()));
        return array(
            'rows' => $result['rows'] ?? array(),
            'summary' => array('pending_lead' => $pending, 'total' => $pending),
        );
    }

    /**
     * Team Lead workspace: list team members' asset requests (pending + history).
     *
     * @param array $filters Optional keys: search, approval_status, asset_type, limit, page
     */
    public function listTeamRequests(array $user, array $filters = array())
    {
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

        $base = $this->baseRequestBuilder()
            ->where('r.brand_id', $brandId)
            ->whereIn('r.requested_by_user_id', $teamIds)
            ->where('r.request_status !=', 'draft');
        $this->excludeAdminAdvanceFinanceFromBuilder($base);

        $summaryRows = (clone $base)
            ->select('r.approval_status, r.request_status, r.fulfillment_status')
            ->get()->getResultArray();
        $summary = array(
            'total' => 0,
            'pending_lead' => 0,
            'forwarded' => 0,
            'rejected' => 0,
            'in_progress' => 0,
            'completed' => 0,
        );
        foreach ($summaryRows as $sr) {
            $summary['total']++;
            $approval = strtolower((string) ($sr['approval_status'] ?? ''));
            $reqStatus = strtolower((string) ($sr['request_status'] ?? ''));
            $fulfill = strtolower((string) ($sr['fulfillment_status'] ?? ''));
            if ($approval === 'pending_lead') {
                $summary['pending_lead']++;
            } elseif ($approval === 'pending') {
                $summary['forwarded']++;
            } elseif (in_array($approval, array('rejected', 'cancelled'), true) || in_array($reqStatus, array('rejected', 'cancelled'), true)) {
                $summary['rejected']++;
            } elseif (in_array($reqStatus, array('completed', 'closed'), true) || in_array($fulfill, array('fulfilled', 'completed', 'assigned'), true)) {
                $summary['completed']++;
            } elseif ($approval === 'approved' || in_array($reqStatus, array('processing', 'under_review'), true)) {
                $summary['in_progress']++;
            }
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $base->groupStart()
                ->like('r.request_no', $search)
                ->orLike('r.request_title', $search)
                ->orLike('i.item_name', $search)
                ->orLike('r.request_payload_json', $search)
                ->groupEnd();
        }

        $approvalFilter = strtolower(trim((string) ($filters['approval_status'] ?? '')));
        if ($approvalFilter === 'pending_lead') {
            $base->where('r.approval_status', 'pending_lead')
                ->whereIn('r.request_status', array('submitted', 'under_review'));
        } elseif ($approvalFilter === 'forwarded' || $approvalFilter === 'pending') {
            $base->where('r.approval_status', 'pending');
        } elseif ($approvalFilter === 'rejected') {
            $base->groupStart()
                ->whereIn('r.approval_status', array('rejected', 'cancelled'))
                ->orWhereIn('r.request_status', array('rejected', 'cancelled'))
                ->groupEnd();
        } elseif ($approvalFilter === 'approved' || $approvalFilter === 'in_progress') {
            $base->where('r.approval_status', 'approved')
                ->whereNotIn('r.request_status', array('completed', 'closed', 'rejected', 'cancelled'));
        } elseif ($approvalFilter === 'completed') {
            $base->groupStart()
                ->whereIn('r.request_status', array('completed', 'closed'))
                ->orWhereIn('r.fulfillment_status', array('fulfilled', 'completed', 'assigned'))
                ->groupEnd();
        }

        $assetType = strtolower(trim((string) ($filters['asset_type'] ?? '')));
        if (in_array($assetType, array('physical', 'digital'), true)) {
            $base->where('r.request_category', $assetType . '_asset');
        }

        $total = (int) $base->countAllResults(false);
        $rows = $base->orderBy('r.id', 'DESC')
            ->limit($limit, ($page - 1) * $limit)
            ->get()
            ->getResultArray();
        $enriched = $this->enrichRows($rows, false);
        foreach ($enriched as &$row) {
            $row['can_lead_review'] = strtolower((string) ($row['approval_status'] ?? '')) === 'pending_lead';
        }
        unset($row);

        return array(
            'rows' => $enriched,
            'summary' => $summary,
            'pagination' => array(
                'page' => $page,
                'pages' => max(1, (int) ceil($total / max(1, $limit))),
                'total' => $total,
                'limit' => $limit,
            ),
        );
    }

    /** Team Lead detail view for a team member's asset request. */
    public function findForTeamLead($id, array $lead)
    {
        if (!$this->isTeamLeadUser($lead)) {
            return null;
        }

        $brandId = $this->brandId($lead);
        $deptId = (int) ($lead['department_id'] ?? 0);
        $teamIds = (new AssetManagementUserModel())->teamMemberIds(
            $brandId,
            $deptId,
            $this->actorId($lead)
        );
        if (empty($teamIds)) {
            return null;
        }

        $row = $this->baseRequestBuilder()
            ->where('r.id', (int) $id)
            ->where('r.brand_id', $brandId)
            ->whereIn('r.requested_by_user_id', $teamIds)
            ->whereNotIn('r.request_status', array('draft'))
            ->get(1)->getRowArray();

        if (!$row) {
            return null;
        }

        $enriched = $this->enrichRow($row, true);
        $enriched['can_lead_review'] = strtolower((string) ($enriched['approval_status'] ?? '')) === 'pending_lead';
        return $enriched;
    }

    /**
     * Team Lead approve (forward to Admin) or reject a team member asset request.
     */
    public function leadReview($id, array $lead, $action, $comment = '')
    {
        if (!$this->isTeamLeadUser($lead)) {
            throw new \RuntimeException('Only a Team Lead can review team asset requests.');
        }

        $row = $this->findForLeadReview((int) $id, $lead);
        if (!$row) {
            throw new \RuntimeException('Asset request not found or not in your team queue.');
        }

        if (strtolower((string) ($row['approval_status'] ?? '')) !== 'pending_lead') {
            throw new \RuntimeException('This request is not awaiting Team Lead review.');
        }

        $action = strtolower(trim((string) $action));
        if (!in_array($action, array('approve', 'reject'), true)) {
            throw new \InvalidArgumentException('Invalid review action. Use approve or reject.');
        }

        $comment = trim((string) $comment);
        if ($action === 'reject' && $comment === '') {
            throw new \InvalidArgumentException('A rejection reason is required.');
        }

        if ($action === 'reject') {
            return $this->rejectByTeamLead($row, $lead, $comment);
        }

        return $this->forwardToAdminByTeamLead($row, $lead, $comment);
    }

    protected function findForLeadReview($id, array $lead)
    {
        $brandId = $this->brandId($lead);
        $deptId = (int) ($lead['department_id'] ?? 0);
        $teamIds = (new AssetManagementUserModel())->teamMemberIds(
            $brandId,
            $deptId,
            $this->actorId($lead)
        );
        if (empty($teamIds)) {
            return null;
        }

        $row = $this->baseRequestBuilder()
            ->where('r.id', (int) $id)
            ->where('r.brand_id', $brandId)
            ->where('r.approval_status', 'pending_lead')
            ->whereIn('r.requested_by_user_id', $teamIds)
            ->get(1)->getRowArray();

        return $row ? $this->enrichRow($row, true) : null;
    }

    protected function forwardToAdminByTeamLead(array $row, array $lead, $comment)
    {
        return $this->transactionResult(function () use ($row, $lead, $comment) {
            $now = date('Y-m-d H:i:s');
            $meta = $this->decode($row['meta_json'] ?? null);
            $meta['asset_management_approval_status'] = 'pending';
            $meta['route_label'] = 'Awaiting Asset Management approval';
            $meta['lead_approved_at'] = $now;
            $meta['lead_approved_by'] = $this->actorId($lead);
            $meta['lead_approved_by_name'] = $this->actorName($lead);
            if ($comment !== '') {
                $meta['lead_approval_note'] = $comment;
            }

            $this->db->table($this->requestTable)->where('id', (int) $row['id'])->update(array(
                'approval_status' => 'pending',
                'request_status' => 'submitted',
                'target_module' => 'asset_management',
                'target_reference_type' => 'asset_management_request_review',
                'meta_json' => $this->json($meta),
                'updated_by_user_id' => $this->actorId($lead),
                'updated_at' => $now,
            ));

            $this->appendEvent(
                (int) $row['id'],
                (int) $row['brand_id'],
                'asset_request.lead_approved',
                'Team Lead approved asset request',
                $comment !== ''
                    ? $comment
                    : 'Team Lead approved the request and forwarded it to Asset Management admin/manager.',
                (string) $row['request_status'],
                'submitted',
                'pending_lead',
                'pending',
                'asset_management',
                $this->actorId($lead),
                array(
                    'lead_name' => $this->actorName($lead),
                    'forwarded_to' => 'admin',
                )
            );

            return $this->findForLeadReview((int) $row['id'], $lead)
                ?: $this->enrichRow(
                    $this->baseRequestBuilder()->where('r.id', (int) $row['id'])->get(1)->getRowArray() ?: $row,
                    true
                );
        });
    }

    protected function rejectByTeamLead(array $row, array $lead, $comment)
    {
        return $this->transactionResult(function () use ($row, $lead, $comment) {
            $now = date('Y-m-d H:i:s');
            $meta = array_merge($this->decode($row['meta_json'] ?? null), array(
                'rejection_reason' => (string) $comment,
                'route_label' => 'Rejected by Team Lead',
                'asset_management_approval_status' => 'rejected',
                'lead_rejected_at' => $now,
                'lead_rejected_by' => $this->actorId($lead),
                'lead_rejected_by_name' => $this->actorName($lead),
            ));

            $this->db->table($this->requestTable)->where('id', (int) $row['id'])->update(array(
                'target_module' => 'asset_management',
                'target_reference_type' => 'asset_management_request_review',
                'request_status' => 'rejected',
                'approval_status' => 'rejected',
                'fulfillment_status' => 'not_started',
                'rejected_at' => $now,
                'meta_json' => $this->json($meta),
                'updated_by_user_id' => $this->actorId($lead),
                'updated_at' => $now,
            ));

            $this->archiveTargetLinks((int) $row['id'], $now);
            $this->appendEvent(
                (int) $row['id'],
                (int) $row['brand_id'],
                'asset_request.rejected_by_team_lead',
                'Asset request rejected by Team Lead',
                $comment,
                (string) $row['request_status'],
                'rejected',
                'pending_lead',
                'rejected',
                'asset_management',
                $this->actorId($lead),
                array('rejected_by' => $this->actorName($lead), 'rejected_by_role' => 'team_lead')
            );

            return $this->enrichRow(
                $this->baseRequestBuilder()->where('r.id', (int) $row['id'])->get(1)->getRowArray() ?: $row,
                true
            );
        });
    }

    /** Team Lead = operator access level in AMS. */
    protected function isTeamLeadUser(array $user)
    {
        return strtolower((string) ($user['role'] ?? '')) === 'operator'
            || !empty($user['is_team_lead']);
    }

    /**
     * Member requests always go to Team Lead / Dept Head first.
     * Team Lead / admin / manager / owner requests go directly to AMS Admin.
     * Missing department must not bypass the lead gate (see assertMemberLeadRouting).
     */
    protected function requiresLeadGate(array $user)
    {
        if ($this->isTeamLeadUser($user)) {
            return false;
        }
        $role = strtolower((string) ($user['role'] ?? 'viewer'));
        if (in_array($role, array('owner', 'admin', 'manager'), true)) {
            return false;
        }
        return true;
    }

    /**
     * Members must have a department so the Team Lead inbox can receive the request.
     * Never silently route members straight to Admin.
     */
    protected function assertMemberLeadRouting(array $user)
    {
        if (!$this->requiresLeadGate($user)) {
            return;
        }
        if ((int) ($user['department_id'] ?? 0) <= 0) {
            throw new \RuntimeException(
                'Your profile has no department assigned. Asset requests must be reviewed by a Team Lead before Admin. Ask Administration to assign your department, then submit again.'
            );
        }
    }

    /** True when Admin must not see/action this row yet (or ever, after lead reject). */
    protected function isLeadQueueOrLeadRejected(array $row)
    {
        $approval = strtolower((string) ($row['approval_status'] ?? ''));
        if ($approval === 'pending_lead') {
            return true;
        }
        $meta = $this->decode($row['meta_json'] ?? null);
        if (!empty($meta['lead_rejected_at'])) {
            return true;
        }
        return false;
    }

    /**
     * Hide Team Lead queue + Team Lead rejections from the Admin Asset Requests inbox.
     * Admin only sees requests after lead forward (or TL/admin self-submit).
     */
    protected function excludeLeadOnlyFromAdminBuilder($builder, $alias = 'r')
    {
        $col = ($alias !== '' ? $alias . '.' : '') . 'approval_status';
        $metaCol = ($alias !== '' ? $alias . '.' : '') . 'meta_json';
        $builder->where($col . ' !=', 'pending_lead');
        // Team Lead rejections never enter the Admin inbox.
        $builder->groupStart()
            ->where($col . ' !=', 'rejected')
            ->orWhere(
                "COALESCE(JSON_UNQUOTE(JSON_EXTRACT({$metaCol}, '$.lead_rejected_at')), '') = ''",
                null,
                false
            )
            ->groupEnd();
        return $builder;
    }

    /**
     * Soft department scope for AMS inbox.
     * - Owner / central Administration admin: all brand requests
     * - Department Admin (e.g. IT): own department only
     * Team Lead (operator) uses staff APIs, not this list.
     */
    protected function applyDepartmentScope($builder, array $user)
    {
        $role = strtolower((string) ($user['role'] ?? 'viewer'));
        $deptId = (int) ($user['department_id'] ?? 0);
        $deptName = strtolower(trim((string) ($user['department_name'] ?? '')));

        if (in_array($role, array('owner'), true)) {
            return $builder;
        }

        // Brand / central admins are not limited to one department inbox.
        if (in_array($role, array('admin', 'manager'), true)
            && ($deptId <= 0 || in_array($deptName, array('administration', 'admin', 'central', 'head office'), true))
        ) {
            return $builder;
        }

        if ($deptId > 0 && in_array($role, array('admin', 'manager'), true)) {
            $builder->groupStart()
                ->where('r.department_id', $deptId)
                ->orWhere('r.department_id IS NULL', null, false)
                ->orWhere('r.department_id', 0)
                ->groupEnd();
        }
        return $builder;
    }

    protected function applyDepartmentScopeOnTable($builder, array $user, $alias = '')
    {
        $col = $alias !== '' ? $alias . '.department_id' : 'department_id';
        $role = strtolower((string) ($user['role'] ?? 'viewer'));
        $deptId = (int) ($user['department_id'] ?? 0);
        $deptName = strtolower(trim((string) ($user['department_name'] ?? '')));

        if (in_array($role, array('owner'), true)) {
            return $builder;
        }
        if (in_array($role, array('admin', 'manager'), true)
            && ($deptId <= 0 || in_array($deptName, array('administration', 'admin', 'central', 'head office'), true))
        ) {
            return $builder;
        }
        if ($deptId > 0 && in_array($role, array('admin', 'manager'), true)) {
            $builder->groupStart()
                ->where($col, $deptId)
                ->orWhere($col . ' IS NULL', null, false)
                ->orWhere($col, 0)
                ->groupEnd();
        }
        return $builder;
    }

    /**
     * Incomplete approved physical/digital requests eligible for Asset Assignment.
     */
    public function listAssignableRequests(array $user, array $filters = array())
    {
        $brandId = $this->brandId($user);
        $limit = max(10, min(200, (int) ($filters['limit'] ?? 100)));

        $builder = $this->baseRequestBuilder()
            ->where('r.brand_id', $brandId)
            ->where('r.request_status !=', 'draft')
            ->whereNotIn('r.request_status', array('cancelled', 'rejected', 'completed', 'closed'))
            ->where('r.approved_at IS NOT NULL', null, false)
            ->whereNotIn('r.fulfillment_status', array('fulfilled', 'completed', 'assigned'));

        $this->applyDepartmentScope($builder, $user);

        $nature = strtolower(trim((string) ($filters['asset_type'] ?? $filters['nature'] ?? '')));
        if ($nature === 'physical' || $nature === 'digital') {
            $builder->where('r.request_category', $nature . '_asset');
        }

        $rows = $builder->orderBy('r.id', 'DESC')->limit($limit)->get()->getResultArray();
        $out = array();
        foreach ($this->enrichRows($rows, true) as $row) {
            $fs = strtolower((string) ($row['fulfillment_status'] ?? ''));
            // Prefer requests ready for assignment, but still show earlier incomplete ones
            // so admin can see the pipeline (awaiting registration / purchased / etc.).
            if (in_array($fs, array('fulfilled', 'completed', 'assigned'), true)) {
                continue;
            }
            $intended = $this->resolveIntendedAssignee($row);
            if (!$intended) {
                $intended = array(
                    'user_id' => (int) ($row['requested_by_user_id'] ?? 0),
                    'name' => (string) ($row['requester_name'] ?? ''),
                    'email' => (string) ($row['requester_email'] ?? ''),
                    'grid_id' => (string) ($row['employee_code'] ?? ''),
                );
            }
            $out[] = array(
                'id' => (int) $row['id'],
                'request_no' => (string) ($row['request_no'] ?? ''),
                'asset_type' => (string) ($row['asset_type'] ?? 'physical'),
                'asset_name' => (string) ($row['asset_name'] ?? ''),
                'asset_category' => (string) ($row['asset_category'] ?? ''),
                'quantity' => (int) ($row['quantity'] ?? 1),
                'fulfillment_status' => (string) ($row['fulfillment_status'] ?? ''),
                'fulfillment_display_status' => (string) ($row['fulfillment_display_status'] ?? $row['fulfillment_status'] ?? ''),
                'requester_name' => (string) ($row['requester_name'] ?? ''),
                'requester_email' => (string) ($row['requester_email'] ?? ''),
                'request_for' => (string) ($row['request_for'] ?? $intended['assignment_scope'] ?? 'myself'),
                'intended_assignee' => $intended,
                'assignment_placement' => $this->resolveAssignmentPlacement($row),
                'registered_asset_id' => (string) ($row['registered_asset_id'] ?? ($row['meta']['registered_asset_id'] ?? '')),
                'can_assign' => !empty($row['can_assign_received']) || in_array($fs, array('awaiting_assignment', 'registered', 'purchased', 'awaiting_registration', 'received'), true),
                'branch_name' => (string) ($row['branch_name'] ?? ''),
                'department_name' => (string) ($row['department_name'] ?? ''),
                'usage_location' => (string) ($row['usage_location'] ?? ''),
            );
        }

        return array(
            'rows' => $out,
            'summary' => array(
                'total' => count($out),
                'physical' => count(array_filter($out, static function ($r) { return ($r['asset_type'] ?? '') === 'physical'; })),
                'digital' => count(array_filter($out, static function ($r) { return ($r['asset_type'] ?? '') === 'digital'; })),
            ),
        );
    }

    public function summaryForAdmin(array $user)
    {
        $builder = $this->db->table($this->requestTable)
            ->select('request_status,approval_status,fulfillment_status,approved_at,COUNT(*) AS total', false)
            ->where('brand_id', $this->brandId($user))
            ->where('source_module', 'asset_management')
            ->where('request_type', 'asset_request')
            ->where('request_status !=', 'draft')
            ->where('status', 'active');
        $this->excludeAdminAdvanceFinanceFromTable($builder, '');
        $this->excludeLeadOnlyFromAdminBuilder($builder, '');
        $this->applyDepartmentScopeOnTable($builder, $user, '');
        $rows = $builder
            ->groupBy(array('request_status', 'approval_status', 'fulfillment_status', 'approved_at'))
            ->get()->getResultArray();

        $out = array(
            'total' => 0,
            'draft' => 0,
            'pending' => 0,
            'approved' => 0,
            'rejected' => 0,
            'cancelled' => 0,
            'fulfilled' => 0,
            'in_progress' => 0
        );

        foreach ($rows as $row) {
            $n = (int) $row['total'];
            $rs = strtolower((string) $row['request_status']);
            $fs = strtolower((string) $row['fulfillment_status']);
            $amsApproved = !empty($row['approved_at']);
            $out['total'] += $n;

            $approvalStatus = strtolower((string) ($row['approval_status'] ?? ''));
            if ($rs === 'rejected') $out['rejected'] += $n;
            elseif ($rs === 'cancelled') $out['cancelled'] += $n;
            elseif ($amsApproved) $out['approved'] += $n;
            elseif ($approvalStatus === 'pending_lead') { /* still with Team Lead — not Admin pending */ }
            else $out['pending'] += $n;

            if ($rs === 'completed' || in_array($fs, array('fulfilled', 'completed', 'issued', 'provisioned'), true)) {
                $out['fulfilled'] += $n;
            }
            if ($amsApproved && (!in_array($rs, array('cancelled', 'rejected', 'completed', 'closed'), true)
                || in_array($fs, array('processing', 'in_progress', 'reserved', 'partially_fulfilled', 'awaiting_provisioning', 'pending_payment'), true))) {
                $out['in_progress'] += $n;
            }
        }

        return $out;
    }

    /**
     * One-time repair: member requests that skipped Team Lead (landed as Admin pending)
     * are moved back to pending_lead when a department is present for TL routing.
     * TL / Admin / Owner self-submits are left with Admin.
     *
     * @return int Number of requests requeued
     */
    public function repairSkippedLeadRouting($brandId = 0)
    {
        $builder = $this->db->table($this->requestTable)
            ->where('source_module', 'asset_management')
            ->where('request_type', 'asset_request')
            ->where('request_status', 'submitted')
            ->where('approval_status', 'pending')
            ->where('status', 'active')
            ->where('approved_at IS NULL', null, false);
        if ((int) $brandId > 0) {
            $builder->where('brand_id', (int) $brandId);
        }

        $rows = $builder->get()->getResultArray();
        $fixed = 0;
        $now = date('Y-m-d H:i:s');
        $roleCache = array();

        foreach ($rows as $row) {
            $meta = $this->decode($row['meta_json'] ?? null);
            // Already forwarded by Team Lead — leave with Admin.
            if (!empty($meta['lead_approved_at']) || !empty($meta['lead_approved_by'])) {
                continue;
            }

            $requesterId = (int) ($row['requested_by_user_id'] ?? 0);
            $brand = (int) ($row['brand_id'] ?? 0);
            $cacheKey = $brand . ':' . $requesterId;
            if (!array_key_exists($cacheKey, $roleCache)) {
                $roleCache[$cacheKey] = $this->requesterAmsAccessLevel($requesterId, $brand);
            }
            $requesterLevel = strtolower((string) $roleCache[$cacheKey]);
            // Only members (viewer / restricted / empty) should have been lead-gated.
            if (in_array($requesterLevel, array('owner', 'admin', 'manager', 'operator'), true)) {
                continue;
            }

            $meta['requires_lead_approval'] = true;
            $meta['route_label'] = 'Awaiting Team Lead review';
            $meta['asset_management_approval_status'] = 'pending_lead';
            $meta['requeued_for_lead_at'] = $now;
            $meta['requeue_reason'] = 'Restored Team Lead gate for member request that skipped lead review';

            $this->db->table($this->requestTable)->where('id', (int) $row['id'])->update(array(
                'approval_status' => 'pending_lead',
                'meta_json' => $this->json($meta),
                'updated_at' => $now,
            ));

            $this->appendEvent(
                (int) $row['id'],
                (int) $row['brand_id'],
                'asset_request.requeued_for_lead',
                'Request returned to Team Lead queue',
                'Workflow repair: member request must be reviewed by Team Lead before Admin.',
                'submitted',
                'submitted',
                'pending',
                'pending_lead',
                'asset_management',
                $requesterId,
                array('repair' => true)
            );
            $fixed++;
        }

        return $fixed;
    }

    protected function requesterAmsAccessLevel($userId, $brandId)
    {
        $userId = (int) $userId;
        $brandId = (int) $brandId;
        if ($userId <= 0) {
            return 'viewer';
        }
        try {
            $erpDb = \Config\Database::connect('erp', false);
            if (!$erpDb || !$erpDb->tableExists('erp_user_module_access')) {
                return 'viewer';
            }
            $builder = $erpDb->table('erp_user_module_access')
                ->select('access_level')
                ->where('user_id', $userId)
                ->where('module_key', 'asset_management')
                ->where('access_status', 'active');
            if ($brandId > 0) {
                $builder->where('brand_id', $brandId);
            }
            $row = $builder->orderBy('id', 'ASC')->get(1)->getRowArray();
            return strtolower((string) ($row['access_level'] ?? 'viewer'));
        } catch (\Throwable $e) {
            return 'viewer';
        }
    }

    public function findForAdmin($id, array $user)
    {
        $builder = $this->baseRequestBuilder()
            ->where('r.id', (int) $id)
            ->where('r.brand_id', $this->brandId($user))
            ->where('r.request_status !=', 'draft');
        $this->applyDepartmentScope($builder, $user);
        $row = $builder->get(1)->getRowArray();

        return $row ? $this->enrichRow($row, true) : null;
    }


    /**
     * Asset Management admin/manager gate.
     * Physical + Digital: Approve → stay in AMS → check registered availability.
     * Unavailable physical → Start Procurement. Unavailable digital → purchase plan → Finance.
     */
    public function review($id, array $admin, $action, $comment = '')
    {
        $row = $this->findForAdmin((int) $id, $admin);
        if (!$row) {
            throw new \RuntimeException('Asset request not found.');
        }

        if ($this->hasAssetManagementApproval((int) $row['id'])) {
            throw new \RuntimeException('This request has already been approved by Asset Management.');
        }

        if (strtolower((string) ($row['approval_status'] ?? '')) === 'pending_lead') {
            throw new \RuntimeException('This request is awaiting Team Lead review and cannot be actioned by Admin yet.');
        }

        $reviewMeta = $this->decode($row['meta_json'] ?? null);
        if (!empty($reviewMeta['lead_rejected_at'])) {
            throw new \RuntimeException('This request was rejected by the Team Lead and cannot be reviewed by Admin.');
        }
        if (!empty($reviewMeta['requires_lead_approval']) && empty($reviewMeta['lead_approved_at'])) {
            throw new \RuntimeException('This request must be approved by the Team Lead before Admin review.');
        }

        $action = strtolower(trim((string) $action));
        if (!in_array($action, array('approve', 'reject', 'need_procurement'), true)) {
            throw new \InvalidArgumentException('Invalid review action. Use approve, reject, or need_procurement.');
        }

        if (!in_array(strtolower((string) $row['request_status']), array('submitted', 'under_review', 'processing'), true)) {
            throw new \RuntimeException('Only submitted or under-review requests can be reviewed.');
        }

        $comment = trim((string) $comment);
        if ($action === 'reject' && $comment === '') {
            throw new \InvalidArgumentException('A rejection reason is required.');
        }

        if ($action === 'reject') {
            return $this->rejectByAssetManagement($row, $admin, $comment);
        }

        if ($action === 'need_procurement') {
            $assetType = strpos((string) ($row['request_category'] ?? ''), 'digital') !== false ? 'digital' : 'physical';
            $payload = $this->decode($row['request_payload_json'] ?? null);
            if (!empty($payload['asset_type'])) {
                $assetType = (string) $payload['asset_type'];
            }
            if ($assetType === 'digital') {
                throw new \RuntimeException('Digital requests do not use Procurement. Approve to check seats, then prepare a purchase plan for Finance if needed.');
            }
            return $this->needProcurementByAdmin($row, $admin, $comment);
        }

        return $this->approveRequest($row, $admin, $comment);
    }

    /**
     * Admin review choice: Need Procurement — approve and hand off to Procurement module.
     */
    protected function needProcurementByAdmin(array $row, array $admin, $comment)
    {
        // Approve first if not already (record approval + status), then reuse startProcurement path.
        if (!$this->hasAssetManagementApproval((int) $row['id'])) {
            $now = date('Y-m-d H:i:s');
            $this->db->table($this->requestTable)->where('id', (int) $row['id'])->update(array(
                'approval_status' => 'approved',
                'approved_at' => $now,
                'rejected_at' => null,
                'updated_by_user_id' => $this->actorId($admin),
                'updated_at' => $now,
            ));
            $this->recordAssetManagementApproval(
                (int) $row['id'],
                (int) $row['brand_id'],
                $admin,
                'approved',
                $comment !== '' ? $comment : 'Need procurement',
                $now
            );
            $row = $this->findForAdmin((int) $row['id'], $admin);
        }

        return $this->startProcurement((int) $row['id'], $admin);
    }

    /** Re-check Asset Tracking availability for an approved request. */
    public function checkAvailabilityForRequest($id, array $admin)
    {
        $row = $this->findForAdmin((int) $id, $admin);
        if (!$row) {
            throw new \RuntimeException('Asset request not found.');
        }
        if (!$this->hasAssetManagementApproval((int) $row['id'])) {
            throw new \RuntimeException('Availability can be checked only after Asset Management approval.');
        }
        if (in_array(strtolower((string) ($row['fulfillment_status'] ?? '')), array('fulfilled', 'completed', 'assigned'), true)) {
            throw new \RuntimeException('This request has already been fulfilled.');
        }

        return $this->transactionResult(function () use ($row, $admin) {
            $availability = $this->runAvailabilityCheck($row);
            $now = date('Y-m-d H:i:s');
            $assetType = (string) ($row['asset_type'] ?? 'physical');
            $fulfillment = $this->resolveAvailabilityFulfillment($assetType, $availability);
            $meta = $this->decode($row['meta_json'] ?? null);
            $meta['availability'] = $availability;
            $meta['availability_checked_at'] = $now;
            $meta['route_label'] = $this->availabilityRouteLabel($assetType, $availability);

            $this->db->table($this->requestTable)->where('id', (int) $row['id'])->update(array(
                'fulfillment_status' => $fulfillment,
                'meta_json' => $this->json($meta),
                'updated_by_user_id' => $this->actorId($admin),
                'updated_at' => $now,
            ));

            $this->appendEvent(
                (int) $row['id'], (int) $row['brand_id'],
                'asset_request.availability_checked', 'Asset availability checked',
                $availability['message'],
                (string) $row['request_status'], (string) $row['request_status'],
                'approved', 'approved',
                'asset_management', $this->actorId($admin),
                $availability
            );

            return $this->findForAdmin((int) $row['id'], $admin);
        });
    }

    /**
     * Create a NEW linked Finance request (FIN-DIG-*) for a digital asset request.
     * Original AMS request stays in AMS with fulfillment = waiting_for_finance / Acquiring.
     * Does NOT auto-send on Approve — admin must create this only when no seat is available/transferable.
     */
    public function requestFinanceApproval($id, array $admin)
    {
        $row = $this->findForAdmin((int) $id, $admin);
        if (!$row) {
            throw new \RuntimeException('Asset request not found.');
        }
        if ((string) ($row['asset_type'] ?? '') !== 'digital') {
            throw new \RuntimeException('Only digital asset requests can create a Finance request.');
        }
        if (!$this->hasAssetManagementApproval((int) $row['id'])) {
            throw new \RuntimeException('The request must be approved by Asset Management first.');
        }

        $meta = $this->decode($row['meta_json'] ?? null);
        if (!empty($meta['digital_finance_request_id'])
            || (!empty($meta['digital_finance_local']) && !empty($meta['digital_finance_request_no']))
        ) {
            throw new \RuntimeException('A purchase approval request already exists for this asset request (' . ($meta['digital_finance_request_no'] ?? '') . ').');
        }

        $plan = is_array($meta['digital_purchase_plan'] ?? null) ? $meta['digital_purchase_plan'] : array();
        if (empty($plan) || trim((string) ($plan['product_name'] ?? '')) === '') {
            throw new \RuntimeException('Save the digital purchase plan details (plan, seats, amount) before submitting for approval.');
        }
        if (trim((string) ($plan['plan_edition'] ?? '')) === '') {
            throw new \RuntimeException('Plan / Edition is required before submitting for approval.');
        }
        if ((int) ($plan['seats'] ?? 0) < 1) {
            throw new \RuntimeException('Quantity / Seats must be at least 1.');
        }

        $created = $this->transactionResult(function () use ($row, $admin, $plan) {
            $now = date('Y-m-d H:i:s');
            $meta = $this->decode($row['meta_json'] ?? null);
            $payload = $this->decode($row['request_payload_json'] ?? null);
            $payload['digital_purchase_plan'] = $plan;
            $payload['estimated_amount'] = (float) ($plan['estimated_amount'] ?? 0);
            $payload['currency_code'] = (string) ($plan['currency'] ?? 'INR');

            // Always create the shared erp_requests Finance row. When Finance is
            // not connected, AMS confirms/updates that same ERP row itself.
            $financeCapability = $this->knownFinanceCapability($admin);
            $hasFinance = !empty($financeCapability['available']);
            $finance = $this->createDigitalFinanceErpRequest($admin, $row, $plan);
            $meta['digital_finance_request_id'] = (int) $finance['id'];
            $meta['digital_finance_request_no'] = (string) $finance['request_no'];
            $meta['finance_status'] = 'pending_finance_review';
            $meta['digital_finance_local'] = !$hasFinance;
            $meta['ams_can_self_confirm'] = !$hasFinance;
            $meta['route_label'] = $hasFinance
                ? ('Finance request ' . $finance['request_no'] . ' — awaiting Finance approval')
                : ('Procurement confirmed — attach bill and store');
            $payload['digital_finance_request_id'] = (int) $finance['id'];
            $payload['digital_finance_request_no'] = (string) $finance['request_no'];
            $payload['digital_finance_local'] = !$hasFinance;

            $this->db->table($this->requestTable)->where('id', (int) $row['id'])->update(array(
                'target_module' => 'asset_management',
                'target_reference_type' => 'digital_fulfillment',
                'fulfillment_status' => 'waiting_for_finance',
                'request_status' => 'processing',
                'total_estimated_amount' => (float) ($plan['estimated_amount'] ?? 0),
                'currency_code' => (string) ($plan['currency'] ?? 'INR'),
                'request_payload_json' => $this->json($payload),
                'meta_json' => $this->json($meta),
                'updated_by_user_id' => $this->actorId($admin),
                'updated_at' => $now,
            ));

            $this->upsertLink(
                (int) $row['id'],
                (int) $row['brand_id'],
                'finance',
                'digital_finance_request',
                (int) $finance['id'],
                (string) $finance['request_no'],
                'related',
                array('finance_request' => $finance, 'plan' => $plan, 'ams_can_self_confirm' => !$hasFinance),
                $now
            );

            $this->appendEvent(
                (int) $row['id'], (int) $row['brand_id'],
                $hasFinance ? 'asset_request.digital_finance_request_created' : 'asset_request.digital_local_confirmed',
                $hasFinance ? 'Finance request created' : 'Procurement confirmed',
                $hasFinance
                    ? ('Created linked Finance request ' . $finance['request_no'] . ' for digital purchase approval.')
                    : ('Confirmed procurement (Finance not connected). Attach bill and store next.'),
                (string) $row['request_status'], 'processing',
                'approved', 'approved',
                'asset_management', $this->actorId($admin),
                array_merge($finance, array('approval_mode' => $hasFinance ? 'finance' : 'ams_self', 'plan' => $plan))
            );

            return array(
                'row' => $this->findForAdmin((int) $row['id'], $admin),
                'has_finance' => $hasFinance,
            );
        });

        $createdRow = is_array($created['row'] ?? null) ? $created['row'] : $created;
        $local = empty($created['has_finance']) && !empty($createdRow['digital_finance_local']);
        if ($local) {
            try {
                return $this->confirmDigitalFinanceApproved(
                    (int) $createdRow['id'],
                    $admin,
                    'Confirmed. Attach the bill and store it next (Finance module not connected).'
                );
            } catch (\Throwable $e) {
                log_message('error', 'AMS no-finance request confirm: {m}', array('m' => $e->getMessage()));
            }
        }
        return $createdRow;
    }

    protected function nextDigitalLocalApprovalNo($brandId)
    {
        $prefix = 'AMS-LOC-';
        try {
            $row = $this->db->table($this->requestTable)
                ->select('meta_json')
                ->where('brand_id', (int) $brandId)
                ->like('meta_json', '"digital_finance_request_no":"' . $prefix, 'both')
                ->orderBy('id', 'DESC')
                ->get(1)->getRowArray();
            if ($row) {
                $meta = $this->decode($row['meta_json'] ?? null);
                $no = (string) ($meta['digital_finance_request_no'] ?? '');
                if (preg_match('/(\d+)$/', $no, $m)) {
                    return $prefix . str_pad((string) (((int) $m[1]) + 1), 5, '0', STR_PAD_LEFT);
                }
            }
        } catch (\Throwable $e) {
        }
        return $prefix . '00001';
    }

    /**
     * Insert FIN-DIG-* erp_requests row linked to the original AMS digital asset request.
     */
    protected function createDigitalFinanceErpRequest(array $admin, array $assetRequest, array $plan)
    {
        return (new AssetFinanceRequestModel())->createDigitalFinanceErpRequest($admin, $assetRequest, $plan);
    }

    /** Save digital Finance request draft (plan / subscription / price) after AMS approval. */
    public function saveDigitalPurchasePlan($id, array $admin, array $plan)
    {
        $row = $this->findForAdmin((int) $id, $admin);
        if (!$row) {
            throw new \RuntimeException('Asset request not found.');
        }
        if ((string) ($row['asset_type'] ?? '') !== 'digital') {
            throw new \RuntimeException('Purchase plans apply only to digital asset requests.');
        }
        if (!$this->hasAssetManagementApproval((int) $row['id'])) {
            throw new \RuntimeException('Approve the request before preparing a Finance request.');
        }
        $metaCheck = $this->decode($row['meta_json'] ?? null);
        if (!empty($metaCheck['digital_finance_request_id'])) {
            throw new \RuntimeException('Finance request details cannot be edited after the request is sent to Finance.');
        }

        $normalized = array(
            'product_name' => $this->cleanText($plan['product_name'] ?? $row['asset_name'] ?? '', 220),
            'digital_category' => $this->cleanText($plan['digital_category'] ?? $plan['category'] ?? $row['asset_category'] ?? '', 120),
            'plan_edition' => $this->cleanText($plan['plan_edition'] ?? $plan['plan'] ?? '', 120),
            'seats' => max(1, (int) ($plan['seats'] ?? $plan['quantity'] ?? $row['quantity'] ?? 1)),
            'intended_users' => is_array($plan['intended_users'] ?? null) ? $plan['intended_users'] : array(),
            'grid_ids' => $this->cleanText($plan['grid_ids'] ?? $plan['grid_id'] ?? '', 500),
            'emails' => $this->cleanText($plan['emails'] ?? '', 500),
            'billing_frequency' => $this->cleanText($plan['billing_frequency'] ?? $plan['subscription_type'] ?? 'Annual', 40),
            'subscription_type' => $this->cleanText($plan['subscription_type'] ?? $plan['billing_frequency'] ?? 'Annual', 40),
            'duration' => $this->cleanText($plan['duration'] ?? $row['digital_duration'] ?? '', 80),
            'subscription_start_requirement' => $this->cleanText($plan['subscription_start_requirement'] ?? $plan['subscription_start'] ?? '', 40),
            'expected_renewal' => $this->cleanText($plan['expected_renewal'] ?? $plan['renewal_date'] ?? '', 40),
            'estimated_amount' => (float) ($plan['estimated_amount'] ?? 0),
            'tax_amount' => (float) ($plan['tax_amount'] ?? $plan['tax'] ?? 0),
            'currency' => $this->cleanText($plan['currency'] ?? 'INR', 10),
            'cost_center' => $this->cleanText($plan['cost_center'] ?? '', 80),
            'department' => $this->cleanText($plan['department'] ?? $row['department_name'] ?? '', 120),
            'business_purpose' => $this->cleanLong($plan['business_purpose'] ?? $row['business_justification'] ?? '', 5000),
            'specifications' => $this->cleanLong($plan['specifications'] ?? $row['asset_details'] ?? '', 5000),
            'payment_method_requirement' => $this->cleanText($plan['payment_method_requirement'] ?? '', 120),
            'auto_renewal' => !empty($plan['auto_renewal']) ? 1 : 0,
            'requested_purchase_date' => $this->cleanText($plan['requested_purchase_date'] ?? '', 20),
            'vendor' => $this->cleanText($plan['vendor'] ?? $plan['provider'] ?? '', 160),
            'notes' => $this->cleanLong($plan['notes'] ?? '', 5000),
            'saved_at' => date('Y-m-d H:i:s'),
            'saved_by_user_id' => $this->actorId($admin),
        );
        if ($normalized['product_name'] === '') {
            throw new \InvalidArgumentException('Product / Digital Asset Name is required.');
        }
        if ($normalized['digital_category'] === '') {
            throw new \InvalidArgumentException('Category is required.');
        }
        if ($normalized['plan_edition'] === '') {
            throw new \InvalidArgumentException('Plan / Edition is required.');
        }

        return $this->transactionResult(function () use ($row, $admin, $normalized) {
            $now = date('Y-m-d H:i:s');
            $meta = $this->decode($row['meta_json'] ?? null);
            $meta['digital_purchase_plan'] = $normalized;
            $meta['finance_status'] = 'not_sent';
            $meta['route_label'] = 'Finance request draft ready — send to Finance';

            $payload = $this->decode($row['request_payload_json'] ?? null);
            $payload['digital_purchase_plan'] = $normalized;
            $payload['estimated_amount'] = $normalized['estimated_amount'];
            $payload['currency_code'] = $normalized['currency'];

            $this->db->table($this->requestTable)->where('id', (int) $row['id'])->update(array(
                'fulfillment_status' => 'preparing_purchase_plan',
                'total_estimated_amount' => $normalized['estimated_amount'],
                'currency_code' => $normalized['currency'],
                'meta_json' => $this->json($meta),
                'request_payload_json' => $this->json($payload),
                'updated_by_user_id' => $this->actorId($admin),
                'updated_at' => $now,
            ));

            $this->appendEvent(
                (int) $row['id'], (int) $row['brand_id'],
                'asset_request.digital_purchase_plan_saved', 'Digital Finance request draft saved',
                'Asset Management prepared digital purchase/subscription details for Finance.',
                (string) $row['request_status'], (string) $row['request_status'],
                'approved', 'approved',
                'asset_management', $this->actorId($admin),
                $normalized
            );

            return $this->findForAdmin((int) $row['id'], $admin);
        });
    }

    /** Record digital purchase/payment after Finance approval (before sending payment details back). */
    public function recordDigitalPurchase($id, array $admin, array $purchase)
    {
        $row = $this->findForAdmin((int) $id, $admin);
        if (!$row) {
            throw new \RuntimeException('Asset request not found.');
        }
        if ((string) ($row['asset_type'] ?? '') !== 'digital') {
            throw new \RuntimeException('Only digital requests support purchase recording.');
        }

        $meta = $this->decode($row['meta_json'] ?? null);
        $hasLocalApproval = !empty($meta['digital_finance_local']) && !empty($meta['digital_finance_request_no']);
        if (empty($meta['digital_finance_request_id'])
            && !$hasLocalApproval
            && strtolower((string) ($row['target_module'] ?? '')) !== 'finance'
        ) {
            throw new \RuntimeException('Submit and approve the purchase plan before recording payment.');
        }

        $financeStatus = strtolower((string) ($meta['finance_status'] ?? ''));
        $fulfillment = strtolower((string) ($row['fulfillment_status'] ?? ''));

        if (in_array($fulfillment, array('finance_rejected', 'rejected', 'not_available'), true)
            || in_array($financeStatus, array('rejected', 'finance_rejected'), true)
        ) {
            throw new \RuntimeException('This purchase approval was rejected. Purchase cannot proceed.');
        }

        $financeApproved = in_array($financeStatus, array('approved', 'budget_approved', 'finance_approved'), true)
            || in_array($fulfillment, array('finance_approved', 'purchase_pending'), true);
        if (!$financeApproved) {
            throw new \RuntimeException('Purchase approval is required before recording the digital purchase.');
        }

        $record = array(
            'product_name' => $this->cleanText($purchase['product_name'] ?? $row['asset_name'] ?? '', 220),
            'plan' => $this->cleanText($purchase['plan'] ?? '', 120),
            'provider' => $this->cleanText($purchase['provider'] ?? $purchase['vendor'] ?? '', 160),
            'subscription_reference' => $this->cleanText($purchase['subscription_reference'] ?? '', 160),
            'order_reference' => $this->cleanText($purchase['order_reference'] ?? '', 160),
            'assigned_emails' => $this->cleanText($purchase['assigned_emails'] ?? '', 500),
            'seats' => max(1, (int) ($purchase['seats'] ?? $row['quantity'] ?? 1)),
            'actual_amount' => (float) ($purchase['actual_amount'] ?? 0),
            'tax' => (float) ($purchase['tax'] ?? 0),
            'currency' => $this->cleanText($purchase['currency'] ?? 'INR', 10),
            'invoice_number' => $this->cleanText($purchase['invoice_number'] ?? '', 120),
            'transaction_id' => $this->cleanText($purchase['transaction_id'] ?? '', 120),
            'payment_reference' => $this->cleanText($purchase['payment_reference'] ?? '', 120),
            'payment_date' => $this->cleanText($purchase['payment_date'] ?? $purchase['purchase_date'] ?? date('Y-m-d'), 20),
            'purchase_date' => $this->cleanText($purchase['purchase_date'] ?? date('Y-m-d'), 20),
            'activation_date' => $this->cleanText($purchase['activation_date'] ?? date('Y-m-d'), 20),
            'subscription_start' => $this->cleanText($purchase['subscription_start'] ?? '', 20),
            'subscription_end' => $this->cleanText($purchase['subscription_end'] ?? '', 20),
            'renewal_date' => $this->cleanText($purchase['renewal_date'] ?? '', 20),
            'payment_slip_path' => $this->cleanText($purchase['payment_slip_path'] ?? ($meta['digital_purchase']['payment_slip_path'] ?? ''), 500),
            'payment_slip_name' => $this->cleanText($purchase['payment_slip_name'] ?? ($meta['digital_purchase']['payment_slip_name'] ?? ''), 220),
            'auto_renewal' => !empty($purchase['auto_renewal']) ? 1 : 0,
            'notes' => $this->cleanLong($purchase['notes'] ?? '', 5000),
            'recorded_at' => date('Y-m-d H:i:s'),
            'recorded_by_user_id' => $this->actorId($admin),
        );

        return $this->transactionResult(function () use ($row, $admin, $record, $meta) {
            $now = date('Y-m-d H:i:s');
            $meta['digital_purchase'] = $record;
            $meta['finance_status'] = 'payment_recorded';
            $meta['route_label'] = !empty($meta['digital_finance_local'])
                ? 'Bill stored — register the digital asset next'
                : 'Payment recorded — send payment details to Finance, then register';

            $payload = $this->decode($row['request_payload_json'] ?? null);
            $payload['digital_purchase'] = $record;
            if (!isset($payload['routing']) || !is_array($payload['routing'])) {
                $payload['routing'] = array();
            }
            $payload['routing']['purchase_recorded'] = true;
            $payload['routing']['purchase_recorded_at'] = $now;

            $this->db->table($this->requestTable)->where('id', (int) $row['id'])->update(array(
                'fulfillment_status' => 'payment_recorded',
                'payment_status' => 'recorded',
                'meta_json' => $this->json($meta),
                'request_payload_json' => $this->json($payload),
                'updated_by_user_id' => $this->actorId($admin),
                'updated_at' => $now,
            ));

            $this->appendEvent(
                (int) $row['id'], (int) $row['brand_id'],
                'asset_request.digital_purchased', 'Digital payment recorded',
                'Payment details recorded. Attach payment slip if needed, then send payment details to Finance before registration.',
                (string) $row['request_status'], (string) $row['request_status'],
                'approved', 'approved',
                'asset_management', $this->actorId($admin),
                $record
            );

            return $this->findForAdmin((int) $row['id'], $admin);
        });
    }

    /** Store payment slip/receipt path on the digital purchase record. */
    public function attachDigitalPaymentSlip($id, array $admin, array $file)
    {
        $row = $this->findForAdmin((int) $id, $admin);
        if (!$row) {
            throw new \RuntimeException('Asset request not found.');
        }
        if ((string) ($row['asset_type'] ?? '') !== 'digital') {
            throw new \RuntimeException('Payment slips apply only to digital requests.');
        }
        $fulfillment = strtolower((string) ($row['fulfillment_status'] ?? ''));
        if (!in_array($fulfillment, array('finance_approved', 'purchase_pending', 'payment_recorded'), true)) {
            throw new \RuntimeException('Record payment after Finance approval before attaching a payment slip.');
        }
        if (empty($file['tmp_name']) || !is_file($file['tmp_name'])) {
            throw new \InvalidArgumentException('Payment slip / receipt file is required.');
        }

        $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        $allowed = array('pdf', 'png', 'jpg', 'jpeg', 'webp');
        if (!in_array($ext, $allowed, true)) {
            throw new \InvalidArgumentException('Payment slip must be PDF or image.');
        }
        if ((int) ($file['size'] ?? 0) > 10485760) {
            throw new \InvalidArgumentException('File exceeds 10 MB limit.');
        }

        $storedFile = \App\Libraries\AssetManagement\AmsFileStorage::storeUpload($file, $admin, 'digital', (int) $row['id'], 'payment_slip');
        $rel = $storedFile['relative_path'];
        $stored = $storedFile['stored_name'];
        $meta = $this->decode($row['meta_json'] ?? null);
        $purchase = is_array($meta['digital_purchase'] ?? null) ? $meta['digital_purchase'] : array();
        $purchase['payment_slip_path'] = $rel;
        $purchase['payment_slip_name'] = (string) ($file['name'] ?? $stored);
        $meta['digital_purchase'] = $purchase;

        $payload = $this->decode($row['request_payload_json'] ?? null);
        $payload['digital_purchase'] = $purchase;

        $now = date('Y-m-d H:i:s');
        $this->db->table($this->requestTable)->where('id', (int) $row['id'])->update(array(
            'meta_json' => $this->json($meta),
            'request_payload_json' => $this->json($payload),
            'updated_by_user_id' => $this->actorId($admin),
            'updated_at' => $now,
        ));

        $this->appendEvent(
            (int) $row['id'], (int) $row['brand_id'],
            'asset_request.digital_payment_slip_attached', 'Payment slip attached',
            'Payment slip / receipt uploaded for Finance.',
            (string) $row['request_status'], (string) $row['request_status'],
            'approved', 'approved',
            'asset_management', $this->actorId($admin),
            array('file' => $purchase['payment_slip_name'], 'path' => $rel)
        );

        return $this->findForAdmin((int) $row['id'], $admin);
    }

    /** Send recorded payment details (+ slip) back to the linked FIN-DIG Finance request. */
    public function sendDigitalPaymentToFinance($id, array $admin)
    {
        $row = $this->findForAdmin((int) $id, $admin);
        if (!$row) {
            throw new \RuntimeException('Asset request not found.');
        }
        if ((string) ($row['asset_type'] ?? '') !== 'digital') {
            throw new \RuntimeException('Only digital requests support payment handoff to Finance.');
        }
        if (strtolower((string) ($row['fulfillment_status'] ?? '')) !== 'payment_recorded') {
            throw new \RuntimeException('Record payment details before sending them to Finance.');
        }

        $meta = $this->decode($row['meta_json'] ?? null);
        $purchase = is_array($meta['digital_purchase'] ?? null) ? $meta['digital_purchase'] : array();
        if (empty($purchase)) {
            throw new \RuntimeException('No payment details found to send.');
        }
        if (trim((string) ($purchase['payment_slip_path'] ?? '')) === '') {
            throw new \RuntimeException('Attach the payment slip / receipt before sending payment details to Finance.');
        }

        $financeId = (int) ($meta['digital_finance_request_id'] ?? 0);
        $financeCapability = $this->knownFinanceCapability($admin);
        $isLocal = !empty($financeCapability['unavailable']);
        if ($financeId <= 0) {
            throw new \RuntimeException('Linked Finance request is missing. Submit the digital purchase for Finance review first.');
        }

        // Update the same shared ERP Finance row. Finance decisions remain read-only
        // when the module is available; AMS decides only through the guarded fallback.
        $financeModel = new AssetFinanceRequestModel();
        $financeRow = $financeModel->findErpRequestRow($financeId, (int) $row['brand_id']);
        if (!$financeRow) {
            throw new \RuntimeException('Linked Finance request was not found in ERP.');
        }

            $now = date('Y-m-d H:i:s');
            $financeMeta = $this->decode($financeRow['meta_json'] ?? null);
            $financePayload = $this->decode($financeRow['request_payload_json'] ?? null);
            $financeMeta['digital_payment'] = $purchase;
            $financeMeta['finance_status'] = $isLocal ? 'payment_completed' : 'payment_evidence_submitted';
            $financeMeta['payment_received_at'] = $isLocal ? $now : null;
            $financeMeta['payment_evidence_submitted_at'] = $now;
            if ($isLocal) {
                $financeMeta['ams_self_confirmed'] = true;
                $financeMeta['payment_recorded_in_ams'] = true;
            }
            $financePayload['digital_payment'] = $purchase;
            $financePayload['payment_status'] = $isLocal ? 'payment_completed' : 'evidence_submitted';

            $financeUpdate = array(
                'fulfillment_status' => $isLocal ? 'payment_completed' : 'payment_evidence_submitted',
                'payment_status' => $isLocal ? 'completed' : 'pending_finance',
                'meta_json' => $this->json($financeMeta),
                'request_payload_json' => $this->json($financePayload),
                'updated_by_user_id' => $this->actorId($admin),
                'updated_at' => $now,
            );
            $financeModel->getErpDbConnection()->table('erp_requests')->where('id', $financeId)->where('brand_id', (int) $row['brand_id'])->update($financeUpdate);
            if ($isLocal) {
                $financeModel->amsConfirmErpRequest($financeId, (int) $row['brand_id'], $admin, array(
                    'fulfillment_status' => 'payment_completed',
                    'request_status' => 'completed',
                    'approval_status' => 'approved',
                    'comment' => 'Payment recorded in Asset Management (Finance module not enabled for this brand).',
                    'meta_patch' => array('digital_payment' => $purchase, 'payment_recorded_in_ams' => true),
                ));
            }

        return $this->transactionResult(function () use ($row, $admin, $meta, $purchase, $financeId, $now, $isLocal) {
                $meta['finance_status'] = $isLocal ? 'payment_completed' : 'payment_evidence_submitted';
                $meta['payment_sent_to_finance_at'] = $now;
                if ($isLocal) {
                    $meta['payment_recorded_in_ams_at'] = $now;
                }
                $meta['route_label'] = $isLocal
                    ? 'Payment recorded in Asset Management — register digital asset, then assign'
                    : 'Payment evidence sent to Finance — awaiting Finance confirmation';
                $meta['awaiting_asset_registration'] = $isLocal;

                $payload = $this->decode($row['request_payload_json'] ?? null);
                $payload['digital_purchase'] = $purchase;
                $payload['payment_sent_to_finance'] = !$isLocal;
                $payload['payment_recorded_in_ams'] = $isLocal;

                $this->db->table($this->requestTable)->where('id', (int) $row['id'])->update(array(
                    'fulfillment_status' => $isLocal ? 'awaiting_registration' : 'waiting_for_finance_payment',
                    'payment_status' => $isLocal ? 'completed' : 'pending_finance',
                    'meta_json' => $this->json($meta),
                    'request_payload_json' => $this->json($payload),
                    'updated_by_user_id' => $this->actorId($admin),
                    'updated_at' => $now,
                ));

                $this->appendEvent(
                    (int) $row['id'], (int) $row['brand_id'],
                    $isLocal ? 'asset_request.payment_details_recorded_in_ams' : 'asset_request.payment_details_sent_to_finance',
                    $isLocal ? 'Payment details recorded' : 'Payment details sent to Finance',
                    ($isLocal
                        ? 'Payment details stored and shared ERP Finance request updated '
                        : 'Payment slip and payment details were sent to Finance request ')
                        . ($meta['digital_finance_request_no'] ?? ''),
                    (string) $row['request_status'], (string) $row['request_status'],
                    'approved', 'approved',
                    'asset_management', $this->actorId($admin),
                    array(
                        'finance_request_id' => $financeId,
                        'finance_request_no' => $meta['digital_finance_request_no'] ?? '',
                        'actual_amount' => $purchase['actual_amount'] ?? 0,
                        'transaction_id' => $purchase['transaction_id'] ?? '',
                        'approval_mode' => $isLocal ? 'ams_self' : 'finance',
                    )
                );

                return $this->findForAdmin((int) $row['id'], $admin);
        });
    }

    /** Refresh Finance decision from the linked FIN-DIG ERP request. */
    public function syncDigitalFinanceStatus($id, array $admin)
    {
        $row = $this->findForAdmin((int) $id, $admin);
        if (!$row) {
            throw new \RuntimeException('Asset request not found.');
        }
        if ((string) ($row['asset_type'] ?? '') !== 'digital') {
            throw new \RuntimeException('Finance sync applies only to digital asset requests.');
        }

        $meta = $this->decode($row['meta_json'] ?? null);
        $financeId = (int) ($meta['digital_finance_request_id'] ?? 0);
        if ($financeId <= 0) {
            throw new \RuntimeException('No linked Finance request to sync.');
        }

        $financeRow = (new AssetFinanceRequestModel())->findErpRequestRow($financeId, (int) $row['brand_id']);
        if (!$financeRow) {
            throw new \RuntimeException('Linked Finance request was not found.');
        }

        $financeMeta = $this->decode($financeRow['meta_json'] ?? null);
        $financePayload = $this->decode($financeRow['request_payload_json'] ?? null);
        $paymentCandidates = array(
            strtolower((string) ($financeRow['payment_status'] ?? '')),
            strtolower((string) ($financeRow['fulfillment_status'] ?? '')),
            strtolower((string) ($financeMeta['finance_status'] ?? '')),
            strtolower((string) ($financePayload['payment_status'] ?? '')),
        );
        if (array_intersect($paymentCandidates, array('completed', 'payment_completed', 'paid'))) {
            $now = date('Y-m-d H:i:s');
            $meta['finance_status'] = 'payment_completed';
            $meta['finance_payment_confirmed_at'] = $now;
            $meta['route_label'] = 'Payment completed — register digital asset, then assign';
            $meta['awaiting_asset_registration'] = true;
            $this->db->table($this->requestTable)->where('id', (int) $row['id'])->update(array(
                'fulfillment_status' => 'awaiting_registration',
                'payment_status' => 'completed',
                'meta_json' => $this->json($meta),
                'updated_by_user_id' => $this->actorId($admin),
                'updated_at' => $now,
            ));
            return $this->findForAdmin((int) $row['id'], $admin);
        }
        $candidates = array(
            strtolower((string) ($financeRow['fulfillment_status'] ?? '')),
            strtolower((string) ($financeRow['approval_status'] ?? '')),
            strtolower((string) ($financeMeta['finance_status'] ?? '')),
            strtolower((string) ($financePayload['finance_status'] ?? $financePayload['finance_decision'] ?? '')),
        );

        $decision = '';
        foreach ($candidates as $candidate) {
            if (in_array($candidate, array('finance_approved', 'approved', 'budget_approved', 'purchase_pending'), true)) {
                $decision = 'finance_approved';
                break;
            }
            if (in_array($candidate, array('finance_rejected', 'rejected'), true)) {
                $decision = 'finance_rejected';
                break;
            }
        }

        if ($decision === '') {
            return $row;
        }

        return $this->applyDigitalFinanceDecision($row, $admin, $decision, 'Synced from Finance request ' . ($meta['digital_finance_request_no'] ?? ''));
    }

    protected function syncLegacySelfFinanceStatus(array $row, array $admin)
    {
        $meta = $this->decode($row['meta_json'] ?? null);
        $payload = $this->decode($row['request_payload_json'] ?? null);
        $candidates = array(
            strtolower((string) ($row['fulfillment_status'] ?? '')),
            strtolower((string) ($meta['finance_status'] ?? '')),
            strtolower((string) ($payload['finance_status'] ?? $payload['finance_decision'] ?? '')),
        );
        $decision = '';
        foreach ($candidates as $candidate) {
            if (in_array($candidate, array('finance_approved', 'approved', 'budget_approved', 'purchase_pending'), true)) {
                $decision = 'finance_approved';
                break;
            }
            if (in_array($candidate, array('finance_rejected', 'rejected'), true)) {
                $decision = 'finance_rejected';
                break;
            }
        }
        if ($decision === '') {
            return $row;
        }
        return $this->applyDigitalFinanceDecision($row, $admin, $decision, 'Synced from Finance / ERP request status.');
    }

    /** Admin confirms Finance approved after communicating with Finance. */
    public function confirmDigitalFinanceApproved($id, array $admin, $note = '')
    {
        $this->assertAmsMayDecideFinance($admin);

        $row = $this->findForAdmin((int) $id, $admin);
        if (!$row) {
            throw new \RuntimeException('Asset request not found.');
        }
        if ((string) ($row['asset_type'] ?? '') !== 'digital') {
            throw new \RuntimeException('Only digital requests use purchase approval confirmation.');
        }
        $meta = $this->decode($row['meta_json'] ?? null);
        $isLocal = !empty($meta['digital_finance_local']);
        if (empty($meta['digital_finance_request_id'])
            && !$isLocal
            && strtolower((string) ($row['target_module'] ?? '')) !== 'finance'
        ) {
            throw new \RuntimeException('Submit the purchase for approval before confirming.');
        }
        if ($isLocal && empty($meta['digital_finance_request_no'])) {
            throw new \RuntimeException('Submit the purchase for approval before confirming.');
        }
        if (in_array(strtolower((string) ($row['fulfillment_status'] ?? '')), array('finance_rejected', 'rejected', 'not_available'), true)) {
            throw new \RuntimeException('This purchase approval was rejected.');
        }

        $note = trim((string) $note);
        $defaultNote = $isLocal
            ? 'Purchase approved in Asset Management (Finance module not connected).'
            : 'Finance approval confirmed by Asset Management after Finance sign-off.';
        return $this->applyDigitalFinanceDecision(
            $row,
            $admin,
            'finance_approved',
            $note !== '' ? $note : $defaultNote
        );
    }

    protected function applyDigitalFinanceDecision(array $row, array $admin, $decision, $note)
    {
        return $this->transactionResult(function () use ($row, $admin, $decision, $note) {
            $now = date('Y-m-d H:i:s');
            $meta = $this->decode($row['meta_json'] ?? null);
            $payload = $this->decode($row['request_payload_json'] ?? null);
            $financeId = (int) ($meta['digital_finance_request_id'] ?? 0);

            if ($decision === 'finance_rejected') {
                $meta['finance_status'] = 'rejected';
                $meta['route_label'] = 'Unable to Fulfil — Finance Rejected';
                $meta['rejection_reason'] = $note !== '' ? $note : 'Finance rejected the digital purchase / renewal request.';
                $meta['staff_fulfillment_message'] = 'Unable to Fulfil / Finance Rejected'
                    . ($note !== '' ? (': ' . $note) : '. The requested digital asset cannot be acquired at this time.');
                $fulfillment = 'not_available';
                $eventKey = 'asset_request.finance_rejected';
                $eventTitle = 'Finance rejected digital purchase';
                $financeFulfillment = 'finance_rejected';
                $financeApproval = 'rejected';
            } else {
                $meta['finance_status'] = 'finance_approved';
                $meta['finance_approved_at'] = $now;
                $meta['finance_confirmed_by_user_id'] = $this->actorId($admin);
                $meta['route_label'] = !empty($meta['digital_finance_local'])
                    ? 'Confirmed — attach bill and store'
                    : 'Finance approved — complete purchase, then send payment details to Finance';
                unset($meta['staff_fulfillment_message']);
                $fulfillment = 'finance_approved';
                $eventKey = 'asset_request.finance_approved';
                $eventTitle = !empty($meta['digital_finance_local'])
                    ? 'Purchase approved in Asset Management'
                    : 'Finance approved digital purchase';
                $financeFulfillment = 'finance_approved';
                $financeApproval = 'approved';
            }

            $payload['finance_status'] = $meta['finance_status'];
            $payload['finance_decision'] = $decision;
            if (!isset($payload['routing']) || !is_array($payload['routing'])) {
                $payload['routing'] = array();
            }
            $payload['routing']['finance_decision'] = $decision;
            $payload['routing']['finance_decision_at'] = $now;

            $this->db->table($this->requestTable)->where('id', (int) $row['id'])->update(array(
                'fulfillment_status' => $fulfillment,
                'meta_json' => $this->json($meta),
                'request_payload_json' => $this->json($payload),
                'updated_by_user_id' => $this->actorId($admin),
                'updated_at' => $now,
            ));

            if ($financeId > 0) {
                // AMS may rewrite shared erp_requests Finance decisions only in fallback mode.
                // Sync-from-Finance when available updates the AMS shell above and leaves ERP alone.
                $cap = $this->financeCapability($admin);
                if (!empty($cap['ams_fallback_ok'])) {
                    $this->assertAmsMayDecideFinance($admin);
                    $financeModel = new AssetFinanceRequestModel();
                    $financeRow = $financeModel->findErpRequestRow($financeId, (int) $row['brand_id']);
                    if ($financeRow) {
                        $financeMeta = $this->decode($financeRow['meta_json'] ?? null);
                        $financeMeta['finance_status'] = $meta['finance_status'];
                        $update = array(
                            'approval_status' => $financeApproval,
                            'fulfillment_status' => $financeFulfillment,
                            'meta_json' => $this->json($financeMeta),
                            'updated_by_user_id' => $this->actorId($admin),
                            'updated_at' => $now,
                        );
                        if ($decision === 'finance_approved') {
                            $update['approved_at'] = $now;
                        } else {
                            $update['rejected_at'] = $now;
                        }
                        $financeModel->getErpDbConnection()->table('erp_requests')->where('id', $financeId)->update($update);
                    }
                }
            }

            $this->appendEvent(
                (int) $row['id'], (int) $row['brand_id'],
                $eventKey, $eventTitle,
                $note,
                (string) $row['request_status'], (string) $row['request_status'],
                'approved', 'approved',
                'asset_management', $this->actorId($admin),
                array('finance_decision' => $decision, 'staff_fulfillment' => $fulfillment)
            );

            return $this->findForAdmin((int) $row['id'], $admin);
        });
    }

    /**
     * Admin creates a digital Finance request independently (no staff asset request).
     * Creates an AMS parent request (auto-approved) + linked FIN-DIG-* Finance request.
     */
    public function createAdminDigitalFinanceRequest(array $admin, array $input)
    {
        $product = $this->cleanText($input['product_name'] ?? $input['asset_name'] ?? '', 220);
        $category = $this->cleanText($input['digital_category'] ?? $input['category'] ?? $input['asset_category'] ?? '', 120);
        $planEdition = $this->cleanText($input['plan_edition'] ?? $input['plan'] ?? '', 120);
        $seats = max(1, (int) ($input['seats'] ?? $input['quantity'] ?? 1));
        $purpose = $this->cleanLong($input['business_purpose'] ?? $input['business_justification'] ?? '', 5000);
        $accountEmails = $this->cleanText($input['emails'] ?? '', 500);
        $financePurpose = strtolower(trim((string) ($input['finance_purpose'] ?? $input['request_purpose'] ?? 'new')));
        if ($financePurpose === 'renewal') {
            throw new \RuntimeException('Digital renewals are handled in Repairs & Renewals. Start or resume the canonical renewal there.');
        }
        if ($financePurpose !== 'new') {
            $financePurpose = 'new';
        }
        $existingRegistrationId = (int) ($input['existing_registration_id'] ?? $input['registration_id'] ?? 0);
        $existingAssetId = $this->cleanText($input['existing_asset_id'] ?? '', 120);

        if ($accountEmails === '') {
            $accountEmails = $this->cleanText(
                $input['emails'] ?? $input['login_email'] ?? $input['account_email'] ?? $input['account_emails'] ?? '',
                500
            );
        }
        if ($product === '') {
            throw new \InvalidArgumentException('Product / Digital Asset Name is required.');
        }
        if ($category === '') {
            throw new \InvalidArgumentException('Category is required.');
        }
        if ($planEdition === '') {
            throw new \InvalidArgumentException('Plan / Edition is required.');
        }
        if ($accountEmails === '') {
            throw new \InvalidArgumentException('Account email(s) for the subscription are required.');
        }
        if ($purpose === '') {
            throw new \InvalidArgumentException('Business purpose is required.');
        }

        $submitPayload = array(
            'asset_type' => 'digital',
            'asset_name' => $product,
            'asset_category' => $category,
            'asset_details' => $this->cleanLong($input['specifications'] ?? $input['asset_details'] ?? $purpose, 5000),
            'quantity' => $seats,
            'digital_duration' => $this->cleanText($input['duration'] ?? '', 80),
            'business_justification' => $purpose,
            'priority' => $this->cleanText($input['priority'] ?? 'normal', 20) ?: 'normal',
            'request_for' => 'myself',
            'required_by' => $this->cleanText($input['required_by'] ?? '', 20),
        );

        // Create AMS asset request first (admin is requester), then auto-approve, save plan, send FIN-DIG.
        $created = $this->submit($admin, $submitPayload);
        $requestId = (int) ($created['id'] ?? 0);
        if ($requestId <= 0) {
            throw new \RuntimeException('Unable to create the AMS digital asset request.');
        }

        $now = date('Y-m-d H:i:s');
        $row = $this->findForAdmin($requestId, $admin);
        $meta = $this->decode($row['meta_json'] ?? null);
        $payload = $this->decode($row['request_payload_json'] ?? null);
        $meta['schema_version'] = 'asset_request.v3';
        $meta['asset_management_approval_status'] = 'approved';
        $meta['asset_management_approved_at'] = $now;
        $meta['asset_management_approved_by_user_id'] = $this->actorId($admin);
        $meta['admin_direct_digital_finance'] = true;
        $meta['finance_purpose'] = $financePurpose;
        $meta['existing_registration_id'] = $existingRegistrationId > 0 ? $existingRegistrationId : null;
        $meta['existing_asset_id'] = $existingAssetId !== '' ? $existingAssetId : null;
        $meta['route_label'] = 'Admin advance purchase — Finance approval for subscription';
        $meta['finance_status'] = 'not_sent';
        $payload['routing'] = array(
            'source' => 'asset_management',
            'target' => 'asset_management',
            'intended_target' => 'finance',
            'asset_management_approved' => true,
            'approved_by_user_id' => $this->actorId($admin),
            'approved_by_name' => $this->actorName($admin),
            'approved_at' => $now,
            'requested_action' => $financePurpose === 'renewal' ? 'admin_digital_renewal' : 'admin_advance_subscription_purchase',
            'admin_direct' => true,
            'assignment_deferred' => true,
            'finance_purpose' => $financePurpose,
            'existing_registration_id' => $existingRegistrationId,
            'existing_asset_id' => $existingAssetId,
        );
        $this->db->table($this->requestTable)->where('id', $requestId)->update(array(
            'request_status' => 'processing',
            'approval_status' => 'approved',
            'fulfillment_status' => 'preparing_purchase_plan',
            'approved_at' => $now,
            'target_module' => 'asset_management',
            'target_reference_type' => 'digital_fulfillment',
            // Marks this shell as Finance acquisition — excluded from Staff Asset Requests inbox.
            'source_reference_type' => 'admin_advance_subscription',
            'meta_json' => $this->json($meta),
            'request_payload_json' => $this->json($payload),
            'updated_by_user_id' => $this->actorId($admin),
            'updated_at' => $now,
        ));
        $this->recordAssetManagementApproval(
            $requestId,
            (int) $row['brand_id'],
            $admin,
            'approved',
            'Admin advance subscription purchase — Finance approval first; register then assign later.',
            $now
        );

        $planInput = array_merge($input, array(
            'product_name' => $product,
            'digital_category' => $category,
            'plan_edition' => $planEdition,
            'seats' => $seats,
            'emails' => $accountEmails,
            'grid_ids' => '',
            'business_purpose' => $purpose,
            'finance_purpose' => $financePurpose,
            'existing_registration_id' => $existingRegistrationId,
            'existing_asset_id' => $existingAssetId,
        ));
        $this->saveDigitalPurchasePlan($requestId, $admin, $planInput);

        $sent = $this->requestFinanceApproval($requestId, $admin);
        return array(
            'id' => (int) ($sent['digital_finance_request_id'] ?? 0),
            'request_no' => (string) ($sent['digital_finance_request_no'] ?? ''),
            'asset_request' => $sent,
            'finance_request_id' => (int) ($sent['digital_finance_request_id'] ?? 0),
            'finance_request_no' => (string) ($sent['digital_finance_request_no'] ?? ''),
            'asset_request_no' => (string) ($sent['request_no'] ?? ''),
            'estimated_amount' => (float) ($input['estimated_amount'] ?? 0),
            'currency' => (string) ($input['currency'] ?? 'INR'),
        );
    }

    /** Identify received physical asset via QR/tag/asset ID and link to request. */
    public function identifyReceivedAsset($id, array $admin, $identity)
    {
        $row = $this->findForAdmin((int) $id, $admin);
        if (!$row) {
            throw new \RuntimeException('Asset request not found.');
        }
        if ((string) ($row['asset_type'] ?? '') !== 'physical') {
            throw new \RuntimeException('Asset identification applies to physical requests.');
        }
        $identity = trim((string) $identity);
        if ($identity === '') {
            throw new \InvalidArgumentException('Scan or enter an Asset ID / Tag ID.');
        }

        // Fetch from source API — registration is a separate gate.
        $lookup = (new AssetRegistryModel())->lookupPhysical((int) $row['brand_id'], $identity);
        $source = $lookup['source'];

        return $this->transactionResult(function () use ($row, $admin, $lookup, $source, $identity) {
            $now = date('Y-m-d H:i:s');
            $meta = $this->decode($row['meta_json'] ?? null);
            $meta['identified_asset_id'] = (string) ($source['asset_id'] ?? $identity);
            $meta['identified_asset'] = $source;
            $meta['identified_at'] = $now;
            $meta['identified_already_registered'] = !empty($lookup['already_registered']);

            $intended = $this->resolveIntendedAssignee($row);
            $fulfillment = !empty($lookup['already_registered']) ? 'awaiting_assignment' : 'awaiting_registration';

            $this->db->table($this->requestTable)->where('id', (int) $row['id'])->update(array(
                'fulfillment_status' => $fulfillment,
                'meta_json' => $this->json($meta),
                'updated_by_user_id' => $this->actorId($admin),
                'updated_at' => $now,
            ));

            $this->appendEvent(
                (int) $row['id'], (int) $row['brand_id'],
                'asset_request.asset_identified', 'Received asset identified',
                'Asset ' . ($source['asset_name'] ?? $source['asset_id']) . ' fetched from source API via QR/Tag.',
                (string) $row['request_status'], (string) $row['request_status'],
                'approved', 'approved',
                'asset_management', $this->actorId($admin),
                array(
                    'asset_id' => $source['asset_id'] ?? '',
                    'tag_id' => $source['tag_id'] ?? '',
                    'already_registered' => !empty($lookup['already_registered']),
                    'intended_assignee' => $intended,
                )
            );

            $out = $this->findForAdmin((int) $row['id'], $admin);
            $out['identified_asset'] = $source;
            $out['lookup'] = $lookup;
            $out['intended_assignee'] = $intended;
            return $out;
        });
    }

    /**
     * After AMS registration, link the registered asset to the originating ERP request.
     */
    public function markRegisteredAsset($id, array $admin, array $regInfo)
    {
        $row = $this->findForAdmin((int) $id, $admin);
        if (!$row) {
            throw new \RuntimeException('Asset request not found.');
        }

        return $this->transactionResult(function () use ($row, $admin, $regInfo) {
            $now = date('Y-m-d H:i:s');
            $meta = $this->decode($row['meta_json'] ?? null);
            $meta['registered_asset_id'] = (string) ($regInfo['display_asset_id'] ?? '');
            $meta['ams_registration_id'] = (int) ($regInfo['registration_id'] ?? 0);
            $meta['ams_registration_no'] = (string) ($regInfo['registration_no'] ?? '');
            $meta['awaiting_asset_registration'] = false;
            $meta['awaiting_assignment'] = true;
            $meta['route_label'] = 'Registered — awaiting assignment';

            $this->db->table($this->requestTable)->where('id', (int) $row['id'])->update(array(
                'fulfillment_status' => 'awaiting_assignment',
                'meta_json' => $this->json($meta),
                'updated_by_user_id' => $this->actorId($admin),
                'updated_at' => $now,
            ));

            $this->appendEvent(
                (int) $row['id'], (int) $row['brand_id'],
                'asset_request.ams_registered',
                'Asset registered in AMS',
                'Asset registered in AMS and is awaiting employee assignment.',
                (string) $row['request_status'], (string) $row['request_status'],
                'approved', 'approved',
                'asset_management', $this->actorId($admin),
                $regInfo
            );

            return $this->findForAdmin((int) $row['id'], $admin);
        });
    }

    /** Prefer intended assignees over requester when assigning. */
    protected function resolveIntendedAssignee(array $row)
    {
        $payload = $this->decode($row['request_payload_json'] ?? null);
        $requestFor = strtolower(trim((string) ($payload['request_for'] ?? 'myself')));
        $placement = $this->resolveAssignmentPlacement($row, $payload);

        if (in_array($requestFor, array('department', 'location'), true)) {
            return array_merge(array(
                'assignment_scope' => $requestFor,
                'user_id' => 0,
                'name' => 'N/A — ' . ucfirst($requestFor),
                'email' => '',
                'grid_id' => '',
            ), $placement);
        }

        $intended = array();
        $rawAssignees = $payload['intended_assignees'] ?? null;
        if (is_string($rawAssignees) && trim($rawAssignees) !== '') {
            $rawAssignees = $this->normalizeIntendedAssignees($rawAssignees);
        }
        if (!empty($rawAssignees) && is_array($rawAssignees)) {
            $first = $rawAssignees[0];
            if (is_array($first)) {
                $intended = $first;
            } elseif (is_string($first) && trim($first) !== '') {
                $intended = array('grid_id' => trim($first), 'name' => trim($first));
            }
        }
        if (!$intended && !empty($payload['intended_user']) && is_array($payload['intended_user'])) {
            $intended = $payload['intended_user'];
        }
        if (!$intended) {
            $requester = is_array($payload['requester'] ?? null) ? $payload['requester'] : array();
            $intended = array(
                'user_id' => (int) ($requester['user_id'] ?? $row['requested_by_user_id'] ?? 0),
                'name' => (string) ($requester['name'] ?? $row['requester_name'] ?? ''),
                'email' => (string) ($requester['email'] ?? $row['requester_email'] ?? ''),
                'grid_id' => (string) ($requester['grid_id'] ?? $requester['employee_code'] ?? $row['employee_code'] ?? ''),
            );
        }
        $intended['assignment_scope'] = 'employee';
        return array_merge($intended, $placement);
    }

    /**
     * Placement / custody fields captured on the original request (for assignment autofill).
     */
    protected function resolveAssignmentPlacement(array $row, array $payload = null)
    {
        if ($payload === null) {
            $payload = $this->decode($row['request_payload_json'] ?? null);
        }
        if (!is_array($payload)) {
            $payload = array();
        }
        $requester = is_array($payload['requester'] ?? null) ? $payload['requester'] : array();

        $department = trim((string) (
            $payload['shared_department']
            ?? $payload['department_name']
            ?? $row['department_name']
            ?? $requester['department_name']
            ?? ''
        ));
        $branch = trim((string) (
            $payload['shared_branch']
            ?? $payload['branch_name']
            ?? $row['branch_name']
            ?? $requester['branch_name']
            ?? ''
        ));
        $location = trim((string) (
            $payload['shared_location']
            ?? $payload['usage_location']
            ?? $row['usage_location']
            ?? ''
        ));
        $building = trim((string) ($payload['shared_building'] ?? ''));
        $floor = trim((string) ($payload['shared_floor'] ?? ''));
        $room = trim((string) ($payload['shared_room'] ?? ''));
        $fullAddress = trim((string) ($payload['shared_full_address'] ?? ''));
        $head = trim((string) (
            $payload['responsible_head_name']
            ?? $payload['department_head_name']
            ?? $payload['shared_responsible_head']
            ?? ''
        ));

        return array(
            'department' => $department,
            'branch' => $branch,
            'location' => $location,
            'building' => $building,
            'floor' => $floor,
            'room' => $room,
            'full_address' => $fullAddress,
            'responsible_head_name' => $head,
        );
    }

    /** Assign an available asset from Asset Tracking against an approved request. */
    public function assignAssetToRequest($id, array $admin, $assetIdentity, array $placementOverrides = array())
    {
        $row = $this->findForAdmin((int) $id, $admin);
        if (!$row) {
            throw new \RuntimeException('Asset request not found.');
        }
        if (!$this->hasAssetManagementApproval((int) $row['id'])) {
            throw new \RuntimeException('The request must be approved before assignment.');
        }

        $assetIdentity = trim((string) $assetIdentity);
        if ($assetIdentity === '') {
            throw new \InvalidArgumentException('Select an asset to assign.');
        }

        $intended = $this->resolveIntendedAssignee($row);
        $payload = $this->decode($row['request_payload_json'] ?? null);
        $placement = $this->resolveAssignmentPlacement($row, $payload);
        foreach (array('department', 'branch', 'location', 'building', 'floor', 'room', 'full_address', 'responsible_head_name') as $key) {
            $overrideKey = $key === 'department' ? 'department_name' : ($key === 'location' ? 'location_name' : $key);
            if (array_key_exists($overrideKey, $placementOverrides) && trim((string) $placementOverrides[$overrideKey]) !== '') {
                $placement[$key] = trim((string) $placementOverrides[$overrideKey]);
            } elseif (array_key_exists($key, $placementOverrides) && trim((string) $placementOverrides[$key]) !== '') {
                $placement[$key] = trim((string) $placementOverrides[$key]);
            }
        }
        if (!empty($placementOverrides['department_id'])) {
            $placement['department_id'] = (int) $placementOverrides['department_id'];
        }
        if (!empty($placementOverrides['responsible_head_user_id'])) {
            $placement['responsible_head_user_id'] = (int) $placementOverrides['responsible_head_user_id'];
        }
        if (!empty($placementOverrides['responsible_head_name'])) {
            $placement['responsible_head_name'] = trim((string) $placementOverrides['responsible_head_name']);
        }

        $scope = strtolower(trim((string) ($placementOverrides['assignment_scope'] ?? $intended['assignment_scope'] ?? 'employee')));
        if (!in_array($scope, array('employee', 'department', 'location'), true)) {
            $scope = 'employee';
        }

        $requester = is_array($payload['requester'] ?? null) ? $payload['requester'] : array();
        $assignee = array(
            'user_id' => (int) ($intended['user_id'] ?? $requester['user_id'] ?? $row['requested_by_user_id'] ?? 0),
            'name' => (string) ($intended['name'] ?? $requester['name'] ?? $row['requester_name'] ?? ''),
            'email' => (string) ($intended['email'] ?? $requester['email'] ?? $row['requester_email'] ?? ''),
            'grid_id' => (string) ($intended['grid_id'] ?? $intended['employee_code'] ?? $requester['grid_id'] ?? $row['employee_code'] ?? ''),
            'department' => (string) ($placement['department'] ?? ''),
            'designation' => (string) ($intended['designation'] ?? ''),
            'branch' => (string) ($placement['branch'] ?? ''),
            'assignment_scope' => $scope,
        );

        $details = array(
            'assignment_scope' => $scope,
            'department_id' => (int) ($placement['department_id'] ?? $placementOverrides['department_id'] ?? 0),
            'department_name' => (string) ($placement['department'] ?? ''),
            'branch' => (string) ($placement['branch'] ?? ''),
            'location_name' => (string) ($placement['location'] ?? ''),
            'building' => (string) ($placement['building'] ?? ''),
            'floor' => (string) ($placement['floor'] ?? ''),
            'room' => (string) ($placement['room'] ?? ''),
            'full_address' => (string) ($placement['full_address'] ?? ''),
            'responsible_head_name' => (string) ($placement['responsible_head_name'] ?? ''),
            'responsible_head_user_id' => (int) ($placement['responsible_head_user_id'] ?? $placementOverrides['responsible_head_user_id'] ?? 0),
            'erp_request_id' => (int) $row['id'],
            'erp_request_no' => (string) ($row['request_no'] ?? ''),
            'assignment_type' => $scope === 'employee' ? 'against_request' : 'department_shared',
        );

        if (in_array($scope, array('department', 'location'), true)) {
            if ((int) $details['responsible_head_user_id'] <= 0 || trim((string) $details['responsible_head_name']) === '') {
                throw new \InvalidArgumentException('Select the accountability person (department head / lead) before assigning to a department or location.');
            }
            // Shared department asset still records accountability person as the acting custodian.
            $assignee['user_id'] = (int) $details['responsible_head_user_id'];
            $assignee['name'] = (string) $details['responsible_head_name'];
            $assignee['assignment_scope'] = $scope;
        }

        if ($scope === 'employee') {
            // Resolve ERP user id when only grid/name/email was provided on the request.
            if ($assignee['user_id'] <= 0) {
                $employees = (new AssetManagementUserModel())->employees((int) $row['brand_id']);
                foreach ($employees as $candidate) {
                    $matchEmail = $assignee['email'] !== '' && strcasecmp((string) ($candidate['email'] ?? ''), $assignee['email']) === 0;
                    $matchGrid = $assignee['grid_id'] !== '' && (
                        strcasecmp((string) ($candidate['tag_uid'] ?? ''), $assignee['grid_id']) === 0
                        || strcasecmp((string) ($candidate['external_user_id'] ?? ''), $assignee['grid_id']) === 0
                        || strcasecmp((string) ($candidate['employee_code'] ?? ''), $assignee['grid_id']) === 0
                    );
                    $matchName = $assignee['name'] !== '' && strcasecmp((string) ($candidate['name'] ?? ''), $assignee['name']) === 0;
                    if ($matchEmail || $matchGrid || $matchName) {
                        $assignee['user_id'] = (int) $candidate['id'];
                        $assignee['name'] = (string) ($candidate['name'] ?? $assignee['name']);
                        $assignee['email'] = (string) ($candidate['email'] ?? $assignee['email']);
                        $assignee['grid_id'] = (string) ($candidate['tag_uid'] ?? $candidate['external_user_id'] ?? $assignee['grid_id']);
                        break;
                    }
                }
            }
            if ($assignee['user_id'] <= 0) {
                $assignee['user_id'] = (int) ($row['requested_by_user_id'] ?? 0);
            }
            if ($assignee['user_id'] <= 0 || trim($assignee['name']) === '') {
                throw new \RuntimeException('Unable to resolve the intended employee for this request. Use manual assignment or update the request intended assignee.');
            }
            $details['responsible_head_user_id'] = (int) $assignee['user_id'];
            $details['responsible_head_name'] = (string) $assignee['name'];
            if (empty($details['custodian_name'])) {
                $details['custodian_name'] = (string) $assignee['name'];
            }
        }

        // Do not nest ERP + AMS DB transactions — assignment writes AMS then ERP.
        $now = date('Y-m-d H:i:s');
        $fromAssignmentId = (int) ($placementOverrides['from_assignment_id'] ?? 0);
        $registry = new AssetRegistryModel();
        if ($fromAssignmentId > 0 && (string) ($row['asset_type'] ?? '') === 'digital') {
            $asset = $registry->transferDigitalSeat($admin, $assetIdentity, $fromAssignmentId, $assignee, $details);
        } else {
            $asset = $registry->createAssignment($admin, $assetIdentity, $assignee, $details);
        }

        $meta = $this->decode($row['meta_json'] ?? null);
        $meta['assigned_asset_id'] = (string) ($asset['asset_id'] ?? $assetIdentity);
        $meta['assigned_asset_name'] = (string) ($asset['asset_name'] ?? '');
        $meta['assigned_at'] = $now;
        $meta['assigned_by_user_id'] = $this->actorId($admin);
        $meta['assigned_to'] = $assignee;
        $meta['assignment_scope'] = $scope;

        $this->db->table($this->requestTable)->where('id', (int) $row['id'])->update(array(
            'request_status' => 'completed',
            'approval_status' => 'approved',
            'fulfillment_status' => 'fulfilled',
            'closed_at' => $now,
            'meta_json' => $this->json($meta),
            'updated_by_user_id' => $this->actorId($admin),
            'updated_at' => $now,
        ));

        $this->db->table($this->itemTable)->where('request_id', (int) $row['id'])->update(array(
            'item_status' => 'fulfilled',
            'line_status' => 'fulfilled',
            'issued_qty' => (float) ($row['quantity'] ?? 1),
            'updated_at' => $now,
        ));

        $this->appendEvent(
            (int) $row['id'], (int) $row['brand_id'],
            'asset_request.fulfilled', 'Asset assigned and request fulfilled',
            'Asset ' . ($asset['asset_name'] ?? $asset['asset_id'] ?? $assetIdentity) . ' was assigned (' . $scope . ')'
                . ($scope === 'employee' ? (' to ' . $assignee['name']) : (' — ' . ($details['department_name'] ?: $details['location_name'] ?: $scope))) . '.',
            (string) $row['request_status'], 'completed',
            'approved', 'approved',
            'asset_management', $this->actorId($admin),
            array('asset_id' => $asset['asset_id'] ?? $assetIdentity, 'asset_name' => $asset['asset_name'] ?? '', 'assignee' => $assignee, 'assignment_scope' => $scope)
        );

        return $this->findForAdmin((int) $row['id'], $admin);
    }

    /**
     * Close an approved asset request after custody was already moved via transfer.
     * Does not create a second assignment — only marks the request fulfilled.
     */
    public function fulfillAfterCustodyTransfer($id, array $admin, $assetIdentity, array $context = array())
    {
        $row = $this->findForAdmin((int) $id, $admin);
        if (!$row) {
            throw new \RuntimeException('Asset request not found.');
        }
        if (!$this->hasAssetManagementApproval((int) $row['id'])) {
            throw new \RuntimeException('The asset request must be approved before it can be fulfilled by transfer.');
        }

        $status = strtolower((string) ($row['request_status'] ?? ''));
        $fulfillment = strtolower((string) ($row['fulfillment_status'] ?? ''));
        if (in_array($status, array('completed', 'closed', 'cancelled', 'rejected'), true)
            || in_array($fulfillment, array('fulfilled', 'completed', 'assigned'), true)
        ) {
            return $this->findForAdmin((int) $row['id'], $admin);
        }

        $assetIdentity = trim((string) $assetIdentity);
        if ($assetIdentity === '') {
            throw new \InvalidArgumentException('Transferred asset id is required to fulfill the request.');
        }

        $toUserId = (int) ($context['to_employee_user_id'] ?? 0);
        $intended = $this->resolveIntendedAssignee($row);
        $intendedId = (int) ($intended['user_id'] ?? $row['requested_by_user_id'] ?? 0);
        if ($toUserId > 0 && $intendedId > 0 && $toUserId !== $intendedId) {
            throw new \RuntimeException(
                'Destination employee does not match the asset request assignee. Transfer to the requested person, or use Direct transfer without linking a request.'
            );
        }

        $now = date('Y-m-d H:i:s');
        $meta = $this->decode($row['meta_json'] ?? null);
        $meta['assigned_asset_id'] = $assetIdentity;
        $meta['assigned_asset_name'] = (string) ($context['asset_name'] ?? $row['asset_name'] ?? '');
        $meta['assigned_at'] = $now;
        $meta['assigned_by_user_id'] = $this->actorId($admin);
        $meta['fulfilled_via'] = 'custody_transfer';
        $meta['transfer_ticket_id'] = (int) ($context['ops_ticket_id'] ?? 0);
        $meta['transfer_ticket_no'] = (string) ($context['ops_ticket_no'] ?? '');
        $meta['assigned_to'] = array(
            'user_id' => $toUserId > 0 ? $toUserId : $intendedId,
            'name' => (string) ($context['to_employee_name'] ?? $intended['name'] ?? $row['requester_name'] ?? ''),
            'grid_id' => (string) ($context['to_employee_grid_id'] ?? $intended['grid_id'] ?? ''),
        );
        $meta['assignment_scope'] = 'employee';

        $this->db->table($this->requestTable)->where('id', (int) $row['id'])->update(array(
            'request_status' => 'completed',
            'approval_status' => 'approved',
            'fulfillment_status' => 'fulfilled',
            'closed_at' => $now,
            'meta_json' => $this->json($meta),
            'updated_by_user_id' => $this->actorId($admin),
            'updated_at' => $now,
        ));

        $this->db->table($this->itemTable)->where('request_id', (int) $row['id'])->update(array(
            'item_status' => 'fulfilled',
            'line_status' => 'fulfilled',
            'issued_qty' => (float) ($row['quantity'] ?? 1),
            'updated_at' => $now,
        ));

        $this->appendEvent(
            (int) $row['id'],
            (int) $row['brand_id'],
            'asset_request.fulfilled_by_transfer',
            'Asset request fulfilled by custody transfer',
            'Asset ' . $assetIdentity . ' was transferred to the requester and this request was closed.',
            (string) $row['request_status'],
            'completed',
            'approved',
            'approved',
            'asset_management',
            $this->actorId($admin),
            array(
                'asset_id' => $assetIdentity,
                'fulfilled_via' => 'custody_transfer',
                'ops_ticket_id' => (int) ($context['ops_ticket_id'] ?? 0),
                'ops_ticket_no' => (string) ($context['ops_ticket_no'] ?? ''),
            )
        );

        return $this->findForAdmin((int) $row['id'], $admin);
    }

    /** Dedicated Finance / Inventory tracking pages. */
    public function trackingList(array $user, $targetModule, array $filters = array())
    {
        $targetModule = $this->targetModule($targetModule);
        return $this->listForScope($user, $targetModule, $filters);
    }

    public function trackingSummary(array $user, $targetModule)
    {
        $targetModule = $this->targetModule($targetModule);
        $builder = $this->db->table($this->requestTable)
            ->where('brand_id', $this->brandId($user))
            ->where('source_module', 'asset_management')
            ->where('request_status !=', 'draft')
            ->where('status', 'active');

        if ($targetModule === 'procurement') {
            $builder->where('request_type', 'asset_request')
                ->where('approved_at IS NOT NULL', null, false)
                ->groupStart()
                ->where('fulfillment_status', 'procuring')
                ->orWhere('target_reference_type', 'ams_physical_procurement')
                ->orWhere('target_module', 'procurement')
                ->orWhere('target_module', 'inventory') // legacy inventory-routed rows
                ->groupEnd();
        } elseif ($targetModule === 'finance') {
            // Finance Requests page lists FIN-DIG rows only (not AMS parent shells).
            $builder->where('request_type', 'digital_finance_approval');
        } elseif ($targetModule === 'asset_management') {
            $builder->where('request_type', 'asset_request')
                ->where('approved_at IS NOT NULL', null, false)
                ->where('target_module', 'asset_management');
        } else {
            $builder->where('request_type', 'asset_request')
                ->where('approved_at IS NOT NULL', null, false)
                ->where('target_module', $targetModule);
        }

        return $this->trackingSummaryBuilder($builder);
    }

    public function findForTracking($id, array $user, $targetModule)
    {
        $targetModule = $this->targetModule($targetModule);
        $builder = $this->db->table($this->requestTable . ' r')
            ->select('r.*, i.id AS request_item_id, i.item_name, i.item_description, i.item_code, i.requested_qty, i.quantity, i.uom, i.item_type, i.item_status, i.line_status, i.line_payload_json, i.approved_qty, i.available_qty, i.reserved_qty, i.issued_qty, i.shortage_qty')
            ->join($this->itemTable . ' i', 'i.request_id=r.id AND i.line_no=1 AND i.status="active"', 'left')
            ->where('r.id', (int) $id)
            ->where('r.brand_id', $this->brandId($user))
            ->where('r.source_module', 'asset_management')
            ->where('r.status', 'active')
            ->where('r.request_status !=', 'draft');

        if ($targetModule === 'procurement') {
            $builder->where('r.request_type', 'asset_request')
                ->where('r.approved_at IS NOT NULL', null, false)
                ->groupStart()
                ->where('r.fulfillment_status', 'procuring')
                ->orWhere('r.target_reference_type', 'ams_physical_procurement')
                ->orWhere('r.target_module', 'procurement')
                ->orWhere('r.target_module', 'inventory') // legacy inventory-routed rows
                ->groupEnd();
        } elseif ($targetModule === 'finance') {
            // Allow FIN-DIG detail, and admin-advance AMS shells only when opened via Continue purchase.
            $builder->groupStart()
                ->where('r.request_type', 'digital_finance_approval')
                ->orGroupStart()
                    ->where('r.request_type', 'asset_request')
                    ->where('r.approved_at IS NOT NULL', null, false);
            $this->whereAdminAdvanceFinanceShell($builder, 'r');
            $builder->groupEnd()
            ->groupEnd();
        } else {
            $builder->where('r.request_type', 'asset_request')
                ->where('r.approved_at IS NOT NULL', null, false)
                ->where('r.target_module', $targetModule);
        }

        $row = $builder->get(1)->getRowArray();

        return $row ? $this->enrichRow($row, true) : null;
    }

    protected function listForScope(array $user, $targetModule, array $filters)
    {
        $page = max(1, (int) ($filters['page'] ?? 1));
        $limit = max(10, min(100, (int) ($filters['limit'] ?? 25)));
        $offset = ($page - 1) * $limit;

        if ($targetModule !== null && $this->targetModule($targetModule) === 'finance') {
            $base = $this->db->table($this->requestTable . ' r')
                ->select('r.*, i.id AS request_item_id, i.item_name, i.item_description, i.item_code, i.requested_qty, i.quantity, i.uom, i.item_type, i.item_status, i.line_status, i.line_payload_json, i.approved_qty, i.available_qty, i.reserved_qty, i.issued_qty, i.shortage_qty')
                ->join($this->itemTable . ' i', 'i.request_id=r.id AND i.line_no=1 AND i.status="active"', 'left')
                ->where('r.brand_id', $this->brandId($user))
                ->where('r.source_module', 'asset_management')
                ->where('r.status', 'active')
                ->where('r.request_status !=', 'draft')
                // One row per Finance request (FIN-DIG). AMS shells stay out of this list.
                ->where('r.request_type', 'digital_finance_approval');
            $this->applyDepartmentScope($base, $user);
            $this->applyFilters($base, $filters);
            $total = (int) $base->countAllResults(false);
            $rows = $base->orderBy('r.id', 'DESC')->limit($limit, $offset)->get()->getResultArray();

            return array(
                'rows' => $this->enrichRows($rows, false),
                'pagination' => array(
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total,
                    'pages' => max(1, (int) ceil($total / $limit))
                ),
                'summary' => $this->trackingSummary($user, 'finance')
            );
        }

        $base = $this->baseRequestBuilder()
            ->where('r.brand_id', $this->brandId($user))
            ->where('r.request_status !=', 'draft');

        // Asset Requests inbox = staff / TL requests only (never admin advance Finance shells)
        // Hide Team Lead queue + Team Lead rejections until/unless the lead forwards to Admin.
        if ($targetModule === null) {
            $this->excludeAdminAdvanceFinanceFromBuilder($base, 'r');
            $this->excludeLeadOnlyFromAdminBuilder($base, 'r');
        }

        $this->applyDepartmentScope($base, $user);

        if ($targetModule !== null) {
            $tm = $this->targetModule($targetModule);
            if ($tm === 'procurement') {
                // AMS-native procurement + legacy inventory-routed rows (remapped labels).
                $base->groupStart()
                    ->where('r.fulfillment_status', 'procuring')
                    ->orWhere('r.target_reference_type', 'ams_physical_procurement')
                    ->orWhere('r.target_module', 'procurement')
                    ->orWhere('r.target_module', 'inventory')
                    ->groupEnd();
            } else {
                $base->where('r.target_module', $tm);
            }
            $base->where('r.approved_at IS NOT NULL', null, false);
        }

        $this->applyFilters($base, $filters);
        $total = (int) $base->countAllResults(false);
        $rows = $base->orderBy('r.id', 'DESC')->limit($limit, $offset)->get()->getResultArray();

        return array(
            'rows' => $this->enrichRows($rows, false),
            'pagination' => array(
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'pages' => max(1, (int) ceil($total / $limit))
            ),
            'summary' => $targetModule === null
                ? $this->summaryForAdmin($user)
                : $this->trackingSummary($user, $targetModule)
        );
    }

    protected function baseRequestBuilder()
    {
        return $this->db->table($this->requestTable . ' r')
            ->select('r.*, i.id AS request_item_id, i.item_name, i.item_description, i.item_code, i.requested_qty, i.quantity, i.uom, i.item_type, i.item_status, i.line_status, i.line_payload_json, i.approved_qty, i.available_qty, i.reserved_qty, i.issued_qty, i.shortage_qty')
            ->join($this->itemTable . ' i', 'i.request_id=r.id AND i.line_no=1 AND i.status="active"', 'left')
            ->where('r.source_module', 'asset_management')
            ->where('r.request_type', 'asset_request')
            ->where('r.status', 'active');
    }

    /**
     * Admin advance Finance purchase shells are not staff Asset Requests.
     * They are fulfillment vehicles for FIN-DIG and belong under Finance Requests.
     */
    protected function isAdminAdvanceFinanceRequest(array $row)
    {
        if ((string) ($row['request_type'] ?? '') === 'digital_finance_approval') {
            $payload = is_array($row['request_payload'] ?? null)
                ? $row['request_payload']
                : $this->decode($row['request_payload_json'] ?? null);
            if (!empty($payload['admin_advance_purchase'])) {
                return true;
            }
            $linkedId = (int) ($payload['original_asset_request']['id'] ?? $row['source_reference_id'] ?? 0);
            $brandId = (int) ($row['brand_id'] ?? 0);
            if ($linkedId > 0 && $brandId > 0) {
                $parent = $this->findErpRequestRow($linkedId, $brandId);
                if ($parent) {
                    return $this->isAdminAdvanceFinanceRequest($parent);
                }
            }
            return false;
        }
        if ((string) ($row['source_reference_type'] ?? '') === 'admin_advance_subscription') {
            return true;
        }
        $meta = is_array($row['meta'] ?? null)
            ? $row['meta']
            : $this->decode($row['meta_json'] ?? null);
        if (!empty($meta['admin_direct_digital_finance'])) {
            return true;
        }
        $payload = is_array($row['request_payload'] ?? null)
            ? $row['request_payload']
            : $this->decode($row['request_payload_json'] ?? null);
        $routing = is_array($payload['routing'] ?? null) ? $payload['routing'] : array();
        return !empty($routing['admin_direct'])
            || (string) ($routing['requested_action'] ?? '') === 'admin_advance_subscription_purchase';
    }

    /** Exclude admin advance Finance purchase shells from staff Asset Request inboxes. */
    protected function excludeAdminAdvanceFinanceFromBuilder($builder, $alias = 'r')
    {
        $col = ($alias !== '' ? $alias . '.' : '') . 'source_reference_type';
        $metaCol = ($alias !== '' ? $alias . '.' : '') . 'meta_json';
        $payloadCol = ($alias !== '' ? $alias . '.' : '') . 'request_payload_json';
        $builder->groupStart()
            ->groupStart()
                ->where($col . ' IS NULL', null, false)
                ->orWhere($col . ' !=', 'admin_advance_subscription')
            ->groupEnd()
            ->groupStart()
                ->where($metaCol . ' IS NULL', null, false)
                ->orNotLike($metaCol, '"admin_direct_digital_finance":true')
            ->groupEnd()
            ->groupStart()
                ->where($payloadCol . ' IS NULL', null, false)
                ->orGroupStart()
                    ->notLike($payloadCol, '"admin_direct":true')
                    ->notLike($payloadCol, '"requested_action":"admin_advance_subscription_purchase"')
                ->groupEnd()
            ->groupEnd()
        ->groupEnd();
        return $builder;
    }

    protected function excludeAdminAdvanceFinanceFromTable($builder, $alias = '')
    {
        return $this->excludeAdminAdvanceFinanceFromBuilder($builder, $alias);
    }

    /** Match admin advance shells for Finance Requests tracking. */
    protected function whereAdminAdvanceFinanceShell($builder, $alias = 'r')
    {
        $col = ($alias !== '' ? $alias . '.' : '') . 'source_reference_type';
        $metaCol = ($alias !== '' ? $alias . '.' : '') . 'meta_json';
        $payloadCol = ($alias !== '' ? $alias . '.' : '') . 'request_payload_json';
        $builder->groupStart()
            ->where($col, 'admin_advance_subscription')
            ->orLike($metaCol, '"admin_direct_digital_finance":true')
            ->orLike($payloadCol, '"admin_direct":true')
            ->orLike($payloadCol, '"requested_action":"admin_advance_subscription_purchase"')
        ->groupEnd();
        return $builder;
    }

    protected function applyFilters($builder, array $filters)
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $status = trim((string) ($filters['status'] ?? ''));
        $assetType = trim((string) ($filters['asset_type'] ?? ''));
        $approval = trim((string) ($filters['approval_status'] ?? ''));

        if ($search !== '') {
            $builder->groupStart()
                ->like('r.request_no', $search)
                ->orLike('r.request_title', $search)
                ->orLike('i.item_name', $search)
                ->orLike('r.request_payload_json', $search)
                ->groupEnd();
        }
        if ($status !== '') {
            $builder->where('r.request_status', $status);
        }
        if ($approval !== '') {
            $builder->where('r.approval_status', $approval);
        }
        if (in_array($assetType, array('physical', 'digital'), true)) {
            $builder->where('r.request_category', $assetType . '_asset');
        }
    }

    protected function summaryBuilder($builder, $includeDraft)
    {
        $rows = $builder->select('request_status,approval_status,fulfillment_status,COUNT(*) AS total', false)
            ->groupBy(array('request_status', 'approval_status', 'fulfillment_status'))
            ->get()->getResultArray();

        $out = array(
            'total' => 0,
            'draft' => 0,
            'pending' => 0,
            'approved' => 0,
            'rejected' => 0,
            'cancelled' => 0,
            'fulfilled' => 0,
            'in_progress' => 0
        );

        foreach ($rows as $row) {
            $n = (int) $row['total'];
            $requestStatus = strtolower((string) $row['request_status']);
            $approvalStatus = strtolower((string) $row['approval_status']);
            $fulfillmentStatus = strtolower((string) $row['fulfillment_status']);
            $out['total'] += $n;
            if ($requestStatus === 'draft') $out['draft'] += $n;
            if ($approvalStatus === 'approved') $out['approved'] += $n;
            if ($approvalStatus === 'rejected' || $requestStatus === 'rejected') $out['rejected'] += $n;
            if ($requestStatus === 'cancelled') $out['cancelled'] += $n;
            if ($requestStatus === 'completed' || in_array($fulfillmentStatus, array('fulfilled', 'completed', 'issued', 'provisioned'), true)) $out['fulfilled'] += $n;
            if (in_array($approvalStatus, array('pending', 'pending_lead'), true) && !in_array($requestStatus, array('draft', 'cancelled', 'rejected'), true)) $out['pending'] += $n;
            if (!in_array($requestStatus, array('draft', 'submitted', 'cancelled', 'rejected', 'completed', 'closed'), true) || in_array($fulfillmentStatus, array('processing', 'in_progress', 'reserved', 'partially_fulfilled', 'awaiting_provisioning', 'pending_payment'), true)) $out['in_progress'] += $n;
        }

        if (!$includeDraft) {
            $out['total'] -= $out['draft'];
            $out['draft'] = 0;
        }

        return $out;
    }

    protected function trackingSummaryBuilder($builder)
    {
        $rows = $builder->select('request_status,approval_status,fulfillment_status,COUNT(*) AS total', false)
            ->groupBy(array('request_status', 'approval_status', 'fulfillment_status'))
            ->get()->getResultArray();

        $out = array('total' => 0, 'pending' => 0, 'approved' => 0, 'in_progress' => 0, 'completed' => 0, 'rejected' => 0);
        foreach ($rows as $row) {
            $n = (int) $row['total'];
            $rs = strtolower((string) $row['request_status']);
            $as = strtolower((string) $row['approval_status']);
            $fs = strtolower((string) $row['fulfillment_status']);
            $out['total'] += $n;
            if ($as === 'pending' && !in_array($rs, array('cancelled', 'rejected'), true)) $out['pending'] += $n;
            if ($as === 'approved') $out['approved'] += $n;
            if ($as === 'rejected' || $rs === 'rejected') $out['rejected'] += $n;
            if ($rs === 'completed' || in_array($fs, array('fulfilled', 'completed', 'issued', 'provisioned'), true)) $out['completed'] += $n;
            if (!in_array($rs, array('submitted', 'cancelled', 'rejected', 'completed', 'closed'), true) || in_array($fs, array('processing', 'in_progress', 'reserved', 'partially_fulfilled', 'awaiting_provisioning', 'pending_payment'), true)) $out['in_progress'] += $n;
        }
        return $out;
    }

    protected function insertRequest(array $user, array $data, $submitted)
    {
        return $this->transactionResult(function () use ($user, $data, $submitted) {
            $now = date('Y-m-d H:i:s');
            $requestRow = $this->requestRow($user, $data, $submitted, $now);
            $requestRow['request_no'] = 'TMP-AMS-' . str_replace('.', '', uniqid('', true));

            // Older AMS installations can have a smaller request-table shape.
            // Write only columns that are actually available instead of letting
            // optional reporting fields reject the complete staff request.
            $requestRow = $this->onlyErpColumns($this->requestTable, $requestRow);
            $inserted = $this->db->table($this->requestTable)->insert($requestRow);
            $id = (int) $this->db->insertID();

            // Some MySQL/CI driver combinations do not expose insertID even
            // after a successful insert. Resolve the row by its unique
            // provisional request number before treating the write as failed.
            if ($inserted && $id <= 0 && !empty($requestRow['request_no'])) {
                $created = $this->db->table($this->requestTable)
                    ->select('id')
                    ->where('request_no', (string) $requestRow['request_no'])
                    ->get(1)
                    ->getRowArray();
                $id = (int) ($created['id'] ?? 0);
            }

            if ($id <= 0) {
                $error = $this->db->error();
                $detail = is_array($error) ? trim((string) ($error['message'] ?? '')) : '';
                if ($detail !== '') {
                    log_message('error', 'AMS staff request insert failed: {message}', array('message' => $detail));
                }
                throw new \RuntimeException(
                    $detail !== ''
                        ? 'Unable to create the Asset Management request: ' . $detail
                        : 'Unable to create the Asset Management request.'
                );
            }

            $requestNo = 'AMS-AR-' . date('Ym') . '-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
            $contract = $this->requestContract($id, $requestNo, $user, $data, $submitted);
            $needsLead = $submitted && $this->requiresLeadGate($user);
            $approvalStatus = $needsLead ? 'pending_lead' : 'pending';
            $routeLabel = !$submitted
                ? 'Draft in Asset Management'
                : ($needsLead ? 'Awaiting Team Lead review' : 'Awaiting Asset Management approval');

            $requestUpdate = $this->onlyErpColumns($this->requestTable, array(
                'request_no' => $requestNo,
                'source_reference_id' => $id,
                'source_reference_no' => $requestNo,
                'request_payload_json' => $this->json($contract),
                'meta_json' => $this->json(array(
                    'schema_version' => 'asset_request.v2',
                    'created_from' => 'asset_management',
                    'asset_management_approval_status' => $submitted ? $approvalStatus : 'draft',
                    'intended_target_module' => (string) $data['target_module'],
                    'route_label' => $routeLabel,
                    'requires_lead_approval' => $needsLead,
                )),
                'updated_at' => $now
            ));
            $this->db->table($this->requestTable)->where('id', $id)->update($requestUpdate);

            $this->upsertItem($id, $this->brandId($user), $data, $contract, $now);
            $this->upsertModuleLinks($id, $this->brandId($user), $requestNo, $data, $contract, false, $now);

            $this->appendEvent(
                $id,
                $this->brandId($user),
                $submitted
                    ? ($needsLead ? 'asset_request.submitted_for_lead' : 'asset_request.submitted_for_approval')
                    : 'asset_request.draft_saved',
                $submitted
                    ? ($needsLead ? 'Asset request submitted for Team Lead review' : 'Asset request submitted for approval')
                    : 'Asset request draft saved',
                $submitted
                    ? ($needsLead
                        ? 'The request was submitted to the Team Lead for review before Asset Management admin/manager.'
                        : 'The request was submitted to Asset Management admin/manager for approval.')
                    : 'The requester saved a private draft.',
                null,
                $submitted ? 'submitted' : 'draft',
                null,
                $submitted ? $approvalStatus : 'pending',
                'asset_management',
                $this->actorId($user),
                array(
                    'current_target_module' => $submitted ? 'asset_management' : null,
                    'intended_target_module' => (string) $data['target_module'],
                    'awaiting_lead' => $needsLead,
                )
            );

            return $this->findOwned($id, $user);
        });
    }

    protected function updateDraft($id, array $user, array $data)
    {
        $row = $this->findOwned($id, $user);
        if (!$row) throw new \RuntimeException('Draft request not found.');
        if ((string) $row['request_status'] !== 'draft') throw new \RuntimeException('Only draft requests can be edited.');

        return $this->transactionResult(function () use ($id, $user, $data, $row) {
            $now = date('Y-m-d H:i:s');
            $contract = $this->requestContract($id, (string) $row['request_no'], $user, $data, false);
            $update = $this->requestRow($user, $data, false, $now);
            unset($update['created_at']);
            $update['request_payload_json'] = $this->json($contract);
            $update['source_reference_id'] = $id;
            $update['source_reference_no'] = (string) $row['request_no'];
            $update['updated_at'] = $now;

            $this->db->table($this->requestTable)->where('id', $id)->update($update);
            $this->upsertItem($id, $this->brandId($user), $data, $contract, $now);
            $this->upsertModuleLinks($id, $this->brandId($user), (string) $row['request_no'], $data, $contract, false, $now);

            $this->appendEvent($id, $this->brandId($user), 'asset_request.draft_saved', 'Asset request draft updated', 'The requester updated the private draft.', 'draft', 'draft', (string) $row['approval_status'], 'pending', 'asset_management', $this->actorId($user), array());

            return $this->findOwned($id, $user);
        });
    }

    protected function submitExistingDraft($id, array $user, array $data)
    {
        $row = $this->findOwned($id, $user);
        if (!$row) throw new \RuntimeException('Draft request not found.');
        if ((string) $row['request_status'] !== 'draft') throw new \RuntimeException('Only draft requests can be submitted.');

        return $this->transactionResult(function () use ($id, $user, $data, $row) {
            $now = date('Y-m-d H:i:s');
            $contract = $this->requestContract($id, (string) $row['request_no'], $user, $data, true);
            $update = $this->requestRow($user, $data, true, $now);
            unset($update['created_at']);
            $needsLead = $this->requiresLeadGate($user);
            $approvalStatus = $needsLead ? 'pending_lead' : 'pending';
            $update['request_payload_json'] = $this->json($contract);
            $update['source_reference_id'] = $id;
            $update['source_reference_no'] = (string) $row['request_no'];
            $update['meta_json'] = $this->json(array(
                'schema_version' => 'asset_request.v2',
                'created_from' => 'asset_management',
                'asset_management_approval_status' => $approvalStatus,
                'intended_target_module' => (string) $data['target_module'],
                'route_label' => $needsLead
                    ? 'Awaiting Team Lead review'
                    : 'Awaiting Asset Management approval',
                'requires_lead_approval' => $needsLead,
            ));
            $update['submitted_at'] = $now;
            $update['updated_at'] = $now;

            $this->db->table($this->requestTable)->where('id', $id)->update($update);
            $this->upsertItem($id, $this->brandId($user), $data, $contract, $now);
            $this->upsertModuleLinks($id, $this->brandId($user), (string) $row['request_no'], $data, $contract, false, $now);

            $this->appendEvent(
                $id,
                $this->brandId($user),
                $needsLead ? 'asset_request.submitted_for_lead' : 'asset_request.submitted_for_approval',
                $needsLead ? 'Asset request submitted for Team Lead review' : 'Asset request submitted for approval',
                $needsLead
                    ? 'The request was submitted to the Team Lead for review before Asset Management admin/manager.'
                    : 'The request was submitted to Asset Management admin/manager for approval.',
                'draft',
                'submitted',
                (string) $row['approval_status'],
                $approvalStatus,
                'asset_management',
                $this->actorId($user),
                array(
                    'current_target_module' => 'asset_management',
                    'intended_target_module' => (string) $data['target_module'],
                    'awaiting_lead' => $needsLead,
                )
            );

            return $this->findOwned($id, $user);
        });
    }

    protected function requestRow(array $user, array $data, $submitted, $now)
    {
        $type = (string) $data['asset_type'];
        // Submitted requests stay inside Asset Management until admin/manager approval.
        $target = $submitted ? 'asset_management' : null;
        $requestDescription = trim((string) $data['asset_details']);
        if ($requestDescription === '') $requestDescription = trim((string) $data['business_justification']);

        return array(
            'brand_id' => $this->brandId($user),
            // Live installs may still have NOT NULL branch/department columns.
            // Persist 0 when unset so STRICT_TRANS_TABLES inserts cannot fail.
            'branch_id' => (int) ($user['branch_id'] ?? 0),
            'department_id' => (int) ($user['department_id'] ?? 0),
            'request_title' => ($type === 'digital' ? 'Digital' : 'Physical') . ' asset request - ' . (string) $data['asset_name'],
            'request_description' => $requestDescription,
            'request_type' => 'asset_request',
            'request_category' => $type . '_asset',
            'source_module' => 'asset_management',
            'source_reference_type' => 'asset_request',
            'target_module' => $target,
            'target_reference_type' => $submitted ? 'asset_management_request_review' : null,
            'requested_by_user_id' => $this->actorId($user),
            'priority' => (string) $data['priority'],
            'request_status' => $submitted ? 'submitted' : 'draft',
            'approval_status' => ($submitted && $this->requiresLeadGate($user)) ? 'pending_lead' : 'pending',
            'fulfillment_status' => 'not_started',
            'required_date' => $data['required_by'],
            'needed_by_date' => $data['required_by'],
            'submitted_at' => $submitted ? $now : null,
            'approved_at' => null,
            'rejected_at' => null,
            'closed_at' => null,
            'cancelled_at' => null,
            'total_estimated_amount' => 0,
            'currency_code' => 'INR',
            'purpose' => (string) $data['business_justification'],
            'payment_status' => 'not_required',
            'status' => 'active',
            'created_by_user_id' => $this->actorId($user),
            'updated_by_user_id' => $this->actorId($user),
            // Compatibility / reporting columns kept on the local AMS request row.
            'requester_user_id' => $this->actorId($user),
            'requester_external_user_id' => (int) ($user['external_user_id'] ?? $user['id'] ?? 0),
            'requester_name' => $this->actorName($user),
            'requester_email' => (string) ($user['email'] ?? ''),
            'employee_code' => (string) ($user['employee_code'] ?? ''),
            'department_name' => (string) ($user['department_name'] ?? ''),
            'branch_name' => (string) ($user['branch_name'] ?? ''),
            'asset_type' => $type,
            'asset_category' => (string) $data['asset_category'],
            'asset_name' => (string) $data['asset_name'],
            'asset_details' => (string) $data['asset_details'],
            'quantity' => (int) $data['quantity'],
            'required_by' => $data['required_by'],
            'usage_location' => (string) $data['usage_location'],
            'digital_duration' => (string) $data['digital_duration'],
            'business_justification' => (string) $data['business_justification'],
            'created_at' => $now,
            'updated_at' => $now
        );
    }

    protected function requestContract($id, $requestNo, array $user, array $data, $submitted)
    {
        $type = (string) $data['asset_type'];
        $currentTarget = $submitted ? 'asset_management' : null;
        $intendedTarget = (string) $data['target_module'];
        $item = array(
            'line_no' => 1,
            'item_type' => $type . '_asset',
            'asset_nature' => $type,
            'category' => (string) $data['asset_category'],
            'item_code' => null,
            'item_name' => (string) $data['asset_name'],
            'description' => (string) $data['asset_details'],
            'requested_qty' => (int) $data['quantity'],
            'uom' => $type === 'digital' ? 'SEAT' : 'NOS'
        );
        if ($type === 'physical') {
            $item['usage_location'] = (string) $data['usage_location'];
            $item['specifications'] = (string) $data['asset_details'];
        } else {
            $item['duration'] = (string) $data['digital_duration'];
            $item['estimated_unit_price'] = null;
            $item['estimated_total'] = null;
            $item['currency_code'] = 'INR';
        }

        return array(
            'schema_version' => 'asset_request.v2',
            'request_id' => (int) $id,
            'request_no' => (string) $requestNo,
            'request_type' => 'asset_request',
            'request_category' => $type . '_asset',
            'request_title' => ($type === 'digital' ? 'Digital' : 'Physical') . ' asset request - ' . (string) $data['asset_name'],
            'request_description' => (string) $data['asset_details'],
            'source_module' => 'asset_management',
            'source_reference_type' => 'asset_request',
            'source_reference_id' => (int) $id,
            'source_reference_no' => (string) $requestNo,
            'target_module' => $currentTarget,
            'target_reference_type' => $submitted ? 'asset_management_request_review' : null,
            'intended_target_module' => $intendedTarget,
            'brand_id' => $this->brandId($user),
            'branch_id' => $this->nullableId($user['branch_id'] ?? 0),
            'department_id' => $this->nullableId($user['department_id'] ?? 0),
            'requested_by_user_id' => $this->actorId($user),
            'requester' => array(
                'user_id' => $this->actorId($user),
                'name' => $this->actorName($user),
                'email' => (string) ($user['email'] ?? ''),
                'employee_code' => (string) ($user['employee_code'] ?? ''),
                'department_id' => $this->nullableId($user['department_id'] ?? 0),
                'department_name' => (string) ($user['department_name'] ?? ''),
                'branch_id' => $this->nullableId($user['branch_id'] ?? 0),
                'branch_name' => (string) ($user['branch_name'] ?? '')
            ),
            'asset_type' => $type,
            'asset_category' => (string) $data['asset_category'],
            'asset_name' => (string) $data['asset_name'],
            'quantity' => (int) $data['quantity'],
            'priority' => (string) $data['priority'],
            'required_date' => $data['required_by'],
            'usage_location' => (string) $data['usage_location'],
            'digital_duration' => (string) $data['digital_duration'],
            'requirements' => (string) $data['asset_details'],
            'purpose' => (string) $data['business_justification'],
            'request_for' => (string) ($data['request_for'] ?? 'myself'),
            'intended_assignees' => is_array($data['intended_assignees'] ?? null)
                ? $data['intended_assignees']
                : $this->normalizeIntendedAssignees($data['intended_assignees'] ?? ''),
            'shared_department' => (string) ($data['shared_department'] ?? ''),
            'shared_location' => (string) ($data['shared_location'] ?? ''),
            'shared_building' => (string) ($data['shared_building'] ?? ''),
            'shared_floor' => (string) ($data['shared_floor'] ?? ''),
            'shared_room' => (string) ($data['shared_room'] ?? ''),
            'shared_full_address' => (string) ($data['shared_full_address'] ?? ''),
            'items' => array($item),
            'routing' => array(
                'source' => 'asset_management',
                'target' => $currentTarget,
                'intended_target' => $intendedTarget,
                'approval_gate' => 'asset_management_admin_manager',
                'requested_action' => $submitted ? 'review_and_decide' : 'draft_not_routed'
            )
        );
    }

    protected function upsertItem($requestId, $brandId, array $data, array $contract, $now)
    {
        $type = (string) $data['asset_type'];
        $linePayload = $contract['items'][0];
        $item = array(
            'request_id' => (int) $requestId,
            'brand_id' => (int) $brandId,
            'line_no' => 1,
            'item_source_module' => 'asset_management',
            'item_reference_type' => 'requested_asset',
            'item_reference_id' => null,
            'item_code' => null,
            'item_name' => (string) $data['asset_name'],
            'item_description' => (string) $data['asset_details'],
            'requested_qty' => (float) $data['quantity'],
            'approved_qty' => 0,
            'available_qty' => 0,
            'reserved_qty' => 0,
            'issued_qty' => 0,
            'shortage_qty' => 0,
            'estimated_unit_price' => 0,
            'estimated_total' => 0,
            'currency_code' => 'INR',
            'item_status' => 'pending',
            'item_snapshot_json' => $this->json($linePayload),
            'status' => 'active',
            'erp_request_id' => (int) $requestId,
            'item_type' => $type . '_asset',
            'quantity' => (float) $data['quantity'],
            'uom' => $type === 'digital' ? 'SEAT' : 'NOS',
            'line_status' => 'pending',
            'line_payload_json' => $this->json($linePayload),
            'updated_at' => $now
        );

        $existing = $this->db->table($this->itemTable)->select('id')->where('request_id', (int) $requestId)->where('line_no', 1)->where('status', 'active')->get(1)->getRowArray();
        $item = $this->onlyErpColumns($this->itemTable, $item);
        if ($existing) {
            $this->db->table($this->itemTable)->where('id', (int) $existing['id'])->update($item);
        } else {
            $item['created_at'] = $now;
            $this->db->table($this->itemTable)->insert($item);
        }
    }

    protected function upsertModuleLinks($requestId, $brandId, $requestNo, array $data, array $contract, $submitted, $now)
    {
        $this->upsertLink($requestId, $brandId, 'asset_management', 'asset_request', $requestId, $requestNo, 'source', $contract, $now);

        // Never expose a Finance/Inventory target link before Asset Management approval.
        $this->archiveTargetLinks((int) $requestId, $now);
    }

    protected function archiveTargetLinks($requestId, $now)
    {
        $this->db->table($this->linkTable)
            ->where('request_id', (int) $requestId)
            ->where('link_type', 'target')
            ->update(array('status' => 'archived', 'link_status' => 'inactive', 'updated_at' => $now));
    }

    protected function upsertLink($requestId, $brandId, $moduleKey, $referenceType, $referenceId, $referenceNo, $linkType, array $snapshot, $now)
    {
        $builder = $this->db->table($this->linkTable)
            ->where('request_id', (int) $requestId)
            ->where('module_key', (string) $moduleKey)
            ->where('reference_type', (string) $referenceType)
            ->where('link_type', (string) $linkType);
        $existing = $builder->get(1)->getRowArray();
        $data = array(
            'brand_id' => (int) $brandId,
            'reference_id' => $referenceId,
            'reference_no' => $referenceNo,
            'link_status' => 'active',
            'snapshot_json' => $this->json($snapshot),
            'status' => 'active',
            'updated_at' => $now
        );
        if ($existing) {
            $this->db->table($this->linkTable)->where('id', (int) $existing['id'])
                ->update($this->onlyErpColumns($this->linkTable, $data));
        } else {
            $data['request_id'] = (int) $requestId;
            $data['module_key'] = (string) $moduleKey;
            $data['reference_type'] = (string) $referenceType;
            $data['link_type'] = (string) $linkType;
            $data['created_at'] = $now;
            $this->db->table($this->linkTable)
                ->insert($this->onlyErpColumns($this->linkTable, $data));
        }
    }

    protected function appendEvent($requestId, $brandId, $eventKey, $title, $note, $oldRequestStatus, $newRequestStatus, $oldApprovalStatus, $newApprovalStatus, $module, $userId, array $payload)
    {
        // Request-event tables exist in both the canonical and older
        // compatibility shapes. Filter against the installed schema so an
        // optional legacy audit alias can never roll back the core request.
        $event = $this->onlyErpColumns($this->eventTable, array(
            'request_id' => (int) $requestId,
            'brand_id' => (int) $brandId,
            'event_key' => (string) $eventKey,
            'event_title' => (string) $title,
            'event_note' => (string) $note,
            'old_request_status' => $oldRequestStatus,
            'new_request_status' => $newRequestStatus,
            'old_approval_status' => $oldApprovalStatus,
            'new_approval_status' => $newApprovalStatus,
            'event_payload_json' => $this->json($payload),
            'created_by_module' => (string) $module,
            'created_by_user_id' => $userId > 0 ? (int) $userId : null,
            'status' => 'active',
            'created_at' => date('Y-m-d H:i:s'),
            'erp_request_id' => (int) $requestId,
            'event_type' => (string) $eventKey,
            'old_status' => $oldRequestStatus,
            'new_status' => $newRequestStatus,
            'actor_module' => (string) $module,
            'actor_user_id' => $userId > 0 ? (int) $userId : null
        ));
        $this->db->table($this->eventTable)->insert($event);
    }

    protected function normalizedData(array $user, array $payload, $submitted)
    {
        $type = strtolower(trim((string) ($payload['asset_type'] ?? 'physical')));
        if (!in_array($type, array('physical', 'digital'), true)) $type = 'physical';
        $quantity = max(1, min(1000, (int) ($payload['quantity'] ?? 1)));
        $priority = strtolower(trim((string) ($payload['priority'] ?? 'normal')));
        if (!in_array($priority, array('low', 'normal', 'high', 'urgent'), true)) $priority = 'normal';
        $requiredBy = trim((string) ($payload['required_by'] ?? ''));
        if ($requiredBy !== '' && !$this->isDate($requiredBy)) throw new \InvalidArgumentException('Required by date is invalid.');

        $requestFor = in_array(strtolower(trim((string) ($payload['request_for'] ?? 'myself'))), array(
            'myself', 'another_employee', 'team', 'department', 'location'
        ), true)
            ? strtolower(trim((string) ($payload['request_for'] ?? 'myself')))
            : 'myself';

        $assignees = $this->normalizeIntendedAssignees($payload['intended_assignees'] ?? '');
        if ($requestFor === 'myself' && count($assignees) < 1) {
            $grid = trim((string) (
                $user['employee_code']
                ?? $user['grid_id']
                ?? $user['tag_uid']
                ?? $user['external_user_id']
                ?? ''
            ));
            $assignees = array(array(
                'user_id' => (int) ($user['id'] ?? $user['user_id'] ?? 0),
                'name' => (string) ($user['full_name'] ?? $user['display_name'] ?? $user['name'] ?? ''),
                'email' => (string) ($user['email'] ?? ''),
                'grid_id' => $grid !== '' ? $grid : (string) ($user['id'] ?? ''),
            ));
        }

        return array(
            'asset_type' => $type,
            'asset_category' => $this->resolveCategory($payload),
            'asset_name' => $this->cleanText($payload['asset_name'] ?? '', 220),
            'asset_details' => $this->cleanLong($payload['asset_details'] ?? '', 10000),
            'quantity' => $quantity,
            'priority' => $priority,
            'required_by' => $requiredBy !== '' ? $requiredBy : null,
            'usage_location' => $type === 'physical' ? $this->cleanText($payload['usage_location'] ?? '', 220) : '',
            'digital_duration' => $type === 'digital' ? $this->cleanText($payload['digital_duration'] ?? '', 100) : '',
            'business_justification' => $this->cleanLong($payload['business_justification'] ?? '', 10000),
            'request_for' => $requestFor,
            'intended_assignees' => $assignees,
            'shared_department' => $this->cleanText(
                ($payload['shared_department'] ?? '') !== ''
                    ? $payload['shared_department']
                    : ($payload['department_name'] ?? $user['department_name'] ?? ''),
                160
            ),
            'shared_location' => $this->cleanText($payload['shared_location'] ?? '', 180),
            'shared_building' => $this->cleanText($payload['shared_building'] ?? '', 160),
            'shared_floor' => $this->cleanText($payload['shared_floor'] ?? '', 80),
            'shared_room' => $this->cleanText($payload['shared_room'] ?? '', 160),
            'shared_full_address' => $this->cleanText($payload['shared_full_address'] ?? '', 500),
            // Stay in AMS until availability / procurement / finance handoff after approval.
            'target_module' => 'asset_management'
        );
    }

    protected function resolveCategory(array $payload)
    {
        $category = trim((string) ($payload['asset_category'] ?? ''));
        if (strcasecmp($category, 'Other') === 0) {
            $other = trim((string) ($payload['asset_category_other'] ?? ''));
            if ($other !== '') {
                return $this->cleanText($other, 100);
            }
            // Fall back to "Other" — asset name carries the free-text detail.
            return 'Other';
        }
        return $this->cleanText($category, 100);
    }

    /** Parse intended assignees from comma string or array into list of grid_id maps. */
    protected function normalizeIntendedAssignees($raw)
    {
        if (is_array($raw)) {
            $out = array();
            foreach ($raw as $item) {
                if (is_array($item)) {
                    $grid = trim((string) ($item['grid_id'] ?? $item['employee_code'] ?? $item['code'] ?? ''));
                    if ($grid === '' && !empty($item['name'])) {
                        $grid = trim((string) $item['name']);
                    }
                    if ($grid === '') {
                        continue;
                    }
                    $out[] = array(
                        'grid_id' => $grid,
                        'name' => trim((string) ($item['name'] ?? $grid)),
                        'email' => trim((string) ($item['email'] ?? '')),
                        'user_id' => (int) ($item['user_id'] ?? 0),
                        'department' => trim((string) ($item['department'] ?? '')),
                    );
                } else {
                    $grid = trim((string) $item);
                    if ($grid !== '') {
                        $out[] = array('grid_id' => $grid, 'name' => $grid);
                    }
                }
            }
            return $out;
        }

        $text = trim((string) $raw);
        if ($text === '') {
            return array();
        }
        // Allow JSON array string
        if ($text[0] === '[') {
            $decoded = json_decode($text, true);
            if (is_array($decoded)) {
                return $this->normalizeIntendedAssignees($decoded);
            }
        }
        $parts = preg_split('/[,;\n]+/', $text);
        $out = array();
        foreach ($parts as $part) {
            $grid = trim((string) $part);
            if ($grid !== '') {
                $out[] = array('grid_id' => $grid, 'name' => $grid);
            }
        }
        return $out;
    }

    protected function validateSubmission(array $payload)
    {
        $type = strtolower(trim((string) ($payload['asset_type'] ?? '')));
        if (!in_array($type, array('physical', 'digital'), true)) throw new \InvalidArgumentException('Select an asset nature.');
        if (trim((string) ($payload['asset_category'] ?? '')) === '') throw new \InvalidArgumentException('Asset category is required.');
        if (trim((string) ($payload['asset_name'] ?? '')) === '') throw new \InvalidArgumentException('Asset / product name is required.');
        if ((int) ($payload['quantity'] ?? 0) < 1) throw new \InvalidArgumentException('Quantity / seats must be at least 1.');
        if (trim((string) ($payload['business_justification'] ?? '')) === '') throw new \InvalidArgumentException('Business justification is required.');
        if (trim((string) ($payload['asset_name'] ?? '')) === '') throw new \InvalidArgumentException('Asset / product name is required.');

        $category = trim((string) ($payload['asset_category'] ?? ''));
        if (strcasecmp($category, 'Other') === 0) {
            $other = trim((string) ($payload['asset_category_other'] ?? ''));
            $assetName = trim((string) ($payload['asset_name'] ?? ''));
            if ($other === '' && $assetName === '') {
                throw new \InvalidArgumentException('For Other, type a category and/or the asset name.');
            }
        }

        $requestFor = strtolower(trim((string) ($payload['request_for'] ?? 'myself')));
        if (in_array($requestFor, array('another_employee', 'team'), true)) {
            $assignees = $this->normalizeIntendedAssignees($payload['intended_assignees'] ?? '');
            if (count($assignees) < 1) {
                throw new \InvalidArgumentException('Enter the intended assignee Grid ID.');
            }
            if ($requestFor === 'team' && count($assignees) < 2) {
                throw new \InvalidArgumentException('Team requests need at least two intended assignee Grid IDs.');
            }
        }
        if (in_array($requestFor, array('department', 'location'), true)) {
            $hasOffice = trim((string) ($payload['shared_building'] ?? '')) !== ''
                || trim((string) ($payload['shared_floor'] ?? '')) !== ''
                || trim((string) ($payload['shared_full_address'] ?? '')) !== ''
                || trim((string) ($payload['shared_department'] ?? $payload['department_name'] ?? '')) !== '';
            if (!$hasOffice) {
                throw new \InvalidArgumentException('Enter building, floor, or full office address for shared-use requests.');
            }
        }
    }

    protected function enrichRows(array $rows, $detail)
    {
        $out = array();
        foreach ($rows as $row) $out[] = $this->enrichRow($row, $detail);
        return $out;
    }

    protected function enrichRow(array $row, $detail)
    {
        $payload = $this->decode($row['request_payload_json'] ?? null);
        $line = $this->decode($row['line_payload_json'] ?? null);
        $requester = is_array($payload['requester'] ?? null) ? $payload['requester'] : array();
        $assetType = strpos((string) ($row['request_category'] ?? ''), 'digital') !== false ? 'digital' : 'physical';
        if (!empty($payload['asset_type'])) $assetType = (string) $payload['asset_type'];

        $row['status'] = (string) ($row['request_status'] ?? 'draft');
        $row['asset_type'] = $assetType;
        $row['asset_category'] = (string) ($payload['asset_category'] ?? $payload['digital_purchase_plan']['digital_category'] ?? $line['category'] ?? '');
        $row['asset_name'] = (string) ($row['item_name'] ?? $payload['asset_name'] ?? $payload['digital_asset_name'] ?? ($payload['digital_purchase_plan']['product_name'] ?? ''));
        $row['asset_details'] = (string) ($payload['requirements'] ?? $payload['specifications'] ?? ($payload['digital_purchase_plan']['specifications'] ?? '') ?: ($row['item_description'] ?? ''));
        $row['quantity'] = (float) (($row['quantity'] ?? 0) ?: ($row['requested_qty'] ?? ($payload['seats'] ?? ($payload['digital_purchase_plan']['seats'] ?? 1))));
        if ((int) $row['quantity'] == $row['quantity']) $row['quantity'] = (int) $row['quantity'];
        $row['required_by'] = $row['required_date'] ?? $row['needed_by_date'] ?? null;
        $row['usage_location'] = (string) ($payload['usage_location'] ?? $line['usage_location'] ?? '');
        $row['digital_duration'] = (string) ($payload['digital_duration'] ?? $payload['duration'] ?? ($payload['digital_purchase_plan']['duration'] ?? '') ?: ($line['duration'] ?? ''));
        $row['business_justification'] = (string) ($payload['purpose'] ?? $payload['business_purpose'] ?? ($payload['digital_purchase_plan']['business_purpose'] ?? '') ?: ($row['purpose'] ?? ''));
        $row['requester_name'] = (string) ($requester['name'] ?? $this->userDisplayName((int) ($row['requested_by_user_id'] ?? 0)));
        $row['requester_email'] = (string) ($requester['email'] ?? '');
        $row['employee_code'] = (string) ($requester['employee_code'] ?? '');
        $row['department_name'] = (string) ($requester['department_name'] ?? '');
        $row['branch_name'] = (string) ($requester['branch_name'] ?? '');
        if ((string) ($row['request_type'] ?? '') === 'digital_finance_approval') {
            $assetType = 'digital';
            $row['asset_type'] = 'digital';
            $orig = is_array($payload['original_asset_request'] ?? null) ? $payload['original_asset_request'] : array();
            $plan = is_array($payload['digital_purchase_plan'] ?? null) ? $payload['digital_purchase_plan'] : array();
            if ($row['asset_name'] === '') {
                $row['asset_name'] = (string) ($payload['digital_asset_name'] ?? $plan['product_name'] ?? '');
            }
            if ($row['asset_category'] === '') {
                $row['asset_category'] = (string) ($plan['digital_category'] ?? '');
            }
            if (!empty($orig['requester_name'])) {
                $row['requester_name'] = (string) $orig['requester_name'];
            }
            if (!empty($orig['department_name']) || !empty($payload['department']) || !empty($plan['department'])) {
                $row['department_name'] = (string) ($orig['department_name'] ?? $payload['department'] ?? $plan['department'] ?? '');
            }
            $row['digital_finance_request_id'] = (int) ($row['id'] ?? 0);
            $row['digital_finance_request_no'] = (string) ($row['request_no'] ?? '');
            $row['linked_asset_request_no'] = (string) ($orig['request_no'] ?? $row['source_reference_no'] ?? '');
            $row['linked_asset_request_id'] = (int) ($orig['id'] ?? $row['source_reference_id'] ?? 0);
            $row['is_admin_advance_finance'] = $this->isAdminAdvanceFinanceRequest($row);
            $row['manage_asset_request_id'] = (int) ($row['linked_asset_request_id'] ?? 0);
            // FIN-DIG is created only after AMS has already approved / initiated the handoff.
            $row['asset_management_approval_status'] = 'approved';
            $row['_fin_dig_ams_approved'] = true;
            if (empty($row['digital_purchase_plan']) && !empty($plan)) {
                // Will be overwritten below from meta; seed from payload for FIN-DIG rows.
            }
        }
        $row['request_for'] = (string) ($payload['request_for'] ?? 'myself');
        $row['intended_assignee'] = $this->resolveIntendedAssignee($row);
        $row['intended_assignees'] = is_array($payload['intended_assignees'] ?? null)
            ? $payload['intended_assignees']
            : $this->normalizeIntendedAssignees($payload['intended_assignees'] ?? '');
        $meta = $this->decode($row['meta_json'] ?? null);
        $intendedTarget = (string) ($payload['intended_target_module'] ?? $meta['intended_target_module'] ?? ($assetType === 'physical' ? 'procurement' : 'finance'));
        if ($assetType === 'physical' && $intendedTarget === 'inventory') {
            // Prefer procurement for new physical fulfillment; legacy inventory-routed rows keep inventory target.
            $currentTarget = strtolower((string) ($row['target_module'] ?? ''));
            if ($currentTarget !== 'inventory') {
                $intendedTarget = 'procurement';
            }
        }
        $isFinDig = (string) ($row['request_type'] ?? '') === 'digital_finance_approval';
        $amsApproved = !empty($row['_fin_dig_ams_approved']) || $this->hasAssetManagementApproval((int) $row['id']);
        $requestState = strtolower((string) ($row['request_status'] ?? ''));
        $approvalState = strtolower((string) ($row['approval_status'] ?? ''));
        if ($isFinDig || $amsApproved) {
            $row['asset_management_approval_status'] = 'approved';
            $amsApproved = true;
        } elseif ($requestState === 'rejected' || $approvalState === 'rejected') {
            $row['asset_management_approval_status'] = 'rejected';
        } elseif ($requestState === 'cancelled' || $approvalState === 'cancelled') {
            $row['asset_management_approval_status'] = 'cancelled';
        } elseif ($approvalState === 'pending_lead') {
            $row['asset_management_approval_status'] = 'pending_lead';
        } else {
            $row['asset_management_approval_status'] = 'pending';
        }
        $row['inventory_status'] = $assetType === 'physical' ? $this->resolveInventoryStatus($row) : '';
        $metaDecoded = $this->decode($row['meta_json'] ?? null);
        $row['digital_purchase_plan'] = is_array($metaDecoded['digital_purchase_plan'] ?? null)
            ? $metaDecoded['digital_purchase_plan']
            : (is_array($payload['digital_purchase_plan'] ?? null) ? $payload['digital_purchase_plan'] : array());
        $row['digital_purchase'] = is_array($metaDecoded['digital_purchase'] ?? null)
            ? $metaDecoded['digital_purchase']
            : (is_array($payload['digital_payment'] ?? null) ? $payload['digital_payment'] : array());
        $fulfillmentStatus = strtolower((string) ($row['fulfillment_status'] ?? 'not_started'));
        $targetModule = strtolower((string) ($row['target_module'] ?? ''));
        $row['finance_status'] = (string) ($metaDecoded['finance_status'] ?? 'not_sent');
        $row['digital_finance_request_id'] = (int) ($metaDecoded['digital_finance_request_id'] ?? ($row['digital_finance_request_id'] ?? 0));
        $row['digital_finance_request_no'] = (string) ($metaDecoded['digital_finance_request_no'] ?? ($row['digital_finance_request_no'] ?? ''));
        $row['digital_finance_local'] = !empty($metaDecoded['digital_finance_local']);
        $financeCap = AmsModuleCapabilities::financeCapability(
            (int) ($row['brand_id'] ?? 0),
            (int) ($row['branch_id'] ?? 0)
        );
        $row['finance_capability'] = (string) ($financeCap['state'] ?? 'unknown');
        $row['has_finance'] = !empty($financeCap['available']);
        $row['finance_unknown'] = !empty($financeCap['unknown']);
        $row['ams_fallback_ok'] = !empty($financeCap['ams_fallback_ok']);
        $row['rejection_reason'] = (string) ($metaDecoded['rejection_reason'] ?? '');
        $row['staff_fulfillment_message'] = (string) ($metaDecoded['staff_fulfillment_message'] ?? '');
        $row['fulfillment_internal_status'] = $fulfillmentStatus;
        if (!$isFinDig) {
            $row['is_admin_advance_finance'] = $this->isAdminAdvanceFinanceRequest($row);
        }
        $row['hide_from_asset_requests'] = !empty($row['is_admin_advance_finance'])
            && (string) ($row['request_type'] ?? '') === 'asset_request';
        unset($row['_fin_dig_ams_approved']);

        // Requester-facing status: approval and fulfillment are independent.
        if ($requestState === 'draft' || in_array($requestState, array('rejected', 'cancelled', 'completed', 'closed'), true)) {
            $row['display_status'] = $requestState;
        } elseif ($amsApproved) {
            $row['display_status'] = $assetType === 'digital'
                ? $this->staffDigitalFulfillmentLabel($fulfillmentStatus)
                : $this->fulfillmentDisplayStatus($row, $assetType, $fulfillmentStatus, array());
        } else {
            $row['display_status'] = $requestState !== '' ? $requestState : 'submitted';
        }

        $row['approval_display_status'] = $row['asset_management_approval_status'];
        if ($amsApproved && $assetType === 'digital') {
            $row['fulfillment_display_status'] = $this->staffDigitalFulfillmentLabel($fulfillmentStatus);
            if ($row['fulfillment_display_status'] === 'not_available_right_now' && $row['staff_fulfillment_message'] === '') {
                $row['staff_fulfillment_message'] = 'Unable to Fulfil / Finance Rejected. The requested digital asset cannot be acquired at this time.';
            }
        } else {
            $row['fulfillment_display_status'] = $amsApproved
                ? $this->fulfillmentDisplayStatus($row, $assetType, $fulfillmentStatus, array())
                : 'not_started';
        }

        // Soft-disabled for new work (no new inventory targets). Legacy sent inventory rows only.
        $row['can_mark_received'] = $assetType === 'physical'
            && $amsApproved
            && $targetModule === 'inventory'
            && (string) $row['inventory_status'] === 'sent';

        $isFulfilled = in_array($fulfillmentStatus, array('fulfilled', 'completed', 'assigned'), true)
            || $requestState === 'completed';

        // Admin advance: continue purchase against the AMS shell (self or linked parent of FIN-DIG).
        if ((string) ($row['request_type'] ?? '') === 'asset_request' && !empty($row['is_admin_advance_finance'])) {
            $row['manage_asset_request_id'] = (int) ($row['id'] ?? 0);
            $row['can_continue_purchase_from_finance'] = !$isFulfilled && $row['manage_asset_request_id'] > 0;
        } elseif ((string) ($row['request_type'] ?? '') === 'digital_finance_approval') {
            $row['manage_asset_request_id'] = (int) ($row['manage_asset_request_id'] ?? $row['linked_asset_request_id'] ?? 0);
            $row['can_continue_purchase_from_finance'] = !empty($row['is_admin_advance_finance'])
                && (int) ($row['manage_asset_request_id'] ?? 0) > 0;
        } else {
            $row['manage_asset_request_id'] = (int) ($row['manage_asset_request_id'] ?? 0);
            $row['can_continue_purchase_from_finance'] = false;
        }
        $row['can_identify_asset'] = $amsApproved && $assetType === 'physical' && !$isFulfilled
            && in_array($fulfillmentStatus, array(
                'received',
                'awaiting_registration',
                'awaiting_asset_identification',
                'awaiting_assignment',
            ), true);

        $row['can_register_asset'] = $amsApproved && !$isFulfilled
            && in_array($fulfillmentStatus, array('awaiting_registration', 'received', 'purchased'), true);

        $row['can_assign_received'] = $amsApproved && !$isFulfilled
            && (
                in_array($fulfillmentStatus, array('awaiting_assignment', 'registered', 'available'), true)
                || (!empty($metaDecoded['registered_asset_id']) && in_array($fulfillmentStatus, array('awaiting_assignment', 'registered'), true))
            );

        // Digital: check seats → assign/transfer OR create linked Finance request → pay → register → assign.
        $hasPlan = !empty($row['digital_purchase_plan']['product_name']);
        $hasFinanceRequest = (int) ($row['digital_finance_request_id'] ?? 0) > 0
            || !empty($metaDecoded['digital_finance_request_id'])
            || (!empty($metaDecoded['digital_finance_local']) && !empty($metaDecoded['digital_finance_request_no']));
        $financeStatusNorm = strtolower((string) ($row['finance_status'] ?? ''));

        $row['can_save_purchase_plan'] = $amsApproved && $assetType === 'digital' && !$isFulfilled
            && !$hasFinanceRequest
            && in_array($fulfillmentStatus, array(
                'preparing_purchase_plan', 'not_available', 'purchase_plan_required', 'transfer_available', 'acquiring',
            ), true);

        $row['can_request_finance'] = $amsApproved && $assetType === 'digital' && !$isFulfilled
            && $hasPlan
            && !$hasFinanceRequest
            && in_array($fulfillmentStatus, array(
                'preparing_purchase_plan', 'not_available', 'purchase_plan_required', 'transfer_available', 'acquiring',
            ), true);

        $financeApproved = in_array($financeStatusNorm, array('approved', 'budget_approved', 'finance_approved'), true)
            || in_array($fulfillmentStatus, array('finance_approved', 'purchase_pending'), true);

        // Confirm Finance only when AMS fallback is allowed (Finance unavailable). Never when available/unknown.
        $row['can_confirm_finance'] = $amsApproved && $assetType === 'digital' && !$isFulfilled
            && $hasFinanceRequest
            && in_array($fulfillmentStatus, array('waiting_for_finance'), true)
            && !$financeApproved
            && !empty($financeCap['ams_fallback_ok']);

        // ERP sync only when a real Finance request exists.
        $row['can_sync_finance'] = $amsApproved && $assetType === 'digital' && !$isFulfilled
            && $hasFinanceRequest
            && empty($row['digital_finance_local'])
            && (int) ($row['digital_finance_request_id'] ?? 0) > 0
            && in_array($fulfillmentStatus, array('waiting_for_finance', 'finance_approved', 'purchase_pending', 'payment_recorded'), true);

        $row['can_record_purchase'] = $amsApproved && $assetType === 'digital' && !$isFulfilled
            && $financeApproved
            && in_array($fulfillmentStatus, array('finance_approved', 'purchase_pending'), true);

        $row['can_send_payment_to_finance'] = $amsApproved && $assetType === 'digital' && !$isFulfilled
            && $fulfillmentStatus === 'payment_recorded'
            && !empty($metaDecoded['digital_purchase']);

        $availability = $this->availabilityFromRow($row);
        $row['availability'] = $availability;

        $row['can_check_availability'] = $amsApproved && $assetType === 'digital' && !$isFulfilled
            && !$hasFinanceRequest
            && !in_array($fulfillmentStatus, array(
                'fulfilled', 'waiting_for_finance', 'finance_approved', 'purchase_pending',
                'payment_recorded', 'awaiting_registration', 'finance_rejected', 'not_available',
            ), true);

        if ($amsApproved && $assetType === 'physical' && !$isFulfilled) {
            $row['can_check_availability'] = $targetModule === 'asset_management'
                && !in_array($fulfillmentStatus, array('fulfilled', 'procurement_in_progress'), true);
        }

        $row['can_start_procurement'] = $amsApproved && $assetType === 'physical' && !$isFulfilled
            && in_array($fulfillmentStatus, array('procurement_required', 'not_available', 'checking_availability'), true)
            && $targetModule === 'asset_management';

        $row['can_open_registration'] = $amsApproved && $assetType === 'physical' && !$isFulfilled
            && in_array($fulfillmentStatus, array('procurement_required', 'procuring', 'awaiting_registration', 'not_available'), true);

        $row['can_assign_available'] = $amsApproved && !$isFulfilled
            && $fulfillmentStatus === 'available'
            && !empty($availability['has_availability']);

        $row['can_transfer_digital'] = $amsApproved && $assetType === 'digital' && !$isFulfilled
            && !$hasFinanceRequest
            && ($fulfillmentStatus === 'transfer_available' || !empty($availability['has_transferable']));

        $row['can_request_inventory'] = false;
        $row['can_assign_asset'] = $row['can_assign_received'] || $row['can_assign_available'] || $row['can_transfer_digital'];
        // Approved, still-open requests can jump to Asset Assignment with this row pre-selected.
        $row['can_open_assignment'] = $amsApproved && !$isFulfilled
            && !in_array($requestState, array('cancelled', 'rejected', 'completed', 'closed'), true);

        // Digital registration only after payment details were sent to Finance.
        if ($assetType === 'digital' && $amsApproved && !$isFulfilled
            && in_array($fulfillmentStatus, array('awaiting_registration', 'purchased'), true)
        ) {
            $row['can_register_asset'] = true;
        }

        $row['intended_target_module'] = $intendedTarget;
        if (strtolower((string) ($row['request_status'] ?? '')) === 'draft') {
            $row['route_label'] = 'Draft — not routed';
        } elseif ($approvalState === 'pending_lead') {
            $row['route_label'] = !empty($metaDecoded['route_label'])
                ? (string) $metaDecoded['route_label']
                : 'Awaiting Team Lead review';
        } elseif (!$amsApproved) {
            $row['route_label'] = !empty($metaDecoded['route_label'])
                ? (string) $metaDecoded['route_label']
                : 'Awaiting Asset Management approval';
        } elseif ($assetType === 'digital' && $hasFinanceRequest) {
            $row['route_label'] = !empty($metaDecoded['route_label'])
                ? (string) $metaDecoded['route_label']
                : ('Linked Finance request ' . ($row['digital_finance_request_no'] ?: ''));
        } elseif ($targetModule === 'procurement') {
            $row['route_label'] = 'Asset Management → Procurement';
        } elseif ($targetModule === 'inventory') {
            // Legacy inventory rows: procurement/fulfillment vocabulary only (no Inventory UI labels).
            $invStatus = (string) ($row['inventory_status'] ?? '');
            $row['route_label'] = $invStatus === 'sent'
                ? 'Awaiting fulfillment'
                : 'Asset Management → Procurement';
        } elseif ($targetModule === 'finance') {
            $row['route_label'] = 'Asset Management → Finance';
        } elseif ($targetModule === 'asset_management') {
            $row['route_label'] = !empty($metaDecoded['route_label'])
                ? (string) $metaDecoded['route_label']
                : 'Approved — check availability';
        } elseif (!empty($metaDecoded['route_label'])) {
            $storedRoute = (string) $metaDecoded['route_label'];
            if (stripos($storedRoute, 'Inventory') !== false) {
                $storedRoute = str_ireplace(
                    array('Asset Management → Inventory', 'Inventory'),
                    array('Asset Management → Procurement', 'Procurement'),
                    $storedRoute
                );
            }
            $row['route_label'] = $storedRoute;
        } elseif ($assetType === 'digital') {
            $row['route_label'] = $hasPlan ? 'Finance request draft ready — send to Finance' : 'Approved — Acquiring (check existing seats first)';
        } else {
            $row['route_label'] = 'Approved — check availability';
        }
        $row['can_cancel'] = !$amsApproved
            && !in_array(strtolower((string) ($row['request_status'] ?? '')), array('cancelled', 'rejected', 'completed', 'closed'), true);
        $leadRejected = !empty($metaDecoded['lead_rejected_at']);
        $needsLeadBeforeAdmin = !empty($metaDecoded['requires_lead_approval']) && empty($metaDecoded['lead_approved_at']);
        $row['can_admin_review'] = !$amsApproved
            && !$leadRejected
            && !$needsLeadBeforeAdmin
            && strtolower((string) ($row['approval_status'] ?? '')) !== 'pending_lead'
            && in_array(strtolower((string) ($row['request_status'] ?? '')), array('submitted', 'under_review', 'processing'), true);
        $row['awaiting_lead'] = strtolower((string) ($row['approval_status'] ?? '')) === 'pending_lead';
        $row['can_lead_review'] = !empty($row['awaiting_lead']);

        if ($detail) {
            $row['request_payload'] = $payload;
            $row['meta'] = $metaDecoded;
            $row['events'] = $this->eventsForRequest((int) $row['id']);
            $row['module_links'] = $this->linksForRequest((int) $row['id']);
            if (!empty($metaDecoded['identified_asset']) && is_array($metaDecoded['identified_asset'])) {
                $row['identified_asset'] = $metaDecoded['identified_asset'];
                $row['identified_asset_id'] = (string) ($metaDecoded['identified_asset_id'] ?? $metaDecoded['identified_asset']['asset_id'] ?? '');
            }
            if (!empty($metaDecoded['registered_asset_id'])) {
                $row['registered_asset_id'] = (string) $metaDecoded['registered_asset_id'];
            }
        }

        return $row;
    }

    protected function markUnderReview(array $row, array $admin, $comment)
    {
        return $this->transactionResult(function () use ($row, $admin, $comment) {
            $now = date('Y-m-d H:i:s');
            $this->db->table($this->requestTable)->where('id', (int) $row['id'])->update(array(
                'target_module' => 'asset_management',
                'target_reference_type' => 'asset_management_request_review',
                'request_status' => 'under_review',
                'approval_status' => 'pending',
                'updated_by_user_id' => $this->actorId($admin),
                'updated_at' => $now
            ));
            $this->archiveTargetLinks((int) $row['id'], $now);
            $this->appendEvent(
                (int) $row['id'], (int) $row['brand_id'],
                'asset_request.under_review', 'Asset request under review',
                $comment !== '' ? $comment : 'Asset Management admin/manager started reviewing the request.',
                (string) $row['request_status'], 'under_review',
                (string) $row['approval_status'], 'pending',
                'asset_management', $this->actorId($admin),
                array('reviewed_by' => $this->actorName($admin))
            );
            return $this->findForAdmin((int) $row['id'], $admin);
        });
    }

    protected function rejectByAssetManagement(array $row, array $admin, $comment)
    {
        return $this->transactionResult(function () use ($row, $admin, $comment) {
            $now = date('Y-m-d H:i:s');
            $this->db->table($this->requestTable)->where('id', (int) $row['id'])->update(array(
                'target_module' => 'asset_management',
                'target_reference_type' => 'asset_management_request_review',
                'request_status' => 'rejected',
                'approval_status' => 'rejected',
                'fulfillment_status' => 'not_started',
                'rejected_at' => $now,
                'meta_json' => $this->json(array_merge($this->decode($row['meta_json'] ?? null), array(
                    'rejection_reason' => (string) $comment,
                    'route_label' => 'Rejected by Asset Management',
                ))),
                'updated_by_user_id' => $this->actorId($admin),
                'updated_at' => $now
            ));
            $this->archiveTargetLinks((int) $row['id'], $now);
            $this->recordAssetManagementApproval((int) $row['id'], (int) $row['brand_id'], $admin, 'rejected', $comment, $now);
            $this->appendEvent(
                (int) $row['id'], (int) $row['brand_id'],
                'asset_request.rejected_by_asset_management', 'Asset request rejected',
                $comment,
                (string) $row['request_status'], 'rejected',
                (string) $row['approval_status'], 'rejected',
                'asset_management', $this->actorId($admin),
                array('rejected_by' => $this->actorName($admin))
            );
            return $this->findForAdmin((int) $row['id'], $admin);
        });
    }

    protected function approveRequest(array $row, array $admin, $comment)
    {
        $assetType = (string) ($row['asset_type'] ?? 'physical');
        if ($assetType === 'physical') {
            return $this->approvePhysicalAvailabilityFirst($row, $admin, $comment);
        }
        return $this->approveDigitalAvailabilityFirst($row, $admin, $comment);
    }

    /**
     * Physical: AMS approval stays in AMS, then checks registered asset availability.
     * Available → can assign. Not available → Start Procurement.
     */
    protected function approvePhysicalAvailabilityFirst(array $row, array $admin, $comment)
    {
        return $this->transactionResult(function () use ($row, $admin, $comment) {
            $now = date('Y-m-d H:i:s');
            $availability = $this->runAvailabilityCheck($row);
            $has = !empty($availability['has_availability']);
            $fulfillment = $has ? 'available' : 'procurement_required';

            $payload = $this->decode($row['request_payload_json'] ?? null);
            $payload['target_module'] = 'asset_management';
            $payload['intended_target_module'] = 'asset_management';
            if (!isset($payload['routing']) || !is_array($payload['routing'])) {
                $payload['routing'] = array();
            }
            $payload['routing']['source'] = 'asset_management';
            $payload['routing']['target'] = 'asset_management';
            $payload['routing']['intended_target'] = 'asset_management';
            $payload['routing']['approval_gate'] = 'asset_management_department_admin';
            $payload['routing']['asset_management_approved'] = true;
            $payload['routing']['approved_by_user_id'] = $this->actorId($admin);
            $payload['routing']['approved_by_name'] = $this->actorName($admin);
            $payload['routing']['approved_at'] = $now;
            $payload['routing']['requested_action'] = $has ? 'assign_from_tracking' : 'register_or_mark_procuring';

            $meta = $this->decode($row['meta_json'] ?? null);
            $meta['schema_version'] = 'asset_request.v3';
            $meta['asset_management_approval_status'] = 'approved';
            $meta['asset_management_approved_at'] = $now;
            $meta['asset_management_approved_by_user_id'] = $this->actorId($admin);
            $meta['intended_target_module'] = 'asset_management';
            $meta['availability'] = $availability;
            $meta['availability_checked_at'] = $now;
            $meta['route_label'] = $has
                ? 'Approved — available in Asset Tracking (assign)'
                : 'Approved — register new asset or mark Procuring';

            $this->db->table($this->requestTable)->where('id', (int) $row['id'])->update(array(
                'target_module' => 'asset_management',
                'target_reference_type' => 'physical_fulfillment',
                'request_status' => 'processing',
                'approval_status' => 'approved',
                'fulfillment_status' => $fulfillment,
                'approved_at' => $now,
                'rejected_at' => null,
                'request_payload_json' => $this->json($payload),
                'meta_json' => $this->json($meta),
                'updated_by_user_id' => $this->actorId($admin),
                'updated_at' => $now,
            ));

            $this->recordAssetManagementApproval((int) $row['id'], (int) $row['brand_id'], $admin, 'approved', $comment, $now);
            $this->archiveTargetLinks((int) $row['id'], $now);

            $this->db->table($this->itemTable)->where('request_id', (int) $row['id'])->update(array(
                'approved_qty' => (float) ($row['requested_qty'] ?? $row['quantity'] ?? 0),
                'line_status' => 'approved',
                'updated_at' => $now,
            ));

            $this->appendEvent(
                (int) $row['id'], (int) $row['brand_id'],
                'asset_request.approved_physical_availability',
                'Physical asset request approved',
                $has
                    ? 'Approved. Matching registered AMS assets are available in Asset Tracking — assign now.'
                    : 'Approved. No available registered asset. Register a new asset, or mark status as Procuring.',
                (string) $row['request_status'], 'processing',
                (string) $row['approval_status'], 'approved',
                'asset_management', $this->actorId($admin),
                array(
                    'approved_by' => $this->actorName($admin),
                    'review_comment' => $comment,
                    'availability' => $availability,
                    'fulfillment_status' => $fulfillment,
                )
            );

            return $this->findForAdmin((int) $row['id'], $admin);
        });
    }

    /**
     * Digital: approve → check registered seats (unassigned or transferable).
     * Available / transferable → assign or reassign. Else → prepare purchase plan (Finance later).
     */
    protected function approveDigitalAvailabilityFirst(array $row, array $admin, $comment)
    {
        return $this->transactionResult(function () use ($row, $admin, $comment) {
            $now = date('Y-m-d H:i:s');
            $availability = $this->runAvailabilityCheck($row);
            $hasAvailable = !empty($availability['has_availability']);
            $hasTransferable = !empty($availability['has_transferable']);
            $fulfillment = $this->resolveAvailabilityFulfillment('digital', $availability);

            if ($hasAvailable) {
                $requestedAction = 'assign_existing_seat';
                $routeLabel = 'Approved — Acquiring (unassigned seat available)';
                $note = 'Approved. Staff sees Acquiring. Existing unassigned digital seats are available to assign.';
            } elseif ($hasTransferable) {
                $requestedAction = 'transfer_existing_seat';
                $routeLabel = 'Approved — Acquiring (transferable seat found)';
                $note = 'Approved. Staff sees Acquiring. Matching seats may be transferred, or create a Finance request if needed.';
            } else {
                $requestedAction = 'prepare_digital_purchase_plan';
                $routeLabel = 'Approved — Acquiring (create Finance request if needed)';
                $note = 'Approved. Staff sees Acquiring. No seat available — create a Finance request with plan details when ready.';
            }

            $payload = $this->decode($row['request_payload_json'] ?? null);
            $payload['target_module'] = 'asset_management';
            $payload['intended_target_module'] = 'finance';
            if (!isset($payload['routing']) || !is_array($payload['routing'])) {
                $payload['routing'] = array();
            }
            $payload['routing']['source'] = 'asset_management';
            $payload['routing']['target'] = 'asset_management';
            $payload['routing']['intended_target'] = 'finance';
            $payload['routing']['asset_management_approved'] = true;
            $payload['routing']['approved_by_user_id'] = $this->actorId($admin);
            $payload['routing']['approved_by_name'] = $this->actorName($admin);
            $payload['routing']['approved_at'] = $now;
            $payload['routing']['requested_action'] = $requestedAction;

            $meta = $this->decode($row['meta_json'] ?? null);
            $meta['schema_version'] = 'asset_request.v3';
            $meta['asset_management_approval_status'] = 'approved';
            $meta['asset_management_approved_at'] = $now;
            $meta['asset_management_approved_by_user_id'] = $this->actorId($admin);
            $meta['intended_target_module'] = 'finance';
            $meta['availability'] = $availability;
            $meta['availability_checked_at'] = $now;
            $meta['finance_status'] = 'not_sent';
            $meta['route_label'] = $routeLabel;

            $this->db->table($this->requestTable)->where('id', (int) $row['id'])->update(array(
                'target_module' => 'asset_management',
                'target_reference_type' => 'digital_fulfillment',
                'request_status' => 'processing',
                'approval_status' => 'approved',
                'fulfillment_status' => $fulfillment,
                'approved_at' => $now,
                'rejected_at' => null,
                'request_payload_json' => $this->json($payload),
                'meta_json' => $this->json($meta),
                'updated_by_user_id' => $this->actorId($admin),
                'updated_at' => $now,
            ));

            $this->recordAssetManagementApproval((int) $row['id'], (int) $row['brand_id'], $admin, 'approved', $comment, $now);
            $this->archiveTargetLinks((int) $row['id'], $now);

            $this->db->table($this->itemTable)->where('request_id', (int) $row['id'])->update(array(
                'approved_qty' => (float) ($row['requested_qty'] ?? $row['quantity'] ?? 0),
                'line_status' => 'approved',
                'updated_at' => $now,
            ));

            $this->appendEvent(
                (int) $row['id'], (int) $row['brand_id'],
                'asset_request.approved_digital_availability',
                'Digital asset request approved',
                $note,
                (string) $row['request_status'], 'processing',
                (string) $row['approval_status'], 'approved',
                'asset_management', $this->actorId($admin),
                array('approved_by' => $this->actorName($admin), 'availability' => $availability, 'review_comment' => $comment)
            );

            return $this->findForAdmin((int) $row['id'], $admin);
        });
    }

    /** @deprecated Kept for in-flight Inventory-routed rows created before availability-first. */
    protected function approveAndRoutePhysical(array $row, array $admin, $comment)
    {
        return $this->approvePhysicalAvailabilityFirst($row, $admin, $comment);
    }

    /** @deprecated Prefer approveDigitalAvailabilityFirst. */
    protected function approveDigitalForPurchasePlan(array $row, array $admin, $comment)
    {
        return $this->approveDigitalAvailabilityFirst($row, $admin, $comment);
    }

    /**
     * Start Procurement for an approved physical request — stays inside AMS.
     */
    public function startProcurement($id, array $admin)
    {
        $row = $this->findForAdmin((int) $id, $admin);
        if (!$row) {
            throw new \RuntimeException('Asset request not found.');
        }
        if ((string) ($row['asset_type'] ?? '') !== 'physical') {
            throw new \RuntimeException('Only physical requests can start Procurement.');
        }
        if (!$this->hasAssetManagementApproval((int) $row['id'])) {
            throw new \RuntimeException('Approve the request before starting Procurement.');
        }
        if (in_array(strtolower((string) ($row['fulfillment_status'] ?? '')), array('fulfilled', 'completed', 'assigned'), true)) {
            throw new \RuntimeException('This request is already fulfilled.');
        }

        $destination = 'asset_management';
        $referenceType = 'ams_physical_procurement';
        $fulfillmentStatus = 'procuring';

        $updated = $this->transactionResult(function () use ($row, $admin, $destination, $referenceType, $fulfillmentStatus) {
            $now = date('Y-m-d H:i:s');
            $payload = $this->decode($row['request_payload_json'] ?? null);
            $payload['target_module'] = $destination;
            $payload['target_reference_type'] = $referenceType;
            if (!isset($payload['routing']) || !is_array($payload['routing'])) {
                $payload['routing'] = array();
            }
            $payload['routing']['target'] = 'ams_procurement';
            $payload['routing']['routed_at'] = $now;
            $payload['routing']['routed_by_user_id'] = $this->actorId($admin);
            $payload['routing']['requested_action'] = 'ams_procurement_rfq';

            $meta = $this->decode($row['meta_json'] ?? null);
            $meta['route_label'] = 'Needs AMS procurement (admin creates case separately)';
            $meta['procurement_started_at'] = $now;
            $meta['procurement_status'] = 'awaiting_admin_case';

            $this->db->table($this->requestTable)->where('id', (int) $row['id'])->update(array(
                'target_module' => $destination,
                'target_reference_type' => $referenceType,
                'request_status' => 'processing',
                'approval_status' => 'approved',
                'fulfillment_status' => $fulfillmentStatus,
                'request_payload_json' => $this->json($payload),
                'meta_json' => $this->json($meta),
                'updated_by_user_id' => $this->actorId($admin),
                'updated_at' => $now,
            ));

            $this->archiveTargetLinks((int) $row['id'], $now);
            $this->upsertLink(
                (int) $row['id'], (int) $row['brand_id'], $destination, $referenceType,
                null, null, 'target', $payload, $now
            );

            $this->appendEvent(
                (int) $row['id'], (int) $row['brand_id'],
                'asset_request.needs_procurement',
                'Marked for procurement',
                'Admin marked this staff asset request as needing procurement. Create a separate procurement case under Procurement → Start Procurement to run RFQ → Finance → PO.',
                (string) $row['request_status'], 'processing',
                'approved', 'approved',
                'asset_management', $this->actorId($admin),
                array('target_module' => $destination, 'fulfillment_status' => $fulfillmentStatus)
            );

            return $this->findForAdmin((int) $row['id'], $admin);
        });

        return $updated;
    }

    /** Link AMS procurement case back to originating staff asset request. */
    public function linkProcurementCase(array $row, array $admin, $procurementId, $procurementNo = '')
    {
        $now = date('Y-m-d H:i:s');
        $meta = $this->decode($row['meta_json'] ?? null);
        $meta['procurement_status'] = 'case_created';
        $meta['procurement_id'] = (int) $procurementId;
        $meta['procurement_no'] = (string) $procurementNo;
        $meta['procurement_case_created_at'] = $now;

        $this->db->table($this->requestTable)->where('id', (int) $row['id'])->update(array(
            'meta_json' => $this->json($meta),
            'updated_by_user_id' => $this->actorId($admin),
            'updated_at' => $now,
        ));

        $this->appendEvent(
            (int) $row['id'], (int) $row['brand_id'],
            'asset_request.procurement_case_created',
            'Procurement case created',
            'Internal AMS procurement case ' . (string) $procurementNo . ' linked to this request.',
            (string) ($row['request_status'] ?? 'processing'), (string) ($row['request_status'] ?? 'processing'),
            (string) ($row['approval_status'] ?? 'approved'), (string) ($row['approval_status'] ?? 'approved'),
            'asset_management', $this->actorId($admin),
            array('procurement_id' => (int) $procurementId, 'procurement_no' => (string) $procurementNo)
        );

        return $this->findForAdmin((int) $row['id'], $admin);
    }

    /**
     * When AMS procurement case completes, advance linked staff asset request toward registration.
     */
    public function markProcurementPipelineComplete($erpRequestId, array $admin, array $procurementCase = array())
    {
        $row = $this->findForAdmin((int) $erpRequestId, $admin);
        if (!$row) {
            return null;
        }
        $now = date('Y-m-d H:i:s');
        $meta = $this->decode($row['meta_json'] ?? null);
        $meta['procurement_status'] = 'completed';
        $meta['procurement_completed_at'] = $now;
        if (!empty($procurementCase['procurement_no'])) {
            $meta['procurement_no'] = (string) $procurementCase['procurement_no'];
        }

        $this->db->table($this->requestTable)->where('id', (int) $row['id'])->update(array(
            'fulfillment_status' => 'awaiting_registration',
            'request_status' => 'processing',
            'meta_json' => $this->json($meta),
            'updated_by_user_id' => $this->actorId($admin),
            'updated_at' => $now,
        ));

        $this->appendEvent(
            (int) $row['id'], (int) $row['brand_id'],
            'asset_request.procurement_completed',
            'Procurement completed',
            'Internal AMS procurement finished. Register assets then assign to fulfill the original request.',
            (string) $row['request_status'], 'processing',
            (string) ($row['approval_status'] ?? 'approved'), (string) ($row['approval_status'] ?? 'approved'),
            'asset_management', $this->actorId($admin),
            array('fulfillment_status' => 'awaiting_registration', 'procurement_id' => (int) ($procurementCase['id'] ?? 0))
        );

        return $this->findForAdmin((int) $row['id'], $admin);
    }

    /**
     * Create or update shared erp_requests row for admin AMS procurement quote approval.
     * Finance module reads/updates this row — no AMS-specific finance tables.
     */
    public function submitAdminProcurementQuoteToFinance(array $admin, array $case)
    {
        return (new AssetFinanceRequestModel())->submitAdminProcurementQuoteToFinance($admin, $case);
    }

    /**
     * Forward selected AMS procurement quotation to Finance for approval (shared erp_requests).
     */
    public function routeProcurementQuoteToFinance(array $row, array $admin, array $case)
    {
        $now = date('Y-m-d H:i:s');
        $payload = $this->decode($row['request_payload_json'] ?? null);
        $payload['ams_procurement'] = array(
            'id' => (int) ($case['id'] ?? 0),
            'procurement_no' => (string) ($case['procurement_no'] ?? ''),
            'selected_amount' => (float) ($case['selected_amount'] ?? 0),
            'currency' => (string) ($case['currency'] ?? 'INR'),
            'asset_name' => (string) ($case['asset_name'] ?? ''),
            'quantity' => (int) ($case['quantity'] ?? 1),
        );
        $meta = $this->decode($row['meta_json'] ?? null);
        $meta['route_label'] = 'AMS Procurement → Finance (quote approval)';
        $meta['finance_status'] = 'pending_quote_approval';
        $meta['ams_procurement_id'] = (int) ($case['id'] ?? 0);

        $this->db->table($this->requestTable)->where('id', (int) $row['id'])->update(array(
            'target_module' => 'finance',
            'target_reference_type' => 'ams_procurement_quote_approval',
            'request_status' => 'submitted',
            'fulfillment_status' => 'waiting_for_finance',
            'request_payload_json' => $this->json($payload),
            'meta_json' => $this->json($meta),
            'updated_by_user_id' => $this->actorId($admin),
            'updated_at' => $now,
        ));

        $this->archiveTargetLinks((int) $row['id'], $now);
        $this->upsertLink(
            (int) $row['id'], (int) $row['brand_id'], 'finance', 'ams_procurement_quote_approval',
            null, null, 'target', $payload, $now
        );
        $this->appendEvent(
            (int) $row['id'], (int) $row['brand_id'],
            'asset_request.procurement_quote_to_finance',
            'Procurement quote sent to Finance',
            'Best quotation forwarded to Finance for approval.',
            (string) $row['request_status'], 'submitted',
            'approved', 'approved',
            'asset_management', $this->actorId($admin),
            array('procurement_no' => $case['procurement_no'] ?? '', 'amount' => $case['selected_amount'] ?? 0)
        );
        return $this->findForAdmin((int) $row['id'], $admin);
    }

    public function notifyFinancePaymentNeeded(array $row, array $admin, array $case)
    {
        return (new AssetFinanceRequestModel())->notifyFinancePaymentNeeded($row, $admin, $case);
    }

    public function notifyFinanceDocsSent(array $row, array $admin, array $case)
    {
        return (new AssetFinanceRequestModel())->notifyFinanceDocsSent($row, $admin, $case);
    }

    protected function routeToModule(array $row, array $admin, $destination, $referenceType, $fulfillmentStatus)
    {
        return $this->transactionResult(function () use ($row, $admin, $destination, $referenceType, $fulfillmentStatus) {
            $destination = strtolower(trim((string) $destination));
            // Stop accepting inventory as a new target; remap to procurement.
            if ($destination === 'inventory') {
                $destination = 'procurement';
                if ($referenceType === '' || $referenceType === null || $referenceType === 'inventory_request') {
                    $referenceType = 'ams_physical_procurement';
                }
                if ($fulfillmentStatus === 'waiting_for_inventory') {
                    $fulfillmentStatus = 'procuring';
                }
            }
            $now = date('Y-m-d H:i:s');
            $payload = $this->decode($row['request_payload_json'] ?? null);
            $payload['target_module'] = $destination;
            $payload['target_reference_type'] = $referenceType;
            if (!isset($payload['routing']) || !is_array($payload['routing'])) {
                $payload['routing'] = array();
            }
            $payload['routing']['target'] = $destination;
            $payload['routing']['routed_at'] = $now;
            $payload['routing']['routed_by_user_id'] = $this->actorId($admin);

            $meta = $this->decode($row['meta_json'] ?? null);
            if ($destination === 'procurement') {
                $meta['route_label'] = 'Asset Management → Procurement';
            } elseif ($destination === 'finance') {
                $meta['route_label'] = 'Asset Management → Finance';
            } else {
                $meta['route_label'] = 'Asset Management → ' . ucfirst($destination);
            }
            $meta['routed_to_' . $destination . '_at'] = $now;

            $this->db->table($this->requestTable)->where('id', (int) $row['id'])->update(array(
                'target_module' => $destination,
                'target_reference_type' => $referenceType,
                'request_status' => 'submitted',
                'approval_status' => 'approved',
                'fulfillment_status' => $fulfillmentStatus,
                'request_payload_json' => $this->json($payload),
                'meta_json' => $this->json($meta),
                'updated_by_user_id' => $this->actorId($admin),
                'updated_at' => $now,
            ));

            $this->archiveTargetLinks((int) $row['id'], $now);
            $this->upsertLink(
                (int) $row['id'], (int) $row['brand_id'], $destination, $referenceType,
                null, null, 'target', $payload, $now
            );

            $eventKey = $destination === 'finance'
                ? 'asset_request.routed_to_finance'
                : ($destination === 'procurement'
                    ? 'asset_request.routed_to_procurement'
                    : 'asset_request.routed_to_' . $destination);
            $eventTitle = $destination === 'finance'
                ? 'Finance approval requested'
                : ($destination === 'procurement' ? 'Procurement request created' : 'Request routed');

            $this->appendEvent(
                (int) $row['id'], (int) $row['brand_id'],
                $eventKey, $eventTitle,
                'Asset Management routed the request to ' . ucfirst(str_replace('_', ' ', $destination)) . ' after confirming no suitable asset was available.',
                (string) $row['request_status'], 'submitted',
                'approved', 'approved',
                'asset_management', $this->actorId($admin),
                array('target_module' => $destination, 'fulfillment_status' => $fulfillmentStatus)
            );

            return $this->findForAdmin((int) $row['id'], $admin);
        });
    }

    protected function runAvailabilityCheck(array $row)
    {
        return (new AssetTrackingService())->checkAvailability(array(
            'brand_id' => (int) ($row['brand_id'] ?? 0),
            'asset_type' => (string) ($row['asset_type'] ?? 'physical'),
            'asset_category' => (string) ($row['asset_category'] ?? ''),
            'asset_name' => (string) ($row['asset_name'] ?? ''),
            'quantity' => (float) (($row['quantity'] ?? 0) ?: ($row['requested_qty'] ?? 1)),
            'branch_name' => (string) ($row['branch_name'] ?? ''),
        ));
    }

    protected function availabilityFromRow(array $row)
    {
        $meta = $this->decode($row['meta_json'] ?? null);
        if (!empty($meta['availability']) && is_array($meta['availability'])) {
            return $meta['availability'];
        }
        return array(
            'has_availability' => false,
            'has_transferable' => false,
            'available_quantity' => 0,
            'matches' => array(),
            'transferable_matches' => array(),
            'message' => 'Availability has not been checked yet.',
        );
    }

    protected function resolveAvailabilityFulfillment($assetType, array $availability)
    {
        if (!empty($availability['has_availability'])) {
            return 'available';
        }
        if ($assetType === 'digital' && !empty($availability['has_transferable'])) {
            return 'transfer_available';
        }
        return $assetType === 'physical' ? 'procurement_required' : 'preparing_purchase_plan';
    }

    protected function availabilityRouteLabel($assetType, array $availability)
    {
        if (!empty($availability['has_availability'])) {
            return $assetType === 'digital'
                ? 'Approved — Acquiring (unassigned seat available)'
                : 'Registered assets available';
        }
        if ($assetType === 'digital' && !empty($availability['has_transferable'])) {
            return 'Approved — Acquiring (transferable seat found)';
        }
        return $assetType === 'physical'
            ? 'No registered asset — Start Procurement'
            : 'Approved — Acquiring (create Finance request if needed)';
    }

    /**
     * Staff-facing digital fulfillment labels (approval stays separate).
     */
    protected function staffDigitalFulfillmentLabel($fulfillmentStatus)
    {
        $fs = strtolower(trim((string) $fulfillmentStatus));
        if (in_array($fs, array('fulfilled', 'completed', 'assigned'), true)) {
            return 'fulfilled';
        }
        if (in_array($fs, array('finance_rejected', 'not_available', 'not_available_right_now'), true)) {
            return 'not_available_right_now';
        }
        if (in_array($fs, array('awaiting_registration', 'purchased'), true)) {
            return 'registering_asset';
        }
        // After AMS approval, staff simply sees Acquiring until fulfilled / not available.
        return 'acquiring';
    }

    protected function fulfillmentDisplayStatus(array $row, $assetType, $fulfillmentStatus, array $availability)
    {
        if ($fulfillmentStatus === 'fulfilled' || strtolower((string) ($row['request_status'] ?? '')) === 'completed') {
            return 'fulfilled';
        }
        if ($assetType === 'physical') {
            if ($fulfillmentStatus === 'waiting_for_inventory') {
                $inventory = $this->resolveInventoryStatus($row);
                // Remap legacy inventory waiting state to fulfillment vocabulary.
                return $inventory !== '' && $inventory !== 'not_started' ? $inventory : 'awaiting_fulfillment';
            }
            if (in_array($fulfillmentStatus, array(
                'checking_availability', 'available', 'procurement_required', 'not_available',
                'procurement_in_progress', 'rfq_created', 'quotations_received', 'finance_approval_pending',
                'finance_approved', 'po_created', 'vendor_accepted', 'goods_received',
                'received', 'awaiting_registration', 'awaiting_assignment', 'awaiting_asset_identification',
                'sent', 'procuring', 'in_stock', 'out_of_stock',
            ), true)) {
                return $fulfillmentStatus;
            }
            $inventory = $this->resolveInventoryStatus($row);
            if ($inventory !== '' && $inventory !== 'not_started') {
                return $inventory;
            }
        }
        if ($assetType === 'digital') {
            if (in_array($fulfillmentStatus, array(
                'checking_availability', 'available', 'transfer_available', 'not_available',
                'preparing_purchase_plan', 'waiting_for_finance', 'finance_approved', 'finance_rejected',
                'purchase_pending', 'payment_recorded', 'purchased', 'awaiting_registration', 'registered', 'awaiting_assignment',
                'acquiring',
            ), true)) {
                return $fulfillmentStatus;
            }
        }
        return $fulfillmentStatus !== '' ? $fulfillmentStatus : 'approved';
    }

    /**
     * Confirm physical delivery for legacy inventory-routed rows marked Sent.
     * Maps into awaiting_registration without Inventory user-facing labels.
     */
    public function confirmReceived($id, array $admin)
    {
        $row = $this->findForAdmin((int) $id, $admin);
        if (!$row) {
            throw new \RuntimeException('Asset request not found.');
        }

        if ((string) ($row['asset_type'] ?? '') !== 'physical') {
            throw new \RuntimeException('Only physical asset requests can be marked as received.');
        }

        if (strtolower((string) ($row['target_module'] ?? '')) !== 'inventory') {
            throw new \RuntimeException('This request is not awaiting fulfillment receipt.');
        }

        if (!$this->hasAssetManagementApproval((int) $row['id'])) {
            throw new \RuntimeException('The request must be approved by Asset Management before receipt can be confirmed.');
        }

        $inventoryStatus = $this->resolveInventoryStatus($row);
        if ($inventoryStatus === 'received') {
            return $row;
        }
        if ($inventoryStatus !== 'sent') {
            throw new \RuntimeException('Received can be confirmed only after the asset has been marked as Sent.');
        }

        return $this->transactionResult(function () use ($row, $admin) {
            $now = date('Y-m-d H:i:s');
            $oldRequestStatus = (string) ($row['request_status'] ?? 'submitted');
            $oldApprovalStatus = (string) ($row['approval_status'] ?? 'approved');
            $oldFulfillmentStatus = (string) ($row['fulfillment_status'] ?? 'sent');

            $meta = $this->decode($row['meta_json'] ?? null);
            $meta['inventory_status'] = 'received';
            $meta['asset_management_received'] = true;
            $meta['asset_management_received_at'] = $now;
            $meta['asset_management_received_by_user_id'] = $this->actorId($admin);
            $meta['asset_management_received_by_name'] = $this->actorName($admin);

            $payload = $this->decode($row['request_payload_json'] ?? null);
            if (!isset($payload['routing']) || !is_array($payload['routing'])) {
                $payload['routing'] = array();
            }
            $payload['routing']['inventory_status'] = 'received';
            $payload['routing']['received_by_asset_management'] = true;
            $payload['routing']['received_at'] = $now;
            $payload['routing']['received_by_user_id'] = $this->actorId($admin);

            // Received acknowledges delivery only — does NOT register or assign.
            $meta['awaiting_asset_registration'] = true;
            $meta['route_label'] = 'Awaiting Asset Registration';
            $payload['routing']['awaiting_asset_registration'] = true;

            $this->db->table($this->requestTable)->where('id', (int) $row['id'])->update(array(
                'request_status' => 'processing',
                'approval_status' => 'approved',
                'fulfillment_status' => 'awaiting_registration',
                'meta_json' => $this->json($meta),
                'request_payload_json' => $this->json($payload),
                'updated_by_user_id' => $this->actorId($admin),
                'updated_at' => $now,
            ));

            $this->db->table($this->itemTable)->where('request_id', (int) $row['id'])->update(array(
                'item_status' => 'received',
                'line_status' => 'received',
                'updated_at' => $now
            ));

            $this->appendEvent(
                (int) $row['id'],
                (int) $row['brand_id'],
                'asset_request.received_by_asset_management',
                'Asset received',
                'Delivery confirmed. Scan/register the physical Asset ID before assignment.',
                $oldRequestStatus,
                'processing',
                $oldApprovalStatus,
                'approved',
                'asset_management',
                $this->actorId($admin),
                array(
                    'old_fulfillment_status' => $oldFulfillmentStatus,
                    'new_fulfillment_status' => 'awaiting_registration',
                    'received_by' => $this->actorName($admin),
                    'received_at' => $now,
                    'auto_registered' => false,
                    'auto_assigned' => false,
                )
            );

            return $this->findForAdmin((int) $row['id'], $admin);
        });
    }

    /** Normalize status values shared by Inventory so UI/business rules stay stable. */
    protected function normalizeStatusValue($value)
    {
        $value = strtolower(trim((string) $value));
        $value = preg_replace('/[^a-z0-9]+/', '_', $value);
        return trim((string) $value, '_');
    }

    /**
     * Inventory can write its live state into fulfillment_status, request_status,
     * item_status or line_status. Resolve common aliases into one canonical state.
     */
    protected function resolveInventoryStatus(array $row)
    {
        $aliases = array(
            'in_stock' => 'in_stock', 'instock' => 'in_stock', 'available' => 'in_stock', 'asset_available' => 'in_stock',
            'out_of_stock' => 'out_of_stock', 'outofstock' => 'out_of_stock', 'shortage' => 'out_of_stock', 'unavailable' => 'out_of_stock',
            'procuring' => 'procuring', 'procurement' => 'procuring', 'procurement_in_progress' => 'procuring',
            'awaiting_procurement' => 'procuring', 'waiting_procurement' => 'procuring', 'purchase_in_progress' => 'procuring',
            'sent' => 'sent', 'dispatched' => 'sent', 'shipped' => 'sent', 'in_transit' => 'sent', 'issued_to_asset_management' => 'sent',
            'received' => 'received', 'delivered' => 'received', 'received_by_asset_management' => 'received'
        );

        $candidates = array(
            $row['fulfillment_status'] ?? '',
            $row['item_status'] ?? '',
            $row['line_status'] ?? '',
            $row['request_status'] ?? ''
        );

        foreach ($candidates as $candidate) {
            $key = $this->normalizeStatusValue($candidate);
            if (isset($aliases[$key])) return $aliases[$key];
        }

        // Preserve a non-empty downstream fulfillment state even when it is not one
        // of the preferred inventory labels so tracking remains transparent.
        $fallback = $this->normalizeStatusValue($row['fulfillment_status'] ?? '');
        return $fallback !== '' ? $fallback : 'not_started';
    }

    protected function hasAssetManagementApproval($requestId)
    {
        $row = $this->db->table($this->approvalTable)
            ->select('id')
            ->where('request_id', (int) $requestId)
            ->where('approval_role_key', 'asset_management_admin_manager')
            ->where('approval_status', 'approved')
            ->where('status', 'active')
            ->get(1)->getRowArray();
        if (!empty($row)) return true;

        // Backward compatibility for already-approved AMS ERP rows.
        $legacy = $this->db->table($this->requestTable)
            ->select('id')
            ->where('id', (int) $requestId)
            ->where('source_module', 'asset_management')
            ->where('approved_at IS NOT NULL', null, false)
            ->where('approval_status', 'approved')
            ->get(1)->getRowArray();
        return !empty($legacy);
    }

    protected function recordAssetManagementApproval($requestId, $brandId, array $admin, $status, $note, $now)
    {
        $this->db->table($this->approvalTable)
            ->where('request_id', (int) $requestId)
            ->where('approval_role_key', 'asset_management_admin_manager')
            ->where('status', 'active')
            ->update(array('status' => 'archived', 'updated_at' => $now));

        $this->db->table($this->approvalTable)->insert(array(
            'request_id' => (int) $requestId,
            'brand_id' => (int) $brandId,
            'approval_level' => 1,
            'approval_role_key' => 'asset_management_admin_manager',
            'approver_user_id' => $this->actorId($admin),
            'approval_status' => (string) $status,
            'approval_note' => (string) $note,
            'approved_at' => $status === 'approved' ? $now : null,
            'rejected_at' => $status === 'rejected' ? $now : null,
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now
        ));
    }

    protected function eventsForRequest($requestId)
    {
        return $this->db->table($this->eventTable)
            ->where('request_id', (int) $requestId)
            ->where('status', 'active')
            ->orderBy('id', 'DESC')
            ->limit(100)
            ->get()->getResultArray();
    }

    protected function linksForRequest($requestId)
    {
        return $this->db->table($this->linkTable)
            ->where('request_id', (int) $requestId)
            ->where('status', 'active')
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();
    }

    protected function userDisplayName($userId)
    {
        if ($userId <= 0) return '';
        $erpDb = (new AssetManagementUserModel())->getErpDbConnection();
        $row = $erpDb->table('erp_users')->select('display_name,first_name,last_name,email')->where('id', (int) $userId)->get(1)->getRowArray();
        if (!$row) return '';
        $name = trim((string) ($row['display_name'] ?? ''));
        if ($name === '') $name = trim((string) ($row['first_name'] ?? '') . ' ' . (string) ($row['last_name'] ?? ''));
        return $name !== '' ? $name : (string) ($row['email'] ?? '');
    }

    protected function targetModule($target)
    {
        $target = strtolower(trim((string) $target));
        // Legacy tracking URLs: inventory → procurement (historical rows stay readable via procurement list).
        if ($target === 'inventory') {
            return 'procurement';
        }
        if (!in_array($target, array('finance', 'procurement', 'asset_management'), true)) {
            throw new \InvalidArgumentException('Invalid request target module.');
        }
        return $target;
    }

    protected function nullableId($value)
    {
        $id = (int) $value;
        return $id > 0 ? $id : null;
    }

    protected function json($value)
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    protected function decode($value)
    {
        if (!is_string($value) || trim($value) === '') return array();
        $decoded = json_decode($value, true);
        return is_array($decoded) ? $decoded : array();
    }

    protected function cleanText($value, $max)
    {
        $value = trim(strip_tags((string) $value));
        return function_exists('mb_substr') ? mb_substr($value, 0, (int) $max) : substr($value, 0, (int) $max);
    }

    protected function cleanLong($value, $max)
    {
        $value = trim((string) $value);
        return function_exists('mb_substr') ? mb_substr($value, 0, (int) $max) : substr($value, 0, (int) $max);
    }

    protected function isDate($value)
    {
        $d = \DateTime::createFromFormat('Y-m-d', (string) $value);
        return $d && $d->format('Y-m-d') === (string) $value;
    }

    protected function brandId($user = null)
    {
        return is_array($user) ? (int) ($user['brand_id'] ?? 0) : 0;
    }

    protected function actorId($user = null)
    {
        return is_array($user) ? (int) ($user['id'] ?? 0) : 0;
    }

    protected function actorName($user = null)
    {
        if (!is_array($user)) return 'System User';
        $name = trim((string) ($user['full_name'] ?? $user['display_name'] ?? ''));
        return $name !== '' ? $name : (string) ($user['email'] ?? 'System User');
    }

    protected function transactionResult(callable $callback)
    {
        $this->db->transBegin();
        try {
            $result = $callback();
            if ($this->db->transStatus() === false) throw new \RuntimeException('Asset Management request transaction failed.');
            $this->db->transCommit();
            return $result;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }
}
