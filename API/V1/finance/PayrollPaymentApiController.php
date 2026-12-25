<?php

namespace APIs\V1\finance;

use App\Services\finance\HrmsPayrollApiService;

/**
 * PayrollPaymentApiController
 *
 * Finance-side payroll receiver for HRMS requests.
 * External payload must be ERP Universal Request Format.
 * Canonical cross-module source should be /APIs/V1/erp/requests.php;
 * this controller mirrors a universal payroll request into Finance when routed here.
 *
 * POST api/v1/finance/payroll/payment-request
 * GET  api/v1/finance/payroll/payment-request/status?erp_request_no=...
 */
class PayrollPaymentApiController extends FinanceApiBaseController
{
    /** @var HrmsPayrollApiService */
    protected $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = new HrmsPayrollApiService();
    }

    public function create()
    {
        $body = $this->readJsonBody();
        $sourceModule = $this->sourceModuleFromUniversal($body, 'hrms');
        $eventKey = $this->requestKeyFromUniversal($body, 'hrms.finance.payroll_payment.requested');
        $idempotencyKey = $this->idempotencyKeyFromRequest($body);
        $erpRequestNo = $this->universalRequestNo($body);

        $auth = $this->requireApiTokenIfConfigured($sourceModule, $eventKey);
        if ($auth !== null) {
            $this->logApiRequest('payroll.payment-request.universal', 'unauthorized', 401, 'Unauthorized.', $body, array('success' => false), 0, $sourceModule, $idempotencyKey, $erpRequestNo);
            return $auth;
        }

        if (empty($body)) {
            return $this->jsonError('JSON body is required.', 422);
        }

        $validation = $this->validateUniversalRequestEnvelope($body, 'finance');
        if ($validation !== '') {
            return $this->jsonError($validation, 422, array(
                'expected_schema_version' => 'erp.universal.request.v1',
                'expected_request_key' => 'hrms.finance.payroll_payment.requested',
            ));
        }

        if (strtolower((string) ($body['routing']['source_module'] ?? '')) !== 'hrms') {
            return $this->jsonError('routing.source_module must be hrms for payroll payment requests.', 422);
        }
        if ((string) ($body['routing']['request_key'] ?? '') !== 'hrms.finance.payroll_payment.requested') {
            return $this->jsonError('routing.request_key must be hrms.finance.payroll_payment.requested.', 422);
        }

        $financeCompanyId = $this->resolveFinanceCompanyId($body);
        if ($financeCompanyId <= 0) {
            return $this->jsonError('Finance company could not be resolved from tenant.company_id.', 422);
        }

        try {
            $companyCode = $this->resolveCompanyCode($body, $financeCompanyId);
            $legacyPayload = $this->legacyPayrollPayloadFromUniversal($body);
            $data = $this->service->receivePaymentRequest($financeCompanyId, $companyCode, $legacyPayload);
            $data['erp_request_no'] = $erpRequestNo;
            $data['correlation_id'] = $this->universalCorrelationId($body);
            $data['universal_format'] = true;

            $message = !empty($data['duplicate'])
                ? 'Universal payroll payment request already received by Finance.'
                : 'Universal payroll payment request received by Finance.';

            $this->logApiRequest('payroll.payment-request.universal', !empty($data['duplicate']) ? 'duplicate' : 'accepted', 200, $message, $body, array('success' => true, 'data' => $data), $financeCompanyId, $sourceModule, $idempotencyKey, $erpRequestNo);

            return $this->jsonSuccess($data, $message);
        } catch (\Throwable $e) {
            $this->logApiRequest('payroll.payment-request.universal', 'failed', 422, $e->getMessage(), $body, array('success' => false), $financeCompanyId, $sourceModule, $idempotencyKey, $erpRequestNo);
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function status()
    {
        $auth = $this->requireApiTokenIfConfigured('hrms', 'hrms.finance.payroll_payment.status');
        if ($auth !== null) {
            return $auth;
        }

        $erpRequestNo = trim((string) ($this->request->getGet('erp_request_no') ?: $this->request->getGet('request_no')));
        if ($erpRequestNo === '') {
            return $this->jsonError('erp_request_no is required.', 422);
        }

        $companyId = (int) ($this->request->getGet('company_id') ?: $this->request->getGet('brand_id'));
        if ($companyId <= 0) {
            $companyId = 1;
        }

        try {
            $data = $this->service->getPaymentStatus($companyId, array('request_no' => $erpRequestNo, 'callback_reference' => $erpRequestNo));
            if (empty($data['found'])) {
                return $this->jsonSuccess($data, 'No payroll payment request found for this erp_request_no.');
            }
            return $this->jsonSuccess($data, 'Payroll payment request status loaded.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }
}
