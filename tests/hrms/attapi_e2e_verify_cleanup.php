<?php
/**
 * Verify ATTAPI_E2E leftovers are gone.
 */
$root = require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';

use Config\HRMS_Database;

$prefix = 'ATTAPI_E2E_20260825_';
$factor = 919991025;
$db = HRMS_Database::connect();

$checks = array(
    'hrms_users' => "SELECT COUNT(*) AS c FROM hrms_users WHERE employee_code LIKE '{$prefix}%' OR factor_user_id={$factor}",
    'hrms_attendance_punches' => "SELECT COUNT(*) AS c FROM hrms_attendance_punches WHERE device_identifier LIKE '{$prefix}%' OR external_punch_id LIKE '%{$prefix}%'",
    'hrms_daily_attendance' => "SELECT COUNT(*) AS c FROM hrms_daily_attendance da INNER JOIN hrms_users u ON u.id=da.user_id WHERE u.employee_code LIKE '{$prefix}%' OR u.factor_user_id={$factor}",
    'hrms_external_attendance_imports' => "SELECT COUNT(*) AS c FROM hrms_external_attendance_imports WHERE external_record_id LIKE '{$prefix}%' OR external_employee_id='" . $factor . "'",
    'hrms_monthly_attendance_summaries' => "SELECT COUNT(*) AS c FROM hrms_monthly_attendance_summaries ms INNER JOIN hrms_users u ON u.id=ms.user_id WHERE u.employee_code LIKE '{$prefix}%' OR u.factor_user_id={$factor}",
    'hrms_external_device_mappings' => "SELECT COUNT(*) AS c FROM hrms_external_device_mappings WHERE external_device_id LIKE '{$prefix}%'",
    'hrms_user_shift_assignments' => "SELECT COUNT(*) AS c FROM hrms_user_shift_assignments usa INNER JOIN hrms_users u ON u.id=usa.user_id WHERE u.employee_code LIKE '{$prefix}%' OR u.factor_user_id={$factor}",
);

$total = 0;
foreach ($checks as $table => $sql) {
    $c = (int) ($db->query($sql)->fetch_assoc()['c'] ?? 0);
    $total += $c;
    echo $table . '=' . $c . PHP_EOL;
}
echo 'TOTAL_REMAINING=' . $total . PHP_EOL;
exit($total === 0 ? 0 : 1);
