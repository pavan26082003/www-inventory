<?php

namespace Api\V1\Crm;

use App\Controllers\Crm\CrmBaseController;

use App\Services\Crm\CrmLeadSourceAnalyticsService;

class CrmSourcesApiController extends CrmBaseController
{
    public function index()
    {
        try {
            return $this->crmJsonSuccess(
                (new CrmLeadSourceAnalyticsService())->list($this->getSalesContext(), $this->crmFilters())
            );
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function show($id = '')
    {
        try {
            return $this->crmJsonSuccess(
                (new CrmLeadSourceAnalyticsService())->get($this->getSalesContext(), $id, $this->crmFilters())
            );
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function leads($id = '')
    {
        try {
            return $this->crmJsonSuccess(
                (new CrmLeadSourceAnalyticsService())->leads($this->getSalesContext(), $id, $this->crmFilters())
            );
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function campaigns($id = '')
    {
        try {
            return $this->crmJsonSuccess(
                (new CrmLeadSourceAnalyticsService())->campaigns($this->getSalesContext(), $id, $this->crmFilters())
            );
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function conversion($id = '')
    {
        try {
            return $this->crmJsonSuccess(
                (new CrmLeadSourceAnalyticsService())->conversion($this->getSalesContext(), $id, $this->crmFilters())
            );
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function value($id = '')
    {
        try {
            return $this->crmJsonSuccess(
                (new CrmLeadSourceAnalyticsService())->value($this->getSalesContext(), $id, $this->crmFilters())
            );
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function trend($id = '')
    {
        try {
            return $this->crmJsonSuccess(
                (new CrmLeadSourceAnalyticsService())->trend($this->getSalesContext(), $id, $this->crmFilters())
            );
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }
}
