<?php
$root = require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';
use App\Models\HRMS\HRMSSelfAttendanceModel;
use Config\HRMS_Database;

$db = HRMS_Database::connect();
$model = new HRMSSelfAttendanceModel();
$brandId = 1;
$today = date('Y-m-d');
$ids = [3,4,5,7,8,41,53];
foreach ($ids as $uid) {
    $ctx = $model->getContext($brandId, $uid, $today);
    echo "user=$uid eligible=" . (!empty($ctx['eligible']) ? 'yes' : 'no')
        . " tables_ready=" . (!empty($ctx['tables_ready']) ? 'yes' : 'no')
        . " mode=" . ($ctx['mode'] ?? '')
        . " next=" . ($ctx['today']['next_action'] ?? '')
        . " msg=" . substr((string)($ctx['message'] ?? ''), 0, 80) . PHP_EOL;
}
