<?php

namespace APIs\V1\finance;

use App\Services\finance\FinanceErpBridgeService;
use App\Services\finance\FinanceModuleErpBridgeService;

/**
 * Common ERP bridge API for Finance.
 * GET  api/v1/finance/erp/requests/pending
 * POST api/v1/finance/erp/requests/sync
 * GET  api/v1/finance/erp/requests/status
 */
class ErpBridgeApiController extends FinanceApiBaseController
{
    public function pending()
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'erp_requests_pending');
        if ($auth !== null) {
            return $auth;
        }

        $companyId = (int) $this->request->getGet('company_id');
        if ($companyId <= 0) {
            $companyId = (int) $this->request->getGet('brand_id');
        }
        if ($companyId <= 0) {
            $companyId = 1;
        }

        $erpBridge = new FinanceErpBridgeService();
        if (!$erpBridge->isAvailable()) {
            return $this->jsonError('ERP bridge tables are not available.', 503);
        }

        return $this->jsonSuccess(array(
            'company_id' => $companyId,
            'integration_requests' => $erpBridge->listPendingFinanceIntegrationRequests($companyId),
            'erp_requests' => $erpBridge->listPendingErpFinanceRequests($companyId),
        ), 'Pending ERP finance requests loaded.');
    }

    public function sync()
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'erp_requests_sync');
        if ($auth !== null) {
            return $auth;
        }

        $body = $this->readJsonBody();
        $companyId = (int) ($body['company_id'] ?? $body['brand_id'] ?? $this->request->getGet('company_id'));
        if ($companyId <= 0) {
            $companyId = 1;
        }

        $result = (new FinanceModuleErpBridgeService())->syncPendingFromErp($companyId, (int) ($body['user_id'] ?? 0));

        return $this->jsonSuccess($result, 'ERP requests synced into Finance.');
    }

    public function status()
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'erp_requests_status');
        if ($auth !== null) {
            return $auth;
        }

        $sourceModule = strtolower(trim((string) $this->request->getGet('source_module')));
        if ($sourceModule === '') {
            return $this->jsonError('source_module is required.', 422);
        }

        $companyId = (int) $this->request->getGet('company_id');
        if ($companyId <= 0) {
            $companyId = (int) $this->request->getGet('brand_id');
        }
        if ($companyId <= 0) {
            $companyId = 1;
        }

        $query = array(
            'request_no' => (string) $this->request->getGet('request_no'),
            'callback_reference' => (string) $this->request->getGet('callback_reference'),
            'handoff_id' => (int) $this->request->getGet('handoff_id'),
            'reference_type' => (string) $this->request->getGet('reference_type'),
        );

        $data = (new FinanceModuleErpBridgeService())->getBridgeStatus($companyId, $sourceModule, $query);
        if (empty($data['found'])) {
            return $this->jsonSuccess($data, 'No ERP finance request found for the given reference.');
        }

        return $this->jsonSuccess($data, 'ERP finance request status loaded.');
    }
}
