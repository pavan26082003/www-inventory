<?php
/**
 * Prompt 6 — PMS V1 release acceptance regression suite.
 *
 * Locks in the two release blockers found and fixed during Prompt 6, and
 * renders every PMS page through the running web server with a real
 * authenticated session.
 *
 * Requires Apache and MySQL to be running.
 */

$BASE = 'http://localhost/index.php';
$ROOT = dirname(dirname(dirname(__DIR__)));

mysqli_report(MYSQLI_REPORT_OFF);
$sessDb = @new mysqli('127.0.0.1', 'root', 'mysql', 'factor_db2', 3306);
if ($sessDb->connect_errno) {
    fwrite(STDERR, 'session db unreachable: ' . $sessDb->connect_error . PHP_EOL);
    exit(2);
}
$sessDb->set_charset('utf8mb4');

$pass = 0; $fail = 0; $created = array();
function check(string $id, string $what, bool $ok, string $note = ''): void
{
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    printf("  %-6s %-13s %-54s %s\n", $ok ? 'PASS' : 'FAIL', $id, $what, $note !== '' ? '[' . $note . ']' : '');
}

function makeSession(mysqli $db, int $userId, string $email, int $brand, array &$created): string
{
    $alphabet = '0123456789abcdefghijklmnopqrstuv';
    $id = '';
    for ($i = 0; $i < 32; $i++) { $id .= $alphabet[random_int(0, 31)]; }
    $kv = array(
        '__ci_last_regenerate' => time(),
        'user_id' => (string) $userId,
        'type' => 'user',
        'hrms_external_user_id' => $userId,
        'hrms_appusername' => 'ReleaseAcceptance',
        'hrms_external_email' => $email,
        'hrms_brand_hint_id' => $brand,
    );
    // serialize() already ends each value with ';'.
    $payload = '';
    foreach ($kv as $k => $v) { $payload .= $k . '|' . serialize($v); }
    $ip = '127.0.0.1';
    $ts = time();
    $st = $db->prepare('INSERT INTO ci_sessions (id, ip_address, timestamp, data) VALUES (?,?,?,?)');
    $st->bind_param('ssis', $id, $ip, $ts, $payload);
    $st->execute();
    $st->close();
    $created[] = $id;
    return $id;
}

function req(string $url, ?string $session): array
{
    $headers = array('Accept: text/html,application/json');
    if ($session !== null) { $headers[] = 'Cookie: ci_session=' . $session; }
    $ctx = stream_context_create(array('http' => array(
        'method' => 'GET',
        'header' => implode("\r\n", $headers),
        'follow_location' => 0,
        'ignore_errors' => true,
        'timeout' => 30,
    )));
    $body = @file_get_contents($url, false, $ctx);
    $status = 0;
    foreach ($http_response_header ?? array() as $h) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $h, $m)) { $status = (int) $m[1]; }
    }
    return array('status' => $status, 'body' => $body === false ? '' : (string) $body);
}

// ===========================================================================
echo "=== P6-BLOCKER-01  scheduler worker survives absolute-path invocation ===\n";

$appConfig = file_get_contents($ROOT . '/app/Config/App.php');
check('P6-B01a', 'App config short-circuits base URL under CLI',
    strpos($appConfig, "PHP_SAPI === 'cli'") !== false && strpos($appConfig, 'APP_BASE_URL') !== false);

$cmdSrc = file_get_contents($ROOT . '/app/Commands/ProjectManagement/DispatchMessagingDue.php');
check('P6-B01b', 'worker validates its base URL before dispatching',
    strpos($cmdSrc, 'ensureUsableBaseUrl') !== false && strpos($cmdSrc, 'PROJECT_MANAGEMENT_BASE_URL') !== false);

// The failing shape: absolute path, foreign working directory - what cron does.
$sparkAbs = $ROOT . DIRECTORY_SEPARATOR . 'spark';
$prevCwd = getcwd();
chdir(sys_get_temp_dir());
exec('php "' . $sparkAbs . '" pms:messages-dispatch-due --limit=1 2>&1', $out, $rc);
chdir($prevCwd);
$joined = implode(' ', $out);
check('P6-B01c', 'absolute-path run from another cwd exits cleanly', $rc === 0,
    'exit=' . $rc . ' ' . substr(preg_replace('/\s+/', ' ', $joined), 0, 46));
check('P6-B01d', 'no memory exhaustion in the worker', stripos($joined, 'memory size') === false && stripos($joined, 'Fatal error') === false);
check('P6-B01e', 'worker still reports its counters', stripos($joined, 'Scheduled messages:') !== false && stripos($joined, 'Message reminders:') !== false);

// ===========================================================================
echo "\n=== P6-BLOCKER-02  non-public paths are not served over HTTP ===\n";

foreach (array('app', 'Databases', 'tests') as $dir) {
    $ht = $ROOT . '/' . $dir . '/.htaccess';
    $ok = is_file($ht) && preg_match('/Require all denied|Deny from all/i', (string) file_get_contents($ht));
    check('P6-B02a', $dir . '/.htaccess denies access', (bool) $ok);
}
$rootHt = $ROOT . '/.htaccess';
check('P6-B02b', 'root .htaccess denies .md and .log',
    is_file($rootHt) && preg_match('/FilesMatch.*\bmd\b.*\blog\b/i', (string) file_get_contents($rootHt)));

$exposed = array(
    '/Databases/Patches/PMS_Approved_Actual_Effort_Reconciliation_Patch.sql',
    '/Databases/',
    '/app/Config/ProjectManagement_Database.php',
    '/app/Models/ProjectManagement/ProjectManagementModel.php',
    '/tests/pms/release_acceptance/run_release_acceptance.php',
    '/PMS_UI_ERP_INTEGRATION_FINALIZATION_REPORT.md',
);
foreach ($exposed as $p) {
    $r = req('http://localhost' . $p, null);
    check('P6-B02c', 'not served: ' . substr($p, 0, 44), $r['status'] === 403, 'status=' . $r['status']);
}
foreach (array('/index.php/signin', '/ProjectManagementAssets/js/project-management.js', '/files/brand_logo/1775822053_happy-2.1.jpeg') as $p) {
    $r = req('http://localhost' . $p, null);
    check('P6-B02d', 'still served: ' . substr($p, 0, 44), $r['status'] === 200, 'status=' . $r['status']);
}

// ===========================================================================
echo "\n=== P6-SHELL  authenticated page rendering (Prompt 5 carryover) ===\n";

$admin = makeSession($sessDb, 177, 'prafulsshah@yahoo.com', 1, $created);

$pages = array(
    'dashboard', 'projects', 'my-project-work', 'board', 'people', 'teams',
    'messages', 'planning', 'calendar', 'timeline', 'milestones', 'meetings',
    'timesheets', 'documents', 'reports', 'settings', 'roles-permissions',
);
$errorMarkers = array('Fatal error', 'Parse error', 'Uncaught', 'ErrorException', 'Call to a member function', 'Undefined variable');

$rendered = 0;
foreach ($pages as $slug) {
    $r = req($BASE . '/project-management/page/' . $slug, $admin);
    $phpError = false;
    foreach ($errorMarkers as $mk) {
        if (stripos($r['body'], $mk) !== false) { $phpError = true; break; }
    }
    $ok = $r['status'] === 200 && !$phpError && strlen($r['body']) > 500;
    if ($ok) { $rendered++; }
    check('P6-SHELL-a', 'page renders: ' . $slug, $ok, 'status=' . $r['status'] . ' len=' . strlen($r['body']) . ($phpError ? ' PHP-ERROR' : ''));
}

// Shell chrome must be present on the full document.
$shell = req($BASE . '/project-management', $admin);
check('P6-SHELL-b', 'shell exposes sidebar navigation', stripos($shell['body'], 'data-pm-page') !== false, 'len=' . strlen($shell['body']));
// The bundle is delivered through the controller asset route, not a file path.
check('P6-SHELL-c', 'shell references the PMS asset route',
    (bool) preg_match('#project-management/assets/js#i', $shell['body']));
$bundle = req($BASE . '/project-management/assets/js', $admin);
check('P6-SHELL-e', 'asset route serves the JS bundle',
    $bundle['status'] === 200 && strlen($bundle['body']) > 100000 && stripos($bundle['body'], 'registerPageTeardown') !== false,
    'status=' . $bundle['status'] . ' len=' . strlen($bundle['body']));
$bundleCss = req($BASE . '/project-management/assets/css', $admin);
check('P6-SHELL-f', 'asset route serves the CSS bundle',
    $bundleCss['status'] === 200 && strlen($bundleCss['body']) > 50000,
    'status=' . $bundleCss['status'] . ' len=' . strlen($bundleCss['body']));
check('P6-SHELL-d', 'landing page is server-rendered, not a loading shell',
    substr_count(strtolower($shell['body']), 'loading&hellip;') + substr_count(strtolower($shell['body']), 'loading…') < 8,
    'loading markers=' . (substr_count(strtolower($shell['body']), 'loading') ));

// ===========================================================================
echo "\n=== P6-API  authenticated API surface ===\n";
$apis = array('dashboard/data', 'projects/data', 'people/data', 'reports/data', 'settings/data', 'roles-permissions/data', 'lookups', 'readiness');
foreach ($apis as $path) {
    $r = req($BASE . '/project-management/' . $path, $admin);
    $j = json_decode($r['body'], true);
    check('P6-API-a', 'returns JSON success: ' . $path, $r['status'] === 200 && is_array($j) && !empty($j['success']),
        'status=' . $r['status'] . ' ' . substr(preg_replace('/\s+/', ' ', $r['body']), 0, 34));
}

// ===========================================================================
echo "\n=== CLEANUP ===\n";
$deleted = 0;
foreach ($created as $id) {
    $st = $sessDb->prepare('DELETE FROM ci_sessions WHERE id=?');
    $st->bind_param('s', $id);
    $st->execute();
    $deleted += $st->affected_rows;
    $st->close();
}
check('CLEANUP', 'forged sessions removed', $deleted === count($created), "deleted=$deleted of " . count($created));

echo "\n" . str_repeat('=', 82) . "\n";
echo "PROMPT 6 RELEASE ACCEPTANCE   PASS: $pass   FAIL: $fail\n";
exit($fail > 0 ? 1 : 0);
