<?php
require __DIR__ . '/_bootstrap.php';

$targetModule = trim((string) ($_GET['target_module'] ?? ''));
$erpRequestNo = trim((string) ($_GET['erp_request_no'] ?? $_GET['request_no'] ?? ''));
$correlationId = trim((string) ($_GET['correlation_id'] ?? ''));
$limit = max(1, min(200, (int) ($_GET['limit'] ?? 50)));

$where = ["r.status <> 'deleted'", 'r.response_payload_json IS NOT NULL'];
$params = [];
if ($targetModule !== '') {
    // For responses, target_module means the module that should consume the response.
    $where[] = 'r.source_module = ?';
    $params[] = $targetModule;
}
if ($erpRequestNo !== '') {
    $where[] = 'r.request_no = ?';
    $params[] = $erpRequestNo;
}
if ($correlationId !== '') {
    $where[] = 'r.correlation_id = ?';
    $params[] = $correlationId;
}

$sql = "SELECT r.id, r.request_no AS erp_request_no, r.correlation_id, r.source_module, r.target_module,
               r.request_key, r.request_type, r.request_status, r.approval_status, r.fulfillment_status,
               r.payment_status, r.document_status, r.response_payload_json AS response_json, r.updated_at
        FROM erp_requests r
        WHERE " . implode(' AND ', $where) . "
        ORDER BY r.updated_at DESC, r.id DESC LIMIT {$limit}";
$rows = erp_fetch_all($ERP_DB, $sql, $params);
foreach ($rows as &$row) {
    $decoded = json_decode((string) ($row['response_json'] ?? ''), true);
    $row['response'] = is_array($decoded) ? $decoded : [];
}
unset($row);

erp_response(true, $rows, 'Responses fetched.');
