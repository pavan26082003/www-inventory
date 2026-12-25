<?php
/**
 * DMS -> Universal Main User API configuration.
 * Compatible with PHP 7.4.33.
 *
 * API keys come from FactorSharedCredentials. Environment is only a fallback.
 */
$isProduction = (defined('ENVIRONMENT') && ENVIRONMENT === 'production')
    || (strtolower((string) (getenv('CI_ENVIRONMENT') ?: getenv('APP_ENV') ?: '')) === 'production');

$mainKey = '';
$dmsKey = '';

$shared = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Services'
    . DIRECTORY_SEPARATOR . 'Factor' . DIRECTORY_SEPARATOR . 'FactorSharedCredentials.php';
if (is_file($shared)) {
    require_once $shared;
    if (class_exists('\\App\\Services\\Factor\\FactorSharedCredentials', false)) {
        if ($mainKey === '') {
            $mainKey = \App\Services\Factor\FactorSharedCredentials::mainUserApiKey();
        }
        if ($dmsKey === '') {
            $dmsKey = \App\Services\Factor\FactorSharedCredentials::dmsUserApiKey();
        }
    }
}
if ($mainKey === '') {
    $mainKey = 'bfc1575978ba23d45db5797c94ef6f16d74550f58ac4294f5053869352c930c7';
}
if ($dmsKey === '') {
    $dmsKey = 'dms_4c73c3a228d54fa683c86d6f05d6701ad2de2503a6f7db58';
}

return array(
    'main_user_api_url' => getenv('MAIN_USER_API_URL') ?: 'http://localhost/API/V1/MainAPI%27s/users.php',
    'main_user_api_key' => $mainKey,
    'dms_api_key' => $dmsKey,
    'request_timeout_seconds' => max(1, (int) (getenv('MAIN_USER_API_TIMEOUT') ?: 15)),
    'verify_ssl' => filter_var(getenv('MAIN_USER_API_VERIFY_SSL') !== false ? getenv('MAIN_USER_API_VERIFY_SSL') : ($isProduction ? '1' : '0'), FILTER_VALIDATE_BOOLEAN),
    'debug' => filter_var(getenv('DMS_USER_API_DEBUG') !== false ? getenv('DMS_USER_API_DEBUG') : '0', FILTER_VALIDATE_BOOLEAN),
    'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', getenv('DMS_USER_API_ALLOWED_ORIGINS') ?: 'http://localhost,http://127.0.0.1')))),
    'require_api_keys' => true,
);
