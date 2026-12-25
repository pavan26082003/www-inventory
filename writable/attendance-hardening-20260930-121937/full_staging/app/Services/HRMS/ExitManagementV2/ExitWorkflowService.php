<?php

namespace App\Services\HRMS\ExitManagementV2;

use App\Models\HRMS\ExitManagementV2\ExitManagementV2Model;

/** Small lifecycle facade for Exit Management V2. */
class ExitWorkflowService
{
    /** @var ExitManagementV2Model */
    private $model;

    public function __construct(?ExitManagementV2Model $model = null)
    {
        $this->model = $model ?: new ExitManagementV2Model();
    }

    public function create(int $brandId, int $actorUserId, array $payload): array
    {
        return $this->model->createCase($brandId, $actorUserId, $payload);
    }

    public function submit(int $brandId, int $caseId, int $actorUserId, array $payload): array
    {
        return $this->model->submitCase($brandId, $caseId, $actorUserId, $payload);
    }

    public function approve(int $brandId, int $caseId, int $actorUserId, array $payload): array
    {
        return $this->model->approveAndStartOffboarding($brandId, $caseId, $actorUserId, $payload);
    }

    public function reject(int $brandId, int $caseId, int $actorUserId, string $reason): array
    {
        return $this->model->rejectCase($brandId, $caseId, $actorUserId, $reason);
    }

    public function hold(int $brandId, int $caseId, int $actorUserId, string $reason): array
    {
        return $this->model->setHold($brandId, $caseId, $actorUserId, $reason);
    }

    public function resume(int $brandId, int $caseId, int $actorUserId): array
    {
        return $this->model->resumeCase($brandId, $caseId, $actorUserId);
    }

    public function cancel(int $brandId, int $caseId, int $actorUserId, string $reason): array
    {
        return $this->model->cancelCase($brandId, $caseId, $actorUserId, $reason);
    }

    public function requestWithdrawal(int $brandId, int $caseId, int $actorUserId, string $reason): array
    {
        return $this->model->requestWithdrawal($brandId, $caseId, $actorUserId, $reason);
    }

    public function approveWithdrawal(int $brandId, int $caseId, int $actorUserId, string $note = ''): array
    {
        return $this->model->approveWithdrawal($brandId, $caseId, $actorUserId, $note);
    }

    public function declineWithdrawal(int $brandId, int $caseId, int $actorUserId, string $note = ''): array
    {
        return $this->model->declineWithdrawal($brandId, $caseId, $actorUserId, $note);
    }
}
