<?php
/**
 * Shared ERP API helpers. ERP APIs may only use erp_db.
 * Cross-app calls go through Factor / Control Center HTTP APIs.
 * PHP 7.4.33 compatible.
 */

if (!function_exists('erp_api_config')) {
    function erp_api_config()
    {
        static $config = null;
        if ($config === null) {
            $config = require __DIR__ . '/config.php';
        }
        return $config;
    }
}

if (!function_exists('erp_api_json')) {
    function erp_api_json(array $payload, $statusCode = 200)
    {
        http_response_code((int) $statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }
}

if (!function_exists('erp_api_success')) {
    function erp_api_success($data, $message = 'Success.', $statusCode = 200)
    {
        erp_api_json(array(
            'success' => true,
            'message' => (string) $message,
            'data' => $data,
            'source' => 'erp_api',
            'timestamp' => date('c'),
        ), $statusCode);
    }
}

if (!function_exists('erp_api_error')) {
    function erp_api_error($message, $statusCode = 400, $data = array())
    {
        erp_api_json(array(
            'success' => false,
            'message' => (string) $message,
            'data' => is_array($data) ? $data : array(),
            'source' => 'erp_api',
            'timestamp' => date('c'),
        ), $statusCode);
    }
}

if (!function_exists('erp_api_header')) {
    function erp_api_header($name)
    {
        $serverKey = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        if (isset($_SERVER[$serverKey])) {
            return trim((string) $_SERVER[$serverKey]);
        }
        if (function_exists('getallheaders')) {
            foreach (getallheaders() as $headerName => $headerValue) {
                if (strcasecmp((string) $headerName, $name) === 0) {
                    return trim((string) $headerValue);
                }
            }
        }
        return '';
    }
}

if (!function_exists('erp_api_input')) {
    function erp_api_input()
    {
        $data = $_GET;
        $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string) $_SERVER['REQUEST_METHOD']) : 'GET';
        if (in_array($method, array('POST', 'PUT', 'PATCH', 'DELETE'), true)) {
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
}

if (!function_exists('erp_api_require_key')) {
    function erp_api_require_key(array $config)
    {
        if (empty($config['require_api_key'])) {
            return;
        }
        $expected = trim((string) ($config['api_key'] ?? ''));
        if ($expected === '') {
            erp_api_error('ERP API key is not configured on the server.', 503);
        }
        $provided = erp_api_header('X-ERP-API-Key');
        if ($provided === '') {
            $provided = erp_api_header('X-Module-API-Key');
        }
        if ($provided === '') {
            $provided = erp_api_header('X-API-Key');
        }
        if ($provided === '' || !hash_equals($expected, $provided)) {
            erp_api_error('Unauthorized. Valid ERP service API key is required.', 401);
        }
    }
}

if (!function_exists('erp_api_db')) {
    /**
     * @return mysqli
     */
    function erp_api_db(array $config)
    {
        static $db = null;
        if ($db instanceof mysqli) {
            return $db;
        }
        mysqli_report(MYSQLI_REPORT_OFF);
        $db = @new mysqli(
            (string) $config['db_host'],
            (string) $config['db_user'],
            (string) $config['db_pass'],
            (string) $config['db_name'],
            (int) $config['db_port']
        );
        if ($db->connect_errno) {
            erp_api_error('ERP database connection failed.', 503);
        }
        $db->set_charset('utf8mb4');
        $db->query("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
        return $db;
    }
}

if (!function_exists('erp_api_http_json')) {
    function erp_api_http_json($url, array $payload = array(), $method = 'POST', array $headers = array(), $timeout = 15, $verifySsl = false)
    {
        $url = trim((string) $url);
        if ($url === '' || !function_exists('curl_init')) {
            return array('success' => false, 'status_code' => 0, 'message' => 'HTTP client unavailable.', 'data' => array());
        }
        $method = strtoupper((string) $method);
        $curlHeaders = array_merge(array('Accept: application/json', 'Content-Type: application/json'), $headers);
        $ch = curl_init();
        $opts = array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => (int) $timeout,
            CURLOPT_TIMEOUT => (int) $timeout,
            CURLOPT_HTTPHEADER => $curlHeaders,
            CURLOPT_SSL_VERIFYPEER => (bool) $verifySsl,
            CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
            CURLOPT_CUSTOMREQUEST => $method,
        );
        if ($method === 'GET') {
            if (!empty($payload)) {
                $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($payload, '', '&', PHP_QUERY_RFC3986);
            }
            $opts[CURLOPT_URL] = $url;
        } else {
            $opts[CURLOPT_URL] = $url;
            $opts[CURLOPT_POSTFIELDS] = json_encode($payload);
        }
        curl_setopt_array($ch, $opts);
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($raw === false) {
            return array('success' => false, 'status_code' => $status, 'message' => $err !== '' ? $err : 'Request failed.', 'data' => array());
        }
        $decoded = json_decode((string) $raw, true);
        if (!is_array($decoded)) {
            return array('success' => false, 'status_code' => $status, 'message' => 'Invalid JSON response.', 'data' => array(), 'raw' => substr((string) $raw, 0, 300));
        }
        return array(
            'success' => !empty($decoded['success']),
            'status_code' => $status,
            'message' => (string) ($decoded['message'] ?? ''),
            'data' => isset($decoded['data']) && is_array($decoded['data']) ? $decoded['data'] : $decoded,
            'raw' => $decoded,
        );
    }
}

if (!function_exists('erp_api_factor_identity')) {
    function erp_api_factor_identity(array $config, $userId = 0, $email = '')
    {
        $headers = array();
        $key = trim((string) ($config['factor_api_key'] ?? ''));
        if ($key !== '') {
            $headers[] = 'X-API-Key: ' . $key;
        }
        return erp_api_http_json(
            (string) $config['factor_identity_url'],
            array(
                'action' => 'lookup',
                'user_id' => (int) $userId,
                'email' => strtolower(trim((string) $email)),
            ),
            'POST',
            $headers,
            (int) $config['request_timeout_seconds'],
            !empty($config['verify_ssl'])
        );
    }
}

if (!function_exists('erp_api_factor_membership')) {
    function erp_api_factor_membership(array $config, $userId, $brandId, $branchId = '')
    {
        $headers = array();
        $key = trim((string) ($config['factor_api_key'] ?? ''));
        if ($key !== '') {
            $headers[] = 'X-API-Key: ' . $key;
        }
        return erp_api_http_json(
            (string) $config['factor_membership_url'],
            array(
                'action' => 'check',
                'user_id' => (int) $userId,
                'brand_id' => (string) $brandId,
                'branch_id' => (string) $branchId,
            ),
            'POST',
            $headers,
            (int) $config['request_timeout_seconds'],
            !empty($config['verify_ssl'])
        );
    }
}

if (!function_exists('erp_api_normalize_access_level')) {
    function erp_api_normalize_access_level($level)
    {
        $level = strtolower(trim((string) $level));
        $aliases = array(
            'employee' => 'viewer',
            'staff' => 'viewer',
            'user' => 'viewer',
            'accountant' => 'operator',
            'finance_manager' => 'manager',
            'super_admin' => 'admin',
            'company_admin' => 'admin',
            'brand_admin' => 'admin',
        );
        if (isset($aliases[$level])) {
            $level = $aliases[$level];
        }
        $allowed = array('owner', 'admin', 'manager', 'operator', 'viewer', 'restricted');
        return in_array($level, $allowed, true) ? $level : 'viewer';
    }
}

if (!function_exists('erp_api_resolve_brand_id')) {
    /**
     * Resolve module company id / numeric brand to canonical brand string used in erp_user_module_access.
     */
    function erp_api_resolve_brand_id(mysqli $db, $brandId, $moduleKey = 'finance', $moduleCompanyId = 0)
    {
        $brandId = trim((string) $brandId);
        $moduleKey = strtolower(trim((string) $moduleKey));
        $moduleCompanyId = (int) $moduleCompanyId;

        if ($brandId !== '' && !ctype_digit($brandId)) {
            return strtoupper($brandId);
        }

        if ($moduleCompanyId > 0) {
            $stmt = $db->prepare("SELECT brand_id FROM erp_module_tenant_links WHERE module_key = ? AND module_company_id = ? AND status = 'active' ORDER BY id ASC LIMIT 1");
            if ($stmt) {
                $companyStr = (string) $moduleCompanyId;
                $stmt->bind_param('ss', $moduleKey, $companyStr);
                $stmt->execute();
                $res = $stmt->get_result();
                $row = $res ? $res->fetch_assoc() : array();
                $stmt->close();
                if (!empty($row['brand_id'])) {
                    // Prefer a Factor-style brand code already used in access rows when tenant link is numeric.
                    $linked = trim((string) $row['brand_id']);
                    if ($linked !== '' && !ctype_digit($linked)) {
                        return strtoupper($linked);
                    }
                    // If tenant brand is numeric, try to find an existing finance access brand code for this company map.
                    $guess = $db->prepare("SELECT brand_id FROM erp_user_module_access WHERE module_key = ? AND brand_id REGEXP '^[A-Z]' ORDER BY id DESC LIMIT 1");
                    if ($guess) {
                        $guess->bind_param('s', $moduleKey);
                        $guess->execute();
                        $gres = $guess->get_result();
                        $grow = $gres ? $gres->fetch_assoc() : array();
                        $guess->close();
                        if (!empty($grow['brand_id'])) {
                            return strtoupper((string) $grow['brand_id']);
                        }
                    }
                    return $linked;
                }
            }
        }

        if ($brandId !== '') {
            if (ctype_digit($brandId)) {
                $guess = $db->prepare("SELECT brand_id FROM erp_user_module_access WHERE module_key = ? AND brand_id REGEXP '^[A-Z]' ORDER BY id DESC LIMIT 1");
                if ($guess) {
                    $guess->bind_param('s', $moduleKey);
                    $guess->execute();
                    $gres = $guess->get_result();
                    $grow = $gres ? $gres->fetch_assoc() : array();
                    $guess->close();
                    if (!empty($grow['brand_id'])) {
                        return strtoupper((string) $grow['brand_id']);
                    }
                }
            }
            return strtoupper($brandId);
        }

        return '';
    }
}

if (!function_exists('erp_api_try_control_center_entitlement')) {
    /**
     * Attempt Control Center brand/subscription entitlement via existing HTTP APIs only.
     * Never treats Factor membership modules as entitlement.
     * Fail closed when service authentication is unsupported.
     */
    function erp_api_try_control_center_entitlement(array $config, $brandId, $moduleKey, $actorUserId = 0)
    {
        $cookie = isset($_SERVER['HTTP_COOKIE']) ? (string) $_SERVER['HTTP_COOKIE'] : '';
        $moduleKey = strtolower(trim((string) $moduleKey));
        $brandId = trim((string) $brandId);
        $result = array(
            'checked' => false,
            'allowed' => false,
            'blocked' => false,
            'denied' => false,
            'blocker' => '',
            'denial_reason' => '',
            'source' => 'control_center_api',
            'endpoint' => '',
            'raw' => array(),
            'matching_subscriptions' => array(),
        );
        if ($cookie === '') {
            $result['blocked'] = true;
            $result['blocker'] = 'BLOCKED: Control Center brand/subscription entitlement APIs require an authenticated browser session cookie of an authorized Control Center administrator. No secure service-identity (API-key) auth exists on Control Center endpoints. ERP will not impersonate Supreme Admin, will not query Control Center tables, and will not fall back to Factor membership modules for entitlement.';
            return $result;
        }

        if (!function_exists('curl_init')) {
            $result['blocked'] = true;
            $result['blocker'] = 'BLOCKED: cURL unavailable for Control Center entitlement call.';
            return $result;
        }

        $base = rtrim((string) $config['control_center_base'], '/');
        $timeout = (int) $config['request_timeout_seconds'];
        $verifySsl = !empty($config['verify_ssl']);

        // 1) Brand existence / visibility (existing CC brand endpoint; session-auth).
        $brandUrl = $base . '/brand/' . rawurlencode($brandId);
        $result['endpoint'] = $brandUrl;
        $brandResp = erp_api_cc_get($brandUrl, $cookie, $timeout, $verifySsl);
        if (in_array((int) $brandResp['status'], array(401, 403), true)) {
            $result['blocked'] = true;
            $result['blocker'] = 'BLOCKED: Control Center brand API rejected the forwarded session (HTTP ' . (int) $brandResp['status'] . '). Acting administrator authorization could not be confirmed via Control Center.';
            $result['raw'] = $brandResp['body'];
            return $result;
        }
        if ((int) $brandResp['status'] === 404 || (is_array($brandResp['body']) && empty($brandResp['body']['success']))) {
            $result['checked'] = true;
            $result['denied'] = true;
            $result['denial_reason'] = 'access_denied_brand_not_found_or_not_visible';
            $result['blocker'] = 'Control Center brand API did not return brand ' . $brandId . ' for the acting session.';
            $result['raw'] = $brandResp['body'];
            return $result;
        }

        // 2) Subscription entitlement (existing CC subscriptions endpoint — admin session required by CC).
        $subUrl = $base . '/subscriptions?' . http_build_query(array(
            'brand_id' => $brandId,
            'module' => $moduleKey,
            'status' => 'active',
        ));
        $result['endpoint'] = $subUrl;
        $subResp = erp_api_cc_get($subUrl, $cookie, $timeout, $verifySsl);
        $result['checked'] = true;
        $result['raw'] = $subResp['body'];
        if (in_array((int) $subResp['status'], array(401, 403), true)) {
            $result['blocked'] = true;
            $result['blocker'] = 'BLOCKED: Control Center /subscriptions requires an authorized Control Center admin session (HTTP ' . (int) $subResp['status'] . '). Owner/module service API keys cannot call this endpoint. Without a successful Control Center subscription check, ERP will not grant module access.';
            return $result;
        }
        if ((int) $subResp['status'] <= 0 || !is_array($subResp['body']) || empty($subResp['body']['success'])) {
            $result['blocked'] = true;
            $result['blocker'] = 'BLOCKED: Control Center subscription entitlement response was unsuccessful (HTTP ' . (int) $subResp['status'] . ').';
            return $result;
        }

        $subscriptions = array();
        if (isset($subResp['body']['data']['subscriptions']) && is_array($subResp['body']['data']['subscriptions'])) {
            $subscriptions = $subResp['body']['data']['subscriptions'];
        } elseif (isset($subResp['body']['data']) && is_array($subResp['body']['data'])) {
            $subscriptions = $subResp['body']['data'];
        }

        $matches = array();
        foreach ($subscriptions as $row) {
            if (!is_array($row)) {
                continue;
            }
            $rowBrand = strtoupper(trim((string) ($row['brand_id'] ?? $row['brand_code'] ?? '')));
            $rowModule = strtolower(trim((string) ($row['module_key'] ?? $row['module'] ?? $row['software_module'] ?? '')));
            $rowStatus = strtolower(trim((string) ($row['subscription_status'] ?? $row['status'] ?? '')));
            $brandOk = ($rowBrand === '' || $rowBrand === strtoupper($brandId));
            $moduleOk = ($rowModule === '' || $rowModule === $moduleKey);
            $statusOk = in_array($rowStatus, array('', 'active', 'trial'), true);
            if ($brandOk && $moduleOk && $statusOk) {
                $matches[] = array(
                    'id' => (int) ($row['id'] ?? 0),
                    'brand_id' => $rowBrand,
                    'module_key' => $rowModule,
                    'subscription_status' => $rowStatus,
                );
            }
        }
        $result['matching_subscriptions'] = $matches;
        if (empty($matches)) {
            $result['denied'] = true;
            $result['denial_reason'] = 'access_denied_subscription_or_module_entitlement_unavailable';
            $result['blocker'] = 'No active Control Center subscription entitling brand ' . $brandId . ' to module ' . $moduleKey . ' was returned.';
            return $result;
        }

        $result['allowed'] = true;
        $result['actor_user_id'] = (int) $actorUserId;
        return $result;
    }
}

if (!function_exists('erp_api_cc_get')) {
    function erp_api_cc_get($url, $cookie, $timeout = 15, $verifySsl = false)
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => array('Accept: application/json', 'X-Requested-With: XMLHttpRequest'),
            CURLOPT_COOKIE => (string) $cookie,
            CURLOPT_TIMEOUT => (int) $timeout,
            CURLOPT_SSL_VERIFYPEER => (bool) $verifySsl,
            CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
            CURLOPT_FOLLOWLOCATION => false,
        ));
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        return array(
            'status' => $status,
            'body' => is_array($decoded) ? $decoded : array(),
        );
    }
}

if (!function_exists('erp_api_pending_provision')) {
    /**
     * Leave provisioning pending without writing module grants. Logs MIR for authorized retry.
     */
    function erp_api_pending_provision(mysqli $db, array $payload, $message, array $meta = array())
    {
        $now = date('Y-m-d H:i:s');
        $mirId = 0;
        $requestId = 0;
        $factorUserId = (int) ($payload['factor_user_id'] ?? 0);
        $moduleKey = strtolower(trim((string) ($payload['module_key'] ?? 'finance')));
        $brandId = trim((string) ($payload['brand_id'] ?? ''));
        $branchId = trim((string) ($payload['branch_id'] ?? ''));
        $actor = (int) ($payload['actor_user_id'] ?? 0);
        $idem = trim((string) ($payload['idempotency_key'] ?? ''));
        if ($idem === '') {
            $idem = 'pending-provision-' . md5($factorUserId . '|' . $brandId . '|' . $moduleKey . '|' . $actor);
        }

        $check = $db->query("SHOW TABLES LIKE 'erp_module_integration_requests'");
        if ($check && $check->num_rows > 0) {
            $find = $db->prepare('SELECT id, request_id FROM erp_module_integration_requests WHERE idempotency_key = ? LIMIT 1');
            if ($find) {
                $find->bind_param('s', $idem);
                $find->execute();
                $fres = $find->get_result();
                $frow = $fres ? $fres->fetch_assoc() : array();
                $find->close();
                if (!empty($frow['id'])) {
                    $mirId = (int) $frow['id'];
                    $requestId = (int) ($frow['request_id'] ?? 0);
                }
            }
            if ($mirId <= 0) {
                $requestKey = 'provision_pending_' . $factorUserId . '_' . $moduleKey;
                $payloadJson = json_encode(array_merge($payload, $meta, array(
                    'pending_reason' => $message,
                    'brand_code' => $brandId,
                )));
                $errorMessage = substr((string) $message, 0, 500);
                // request_id=0, brand_id=0 (code kept in payload), status pending
                $ins = $db->prepare("INSERT INTO erp_module_integration_requests (
                    request_id, brand_id, branch_id, source_module, target_module, request_key,
                    request_status, payload_json, created_by_user_id, created_at, idempotency_key,
                    request_type, updated_at, error_message
                ) VALUES (0, 0, ?, 'finance', 'erp', ?, 'pending', ?, ?, ?, ?, 'module_user_provision_pending', ?, ?)");
                if ($ins) {
                    // branch s, key s, payload s, actor i, created s, idem s, updated s, error s
                    $ins->bind_param('sssissss', $branchId, $requestKey, $payloadJson, $actor, $now, $idem, $now, $errorMessage);
                    if ($ins->execute()) {
                        $mirId = (int) $ins->insert_id;
                    }
                    $ins->close();
                }
            }
        }

        erp_api_json(array(
            'success' => false,
            'message' => (string) $message,
            'data' => array_merge(array(
                'provisioning_status' => 'pending',
                'granted' => false,
                'erp_module_access_written' => false,
                'integration_request_id' => $mirId,
                'request_id' => $requestId,
                'idempotency_key' => $idem,
                'retry_allowed' => true,
            ), $meta),
            'source' => 'erp_api',
            'timestamp' => date('c'),
        ), 422);
    }
}

if (!function_exists('erp_api_upsert_user')) {
    /**
     * Identity contract: erp_users.id === Factor user id. No external_user_id / identity_source columns required.
     */
    function erp_api_upsert_user(mysqli $db, $factorUserId, array $profile)
    {
        $factorUserId = (int) $factorUserId;
        if ($factorUserId <= 0) {
            return array('success' => false, 'message' => 'Invalid Factor user id.', 'erp_user_id' => 0, 'already_existed' => false);
        }
        $now = date('Y-m-d H:i:s');
        $email = trim((string) ($profile['email'] ?? ''));
        $phone = trim((string) ($profile['phone'] ?? ''));
        $first = trim((string) ($profile['first_name'] ?? ''));
        $last = trim((string) ($profile['last_name'] ?? ''));
        $display = trim((string) ($profile['display_name'] ?? ''));
        if ($display === '') {
            $display = trim($first . ' ' . $last);
        }
        if ($display === '') {
            $display = $email !== '' ? $email : ('User #' . $factorUserId);
        }

        $stmt = $db->prepare('SELECT id FROM erp_users WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $factorUserId);
        $stmt->execute();
        $res = $stmt->get_result();
        $existing = $res ? $res->fetch_assoc() : array();
        $stmt->close();

        if (!empty($existing['id'])) {
            $upd = $db->prepare("UPDATE erp_users SET external_email = ?, display_name = ?, first_name = ?, last_name = ?, email = ?, phone = ?, status = 'active', last_synced_at = ?, updated_at = ? WHERE id = ?");
            if (!$upd) {
                return array('success' => false, 'message' => 'ERP update prepare failed: ' . $db->error, 'erp_user_id' => 0, 'already_existed' => true);
            }
            $upd->bind_param('ssssssssi', $email, $display, $first, $last, $email, $phone, $now, $now, $factorUserId);
            if (!$upd->execute()) {
                $err = $upd->error;
                $upd->close();
                return array('success' => false, 'message' => 'ERP update failed: ' . $err, 'erp_user_id' => $factorUserId, 'already_existed' => true);
            }
            $upd->close();
            return array('success' => true, 'erp_user_id' => $factorUserId, 'already_existed' => true, 'message' => 'ERP user updated.');
        }

        $ins = $db->prepare("INSERT INTO erp_users (id, external_email, display_name, first_name, last_name, email, phone, user_type, status, last_synced_at, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'employee', 'active', ?, ?, ?)");
        if (!$ins) {
            return array('success' => false, 'message' => 'ERP insert prepare failed: ' . $db->error, 'erp_user_id' => 0, 'already_existed' => false);
        }
        $ins->bind_param('isssssssss', $factorUserId, $email, $display, $first, $last, $email, $phone, $now, $now, $now);
        if (!$ins->execute()) {
            $err = $ins->error;
            $ins->close();
            $check = $db->prepare('SELECT id FROM erp_users WHERE id = ? LIMIT 1');
            $check->bind_param('i', $factorUserId);
            $check->execute();
            $cres = $check->get_result();
            $crow = $cres ? $cres->fetch_assoc() : array();
            $check->close();
            if (!empty($crow['id'])) {
                return array('success' => true, 'erp_user_id' => $factorUserId, 'already_existed' => true, 'message' => 'ERP user already present.');
            }
            return array('success' => false, 'message' => 'ERP insert failed: ' . $err, 'erp_user_id' => 0, 'already_existed' => false);
        }
        $ins->close();
        return array('success' => true, 'erp_user_id' => $factorUserId, 'already_existed' => false, 'message' => 'ERP user created.');
    }
}

if (!function_exists('erp_api_ensure_module_access')) {
    function erp_api_ensure_module_access(mysqli $db, $erpUserId, $brandId, $branchId, $moduleKey, $accessLevel, $actorUserId = 0, $accessStatus = 'active')
    {
        $erpUserId = (int) $erpUserId;
        $brandId = trim((string) $brandId);
        $branchId = trim((string) $branchId);
        $moduleKey = strtolower(trim((string) $moduleKey));
        $accessLevel = erp_api_normalize_access_level($accessLevel);
        $accessStatus = strtolower(trim((string) $accessStatus));
        if (!in_array($accessStatus, array('active', 'inactive', 'suspended', 'removed'), true)) {
            $accessStatus = 'active';
        }
        $actorUserId = (int) $actorUserId;
        $now = date('Y-m-d H:i:s');

        $stmt = $db->prepare('SELECT id FROM erp_user_module_access WHERE user_id = ? AND brand_id = ? AND module_key = ? LIMIT 1');
        if (!$stmt) {
            return 'prepare failed: ' . $db->error;
        }
        $stmt->bind_param('iss', $erpUserId, $brandId, $moduleKey);
        $stmt->execute();
        $res = $stmt->get_result();
        $existing = $res ? $res->fetch_assoc() : array();
        $stmt->close();

        if (!empty($existing['id'])) {
            $id = (int) $existing['id'];
            if ($branchId === '') {
                $upd = $db->prepare("UPDATE erp_user_module_access SET branch_id = NULL, access_status = ?, access_level = ?, updated_by_user_id = ?, updated_at = ? WHERE id = ?");
                $upd->bind_param('ssisi', $accessStatus, $accessLevel, $actorUserId, $now, $id);
            } else {
                $upd = $db->prepare("UPDATE erp_user_module_access SET branch_id = ?, access_status = ?, access_level = ?, updated_by_user_id = ?, updated_at = ? WHERE id = ?");
                $upd->bind_param('sssisi', $branchId, $accessStatus, $accessLevel, $actorUserId, $now, $id);
            }
            if (!$upd->execute()) {
                $err = $upd->error;
                $upd->close();
                return $err;
            }
            $upd->close();
            return '';
        }

        if ($branchId === '') {
            $ins = $db->prepare("INSERT INTO erp_user_module_access (user_id, brand_id, branch_id, module_key, access_status, access_level, created_by_user_id, created_at, updated_at) VALUES (?, ?, NULL, ?, ?, ?, ?, ?, ?)");
            $ins->bind_param('issssiss', $erpUserId, $brandId, $moduleKey, $accessStatus, $accessLevel, $actorUserId, $now, $now);
        } else {
            $ins = $db->prepare("INSERT INTO erp_user_module_access (user_id, brand_id, branch_id, module_key, access_status, access_level, created_by_user_id, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $ins->bind_param('isssssiss', $erpUserId, $brandId, $branchId, $moduleKey, $accessStatus, $accessLevel, $actorUserId, $now, $now);
        }
        if (!$ins->execute()) {
            $err = $ins->error;
            $ins->close();
            return $err;
        }
        $ins->close();
        return '';
    }
}
