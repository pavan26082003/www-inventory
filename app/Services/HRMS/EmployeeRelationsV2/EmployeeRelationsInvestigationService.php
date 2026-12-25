<?php

namespace App\Services\HRMS\EmployeeRelationsV2;

use App\Models\HRMS\EmployeeRelationsV2\EmployeeRelationsV2Model;

class EmployeeRelationsInvestigationService
{
    /** @var EmployeeRelationsV2Model */
    private $model;

    public function __construct(EmployeeRelationsV2Model $model = null)
    {
        $this->model = $model ?: new EmployeeRelationsV2Model();
    }

    public function addPerson($brandId, int $caseId, int $actorId, array $payload): array
    {
        return $this->model->addPerson($brandId, $caseId, $actorId, $payload);
    }

    public function addEntry($brandId, int $caseId, int $actorId, array $payload): array
    {
        return $this->model->addEntry($brandId, $caseId, $actorId, $payload);
    }
}
