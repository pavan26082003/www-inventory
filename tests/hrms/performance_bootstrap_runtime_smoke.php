<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
if (!defined('FCPATH')) { define('FCPATH', $root . DIRECTORY_SEPARATOR); }
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Models\HRMS\Performance\PerformanceModel;

try {
    $model = new PerformanceModel();
    $brandId = 1;
    $payload = array(
        'foundation' => $model->foundationStatus($brandId),
        'periods' => $model->listPeriods($brandId),
        'bands' => $model->listBands($brandId, false),
        'review_types' => $model->listReviewTypes($brandId),
        'settings' => $model->getSettings($brandId),
        'employees' => $model->listEmployees($brandId, 1000),
        'frameworks' => $model->listFrameworks($brandId),
        'review_models' => $model->listReviewModels($brandId),
        'recommendations' => $model->listRecommendations($brandId),
        'outcomes' => $model->listOutcomes($brandId),
    );
    foreach ($payload as $key => $value) {
        if (!is_array($value)) { throw new RuntimeException($key . ' did not return an array.'); }
        echo 'PASS bootstrap:' . $key . ' count=' . count($value) . PHP_EOL;
    }
    echo 'RESULT pass=10 fail=0' . PHP_EOL;
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, 'FAIL bootstrap runtime: ' . get_class($e) . ' ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
