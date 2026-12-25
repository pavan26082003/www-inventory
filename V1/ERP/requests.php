<?php
require __DIR__ . '/_bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $targetModule = trim((string) ($_GET['target_module'] ?? ''));
    $sourceModule = trim((string) ($_GET['source_module'] ?? ''));
    $statusCsv = trim((string) ($_GET['status'] ?? ''));
    $requestKey = trim((string) ($_GET['request_key'] ?? ''));
    $limit = max(1, min(200, (int) ($_GET['limit'] ?? 50)));

    $where = ["r.status <> 'deleted'"];
    $params = [];
    if ($targetModule !== '') {
        $where[] = 'r.target_module = ?';
        $params[] = $targetModule;
    }
    if ($sourceModule !== '') {
        $where[] = 'r.source_module = ?';
        $params[] = $sourceModule;
    }
    if ($requestKey !== '') {
        $where[] = '(r.request_key = ? OR r.request_type = ?)';
        $params[] = $requestKey;
        $params[] = $requestKey;
    }
    if ($statusCsv !== '') {
        $statuses = array_values(array_filter(array_map('trim', explode(',', $statusCsv))));
        if ($statuses) {
            $where[] = 'r.request_status IN (' . implode(',', array_fill(0, count($statuses), '?')) . ')';
            foreach ($statuses as $s) {
                $params[] = $s;
            }
        }
    }

    $sql = "SELECT r.id, r.request_no AS erp_request_no, r.correlation_id, r.source_module, r.target_module,
                   r.request_key, r.request_type, r.business_object, r.request_status, r.approval_status,
                   r.fulfillment_status, r.payment_status, r.document_status, r.attachment_status,
                   r.total_estimated_amount AS total_amount, r.currency_code, r.created_at, r.updated_at
            FROM erp_requests r
            WHERE " . implode(' AND ', $where) . "
            ORDER BY r.id DESC LIMIT {$limit}";
    $rows = erp_fetch_all($ERP_DB, $sql, $params);
    erp_response(true, $rows, 'Requests fetched.');
}

if ($method !== 'POST') {
    erp_response(false, null, 'Method not allowed.', 405);
}

$payload = erp_input();
if (empty($payload)) {
    erp_response(false, null, 'JSON body is required.', 422);
}

$identity = $payload['identity'] ?? [];
$routing = $payload['routing'] ?? [];
$tenant = $payload['tenant'] ?? [];
$actor = $payload['actor'] ?? [];
$status = $payload['status'] ?? [];
$amount = $payload['amount_summary'] ?? [];
$refs = $payload['module_references'] ?? [];
$sourceRef = is_array($refs['source'] ?? null) ? $refs['source'] : [];
$targetRef = is_array($refs['target'] ?? null) ? $refs['target'] : [];

$erpRequestNo = trim((string) ($identity['erp_request_no'] ?? $payload['erp_request_no'] ?? $payload['request_no'] ?? ''));
$correlationId = trim((string) ($identity['correlation_id'] ?? $payload['correlation_id'] ?? ''));
$idempotencyKey = trim((string) ($identity['idempotency_key'] ?? erp_header('X-Idempotency-Key')));

if ($erpRequestNo === '') {
    $erpRequestNo = 'ERP-REQ-' . date('YmdHis') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
}
if ($correlationId === '') {
    $correlationId = 'ERP-CORR-' . date('YmdHis') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
}

$sourceModule = trim((string) ($routing['source_module'] ?? ''));
$targetModule = trim((string) ($routing['target_module'] ?? ''));
$requestKey = trim((string) ($routing['request_key'] ?? ''));
$requestType = trim((string) ($routing['request_type'] ?? $requestKey ?: 'general_request'));
$businessObject = trim((string) ($routing['business_object'] ?? $requestType));

if ($sourceModule === '' || $targetModule === '') {
    erp_response(false, null, 'routing.source_module and routing.target_module are required.', 422);
}

if ($idempotencyKey !== '') {
    $existing = erp_fetch_one($ERP_DB, 'SELECT * FROM erp_requests WHERE idempotency_key = ? LIMIT 1', [$idempotencyKey]);
    if ($existing) {
        erp_response(true, [
            'request_id' => (int) $existing['id'],
            'erp_request_no' => $existing['request_no'],
            'correlation_id' => $existing['correlation_id'],
            'request_status' => $existing['request_status'],
            'approval_status' => $existing['approval_status'],
            'payment_status' => $existing['payment_status'] ?? null,
            'duplicate' => true,
        ], 'Duplicate request ignored by idempotency key.', 200, ['duplicate' => true]);
    }
}

$existingByNo = erp_request_by_no($ERP_DB, $erpRequestNo);
if ($existingByNo) {
    erp_response(true, [
        'request_id' => (int) $existingByNo['id'],
        'erp_request_no' => $existingByNo['request_no'],
        'correlation_id' => $existingByNo['correlation_id'],
        'request_status' => $existingByNo['request_status'],
        'approval_status' => $existingByNo['approval_status'],
        'payment_status' => $existingByNo['payment_status'] ?? null,
        'duplicate' => true,
    ], 'Duplicate request ignored by request number.', 200, ['duplicate' => true]);
}

$ERP_DB->begin_transaction();
try {
    $requestId = erp_insert($ERP_DB, 'erp_requests', [
        'brand_id' => (int) ($tenant['brand_id'] ?? erp_header('X-Brand-Id', '0')) ?: null,
        'branch_id' => (int) ($tenant['branch_id'] ?? erp_header('X-Branch-Id', '0')) ?: null,
        'department_id' => (int) ($tenant['department_id'] ?? 0) ?: null,
        'request_no' => $erpRequestNo,
        'correlation_id' => $correlationId,
        'trace_id' => (string) ($identity['trace_id'] ?? ''),
        'idempotency_key' => $idempotencyKey !== '' ? $idempotencyKey : null,
        'schema_version' => (string) ($payload['schema_version'] ?? 'erp.universal.request.v1'),
        'request_key' => $requestKey,
        'business_object' => $businessObject,
        'request_title' => $thisTitle = strtoupper($sourceModule) . ' → ' . strtoupper($targetModule) . ': ' . $requestType,
        'request_description' => 'Universal ERP bridge request created through API.',
        'request_type' => $requestType,
        'request_category' => $businessObject,
        'source_module' => $sourceModule,
        'source_reference_type' => (string) ($sourceRef['reference_type'] ?? null),
        'source_reference_id' => isset($sourceRef['reference_id']) ? (int) $sourceRef['reference_id'] : null,
        'source_reference_no' => (string) ($sourceRef['reference_no'] ?? null),
        'target_module' => $targetModule,
        'target_reference_type' => (string) ($targetRef['reference_type'] ?? null),
        'target_reference_id' => isset($targetRef['reference_id']) ? (int) $targetRef['reference_id'] : null,
        'target_reference_no' => (string) ($targetRef['reference_no'] ?? null),
        'requested_by_user_id' => (int) ($actor['requested_by_user_id'] ?? erp_header('X-User-Id', '0')) ?: null,
        'priority' => (string) ($payload['priority'] ?? 'normal'),
        'request_status' => (string) ($status['request_status'] ?? 'submitted'),
        'approval_status' => (string) ($status['approval_status'] ?? 'pending'),
        'fulfillment_status' => (string) ($status['fulfillment_status'] ?? 'not_started'),
        'payment_status' => (string) ($status['payment_status'] ?? $amount['payment_status'] ?? 'pending'),
        'document_status' => (string) ($status['document_status'] ?? 'not_required'),
        'attachment_status' => (string) ($status['attachment_status'] ?? 'not_required'),
        'submitted_at' => erp_now(),
        'total_estimated_amount' => (float) ($amount['total_amount'] ?? 0),
        'currency_code' => (string) ($amount['currency'] ?? 'INR'),
        'request_payload_json' => erp_json($payload),
        'meta_json' => erp_json(['created_from' => 'erp_universal_bridge_api']),
        'status' => 'active',
        'created_by_user_id' => (int) ($actor['requested_by_user_id'] ?? erp_header('X-User-Id', '0')) ?: null,
        'created_at' => erp_now(),
    ]);

    erp_insert($ERP_DB, 'erp_module_integration_requests', [
        'request_id' => $requestId,
        'brand_id' => (int) ($tenant['brand_id'] ?? 0) ?: null,
        'branch_id' => (int) ($tenant['branch_id'] ?? 0) ?: null,
        'source_module' => $sourceModule,
        'target_module' => $targetModule,
        'request_key' => $requestKey !== '' ? $requestKey : $requestType,
        'reference_type' => (string) ($sourceRef['reference_type'] ?? $businessObject),
        'reference_id' => isset($sourceRef['reference_id']) ? (int) $sourceRef['reference_id'] : null,
        'request_status' => 'pending',
        'payload_json' => erp_json($payload),
        'created_by_user_id' => (int) ($actor['requested_by_user_id'] ?? erp_header('X-User-Id', '0')) ?: null,
        'created_at' => erp_now(),
    ]);

    if (!empty($sourceRef)) {
        erp_insert($ERP_DB, 'erp_request_module_links', [
            'request_id' => $requestId,
            'brand_id' => (int) ($tenant['brand_id'] ?? 0) ?: null,
            'module_key' => (string) ($sourceRef['module'] ?? $sourceModule),
            'reference_type' => (string) ($sourceRef['reference_type'] ?? $businessObject),
            'reference_id' => isset($sourceRef['reference_id']) ? (int) $sourceRef['reference_id'] : null,
            'reference_no' => (string) ($sourceRef['reference_no'] ?? null),
            'link_type' => 'source',
            'link_status' => 'active',
            'snapshot_json' => erp_json($payload),
            'status' => 'active',
            'created_at' => erp_now(),
        ]);
    }
    erp_insert($ERP_DB, 'erp_request_module_links', [
        'request_id' => $requestId,
        'brand_id' => (int) ($tenant['brand_id'] ?? 0) ?: null,
        'module_key' => $targetModule,
        'reference_type' => (string) ($targetRef['reference_type'] ?? $targetModule . '_request'),
        'reference_id' => isset($targetRef['reference_id']) ? (int) $targetRef['reference_id'] : null,
        'reference_no' => (string) ($targetRef['reference_no'] ?? null),
        'link_type' => 'target',
        'link_status' => 'pending',
        'snapshot_json' => erp_json($payload),
        'status' => 'active',
        'created_at' => erp_now(),
    ]);

    erp_add_event($ERP_DB, $requestId, 'request.created', 'Universal request created', $payload, $sourceModule, (int) ($actor['requested_by_user_id'] ?? 0));
    $ERP_DB->commit();

    erp_response(true, [
        'request_id' => $requestId,
        'erp_request_no' => $erpRequestNo,
        'correlation_id' => $correlationId,
        'request_status' => $status['request_status'] ?? 'submitted',
        'approval_status' => $status['approval_status'] ?? 'pending',
        'payment_status' => $status['payment_status'] ?? ($amount['payment_status'] ?? 'pending'),
    ], 'Universal request created.', 201);
} catch (Throwable $e) {
    $ERP_DB->rollback();
    erp_response(false, null, $e->getMessage(), 500);
}
