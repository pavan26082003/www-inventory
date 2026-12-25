<?php

namespace App\Services\HRMS\ExitManagementV2;

use App\Models\HRMS\ExitManagementV2\ExitManagementV2Model;

/** Calculated completion readiness. Readiness is not a workflow state. */
class ExitReadinessService
{
    /** @var ExitManagementV2Model */
    private $model;

    public function __construct(?ExitManagementV2Model $model = null)
    {
        $this->model = $model ?: new ExitManagementV2Model();
    }

    public function evaluate(int $brandId, int $caseId): array
    {
        return $this->model->readiness($brandId, $caseId);
    }
}
