<?php
declare(strict_types=1);

/**
 * Rate-limit behavior for the external attendance API.
 * Uses read requests only. Does not enroll, revoke, or punch.
 */

$base = 'http://127.0.0.1/index.php/api/v1/hrms/attendance';
$scope = 'brand_id=BR26W3Z5V8AD&branch_id=BH26NDX76FG5';
$rateDir = dirname(__DIR__, 2) . '/files/attendance/_private/rate';
$passed = 0;
$failed = 0;

function check(string $label, bool $ok, string $evidence = ''): void
{
    global $passed, $failed;
    echo ($ok ? 'PASS' : 'FAIL') . ' ' . $label . ($evidence !== '' ? ' - ' . $evidence : '') . PHP_EOL;
    $ok ? $passed++ : $failed++;
}

function token(string $label): string
{
    $current = '';
    foreach (file(dirname(__DIR__, 2) . '/writable/attendance-external-api/tokens.local.txt') as $line) {
        $line = trim($line);
        if (stripos($line, $label) === 0) {
            $current = $label;
            continue;
        }
        if ($current === $label && strpos($line, 'hrms_att_') === 0) {
            return $line;
        }
    }
    return '';
}

function http(string $method, string $url, array $headers = array(), ?string $body = null): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 40,
        CURLOPT_FOLLOWLOCATION => false,
    ));
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $json = json_decode((string) $raw, true);
    return array('code' => $code, 'json' => is_array($json) ? $json : array(), 'raw' => (string) $raw);
}

$json = array('Accept: application/json', 'Content-Type: application/json');
$primary = token('primary');
$readOnly = token('read_only');
if ($primary === '' || $readOnly === '') {
    fwrite(STDERR, "Local token file is missing expected labels.\n");
    exit(1);
}

$missing = http('GET', $base . '/employees?' . $scope, $json);
check('Missing token is 401 JSON', $missing['code'] === 401 && ($missing['json']['error_code'] ?? '') === 'MISSING_API_TOKEN' && strpos($missing['raw'], '<html') === false, 'HTTP ' . $missing['code']);

$invalid = http('GET', $base . '/employees?' . $scope, array_merge($json, array('Authorization: Bearer hrms_att_invalidtokeninvalidtokeninvalidtoken')));
check('Invalid token is 401 JSON', $invalid['code'] === 401 && ($invalid['json']['error_code'] ?? '') === 'INVALID_API_TOKEN', 'HTTP ' . $invalid['code']);

$valid = http('GET', $base . '/employees?' . $scope . '&page=1&limit=1', array_merge($json, array('Authorization: Bearer ' . $primary)));
check('Valid token returns employee JSON', $valid['code'] === 200 && ($valid['json']['success'] ?? false) === true && strpos($valid['raw'], '<html') === false, 'HTTP ' . $valid['code']);

$counters = glob($rateDir . '/*.php');
$counter = '';
if (is_array($counters)) {
    usort($counters, function ($left, $right) {
        return filemtime($right) <=> filemtime($left);
    });
    $counter = $counters ? $counters[0] : '';
}
$contents = $counter !== '' ? (string) file_get_contents($counter) : '';
check(
    'Counter file is created without the bearer token',
    $counter !== '' && strpos($contents, 'hrms_att_') === false && strpos($contents, '<?php http_response_code(403); exit; ?>') === 0,
    $counter !== '' ? basename($counter) : 'missing'
);
$before = $contents;
$again = http('GET', $base . '/employees?' . $scope . '&page=1&limit=1', array_merge($json, array('Authorization: Bearer ' . $primary)));
$after = $counter !== '' ? (string) file_get_contents($counter) : '';
check('Counter file is updated', $again['code'] === 200 && $after !== $before && strpos($after, 'hrms_att_') === false, 'HTTP ' . $again['code']);

$public = 'http://127.0.0.1/files/attendance/_private/rate/' . rawurlencode(basename($counter));
$hidden = http('GET', $public, array('Accept: text/plain'));
check(
    'Apache does not serve the counter',
    $hidden['code'] === 403 && strpos($hidden['raw'], 'http_response_code') === false && !preg_match('/\n[0-9]+\s*$/', $hidden['raw']),
    'HTTP ' . $hidden['code']
);

$noHtaccess = array('code' => 0, 'raw' => '');
$server = proc_open(
    array(PHP_BINARY, '-S', '127.0.0.1:8871', '-t', dirname(__DIR__, 2)),
    array(1 => array('file', 'NUL', 'w'), 2 => array('file', 'NUL', 'w')),
    $pipes
);
if (is_resource($server)) {
    usleep(300000);
    $noHtaccess = http('GET', 'http://127.0.0.1:8871/files/attendance/_private/rate/' . rawurlencode(basename($counter)), array('Accept: text/plain'));
    proc_terminate($server);
    proc_close($server);
}
check(
    'Counter stays hidden when .htaccess is ignored',
    $noHtaccess['code'] === 403 && strpos($noHtaccess['raw'], 'http_response_code') === false && !preg_match('/^[0-9]+$/', trim($noHtaccess['raw'])),
    'HTTP ' . $noHtaccess['code']
);

$denied = http('POST', $base . '/punch', array_merge($json, array('Authorization: Bearer ' . $readOnly)), '{"brand_id":"BR26W3Z5V8AD","branch_id":"BH26NDX76FG5"}');
check('Read-only token is denied before a punch write', $denied['code'] === 403 && ($denied['json']['error_code'] ?? '') === 'PERMISSION_DENIED', 'HTTP ' . $denied['code']);

$allowed = 1;
$limited = false;
for ($i = 0; $i < 130 && !$limited; $i++) {
    $row = http('GET', $base . '/employees?' . $scope . '&page=1&limit=1', array_merge($json, array('Authorization: Bearer ' . $primary)));
    if ($row['code'] === 200) {
        $allowed++;
        continue;
    }
    $limited = $row['code'] === 429 && ($row['json']['error_code'] ?? '') === 'RATE_LIMITED';
    check('Normal limit returns 429 JSON instead of 503', $limited, 'HTTP ' . $row['code'] . ' after ' . $allowed . ' allowed');
    break;
}
if (!$limited) {
    check('Normal limit returns 429 JSON instead of 503', false, 'no 429 after ' . $allowed . ' allowed requests');
}

$blocked = $rateDir . '.blocked';
$renamed = false;
if (is_dir($rateDir)) {
    $renamed = @rename($rateDir, $blocked);
}
$planted = false;
if ($renamed) {
    $planted = @file_put_contents($rateDir, 'not-a-directory') !== false;
}
try {
    $closed = http('GET', $base . '/employees?' . $scope . '&page=1&limit=1', array_merge($json, array('Authorization: Bearer ' . $primary)));
    check(
        'Unwritable counter storage fails closed with 503 JSON',
        $planted && $closed['code'] === 503 && ($closed['json']['error_code'] ?? '') === 'RATE_LIMIT_UNAVAILABLE' && strpos($closed['raw'], '<html') === false,
        'HTTP ' . $closed['code']
    );
} finally {
    if ($planted && is_file($rateDir)) {
        @unlink($rateDir);
    }
    if ($renamed && is_dir($blocked) && !is_dir($rateDir)) {
        @rename($blocked, $rateDir);
    }
}

$restored = http('GET', $base . '/employees?' . $scope . '&page=1&limit=1', array_merge($json, array('Authorization: Bearer ' . $primary)));
$restoredOk = $restored['code'] === 200 || ($restored['code'] === 429 && ($restored['json']['error_code'] ?? '') === 'RATE_LIMITED');
check('Employee API returns JSON after counter storage is restored', $restoredOk && strpos($restored['raw'], '<html') === false, 'HTTP ' . $restored['code']);

$admin = http('GET', 'http://127.0.0.1/index.php/hrms/admin/attendance/employees', array('Accept: application/json', 'X-Requested-With: XMLHttpRequest'));
$device = http('GET', $base . '/device/employees', array('Accept: application/json'));
check('Admin and device APIs keep their own authentication', $admin['code'] === 401 && $device['code'] === 401, 'admin ' . $admin['code'] . ' device ' . $device['code']);

echo 'RESULT passed=' . $passed . ' failed=' . $failed . PHP_EOL;
exit($failed > 0 ? 1 : 0);
