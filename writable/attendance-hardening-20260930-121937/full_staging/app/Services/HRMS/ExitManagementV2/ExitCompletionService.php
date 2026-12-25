<?php

namespace App\Services\HRMS\ExitManagementV2;

use App\Models\HRMS\ExitManagementV2\ExitManagementV2Model;

/** Single governed completion boundary for Exit Management V2. */
class ExitCompletionService
{
    /** @var ExitManagementV2Model */
    private $model;

    public function __construct(?ExitManagementV2Model $model = null)
    {
        $this->model = $model ?: new ExitManagementV2Model();
    }

    public function complete(int $brandId, int $caseId, int $actorUserId): array
    {
        return $this->model->completeCase($brandId, $caseId, $actorUserId);
    }
}
