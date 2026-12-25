<?php
/**
 * ERP Module Access API
 *
 * Actions: health|check|get|patch|suspend|revoke
 * Auth: X-ERP-API-Key / X-API-Key
 * Uses existing erp_user_module_access only.
 * PHP 7.4.33 compatible.
 */
require __DIR__ . '/_bootstrap.php';
date_default_timezone_set('Asia/Kolkata');

$config = erp_api_config();
$input = erp_api_input();
$method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string) $_SERVER['REQUEST_METHOD']) : 'GET';
$action = strtolower(trim((string) ($input['action'] ?? '')));
if ($action === '') {
    if ($method === 'PATCH' || $method === 'PUT') {
        $action = 'patch';
    } elseif ($method === 'POST') {
        $action = 'check';
    } else {
        $action = 'get';
    }
}

if ($action === 'health') {
    erp_api_success(array('api' => 'erp_module_access', 'time' => date('c')), 'ERP Module Access API is reachable.');
}

erp_api_require_key($config);
$db = erp_api_db($config);

$userId = (int) ($input['user_id'] ?? $input['id'] ?? $input['factor_user_id'] ?? $input['erp_user_id'] ?? 0);
$moduleKey = strtolower(trim((string) ($input['module_key'] ?? $input['module'] ?? 'finance')));
$brandId = erp_api_resolve_brand_id(
    $db,
    (string) ($input['brand_id'] ?? $input['brand_code'] ?? ''),
    $moduleKey,
    (int) ($input['company_id'] ?? $input['module_company_id'] ?? 0)
);
$branchId = trim((string) ($input['branch_id'] ?? $input['branch_code'] ?? ''));
$actorUserId = (int) ($input['actor_user_id'] ?? 0);

if ($action === 'check') {
    if ($userId <= 0 || $brandId === '') {
        erp_api_error('user_id and brand_id are required.', 422);
    }
    $stmt = $db->prepare("SELECT id, user_id, brand_id, branch_id, module_key, access_status, access_level FROM erp_user_module_access WHERE user_id = ? AND brand_id = ? AND module_key = ? LIMIT 1");
    $stmt->bind_param('iss', $userId, $brandId, $moduleKey);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : array();
    $stmt->close();
    $allowed = !empty($row['id']) && strtolower((string) ($row['access_status'] ?? '')) === 'active';
    if ($allowed && $branchId !== '' && !empty($row['branch_id']) && (string) $row['branch_id'] !== $branchId) {
        // Branch scoped grant present but different branch — still allow brand-level if branch empty on row.
        $allowed = ((string) $row['branch_id'] === $branchId);
    }
    erp_api_success(array(
        'allowed' => $allowed,
        'user_id' => $userId,
        'brand_id' => $brandId,
        'module_key' => $moduleKey,
        'access' => empty($row) ? null : $row,
    ), $allowed ? 'Access granted.' : 'Access denied.');
}

if ($action === 'get') {
    if ($userId <= 0) {
        erp_api_error('user_id is required.', 422);
    }
    if ($brandId !== '') {
        $stmt = $db->prepare('SELECT * FROM erp_user_module_access WHERE user_id = ? AND brand_id = ? ORDER BY module_key ASC');
        $stmt->bind_param('is', $userId, $brandId);
    } else {
        $stmt = $db->prepare('SELECT * FROM erp_user_module_access WHERE user_id = ? ORDER BY brand_id ASC, module_key ASC');
        $stmt->bind_param('i', $userId);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = array();
    while ($res && ($row = $res->fetch_assoc())) {
        $rows[] = $row;
    }
    $stmt->close();
    erp_api_success(array('user_id' => $userId, 'access' => $rows, 'count' => count($rows)), 'Module access loaded.');
}

if (in_array($action, array('patch', 'suspend', 'revoke', 'activate'), true)) {
    if ($userId <= 0 || $brandId === '') {
        erp_api_error('user_id and brand_id are required.', 422, array(
            'denial_reason' => 'access_denied_missing_user_or_brand',
        ));
    }
    if ($actorUserId <= 0) {
        erp_api_error('Acting administrator is required. An ERP module API key alone cannot change module access.', 403, array(
            'denial_reason' => 'access_denied_missing_acting_administrator',
        ));
    }

    $accessLevel = erp_api_normalize_access_level($input['access_level'] ?? 'viewer');
    $accessStatus = 'active';
    if ($action === 'suspend') {
        $accessStatus = 'suspended';
    } elseif ($action === 'revoke') {
        $accessStatus = 'inactive';
    } elseif ($action === 'activate') {
        $accessStatus = 'active';
    } else {
        $accessStatus = strtolower(trim((string) ($input['access_status'] ?? 'active')));
        if (!in_array($accessStatus, array('active', 'inactive', 'suspended', 'removed'), true)) {
            $accessStatus = 'active';
        }
    }

    // Actor must be brand owner.
    $actorCheck = erp_api_factor_membership($config, $actorUserId, $brandId, '');
    $actorRel = strtolower((string) ($actorCheck['data']['relationship'] ?? 'none'));
    $actorBelongs = !empty($actorCheck['success']) && !empty($actorCheck['data']['belongs']);
    if (!$actorBelongs || $actorRel !== 'owner') {
        erp_api_error('Unauthorized Owner/Admin: acting user is not the brand owner.', 403, array(
            'denial_reason' => 'access_denied_unauthorized_acting_administrator',
            'actor_user_id' => $actorUserId,
            'actor_relationship' => $actorRel,
        ));
    }

    // Granting/reactivating access requires Control Center entitlement. Revoke/suspend may proceed without new entitlement.
    if ($accessStatus === 'active') {
        $cc = erp_api_try_control_center_entitlement($config, $brandId, $moduleKey, $actorUserId);
        if (!empty($cc['blocked']) || empty($cc['allowed'])) {
            erp_api_pending_provision($db, array(
                'factor_user_id' => $userId,
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'module_key' => $moduleKey,
                'actor_user_id' => $actorUserId,
                'access_level' => $accessLevel,
            ), !empty($cc['blocker'])
                ? (string) $cc['blocker']
                : 'Subscription or module entitlement unavailable; active grant was not written.', array(
                'denial_reason' => (string) ($cc['denial_reason'] ?? 'access_denied_control_center_entitlement_blocked'),
                'control_center' => $cc,
                'requested_access_status' => $accessStatus,
            ));
        }
    }

    $err = erp_api_ensure_module_access($db, $userId, $brandId, $branchId, $moduleKey, $accessLevel, $actorUserId, $accessStatus);
    if ($err !== '') {
        erp_api_error('Unable to update module access: ' . $err, 500);
    }

    erp_api_success(array(
        'user_id' => $userId,
        'erp_user_id' => $userId,
        'brand_id' => $brandId,
        'branch_id' => $branchId,
        'module_key' => $moduleKey,
        'access_level' => $accessLevel,
        'access_status' => $accessStatus,
        'actor_user_id' => $actorUserId,
    ), 'Module access updated.');
}

erp_api_error('Unsupported module-access action.', 400, array('action' => $action));
