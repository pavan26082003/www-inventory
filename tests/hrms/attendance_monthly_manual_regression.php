<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);
$monthly = (string) file_get_contents($root . '/app/Views/Hrms/pages/attendance/monthly.php');
$manual = (string) file_get_contents($root . '/app/Views/Hrms/pages/attendance/manual.php');
$api = (string) file_get_contents($root . '/API/V1/HRMS/HRMSAttendanceApiController.php');
$model = (string) file_get_contents($root . '/app/Models/HRMS/HRMSAttendanceModel.php');

$pass = 0;
$fail = 0;

function att_check(string $label, bool $ok): void
{
    global $pass, $fail;
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . PHP_EOL;
    if ($ok) {
        $pass++;
    } else {
        $fail++;
    }
}

$panelAt = strpos($manual, 'data-ma-correction-panel');
$pageClose = $panelAt === false ? false : strpos($manual, '</section>', $panelAt);
$scriptAt = strpos($manual, '<script>');
att_check(
    'Manual correction dialog is inside the page root',
    $panelAt !== false && $pageClose !== false && $scriptAt !== false && $panelAt < $pageClose && $pageClose < $scriptAt
);
att_check(
    'Manual emergency listener is not attached to a missing node',
    strpos($manual, "if(emergencySubmit){") !== false
);
att_check(
    'Monthly list does not copy the ERP user_id onto monthly-data',
    strpos($monthly, "['user_id','appuser'") === false && strpos($monthly, 'p.employee_id=userId') !== false
);
att_check(
    'Monthly API enters detail only for employee_id',
    strpos($api, "\$employeeId = \$this->positiveInt(\$filters['employee_id'] ?? null);") !== false
    && strpos($api, "\$filters['user_id'] = 0;") !== false
);
att_check(
    'Empty device sync does not auto-classify the workforce as absent',
    strpos($model, '$receivedEvents = (int) ($summary[\'rows_received\'] ?? 0) > 0;') !== false
    && strpos($model, 'if ($completedCompanies > 0 && $failedCompanies === 0 && $receivedEvents)') !== false
);
att_check(
    'Manual history reads base tables instead of the definer view',
    strpos($model, 'FROM {$itemsTable} mai') !== false
    && strpos($model, "SELECT *\n            FROM {\$viewTable}") === false
);

define('FCPATH', $root . DIRECTORY_SEPARATOR);
chdir($root);
require $root . '/app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

$attendance = new \App\Models\HRMS\HRMSAttendanceModel();
$manualRows = $attendance->getManualAttendanceEmployees(array(
    'brand_id' => 1,
    'date' => '2026-10-11',
    'limit' => 500,
    'offset' => 0,
));
$unmarked = 0;
$includesFutureJoiner = false;
foreach ($manualRows as $row) {
    if ((string) ($row['current_status'] ?? '') === 'not_marked' && empty($row['daily_attendance_id'])) {
        $unmarked++;
    }
    if ((int) ($row['user_id'] ?? 0) === 3301) {
        $includesFutureJoiner = true;
    }
}
att_check(
    'Manual attendance lists eligible employees with no daily row',
    count($manualRows) > 0 && $unmarked > 0 && $includesFutureJoiner === false
);

$detailFailed = false;
try {
    $attendance->getMonthlyAttendanceDetail(array(
        'brand_id' => 1,
        'month' => '2026-09-01',
        'user_id' => 177,
    ));
} catch (RuntimeException $e) {
    $detailFailed = strpos($e->getMessage(), 'Employee was not found') !== false;
}
att_check('ERP login id 177 is not an HRMS employee id', $detailFailed);

$august = $attendance->getMonthlyAttendanceDetail(array(
    'brand_id' => 1,
    'month' => '2026-08-01',
    'user_id' => 92,
));
$october = $attendance->getMonthlyAttendanceDetail(array(
    'brand_id' => 1,
    'month' => '2026-10-01',
    'user_id' => 92,
));
att_check(
    'August and October employee detail load from HRMS rows',
    count($august['days'] ?? array()) === 31 && count($october['days'] ?? array()) === 31 && (int) ($august['employee']['user_id'] ?? 0) === 92
);

echo PHP_EOL . $pass . ' passed, ' . $fail . ' failed' . PHP_EOL;
exit($fail > 0 ? 1 : 0);
