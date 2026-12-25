<?php

namespace Api\V1\Crm;

use App\Controllers\Crm\CrmBaseController;

use App\Services\Crm\CrmSalesHandoffService;

class CrmHandoffsApiController extends CrmBaseController
{
    public function index()
    {
        try {
            return $this->crmJsonSuccess((new CrmSalesHandoffService())->list($this->getSalesContext(), $this->crmFilters()));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function show($id = 0)
    {
        try {
            return $this->crmJsonSuccess((new CrmSalesHandoffService())->get($this->getSalesContext(), (int) $id));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function create()
    {
        try {
            $payload = $this->crmPayload();
            $oppId = (int) ($payload['opportunity_id'] ?? 0);
            if ($oppId <= 0) {
                return $this->crmJsonError('opportunity_id is required.', 422);
            }
            $dto = (new CrmSalesHandoffService())->createFromOpportunity($this->getSalesContext(), $oppId, $payload);
            return $this->crmJsonSuccess($dto, 'Handoff created.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function accept($id = 0)
    {
        try {
            $dto = (new CrmSalesHandoffService())->accept($this->getSalesContext(), (int) $id, $this->crmPayload());
            $msg = !empty($dto['already_accepted'])
                ? 'Handoff already accepted · Sales deal linked.'
                : 'Handoff accepted · Sales deal linked.';
            return $this->crmJsonSuccess($dto, $msg);
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function reject($id = 0)
    {
        try {
            $dto = (new CrmSalesHandoffService())->reject($this->getSalesContext(), (int) $id, $this->crmPayload());
            return $this->crmJsonSuccess($dto, 'Handoff rejected.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }
}
