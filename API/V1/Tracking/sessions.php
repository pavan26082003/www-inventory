<?php

declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

$payload = tracking_request_payload();
$action = tracking_action('show');

if ($_SERVER['REQUEST_METHOD'] === 'GET' && in_array($action, array('ping', 'health'), true)) {
    tracking_json_response(true, 'Tracking sessions API is reachable.', array(
        'api' => 'tracking_sessions',
        'time' => tracking_now(),
    ));
}

$actor = tracking_require_actor($payload);


if (in_array($action, array('evidence-summary', 'summary'), true)) {
    $sessionId = tracking_positive_int($payload, array('session_id', 'id'));
    if ($sessionId > 0) {
        $owned = tracking_require_session_read_access($sessionId, $actor);
        tracking_reject_presence_as_work_evidence($owned);
        $summary = tracking_evidence_summary($sessionId, tracking_positive_int($payload, array('limit')) ?: 5000);
    } else {
        $refType = tracking_string($payload, array('reference_type'));
        if ($refType === 'hrms_work_presence') {
            tracking_json_response(false, 'Work Presence is operational telemetry and cannot be used as Field Operations work evidence.', array(), 403);
        }
        $summary = tracking_evidence_summary_for_actor($actor, $payload);
    }
    tracking_json_response(true, 'Tracking evidence summary loaded.', $summary);
}

if (in_array($action, array('reference-summary', 'reference-evidence'), true)) {
    $refType = tracking_string($payload, array('reference_type'));
    if ($refType === 'hrms_work_presence') {
        tracking_json_response(false, 'Work Presence is operational telemetry and cannot be used as Field Operations work evidence.', array(), 403);
    }
    $summary = tracking_evidence_summary_for_actor($actor, $payload);
    tracking_json_response(true, 'Tracking reference evidence summary loaded.', $summary);
}

if (in_array($action, array('force-close-stale', 'close-stale', 'cleanup'), true)) {
    // Restrict stale-close to the actor's own brand only. Never global.
    $cleanPayload = $payload;
    $cleanPayload['brand_id'] = tracking_org_id($actor['brand_id'] ?? '');
    if ($cleanPayload['brand_id'] === '') tracking_json_response(false, 'Brand scope required.', array(), 403);
    tracking_json_response(false, 'Manual bulk cleanup is disabled; use authorized session lifecycle.', array(), 403);

}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'start') {
    $data = tracking_start_session($actor, $payload);
    tracking_json_response(!isset($data['success']) || $data['success'] !== false, (string)($data['message'] ?? 'Tracking session started.'), $data, isset($data['success']) && $data['success'] === false ? 400 : 200);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'stop') {
    $stopSessionId = tracking_positive_int($payload, array('session_id', 'id'));
    tracking_require_session_owner($stopSessionId, $actor);
    $data = tracking_stop_session($payload);
    tracking_json_response(true, 'Tracking session stopped.', $data);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'pause') {
    $sessionId = tracking_positive_int($payload, array('session_id', 'id'));
    tracking_require_session_owner($sessionId, $actor);
    $data = tracking_change_session_status($sessionId, 'paused');
    tracking_json_response(true, 'Tracking session paused.', $data);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'resume') {
    $sessionId = tracking_positive_int($payload, array('session_id', 'id'));
    tracking_require_session_owner($sessionId, $actor);
    $data = tracking_change_session_status($sessionId, 'active');
    tracking_json_response(true, 'Tracking session resumed.', $data);
}

// Default action: show a single session. Requires ownership / manager scope.
$sessionId = tracking_positive_int($payload, array('session_id', 'id'));
if ($sessionId <= 0) {
    tracking_json_response(false, 'Missing session_id.', array(), 400);
}

$session = tracking_require_session_read_access($sessionId, $actor);
$session = array_merge($session, tracking_fresh_gps_status($session));
tracking_json_response(true, 'Tracking session loaded.', array('session' => $session));
