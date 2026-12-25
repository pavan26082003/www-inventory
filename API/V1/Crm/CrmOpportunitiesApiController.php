<?php

namespace Api\V1\Crm;

use App\Controllers\Crm\CrmBaseController;

use App\Services\Crm\CrmOpportunityService;

class CrmOpportunitiesApiController extends CrmBaseController
{
    public function index()
    {
        try {
            return $this->crmJsonSuccess((new CrmOpportunityService())->list($this->getSalesContext(), $this->crmFilters()));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function create()
    {
        try {
            $dto = (new CrmOpportunityService())->create($this->getSalesContext(), $this->crmPayload());
            return $this->crmJsonSuccess($dto, 'Opportunity created.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function show($id = '')
    {
        try {
            return $this->crmJsonSuccess((new CrmOpportunityService())->get($this->getSalesContext(), $id));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function stage($id = '')
    {
        try {
            $payload = $this->crmPayload();
            $stage = (string) ($payload['stage'] ?? '');
            if ($stage === '') {
                return $this->crmJsonError('Stage is required.', 422);
            }
            $dto = (new CrmOpportunityService())->updateStage($this->getSalesContext(), $id, $stage, $payload);
            return $this->crmJsonSuccess($dto, 'Stage updated.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function win($id = '')
    {
        try {
            $dto = (new CrmOpportunityService())->win($this->getSalesContext(), $id, $this->crmPayload());
            return $this->crmJsonSuccess($dto, 'Opportunity won.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function lose($id = '')
    {
        try {
            $dto = (new CrmOpportunityService())->lose($this->getSalesContext(), $id, $this->crmPayload());
            return $this->crmJsonSuccess($dto, 'Opportunity marked Lost.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function sendToSales($id = '')
    {
        try {
            $dto = (new CrmOpportunityService())->sendToSales($this->getSalesContext(), $id, $this->crmPayload());
            return $this->crmJsonSuccess($dto, 'Sent to Sales · handoff Pending.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }
}
