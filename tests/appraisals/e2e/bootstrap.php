<?php
/**
 * Lightweight Appraisals E2E bootstrap (no full CI HTTP stack).
 */
$root = dirname(__DIR__, 3);
chdir($root);

if (!function_exists('log_message')) {
    function log_message($level, $message)
    {
        // no-op for CLI harness
    }
}
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SERVER_NAME'] = $_SERVER['SERVER_NAME'] ?? 'localhost';
$_SERVER['REQUEST_URI'] = $_SERVER['REQUEST_URI'] ?? '/';
$_SERVER['REQUEST_METHOD'] = $_SERVER['REQUEST_METHOD'] ?? 'GET';

spl_autoload_register(function ($class) use ($root) {
    $map = array(
        'Config\\' => $root . '/app/Config/',
        'App\\' => $root . '/app/',
        'Api\\' => $root . '/API/',
    );
    foreach ($map as $prefix => $base) {
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) {
            continue;
        }
        $relative = str_replace('\\', '/', substr($class, $len)) . '.php';
        $file = $base . $relative;
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

return $root;