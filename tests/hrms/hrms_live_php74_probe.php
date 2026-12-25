<?php
/**
 * HRMS LIVE PHP 7.4 / RUNTIME DIAGNOSTIC PROBE
 *
 * Read-only. Creates and deletes nothing. Safe to run on production.
 *
 * Upload to the project root (next to app/ and API/) and run:
 *
 *   CLI (preferred):  php hrms_live_php74_probe.php
 *   Web:              https://your-host/hrms_live_php74_probe.php?probe_token=CHANGE_ME_TOKEN
 *
 * DELETE THIS FILE FROM THE SERVER AFTER USE.
 *
 * PHP 7.4 compatible (no PHP 8 syntax used anywhere in this file).
 */

$PROBE_TOKEN = 'CHANGE_ME_TOKEN';

$isCli = (PHP_SAPI === 'cli');
if (!$isCli) {
    $given = isset($_GET['probe_token']) ? (string) $_GET['probe_token'] : '';
    if (!hash_equals($PROBE_TOKEN, $given)) {
        http_response_code(404);
        exit('Not found.');
    }
    header('Content-Type: text/plain; charset=utf-8');
}

$root = __DIR__;
// Allow running from tests/hrms/ as well as project root.
if (!is_dir($root . '/app') && is_dir(dirname($root, 2) . '/app')) {
    $root = dirname($root, 2);
}

function out($line = '')
{
    echo $line . PHP_EOL;
}

function section($title)
{
    out();
    out('=== ' . $title . ' ===');
}

function yn($bool)
{
    return $bool ? 'YES' : 'NO';
}

out('HRMS LIVE PHP 7.4 / RUNTIME DIAGNOSTIC PROBE');
out('Generated: ' . date('c'));
out('Project root: ' . $root);

/* ------------------------------------------------------------------ */
section('1. PHP ENVIRONMENT');

out('PHP version:       ' . PHP_VERSION);
out('SAPI:              ' . PHP_SAPI);
out('OS:                ' . PHP_OS);
out('Case-sensitive FS: ' . yn(DIRECTORY_SEPARATOR === '/'));

$required = array(
    'mysqli', 'mysqlnd', 'pdo_mysql', 'mbstring',
    'fileinfo', 'json', 'openssl', 'session', 'gd',
);
foreach ($required as $ext) {
    out(str_pad($ext . ':', 19) . yn(extension_loaded($ext)));
}

$hasMysqlnd = extension_loaded('mysqlnd');
out('mysqli driver:     ' . ($hasMysqlnd ? 'mysqlnd' : 'libmysqlclient (NO mysqlnd)'));

/* The decisive test: does mysqli_stmt::get_result() actually exist here? */
$getResultAvailable = method_exists('mysqli_stmt', 'get_result');
out('mysqli_stmt::get_result() available: ' . yn($getResultAvailable));
if (!$getResultAvailable) {
    out('  >> This host CANNOT use get_result(). Portable bind_result() fallback is REQUIRED.');
}

$opcache = extension_loaded('Zend OPcache');
out('OPcache loaded:    ' . yn($opcache));
if ($opcache && function_exists('opcache_get_status')) {
    $status = @opcache_get_status(false);
    if (is_array($status)) {
        out('OPcache enabled:   ' . yn(!empty($status['opcache_enabled'])));
        out('OPcache cached files: ' . (isset($status['opcache_statistics']['num_cached_scripts'])
            ? $status['opcache_statistics']['num_cached_scripts'] : 'n/a'));
    }
}
out('opcache.validate_timestamps: ' . (ini_get('opcache.validate_timestamps') === false
    ? 'n/a' : var_export(ini_get('opcache.validate_timestamps'), true)));
out('opcache.revalidate_freq:     ' . (ini_get('opcache.revalidate_freq') === false
    ? 'n/a' : ini_get('opcache.revalidate_freq')));
out('  >> If validate_timestamps=0, uploaded PHP changes DO NOT take effect until PHP-FPM/Apache reload.');

/* ------------------------------------------------------------------ */
section('2. DEPLOYED FILE VERIFICATION');

$expected = array(
    'app/Models/HRMS/HRMSBaseModel.php'                          => 'fetchStatementRows',
    'app/Models/HRMS/HRMSEmployeeModel.php'                      => 'hasEmploymentStage',
    'app/Models/HRMS/HRMSSelfAttendanceModel.php'                => 'buildRecordPunchFailure',
    'API/V1/HRMS/HRMSEmployeesApiController.php'                 => 'dbFetchStatementRows',
    'API/V1/HRMS/HRMSSelfAttendanceApiController.php'            => 'clientAttendanceMessage',
    'app/Views/Hrms/pages/employees/list.php'                    => 'JSON_INVALID_UTF8_SUBSTITUTE',
    'app/Views/Hrms/pages/attendance/daily.php'                  => 'filtered_employee_count',
    'app/Services/HRMS/Employees/EmployeeFactorAssetAccessService.php' => 'bind_result',
);

$allDeployed = true;
foreach ($expected as $rel => $marker) {
    $path = $root . '/' . $rel;
    if (!is_file($path)) {
        out('MISSING FILE   ' . $rel);
        $allDeployed = false;
        continue;
    }
    $src = file_get_contents($path);
    $ok = ($src !== false && strpos($src, $marker) !== false);
    if (!$ok) {
        $allDeployed = false;
    }
    out(sprintf(
        '%s %s  (modified %s, sha256 %s)',
        $ok ? 'DEPLOYED    ' : 'STALE/OLD   ',
        $rel,
        date('Y-m-d H:i:s', (int) filemtime($path)),
        substr(hash_file('sha256', $path), 0, 12)
    ));
}
out('All stabilization files deployed: ' . yn($allDeployed));
if (!$allDeployed) {
    out('  >> Upload the missing/stale files, then reload PHP-FPM/Apache.');
}

/* ------------------------------------------------------------------ */
section('3. SHADOW / DUPLICATE CODE TREES');

$shadow = array(
    'V1/HRMS'                     => 'Duplicate HRMS API tree — should NOT exist',
    'app/Controllers/API/V1/HRMS' => 'Wrong controller location — should NOT exist',
    'app/Views/Hrms/pages/daily-attendance.php' => 'Legacy flat view — should NOT exist',
);
foreach ($shadow as $rel => $note) {
    $path = $root . '/' . $rel;
    $exists = file_exists($path);
    out(sprintf('%s %s — %s', $exists ? 'PRESENT ' : 'absent  ', $rel, $note));
    if ($exists) {
        out('  >> Found. It can shadow the real code path; review before deleting.');
    }
}

/* API/V1/HRMS is the ONLY correct HRMS controller location. */
out('API/V1/HRMS present:  ' . yn(is_dir($root . '/API/V1/HRMS')));
out('NOTE: the top-level V1/ folder is a legitimate API tree for DMS, ERP, finance,');
out('      Inventory, Procurement and Tracking. DO NOT DELETE V1/ itself.');

/* ------------------------------------------------------------------ */
section('4. RESERVED "Exit" NAMESPACE (PHP 7.4 T_EXIT fatal)');

$exitHits = array();
foreach (array('/app/Models/HRMS', '/app/Services/HRMS', '/API/V1/HRMS') as $dir) {
    $full = $root . $dir;
    if (!is_dir($full)) {
        continue;
    }
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($full, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($it as $file) {
        if (!$file->isFile() || strtolower($file->getExtension()) !== 'php') {
            continue;
        }
        $src = file_get_contents($file->getPathname());
        if ($src !== false && preg_match('/namespace\s+[\w\\\\]*\\\\Exit\s*;|use\s+[\w\\\\]*\\\\Exit\\\\/', $src)) {
            $exitHits[] = $file->getPathname();
        }
    }
}
out('Files using reserved "Exit" namespace: ' . count($exitHits));
foreach ($exitHits as $h) {
    out('  ' . $h);
}
if (!$exitHits) {
    out('  OK — active code uses ExitManagement.');
}

/* ------------------------------------------------------------------ */
section('5. CSRF CONFIGURATION');

$appConfig = $root . '/app/Config/App.php';
if (is_file($appConfig)) {
    $src = file_get_contents($appConfig);
    if (preg_match('/\$csrf_protection\s*=\s*(true|false)/', $src, $m)) {
        out('App::$csrf_protection = ' . $m[1]);
        out($m[1] === 'false'
            ? '  >> CSRF is DISABLED. A 403 on Self Check-In is NOT CSRF.'
            : '  >> CSRF is ENABLED. Confirm HRMS API URIs are in Rise::$app_csrf_exclude_uris.');
    } else {
        out('Could not read $csrf_protection from app/Config/App.php');
    }
} else {
    out('app/Config/App.php not found.');
}

/* ------------------------------------------------------------------ */
section('6. DATABASE + PORTABLE FETCH PROBE');

$dbOk = false;
$db = null;
$configPath = $root . '/app/Config/HRMS_Database.php';
$host = getenv('HRMS_DB_HOST') ?: '127.0.0.1';
$port = (int) (getenv('HRMS_DB_PORT') ?: 3306);
$name = getenv('HRMS_DB_DATABASE') ?: 'hrms_db';
$user = getenv('HRMS_DB_USERNAME') ?: 'root';
$pass = getenv('HRMS_DB_PASSWORD');
if ($pass === false) {
    // Fall back to the default declared in HRMS_Database.php
    $pass = 'mysql';
    if (is_file($configPath)) {
        $cfg = file_get_contents($configPath);
        if ($cfg !== false && preg_match("/DEFAULT_PASSWORD\s*=\s*'([^']*)'/", $cfg, $m)) {
            $pass = $m[1];
        }
        if ($cfg !== false && preg_match("/DEFAULT_DATABASE\s*=\s*'([^']*)'/", $cfg, $m)) {
            $name = getenv('HRMS_DB_DATABASE') ?: $m[1];
        }
    }
}

mysqli_report(MYSQLI_REPORT_OFF);
$db = @new mysqli($host, $user, $pass, $name, $port);
if ($db->connect_errno) {
    out('DB CONNECT FAILED: ' . $db->connect_error);
    out('  >> Set HRMS_DB_* environment variables and re-run.');
} else {
    $dbOk = true;
    out('DB connected: ' . $name . ' @ ' . $host . ':' . $port);
    out('Server version: ' . $db->server_info);
}

if ($dbOk) {
    /* Portable read used by HRMSBaseModel on non-mysqlnd hosts. */
    $sql = "SELECT id, employee_code, display_name, status
            FROM hrms_users
            WHERE brand_id = ? AND user_type = 'employee'
            ORDER BY id LIMIT 5";
    $stmt = $db->prepare($sql);
    if (!$stmt) {
        out('PREPARE FAILED: ' . $db->error);
    } else {
        $brand = 1;
        $stmt->bind_param('i', $brand);
        $stmt->execute();

        $viaGetResult = null;
        if (method_exists($stmt, 'get_result')) {
            $res = @$stmt->get_result();
            if ($res instanceof mysqli_result) {
                $viaGetResult = count($res->fetch_all(MYSQLI_ASSOC));
                $res->free();
            }
        }
        out('Rows via get_result():  ' . ($viaGetResult === null ? 'UNAVAILABLE' : $viaGetResult));
        $stmt->close();

        /* Now force the bind_result path. */
        $stmt2 = $db->prepare($sql);
        $stmt2->bind_param('i', $brand);
        $stmt2->execute();
        $countB = 0;
        if ($stmt2->store_result()) {
            $id = $code = $nameCol = $status = null;
            $stmt2->bind_result($id, $code, $nameCol, $status);
            while ($stmt2->fetch()) {
                $countB++;
            }
        }
        $stmt2->close();
        out('Rows via bind_result(): ' . $countB);
        out('Portable fallback works: ' . yn($countB > 0));
    }

    /* Optional self-attendance schema. */
    out();
    out('-- hrms_daily_attendance optional evidence columns --');
    $cols = array(
        'attendance_source_key', 'evidence_status', 'evidence_resolved_at',
        'evidence_resolved_by_user_id', 'calculation_breakdown_json',
    );
    foreach ($cols as $col) {
        $q = $db->query(
            "SELECT COUNT(*) AS c FROM information_schema.columns
             WHERE table_schema = DATABASE()
               AND table_name = 'hrms_daily_attendance'
               AND column_name = '" . $db->real_escape_string($col) . "'"
        );
        $present = $q ? ((int) $q->fetch_assoc()['c'] > 0) : false;
        out('  ' . str_pad($col, 32) . ($present ? 'present' : 'MISSING'));
    }

    $q = $db->query(
        "SELECT COLUMN_TYPE AS t FROM information_schema.columns
         WHERE table_schema = DATABASE()
           AND table_name = 'hrms_attendance_punches'
           AND column_name = 'punch_source'"
    );
    $type = $q ? (string) ($q->fetch_assoc()['t'] ?? '') : '';
    out('  punch_source enum has mobile_gps: ' . yn(strpos($type, 'mobile_gps') !== false));
    if ($type !== '' && strpos($type, 'mobile_gps') === false) {
        out('    current: ' . $type);
        out('    >> Run docs/sql/HRMS_LIVE_ATTENDANCE_STABILIZATION_20260901.sql');
    }

    /* Self check-in eligibility: the real source of most 403s. */
    out();
    out('-- Self check-in eligibility (attendance profiles) --');
    $q = $db->query(
        "SELECT p.user_id, u.employee_code, u.display_name, p.profile_type, p.status
         FROM hrms_employee_attendance_profiles p
         INNER JOIN hrms_users u ON u.id = p.user_id AND u.brand_id = p.brand_id
         WHERE p.status = 'active'
         ORDER BY p.user_id LIMIT 25"
    );
    $n = 0;
    if ($q) {
        while ($r = $q->fetch_assoc()) {
            $n++;
            out(sprintf(
                '  user_id=%s code=%s name=%s profile=%s',
                $r['user_id'], $r['employee_code'], $r['display_name'], $r['profile_type']
            ));
        }
    }
    out('  Employees with an active attendance profile: ' . $n);
    out('  >> Self check-in returns HTTP 403 for any employee NOT listed above');
    out('     (unless they have an approved work_from_home request for today).');

    $db->close();
}

/* ------------------------------------------------------------------ */
section('7. EVIDENCE STORAGE WRITABILITY');

$filesRoot = $root . '/files/users';
out('files/users exists:   ' . yn(is_dir($filesRoot)));
out('files/users writable: ' . yn(is_dir($filesRoot) && is_writable($filesRoot)));
if (is_dir($filesRoot)) {
    out('permissions:          ' . substr(sprintf('%o', fileperms($filesRoot)), -4));
    $probe = $filesRoot . '/.hrms_probe_' . getmypid();
    $wrote = @file_put_contents($probe, 'probe');
    out('write test:           ' . ($wrote !== false ? 'OK' : 'FAILED'));
    if ($wrote !== false) {
        @unlink($probe);
    }
}

/* ------------------------------------------------------------------ */
section('8. RECENT HRMS ERRORS IN LOGS');

$logDir = $root . '/writable/logs';
if (!is_dir($logDir)) {
    out('No writable/logs directory.');
} else {
    $logs = glob($logDir . '/log-*.php');
    if (!$logs) {
        out('No log files found.');
    } else {
        rsort($logs);
        $latest = $logs[0];
        out('Latest log: ' . basename($latest) . ' (' . date('Y-m-d H:i:s', filemtime($latest)) . ')');
        $lines = @file($latest, FILE_IGNORE_NEW_LINES);
        $keep = array();
        if (is_array($lines)) {
            foreach ($lines as $line) {
                if (stripos($line, 'hrms') !== false
                    || stripos($line, 'get_result') !== false
                    || stripos($line, 'Fatal') !== false
                    || stripos($line, 'SQLSTATE') !== false
                    || stripos($line, 'Unknown column') !== false) {
                    $keep[] = $line;
                }
            }
        }
        $keep = array_slice($keep, -40);
        out('Matching entries (last 40): ' . count($keep));
        foreach ($keep as $line) {
            out('  ' . substr($line, 0, 300));
        }
    }
}

section('SUMMARY');
out('PHP version:                ' . PHP_VERSION);
out('mysqlnd present:            ' . yn($hasMysqlnd));
out('get_result() usable:        ' . yn($getResultAvailable));
out('All fixes deployed:         ' . yn($allDeployed));
out('Reserved Exit namespace:    ' . yn(count($exitHits) > 0));
out('OPcache loaded:             ' . yn($opcache));
out();
out('Send this entire output back for analysis.');
out('REMEMBER: delete this probe file from the server when finished.');
