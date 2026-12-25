<?php

namespace APIs\V1\finance;

/**
 * FinanceResourceApiController
 *
 * Reusable API controller base for Finance sub-module data endpoints.
 * No API model is required; this controller uses the Finance DB connection
 * exposed by FinanceApiBaseController and a safe table/resource whitelist.
 *
 * Supports:
 * - GET    api/v1/finance/{module}/resources
 * - GET    api/v1/finance/{module}/{resource}
 * - GET    api/v1/finance/{module}/{resource}/{id}
 * - POST   api/v1/finance/{module}/{resource}
 * - PUT    api/v1/finance/{module}/{resource}/{id}
 * - POST   api/v1/finance/{module}/{resource}/{id}
 * - POST   api/v1/finance/{module}/{resource}/{id}/status
 * - GET    api/v1/finance/{module}/summary/{resource}
 *
 * Universal request envelopes are accepted for create/update where relevant.
 * The canonical module-to-module path remains /APIs/V1/erp as per ERP standard.
 * PHP 7.4.33 compatible.
 */
abstract class FinanceResourceApiController extends FinanceApiBaseController
{
    /** @var string */
    protected $moduleKey = 'finance';

    /** @var string */
    protected $moduleLabel = 'Finance';

    /** @var string */
    protected $defaultResource = '';

    /** @var array */
    protected $resources = array();

    /** @var array */
    protected $allowedRequestStatuses = array('draft', 'submitted', 'pending', 'accepted', 'approved', 'rejected', 'processing', 'completed', 'failed', 'cancelled', 'closed');
    protected $allowedApprovalStatuses = array('not_required', 'pending', 'approved', 'rejected', 'returned', 'cancelled');
    protected $allowedFulfillmentStatuses = array('not_started', 'pending', 'in_progress', 'partially_completed', 'completed', 'failed', 'cancelled');
    protected $allowedPaymentStatuses = array('not_required', 'pending', 'ready', 'sent_to_bank', 'processing', 'paid', 'rejected', 'failed', 'cancelled');
    protected $allowedDocumentStatuses = array('not_required', 'pending', 'attached', 'verified', 'rejected', 'expired', 'archived');
    protected $allowedAttachmentStatuses = array('not_required', 'pending', 'attached', 'verified', 'rejected', 'archived');

    public function resources()
    {
        $auth = $this->requireApiTokenIfConfigured('finance', $this->moduleKey . '.resources');
        if ($auth !== null) {
            return $auth;
        }

        $items = array();
        foreach ($this->resources as $key => $config) {
            $items[] = array(
                'resource' => $key,
                'label' => isset($config['label']) ? (string) $config['label'] : $key,
                'table' => isset($config['table']) ? (string) $config['table'] : '',
                'table_exists' => isset($config['table']) ? $this->tableExists((string) $config['table']) : false,
                'default' => $key === $this->defaultResource,
            );
        }

        return $this->jsonSuccess(array(
            'module_key' => $this->moduleKey,
            'module_label' => $this->moduleLabel,
            'default_resource' => $this->defaultResource,
            'resources' => $items,
            'contract' => array(
                'list' => 'GET api/v1/finance/' . $this->moduleKey . '/{resource}',
                'show' => 'GET api/v1/finance/' . $this->moduleKey . '/{resource}/{id}',
                'create' => 'POST api/v1/finance/' . $this->moduleKey . '/{resource}',
                'update' => 'PUT/POST api/v1/finance/' . $this->moduleKey . '/{resource}/{id}',
                'status' => 'POST api/v1/finance/' . $this->moduleKey . '/{resource}/{id}/status',
                'summary' => 'GET api/v1/finance/' . $this->moduleKey . '/summary/{resource}',
            ),
        ), $this->moduleLabel . ' API resources loaded.');
    }

    public function index($resource = null)
    {
        return $this->list($resource);
    }

    public function list($resource = null)
    {
        $auth = $this->requireApiTokenIfConfigured('finance', $this->moduleKey . '.list');
        if ($auth !== null) {
            return $auth;
        }

        $config = $this->resourceConfig($resource);
        if (!$config) {
            return $this->jsonError('Invalid Finance API resource.', 404, array('resource' => $resource));
        }

        $table = (string) $config['table'];
        if (!$this->tableExists($table)) {
            return $this->jsonError('Finance table is not installed: ' . $table, 503);
        }

        $columns = $this->tableColumns($table);
        $companyId = $this->companyIdFromInput();
        $limit = $this->safeLimit((int) ($this->request->getGet('limit') ?: 50));
        $offset = (int) ($this->request->getGet('offset') ?: 0);
        if ($offset < 0) {
            $offset = 0;
        }

        $builder = $this->db->table($table);
        $this->applyCompanyScope($builder, $columns, $companyId);
        $this->applyCommonFilters($builder, $columns);
        $this->applyConfiguredFilters($builder, $columns, isset($config['filters']) && is_array($config['filters']) ? $config['filters'] : array());
        $this->applySearch($builder, $columns, (string) $this->request->getGet('q'));

        $countBuilder = clone $builder;
        $total = 0;
        try {
            $total = (int) $countBuilder->countAllResults(false);
        } catch (\Throwable $e) {
            $total = 0;
        }

        $orderColumn = $this->orderColumn($columns, (string) ($this->request->getGet('sort_by') ?: ''));
        $direction = strtolower((string) $this->request->getGet('sort_dir')) === 'asc' ? 'ASC' : 'DESC';
        if ($orderColumn !== '') {
            $builder->orderBy($orderColumn, $direction);
        }

        $rows = $builder->limit($limit, $offset)->get()->getResultArray();

        return $this->jsonSuccess(array(
            'module_key' => $this->moduleKey,
            'resource' => $this->resourceKeyFromConfig($config),
            'table' => $table,
            'company_id' => $companyId,
            'count' => count($rows),
            'total' => $total,
            'limit' => $limit,
            'offset' => $offset,
            'rows' => $this->decodeJsonColumns($rows),
        ), $this->moduleLabel . ' data loaded.');
    }

    public function show($resource = null, $id = null)
    {
        $auth = $this->requireApiTokenIfConfigured('finance', $this->moduleKey . '.show');
        if ($auth !== null) {
            return $auth;
        }

        $config = $this->resourceConfig($resource);
        if (!$config) {
            return $this->jsonError('Invalid Finance API resource.', 404, array('resource' => $resource));
        }
        $table = (string) $config['table'];
        if (!$this->tableExists($table)) {
            return $this->jsonError('Finance table is not installed: ' . $table, 503);
        }

        $columns = $this->tableColumns($table);
        $idColumn = $this->idColumn($columns, $config);
        $row = $this->db->table($table)->where($idColumn, $id)->get()->getRowArray();
        if (!$row) {
            return $this->jsonError('Record not found.', 404, array('resource' => $this->resourceKeyFromConfig($config), 'id' => $id));
        }

        return $this->jsonSuccess(array(
            'resource' => $this->resourceKeyFromConfig($config),
            'row' => $this->decodeJsonColumns(array($row))[0],
        ), $this->moduleLabel . ' record loaded.');
    }

    public function create($resource = null)
    {
        $body = $this->readJsonBody();
        $sourceModule = $this->sourceModuleFromBody($body);
        $eventType = $this->eventKeyFromBody($body, $this->moduleKey . '.create');
        $auth = $this->requireApiTokenIfConfigured($sourceModule, $eventType);
        if ($auth !== null) {
            return $auth;
        }
        if (empty($body)) {
            return $this->jsonError('JSON body is required.', 422);
        }

        $config = $this->resourceConfig($resource);
        if (!$config) {
            return $this->jsonError('Invalid Finance API resource.', 404, array('resource' => $resource));
        }
        $table = (string) $config['table'];
        if (!$this->tableExists($table)) {
            return $this->jsonError('Finance table is not installed: ' . $table, 503);
        }

        if ($this->isUniversalRequestEnvelope($body)) {
            $validation = $this->validateUniversalRequestEnvelope($body);
            if ($validation !== '') {
                return $this->jsonError($validation, 422);
            }
        }

        $columns = $this->tableColumns($table);
        $payload = $this->normaliseCreatePayload($body, $columns);
        $payload = $this->filterPayloadForTable($payload, $columns, false);
        if (empty($payload)) {
            return $this->jsonError('No valid fields were supplied for ' . $table . '.', 422);
        }
        $statusGuard = $this->rejectUnsafeVoucherStatusWrite($table, $payload);
        if ($statusGuard !== null) {
            return $statusGuard;
        }

        $this->db->table($table)->insert($payload);
        $insertId = (int) $this->db->insertID();
        $idColumn = $this->idColumn($columns, $config);
        $row = $insertId > 0 ? $this->db->table($table)->where($idColumn, $insertId)->get()->getRowArray() : array();

        $this->logApiRequest($this->moduleKey . '.' . $this->resourceKeyFromConfig($config) . '.create', 'accepted', 200, 'Created.', $body, array('success' => true, 'id' => $insertId), isset($payload['company_id']) ? (int) $payload['company_id'] : 1, $sourceModule, $this->idempotencyKeyFromRequest($body), $this->requestReferenceFromBody($body));

        return $this->jsonSuccess(array(
            'id' => $insertId,
            'resource' => $this->resourceKeyFromConfig($config),
            'row' => $row ? $this->decodeJsonColumns(array($row))[0] : null,
        ), $this->moduleLabel . ' record created.');
    }

    public function update($resource = null, $id = null)
    {
        $body = $this->readJsonBody();
        $sourceModule = $this->sourceModuleFromBody($body);
        $auth = $this->requireApiTokenIfConfigured($sourceModule, $this->moduleKey . '.update');
        if ($auth !== null) {
            return $auth;
        }
        if (empty($body)) {
            return $this->jsonError('JSON body is required.', 422);
        }

        $config = $this->resourceConfig($resource);
        if (!$config) {
            return $this->jsonError('Invalid Finance API resource.', 404, array('resource' => $resource));
        }
        $table = (string) $config['table'];
        if (!$this->tableExists($table)) {
            return $this->jsonError('Finance table is not installed: ' . $table, 503);
        }

        $columns = $this->tableColumns($table);
        $idColumn = $this->idColumn($columns, $config);
        $payload = $this->normaliseCreatePayload($body, $columns);
        $payload = $this->filterPayloadForTable($payload, $columns, true);
        unset($payload[$idColumn]);

        if (empty($payload)) {
            return $this->jsonError('No valid fields were supplied for update.', 422);
        }
        $statusGuard = $this->rejectUnsafeVoucherStatusWrite($table, $payload);
        if ($statusGuard !== null) {
            return $statusGuard;
        }

        $exists = $this->db->table($table)->where($idColumn, $id)->countAllResults() > 0;
        if (!$exists) {
            return $this->jsonError('Record not found.', 404);
        }

        $this->db->table($table)->where($idColumn, $id)->update($payload);
        $row = $this->db->table($table)->where($idColumn, $id)->get()->getRowArray();

        $this->logApiRequest($this->moduleKey . '.' . $this->resourceKeyFromConfig($config) . '.update', 'updated', 200, 'Updated.', $body, array('success' => true, 'id' => $id), isset($payload['company_id']) ? (int) $payload['company_id'] : 1, $sourceModule, $this->idempotencyKeyFromRequest($body), $this->requestReferenceFromBody($body));

        return $this->jsonSuccess(array(
            'id' => (int) $id,
            'resource' => $this->resourceKeyFromConfig($config),
            'row' => $row ? $this->decodeJsonColumns(array($row))[0] : null,
        ), $this->moduleLabel . ' record updated.');
    }

    public function save($resource = null, $id = null)
    {
        return $id ? $this->update($resource, $id) : $this->create($resource);
    }

    public function status($resource = null, $id = null)
    {
        $body = $this->readJsonBody();
        $auth = $this->requireApiTokenIfConfigured($this->sourceModuleFromBody($body), $this->moduleKey . '.status');
        if ($auth !== null) {
            return $auth;
        }
        $config = $this->resourceConfig($resource);
        if (!$config) {
            return $this->jsonError('Invalid Finance API resource.', 404, array('resource' => $resource));
        }
        $table = (string) $config['table'];
        if (!$this->tableExists($table)) {
            return $this->jsonError('Finance table is not installed: ' . $table, 503);
        }
        $columns = $this->tableColumns($table);
        $statusColumn = $this->firstExistingColumn($columns, array('status', 'request_status', 'approval_status', 'payment_status', 'bank_payment_status', 'payable_status', 'receivable_status'));
        if ($statusColumn === '') {
            return $this->jsonError('This resource does not have a status column.', 422);
        }
        $newStatus = isset($body['status']) ? trim((string) $body['status']) : trim((string) $this->request->getGet('status'));
        if ($newStatus === '') {
            return $this->jsonError('status is required.', 422);
        }
        $statusPayload = array('status' => $newStatus);
        $statusGuard = $this->rejectUnsafeVoucherStatusWrite($table, $statusPayload);
        if ($statusGuard !== null) {
            return $statusGuard;
        }
        $newStatus = (string) ($statusPayload['status'] ?? $newStatus);
        $idColumn = $this->idColumn($columns, $config);
        $update = array($statusColumn => $newStatus);
        if (in_array('updated_at', $columns, true)) {
            $update['updated_at'] = date('Y-m-d H:i:s');
        }
        if (in_array('updated_by', $columns, true) && !empty($body['user_id'])) {
            $update['updated_by'] = (int) $body['user_id'];
        }
        $this->db->table($table)->where($idColumn, $id)->update($update);
        $row = $this->db->table($table)->where($idColumn, $id)->get()->getRowArray();
        if (!$row) {
            return $this->jsonError('Record not found.', 404);
        }
        return $this->jsonSuccess(array('id' => (int) $id, 'resource' => $this->resourceKeyFromConfig($config), 'row' => $row), $this->moduleLabel . ' status updated.');
    }

    public function summary($resource = null)
    {
        $auth = $this->requireApiTokenIfConfigured('finance', $this->moduleKey . '.summary');
        if ($auth !== null) {
            return $auth;
        }
        $config = $this->resourceConfig($resource);
        if (!$config) {
            return $this->jsonError('Invalid Finance API resource.', 404, array('resource' => $resource));
        }
        $table = (string) $config['table'];
        if (!$this->tableExists($table)) {
            return $this->jsonError('Finance table is not installed: ' . $table, 503);
        }
        $columns = $this->tableColumns($table);
        $companyId = $this->companyIdFromInput();
        $builder = $this->db->table($table);
        $this->applyCompanyScope($builder, $columns, $companyId);
        $this->applyCommonFilters($builder, $columns);
        $total = (int) (clone $builder)->countAllResults(false);

        $statusColumn = $this->firstExistingColumn($columns, array('status', 'request_status', 'approval_status', 'payment_status', 'bank_payment_status', 'payable_status', 'receivable_status'));
        $statuses = array();
        if ($statusColumn !== '') {
            $statusRows = (clone $builder)->select($statusColumn . ' AS status, COUNT(*) AS total')->groupBy($statusColumn)->get()->getResultArray();
            foreach ($statusRows as $row) {
                $statuses[(string) $row['status']] = (int) $row['total'];
            }
        }

        $amounts = array();
        foreach (array('amount', 'total_amount', 'net_payable_total', 'balance_due', 'paid_amount', 'tax_amount', 'gross_total') as $amountColumn) {
            if (in_array($amountColumn, $columns, true)) {
                $row = (clone $builder)->select('COALESCE(SUM(' . $amountColumn . '), 0) AS total')->get()->getRowArray();
                $amounts[$amountColumn] = $row ? (float) $row['total'] : 0.0;
            }
        }

        return $this->jsonSuccess(array(
            'resource' => $this->resourceKeyFromConfig($config),
            'company_id' => $companyId,
            'total_records' => $total,
            'status_counts' => $statuses,
            'amount_totals' => $amounts,
        ), $this->moduleLabel . ' summary loaded.');
    }

    protected function resourceConfig($resource = null)
    {
        $key = $this->normaliseResourceKey($resource ?: $this->defaultResource);
        if ($key === '' && !empty($this->resources)) {
            $keys = array_keys($this->resources);
            $key = (string) $keys[0];
        }
        if (!isset($this->resources[$key])) {
            return null;
        }
        $config = $this->resources[$key];
        $config['_key'] = $key;
        return $config;
    }

    protected function resourceKeyFromConfig(array $config)
    {
        return isset($config['_key']) ? (string) $config['_key'] : '';
    }

    protected function normaliseResourceKey($resource)
    {
        $resource = strtolower(trim((string) $resource));
        $resource = str_replace('_', '-', $resource);
        return preg_replace('/[^a-z0-9\-]/', '', $resource);
    }

    protected function tableColumns($table)
    {
        try {
            return $this->db->getFieldNames($table);
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function idColumn(array $columns, array $config)
    {
        if (!empty($config['id_column']) && in_array((string) $config['id_column'], $columns, true)) {
            return (string) $config['id_column'];
        }
        return in_array('id', $columns, true) ? 'id' : (isset($columns[0]) ? (string) $columns[0] : 'id');
    }

    protected function companyIdFromInput(array $body = array())
    {
        $candidate = 0;
        if (!empty($body['tenant']['company_id'])) {
            $candidate = (int) $body['tenant']['company_id'];
        } elseif (!empty($body['company_id'])) {
            $candidate = (int) $body['company_id'];
        } elseif ((int) $this->request->getGet('company_id') > 0) {
            $candidate = (int) $this->request->getGet('company_id');
        } elseif ((int) $this->request->getHeaderLine('X-Company-Id') > 0) {
            $candidate = (int) $this->request->getHeaderLine('X-Company-Id');
        } elseif ((int) $this->request->getHeaderLine('X-Brand-Id') > 0) {
            $candidate = (int) $this->request->getHeaderLine('X-Brand-Id');
        }
        return $candidate > 0 ? $candidate : 1;
    }

    protected function sourceModuleFromBody(array $body)
    {
        if (!empty($body['routing']['source_module'])) {
            return strtolower(trim((string) $body['routing']['source_module']));
        }
        if (!empty($body['source_module'])) {
            return strtolower(trim((string) $body['source_module']));
        }
        return 'finance';
    }

    protected function eventKeyFromBody(array $body, $fallback)
    {
        if (!empty($body['routing']['request_key'])) {
            return strtolower(trim((string) $body['routing']['request_key']));
        }
        if (!empty($body['routing']['response_key'])) {
            return strtolower(trim((string) $body['routing']['response_key']));
        }
        if (!empty($body['request_key'])) {
            return strtolower(trim((string) $body['request_key']));
        }
        return (string) $fallback;
    }

    protected function requestReferenceFromBody(array $body)
    {
        if (!empty($body['identity']['erp_request_no'])) {
            return (string) $body['identity']['erp_request_no'];
        }
        if (!empty($body['erp_request_no'])) {
            return (string) $body['erp_request_no'];
        }
        if (!empty($body['request_no'])) {
            return (string) $body['request_no'];
        }
        if (!empty($body['request_code'])) {
            return (string) $body['request_code'];
        }
        return '';
    }

    protected function isUniversalRequestEnvelope(array $body)
    {
        return isset($body['schema_version']) && (string) $body['schema_version'] === 'erp.universal.request.v1';
    }

    protected function validateUniversalRequestEnvelope(array $body)
    {
        if (!$this->isUniversalRequestEnvelope($body)) {
            return '';
        }
        foreach (array('identity', 'routing', 'module_references', 'tenant', 'status') as $section) {
            if (!isset($body[$section]) || !is_array($body[$section])) {
                return 'Universal request section is required: ' . $section;
            }
        }
        if (empty($body['identity']['erp_request_no'])) {
            return 'identity.erp_request_no is required.';
        }
        if (empty($body['identity']['correlation_id'])) {
            return 'identity.correlation_id is required.';
        }
        if (empty($body['routing']['source_module']) || empty($body['routing']['target_module']) || empty($body['routing']['request_key']) || empty($body['routing']['request_type'])) {
            return 'routing.source_module, routing.target_module, routing.request_key and routing.request_type are required.';
        }
        if (strtolower((string) $body['routing']['target_module']) !== 'finance') {
            return 'Universal request target_module must be finance for Finance API controllers.';
        }
        if (empty($body['module_references']['source']) || !is_array($body['module_references']['source'])) {
            return 'module_references.source is required.';
        }

        $status = $body['status'];
        $statusChecks = array(
            'request_status' => $this->allowedRequestStatuses,
            'approval_status' => $this->allowedApprovalStatuses,
            'fulfillment_status' => $this->allowedFulfillmentStatuses,
            'payment_status' => $this->allowedPaymentStatuses,
            'document_status' => $this->allowedDocumentStatuses,
            'attachment_status' => $this->allowedAttachmentStatuses,
        );
        foreach ($statusChecks as $field => $allowed) {
            if (isset($status[$field]) && !in_array((string) $status[$field], $allowed, true)) {
                return 'Invalid universal status value for ' . $field . ': ' . (string) $status[$field];
            }
        }
        return '';
    }

    protected function normaliseCreatePayload(array $body, array $columns)
    {
        if (!$this->isUniversalRequestEnvelope($body)) {
            if (isset($body['data']) && is_array($body['data'])) {
                $body = $body['data'];
            }
            if (in_array('updated_at', $columns, true)) {
                $body['updated_at'] = date('Y-m-d H:i:s');
            }
            if (in_array('created_at', $columns, true) && empty($body['created_at'])) {
                $body['created_at'] = date('Y-m-d H:i:s');
            }
            return $body;
        }

        $payload = array();
        $tenant = isset($body['tenant']) && is_array($body['tenant']) ? $body['tenant'] : array();
        $identity = isset($body['identity']) && is_array($body['identity']) ? $body['identity'] : array();
        $routing = isset($body['routing']) && is_array($body['routing']) ? $body['routing'] : array();
        $status = isset($body['status']) && is_array($body['status']) ? $body['status'] : array();
        $amount = isset($body['amount_summary']) && is_array($body['amount_summary']) ? $body['amount_summary'] : array();
        $sourceRef = isset($body['module_references']['source']) && is_array($body['module_references']['source']) ? $body['module_references']['source'] : array();

        $map = array(
            'company_id' => isset($tenant['company_id']) ? (int) $tenant['company_id'] : 1,
            'brand_id' => isset($tenant['brand_id']) ? (int) $tenant['brand_id'] : null,
            'branch_id' => isset($tenant['branch_id']) ? (int) $tenant['branch_id'] : null,
            'department_id' => isset($tenant['department_id']) ? (int) $tenant['department_id'] : null,
            'request_code' => isset($identity['erp_request_no']) ? (string) $identity['erp_request_no'] : null,
            'request_no' => isset($identity['erp_request_no']) ? (string) $identity['erp_request_no'] : null,
            'correlation_id' => isset($identity['correlation_id']) ? (string) $identity['correlation_id'] : null,
            'source_module' => isset($routing['source_module']) ? (string) $routing['source_module'] : null,
            'target_module' => isset($routing['target_module']) ? (string) $routing['target_module'] : null,
            'request_key' => isset($routing['request_key']) ? (string) $routing['request_key'] : null,
            'request_type' => isset($routing['request_type']) ? (string) $routing['request_type'] : null,
            'reference_type' => isset($sourceRef['reference_type']) ? (string) $sourceRef['reference_type'] : null,
            'reference_id' => isset($sourceRef['reference_id']) ? (int) $sourceRef['reference_id'] : null,
            'request_status' => isset($status['request_status']) ? (string) $status['request_status'] : null,
            'approval_status' => isset($status['approval_status']) ? (string) $status['approval_status'] : null,
            'fulfillment_status' => isset($status['fulfillment_status']) ? (string) $status['fulfillment_status'] : null,
            'payment_status' => isset($status['payment_status']) ? (string) $status['payment_status'] : null,
            'document_status' => isset($status['document_status']) ? (string) $status['document_status'] : null,
            'attachment_status' => isset($status['attachment_status']) ? (string) $status['attachment_status'] : null,
            'status' => isset($status['request_status']) ? (string) $status['request_status'] : 'submitted',
            'amount' => isset($amount['total_amount']) ? (float) $amount['total_amount'] : null,
            'total_amount' => isset($amount['total_amount']) ? (float) $amount['total_amount'] : null,
            'tax_amount' => isset($amount['tax_amount']) ? (float) $amount['tax_amount'] : null,
            'currency' => isset($amount['currency']) ? (string) $amount['currency'] : 'INR',
            'currency_code' => isset($amount['currency']) ? (string) $amount['currency'] : 'INR',
            'payload_json' => json_encode($body),
            'bridge_json' => json_encode(array('identity' => $identity, 'routing' => $routing, 'status' => $status)),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        );
        foreach ($map as $key => $value) {
            if (in_array($key, $columns, true) && $value !== null) {
                $payload[$key] = $value;
            }
        }
        return $payload;
    }

    protected function filterPayloadForTable(array $payload, array $columns, $isUpdate)
    {
        $filtered = array();
        foreach ($payload as $key => $value) {
            if (in_array($key, $columns, true)) {
                $filtered[$key] = is_array($value) ? json_encode($value) : $value;
            }
        }
        if (!$isUpdate && in_array('created_at', $columns, true) && empty($filtered['created_at'])) {
            $filtered['created_at'] = date('Y-m-d H:i:s');
        }
        if (in_array('updated_at', $columns, true)) {
            $filtered['updated_at'] = date('Y-m-d H:i:s');
        }
        if (!$isUpdate && in_array('company_id', $columns, true) && empty($filtered['company_id'])) {
            $filtered['company_id'] = $this->companyIdFromInput($payload);
        }
        return $filtered;
    }

    protected function applyCompanyScope(&$builder, array $columns, $companyId)
    {
        if (in_array('company_id', $columns, true)) {
            $builder->where('company_id', (int) ($companyId > 0 ? $companyId : 1));
        }
    }

    protected function applyCommonFilters(&$builder, array $columns)
    {
        foreach (array('branch_id', 'brand_id', 'department_id', 'status', 'request_status', 'approval_status', 'payment_status', 'source_module', 'request_type', 'voucher_type') as $field) {
            $value = trim((string) $this->request->getGet($field));
            if ($value !== '' && in_array($field, $columns, true)) {
                if (strpos($value, ',') !== false) {
                    $items = array_filter(array_map('trim', explode(',', $value)));
                    if (!empty($items)) {
                        $builder->whereIn($field, $items);
                    }
                } else {
                    $builder->where($field, $value);
                }
            }
        }
        $dateFrom = trim((string) $this->request->getGet('date_from'));
        $dateTo = trim((string) $this->request->getGet('date_to'));
        $dateColumn = $this->firstExistingColumn($columns, array('created_at', 'voucher_date', 'payment_date', 'due_date', 'document_date'));
        if ($dateColumn !== '') {
            if ($dateFrom !== '') {
                $builder->where($dateColumn . ' >=', $dateFrom);
            }
            if ($dateTo !== '') {
                $builder->where($dateColumn . ' <=', $dateTo);
            }
        }
    }

    protected function applyConfiguredFilters(&$builder, array $columns, array $filters)
    {
        foreach ($filters as $queryKey => $column) {
            $value = trim((string) $this->request->getGet($queryKey));
            if ($value !== '' && in_array($column, $columns, true)) {
                $builder->where($column, $value);
            }
        }
    }

    protected function applySearch(&$builder, array $columns, $q)
    {
        $q = trim((string) $q);
        if ($q === '') {
            return;
        }
        $searchColumns = array_values(array_intersect($columns, array('request_code', 'request_no', 'voucher_no', 'voucher_type', 'account_code', 'account_name', 'party_name', 'vendor_name', 'customer_name', 'invoice_no', 'invoice_number', 'payment_request_no', 'receipt_no', 'title', 'description', 'narration', 'employee_name', 'payroll_run_no')));
        if (empty($searchColumns)) {
            return;
        }
        $builder->groupStart();
        foreach ($searchColumns as $i => $column) {
            if ($i === 0) {
                $builder->like($column, $q);
            } else {
                $builder->orLike($column, $q);
            }
        }
        $builder->groupEnd();
    }

    protected function orderColumn(array $columns, $requested)
    {
        $requested = trim((string) $requested);
        if ($requested !== '' && in_array($requested, $columns, true)) {
            return $requested;
        }
        return $this->firstExistingColumn($columns, array('updated_at', 'created_at', 'id'));
    }

    protected function firstExistingColumn(array $columns, array $candidates)
    {
        foreach ($candidates as $candidate) {
            if (in_array($candidate, $columns, true)) {
                return $candidate;
            }
        }
        return '';
    }

    protected function safeLimit($limit)
    {
        if ($limit <= 0) {
            return 50;
        }
        if ($limit > 500) {
            return 500;
        }
        return $limit;
    }

    protected function decodeJsonColumns(array $rows)
    {
        foreach ($rows as &$row) {
            foreach ($row as $key => $value) {
                if (is_string($value) && substr($key, -5) === '_json' && $value !== '') {
                    $decoded = json_decode($value, true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        $row[$key] = $decoded;
                    }
                }
            }
        }
        return $rows;
    }

    /**
     * Posted/reversed voucher status may only be set by the posting/reversal engine.
     *
     * @param array $payload
     * @return mixed JSON error response or null
     */
    protected function rejectUnsafeVoucherStatusWrite($table, array &$payload)
    {
        if (strtolower(trim((string) $table)) !== 'finance_vouchers') {
            return null;
        }
        $status = strtolower(trim((string) ($payload['status'] ?? '')));
        if (in_array($status, array('posted', 'reversed'), true)) {
            return $this->jsonError(
                'Voucher status "' . $status . '" can only be set by the posting or reversal engine. Use finance/vouchers/post or finance/vouchers/reverse.',
                422
            );
        }
        if ($status === '') {
            $payload['status'] = 'draft';
        }
        return null;
    }
}
