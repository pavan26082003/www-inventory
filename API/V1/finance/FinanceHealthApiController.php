<?php

namespace APIs\V1\finance;

use App\Services\finance\FinanceModuleInboundApiService;

/**
 * FinanceHealthApiController
 * GET api/v1/finance/health
 */
class FinanceHealthApiController extends FinanceApiBaseController
{
    public function index()
    {
        $modules = array();
        try {
            $modules = (new FinanceModuleInboundApiService())->listModules();
        } catch (\Throwable $e) {
            $modules = array();
        }

        return $this->jsonSuccess(array(
            'service' => 'finance-api-v1',
            'module' => 'finance',
            'controllers_path' => 'APIs/V1/finance',
            'timestamp' => date('Y-m-d H:i:s'),
            'modules' => $modules,
            'endpoints' => array(
                'GET users/contract' => 'Finance user API contract (factor identity + finance authorization split)',
                'GET users/me' => 'Current session user from factor with finance cache',
                'GET users/factor' => 'Search factor users via Main User API',
                'POST users/sync' => 'Sync one factor user into finance_users',
                'POST payroll/config-snapshot' => 'HRMS payroll configuration snapshot',
                'POST payroll/payment-request' => 'HRMS payroll payment request',
                'POST procurement/request' => 'Procurement vendor invoice / payment requests',
                'POST procurement/bridge/handoff' => 'Procurement finance approval handoff (bridge envelope)',
                'GET  procurement/bridge/status' => 'Procurement finance handoff decision status',
                'POST inventory/request' => 'Inventory GRN / stock requests',
                'POST assets/request' => 'Asset purchase / payment requests',
                'POST sales/request' => 'Sales invoice / customer receipt requests',
                'POST posting-requests' => 'Generic finance posting event (all modules)',
                'GET  {module}/request/info' => 'Supported request_types for a module',
                'GET  {module}/request/status' => 'Check inbound request status',
            ),
        ), 'Finance API V1 is running.');
    }
}
