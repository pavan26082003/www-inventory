<?php

namespace APIs\V1\finance;

use App\Services\finance\HrmsPayrollApiService;

/**
 * PayrollConfigApiController
 *
 * Legacy config snapshot receiver retained for backward compatibility.
 * New HRMS -> Finance integration embeds payroll_config inside ERP Universal
 * Request Format and sends it through /APIs/V1/erp/requests.php.
 */
class PayrollConfigApiController extends FinanceApiBaseController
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
        $idempotencyKey = $this->idempotencyKeyFromRequest($body);
        $requestNo = $this->universalRequestNo($body);

        $auth = $this->requireApiTokenIfConfigured($sourceModule, 'hrms.finance.payroll_config.snapshot');
        if ($auth !== null) {
            $this->logApiRequest('payroll.config-snapshot', 'unauthorized', 401, 'Unauthorized.', $body, array('success' => false), 0, $sourceModule, $idempotencyKey, $requestNo);
            return $auth;
        }

        if (empty($body)) {
            return $this->jsonError('JSON body is required.', 422);
        }

        if ($this->isUniversalRequestEnvelope($body)) {
            $validation = $this->validateUniversalRequestEnvelope($body, 'finance');
            if ($validation !== '') {
                return $this->jsonError($validation, 422);
            }
            if (empty($body['payroll_config']) || !is_array($body['payroll_config'])) {
                return $this->jsonError('payroll_config section is required when using universal request format.', 422);
            }
            $payload = $body['payroll_config'];
        } else {
            return $this->jsonError('Payroll config must be sent as payroll_config inside ERP Universal Request Format. Direct legacy config payload is disabled for cross-module integration.', 422, array(
                'expected_schema_version' => 'erp.universal.request.v1',
                'canonical_endpoint' => 'POST /APIs/V1/erp/requests.php',
            ));
        }

        $financeCompanyId = $this->resolveFinanceCompanyId($body);
        if ($financeCompanyId <= 0) {
            return $this->jsonError('Finance company could not be resolved from tenant.company_id.', 422);
        }

        try {
            $companyCode = $this->resolveCompanyCode($body, $financeCompanyId);
            $data = $this->service->storeConfigSnapshot($financeCompanyId, $companyCode, $payload);
            $data['erp_request_no'] = $requestNo;
            $data['correlation_id'] = $this->universalCorrelationId($body);
            $message = !empty($data['duplicate']) ? 'Payroll configuration snapshot already exists.' : 'Payroll configuration snapshot stored.';

            $this->logApiRequest('payroll.config-snapshot.universal', !empty($data['duplicate']) ? 'duplicate' : 'accepted', 200, $message, $body, array('success' => true, 'data' => $data), $financeCompanyId, $sourceModule, $idempotencyKey, $requestNo);

            return $this->jsonSuccess($data, $message);
        } catch (\Throwable $e) {
            $this->logApiRequest('payroll.config-snapshot.universal', 'failed', 422, $e->getMessage(), $body, array('success' => false), $financeCompanyId, $sourceModule, $idempotencyKey, $requestNo);
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function show($configSnapshotId = null)
    {
        $auth = $this->requireApiTokenIfConfigured('hrms', 'payroll_config_snapshot');
        if ($auth !== null) {
            return $auth;
        }

        $configSnapshotId = trim((string) $configSnapshotId);
        if ($configSnapshotId === '') {
            return $this->jsonError('config_snapshot_id is required.', 422);
        }

        $companyId = (int) ($this->request->getGet('company_id') ?: $this->request->getGet('brand_id'));
        if ($companyId <= 0) {
            $companyId = 1;
        }

        try {
            $data = $this->service->getConfigSnapshot($companyId, $configSnapshotId);
            return $this->jsonSuccess($data, 'Payroll configuration snapshot loaded.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 404);
        }
    }
}
