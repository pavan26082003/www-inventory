<?php

namespace App\Services\HRMS\Payroll;

use App\Models\HRMS\HRMSPayrollModel;
use RuntimeException;

/**
 * Payroll V2: standalone-only orchestration over the existing calculation engine.
 * Does not create a second payroll ledger or modify historical Finance handoffs.
 * PHP 7.4 compatible.
 */
final class StandalonePayrollV2Service
{
    private HRMSPayrollModel $payroll;

    public function __construct(?HRMSPayrollModel $payroll = null)
    {
        $this->payroll = $payroll ?: new HRMSPayrollModel();
    }

    public function normalizeMonth(?string $value): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return date('Y-m-01');
        }
        if (preg_match('/^\d{4}-\d{2}$/D', $value)) {
            $value .= '-01';
        }
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])-01$/D', $value)) {
            throw new RuntimeException('Select a valid payroll month.');
        }
        $year = (int) substr($value, 0, 4);
        if ($year < 2000 || $year > 2100 || $value > date('Y-m-01')) {
            throw new RuntimeException('Payroll month must not be in the future.');
        }
        return $value;
    }

    public function getPageData($brandId, string $month): array
    {
        $month = $this->normalizeMonth($month);
        // Readiness already includes salary, attendance evidence, and bank destination.
        // Do not also build the legacy overview or load that same population a second time.
        $employees = $this->payroll->getStandalonePayrollReadinessEmployees($brandId, $month);
        $prerequisites = $this->payroll->getPayrollReviewPrerequisites($brandId, $month, $employees);
        $readinessSummary = $this->payroll->summarizePayrollReadiness($employees);
        $salaryReady = count($employees) - (int) ($readinessSummary['employees_without_salary'] ?? 0);
        $attendanceReady = count($employees) - (int) ($readinessSummary['employees_without_attendance'] ?? 0);
        // The old overview/prerequisite totals include some Exit Settlement cases.
        // Use the exact calculation eligibility population for all V2 counters.
        $prerequisites['active_employees'] = count($employees);
        $prerequisites['employees_with_salary'] = $salaryReady;
        $prerequisites['employees_without_salary'] = (int) ($readinessSummary['employees_without_salary'] ?? 0);
        $prerequisites['employees_with_attendance_summary'] = $attendanceReady;
        $prerequisites['employees_without_attendance_summary'] = (int) ($readinessSummary['employees_without_attendance'] ?? 0);
        $prerequisites['employees_without_bank'] = (int) ($readinessSummary['employees_without_bank'] ?? 0);
        $prerequisites['employees_ready'] = (int) ($readinessSummary['employees_ready'] ?? 0);
        $prerequisites['employees_requiring_attention'] = (int) ($readinessSummary['employees_requiring_attention'] ?? 0);
        $prerequisites['employees_blocked'] = (int) ($readinessSummary['employees_blocked'] ?? 0);
        $prerequisites['draft_blockers'] = (int) ($readinessSummary['employees_blocked'] ?? 0);
        $run = $this->payroll->getPayrollRunByMonth($brandId, $month);
        $runId = (int) ($run['id'] ?? 0);
        $items = $runId ? $this->payroll->getPayrollRegisterItems($brandId, $runId, 10000) : array();
        $payslips = $runId ? $this->payroll->getPayslipRegisterRows($brandId, $runId, 10000) : array();
        $finance = $runId ? $this->payroll->getExistingPayrollFinanceExport($brandId, $runId) : array();
        $exports = $runId ? $this->payroll->getPayrollErpExports($brandId, $runId) : array();
        $state = $this->state($run, $items, $payslips, $finance, $exports, $prerequisites);

        return array(
            'v2_month' => $month,
            'v2_month_label' => date('F Y', strtotime($month)),
            'v2_overview' => array(),
            'v2_prerequisites' => $prerequisites,
            'v2_readiness_summary' => $readinessSummary,
            'v2_run' => $run,
            'v2_employees' => $employees,
            'v2_exit_exclusions' => $this->payroll->getExitExcludedForMonth($brandId, $month),
            'v2_items' => $items,
            'v2_payslips' => $payslips,
            'v2_state' => $state,
            'v2_adjustments' => $this->payroll->getPayrollReviewMonthAdjustments($brandId, $month),
            'v2_departments' => $this->payroll->getPayrollReviewLookups($brandId)['departments'] ?? array(),
            'v2_recent_runs' => $this->payroll->getPayrollRuns($brandId, 24),
            'v2_clear_enabled' => \Config\HRMS_PayrollClearRun::enabled(),
        );
    }

    /** @return array<string,mixed> */
    public function state(array $run, array $items, array $payslips, array $finance, array $exports, array $pre): array
    {
        $runId = (int) ($run['id'] ?? 0);
        $status = strtolower(trim((string) ($run['status'] ?? 'not_started')));
        $payment = strtolower(trim((string) ($run['payment_status'] ?? 'pending')));
        $legacyStatus = in_array($status, array('sent_to_erp', 'erp_processing', 'erp_confirmed', 'completed', 'partially_paid'), true);
        // An existing external handoff may own payment; do not silently take it over in V2.
        $external = $legacyStatus || !empty($finance) || !empty($exports);
        $paid = $payment === 'paid' || $status === 'paid' || $status === 'completed';
        $blocked = 0;
        foreach ($items as $item) {
            if (in_array(strtolower((string) ($item['status'] ?? '')), array('failed', 'on_hold', 'skipped'), true)
                || in_array(strtolower((string) ($item['payment_status'] ?? '')), array('failed', 'on_hold'), true)) {
                $blocked++;
            }
        }
        $released = 0;
        foreach ($payslips as $slip) {
            if (strtolower((string) ($slip['status'] ?? '')) === 'released') {
                $released++;
            }
        }
        $missingSalary = (int) ($pre['employees_without_salary'] ?? 0);
        $attendanceIssues = (int) ($pre['attendance_unresolved_cases'] ?? 0);
        $draftBlockers = (int) ($pre['draft_blockers'] ?? $pre['employees_blocked'] ?? 0);
        $missingBank = (int) ($pre['employees_without_bank'] ?? 0);
        $hasPayslips = count($payslips) > 0;
        // Draft calculation readiness: employment + salary + attendance. Bank is warning-only.
        $canCalculate = !$external && !$paid && !$hasPayslips
            && in_array($status, array('not_started', 'draft', 'calculated', 'approved', 'reopened', 'failed'), true)
            && (int) ($pre['active_employees'] ?? 0) > 0
            && $missingSalary === 0 && $attendanceIssues === 0 && $draftBlockers === 0;
        $needsRecalculation = (int) ($run['recalculation_required'] ?? 0) === 1;
        $canFinalize = $runId > 0 && !$external && !$paid && count($items) > 0 && $blocked === 0
            && !$needsRecalculation && $attendanceIssues === 0
            && in_array($status, array('draft', 'calculated', 'approved', 'reopened'), true);
        // Payment readiness requires a company payroll bank destination for every employee.
        $canPay = $runId > 0 && !$external && !$paid && $status === 'locked' && count($items) > 0
            && $blocked === 0 && $missingBank === 0;
        $finalized = !$external && ($paid || in_array($status, array('locked', 'paid', 'completed'), true));
        $canGenerateSlips = $runId > 0 && $finalized && $blocked === 0 && count($payslips) < count($items);
        $canReleaseSlips = $runId > 0 && $finalized && count($payslips) > $released;

        if ($external) {
            $stage = 'legacy';
            $hint = 'An existing Finance/ERP export or legacy status is attached. This month is read-only in V2; manage it through historical Payroll Records.';
        } elseif ($paid && $released >= count($payslips) && $released > 0) {
            $stage = 'released';
            $hint = 'Payment confirmed and employee payslips released.';
        } elseif ($paid) {
            $stage = 'paid';
            $hint = $canGenerateSlips ? 'Generate employee payslips next.' : 'Review and release generated employee payslips.';
        } elseif ($status === 'locked') {
            $stage = 'finalized';
            $hint = 'Salaries can now be paid outside HRMS. Confirm payment afterwards.';
        } elseif ($runId > 0 && count($items) > 0) {
            $stage = 'calculated';
            $hint = $needsRecalculation
                ? 'Attendance changed after draft generation. Resolve attendance issues and recalculate the Payroll draft before finalizing.'
                : ($attendanceIssues > 0
                    ? 'Attendance has unresolved working-day evidence. Resolve it and regenerate this Payroll draft.'
                    : 'Review the calculated employee amounts before finalizing this month.');
        } else {
            $stage = 'not_started';
            $hint = 'Check readiness, then calculate payroll for this month.';
        }

        $primary = '';
        if ($canCalculate) $primary = 'calculate';
        if ($canFinalize) $primary = 'finalize';
        if ($canPay) $primary = 'payment';
        if ($canGenerateSlips) $primary = 'generate-payslips';
        if ($canReleaseSlips) $primary = 'release-payslips';

        return array(
            'stage' => $stage,
            'hint' => $hint,
            'external' => $external,
            'paid' => $paid,
            'blocked' => $blocked,
            'needs_recalculation' => $needsRecalculation,
            'missing_salary' => $missingSalary,
            'attendance_issues' => $attendanceIssues,
            'missing_bank' => $missingBank,
            'draft_blockers' => $draftBlockers,
            'can_calculate' => $canCalculate,
            'can_finalize' => $canFinalize,
            'can_pay' => $canPay,
            'can_generate_payslips' => $canGenerateSlips,
            'can_release_payslips' => $canReleaseSlips,
            'primary' => $primary,
            'payslips_count' => count($payslips),
            'payslips_released' => $released,
            'employee_count' => count($items),
        );
    }

    public function execute($brandId, string $month, string $action, int $runId, int $actorId, array $payload = array()): array
    {
        $month = $this->normalizeMonth($month);
        $run = $this->payroll->getPayrollRunByMonth($brandId, $month);
        $realRunId = (int) ($run['id'] ?? 0);
        if ($action === 'demo-reset-preview' || $action === 'demo-reset') {
            throw new RuntimeException('Demo payroll reset has been removed. Use Clear Payroll Run.');
        }
        if ($action === 'clear-payroll-preview' || $action === 'clear-payroll') {
            if (!\Config\HRMS_PayrollClearRun::enabled()) {
                throw new RuntimeException('Clear Payroll Run is turned off.');
            }
            if ($runId <= 0 || $runId !== $realRunId) {
                throw new RuntimeException('Payroll run changed. Refresh before clearing.');
            }
            $preview = $this->payroll->previewClearPayrollRun($brandId, $runId, $month);
            if ($action === 'clear-payroll-preview') {
                return $preview;
            }
            if (trim((string) ($payload['confirmation'] ?? '')) !== 'CLEAR PAYROLL') {
                throw new RuntimeException('Type CLEAR PAYROLL exactly to confirm.');
            }
            return $this->payroll->clearPayrollRun($brandId, $runId, $month, $actorId);
        }

        if ($action !== 'calculate' && ($realRunId === 0 || $realRunId !== $runId)) {
            throw new RuntimeException('The selected month or payroll run has changed. Reload before continuing.');
        }
        if ($action === 'calculate' && $runId !== 0 && $realRunId !== $runId) {
            throw new RuntimeException('The selected payroll run has changed. Reload before recalculating.');
        }
        $items = $realRunId ? $this->payroll->getPayrollRunItems($brandId, $realRunId, 10000) : array();
        $payslips = $realRunId ? $this->payroll->getPayslips($brandId, $realRunId, 10000) : array();
        $finance = $realRunId ? $this->payroll->getExistingPayrollFinanceExport($brandId, $realRunId) : array();
        $exports = $realRunId ? $this->payroll->getPayrollErpExports($brandId, $realRunId) : array();
        $prerequisites = $this->payroll->getPayrollReviewPrerequisites($brandId, $month);
        $employees = $this->payroll->getStandalonePayrollReadinessEmployees($brandId, $month);
        $readinessSummary = $this->payroll->summarizePayrollReadiness($employees);
        $prerequisites['active_employees'] = count($employees);
        $prerequisites['employees_without_salary'] = (int) ($readinessSummary['employees_without_salary'] ?? 0);
        $prerequisites['employees_without_bank'] = (int) ($readinessSummary['employees_without_bank'] ?? 0);
        $prerequisites['employees_blocked'] = (int) ($readinessSummary['employees_blocked'] ?? 0);
        $prerequisites['draft_blockers'] = (int) ($readinessSummary['employees_blocked'] ?? 0);
        $state = $this->state($run, $items, $payslips, $finance, $exports, $prerequisites);
        $allowed = array(
            'calculate' => 'can_calculate',
            'finalize' => 'can_finalize',
            'payment' => 'can_pay',
            'generate-payslips' => 'can_generate_payslips',
            'release-payslips' => 'can_release_payslips',
        );
        if (!isset($allowed[$action])) {
            throw new RuntimeException('Unsupported payroll action.');
        }
        if (!$state[$allowed[$action]]) {
            if ($state['external']) {
                throw new RuntimeException('This historical payroll run has an ERP/Finance handoff and is read-only in standalone V2.');
            }
            if ($action === 'finalize' && !empty($state['needs_recalculation'])) {
                throw new RuntimeException('Attendance changed after draft calculation. Recalculate Payroll before finalizing.');
            }
            if ($action === 'calculate' && !empty($state['missing_salary'])) {
                throw new RuntimeException('Salary structure missing for one or more employees. Open Employee Setup before calculating.');
            }
            if ($action === 'calculate' && (!empty($state['attendance_issues']) || !empty($state['draft_blockers']))) {
                throw new RuntimeException('Monthly attendance is unresolved for one or more employees. Resolve attendance before calculating.');
            }
            if ($action === 'payment' && !empty($state['missing_bank'])) {
                throw new RuntimeException('Payroll bank account not configured for one or more employees. Select a company payroll destination before confirming payment.');
            }
            throw new RuntimeException('This action is not available for the selected month. Review readiness and payroll status.');
        }

        if ($action === 'calculate') {
            $realRunId = $this->payroll->generatePayrollDraft($brandId, $month, $actorId);
            return array('run_id' => $realRunId, 'message' => 'Payroll calculated. Review each employee before finalizing.');
        }
        if ($action === 'finalize') {
            $this->payroll->lockPayroll($brandId, $realRunId, $actorId);
            return array('run_id' => $realRunId, 'message' => 'Payroll finalized and locked.');
        }
        if ($action === 'payment') {
            if (empty($payload['confirm_payment']) || (string) $payload['confirm_payment'] !== '1') {
                throw new RuntimeException('Confirm that salaries were paid before marking payment done.');
            }
            $paymentDate = trim((string) ($payload['payment_date'] ?? ''));
            $parsedDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $paymentDate);
            if (!$parsedDate || $parsedDate->format('Y-m-d') !== $paymentDate || $paymentDate > date('Y-m-d')) {
                throw new RuntimeException('Provide a valid payment date that is not in the future.');
            }
            $result = $this->payroll->markPayrollPaymentDone($brandId, $realRunId, $payload, $actorId);
            return array('run_id' => $realRunId, 'message' => !empty($result['already_paid']) ? 'Payment was already confirmed.' : 'Payment marked done.');
        }
        if ($action === 'generate-payslips') {
            $count = $this->payroll->generatePayslips($brandId, $realRunId, $actorId);
            return array('run_id' => $realRunId, 'message' => $count . ' payslips generated.');
        }
        $count = $this->payroll->releasePayslips($brandId, $realRunId, $actorId);
        return array('run_id' => $realRunId, 'message' => $count . ' payslips released.');
    }
}
