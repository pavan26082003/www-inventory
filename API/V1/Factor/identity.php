<?php
/**
 * Factor Identity API — legacy adapter → FactorIdentityVerificationService
 *
 * POST/GET action=lookup|status|bulk-status|health
 * Auth: X-API-Key
 * PHP 7.4.33 compatible.
 */
require __DIR__ . '/_bootstrap.php';
factor_api_autoload_app();
date_default_timezone_set('Asia/Kolkata');

$config = factor_api_config();
$input = factor_api_input();
$action = strtolower(trim((string) ($input['action'] ?? 'lookup')));

if ($action === 'health') {
    factor_api_success(array('api' => 'factor_identity', 'time' => date('c')), 'Factor Identity API is reachable.');
}

factor_api_require_key($config);
$service = new \App\Services\Factor\FactorIdentityVerificationService();

if ($action === 'grid-map') {
    $db = factor_api_db($config);
    $gridIds = isset($input['grid_ids']) && is_array($input['grid_ids']) ? $input['grid_ids'] : array();
    $ids = array();
    if ($gridIds) {
        foreach ($gridIds as $gridId) {
            $resolvedId = factor_api_user_id_for_grid($db, factor_api_clean_grid_id($gridId));
            if ($resolvedId > 0) {
                $ids[] = $resolvedId;
            }
        }
    } else {
        $ids = isset($input['user_ids']) && is_array($input['user_ids']) ? $input['user_ids'] : array();
    }
    if (!$ids || count($ids) > 50) {
        factor_api_error('grid-map requires 1 to 50 explicit grid ids.', 400);
    }
    $users = (new \App\Services\Factor\FactorGridIdentity())->mapIds($ids);
    factor_api_success(array('users' => $users, 'count' => count($users)), 'GRID mappings loaded.');
}

if ($action === 'grid-sync-retry' && strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? '')) !== 'POST') {
    factor_api_error('GRID synchronization retry must be a POST from a service credential.', 405);
}

if ($action === 'grid-sync-status' || $action === 'grid-sync-retry') {
    $state = $action === 'grid-sync-retry'
        ? \App\Services\Grid\GridIdentitySync::tick(true)
        : \App\Services\Grid\GridIdentitySync::status();
    factor_api_success(array(
        'result' => (string) ($state['last_result'] ?? ''),
        'error' => (string) ($state['last_error'] ?? ''),
        'filled' => (int) ($state['filled'] ?? 0),
        'waiting' => (int) ($state['waiting'] ?? 0),
        'conflict_count' => (int) ($state['conflict_count'] ?? 0),
        'last_table' => (string) ($state['last_table'] ?? ''),
    ), 'GRID synchronization status.');
}

if ($action === 'lookup' || $action === 'status') {
    $db = factor_api_db($config);
    $input = factor_api_grid_first_payload($db, $input);
    $email = strtolower(trim((string) ($input['email'] ?? '')));
    $gridId = (string) ($input['grid_id'] ?? '');
    if ($gridId === '' && $email === '') {
        factor_api_error('GRID ID is required. Access is blocked.', 403, array('error_code' => 'GRID_REQUIRED'));
    }
    $data = $service->lookup(0, $email, $gridId);
    $error = (string) ($data['error_code'] ?? '');
    if (in_array($error, array('GRID_REQUIRED', 'GRID_MISMATCH', 'GRID_CONFLICT', 'UNKNOWN_GRID', 'UNKNOWN_USER', 'ACTOR_MISMATCH', 'MALFORMED_GRID'), true)) {
        $status = $error === 'ACTOR_MISMATCH' ? 403 : 422;
        factor_api_error((string) ($data['message'] ?? 'Factor identity was rejected.'), $status, $data);
    }
    factor_api_success($data, !empty($data['exists']) ? 'eFactor identity loaded.' : 'No eFactor account found.');
}

if ($action === 'bulk-status') {
    $employees = isset($input['employees']) && is_array($input['employees']) ? $input['employees'] : array();
    $out = array();
    foreach ($employees as $employee) {
        if (!is_array($employee)) {
            continue;
        }
        $db = factor_api_db($config);
        $employee = factor_api_grid_first_payload($db, $employee);
        $email = strtolower(trim((string) ($employee['email'] ?? '')));
        $gridId = (string) ($employee['grid_id'] ?? '');
        $ref = (string) ($employee['employee_reference'] ?? $employee['reference'] ?? '');
        $norm = $gridId === '' && $email === ''
            ? array('exists' => false, 'error_code' => 'GRID_REQUIRED', 'message' => 'GRID ID is required. Access is blocked.')
            : $service->lookup(0, $email, $gridId);
        $norm['employee_reference'] = $ref;
        $out[] = $norm;
    }
    factor_api_success(array('employees' => $out, 'count' => count($out)), 'Bulk identity status loaded.');
}

factor_api_error('Unsupported identity action.', 400, array('action' => $action));
