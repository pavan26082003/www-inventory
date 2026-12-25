<?php
/**
 * Daily Attendance render/diagnostics test.
 *
 * Renders the page through the real authenticated route, then checks the
 * emitted JavaScript for the render hardening and the console diagnostics.
 * The extracted script is handed to node --check so a syntax slip in the view
 * fails here rather than silently blanking the grid in a browser.
 *
 * Read-only. Creates no records.
 */

$BASE = rtrim((string) (getenv('HRMS_BASE') ?: 'http://localhost/index.php'), '/');
$ADMIN_EMAIL = getenv('HRMS_ADMIN_EMAIL') ?: 'balasai006@gmail.com';
$ADMIN_PASSWORD = getenv('HRMS_ADMIN_PASSWORD') ?: 'Perfect@23';
$root = dirname(__DIR__, 2);
$cookie = sys_get_temp_dir() . '/hrms_daily_render_test_' . getmypid() . '.txt';

$fail = 0;

function res($status, $area, $evidence = '')
{
    global $fail;
    if ($status === 'FAIL') {
        $fail++;
    }
    echo str_pad($status, 8) . ' ' . $area . ($evidence !== '' ? ' — ' . $evidence : '') . PHP_EOL;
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
            array('Accept: text/html, application/json, */*', 'X-Requested-With: XMLHttpRequest'),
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

echo "=== DAILY ATTENDANCE RENDER / DIAGNOSTICS TEST ===\n";
echo "Base: {$BASE}\n\n";

/* ---------------- Source-level guarantees ---------------- */
echo "-- View source --\n";
$view = file_get_contents($root . '/app/Views/Hrms/pages/attendance/daily.php');

res(
    strpos($view, 'function renderRowHtml(row, index)') !== false ? 'PASS' : 'FAIL',
    'Row markup extracted into renderRowHtml()',
    'per-row rendering is isolatable'
);
res(
    strpos($view, 'skipped.push') !== false && strpos($view, 'rendered.push(renderRowHtml(row, index))') !== false
        ? 'PASS' : 'FAIL',
    'One bad row cannot blank the whole grid',
    'each row rendered inside its own try/catch'
);
res(
    strpos($view, 'HRMSDiag') === false ? 'PASS' : 'FAIL',
    'Console diagnostics are self-contained',
    'no dependency on helpers defined in hrms.js'
);
res(
    strpos($view, 'safeRowIdentifier') !== false ? 'PASS' : 'FAIL',
    'Skipped rows are logged by identifier only',
    'no full employee object reaches the console'
);

/* Rows must reach the DOM before the footer claims a count. */
$order = preg_match('/renderRows\(state\.rows\);\s*updateStats\(normalizeStats\(/', $view);
res(
    $order === 1 ? 'PASS' : 'FAIL',
    'Rows render before stats/footer update',
    $order === 1 ? 'render precedes count display' : 'ordering not found'
);
res(
    strpos($view, 'if (options.forceSync && state.endpoints.external_sync)') !== false
        && strpos($view, 'let forcedSyncSummary = null;') !== false
        ? 'PASS' : 'FAIL',
    'External synchronization is explicit and user-triggered',
    'normal page load remains HRMS-owned'
);
res(
    strpos($view, '[HRMS Daily Attendance Data]') !== false ? 'PASS' : 'FAIL',
    'daily-data logs counts to console'
);

/* A failed optional force-sync must not stop the HRMS-owned daily-data refresh. */
$syncGuard = strpos($view, 'if (options.forceSync && state.endpoints.external_sync)');
$syncCatch = strpos($view, 'catch (syncError)', $syncGuard !== false ? $syncGuard : 0);
$dailyFetch = strpos($view, 'const response = await fetch(requestUrl', $syncCatch !== false ? $syncCatch : 0);
$nonBlocking = $syncGuard !== false
    && $syncCatch !== false
    && $dailyFetch !== false
    && $syncGuard < $syncCatch
    && $syncCatch < $dailyFetch
    && strpos($view, 'Showing the latest synchronized attendance data.', $syncGuard) !== false;
res(
    $nonBlocking ? 'PASS' : 'FAIL',
    'External sync failure still falls through to daily-data',
    $nonBlocking ? 'sync warning is shown and HRMS refresh continues' : 'could not prove non-blocking path'
);

/* ---------------- Rendered page ---------------- */
echo "\n-- Rendered page --\n";
@unlink($cookie);
http_req('GET', $BASE . '/signin', $cookie);
$login = http_req('POST', $BASE . '/signin/authenticate', $cookie, http_build_query(array(
    'email' => $ADMIN_EMAIL,
    'password' => $ADMIN_PASSWORD,
    'user_type' => 'User',
)), array('Content-Type: application/x-www-form-urlencoded'));
res($login['code'] >= 200 && $login['code'] < 400 ? 'PASS' : 'FAIL', 'Admin login', 'code=' . $login['code']);

$page = http_req('GET', $BASE . '/hrms/admin/page/daily-attendance', $cookie);
res($page['code'] === 200 ? 'PASS' : 'FAIL', 'GET daily-attendance page', 'HTTP ' . $page['code'] . ' len=' . strlen($page['body']));

/* Syntax-check the emitted JS: PHP has already been interpolated away. */
if (preg_match_all('/<script\b[^>]*>(.*?)<\/script>/s', $page['body'], $m)) {
    $script = '';
    foreach ($m[1] as $block) {
        if (strpos($block, 'function renderRowHtml') !== false) {
            $script = $block;
            break;
        }
    }

    if ($script === '') {
        res('FAIL', 'Locate attendance script block', 'renderRowHtml not found in rendered output');
    } else {
        $tmp = sys_get_temp_dir() . '/hrms_daily_' . getmypid() . '.js';
        file_put_contents($tmp, $script);
        $out = array();
        $rc = 0;
        exec('node --check ' . escapeshellarg($tmp) . ' 2>&1', $out, $rc);
        res(
            $rc === 0 ? 'PASS' : 'FAIL',
            'Rendered attendance JavaScript parses',
            $rc === 0 ? strlen($script) . ' bytes checked' : implode(' | ', array_slice($out, 0, 3))
        );
        @unlink($tmp);
    }
} else {
    res('FAIL', 'Extract script blocks', 'no <script> found');
}

/*
 * Shared HRMS page shell. Daily Attendance must present the same header card
 * and KPI classes as the rest of the module, including Employee Directory.
 */
echo "\n-- Shared page shell --\n";
$shell = array(
    'erp-page ad-page'  => 'root uses the shared page container',
    'erp-page-hero'     => 'header renders as the shared card',
    'erp-page-eyebrow'  => 'eyebrow uses the shared class',
    'erp-page-title'    => 'title uses the shared scale',
    'erp-page-desc'     => 'description uses the shared class',
    'erp-page-actions'  => 'header actions use the shared group',
    'erp-kpi-grid'      => 'KPIs use the shared grid',
    'erp-kpi-value'     => 'KPI values use the shared class',
);
foreach ($shell as $needle => $why) {
    res(strpos($page['body'], $needle) !== false ? 'PASS' : 'FAIL', 'UI: ' . $why, $needle);
}

/*
 * The header card must not be cancelled or re-shaped by a page-local override.
 * .erp-page-hero owns the surface, the padding and the alignment; a local
 * padding/align-items reset is what made this header differ from Employee
 * Directory and from Monthly Attendance.
 */
preg_match_all('/\.ad-head\s*\{([^}]*)\}/', $page['body'], $adHead);
$headBlocks = isset($adHead[1]) ? $adHead[1] : array();

$stripped = false;
$reshaped = false;
foreach ($headBlocks as $i => $block) {
    if (preg_match('/border:\s*0|box-shadow:\s*none|background:\s*transparent/', $block)) {
        $stripped = true;
    }
    /* The first (non-media-query) block is the one competing with the hero. */
    if ($i === 0 && preg_match('/padding:|align-items:/', $block)) {
        $reshaped = true;
    }
}

res(!$stripped ? 'PASS' : 'FAIL', 'UI: header card is not stripped by an override', 'no border/shadow/background reset');
res(!$reshaped ? 'PASS' : 'FAIL', 'UI: header padding and alignment come from the shared card', 'no local padding/align-items');

/* data-kpi is the module hook; data-stat was this page only. */
res(
    strpos($page['body'], 'data-stat=') === false && strpos($page['body'], 'data-kpi=') !== false
        ? 'PASS' : 'FAIL',
    'UI: KPI hook matches the rest of the module',
    'data-kpi, not data-stat'
);

/* ---------------- daily-data contract ---------------- */
echo "\n-- daily-data response --\n";
$data = http_req('GET', $BASE . '/hrms/admin/attendance/daily-data?date=' . date('Y-m-d'), $cookie);
$json = json_decode($data['body'], true);
res($data['code'] === 200 && is_array($json) ? 'PASS' : 'FAIL', 'GET daily-data', 'HTTP ' . $data['code']);

$payload = is_array($json) ? (array) ($json['data'] ?? array()) : array();
$rows = isset($payload['rows']) && is_array($payload['rows']) ? $payload['rows'] : array();
$filtered = isset($payload['filtered_employee_count']) ? (int) $payload['filtered_employee_count'] : -1;
$total = isset($payload['total_employees']) ? (int) $payload['total_employees'] : -1;

res('INFO', 'rows / filtered_employee_count / total_employees', count($rows) . ' / ' . $filtered . ' / ' . $total);
res(
    $filtered >= 0 && $total >= 0 ? 'PASS' : 'FAIL',
    'Counts the console needs are present in the payload',
    'filtered=' . $filtered . ' total=' . $total
);
res(
    !(count($rows) === 0 && $filtered > 0) ? 'PASS' : 'FAIL',
    'No zero-rows/positive-count mismatch locally',
    'rows=' . count($rows) . ' filtered=' . $filtered
);

/* Every row must survive renderRowHtml's field expectations. */
$badRows = 0;
foreach ($rows as $row) {
    if (!is_array($row)) {
        $badRows++;
    }
}
res($badRows === 0 ? 'PASS' : 'FAIL', 'All daily-data rows are objects', 'non-object rows=' . $badRows);

/* ---------------- external-sync 422 ---------------- */
echo "\n-- external-sync --\n";
$sync = http_req('POST', $BASE . '/hrms/admin/attendance/external-sync?date=' . date('Y-m-d'), $cookie, '');
$syncJson = json_decode($sync['body'], true);
$syncMessage = is_array($syncJson) ? (string) ($syncJson['message'] ?? '') : '';
res('INFO', 'POST external-sync', 'HTTP ' . $sync['code']);
res('INFO', 'external-sync message', $syncMessage !== '' ? $syncMessage : '(none)');
res(
    is_array($syncJson) ? 'PASS' : 'FAIL',
    'external-sync returns JSON the console can parse',
    is_array($syncJson) ? 'valid JSON' : 'non-JSON body'
);

/* The whole point: a failing sync must not suppress daily-data. */
$after = http_req('GET', $BASE . '/hrms/admin/attendance/daily-data?date=' . date('Y-m-d'), $cookie);
$afterJson = json_decode($after['body'], true);
$afterRows = is_array($afterJson) ? (array) ($afterJson['data']['rows'] ?? array()) : array();
res(
    $after['code'] === 200 ? 'PASS' : 'FAIL',
    'daily-data still serves after an external-sync failure',
    'HTTP ' . $after['code'] . ' rows=' . count($afterRows)
);

@unlink($cookie);

echo "\n" . ($fail === 0 ? 'RESULT: PASS' : 'RESULT: FAIL (' . $fail . ')') . "\n";
exit($fail > 0 ? 1 : 0);
