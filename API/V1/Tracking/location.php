<?php

declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

$payload = tracking_request_payload();
$action = tracking_action('store');
$actor = tracking_require_actor($payload);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'batch') {
    $batchSessionId = tracking_positive_int($payload, array('session_id'));
    tracking_require_session_owner($batchSessionId, $actor);
    $data = tracking_batch_locations($actor, $payload);
    tracking_json_response(true, 'Location batch processed.', $data);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $locSessionId = tracking_positive_int($payload, array('session_id'));
    tracking_require_session_owner($locSessionId, $actor);
    $result = tracking_record_location($actor, $payload);
    if (empty($result['success'])) {
        if ((string) ($result['message'] ?? '') === 'Tracking session is not active.') {
            $result['reason'] = 'session_inactive';
        }
        tracking_json_response(false, (string) ($result['message'] ?? 'Unable to save location.'), $result, !empty($result['retryable']) ? 503 : 400);
    }
    tracking_json_response(true, (string) ($result['message'] ?? 'Location saved.'), $result);
}

if ($action === 'live') {
    // Scoped live sessions — actor sees only their own or managed employees.
    $sessions = tracking_live_sessions_scoped($actor, $payload);
    tracking_json_response(true, 'Live sessions loaded.', array('sessions' => $sessions));
}

if ($action === 'route') {
    $sessionId = tracking_positive_int($payload, array('session_id', 'id'));
    if ($sessionId <= 0) {
        tracking_json_response(false, 'Missing session_id.', array(), 400);
    }
    // Ownership / manager scope required.
    $owned = tracking_require_session_read_access($sessionId, $actor);
    tracking_reject_presence_as_work_evidence($owned);
    $limit = tracking_positive_int($payload, array('limit')) ?: 1000;
    tracking_json_response(true, 'Route loaded.', tracking_route_data($sessionId, $limit));
}

tracking_json_response(false, 'Unsupported location action.', array('action' => $action), 404);
