<?php

namespace App\Models\AssetManagement;

/**
 * Dedicated incident, damage, loss, theft and digital-security workflow.
 *
 * Existing amserp_ops_tickets rows with ticket_type=damage_loss remain the
 * canonical record. Incident-specific data is retained in details_json and all
 * transitions are appended to the asset event ledger; original assets and
 * assignments are never deleted by this workflow.
 */
class AssetIncidentModel extends OpsTicketModel
{
    protected static $statuses = array(
        'draft', 'reported', 'under_review', 'investigation_in_progress',
        'more_info_required', 'action_required', 'resolution_in_progress',
        'resolved', 'closed', 'rejected', 'cancelled', 'reopened',
    );

    protected static $terminal = array('closed', 'rejected', 'cancelled', 'completed');

    // New incident intake is intentionally physical-only. Legacy incident rows
    // remain readable, but new staff reports are Damage or Loss only.
    protected static $physicalTypes = array('damage', 'loss');

    protected static $digitalTypes = array();

    protected static $responsibilities = array(
        'employee', 'department', 'vendor', 'third_party', 'company_loss',
        'accidental_non_recoverable', 'insurance', 'undetermined',
    );

    protected static $resolutions = array(
        'repair', 'unregister_loss', 'fir_required', 'no_action',
    );

    public function canOpenWorkspace(array $user)
    {
        return in_array($this->role($user), array('owner', 'admin', 'operator', 'staff', 'employee', 'viewer', 'restricted'), true);
    }

    public function canManage(array $user)
    {
        return in_array($this->role($user), array('owner', 'admin'), true);
    }

    public function canReport(array $user)
    {
        // Keep the Report Incident entry point visible to normal AMS members.
        // The actual asset is always validated server-side in assertAssetScope().
        return in_array($this->role($user), array(
            'owner', 'admin', 'operator', 'staff', 'employee', 'viewer', 'restricted'
        ), true);
    }

    public function metadata(array $user)
    {
        $this->ensureSchema();
        $this->assertWorkspace($user);
        $assets = $this->canManage($user) ? $this->adminAssets($user) : ($this->canReport($user) ? $this->staffAssets($user) : array());
        return array(
            'assets' => $assets,
            'absconding_employees' => $this->canManage($user) ? $this->abscondingEmployees($user) : array(),
            'permissions' => array(
                'can_report' => $this->canReport($user),
                'can_manage' => $this->canManage($user),
                'can_create_absconding' => $this->canManage($user),
                'report_scope' => $this->reportScope($user),
            ),
            'statuses' => self::$statuses,
            'physical_types' => self::$physicalTypes,
            'digital_types' => self::$digitalTypes,
            'responsibilities' => self::$responsibilities,
            'resolutions' => self::$resolutions,
            'severities' => array('low', 'medium', 'high', 'critical'),
            'usability' => array('usable', 'partially_usable', 'not_usable', 'not_applicable'),
            'penalty_statuses' => array('pending', 'collected', 'waived'),
        );
    }

    public function listIncidents(array $user, array $filters = array())
    {
        $this->ensureSchema();
        $this->assertWorkspace($user);
        $brandId = $this->brandId($user);
        $builder = $this->db->table($this->table)
            ->where('brand_id', $brandId)
            ->where('ticket_type', 'damage_loss')
            ->where('deleted', 0);

        if (!$this->canManage($user)) {
            $actorId = $this->actorId($user);
            if ($this->role($user) === 'operator' && (int) ($user['department_id'] ?? 0) > 0) {
                $departmentId = (int) $user['department_id'];
                $builder->groupStart()
                    ->where('created_by_user_id', $actorId)
                    ->orWhere('employee_user_id', $actorId)
                    ->orWhere("details_json REGEXP '\"department_id\"[[:space:]]*:[[:space:]]*" . $departmentId . "([,}])'", null, false)
                    ->groupEnd();
            } else {
                $builder->groupStart()->where('created_by_user_id', $actorId)->orWhere('employee_user_id', $actorId)->groupEnd();
            }
        }

        $status = strtolower(trim((string) ($filters['status'] ?? '')));
        if ($status !== '') {
            $aliases = $this->statusAliases($status);
            $builder->whereIn('status', $aliases);
        }
        $incidentType = strtolower(trim((string) ($filters['incident_type'] ?? '')));
        if ($incidentType !== '') {
            $builder->like('details_json', '"incident_type":"' . $incidentType . '"');
        }
        $severity = strtolower(trim((string) ($filters['severity'] ?? '')));
        if (in_array($severity, array('low', 'medium', 'high', 'critical'), true)) {
            $builder->like('details_json', '"severity":"' . $severity . '"');
        }
        $responsibility = strtolower(trim((string) ($filters['responsibility'] ?? '')));
        if ($responsibility !== '') {
            $builder->like('details_json', '"responsibility":"' . $responsibility . '"');
        }
        $financeStatus = strtolower(trim((string) ($filters['finance_status'] ?? '')));
        if ($financeStatus !== '') {
            $builder->like('details_json', '"finance_status":"' . $financeStatus . '"');
        }
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $builder->groupStart()->like('ticket_no', $search)->orLike('asset_id', $search)
                ->orLike('asset_name', $search)->orLike('employee_name', $search)
                ->orLike('reason', $search)->orLike('details_json', $search)->groupEnd();
        }
        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if ($dateFrom !== '') {
            $builder->where('created_at >=', $dateFrom . ' 00:00:00');
        }
        if ($dateTo !== '') {
            $builder->where('created_at <=', $dateTo . ' 23:59:59');
        }
        if (!empty($filters['overdue'])) {
            $builder->whereNotIn('status', array('resolved', 'closed', 'completed', 'rejected', 'cancelled'));
            $builder->where('created_at <', date('Y-m-d H:i:s', strtotime('-7 days')));
        }

        $rows = $builder->orderBy('updated_at', 'DESC')->limit(500)->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $decorated = $this->decorateIncident($user, $this->hydrateRow($row), false);
            if (!$this->canManage($user) && $this->role($user) === 'operator') {
                $departmentId = (int) ($user['department_id'] ?? 0);
                if ((int) ($decorated['details']['department_id'] ?? 0) !== $departmentId
                    && (int) ($decorated['created_by_user_id'] ?? 0) !== $this->actorId($user)
                    && (int) ($decorated['employee_user_id'] ?? 0) !== $this->actorId($user)
                ) {
                    continue;
                }
            }
            $out[] = $decorated;
        }
        return array('rows' => $out, 'summary' => $this->summarizeIncidents($out));
    }

    public function findIncident(array $user, $id)
    {
        $this->ensureSchema();
        $this->assertWorkspace($user);
        $row = $this->rawIncident($this->brandId($user), (int) $id);
        if (!$row) {
            throw new \RuntimeException('Incident not found.');
        }
        $row = $this->hydrateRow($row);
        $this->assertRowScope($user, $row);
        return $this->decorateIncident($user, $row, true);
    }

    public function saveDraft(array $user, array $data, $id = 0)
    {
        return $this->saveRequest($user, $data, (int) $id, false);
    }

    public function report(array $user, array $data, $id = 0)
    {
        return $this->saveRequest($user, $data, (int) $id, true);
    }

    protected function saveRequest(array $user, array $data, $id, $report)
    {
        $this->ensureSchema();
        $this->assertWorkspace($user);
        $this->assertReporter($user);

        $requestedType = strtolower(trim((string) ($data['incident_type'] ?? '')));
        if ($requestedType === 'absconding') {
            if (!$report) {
                throw new \RuntimeException('Absconding incidents must be submitted directly.');
            }
            return $this->saveAbscondingRequest($user, $data);
        }

        $brandId = $this->brandId($user);
        $assetId = trim((string) ($data['asset_id'] ?? ''));
        if ($assetId === '') {
            throw new \InvalidArgumentException('Select an asset.');
        }
        $reg = $this->registration($brandId, $assetId);
        $this->assertAssetScope($user, $reg);
        $this->assertIncidentAllowed($reg);
        $details = $this->normalizeRequest($reg, $data, $report);

        return $this->transactionResult(function () use ($user, $data, $id, $report, $brandId, $reg, $details) {
            $lockedReg = $this->lockRegistration((int) $reg['id']);
            $this->assertAssetScope($user, $lockedReg);
            $this->assertIncidentAllowed($lockedReg);
            $existing = null;
            if ($id > 0) {
                $existing = $this->rawIncident($brandId, $id, true);
                if (!$existing) {
                    throw new \RuntimeException('Incident draft not found.');
                }
                $existing = $this->hydrateRow($existing);
                $this->assertRowScope($user, $existing);
                if ($this->canonicalStatus((string) $existing['status']) !== 'draft' && $this->canonicalStatus((string) $existing['status']) !== 'more_info_required') {
                    throw new \RuntimeException('Only a draft or information-required incident can be edited.');
                }
                if ((string) $existing['asset_id'] !== (string) $lockedReg['display_asset_id']) {
                    throw new \RuntimeException('The incident asset cannot be changed after creation.');
                }
            }
            $duplicate = $this->activeIncident($brandId, (string) $lockedReg['display_asset_id'], $id);
            if ($duplicate) {
                throw new \RuntimeException('An active incident already exists for this asset: ' . (string) $duplicate['ticket_no']);
            }
            $assignment = $this->activeAssignment((int) $lockedReg['id']);
            $snapshot = $this->assignmentSnapshot($assignment, $lockedReg);
            $merged = $existing ? array_merge((array) ($existing['details'] ?? array()), $details) : $details;
            $merged['registration_id'] = (int) $lockedReg['id'];
            $merged['current_assignment'] = $snapshot;
            $merged['department_id'] = (int) ($snapshot['department_id'] ?? $lockedReg['department_id'] ?? 0);
            $merged['department_name'] = (string) ($snapshot['department_name'] ?? $lockedReg['department_name'] ?? '');
            $merged['reported_by_user_id'] = $this->actorId($user);
            $merged['reported_by_name'] = $this->actorName($user);
            $target = $report ? 'reported' : 'draft';
            $this->appendTimeline($merged, $user, $report ? 'incident_reported' : 'draft_saved', $target, $report ? 'Incident reported for review.' : 'Incident draft saved.');
            $now = date('Y-m-d H:i:s');

            if ($existing) {
                $this->db->table($this->table)->where('brand_id', $brandId)->where('id', $id)->update(array(
                    'status' => $target,
                    'asset_name' => (string) $lockedReg['asset_name'],
                    'asset_nature' => (string) $lockedReg['asset_nature'],
                    'employee_user_id' => !empty($snapshot['employee_user_id']) ? (int) $snapshot['employee_user_id'] : null,
                    'employee_name' => (string) ($snapshot['display_name'] ?? ''),
                    'employee_code' => (string) ($snapshot['employee_code'] ?? ''),
                    'priority' => (string) ($merged['priority'] ?? 'normal'),
                    'reason' => (string) ($merged['description'] ?? ''),
                    'details_json' => $this->encode($merged),
                    'updated_by_user_id' => $this->actorId($user),
                    'updated_at' => $now,
                ));
                $caseId = $id;
                $from = $this->canonicalStatus((string) $existing['status']);
            } else {
                $lock = 'ams_incident_number_' . $brandId;
                $this->acquireLock($lock, 10);
                try {
                    $ticketNo = $this->nextNumber($this->table, 'ticket_no', 'INC-', $brandId);
                    $ok = $this->db->table($this->table)->insert(array(
                        'brand_id' => $brandId,
                        'ticket_no' => $ticketNo,
                        'ticket_type' => 'damage_loss',
                        'asset_id' => (string) $lockedReg['display_asset_id'],
                        'asset_name' => (string) $lockedReg['asset_name'],
                        'asset_nature' => (string) $lockedReg['asset_nature'],
                        'employee_user_id' => !empty($snapshot['employee_user_id']) ? (int) $snapshot['employee_user_id'] : null,
                        'employee_name' => (string) ($snapshot['display_name'] ?? ''),
                        'employee_code' => (string) ($snapshot['employee_code'] ?? ''),
                        'status' => $target,
                        'priority' => (string) ($merged['priority'] ?? 'normal'),
                        'reason' => (string) ($merged['description'] ?? ''),
                        'details_json' => $this->encode($merged),
                        'created_by_user_id' => $this->actorId($user),
                        'updated_by_user_id' => $this->actorId($user),
                        'created_at' => $now,
                        'updated_at' => $now,
                        'deleted' => 0,
                    ));
                    if (!$ok) {
                        throw new \RuntimeException('Unable to create the incident.');
                    }
                    $caseId = (int) $this->db->insertID();
                } finally {
                    $this->releaseLock($lock);
                }
                $from = 'draft';
            }

            if ($report && $this->requiresImmediateHold($merged)) {
                if (empty($merged['pre_incident_lifecycle'])) {
                    $merged['pre_incident_lifecycle'] = (string) ($lockedReg['lifecycle_status'] ?? 'available');
                }
                $this->setAssetLifecycle($user, $lockedReg, $this->holdLifecycle($merged), 'Incident ' . ($merged['incident_type_label'] ?? $merged['incident_type']));
                $merged['asset_hold_applied'] = true;
                $this->db->table($this->table)->where('id', $caseId)->update(array('details_json' => $this->encode($merged)));
            }
            $this->record($user, $caseId, (string) $lockedReg['display_asset_id'], $from, $target, $report ? 'asset.incident.reported' : 'asset.incident.draft_saved', $report ? 'Incident reported.' : 'Draft saved.');
            return $this->decorateIncident($user, $this->hydrateRow($this->rawIncident($brandId, $caseId)), true);
        });
    }


    /**
     * Admin-created employee-level incident for absconding / non-return of
     * physical company assets. The case snapshots all active physical assets
     * but does not unassign them automatically.
     */
    protected function saveAbscondingRequest(array $user, array $data)
    {
        $this->assertManager($user);
        $brandId = $this->brandId($user);
        $employeeUserId = (int) ($data['employee_user_id'] ?? 0);
        if ($employeeUserId <= 0) {
            throw new \InvalidArgumentException('Select the employee who has absconded.');
        }

        $days = (int) ($data['response_duration_days'] ?? 7);
        if ($days < 1 || $days > 90) {
            throw new \InvalidArgumentException('Response duration must be between 1 and 90 days.');
        }
        $description = trim((string) ($data['description'] ?? $data['reason'] ?? ''));
        if ($description === '') {
            throw new \InvalidArgumentException('Enter the absconding / non-return details.');
        }

        $employees = $this->abscondingEmployees($user);
        $employee = null;
        foreach ($employees as $candidate) {
            if ((int) ($candidate['employee_user_id'] ?? 0) === $employeeUserId) {
                $employee = $candidate;
                break;
            }
        }
        if (!$employee) {
            throw new \RuntimeException('This employee has no active physical assets eligible for an absconding incident.');
        }

        $duplicate = $this->db->table($this->table)
            ->select('id,ticket_no,status')
            ->where('brand_id', $brandId)
            ->where('ticket_type', 'damage_loss')
            ->where('employee_user_id', $employeeUserId)
            ->where('deleted', 0)
            ->whereNotIn('status', array('closed', 'completed', 'rejected', 'cancelled'))
            ->like('details_json', '"incident_type":"absconding"')
            ->orderBy('id', 'DESC')
            ->get(1)->getRowArray();
        if ($duplicate) {
            throw new \RuntimeException('An active absconding incident already exists for this employee: ' . (string) $duplicate['ticket_no']);
        }

        $assetSnapshot = $this->physicalAssignmentsForEmployee($brandId, $employeeUserId);
        if (!$assetSnapshot) {
            throw new \RuntimeException('No active physical assets are assigned to this employee.');
        }

        $now = date('Y-m-d H:i:s');
        $responseDueAt = date('Y-m-d H:i:s', strtotime('+' . $days . ' days'));
        $details = array(
            'incident_type' => 'absconding',
            'incident_type_label' => 'Absconding / Assets Not Returned',
            'severity' => 'high',
            'priority' => 'urgent',
            'description' => $description,
            'incident_at' => $now,
            'reported_by_user_id' => $this->actorId($user),
            'reported_by_name' => $this->actorName($user),
            'employee_user_id' => $employeeUserId,
            'employee_name' => (string) ($employee['employee_name'] ?? ''),
            'employee_code' => (string) ($employee['employee_code'] ?? ''),
            'department_name' => (string) ($employee['department_name'] ?? ''),
            'employee_email' => trim((string) ($data['employee_email'] ?? $employee['employee_email'] ?? '')),
            'employee_phone' => trim((string) ($data['employee_phone'] ?? '')),
            'response_duration_days' => $days,
            'response_due_at' => $responseDueAt,
            'absconding_assets' => $assetSnapshot,
            'fir_required' => false,
            'penalty_required' => false,
        );
        $this->appendTimeline($details, $user, 'absconding_incident_created', 'reported', 'Employee absconding / asset non-return incident created.');

        $lock = 'ams_incident_number_' . $brandId;
        $this->acquireLock($lock, 10);
        try {
            $ticketNo = $this->nextNumber($this->table, 'ticket_no', 'INC-', $brandId);
            $ok = $this->db->table($this->table)->insert(array(
                'brand_id' => $brandId,
                'ticket_no' => $ticketNo,
                'ticket_type' => 'damage_loss',
                'asset_id' => null,
                'asset_name' => count($assetSnapshot) . ' physical asset(s) pending return',
                'asset_nature' => 'physical',
                'employee_user_id' => $employeeUserId,
                'employee_name' => (string) ($employee['employee_name'] ?? ''),
                'employee_code' => (string) ($employee['employee_code'] ?? ''),
                'status' => 'reported',
                'priority' => 'urgent',
                'reason' => $description,
                'details_json' => $this->encode($details),
                'created_by_user_id' => $this->actorId($user),
                'updated_by_user_id' => $this->actorId($user),
                'created_at' => $now,
                'updated_at' => $now,
                'deleted' => 0,
            ));
            if (!$ok) {
                throw new \RuntimeException('Unable to create the absconding incident.');
            }
            $caseId = (int) $this->db->insertID();
        } finally {
            $this->releaseLock($lock);
        }

        $this->record($user, $caseId, '', 'draft', 'reported', 'asset.incident.absconding_reported', 'Absconding / asset non-return incident reported.');
        return $this->decorateIncident($user, $this->hydrateRow($this->rawIncident($brandId, $caseId)), true);
    }

    public function action(array $user, $id, $action, array $data = array())
    {
        $this->ensureSchema();
        $this->assertWorkspace($user);
        $action = strtolower(trim((string) $action));
        if ($action === 'create_repair') {
            return $this->createLinkedRepair($user, (int) $id, $data);
        }
        if ($action === 'confirm_loss') {
            return $this->confirmLostAsset($user, (int) $id, $data);
        }
        if ($action === 'record_penalty') {
            return $this->recordPenalty($user, (int) $id, $data);
        }
        if ($action === 'create_disposal') {
            // Legacy action remains callable only for historical rows whose
            // available_actions explicitly expose it. New Damage/Loss flow does
            // not route through Disposal.
            return $this->createLinkedDisposal($user, (int) $id, $data);
        }
        if ($action === 'send_finance') {
            return $this->sendFinance($user, (int) $id, $data);
        }
        if ($action === 'sync_finance') {
            return $this->syncFinance($user, (int) $id);
        }
        if ($action === 'confirm_finance') {
            return $this->confirmFinance($user, (int) $id, $data);
        }

        $brandId = $this->brandId($user);
        return $this->transactionResult(function () use ($user, $id, $action, $data, $brandId) {
            $row = $this->rawIncident($brandId, $id, true);
            if (!$row) {
                throw new \RuntimeException('Incident not found.');
            }
            $row = $this->hydrateRow($row);
            $this->assertRowScope($user, $row);
            $decorated = $this->decorateIncident($user, $row, false);
            if (!in_array($action, (array) ($decorated['available_actions'] ?? array()), true)) {
                throw new \RuntimeException('This action is not available in the current incident stage.');
            }
            $details = (array) ($row['details'] ?? array());
            $from = $this->canonicalStatus((string) $row['status']);
            $to = $from;
            $note = trim((string) ($data['note'] ?? $data['reason'] ?? $data['remarks'] ?? ''));
            $event = 'incident_updated';

            if (in_array($action, array('request_information', 'reject', 'cancel', 'reopen'), true) && $note === '') {
                throw new \InvalidArgumentException('A reason is required.');
            }
            if (!$this->canManage($user) && !in_array($action, array('submit_information', 'cancel'), true)) {
                throw new \RuntimeException('Only Asset Admin can perform this incident action.');
            }

            switch ($action) {
                case 'start_review':
                    $to = 'under_review'; $event = 'review_started'; break;
                case 'start_investigation':
                case 'resume_investigation':
                    $to = 'investigation_in_progress'; $event = 'investigation_started'; break;
                case 'request_information':
                    $to = 'more_info_required'; $event = 'information_requested';
                    $details['information_request'] = $note;
                    break;
                case 'submit_information':
                    $to = 'reported'; $event = 'information_submitted';
                    $details['additional_information'] = $note !== '' ? $note : trim((string) ($data['additional_information'] ?? ''));
                    if ($details['additional_information'] === '') {
                        throw new \InvalidArgumentException('Additional information is required.');
                    }
                    break;
                case 'record_decision':
                    $details = array_merge($details, $this->normalizeDecision($data, $row));
                    $details['decision_by_user_id'] = $this->actorId($user);
                    $details['decision_by_name'] = $this->actorName($user);
                    $note = (string) ($details['decision_reason'] ?? 'Decision recorded.');
                    $to = 'action_required'; $event = 'decision_recorded';
                    $reg = $this->registration($brandId, (string) $row['asset_id']);
                    if ($this->requiresDecisionHold($details)) {
                        $this->setAssetLifecycle($user, $reg, $this->decisionLifecycle($details), 'Incident decision recorded');
                        $details['asset_hold_applied'] = true;
                    }
                    break;
                case 'start_resolution':
                    $to = 'resolution_in_progress'; $event = 'resolution_started'; break;
                case 'mark_recovered':
                    $details['recovery'] = array(
                        'recovered_at' => trim((string) ($data['recovered_at'] ?? date('Y-m-d H:i:s'))),
                        'recovery_location' => trim((string) ($data['recovery_location'] ?? '')),
                        'recovered_by' => trim((string) ($data['recovered_by'] ?? '')),
                        'condition' => trim((string) ($data['recovered_condition'] ?? '')),
                        'inspection_notes' => trim((string) ($data['inspection_notes'] ?? '')),
                    );
                    if ($details['recovery']['recovery_location'] === '' || $details['recovery']['condition'] === '') {
                        throw new \InvalidArgumentException('Recovery location and recovered condition are required.');
                    }
                    $reg = $this->registration($brandId, (string) $row['asset_id']);
                    $restore = (string) ($reg['employee_assignment_status'] ?? '') === 'assigned' ? 'assigned' : 'available';
                    if (in_array($details['recovery']['condition'], array('major_damage', 'not_usable', 'beyond_repair'), true)) {
                        $restore = 'damaged_unusable';
                    }
                    $this->setAssetLifecycle($user, $reg, $restore, 'Asset recovered and inspected');
                    $details['resolution_action'] = 'recover_asset';
                    $details['incident_outcome'] = 'recovered';
                    $to = 'resolution_in_progress'; $event = 'asset_recovered';
                    break;
                case 'mark_fir_required':
                    if ((string) ($details['incident_type'] ?? '') !== 'absconding') {
                        throw new \RuntimeException('FIR escalation is available only for absconding / non-return incidents.');
                    }
                    $dueAt = trim((string) ($details['response_due_at'] ?? ''));
                    if ($dueAt === '' || strtotime($dueAt) === false) {
                        throw new \RuntimeException('The response deadline is missing from this incident.');
                    }
                    if (time() < strtotime($dueAt)) {
                        throw new \RuntimeException('The response period has not expired yet.');
                    }
                    $firReason = trim((string) ($data['fir_reason'] ?? $note));
                    if ($firReason === '') {
                        throw new \InvalidArgumentException('Enter the reason for FIR escalation.');
                    }
                    $details['fir_required'] = true;
                    $details['fir_required_at'] = date('Y-m-d H:i:s');
                    $details['fir_required_by_user_id'] = $this->actorId($user);
                    $details['fir_required_by_name'] = $this->actorName($user);
                    $details['fir_reason'] = $firReason;
                    $details['police_station'] = trim((string) ($data['police_station'] ?? ''));
                    $details['fir_reference'] = trim((string) ($data['fir_reference'] ?? ''));
                    $details['resolution_action'] = 'fir_required';
                    $details['resolution_label'] = 'FIR Required';
                    $note = $firReason;
                    $to = 'action_required'; $event = 'fir_required';
                    break;
                case 'resolve':
                    $this->validateResolutionReady($brandId, $row, $details);
                    $details['resolved_at'] = date('Y-m-d H:i:s');
                    $details['resolution_summary'] = $note !== '' ? $note : trim((string) ($data['resolution_summary'] ?? ''));
                    if ($details['resolution_summary'] === '') {
                        throw new \InvalidArgumentException('Resolution summary is required.');
                    }
                    $note = (string) $details['resolution_summary'];
                    if (!empty($details['asset_hold_applied']) && in_array((string) ($details['resolution_action'] ?? ''), array('no_action', 'restore_access', 'revoke_access', 'reset_credentials', 'reassign_licence'), true)) {
                        $this->restoreAssetLifecycle($user, $row, $details, 'Incident resolved');
                    }
                    $to = 'resolved'; $event = 'incident_resolved';
                    break;
                case 'close':
                    if ($note === '') {
                        $note = trim((string) ($data['final_remarks'] ?? ''));
                    }
                    if ($note === '') {
                        throw new \InvalidArgumentException('Final closure remarks are required.');
                    }
                    $details['closed_at'] = date('Y-m-d H:i:s');
                    $details['final_remarks'] = $note;
                    $to = 'closed'; $event = 'incident_closed';
                    break;
                case 'reject':
                    if (!empty($details['asset_hold_applied'])) $this->restoreAssetLifecycle($user, $row, $details, 'Incident rejected');
                    $to = 'rejected'; $event = 'incident_rejected'; break;
                case 'cancel':
                    if (!empty($details['asset_hold_applied'])) $this->restoreAssetLifecycle($user, $row, $details, 'Incident cancelled');
                    $to = 'cancelled'; $event = 'incident_cancelled'; break;
                case 'reopen':
                    $details['reopened_reason'] = $note;
                    if (trim((string) ($row['asset_id'] ?? '')) !== '') {
                        $reg = $this->registration($brandId, (string) $row['asset_id']);
                        if (!in_array(strtolower((string) ($reg['lifecycle_status'] ?? '')), array('disposed', 'retired', 'disposal_pending', 'lost'), true)) {
                            if (empty($details['pre_incident_lifecycle'])) $details['pre_incident_lifecycle'] = (string) ($reg['lifecycle_status'] ?? 'available');
                            $this->setAssetLifecycle($user, $reg, $this->holdLifecycle($details), 'Incident reopened');
                            $details['asset_hold_applied'] = true;
                        }
                    }
                    $to = 'reopened'; $event = 'incident_reopened'; break;
                default:
                    throw new \InvalidArgumentException('Unknown incident action.');
            }

            $this->appendTimeline($details, $user, $event, $to, $note);
            $now = date('Y-m-d H:i:s');
            $this->db->table($this->table)->where('brand_id', $brandId)->where('id', $id)->update(array(
                'status' => $to,
                'details_json' => $this->encode($details),
                'resolution' => in_array($to, array('resolved', 'closed', 'rejected', 'cancelled'), true) ? $note : (string) ($row['resolution'] ?? ''),
                'updated_by_user_id' => $this->actorId($user),
                'updated_at' => $now,
            ));
            $this->record($user, $id, (string) $row['asset_id'], $from, $to, 'asset.incident.' . $event, $note);
            return $this->decorateIncident($user, $this->hydrateRow($this->rawIncident($brandId, $id)), true);
        });
    }


    protected function confirmLostAsset(array $user, $id, array $data)
    {
        $this->assertManager($user);
        $row = $this->findIncident($user, $id);
        $details = (array) ($row['details'] ?? array());
        if ((string) ($details['incident_type'] ?? '') !== 'loss') {
            throw new \RuntimeException('Only a confirmed physical Loss incident can unregister an asset.');
        }
        if (!in_array((string) $row['status'], array('action_required', 'resolution_in_progress'), true)) {
            throw new \RuntimeException('Complete the investigation decision before unregistering the lost asset.');
        }
        if ((string) ($details['resolution_action'] ?? '') !== 'unregister_loss') {
            throw new \RuntimeException('Record the Loss decision before unregistering the asset.');
        }
        if (!empty($details['loss_unregistered_at'])) {
            return $row;
        }

        $note = trim((string) ($data['note'] ?? $data['remarks'] ?? ''));
        if ($note === '') {
            $note = 'Loss confirmed after investigation; asset removed from active custody.';
        }

        (new AssetRegistryModel())->markPhysicalAssetLost($user, (string) $row['asset_id'], array(
            'ops_ticket_id' => (int) $row['id'],
            'incident_no' => (string) $row['ticket_no'],
            'employee_user_id' => (int) ($row['employee_user_id'] ?? 0),
            'note' => $note,
        ));

        return $this->patchLinked($user, $id, array(
            'loss_unregistered_at' => date('Y-m-d H:i:s'),
            'loss_unregistered_by_user_id' => $this->actorId($user),
            'loss_unregistered_by_name' => $this->actorName($user),
            'asset_registration_status' => 'unregistered',
            'asset_lifecycle_status' => 'lost',
        ), 'resolution_in_progress', 'loss_asset_unregistered', $note);
    }

    protected function recordPenalty(array $user, $id, array $data)
    {
        $this->assertManager($user);
        $row = $this->findIncident($user, $id);
        $details = (array) ($row['details'] ?? array());
        $type = (string) ($details['incident_type'] ?? '');
        if (!in_array($type, array('damage', 'loss'), true)) {
            throw new \RuntimeException('Employee penalty is available only for physical Damage or Loss incidents.');
        }
        if (!in_array((string) $row['status'], array('action_required', 'resolution_in_progress'), true)) {
            throw new \RuntimeException('Complete the investigation decision before recording a penalty.');
        }

        $decisionAmount = $this->nonNegative($details['penalty_amount'] ?? 0, 'Penalty amount');
        $amount = array_key_exists('penalty_amount', $data)
            ? $this->nonNegative($data['penalty_amount'], 'Penalty amount')
            : $decisionAmount;
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Penalty amount must be greater than zero.');
        }
        $status = strtolower(trim((string) ($data['penalty_status'] ?? 'collected')));
        if (!in_array($status, array('collected', 'waived'), true)) {
            throw new \InvalidArgumentException('Penalty status must be Collected or Waived.');
        }
        $note = trim((string) ($data['penalty_note'] ?? $data['note'] ?? ''));
        if ($status === 'waived' && $note === '') {
            throw new \InvalidArgumentException('Enter the reason for waiving the penalty.');
        }

        $details['penalty_required'] = true;
        $details['penalty_amount'] = $amount;
        $details['penalty_status'] = $status;
        $details['penalty_reference'] = trim((string) ($data['penalty_reference'] ?? ''));
        $details['penalty_note'] = $note;
        $details['penalty_updated_at'] = date('Y-m-d H:i:s');
        $details['penalty_updated_by_user_id'] = $this->actorId($user);
        $details['penalty_updated_by_name'] = $this->actorName($user);

        $message = $status === 'collected'
            ? 'Employee penalty collected.'
            : 'Employee penalty waived.';
        return $this->patchLinked($user, $id, array(
            'penalty_required' => true,
            'penalty_amount' => $amount,
            'penalty_status' => $status,
            'penalty_reference' => $details['penalty_reference'],
            'penalty_note' => $details['penalty_note'],
            'penalty_updated_at' => $details['penalty_updated_at'],
            'penalty_updated_by_user_id' => $details['penalty_updated_by_user_id'],
            'penalty_updated_by_name' => $details['penalty_updated_by_name'],
        ), 'resolution_in_progress', 'penalty_' . $status, $message);
    }

    protected function createLinkedRepair(array $user, $id, array $data)
    {
        $this->assertManager($user);
        $row = $this->findIncident($user, $id);
        if (!in_array((string) $row['status'], array('action_required', 'resolution_in_progress'), true)) {
            throw new \RuntimeException('The incident must reach Action Required before sending it to Repairs & Renewals.');
        }
        $details = (array) $row['details'];
        if ((string) ($details['resolution_action'] ?? '') !== 'repair') {
            throw new \RuntimeException('Record Repair as the approved resolution before sending this incident to Repairs & Renewals.');
        }
        if (!empty($details['linked_repair_id'])) {
            return $row;
        }
        if ((string) $row['asset_nature'] !== 'physical') {
            throw new \RuntimeException('Repairs & Renewals can receive only physical asset repairs from this incident.');
        }
        $incidentType = strtolower((string) ($details['incident_type'] ?? ''));
        if (!$this->isDamageIncidentType($incidentType)) {
            throw new \RuntimeException('Only a physical damage incident can be sent directly to Repairs & Renewals. Recover a lost/theft asset first, then raise repair if required.');
        }

        $repairReason = trim((string) ($data['repair_reason'] ?? ''));
        if ($repairReason === '') {
            $repairReason = trim((string) ($row['reason'] ?? ''));
        }
        if ($repairReason === '') {
            $repairReason = 'Repair required after damage incident ' . (string) $row['ticket_no'] . '.';
        }

        // Reuse the canonical physical repair workflow. Service type, warranty/paid
        // route, vendor, cost, receipt and Finance/AMS fallback stay in Repairs & Renewals.
        $repair = $this->createTicket($user, 'maintenance', array(
            'asset_id' => (string) $row['asset_id'],
            'asset_name' => (string) $row['asset_name'],
            'asset_nature' => 'physical',
            'employee_user_id' => (int) ($row['employee_user_id'] ?? 0),
            'employee_name' => (string) ($row['employee_name'] ?? ''),
            'reason' => $repairReason,
            'priority' => in_array((string) ($details['severity'] ?? ''), array('high', 'critical'), true) ? 'urgent' : 'normal',
            'details' => array(
                'repair_only' => true,
                'ticket_kind' => 'repair',
                'request_kind' => 'incident_repair',
                'source_workflow' => 'asset_incident',
                'linked_incident_id' => (int) $row['id'],
                'linked_incident_no' => (string) $row['ticket_no'],
                'incident_type' => $incidentType,
                'incident_severity' => (string) ($details['severity'] ?? 'medium'),
                'incident_responsibility' => (string) ($details['responsibility'] ?? 'undetermined'),
                'incident_findings' => (string) ($details['investigation_findings'] ?? ''),
                'incident_decision_reason' => (string) ($details['decision_reason'] ?? ''),
                'problem_type' => 'incident_damage',
                'severity' => (string) ($details['severity'] ?? 'medium'),
                'asset_usability' => (string) ($details['asset_usability'] ?? 'not_usable'),
                'symptoms' => (string) ($details['description'] ?? $row['reason'] ?? ''),
            ),
        ));

        $repairNo = (string) ($repair['ticket_no'] ?? '');
        return $this->patchLinked($user, $id, array(
            'resolution_action' => 'repair',
            'operational_handoff' => 'repairs_renewals',
            'operational_handoff_at' => date('Y-m-d H:i:s'),
            'linked_repair_id' => (int) ($repair['id'] ?? 0),
            'linked_repair_no' => $repairNo,
            'linked_repair_status' => (string) ($repair['status'] ?? 'submitted'),
        ), 'resolution_in_progress', 'repair_created', $repairNo !== ''
            ? 'Sent to Repairs & Renewals as ' . $repairNo . '.'
            : 'Sent to Repairs & Renewals.');
    }

    protected function createLinkedDisposal(array $user, $id, array $data)
    {
        $this->assertManager($user);
        $row = $this->findIncident($user, $id);
        $incidentType = strtolower((string) (($row['details']['incident_type'] ?? '')));
        if (in_array($incidentType, array('damage', 'loss', 'absconding'), true)) {
            throw new \RuntimeException('This Incident workflow does not create Disposal directly. Damage goes to Repairs & Renewals; confirmed Loss is unregistered through the Incident flow.');
        }
        if (!in_array((string) $row['status'], array('action_required', 'resolution_in_progress'), true)) {
            throw new \RuntimeException('The incident must reach Action Required before creating disposal.');
        }
        $details = (array) $row['details'];
        $approvedResolution = (string) ($details['resolution_action'] ?? '');
        if (!in_array($approvedResolution, array('disposal', 'write_off'), true)) {
            throw new \RuntimeException('Record Disposal or Write-off as the approved resolution before creating disposal.');
        }
        if (!empty($details['linked_disposal_id'])) {
            return $row;
        }
        $method = strtolower(trim((string) ($data['disposal_method'] ?? ((string) $row['asset_nature'] === 'digital' ? 'permanently_discontinue' : 'write_off'))));
        $condition = strtolower(trim((string) ($data['asset_condition'] ?? '')));
        if (!in_array($condition, array('good', 'fair', 'poor', 'damaged', 'obsolete', 'beyond_repair', 'not_applicable'), true)) {
            $condition = (string) $row['asset_nature'] === 'digital' ? 'not_applicable' : 'damaged';
        }
        $disposal = (new AssetDisposalModel())->createSubmitted($user, array(
            'asset_id' => (string) $row['asset_id'],
            'asset_condition' => $condition,
            'disposal_reason' => trim((string) ($data['disposal_reason'] ?? ('Created from incident ' . $row['ticket_no'] . ': ' . $row['reason']))),
            'disposal_method' => $method,
            'estimated_value' => (float) ($data['estimated_value'] ?? $details['replacement_value'] ?? 0),
            'remarks' => 'Linked incident: ' . $row['ticket_no'],
        ));
        $disposalId = (int) ($disposal['id'] ?? 0);
        if ($disposalId > 0) {
            $drow = $this->db->table($this->table)->where('id', $disposalId)->where('ticket_type', 'disposal')->get(1)->getRowArray();
            if ($drow) {
                $dd = $this->decode($drow['details_json'] ?? '');
                $dd['linked_incident_id'] = (int) $row['id'];
                $dd['linked_incident_no'] = (string) $row['ticket_no'];
                $this->db->table($this->table)->where('id', $disposalId)->update(array('details_json' => $this->encode($dd)));
            }
        }
        return $this->patchLinked($user, $id, array(
            'resolution_action' => $approvedResolution,
            'linked_disposal_id' => $disposalId,
            'linked_disposal_no' => (string) ($disposal['ticket_no'] ?? ''),
        ), 'resolution_in_progress', 'disposal_created', 'Linked disposal request created.');
    }

    protected function sendFinance(array $user, $id, array $data)
    {
        $this->assertManager($user);
        $row = $this->findIncident($user, $id);
        $incidentType = strtolower((string) (($row['details']['incident_type'] ?? '')));
        if (in_array($incidentType, array('damage', 'loss', 'absconding'), true)) {
            throw new \RuntimeException('Employee penalties are recorded inside the Incident workflow. Finance handoff is not used for Damage/Loss penalties.');
        }
        // UNKNOWN must never be treated as Finance unavailable or dispatched blindly.
        $this->knownFinanceCapability($user);
        if (!in_array((string) $row['status'], array('action_required', 'resolution_in_progress'), true)) {
            throw new \RuntimeException('The incident is not ready for Finance handoff.');
        }
        $details = (array) $row['details'];
        if (empty($details['finance_required'])) {
            throw new \RuntimeException('Record a financial treatment in the incident decision before sending it to Finance.');
        }
        if (!empty($details['finance_request_id']) && in_array((string) ($details['finance_status'] ?? ''), array('sent', 'pending', 'confirmed'), true)) {
            return $row;
        }
        $treatment = strtolower(trim((string) ($data['finance_treatment'] ?? $details['finance_treatment'] ?? 'none')));
        $amount = $this->nonNegative($data['amount'] ?? $details['financial_amount'] ?? 0, 'Financial amount');
        if ($treatment === 'none') {
            throw new \InvalidArgumentException('Select the required financial treatment.');
        }
        if ($amount <= 0 && !in_array($treatment, array('write_off', 'loss_recognition'), true)) {
            throw new \InvalidArgumentException('Financial amount must be greater than zero.');
        }
        if (!$this->documentsForTicket($this->brandId($user), $id)) {
            throw new \RuntimeException('Attach supporting evidence before sending the incident to Finance.');
        }
        $currency = strtoupper(trim((string) ($data['currency'] ?? $details['currency'] ?? 'INR'))) ?: 'INR';
        $finance = (new AssetLifecycleService())->createFinanceChildRequest($user, $row, array(
            'kind' => 'asset_incident_' . $treatment,
            'title' => 'Asset incident ' . str_replace('_', ' ', $treatment) . ' — ' . (string) $row['asset_name'],
            'problem' => (string) $row['reason'],
            'justification' => trim((string) ($data['note'] ?? $details['decision_reason'] ?? 'Incident financial treatment required.')),
            'estimated_amount' => $amount,
            'currency' => $currency,
            'existing_registration_id' => (int) ($details['registration_id'] ?? 0),
            'existing_asset_id' => (string) $row['asset_id'],
            'product_name' => (string) $row['asset_name'],
            'department' => (string) ($details['department_name'] ?? ''),
        ));
        return $this->patchLinked($user, $id, array(
            'finance_required' => true,
            'finance_treatment' => $treatment,
            'financial_amount' => $amount,
            'finance_request_id' => (int) ($finance['id'] ?? 0),
            'finance_request_no' => (string) ($finance['request_no'] ?? ''),
            'finance_status' => 'sent',
            'finance_sent_at' => date('Y-m-d H:i:s'),
        ), 'resolution_in_progress', 'finance_sent', 'Incident sent to Finance.');
    }

    protected function syncFinance(array $user, $id)
    {
        $this->assertManager($user);
        $row = $this->findIncident($user, $id);
        $details = (array) $row['details'];
        $requestId = (int) ($details['finance_request_id'] ?? 0);
        if ($requestId <= 0) {
            throw new \RuntimeException('Finance request reference is missing.');
        }
        $erp = $this->erpDb();
        $fin = $erp->table('erp_requests')->where('id', $requestId)->get(1)->getRowArray();
        if (!$fin) {
            throw new \RuntimeException('The linked Finance request could not be found.');
        }
        $approval = strtolower(trim((string) ($fin['approval_status'] ?? '')));
        $fulfillment = strtolower(trim((string) ($fin['fulfillment_status'] ?? '')));
        $requestStatus = strtolower(trim((string) ($fin['request_status'] ?? '')));
        $rejected = in_array($approval, array('rejected', 'declined', 'cancelled'), true)
            || in_array($fulfillment, array('rejected', 'declined', 'cancelled', 'finance_rejected'), true);
        $confirmed = in_array($approval, array('approved', 'accepted', 'confirmed'), true)
            || in_array($fulfillment, array('approved', 'acknowledged', 'paid', 'payment_completed', 'refund_completed', 'completed', 'settled', 'writeoff_completed', 'accounting_completed'), true)
            || in_array($requestStatus, array('approved', 'completed', 'settled'), true);
        $patch = array(
            'finance_status' => $rejected ? 'rejected' : ($confirmed ? 'confirmed' : 'pending'),
            'finance_approval_status' => $approval,
            'finance_fulfillment_status' => $fulfillment,
            'finance_request_status' => $requestStatus,
            'finance_synced_at' => date('Y-m-d H:i:s'),
        );
        if ($confirmed) {
            $patch['finance_confirmed_at'] = date('Y-m-d H:i:s');
        }
        return $this->patchLinked($user, $id, $patch, (string) $row['status'], $rejected ? 'finance_rejected' : ($confirmed ? 'finance_confirmed' : 'finance_synced'), $rejected ? 'Finance rejected the incident handoff.' : ($confirmed ? 'Finance confirmed the incident handoff.' : 'Finance status refreshed.'));
    }

    /**
     * AMS updates the shared erp_requests Finance row when Finance is unavailable.
     */
    protected function confirmFinance(array $user, $id, array $data = array())
    {
        $this->assertManager($user);
        // Standalone confirmation is legal only when Finance is confirmed unavailable.
        $this->assertAmsMayDecideFinance($user);
        $row = $this->findIncident($user, $id);
        $details = (array) $row['details'];
        if (empty($details['finance_required'])) {
            throw new \RuntimeException('Finance confirmation is not required for this incident.');
        }
        if ((string) ($details['finance_status'] ?? '') === 'confirmed') {
            return $row;
        }
        $requestId = (int) ($details['finance_request_id'] ?? 0);
        if ($requestId <= 0) {
            // Create ERP child request first if send was skipped somehow.
            $treatment = strtolower(trim((string) ($details['finance_treatment'] ?? 'write_off')));
            $amount = $this->nonNegative($details['financial_amount'] ?? 0, 'Financial amount');
            $finance = (new AssetLifecycleService())->createFinanceChildRequest($user, $row, array(
                'kind' => 'asset_incident_' . $treatment,
                'title' => 'Asset incident ' . str_replace('_', ' ', $treatment) . ' — ' . (string) $row['asset_name'],
                'problem' => (string) $row['reason'],
                'justification' => trim((string) ($data['note'] ?? $details['decision_reason'] ?? 'Incident financial treatment confirmed in AMS.')),
                'estimated_amount' => $amount,
                'currency' => (string) ($details['currency'] ?? 'INR'),
                'existing_registration_id' => (int) ($details['registration_id'] ?? 0),
                'existing_asset_id' => (string) $row['asset_id'],
                'product_name' => (string) $row['asset_name'],
                'department' => (string) ($details['department_name'] ?? ''),
            ));
            $requestId = (int) ($finance['id'] ?? 0);
            $details['finance_request_id'] = $requestId;
            $details['finance_request_no'] = (string) ($finance['request_no'] ?? '');
            $details['finance_status'] = 'sent';
            $this->patchLinked($user, $id, array(
                'finance_request_id' => $requestId,
                'finance_request_no' => $details['finance_request_no'],
                'finance_status' => 'sent',
                'finance_sent_at' => date('Y-m-d H:i:s'),
            ), (string) $row['status'], 'finance_sent', 'Incident Finance request created for AMS confirmation.');
        }
        if ($requestId <= 0) {
            throw new \RuntimeException('Finance request reference is missing.');
        }

        $comment = trim((string) ($data['note'] ?? $data['notes'] ?? ''));
        (new AssetFinanceRequestModel())->amsConfirmErpRequest($requestId, $this->brandId($user), $user, array(
            'fulfillment_status' => 'writeoff_completed',
            'request_status' => 'completed',
            'approval_status' => 'approved',
            'comment' => $comment !== ''
                ? $comment
                : 'Incident Finance treatment confirmed in Asset Management (shared ERP request updated).',
            'meta_patch' => array(
                'ams_incident_id' => (int) $id,
                'ams_incident_treatment' => (string) ($details['finance_treatment'] ?? ''),
            ),
        ));

        return $this->patchLinked($user, $id, array(
            'finance_status' => 'confirmed',
            'finance_approval_status' => 'approved',
            'finance_fulfillment_status' => 'writeoff_completed',
            'finance_request_status' => 'completed',
            'finance_confirmed_at' => date('Y-m-d H:i:s'),
            'ams_self_confirmed' => true,
            'finance_request_id' => $requestId,
            'finance_request_no' => (string) ($details['finance_request_no'] ?? ''),
        ), (string) $row['status'], 'finance_confirmed', 'Finance handoff confirmed in Asset Management.');
    }

    protected function patchLinked(array $user, $id, array $patch, $status, $event, $note)
    {
        $brandId = $this->brandId($user);
        return $this->transactionResult(function () use ($user, $id, $patch, $status, $event, $note, $brandId) {
            $row = $this->rawIncident($brandId, $id, true);
            if (!$row) {
                throw new \RuntimeException('Incident not found.');
            }
            $details = array_merge($this->decode($row['details_json'] ?? ''), $patch);
            $this->appendTimeline($details, $user, $event, $status, $note);
            $this->db->table($this->table)->where('brand_id', $brandId)->where('id', $id)->update(array(
                'status' => $status,
                'details_json' => $this->encode($details),
                'updated_by_user_id' => $this->actorId($user),
                'updated_at' => date('Y-m-d H:i:s'),
            ));
            $this->record($user, $id, (string) $row['asset_id'], $this->canonicalStatus((string) $row['status']), $status, 'asset.incident.' . $event, $note);
            return $this->decorateIncident($user, $this->hydrateRow($this->rawIncident($brandId, $id)), true);
        });
    }

    public function uploadDocument(array $user, $id, array $file, $docType = 'evidence', $notes = '')
    {
        $this->ensureSchema();
        $this->assertReporter($user);
        $row = $this->findIncident($user, (int) $id);
        if (in_array((string) $row['status'], array('closed', 'rejected', 'cancelled'), true) && !$this->canManage($user)) {
            throw new \RuntimeException('Documents cannot be added to this closed incident.');
        }
        $this->validateUpload($file);
        $brandId = $this->brandId($user);
        $reg = null;
        if (trim((string) ($row['asset_id'] ?? '')) !== '') {
            $reg = $this->registration($brandId, (string) $row['asset_id']);
        } elseif ((string) (($row['details']['incident_type'] ?? '')) === 'absconding') {
            $assets = (array) ($row['details']['absconding_assets'] ?? array());
            $first = $assets ? reset($assets) : null;
            if (is_array($first) && !empty($first['asset_id'])) {
                $reg = $this->registration($brandId, (string) $first['asset_id']);
            }
        }
        if (!$reg) {
            throw new \RuntimeException('No physical asset is available for attaching this incident document.');
        }
        (new SchemaInstaller())->ensureAssetDocumentsTable($this->db);
        $storedFile = \App\Libraries\AssetManagement\AmsFileStorage::storeUpload($file, $user, 'incidents', (int) $id, $docType);
        $stored = $storedFile['stored_name'];
        $absolute = $storedFile['absolute_path'];
        $original = basename((string) ($file['name'] ?? 'file'));
        $mime = $this->detectMime($absolute, (string) ($file['type'] ?? ''));
        try {
            $ok = $this->db->table('amserp_asset_documents')->insert(array(
                'brand_id' => $brandId,
                'registration_id' => (int) $reg['id'],
                'display_asset_id' => (string) $reg['display_asset_id'],
                'doc_type' => substr(preg_replace('/[^a-z0-9_\-]/i', '_', strtolower((string) $docType)), 0, 40) ?: 'evidence',
                'file_name' => substr($original, 0, 220),
                'stored_name' => $stored,
                'relative_path' => $storedFile['relative_path'],
                'mime_type' => $mime,
                'file_size' => (int) filesize($absolute),
                'notes' => substr(trim((string) $notes), 0, 500),
                'ops_ticket_id' => (int) $id,
                'uploaded_by_user_id' => $this->actorId($user),
                'uploaded_by_name' => $this->actorName($user),
                'created_at' => date('Y-m-d H:i:s'),
                'deleted' => 0,
            ));
            if (!$ok) {
                throw new \RuntimeException('Unable to save the incident document record.');
            }
        } catch (\Throwable $e) {
            @unlink($absolute);
            throw $e;
        }
        $this->record($user, (int) $id, (string) $row['asset_id'], (string) $row['status'], (string) $row['status'], 'asset.incident.document_uploaded', $original);
        return $this->findIncident($user, (int) $id);
    }

    protected function decorateIncident(array $user, array $row, $withDetail)
    {
        $details = is_array($row['details'] ?? null) ? $row['details'] : $this->decode($row['details_json'] ?? '');
        $row['details'] = $details;
        unset($row['details_json']);
        $row['id'] = (int) $row['id'];
        $row['status'] = $this->canonicalStatus((string) ($row['status'] ?? 'reported'));
        $row['status_label'] = $this->statusLabel($row['status']);
        $row['incident_type'] = (string) ($details['incident_type'] ?? 'other');
        $row['incident_type_label'] = (string) ($details['incident_type_label'] ?? $this->label($row['incident_type']));
        $row['severity'] = (string) ($details['severity'] ?? 'medium');
        $row['responsibility'] = (string) ($details['responsibility'] ?? 'undetermined');
        $row['resolution_action'] = (string) ($details['resolution_action'] ?? '');
        $row['finance_status'] = (string) ($details['finance_status'] ?? 'not_required');
        $row['finance_required'] = !empty($details['finance_required']);
        $row['department_name'] = (string) ($details['department_name'] ?? '');
        if ($row['incident_type'] === 'absconding' && !empty($details['response_due_at'])) {
            $row['is_overdue'] = !in_array($row['status'], array('resolved', 'closed', 'rejected', 'cancelled'), true)
                && strtotime((string) $details['response_due_at']) < time();
        } else {
            $row['is_overdue'] = !in_array($row['status'], array('resolved', 'closed', 'rejected', 'cancelled'), true)
                && strtotime((string) ($row['created_at'] ?? 'now')) < strtotime('-7 days');
        }
        $row['available_actions'] = $this->availableActions($user, $row);
        if ($withDetail) {
            $row['documents'] = $this->documentsForTicket((int) $row['brand_id'], (int) $row['id']);
            $row['linked'] = $this->linkedStatuses((int) $row['brand_id'], $details);
        }
        return $row;
    }

    protected function availableActions(array $user, array $row)
    {
        $status = (string) $row['status'];
        $details = (array) ($row['details'] ?? array());
        $type = strtolower((string) ($details['incident_type'] ?? ''));

        if (!$this->canManage($user)) {
            if (!$this->canReport($user)) return array();
            // Absconding/non-return cases are opened and controlled by Asset Admin.
            // The affected employee may see the case/evidence but must never be able
            // to cancel or mutate the admin investigation.
            if ($type === 'absconding') {
                return array('upload_document');
            }
            $map = array(
                'draft' => array('edit', 'report', 'cancel', 'upload_document'),
                'reported' => array('cancel', 'upload_document'),
                'more_info_required' => array('edit', 'submit_information', 'cancel', 'upload_document'),
            );
            return $map[$status] ?? array();
        }

        // Admin-created absconding / non-return case is employee-level rather
        // than asset-level. It stays in investigation until the response
        // deadline passes, then FIR escalation becomes available.
        if ($type === 'absconding') {
            $map = array(
                'reported' => array('start_review', 'reject', 'cancel', 'upload_document'),
                'under_review' => array('start_investigation', 'reject', 'cancel', 'upload_document'),
                'investigation_in_progress' => array('reject', 'cancel', 'upload_document'),
                'action_required' => array('resolve', 'upload_document'),
                'resolved' => array('close', 'reopen', 'upload_document'),
                'closed' => array('reopen', 'upload_document'),
                'reopened' => array('start_investigation', 'upload_document'),
            );
            $actions = $map[$status] ?? array();
            if ($status === 'investigation_in_progress' && empty($details['fir_required'])) {
                $dueAt = trim((string) ($details['response_due_at'] ?? ''));
                if ($dueAt !== '' && strtotime($dueAt) !== false && time() >= strtotime($dueAt)) {
                    $actions[] = 'mark_fir_required';
                }
            }
            return array_values(array_unique($actions));
        }

        $map = array(
            'draft' => array('edit', 'report', 'cancel', 'upload_document'),
            'reported' => array('start_review', 'reject', 'cancel', 'upload_document'),
            'under_review' => array('start_investigation', 'request_information', 'reject', 'cancel', 'upload_document'),
            'investigation_in_progress' => array('record_decision', 'request_information', 'reject', 'upload_document'),
            'more_info_required' => array('resume_investigation', 'reject', 'cancel', 'upload_document'),
            'reopened' => array('start_investigation', 'request_information', 'reject', 'upload_document'),
            'action_required' => array('resolve', 'reject', 'upload_document'),
            'resolution_in_progress' => array('resolve', 'upload_document'),
            'resolved' => array('close', 'reopen', 'upload_document'),
            'closed' => array('reopen', 'upload_document'),
        );
        $actions = $map[$status] ?? array();

        if ($type === 'damage' && in_array($status, array('action_required', 'resolution_in_progress'), true)) {
            if (empty($details['linked_repair_id'])) {
                $actions[] = 'create_repair';
            }
            if (!empty($details['penalty_required'])
                && !in_array((string) ($details['penalty_status'] ?? 'pending'), array('collected', 'waived'), true)
            ) {
                $actions[] = 'record_penalty';
            }
        }

        if ($type === 'loss' && in_array($status, array('action_required', 'resolution_in_progress'), true)) {
            if (empty($details['loss_unregistered_at'])) {
                $actions[] = 'confirm_loss';
            }
            if (!empty($details['penalty_required'])
                && !in_array((string) ($details['penalty_status'] ?? 'pending'), array('collected', 'waived'), true)
            ) {
                $actions[] = 'record_penalty';
            }
        }

        return array_values(array_unique($actions));
    }

    protected function normalizeRequest(array $reg, array $data, $report)
    {
        $nature = strtolower((string) ($reg['asset_nature'] ?? 'physical'));
        if ($nature !== 'physical') {
            throw new \RuntimeException('Damage & Loss incidents are available only for physical assets.');
        }

        $type = strtolower(trim((string) ($data['incident_type'] ?? '')));
        if (!in_array($type, self::$physicalTypes, true)) {
            throw new \InvalidArgumentException('Select Damage or Loss.');
        }

        $severity = strtolower(trim((string) ($data['severity'] ?? 'medium')));
        if (!in_array($severity, array('low', 'medium', 'high', 'critical'), true)) {
            throw new \InvalidArgumentException('Select a valid severity.');
        }

        $description = trim((string) ($data['description'] ?? $data['reason'] ?? ''));
        $incidentAt = trim((string) ($data['incident_at'] ?? ''));
        if ($report && ($description === '' || $incidentAt === '')) {
            throw new \InvalidArgumentException('Incident date/time and description are required.');
        }
        if ($incidentAt !== '' && strtotime($incidentAt) === false) {
            throw new \InvalidArgumentException('Enter a valid incident date and time.');
        }
        if ($incidentAt !== '' && strtotime($incidentAt) > time() + 300) {
            throw new \InvalidArgumentException('Incident date/time cannot be in the future.');
        }

        $usability = strtolower(trim((string) ($data['asset_usability'] ?? ($type === 'loss' ? 'not_applicable' : 'partially_usable'))));
        if (!in_array($usability, array('usable', 'partially_usable', 'not_usable', 'not_applicable'), true)) {
            throw new \InvalidArgumentException('Select a valid asset usability.');
        }

        $priority = in_array($severity, array('high', 'critical'), true) || $type === 'loss'
            ? 'urgent'
            : ($severity === 'medium' ? 'normal' : 'low');

        return array(
            'registration_id' => (int) $reg['id'],
            'incident_type' => $type,
            'incident_type_label' => $this->label($type),
            'incident_at' => $incidentAt,
            'incident_location' => trim((string) ($data['incident_location'] ?? '')),
            'description' => $description,
            'immediate_action' => trim((string) ($data['immediate_action'] ?? '')),
            'severity' => $severity,
            'priority' => $priority,
            'asset_available' => $type === 'loss' ? false : !empty($data['asset_available']),
            'asset_usability' => $type === 'loss' ? 'not_applicable' : $usability,
            'witnesses' => trim((string) ($data['witnesses'] ?? '')),
            'last_seen_at' => trim((string) ($data['last_seen_at'] ?? '')),
            'last_known_location' => trim((string) ($data['last_known_location'] ?? '')),
            'reported_as_physical_only' => true,
        );
    }

    protected function isDamageIncidentType($incidentType)
    {
        return in_array(strtolower(trim((string) $incidentType)), array(
            'damage', 'accident', 'environmental_damage', 'misuse',
        ), true);
    }

    protected function normalizeDecision(array $data, array $row)
    {
        $nature = strtolower((string) ($row['asset_nature'] ?? 'physical'));
        $incidentType = strtolower((string) (($row['details']['incident_type'] ?? '')));
        if ($nature !== 'physical' || !in_array($incidentType, array('damage', 'loss'), true)) {
            throw new \RuntimeException('The simplified decision workflow applies only to physical Damage or Loss incidents.');
        }

        $decisionReason = trim((string) ($data['decision_reason'] ?? $data['note'] ?? ''));
        $findings = trim((string) ($data['investigation_findings'] ?? ''));
        if ($decisionReason === '') {
            throw new \InvalidArgumentException('Decision reason is required.');
        }
        if ($findings === '') {
            throw new \InvalidArgumentException('Investigation findings are required.');
        }

        $negligence = !empty($data['employee_negligence']);
        $penaltyAmount = $this->nonNegative($data['penalty_amount'] ?? 0, 'Penalty amount');

        if ($incidentType === 'damage' && $negligence && $penaltyAmount <= 0) {
            throw new \InvalidArgumentException('Penalty amount is required when employee negligence is confirmed.');
        }
        if ($incidentType === 'loss' && $penaltyAmount <= 0) {
            throw new \InvalidArgumentException('Penalty amount is required for a confirmed lost physical asset.');
        }
        if ($penaltyAmount > 0 || $incidentType === 'loss') {
            $negligence = true;
        }

        $responsibility = $negligence ? 'employee' : 'accidental_non_recoverable';
        $resolution = $incidentType === 'damage' ? 'repair' : 'unregister_loss';

        return array(
            'responsibility' => $responsibility,
            'responsibility_label' => $this->label($responsibility),
            'decision_reason' => $decisionReason,
            'decision_at' => date('Y-m-d H:i:s'),
            'decision_by_user_id' => 0,
            'resolution_action' => $resolution,
            'resolution_label' => $incidentType === 'damage' ? 'Send to Repairs & Renewals' : 'Confirm Loss & Unregister Asset',
            'investigation_findings' => $findings,
            'employee_negligence' => $negligence,
            'penalty_required' => $penaltyAmount > 0,
            'penalty_amount' => $penaltyAmount,
            'penalty_status' => $penaltyAmount > 0 ? 'pending' : 'not_required',
            'penalty_reference' => '',
            'penalty_note' => '',
            'finance_required' => false,
            'finance_treatment' => 'none',
            'finance_status' => 'not_required',
            'financial_amount' => 0,
            'currency' => 'INR',
            'repair_handled_in_repairs' => $incidentType === 'damage',
            'loss_unregister_required' => $incidentType === 'loss',
        );
    }

    protected function validateResolutionReady($brandId, array $row, array $details)
    {
        $type = strtolower((string) ($details['incident_type'] ?? ''));
        $resolution = (string) ($details['resolution_action'] ?? '');
        if ($resolution === '') {
            throw new \RuntimeException('Record the investigation decision first.');
        }

        if (!empty($details['penalty_required'])
            && !in_array((string) ($details['penalty_status'] ?? 'pending'), array('collected', 'waived'), true)
        ) {
            throw new \RuntimeException('Record the employee penalty as Collected or Waived before resolving the incident.');
        }

        if ($type === 'damage') {
            $id = (int) ($details['linked_repair_id'] ?? 0);
            $linked = $id > 0 ? $this->db->table($this->table)
                ->where('brand_id', $brandId)
                ->where('id', $id)
                ->where('ticket_type', 'maintenance')
                ->get(1)->getRowArray() : null;
            if (!$linked || !in_array(strtolower((string) $linked['status']), array('completed', 'closed', 'repair_completed', 'finance_completed'), true)) {
                throw new \RuntimeException('The linked repair must be completed in Repairs & Renewals before resolving the Damage incident.');
            }
            return;
        }

        if ($type === 'loss') {
            if (empty($details['loss_unregistered_at'])) {
                throw new \RuntimeException('Confirm the loss and unregister the physical asset before resolving the incident.');
            }
            return;
        }

        if ($type === 'absconding') {
            if (empty($details['fir_required'])) {
                throw new \RuntimeException('Mark FIR Required after the response deadline before resolving this absconding incident.');
            }
            return;
        }
    }

    protected function linkedStatuses($brandId, array $details)
    {
        $out = array();
        foreach (array('repair' => 'linked_repair_id', 'disposal' => 'linked_disposal_id') as $type => $key) {
            $id = (int) ($details[$key] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $row = $this->db->table($this->table)->select('id,ticket_no,status')->where('brand_id', $brandId)->where('id', $id)->get(1)->getRowArray();
            if ($row) {
                $out[$type] = array('id' => (int) $row['id'], 'reference' => (string) $row['ticket_no'], 'status' => (string) $row['status']);
            }
        }
        return $out;
    }

    protected function summarizeIncidents(array $rows)
    {
        $summary = array(
            'total' => count($rows),
            'open' => 0,
            'damage' => 0,
            'loss_theft' => 0,
            'investigation' => 0,
            'penalty_pending' => 0,
            'fir_required' => 0,
            'overdue' => 0,
            'closed' => 0,
        );
        foreach ($rows as $row) {
            $status = (string) ($row['status'] ?? '');
            $type = (string) ($row['incident_type'] ?? '');
            $details = (array) ($row['details'] ?? array());
            if (!in_array($status, array('closed', 'rejected', 'cancelled'), true)) $summary['open']++;
            if ($type === 'damage') $summary['damage']++;
            if ($type === 'loss') $summary['loss_theft']++;
            if (in_array($status, array('under_review', 'investigation_in_progress', 'more_info_required', 'reopened'), true)) $summary['investigation']++;
            if (!empty($details['penalty_required'])
                && !in_array((string) ($details['penalty_status'] ?? 'pending'), array('collected', 'waived'), true)
            ) $summary['penalty_pending']++;
            if (!empty($details['fir_required'])) $summary['fir_required']++;
            if (!empty($row['is_overdue'])) $summary['overdue']++;
            if ($status === 'closed') $summary['closed']++;
        }
        return $summary;
    }

    protected function adminAssets(array $user)
    {
        $rows = $this->db->table('amserp_asset_registrations')->where('brand_id', $this->brandId($user))->where('deleted', 0)
            ->where('asset_nature', 'physical')
            ->whereNotIn('lifecycle_status', array('disposed', 'retired', 'lost'))->orderBy('asset_name', 'ASC')->limit(1200)->get()->getResultArray();
        return $this->assetMetadataRows($rows);
    }


    /** Employees currently holding one or more active physical assets. */
    protected function abscondingEmployees(array $user)
    {
        $brandId = $this->brandId($user);
        $rows = $this->db->table('amserp_asset_assignments a')
            ->select('a.employee_user_id,a.employee_name,a.employee_grid_id AS employee_code,a.employee_email,a.employee_department AS department_name,COUNT(a.id) AS asset_count')
            ->join('amserp_asset_registrations r', 'r.id = a.registration_id', 'inner')
            ->where('a.brand_id', $brandId)
            ->where('a.assignment_status', 'active')
            ->where('a.deleted', 0)
            ->where('r.deleted', 0)
            ->where('r.asset_nature', 'physical')
            ->whereNotIn('r.lifecycle_status', array('disposed', 'retired', 'lost'))
            ->groupBy(array('a.employee_user_id','a.employee_name','a.employee_grid_id','a.employee_email','a.employee_department'))
            ->orderBy('a.employee_name', 'ASC')
            ->limit(500)
            ->get()->getResultArray();
        foreach ($rows as &$row) {
            $row['employee_user_id'] = (int) ($row['employee_user_id'] ?? 0);
            $row['asset_count'] = (int) ($row['asset_count'] ?? 0);
        }
        unset($row);
        return $rows;
    }

    protected function physicalAssignmentsForEmployee($brandId, $employeeUserId)
    {
        $rows = $this->db->table('amserp_asset_assignments a')
            ->select('a.id AS assignment_id,a.display_asset_id AS asset_id,a.employee_user_id,a.employee_name,a.employee_grid_id AS employee_code,a.employee_department AS department_name,a.assigned_at,r.id AS registration_id,r.asset_name,r.category,r.lifecycle_status')
            ->join('amserp_asset_registrations r', 'r.id = a.registration_id', 'inner')
            ->where('a.brand_id', (int) $brandId)
            ->where('a.employee_user_id', (int) $employeeUserId)
            ->where('a.assignment_status', 'active')
            ->where('a.deleted', 0)
            ->where('r.deleted', 0)
            ->where('r.asset_nature', 'physical')
            ->whereNotIn('r.lifecycle_status', array('disposed', 'retired', 'lost'))
            ->orderBy('a.id', 'ASC')
            ->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(
                'assignment_id' => (int) $row['assignment_id'],
                'registration_id' => (int) $row['registration_id'],
                'asset_id' => (string) $row['asset_id'],
                'asset_name' => (string) $row['asset_name'],
                'category' => (string) ($row['category'] ?? ''),
                'lifecycle_status' => (string) ($row['lifecycle_status'] ?? ''),
                'assigned_at' => (string) ($row['assigned_at'] ?? ''),
            );
        }
        return $out;
    }

    protected function staffAssets(array $user)
    {
        $role = $this->role($user);

        // Team Lead may report for the existing team/department scope. Ordinary
        // employees/members may report only assets actively assigned to them.
        if ($role === 'operator') {
            $reportable = (new AssetLifecycleService())->listReportableAssets($user, '', 500);
        } else {
            $reportable = $this->ownAssignedAssets($user, 500);
        }

        $rows = array();
        foreach ($reportable as $asset) {
            $reg = $this->registration($this->brandId($user), (string) ($asset['asset_id'] ?? ''));
            if ($reg && strtolower((string) ($reg['asset_nature'] ?? 'physical')) === 'physical'
                && !in_array(strtolower((string) ($reg['lifecycle_status'] ?? '')), array('disposed', 'retired', 'lost'), true)
            ) {
                $rows[] = $reg;
            }
        }
        return $this->assetMetadataRows($rows);
    }

    /** Active assets assigned directly to the logged-in employee only. */
    protected function ownAssignedAssets(array $user, $limit = 500)
    {
        $brandId = $this->brandId($user);
        $actorId = $this->actorId($user);
        if ($brandId <= 0 || $actorId <= 0) return array();

        $limit = max(1, min(500, (int) $limit));
        $rows = $this->db->table('amserp_asset_assignments a')
            ->select('a.display_asset_id AS asset_id, a.employee_user_id, a.assignment_scope, a.id AS assignment_id')
            ->join('amserp_asset_registrations r', 'r.id = a.registration_id', 'inner')
            ->where('a.brand_id', $brandId)
            ->where('a.employee_user_id', $actorId)
            ->where('a.assignment_status', 'active')
            ->where('a.deleted', 0)
            ->where('r.deleted', 0)
            ->where('r.asset_nature', 'physical')
            ->whereNotIn('r.lifecycle_status', array('disposed', 'retired', 'lost'))
            ->orderBy('a.id', 'DESC')
            ->limit($limit)
            ->get()->getResultArray();

        return $rows;
    }

    protected function hasOwnAssignedAsset(array $user)
    {
        $brandId = $this->brandId($user);
        $actorId = $this->actorId($user);
        if ($brandId <= 0 || $actorId <= 0) return false;

        return $this->db->table('amserp_asset_assignments a')
            ->select('a.id')
            ->join('amserp_asset_registrations r', 'r.id = a.registration_id', 'inner')
            ->where('a.brand_id', $brandId)
            ->where('a.employee_user_id', $actorId)
            ->where('a.assignment_status', 'active')
            ->where('a.deleted', 0)
            ->where('r.deleted', 0)
            ->whereNotIn('r.lifecycle_status', array('disposed', 'retired'))
            ->get(1)->getRowArray() !== null;
    }

    protected function reportScope(array $user)
    {
        if ($this->canManage($user)) return 'brand';
        if ($this->role($user) === 'operator') return 'team';
        return 'self';
    }

    protected function assetMetadataRows(array $rows)
    {
        $out = array();
        $seen = array();
        foreach ($rows as $reg) {
            $id = (int) ($reg['id'] ?? 0);
            if ($id <= 0 || isset($seen[$id])) continue;
            $seen[$id] = true;
            $assignment = $this->activeAssignment($id);
            $snapshot = $this->assignmentSnapshot($assignment, $reg);
            $active = $this->activeIncident((int) $reg['brand_id'], (string) $reg['display_asset_id'], 0);
            $out[] = array(
                'registration_id' => $id,
                'asset_id' => (string) $reg['display_asset_id'],
                'asset_name' => (string) $reg['asset_name'],
                'asset_nature' => (string) $reg['asset_nature'],
                'category' => (string) ($reg['category'] ?? ''),
                'serial_or_license' => (string) ($reg['serial_or_license'] ?? ''),
                'lifecycle_status' => (string) ($reg['lifecycle_status'] ?? ''),
                'department_id' => (int) ($snapshot['department_id'] ?? $reg['department_id'] ?? 0),
                'department_name' => (string) ($snapshot['department_name'] ?? $reg['department_name'] ?? ''),
                'current_assignee' => $snapshot,
                'has_active_incident' => $active !== null,
                'active_incident_no' => (string) ($active['ticket_no'] ?? ''),
                'can_report' => $active === null,
            );
        }
        return $out;
    }

    protected function registration($brandId, $identity)
    {
        $row = (new AssetRegistryModel())->findRegistration((int) $brandId, (string) $identity);
        if (!$row) {
            throw new \RuntimeException('The asset is not registered in Asset Tracking.');
        }
        return $row;
    }

    protected function activeAssignment($registrationId)
    {
        return $this->db->table('amserp_asset_assignments')->where('registration_id', (int) $registrationId)
            ->where('assignment_status', 'active')->where('deleted', 0)->orderBy('id', 'DESC')->get(1)->getRowArray();
    }

    protected function assignmentSnapshot($assignment, array $reg)
    {
        if (!$assignment) {
            return array('assignment_id' => 0, 'scope' => 'unassigned', 'employee_user_id' => 0, 'display_name' => '', 'employee_code' => '', 'department_id' => (int) ($reg['department_id'] ?? 0), 'department_name' => (string) ($reg['department_name'] ?? ''), 'location_name' => (string) ($reg['location_name'] ?? ''));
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

    protected function activeIncident($brandId, $assetId, $excludeId = 0)
    {
        $builder = $this->db->table($this->table)->select('id,ticket_no,status')->where('brand_id', (int) $brandId)
            ->where('ticket_type', 'damage_loss')->where('asset_id', (string) $assetId)->where('deleted', 0)
            ->whereNotIn('status', array('closed', 'completed', 'rejected', 'cancelled'));
        if ($excludeId > 0) $builder->where('id !=', (int) $excludeId);
        return $builder->orderBy('id', 'DESC')->get(1)->getRowArray();
    }

    protected function rawIncident($brandId, $id, $forUpdate = false)
    {
        if ($forUpdate) {
            return $this->db->query('SELECT * FROM `amserp_ops_tickets` WHERE `brand_id`=? AND `id`=? AND `ticket_type`="damage_loss" AND `deleted`=0 FOR UPDATE', array((int) $brandId, (int) $id))->getRowArray();
        }
        return $this->db->table($this->table)->where('brand_id', (int) $brandId)->where('id', (int) $id)->where('ticket_type', 'damage_loss')->where('deleted', 0)->get(1)->getRowArray();
    }

    protected function assertWorkspace(array $user)
    {
        if (!$this->canOpenWorkspace($user)) throw new \RuntimeException('You are not authorized to access Asset Incidents.');
    }

    protected function assertManager(array $user)
    {
        if (!$this->canManage($user)) throw new \RuntimeException('Only Asset Admin can perform this action.');
    }

    protected function assertReporter(array $user)
    {
        if (!$this->canReport($user)) throw new \RuntimeException('You have read-only access to Asset Incidents.');
    }

    protected function assertAssetScope(array $user, array $reg)
    {
        if ($this->canManage($user)) return;
        $allowed = false;
        foreach ($this->staffAssets($user) as $asset) {
            if ((int) $asset['registration_id'] === (int) $reg['id']) { $allowed = true; break; }
        }
        if (!$allowed) {
            $message = $this->role($user) === 'operator'
                ? 'You may report incidents only for assets assigned to you or within your permitted team/department scope.'
                : 'You may report incidents only for assets currently assigned to you.';
            throw new \RuntimeException($message);
        }
    }

    protected function assertRowScope(array $user, array $row)
    {
        if ($this->canManage($user)) return;
        $actorId = $this->actorId($user);
        if ((int) ($row['created_by_user_id'] ?? 0) === $actorId || (int) ($row['employee_user_id'] ?? 0) === $actorId) return;
        if ($this->role($user) === 'operator' && (int) ($row['details']['department_id'] ?? 0) === (int) ($user['department_id'] ?? 0)) return;
        throw new \RuntimeException('This incident belongs to another employee or department.');
    }

    protected function assertIncidentAllowed(array $reg)
    {
        if (strtolower((string) ($reg['asset_nature'] ?? 'physical')) !== 'physical') {
            throw new \RuntimeException('Damage & Loss incidents are available only for physical assets.');
        }
        $life = strtolower((string) ($reg['lifecycle_status'] ?? ''));
        if (in_array($life, array('disposed', 'retired', 'disposal_pending', 'lost'), true)) {
            throw new \RuntimeException('Disposed, retired, lost, or disposal-pending assets cannot receive a new incident.');
        }
    }

    protected function requiresImmediateHold(array $details)
    {
        return in_array((string) ($details['incident_type'] ?? ''), array('loss', 'theft', 'account_compromised', 'credentials_exposed', 'unauthorized_access'), true)
            || (string) ($details['asset_usability'] ?? '') === 'not_usable'
            || (string) ($details['severity'] ?? '') === 'critical'
            || !empty($details['data_or_access_at_risk']);
    }

    protected function holdLifecycle(array $details)
    {
        if (in_array((string) ($details['incident_type'] ?? ''), array('loss', 'theft'), true)) return 'missing';
        if ((string) ($details['asset_usability'] ?? '') === 'not_usable') return 'damaged_unusable';
        return 'incident_under_review';
    }

    protected function requiresDecisionHold(array $details)
    {
        return !in_array((string) ($details['resolution_action'] ?? ''), array('no_action', 'restore_access', 'reset_credentials'), true);
    }

    protected function decisionLifecycle(array $details)
    {
        if (in_array((string) ($details['incident_type'] ?? ''), array('loss', 'theft'), true)) return 'missing';
        if (in_array((string) ($details['resolution_action'] ?? ''), array('repair', 'replace', 'disposal', 'write_off'), true)) return 'damaged_unusable';
        return 'incident_under_review';
    }

    protected function setAssetLifecycle(array $user, array $reg, $status, $currentStatus)
    {
        if (in_array(strtolower((string) ($reg['lifecycle_status'] ?? '')), array('disposed', 'retired', 'disposal_pending'), true)) {
            throw new \RuntimeException('The asset lifecycle no longer permits incident updates.');
        }
        $meta = $this->decode($reg['digital_meta_json'] ?? '');
        if (!is_array($meta['incident'] ?? null)) $meta['incident'] = array();
        $meta['incident']['current_status'] = (string) $currentStatus;
        $meta['incident']['updated_at'] = date('Y-m-d H:i:s');
        $this->db->table('amserp_asset_registrations')->where('id', (int) $reg['id'])->where('brand_id', (int) $reg['brand_id'])->update(array(
            'lifecycle_status' => (string) $status,
            'digital_meta_json' => $this->encode($meta),
            'updated_at' => date('Y-m-d H:i:s'),
        ));
        $this->event(
            (int) $reg['brand_id'],
            (string) ($reg['display_asset_id'] ?? $reg['asset_id'] ?? ''),
            'lifecycle',
            (int) $reg['id'],
            'asset.lifecycle.incident',
            (string) $status,
            $user,
            array('source' => 'incident', 'incident_status' => (string) $currentStatus, 'previous_lifecycle_status' => (string) ($reg['lifecycle_status'] ?? ''))
        );
    }

    protected function restoreAssetLifecycle(array $user, array $row, array $details, $reason)
    {
        $reg = $this->registration($this->brandId($user), (string) $row['asset_id']);
        $restore = strtolower(trim((string) ($details['pre_incident_lifecycle'] ?? '')));
        if ($restore === '' || in_array($restore, array('incident_under_review', 'missing', 'lost', 'damaged_unusable'), true)) {
            $restore = (string) ($reg['employee_assignment_status'] ?? '') === 'assigned' ? 'assigned' : 'available';
        }
        if (!in_array(strtolower((string) ($reg['lifecycle_status'] ?? '')), array('disposed', 'retired', 'disposal_pending'), true)) {
            $this->setAssetLifecycle($user, $reg, $restore, $reason);
        }
    }

    protected function documentsForTicket($brandId, $ticketId)
    {
        if (!$this->db->tableExists('amserp_asset_documents')) return array();
        $rows = $this->db->table('amserp_asset_documents')->where('brand_id', (int) $brandId)->where('ops_ticket_id', (int) $ticketId)->where('deleted', 0)->orderBy('id', 'DESC')->get()->getResultArray();
        foreach ($rows as &$doc) {
            $doc['id'] = (int) $doc['id'];
            $doc['download_url'] = site_url('api/v1/asset-management/incidents/' . (int) $ticketId . '/documents/' . (int) $doc['id'] . '/download');
        }
        unset($doc);
        return $rows;
    }

    protected function validateUpload(array $file)
    {
        if (empty($file['tmp_name']) || !is_file((string) $file['tmp_name'])) throw new \InvalidArgumentException('Select a valid file.');
        $size = (int) ($file['size'] ?? filesize((string) $file['tmp_name']));
        if ($size <= 0 || $size > 15 * 1024 * 1024) throw new \InvalidArgumentException('Files must be between 1 byte and 15 MB.');
        $name = basename((string) ($file['name'] ?? ''));
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $allowedByExtension = array(
            'pdf' => array('application/pdf'),
            'png' => array('image/png'),
            'jpg' => array('image/jpeg'),
            'jpeg' => array('image/jpeg'),
            'webp' => array('image/webp'),
            'txt' => array('text/plain'),
            'doc' => array('application/msword', 'application/octet-stream'),
            'docx' => array('application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'),
            'xls' => array('application/vnd.ms-excel', 'application/octet-stream'),
            'xlsx' => array('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'),
        );
        if (!isset($allowedByExtension[$ext])) throw new \InvalidArgumentException('Unsupported file type.');
        $mime = $this->detectMime((string) $file['tmp_name'], (string) ($file['type'] ?? ''));
        if (!in_array($mime, $allowedByExtension[$ext], true)) throw new \InvalidArgumentException('The file content does not match its extension.');
    }

    protected function detectMime($path, $fallback = '')
    {
        if (function_exists('finfo_open')) {
            $f = finfo_open(FILEINFO_MIME_TYPE);
            if ($f) { $mime = finfo_file($f, $path); finfo_close($f); if (is_string($mime) && $mime !== '') return $mime; }
        }
        return trim((string) $fallback) ?: 'application/octet-stream';
    }

    protected function lockRegistration($id)
    {
        $row = $this->db->query('SELECT * FROM `amserp_asset_registrations` WHERE `id`=? AND `deleted`=0 FOR UPDATE', array((int) $id))->getRowArray();
        if (!$row) throw new \RuntimeException('Asset registration no longer exists.');
        return $row;
    }

    protected function acquireLock($name, $timeout)
    {
        $row = $this->db->query('SELECT GET_LOCK(?, ?) AS acquired', array((string) $name, (int) $timeout))->getRowArray();
        if ((int) ($row['acquired'] ?? 0) !== 1) throw new \RuntimeException('This incident is being updated. Please retry.');
    }

    protected function releaseLock($name)
    {
        try { $this->db->query('SELECT RELEASE_LOCK(?)', array((string) $name)); } catch (\Throwable $e) {}
    }

    protected function appendTimeline(array &$details, array $user, $event, $status, $note)
    {
        if (!is_array($details['timeline'] ?? null)) $details['timeline'] = array();
        $details['timeline'][] = array('at' => date('Y-m-d H:i:s'), 'event' => (string) $event, 'status' => (string) $status, 'by_user_id' => $this->actorId($user), 'by' => $this->actorName($user), 'note' => trim((string) $note));
        $details['timeline'] = array_slice($details['timeline'], -150);
    }

    protected function record(array $user, $id, $assetId, $from, $to, $event, $note)
    {
        $this->event($this->brandId($user), $assetId, 'incident', (int) $id, $event, $to, $user, array('from_status' => $from, 'to_status' => $to, 'note' => trim((string) $note)));
    }

    protected function role(array $user)
    {
        $role = strtolower(trim((string) ($user['role'] ?? 'viewer')));
        if ($role === 'manager') return 'admin';
        return $role;
    }

    protected function canonicalStatus($status)
    {
        $map = array('submitted' => 'reported', 'in_progress' => 'resolution_in_progress', 'completed' => 'closed');
        $status = strtolower(trim((string) $status));
        return $map[$status] ?? $status;
    }

    protected function statusAliases($status)
    {
        $map = array('reported' => array('reported', 'submitted'), 'resolution_in_progress' => array('resolution_in_progress', 'in_progress'), 'closed' => array('closed', 'completed'));
        return $map[$status] ?? array($status);
    }

    protected function statusLabel($status)
    {
        return $this->label($status);
    }

    protected function label($value)
    {
        return ucwords(str_replace('_', ' ', (string) $value));
    }

    protected function nonNegative($value, $label)
    {
        if ($value === '' || $value === null) return 0.0;
        if (!is_numeric($value) || (float) $value < 0) throw new \InvalidArgumentException($label . ' must be zero or greater.');
        return round((float) $value, 2);
    }

    protected function decode($json)
    {
        if (is_array($json)) return $json;
        $row = json_decode((string) $json, true);
        return is_array($row) ? $row : array();
    }

    protected function encode(array $value)
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
