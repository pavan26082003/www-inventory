<?php

namespace App\Models\AssetManagement;

/**
 * Immutable AMS activity log and formal asset-verification audit workflow.
 */
class AssetAuditModel extends AssetManagementBaseModel
{
    protected $ticketTable = 'amserp_ops_tickets';
    protected $itemTable = 'amserp_audit_items';

    public function __construct()
    {
        parent::__construct();
        $this->ensureSchema();
    }

    public function dashboard(array $user, array $filters = array())
    {
        $brandId = (int) ($user['brand_id'] ?? 0);
        return array(
            'summary' => $this->summary($brandId),
            'logs' => $this->listLogs($brandId, $filters),
            'verification_audits' => $this->listVerificationAudits($brandId, $filters),
            'filter_options' => array(
                'sources' => array('registration', 'assignment', 'request', 'maintenance', 'renewal', 'incident', 'disposal', 'finance', 'audit', 'system'),
                'risks' => array('normal', 'medium', 'high', 'critical'),
                'statuses' => array('scheduled', 'in_progress', 'findings_review', 'completed', 'cancelled'),
            ),
        );
    }

    public function listLogs($brandId, array $filters = array())
    {
        $brandId = (int) $brandId;
        $limit = min(250, max(20, (int) ($filters['limit'] ?? 100)));
        if (!$this->db->tableExists('amserp_asset_events')) {
            return array();
        }

        $builder = $this->db->table('amserp_asset_events')
            ->where('brand_id', $brandId);
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $builder->groupStart()
                ->like('event_type', $search)
                ->orLike('asset_id', $search)
                ->orLike('actor_name', $search)
                ->orLike('entity_type', $search)
                ->orLike('status', $search)
                ->orLike('payload_json', $search)
                ->groupEnd();
        }
        $source = strtolower(trim((string) ($filters['source'] ?? '')));
        if ($source !== '') {
            $builder->groupStart()
                ->where('entity_type', $source)
                ->orLike('event_type', $source)
                ->groupEnd();
        }
        $actor = trim((string) ($filters['actor'] ?? ''));
        if ($actor !== '') {
            $builder->like('actor_name', $actor);
        }
        $assetId = trim((string) ($filters['asset_id'] ?? ''));
        if ($assetId !== '') {
            $builder->like('asset_id', $assetId);
        }
        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if ($dateFrom !== '') {
            $builder->where('created_at >=', $dateFrom . ' 00:00:00');
        }
        if ($dateTo !== '') {
            $builder->where('created_at <=', $dateTo . ' 23:59:59');
        }

        $rows = $builder->orderBy('created_at', 'DESC')->limit($limit)->get()->getResultArray();
        $riskFilter = strtolower(trim((string) ($filters['risk'] ?? '')));
        $out = array();
        foreach ($rows as $row) {
            $item = $this->presentLog($row);
            if ($riskFilter !== '' && $item['risk'] !== $riskFilter) {
                continue;
            }
            $out[] = $item;
        }
        return $out;
    }

    public function findLog($brandId, $id)
    {
        $row = $this->db->table('amserp_asset_events')
            ->where('brand_id', (int) $brandId)
            ->where('id', (int) $id)
            ->get(1)->getRowArray();
        if (!$row) {
            throw new \RuntimeException('Audit log entry not found.');
        }
        return $this->presentLog($row, true);
    }

    public function listVerificationAudits($brandId, array $filters = array())
    {
        if (!$this->db->tableExists($this->ticketTable)) {
            return array();
        }
        $builder = $this->db->table($this->ticketTable)
            ->where('brand_id', (int) $brandId)
            ->where('ticket_type', 'audit')
            ->where('deleted', 0);

        $search = trim((string) ($filters['audit_search'] ?? $filters['search_audits'] ?? ''));
        if ($search !== '') {
            $builder->groupStart()
                ->like('ticket_no', $search)
                ->orLike('asset_name', $search)
                ->orLike('reason', $search)
                ->orLike('details_json', $search)
                ->groupEnd();
        }
        $status = strtolower(trim((string) ($filters['audit_status'] ?? '')));
        if ($status !== '') {
            $builder->where('status', $status);
        }
        $rows = $builder->orderBy('created_at', 'DESC')->limit(150)->get()->getResultArray();
        return array_map(array($this, 'presentAudit'), $rows);
    }

    public function findAudit($brandId, $id)
    {
        $row = $this->db->table($this->ticketTable)
            ->where('brand_id', (int) $brandId)
            ->where('ticket_type', 'audit')
            ->where('deleted', 0)
            ->where('id', (int) $id)
            ->get(1)->getRowArray();
        if (!$row) {
            throw new \RuntimeException('Verification audit not found.');
        }
        return $this->presentAudit($row, true);
    }

    public function listItems($brandId, $auditId)
    {
        if (!$this->db->tableExists($this->itemTable)) {
            return array();
        }
        $rows = $this->db->table($this->itemTable)
            ->where('brand_id', (int) $brandId)
            ->where('audit_ticket_id', (int) $auditId)
            ->orderBy('verification_status = \'pending\'', 'DESC', false)
            ->orderBy('asset_name', 'ASC')
            ->get()->getResultArray();
        return array_map(array($this, 'presentItem'), $rows);
    }

    public function createAudit(array $user, array $input)
    {
        $brandId = (int) ($user['brand_id'] ?? 0);
        $title = trim((string) ($input['audit_title'] ?? ''));
        $scope = strtolower(trim((string) ($input['audit_scope'] ?? '')));
        $scheduledDate = trim((string) ($input['scheduled_date'] ?? ''));
        $auditor = trim((string) ($input['auditor_name'] ?? ''));
        $objective = trim((string) ($input['objective'] ?? ''));
        $natureScope = strtolower(trim((string) ($input['asset_nature_scope'] ?? 'all')));
        $validScopes = array('full_inventory', 'department', 'location', 'category', 'sample');
        if (!in_array($natureScope, array('all', 'physical', 'digital'), true)) {
            $natureScope = 'all';
        }

        if ($title === '' || strlen($title) > 180) {
            throw new \InvalidArgumentException('Audit title is required and must be under 180 characters.');
        }
        if (!in_array($scope, $validScopes, true)) {
            throw new \InvalidArgumentException('Select a valid audit scope.');
        }
        if (!$this->validDate($scheduledDate)) {
            throw new \InvalidArgumentException('Select a valid scheduled date.');
        }
        if ($scheduledDate < date('Y-m-d')) {
            throw new \InvalidArgumentException('Scheduled date cannot be in the past.');
        }
        if ($auditor === '' || strlen($auditor) > 180) {
            throw new \InvalidArgumentException('Auditor or audit owner is required.');
        }
        if ($objective === '') {
            throw new \InvalidArgumentException('Audit objective is required.');
        }
        if ($scope === 'department' && (int) ($input['department_id'] ?? 0) <= 0 && trim((string) ($input['department_name'] ?? '')) === '') {
            throw new \InvalidArgumentException('Department is required for a department audit.');
        }
        if ($scope === 'location' && trim((string) ($input['location_name'] ?? '')) === '') {
            throw new \InvalidArgumentException('Location is required for a location audit.');
        }
        if ($scope === 'category' && trim((string) ($input['category_name'] ?? '')) === '') {
            throw new \InvalidArgumentException('Category is required for a category audit.');
        }
        if ($scope === 'sample' && (int) ($input['sample_size'] ?? 0) <= 0) {
            throw new \InvalidArgumentException('Sample size must be greater than zero.');
        }

        $duplicate = $this->db->table($this->ticketTable)
            ->where('brand_id', $brandId)
            ->where('ticket_type', 'audit')
            ->where('asset_name', $title)
            ->whereNotIn('status', array('completed', 'cancelled'))
            ->like('details_json', '"scheduled_date":"' . $scheduledDate . '"')
            ->where('deleted', 0)
            ->get(1)->getRowArray();
        if ($duplicate) {
            throw new \RuntimeException('An open audit with the same title and date already exists.');
        }

        return $this->transactionResult(function () use ($user, $input, $brandId, $title, $scope, $natureScope, $scheduledDate, $auditor, $objective) {
            $now = date('Y-m-d H:i:s');
            $ticketNo = $this->nextNumber($this->ticketTable, 'ticket_no', 'AUD-' . date('Ym') . '-', $brandId);
            $details = array(
                'audit_title' => $title,
                'audit_scope' => $scope,
                'asset_nature_scope' => $natureScope,
                'scheduled_date' => $scheduledDate,
                'auditor_name' => $auditor,
                'department_id' => (int) ($input['department_id'] ?? 0),
                'department_name' => trim((string) ($input['department_name'] ?? '')),
                'location_name' => trim((string) ($input['location_name'] ?? '')),
                'category_name' => trim((string) ($input['category_name'] ?? '')),
                'sample_size' => max(0, (int) ($input['sample_size'] ?? 0)),
                'objective' => $objective,
                'expected_count' => 0,
                'verified_count' => 0,
                'matched_count' => 0,
                'missing_count' => 0,
                'damaged_count' => 0,
                'untagged_count' => 0,
                'exceptions_count' => 0,
                'pending_count' => 0,
                'findings' => '',
                'recommendations' => '',
                'completion_notes' => '',
                'timeline' => array($this->timelineItem('Audit scheduled', $user, 'scheduled')),
            );
            $this->db->table($this->ticketTable)->insert(array(
                'brand_id' => $brandId,
                'ticket_no' => $ticketNo,
                'ticket_type' => 'audit',
                'asset_id' => null,
                'asset_name' => $title,
                'asset_nature' => $natureScope === 'digital' ? 'digital' : 'physical',
                'status' => 'scheduled',
                'priority' => strtolower(trim((string) ($input['priority'] ?? 'normal'))) === 'high' ? 'high' : 'normal',
                'reason' => $objective,
                'details_json' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'created_by_user_id' => $this->actorId($user),
                'updated_by_user_id' => $this->actorId($user),
                'created_at' => $now,
                'updated_at' => $now,
                'deleted' => 0,
            ));
            $id = (int) $this->db->insertID();
            $this->event($brandId, '', 'audit', $id, 'audit_scheduled', 'scheduled', $user, array(
                'ticket_no' => $ticketNo,
                'audit_title' => $title,
                'audit_scope' => $scope,
                'asset_nature_scope' => $natureScope,
                'scheduled_date' => $scheduledDate,
                'auditor_name' => $auditor,
            ));
            return $this->findAudit($brandId, $id);
        });
    }

    public function applyAction(array $user, $id, $action, array $input = array())
    {
        $brandId = (int) ($user['brand_id'] ?? 0);
        $action = strtolower(trim((string) $action));

        return $this->transactionResult(function () use ($user, $brandId, $id, $action, $input) {
            $row = $this->db->query(
                'SELECT * FROM `' . $this->ticketTable . '` WHERE `brand_id`=? AND `ticket_type`=? AND `deleted`=0 AND `id`=? FOR UPDATE',
                array($brandId, 'audit', (int) $id)
            )->getRowArray();
            if (!$row) {
                throw new \RuntimeException('Verification audit not found.');
            }

            $status = strtolower((string) ($row['status'] ?? ''));
            $details = $this->decodeDetails($row['details_json'] ?? null);
            $next = '';
            $eventType = '';
            $label = '';

            if ($action === 'start') {
                if ($status !== 'scheduled') {
                    throw new \RuntimeException('Only a scheduled audit can be started.');
                }
                $items = $this->createAuditSnapshot($brandId, (int) $row['id'], $row, $details);
                if (!$items) {
                    throw new \RuntimeException('No eligible assets were found for the selected audit scope.');
                }
                $details = $this->applyCountSummary($details, $this->countSummary($brandId, (int) $row['id']));
                $next = 'in_progress';
                $eventType = 'audit_started';
                $label = 'Audit started';
                $details['started_at'] = date('Y-m-d H:i:s');
                $details['snapshot_created_at'] = date('Y-m-d H:i:s');
            } elseif ($action === 'submit_findings') {
                if ($status !== 'in_progress') {
                    throw new \RuntimeException('Findings can only be submitted for an audit in progress.');
                }
                $details = $this->applyCountSummary($details, $this->countSummary($brandId, (int) $row['id']));
                if ((int) ($details['expected_count'] ?? 0) <= 0) {
                    throw new \RuntimeException('The audit has no verification assets. Start it again after correcting the scope.');
                }
                if ((int) ($details['pending_count'] ?? 0) > 0) {
                    throw new \RuntimeException((int) $details['pending_count'] . ' asset(s) still require verification before findings can be submitted.');
                }
                $details['findings'] = trim((string) ($input['findings'] ?? ''));
                $details['recommendations'] = trim((string) ($input['recommendations'] ?? ''));
                if ($details['findings'] === '') {
                    throw new \InvalidArgumentException('Audit findings are required.');
                }
                $details['findings_submitted_at'] = date('Y-m-d H:i:s');
                $next = 'findings_review';
                $eventType = 'audit_findings_submitted';
                $label = 'Findings submitted';
            } elseif ($action === 'complete') {
                if ($status !== 'findings_review') {
                    throw new \RuntimeException('Review the findings before completing the audit.');
                }
                $details = $this->applyCountSummary($details, $this->countSummary($brandId, (int) $row['id']));
                if ((int) ($details['pending_count'] ?? 0) > 0) {
                    throw new \RuntimeException('All assets must remain verified before the audit can be completed.');
                }
                $details['completion_notes'] = trim((string) ($input['completion_notes'] ?? ''));
                if ($details['completion_notes'] === '') {
                    throw new \InvalidArgumentException('Completion notes are required.');
                }
                $details['completed_at'] = date('Y-m-d H:i:s');
                $next = 'completed';
                $eventType = 'audit_completed';
                $label = 'Audit completed';
            } elseif ($action === 'cancel') {
                if (in_array($status, array('completed', 'cancelled'), true)) {
                    throw new \RuntimeException('This audit is already closed.');
                }
                $reason = trim((string) ($input['reason'] ?? ''));
                if ($reason === '') {
                    throw new \InvalidArgumentException('Cancellation reason is required.');
                }
                $details['cancellation_reason'] = $reason;
                $details['cancelled_at'] = date('Y-m-d H:i:s');
                $next = 'cancelled';
                $eventType = 'audit_cancelled';
                $label = 'Audit cancelled';
            } else {
                throw new \InvalidArgumentException('Unknown audit action.');
            }

            if (!isset($details['timeline']) || !is_array($details['timeline'])) {
                $details['timeline'] = array();
            }
            $details['timeline'][] = $this->timelineItem($label, $user, $next);
            $this->db->table($this->ticketTable)->where('id', (int) $row['id'])->where('brand_id', $brandId)->update(array(
                'status' => $next,
                'details_json' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'resolution' => $next === 'completed' ? (string) ($details['completion_notes'] ?? '') : ($next === 'cancelled' ? (string) ($details['cancellation_reason'] ?? '') : null),
                'updated_by_user_id' => $this->actorId($user),
                'updated_at' => date('Y-m-d H:i:s'),
            ));
            $this->event($brandId, '', 'audit', (int) $row['id'], $eventType, $next, $user, array(
                'ticket_no' => (string) ($row['ticket_no'] ?? ''),
                'audit_title' => (string) ($row['asset_name'] ?? ''),
                'counts' => array(
                    'expected' => (int) ($details['expected_count'] ?? 0),
                    'verified' => (int) ($details['verified_count'] ?? 0),
                    'matched' => (int) ($details['matched_count'] ?? 0),
                    'missing' => (int) ($details['missing_count'] ?? 0),
                    'damaged' => (int) ($details['damaged_count'] ?? 0),
                    'untagged' => (int) ($details['untagged_count'] ?? 0),
                    'exceptions' => (int) ($details['exceptions_count'] ?? 0),
                    'pending' => (int) ($details['pending_count'] ?? 0),
                ),
            ));
            return $this->findAudit($brandId, (int) $row['id']);
        });
    }

    public function verifyItem(array $user, $auditId, $itemId, array $input)
    {
        $brandId = (int) ($user['brand_id'] ?? 0);
        $status = strtolower(trim((string) ($input['verification_status'] ?? '')));
        $validStatuses = array('verified', 'missing', 'damaged', 'moved', 'untagged', 'exception');
        if (!in_array($status, $validStatuses, true)) {
            throw new \InvalidArgumentException('Select a valid verification result.');
        }
        $remarks = trim((string) ($input['remarks'] ?? ''));
        if ($status !== 'verified' && $remarks === '') {
            throw new \InvalidArgumentException('Remarks are required for an exception result.');
        }

        return $this->transactionResult(function () use ($user, $brandId, $auditId, $itemId, $input, $status, $remarks) {
            $audit = $this->db->query(
                'SELECT * FROM `' . $this->ticketTable . '` WHERE `brand_id`=? AND `ticket_type`=? AND `deleted`=0 AND `id`=? FOR UPDATE',
                array($brandId, 'audit', (int) $auditId)
            )->getRowArray();
            if (!$audit) {
                throw new \RuntimeException('Verification audit not found.');
            }
            if ((string) ($audit['status'] ?? '') !== 'in_progress') {
                throw new \RuntimeException('Assets can only be verified while the audit is in progress.');
            }
            $item = $this->db->query(
                'SELECT * FROM `' . $this->itemTable . '` WHERE `brand_id`=? AND `audit_ticket_id`=? AND `id`=? FOR UPDATE',
                array($brandId, (int) $auditId, (int) $itemId)
            )->getRowArray();
            if (!$item) {
                throw new \RuntimeException('Audit asset item not found.');
            }

            $observedAssignee = trim((string) ($input['observed_assignee'] ?? ''));
            $observedLocation = trim((string) ($input['observed_location'] ?? ''));
            $observedCondition = trim((string) ($input['observed_condition'] ?? ''));
            if ($status === 'verified') {
                if ($observedAssignee === '') $observedAssignee = (string) ($item['expected_assignee_name'] ?? '');
                if ($observedLocation === '') $observedLocation = (string) ($item['expected_location'] ?? '');
                if ($observedCondition === '') $observedCondition = 'Good / as expected';
            }

            $now = date('Y-m-d H:i:s');
            $this->db->table($this->itemTable)
                ->where('brand_id', $brandId)
                ->where('audit_ticket_id', (int) $auditId)
                ->where('id', (int) $itemId)
                ->update(array(
                    'verification_status' => $status,
                    'observed_assignee' => $observedAssignee !== '' ? $observedAssignee : null,
                    'observed_location' => $observedLocation !== '' ? $observedLocation : null,
                    'observed_condition' => $observedCondition !== '' ? $observedCondition : null,
                    'remarks' => $remarks !== '' ? $remarks : null,
                    'verified_by_user_id' => $this->actorId($user),
                    'verified_by_name' => $this->actorName($user),
                    'verified_at' => $now,
                    'updated_at' => $now,
                ));

            $details = $this->decodeDetails($audit['details_json'] ?? null);
            $details = $this->applyCountSummary($details, $this->countSummary($brandId, (int) $auditId));
            $this->db->table($this->ticketTable)
                ->where('brand_id', $brandId)
                ->where('id', (int) $auditId)
                ->update(array(
                    'details_json' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'updated_by_user_id' => $this->actorId($user),
                    'updated_at' => $now,
                ));

            $this->event($brandId, (string) ($item['asset_id'] ?? ''), 'audit_item', (int) $itemId, 'audit_asset_verified', $status, $user, array(
                'audit_ticket_id' => (int) $auditId,
                'audit_ticket_no' => (string) ($audit['ticket_no'] ?? ''),
                'registration_id' => (int) ($item['registration_id'] ?? 0),
                'asset_name' => (string) ($item['asset_name'] ?? ''),
                'verification_status' => $status,
                'observed_assignee' => $observedAssignee,
                'observed_location' => $observedLocation,
                'observed_condition' => $observedCondition,
                'remarks' => $remarks,
            ));
            return $this->findAudit($brandId, (int) $auditId);
        });
    }

    protected function createAuditSnapshot($brandId, $auditId, array $auditRow, array $details)
    {
        $existing = $this->db->table($this->itemTable)
            ->where('brand_id', (int) $brandId)
            ->where('audit_ticket_id', (int) $auditId)
            ->countAllResults();
        if ($existing > 0) {
            return $this->listItems($brandId, $auditId);
        }

        $builder = $this->db->table('amserp_asset_registrations r')
            ->select('r.id,r.display_asset_id,r.registration_no,r.asset_name,r.asset_nature,r.category,r.location_name,r.department_id,r.department_name,r.lifecycle_status,a.employee_user_id,a.employee_name,a.employee_department,a.employee_location,a.department_id AS assignment_department_id,a.department_name AS assignment_department,a.location_name AS assignment_location,a.full_address,a.assignment_scope')
            ->join('amserp_asset_assignments a', "a.registration_id=r.id AND a.brand_id=r.brand_id AND a.assignment_status='active'", 'left')
            ->where('r.brand_id', (int) $brandId)
            ->where('r.deleted', 0)
            ->whereNotIn('r.lifecycle_status', array('disposed', 'disposal_pending'))
            ->orderBy('r.id', 'ASC');
        $nature = strtolower((string) ($details['asset_nature_scope'] ?? 'all'));
        if (in_array($nature, array('physical', 'digital'), true)) {
            $builder->where('r.asset_nature', $nature);
        }
        $rows = $builder->get()->getResultArray();

        $assets = array();
        foreach ($rows as $row) {
            $registrationId = (int) ($row['id'] ?? 0);
            if ($registrationId <= 0) continue;
            if (!isset($assets[$registrationId])) {
                $assets[$registrationId] = array(
                    'registration_id' => $registrationId,
                    'asset_id' => trim((string) ($row['display_asset_id'] ?? '')) !== '' ? (string) $row['display_asset_id'] : (string) ($row['registration_no'] ?? ''),
                    'asset_name' => (string) ($row['asset_name'] ?? 'Asset'),
                    'asset_nature' => (string) ($row['asset_nature'] ?? 'physical'),
                    'category_name' => (string) ($row['category'] ?? ''),
                    'registration_department_id' => (int) ($row['department_id'] ?? 0),
                    'registration_department' => (string) ($row['department_name'] ?? ''),
                    'registration_location' => (string) ($row['location_name'] ?? ''),
                    'assignee_ids' => array(),
                    'assignees' => array(),
                    'departments' => array(),
                    'department_ids' => array(),
                    'locations' => array(),
                );
            }
            if ((int) ($row['employee_user_id'] ?? 0) > 0) {
                $assets[$registrationId]['assignee_ids'][(int) $row['employee_user_id']] = true;
            }
            $this->collectUnique($assets[$registrationId]['assignees'], $row['employee_name'] ?? '');
            $this->collectUnique($assets[$registrationId]['departments'], $row['assignment_department'] ?? $row['employee_department'] ?? '');
            $departmentId = (int) ($row['assignment_department_id'] ?? 0);
            if ($departmentId > 0) $assets[$registrationId]['department_ids'][$departmentId] = true;
            $this->collectUnique($assets[$registrationId]['locations'], $row['assignment_location'] ?? $row['employee_location'] ?? $row['full_address'] ?? '');
        }

        $scope = strtolower((string) ($details['audit_scope'] ?? 'full_inventory'));
        $filtered = array();
        foreach ($assets as $asset) {
            if ($this->assetMatchesScope($asset, $scope, $details)) {
                $filtered[] = $asset;
            }
        }
        if ($scope === 'sample') {
            $ticketNo = (string) ($auditRow['ticket_no'] ?? $auditId);
            usort($filtered, function ($a, $b) use ($ticketNo) {
                return strcmp(sha1($ticketNo . ':' . $a['registration_id']), sha1($ticketNo . ':' . $b['registration_id']));
            });
            $filtered = array_slice($filtered, 0, max(1, (int) ($details['sample_size'] ?? 0)));
        }

        $now = date('Y-m-d H:i:s');
        foreach ($filtered as $asset) {
            $assigneeIds = array_keys($asset['assignee_ids']);
            $assigneeNames = array_keys($asset['assignees']);
            $departments = array_keys($asset['departments']);
            $locations = array_keys($asset['locations']);
            $expectedDepartment = $departments ? implode(', ', $departments) : (string) $asset['registration_department'];
            $expectedLocation = $locations ? implode(', ', $locations) : (string) $asset['registration_location'];
            $this->db->table($this->itemTable)->insert(array(
                'brand_id' => (int) $brandId,
                'audit_ticket_id' => (int) $auditId,
                'registration_id' => (int) $asset['registration_id'],
                'asset_id' => (string) $asset['asset_id'],
                'asset_name' => (string) $asset['asset_name'],
                'asset_nature' => (string) $asset['asset_nature'],
                'category_name' => (string) $asset['category_name'],
                'expected_assignee_user_id' => count($assigneeIds) === 1 ? (int) $assigneeIds[0] : null,
                'expected_assignee_name' => $assigneeNames ? implode(', ', $assigneeNames) : null,
                'expected_department' => $expectedDepartment !== '' ? $expectedDepartment : null,
                'expected_location' => $expectedLocation !== '' ? $expectedLocation : null,
                'verification_status' => 'pending',
                'created_at' => $now,
                'updated_at' => $now,
            ));
        }
        return $this->listItems($brandId, $auditId);
    }

    protected function assetMatchesScope(array $asset, $scope, array $details)
    {
        if ($scope === 'full_inventory' || $scope === 'sample') return true;
        if ($scope === 'department') {
            $departmentId = (int) ($details['department_id'] ?? 0);
            if ($departmentId > 0 && ($departmentId === (int) ($asset['registration_department_id'] ?? 0) || isset($asset['department_ids'][$departmentId]))) {
                return true;
            }
            $target = $this->normalise((string) ($details['department_name'] ?? ''));
            if ($target === '') return false;
            if ($this->normalise((string) ($asset['registration_department'] ?? '')) === $target) return true;
            foreach (array_keys($asset['departments']) as $value) {
                if ($this->normalise($value) === $target) return true;
            }
            return false;
        }
        if ($scope === 'location') {
            $target = $this->normalise((string) ($details['location_name'] ?? ''));
            if ($target === '') return false;
            $values = array_merge(array((string) ($asset['registration_location'] ?? '')), array_keys($asset['locations']));
            foreach ($values as $value) {
                $normal = $this->normalise($value);
                if ($normal !== '' && ($normal === $target || strpos($normal, $target) !== false)) return true;
            }
            return false;
        }
        if ($scope === 'category') {
            return $this->normalise((string) ($asset['category_name'] ?? '')) === $this->normalise((string) ($details['category_name'] ?? ''));
        }
        return false;
    }

    protected function collectUnique(array &$target, $value)
    {
        $value = trim((string) $value);
        if ($value !== '') $target[$value] = true;
    }

    protected function normalise($value)
    {
        return strtolower(trim(preg_replace('/\\s+/', ' ', (string) $value)));
    }

    protected function countSummary($brandId, $auditId)
    {
        $rows = $this->db->table($this->itemTable)
            ->select('verification_status, COUNT(*) AS total')
            ->where('brand_id', (int) $brandId)
            ->where('audit_ticket_id', (int) $auditId)
            ->groupBy('verification_status')
            ->get()->getResultArray();
        $byStatus = array('pending' => 0, 'verified' => 0, 'missing' => 0, 'damaged' => 0, 'moved' => 0, 'untagged' => 0, 'exception' => 0);
        foreach ($rows as $row) {
            $key = strtolower((string) ($row['verification_status'] ?? 'pending'));
            if (array_key_exists($key, $byStatus)) $byStatus[$key] = (int) ($row['total'] ?? 0);
        }
        $expected = array_sum($byStatus);
        return array(
            'expected_count' => $expected,
            'pending_count' => $byStatus['pending'],
            'verified_count' => $expected - $byStatus['pending'],
            'matched_count' => $byStatus['verified'],
            'missing_count' => $byStatus['missing'],
            'damaged_count' => $byStatus['damaged'],
            'untagged_count' => $byStatus['untagged'],
            'exceptions_count' => $byStatus['moved'] + $byStatus['exception'],
        );
    }

    protected function applyCountSummary(array $details, array $summary)
    {
        foreach ($summary as $key => $value) $details[$key] = (int) $value;
        return $details;
    }

    protected function presentItem(array $row)
    {
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'audit_ticket_id' => (int) ($row['audit_ticket_id'] ?? 0),
            'registration_id' => (int) ($row['registration_id'] ?? 0),
            'asset_id' => (string) ($row['asset_id'] ?? ''),
            'asset_name' => (string) ($row['asset_name'] ?? ''),
            'asset_nature' => (string) ($row['asset_nature'] ?? 'physical'),
            'category_name' => (string) ($row['category_name'] ?? ''),
            'expected_assignee_name' => (string) ($row['expected_assignee_name'] ?? ''),
            'expected_department' => (string) ($row['expected_department'] ?? ''),
            'expected_location' => (string) ($row['expected_location'] ?? ''),
            'verification_status' => (string) ($row['verification_status'] ?? 'pending'),
            'observed_assignee' => (string) ($row['observed_assignee'] ?? ''),
            'observed_location' => (string) ($row['observed_location'] ?? ''),
            'observed_condition' => (string) ($row['observed_condition'] ?? ''),
            'remarks' => (string) ($row['remarks'] ?? ''),
            'verified_by_name' => (string) ($row['verified_by_name'] ?? ''),
            'verified_at' => (string) ($row['verified_at'] ?? ''),
        );
    }

    protected function summary($brandId)
    {
        $from = date('Y-m-d H:i:s', strtotime('-30 days'));
        $today = date('Y-m-d');
        $eventRows = $this->db->table('amserp_asset_events')
            ->select('id,event_type,status,actor_user_id,created_at')
            ->where('brand_id', (int) $brandId)
            ->where('created_at >=', $from)
            ->get()->getResultArray();
        $critical = 0;
        $todayCount = 0;
        $actors = array();
        foreach ($eventRows as $row) {
            $risk = $this->riskFor((string) ($row['event_type'] ?? ''), (string) ($row['status'] ?? ''));
            if (in_array($risk, array('high', 'critical'), true)) $critical++;
            if (substr((string) ($row['created_at'] ?? ''), 0, 10) === $today) $todayCount++;
            $actorId = (int) ($row['actor_user_id'] ?? 0);
            if ($actorId > 0) $actors[$actorId] = true;
        }
        $auditRows = $this->db->table($this->ticketTable)
            ->select('status')
            ->where('brand_id', (int) $brandId)
            ->where('ticket_type', 'audit')
            ->where('deleted', 0)
            ->get()->getResultArray();
        $open = 0;
        $completed = 0;
        foreach ($auditRows as $row) {
            if ((string) ($row['status'] ?? '') === 'completed') $completed++;
            elseif ((string) ($row['status'] ?? '') !== 'cancelled') $open++;
        }
        return array(
            'events_30_days' => count($eventRows),
            'high_risk_events' => $critical,
            'events_today' => $todayCount,
            'active_actors' => count($actors),
            'open_audits' => $open,
            'completed_audits' => $completed,
        );
    }

    protected function presentLog(array $row, $includePayload = false)
    {
        $eventType = (string) ($row['event_type'] ?? 'asset_event');
        $status = (string) ($row['status'] ?? '');
        $payload = $this->decodeDetails($row['payload_json'] ?? null);
        $source = $this->sourceFor($eventType, (string) ($row['entity_type'] ?? ''));
        $result = array(
            'id' => (int) ($row['id'] ?? 0),
            'created_at' => (string) ($row['created_at'] ?? ''),
            'event_type' => $eventType,
            'event_label' => $this->humanize($eventType),
            'source' => $source,
            'entity_type' => (string) ($row['entity_type'] ?? ''),
            'entity_id' => (int) ($row['entity_id'] ?? 0),
            'asset_id' => (string) ($row['asset_id'] ?? ''),
            'registration_id' => (int) ($row['registration_id'] ?? 0),
            'status' => $status,
            'actor_user_id' => (int) ($row['actor_user_id'] ?? 0),
            'actor_name' => (string) ($row['actor_name'] ?? 'System'),
            'risk' => $this->riskFor($eventType, $status),
            'reference' => $this->referenceFromPayload($payload, $row),
            'immutable' => true,
        );
        if ($includePayload) {
            $result['payload'] = $payload;
            $result['raw_payload'] = (string) ($row['payload_json'] ?? '');
        } else {
            $result['payload_preview'] = $this->payloadPreview($payload);
        }
        return $result;
    }

    protected function presentAudit(array $row, $includeItems = false)
    {
        $details = $this->decodeDetails($row['details_json'] ?? null);
        $expected = (int) ($details['expected_count'] ?? 0);
        $verified = (int) ($details['verified_count'] ?? 0);
        $progress = $expected > 0 ? min(100, (int) round(($verified / $expected) * 100)) : ((string) ($row['status'] ?? '') === 'completed' ? 100 : 0);
        $result = array(
            'id' => (int) ($row['id'] ?? 0),
            'ticket_no' => (string) ($row['ticket_no'] ?? ''),
            'audit_title' => (string) ($details['audit_title'] ?? $row['asset_name'] ?? 'Verification audit'),
            'audit_scope' => (string) ($details['audit_scope'] ?? 'sample'),
            'scheduled_date' => (string) ($details['scheduled_date'] ?? ''),
            'auditor_name' => (string) ($details['auditor_name'] ?? ''),
            'status' => (string) ($row['status'] ?? 'scheduled'),
            'priority' => (string) ($row['priority'] ?? 'normal'),
            'objective' => (string) ($details['objective'] ?? $row['reason'] ?? ''),
            'progress_percent' => $progress,
            'created_at' => (string) ($row['created_at'] ?? ''),
            'updated_at' => (string) ($row['updated_at'] ?? ''),
            'details' => $details,
            'is_terminal' => in_array((string) ($row['status'] ?? ''), array('completed', 'cancelled'), true),
        );
        if ($includeItems) {
            $result['items'] = $this->listItems((int) ($row['brand_id'] ?? 0), (int) ($row['id'] ?? 0));
        }
        return $result;
    }

    protected function sourceFor($eventType, $entityType)
    {
        $text = strtolower($eventType . ' ' . $entityType);
        if (preg_match('/audit/', $text)) return 'audit';
        if (preg_match('/disposal|disposed|write.?off/', $text)) return 'disposal';
        if (preg_match('/incident|damage|loss|stolen|theft/', $text)) return 'incident';
        if (preg_match('/finance|payment|receipt|refund/', $text)) return 'finance';
        if (preg_match('/repair|maintenance/', $text)) return 'maintenance';
        if (preg_match('/renewal|licen[cs]e|subscription/', $text)) return 'renewal';
        if (preg_match('/assign|transfer|return|recover/', $text)) return 'assignment';
        if (preg_match('/request|procurement|quotation|purchase/', $text)) return 'request';
        if (preg_match('/register|asset/', $text)) return 'registration';
        return $entityType !== '' ? strtolower($entityType) : 'system';
    }

    protected function riskFor($eventType, $status)
    {
        $text = strtolower($eventType . ' ' . $status);
        if (preg_match('/theft|stolen|security|critical|data.?breach|permanent.?loss/', $text)) return 'critical';
        if (preg_match('/loss|lost|disposed|write.?off|rejected|failed|overdue|finance.?rejected/', $text)) return 'high';
        if (preg_match('/damage|incident|pending|due|cancelled|repair/', $text)) return 'medium';
        return 'normal';
    }

    protected function referenceFromPayload(array $payload, array $row)
    {
        foreach (array('ticket_no', 'request_no', 'reference_no', 'finance_request_no', 'registration_no', 'audit_title') as $key) {
            if (!empty($payload[$key])) return (string) $payload[$key];
        }
        if (!empty($row['asset_id'])) return (string) $row['asset_id'];
        if (!empty($row['entity_id'])) return $this->humanize((string) ($row['entity_type'] ?? 'Record')) . ' #' . (int) $row['entity_id'];
        return 'System event';
    }

    protected function payloadPreview(array $payload)
    {
        if (!$payload) return '';
        $parts = array();
        foreach ($payload as $key => $value) {
            if (is_scalar($value) && trim((string) $value) !== '') {
                $parts[] = $this->humanize($key) . ': ' . trim((string) $value);
            }
            if (count($parts) >= 2) break;
        }
        return implode(' · ', $parts);
    }

    protected function decodeDetails($value)
    {
        if (is_array($value)) return $value;
        $decoded = json_decode((string) $value, true);
        return is_array($decoded) ? $decoded : array();
    }

    protected function timelineItem($label, array $user, $status)
    {
        return array(
            'label' => (string) $label,
            'status' => (string) $status,
            'actor_user_id' => $this->actorId($user),
            'actor_name' => $this->actorName($user),
            'at' => date('Y-m-d H:i:s'),
        );
    }

    protected function validDate($value)
    {
        $d = \DateTime::createFromFormat('Y-m-d', (string) $value);
        return $d && $d->format('Y-m-d') === (string) $value;
    }

    protected function humanize($value)
    {
        return ucwords(str_replace(array('_', '-'), ' ', trim((string) $value)));
    }
}
