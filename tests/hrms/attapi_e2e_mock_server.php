<?php
/**
 * Temporary Attendance HTTP API mock for ATTAPI_E2E tests and Postman live demos.
 * Run: php -S 127.0.0.1:8765 tests/hrms/attapi_e2e_mock_server.php
 * PHP 7.4 compatible.
 */

$stateFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'attapi_e2e_mock_state.json';
$ackFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'attapi_e2e_mock_acks.json';

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$query = array();
parse_str((string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_QUERY) ?: ''), $query);

header('Content-Type: application/json; charset=utf-8');

$defaultState = function () {
    return array(
        'mode' => 'ok',
        'events' => array(),
        'pages' => null,
        'force_http' => 0,
        'invalid_json' => false,
        'success_false' => false,
        'sleep_ms' => 0,
    );
};

$loadState = function () use ($stateFile, $defaultState) {
    if (!is_file($stateFile)) {
        return $defaultState();
    }
    $decoded = json_decode((string) file_get_contents($stateFile), true);
    return is_array($decoded) ? array_merge($defaultState(), $decoded) : $defaultState();
};

$saveState = function (array $state) use ($stateFile) {
    file_put_contents($stateFile, json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
};

$clearAcks = function () use ($ackFile) {
    if (is_file($ackFile)) {
        @unlink($ackFile);
    }
};

$appendAck = function (array $payload) use ($ackFile) {
    $existing = array();
    if (is_file($ackFile)) {
        $decoded = json_decode((string) file_get_contents($ackFile), true);
        if (is_array($decoded)) {
            $existing = $decoded;
        }
    }
    $existing[] = array(
        'received_at' => date('c'),
        'payload' => $payload,
    );
    file_put_contents($ackFile, json_encode($existing, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
};

$isMockControlRoute = function ($path) {
    return strpos((string) $path, '/__mock/') === 0;
};

// Mock-control routes always bypass forced-error simulation so Postman can recover.
if ($uri === '/__mock/reset' && ($method === 'POST' || $method === 'GET')) {
    $saveState($defaultState());
    $clearAcks();
    echo json_encode(array('success' => true, 'message' => 'Mock reset'));
    return;
}

if ($uri === '/__mock/configure' && $method === 'POST') {
    $raw = file_get_contents('php://input');
    $decoded = json_decode((string) $raw, true);
    if (!is_array($decoded)) {
        http_response_code(400);
        echo json_encode(array('success' => false, 'message' => 'Invalid configure payload'));
        return;
    }
    $next = array_merge($loadState(), $decoded);
    if (array_key_exists('pages', $decoded) && $decoded['pages'] === null) {
        $next['pages'] = null;
    }
    $saveState($next);
    if (empty($decoded['keep_acks'])) {
        $clearAcks();
    }
    echo json_encode(array('success' => true, 'message' => 'Mock configured'));
    return;
}

if ($uri === '/__mock/acks' && $method === 'GET') {
    $acks = array();
    if (is_file($ackFile)) {
        $decoded = json_decode((string) file_get_contents($ackFile), true);
        if (is_array($decoded)) {
            $acks = $decoded;
        }
    }
    echo json_encode(array('success' => true, 'data' => $acks));
    return;
}

$state = $loadState();

$sleepMs = (int) ($state['sleep_ms'] ?? 0);
if ($sleepMs > 0 && !$isMockControlRoute($uri)) {
    usleep($sleepMs * 1000);
}

$forceHttp = (int) ($state['force_http'] ?? 0);
if ($forceHttp >= 400 && !$isMockControlRoute($uri)) {
    http_response_code($forceHttp);
    if (!empty($state['invalid_json'])) {
        echo '{not-json';
        return;
    }
    echo json_encode(array('success' => false, 'message' => 'Forced HTTP ' . $forceHttp));
    return;
}

if (!empty($state['invalid_json']) && $uri === '/api/v1/attendance/events') {
    http_response_code(200);
    echo '{broken';
    return;
}

if ($uri === '/api/v1/attendance/health' && $method === 'GET') {
    if (!empty($state['success_false'])) {
        http_response_code(200);
        echo json_encode(array('success' => false, 'message' => 'Forced unhealthy'));
        return;
    }
    echo json_encode(array(
        'success' => true,
        'service' => 'attendance',
        'status' => 'healthy',
        'message' => 'ATTAPI mock healthy',
        'data' => array('service' => 'attendance', 'status' => 'healthy'),
    ));
    return;
}

if ($uri === '/api/v1/attendance/events' && $method === 'GET') {
    if (!empty($state['success_false'])) {
        echo json_encode(array('success' => false, 'message' => 'Forced events failure'));
        return;
    }

    if (isset($state['pages']) && is_array($state['pages'])) {
        $afterId = isset($query['after_id']) ? (int) $query['after_id'] : 0;
        $page = null;
        foreach ($state['pages'] as $candidate) {
            $cursorStart = (int) ($candidate['after_id'] ?? 0);
            if ($cursorStart === $afterId) {
                $page = $candidate;
                break;
            }
        }
        if ($page === null) {
            $page = array(
                'events' => array(),
                'has_more' => false,
                'next_cursor' => $afterId,
            );
        }
        echo json_encode(array(
            'success' => true,
            'data' => array('events' => $page['events']),
            'pagination' => array(
                'has_more' => !empty($page['has_more']),
                'next_cursor' => $page['next_cursor'] ?? null,
                'limit' => isset($query['limit']) ? (int) $query['limit'] : 500,
            ),
        ));
        return;
    }

    $events = isset($state['events']) && is_array($state['events']) ? $state['events'] : array();
    $filtered = array();
    foreach ($events as $event) {
        if (!is_array($event)) {
            continue;
        }
        if (isset($query['brand_id']) && (string) $query['brand_id'] !== ''
            && (string) ($event['factor_brand_id'] ?? '') !== (string) $query['brand_id']) {
            continue;
        }
        if (isset($query['branch_id']) && (string) $query['branch_id'] !== '' && (int) $query['branch_id'] > 0
            && (int) ($event['factor_branch_id'] ?? 0) !== (int) $query['branch_id']) {
            continue;
        }
        if (isset($query['factor_user_id']) && (int) $query['factor_user_id'] > 0
            && (int) ($event['factor_user_id'] ?? 0) !== (int) $query['factor_user_id']) {
            continue;
        }
        if (isset($query['date']) && $query['date'] !== '') {
            $eventDate = substr((string) ($event['event_at'] ?? ''), 0, 10);
            if ($eventDate !== (string) $query['date']) {
                continue;
            }
        }
        if (isset($query['from']) && $query['from'] !== '') {
            $eventDate = substr((string) ($event['event_at'] ?? ''), 0, 10);
            if ($eventDate < (string) $query['from']) {
                continue;
            }
        }
        if (isset($query['to']) && $query['to'] !== '') {
            $eventDate = substr((string) ($event['event_at'] ?? ''), 0, 10);
            if ($eventDate > (string) $query['to']) {
                continue;
            }
        }
        if (isset($query['after_id']) && (int) $query['after_id'] > 0
            && (int) ($event['event_id'] ?? 0) <= (int) $query['after_id']) {
            continue;
        }
        $filtered[] = $event;
    }

    $limit = isset($query['limit']) ? max(1, (int) $query['limit']) : 500;
    $slice = array_slice($filtered, 0, $limit);
    $hasMore = count($filtered) > count($slice);
    $nextCursor = null;
    if (!empty($slice)) {
        $last = $slice[count($slice) - 1];
        $nextCursor = (int) ($last['event_id'] ?? 0);
    }

    echo json_encode(array(
        'success' => true,
        'data' => array('events' => $slice),
        'pagination' => array(
            'has_more' => $hasMore,
            'next_cursor' => $nextCursor,
            'limit' => $limit,
        ),
        'debug_query' => $query,
    ));
    return;
}

if ($uri === '/api/v1/attendance/events/acknowledge' && $method === 'POST') {
    $raw = file_get_contents('php://input');
    $decoded = json_decode((string) $raw, true);
    $appendAck(is_array($decoded) ? $decoded : array('raw' => $raw));
    echo json_encode(array(
        'success' => true,
        'message' => 'Acknowledgements accepted',
        'data' => array('count' => is_array($decoded['events'] ?? null) ? count($decoded['events']) : 0),
    ));
    return;
}

http_response_code(404);
echo json_encode(array('success' => false, 'message' => 'Mock route not found: ' . $uri));
