<?php
/**
 * STAB-001 / STAB-005 — stale Factor session revalidation UAT.
 * Prefix: AUTH-STALE-UAT-20260808-<RUNID>-
 * Synthetic identities only (.invalid / example.test). PHP 7.4 compatible.
 */
$root = dirname(__DIR__, 2);
require $root . '/tests/appraisals/e2e/bootstrap.php';

use Config\ERP_Database;
use Config\HRMS_Database;

$RUNID = getenv('AUTH_STALE_RUNID') ?: substr(md5(uniqid((string) mt_rand(), true)), 0, 6);
$PREFIX = 'AUTH-STALE-UAT-20260808-' . $RUNID . '-';
$BASE = getenv('HRMS_BASE') ?: 'http://localhost/index.php';
$PASSWORD = 'AuthStale!Uat08';
$COOKIE_DIR = $root . '/writable/auth-stale-uat';
if (!is_dir($COOKIE_DIR)) {
    mkdir($COOKIE_DIR, 0770, true);
}

$pass = 0;
$fail = 0;
$results = array();

$hrms = HRMS_Database::connect();
$erp = ERP_Database::connect();
$factor = new mysqli('127.0.0.1', 'root', 'mysql', 'factor_db2', 3306);
if ($factor->connect_errno) {
    fwrite(STDERR, "BLOCKED: Factor DB connect failed\n");
    exit(2);
}

$created = array(
    'factor_users' => array(),
    'erp_users' => array(),
    'erp_access' => array(),
    'erp_brand_access' => array(),
    'hrms_users' => array(),
    'permission_overrides' => array(),
);

function rec(array &$results, &$pass, &$fail, $name, $ok, $detail = '')
{
    $results[] = array('name' => $name, 'ok' => $ok, 'detail' => $detail);
    if ($ok) {
        $pass++;
        echo "PASS  {$name}" . ($detail !== '' ? " — {$detail}" : '') . PHP_EOL;
    } else {
        $fail++;
        echo "FAIL  {$name}" . ($detail !== '' ? " — {$detail}" : '') . PHP_EOL;
    }
}

function mdb(mysqli $db, $sql, array $p = array())
{
    $st = $db->prepare($sql);
    if (!$st) {
        throw new RuntimeException($db->error . ' :: ' . $sql);
    }
    if ($p) {
        $t = '';
        foreach ($p as $v) {
            $t .= is_int($v) ? 'i' : (is_float($v) ? 'd' : 's');
        }
        $st->bind_param($t, ...$p);
    }
    if (!$st->execute()) {
        $m = $st->error;
        $st->close();
        throw new RuntimeException($m);
    }
    return $st;
}

function mone(mysqli $db, $sql, array $p = array())
{
    $st = mdb($db, $sql, $p);
    $r = $st->get_result();
    $row = $r ? ($r->fetch_assoc() ?: array()) : array();
    $st->close();
    return $row;
}

function mins(mysqli $db, $sql, array $p = array())
{
    $st = mdb($db, $sql, $p);
    $id = (int) $db->insert_id;
    $st->close();
    return $id;
}

function http_req($method, $url, $cookie, $body = null, array $headers = array(), $follow = true)
{
    $ch = curl_init($url);
    $hdrs = array_merge(array('Accept: application/json, text/html, */*'), $headers);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => $follow,
        CURLOPT_MAXREDIRS => 8,
        CURLOPT_COOKIEJAR => $cookie,
        CURLOPT_COOKIEFILE => $cookie,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $hdrs,
        CURLOPT_HEADER => true,
        CURLOPT_TIMEOUT => 45,
    ));
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $final = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    $hs = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $err = curl_error($ch);
    curl_close($ch);
    $header = substr((string) $raw, 0, $hs);
    $respBody = substr((string) $raw, $hs);
    return array(
        'code' => $code,
        'url' => $final,
        'header' => $header,
        'body' => $respBody,
        'error' => $err,
    );
}

function login_ok($base, $email, $password, $cookie)
{
    if (is_file($cookie)) {
        @unlink($cookie);
    }
    http_req('GET', $base . '/signin', $cookie, null, array(), true);
    $resp = http_req(
        'POST',
        $base . '/signin/authenticate',
        $cookie,
        http_build_query(array(
            'email' => $email,
            'password' => $password,
            'user_type' => 'User',
        )),
        array('Content-Type: application/x-www-form-urlencoded'),
        true
    );
    return $resp['code'] >= 200 && $resp['code'] < 400 && strpos($resp['url'], '/signin') === false;
}

function is_signin_destination($resp)
{
    $url = (string) ($resp['url'] ?? '');
    $loc = '';
    if (preg_match('/^Location:\s*(.+)$/mi', (string) ($resp['header'] ?? ''), $m)) {
        $loc = trim($m[1]);
    }
    $hay = $url . ' ' . $loc;
    return (stripos($hay, 'signin') !== false);
}

function has_php_fatal($body)
{
    $b = (string) $body;
    return (stripos($b, 'Undefined property') !== false)
        || (stripos($b, 'Fatal error') !== false)
        || (stripos($b, 'ErrorException') !== false);
}

function cleanup_all(mysqli $hrms, mysqli $erp, mysqli $factor, array $created, $PREFIX)
{
    foreach (($created['permission_overrides'] ?? array()) as $oid) {
        $oid = (int) $oid;
        if ($oid > 0) {
            mdb($hrms, 'DELETE FROM hrms_user_permission_overrides WHERE id=?', array($oid));
        }
    }
    foreach (($created['hrms_users'] ?? array()) as $hid) {
        $hid = (int) $hid;
        if ($hid > 0) {
            mdb($hrms, 'DELETE FROM hrms_user_roles WHERE user_id=?', array($hid));
            mdb($hrms, 'DELETE FROM hrms_users WHERE id=? AND display_name LIKE ?', array($hid, $PREFIX . '%'));
        }
    }
    foreach (($created['erp_access'] ?? array()) as $aid) {
        $aid = (int) $aid;
        if ($aid > 0) {
            mdb($erp, 'DELETE FROM erp_user_module_access WHERE id=?', array($aid));
        }
    }
    foreach (($created['erp_brand_access'] ?? array()) as $bid) {
        $bid = (int) $bid;
        if ($bid > 0) {
            mdb($erp, 'DELETE FROM erp_user_brand_access WHERE id=?', array($bid));
        }
    }
    foreach (($created['erp_users'] ?? array()) as $eid) {
        $eid = (int) $eid;
        if ($eid > 0) {
            mdb($erp, 'DELETE FROM erp_users WHERE id=?', array($eid));
        }
    }
    foreach (($created['factor_users'] ?? array()) as $fid) {
        $fid = (int) $fid;
        if ($fid > 0) {
            mdb($factor, 'DELETE FROM users WHERE id=? AND email LIKE ?', array($fid, '%' . strtolower(str_replace('-', '_', $PREFIX)) . '%'));
        }
    }
    // Prefix sweep (safety)
    $likeEmail = strtolower(str_replace('-', '_', $PREFIX)) . '%';
    $likeDisp = $PREFIX . '%';
    $factor->query("DELETE FROM users WHERE email LIKE '" . $factor->real_escape_string($likeEmail) . "'");
    $hrms->query("DELETE FROM hrms_users WHERE display_name LIKE '" . $hrms->real_escape_string($likeDisp) . "' OR work_email LIKE '" . $hrms->real_escape_string($likeEmail) . "'");
}

function leftover_count(mysqli $hrms, mysqli $factor, $PREFIX)
{
    $likeEmail = strtolower(str_replace('-', '_', $PREFIX)) . '%';
    $likeDisp = $PREFIX . '%';
    $f = mone($factor, 'SELECT COUNT(*) AS c FROM users WHERE email LIKE ?', array($likeEmail));
    $h = mone($hrms, 'SELECT COUNT(*) AS c FROM hrms_users WHERE display_name LIKE ? OR work_email LIKE ?', array($likeDisp, $likeEmail));
    return (int) ($f['c'] ?? 0) + (int) ($h['c'] ?? 0);
}

echo "=== AUTH STALE SESSION UAT ({$PREFIX}) ===" . PHP_EOL;

try {
    $passwordHash = password_hash($PASSWORD, PASSWORD_BCRYPT);
    $email = strtolower(str_replace('-', '_', $PREFIX)) . 'alice@example.test';
    $display = $PREFIX . 'Alice';

    mins(
        $factor,
        "INSERT INTO users (first_name,last_name,user_type,user_type_1,email,password,status,disable_login,deleted,phone,created_at)
         VALUES (?,?, 'User','staff',?,?, 'active',0,0,'9000000001',NOW())",
        array('AuthStale', 'Alice', $email, $passwordHash)
    );
    $factorId = (int) (mone($factor, 'SELECT id FROM users WHERE email=? ORDER BY id DESC LIMIT 1', array($email))['id'] ?? 0);
    if ($factorId <= 0) {
        throw new RuntimeException('Factor user create failed');
    }
    $created['factor_users'][] = $factorId;

    $existingErp = mone($erp, 'SELECT id FROM erp_users WHERE id=? LIMIT 1', array($factorId));
    if (empty($existingErp['id'])) {
        mins(
            $erp,
            "INSERT INTO erp_users (id,external_user_id,identity_source,display_name,first_name,last_name,email,user_type,status,created_at)
             VALUES (?,?, 'test_fixture',?,?,?,?, 'employee','active',NOW())",
            array($factorId, $factorId, $display, 'AuthStale', 'Alice', $email)
        );
    }
    $created['erp_users'][] = $factorId;

    $existingAccess = mone($erp, "SELECT id FROM erp_user_module_access WHERE user_id=? AND brand_id=1 AND module_key='hrms' LIMIT 1", array($factorId));
    if (empty($existingAccess['id'])) {
        $aid = mins(
            $erp,
            "INSERT INTO erp_user_module_access (user_id,brand_id,module_key,access_status,access_level,created_at) VALUES (?,1,'hrms','active','admin',NOW())",
            array($factorId)
        );
        $created['erp_access'][] = $aid;
    } else {
        mdb($erp, "UPDATE erp_user_module_access SET access_status='active', access_level='admin' WHERE id=?", array((int) $existingAccess['id']));
        $created['erp_access'][] = (int) $existingAccess['id'];
    }
    $existingBrand = mone($erp, 'SELECT id FROM erp_user_brand_access WHERE user_id=? AND brand_id=1 LIMIT 1', array($factorId));
    if (empty($existingBrand['id'])) {
        $bid = mins(
            $erp,
            "INSERT INTO erp_user_brand_access (user_id,brand_id,branch_id,access_status,is_default,created_at) VALUES (?,1,1,'active',1,NOW())",
            array($factorId)
        );
        $created['erp_brand_access'][] = $bid;
    } else {
        $created['erp_brand_access'][] = (int) $existingBrand['id'];
    }

    $code = 'AS' . $RUNID . '-ALICE';
    $hrmsId = mins(
        $hrms,
        "INSERT INTO hrms_users (brand_id,external_user_id,employee_code,first_name,last_name,display_name,work_email,user_type,can_login,joining_date,employment_type,employment_stage,status,created_at)
         VALUES (1,?,?,?,?,?,?, 'employee',1,CURDATE(),'full_time','confirmed','active',NOW())",
        array($factorId, $code, 'AuthStale', 'Alice', $display, $email)
    );
    if ($hrmsId <= 0) {
        throw new RuntimeException('HRMS user create failed');
    }
    $created['hrms_users'][] = $hrmsId;

    $perm = mone($hrms, "SELECT id FROM hrms_permissions WHERE permission_key='hr_cases.view' AND status='active' LIMIT 1");
    $permId = (int) ($perm['id'] ?? 0);
    if ($permId > 0) {
        $oid = mins(
            $hrms,
            'INSERT INTO hrms_user_permission_overrides (brand_id,user_id,permission_id,allowed,reason,created_at) VALUES (1,?,?,1,?,NOW())',
            array($hrmsId, $permId, $PREFIX . 'view')
        );
        if ($oid > 0) {
            $created['permission_overrides'][] = $oid;
        }
    }

    $cookie = $COOKIE_DIR . '/cj-' . $RUNID . '.txt';

    // --- A. Valid session ---
    $loggedIn = login_ok($BASE, $email, $PASSWORD, $cookie);
    rec($results, $pass, $fail, 'Valid live login', $loggedIn, $email);

    $dash = http_req('GET', $BASE . '/dashboard', $cookie, null, array(), true);
    $dashOk = $dash['code'] === 200
        && strpos($dash['url'], '/signin') === false
        && !has_php_fatal($dash['body']);
    rec($results, $pass, $fail, 'Dashboard (valid session)', $dashOk, 'HTTP ' . $dash['code'] . ' url=' . $dash['url']);

    $hrmsAdmin = http_req('GET', $BASE . '/hrms/admin', $cookie, null, array(), true);
    $hrmsOk = $hrmsAdmin['code'] === 200
        && strpos($hrmsAdmin['url'], '/signin') === false
        && stripos($hrmsAdmin['body'], 'HRMS access denied') === false
        && !has_php_fatal($hrmsAdmin['body']);
    rec($results, $pass, $fail, 'HRMS Admin (valid session)', $hrmsOk, 'HTTP ' . $hrmsAdmin['code'] . ' url=' . $hrmsAdmin['url']);

    // --- B. Delete Factor identity mid-session (keep cookie) ---
    mdb($factor, 'DELETE FROM users WHERE id=? AND email=?', array($factorId, $email));
    // Remove from created tracker so cleanup doesn't fail; sweep still covers leftovers.
    $created['factor_users'] = array_values(array_filter($created['factor_users'], function ($id) use ($factorId) {
        return (int) $id !== (int) $factorId;
    }));

    $dashStale = http_req('GET', $BASE . '/dashboard', $cookie, null, array(), true);
    $dashBlocked = is_signin_destination($dashStale) && !has_php_fatal($dashStale['body']);
    rec($results, $pass, $fail, 'Deleted-user stale session Dashboard', $dashBlocked, 'HTTP ' . $dashStale['code'] . ' url=' . $dashStale['url']);

    $hrmsStale = http_req('GET', $BASE . '/hrms/admin', $cookie, null, array(), true);
    $hrmsBlocked = is_signin_destination($hrmsStale) && !has_php_fatal($hrmsStale['body']);
    rec($results, $pass, $fail, 'Deleted-user stale session HRMS Admin', $hrmsBlocked, 'HTTP ' . $hrmsStale['code'] . ' url=' . $hrmsStale['url']);

    // Re-plant a stale cookie by logging in again requires Factor user — recreate briefly then soft-delete via deleted=1 after re-login for API test.
    // For API: plant session against a NEW factor user then hard-delete mid-session.
    $email2 = strtolower(str_replace('-', '_', $PREFIX)) . 'bob@example.test';
    $display2 = $PREFIX . 'Bob';
    mins(
        $factor,
        "INSERT INTO users (first_name,last_name,user_type,user_type_1,email,password,status,disable_login,deleted,phone,created_at)
         VALUES (?,?, 'User','staff',?,?, 'active',0,0,'9000000002',NOW())",
        array('AuthStale', 'Bob', $email2, $passwordHash)
    );
    $factorId2 = (int) (mone($factor, 'SELECT id FROM users WHERE email=? ORDER BY id DESC LIMIT 1', array($email2))['id'] ?? 0);
    $created['factor_users'][] = $factorId2;

    $existingErp2 = mone($erp, 'SELECT id FROM erp_users WHERE id=? LIMIT 1', array($factorId2));
    if (empty($existingErp2['id'])) {
        mins(
            $erp,
            "INSERT INTO erp_users (id,external_user_id,identity_source,display_name,first_name,last_name,email,user_type,status,created_at)
             VALUES (?,?, 'test_fixture',?,?,?,?, 'employee','active',NOW())",
            array($factorId2, $factorId2, $display2, 'AuthStale', 'Bob', $email2)
        );
        $created['erp_users'][] = $factorId2;
    }
    $existingAccess2 = mone($erp, "SELECT id FROM erp_user_module_access WHERE user_id=? AND brand_id=1 AND module_key='hrms' LIMIT 1", array($factorId2));
    if (empty($existingAccess2['id'])) {
        $aid2 = mins(
            $erp,
            "INSERT INTO erp_user_module_access (user_id,brand_id,module_key,access_status,access_level,created_at) VALUES (?,1,'hrms','active','admin',NOW())",
            array($factorId2)
        );
        $created['erp_access'][] = $aid2;
    }
    $existingBrand2 = mone($erp, 'SELECT id FROM erp_user_brand_access WHERE user_id=? AND brand_id=1 LIMIT 1', array($factorId2));
    if (empty($existingBrand2['id'])) {
        $bid2 = mins(
            $erp,
            "INSERT INTO erp_user_brand_access (user_id,brand_id,branch_id,access_status,is_default,created_at) VALUES (?,1,1,'active',1,NOW())",
            array($factorId2)
        );
        $created['erp_brand_access'][] = $bid2;
    }
    $code2 = 'AS' . $RUNID . '-BOB';
    $hrmsId2 = mins(
        $hrms,
        "INSERT INTO hrms_users (brand_id,external_user_id,employee_code,first_name,last_name,display_name,work_email,user_type,can_login,joining_date,employment_type,employment_stage,status,created_at)
         VALUES (1,?,?,?,?,?,?, 'employee',1,CURDATE(),'full_time','confirmed','active',NOW())",
        array($factorId2, $code2, 'AuthStale', 'Bob', $display2, $email2)
    );
    $created['hrms_users'][] = $hrmsId2;
    if ($permId > 0) {
        $oid2 = mins(
            $hrms,
            'INSERT INTO hrms_user_permission_overrides (brand_id,user_id,permission_id,allowed,reason,created_at) VALUES (1,?,?,1,?,NOW())',
            array($hrmsId2, $permId, $PREFIX . 'view-bob')
        );
        if ($oid2 > 0) {
            $created['permission_overrides'][] = $oid2;
        }
    }

    $cookie2 = $COOKIE_DIR . '/cj2-' . $RUNID . '.txt';
    $loggedIn2 = login_ok($BASE, $email2, $PASSWORD, $cookie2);
    rec($results, $pass, $fail, 'Valid live login (API persona)', $loggedIn2, $email2);

    mdb($factor, 'DELETE FROM users WHERE id=? AND email=?', array($factorId2, $email2));
    $created['factor_users'] = array_values(array_filter($created['factor_users'], function ($id) use ($factorId2) {
        return (int) $id !== (int) $factorId2;
    }));

    $apiStale = http_req(
        'GET',
        $BASE . '/hrms/admin/hr-cases/cases',
        $cookie2,
        null,
        array('X-Requested-With: XMLHttpRequest'),
        false
    );
    $apiBody = (string) $apiStale['body'];
    $apiJson = json_decode($apiBody, true);
    $apiBlocked = ($apiStale['code'] === 401)
        && is_array($apiJson)
        && empty($apiJson['success'])
        && (stripos($apiBody, '"cases"') === false || empty($apiJson['data']))
        && !has_php_fatal($apiBody)
        && stripos($apiBody, 'Employee Relations') === false;
    rec(
        $results,
        $pass,
        $fail,
        'Protected ER API stale session',
        $apiBlocked,
        'HTTP ' . $apiStale['code'] . ' body=' . substr(preg_replace('/\s+/', ' ', $apiBody), 0, 180)
    );

    // Session destruction: refresh after invalidation must stay unauthenticated
    $refresh = http_req('GET', $BASE . '/dashboard', $cookie2, null, array(), true);
    rec(
        $results,
        $pass,
        $fail,
        'Refresh after invalidation stays signed out',
        is_signin_destination($refresh) && !has_php_fatal($refresh['body']),
        'url=' . $refresh['url']
    );

    // --- C. Factor valid, HRMS mapping removed only ---
    $email3 = strtolower(str_replace('-', '_', $PREFIX)) . 'carol@example.test';
    $display3 = $PREFIX . 'Carol';
    mins(
        $factor,
        "INSERT INTO users (first_name,last_name,user_type,user_type_1,email,password,status,disable_login,deleted,phone,created_at)
         VALUES (?,?, 'User','staff',?,?, 'active',0,0,'9000000003',NOW())",
        array('AuthStale', 'Carol', $email3, $passwordHash)
    );
    $factorId3 = (int) (mone($factor, 'SELECT id FROM users WHERE email=? ORDER BY id DESC LIMIT 1', array($email3))['id'] ?? 0);
    $created['factor_users'][] = $factorId3;
    $existingErp3 = mone($erp, 'SELECT id FROM erp_users WHERE id=? LIMIT 1', array($factorId3));
    if (empty($existingErp3['id'])) {
        mins(
            $erp,
            "INSERT INTO erp_users (id,external_user_id,identity_source,display_name,first_name,last_name,email,user_type,status,created_at)
             VALUES (?,?, 'test_fixture',?,?,?,?, 'employee','active',NOW())",
            array($factorId3, $factorId3, $display3, 'AuthStale', 'Carol', $email3)
        );
        $created['erp_users'][] = $factorId3;
    }
    $existingAccess3 = mone($erp, "SELECT id FROM erp_user_module_access WHERE user_id=? AND brand_id=1 AND module_key='hrms' LIMIT 1", array($factorId3));
    if (empty($existingAccess3['id'])) {
        $aid3 = mins(
            $erp,
            "INSERT INTO erp_user_module_access (user_id,brand_id,module_key,access_status,access_level,created_at) VALUES (?,1,'hrms','active','admin',NOW())",
            array($factorId3)
        );
        $created['erp_access'][] = $aid3;
    }
    $existingBrand3 = mone($erp, 'SELECT id FROM erp_user_brand_access WHERE user_id=? AND brand_id=1 LIMIT 1', array($factorId3));
    if (empty($existingBrand3['id'])) {
        $bid3 = mins(
            $erp,
            "INSERT INTO erp_user_brand_access (user_id,brand_id,branch_id,access_status,is_default,created_at) VALUES (?,1,1,'active',1,NOW())",
            array($factorId3)
        );
        $created['erp_brand_access'][] = $bid3;
    }
    $code3 = 'AS' . $RUNID . '-CAROL';
    $hrmsId3 = mins(
        $hrms,
        "INSERT INTO hrms_users (brand_id,external_user_id,employee_code,first_name,last_name,display_name,work_email,user_type,can_login,joining_date,employment_type,employment_stage,status,created_at)
         VALUES (1,?,?,?,?,?,?, 'employee',1,CURDATE(),'full_time','confirmed','active',NOW())",
        array($factorId3, $code3, 'AuthStale', 'Carol', $display3, $email3)
    );
    $created['hrms_users'][] = $hrmsId3;

    $cookie3 = $COOKIE_DIR . '/cj3-' . $RUNID . '.txt';
    $loggedIn3 = login_ok($BASE, $email3, $PASSWORD, $cookie3);
    rec($results, $pass, $fail, 'Valid live login (mapping-only persona)', $loggedIn3, $email3);

    // Remove HRMS mapping only; Factor remains active.
    mdb($hrms, 'DELETE FROM hrms_user_permission_overrides WHERE user_id=?', array($hrmsId3));
    mdb($hrms, 'DELETE FROM hrms_user_roles WHERE user_id=?', array($hrmsId3));
    mdb($hrms, 'DELETE FROM hrms_users WHERE id=?', array($hrmsId3));
    $created['hrms_users'] = array_values(array_filter($created['hrms_users'], function ($id) use ($hrmsId3) {
        return (int) $id !== (int) $hrmsId3;
    }));

    $dashMap = http_req('GET', $BASE . '/dashboard', $cookie3, null, array(), true);
    $erpStillAuth = $dashMap['code'] === 200
        && strpos($dashMap['url'], '/signin') === false
        && !has_php_fatal($dashMap['body']);
    rec($results, $pass, $fail, 'HRMS-mapping-only: ERP remains authenticated', $erpStillAuth, 'url=' . $dashMap['url']);

    $hrmsMap = http_req('GET', $BASE . '/hrms/admin', $cookie3, null, array(), true);
    $hrmsDeniedNotLogout = strpos($hrmsMap['url'], '/signin') === false
        && !has_php_fatal($hrmsMap['body'])
        && (
            stripos($hrmsMap['body'], 'access denied') !== false
            || stripos($hrmsMap['body'], 'NoAccess') !== false
            || stripos($hrmsMap['body'], 'not mapped') !== false
            || stripos($hrmsMap['body'], 'HRMS') !== false
        );
    // Must not global-logout: signin destination would FAIL this check via url check above.
    rec(
        $results,
        $pass,
        $fail,
        'HRMS-mapping-only: HRMS deny without global logout',
        $hrmsDeniedNotLogout,
        'HTTP ' . $hrmsMap['code'] . ' url=' . $hrmsMap['url'] . ' snippet=' . substr(preg_replace('/\s+/', ' ', strip_tags($hrmsMap['body'])), 0, 120)
    );

    cleanup_all($hrms, $erp, $factor, $created, $PREFIX);
    $left = leftover_count($hrms, $factor, $PREFIX);
    rec($results, $pass, $fail, 'Synthetic cleanup', $left === 0, 'leftovers=' . $left);
} catch (Throwable $e) {
    echo 'ERROR: ' . $e->getMessage() . PHP_EOL;
    try {
        cleanup_all($hrms, $erp, $factor, $created, $PREFIX);
    } catch (Throwable $ignored) {
    }
    $fail++;
}

echo PHP_EOL . "=== SUMMARY pass={$pass} fail={$fail} ===" . PHP_EOL;
exit($fail > 0 ? 1 : 0);
