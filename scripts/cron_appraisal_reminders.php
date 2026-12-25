<?php
/**
 * CLI / cron entry for appraisal reminder delivery.
 * Usage (AMPPS / Windows Task Scheduler / cron):
 *   php scripts/cron_appraisal_reminders.php
 *   php scripts/cron_appraisal_reminders.php --brand=1
 *
 * No fake JS scheduler — this is the only reminder runner.
 */
declare(strict_types=1);

$root = dirname(__DIR__);
chdir($root);

// Bootstrap CodeIgniter 4 when available; otherwise lightweight model bootstrap.
$boot = $root . '/app/Config/Paths.php';
if (is_file($root . '/public/index.php') && is_file($boot)) {
    // Prefer spark-less bootstrap via common ERP path
    define('FCPATH', $root . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR);
    define('ROOTPATH', $root . DIRECTORY_SEPARATOR);
    // Minimal CI bootstrap if present
    $pathsConfig = $root . '/app/Config/Paths.php';
    if (is_file($pathsConfig)) {
        require $pathsConfig;
        $paths = new Config\Paths();
        require rtrim($paths->systemDirectory, '\\/ ') . '/bootstrap.php';
    }
}

require_once $root . '/app/Models/HRMS/HRMSAppraisalsModel.php';

$brandId = 0;
foreach ($argv as $arg) {
    if (strpos($arg, '--brand=') === 0) {
        $brandId = (int) substr($arg, 8);
    }
}

try {
    $model = new \App\Models\HRMS\HRMSAppraisalsModel();
    $result = $model->runAppraisalReminderJob($brandId);
    echo json_encode(array('success' => true, 'result' => $result)) . PHP_EOL;
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, json_encode(array('success' => false, 'message' => $e->getMessage())) . PHP_EOL);
    exit(1);
}
