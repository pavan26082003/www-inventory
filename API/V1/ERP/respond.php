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
$result = $payload['result'] ?? [];
$payment = $payload['payment'] ?? [];
$moduleResult = $payload['module_result']['local_records'] ?? [];

$requestStatus = (string) ($result['request_status'] ?? 'completed');
$approvalStatus = (string) ($result['approval_status'] ?? $request['approval_status'] ?? 'approved');
$fulfillmentStatus = (string) ($result['fulfillment_status'] ?? ($requestStatus === 'completed' ? 'completed' : 'in_progress'));
$paymentStatus = (string) ($result['payment_status'] ?? $payment['payment_status'] ?? $request['payment_status'] ?? 'not_required');
$documentStatus = (string) ($result['document_status'] ?? (!empty($payload['documents']) ? 'attached' : ($request['document_status'] ?? 'not_required')));

$ERP_DB->begin_transaction();
try {
    erp_update($ERP_DB, 'erp_requests', [
        'request_status' => $requestStatus,
        'approval_status' => $approvalStatus,
        'fulfillment_status' => $fulfillmentStatus,
        'payment_status' => $paymentStatus,
        'document_status' => $documentStatus,
        'response_payload_json' => erp_json($payload),
        'closed_at' => in_array($requestStatus, ['completed', 'closed', 'failed', 'cancelled'], true) ? erp_now() : null,
        'updated_by_user_id' => (int) erp_header('X-User-Id', '0') ?: null,
        'updated_at' => erp_now(),
    ], ['id' => (int) $request['id']]);

    erp_update($ERP_DB, 'erp_module_integration_requests', [
        'request_status' => $requestStatus === 'completed' ? 'completed' : ($requestStatus === 'failed' ? 'failed' : 'processing'),
        'response_json' => erp_json($payload),
        'processed_at' => erp_now(),
    ], ['request_id' => (int) $request['id']]);

    foreach ($moduleResult as $record) {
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
            'link_type' => (string) ($record['link_type'] ?? (($record['reference_type'] ?? '') === 'payment_receipt' ? 'receipt' : 'response')),
            'link_status' => 'active',
            'snapshot_json' => erp_json($record),
            'status' => 'active',
            'created_at' => erp_now(),
        ]);
    }

    foreach (($payload['documents'] ?? []) as $doc) {
        if (!is_array($doc)) {
            continue;
        }
        erp_insert($ERP_DB, 'erp_request_module_links', [
            'request_id' => (int) $request['id'],
            'brand_id' => (int) ($request['brand_id'] ?? 0) ?: null,
            'module_key' => (string) ($doc['uploaded_by_module'] ?? erp_header('X-Module-Key', 'finance')),
            'reference_type' => (string) ($doc['document_type'] ?? 'document'),
            'reference_id' => null,
            'reference_no' => (string) ($doc['document_no'] ?? null),
            'link_type' => 'document',
            'link_status' => 'active',
            'snapshot_json' => erp_json($doc),
            'status' => 'active',
            'created_at' => erp_now(),
        ]);
    }

    erp_add_event($ERP_DB, (int) $request['id'], 'request.responded', 'Response posted', $payload, erp_header('X-Module-Key', 'finance'), (int) erp_header('X-User-Id', '0'));
    $ERP_DB->commit();

    erp_response(true, [
        'erp_request_no' => $erpRequestNo,
        'correlation_id' => $request['correlation_id'] ?? '',
        'request_status' => $requestStatus,
        'approval_status' => $approvalStatus,
        'fulfillment_status' => $fulfillmentStatus,
        'payment_status' => $paymentStatus,
        'document_status' => $documentStatus,
    ], 'Response posted.');
} catch (Throwable $e) {
    $ERP_DB->rollback();
    erp_response(false, null, $e->getMessage(), 500);
}
