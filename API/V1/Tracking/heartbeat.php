<?php

declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

$payload = tracking_request_payload();
$actor = tracking_require_actor($payload);
$sessionId = tracking_positive_int($payload, array('session_id'));

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    tracking_json_response(false, 'Heartbeat endpoint requires POST.', array(), 405);
}

if ($sessionId <= 0) {
    tracking_json_response(false, 'Missing session_id.', array(), 400);
}

$session = tracking_require_session_owner($sessionId, $actor);
if (!in_array((string) ($session['status'] ?? ''), array('active', 'paused'), true)) {
    tracking_json_response(false, 'Tracking session is not active.', array(
        'reason' => 'session_inactive',
        'session_status' => (string) ($session['status'] ?? ''),
    ), 409);
}

$now = tracking_now();
$sentValue = tracking_string($payload,array('sent_at_device'));
// Legacy native heartbeat has no provider in some builds: infer UTC only for a 5.5-hour skew close to receipt.
$sent = $sentValue !== '' ? trkv2_time($sentValue,tracking_string($payload,array('provider'),'browser_gps')) : null;
if ($sent && !preg_match('/(?:Z|[+-]\d{2}:\d{2})$/',$sentValue) && !isset($payload['provider'])) {
    $utc = trkv2_parse($sentValue,'UTC');
    if ($utc && abs(time()-$utc->getTimestamp()) <= 300 && abs(time()-$sent->getTimestamp()) > 18000) $sent = $utc;
}
if ($sentValue !== '' && (!$sent || $sent->getTimestamp()>time()+60)) tracking_json_response(false,'Invalid heartbeat timestamp.',array('reason'=>'invalid_timestamp'),400);
$heartbeatId = tracking_insert('tracking_heartbeats', array(
    'session_id' => $sessionId,
    'subject_id' => 0,
    'factor_user_id' => (int) ($session['factor_user_id'] ?? $actor['factor_user_id'] ?? 0),
    'grid_id' => tracking_nullable_string($session['grid_id'] ?? ''),
    'app_state' => tracking_string($payload, array('app_state'), 'foreground'),
    'network_state' => tracking_string($payload, array('network_state'), 'unknown'),
    'battery_level' => tracking_positive_int($payload, array('battery_level')) ?: null,
    'is_charging' => !empty($payload['is_charging']) ? 1 : 0,
    'gps_permission_state' => tracking_nullable_string($payload['gps_permission_state'] ?? 'unknown'),
    'location_permission_state' => tracking_nullable_string($payload['location_permission_state'] ?? 'unknown'),
    'last_location_id' => tracking_positive_int($payload, array('last_location_id')) ?: null,
    'sent_at_device' => $sent ? trkv2_wall($sent) : null,
    'received_at_server' => $now,
    'payload_json' => tracking_json_or_null($payload),
    'created_at' => $now,
));

tracking_update('tracking_sessions', array(
    'last_heartbeat_at' => $now,
    'updated_at' => $now,
), array('id' => $sessionId));

tracking_json_response(true, 'Heartbeat saved.', array('heartbeat_id' => $heartbeatId));
