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
$records = $payload['module_result']['local_records'] ?? [];

$ERP_DB->begin_transaction();
try {
    erp_update($ERP_DB, 'erp_requests', [
        'request_status' => 'accepted',
        'fulfillment_status' => 'pending',
        'updated_by_user_id' => (int) erp_header('X-User-Id', '0') ?: null,
        'updated_at' => erp_now(),
    ], ['id' => (int) $request['id']]);

    erp_update($ERP_DB, 'erp_module_integration_requests', [
        'request_status' => 'processing',
        'response_json' => erp_json($payload),
        'processed_at' => erp_now(),
    ], ['request_id' => (int) $request['id']]);

    foreach ($records as $record) {
        if (!is_array($record)) {
            continue;
        }
        erp_insert($ERP_DB, 'erp_request_module_links', [
            'request_id' => (int) $request['id'],
            'brand_id' => (int) ($request['brand_id'] ?? 0) ?: null,
            'module_key' => (string) ($record['module'] ?? erp_header('X-Module-Key', 'finance')),
            'reference_type' => (string) ($record['reference_type'] ?? 'local_record'),
            'reference_id' => isset($record['reference_id']) ? (int) $record['reference_id'] : null,
            'reference_no' => (string) ($record['reference_no'] ?? null),
            'link_type' => (string) ($record['link_type'] ?? 'target'),
            'link_status' => 'active',
            'snapshot_json' => erp_json($record),
            'status' => 'active',
            'created_at' => erp_now(),
        ]);
    }
    erp_add_event($ERP_DB, (int) $request['id'], 'request.accepted', 'Request accepted', $payload, erp_header('X-Module-Key', 'finance'), (int) erp_header('X-User-Id', '0'));
    $ERP_DB->commit();
    erp_response(true, ['erp_request_no' => $erpRequestNo, 'request_status' => 'accepted'], 'Request accepted.');
} catch (Throwable $e) {
    $ERP_DB->rollback();
    erp_response(false, null, $e->getMessage(), 500);
}
