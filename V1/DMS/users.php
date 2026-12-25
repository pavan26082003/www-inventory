<?php
/**
 * DMS User API proxy.
 *
 * Endpoints:
 * GET /API/V1/dms/users.php?action=health
 * GET /API/V1/dms/users.php?action=me
 * GET /API/V1/dms/users.php?action=user&user_id=177
 * GET /API/V1/dms/users.php?action=verify&user_id=177&email=user@example.com&mobile=9876543210
 * GET /API/V1/dms/users.php?action=users&page=1&limit=25&search=praful
 *
 * action=user, action=verify and action=users require X-DMS-API-Key.
 * action=me uses the authenticated website session cookie.
 * PHP 7.4.33 compatible.
 */

$config = require __DIR__ . '/config.php';
require_once __DIR__ . '/main_user_api_client.php';

date_default_timezone_set('Asia/Kolkata');

function dms_json_response(array $payload, $statusCode)
{
    http_response_code((int) $statusCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function dms_success($data, $message, $statusCode)
{
    dms_json_response(array(
        'success' => true,
        'message' => $message,
        'data' => $data,
        'source' => 'universal_main_user_api',
        'timestamp' => date('c'),
    ), $statusCode);
}

function dms_error($message, $statusCode, $details)
{
    $payload = array(
        'success' => false,
        'message' => $message,
        'timestamp' => date('c'),
    );

    if ($details !== null) {
        $payload['details'] = $details;
    }

    dms_json_response($payload, $statusCode);
}

function dms_request_header($name)
{
    $serverKey = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
    if (isset($_SERVER[$serverKey])) {
        return trim((string) $_SERVER[$serverKey]);
    }

    if (function_exists('getallheaders')) {
        $headers = getallheaders();
        foreach ($headers as $headerName => $headerValue) {
            if (strcasecmp((string) $headerName, $name) === 0) {
                return trim((string) $headerValue);
            }
        }
    }

    return '';
}

function dms_request_data()
{
    $data = $_GET;

    if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $contentType = isset($_SERVER['CONTENT_TYPE']) ? strtolower((string) $_SERVER['CONTENT_TYPE']) : '';
        if (strpos($contentType, 'application/json') !== false) {
            $decoded = json_decode((string) file_get_contents('php://input'), true);
            if (is_array($decoded)) {
                $data = array_merge($data, $decoded);
            }
        } else {
            $data = array_merge($data, $_POST);
        }
    }

    return $data;
}

function dms_require_api_key(array $config)
{
    $expected = isset($config['dms_api_key']) ? trim((string) $config['dms_api_key']) : '';
    $provided = dms_request_header('X-DMS-API-Key');

    // Query-string keys remain supported for legacy server tests only. Production
    // callers should always use the request header so keys do not enter access logs.
    if ($provided === '' && isset($_GET['api_key'])) {
        $provided = trim((string) $_GET['api_key']);
    }

    if ($expected === '' || $provided === '' || !hash_equals($expected, $provided)) {
        dms_error('A valid X-DMS-API-Key header is required.', 401, null);
    }
}

function dms_phone_digits($phone)
{
    return preg_replace('/\D+/', '', (string) $phone) ?: '';
}

function dms_phones_match($first, $second)
{
    $first = dms_phone_digits($first);
    $second = dms_phone_digits($second);

    if ($first === '' || $second === '') {
        return false;
    }
    if ($first === $second) {
        return true;
    }

    return strlen($first) >= 10 && strlen($second) >= 10 && substr($first, -10) === substr($second, -10);
}

function dms_extract_user($data)
{
    if (!is_array($data)) {
        return array();
    }

    $candidates = array($data);
    foreach (array('user', 'current_user', 'account', 'profile', 'item', 'record') as $key) {
        if (isset($data[$key]) && is_array($data[$key])) {
            $candidates[] = $data[$key];
        }
    }
    if (isset($data['data']) && is_array($data['data'])) {
        $candidates[] = $data['data'];
        foreach (array('user', 'current_user', 'account', 'profile') as $key) {
            if (isset($data['data'][$key]) && is_array($data['data'][$key])) {
                $candidates[] = $data['data'][$key];
            }
        }
    }

    foreach ($candidates as $candidate) {
        $id = (int) ($candidate['id'] ?? $candidate['user_id'] ?? $candidate['factor_user_id'] ?? $candidate['external_user_id'] ?? 0);
        $email = trim((string) ($candidate['email'] ?? $candidate['user_email'] ?? $candidate['external_email'] ?? ''));
        if ($id > 0 || $email !== '') {
            return $candidate;
        }
    }

    return array();
}

function dms_user_is_usable(array $user)
{
    if ((int) ($user['deleted'] ?? $user['is_deleted'] ?? 0) === 1) {
        return false;
    }
    if ((int) ($user['disable_login'] ?? $user['login_disabled'] ?? 0) === 1) {
        return false;
    }
    if (array_key_exists('can_login', $user) && (int) $user['can_login'] === 0) {
        return false;
    }
    if (array_key_exists('is_active', $user) && (int) $user['is_active'] === 0) {
        return false;
    }

    $status = strtolower(trim((string) ($user['status'] ?? $user['user_status'] ?? $user['account_status'] ?? 'active')));
    return !in_array($status, array('inactive', 'blocked', 'disabled', 'deleted', 'suspended', 'rejected', '0'), true);
}

$origin = isset($_SERVER['HTTP_ORIGIN']) ? trim((string) $_SERVER['HTTP_ORIGIN']) : '';
$allowedOrigins = isset($config['allowed_origins']) && is_array($config['allowed_origins']) ? $config['allowed_origins'] : array();

if ($origin !== '' && in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true');
    header('Vary: Origin');
}

header('Access-Control-Allow-Headers: Content-Type, X-DMS-API-Key');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

$requestMethod = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
if ($requestMethod === 'OPTIONS') {
    http_response_code(204);
    exit;
}
if (!in_array($requestMethod, array('GET', 'POST'), true)) {
    dms_error('Only GET and POST requests are supported.', 405, null);
}

try {
    $request = dms_request_data();
    $action = isset($request['action']) ? strtolower(trim((string) $request['action'])) : 'user';

    if ($action === 'health') {
        $upstream = dms_main_api_request($config, array('action' => 'health'), false);
        $body = $upstream['body'];
        if (empty($body['success'])) {
            dms_error(
                isset($body['message']) ? (string) $body['message'] : 'Main User API health check failed.',
                $upstream['status_code'],
                isset($body['details']) ? $body['details'] : null
            );
        }

        dms_success(array(
            'dms_api' => 'ok',
            'main_user_api' => isset($body['data']) ? $body['data'] : array('status' => 'ok'),
        ), 'DMS User API is working.', 200);
    }

    if ($action === 'me') {
        $upstream = dms_main_api_request($config, array('action' => 'me'), true);
    } elseif ($action === 'user' || $action === 'verify') {
        dms_require_api_key($config);

        $userId = isset($request['user_id']) ? (int) $request['user_id'] : (isset($request['id']) ? (int) $request['id'] : 0);
        if ($userId <= 0) {
            dms_error('A valid user_id is required.', 422, null);
        }

        $upstream = dms_main_api_request($config, array(
            'action' => 'user',
            'user_id' => $userId,
        ), false);
    } elseif ($action === 'users') {
        dms_require_api_key($config);
        $parameters = array(
            'action' => 'users',
            'page' => isset($request['page']) ? max(1, (int) $request['page']) : 1,
            'limit' => isset($request['limit']) ? max(1, min(100, (int) $request['limit'])) : 25,
        );
        if (isset($request['search']) && trim((string) $request['search']) !== '') {
            $parameters['search'] = trim((string) $request['search']);
        }
        if (isset($request['status']) && trim((string) $request['status']) !== '') {
            $parameters['status'] = trim((string) $request['status']);
        }
        if (!empty($request['include_deleted'])) {
            $parameters['include_deleted'] = 1;
        }
        $upstream = dms_main_api_request($config, $parameters, false);
    } else {
        dms_error('Unknown action. Use health, me, user, verify, or users.', 404, array('action' => $action));
    }

    $body = $upstream['body'];
    $statusCode = isset($upstream['status_code']) ? (int) $upstream['status_code'] : 502;
    if (empty($body['success'])) {
        dms_error(
            isset($body['message']) ? (string) $body['message'] : 'Main User API request failed.',
            $statusCode,
            isset($body['details']) ? $body['details'] : null
        );
    }

    $data = isset($body['data']) ? $body['data'] : null;

    if ($action === 'verify') {
        $email = strtolower(trim((string) ($request['email'] ?? $request['efactor_email'] ?? '')));
        $mobile = trim((string) ($request['mobile'] ?? $request['efactor_mobile'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen(dms_phone_digits($mobile)) < 8) {
            dms_error('A valid email and mobile number are required for verification.', 422, null);
        }

        $user = dms_extract_user($data);
        if (empty($user)) {
            dms_error('The Main User API response did not contain a user record.', 502, null);
        }

        $storedEmail = strtolower(trim((string) ($user['email'] ?? $user['user_email'] ?? $user['external_email'] ?? '')));
        $storedMobile = (string) ($user['phone'] ?? $user['mobile'] ?? $user['phone_number'] ?? $user['contact_no'] ?? '');
        if ($storedEmail !== $email || !dms_phones_match($storedMobile, $mobile)) {
            dms_error('The user ID, email and mobile number do not belong to the same eFactor account.', 404, null);
        }

        dms_success(array(
            'found' => true,
            'usable' => dms_user_is_usable($user),
            'user' => $user,
        ), dms_user_is_usable($user) ? 'eFactor user verified.' : 'eFactor user found, but login is not active.', 200);
    }

    dms_success(
        $data,
        isset($body['message']) ? (string) $body['message'] : 'User data fetched successfully.',
        $statusCode >= 200 && $statusCode < 300 ? $statusCode : 200
    );
} catch (Throwable $exception) {
    dms_error(
        'The DMS User API request failed.',
        500,
        !empty($config['debug']) ? array('error' => $exception->getMessage()) : null
    );
}
