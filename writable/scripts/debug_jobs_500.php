<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');
require dirname(dirname(__DIR__)) . '/tests/appraisals/e2e/bootstrap.php';

use App\Models\HRMS\Recruitment\JobOpeningModel;

try {
    $m = new JobOpeningModel();
    $rows = $m->getJobs(1, array());
    echo "OK rows=" . count($rows) . "\n";
    if (!empty($rows[0])) {
        echo "first keys=" . implode(',', array_keys($rows[0])) . "\n";
        echo "first id=" . ($rows[0]['id'] ?? '?') . " title=" . ($rows[0]['job_title'] ?? '') . "\n";
    }
} catch (Throwable $e) {
    echo "FAIL: " . $e->getMessage() . "\n";
    echo $e->getFile() . ':' . $e->getLine() . "\n";
    echo $e->getTraceAsString() . "\n";
}
