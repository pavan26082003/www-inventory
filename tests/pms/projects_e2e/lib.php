<?php
/**
 * Shared harness for the Projects end-to-end acceptance run.
 *
 * Everything here drives the running Apache with a forged-but-real CodeIgniter
 * session, so each assertion exercises the same controller, model, permission
 * and CSRF path a browser would. Nothing writes to the database directly except
 * the fixture and cleanup helpers, which record every id they touch.
 */

const E2E_BASE = 'http://localhost/index.php';
const E2E_PM   = E2E_BASE . '/project-management';

/** Where the run records the ids it created, so cleanup never guesses. */
function e2e_state_path(): string
{
    return __DIR__ . '/run_state.json';
}

function e2e_state_load(): array
{
    $p = e2e_state_path();
    if (!is_file($p)) {
        return array();
    }
    $j = json_decode((string) file_get_contents($p), true);
    return is_array($j) ? $j : array();
}

function e2e_state_save(array $state): void
{
    file_put_contents(e2e_state_path(), json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

/** Record a created row so cleanup can delete exactly it and nothing else. */
function e2e_track(string $table, $id): void
{
    $id = (int) $id;
    if ($id <= 0) {
        return;
    }
    $s = e2e_state_load();
    if (!isset($s['created'][$table])) {
        $s['created'][$table] = array();
    }
    if (!in_array($id, $s['created'][$table], true)) {
        $s['created'][$table][] = $id;
    }
    e2e_state_save($s);
}

function e2e_note(string $key, $value): void
{
    $s = e2e_state_load();
    $s['notes'][$key] = $value;
    e2e_state_save($s);
}

// ---------------------------------------------------------------------------
// Database handles
// ---------------------------------------------------------------------------

function e2e_db(string $which): mysqli
{
    static $cache = array();
    if (isset($cache[$which])) {
        return $cache[$which];
    }
    mysqli_report(MYSQLI_REPORT_OFF);
    $names = array('pm' => 'project_management_db', 'erp' => 'erp_db', 'sess' => 'factor_db2');
    $h = @new mysqli('127.0.0.1', 'root', 'mysql', $names[$which], 3306);
    if ($h->connect_errno) {
        fwrite(STDERR, 'CONNECT FAILED (' . $which . '): ' . $h->connect_error . PHP_EOL);
        exit(2);
    }
    $h->set_charset('utf8mb4');
    return $cache[$which] = $h;
}

function e2e_rows(string $which, string $sql, array $params = array()): array
{
    $db = e2e_db($which);
    if (!$params) {
        $r = $db->query($sql);
        if (!$r) {
            fwrite(STDERR, "SQL ERROR: {$db->error}\n  {$sql}\n");
            return array();
        }
        return $r->fetch_all(MYSQLI_ASSOC);
    }
    $st = $db->prepare($sql);
    if (!$st) {
        fwrite(STDERR, "PREPARE ERROR: {$db->error}\n  {$sql}\n");
        return array();
    }
    $types = '';
    foreach ($params as $p) {
        $types .= is_int($p) ? 'i' : (is_float($p) ? 'd' : 's');
    }
    $st->bind_param($types, ...$params);
    $st->execute();
    $res = $st->get_result();
    $out = $res ? $res->fetch_all(MYSQLI_ASSOC) : array();
    $st->close();
    return $out;
}

function e2e_one(string $which, string $sql, array $params = array()): array
{
    $r = e2e_rows($which, $sql, $params);
    return $r ? $r[0] : array();
}

function e2e_scalar(string $which, string $sql, array $params = array())
{
    $r = e2e_one($which, $sql, $params);
    return $r ? reset($r) : null;
}

// ---------------------------------------------------------------------------
// Session forging + HTTP
// ---------------------------------------------------------------------------

function e2e_session_payload(array $kv): string
{
    // serialize() already terminates each value; an extra ';' corrupts the
    // payload and PHP silently discards the whole session.
    $out = '';
    foreach ($kv as $k => $v) {
        $out .= $k . '|' . serialize($v);
    }
    return $out;
}

function e2e_make_session(int $userId, int $brandId, string $name, string $email): string
{
    // CodeIgniter's own id shape: 32 chars of base32 (sid_bits_per_character=5).
    $alphabet = '0123456789abcdefghijklmnopqrstuv';
    $id = '';
    for ($i = 0; $i < 32; $i++) {
        $id .= $alphabet[random_int(0, 31)];
    }
    $payload = e2e_session_payload(array(
        '__ci_last_regenerate'  => time(),
        '_ci_previous_url'      => E2E_PM,
        'user_id'               => (string) $userId,
        'type'                  => 'user',
        'hrms_external_user_id' => $userId,
        'hrms_appusername'      => $name,
        'hrms_external_email'   => $email,
        'hrms_brand_hint_id'    => $brandId,
    ));
    $db = e2e_db('sess');
    $st = $db->prepare('INSERT INTO ci_sessions (id, ip_address, timestamp, data) VALUES (?, ?, ?, ?)');
    $ip = '127.0.0.1';
    $ts = time();
    $st->bind_param('ssis', $id, $ip, $ts, $payload);
    $st->execute();
    $st->close();

    $s = e2e_state_load();
    $s['sessions'][] = $id;
    e2e_state_save($s);

    return $id;
}

function e2e_drop_sessions(): int
{
    $s = e2e_state_load();
    $n = 0;
    foreach (($s['sessions'] ?? array()) as $id) {
        $st = e2e_db('sess')->prepare('DELETE FROM ci_sessions WHERE id=?');
        $st->bind_param('s', $id);
        $st->execute();
        $n += $st->affected_rows;
        $st->close();
    }
    $s['sessions'] = array();
    e2e_state_save($s);
    return $n;
}

/**
 * One HTTP request against the running server.
 *
 * $body may be an array (sent as form-encoded, matching the real UI) or a
 * JSON string. The CSRF token travels in the header the JS bundle uses.
 */
function e2e_http(string $path, ?string $session, string $method = 'GET', $body = null, array $extraHeaders = array()): array
{
    $url = strpos($path, 'http') === 0 ? $path : E2E_PM . '/' . ltrim($path, '/');

    $headers = array('Accept: application/json, text/html', 'X-Requested-With: XMLHttpRequest');
    $cookies = array();
    if ($session !== null) {
        $cookies[] = 'ci_session=' . $session;
        $tok = e2e_csrf_token($session);
        if ($tok !== '') {
            $cookies[] = 'rise_csrf_cookie=' . $tok;
            $headers[] = 'X-CSRF-TOKEN: ' . $tok;
        }
    }
    if ($cookies) {
        $headers[] = 'Cookie: ' . implode('; ', $cookies);
    }

    // A caller sending multipart supplies its own Content-Type; adding a second
    // one makes PHP read the wrong boundary and the upload arrives empty.
    $callerSetsType = false;
    foreach ($extraHeaders as $h) {
        if (stripos($h, 'content-type:') === 0) {
            $callerSetsType = true;
        }
    }

    $content = null;
    if ($body !== null) {
        if (is_array($body)) {
            $content = http_build_query($body);
            if (!$callerSetsType) {
                $headers[] = 'Content-Type: application/x-www-form-urlencoded';
            }
        } else {
            $content = (string) $body;
            if (!$callerSetsType) {
                $headers[] = 'Content-Type: application/json';
            }
        }
        $headers[] = 'Content-Length: ' . strlen($content);
    }
    foreach ($extraHeaders as $h) {
        $headers[] = $h;
    }

    $ctx = stream_context_create(array('http' => array(
        'method'          => $method,
        'header'          => implode("\r\n", $headers),
        'follow_location' => 0,
        'ignore_errors'   => true,
        'timeout'         => 40,
        'content'         => $content,
    )));

    $raw = @file_get_contents($url, false, $ctx);
    $status = 0;
    $respHeaders = array();
    if (isset($http_response_header) && is_array($http_response_header)) {
        $respHeaders = $http_response_header;
        foreach ($http_response_header as $h) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $h, $m)) {
                $status = (int) $m[1];
            }
        }
    }
    $bodyStr = $raw === false ? '' : (string) $raw;
    $json = json_decode($bodyStr, true);

    return array(
        'status'  => $status,
        'body'    => $bodyStr,
        'json'    => is_array($json) ? $json : null,
        'headers' => $respHeaders,
        'url'     => $url,
    );
}

/** The CSRF token is not regenerated per request, so fetch it once per session. */
function e2e_csrf_token(string $session): string
{
    static $cache = array();
    if (isset($cache[$session])) {
        return $cache[$session];
    }
    $cache[$session] = ''; // guard against recursion via e2e_http()
    $r = e2e_http(E2E_PM, $session, 'GET');
    $tok = '';
    foreach ($r['headers'] as $h) {
        if (stripos($h, 'Set-Cookie:') === 0 && preg_match('/rise_csrf_cookie=([^;]+)/', $h, $m)) {
            $tok = urldecode($m[1]);
        }
    }
    if ($tok === '' && preg_match('/rise_csrf_token"?\s*[:=]\s*"([a-f0-9]{16,})"/i', $r['body'], $m)) {
        $tok = $m[1];
    }
    return $cache[$session] = $tok;
}

// ---------------------------------------------------------------------------
// Assertions
// ---------------------------------------------------------------------------

$GLOBALS['e2e_pass'] = 0;
$GLOBALS['e2e_fail'] = 0;
$GLOBALS['e2e_warn'] = 0;
$GLOBALS['e2e_results'] = array();

function e2e_check(string $id, string $what, bool $ok, string $note = ''): bool
{
    $ok ? $GLOBALS['e2e_pass']++ : $GLOBALS['e2e_fail']++;
    $GLOBALS['e2e_results'][] = array('id' => $id, 'what' => $what, 'state' => $ok ? 'PASS' : 'FAIL', 'note' => $note);
    printf("  %-4s %-14s %-58s %s\n", $ok ? 'PASS' : 'FAIL', $id, $what, $note !== '' ? '[' . $note . ']' : '');
    return $ok;
}

/** A finding that is real but not a pass/fail gate (UI polish, environment). */
function e2e_warn(string $id, string $what, string $note = ''): void
{
    $GLOBALS['e2e_warn']++;
    $GLOBALS['e2e_results'][] = array('id' => $id, 'what' => $what, 'state' => 'NOTE', 'note' => $note);
    printf("  %-4s %-14s %-58s %s\n", 'NOTE', $id, $what, $note !== '' ? '[' . $note . ']' : '');
}

function e2e_section(string $title): void
{
    echo "\n" . str_repeat('-', 100) . "\n" . $title . "\n" . str_repeat('-', 100) . "\n";
}

function e2e_summary(string $label): int
{
    $p = $GLOBALS['e2e_pass'];
    $f = $GLOBALS['e2e_fail'];
    $w = $GLOBALS['e2e_warn'];
    echo "\n" . str_repeat('=', 100) . "\n";
    echo "$label   PASS: $p   FAIL: $f   NOTES: $w\n";
    echo str_repeat('=', 100) . "\n";

    $s = e2e_state_load();
    $s['results'][$label] = $GLOBALS['e2e_results'];
    $s['totals'][$label] = array('pass' => $p, 'fail' => $f, 'notes' => $w);
    e2e_state_save($s);

    return $f > 0 ? 1 : 0;
}

/** Short readable excerpt of a response, for the [note] column. */
function e2e_peek(array $r, int $len = 46): string
{
    $msg = '';
    if (is_array($r['json'])) {
        $msg = (string) ($r['json']['message'] ?? ($r['json']['error'] ?? ''));
    }
    if ($msg === '') {
        $msg = trim(preg_replace('/\s+/', ' ', strip_tags($r['body'])));
    }
    return 'status=' . $r['status'] . ' ' . substr($msg, 0, $len);
}

function e2e_ok(array $r): bool
{
    return $r['status'] === 200 && is_array($r['json']) && !empty($r['json']['success']);
}

/**
 * True when the request never reached a controller - CodeIgniter's own HTML
 * 404 page. Without this an assertion like "role X cannot do Y" passes for the
 * entirely wrong reason as soon as a route name is mistyped.
 */
function e2e_routed(array $r): bool
{
    if ($r['status'] === 0) {
        return false;
    }
    return stripos($r['body'], '404 Page Not Found') === false
        && stripos($r['body'], 'Controller or its method is not found') === false;
}

function e2e_denied(array $r): bool
{
    if ($r['status'] === 0) {
        return false; // a transport failure is not a refusal
    }
    if (!e2e_routed($r)) {
        return false; // a missing route is a broken test, not a refusal
    }
    if (in_array($r['status'], array(302, 400, 401, 403, 404, 409, 422), true)) {
        return true;
    }
    if ($r['status'] === 200 && is_array($r['json']) && array_key_exists('success', $r['json'])) {
        return empty($r['json']['success']);
    }
    return false;
}
