<?php

namespace Api\V1\Crm;

use App\Controllers\Crm\CrmBaseController;

use App\Models\Crm\CrmDashboardModel;
use App\Services\Sales\SalesWorkspaceLayoutService;

class CrmDashboardApiController extends CrmBaseController
{
    public function overview()
    {
        try {
            return $this->crmJsonSuccess((new CrmDashboardModel())->overview($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function layout()
    {
        try {
            return $this->crmJsonSuccess((new SalesWorkspaceLayoutService())->get($this->getSalesContext(), 'crm'));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function saveLayout()
    {
        try {
            $payload = $this->crmPayload();
            $payload['module'] = 'crm';
            return $this->crmJsonSuccess((new SalesWorkspaceLayoutService())->save($this->getSalesContext(), 'crm', $payload), 'Dashboard saved.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function resetLayout()
    {
        try {
            return $this->crmJsonSuccess((new SalesWorkspaceLayoutService())->reset($this->getSalesContext(), 'crm'), 'Dashboard reset.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function pinReport()
    {
        try {
            $payload = $this->crmPayload();
            $id = (int) ($payload['report_id'] ?? $payload['id'] ?? 0);
            $name = trim((string) ($payload['name'] ?? ''));
            $key = trim((string) ($payload['report_key'] ?? ''));
            return $this->crmJsonSuccess(
                (new SalesWorkspaceLayoutService())->pinReport($this->getSalesContext(), 'crm', $id, $name, $key),
                'Report pinned to dashboard.'
            );
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }
}
