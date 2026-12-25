<?php
/**
 * Factor-owned API config (identity, users, invitations, membership).
 * Secrets from environment or writable/dms-secrets.local.env only.
 * PHP 7.4.33 compatible.
 */

$secretsFile = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR . 'dms-secrets.local.env';
if (is_file($secretsFile)) {
    $lines = @file($secretsFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (is_array($lines)) {
        foreach ($lines as $line) {
            $line = trim((string) $line);
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                continue;
            }
            list($key, $val) = explode('=', $line, 2);
            $key = trim($key);
            $val = trim($val);
            if ($key === '') {
                continue;
            }
            if (getenv($key) === false || getenv($key) === '') {
                putenv($key . '=' . $val);
                $_ENV[$key] = $val;
                $_SERVER[$key] = $val;
            }
        }
    }
}

$isProduction = (defined('ENVIRONMENT') && ENVIRONMENT === 'production')
    || (strtolower((string) (getenv('CI_ENVIRONMENT') ?: getenv('APP_ENV') ?: '')) === 'production');

$databaseFile = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'Database.php';
$factorDb = array(
    'hostname' => 'localhost',
    'username' => '',
    'password' => '',
    'database' => '',
    'port' => 3306,
);
$databaseSource = @file_get_contents($databaseFile);
if (is_string($databaseSource) && preg_match('/public\s+\$default\s*=\s*\[(.*?)\];/s', $databaseSource, $databaseMatch)) {
    $databaseBlock = $databaseMatch[1];
    foreach (array('hostname', 'username', 'password', 'database') as $databaseKey) {
        if (preg_match("/'" . $databaseKey . "'\\s*=>\\s*'([^']*)'/", $databaseBlock, $databaseHit)) {
            $factorDb[$databaseKey] = $databaseHit[1];
        }
    }
    if (preg_match("/'port'\\s*=>\\s*(\\d+)/", $databaseBlock, $databaseHit)) {
        $factorDb['port'] = (int) $databaseHit[1];
    }
}

$resolvedApiKey = '';
$sharedCredsEarly = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Services' . DIRECTORY_SEPARATOR . 'Factor' . DIRECTORY_SEPARATOR . 'FactorSharedCredentials.php';
if (is_file($sharedCredsEarly)) {
    try {
        require_once $sharedCredsEarly;
        if (class_exists('\\App\\Services\\Factor\\FactorSharedCredentials', false)) {
            $resolvedApiKey = trim((string) \App\Services\Factor\FactorSharedCredentials::mainUserApiKey());
        }
    } catch (\Throwable $e) {
        $resolvedApiKey = '';
    }
}
if ($resolvedApiKey === '') {
    $resolvedApiKey = trim((string) (getenv('MAIN_USER_API_KEY') ?: getenv('FACTOR_API_KEY') ?: ''));
}

return array(
    'api_key' => $resolvedApiKey,
    'db_host' => trim((string) ($factorDb['hostname'] ?? 'localhost')),
    'db_port' => (int) ($factorDb['port'] ?? 3306),
    'db_name' => trim((string) ($factorDb['database'] ?? '')),
    'db_user' => trim((string) ($factorDb['username'] ?? '')),
    'db_pass' => (string) ($factorDb['password'] ?? ''),
    'db_charset' => 'utf8mb4',
    'db_collation' => 'utf8mb4_unicode_ci',
    'request_timeout_seconds' => max(1, (int) (getenv('MAIN_USER_API_TIMEOUT') ?: 15)),
    'verify_ssl' => filter_var(getenv('MAIN_USER_API_VERIFY_SSL') !== false ? getenv('MAIN_USER_API_VERIFY_SSL') : ($isProduction ? '1' : '0'), FILTER_VALIDATE_BOOLEAN),
    'require_api_key' => true,
);
