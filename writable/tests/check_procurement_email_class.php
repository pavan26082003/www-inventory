<?php
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
define('ENVIRONMENT', 'development');
$_SERVER['HTTP_HOST'] = 'localhost';
chdir(FCPATH);
require realpath(FCPATH . 'app/Config/Paths.php');
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
$app = Config\Services::codeigniter();
$app->initialize();

echo 'class_exists Config\\ProcurementEmail: ' . (class_exists(\Config\ProcurementEmail::class) ? 'yes' : 'no') . PHP_EOL;
try {
    $cfg = new \Config\ProcurementEmail();
    echo 'fromEmail: ' . ($cfg->fromEmail ?? '') . PHP_EOL;
} catch (Throwable $e) {
    echo 'error: ' . $e->getMessage() . PHP_EOL;
}
