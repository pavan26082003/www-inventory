<?php
/**
 * Factor Membership API — legacy adapter → FactorMembershipVerificationService
 *
 * GET/POST action=health|check|list
 * Auth: X-API-Key
 * PHP 7.4.33 compatible.
 */
require __DIR__ . '/_bootstrap.php';
factor_api_autoload_app();
date_default_timezone_set('Asia/Kolkata');

$config = factor_api_config();
$input = factor_api_input();
$action = strtolower(trim((string) ($input['action'] ?? 'check')));

if ($action === 'health') {
    factor_api_success(array('api' => 'factor_membership', 'time' => date('c')), 'Factor Membership API is reachable.');
}

factor_api_require_key($config);
$service = new \App\Services\Factor\FactorMembershipVerificationService();
$db = factor_api_db($config);
$input = factor_api_grid_first_payload($db, $input);

$subject = \App\Services\Factor\FactorRequestIdentity::resolveSubject($input);
if (empty($subject['ok'])) {
    factor_api_error((string) ($subject['message'] ?? 'Factor identity was rejected.'), \App\Services\Factor\FactorRequestIdentity::httpStatus((string) ($subject['error_code'] ?? 'INVALID_REQUEST')), $subject);
}
$userId = (int) $subject['user_id'];
$brandId = strtoupper(trim((string) ($input['brand_id'] ?? $input['brand_code'] ?? '')));
$branchId = trim((string) ($input['branch_id'] ?? $input['branch_code'] ?? ''));

if ($action === 'list') {
    if ($userId <= 0) {
        factor_api_error('grid_id is required.', 400);
    }
    $rows = $service->listForUser($userId);
    factor_api_success(array('user_id' => $userId, 'grid_id' => $subject['grid_id'], 'memberships' => $rows), 'Memberships loaded.');
}

if ($action === 'check') {
    if ($userId <= 0 || $brandId === '') {
        factor_api_error('grid_id and brand_id are required.', 400);
    }
    $data = $service->check($userId, $brandId, $branchId);
    $data['user_id'] = $userId;
    $data['grid_id'] = $subject['grid_id'];
    factor_api_success($data, !empty($data['belongs']) ? 'Membership confirmed.' : 'Membership not confirmed.');
}

factor_api_error('Unsupported membership action.', 400, array('action' => $action));
