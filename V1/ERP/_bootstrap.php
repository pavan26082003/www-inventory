<?php
// ERP Universal Bridge bootstrap. Plain PHP; no controllers/models.
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

$configFile = __DIR__ . '/config.php';
if (!is_file($configFile)) {
    $configFile = __DIR__ . '/config.php.example';
}
$ERP_CONFIG = require $configFile;

function erp_response(bool $success, $data = null, string $message = '', int $code = 200, array $extra = []): void
{
    http_response_code($code);
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message,
        'data' => $data,
    ], $extra), JSON_UNESCAPED_SLASHES);
    exit;
}

function erp_header(string $name, string $default = ''): string
{
    $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
    return isset($_SERVER[$key]) ? trim((string) $_SERVER[$key]) : $default;
}

function erp_require_auth(array $config): void
{
    $expected = trim((string) ($config['api_key'] ?? ''));
    if ($expected === '') {
        return;
    }
    $actual = erp_header('X-ERP-API-Key');
    if ($actual === '' || !hash_equals($expected, $actual)) {
        erp_response(false, null, 'Invalid ERP API key.', 401);
    }
}

function erp_db(array $config): mysqli
{
    $db = $config['db'] ?? [];
    $mysqli = @new mysqli(
        (string) ($db['host'] ?? '127.0.0.1'),
        (string) ($db['user'] ?? 'root'),
        (string) ($db['pass'] ?? ''),
        (string) ($db['name'] ?? 'erp_db'),
        (int) ($db['port'] ?? 3306)
    );
    if ($mysqli->connect_errno) {
        erp_response(false, null, 'ERP DB connection failed: ' . $mysqli->connect_error, 500);
    }
    $mysqli->set_charset((string) ($db['charset'] ?? 'utf8mb4'));
    return $mysqli;
}

function erp_input(): array
{
    $raw = file_get_contents('php://input');
    $json = json_decode((string) $raw, true);
    if (is_array($json)) {
        return $json;
    }
    return $_POST ?: [];
}

function erp_now(): string
{
    return date('Y-m-d H:i:s');
}

function erp_json($value): string
{
    return json_encode($value, JSON_UNESCAPED_SLASHES);
}

function erp_prepare(mysqli $db, string $sql, array $params = []): mysqli_stmt
{
    $stmt = $db->prepare($sql);
    if (!$stmt) {
        erp_response(false, null, 'SQL prepare failed: ' . $db->error, 500);
    }
    if ($params) {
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
        $stmt->bind_param($types, ...$params);
    }
    if (!$stmt->execute()) {
        $err = $stmt->error;
        $stmt->close();
        erp_response(false, null, 'SQL execute failed: ' . $err, 500);
    }
    return $stmt;
}

function erp_fetch_one(mysqli $db, string $sql, array $params = []): array
{
    $stmt = erp_prepare($db, $sql, $params);
    $res = $stmt->get_result();
    $row = $res ? ($res->fetch_assoc() ?: []) : [];
    $stmt->close();
    return $row;
}

function erp_fetch_all(mysqli $db, string $sql, array $params = []): array
{
    $stmt = erp_prepare($db, $sql, $params);
    $res = $stmt->get_result();
    $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();
    return $rows;
}

function erp_insert(mysqli $db, string $table, array $data): int
{
    $cols = array_keys($data);
    $placeholders = array_fill(0, count($cols), '?');
    $sql = "INSERT INTO {$table} (`" . implode('`,`', $cols) . "`) VALUES (" . implode(',', $placeholders) . ")";
    $stmt = erp_prepare($db, $sql, array_values($data));
    $id = (int) $db->insert_id;
    $stmt->close();
    return $id;
}

function erp_update(mysqli $db, string $table, array $data, array $where): void
{
    $sets = [];
    foreach (array_keys($data) as $col) {
        $sets[] = "`{$col}` = ?";
    }
    $w = [];
    foreach (array_keys($where) as $col) {
        $w[] = "`{$col}` = ?";
    }
    $sql = "UPDATE {$table} SET " . implode(', ', $sets) . " WHERE " . implode(' AND ', $w);
    $stmt = erp_prepare($db, $sql, array_merge(array_values($data), array_values($where)));
    $stmt->close();
}

function erp_request_by_no(mysqli $db, string $requestNo): array
{
    return erp_fetch_one($db, 'SELECT * FROM erp_requests WHERE request_no = ? AND status <> \'deleted\' LIMIT 1', [$requestNo]);
}

function erp_table_columns(mysqli $db, string $table): array
{
    static $cache = [];
    if (isset($cache[$table])) {
        return $cache[$table];
    }
    $rows = erp_fetch_all($db, "SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?", [$table]);
    $cols = [];
    foreach ($rows as $row) {
        $cols[(string) $row['COLUMN_NAME']] = true;
    }
    $cache[$table] = $cols;
    return $cols;
}

function erp_col_exists(mysqli $db, string $table, string $column): bool
{
    $cols = erp_table_columns($db, $table);
    return isset($cols[$column]);
}

function erp_add_event(mysqli $db, int $requestId, string $eventKey, string $label, array $payload = [], string $module = '', int $userId = 0): void
{
    $tableExists = erp_fetch_one($db, "SELECT COUNT(*) AS c FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'erp_request_events'");
    if ((int) ($tableExists['c'] ?? 0) <= 0) {
        return;
    }

    // Existing ERP databases may already have erp_request_events with different
    // column names. Build the insert only with columns that exist so the bridge
    // does not fail with errors like: Unknown column 'event_label'.
    $cols = erp_table_columns($db, 'erp_request_events');
    $data = [];

    if (isset($cols['request_id'])) {
        $data['request_id'] = $requestId;
    }
    if (isset($cols['event_key'])) {
        $data['event_key'] = $eventKey;
    }
    if (isset($cols['event_type'])) {
        $data['event_type'] = $eventKey;
    }
    if (isset($cols['event_label'])) {
        $data['event_label'] = $label;
    }
    if (isset($cols['title'])) {
        $data['title'] = $label;
    }
    if (isset($cols['message'])) {
        $data['message'] = $label;
    }
    if (isset($cols['description'])) {
        $data['description'] = $label;
    }
    if (isset($cols['source_module'])) {
        $data['source_module'] = $module;
    }
    if (isset($cols['module_key'])) {
        $data['module_key'] = $module;
    }
    if (isset($cols['user_id'])) {
        $data['user_id'] = $userId > 0 ? $userId : null;
    }
    if (isset($cols['created_by_user_id'])) {
        $data['created_by_user_id'] = $userId > 0 ? $userId : null;
    }
    if (isset($cols['payload_json'])) {
        $data['payload_json'] = erp_json($payload);
    }
    if (isset($cols['event_payload_json'])) {
        $data['event_payload_json'] = erp_json($payload);
    }
    if (isset($cols['created_at'])) {
        $data['created_at'] = erp_now();
    }

    if (!$data) {
        return;
    }

    try {
        erp_insert($db, 'erp_request_events', $data);
    } catch (Throwable $e) {
        // Events are audit-only. Never block the core request flow because of an
        // old/custom audit table shape.
        return;
    }
}

erp_require_auth($ERP_CONFIG);
$ERP_DB = erp_db($ERP_CONFIG);
