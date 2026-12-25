<?php

namespace App\Controllers\AssetManagement;

use App\Models\AssetManagement\AssetRequestModel;
use App\Models\AssetManagement\OpsTicketModel;

/** Staff/self-service request API. Admins can use the same endpoint for their own requests. */
class RequestAssetsController extends AssetManagementBaseController
{
    public function meta()
    {
        if (!$this->requireAccess()) return $this->deniedJson();
        return $this->safe(function () {
            return $this->ok(array(
                'options' => (new AssetRequestModel())->meta($this->moduleUser),
                'requester' => $this->requesterPayload()
            ));
        });
    }

    public function index()
    {
        if (!$this->requireAccess()) return $this->deniedJson();
        return $this->safe(function () {
            $model = new AssetRequestModel();
            $limit = (int) ($this->request->getGet('limit') ?? 25);
            return $this->ok(array(
                'rows' => $model->listForUser($this->moduleUser, $limit),
                'summary' => $model->summaryForUser($this->moduleUser)
            ));
        });
    }

    public function draft()
    {
        if (!$this->requireAccess()) return $this->deniedJson();
        return $this->safe(function () {
            $row = (new AssetRequestModel())->saveDraft($this->moduleUser, $this->payload());
            return $this->ok($row, 'Draft saved in ERP requests.', 201);
        });
    }

    public function create()
    {
        if (!$this->requireAccess()) return $this->deniedJson();
        return $this->safe(function () {
            $row = (new AssetRequestModel())->submit($this->moduleUser, $this->payload());
            $awaitingLead = strtolower((string) ($row['approval_status'] ?? '')) === 'pending_lead'
                || strtolower((string) ($row['asset_management_approval_status'] ?? '')) === 'pending_lead';
            $message = $awaitingLead
                ? 'Asset request submitted for Team Lead review.'
                : 'Asset request submitted for Asset Management admin/manager approval.';
            return $this->ok($row, $message, 201);
        });
    }

    public function show($id = 0)
    {
        if (!$this->requireAccess()) return $this->deniedJson();
        return $this->safe(function () use ($id) {
            $row = (new AssetRequestModel())->findOwned((int) $id, $this->moduleUser);
            if (!$row) return $this->fail('Asset request not found.', 404);
            return $this->ok($row);
        });
    }

    public function cancel($id = 0)
    {
        if (!$this->requireAccess()) return $this->deniedJson();
        return $this->safe(function () use ($id) {
            $row = (new AssetRequestModel())->cancel((int) $id, $this->moduleUser);
            return $this->ok($row, 'Asset request cancelled.');
        });
    }

    /** Team Lead inbox: team member asset requests awaiting lead approval. */
    public function leadInbox()
    {
        if (!$this->requireTeamLead()) {
            return $this->deniedJson();
        }

        return $this->safe(function () {
            $limit = (int) ($this->request->getGet('limit') ?? 50);
            return $this->ok((new AssetRequestModel())->listPendingLeadReview($this->moduleUser, $limit));
        });
    }

    /** Team Lead workspace: team member asset requests + physical repairs. */
    public function teamRequests()
    {
        if (!$this->requireTeamLead()) {
            return $this->deniedJson();
        }

        return $this->safe(function () {
            $filters = array(
                'search' => (string) ($this->request->getGet('search') ?? ''),
                'approval_status' => (string) ($this->request->getGet('approval_status') ?? $this->request->getGet('status') ?? ''),
                'asset_type' => (string) ($this->request->getGet('asset_type') ?? ''),
                'request_type' => (string) ($this->request->getGet('request_type') ?? ''),
                'limit' => (int) ($this->request->getGet('limit') ?? 25),
                'page' => (int) ($this->request->getGet('page') ?? 1),
            );
            return $this->ok((new OpsTicketModel())->listTeamLeadInbox($this->moduleUser, $filters));
        });
    }

    /** Team Lead detail for a team member asset request. */
    public function teamRequestShow($id = 0)
    {
        if (!$this->requireTeamLead()) {
            return $this->deniedJson();
        }

        return $this->safe(function () use ($id) {
            $row = (new AssetRequestModel())->findForTeamLead((int) $id, $this->moduleUser);
            if (!$row) {
                return $this->fail('Asset request not found in your team.', 404);
            }
            return $this->ok($row);
        });
    }

    /** Team Lead approve (forward to Admin) or reject. */
    public function leadReview($id = 0)
    {
        if (!$this->requireTeamLead()) {
            return $this->deniedJson();
        }

        return $this->safe(function () use ($id) {
            $payload = $this->payload();
            $action = strtolower(trim((string) ($payload['decision'] ?? $payload['action'] ?? '')));
            $comment = trim((string) ($payload['notes'] ?? $payload['comment'] ?? $payload['reason'] ?? ''));
            $row = (new AssetRequestModel())->leadReview((int) $id, $this->moduleUser, $action, $comment);
            return $this->ok(
                $row,
                $action === 'approve'
                    ? 'Request approved and forwarded to Admin.'
                    : 'Asset request rejected.'
            );
        });
    }

    protected function requireTeamLead()
    {
        if (!$this->requireAccess()) {
            return false;
        }
        $role = strtolower((string) ($this->moduleUser['role'] ?? ''));
        return $role === 'operator' || !empty($this->moduleUser['is_team_lead']);
    }

    protected function requesterPayload()
    {
        return array(
            'id' => (int) ($this->moduleUser['id'] ?? 0),
            'name' => (string) ($this->moduleUser['full_name'] ?? ''),
            'email' => (string) ($this->moduleUser['email'] ?? ''),
            'employee_code' => (string) ($this->moduleUser['employee_code'] ?? ''),
            'department_id' => (int) ($this->moduleUser['department_id'] ?? 0),
            'department' => (string) ($this->moduleUser['department_name'] ?? ''),
            'branch' => (string) ($this->moduleUser['branch_name'] ?? ''),
            'role' => (string) ($this->moduleUser['role'] ?? 'viewer'),
            'role_label' => (string) ($this->moduleUser['role_label'] ?? ''),
            'is_team_lead' => !empty($this->moduleUser['is_team_lead']),
            'is_department_head' => !empty($this->moduleUser['is_department_head']),
        );
    }
}
