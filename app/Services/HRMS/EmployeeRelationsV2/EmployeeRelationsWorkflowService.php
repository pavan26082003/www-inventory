<?php

namespace App\Services\HRMS\EmployeeRelationsV2;

use App\Models\HRMS\EmployeeRelationsV2\EmployeeRelationsV2Model;

class EmployeeRelationsWorkflowService
{
    /** @var EmployeeRelationsV2Model */
    private $model;

    public function __construct(EmployeeRelationsV2Model $model = null)
    {
        $this->model = $model ?: new EmployeeRelationsV2Model();
    }

    public function create($brandId, int $actorId, array $payload): array
    {
        return $this->model->createCase($brandId, $actorId, $payload);
    }

    public function hold($brandId, int $caseId, int $actorId, string $reason): array
    {
        return $this->model->holdCase($brandId, $caseId, $actorId, $reason);
    }

    public function resume($brandId, int $caseId, int $actorId): array
    {
        return $this->model->resumeCase($brandId, $caseId, $actorId);
    }

    public function cancel($brandId, int $caseId, int $actorId, string $reason): array
    {
        return $this->model->cancelCase($brandId, $caseId, $actorId, $reason);
    }
}
