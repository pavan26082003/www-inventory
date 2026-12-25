<?php
$root = 'C:/Program Files/Ampps/www';
$config = $root . '/app/Config/HRMS_Storage.php';
$service = $root . '/app/Services/HRMS/HRMSStorageService.php';
echo 'CONFIG exists=' . (is_file($config) ? 'yes' : 'no') . PHP_EOL;
echo 'SERVICE exists=' . (is_file($service) ? 'yes' : 'no') . PHP_EOL;
require $config;
require $service;

$s = new App\Services\HRMS\HRMSStorageService();
echo 'ROOT=' . $s->root() . PHP_EOL;
$k = $s->employeeKey(117, 'appraisals', 'letters/42/letter.pdf');
echo 'KEY=' . $k . PHP_EOL;
echo 'ABS=' . $s->absolutePath($k) . PHP_EOL;
echo 'URL=' . $s->publicUrlPath($k) . PHP_EOL;
$s->ensureDirectory($s->employeeKey(117, 'other', '_probe'));
echo "ensureDirectory: OK\n";
