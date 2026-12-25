<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);
if (!defined('FCPATH')) {
    define('FCPATH', $root . DIRECTORY_SEPARATOR);
}
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Models\HRMS\HRMSPayrollModel;

$pass = 0;
$fail = 0;
function aps_check(string $label, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . ($detail !== '' ? ' - ' . $detail : '') . PHP_EOL;
    $ok ? $pass++ : $fail++;
}

try {
    $model = new HRMSPayrollModel();
    $db = \Config\HRMS_Database::connect();

    $requiredPaymentColumns = array(
        'payment_date', 'payment_source', 'payment_reference', 'payment_note',
        'payment_marked_by_user_id', 'payment_marked_at'
    );
    $presentColumns = array();
    $columnResult = $db->query("SHOW COLUMNS FROM hrms_payroll_runs");
    while ($columnResult && ($row = $columnResult->fetch_assoc())) {
        $presentColumns[] = (string) $row['Field'];
    }
    aps_check('standalone payment metadata schema', count(array_diff($requiredPaymentColumns, $presentColumns)) === 0);

    $overview = $model->getPayrollOverview(1, '2026-07-01');
    aps_check('historical payroll overview loads', is_array($overview) && ($overview['selectedMonth'] ?? '') === '2026-07-01');

    $records = $model->getPayrollRecordsPageData(1, 12);
    aps_check('records honor requested historical run', (int) ($records['selectedRun']['id'] ?? 0) === 12);

    $crossBrand = $model->getPayrollRunById(2, 12);
    aps_check('payroll run lookup is brand scoped', empty($crossBrand));

    $export = $model->getPayrollRegisterExportData(1, 14);
    aps_check('register export returns employee rows', !empty($export['items']));

    $futureBlocked = false;
    try {
        $model->generatePayrollDraft(1, date('Y-m-01', strtotime('+1 month')), 0);
    } catch (Throwable $e) {
        $futureBlocked = strpos(strtolower($e->getMessage()), 'future') !== false;
    }
    aps_check('future payroll generation is rejected', $futureBlocked);

    $paidRunBlocked = false;
    try {
        $model->generatePayrollDraft(1, '2026-06-01', 0);
    } catch (Throwable $e) {
        $paidRunBlocked = strpos(strtolower($e->getMessage()), 'locked or already paid') !== false;
    }
    aps_check('paid payroll snapshot cannot be rebuilt', $paidRunBlocked);

    $calculator = new ReflectionMethod(HRMSPayrollModel::class, 'calculateEmployeePayroll');
    $calculator->setAccessible(true);
    $baseEmployee = array(
        'id' => 999999, 'employee_code' => 'VERIFY', 'display_name' => 'Verification Employee',
        'attendance_summary_id' => 1, 'monthly_gross' => 31000, 'basic_amount' => 15500,
        'hra_amount' => 6200, 'allowance_amount' => 9300, 'other_earnings_amount' => 0,
        'working_days' => 23, 'payable_days' => 23, 'present_days' => 23,
        'paid_leave_days' => 0, 'unpaid_leave_days' => 0, 'leave_days' => 0,
        'late_days' => 0, 'absent_days' => 0, 'half_days' => 0, 'lop_days' => 0,
        'week_off_days' => 8, 'holiday_days' => 0, 'approved_overtime_minutes' => 0,
        'full_day_overtime_days' => 0, 'weighted_overtime_minutes' => 0,
        'weighted_full_day_overtime_days' => 0, 'joining_date' => '2026-10-01',
        'exit_date' => null, 'pf_enabled' => 0, 'esi_enabled' => 0,
        'professional_tax_enabled' => 0, 'tds_enabled' => 0, 'overtime_enabled' => 0,
        'bonus_enabled' => 0, 'unused_cl_reward_enabled' => 0,
        'statutory_config_json' => null, 'component_config_json' => null,
    );
    $full = $calculator->invoke($model, $baseEmployee, '2026-10-01');
    aps_check('full-month gross is not double-prorated', (float) ($full['earned_gross'] ?? 0) === 31000.0);

    $midMonth = $baseEmployee;
    $midMonth['joining_date'] = '2026-10-16';
    $midMonth['working_days'] = 12;
    $midMonth['payable_days'] = 12;
    $midMonth['present_days'] = 12;
    $prorated = $calculator->invoke($model, $midMonth, '2026-10-01');
    aps_check('mid-month joiner receives explicit proration', abs((float) ($prorated['earned_gross'] ?? 0) - 16000.0) < 0.01);

    $leaveCase = $baseEmployee;
    $leaveCase['payable_days'] = 21;
    $leaveCase['present_days'] = 20;
    $leaveCase['paid_leave_days'] = 1;
    $leaveCase['unpaid_leave_days'] = 2;
    $leaveCase['leave_days'] = 3;
    $leaveCase['lop_days'] = 2;
    $leaveCalc = $calculator->invoke($model, $leaveCase, '2026-10-01');
    aps_check('paid and unpaid leave remain distinct', (float) ($leaveCalc['calculation']['paid_leave_days'] ?? -1) === 1.0 && (float) ($leaveCalc['calculation']['unpaid_leave_days'] ?? -1) === 2.0);
    aps_check('LOP is deducted once', (float) ($leaveCalc['lop_deduction'] ?? 0) > 0 && (float) ($leaveCalc['net_payable'] ?? 0) === (float) ($leaveCalc['earned_gross'] ?? 0) - (float) ($leaveCalc['lop_deduction'] ?? 0));

    $halfDayCase = $baseEmployee;
    $halfDayCase['present_days'] = 22;
    $halfDayCase['payable_days'] = 22.5;
    $halfDayCase['half_days'] = 1;
    $halfDayCase['lop_days'] = 0.5;
    $halfDayCalc = $calculator->invoke($model, $halfDayCase, '2026-10-01');
    aps_check('half-day attendance produces a half-day LOP snapshot', (float) ($halfDayCalc['calculation']['half_days'] ?? 0) === 1.0 && (float) ($halfDayCalc['calculation']['lop_days'] ?? 0) === 0.5);

    $otCase = $baseEmployee;
    $otCase['overtime_enabled'] = 1;
    $otCase['approved_overtime_minutes'] = 120;
    $otCase['weighted_overtime_minutes'] = 240;
    $otCalc = $calculator->invoke($model, $otCase, '2026-10-01');
    aps_check('only approved weighted overtime becomes payable', (float) ($otCalc['overtime_amount'] ?? 0) > 0 && (int) ($otCalc['calculation']['approved_overtime_minutes'] ?? 0) === 120);

    $floorCase = $baseEmployee;
    $floorCase['component_config_json'] = json_encode(array('deductions' => array('other_deduction_amount' => 999999)));
    $floorCalc = $calculator->invoke($model, $floorCase, '2026-10-01');
    aps_check('negative net payable is floored at zero', (float) ($floorCalc['net_payable'] ?? -1) === 0.0 && !empty($floorCalc['calculation']['net_floor_applied']));

    $duplicateRows = 0;
    $result = $db->query(
        "SELECT COUNT(*) AS total FROM (
            SELECT brand_id, payroll_run_id, user_id, COUNT(*) AS c
            FROM hrms_payroll_run_items
            GROUP BY brand_id, payroll_run_id, user_id
            HAVING COUNT(*) > 1
        ) d"
    );
    if ($result && ($row = $result->fetch_assoc())) {
        $duplicateRows = (int) ($row['total'] ?? 0);
    }
    aps_check('no duplicate employee rows inside a payroll run', $duplicateRows === 0, 'duplicates=' . $duplicateRows);

    $payslipFixture = null;
    $payslipResult = $db->query("SELECT id, brand_id, user_id, status FROM hrms_payslips ORDER BY id DESC LIMIT 1");
    if ($payslipResult) {
        $payslipFixture = $payslipResult->fetch_assoc();
    }
    $ownReleasedAccess = false;
    $otherEmployeeBlocked = false;
    if (!empty($payslipFixture)) {
        $db->begin_transaction();
        try {
            $fixtureId = (int) $payslipFixture['id'];
            $fixtureBrand = (int) $payslipFixture['brand_id'];
            $fixtureUser = (int) $payslipFixture['user_id'];
            $db->query("UPDATE hrms_payslips SET status = 'released' WHERE id = " . $fixtureId);
            $ownDetail = $model->getReleasedPayslipDetailForEmployee($fixtureBrand, $fixtureId, $fixtureUser);
            $ownReleasedAccess = (int) ($ownDetail['payslip']['id'] ?? 0) === $fixtureId
                && !array_key_exists('bank_snapshot_json', $ownDetail['summary'] ?? array());
            try {
                $model->getReleasedPayslipDetailForEmployee($fixtureBrand, $fixtureId, $fixtureUser + 1000000);
            } catch (Throwable $e) {
                $otherEmployeeBlocked = true;
            }
        } finally {
            $db->rollback();
        }
    }
    aps_check('employee can read own released payslip through sanitized contract', $ownReleasedAccess);
    aps_check('employee cannot read another employee payslip', $otherEmployeeBlocked);

    $paidIdempotent = $model->markPayrollPaymentDone(1, 11, array('payment_date' => '2026-06-30'), 1);
    aps_check('repeated payment confirmation is idempotent', !empty($paidIdempotent['already_paid']));

    $source = file_get_contents($root . '/app/Models/HRMS/HRMSPayrollModel.php');
    $controller = file_get_contents($root . '/API/V1/HRMS/HRMSPayrollApiController.php');
    $shell = file_get_contents($root . '/HRMS_Assets/js/hrms.js');
    $dashboardModel = file_get_contents($root . '/app/Models/HRMS/HRMSDashboardModel.php');
    $attendanceSource = file_get_contents($root . '/app/Models/HRMS/HRMSAttendanceModel.php');
    aps_check('future month guard is present', strpos($source, 'Payroll cannot be generated for a future month.') !== false);
    aps_check('paid snapshot cannot be recalculated', strpos($source, "['locked', 'sent_to_erp', 'erp_processing', 'paid', 'partially_paid', 'completed']") !== false);
    aps_check('payment action checks required schema', strpos($source, 'Payroll payment metadata schema is incomplete.') !== false);
    aps_check('payslip release verifies paid run', strpos($source, 'Payslips can only be released after payroll payment is confirmed.') !== false);
    aps_check('employee dashboard only selects released payslips', strpos($dashboardModel, "AND status = 'released'") !== false);
    aps_check('employee payslip endpoint is owner scoped', strpos($source, "AND id = ? AND user_id = ? AND status = 'released'") !== false);
    aps_check('payroll preparation does not synthesize missing absences', strpos($attendanceSource, 'Payroll must never manufacture production attendance.') !== false && strpos($attendanceSource, '$dailyRowsEnsured = 0;') !== false);
    aps_check('run detail endpoint requires payroll view permission', strpos($controller, "requireHrmsPermission('payroll', 'view')") !== false);
    aps_check('shell forwards payroll query state', strpos($shell, '"process-payroll"') !== false && strpos($shell, '"payroll-records"') !== false);

    echo 'RESULT pass=' . $pass . ' fail=' . $fail . PHP_EOL;
    exit($fail === 0 ? 0 : 1);
} catch (Throwable $e) {
    fwrite(STDERR, 'FAIL runtime bootstrap: ' . get_class($e) . ' ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
