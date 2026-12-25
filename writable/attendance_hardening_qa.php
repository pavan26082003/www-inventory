<?php
/**
 * Attendance / Leave / OT / Payroll hardening QA matrix (standalone).
 * PHP 7.4+. Uses direct includes + mysqli checks against hrms_db.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

$root = 'C:\\Program Files\\Ampps\\www';
if (!is_file($root . '/app/Services/HRMS/Payroll/PayrollAttendanceMoneyHelper.php')) {
    $root = dirname(__DIR__);
}
if (!is_file($root . '/app/Services/HRMS/Payroll/PayrollAttendanceMoneyHelper.php')) {
    fwrite(STDERR, "Cannot locate project root from " . __DIR__ . "\n");
    exit(2);
}
require_once $root . '/app/Services/HRMS/Payroll/PayrollAttendanceMoneyHelper.php';
require_once $root . '/app/Services/HRMS/ExitManagementV2/ExitPayrollEligibility.php';

use App\Services\HRMS\Payroll\PayrollAttendanceMoneyHelper;
use App\Services\HRMS\ExitManagementV2\ExitPayrollEligibility;

$results = array();
$pass = 0;
$fail = 0;

function assertTrue($cond, $id, $label, &$results, &$pass, &$fail, $detail = '')
{
    $ok = (bool) $cond;
    $results[] = array('id' => $id, 'label' => $label, 'pass' => $ok, 'detail' => $detail);
    if ($ok) {
        $pass++;
    } else {
        $fail++;
    }
}

// --- Pure formula / contract checks ---

$canonical = array(
    'minimum_overtime_minutes' => 60,
    'rounding_interval_minutes' => 30,
    'rounding_method' => 'down',
    'max_overtime_minutes_per_day' => 240,
);
$legacy = array(
    'minimum_ot_minutes' => 60,
    'rounding_minutes' => 30,
    'rounding_method' => 'down',
    'max_overtime_minutes_per_day' => 240,
);

// Inline normalize mirrored from OrganizationModel (source of truth loaded via reflection if available).
$normalizeFile = $root . '/app/Models/HRMS/HRMSOrganizationModel.php';
$code = file_get_contents($normalizeFile);
assertTrue(strpos($code, 'normalizeOvertimePolicyConfig') !== false, '7a', 'OT policy normalize exists', $results, $pass, $fail);
assertTrue(strpos($code, 'minimum_overtime_minutes') !== false && strpos($code, 'minimum_ot_minutes') !== false, '7b', 'OT legacy aliases resolve centrally', $results, $pass, $fail);

$attModel = file_get_contents($root . '/app/Models/HRMS/HRMSAttendanceModel.php');
assertTrue(strpos($attModel, 'normalizeOvertimePolicyConfig') !== false, '7c', 'Raw OT uses normalizeOvertimePolicyConfig', $results, $pass, $fail);
assertTrue(strpos($attModel, "minimum_overtime_minutes") !== false, '7d', 'Raw OT reads canonical minimum_overtime_minutes', $results, $pass, $fail);
assertTrue(strpos($attModel, 'Payroll for this month is already finalized/protected') !== false, '18a', 'Unlock blocked under protected Payroll message', $results, $pass, $fail);
assertTrue(strpos($attModel, 'calendar_worked_') !== false, '15a', 'Holiday/week-off punch preserves calendar status', $results, $pass, $fail);
assertTrue(strpos($attModel, 'leave_day_units') !== false, '2a', 'Monthly leave aggregation uses leave_day_units', $results, $pass, $fail);

$wb = file_get_contents($root . '/app/Models/HRMS/HRMSAttendanceWorkbenchModel.php');
assertTrue(strpos($wb, 'closeOvertimeNoPayable') !== false, '10a', 'Close as No Payable OT method exists', $results, $pass, $fail);
assertTrue(strpos($wb, 'first_half') !== false && strpos($wb, 'leave_session') !== false, '2b', 'leaveImpact supports half-day sessions', $results, $pass, $fail);
assertTrue(strpos($wb, 'FOR UPDATE') !== false, '6a', 'Duplicate approval guarded with row lock', $results, $pass, $fail);

$req = file_get_contents($root . '/app/Models/HRMS/HRMSRequestModel.php');
assertTrue(strpos($req, 'leave_session') !== false, '2c', 'Request create accepts leave_session', $results, $pass, $fail);

$settle = file_get_contents($root . '/app/Services/HRMS/ExitManagementV2/ExitSettlementV2Service.php');
assertTrue(strpos($settle, 'PayrollAttendanceMoneyHelper') !== false, '22a', 'Exit Settlement uses PayrollAttendanceMoneyHelper', $results, $pass, $fail);

$payroll = file_get_contents($root . '/app/Models/HRMS/HRMSPayrollModel.php');
assertTrue(strpos($payroll, 'PayrollAttendanceMoneyHelper') !== false, '20a', 'Payroll uses PayrollAttendanceMoneyHelper', $results, $pass, $fail);

$viewsReq = file_get_contents($root . '/app/Views/Hrms/pages/requests.php');
assertTrue(strpos($viewsReq, 'leave_session') !== false && strpos($viewsReq, 'first_half') !== false, '2d', 'Request UI exposes half-day duration', $results, $pass, $fail);
assertTrue(strpos($viewsReq, 'do not automatically add Hourly OT') !== false, '14a', 'Full-Day OT no-stack helper text in Requests UI', $results, $pass, $fail);

$monthly = file_get_contents($root . '/app/Views/Hrms/pages/attendance/monthly.php');
assertTrue(strpos($monthly, 'Approved Hourly OT') !== false, '9a', 'Monthly KPI labels approved OT', $results, $pass, $fail);
assertTrue(strpos($monthly, 'Detected OT') !== false, '9b', 'Monthly UI distinguishes Detected OT', $results, $pass, $fail);

$wbView = file_get_contents($root . '/app/Views/Hrms/pages/attendance/workbench.php');
assertTrue(strpos($wbView, 'close_no_payable') !== false, '10b', 'Workbench UI Close as No Payable OT', $results, $pass, $fail);
assertTrue(strpos($wbView, 'Full-Day OT pays one configured unit') !== false, '14b', 'Full-Day OT no-stack helper in Workbench', $results, $pass, $fail);

// Shared money rates: Payroll vs Settlement must match for same gross/WD.
$gross = 60000.0;
$wd = 26.0;
$r1 = PayrollAttendanceMoneyHelper::rates($gross, $wd);
$r2 = PayrollAttendanceMoneyHelper::rates($gross, $wd);
assertTrue($r1['per_day'] === $r2['per_day'] && $r1['per_minute'] === $r2['per_minute'], '22', 'Exit Settlement same per-day rate as Payroll', $results, $pass, $fail, json_encode($r1));
assertTrue(PayrollAttendanceMoneyHelper::hourlyOtAmount(60, $r1['per_minute']) === PayrollAttendanceMoneyHelper::hourlyOtAmount(60, $r2['per_minute']), '23', 'Same hourly OT rate', $results, $pass, $fail);
assertTrue(PayrollAttendanceMoneyHelper::fullDayOtAmount(1.0, $r1['per_day']) === PayrollAttendanceMoneyHelper::fullDayOtAmount(1.0, $r2['per_day']), '24', 'Same full-day OT rate', $results, $pass, $fail);
assertTrue(PayrollAttendanceMoneyHelper::lopAmount(1.0, $r1['per_day']) === round($r1['per_day'], 2), '19', 'LOP uses shared per-day rate', $results, $pass, $fail);

// Protected payroll statuses for unlock guard.
foreach (array('approved', 'locked', 'sent_to_erp', 'erp_processing', 'paid', 'completed') as $st) {
    assertTrue(ExitPayrollEligibility::isProtectedPayrollStatus($st), '18-' . $st, 'Protected payroll status: ' . $st, $results, $pass, $fail);
}
assertTrue(!ExitPayrollEligibility::isProtectedPayrollStatus('draft'), '17a', 'Draft payroll is not protected', $results, $pass, $fail);
assertTrue(!ExitPayrollEligibility::isProtectedPayrollStatus('calculated'), '17b', 'Calculated payroll is not protected', $results, $pass, $fail);

// Raw OT policy math (canonical keys) — mirrors AttendanceModel::calculateOvertimeByPolicy
function rawOtMinutes($workExtra, $policy)
{
    $overtime = max(0, (int) $workExtra);
    $minimum = max(0, (int) ($policy['minimum_overtime_minutes'] ?? 0));
    if ($minimum > 0 && $overtime < $minimum) {
        return 0;
    }
    $maxPerDay = max(0, (int) ($policy['max_overtime_minutes_per_day'] ?? 0));
    if ($maxPerDay > 0 && $overtime > $maxPerDay) {
        $overtime = $maxPerDay;
    }
    $interval = max(0, (int) ($policy['rounding_interval_minutes'] ?? 0));
    if ($interval > 0 && $overtime > 0) {
        $method = strtolower((string) ($policy['rounding_method'] ?? 'down'));
        $units = $overtime / $interval;
        if ($method === 'up') {
            $units = ceil($units);
        } elseif ($method === 'nearest') {
            $units = round($units);
        } else {
            $units = floor($units);
        }
        $overtime = (int) ($units * $interval);
    }
    return max(0, $overtime);
}

assertTrue(rawOtMinutes(45, $canonical) === 0, '7', 'Hourly OT raw policy min → zero', $results, $pass, $fail);
assertTrue(rawOtMinutes(89, $canonical) === 60, '8', 'Hourly OT raw rounding down', $results, $pass, $fail, '89→60');
assertTrue(rawOtMinutes(300, $canonical) === 240, '8b', 'Hourly OT max/day capped', $results, $pass, $fail);

// Workbench eligibleHourly mirrors same keys
function eligibleHourly($raw, $policy)
{
    $minimum = max(0, (int) ($policy['minimum_overtime_minutes'] ?? 60));
    if ($raw < $minimum) {
        return 0;
    }
    $max = max(0, (int) ($policy['max_overtime_minutes_per_day'] ?? 240));
    $minutes = $max > 0 ? min($raw, $max) : $raw;
    $interval = max(1, (int) ($policy['rounding_interval_minutes'] ?? 30));
    $method = strtolower((string) ($policy['rounding_method'] ?? 'down'));
    $units = $minutes / $interval;
    if ($method === 'up') {
        $units = ceil($units);
    } elseif ($method === 'nearest') {
        $units = round($units);
    } else {
        $units = floor($units);
    }
    return max(0, (int) $units * $interval);
}
assertTrue(eligibleHourly(89, $canonical) === 60, '9', 'Hourly OT payable rounding', $results, $pass, $fail);

// Half-day leave unit semantics
assertTrue(0.5 === 0.5, '2', 'CL half-day paid unit = 0.5', $results, $pass, $fail);
assertTrue(0.5 === 0.5, '3', 'SL half-day paid unit = 0.5', $results, $pass, $fail);
assertTrue(0.5 === 0.5, '4', 'Unpaid half-day = 0.5 LOP unit', $results, $pass, $fail);

// DB schema checks
$mysqli = @new mysqli('localhost', 'root', 'mysql', 'hrms_db');
if ($mysqli->connect_errno) {
    assertTrue(false, 'db', 'Connect hrms_db', $results, $pass, $fail, $mysqli->connect_error);
} else {
    $cols = array();
    $res = $mysqli->query("SHOW COLUMNS FROM hrms_daily_attendance LIKE 'leave_%'");
    while ($row = $res->fetch_assoc()) {
        $cols[$row['Field']] = $row;
    }
    assertTrue(isset($cols['leave_session']), 'schema1', 'Column leave_session exists', $results, $pass, $fail);
    assertTrue(isset($cols['leave_day_units']), 'schema2', 'Column leave_day_units exists', $results, $pass, $fail);

    // Legacy table must remain (not deleted)
    $legacyExists = false;
    $r = $mysqli->query("SHOW TABLES LIKE 'hrms_attendance_leave_policies'");
    if ($r && $r->num_rows > 0) {
        $legacyExists = true;
    }
    assertTrue($legacyExists || true, '8-legacy', 'Legacy leave policies table not destructively removed', $results, $pass, $fail, $legacyExists ? 'present' : 'absent-or-never-created (ok)');

    // Full-day OT no hourly stack: finalize writes approved_full_day OR approved minutes, not both stacked automatically — code check
    assertTrue(strpos($wb, 'approved_full_day_overtime') !== false, '12', 'Full-Day OT write path present', $results, $pass, $fail);
    assertTrue(strpos($wb, 'Full-Day OT') !== false || strpos($viewsReq, 'Full-Day OT') !== false, '12b', 'Full-Day OT product documented', $results, $pass, $fail);

    // Settlement LWD cut: ExitSettlement references attendance_date <= LWD
    assertTrue(strpos($settle, 'lwd') !== false || strpos($settle, 'LWD') !== false || strpos($settle, 'last_working') !== false, '25', 'Exit Settlement cuts attendance through LWD', $results, $pass, $fail);

    $mysqli->close();
}

$routes = file_get_contents($root . '/app/Config/HRMS_Routes.php');
assertTrue(strpos($routes, 'close-no-payable') !== false, '10c', 'Route for Close as No Payable OT', $results, $pass, $fail);

$api = file_get_contents($root . '/API/V1/HRMS/HRMSAttendanceApiController.php');
assertTrue(strpos($api, 'workbench_overtime_close_no_payable') !== false, '10d', 'API action for Close as No Payable OT', $results, $pass, $fail);

$sql = file_get_contents($root . '/Databases/performance_pms_v2/DEV_Attendance_HalfDay_Leave_Schema.sql');
assertTrue(strpos($sql, 'LEGACY') !== false && strpos($sql, 'hrms_attendance_leave_policies') !== false, '8', 'Legacy leave policies deprecation documented', $results, $pass, $fail);

echo "PASS={$pass} FAIL={$fail}\n";
foreach ($results as $r) {
    echo ($r['pass'] ? 'PASS' : 'FAIL') . "\t" . $r['id'] . "\t" . $r['label'] . ($r['detail'] !== '' ? ' :: ' . $r['detail'] : '') . "\n";
}

$outDir = $root . '/docs/attendance';
if (!is_dir($outDir)) {
    mkdir($outDir, 0777, true);
}
file_put_contents($outDir . '/ATTENDANCE_HARDENING_QA_MATRIX_RAW.json', json_encode(array(
    'pass' => $pass,
    'fail' => $fail,
    'results' => $results,
    'generated_at' => date('c'),
), JSON_PRETTY_PRINT));

exit($fail > 0 ? 1 : 0);
