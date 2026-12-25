<?php

namespace APIs\V1\finance;

use CodeIgniter\Controller;
use Config\Finance_Database;

/**
 * FinanceApiBaseController
 *
 * Shared base for external Finance API V1 controllers.
 * Controllers live in: www/APIs/V1/finance/
 *
 * PHP 7.4.33 compatible.
 */
class FinanceApiBaseController extends Controller
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    /** @var array|null */
    protected $authClient = null;

    protected $clientTable = 'finance_api_clients';
    protected $logTable = 'finance_api_request_logs';

    public function __construct()
    {
        $this->db = Finance_Database::ci();
    }

    protected function readJsonBody()
    {
        $json = $this->request->getJSON(true);
        if (is_array($json)) {
            return $json;
        }
        $post = $this->request->getPost();
        return is_array($post) ? $post : array();
    }

    protected function jsonSuccess(array $data, $message = 'Success.')
    {
        return $this->response->setStatusCode(200)->setJSON(array(
            'success' => true,
            'message' => (string) $message,
            'data' => $data,
        ));
    }

    protected function jsonError($message, $statusCode = 400, array $data = array())
    {
        return $this->response->setStatusCode((int) $statusCode)->setJSON(array(
            'success' => false,
            'message' => (string) $message,
            'data' => $data,
        ));
    }

    protected function resolveFinanceCompanyId(array $body)
    {
        if (isset($body['tenant']) && is_array($body['tenant']) && isset($body['tenant']['company_id'])) {
            $body['company_id'] = $body['tenant']['company_id'];
        }
        $raw = isset($body['company_id']) ? trim((string) $body['company_id']) : '';
        if ($raw === '') {
            return 0;
        }

        if (ctype_digit($raw)) {
            $id = (int) $raw;
            if ($id <= 0) {
                return 0;
            }
            if ($this->tableExists('finance_companies')) {
                $row = $this->db->table('finance_companies')->where('id', $id)->get()->getRowArray();
                return $row ? (int) $row['id'] : $id;
            }
            return $id;
        }

        if (!$this->tableExists('finance_companies')) {
            return 0;
        }

        $row = $this->db->table('finance_companies')
            ->where('company_code', $raw)
            ->get()
            ->getRowArray();

        return $row ? (int) $row['id'] : 0;
    }

    protected function resolveCompanyCode(array $body, $financeCompanyId)
    {
        if (!empty($body['company_id']) && !ctype_digit((string) $body['company_id'])) {
            return strtoupper(trim((string) $body['company_id']));
        }

        if ($financeCompanyId > 0 && $this->tableExists('finance_companies')) {
            $row = $this->db->table('finance_companies')->select('company_code')->where('id', (int) $financeCompanyId)->get()->getRowArray();
            if ($row && !empty($row['company_code'])) {
                return strtoupper(trim((string) $row['company_code']));
            }
        }

        return '';
    }

    protected function idempotencyKeyFromRequest(array $body = array())
    {
        $key = trim((string) $this->request->getHeaderLine('Idempotency-Key'));
        if ($key === '') {
            $key = trim((string) $this->request->getHeaderLine('X-Idempotency-Key'));
        }
        if ($key === '' && isset($body['identity']) && is_array($body['identity']) && isset($body['identity']['idempotency_key'])) {
            $key = trim((string) $body['identity']['idempotency_key']);
        }
        if ($key === '' && isset($body['idempotency_key'])) {
            $key = trim((string) $body['idempotency_key']);
        }
        return substr($key, 0, 191);
    }

    protected function requireApiTokenIfConfigured($sourceModule = '', $eventType = '')
    {
        $configured = (string) (getenv('FINANCE_API_TOKEN') ?: getenv('finance.apiToken') ?: '');
        $token = $this->tokenFromRequest();
        $requireAuth = $this->mustRequireApiAuth();

        if ($configured !== '') {
            if ($token === '' || !hash_equals($configured, $token)) {
                return $this->jsonError('Unauthorized finance API request.', 401, array('security' => 'env_token'));
            }
            return null;
        }

        if ($this->tableExists($this->clientTable)) {
            $activeClients = (int) $this->db->table($this->clientTable)->where('status', 'active')->countAllResults();
            if ($activeClients > 0 || $requireAuth) {
                if ($token === '') {
                    return $this->jsonError('Finance API key is required.', 401, array(
                        'required_header' => 'X-Finance-Api-Key',
                        'security' => $requireAuth ? 'production_required' : 'client_table',
                    ));
                }
                $client = $this->findApiClient($token, $sourceModule);
                if (!$client) {
                    return $this->jsonError('Invalid Finance API key.', 401);
                }
                if (!$this->clientCanSendEvent($client, $eventType)) {
                    return $this->jsonError('This Finance API client is not allowed to send event type: ' . (string) $eventType, 403);
                }
                $this->authClient = $client;
                $this->touchApiClient((int) $client['id']);
                return null;
            }
        }

        if ($requireAuth) {
            return $this->jsonError(
                'Finance API authentication is required in production. Set FINANCE_API_TOKEN or create active finance_api_clients.',
                401,
                array('security' => 'production_required')
            );
        }

        return null;
    }

    protected function mustRequireApiAuth(): bool
    {
        $flag = strtolower(trim((string) (getenv('FINANCE_API_REQUIRE_AUTH') ?: getenv('finance.apiRequireAuth') ?: '')));
        if (in_array($flag, array('1', 'true', 'yes', 'on', 'required'), true)) {
            return true;
        }

        $env = defined('ENVIRONMENT') ? strtolower((string) ENVIRONMENT) : '';
        return in_array($env, array('production', 'prod'), true);
    }

    protected function tokenFromRequest()
    {
        $token = '';
        $auth = (string) $this->request->getHeaderLine('Authorization');
        if (preg_match('/Bearer\s+(.+)/i', $auth, $m)) {
            $token = trim((string) $m[1]);
        }
        if ($token === '') {
            $token = trim((string) $this->request->getHeaderLine('X-Finance-Api-Key'));
        }
        return $token;
    }

    protected function findApiClient($token, $sourceModule = '')
    {
        $hash = hash('sha256', (string) $token);
        $rows = $this->db->table($this->clientTable)
            ->where('api_key_hash', $hash)
            ->where('status', 'active')
            ->get()
            ->getResultArray();

        $sourceModule = strtolower(trim((string) $sourceModule));
        foreach ($rows as $row) {
            $module = strtolower(trim((string) ($row['source_module'] ?? '')));
            if ($sourceModule === '' || $module === $sourceModule || $module === '*' || $module === 'all') {
                return $row;
            }
        }
        return null;
    }

    protected function clientCanSendEvent(array $client, $eventType)
    {
        $eventType = strtolower(trim((string) $eventType));
        if ($eventType === '') {
            return true;
        }
        $json = isset($client['allowed_events_json']) ? (string) $client['allowed_events_json'] : '';
        if ($json === '') {
            return true;
        }
        $events = json_decode($json, true);
        if (!is_array($events) || empty($events)) {
            return true;
        }
        $events = array_map('strtolower', array_map('strval', $events));
        return in_array('*', $events, true) || in_array($eventType, $events, true);
    }

    protected function touchApiClient($id)
    {
        try {
            $this->db->table($this->clientTable)->where('id', (int) $id)->update(array('last_used_at' => date('Y-m-d H:i:s')));
        } catch (\Throwable $e) {
            // Best effort only.
        }
    }

    protected function logApiRequest($endpoint, $status, $httpStatus, $message, array $requestPayload, array $responsePayload, $companyId, $sourceModule, $idempotencyKey, $requestRef)
    {
        if (!$this->tableExists($this->logTable)) {
            return;
        }

        try {
            $this->db->table($this->logTable)->insert(array(
                'company_id' => (int) ($companyId > 0 ? $companyId : 1),
                'source_module' => $sourceModule !== '' ? strtolower((string) $sourceModule) : null,
                'endpoint' => (string) $endpoint,
                'method' => (string) $this->request->getMethod(true),
                'request_ref' => $requestRef !== '' ? (string) $requestRef : null,
                'idempotency_key' => $idempotencyKey !== '' ? (string) $idempotencyKey : null,
                'request_hash' => hash('sha256', json_encode($requestPayload)),
                'status' => (string) $status,
                'http_status' => (int) $httpStatus,
                'message' => (string) $message,
                'request_payload_json' => json_encode($this->maskSensitivePayload($requestPayload)),
                'response_payload_json' => json_encode($responsePayload),
                'ip_address' => (string) $this->request->getIPAddress(),
                'user_agent' => substr((string) $this->request->getUserAgent(), 0, 255),
                'created_at' => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) {
            // Best effort only.
        }
    }

    protected function maskSensitivePayload(array $payload)
    {
        foreach (array('api_key', 'token', 'password', 'secret', 'account_no', 'account_no_masked') as $key) {
            if (isset($payload[$key])) {
                $payload[$key] = '***';
            }
        }
        return $payload;
    }

    protected function tableExists($table)
    {
        try {
            return $this->db->tableExists($table);
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function isUniversalRequestEnvelope(array $body)
    {
        return isset($body['schema_version'])
            && (string) $body['schema_version'] === 'erp.universal.request.v1'
            && isset($body['identity']) && is_array($body['identity'])
            && isset($body['routing']) && is_array($body['routing']);
    }

    protected function isUniversalResponseEnvelope(array $body)
    {
        return isset($body['schema_version'])
            && (string) $body['schema_version'] === 'erp.universal.response.v1'
            && isset($body['identity']) && is_array($body['identity'])
            && isset($body['routing']) && is_array($body['routing']);
    }

    protected function validateUniversalRequestEnvelope(array $body, $expectedTargetModule = 'finance')
    {
        if (!$this->isUniversalRequestEnvelope($body)) {
            return 'ERP Universal Request envelope is required. Expected schema_version erp.universal.request.v1.';
        }

        $requiredSections = array('identity', 'routing', 'module_references', 'tenant', 'status');
        foreach ($requiredSections as $section) {
            if (!isset($body[$section]) || !is_array($body[$section])) {
                return $section . ' section is required.';
            }
        }

        foreach (array('erp_request_no', 'correlation_id') as $field) {
            if (empty($body['identity'][$field])) {
                return 'identity.' . $field . ' is required.';
            }
        }

        foreach (array('source_module', 'target_module', 'request_key', 'request_type') as $field) {
            if (empty($body['routing'][$field])) {
                return 'routing.' . $field . ' is required.';
            }
        }

        if ($expectedTargetModule !== '') {
            $target = strtolower(trim((string) $body['routing']['target_module']));
            if ($target !== strtolower((string) $expectedTargetModule)) {
                return 'routing.target_module must be ' . $expectedTargetModule . '.';
            }
        }

        if (empty($body['module_references']['source']) || !is_array($body['module_references']['source'])) {
            return 'module_references.source is required.';
        }
        foreach (array('module', 'reference_type', 'reference_id', 'reference_no') as $field) {
            if (!array_key_exists($field, $body['module_references']['source'])) {
                return 'module_references.source.' . $field . ' is required.';
            }
        }

        if (!isset($body['tenant']['company_id']) || (int) $body['tenant']['company_id'] <= 0) {
            return 'tenant.company_id is required.';
        }

        $allowed = array(
            'request_status' => array('draft', 'submitted', 'pending', 'accepted', 'approved', 'rejected', 'processing', 'completed', 'failed', 'cancelled', 'closed'),
            'approval_status' => array('not_required', 'pending', 'approved', 'rejected', 'returned', 'cancelled'),
            'fulfillment_status' => array('not_started', 'pending', 'in_progress', 'partially_completed', 'completed', 'failed', 'cancelled'),
            'payment_status' => array('not_required', 'pending', 'ready', 'sent_to_bank', 'processing', 'paid', 'rejected', 'failed', 'cancelled'),
            'document_status' => array('not_required', 'pending', 'attached', 'verified', 'rejected', 'expired', 'archived'),
            'attachment_status' => array('not_required', 'pending', 'attached', 'verified', 'rejected', 'archived'),
        );
        foreach ($allowed as $field => $values) {
            if (isset($body['status'][$field])) {
                $value = strtolower(trim((string) $body['status'][$field]));
                if (!in_array($value, $values, true)) {
                    return 'status.' . $field . ' has invalid value: ' . $value;
                }
            }
        }

        if (isset($body['documents']) && !is_array($body['documents'])) {
            return 'documents must be an array.';
        }
        if (isset($body['attachments']) && !is_array($body['attachments'])) {
            return 'attachments must be an array.';
        }

        return '';
    }

    protected function universalRequestNo(array $body)
    {
        return isset($body['identity']['erp_request_no']) ? (string) $body['identity']['erp_request_no'] : (isset($body['request_no']) ? (string) $body['request_no'] : '');
    }

    protected function universalCorrelationId(array $body)
    {
        return isset($body['identity']['correlation_id']) ? (string) $body['identity']['correlation_id'] : '';
    }

    protected function sourceModuleFromUniversal(array $body, $fallback = '')
    {
        if (isset($body['routing']['source_module'])) {
            return strtolower(trim((string) $body['routing']['source_module']));
        }
        if (isset($body['source_module'])) {
            return strtolower(trim((string) $body['source_module']));
        }
        return strtolower(trim((string) $fallback));
    }

    protected function requestKeyFromUniversal(array $body, $fallback = '')
    {
        if (isset($body['routing']['request_key'])) {
            return strtolower(trim((string) $body['routing']['request_key']));
        }
        if (isset($body['request_key'])) {
            return strtolower(trim((string) $body['request_key']));
        }
        return strtolower(trim((string) $fallback));
    }

    protected function legacyPayrollPayloadFromUniversal(array $body)
    {
        $identity = isset($body['identity']) && is_array($body['identity']) ? $body['identity'] : array();
        $tenant = isset($body['tenant']) && is_array($body['tenant']) ? $body['tenant'] : array();
        $payroll = isset($body['payroll']) && is_array($body['payroll']) ? $body['payroll'] : array();
        $amount = isset($body['amount_summary']) && is_array($body['amount_summary']) ? $body['amount_summary'] : array();
        $source = isset($body['module_references']['source']) && is_array($body['module_references']['source']) ? $body['module_references']['source'] : array();
        $callback = isset($body['callback']) && is_array($body['callback']) ? $body['callback'] : array();

        $erpRequestNo = (string) ($identity['erp_request_no'] ?? '');
        $payrollRunId = isset($payroll['payroll_run_id']) ? (int) $payroll['payroll_run_id'] : (int) ($source['reference_id'] ?? 0);
        $payrollRunNo = (string) ($payroll['payroll_no'] ?? $source['reference_no'] ?? '');
        $payrollMonth = (string) ($payroll['payroll_month'] ?? '');
        $periodEnd = (string) ($payroll['payroll_period_end'] ?? '');
        if ($periodEnd === '' && $payrollMonth !== '') {
            $periodEnd = $payrollMonth . '-' . date('t', strtotime($payrollMonth . '-01'));
        }

        return array(
            'request_type' => 'payroll_payment_request',
            'request_no' => $erpRequestNo,
            'source_module' => 'hrms',
            'target_module' => 'finance',
            'company_id' => isset($tenant['company_id']) ? (int) $tenant['company_id'] : 1,
            'brand_id' => isset($tenant['brand_id']) ? (int) $tenant['brand_id'] : null,
            'branch_id' => isset($tenant['branch_id']) ? (int) $tenant['branch_id'] : null,
            'erp_request_no' => $erpRequestNo,
            'correlation_id' => (string) ($identity['correlation_id'] ?? ''),
            'universal_request' => $body,
            'payroll_run' => array(
                'payroll_run_id' => $payrollRunId,
                'payroll_run_no' => $payrollRunNo,
                'payroll_month' => $payrollMonth,
                'cycle_end_date' => $periodEnd,
                'config_snapshot_id' => (string) ($body['payroll_config']['config_snapshot_id'] ?? ''),
                'prepared_by' => isset($body['actor']['requested_by_user_id']) ? (int) $body['actor']['requested_by_user_id'] : 0,
            ),
            'payroll_summary' => array(
                'employee_count' => isset($payroll['employee_count']) ? (int) $payroll['employee_count'] : 0,
                'gross_salary_total' => isset($payroll['gross_salary']) ? (float) $payroll['gross_salary'] : 0,
                'net_payable_total' => isset($amount['total_amount']) ? (float) $amount['total_amount'] : (float) ($payroll['net_payable'] ?? 0),
                'company_payroll_cost_total' => isset($payroll['company_payroll_cost_total']) ? (float) $payroll['company_payroll_cost_total'] : (float) ($amount['total_amount'] ?? 0),
                'currency' => (string) ($amount['currency'] ?? 'INR'),
            ),
            'statutory_summary' => isset($payroll['statutory_summary']) && is_array($payroll['statutory_summary']) ? $payroll['statutory_summary'] : array(),
            'accounting_instruction' => isset($payroll['accounting_instruction']) && is_array($payroll['accounting_instruction']) ? $payroll['accounting_instruction'] : array(
                'posting_required' => true,
                'posting_type' => 'payroll_accrual_and_payment',
            ),
            'callback' => array(
                'callback_reference' => $erpRequestNo,
                'callback_url' => (string) ($callback['callback_url'] ?? ''),
                'callback_module' => 'hrms',
            ),
        );
    }

}
