<?php
/**
 * Factor Documents API — legacy adapter → FactorDocumentService
 *
 * Actions: health|list|get
 * Auth: X-API-Key + actor_user_id for sensitive reads
 * PHP 7.4.33 compatible.
 */
require __DIR__ . '/_bootstrap.php';
factor_api_autoload_app();
date_default_timezone_set('Asia/Kolkata');

$config = factor_api_config();
$input = factor_api_input();
$action = strtolower(trim((string) ($input['action'] ?? 'list')));

if ($action === 'health') {
    factor_api_success(array('api' => 'factor_documents', 'time' => date('c')), 'Factor Documents API is reachable.');
}

factor_api_require_key($config);

$documentId = (int) ($input['document_id'] ?? $input['id'] ?? 0);
$brandId = trim((string) ($input['brand_id'] ?? $input['brand_code'] ?? ''));
$category = strtolower(trim((string) ($input['category'] ?? $input['document_category'] ?? '')));
$db = factor_api_db($config);
$input = factor_api_grid_first_payload($db, $input);
$userId = (int) ($input['user_id'] ?? $input['factor_user_id'] ?? 0);
$actorUserId = (int) ($input['actor_user_id'] ?? 0);
if (trim((string) ($input['grid_id'] ?? '')) !== '' || $documentId <= 0) {
    $subject = factor_api_resolve_subject($db, $input);
    if (!empty($subject['ok'])) {
        $userId = (int) $subject['user_id'];
    } elseif ($documentId <= 0) {
        factor_api_error((string) ($subject['message'] ?? 'GRID ID is required. Access is blocked.'), (int) ($subject['status'] ?? 403), $subject);
    }
} else {
    $userId = 0;
}
if (trim((string) ($input['actor_grid_id'] ?? '')) !== '') {
    $actor = factor_api_resolve_subject($db, array(
        'grid_id' => $input['actor_grid_id'],
    ));
    if (empty($actor['ok'])) {
        factor_api_error((string) ($actor['message'] ?? 'Unknown actor GRID ID.'), (int) ($actor['status'] ?? 422), $actor);
    }
    $actorUserId = (int) $actor['user_id'];
}

if ($userId <= 0 && $documentId <= 0) {
    factor_api_error('grid_id or document_id is required.', 400);
}

$service = new \App\Services\Factor\FactorDocumentService();

if ($action === 'get' && $documentId > 0) {
    $stmt = $db->prepare("SELECT id, document_uuid, user_id, document_type_code, document_type_name, document_category, document_number_last4, verification_status, status FROM user_documents WHERE id = ? AND deleted = 0 LIMIT 1");
    if (!$stmt) {
        factor_api_error('Unable to query documents.', 500);
    }
    $stmt->bind_param('i', $documentId);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : array();
    $stmt->close();
    if (empty($row['id'])) {
        factor_api_error('Document not found.', 404);
    }
    $userId = (int) $row['user_id'];
    $auth = (new \App\Services\Factor\FactorBankService())->assertActor($userId, $actorUserId, $brandId);
    if (empty($auth['ok'])) {
        factor_api_error((string) ($auth['message'] ?? 'Unauthorized.'), 403, $auth);
    }
    factor_api_success($service->maskRow($row), 'Document loaded.');
}

$result = $service->listForUser($userId, $actorUserId, $brandId, $category);
if (empty($result['ok'])) {
    factor_api_error((string) ($result['message'] ?? 'Unauthorized document read.'), 403, $result);
}
factor_api_success($result, 'Documents loaded.');
