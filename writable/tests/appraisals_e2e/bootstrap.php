<?php
/**
 * Minimal Appraisals E2E bootstrap (no full CI kernel).
 * Loads App\ / Config\ classes used by appraisal domain services.
 */
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');
date_default_timezone_set('Asia/Kolkata');

$ROOT = 'c:/Program Files/Ampps/www';

if (!function_exists('log_message')) {
    function log_message($level, $message)
    {
        // no-op for CLI harness
    }
}

spl_autoload_register(function ($class) use ($ROOT) {
    $map = array(
        'App\\' => $ROOT . '/app/',
        'Config\\' => $ROOT . '/app/Config/',
        'Api\\' => $ROOT . '/API/',
    );
    foreach ($map as $prefix => $base) {
        if (strpos($class, $prefix) !== 0) {
            continue;
        }
        $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
        $file = $base . $relative . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

// Ensure HRMS DB ping works early.
\Config\HRMS_Database::connect();
