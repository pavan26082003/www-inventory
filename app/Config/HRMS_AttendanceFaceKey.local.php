<?php

/**
 * Private biometric face encryption key for this environment.
 * Upload once to the server. Do not remix into public Assets zips.
 */

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath((string) $_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(404);
    exit;
}

return array(
    'key_base64' => 'WaGq1icHt5sQAj8Y8BDCHOws9OSSGpV/CrsuRicNh4Q=',
);