<?php

namespace App\Services\HRMS\EmployeeRelationsV2;

use App\Models\HRMS\EmployeeRelationsV2\EmployeeRelationsV2Model;

class EmployeeRelationsResolutionService
{
    /** @var EmployeeRelationsV2Model */
    private $model;

    public function __construct(EmployeeRelationsV2Model $model = null)
    {
        $this->model = $model ?: new EmployeeRelationsV2Model();
    }

    public function save($brandId, int $caseId, int $actorId, array $payload): array
    {
        return $this->model->saveResolution($brandId, $caseId, $actorId, $payload);
    }

    public function resolve($brandId, int $caseId, int $actorId): array
    {
        return $this->model->resolveCase($brandId, $caseId, $actorId);
    }

    public function close($brandId, int $caseId, int $actorId): array
    {
        return $this->model->closeCase($brandId, $caseId, $actorId);
    }
}
