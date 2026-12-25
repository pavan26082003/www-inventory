<?php
declare(strict_types=1);

/**
 * Checks protected image URLs on the external employee responses.
 * Does not enroll, revoke, or punch, and does not print the token.
 */

$root = dirname(__DIR__, 2);
if (!defined('FCPATH')) {
    define('FCPATH', $root . DIRECTORY_SEPARATOR);
}
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

$base = 'http://127.0.0.1/index.php';
$passed = 0;
$failed = 0;

function http(string $method, string $url, array $headers = array()): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 40,
    ));
    if (strpos($url, '/api/v1/hrms/attendance/') !== false && strpos($url, '/device/') === false && strpos($url, 'brand_id=') === false) {
        $url = $url . (strpos($url, '?') === false ? '?' : '&') . 'brand_id=BR26W3Z5V8AD&branch_id=BH26NDX76FG5';
        curl_setopt($ch, CURLOPT_URL, $url);
    }
    $started = microtime(true);
    $raw = curl_exec($ch);
    $elapsed = (int) round((microtime(true) - $started) * 1000);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $type = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    curl_close($ch);
    $json = json_decode((string) $raw, true);
    return array('code' => $code, 'type' => $type, 'ms' => $elapsed, 'json' => is_array($json) ? $json : array(), 'raw' => (string) $raw);
}

function check(string $label, bool $ok, string $evidence = ''): void
{
    global $passed, $failed;
    echo ($ok ? 'PASS' : 'FAIL') . ' ' . $label . ($evidence !== '' ? ' - ' . $evidence : '') . PHP_EOL;
    $ok ? $passed++ : $failed++;
}

function token(string $label): string
{
    $current = '';
    foreach (file(WRITEPATH . 'attendance-external-api/tokens.local.txt') as $line) {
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

function headersFor(string $token): array
{
    return array('Accept: application/json', 'Authorization: Bearer ' . $token);
}

$primary = token('primary');
$readOnly = token('read_only');
if ($primary === '' || $readOnly === '') {
    fwrite(STDERR, "Local token file is missing expected labels.\n");
    exit(1);
}

$list = http('GET', $base . '/api/v1/hrms/attendance/employees?employee_id=3302', headersFor($primary));
$employee = $list['json']['data']['employees'][0] ?? array();
$images = (array) ($employee['face']['images'] ?? array());
$indexes = array();
$urls = array();
$clean = true;
foreach ($images as $image) {
    $indexes[] = (int) ($image['sample_index'] ?? 0);
    $url = (string) ($image['url'] ?? '');
    $urls[] = $url;
    if (strpos($url, 'http://localhost/index.php/api/v1/hrms/attendance/employees/3302/face-images/') !== 0
        || strpos($url, 'brand_id=BR26W3Z5V8AD') === false
        || strpos($url, 'branch_id=BH26NDX76FG5') === false
        || strpos($url, 'token') !== false) {
        $clean = false;
    }
    foreach (array('relative_path', 'descriptor', 'protected_url') as $forbidden) {
        if (array_key_exists($forbidden, (array) $image)) {
            $clean = false;
        }
    }
}
sort($indexes);
check(
    'Primary list includes 3302 face image URLs',
    $list['code'] === 200 && (int) ($employee['hrms_employee_id'] ?? 0) === 3302 && $indexes === array(1) && (int) ($images[0]['width'] ?? 0) === 1280 && (int) ($images[0]['height'] ?? 0) === 720 && $clean,
    'HTTP ' . $list['code'] . ' urls=' . count($urls)
);

$jpegOk = true;
$sizes = array();
foreach ($urls as $url) {
    $image = http('GET', $url, array('Accept: image/jpeg', 'Authorization: Bearer ' . $primary));
    $sizes[] = $image['code'] . '/' . strlen($image['raw']);
    if ($image['code'] !== 200 || substr($image['raw'], 0, 3) !== "\xFF\xD8\xFF" || strpos($image['type'], 'image/jpeg') === false || strpos($image['raw'], '<html') !== false) {
        $jpegOk = false;
    }
}
check('Listed face URL returns one JPEG', $jpegOk && count($urls) === 1, implode(' ', $sizes));

$single = http('GET', $base . '/api/v1/hrms/attendance/employees/3302', headersFor($primary));
$singleImages = (array) ($single['json']['data']['face']['images'] ?? array());
$singleUrls = array();
foreach ($singleImages as $image) {
    $singleUrls[] = (string) ($image['url'] ?? '');
}
sort($urls);
sort($singleUrls);
check('Single employee uses the same face URLs', $single['code'] === 200 && $singleUrls === $urls && ($single['json']['data']['face']['status'] ?? '') !== '', 'HTTP ' . $single['code']);

$read = http('GET', $base . '/api/v1/hrms/attendance/employees?employee_id=3302', headersFor($readOnly));
$readRaw = json_encode($read['json']['data']['employees'][0] ?? array());
check(
    'Read-only response omits image URLs',
    $read['code'] === 200
        && !empty($read['json']['data']['employees'][0]['face_enrolled'])
        && ($read['json']['data']['employees'][0]['face']['images'] ?? null) === array()
        && strpos((string) $readRaw, 'face-images/') === false
        && strpos((string) $readRaw, '/photo') === false
        && !isset($read['json']['data']['employees'][0]['photo']['url']),
    'HTTP ' . $read['code']
);

$directory = http('GET', $base . '/api/v1/hrms/attendance/employees?limit=50', headersFor($primary));
$unenrolledSeen = 0;
$enrolledMissingImages = 0;
$photoUrls = 0;
$photoRuleOk = true;
foreach ((array) ($directory['json']['data']['employees'] ?? array()) as $row) {
    $enrolled = !empty($row['face_enrolled']);
    $rowImages = (array) ($row['face']['images'] ?? array());
    if (!$enrolled) {
        $unenrolledSeen++;
        if ($rowImages !== array()) {
            $photoRuleOk = false;
        }
    } elseif ($rowImages === array() && (int) ($row['face']['sample_count'] ?? 0) > 0) {
        $enrolledMissingImages++;
    }
    $available = !empty($row['photo']['available']);
    $photoUrl = (string) ($row['photo']['url'] ?? '');
    if ($available && $photoUrl === '') {
        $photoRuleOk = false;
    }
    if (!$available && $photoUrl !== '') {
        $photoRuleOk = false;
    }
    if ($photoUrl !== '') {
        $photoUrls++;
        if (strpos($photoUrl, '/photo?') === false || strpos($photoUrl, 'brand_id=') === false) {
            $photoRuleOk = false;
        }
    }
}
$readDirectory = http('GET', $base . '/api/v1/hrms/attendance/employees?limit=50', headersFor($readOnly));
foreach ((array) ($readDirectory['json']['data']['employees'] ?? array()) as $row) {
    if (!empty($row['photo']['url']) || !empty($row['face']['images'])) {
        $photoRuleOk = false;
    }
}
check('Unenrolled employees have no face image URLs', $unenrolledSeen > 0 && $enrolledMissingImages === 0, 'unenrolled=' . $unenrolledSeen . ' enrolled-without-samples=' . $enrolledMissingImages);
check('Profile URL follows photo availability and permission', $photoRuleOk, 'photo_urls=' . $photoUrls);
check('Fifty-employee list stays one request', $directory['code'] === 200 && count((array) ($directory['json']['data']['employees'] ?? array())) === 50 && $directory['ms'] < 5000, $directory['ms'] . 'ms employees=' . count((array) ($directory['json']['data']['employees'] ?? array())));

$spoof = http('GET', $base . '/api/v1/hrms/attendance/employees?employee_id=3302', array(
    'Accept: application/json',
    'Authorization: Bearer ' . $primary,
    'Host: evil.example',
));
check(
    'Untrusted Host is rejected before any image URL is returned',
    $spoof['code'] === 403 && ($spoof['json']['error_code'] ?? '') === 'HTTPS_REQUIRED' && strpos($spoof['raw'], 'evil.example') === false,
    'HTTP ' . $spoof['code'] . ' ' . ($spoof['json']['error_code'] ?? '')
);

$missing = http('GET', $base . '/api/v1/hrms/attendance/employees?employee_id=3302');
check('Missing token remains 401 JSON', $missing['code'] === 401 && ($missing['json']['error_code'] ?? '') === 'MISSING_API_TOKEN', 'HTTP ' . $missing['code']);
$foreign = http('GET', $base . '/api/v1/hrms/attendance/employees?employee_id=3302&brand_id=BRWRONG00001&branch_id=BH26NDX76FG5', headersFor($primary));
check('Foreign brand returns no employees from the other company', $foreign['code'] === 200 && (int) ($foreign['json']['data']['total'] ?? -1) === 0, 'HTTP ' . $foreign['code'] . ' total=' . (int) ($foreign['json']['data']['total'] ?? -1));

echo 'RESULT passed=' . $passed . ' failed=' . $failed . PHP_EOL;
exit($failed > 0 ? 1 : 0);
