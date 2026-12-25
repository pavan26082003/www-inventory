<?php
/**
 * Factor Profile API — permitted personal details
 *
 * Actions: health|get
 * Auth: X-API-Key
 * PHP 7.4.33 compatible.
 */
require __DIR__ . '/_bootstrap.php';
date_default_timezone_set('Asia/Kolkata');

$config = factor_api_config();
$input = factor_api_input();
$action = strtolower(trim((string) ($input['action'] ?? 'get')));

if ($action === 'health') {
    factor_api_success(array('api' => 'factor_profile', 'time' => date('c')), 'Factor Profile API is reachable.');
}

factor_api_require_key($config);
$db = factor_api_db($config);

$subject = factor_api_resolve_subject($db, $input);
if (empty($subject['ok'])) {
    factor_api_error((string) ($subject['message'] ?? 'grid_id or email is required.'), (int) ($subject['status'] ?? 400), $subject);
}

$row = $subject['row'];
if (empty($row['id'])) {
    factor_api_error('Factor user not found.', 404);
}

$user = factor_api_normalize_user($row);
$profile = array(
    'user_id' => (int) $user['id'],
    'factor_user_id' => (int) $user['id'],
    'grid_id' => $user['grid_id'],
    'first_name' => (string) $user['first_name'],
    'last_name' => (string) $user['last_name'],
    'display_name' => (string) $user['display_name'],
    'email' => (string) $user['email'],
    'phone' => (string) $user['phone'],
    'job_title' => (string) ($user['job_title'] ?? ''),
    'address' => (string) ($user['address'] ?? ''),
    'photo' => (string) ($user['photo'] ?? ''),
    'status' => (string) $user['status'],
    'identity_status' => (string) $user['identity_status'],
    'email_verified' => (int) $user['email_verified'],
    'is_active' => (int) $user['is_active'],
);

factor_api_success($profile, 'Profile loaded.');
