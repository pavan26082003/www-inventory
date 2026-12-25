<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;

use App\Models\Sales\SalesDashboardModel;
use App\Services\Sales\SalesWorkspaceLayoutService;

class SalesDashboardApiController extends SalesBaseController
{
    protected function model(): SalesDashboardModel
    {
        return new SalesDashboardModel();
    }

    protected function requireSalesAccess()
    {
        $context = $this->getSalesContext();

        if (isset($context['can_access']) && !$context['can_access']) {
            return $this->salesJsonError('You do not have access to the Sales & CRM dashboard.', 403);
        }

        return null;
    }

    public function overview()
    {
        $error = $this->requireSalesAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->salesJsonSuccess(
                $this->model()->overview($this->getSalesContext(), $this->salesFilters())
            );
        } catch (\Throwable $e) {
            return $this->salesJsonError($e->getMessage(), 500);
        }
    }

    public function layout()
    {
        $error = $this->requireSalesAccess();
        if ($error) {
            return $error;
        }
        try {
            $module = strtolower((string) ($this->request->getGet('module') ?: 'sales'));
            return $this->salesJsonSuccess((new SalesWorkspaceLayoutService())->get($this->getSalesContext(), $module));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function saveLayout()
    {
        $error = $this->requireSalesAccess();
        if ($error) {
            return $error;
        }
        try {
            $payload = $this->salesPayload();
            $module = strtolower((string) ($payload['module'] ?? $this->request->getGet('module') ?: 'sales'));
            return $this->salesJsonSuccess((new SalesWorkspaceLayoutService())->save($this->getSalesContext(), $module, $payload), 'Dashboard saved.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function resetLayout()
    {
        $error = $this->requireSalesAccess();
        if ($error) {
            return $error;
        }
        try {
            $payload = $this->salesPayload();
            $module = strtolower((string) ($payload['module'] ?? 'sales'));
            return $this->salesJsonSuccess((new SalesWorkspaceLayoutService())->reset($this->getSalesContext(), $module), 'Dashboard reset.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function pinReport()
    {
        $error = $this->requireSalesAccess();
        if ($error) {
            return $error;
        }
        try {
            $payload = $this->salesPayload();
            $module = strtolower((string) ($payload['module'] ?? 'sales'));
            $id = (int) ($payload['report_id'] ?? $payload['id'] ?? 0);
            $name = trim((string) ($payload['name'] ?? ''));
            $key = trim((string) ($payload['report_key'] ?? ''));
            return $this->salesJsonSuccess(
                (new SalesWorkspaceLayoutService())->pinReport($this->getSalesContext(), $module, $id, $name, $key),
                'Report pinned to dashboard.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }
}
