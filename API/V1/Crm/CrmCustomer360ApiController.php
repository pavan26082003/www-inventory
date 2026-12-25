<?php

namespace Api\V1\Crm;

use App\Controllers\Crm\CrmBaseController;

use App\Services\Crm\CrmCustomer360Service;

class CrmCustomer360ApiController extends CrmBaseController
{
    public function index()
    {
        try {
            $filters = $this->crmFilters();
            $svc = new CrmCustomer360Service();
            if (!empty($filters['lead'])) {
                return $this->crmJsonSuccess($svc->forLead($this->getSalesContext(), $filters['lead']));
            }
            return $this->crmJsonSuccess($svc->listAccounts($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function show($accountId = 0)
    {
        try {
            return $this->crmJsonSuccess(
                (new CrmCustomer360Service())->forAccount($this->getSalesContext(), (int) $accountId)
            );
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function showLead($leadId = '')
    {
        try {
            return $this->crmJsonSuccess(
                (new CrmCustomer360Service())->forLead($this->getSalesContext(), $leadId)
            );
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }
}
