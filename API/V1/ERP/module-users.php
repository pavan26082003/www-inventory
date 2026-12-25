<?php
/**
 * ERP Module Users API
 *
 * POST action=provision (default for POST) | list | get | health
 * Auth: X-ERP-API-Key / X-API-Key
 *
 * Identity contract: erp_users.id === verified Factor user id.
 * PHP 7.4.33 compatible.
 */
require __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__) . '/_app_autoload.php';
date_default_timezone_set('Asia/Kolkata');

$config = erp_api_config();
$input = erp_api_input();
$method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string) $_SERVER['REQUEST_METHOD']) : 'GET';
$action = strtolower(trim((string) ($input['action'] ?? '')));
if ($action === '') {
    $action = ($method === 'POST' || $method === 'PUT') ? 'provision' : 'list';
}

if ($action === 'health') {
    erp_api_success(array('api' => 'erp_module_users', 'time' => date('c'), 'identity_contract' => 'erp_users.id === factor_users.id'), 'ERP Module Users API is reachable.');
}

erp_api_require_key($config);
$db = erp_api_db($config);

if ($action === 'list' || $action === 'get') {
    $moduleKey = strtolower(trim((string) ($input['module_key'] ?? $input['module'] ?? 'finance')));
    $brandId = erp_api_resolve_brand_id(
        $db,
        (string) ($input['brand_id'] ?? $input['brand_code'] ?? ''),
        $moduleKey,
        (int) ($input['company_id'] ?? $input['module_company_id'] ?? 0)
    );
    $userId = (int) ($input['user_id'] ?? $input['id'] ?? $input['factor_user_id'] ?? 0);
    $status = strtolower(trim((string) ($input['access_status'] ?? 'active')));

    if ($action === 'get' && $userId > 0) {
        $stmt = $db->prepare("SELECT u.id AS erp_user_id, u.id AS factor_user_id, u.id AS external_user_id, u.display_name, u.first_name, u.last_name, u.email, u.external_email, u.phone, u.status, u.user_type, uma.brand_id, uma.branch_id, uma.module_key, uma.access_level, uma.access_status, uma.updated_at FROM erp_users u LEFT JOIN erp_user_module_access uma ON uma.user_id = u.id AND uma.module_key = ? AND (? = '' OR uma.brand_id = ?) WHERE u.id = ? LIMIT 1");
        $stmt->bind_param('sssi', $moduleKey, $brandId, $brandId, $userId);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : array();
        $stmt->close();
        if (empty($row['erp_user_id'])) {
            erp_api_error('ERP module user not found.', 404);
        }
        erp_api_success($row, 'ERP module user loaded.');
    }

    $sql = "SELECT u.id AS erp_user_id, u.id AS factor_user_id, u.id AS external_user_id, u.display_name, u.first_name, u.last_name, u.email, u.external_email, u.phone, u.status, u.user_type, uma.brand_id, uma.branch_id, uma.module_key, uma.access_level, uma.access_status, uma.updated_at FROM erp_users u INNER JOIN erp_user_module_access uma ON uma.user_id = u.id AND uma.module_key = ? WHERE u.status = 'active'";
    $types = 's';
    $params = array($moduleKey);
    if ($brandId !== '') {
        $sql .= ' AND uma.brand_id = ?';
        $types .= 's';
        $params[] = $brandId;
    }
    if ($status !== '' && $status !== 'any') {
        $sql .= ' AND uma.access_status = ?';
        $types .= 's';
        $params[] = $status;
    }
    $sql .= ' ORDER BY u.display_name ASC, u.id ASC LIMIT 500';
    $stmt = $db->prepare($sql);
    $bind = array($types);
    foreach ($params as $k => $v) {
        $bind[] = &$params[$k];
    }
    call_user_func_array(array($stmt, 'bind_param'), $bind);
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = array();
    while ($res && ($row = $res->fetch_assoc())) {
        $rows[] = $row;
    }
    $stmt->close();
    erp_api_success(array('users' => $rows, 'count' => count($rows), 'brand_id' => $brandId, 'module_key' => $moduleKey), 'ERP module users loaded.');
}

if ($action === 'provision') {
    // Delegate to CI4 ErpUserProvisioningService (single source of provisioning logic).
    $service = new \App\Services\Erp\ErpUserProvisioningService();
    $result = $service->provision($input);
    $http = (int) ($result['http_status'] ?? (!empty($result['success']) ? 200 : 422));
    $data = isset($result['data']) && is_array($result['data']) ? $result['data'] : array();
    if (!empty($result['success'])) {
        erp_api_success($data, (string) ($result['message'] ?? 'ERP module user provisioned.'), $http);
    }
    erp_api_error((string) ($result['message'] ?? 'ERP provisioning failed.'), $http > 0 ? $http : 422, $data);
}

erp_api_error('Unsupported module-users action.', 400, array('action' => $action));
