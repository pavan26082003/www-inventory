<?php

/**
 * Host opt-in for Face Attendance Test (efactor / staging-style access).
 * Upload with the combined face patch. Keep private.
 */

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath((string) $_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(404);
    exit;
}

return array(
    'enabled' => true,
    'scope' => 'staging',
);