<?php
/**
 * Field Operations -> Tracking API authentication chain test.
 *
 * Reproduces the live "Start Work" 401 locally and proves each link of the
 * chain the Tracking API walks:
 *
 *   ci_session cookie -> <default group>.ci_sessions -> user_id
 *   -> hrms_users.external_user_id -> active HRMS actor
 *
 * Read-only apart from the Start Work call, whose session/location rows are
 * deleted again at the end by exact id.
 *
 * Run: php tests/hrms/hrms_tracking_auth_test.php
 */

$root = dirname(__DIR__, 2);
$BASE = getenv('HRMS_BASE_URL') ?: 'http://localhost/index.php';
$SITE = getenv('HRMS_SITE_URL') ?: 'http://localhost';
$ADMIN_EMAIL = getenv('HRMS_ADMIN_EMAIL') ?: 'balasai006@gmail.com';
$ADMIN_PASSWORD = getenv('HRMS_ADMIN_PASSWORD') ?: 'Perfect@23';

$failures = 0;
function res(string $status, string $name, string $detail = '')
{
    global $failures;
    if ($status === 'FAIL') {
        $failures++;
    }
    echo str_pad($status, 9) . $name . ($detail !== '' ? ' — ' . $detail : '') . "\n";
}

$cookie = sys_get_temp_dir() . '/hrms_tracking_' . getmypid() . '.txt';
@unlink($cookie);

function http_req(string $method, string $url, string $cookie, $body = null, array $headers = array()): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_COOKIEJAR      => $cookie,
        CURLOPT_COOKIEFILE     => $cookie,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_TIMEOUT        => 30,
    ));
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $out  = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return array('code' => $code, 'body' => (string) $out);
}

echo "=== FIELD OPERATIONS -> TRACKING AUTH CHAIN TEST ===\n";
echo "Site: {$SITE}\n\n";

/* ---------------- Reachability (no auth required) ---------------- */
echo "-- Tracking API reachability --\n";
$ping = http_req('GET', $SITE . '/API/V1/Tracking/sessions.php?action=ping', $cookie);
$pingJson = json_decode($ping['body'], true);
res(
    $ping['code'] === 200 && is_array($pingJson) ? 'PASS' : 'FAIL',
    'GET sessions.php?action=ping',
    'HTTP ' . $ping['code']
);

/* ---------------- Unauthenticated call must 401 with a reason ---------------- */
$anon = sys_get_temp_dir() . '/hrms_tracking_anon_' . getmypid() . '.txt';
@unlink($anon);
$noAuth = http_req(
    'POST',
    $SITE . '/API/V1/Tracking/sessions.php?action=start',
    $anon,
    json_encode(array()),
    array('Content-Type: application/json')
);
$noAuthJson = json_decode($noAuth['body'], true);
res($noAuth['code'] === 401 ? 'PASS' : 'FAIL', 'Anonymous Start Work is rejected', 'HTTP ' . $noAuth['code']);

$anonReason = is_array($noAuthJson) ? ($noAuthJson['data']['reason'] ?? '') : '';
res(
    $anonReason === 'no_session_cookie' ? 'PASS' : 'FAIL',
    'Anonymous 401 names a safe reason',
    $anonReason !== '' ? $anonReason : 'no reason returned'
);
@unlink($anon);

/* ---------------- Authenticate against the ERP portal ---------------- */
echo "\n-- ERP session --\n";
http_req('GET', $BASE . '/signin', $cookie);
$login = http_req('POST', $BASE . '/signin/authenticate', $cookie, http_build_query(array(
    'email'     => $ADMIN_EMAIL,
    'password'  => $ADMIN_PASSWORD,
    'user_type' => 'User',
)), array('Content-Type: application/x-www-form-urlencoded'));
res($login['code'] >= 200 && $login['code'] < 400 ? 'PASS' : 'FAIL', 'ERP portal login', 'HTTP ' . $login['code']);

/* The cookie jar must now hold the CI4 session cookie the Tracking API reads. */
$jar = is_file($cookie) ? file_get_contents($cookie) : '';
$hasSessionCookie = strpos($jar, 'ci_session') !== false;
res($hasSessionCookie ? 'PASS' : 'FAIL', 'ci_session cookie issued', $hasSessionCookie ? 'present in jar' : 'missing');
if (!$hasSessionCookie) {
    echo "\nRESULT: FAIL (cannot continue without a session)\n";
    exit(1);
}

/* ---------------- Start Work through the real endpoint ---------------- */
echo "\n-- Start Work --\n";
$startBody = json_encode(array(
    'session_type'   => 'field_work',
    'start_lat'      => 12.9716,
    'start_lng'      => 77.5946,
    'device_info'    => array('agent' => 'tracking-auth-test'),
    'reference_type' => 'hrms_test_probe',
));
$start = http_req(
    'POST',
    $SITE . '/API/V1/Tracking/sessions.php?action=start',
    $cookie,
    $startBody,
    array('Content-Type: application/json')
);
$startJson = json_decode($start['body'], true);

$reason = is_array($startJson) ? ($startJson['data']['reason'] ?? '') : '';
$message = is_array($startJson) ? ($startJson['message'] ?? '') : substr($start['body'], 0, 200);

if ($start['code'] === 401) {
    res('FAIL', 'Authenticated Start Work', 'HTTP 401 reason=' . ($reason !== '' ? $reason : 'unknown'));
    echo "         message: " . $message . "\n";
} else {
    res($start['code'] === 200 ? 'PASS' : 'FAIL', 'Authenticated Start Work', 'HTTP ' . $start['code'] . ' — ' . $message);
}

/* Resolve the session id early so downstream calls can reuse it. */
$sessionId = 0;
if (is_array($startJson)) {
    $sessionId = (int) ($startJson['data']['session']['id'] ?? ($startJson['data']['session_id'] ?? 0));
}

/* The same cookie must also satisfy the other auth-gated endpoints. */
if ($sessionId > 0) {
    $beat = http_req(
        'POST',
        $SITE . '/API/V1/Tracking/heartbeat.php',
        $cookie,
        json_encode(array('session_id' => $sessionId, 'battery_level' => 80, 'is_charging' => false)),
        array('Content-Type: application/json')
    );
    $beatJson = json_decode($beat['body'], true);
    res(
        $beat['code'] === 200 ? 'PASS' : 'FAIL',
        'Heartbeat accepted for the same actor',
        'HTTP ' . $beat['code'] . ' — ' . (is_array($beatJson) ? ($beatJson['message'] ?? '') : '')
    );

    $loc = http_req(
        'POST',
        $SITE . '/API/V1/Tracking/location.php',
        $cookie,
        json_encode(array(
            'session_id'      => $sessionId,
            'latitude'        => 12.9717,
            'longitude'       => 77.5947,
            'accuracy_meters' => 12,
        )),
        array('Content-Type: application/json')
    );
    res($loc['code'] === 200 ? 'PASS' : 'FAIL', 'Location ping accepted for the same actor', 'HTTP ' . $loc['code']);
}

/* A 401 must never leak infrastructure detail. */
$leaks = array('factor_db2', 'hrms_db', 'ci_sessions', 'SELECT ', 'mysqli', 'root', '/var/www', 'C:\\');
$leaked = array();
foreach ($leaks as $needle) {
    if (stripos($start['body'], $needle) !== false) {
        $leaked[] = $needle;
    }
}
res(empty($leaked) ? 'PASS' : 'FAIL', 'Tracking response leaks no infrastructure detail', empty($leaked) ? 'clean' : implode(', ', $leaked));

/* ---------------- Clean up any session this test created ---------------- */
echo "\n-- Cleanup --\n";
if ($sessionId > 0) {
    $stop = http_req(
        'POST',
        $SITE . '/API/V1/Tracking/sessions.php?action=stop',
        $cookie,
        json_encode(array('session_id' => $sessionId, 'end_lat' => 12.9716, 'end_lng' => 77.5946)),
        array('Content-Type: application/json')
    );
    res($stop['code'] === 200 ? 'PASS' : 'INFO', 'Test session stopped', 'session_id=' . $sessionId . ' HTTP ' . $stop['code']);

    /* Delete by exact id so no test row survives. */
    $db = @new mysqli('localhost', 'root', 'mysql', 'tracking_db', 3306);
    if (!$db->connect_errno) {
        $tables = array(
            'tracking_location_points', 'tracking_heartbeats', 'tracking_events',
            'tracking_proofs', 'tracking_sessions',
        );
        foreach ($tables as $table) {
            $col = $table === 'tracking_sessions' ? 'id' : 'session_id';
            $stmt = $db->prepare("DELETE FROM {$table} WHERE {$col} = ?");
            if ($stmt) {
                $stmt->bind_param('i', $sessionId);
                $stmt->execute();
                res('PASS', 'Removed test rows from ' . $table, $stmt->affected_rows . ' row(s)');
                $stmt->close();
            }
        }
        $db->close();
    } else {
        res('INFO', 'Direct cleanup skipped', 'tracking_db not reachable from this test');
    }
} else {
    res('INFO', 'No test session created', 'nothing to clean up');
}

@unlink($cookie);

echo "\nRESULT: " . ($failures === 0 ? 'PASS' : 'FAIL (' . $failures . ')') . "\n";
exit($failures === 0 ? 0 : 1);
