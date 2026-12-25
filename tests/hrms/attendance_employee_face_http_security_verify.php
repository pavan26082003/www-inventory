<?php

/**
 * Read-only/denial-path HTTP checks for Attendance registration and face APIs.
 * Temporary authenticated sessions are removed in finally. No successful
 * write request is sent and no employee/biometric record is modified.
 */

$base = rtrim((string) (getenv('HRMS_BASE') ?: 'http://localhost/index.php'), '/');
$db = null;
$sessionIds = array();
$passed = 0;
$failed = 0;

function aehCheck($label, $ok, $evidence = '')
{
    global $passed, $failed;
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . ($evidence !== '' ? ' - ' . $evidence : '') . PHP_EOL;
    $ok ? $passed++ : $failed++;
}

function aehPayload(array $values)
{
    $payload = '';
    foreach ($values as $key => $value) {
        $payload .= $key . '|' . serialize($value);
    }
    return $payload;
}

function aehSession(mysqli $db, $factorUserId, $email)
{
    $alphabet = '0123456789abcdefghijklmnopqrstuv';
    $id = '';
    for ($index = 0; $index < 32; $index++) {
        $id .= $alphabet[random_int(0, 31)];
    }
    $payload = aehPayload(array(
        '__ci_last_regenerate' => time(),
        'user_id' => (string) $factorUserId,
        'type' => 'user',
        'hrms_external_user_id' => (int) $factorUserId,
        'hrms_appusername' => (string) $email,
        'hrms_external_email' => (string) $email,
        'hrms_brand_hint_id' => 1,
    ));
    $ip = '127.0.0.1';
    $timestamp = time();
    $statement = $db->prepare('INSERT INTO ci_sessions (id, ip_address, timestamp, data) VALUES (?, ?, ?, ?)');
    if (!$statement) throw new RuntimeException('Unable to prepare temporary session.');
    $statement->bind_param('ssis', $id, $ip, $timestamp, $payload);
    if (!$statement->execute()) throw new RuntimeException('Unable to create temporary session.');
    $statement->close();
    return $id;
}

function aehRequest($method, $url, $sessionId, $body = null)
{
    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => array(
            'Accept: application/json',
            'Content-Type: application/json',
            'X-Requested-With: XMLHttpRequest',
            'Cookie: ci_session=' . $sessionId,
        ),
        CURLOPT_TIMEOUT => 60,
    ));
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    $response = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $contentType = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    curl_close($ch);
    $text = $response === false ? '' : (string) $response;
    return array('status' => $status, 'content_type' => $contentType, 'body' => $text, 'json' => json_decode($text, true));
}

try {
    mysqli_report(MYSQLI_REPORT_OFF);
    $db = @new mysqli('127.0.0.1', 'root', 'mysql', 'factor_db2', 3306);
    if ($db->connect_errno) throw new RuntimeException('Session database unavailable.');
    $ownerSession = aehSession($db, 177, 'prafulsshah@yahoo.com');
    $employeeSession = aehSession($db, 226, 'achampetamadhu@gmail.com');
    $sessionIds = array($ownerSession, $employeeSession);

    $health = aehRequest('GET', $base . '/hrms/admin/attendance/db-health', $ownerSession);
    $healthData = is_array($health['json']) ? (array) ($health['json']['data'] ?? array()) : array();
    aehCheck(
        'Attendance database health is ready and uses JSON contract',
        $health['status'] === 200 && !empty($healthData['connected']) && !empty($healthData['schema_ready'])
            && strpos(strtolower($health['content_type']), 'application/json') !== false,
        'HTTP ' . $health['status'] . ' ' . $health['content_type']
    );

    $ownerStatus = aehRequest('GET', $base . '/hrms/admin/attendance/employees/3222/status', $ownerSession);
    $ownerData = is_array($ownerStatus['json']) ? (array) ($ownerStatus['json']['data'] ?? array()) : array();
    aehCheck(
        'authorized administrator reads verified Ananya mapping',
        $ownerStatus['status'] === 200 && !empty($ownerData['registered'])
            && (int) ($ownerData['attendance_user_id'] ?? 0) === 73 && empty($ownerData['face_enrolled']),
        'HTTP ' . $ownerStatus['status']
    );
    aehCheck(
        'registration status response uses JSON contract',
        strpos(strtolower($ownerStatus['content_type']), 'application/json') !== false
            && is_array($ownerStatus['json']) && array_key_exists('success', $ownerStatus['json']),
        'HTTP ' . $ownerStatus['status'] . ' ' . $ownerStatus['content_type']
    );

    $attendanceDb = @new mysqli('127.0.0.1', 'root', 'mysql', 'attendance_db', 3306);
    if ($attendanceDb->connect_errno) throw new RuntimeException('Attendance database unavailable for idempotency verification.');
    $beforeRow = $attendanceDb->query("SELECT COUNT(*) AS n FROM users WHERE identity_source='hrms' AND external_user_id=3222")->fetch_assoc();
    $ownerRegister = aehRequest('POST', $base . '/hrms/admin/attendance/employees/3222/register', $ownerSession, '{}');
    $ownerRegisterData = is_array($ownerRegister['json']) ? (array) ($ownerRegister['json']['data'] ?? array()) : array();
    $afterRow = $attendanceDb->query("SELECT COUNT(*) AS n FROM users WHERE identity_source='hrms' AND external_user_id=3222")->fetch_assoc();
    $attendanceDb->close();
    aehCheck(
        'authorized Register Sync request succeeds idempotently',
        $ownerRegister['status'] === 200 && !empty($ownerRegisterData['registered'])
            && (int) ($ownerRegisterData['attendance_user_id'] ?? 0) === 73
            && (int) ($beforeRow['n'] ?? 0) === 1 && (int) ($afterRow['n'] ?? 0) === 1,
        'HTTP ' . $ownerRegister['status'] . ' records ' . (int) ($beforeRow['n'] ?? 0) . '->' . (int) ($afterRow['n'] ?? 0)
    );

    $ownerFace = aehRequest('GET', $base . '/hrms/admin/attendance/employees/3222/face', $ownerSession);
    $ownerFaceData = is_array($ownerFace['json']) ? (array) ($ownerFace['json']['data'] ?? array()) : array();
    aehCheck(
        'face metadata loads without exposing biometric descriptor',
        $ownerFace['status'] === 200 && array_key_exists('face_enrolled', $ownerFaceData)
            && !array_key_exists('descriptor', $ownerFaceData),
        'HTTP ' . $ownerFace['status'] . ' ' . $ownerFace['content_type']
    );

    $kiranStatus = aehRequest('GET', $base . '/hrms/admin/attendance/employees/3302/status', $ownerSession);
    $kiranData = is_array($kiranStatus['json']) ? (array) ($kiranStatus['json']['data'] ?? array()) : array();
    aehCheck(
        'reported Kiran employee registration now resolves',
        $kiranStatus['status'] === 200 && !empty($kiranData['registered'])
            && (int) ($kiranData['attendance_user_id'] ?? 0) === 87,
        'HTTP ' . $kiranStatus['status'] . ' Attendance User ' . (int) ($kiranData['attendance_user_id'] ?? 0)
    );

    $selfStatus = aehRequest('GET', $base . '/hrms/admin/attendance/employees/3222/status', $employeeSession);
    aehCheck('employee can read own registration status', $selfStatus['status'] === 200, 'HTTP ' . $selfStatus['status']);

    $otherStatus = aehRequest('GET', $base . '/hrms/admin/attendance/employees/51/status', $employeeSession);
    aehCheck('employee cannot read another employee registration', $otherStatus['status'] === 403, 'HTTP ' . $otherStatus['status']);

    $selfRegister = aehRequest('POST', $base . '/hrms/admin/attendance/employees/3222/register', $employeeSession, '{}');
    aehCheck('employee cannot register or synchronize own Attendance identity', $selfRegister['status'] === 403, 'HTTP ' . $selfRegister['status']);

    $selfRevoke = aehRequest('DELETE', $base . '/hrms/admin/attendance/employees/3222/face', $employeeSession, json_encode(array(
        'confirm' => true,
        'reason' => 'Unauthorized fixture request',
    )));
    aehCheck('employee cannot revoke own biometric enrollment', $selfRevoke['status'] === 403, 'HTTP ' . $selfRevoke['status']);
} catch (Throwable $exception) {
    aehCheck('Attendance HTTP security harness', false, $exception->getMessage());
} finally {
    if ($db instanceof mysqli) {
        foreach ($sessionIds as $sessionId) {
            $statement = $db->prepare('DELETE FROM ci_sessions WHERE id = ?');
            if ($statement) {
                $statement->bind_param('s', $sessionId);
                $statement->execute();
                $statement->close();
            }
        }
        $db->close();
    }
}

echo 'RESULT pass=' . $passed . ' fail=' . $failed . PHP_EOL;
exit($failed > 0 ? 1 : 0);

