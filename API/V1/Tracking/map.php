<?php

declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

$payload = tracking_request_payload();
$action = tracking_action('live');
$actor = tracking_require_actor($payload);

// Evidence summary — session-scoped read (ownership or manager scope enforced).
if (in_array($action, array('summary', 'evidence-summary'), true)) {
    $sessionId = tracking_positive_int($payload, array('session_id', 'id'));
    if ($sessionId > 0) {
        tracking_require_session_read_access($sessionId, $actor);
        $summary = tracking_evidence_summary($sessionId, tracking_positive_int($payload, array('limit')) ?: 5000);
    } else {
        // Reference-based lookup — verify actor owns or manages the resolved session.
        $summary = tracking_evidence_summary_for_actor($actor, $payload);
    }
    tracking_json_response(true, 'Tracking evidence summary loaded.', $summary);
}

if (in_array($action, array('reference-summary', 'reference-evidence'), true)) {
    $summary = tracking_evidence_summary_for_actor($actor, $payload);
    tracking_json_response(true, 'Tracking reference evidence summary loaded.', $summary);
}

// Live sessions — scoped to actor's brand + manager scope. Never global.
if ($action === 'live') {
    $sessions = tracking_live_sessions_scoped($actor, $payload);
    tracking_json_response(true, 'Live sessions loaded.', array('sessions' => $sessions));
}

// Route — session ownership / manager scope required.
if ($action === 'route') {
    $sessionId = tracking_positive_int($payload, array('session_id', 'id'));
    if ($sessionId <= 0) {
        tracking_json_response(false, 'Missing session_id.', array(), 400);
    }
    tracking_require_session_read_access($sessionId, $actor);
    $limit = tracking_positive_int($payload, array('limit')) ?: 1000;
    tracking_json_response(true, 'Route loaded.', tracking_route_data($sessionId, $limit));
}

// Events — session ownership / manager scope required.
if ($action === 'events') {
    $sessionId = tracking_positive_int($payload, array('session_id', 'id'));
    if ($sessionId <= 0) {
        tracking_json_response(false, 'Missing session_id.', array(), 400);
    }
    tracking_require_session_read_access($sessionId, $actor);
    $events = tracking_fetch_all('SELECT * FROM tracking_events WHERE session_id = ? ORDER BY event_at ASC, id ASC', array($sessionId));
    tracking_json_response(true, 'Events loaded.', array('events' => $events));
}

// Exceptions — session ownership / manager scope required.
if ($action === 'exceptions') {
    $sessionId = tracking_positive_int($payload, array('session_id', 'id'));
    if ($sessionId <= 0) {
        tracking_json_response(false, 'Missing session_id.', array(), 400);
    }
    tracking_require_session_read_access($sessionId, $actor);
    $exceptions = tracking_fetch_all('SELECT * FROM tracking_exceptions WHERE session_id = ? ORDER BY started_at ASC, id ASC', array($sessionId));
    tracking_json_response(true, 'Exceptions loaded.', array('exceptions' => $exceptions));
}

tracking_json_response(false, 'Unsupported map action.', array('action' => $action), 404);
