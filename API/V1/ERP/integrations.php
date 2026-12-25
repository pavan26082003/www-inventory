<?php
/**
 * ERP Integration request/response/history API
 * Uses existing erp_requests + erp_module_integration_requests + erp_module_events.
 *
 * Actions: health|submit-request|get-request|get-request-status|submit-response|get-response|log-event|history|retry
 * Auth: X-ERP-API-Key / X-API-Key
 * PHP 7.4.33 compatible.
 */
require __DIR__ . '/_bootstrap.php';
date_default_timezone_set('Asia/Kolkata');

$config = erp_api_config();
$input = erp_api_input();
$action = strtolower(trim((string) ($input['action'] ?? 'health')));

if ($action === 'health') {
    erp_api_success(array('api' => 'erp_integrations', 'time' => date('c')), 'ERP Integrations API is reachable.');
}

erp_api_require_key($config);
$db = erp_api_db($config);

if ($action === 'submit-request') {
    $brandId = (int) ($input['brand_id'] ?? 0);
    $brandCode = trim((string) ($input['brand_code'] ?? ''));
    $branchId = trim((string) ($input['branch_id'] ?? ''));
    $source = strtolower(trim((string) ($input['source_module'] ?? 'finance')));
    $target = strtolower(trim((string) ($input['target_module'] ?? 'erp')));
    $requestKey = trim((string) ($input['request_key'] ?? ('module_user_' . time())));
    $title = trim((string) ($input['request_title'] ?? $input['title'] ?? 'Module integration request'));
    $payload = isset($input['payload']) && is_array($input['payload']) ? $input['payload'] : $input;
    $actorUserId = (int) ($input['actor_user_id'] ?? $input['requested_by_user_id'] ?? 0);
    $idempotency = trim((string) ($input['idempotency_key'] ?? ''));
    $now = date('Y-m-d H:i:s');
    $payloadJson = json_encode($payload);

    if ($idempotency !== '') {
        $find = $db->prepare('SELECT id, request_id, request_status FROM erp_module_integration_requests WHERE idempotency_key = ? LIMIT 1');
        if ($find) {
            $find->bind_param('s', $idempotency);
            $find->execute();
            $fres = $find->get_result();
            $frow = $fres ? $fres->fetch_assoc() : array();
            $find->close();
            if (!empty($frow['id'])) {
                erp_api_success(array(
                    'integration_request_id' => (int) $frow['id'],
                    'request_id' => (int) ($frow['request_id'] ?? 0),
                    'request_status' => (string) ($frow['request_status'] ?? ''),
                    'idempotent_replay' => true,
                ), 'Existing integration request returned (idempotent).');
            }
        }
    }

    $reqNo = 'ERP-' . date('YmdHis') . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
    $desc = trim((string) ($input['request_description'] ?? ''));
    $brandNumeric = $brandId > 0 ? $brandId : (ctype_digit($brandCode) ? (int) $brandCode : 0);

    // brand_id i, branch_id s, request_no s, title s, description s,
    // source_module s, target_module s, requested_by i, payload s,
    // created_by i, created_at s, updated_at s, idempotency s, request_key s, submitted_at s
    $insReq = $db->prepare("INSERT INTO erp_requests (
        brand_id, branch_id, request_no, request_title, request_description,
        request_type, source_module, target_module, requested_by_user_id, priority,
        request_status, approval_status, fulfillment_status, request_payload_json, status,
        created_by_user_id, created_at, updated_at, idempotency_key, request_key, submitted_at
    ) VALUES (
        ?, ?, ?, ?, ?,
        'module_integration', ?, ?, ?, 'normal',
        'pending', 'pending', 'pending', ?, 'active',
        ?, ?, ?, ?, ?, ?
    )");
    if (!$insReq) {
        erp_api_error('Unable to create erp_requests row: ' . $db->error, 500);
    }
    $insReq->bind_param(
        'issssssisisssss',
        $brandNumeric,
        $branchId,
        $reqNo,
        $title,
        $desc,
        $source,
        $target,
        $actorUserId,
        $payloadJson,
        $actorUserId,
        $now,
        $now,
        $idempotency,
        $requestKey,
        $now
    );
    if (!$insReq->execute()) {
        $err = $insReq->error;
        $insReq->close();
        erp_api_error('Unable to insert erp_requests: ' . $err, 500);
    }
    $requestId = (int) $insReq->insert_id;
    $insReq->close();

    // request_id i, brand_id i, branch_id s, source s, target s, request_key s,
    // payload s, created_by i, created_at s, idempotency s, updated_at s
    $mir = $db->prepare("INSERT INTO erp_module_integration_requests (
        request_id, brand_id, branch_id, source_module, target_module, request_key,
        request_status, payload_json, created_by_user_id, created_at, idempotency_key, request_type, updated_at
    ) VALUES (?, ?, ?, ?, ?, ?, 'pending', ?, ?, ?, ?, 'module_user', ?)");
    if (!$mir) {
        erp_api_error('Unable to create module integration request: ' . $db->error, 500, array('request_id' => $requestId));
    }
    $mir->bind_param(
        'iisssssisss',
        $requestId,
        $brandNumeric,
        $branchId,
        $source,
        $target,
        $requestKey,
        $payloadJson,
        $actorUserId,
        $now,
        $idempotency,
        $now
    );
    if (!$mir->execute()) {
        $err = $mir->error;
        $mir->close();
        erp_api_error('Unable to insert erp_module_integration_requests: ' . $err, 500, array('request_id' => $requestId));
    }
    $mirId = (int) $mir->insert_id;
    $mir->close();

    erp_api_success(array(
        'request_id' => $requestId,
        'integration_request_id' => $mirId,
        'request_no' => $reqNo,
        'request_status' => 'pending',
        'request_key' => $requestKey,
    ), 'Integration request submitted.');
}

if ($action === 'get-request' || $action === 'get-request-status') {
    $requestId = (int) ($input['request_id'] ?? $input['id'] ?? 0);
    $mirId = (int) ($input['integration_request_id'] ?? 0);
    if ($requestId <= 0 && $mirId <= 0) {
        erp_api_error('request_id or integration_request_id is required.', 422);
    }
    if ($mirId > 0) {
        $stmt = $db->prepare('SELECT * FROM erp_module_integration_requests WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $mirId);
    } else {
        $stmt = $db->prepare('SELECT * FROM erp_module_integration_requests WHERE request_id = ? ORDER BY id DESC LIMIT 1');
        $stmt->bind_param('i', $requestId);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    $mir = $res ? $res->fetch_assoc() : array();
    $stmt->close();
    if (empty($mir['id'])) {
        erp_api_error('Integration request not found.', 404);
    }
    $rid = (int) ($mir['request_id'] ?? 0);
    $req = array();
    if ($rid > 0) {
        $rstmt = $db->prepare('SELECT id, request_no, request_status, approval_status, fulfillment_status, source_module, target_module, created_at, updated_at, last_response_at FROM erp_requests WHERE id = ? LIMIT 1');
        $rstmt->bind_param('i', $rid);
        $rstmt->execute();
        $rres = $rstmt->get_result();
        $req = $rres ? $rres->fetch_assoc() : array();
        $rstmt->close();
    }
    erp_api_success(array(
        'integration_request' => $mir,
        'request' => $req,
        'request_status' => (string) ($mir['request_status'] ?? ($req['request_status'] ?? '')),
    ), 'Integration request loaded.');
}

if ($action === 'submit-response') {
    $mirId = (int) ($input['integration_request_id'] ?? 0);
    $requestId = (int) ($input['request_id'] ?? 0);
    $status = strtolower(trim((string) ($input['request_status'] ?? $input['status'] ?? 'completed')));
    if (!in_array($status, array('pending', 'approved', 'rejected', 'processing', 'completed', 'failed', 'cancelled'), true)) {
        $status = 'completed';
    }
    $response = isset($input['response']) ? $input['response'] : (isset($input['payload']) ? $input['payload'] : array());
    $responseJson = json_encode(is_array($response) ? $response : array('message' => (string) $response));
    $now = date('Y-m-d H:i:s');
    $errorMessage = trim((string) ($input['error_message'] ?? ''));

    if ($mirId <= 0 && $requestId > 0) {
        $find = $db->prepare('SELECT id FROM erp_module_integration_requests WHERE request_id = ? ORDER BY id DESC LIMIT 1');
        $find->bind_param('i', $requestId);
        $find->execute();
        $fres = $find->get_result();
        $frow = $fres ? $fres->fetch_assoc() : array();
        $find->close();
        $mirId = (int) ($frow['id'] ?? 0);
    }
    if ($mirId <= 0) {
        erp_api_error('integration_request_id is required.', 422);
    }

    $upd = $db->prepare("UPDATE erp_module_integration_requests SET request_status = ?, response_json = ?, error_message = ?, processed_at = ?, completed_at = IF(? IN ('completed','approved'), ?, completed_at), failed_at = IF(? = 'failed', ?, failed_at), updated_at = ? WHERE id = ?");
    $upd->bind_param('sssssssssi', $status, $responseJson, $errorMessage, $now, $status, $now, $status, $now, $now, $mirId);
    if (!$upd->execute()) {
        $err = $upd->error;
        $upd->close();
        erp_api_error('Unable to store response: ' . $err, 500);
    }
    $upd->close();

    $get = $db->prepare('SELECT request_id FROM erp_module_integration_requests WHERE id = ? LIMIT 1');
    $get->bind_param('i', $mirId);
    $get->execute();
    $gres = $get->get_result();
    $grow = $gres ? $gres->fetch_assoc() : array();
    $get->close();
    $rid = (int) ($grow['request_id'] ?? 0);
    if ($rid > 0) {
        $rupd = $db->prepare("UPDATE erp_requests SET request_status = ?, response_payload_json = ?, last_response_at = ?, updated_at = ? WHERE id = ?");
        $rupd->bind_param('ssssi', $status, $responseJson, $now, $now, $rid);
        $rupd->execute();
        $rupd->close();
    }

    erp_api_success(array(
        'integration_request_id' => $mirId,
        'request_id' => $rid,
        'request_status' => $status,
    ), 'Integration response stored.');
}

if ($action === 'get-response') {
    $mirId = (int) ($input['integration_request_id'] ?? 0);
    $requestId = (int) ($input['request_id'] ?? 0);
    if ($mirId > 0) {
        $stmt = $db->prepare('SELECT id, request_id, request_status, response_json, error_message, processed_at, completed_at, failed_at FROM erp_module_integration_requests WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $mirId);
    } else {
        $stmt = $db->prepare('SELECT id, request_id, request_status, response_json, error_message, processed_at, completed_at, failed_at FROM erp_module_integration_requests WHERE request_id = ? ORDER BY id DESC LIMIT 1');
        $stmt->bind_param('i', $requestId);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : array();
    $stmt->close();
    if (empty($row['id'])) {
        erp_api_error('Response not found.', 404);
    }
    $decoded = json_decode((string) ($row['response_json'] ?? ''), true);
    $row['response'] = is_array($decoded) ? $decoded : null;
    erp_api_success($row, 'Integration response loaded.');
}

if ($action === 'log-event') {
    $requestId = (int) ($input['request_id'] ?? 0);
    $brandId = (int) ($input['brand_id'] ?? 0);
    $branchId = trim((string) ($input['branch_id'] ?? ''));
    $source = strtolower(trim((string) ($input['source_module'] ?? 'finance')));
    $target = strtolower(trim((string) ($input['target_module'] ?? 'erp')));
    $eventKey = trim((string) ($input['event_key'] ?? 'integration.event'));
    $payloadJson = json_encode(isset($input['payload']) && is_array($input['payload']) ? $input['payload'] : $input);
    $actorUserId = (int) ($input['actor_user_id'] ?? 0);
    $now = date('Y-m-d H:i:s');
    $stmt = $db->prepare("INSERT INTO erp_module_events (request_id, brand_id, branch_id, source_module, target_module, event_key, event_status, payload_json, created_by_user_id, created_at) VALUES (?, ?, ?, ?, ?, ?, 'pending', ?, ?, ?)");
    $stmt->bind_param('iisssssis', $requestId, $brandId, $branchId, $source, $target, $eventKey, $payloadJson, $actorUserId, $now);
    if (!$stmt->execute()) {
        $err = $stmt->error;
        $stmt->close();
        erp_api_error('Unable to log event: ' . $err, 500);
    }
    $eventId = (int) $stmt->insert_id;
    $stmt->close();
    erp_api_success(array('event_id' => $eventId), 'Integration event logged.');
}

if ($action === 'history') {
    $requestId = (int) ($input['request_id'] ?? 0);
    $moduleKey = strtolower(trim((string) ($input['source_module'] ?? $input['module_key'] ?? '')));
    $limit = max(1, min(200, (int) ($input['limit'] ?? 50)));
    if ($requestId > 0) {
        $stmt = $db->prepare('SELECT * FROM erp_module_integration_requests WHERE request_id = ? ORDER BY id DESC LIMIT ?');
        $stmt->bind_param('ii', $requestId, $limit);
    } elseif ($moduleKey !== '') {
        $stmt = $db->prepare('SELECT * FROM erp_module_integration_requests WHERE source_module = ? OR target_module = ? ORDER BY id DESC LIMIT ?');
        $stmt->bind_param('ssi', $moduleKey, $moduleKey, $limit);
    } else {
        $stmt = $db->prepare('SELECT * FROM erp_module_integration_requests ORDER BY id DESC LIMIT ?');
        $stmt->bind_param('i', $limit);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = array();
    while ($res && ($row = $res->fetch_assoc())) {
        $rows[] = $row;
    }
    $stmt->close();
    erp_api_success(array('history' => $rows, 'count' => count($rows)), 'Integration history loaded.');
}

if ($action === 'retry') {
    $mirId = (int) ($input['integration_request_id'] ?? 0);
    if ($mirId <= 0) {
        erp_api_error('integration_request_id is required.', 422);
    }
    $stmt = $db->prepare("SELECT * FROM erp_module_integration_requests WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $mirId);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : array();
    $stmt->close();
    if (empty($row['id'])) {
        erp_api_error('Integration request not found.', 404);
    }
    $status = strtolower((string) ($row['request_status'] ?? ''));
    if (!in_array($status, array('failed', 'cancelled'), true) && empty($input['force'])) {
        erp_api_error('Only failed/cancelled requests may be retried without force=1.', 422, array('request_status' => $status));
    }
    $now = date('Y-m-d H:i:s');
    $retry = (int) ($row['retry_count'] ?? 0) + 1;
    $upd = $db->prepare("UPDATE erp_module_integration_requests SET request_status = 'pending', retry_count = ?, error_message = NULL, failed_at = NULL, updated_at = ? WHERE id = ?");
    $upd->bind_param('isi', $retry, $now, $mirId);
    $upd->execute();
    $upd->close();

    // Attempt history when table present
    $check = $db->query("SHOW TABLES LIKE 'erp_integration_attempt_history'");
    if ($check && $check->num_rows > 0) {
        $hist = $db->prepare("INSERT INTO erp_integration_attempt_history (message_id, attempt_no, outcome, is_transient, error_message, created_at) VALUES (?, ?, 'retry_queued', 1, 'Authorized retry', ?)");
        if ($hist) {
            $hist->bind_param('iis', $mirId, $retry, $now);
            $hist->execute();
            $hist->close();
        }
    }

    erp_api_success(array(
        'integration_request_id' => $mirId,
        'request_status' => 'pending',
        'retry_count' => $retry,
    ), 'Integration request queued for retry.');
}

erp_api_error('Unsupported integrations action.', 400, array('action' => $action));
