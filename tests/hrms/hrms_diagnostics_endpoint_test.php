<?php
/**
 * Confirms the three HRMS endpoints emit a sanitized diagnostic block and that
 * nothing sensitive appears in any browser-visible response.
 *
 * Read-only. Creates no records.
 */
$BASE = rtrim((string) (getenv('HRMS_BASE') ?: 'http://localhost/index.php'), '/');
$ADMIN_EMAIL = getenv('HRMS_ADMIN_EMAIL') ?: 'balasai006@gmail.com';
$ADMIN_PASSWORD = getenv('HRMS_ADMIN_PASSWORD') ?: 'Perfect@23';
$cookie = sys_get_temp_dir() . '/hrms_diag_test_' . getmypid() . '.txt';

$fail = 0;

function res($status, $area, $evidence = '')
{
    global $fail;
    if ($status === 'FAIL') {
        $fail++;
    }
    echo str_pad($status, 7) . ' ' . $area . ($evidence !== '' ? ' — ' . $evidence : '') . PHP_EOL;
}

function http_req($method, $url, $cookie, $body = null, array $headers = array())
{
    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 8,
        CURLOPT_COOKIEJAR => $cookie,
        CURLOPT_COOKIEFILE => $cookie,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => array_merge(
            array('Accept: application/json, text/html, */*', 'X-Requested-With: XMLHttpRequest'),
            $headers
        ),
        CURLOPT_HEADER => true,
        CURLOPT_TIMEOUT => 90,
    ));
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $hs = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    return array('code' => $code, 'body' => substr((string) $raw, $hs));
}

/** Patterns that must never appear in a browser-visible body. */
function leaks(string $body): array
{
    $patterns = array(
        'SQL statement' => '/\b(SELECT\s+[\w`*,\s.]+\s+FROM|INSERT\s+INTO|DELETE\s+FROM)\b/i',
        'SQLSTATE' => '/SQLSTATE\[/i',
        'unix path' => '#/(var|home|usr|etc|opt)/#',
        'windows path' => '/[A-Za-z]:\\\\Program Files/i',
        'stack frame' => '/#\d+\s+\//',
        'mysqli internals' => '/mysqli_sql_exception|Unknown column/i',
        'credential' => '/(password|csrf[_-]?token|PHPSESSID)\s*[:=]\s*\S/i',
    );
    $found = array();
    foreach ($patterns as $label => $re) {
        if (preg_match($re, $body)) {
            $found[] = $label;
        }
    }
    return $found;
}

require_once dirname(__DIR__, 2) . '/app/Config/HRMS_Diagnostics.php';

echo "=== HRMS DIAGNOSTICS ENDPOINT TEST ===\n";
echo "Base: {$BASE}\n";
echo 'Diagnostics enabled: ' . (\Config\HRMS_Diagnostics::enabled() ? 'yes' : 'no') . "\n\n";

@unlink($cookie);
http_req('GET', $BASE . '/signin', $cookie);
$login = http_req('POST', $BASE . '/signin/authenticate', $cookie, http_build_query(array(
    'email' => $ADMIN_EMAIL,
    'password' => $ADMIN_PASSWORD,
    'user_type' => 'User',
)), array('Content-Type: application/x-www-form-urlencoded'));
res($login['code'] === 200 ? 'PASS' : 'FAIL', 'Admin login', 'code=' . $login['code']);
if ($login['code'] !== 200) {
    exit(2);
}

/* --- Employee Directory --- */
$page = http_req('GET', $BASE . '/hrms/admin/page/employee-list', $cookie);
res($page['code'] === 200 ? 'PASS' : 'FAIL', 'Employee Directory page', 'HTTP ' . $page['code']);
$pageLeaks = leaks($page['body']);
res(empty($pageLeaks) ? 'PASS' : 'FAIL', 'Employee Directory page: no leakage', empty($pageLeaks) ? 'clean' : implode(', ', $pageLeaks));

$data = http_req('GET', $BASE . '/hrms/admin/employees-data', $cookie);
$json = json_decode($data['body'], true);
res($data['code'] === 200 && is_array($json) ? 'PASS' : 'FAIL', 'employees-data', 'HTTP ' . $data['code']);
res(empty(leaks($data['body'])) ? 'PASS' : 'FAIL', 'employees-data: no leakage', implode(', ', leaks($data['body'])) ?: 'clean');
res(
    !isset($json['diagnostic']) ? 'PASS' : 'FAIL',
    'employees-data: no diagnostic on success',
    isset($json['diagnostic']) ? 'unexpected block' : 'absent as expected'
);

/* --- Daily Attendance --- */
$daily = http_req('GET', $BASE . '/hrms/admin/attendance/daily-data?date=' . date('Y-m-d'), $cookie);
$dj = json_decode($daily['body'], true);
$payload = is_array($dj['data'] ?? null) ? $dj['data'] : array();
res($daily['code'] === 200 && is_array($dj) ? 'PASS' : 'FAIL', 'daily-data', 'HTTP ' . $daily['code']);

$diag = is_array($payload['diagnostic'] ?? null) ? $payload['diagnostic'] : array();
res(
    !empty($diag) ? 'PASS' : 'FAIL',
    'daily-data: diagnostic block present',
    !empty($diag) ? json_encode($diag) : 'missing'
);

$expectedKeys = array('stage', 'rows', 'filtered_employee_count', 'total_employees');
$unexpected = array_diff(array_keys($diag), array_merge($expectedKeys, array('error_id')));
res(
    empty($unexpected) ? 'PASS' : 'FAIL',
    'daily-data: diagnostic keys are whitelist only',
    empty($unexpected) ? implode(',', array_keys($diag)) : 'unexpected: ' . implode(',', $unexpected)
);

$consistent = isset($diag['rows'], $diag['filtered_employee_count'])
    && ((int) $diag['rows'] > 0 || (int) $diag['filtered_employee_count'] === 0);
res(
    $consistent ? 'PASS' : 'FAIL',
    'daily-data: rows consistent with filtered count',
    'rows=' . ($diag['rows'] ?? 'n/a')
        . ' filtered=' . ($diag['filtered_employee_count'] ?? 'n/a')
        . ' total=' . ($diag['total_employees'] ?? 'n/a')
);
res(empty(leaks($daily['body'])) ? 'PASS' : 'FAIL', 'daily-data: no leakage', implode(', ', leaks($daily['body'])) ?: 'clean');

/* --- Self Check-In: admin is ineligible, so this exercises the 403 stage --- */
$punch = http_req('POST', $BASE . '/hrms/admin/attendance/self/punch', $cookie, http_build_query(array(
    'action' => 'check_in',
    'latitude' => '17.4',
    'longitude' => '78.4',
    'accuracy_meters' => '12',
)), array('Content-Type: application/x-www-form-urlencoded'));
$pj = json_decode($punch['body'], true);
$pdiag = is_array($pj['diagnostic'] ?? null) ? $pj['diagnostic'] : array();

res(
    $punch['code'] === 403 ? 'PASS' : 'FAIL',
    'self/punch returns 403 for ineligible user',
    'HTTP ' . $punch['code']
);
res(
    ($pdiag['stage'] ?? '') === 'attendance-profile' ? 'PASS' : 'FAIL',
    'self/punch: stage identifies eligibility',
    'stage=' . ($pdiag['stage'] ?? 'missing')
);
res(
    !isset($pdiag['error_id']) ? 'PASS' : 'FAIL',
    'self/punch: no error_id on a business 403',
    isset($pdiag['error_id']) ? 'present' : 'absent as expected'
);
res(empty(leaks($punch['body'])) ? 'PASS' : 'FAIL', 'self/punch: no leakage', implode(', ', leaks($punch['body'])) ?: 'clean');
res('INFO', 'self/punch message', (string) ($pj['message'] ?? ''));

@unlink($cookie);
echo "\n" . ($fail === 0 ? 'RESULT: PASS' : "RESULT: FAIL ({$fail})") . "\n";
exit($fail > 0 ? 1 : 0);
