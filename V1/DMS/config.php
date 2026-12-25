<?php
/**
 * DMS -> Universal Main User API configuration.
 * Compatible with PHP 7.4.33.
 */
return array(
    // Universal Main API created earlier.
    // The supplied local installation uses an apostrophe in the directory name,
    // therefore %27 is retained in the default URL.
    'main_user_api_url' => getenv('MAIN_USER_API_URL') ?: 'http://localhost/API/V1/MainAPI%27s/users.php',

    // Must match API/V1/MainAPI's/config.php.
    // Keep this value server-side and never expose it to browser JavaScript.
    'main_user_api_key' => getenv('MAIN_USER_API_KEY') ?: 'bfc1575978ba23d45db5797c94ef6f16d74550f58ac4294f5053869352c930c7',

    // Used only for server-to-server user/users/verify requests.
    'dms_api_key' => getenv('DMS_USER_API_KEY') ?: 'dms_4c73c3a228d54fa683c86d6f05d6701ad2de2503a6f7db58',

    'request_timeout_seconds' => max(1, (int) (getenv('MAIN_USER_API_TIMEOUT') ?: 15)),
    'verify_ssl' => filter_var(getenv('MAIN_USER_API_VERIFY_SSL') ?: '0', FILTER_VALIDATE_BOOLEAN),
    'debug' => filter_var(getenv('DMS_USER_API_DEBUG') ?: '1', FILTER_VALIDATE_BOOLEAN),

    'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', getenv('DMS_USER_API_ALLOWED_ORIGINS') ?: 'http://localhost,http://127.0.0.1')))),
);
