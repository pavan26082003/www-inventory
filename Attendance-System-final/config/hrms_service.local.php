<?php

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath((string) $_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(404);
    exit;
}

return array(
    'enabled' => true,
    'token_hash' => '$2y$10$oYg0JuFHkTUmgA7VhC.SNumIMahNGhRn5SlO6Pe35gyBECgECQqr.',
    'brand_ids' => array(1),
);
