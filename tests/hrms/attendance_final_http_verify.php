<?php

declare(strict_types=1);

/**
 * Authenticated, read-only Attendance route smoke test.
 *
 * A short-lived CodeIgniter session is created for the existing brand admin
 * identity and removed in finally. No Attendance records are mutated.
 */

$base = rtrim((string) (getenv('HRMS_BASE') ?: 'http://localhost/index.php'), '/');
$passed = 0;
$failed = 0;
$sessionId = '';
$sessionDb = null;

function afhCheck(string $scenario, bool $ok, string $actual = ''): void
{
    global $passed, $failed;
    echo ($ok ? 'PASS ' : 'FAIL ') . $scenario . ($actual !== '' ? ' - ' . $actual : '') . PHP_EOL;
    $ok ? $passed++ : $failed++;
}

function afhRequest(string $url, string $sessionId): array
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
        CURLOPT_TIMEOUT => 60,
    ));
    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = (string) curl_error($ch);
    curl_close($ch);
    return array('status' => $status, 'body' => $body === false ? '' : (string) $body, 'error' => $error);
}

function afhSessionPayload(array $values): string
{
    $payload = '';
    foreach ($values as $key => $value) {
        $payload .= $key . '|' . serialize($value);
    }
    return $payload;
}

try {
    mysqli_report(MYSQLI_REPORT_OFF);
    $sessionDb = @new mysqli('127.0.0.1', 'root', 'mysql', 'factor_db2', 3306);
    if ($sessionDb->connect_errno) {
        throw new RuntimeException('Session database unavailable: ' . $sessionDb->connect_error);
    }
    $sessionDb->set_charset('utf8mb4');

    $alphabet = '0123456789abcdefghijklmnopqrstuv';
    for ($index = 0; $index < 32; $index++) {
        $sessionId .= $alphabet[random_int(0, 31)];
    }
    $payload = afhSessionPayload(array(
        '__ci_last_regenerate' => time(),
        'user_id' => '177',
        'type' => 'user',
        'hrms_external_user_id' => 177,
        'hrms_appusername' => 'AttendanceFinalQA',
        'hrms_external_email' => 'prafulsshah@yahoo.com',
        'hrms_brand_hint_id' => 1,
    ));
    $ip = '127.0.0.1';
    $timestamp = time();
    $statement = $sessionDb->prepare('INSERT INTO ci_sessions (id, ip_address, timestamp, data) VALUES (?, ?, ?, ?)');
    if (!$statement) {
        throw new RuntimeException('Unable to prepare temporary session.');
    }
    $statement->bind_param('ssis', $sessionId, $ip, $timestamp, $payload);
    if (!$statement->execute()) {
        throw new RuntimeException('Unable to create temporary session.');
    }
    $statement->close();

    $pages = array(
        'Attendance Settings' => '/hrms/admin/page/attendance-settings',
        'Requests' => '/hrms/admin/page/requests',
        'Attendance Workbench' => '/hrms/admin/page/attendance-workbench',
        'Daily Attendance' => '/hrms/admin/page/daily-attendance',
        'Monthly Attendance' => '/hrms/admin/page/monthly-attendance',
    );
    foreach ($pages as $label => $path) {
        $response = afhRequest($base . $path, $sessionId);
        $noPhpError = !preg_match('/Fatal error|Parse error|Uncaught|ErrorException/i', $response['body']);
        afhCheck($label . ' page route', $response['status'] === 200 && $noPhpError && strlen($response['body']) > 500, 'HTTP ' . $response['status'] . ' bytes=' . strlen($response['body']));
    }

    $dataRoutes = array(
        'Workbench data' => '/hrms/admin/attendance/workbench/data',
        'Daily data' => '/hrms/admin/attendance/daily-data?date=2026-09-29&auto_sync=0',
        'Monthly data' => '/hrms/admin/attendance/monthly-data?month=2026-09-01',
    );
    foreach ($dataRoutes as $label => $path) {
        $response = afhRequest($base . $path, $sessionId);
        $decoded = json_decode($response['body'], true);
        afhCheck($label . ' endpoint', $response['status'] === 200 && is_array($decoded) && ($decoded['success'] ?? false) === true, 'HTTP ' . $response['status'] . ' bytes=' . strlen($response['body']));
    }
} catch (Throwable $exception) {
    afhCheck('Attendance HTTP harness', false, $exception->getMessage());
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
}

echo 'RESULT pass=' . $passed . ' fail=' . $failed . PHP_EOL;
exit($failed > 0 ? 1 : 0);

