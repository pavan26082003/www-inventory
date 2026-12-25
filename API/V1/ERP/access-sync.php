<?php
/**
 * ERP Access Sync API (legacy URL adapter)
 *
 * POST action=suspend|reconcile|health
 * Auth: X-ERP-API-Key
 * Suspends erp_user_module_access + Finance can_login; never deletes.
 * PHP 7.4.33 compatible.
 */
require __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__) . '/_app_autoload.php';
date_default_timezone_set('Asia/Kolkata');

$config = erp_api_config();
$input = erp_api_input();
$action = strtolower(trim((string) ($input['action'] ?? 'reconcile')));

if ($action === 'health') {
    erp_api_success(array('api' => 'erp_access_sync', 'time' => date('c')), 'ERP Access Sync API is reachable.');
}

erp_api_require_key($config);

$service = new \App\Services\Erp\ErpAccessReconciliationService();
$actor = (int) ($input['actor_user_id'] ?? 0);

if ($action === 'suspend') {
    if ($actor <= 0) {
        erp_api_error('actor_user_id is required for access suspension.', 403, array(
            'denial_reason' => 'access_denied_missing_acting_administrator',
        ));
    }
    $result = $service->suspendAccess($input, (string) ($input['reason'] ?? 'manual_reconcile'), $actor);
    if (empty($result['success'])) {
        $code = !empty($result['pending']) ? 422 : 422;
        erp_api_error((string) ($result['message'] ?? 'Suspend failed.'), $code, $result);
    }
    erp_api_success(isset($result['data']) ? $result['data'] : $result, (string) ($result['message'] ?? 'Access suspended.'));
}

if ($action === 'reconcile') {
    $brandId = (string) ($input['brand_id'] ?? $input['brand_code'] ?? '');
    $moduleKey = (string) ($input['module_key'] ?? $input['module'] ?? '');
    $result = $service->reconcileBrand($brandId, $moduleKey, $actor);
    if (empty($result['success'])) {
        erp_api_error((string) ($result['message'] ?? 'Reconcile failed.'), 422, $result);
    }
    erp_api_success(isset($result['data']) ? $result['data'] : $result, (string) ($result['message'] ?? 'Reconcile complete.'));
}

erp_api_error('Unsupported access-sync action.', 400, array('action' => $action));
