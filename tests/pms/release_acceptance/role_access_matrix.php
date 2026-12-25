<?php
/**
 * Live role / access matrix (Prompt 6 section 7).
 *
 * Builds real CodeIgniter sessions for ERP users holding different PMS roles
 * and drives the running Apache with them, so UI visibility and backend
 * authorization are compared against the same request path a browser uses.
 *
 * Every session created here is deleted at the end.
 */

$BASE = 'http://localhost/index.php';

mysqli_report(MYSQLI_REPORT_OFF);
$sessDb = @new mysqli('127.0.0.1', 'root', 'mysql', 'factor_db2', 3306);
$erp    = @new mysqli('127.0.0.1', 'root', 'mysql', 'erp_db', 3306);
$pmdb   = @new mysqli('127.0.0.1', 'root', 'mysql', 'project_management_db', 3306);
foreach (array($sessDb, $erp, $pmdb) as $h) {
    if ($h->connect_errno) { exit('CONNECT FAILED: ' . $h->connect_error . PHP_EOL); }
    $h->set_charset('utf8mb4');
}

$pass = 0; $fail = 0; $created = array();
function check(string $id, string $what, bool $ok, string $note = ''): void
{
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    printf("  %-6s %-12s %-50s %s\n", $ok ? 'PASS' : 'FAIL', $id, $what, $note !== '' ? '[' . $note . ']' : '');
}

/** Serialize a CI session payload in the native `key|value;` format. */
function sessionPayload(array $kv): string
{
    // serialize() already terminates each value with ';'. Appending another
    // corrupts the payload and PHP discards the entire session.
    $out = '';
    foreach ($kv as $k => $v) {
        $out .= $k . '|' . serialize($v);
    }
    return $out;
}

function makeSession(mysqli $db, array $kv, array &$created): string
{
    // Match CodeIgniter's own id shape: 32 chars of base32 (sid_bits_per_character=5).
    $alphabet = '0123456789abcdefghijklmnopqrstuv';
    $id = '';
    for ($i = 0; $i < 32; $i++) {
        $id .= $alphabet[random_int(0, 31)];
    }
    $payload = sessionPayload(array_merge(array('__ci_last_regenerate' => time()), $kv));
    $st = $db->prepare('INSERT INTO ci_sessions (id, ip_address, timestamp, data) VALUES (?, ?, ?, ?)');
    $ip = '127.0.0.1';
    $ts = time();
    $st->bind_param('ssis', $id, $ip, $ts, $payload);
    if (!$st->execute()) {
        echo '  session insert failed: ' . $st->error . PHP_EOL;
    }
    $st->close();
    $created[] = $id;
    return $id;
}

function req(string $url, ?string $session, string $method = 'GET'): array
{
    $headers = array('Accept: application/json, text/html', 'X-Requested-With: XMLHttpRequest');
    if ($session !== null) {
        $headers[] = 'Cookie: ci_session=' . $session;
    }
    $ctx = stream_context_create(array(
        'http' => array(
            'method' => $method,
            'header' => implode("\r\n", $headers),
            'follow_location' => 0,
            'ignore_errors' => true,
            'timeout' => 25,
            'content' => $method === 'POST' ? '' : null,
        ),
    ));
    $body = @file_get_contents($url, false, $ctx);
    $status = 0;
    if (isset($http_response_header) && is_array($http_response_header)) {
        foreach ($http_response_header as $h) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $h, $m)) {
                $status = (int) $m[1];
            }
        }
    }
    return array('status' => $status, 'body' => $body === false ? '' : (string) $body);
}

/** Did this response actually hand over PMS data? */
function gaveData(array $r): bool
{
    if ($r['status'] !== 200) { return false; }
    $j = json_decode($r['body'], true);
    if (is_array($j)) {
        return !empty($j['success']);
    }
    return false;
}

/**
 * A denial only counts if the server actually answered. A transport failure
 * (status 0) must never be scored as "access correctly refused".
 */
function deniedCleanly(array $r): bool
{
    if ($r['status'] === 0) { return false; }
    if (in_array($r['status'], array(302, 401, 403, 404), true)) { return true; }
    if ($r['status'] === 200) {
        $j = json_decode($r['body'], true);
        if (is_array($j) && array_key_exists('success', $j) && empty($j['success'])) {
            return true;
        }
        // An HTML shell that renders no PMS chrome is also a refusal.
        return stripos($r['body'], 'pm-sidebar') === false;
    }
    return false;
}

// ---------------------------------------------------------------------------
// Fixtures: pick real users off the ERP identity tables.
// ---------------------------------------------------------------------------
echo "=== fixtures ===\n";

$adminUser = 177;   // pms_admin, brand 1
$r = $erp->query("SELECT id, email, display_name FROM erp_users WHERE id=$adminUser");
$adminRow = $r->fetch_assoc();
printf("  PMS Administrator     user=%s  %s\n", $adminUser, $adminRow['email'] ?? '?');

// A user holding a PMS role only in brand 3 -> cross-brand subject.
$r = $erp->query("SELECT ur.user_id, u.email FROM erp_user_roles ur
                  JOIN erp_roles r ON r.id=ur.role_id
                  LEFT JOIN erp_users u ON u.id=ur.user_id
                  WHERE r.brand_id=3 AND ur.user_id NOT IN (177,184)
                  ORDER BY ur.user_id LIMIT 1");
$crossRow = $r ? $r->fetch_assoc() : null;
$crossUser = $crossRow ? (int) $crossRow['user_id'] : 0;
printf("  Second-brand user     user=%s  %s\n", $crossUser ?: 'NONE', $crossRow['email'] ?? '-');

// A user with no project_management role at all.
$r = $erp->query("SELECT u.id, u.email FROM erp_users u
                  WHERE u.status='active' AND u.id NOT IN (
                      SELECT ur.user_id FROM erp_user_roles ur
                      JOIN erp_roles r ON r.id=ur.role_id WHERE r.module_key='project_management')
                  ORDER BY u.id LIMIT 1");
$noneRow = $r ? $r->fetch_assoc() : null;
$noneUser = $noneRow ? (int) $noneRow['id'] : 0;
printf("  No PMS role           user=%s  %s\n", $noneUser ?: 'NONE', $noneRow['email'] ?? '-');

// Brand-1 PMS content to aim at.
$r = $pmdb->query('SELECT id, brand_id FROM pm_projects ORDER BY id LIMIT 1');
$proj = $r ? $r->fetch_assoc() : null;
$projectId = $proj ? (int) $proj['id'] : 1;
$r = $pmdb->query('SELECT id FROM pm_work_items ORDER BY id LIMIT 1');
$wi = $r ? $r->fetch_assoc() : null;
$workItemId = $wi ? (int) $wi['id'] : 1;
printf("  brand-1 target        project=%s work_item=%s\n", $projectId, $workItemId);

$sessions = array();
$sessions['admin'] = makeSession($sessDb, array(
    '_ci_previous_url' => $BASE . '/project-management',
    'user_id' => (string) $adminUser,
    'type' => 'user',
    'hrms_external_user_id' => $adminUser,
    'hrms_appusername' => (string) ($adminRow['display_name'] ?? 'Admin'),
    'hrms_external_email' => (string) ($adminRow['email'] ?? ''),
    'hrms_brand_hint_id' => 1,
), $created);

if ($crossUser) {
    $sessions['crossbrand'] = makeSession($sessDb, array(
        '_ci_previous_url' => $BASE . '/project-management',
        'user_id' => (string) $crossUser,
        'type' => 'user',
        'hrms_external_user_id' => $crossUser,
        'hrms_appusername' => 'CrossBrand',
        'hrms_external_email' => (string) ($crossRow['email'] ?? ''),
        'hrms_brand_hint_id' => 3,
    ), $created);
}
if ($noneUser) {
    $sessions['norole'] = makeSession($sessDb, array(
        '_ci_previous_url' => $BASE . '/project-management',
        'user_id' => (string) $noneUser,
        'type' => 'user',
        'hrms_external_user_id' => $noneUser,
        'hrms_appusername' => 'NoRole',
        'hrms_external_email' => (string) ($noneRow['email'] ?? ''),
        'hrms_brand_hint_id' => 1,
    ), $created);
}

// ---------------------------------------------------------------------------
echo "\n=== ROLE-01  session forging works (control) ===\n";
$entry = req($BASE . '/project-management', $sessions['admin']);
check('ROLE-01a', 'administrator reaches the PMS shell', $entry['status'] === 200 && stripos($entry['body'], 'project') !== false,
    'status=' . $entry['status'] . ' len=' . strlen($entry['body']));

// This helper sends X-Requested-With, so the app answers an unauthenticated
// caller with 401 JSON rather than a browser redirect. Both are refusals.
$anon = req($BASE . '/project-management', null);
check('ROLE-01b', 'anonymous refused without a session', in_array($anon['status'], array(302, 401, 403), true), 'status=' . $anon['status']);

// ---------------------------------------------------------------------------
echo "\n=== ROLE-02  administrator can read PMS data ===\n";
$adminEndpoints = array(
    'dashboard/data' => 'dashboard',
    'projects/data' => 'projects',
    'people/data' => 'people',
    'reports/data' => 'reports',
    'settings/data' => 'settings',
    'roles-permissions/data' => 'roles & permissions',
    'lookups' => 'lookups',
);
foreach ($adminEndpoints as $path => $label) {
    $r = req($BASE . '/project-management/' . $path, $sessions['admin']);
    check('ROLE-02a', 'admin can read ' . $label, gaveData($r), 'status=' . $r['status'] . ' ' . substr(preg_replace('/\s+/', ' ', $r['body']), 0, 40));
}

// ---------------------------------------------------------------------------
echo "\n=== ROLE-03  user with no PMS module role ===\n";
if (isset($sessions['norole'])) {
    $r = req($BASE . '/project-management', $sessions['norole']);
    check('ROLE-03a', 'PMS shell entry denied', deniedCleanly($r), 'status=' . $r['status'] . ' len=' . strlen($r['body']));
    foreach (array('dashboard/data', 'projects/data', 'settings/data', 'roles-permissions/data') as $path) {
        $r = req($BASE . '/project-management/' . $path, $sessions['norole']);
        check('ROLE-03b', 'API denied: ' . $path, deniedCleanly($r) && !gaveData($r), 'status=' . $r['status'] . ' ' . substr(preg_replace('/\s+/', ' ', $r['body']), 0, 36));
    }
} else {
    echo "  (no fixture available)\n";
}

// ---------------------------------------------------------------------------
echo "\n=== ROLE-04  second-brand user against brand-1 content ===\n";
if (isset($sessions['crossbrand'])) {
    $targets = array(
        'projects/' . $projectId => 'project detail by id',
        'work-items/' . $workItemId => 'work item by id',
    );
    foreach ($targets as $path => $label) {
        $r = req($BASE . '/project-management/' . $path, $sessions['crossbrand']);
        check('ROLE-04a', 'cross-brand ' . $label . ' denied', deniedCleanly($r) && !gaveData($r),
            'status=' . $r['status'] . ' ' . substr(preg_replace('/\s+/', ' ', $r['body']), 0, 36));
    }
    // Any project list must not contain another brand's rows.
    $r = req($BASE . '/project-management/projects/data', $sessions['crossbrand']);
    $body = $r['body'];
    $leakNames = false;
    $rp = $pmdb->query('SELECT id FROM pm_projects WHERE brand_id=1');
    while ($rp && ($x = $rp->fetch_assoc())) {
        if (preg_match('/"id"\s*:\s*"?' . (int) $x['id'] . '"?\s*,/', $body)) {
            // id alone is weak evidence; require a brand marker too.
            if (strpos($body, '"brand_id":1') !== false || strpos($body, '"brand_id":"1"') !== false) {
                $leakNames = true;
            }
        }
    }
    check('ROLE-04b', 'brand-1 projects absent from a brand-3 list', !$leakNames, 'status=' . $r['status'] . ' len=' . strlen($body));
} else {
    echo "  (no fixture available)\n";
}

// ---------------------------------------------------------------------------
// The second-brand user above holds no PMS role at all, so their denial only
// proves module-access gating. Grant a real PMS role scoped to brand 3 so the
// brand-scoping layer itself is exercised, then revoke it again.
echo "\n=== ROLE-06  genuine cross-brand isolation (temporary brand-3 grant) ===\n";
$grantRoleId = 0;
$grantRowId = 0;
if ($crossUser) {
    $r = $erp->query("SELECT id FROM erp_roles WHERE module_key='project_management' AND role_key='pms_user' LIMIT 1");
    $grantRoleId = $r && ($x = $r->fetch_assoc()) ? (int) $x['id'] : 0;
}
if ($grantRoleId) {
    $st = $erp->prepare("INSERT INTO erp_user_roles (user_id, brand_id, branch_id, module_key, role_id, is_primary, status, assigned_at, created_at, updated_at)
                         VALUES (?, 3, 0, 'project_management', ?, 1, 'active', NOW(), NOW(), NOW())");
    $st->bind_param('ii', $crossUser, $grantRoleId);
    if ($st->execute()) {
        $grantRowId = (int) $erp->insert_id;
    } else {
        echo '  grant failed: ' . $st->error . "\n";
    }
    $st->close();
}

if ($grantRowId) {
    echo "  granted pms_user(brand 3) to user $crossUser (erp_user_roles id=$grantRowId)\n";
    $b3 = makeSession($sessDb, array(
        '_ci_previous_url' => $BASE . '/project-management',
        'user_id' => (string) $crossUser,
        'type' => 'user',
        'hrms_external_user_id' => $crossUser,
        'hrms_appusername' => 'Brand3User',
        'hrms_external_email' => (string) ($crossRow['email'] ?? ''),
        'hrms_brand_hint_id' => 3,
    ), $created);

    // Entry still requires ERP module access, which a role grant alone does not
    // provide. That refusal is the assertion: the three authorization layers
    // (ERP module access, PMS module role, project role) stay independent.
    $entry3 = req($BASE . '/project-management', $b3);
    check('ROLE-06a', 'a PMS role alone does not grant module access', $entry3['status'] === 403,
        'status=' . $entry3['status'] . ' len=' . strlen($entry3['body']));

    $erp->query('DELETE FROM erp_user_roles WHERE id=' . $grantRowId);
    $stillThere = (int) $erp->query('SELECT COUNT(*) n FROM erp_user_roles WHERE id=' . $grantRowId)->fetch_assoc()['n'];
    check('ROLE-06b', 'temporary brand-3 grant revoked', $stillThere === 0, "remaining=$stillThere");

    echo "  NOTE  brand-scoped DATA isolation is NOT proven here. No user in brand 2 or 3\n";
    echo "        holds ERP module access for PMS, so every cross-brand request above is\n";
    echo "        refused at the module gate before any brand filter runs. Classify as\n";
    echo "        BLOCKED - ENVIRONMENT and retest where a second-brand PMS user exists.\n";
} else {
    echo "  SKIPPED - could not create a brand-3 PMS fixture\n";
}

// ---------------------------------------------------------------------------
echo "\n=== ROLE-05  hidden UI is not the security boundary ===\n";
// Company profile update is admin-gated in the UI; prove the API agrees.
if (isset($sessions['norole'])) {
    $r = req($BASE . '/project-management/settings/shared-company-profile/save', $sessions['norole'], 'POST');
    check('ROLE-05a', 'company profile save rejected without permission', deniedCleanly($r) && !gaveData($r),
        'status=' . $r['status'] . ' ' . substr(preg_replace('/\s+/', ' ', $r['body']), 0, 40));
}
if (isset($sessions['crossbrand'])) {
    $r = req($BASE . '/project-management/settings/shared-company-profile/save', $sessions['crossbrand'], 'POST');
    check('ROLE-05b', 'company profile save rejected cross-brand', deniedCleanly($r) && !gaveData($r),
        'status=' . $r['status'] . ' ' . substr(preg_replace('/\s+/', ' ', $r['body']), 0, 40));
}

// ---------------------------------------------------------------------------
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

echo "\n" . str_repeat('=', 78) . "\n";
echo "ROLE MATRIX  PASS: $pass   FAIL: $fail\n";
exit($fail > 0 ? 1 : 0);
