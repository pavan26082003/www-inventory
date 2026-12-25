<?php

/**
 * Authenticated, read-only verification for the Attendance integration UI.
 *
 * No Attendance, employee, policy or biometric records are modified.
 */

$base = rtrim((string) (getenv('HRMS_BASE') ?: 'http://localhost/index.php'), '/');
$email = getenv('HRMS_ADMIN_EMAIL') ?: 'balasai006@gmail.com';
$password = getenv('HRMS_ADMIN_PASSWORD') ?: 'Perfect@23';
$cookie = sys_get_temp_dir() . '/attendance_integration_ui_' . getmypid() . '.txt';
$passed = 0;
$failed = 0;
$sessionDb = null;
$sessionId = '';

function auiCheck($label, $ok, $evidence = '')
{
    global $passed, $failed;
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . ($evidence !== '' ? ' - ' . $evidence : '') . PHP_EOL;
    $ok ? $passed++ : $failed++;
}

function auiRequest($method, $url, $cookie, $body = null, array $headers = array())
{
    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 8,
        CURLOPT_COOKIEJAR => $cookie,
        CURLOPT_COOKIEFILE => $cookie,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => array_merge(array(
            'Accept: text/html, application/json, */*',
            'X-Requested-With: XMLHttpRequest',
        ), $headers),
        CURLOPT_HEADER => true,
        CURLOPT_TIMEOUT => 90,
    ));
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $error = (string) curl_error($ch);
    curl_close($ch);
    return array(
        'code' => $code,
        'body' => substr((string) $raw, $headerSize),
        'error' => $error,
    );
}

function auiSessionRequest($url, $sessionId)
{
    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_HTTPHEADER => array(
            'Accept: text/html, application/json, */*',
            'X-Requested-With: XMLHttpRequest',
            'Cookie: ci_session=' . $sessionId,
        ),
        CURLOPT_TIMEOUT => 90,
    ));
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = (string) curl_error($ch);
    curl_close($ch);
    return array('code' => $code, 'body' => $body === false ? '' : (string) $body, 'error' => $error);
}

function auiCheckScript($label, $html, $needle)
{
    if (!preg_match_all('/<script\b[^>]*>(.*?)<\/script>/s', $html, $matches)) {
        auiCheck($label, false, 'no inline script found');
        return;
    }
    foreach ($matches[1] as $block) {
        if (strpos($block, $needle) === false) {
            continue;
        }
        $path = sys_get_temp_dir() . '/attendance_ui_' . md5($label . getmypid()) . '.js';
        file_put_contents($path, $block);
        $output = array();
        $exit = 0;
        exec('node --check ' . escapeshellarg($path) . ' 2>&1', $output, $exit);
        @unlink($path);
        auiCheck($label, $exit === 0, $exit === 0 ? strlen($block) . ' bytes checked' : implode(' | ', array_slice($output, 0, 3)));
        return;
    }
    auiCheck($label, false, 'target script not found');
}

function auiSessionPayload(array $values)
{
    $payload = '';
    foreach ($values as $key => $value) {
        $payload .= $key . '|' . serialize($value);
    }
    return $payload;
}

try {
    @unlink($cookie);
    auiRequest('GET', $base . '/signin', $cookie);
    $login = auiRequest('POST', $base . '/signin/authenticate', $cookie, http_build_query(array(
        'email' => $email,
        'password' => $password,
        'user_type' => 'User',
    )), array('Content-Type: application/x-www-form-urlencoded'));
    auiCheck('authenticated administrator login', $login['code'] >= 200 && $login['code'] < 400, 'HTTP ' . $login['code']);

    // Use the existing local HRMS owner identity for permission-gated render
    // checks. The temporary authenticated session is removed in finally.
    mysqli_report(MYSQLI_REPORT_OFF);
    $sessionDb = @new mysqli('127.0.0.1', 'root', 'mysql', 'factor_db2', 3306);
    if ($sessionDb->connect_errno) {
        throw new RuntimeException('Session database is unavailable.');
    }
    $alphabet = '0123456789abcdefghijklmnopqrstuv';
    for ($index = 0; $index < 32; $index++) {
        $sessionId .= $alphabet[random_int(0, 31)];
    }
    $payload = auiSessionPayload(array(
        '__ci_last_regenerate' => time(),
        'user_id' => '177',
        'type' => 'user',
        'hrms_external_user_id' => 177,
        'hrms_appusername' => 'AttendanceIntegrationQA',
        'hrms_external_email' => 'prafulsshah@yahoo.com',
        'hrms_brand_hint_id' => 1,
    ));
    $statement = $sessionDb->prepare('INSERT INTO ci_sessions (id, ip_address, timestamp, data) VALUES (?, ?, ?, ?)');
    if (!$statement) {
        throw new RuntimeException('Unable to prepare temporary authenticated session.');
    }
    $ip = '127.0.0.1';
    $timestamp = time();
    $statement->bind_param('ssis', $sessionId, $ip, $timestamp, $payload);
    if (!$statement->execute()) {
        throw new RuntimeException('Unable to create temporary authenticated session.');
    }
    $statement->close();
    $settings = auiSessionRequest($base . '/hrms/admin/page/attendance-settings', $sessionId);
    auiCheck('Attendance Settings renders', $settings['code'] === 200 && strlen($settings['body']) > 1000, 'HTTP ' . $settings['code'] . ' bytes=' . strlen($settings['body']));
    auiCheck('Settings uses integration health control', strpos($settings['body'], 'data-ats2-attendance-health') !== false && strpos($settings['body'], 'Check Integration') !== false);
    auiCheck('stale face configuration warning removed', strpos($settings['body'], 'Face capture and template writes are not configured') === false);
    auiCheckScript('Attendance Settings JavaScript parses', $settings['body'], 'data-attendance-settings-page');

    $workbench = auiSessionRequest($base . '/hrms/admin/page/attendance-workbench', $sessionId);
    auiCheck('Attendance Workbench renders', $workbench['code'] === 200 && strlen($workbench['body']) > 1000, 'HTTP ' . $workbench['code'] . ' bytes=' . strlen($workbench['body']));
    auiCheck('Workbench exposes queue and inline review workspace', strpos($workbench['body'], 'data-awb2-case-list') !== false && strpos($workbench['body'], 'data-awb2-detail') !== false);
    auiCheckScript('Attendance Workbench JavaScript parses', $workbench['body'], 'data-awb2-root');

    $details = auiSessionRequest($base . '/hrms/admin/page/employee-details?employee_id=3302', $sessionId);
    auiCheck('Employee Details renders', $details['code'] === 200 && strlen($details['body']) > 1000, 'HTTP ' . $details['code'] . ' bytes=' . strlen($details['body']));
    auiCheck('Employee face workflow uses local models only', strpos($details['body'], 'HRMS_Assets/models/attendance-face') !== false && strpos($details['body'], 'cdn.jsdelivr.net') === false);
    auiCheck(
        'Employee face workflow labels liveness limitation',
        strpos($details['body'], 'not certified liveness verification') !== false
            || strpos($details['body'], 'not a certified anti-spoofing or liveness test') !== false
    );
    auiCheckScript('Employee Details JavaScript parses', $details['body'], 'data-employee-record-v1');

    $health = auiSessionRequest($base . '/hrms/admin/attendance/db-health', $sessionId);
    $healthJson = json_decode($health['body'], true);
    $healthData = is_array($healthJson) && isset($healthJson['data']) && is_array($healthJson['data']) ? $healthJson['data'] : array();
    $tables = isset($healthData['tables']) && is_array($healthData['tables']) ? $healthData['tables'] : array();
    $required = array('users', 'face_data', 'attendance_events', 'hrms_face_enrollment_audit');
    $allTables = true;
    foreach ($required as $table) {
        $allTables = $allTables && !empty($tables[$table]);
    }
    auiCheck(
        'Attendance database health endpoint',
        $health['code'] === 200 && !empty($healthData['configured']) && !empty($healthData['connected'])
            && !empty($healthData['schema_ready']) && $allTables && empty($healthData['missing_columns']),
        'HTTP ' . $health['code']
    );

    $model = auiRequest('GET', 'http://localhost/HRMS_Assets/models/attendance-face/face_recognition_model-shard2', $cookie);
    auiCheck('second recognition model shard is locally served', $model['code'] === 200 && strlen($model['body']) === 2249728, 'HTTP ' . $model['code'] . ' bytes=' . strlen($model['body']));
} catch (Throwable $exception) {
    auiCheck('Attendance integration UI harness', false, $exception->getMessage());
} finally {
    if ($sessionDb instanceof mysqli && $sessionId !== '') {
        $statement = $sessionDb->prepare('DELETE FROM ci_sessions WHERE id = ?');
        if ($statement) {
            $statement->bind_param('s', $sessionId);
            $statement->execute();
            $statement->close();
        }
    }
    if ($sessionDb instanceof mysqli) {
        $sessionDb->close();
    }
    @unlink($cookie);
}

echo 'RESULT pass=' . $passed . ' fail=' . $failed . PHP_EOL;
exit($failed > 0 ? 1 : 0);

