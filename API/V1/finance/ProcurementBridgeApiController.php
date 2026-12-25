<?php

namespace APIs\V1\finance;

use App\Services\finance\FinanceProcurementBridgeService;

/**
 * Procurement ERP bridge — finance approval handoff.
 * POST api/v1/finance/procurement/bridge/handoff
 * GET  api/v1/finance/procurement/bridge/status
 */
class ProcurementBridgeApiController extends FinanceApiBaseController
{
    /** @var FinanceProcurementBridgeService */
    protected $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = new FinanceProcurementBridgeService();
    }

    public function handoff()
    {
        $body = $this->readJsonBody();
        $idempotencyKey = $this->idempotencyKeyFromRequest($body);
        $handoffNo = '';
        if (!empty($body['payload']['handoff_no'])) {
            $handoffNo = (string) $body['payload']['handoff_no'];
        } elseif (!empty($body['payload']['request_no'])) {
            $handoffNo = (string) $body['payload']['request_no'];
        }

        $auth = $this->requireApiTokenIfConfigured('procurement', 'procurement_finance_approval');
        if ($auth !== null) {
            $this->logApiRequest('procurement.bridge.handoff', 'unauthorized', 401, 'Unauthorized.', $body, array('success' => false), 0, 'procurement', $idempotencyKey, $handoffNo);
            return $auth;
        }

        if (empty($body)) {
            return $this->jsonError('JSON body is required.', 422);
        }

        $financeCompanyId = $this->resolveFinanceCompanyId(isset($body['payload']) && is_array($body['payload']) ? $body['payload'] : $body);
        if ($financeCompanyId <= 0 && isset($body['payload']['brand_id'])) {
            $financeCompanyId = (int) $body['payload']['brand_id'];
        }
        if ($financeCompanyId <= 0) {
            $financeCompanyId = 1;
        }

        try {
            $data = $this->service->receiveHandoff($financeCompanyId, 0, $body);
            $message = !empty($data['duplicate'])
                ? 'Procurement finance handoff already received.'
                : 'Procurement finance handoff received by Finance.';

            $this->logApiRequest(
                'procurement.bridge.handoff',
                !empty($data['duplicate']) ? 'duplicate' : 'accepted',
                200,
                $message,
                $body,
                array('success' => true, 'data' => $data),
                $financeCompanyId,
                'procurement',
                $idempotencyKey,
                $handoffNo
            );

            return $this->jsonSuccess($data, $message);
        } catch (\Throwable $e) {
            $this->logApiRequest('procurement.bridge.handoff', 'failed', 422, $e->getMessage(), $body, array('success' => false), $financeCompanyId, 'procurement', $idempotencyKey, $handoffNo);
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function status()
    {
        $auth = $this->requireApiTokenIfConfigured('procurement', 'procurement_finance_approval_status');
        if ($auth !== null) {
            return $auth;
        }

        $companyId = (int) $this->request->getGet('company_id');
        if ($companyId <= 0 && (int) $this->request->getGet('brand_id') > 0) {
            $companyId = (int) $this->request->getGet('brand_id');
        }
        if ($companyId <= 0) {
            $companyId = 1;
        }

        $query = array(
            'handoff_id' => (int) $this->request->getGet('handoff_id'),
            'request_no' => (string) $this->request->getGet('request_no'),
        );

        try {
            $data = $this->service->getHandoffStatus($companyId, $query);
            if (empty($data['found'])) {
                return $this->jsonSuccess($data, 'No procurement finance handoff found for the given reference.');
            }
            return $this->jsonSuccess($data, 'Procurement finance handoff status loaded.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }
}
