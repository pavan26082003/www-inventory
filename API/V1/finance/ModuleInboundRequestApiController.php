<?php

namespace APIs\V1\finance;

use App\Services\finance\FinanceModuleInboundApiService;

/**
 * ModuleInboundRequestApiController
 *
 * Base controller for module -> Finance API requests.
 * External contract is ERP Universal Request Format.
 * Prefer canonical bridge: POST /APIs/V1/erp/requests.php.
 */
abstract class ModuleInboundRequestApiController extends FinanceApiBaseController
{
    /** @var FinanceModuleInboundApiService */
    protected $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = new FinanceModuleInboundApiService();
    }

    abstract protected function moduleKey();

    public function create()
    {
        $moduleKey = $this->moduleKey();
        $body = $this->readJsonBody();
        $sourceModule = $this->sourceModuleFromUniversal($body, $moduleKey);
        $eventKey = $this->requestKeyFromUniversal($body, $moduleKey . '.finance.requested');
        $idempotencyKey = $this->idempotencyKeyFromRequest($body);
        $erpRequestNo = $this->universalRequestNo($body);

        $auth = $this->requireApiTokenIfConfigured($sourceModule, $eventKey);
        if ($auth !== null) {
            $this->logApiRequest($moduleKey . '.request.universal', 'unauthorized', 401, 'Unauthorized.', $body, array('success' => false), 0, $sourceModule, $idempotencyKey, $erpRequestNo);
            return $auth;
        }

        if (empty($body)) {
            return $this->jsonError('JSON body is required.', 422);
        }

        $validation = $this->validateUniversalRequestEnvelope($body, 'finance');
        if ($validation !== '') {
            return $this->jsonError($validation, 422, array('expected_schema_version' => 'erp.universal.request.v1'));
        }

        $financeCompanyId = $this->resolveFinanceCompanyId($body);
        if ($financeCompanyId <= 0) {
            return $this->jsonError('Finance company could not be resolved from tenant.company_id.', 422);
        }

        $legacyPayload = $this->legacyModulePayloadFromUniversal($body);

        try {
            $companyCode = $this->resolveCompanyCode($body, $financeCompanyId);
            $data = $this->service->receiveRequest($moduleKey, $financeCompanyId, $companyCode, $legacyPayload);
            $data['erp_request_no'] = $erpRequestNo;
            $data['correlation_id'] = $this->universalCorrelationId($body);
            $data['universal_format'] = true;

            $message = !empty($data['duplicate'])
                ? ucfirst($moduleKey) . ' universal request already received.'
                : ucfirst($moduleKey) . ' universal request received by Finance.';

            $this->logApiRequest($moduleKey . '.request.universal', !empty($data['duplicate']) ? 'duplicate' : 'accepted', 200, $message, $body, array('success' => true, 'data' => $data), $financeCompanyId, $sourceModule, $idempotencyKey, $erpRequestNo);

            return $this->jsonSuccess($data, $message);
        } catch (\Throwable $e) {
            $this->logApiRequest($moduleKey . '.request.universal', 'failed', 422, $e->getMessage(), $body, array('success' => false), $financeCompanyId, $sourceModule, $idempotencyKey, $erpRequestNo);
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function status()
    {
        $moduleKey = $this->moduleKey();
        $auth = $this->requireApiTokenIfConfigured($moduleKey, $moduleKey . '_request_status');
        if ($auth !== null) {
            return $auth;
        }

        $erpRequestNo = trim((string) ($this->request->getGet('erp_request_no') ?: $this->request->getGet('request_no')));
        if ($erpRequestNo === '') {
            return $this->jsonError('erp_request_no is required.', 422);
        }

        $query = array(
            'request_no' => $erpRequestNo,
            'callback_reference' => $erpRequestNo,
        );

        $companyId = (int) ($this->request->getGet('company_id') ?: $this->request->getGet('brand_id'));
        if ($companyId <= 0) {
            $companyId = 1;
        }

        try {
            $data = $this->service->getRequestStatus($moduleKey, $companyId, $query);
            if (empty($data['found'])) {
                return $this->jsonSuccess($data, 'No ' . $moduleKey . ' request found for this erp_request_no.');
            }
            return $this->jsonSuccess($data, ucfirst($moduleKey) . ' request status loaded.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function moduleInfo()
    {
        try {
            $config = $this->service->getModuleConfig($this->moduleKey());
            return $this->jsonSuccess(array(
                'source_module' => $this->moduleKey(),
                'label' => $config['label'],
                'request_types' => array_keys($config['request_types']),
                'payment_request_types' => $config['payment_request_types'],
                'external_contract' => 'erp.universal.request.v1',
                'canonical_endpoint' => 'POST /APIs/V1/erp/requests.php',
            ), 'Module API contract loaded.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    protected function legacyModulePayloadFromUniversal(array $body)
    {
        $identity = isset($body['identity']) && is_array($body['identity']) ? $body['identity'] : array();
        $routing = isset($body['routing']) && is_array($body['routing']) ? $body['routing'] : array();
        $tenant = isset($body['tenant']) && is_array($body['tenant']) ? $body['tenant'] : array();
        $source = isset($body['module_references']['source']) && is_array($body['module_references']['source']) ? $body['module_references']['source'] : array();
        $amount = isset($body['amount_summary']) && is_array($body['amount_summary']) ? $body['amount_summary'] : array();

        return array(
            'request_type' => (string) ($routing['request_type'] ?? 'module_request'),
            'request_no' => (string) ($identity['erp_request_no'] ?? ''),
            'erp_request_no' => (string) ($identity['erp_request_no'] ?? ''),
            'correlation_id' => (string) ($identity['correlation_id'] ?? ''),
            'source_module' => (string) ($routing['source_module'] ?? ''),
            'target_module' => (string) ($routing['target_module'] ?? 'finance'),
            'company_id' => isset($tenant['company_id']) ? (int) $tenant['company_id'] : 1,
            'brand_id' => isset($tenant['brand_id']) ? (int) $tenant['brand_id'] : null,
            'branch_id' => isset($tenant['branch_id']) ? (int) $tenant['branch_id'] : null,
            'reference_type' => (string) ($source['reference_type'] ?? ''),
            'reference_id' => $source['reference_id'] ?? null,
            'reference_no' => (string) ($source['reference_no'] ?? ''),
            'amount' => isset($amount['total_amount']) ? (float) $amount['total_amount'] : 0,
            'total_amount' => isset($amount['total_amount']) ? (float) $amount['total_amount'] : 0,
            'currency' => (string) ($amount['currency'] ?? 'INR'),
            'items' => isset($body['items']) && is_array($body['items']) ? $body['items'] : array(),
            'documents' => isset($body['documents']) && is_array($body['documents']) ? $body['documents'] : array(),
            'attachments' => isset($body['attachments']) && is_array($body['attachments']) ? $body['attachments'] : array(),
            'payload' => $body,
            'universal_request' => $body,
        );
    }
}
