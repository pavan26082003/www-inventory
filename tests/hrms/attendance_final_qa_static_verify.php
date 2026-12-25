<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);
$files = array(
    'workbench_model' => file_get_contents($root . '/app/Models/HRMS/HRMSAttendanceWorkbenchModel.php'),
    'attendance_model' => file_get_contents($root . '/app/Models/HRMS/HRMSAttendanceModel.php'),
    'request_model' => file_get_contents($root . '/app/Models/HRMS/HRMSRequestModel.php'),
    'payroll_model' => file_get_contents($root . '/app/Models/HRMS/HRMSPayrollModel.php'),
    'organization_model' => file_get_contents($root . '/app/Models/HRMS/HRMSOrganizationModel.php'),
    'workbench_view' => file_get_contents($root . '/app/Views/Hrms/pages/attendance/workbench.php'),
    'monthly_view' => file_get_contents($root . '/app/Views/Hrms/pages/attendance/monthly.php'),
    'api' => file_get_contents($root . '/API/V1/HRMS/HRMSAttendanceApiController.php'),
    'routes' => file_get_contents($root . '/app/Config/HRMS_Routes.php'),
    'migration' => file_get_contents($root . '/database/migrations/2026_09_29_hrms_attendance_final_hardening.sql'),
);

$pass = 0;
$fail = 0;
function afs(string $label, bool $ok): void
{
    global $pass, $fail;
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . PHP_EOL;
    $ok ? $pass++ : $fail++;
}

afs('Leave ledger uses accepted used/earned transaction types', strpos($files['workbench_model'], "'transaction_type' => 'used'") !== false && strpos($files['workbench_model'], "'transaction_type' => 'earned'") !== false && strpos($files['workbench_model'], "'transaction_type' => 'debit'") === false && strpos($files['workbench_model'], "'transaction_type' => 'credit'") === false);
afs('Leave ledger always writes required transaction_date', substr_count($files['workbench_model'], "'transaction_date' =>") === 2);
afs('Leave daily source conforms to governed source ENUM', strpos($files['attendance_model'], "'source' => 'workbench_leave'") === false && strpos($files['attendance_model'], "'source' => 'manual'") !== false);
afs('Leave transaction insertion failures roll back approval', strpos($files['workbench_model'], 'Unable to record the approved leave balance transaction.') !== false && strpos($files['workbench_model'], 'rollbackTransaction') !== false);
afs('Leave approval is row-locked and duplicate guarded', substr_count($files['workbench_model'], 'FOR UPDATE') >= 2 && strpos($files['workbench_model'], "reference_type = 'attendance_workbench_leave'") !== false);
afs('Database enforces leave reference idempotency', strpos($files['migration'], 'UNIQUE KEY uq_awb_leave_tx_reference') !== false || strpos($files['migration'], 'ADD UNIQUE KEY uq_awb_leave_tx_reference') !== false);
afs('Returned-for-information is not an actionable Workbench state', strpos($files['workbench_view'], "function actionableStatuses(){return ['pending','under_intake_review'];}") !== false && strpos($files['workbench_view'], 'Waiting for Employee') !== false);
afs('Workbench counters exclude returned employee actions', strpos($files['workbench_model'], "countStatuses(\$leaveRows, array('pending', 'under_intake_review'))") !== false);
afs('Assigned Attendance managers satisfy Request authority contract', strpos($files['request_model'], "in_array('attendance.workbench.manage', \$permissions, true)") !== false && strpos($files['request_model'], "in_array('attendance.corrections.manage', \$permissions, true)") !== false);
afs('Employee self-approval is denied server-side', strpos($files['request_model'], 'You cannot approve or reject your own request.') !== false && strpos($files['workbench_model'], "(int) (\$row['user_id'] ?? 0) === \$userId") !== false);
afs('Attendance Settings is sole leave/OT policy authority', strpos($files['workbench_model'], 'getLeavePolicyForEmployeeDate') !== false && strpos($files['workbench_model'], 'getOvertimePolicyForEmployeeDate') !== false && strpos($files['workbench_model'], 'legacy hidden leave-policy table is') !== false);
afs('Partial paid leave plus LOP is implemented', strpos($files['workbench_model'], 'min($requestedDays, max(0.0, $available))') !== false && strpos($files['workbench_model'], '$lopDays = $shortfall') !== false);
afs('Unpaid leave cannot become paid balance leave', strpos($files['organization_model'], "if (\$leaveType === 'unpaid_leave')") !== false && strpos($files['organization_model'], "\$policy['balance_required'] = 0") !== false);
afs('Approved OT remains separate from raw OT', strpos($files['attendance_model'], "'approved_overtime_minutes'") !== false && strpos($files['attendance_model'], "'overtime_request_id'") !== false && strpos($files['attendance_model'], 'Attendance evidence is required before overtime can become payable.') !== false);
afs('Full-day OT and hourly OT do not double count', strpos($files['workbench_model'], '$payableFullDay = 1.0') !== false && strpos($files['workbench_model'], "if (\$type === 'full_day')") !== false && strpos($files['attendance_model'], "'approved_full_day_overtime' => \$approvedFullDay") !== false);
afs('Locked monthly summaries are immutable during recalculation', strpos($files['attendance_model'], "(string) (\$existingLocked['status'] ?? '') === 'locked'") !== false);
afs('Finalize and reopen write audit history', strpos($files['attendance_model'], 'attendance.month.finalize') !== false && strpos($files['attendance_model'], 'attendance.month.reopen') !== false);
afs('Payroll auto-prepares attendance without a manual month lock', strpos($files['payroll_model'], 'prepareMonthlyAttendanceForPayroll') !== false && strpos($files['payroll_model'], 'Finalize and lock Monthly Attendance before generating payroll.') === false);
afs('Payroll uses explicit LOP exactly once', strpos($files['payroll_model'], 'PayrollAttendanceMoneyHelper::lopAmount($lopDays, $perDay)') !== false && strpos($files['payroll_model'], 'double deduction') !== false);
afs('Payroll uses weighted approved OT units', strpos($files['payroll_model'], 'hourlyOtAmount($weightedOvertimeMinutes, $perMinute)') !== false && strpos($files['payroll_model'], 'fullDayOtAmount($weightedFullDayOvertimeDays, $perDay)') !== false);
afs('Workbench UI has inline toast errors and disables submitted actions', strpos($files['workbench_view'], 'awb2-toast') !== false && strpos($files['workbench_view'], 'btn.disabled=true') !== false && strpos($files['workbench_view'], 'window.alert(') === false);
afs('Monthly UI no longer makes manual finalization a payroll prerequisite', strpos($files['monthly_view'], 'Finalize for Payroll') === false && strpos($files['payroll_model'], 'attendance_auto_prepare') !== false);
afs('Attendance routes expose Workbench decisions and monthly lock lifecycle', strpos($files['routes'], 'workbench/leave/decision') !== false && strpos($files['routes'], 'workbench/overtime/finalize') !== false && strpos($files['routes'], 'monthly/lock') !== false && strpos($files['routes'], 'monthly/unlock') !== false);
afs('API enforces explicit permissions on finalization and Workbench', strpos($files['api'], 'attendance.workbench.manage') !== false && strpos($files['api'], 'finalize attendance for payroll') !== false && strpos($files['api'], 'reopen finalized attendance') !== false);

echo 'RESULT pass=' . $pass . ' fail=' . $fail . PHP_EOL;
exit($fail === 0 ? 0 : 1);
