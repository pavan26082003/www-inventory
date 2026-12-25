<?php

namespace APIs\V1\finance;

use App\Models\finance\FinancePostingRequestModel;
use App\Services\finance\FinancePostingRequestEngine;

/**
 * FinancePostingApiController
 *
 * JSON API receiver for standard Finance Event Contract.
 * Other modules POST here to create pending finance posting requests.
 *
 * PHP 7.4.33 compatible.
 */
class FinancePostingApiController extends FinanceApiBaseController
{
    /** @var FinancePostingRequestEngine */
    protected $engine;

    /** @var FinancePostingRequestModel */
    protected $model;

    public function __construct()
    {
        parent::__construct();
        $this->engine = new FinancePostingRequestEngine($this->db);
        $this->model = new FinancePostingRequestModel($this->db);
    }

    public function securityStatus()
    {
        $activeClients = 0;
        if ($this->tableExists($this->clientTable)) {
            $activeClients = (int) $this->db->table($this->clientTable)
                ->where('status', 'active')
                ->countAllResults();
        }

        return $this->jsonSuccess(array(
            'security' => $this->securityMode(),
            'env_token_configured' => (string) (getenv('FINANCE_API_TOKEN') ?: getenv('finance.apiToken') ?: '') !== '',
            'client_table_exists' => $this->tableExists($this->clientTable),
            'active_api_clients' => $activeClients,
            'log_table_exists' => $this->tableExists($this->logTable),
            'required_header' => 'X-Finance-Api-Key or Authorization: Bearer <token>',
        ), 'Finance API security status loaded.');
    }

    public function status()
    {
        $auth = $this->requireApiTokenIfConfigured();
        if ($auth !== null) {
            return $auth;
        }

        $companyId = $this->companyIdFromInput();
        $result = $this->engine->status($companyId);
        return !empty($result['success'])
            ? $this->jsonSuccess($result, (string) ($result['message'] ?? 'Status loaded.'))
            : $this->jsonError((string) ($result['message'] ?? 'Status failed.'), 500, $result);
    }

    public function index()
    {
        $auth = $this->requireApiTokenIfConfigured();
        if ($auth !== null) {
            return $auth;
        }

        $companyId = $this->companyIdFromInput();
        $filters = array(
            'status' => (string) $this->request->getGet('status'),
            'source_module' => (string) $this->request->getGet('source_module'),
            'event_type' => (string) $this->request->getGet('event_type'),
            'date_from' => (string) $this->request->getGet('date_from'),
            'date_to' => (string) $this->request->getGet('date_to'),
            'limit' => (int) ($this->request->getGet('limit') ?: 100),
        );

        $result = $this->engine->listRequests($companyId, $filters);
        if (empty($result['success'])) {
            return $this->jsonError((string) ($result['message'] ?? 'Unable to load posting requests.'), 500, $result);
        }

        $rows = isset($result['rows']) && is_array($result['rows']) ? $result['rows'] : array();
        return $this->jsonSuccess(array(
            'company_id' => $companyId,
            'count' => count($rows),
            'rows' => $rows,
        ), 'Finance posting requests loaded.');
    }

    public function show($id = null)
    {
        $auth = $this->requireApiTokenIfConfigured();
        if ($auth !== null) {
            return $auth;
        }

        $companyId = $this->companyIdFromInput();
        $row = $this->model->findById((int) $id);
        if (!$row || (int) $row['company_id'] !== $companyId) {
            return $this->jsonError('Finance posting request not found.', 404);
        }

        $payload = array();
        if (!empty($row['payload_json'])) {
            $decoded = json_decode((string) $row['payload_json'], true);
            $payload = is_array($decoded) ? $decoded : array();
        }

        return $this->jsonSuccess(array(
            'row' => $row,
            'payload' => $payload,
        ), 'Finance posting request loaded.');
    }

    public function create()
    {
        $body = $this->readJsonBody();
        $event = $this->extractEventPayload($body);
        $sourceModule = isset($event['source_module']) ? strtolower(trim((string) $event['source_module'])) : '';
        $companyId = $this->companyIdFromEvent($event, $body);
        $idempotencyKey = $this->idempotencyKeyFromRequest($body);
        $requestRef = isset($event['source_ref_no']) ? (string) $event['source_ref_no'] : '';

        $auth = $this->requireApiTokenIfConfigured($sourceModule, isset($event['event_type']) ? (string) $event['event_type'] : '');
        if ($auth !== null) {
            $this->logApiRequest('posting-requests.create', 'unauthorized', 401, 'Unauthorized finance API request.', $body, array('success' => false), $companyId, $sourceModule, $idempotencyKey, $requestRef);
            return $auth;
        }

        if (empty($body) || empty($event)) {
            $response = array('success' => false, 'message' => 'JSON body is required.');
            $this->logApiRequest('posting-requests.create', 'failed', 422, $response['message'], $body, $response, $companyId, $sourceModule, $idempotencyKey, $requestRef);
            return $this->jsonError($response['message'], 422);
        }

        if ($companyId <= 0) {
            return $this->jsonError('Finance company could not be resolved from company_id.', 422);
        }

        $event['company_id'] = $companyId;
        $event = $this->applyApiMetadata($event, $idempotencyKey);
        $validation = $this->validateEventPayload($event);
        if ($validation !== '') {
            $response = array('success' => false, 'message' => $validation);
            $this->logApiRequest('posting-requests.create', 'failed', 422, $validation, $event, $response, $companyId, $sourceModule, $idempotencyKey, $requestRef);
            return $this->jsonError($validation, 422);
        }

        $requestedBy = isset($event['requested_by']) && $event['requested_by'] !== '' ? (int) $event['requested_by'] : null;
        $result = $this->engine->importStandardFinanceEvent($event, $requestedBy);

        if (empty($result['success'])) {
            $message = (string) ($result['message'] ?? 'Finance posting request could not be created.');
            $this->logApiRequest('posting-requests.create', 'failed', 422, $message, $event, $result, $companyId, $sourceModule, $idempotencyKey, $requestRef);
            return $this->jsonError($message, 422, $result);
        }

        $data = array(
            'request_id' => isset($result['request_id']) ? (int) $result['request_id'] : null,
            'status' => isset($result['status']) ? (string) $result['status'] : null,
            'duplicate' => !empty($result['duplicate']),
            'sync_key' => isset($result['sync_key']) ? (string) $result['sync_key'] : (isset($event['sync_key']) ? (string) $event['sync_key'] : null),
            'idempotency_key' => $idempotencyKey !== '' ? $idempotencyKey : null,
            'row' => isset($result['row']) ? $result['row'] : null,
        );

        $message = (string) ($result['message'] ?? 'Finance posting request created.');
        $this->logApiRequest('posting-requests.create', !empty($result['duplicate']) ? 'duplicate' : 'accepted', 200, $message, $event, array('success' => true, 'data' => $data), $companyId, $sourceModule, $idempotencyKey, $requestRef);

        return $this->jsonSuccess($data, $message);
    }

    public function statusCheck()
    {
        $sourceModule = strtolower(trim((string) $this->request->getGet('source_module')));
        $eventType = strtolower(trim((string) $this->request->getGet('event_type')));
        $auth = $this->requireApiTokenIfConfigured($sourceModule, $eventType);
        if ($auth !== null) {
            return $auth;
        }

        $companyId = $this->companyIdFromInput();
        $syncKey = trim((string) $this->request->getGet('sync_key'));
        $sourceRefNo = trim((string) $this->request->getGet('source_ref_no'));
        $sourceId = trim((string) $this->request->getGet('source_id'));

        $row = null;
        if ($this->tableExists('finance_module_posting_requests')) {
            $builder = $this->db->table('finance_module_posting_requests')->where('company_id', $companyId);
            if ($sourceModule !== '') {
                $builder->where('source_module', $sourceModule);
            }
            if ($eventType !== '') {
                $builder->where('event_type', $eventType);
            }
            if ($syncKey !== '') {
                $builder->where('sync_key', $syncKey);
            } elseif ($sourceRefNo !== '') {
                $builder->where('source_ref_no', $sourceRefNo);
            } elseif ($sourceId !== '') {
                $builder->where('source_id', (int) $sourceId);
            } else {
                return $this->jsonError('Provide sync_key, source_ref_no, or source_id.', 422);
            }
            $row = $builder->orderBy('id', 'DESC')->get()->getRowArray();
        }

        if (!$row) {
            return $this->jsonSuccess(array('found' => false), 'No finance posting request found for this source reference.');
        }

        return $this->jsonSuccess(array(
            'found' => true,
            'request_id' => (int) $row['id'],
            'source_module' => (string) $row['source_module'],
            'source_ref_no' => (string) $row['source_ref_no'],
            'event_type' => (string) $row['event_type'],
            'status' => (string) $row['status'],
            'voucher_id' => !empty($row['voucher_id']) ? (int) $row['voucher_id'] : null,
            'voucher_no' => !empty($row['voucher_no']) ? (string) $row['voucher_no'] : null,
            'error_message' => !empty($row['error_message']) ? (string) $row['error_message'] : null,
            'updated_at' => !empty($row['updated_at']) ? (string) $row['updated_at'] : null,
        ), 'Finance posting request status loaded.');
    }

    public function logs()
    {
        $auth = $this->requireApiTokenIfConfigured();
        if ($auth !== null) {
            return $auth;
        }

        if (!$this->tableExists($this->logTable)) {
            return $this->jsonSuccess(array('count' => 0, 'rows' => array()), 'Finance API log table is not installed.');
        }

        $companyId = $this->companyIdFromInput();
        $limit = (int) ($this->request->getGet('limit') ?: 50);
        if ($limit <= 0 || $limit > 200) {
            $limit = 50;
        }

        $builder = $this->db->table($this->logTable)->where('company_id', $companyId);
        $sourceModule = strtolower(trim((string) $this->request->getGet('source_module')));
        $status = strtolower(trim((string) $this->request->getGet('status')));
        if ($sourceModule !== '') {
            $builder->where('source_module', $sourceModule);
        }
        if ($status !== '') {
            $builder->where('status', $status);
        }

        $rows = $builder->orderBy('id', 'DESC')->limit($limit)->get()->getResultArray();
        return $this->jsonSuccess(array('count' => count($rows), 'rows' => $rows), 'Finance API request logs loaded.');
    }

    public function approve($id = null)
    {
        $auth = $this->requireApiTokenIfConfigured();
        if ($auth !== null) {
            return $auth;
        }
        $companyId = $this->companyIdFromInput();
        $userId = $this->userIdFromInput();
        return $this->wrapEngineResult($this->engine->approveRequest($companyId, (int) $id, $userId));
    }

    public function reject($id = null)
    {
        $auth = $this->requireApiTokenIfConfigured();
        if ($auth !== null) {
            return $auth;
        }
        $body = $this->readJsonBody();
        $companyId = $this->companyIdFromInput($body);
        $userId = $this->userIdFromInput($body);
        $reason = isset($body['reason']) ? (string) $body['reason'] : 'Rejected through Finance API.';
        return $this->wrapEngineResult($this->engine->rejectRequest($companyId, (int) $id, $userId, $reason));
    }

    public function post($id = null)
    {
        $auth = $this->requireApiTokenIfConfigured();
        if ($auth !== null) {
            return $auth;
        }
        $companyId = $this->companyIdFromInput();
        $userId = $this->userIdFromInput();
        return $this->wrapEngineResult($this->engine->postRequest($companyId, (int) $id, $userId));
    }

    public function approveAndPost($id = null)
    {
        $auth = $this->requireApiTokenIfConfigured();
        if ($auth !== null) {
            return $auth;
        }
        $companyId = $this->companyIdFromInput();
        $userId = $this->userIdFromInput();
        return $this->wrapEngineResult($this->engine->approveAndPostRequest($companyId, (int) $id, $userId));
    }

    protected function wrapEngineResult(array $result)
    {
        return !empty($result['success'])
            ? $this->jsonSuccess($result, (string) ($result['message'] ?? 'Success.'))
            : $this->jsonError((string) ($result['message'] ?? 'Request failed.'), 422, $result);
    }

    protected function extractEventPayload(array $body)
    {
        if (isset($body['event']) && is_array($body['event'])) {
            return $body['event'];
        }
        if (isset($body['data']) && is_array($body['data']) && isset($body['data']['source_module'])) {
            return $body['data'];
        }
        return $body;
    }

    protected function applyApiMetadata(array $event, $idempotencyKey)
    {
        $sourceModule = isset($event['source_module']) ? strtolower(trim((string) $event['source_module'])) : '';
        $eventType = isset($event['event_type']) ? strtolower(trim((string) $event['event_type'])) : '';

        if ($idempotencyKey !== '' && empty($event['sync_key']) && $sourceModule !== '' && $eventType !== '') {
            $event['sync_key'] = $sourceModule . ':' . $eventType . ':' . $idempotencyKey;
        }

        if (!isset($event['payload']) || !is_array($event['payload'])) {
            $event['payload'] = array();
        }
        $event['payload']['api_received_at'] = date('Y-m-d H:i:s');
        $event['payload']['api_idempotency_key'] = $idempotencyKey !== '' ? $idempotencyKey : null;
        $event['payload']['api_client'] = $this->authClient && isset($this->authClient['client_name']) ? (string) $this->authClient['client_name'] : null;

        $event['api_source_url'] = (string) $this->request->getUri();
        $event['sync_hash'] = hash('sha256', json_encode($event));
        $event['last_synced_at'] = date('Y-m-d H:i:s');

        return $event;
    }

    protected function validateEventPayload(array $event)
    {
        $required = array('company_id', 'source_module', 'event_type', 'event_date');
        foreach ($required as $field) {
            if (!isset($event[$field]) || trim((string) $event[$field]) === '') {
                return $field . ' is required.';
            }
        }

        $total = isset($event['total_amount']) ? (float) $event['total_amount'] : 0.0;
        $amount = isset($event['amount']) ? (float) $event['amount'] : 0.0;
        $hasLines = isset($event['lines']) && is_array($event['lines']) && count($event['lines']) > 0;
        if ($total <= 0 && $amount <= 0 && !$hasLines) {
            return 'amount or total_amount must be greater than zero unless custom lines are supplied.';
        }

        return '';
    }

    protected function companyIdFromInput(array $body = null)
    {
        if ($body === null) {
            $body = $this->readJsonBody();
        }

        if (!empty($body['company_id']) || !empty($body['company_code'])) {
            $resolved = $this->resolveFinanceCompanyId(array(
                'company_id' => !empty($body['company_id']) ? $body['company_id'] : $body['company_code'],
            ));
            if ($resolved > 0) {
                return $resolved;
            }
        }

        $companyCode = trim((string) $this->request->getGet('company_code'));
        if ($companyCode !== '') {
            $resolved = $this->resolveFinanceCompanyId(array('company_id' => $companyCode));
            if ($resolved > 0) {
                return $resolved;
            }
        }

        $companyId = (int) $this->request->getGet('company_id');
        return $companyId > 0 ? $companyId : 1;
    }

    protected function companyIdFromEvent(array $event, array $body = array())
    {
        if (isset($event['company_id'])) {
            $resolved = $this->resolveFinanceCompanyId(array('company_id' => $event['company_id']));
            if ($resolved > 0) {
                return $resolved;
            }
        }
        return $this->companyIdFromInput($body);
    }

    protected function userIdFromInput(array $body = null)
    {
        if ($body === null) {
            $body = $this->readJsonBody();
        }
        $userId = isset($body['user_id']) ? (int) $body['user_id'] : (isset($body['requested_by']) ? (int) $body['requested_by'] : (int) $this->request->getGet('user_id'));
        return $userId > 0 ? $userId : null;
    }

    protected function securityMode()
    {
        $configured = (string) (getenv('FINANCE_API_TOKEN') ?: getenv('finance.apiToken') ?: '');
        if ($configured !== '') {
            return 'env_token_required';
        }
        if ($this->tableExists($this->clientTable)) {
            $activeClients = (int) $this->db->table($this->clientTable)->where('status', 'active')->countAllResults();
            if ($activeClients > 0) {
                return 'db_api_key_required';
            }
            return 'db_table_installed_no_active_clients';
        }
        return 'open_dev_mode_no_token_configured';
    }
}
