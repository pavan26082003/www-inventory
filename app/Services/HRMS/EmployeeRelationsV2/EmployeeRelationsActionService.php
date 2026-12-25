<?php

namespace App\Services\HRMS\EmployeeRelationsV2;

use App\Models\HRMS\EmployeeRelationsV2\EmployeeRelationsV2Model;

class EmployeeRelationsActionService
{
    /** @var EmployeeRelationsV2Model */
    private $model;

    public function __construct(EmployeeRelationsV2Model $model = null)
    {
        $this->model = $model ?: new EmployeeRelationsV2Model();
    }

    public function add($brandId, int $caseId, int $actorId, array $payload): array
    {
        return $this->model->addAction($brandId, $caseId, $actorId, $payload);
    }

    public function update($brandId, int $actionId, int $actorId, array $payload): array
    {
        return $this->model->updateAction($brandId, $actionId, $actorId, $payload);
    }
}
