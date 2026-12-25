<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);
if (!defined('FCPATH')) define('FCPATH', $root . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Models\HRMS\HRMSAttendanceModel;
use App\Models\HRMS\HRMSAttendanceWorkbenchModel;
use App\Models\HRMS\HRMSPayrollModel;
use Config\HRMS_Database;

$passed = 0;
$failed = 0;
function afqCheck(string $scenario, bool $ok, string $actual = ''): void
{
    global $passed, $failed;
    echo ($ok ? 'PASS ' : 'FAIL ') . $scenario . ($actual !== '' ? ' - ' . $actual : '') . PHP_EOL;
    $ok ? $passed++ : $failed++;
}
function afqOne(mysqli $db, string $sql): array
{
    $result = $db->query($sql);
    if (!$result) throw new RuntimeException($db->error . ' SQL=' . $sql);
    $row = $result->fetch_assoc() ?: array();
    $result->free();
    return $row;
}
function afqVal(mysqli $db, $value): string
{
    if ($value === null) return 'NULL';
    if (is_int($value) || is_float($value)) return (string) $value;
    return "'" . $db->real_escape_string((string) $value) . "'";
}
function afqInsert(mysqli $db, string $table, array $data): int
{
    $columns = array_keys($data);
    $values = array_map(static function ($value) use ($db) { return afqVal($db, $value); }, array_values($data));
    $sql = 'INSERT INTO ' . $table . ' (`' . implode('`,`', $columns) . '`) VALUES (' . implode(',', $values) . ')';
    if (!$db->query($sql)) throw new RuntimeException($db->error . ' SQL=' . $sql);
    return (int) $db->insert_id;
}
function afqDelete(mysqli $db, string $sql): void
{
    if (!$db->query($sql)) throw new RuntimeException($db->error . ' SQL=' . $sql);
}
function afqRequest(mysqli $db, int $userId, string $code, string $type, string $from, string $to, array $payload, string $assignedType = 'hr', ?int $assignedUser = null): int
{
    return afqInsert($db, 'hrms_requests', array(
        'brand_id' => 1,
        'branch_id' => 1,
        'department_id' => 68,
        'user_id' => $userId,
        'request_type' => $type,
        'request_code' => $code,
        'title' => '[ATTENDANCE FINAL QA] ' . $code,
        'description' => 'Deterministic Attendance final QA fixture; safe to remove.',
        'from_date' => $from,
        'to_date' => $to,
        'request_payload' => json_encode($payload),
        'status' => 'pending',
        'requested_by_user_id' => $userId,
        'assigned_to_type' => $assignedType,
        'assigned_to_user_id' => $assignedUser,
        'created_at' => date('Y-m-d H:i:s'),
        'updated_at' => date('Y-m-d H:i:s'),
    ));
}
function afqCleanup(mysqli $db): void
{
    $ids = array();
    $result = $db->query("SELECT id FROM hrms_requests WHERE brand_id=1 AND request_code LIKE 'ATT-QA-203001-%'");
    if ($result) {
        while ($row = $result->fetch_assoc()) $ids[] = (int) $row['id'];
        $result->free();
    }
    if (!empty($ids)) {
        $in = implode(',', $ids);
        afqDelete($db, "DELETE FROM hrms_request_notes WHERE brand_id=1 AND request_id IN ({$in})");
        afqDelete($db, "DELETE FROM hrms_leave_transactions WHERE brand_id=1 AND reference_type='attendance_workbench_leave' AND reference_id IN ({$in})");
        afqDelete($db, "DELETE FROM hrms_audit_logs WHERE brand_id=1 AND module_key='attendance' AND record_table='hrms_requests' AND record_id IN ({$in})");
    }
    afqDelete($db, "DELETE FROM hrms_requests WHERE brand_id=1 AND request_code LIKE 'ATT-QA-203001-%'");
    afqDelete($db, "DELETE n FROM hrms_attendance_correction_notes n INNER JOIN hrms_attendance_corrections c ON c.id=n.correction_id WHERE c.brand_id=1 AND c.reason LIKE '[ATTENDANCE FINAL QA]%'");
    afqDelete($db, "DELETE FROM hrms_attendance_corrections WHERE brand_id=1 AND reason LIKE '[ATTENDANCE FINAL QA]%'");
    afqDelete($db, "DELETE FROM hrms_leave_transactions WHERE brand_id=1 AND user_id=3226 AND transaction_date BETWEEN '2030-01-01' AND '2030-01-31'");
    afqDelete($db, "DELETE FROM hrms_leave_balances WHERE brand_id=1 AND user_id=3226 AND balance_year=2030");
    afqDelete($db, "DELETE FROM hrms_daily_attendance WHERE brand_id=1 AND attendance_date='2030-01-31'");
    afqDelete($db, "DELETE FROM hrms_daily_attendance WHERE brand_id=1 AND user_id=3226 AND attendance_date BETWEEN '2030-01-01' AND '2030-01-30'");
    afqDelete($db, "DELETE FROM hrms_monthly_attendance_summaries WHERE brand_id=1 AND attendance_month='2030-01-01'");
    afqDelete($db, "DELETE FROM hrms_org_calendar_events WHERE brand_id=1 AND event_code='ATT-QA-HOLIDAY-20300124'");
    $set = afqOne($db, "SELECT id FROM hrms_org_rule_sets WHERE brand_id=1 AND rule_set_code='ATT_QA_EMPLOYEE_2030' LIMIT 1");
    if (!empty($set['id'])) {
        $setId = (int) $set['id'];
        afqDelete($db, "DELETE FROM hrms_org_rules WHERE brand_id=1 AND rule_set_id={$setId}");
        afqDelete($db, "DELETE FROM hrms_org_rule_sets WHERE brand_id=1 AND id={$setId}");
    }
    afqDelete($db, "DELETE FROM hrms_audit_logs WHERE brand_id=1 AND module_key='attendance' AND action_key IN ('attendance.month.finalize','attendance.month.reopen') AND JSON_UNQUOTE(JSON_EXTRACT(new_data,'$.attendance_month'))='2030-01-01'");
}

$db = HRMS_Database::connect();
$employeeId = 3226;
$actorId = 1;
$managerId = 3223;
$context = array('brand_id' => 1, 'hrms_user_id' => $actorId, 'user_id' => $actorId, 'user_type' => 'brand_admin', 'role_keys' => array('brand_admin'), 'permissions' => array('*'));
$attendance = new HRMSAttendanceModel();
$workbench = new HRMSAttendanceWorkbenchModel();
$payroll = new HRMSPayrollModel();

try {
    afqCleanup($db);

    $setId = afqInsert($db, 'hrms_org_rule_sets', array(
        'brand_id' => 1, 'user_id' => $employeeId, 'rule_set_code' => 'ATT_QA_EMPLOYEE_2030',
        'rule_set_name' => 'Attendance Final QA Employee Policy', 'scope_type' => 'employee', 'priority' => 999,
        'effective_from' => '2030-01-01', 'effective_to' => '2030-01-31', 'status' => 'active',
        'notes' => 'Deterministic Attendance final QA fixture.', 'created_by_user_id' => $actorId, 'created_at' => date('Y-m-d H:i:s'),
    ));
    $leaveConfig = array(
        'casual_leave_enabled' => 1, 'casual_leave_is_paid' => 1, 'casual_leave_balance_required' => 1,
        'casual_leave_annual_entitlement' => 2, 'casual_leave_monthly_accrual' => 0,
        'casual_leave_carry_forward' => 0, 'casual_leave_max_carry_forward' => 0,
        'casual_leave_lop_after_exhaustion' => 1, 'casual_leave_allow_half_day' => 1, 'casual_leave_requires_approval' => 1,
        'sick_leave_enabled' => 1, 'sick_leave_is_paid' => 1, 'sick_leave_balance_required' => 1,
        'sick_leave_annual_entitlement' => 12, 'sick_leave_monthly_accrual' => 0, 'sick_leave_lop_after_exhaustion' => 1,
        'unpaid_leave_enabled' => 1, 'unpaid_leave_is_paid' => 0, 'unpaid_leave_balance_required' => 0,
        'unpaid_leave_lop_after_exhaustion' => 1, 'unpaid_leave_requires_approval' => 1,
    );
    afqInsert($db, 'hrms_org_rules', array(
        'brand_id' => 1, 'rule_set_id' => $setId, 'rule_type' => 'leave_cl_policy', 'rule_code' => 'ATT_QA_LEAVE',
        'rule_name' => 'Attendance Final QA Leave', 'config_json' => json_encode($leaveConfig), 'status' => 'active',
        'notes' => 'Deterministic fixture.', 'created_by_user_id' => $actorId, 'created_at' => date('Y-m-d H:i:s'),
    ));
    $otConfig = array(
        'overtime_enabled' => 1, 'minimum_overtime_minutes' => 60, 'rounding_interval_minutes' => 30,
        'rounding_method' => 'down', 'max_overtime_minutes_per_day' => 240, 'hourly_multiplier' => 1.5,
        'full_day_min_minutes' => 420, 'full_day_multiplier' => 1.5, 'full_day_allow_week_off' => 1,
        'full_day_allow_holiday' => 1, 'retroactive_requests_allowed' => 1, 'requires_approval' => 1,
    );
    afqInsert($db, 'hrms_org_rules', array(
        'brand_id' => 1, 'rule_set_id' => $setId, 'rule_type' => 'overtime_policy', 'rule_code' => 'ATT_QA_OT',
        'rule_name' => 'Attendance Final QA Overtime', 'config_json' => json_encode($otConfig), 'status' => 'active',
        'notes' => 'Deterministic fixture.', 'created_by_user_id' => $actorId, 'created_at' => date('Y-m-d H:i:s'),
    ));
    afqInsert($db, 'hrms_org_calendar_events', array(
        'brand_id' => 1, 'event_code' => 'ATT-QA-HOLIDAY-20300124', 'event_name' => 'Attendance QA Holiday',
        'event_type' => 'holiday', 'event_date' => '2030-01-24', 'recurring_type' => 'none', 'is_paid' => 1,
        'visibility' => 'company', 'notes' => 'Deterministic fixture.', 'status' => 'active', 'created_by_user_id' => $actorId,
        'created_at' => date('Y-m-d H:i:s'),
    ));

    // Partial paid Casual Leave + LOP, then duplicate approval guard.
    $partialId = afqRequest($db, $employeeId, 'ATT-QA-203001-CL-PARTIAL', 'leave', '2030-01-07', '2030-01-09', array('leave_type' => 'casual_leave'));
    $partial = $workbench->decideLeave($context, $partialId, 'approve', 'Attendance final QA partial LOP');
    $partialDaily = afqOne($db, "SELECT COUNT(*) total,SUM(payroll_treatment='paid') paid,SUM(payroll_treatment='lop') lop,MIN(source) source FROM hrms_daily_attendance WHERE brand_id=1 AND user_id={$employeeId} AND leave_request_id={$partialId}");
    $partialLedger = afqOne($db, "SELECT COUNT(*) total,MAX(transaction_type) tx,MAX(transaction_date) tx_date,MAX(days) days,MAX(balance_before) before_balance,MAX(balance_after) after_balance FROM hrms_leave_transactions WHERE brand_id=1 AND reference_type='attendance_workbench_leave' AND reference_id={$partialId}");
    afqCheck('CL partial LOP', !empty($partial['success']) && (float) ($partial['data']['paid_days'] ?? -1) === 2.0 && (float) ($partial['data']['lop_days'] ?? -1) === 1.0 && (int) $partialDaily['paid'] === 2 && (int) $partialDaily['lop'] === 1, json_encode($partial['data'] ?? $partial));
    afqCheck('Leave ledger schema contract', (int) $partialLedger['total'] === 1 && $partialLedger['tx'] === 'used' && $partialLedger['tx_date'] === '2030-01-07' && (float) $partialLedger['days'] === 2.0 && $partialDaily['source'] === 'manual', json_encode($partialLedger));
    $dup = $workbench->decideLeave($context, $partialId, 'approve', 'duplicate click');
    $dupState = afqOne($db, "SELECT COUNT(*) total FROM hrms_leave_transactions WHERE brand_id=1 AND reference_type='attendance_workbench_leave' AND reference_id={$partialId}");
    afqCheck('Duplicate leave approval', empty($dup['success']) && (int) $dupState['total'] === 1, (string) ($dup['message'] ?? ''));

    // Sufficient paid balance.
    $paidId = afqRequest($db, $employeeId, 'ATT-QA-203001-SL-PAID', 'leave', '2030-01-10', '2030-01-10', array('leave_type' => 'sick_leave'));
    $paid = $workbench->decideLeave($context, $paidId, 'approve', 'Attendance final QA paid leave');
    $paidRow = afqOne($db, "SELECT status,leave_type,payroll_treatment FROM hrms_daily_attendance WHERE brand_id=1 AND user_id={$employeeId} AND attendance_date='2030-01-10'");
    afqCheck('Paid leave sufficient balance', !empty($paid['success']) && (float) ($paid['data']['paid_days'] ?? 0) === 1.0 && (float) ($paid['data']['lop_days'] ?? -1) === 0.0 && $paidRow['status'] === 'on_leave' && $paidRow['payroll_treatment'] === 'paid');

    // Unpaid leave never debits a paid balance.
    $unpaidId = afqRequest($db, $employeeId, 'ATT-QA-203001-UNPAID', 'leave', '2030-01-14', '2030-01-15', array('leave_type' => 'unpaid_leave'));
    $unpaid = $workbench->decideLeave($context, $unpaidId, 'approve', 'Attendance final QA unpaid leave');
    $unpaidRows = afqOne($db, "SELECT COUNT(*) total,SUM(payroll_treatment='lop') lop FROM hrms_daily_attendance WHERE brand_id=1 AND user_id={$employeeId} AND leave_request_id={$unpaidId}");
    $unpaidLedger = afqOne($db, "SELECT COUNT(*) total FROM hrms_leave_transactions WHERE brand_id=1 AND reference_type='attendance_workbench_leave' AND reference_id={$unpaidId}");
    afqCheck('Unpaid leave', !empty($unpaid['success']) && (float) ($unpaid['data']['lop_days'] ?? 0) === 2.0 && (int) $unpaidRows['lop'] === 2 && (int) $unpaidLedger['total'] === 0);

    $rejectId = afqRequest($db, $employeeId, 'ATT-QA-203001-LEAVE-REJECT', 'leave', '2030-01-16', '2030-01-16', array('leave_type' => 'sick_leave'));
    $reject = $workbench->decideLeave($context, $rejectId, 'reject', 'Rejected during Attendance final QA');
    $rejectImpact = afqOne($db, "SELECT (SELECT COUNT(*) FROM hrms_daily_attendance WHERE brand_id=1 AND leave_request_id={$rejectId}) daily,(SELECT COUNT(*) FROM hrms_leave_transactions WHERE brand_id=1 AND reference_type='attendance_workbench_leave' AND reference_id={$rejectId}) ledger");
    afqCheck('Leave reject has no attendance/payroll impact', !empty($reject['success']) && (int) $rejectImpact['daily'] === 0 && (int) $rejectImpact['ledger'] === 0);

    // Correction approval and rejection.
    $correctionId = afqInsert($db, 'hrms_attendance_corrections', array(
        'brand_id' => 1, 'branch_id' => 1, 'user_id' => $employeeId, 'attendance_date' => '2030-01-17',
        'correction_type' => 'both', 'after_check_in_at' => '2030-01-17 09:00:00', 'after_check_out_at' => '2030-01-17 18:00:00',
        'after_status' => 'present', 'reason' => '[ATTENDANCE FINAL QA] Missing punches', 'status' => 'pending',
        'requested_by_user_id' => $employeeId, 'created_at' => date('Y-m-d H:i:s'),
    ));
    $correction = $attendance->approveCorrection(1, $correctionId, $actorId, 'Approved during Attendance final QA');
    $correctionDaily = afqOne($db, "SELECT status,source,is_correction_applied,check_in_at,check_out_at FROM hrms_daily_attendance WHERE brand_id=1 AND user_id={$employeeId} AND attendance_date='2030-01-17'");
    $correctionDup = $attendance->approveCorrection(1, $correctionId, $actorId, 'duplicate click');
    afqCheck('Correction approve', !empty($correction['success']) && in_array($correctionDaily['status'], array('present', 'late'), true) && $correctionDaily['source'] === 'correction' && (int) $correctionDaily['is_correction_applied'] === 1, json_encode(array('result' => $correction, 'daily' => $correctionDaily)));
    afqCheck('Duplicate correction approval', empty($correctionDup['success']), (string) ($correctionDup['message'] ?? ''));
    $correctionRejectId = afqInsert($db, 'hrms_attendance_corrections', array(
        'brand_id' => 1, 'branch_id' => 1, 'user_id' => $employeeId, 'attendance_date' => '2030-01-16',
        'correction_type' => 'status', 'after_status' => 'present', 'reason' => '[ATTENDANCE FINAL QA] Rejected correction',
        'status' => 'pending', 'requested_by_user_id' => $employeeId, 'created_at' => date('Y-m-d H:i:s'),
    ));
    $correctionReject = $attendance->rejectCorrection(1, $correctionRejectId, $actorId, 'Rejected during Attendance final QA');
    $correctionRejectDaily = afqOne($db, "SELECT COUNT(*) total FROM hrms_daily_attendance WHERE brand_id=1 AND user_id={$employeeId} AND attendance_date='2030-01-16'");
    afqCheck('Correction reject has no daily mutation', !empty($correctionReject['success']) && (int) $correctionRejectDaily['total'] === 0);

    // Hourly OT evidence: raw 163 -> 150 after 30-minute downward rounding.
    afqInsert($db, 'hrms_daily_attendance', array(
        'brand_id' => 1, 'branch_id' => 1, 'user_id' => $employeeId, 'department_id' => 68,
        'attendance_date' => '2030-01-18', 'check_in_at' => '2030-01-18 09:00:00', 'check_out_at' => '2030-01-18 20:43:00',
        'work_minutes' => 643, 'overtime_minutes' => 163, 'status' => 'present', 'approval_status' => 'confirmed',
        'source' => 'system', 'is_manual' => 0, 'notes' => '[ATTENDANCE FINAL QA] Hourly OT evidence', 'created_at' => date('Y-m-d H:i:s'),
    ));
    $hourlyId = afqRequest($db, $employeeId, 'ATT-QA-203001-OT-HOURLY', 'overtime', '2030-01-18', '2030-01-18', array('overtime_date' => '2030-01-18', 'overtime_type' => 'hourly', 'requested_overtime_minutes' => 180));
    $hourly = $workbench->decideOvertime($context, $hourlyId, 'approve', 'Attendance final QA hourly OT');
    $hourlyDaily = afqOne($db, "SELECT approved_overtime_minutes,approved_overtime_multiplier,approved_full_day_overtime,overtime_request_id FROM hrms_daily_attendance WHERE brand_id=1 AND user_id={$employeeId} AND attendance_date='2030-01-18'");
    afqCheck('Hourly OT rounding/finalization', !empty($hourly['success']) && (int) $hourlyDaily['approved_overtime_minutes'] === 150 && (float) $hourlyDaily['approved_overtime_multiplier'] === 1.5 && (float) $hourlyDaily['approved_full_day_overtime'] === 0.0);
    $eligibleMethod = new ReflectionMethod(HRMSAttendanceWorkbenchModel::class, 'eligibleHourlyOvertime');
    $eligibleMethod->setAccessible(true);
    afqCheck('Hourly OT below minimum', $eligibleMethod->invoke($workbench, 59, $otConfig) === 0);
    afqCheck('Hourly OT max/day', $eligibleMethod->invoke($workbench, 311, $otConfig) === 240);

    // Full-day weekly off and holiday.
    foreach (array('2030-01-20', '2030-01-24', '2030-01-21') as $date) {
        afqInsert($db, 'hrms_daily_attendance', array(
            'brand_id' => 1, 'branch_id' => 1, 'user_id' => $employeeId, 'department_id' => 68,
            'attendance_date' => $date, 'check_in_at' => $date . ' 09:00:00', 'check_out_at' => $date . ' 17:00:00',
            'work_minutes' => 480, 'overtime_minutes' => 0, 'status' => 'present', 'approval_status' => 'confirmed',
            'source' => 'system', 'is_manual' => 0, 'notes' => '[ATTENDANCE FINAL QA] Full-day OT evidence', 'created_at' => date('Y-m-d H:i:s'),
        ));
    }
    $sundayId = afqRequest($db, $employeeId, 'ATT-QA-203001-OT-SUNDAY', 'overtime', '2030-01-20', '2030-01-20', array('overtime_date' => '2030-01-20', 'overtime_type' => 'full_day'));
    $holidayId = afqRequest($db, $employeeId, 'ATT-QA-203001-OT-HOLIDAY', 'overtime', '2030-01-24', '2030-01-24', array('overtime_date' => '2030-01-24', 'overtime_type' => 'full_day'));
    $normalId = afqRequest($db, $employeeId, 'ATT-QA-203001-OT-NORMAL', 'overtime', '2030-01-21', '2030-01-21', array('overtime_date' => '2030-01-21', 'overtime_type' => 'full_day'));
    $sunday = $workbench->decideOvertime($context, $sundayId, 'approve', 'Attendance final QA Sunday OT');
    $holiday = $workbench->decideOvertime($context, $holidayId, 'approve', 'Attendance final QA holiday OT');
    $normal = $workbench->decideOvertime($context, $normalId, 'approve', 'Attendance final QA invalid normal-day full OT');
    $fullRows = afqOne($db, "SELECT SUM(attendance_date='2030-01-20' AND approved_full_day_overtime=1) sunday,SUM(attendance_date='2030-01-24' AND approved_full_day_overtime=1) holiday,SUM(attendance_date='2030-01-21' AND approved_full_day_overtime=0) normal_zero,SUM(approved_overtime_minutes) hourly_minutes FROM hrms_daily_attendance WHERE brand_id=1 AND user_id={$employeeId} AND attendance_date IN ('2030-01-20','2030-01-21','2030-01-24')");
    afqCheck('Full-Day Sunday OT', !empty($sunday['success']) && (int) $fullRows['sunday'] === 1);
    afqCheck('Full-Day holiday OT', !empty($holiday['success']) && (int) $fullRows['holiday'] === 1);
    afqCheck('Invalid Full-Day normal workday', !empty($normal['success']) && (int) $fullRows['normal_zero'] === 1 && (int) $fullRows['hourly_minutes'] === 0, (string) ($normal['message'] ?? ''));

    $noEvidenceId = afqRequest($db, $employeeId, 'ATT-QA-203001-OT-NO-EVIDENCE', 'overtime', '2030-01-22', '2030-01-22', array('overtime_date' => '2030-01-22', 'overtime_type' => 'hourly', 'requested_overtime_minutes' => 120));
    $noEvidence = $workbench->decideOvertime($context, $noEvidenceId, 'approve', 'Attendance final QA no evidence');
    $noEvidenceDaily = afqOne($db, "SELECT COUNT(*) total FROM hrms_daily_attendance WHERE brand_id=1 AND user_id={$employeeId} AND attendance_date='2030-01-22' AND overtime_request_id={$noEvidenceId}");
    afqCheck('OT approved no attendance', !empty($noEvidence['success']) && (int) $noEvidenceDaily['total'] === 0 && strpos((string) ($noEvidence['message'] ?? ''), 'Attendance evidence') !== false);
    $otRejectId = afqRequest($db, $employeeId, 'ATT-QA-203001-OT-REJECT', 'overtime', '2030-01-23', '2030-01-23', array('overtime_date' => '2030-01-23', 'overtime_type' => 'hourly', 'requested_overtime_minutes' => 120));
    $otReject = $workbench->decideOvertime($context, $otRejectId, 'reject', 'Rejected during Attendance final QA');
    afqCheck('OT rejected', !empty($otReject['success']) && (string) ($otReject['data']['status'] ?? '') === 'rejected');

    $monthly = afqOne($db, "SELECT paid_leave_days,unpaid_leave_days,lop_days,approved_overtime_minutes,weighted_overtime_minutes,full_day_overtime_days,weighted_full_day_overtime_days FROM hrms_monthly_attendance_summaries WHERE brand_id=1 AND user_id={$employeeId} AND attendance_month='2030-01-01'");
    afqCheck('Monthly aggregation', (float) $monthly['paid_leave_days'] === 3.0 && (float) $monthly['unpaid_leave_days'] === 3.0 && (float) $monthly['lop_days'] === 3.0 && (int) $monthly['approved_overtime_minutes'] === 150 && (float) $monthly['weighted_overtime_minutes'] === 225.0 && (float) $monthly['full_day_overtime_days'] === 2.0 && (float) $monthly['weighted_full_day_overtime_days'] === 3.0, json_encode($monthly));

    $blocked = $attendance->getMonthlyPayrollReadiness(1, '2030-01-01');
    afqCheck('Finalize blocked with OT awaiting evidence', empty($blocked['ready']) && (int) ($blocked['authorized_ot_awaiting_finalization'] ?? 0) >= 2, json_encode($blocked));

    // Remove the two deliberately unresolved authorization fixtures, populate
    // the full employee month deterministically, then exercise finalization.
    afqDelete($db, "DELETE FROM hrms_request_notes WHERE brand_id=1 AND request_id IN ({$normalId},{$noEvidenceId})");
    afqDelete($db, "DELETE FROM hrms_audit_logs WHERE brand_id=1 AND module_key='attendance' AND record_table='hrms_requests' AND record_id IN ({$normalId},{$noEvidenceId})");
    afqDelete($db, "DELETE FROM hrms_requests WHERE brand_id=1 AND id IN ({$normalId},{$noEvidenceId})");
    $attendance->ensurePopulationDailyAttendanceForDate(1, '2030-01-31');
    $attendance->ensureMonthlySummariesFromDaily(array('brand_id' => 1, 'month' => '2030-01-01'));
    $ready = $attendance->getMonthlyPayrollReadiness(1, '2030-01-01');
    $locked = $attendance->lockMonthlyAttendance(1, '2030-01-01', $actorId);
    afqCheck('Finalize success', !empty($ready['ready']) && !empty($locked['success']) && !empty($locked['readiness']['locked']), json_encode($locked['readiness'] ?? $locked));

    $manualLocked = $attendance->saveManualAttendance(array('brand_id' => 1, 'user_id' => $employeeId, 'attendance_date' => '2030-01-25', 'status' => 'present', 'admin_user_id' => $actorId, 'reason' => '[ATTENDANCE FINAL QA] locked mutation'));
    $lockedLeaveId = afqRequest($db, $employeeId, 'ATT-QA-203001-LOCKED-LEAVE', 'leave', '2030-01-25', '2030-01-25', array('leave_type' => 'sick_leave'));
    $lockedLeave = $workbench->decideLeave($context, $lockedLeaveId, 'approve', 'must be blocked');
    $beforeLockedSummary = afqOne($db, "SELECT status,paid_leave_days,lop_days,approved_overtime_minutes FROM hrms_monthly_attendance_summaries WHERE brand_id=1 AND user_id={$employeeId} AND attendance_month='2030-01-01'");
    $attendance->recalculateMonthlySummaryForUser(1, $employeeId, '2030-01-01', $actorId);
    $afterLockedSummary = afqOne($db, "SELECT status,paid_leave_days,lop_days,approved_overtime_minutes FROM hrms_monthly_attendance_summaries WHERE brand_id=1 AND user_id={$employeeId} AND attendance_month='2030-01-01'");
    afqCheck('Locked-month mutation blocked', empty($manualLocked['success']) && empty($lockedLeave['success']) && $beforeLockedSummary === $afterLockedSummary, (string) ($lockedLeave['message'] ?? ''));
    afqDelete($db, "DELETE FROM hrms_requests WHERE brand_id=1 AND id={$lockedLeaveId}");

    $reopen = $attendance->unlockMonthlyAttendance(1, '2030-01-01', $actorId);
    $audit = afqOne($db, "SELECT SUM(action_key='attendance.month.finalize') finalized,SUM(action_key='attendance.month.reopen') reopened FROM hrms_audit_logs WHERE brand_id=1 AND module_key='attendance' AND action_key IN ('attendance.month.finalize','attendance.month.reopen') AND JSON_UNQUOTE(JSON_EXTRACT(new_data,'$.attendance_month'))='2030-01-01'");
    afqCheck('Reopen with audit history', !empty($reopen['success']) && empty($reopen['readiness']['locked']) && (int) $audit['finalized'] >= 1 && (int) $audit['reopened'] >= 1, json_encode($audit));

    // Payroll calculations are invoked through the production private calculator
    // with statutory deductions disabled, isolating attendance money semantics.
    $calcMethod = new ReflectionMethod(HRMSPayrollModel::class, 'calculateEmployeePayroll');
    $calcMethod->setAccessible(true);
    $baseSalary = array('monthly_gross' => 30000, 'basic_amount' => 15000, 'hra_amount' => 6000, 'allowance_amount' => 9000, 'other_earnings_amount' => 0, 'working_days' => 30, 'payable_days' => 28, 'attendance_summary_id' => 1, 'pf_enabled' => 0, 'esi_enabled' => 0, 'professional_tax_enabled' => 0, 'tds_enabled' => 0, 'bonus_enabled' => 0, 'overtime_enabled' => 1, 'unused_cl_reward_enabled' => 0, 'statutory_config_json' => '{}', 'component_config_json' => '{}');
    $lopCalc = $calcMethod->invoke($payroll, array_merge($baseSalary, array('lop_days' => 2)), '2030-01-01');
    afqCheck('Payroll LOP single deduction', (float) $lopCalc['earned_gross'] === 30000.0 && (float) $lopCalc['lop_deduction'] === 2000.0);
    $hourlyCalc = $calcMethod->invoke($payroll, array_merge($baseSalary, array('monthly_gross' => 48000, 'working_days' => 30, 'lop_days' => 0, 'approved_overtime_minutes' => 150, 'weighted_overtime_minutes' => 225)), '2030-01-01');
    afqCheck('Payroll Hourly OT', (float) $hourlyCalc['overtime_amount'] === 750.0);
    $fullCalc = $calcMethod->invoke($payroll, array_merge($baseSalary, array('lop_days' => 0, 'full_day_overtime_days' => 1, 'weighted_full_day_overtime_days' => 1.5)), '2030-01-01');
    afqCheck('Payroll Full-Day OT', (float) $fullCalc['overtime_amount'] === 1500.0);
    $paidLeaveCalc = $calcMethod->invoke($payroll, array_merge($baseSalary, array('payable_days' => 30, 'paid_leave_days' => 2, 'lop_days' => 0)), '2030-01-01');
    afqCheck('Paid leave no deduction', (float) $paidLeaveCalc['lop_deduction'] === 0.0);
    $bankless = $calcMethod->invoke($payroll, array_merge($baseSalary, array('lop_days' => 1, 'payroll_bank_account_id' => null)), '2030-01-01');
    $banked = $calcMethod->invoke($payroll, array_merge($baseSalary, array('lop_days' => 1, 'payroll_bank_account_id' => 999)), '2030-01-01');
    afqCheck('Bank setup independence', $bankless['lop_deduction'] === $banked['lop_deduction'] && $bankless['overtime_amount'] === $banked['overtime_amount']);

    // Permission checks: employee cannot self-approve; assigned manager can act;
    // brand admin already acted in all governed scenarios above.
    $permissionId = afqRequest($db, $employeeId, 'ATT-QA-203001-PERMISSION', 'leave', '2030-01-28', '2030-01-28', array('leave_type' => 'sick_leave'), 'department_manager', $managerId);
    $employeeContext = array('brand_id' => 1, 'hrms_user_id' => $employeeId, 'user_id' => $employeeId, 'user_type' => 'employee', 'role_keys' => array('employee'), 'permissions' => array('requests.view'));
    $selfDecision = $workbench->decideLeave($employeeContext, $permissionId, 'reject', 'self decision must fail');
    $managerContext = array('brand_id' => 1, 'hrms_user_id' => $managerId, 'user_id' => $managerId, 'user_type' => 'manager', 'role_keys' => array('manager'), 'permissions' => array('attendance.workbench.manage'));
    $managerDecision = $workbench->decideLeave($managerContext, $permissionId, 'reject', 'Scoped manager rejection test');
    afqCheck('Permissions', empty($selfDecision['success']) && !empty($managerDecision['success']), 'employee=' . (string) ($selfDecision['message'] ?? '') . '; manager=' . (string) ($managerDecision['message'] ?? ''));
} catch (Throwable $e) {
    fwrite(STDERR, 'ERROR ' . get_class($e) . ': ' . $e->getMessage() . PHP_EOL);
    $failed++;
} finally {
    try { afqCleanup($db); } catch (Throwable $cleanupError) { fwrite(STDERR, 'CLEANUP ERROR: ' . $cleanupError->getMessage() . PHP_EOL); $failed++; }
}

echo 'RESULT pass=' . $passed . ' fail=' . $failed . PHP_EOL;
exit($failed === 0 ? 0 : 1);
