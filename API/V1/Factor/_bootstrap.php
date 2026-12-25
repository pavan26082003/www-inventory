<?php
/**
 * Shared Factor API helpers. Factor APIs may only use factor_db2.
 * PHP 7.4.33 compatible.
 */

if (!function_exists('factor_api_config')) {
    function factor_api_config()
    {
        static $config = null;
        if ($config === null) {
            $config = require __DIR__ . '/config.php';
        }
        return $config;
    }
}

if (!function_exists('factor_api_json')) {
    function factor_api_json(array $payload, $statusCode = 200)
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

if (!function_exists('factor_api_success')) {
    function factor_api_success($data, $message = 'Success.', $statusCode = 200)
    {
        factor_api_json(array(
            'success' => true,
            'message' => (string) $message,
            'data' => $data,
            'source' => 'factor_api',
            'timestamp' => date('c'),
        ), $statusCode);
    }
}

if (!function_exists('factor_api_error')) {
    function factor_api_error($message, $statusCode = 400, $data = array())
    {
        factor_api_json(array(
            'success' => false,
            'message' => (string) $message,
            'data' => is_array($data) ? $data : array(),
            'source' => 'factor_api',
            'timestamp' => date('c'),
        ), $statusCode);
    }
}

if (!function_exists('factor_api_header')) {
    function factor_api_header($name)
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

if (!function_exists('factor_api_input')) {
    function factor_api_input()
    {
        $data = $_GET;
        $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string) $_SERVER['REQUEST_METHOD']) : 'GET';
        if ($method === 'POST' || $method === 'PUT' || $method === 'PATCH') {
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

if (!function_exists('factor_api_require_key')) {
    function factor_api_require_key(array $config)
    {
        if (empty($config['require_api_key'])) {
            return;
        }
        $expected = trim((string) ($config['api_key'] ?? ''));
        if ($expected === '') {
            factor_api_error('Factor API key is not configured on the server.', 503);
        }
        $provided = factor_api_header('X-API-Key');
        if ($provided === '' || !hash_equals($expected, $provided)) {
            factor_api_error('Unauthorized. Valid X-API-Key is required.', 401);
        }
    }
}

if (!function_exists('factor_api_db')) {
    /**
     * @return mysqli
     */
    function factor_api_db(array $config)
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
            factor_api_error('Factor database connection failed.', 503);
        }
        $db->set_charset('utf8mb4');
        $db->query("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
        return $db;
    }
}

if (!function_exists('factor_api_autoload_app')) {
    /**
     * Load App\ Factor classes for standalone API scripts.
     * API/V1/_app_autoload.php is not present on this install.
     */
    function factor_api_autoload_app()
    {
        static $registered = false;
        if ($registered) {
            return;
        }
        $registered = true;
        spl_autoload_register(static function ($class) {
            $class = (string) $class;
            if (strpos($class, 'App\\') !== 0) {
                return;
            }
            $relative = str_replace('\\', DIRECTORY_SEPARATOR, substr($class, 4)) . '.php';
            $path = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . $relative;
            if (is_file($path)) {
                require_once $path;
            }
        });
    }
}

if (!function_exists('factor_api_is_valid_grid_id')) {
    /**
     * A Factor grid_id is a 20-character alphanumeric token.
     *
     * @param mixed $gridId
     * @return bool
     */
    function factor_api_is_valid_grid_id($gridId)
    {
        return is_string($gridId) && preg_match('/^[A-Za-z0-9]{20}$/', $gridId) === 1;
    }
}

if (!function_exists('factor_api_clean_grid_id')) {
    /**
     * @param mixed $gridId
     * @return string
     */
    function factor_api_clean_grid_id($gridId)
    {
        $gridId = trim((string) $gridId);
        if ($gridId === '' || strcasecmp($gridId, 'null') === 0) {
            return '';
        }
        return $gridId;
    }
}

if (!function_exists('factor_api_user_id_for_grid')) {
    /**
     * Reverse lookup: users.grid_id → users.id. Unknown or duplicate grids return 0.
     *
     * @param mysqli $db
     * @param string $gridId
     * @return int
     */
    function factor_api_user_id_for_grid(mysqli $db, $gridId)
    {
        $row = factor_api_user_row_by_grid($db, $gridId);
        return !empty($row['id']) ? (int) $row['id'] : 0;
    }
}

if (!function_exists('factor_api_grid_id_for_user')) {
    /**
     * Lookup users.grid_id for a numeric users.id.
     *
     * @param mysqli $db
     * @param int $userId
     * @return string
     */
    function factor_api_grid_id_for_user(mysqli $db, $userId)
    {
        $userId = (int) $userId;
        if ($userId <= 0) {
            return '';
        }
        $row = factor_api_user_row($db, $userId, '');
        $gridId = factor_api_clean_grid_id($row['grid_id'] ?? '');
        return factor_api_is_valid_grid_id($gridId) ? $gridId : $gridId;
    }
}

if (!function_exists('factor_api_grid_first_payload')) {
    /**
     * Public Factor identity is grid_id. Numeric ids are not converted into a GRID.
     * A missing GRID is rejected by factor_api_resolve_subject.
     *
     * @param mysqli $db
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    function factor_api_grid_first_payload(mysqli $db, array $payload)
    {
        $pairs = array(
            'grid_id' => array('user_id', 'factor_user_id', 'main_user_id'),
            'actor_grid_id' => array('actor_user_id'),
            'target_grid_id' => array('target_user_id'),
            'invited_by_grid_id' => array('invited_by_user_id'),
            'owner_grid_id' => array('current_owner_user_id', 'owner_user_id'),
            'employee_grid_id' => array('employee_user_id'),
            'to_grid_id' => array('to_user_id'),
        );
        foreach ($pairs as $gridKey => $idKeys) {
            $gridId = factor_api_clean_grid_id($payload[$gridKey] ?? '');
            if ($gridId !== '') {
                $payload[$gridKey] = $gridId;
            }
        }
        return $payload;
    }
}

if (!function_exists('factor_api_user_row_by_grid')) {
    function factor_api_user_row_by_grid(mysqli $db, $gridId)
    {
        $gridId = trim((string) $gridId);
        if ($gridId === '' || strlen($gridId) > 100 || preg_match('/[\x00-\x1F\x7F]/', $gridId)) {
            return array();
        }
        $stmt = $db->prepare('SELECT id, first_name, last_name, email, phone, status, user_type, role_id, image, address, deleted, disable_login, email_verified, job_title, created_at, last_online, first_login_at, grid_id FROM users WHERE grid_id = ? AND deleted = 0 LIMIT 2');
        if (!$stmt) {
            return array();
        }
        $stmt->bind_param('s', $gridId);
        $stmt->execute();
        $res = $stmt->get_result();
        $matches = array();
        while ($res && ($row = $res->fetch_assoc())) {
            if (strcmp(trim((string) ($row['grid_id'] ?? '')), $gridId) === 0) {
                $matches[] = $row;
            }
        }
        $stmt->close();
        return count($matches) === 1 ? $matches[0] : array();
    }
}

if (!function_exists('factor_api_resolve_subject')) {
    /**
     * Resolve a Factor account by GRID ID. A numeric user id is not an identity.
     * Email may locate an account, and that account must already have a GRID.
     *
     * @return array<string,mixed>
     */
    function factor_api_resolve_subject(mysqli $db, array $input)
    {
        $input = factor_api_grid_first_payload($db, $input);
        $gridRaw = trim((string) ($input['grid_id'] ?? ''));
        $gridPresent = $gridRaw !== '' && strcasecmp($gridRaw, 'null') !== 0;
        if ($gridPresent && (strlen($gridRaw) > 100 || preg_match('/[\x00-\x1F\x7F]/', $gridRaw))) {
            return array('ok' => false, 'user_id' => 0, 'grid_id' => null, 'row' => array(), 'message' => 'GRID ID is malformed.', 'status' => 422);
        }
        $userId = (int) ($input['user_id'] ?? $input['factor_user_id'] ?? $input['main_user_id'] ?? $input['id'] ?? 0);
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        if ($gridPresent) {
            $row = factor_api_user_row_by_grid($db, $gridRaw);
            if (empty($row['id'])) {
                return array('ok' => false, 'user_id' => 0, 'grid_id' => null, 'row' => array(), 'message' => 'Unknown GRID ID.', 'status' => 422);
            }
            $stored = trim((string) ($row['grid_id'] ?? ''));
            if ($stored === '') {
                return array('ok' => false, 'user_id' => (int) $row['id'], 'grid_id' => null, 'row' => array(), 'message' => 'This account has no GRID ID. Access is blocked.', 'status' => 403);
            }
            if ($userId > 0 && (int) $row['id'] !== $userId) {
                return array('ok' => false, 'user_id' => (int) $row['id'], 'grid_id' => $stored, 'row' => array(), 'message' => 'The numeric user id and GRID ID do not refer to the same Factor account.', 'status' => 422);
            }
            return array('ok' => true, 'user_id' => (int) $row['id'], 'grid_id' => $stored, 'row' => $row, 'message' => '', 'status' => 200);
        }
        if ($email === '') {
            return array('ok' => false, 'user_id' => 0, 'grid_id' => null, 'row' => array(), 'message' => 'GRID ID is required. Access is blocked.', 'status' => 403);
        }
        $row = factor_api_user_row($db, 0, $email);
        if (empty($row['id'])) {
            return array('ok' => false, 'user_id' => 0, 'grid_id' => null, 'row' => array(), 'message' => 'GRID ID is required. Access is blocked.', 'status' => 403);
        }
        $stored = trim((string) ($row['grid_id'] ?? ''));
        if ($stored === '') {
            return array('ok' => false, 'user_id' => (int) $row['id'], 'grid_id' => null, 'row' => array(), 'message' => 'This account has no GRID ID. Access is blocked.', 'status' => 403);
        }
        return array('ok' => true, 'user_id' => (int) $row['id'], 'grid_id' => $stored, 'row' => $row, 'message' => '', 'status' => 200);
    }
}

if (!function_exists('factor_api_user_row')) {
    function factor_api_user_row(mysqli $db, $userId = 0, $email = '')
    {
        $userId = (int) $userId;
        $email = strtolower(trim((string) $email));
        if ($userId <= 0 && $email === '') {
            return array();
        }
        // Live factor_db2.users columns (no canonical_factor_id).
        $sqlBase = "SELECT id, first_name, last_name, email, phone, status, user_type, role_id, image, address, deleted, disable_login, email_verified, job_title, created_at, last_online, first_login_at, grid_id FROM users WHERE deleted = 0 AND ";
        if ($userId > 0) {
            $stmt = $db->prepare($sqlBase . 'id = ? LIMIT 1');
            if (!$stmt) {
                $stmt = $db->prepare("SELECT id, first_name, last_name, email, phone, status, user_type, role_id, image, address, deleted, disable_login, created_at, last_online FROM users WHERE id = ? AND deleted = 0 LIMIT 1");
            }
            if (!$stmt) {
                return array();
            }
            $stmt->bind_param('i', $userId);
        } else {
            $stmt = $db->prepare($sqlBase . 'LOWER(email) = ? LIMIT 1');
            if (!$stmt) {
                $stmt = $db->prepare("SELECT id, first_name, last_name, email, phone, status, user_type, role_id, image, address, deleted, disable_login, created_at, last_online FROM users WHERE LOWER(email) = ? AND deleted = 0 LIMIT 1");
            }
            if (!$stmt) {
                return array();
            }
            $stmt->bind_param('s', $email);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : array();
        $stmt->close();
        return is_array($row) ? $row : array();
    }
}

if (!function_exists('factor_api_require_actor_for_sensitive_read')) {
    /**
     * API key alone cannot read another user's bank/documents.
     * Allowed when actor_user_id === target user, or actor is brand owner for brand_id.
     */
    function factor_api_require_actor_for_sensitive_read(mysqli $db, $targetUserId, $actorUserId, $brandId = '')
    {
        $targetUserId = (int) $targetUserId;
        $actorUserId = (int) $actorUserId;
        $brandId = strtoupper(trim((string) $brandId));
        if ($actorUserId <= 0) {
            factor_api_error('Acting user is required. An API key alone cannot read another user\'s sensitive Factor data.', 403, array(
                'denial_reason' => 'access_denied_missing_acting_user',
            ));
        }
        if ($targetUserId > 0 && $actorUserId === $targetUserId) {
            return;
        }
        if ($brandId === '') {
            factor_api_error('brand_id is required when reading another user\'s sensitive data.', 403, array(
                'denial_reason' => 'access_denied_missing_brand_for_actor_scope',
            ));
        }
        $stmt = $db->prepare("SELECT id, current_owner_user_id, user_id FROM brands WHERE (brand_id = ? OR id = ?) AND status = 'active' LIMIT 1");
        if (!$stmt) {
            factor_api_error('Unable to verify acting brand owner.', 500);
        }
        $brandNumeric = ctype_digit($brandId) ? (int) $brandId : 0;
        $stmt->bind_param('si', $brandId, $brandNumeric);
        $stmt->execute();
        $res = $stmt->get_result();
        $brand = $res ? $res->fetch_assoc() : array();
        $stmt->close();
        $ownerId = (int) ($brand['current_owner_user_id'] ?? 0);
        $legacyOwner = (int) ($brand['user_id'] ?? 0);
        if ($ownerId !== $actorUserId && $legacyOwner !== $actorUserId) {
            factor_api_error('Unauthorized: acting user is not the brand owner for this sensitive read.', 403, array(
                'denial_reason' => 'access_denied_unauthorized_acting_user',
                'actor_user_id' => $actorUserId,
                'target_user_id' => $targetUserId,
                'brand_id' => $brandId,
            ));
        }
    }
}

if (!function_exists('factor_api_normalize_user')) {
    function factor_api_normalize_user(array $row)
    {
        if (empty($row['id'])) {
            return array();
        }
        $id = (int) $row['id'];
        $first = trim((string) ($row['first_name'] ?? ''));
        $last = trim((string) ($row['last_name'] ?? ''));
        $display = trim($first . ' ' . $last);
        if ($display === '') {
            $display = (string) ($row['email'] ?? ('User #' . $id));
        }
        $status = strtolower(trim((string) ($row['status'] ?? 'active')));
        $disabled = !empty($row['disable_login']);
        $hasLoggedIn = !empty($row['first_login_at']) || !empty($row['last_online']);
        $emailVerified = array_key_exists('email_verified', $row) ? !empty($row['email_verified']) : true;
        $active = ($status === 'active' && !$disabled);
        $identityStatus = 'registered';
        if (!$active) {
            $identityStatus = 'inactive';
        } elseif (!$hasLoggedIn) {
            $identityStatus = 'registered_not_logged_in';
        } elseif ($emailVerified) {
            $identityStatus = 'verified';
        }

        return array(
            'exists' => true,
            'account_exists' => true,
            'id' => $id,
            'user_id' => $id,
            'main_user_id' => $id,
            'factor_id' => $id,
            'external_user_id' => $id,
            'canonical_factor_id' => (string) $id,
            'first_name' => $first,
            'last_name' => $last,
            'display_name' => $display,
            'full_name' => $display,
            'email' => (string) ($row['email'] ?? ''),
            'phone' => (string) ($row['phone'] ?? ''),
            'mobile' => (string) ($row['phone'] ?? ''),
            'job_title' => (string) ($row['job_title'] ?? ''),
            'status' => $status,
            'account_status' => $status,
            'identity_status' => $identityStatus,
            'login_status' => $hasLoggedIn ? 'logged_in' : 'never_logged_in',
            'has_logged_in' => $hasLoggedIn ? 1 : 0,
            'email_verified' => $emailVerified ? 1 : 0,
            'is_active' => $active ? 1 : 0,
            'usable' => $active ? 1 : 0,
            'user_type' => (string) ($row['user_type'] ?? ''),
            'role_id' => (int) ($row['role_id'] ?? 0),
            'photo' => (string) ($row['image'] ?? ''),
            'address' => (string) ($row['address'] ?? ''),
            'grid_id' => trim((string) ($row['grid_id'] ?? '')) === '' ? null : trim((string) ($row['grid_id'] ?? '')),
        );
    }
}
