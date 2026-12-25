<?php
/**
 * ERP-owned API config. Secrets from environment / dms-secrets.local.env only.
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

$host = isset($_SERVER['HTTP_HOST']) ? trim((string) $_SERVER['HTTP_HOST']) : 'localhost';
$https = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
$scheme = $https ? 'https' : 'http';
$origin = $scheme . '://' . ($host !== '' ? $host : 'localhost');

return array(
    'api_key' => (static function () {
        $shared = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Services' . DIRECTORY_SEPARATOR . 'Factor' . DIRECTORY_SEPARATOR . 'FactorSharedCredentials.php';
        if (is_file($shared)) {
            require_once $shared;
            if (class_exists('\\App\\Services\\Factor\\FactorSharedCredentials', false)) {
                $key = \App\Services\Factor\FactorSharedCredentials::erpModuleApiKey();
                if ($key === '') {
                    $key = \App\Services\Factor\FactorSharedCredentials::mainUserApiKey();
                }
                if ($key !== '') {
                    return $key;
                }
            }
        }
        return trim((string) (getenv('ERP_MODULE_API_KEY') ?: getenv('ERP_API_KEY') ?: getenv('MAIN_USER_API_KEY') ?: ''));
    })(),
    'db_host' => trim((string) (getenv('ERP_DB_HOST') ?: '127.0.0.1')),
    'db_port' => (int) (getenv('ERP_DB_PORT') ?: 3306),
    'db_name' => trim((string) (getenv('ERP_DB_DATABASE') ?: 'erp_db')),
    'db_user' => trim((string) (getenv('ERP_DB_USERNAME') ?: 'root')),
    'db_pass' => (string) (getenv('ERP_DB_PASSWORD') !== false ? getenv('ERP_DB_PASSWORD') : 'mysql'),
    'factor_identity_url' => trim((string) (getenv('IDENTITY_API_URL') ?: ($origin . '/API/V1/Factor/identity.php'))),
    'factor_membership_url' => trim((string) (getenv('FACTOR_MEMBERSHIP_API_URL') ?: ($origin . '/API/V1/Factor/membership.php'))),
    'factor_users_url' => trim((string) (getenv('MAIN_USER_API_URL') ?: ($origin . '/API/V1/Factor/users.php'))),
    'factor_api_key' => (static function () {
        if (class_exists('\\App\\Services\\Factor\\FactorSharedCredentials', false)) {
            $key = \App\Services\Factor\FactorSharedCredentials::mainUserApiKey();
            if ($key !== '') {
                return $key;
            }
        }
        return trim((string) (getenv('MAIN_USER_API_KEY') ?: getenv('FACTOR_API_KEY') ?: ''));
    })(),
    'control_center_base' => trim((string) (getenv('CONTROL_CENTER_API_BASE') ?: ($origin . '/index.php/api/v1/control-center'))),
    'request_timeout_seconds' => max(1, (int) (getenv('ERP_API_TIMEOUT') ?: 15)),
    'verify_ssl' => filter_var(getenv('ERP_API_VERIFY_SSL') !== false ? getenv('ERP_API_VERIFY_SSL') : ($isProduction ? '1' : '0'), FILTER_VALIDATE_BOOLEAN),
    'require_api_key' => true,
);
