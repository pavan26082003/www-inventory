<?php

declare(strict_types=1);

/**
 * Standalone ERP Tracking API bootstrap.
 *
 * This file is intentionally independent from CodeIgniter controllers because
 * this ERP keeps module APIs under /API/V1/*.
 * PHP 7.4 compatible.
 */

if (defined('ERP_TRACKING_API_BOOTSTRAPPED')) {
    return;
}

define('ERP_TRACKING_API_BOOTSTRAPPED', true);

/** Bumped when Live Tracking CRM peer-read access changes. Visible in JSON + X-Tracking-Build. */
if (!defined('TRACKING_API_BUILD')) {
    define('TRACKING_API_BUILD', '20261208-universal-foundation-stage1');
}

require_once __DIR__ . '/_quality.php';
require_once __DIR__ . '/_authorization.php';

date_default_timezone_set(tracking_env_string('TRACKING_APP_TIMEZONE', 'Asia/Kolkata'));

/**
 * Load the project .env once.
 *
 * This API deliberately does not boot CodeIgniter, so nothing else populates
 * the environment for it. Without this, every lookup below silently falls back
 * to the development defaults, and on a server that configures the ERP through
 * .env the session store cannot be reached at all — which surfaces to the user
 * as "Tracking authentication required" rather than as a configuration error.
 *
 * Real environment variables always win; .env only fills the gaps.
 *
 * @return array<string,string>
 */
function tracking_dotenv(): array
{
    static $vars = null;
    if ($vars !== null) {
        return $vars;
    }

    $vars = array();
    $file = dirname(__DIR__, 3) . '/.env';
    if (!is_file($file) || !is_readable($file)) {
        return $vars;
    }

    $lines = @file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return $vars;
    }

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }

        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);

        if ($name === '' || $name[0] === '#') {
            continue;
        }

        // Strip one layer of matching quotes.
        $len = strlen($value);
        if ($len >= 2) {
            $first = $value[0];
            if (($first === '"' || $first === "'") && substr($value, -1) === $first) {
                $value = substr($value, 1, -1);
            }
        }

        $vars[$name] = $value;
    }

    return $vars;
}

function tracking_env_string(string $key, string $default): string
{
    $value = getenv($key);

    if ($value === false || trim((string) $value) === '') {
        $dotenv = tracking_dotenv();
        $value = array_key_exists($key, $dotenv) ? $dotenv[$key] : false;
    }

    if ($value === false) {
        return $default;
    }

    $value = trim((string) $value);
    return $value !== '' ? $value : $default;
}

/**
 * Optional setting: null means absent; an explicit empty password stays empty.
 * The standalone API uses the same environment sources as the CI application.
 */
function tracking_env_optional(string $key): ?string
{
    $value = getenv($key);
    if ($value !== false) {
        return (string) $value;
    }
    foreach (array($_ENV, $_SERVER) as $source) {
        if (array_key_exists($key, $source) && is_scalar($source[$key])) {
            return (string) $source[$key];
        }
    }
    $dotenv = tracking_dotenv();
    return array_key_exists($key, $dotenv) ? (string) $dotenv[$key] : null;
}

/**
 * Read deployed CI configuration defaults without booting CI, starting another
 * session, executing config constructors, or making a database connection.
 * Dynamic constructor/registrar overrides must use ERP_SESSION_* explicitly.
 */
function tracking_ci_config_defaults(string $name): array
{
    static $cache = array();
    if (isset($cache[$name])) {
        return $cache[$name];
    }
    if (!in_array($name, array('App', 'Database'), true)) {
        throw new RuntimeException('Unsupported Tracking configuration source.');
    }
    $root = dirname(__DIR__, 3);
    if (!defined('APPPATH')) {
        define('APPPATH', $root . '/app/');
    }
    if (!defined('ENVIRONMENT')) {
        define('ENVIRONMENT', tracking_env_string('CI_ENVIRONMENT', 'production'));
    }
    $files = array(
        'CodeIgniter\\Config\\BaseConfig' => $root . '/system/Config/BaseConfig.php',
    );
    if ($name === 'Database') {
        $files['CodeIgniter\\Database\\Config'] = $root . '/system/Database/Config.php';
    }
    $class = 'Config\\' . $name;
    $files[$class] = $root . '/app/Config/' . $name . '.php';
    foreach ($files as $dependency => $file) {
        if (!class_exists($dependency, false)) {
            if (!is_file($file) || !is_readable($file)) {
                throw new RuntimeException('Tracking session configuration is unavailable.');
            }
            require_once $file;
        }
    }
    $reflection = new ReflectionClass($class);
    $cache[$name] = $reflection->getDefaultProperties();
    return $cache[$name];
}

/**
 * Pure resolver, separated so production config choices can be tested offline.
 * Explicit session overrides > selected CI group env > deployed config values.
 * ERP business DB variables are not a login-session database configuration.
 */
function tracking_resolve_session_config(array $database, array $app, callable $env): array
{
    $appValue = static function (string $override, string $field, $default) use ($app, $env) {
        foreach (array($override, 'app.' . $field) as $key) {
            $value = $env($key);
            if ($value !== null) {
                return $value;
            }
        }
        return $app[$field] ?? $default;
    };
    $group = (string) $appValue('ERP_SESSION_DB_GROUP', 'sessionDBGroup',
        $env('database.defaultGroup') ?? ($database['defaultGroup'] ?? 'default'));
    if ($group === '') {
        $group = (string) ($database['defaultGroup'] ?? 'default');
    }
    if (!isset($database[$group]) || !is_array($database[$group])) {
        throw new RuntimeException('Tracking session database group is unavailable.');
    }
    $connection = $database[$group];
    $setting = static function (string $suffix, string $field, $default) use ($env, $group, $connection) {
        foreach (array('ERP_SESSION_DB_' . $suffix, 'database.' . $group . '.' . $field) as $key) {
            $value = $env($key);
            if ($value !== null) {
                return $value;
            }
        }
        return $connection[$field] ?? $default;
    };
    $driver = (string) $appValue('ERP_SESSION_DRIVER', 'sessionDriver', '');
    if ($driver !== 'CodeIgniter\\Session\\Handlers\\DatabaseHandler'
        || strtolower((string) $setting('DRIVER', 'DBDriver', 'MySQLi')) !== 'mysqli') {
        throw new RuntimeException('Tracking requires a configured MySQL database session store.');
    }
    // Do not silently ignore a DSN that supplies different credentials.
    if ((string) ($env('database.' . $group . '.DSN') ?? ($connection['DSN'] ?? '')) !== '') {
        foreach (array('HOST', 'USERNAME', 'PASSWORD', 'DATABASE', 'PORT') as $suffix) {
            if ($env('ERP_SESSION_DB_' . $suffix) === null) {
                throw new RuntimeException('DSN session stores require explicit Tracking session connection settings.');
            }
        }
    }
    $table = (string) $appValue('ERP_SESSION_TABLE', 'sessionSavePath', 'ci_sessions');
    $prefix = (string) $setting('PREFIX', 'DBPrefix', '');
    if ($env('ERP_SESSION_TABLE') === null && $prefix !== '' && strpos($table, $prefix) !== 0) {
        $table = $prefix . $table;
    }
    if (!preg_match('/^[a-zA-Z0-9_]+$/D', $table)) {
        throw new RuntimeException('Invalid Tracking session table configuration.');
    }
    $port = filter_var($setting('PORT', 'port', 3306), FILTER_VALIDATE_INT);
    $lifetime = filter_var($appValue('ERP_SESSION_LIFETIME', 'sessionExpiration', 7200), FILTER_VALIDATE_INT);
    if ($port === false || $port < 1 || $port > 65535 || $lifetime === false || $lifetime < 0) {
        throw new RuntimeException('Invalid Tracking session port or lifetime.');
    }
    $result = array(
        'hostname' => (string) $setting('HOST', 'hostname', ''),
        'username' => (string) $setting('USERNAME', 'username', ''),
        'password' => (string) $setting('PASSWORD', 'password', ''),
        'database' => (string) $setting('DATABASE', 'database', ''),
        'port' => (int) $port,
        'charset' => (string) $setting('CHARSET', 'charset', 'utf8mb4'),
        'table' => $table,
        'cookie' => (string) $appValue('ERP_SESSION_COOKIE', 'sessionCookieName', 'ci_session'),
        'lifetime' => (int) $lifetime,
    );
    foreach (array('hostname', 'username', 'database', 'charset', 'cookie') as $required) {
        if (trim($result[$required]) === '') {
            throw new RuntimeException('Incomplete Tracking session configuration.');
        }
    }
    return $result;
}

function tracking_session_configuration(): array
{
    return tracking_resolve_session_config(
        tracking_ci_config_defaults('Database'),
        tracking_ci_config_defaults('App'),
        'tracking_env_optional'
    );
}

/** Safe diagnostic: no credentials, schema names, session ids or SQL. */
function tracking_auth_diagnostic(?array $details = null): array
{
    static $current = array();
    if ($details !== null) {
        $current = $details;
    }
    return $current;
}

function tracking_store_failure(string $reason, string $stage, int $code = 0): void
{
    tracking_auth_reason($reason);
    tracking_auth_diagnostic(array('stage' => $stage, 'database_error_code' => $code));
    error_log('[Tracking authentication] reason=' . $reason . ' stage=' . $stage . ' code=' . $code);
}

/** Keep failure messages specific without changing the authentication boundary. */
function tracking_auth_failure_message(string $reason): string
{
    if ($reason === 'session_store_unavailable') {
        return 'Tracking cannot access a required database. Please ask your administrator to check the server session database configuration.';
    }
    if ($reason === 'hrms_store_unavailable') {
        return 'Work Presence cannot access the HRMS database. Please ask your administrator to check the HRMS database configuration.';
    }
    if (in_array($reason, array('no_session_cookie', 'malformed_session_cookie', 'session_not_found'), true)) {
        return 'Tracking authentication required. Please log in to the ERP portal first.';
    }
    if (in_array($reason, array('hrms_user_not_mapped', 'hrms_user_inactive'), true)) {
        return 'Work Presence requires an active HRMS employee record for this sign-in. Please contact your administrator.';
    }
    return 'Tracking could not read your ERP sign-in. Please sign in again; if this continues, contact your administrator.';
}

/**
 * Fetch the first row of an executed statement without requiring mysqlnd.
 *
 * mysqli_stmt::get_result() only exists when PHP is built with mysqlnd. On a
 * host without it the call raises Error, which the session resolver catches and
 * turns into a plain 401 — an authentication failure that is really a missing
 * PHP extension. bind_result()/fetch() works everywhere.
 *
 * @param  array<int,string> $columns Column names, in SELECT order.
 * @return array<string,mixed>
 */
function tracking_stmt_first_row(mysqli_stmt $stmt, array $columns): array
{
    if (method_exists($stmt, 'get_result')) {
        $result = @$stmt->get_result();
        if ($result !== false) {
            $row = $result->fetch_assoc();
            return is_array($row) ? $row : array();
        }
    }

    /*
     * Buffer first. The session `data` column is a BLOB, and an unbuffered
     * bind_result() can hand back a truncated value for large columns.
     */
    @$stmt->store_result();

    $bound = array();
    $refs = array();
    foreach ($columns as $column) {
        $bound[$column] = null;
        $refs[] = &$bound[$column];
    }

    if (!@call_user_func_array(array($stmt, 'bind_result'), $refs)) {
        return array();
    }

    if (!$stmt->fetch()) {
        return array();
    }

    @$stmt->free_result();

    return $bound;
}

function tracking_env_int(string $key, int $default): int
{
    $value = tracking_env_optional($key);
    if ($value === null) {
        return $default;
    }

    $validated = filter_var($value, FILTER_VALIDATE_INT);
    return $validated !== false ? (int) $validated : $default;
}

function tracking_db(): mysqli
{
    static $db = null;

    if ($db instanceof mysqli && !empty($GLOBALS['tracking_start_transaction'])) return $db;
    if ($db instanceof mysqli && @$db->ping()) {
        return $db;
    }

    /*
     * Tracking_Database.php is the single source of truth for tracking_db.
     * The standalone /API/V1/Tracking endpoints must not maintain a second
     * set of host/user/password/database settings of their own.
     */
    $configFile = dirname(__DIR__, 3) . '/app/Config/Tracking_Database.php';
    if (!class_exists('Config\Tracking_Database', false)) {
        if (!is_file($configFile) || !is_readable($configFile)) {
            error_log('[Tracking database] Config/Tracking_Database.php is unavailable.');
            tracking_json_response(false, 'Tracking database configuration is unavailable.', array(), 500);
        }
        require_once $configFile;
    }

    try {
        $db = \Config\Tracking_Database::connect();
    } catch (Throwable $ex) {
        error_log('[Tracking database] connection failed code=' . (int) $ex->getCode() . ' message=' . $ex->getMessage());
        tracking_json_response(false, 'Tracking database connection failed.', array(), 500);
    }

    return $db;
}

function tracking_json_response(bool $success, string $message, array $data = array(), int $statusCode = 200): void
{
    if (!empty($GLOBALS['tracking_start_transaction'])) {
        try { tracking_db()->rollback(); } catch (Throwable $ignored) {}
        $GLOBALS['tracking_start_transaction'] = false;
    }
    if (!empty($GLOBALS['tracking_start_lock'])) {
        $key = $GLOBALS['tracking_start_lock'];
        unset($GLOBALS['tracking_start_lock']);
        try {
            $stmt = tracking_db()->prepare('SELECT RELEASE_LOCK(?)');
            if ($stmt) { $stmt->bind_param('s', $key); $stmt->execute(); $stmt->close(); }
        } catch (Throwable $ignored) {}
    }
    $build = defined('TRACKING_API_BUILD') ? (string) TRACKING_API_BUILD : 'unknown';

    if (!headers_sent()) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('X-Tracking-Build: ' . $build);
    }

    echo json_encode(array(
        'success' => $success,
        'message' => $message,
        'build' => $build,
        'data' => tracking_redact_secrets($data),
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function tracking_now(): string
{
    try {
        $dt = new DateTime('now', new DateTimeZone('Asia/Kolkata'));
        return $dt->format('Y-m-d H:i:s');
    } catch (Throwable $e) {
        return date('Y-m-d H:i:s');
    }
}

function tracking_is_work_presence_session(array $session): bool
{
    return (string) ($session['reference_type'] ?? '') === 'hrms_work_presence';
}

function tracking_reject_presence_as_work_evidence(array $session): void
{
    if (tracking_is_work_presence_session($session)) {
        tracking_json_response(false, 'Work Presence is operational telemetry and cannot be used as Field Operations work evidence.', array(
            'reference_type' => 'hrms_work_presence',
        ), 403);
    }
}

/**
 * Retired HRMS lookups. Tracking no longer opens hrms_db.
 * The function names remain so older callers do not fatal.
 */
function tracking_hrms_connection(): ?mysqli
{
    return null;
}

function tracking_hrms_query_one(string $sql, array $params, array $columns, bool &$available): array
{
    unset($sql, $params, $columns);
    $available = false;
    return array();
}

function tracking_hrms_fetch_one(string $sql, array $params = array()): array
{
    unset($sql, $params);
    return array();
}

function tracking_hrms_is_field_agent(string $brandId, int $hrmsUserId): bool
{
    unset($brandId, $hrmsUserId);
    return false;
}

function tracking_hrms_is_remote_profile(string $brandId, int $hrmsUserId): bool
{
    unset($brandId, $hrmsUserId);
    return false;
}

function tracking_assert_work_presence_start(array $actor, array &$payload): void
{
    unset($actor, $payload);
}

function tracking_pause_presence_for_actor(array $actor): void
{
    unset($actor);
}

function tracking_qualified_hrms_table(string $table): string
{
    unset($table);
    return '';
}

function tracking_enrich_hrms_assignment_session(array $session): array
{
    return $session;
}
function tracking_project_root(): string
{
    // /www/API/V1/Tracking -> /www
    return dirname(__DIR__, 3);
}

function tracking_request_payload(): array
{
    $payload = array();

    $raw = file_get_contents('php://input');
    if (is_string($raw) && trim($raw) !== '') {
        $json = json_decode($raw, true);
        if (is_array($json)) {
            $payload = $json;
        }
    }

    if (!empty($_POST)) {
        $payload = array_merge($payload, $_POST);
    }

    if (!empty($_GET)) {
        $payload = array_merge($payload, $_GET);
    }

    return $payload;
}

function tracking_action(string $default = ''): string
{
    return strtolower(trim((string) ($_GET['action'] ?? $_POST['action'] ?? $default)));
}

function tracking_positive_int(array $payload, array $keys): int
{
    foreach ($keys as $key) {
        if (!isset($payload[$key])) {
            continue;
        }

        $value = filter_var($payload[$key], FILTER_VALIDATE_INT);
        if ($value !== false && (int) $value > 0) {
            return (int) $value;
        }
    }

    return 0;
}

/** Factor brand or branch code. Never cast BR… / BH… / BI… to an integer. */
function tracking_org_id($value): string
{
    $value = trim((string) $value);
    if ($value === '' || $value === '0') {
        return '';
    }
    return $value;
}

function tracking_same_org($left, $right): bool
{
    $left = tracking_org_id($left);
    $right = tracking_org_id($right);
    return $left !== '' && $right !== '' && strcasecmp($left, $right) === 0;
}

/** Module key supplied by the caller. A new module does not need a Tracking code change. */
function tracking_module_key($value): string
{
    $value = strtolower(trim((string) $value));
    if (!preg_match('/^[a-z][a-z0-9_]{0,59}$/', $value)) {
        return '';
    }
    return $value;
}

function tracking_string(array $payload, array $keys, string $default = ''): string
{
    foreach ($keys as $key) {
        if (!isset($payload[$key])) {
            continue;
        }

        $value = trim((string) $payload[$key]);
        if ($value !== '') {
            return $value;
        }
    }

    return $default;
}

function tracking_nullable_string($value): ?string
{
    $value = trim((string) $value);
    return $value !== '' ? $value : null;
}

function tracking_nullable_float(array $payload, string $key): ?float
{
    if (!isset($payload[$key]) || $payload[$key] === '') {
        return null;
    }

    return is_numeric($payload[$key]) ? (float) $payload[$key] : null;
}

function tracking_redact_secrets($value)
{
    if (!is_array($value)) return $value;
    foreach ($value as $key => $item) {
        if (is_string($key) && in_array(strtolower($key), array('authorization_token','tracking_authorization','authorization','token_hash','x-api-key','x-factor-actor-proof'), true)) {
            unset($value[$key]);
            continue;
        }
        if (is_array($item)) $value[$key] = tracking_redact_secrets($item);
        elseif (is_string($key) && substr($key, -5) === '_json' && is_string($item)) {
            $decoded = json_decode($item, true);
            if (is_array($decoded)) $value[$key] = json_encode(tracking_redact_secrets($decoded), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }
    return $value;
}

function tracking_json_or_null($value): ?string
{
    if ($value === null) return null;
    if (is_string($value)) {
        $decoded = json_decode($value, true);
        if (!is_array($decoded)) return $value;
        $value = $decoded;
    }
    return json_encode(tracking_redact_secrets($value), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function tracking_param_types(array $params): string
{
    $types = '';
    foreach ($params as $param) {
        if (is_int($param)) {
            $types .= 'i';
        } elseif (is_float($param)) {
            $types .= 'd';
        } else {
            $types .= 's';
        }
    }
    return $types;
}

function tracking_prepare_execute(string $sql, array $params = array())
{
    $db = tracking_db();
    try {
    $stmt = $db->prepare($sql);
    if (!$stmt) {
        error_log('[Tracking] SQL prepare failed: ' . $db->error);
        tracking_json_response(false, 'Tracking storage temporarily unavailable.', array('reason'=>'storage_unavailable','retryable'=>true), 500);
    }

    if (!empty($params)) {
        $types = tracking_param_types($params);
        $stmt->bind_param($types, ...$params);
    }

    if (!$stmt->execute()) {
        $error = $stmt->error;
        $stmt->close();
        error_log('[Tracking] SQL execute failed: ' . $error);
        tracking_json_response(false, 'Tracking storage temporarily unavailable.', array('reason'=>'storage_unavailable','retryable'=>true), 500);
    }

    } catch (\mysqli_sql_exception $e) {
        error_log('[Tracking] SQL operation failed: '.$e->getMessage());
        tracking_json_response(false, 'Tracking storage temporarily unavailable.', array('reason'=>'storage_unavailable','retryable'=>true), 500);
    }

    return $stmt;
}

function tracking_fetch_all(string $sql, array $params = array()): array
{
    $stmt = tracking_prepare_execute($sql, $params);
    $result = $stmt->get_result();
    if (!$result) {
        $stmt->close();
        return array();
    }

    $rows = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $rows;
}

function tracking_fetch_one(string $sql, array $params = array()): array
{
    $rows = tracking_fetch_all($sql, $params);
    return $rows[0] ?? array();
}

function tracking_insert(string $table, array $data): int
{
    if (empty($data)) {
        return 0;
    }

    $columns = array_keys($data);
    $quoted = array();
    foreach ($columns as $column) {
        $quoted[] = '`' . str_replace('`', '', $column) . '`';
    }

    $placeholders = array_fill(0, count($columns), '?');
    $sql = 'INSERT INTO `' . str_replace('`', '', $table) . '` (' . implode(', ', $quoted) . ') VALUES (' . implode(', ', $placeholders) . ')';
    $stmt = tracking_prepare_execute($sql, array_values($data));
    $insertId = (int) tracking_db()->insert_id;
    $stmt->close();

    return $insertId;
}

function tracking_update(string $table, array $data, array $where): bool
{
    if (empty($data) || empty($where)) {
        return false;
    }

    $set = array();
    foreach (array_keys($data) as $column) {
        $set[] = '`' . str_replace('`', '', $column) . '` = ?';
    }

    $whereParts = array();
    foreach (array_keys($where) as $column) {
        $whereParts[] = '`' . str_replace('`', '', $column) . '` = ?';
    }

    $sql = 'UPDATE `' . str_replace('`', '', $table) . '` SET ' . implode(', ', $set) . ' WHERE ' . implode(' AND ', $whereParts);
    $stmt = tracking_prepare_execute($sql, array_merge(array_values($data), array_values($where)));
    $ok = $stmt->affected_rows >= 0;
    $stmt->close();

    return $ok;
}

/**
 * Read the authenticated ERP actor from the CI4 database session.
 *
 * The standalone Tracking API cannot boot CI4, but it can read the same
 * database session table that CI4 writes. Identity is resolved from the
 * server-side session — never from client-provided IDs.
 *
 * Session chain (universal Tracking):
 *   1. ci_session cookie → default CI session store (session data blob)
 *   2. session data → Factor / main user id
 *   3. brand and employee ids already stored in that server session
 *
 * HRMS Work Presence and field eligibility are decided by HRMS before it
 * issues a Tracking grant. CRM, Sales, and other modules authenticate with Factor.
 *
 * Client-supplied IDs (brand_id, branch_id, etc.) are accepted only as
 * validated business references after the session resolves the identity.
 */
/**
 * Why the last actor resolution failed.
 *
 * A fixed vocabulary, safe to show in a browser: it names the link of the chain
 * that broke without revealing cookies, session ids, schema names or SQL.
 * Every value is one of:
 *   no_session_cookie, malformed_session_cookie, session_store_unavailable,
 *   session_not_found, session_unreadable, session_user_missing,
 *   hrms_store_unavailable, hrms_user_not_mapped, hrms_user_inactive, ok
 */
function tracking_auth_reason(string $set = ''): string
{
    static $reason = 'ok';
    if ($set !== '') {
        $reason = $set;
    }

    return $reason;
}

/**
 * True only for Work Presence rules that read HRMS profiles.
 * A field visit is started by HRMS and uses the Factor session. It does not
 * require Tracking to open the HRMS database.
 */
function tracking_payload_requires_hrms_employee(array $payload): bool
{
    unset($payload);
    return false;
    $ref = strtolower(tracking_string($payload, array('reference_type')));
    $purpose = strtolower(tracking_string($payload, array('purpose')));

    if ($ref === 'hrms_work_presence') {
        return true;
    }
    if (in_array($purpose, array('field_presence', 'remote_presence'), true)) {
        return true;
    }

    return false;
}

/**
 * Build a Factor-authenticated Tracking actor from the CI session when HRMS
 * enrichment is unavailable or not required for this module.
 *
 * @param array<string,mixed> $sessionData
 * @param array<string,mixed> $payload
 * @param int $mainUserId
 * @param int $brandHintId
 * @param string $emailHint
 * @param string $mappingSource
 * @return array<string,mixed>
 */
function tracking_factor_actor_from_session(
    array $sessionData,
    array $payload,
    int $mainUserId,
    $brandHintId,
    string $emailHint,
    string $mappingSource = 'factor_session'
): array {
    $resolvedFactorUserId = (int) (
        $sessionData['factor_user_id']
        ?? $sessionData['hrms_factor_user_id']
        ?? $mainUserId
    );
    if ($resolvedFactorUserId <= 0) {
        $resolvedFactorUserId = $mainUserId;
    }

    $resolvedExternalUserId = (int) (
        $sessionData['hrms_external_user_id']
        ?? $sessionData['user_id']
        ?? $sessionData['main_user_id']
        ?? $mainUserId
    );
    if ($resolvedExternalUserId <= 0) {
        $resolvedExternalUserId = $mainUserId;
    }

    unset($payload);
    $hrmsUserId = (int) (
        $sessionData['hrms_user_id']
        ?? $sessionData['hrms_employee_user_id']
        ?? 0
    );

    $resolvedBrandId = tracking_org_id($brandHintId);
    if ($resolvedBrandId === '') {
        $resolvedBrandId = tracking_org_id(
            $sessionData['sales_factor_brand_id']
            ?? ($sessionData['factor_brand_id']
            ?? ($sessionData['finance_factor_brand_id']
            ?? ($sessionData['brand_id'] ?? ($sessionData['company_id'] ?? ''))))
        );
    }

    $resolvedBranchId = tracking_org_id(
        $sessionData['hrms_branch_id']
        ?? ($sessionData['sales_factor_branch_id']
        ?? ($sessionData['factor_branch_id'] ?? ($sessionData['branch_id'] ?? '')))
    );

    $resolvedDepartmentId = (int) (
        $sessionData['hrms_department_id']
        ?? $sessionData['department_id']
        ?? 0
    );

    $displayName = trim((string) (
        $sessionData['display_name']
        ?? $sessionData['user_name']
        ?? $sessionData['appuser']
        ?? ''
    ));

    $resolvedEmail = $emailHint;

    tracking_auth_reason('ok');
    tracking_auth_diagnostic(array(
        'mapping_source' => $mappingSource,
        'brand_scoped' => $resolvedBrandId !== '' ? 1 : 0,
        'hrms_store_optional' => 1,
    ));

    return array(
        'authenticated'  => true,
        'main_user_id'   => $mainUserId,
        'factor_user_id' => $resolvedFactorUserId,
        'erp_user_id'    => $resolvedExternalUserId,
        'hrms_user_id'   => $hrmsUserId,
        'employee_id'    => $hrmsUserId,
        'brand_id'       => $resolvedBrandId,
        'branch_id'      => $resolvedBranchId,
        'department_id'  => $resolvedDepartmentId,
        'display_name'   => $displayName,
        'email'          => $resolvedEmail,
        'status'         => '',
        'user_type'      => '',
        'employee_code'  => '',
        'source'         => 'factor_session_tracking',
    );
}

function tracking_actor_from_erp_session(array $payload = array()): array
{
    tracking_auth_diagnostic(array());
    $empty = array(
        'authenticated' => false,
        'main_user_id'  => 0,
        'factor_user_id' => 0,
        'erp_user_id'   => 0,
        'hrms_user_id'  => 0,
        'employee_id'   => 0,
        'brand_id'      => '',
        'branch_id'     => '',
        'department_id' => 0,
        'display_name'  => '',
        'email'         => '',
        'source'        => 'none',
        'status'        => '',
        'user_type'     => '',
    );

    try {
        $sessionConfig = tracking_session_configuration();
    } catch (Throwable $ex) {
        tracking_store_failure('session_store_unavailable', 'configuration', (int) $ex->getCode());
        return $empty;
    }
    $cookieName = $sessionConfig['cookie'];
    $sessionId  = $_COOKIE[$cookieName] ?? '';
    if ($sessionId === '') {
        tracking_auth_reason('no_session_cookie');
        return $empty;
    }

    // Sanitise session ID (alphanumeric only).
    $sessionId = preg_replace('/[^a-z0-9]/i', '', $sessionId);
    if (strlen($sessionId) < 16 || strlen($sessionId) > 128) {
        tracking_auth_reason('malformed_session_cookie');
        return $empty;
    }

    /*
     * The CI4 session table lives in the framework's *default* connection
     * group, not in the ERP business database. See app/Config/App.php
     * ($sessionDriver = DatabaseHandler, $sessionSavePath = 'ci_sessions')
     * and app/Config/Database.php ($defaultGroup = 'default').
     */
    $sessionTable = $sessionConfig['table'];

    $sessionStage = 'connect';
    try {
        $erpConn = @new mysqli($sessionConfig['hostname'], $sessionConfig['username'],
            $sessionConfig['password'], $sessionConfig['database'], $sessionConfig['port']);
        if ($erpConn->connect_errno) {
            tracking_store_failure('session_store_unavailable', $sessionStage, (int) $erpConn->connect_errno);
            return $empty;
        }
        $sessionStage = 'charset';
        if (!$erpConn->set_charset($sessionConfig['charset'])) {
            tracking_store_failure('session_store_unavailable', $sessionStage, (int) $erpConn->errno);
            $erpConn->close();
            return $empty;
        }

        $staleSeconds = $sessionConfig['lifetime'];
        $sessionStage = 'prepare';
        $stmt = $erpConn->prepare(
            "SELECT `data` FROM `{$sessionTable}`
             WHERE `id` = ? AND `timestamp` >= ? LIMIT 1"
        );
        if (!$stmt) {
            tracking_store_failure('session_store_unavailable', $sessionStage, (int) $erpConn->errno);
            $erpConn->close();
            return $empty;
        }
        $minTs = $staleSeconds > 0 ? time() - $staleSeconds : 0;
        $stmt->bind_param('si', $sessionId, $minTs);
        $sessionStage = 'execute';
        if (!$stmt->execute()) {
            tracking_store_failure('session_store_unavailable', $sessionStage, (int) $stmt->errno);
            $stmt->close();
            $erpConn->close();
            return $empty;
        }
        $sessionStage = 'read';
        $row = tracking_stmt_first_row($stmt, array('data'));
        $stmt->close();
        $erpConn->close();
    } catch (Throwable $ex) {
        tracking_store_failure('session_store_unavailable', $sessionStage, (int) $ex->getCode());
        return $empty;
    }

    if (empty($row['data'])) {
        tracking_auth_reason('session_not_found');
        return $empty;
    }

    // Parse PHP session serialisation format.
    // CI4's DatabaseHandler stores the data as serialize(session_array).
    $sessionData = array();
    $raw = (string) $row['data'];

    // CI4 wraps the whole payload as serialize() of an assoc array.
    $decoded = @unserialize($raw);
    if (is_array($decoded)) {
        $sessionData = $decoded;
    } else {
        // Fallback: parse PHP session serialization format manually.
        $offset = 0;
        $len = strlen($raw);
        while ($offset < $len) {
            $vpos = strpos($raw, '|', $offset);
            if ($vpos === false) {
                break;
            }
            $key = substr($raw, $offset, $vpos - $offset);
            $offset = $vpos + 1;
            $val = unserialize(substr($raw, $offset));
            if ($val !== false || substr($raw, $offset, 5) === 'b:0;') {
                $sessionData[$key] = $val;
                $serialLen = strlen(serialize($val));
                $offset += $serialLen;
            } else {
                break;
            }
        }
    }

    if (empty($sessionData)) {
        tracking_auth_reason('session_unreadable');
        return $empty;
    }

    /*
     * Resolve authenticated identity candidates from the SERVER-SIDE CI
     * session only. Do not fall back to request/body identity fields.
     *
     * HRMSBaseController persists hrms_external_user_id/hrms_brand_hint_id
     * after the main portal user is resolved. Newer Employee Master records
     * also have canonical factor_user_id links. Tracking therefore needs to
     * understand both the canonical Factor link and the legacy ERP/external
     * link instead of assuming one numeric id always serves every purpose.
     */
    $mainUserId = (int) (
        $sessionData['user_id']
        ?? $sessionData['main_user_id']
        ?? $sessionData['hrms_external_user_id']
        ?? $sessionData['factor_user_id']
        ?? 0
    );

    $identityCandidates = array();
    foreach (array(
        $sessionData['hrms_factor_user_id'] ?? 0,
        $sessionData['factor_user_id'] ?? 0,
        $sessionData['hrms_external_user_id'] ?? 0,
        $sessionData['user_id'] ?? 0,
        $sessionData['main_user_id'] ?? 0,
    ) as $candidateId) {
        $candidateId = (int) $candidateId;
        if ($candidateId > 0 && !in_array($candidateId, $identityCandidates, true)) {
            $identityCandidates[] = $candidateId;
        }
    }

    if ($mainUserId <= 0 && empty($identityCandidates)) {
        tracking_auth_reason('session_user_missing');
        return $empty;
    }

    if ($mainUserId <= 0 && !empty($identityCandidates)) {
        $mainUserId = (int) $identityCandidates[0];
    }

    $brandHintId = tracking_org_id(
        $sessionData['hrms_brand_id']
        ?? $sessionData['hrms_brand_hint_id']
        ?? $sessionData['hrms_erp_brand_hint_id']
        ?? ''
    );

    $emailHint = trim((string) (
        $sessionData['hrms_external_email']
        ?? $sessionData['email']
        ?? ''
    ));

    return tracking_factor_actor_from_session(
        $sessionData,
        $payload,
        $mainUserId,
        $brandHintId,
        $emailHint,
        'factor_session'
    );

}

function tracking_require_session_owner(int $sessionId, array $actor): array
{
    if ($sessionId <= 0) {
        tracking_json_response(false, 'Missing session_id.', array('reason'=>'missing_session_id','retryable'=>false), 400);
    }

    $session = tracking_find_session($sessionId);
    if (empty($session)) {
        tracking_json_response(false, 'Tracking session not found.', array('reason'=>'session_not_found','retryable'=>false), 404);
    }

    if (!tracking_actor_can_write_session($actor, $session)) {
        tracking_json_response(false, 'Access denied: you do not own this tracking session.', array('reason'=>'access_denied','retryable'=>false), 403);
    }

    return $session;
}

/**
 * Ownership is Factor-first. HRMS / ERP ids remain compatible aliases.
 */
function tracking_actor_owns_session(array $actor, array $session): bool
{
    $id = (int) ($actor['factor_user_id'] ?? 0);
    return $id > 0 && $id === (int) ($session['factor_user_id'] ?? 0);
}

/**
 * Factor ids never satisfy an HRMS id column, and the reverse is also refused.
 * A request body cannot add the caller to a brand they did not sign into.
 *
 * The owner of a session keeps write access while the signed-in branch selection
 * changes. A session's branch is fixed at start by the owning application's grant,
 * and the owner's identity and brand must still match. The branch selection in the
 * CI session is rewritten by every HRMS page request, so it must not decide whether
 * an employee may keep sending GPS for a visit they already started.
 */
function tracking_actor_can_write_session(array $actor, array $session): bool
{
    return tracking_same_org($actor['brand_id'] ?? '', $session['brand_id'] ?? '')
        && tracking_actor_owns_session($actor, $session);
}

/**
 * Backwards-compatible thin wrapper.
 *
 * @deprecated Use tracking_actor_from_erp_session() directly.
 * Kept so that existing code that calls tracking_actor($payload) still
 * compiles; it now ignores client-provided identity fields.
 */
function tracking_actor(array $payload): array
{
    $actor = tracking_actor_from_erp_session($payload);
    if ($actor['authenticated']) {
        return $actor;
    }

    // Return an unauthenticated actor so callers can decide what to do.
    return array(
        'authenticated'  => false,
        'main_user_id'   => 0,
        'factor_user_id' => 0,
        'erp_user_id'    => 0,
        'hrms_user_id'   => 0,
        'employee_id'    => 0,
        'brand_id'       => '',
        'branch_id'      => '',
        'department_id'  => 0,
        'display_name'   => '',
        'email'          => '',
        'source'         => 'none',
        'status'         => '',
        'user_type'      => '',
    );
}

function tracking_require_actor(array $payload): array
{
    $actor = tracking_actor_from_erp_session($payload);
    if (empty($actor['authenticated'])) {
        $reason = tracking_auth_reason();

        /*
         * Only the cookie-related reasons actually mean "log in again". The
         * rest are mapping or configuration faults, and telling that user to
         * log in sends them round a loop they cannot escape.
         */
        $message = tracking_auth_failure_message($reason);

        tracking_json_response(false, $message, array_merge(array('reason' => $reason), tracking_auth_diagnostic()), 401);
    }

    return $actor;
}

function tracking_session_no(): string
{
    return 'TRK-' . date('Ymd-His') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

function tracking_distance_meters(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $earth = 6371000.0;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) * sin($dLat / 2)
        + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
        * sin($dLng / 2) * sin($dLng / 2);
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

    return $earth * $c;
}

function tracking_validate_location(float $lat, float $lng, ?float $accuracy = null): array
{
    $errors = array();
    $warnings = array();
    $status = 'valid';

    if ($lat < -90 || $lat > 90) {
        $errors[] = 'Latitude must be between -90 and 90.';
    }
    if ($lng < -180 || $lng > 180) {
        $errors[] = 'Longitude must be between -180 and 180.';
    }
    if ($lat == 0.0 && $lng == 0.0) {
        $errors[] = 'Zero coordinates are not accepted.';
    }
    if ($accuracy !== null && ($accuracy < 0 || $accuracy > 100)) {
        $warnings[] = 'Low location accuracy.';
        $status = 'low_accuracy';
    }

    return array(
        'ok' => empty($errors),
        'status' => empty($errors) ? $status : 'invalid',
        'errors' => $errors,
        'warnings' => $warnings,
    );
}

function tracking_live_status(array $session): string
{
    $status = (string) ($session['status'] ?? '');
    if ($status === 'paused') {
        return 'paused';
    }
    if ($status !== 'active') {
        return $status !== '' ? $status : 'unknown';
    }

    $now = time();
    $capture = trkv2_parse((string)($session['last_capture_at_utc'] ?? ''),'UTC');
    if ($capture && $capture->getTimestamp() <= $now && $now-$capture->getTimestamp() <= 120) return 'live';
    $heartbeat = trkv2_epoch((string)($session['last_heartbeat_at'] ?? ''));
    if ($heartbeat !== null && $heartbeat <= $now && $now-$heartbeat <= 300) return 'weak_signal';
    return tracking_session_age_minutes($session) < 5 ? 'waiting' : 'unreachable';
}

/** Freshness is evidence from a stored, accepted GPS observation, not session coordinates. */
function tracking_fresh_gps_status(array $session): array
{
    $out = array('gps_confirmed'=>false,'gps_fresh'=>false,'location_age_seconds'=>null,'fresh_gps_captured_at_utc'=>null);
    $id = (int)($session['id'] ?? 0);
    $start = trkv2_epoch((string)($session['started_at'] ?? ''));
    if ($id <= 0 || $start === null || ($session['status'] ?? '') !== 'active') return $out;
    $now = time();
    $point = tracking_fetch_one("SELECT id,captured_at_utc FROM tracking_location_points WHERE session_id = ? AND validation_status = 'valid' AND is_mock_location = 0 AND accuracy_meters BETWEEN 0 AND 100 AND latitude BETWEEN -90 AND 90 AND longitude BETWEEN -180 AND 180 AND NOT (latitude = 0 AND longitude = 0) AND captured_at_utc BETWEEN ? AND ? ORDER BY captured_at_utc DESC,id DESC LIMIT 1", array($id,gmdate('Y-m-d H:i:s',max($start-10,$now-120)),gmdate('Y-m-d H:i:s',$now)));
    $capture = trkv2_parse((string)($point['captured_at_utc'] ?? ''),'UTC');
    if ($capture && $capture->getTimestamp() <= $now && $capture->getTimestamp() >= max($start-10,$now-120)) {
        $out['gps_confirmed'] = $out['gps_fresh'] = true;
        $out['location_age_seconds'] = $now-$capture->getTimestamp();
        $out['fresh_gps_captured_at_utc'] = trkv2_utc($capture);
    }
    return $out;
}

function tracking_event(int $sessionId, string $type, string $title, string $message = '', array $payload = array()): int
{
    return tracking_insert('tracking_events', array(
        'session_id' => $sessionId,
        'event_type' => $type,
        'event_title' => $title,
        'event_message' => $message,
        'latitude' => tracking_nullable_float($payload, 'latitude'),
        'longitude' => tracking_nullable_float($payload, 'longitude'),
        'accuracy_meters' => tracking_nullable_float($payload, 'accuracy_meters'),
        'event_at' => tracking_now(),
        'payload_json' => tracking_json_or_null($payload),
        'created_at' => tracking_now(),
    ));
}

function tracking_exception(int $sessionId, string $type, string $severity, string $message = '', array $payload = array()): int
{
    return tracking_insert('tracking_exceptions', array(
        'session_id' => $sessionId,
        'exception_type' => $type,
        'severity' => in_array($severity, array('low', 'medium', 'high', 'critical'), true) ? $severity : 'medium',
        'started_at' => tracking_now(),
        'message' => $message,
        'payload_json' => tracking_json_or_null($payload),
        'created_at' => tracking_now(),
    ));
}

/**
 * True when a tracking row is CRM/Sales field work (not HRMS Work Presence).
 *
 * Prefer source_module. Also accept CRM/Sales reference_type values so older
 * rows that were stamped incorrectly still open from Live Tracking.
 */
function tracking_session_is_crm_sales(array $session): bool
{
    $source = strtolower(trim((string) ($session['source_module'] ?? '')));
    if (in_array($source, array('crm', 'sales'), true)) {
        return true;
    }

    $ref = strtolower(trim((string) ($session['reference_type'] ?? '')));
    if ($ref !== '' && (strpos($ref, 'crm_') === 0 || strpos($ref, 'sales_') === 0)) {
        return true;
    }

    $purpose = strtolower(trim((string) ($session['purpose'] ?? '')));
    if ($purpose === 'field_work' && $ref !== '' && strpos($ref, 'hrms_') !== 0) {
        // Legacy CRM field visits sometimes omitted source_module.
        if ($source === '' || $source === '0' || $source === 'null') {
            return true;
        }
    }

    return false;
}

/**
 * Factor/CI session already proved by tracking_require_actor().
 * Some actor shapes set main_user_id without a boolean authenticated flag.
 */
function tracking_actor_is_authenticated(array $actor): bool
{
    if (!empty($actor['authenticated'])) {
        return true;
    }

    return (int) ($actor['main_user_id'] ?? 0) > 0
        || (int) ($actor['factor_user_id'] ?? 0) > 0
        || (int) ($actor['erp_user_id'] ?? 0) > 0;
}

/**
 * Enforce that the authenticated actor can READ a tracking session.
 *
 * Allowed when:
 *   a) Actor owns the session (own factor_user_id / hrms_user_id), OR
 *   b) Session is CRM/Sales field work and the actor is Factor-authenticated
 *      (Sales brand_id ≠ HRMS brand_id — do not cross-check those domains), OR
 *   c) Actor is an HRMS manager whose Employee Master scope includes the
 *      session's hrms_user_id (HRMS Field Ops).
 *
 * Cross-brand denial applies to non-CRM/Sales modules only.
 * Unauthenticated is always denied (caller must call tracking_require_actor first).
 */
function tracking_require_session_read_access(int $sessionId, array $actor): array
{
    if ($sessionId <= 0) {
        tracking_json_response(false, 'Missing session_id.', array(), 400);
    }

    $session = tracking_find_session($sessionId);
    if (empty($session)) {
        tracking_json_response(false, 'Tracking session not found.', array(), 404);
    }

    $actorBrand   = tracking_org_id($actor['brand_id'] ?? '');
    $sessionBrand = tracking_org_id($session['brand_id'] ?? '');
    if (!tracking_same_org($actorBrand, $sessionBrand)) {
        tracking_json_response(false, 'Access denied: cross-brand session access is not permitted.', array('reason' => 'access_denied'), 403);
    }

    // The session owner is identified by Factor user and brand; the selected branch may change.
    if (tracking_actor_can_write_session($actor, $session)) {
        return $session;
    }

    // Everyone else is a delegated reader and must be in the session's branch.
    if (!tracking_branch_equal($actor['branch_id'] ?? '', $session['branch_id'] ?? '')) {
        tracking_json_response(false, 'Access denied: cross-brand session access is not permitted.', array('reason' => 'access_denied'), 403);
    }

    if (tracking_is_work_presence_session($session) && (string) ($session['purpose'] ?? '') === 'remote_presence') {
        tracking_json_response(false, 'Remote Presence location is not available to other users.', array(), 403);
    }

    $requestPayload = array();
    try {
        $requestPayload = tracking_request_payload();
    } catch (Throwable $e) {
        $requestPayload = array();
    }
    $readGrant = tracking_load_grant($actor, $requestPayload, 'read', true);
    if (empty($readGrant)) {
        $readGrant = tracking_load_grant($actor, $requestPayload, 'live', true);
    }
    if (!empty($readGrant) && tracking_session_matches_grant($session, $readGrant)) {
        return $session;
    }

    tracking_json_response(false, 'Access denied: you do not have access to this tracking session.', array(
        'deny' => array(
            'actor_authenticated' => tracking_actor_is_authenticated($actor),
            'owns' => tracking_actor_owns_session($actor, $session),
            'session_source' => (string) ($session['source_module'] ?? ''),
            'session_ref' => (string) ($session['reference_type'] ?? ''),
            'session_purpose' => (string) ($session['purpose'] ?? ''),
        ),
    ), 403);
}

/**
 * Return live sessions scoped to the authenticated actor:
 *   - Employee: only their own active sessions.
 *   - Manager/Admin: only sessions belonging to employees they manage (same brand).
 * Brand filter is always applied.
 */
function tracking_live_sessions_scoped(array $actor, array $payload): array
{
    $brand = tracking_org_id($actor['brand_id'] ?? '');
    if ($brand === '') return array();
    $grant = tracking_load_grant($actor, $payload, 'live', true);
    if (tracking_authorization_token($payload) !== '' && !$grant) {
        tracking_json_response(false, 'Tracking live authorization is invalid or expired.', array('reason'=>'authorization_required'), 403);
    }
    $where = array("status IN ('active','paused')", 'brand_id = ?', "COALESCE(branch_id,'') = ?");
    $params = array($brand, tracking_org_id($actor['branch_id'] ?? ''));
    if ($grant) {
        $where[] = 'source_module = ?'; $params[] = (string) $grant['source_module'];
        foreach (array('reference_type','reference_id') as $key) {
            if (trim((string) ($grant[$key] ?? '')) !== '') { $where[] = $key . ' = ?'; $params[] = $grant[$key]; }
        }
        if (($grant['scope'] ?? '') !== 'brand') {
            $subjectSql = tracking_grant_subject_sql($grant, $params);
            if ($subjectSql === '') return array();
            $where[] = $subjectSql;
        }
    } else {
        $id = (int) ($actor['factor_user_id'] ?? 0);
        if ($id <= 0) return array();
        $where[] = 'factor_user_id = ?'; $params[] = $id;
        $module = tracking_module_key(tracking_string($payload, array('source_module')));
        if ($module !== '') { $where[] = 'source_module = ?'; $params[] = $module; }
    }
    $rows = tracking_fetch_all('SELECT * FROM tracking_sessions WHERE ' . implode(' AND ', $where) . ' ORDER BY COALESCE(last_seen_at,last_heartbeat_at,started_at) DESC,id DESC LIMIT 200', $params);
    $out = array();
    foreach ($rows as $row) {
        $owner = tracking_actor_can_write_session($actor, $row);
        if (!$owner && (!$grant || !tracking_session_matches_grant($row, $grant))) continue;
        if (!$owner && tracking_is_work_presence_session($row) && ($row['purpose'] ?? '') === 'remote_presence') continue;
        $row['live_status'] = tracking_live_status($row);
        $out[] = $row;
    }
    return $out;
}

function tracking_find_session(int $sessionId): array
{
    $session = tracking_fetch_one('SELECT * FROM tracking_sessions WHERE id = ? LIMIT 1', array($sessionId));
    if (!empty($session)) {
        $session['live_status'] = tracking_live_status($session);
    }
    return $session;
}


function tracking_session_age_minutes(array $session): int
{
    $time = max(trkv2_epoch((string)($session['last_seen_at'] ?? '')) ?? 0, trkv2_epoch((string)($session['last_heartbeat_at'] ?? '')) ?? 0, trkv2_epoch((string)($session['started_at'] ?? '')) ?? 0);
    if (!$time) {
        return 999999;
    }

    return (int) floor(max(0, time() - $time) / 60);
}

function tracking_is_session_stale(array $session, int $staleAfterMinutes = 15): bool
{
    $staleAfterMinutes = max(1, $staleAfterMinutes);
    return tracking_session_age_minutes($session) >= $staleAfterMinutes;
}

function tracking_close_open_session(int $sessionId, string $reason = 'stale_session_closed', array $payload = array()): bool
{
    $session = tracking_find_session($sessionId);
    if (empty($session) || !in_array((string) ($session['status'] ?? ''), array('active', 'paused'), true)) {
        return false;
    }

    $now = tracking_now();
    tracking_update('tracking_sessions', array(
        'status' => 'failed',
        'ended_at' => !empty($session['ended_at']) ? $session['ended_at'] : (!empty($session['last_seen_at']) ? $session['last_seen_at'] : $now),
        'updated_at' => $now,
    ), array('id' => $sessionId));

    tracking_event($sessionId, 'session_auto_closed', 'Tracking session auto-closed', $reason, array_merge($payload, array(
        'closed_reason' => $reason,
        'closed_at' => $now,
        'previous_status' => (string) ($session['status'] ?? ''),
    )));

    return true;
}

function tracking_session_context(array $actor, array $payload): array
{
    $sourceModule = tracking_string($payload, array('source_module'), 'tracking');
    $referenceType = tracking_nullable_string($payload['reference_type'] ?? '');
    $referenceId = tracking_nullable_string($payload['reference_id'] ?? '');

    return array(
        'brand_id' => tracking_org_id($actor['brand_id'] ?? '') !== ''
            ? tracking_org_id($actor['brand_id'] ?? '')
            : tracking_org_id(tracking_string($payload, array('brand_id', 'company_id'))),
        'branch_id' => tracking_org_id($actor['branch_id'] ?? ''),
        'source_module' => $sourceModule,
        'purpose' => tracking_string($payload, array('purpose')),
        'reference_type' => $referenceType,
        'reference_id' => $referenceId,
        'factor_user_id' => (int) $actor['factor_user_id'],
        'main_user_id' => (int) ($actor['main_user_id'] ?? 0),
        'hrms_user_id' => !empty($actor['hrms_user_id']) ? (int) $actor['hrms_user_id'] : 0,
    );
}

function tracking_find_open_sessions_for_context(array $context): array
{
    $where = array("status IN ('active', 'paused')");
    $params = array();

    if (!empty($context['brand_id'])) {
        $where[] = 'brand_id = ?';
        $params[] = tracking_org_id($context['brand_id'] ?? '');
    }
    $where[] = "COALESCE(branch_id,'') = ?";
    $params[] = tracking_org_id($context['branch_id'] ?? '');
    if (!empty($context['source_module'])) {
        $where[] = 'source_module = ?';
        $params[] = (string) $context['source_module'];
    }
    if (!empty($context['purpose'])) { $where[] = 'purpose = ?'; $params[] = (string)$context['purpose']; }
    if (!empty($context['reference_type'])) {
        $where[] = 'reference_type = ?';
        $params[] = (string) $context['reference_type'];
    }
    if (!empty($context['reference_id'])) {
        $where[] = 'reference_id = ?';
        $params[] = (string) $context['reference_id'];
    }
    if (!empty($context['factor_user_id'])) {
        $where[] = 'factor_user_id = ?';
        $params[] = (int) $context['factor_user_id'];
    } elseif (!empty($context['hrms_user_id'])) {
        $where[] = 'hrms_user_id = ?';
        $params[] = (int) $context['hrms_user_id'];
    }

    return tracking_fetch_all(
        'SELECT * FROM tracking_sessions WHERE ' . implode(' AND ', $where) . ' ORDER BY COALESCE(last_seen_at, last_heartbeat_at, started_at) DESC, id DESC',
        $params
    );
}

function tracking_force_close_stale_sessions(array $payload = array()): array
{
    $brandId = tracking_org_id($payload['brand_id'] ?? ($payload['company_id'] ?? ''));
    $sourceModule = tracking_string($payload, array('source_module'));
    $staleAfterMinutes = 15;
    $limit = tracking_positive_int($payload, array('limit')) ?: 300;
    $limit = max(1, min($limit, 1000));

    $where = array("status IN ('active', 'paused')");
    $params = array();

    if ($brandId !== '') {
        $where[] = 'brand_id = ?';
        $params[] = $brandId;
    }
    if ($sourceModule !== '') {
        $where[] = 'source_module = ?';
        $params[] = $sourceModule;
    }

    $where[] = "NOT (reference_type = 'hrms_work_presence' AND status = 'paused')";
    if ($brandId === '') return array('closed_count' => 0, 'rows' => array());
    $where[] = "TIMESTAMPDIFF(MINUTE, GREATEST(COALESCE(last_heartbeat_at, started_at), COALESCE(last_seen_at, started_at), started_at), ?) >= ?";
    $params[] = tracking_now();
    $params[] = $staleAfterMinutes;

    $rows = tracking_fetch_all(
        'SELECT id, session_no, source_module, reference_type, reference_id, factor_user_id, status, started_at, last_seen_at, last_heartbeat_at FROM tracking_sessions WHERE ' . implode(' AND ', $where) . ' ORDER BY COALESCE(last_seen_at, last_heartbeat_at, started_at) ASC LIMIT ' . $limit,
        $params
    );

    $closed = 0;
    foreach ($rows as $row) {
        if (tracking_close_open_session((int) ($row['id'] ?? 0), 'stale_session_timeout', array('stale_after_minutes' => $staleAfterMinutes))) {
            $closed++;
        }
    }

    return array(
        'closed_count' => $closed,
        'stale_after_minutes' => $staleAfterMinutes,
        'rows' => $rows,
    );
}

function tracking_dedupe_live_sessions(array $sessions): array
{
    $kept = array();
    $deduped = array();

    foreach ($sessions as $session) {
        $keyParts = array(
            (string) ($session['source_module'] ?? ''),
            (string) ($session['reference_type'] ?? ''),
            (string) ($session['reference_id'] ?? ''),
            (string) ($session['factor_user_id'] ?? ''),
        );

        $key = implode('|', $keyParts);
        if (trim(str_replace('|', '', $key)) === '') {
            $key = 'session|' . (string) ($session['id'] ?? '0');
        }

        if (isset($kept[$key])) {
            tracking_close_open_session((int) ($session['id'] ?? 0), 'duplicate_live_session_closed', array('kept_session_id' => (int) ($kept[$key]['id'] ?? 0)));
            continue;
        }

        $kept[$key] = $session;
        $deduped[] = $session;
    }

    return $deduped;
}

function tracking_start_session(array $actor, array $payload): array
{
    $grant = tracking_require_start_grant($actor, $payload);
    $db = tracking_db();
    $key = 'trk:' . substr(hash('sha256', json_encode(array(strtolower((string)$grant['brand_id']), strtolower((string)$grant['branch_id']), strtolower((string)$grant['source_module']), strtolower((string)$grant['reference_type']), strtolower((string)$grant['reference_id']), (int)$grant['holder_factor_user_id']))),0,60);
    $lock = tracking_fetch_one('SELECT GET_LOCK(?, 5) AS acquired', array($key));
    if ((int)($lock['acquired'] ?? 0) !== 1) tracking_json_response(false,'Tracking start is busy. Retry with the same grant.',array('reason'=>'start_busy','retryable'=>true),503);
    $GLOBALS['tracking_start_lock'] = $key;
    try {
        if (!$db->begin_transaction()) throw new RuntimeException('Unable to begin tracking transaction.');
        $GLOBALS['tracking_start_transaction'] = true;
        $current = tracking_fetch_one('SELECT * FROM tracking_authorizations WHERE id = ? FOR UPDATE', array((int)$grant['id']));
        if (!tracking_grant_is_current($current, true) || !tracking_grant_held_by_actor($actor,$current) || !tracking_grant_brand_fits_actor($actor,$current,false) || !tracking_grant_operation_allowed($current,'start')) {
            tracking_grant_failure('grant_changed_before_start');
            tracking_log_authorization('start_grant_recheck_refused');
            tracking_json_response(false,'Tracking authorization expired or invalid.',array('reason'=>'authorization_required','diagnostic_id'=>tracking_diagnostic_id()),403);
        }
        if (!empty($current['consumed_at'])) {
            $session = tracking_find_session((int)($current['consumed_session_id'] ?? 0));
            if (!$session || !tracking_actor_can_write_session($actor,$session) || !tracking_session_matches_grant($session,$current)) tracking_json_response(false,'Tracking authorization was already used.',array('reason'=>'authorization_consumed'),403);
            if (!in_array($session['status'],array('active','paused'),true)) tracking_json_response(false,'Previous session ended. Request a new authorization.',array('reason'=>'session_inactive'),409);
            $result = array('session_id'=>(int)$session['id'],'session_no'=>$session['session_no'],'status'=>$session['status'],'started_at'=>$session['started_at'],'reused'=>true,'session'=>$session);
        } else {
            $result = tracking_start_session_authorized($actor,$payload,$current);
            if (isset($result['success']) && $result['success'] === false) throw new RuntimeException('Tracking start failed.');
            if (empty($result['session_id'])) throw new RuntimeException('Tracking session id missing.');
            if (!tracking_consume_grant((int)$current['id'])) throw new RuntimeException('Tracking authorization was already used.');
            tracking_update('tracking_authorizations',array('consumed_session_id'=>(int)$result['session_id']),array('id'=>(int)$current['id']));
        }
        if (!$db->commit()) throw new RuntimeException('Tracking start commit failed.');
        $GLOBALS['tracking_start_transaction'] = false;
        tracking_grant_failure('ok');
        tracking_log_authorization('start_session_ok', array(
            'session_id' => (int)($result['session_id'] ?? 0),
            'session_reused' => !empty($result['reused']),
        ));
        return $result;
    } catch (Throwable $e) {
        try { $db->rollback(); } catch (Throwable $ignored) {}
        $GLOBALS['tracking_start_transaction'] = false;
        tracking_grant_failure('start_transaction_failed');
        tracking_log_authorization('start_session_failed', array('error_code' => (int)$e->getCode(), 'error_class' => get_class($e)));
        error_log('[Tracking] start transaction failed code=' . (int)$e->getCode());
        tracking_json_response(false,'Unable to start tracking. Retry with the same authorization.',array('reason'=>'storage_unavailable','retryable'=>true,'diagnostic_id'=>tracking_diagnostic_id()),503);
    } finally {
        // A response-and-exit path closes the request connection; successful paths release explicitly.
        unset($GLOBALS['tracking_start_lock']);
        try {
            $stmt = $db->prepare('SELECT RELEASE_LOCK(?)');
            if ($stmt) { $stmt->bind_param('s',$key); $stmt->execute(); $stmt->close(); }
        } catch (Throwable $ignored) {}
    }
}

function tracking_start_session_authorized(array $actor, array $payload, array $grant): array
{
    $payload = tracking_redact_secrets($payload);
    if (tracking_org_id($actor['brand_id'] ?? '') === '') {
        $actor['brand_id'] = tracking_org_id($payload['brand_id'] ?? '');
    }

    $sourceModule = tracking_module_key(tracking_string($payload, array('source_module'), 'tracking'));
    if ($sourceModule === '') {
        return array('success' => false, 'message' => 'Invalid or missing source_module.');
    }
    $payload['source_module'] = $sourceModule;
    $brandForStart = tracking_org_id($actor['brand_id'] ?? '');
    if ($brandForStart === '') {
        $brandForStart = tracking_org_id(tracking_string($payload, array('brand_id', 'company_id')));
    }
    if ($brandForStart === '') {
        return array('success' => false, 'message' => 'A company brand is required to start tracking.');
    }
    $actor['brand_id'] = $brandForStart;
    $grantedBranch = tracking_org_id($grant['branch_id'] ?? '');
    $actor['branch_id'] = $grantedBranch;
    $payload['branch_id'] = $grantedBranch;

    $now = tracking_now();
    $startLat = tracking_nullable_float($payload, 'start_lat');
    if ($startLat === null) {
        $startLat = tracking_nullable_float($payload, 'latitude');
    }
    $startLng = tracking_nullable_float($payload, 'start_lng');
    if ($startLng === null) {
        $startLng = tracking_nullable_float($payload, 'longitude');
    }

    $context = tracking_session_context($actor, $payload);

    $openSessions = tracking_find_open_sessions_for_context($context);
    $freshSession = array();
    foreach ($openSessions as $openSession) {
        if (tracking_is_session_stale($openSession, 15)) {
            tracking_close_open_session((int) ($openSession['id'] ?? 0), 'stale_duplicate_before_start', $payload);
            continue;
        }

        if (empty($freshSession)) {
            $freshSession = $openSession;
            continue;
        }

        tracking_close_open_session((int) ($openSession['id'] ?? 0), 'duplicate_session_before_start', array('kept_session_id' => (int) ($freshSession['id'] ?? 0)));
    }

    if (!empty($freshSession)) {
        $sessionId = (int) ($freshSession['id'] ?? 0);
        tracking_update('tracking_sessions', array(
            'status' => 'active',
            'updated_at' => $now,
        ), array('id' => $sessionId));
        tracking_event($sessionId, 'session_reused', 'Existing tracking session reused', 'Duplicate start request was attached to the existing live session.', $payload);
        $session = tracking_find_session($sessionId);

        return array(
            'session_id' => $sessionId,
            'session_no' => (string) ($session['session_no'] ?? ''),
            'status' => (string) ($session['status'] ?? 'active'),
            'started_at' => (string) ($session['started_at'] ?? $now),
            'reused' => true,
            'session' => $session,
        );
    }

    $data = array(
        'session_no' => tracking_session_no(),
        'brand_id' => tracking_org_id($actor['brand_id'] ?? '') !== ''
            ? tracking_org_id($actor['brand_id'] ?? '')
            : tracking_org_id(tracking_string($payload, array('brand_id'))),
        'branch_id' => tracking_org_id($actor['branch_id'] ?? '') !== ''
            ? tracking_org_id($actor['branch_id'] ?? '')
            : (tracking_org_id(tracking_string($payload, array('branch_id'))) !== ''
                ? tracking_org_id(tracking_string($payload, array('branch_id')))
                : null),
        'department_id' => (int) ($actor['department_id'] ?? 0),
        'source_module' => tracking_string($payload, array('source_module'), 'tracking'),
        'purpose' => tracking_string($payload, array('purpose'), 'general_tracking'),
        'reference_type' => tracking_nullable_string($payload['reference_type'] ?? ''),
        'reference_id' => tracking_nullable_string($payload['reference_id'] ?? ''),
        'factor_user_id' => (int) $actor['factor_user_id'],
        'grid_id' => tracking_nullable_string($grant['grid_id'] ?? ''),
        'main_user_id' => (int) $actor['main_user_id'],
        'erp_user_id' => (int) $actor['erp_user_id'],
        'hrms_user_id' => !empty($actor['hrms_user_id']) ? (int) $actor['hrms_user_id'] : null,
        'employee_id' => !empty($actor['employee_id']) ? (int) $actor['employee_id'] : null,
        'display_name' => tracking_nullable_string($actor['display_name'] ?: tracking_string($payload, array('display_name', 'appuser'))),
        'email' => tracking_nullable_string($actor['email'] ?: tracking_string($payload, array('email'))),
        'status' => 'active',
        'started_at' => $now,
        'start_lat' => $startLat,
        'start_lng' => $startLng,
        'last_lat' => $startLat,
        'last_lng' => $startLng,
        'last_accuracy_meters' => tracking_nullable_float($payload, 'accuracy_meters'),
        'last_seen_at' => ($startLat !== null && $startLng !== null) ? $now : null,
        'destination_name' => tracking_nullable_string($payload['destination_name'] ?? ''),
        'destination_lat' => tracking_nullable_float($payload, 'destination_lat'),
        'destination_lng' => tracking_nullable_float($payload, 'destination_lng'),
        'destination_radius_meters' => tracking_nullable_float($payload, 'destination_radius_meters'),
        'device_id' => tracking_nullable_string($payload['device_id'] ?? ''),
        'device_info_json' => tracking_json_or_null($payload['device_info'] ?? null),
        'policy_json' => tracking_json_or_null($payload['policy'] ?? null),
        'payload_json' => tracking_json_or_null($payload),
        'created_at' => $now,
        'updated_at' => $now,
    );

    $sessionId = tracking_insert('tracking_sessions', $data);
    if ($sessionId <= 0) {
        tracking_json_response(false, 'Unable to start tracking session.', array(), 500);
    }

    tracking_event($sessionId, 'session_started', 'Tracking session started', '', $payload);

    return array(
        'session_id' => $sessionId,
        'session_no' => $data['session_no'],
        'status' => 'active',
        'started_at' => $now,
    );
}

function tracking_change_session_status(int $sessionId, string $status): array
{
    $allowed = array('active', 'paused', 'completed', 'cancelled', 'failed');
    if (!in_array($status, $allowed, true)) {
        tracking_json_response(false, 'Invalid session status.', array(), 400);
    }

    $session = tracking_find_session($sessionId);
    if (empty($session)) {
        tracking_json_response(false, 'Tracking session not found.', array(), 404);
    }

    if (!in_array((string)$session['status'], array('active','paused'), true)) {
        tracking_json_response(false, 'Tracking session is not active.', array('reason'=>'session_inactive'), 409);
    }
    tracking_update('tracking_sessions', array(
        'status' => $status,
        'updated_at' => tracking_now(),
    ), array('id' => $sessionId));

    tracking_event($sessionId, 'session_' . $status, 'Tracking session ' . $status, '', array('status' => $status));

    return tracking_find_session($sessionId);
}

function tracking_stop_session(array $payload): array
{
    $sessionId = tracking_positive_int($payload, array('session_id', 'id'));
    if ($sessionId <= 0) {
        tracking_json_response(false, 'Missing session_id.', array(), 400);
    }

    $session = tracking_find_session($sessionId);
    if (empty($session)) {
        tracking_json_response(false, 'Tracking session not found.', array(), 404);
    }

    // Idempotent: if session is already completed/cancelled, return it as-is.
    if (in_array((string) ($session['status'] ?? ''), array('completed', 'cancelled'), true)) {
        return $session;
    }

    $lat = tracking_nullable_float($payload, 'latitude');
    $lng = tracking_nullable_float($payload, 'longitude');
    $now = tracking_now();

    $data = array(
        'status' => 'completed',
        'ended_at' => $now,
        'updated_at' => $now,
    );

    if ($lat !== null && $lng !== null) {
        $data['end_lat'] = $lat;
        $data['end_lng'] = $lng;
        $data['last_lat'] = $lat;
        $data['last_lng'] = $lng;
        $data['last_seen_at'] = $now;
        $data['last_accuracy_meters'] = tracking_nullable_float($payload, 'accuracy_meters');
    }

    tracking_update('tracking_sessions', $data, array('id' => $sessionId));
    tracking_event($sessionId, 'session_stopped', 'Tracking session stopped', '', $payload);

    return tracking_find_session($sessionId);
}

function tracking_record_location(array $actor, array $payload): array
{
    $sessionId = tracking_positive_int($payload, array('session_id'));
    if ($sessionId <= 0) {
        return array('success'=>false,'reason'=>'missing_session_id','retryable'=>false,'message'=>'Missing session_id.');
    }

    $session = tracking_find_session($sessionId);
    if (empty($session)) {
        return array('success'=>false,'reason'=>'session_not_found','retryable'=>false,'message'=>'Tracking session not found.');
    }
    if (!tracking_actor_can_write_session($actor, $session)) {
        return array('success'=>false,'reason'=>'access_denied','retryable'=>false,'message'=>'Access denied.');
    }

    if (isset($payload['client_uuid']) && !is_string($payload['client_uuid'])) return array('success'=>false,'reason'=>'invalid_uuid','retryable'=>false,'message'=>'Invalid client_uuid.');
    $uuid = trim((string)($payload['client_uuid'] ?? ''));
    if ($uuid !== '' && !preg_match('/^[A-Za-z0-9_-]{16,100}$/D', $uuid)) return array('success'=>false,'message'=>'Invalid client_uuid.','reason'=>'invalid_uuid','retryable'=>false);
    if ($uuid !== '') {
        $existing = tracking_fetch_one('SELECT id, session_id, captured_at_utc FROM tracking_location_points WHERE client_uuid = ?', array($uuid));
        if ($existing) return (int)$existing['session_id'] === $sessionId ? array('success'=>true,'point_id'=>(int)$existing['id'],'duplicate'=>true,'captured_at_utc'=>$existing['captured_at_utc']??null,'message'=>'Already stored.') : array('success'=>false,'reason'=>'uuid_session_conflict','retryable'=>false,'message'=>'Point UUID belongs to a different session.');
    }
    if (!in_array((string) $session['status'], array('active', 'paused'), true)) {
        return array('success'=>false,'reason'=>'session_inactive','retryable'=>false,'message'=>'Tracking session is not active.');
    }

    $lat = tracking_nullable_float($payload, 'latitude');
    $lng = tracking_nullable_float($payload, 'longitude');
    $accuracy = tracking_nullable_float($payload, 'accuracy_meters');
    if ($lat === null || $lng === null || !is_finite($lat) || !is_finite($lng) || ($accuracy !== null && !is_finite($accuracy))) {
        return array('success'=>false,'reason'=>'invalid_coordinates','retryable'=>false,'message'=>'Missing latitude or longitude.');
    }

    foreach (array('provider','captured_at_device','network_type','app_state') as $key) {
        if (isset($payload[$key]) && !is_string($payload[$key])) return array('success'=>false,'reason'=>'invalid_point_or_session_mismatch','retryable'=>false,'message'=>'Invalid location field type.');
    }
    $provider = tracking_string($payload, array('provider'), 'browser_gps');
    $captureValue = tracking_string($payload, array('captured_at_device'));
    $capture = $captureValue !== '' ? trkv2_time($captureValue, $provider) : ($provider === 'browser_gps' ? trkv2_parse(tracking_now(), 'Asia/Kolkata') : null);
    $start = trkv2_epoch((string)$session['started_at']);
    if (!$capture || $start === null || $capture->getTimestamp() < $start-10 || $capture->getTimestamp() > time()+60) {
        return array('success'=>false,'reason'=>'capture_outside_session','retryable'=>false,'message'=>'Invalid or out-of-session capture timestamp.');
    }
    $validation = tracking_validate_location($lat, $lng, $accuracy);
    if (!$validation['ok']) {
        tracking_exception($sessionId, 'invalid_location', 'high', implode('; ', $validation['errors']), $payload);
        return array('success'=>false,'reason'=>'invalid_coordinates','retryable'=>false,'message'=>'Invalid location point.','validation'=>$validation);
    }

    $now = tracking_now();
    $data = array(
        'session_id' => $sessionId,
        'brand_id' => tracking_org_id($session['brand_id'] ?? ($actor['brand_id'] ?? '')),
        'branch_id' => tracking_org_id($session['branch_id'] ?? '') !== '' ? tracking_org_id($session['branch_id'] ?? '') : null,
        'source_module' => tracking_nullable_string($session['source_module'] ?? ''),
        'reference_type' => tracking_nullable_string($session['reference_type'] ?? ''),
        'reference_id' => tracking_nullable_string($session['reference_id'] ?? ''),
        'factor_user_id' => (int) ($session['factor_user_id'] ?? $actor['factor_user_id'] ?? 0),
        'grid_id' => tracking_nullable_string($session['grid_id'] ?? ''),
        'latitude' => $lat,
        'longitude' => $lng,
        'accuracy_meters' => $accuracy,
        'altitude' => tracking_nullable_float($payload, 'altitude'),
        'speed_mps' => tracking_nullable_float($payload, 'speed_mps'),
        'heading' => tracking_nullable_float($payload, 'heading'),
        'captured_at_device' => trkv2_wall($capture),
        'captured_at_utc' => trkv2_utc($capture),
        'client_uuid' => $uuid !== '' ? $uuid : null,
        'received_at_server' => $now,
        'battery_level' => tracking_positive_int($payload, array('battery_level')) ?: null,
        'network_type' => tracking_nullable_string($payload['network_type'] ?? ''),
        'app_state' => tracking_nullable_string($payload['app_state'] ?? 'foreground'),
        'is_mock_location' => !empty($payload['is_mock_location']) ? 1 : 0,
        'provider' => tracking_string($payload, array('provider'), 'browser_gps'),
        'sequence_no' => tracking_positive_int($payload, array('sequence_no')) ?: null,
        'validation_status' => $validation['status'],
        'payload_json' => tracking_json_or_null($payload),
        'created_at' => $now,
    );

    // Unique UUID enforced in MySQL, including concurrent retry submissions.
    $columns = array_keys($data);
    $sql = 'INSERT INTO tracking_location_points (`' . implode('`,`',$columns) . '`) VALUES (' . implode(',',array_fill(0,count($columns),'?')) . ') ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)';
    $stmt = tracking_prepare_execute($sql,array_values($data));
    $pointId = (int)tracking_db()->insert_id;
    $duplicate = $stmt->affected_rows === 0;
    $stmt->close();
    if ($duplicate || ($uuid !== '' && $pointId > 0)) {
        $existing = tracking_fetch_one('SELECT session_id,captured_at_utc FROM tracking_location_points WHERE id = ?',array($pointId));
        if ((int)($existing['session_id'] ?? 0) !== $sessionId) return array('success'=>false,'reason'=>'uuid_session_conflict','retryable'=>false,'message'=>'Point UUID belongs to a different session.');
    }
    if ($duplicate) {
        return (int)($existing['session_id']??0) === $sessionId ? array('success'=>true,'point_id'=>$pointId,'duplicate'=>true,'captured_at_utc'=>$existing['captured_at_utc']??null,'message'=>'Already stored.') : array('success'=>false,'reason'=>'uuid_session_conflict','retryable'=>false,'message'=>'Point UUID belongs to a different session.');
    }
    if ($pointId <= 0) {
        return array('success'=>false,'reason'=>'storage_unavailable','retryable'=>true,'message'=>'Unable to save location point.');
    }

    $sessionUpdate = array(
        'last_lat' => $lat,
        'last_lng' => $lng,
        'last_accuracy_meters' => $accuracy,
        'last_seen_at' => trkv2_wall($capture),
        'updated_at' => $now,
    );

    if (($session['start_lat'] === null || $session['start_lat'] === '' || $session['start_lng'] === null || $session['start_lng'] === '')) {
        $sessionUpdate['start_lat'] = $lat;
        $sessionUpdate['start_lng'] = $lng;
    }

    if ($validation['status'] === 'valid' && $accuracy !== null && $accuracy <= 100 && empty($payload['is_mock_location'])) {
        $sessionUpdate['last_capture_at_utc'] = trkv2_utc($capture);
        $set = array(); foreach (array_keys($sessionUpdate) as $key) $set[] = '`'.$key.'` = ?';
        $stmt = tracking_prepare_execute('UPDATE tracking_sessions SET '.implode(',',$set).' WHERE id = ? AND (last_capture_at_utc IS NULL OR last_capture_at_utc <= ?) AND status IN (\'active\',\'paused\')',array_merge(array_values($sessionUpdate),array($sessionId,trkv2_utc($capture))));
        $stmt->close();
    }

    $geofence = null;
    if (!empty($session['destination_lat']) && !empty($session['destination_lng']) && !empty($session['destination_radius_meters'])) {
        $distance = tracking_distance_meters($lat, $lng, (float) $session['destination_lat'], (float) $session['destination_lng']);
        $inside = $distance <= (float) $session['destination_radius_meters'];
        $geofence = array(
            'inside' => $inside,
            'distance_meters' => round($distance, 2),
            'radius_meters' => (float) $session['destination_radius_meters'],
        );
        if ($inside && $validation['status'] === 'valid' && $accuracy !== null && $distance + $accuracy <= (float)$session['destination_radius_meters'] && empty($payload['is_mock_location'])) {
            tracking_event($sessionId, 'destination_geofence_inside', 'Destination geofence matched', '', array_merge($payload, $geofence));
        }
    }

    if ($validation['status'] !== 'valid') {
        tracking_exception($sessionId, $validation['status'], 'medium', implode('; ', $validation['warnings']), $payload);
    }

    return array(
        'success' => true,
        'message' => 'Location point saved.',
        'point_id' => $pointId,
        'captured_at_utc' => trkv2_utc($capture),
        'duplicate' => false,
        'validation' => $validation,
        'geofence' => $geofence,
    );
}

function tracking_batch_locations(array $actor, array $payload): array
{
    $sessionId = tracking_positive_int($payload, array('session_id'));
    $points = $payload['points'] ?? array();
    if ($sessionId <= 0 || !is_array($points)) {
        tracking_json_response(false, 'Missing session_id or points.', array('reason'=>'invalid_batch','retryable'=>false), 400);
    }

    if (count($points)>500) tracking_json_response(false, 'Maximum 500 points per batch.', array('reason'=>'batch_too_large','retryable'=>false), 400);
    if (!$points || array_keys($points) !== range(0,count($points)-1)) tracking_json_response(false,'Points must be a non-empty JSON array.',array('reason'=>'invalid_batch','retryable'=>false),400);
    $acks = array();
    $saved = 0;
    $failed = 0;
    $firstAt = null;
    $lastAt = null;

    foreach ($points as $index => $point) {
        if (!is_array($point) || (array_key_exists('session_id',$point) && tracking_positive_int($point,array('session_id')) !== $sessionId)) {
            $failed++; $acks[] = array('index'=>$index,'client_uuid'=>is_array($point) && is_string($point['client_uuid']??null) ? $point['client_uuid'] : null,'success'=>false,'reason'=>'invalid_point_or_session_mismatch','retryable'=>false,'message'=>'Point is malformed or belongs to a different session.');
            continue;
        }
        $point['session_id'] = $sessionId;
        $result = tracking_record_location($actor, $point);
        if (empty($result['success'])) {
            $result['reason'] = $result['reason'] ?? 'storage_unavailable';
            $result['retryable'] = $result['retryable'] ?? true;
        }
        $acks[] = array_merge(array('index'=>$index,'client_uuid'=>is_string($point['client_uuid']??null) ? $point['client_uuid'] : null),$result);
        if (!empty($result['success'])) {
            $saved++;
            $captured = !empty($result['captured_at_utc']) ? trkv2_wall(trkv2_parse($result['captured_at_utc'],'UTC')) : tracking_now();
            $firstAt = $firstAt === null ? $captured : min($firstAt, $captured);
            $lastAt = $lastAt === null ? $captured : max($lastAt, $captured);
        } else {
            $failed++;
        }
    }

    tracking_insert('tracking_sync_queue_logs', array(
        'session_id' => $sessionId,
        'subject_id' => 0,
        'factor_user_id' => (int) ($actor['factor_user_id'] ?? 0),
        'batch_id' => tracking_string($payload, array('batch_id'), 'BATCH-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(3)))),
        'points_count' => count($points),
        'saved_count' => $saved,
        'failed_count' => $failed,
        'first_point_at' => $firstAt,
        'last_point_at' => $lastAt,
        'received_at' => tracking_now(),
        'sync_status' => $failed > 0 ? 'partial' : 'completed',
        'error_message' => $failed > 0 ? $failed . ' points failed validation or save.' : null,
        'created_at' => tracking_now(),
    ));

    return array('saved' => $saved, 'failed' => $failed, 'acknowledgments'=>$acks);
}

function tracking_live_sessions(array $payload): array
{
    unset($payload);
    return array();
}

/* -------------------------------------------------------------------------
 * Universal Tracking Evidence Summary
 * ---------------------------------------------------------------------- */

function tracking_numeric_value($value): ?float
{
    if ($value === null || $value === '') {
        return null;
    }
    return is_numeric($value) ? (float) $value : null;
}

function tracking_point_pair(array $row): array
{
    $lat = tracking_numeric_value($row['latitude'] ?? ($row['lat'] ?? null));
    $lng = tracking_numeric_value($row['longitude'] ?? ($row['lng'] ?? null));
    if ($lat === null || $lng === null) {
        return array();
    }
    return array('lat' => $lat, 'lng' => $lng);
}

function tracking_point_time(array $row): string
{
    return (string) ($row['captured_at_device'] ?? ($row['received_at_server'] ?? ($row['created_at'] ?? '')));
}

function tracking_calculate_route_distance_meters(array $points): float
{
    $distance = 0.0;
    $previous = array();

    foreach ($points as $point) {
        if (!is_array($point)) {
            continue;
        }
        $pair = tracking_point_pair($point);
        if (empty($pair)) {
            continue;
        }
        if (!empty($previous)) {
            $distance += tracking_distance_meters((float) $previous['lat'], (float) $previous['lng'], (float) $pair['lat'], (float) $pair['lng']);
        }
        $previous = $pair;
    }

    return round($distance, 2);
}

function tracking_max_gap_minutes(array $points): float
{
    $maxGap = 0.0;
    $previousTs = null;

    foreach ($points as $point) {
        if (!is_array($point)) {
            continue;
        }
        $time = tracking_point_time($point);
        $ts = $time !== '' ? strtotime($time) : false;
        if ($ts === false) {
            continue;
        }
        if ($previousTs !== null) {
            $gap = max(0, $ts - $previousTs) / 60;
            if ($gap > $maxGap) {
                $maxGap = $gap;
            }
        }
        $previousTs = $ts;
    }

    return round($maxGap, 2);
}

function tracking_first_route_point(array $session, array $points): array
{
    foreach ($points as $point) {
        if (is_array($point)) {
            $pair = tracking_point_pair($point);
            if (!empty($pair)) {
                $pair['captured_at'] = tracking_point_time($point);
                return $pair;
            }
        }
    }

    $lat = tracking_numeric_value($session['start_lat'] ?? null);
    $lng = tracking_numeric_value($session['start_lng'] ?? null);
    if ($lat !== null && $lng !== null) {
        return array('lat' => $lat, 'lng' => $lng, 'captured_at' => (string) ($session['started_at'] ?? ''));
    }

    return array();
}

function tracking_latest_route_point(array $session, array $points): array
{
    for ($i = count($points) - 1; $i >= 0; $i--) {
        $point = $points[$i];
        if (is_array($point)) {
            $pair = tracking_point_pair($point);
            if (!empty($pair)) {
                $pair['captured_at'] = tracking_point_time($point);
                return $pair;
            }
        }
    }

    $lat = tracking_numeric_value($session['last_lat'] ?? ($session['end_lat'] ?? null));
    $lng = tracking_numeric_value($session['last_lng'] ?? ($session['end_lng'] ?? null));
    if ($lat !== null && $lng !== null) {
        return array('lat' => $lat, 'lng' => $lng, 'captured_at' => (string) ($session['last_seen_at'] ?? ($session['ended_at'] ?? '')));
    }

    return array();
}

function tracking_destination_summary(array $session): array
{
    $lat = tracking_numeric_value($session['destination_lat'] ?? null);
    $lng = tracking_numeric_value($session['destination_lng'] ?? null);
    if ($lat === null || $lng === null) {
        return array();
    }

    return array(
        'lat' => $lat,
        'lng' => $lng,
        'name' => (string) ($session['destination_name'] ?? 'Destination'),
        'radius_meters' => tracking_numeric_value($session['destination_radius_meters'] ?? null),
    );
}

function tracking_destination_reach_summary(array $session, array $points, array $events): array
{
    $destination = tracking_destination_summary($session);
    if (empty($destination)) {
        return array(
            'has_destination' => false,
            'reached' => null,
            'minimum_distance_meters' => null,
            'reached_at' => null,
            'radius_meters' => null,
        );
    }

    $radius = $destination['radius_meters'] !== null ? (float) $destination['radius_meters'] : 150.0;
    $minDistance = null;
    $reachedAt = null;

    foreach ($points as $point) {
        if (!is_array($point)) {
            continue;
        }
        $pair = tracking_point_pair($point);
        if (empty($pair)) {
            continue;
        }
        $distance = tracking_distance_meters((float) $pair['lat'], (float) $pair['lng'], (float) $destination['lat'], (float) $destination['lng']);
        if ($minDistance === null || $distance < $minDistance) {
            $minDistance = $distance;
        }
        if (isset($point['accuracy_meters']) && $distance + (float)$point['accuracy_meters'] <= $radius && $reachedAt === null) {
            $reachedAt = tracking_point_time($point);
        }
    }

    foreach ($events as $event) {
        if (!is_array($event)) {
            continue;
        }
        if ((string) ($event['event_type'] ?? '') === 'destination_geofence_inside') {
            // Historical event alone is not accuracy-qualified proof.
        }
    }

    return array(
        'has_destination' => true,
        'reached' => $reachedAt !== null,
        'minimum_distance_meters' => $minDistance !== null ? round((float) $minDistance, 2) : null,
        'reached_at' => $reachedAt,
        'radius_meters' => $radius,
    );
}

function tracking_latest_heartbeat(int $sessionId): array
{
    return tracking_fetch_one(
        'SELECT * FROM tracking_heartbeats WHERE session_id = ? ORDER BY received_at_server DESC, id DESC LIMIT 1',
        array($sessionId)
    );
}

function tracking_health_summary(array $session, array $points, array $heartbeat): array
{
    $lastSeen = (string) ($session['last_seen_at'] ?? ($session['last_heartbeat_at'] ?? ''));
    $lastTs = $lastSeen !== '' ? strtotime($lastSeen) : false;
    $ageSeconds = $lastTs !== false ? max(0, time() - $lastTs) : null;

    $maxGap = tracking_max_gap_minutes($points);
    $state = tracking_live_status($session);
    if ((string) ($session['status'] ?? '') === 'completed') {
        $state = 'completed';
    }

    return array(
        'status' => $state,
        'last_seen_at' => $lastSeen !== '' ? $lastSeen : null,
        'last_seen_age_seconds' => $ageSeconds,
        'max_gps_gap_minutes' => $maxGap,
        'latest_heartbeat' => !empty($heartbeat) ? array(
            'app_state' => (string) ($heartbeat['app_state'] ?? ''),
            'network_state' => (string) ($heartbeat['network_state'] ?? ''),
            'battery_level' => $heartbeat['battery_level'] !== null ? (int) $heartbeat['battery_level'] : null,
            'is_charging' => !empty($heartbeat['is_charging']),
            'gps_permission_state' => (string) ($heartbeat['gps_permission_state'] ?? ($heartbeat['location_permission_state'] ?? '')),
            'received_at_server' => (string) ($heartbeat['received_at_server'] ?? ''),
        ) : null,
    );
}

function tracking_detect_summary_flags(array $session, array $points, array $proofs, array $exceptions, array $destinationReach, array $health): array
{
    $flags = array();
    $status = (string) ($session['status'] ?? '');

    if (in_array($status, array('active', 'paused'), true) && (string) ($health['status'] ?? '') === 'unreachable') {
        $flags[] = array('type' => 'unreachable', 'severity' => 'medium', 'message' => 'No recent GPS/heartbeat received for this live session.');
    }
    if ((float) ($health['max_gps_gap_minutes'] ?? 0) >= 15) {
        $flags[] = array('type' => 'gps_gap', 'severity' => 'medium', 'message' => 'GPS gap exceeded the normal threshold.');
    }
    if (!empty($destinationReach['has_destination']) && $destinationReach['reached'] === false) {
        $flags[] = array('type' => 'destination_not_reached', 'severity' => 'medium', 'message' => 'No GPS point was recorded inside the destination radius.');
    }
    if (count($points) <= 0) {
        $flags[] = array('type' => 'no_gps_points', 'severity' => 'high', 'message' => 'No GPS points were recorded for this session.');
    }
    if (count($proofs) <= 0) {
        $flags[] = array('type' => 'proof_missing', 'severity' => 'low', 'message' => 'No proof upload is linked to this tracking session.');
    }
    foreach ($exceptions as $exception) {
        if (!is_array($exception)) {
            continue;
        }
        $flags[] = array(
            'type' => (string) ($exception['exception_type'] ?? 'tracking_exception'),
            'severity' => (string) ($exception['severity'] ?? 'medium'),
            'message' => (string) ($exception['message'] ?? 'Tracking exception recorded.'),
            'started_at' => (string) ($exception['started_at'] ?? ''),
        );
    }

    return $flags;
}

function tracking_evidence_timeline(array $session, array $points, array $proofs, array $events, array $exceptions): array
{
    $timeline = array();

    if (!empty($session['started_at'])) {
        $timeline[] = array('type' => 'session_started', 'title' => 'Tracking started', 'time' => (string) $session['started_at']);
    }

    $first = tracking_first_route_point($session, $points);
    if (!empty($first['captured_at'])) {
        $timeline[] = array('type' => 'first_gps_point', 'title' => 'First GPS point received', 'time' => (string) $first['captured_at']);
    }

    foreach ($events as $event) {
        if (!is_array($event)) {
            continue;
        }
        $timeline[] = array(
            'type' => (string) ($event['event_type'] ?? 'event'),
            'title' => (string) ($event['event_title'] ?? 'Tracking event'),
            'message' => (string) ($event['event_message'] ?? ''),
            'time' => (string) ($event['event_at'] ?? ''),
        );
    }

    foreach ($proofs as $proof) {
        if (!is_array($proof)) {
            continue;
        }
        $timeline[] = array(
            'type' => 'proof_uploaded',
            'title' => 'Proof uploaded',
            'message' => (string) ($proof['proof_type'] ?? 'proof'),
            'time' => (string) ($proof['uploaded_at_server'] ?? ($proof['created_at'] ?? '')),
        );
    }

    foreach ($exceptions as $exception) {
        if (!is_array($exception)) {
            continue;
        }
        $timeline[] = array(
            'type' => 'exception_' . (string) ($exception['exception_type'] ?? 'tracking'),
            'title' => 'Exception: ' . (string) ($exception['exception_type'] ?? 'tracking'),
            'message' => (string) ($exception['message'] ?? ''),
            'time' => (string) ($exception['started_at'] ?? ''),
        );
    }

    if (!empty($session['ended_at'])) {
        $timeline[] = array('type' => 'session_stopped', 'title' => 'Tracking stopped', 'time' => (string) $session['ended_at']);
    }

    usort($timeline, function ($a, $b) {
        $ta = !empty($a['time']) ? strtotime((string) $a['time']) : 0;
        $tb = !empty($b['time']) ? strtotime((string) $b['time']) : 0;
        if ($ta === $tb) {
            return 0;
        }
        return $ta < $tb ? -1 : 1;
    });

    return $timeline;
}

function tracking_evidence_summary(int $sessionId, int $limit = 5000): array
{
    $route = tracking_route_data($sessionId, $limit);
    $session = is_array($route['session'] ?? null) ? $route['session'] : array();
    $points = is_array($route['points'] ?? null) ? $route['points'] : array();
    $proofs = is_array($route['proofs'] ?? null) ? $route['proofs'] : array();
    $events = is_array($route['events'] ?? null) ? $route['events'] : array();
    $exceptions = is_array($route['exceptions'] ?? null) ? $route['exceptions'] : array();
    $heartbeat = tracking_latest_heartbeat($sessionId);

    $source = tracking_first_route_point($session, $points);
    $latest = tracking_latest_route_point($session, $points);
    $destination = tracking_destination_summary($session);
    $destinationReach = tracking_destination_reach_summary($session, $points, $events);
    $health = tracking_health_summary($session, $points, $heartbeat);
    $flags = tracking_detect_summary_flags($session, $points, $proofs, $exceptions, $destinationReach, $health);
    if (!empty($route['quality']['gaps']) || !empty($route['quality']['excluded'])) $flags[] = array('code'=>'gps_quality_review','severity'=>'medium','message'=>'Unverified GPS gaps or excluded observations.');
    $distance = (float)($route['quality']['distance_meters'] ?? tracking_calculate_route_distance_meters($points));

    return array(
        'session' => $session,
        'source' => $source,
        'latest' => $latest,
        'destination' => $destination,
        'quality' => $route['quality'] ?? array(),
        'actual_route' => array(
            'point_count' => count($points),
            'distance_meters' => $distance,
            'points' => $points,
        ),
        'proofs' => $proofs,
        'proof_count' => count($proofs),
        'events' => $events,
        'exceptions' => $exceptions,
        'exception_flags' => $flags,
        'destination_reach' => $destinationReach,
        'health' => $health,
        'timeline' => tracking_evidence_timeline($session, $points, $proofs, $events, $exceptions),
        'summary' => array(
            'session_id' => $sessionId,
            'source_module' => (string) ($session['source_module'] ?? ''),
            'reference_type' => (string) ($session['reference_type'] ?? ''),
            'reference_id' => (string) ($session['reference_id'] ?? ''),
            'status' => (string) ($session['status'] ?? ''),
            'started_at' => (string) ($session['started_at'] ?? ''),
            'ended_at' => (string) ($session['ended_at'] ?? ''),
            'gps_points' => count($points),
            'distance_meters' => $distance,
            'max_gps_gap_minutes' => (float) ($health['max_gps_gap_minutes'] ?? 0),
            'proof_count' => count($proofs),
            'destination_reached' => $destinationReach['reached'],
            'needs_review' => !empty($flags),
            'flags_count' => count($flags),
        ),
    );
}

function tracking_find_latest_session_for_reference(array $payload): array
{
    $brandId = tracking_org_id(tracking_string($payload, array('brand_id')));
    $sourceModule = tracking_string($payload, array('source_module'));
    $referenceType = tracking_string($payload, array('reference_type'));
    $referenceId = tracking_string($payload, array('reference_id', 'assignment_id', 'dispatch_id', 'trip_id', 'asset_id'));
    $factorUserId = tracking_positive_int($payload, array('factor_user_id', 'main_user_id', 'erp_user_id', 'user_id'));

    $where = array('1 = 1');
    $params = array();
    if ($brandId !== '') {
        $where[] = 'brand_id = ?';
        $params[] = $brandId;
    }
    if (array_key_exists('branch_id',$payload)) { $where[] = "COALESCE(branch_id,'') = ?"; $params[] = tracking_org_id($payload['branch_id']); }
    if ($sourceModule !== '') {
        $where[] = 'source_module = ?';
        $params[] = $sourceModule;
    }
    if ($referenceType !== '') {
        $where[] = 'reference_type = ?';
        $params[] = $referenceType;
    }
    if ($referenceId !== '') {
        $where[] = 'reference_id = ?';
        $params[] = $referenceId;
    }
    if ($factorUserId > 0) {
        $where[] = 'factor_user_id = ?';
        $params[] = $factorUserId;
    }

    if (count($where) <= 1) {
        return array();
    }

    $row = tracking_fetch_one(
        'SELECT * FROM tracking_sessions WHERE ' . implode(' AND ', $where) . ' ORDER BY FIELD(status, \'active\', \'paused\', \'completed\', \'interrupted\', \'failed\'), COALESCE(last_seen_at, last_heartbeat_at, ended_at, started_at) DESC, id DESC LIMIT 1',
        $params
    );

    if (!empty($row)) {
        $row = tracking_enrich_hrms_assignment_session($row);
        $row['live_status'] = tracking_live_status($row);
    }

    return $row;
}

function tracking_evidence_summary_for_reference(array $payload): array
{
    $session = tracking_find_latest_session_for_reference($payload);
    if (empty($session['id'])) {
        tracking_json_response(false, 'No tracking session found for the supplied reference.', array(), 404);
    }

    return tracking_evidence_summary((int) $session['id'], tracking_positive_int($payload, array('limit')) ?: 5000);
}

function tracking_evidence_summary_for_actor(array $actor, array $payload): array
{
    $brand = tracking_org_id($actor['brand_id'] ?? '');
    if ($brand === '') {
        tracking_json_response(false, 'Access denied.', array('reason' => 'access_denied'), 403);
    }
    $lookup = $payload;
    $lookup['brand_id'] = $brand;
    $lookup['branch_id'] = tracking_org_id($actor['branch_id'] ?? '');
    $lookup['factor_user_id'] = 0;
    $lookup['main_user_id'] = 0;
    $lookup['erp_user_id'] = 0;
    $lookup['user_id'] = 0;
    $session = tracking_find_latest_session_for_reference($lookup);
    if (empty($session['id'])) {
        tracking_json_response(false, 'No tracking session found for the supplied reference.', array(), 404);
    }
    tracking_require_session_read_access((int) $session['id'], $actor);
    return tracking_evidence_summary((int) $session['id'], tracking_positive_int($payload, array('limit')) ?: 5000);
}

function tracking_route_data(int $sessionId, int $limit = 1000): array
{
    $session = tracking_find_session($sessionId);
    if (empty($session)) {
        tracking_json_response(false, 'Tracking session not found.', array(), 404);
    }

    $limit = max(1, min($limit, 5000));

    $points = tracking_fetch_all(
        'SELECT * FROM tracking_location_points WHERE session_id = ? ORDER BY captured_at_device ASC, id ASC LIMIT ' . $limit,
        array($sessionId)
    );
    $processed = trkv2_route($points,$session);
    $points = $processed['points'];
    $proofs = tracking_fetch_all('SELECT * FROM tracking_proofs WHERE session_id = ? ORDER BY uploaded_at_server DESC', array($sessionId));
    $events = tracking_fetch_all('SELECT * FROM tracking_events WHERE session_id = ? ORDER BY event_at ASC, id ASC', array($sessionId));
    $exceptions = tracking_fetch_all('SELECT * FROM tracking_exceptions WHERE session_id = ? ORDER BY started_at ASC, id ASC', array($sessionId));

    return array(
        'session' => $session,
        'points' => $points,
        'quality' => array_diff_key($processed,array('points'=>true,'segments'=>true)),
        'proofs' => $proofs,
        'events' => $events,
        'exceptions' => $exceptions,
    );
}
