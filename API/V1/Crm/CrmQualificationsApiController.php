<?php

namespace Api\V1\Crm;

use App\Controllers\Crm\CrmBaseController;

use App\Services\Crm\CrmQualificationService;

class CrmQualificationsApiController extends CrmBaseController
{
    public function show($leadId = 0)
    {
        try {
            return $this->crmJsonSuccess((new CrmQualificationService())->get($this->getSalesContext(), (int) $leadId));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function save($leadId = 0)
    {
        try {
            $leadId = (int) $leadId;
            if ($leadId <= 0) {
                return $this->crmJsonError('Lead id required.', 422);
            }
            $dto = (new CrmQualificationService())->save($this->getSalesContext(), $leadId, $this->crmPayload());
            return $this->crmJsonSuccess($dto, 'Qualification saved.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }
}
