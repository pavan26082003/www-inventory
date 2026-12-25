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
$status = $payload['status'] ?? [];
$approval = $payload['approval'] ?? [];
$approvalStatus = (string) ($approval['approval_status'] ?? $status['approval_status'] ?? 'approved');
$requestStatus = (string) ($status['request_status'] ?? ($approvalStatus === 'approved' ? 'approved' : 'rejected'));
$paymentStatus = (string) ($status['payment_status'] ?? ($approvalStatus === 'approved' ? 'ready' : 'cancelled'));
$fulfillmentStatus = (string) ($status['fulfillment_status'] ?? ($approvalStatus === 'approved' ? 'in_progress' : 'cancelled'));

erp_update($ERP_DB, 'erp_requests', [
    'request_status' => $requestStatus,
    'approval_status' => $approvalStatus,
    'fulfillment_status' => $fulfillmentStatus,
    'payment_status' => $paymentStatus,
    'approved_at' => $approvalStatus === 'approved' ? erp_now() : null,
    'rejected_at' => $approvalStatus === 'rejected' ? erp_now() : null,
    'updated_by_user_id' => (int) erp_header('X-User-Id', '0') ?: null,
    'updated_at' => erp_now(),
], ['id' => (int) $request['id']]);

erp_add_event($ERP_DB, (int) $request['id'], 'request.approval.' . $approvalStatus, 'Approval ' . $approvalStatus, $payload, erp_header('X-Module-Key', 'finance'), (int) erp_header('X-User-Id', '0'));

erp_response(true, [
    'erp_request_no' => $erpRequestNo,
    'request_status' => $requestStatus,
    'approval_status' => $approvalStatus,
    'payment_status' => $paymentStatus,
], 'Approval updated.');
