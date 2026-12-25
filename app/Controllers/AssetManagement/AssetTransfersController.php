<?php

namespace App\Controllers\AssetManagement;

use App\Models\AssetManagement\AssetManagementUserModel;
use App\Models\AssetManagement\AssetRegistryModel;
use App\Models\AssetManagement\AssetRequestModel;
use App\Models\AssetManagement\OpsTicketModel;

/**
 * Asset custody transfer workflow.
 *
 * Modes:
 * - against_request: move custody to fulfill an open asset request (closes the request)
 * - direct: Admin moves custody with justification (no asset request)
 * - for_transfer_request: Admin executes a staff→lead transfer ticket (review queue)
 */
class AssetTransfersController extends AssetManagementBaseController
{
    /** Admin review queue and completed/rejected history. */
    public function index()
    {
        if (!$this->requireRoles(array('owner', 'admin'))) {
            return $this->deniedJson();
        }

        return $this->safe(function () {
            $result = (new OpsTicketModel())->listTickets(
                (int) $this->moduleUser['brand_id'],
                'transfer',
                array('search' => $this->request->getGet('search')),
                $this->moduleUser
            );

            $review = array();
            $history = array();
            foreach ($result['rows'] as $row) {
                $status = strtolower((string) ($row['status'] ?? ''));
                if ($status === 'pending_lead') {
                    continue;
                }
                if (in_array($status, array('submitted', 'approved', 'acknowledged', 'in_progress', 'pending'), true)) {
                    $review[] = $row;
                } else {
                    $history[] = $row;
                }
            }

            return $this->ok(array(
                'review_queue' => $review,
                'history' => array_slice($history, 0, 100),
                'summary' => $this->transferSummary(array_merge($review, $history)),
            ));
        });
    }

    /** Staff workspace: own requests plus the departmental Team Lead queue. */
    public function selfService()
    {
        if (!$this->requireAccess() || !$this->isStaff()) {
            return $this->deniedJson();
        }

        return $this->safe(function () {
            $model = new OpsTicketModel();
            $rows = $model->listTickets(
                (int) $this->moduleUser['brand_id'],
                'transfer',
                array('search' => $this->request->getGet('search')),
                $this->moduleUser
            );
            $actorId = (int) ($this->moduleUser['id'] ?? 0);
            $isLead = strtolower((string) ($this->moduleUser['role'] ?? '')) === 'operator';
            $mine = array();
            $leadQueue = array();

            foreach ($rows['rows'] as $row) {
                $requestedBy = (int) ($row['employee_user_id'] ?? 0);
                $status = strtolower((string) ($row['status'] ?? ''));
                // Legacy pending_lead queue (members no longer create requests).
                if ($isLead && $status === 'pending_lead' && $requestedBy !== $actorId) {
                    $leadQueue[] = $row;
                    continue;
                }
                if ($model->transferTicketInvolvesUser($row, $actorId)) {
                    $row['involvement'] = $model->transferInvolvement($row, $actorId);
                    $row['can_cancel'] = $requestedBy === $actorId
                        && in_array($status, array('pending_lead', 'submitted'), true);
                    $mine[] = $row;
                }
            }

            return $this->ok(array(
                'my_requests' => $mine,
                'lead_queue' => $leadQueue,
                'is_team_lead' => $isLead,
                'summary' => $this->transferSummary($mine),
            ));
        });
    }

    /** Team Lead creates a transfer request for own or team-member assets (goes to Admin). */
    public function requestTransfer()
    {
        if (!$this->requireAccess()
            || strtolower((string) ($this->moduleUser['role'] ?? '')) !== 'operator'
        ) {
            return $this->fail('Only a Team Lead can request asset transfers.', 403);
        }

        return $this->safe(function () {
            if ((int) ($this->moduleUser['department_id'] ?? 0) <= 0) {
                throw new \RuntimeException('Your department is not configured. Ask HR/Admin to update your employee profile before requesting a transfer.');
            }
            $payload = $this->payload();
            $payload['type'] = 'transfer';
            $payload['details'] = isset($payload['details']) && is_array($payload['details'])
                ? $payload['details']
                : array();
            $payload['details']['request_origin'] = 'team_lead_request';
            $payload['details']['lead_initiated'] = true;
            $payload['details']['lead_requested_by_user_id'] = (int) ($this->moduleUser['id'] ?? 0);
            $payload['details']['lead_requested_by_name'] = (string) ($this->moduleUser['name'] ?? '');
            $ticket = (new OpsTicketModel())->createTicket($this->moduleUser, 'transfer', $payload);
            return $this->ok($ticket, 'Transfer request sent to Admin.', 201);
        });
    }

    /** Team Lead approves/forwards or rejects a staff request. */
    public function leadDecision($id = '')
    {
        if (!$this->requireAccess()
            || strtolower((string) ($this->moduleUser['role'] ?? '')) !== 'operator'
        ) {
            return $this->deniedJson();
        }

        return $this->safe(function () use ($id) {
            $payload = $this->payload();
            $decision = strtolower(trim((string) ($payload['decision'] ?? '')));
            if (!in_array($decision, array('approve', 'reject'), true)) {
                throw new \InvalidArgumentException('Choose Approve or Reject.');
            }
            $notes = trim((string) ($payload['notes'] ?? $payload['resolution'] ?? ''));
            if ($decision === 'reject' && $notes === '') {
                throw new \InvalidArgumentException('A rejection reason is required.');
            }
            $status = $decision === 'approve' ? 'submitted' : 'rejected';
            $row = (new OpsTicketModel())->updateStatus($this->moduleUser, (int) $id, $status, array(
                'resolution' => $notes,
            ));
            return $this->ok(
                $row,
                $decision === 'approve'
                    ? 'Request approved and forwarded to Admin.'
                    : 'Transfer request rejected.'
            );
        });
    }

    /** Admin performs the final decision; approval executes custody immediately. */
    public function adminDecision($id = '')
    {
        if (!$this->requireRoles(array('owner', 'admin'))) {
            return $this->deniedJson();
        }

        return $this->safe(function () use ($id) {
            $payload = $this->payload();
            $decision = strtolower(trim((string) ($payload['decision'] ?? '')));
            if (!in_array($decision, array('transfer', 'reject'), true)) {
                throw new \InvalidArgumentException('Choose Approve & transfer or Reject.');
            }
            $notes = trim((string) ($payload['notes'] ?? $payload['resolution'] ?? ''));
            if ($decision === 'reject' && $notes === '') {
                throw new \InvalidArgumentException('A rejection reason is required.');
            }
            $status = $decision === 'transfer' ? 'completed' : 'rejected';
            $row = (new OpsTicketModel())->updateStatus($this->moduleUser, (int) $id, $status, array(
                'resolution' => $notes,
            ));
            return $this->ok(
                $row,
                $decision === 'transfer'
                    ? 'Transfer approved and custody updated.'
                    : 'Transfer request rejected.'
            );
        });
    }

    /**
     * Admin transfer form context.
     * With no asset_id it returns all actively assigned AMS assets.
     * With asset_id it also returns the active assignment(s).
     */
    public function context()
    {
        if (!$this->requireRoles(array('owner', 'admin'))) {
            return $this->deniedJson();
        }

        return $this->safe(function () {
            $assetId = trim((string) ($this->request->getGet('asset_id') ?? ''));
            $search = trim((string) ($this->request->getGet('search') ?? ''));
            $nature = strtolower(trim((string) ($this->request->getGet('nature') ?? '')));
            $registry = new AssetRegistryModel();
            $brandId = (int) $this->moduleUser['brand_id'];

            $listFilters = array(
                'assignment_status' => 'assigned',
                'search' => $search,
                'limit' => 250,
            );
            if (in_array($nature, array('physical', 'digital'), true)) {
                $listFilters['nature'] = $nature;
            }
            $registered = $registry->listRegistered($brandId, $listFilters);
            $assets = array_values(array_filter($registered['rows'] ?? array(), static function ($row) {
                return !empty($row['can_transfer']);
            }));

            $asset = null;
            $assignments = array();
            if ($assetId !== '') {
                $reg = $registry->findRegistration($brandId, $assetId);
                if ($reg) {
                    $assignments = $registry->listActiveAssignments($brandId, $assetId);
                    $source = strtolower((string) ($reg['source_module'] ?? 'manual'));
                    $hasExternalTag = trim((string) ($reg['external_tag_id'] ?? '')) !== ''
                        && strpos(strtoupper((string) $reg['external_tag_id']), 'AST-') !== 0;
                    $asset = array(
                        'asset_id' => (string) ($reg['display_asset_id'] ?? ''),
                        'asset_name' => (string) ($reg['asset_name'] ?? ''),
                        'asset_nature' => (string) ($reg['asset_nature'] ?? 'physical'),
                        'category_name' => (string) ($reg['category'] ?? ''),
                        'registration_id' => (int) ($reg['id'] ?? 0),
                        'registration_no' => (string) ($reg['registration_no'] ?? ''),
                        'lifecycle_status' => (string) ($reg['lifecycle_status'] ?? ''),
                        'source' => $source,
                        'identity_type' => (string) ($reg['asset_nature'] ?? '') === 'digital'
                            ? 'Digital registration'
                            : ($hasExternalTag ? 'API / tagged asset' : 'Manual AMS registration'),
                    );
                }
            }

            return $this->ok(array(
                'assets' => $assets,
                'asset' => $asset,
                'assignments' => $assignments,
            ));
        });
    }

    /** Open approved asset requests that can be fulfilled by transferring custody. */
    public function openRequests()
    {
        if (!$this->requireRoles(array('owner', 'admin'))) {
            return $this->deniedJson();
        }

        return $this->safe(function () {
            $filters = array(
                'search' => $this->request->getGet('search'),
                'nature' => $this->request->getGet('nature'),
                'limit' => 150,
            );
            $data = (new AssetRequestModel())->listAssignableRequests($this->moduleUser, $filters);
            $rows = array();
            foreach ($data['rows'] as $row) {
                $intended = is_array($row['intended_assignee'] ?? null) ? $row['intended_assignee'] : array();
                $rows[] = array(
                    'id' => (int) ($row['id'] ?? 0),
                    'request_no' => (string) ($row['request_no'] ?? ''),
                    'asset_type' => (string) ($row['asset_type'] ?? 'physical'),
                    'asset_name' => (string) ($row['asset_name'] ?? ''),
                    'asset_category' => (string) ($row['asset_category'] ?? ''),
                    'fulfillment_status' => (string) ($row['fulfillment_status'] ?? ''),
                    'requester_name' => (string) ($row['requester_name'] ?? ''),
                    'department_name' => (string) ($row['department_name'] ?? ''),
                    'intended_assignee' => array(
                        'user_id' => (int) ($intended['user_id'] ?? 0),
                        'name' => (string) ($intended['name'] ?? ''),
                        'email' => (string) ($intended['email'] ?? ''),
                        'grid_id' => (string) ($intended['grid_id'] ?? $intended['employee_code'] ?? ''),
                    ),
                );
            }
            return $this->ok(array('rows' => $rows, 'summary' => $data['summary'] ?? array()));
        });
    }

    /** Admin transfer — against asset request, direct, or for an existing transfer ticket. */
    public function create()
    {
        if (!$this->requireRoles(array('owner', 'admin'))) {
            return $this->deniedJson();
        }

        return $this->safe(function () {
            $payload = $this->payload();
            $mode = strtolower(trim((string) ($payload['transfer_mode'] ?? 'direct')));
            if (!in_array($mode, array('against_request', 'direct', 'for_transfer_request'), true)) {
                $mode = 'direct';
            }

            // Mode: execute an existing staff transfer request ticket.
            if ($mode === 'for_transfer_request') {
                $ticketId = (int) ($payload['transfer_ticket_id'] ?? $payload['ticket_id'] ?? 0);
                if ($ticketId <= 0) {
                    throw new \InvalidArgumentException('Select a pending transfer request to execute.');
                }
                $notes = trim((string) ($payload['reason'] ?? $payload['notes'] ?? ''));
                $assetRequestId = (int) ($payload['asset_request_id'] ?? 0);
                $row = (new OpsTicketModel())->updateStatus($this->moduleUser, $ticketId, 'completed', array(
                    'resolution' => $notes !== '' ? $notes : 'Admin approved transfer request.',
                    'asset_request_id' => $assetRequestId,
                    'details' => $assetRequestId > 0 ? array('asset_request_id' => $assetRequestId) : array(),
                ));
                $msg = 'Transfer request executed and custody updated.';
                if (!empty($row['details']['executed_transfer']['asset_request_fulfilled'])) {
                    $msg .= ' Linked asset request was closed.';
                }
                return $this->ok(array('ticket' => $row, 'transfer_mode' => $mode), $msg);
            }

            $assetId = trim((string) ($payload['asset_id'] ?? ''));
            $fromAssignmentId = (int) ($payload['from_assignment_id'] ?? 0);
            if ($assetId === '' || $fromAssignmentId <= 0) {
                throw new \InvalidArgumentException('Select an assigned asset and its current holder.');
            }

            $assetRequestId = (int) ($payload['asset_request_id'] ?? 0);
            $toUserId = (int) ($payload['to_employee_user_id'] ?? 0);
            $ops = new OpsTicketModel();

            if ($mode === 'against_request') {
                if ($assetRequestId <= 0) {
                    throw new \InvalidArgumentException('Select the asset request this transfer fulfills.');
                }
                $request = (new AssetRequestModel())->findForAdmin($assetRequestId, $this->moduleUser);
                if (!$request) {
                    throw new \RuntimeException('Asset request not found.');
                }
                $intended = null;
                $open = (new AssetRequestModel())->listAssignableRequests($this->moduleUser, array('limit' => 200));
                foreach ($open['rows'] as $candidate) {
                    if ((int) ($candidate['id'] ?? 0) === $assetRequestId) {
                        $intended = $candidate['intended_assignee'] ?? null;
                        break;
                    }
                }
                if (!is_array($intended) || (int) ($intended['user_id'] ?? 0) <= 0) {
                    $toUserId = (int) ($request['requested_by_user_id'] ?? $toUserId);
                } else {
                    $toUserId = (int) $intended['user_id'];
                }
            }

            $toEmp = $ops->resolveEmployee(
                $this->moduleUser,
                $toUserId,
                (string) ($payload['to_employee_grid_id'] ?? ''),
                (string) ($payload['to_employee_name'] ?? ($intended['name'] ?? ''))
            );
            if (!$toEmp) {
                throw new \InvalidArgumentException('Select a valid destination employee.');
            }

            $reason = trim((string) ($payload['reason'] ?? ''));
            if (strlen($reason) < 10) {
                throw new \InvalidArgumentException('Enter a clear transfer justification of at least 10 characters.');
            }

            $origin = $mode === 'against_request' ? 'against_asset_request' : 'admin_direct';
            $ticket = $ops->createTicket($this->moduleUser, 'transfer', array(
                'asset_id' => $assetId,
                'asset_name' => (string) ($payload['asset_name'] ?? ''),
                'asset_nature' => (string) ($payload['asset_nature'] ?? 'physical'),
                'reason' => $reason,
                'priority' => 'normal',
                'details' => array(
                    'admin_direct' => true,
                    'request_origin' => $origin,
                    'transfer_mode' => $mode,
                    'asset_request_id' => $assetRequestId > 0 ? $assetRequestId : null,
                    'to_employee_user_id' => (int) $toEmp['id'],
                    'to_employee_grid_id' => (string) ($toEmp['grid_id'] ?? $toEmp['employee_code'] ?? ''),
                    'to_employee_name' => (string) ($toEmp['name'] ?? ''),
                    'from_assignment_id' => $fromAssignmentId,
                    'from_employee_user_id' => (int) ($payload['from_employee_user_id'] ?? 0),
                ),
            ));

            $ticket = $ops->updateStatus($this->moduleUser, (int) $ticket['id'], 'completed', array(
                'force_complete' => true,
                'resolution' => ($mode === 'against_request' ? 'Transfer against asset request: ' : 'Admin direct transfer: ') . $reason,
                'asset_request_id' => $assetRequestId,
            ));

            $fulfilled = !empty($ticket['details']['executed_transfer']['asset_request_fulfilled']);
            $message = 'Asset transferred successfully.';
            if ($mode === 'against_request' && $fulfilled) {
                $message = 'Asset transferred and the asset request was closed.';
            } elseif ($mode === 'against_request') {
                $message = 'Asset transferred. Linked asset request was updated.';
            }

            return $this->ok(array(
                'ticket' => $ticket,
                'transfer_mode' => $mode,
                'asset_request_id' => $assetRequestId,
                'asset_request_fulfilled' => $fulfilled,
                'to_employee' => array(
                    'id' => (int) $toEmp['id'],
                    'name' => (string) ($toEmp['name'] ?? ''),
                    'grid_id' => (string) ($toEmp['grid_id'] ?? $toEmp['employee_code'] ?? ''),
                ),
            ), $message, 201);
        });
    }

    /** Team Lead: assets assigned to self and department team members. Members: none. */
    public function myAssets()
    {
        if (!$this->requireAccess() || !$this->isStaff()) {
            return $this->deniedJson();
        }

        return $this->safe(function () {
            $role = strtolower((string) ($this->moduleUser['role'] ?? ''));
            if ($role !== 'operator') {
                return $this->ok(array(
                    'rows' => array(),
                    'can_request_transfer' => false,
                    'message' => 'Only a Team Lead can request transfers for team assets.',
                ));
            }

            $nature = strtolower(trim((string) ($this->request->getGet('nature') ?? '')));
            $brandId = (int) $this->moduleUser['brand_id'];
            $leadId = (int) ($this->moduleUser['id'] ?? 0);
            $deptId = (int) ($this->moduleUser['department_id'] ?? 0);
            $teamIds = (new AssetManagementUserModel())->teamMemberIds($brandId, $deptId, 0);

            $rows = (new AssetRegistryModel())->listAssignedToUser(
                $brandId,
                $leadId,
                200,
                array(
                    'include_team' => true,
                    'team_user_ids' => $teamIds,
                )
            );
            $rows = array_values(array_filter($rows, static function ($row) use ($nature) {
                if ($nature === 'physical' || $nature === 'digital') {
                    return strtolower((string) ($row['asset_nature'] ?? '')) === $nature;
                }
                return true;
            }));
            return $this->ok(array(
                'rows' => $rows,
                'can_request_transfer' => true,
                'team_member_count' => count(array_filter($teamIds, static function ($id) use ($leadId) {
                    return (int) $id !== $leadId;
                })),
            ));
        });
    }

    protected function transferSummary(array $rows)
    {
        $summary = array(
            'total' => count($rows),
            'awaiting_lead' => 0,
            'awaiting_admin' => 0,
            'completed' => 0,
            'rejected' => 0,
            'physical' => 0,
            'digital' => 0,
        );
        foreach ($rows as $row) {
            $status = strtolower((string) ($row['status'] ?? ''));
            $nature = strtolower((string) ($row['asset_nature'] ?? 'physical'));
            if ($status === 'pending_lead') {
                $summary['awaiting_lead']++;
            } elseif (in_array($status, array('submitted', 'approved', 'acknowledged', 'in_progress', 'pending'), true)) {
                $summary['awaiting_admin']++;
            } elseif ($status === 'completed') {
                $summary['completed']++;
            } elseif ($status === 'rejected') {
                $summary['rejected']++;
            }
            if ($nature === 'digital') {
                $summary['digital']++;
            } else {
                $summary['physical']++;
            }
        }
        return $summary;
    }
}
