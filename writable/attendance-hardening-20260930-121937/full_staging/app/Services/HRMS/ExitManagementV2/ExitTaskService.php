<?php

namespace App\Services\HRMS\ExitManagementV2;

use App\Models\HRMS\ExitManagementV2\ExitManagementV2Model;

/** Unified parallel offboarding task service for V2. */
class ExitTaskService
{
    /** @var ExitManagementV2Model */
    private $model;

    public function __construct(?ExitManagementV2Model $model = null)
    {
        $this->model = $model ?: new ExitManagementV2Model();
    }

    public function update(int $brandId, int $taskId, int $actorUserId, array $payload): array
    {
        return $this->model->updateTask($brandId, $taskId, $actorUserId, $payload);
    }
}
