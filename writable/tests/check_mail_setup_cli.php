<?php
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
define('ENVIRONMENT', 'development');
$_SERVER['HTTP_HOST'] = 'localhost';
chdir(FCPATH);
spl_autoload_register(function ($class) {
    $map = array('Config\\' => FCPATH . 'app/Config/', 'App\\' => FCPATH . 'app/');
    foreach ($map as $prefix => $base) {
        if (strpos($class, $prefix) !== 0) continue;
        $file = $base . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) { require_once $file; return true; }
    }
    return false;
});

use App\Services\procurement\ProcurementPaymentAdviceService;

$ref = new ReflectionClass(ProcurementPaymentAdviceService::class);
$m = $ref->getMethod('resolveMailTransportAndIdentity');
$m->setAccessible(true);
$setup = $m->invoke(null, 1);
echo json_encode($setup, JSON_PRETTY_PRINT) . PHP_EOL;
