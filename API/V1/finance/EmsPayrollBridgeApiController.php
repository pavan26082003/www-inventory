<?php

namespace APIs\V1\finance;

use App\Services\finance\FinanceEmsBridgeService;

/**
 * EMS → Finance payroll handoff API.
 * POST api/v1/finance/ems/payroll/handoff
 * GET  api/v1/finance/ems/payroll/status
 */
class EmsPayrollBridgeApiController extends FinanceApiBaseController
{
    /** @var FinanceEmsBridgeService */
    protected $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = new FinanceEmsBridgeService();
    }

    public function handoff()
    {
        $body = $this->readJsonBody();
        $sourceModule = isset($body['source_module']) ? strtolower(trim((string) $body['source_module'])) : 'ems';
        $idempotencyKey = $this->idempotencyKeyFromRequest($body);
        $requestNo = isset($body['request_no']) ? (string) $body['request_no'] : '';

        $auth = $this->requireApiTokenIfConfigured($sourceModule, 'ems_payroll_handoff');
        if ($auth !== null) {
            $this->logApiRequest('ems.payroll-handoff', 'unauthorized', 401, 'Unauthorized.', $body, array('success' => false), 0, $sourceModule, $idempotencyKey, $requestNo);
            return $auth;
        }

        if (empty($body)) {
            return $this->jsonError('JSON body is required.', 422);
        }

        $financeCompanyId = $this->resolveFinanceCompanyId($body);
        if ($financeCompanyId <= 0) {
            return $this->jsonError('Finance company could not be resolved from company_id.', 422);
        }

        try {
            $companyCode = $this->resolveCompanyCode($body, $financeCompanyId);
            $data = $this->service->handoffPayrollRun($financeCompanyId, $companyCode, $body);
            $this->logApiRequest('ems.payroll-handoff', 'accepted', 200, $data['message'], $body, array('success' => true, 'data' => $data), $financeCompanyId, $sourceModule, $idempotencyKey, $requestNo);
            return $this->jsonSuccess($data, (string) $data['message']);
        } catch (\Throwable $e) {
            $this->logApiRequest('ems.payroll-handoff', 'failed', 422, $e->getMessage(), $body, array('success' => false), $financeCompanyId, $sourceModule, $idempotencyKey, $requestNo);
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function status()
    {
        $auth = $this->requireApiTokenIfConfigured('ems', 'ems_payroll_handoff');
        if ($auth !== null) {
            return $auth;
        }

        $companyId = (int) $this->request->getGet('company_id');
        if ($companyId <= 0) {
            $companyCode = trim((string) $this->request->getGet('company_code'));
            if ($companyCode !== '') {
                $companyId = $this->resolveFinanceCompanyId(array('company_id' => $companyCode));
            }
        }
        if ($companyId <= 0) {
            $companyId = 1;
        }

        try {
            $data = $this->service->getHandoffStatus($companyId, array(
                'request_no' => (string) $this->request->getGet('request_no'),
                'callback_reference' => (string) $this->request->getGet('callback_reference'),
            ));
            return $this->jsonSuccess($data, 'EMS payroll handoff status loaded.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function postDisbursement($id = 0)
    {
        $auth = $this->requireApiTokenIfConfigured('ems', 'ems_payroll_handoff');
        if ($auth !== null) {
            return $auth;
        }

        $body = $this->readJsonBody();
        $companyId = (int) ($body['company_id'] ?? $this->request->getGet('company_id'));
        if ($companyId <= 0) {
            $companyId = 1;
        }

        $disbursementId = (int) $id;
        if ($disbursementId <= 0) {
            $disbursementId = (int) ($body['disbursement_id'] ?? 0);
        }

        try {
            $data = $this->service->pushDisbursementToGl($companyId, (int) ($body['user_id'] ?? 0), $disbursementId);
            return $this->jsonSuccess($data, (string) ($data['message'] ?? 'Disbursement GL posting processed.'));
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }
}
