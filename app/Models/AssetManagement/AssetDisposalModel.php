<?php

namespace App\Models\AssetManagement;

/**
 * Production disposal workflow for physical and digital AMS assets.
 *
 * The existing amserp_ops_tickets row remains the canonical request header so
 * legacy disposal records and integrations continue to work. Disposal-specific
 * values are stored in details_json and every transition is also written to
 * amserp_asset_events.
 */
class AssetDisposalModel extends AssetManagementBaseModel
{
    protected $table = 'amserp_ops_tickets';

    protected static $statuses = array(
        'draft', 'submitted', 'under_review', 'approved',
        'disposal_in_progress', 'finance_pending', 'completed',
        'rejected', 'cancelled',
    );

    protected static $terminalStatuses = array('completed', 'rejected', 'cancelled', 'closed');

    protected static $physicalMethods = array(
        'scrap', 'sell', 'donate', 'return_to_vendor', 'recycle', 'write_off',
    );

    protected static $digitalMethods = array(
        'cancel_subscription', 'revoke_licence', 'disable_account', 'permanently_discontinue',
    );

    protected static $conditions = array(
        'good', 'fair', 'poor', 'damaged', 'obsolete', 'beyond_repair', 'not_applicable',
    );

    public function canOpenWorkspace(array $user)
    {
        return in_array($this->role($user), array('owner', 'admin', 'operator'), true);
    }

    public function canApprove(array $user)
    {
        return in_array($this->role($user), array('owner', 'admin'), true);
    }

    public function metadata(array $user)
    {
        $this->ensureSchema();
        $this->assertWorkspaceAccess($user);
        $brandId = $this->brandId($user);
        $builder = $this->db->table('amserp_asset_registrations r')
            ->select('r.*')
            ->where('r.brand_id', $brandId)
            ->where('r.deleted', 0)
            ->whereNotIn('r.lifecycle_status', array('disposed', 'retired'));
        $operatorDepartmentId = 0;
        if ($this->role($user) === 'operator') {
            $operatorDepartmentId = (int) ($user['department_id'] ?? 0);
            if ($operatorDepartmentId <= 0) {
                return $this->metadataEnvelope(array());
            }
            $builder->join(
                'amserp_asset_assignments a',
                "a.registration_id = r.id AND a.assignment_status = 'active' AND a.deleted = 0",
                'left'
            )->groupStart()
                ->where('r.department_id', $operatorDepartmentId)
                ->orWhere('a.department_id', $operatorDepartmentId)
                ->groupEnd()
                ->groupBy('r.id');
        }
        $regs = $builder->orderBy('r.asset_name', 'ASC')->limit(1000)->get()->getResultArray();
        $assets = array();
        foreach ($regs as $reg) {
            // A disposal can only be started for an asset that still exists in
            // the active AMS register. Confirmed lost assets are logically
            // unregistered by the Incident workflow and therefore must never
            // appear as disposal candidates.
            if (!$this->isRequestableRegistration($reg)) {
                continue;
            }
            $assignment = $this->activeAssignment((int) $reg['id']);
            $snapshot = $this->assignmentSnapshot($assignment, $reg);
            if ($operatorDepartmentId > 0
                && (int) ($snapshot['department_id'] ?? $reg['department_id'] ?? 0) !== $operatorDepartmentId
            ) {
                continue;
            }
            $duplicate = $this->activeDisposal((int) $brandId, (string) $reg['display_asset_id']);
            $assets[] = array(
                'registration_id' => (int) $reg['id'],
                'asset_id' => (string) $reg['display_asset_id'],
                'asset_name' => (string) $reg['asset_name'],
                'asset_nature' => (string) $reg['asset_nature'],
                'category' => (string) ($reg['category'] ?? ''),
                'serial_or_license' => (string) ($reg['serial_or_license'] ?? ''),
                'lifecycle_status' => (string) ($reg['lifecycle_status'] ?? ''),
                'department_id' => (int) ($reg['department_id'] ?? 0),
                'department_name' => (string) ($reg['department_name'] ?? ''),
                'current_assignee' => $snapshot,
                'has_active_disposal' => $duplicate !== null,
                'active_disposal_no' => (string) ($duplicate['ticket_no'] ?? ''),
                'can_request_disposal' => $duplicate === null,
            );
        }
        return $this->metadataEnvelope($assets);
    }

    protected function metadataEnvelope(array $assets)
    {
        return array(
            'assets' => $assets,
            'statuses' => self::$statuses,
            'physical_methods' => self::$physicalMethods,
            'digital_methods' => self::$digitalMethods,
            'conditions' => self::$conditions,
            'amount_types' => array('none', 'sale', 'scrap', 'refund', 'expense'),
        );
    }

    public function listCases(array $user, array $filters = array())
    {
        $this->ensureSchema();
        $this->assertWorkspaceAccess($user);
        $brandId = $this->brandId($user);
        $builder = $this->db->table($this->table)
            ->where('brand_id', $brandId)
            ->where('ticket_type', 'disposal')
            ->where('deleted', 0);

        $operatorDepartmentId = 0;
        if ($this->role($user) === 'operator') {
            $operatorDepartmentId = (int) ($user['department_id'] ?? 0);
            if ($operatorDepartmentId <= 0) {
                return array('rows' => array(), 'summary' => $this->emptySummary());
            }
            $builder->where(
                "details_json REGEXP '\"department_id\"[[:space:]]*:[[:space:]]*" . $operatorDepartmentId . "([,}])'",
                null,
                false
            );
        }
        $status = strtolower(trim((string) ($filters['status'] ?? '')));
        if ($status !== '' && in_array($status, self::$statuses, true)) {
            $builder->where('status', $status);
        }
        $nature = strtolower(trim((string) ($filters['asset_nature'] ?? '')));
        if (in_array($nature, array('physical', 'digital'), true)) {
            $builder->where('asset_nature', $nature);
        }
        $method = strtolower(trim((string) ($filters['method'] ?? '')));
        if (in_array($method, array_merge(self::$physicalMethods, self::$digitalMethods), true)) {
            $builder->groupStart()
                ->like('details_json', '"disposal_method":"' . $method . '"')
                ->orLike('details_json', '"final_disposal_method":"' . $method . '"')
                ->groupEnd();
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
        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if ($dateFrom !== '') {
            $builder->where('created_at >=', $dateFrom . ' 00:00:00');
        }
        if ($dateTo !== '') {
            $builder->where('created_at <=', $dateTo . ' 23:59:59');
        }

        $rows = $builder->orderBy('updated_at', 'DESC')->limit(500)->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            if ($operatorDepartmentId > 0) {
                $details = $this->decode($row['details_json'] ?? '');
                if ((int) ($details['department_id'] ?? 0) !== $operatorDepartmentId) {
                    continue;
                }
            }
            $out[] = $this->decorate($user, $row, false);
        }

        $summary = $this->emptySummary();
        $summary['total'] = count($out);
        foreach ($out as $row) {
            $key = (string) ($row['status'] ?? '');
            if (array_key_exists($key, $summary)) {
                $summary[$key]++;
            }
        }
        return array('rows' => $out, 'summary' => $summary);
    }


    protected function emptySummary()
    {
        return array(
            'total' => 0, 'draft' => 0, 'submitted' => 0, 'under_review' => 0,
            'approved' => 0, 'disposal_in_progress' => 0, 'finance_pending' => 0,
            'completed' => 0, 'rejected' => 0, 'cancelled' => 0,
        );
    }

    public function findCase(array $user, $id)
    {
        $this->ensureSchema();
        $this->assertWorkspaceAccess($user);
        $row = $this->rawCase($this->brandId($user), (int) $id);
        if (!$row) {
            throw new \RuntimeException('Disposal request not found.');
        }
        $this->assertRowScope($user, $row);
        return $this->decorate($user, $row, true);
    }

    public function saveDraft(array $user, array $data, $id = 0)
    {
        $this->ensureSchema();
        $this->assertWorkspaceAccess($user);
        $brandId = $this->brandId($user);
        $assetIdentity = trim((string) ($data['asset_id'] ?? ''));
        if ($assetIdentity === '') {
            throw new \InvalidArgumentException('Select an asset.');
        }
        $reg = $this->registration($brandId, $assetIdentity);
        $this->assertRegistrationScope($user, $reg);
        $this->assertRequestable($reg);

        return $this->transactionResult(function () use ($user, $data, $id, $brandId, $reg) {
            $reg = $this->lockRegistration((int) $reg['id']);
            $this->assertRegistrationScope($user, $reg);
            $this->assertRequestable($reg);
            $existing = null;
            if ((int) $id > 0) {
                $existing = $this->rawCase($brandId, (int) $id, true);
                if (!$existing) {
                    throw new \RuntimeException('Disposal draft not found.');
                }
                $this->assertRowScope($user, $existing);
                if ((string) $existing['status'] !== 'draft') {
                    throw new \RuntimeException('Only a draft disposal request can be edited.');
                }
                if ((string) $existing['asset_id'] !== (string) $reg['display_asset_id']) {
                    throw new \RuntimeException('The asset cannot be changed after the disposal draft is created.');
                }
            }
            $duplicate = $this->activeDisposal($brandId, (string) $reg['display_asset_id'], (int) $id, true);
            if ($duplicate) {
                throw new \RuntimeException('An active disposal request already exists: ' . (string) $duplicate['ticket_no']);
            }

            $details = $existing ? $this->decode($existing['details_json'] ?? '') : array();
            $details = array_merge($details, $this->normalizeRequestDetails($reg, $data));
            $now = date('Y-m-d H:i:s');
            $assignment = $this->activeAssignment((int) $reg['id']);
            $snapshot = $this->assignmentSnapshot($assignment, $reg);
            $details['current_assignment'] = $snapshot;
            $details['department_id'] = (int) ($snapshot['department_id'] ?? $reg['department_id'] ?? 0);
            $details['department_name'] = (string) ($snapshot['department_name'] ?? $reg['department_name'] ?? '');
            $details['registration_id'] = (int) $reg['id'];
            $details['updated_by_name'] = $this->actorName($user);

            if ($existing) {
                $this->db->table($this->table)->where('id', (int) $id)->where('brand_id', $brandId)->update(array(
                    'asset_name' => (string) $reg['asset_name'],
                    'asset_nature' => (string) $reg['asset_nature'],
                    'employee_user_id' => !empty($snapshot['employee_user_id']) ? (int) $snapshot['employee_user_id'] : null,
                    'employee_name' => (string) ($snapshot['display_name'] ?? ''),
                    'reason' => (string) ($details['disposal_reason'] ?? ''),
                    'details_json' => $this->encode($details),
                    'updated_by_user_id' => $this->actorId($user),
                    'updated_at' => $now,
                ));
                $caseId = (int) $id;
                $eventType = 'asset.disposal.draft_updated';
            } else {
                $numberLock = 'ams_disposal_number_' . $brandId;
                $this->acquireNamedLock($numberLock, 10);
                try {
                    $ticketNo = $this->nextNumber($this->table, 'ticket_no', 'DSP-', $brandId);
                    $inserted = $this->db->table($this->table)->insert(array(
                        'brand_id' => $brandId,
                        'ticket_no' => $ticketNo,
                        'ticket_type' => 'disposal',
                        'asset_id' => (string) $reg['display_asset_id'],
                        'asset_name' => (string) $reg['asset_name'],
                        'asset_nature' => (string) $reg['asset_nature'],
                        'employee_user_id' => !empty($snapshot['employee_user_id']) ? (int) $snapshot['employee_user_id'] : null,
                        'employee_name' => (string) ($snapshot['display_name'] ?? ''),
                        'employee_code' => (string) ($snapshot['employee_code'] ?? ''),
                        'status' => 'draft',
                        'priority' => 'normal',
                        'reason' => (string) ($details['disposal_reason'] ?? ''),
                        'details_json' => $this->encode($details),
                        'resolution' => null,
                        'created_by_user_id' => $this->actorId($user),
                        'updated_by_user_id' => $this->actorId($user),
                        'created_at' => $now,
                        'updated_at' => $now,
                        'deleted' => 0,
                    ));
                    if (!$inserted) {
                        throw new \RuntimeException('Unable to create the disposal draft.');
                    }
                    $caseId = (int) $this->db->insertID();
                } finally {
                    $this->releaseNamedLock($numberLock);
                }
                $eventType = 'asset.disposal.draft_created';
            }
            $this->recordTransition($user, $caseId, (string) $reg['display_asset_id'], 'draft', 'draft', $eventType, 'Disposal draft saved.');
            return $this->decorate($user, $this->rawCase($brandId, $caseId), true);
        });
    }

    public function createSubmitted(array $user, array $data)
    {
        $row = $this->saveDraft($user, $data, 0);
        return $this->submit($user, (int) $row['id'], $data);
    }

    public function submit(array $user, $id, array $data = array())
    {
        $this->ensureSchema();
        $this->assertWorkspaceAccess($user);
        $brandId = $this->brandId($user);
        return $this->transactionResult(function () use ($user, $id, $data, $brandId) {
            $row = $this->rawCase($brandId, (int) $id, true);
            if (!$row) {
                throw new \RuntimeException('Disposal request not found.');
            }
            $this->assertRowScope($user, $row);
            if ((string) $row['status'] !== 'draft') {
                throw new \RuntimeException('Only a draft disposal request can be submitted.');
            }
            $reg = $this->registration($brandId, (string) $row['asset_id']);
            $reg = $this->lockRegistration((int) $reg['id']);
            $this->assertRequestable($reg);
            $details = $this->decode($row['details_json'] ?? '');
            if ($data) {
                $details = array_merge($details, $this->normalizeRequestDetails($reg, $data));
            }
            $this->validateRequestDetails($reg, $details);
            $duplicate = $this->activeDisposal($brandId, (string) $reg['display_asset_id'], (int) $id, true);
            if ($duplicate) {
                throw new \RuntimeException('An active disposal request already exists: ' . (string) $duplicate['ticket_no']);
            }
            $now = date('Y-m-d H:i:s');
            $details['submitted_at'] = $now;
            $details['submitted_by_user_id'] = $this->actorId($user);
            $details['submitted_by_name'] = $this->actorName($user);
            $this->appendTimeline($details, $user, 'submitted', 'submitted', 'Disposal request submitted.');
            $this->db->table($this->table)->where('id', (int) $id)->where('brand_id', $brandId)->update(array(
                'status' => 'submitted',
                'reason' => (string) $details['disposal_reason'],
                'details_json' => $this->encode($details),
                'updated_by_user_id' => $this->actorId($user),
                'updated_at' => $now,
            ));
            $this->recordTransition($user, (int) $id, (string) $row['asset_id'], 'draft', 'submitted', 'asset.disposal.submitted', 'Disposal request submitted.');
            return $this->decorate($user, $this->rawCase($brandId, (int) $id), true);
        });
    }

    public function startReview(array $user, $id, array $data = array())
    {
        $this->assertApprover($user);
        return $this->transition($user, (int) $id, array('submitted'), 'under_review', 'asset.disposal.review_started', (string) ($data['remarks'] ?? $data['note'] ?? 'Review started.'));
    }

    public function approve(array $user, $id, array $data = array())
    {
        $this->assertApprover($user);
        $brandId = $this->brandId($user);
        return $this->transactionResult(function () use ($user, $id, $data, $brandId) {
            $row = $this->rawCase($brandId, (int) $id, true);
            if (!$row || (string) $row['status'] !== 'under_review') {
                throw new \RuntimeException('Only a disposal request under review can be approved.');
            }
            $reg = $this->registration($brandId, (string) $row['asset_id']);
            $reg = $this->lockRegistration((int) $reg['id']);
            $blockers = $this->approvalBlockers($brandId, $reg, (int) $id);
            if ($blockers) {
                throw new \RuntimeException('Disposal approval is blocked: ' . implode(' ', $blockers));
            }
            $details = $this->decode($row['details_json'] ?? '');
            $this->validateRequestDetails($reg, $details);
            $now = date('Y-m-d H:i:s');
            $details['approved_at'] = $now;
            $details['approved_by_user_id'] = $this->actorId($user);
            $details['approved_by_name'] = $this->actorName($user);
            $details['approval_remarks'] = trim((string) ($data['remarks'] ?? $data['note'] ?? ''));
            $details['approval_snapshot'] = array('eligible' => true, 'checked_at' => $now);
            $this->appendTimeline($details, $user, 'approved', 'approved', $details['approval_remarks']);
            $this->db->table($this->table)->where('id', (int) $id)->where('brand_id', $brandId)->update(array(
                'status' => 'approved', 'details_json' => $this->encode($details),
                'updated_by_user_id' => $this->actorId($user), 'updated_at' => $now,
            ));
            $this->recordTransition($user, (int) $id, (string) $row['asset_id'], 'under_review', 'approved', 'asset.disposal.approved', $details['approval_remarks']);
            return $this->decorate($user, $this->rawCase($brandId, (int) $id), true);
        });
    }

    public function reject(array $user, $id, array $data = array())
    {
        $this->assertApprover($user);
        $reason = trim((string) ($data['reason'] ?? $data['remarks'] ?? $data['note'] ?? ''));
        if ($reason === '') {
            throw new \InvalidArgumentException('Rejection reason is required.');
        }
        return $this->transition($user, (int) $id, array('submitted', 'under_review'), 'rejected', 'asset.disposal.rejected', $reason, array('rejection_reason' => $reason));
    }

    public function cancel(array $user, $id, array $data = array())
    {
        $this->assertWorkspaceAccess($user);
        $reason = trim((string) ($data['reason'] ?? $data['remarks'] ?? $data['note'] ?? ''));
        if ($reason === '') {
            throw new \InvalidArgumentException('Cancellation reason is required.');
        }
        $brandId = $this->brandId($user);
        $row = $this->rawCase($brandId, (int) $id);
        if (!$row) {
            throw new \RuntimeException('Disposal request not found.');
        }
        $this->assertRowScope($user, $row);
        $allowed = $this->canApprove($user)
            ? array('draft', 'submitted', 'under_review', 'approved')
            : array('draft', 'submitted');
        return $this->transition($user, (int) $id, $allowed, 'cancelled', 'asset.disposal.cancelled', $reason, array('cancellation_reason' => $reason));
    }

    public function execute(array $user, $id, array $data)
    {
        $this->assertApprover($user);
        $brandId = $this->brandId($user);
        $result = $this->transactionResult(function () use ($user, $id, $data, $brandId) {
            $row = $this->rawCase($brandId, (int) $id, true);
            if (!$row || (string) $row['status'] !== 'approved') {
                throw new \RuntimeException('Execute Disposal is available only after approval.');
            }
            $reg = $this->registration($brandId, (string) $row['asset_id']);
            $reg = $this->lockRegistration((int) $reg['id']);
            $blockers = $this->approvalBlockers($brandId, $reg, (int) $id);
            if ($blockers) {
                throw new \RuntimeException('Disposal execution is blocked: ' . implode(' ', $blockers));
            }
            $details = $this->decode($row['details_json'] ?? '');
            $execution = $this->normalizeExecution($reg, $data, $details);
            $this->validateExecution($reg, $execution, (int) $id);
            $financeRequired = $this->financeRequired($execution);
            $now = date('Y-m-d H:i:s');
            $details['execution'] = $execution;
            $details['pre_disposal_lifecycle_status'] = (string) ($reg['lifecycle_status'] ?? 'available');
            $details['finance_required'] = $financeRequired;
            $details['finance_status'] = $financeRequired ? 'not_sent' : 'not_required';
            $details['executed_at'] = $now;
            $details['executed_by_user_id'] = $this->actorId($user);
            $details['executed_by_name'] = $this->actorName($user);
            $this->appendTimeline($details, $user, 'execute_disposal', 'disposal_in_progress', (string) ($execution['final_remarks'] ?? ''));
            $this->db->table('amserp_asset_registrations')->where('id', (int) $reg['id'])->where('brand_id', $brandId)->update(array(
                'lifecycle_status' => 'disposal_pending',
                'updated_at' => $now,
            ));
            $this->db->table($this->table)->where('id', (int) $id)->where('brand_id', $brandId)->update(array(
                'status' => 'disposal_in_progress',
                'details_json' => $this->encode($details),
                'updated_by_user_id' => $this->actorId($user),
                'updated_at' => $now,
            ));
            $this->recordTransition($user, (int) $id, (string) $row['asset_id'], 'approved', 'disposal_in_progress', 'asset.disposal.execution_recorded', (string) ($execution['final_remarks'] ?? ''));
            return array('finance_required' => $financeRequired);
        });

        if (!empty($result['finance_required'])) {
            try {
                return $this->sendToFinance($user, (int) $id, array('auto' => true));
            } catch (\Throwable $e) {
                $row = $this->rawCase($brandId, (int) $id);
                if ($row) {
                    $details = $this->decode($row['details_json'] ?? '');
                    $details['finance_status'] = 'error';
                    $details['finance_error'] = $e->getMessage();
                    $this->db->table($this->table)->where('id', (int) $id)->where('brand_id', $brandId)->update(array(
                        'details_json' => $this->encode($details),
                        'updated_at' => date('Y-m-d H:i:s'),
                    ));
                }
                log_message('error', 'AMS disposal accounting handoff after execute failed: {message}', array('message' => $e->getMessage()));
                $case = $this->findCase($user, (int) $id);
                $case['finance_handoff_error'] = $e->getMessage();
                return $case;
            }
        }
        return $this->findCase($user, (int) $id);
    }

    public function sendToFinance(array $user, $id, array $data = array())
    {
        $this->assertApprover($user);
        $lockName = 'ams_disposal_finance_' . $this->brandId($user) . '_' . (int) $id;
        $this->acquireNamedLock($lockName, 15);
        try {
            return $this->sendToFinanceUnlocked($user, $id, $data);
        } finally {
            $this->releaseNamedLock($lockName);
        }
    }

    protected function sendToFinanceUnlocked(array $user, $id, array $data = array())
    {
        $this->assertApprover($user);
        $brandId = $this->brandId($user);
        $row = $this->rawCase($brandId, (int) $id);
        if (!$row || !in_array((string) $row['status'], array('disposal_in_progress', 'finance_pending'), true)) {
            throw new \RuntimeException('Finance handoff is not available in the current disposal stage.');
        }
        $details = $this->decode($row['details_json'] ?? '');
        if ((string) $row['status'] === 'finance_pending'
            && in_array((string) ($details['finance_status'] ?? ''), array('sent', 'pending', 'confirmed'), true)
        ) {
            return $this->findCase($user, (int) $id);
        }
        $execution = is_array($details['execution'] ?? null) ? $details['execution'] : array();
        if (!$this->financeRequired($execution)) {
            throw new \RuntimeException('Finance involvement is not required for this disposal.');
        }
        if (!$this->documentsForTicket($brandId, (int) $id)) {
            throw new \RuntimeException('Attach disposal evidence before sending the case to Finance.');
        }
        $attempt = max(1, (int) ($details['finance_attempt'] ?? 0) + 1);
        $details['finance_attempt'] = $attempt;
        $details['finance_last_attempt_at'] = date('Y-m-d H:i:s');
        $this->db->table($this->table)->where('id', (int) $id)->where('brand_id', $brandId)->update(array(
            'details_json' => $this->encode($details),
            'updated_at' => date('Y-m-d H:i:s'),
        ));
        try {
            $finance = (new AssetLifecycleFinanceService())->sendToFinance($user, 'disposal', (int) $id, array(
                'idempotency_key' => 'disposal:' . (int) $id . ':v' . $attempt,
                'notes' => (string) ($data['notes'] ?? $execution['final_remarks'] ?? ''),
            ));
        } catch (\Throwable $e) {
            $details['finance_status'] = 'error';
            $details['finance_error'] = $e->getMessage();
            $details['finance_last_attempt_at'] = date('Y-m-d H:i:s');
            $this->db->table($this->table)->where('id', (int) $id)->where('brand_id', $brandId)->update(array(
                'details_json' => $this->encode($details), 'updated_at' => date('Y-m-d H:i:s'),
            ));
            throw $e;
        }
        $row = $this->rawCase($brandId, (int) $id);
        $details = $this->decode($row['details_json'] ?? '');
        $details['finance_required'] = true;
        $details['finance_status'] = (string) ($finance['finance_status'] ?? 'sent');
        $details['finance_request_id'] = (int) ($finance['erp_finance_request_id'] ?? 0);
        $details['finance_request_no'] = (string) ($finance['erp_finance_request_no'] ?? '');
        $details['erp_request_id'] = (int) ($finance['erp_finance_request_id'] ?? 0);
        $details['finance_sent_at'] = (string) ($finance['submitted_at'] ?? date('Y-m-d H:i:s'));
        $this->appendTimeline($details, $user, 'sent_to_finance', 'finance_pending', 'Disposal details and evidence sent to Finance.');
        $this->db->table($this->table)->where('id', (int) $id)->where('brand_id', $brandId)->update(array(
            'status' => 'finance_pending',
            'details_json' => $this->encode($details),
            'updated_by_user_id' => $this->actorId($user),
            'updated_at' => date('Y-m-d H:i:s'),
        ));
        $this->recordTransition($user, (int) $id, (string) $row['asset_id'], (string) $row['status'], 'finance_pending', 'asset.disposal.finance_sent', 'Finance handoff created.');
        return $this->findCase($user, (int) $id);
    }

    public function syncFinance(array $user, $id)
    {
        $this->assertApprover($user);
        $brandId = $this->brandId($user);
        $row = $this->rawCase($brandId, (int) $id);
        if (!$row || (string) $row['status'] !== 'finance_pending') {
            throw new \RuntimeException('This disposal is not waiting for Finance.');
        }
        $details = $this->decode($row['details_json'] ?? '');
        $requestId = (int) ($details['finance_request_id'] ?? 0);
        if ($requestId <= 0) {
            throw new \RuntimeException('Finance request reference is missing. Retry the Finance handoff.');
        }
        $erp = $this->erpDb();
        $financeRow = $erp->table('erp_requests')->where('id', $requestId)->get(1)->getRowArray();
        if (!$financeRow) {
            throw new \RuntimeException('The linked Finance request could not be found.');
        }
        $approval = strtolower(trim((string) ($financeRow['approval_status'] ?? '')));
        $fulfillment = strtolower(trim((string) ($financeRow['fulfillment_status'] ?? '')));
        $requestStatus = strtolower(trim((string) ($financeRow['request_status'] ?? '')));
        $rejected = in_array($approval, array('rejected', 'declined', 'cancelled'), true)
            || in_array($fulfillment, array('rejected', 'declined', 'cancelled', 'finance_rejected'), true);
        $confirmed = in_array($approval, array('approved', 'accepted', 'confirmed'), true)
            || in_array($fulfillment, array('approved', 'acknowledged', 'paid', 'payment_completed', 'refund_completed', 'completed', 'settled', 'writeoff_completed', 'accounting_completed'), true)
            || in_array($requestStatus, array('approved', 'completed', 'settled'), true);
        $now = date('Y-m-d H:i:s');
        $details['finance_approval_status'] = $approval;
        $details['finance_fulfillment_status'] = $fulfillment;
        $details['finance_request_status'] = $requestStatus;
        $details['finance_synced_at'] = $now;
        if ($rejected) {
            $details['finance_status'] = 'rejected';
            $this->appendTimeline($details, $user, 'finance_rejected', 'finance_pending', 'Finance rejected or cancelled the disposal handoff.');
        } elseif ($confirmed) {
            $details['finance_status'] = 'confirmed';
            $details['finance_confirmed_at'] = $now;
            $this->appendTimeline($details, $user, 'finance_confirmed', 'finance_pending', 'Finance confirmed the disposal handoff.');
        } else {
            $details['finance_status'] = 'pending';
        }
        $nextStatus = $rejected ? 'disposal_in_progress' : 'finance_pending';
        $this->db->table($this->table)->where('id', (int) $id)->where('brand_id', $brandId)->update(array(
            'status' => $nextStatus,
            'details_json' => $this->encode($details),
            'updated_by_user_id' => $this->actorId($user),
            'updated_at' => $now,
        ));
        if ($rejected) {
            $this->recordTransition($user, (int) $id, (string) $row['asset_id'], 'finance_pending', 'disposal_in_progress', 'asset.disposal.finance_rejected', 'Finance rejected or cancelled the handoff; corrected evidence may be resubmitted.');
        }
        $this->db->table('amserp_finance_handoffs')
            ->where('brand_id', $brandId)->where('source_type', 'disposal')->where('source_id', (int) $id)
            ->update(array('status' => $confirmed ? 'acknowledged' : ($rejected ? 'rejected' : 'sent'), 'updated_at' => $now));
        return $this->findCase($user, (int) $id);
    }

    /**
     * AMS confirms the shared ERP Finance request when Finance is unavailable
     * through the guarded Asset Management fallback. Unlocks disposal completion.
     */
    public function confirmFinance(array $user, $id, array $data = array())
    {
        $this->assertApprover($user);
        $brandId = $this->brandId($user);
        $row = $this->rawCase($brandId, (int) $id);
        if (!$row || (string) $row['status'] !== 'finance_pending') {
            throw new \RuntimeException('This disposal is not waiting for Finance confirmation.');
        }
        $details = $this->decode($row['details_json'] ?? '');
        if ((string) ($details['finance_status'] ?? '') === 'confirmed') {
            return $this->findCase($user, (int) $id);
        }
        (new AssetLifecycleFinanceService())->amsConfirmHandoff($user, 'disposal', (int) $id, $data);
        $row = $this->rawCase($brandId, (int) $id);
        $details = $this->decode($row['details_json'] ?? '');
        $details['finance_status'] = 'confirmed';
        $details['finance_confirmed_at'] = date('Y-m-d H:i:s');
        $details['ams_self_confirmed'] = true;
        $this->appendTimeline($details, $user, 'finance_confirmed', 'finance_pending', 'Finance handoff confirmed in Asset Management (shared ERP request updated).');
        $this->db->table($this->table)->where('id', (int) $id)->where('brand_id', $brandId)->update(array(
            'status' => 'finance_pending',
            'details_json' => $this->encode($details),
            'updated_by_user_id' => $this->actorId($user),
            'updated_at' => date('Y-m-d H:i:s'),
        ));
        $this->recordTransition($user, (int) $id, (string) $row['asset_id'], 'finance_pending', 'finance_pending', 'asset.disposal.finance_confirmed', 'AMS confirmed Finance handoff on ERP request.');
        return $this->findCase($user, (int) $id);
    }

    public function complete(array $user, $id, array $data = array())
    {
        $this->assertApprover($user);
        $brandId = $this->brandId($user);
        return $this->transactionResult(function () use ($user, $id, $data, $brandId) {
            $row = $this->rawCase($brandId, (int) $id, true);
            if (!$row) {
                throw new \RuntimeException('Disposal request not found.');
            }
            if ((string) $row['status'] === 'completed') {
                return $this->decorate($user, $row, true);
            }
            if (!in_array((string) $row['status'], array('disposal_in_progress', 'finance_pending'), true)) {
                throw new \RuntimeException('The disposal is not ready for completion.');
            }
            $details = $this->decode($row['details_json'] ?? '');
            $execution = is_array($details['execution'] ?? null) ? $details['execution'] : array();
            if (!$execution) {
                throw new \RuntimeException('Record the final disposal execution before completion.');
            }
            if ($this->financeRequired($execution) && (string) ($details['finance_status'] ?? '') !== 'confirmed') {
                throw new \RuntimeException('Required accounting / Finance confirmation must be completed before disposal can be closed.');
            }
            if (!$this->documentsForTicket($brandId, (int) $id)) {
                throw new \RuntimeException('At least one disposal proof document is required before completion.');
            }
            $reg = $this->registration($brandId, (string) $row['asset_id']);
            $reg = $this->lockRegistration((int) $reg['id']);
            if (strtolower((string) ($reg['lifecycle_status'] ?? '')) === 'disposed') {
                // Idempotent recovery for a previous transaction whose ticket update failed.
                $this->db->table($this->table)->where('id', (int) $id)->update(array('status' => 'completed', 'updated_at' => date('Y-m-d H:i:s')));
                return $this->decorate($user, $this->rawCase($brandId, (int) $id), true);
            }

            $now = date('Y-m-d H:i:s');
            $activeAssignments = $this->db->table('amserp_asset_assignments')
                ->where('brand_id', $brandId)->where('registration_id', (int) $reg['id'])
                ->where('assignment_status', 'active')->where('deleted', 0)->get()->getResultArray();
            foreach ($activeAssignments as $assignment) {
                $this->db->table('amserp_asset_assignments')->where('id', (int) $assignment['id'])->update(array(
                    'assignment_status' => 'returned',
                    'ended_at' => $now,
                    'condition_note' => 'Recovered for disposal',
                    'notes' => trim((string) (($assignment['notes'] ?? '') . "\nClosed by disposal " . (string) $row['ticket_no'])),
                    'updated_at' => $now,
                ));
            }

            $this->closeOpenLifecycleWork($brandId, (int) $reg['id'], (string) $reg['display_asset_id'], (string) $row['ticket_no'], $now);
            $meta = $this->decode($reg['digital_meta_json'] ?? '');
            $meta['disposal'] = array(
                'ticket_id' => (int) $id,
                'ticket_no' => (string) $row['ticket_no'],
                'completed_at' => $now,
                'method' => (string) ($execution['final_disposal_method'] ?? $details['disposal_method'] ?? ''),
                'reference_no' => (string) ($execution['reference_number'] ?? ''),
            );
            if ((string) $reg['asset_nature'] === 'digital') {
                $meta['assigned_seats'] = 0;
                $meta['available_seats'] = 0;
                $meta['status'] = 'discontinued';
                if (is_array($meta['renewal'] ?? null)) {
                    $meta['renewal']['auto_renewal'] = false;
                    $meta['renewal']['status'] = 'discontinued';
                }
            }
            $this->db->table('amserp_asset_registrations')->where('id', (int) $reg['id'])->where('brand_id', $brandId)->update(array(
                'lifecycle_status' => 'disposed',
                'employee_assignment_status' => 'unassigned',
                'active_assignment_id' => null,
                'assignment_scope' => 'unassigned',
                'digital_meta_json' => $this->encode($meta),
                'updated_at' => $now,
            ));

            $details['completed_at'] = $now;
            $details['completed_by_user_id'] = $this->actorId($user);
            $details['completed_by_name'] = $this->actorName($user);
            $details['completion_remarks'] = trim((string) ($data['remarks'] ?? $data['note'] ?? ''));
            $this->appendTimeline($details, $user, 'completed', 'completed', $details['completion_remarks']);
            $this->db->table($this->table)->where('id', (int) $id)->where('brand_id', $brandId)->update(array(
                'status' => 'completed',
                'resolution' => $details['completion_remarks'],
                'details_json' => $this->encode($details),
                'updated_by_user_id' => $this->actorId($user),
                'updated_at' => $now,
            ));
            $this->recordTransition($user, (int) $id, (string) $row['asset_id'], (string) $row['status'], 'completed', 'asset.disposal.completed', $details['completion_remarks']);
            try {
                (new AssetRegistryModel())->enqueueAssetsTagDisposal($reg, array(
                    'ticket_id' => (int) $id,
                    'ticket_no' => (string) $row['ticket_no'],
                    'reason' => (string) ($details['disposal_reason'] ?? $row['reason'] ?? 'AMS disposal completed'),
                    'method' => (string) ($execution['final_disposal_method'] ?? $details['disposal_method'] ?? 'retire'),
                ));
            } catch (\Throwable $e) {
                log_message('error', 'AMS disposal AssetsTag sync: {message}', array('message' => $e->getMessage()));
            }
            return $this->decorate($user, $this->rawCase($brandId, (int) $id), true);
        });
    }

    /**
     * Finance write-back after the disposal journal is posted.
     * Completes the AMS case without requiring a human Asset Admin click.
     */
    public function applyRemoteFinancePosting(array $payload)
    {
        $this->ensureSchema();
        $ticketId = (int) ($payload['ams_disposal_id'] ?? ($payload['source_id'] ?? ($payload['ticket_id'] ?? 0)));
        $erpRequestId = (int) ($payload['erp_request_id'] ?? ($payload['finance_request_id'] ?? 0));
        $brandId = (int) ($payload['brand_id'] ?? ($payload['company_id'] ?? 0));
        $row = $this->findCaseForFinanceWriteback($brandId, $ticketId, $erpRequestId);
        if (!$row) {
            return array('updated' => false, 'completed' => false, 'reason' => 'AMS disposal ticket not found.');
        }

        $brandId = (int) ($row['brand_id'] ?? $brandId);
        $ticketId = (int) ($row['id'] ?? $ticketId);
        $user = array(
            'id' => (int) ($payload['user_id'] ?? 0),
            'brand_id' => $brandId,
            'full_name' => (string) ($payload['actor_name'] ?? 'Finance'),
            'role' => 'admin',
        );

        $decision = strtolower(trim((string) ($payload['decision'] ?? 'posted')));
        $details = $this->decode($row['details_json'] ?? '');
        $details['finance_status'] = $decision === 'rejected' ? 'rejected' : 'confirmed';
        $details['finance_voucher_id'] = (int) ($payload['voucher_id'] ?? ($payload['finance_voucher_id'] ?? 0));
        $details['finance_voucher_no'] = (string) ($payload['voucher_no'] ?? ($payload['finance_voucher_no'] ?? ''));
        $details['finance_posting_date'] = (string) ($payload['posting_date'] ?? date('Y-m-d'));
        $details['finance_proceeds'] = (float) ($payload['proceeds'] ?? ($payload['net_proceeds'] ?? 0));
        $details['finance_gain_loss'] = (float) ($payload['gain_loss'] ?? 0);
        $details['finance_confirmed_at'] = date('Y-m-d H:i:s');
        if ($erpRequestId > 0) {
            $details['erp_request_id'] = $erpRequestId;
            if (empty($details['finance_request_id'])) {
                $details['finance_request_id'] = $erpRequestId;
            }
        }
        $note = $decision === 'rejected'
            ? 'Finance rejected the disposal accounting request.'
            : ('Finance posted disposal journal ' . ($details['finance_voucher_no'] !== '' ? $details['finance_voucher_no'] : '#' . $details['finance_voucher_id']) . '.');
        $this->appendTimeline($details, $user, $decision === 'rejected' ? 'finance_rejected' : 'finance_posted', (string) $row['status'], $note);
        $this->db->table($this->table)->where('id', $ticketId)->where('brand_id', $brandId)->update(array(
            'details_json' => $this->encode($details),
            'updated_by_user_id' => $this->actorId($user),
            'updated_at' => date('Y-m-d H:i:s'),
        ));

        if ($decision === 'rejected') {
            return array('updated' => true, 'completed' => false, 'finance_status' => 'rejected', 'ams_disposal_id' => $ticketId);
        }
        if ((string) $row['status'] === 'completed') {
            return array('updated' => true, 'completed' => true, 'already_completed' => true, 'ams_disposal_id' => $ticketId);
        }

        try {
            $completed = $this->complete($user, $ticketId, array(
                'remarks' => $note,
                'note' => $note,
            ));
            return array(
                'updated' => true,
                'completed' => true,
                'finance_status' => 'confirmed',
                'ams_disposal_id' => $ticketId,
                'case' => $completed,
            );
        } catch (\Throwable $e) {
            log_message('error', 'AMS disposal auto-complete after Finance posting failed: ' . $e->getMessage());
            return array(
                'updated' => true,
                'completed' => false,
                'finance_status' => 'confirmed',
                'ams_disposal_id' => $ticketId,
                'reason' => $e->getMessage(),
            );
        }
    }

    protected function findCaseForFinanceWriteback($brandId, $ticketId, $erpRequestId)
    {
        $brandId = (int) $brandId;
        $ticketId = (int) $ticketId;
        $erpRequestId = (int) $erpRequestId;
        if ($ticketId > 0 && $brandId > 0) {
            $row = $this->rawCase($brandId, $ticketId);
            if ($row) {
                return $row;
            }
        }
        if ($ticketId > 0) {
            $row = $this->db->table($this->table)
                ->where('id', $ticketId)
                ->where('ticket_type', 'disposal')
                ->where('deleted', 0)
                ->get(1)->getRowArray();
            if ($row) {
                return $row;
            }
        }
        if ($erpRequestId <= 0) {
            return null;
        }
        $builder = $this->db->table($this->table)
            ->where('ticket_type', 'disposal')
            ->where('deleted', 0)
            ->groupStart()
                ->like('details_json', '"finance_request_id":' . $erpRequestId)
                ->orLike('details_json', '"erp_request_id":' . $erpRequestId)
            ->groupEnd()
            ->orderBy('id', 'DESC');
        if ($brandId > 0) {
            $builder->where('brand_id', $brandId);
        }
        return $builder->get(1)->getRowArray();
    }

    public function uploadDocument(array $user, $id, array $file, $docType = 'other', $notes = '')
    {
        $this->assertWorkspaceAccess($user);
        $this->validateUpload($file);
        $brandId = $this->brandId($user);
        $mapped = strtolower(trim((string) $docType));
        if (!in_array($mapped, array('receipt', 'invoice', 'other'), true)) {
            $mapped = 'other';
        }
        $storedPath = '';
        try {
            return $this->transactionResult(function () use ($user, $id, $file, $mapped, $notes, $brandId, &$storedPath) {
                $row = $this->rawCase($brandId, (int) $id, true);
                if (!$row) {
                    throw new \RuntimeException('Disposal request not found.');
                }
                $this->assertRowScope($user, $row);
                if (in_array((string) $row['status'], array('completed', 'rejected', 'cancelled'), true)) {
                    throw new \RuntimeException('Documents cannot be added to a closed disposal request.');
                }
                $this->storeDocument($user, $row, $file, $mapped, $notes, $storedPath);
                $this->recordTransition($user, (int) $id, (string) $row['asset_id'], (string) $row['status'], (string) $row['status'], 'asset.disposal.document_uploaded', (string) $notes);
                return $this->decorate($user, $this->rawCase($brandId, (int) $id), true);
            });
        } catch (\Throwable $e) {
            if ($storedPath !== '' && is_file($storedPath)) {
                @unlink($storedPath);
            }
            throw $e;
        }
    }

    protected function storeDocument(array $user, array $row, array $file, $docType, $notes, &$storedPath)
    {
        $brandId = (int) ($row['brand_id'] ?? 0);
        $registration = $this->db->table('amserp_asset_registrations')
            ->where('brand_id', $brandId)
            ->where('display_asset_id', (string) $row['asset_id'])
            ->where('deleted', 0)
            ->get(1)->getRowArray();
        if (!$registration) {
            throw new \RuntimeException('The disposal asset registration could not be found.');
        }
        (new SchemaInstaller())->ensureAssetDocumentsTable($this->db);
        $storedFile = \App\Libraries\AssetManagement\AmsFileStorage::storeUpload($file, $user, 'disposals', (int) $row['id'], (string) $docType);
        $storedPath = $storedFile['absolute_path'];
        $storedName = $storedFile['stored_name'];
        $relativePath = $storedFile['relative_path'];
        $mime = $this->detectMime($storedPath, (string) ($file['type'] ?? ''));
        $inserted = $this->db->table('amserp_asset_documents')->insert(array(
            'brand_id' => $brandId,
            'registration_id' => (int) $registration['id'],
            'display_asset_id' => (string) $registration['display_asset_id'],
            'doc_type' => (string) $docType,
            'file_name' => (string) ($file['name'] ?? $storedName),
            'stored_name' => $storedName,
            'relative_path' => $relativePath,
            'mime_type' => $mime,
            'file_size' => (int) ($file['size'] ?? filesize($storedPath)),
            'notes' => trim((string) $notes),
            'ops_ticket_id' => (int) $row['id'],
            'uploaded_by_user_id' => $this->actorId($user),
            'uploaded_by_name' => $this->actorName($user),
            'created_at' => date('Y-m-d H:i:s'),
            'deleted' => 0,
        ));
        if (!$inserted) {
            throw new \RuntimeException('Failed to register the disposal evidence document.');
        }
    }

    protected function detectMime($path, $fallback = '')
    {
        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            $mime = $finfo ? (string) @finfo_file($finfo, (string) $path) : '';
            if ($finfo) {
                @finfo_close($finfo);
            }
            if ($mime !== '') {
                return $mime;
            }
        }
        return trim((string) $fallback);
    }

    protected function validateUpload(array $file)
    {
        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_file($tmp)) {
            throw new \InvalidArgumentException('Select a valid supporting file.');
        }
        $size = (int) ($file['size'] ?? filesize($tmp));
        if ($size <= 0 || $size > 10485760) {
            throw new \InvalidArgumentException('Supporting files must be between 1 byte and 10 MB.');
        }
        $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        $allowedMimes = array(
            'pdf' => array('application/pdf'),
            'png' => array('image/png'),
            'jpg' => array('image/jpeg'),
            'jpeg' => array('image/jpeg'),
            'webp' => array('image/webp'),
            'doc' => array('application/msword', 'application/CDFV2', 'application/x-ole-storage'),
            'docx' => array('application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'),
        );
        if (!isset($allowedMimes[$extension])) {
            throw new \InvalidArgumentException('Only PDF, image, DOC, and DOCX evidence files are allowed.');
        }
        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            $mime = $finfo ? (string) @finfo_file($finfo, $tmp) : '';
            if ($finfo) {
                @finfo_close($finfo);
            }
            if ($mime !== '' && !in_array($mime, $allowedMimes[$extension], true)) {
                throw new \InvalidArgumentException('The uploaded file content does not match its extension.');
            }
        }
    }

    public function financeContext(array $user, $id)
    {
        $row = $this->findCase($user, (int) $id);
        $details = is_array($row['details'] ?? null) ? $row['details'] : array();
        $execution = is_array($details['execution'] ?? null) ? $details['execution'] : array();
        $docs = is_array($row['documents'] ?? null) ? $row['documents'] : array();
        $first = $docs ? $docs[0] : array();
        $currency = (string) ($execution['currency'] ?? 'INR');
        if (!preg_match('/^[A-Z]{3}$/', $currency)) {
            throw new \InvalidArgumentException('Currency must be a valid three-letter code.');
        }
        $amountType = (string) ($execution['amount_type'] ?? 'none');
        $disposalAmount = (float) ($execution['disposal_amount'] ?? 0);
        $disposalExpense = (float) ($execution['disposal_expense'] ?? 0);
        $bookValue = (float) ($execution['book_value'] ?? 0);
        $amount = $amountType === 'expense'
            ? $disposalExpense
            : ($disposalAmount > 0 ? $disposalAmount : ($disposalExpense > 0 ? $disposalExpense : $bookValue));
        return array(
            'parent' => $row,
            'request_no' => (string) $row['ticket_no'],
            'asset_id' => (string) $row['asset_id'],
            'asset_name' => (string) $row['asset_name'],
            'asset_type' => (string) $row['asset_nature'],
            'assigned_employee' => (string) ($row['employee_name'] ?? ''),
            'department' => (string) ($details['department_name'] ?? ''),
            'requestor' => (string) ($details['submitted_by_name'] ?? $row['created_by_name'] ?? ''),
            'vendor' => (string) ($execution['party_name'] ?? ''),
            'description' => 'Asset disposal — ' . str_replace('_', ' ', (string) ($execution['final_disposal_method'] ?? $details['disposal_method'] ?? '')),
            'completion_date' => (string) ($execution['disposal_date'] ?? ''),
            'amount' => $amount,
            'tax' => 0,
            'total' => $amount,
            'invoice_no' => (string) ($execution['reference_number'] ?? ''),
            'receipt_path' => (string) ($first['relative_path'] ?? ''),
            'receipt_name' => (string) ($first['file_name'] ?? ''),
            'currency' => (string) ($execution['currency'] ?? 'INR'),
            'registration_id' => (int) ($details['registration_id'] ?? 0),
            'title' => 'Asset disposal accounting — ' . (string) $row['asset_name'],
            'notes' => (string) ($execution['final_remarks'] ?? ''),
            'documents' => $docs,
            'disposal_method' => (string) ($execution['final_disposal_method'] ?? ''),
            'amount_type' => $amountType,
            'disposal_amount' => $disposalAmount,
            'disposal_expense' => $disposalExpense,
            'book_value' => $bookValue,
            'accounting_write_off' => !empty($execution['accounting_write_off']),
            'requires_zero_value_handoff' => $bookValue > 0
                || !empty($execution['accounting_write_off'])
                || (string) ($execution['final_disposal_method'] ?? '') === 'write_off',
        );
    }

    protected function transition(array $user, $id, array $fromStatuses, $toStatus, $eventType, $note, array $detailPatch = array())
    {
        $brandId = $this->brandId($user);
        return $this->transactionResult(function () use ($user, $id, $fromStatuses, $toStatus, $eventType, $note, $detailPatch, $brandId) {
            $row = $this->rawCase($brandId, (int) $id, true);
            if (!$row) {
                throw new \RuntimeException('Disposal request not found.');
            }
            $this->assertRowScope($user, $row);
            $from = (string) $row['status'];
            if (!in_array($from, $fromStatuses, true)) {
                throw new \RuntimeException('This action is not allowed in the current disposal stage.');
            }
            $details = array_merge($this->decode($row['details_json'] ?? ''), $detailPatch);
            $this->appendTimeline($details, $user, $eventType, $toStatus, $note);
            $now = date('Y-m-d H:i:s');
            $this->db->table($this->table)->where('id', (int) $id)->where('brand_id', $brandId)->update(array(
                'status' => $toStatus,
                'resolution' => in_array($toStatus, array('rejected', 'cancelled'), true) ? $note : (string) ($row['resolution'] ?? ''),
                'details_json' => $this->encode($details),
                'updated_by_user_id' => $this->actorId($user),
                'updated_at' => $now,
            ));
            $this->recordTransition($user, (int) $id, (string) $row['asset_id'], $from, $toStatus, $eventType, $note);
            return $this->decorate($user, $this->rawCase($brandId, (int) $id), true);
        });
    }

    protected function decorate(array $user, array $row, $withDetail)
    {
        $details = $this->decode($row['details_json'] ?? '');
        $row['id'] = (int) $row['id'];
        $row['employee_user_id'] = (int) ($row['employee_user_id'] ?? 0);
        $row['details'] = $details;
        unset($row['details_json']);
        $row['status_label'] = $this->statusLabel((string) $row['status']);
        $row['method_label'] = $this->methodLabel((string) ($details['execution']['final_disposal_method'] ?? $details['disposal_method'] ?? ''));
        $row['estimated_value'] = (float) ($details['estimated_value'] ?? 0);
        $row['asset_condition'] = (string) ($details['asset_condition'] ?? '');
        $row['department_name'] = (string) ($details['department_name'] ?? '');
        $row['finance_required'] = !empty($details['finance_required']);
        $row['finance_status'] = (string) ($details['finance_status'] ?? 'not_required');
        $row['is_terminal'] = in_array((string) $row['status'], self::$terminalStatuses, true);
        $row['available_actions'] = $this->availableActions($user, $row);
        if ($withDetail) {
            $row['documents'] = $this->documentsForTicket((int) $row['brand_id'], (int) $row['id']);
            $reg = $this->registration((int) $row['brand_id'], (string) $row['asset_id']);
            $row['eligibility'] = array(
                'eligible_for_approval' => count($this->approvalBlockers((int) $row['brand_id'], $reg, (int) $row['id'])) === 0,
                'blockers' => $this->approvalBlockers((int) $row['brand_id'], $reg, (int) $row['id']),
            );
        }
        return $row;
    }

    protected function availableActions(array $user, array $row)
    {
        $status = (string) $row['status'];
        $admin = $this->canApprove($user);
        if (!$admin) {
            if ($status === 'draft') {
                return array('edit', 'submit', 'cancel', 'upload_document');
            }
            if ($status === 'submitted') {
                return array('cancel', 'upload_document');
            }
            return array();
        }
        $map = array(
            'draft' => array('edit', 'submit', 'cancel', 'upload_document'),
            'submitted' => array('start_review', 'reject', 'cancel', 'upload_document'),
            'under_review' => array('approve', 'reject', 'cancel', 'upload_document'),
            'approved' => array('execute', 'cancel', 'upload_document'),
            'disposal_in_progress' => array('complete', 'upload_document'),
            'finance_pending' => array('sync_finance', 'complete', 'upload_document'),
        );
        $actions = $map[$status] ?? array();
        $details = is_array($row['details'] ?? null) ? $row['details'] : array();
        if ($status === 'disposal_in_progress' && !empty($details['finance_required'])) {
            $actions = array('send_finance', 'upload_document');
        }
        if ($status === 'finance_pending') {
            $financeStatus = (string) ($details['finance_status'] ?? '');
            if ($financeStatus === 'confirmed') {
                $actions = array('complete', 'upload_document');
            } else {
                $cap = $this->financeCapability($user);
                if (!empty($cap['ams_fallback_ok'])) {
                    $actions = array('confirm_finance', 'upload_document');
                } else {
                    $actions = array('sync_finance', 'upload_document');
                }
            }
        }
        return $actions;
    }

    protected function normalizeRequestDetails(array $reg, array $data)
    {
        $nature = (string) $reg['asset_nature'];
        $method = strtolower(trim((string) ($data['disposal_method'] ?? $data['method'] ?? '')));
        return array(
            'registration_id' => (int) $reg['id'],
            'asset_nature' => $nature,
            'asset_condition' => strtolower(trim((string) ($data['asset_condition'] ?? ''))),
            'disposal_reason' => trim((string) ($data['disposal_reason'] ?? $data['reason'] ?? '')),
            'disposal_method' => $method,
            'estimated_value' => $this->nonNegative($data['estimated_value'] ?? 0, 'Estimated value'),
            'remarks' => trim((string) ($data['remarks'] ?? '')),
        );
    }

    protected function validateRequestDetails(array $reg, array $details)
    {
        $condition = strtolower(trim((string) ($details['asset_condition'] ?? '')));
        if (!in_array($condition, self::$conditions, true)) {
            throw new \InvalidArgumentException('Select a valid asset condition.');
        }
        if (trim((string) ($details['disposal_reason'] ?? '')) === '') {
            throw new \InvalidArgumentException('Disposal reason is required.');
        }
        $this->validateMethod((string) $reg['asset_nature'], (string) ($details['disposal_method'] ?? ''));
        $this->nonNegative($details['estimated_value'] ?? 0, 'Estimated value');
    }

    protected function normalizeExecution(array $reg, array $data, array $details)
    {
        $method = strtolower(trim((string) ($data['final_disposal_method'] ?? $data['disposal_method'] ?? $details['disposal_method'] ?? '')));
        $disposalAmount = $this->nonNegative($data['disposal_amount'] ?? $data['amount'] ?? 0, 'Disposal amount');
        $disposalExpense = $this->nonNegative($data['disposal_expense'] ?? 0, 'Disposal expense');
        $amountType = strtolower(trim((string) ($data['amount_type'] ?? 'none')));
        if (!in_array($amountType, array('none', 'sale', 'scrap', 'refund', 'expense'), true)) {
            $amountType = 'none';
        }
        if ($amountType === 'none') {
            if ($method === 'sell') {
                $amountType = 'sale';
            } elseif ($method === 'scrap' && $disposalAmount > 0) {
                $amountType = 'scrap';
            } elseif ($method === 'return_to_vendor' && $disposalAmount > 0) {
                $amountType = 'refund';
            } elseif ($disposalExpense > 0) {
                $amountType = 'expense';
            }
        }
        $bookValue = $this->nonNegative(
            $data['book_value'] ?? $data['remaining_book_value'] ?? $details['estimated_value'] ?? 0,
            'Book / remaining value'
        );
        return array(
            'disposal_date' => trim((string) ($data['disposal_date'] ?? '')),
            'final_disposal_method' => $method,
            'party_type' => strtolower(trim((string) ($data['party_type'] ?? ''))),
            'party_name' => trim((string) ($data['party_name'] ?? $data['buyer_vendor_recipient'] ?? '')),
            'party_contact' => trim((string) ($data['party_contact'] ?? '')),
            'party_address' => trim((string) ($data['party_address'] ?? '')),
            'book_value' => $bookValue,
            'amount_type' => $amountType,
            'disposal_amount' => $disposalAmount,
            'disposal_expense' => $disposalExpense,
            'currency' => strtoupper(trim((string) ($data['currency'] ?? 'INR'))) ?: 'INR',
            'accounting_write_off' => !empty($data['accounting_write_off']) || $method === 'write_off',
            'reference_number' => trim((string) ($data['reference_number'] ?? '')),
            'final_remarks' => trim((string) ($data['final_remarks'] ?? '')),
            'physical_custody_confirmed' => !empty($data['physical_custody_confirmed']),
            'digital_access_confirmed' => !empty($data['digital_access_confirmed']),
        );
    }

    protected function validateExecution(array $reg, array $execution, $ticketId)
    {
        $date = (string) ($execution['disposal_date'] ?? '');
        $parsedDate = \DateTime::createFromFormat('!Y-m-d', $date);
        $dateErrors = \DateTime::getLastErrors();
        $invalidDate = !$parsedDate
            || ($dateErrors !== false && ((int) ($dateErrors['warning_count'] ?? 0) > 0 || (int) ($dateErrors['error_count'] ?? 0) > 0))
            || $parsedDate->format('Y-m-d') !== $date;
        if ($date === '' || $invalidDate) {
            throw new \InvalidArgumentException('A valid disposal date is required.');
        }
        if ($date > date('Y-m-d')) {
            throw new \InvalidArgumentException('Disposal date cannot be in the future.');
        }
        $method = (string) ($execution['final_disposal_method'] ?? '');
        $this->validateMethod((string) $reg['asset_nature'], $method);
        if (in_array($method, array('sell', 'donate', 'return_to_vendor', 'recycle', 'scrap'), true)
            && trim((string) ($execution['party_name'] ?? '')) === ''
        ) {
            throw new \InvalidArgumentException('Buyer, vendor, recycler, or recipient details are required for this disposal method.');
        }
        if ((string) $reg['asset_nature'] === 'physical'
            && $this->activeAssignment((int) $reg['id'])
            && empty($execution['physical_custody_confirmed'])
        ) {
            throw new \InvalidArgumentException('Confirm that the physical asset has been recovered into Asset Management custody before execution.');
        }
        if ((string) $reg['asset_nature'] === 'digital' && empty($execution['digital_access_confirmed'])) {
            throw new \InvalidArgumentException('Confirm that the digital subscription, licence, or account action has been completed.');
        }
        if (trim((string) ($execution['reference_number'] ?? '')) === '') {
            throw new \InvalidArgumentException('Reference number is required.');
        }
        if (trim((string) ($execution['final_remarks'] ?? '')) === '') {
            throw new \InvalidArgumentException('Final remarks are required.');
        }
        $amountType = (string) ($execution['amount_type'] ?? 'none');
        $disposalAmount = (float) ($execution['disposal_amount'] ?? 0);
        $disposalExpense = (float) ($execution['disposal_expense'] ?? 0);
        if ($method === 'sell' && $disposalAmount <= 0) {
            throw new \InvalidArgumentException('Sale amount must be greater than zero for a sold asset.');
        }
        if (in_array($amountType, array('sale', 'scrap', 'refund'), true) && $disposalAmount <= 0) {
            throw new \InvalidArgumentException('The selected receipt amount must be greater than zero.');
        }
        if ($amountType === 'expense' && $disposalExpense <= 0) {
            throw new \InvalidArgumentException('Disposal expense must be greater than zero when expense is selected.');
        }
        if (!$this->documentsForTicket((int) $reg['brand_id'], (int) $ticketId)) {
            throw new \RuntimeException('Upload a receipt, certificate, invoice, acknowledgement, photo, or cancellation proof before executing disposal.');
        }
    }

    protected function validateMethod($nature, $method)
    {
        $method = strtolower(trim((string) $method));
        $allowed = strtolower((string) $nature) === 'digital' ? self::$digitalMethods : self::$physicalMethods;
        if (!in_array($method, $allowed, true)) {
            throw new \InvalidArgumentException('Select a valid disposal method for the asset type.');
        }
    }

    protected function financeRequired(array $execution)
    {
        $method = (string) ($execution['final_disposal_method'] ?? '');
        $amountType = (string) ($execution['amount_type'] ?? 'none');
        $bookValue = (float) ($execution['book_value'] ?? 0);
        return $bookValue > 0
            || $method === 'sell'
            || ($method === 'scrap' && (float) ($execution['disposal_amount'] ?? 0) > 0)
            || ($method === 'return_to_vendor' && (float) ($execution['disposal_amount'] ?? 0) > 0)
            || in_array($amountType, array('sale', 'scrap', 'refund', 'expense'), true)
            || (float) ($execution['disposal_expense'] ?? 0) > 0
            || !empty($execution['accounting_write_off'])
            || $method === 'write_off';
    }

    protected function approvalBlockers($brandId, array $reg, $currentDisposalId)
    {
        $blockers = array();
        $currentDisposal = $this->rawCase((int) $brandId, (int) $currentDisposalId);
        $currentDetails = $currentDisposal ? $this->decode($currentDisposal['details_json'] ?? '') : array();
        $linkedIncidentId = (int) ($currentDetails['linked_incident_id'] ?? 0);
        $allowUnrecoveredLoss = false;
        if ($linkedIncidentId > 0) {
            $incident = $this->db->table($this->table)->where('brand_id', (int) $brandId)->where('id', $linkedIncidentId)->where('ticket_type', 'damage_loss')->where('deleted', 0)->get(1)->getRowArray();
            if ($incident) {
                $incidentDetails = $this->decode($incident['details_json'] ?? '');
                $allowUnrecoveredLoss = in_array((string) ($incidentDetails['incident_type'] ?? ''), array('loss', 'theft'), true)
                    && in_array((string) ($incidentDetails['resolution_action'] ?? ''), array('write_off', 'disposal'), true);
            }
        }
        $registrationStatus = strtolower(trim((string) ($reg['registration_status'] ?? 'registered')));
        $lifecycleStatus = strtolower(trim((string) ($reg['lifecycle_status'] ?? '')));
        if ($registrationStatus === 'unregistered' || $lifecycleStatus === 'lost') {
            $blockers[] = 'The asset is lost/unregistered and is no longer in Asset Management custody, so it cannot be disposed.';
        } elseif (in_array($lifecycleStatus, array('disposed', 'retired'), true)) {
            $blockers[] = 'The asset is already disposed or retired.';
        } elseif ($lifecycleStatus === 'maintenance') {
            $blockers[] = 'The asset lifecycle is still marked under maintenance.';
        }
        $assetId = (string) $reg['display_asset_id'];
        $openOps = $this->db->table($this->table)
            ->select('id,ticket_type,status,ticket_no')
            ->where('brand_id', (int) $brandId)
            ->where('asset_id', $assetId)
            ->where('deleted', 0)
            ->whereNotIn('status', self::$terminalStatuses)
            ->where('id !=', (int) $currentDisposalId)
            ->get()->getResultArray();
        foreach ($openOps as $op) {
            $type = (string) ($op['ticket_type'] ?? '');
            if ($type === 'transfer') {
                $blockers[] = 'Active transfer ' . (string) ($op['ticket_no'] ?? '') . ' must be resolved.';
            } elseif (in_array($type, array('maintenance', 'warranty'), true)) {
                $blockers[] = 'Open repair or warranty case ' . (string) ($op['ticket_no'] ?? '') . ' must be resolved.';
            } elseif ($type === 'damage_loss') {
                if ((int) ($op['id'] ?? 0) !== $linkedIncidentId) {
                    $blockers[] = 'Open incident ' . (string) ($op['ticket_no'] ?? '') . ' must be resolved.';
                }
            } elseif ($type === 'disposal') {
                $blockers[] = 'Another active disposal request already exists.';
            }
        }
        // An active assignment does not block approval. For physical assets the
        // execution step explicitly requires confirmation that custody has been
        // recovered before disposal facts can be recorded. The final completion
        // transaction then ends any remaining active assignment atomically.
        if ($this->db->tableExists('amserp_maintenance_cycles')) {
            $open = $this->db->table('amserp_maintenance_cycles')
                ->where('brand_id', (int) $brandId)->where('registration_id', (int) $reg['id'])
                ->where('deleted', 0)->whereNotIn('status', array('completed', 'closed', 'cancelled', 'rejected'))
                ->countAllResults();
            if ($open > 0) {
                $blockers[] = 'An unresolved maintenance cycle must be closed.';
            }
        }
        if ($this->db->tableExists('amserp_renewal_requests')) {
            $open = $this->db->table('amserp_renewal_requests')
                ->where('brand_id', (int) $brandId)->where('registration_id', (int) $reg['id'])
                ->where('deleted', 0)->whereNotIn('status', array('completed', 'closed', 'cancelled', 'rejected', 'renewed'))
                ->countAllResults();
            if ($open > 0) {
                $blockers[] = 'An unresolved digital renewal must be closed.';
            }
        }
        return array_values(array_unique($blockers));
    }

    protected function closeOpenLifecycleWork($brandId, $registrationId, $assetId, $ticketNo, $now)
    {
        if ($this->db->tableExists('amserp_maintenance_schedules')) {
            $this->db->table('amserp_maintenance_schedules')
                ->where('brand_id', (int) $brandId)->where('registration_id', (int) $registrationId)
                ->where('deleted', 0)->update(array('status' => 'inactive', 'maintenance_required' => 0, 'updated_at' => $now));
        }
        if ($this->db->tableExists('amserp_maintenance_cycles')) {
            $this->db->table('amserp_maintenance_cycles')
                ->where('brand_id', (int) $brandId)->where('registration_id', (int) $registrationId)
                ->where('deleted', 0)->whereNotIn('status', array('completed', 'closed', 'cancelled', 'rejected'))
                ->update(array('status' => 'cancelled', 'completion_notes' => 'Cancelled because asset was disposed under ' . $ticketNo, 'updated_at' => $now));
        }
        if ($this->db->tableExists('amserp_renewal_requests')) {
            $this->db->table('amserp_renewal_requests')
                ->where('brand_id', (int) $brandId)->where('registration_id', (int) $registrationId)
                ->where('deleted', 0)->whereNotIn('status', array('completed', 'closed', 'cancelled', 'rejected', 'renewed'))
                ->update(array('status' => 'cancelled', 'updated_at' => $now));
        }
    }

    protected function documentsForTicket($brandId, $ticketId)
    {
        if (!$this->db->tableExists('amserp_asset_documents')) {
            return array();
        }
        $rows = $this->db->table('amserp_asset_documents')
            ->where('brand_id', (int) $brandId)->where('ops_ticket_id', (int) $ticketId)
            ->where('deleted', 0)->orderBy('id', 'DESC')->get()->getResultArray();
        foreach ($rows as &$doc) {
            $doc['id'] = (int) $doc['id'];
            $doc['download_url'] = site_url('api/v1/asset-management/disposals/' . (int) $ticketId . '/documents/' . (int) $doc['id'] . '/download');
        }
        unset($doc);
        return $rows;
    }

    protected function rawCase($brandId, $id, $forUpdate = false)
    {
        if ($forUpdate) {
            $sql = 'SELECT * FROM `' . $this->table . '` WHERE `brand_id`=? AND `id`=? AND `ticket_type`="disposal" AND `deleted`=0 FOR UPDATE';
            return $this->db->query($sql, array((int) $brandId, (int) $id))->getRowArray();
        }
        return $this->db->table($this->table)->where('brand_id', (int) $brandId)->where('id', (int) $id)
            ->where('ticket_type', 'disposal')->where('deleted', 0)->get(1)->getRowArray();
    }

    protected function registration($brandId, $identity)
    {
        $reg = (new AssetRegistryModel())->findRegistration((int) $brandId, (string) $identity);
        if (!$reg) {
            throw new \RuntimeException('The asset is not registered in Asset Tracking.');
        }
        return $reg;
    }

    protected function acquireNamedLock($name, $timeoutSeconds)
    {
        $row = $this->db->query('SELECT GET_LOCK(?, ?) AS acquired', array((string) $name, (int) $timeoutSeconds))->getRowArray();
        if ((int) ($row['acquired'] ?? 0) !== 1) {
            throw new \RuntimeException('The disposal request is currently being updated. Please retry.');
        }
    }

    protected function releaseNamedLock($name)
    {
        try {
            $this->db->query('SELECT RELEASE_LOCK(?)', array((string) $name));
        } catch (\Throwable $e) {
        }
    }

    protected function lockRegistration($registrationId)
    {
        $row = $this->db->query(
            'SELECT * FROM `amserp_asset_registrations` WHERE `id`=? AND `deleted`=0 FOR UPDATE',
            array((int) $registrationId)
        )->getRowArray();
        if (!$row) {
            throw new \RuntimeException('The asset registration no longer exists.');
        }
        return $row;
    }

    protected function activeAssignment($registrationId)
    {
        return $this->db->table('amserp_asset_assignments')
            ->where('registration_id', (int) $registrationId)->where('assignment_status', 'active')
            ->where('deleted', 0)->orderBy('id', 'DESC')->get(1)->getRowArray();
    }

    protected function assignmentSnapshot($assignment, array $reg)
    {
        if (!$assignment) {
            return array(
                'assignment_id' => 0,
                'scope' => 'unassigned',
                'employee_user_id' => 0,
                'display_name' => '',
                'employee_code' => '',
                'department_id' => (int) ($reg['department_id'] ?? 0),
                'department_name' => (string) ($reg['department_name'] ?? ''),
                'location_name' => (string) ($reg['location_name'] ?? ''),
            );
        }
        return array(
            'assignment_id' => (int) $assignment['id'],
            'scope' => (string) ($assignment['assignment_scope'] ?? 'employee'),
            'employee_user_id' => (int) ($assignment['employee_user_id'] ?? 0),
            'display_name' => (string) ($assignment['employee_name'] ?? ''),
            'employee_code' => (string) ($assignment['employee_grid_id'] ?? ''),
            'department_id' => (int) ($assignment['department_id'] ?? $reg['department_id'] ?? 0),
            'department_name' => (string) ($assignment['department_name'] ?? $assignment['employee_department'] ?? $reg['department_name'] ?? ''),
            'location_name' => (string) ($assignment['location_name'] ?? $reg['location_name'] ?? ''),
        );
    }

    protected function activeDisposal($brandId, $assetId, $excludeId = 0, $forUpdate = false)
    {
        $builder = $this->db->table($this->table)->select('id,ticket_no,status')
            ->where('brand_id', (int) $brandId)->where('ticket_type', 'disposal')->where('asset_id', (string) $assetId)
            ->where('deleted', 0)->whereNotIn('status', self::$terminalStatuses);
        if ((int) $excludeId > 0) {
            $builder->where('id !=', (int) $excludeId);
        }
        return $builder->orderBy('id', 'DESC')->get(1)->getRowArray();
    }

    protected function isRequestableRegistration(array $reg)
    {
        $registrationStatus = strtolower(trim((string) ($reg['registration_status'] ?? 'registered')));
        $lifecycleStatus = strtolower(trim((string) ($reg['lifecycle_status'] ?? '')));

        if ($registrationStatus === 'unregistered') {
            return false;
        }

        return !in_array($lifecycleStatus, array('lost', 'disposed', 'retired', 'disposal_pending'), true);
    }

    protected function assertRequestable(array $reg)
    {
        $registrationStatus = strtolower(trim((string) ($reg['registration_status'] ?? 'registered')));
        $lifecycleStatus = strtolower(trim((string) ($reg['lifecycle_status'] ?? '')));

        if ($registrationStatus === 'unregistered' || $lifecycleStatus === 'lost') {
            throw new \RuntimeException('Lost or unregistered assets cannot be disposed because the asset is no longer in Asset Management custody.');
        }
        if (in_array($lifecycleStatus, array('disposed', 'retired', 'disposal_pending'), true)) {
            throw new \RuntimeException('Disposed assets or assets already in disposal cannot enter disposal again.');
        }
    }

    protected function assertWorkspaceAccess(array $user)
    {
        if (!$this->canOpenWorkspace($user)) {
            throw new \RuntimeException('You are not authorized to access Asset Disposal.');
        }
    }

    protected function assertApprover(array $user)
    {
        if (!$this->canApprove($user)) {
            throw new \RuntimeException('Only Asset Admin can review, approve, execute, or complete disposal.');
        }
    }

    protected function assertRegistrationScope(array $user, array $reg)
    {
        if ($this->role($user) !== 'operator') {
            return;
        }
        $departmentId = (int) ($user['department_id'] ?? 0);
        $assignment = $this->activeAssignment((int) ($reg['id'] ?? 0));
        $snapshot = $this->assignmentSnapshot($assignment, $reg);
        $assetDepartmentId = (int) ($snapshot['department_id'] ?? $reg['department_id'] ?? 0);
        if ($departmentId <= 0 || $assetDepartmentId !== $departmentId) {
            throw new \RuntimeException('You may create disposal requests only for assets in your department.');
        }
    }

    protected function assertRowScope(array $user, array $row)
    {
        if ($this->role($user) !== 'operator') {
            return;
        }
        $details = $this->decode($row['details_json'] ?? '');
        if ((int) ($details['department_id'] ?? 0) !== (int) ($user['department_id'] ?? 0)) {
            throw new \RuntimeException('This disposal request belongs to another department.');
        }
    }

    protected function role(array $user)
    {
        $role = strtolower(trim((string) ($user['role'] ?? 'viewer')));
        return $role === 'manager' ? 'admin' : $role;
    }

    protected function appendTimeline(array &$details, array $user, $event, $status, $note)
    {
        if (!is_array($details['timeline'] ?? null)) {
            $details['timeline'] = array();
        }
        $details['timeline'][] = array(
            'at' => date('Y-m-d H:i:s'),
            'event' => (string) $event,
            'status' => (string) $status,
            'by_user_id' => $this->actorId($user),
            'by' => $this->actorName($user),
            'note' => trim((string) $note),
        );
        $details['timeline'] = array_slice($details['timeline'], -100);
    }

    protected function recordTransition(array $user, $id, $assetId, $from, $to, $eventType, $note)
    {
        $this->event($this->brandId($user), $assetId, 'disposal', (int) $id, $eventType, $to, $user, array(
            'from_status' => $from, 'to_status' => $to, 'note' => trim((string) $note),
        ));
    }

    protected function statusLabel($status)
    {
        $map = array(
            'draft' => 'Draft', 'submitted' => 'Submitted', 'under_review' => 'Under Review',
            'approved' => 'Approved', 'disposal_in_progress' => 'Disposal in Progress',
            'finance_pending' => 'Finance Pending', 'completed' => 'Completed',
            'rejected' => 'Rejected', 'cancelled' => 'Cancelled',
        );
        return $map[$status] ?? ucwords(str_replace('_', ' ', $status));
    }

    protected function methodLabel($method)
    {
        return $method === '' ? '—' : ucwords(str_replace('_', ' ', $method));
    }

    protected function nonNegative($value, $label)
    {
        if ($value === '' || $value === null) {
            return 0.0;
        }
        if (!is_numeric($value) || (float) $value < 0) {
            throw new \InvalidArgumentException($label . ' must be zero or greater.');
        }
        return round((float) $value, 2);
    }

    protected function decode($json)
    {
        if (is_array($json)) {
            return $json;
        }
        $out = json_decode((string) $json, true);
        return is_array($out) ? $out : array();
    }

    protected function encode(array $value)
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
