<?php

namespace App\Models\AssetManagement;

/**
 * AMS-owned Asset Exit Clearance. HRMS is an optional linked integration.
 * Core flow: Admin requests submission → employee submits → Admin verifies,
 * releases all current assignments, and completes the clearance.
 */
class ExitClearanceModel extends AssetManagementBaseModel
{
    protected $table = 'amserp_ops_tickets';

    /** Exact current contracts. Fuzzy matching is isolated to legacy intake. */
    protected static $requestTypes = array(
        'asset_exit_clearance',
        'hrms_exit_clearance',
        'exit_clearance',
        'employee_offboarding_asset_clearance',
    );

    public function hrmsCapabilityForUser(array $user)
    {
        return AmsModuleCapabilities::hrmsCapability(
            (int) ($user['brand_id'] ?? 0),
            (int) ($user['branch_id'] ?? 0)
        );
    }

    /** Asset Admin may start clearance regardless of HRMS subscription state. */
    public function mayCreateLocal(array $user)
    {
        $role = strtolower(trim((string) ($user['role'] ?? '')));
        return in_array($role, array('owner', 'admin', 'manager'), true);
    }

    /** Employees never start a clearance; they only submit assets on their own case. */
    public function staffMayCreateLocal(array $user)
    {
        return false;
    }

    /** Kept for compatibility with the existing OpsTicket creation path. */
    public function assertMayCreateLocal(array $user)
    {
        if (!$this->mayCreateLocal($user)) {
            throw new \RuntimeException('Only an authorized Asset Administrator may start Asset Exit Clearance.');
        }
        return $this->hrmsCapabilityForUser($user);
    }

    public function listIncomingHrmsClearances(array $user)
    {
        (new OpsTicketModel())->ensureSchema();
        $brandId = $this->brandId($user);
        $cap = $this->hrmsCapabilityForUser($user);
        $erpRows = array();
        $syncState = !empty($cap['available']) ? 'ready' : (!empty($cap['unavailable']) ? 'not_subscribed' : 'error');
        $syncMessage = (string) ($cap['message'] ?? '');

        if (!empty($cap['available'])) {
            try {
                $erpRows = $this->fetchIncomingErpExitRequests($brandId);
            } catch (\Throwable $e) {
                $syncState = 'error';
                $syncMessage = 'HRMS Exit requests could not be loaded. Retry synchronization.';
                $this->logSyncFailure('list', 0, $brandId, $e);
            }
        }

        $tickets = $this->db->table($this->table)
            ->where('brand_id', $brandId)
            ->where('ticket_type', 'exit_clearance')
            ->where('deleted', 0)
            ->orderBy('id', 'DESC')
            ->limit(200)
            ->get()->getResultArray();

        $ops = new OpsTicketModel();
        $linked = array();
        foreach ($tickets as $row) {
            $row['details'] = $this->decode($row['details_json'] ?? null);
            $row = $ops->decorateOperationalRow($user, $row);
            if ((int) ($row['erp_request_id'] ?? 0) > 0
                || strtolower((string) ($row['source_module'] ?? '')) === 'hrms'
            ) {
                $linked[] = $row;
            }
        }

        return array(
            'hrms' => $cap,
            'sync_state' => $syncState,
            'sync_message' => $syncMessage,
            'erp_requests' => $erpRows,
            'linked_tickets' => $linked,
            'can_create_local' => $this->mayCreateLocal($user),
            'staff_may_create_local' => false,
        );
    }

    /** Idempotently ingest each HRMS request exactly once. */
    public function syncHrmsExitRequests(array $user)
    {
        (new OpsTicketModel())->ensureSchema();
        $brandId = $this->brandId($user);
        $cap = $this->hrmsCapabilityForUser($user);
        if (!empty($cap['unknown'])) {
            throw new \RuntimeException('HRMS integration status could not be verified. Retry.');
        }
        if (!empty($cap['unavailable'])) {
            return array(
                'synced' => 0,
                'linked' => 0,
                'failed' => 0,
                'hrms' => $cap,
                'message' => 'HRMS is not subscribed for this brand. Asset Exit Clearance continues directly in AMS.',
            );
        }

        $rows = $this->fetchIncomingErpExitRequests($brandId);
        $created = 0;
        $linked = 0;
        $failed = 0;
        $ops = new OpsTicketModel();

        foreach ($rows as $erp) {
            $erpId = (int) ($erp['id'] ?? 0);
            if ($erpId <= 0) {
                continue;
            }
            $existing = $this->findTicketByErpRequest($brandId, $erpId);
            if ($existing) {
                if ($this->tryLinkErpRequest($erp, $existing, $user, $this->mapTicketToErpStatus($existing))) {
                    $linked++;
                } else {
                    $failed++;
                }
                continue;
            }

            $meta = is_array($erp['meta'] ?? null) ? $erp['meta'] : array();
            $payload = is_array($erp['request_payload'] ?? null) ? $erp['request_payload'] : array();
            $employeeUserId = (int) ($erp['employee_user_id'] ?? $erp['requester_user_id'] ?? 0);
            if ($employeeUserId <= 0) {
                $employeeUserId = (int) ($meta['employee_user_id'] ?? $meta['user_id'] ?? $payload['employee_user_id'] ?? 0);
            }
            $lwd = trim((string) (
                $meta['last_working_date']
                ?? $payload['last_working_date']
                ?? $erp['needed_by_date']
                ?? $erp['required_date']
                ?? ''
            ));
            if ($employeeUserId <= 0 || $lwd === '') {
                $failed++;
                $this->logSyncFailure('invalid_contract', $erpId, $brandId, new \RuntimeException(
                    'HRMS Exit request is missing employee_user_id or last_working_date.'
                ));
                continue;
            }

            // If AMS Admin already started clearance, attach this HRMS request to
            // the same active case instead of creating a duplicate workflow.
            $local = $this->findActiveTicketByEmployee($brandId, $employeeUserId);
            if ($local) {
                $linkedErp = (int) ($local['erp_request_id'] ?? 0);
                if ($linkedErp > 0 && $linkedErp !== $erpId) {
                    $failed++;
                    $this->logSyncFailure('duplicate_contract', $erpId, $brandId, new \RuntimeException(
                        'The employee already has an active Asset Exit Clearance linked to another HRMS request.'
                    ));
                    continue;
                }
                try {
                    $local = $this->attachIncomingErpRequest($local, $erp, $lwd);
                    if ($this->tryLinkErpRequest($erp, $local, $user, $this->mapTicketToErpStatus($local))) {
                        $linked++;
                    } else {
                        $failed++;
                    }
                } catch (\Throwable $e) {
                    $failed++;
                    $this->logSyncFailure('attach', $erpId, $brandId, $e);
                }
                continue;
            }

            try {
                $ticket = $ops->createTicket($user, 'exit_clearance', array(
                    'employee_user_id' => $employeeUserId,
                    'employee_name' => (string) ($erp['requester_name'] ?? $meta['employee_name'] ?? $payload['employee_name'] ?? ''),
                    'employee_code' => (string) ($erp['employee_code'] ?? $meta['employee_code'] ?? ''),
                    'reason' => (string) ($erp['request_title'] ?? 'HRMS Exit Asset Clearance'),
                    'details' => array(
                        'last_working_date' => $lwd,
                        'hrms_source' => 1,
                        'erp_request_id' => $erpId,
                        'erp_request_no' => (string) ($erp['request_no'] ?? ''),
                        'source_module' => 'hrms',
                        'lifecycle_label' => 'Clearance Submitted by HRMS',
                    ),
                    'priority' => (string) ($erp['priority'] ?? 'normal'),
                ));
                if ($this->tryLinkErpRequest($erp, $ticket, $user, 'pending')) {
                    $created++;
                } else {
                    $failed++;
                }
            } catch (\Throwable $e) {
                // A concurrent worker may have won the unique ERP-request insert.
                $ticket = $this->findTicketByErpRequest($brandId, $erpId);
                if ($ticket && $this->tryLinkErpRequest($erp, $ticket, $user, $this->mapTicketToErpStatus($ticket))) {
                    $linked++;
                } else {
                    $failed++;
                    $this->logSyncFailure('create', $erpId, $brandId, $e);
                }
            }
        }

        return array(
            'synced' => $created,
            'linked' => $linked,
            'failed' => $failed,
            'hrms' => $cap,
            'message' => $failed > 0
                ? 'HRMS sync completed with retryable failures. Review integration status and retry.'
                : 'HRMS Exit Clearance sync complete.',
        );
    }

    /** Preserve local progress and record a retry if ERP cannot be updated. */
    public function syncTicketStatusToErp(array $user, array $ticket)
    {
        $erpId = (int) ($ticket['erp_request_id'] ?? 0);
        if ($erpId <= 0) {
            return true;
        }
        $erp = array(
            'id' => $erpId,
            'brand_id' => (int) ($ticket['brand_id'] ?? $this->brandId($user)),
        );
        return $this->tryLinkErpRequest($erp, $ticket, $user, $this->mapTicketToErpStatus($ticket));
    }

    /** Return exact current assignments for preview/verification. */
    public function employeeAssets(array $user, $employeeUserId)
    {
        (new OpsTicketModel())->ensureSchema();
        $brandId = $this->brandId($user);
        $employeeUserId = (int) $employeeUserId;
        if ($employeeUserId <= 0) {
            throw new \InvalidArgumentException('Select a valid employee.');
        }

        $actorId = $this->actorId($user);
        if (!$this->mayCreateLocal($user) && $actorId !== $employeeUserId) {
            throw new \RuntimeException('You may only view assets assigned to your own clearance.');
        }

        $assets = (new AssetRegistryModel())->listExitClearanceAssignments($brandId, $employeeUserId, 200);
        $physical = 0;
        $digital = 0;
        foreach ($assets as $asset) {
            if (strtolower((string) ($asset['asset_nature'] ?? 'physical')) === 'digital') {
                $digital++;
            } else {
                $physical++;
            }
        }
        return array(
            'employee_user_id' => $employeeUserId,
            'assets' => $assets,
            'summary' => array(
                'total' => count($assets),
                'physical' => $physical,
                'digital' => $digital,
            ),
        );
    }

    /** Employee submits one assigned asset at a time for physical/digital handover. */
    public function submitAsset(array $user, $ticketId, $assignmentId, array $data = array())
    {
        (new OpsTicketModel())->ensureSchema();
        $brandId = $this->brandId($user);
        $ticket = $this->findClearanceCase($brandId, (int) $ticketId);
        if (!$ticket) {
            throw new \RuntimeException('Asset Exit Clearance was not found.');
        }

        $employeeUserId = (int) ($ticket['employee_user_id'] ?? 0);
        if ($employeeUserId <= 0 || $this->actorId($user) !== $employeeUserId) {
            throw new \RuntimeException('Only the employee selected on this clearance may submit its assets.');
        }
        $status = strtolower((string) ($ticket['status'] ?? 'submitted'));
        if (in_array($status, array('completed', 'closed', 'cancelled', 'rejected'), true)) {
            throw new \RuntimeException('This Asset Exit Clearance is already closed.');
        }

        $assignmentId = (int) $assignmentId;
        if ($assignmentId <= 0) {
            throw new \InvalidArgumentException('A valid asset assignment is required.');
        }

        $registry = new AssetRegistryModel();
        $current = $registry->listExitClearanceAssignments($brandId, $employeeUserId, 200);
        $details = is_array($ticket['details'] ?? null) ? $ticket['details'] : array();
        $details['clearance_assets'] = $this->normalizeClearanceAssets($details, $current);
        $index = $this->findClearanceAssetIndex($details['clearance_assets'], $assignmentId);
        if ($index < 0) {
            throw new \RuntimeException('This asset is not part of the employee\'s current Exit Clearance assignments. Refresh and retry.');
        }

        $item = $details['clearance_assets'][$index];
        $itemStatus = strtolower((string) ($item['clearance_status'] ?? 'requested'));
        if ($itemStatus === 'received' || $itemStatus === 'submitted') {
            return (new OpsTicketModel())->decorateOperationalRow($user, $ticket);
        }
        if (!$this->findCurrentAssignment($current, $assignmentId)) {
            throw new \RuntimeException('This asset is no longer actively assigned to you. Refresh the clearance before submitting it.');
        }

        $now = date('Y-m-d H:i:s');
        $item['clearance_status'] = 'submitted';
        $item['submitted_at'] = $now;
        $item['submitted_by_user_id'] = $this->actorId($user);
        $item['submitted_by_name'] = $this->actorName($user);
        $item['submission_note'] = trim((string) ($data['note'] ?? ''));
        $details['clearance_assets'][$index] = $item;
        $progress = $this->clearanceProgress($details['clearance_assets']);
        $details['clearance_progress'] = $progress;
        $details['clearance_stage'] = 'handover_in_progress';
        $details['lifecycle_label'] = $progress['submitted'] > 0
            ? 'Asset Handover In Progress'
            : 'Awaiting Employee Submission';
        $details['employee_last_submitted_at'] = $now;
        $this->appendTimeline(
            $details,
            'employee_submit_asset',
            'in_progress',
            $user,
            'Employee submitted ' . ((string) ($item['asset_name'] ?? '') ?: (string) ($item['asset_id'] ?? 'asset')) . ' for Asset Admin receipt.'
        );

        $this->updateClearanceRow($brandId, (int) $ticketId, 'in_progress', $details, $user);
        $this->event($brandId, (string) ($item['asset_id'] ?? ''), 'ops_ticket', (int) $ticketId, 'ops.exit_clearance.employee_submit_asset', 'in_progress', $user, array(
            'ticket_no' => (string) ($ticket['ticket_no'] ?? ''),
            'assignment_id' => $assignmentId,
            'asset_id' => (string) ($item['asset_id'] ?? ''),
        ));

        $updated = $this->findClearanceCase($brandId, (int) $ticketId);
        $this->syncTicketStatusToErp($user, $updated);
        return (new OpsTicketModel())->decorateOperationalRow($user, $this->findClearanceCase($brandId, (int) $ticketId));
    }

    /** Admin confirms physical/digital receipt for one submitted asset and immediately releases that exact assignment. */
    public function receiveAsset(array $user, $ticketId, $assignmentId, array $data = array())
    {
        (new OpsTicketModel())->ensureSchema();
        if (!$this->mayCreateLocal($user)) {
            throw new \RuntimeException('Only an authorized Asset Administrator may receive Exit Clearance assets.');
        }

        $brandId = $this->brandId($user);
        $ticket = $this->findClearanceCase($brandId, (int) $ticketId);
        if (!$ticket) {
            throw new \RuntimeException('Asset Exit Clearance was not found.');
        }
        $status = strtolower((string) ($ticket['status'] ?? 'submitted'));
        if (in_array($status, array('completed', 'closed', 'cancelled', 'rejected'), true)) {
            throw new \RuntimeException('This Asset Exit Clearance is already closed.');
        }

        $employeeUserId = (int) ($ticket['employee_user_id'] ?? 0);
        $assignmentId = (int) $assignmentId;
        if ($employeeUserId <= 0 || $assignmentId <= 0) {
            throw new \InvalidArgumentException('A valid clearance employee and assignment are required.');
        }

        $registry = new AssetRegistryModel();
        $current = $registry->listExitClearanceAssignments($brandId, $employeeUserId, 200);
        $details = is_array($ticket['details'] ?? null) ? $ticket['details'] : array();
        $details['clearance_assets'] = $this->normalizeClearanceAssets($details, $current);
        $index = $this->findClearanceAssetIndex($details['clearance_assets'], $assignmentId);
        if ($index < 0) {
            throw new \RuntimeException('The selected assignment is not part of this Exit Clearance. Refresh and retry.');
        }

        $item = $details['clearance_assets'][$index];
        $itemStatus = strtolower((string) ($item['clearance_status'] ?? 'requested'));
        if ($itemStatus === 'received') {
            return (new OpsTicketModel())->decorateOperationalRow($user, $ticket);
        }
        if ($itemStatus !== 'submitted') {
            throw new \RuntimeException('The employee must submit this asset before Admin can mark it received.');
        }

        $currentItem = $this->findCurrentAssignment($current, $assignmentId);
        $receivedVia = 'exit_clearance';
        if ($currentItem) {
            $assetId = trim((string) ($currentItem['asset_id'] ?? $item['asset_id'] ?? ''));
            if ($assetId === '') {
                throw new \RuntimeException('The assigned asset is missing its AMS asset identity.');
            }
            $registry->returnCustody($user, $assetId, array(
                'from_assignment_id' => $assignmentId,
                'from_employee_user_id' => $employeeUserId,
                'condition' => trim((string) ($data['condition_note'] ?? $data['note'] ?? '')) ?: 'Received during Asset Exit Clearance.',
                'ops_ticket_id' => (int) $ticketId,
            ));
            $item = array_merge($item, $currentItem);
        } else {
            // Retry-safe path: if custody was already released before the ticket write
            // completed (or by another valid return flow), allow Admin to record receipt.
            $assignmentStatus = $this->assignmentStatus($brandId, $employeeUserId, $assignmentId);
            if (!in_array($assignmentStatus, array('returned', 'ended', 'completed', 'inactive'), true)) {
                throw new \RuntimeException('This assignment is not active and could not be verified as returned. Refresh Asset Tracking before continuing.');
            }
            $receivedVia = 'already_released';
        }

        $now = date('Y-m-d H:i:s');
        $item['clearance_status'] = 'received';
        $item['received_at'] = $now;
        $item['received_by_user_id'] = $this->actorId($user);
        $item['received_by_name'] = $this->actorName($user);
        $item['received_note'] = trim((string) ($data['condition_note'] ?? $data['note'] ?? ''));
        $item['received_via'] = $receivedVia;
        $details['clearance_assets'][$index] = $item;

        // Re-query after release so any assignment created during the clearance is
        // merged into the same request instead of being missed at close time.
        $remaining = $registry->listExitClearanceAssignments($brandId, $employeeUserId, 200);
        $details['clearance_assets'] = $this->normalizeClearanceAssets($details, $remaining);
        $progress = $this->clearanceProgress($details['clearance_assets']);
        $details['clearance_progress'] = $progress;
        $ready = !$remaining && $progress['pending'] === 0 && $progress['submitted'] === 0;
        $details['clearance_stage'] = $ready ? 'ready_to_close' : 'handover_in_progress';
        $details['lifecycle_label'] = $ready ? 'All Assets Received — Ready to Close' : 'Asset Handover In Progress';
        $details['admin_last_received_at'] = $now;
        $this->appendTimeline(
            $details,
            'admin_receive_asset',
            'in_progress',
            $user,
            'Asset Admin received and unassigned ' . ((string) ($item['asset_name'] ?? '') ?: (string) ($item['asset_id'] ?? 'asset')) . '.'
        );

        $this->updateClearanceRow($brandId, (int) $ticketId, 'in_progress', $details, $user);
        $this->event($brandId, (string) ($item['asset_id'] ?? ''), 'ops_ticket', (int) $ticketId, 'ops.exit_clearance.admin_receive_asset', 'in_progress', $user, array(
            'ticket_no' => (string) ($ticket['ticket_no'] ?? ''),
            'assignment_id' => $assignmentId,
            'asset_id' => (string) ($item['asset_id'] ?? ''),
            'received_via' => $receivedVia,
        ));

        $updated = $this->findClearanceCase($brandId, (int) $ticketId);
        $this->syncTicketStatusToErp($user, $updated);
        return (new OpsTicketModel())->decorateOperationalRow($user, $this->findClearanceCase($brandId, (int) $ticketId));
    }

    /** Close only after every asset has been received/unassigned; closing never performs bulk unassignment. */
    public function closeClearance(array $user, $ticketId, array $data = array())
    {
        (new OpsTicketModel())->ensureSchema();
        if (!$this->mayCreateLocal($user)) {
            throw new \RuntimeException('Only an authorized Asset Administrator may close Asset Exit Clearance.');
        }

        $brandId = $this->brandId($user);
        $ticket = $this->findClearanceCase($brandId, (int) $ticketId);
        if (!$ticket) {
            throw new \RuntimeException('Asset Exit Clearance was not found.');
        }
        $status = strtolower((string) ($ticket['status'] ?? 'submitted'));
        if (in_array($status, array('completed', 'closed'), true)) {
            return (new OpsTicketModel())->decorateOperationalRow($user, $ticket);
        }
        if (in_array($status, array('cancelled', 'rejected'), true)) {
            throw new \RuntimeException('A cancelled Asset Exit Clearance cannot be closed as completed.');
        }

        $employeeUserId = (int) ($ticket['employee_user_id'] ?? 0);
        if ($employeeUserId <= 0) {
            throw new \RuntimeException('The clearance is missing a valid employee.');
        }

        $registry = new AssetRegistryModel();
        $current = $registry->listExitClearanceAssignments($brandId, $employeeUserId, 200);
        $details = is_array($ticket['details'] ?? null) ? $ticket['details'] : array();
        $details['clearance_assets'] = $this->normalizeClearanceAssets($details, $current);
        $progress = $this->clearanceProgress($details['clearance_assets']);
        if ($current) {
            throw new \RuntimeException('Exit Clearance cannot close while assets are still assigned. The employee must submit each remaining asset and Admin must mark each one Received.');
        }
        if ($progress['pending'] > 0 || $progress['submitted'] > 0) {
            throw new \RuntimeException('Exit Clearance cannot close until every requested asset is marked Received by Asset Admin.');
        }

        $now = date('Y-m-d H:i:s');
        $details['clearance_progress'] = $progress;
        $details['completed_assets'] = $details['clearance_assets'];
        $details['closed_at'] = $now;
        $details['closed_by_user_id'] = $this->actorId($user);
        $details['closed_by_name'] = $this->actorName($user);
        $details['closure_note'] = trim((string) ($data['note'] ?? ''));
        $details['clearance_stage'] = 'completed';
        $details['lifecycle_label'] = 'Asset Clearance Completed';
        $details['remaining_assignment_count'] = 0;
        $this->appendTimeline($details, 'close_clearance', 'completed', $user, 'Asset Admin closed Asset Exit Clearance after all assets were received and unassigned.');

        $this->db->table($this->table)
            ->where('id', (int) $ticketId)
            ->where('brand_id', $brandId)
            ->where('ticket_type', 'exit_clearance')
            ->update(array(
                'status' => 'completed',
                'resolution' => 'All requested assets were received, unassigned, and Asset Exit Clearance was closed.',
                'details_json' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'updated_by_user_id' => $this->actorId($user),
                'updated_at' => $now,
            ));

        $this->event($brandId, '', 'ops_ticket', (int) $ticketId, 'ops.exit_clearance.closed', 'completed', $user, array(
            'ticket_no' => (string) ($ticket['ticket_no'] ?? ''),
            'employee_user_id' => $employeeUserId,
            'received_asset_count' => (int) $progress['received'],
        ));

        $updated = $this->findClearanceCase($brandId, (int) $ticketId);
        $this->syncTicketStatusToErp($user, $updated);
        return (new OpsTicketModel())->decorateOperationalRow($user, $this->findClearanceCase($brandId, (int) $ticketId));
    }

    /** Legacy bulk submission is intentionally disabled so cached UI cannot skip per-asset handover. */
    public function submitAssets(array $user, $ticketId, array $data = array())
    {
        throw new \RuntimeException('Exit Clearance now requires each asset to be submitted individually. Refresh the page and use Submit Asset on each item.');
    }

    /** Legacy bulk completion is intentionally disabled so Admin cannot release assets that were not individually received. */
    public function completeClearance(array $user, $ticketId, array $data = array())
    {
        throw new \RuntimeException('Exit Clearance now requires Admin to mark each submitted asset Received before closing the request. Refresh the page.');
    }

    protected function updateClearanceRow($brandId, $ticketId, $status, array $details, array $user)
    {
        $this->db->table($this->table)
            ->where('id', (int) $ticketId)
            ->where('brand_id', (int) $brandId)
            ->where('ticket_type', 'exit_clearance')
            ->where('deleted', 0)
            ->update(array(
                'status' => (string) $status,
                'details_json' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'updated_by_user_id' => $this->actorId($user),
                'updated_at' => date('Y-m-d H:i:s'),
            ));
    }

    protected function normalizeClearanceAssets(array $details, array $currentAssets = array())
    {
        $source = is_array($details['clearance_assets'] ?? null)
            ? $details['clearance_assets']
            : (is_array($details['asset_snapshot'] ?? null) ? $details['asset_snapshot'] : array());
        $completed = is_array($details['completed_assets'] ?? null) ? $details['completed_assets'] : array();
        $completedIds = array();
        foreach ($completed as $done) {
            $doneId = (int) ($done['assignment_id'] ?? 0);
            if ($doneId > 0) {
                $completedIds[$doneId] = true;
            }
        }

        $byId = array();
        foreach ($source as $asset) {
            if (!is_array($asset)) {
                continue;
            }
            $assignmentId = (int) ($asset['assignment_id'] ?? 0);
            if ($assignmentId <= 0) {
                continue;
            }
            $state = strtolower((string) ($asset['clearance_status'] ?? ''));
            if (!in_array($state, array('requested', 'submitted', 'received'), true)) {
                if (!empty($asset['received_at']) || isset($completedIds[$assignmentId])) {
                    $state = 'received';
                } elseif (!empty($asset['submitted_at']) || !empty($details['employee_submitted_at'])) {
                    $state = 'submitted';
                } else {
                    $state = 'requested';
                }
            }
            $asset['assignment_id'] = $assignmentId;
            $asset['clearance_status'] = $state;
            $asset['requested_at'] = (string) ($asset['requested_at'] ?? $details['submission_requested_at'] ?? '');
            $byId[$assignmentId] = $asset;
        }

        foreach ($currentAssets as $asset) {
            if (!is_array($asset)) {
                continue;
            }
            $assignmentId = (int) ($asset['assignment_id'] ?? 0);
            if ($assignmentId <= 0) {
                continue;
            }
            if (!isset($byId[$assignmentId])) {
                $asset['clearance_status'] = 'requested';
                $asset['requested_at'] = date('Y-m-d H:i:s');
                $byId[$assignmentId] = $asset;
            } else {
                $stateFields = $byId[$assignmentId];
                $byId[$assignmentId] = array_merge($asset, $stateFields);
            }
        }

        ksort($byId, SORT_NUMERIC);
        return array_values($byId);
    }

    protected function findClearanceAssetIndex(array $assets, $assignmentId)
    {
        $assignmentId = (int) $assignmentId;
        foreach ($assets as $index => $asset) {
            if ((int) ($asset['assignment_id'] ?? 0) === $assignmentId) {
                return (int) $index;
            }
        }
        return -1;
    }

    protected function findCurrentAssignment(array $assets, $assignmentId)
    {
        $assignmentId = (int) $assignmentId;
        foreach ($assets as $asset) {
            if ((int) ($asset['assignment_id'] ?? 0) === $assignmentId) {
                return $asset;
            }
        }
        return null;
    }

    protected function assignmentStatus($brandId, $employeeUserId, $assignmentId)
    {
        try {
            $row = $this->db->table('amserp_asset_assignments')
                ->select('assignment_status')
                ->where('brand_id', (int) $brandId)
                ->where('employee_user_id', (int) $employeeUserId)
                ->where('id', (int) $assignmentId)
                ->where('deleted', 0)
                ->get(1)->getRowArray();
            return strtolower((string) ($row['assignment_status'] ?? ''));
        } catch (\Throwable $e) {
            return '';
        }
    }

    protected function clearanceProgress(array $assets)
    {
        $out = array('total' => 0, 'pending' => 0, 'submitted' => 0, 'received' => 0);
        foreach ($assets as $asset) {
            $out['total']++;
            $state = strtolower((string) ($asset['clearance_status'] ?? 'requested'));
            if ($state === 'received') {
                $out['received']++;
            } elseif ($state === 'submitted') {
                $out['submitted']++;
            } else {
                $out['pending']++;
            }
        }
        return $out;
    }

    /** Admin can cancel only before the employee has submitted assets. */
    public function cancelClearance(array $user, $ticketId, array $data = array())
    {
        (new OpsTicketModel())->ensureSchema();
        if (!$this->mayCreateLocal($user)) {
            throw new \RuntimeException('Only an authorized Asset Administrator may cancel Asset Exit Clearance.');
        }
        $brandId = $this->brandId($user);
        $ticket = $this->findClearanceCase($brandId, (int) $ticketId);
        if (!$ticket) {
            throw new \RuntimeException('Asset Exit Clearance was not found.');
        }
        if (strtolower((string) ($ticket['status'] ?? '')) !== 'submitted') {
            throw new \RuntimeException('Only a clearance awaiting employee submission can be cancelled.');
        }
        $reason = trim((string) ($data['reason'] ?? ''));
        if ($reason === '') {
            throw new \InvalidArgumentException('Cancellation reason is required.');
        }

        $now = date('Y-m-d H:i:s');
        $details = is_array($ticket['details'] ?? null) ? $ticket['details'] : array();
        $details['clearance_stage'] = 'cancelled';
        $details['lifecycle_label'] = 'Clearance Cancelled';
        $details['cancellation_reason'] = $reason;
        $this->appendTimeline($details, 'cancel_clearance', 'cancelled', $user, $reason);
        $this->db->table($this->table)
            ->where('id', (int) $ticketId)
            ->where('brand_id', $brandId)
            ->where('ticket_type', 'exit_clearance')
            ->update(array(
                'status' => 'cancelled',
                'resolution' => $reason,
                'details_json' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'updated_by_user_id' => $this->actorId($user),
                'updated_at' => $now,
            ));
        $this->event($brandId, '', 'ops_ticket', (int) $ticketId, 'ops.exit_clearance.cancelled', 'cancelled', $user, array(
            'ticket_no' => (string) ($ticket['ticket_no'] ?? ''),
            'reason' => $reason,
        ));
        $updated = $this->findClearanceCase($brandId, (int) $ticketId);
        $this->syncTicketStatusToErp($user, $updated);
        return (new OpsTicketModel())->decorateOperationalRow($user, $this->findClearanceCase($brandId, (int) $ticketId));
    }

    protected function findClearanceCase($brandId, $ticketId)
    {
        $row = $this->db->table($this->table)
            ->where('id', (int) $ticketId)
            ->where('brand_id', (int) $brandId)
            ->where('ticket_type', 'exit_clearance')
            ->where('deleted', 0)
            ->get(1)->getRowArray();
        if (!$row) {
            return null;
        }
        $row['details'] = $this->decode($row['details_json'] ?? null);
        return $row;
    }

    protected function findActiveTicketByEmployee($brandId, $employeeUserId)
    {
        $row = $this->db->table($this->table)
            ->where('brand_id', (int) $brandId)
            ->where('ticket_type', 'exit_clearance')
            ->where('employee_user_id', (int) $employeeUserId)
            ->where('deleted', 0)
            ->whereNotIn('status', array('completed', 'closed', 'rejected', 'cancelled'))
            ->orderBy('id', 'DESC')
            ->get(1)->getRowArray();
        if (!$row) {
            return null;
        }
        $row['details'] = $this->decode($row['details_json'] ?? null);
        return $row;
    }

    protected function attachIncomingErpRequest(array $ticket, array $erp, $lastWorkingDate)
    {
        $erpId = (int) ($erp['id'] ?? 0);
        if ($erpId <= 0) {
            throw new \RuntimeException('HRMS request id is required.');
        }
        $details = is_array($ticket['details'] ?? null) ? $ticket['details'] : array();
        $details['hrms_source'] = 1;
        $details['erp_request_id'] = $erpId;
        $details['erp_request_no'] = (string) ($erp['request_no'] ?? '');
        $details['source_module'] = 'hrms';
        if (trim((string) ($details['last_working_date'] ?? '')) === '') {
            $details['last_working_date'] = trim((string) $lastWorkingDate);
        }
        $this->db->table($this->table)
            ->where('id', (int) ($ticket['id'] ?? 0))
            ->where('brand_id', (int) ($ticket['brand_id'] ?? 0))
            ->update(array(
                'erp_request_id' => $erpId,
                'source_module' => 'hrms',
                'source_reference' => (string) ($erp['request_no'] ?? ''),
                'integration_sync_status' => 'pending',
                'integration_last_error' => null,
                'details_json' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'updated_at' => date('Y-m-d H:i:s'),
            ));
        return $this->findClearanceCase((int) ($ticket['brand_id'] ?? 0), (int) ($ticket['id'] ?? 0));
    }

    protected function appendTimeline(array &$details, $event, $status, array $user, $note = '')
    {
        $details['timeline'] = is_array($details['timeline'] ?? null) ? $details['timeline'] : array();
        $details['timeline'][] = array(
            'at' => date('Y-m-d H:i:s'),
            'event' => (string) $event,
            'status' => (string) $status,
            'by' => $this->actorName($user),
            'by_user_id' => $this->actorId($user),
            'note' => trim((string) $note),
        );
        $details['last_action'] = (string) $event;
        $details['last_action_at'] = date('Y-m-d H:i:s');
    }

    protected function fetchIncomingErpExitRequests($brandId)
    {
        $erp = $this->erpDb();
        if (!$erp->tableExists('erp_requests')) {
            throw new \RuntimeException('ERP common request table is unavailable.');
        }
        $fields = $erp->getFieldNames('erp_requests');
        if (!in_array('source_module', $fields, true)
            || !in_array('target_module', $fields, true)
            || !in_array('request_type', $fields, true)
        ) {
            throw new \RuntimeException('ERP common request contract columns are unavailable.');
        }

        $builder = $erp->table('erp_requests')
            ->where('brand_id', (int) $brandId)
            ->where('source_module', 'hrms')
            ->whereIn('target_module', array('asset_management', 'AMS', 'ams'))
            ->whereIn('request_type', self::$requestTypes);
        if (in_array('status', $fields, true)) {
            $builder->where('status', 'active');
        }
        $rows = $builder->orderBy('id', 'DESC')->limit(100)->get()->getResultArray();

        // Backwards compatibility only: still require an exact HRMS source and AMS target.
        if (!$rows) {
            $legacy = $erp->table('erp_requests')
                ->where('brand_id', (int) $brandId)
                ->where('source_module', 'hrms')
                ->whereIn('target_module', array('asset_management', 'AMS', 'ams'));
            if (in_array('status', $fields, true)) {
                $legacy->where('status', 'active');
            }
            $legacy->groupStart()
                ->like('request_type', 'exit')
                ->orLike('request_type', 'offboard')
                ->orLike('request_type', 'clearance')
                ->groupEnd();
            $rows = $legacy->orderBy('id', 'DESC')->limit(100)->get()->getResultArray();
        }

        foreach ($rows as &$row) {
            $row['meta'] = $this->decode($row['meta_json'] ?? null);
            $row['request_payload'] = $this->decode($row['request_payload_json'] ?? null);
        }
        unset($row);
        return $rows;
    }

    protected function findTicketByErpRequest($brandId, $erpRequestId)
    {
        $row = $this->db->table($this->table)
            ->where('brand_id', (int) $brandId)
            ->where('ticket_type', 'exit_clearance')
            ->where('erp_request_id', (int) $erpRequestId)
            ->where('deleted', 0)
            ->get(1)->getRowArray();
        if (!$row) {
            return null;
        }
        $row['details'] = $this->decode($row['details_json'] ?? null);
        return $row;
    }

    protected function mapTicketToErpStatus(array $ticket)
    {
        $status = strtolower((string) ($ticket['status'] ?? ''));
        if (in_array($status, array('completed', 'closed'), true)) {
            return 'cleared';
        }
        if (in_array($status, array('on_hold', 'rejected', 'cancelled'), true)) {
            return 'blocked';
        }
        if (in_array($status, array('in_progress', 'under_review'), true)) {
            return 'outstanding';
        }
        return 'pending';
    }

    protected function tryLinkErpRequest(array $erp, array $ticket, array $user, $clearanceState)
    {
        try {
            $this->linkErpRequestToTicket($erp, $ticket, $user, $clearanceState);
            $this->markLocalSync((int) ($ticket['id'] ?? 0), 'synced', null);
            return true;
        } catch (\Throwable $e) {
            $this->markLocalSync((int) ($ticket['id'] ?? 0), 'retry_pending', $e->getMessage());
            $this->logSyncFailure('update', (int) ($erp['id'] ?? 0), (int) ($ticket['brand_id'] ?? 0), $e);
            return false;
        }
    }

    protected function linkErpRequestToTicket(array $erp, array $ticket, array $user, $clearanceState)
    {
        $erpId = (int) ($erp['id'] ?? 0);
        $brandId = (int) ($ticket['brand_id'] ?? $this->brandId($user));
        if ($erpId <= 0 || $brandId <= 0) {
            throw new \RuntimeException('ERP request and brand context are required.');
        }
        $db = $this->erpDb();
        $row = $db->table('erp_requests')
            ->where('id', $erpId)
            ->where('brand_id', $brandId)
            ->where('source_module', 'hrms')
            ->get(1)->getRowArray();
        if (!$row) {
            throw new \RuntimeException('The linked HRMS request was not found in the authorized brand.');
        }

        $meta = $this->decode($row['meta_json'] ?? null);
        $meta['ams_asset_clearance'] = array(
            'ticket_id' => (int) ($ticket['id'] ?? 0),
            'ticket_no' => (string) ($ticket['ticket_no'] ?? ''),
            'clearance_state' => (string) $clearanceState,
            'ticket_status' => (string) ($ticket['status'] ?? ''),
            'updated_at' => date('Y-m-d H:i:s'),
            'updated_by_user_id' => $this->actorId($user),
        );
        $requestStatus = $clearanceState === 'cleared' ? 'completed'
            : ($clearanceState === 'blocked' ? 'on_hold'
                : ($clearanceState === 'pending' ? 'submitted' : 'in_progress'));
        $fulfillment = $clearanceState === 'cleared' ? 'completed'
            : ($clearanceState === 'blocked' ? 'on_hold'
                : ($clearanceState === 'pending' ? 'pending' : 'outstanding'));

        $update = array(
            'meta_json' => json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'fulfillment_status' => $fulfillment,
            'request_status' => $requestStatus,
            'updated_at' => date('Y-m-d H:i:s'),
            'target_reference_type' => 'ams_exit_clearance',
            'target_reference_id' => (int) ($ticket['id'] ?? 0),
            'target_reference_no' => (string) ($ticket['ticket_no'] ?? ''),
        );
        $fields = $db->getFieldNames('erp_requests');
        $update = array_intersect_key($update, array_flip($fields));
        if (!$update || !$db->table('erp_requests')->where('id', $erpId)->where('brand_id', $brandId)->update($update)) {
            throw new \RuntimeException('The HRMS common request could not be updated.');
        }

        if ($db->tableExists('erp_request_events')) {
            $event = array(
                'brand_id' => $brandId,
                'erp_request_id' => $erpId,
                'request_id' => $erpId,
                'event_type' => 'asset_clearance.' . $clearanceState,
                'source_module' => 'asset_management',
                'target_module' => 'hrms',
                'actor_user_id' => $this->actorId($user),
                'actor_name' => $this->actorName($user),
                'payload_json' => json_encode($meta['ams_asset_clearance'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'created_at' => date('Y-m-d H:i:s'),
            );
            $eventFields = $db->getFieldNames('erp_request_events');
            $event = array_intersect_key($event, array_flip($eventFields));
            if ($event) {
                $db->table('erp_request_events')->insert($event);
            }
        }
    }

    protected function markLocalSync($ticketId, $status, $error)
    {
        if ((int) $ticketId <= 0) {
            return;
        }
        $this->db->table($this->table)->where('id', (int) $ticketId)->update(array(
            'integration_sync_status' => (string) $status,
            'integration_last_error' => $error === null ? null : substr((string) $error, 0, 1000),
            'integration_last_attempt_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ));
    }

    protected function logSyncFailure($operation, $erpId, $brandId, \Throwable $e)
    {
        try {
            log_message('error', 'AMS HRMS clearance sync failed ({operation}) for brand {brand}, request {request}: {message}', array(
                'operation' => (string) $operation,
                'brand' => (int) $brandId,
                'request' => (int) $erpId,
                'message' => $e->getMessage(),
            ));
        } catch (\Throwable $ignored) {
        }
    }

    protected function decode($json)
    {
        if (is_array($json)) {
            return $json;
        }
        if (!is_string($json) || trim($json) === '') {
            return array();
        }
        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : array();
    }
}
