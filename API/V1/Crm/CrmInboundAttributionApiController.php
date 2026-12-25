<?php

namespace Api\V1\Crm;

use App\Controllers\Crm\CrmBaseController;
use App\Services\Crm\Social\CrmInboundAttributionService;

class CrmInboundAttributionApiController extends CrmBaseController
{
    public function index()
    {
        try {
            $filters = array_merge($this->crmFilters(), array(
                'status' => trim((string) $this->request->getGet('status')),
                'provider' => trim((string) $this->request->getGet('provider')),
                'event_kind' => trim((string) $this->request->getGet('event_kind')),
                'social_connection_id' => (int) $this->request->getGet('social_connection_id'),
                'date_from' => trim((string) $this->request->getGet('date_from')),
                'date_to' => trim((string) $this->request->getGet('date_to')),
            ));
            return $this->crmJsonSuccess((new CrmInboundAttributionService())->list($this->getSalesContext(), $filters));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function summary()
    {
        try {
            return $this->crmJsonSuccess((new CrmInboundAttributionService())->summary($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function show($id = 0)
    {
        try {
            return $this->crmJsonSuccess((new CrmInboundAttributionService())->get($this->getSalesContext(), $id));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function branches($id = 0)
    {
        try {
            return $this->crmJsonSuccess((new CrmInboundAttributionService())->eligibleBranches($this->getSalesContext(), $id));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function audit($id = 0)
    {
        try {
            return $this->crmJsonSuccess((new CrmInboundAttributionService())->audit($this->getSalesContext(), $id));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function assign($id = 0)
    {
        try {
            $row = (new CrmInboundAttributionService())->assign($this->getSalesContext(), $id, $this->crmPayload());
            return $this->crmJsonSuccess($row, 'Enquiry assigned and lead created.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function reject($id = 0)
    {
        try {
            $row = (new CrmInboundAttributionService())->reject($this->getSalesContext(), $id, $this->crmPayload());
            return $this->crmJsonSuccess($row, 'Enquiry rejected.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function merge($id = 0)
    {
        try {
            $row = (new CrmInboundAttributionService())->merge($this->getSalesContext(), $id, $this->crmPayload());
            return $this->crmJsonSuccess($row, 'Enquiry merged.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function access()
    {
        try {
            $svc = new CrmInboundAttributionService();
            $ok = $svc->canSeeNav($this->getSalesContext());
            return $this->crmJsonSuccess(array('allowed' => $ok));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }
}
