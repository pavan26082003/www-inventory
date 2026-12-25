<?php
/**
 * PHP 7.4 static compatibility scan for the Tracking API deployment set.
 *
 * The live server runs PHP 7.4.33 while development runs PHP 8.x, so anything
 * PHP 8-only would fatal on upload rather than fail visibly here.
 *
 * Run: php tests/hrms/hrms_tracking_php74_scan.php
 */

$root = dirname(__DIR__, 2);

$targets = array(
    'API/V1/Tracking/_bootstrap.php',
    'API/V1/Tracking/sessions.php',
    'API/V1/Tracking/location.php',
    'API/V1/Tracking/heartbeat.php',
    'API/V1/Tracking/proof.php',
    'API/V1/Tracking/map.php',
    'API/V1/Tracking/geofence.php',
    'API/V1/Tracking/health.php',
);

/** Remove comments and strings so doc text cannot trigger a false positive. */
function scrub(string $code): string
{
    $out = '';
    foreach (token_get_all($code) as $token) {
        if (is_array($token)) {
            if (in_array($token[0], array(T_COMMENT, T_DOC_COMMENT, T_CONSTANT_ENCAPSED_STRING), true)) {
                $out .= ' ';
                continue;
            }
            $out .= $token[1];
            continue;
        }
        $out .= $token;
    }

    return $out;
}

$patterns = array(
    'match expression'              => '/\bmatch\s*\(/',
    'nullsafe operator'             => '/\?->/',
    'constructor promotion'         => '/function\s+__construct\s*\([^)]*\b(public|private|protected)\s+/s',
    'attribute'                     => '/^\s*#\[/m',
    'enum'                          => '/^\s*enum\s+\w+/m',
    'readonly property'             => '/\breadonly\s+\$/',
    'union type'                    => '/:\s*\w+\|\w+/',
    'mixed type'                    => '/:\s*mixed\b|\(\s*mixed\s+\$/',
    'str_contains()'                => '/\bstr_contains\s*\(/',
    'str_starts_with()'             => '/\bstr_starts_with\s*\(/',
    'str_ends_with()'               => '/\bstr_ends_with\s*\(/',
    'named argument'                => '/\b\w+\s*\(\s*\w+:\s*[^:]/',
);

$failures = 0;
$php = PHP_BINARY;

echo "=== TRACKING API — PHP 7.4 COMPATIBILITY SCAN ===\n\n";

foreach ($targets as $rel) {
    $path = $root . '/' . $rel;
    if (!is_file($path)) {
        echo "MISSING  {$rel}\n";
        $failures++;
        continue;
    }

    $raw = (string) file_get_contents($path);
    $code = scrub($raw);
    $hits = array();

    foreach ($patterns as $label => $pattern) {
        if (preg_match($pattern, $code)) {
            $hits[] = $label;
        }
    }

    /* Lint with the available runtime as a baseline syntax check. */
    $lint = array();
    exec(escapeshellarg($php) . ' -l ' . escapeshellarg($path) . ' 2>&1', $lint, $lintCode);

    if ($lintCode !== 0) {
        echo "FAIL     {$rel} — syntax error: " . implode(' ', $lint) . "\n";
        $failures++;
        continue;
    }

    if (!empty($hits)) {
        echo "FAIL     {$rel} — PHP 8 only: " . implode(', ', $hits) . "\n";
        $failures++;
        continue;
    }

    echo "PASS     {$rel}\n";
}

/* The auth chain must not depend on mysqlnd. */
echo "\n-- mysqlnd dependence in the auth chain --\n";
$bootstrap = (string) file_get_contents($root . '/API/V1/Tracking/_bootstrap.php');
$authSlice = '';
$start = strpos($bootstrap, 'function tracking_actor_from_erp_session');
if ($start !== false) {
    $authSlice = substr($bootstrap, $start, 6000);
}

$unguarded = preg_match('/->get_result\s*\(/', $authSlice);
if ($unguarded) {
    echo "FAIL     tracking_actor_from_erp_session() still calls get_result() directly\n";
    $failures++;
} else {
    echo "PASS     tracking_actor_from_erp_session() uses the portable fetch helper\n";
}

$helper = strpos($bootstrap, 'function tracking_stmt_first_row') !== false
    && strpos($bootstrap, "method_exists(\$stmt, 'get_result')") !== false
    && strpos($bootstrap, 'bind_result') !== false;
echo ($helper ? 'PASS' : 'FAIL') . "     portable fetch helper falls back to bind_result()\n";
if (!$helper) {
    $failures++;
}

echo "\nRESULT: " . ($failures === 0 ? 'PASS' : 'FAIL (' . $failures . ')') . "\n";
exit($failures === 0 ? 0 : 1);
