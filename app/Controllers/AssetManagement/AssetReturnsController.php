<?php

namespace App\Controllers\AssetManagement;

use App\Models\AssetManagement\AssetManagementUserModel;
use App\Models\AssetManagement\AssetRegistryModel;
use App\Models\AssetManagement\OpsTicketModel;

/**
 * Asset return workflow — staff / Team Lead request, Admin approves and releases custody.
 */
class AssetReturnsController extends AssetManagementBaseController
{
    /** Admin review queue and history. */
    public function index()
    {
        if (!$this->requireRoles(array('owner', 'admin', 'manager'))) {
            return $this->deniedJson();
        }

        return $this->safe(function () {
            $result = (new OpsTicketModel())->listTickets(
                (int) $this->moduleUser['brand_id'],
                'return',
                array('search' => $this->request->getGet('search')),
                $this->moduleUser
            );

            $review = array();
            $history = array();
            foreach ($result['rows'] as $row) {
                $status = strtolower((string) ($row['status'] ?? ''));
                if (in_array($status, array('submitted', 'approved', 'acknowledged', 'in_progress', 'pending'), true)) {
                    $review[] = $row;
                } else {
                    $history[] = $row;
                }
            }

            return $this->ok(array(
                'review_queue' => $review,
                'history' => array_slice($history, 0, 100),
                'summary' => $this->returnSummary(array_merge($review, $history)),
            ));
        });
    }

    /** Staff workspace: own returns and returns affecting the user / team. */
    public function selfService()
    {
        if (!$this->requireAccess() || !$this->isStaff()) {
            return $this->deniedJson();
        }

        return $this->safe(function () {
            $result = (new OpsTicketModel())->listTickets(
                (int) $this->moduleUser['brand_id'],
                'return',
                array('search' => $this->request->getGet('search')),
                $this->moduleUser
            );
            $isLead = strtolower((string) ($this->moduleUser['role'] ?? '')) === 'operator';

            return $this->ok(array(
                'my_requests' => $result['rows'],
                'is_team_lead' => $isLead,
                'summary' => $this->returnSummary($result['rows']),
            ));
        });
    }

    /** Staff or Team Lead creates a return request (goes to Admin). */
    public function requestReturn()
    {
        if (!$this->requireAccess() || !$this->isStaff()) {
            return $this->deniedJson();
        }

        return $this->safe(function () {
            $payload = $this->payload();
            $payload['type'] = 'return';
            $ticket = (new OpsTicketModel())->createTicket($this->moduleUser, 'return', $payload);
            return $this->ok($ticket, 'Return request sent to Admin.', 201);
        });
    }

    /** Admin approves, marks received (unassigns), or rejects a return request. */
    public function adminDecision($id = '')
    {
        if (!$this->requireRoles(array('owner', 'admin', 'manager'))) {
            return $this->deniedJson();
        }

        return $this->safe(function () use ($id) {
            $payload = $this->payload();
            $decision = strtolower(trim((string) ($payload['decision'] ?? '')));
            if (!in_array($decision, array('approve', 'receive', 'reject'), true)) {
                throw new \InvalidArgumentException('Choose Approve, Received, or Reject.');
            }
            $notes = trim((string) ($payload['notes'] ?? $payload['resolution'] ?? ''));
            if ($decision === 'reject' && $notes === '') {
                throw new \InvalidArgumentException('A rejection reason is required.');
            }
            $statusMap = array(
                'approve' => 'approved',
                'receive' => 'completed',
                'reject' => 'rejected',
            );
            $status = $statusMap[$decision];
            $row = (new OpsTicketModel())->updateStatus($this->moduleUser, (int) $id, $status, array(
                'resolution' => $notes,
            ));
            $messages = array(
                'approve' => 'Return approved. The asset holder can now submit the asset.',
                'receive' => 'Asset received. Custody has been released.',
                'reject' => 'Return request rejected.',
            );
            return $this->ok($row, $messages[$decision]);
        });
    }

    /** Admin initiates recovery for an assigned asset. */
    public function createRecovery()
    {
        if (!$this->requireRoles(array('owner', 'admin', 'manager'))) {
            return $this->deniedJson();
        }

        return $this->safe(function () {
            $payload = $this->payload();
            $payload['type'] = 'return';
            $payload['details'] = isset($payload['details']) && is_array($payload['details'])
                ? $payload['details']
                : array();
            $payload['details']['initiated_by'] = 'admin_recovery';
            $ticket = (new OpsTicketModel())->createTicket($this->moduleUser, 'return', $payload);
            return $this->ok($ticket, 'Return notice sent to the staff holder. They can submit the asset from Return Request.', 201);
        });
    }

    /** Staff holder confirms they have submitted / handed in the asset. */
    public function staffSubmit($id = '')
    {
        if (!$this->requireAccess() || !$this->isStaff()) {
            return $this->deniedJson();
        }

        return $this->safe(function () use ($id) {
            $payload = $this->payload();
            $notes = trim((string) ($payload['notes'] ?? $payload['resolution'] ?? ''));
            $row = (new OpsTicketModel())->updateStatus($this->moduleUser, (int) $id, 'in_progress', array(
                'resolution' => $notes !== '' ? $notes : 'Staff submitted the asset for return.',
            ));
            return $this->ok($row, 'Marked as submitted. Admin will release custody after receiving the asset.');
        });
    }

    /** Assets the user may return: own custody; Team Lead also sees department team assets. */
    public function myAssets()
    {
        if (!$this->requireAccess() || !$this->isStaff()) {
            return $this->deniedJson();
        }

        return $this->safe(function () {
            $nature = strtolower(trim((string) ($this->request->getGet('nature') ?? '')));
            $brandId = (int) $this->moduleUser['brand_id'];
            $userId = (int) ($this->moduleUser['id'] ?? 0);
            $role = strtolower((string) ($this->moduleUser['role'] ?? ''));
            $deptId = (int) ($this->moduleUser['department_id'] ?? 0);
            $options = array();
            if ($role === 'operator' && $deptId > 0) {
                $options = array(
                    'include_team' => true,
                    'team_user_ids' => (new AssetManagementUserModel())->teamMemberIds($brandId, $deptId, 0),
                );
            }

            $rows = (new AssetRegistryModel())->listAssignedToUser($brandId, $userId, 200, $options);
            $rows = array_values(array_filter($rows, static function ($row) use ($nature) {
                if ($nature === 'physical' || $nature === 'digital') {
                    return strtolower((string) ($row['asset_nature'] ?? '')) === $nature;
                }
                return true;
            }));

            return $this->ok(array(
                'rows' => $rows,
                'is_team_lead' => $role === 'operator',
                'can_request_return' => true,
            ));
        });
    }

    /** Admin asset picker for recovery. */
    public function assignedAssets()
    {
        if (!$this->requireRoles(array('owner', 'admin', 'manager'))) {
            return $this->deniedJson();
        }

        return $this->safe(function () {
            $search = trim((string) ($this->request->getGet('search') ?? ''));
            $nature = strtolower(trim((string) ($this->request->getGet('nature') ?? '')));
            $registry = new AssetRegistryModel();
            $filters = array(
                'assignment_status' => 'assigned',
                'search' => $search,
                'limit' => 250,
            );
            if (in_array($nature, array('physical', 'digital'), true)) {
                $filters['nature'] = $nature;
            }
            $registered = $registry->listRegistered((int) $this->moduleUser['brand_id'], $filters);
            $rows = array();
            foreach ($registered['rows'] ?? array() as $row) {
                if (empty($row['active_assignment_id'])) {
                    continue;
                }
                $assignments = $registry->listActiveAssignments(
                    (int) $this->moduleUser['brand_id'],
                    (string) ($row['display_asset_id'] ?? $row['asset_id'] ?? '')
                );
                foreach ($assignments as $asg) {
                    $rows[] = array(
                        'assignment_id' => (int) ($asg['assignment_id'] ?? 0),
                        'asset_id' => (string) ($row['display_asset_id'] ?? $row['asset_id'] ?? ''),
                        'asset_name' => (string) ($row['asset_name'] ?? ''),
                        'asset_nature' => (string) ($row['asset_nature'] ?? 'physical'),
                        'category_name' => (string) ($row['category'] ?? ''),
                        'holder_name' => (string) ($asg['employee_name'] ?? ''),
                        'holder_user_id' => (int) ($asg['employee_user_id'] ?? 0),
                        'assigned_at' => (string) ($asg['assigned_at'] ?? ''),
                        'in_my_custody' => false,
                    );
                }
            }
            return $this->ok(array('rows' => $rows));
        });
    }

    protected function returnSummary(array $rows)
    {
        $summary = array(
            'total' => count($rows),
            'awaiting_admin' => 0,
            'action_needed' => 0,
            'awaiting_staff' => 0,
            'ready_to_unassign' => 0,
            'completed' => 0,
            'rejected' => 0,
            'physical' => 0,
            'digital' => 0,
        );
        foreach ($rows as $row) {
            $status = strtolower((string) ($row['status'] ?? ''));
            $nature = strtolower((string) ($row['asset_nature'] ?? 'physical'));

            if ($status === 'approved') {
                $summary['action_needed']++;
                $summary['awaiting_staff']++;
            } elseif ($status === 'in_progress') {
                $summary['awaiting_admin']++;
                $summary['ready_to_unassign']++;
            } elseif (in_array($status, array('submitted', 'acknowledged', 'pending'), true)) {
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
