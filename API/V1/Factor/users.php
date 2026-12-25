<?php
/**
 * Factor Users API (Universal Main User compatible)
 *
 * GET/POST action=health|me|user|users|verify
 * Auth: X-API-Key (except action=me which uses session when available)
 * PHP 7.4.33 compatible.
 */
require __DIR__ . '/_bootstrap.php';
date_default_timezone_set('Asia/Kolkata');

$config = factor_api_config();
$input = factor_api_input();
$action = strtolower(trim((string) ($input['action'] ?? 'health')));

if ($action === 'health') {
    factor_api_success(array('api' => 'factor_users', 'time' => date('c')), 'Factor Users API is reachable.');
}

$db = factor_api_db($config);

if ($action === 'me') {
    // Best-effort session: CI session cookie is opaque; require API key + user_id fallback.
    factor_api_require_key($config);
    $input = factor_api_grid_first_payload($db, $input);
    $subject = factor_api_resolve_subject($db, $input);
    if (empty($subject['ok'])) {
        factor_api_error('grid_id is required for action=me without a Factor session bridge.', (int) ($subject['status'] ?? 400), $subject);
    }
    $userId = (int) $subject['user_id'];
    $row = $subject['row'];
    if (empty($row['id'])) {
        factor_api_error('User not found.', 404);
    }
    factor_api_success(factor_api_normalize_user($row), 'Current user loaded.');
}

factor_api_require_key($config);

if ($action === 'user' || $action === 'verify') {
    $input = factor_api_grid_first_payload($db, $input);
    $email = strtolower(trim((string) ($input['email'] ?? '')));
    $mobile = preg_replace('/\D+/', '', (string) ($input['mobile'] ?? $input['phone'] ?? ''));
    $subject = factor_api_resolve_subject($db, $input);
    if (empty($subject['ok']) && $email !== '' && factor_api_clean_grid_id($input['grid_id'] ?? '') === '') {
        $row = factor_api_user_row($db, 0, $email);
        $storedGrid = factor_api_clean_grid_id($row['grid_id'] ?? '');
        $subject = !empty($row['id']) && $storedGrid !== ''
            ? array('ok' => true, 'user_id' => (int) $row['id'], 'grid_id' => $storedGrid, 'row' => $row, 'message' => '', 'status' => 200)
            : (!empty($row['id'])
                ? array('ok' => false, 'user_id' => (int) $row['id'], 'grid_id' => null, 'row' => array(), 'message' => 'This account has no GRID ID. Access is blocked.', 'status' => 403)
                : $subject);
    }
    if (empty($subject['ok'])) {
        factor_api_error((string) ($subject['message'] ?? 'grid_id is required.'), (int) ($subject['status'] ?? 400), $subject);
    }
    $row = !empty($subject['row']) ? $subject['row'] : factor_api_user_row($db, (int) $subject['user_id'], $email);
    if (empty($row['id'])) {
        factor_api_error('User not found.', 404);
    }
    $user = factor_api_normalize_user($row);
    if ($action === 'verify' && $mobile !== '') {
        $stored = preg_replace('/\D+/', '', (string) ($user['phone'] ?? ''));
        if ($stored !== '' && substr($stored, -10) !== substr($mobile, -10)) {
            $user['usable'] = 0;
            $user['is_active'] = 0;
            factor_api_success($user, 'User found but mobile does not match.');
        }
    }
    factor_api_success($user, 'User loaded.');
}

if ($action === 'users') {
    $page = max(1, (int) ($input['page'] ?? 1));
    $limit = max(1, min(100, (int) ($input['limit'] ?? 25)));
    $offset = ($page - 1) * $limit;
    $search = trim((string) ($input['search'] ?? $input['q'] ?? ''));
    $status = strtolower(trim((string) ($input['status'] ?? '')));

    $where = array('deleted = 0');
    $types = '';
    $params = array();
    if ($search !== '') {
        $like = '%' . $search . '%';
        $where[] = '(email LIKE ? OR first_name LIKE ? OR last_name LIKE ? OR phone LIKE ? OR grid_id = ?)';
        $types .= 'sssss';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $search;
    }
    if ($status !== '' && in_array($status, array('active', 'inactive'), true)) {
        $where[] = 'status = ?';
        $types .= 's';
        $params[] = $status;
    }
    $sqlWhere = implode(' AND ', $where);
    $countSql = 'SELECT COUNT(*) AS c FROM users WHERE ' . $sqlWhere;
    $stmt = $db->prepare($countSql);
    $total = 0;
    if ($stmt) {
        if ($types !== '') {
            $bind = array($types);
            foreach ($params as $k => $v) {
                $bind[] = &$params[$k];
            }
            call_user_func_array(array($stmt, 'bind_param'), $bind);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $crow = $res ? $res->fetch_assoc() : array();
        $total = (int) ($crow['c'] ?? 0);
        $stmt->close();
    }

    $listSql = 'SELECT id, first_name, last_name, email, phone, status, user_type, role_id, image, address, deleted, disable_login, created_at, last_online, grid_id FROM users WHERE ' . $sqlWhere . ' ORDER BY id DESC LIMIT ? OFFSET ?';
    $stmt = $db->prepare($listSql);
    $users = array();
    if ($stmt) {
        $types2 = $types . 'ii';
        $params2 = $params;
        $params2[] = $limit;
        $params2[] = $offset;
        $bind = array($types2);
        foreach ($params2 as $k => $v) {
            $bind[] = &$params2[$k];
        }
        call_user_func_array(array($stmt, 'bind_param'), $bind);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($res && ($row = $res->fetch_assoc())) {
            $users[] = factor_api_normalize_user($row);
        }
        $stmt->close();
    }

    factor_api_success(array(
        'users' => $users,
        'page' => $page,
        'limit' => $limit,
        'total' => $total,
    ), 'Users loaded.');
}

factor_api_error('Unsupported users action.', 400, array('action' => $action));
