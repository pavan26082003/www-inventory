<?php

namespace App\Services\HRMS\ExitManagementV2;

use App\Models\HRMS\HRMSBaseModel;
use App\Models\HRMS\HRMSAttendanceModel;
use App\Models\HRMS\ExitManagementV2\ExitManagementV2Model;

/**
 * Exit V2 native settlement worksheet.
 * Reuses Attendance finalized units + Salary structure; not a second calculator.
 * PHP 7.4 compatible.
 */
class ExitSettlementV2Service extends HRMSBaseModel
{
    /** @var ExitManagementV2Model */
    private $exitModel;

    public function __construct(?ExitManagementV2Model $exitModel = null)
    {
        parent::__construct();
        $this->exitModel = $exitModel ?: new ExitManagementV2Model();
    }

    public function getBundle($brandId, int $caseId): array
    {
        if (!$this->settlementTablesReady()) {
            return array('available' => false, 'message' => 'Exit V2 settlement tables are not installed.');
        }
        $case = $this->exitModel->getCase($brandId, $caseId, false);
        if (empty($case)) {
            throw new \InvalidArgumentException('Exit V2 case was not found.');
        }
        $header = $this->fetchOne(
            'SELECT * FROM hrms_exit_v2_settlements WHERE brand_id=? AND exit_case_id=? LIMIT 1',
            array($brandId, $caseId)
        );
        if (empty($header)) {
            return array(
                'available' => true,
                'header' => null,
                'lines' => array(),
                'case' => $this->caseSummary($case),
                'editable' => false,
                'can_create' => ExitPayrollEligibility::caseExcludesFromPayroll($case),
            );
        }
        $lines = $this->fetchAll(
            'SELECT * FROM hrms_exit_v2_settlement_lines WHERE brand_id=? AND settlement_id=? ORDER BY sort_order ASC, id ASC',
            array($brandId, (int) $header['id'])
        );
        $status = (string) ($header['status'] ?? 'draft');
        return array(
            'available' => true,
            'header' => $header,
            'lines' => $lines,
            'case' => $this->caseSummary($case),
            'editable' => in_array($status, array('draft', 'ready'), true),
            'can_create' => false,
            'totals' => array(
                'salary_through_lwd' => (float) ($header['salary_through_lwd'] ?? 0),
                'lop_amount' => (float) ($header['lop_amount'] ?? 0),
                'overtime_amount' => (float) ($header['overtime_amount'] ?? 0),
                'gross_earnings' => (float) ($header['gross_earnings'] ?? 0),
                'total_deductions' => (float) ($header['total_deductions'] ?? 0),
                'net_settlement' => (float) ($header['net_settlement'] ?? 0),
            ),
        );
    }

    public function ensureDraft($brandId, int $caseId, int $actorUserId, bool $recalculate = true): array
    {
        $case = $this->requireExcludableCase($brandId, $caseId);
        $this->requireSettlementTables();
        $existing = $this->fetchOne(
            'SELECT * FROM hrms_exit_v2_settlements WHERE brand_id=? AND exit_case_id=? LIMIT 1',
            array($brandId, $caseId)
        );
        if (!empty($existing['id'])) {
            $status = (string) ($existing['status'] ?? '');
            if ($status === 'cancelled') {
                // Re-open cancelled only by creating replacement when exit still excludes — recreate if cancelled.
                return $this->recreateAfterCancel($brandId, $caseId, $actorUserId, $case);
            }
            if ($status === 'finalized') {
                return $this->getBundle($brandId, $caseId);
            }
            if ($recalculate && in_array($status, array('draft', 'ready'), true)) {
                $this->recalculate((int) $existing['id'], $brandId, $case, $actorUserId);
            }
            return $this->getBundle($brandId, $caseId);
        }

        $lwd = (string) ($case['confirmed_last_working_date'] ?? '');
        if ($lwd === '') {
            throw new \LogicException('Confirmed last working date is required before creating Settlement.');
        }
        $monthStart = date('Y-m-01', strtotime($lwd));
        $now = $this->now();
        $id = $this->insertRow('hrms_exit_v2_settlements', array(
            'brand_id' => $brandId,
            'exit_case_id' => $caseId,
            'employee_id' => (int) $case['employee_id'],
            'confirmed_last_working_date' => $lwd,
            'payroll_month' => $monthStart,
            'status' => 'draft',
            'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        if ($id <= 0) {
            throw new \RuntimeException('Unable to create Exit Settlement.');
        }
        $this->exitModel->recordPublicActivity($brandId, $caseId, $actorUserId, 'exit_v2.settlement.created', 'Settlement created', 'Exit Settlement draft opened for Full & Final through LWD.', array('settlement_id' => $id));
        $this->recalculate($id, $brandId, $case, $actorUserId);
        return $this->getBundle($brandId, $caseId);
    }

    public function recalculateSettlement($brandId, int $caseId, int $actorUserId): array
    {
        $bundle = $this->getBundle($brandId, $caseId);
        if (empty($bundle['header']['id'])) {
            return $this->ensureDraft($brandId, $caseId, $actorUserId, true);
        }
        $status = (string) ($bundle['header']['status'] ?? '');
        if ($status === 'finalized') {
            throw new \LogicException('Finalized Settlement cannot be recalculated. Reopen/cancel is required first.');
        }
        if ($status === 'cancelled') {
            throw new \LogicException('Cancelled Settlement cannot be recalculated.');
        }
        $case = $this->requireExcludableCase($brandId, $caseId);
        $this->recalculate((int) $bundle['header']['id'], $brandId, $case, $actorUserId);
        $this->exitModel->recordPublicActivity($brandId, $caseId, $actorUserId, 'exit_v2.settlement.recalculated', 'Settlement recalculated', 'Settlement amounts refreshed from Attendance and Salary Structure.', array('settlement_id' => (int) $bundle['header']['id']));
        return $this->getBundle($brandId, $caseId);
    }

    public function markReady($brandId, int $caseId, int $actorUserId): array
    {
        $bundle = $this->ensureDraft($brandId, $caseId, $actorUserId, true);
        $header = $bundle['header'] ?? array();
        if (empty($header['id'])) {
            throw new \LogicException('Settlement is not available.');
        }
        if ((string) ($header['status'] ?? '') !== 'draft') {
            throw new \LogicException('Only a draft Settlement can be marked Ready.');
        }
        if (empty($header['attendance_locked'])) {
            throw new \LogicException((string) ($header['attendance_message'] ?? 'Attendance is not finalized for the settlement period.'));
        }
        $now = $this->now();
        $this->updateRows('hrms_exit_v2_settlements', array(
            'status' => 'ready',
            'ready_at' => $now,
            'ready_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'updated_at' => $now,
        ), array('id' => (int) $header['id'], 'brand_id' => $brandId));
        $this->exitModel->recordPublicActivity($brandId, $caseId, $actorUserId, 'exit_v2.settlement.ready', 'Settlement ready', 'Settlement marked Ready for finalization.', array('settlement_id' => (int) $header['id']));
        return $this->getBundle($brandId, $caseId);
    }

    public function finalize($brandId, int $caseId, int $actorUserId): array
    {
        $bundle = $this->getBundle($brandId, $caseId);
        $header = $bundle['header'] ?? array();
        if (empty($header['id'])) {
            throw new \LogicException('Settlement is not available.');
        }
        $status = (string) ($header['status'] ?? '');
        if ($status === 'finalized') {
            return $bundle;
        }
        if (!in_array($status, array('draft', 'ready'), true)) {
            throw new \LogicException('Settlement can be finalized only from Draft or Ready.');
        }
        if (empty($header['attendance_locked'])) {
            throw new \LogicException((string) ($header['attendance_message'] ?? 'Attendance is not finalized for the settlement period.'));
        }
        if ($status === 'draft') {
            $this->markReady($brandId, $caseId, $actorUserId);
            $bundle = $this->getBundle($brandId, $caseId);
            $header = $bundle['header'];
        }
        $now = $this->now();
        $this->updateRows('hrms_exit_v2_settlements', array(
            'status' => 'finalized',
            'finalized_at' => $now,
            'finalized_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'updated_at' => $now,
        ), array('id' => (int) $header['id'], 'brand_id' => $brandId));
        $this->exitModel->recordPublicActivity($brandId, $caseId, $actorUserId, 'exit_v2.settlement.finalized', 'Settlement finalized', 'Exit Settlement finalized. Finance payment is out of scope.', array(
            'settlement_id' => (int) $header['id'],
            'net_settlement' => (float) ($header['net_settlement'] ?? 0),
        ));
        return $this->getBundle($brandId, $caseId);
    }

    public function cancelOpen($brandId, int $caseId, int $actorUserId, string $reason): array
    {
        if (!$this->settlementTablesReady()) {
            return array();
        }
        $header = $this->fetchOne(
            'SELECT * FROM hrms_exit_v2_settlements WHERE brand_id=? AND exit_case_id=? LIMIT 1',
            array($brandId, $caseId)
        );
        if (empty($header['id'])) {
            return array();
        }
        $status = (string) ($header['status'] ?? '');
        if ($status === 'cancelled') {
            return $header;
        }
        if ($status === 'finalized') {
            throw new \LogicException('Finalized Settlement cannot be cancelled automatically. Reopen/cancel Settlement before approving withdrawal.');
        }
        $now = $this->now();
        $this->updateRows('hrms_exit_v2_settlements', array(
            'status' => 'cancelled',
            'cancel_reason' => trim($reason) !== '' ? trim($reason) : 'Cancelled due to Exit withdrawal.',
            'cancelled_at' => $now,
            'cancelled_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'updated_at' => $now,
        ), array('id' => (int) $header['id'], 'brand_id' => $brandId));
        $this->exitModel->recordPublicActivity($brandId, $caseId, $actorUserId, 'exit_v2.settlement.cancelled', 'Settlement cancelled', trim($reason) !== '' ? trim($reason) : 'Open Settlement cancelled.', array('settlement_id' => (int) $header['id']));
        return $this->fetchOne('SELECT * FROM hrms_exit_v2_settlements WHERE id=? LIMIT 1', array((int) $header['id']));
    }

    /**
     * Authorized reopen of a finalized Settlement back to draft (required before withdrawal can cancel it).
     */
    public function reopen($brandId, int $caseId, int $actorUserId, string $reason = ''): array
    {
        $this->requireSettlementTables();
        $header = $this->fetchOne(
            'SELECT * FROM hrms_exit_v2_settlements WHERE brand_id=? AND exit_case_id=? LIMIT 1',
            array($brandId, $caseId)
        );
        if (empty($header['id'])) {
            throw new \LogicException('Settlement is not available.');
        }
        $status = (string) ($header['status'] ?? '');
        if ($status === 'draft' || $status === 'ready') {
            return $this->getBundle($brandId, $caseId);
        }
        if ($status !== 'finalized' && $status !== 'cancelled') {
            throw new \LogicException('Settlement cannot be reopened from status ' . $status . '.');
        }
        $now = $this->now();
        $this->updateRows('hrms_exit_v2_settlements', array(
            'status' => 'draft',
            'finalized_at' => null,
            'finalized_by_user_id' => null,
            'ready_at' => null,
            'ready_by_user_id' => null,
            'cancel_reason' => null,
            'cancelled_at' => null,
            'cancelled_by_user_id' => null,
            'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'updated_at' => $now,
        ), array('id' => (int) $header['id'], 'brand_id' => $brandId));
        $this->exitModel->recordPublicActivity(
            $brandId,
            $caseId,
            $actorUserId,
            'exit_v2.settlement.reopened',
            'Settlement reopened',
            trim($reason) !== '' ? trim($reason) : 'Settlement reopened to draft for correction or withdrawal.',
            array('settlement_id' => (int) $header['id'], 'previous_status' => $status)
        );
        return $this->getBundle($brandId, $caseId);
    }

    public function assertNoFinalizedBlock($brandId, int $caseId): void
    {
        if (!$this->settlementTablesReady()) {
            return;
        }
        $header = $this->fetchOne(
            "SELECT id,status FROM hrms_exit_v2_settlements WHERE brand_id=? AND exit_case_id=? AND status='finalized' LIMIT 1",
            array($brandId, $caseId)
        );
        if (!empty($header['id'])) {
            throw new \LogicException('A finalized Exit Settlement exists. Reopen/cancel the Settlement before approving withdrawal.');
        }
    }

    private function recalculate(int $settlementId, $brandId, array $case, int $actorUserId): void
    {
        $employeeId = (int) ($case['employee_id'] ?? 0);
        $lwd = (string) ($case['confirmed_last_working_date'] ?? '');
        if ($employeeId <= 0 || $lwd === '') {
            throw new \LogicException('Settlement requires employee and confirmed LWD.');
        }
        $monthStart = date('Y-m-01', strtotime($lwd));
        $monthEnd = date('Y-m-t', strtotime($lwd));
        $daysInMonth = (int) date('t', strtotime($lwd));
        $daysThroughLwd = (int) date('j', strtotime($lwd));
        if ($daysThroughLwd > $daysInMonth) {
            $daysThroughLwd = $daysInMonth;
        }

        $attendance = $this->attendanceReadiness($brandId, $monthStart);
        $attendanceLocked = !empty($attendance['locked']);
        $attendanceReady = !empty($attendance['ready']) || $attendanceLocked;
        $attendanceMessage = $attendanceLocked
            ? 'Attendance finalized and locked for ' . date('M Y', strtotime($monthStart)) . '.'
            : (string) ($attendance['message'] ?? 'Finalize and lock Monthly Attendance before Settlement can be Ready/Finalized.');

        $structure = $this->activeSalaryStructure($brandId, $employeeId, $lwd);
        $monthlyGross = $this->money($structure['monthly_gross'] ?? 0);
        $overtimeEnabled = !empty($structure['overtime_enabled']);

        $units = $this->attendanceUnitsThroughLwd($brandId, $employeeId, $monthStart, $lwd);
        $lopDays = (float) ($units['lop_days'] ?? 0);
        $approvedOtMinutes = (int) ($units['approved_overtime_minutes'] ?? 0);
        $weightedOtMinutes = (float) ($units['weighted_overtime_minutes'] ?? $approvedOtMinutes);
        $fullDayOt = (float) ($units['full_day_overtime_days'] ?? 0);
        $weightedFullDayOt = (float) ($units['weighted_full_day_overtime_days'] ?? $fullDayOt);

        // Same Payroll denominator/rate contract (working_days), not calendar days.
        $workingDays = $this->payrollWorkingDaysForMonth($brandId, $employeeId, $monthStart, $daysInMonth);
        $workingDaysThroughLwd = $this->payrollWorkingDaysThroughDate($brandId, $employeeId, $monthStart, $lwd, $workingDays);
        $moneyRates = \App\Services\HRMS\Payroll\PayrollAttendanceMoneyHelper::rates($monthlyGross, $workingDays);
        $perDay = (float) $moneyRates['per_day'];
        $perMinute = (float) $moneyRates['per_minute'];
        $salaryThroughLwd = $this->money($workingDaysThroughLwd * $perDay);
        $lopAmount = \App\Services\HRMS\Payroll\PayrollAttendanceMoneyHelper::lopAmount($lopDays, $perDay);
        $hourlyOtAmount = \App\Services\HRMS\Payroll\PayrollAttendanceMoneyHelper::hourlyOtAmount($weightedOtMinutes, $perMinute);
        $fullDayOtAmount = \App\Services\HRMS\Payroll\PayrollAttendanceMoneyHelper::fullDayOtAmount($weightedFullDayOt, $perDay);
        $otAmount = $overtimeEnabled ? $this->money($hourlyOtAmount + $fullDayOtAmount) : 0.0;

        // Phase-1 supported recurring earnings/deductions from structure component config (same keys as payroll).
        $componentConfig = $this->jsonDecode($structure['component_config_json'] ?? null);
        $statutory = $this->jsonDecode($structure['statutory_config_json'] ?? null);
        $extraEarnings = is_array($componentConfig['earnings'] ?? null) ? $componentConfig['earnings'] : array();
        $extraDeductions = is_array($componentConfig['deductions'] ?? null) ? $componentConfig['deductions'] : array();
        $ratio = $workingDays > 0 ? ($workingDaysThroughLwd / $workingDays) : 0.0;

        $lines = array();
        $lines[] = $this->line('earning', 'salary_through_lwd', 'Salary through Last Working Date', $salaryThroughLwd, 10);
        if ($otAmount > 0) {
            $lines[] = $this->line('earning', 'overtime', 'Approved Overtime', $otAmount, 20);
        }
        $reimbursement = !empty($statutory['reimbursement']['enabled']) ? $this->money(($extraEarnings['reimbursement_amount'] ?? 0) * $ratio) : 0.0;
        if ($reimbursement > 0) {
            $lines[] = $this->line('earning', 'reimbursement', 'Reimbursement / Claims (prorated)', $reimbursement, 30);
        }
        $unusedCl = !empty($structure['unused_cl_reward_enabled']) ? $this->money(($statutory['unused_cl_reward']['monthly_amount'] ?? 0) * $ratio) : 0.0;
        if ($unusedCl > 0) {
            $lines[] = $this->line('earning', 'unused_cl_reward', 'Unused CL Reward (prorated)', $unusedCl, 40);
        }

        if ($lopAmount > 0) {
            $lines[] = $this->line('deduction', 'lop_deduction', 'LOP / Absent Deduction', $lopAmount, 100);
        }
        $loan = !empty($statutory['loan_advance']['enabled']) ? $this->money(($extraDeductions['loan_advance_amount'] ?? 0) * $ratio) : 0.0;
        if ($loan > 0) {
            $lines[] = $this->line('deduction', 'loan_advance', 'Loan / Advance Recovery (prorated)', $loan, 110);
        }
        $insurance = !empty($statutory['insurance']['enabled']) ? $this->money(($extraDeductions['insurance_amount'] ?? 0) * $ratio) : 0.0;
        if ($insurance > 0) {
            $lines[] = $this->line('deduction', 'insurance', 'Insurance / Group Policy (prorated)', $insurance, 120);
        }
        $canteen = !empty($statutory['canteen_transport']['enabled']) ? $this->money(($extraDeductions['canteen_transport_amount'] ?? 0) * $ratio) : 0.0;
        if ($canteen > 0) {
            $lines[] = $this->line('deduction', 'canteen_transport', 'Canteen / Transport Recovery (prorated)', $canteen, 130);
        }
        $otherDed = $this->money(($extraDeductions['other_deduction_amount'] ?? 0) * $ratio);
        if ($otherDed > 0) {
            $lines[] = $this->line('deduction', 'other_deduction', 'Other Deduction (prorated)', $otherDed, 140);
        }

        $gross = 0.0;
        $ded = 0.0;
        foreach ($lines as $line) {
            if ($line['direction'] === 'earning') {
                $gross += $line['amount'];
            } else {
                $ded += $line['amount'];
            }
        }
        $net = $this->money($gross - $ded);

        $snapshot = array(
            'salary_structure_id' => (int) ($structure['id'] ?? 0),
            'monthly_gross' => $monthlyGross,
            'days_in_month' => $daysInMonth,
            'days_through_lwd' => $daysThroughLwd,
            'working_days' => $workingDays,
            'working_days_through_lwd' => $workingDaysThroughLwd,
            'per_day' => $perDay,
            'per_minute' => $perMinute,
            'attendance_units' => $units,
            'attendance_locked' => $attendanceLocked,
            'sources' => array(
                'salary' => 'monthly_gross × (working_days_through_lwd / working_days) — same PayrollAttendanceMoneyHelper rates as Monthly Payroll',
                'lop' => 'hrms_daily_attendance through LWD (absent/half_day/unpaid leave)',
                'ot' => 'hrms_daily_attendance approved OT fields through LWD',
                'rates' => 'PayrollAttendanceMoneyHelper (working_days denominator)',
            ),
        );

        $now = $this->now();
        $this->beginTransaction();
        try {
            $this->executeStatement(
                'DELETE FROM hrms_exit_v2_settlement_lines WHERE brand_id=? AND settlement_id=?',
                array($brandId, $settlementId)
            );
            foreach ($lines as $line) {
                $this->insertRow('hrms_exit_v2_settlement_lines', array(
                    'brand_id' => $brandId,
                    'settlement_id' => $settlementId,
                    'exit_case_id' => (int) $case['id'],
                    'direction' => $line['direction'],
                    'component_key' => $line['component_key'],
                    'label' => $line['label'],
                    'amount' => $line['amount'],
                    'source' => 'calculated',
                    'sort_order' => $line['sort_order'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ));
            }
            $this->updateRows('hrms_exit_v2_settlements', array(
                'salary_structure_id' => !empty($structure['id']) ? (int) $structure['id'] : null,
                'confirmed_last_working_date' => $lwd,
                'payroll_month' => $monthStart,
                'attendance_ready' => $attendanceReady ? 1 : 0,
                'attendance_locked' => $attendanceLocked ? 1 : 0,
                'attendance_message' => $attendanceMessage,
                'monthly_gross' => $monthlyGross,
                'days_in_month' => $daysInMonth,
                'days_through_lwd' => $daysThroughLwd,
                'salary_through_lwd' => $salaryThroughLwd,
                'lop_days' => $lopDays,
                'lop_amount' => $lopAmount,
                'approved_overtime_minutes' => $approvedOtMinutes,
                'full_day_overtime_days' => $fullDayOt,
                'overtime_amount' => $otAmount,
                'gross_earnings' => $this->money($gross),
                'total_deductions' => $this->money($ded),
                'net_settlement' => $net,
                'calculation_snapshot_json' => json_encode($snapshot, JSON_UNESCAPED_SLASHES),
                'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'updated_at' => $now,
            ), array('id' => $settlementId, 'brand_id' => $brandId));
            $this->commitTransaction();
        } catch (\Throwable $e) {
            $this->rollbackTransaction();
            throw $e;
        }
    }

    private function attendanceUnitsThroughLwd($brandId, int $employeeId, string $monthStart, string $lwd): array
    {
        $hasLeaveUnits = false;
        try {
            $hasLeaveUnits = $this->columnExists('hrms_daily_attendance', 'leave_day_units');
        } catch (\Throwable $ignored) {
            $hasLeaveUnits = false;
        }
        $leaveLopExpr = $hasLeaveUnits
            ? "WHEN status='on_leave' AND LOWER(COALESCE(payroll_treatment,'')) IN ('lop','unpaid') THEN COALESCE(leave_day_units, 1)"
            : "WHEN status='on_leave' AND LOWER(COALESCE(payroll_treatment,'')) IN ('lop','unpaid') THEN 1";
        if ($hasLeaveUnits && $this->columnExists('hrms_daily_attendance', 'leave_unpaid_units') && $this->columnExists('hrms_daily_attendance', 'leave_worked_units')) {
            $leaveLopExpr = "WHEN status='on_leave' THEN COALESCE(leave_unpaid_units + GREATEST(0,1-COALESCE(leave_day_units,1)-COALESCE(leave_worked_units,0)), CASE WHEN LOWER(COALESCE(payroll_treatment,'')) IN ('lop','unpaid') THEN COALESCE(leave_day_units,1) ELSE 0 END)";
        }
        $row = $this->fetchOne(
            "SELECT
                COALESCE(SUM(CASE
                    WHEN status='absent' THEN 1
                    WHEN status='half_day' THEN 0.5
                    {$leaveLopExpr}
                    ELSE 0 END), 0) AS lop_days,
                COALESCE(SUM(approved_overtime_minutes), 0) AS approved_overtime_minutes,
                COALESCE(SUM(approved_overtime_minutes * COALESCE(approved_overtime_multiplier,1)), 0) AS weighted_overtime_minutes,
                COALESCE(SUM(approved_full_day_overtime), 0) AS full_day_overtime_days,
                COALESCE(SUM(approved_full_day_overtime * COALESCE(approved_full_day_overtime_multiplier,1)), 0) AS weighted_full_day_overtime_days
             FROM hrms_daily_attendance
             WHERE brand_id=? AND user_id=?
               AND attendance_date >= ? AND attendance_date <= ?",
            array($brandId, $employeeId, $monthStart, $lwd)
        );
        return array(
            'lop_days' => (float) ($row['lop_days'] ?? 0),
            'approved_overtime_minutes' => (int) ($row['approved_overtime_minutes'] ?? 0),
            'weighted_overtime_minutes' => (float) ($row['weighted_overtime_minutes'] ?? 0),
            'full_day_overtime_days' => (float) ($row['full_day_overtime_days'] ?? 0),
            'weighted_full_day_overtime_days' => (float) ($row['weighted_full_day_overtime_days'] ?? 0),
        );
    }

    private function payrollWorkingDaysForMonth($brandId, int $employeeId, string $monthStart, int $fallbackCalendarDays): float
    {
        $summary = $this->fetchOne(
            'SELECT working_days FROM hrms_monthly_attendance_summaries
             WHERE brand_id=? AND user_id=? AND attendance_month=? ORDER BY id DESC LIMIT 1',
            array($brandId, $employeeId, $monthStart)
        );
        $wd = (float) ($summary['working_days'] ?? 0);
        if ($wd > 0) {
            return $wd;
        }
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS c FROM hrms_daily_attendance
             WHERE brand_id=? AND user_id=? AND attendance_date >= ? AND attendance_date <= ?
               AND status NOT IN ('week_off','holiday')",
            array($brandId, $employeeId, $monthStart, date('Y-m-t', strtotime($monthStart)))
        );
        $c = (float) ($row['c'] ?? 0);
        return $c > 0 ? $c : max(1.0, (float) $fallbackCalendarDays);
    }

    private function payrollWorkingDaysThroughDate($brandId, int $employeeId, string $monthStart, string $throughDate, float $monthWorkingDays): float
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS c FROM hrms_daily_attendance
             WHERE brand_id=? AND user_id=? AND attendance_date >= ? AND attendance_date <= ?
               AND status NOT IN ('week_off','holiday')",
            array($brandId, $employeeId, $monthStart, $throughDate)
        );
        $c = (float) ($row['c'] ?? 0);
        if ($c > 0) {
            return $c;
        }
        $daysInMonth = max(1, (int) date('t', strtotime($monthStart)));
        $through = max(1, (int) date('j', strtotime($throughDate)));
        return round($monthWorkingDays * ($through / $daysInMonth), 2);
    }

    private function columnExists(string $table, string $column): bool
    {
        try {
            $row = $this->fetchOne(
                'SELECT COLUMN_NAME AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=? LIMIT 1',
                array($table, $column)
            );
            return !empty($row['c']);
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function attendanceReadiness($brandId, string $monthStart): array
    {
        try {
            return (new HRMSAttendanceModel())->getMonthlyPayrollReadiness($brandId, $monthStart);
        } catch (\Throwable $e) {
            return array('ready' => false, 'locked' => false, 'message' => $e->getMessage());
        }
    }

    private function activeSalaryStructure($brandId, int $employeeId, string $asOfDate): array
    {
        $row = $this->fetchOne(
            "SELECT * FROM hrms_employee_salary_structures
             WHERE brand_id=? AND user_id=? AND status='active'
               AND effective_from<=?
               AND (effective_to IS NULL OR effective_to>=?)
             ORDER BY effective_from DESC, id DESC LIMIT 1",
            array($brandId, $employeeId, $asOfDate, $asOfDate)
        );
        return is_array($row) ? $row : array();
    }

    private function requireExcludableCase($brandId, int $caseId): array
    {
        $case = $this->exitModel->getCase($brandId, $caseId, false);
        if (empty($case)) {
            throw new \InvalidArgumentException('Exit V2 case was not found.');
        }
        if (!ExitPayrollEligibility::caseExcludesFromPayroll($case)) {
            throw new \LogicException('Settlement is available only after Exit is approved/offboarding (or completed).');
        }
        return $case;
    }

    private function recreateAfterCancel($brandId, int $caseId, int $actorUserId, array $case): array
    {
        // Keep cancelled row for audit; create is blocked by unique key — update cancelled back to draft.
        $header = $this->fetchOne(
            'SELECT * FROM hrms_exit_v2_settlements WHERE brand_id=? AND exit_case_id=? LIMIT 1',
            array($brandId, $caseId)
        );
        if (empty($header['id'])) {
            throw new \RuntimeException('Settlement record missing.');
        }
        $lwd = (string) ($case['confirmed_last_working_date'] ?? '');
        $now = $this->now();
        $this->updateRows('hrms_exit_v2_settlements', array(
            'status' => 'draft',
            'cancel_reason' => null,
            'cancelled_at' => null,
            'cancelled_by_user_id' => null,
            'confirmed_last_working_date' => $lwd,
            'payroll_month' => date('Y-m-01', strtotime($lwd)),
            'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'updated_at' => $now,
        ), array('id' => (int) $header['id'], 'brand_id' => $brandId));
        $this->exitModel->recordPublicActivity($brandId, $caseId, $actorUserId, 'exit_v2.settlement.created', 'Settlement reopened', 'Cancelled Settlement reopened as draft after Exit re-entered exclusion.', array('settlement_id' => (int) $header['id']));
        $this->recalculate((int) $header['id'], $brandId, $case, $actorUserId);
        return $this->getBundle($brandId, $caseId);
    }

    private function caseSummary(array $case): array
    {
        return array(
            'id' => (int) ($case['id'] ?? 0),
            'status' => (string) ($case['status'] ?? ''),
            'employee_id' => (int) ($case['employee_id'] ?? 0),
            'employee_name' => (string) ($case['employee_name'] ?? ''),
            'confirmed_last_working_date' => (string) ($case['confirmed_last_working_date'] ?? ''),
            'excludes_from_payroll' => ExitPayrollEligibility::caseExcludesFromPayroll($case),
        );
    }

    private function line(string $direction, string $key, string $label, float $amount, int $sort): array
    {
        return array(
            'direction' => $direction,
            'component_key' => $key,
            'label' => $label,
            'amount' => $this->money($amount),
            'sort_order' => $sort,
        );
    }

    private function money($value): float
    {
        return round((float) $value, 2);
    }

    private function jsonDecode($value): array
    {
        if (is_array($value)) {
            return $value;
        }
        $value = trim((string) $value);
        if ($value === '') {
            return array();
        }
        $decoded = json_decode($value, true);
        return is_array($decoded) ? $decoded : array();
    }

    private function settlementTablesReady(): bool
    {
        return $this->tableExists('hrms_exit_v2_settlements') && $this->tableExists('hrms_exit_v2_settlement_lines');
    }

    private function requireSettlementTables(): void
    {
        if (!$this->settlementTablesReady()) {
            throw new \RuntimeException('Exit V2 settlement tables are not installed. Run DEV_Exit_V2_Payroll_Settlement_Schema.sql.');
        }
    }

    private function tableExists(string $table): bool
    {
        try {
            $row = $this->fetchOne(
                'SELECT TABLE_NAME AS t FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? LIMIT 1',
                array($table)
            );
            return !empty($row['t']);
        } catch (\Throwable $e) {
            return false;
        }
    }
}
