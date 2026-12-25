<?php
require __DIR__ . '/_bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    erp_response(false, null, 'Method not allowed.', 405);
}
$erpRequestNo = trim((string) ($_GET['erp_request_no'] ?? $_GET['request_no'] ?? ''));
if ($erpRequestNo === '') {
    erp_response(false, null, 'erp_request_no is required.', 422);
}
$request = erp_request_by_no($ERP_DB, $erpRequestNo);
if (!$request) {
    erp_response(false, null, 'Request not found.', 404);
}
$payload = erp_input();
$documents = $payload['documents'] ?? [];
if (isset($payload['document_type'])) {
    $documents = [$payload];
}
if (!is_array($documents)) {
    $documents = [];
}

$existing = json_decode((string) ($request['request_payload_json'] ?? ''), true);
if (!is_array($existing)) {
    $existing = [];
}
$existingDocs = isset($existing['documents']) && is_array($existing['documents']) ? $existing['documents'] : [];
foreach ($documents as $doc) {
    if (is_array($doc)) {
        $existingDocs[] = $doc;
    }
}
$existing['documents'] = $existingDocs;

erp_update($ERP_DB, 'erp_requests', [
    'request_payload_json' => erp_json($existing),
    'document_status' => !empty($existingDocs) ? 'attached' : 'pending',
    'updated_at' => erp_now(),
], ['id' => (int) $request['id']]);

erp_add_event($ERP_DB, (int) $request['id'], 'request.documents.attached', 'Documents attached', $payload, erp_header('X-Module-Key', ''), (int) erp_header('X-User-Id', '0'));
erp_response(true, ['erp_request_no' => $erpRequestNo, 'documents' => $existingDocs], 'Documents attached.');
