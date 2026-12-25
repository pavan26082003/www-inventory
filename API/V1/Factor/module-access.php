<?php
/**
 * Factor Module Access API — legacy adapter → FactorModuleAccessService
 *
 * GET/POST action=health|check|list
 * Auth: X-API-Key (not a Control Center admin session)
 * Source: factor_db2.user_module_access
 * PHP 7.4.33 compatible.
 */
require __DIR__ . '/_bootstrap.php';
factor_api_autoload_app();
date_default_timezone_set('Asia/Kolkata');

$config = factor_api_config();
$input = factor_api_input();
$action = strtolower(trim((string) ($input['action'] ?? 'check')));

if ($action === 'health') {
    factor_api_success(array('api' => 'factor_module_access', 'time' => date('c')), 'Factor Module Access API is reachable.');
}

factor_api_require_key($config);
$service = new \App\Services\Factor\FactorModuleAccessService();
$db = factor_api_db($config);
$input = factor_api_grid_first_payload($db, $input);

$subject = \App\Services\Factor\FactorRequestIdentity::resolveSubject($input);
if (empty($subject['ok'])) {
    factor_api_error((string) ($subject['message'] ?? 'Factor identity was rejected.'), \App\Services\Factor\FactorRequestIdentity::httpStatus((string) ($subject['error_code'] ?? 'INVALID_REQUEST')), $subject);
}
$userId = (int) $subject['user_id'];
$brandId = (string) ($input['brand_id'] ?? $input['brand_code'] ?? '');
$branchId = (string) ($input['branch_id'] ?? $input['branch_code'] ?? '');
$moduleKey = (string) ($input['module_key'] ?? $input['module'] ?? '');

if ($action === 'list' || $action === 'get') {
    if ($userId <= 0) {
        factor_api_error('grid_id is required.', 400);
    }
    factor_api_success(array(
        'user_id' => $userId,
        'grid_id' => $subject['grid_id'],
        'brand_id' => strtoupper(trim($brandId)),
        'access' => $service->listGrants($userId, $brandId),
        'authorized' => $service->listAuthorized($userId),
    ), 'Module grants loaded.');
}

if ($action === 'check') {
    if ($userId <= 0 || trim($brandId) === '' || trim($moduleKey) === '') {
        factor_api_error('grid_id, brand_id and module_key are required.', 400);
    }
    $data = $service->check($userId, $brandId, $branchId, $moduleKey);
    factor_api_success($data, (string) ($data['message'] ?? 'Module access check complete.'));
}

factor_api_error('Unsupported module-access action.', 400, array('action' => $action));
