<?php

namespace App\Models\HRMS;

use Config\Database;
use RuntimeException;

class HRMSPayrollModel extends HRMSBaseModel
{
    protected array $payrollTables = [
        'statutory_settings'      => 'hrms_payroll_statutory_settings',
        'salary_templates'        => 'hrms_salary_templates',
        'template_components'     => 'hrms_salary_template_components',
        'salary_structures'       => 'hrms_employee_salary_structures',
        'salary_components'       => 'hrms_employee_salary_components',
        'payroll_runs'            => 'hrms_payroll_runs',
        'payroll_items'           => 'hrms_payroll_run_items',
        'payroll_item_components' => 'hrms_payroll_run_item_components',
        'payslips'                => 'hrms_payslips',
        'erp_exports'             => 'hrms_payroll_erp_exports',
        'erp_export_items'        => 'hrms_payroll_erp_export_items',
        'audit_logs'              => 'hrms_payroll_audit_logs',
        'monthly_attendance'      => 'hrms_monthly_attendance_summaries',
        'adjustments'             => 'hrms_payroll_adjustments',
        'component_definitions'   => 'hrms_payroll_component_definitions',
    ];

    private array $columnCache = [];

    protected function payrollTable(string $key): string
    {
        if (!isset($this->payrollTables[$key])) {
            throw new RuntimeException('Unknown payroll table key: ' . $key);
        }

        return $this->payrollTables[$key];
    }

    /**
     * Informational list only: Exit Settlement owns these wages, never include
     * excluded employees in gross/net payroll totals. Scoped by month and brand.
     */
    public function getExitExcludedForMonth($brandId, string $month): array
    {
        $monthStart = $this->monthStart($month);
        $monthEnd = date('Y-m-t', strtotime($monthStart));
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            return array();
        }
        return $this->fetchAll(
            "SELECT ex.id AS exit_case_id,ex.employee_id,ex.case_number,ex.exit_type,ex.status AS exit_status,
                    ex.confirmed_last_working_date,u.display_name,u.employee_code,
                    d.department_name
             FROM hrms_exit_v2_cases ex
             INNER JOIN hrms_users u ON u.id=ex.employee_id AND u.brand_id=ex.brand_id
             LEFT JOIN hrms_departments d ON d.id=u.department_id AND d.brand_id=u.brand_id
             WHERE ex.brand_id=? AND ex.confirmed_last_working_date IS NOT NULL
               AND ex.confirmed_last_working_date<=?
               AND (ex.status IN ('offboarding','completed','withdrawal_pending')
                    OR (ex.status='on_hold' AND ex.approved_at IS NOT NULL))
             ORDER BY ex.confirmed_last_working_date DESC,ex.id DESC LIMIT 200",
            array($brandId, $monthEnd)
        );
    }

    public function getPayrollOverview($brandId, ?string $month = null): array
    {
        $monthStart = $this->monthStart($month);
        $monthEnd = date('Y-m-t', strtotime($monthStart));
        $year = substr($monthStart, 0, 4);
        // HRMS Payroll now uses one standalone lifecycle regardless of Finance availability.
        // Legacy Finance bridge data is preserved for historical compatibility only.
        $financeEnabled = false;

        $runsTable = $this->payrollTable('payroll_runs');
        $itemsTable = $this->payrollTable('payroll_items');
        $salaryTable = $this->payrollTable('salary_structures');
        $usersTable = $this->tableName('users');
        $monthlyTable = $this->payrollTable('monthly_attendance');
        $branchesTable = $this->tableName('branches');
        $departmentsTable = $this->tableName('departments');
        $designationsTable = $this->tableName('designations');

        $currentRun = $this->getPayrollRunByMonth($brandId, $monthStart);
        $latestAnyRun = $this->getLatestPayrollRun($brandId);

        $exitExclusion = \App\Services\HRMS\ExitManagementV2\ExitPayrollEligibility::notExcludedSql($monthEnd);
        $activeEmployees = (int) ($this->fetchOne(
            "SELECT COUNT(*) AS total
             FROM {$usersTable} u
             WHERE u.brand_id = ? AND u.user_type = 'employee'
               AND (u.joining_date IS NULL OR u.joining_date <= ?)
               AND (u.exit_date IS NULL OR u.exit_date >= ?)
               AND (
                    u.status = 'active'
                    OR (u.status IN ('resigned','terminated','retired','contract_completed','internship_completed','separated_absconding','mutually_separated','deceased')
                        AND u.exit_date IS NOT NULL AND u.exit_date >= ?)
               )
               {$exitExclusion}",
            [$brandId, $monthEnd, $monthStart, $monthStart]
        )['total'] ?? 0);

        $salaryStats = $this->fetchOne(
            "SELECT
                COUNT(DISTINCT s.user_id) AS assigned_salary,
                COALESCE(SUM(s.monthly_gross), 0) AS monthly_gross_total,
                COALESCE(SUM(s.monthly_ctc), 0) AS monthly_ctc_total,
                COALESCE(SUM(s.pf_enabled = 1), 0) AS pf_enabled_count,
                COALESCE(SUM(s.esi_enabled = 1), 0) AS esi_enabled_count,
                COALESCE(SUM(s.tds_enabled = 1), 0) AS tds_enabled_count,
                COALESCE(SUM(s.professional_tax_enabled = 1), 0) AS pt_enabled_count
             FROM {$salaryTable} s
             INNER JOIN {$usersTable} u ON u.id = s.user_id AND u.brand_id = s.brand_id
             WHERE s.brand_id = ?
               AND s.status = 'active'
               AND s.effective_from <= GREATEST(?, COALESCE(u.joining_date, ?))
               AND (s.effective_to IS NULL OR s.effective_to >= GREATEST(?, COALESCE(u.joining_date, ?)))
               AND s.id = (
                    SELECT s2.id
                    FROM {$salaryTable} s2
                    WHERE s2.brand_id = s.brand_id AND s2.user_id = s.user_id
                      AND s2.status = 'active'
                      AND s2.effective_from <= GREATEST(?, COALESCE(u.joining_date, ?))
                      AND (s2.effective_to IS NULL OR s2.effective_to >= GREATEST(?, COALESCE(u.joining_date, ?)))
                    ORDER BY s2.effective_from DESC, s2.id DESC
                    LIMIT 1
               )
               AND u.user_type = 'employee'
               AND (u.joining_date IS NULL OR u.joining_date <= ?)
               AND (u.exit_date IS NULL OR u.exit_date >= ?)
               AND (
                    u.status = 'active'
                    OR (u.status IN ('resigned','terminated','retired','contract_completed','internship_completed','separated_absconding','mutually_separated','deceased')
                        AND u.exit_date IS NOT NULL AND u.exit_date >= ?)
               )
               {$exitExclusion}",
            [$brandId, $monthStart, $monthStart, $monthStart, $monthStart, $monthStart, $monthStart, $monthStart, $monthStart, $monthEnd, $monthStart, $monthStart]
        );

        $attendanceStats = $this->fetchOne(
            "SELECT
                COUNT(DISTINCT m.user_id) AS attendance_summary_count,
                COUNT(DISTINCT CASE WHEN m.status IN ('calculated','locked') THEN m.user_id END) AS attendance_ready,
                COALESCE(SUM(m.working_days), 0) AS working_days_total,
                COALESCE(SUM(m.payable_days), 0) AS payable_days_total,
                COALESCE(SUM(m.absent_days), 0) AS absent_days_total,
                COALESCE(SUM(m.late_days), 0) AS late_days_total,
                COALESCE(SUM(m.total_overtime_minutes), 0) AS overtime_minutes_total,
                COALESCE(AVG(m.attendance_percentage), 0) AS attendance_percentage
             FROM {$monthlyTable} m
             INNER JOIN {$usersTable} u ON u.id = m.user_id AND u.brand_id = m.brand_id
             WHERE m.brand_id = ? AND m.attendance_month = ?
               AND u.user_type = 'employee'
               AND (u.joining_date IS NULL OR u.joining_date <= ?)
               AND (u.exit_date IS NULL OR u.exit_date >= ?)
               AND (
                    u.status = 'active'
                    OR (u.status IN ('resigned','terminated','retired','contract_completed','internship_completed','separated_absconding','mutually_separated','deceased')
                        AND u.exit_date IS NOT NULL AND u.exit_date >= ?)
               )
               {$exitExclusion}",
            [$brandId, $monthStart, $monthEnd, $monthStart, $monthStart]
        );

        $assignedSalary = (int) ($salaryStats['assigned_salary'] ?? 0);
        $attendanceReady = (int) ($attendanceStats['attendance_ready'] ?? 0);
        $pendingSalary = max(0, $activeEmployees - $assignedSalary);
        $pendingAttendance = max(0, $activeEmployees - $attendanceReady);

        $runStats = [
            'items' => 0,
            'gross_total' => 0.0,
            'earning_total' => 0.0,
            'deduction_total' => 0.0,
            'employer_contribution_total' => 0.0,
            'bonus_total' => 0.0,
            'overtime_total' => 0.0,
            'lop_total' => 0.0,
            'late_total' => 0.0,
            'net_payable_total' => 0.0,
            'erp_pending' => 0,
            'erp_failed' => 0,
            'payment_pending' => 0,
            'payment_failed' => 0,
            'payment_paid' => 0,
        ];

        if (!empty($currentRun)) {
            $row = $this->fetchOne(
                "SELECT
                    COUNT(*) AS items,
                    COALESCE(SUM(monthly_gross), 0) AS gross_total,
                    COALESCE(SUM(gross_earnings), 0) AS earning_total,
                    COALESCE(SUM(employee_deduction_total), 0) AS deduction_total,
                    COALESCE(SUM(employer_contribution_total), 0) AS employer_contribution_total,
                    COALESCE(SUM(bonus_amount), 0) AS bonus_total,
                    COALESCE(SUM(overtime_amount), 0) AS overtime_total,
                    COALESCE(SUM(lop_deduction), 0) AS lop_total,
                    COALESCE(SUM(late_deduction), 0) AS late_total,
                    COALESCE(SUM(net_payable), 0) AS net_payable_total,
                    COALESCE(SUM(erp_status IN ('not_sent','queued','sent','processing','accepted')), 0) AS erp_pending,
                    COALESCE(SUM(erp_status = 'failed'), 0) AS erp_failed,
                    COALESCE(SUM(payment_status IN ('not_started','queued','sent','processing','on_hold')), 0) AS payment_pending,
                    COALESCE(SUM(payment_status = 'failed'), 0) AS payment_failed,
                    COALESCE(SUM(payment_status = 'paid'), 0) AS payment_paid
                 FROM {$itemsTable}
                 WHERE brand_id = ? AND payroll_run_id = ?",
                [$brandId, (int) $currentRun['id']]
            );

            if ($row) {
                $runStats = [
                    'items' => (int) ($row['items'] ?? 0),
                    'gross_total' => (float) ($row['gross_total'] ?? 0),
                    'earning_total' => (float) ($row['earning_total'] ?? 0),
                    'deduction_total' => (float) ($row['deduction_total'] ?? 0),
                    'employer_contribution_total' => (float) ($row['employer_contribution_total'] ?? 0),
                    'bonus_total' => (float) ($row['bonus_total'] ?? 0),
                    'overtime_total' => (float) ($row['overtime_total'] ?? 0),
                    'lop_total' => (float) ($row['lop_total'] ?? 0),
                    'late_total' => (float) ($row['late_total'] ?? 0),
                    'net_payable_total' => (float) ($row['net_payable_total'] ?? 0),
                    'erp_pending' => (int) ($row['erp_pending'] ?? 0),
                    'erp_failed' => (int) ($row['erp_failed'] ?? 0),
                    'payment_pending' => (int) ($row['payment_pending'] ?? 0),
                    'payment_failed' => (int) ($row['payment_failed'] ?? 0),
                    'payment_paid' => (int) ($row['payment_paid'] ?? 0),
                ];
            }
        }

        $yearStats = $this->fetchOne(
            "SELECT
                COUNT(*) AS runs,
                COALESCE(SUM(total_employees), 0) AS employee_total,
                COALESCE(SUM(gross_total), 0) AS gross_total,
                COALESCE(SUM(deduction_total), 0) AS deduction_total,
                COALESCE(SUM(employer_contribution_total), 0) AS employer_contribution_total,
                COALESCE(SUM(net_payable_total), 0) AS net_total,
                COALESCE(SUM(payment_status = 'paid'), 0) AS paid_runs,
                COALESCE(SUM(erp_status = 'failed' OR payment_status = 'failed'), 0) AS failed_runs
             FROM {$runsTable}
             WHERE brand_id = ? AND payroll_month >= ? AND payroll_month <= ?",
            [$brandId, $year . '-01-01', $year . '-12-01']
        );

        $missingSalary = $this->fetchAll(
            "SELECT u.id, u.employee_code, u.display_name, b.branch_name, d.department_name, des.designation_name
             FROM {$usersTable} u
             LEFT JOIN {$branchesTable} b ON b.id = u.branch_id
             LEFT JOIN {$departmentsTable} d ON d.id = u.department_id
             LEFT JOIN {$designationsTable} des ON des.id = u.designation_id
             WHERE u.brand_id = ?
               AND u.user_type = 'employee'
               AND (u.joining_date IS NULL OR u.joining_date <= ?)
               AND (u.exit_date IS NULL OR u.exit_date >= ?)
               AND (u.status = 'active' OR (u.status IN ('resigned','terminated','retired','contract_completed','internship_completed','separated_absconding','mutually_separated','deceased') AND u.exit_date IS NOT NULL AND u.exit_date >= ?))
               {$exitExclusion}
               AND NOT EXISTS (
                    SELECT 1 FROM {$salaryTable} s
                    WHERE s.brand_id = u.brand_id
                      AND s.user_id = u.id
                      AND s.status = 'active'
                      AND s.effective_from <= GREATEST(?, COALESCE(u.joining_date, ?))
                      AND (s.effective_to IS NULL OR s.effective_to >= GREATEST(?, COALESCE(u.joining_date, ?)))
               )
             ORDER BY u.display_name ASC
             LIMIT 10",
            [$brandId, $monthEnd, $monthStart, $monthStart, $monthStart, $monthStart, $monthStart, $monthStart]
        );

        $missingAttendance = $this->fetchAll(
            "SELECT u.id, u.employee_code, u.display_name, b.branch_name, d.department_name, des.designation_name
             FROM {$usersTable} u
             LEFT JOIN {$branchesTable} b ON b.id = u.branch_id
             LEFT JOIN {$departmentsTable} d ON d.id = u.department_id
             LEFT JOIN {$designationsTable} des ON des.id = u.designation_id
             WHERE u.brand_id = ?
               AND u.user_type = 'employee'
               AND (u.joining_date IS NULL OR u.joining_date <= ?)
               AND (u.exit_date IS NULL OR u.exit_date >= ?)
               AND (u.status = 'active' OR (u.status IN ('resigned','terminated','retired','contract_completed','internship_completed','separated_absconding','mutually_separated','deceased') AND u.exit_date IS NOT NULL AND u.exit_date >= ?))
               {$exitExclusion}
               AND NOT EXISTS (
                    SELECT 1 FROM {$monthlyTable} m
                    WHERE m.brand_id = u.brand_id
                      AND m.user_id = u.id
                      AND m.attendance_month = ?
                      AND m.status IN ('calculated','locked')
               )
             ORDER BY u.display_name ASC
             LIMIT 10",
            [$brandId, $monthEnd, $monthStart, $monthStart, $monthStart]
        );

        $departmentSummary = $this->fetchAll(
            "SELECT
                COALESCE(d.department_name, 'No Department') AS department_name,
                COUNT(DISTINCT u.id) AS employee_count,
                COUNT(DISTINCT s.user_id) AS salary_ready,
                COUNT(DISTINCT CASE WHEN m.status IN ('calculated','locked') THEN m.user_id END) AS attendance_ready,
                COALESCE(SUM(s.monthly_gross), 0) AS gross_total
             FROM {$usersTable} u
             LEFT JOIN {$departmentsTable} d ON d.id = u.department_id
             LEFT JOIN {$salaryTable} s
                    ON s.brand_id = u.brand_id
                   AND s.user_id = u.id
                   AND s.status = 'active'
                   AND s.effective_from <= GREATEST(?, COALESCE(u.joining_date, ?))
                   AND (s.effective_to IS NULL OR s.effective_to >= GREATEST(?, COALESCE(u.joining_date, ?)))
             LEFT JOIN {$monthlyTable} m
                    ON m.brand_id = u.brand_id
                   AND m.user_id = u.id
                   AND m.attendance_month = ?
             WHERE u.brand_id = ? AND u.user_type = 'employee'
               AND (u.joining_date IS NULL OR u.joining_date <= ?)
               AND (u.exit_date IS NULL OR u.exit_date >= ?)
               AND (u.status = 'active' OR (u.status IN ('resigned','terminated','retired','contract_completed','internship_completed','separated_absconding','mutually_separated','deceased') AND u.exit_date IS NOT NULL AND u.exit_date >= ?))
               {$exitExclusion}
             GROUP BY COALESCE(d.department_name, 'No Department')
             ORDER BY employee_count DESC, department_name ASC
             LIMIT 6",
            [$monthStart, $monthStart, $monthStart, $monthStart, $monthStart, $brandId, $monthEnd, $monthStart, $monthStart]
        );

        $salaryCoverage = $activeEmployees > 0 ? round(($assignedSalary / $activeEmployees) * 100, 2) : 0.0;
        $attendanceCoverage = $activeEmployees > 0 ? round(($attendanceReady / $activeEmployees) * 100, 2) : 0.0;

        $readiness = [
            [
                'key' => 'employees',
                'label' => 'Active Employees',
                'value' => $activeEmployees,
                'status' => $activeEmployees > 0 ? 'ok' : 'blocked',
                'note' => $activeEmployees > 0 ? 'Employees available for payroll.' : 'Add active employees before payroll.',
            ],
            [
                'key' => 'salary',
                'label' => 'Salary Structure',
                'value' => $assignedSalary . '/' . $activeEmployees,
                'status' => $pendingSalary > 0 ? 'warning' : 'ok',
                'note' => $pendingSalary > 0 ? $pendingSalary . ' employee(s) need salary setup.' : 'Salary setup is complete.',
            ],
            [
                'key' => 'attendance',
                'label' => 'Attendance Summary',
                'value' => $attendanceReady . '/' . $activeEmployees,
                'status' => $pendingAttendance > 0 ? 'warning' : 'ok',
                'note' => $pendingAttendance > 0
                    ? $pendingAttendance . ' employee summary row(s) are not built yet. Payroll will prepare them automatically when the draft is calculated.'
                    : 'Monthly attendance summaries are available. Payroll will refresh them before calculation.',
            ],
            [
                'key' => 'draft',
                'label' => 'Payroll Draft',
                'value' => !empty($currentRun) ? $this->labelize($currentRun['status'] ?? 'draft') : 'Not Started',
                'status' => !empty($currentRun) ? 'ok' : ($pendingSalary > 0 || $pendingAttendance > 0 ? 'warning' : 'blocked'),
                'note' => !empty($currentRun) ? 'Draft/run exists for selected month.' : 'Generate draft from Process Payroll.',
            ],
            $financeEnabled ? [
                'key' => 'erp',
                'label' => 'Finance / Payment',
                'value' => !empty($currentRun)
                    ? $this->uiFinanceStatusLabel(
                        (string) ($currentRun['erp_status'] ?? 'not_sent'),
                        'not_sent',
                        (string) ($currentRun['status'] ?? '')
                    ) . ' / ' . $this->uiPaymentStatusLabel((string) ($currentRun['payment_status'] ?? 'pending'))
                    : 'Not Sent to Finance',
                'status' => !empty($currentRun) && $this->isGoodErpStatus($currentRun['erp_status'] ?? '') ? 'ok' : 'warning',
                'note' => !empty($currentRun)
                    ? 'Finance status: ' . $this->uiFinanceStatusLabel((string) ($currentRun['erp_status'] ?? 'not_sent'), 'not_sent', (string) ($currentRun['status'] ?? '')) . '.'
                    : 'Finance handoff happens from Process Payroll after lock.',
            ] : [
                'key' => 'payment',
                'label' => 'Payment Status',
                'value' => !empty($currentRun)
                    ? $this->uiPaymentStatusLabel((string) ($currentRun['payment_status'] ?? 'pending'))
                    : 'Not Started',
                'status' => !empty($currentRun) && (string) ($currentRun['payment_status'] ?? '') === 'paid' ? 'ok' : 'warning',
                'note' => !empty($currentRun) && (string) ($currentRun['payment_status'] ?? '') === 'paid'
                    ? 'Payment has been confirmed by HR/Admin.'
                    : 'Standalone payroll: finalize the run, then mark payment done when the external payment is completed.',
            ],
        ];

        $nextAction = $this->buildOverviewNextAction(
            $activeEmployees,
            $pendingSalary,
            $pendingAttendance,
            $currentRun,
            $financeEnabled
        );

        return [
            'selectedMonth' => $monthStart,
            'selectedMonthLabel' => $this->monthLabel($monthStart),
            'currentRun' => $currentRun,
            'latestRun' => $currentRun,
            'latestAnyRun' => $latestAnyRun,
            'recentRuns' => $this->getPayrollRuns($brandId, 8),
            'readiness' => $readiness,
            'nextAction' => $nextAction,
            'finance_enabled' => $financeEnabled,
            'departmentSummary' => $departmentSummary,
            'missingSalary' => $missingSalary,
            'missingAttendance' => $missingAttendance,
            'runStats' => $runStats,
            'stats' => [
                'active_employees' => $activeEmployees,
                'assigned_salary' => $assignedSalary,
                'pending_salary' => $pendingSalary,
                'salary_coverage' => $salaryCoverage,
                'attendance_ready' => $attendanceReady,
                'pending_attendance' => $pendingAttendance,
                'attendance_coverage' => $attendanceCoverage,
                'attendance_percentage' => (float) ($attendanceStats['attendance_percentage'] ?? 0),
                'monthly_gross_total' => (float) ($salaryStats['monthly_gross_total'] ?? 0),
                'monthly_ctc_total' => (float) ($salaryStats['monthly_ctc_total'] ?? 0),
                'pf_enabled_count' => (int) ($salaryStats['pf_enabled_count'] ?? 0),
                'esi_enabled_count' => (int) ($salaryStats['esi_enabled_count'] ?? 0),
                'tds_enabled_count' => (int) ($salaryStats['tds_enabled_count'] ?? 0),
                'pt_enabled_count' => (int) ($salaryStats['pt_enabled_count'] ?? 0),
                'working_days_total' => (float) ($attendanceStats['working_days_total'] ?? 0),
                'payable_days_total' => (float) ($attendanceStats['payable_days_total'] ?? 0),
                'absent_days_total' => (float) ($attendanceStats['absent_days_total'] ?? 0),
                'late_days_total' => (float) ($attendanceStats['late_days_total'] ?? 0),
                'overtime_minutes_total' => (int) ($attendanceStats['overtime_minutes_total'] ?? 0),
                'runs_this_year' => (int) ($yearStats['runs'] ?? 0),
                'net_this_year' => (float) ($yearStats['net_total'] ?? 0),
                'gross_this_year' => (float) ($yearStats['gross_total'] ?? 0),
                'deduction_this_year' => (float) ($yearStats['deduction_total'] ?? 0),
                'employee_total_this_year' => (int) ($yearStats['employee_total'] ?? 0),
                'paid_runs_this_year' => (int) ($yearStats['paid_runs'] ?? 0),
                'failed_runs_this_year' => (int) ($yearStats['failed_runs'] ?? 0),
            ],
        ];
    }

    public function getSalaryStructurePageData($brandId, ?string $selectedMonth = null): array
    {
        $payrollMonth = $this->monthStart($selectedMonth);
        $templatesTable = $this->payrollTable('salary_templates');
        $componentsTable = $this->payrollTable('template_components');
        $salaryTable = $this->payrollTable('salary_structures');
        $usersTable = $this->tableName('users');
        $departmentsTable = $this->tableName('departments');
        $designationsTable = $this->tableName('designations');
        $branchesTable = $this->tableName('branches');
        $userColumns = $this->tableColumns($usersTable);
        $factorUserIdSelect = isset($userColumns['factor_user_id']) ? 'u.factor_user_id' : 'NULL AS factor_user_id';
        $externalUserIdSelect = 'NULL AS external_user_id';
        $externalEmailSelect = isset($userColumns['external_email']) ? 'u.external_email' : 'NULL AS external_email';

        $templates = $this->fetchAll(
            "SELECT t.*, t.monthly_gross AS gross_monthly,
                    (SELECT COUNT(DISTINCT s.user_id)
                       FROM {$salaryTable} s
                      WHERE s.salary_template_id = t.id
                        AND s.brand_id = t.brand_id
                        AND s.status = 'active'
                        AND s.effective_from <= CURDATE()
                        AND (s.effective_to IS NULL OR s.effective_to >= CURDATE())) AS assigned_employees
             FROM {$templatesTable} t
             WHERE t.brand_id = ? AND t.status <> 'archived'
             ORDER BY t.id ASC",
            [$brandId]
        );

        $templateComponents = $this->fetchAll(
            "SELECT c.*, c.salary_template_id AS template_id FROM {$componentsTable} c
             WHERE c.brand_id = ? AND c.status = 'active'
             ORDER BY c.salary_template_id ASC, c.sort_order ASC, c.id ASC",
            [$brandId]
        );

        $structures = $this->fetchAll(
            "SELECT s.*, u.employee_code, u.display_name, u.work_email, u.mobile,
                    {$factorUserIdSelect}, {$externalUserIdSelect}, {$externalEmailSelect},
                    b.branch_name, d.department_name, des.designation_name, u.joining_date,
                    t.template_name, t.template_code
             FROM {$salaryTable} s
             INNER JOIN {$usersTable} u ON u.id = s.user_id
             LEFT JOIN {$branchesTable} b ON b.id = u.branch_id
             LEFT JOIN {$departmentsTable} d ON d.id = u.department_id
             LEFT JOIN {$designationsTable} des ON des.id = u.designation_id
             LEFT JOIN {$templatesTable} t ON t.id = s.salary_template_id
             WHERE s.brand_id = ? AND s.status <> 'archived'
             ORDER BY u.display_name ASC",
            [$brandId]
        );

        $employees = $this->fetchAll(
            "SELECT u.id, u.employee_code, u.display_name, u.branch_id, u.department_id, u.designation_id,
                    u.work_email, u.mobile, {$factorUserIdSelect}, {$externalUserIdSelect}, {$externalEmailSelect},
                    b.branch_name, d.department_name, des.designation_name
             FROM {$usersTable} u
             LEFT JOIN {$branchesTable} b ON b.id = u.branch_id
             LEFT JOIN {$departmentsTable} d ON d.id = u.department_id
             LEFT JOIN {$designationsTable} des ON des.id = u.designation_id
             WHERE u.brand_id = ? AND u.user_type = 'employee' AND u.status = 'active'
             ORDER BY u.display_name ASC",
            [$brandId]
        );

        $employeeBankAccounts = $this->getPayrollBankAccountsForHrmsEmployees(array_merge($employees, $structures));
        $this->attachSelectedPayrollBankAccounts($structures, $employeeBankAccounts);
        $this->attachPreferredPayrollBankAccounts($employees, $employeeBankAccounts);
        $componentSchemaReady = $this->payrollComponentDefinitionTableReady();
        $componentDefinitions = $this->getPayrollComponentDefinitions($brandId);

        // Use the same month-start eligibility and effective-dated salary rule as
        // Process Payroll. Today's active employee list is NOT the payroll cohort.
        $monthReadiness = $this->getStandalonePayrollReadinessEmployees($brandId, $payrollMonth);
        $missingSalaryEmployees = [];
        $effectiveSalaryIds = [];
        foreach ($monthReadiness as $readyEmployee) {
            $salaryId = (int) ($readyEmployee['salary_structure_id'] ?? 0);
            if ($salaryId > 0 && (float) ($readyEmployee['salary_monthly_gross'] ?? 0) > 0) {
                $effectiveSalaryIds[$salaryId] = true;
            } else {
                $missingSalaryEmployees[] = $readyEmployee;
            }
        }
        $activeEmployeeCount = count($monthReadiness);
        $today = $payrollMonth;
        $assignedUsers = [];

        $monthlyGrossTotal = 0.0;
        $statutoryEnabledCount = 0;
        $recentRevisionCount = 0;
        $currentStructures = [];
        foreach ($structures as $structure) {
            $effectiveFrom = (string) ($structure['effective_from'] ?? '');
            $effectiveTo = (string) ($structure['effective_to'] ?? '');
            $isCurrent = isset($effectiveSalaryIds[(int) ($structure['id'] ?? 0)]);
            $structure['is_effective_for_payroll_month'] = $isCurrent ? 1 : 0;
            if ($isCurrent) {
                $currentStructures[] = $structure;
                $userId = (int) ($structure['user_id'] ?? 0);
                if ($userId > 0) {
                    $assignedUsers[$userId] = true;
                }
                $monthlyGrossTotal += (float) ($structure['monthly_gross'] ?? 0);
            if (!empty($structure['pf_enabled']) || !empty($structure['esi_enabled']) || !empty($structure['tds_enabled']) || !empty($structure['professional_tax_enabled'])) {
                $statutoryEnabledCount++;
                }
            }
            if (!empty($structure['updated_at']) && strtotime((string) $structure['updated_at']) >= strtotime('-30 days')) {
                $recentRevisionCount++;
            }
        }
        $assignedCount = count($effectiveSalaryIds);

        return [
            'templates' => $templates,
            'templateComponents' => $templateComponents,
            'salaryStructures' => $structures,
            'salaryMonth' => $payrollMonth,
            'salaryMonthLabel' => date('F Y', strtotime($payrollMonth)),
            'missingSalaryEmployees' => $missingSalaryEmployees,
            'salaryReadinessEmployees' => $monthReadiness,
            'employees' => $employees,
            'employeeBankAccounts' => $employeeBankAccounts,
            'componentDefinitions' => $componentDefinitions,
            'componentDefinitionSchemaReady' => $componentSchemaReady,
            'stats' => [
                'total_templates' => count($templates),
                'assigned_employees' => $assignedCount,
                'pending_mapping' => max(0, $activeEmployeeCount - $assignedCount),
                'active_employees' => $activeEmployeeCount,
                'avg_gross' => $this->averageGross($currentStructures),
                'monthly_gross_total' => $this->money($monthlyGrossTotal),
                'statutory_enabled' => $statutoryEnabledCount,
                'recent_revisions' => $recentRevisionCount,
            ],
        ];
    }



    /**
     * Read only company payroll configuration; excludes employee compensation,
     * bank account listings, and salary structure arrays.
     */
    public function getPayrollCompanySettingsData($brandId, string $month): array
    {
        $month = $this->monthStart($month);
        $templates = $this->payrollTable('salary_templates');
        $salary = $this->payrollTable('salary_structures');
        $settings = $this->payrollTable('statutory_settings');
        $templateRows = $this->fetchAll(
            "SELECT t.id, t.template_name, t.template_code, t.status, t.monthly_gross,
                    (SELECT COUNT(DISTINCT s.user_id) FROM {$salary} s
                      WHERE s.brand_id = t.brand_id AND s.salary_template_id = t.id
                        AND s.status = 'active' AND s.effective_from <= ?
                        AND (s.effective_to IS NULL OR s.effective_to >= ?)) AS assigned_employees
               FROM {$templates} t WHERE t.brand_id = ? AND t.status <> 'archived'
               ORDER BY t.template_name ASC, t.id ASC",
            [$month, $month, $brandId]
        );
        $policy = $this->fetchOne(
            "SELECT * FROM {$settings} WHERE brand_id = ? AND status = 'active'
               AND effective_from <= ? AND (effective_to IS NULL OR effective_to >= ?)
               ORDER BY effective_from DESC, id DESC LIMIT 1",
            [$brandId, $month, $month]
        );
        // Explicitly surface only the company policy fields needed for display.
        $allowed = array('effective_from', 'effective_to', 'pf_enabled', 'pf_employee_percent',
            'pf_employer_percent', 'pf_ceiling_enabled', 'pf_ceiling_amount', 'esi_enabled',
            'esi_employee_percent', 'esi_employer_percent', 'esi_wage_limit',
            'professional_tax_enabled', 'tds_enabled');
        $safePolicy = array();
        foreach ($allowed as $field) {
            if (array_key_exists($field, $policy)) {
                $safePolicy[$field] = $policy[$field];
            }
        }
        return array(
            'payrollConfigMonth' => $month,
            'payrollConfigComponents' => $this->getPayrollComponentDefinitions($brandId),
            'payrollConfigTemplates' => $templateRows,
            'payrollCompanyPolicy' => $safePolicy,
        );
    }

    public function getPayrollComponentDefinitions($brandId): array
    {
        $defaults = $this->defaultPayrollComponentDefinitions();
        if (!$this->payrollComponentDefinitionTableReady()) {
            return $defaults;
        }

        $table = $this->payrollTable('component_definitions');
        $this->ensurePayrollComponentDefinitionsForBrand($brandId, $defaults);
        $rows = $this->fetchAll(
            "SELECT * FROM {$table} WHERE brand_id = ? AND status <> 'archived' ORDER BY sort_order ASC, id ASC",
            [$brandId]
        );

        $byKey = [];
        foreach ($defaults as $row) {
            $byKey[(string) $row['component_key']] = $row;
        }
        foreach ($rows as $row) {
            $key = (string) ($row['component_key'] ?? '');
            if ($key === '') {
                continue;
            }
            $base = $byKey[$key] ?? [];
            $byKey[$key] = array_merge($base, $row, ['schema_ready' => true]);
        }

        $result = array_values($byKey);
        usort($result, static function ($a, $b) {
            $sortA = (int) ($a['sort_order'] ?? 100);
            $sortB = (int) ($b['sort_order'] ?? 100);
            if ($sortA === $sortB) {
                return strcmp((string) ($a['component_name'] ?? ''), (string) ($b['component_name'] ?? ''));
            }
            return $sortA <=> $sortB;
        });

        return $result;
    }


    private function ensurePayrollComponentDefinitionsForBrand($brandId, array $defaults): void
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || !$this->payrollComponentDefinitionTableReady()) {
            return;
        }
        $table = $this->payrollTable('component_definitions');
        $existingRows = $this->fetchAll("SELECT component_key FROM {$table} WHERE brand_id = ?", [$brandId]);
        $existing = [];
        foreach ($existingRows as $row) {
            $existing[(string) ($row['component_key'] ?? '')] = true;
        }
        foreach ($defaults as $definition) {
            $key = (string) ($definition['component_key'] ?? '');
            if ($key === '' || isset($existing[$key])) {
                continue;
            }
            $definition['brand_id'] = $brandId;
            unset($definition['id'], $definition['schema_ready']);
            $definition['created_at'] = $this->now();
            $this->insertRowFiltered($table, $definition);
            $existing[$key] = true;
        }
    }

    public function savePayrollComponentDefinition($brandId, array $data, int $actorUserId): array
    {
        if (!$this->payrollComponentDefinitionTableReady()) {
            throw new RuntimeException('Payroll component database patch is required before component definitions can be changed.');
        }

        $table = $this->payrollTable('component_definitions');
        $id = (int) ($data['id'] ?? 0);
        $existing = $id > 0
            ? $this->fetchOne("SELECT * FROM {$table} WHERE brand_id = ? AND id = ? LIMIT 1", [$brandId, $id])
            : [];

        $name = trim((string) ($data['component_name'] ?? ''));
        if ($name === '') {
            throw new RuntimeException('Component name is required.');
        }

        $key = trim((string) ($data['component_key'] ?? ''));
        if ($key === '') {
            $key = strtolower((string) preg_replace('/[^a-zA-Z0-9]+/', '_', $name));
            $key = trim($key, '_');
        }
        if (!preg_match('/^[a-z][a-z0-9_]{1,79}$/', $key)) {
            throw new RuntimeException('Component key must start with a letter and contain only lowercase letters, numbers, and underscores.');
        }

        $locked = !empty($existing['is_locked']);
        if ($locked) {
            $key = (string) $existing['component_key'];
        }

        $groups = ['fixed_earning', 'variable_earning', 'employee_deduction', 'employer_cost', 'reimbursement'];
        $sources = ['salary_structure', 'payroll', 'attendance', 'recruitment', 'performance', 'field_operations', 'leave_exit'];
        $calculations = ['fixed', 'percentage', 'source_amount', 'statutory', 'configured'];
        $bases = ['none', 'basic', 'gross', 'ctc', 'payable_days', 'approved_amount'];
        $frequencies = ['monthly', 'one_time', 'per_event', 'per_payroll'];
        $eligibilityModes = ['all', 'salary_structure', 'source_driven'];
        $statuses = ['active', 'inactive'];

        $group = (string) ($data['component_group'] ?? ($existing['component_group'] ?? 'variable_earning'));
        $source = (string) ($data['source_module'] ?? ($existing['source_module'] ?? 'payroll'));
        $calculation = (string) ($data['calculation_type'] ?? ($existing['calculation_type'] ?? 'fixed'));
        $base = (string) ($data['calculation_base'] ?? ($existing['calculation_base'] ?? 'none'));
        $frequency = (string) ($data['frequency'] ?? ($existing['frequency'] ?? 'monthly'));
        $eligibility = (string) ($data['eligibility_mode'] ?? ($existing['eligibility_mode'] ?? 'all'));
        $status = (string) ($data['status'] ?? ($existing['status'] ?? 'active'));

        if ($locked) {
            $group = (string) $existing['component_group'];
            $source = (string) $existing['source_module'];
            $calculation = (string) $existing['calculation_type'];
            $base = (string) $existing['calculation_base'];
            $frequency = (string) $existing['frequency'];
            $eligibility = (string) $existing['eligibility_mode'];
        }

        if (!in_array($group, $groups, true) || !in_array($source, $sources, true) || !in_array($calculation, $calculations, true)
            || !in_array($base, $bases, true) || !in_array($frequency, $frequencies, true)
            || !in_array($eligibility, $eligibilityModes, true) || !in_array($status, $statuses, true)) {
            throw new RuntimeException('Invalid payroll component configuration.');
        }

        $duplicate = $this->fetchOne(
            "SELECT id FROM {$table} WHERE brand_id = ? AND component_key = ? AND id <> ? LIMIT 1",
            [$brandId, $key, $id]
        );
        if ($duplicate) {
            throw new RuntimeException('A payroll component with this key already exists.');
        }

        $row = [
            'brand_id' => $brandId,
            'component_key' => $key,
            'component_name' => $name,
            'component_group' => $group,
            'source_module' => $source,
            'calculation_type' => $calculation,
            'calculation_base' => $base,
            'amount' => $this->money($data['amount'] ?? 0),
            'percentage_value' => $this->money($data['percentage_value'] ?? 0),
            'frequency' => $frequency,
            'eligibility_mode' => $eligibility,
            'trigger_key' => $this->nullIfEmpty($data['trigger_key'] ?? null),
            'description' => $this->nullIfEmpty($data['description'] ?? null),
            'affects_net_pay' => array_key_exists('affects_net_pay', $data) ? (!empty($data['affects_net_pay']) ? 1 : 0) : (int) ($existing['affects_net_pay'] ?? 1),
            'is_taxable' => array_key_exists('is_taxable', $data) ? (!empty($data['is_taxable']) ? 1 : 0) : (int) ($existing['is_taxable'] ?? 1),
            'status' => $status,
            'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'updated_at' => $this->now(),
        ];

        if ($id > 0) {
            if (!$existing) {
                throw new RuntimeException('Payroll component was not found.');
            }
            $this->updateRowsFiltered($table, $row, ['id' => $id, 'brand_id' => $brandId]);
        } else {
            $row['is_system'] = 0;
            $row['is_locked'] = 0;
            $row['integration_status'] = 'definition_only';
            $row['sort_order'] = 250;
            $row['created_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
            $row['created_at'] = $this->now();
            $id = $this->insertRowFiltered($table, $row);
        }

        $saved = $this->fetchOne("SELECT * FROM {$table} WHERE brand_id = ? AND id = ? LIMIT 1", [$brandId, $id]);
        $this->addPayrollAudit($brandId, 0, 'payroll_component.saved', 'Payroll component definition saved', $existing, $saved, $actorUserId);

        return $saved;
    }

    /**
     * Explicit HR action: apply a company-wide fixed or percentage component to
     * one UNPROCESSED month. Definitions alone never create payroll money.
     * Idempotency is delegated to the monthly Payroll Input natural key.
     */
    public function applyCompanyPayrollComponent($brandId, int $componentId, string $selectedMonth, int $actorId): array
    {
        $month = $this->monthStart($selectedMonth);
        if ($month > date('Y-m-01')) {
            throw new RuntimeException('Cannot apply payroll inputs to a future month.');
        }
        $run = $this->getPayrollRunByMonth($brandId, $month);
        if (!empty($run)) {
            throw new RuntimeException('This month already has a payroll run. Edit its inputs through a controlled draft recalculation workflow instead.');
        }
        if (!$this->payrollComponentDefinitionTableReady()) {
            throw new RuntimeException('Payroll component definitions schema is unavailable.');
        }
        $table = $this->payrollTable('component_definitions');
        $component = $this->fetchOne("SELECT * FROM {$table} WHERE brand_id = ? AND id = ? LIMIT 1", [$brandId, $componentId]);
        if (!$component || (string) $component['status'] !== 'active'
            || (string) $component['source_module'] !== 'payroll'
            || (string) $component['eligibility_mode'] !== 'all'
            || (string) $component['frequency'] !== 'monthly'
            || !in_array((string) $component['component_group'], ['variable_earning', 'employee_deduction'], true)
            || !in_array((string) $component['calculation_type'], ['fixed', 'percentage'], true)) {
            throw new RuntimeException('Only active, company-wide monthly payroll earnings or deductions can be applied here.');
        }
        $people = $this->getStandalonePayrollReadinessEmployees($brandId, $month);
        if (empty($people)) {
            throw new RuntimeException('No payroll-eligible employees for this month.');
        }
        foreach ($people as $person) {
            if (empty($person['salary_structure_id']) || (float) ($person['salary_monthly_gross'] ?? 0) <= 0) {
                throw new RuntimeException('Assign all eligible employee salaries before applying a company-wide payroll input.');
            }
        }
        if (!$this->db->begin_transaction()) {
            throw new RuntimeException('Unable to start monthly component transaction.');
        }
        try {
            $count = 0;
            $total = 0.0;
            foreach ($people as $person) {
                $amount = $this->money($component['amount'] ?? 0);
                if ((string) $component['calculation_type'] === 'percentage') {
                    $base = (string) ($component['calculation_base'] ?? 'gross');
                    if ($base !== 'gross' && $base !== 'basic') {
                        throw new RuntimeException('Percentage component base must be Gross or Basic.');
                    }
                    $baseValue = $base === 'basic'
                        ? (float) ($person['salary_basic_amount'] ?? 0)
                        : (float) $person['salary_monthly_gross'];
                    $pct = (float) ($component['percentage_value'] ?? 0);
                    if ($pct < 0 || $pct > 100) {
                        throw new RuntimeException('Component percentage must be between 0 and 100.');
                    }
                    $amount = $this->money($baseValue * $pct / 100);
                }
                if ($amount <= 0) continue;
                $this->upsertPayrollInput($brandId, [
                    'user_id' => (int) $person['employee_id'],
                    'payroll_month' => $month,
                    'adjustment_key' => (string) $component['component_key'],
                    'adjustment_type' => (string) $component['component_group'] === 'employee_deduction' ? 'deduction' : 'bonus',
                    'source_module' => 'payroll',
                    'source_record_id' => $componentId,
                    'title' => (string) $component['component_name'],
                    'amount' => $amount,
                    'status' => 'active',
                    'notes' => 'Explicit company-wide payroll component for ' . $month,
                ], $actorId);
                $count++;
                $total += $amount;
            }
            $this->addPayrollAudit($brandId, 0, 'payroll_component.month_applied',
                'Company-wide component applied to month', [],
                ['month' => $month, 'component_id' => $componentId, 'employees' => $count, 'total' => $this->money($total)], $actorId);
            if (!$this->db->commit()) {
                throw new RuntimeException('Unable to commit company-wide component inputs.');
            }
            return ['employees' => $count, 'total' => $this->money($total), 'month' => $month];
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    private function payrollComponentDefinitionTableReady(): bool
    {
        $table = $this->payrollTable('component_definitions');
        $row = $this->fetchOne(
            'SELECT 1 AS ok FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ? LIMIT 1',
            [$table]
        );
        return !empty($row);
    }

    private function defaultPayrollComponentDefinitions(): array
    {
        $rows = [
            ['basic', 'Basic Salary', 'fixed_earning', 'salary_structure', 'configured', 'gross', 'monthly', 'salary_structure', 'connected', 10, 1, 1, 'Employee salary structure amount.'],
            ['hra', 'House Rent Allowance', 'fixed_earning', 'salary_structure', 'configured', 'basic', 'monthly', 'salary_structure', 'connected', 20, 1, 1, 'Employee salary structure amount.'],
            ['special_allowance', 'Special Allowance', 'fixed_earning', 'salary_structure', 'configured', 'gross', 'monthly', 'salary_structure', 'connected', 30, 1, 1, 'Employee salary structure amount.'],
            ['overtime', 'Overtime Payout', 'variable_earning', 'attendance', 'source_amount', 'approved_amount', 'monthly', 'salary_structure', 'connected', 110, 1, 0, 'Attendance calculates approved payable overtime; Payroll consumes the result.'],
            ['no_leave_bonus', 'No Leave Bonus', 'variable_earning', 'attendance', 'fixed', 'none', 'monthly', 'source_driven', 'definition_only', 120, 1, 0, 'Company-defined attendance reward. Attendance decides monthly eligibility.'],
            ['referral_bonus', 'Referral Bonus', 'variable_earning', 'recruitment', 'fixed', 'none', 'one_time', 'source_driven', 'definition_only', 130, 1, 0, 'One-time reward created when Recruitment confirms the configured referral milestone.'],
            ['performance_bonus', 'Performance Bonus', 'variable_earning', 'performance', 'percentage', 'basic', 'per_payroll', 'source_driven', 'definition_only', 140, 1, 0, 'Performance determines the approved award; Payroll pays it through a monthly input.'],
            ['leave_encashment', 'Leave Encashment', 'variable_earning', 'leave_exit', 'source_amount', 'approved_amount', 'per_event', 'source_driven', 'legacy', 150, 1, 0, 'Leave or Exit determines eligible days and approved payout.'],
            ['reimbursement_claims', 'Reimbursement / Claims', 'reimbursement', 'field_operations', 'source_amount', 'approved_amount', 'per_event', 'source_driven', 'legacy', 160, 1, 0, 'Approved claims should flow into Payroll Inputs rather than recurring salary.'],
            ['employee_pf', 'Employee PF', 'employee_deduction', 'payroll', 'statutory', 'basic', 'monthly', 'salary_structure', 'connected', 210, 1, 1, 'Calculated from the employee statutory configuration.'],
            ['vpf', 'Voluntary PF', 'employee_deduction', 'payroll', 'statutory', 'basic', 'monthly', 'salary_structure', 'connected', 220, 1, 1, 'Employee opt-in voluntary PF deduction.'],
            ['employee_esi', 'Employee ESI', 'employee_deduction', 'payroll', 'statutory', 'gross', 'monthly', 'salary_structure', 'connected', 230, 1, 1, 'Calculated when ESI applies.'],
            ['professional_tax', 'Professional Tax', 'employee_deduction', 'payroll', 'statutory', 'gross', 'monthly', 'salary_structure', 'connected', 240, 1, 1, 'Configured statutory deduction.'],
            ['tds', 'TDS / Income Tax', 'employee_deduction', 'payroll', 'statutory', 'gross', 'monthly', 'salary_structure', 'connected', 250, 1, 1, 'Configured payroll tax deduction.'],
            ['lop_deduction', 'LOP / Absent Deduction', 'employee_deduction', 'attendance', 'source_amount', 'payable_days', 'monthly', 'source_driven', 'connected', 260, 1, 1, 'Attendance supplies LOP units; Payroll converts them to money once.'],
            ['employer_pf', 'Employer PF', 'employer_cost', 'payroll', 'statutory', 'basic', 'monthly', 'salary_structure', 'connected', 310, 0, 1, 'Employer statutory contribution.'],
            ['employer_esi', 'Employer ESI', 'employer_cost', 'payroll', 'statutory', 'gross', 'monthly', 'salary_structure', 'connected', 320, 0, 1, 'Employer statutory contribution.'],
            ['gratuity_provision', 'Gratuity Provision', 'employer_cost', 'payroll', 'statutory', 'basic', 'monthly', 'salary_structure', 'connected', 330, 0, 1, 'Employer-side gratuity provision.'],
            ['statutory_bonus_provision', 'Statutory Bonus Provision', 'employer_cost', 'payroll', 'configured', 'none', 'monthly', 'salary_structure', 'connected', 340, 0, 1, 'Configured employer-side statutory bonus provision.'],
        ];

        $result = [];
        foreach ($rows as $row) {
            [$key, $name, $group, $source, $calc, $base, $frequency, $eligibility, $integration, $sort, $net, $locked, $description] = $row;
            $result[] = [
                'id' => 0,
                'brand_id' => 0,
                'component_key' => $key,
                'component_name' => $name,
                'component_group' => $group,
                'source_module' => $source,
                'calculation_type' => $calc,
                'calculation_base' => $base,
                'amount' => '0.00',
                'percentage_value' => '0.0000',
                'frequency' => $frequency,
                'eligibility_mode' => $eligibility,
                'trigger_key' => null,
                'description' => $description,
                'affects_net_pay' => $net,
                'is_taxable' => $group === 'employer_cost' ? 0 : 1,
                'is_system' => 1,
                'is_locked' => $locked,
                'integration_status' => $integration,
                'sort_order' => $sort,
                'status' => in_array($key, ['no_leave_bonus', 'referral_bonus', 'performance_bonus'], true) ? 'inactive' : 'active',
                'schema_ready' => false,
            ];
        }
        return $result;
    }

    private function getPayrollBankAccountsForHrmsEmployees(array $employeeRows): array
    {
        $factorIdsByHrmsUser = [];
        foreach ($employeeRows as $row) {
            $hrmsUserId = (int) ($row['user_id'] ?? ($row['employee_id'] ?? ($row['id'] ?? 0)));
            if ($hrmsUserId <= 0) {
                continue;
            }

            $factorUserId = (int) ($row['factor_user_id'] ?? 0);
            if ($factorUserId <= 0) {
                continue;
            }

            $factorIdsByHrmsUser[$hrmsUserId] = $factorUserId;
        }

        if (empty($factorIdsByHrmsUser)) {
            return [];
        }

        $actorId = \App\Services\HRMS\FactorAssetContext::actorUserId();
        $brandId = \App\Services\HRMS\FactorAssetContext::brandId();
        $httpReady = \Config\FactorModuleAuthClient::ciEndpoint('bank') !== ''
            && \Config\FactorModuleAuthClient::apiKey() !== '';
        if (!$httpReady) {
            return $this->payrollBankAccountsFromFactorService($factorIdsByHrmsUser, $actorId, $brandId);
        }

        try {
            $rows = [];
            $listed = (new \App\Services\HRMS\FactorAssetHttpClient())->bankListMany(array_values($factorIdsByHrmsUser), $actorId, $brandId);
            foreach ($listed as $factorUserId => $result) {
                $factorUserId = (int) $factorUserId;
                if ($factorUserId <= 0) {
                    continue;
                }
                $accounts = $result['data']['accounts'] ?? [];
                if (empty($result['success']) || !is_array($accounts)) {
                    continue;
                }
                foreach ($accounts as $account) {
                    if (!is_array($account)) {
                        continue;
                    }
                    $account['factor_user_id'] = $factorUserId;
                    $account['payroll_primary'] = !empty($account['is_primary_payroll']) ? 1 : 0;
                    $account['payroll_enabled'] = !empty($account['allow_payroll_credit']) || !empty($account['is_primary_payroll']) ? 1 : 0;
                    $rows[] = $account;
                }
            }
            $accountsByFactor = [];
            foreach ($rows as $row) {
                $factorUserId = (int) ($row['factor_user_id'] ?? 0);
                if ($factorUserId <= 0) {
                    continue;
                }
                $row['id'] = (int) ($row['id'] ?? 0);
                $row['payroll_primary'] = !empty($row['payroll_primary']) ? 1 : 0;
                $row['payroll_enabled'] = !empty($row['payroll_enabled']) ? 1 : 0;
                $row['label'] = $this->formatPayrollBankAccountLabel($row);
                $accountsByFactor[$factorUserId][] = $row;
            }

            $accountsByHrmsUser = [];
            foreach ($factorIdsByHrmsUser as $hrmsUserId => $factorUserId) {
                $accountsByHrmsUser[$hrmsUserId] = $accountsByFactor[$factorUserId] ?? [];
            }

            return $accountsByHrmsUser;
        } catch (\Throwable $e) {
            log_message('error', 'Payroll bank account lookup failed: ' . $e->getMessage());
            return $this->payrollBankAccountsFromFactorService($factorIdsByHrmsUser, $actorId, $brandId);
        }
    }

    /**
     * Payroll bank read. HRMS has already authorized the payroll page.
     * Factor still checks module entitlement and branch scope for this employee.
     */
    private function readDelegatedPayrollBankList($factorUserId, $actorId, $brandId): array
    {
        $factorUserId = (int) $factorUserId;
        $actorId = (int) $actorId;
        $brandId = (string) $brandId;
        if ($factorUserId <= 0 || $actorId <= 0 || trim($brandId) === '') {
            return array('success' => false, 'outcome' => 'denied', 'data' => array('accounts' => array()));
        }
        $result = (new \App\Services\HRMS\FactorAssetHttpClient())->bankList($factorUserId, $actorId, $brandId);
        return is_array($result) ? $result : array('success' => false, 'outcome' => 'error', 'data' => array());
    }

    /**
     * Local payroll bank read when the Factor HTTP API is not configured.
     * Uses the same in-process Factor bank service as employee bank setup.
     */
    private function payrollBankAccountsFromFactorService(array $factorIdsByHrmsUser, $actorId, $brandId): array
    {
        $actorId = (int) $actorId;
        $brandId = (string) $brandId;
        if ($actorId <= 0 || $brandId === '') {
            return [];
        }
        $accountsByHrmsUser = [];
        $listedByFactor = (new \App\Services\HRMS\FactorAssetHttpClient())->bankListMany(array_values($factorIdsByHrmsUser), $actorId, $brandId);
        foreach ($factorIdsByHrmsUser as $hrmsUserId => $factorUserId) {
            $listed = $listedByFactor[(int) $factorUserId] ?? array();
            $rows = $listed['data']['accounts'] ?? array();
            $accounts = [];
            if (empty($listed['success']) || !is_array($rows)) {
                $accountsByHrmsUser[(int) $hrmsUserId] = [];
                continue;
            }
            foreach ($rows as $account) {
                if (!is_array($account)) {
                    continue;
                }
                $account['payroll_primary'] = !empty($account['is_primary_payroll']) ? 1 : 0;
                $account['payroll_enabled'] = !empty($account['allow_payroll_credit']) || !empty($account['is_primary_payroll']) ? 1 : 0;
                $account['label'] = $this->formatPayrollBankAccountLabel($account);
                $accounts[] = $account;
            }
            $accountsByHrmsUser[(int) $hrmsUserId] = $accounts;
        }
        return $accountsByHrmsUser;
    }

    private function attachSelectedPayrollBankAccounts(array &$structures, array $employeeBankAccounts): void
    {
        foreach ($structures as &$structure) {
            $userId = (int) ($structure['user_id'] ?? 0);
            $selectedId = (int) ($structure['payroll_bank_account_id'] ?? 0);
            $accounts = $employeeBankAccounts[$userId] ?? [];
            $selected = $this->pickPayrollBankAccount($accounts, $selectedId);
            $structure['payroll_bank_account'] = $selected;
            $structure['payroll_bank_account_label'] = !empty($selected)
                ? (string) ($selected['label'] ?? '')
                : 'Payroll bank account not configured';
            $structure['bank_selection_status'] = !empty($selected) ? (string) ($selected['verification_status'] ?? 'pending') : 'missing';
        }
        unset($structure);
    }

    private function attachPreferredPayrollBankAccounts(array &$employees, array $employeeBankAccounts): void
    {
        foreach ($employees as &$employee) {
            $userId = (int) ($employee['id'] ?? 0);
            $selected = $this->pickPayrollBankAccount($employeeBankAccounts[$userId] ?? [], 0);
            $employee['preferred_payroll_bank_account_id'] = !empty($selected) ? (int) ($selected['id'] ?? 0) : null;
            $employee['preferred_payroll_bank_account_label'] = !empty($selected)
                ? (string) ($selected['label'] ?? '')
                : 'Payroll bank account not configured';
            $employee['preferred_bank_verification_status'] = !empty($selected) ? (string) ($selected['verification_status'] ?? 'pending') : 'missing';
        }
        unset($employee);
    }

    /**
     * Resolve the company payroll bank destination only.
     * Never invent a destination by picking the first available Factor account.
     * Order: explicit salary-structure selection → Factor brand payroll destination
     * (is_primary_payroll). Anything else is "not configured".
     */
    private function pickPayrollBankAccount(array $accounts, int $selectedId = 0): array
    {
        if (empty($accounts)) {
            return [];
        }

        if ($selectedId > 0) {
            foreach ($accounts as $account) {
                if ((int) ($account['id'] ?? 0) === $selectedId) {
                    return $account;
                }
            }
            // Explicit id is set but not valid for this brand/user — do not fall back.
            return [];
        }

        foreach ($accounts as $account) {
            if (!empty($account['payroll_primary'])) {
                return $account;
            }
        }

        return [];
    }

    private function formatPayrollBankAccountLabel(array $bank): string
    {
        $bankName = trim((string) ($bank['bank_name'] ?? 'Bank'));
        $masked = trim((string) ($bank['account_number_masked'] ?? ''));
        if ($masked === '' && !empty($bank['account_number_last4'])) {
            $masked = 'XXXX' . (string) $bank['account_number_last4'];
        }
        if ($masked === '') {
            $masked = 'Account hidden';
        }
        $ifsc = trim((string) ($bank['ifsc_code'] ?? ''));
        $status = trim((string) ($bank['verification_status'] ?? 'pending'));

        $parts = [$bankName, $masked];
        if ($ifsc !== '') {
            $parts[] = $ifsc;
        }
        $parts[] = ucfirst(str_replace('_', ' ', $status));

        return implode(' · ', $parts);
    }

    private function factorDb()
    {
        return Database::connect('default', false);
    }

    private function factorTableExists(string $table): bool
    {
        try {
            // MySQL rejects "SHOW TABLES LIKE ?" as a prepared statement.
            $row = $this->factorDb()->query(
                'SELECT TABLE_NAME AS table_name
                 FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = ?
                 LIMIT 1',
                array($table)
            )->getRowArray();
            return !empty($row);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function isFinanceAvailableForBrand($brandId): bool
    {
        $config = config('HrmsFinance');
        if (empty($config->enabled)) {
            return false;
        }

        $allowed = isset($config->enabledHrmsBrandIds) && is_array($config->enabledHrmsBrandIds)
            ? array_values(array_filter(array_map('intval', $config->enabledHrmsBrandIds)))
            : array();

        // Empty allow-list preserves the existing global opt-in when Finance has
        // explicitly been enabled. Populate enabledHrmsBrandIds for brand-scoped use.
        return empty($allowed) || in_array($brandId, $allowed, true);
    }

    public function getProcessPayrollPageData($brandId, ?string $month = null): array
    {
        $monthStart = $this->monthStart($month);
        $overview = $this->getPayrollOverview($brandId, $monthStart);
        $run = $this->getPayrollRunByMonth($brandId, $monthStart);
        $items = $run ? $this->getPayrollRunItems($brandId, (int) $run['id'], 100) : [];
        $exports = $run ? $this->getPayrollErpExports($brandId, (int) $run['id']) : [];

        $financeExport = $run ? $this->getPayrollFinanceExport($brandId, (int) $run['id']) : [];

        $exitExclusions = array();
        try {
            $exitExclusions = (new \App\Services\HRMS\ExitManagementV2\ExitPayrollBridgeService())
                ->listExitExclusions($brandId, $monthStart);
        } catch (\Throwable $ignored) {
            $exitExclusions = array();
        }

        return [
            'selectedMonth' => $monthStart,
            'selectedMonthLabel' => $this->monthLabel($monthStart),
            'overview' => $overview,
            'run' => $run,
            'items' => $items,
            'exports' => $exports,
            'finance_export' => $financeExport,
            'finance_enabled' => false,
            'steps' => $this->payrollSteps($run, false),
            'ui_workflow' => $this->buildPayrollUiWorkflow($brandId, $run ?: null, $financeExport ?: null, 'process'),
            'exit_exclusions' => $exitExclusions,
            'exit_exclusion_count' => count($exitExclusions),
        ];
    }

    public function getPayrollRecordsPageData($brandId, int $requestedRunId = 0): array
    {
        $runs = $this->getPayrollRuns($brandId, 30);
        $selectedRun = $requestedRunId > 0 ? $this->getPayrollRunById($brandId, $requestedRunId) : array();
        if (empty($selectedRun)) {
        $selectedRun = $runs[0] ?? [];
        }
        $selectedRunId = (int) ($selectedRun['id'] ?? 0);
        $financeExport = $selectedRunId > 0 ? $this->getPayrollFinanceExport($brandId, $selectedRunId) : [];
        $items = $selectedRun ? $this->getPayrollRunItems($brandId, $selectedRunId, 50) : [];
        $payslips = $selectedRun ? $this->getPayslips($brandId, $selectedRunId, 50) : [];
        $exports = $selectedRun ? $this->getPayrollErpExports($brandId, $selectedRunId) : [];
        $stats = $this->payrollRecordStats($brandId);

        return [
            'runs' => $runs,
            'selectedRun' => $selectedRun,
            'items' => $items,
            'payslips' => $payslips,
            'exports' => $exports,
            'finance_export' => $financeExport,
            'finance_enabled' => false,
            'stats' => $stats,
            'ui_workflow' => $this->buildPayrollUiWorkflow($brandId, $selectedRun ?: null, $financeExport ?: null, 'records'),
        ];
    }

    public function saveEmployeeSalaryStructure($brandId, array $data, int $actorUserId): int
    {
        $salaryTable = $this->payrollTable('salary_structures');
        $usersTable = $this->tableName('users');
        $id = (int) ($data['id'] ?? 0);
        $revisionOfId = (int) ($data['revision_of_id'] ?? 0);
        $userId = (int) ($data['user_id'] ?? 0);
        if ($id > 0 && $revisionOfId > 0) throw new RuntimeException('An edit cannot also be a salary revision.');

        if ($userId <= 0) {
            throw new RuntimeException('Employee is required.');
        }

        $employee = $this->fetchOne("SELECT id, employee_code, display_name, branch_id FROM {$usersTable} WHERE brand_id = ? AND id = ? AND user_type = 'employee' LIMIT 1", [$brandId, $userId]);
        if (!$employee) {
            throw new RuntimeException('Selected employee was not found.');
        }
        $actorMaySave = (new \App\Services\HRMS\Employees\EmployeeAssignmentScopeService())
            ->actorMayOpenEmployee($brandId, $actorUserId, '', $employee['branch_id'] ?? '');
        if (!$actorMaySave) {
            throw new RuntimeException('You do not have access to assign salary for this employee.');
        }

        if ($id > 0) {
            $existingSalary = $this->fetchOne("SELECT id, user_id, effective_from, effective_to FROM {$salaryTable} WHERE brand_id = ? AND id = ? LIMIT 1", [$brandId, $id]);
            if (!$existingSalary || (int) $existingSalary['user_id'] !== $userId) {
                throw new RuntimeException('Invalid salary structure or employee mismatch.');
            }
        }
        $effectiveFrom = $this->dateOrToday($data['effective_from'] ?? null);
        $effectiveTo = $this->nullIfEmpty($data['effective_to'] ?? null);
        if ($effectiveTo !== null && $effectiveTo < $effectiveFrom) {
            throw new RuntimeException('Effective To cannot be earlier than Effective From.');
        }
        $validStatuses = ['active', 'draft', 'inactive'];
        if (!in_array((string) ($data['status'] ?? 'active'), $validStatuses, true)) {
            throw new RuntimeException('Invalid salary structure status.');
        }
        $previousSalary = [];
        if ($revisionOfId > 0) {
            $previousSalary = $this->fetchOne("SELECT * FROM {$salaryTable} WHERE brand_id = ? AND user_id = ? AND id = ? AND status = 'active' LIMIT 1",
                [$brandId, $userId, $revisionOfId]);
            if (!$previousSalary) throw new RuntimeException('Original active salary structure not found for revision.');
            if ((string) ($data['status'] ?? 'active') !== 'active') {
                throw new RuntimeException('Salary revision must be active. Save as draft separately if needed.');
            }
            if ((string) $previousSalary['effective_from'] >= $effectiveFrom) {
                throw new RuntimeException('Revision must start after the previous salary effective date.');
            }
        }
        // Never rewrite salary-effective months that already have locked, paid or
        // exported payroll. Preserve salary and monthly payroll snapshots.
        $oldStart = !empty($existingSalary['effective_from']) ? (string) $existingSalary['effective_from'] : $effectiveFrom;
        $firstAffected = min($effectiveFrom, $oldStart);
        $lastAffected = $effectiveTo ?: '9999-12-31';
        $runsTable = $this->payrollTable('payroll_runs');
        $protectedRun = $this->fetchOne(
            "SELECT id FROM {$runsTable} WHERE brand_id = ? AND payroll_month BETWEEN ? AND ?
             AND (status IN ('locked','sent_to_erp','erp_processing','paid','partially_paid','completed')
                 OR payment_status IN ('paid','partially_paid','completed')) LIMIT 1",
            [$brandId, substr($firstAffected, 0, 7) . '-01', substr($lastAffected, 0, 7) . '-01']
        );
        if ($protectedRun) {
            throw new RuntimeException('A finalized or paid payroll month falls in the salary period. Use a controlled correction instead.');
        }
        $monthlyGross = $this->money($data['monthly_gross'] ?? 0);
        if ($monthlyGross <= 0) {
            throw new RuntimeException('Monthly gross salary is required.');
        }

        $basic = $this->money($data['basic_amount'] ?? ($monthlyGross * 0.5));
        $hra = $this->money($data['hra_amount'] ?? ($monthlyGross * 0.2));
        $da = $this->money($data['da_amount'] ?? 0);
        $conveyance = $this->money($data['conveyance_amount'] ?? 0);
        $medical = $this->money($data['medical_amount'] ?? 0);
        $special = $this->money($data['special_allowance_amount'] ?? 0);
        $shiftAllowance = $this->money($data['shift_allowance_amount'] ?? 0);
        $otherAllowance = $this->money($data['allowance_amount'] ?? max(0, $monthlyGross - $basic - $hra - $da - $conveyance - $medical - $special - $shiftAllowance));
        $fixedIncentive = $this->money($data['fixed_incentive_amount'] ?? 0);
        $otherEarnings = $this->money($data['other_earnings_amount'] ?? 0);
        $breakupTotal = $basic + $hra + $da + $conveyance + $medical + $special
            + $shiftAllowance + $otherAllowance + $fixedIncentive + $otherEarnings;
        if (abs($monthlyGross - $breakupTotal) > 0.02) {
            throw new RuntimeException('Salary breakup must equal monthly gross. Use Balance Other Allowance and review the total before saving.');
        }

        $componentConfig = [
            'earnings' => [
                'da_amount' => $da,
                'conveyance_amount' => $conveyance,
                'medical_amount' => $medical,
                'special_allowance_amount' => $special,
                'shift_allowance_amount' => $shiftAllowance,
                'other_allowance_amount' => $otherAllowance,
                'fixed_incentive_amount' => $fixedIncentive,
                'other_earnings_amount' => $otherEarnings,
                'reimbursement_amount' => $this->money($data['reimbursement_amount'] ?? 0),
                'leave_encashment_amount' => $this->money($data['leave_encashment_amount'] ?? 0),
            ],
            'deductions' => [
                'loan_advance_amount' => $this->money($data['loan_advance_amount'] ?? 0),
                'insurance_amount' => $this->money($data['insurance_amount'] ?? 0),
                'canteen_transport_amount' => $this->money($data['canteen_transport_amount'] ?? 0),
                'other_deduction_amount' => $this->money($data['other_deduction_amount'] ?? 0),
            ],
            'eligibility' => $this->salaryEligibilityMap($data),
        ];

        $statutory = [
            'pf' => [
                'enabled' => !empty($data['pf_enabled']),
                'employee_rate' => $this->money($data['pf_employee_rate'] ?? 12),
                'employer_rate' => $this->money($data['pf_employer_rate'] ?? 12),
                'base' => $data['pf_base'] ?? 'basic_da',
                'ceiling_enabled' => !empty($data['pf_ceiling_enabled']),
                'ceiling_amount' => $this->money($data['pf_ceiling_amount'] ?? 15000),
                'custom_wage_amount' => $this->money($data['pf_custom_wage_amount'] ?? 0),
                'uan' => trim((string) ($data['uan'] ?? '')),
            ],
            'vpf' => [
                'enabled' => !empty($data['vpf_enabled']),
                'employee_rate' => $this->money($data['vpf_employee_rate'] ?? 0),
                'monthly_amount' => $this->money($data['vpf_monthly_amount'] ?? 0),
            ],
            'esi' => [
                'enabled' => !empty($data['esi_enabled']),
                'employee_rate' => $this->money($data['esi_employee_rate'] ?? 0.75),
                'employer_rate' => $this->money($data['esi_employer_rate'] ?? 3.25),
                'wage_limit' => $this->money($data['esi_wage_limit'] ?? 21000),
                'esi_number' => trim((string) ($data['esi_number'] ?? '')),
            ],
            'professional_tax' => [
                'enabled' => !empty($data['professional_tax_enabled']),
                'monthly_amount' => $this->money($data['professional_tax_amount'] ?? 200),
                'state' => trim((string) ($data['pt_state'] ?? 'Andhra Pradesh')),
            ],
            'lwf' => [
                'enabled' => !empty($data['lwf_enabled']),
                'employee_amount' => $this->money($data['lwf_employee_amount'] ?? 0),
                'employer_amount' => $this->money($data['lwf_employer_amount'] ?? 0),
                'state' => trim((string) ($data['lwf_state'] ?? '')),
            ],
            'tds' => [
                'enabled' => !empty($data['tds_enabled']),
                'monthly_amount' => $this->money($data['tds_monthly_amount'] ?? 0),
                'annual_taxable_income' => $this->money($data['annual_taxable_income'] ?? 0),
                'pan' => trim((string) ($data['pan'] ?? '')),
                'tax_regime' => trim((string) ($data['tax_regime'] ?? 'new')),
                'declaration_submitted' => !empty($data['tax_declaration_submitted']),
            ],
            'gratuity' => [
                'enabled' => !empty($data['gratuity_enabled']),
                'rate' => $this->money($data['gratuity_rate'] ?? 4.81),
            ],
            'statutory_bonus' => [
                'enabled' => !empty($data['statutory_bonus_enabled']),
                'monthly_amount' => $this->money($data['statutory_bonus_amount'] ?? 0),
            ],
            'loan_advance' => [
                'enabled' => !empty($data['loan_advance_enabled']) || $this->money($data['loan_advance_amount'] ?? 0) > 0,
            ],
            'insurance' => [
                'enabled' => !empty($data['insurance_enabled']) || $this->money($data['insurance_amount'] ?? 0) > 0,
            ],
            'canteen_transport' => [
                'enabled' => !empty($data['canteen_transport_enabled']) || $this->money($data['canteen_transport_amount'] ?? 0) > 0,
            ],
            'reimbursement' => [
                'enabled' => !empty($data['reimbursement_enabled']) || $this->money($data['reimbursement_amount'] ?? 0) > 0,
            ],
            'leave_encashment' => [
                'enabled' => !empty($data['leave_encashment_enabled']) || $this->money($data['leave_encashment_amount'] ?? 0) > 0,
            ],
            'minimum_wage_check' => [
                'enabled' => !empty($data['minimum_wage_check_enabled']),
                'monthly_minimum' => $this->money($data['minimum_wage_monthly'] ?? 0),
            ],
            'unused_cl_reward' => [
                'enabled' => !empty($data['unused_cl_reward_enabled']),
                'monthly_amount' => $this->money($data['unused_cl_reward_amount'] ?? 0),
            ],
        ];

        $structureName = trim((string) ($data['structure_name'] ?? ''));
        if ($structureName === '') {
            $structureName = 'Salary - ' . (string) ($employee['display_name'] ?? ('Employee ' . $userId));
        }

        if ((string) ($data['status'] ?? 'active') === 'active') {
            $overlap = $this->fetchOne(
                "SELECT id FROM {$salaryTable} WHERE brand_id = ? AND user_id = ? AND id <> ?
                  AND status = 'active' AND effective_from <= ?
                  AND (effective_to IS NULL OR effective_to >= ?) AND id <> ? LIMIT 1",
                [$brandId, $userId, $id, $effectiveTo ?: '9999-12-31', $effectiveFrom, $revisionOfId]
            );
            if ($overlap) {
                throw new RuntimeException('An active salary structure already overlaps this period. Revise the old effective-to date before activating the new salary.');
            }
        }
        $row = [
            'brand_id' => $brandId,
            'user_id' => $userId,
            'payroll_bank_account_id' => !empty($data['payroll_bank_account_id']) ? (int) $data['payroll_bank_account_id'] : null,
            'payroll_payment_mode' => trim((string) ($data['payroll_payment_mode'] ?? 'bank_transfer')) ?: 'bank_transfer',
            'bank_verification_required' => array_key_exists('bank_verification_required', $data) ? (!empty($data['bank_verification_required']) ? 1 : 0) : 0,
            'salary_template_id' => !empty($data['salary_template_id']) ? (int) $data['salary_template_id'] : null,
            'employee_code_snapshot' => $employee['employee_code'] ?? null,
            'employee_name_snapshot' => $employee['display_name'] ?? null,
            'structure_name' => $structureName,
            'monthly_ctc' => $this->money($data['monthly_ctc'] ?? $monthlyGross),
            'monthly_gross' => $monthlyGross,
            'basic_amount' => $basic,
            'hra_amount' => $hra,
            'allowance_amount' => $this->money($da + $conveyance + $medical + $special + $shiftAllowance + $otherAllowance),
            'other_earnings_amount' => $this->money($fixedIncentive + $otherEarnings),
            'pf_enabled' => !empty($data['pf_enabled']) ? 1 : 0,
            'esi_enabled' => !empty($data['esi_enabled']) ? 1 : 0,
            'professional_tax_enabled' => !empty($data['professional_tax_enabled']) ? 1 : 0,
            'tds_enabled' => !empty($data['tds_enabled']) ? 1 : 0,
            'overtime_enabled' => !empty($data['overtime_enabled']) ? 1 : 0,
            'bonus_enabled' => !empty($data['bonus_enabled']) ? 1 : 0,
            'unused_cl_reward_enabled' => !empty($data['unused_cl_reward_enabled']) ? 1 : 0,
            'statutory_config_json' => json_encode($statutory),
            'component_config_json' => json_encode($componentConfig),
            'effective_from' => $effectiveFrom,
            'effective_to' => $effectiveTo,
            'status' => $data['status'] ?? 'active',
            'updated_by_user_id' => $actorUserId,
            'updated_at' => $this->now(),
        ];

        if ($id > 0) {
            $this->updateRowsFiltered($salaryTable, $row, ['id' => $id, 'brand_id' => $brandId]);
            $this->addPayrollAudit($brandId, 0, 'salary_structure.updated', 'Salary structure updated', [], $row, $actorUserId);
            return $id;
        }

        $row['created_by_user_id'] = $actorUserId;
        $row['created_at'] = $this->now();
        if ($revisionOfId > 0 && !$this->db->begin_transaction()) {
            throw new RuntimeException('Unable to start salary revision transaction.');
        }
        try {
            if ($revisionOfId > 0) {
                $priorEnd = date('Y-m-d', strtotime($effectiveFrom . ' -1 day'));
                $this->updateRowsFiltered($salaryTable,
                    ['effective_to' => $priorEnd, 'updated_by_user_id' => $actorUserId, 'updated_at' => $this->now()],
                    ['id' => $revisionOfId, 'brand_id' => $brandId, 'user_id' => $userId]
                );
            }
        $newId = $this->insertRowFiltered($salaryTable, $row);
            $this->addPayrollAudit($brandId, 0, $revisionOfId > 0 ? 'salary_structure.revised' : 'salary_structure.created',
                $revisionOfId > 0 ? 'Salary revised' : 'Salary structure created',
                $previousSalary, $row, $actorUserId);
            if ($revisionOfId > 0 && !$this->db->commit()) throw new RuntimeException('Unable to commit salary revision.');
        return $newId;
        } catch (\Throwable $e) {
            if ($revisionOfId > 0) $this->db->rollback();
            throw $e;
        }
    }

    public function generatePayrollDraft($brandId, string $month, int $actorUserId): int
    {
        $monthStart = $this->monthStart($month);
        if ($monthStart > date('Y-m-01')) {
            throw new RuntimeException('Payroll cannot be generated for a future month.');
        }
        $run = $this->getPayrollRunByMonth($brandId, $monthStart);
        if ($run && in_array($run['status'] ?? '', ['locked', 'sent_to_erp', 'erp_processing', 'paid', 'partially_paid', 'completed'], true)) {
            throw new RuntimeException('This payroll run is locked or already paid. Reopen/cancel it before recalculating.');
        }
        $attendancePreparation = (new HRMSAttendanceModel())->prepareMonthlyAttendanceForPayroll($brandId, $monthStart, $actorUserId);
        if (empty($attendancePreparation['ready_for_payroll'])) {
            throw new RuntimeException((string) ($attendancePreparation['message'] ?? 'Attendance data is not ready for payroll calculation.'));
        }
        if (!$this->db->begin_transaction()) {
            throw new RuntimeException('Unable to start payroll calculation transaction.');
        }

        try {
        if ($run) {
            $runId = (int) $run['id'];
            // Recalculation must re-consume the same approved monthly inputs,
            // never duplicate or permanently strand them as already applied.
            $this->resetAppliedPayrollInputsForRun($brandId, $runId);
            $this->clearPayrollRunItems($brandId, $runId);
            $this->updatePayrollRun($brandId, $runId, [
                'status' => 'draft',
                'approval_status' => 'not_required',
                'erp_status' => 'not_sent',
                'payment_status' => 'pending',
                'updated_by_user_id' => $actorUserId,
                'updated_at' => $this->now(),
            ]);
        } else {
            $runId = $this->insertPayrollRun($brandId, $monthStart, $actorUserId);
        }

        $employees = $this->getPayrollEligibleEmployees($brandId, $monthStart);
        $employeeBankAccounts = $this->getPayrollBankAccountsForHrmsEmployees($employees);
        $totals = [
            'employees' => 0,
            'gross' => 0.0,
            'deductions' => 0.0,
            'employer' => 0.0,
            'bonus' => 0.0,
            'overtime' => 0.0,
            'net' => 0.0,
        ];

        // One payroll result per employee per company run. Additional branch
        // membership must never invent a second pay item.
        $seenUserIds = [];

        foreach ($employees as $employee) {
            $userId = (int) ($employee['id'] ?? 0);
            if ($userId <= 0 || isset($seenUserIds[$userId])) {
                continue;
            }
            $seenUserIds[$userId] = true;

            $employee['payroll_bank_account'] = $this->pickPayrollBankAccount(
                $employeeBankAccounts[$userId] ?? array(),
                (int) ($employee['payroll_bank_account_id'] ?? 0)
            );

            $payrollInputs = $this->getActivePayrollInputsForEmployee($brandId, $userId, $monthStart);
            $employee['brand_id'] = $brandId;
            $calc = $this->calculateEmployeePayroll($employee, $monthStart, $payrollInputs);
            $itemId = $this->insertPayrollRunItem($brandId, $runId, $employee, $calc);
            $this->insertPayrollComponents($brandId, $runId, $itemId, (int) $employee['id'], $calc['components']);
            $this->markPayrollInputsApplied($brandId, $payrollInputs, $runId, $itemId);

            $totals['employees']++;
            $totals['gross'] += $calc['gross_earnings_total'] ?? $calc['earned_gross'];
            $totals['deductions'] += $calc['employee_deductions_total'];
            $totals['employer'] += $calc['employer_contributions_total'];
            $totals['bonus'] += $calc['bonus_total'];
            $totals['overtime'] += $calc['overtime_amount'];
            $totals['net'] += $calc['net_payable'];
        }

        $this->updatePayrollRun($brandId, $runId, [
            'status' => 'calculated',
            'approval_status' => 'not_required',
            'total_employees' => $totals['employees'],
            'gross_total' => $this->money($totals['gross']),
            'deduction_total' => $this->money($totals['deductions']),
            'employer_contribution_total' => $this->money($totals['employer']),
            'bonus_total' => $this->money($totals['bonus']),
            'overtime_total' => $this->money($totals['overtime']),
            'net_payable_total' => $this->money($totals['net']),
            'updated_by_user_id' => $actorUserId,
            'updated_at' => $this->now(),
        ]);

        try {
            (new \App\Services\HRMS\ExitManagementV2\ExitPayrollBridgeService())
                ->clearRecalculationFlag($brandId, $runId);
        } catch (\Throwable $ignored) {
        }

        $auditData = $totals;
        $auditData['attendance_snapshot'] = array(
            'month' => $monthStart,
            'prepared_through' => $attendancePreparation['prepared_through'] ?? null,
            'days_prepared' => (int) ($attendancePreparation['days_prepared'] ?? 0),
            'daily_rows_ensured' => (int) ($attendancePreparation['daily_rows_ensured'] ?? 0),
            'summaries_recalculated' => (int) ($attendancePreparation['summaries_recalculated'] ?? 0),
        );
        $this->addPayrollAudit($brandId, $runId, 'payroll.generated', 'Payroll draft generated from attendance snapshot', [], $auditData, $actorUserId);

        if (!$this->db->commit()) {
            throw new RuntimeException('Unable to commit payroll calculation.');
        }

        return $runId;
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function submitPayrollForApproval($brandId, int $runId, int $actorUserId): bool
    {
        $this->assertRunBelongsToBrand($brandId, $runId);
        $ok = $this->updatePayrollRun($brandId, $runId, [
            'status' => 'pending_approval',
            'approval_status' => 'pending',
            'updated_by_user_id' => $actorUserId,
            'updated_at' => $this->now(),
        ]);
        $this->addPayrollAudit($brandId, $runId, 'payroll.submitted', 'Payroll submitted for approval', [], [], $actorUserId);
        return $ok;
    }

    public function approvePayroll($brandId, int $runId, int $actorUserId): bool
    {
        $this->assertRunBelongsToBrand($brandId, $runId);
        $ok = $this->updatePayrollRun($brandId, $runId, [
            'status' => 'approved',
            'approval_status' => 'approved',
            'approved_by_user_id' => $actorUserId,
            'approved_at' => $this->now(),
            'updated_by_user_id' => $actorUserId,
            'updated_at' => $this->now(),
        ]);
        $this->addPayrollAudit($brandId, $runId, 'payroll.approved', 'Payroll approved', [], [], $actorUserId);
        return $ok;
    }

    public function lockPayroll($brandId, int $runId, int $actorUserId): bool
    {
        $run = $this->assertRunBelongsToBrand($brandId, $runId);
        $status = strtolower(trim((string) ($run['status'] ?? '')));
        if (in_array($status, ['locked', 'sent_to_erp', 'erp_processing', 'erp_confirmed', 'paid', 'partially_paid', 'completed'], true)) {
            throw new RuntimeException('This payroll run is already locked, sent to Finance, or paid.');
        }

        if (!in_array($status, ['draft', 'calculated', 'approved', 'reopened', 'failed'], true)) {
            throw new RuntimeException('Generate/recalculate payroll before locking it.');
        }

        $itemsTable = $this->payrollTable('payroll_items');
        $row = $this->fetchOne("SELECT COUNT(*) AS total FROM {$itemsTable} WHERE brand_id = ? AND payroll_run_id = ?", [$brandId, $runId]);
        if ((int) ($row['total'] ?? 0) <= 0) {
            throw new RuntimeException('No payroll items found. Generate payroll before locking it.');
        }

        $blocked = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM {$itemsTable}
             WHERE brand_id = ? AND payroll_run_id = ?
               AND (status IN ('failed','on_hold','skipped') OR payment_status IN ('failed','on_hold'))",
            [$brandId, $runId]
        );
        if ((int) ($blocked['total'] ?? 0) > 0) {
            throw new RuntimeException('Resolve failed or blocked employee payroll items before finalizing the payroll run.');
        }
        if (!$this->columnExists($this->payrollTable('payroll_runs'), 'recalculation_required')) {
            throw new RuntimeException('Payroll attendance reconciliation flags are not installed. Apply the additive Payroll readiness migration before finalization.');
        }
        if ((int) ($run['recalculation_required'] ?? 0) === 1) {
            throw new RuntimeException('Attendance changed after draft generation. Recalculate Payroll before finalizing.');
        }
        $attendanceReadiness = (new HRMSAttendanceModel())->getMonthlyPayrollReadiness(
            $brandId, (string) $run['payroll_month']
        );
        if ((int) ($attendanceReadiness['missing_summaries'] ?? 0) > 0
            || (int) ($attendanceReadiness['unresolved_items'] ?? 0) > 0
            || (int) ($attendanceReadiness['summary_count'] ?? 0) <= 0) {
            throw new RuntimeException('Attendance has missing summaries or unresolved working-day evidence. Resolve these items and regenerate the Payroll draft before finalizing.');
        }

        // Payroll + existing monthly attendance summaries must lock atomically.
        // Dynamic Payroll protection also covers employees with no summary row.
        if (!$this->db->begin_transaction()) {
            throw new RuntimeException('Unable to begin Payroll finalization transaction.');
        }
        try {
        $ok = $this->updatePayrollRun($brandId, $runId, [
            'status' => 'locked',
            'locked_by_user_id' => $actorUserId,
            'locked_at' => $this->now(),
            'updated_by_user_id' => $actorUserId,
            'updated_at' => $this->now(),
        ]);
        if (!$ok) {
            throw new RuntimeException('Unable to finalize the Payroll run.');
        }
        $monthlyTable = $this->payrollTable('monthly_attendance');
        $lockValues = array('status' => 'locked', 'updated_at' => $this->now());
        if ($this->columnExists($monthlyTable, 'locked_by_user_id')) {
            $lockValues['locked_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
        }
        if ($this->columnExists($monthlyTable, 'locked_at')) {
            $lockValues['locked_at'] = $this->now();
        }
        if (!$this->updateRows($monthlyTable, $lockValues, array('brand_id' => $brandId,
            'attendance_month' => (string) $run['payroll_month']))) {
            throw new RuntimeException('Unable to protect Monthly Attendance for finalized Payroll.');
        }
        $this->addPayrollAudit($brandId, $runId, 'payroll.locked', 'Payroll and monthly attendance locked', [], [], $actorUserId);
        if (!$this->db->commit()) {
            throw new RuntimeException('Unable to commit Payroll finalization.');
        }
        return true;
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function completeDemoPayment($brandId, int $runId, string $demoMode, int $actorUserId): bool
    {
        $run = $this->assertRunBelongsToBrand($brandId, $runId);
        $status = $run['status'] ?? '';

        if (!in_array($status, ['calculated', 'draft', 'approved', 'locked', 'failed', 'partially_paid'], true)) {
            throw new RuntimeException('Generate and lock the payroll draft before marking demo payment.');
        }

        if ($status !== 'locked') {
            $this->lockPayroll($brandId, $runId, $actorUserId);
        }

        if (!in_array($demoMode, ['success', 'partial', 'fail'], true)) {
            $demoMode = 'success';
        }

        $items = $this->getPayrollRunItems($brandId, $runId, 10000);
        if (empty($items)) {
            throw new RuntimeException('No payroll items found for this run. Generate the draft first.');
        }

        $itemsTable = $this->payrollTable('payroll_items');
        $success = 0;
        $failed = 0;

        foreach ($items as $index => $item) {
            $shouldFail = false;
            if ($demoMode === 'fail') {
                $shouldFail = true;
            } elseif ($demoMode === 'partial') {
                $shouldFail = ($index % 5) === 0;
            }

            $paymentReference = $shouldFail ? null : 'HRMS-DEMO-PAY-' . date('Ymd') . '-' . str_pad((string) ($item['id'] ?? 0), 5, '0', STR_PAD_LEFT);
            $failureReason = $shouldFail ? 'Demo payment failed for this employee.' : null;

            $this->updateRowsFiltered($itemsTable, [
                'status' => $shouldFail ? 'failed' : 'locked',
                'payment_status' => $shouldFail ? 'failed' : 'paid',
                'erp_status' => $shouldFail ? 'failed' : 'accepted',
                'erp_reference_no' => $paymentReference,
                'failure_reason' => $failureReason,
                'error_message' => $failureReason,
                'updated_at' => $this->now(),
            ], ['id' => (int) ($item['id'] ?? 0), 'brand_id' => $brandId]);

            if ($shouldFail) {
                $failed++;
            } else {
                $success++;
            }
        }

        $paymentStatus = $failed > 0 ? ($success > 0 ? 'partially_paid' : 'failed') : 'paid';
        $runStatus = $paymentStatus === 'paid' ? 'paid' : ($paymentStatus === 'partially_paid' ? 'partially_paid' : 'failed');

        $this->updatePayrollRun($brandId, $runId, [
            'status' => $runStatus,
            'erp_status' => 'accepted',
            'payment_status' => $paymentStatus,
            'notes' => 'Demo payment completed inside HRMS. ERP integration was not used.',
            'updated_by_user_id' => $actorUserId,
            'updated_at' => $this->now(),
        ]);

        $this->addPayrollAudit($brandId, $runId, 'payroll.demo_payment', 'Demo payment completed inside HRMS', [], [
            'mode' => $demoMode,
            'success_items' => $success,
            'failed_items' => $failed,
            'payment_status' => $paymentStatus,
        ], $actorUserId);

        return true;
    }

    public function sendPayrollToMockErp($brandId, int $runId, string $simulationMode, int $actorUserId): int
    {
        $run = $this->assertRunBelongsToBrand($brandId, $runId);
        $status = $run['status'] ?? '';

        if (!in_array($status, ['locked', 'approved', 'sent_to_erp', 'erp_processing', 'partially_paid', 'failed'], true)) {
            throw new RuntimeException('Payroll must be approved or locked before sending to ERP.');
        }

        $items = $this->getPayrollRunItems($brandId, $runId, 10000);
        if (empty($items)) {
            throw new RuntimeException('No payroll items found for this run.');
        }

        $exportCode = 'ERP-' . date('Ymd-His') . '-' . $runId;
        $payload = [
            'mode' => 'mock',
            'simulation_mode' => $simulationMode,
            'payroll_run_id' => $runId,
            'payroll_month' => $run['payroll_month'] ?? null,
            'total_employees' => count($items),
            'net_payable_total' => (float) ($run['net_payable_total'] ?? 0),
            'items' => array_map(function ($item) {
                return [
                    'payroll_run_item_id' => (int) ($item['id'] ?? 0),
                    'employee_code' => $item['employee_code'] ?? '',
                    'employee_name' => $item['display_name_snapshot'] ?? '',
                    'gross_salary' => (float) ($item['earned_gross'] ?? 0),
                    'employee_deductions' => (float) ($item['employee_deductions_total'] ?? 0),
                    'employer_contributions' => (float) ($item['employer_contributions_total'] ?? 0),
                    'net_payable' => (float) ($item['net_payable'] ?? 0),
                ];
            }, $items),
        ];

        $exportTable = $this->payrollTable('erp_exports');
        $exportId = $this->insertRowFiltered($exportTable, [
            'brand_id' => $brandId,
            'payroll_run_id' => $runId,
            'export_code' => $exportCode,
            'erp_system' => 'Mock ERP',
            'mode' => 'mock',
            'simulation_mode' => $simulationMode,
            'status' => 'processing',
            'payload_json' => json_encode($payload),
            'response_json' => null,
            'total_items' => count($items),
            'success_items' => 0,
            'failed_items' => 0,
            'retry_count' => 0,
            'sent_at' => $this->now(),
            'sent_by_user_id' => $actorUserId,
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ]);

        foreach ($items as $index => $item) {
            $this->insertErpExportItem($brandId, $exportId, $runId, $item, 'processing', null);
        }

        $this->updatePayrollRun($brandId, $runId, [
            'status' => 'erp_processing',
            'erp_status' => 'processing',
            'payment_status' => 'processing',
            'updated_by_user_id' => $actorUserId,
            'updated_at' => $this->now(),
        ]);

        $this->finishMockErpExport($brandId, $exportId, $simulationMode, $actorUserId);
        $this->addPayrollAudit($brandId, $runId, 'payroll.sent_to_mock_erp', 'Payroll sent to Mock ERP', [], ['export_id' => $exportId, 'mode' => $simulationMode], $actorUserId);

        return $exportId;
    }

    public function finishMockErpExport($brandId, int $exportId, string $simulationMode, int $actorUserId): bool
    {
        $exportTable = $this->payrollTable('erp_exports');
        $exportItemsTable = $this->payrollTable('erp_export_items');
        $itemsTable = $this->payrollTable('payroll_items');

        $export = $this->fetchOne("SELECT * FROM {$exportTable} WHERE id = ? AND brand_id = ?", [$exportId, $brandId]);
        if (!$export) {
            throw new RuntimeException('ERP export not found.');
        }

        $runId = (int) ($export['payroll_run_id'] ?? 0);
        $items = $this->fetchAll("SELECT * FROM {$exportItemsTable} WHERE erp_export_id = ? AND brand_id = ? ORDER BY id ASC", [$exportId, $brandId]);
        $success = 0;
        $failed = 0;

        foreach ($items as $index => $exportItem) {
            $shouldFail = false;
            if ($simulationMode === 'fail') {
                $shouldFail = true;
            } elseif ($simulationMode === 'partial') {
                $shouldFail = ($index % 5) === 0;
            }

            $payrollItemId = (int) ($exportItem['payroll_run_item_id'] ?? 0);
            $paymentRef = $shouldFail ? null : 'MOCK-PAY-' . date('Ymd') . '-' . str_pad((string) $payrollItemId, 5, '0', STR_PAD_LEFT);
            $failureReason = $shouldFail ? $this->mockFailureReason($index) : null;
            $status = $shouldFail ? 'failed' : 'paid';

            $this->updateRowsFiltered($exportItemsTable, [
                'status' => $status,
                'erp_reference_no' => $paymentRef,
                'error_message' => $failureReason,
                'response_json' => json_encode([
                    'mode' => 'mock',
                    'status' => $status,
                    'erp_reference_no' => $paymentRef,
                    'error_message' => $failureReason,
                ]),
                'updated_at' => $this->now(),
            ], ['id' => (int) $exportItem['id'], 'brand_id' => $brandId]);

            $this->updateRowsFiltered($itemsTable, [
                'erp_status' => $shouldFail ? 'failed' : 'accepted',
                'payment_status' => $status,
                'error_message' => $failureReason,
                'updated_at' => $this->now(),
            ], ['id' => $payrollItemId, 'brand_id' => $brandId]);

            if ($shouldFail) {
                $failed++;
            } else {
                $success++;
            }
        }

        $exportStatus = $failed > 0 ? ($success > 0 ? 'partially_paid' : 'failed') : 'paid';
        $runStatus = $failed > 0 ? ($success > 0 ? 'partially_paid' : 'failed') : 'paid';
        $paymentStatus = $failed > 0 ? ($success > 0 ? 'partially_paid' : 'failed') : 'paid';

        $response = [
            'mode' => 'mock',
            'simulation_mode' => $simulationMode,
            'status' => $exportStatus,
            'message' => $failed > 0 ? 'Mock ERP completed with failures.' : 'Mock ERP completed successfully.',
            'success_items' => $success,
            'failed_items' => $failed,
            'reference' => 'MOCK-ERP-' . date('Ymd-His') . '-' . $exportId,
        ];

        $this->updateRowsFiltered($exportTable, [
            'status' => $exportStatus,
            'response_json' => json_encode($response),
            'completed_at' => $this->now(),
            'error_message' => $failed > 0 ? 'One or more employee payments failed in mock ERP.' : null,
            'updated_at' => $this->now(),
        ], ['id' => $exportId, 'brand_id' => $brandId]);

        $this->updatePayrollRun($brandId, $runId, [
            'status' => $runStatus,
            'erp_status' => $exportStatus,
            'payment_status' => $paymentStatus,
            'updated_by_user_id' => $actorUserId,
            'updated_at' => $this->now(),
        ]);

        return true;
    }

    public function retryFailedErpItems($brandId, int $exportId, int $actorUserId): bool
    {
        $exportItemsTable = $this->payrollTable('erp_export_items');
        $items = $this->fetchAll("SELECT * FROM {$exportItemsTable} WHERE brand_id = ? AND erp_export_id = ? AND status = 'failed'", [$brandId, $exportId]);
        if (empty($items)) {
            throw new RuntimeException('No failed ERP items found.');
        }

        foreach ($items as $item) {
            $this->updateRowsFiltered($exportItemsTable, [
                'status' => 'paid',
                'erp_reference_no' => 'MOCK-RETRY-' . date('Ymd') . '-' . $item['id'],
                'error_message' => null,
                'retry_count' => ((int) ($item['retry_count'] ?? 0)) + 1,
                'response_json' => json_encode(['mode' => 'mock', 'status' => 'paid', 'message' => 'Retry successful']),
                'updated_at' => $this->now(),
            ], ['id' => (int) $item['id'], 'brand_id' => $brandId]);
        }

        $export = $this->getErpExportById($brandId, $exportId);
        if ($export) {
            $this->finishMockErpExport($brandId, $exportId, 'success', $actorUserId);
        }

        return true;
    }

    public function markPayrollPaymentDone($brandId, int $runId, array $data, int $actorUserId): array
    {
        $runsTable = $this->payrollTable('payroll_runs');
        foreach (array('payment_date', 'payment_source', 'payment_reference', 'payment_note', 'payment_marked_by_user_id', 'payment_marked_at') as $requiredColumn) {
            if (!$this->columnExists($runsTable, $requiredColumn)) {
                throw new RuntimeException('Payroll payment metadata schema is incomplete. Apply app/Databases/hrms_payroll_standalone_payment_20261003.sql before confirming payment.');
            }
        }

        $run = $this->assertRunBelongsToBrand($brandId, $runId);
        $paymentStatus = strtolower(trim((string) ($run['payment_status'] ?? 'pending')));
        if ($paymentStatus === 'paid' || strtolower((string) ($run['status'] ?? '')) === 'paid') {
            return ['run_id' => $runId, 'already_paid' => true];
        }

        if ($this->hasActiveFinanceExport($brandId, $runId)) {
            throw new RuntimeException('This payroll run already has a Finance handoff. Payment must be completed through Finance.');
        }

        if (strtolower(trim((string) ($run['status'] ?? ''))) !== 'locked') {
            throw new RuntimeException('Finalize the payroll run before marking payment done.');
        }

        $items = $this->getPayrollRunItems($brandId, $runId, 10000);
        if (empty($items)) {
            throw new RuntimeException('No payroll items were found for this run.');
        }
        foreach ($items as $item) {
            $itemStatus = strtolower(trim((string) ($item['status'] ?? '')));
            $itemPaymentStatus = strtolower(trim((string) ($item['payment_status'] ?? '')));
            if (in_array($itemStatus, ['failed', 'on_hold', 'skipped'], true)
                || in_array($itemPaymentStatus, ['failed', 'on_hold'], true)) {
                throw new RuntimeException('Resolve failed or blocked employee payroll items before marking payment done.');
            }
        }

        $paymentDate = trim((string) ($data['payment_date'] ?? ''));
        if ($paymentDate === '') {
            $paymentDate = date('Y-m-d');
        }
        $ts = strtotime($paymentDate);
        if (!$ts) {
            throw new RuntimeException('Enter a valid payment date.');
        }
        $paymentDate = date('Y-m-d', $ts);

        $reference = trim((string) ($data['payment_reference'] ?? ''));
        $note = trim((string) ($data['payment_note'] ?? $data['note'] ?? ''));
        $source = strtolower(trim((string) ($data['payment_source'] ?? $data['payment_method'] ?? 'manual')));
        $allowedSources = array('manual', 'bank_transfer', 'neft', 'rtgs', 'imps', 'upi', 'cheque', 'cash', 'other');
        if (!in_array($source, $allowedSources, true)) {
            throw new RuntimeException('Choose a supported payment method.');
        }
        if (strlen($reference) > 190) {
            throw new RuntimeException('Payment reference is too long.');
        }
        if (strlen($note) > 1000) {
            throw new RuntimeException('Payment note is too long.');
        }

        $now = $this->now();
        if (!$this->db->begin_transaction()) {
            throw new RuntimeException('Unable to start payment confirmation transaction.');
        }

        try {
            $itemsTable = $this->payrollTable('payroll_items');
            $this->executeStatement(
                "UPDATE {$itemsTable}
                 SET status = 'locked', payment_status = 'paid', erp_status = 'not_sent',
                     erp_reference_no = ?, failure_reason = NULL, updated_at = ?
                 WHERE brand_id = ? AND payroll_run_id = ?",
                [$reference !== '' ? $reference : null, $now, $brandId, $runId]
            );

            $runUpdate = [
                'status' => 'paid',
                'erp_status' => 'not_sent',
                'payment_status' => 'paid',
                'payment_reference' => $this->nullIfEmpty($reference),
                'payment_date' => $paymentDate,
                'payment_note' => $this->nullIfEmpty($note),
                'payment_source' => $source,
                'payment_marked_by_user_id' => $actorUserId,
                'payment_marked_at' => $now,
                'updated_by_user_id' => $actorUserId,
                'updated_at' => $now,
            ];
            if ($note !== '') {
                $runUpdate['notes'] = $note;
            }
            $this->updatePayrollRun($brandId, $runId, $runUpdate);

            $this->addPayrollAudit($brandId, $runId,
                'payroll.payment_marked_done',
                'Payroll payment marked done by HR/Admin',
                [], [
                    'payment_date' => $paymentDate,
                    'payment_reference' => $reference,
                    'payment_note' => $note,
                    'payment_source' => $source,
                    'confirmation_type' => 'hrms_recorded',
                ], $actorUserId);

            if (!$this->db->commit()) {
                throw new RuntimeException('Unable to commit payment confirmation.');
            }
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }

        return [
            'run_id' => $runId,
            'payment_status' => 'paid',
            'payment_date' => $paymentDate,
            'payment_reference' => $reference,
        ];
    }

    /**
     * Read-only preview for Clear Payroll Run. Does not change records.
     * Standalone drafts, finalization, manual payment marks, and payslips can be cleared.
     * Finance exports, ERP/bank handoffs, and statutory filings block the action.
     */
    public function previewClearPayrollRun($brandId, int $runId, string $month): array
    {
        $run = $this->assertRunBelongsToBrand($brandId, $runId);
        $period = (string) ($run['payroll_month'] ?? '');
        if ($period !== $this->monthStart($month)) {
            throw new RuntimeException('This payroll run does not belong to the selected month.');
        }
        $itemTable = $this->payrollTable('payroll_items');
        $componentTable = $this->payrollTable('payroll_item_components');
        $payslipTable = $this->payrollTable('payslips');
        $brand = $this->fetchOne(
            'SELECT name AS brand_name FROM ' . $this->tableName('brands') . ' WHERE brand_id = ? LIMIT 1',
            array($brandId)
        );
        $generated = (int) ($this->fetchOne(
            "SELECT COUNT(*) AS total FROM {$payslipTable} WHERE brand_id=? AND payroll_run_id=? AND status='generated'",
            array($brandId, $runId)
        )['total'] ?? 0);
        $released = (int) ($this->fetchOne(
            "SELECT COUNT(*) AS total FROM {$payslipTable} WHERE brand_id=? AND payroll_run_id=? AND status='released'",
            array($brandId, $runId)
        )['total'] ?? 0);
        $otherSlips = (int) ($this->fetchOne(
            "SELECT COUNT(*) AS total FROM {$payslipTable} WHERE brand_id=? AND payroll_run_id=? AND status NOT IN ('generated','released')",
            array($brandId, $runId)
        )['total'] ?? 0);
        $items = (int) ($this->fetchOne(
            "SELECT COUNT(*) AS total FROM {$itemTable} WHERE brand_id=? AND payroll_run_id=?",
            array($brandId, $runId)
        )['total'] ?? 0);
        $components = (int) ($this->fetchOne(
            "SELECT COUNT(*) AS total FROM {$componentTable} WHERE brand_id=? AND payroll_run_id=?",
            array($brandId, $runId)
        )['total'] ?? 0);
        $documents = (int) ($this->fetchOne(
            "SELECT COUNT(*) AS total FROM {$payslipTable} WHERE brand_id=? AND payroll_run_id=? AND pdf_path IS NOT NULL AND pdf_path <> ''",
            array($brandId, $runId)
        )['total'] ?? 0);
        $status = strtolower(trim((string) ($run['status'] ?? '')));
        $paymentStatus = strtolower(trim((string) ($run['payment_status'] ?? '')));
        $reasons = $this->payrollClearExternalBlockers($brandId, $runId);
        if (!in_array($status, array('draft', 'calculated', 'approved', 'reopened', 'locked', 'failed', 'paid'), true)) {
            $reasons[] = 'Run status "' . ($status !== '' ? $status : 'unknown') . '" is not a standalone payroll state that can be cleared.';
        }
        if (!in_array($paymentStatus, array('', 'pending', 'unpaid', 'paid'), true)) {
            $reasons[] = 'Payment status "' . $paymentStatus . '" is not a standalone mark-payment state.';
        }
        if ($otherSlips > 0) {
            $reasons[] = $otherSlips . ' payslip row(s) have a status other than generated or released.';
        }
        if (($generated + $released) > 5000) {
            $reasons[] = 'This run has more payslips than one clear operation can archive safely.';
        }

        return array(
            'can_clear' => empty($reasons),
            'blocked_reasons' => $reasons,
            'brand_id' => $brandId,
            'brand_name' => (string) ($brand['brand_name'] ?? ''),
            'month' => $period,
            'month_label' => date('F Y', strtotime($period)),
            'run_id' => $runId,
            'run_status' => $status,
            'payment_status' => $paymentStatus,
            'employee_count' => $items,
            'components_to_clear' => $components,
            'payslips_generated' => $generated,
            'payslips_released' => $released,
            'document_count' => $documents,
            'will_reset' => array(
                'Payroll calculations and run items',
                'Component calculation snapshots',
                'Finalization and monthly processing locks',
                'Standalone payment-done status',
                'Generated and released payslip access',
            ),
            'will_preserve' => array(
                'Employee Master',
                'Salary structures and effective dates',
                'Attendance, leave, and overtime source records',
                'Approved claims and adjustments',
                'Payroll component settings',
                'Other months and brands',
                'Payroll audit history',
            ),
        );
    }

    /**
     * Clear one brand/month payroll run back to an unprocessed draft.
     * Private payslip files stay on disk; active rows are removed so old links fail.
     */
    public function clearPayrollRun($brandId, int $runId, string $month, int $actorUserId): array
    {
        if ($actorUserId <= 0 || \App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $runId <= 0) {
            throw new RuntimeException('A valid authorized payroll administrator is required.');
        }
        if (!$this->db->begin_transaction()) {
            throw new RuntimeException('Could not begin payroll clear.');
        }
        try {
            $runTable = $this->payrollTable('payroll_runs');
            $period = $this->monthStart($month);
            $lock = $this->fetchOne(
                "SELECT id FROM {$runTable} WHERE id=? AND brand_id=? AND payroll_month=? FOR UPDATE",
                array($runId, $brandId, $period)
            );
            if (!$lock) {
                throw new RuntimeException('Payroll run has changed. Reload this month.');
            }
            $preview = $this->previewClearPayrollRun($brandId, $runId, $month);
            if (empty($preview['can_clear'])) {
                throw new RuntimeException(implode(' ', $preview['blocked_reasons']));
            }

            $payslipTable = $this->payrollTable('payslips');
            $slipRows = $this->fetchAll(
                "SELECT id, user_id, status, pdf_path FROM {$payslipTable} WHERE brand_id=? AND payroll_run_id=? ORDER BY id",
                array($brandId, $runId)
            );
            $expectedSlips = (int) $preview['payslips_generated'] + (int) $preview['payslips_released'];
            if (count($slipRows) !== $expectedSlips) {
                throw new RuntimeException('Payslip rows changed. Review the month and try again.');
            }
            $archivedPayslips = array();
            foreach ($slipRows as $slip) {
                $archivedPayslips[] = array(
                    'id' => (int) ($slip['id'] ?? 0),
                    'user_id' => (int) ($slip['user_id'] ?? 0),
                    'status' => (string) ($slip['status'] ?? ''),
                    'private_pdf_key' => (string) ($slip['pdf_path'] ?? ''),
                );
            }
            if (strlen((string) json_encode($archivedPayslips)) > 45000) {
                throw new RuntimeException('Payslip archive is too large to record safely. Clear was not applied.');
            }
            if ($expectedSlips > 0 && !$this->executeStatement(
                "DELETE FROM {$payslipTable} WHERE brand_id=? AND payroll_run_id=?",
                array($brandId, $runId)
            )) {
                throw new RuntimeException('Could not remove active payslip records.');
            }

            $this->resetAppliedPayrollInputsForRun($brandId, $runId);
            $this->clearPayrollRunItems($brandId, $runId);
            $now = $this->now();
            $values = array(
                'status' => 'draft',
                'approval_status' => 'not_required',
                'erp_status' => 'not_sent',
                'payment_status' => 'pending',
                'total_employees' => 0,
                'gross_total' => 0,
                'deduction_total' => 0,
                'employer_contribution_total' => 0,
                'bonus_total' => 0,
                'overtime_total' => 0,
                'net_payable_total' => 0,
                'updated_by_user_id' => $actorUserId,
                'updated_at' => $now,
            );
            foreach (array(
                'approved_by_user_id', 'approved_at', 'locked_by_user_id', 'locked_at',
                'payment_date', 'payment_source', 'payment_reference', 'payment_note',
                'payment_marked_by_user_id', 'payment_marked_at', 'recalculation_reason',
            ) as $field) {
                if ($this->columnExists($runTable, $field)) {
                    $values[$field] = null;
                }
            }
            if ($this->columnExists($runTable, 'recalculation_required')) {
                $values['recalculation_required'] = 0;
            }
            $lockedRun = $this->assertRunBelongsToBrand($brandId, $runId);
            if ($this->columnExists($runTable, 'notes')
                && strpos((string) ($lockedRun['notes'] ?? ''), '[HRMS_DEMO_PAYMENT_V1]') === 0) {
                $values['notes'] = null;
            }
            if (!$this->updatePayrollRun($brandId, $runId, $values)) {
                throw new RuntimeException('Could not reset payroll run state.');
            }

            $monthly = $this->payrollTable('monthly_attendance');
            $unlock = array('status' => 'calculated', 'updated_at' => $now);
            if ($this->columnExists($monthly, 'locked_by_user_id')) {
                $unlock['locked_by_user_id'] = null;
            }
            if ($this->columnExists($monthly, 'locked_at')) {
                $unlock['locked_at'] = null;
            }
            if (!$this->updateRows($monthly, $unlock, array(
                'brand_id' => $brandId,
                'attendance_month' => $period,
                'status' => 'locked',
            ))) {
                throw new RuntimeException('Could not release this month\'s payroll attendance lock.');
            }

            $auditId = $this->addPayrollAudit(
                $brandId,
                $runId,
                'payroll.clear_run',
                'Administrator cleared the selected payroll run',
                array(
                    'previous_status' => $preview['run_status'],
                    'previous_payment' => $preview['payment_status'],
                    'archived_private_payslips' => $archivedPayslips,
                ),
                array(
                    'cleared_by_user_id' => $actorUserId,
                    'cleared_at' => $now,
                    'items_cleared' => $preview['employee_count'],
                    'components_cleared' => $preview['components_to_clear'],
                    'payslips_removed' => count($archivedPayslips),
                ),
                $actorUserId
            );
            if ($auditId <= 0) {
                throw new RuntimeException('Unable to record the payroll clear audit.');
            }
            if (!$this->db->commit()) {
                throw new RuntimeException('Could not commit payroll clear.');
            }

            return array(
                'run_id' => $runId,
                'month' => $period,
                'payslips_removed' => count($archivedPayslips),
                'message' => 'Payroll run cleared. Calculate this month again when you are ready.',
            );
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /** Exact external-evidence blockers. Does not grant or remove those records. */
    private function payrollClearExternalBlockers($brandId, int $runId): array
    {
        $reasons = array();
        $finance = $this->getExistingPayrollFinanceExport($brandId, $runId);
        if (!empty($finance)) {
            $financeStatus = strtolower(trim((string) ($finance['finance_status'] ?? 'recorded')));
            $financeRef = trim((string) ($finance['request_no'] ?? ''));
            if ($financeRef === '') {
                $financeRef = '#' . (int) ($finance['id'] ?? 0);
            }
            $reasons[] = 'Finance export ' . $financeRef . ' (' . $financeStatus . ') is attached to this run.';
        }
        foreach ($this->getPayrollErpExports($brandId, $runId) as $export) {
            $exportStatus = strtolower(trim((string) ($export['status'] ?? 'recorded')));
            $exportCode = trim((string) ($export['export_code'] ?? ''));
            if ($exportCode === '') {
                $exportCode = '#' . (int) ($export['id'] ?? 0);
            }
            $reasons[] = 'ERP export ' . $exportCode . ' (' . $exportStatus . ') is external payment evidence.';
        }
        $filing = $this->statutoryFilingBlocker($brandId, $runId);
        if ($filing !== '') {
            $reasons[] = $filing;
        }

        return $reasons;
    }

    private function statutoryFilingBlocker($brandId, int $runId): string
    {
        $tables = $this->fetchAll(
            "SELECT TABLE_NAME
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE()
               AND (
                    TABLE_NAME LIKE 'hrms\\_%filing%'
                 OR TABLE_NAME LIKE 'hrms\\_%challan%'
                 OR TABLE_NAME LIKE 'hrms\\_statutory\\_return%'
               )"
        );
        foreach ($tables as $table) {
            $name = (string) ($table['TABLE_NAME'] ?? '');
            if (!preg_match('/^hrms_[a-z0-9_]+$/D', $name)) {
                continue;
            }
            $columns = $this->tableColumns($name);
            if (!isset($columns['brand_id']) || !isset($columns['payroll_run_id'])) {
                continue;
            }
            $row = $this->fetchOne(
                "SELECT COUNT(*) AS total FROM `{$name}` WHERE brand_id = ? AND payroll_run_id = ?",
                array($brandId, $runId)
            );
            if ((int) ($row['total'] ?? 0) > 0) {
                return 'Statutory filing rows exist in ' . $name . ' for this payroll run.';
            }
        }

        return '';
    }

    public function getPayrollRegisterExportData($brandId, int $runId): array
    {
        $run = $this->assertRunBelongsToBrand($brandId, $runId);
        $items = $this->getPayrollReviewRunItems($brandId, $runId, [], 1000);
        if (empty($items)) {
            throw new RuntimeException('No payroll items are available to download.');
        }

        $period = $this->payrollRegisterPeriodFields($run);
        $componentAmounts = $this->payrollRegisterComponentAmountsByItem($brandId, $runId);
        $words = new \App\Services\HRMS\Payroll\PayslipTemplateRenderer();
        foreach ($items as &$item) {
            $itemId = (int) ($item['id'] ?? 0);
            $fields = $this->payrollItemPayslipExportFields($item, $componentAmounts[$itemId] ?? array());
            foreach ($fields as $key => $value) {
                $item[$key] = $value;
            }
            $item['payroll_month'] = $period['payroll_month'];
            $item['period_from'] = $period['period_from'];
            $item['period_to'] = $period['period_to'];
            $item['period_label'] = $period['period_label'];
            $item['run_code'] = $period['run_code'];
            $item['town'] = trim((string) ($item['branch_name'] ?? ''));
            $net = (float) ($item['review_payable_input'] ?? $item['net_payable'] ?? 0);
            $item['net_payable_words'] = $words->inrWords($net);
        }
        unset($item);

        return ['run' => $run, 'items' => $items, 'period' => $period];
    }

    /**
     * Earning/deduction amounts keyed by payroll_run_item_id then component_key.
     */
    private function payrollRegisterComponentAmountsByItem($brandId, int $runId): array
    {
        $table = $this->payrollTable('payroll_item_components');
        $rows = $this->fetchAll(
            "SELECT payroll_run_item_id, component_key, amount
             FROM {$table}
             WHERE brand_id = ? AND payroll_run_id = ?",
            array($brandId, $runId)
        );
        $map = array();
        foreach ($rows as $row) {
            $itemId = (int) ($row['payroll_run_item_id'] ?? 0);
            $key = strtolower(trim((string) ($row['component_key'] ?? '')));
            if ($itemId <= 0 || $key === '') {
                continue;
            }
            $map[$itemId][$key] = (float) ($row['amount'] ?? 0);
        }
        return $map;
    }

    /**
     * Payslip period line fields from the payroll run.
     */
    private function payrollRegisterPeriodFields(array $run): array
    {
        $month = (string) ($run['payroll_month'] ?? '');
        $start = (string) ($run['cycle_start_date'] ?? $month);
        $end = (string) ($run['cycle_end_date'] ?? '');
        if ($end === '' && $start !== '') {
            $end = date('Y-m-t', strtotime($start));
        }
        $periodLabel = ($start !== '' && strtotime($start))
            ? strtoupper(date('j-M-Y', strtotime($start)) . ' TO ' . date('j-M-Y', strtotime($end)))
            : $this->monthLabel($month);

        return array(
            'payroll_month' => $month !== '' ? date('Y-m', strtotime($month)) : '',
            'period_from' => $start !== '' && strtotime($start) ? date('Y-m-d', strtotime($start)) : '',
            'period_to' => $end !== '' && strtotime($end) ? date('Y-m-d', strtotime($end)) : '',
            'period_label' => $periodLabel,
            'run_code' => (string) ($run['run_code'] ?? $run['payroll_code'] ?? ''),
        );
    }

    /**
     * Statutory identity + earning breakup used on payslips, from the run snapshot.
     * Empty strings when a value was never stored (common for ESI/PAN when not applicable).
     */
    private function payrollItemPayslipExportFields(array $item, array $componentAmounts = array()): array
    {
        $calc = $this->jsonDecode($item['calculation_json'] ?? null);
        $statutory = is_array($calc['statutory_config'] ?? null) ? $calc['statutory_config'] : array();
        $pf = is_array($statutory['pf'] ?? null) ? $statutory['pf'] : array();
        $esi = is_array($statutory['esi'] ?? null) ? $statutory['esi'] : array();
        $tds = is_array($statutory['tds'] ?? null) ? $statutory['tds'] : array();
        $pt = is_array($statutory['professional_tax'] ?? null) ? $statutory['professional_tax'] : array();
        $lwf = is_array($statutory['lwf'] ?? null) ? $statutory['lwf'] : array();
        $components = is_array($calc['component_config'] ?? null) ? $calc['component_config'] : array();
        $earnings = is_array($components['earnings'] ?? null) ? $components['earnings'] : array();

        $pick = function ($keys, $fallback = 0.0) use ($componentAmounts, $earnings) {
            foreach ($keys as $key) {
                if (isset($componentAmounts[$key]) && (float) $componentAmounts[$key] > 0) {
                    return (float) $componentAmounts[$key];
                }
            }
            foreach ($keys as $key) {
                $configKey = $key;
                if (substr($key, -7) !== '_amount' && isset($earnings[$key . '_amount'])) {
                    $configKey = $key . '_amount';
                }
                if (isset($earnings[$configKey]) && (float) $earnings[$configKey] > 0) {
                    return (float) $earnings[$configKey];
                }
                if (isset($earnings[$key]) && (float) $earnings[$key] > 0) {
                    return (float) $earnings[$key];
                }
            }
            return (float) $fallback;
        };

        $basic = $pick(array('basic', 'basic_pay', 'basic_salary'), (float) ($item['basic_amount'] ?? 0));
        $hra = $pick(array('hra', 'house_rent_allowance'), (float) ($item['hra_amount'] ?? 0));
        $special = $pick(
            array('allowance', 'special_allowance', 'special_allowance_amount', 'other_allowance'),
            (float) ($earnings['special_allowance_amount'] ?? ($earnings['other_allowance_amount'] ?? 0))
        );
        $da = $pick(array('da', 'dearness_allowance'), (float) ($earnings['da_amount'] ?? ($statutory['salary_da_amount'] ?? 0)));
        $conveyance = $pick(array('conveyance', 'conveyance_allowance'), (float) ($earnings['conveyance_amount'] ?? 0));
        $medical = $pick(array('medical', 'medical_allowance'), (float) ($earnings['medical_amount'] ?? 0));
        $otherEarnings = (float) ($earnings['other_earnings_amount'] ?? 0)
            + (float) ($earnings['fixed_incentive_amount'] ?? 0)
            + (float) ($earnings['shift_allowance_amount'] ?? 0)
            + (float) ($earnings['reimbursement_amount'] ?? 0)
            + (float) ($earnings['leave_encashment_amount'] ?? 0);
        if ($hra <= 0) {
            $gross = (float) ($item['monthly_gross'] ?? 0);
            $remainder = $gross - $basic - $special - $da - $conveyance - $medical - $otherEarnings;
            if ($remainder > 0) {
                $hra = round($remainder, 2);
            }
        }

        return array(
            'pf_number' => trim((string) ($pf['member_id'] ?? '')),
            'uan' => trim((string) ($pf['uan'] ?? '')),
            'esi_number' => trim((string) ($esi['esi_number'] ?? '')),
            'pan' => trim((string) ($tds['pan'] ?? '')),
            'work_state' => trim((string) ($pt['state'] ?? ($lwf['state'] ?? ''))),
            'basic_pay' => $basic,
            'hra_amount' => $hra,
            'special_allowance' => $special,
            'da_amount' => $da,
            'conveyance_amount' => $conveyance,
            'medical_amount' => $medical,
            'other_earnings_amount' => $otherEarnings,
            'employer_pf_amount' => (float) ($item['employer_pf_amount'] ?? ($componentAmounts['employer_pf'] ?? 0)),
            'employer_esi_amount' => (float) ($item['employer_esi_amount'] ?? ($componentAmounts['employer_esi'] ?? 0)),
            'leave_days' => (float) ($item['leave_days'] ?? (($item['paid_leave_days'] ?? 0) + ($item['unpaid_leave_days'] ?? 0))),
        );
    }

    public function getReleasedPayslipsForEmployee($brandId, int $userId, int $limit = 24): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $userId <= 0) {
            return array();
        }
        $payslipTable = $this->payrollTable('payslips');
        $itemsTable = $this->payrollTable('payroll_items');
        $limit = $this->safeLimit($limit, 24, 60);
        return $this->fetchAll(
            "SELECT p.id, p.payslip_number, p.payslip_month, p.status, p.released_at,
                    i.gross_earnings, i.employee_deduction_total, i.net_payable
             FROM {$payslipTable} p
             INNER JOIN {$itemsTable} i
               ON i.id = p.payroll_run_item_id AND i.brand_id = p.brand_id AND i.user_id = p.user_id
             WHERE p.brand_id = ? AND p.user_id = ? AND p.status = 'released'
             ORDER BY p.payslip_month DESC, p.id DESC
             LIMIT {$limit}",
            array($brandId, $userId)
        );
    }

    private function payrollFactorUserId($brandId, int $userId): int
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $userId <= 0) {
            return 0;
        }
        $usersTable = $this->tableName('users');
        $columns = $this->tableColumns($usersTable);
        if (isset($columns['factor_user_id'])) {
            $row = $this->fetchOne("SELECT factor_user_id FROM {$usersTable} WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $userId));
            return (int) ($row['factor_user_id'] ?? 0);
        }
        return 0;
    }

    private function createPayslipPdfPath($brandId, int $userId, string $payslipNo, string $month, string $snapshot): string
    {
        try {
            $service = new \App\Services\HRMS\Payroll\PayrollPayslipDocumentService();
            $document = $service->generate(
                $brandId,
                $userId,
                $this->payrollFactorUserId($brandId, $userId),
                $payslipNo,
                $month,
                $snapshot
            );
            return (string) ($document['storage_key'] ?? '');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS payslip PDF generation failed: ' . $e->getMessage());
            return '';
        }
    }

    public function ensurePayslipPdfDocument($brandId, int $payslipId): array
    {
        $detail = $this->getPayslipDetail($brandId, $payslipId);
        $payslip = is_array($detail['payslip'] ?? null) ? $detail['payslip'] : array();
        $item = is_array($detail['item'] ?? null) ? $detail['item'] : array();
        $storageKey = trim((string) ($payslip['pdf_path'] ?? ''));
        $service = new \App\Services\HRMS\Payroll\PayrollPayslipDocumentService();
        $absolute = $storageKey !== '' ? $service->resolve($storageKey) : '';

        if ($absolute === '') {
            $snapshot = trim((string) ($detail['html_snapshot'] ?? ''));
            if ($snapshot === '') {
                throw new RuntimeException('Payslip snapshot is unavailable.');
            }
            $document = $service->generate(
                $brandId,
                (int) ($payslip['user_id'] ?? $item['user_id'] ?? 0),
                $this->payrollFactorUserId($brandId, (int) ($payslip['user_id'] ?? $item['user_id'] ?? 0)),
                (string) ($payslip['payslip_number'] ?? 'Payslip'),
                (string) ($payslip['payslip_month'] ?? date('Y-m-01')),
                $snapshot
            );
            $storageKey = (string) ($document['storage_key'] ?? '');
            $absolute = (string) ($document['absolute_path'] ?? '');
            if ($storageKey !== '') {
                $this->updateRowsFiltered($this->payrollTable('payslips'), array(
                    'pdf_path' => $storageKey,
                    'updated_at' => $this->now(),
                ), array('brand_id' => $brandId, 'id' => $payslipId));
            }
        }

        if ($absolute === '' || !is_file($absolute)) {
            throw new RuntimeException('Payslip PDF is unavailable.');
        }

        $downloadName = trim((string) ($payslip['payslip_number'] ?? 'Payslip'));
        $downloadName = preg_replace('/[^A-Za-z0-9._\-]+/', '-', $downloadName);
        return array(
            'absolute_path' => $absolute,
            'download_name' => ($downloadName !== '' ? $downloadName : 'Payslip') . '.pdf',
            'mime' => 'application/pdf',
            'storage_key' => $storageKey,
        );
    }

    public function generatePayslips($brandId, int $runId, int $actorUserId, array $onlyUserIds = array()): int
    {
        $result = $this->generatePayslipSelection($brandId, $runId, $actorUserId, $onlyUserIds);
        if (!empty($result['failed']) && empty($onlyUserIds)) {
            throw new RuntimeException('Payslip save failed for: ' . implode(', ', array_slice($result['failed'], 0, 8)) . '. Completed payslips were kept.');
        }
        $done = (int) $result['generated'] + (int) $result['reused'];
        if ($done <= 0) {
            throw new RuntimeException((string) ($result['message'] !== '' ? $result['message'] : 'No payslips were generated.'));
        }
        return $done;
    }

    /**
     * Official payslips from the saved run snapshot. Released rows are never replaced.
     * A single employee failure does not roll back payslips already written in this request.
     */
    public function generatePayslipSelection($brandId, int $runId, int $actorUserId, array $onlyUserIds = array(), $replace = false): array
    {
        $run = $this->assertRunBelongsToBrand($brandId, $runId);
        $runStatus = strtolower(trim((string) ($run['status'] ?? '')));
        $runPaymentStatus = strtolower(trim((string) ($run['payment_status'] ?? 'pending')));
        $finalized = in_array($runStatus, array('locked', 'paid', 'completed', 'sent_to_erp', 'erp_processing', 'erp_confirmed'), true)
            || in_array($runPaymentStatus, array('paid', 'partially_paid'), true);
        if (!$finalized) {
            throw new RuntimeException('Finalize the payroll run before generating payslips.');
        }

        $template = $this->resolvePayslipTemplateKey($brandId, $run);
        $this->rememberRunPayslipTemplate($brandId, $runId, $template, $actorUserId);
        $wanted = $this->payslipUserIdSet($onlyUserIds);
        $items = $this->getPayrollRunItems($brandId, $runId, 10000, array_keys($wanted));
        $payslipTable = $this->payrollTable('payslips');
        $generated = 0;
        $reused = 0;
        $skipped = 0;
        $failed = array();
        $marker = '<!--payslip-print:1-->';

        foreach ($items as $item) {
            $userId = (int) ($item['user_id'] ?? 0);
            if (!empty($wanted) && !isset($wanted[$userId])) {
                continue;
            }
            $itemStatus = strtolower((string) ($item['status'] ?? ''));
            $itemPayment = strtolower((string) ($item['payment_status'] ?? ''));
            if (in_array($itemStatus, array('failed', 'on_hold', 'skipped'), true) || in_array($itemPayment, array('failed', 'on_hold'), true)) {
                $skipped++;
                continue;
            }

            $existing = $this->fetchOne(
                "SELECT id, status, pdf_path, html_snapshot FROM {$payslipTable} WHERE brand_id = ? AND payroll_run_item_id = ? LIMIT 1",
                array($brandId, (int) $item['id'])
            );
            if (!empty($existing) && strtolower((string) ($existing['status'] ?? '')) === 'released') {
                $reused++;
                continue;
            }
            $existingHtml = (string) ($existing['html_snapshot'] ?? '');
            if (!$replace && !empty($existing) && strpos($existingHtml, $marker) === 0) {
                $reused++;
                continue;
            }

            $employeeLabel = (string) ($item['employee_name_snapshot'] ?? $item['display_name_snapshot'] ?? ('Employee ' . $userId));
            try {
                $payslipNo = 'PS-' . date('Ym', strtotime((string) $run['payroll_month'])) . '-' . str_pad((string) $userId, 5, '0', STR_PAD_LEFT);
                $components = $this->getPayrollItemComponents($brandId, (int) $item['id']);
                $contract = $this->payslipContract($brandId, $run, $item, $components, $actorUserId, false);
                $contract['template'] = $template;
                $contract['logo_src'] = '';
                $encoded = json_encode($contract, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                if ($encoded === false) {
                    $failed[] = $employeeLabel;
                    continue;
                }
                $snapshot = $marker . $encoded;
                $row = array(
                    'brand_id' => $brandId,
                    'payroll_run_id' => $runId,
                    'payroll_run_item_id' => (int) $item['id'],
                    'user_id' => $userId,
                    'payslip_number' => $payslipNo,
                    'payslip_month' => $run['payroll_month'],
                    'html_snapshot' => $snapshot,
                    'pdf_path' => '',
                    'status' => 'generated',
                    'template_key' => $template,
                    'template_version' => 'print-1',
                    'document_sha256' => hash('sha256', $snapshot),
                    'generated_by_user_id' => $actorUserId,
                    'generated_at' => $this->now(),
                    'updated_at' => $this->now(),
                );
                if ($existing) {
                    $saved = $this->updateRowsFiltered($payslipTable, $row, array('id' => (int) $existing['id'], 'brand_id' => $brandId));
                } else {
                    $row['created_at'] = $this->now();
                    $saved = $this->insertRowFiltered($payslipTable, $row) > 0;
                }
                if (!$saved) {
                    $failed[] = $employeeLabel;
                    continue;
                }
                $generated++;
            } catch (\Throwable $e) {
                log_message('error', 'Payslip save failed for user ' . $userId . '. ' . $e->getMessage());
                $failed[] = $employeeLabel;
            }
        }

        $message = $generated . ' ' . ($replace ? 'replaced' : 'generated') . ', ' . $reused . ' kept, ' . $skipped . ' skipped, ' . count($failed) . ' failed.';
        $this->addPayrollAudit($brandId, $runId, 'payslips.generated', 'Payslips generated', array(), array(
            'generated' => $generated,
            'reused' => $reused,
            'skipped' => $skipped,
            'failed' => $failed,
            'template' => $template,
        ), $actorUserId);

        return array(
            'generated' => $generated,
            'reused' => $reused,
            'skipped' => $skipped,
            'failed' => $failed,
            'template' => $template,
            'message' => $message,
        );
    }

    public function releasePayslips($brandId, int $runId, int $actorUserId, array $onlyUserIds = array()): int
    {
        $result = $this->releasePayslipSelection($brandId, $runId, $actorUserId, $onlyUserIds);
        if ((int) $result['released'] <= 0) {
            throw new RuntimeException((string) ($result['message'] !== '' ? $result['message'] : 'No generated payslips were available to release.'));
        }
        return (int) $result['released'];
    }

    public function releasePayslipSelection($brandId, int $runId, int $actorUserId, array $onlyUserIds = array()): array
    {
        $run = $this->assertRunBelongsToBrand($brandId, $runId);
        $runStatus = strtolower(trim((string) ($run['status'] ?? '')));
        $paymentStatus = strtolower(trim((string) ($run['payment_status'] ?? '')));
        $finalized = in_array($runStatus, array('locked', 'paid', 'completed', 'sent_to_erp', 'erp_processing', 'erp_confirmed'), true)
            || in_array($paymentStatus, array('paid', 'partially_paid'), true);
        if (!$finalized) {
            throw new RuntimeException('Finalize the payroll run before releasing payslips.');
        }
        $wanted = $this->payslipUserIdSet($onlyUserIds);
        $userSql = '';
        $params = array($actorUserId, $this->now(), $this->now(), $brandId, $runId);
        if (!empty($wanted)) {
            $ids = array_keys($wanted);
            $userSql = ' AND p.user_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
            $params = array_merge($params, $ids);
        }
        $payslipTable = $this->payrollTable('payslips');
        $itemsTable = $this->payrollTable('payroll_items');
        $beforeSql = "SELECT COUNT(*) AS total FROM {$payslipTable} p WHERE p.brand_id = ? AND p.payroll_run_id = ? AND p.status = 'released'" . $userSql;
        $beforeParams = array($brandId, $runId);
        if (!empty($wanted)) {
            $beforeParams = array_merge($beforeParams, array_keys($wanted));
        }
        $before = (int) ($this->fetchOne($beforeSql, $beforeParams)['total'] ?? 0);
        $ok = $this->executeStatement(
            "UPDATE {$payslipTable} p
             INNER JOIN {$itemsTable} i
                ON i.id = p.payroll_run_item_id
               AND i.brand_id = p.brand_id
               AND i.payroll_run_id = p.payroll_run_id
             SET p.status = 'released', p.released_by_user_id = ?, p.released_at = ?, p.updated_at = ?
             WHERE p.brand_id = ? AND p.payroll_run_id = ? AND p.status = 'generated'" . $userSql,
            $params
        );
        $after = (int) ($this->fetchOne($beforeSql, $beforeParams)['total'] ?? 0);
        $released = max(0, $after - $before);
        if (!$ok) {
            throw new RuntimeException('Unable to release payslips.');
        }
        $this->addPayrollAudit($brandId, $runId, 'payslips.released', 'Payslips released', array(), array(
            'released_now' => $released,
            'user_ids' => array_keys($wanted),
        ), $actorUserId);
        $message = $released > 0 ? $released . ' payslips released.' : 'No generated payslips were eligible to release.';
        return array('released' => $released, 'already_released' => $before, 'missing_pdf' => 0, 'message' => $message);
    }

    public function getPayslipManagementData($brandId, string $month, int $runId, int $actorUserId): array
    {
        $runsTable = $this->payrollTable('payroll_runs');
        $month = $this->monthStart($month);
        $run = array();
        if ($runId > 0) {
            $candidate = $this->getPayrollRunById($brandId, $runId);
            if (!empty($candidate) && $this->monthStart((string) ($candidate['payroll_month'] ?? '')) === $month) {
                $run = $candidate;
            } else {
                $runId = 0;
            }
        }
        $runs = $this->fetchAll(
            "SELECT r.*, r.payroll_code AS run_code FROM {$runsTable} r WHERE r.brand_id = ? AND r.payroll_month = ? ORDER BY r.id DESC",
            array($brandId, $month)
        );
        if (empty($run) && !empty($runs)) {
            $run = $runs[0];
            $runId = (int) ($run['id'] ?? 0);
        }
        $items = $runId > 0 ? $this->getPayrollRegisterItems($brandId, $runId, 10000) : array();
        $slips = $runId > 0 ? $this->getPayslipRegisterRows($brandId, $runId, 10000) : array();
        $byItem = array();
        foreach ($slips as $slip) {
            $byItem[(int) ($slip['payroll_run_item_id'] ?? 0)] = $slip;
        }
        $generated = 0;
        $released = 0;
        $pending = 0;
        $rows = array();
        foreach ($items as $item) {
            $slip = $byItem[(int) ($item['id'] ?? 0)] ?? array();
            $status = strtolower((string) ($slip['status'] ?? ''));
            $slipId = (int) ($slip['id'] ?? 0);
            if ($status === 'released') {
                $released++;
                $genLabel = 'Generated';
                $relLabel = 'Released';
            } elseif ($status === 'generated') {
                $generated++;
                $genLabel = 'Generated';
                $relLabel = 'Not Released';
            } elseif ($status === 'failed') {
                $pending++;
                $genLabel = 'Failed';
                $relLabel = 'Not Released';
            } else {
                $pending++;
                $genLabel = 'Not Generated';
                $relLabel = 'Not Released';
            }
            $rows[] = array(
                'item_id' => (int) ($item['id'] ?? 0),
                'user_id' => (int) ($item['user_id'] ?? 0),
                'payslip_id' => (int) ($slip['id'] ?? 0),
                'employee_name' => (string) ($item['display_name_snapshot'] ?? $item['employee_name_snapshot'] ?? ''),
                'employee_code' => (string) ($item['employee_code'] ?? ''),
                'department' => (string) ($item['department_name'] ?? ''),
                'designation' => (string) ($item['designation_name'] ?? ''),
                'net_payable' => (float) ($item['net_payable'] ?? 0),
                'payment_status' => (string) ($item['payment_status'] ?? 'pending'),
                'generation_status' => $genLabel,
                'release_status' => $relLabel,
                'can_download' => $slipId > 0 && in_array($status, array('generated', 'released'), true),
            );
        }
        $template = $this->resolvePayslipTemplateKey($brandId, $run);
        // Template previews are built in the browser after Templates is opened.
        $runStatus = strtolower((string) ($run['status'] ?? ''));
        $official = !empty($run) && !in_array($runStatus, array('draft', 'calculated', 'prepared', ''), true);
        return array(
            'month' => $month,
            'month_label' => $this->monthLabel($month),
            'runs' => $runs,
            'run' => $run,
            'rows' => $rows,
            'counts' => array(
                'employees' => count($rows),
                'generated' => $generated + $released,
                'released' => $released,
                'pending' => $pending,
            ),
            'template' => $template,
            'templates' => array(),
            'company' => array(),
            'previews' => array(),
            'preview_is_sample' => empty($items),
            'preview_is_draft' => $this->payslipIsDraft($run),
            'can_generate' => $official,
            'can_release' => $official && $generated > 0,
            'payment_required_before_release' => false,
        );
    }

    public function previewPayslipDocument($brandId, int $runId, int $itemId, string $template, int $actorUserId): array
    {
        $renderer = new \App\Services\HRMS\Payroll\PayslipTemplateRenderer();
        $template = $renderer->normalizeKey($template);
        if ($runId <= 0 || $itemId <= 0) {
            $data = $renderer->sampleData();
            return array('html' => $renderer->render($template, $data), 'draft' => false, 'sample' => true, 'title' => 'Sample payslip');
        }
        $run = $this->assertRunBelongsToBrand($brandId, $runId);
        $item = $this->getPayrollRunItemById($brandId, $itemId);
        if (empty($item) || (int) ($item['payroll_run_id'] ?? 0) !== $runId) {
            throw new RuntimeException('Payroll item was not found in this run.');
        }
        $draft = $this->payslipIsDraft($run);
        $components = $this->getPayrollItemComponents($brandId, $itemId);
        $html = $this->buildPayslipHtmlSnapshot($brandId, $run, $item, $components, $actorUserId, $template, $draft);
        return array(
            'html' => $html,
            'draft' => $draft,
            'sample' => false,
            'title' => (string) ($item['employee_name_snapshot'] ?? $item['display_name_snapshot'] ?? 'Payslip'),
        );
    }

    public function savePayslipTemplatePreference($brandId, string $template, string $scope, int $runId, int $actorUserId): string
    {
        $renderer = new \App\Services\HRMS\Payroll\PayslipTemplateRenderer();
        $template = $renderer->normalizeKey($template);
        if ($scope === 'run') {
            $this->assertRunBelongsToBrand($brandId, $runId);
            $runsTable = $this->payrollTable('payroll_runs');
            if (!$this->columnExists($runsTable, 'payslip_template_key')) {
                throw new RuntimeException('Payroll run template storage is not installed. Apply docs/sql/optional/HRMS_Payslip_Template_Metadata.sql.');
            }
            $this->rememberRunPayslipTemplate($brandId, $runId, $template, $actorUserId);
            return $template;
        }
        $table = 'hrms_payroll_payslip_preferences';
        if (!$this->payslipPreferenceTableReady()) {
            throw new RuntimeException('Payslip template preference storage is not installed. Apply docs/sql/optional/HRMS_Payslip_Template_Metadata.sql.');
        }
        $existing = $this->fetchOne("SELECT id FROM {$table} WHERE brand_id = ? LIMIT 1", array($brandId));
        $row = array(
            'template_key' => $template,
            'updated_by_user_id' => $actorUserId,
            'updated_at' => $this->now(),
        );
        if (!empty($existing['id'])) {
            $this->updateRowsFiltered($table, $row, array('id' => (int) $existing['id'], 'brand_id' => $brandId));
        } else {
            $row['brand_id'] = $brandId;
            $this->insertRowFiltered($table, $row);
        }
        return $template;
    }

    private function writeStoredZip(string $zipPath, array $files): void
    {
        $out = fopen($zipPath, 'wb');
        if ($out === false) {
            throw new RuntimeException('Unable to create the payslip archive.');
        }
        $central = '';
        $offset = 0;
        $count = 0;
        foreach ($files as $name => $path) {
            $data = file_get_contents($path);
            if ($data === false) {
                continue;
            }
            $name = str_replace('\\', '/', (string) $name);
            $crc = crc32($data);
            $len = strlen($data);
            $nameLen = strlen($name);
            fwrite($out, pack('VvvvvvVVVvv', 0x04034b50, 20, 0, 0, 0, 0, $crc, $len, $len, $nameLen, 0));
            fwrite($out, $name);
            fwrite($out, $data);
            $central .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0, 0, 0, 0, $crc, $len, $len, $nameLen, 0, 0, 0, 0, 32, $offset);
            $central .= $name;
            $offset += 30 + $nameLen + $len;
            $count++;
            unset($data);
        }
        $centralLen = strlen($central);
        fwrite($out, $central);
        fwrite($out, pack('VvvvvVVv', 0x06054b50, 0, 0, $count, $count, $centralLen, $offset, 0));
        fclose($out);
        if ($count <= 0) {
            @unlink($zipPath);
            throw new RuntimeException('No generated payslip PDFs were available to download.');
        }
    }

    public function buildPayslipZip($brandId, int $runId, array $onlyUserIds = array()): array
    {
        $run = $this->assertRunBelongsToBrand($brandId, $runId);
        $wanted = $this->payslipUserIdSet($onlyUserIds);
        $slips = $this->getPayslips($brandId, $runId, 10000);
        $service = new \App\Services\HRMS\Payroll\PayrollPayslipDocumentService();
        $period = date('Y-m', strtotime((string) ($run['payroll_month'] ?? 'now')));
        $dir = rtrim(WRITEPATH, '\\/') . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'payslip-zips';
        if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new RuntimeException('Unable to create a temporary export folder.');
        }
        $zipPath = $dir . DIRECTORY_SEPARATOR . 'payslips-' . bin2hex(random_bytes(8)) . '.zip';
        $added = 0;
        $skipped = 0;
        $used = array();
        $files = array();
        foreach ($slips as $slip) {
            $userId = (int) ($slip['user_id'] ?? 0);
            if (!empty($wanted) && !isset($wanted[$userId])) {
                continue;
            }
            $status = strtolower((string) ($slip['status'] ?? ''));
            if (!in_array($status, array('generated', 'released'), true)) {
                $skipped++;
                continue;
            }
            $path = $service->resolve((string) ($slip['pdf_path'] ?? ''));
            if ($path === '' || !is_file($path)) {
                $skipped++;
                continue;
            }
            $code = trim((string) ($slip['employee_code'] ?? ''));
            $code = $code !== '' ? preg_replace('/[^A-Za-z0-9._\-]+/', '-', $code) : ('employee-' . $userId);
            $name = trim((string) $code, '-.') . '_' . $period . '_Payslip.pdf';
            if (isset($used[$name])) {
                $name = trim((string) $code, '-.') . '_' . $period . '_' . $userId . '_Payslip.pdf';
            }
            $used[$name] = true;
            $files[$name] = $path;
            $added++;
        }
        if ($added > 0 && class_exists('ZipArchive')) {
            $zip = new \ZipArchive();
            if ($zip->open($zipPath, \ZipArchive::CREATE) !== true) {
                throw new RuntimeException('Unable to create the payslip archive.');
            }
            foreach ($files as $name => $path) {
                $zip->addFile($path, $name);
            }
            $zip->close();
        } elseif ($added > 0) {
            $this->writeStoredZip($zipPath, $files);
        }
        if ($added <= 0) {
            @unlink($zipPath);
            throw new RuntimeException('No generated payslip PDFs were available to download.');
        }
        return array('path' => $zipPath, 'added' => $added, 'skipped' => $skipped, 'download_name' => 'Payslips_' . $period . '.zip');
    }

    public function getPayrollRunByMonth($brandId, string $month): array
    {
        $runsTable = $this->payrollTable('payroll_runs');
        return $this->fetchOne(
            "SELECT r.*, r.payroll_code AS run_code, r.deduction_total AS deductions_total, r.employer_contribution_total AS employer_contributions_total
             FROM {$runsTable} r
             WHERE r.brand_id = ? AND r.payroll_month = ?
             ORDER BY r.id DESC
             LIMIT 1",
            [$brandId, $this->monthStart($month)]
        );
    }

    public function getPayrollRunById($brandId, int $runId): array
    {
        $runsTable = $this->payrollTable('payroll_runs');
        return $this->fetchOne(
            "SELECT r.*, r.payroll_code AS run_code, r.deduction_total AS deductions_total, r.employer_contribution_total AS employer_contributions_total
             FROM {$runsTable} r
             WHERE r.brand_id = ? AND r.id = ?
             LIMIT 1",
            [$brandId, $runId]
        );
    }

    public function getPayrollRuns($brandId, int $limit = 20): array
    {
        $runsTable = $this->payrollTable('payroll_runs');
        $limit = $this->safeLimit($limit, 20, 200);
        return $this->fetchAll(
            "SELECT r.*, r.payroll_code AS run_code, r.deduction_total AS deductions_total, r.employer_contribution_total AS employer_contributions_total
             FROM {$runsTable} r
             WHERE r.brand_id = ?
             ORDER BY r.payroll_month DESC, r.id DESC
             LIMIT ?",
            [$brandId, $limit]
        );
    }

    public function getLatestPayrollRun($brandId): array
    {
        $runs = $this->getPayrollRuns($brandId, 1);
        return $runs[0] ?? [];
    }

    public function getPayrollRunItems($brandId, int $runId, int $limit = 100, array $onlyUserIds = array()): array
    {
        $itemsTable = $this->payrollTable('payroll_items');
        $branchesTable = $this->tableName('branches');
        $departmentsTable = $this->tableName('departments');
        $designationsTable = $this->tableName('designations');
        $limit = $this->safeLimit($limit, 100, 10000);
        $userSql = '';
        $params = array($brandId, $runId);
        $onlyUserIds = array_values(array_unique(array_filter(array_map('intval', $onlyUserIds))));
        if (!empty($onlyUserIds)) {
            $userSql = ' AND i.user_id IN (' . implode(',', array_fill(0, count($onlyUserIds), '?')) . ')';
            $params = array_merge($params, $onlyUserIds);
        }
        $params[] = $limit;

        $rows = $this->fetchAll(
            "SELECT
                    i.*,
                    i.employee_code_snapshot AS employee_code,
                    i.employee_name_snapshot AS display_name_snapshot,
                    i.gross_earnings AS earned_gross,
                    i.employee_deduction_total AS employee_deductions_total,
                    i.employer_contribution_total AS employer_contributions_total,
                    i.employee_pf_amount AS pf_amount,
                    i.employee_esi_amount AS esi_amount,
                    i.lop_deduction AS lop_deduction_amount,
                    i.late_deduction AS late_deduction_amount,
                    i.total_overtime_minutes AS overtime_minutes,
                    b.branch_name,
                    d.department_name,
                    des.designation_name
             FROM {$itemsTable} i
             LEFT JOIN {$branchesTable} b ON b.id = i.branch_id
             LEFT JOIN {$departmentsTable} d ON d.id = i.department_id
             LEFT JOIN {$designationsTable} des ON des.id = i.designation_id
             WHERE i.brand_id = ? AND i.payroll_run_id = ?{$userSql}
             ORDER BY i.employee_name_snapshot ASC
             LIMIT ?",
            $params
        );

        return $this->hydratePayrollCalculationSnapshots($rows);
    }

    public function getPayrollItemComponents($brandId, int $runItemId): array
    {
        $table = $this->payrollTable('payroll_item_components');
        return $this->fetchAll("SELECT * FROM {$table} WHERE brand_id = ? AND payroll_run_item_id = ? ORDER BY id ASC", [$brandId, $runItemId]);
    }

    public function getPayslips($brandId, int $runId, int $limit = 100): array
    {
        $table = $this->payrollTable('payslips');
        $itemsTable = $this->payrollTable('payroll_items');
        $limit = $this->safeLimit($limit, 100, 10000);

        $rows = $this->fetchAll(
            "SELECT
                    p.*,
                    i.employee_code_snapshot AS employee_code,
                    i.employee_name_snapshot AS display_name_snapshot,
                    i.gross_earnings AS earned_gross,
                    i.net_payable,
                    i.erp_status,
                    i.payment_status
             FROM {$table} p
             LEFT JOIN {$itemsTable} i ON i.id = p.payroll_run_item_id
             WHERE p.brand_id = ? AND p.payroll_run_id = ?
             ORDER BY i.employee_name_snapshot ASC
             LIMIT ?",
            [$brandId, $runId, $limit]
        );

        return $rows;
    }

    /**
     * Columns the payroll and payslip registers render. Omits calculation JSON
     * and stored payslip HTML, which are only needed when generating a file.
     */
    public function getPayrollRegisterItems($brandId, int $runId, int $limit = 10000): array
    {
        $itemsTable = $this->payrollTable('payroll_items');
        $departmentsTable = $this->tableName('departments');
        $designationsTable = $this->tableName('designations');
        $limit = $this->safeLimit($limit, 100, 10000);
        return $this->fetchAll(
            "SELECT i.id, i.user_id, i.department_id, i.designation_id, i.status, i.payment_status,
                    i.employee_code_snapshot, i.employee_name_snapshot,
                    i.employee_code_snapshot AS employee_code,
                    i.employee_name_snapshot AS display_name_snapshot,
                    i.gross_earnings, i.employee_deduction_total, i.basic_amount AS basic_salary,
                    i.overtime_amount, i.lop_deduction, i.net_payable,
                    d.department_name, des.designation_name
             FROM {$itemsTable} i
             LEFT JOIN {$departmentsTable} d ON d.id = i.department_id
             LEFT JOIN {$designationsTable} des ON des.id = i.designation_id
             WHERE i.brand_id = ? AND i.payroll_run_id = ?
             ORDER BY i.employee_name_snapshot ASC
             LIMIT ?",
            array($brandId, $runId, $limit)
        );
    }

    public function getPayslipRegisterRows($brandId, int $runId, int $limit = 10000): array
    {
        $table = $this->payrollTable('payslips');
        $limit = $this->safeLimit($limit, 100, 10000);
        return $this->fetchAll(
            "SELECT id, payroll_run_item_id, status, pdf_path
             FROM {$table}
             WHERE brand_id = ? AND payroll_run_id = ?
             LIMIT ?",
            array($brandId, $runId, $limit)
        );
    }

    public function getPayslipDetail($brandId, int $payslipId): array
    {
        $table = $this->payrollTable('payslips');
        $itemsTable = $this->payrollTable('payroll_items');
        $runsTable = $this->payrollTable('payroll_runs');

        $payslip = $this->fetchOne(
            "SELECT p.*,
                    i.employee_code_snapshot AS employee_code,
                    i.employee_name_snapshot AS display_name_snapshot,
                    i.gross_earnings AS earned_gross,
                    i.employee_deduction_total AS employee_deductions_total,
                    i.employer_contribution_total AS employer_contributions_total,
                    i.net_payable,
                    i.payment_status,
                    i.erp_reference_no,
                    i.working_days,
                    i.payable_days,
                    i.present_days,
                    i.absent_days,
                    i.late_days,
                    i.total_overtime_minutes,
                    i.lop_deduction AS lop_deduction_amount,
                    i.late_deduction AS late_deduction_amount,
                    i.branch_id,
                    i.department_id,
                    i.designation_id
             FROM {$table} p
             LEFT JOIN {$itemsTable} i ON i.id = p.payroll_run_item_id AND i.brand_id = p.brand_id
             WHERE p.brand_id = ? AND p.id = ?
             LIMIT 1",
            [$brandId, $payslipId]
        );

        if (empty($payslip)) {
            throw new RuntimeException('Payslip not found.');
        }

        $runId = (int) ($payslip['payroll_run_id'] ?? 0);
        $run = $runId > 0 ? $this->getPayrollRunById($brandId, $runId) : [];
        $runItemId = (int) ($payslip['payroll_run_item_id'] ?? 0);
        $item = $runItemId > 0 ? $this->getPayrollRunItemById($brandId, $runItemId) : [];
        $components = $runItemId > 0 ? $this->getPayrollItemComponents($brandId, $runItemId) : [];

        $htmlSnapshot = trim((string) ($payslip['html_snapshot'] ?? ''));
        $contract = $this->payslipDownloadContract($brandId, $payslip, $run, $item, $components, 0);
        if ($contract !== null) {
            $htmlSnapshot = (new \App\Services\HRMS\Payroll\PayslipBrowserDocument())->fragment($contract);
        }

        return [
            'payslip' => $payslip,
            'run' => $run,
            'item' => $item,
            'components' => $components,
            'html_snapshot' => $htmlSnapshot,
        ];
    }

    /**
     * Employee-safe access to an owned payslip after HR has released it.
     * Deliberately omits bank snapshots and internal integration metadata.
     */
    public function getReleasedPayslipDetailForEmployee($brandId, int $payslipId, int $userId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $payslipId <= 0 || $userId <= 0) {
            throw new RuntimeException('Released payslip not found.');
        }

        $payslipTable = $this->payrollTable('payslips');
        $owned = $this->fetchOne(
            "SELECT id FROM {$payslipTable}
             WHERE brand_id = ? AND id = ? AND user_id = ? AND status = 'released'
             LIMIT 1",
            [$brandId, $payslipId, $userId]
        );
        if (empty($owned)) {
            throw new RuntimeException('Released payslip not found.');
        }

        $detail = $this->getPayslipDetail($brandId, $payslipId);
        $payslip = is_array($detail['payslip'] ?? null) ? $detail['payslip'] : [];
        $item = is_array($detail['item'] ?? null) ? $detail['item'] : [];

        return [
            'payslip' => [
                'id' => (int) ($payslip['id'] ?? 0),
                'payslip_number' => (string) ($payslip['payslip_number'] ?? ''),
                'payslip_month' => (string) ($payslip['payslip_month'] ?? ''),
                'status' => 'released',
                'released_at' => (string) ($payslip['released_at'] ?? ''),
            ],
            'summary' => [
                'employee_name' => (string) ($item['display_name_snapshot'] ?? $item['employee_name_snapshot'] ?? ''),
                'employee_code' => (string) ($item['employee_code'] ?? $item['employee_code_snapshot'] ?? ''),
                'gross_earnings' => (float) ($item['gross_earnings'] ?? $item['earned_gross'] ?? 0),
                'employee_deductions_total' => (float) ($item['employee_deduction_total'] ?? $item['employee_deductions_total'] ?? 0),
                'net_payable' => (float) ($item['net_payable'] ?? 0),
            ],
            'html_snapshot' => (string) ($detail['html_snapshot'] ?? ''),
        ];
    }

    public function getPayrollRunItemById($brandId, int $runItemId): array
    {
        $itemsTable = $this->payrollTable('payroll_items');
        $branchesTable = $this->tableName('branches');
        $departmentsTable = $this->tableName('departments');
        $designationsTable = $this->tableName('designations');

        return $this->fetchOne(
            "SELECT
                    i.*,
                    i.employee_code_snapshot AS employee_code,
                    i.employee_name_snapshot AS display_name_snapshot,
                    i.gross_earnings AS earned_gross,
                    i.employee_deduction_total AS employee_deductions_total,
                    i.employer_contribution_total AS employer_contributions_total,
                    i.lop_deduction AS lop_deduction_amount,
                    i.late_deduction AS late_deduction_amount,
                    i.total_overtime_minutes AS overtime_minutes,
                    b.branch_name,
                    d.department_name,
                    des.designation_name
             FROM {$itemsTable} i
             LEFT JOIN {$branchesTable} b ON b.id = i.branch_id
             LEFT JOIN {$departmentsTable} d ON d.id = i.department_id
             LEFT JOIN {$designationsTable} des ON des.id = i.designation_id
             WHERE i.brand_id = ? AND i.id = ?
             LIMIT 1",
            [$brandId, $runItemId]
        ) ?: [];
    }

    public function getPayrollErpExports($brandId, int $runId): array
    {
        $table = $this->payrollTable('erp_exports');
        return $this->fetchAll("SELECT * FROM {$table} WHERE brand_id = ? AND payroll_run_id = ? ORDER BY id DESC", [$brandId, $runId]);
    }

    public function getErpExportById($brandId, int $exportId): array
    {
        $table = $this->payrollTable('erp_exports');
        return $this->fetchOne("SELECT * FROM {$table} WHERE brand_id = ? AND id = ? LIMIT 1", [$brandId, $exportId]);
    }

    private function getPayrollEligibleEmployees($brandId, string $monthStart): array
    {
        $monthEnd = date('Y-m-t', strtotime($monthStart));
        $usersTable = $this->tableName('users');
        $salaryTable = $this->payrollTable('salary_structures');
        $monthlyTable = $this->payrollTable('monthly_attendance');
        $lopExpr = $this->columnExists($monthlyTable, 'lop_days')
            ? 'COALESCE(ms.lop_days, 0)'
            : '(COALESCE(ms.absent_days,0) + (COALESCE(ms.half_days,0) * 0.5))';
        $paidLeaveExpr = $this->columnExists($monthlyTable, 'paid_leave_days') ? 'COALESCE(ms.paid_leave_days, 0)' : 'COALESCE(ms.leave_days, 0)';
        $unpaidLeaveExpr = $this->columnExists($monthlyTable, 'unpaid_leave_days') ? 'COALESCE(ms.unpaid_leave_days, 0)' : '0';
        $approvedOtExpr = $this->columnExists($monthlyTable, 'approved_overtime_minutes') ? 'COALESCE(ms.approved_overtime_minutes, 0)' : '0';
        $fullDayOtExpr = $this->columnExists($monthlyTable, 'full_day_overtime_days') ? 'COALESCE(ms.full_day_overtime_days, 0)' : '0';
        $weightedOtExpr = $this->columnExists($monthlyTable, 'weighted_overtime_minutes') ? 'COALESCE(ms.weighted_overtime_minutes, 0)' : $approvedOtExpr;
        $weightedFullDayExpr = $this->columnExists($monthlyTable, 'weighted_full_day_overtime_days') ? 'COALESCE(ms.weighted_full_day_overtime_days, 0)' : $fullDayOtExpr;

        return $this->fetchAll(
            "SELECT u.id, u.employee_code, u.display_name, u.work_email, u.factor_user_id,
                    u.branch_id, u.department_id, u.designation_id, u.joining_date, u.exit_date,
                    COALESCE(s.id, 0) AS salary_structure_id,
                    COALESCE(ms.id, 0) AS attendance_summary_id,
                    s.salary_template_id,
                    s.payroll_bank_account_id,
                    s.payroll_payment_mode,
                    s.bank_verification_required,
                    s.monthly_gross,
                    s.basic_amount,
                    s.hra_amount,
                    s.allowance_amount,
                    s.other_earnings_amount,
                    s.pf_enabled,
                    s.esi_enabled,
                    s.professional_tax_enabled,
                    s.tds_enabled,
                    s.overtime_enabled,
                    s.bonus_enabled,
                    s.unused_cl_reward_enabled,
                    s.statutory_config_json,
                    s.component_config_json,
                    COALESCE(ms.working_days, 26) AS working_days,
                    COALESCE(ms.present_days, 0) AS present_days,
                    COALESCE(ms.late_days, 0) AS late_days,
                    COALESCE(ms.absent_days, 0) AS absent_days,
                    COALESCE(ms.leave_days, 0) AS leave_days,
                    {$paidLeaveExpr} AS paid_leave_days,
                    {$unpaidLeaveExpr} AS unpaid_leave_days,
                    {$lopExpr} AS lop_days,
                    COALESCE(ms.week_off_days, 0) AS week_off_days,
                    COALESCE(ms.holiday_days, 0) AS holiday_days,
                    COALESCE(ms.half_days, 0) AS half_days,
                    COALESCE(ms.payable_days, 0) AS payable_days,
                    COALESCE(ms.total_late_minutes, 0) AS total_late_minutes,
                    COALESCE(ms.total_work_minutes, 0) AS total_work_minutes,
                    COALESCE(ms.total_overtime_minutes, 0) AS total_overtime_minutes,
                    COALESCE((
                        SELECT SUM(da.early_leave_minutes)
                        FROM hrms_daily_attendance da
                        WHERE da.brand_id = u.brand_id
                          AND da.user_id = u.id
                          AND da.attendance_date BETWEEN ? AND ?
                    ), 0) AS total_early_leave_minutes,
                    {$approvedOtExpr} AS approved_overtime_minutes,
                    {$fullDayOtExpr} AS full_day_overtime_days,
                    {$weightedOtExpr} AS weighted_overtime_minutes,
                    {$weightedFullDayExpr} AS weighted_full_day_overtime_days,
                    COALESCE(ms.status, 'calculated') AS attendance_status
             FROM {$usersTable} u
             LEFT JOIN {$salaryTable} s
                ON s.id = (
                    SELECT s2.id
                    FROM {$salaryTable} s2
                    WHERE s2.brand_id = u.brand_id
                      AND s2.user_id = u.id
                      AND s2.status = 'active'
                      -- Mid-month new joiners use their joining date for initial salary resolution.
                      -- Existing staff always use the first day of the payroll month.
                      AND s2.effective_from <= GREATEST(?, COALESCE(u.joining_date, ?))
                      AND (s2.effective_to IS NULL OR s2.effective_to >= GREATEST(?, COALESCE(u.joining_date, ?)))
                    ORDER BY s2.effective_from DESC, s2.id DESC
                    LIMIT 1
                )
             LEFT JOIN {$monthlyTable} ms
                ON ms.id = (
                    SELECT ms2.id
                    FROM {$monthlyTable} ms2
                    WHERE ms2.brand_id = u.brand_id
                      AND ms2.user_id = u.id
                      AND ms2.attendance_month = ?
                    ORDER BY ms2.id DESC
                    LIMIT 1
                )
             WHERE u.brand_id = ? AND u.user_type = 'employee'
               AND (u.joining_date IS NULL OR u.joining_date <= ?)
               AND (u.exit_date IS NULL OR u.exit_date >= ?)
               AND (
                    u.status = 'active'
                    OR (u.status IN ('resigned','terminated','retired','contract_completed','internship_completed','separated_absconding','mutually_separated','deceased')
                        AND u.exit_date IS NOT NULL AND u.exit_date >= ?)
               )
             " . \App\Services\HRMS\ExitManagementV2\ExitPayrollEligibility::notExcludedSql($monthEnd) . "
             ORDER BY u.display_name ASC",
            [$monthStart, $monthStart, $monthStart, $monthStart, $monthStart, $monthStart, $monthStart, $brandId, $monthEnd, $monthStart, $monthStart]
        );
    }

    /**
     * Monthly Payroll Inputs are approved/source-ready rows from
     * hrms_payroll_adjustments. They are consumed into immutable payroll item
     * components when a draft is calculated.
     */
    private function getActivePayrollInputsForEmployee($brandId, int $userId, string $monthStart): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $userId <= 0) {
            return array();
        }
        $table = $this->payrollTable('adjustments');
        return $this->fetchAll(
            "SELECT * FROM {$table}
             WHERE brand_id = ? AND user_id = ? AND payroll_month = ? AND status = 'active'
             ORDER BY id ASC",
            array($brandId, $userId, $this->monthStart($monthStart))
        );
    }

    private function resetAppliedPayrollInputsForRun($brandId, int $runId): void
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $runId <= 0) {
            return;
        }
        $table = $this->payrollTable('adjustments');
        if (!$this->executeStatement(
            "UPDATE {$table}
             SET status = 'active', applied_payroll_run_id = NULL, applied_payroll_run_item_id = NULL, updated_at = ?
             WHERE brand_id = ? AND applied_payroll_run_id = ? AND status = 'applied'",
            array($this->now(), $brandId, $runId)
        )) {
            throw new RuntimeException('Unable to restore applied payroll inputs.');
        }
    }

    private function markPayrollInputsApplied($brandId, array $inputs, int $runId, int $runItemId): void
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $runId <= 0 || $runItemId <= 0 || empty($inputs)) {
            return;
        }
        $table = $this->payrollTable('adjustments');
        foreach ($inputs as $input) {
            $id = (int) ($input['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $this->updateRowsFiltered($table, array(
                'status' => 'applied',
                'applied_payroll_run_id' => $runId,
                'applied_payroll_run_item_id' => $runItemId,
                'updated_at' => $this->now(),
            ), array('brand_id' => $brandId, 'id' => $id, 'status' => 'active'));
        }
    }

    private function salaryEligibilityMap(array $data): array
    {
        $eligibility = array();
        $raw = $data['eligibility'] ?? array();
        if (is_array($raw)) {
            foreach ($raw as $key => $value) {
                $key = strtolower(trim((string) $key));
                $key = preg_replace('/[^a-z0-9_]+/', '_', $key);
                $key = trim((string) $key, '_');
                if ($key === '' || $key === 'overtime' || $key === 'no_leave_bonus' || $key === 'unused_cl_reward') {
                    continue;
                }
                if (is_array($value)) {
                    $value = end($value);
                }
                $eligibility[$key] = ((string) $value === '1' || $value === 1 || $value === true) ? 1 : 0;
            }
        }
        $eligibility['overtime'] = !empty($data['overtime_enabled']) ? 1 : 0;
        $eligibility['no_leave_bonus'] = !empty($data['unused_cl_reward_enabled']) ? 1 : 0;
        $eligibility['unused_cl_reward'] = $eligibility['no_leave_bonus'];
        return $eligibility;
    }

    private function normalizePayrollInputs(array $inputs, array $eligibility = array()): array
    {
        $result = array(
            'earnings_total' => 0.0,
            'deductions_total' => 0.0,
            'bonus_total' => 0.0,
            'reimbursement_total' => 0.0,
            'components' => array(),
            'snapshot' => array(),
            'keys' => array(),
        );
        $sort = 500;
        foreach ($inputs as $input) {
            $amount = $this->money($input['amount'] ?? 0);
            if ($amount <= 0) {
                continue;
            }
            $adjustmentType = strtolower(trim((string) ($input['adjustment_type'] ?? 'addition')));
            $key = strtolower(trim((string) ($input['adjustment_key'] ?? '')));
            if ($key === '') {
                $key = 'payroll_input_' . (int) ($input['id'] ?? 0);
            }
            $key = preg_replace('/[^a-z0-9_]+/', '_', $key);
            $key = trim((string) $key, '_');
            if ($key === '') {
                $key = 'payroll_input_' . (int) ($input['id'] ?? 0);
            }

            // These are already calculated directly from Attendance in the core
            // payroll calculation. Rejecting duplicate transactional rows avoids
            // paying/deducting the same source twice.
            if (array_key_exists($key, $eligibility) && empty($eligibility[$key])) {
                $result['snapshot'][] = array(
                    'id' => (int) ($input['id'] ?? 0),
                    'key' => $key,
                    'amount' => $amount,
                    'source_module' => (string) ($input['source_module'] ?? ''),
                    'ignored_reason' => 'employee_not_eligible',
                );
                continue;
            }

            if (in_array($key, array('overtime', 'overtime_payout', 'lop', 'lop_deduction'), true)) {
                $result['snapshot'][] = array(
                    'id' => (int) ($input['id'] ?? 0),
                    'key' => $key,
                    'amount' => $amount,
                    'source_module' => (string) ($input['source_module'] ?? ''),
                    'ignored_reason' => 'calculated_directly_by_payroll',
                );
                continue;
            }

            $isDeduction = in_array($adjustmentType, array('deduction', 'penalty'), true);
            $isReimbursement = $adjustmentType === 'reimbursement';
            $componentType = $isDeduction ? 'deduction' : ($isReimbursement ? 'reimbursement' : 'earning');
            $title = trim((string) ($input['title'] ?? ''));
            if ($title === '') {
                $title = ucwords(str_replace('_', ' ', $key));
            }

            if ($isDeduction) {
                $result['deductions_total'] += $amount;
            } else {
                $result['earnings_total'] += $amount;
                if ($isReimbursement) {
                    $result['reimbursement_total'] += $amount;
                }
                if (in_array($adjustmentType, array('bonus', 'reward'), true)) {
                    $result['bonus_total'] += $amount;
                }
            }
            $result['keys'][$key] = true;

            $sourceModule = trim((string) ($input['source_module'] ?? ''));
            $component = array(
                'key' => $key,
                'name' => $title,
                'type' => $componentType,
                'amount' => $amount,
                'sort_order' => $sort++,
                'payroll_input_id' => (int) ($input['id'] ?? 0),
                'source_module' => $sourceModule,
                'source_record_id' => !empty($input['source_record_id']) ? (int) $input['source_record_id'] : null,
                'adjustment_type' => $adjustmentType,
                'notes' => (string) ($input['notes'] ?? ''),
            );
            $result['components'][] = $component;
            $result['snapshot'][] = $component;
        }

        $result['earnings_total'] = $this->money($result['earnings_total']);
        $result['deductions_total'] = $this->money($result['deductions_total']);
        $result['bonus_total'] = $this->money($result['bonus_total']);
        $result['reimbursement_total'] = $this->money($result['reimbursement_total']);
        return $result;
    }

    /**
     * Idempotent integration point for Attendance, Recruitment, Performance,
     * Field Operations/Claims and Exit/Leave to create a monthly Payroll Input.
     * Active inputs are consumed exactly once into a payroll draft; a draft
     * recalculation re-opens inputs applied to that same run and consumes them
     * again, so amounts are never duplicated.
     */
    public function upsertPayrollInput($brandId, array $data, int $actorUserId = 0): int
    {
        $userId = (int) ($data['user_id'] ?? 0);
        $month = $this->monthStart((string) ($data['payroll_month'] ?? ''));
        $key = strtolower(trim((string) ($data['adjustment_key'] ?? $data['component_key'] ?? '')));
        $sourceModule = strtolower(trim((string) ($data['source_module'] ?? '')));
        $sourceRecordId = !empty($data['source_record_id']) ? (int) $data['source_record_id'] : null;
        $status = strtolower(trim((string) ($data['status'] ?? 'active')));

        $key = trim((string) preg_replace('/[^a-z0-9_]+/', '_', $key), '_');
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $userId <= 0 || $key === '') {
            throw new RuntimeException('Payroll Input requires employee, component key and payroll month.');
        }

        $definition = array();
        if ($this->payrollComponentDefinitionTableReady()) {
            $definition = $this->fetchOne(
                'SELECT * FROM ' . $this->payrollTable('component_definitions') . ' WHERE brand_id = ? AND component_key = ? AND status <> \'archived\' LIMIT 1',
                array($brandId, $key)
            ) ?: array();
        }
        if (!empty($definition) && $status === 'active' && strtolower((string) ($definition['status'] ?? 'active')) !== 'active') {
            throw new RuntimeException('The Payroll Component is inactive and cannot create an active Payroll Input.');
        }

        if ($sourceModule === '') {
            $sourceModule = strtolower(trim((string) ($definition['source_module'] ?? 'payroll')));
        }
        $type = strtolower(trim((string) ($data['adjustment_type'] ?? '')));
        if ($type === '' && !empty($definition)) {
            $group = strtolower((string) ($definition['component_group'] ?? 'variable_earning'));
            if ($group === 'employee_deduction') {
                $type = 'deduction';
            } elseif ($group === 'reimbursement') {
                $type = 'reimbursement';
            } elseif ($group === 'variable_earning') {
                $type = 'bonus';
            } else {
                $type = 'addition';
            }
        }
        if ($type === '') {
            $type = 'addition';
        }

        $hasExplicitAmount = array_key_exists('amount', $data) && $data['amount'] !== '' && $data['amount'] !== null;
        $amount = $this->money($hasExplicitAmount ? $data['amount'] : 0);
        if (!$hasExplicitAmount && !empty($definition) && (string) ($definition['calculation_type'] ?? '') === 'fixed') {
            $amount = $this->money($definition['amount'] ?? 0);
        }

        if ($amount < 0) {
            throw new RuntimeException('Payroll Input amount cannot be negative.');
        }
        if (!in_array($type, array('addition', 'deduction', 'bonus', 'reward', 'reimbursement', 'penalty'), true)) {
            throw new RuntimeException('Invalid Payroll Input type.');
        }
        if (!in_array($status, array('draft', 'active', 'cancelled'), true)) {
            throw new RuntimeException('Invalid Payroll Input status.');
        }

        $table = $this->payrollTable('adjustments');
        $params = array($brandId, $userId, $month, $key, $sourceModule);
        $sourceClause = 'source_record_id IS NULL';
        if ($sourceRecordId !== null) {
            $sourceClause = 'source_record_id = ?';
            $params[] = $sourceRecordId;
        }
        $existing = $this->fetchOne(
            "SELECT * FROM {$table}
             WHERE brand_id = ? AND user_id = ? AND payroll_month = ?
               AND adjustment_key = ? AND COALESCE(source_module,'') = ? AND {$sourceClause}
             ORDER BY id DESC LIMIT 1",
            $params
        );

        if (!empty($existing['applied_payroll_run_id']) && (string) ($existing['status'] ?? '') === 'applied') {
            throw new RuntimeException('This Payroll Input is already applied to a payroll run. Reopen/recalculate that run before changing the source input.');
        }

        $title = trim((string) ($data['title'] ?? ''));
        if ($title === '') {
            $title = trim((string) ($definition['component_name'] ?? ''));
        }
        if ($title === '') {
            $title = ucwords(str_replace('_', ' ', $key));
        }
        $row = array(
            'brand_id' => $brandId,
            'branch_id' => \App\Services\HRMS\Authorization\FactorBranchId::normalize($data['branch_id'] ?? '') ?: null,
            'department_id' => !empty($data['department_id']) ? (int) $data['department_id'] : null,
            'designation_id' => !empty($data['designation_id']) ? (int) $data['designation_id'] : null,
            'user_id' => $userId,
            'payroll_month' => $month,
            'adjustment_type' => $type,
            'adjustment_key' => $key,
            'title' => $title,
            'amount' => $amount,
            'source_module' => $sourceModule,
            'source_record_id' => $sourceRecordId,
            'status' => $status,
            'notes' => $this->nullIfEmpty($data['notes'] ?? null),
            'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'applied_payroll_run_id' => null,
            'applied_payroll_run_item_id' => null,
            'updated_at' => $this->now(),
        );

        if (!empty($existing['id'])) {
            $this->updateRowsFiltered($table, $row, array('brand_id' => $brandId, 'id' => (int) $existing['id']));
            return (int) $existing['id'];
        }
        $row['created_at'] = $this->now();
        return $this->insertRowFiltered($table, $row);
    }


    private function calculateEmployeePayroll(array $employee, string $monthStart, array $payrollInputs = []): array
    {
        $monthlyGross = $this->money($employee['monthly_gross'] ?? 0);
        $basic = $this->money($employee['basic_amount'] ?? ($monthlyGross * 0.5));
        $hra = $this->money($employee['hra_amount'] ?? ($monthlyGross * 0.2));
        $allowance = $this->money($employee['allowance_amount'] ?? max(0, $monthlyGross - $basic - $hra));
        $otherEarnings = $this->money($employee['other_earnings_amount'] ?? 0);
        $workingDays = max(1.0, (float) ($employee['working_days'] ?? 26));
        $payableDays = (float) ($employee['payable_days'] ?? 0);

        if ($payableDays <= 0) {
            $payableDays = max(0.0, ((float) ($employee['present_days'] ?? 0)) + ((float) ($employee['paid_leave_days'] ?? ($employee['leave_days'] ?? 0))) + ((float) ($employee['week_off_days'] ?? 0)) + ((float) ($employee['holiday_days'] ?? 0)) + (((float) ($employee['half_days'] ?? 0)) * 0.5));
        }

        if ((int) ($employee['attendance_summary_id'] ?? 0) <= 0) {
            throw new RuntimeException('Attendance summary is unavailable for ' . (string) ($employee['display_name'] ?? $employee['employee_code'] ?? 'an employee') . '. Recalculate after Attendance data is available.');
        }

        $monthEnd = date('Y-m-t', strtotime($monthStart));
        $employmentStart = $monthStart;
        $joiningDate = trim((string) ($employee['joining_date'] ?? ''));
        if ($joiningDate !== '' && $joiningDate > $employmentStart) {
            $employmentStart = $joiningDate;
        }
        $employmentEnd = $monthEnd;
        $exitDate = trim((string) ($employee['exit_date'] ?? ''));
        if ($exitDate !== '' && $exitDate < $employmentEnd) {
            $employmentEnd = $exitDate;
        }
        $monthCalendarDays = (int) date('t', strtotime($monthStart));
        $eligibleCalendarDays = 0;
        if ($employmentStart <= $employmentEnd) {
            $eligibleCalendarDays = (int) floor((strtotime($employmentEnd) - strtotime($employmentStart)) / 86400) + 1;
        }
        $prorationFactor = $monthCalendarDays > 0
            ? max(0.0, min(1.0, $eligibleCalendarDays / $monthCalendarDays))
            : 1.0;

        // Attendance supplies explicit payroll units. Payroll converts those
        // units to money exactly once: full monthly gross minus LOP, plus only
        // manager/HR-approved overtime. This avoids the old double deduction
        // caused by both gross proration and a second LOP deduction.
        $earnedGross = $this->money($monthlyGross * $prorationFactor);
        $lateDays = (float) ($employee['late_days'] ?? 0);
        $absentDays = (float) ($employee['absent_days'] ?? 0);
        $halfDays = (float) ($employee['half_days'] ?? 0);
        $lopDays = max(0.0, (float) ($employee['lop_days'] ?? ($absentDays + ($halfDays * 0.5))));
        $approvedOvertimeMinutes = max(0, (int) ($employee['approved_overtime_minutes'] ?? 0));
        $fullDayOvertimeDays = max(0.0, (float) ($employee['full_day_overtime_days'] ?? 0));
        $weightedOvertimeMinutes = max(0.0, (float) ($employee['weighted_overtime_minutes'] ?? $approvedOvertimeMinutes));
        $weightedFullDayOvertimeDays = max(0.0, (float) ($employee['weighted_full_day_overtime_days'] ?? $fullDayOvertimeDays));
        $overtimeMinutes = $approvedOvertimeMinutes;
        // A partial month stores only the days that already have attendance rows.
        // Using that short count as the salary divisor makes one absence cost as
        // much as the whole month. Scale back to a full-month base. A completed
        // month already covers most of the calendar, so its paid rate stays put.
        $recordedWorking = max(0.0, (float) ($employee['working_days'] ?? 0));
        $recordedSpan = $recordedWorking
            + max(0.0, (float) ($employee['week_off_days'] ?? 0))
            + max(0.0, (float) ($employee['holiday_days'] ?? 0));
        $rateDays = $workingDays;
        if ($prorationFactor >= 0.999 && $recordedSpan > 0 && $monthCalendarDays > 0 && $recordedSpan < ($monthCalendarDays * 0.7)) {
            $rateDays = max($workingDays, $recordedWorking * ($monthCalendarDays / $recordedSpan));
        }
        $moneyRates = \App\Services\HRMS\Payroll\PayrollAttendanceMoneyHelper::rates($monthlyGross, $rateDays);
        $perDay = (float) $moneyRates['per_day'];
        $perMinute = (float) $moneyRates['per_minute'];

        $statutory = $this->normalizeStatutoryConfig($this->jsonDecode($employee['statutory_config_json'] ?? null));
        $this->overlayStatutorySources($employee, $statutory, $monthStart);
        $componentConfig = $this->jsonDecode($employee['component_config_json'] ?? null);
        $extraEarnings = is_array($componentConfig['earnings'] ?? null) ? $componentConfig['earnings'] : [];
        $extraDeductions = is_array($componentConfig['deductions'] ?? null) ? $componentConfig['deductions'] : [];
        $inputSummary = $this->normalizePayrollInputs($payrollInputs, is_array($componentConfig['eligibility'] ?? null) ? $componentConfig['eligibility'] : array());

        // Keep PF Basic + DA behavior aligned with the salary-structure configuration.
        $statutory['salary_da_amount'] = $this->money($extraEarnings['da_amount'] ?? 0);
        $proratedBasic = $this->money($basic * $prorationFactor);
        $proratedAllowance = $this->money($allowance * $prorationFactor);
        $pf = $this->calculatePf($employee, $statutory, $proratedBasic, $proratedAllowance);
        $vpf = $this->calculateVpf($employee, $statutory, $proratedBasic, $proratedAllowance);
        $esi = $this->calculateEsi($employee, $statutory, $earnedGross);
        $pt = $this->calculateProfessionalTax($employee, $statutory);
        $lwf = $this->calculateLwf($statutory);
        $tds = $this->calculateTds($employee, $statutory);
        $gratuity = $this->calculateGratuity($statutory, $proratedBasic);
        $statutoryBonus = $this->calculateStatutoryBonus($statutory);

        // Late/half-day classification belongs to Attendance policy. Payroll must
        // not invent an extra hard-coded late penalty on top of finalized LOP.
        $lopDeduction = min($earnedGross, \App\Services\HRMS\Payroll\PayrollAttendanceMoneyHelper::lopAmount($lopDays, $perDay));
        $lateDeduction = 0.0;
        $hourlyOtAmount = \App\Services\HRMS\Payroll\PayrollAttendanceMoneyHelper::hourlyOtAmount($weightedOvertimeMinutes, $perMinute);
        $fullDayOtAmount = \App\Services\HRMS\Payroll\PayrollAttendanceMoneyHelper::fullDayOtAmount($weightedFullDayOvertimeDays, $perDay);
        $overtimeAmount = !empty($employee['overtime_enabled']) ? $this->money($hourlyOtAmount + $fullDayOtAmount) : 0.0;
        $bonus = !empty($employee['bonus_enabled']) ? $statutoryBonus['employee_bonus'] : 0.0;
        $reimbursement = !empty($statutory['reimbursement']['enabled']) ? $this->money($extraEarnings['reimbursement_amount'] ?? 0) : 0.0;
        $leaveEncashment = !empty($statutory['leave_encashment']['enabled']) ? $this->money($extraEarnings['leave_encashment_amount'] ?? 0) : 0.0;
        $unusedClReward = !empty($employee['unused_cl_reward_enabled']) ? $this->money($statutory['unused_cl_reward']['monthly_amount'] ?? 0) : 0.0;
        // Source-driven Payroll Inputs replace matching legacy per-employee
        // amounts so a claim/encashment can never be paid twice.
        if (isset($inputSummary['keys']['reimbursement']) || isset($inputSummary['keys']['reimbursement_claims'])) {
            $reimbursement = 0.0;
        }
        if (isset($inputSummary['keys']['leave_encashment'])) {
            $leaveEncashment = 0.0;
        }

        $loanAdvance = !empty($statutory['loan_advance']['enabled']) ? $this->money($extraDeductions['loan_advance_amount'] ?? 0) : 0.0;
        $insurance = !empty($statutory['insurance']['enabled']) ? $this->money($extraDeductions['insurance_amount'] ?? 0) : 0.0;
        $canteenTransport = !empty($statutory['canteen_transport']['enabled']) ? $this->money($extraDeductions['canteen_transport_amount'] ?? 0) : 0.0;
        $otherDeduction = $this->money($extraDeductions['other_deduction_amount'] ?? 0);

        $employeeDeductions = $pf['employee'] + $vpf + $esi['employee'] + $pt + $lwf['employee'] + $tds + $loanAdvance + $insurance + $canteenTransport + $otherDeduction + $lopDeduction + $lateDeduction + (float) $inputSummary['deductions_total'];
        $employerContributions = $pf['employer'] + $esi['employer'] + $lwf['employer'] + $gratuity + $statutoryBonus['employer_provision'];
        $rawNet = $this->money($earnedGross + $overtimeAmount + $bonus + $reimbursement + $leaveEncashment + $unusedClReward + (float) $inputSummary['earnings_total'] - $employeeDeductions);
        $net = max(0.0, $rawNet);
        $grossEarningsTotal = $this->money(
            $earnedGross
            + $overtimeAmount
            + $bonus
            + $leaveEncashment
            + $unusedClReward
            + max(0.0, (float) $inputSummary['earnings_total'] - (float) $inputSummary['reimbursement_total'])
        );

        $components = [
            ['key' => 'basic', 'name' => 'Basic Pay', 'type' => 'earning', 'amount' => $this->money($monthlyGross > 0 ? ($basic / $monthlyGross) * $earnedGross : 0), 'sort_order' => 10],
            ['key' => 'hra', 'name' => 'House Rent Allowance', 'type' => 'earning', 'amount' => $monthlyGross > 0 ? $this->money(($hra / $monthlyGross) * $earnedGross) : 0, 'sort_order' => 20],
            ['key' => 'allowance', 'name' => 'Allowances', 'type' => 'earning', 'amount' => $monthlyGross > 0 ? $this->money(($allowance / $monthlyGross) * $earnedGross) : 0, 'sort_order' => 30],
            ['key' => 'other_earnings', 'name' => 'Other Earnings', 'type' => 'earning', 'amount' => $monthlyGross > 0 ? $this->money(($otherEarnings / $monthlyGross) * $earnedGross) : 0, 'sort_order' => 40],
            ['key' => 'overtime', 'name' => 'Overtime Amount', 'type' => 'earning', 'amount' => $overtimeAmount, 'sort_order' => 50],
            ['key' => 'bonus', 'name' => 'Bonus / Reward', 'type' => 'earning', 'amount' => $bonus, 'is_statutory' => !empty($statutory['statutory_bonus']['enabled']) ? 1 : 0, 'sort_order' => 60],
            ['key' => 'reimbursement', 'name' => 'Reimbursement / Claims', 'type' => 'reimbursement', 'amount' => $reimbursement, 'sort_order' => 70],
            ['key' => 'leave_encashment', 'name' => 'Leave Encashment', 'type' => 'earning', 'amount' => $leaveEncashment, 'sort_order' => 80],
            ['key' => 'unused_cl_reward', 'name' => 'Unused CL Reward', 'type' => 'earning', 'amount' => $unusedClReward, 'sort_order' => 90],
            ['key' => 'employee_pf', 'name' => 'Employee PF', 'type' => 'deduction', 'amount' => $pf['employee'], 'is_statutory' => 1, 'sort_order' => 110],
            ['key' => 'vpf', 'name' => 'Voluntary PF', 'type' => 'deduction', 'amount' => $vpf, 'is_statutory' => 1, 'sort_order' => 115],
            ['key' => 'employee_esi', 'name' => 'Employee ESI', 'type' => 'deduction', 'amount' => $esi['employee'], 'is_statutory' => 1, 'sort_order' => 120],
            ['key' => 'professional_tax', 'name' => 'Professional Tax', 'type' => 'deduction', 'amount' => $pt, 'is_statutory' => 1, 'sort_order' => 130],
            ['key' => 'lwf_employee', 'name' => 'Labour Welfare Fund', 'type' => 'deduction', 'amount' => $lwf['employee'], 'is_statutory' => 1, 'sort_order' => 140],
            ['key' => 'tds', 'name' => 'TDS / Income Tax', 'type' => 'deduction', 'amount' => $tds, 'is_statutory' => 1, 'sort_order' => 150],
            ['key' => 'loan_advance', 'name' => 'Loan / Advance Recovery', 'type' => 'deduction', 'amount' => $loanAdvance, 'sort_order' => 160],
            ['key' => 'insurance', 'name' => 'Insurance / Group Policy', 'type' => 'deduction', 'amount' => $insurance, 'sort_order' => 170],
            ['key' => 'canteen_transport', 'name' => 'Canteen / Transport Recovery', 'type' => 'deduction', 'amount' => $canteenTransport, 'sort_order' => 180],
            ['key' => 'other_deduction', 'name' => 'Other Deduction', 'type' => 'deduction', 'amount' => $otherDeduction, 'sort_order' => 190],
            ['key' => 'lop_deduction', 'name' => 'LOP / Absent Deduction', 'type' => 'deduction', 'amount' => $lopDeduction, 'sort_order' => 200],
            ['key' => 'late_deduction', 'name' => 'Late Deduction', 'type' => 'deduction', 'amount' => $lateDeduction, 'sort_order' => 210],
            ['key' => 'employer_pf', 'name' => 'Employer PF', 'type' => 'employer_contribution', 'amount' => $pf['employer'], 'is_statutory' => 1, 'is_employer_side' => 1, 'sort_order' => 310],
            ['key' => 'employer_esi', 'name' => 'Employer ESI', 'type' => 'employer_contribution', 'amount' => $esi['employer'], 'is_statutory' => 1, 'is_employer_side' => 1, 'sort_order' => 320],
            ['key' => 'lwf_employer', 'name' => 'Employer LWF', 'type' => 'employer_contribution', 'amount' => $lwf['employer'], 'is_statutory' => 1, 'is_employer_side' => 1, 'sort_order' => 330],
            ['key' => 'gratuity_provision', 'name' => 'Gratuity Provision', 'type' => 'employer_contribution', 'amount' => $gratuity, 'is_statutory' => 1, 'is_employer_side' => 1, 'sort_order' => 340],
            ['key' => 'statutory_bonus_provision', 'name' => 'Statutory Bonus Provision', 'type' => 'employer_contribution', 'amount' => $statutoryBonus['employer_provision'], 'is_statutory' => 1, 'is_employer_side' => 1, 'sort_order' => 350],
        ];
        if (!empty($inputSummary['components'])) {
            $components = array_merge($components, $inputSummary['components']);
        }

        return [
            'working_days' => $workingDays,
            'payable_days' => $payableDays,
            'monthly_gross' => $monthlyGross,
            'earned_gross' => $earnedGross,
            'gross_earnings_total' => $grossEarningsTotal,
            'employee_pf' => $pf['employee'],
            'employer_pf' => $pf['employer'],
            'employee_esi' => $esi['employee'],
            'employer_esi' => $esi['employer'],
            'professional_tax' => $pt,
            'tds' => $tds,
            'lop_deduction' => $lopDeduction,
            'late_deduction' => $lateDeduction,
            'overtime_amount' => $overtimeAmount,
            'bonus_total' => $this->money($bonus + $unusedClReward + (float) $inputSummary['bonus_total']),
            'payroll_input_earnings_total' => $this->money($inputSummary['earnings_total']),
            'payroll_input_deductions_total' => $this->money($inputSummary['deductions_total']),
            'employee_deductions_total' => $this->money($employeeDeductions),
            'employer_contribution_total' => $this->money($employerContributions),
            'employer_contributions_total' => $this->money($employerContributions),
            'net_payable' => $net,
            'components' => $components,
            'calculation' => [
                'month' => $monthStart,
                'working_days' => $workingDays,
                'lop_rate_days' => $rateDays,
                'payable_days' => $payableDays,
                'present_days' => (float) ($employee['present_days'] ?? 0),
                'paid_leave_days' => (float) ($employee['paid_leave_days'] ?? 0),
                'unpaid_leave_days' => (float) ($employee['unpaid_leave_days'] ?? 0),
                'week_off_days' => (float) ($employee['week_off_days'] ?? 0),
                'holiday_days' => (float) ($employee['holiday_days'] ?? 0),
                'late_days' => $lateDays,
                'absent_days' => $absentDays,
                'half_days' => $halfDays,
                'lop_days' => $lopDays,
                'total_work_minutes' => (int) ($employee['total_work_minutes'] ?? 0),
                'total_late_minutes' => (int) ($employee['total_late_minutes'] ?? 0),
                'total_early_leave_minutes' => (int) ($employee['total_early_leave_minutes'] ?? 0),
                'approved_overtime_minutes' => $approvedOvertimeMinutes,
                'full_day_overtime_days' => $fullDayOvertimeDays,
                'weighted_overtime_minutes' => $weightedOvertimeMinutes,
                'weighted_full_day_overtime_days' => $weightedFullDayOvertimeDays,
                'overtime_minutes' => $overtimeMinutes,
                'joining_date' => $joiningDate !== '' ? $joiningDate : null,
                'exit_date' => $exitDate !== '' ? $exitDate : null,
                'employment_start' => $employmentStart,
                'employment_end' => $employmentEnd,
                'eligible_calendar_days' => $eligibleCalendarDays,
                'month_calendar_days' => $monthCalendarDays,
                'proration_factor' => round($prorationFactor, 6),
                'prorated_gross_before_attendance' => $earnedGross,
                'raw_net_payable' => $rawNet,
                'net_floor_applied' => $rawNet < 0,
                'statutory_config' => $statutory,
                'component_config' => $componentConfig,
                'payroll_inputs' => $inputSummary['snapshot'],
                'payroll_input_earnings_total' => $this->money($inputSummary['earnings_total']),
                'payroll_input_deductions_total' => $this->money($inputSummary['deductions_total']),
            ],
        ];
    }

    /**
     * Older salary rows store PF/ESI/PT as 1 or 0. Calculation writes rates
     * into those sections, so a number has to become an array first.
     */
    private function normalizeStatutoryConfig(array $statutory): array
    {
        $sections = array(
            'pf', 'esi', 'vpf', 'professional_tax', 'tds', 'lwf', 'gratuity',
            'statutory_bonus', 'reimbursement', 'leave_encashment', 'unused_cl_reward',
            'loan_advance', 'insurance', 'canteen_transport',
        );
        foreach ($sections as $section) {
            $statutory[$section] = $this->asStatutorySection($statutory[$section] ?? null);
        }
        return $statutory;
    }

    private function asStatutorySection($value): array
    {
        if (is_array($value)) {
            return $value;
        }
        if ($value === null || $value === '' || $value === false || $value === 0 || $value === '0') {
            return array();
        }
        return array('enabled' => 1);
    }

    private function overlayStatutorySources(array &$employee, array &$statutory, string $monthStart): void
    {
        $statutory = $this->normalizeStatutoryConfig($statutory);
        $brandId = (string) ($employee['brand_id'] ?? '');
        $userId = (int) ($employee['id'] ?? ($employee['user_id'] ?? 0));
        if ($brandId === '' || $userId <= 0) {
            return;
        }
        $settings = $this->payrollTable('statutory_settings');
        $company = $this->fetchOne(
            "SELECT * FROM {$settings} WHERE brand_id = ? AND status = 'active' AND effective_from <= ? AND (effective_to IS NULL OR effective_to >= ?) ORDER BY effective_from DESC, id DESC LIMIT 1",
            [$brandId, $monthStart, $monthStart]
        );
        if ($company) {
            $statutory['pf']['employee_rate'] = $company['pf_employee_percent'];
            $statutory['pf']['employer_rate'] = $company['pf_employer_percent'];
            $statutory['pf']['ceiling_amount'] = $company['pf_ceiling_amount'];
            $statutory['pf']['ceiling_enabled'] = !empty($company['pf_ceiling_enabled']);
            $statutory['esi']['employee_rate'] = $company['esi_employee_percent'];
            $statutory['esi']['employer_rate'] = $company['esi_employer_percent'];
            $statutory['esi']['wage_limit'] = $company['esi_wage_limit'];
            $statutory['rate_source'] = 'company';
            if (empty($company['pf_enabled'])) {
                $employee['pf_enabled'] = 0;
            }
            if (empty($company['esi_enabled'])) {
                $employee['esi_enabled'] = 0;
            }
            if (empty($company['professional_tax_enabled'])) {
                $employee['professional_tax_enabled'] = 0;
            }
            if (empty($company['tds_enabled'])) {
                $employee['tds_enabled'] = 0;
            }
        }
        $profile = $this->fetchOne(
            "SELECT * FROM hrms_employee_statutory_profiles WHERE brand_id = ? AND user_id = ? AND status IN ('ready','active') AND (effective_from IS NULL OR effective_from <= ?) AND (effective_to IS NULL OR effective_to >= ?) ORDER BY id DESC LIMIT 1",
            [$brandId, $userId, $monthStart, $monthStart]
        );
        if (!$profile) {
            return;
        }
        if ($profile['pf_applicable'] !== null) {
            $employee['pf_enabled'] = !empty($profile['pf_applicable']) ? 1 : 0;
        }
        if ($profile['esi_applicable'] !== null) {
            $employee['esi_enabled'] = !empty($profile['esi_applicable']) ? 1 : 0;
        }
        if ($profile['pt_applicable'] !== null) {
            $employee['professional_tax_enabled'] = !empty($profile['pt_applicable']) ? 1 : 0;
        }
        $statutory['pf']['uan'] = (string) ($profile['uan'] ?? ($statutory['pf']['uan'] ?? ''));
        $statutory['pf']['member_id'] = (string) ($profile['pf_member_id'] ?? '');
        $statutory['pf']['eps_eligible'] = !empty($profile['eps_eligible']);
        $statutory['esi']['esi_number'] = (string) ($profile['esi_number'] ?? ($statutory['esi']['esi_number'] ?? ''));
        $statutory['tds']['pan'] = (string) ($profile['pan'] ?? ($statutory['tds']['pan'] ?? ''));
        if (!empty($profile['tax_regime'])) {
            $statutory['tds']['tax_regime'] = (string) $profile['tax_regime'];
        }
        $statutory['lwf']['enabled'] = !empty($profile['lwf_applicable']);
        $statutory['gratuity']['enabled'] = !empty($profile['gratuity_applicable']);
        $statutory['statutory_bonus']['enabled'] = !empty($profile['statutory_bonus_applicable']);
        $statutory['vpf']['enabled'] = !empty($profile['vpf_applicable']) && !empty($employee['pf_enabled']);
        if (!empty($profile['work_state'])) {
            $statutory['professional_tax']['state'] = (string) $profile['work_state'];
            $statutory['lwf']['state'] = (string) $profile['work_state'];
        }
    }

    public function listEmployeeSalaryStructures($brandId, int $userId): array
    {
        $table = $this->payrollTable('salary_structures');
        $rows = $this->fetchAll(
            "SELECT id, structure_name, monthly_ctc, monthly_gross, basic_amount, hra_amount, allowance_amount,
                    other_earnings_amount, status, effective_from, effective_to,
                    pf_enabled, esi_enabled, professional_tax_enabled, tds_enabled, overtime_enabled, bonus_enabled,
                    payroll_bank_account_id, payroll_payment_mode, salary_template_id,
                    statutory_config_json, component_config_json
             FROM {$table} WHERE brand_id = ? AND user_id = ? ORDER BY effective_from DESC, id DESC LIMIT 20",
            [$brandId, $userId]
        );
        foreach ($rows as &$row) {
            $components = json_decode((string) ($row['component_config_json'] ?? ''), true);
            $statutory = json_decode((string) ($row['statutory_config_json'] ?? ''), true);
            $earnings = is_array($components['earnings'] ?? null) ? $components['earnings'] : array();
            $deductions = is_array($components['deductions'] ?? null) ? $components['deductions'] : array();
            $row['component_config'] = is_array($components) ? $components : array();
            $row['statutory_config'] = is_array($statutory) ? $statutory : array();
            $row['da_amount'] = (float) ($earnings['da_amount'] ?? 0);
            $row['conveyance_amount'] = (float) ($earnings['conveyance_amount'] ?? 0);
            $row['medical_amount'] = (float) ($earnings['medical_amount'] ?? 0);
            $row['special_allowance_amount'] = (float) ($earnings['special_allowance_amount'] ?? 0);
            $row['shift_allowance_amount'] = (float) ($earnings['shift_allowance_amount'] ?? 0);
            $row['other_allowance_amount'] = (float) ($earnings['other_allowance_amount'] ?? 0);
            $row['fixed_incentive_amount'] = (float) ($earnings['fixed_incentive_amount'] ?? 0);
            $row['other_earnings_detail'] = (float) ($earnings['other_earnings_amount'] ?? 0);
            $row['loan_advance_amount'] = (float) ($deductions['loan_advance_amount'] ?? 0);
            $row['insurance_amount'] = (float) ($deductions['insurance_amount'] ?? 0);
            $row['canteen_transport_amount'] = (float) ($deductions['canteen_transport_amount'] ?? 0);
            $row['other_deduction_amount'] = (float) ($deductions['other_deduction_amount'] ?? 0);
            $row['vpf_enabled'] = !empty($statutory['vpf']['enabled']) ? 1 : 0;
            $row['vpf_monthly_amount'] = (float) ($statutory['vpf']['monthly_amount'] ?? 0);
            $row['lwf_enabled'] = !empty($statutory['lwf']['enabled']) ? 1 : 0;
            $row['gratuity_enabled'] = !empty($statutory['gratuity']['enabled']) ? 1 : 0;
            $row['tds_monthly_amount'] = (float) ($statutory['tds']['monthly_amount'] ?? 0);
            $row['professional_tax_amount'] = (float) ($statutory['professional_tax']['monthly_amount'] ?? 0);
        }
        unset($row);
        return $rows;
    }

    /**
     * Lightweight templates for Employee Setup salary assignment.
     */
    public function listSalaryTemplatesForSetup($brandId): array
    {
        $templatesTable = $this->payrollTable('salary_templates');
        $componentsTable = $this->payrollTable('template_components');
        $templates = $this->fetchAll(
            "SELECT id, template_name, template_code, monthly_gross, status
             FROM {$templatesTable}
             WHERE brand_id = ? AND status = 'active'
             ORDER BY template_name ASC, id ASC
             LIMIT 100",
            [$brandId]
        );
        if (empty($templates)) {
            return array();
        }
        $components = $this->fetchAll(
            "SELECT salary_template_id, component_key, amount, calculation_type, percentage_value
             FROM {$componentsTable}
             WHERE brand_id = ? AND status = 'active'
             ORDER BY salary_template_id ASC, sort_order ASC, id ASC",
            [$brandId]
        );
        $byTemplate = array();
        foreach ($components as $component) {
            $tid = (int) ($component['salary_template_id'] ?? 0);
            if ($tid > 0) {
                $byTemplate[$tid][] = $component;
            }
        }
        foreach ($templates as &$template) {
            $tid = (int) ($template['id'] ?? 0);
            $gross = (float) ($template['monthly_gross'] ?? 0);
            $map = array(
                'basic_amount' => 0.0,
                'hra_amount' => 0.0,
                'da_amount' => 0.0,
                'conveyance_amount' => 0.0,
                'medical_amount' => 0.0,
                'special_allowance_amount' => 0.0,
            );
            foreach ($byTemplate[$tid] ?? array() as $component) {
                $key = strtolower((string) ($component['component_key'] ?? ''));
                $amount = (float) ($component['amount'] ?? 0);
                if (($component['calculation_type'] ?? '') === 'percentage' && $gross > 0) {
                    $amount = round($gross * ((float) ($component['percentage_value'] ?? 0) / 100), 2);
                }
                if ($key === 'basic' || $key === 'basic_salary' || $key === 'basic_amount') {
                    $map['basic_amount'] = $amount;
                } elseif ($key === 'hra' || $key === 'hra_amount') {
                    $map['hra_amount'] = $amount;
                } elseif ($key === 'da' || $key === 'da_amount' || $key === 'dearness_allowance') {
                    $map['da_amount'] = $amount;
                } elseif ($key === 'conveyance' || $key === 'conveyance_amount' || $key === 'transport_allowance') {
                    $map['conveyance_amount'] = $amount;
                } elseif ($key === 'medical' || $key === 'medical_amount' || $key === 'medical_allowance') {
                    $map['medical_amount'] = $amount;
                } elseif ($key === 'special_allowance' || $key === 'special_allowance_amount') {
                    $map['special_allowance_amount'] = $amount;
                }
            }
            if ($map['basic_amount'] <= 0 && $gross > 0) {
                $map['basic_amount'] = round($gross * 0.5, 2);
            }
            if ($map['hra_amount'] <= 0 && $gross > 0) {
                $map['hra_amount'] = round($gross * 0.2, 2);
            }
            $template['monthly_ctc'] = $gross;
            $template['basic_amount'] = $map['basic_amount'];
            $template['hra_amount'] = $map['hra_amount'];
            $template['da_amount'] = $map['da_amount'];
            $template['conveyance_amount'] = $map['conveyance_amount'];
            $template['medical_amount'] = $map['medical_amount'];
            $template['special_allowance_amount'] = $map['special_allowance_amount'];
        }
        unset($template);
        return $templates;
    }

    public function listEmployeePayrollHistory($brandId, int $userId): array
    {
        $items = $this->payrollTable('payroll_items');
        $runs = $this->payrollTable('payroll_runs');
        $slips = $this->payrollTable('payslips');
        return $this->fetchAll(
            "SELECT r.payroll_month, r.status AS run_status, i.gross_earnings, i.employee_deduction_total, i.net_payable, p.id AS payslip_id, p.status AS payslip_status
             FROM {$items} i
             INNER JOIN {$runs} r ON r.id = i.payroll_run_id AND r.brand_id = i.brand_id
             LEFT JOIN {$slips} p ON p.payroll_run_item_id = i.id
             WHERE i.brand_id = ? AND i.user_id = ?
             ORDER BY r.payroll_month DESC, i.id DESC
             LIMIT 24",
            [$brandId, $userId]
        );
    }

    private function calculatePf(array $employee, array $statutory, float $basic, float $allowance = 0.0): array
    {
        if (empty($employee['pf_enabled'])) {
            return ['employee' => 0.0, 'employer' => 0.0];
        }

        $config = $this->asStatutorySection($statutory['pf'] ?? null);
        $employeeRate = (float) ($config['employee_rate'] ?? 12);
        $employerRate = (float) ($config['employer_rate'] ?? 12);
        $ceilingEnabled = !empty($config['ceiling_enabled']);
        $ceiling = (float) ($config['ceiling_amount'] ?? 15000);
        $baseType = (string) ($config['base'] ?? 'basic_da');
        $base = $basic;

        if ($baseType === 'basic_da') {
            $base = $basic + $this->money($statutory['salary_da_amount'] ?? 0);
        } elseif ($baseType === 'gross') {
            $base = $basic + $allowance;
        } elseif ($baseType === 'custom') {
            $base = $this->money($config['custom_wage_amount'] ?? $basic);
        }

        $base = $ceilingEnabled ? min($base, $ceiling) : $base;

        return [
            'employee' => $this->money($base * ($employeeRate / 100)),
            'employer' => $this->money($base * ($employerRate / 100)),
        ];
    }

    private function calculateVpf(array $employee, array $statutory, float $basic, float $allowance = 0.0): float
    {
        $vpf = $this->asStatutorySection($statutory['vpf'] ?? null);
        if (empty($employee['pf_enabled']) || empty($vpf['enabled'])) {
            return 0.0;
        }

        $config = $vpf;
        $monthlyAmount = $this->money($config['monthly_amount'] ?? 0);
        if ($monthlyAmount > 0) {
            return $monthlyAmount;
        }

        $rate = (float) ($config['employee_rate'] ?? 0);
        $base = $basic + $allowance;
        return $this->money($base * ($rate / 100));
    }

    private function calculateEsi(array $employee, array $statutory, float $earnedGross): array
    {
        if (empty($employee['esi_enabled'])) {
            return ['employee' => 0.0, 'employer' => 0.0];
        }

        $config = $this->asStatutorySection($statutory['esi'] ?? null);
        $limit = (float) ($config['wage_limit'] ?? 21000);
        if ($limit > 0 && $earnedGross > $limit) {
            return ['employee' => 0.0, 'employer' => 0.0];
        }

        $employeeRate = (float) ($config['employee_rate'] ?? 0.75);
        $employerRate = (float) ($config['employer_rate'] ?? 3.25);

        return [
            'employee' => $this->money($earnedGross * ($employeeRate / 100)),
            'employer' => $this->money($earnedGross * ($employerRate / 100)),
        ];
    }

    private function calculateProfessionalTax(array $employee, array $statutory): float
    {
        if (empty($employee['professional_tax_enabled'])) {
            return 0.0;
        }

        $config = $this->asStatutorySection($statutory['professional_tax'] ?? null);
        return $this->money($config['monthly_amount'] ?? 200);
    }

    private function calculateLwf(array $statutory): array
    {
        $config = $this->asStatutorySection($statutory['lwf'] ?? null);
        if (empty($config['enabled'])) {
            return ['employee' => 0.0, 'employer' => 0.0];
        }

        return [
            'employee' => $this->money($config['employee_amount'] ?? 0),
            'employer' => $this->money($config['employer_amount'] ?? 0),
        ];
    }

    private function calculateTds(array $employee, array $statutory): float
    {
        if (empty($employee['tds_enabled'])) {
            return 0.0;
        }

        $config = $this->asStatutorySection($statutory['tds'] ?? null);
        return $this->money($config['monthly_amount'] ?? 0);
    }

    private function calculateGratuity(array $statutory, float $basic): float
    {
        $config = $this->asStatutorySection($statutory['gratuity'] ?? null);
        if (empty($config['enabled'])) {
            return 0.0;
        }

        $rate = (float) ($config['rate'] ?? 4.81);
        return $this->money($basic * ($rate / 100));
    }

    private function calculateStatutoryBonus(array $statutory): array
    {
        $config = $this->asStatutorySection($statutory['statutory_bonus'] ?? null);
        if (empty($config['enabled'])) {
            return ['employee_bonus' => 0.0, 'employer_provision' => 0.0];
        }

        $amount = $this->money($config['monthly_amount'] ?? 0);
        return ['employee_bonus' => $amount, 'employer_provision' => $amount];
    }

    private function insertPayrollRun($brandId, string $monthStart, int $actorUserId): int
    {
        $table = $this->payrollTable('payroll_runs');
        $cycleStart = $monthStart;
        $cycleEnd = date('Y-m-t', strtotime($monthStart));
        $runCode = 'PAY-' . date('Ym', strtotime($monthStart)) . '-' . strtoupper(substr(md5((string) microtime(true)), 0, 6));

        return $this->insertRowFiltered($table, [
            'brand_id' => $brandId,
            'payroll_code' => $runCode,
            'payroll_month' => $monthStart,
            'cycle_start_date' => $cycleStart,
            'cycle_end_date' => $cycleEnd,
            'processing_date' => date('Y-m-d'),
            'salary_date' => date('Y-m-15', strtotime($monthStart)),
            'status' => 'draft',
            'approval_status' => 'not_required',
            'erp_status' => 'not_sent',
            'payment_status' => 'pending',
            'total_employees' => 0,
            'gross_total' => 0,
            'deduction_total' => 0,
            'employer_contribution_total' => 0,
            'bonus_total' => 0,
            'overtime_total' => 0,
            'net_payable_total' => 0,
            'sent_by_user_id' => $actorUserId,
            'updated_by_user_id' => $actorUserId,
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ]);
    }

    private function insertPayrollRunItem($brandId, int $runId, array $employee, array $calc): int
    {
        $table = $this->payrollTable('payroll_items');
        $bank = is_array($employee['payroll_bank_account'] ?? null) ? $employee['payroll_bank_account'] : array();

        return $this->insertRowFiltered($table, [
            'brand_id' => $brandId,
            'payroll_run_id' => $runId,
            'user_id' => (int) $employee['id'],
            'salary_structure_id' => !empty($employee['salary_structure_id']) ? (int) $employee['salary_structure_id'] : null,
            'payroll_bank_account_id' => !empty($bank['id']) ? (int) $bank['id'] : (!empty($employee['payroll_bank_account_id']) ? (int) $employee['payroll_bank_account_id'] : null),
            'payment_mode' => trim((string) ($employee['payroll_payment_mode'] ?? 'bank_transfer')) ?: 'bank_transfer',
            'beneficiary_name' => $this->nullIfEmpty($bank['account_holder_name'] ?? ''),
            'bank_name' => $this->nullIfEmpty($bank['bank_name'] ?? ''),
            'bank_branch_name' => $this->nullIfEmpty($bank['branch_name'] ?? ''),
            'ifsc_code' => $this->nullIfEmpty($bank['ifsc_code'] ?? ''),
            'bank_account_type' => $this->nullIfEmpty($bank['account_type'] ?? ''),
            'account_number_masked' => $this->nullIfEmpty($bank['account_number_masked'] ?? ''),
            'account_number_last4' => $this->nullIfEmpty($bank['account_number_last4'] ?? ''),
            'bank_verification_status' => !empty($bank) ? (trim((string) ($bank['verification_status'] ?? 'pending')) ?: 'pending') : 'missing',
            'bank_snapshot_json' => !empty($bank) ? json_encode(array(
                'account_holder_name' => $bank['account_holder_name'] ?? null,
                'bank_name' => $bank['bank_name'] ?? null,
                'branch_name' => $bank['branch_name'] ?? null,
                'ifsc_code' => $bank['ifsc_code'] ?? null,
                'account_type' => $bank['account_type'] ?? null,
                'account_number_masked' => $bank['account_number_masked'] ?? null,
                'account_number_last4' => $bank['account_number_last4'] ?? null,
                'verification_status' => $bank['verification_status'] ?? null,
            )) : null,
            'employee_code_snapshot' => $employee['employee_code'] ?? null,
            'employee_name_snapshot' => $employee['display_name'] ?? 'Employee',
            'branch_id' => \App\Services\HRMS\Authorization\FactorBranchId::normalize($employee['branch_id'] ?? '') ?: null,
            'department_id' => !empty($employee['department_id']) ? (int) $employee['department_id'] : null,
            'designation_id' => !empty($employee['designation_id']) ? (int) $employee['designation_id'] : null,
            'attendance_month' => $calc['calculation']['month'] ?? date('Y-m-01'),
            'working_days' => $calc['working_days'],
            'present_days' => (float) ($employee['present_days'] ?? 0),
            'absent_days' => (float) ($employee['absent_days'] ?? 0),
            'leave_days' => (float) ($employee['leave_days'] ?? 0),
            'late_days' => (float) ($employee['late_days'] ?? 0),
            'week_off_days' => (float) ($employee['week_off_days'] ?? 0),
            'holiday_days' => (float) ($employee['holiday_days'] ?? 0),
            'half_days' => (float) ($employee['half_days'] ?? 0),
            'payable_days' => $calc['payable_days'],
            'total_late_minutes' => (int) ($employee['total_late_minutes'] ?? 0),
            'total_overtime_minutes' => (int) ($employee['approved_overtime_minutes'] ?? 0),
            'monthly_gross' => $calc['monthly_gross'],
            'basic_amount' => $this->money($employee['basic_amount'] ?? 0),
            'gross_earnings' => $calc['gross_earnings_total'] ?? $calc['earned_gross'],
            'employee_deduction_total' => $calc['employee_deductions_total'],
            'employer_contribution_total' => $calc['employer_contributions_total'] ?? $calc['employer_contribution_total'],
            'bonus_amount' => $calc['bonus_total'],
            'overtime_amount' => $calc['overtime_amount'],
            'net_payable' => $calc['net_payable'],
            'hrms_payable_input' => $calc['net_payable'],
            'employee_pf_amount' => $calc['employee_pf'],
            'employer_pf_amount' => $calc['employer_pf'],
            'employee_esi_amount' => $calc['employee_esi'],
            'employer_esi_amount' => $calc['employer_esi'],
            'professional_tax_amount' => $calc['professional_tax'],
            'tds_amount' => $calc['tds'],
            'lop_deduction' => $calc['lop_deduction'],
            'late_deduction' => $calc['late_deduction'],
            'calculation_json' => json_encode($calc['calculation']),
            'status' => $calc['monthly_gross'] > 0 ? 'calculated' : 'failed',
            'erp_status' => 'not_sent',
            'payment_status' => 'not_started',
            'failure_reason' => $calc['monthly_gross'] > 0 ? null : 'Missing salary structure',
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ]);
    }

    private function insertPayrollComponents($brandId, int $runId, int $itemId, int $userId, array $components): void
    {
        $table = $this->payrollTable('payroll_item_components');
        foreach ($components as $component) {
            if ($this->money($component['amount'] ?? 0) <= 0) {
                continue;
            }
            $this->insertRowFiltered($table, [
                'brand_id' => $brandId,
                'payroll_run_id' => $runId,
                'payroll_run_item_id' => $itemId,
                'user_id' => $userId,
                'component_key' => $component['key'] ?? '',
                'component_name' => $component['name'] ?? '',
                'component_type' => $component['type'] ?? 'earning',
                'amount' => $this->money($component['amount'] ?? 0),
                'is_statutory' => !empty($component['is_statutory']) ? 1 : 0,
                'is_employer_side' => !empty($component['is_employer_side']) ? 1 : 0,
                'sort_order' => !empty($component['sort_order']) ? (int) $component['sort_order'] : 100,
                'calculation_json' => json_encode($component),
                'status' => 'active',
                'created_at' => $this->now(),
                'updated_at' => $this->now(),
            ]);
        }
    }

    private function insertErpExportItem($brandId, int $exportId, int $runId, array $item, string $status, ?string $failureReason): int
    {
        $table = $this->payrollTable('erp_export_items');

        return $this->insertRowFiltered($table, [
            'brand_id' => $brandId,
            'erp_export_id' => $exportId,
            'payroll_run_id' => $runId,
            'payroll_run_item_id' => (int) $item['id'],
            'user_id' => (int) ($item['user_id'] ?? 0),
            'employee_code_snapshot' => $item['employee_code_snapshot'] ?? ($item['employee_code'] ?? null),
            'employee_name_snapshot' => $item['employee_name_snapshot'] ?? ($item['display_name_snapshot'] ?? 'Employee'),
            'net_payable' => $this->money($item['net_payable'] ?? 0),
            'status' => $status,
            'erp_reference_no' => null,
            'error_message' => $failureReason,
            'response_json' => null,
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ]);
    }

    private function clearPayrollRunItems($brandId, int $runId): void
    {
        $componentTable = $this->payrollTable('payroll_item_components');
        $itemsTable = $this->payrollTable('payroll_items');
        if (!$this->executeStatement("DELETE FROM {$componentTable} WHERE brand_id = ? AND payroll_run_id = ?", [$brandId, $runId])) {
            throw new RuntimeException('Unable to clear payroll components.');
        }
        if (!$this->executeStatement("DELETE FROM {$itemsTable} WHERE brand_id = ? AND payroll_run_id = ?", [$brandId, $runId])) {
            throw new RuntimeException('Unable to clear payroll items.');
        }
    }

    private function updatePayrollRun($brandId, int $runId, array $data): bool
    {
        $table = $this->payrollTable('payroll_runs');
        return $this->updateRowsFiltered($table, $data, ['brand_id' => $brandId, 'id' => $runId]);
    }

    private function assertRunBelongsToBrand($brandId, int $runId): array
    {
        $run = $this->getPayrollRunById($brandId, $runId);
        if (!$run) {
            throw new RuntimeException('Payroll run not found.');
        }
        return $run;
    }

    private function payrollRecordStats($brandId): array
    {
        $runsTable = $this->payrollTable('payroll_runs');
        $payslipTable = $this->payrollTable('payslips');
        $runs = $this->fetchOne("SELECT COUNT(*) AS total, COALESCE(SUM(net_payable_total),0) AS net_total FROM {$runsTable} WHERE brand_id = ?", [$brandId]);
        $paid = $this->fetchOne("SELECT COUNT(*) AS total FROM {$runsTable} WHERE brand_id = ? AND payment_status IN ('paid','partially_paid')", [$brandId]);
        $payslips = $this->fetchOne("SELECT COUNT(*) AS total FROM {$payslipTable} WHERE brand_id = ?", [$brandId]);
        $failed = $this->fetchOne("SELECT COUNT(*) AS total FROM {$runsTable} WHERE brand_id = ? AND (payment_status = 'failed' OR erp_status = 'failed')", [$brandId]);

        return [
            'runs' => (int) ($runs['total'] ?? 0),
            'paid_runs' => (int) ($paid['total'] ?? 0),
            'payslips' => (int) ($payslips['total'] ?? 0),
            'net_total' => (float) ($runs['net_total'] ?? 0),
            'failed_runs' => (int) ($failed['total'] ?? 0),
        ];
    }

    private function payrollSteps(array $run = [], bool $financeEnabled = false): array
    {
        $status = strtolower(trim((string) ($run['status'] ?? 'not_started')));
        $paymentStatus = strtolower(trim((string) ($run['payment_status'] ?? 'pending')));
        $erpStatus = strtolower(trim((string) ($run['erp_status'] ?? 'not_sent')));

        if ($paymentStatus === 'paid') {
            $status = 'paid';
        } elseif ($paymentStatus === 'partially_paid') {
            $status = 'partially_paid';
        }

        if ($financeEnabled) {
            $labels = [
                ['key' => 'validate', 'label' => 'Validate', 'icon' => 'shield-check'],
                ['key' => 'draft', 'label' => 'Calculate Draft', 'icon' => 'calculator'],
                ['key' => 'approve', 'label' => 'Submit / Approve', 'icon' => 'badge-check'],
                ['key' => 'review', 'label' => 'Review & Lock', 'icon' => 'clipboard-check'],
                ['key' => 'finance', 'label' => 'Finance Payment', 'icon' => 'send'],
                ['key' => 'payslip', 'label' => 'Payslips', 'icon' => 'file-badge-2'],
            ];

            $currentIndex = 0;
            if (in_array($status, ['draft', 'calculated', 'reopened'], true)) {
                $currentIndex = 1;
            } elseif (in_array($status, ['pending_approval'], true)) {
                $currentIndex = 2;
            } elseif ($status === 'approved') {
                $currentIndex = 2;
            } elseif ($status === 'locked') {
                $currentIndex = 3;
            } elseif (in_array($status, ['sent_to_erp', 'erp_processing', 'erp_confirmed'], true)
                || in_array($erpStatus, ['sent', 'processing', 'accepted'], true)) {
                $currentIndex = 4;
            } elseif (in_array($status, ['paid', 'partially_paid'], true)) {
                $currentIndex = 5;
            }
        } else {
            $labels = [
                ['key' => 'validate', 'label' => 'Validate', 'icon' => 'shield-check'],
                ['key' => 'draft', 'label' => 'Calculate Draft', 'icon' => 'calculator'],
                ['key' => 'finalize', 'label' => 'Finalize', 'icon' => 'lock'],
                ['key' => 'payment', 'label' => 'Payment Done', 'icon' => 'badge-check'],
                ['key' => 'payslip', 'label' => 'Payslips', 'icon' => 'file-badge-2'],
            ];

            $currentIndex = 0;
            if (in_array($status, ['draft', 'calculated', 'approved', 'reopened', 'pending_approval'], true)) {
                $currentIndex = 1;
            } elseif ($status === 'locked') {
                $currentIndex = 2;
            } elseif (in_array($status, ['paid', 'partially_paid'], true)) {
                $currentIndex = 4;
            }
        }

        foreach ($labels as $i => &$step) {
            $step['state'] = $i < $currentIndex ? 'done' : 'pending';
            if ($i === $currentIndex) {
                $step['state'] = 'active';
            }
        }
        unset($step);

        return $labels;
    }

    private function averageGross(array $structures): float
    {
        if (empty($structures)) {
            return 0.0;
        }
        $total = 0.0;
        foreach ($structures as $row) {
            $total += (float) ($row['monthly_gross'] ?? 0);
        }
        return $this->money($total / max(1, count($structures)));
    }

    private function insertRowFiltered(string $table, array $data): int
    {
        return $this->insertRow($table, $this->filterTableData($table, $data));
    }

    private function updateRowsFiltered(string $table, array $data, array $where): bool
    {
        return $this->updateRows($table, $this->filterTableData($table, $data), $where);
    }

    private function filterTableData(string $table, array $data): array
    {
        $columns = $this->tableColumns($table);
        $filtered = [];
        foreach ($data as $key => $value) {
            if (isset($columns[$key])) {
                $filtered[$key] = $value;
            }
        }
        return $filtered;
    }

    private function tableColumns(string $table): array
    {
        if (isset($this->columnCache[$table])) {
            return $this->columnCache[$table];
        }

        $result = $this->db->query("SHOW COLUMNS FROM {$table}");
        $columns = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $columns[$row['Field']] = true;
            }
            $result->free();
        }
        $this->columnCache[$table] = $columns;
        return $columns;
    }

    private function columnExists(string $table, string $column): bool
    {
        $columns = $this->tableColumns($table);
        return isset($columns[$column]);
    }

    private function addPayrollAudit($brandId, int $runId, string $actionKey, string $label, array $oldData, array $newData, int $actorUserId): int
    {
        $table = $this->payrollTable('audit_logs');

        return $this->insertRowFiltered($table, [
            'brand_id' => $brandId,
            'payroll_run_id' => $runId > 0 ? $runId : null,
            'action_type' => $actionKey,
            'action_key' => $actionKey,
            'message' => $label,
            'action_label' => $label,
            'old_data_json' => !empty($oldData) ? json_encode($oldData) : null,
            'new_data_json' => !empty($newData) ? json_encode($newData) : null,
            'changed_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'actor_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'created_at' => $this->now(),
        ]);
    }

    private function payslipUserIdSet(array $onlyUserIds): array
    {
        $set = array();
        foreach ($onlyUserIds as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $set[$id] = true;
            }
        }
        return $set;
    }

    private function payslipIsDraft(array $run): bool
    {
        if (empty($run)) {
            return true;
        }
        $status = strtolower(trim((string) ($run['status'] ?? '')));
        return in_array($status, array('', 'draft', 'calculated', 'prepared'), true);
    }

    private function payslipPreferenceTableReady(): bool
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_payroll_payslip_preferences'"
        );
        return (int) ($row['total'] ?? 0) > 0;
    }

    private function resolvePayslipTemplateKey($brandId, array $run): string
    {
        $renderer = new \App\Services\HRMS\Payroll\PayslipTemplateRenderer();
        $runsTable = $this->payrollTable('payroll_runs');
        if (!empty($run) && $this->columnExists($runsTable, 'payslip_template_key')) {
            $key = $renderer->normalizeKey($run['payslip_template_key'] ?? '');
            $raw = strtolower(trim((string) ($run['payslip_template_key'] ?? '')));
            if ($raw !== '' && $key === $raw) {
                return $key;
            }
        }
        if ($this->payslipPreferenceTableReady()) {
            $row = $this->fetchOne(
                "SELECT template_key FROM hrms_payroll_payslip_preferences WHERE brand_id = ? LIMIT 1",
                array($brandId)
            );
            if (!empty($row['template_key'])) {
                return $renderer->normalizeKey($row['template_key']);
            }
        }
        return 'classic';
    }

    private function rememberRunPayslipTemplate($brandId, int $runId, string $template, int $actorUserId): void
    {
        $runsTable = $this->payrollTable('payroll_runs');
        if ($runId <= 0 || !$this->columnExists($runsTable, 'payslip_template_key')) {
            return;
        }
        $this->updateRowsFiltered($runsTable, array(
            'payslip_template_key' => $template,
            'updated_at' => $this->now(),
            'updated_by_user_id' => $actorUserId,
        ), array('id' => $runId, 'brand_id' => $brandId));
    }

    private function payslipSharedChrome($brandId, int $actorUserId): array
    {
        static $cache = array();
        $key = (string) $brandId . ':' . $actorUserId;
        if (isset($cache[$key])) {
            return $cache[$key];
        }
        $company = $this->payslipCompanyBlock($brandId, $actorUserId);
        $logoFile = $this->payslipLogoAbsolute($brandId, $actorUserId);
        $name = trim((string) ($company['name'] ?? ''));
        $cache[$key] = array(
            'name' => $name !== '' ? $name : (string) $brandId,
            'logo_data_uri' => $this->payslipLogoDataUri($logoFile),
        );
        return $cache[$key];
    }

    private function payslipCompanyBlock($brandId, int $actorUserId): array
    {
        $name = '';
        try {
            $client = new \App\Services\HRMS\Authorization\FactorApiV1Client();
            $payload = $client->brands($actorUserId);
            $wanted = strtoupper(trim((string) $brandId));
            foreach ((array) ($payload['brands'] ?? array()) as $brand) {
                if (!is_array($brand)) {
                    continue;
                }
                if (strtoupper(trim((string) ($brand['brand_id'] ?? ''))) === $wanted) {
                    $name = trim((string) ($brand['brand_name'] ?? ''));
                    break;
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Payslip company lookup failed. ' . get_class($e));
        }
        if ($name === '' || strcasecmp($name, (string) $brandId) === 0) {
            try {
                $brandRow = $this->fetchOne(
                    'SELECT name FROM ' . $this->tableName('brands') . ' WHERE brand_id = ? LIMIT 1',
                    array($brandId)
                );
                $localName = trim((string) ($brandRow['name'] ?? ''));
                if ($localName !== '' && strcasecmp($localName, (string) $brandId) !== 0) {
                    $name = $localName;
                }
            } catch (\Throwable $e) {
                log_message('error', 'Payslip local company name lookup failed. ' . get_class($e));
            }
        }
        return array(
            'name' => $name,
            'address' => '',
            'logo' => '',
            'missing' => array(
                'address' => 'Factor brands payload does not include a company address.',
                'logo' => 'Factor brands payload does not include a logo URL.',
                'name' => $name === '' ? 'Factor brands payload did not return a display name for this brand.' : '',
            ),
        );
    }

    private function payslipContract($brandId, array $run, array $item, array $components, int $actorUserId, bool $draft): array
    {
        $earnings = array();
        $deductions = array();
        $employer = array();
        foreach ($components as $component) {
            $amount = round((float) ($component['amount'] ?? 0), 2);
            if ($amount == 0.0) {
                continue;
            }
            $type = strtolower(trim((string) ($component['component_type'] ?? $component['type'] ?? 'earning')));
            $detail = $this->jsonDecode($component['calculation_json'] ?? null);
            $rate = null;
            foreach (array('monthly_rate', 'rate', 'full_amount', 'original_amount') as $rateKey) {
                if (isset($detail[$rateKey]) && $detail[$rateKey] !== '') {
                    $rate = (float) $detail[$rateKey];
                    break;
                }
            }
            $row = array(
                'name' => (string) ($component['component_name'] ?? $component['name'] ?? 'Component'),
                'rate' => $rate,
                'amount' => $amount,
            );
            if ($type === 'deduction') {
                $deductions[] = $row;
            } elseif ($type === 'employer_contribution') {
                $employer[] = $row;
            } else {
                $earnings[] = $row;
            }
        }
        $chrome = $this->payslipSharedChrome($brandId, $actorUserId);
        $name = $chrome['name'];
        $calc = $this->jsonDecode($item['calculation_json'] ?? null);
        $statutory = is_array($calc['statutory_config'] ?? null) ? $calc['statutory_config'] : array();
        $pf = is_array($statutory['pf'] ?? null) ? $statutory['pf'] : array();
        $esi = is_array($statutory['esi'] ?? null) ? $statutory['esi'] : array();
        $pt = is_array($statutory['professional_tax'] ?? null) ? $statutory['professional_tax'] : array();
        $lwf = is_array($statutory['lwf'] ?? null) ? $statutory['lwf'] : array();
        $masked = trim((string) ($item['account_number_masked'] ?? ''));
        if ($masked === '' && trim((string) ($item['account_number_last4'] ?? '')) !== '') {
            $masked = 'XXXXXX' . substr((string) $item['account_number_last4'], -4);
        }
        $mode = trim((string) ($item['payment_mode'] ?? ''));
        $mode = $mode !== '' ? ucwords(str_replace('_', ' ', $mode)) : '';
        $start = (string) ($run['cycle_start_date'] ?? $run['payroll_month'] ?? '');
        $end = (string) ($run['cycle_end_date'] ?? '');
        if ($end === '' && $start !== '') {
            $end = date('Y-m-t', strtotime($start));
        }
        $period = ($start !== '' && strtotime($start))
            ? strtoupper(date('j-M-Y', strtotime($start)) . ' TO ' . date('j-M-Y', strtotime($end)))
            : $this->monthLabel($run['payroll_month'] ?? '');
        $doj = trim((string) ($item['joining_date'] ?? ($calc['joining_date'] ?? '')));
        if ($doj !== '' && strtotime($doj)) {
            $doj = date('d-M-Y', strtotime($doj));
        }
        return array(
            'sample' => false,
            'draft' => $draft,
            'company_name' => $name,
            'company_address' => '',
            'period_label' => $period,
            'run_code' => (string) ($run['run_code'] ?? $run['payroll_code'] ?? ''),
            'employee_name' => (string) ($item['display_name_snapshot'] ?? $item['employee_name_snapshot'] ?? 'Employee'),
            'employee_code' => (string) ($item['employee_code'] ?? $item['employee_code_snapshot'] ?? ''),
            'department' => (string) ($item['department_name'] ?? ''),
            'designation' => (string) ($item['designation_name'] ?? ''),
            'branch' => (string) ($item['branch_name'] ?? ''),
            'pf_number' => (string) ($pf['member_id'] ?? ''),
            'uan' => (string) ($pf['uan'] ?? ''),
            'esi_number' => (string) ($esi['esi_number'] ?? ''),
            'doj' => $doj,
            'employment_type' => (string) ($item['employment_type'] ?? $item['employee_type'] ?? ''),
            'account_masked' => $masked,
            'payment_mode' => $mode,
            'state' => (string) ($pt['state'] ?? $lwf['state'] ?? ''),
            'town' => (string) ($item['branch_name'] ?? ''),
            'helpdesk_phone' => '',
            'helpdesk_email' => '',
            'helpdesk_hours' => '',
            'working_days' => (string) ($item['working_days'] ?? ''),
            'payable_days' => (string) ($item['payable_days'] ?? ''),
            'present_days' => (string) ($item['present_days'] ?? ''),
            'absent_days' => (string) ($item['absent_days'] ?? ''),
            'lop_days' => (string) ($item['lop_days'] ?? ''),
            'overtime_minutes' => (string) ($item['total_overtime_minutes'] ?? $item['overtime_minutes'] ?? ''),
            'earnings' => $earnings,
            'deductions' => $deductions,
            'employer' => $employer,
            'gross' => (float) ($item['earned_gross'] ?? $item['gross_earnings'] ?? 0),
            'deduction_total' => (float) ($item['employee_deductions_total'] ?? $item['employee_deduction_total'] ?? 0),
            'net' => (float) ($item['net_payable'] ?? 0),
            'payment_reference' => (string) ($item['erp_reference_no'] ?? ''),
            'payment_status' => trim((string) ($item['payment_status'] ?? '')) !== '' ? ucwords(str_replace('_', ' ', (string) $item['payment_status'])) : '',
            'bank_name' => (string) ($item['bank_name'] ?? ''),
            'short_period' => ($start !== '' && strtotime($start)) ? strtoupper(date('M Y', strtotime($start))) : '',
            'month_name' => ($start !== '' && strtotime($start)) ? date('F', strtotime($start)) : '',
            'year_label' => ($start !== '' && strtotime($start)) ? date('Y', strtotime($start)) : '',
            'logo_src' => '',
            'logo_data_uri' => $chrome['logo_data_uri'],
        );
    }

    public function renderPayslipPrintDocument($brandId, int $payslipId, bool $promptPrint): string
    {
        $detail = $this->getPayslipDetail($brandId, $payslipId);
        $payslip = is_array($detail['payslip'] ?? null) ? $detail['payslip'] : array();
        $run = is_array($detail['run'] ?? null) ? $detail['run'] : array();
        $item = is_array($detail['item'] ?? null) ? $detail['item'] : array();
        $components = is_array($detail['components'] ?? null) ? $detail['components'] : array();
        $contract = $this->payslipDownloadContract($brandId, $payslip, $run, $item, $components, 0);
        if ($contract === null) {
            throw new RuntimeException('Payslip data is unavailable.');
        }
        $title = trim((string) ($payslip['payslip_number'] ?? 'Payslip'));
        return (new \App\Services\HRMS\Payroll\PayslipBrowserDocument())->page($contract, $title !== '' ? $title : 'Payslip', $promptPrint);
    }

    private function payslipDownloadContract($brandId, array $payslip, array $run, array $item, array $components, int $actorUserId): ?array
    {
        $raw = (string) ($payslip['html_snapshot'] ?? '');
        $marker = '<!--payslip-print:1-->';
        if (strpos($raw, $marker) === 0) {
            $decoded = json_decode(substr($raw, strlen($marker)), true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        if (empty($run) || empty($item)) {
            return null;
        }
        $template = strtolower(trim((string) ($payslip['template_key'] ?? '')));
        if (!in_array($template, array('template1', 'template2', 'template3', 'template4'), true)) {
            $template = 'template1';
        }
        $contract = $this->payslipContract($brandId, $run, $item, $components, $actorUserId, false);
        $contract['template'] = $template;
        $contract['logo_data_uri'] = $this->payslipLogoDataUri((string) ($contract['logo_src'] ?? ''));
        $contract['logo_src'] = '';
        return $contract;
    }

    private function payslipLogoDataUri(string $absolute): string
    {
        if ($absolute === '' || !is_file($absolute)) {
            return '';
        }
        $size = @filesize($absolute);
        if ($size === false || $size <= 0 || $size > 400000) {
            return '';
        }
        $raw = @file_get_contents($absolute);
        if ($raw === false || $raw === '') {
            return '';
        }
        $ext = strtolower(pathinfo($absolute, PATHINFO_EXTENSION));
        $mime = 'image/png';
        if ($ext === 'jpg' || $ext === 'jpeg') {
            $mime = 'image/jpeg';
        } elseif ($ext === 'gif') {
            $mime = 'image/gif';
        } elseif ($ext === 'svg') {
            $mime = 'image/svg+xml';
        } elseif ($ext === 'webp') {
            $mime = 'image/webp';
        }
        return 'data:' . $mime . ';base64,' . base64_encode($raw);
    }

    private function payslipLogoAbsolute($brandId, int $actorUserId): string
    {
        $candidates = array();
        try {
            $db = \Config\HRMS_Database::ci();
            if ($actorUserId > 0 && $db->tableExists('hrms_users')) {
                $user = $db->table('hrms_users')
                    ->select('factor_user_id')
                    ->where('id', $actorUserId)
                    ->where('brand_id', $brandId)
                    ->get(1)
                    ->getRowArray();
                $factorId = (int) ($user['factor_user_id'] ?? 0);
                if ($factorId > 0) {
                    $profile = (new \App\Services\HRMS\Authorization\FactorApiV1Client())->brandProfile($factorId, $brandId);
                    if (!empty($profile['logo_path'])) {
                        $candidates[] = (string) $profile['logo_path'];
                    }
                }
            }
            if ($db->tableExists('hrms_brand_settings')) {
                $row = $db->table('hrms_brand_settings')
                    ->select('logo_path')
                    ->where('brand_id', $brandId)
                    ->orderBy('id', 'DESC')
                    ->get(1)
                    ->getRowArray();
                if (!empty($row['logo_path'])) {
                    $candidates[] = (string) $row['logo_path'];
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Payslip logo lookup failed. ' . get_class($e));
        }
        foreach ($candidates as $path) {
            $resolved = $this->payslipResolveLogoFile($path);
            if ($resolved !== '') {
                return $resolved;
            }
        }
        return '';
    }

    private function payslipResolveLogoFile(string $path): string
    {
        $path = trim(str_replace('\\', '/', $path));
        if ($path === '' || strpos($path, '..') !== false) {
            return '';
        }
        if (preg_match('#^https?://#i', $path)) {
            $urlPath = parse_url($path, PHP_URL_PATH);
            $path = is_string($urlPath) ? ltrim($urlPath, '/') : '';
        }
        $path = ltrim($path, '/');
        if (strpos($path, 'public/') === 0) {
            $path = substr($path, strlen('public/'));
        }
        if ($path === '') {
            return '';
        }
        try {
            $resolved = (new \App\Services\HRMS\HRMSStorageService())->resolveExistingFile($path);
            if ($resolved !== '' && is_file($resolved)) {
                return $resolved;
            }
        } catch (\Throwable $e) {
            $resolved = '';
        }
        if (defined('FCPATH')) {
            $file = rtrim(FCPATH, '\\/') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);
            if (is_file($file)) {
                return $file;
            }
        }
        return '';
    }

    private function buildPayslipHtmlSnapshot($brandId, array $run, array $item, array $components = array(), int $actorUserId = 0, string $template = '', bool $draft = false): string
    {
        if (empty($components) && !empty($item['id'])) {
            $components = $this->getPayrollItemComponents($brandId, (int) $item['id']);
        }
        if ($template === '') {
            $template = $this->resolvePayslipTemplateKey($brandId, $run);
        }
        $renderer = new \App\Services\HRMS\Payroll\PayslipTemplateRenderer();
        return $renderer->render($renderer->normalizeKey($template), $this->payslipContract($brandId, $run, $item, $components, $actorUserId, $draft));
    }

    private function mockFailureReason(int $index): string
    {
        $reasons = [
            'Invalid bank account mapping in ERP.',
            'Missing ERP employee code.',
            'Payment rejected by bank simulator.',
            'Statutory ledger mapping missing.',
        ];
        return $reasons[$index % count($reasons)];
    }


    public function getPayrollReviewPageData($brandId, array $filters = []): array
    {
        $filters = $this->reviewNormalizeFilters($filters);
        $runs = $this->getPayrollReviewRuns($brandId, $filters, 30);
        $activeRun = $this->resolvePayrollReviewRun($brandId, $filters, $runs);
        $runId = (int) ($activeRun['id'] ?? 0);
        $payrollMonth = (string) ($activeRun['payroll_month'] ?? $filters['payroll_month']);

        return [
            'filters' => $filters,
            'runs' => $runs,
            'active_run' => $activeRun,
            'run_stats' => $runId > 0 ? $this->getPayrollReviewRunStats($brandId, $runId) : $this->emptyPayrollReviewRunStats(),
            'items' => $runId > 0 ? $this->getPayrollReviewRunItems($brandId, $runId, $filters, 500) : [],
            'component_summary' => $runId > 0 ? $this->getPayrollReviewComponentSummary($brandId, $runId) : [],
            'latest_export' => $runId > 0 ? $this->getPayrollReviewLatestExport($brandId, $runId) : [],
            'finance_export' => $runId > 0 ? $this->getPayrollFinanceExport($brandId, $runId) : [],
            'finance_enabled' => false,
            'adjustments' => $this->getPayrollReviewMonthAdjustments($brandId, $payrollMonth),
            'prerequisites' => $this->getPayrollReviewPrerequisites($brandId, $payrollMonth),
            'lookups' => $this->getPayrollReviewLookups($brandId),
            'ui_workflow' => $this->buildPayrollUiWorkflow(
                $brandId,
                $activeRun ?: null,
                $runId > 0 ? $this->getPayrollFinanceExport($brandId, $runId) : null,
                'review'
            ),
        ];
    }

    public function getPayrollReviewRuns($brandId, array $filters = [], int $limit = 30): array
    {
        $runsTable = $this->payrollTable('payroll_runs');
        $params = [$brandId];
        $where = ' WHERE brand_id = ? ';

        if (!empty($filters['payroll_month'])) {
            $where .= ' AND payroll_month = ? ';
            $params[] = $filters['payroll_month'];
        }

        if (!empty($filters['run_status'])) {
            $where .= ' AND status = ? ';
            $params[] = $filters['run_status'];
        }

        $limit = $this->safeLimit($limit, 30, 100);

        return $this->fetchAll(
            "SELECT *, payroll_code AS run_code, deduction_total AS deductions_total, employer_contribution_total AS employer_contributions_total
             FROM {$runsTable}
             {$where}
             ORDER BY payroll_month DESC, id DESC
             LIMIT ?",
            array_merge($params, [$limit])
        );
    }

    /**
     * Surface immutable attendance/calculation snapshot fields to payroll views
     * and exports without requiring a destructive payroll table migration.
     */
    private function hydratePayrollCalculationSnapshots(array $rows): array
    {
        $snapshotKeys = array(
            'present_days', 'paid_leave_days', 'unpaid_leave_days', 'week_off_days',
            'holiday_days', 'lop_days', 'total_work_minutes', 'total_late_minutes',
            'total_early_leave_minutes', 'approved_overtime_minutes',
            'full_day_overtime_days', 'weighted_overtime_minutes',
            'weighted_full_day_overtime_days', 'joining_date', 'exit_date',
            'employment_start', 'employment_end', 'eligible_calendar_days',
            'month_calendar_days', 'proration_factor', 'raw_net_payable',
            'net_floor_applied'
        );

        foreach ($rows as &$row) {
            $snapshot = $this->jsonDecode($row['calculation_json'] ?? null);
            foreach ($snapshotKeys as $key) {
                if ((!array_key_exists($key, $row) || $row[$key] === null || $row[$key] === '') && array_key_exists($key, $snapshot)) {
                    $row[$key] = $snapshot[$key];
                }
            }
        }
        unset($row);

        return $rows;
    }

    public function getPayrollReviewRunStats($brandId, int $runId): array
    {
        $itemsTable = $this->payrollTable('payroll_items');

        $row = $this->fetchOne(
            "SELECT
                COUNT(*) AS total_items,
                COALESCE(SUM(status = 'draft'), 0) AS draft_items,
                COALESCE(SUM(status = 'calculated'), 0) AS calculated_items,
                COALESCE(SUM(status = 'locked'), 0) AS locked_items,
                COALESCE(SUM(status = 'failed'), 0) AS failed_items,
                COALESCE(SUM(erp_status = 'not_sent'), 0) AS erp_not_sent,
                COALESCE(SUM(erp_status IN ('queued','sent','accepted','processing','erp_processing')), 0) AS erp_in_progress,
                COALESCE(SUM(erp_status IN ('paid','accepted')), 0) AS erp_paid,
                COALESCE(SUM(erp_status = 'failed'), 0) AS erp_failed,
                COALESCE(SUM(payment_status = 'paid'), 0) AS payment_paid,
                COALESCE(SUM(payment_status IN ('queued','sent','processing')), 0) AS payment_processing,
                COALESCE(SUM(payment_status IN ('not_started','pending','on_hold')), 0) AS payment_pending,
                COALESCE(SUM(monthly_gross), 0) AS gross_total,
                COALESCE(SUM(bonus_amount), 0) AS bonus_total,
                COALESCE(SUM(overtime_amount), 0) AS overtime_total,
                COALESCE(SUM(lop_deduction), 0) AS lop_total,
                COALESCE(SUM(late_deduction), 0) AS late_total,
                COALESCE(SUM(employee_deduction_total), 0) AS deduction_total,
                COALESCE(SUM(net_payable), 0) AS hrms_net_total,
                COALESCE(SUM(hrms_payable_input), 0) AS hrms_payable_input_total,
                COALESCE(SUM(erp_final_net_payable), 0) AS erp_final_net_total
             FROM {$itemsTable}
             WHERE brand_id = ? AND payroll_run_id = ?",
            [$brandId, $runId]
        );

        if (!$row) {
            return $this->emptyPayrollReviewRunStats();
        }

        return [
            'total_items' => (int) ($row['total_items'] ?? 0),
            'draft_items' => (int) ($row['draft_items'] ?? 0),
            'calculated_items' => (int) ($row['calculated_items'] ?? 0),
            'locked_items' => (int) ($row['locked_items'] ?? 0),
            'failed_items' => (int) ($row['failed_items'] ?? 0),
            'erp_not_sent' => (int) ($row['erp_not_sent'] ?? 0),
            'erp_in_progress' => (int) ($row['erp_in_progress'] ?? 0),
            'erp_paid' => (int) ($row['erp_paid'] ?? 0),
            'erp_failed' => (int) ($row['erp_failed'] ?? 0),
            'payment_paid' => (int) ($row['payment_paid'] ?? 0),
            'payment_processing' => (int) ($row['payment_processing'] ?? 0),
            'payment_pending' => (int) ($row['payment_pending'] ?? 0),
            'gross_total' => (float) ($row['gross_total'] ?? 0),
            'bonus_total' => (float) ($row['bonus_total'] ?? 0),
            'overtime_total' => (float) ($row['overtime_total'] ?? 0),
            'lop_total' => (float) ($row['lop_total'] ?? 0),
            'late_total' => (float) ($row['late_total'] ?? 0),
            'deduction_total' => (float) ($row['deduction_total'] ?? 0),
            'hrms_net_total' => (float) ($row['hrms_net_total'] ?? 0),
            'hrms_payable_input_total' => (float) ($row['hrms_payable_input_total'] ?? 0),
            'erp_final_net_total' => (float) ($row['erp_final_net_total'] ?? 0),
        ];
    }

    public function getPayrollReviewRunItems($brandId, int $runId, array $filters = [], int $limit = 500): array
    {
        $itemsTable = $this->payrollTable('payroll_items');
        $usersTable = $this->tableName('users');
        $branchesTable = $this->tableName('branches');
        $departmentsTable = $this->tableName('departments');
        $designationsTable = $this->tableName('designations');
        $params = [$brandId, $runId];
        $where = ' WHERE pri.brand_id = ? AND pri.payroll_run_id = ? ';

        if (!empty($filters['branch_id'])) {
            $where .= ' AND pri.branch_id = ? ';
            $params[] = \App\Services\HRMS\Authorization\FactorBranchId::normalize($filters['branch_id']);
        }

        if (!empty($filters['department_id'])) {
            $where .= ' AND pri.department_id = ? ';
            $params[] = (int) $filters['department_id'];
        }

        if (!empty($filters['payment_status'])) {
            $where .= ' AND pri.payment_status = ? ';
            $params[] = $filters['payment_status'];
        }

        if (!empty($filters['erp_status'])) {
            $where .= ' AND pri.erp_status = ? ';
            $params[] = $filters['erp_status'];
        }

        if (!empty($filters['search'])) {
            $where .= " AND (pri.employee_name_snapshot LIKE ? OR pri.employee_code_snapshot LIKE ? OR u.display_name LIKE ? OR u.employee_code LIKE ? OR u.work_email LIKE ?) ";
            $like = '%' . $filters['search'] . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $limit = $this->safeLimit($limit, 500, 1000);

        $rows = $this->fetchAll(
            "SELECT
                pri.*,
                pri.employee_code_snapshot AS employee_code,
                pri.employee_name_snapshot AS display_name_snapshot,
                pri.gross_earnings AS earned_gross,
                pri.employee_deduction_total AS employee_deductions_total,
                pri.employer_contribution_total AS employer_contributions_total,
                u.display_name,
                u.work_email,
                b.branch_name,
                d.department_name,
                des.designation_name,
                COALESCE(pri.hrms_payable_input, pri.net_payable) AS review_payable_input,
                COALESCE(pri.erp_final_net_payable, pri.net_payable) AS review_final_payable
             FROM {$itemsTable} pri
             LEFT JOIN {$usersTable} u ON u.id = pri.user_id
             LEFT JOIN {$branchesTable} b ON b.id = pri.branch_id
             LEFT JOIN {$departmentsTable} d ON d.id = pri.department_id
             LEFT JOIN {$designationsTable} des ON des.id = pri.designation_id
             {$where}
             ORDER BY pri.employee_name_snapshot ASC, pri.id ASC
             LIMIT ?",
            array_merge($params, [$limit])
        );

        return $this->hydratePayrollCalculationSnapshots($rows);
    }

    public function getPayrollReviewComponentSummary($brandId, int $runId): array
    {
        $componentsTable = $this->payrollTable('payroll_item_components');
        return $this->fetchAll(
            "SELECT component_type, component_key, component_name, COALESCE(SUM(amount), 0) AS total_amount, COUNT(*) AS rows_count
             FROM {$componentsTable}
             WHERE brand_id = ? AND payroll_run_id = ?
             GROUP BY component_type, component_key, component_name
             ORDER BY component_type ASC, component_name ASC",
            [$brandId, $runId]
        );
    }

    public function getPayrollReviewLatestExport($brandId, int $runId): array
    {
        $exportsTable = $this->payrollTable('erp_exports');
        return $this->fetchOne(
            "SELECT * FROM {$exportsTable} WHERE brand_id = ? AND payroll_run_id = ? ORDER BY id DESC LIMIT 1",
            [$brandId, $runId]
        ) ?: [];
    }

    public function getPayrollReviewMonthAdjustments($brandId, string $payrollMonth): array
    {
        if ($payrollMonth === '') {
            return [];
        }

        $adjustmentsTable = $this->payrollTable('adjustments');
        $usersTable = $this->tableName('users');
        $month = $this->monthStart($payrollMonth);

        return $this->fetchAll(
            "SELECT a.*, u.display_name, u.employee_code
             FROM {$adjustmentsTable} a
             LEFT JOIN {$usersTable} u ON u.id = a.user_id
             WHERE a.brand_id = ? AND a.payroll_month = ? AND a.status <> 'cancelled'
             ORDER BY a.status ASC, a.adjustment_type ASC, a.id DESC
             LIMIT 200",
            [$brandId, $month]
        );
    }

    /**
     * Exact pre-calculation workforce for Process Payroll: same month/status/exit
     * exclusions and effective salary selection as getPayrollEligibleEmployees().
     * Salary and attendance readiness are independent of bank details. The
     * optional bank status added after this query is informational only.
     */
    public function getStandalonePayrollReadinessEmployees($brandId, string $payrollMonth): array
    {
        $month = $this->monthStart($payrollMonth);
        static $cache = array();
        $cacheKey = (string) $brandId . '|' . $month;
        if (isset($cache[$cacheKey])) {
            return $cache[$cacheKey];
        }
        $monthEnd = date('Y-m-t', strtotime($month));
        $usersTable = $this->tableName('users');
        $salaryTable = $this->payrollTable('salary_structures');
        $monthlyTable = $this->payrollTable('monthly_attendance');
        $departmentsTable = $this->tableName('departments');
        $userColumns = $this->tableColumns($usersTable);
        $factorUserIdSelect = isset($userColumns['factor_user_id']) ? 'u.factor_user_id' : 'NULL AS factor_user_id';
        $externalUserIdSelect = 'NULL AS external_user_id';
        $employees = $this->fetchAll(
            "SELECT u.id AS employee_id, u.employee_code, u.display_name, u.department_id,
                    {$factorUserIdSelect}, {$externalUserIdSelect},
                    COALESCE(d.department_name,'Not assigned') AS department_name,
                    u.joining_date, u.exit_date,
                    s.id AS salary_structure_id, s.monthly_gross AS salary_monthly_gross,
                    s.basic_amount AS salary_basic_amount,
                    s.payroll_bank_account_id, s.payroll_payment_mode,
                    ms.id AS attendance_summary_id, ms.status AS attendance_status,
                    ms.payable_days AS attendance_payable_days
             FROM {$usersTable} u
             LEFT JOIN {$departmentsTable} d ON d.id = u.department_id AND d.brand_id = u.brand_id
             LEFT JOIN {$salaryTable} s ON s.id = (
                SELECT s2.id FROM {$salaryTable} s2
                WHERE s2.brand_id = u.brand_id AND s2.user_id = u.id
                  AND s2.status = 'active'
                  AND s2.effective_from <= GREATEST(?, COALESCE(u.joining_date, ?))
                  AND (s2.effective_to IS NULL OR s2.effective_to >= GREATEST(?, COALESCE(u.joining_date, ?)))
                ORDER BY s2.effective_from DESC, s2.id DESC LIMIT 1
             )
             LEFT JOIN {$monthlyTable} ms ON ms.id = (
                SELECT ms2.id FROM {$monthlyTable} ms2
                WHERE ms2.brand_id = u.brand_id AND ms2.user_id = u.id
                  AND ms2.attendance_month = ? ORDER BY ms2.id DESC LIMIT 1
             )
             WHERE u.brand_id = ? AND u.user_type = 'employee'
               AND (u.joining_date IS NULL OR u.joining_date <= ?)
               AND (u.exit_date IS NULL OR u.exit_date >= ?)
               AND (u.status = 'active' OR (
                    u.status IN ('resigned','terminated','retired','contract_completed','internship_completed','separated_absconding','mutually_separated','deceased')
                    AND u.exit_date IS NOT NULL AND u.exit_date >= ?
               ))
             " . \App\Services\HRMS\ExitManagementV2\ExitPayrollEligibility::notExcludedSql($monthEnd) . "
             ORDER BY u.display_name ASC, u.id ASC",
            [$month, $month, $month, $month, $month, $brandId, $monthEnd, $month, $month]
        );

        // Missing bank details are visible to payroll administrators but must
        // never change eligibility or block draft calculation.
        $bankAccounts = $this->getPayrollBankAccountsForHrmsEmployees($employees);
        foreach ($employees as &$employee) {
            $employeeId = (int) ($employee['employee_id'] ?? 0);
            $selectedId = (int) ($employee['payroll_bank_account_id'] ?? 0);
            $selected = $this->pickPayrollBankAccount($bankAccounts[$employeeId] ?? [], $selectedId);
            $employee['has_payroll_bank_details'] = !empty($selected);
            $employee['bank_details_status'] = !empty($selected)
                ? (string) ($selected['verification_status'] ?? 'pending')
                : 'missing';
            $employee['payroll_bank_account_label'] = !empty($selected)
                ? (string) ($selected['label'] ?? 'Bank details available')
                : 'Payroll bank account not configured';
        }
        unset($employee);

        $cache[$cacheKey] = $this->enrichStandalonePayrollReadinessEmployees($brandId, $month, $employees);
        return $cache[$cacheKey];
    }

    /**
     * Authoritative per-employee readiness for draft / finalize / payment / payslip
     * operations. Shared by overview counters and the employee register.
     */
    public function enrichStandalonePayrollReadinessEmployees($brandId, string $payrollMonth, array $employees): array
    {
        $month = $this->monthStart($payrollMonth);
        $run = $this->getPayrollRunByMonth($brandId, $month);
        $runStatus = strtolower(trim((string) ($run['status'] ?? 'not_started')));
        $paymentStatus = strtolower(trim((string) ($run['payment_status'] ?? 'pending')));
        $runLocked = in_array($runStatus, array('locked', 'sent_to_erp', 'erp_processing', 'paid', 'partially_paid', 'completed'), true)
            || in_array($paymentStatus, array('paid', 'partially_paid', 'completed'), true);
        $attendanceReadiness = array();
        try {
            $attendanceReadiness = (new HRMSAttendanceModel())->getMonthlyPayrollReadiness($brandId, $month);
        } catch (\Throwable $e) {
            $attendanceReadiness = array('unresolved_items' => 1);
        }
        $unresolvedByUser = array();
        foreach ($attendanceReadiness['unresolved_employees'] ?? array() as $row) {
            $uid = (int) ($row['user_id'] ?? 0);
            if ($uid > 0) {
                $unresolvedByUser[$uid] = (int) ($row['missing_days'] ?? 0);
            }
        }
        $adjustments = $this->getPayrollReviewMonthAdjustments($brandId, $month);
        $adjustmentsByUser = array();
        foreach ($adjustments as $adj) {
            $uid = (int) ($adj['user_id'] ?? 0);
            if ($uid <= 0) {
                continue;
            }
            $status = strtolower((string) ($adj['status'] ?? ''));
            if (!in_array($status, array('active', 'draft', 'applied'), true)) {
                continue;
            }
            $adjustmentsByUser[$uid][] = $adj;
        }

        foreach ($employees as &$employee) {
            $employeeId = (int) ($employee['employee_id'] ?? 0);
            $blockers = array();
            $warnings = array();
            $hasSalary = (int) ($employee['salary_structure_id'] ?? 0) > 0
                && (float) ($employee['salary_monthly_gross'] ?? 0) > 0;
            $attendanceStatus = (string) ($employee['attendance_status'] ?? '');
            $hasAttendance = (int) ($employee['attendance_summary_id'] ?? 0) > 0
                && in_array($attendanceStatus, array('calculated', 'locked'), true);
            $missingEvidenceDays = (int) ($unresolvedByUser[$employeeId] ?? 0);
            $hasBank = !empty($employee['has_payroll_bank_details']);

            if (!$hasSalary) {
                $blockers[] = array(
                    'code' => 'salary_missing',
                    'message' => 'Salary structure missing',
                    'link' => 'employee-setup-salary',
                );
            }
            if (!$hasAttendance) {
                $blockers[] = array(
                    'code' => 'attendance_missing',
                    'message' => 'Monthly attendance unresolved',
                    'link' => 'attendance-workbench',
                );
            }
            if ($missingEvidenceDays > 0) {
                $blockers[] = array(
                    'code' => 'attendance_evidence',
                    'message' => 'Attendance evidence missing for ' . $missingEvidenceDays . ' day(s)',
                    'link' => 'attendance-workbench',
                );
            }
            if (!$hasBank) {
                $warnings[] = array(
                    'code' => 'bank_missing',
                    'message' => 'Payroll bank destination missing',
                    'link' => 'employee-setup-bank',
                );
            } elseif (($employee['bank_details_status'] ?? '') !== 'verified') {
                $warnings[] = array(
                    'code' => 'bank_unverified',
                    'message' => 'Payroll bank destination needs verification',
                    'link' => 'employee-setup-bank',
                );
            }
            if ($runLocked) {
                $warnings[] = array(
                    'code' => 'period_locked',
                    'message' => 'Existing locked payroll period',
                    'link' => '',
                );
            }
            $employeeAdj = $adjustmentsByUser[$employeeId] ?? array();
            $activeAdj = 0;
            foreach ($employeeAdj as $adj) {
                if (strtolower((string) ($adj['status'] ?? '')) === 'active') {
                    $activeAdj++;
                }
            }
            if ($activeAdj > 0) {
                $warnings[] = array(
                    'code' => 'adjustments_pending_apply',
                    'message' => $activeAdj . ' approved monthly adjustment(s) will apply on calculation',
                    'link' => '',
                );
            }

            $draftReady = $hasSalary && $hasAttendance && $missingEvidenceDays === 0 && !$runLocked;
            $finalizeReady = $draftReady; // finalize gated at run level; employee must have been calculable
            $paymentReady = $draftReady && $hasBank;
            $payslipReady = $paymentReady;

            $overall = 'ready';
            if (!empty($blockers)) {
                $overall = 'blocked';
            } elseif (!empty($warnings)) {
                $overall = 'needs_attention';
            }

            $employee['attendance_missing_days'] = $missingEvidenceDays;
            $employee['attendance_evidence_missing'] = $missingEvidenceDays > 0 ? 1 : 0;
            $employee['readiness'] = array(
                'overall' => $overall,
                'draft' => $draftReady ? 'ready' : 'blocked',
                'finalize' => $finalizeReady ? 'ready' : 'blocked',
                'payment' => $paymentReady ? 'ready' : ($hasBank ? 'blocked' : 'needs_attention'),
                'payslip' => $payslipReady ? 'ready' : 'needs_attention',
                'blockers' => $blockers,
                'warnings' => $warnings,
                'reasons' => array_merge(
                    array_map(static function ($row) { return (string) ($row['message'] ?? ''); }, $blockers),
                    array_map(static function ($row) { return (string) ($row['message'] ?? ''); }, $warnings)
                ),
            );
            $employee['readiness_status'] = $overall;
            $employee['readiness_reason'] = !empty($employee['readiness']['reasons'])
                ? (string) $employee['readiness']['reasons'][0]
                : 'Ready';
        }
        unset($employee);

        return $employees;
    }

    /**
     * Unique-employee attention summary for This Month overview.
     */
    public function summarizePayrollReadiness(array $employees): array
    {
        $ready = 0;
        $needsAttention = 0;
        $blocked = 0;
        $missingSalary = 0;
        $missingAttendance = 0;
        $missingBank = 0;
        foreach ($employees as $employee) {
            $status = (string) ($employee['readiness_status'] ?? 'ready');
            if ($status === 'blocked') {
                $blocked++;
            } elseif ($status === 'needs_attention') {
                $needsAttention++;
            } else {
                $ready++;
            }
            if ((int) ($employee['salary_structure_id'] ?? 0) <= 0
                || (float) ($employee['salary_monthly_gross'] ?? 0) <= 0) {
                $missingSalary++;
            }
            if ((int) ($employee['attendance_summary_id'] ?? 0) <= 0
                || !in_array((string) ($employee['attendance_status'] ?? ''), array('calculated', 'locked'), true)
                || !empty($employee['attendance_evidence_missing'])) {
                $missingAttendance++;
            }
            if (empty($employee['has_payroll_bank_details'])) {
                $missingBank++;
            }
        }
        return array(
            'employees_total' => count($employees),
            'employees_ready' => $ready,
            'employees_needs_attention' => $needsAttention,
            'employees_blocked' => $blocked,
            'employees_requiring_attention' => $needsAttention + $blocked,
            'employees_without_salary' => $missingSalary,
            'employees_without_attendance' => $missingAttendance,
            'employees_without_bank' => $missingBank,
        );
    }

    public function getPayrollReviewPrerequisites($brandId, string $payrollMonth, ?array $employees = null): array
    {
        $month = $this->monthStart($payrollMonth);
        // Match exactly the same employee/exit/salary eligibility as draft creation.
        if ($employees === null) {
            $employees = $this->getStandalonePayrollReadinessEmployees($brandId, $month);
        }
        $active = count($employees);
        $salary = 0;
        $attendance = 0;
        foreach ($employees as $employee) {
            if ((int) ($employee['salary_structure_id'] ?? 0) > 0
                && (float) ($employee['salary_monthly_gross'] ?? 0) > 0) $salary++;
            if ((int) ($employee['attendance_summary_id'] ?? 0) > 0
                && in_array((string) ($employee['attendance_status'] ?? ''), ['calculated','locked'], true)) $attendance++;
        }
        try {
            $attendanceReadiness = (new HRMSAttendanceModel())->getMonthlyPayrollReadiness($brandId, $month);
        } catch (\Throwable $e) {
            // Fail closed: do not show zero problems when readiness itself fails.
            $attendanceReadiness = [
                'unresolved_items' => max(1, $active),
                'missing_summaries' => max(1, $active - $attendance),
            ];
        }
        $unresolved = (int) ($attendanceReadiness['unresolved_items'] ?? max(1, $active - $attendance));
        $missingSummaries = max(0, $active - $attendance);
        return [
            'active_employees' => $active,
            'employees_with_salary' => $salary,
            'employees_with_attendance_summary' => $attendance,
            'employees_with_finalized_attendance' => $attendance,
            'employees_without_salary' => max(0, $active - $salary),
            'employees_without_attendance_summary' => $missingSummaries,
            'employees_without_finalized_attendance' => 0,
            'attendance_ready_for_finalization' => false,
            'attendance_finalized' => true,
            'attendance_auto_prepare' => true,
            'attendance_ready_for_payroll' => $unresolved === 0,
            'attendance_missing_evidence_count' => (int) ($attendanceReadiness['missing_daily_evidence_days'] ?? 0),
            'attendance_unresolved_employees' => is_array($attendanceReadiness['unresolved_employees'] ?? null) ? $attendanceReadiness['unresolved_employees'] : array(),
            'attendance_unresolved_cases' => $unresolved,
            'attendance_pending_corrections' => (int) ($attendanceReadiness['pending_corrections'] ?? 0),
            'attendance_pending_requests' => (int) ($attendanceReadiness['pending_leave_ot_requests'] ?? 0),
            'attendance_pending_ot_finalization' => (int) ($attendanceReadiness['authorized_ot_awaiting_finalization'] ?? 0),
        ];
    }

    public function getPayrollReviewLookups($brandId): array
    {
        $branchesTable = $this->tableName('branches');
        $departmentsTable = $this->tableName('departments');

        return [
            'branches' => $this->fetchAll("SELECT id, branch_name, branch_code FROM {$branchesTable} WHERE brand_id = ? AND status = 'active' ORDER BY branch_name ASC", [$brandId]),
            'departments' => $this->fetchAll("SELECT id, branch_id, department_name, department_code FROM {$departmentsTable} WHERE brand_id = ? AND status = 'active' ORDER BY department_name ASC", [$brandId]),
        ];
    }

    private function resolvePayrollReviewRun($brandId, array $filters, array $runs): array
    {
        $runId = (int) ($filters['run_id'] ?? 0);
        if ($runId > 0) {
            return $this->getPayrollRunById($brandId, $runId);
        }

        if (!empty($runs[0])) {
            return $runs[0];
        }

        return $this->getLatestPayrollRun($brandId);
    }

    private function reviewNormalizeFilters(array $filters): array
    {
        $payrollMonth = $filters['payroll_month'] ?? ($filters['month'] ?? '');

        return [
            'run_id' => (int) ($filters['run_id'] ?? 0),
            'payroll_month' => $this->monthStart((string) $payrollMonth),
            'run_status' => trim((string) ($filters['run_status'] ?? '')),
            'branch_id' => \App\Services\HRMS\FactorOrganizationKey::id($filters['branch_id'] ?? ''),
            'department_id' => (int) ($filters['department_id'] ?? 0),
            'payment_status' => trim((string) ($filters['payment_status'] ?? '')),
            'erp_status' => trim((string) ($filters['erp_status'] ?? '')),
            'search' => trim((string) ($filters['search'] ?? '')),
        ];
    }

    private function emptyPayrollReviewRunStats(): array
    {
        return [
            'total_items' => 0,
            'draft_items' => 0,
            'calculated_items' => 0,
            'locked_items' => 0,
            'failed_items' => 0,
            'erp_not_sent' => 0,
            'erp_in_progress' => 0,
            'erp_paid' => 0,
            'erp_failed' => 0,
            'payment_paid' => 0,
            'payment_processing' => 0,
            'payment_pending' => 0,
            'gross_total' => 0.0,
            'bonus_total' => 0.0,
            'overtime_total' => 0.0,
            'lop_total' => 0.0,
            'late_total' => 0.0,
            'deduction_total' => 0.0,
            'hrms_net_total' => 0.0,
            'hrms_payable_input_total' => 0.0,
            'erp_final_net_total' => 0.0,
        ];
    }

    public function monthStart(?string $month): string
    {
        $value = trim((string) $month);
        if ($value === '') {
            return date('Y-m-01');
        }
        $ts = strtotime($value);
        return $ts ? date('Y-m-01', $ts) : date('Y-m-01');
    }

    public function monthLabel(?string $month): string
    {
        $month = $this->monthStart($month);
        return date('M Y', strtotime($month));
    }

    public function labelize($value): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return 'Not Started';
        }
        return ucwords(str_replace('_', ' ', $value));
    }

    public function uiFinanceStatusLabel($erpStatus, $financeStatus = 'not_sent', $runStatus = ''): string
    {
        $financeStatus = strtolower(trim((string) $financeStatus));
        $erpStatus = strtolower(trim((string) $erpStatus));
        $runStatus = strtolower(trim((string) $runStatus));

        if ($financeStatus !== '' && $financeStatus !== 'not_sent') {
            $map = [
                'pending' => 'Sent to Finance',
                'sent' => 'Sent to Finance',
                'received' => 'Received by Finance',
                'processing' => 'Finance Processing',
                'duplicate' => 'Already Sent to Finance',
                'paid' => 'Paid',
                'failed' => 'Finance Failed',
            ];
            if (isset($map[$financeStatus])) {
                return $map[$financeStatus];
            }
        }

        if (in_array($runStatus, ['sent_to_erp'], true)) {
            return 'Sent to Finance';
        }
        if (in_array($runStatus, ['erp_processing', 'erp_confirmed'], true)) {
            return 'Finance Processing';
        }

        $erpMap = [
            'not_sent' => 'Not Sent to Finance',
            'queued' => 'Queued for Finance',
            'sent' => 'Sent to Finance',
            'processing' => 'Finance Processing',
            'accepted' => 'Received by Finance',
            'completed' => 'Paid',
            'paid' => 'Paid',
            'failed' => 'Finance Failed',
            'partial_failed' => 'Partially Failed',
        ];

        return $erpMap[$erpStatus] ?? $this->labelize($erpStatus);
    }

    public function uiPaymentStatusLabel($paymentStatus): string
    {
        $paymentStatus = strtolower(trim((string) $paymentStatus));
        $map = [
            'not_started' => 'Not Started',
            'pending' => 'Pending',
            'processing' => 'Processing',
            'paid' => 'Paid',
            'partially_paid' => 'Partially Paid',
            'failed' => 'Failed',
            'on_hold' => 'On Hold',
        ];

        return $map[$paymentStatus] ?? $this->labelize($paymentStatus);
    }

    public function uiPayrollRunStatusLabel($runStatus): string
    {
        $runStatus = strtolower(trim((string) $runStatus));
        $map = [
            'not_started' => 'Not Started',
            'draft' => 'Draft',
            'calculated' => 'Calculated',
            'pending_approval' => 'Pending Approval',
            'approved' => 'Approved',
            'locked' => 'Locked',
            'sent_to_erp' => 'Sent to Finance',
            'erp_processing' => 'Finance Processing',
            'erp_confirmed' => 'Finance Confirmed',
            'paid' => 'Paid',
            'partially_paid' => 'Partially Paid',
            'failed' => 'Failed',
            'reopened' => 'Reopened',
        ];

        return $map[$runStatus] ?? $this->labelize($runStatus);
    }

    private function buildOverviewNextAction(int $activeEmployees, int $pendingSalary, int $pendingAttendance, ?array $currentRun, bool $financeEnabled): array
    {
        $nextAction = [
            'label' => 'Generate payroll draft',
            'description' => 'Salary and attendance are ready enough to start calculation.',
            'target' => 'process-payroll',
            'icon' => 'calculator',
            'tone' => 'primary',
        ];

        if ($activeEmployees <= 0) {
            return [
                'label' => 'Add employees',
                'description' => 'Payroll needs active employees before salary setup and attendance calculation.',
                'target' => 'employee-list',
                'icon' => 'users-round',
                'tone' => 'danger',
            ];
        }

        if ($pendingSalary > 0) {
            return [
                'label' => 'Complete salary setup',
                'description' => $pendingSalary . ' employee(s) still need salary structure before payroll calculation.',
                'target' => 'salary-structure',
                'icon' => 'wallet-cards',
                'tone' => 'warning',
            ];
        }

        if (empty($currentRun)) {
            return $nextAction;
        }

        $status = strtolower(trim((string) ($currentRun['status'] ?? '')));
        $paymentStatus = strtolower(trim((string) ($currentRun['payment_status'] ?? 'pending')));

        if ($paymentStatus === 'paid' || $status === 'paid') {
            return [
                'label' => 'View payroll records',
                'description' => 'Payment is complete. Review run history, employee results, and payslips.',
                'target' => 'payroll-records',
                'icon' => 'history',
                'tone' => 'success',
            ];
        }

        if (in_array($status, ['calculated', 'draft', 'reopened', 'pending_approval'], true)) {
            return [
                'label' => 'Continue payroll calculation',
                'description' => $financeEnabled
                    ? 'Generate or recalculate the draft, review employee results, then lock and hand off to Finance from Process Payroll.'
                    : 'Generate or recalculate the draft, review employee results, download the payroll register, then finalize the run.',
                'target' => 'process-payroll',
                'icon' => 'calculator',
                'tone' => 'primary',
            ];
        }

        if (in_array($status, ['approved', 'locked', 'sent_to_erp', 'erp_processing', 'erp_confirmed'], true)) {
            return [
                'label' => 'Continue payroll processing',
                'description' => $financeEnabled
                    ? 'Review the calculated payroll, lock the run, and continue the Finance handoff from Process Payroll.'
                    : ($status === 'locked'
                        ? 'The payroll is finalized. Record Payment Done after the external salary payment is completed.'
                        : 'Review the calculated payroll and finalize the run from Process Payroll.'),
                'target' => 'process-payroll',
                'icon' => 'calculator',
                'tone' => 'primary',
            ];
        }

        return $nextAction;
    }

    public function buildPayrollUiWorkflow($brandId, ?array $run, ?array $financeExport, string $pageContext = 'process'): array
    {
        $financeEnabled = $this->isFinanceAvailableForBrand($brandId);
        $run = is_array($run) ? $run : [];
        $financeExport = is_array($financeExport) ? $financeExport : [];
        $runId = (int) ($run['id'] ?? 0);
        $runStatus = strtolower(trim((string) ($run['status'] ?? 'not_started')));
        $paymentStatus = strtolower(trim((string) ($run['payment_status'] ?? 'pending')));
        $erpStatus = strtolower(trim((string) ($run['erp_status'] ?? 'not_sent')));
        $approvalStatus = strtolower(trim((string) ($run['approval_status'] ?? 'not_required')));
        $financeStatus = strtolower(trim((string) ($financeExport['finance_status'] ?? 'not_sent')));
        $hasFinanceExport = !empty($financeExport);
        $financeRequestNo = (string) ($financeExport['finance_request_no'] ?? $financeExport['request_no'] ?? '');
        $callbackReference = (string) ($financeExport['callback_reference'] ?? '');
        $hasFinanceResponse = trim((string) ($financeExport['response_json'] ?? '')) !== '' && (string) ($financeExport['response_json'] ?? '') !== 'null';
        $blockedItemCount = 0;
        if ($runId > 0) {
            $blockedRow = $this->fetchOne(
                "SELECT COUNT(*) AS total FROM " . $this->payrollTable('payroll_items') . "
                 WHERE brand_id = ? AND payroll_run_id = ?
                   AND (status IN ('failed','on_hold','skipped') OR payment_status IN ('failed','on_hold'))",
                [$brandId, $runId]
            );
            $blockedItemCount = (int) ($blockedRow['total'] ?? 0);
        }

        // Do not branch the active HRMS payroll workflow into Finance states. Historical
        // Finance statuses still count as finalized/immutable so old runs remain safe.
        $sentToFinance = false;
        $legacyFinalizedStatus = in_array($runStatus, ['sent_to_erp', 'erp_processing', 'erp_confirmed'], true);

        $isPaid = $paymentStatus === 'paid' || $runStatus === 'paid' || $financeStatus === 'paid';
        $isLocked = $runStatus === 'locked' || $legacyFinalizedStatus || $isPaid;
        $isApproved = $approvalStatus === 'approved' || in_array($runStatus, ['approved'], true);

        $canGenerateDraft = $runId >= 0
            && !in_array($runStatus, ['locked', 'paid', 'partially_paid', 'completed', 'sent_to_erp', 'erp_processing', 'erp_confirmed'], true)
            && !$sentToFinance
            && !$isPaid;

        // Approval is intentionally skipped in the current simplified payroll flow.
        // HRMS review + finalize is the internal control; payment is then confirmed either manually or through Finance when enabled.
        $canSubmitApproval = false;

        $canApprove = false;

        $canLock = $runId > 0
            && in_array($runStatus, ['draft', 'calculated', 'approved', 'reopened', 'failed'], true)
            && $blockedItemCount === 0
            && !$sentToFinance
            && !$isPaid;

        $canSendFinance = $financeEnabled
            && $runId > 0
            && $runStatus === 'locked'
            && !in_array($financeStatus, ['pending', 'sent', 'received', 'processing', 'duplicate', 'paid'], true)
            && !$isPaid;

        $canRefreshFinance = $financeEnabled && $runId > 0 && ($hasFinanceExport || $sentToFinance);
        $canMarkPaymentDone = $runId > 0
            && $isLocked
            && $blockedItemCount === 0
            && !$isPaid;

        $hasPayslips = false;
        if ($runId > 0) {
            $payslipRows = $this->getPayslips($brandId, $runId, 1);
            $hasPayslips = !empty($payslipRows);
        }

        $canGeneratePayslips = $runId > 0 && $isLocked;
        $unreleasedPayslips = 0;
        if ($runId > 0 && $isLocked) {
            $payslipTable = $this->payrollTable('payslips');
            $unreleasedPayslips = (int) ($this->fetchOne(
                "SELECT COUNT(*) AS total FROM {$payslipTable} WHERE brand_id = ? AND payroll_run_id = ? AND status = 'generated'",
                array($brandId, $runId)
            )['total'] ?? 0);
        }
        $canReleasePayslips = $unreleasedPayslips > 0;

        $uiFinanceStatusLabel = $this->uiFinanceStatusLabel($erpStatus, $financeStatus, $runStatus);
        $uiStatusLabel = $this->uiPayrollRunStatusLabel($runStatus);
        $uiPaymentStatusLabel = $this->uiPaymentStatusLabel($paymentStatus);

        $workflowSteps = $this->buildReviewWorkflowSteps($run, $financeExport, $financeEnabled, $isPaid, $hasPayslips);

        $uiContextPanel = null;
        $uiPrimaryAction = null;
        $uiNextAction = null;

        if ($pageContext === 'process') {
            if ($isPaid) {
                $uiContextPanel = [
                    'tone' => 'success',
                    'title' => 'Payroll payment complete',
                    'message' => 'This payroll run is paid. View employee results and manage payslips from Payroll Records.',
                    'target' => 'payroll-records',
                    'target_label' => 'View Payroll Records',
                ];
                $uiPrimaryAction = ['label' => 'View Payroll Records', 'target' => 'payroll-records', 'action_key' => 'navigate', 'icon' => 'history'];
            } elseif ($canRefreshFinance && ($sentToFinance || $hasFinanceExport)) {
                $uiContextPanel = [
                    'tone' => 'info',
                    'title' => 'Finance handoff in progress',
                    'message' => 'Finance owns the payment state after handoff. Refresh the Finance status from this workspace.',
                    'target' => 'process-payroll',
                    'target_label' => 'Refresh Finance Status',
                ];
                $uiPrimaryAction = ['label' => 'Refresh Finance Status', 'target' => '', 'action_key' => 'financeStatus', 'icon' => 'cloud-sync'];
            } elseif ($canSendFinance) {
                $uiContextPanel = [
                    'tone' => 'info',
                    'title' => 'Payroll locked and ready for Finance',
                    'message' => 'The reviewed payroll run is locked. Send the payment request to Finance when ready.',
                    'target' => 'process-payroll',
                    'target_label' => 'Send to Finance',
                ];
                $uiPrimaryAction = ['label' => 'Send to Finance', 'target' => '', 'action_key' => 'sendFinance', 'icon' => 'send'];
            } elseif ($canMarkPaymentDone) {
                $uiContextPanel = [
                    'tone' => 'warning',
                    'title' => 'Payroll finalized — awaiting payment',
                    'message' => 'Complete salary payment outside HRMS, then record Payment Done here.',
                    'target' => 'process-payroll',
                    'target_label' => 'Mark Payment Done',
                ];
                $uiPrimaryAction = ['label' => 'Mark Payment Done', 'target' => '', 'action_key' => 'markPayment', 'icon' => 'badge-check'];
            } elseif ($canLock) {
                $uiContextPanel = [
                    'tone' => 'info',
                    'title' => 'Calculation ready for review',
                    'message' => 'Review employee payroll results and Payroll Inputs, then finalize the run when everything is correct.',
                    'target' => 'process-payroll',
                    'target_label' => 'Finalize Payroll',
                ];
                $uiPrimaryAction = ['label' => 'Finalize Payroll', 'target' => '', 'action_key' => 'lock', 'icon' => 'lock'];
            } elseif ($canGenerateDraft) {
                $uiPrimaryAction = ['label' => 'Generate / Recalculate Draft', 'target' => '', 'action_key' => 'generate', 'icon' => 'calculator'];
            }
        } elseif ($pageContext === 'review') {
            if ($isPaid) {
                $uiPrimaryAction = ['label' => 'Go to Payroll Records', 'target' => 'payroll-records', 'action_key' => 'navigate', 'icon' => 'history'];
            } elseif ($canRefreshFinance && ($sentToFinance || $hasFinanceExport)) {
                $uiPrimaryAction = ['label' => 'Refresh Finance Status', 'target' => '', 'action_key' => 'financeStatus', 'icon' => 'cloud-sync'];
            } elseif ($canSendFinance) {
                $uiPrimaryAction = ['label' => 'Send to Finance', 'target' => '', 'action_key' => 'sendFinance', 'icon' => 'send'];
            } elseif ($canMarkPaymentDone) {
                $uiPrimaryAction = ['label' => 'Mark Payment Done', 'target' => '', 'action_key' => 'markPayment', 'icon' => 'badge-check'];
            } elseif ($canLock) {
                $uiPrimaryAction = ['label' => 'Finalize Payroll', 'target' => '', 'action_key' => 'lock', 'icon' => 'lock'];
            } elseif ($runId <= 0) {
                $uiPrimaryAction = ['label' => 'Go to Process Payroll', 'target' => 'process-payroll', 'action_key' => 'navigate', 'icon' => 'calculator'];
            }
        } elseif ($pageContext === 'records') {
            if ($isPaid) {
                $uiPrimaryAction = $hasPayslips
                    ? ['label' => 'Release Payslips', 'target' => '', 'action_key' => 'releasePayslips', 'icon' => 'send']
                    : ['label' => 'Generate Payslips', 'target' => '', 'action_key' => 'generatePayslips', 'icon' => 'file-badge-2'];
            }
        }

        return [
            'finance_enabled' => $financeEnabled,
            'ui_status_label' => $uiStatusLabel,
            'ui_finance_status_label' => $uiFinanceStatusLabel,
            'ui_payment_status_label' => $uiPaymentStatusLabel,
            'ui_next_action' => $uiNextAction,
            'ui_primary_action' => $uiPrimaryAction,
            'ui_context_panel' => $uiContextPanel,
            'workflow_steps' => $workflowSteps,
            'can_generate_draft' => $canGenerateDraft,
            'can_submit_approval' => $canSubmitApproval,
            'can_approve' => $canApprove,
            'can_lock' => $canLock,
            'can_send_finance' => $canSendFinance,
            'can_refresh_finance' => $canRefreshFinance,
            'can_mark_payment_done' => $canMarkPaymentDone,
            'can_generate_payslips' => $canGeneratePayslips,
            'can_release_payslips' => $canReleasePayslips,
            'show_demo_payment' => false,
            'show_finance_request_no' => $hasFinanceExport || $sentToFinance,
            'finance_request_no' => $financeRequestNo,
            'callback_reference' => $callbackReference,
            'has_finance_response' => $hasFinanceResponse,
            'sent_to_finance' => $sentToFinance,
            'is_paid' => $isPaid,
            'is_locked' => $isLocked,
            'is_approved' => $isApproved,
            'blocked_item_count' => $blockedItemCount,
        ];
    }

    private function buildReviewWorkflowSteps(array $run, array $financeExport, bool $financeEnabled, bool $isPaid, bool $hasPayslips): array
    {
        $runStatus = strtolower(trim((string) ($run['status'] ?? 'not_started')));
        $financeStatus = strtolower(trim((string) ($financeExport['finance_status'] ?? 'not_sent')));
        $erpStatus = strtolower(trim((string) ($run['erp_status'] ?? 'not_sent')));
        $paymentStatus = strtolower(trim((string) ($run['payment_status'] ?? 'pending')));

        $hasDraft = in_array($runStatus, ['draft', 'calculated', 'pending_approval', 'approved', 'locked', 'sent_to_erp', 'erp_processing', 'paid', 'partially_paid', 'reopened'], true);
        $isLocked = in_array($runStatus, ['locked', 'sent_to_erp', 'erp_processing', 'paid', 'partially_paid'], true);
        $paid = $isPaid || $paymentStatus === 'paid' || $financeStatus === 'paid';

        if (!$financeEnabled) {
            $steps = [
                ['key' => 'draft', 'label' => 'Draft Generated'],
                ['key' => 'locked', 'label' => 'Finalized'],
                ['key' => 'paid', 'label' => 'Payment Done'],
                ['key' => 'payslips', 'label' => 'Payslips Ready'],
            ];

            $currentKey = 'draft';
            if ($paid && $hasPayslips) {
                $currentKey = 'payslips';
            } elseif ($paid) {
                $currentKey = 'paid';
            } elseif ($isLocked) {
                $currentKey = 'locked';
            } elseif ($hasDraft) {
                $currentKey = 'draft';
            }

            $order = ['draft', 'locked', 'paid', 'payslips'];
        } else {
        $sentToFinance = in_array($runStatus, ['sent_to_erp', 'erp_processing'], true)
            || in_array($financeStatus, ['pending', 'sent', 'received', 'processing', 'duplicate'], true)
            || in_array($erpStatus, ['sent', 'processing', 'accepted', 'queued'], true);
        $financeProcessing = in_array($runStatus, ['erp_processing'], true)
            || in_array($financeStatus, ['received', 'processing'], true)
            || in_array($erpStatus, ['processing', 'accepted'], true)
                || ($sentToFinance && !$paid && $paymentStatus === 'processing');

        $steps = [
            ['key' => 'draft', 'label' => 'Draft Generated'],
            ['key' => 'locked', 'label' => 'Locked'],
            ['key' => 'sent', 'label' => 'Sent to Finance'],
            ['key' => 'processing', 'label' => 'Finance Processing'],
            ['key' => 'paid', 'label' => 'Paid'],
            ['key' => 'payslips', 'label' => 'Payslips Ready'],
        ];

        $currentKey = 'draft';
        if ($paid && $hasPayslips) {
            $currentKey = 'payslips';
        } elseif ($paid) {
            $currentKey = 'paid';
        } elseif ($financeProcessing) {
            $currentKey = 'processing';
        } elseif ($sentToFinance) {
            $currentKey = 'sent';
        } elseif ($isLocked) {
            $currentKey = 'locked';
        } elseif ($hasDraft) {
            $currentKey = 'draft';
        }

        $order = ['draft', 'locked', 'sent', 'processing', 'paid', 'payslips'];
        }

        $currentIndex = array_search($currentKey, $order, true);
        if ($currentIndex === false) {
            $currentIndex = 0;
        }

        foreach ($steps as $i => &$step) {
            if ($i < $currentIndex) {
                $step['state'] = 'done';
            } elseif ($i === $currentIndex) {
                $step['state'] = 'active';
            } else {
                $step['state'] = 'pending';
            }
        }
        unset($step);

        return $steps;
    }

    public function money($value): float
    {
        return round((float) $value, 2);
    }

    private function jsonDecode($json): array
    {
        if (!is_string($json) || trim($json) === '') {
            return [];
        }
        $data = json_decode($json, true);
        return is_array($data) ? $data : [];
    }

    protected function nullIfEmpty($value): ?string
    {
        $value = trim((string) $value);
        return $value === '' ? null : $value;
    }

    private function dateOrToday($value): string
    {
        $value = trim((string) $value);
        $ts = $value !== '' ? strtotime($value) : false;
        return $ts ? date('Y-m-d', $ts) : date('Y-m-d');
    }

    private function isGoodErpStatus($value): bool
    {
        return in_array($value, ['completed', 'accepted', 'paid', 'partial_failed'], true);
    }

    private function financeExportTable(): string
    {
        return 'hrms_payroll_finance_exports';
    }

    public function ensureFinanceExportTable(): void
    {
        if ($this->financeExportTableExists()) {
            return;
        }

        $sqlFile = FCPATH . 'writable/sql/hrms_finance_payroll_bridge.sql';
        if (is_file($sqlFile)) {
            $sql = (string) file_get_contents($sqlFile);
            if ($sql !== '') {
                if ($this->db->multi_query($sql)) {
                    while ($this->db->more_results() && $this->db->next_result()) {
                        // drain
                    }
                }
            }
        }

        if (!$this->financeExportTableExists()) {
            $table = $this->financeExportTable();
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `{$table}` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `brand_id` INT UNSIGNED NOT NULL,
                    `payroll_run_id` INT UNSIGNED NOT NULL,
                    `payroll_run_no` VARCHAR(120) DEFAULT NULL,
                    `request_no` VARCHAR(120) NOT NULL,
                    `config_snapshot_id` VARCHAR(120) DEFAULT NULL,
                    `finance_request_id` INT UNSIGNED DEFAULT NULL,
                    `finance_request_no` VARCHAR(120) DEFAULT NULL,
                    `callback_reference` VARCHAR(120) DEFAULT NULL,
                    `finance_status` VARCHAR(40) NOT NULL DEFAULT 'pending',
                    `payment_status` VARCHAR(40) NOT NULL DEFAULT 'pending',
                    `payload_json` LONGTEXT NULL,
                    `response_json` LONGTEXT NULL,
                    `callback_json` LONGTEXT NULL,
                    `sent_by_user_id` INT UNSIGNED DEFAULT NULL,
                    `sent_at` DATETIME DEFAULT NULL,
                    `paid_at` DATETIME DEFAULT NULL,
                    `failed_at` DATETIME DEFAULT NULL,
                    `error_message` VARCHAR(500) DEFAULT NULL,
                    `created_at` DATETIME NOT NULL,
                    `updated_at` DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uq_hrms_fin_payroll_run` (`brand_id`, `payroll_run_id`),
                    UNIQUE KEY `uq_hrms_fin_request_no` (`brand_id`, `request_no`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }
    }

    private function financeExportTableExists(): bool
    {
        $table = $this->financeExportTable();
        $row = $this->fetchOne(
            'SELECT COUNT(*) AS total FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            [$table]
        );

        return (int) ($row['total'] ?? 0) > 0;
    }

    /** Read legacy Finance evidence without creating a Finance table in standalone V2. */
    public function getExistingPayrollFinanceExport($brandId, int $runId): array
    {
        if ($runId <= 0 || !$this->financeExportTableExists()) {
            return [];
        }
        $table = $this->financeExportTable();
        return $this->fetchOne(
            "SELECT * FROM {$table} WHERE brand_id = ? AND payroll_run_id = ? ORDER BY id DESC LIMIT 1",
            [$brandId, $runId]
        ) ?: [];
    }

    public function getPayrollFinanceExport($brandId, int $runId): array
    {
        $this->ensureFinanceExportTable();
        $table = $this->financeExportTable();

        return $this->fetchOne(
            "SELECT * FROM {$table} WHERE brand_id = ? AND payroll_run_id = ? ORDER BY id DESC LIMIT 1",
            [$brandId, $runId]
        ) ?: [];
    }

    public function getPayrollFinanceExportByReference($brandId, string $reference): array
    {
        $this->ensureFinanceExportTable();
        $reference = trim($reference);
        if ($reference === '') {
            return [];
        }

        $table = $this->financeExportTable();

        return $this->fetchOne(
            "SELECT * FROM {$table}
             WHERE brand_id = ? AND (request_no = ? OR callback_reference = ?)
             ORDER BY id DESC LIMIT 1",
            [$brandId, $reference, $reference]
        ) ?: [];
    }

    public function getPayrollFinanceExportByReferenceAnyBrand(string $reference): array
    {
        $this->ensureFinanceExportTable();
        $reference = trim($reference);
        if ($reference === '') {
            return [];
        }

        $table = $this->financeExportTable();

        return $this->fetchOne(
            "SELECT * FROM {$table}
             WHERE request_no = ? OR callback_reference = ?
             ORDER BY id DESC LIMIT 1",
            [$reference, $reference]
        ) ?: [];
    }

    private function hasActiveFinanceExport($brandId, int $runId): bool
    {
        $export = $this->getPayrollFinanceExport($brandId, $runId);
        if (empty($export)) {
            return false;
        }

        $status = strtolower((string) ($export['finance_status'] ?? ''));
        return in_array($status, ['pending', 'sent', 'received', 'processing', 'duplicate', 'paid'], true);
    }

    private function saveFinanceExportRow($brandId, int $runId, array $payload, array $response, int $actorUserId, bool $duplicate): void
    {
        $this->ensureFinanceExportTable();
        $table = $this->financeExportTable();
        $now = $this->now();
        $financeStatus = $duplicate ? 'duplicate' : 'received';
        $existing = $this->getPayrollFinanceExport($brandId, $runId);

        $row = [
            'brand_id' => $brandId,
            'payroll_run_id' => $runId,
            'payroll_run_no' => (string) ($payload['payroll_run']['payroll_run_no'] ?? ''),
            'request_no' => (string) ($payload['request_no'] ?? ''),
            'config_snapshot_id' => (string) ($payload['payroll_run']['config_snapshot_id'] ?? ''),
            'finance_request_id' => !empty($response['finance_request_id']) ? (int) $response['finance_request_id'] : null,
            'finance_request_no' => (string) ($response['finance_request_code'] ?? ''),
            'callback_reference' => (string) ($payload['callback']['callback_reference'] ?? $payload['request_no'] ?? ''),
            'finance_status' => $financeStatus,
            'payment_status' => 'processing',
            'payload_json' => json_encode($payload),
            'response_json' => json_encode($response),
            'sent_by_user_id' => $actorUserId,
            'sent_at' => $now,
            'updated_at' => $now,
            'error_message' => null,
            'failed_at' => null,
        ];

        if (!empty($existing)) {
            $this->updateRowsFiltered($table, $row, ['id' => (int) $existing['id'], 'brand_id' => $brandId]);
            return;
        }

        $row['created_at'] = $now;
        $this->insertRowFiltered($table, $row);
    }

    public function sendPayrollToFinance($brandId, int $runId, int $actorUserId): array
    {
        if (!$this->isFinanceAvailableForBrand($brandId)) {
            throw new RuntimeException('Finance integration is not available for this brand. Use the standalone Payment Done workflow.');
        }

        $run = $this->assertRunBelongsToBrand($brandId, $runId);

        if ($this->hasActiveFinanceExport($brandId, $runId)) {
            throw new RuntimeException('This payroll run was already sent to Finance.');
        }

        $status = (string) ($run['status'] ?? '');

        if ($status !== 'locked') {
            throw new RuntimeException('Payroll must be locked before sending to Finance.');
        }

        $bridge = new \App\Services\HRMS\HrmsFinancePayrollBridgeService();
        $result = $bridge->sendPayrollToFinance($brandId, $runId, $actorUserId);
        $payload = $result['payload'] ?? [];
        $response = $result['response'] ?? [];

        $this->saveFinanceExportRow($brandId, $runId, $payload, $response, $actorUserId, !empty($result['duplicate']));
        $financeStatus = !empty($result['duplicate']) ? 'duplicate' : 'received';
        $now = $this->now();

        $verification = is_array($payload['verification_summary'] ?? null) ? $payload['verification_summary'] : [];
        $this->updatePayrollRun($brandId, $runId, [
            'status' => 'sent_to_erp',
            'erp_status' => 'sent',
            'payment_status' => 'processing',
            'finance_request_id' => !empty($response['erp_request_id']) ? (int) $response['erp_request_id'] : (!empty($response['finance_request_id']) ? (int) $response['finance_request_id'] : null),
            'finance_request_no' => (string) ($response['erp_request_no'] ?? $response['finance_request_code'] ?? $payload['request_no'] ?? ''),
            'finance_integration_request_id' => !empty($response['integration_request_id']) ? (int) $response['integration_request_id'] : null,
            'finance_callback_reference' => (string) ($payload['callback']['callback_reference'] ?? $payload['request_no'] ?? ''),
            'bank_credit_total' => $this->money($verification['bank_credit_total'] ?? 0),
            'bank_verified_count' => (int) ($verification['bank_verified_count'] ?? 0),
            'bank_missing_count' => (int) ($verification['bank_missing_count'] ?? 0),
            'updated_by_user_id' => $actorUserId,
            'updated_at' => $now,
        ]);

        $itemsTable = $this->payrollTable('payroll_items');
        $this->executeStatement(
            "UPDATE {$itemsTable} SET erp_status = 'sent', payment_status = 'processing', updated_at = ? WHERE brand_id = ? AND payroll_run_id = ?",
            [$now, $brandId, $runId]
        );

        $this->addPayrollAudit($brandId, $runId, 'payroll.sent_to_finance', 'Payroll sent to Finance', [], [
            'request_no' => $payload['request_no'] ?? '',
            'finance_request_id' => $response['finance_request_id'] ?? null,
            'duplicate' => !empty($result['duplicate']),
        ], $actorUserId);

        return [
            'run_id' => $runId,
            'request_no' => (string) ($payload['request_no'] ?? ''),
            'finance_request_id' => $response['finance_request_id'] ?? null,
            'finance_status' => $financeStatus,
            'duplicate' => !empty($result['duplicate']),
            'export' => $this->getPayrollFinanceExport($brandId, $runId),
            'response' => $response,
        ];
    }

    public function pollPayrollFinanceStatus($brandId, int $runId): array
    {
        $export = $this->getPayrollFinanceExport($brandId, $runId);
        if (empty($export)) {
            throw new RuntimeException('No Finance export found for this payroll run.');
        }

        $bridge = new \App\Services\HRMS\HrmsFinancePayrollBridgeService();
        $status = $bridge->pollFinanceStatus($brandId, (string) ($export['request_no'] ?? ''));

        return $this->applyFinanceStatusUpdate($brandId, $runId, $status, $export);
    }

    public function applyFinanceStatusUpdate($brandId, int $runId, array $financeStatus, ?array $export = null): array
    {
        $export = $export ?: $this->getPayrollFinanceExport($brandId, $runId);
        if (empty($export)) {
            throw new RuntimeException('Finance export row not found.');
        }

        $bridge = new \App\Services\HRMS\HrmsFinancePayrollBridgeService();
        $financeStatus = $bridge->normalizeFinanceStatusPayload($financeStatus);
        $remoteStatus = strtolower(trim((string) ($financeStatus['status'] ?? 'received')));
        $currentExportStatus = strtolower(trim((string) ($export['finance_status'] ?? '')));
        $currentPaymentStatus = strtolower(trim((string) ($export['payment_status'] ?? '')));

        // Poll responses can lag behind callbacks; never downgrade a terminal paid export.
        if (in_array($currentExportStatus, ['paid'], true) || in_array($currentPaymentStatus, ['paid'], true)) {
            if (!in_array($remoteStatus, ['failed', 'rejected', 'cancelled'], true)) {
                $now = $this->now();
                $this->updateRowsFiltered($this->financeExportTable(), [
                    'response_json' => json_encode($financeStatus),
                    'updated_at' => $now,
                ], ['id' => (int) $export['id'], 'brand_id' => $brandId]);

                return [
                    'run_id' => $runId,
                    'finance_status' => $currentExportStatus !== '' ? $currentExportStatus : 'paid',
                    'payment_status' => $currentPaymentStatus !== '' ? $currentPaymentStatus : 'paid',
                    'export' => $this->getPayrollFinanceExport($brandId, $runId),
                    'finance_status_payload' => $financeStatus,
                    'unchanged' => true,
                ];
            }
        }

        $financeExportStatus = 'received';
        $paymentStatus = 'processing';

        if (in_array($remoteStatus, ['paid', 'completed'], true)) {
            $financeExportStatus = 'paid';
            $paymentStatus = 'paid';
        } elseif (in_array($remoteStatus, ['failed', 'rejected', 'cancelled'], true)) {
            $financeExportStatus = 'failed';
            $paymentStatus = 'failed';
        } elseif (in_array($remoteStatus, ['processing', 'pending', 'received'], true)) {
            $financeExportStatus = $remoteStatus === 'processing' ? 'processing' : 'received';
            $paymentStatus = 'processing';
        }

        $now = $this->now();
        $table = $this->financeExportTable();
        $update = [
            'finance_status' => $financeExportStatus,
            'payment_status' => $paymentStatus,
            'response_json' => json_encode($financeStatus),
            'updated_at' => $now,
        ];
        if ($paymentStatus === 'paid') {
            $update['paid_at'] = $now;
        }
        if ($paymentStatus === 'failed') {
            $update['failed_at'] = $now;
            $update['error_message'] = (string) ($financeStatus['message'] ?? 'Finance reported failure.');
        }

        $this->updateRowsFiltered($table, $update, ['id' => (int) $export['id'], 'brand_id' => $brandId]);

        if ($paymentStatus === 'paid') {
            $this->markPayrollPaidFromFinance($brandId, $runId, $financeStatus);
        } elseif ($paymentStatus === 'failed') {
            $this->markPayrollFailedFromFinance($brandId, $runId, $financeStatus);
        } else {
            $this->updatePayrollRun($brandId, $runId, [
                'status' => 'erp_processing',
                'erp_status' => 'processing',
                'payment_status' => 'processing',
                'updated_at' => $now,
            ]);
        }

        return [
            'run_id' => $runId,
            'finance_status' => $financeExportStatus,
            'payment_status' => $paymentStatus,
            'export' => $this->getPayrollFinanceExport($brandId, $runId),
            'remote' => $financeStatus,
        ];
    }

    public function applyFinanceCallback(array $payload): array
    {
        $bridge = new \App\Services\HRMS\HrmsFinancePayrollBridgeService();
        $parsed = $bridge->parseFinanceCallback($payload);
        $reference = (string) ($parsed['callback_reference'] ?? '');
        if ($reference === '') {
            throw new RuntimeException('callback_reference is required.');
        }

        $export = $this->getPayrollFinanceExportByReferenceAnyBrand($reference);
        if (empty($export)) {
            throw new RuntimeException('Finance export not found for callback reference.');
        }

        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($export['brand_id'] ?? '');
        $runId = (int) ($export['payroll_run_id'] ?? 0);
        $now = $this->now();

        $this->updateRowsFiltered($this->financeExportTable(), [
            'callback_json' => json_encode($payload),
            'updated_at' => $now,
        ], ['id' => (int) $export['id']]);

        $statusPayload = array_merge($parsed, [
            'status' => $parsed['status'] !== '' ? $parsed['status'] : ($payload['status'] ?? 'received'),
        ]);

        return $this->applyFinanceStatusUpdate($brandId, $runId, $statusPayload, $export);
    }

    private function markPayrollPaidFromFinance($brandId, int $runId, array $financeStatus): void
    {
        $now = $this->now();
        $bankRef = (string) ($financeStatus['bank_reference_no'] ?? '');

        $this->updatePayrollRun($brandId, $runId, [
            'status' => 'paid',
            'erp_status' => 'accepted',
            'payment_status' => 'paid',
            'payment_reference' => $this->nullIfEmpty($bankRef),
            'updated_at' => $now,
        ]);

        $itemsTable = $this->payrollTable('payroll_items');
        $this->executeStatement(
            "UPDATE {$itemsTable}
             SET payment_status = 'paid', erp_status = 'accepted', erp_reference_no = ?, updated_at = ?
             WHERE brand_id = ? AND payroll_run_id = ?",
            [$bankRef !== '' ? $bankRef : null, $now, $brandId, $runId]
        );

        $this->addPayrollAudit($brandId, $runId, 'payroll.finance_paid', 'Finance confirmed payroll payment', [], $financeStatus, 0);
    }

    private function markPayrollFailedFromFinance($brandId, int $runId, array $financeStatus): void
    {
        $now = $this->now();
        $reason = (string) ($financeStatus['message'] ?? $financeStatus['failure_reason'] ?? 'Finance payment failed.');

        $this->updatePayrollRun($brandId, $runId, [
            'status' => 'failed',
            'erp_status' => 'failed',
            'payment_status' => 'failed',
            'notes' => $reason,
            'updated_at' => $now,
        ]);

        $itemsTable = $this->payrollTable('payroll_items');
        $this->executeStatement(
            "UPDATE {$itemsTable} SET payment_status = 'failed', erp_status = 'failed', failure_reason = ?, updated_at = ? WHERE brand_id = ? AND payroll_run_id = ?",
            [$reason, $now, $brandId, $runId]
        );

        $this->addPayrollAudit($brandId, $runId, 'payroll.finance_failed', 'Finance reported payroll payment failure', [], $financeStatus, 0);
    }
}
