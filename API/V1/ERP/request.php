<?php
require __DIR__ . '/_bootstrap.php';

$erpRequestNo = trim((string) ($_GET['erp_request_no'] ?? $_GET['request_no'] ?? ''));
$requestId = (int) ($_GET['request_id'] ?? $_GET['id'] ?? 0);

if ($erpRequestNo === '' && $requestId <= 0) {
    erp_response(false, null, 'erp_request_no or request_id is required.', 422);
}

if ($erpRequestNo !== '') {
    $request = erp_request_by_no($ERP_DB, $erpRequestNo);
} else {
    $request = erp_fetch_one($ERP_DB, 'SELECT * FROM erp_requests WHERE id = ? LIMIT 1', [$requestId]);
}

if (!$request) {
    erp_response(false, null, 'Request not found.', 404);
}

$erpRequestNo = (string) ($request['request_no'] ?? $erpRequestNo);

$links = erp_fetch_all($ERP_DB, 'SELECT * FROM erp_request_module_links WHERE request_id = ? ORDER BY id ASC', [(int) $request['id']]);
$mir = erp_fetch_all($ERP_DB, 'SELECT * FROM erp_module_integration_requests WHERE request_id = ? ORDER BY id DESC', [(int) $request['id']]);
$events = [];
$tableExists = erp_fetch_one($ERP_DB, "SELECT COUNT(*) AS c FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'erp_request_events'");
if ((int) ($tableExists['c'] ?? 0) > 0) {
    $events = erp_fetch_all($ERP_DB, 'SELECT * FROM erp_request_events WHERE request_id = ? ORDER BY id ASC', [(int) $request['id']]);
}

$payload = json_decode((string) ($request['request_payload_json'] ?? ''), true);
$response = json_decode((string) ($request['response_payload_json'] ?? ''), true);

$data = [
    'id' => (int) $request['id'],
    'erp_request_no' => $request['request_no'],
    'correlation_id' => $request['correlation_id'] ?? '',
    'trace_id' => $request['trace_id'] ?? '',
    'source_module' => $request['source_module'],
    'target_module' => $request['target_module'],
    'request_key' => $request['request_key'] ?? $request['request_type'],
    'request_type' => $request['request_type'],
    'business_object' => $request['business_object'] ?? $request['request_category'],
    'request_status' => $request['request_status'],
    'approval_status' => $request['approval_status'],
    'fulfillment_status' => $request['fulfillment_status'],
    'payment_status' => $request['payment_status'] ?? null,
    'document_status' => $request['document_status'] ?? null,
    'attachment_status' => $request['attachment_status'] ?? null,
    'total_amount' => (float) ($request['total_estimated_amount'] ?? 0),
    'currency_code' => $request['currency_code'] ?? 'INR',
    'payload' => is_array($payload) ? $payload : [],
    'response' => is_array($response) ? $response : [],
    'links' => $links,
    'integration_requests' => $mir,
    'events' => $events,
];

erp_response(true, $data, 'Request fetched.');
