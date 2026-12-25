<?php

namespace App\Services\HRMS\EmployeeRelationsV2;

use App\Models\HRMS\EmployeeRelationsV2\EmployeeRelationsV2Model;

class EmployeeRelationsRequestIntakeService
{
    /** @var EmployeeRelationsV2Model */
    private $model;

    public function __construct(EmployeeRelationsV2Model $model = null)
    {
        $this->model = $model ?: new EmployeeRelationsV2Model();
    }

    public function listOpen($brandId, int $limit = 100): array
    {
        return $this->model->listOpenRequests($brandId, $limit);
    }

    public function getRequest($brandId, int $requestId): array
    {
        return $this->model->getRequest($brandId, $requestId);
    }

    public function takeIntoEmployeeRelations(array $context, int $requestId, string $note = ''): array
    {
        return $this->model->createFromRequest(
            \App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? ''),
            $requestId,
            (int) ($context['hrms_user_id'] ?? ($context['user_id'] ?? 0)),
            $note
        );
    }

    public function createFromResignationRequest(array $context, int $requestId, array $payload): array
    {
        return $this->model->createFromResignationRequest(
            \App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? ''),
            $requestId,
            (int) ($context['hrms_user_id'] ?? ($context['user_id'] ?? 0)),
            $payload
        );
    }

    public function returnForInformation(array $context, int $requestId, string $reason): array
    {
        return $this->model->returnRequestForInformation(
            \App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? ''),
            $requestId,
            (int) ($context['hrms_user_id'] ?? ($context['user_id'] ?? 0)),
            $reason
        );
    }

    public function rejectRequest(array $context, int $requestId, string $reason): array
    {
        return $this->model->rejectRequest(
            \App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? ''),
            $requestId,
            (int) ($context['hrms_user_id'] ?? ($context['user_id'] ?? 0)),
            $reason
        );
    }
}
