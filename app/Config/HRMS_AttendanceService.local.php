<?php

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath((string) $_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(404);
    exit;
}

return array(
    'token' => '3c422cfda02f567284f3eaec3d5372c78ed993288bb4e748c655ac03d65523b7',
);
