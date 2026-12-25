<?php

namespace Api\V1\Crm;

use App\Controllers\Crm\CrmBaseController;

use App\Services\Crm\CrmLeadConversionService;
use App\Services\Crm\CrmQualificationService;
use App\Services\Sales\SalesLeadService;

/**
 * Lead qualify + create CRM opportunity endpoints.
 */
class CrmLeadActionsApiController extends CrmBaseController
{
    public function qualify($id = '')
    {
        try {
            $leadId = $this->resolveLeadId($id);
            if ($leadId <= 0) {
                return $this->crmJsonError('Lead not found.', 404);
            }
            $dto = (new CrmQualificationService())->save($this->getSalesContext(), $leadId, $this->crmPayload());
            return $this->crmJsonSuccess($dto, 'Lead qualification saved.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function createOpportunity($id = '')
    {
        try {
            $leadId = $this->resolveLeadId($id);
            if ($leadId <= 0) {
                return $this->crmJsonError('Lead not found.', 404);
            }
            $dto = (new CrmLeadConversionService())->createOpportunityFromLead($this->getSalesContext(), $leadId, $this->crmPayload());
            return $this->crmJsonSuccess($dto, 'CRM opportunity created.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    protected function resolveLeadId($id): int
    {
        $row = (new SalesLeadService())->findByRef($this->getSalesContext(), $id);
        return $row ? (int) $row['id'] : 0;
    }
}
