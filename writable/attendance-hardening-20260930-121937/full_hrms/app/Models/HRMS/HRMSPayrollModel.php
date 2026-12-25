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
    ];

    private array $columnCache = [];

    protected function payrollTable(string $key): string
    {
        if (!isset($this->payrollTables[$key])) {
            throw new RuntimeException('Unknown payroll table key: ' . $key);
        }

        return $this->payrollTables[$key];
    }

    public function getPayrollOverview(int $brandId, ?string $month = null): array
    {
        $monthStart = $this->monthStart($month);
        $year = substr($monthStart, 0, 4);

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

        $activeEmployees = (int) ($this->fetchOne(
            "SELECT COUNT(*) AS total
             FROM {$usersTable}
             WHERE brand_id = ? AND user_type = 'employee' AND status = 'active'",
            [$brandId]
        )['total'] ?? 0);

        $salaryStats = $this->fetchOne(
            "SELECT
                COUNT(DISTINCT s.user_id) AS assigned_salary,
                COALESCE(SUM(CASE WHEN s.status = 'active' THEN s.monthly_gross ELSE 0 END), 0) AS monthly_gross_total,
                COALESCE(SUM(CASE WHEN s.status = 'active' THEN s.monthly_ctc ELSE 0 END), 0) AS monthly_ctc_total,
                COALESCE(SUM(CASE WHEN s.status = 'active' AND s.pf_enabled = 1 THEN 1 ELSE 0 END), 0) AS pf_enabled_count,
                COALESCE(SUM(CASE WHEN s.status = 'active' AND s.esi_enabled = 1 THEN 1 ELSE 0 END), 0) AS esi_enabled_count,
                COALESCE(SUM(CASE WHEN s.status = 'active' AND s.tds_enabled = 1 THEN 1 ELSE 0 END), 0) AS tds_enabled_count,
                COALESCE(SUM(CASE WHEN s.status = 'active' AND s.professional_tax_enabled = 1 THEN 1 ELSE 0 END), 0) AS pt_enabled_count
             FROM {$salaryTable} s
             WHERE s.brand_id = ?
               AND s.status = 'active'
               AND s.effective_from <= ?
               AND (s.effective_to IS NULL OR s.effective_to >= ?)",
            [$brandId, $monthStart, $monthStart]
        );

        $attendanceStats = $this->fetchOne(
            "SELECT
                COUNT(DISTINCT user_id) AS attendance_summary_count,
                COUNT(DISTINCT CASE WHEN status = 'locked' THEN user_id END) AS attendance_ready,
                COALESCE(SUM(working_days), 0) AS working_days_total,
                COALESCE(SUM(payable_days), 0) AS payable_days_total,
                COALESCE(SUM(absent_days), 0) AS absent_days_total,
                COALESCE(SUM(late_days), 0) AS late_days_total,
                COALESCE(SUM(total_overtime_minutes), 0) AS overtime_minutes_total,
                COALESCE(AVG(attendance_percentage), 0) AS attendance_percentage
             FROM {$monthlyTable}
             WHERE brand_id = ? AND attendance_month = ?",
            [$brandId, $monthStart]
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
               AND u.status = 'active'
               AND NOT EXISTS (
                    SELECT 1 FROM {$salaryTable} s
                    WHERE s.brand_id = u.brand_id
                      AND s.user_id = u.id
                      AND s.status = 'active'
                      AND s.effective_from <= ?
                      AND (s.effective_to IS NULL OR s.effective_to >= ?)
               )
             ORDER BY u.display_name ASC
             LIMIT 10",
            [$brandId, $monthStart, $monthStart]
        );

        $missingAttendance = $this->fetchAll(
            "SELECT u.id, u.employee_code, u.display_name, b.branch_name, d.department_name, des.designation_name
             FROM {$usersTable} u
             LEFT JOIN {$branchesTable} b ON b.id = u.branch_id
             LEFT JOIN {$departmentsTable} d ON d.id = u.department_id
             LEFT JOIN {$designationsTable} des ON des.id = u.designation_id
             WHERE u.brand_id = ?
               AND u.user_type = 'employee'
               AND u.status = 'active'
               AND NOT EXISTS (
                    SELECT 1 FROM {$monthlyTable} m
                    WHERE m.brand_id = u.brand_id
                      AND m.user_id = u.id
                      AND m.attendance_month = ?
                      AND m.status = 'locked'
               )
             ORDER BY u.display_name ASC
             LIMIT 10",
            [$brandId, $monthStart]
        );

        $departmentSummary = $this->fetchAll(
            "SELECT
                COALESCE(d.department_name, 'No Department') AS department_name,
                COUNT(DISTINCT u.id) AS employee_count,
                COUNT(DISTINCT s.user_id) AS salary_ready,
                COUNT(DISTINCT CASE WHEN m.status = 'locked' THEN m.user_id END) AS attendance_ready,
                COALESCE(SUM(s.monthly_gross), 0) AS gross_total
             FROM {$usersTable} u
             LEFT JOIN {$departmentsTable} d ON d.id = u.department_id
             LEFT JOIN {$salaryTable} s
                    ON s.brand_id = u.brand_id
                   AND s.user_id = u.id
                   AND s.status = 'active'
                   AND s.effective_from <= ?
                   AND (s.effective_to IS NULL OR s.effective_to >= ?)
             LEFT JOIN {$monthlyTable} m
                    ON m.brand_id = u.brand_id
                   AND m.user_id = u.id
                   AND m.attendance_month = ?
             WHERE u.brand_id = ? AND u.user_type = 'employee' AND u.status = 'active'
             GROUP BY COALESCE(d.department_name, 'No Department')
             ORDER BY employee_count DESC, department_name ASC
             LIMIT 6",
            [$monthStart, $monthStart, $monthStart, $brandId]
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
                'label' => 'Attendance Finalization',
                'value' => $attendanceReady . '/' . $activeEmployees,
                'status' => $pendingAttendance > 0 ? 'warning' : 'ok',
                'note' => $pendingAttendance > 0 ? $pendingAttendance . ' employee(s) are missing finalized/locked attendance.' : 'Monthly attendance is finalized and locked for payroll.',
            ],
            [
                'key' => 'draft',
                'label' => 'Payroll Draft',
                'value' => !empty($currentRun) ? $this->labelize($currentRun['status'] ?? 'draft') : 'Not Started',
                'status' => !empty($currentRun) ? 'ok' : ($pendingSalary > 0 || $pendingAttendance > 0 ? 'warning' : 'blocked'),
                'note' => !empty($currentRun) ? 'Draft/run exists for selected month.' : 'Generate draft from Process Payroll.',
            ],
            [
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
            ],
        ];

        $nextAction = $this->buildOverviewNextAction(
            $activeEmployees,
            $pendingSalary,
            $pendingAttendance,
            $currentRun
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

    public function getSalaryStructurePageData(int $brandId): array
    {
        $templatesTable = $this->payrollTable('salary_templates');
        $componentsTable = $this->payrollTable('template_components');
        $salaryTable = $this->payrollTable('salary_structures');
        $usersTable = $this->tableName('users');
        $departmentsTable = $this->tableName('departments');
        $designationsTable = $this->tableName('designations');
        $branchesTable = $this->tableName('branches');
        $userColumns = $this->tableColumns($usersTable);
        $factorUserIdSelect = isset($userColumns['factor_user_id']) ? 'u.factor_user_id' : 'NULL AS factor_user_id';
        $externalUserIdSelect = isset($userColumns['external_user_id']) ? 'u.external_user_id' : 'NULL AS external_user_id';
        $externalEmailSelect = isset($userColumns['external_email']) ? 'u.external_email' : 'NULL AS external_email';

        $templates = $this->fetchAll(
            "SELECT t.*, t.monthly_gross AS gross_monthly,
                    (SELECT COUNT(*) FROM {$salaryTable} s WHERE s.salary_template_id = t.id AND s.brand_id = t.brand_id AND s.status = 'active') AS assigned_employees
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
                    b.branch_name, d.department_name, des.designation_name,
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

        $activeEmployeeCount = count($employees);
        $assignedCount = count(array_filter($structures, function ($row) {
            return ($row['status'] ?? '') === 'active';
        }));

        $monthlyGrossTotal = 0.0;
        $statutoryEnabledCount = 0;
        $recentRevisionCount = 0;
        foreach ($structures as $structure) {
            if (($structure['status'] ?? '') === 'active') {
                $monthlyGrossTotal += (float) ($structure['monthly_gross'] ?? 0);
            }
            if (!empty($structure['pf_enabled']) || !empty($structure['esi_enabled']) || !empty($structure['tds_enabled']) || !empty($structure['professional_tax_enabled'])) {
                $statutoryEnabledCount++;
            }
            if (!empty($structure['updated_at']) && strtotime((string) $structure['updated_at']) >= strtotime('-30 days')) {
                $recentRevisionCount++;
            }
        }

        return [
            'templates' => $templates,
            'templateComponents' => $templateComponents,
            'salaryStructures' => $structures,
            'employees' => $employees,
            'employeeBankAccounts' => $employeeBankAccounts,
            'stats' => [
                'total_templates' => count($templates),
                'assigned_employees' => $assignedCount,
                'pending_mapping' => max(0, $activeEmployeeCount - $assignedCount),
                'active_employees' => $activeEmployeeCount,
                'avg_gross' => $this->averageGross($structures),
                'monthly_gross_total' => $this->money($monthlyGrossTotal),
                'statutory_enabled' => $statutoryEnabledCount,
                'recent_revisions' => $recentRevisionCount,
            ],
        ];
    }


    private function getPayrollBankAccountsForHrmsEmployees(array $employeeRows): array
    {
        $factorIdsByHrmsUser = [];
        foreach ($employeeRows as $row) {
            $hrmsUserId = (int) ($row['user_id'] ?? ($row['id'] ?? 0));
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

        try {
            if (!$this->factorTableExists('user_bank_accounts')) {
                return [];
            }

            $factorIds = array_values(array_unique(array_map('intval', array_values($factorIdsByHrmsUser))));
            $placeholders = implode(',', array_fill(0, count($factorIds), '?'));
            $hasPurposeTable = $this->factorTableExists('user_bank_account_purposes');

            if ($hasPurposeTable) {
                $sql = "SELECT b.id, b.user_id AS factor_user_id, b.account_holder_name, b.bank_name, b.branch_name,
                               b.ifsc_code, b.account_type, b.account_number_masked, b.account_number_last4,
                               b.verification_status, b.allow_payroll_credit, b.verification_document_id,
                               COALESCE(MAX(CASE WHEN p.purpose_code = 'payroll' THEN p.is_primary ELSE 0 END), 0) AS payroll_primary,
                               COALESCE(MAX(CASE WHEN p.purpose_code = 'payroll' THEN p.is_enabled ELSE 0 END), 0) AS payroll_enabled
                        FROM user_bank_accounts b
                        LEFT JOIN user_bank_account_purposes p
                          ON p.bank_account_id = b.id
                         AND p.user_id = b.user_id
                         AND p.purpose_code = 'payroll'
                         AND p.is_enabled = 1
                         AND (p.effective_from IS NULL OR p.effective_from <= CURDATE())
                         AND (p.effective_to IS NULL OR p.effective_to >= CURDATE())
                        WHERE b.user_id IN ({$placeholders})
                          AND b.status = 'active'
                          AND b.deleted = 0
                          AND (b.allow_payroll_credit = 1 OR p.purpose_code = 'payroll')
                        GROUP BY b.id, b.user_id, b.account_holder_name, b.bank_name, b.branch_name,
                                 b.ifsc_code, b.account_type, b.account_number_masked, b.account_number_last4,
                                 b.verification_status, b.allow_payroll_credit, b.verification_document_id
                        ORDER BY b.user_id ASC, payroll_primary DESC, (b.verification_status = 'verified') DESC, b.allow_payroll_credit DESC, b.id DESC";
            } else {
                $sql = "SELECT b.id, b.user_id AS factor_user_id, b.account_holder_name, b.bank_name, b.branch_name,
                               b.ifsc_code, b.account_type, b.account_number_masked, b.account_number_last4,
                               b.verification_status, b.allow_payroll_credit, b.verification_document_id,
                               b.allow_payroll_credit AS payroll_primary,
                               b.allow_payroll_credit AS payroll_enabled
                        FROM user_bank_accounts b
                        WHERE b.user_id IN ({$placeholders})
                          AND b.status = 'active'
                          AND b.deleted = 0
                          AND b.allow_payroll_credit = 1
                        ORDER BY b.user_id ASC, (b.verification_status = 'verified') DESC, b.allow_payroll_credit DESC, b.id DESC";
            }

            $rows = $this->factorDb()->query($sql, $factorIds)->getResultArray();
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
            return [];
        }
    }

    private function attachSelectedPayrollBankAccounts(array &$structures, array $employeeBankAccounts): void
    {
        foreach ($structures as &$structure) {
            $userId = (int) ($structure['user_id'] ?? 0);
            $selectedId = (int) ($structure['payroll_bank_account_id'] ?? 0);
            $accounts = $employeeBankAccounts[$userId] ?? [];
            $selected = $this->pickPayrollBankAccount($accounts, $selectedId);
            $structure['payroll_bank_account'] = $selected;
            $structure['payroll_bank_account_label'] = !empty($selected) ? (string) ($selected['label'] ?? '') : 'Not selected';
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
            $employee['preferred_payroll_bank_account_label'] = !empty($selected) ? (string) ($selected['label'] ?? '') : 'No payroll bank account found';
            $employee['preferred_bank_verification_status'] = !empty($selected) ? (string) ($selected['verification_status'] ?? 'pending') : 'missing';
        }
        unset($employee);
    }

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
        }

        foreach ($accounts as $account) {
            if (!empty($account['payroll_primary'])) {
                return $account;
            }
        }

        return $accounts[0];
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

    public function getProcessPayrollPageData(int $brandId, ?string $month = null): array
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
            'finance_enabled' => !empty(config('HrmsFinance')->enabled),
            'steps' => $this->payrollSteps($run),
            'ui_workflow' => $this->buildPayrollUiWorkflow($brandId, $run ?: null, $financeExport ?: null, 'process'),
            'exit_exclusions' => $exitExclusions,
            'exit_exclusion_count' => count($exitExclusions),
        ];
    }

    public function getPayrollRecordsPageData(int $brandId): array
    {
        $runs = $this->getPayrollRuns($brandId, 30);
        $selectedRun = $runs[0] ?? [];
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
            'finance_enabled' => !empty(config('HrmsFinance')->enabled),
            'stats' => $stats,
            'ui_workflow' => $this->buildPayrollUiWorkflow($brandId, $selectedRun ?: null, $financeExport ?: null, 'records'),
        ];
    }

    public function saveEmployeeSalaryStructure(int $brandId, array $data, int $actorUserId): int
    {
        $salaryTable = $this->payrollTable('salary_structures');
        $usersTable = $this->tableName('users');
        $id = (int) ($data['id'] ?? 0);
        $userId = (int) ($data['user_id'] ?? 0);

        if ($userId <= 0) {
            throw new RuntimeException('Employee is required.');
        }

        $employee = $this->fetchOne("SELECT id, employee_code, display_name FROM {$usersTable} WHERE brand_id = ? AND id = ? LIMIT 1", [$brandId, $userId]);
        if (!$employee) {
            throw new RuntimeException('Selected employee was not found.');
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
                'enabled' => !empty($data['loan_advance_enabled']),
            ],
            'insurance' => [
                'enabled' => !empty($data['insurance_enabled']),
            ],
            'canteen_transport' => [
                'enabled' => !empty($data['canteen_transport_enabled']),
            ],
            'reimbursement' => [
                'enabled' => !empty($data['reimbursement_enabled']),
            ],
            'leave_encashment' => [
                'enabled' => !empty($data['leave_encashment_enabled']),
            ],
            'minimum_wage_check' => [
                'enabled' => !empty($data['minimum_wage_check_enabled']),
                'monthly_minimum' => $this->money($data['minimum_wage_monthly'] ?? 0),
            ],
        ];

        $structureName = trim((string) ($data['structure_name'] ?? ''));
        if ($structureName === '') {
            $structureName = 'Salary - ' . (string) ($employee['display_name'] ?? ('Employee ' . $userId));
        }

        $row = [
            'brand_id' => $brandId,
            'user_id' => $userId,
            'payroll_bank_account_id' => !empty($data['payroll_bank_account_id']) ? (int) $data['payroll_bank_account_id'] : null,
            'payroll_payment_mode' => trim((string) ($data['payroll_payment_mode'] ?? 'bank_transfer')) ?: 'bank_transfer',
            'bank_verification_required' => array_key_exists('bank_verification_required', $data) ? (!empty($data['bank_verification_required']) ? 1 : 0) : 1,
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
            'effective_from' => $this->dateOrToday($data['effective_from'] ?? null),
            'effective_to' => $this->nullIfEmpty($data['effective_to'] ?? null),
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
        $newId = $this->insertRowFiltered($salaryTable, $row);
        $this->addPayrollAudit($brandId, 0, 'salary_structure.created', 'Salary structure created', [], $row, $actorUserId);

        return $newId;
    }

    public function generatePayrollDraft(int $brandId, string $month, int $actorUserId): int
    {
        $monthStart = $this->monthStart($month);
        $attendanceReadiness = (new HRMSAttendanceModel())->getMonthlyPayrollReadiness($brandId, $monthStart);
        if (empty($attendanceReadiness['locked'])) {
            throw new RuntimeException('Finalize and lock Monthly Attendance before generating payroll. ' . (string) ($attendanceReadiness['message'] ?? ''));
        }
        $run = $this->getPayrollRunByMonth($brandId, $monthStart);

        if ($run && in_array($run['status'] ?? '', ['locked', 'sent_to_erp', 'erp_processing', 'paid', 'partially_paid', 'completed'], true)) {
            throw new RuntimeException('This payroll run is locked or already paid. Reopen/cancel it before recalculating.');
        }

        if ($run) {
            $runId = (int) $run['id'];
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
        $totals = [
            'employees' => 0,
            'gross' => 0.0,
            'deductions' => 0.0,
            'employer' => 0.0,
            'bonus' => 0.0,
            'overtime' => 0.0,
            'net' => 0.0,
        ];

        $seenUserIds = [];

        foreach ($employees as $employee) {
            $userId = (int) ($employee['id'] ?? 0);
            if ($userId <= 0 || isset($seenUserIds[$userId])) {
                continue;
            }
            $seenUserIds[$userId] = true;

            $calc = $this->calculateEmployeePayroll($employee, $monthStart);
            $itemId = $this->insertPayrollRunItem($brandId, $runId, $employee, $calc);
            $this->insertPayrollComponents($brandId, $runId, $itemId, (int) $employee['id'], $calc['components']);

            $totals['employees']++;
            $totals['gross'] += $calc['earned_gross'];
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

        $this->addPayrollAudit($brandId, $runId, 'payroll.generated', 'Payroll draft generated', [], $totals, $actorUserId);

        return $runId;
    }

    public function submitPayrollForApproval(int $brandId, int $runId, int $actorUserId): bool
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

    public function approvePayroll(int $brandId, int $runId, int $actorUserId): bool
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

    public function lockPayroll(int $brandId, int $runId, int $actorUserId): bool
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

        $ok = $this->updatePayrollRun($brandId, $runId, [
            'status' => 'locked',
            'locked_by_user_id' => $actorUserId,
            'locked_at' => $this->now(),
            'updated_by_user_id' => $actorUserId,
            'updated_at' => $this->now(),
        ]);
        $this->addPayrollAudit($brandId, $runId, 'payroll.locked', 'Payroll locked', [], [], $actorUserId);
        return $ok;
    }

    public function completeDemoPayment(int $brandId, int $runId, string $demoMode, int $actorUserId): bool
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

    public function sendPayrollToMockErp(int $brandId, int $runId, string $simulationMode, int $actorUserId): int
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

    public function finishMockErpExport(int $brandId, int $exportId, string $simulationMode, int $actorUserId): bool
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

    public function retryFailedErpItems(int $brandId, int $exportId, int $actorUserId): bool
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

    public function generatePayslips(int $brandId, int $runId, int $actorUserId): int
    {
        $run = $this->assertRunBelongsToBrand($brandId, $runId);
        $runPaymentStatus = strtolower(trim((string) ($run['payment_status'] ?? 'pending')));
        if (!in_array($runPaymentStatus, ['paid', 'partially_paid'], true)) {
            throw new RuntimeException('Payslips can only be generated after payroll payment is confirmed.');
        }

        $items = $this->getPayrollRunItems($brandId, $runId, 10000);
        $payslipTable = $this->payrollTable('payslips');
        $count = 0;

        foreach ($items as $item) {
            $paymentStatus = $item['payment_status'] ?? 'pending';
            if (in_array($paymentStatus, ['failed', 'skipped', 'on_hold'], true)) {
                // Failed items stay blocked until retry succeeds.
                continue;
            }

            $existing = $this->fetchOne("SELECT id FROM {$payslipTable} WHERE brand_id = ? AND payroll_run_item_id = ? LIMIT 1", [$brandId, (int) $item['id']]);
            $payslipNo = 'PS-' . date('Ym', strtotime($run['payroll_month'])) . '-' . str_pad((string) $item['user_id'], 5, '0', STR_PAD_LEFT);
            $components = $this->getPayrollItemComponents($brandId, (int) $item['id']);
            $snapshot = $this->buildPayslipHtmlSnapshot($brandId, $run, $item, $components);

            $row = [
                'brand_id' => $brandId,
                'payroll_run_id' => $runId,
                'payroll_run_item_id' => (int) $item['id'],
                'user_id' => (int) $item['user_id'],
                'payslip_number' => $payslipNo,
                'payslip_month' => $run['payroll_month'],
                'html_snapshot' => $snapshot,
                'pdf_path' => null,
                'status' => 'generated',
                'generated_by_user_id' => $actorUserId,
                'generated_at' => $this->now(),
                'updated_at' => $this->now(),
            ];

            if ($existing) {
                $this->updateRowsFiltered($payslipTable, $row, ['id' => (int) $existing['id'], 'brand_id' => $brandId]);
            } else {
                $row['created_at'] = $this->now();
                $this->insertRowFiltered($payslipTable, $row);
            }

            $count++;
        }

        $this->addPayrollAudit($brandId, $runId, 'payslips.generated', 'Payslips generated', [], ['count' => $count], $actorUserId);

        return $count;
    }

    public function releasePayslips(int $brandId, int $runId, int $actorUserId): int
    {
        $payslipTable = $this->payrollTable('payslips');
        $ok = $this->executeStatement(
            "UPDATE {$payslipTable} SET status = 'released', released_by_user_id = ?, released_at = ?, updated_at = ? WHERE brand_id = ? AND payroll_run_id = ? AND status = 'generated'",
            [$actorUserId, $this->now(), $this->now(), $brandId, $runId]
        );

        $count = (int) ($this->fetchOne("SELECT COUNT(*) AS total FROM {$payslipTable} WHERE brand_id = ? AND payroll_run_id = ? AND status = 'released'", [$brandId, $runId])['total'] ?? 0);
        $this->addPayrollAudit($brandId, $runId, 'payslips.released', 'Payslips released', [], ['released_count' => $count], $actorUserId);

        return $count;
    }

    public function getPayrollRunByMonth(int $brandId, string $month): array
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

    public function getPayrollRunById(int $brandId, int $runId): array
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

    public function getPayrollRuns(int $brandId, int $limit = 20): array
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

    public function getLatestPayrollRun(int $brandId): array
    {
        $runs = $this->getPayrollRuns($brandId, 1);
        return $runs[0] ?? [];
    }

    public function getPayrollRunItems(int $brandId, int $runId, int $limit = 100): array
    {
        $itemsTable = $this->payrollTable('payroll_items');
        $branchesTable = $this->tableName('branches');
        $departmentsTable = $this->tableName('departments');
        $designationsTable = $this->tableName('designations');
        $limit = $this->safeLimit($limit, 100, 10000);

        return $this->fetchAll(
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
             WHERE i.brand_id = ? AND i.payroll_run_id = ?
             ORDER BY i.employee_name_snapshot ASC
             LIMIT ?",
            [$brandId, $runId, $limit]
        );
    }

    public function getPayrollItemComponents(int $brandId, int $runItemId): array
    {
        $table = $this->payrollTable('payroll_item_components');
        return $this->fetchAll("SELECT * FROM {$table} WHERE brand_id = ? AND payroll_run_item_id = ? ORDER BY id ASC", [$brandId, $runItemId]);
    }

    public function getPayslips(int $brandId, int $runId, int $limit = 100): array
    {
        $table = $this->payrollTable('payslips');
        $itemsTable = $this->payrollTable('payroll_items');
        $limit = $this->safeLimit($limit, 100, 10000);

        return $this->fetchAll(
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
    }

    public function getPayslipDetail(int $brandId, int $payslipId): array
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
        if ($htmlSnapshot === '' && !empty($run) && !empty($item)) {
            $htmlSnapshot = $this->buildPayslipHtmlSnapshot($brandId, $run, $item, $components);
        }

        return [
            'payslip' => $payslip,
            'run' => $run,
            'item' => $item,
            'components' => $components,
            'html_snapshot' => $htmlSnapshot,
        ];
    }

    public function getPayrollRunItemById(int $brandId, int $runItemId): array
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

    public function getPayrollErpExports(int $brandId, int $runId): array
    {
        $table = $this->payrollTable('erp_exports');
        return $this->fetchAll("SELECT * FROM {$table} WHERE brand_id = ? AND payroll_run_id = ? ORDER BY id DESC", [$brandId, $runId]);
    }

    public function getErpExportById(int $brandId, int $exportId): array
    {
        $table = $this->payrollTable('erp_exports');
        return $this->fetchOne("SELECT * FROM {$table} WHERE brand_id = ? AND id = ? LIMIT 1", [$brandId, $exportId]);
    }

    private function getPayrollEligibleEmployees(int $brandId, string $monthStart): array
    {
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
            "SELECT u.id, u.employee_code, u.display_name, u.branch_id, u.department_id, u.designation_id,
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
                    COALESCE(ms.total_overtime_minutes, 0) AS total_overtime_minutes,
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
                      AND s2.effective_from <= ?
                      AND (s2.effective_to IS NULL OR s2.effective_to >= ?)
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
             WHERE u.brand_id = ? AND u.user_type = 'employee' AND u.status = 'active'
             " . \App\Services\HRMS\ExitManagementV2\ExitPayrollEligibility::notExcludedSql() . "
             ORDER BY u.display_name ASC",
            [$monthStart, $monthStart, $monthStart, $brandId]
        );
    }

    private function calculateEmployeePayroll(array $employee, string $monthStart): array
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

        if ($payableDays <= 0 && $monthlyGross > 0 && (int) ($employee['attendance_summary_id'] ?? 0) <= 0) {
            // Demo-friendly fallback only when no monthly attendance summary exists.
            // A calculated summary with zero payable days can be a legitimate
            // all-LOP / all-absence month and must never be converted to full pay.
            $payableDays = $workingDays;
        }

        // Attendance supplies explicit payroll units. Payroll converts those
        // units to money exactly once: full monthly gross minus LOP, plus only
        // manager/HR-approved overtime. This avoids the old double deduction
        // caused by both gross proration and a second LOP deduction.
        $earnedGross = $monthlyGross;
        $lateDays = (float) ($employee['late_days'] ?? 0);
        $absentDays = (float) ($employee['absent_days'] ?? 0);
        $halfDays = (float) ($employee['half_days'] ?? 0);
        $lopDays = max(0.0, (float) ($employee['lop_days'] ?? ($absentDays + ($halfDays * 0.5))));
        $approvedOvertimeMinutes = max(0, (int) ($employee['approved_overtime_minutes'] ?? 0));
        $fullDayOvertimeDays = max(0.0, (float) ($employee['full_day_overtime_days'] ?? 0));
        $weightedOvertimeMinutes = max(0.0, (float) ($employee['weighted_overtime_minutes'] ?? $approvedOvertimeMinutes));
        $weightedFullDayOvertimeDays = max(0.0, (float) ($employee['weighted_full_day_overtime_days'] ?? $fullDayOvertimeDays));
        $overtimeMinutes = $approvedOvertimeMinutes;
        $moneyRates = \App\Services\HRMS\Payroll\PayrollAttendanceMoneyHelper::rates($monthlyGross, $workingDays);
        $perDay = (float) $moneyRates['per_day'];
        $perMinute = (float) $moneyRates['per_minute'];

        $statutory = $this->jsonDecode($employee['statutory_config_json'] ?? null);
        $componentConfig = $this->jsonDecode($employee['component_config_json'] ?? null);
        $extraEarnings = $componentConfig['earnings'] ?? [];
        $extraDeductions = $componentConfig['deductions'] ?? [];

        // Keep PF Basic + DA behavior aligned with the salary-structure configuration.
        $statutory['salary_da_amount'] = $this->money($extraEarnings['da_amount'] ?? 0);
        $pf = $this->calculatePf($employee, $statutory, $basic, $allowance);
        $vpf = $this->calculateVpf($employee, $statutory, $basic, $allowance);
        $esi = $this->calculateEsi($employee, $statutory, $earnedGross);
        $pt = $this->calculateProfessionalTax($employee, $statutory);
        $lwf = $this->calculateLwf($statutory);
        $tds = $this->calculateTds($employee, $statutory);
        $gratuity = $this->calculateGratuity($statutory, $basic);
        $statutoryBonus = $this->calculateStatutoryBonus($statutory);

        // Late/half-day classification belongs to Attendance policy. Payroll must
        // not invent an extra hard-coded late penalty on top of finalized LOP.
        $lopDeduction = \App\Services\HRMS\Payroll\PayrollAttendanceMoneyHelper::lopAmount($lopDays, $perDay);
        $lateDeduction = 0.0;
        $hourlyOtAmount = \App\Services\HRMS\Payroll\PayrollAttendanceMoneyHelper::hourlyOtAmount($weightedOvertimeMinutes, $perMinute);
        $fullDayOtAmount = \App\Services\HRMS\Payroll\PayrollAttendanceMoneyHelper::fullDayOtAmount($weightedFullDayOvertimeDays, $perDay);
        $overtimeAmount = !empty($employee['overtime_enabled']) ? $this->money($hourlyOtAmount + $fullDayOtAmount) : 0.0;
        $bonus = !empty($employee['bonus_enabled']) ? $statutoryBonus['employee_bonus'] : 0.0;
        $reimbursement = !empty($statutory['reimbursement']['enabled']) ? $this->money($extraEarnings['reimbursement_amount'] ?? 0) : 0.0;
        $leaveEncashment = !empty($statutory['leave_encashment']['enabled']) ? $this->money($extraEarnings['leave_encashment_amount'] ?? 0) : 0.0;
        $unusedClReward = !empty($employee['unused_cl_reward_enabled']) ? $this->money($statutory['unused_cl_reward']['monthly_amount'] ?? 0) : 0.0;

        $loanAdvance = !empty($statutory['loan_advance']['enabled']) ? $this->money($extraDeductions['loan_advance_amount'] ?? 0) : 0.0;
        $insurance = !empty($statutory['insurance']['enabled']) ? $this->money($extraDeductions['insurance_amount'] ?? 0) : 0.0;
        $canteenTransport = !empty($statutory['canteen_transport']['enabled']) ? $this->money($extraDeductions['canteen_transport_amount'] ?? 0) : 0.0;
        $otherDeduction = $this->money($extraDeductions['other_deduction_amount'] ?? 0);

        $employeeDeductions = $pf['employee'] + $vpf + $esi['employee'] + $pt + $lwf['employee'] + $tds + $loanAdvance + $insurance + $canteenTransport + $otherDeduction + $lopDeduction + $lateDeduction;
        $employerContributions = $pf['employer'] + $esi['employer'] + $lwf['employer'] + $gratuity + $statutoryBonus['employer_provision'];
        $net = $this->money($earnedGross + $overtimeAmount + $bonus + $reimbursement + $leaveEncashment + $unusedClReward - $employeeDeductions);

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

        return [
            'working_days' => $workingDays,
            'payable_days' => $payableDays,
            'monthly_gross' => $monthlyGross,
            'earned_gross' => $earnedGross,
            'employee_pf' => $pf['employee'],
            'employer_pf' => $pf['employer'],
            'employee_esi' => $esi['employee'],
            'employer_esi' => $esi['employer'],
            'professional_tax' => $pt,
            'tds' => $tds,
            'lop_deduction' => $lopDeduction,
            'late_deduction' => $lateDeduction,
            'overtime_amount' => $overtimeAmount,
            'bonus_total' => $this->money($bonus + $unusedClReward),
            'employee_deductions_total' => $this->money($employeeDeductions),
            'employer_contribution_total' => $this->money($employerContributions),
            'employer_contributions_total' => $this->money($employerContributions),
            'net_payable' => $net,
            'components' => $components,
            'calculation' => [
                'month' => $monthStart,
                'working_days' => $workingDays,
                'payable_days' => $payableDays,
                'late_days' => $lateDays,
                'absent_days' => $absentDays,
                'half_days' => $halfDays,
                'lop_days' => $lopDays,
                'approved_overtime_minutes' => $approvedOvertimeMinutes,
                'full_day_overtime_days' => $fullDayOvertimeDays,
                'weighted_overtime_minutes' => $weightedOvertimeMinutes,
                'weighted_full_day_overtime_days' => $weightedFullDayOvertimeDays,
                'overtime_minutes' => $overtimeMinutes,
                'statutory_config' => $statutory,
                'component_config' => $componentConfig,
            ],
        ];
    }

    private function calculatePf(array $employee, array $statutory, float $basic, float $allowance = 0.0): array
    {
        if (empty($employee['pf_enabled'])) {
            return ['employee' => 0.0, 'employer' => 0.0];
        }

        $config = $statutory['pf'] ?? [];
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
        if (empty($employee['pf_enabled']) || empty($statutory['vpf']['enabled'])) {
            return 0.0;
        }

        $config = $statutory['vpf'] ?? [];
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

        $config = $statutory['esi'] ?? [];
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

        $config = $statutory['professional_tax'] ?? [];
        return $this->money($config['monthly_amount'] ?? 200);
    }

    private function calculateLwf(array $statutory): array
    {
        $config = $statutory['lwf'] ?? [];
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

        $config = $statutory['tds'] ?? [];
        return $this->money($config['monthly_amount'] ?? 0);
    }

    private function calculateGratuity(array $statutory, float $basic): float
    {
        $config = $statutory['gratuity'] ?? [];
        if (empty($config['enabled'])) {
            return 0.0;
        }

        $rate = (float) ($config['rate'] ?? 4.81);
        return $this->money($basic * ($rate / 100));
    }

    private function calculateStatutoryBonus(array $statutory): array
    {
        $config = $statutory['statutory_bonus'] ?? [];
        if (empty($config['enabled'])) {
            return ['employee_bonus' => 0.0, 'employer_provision' => 0.0];
        }

        $amount = $this->money($config['monthly_amount'] ?? 0);
        return ['employee_bonus' => $amount, 'employer_provision' => $amount];
    }

    private function insertPayrollRun(int $brandId, string $monthStart, int $actorUserId): int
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

    private function insertPayrollRunItem(int $brandId, int $runId, array $employee, array $calc): int
    {
        $table = $this->payrollTable('payroll_items');

        return $this->insertRowFiltered($table, [
            'brand_id' => $brandId,
            'payroll_run_id' => $runId,
            'user_id' => (int) $employee['id'],
            'salary_structure_id' => !empty($employee['salary_structure_id']) ? (int) $employee['salary_structure_id'] : null,
            'payroll_bank_account_id' => !empty($employee['payroll_bank_account_id']) ? (int) $employee['payroll_bank_account_id'] : null,
            'payment_mode' => trim((string) ($employee['payroll_payment_mode'] ?? 'bank_transfer')) ?: 'bank_transfer',
            'bank_verification_status' => !empty($employee['payroll_bank_account_id']) ? 'pending' : 'missing',
            'employee_code_snapshot' => $employee['employee_code'] ?? null,
            'employee_name_snapshot' => $employee['display_name'] ?? 'Employee',
            'branch_id' => !empty($employee['branch_id']) ? (int) $employee['branch_id'] : null,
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
            'gross_earnings' => $calc['earned_gross'],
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

    private function insertPayrollComponents(int $brandId, int $runId, int $itemId, int $userId, array $components): void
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

    private function insertErpExportItem(int $brandId, int $exportId, int $runId, array $item, string $status, ?string $failureReason): int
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

    private function clearPayrollRunItems(int $brandId, int $runId): void
    {
        $componentTable = $this->payrollTable('payroll_item_components');
        $itemsTable = $this->payrollTable('payroll_items');
        $this->executeStatement("DELETE FROM {$componentTable} WHERE brand_id = ? AND payroll_run_id = ?", [$brandId, $runId]);
        $this->executeStatement("DELETE FROM {$itemsTable} WHERE brand_id = ? AND payroll_run_id = ?", [$brandId, $runId]);
    }

    private function updatePayrollRun(int $brandId, int $runId, array $data): bool
    {
        $table = $this->payrollTable('payroll_runs');
        return $this->updateRowsFiltered($table, $data, ['brand_id' => $brandId, 'id' => $runId]);
    }

    private function assertRunBelongsToBrand(int $brandId, int $runId): array
    {
        $run = $this->getPayrollRunById($brandId, $runId);
        if (!$run) {
            throw new RuntimeException('Payroll run not found.');
        }
        return $run;
    }

    private function payrollRecordStats(int $brandId): array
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

    private function payrollSteps(array $run = []): array
    {
        $financeEnabled = !empty(config('HrmsFinance')->enabled);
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
                ['key' => 'payment', 'label' => 'Demo Payment', 'icon' => 'wallet-cards'],
                ['key' => 'payslip', 'label' => 'Payslips', 'icon' => 'file-badge-2'],
            ];

            $currentIndex = 0;
            if (in_array($status, ['draft', 'calculated', 'approved', 'locked', 'reopened', 'pending_approval'], true)) {
                $currentIndex = 1;
            } elseif (in_array($status, ['paid', 'partially_paid'], true)) {
                $currentIndex = 3;
            } elseif (in_array($status, ['sent_to_erp', 'erp_processing'], true)) {
                $currentIndex = 2;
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

    private function addPayrollAudit(int $brandId, int $runId, string $actionKey, string $label, array $oldData, array $newData, int $actorUserId): int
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

    private function buildPayslipHtmlSnapshot(int $brandId, array $run, array $item, array $components = []): string
    {
        if (empty($components) && !empty($item['id'])) {
            $components = $this->getPayrollItemComponents($brandId, (int) $item['id']);
        }

        $esc = static function ($value): string {
            return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        };
        $fmt = static function ($value): string {
            return number_format((float) $value, 2);
        };

        $runCode = (string) ($run['run_code'] ?? $run['payroll_code'] ?? '');
        $employeeName = (string) ($item['display_name_snapshot'] ?? $item['employee_name_snapshot'] ?? 'Employee');
        $employeeCode = (string) ($item['employee_code'] ?? $item['employee_code_snapshot'] ?? '');
        $department = (string) ($item['department_name'] ?? '');
        $designation = (string) ($item['designation_name'] ?? '');
        $branch = (string) ($item['branch_name'] ?? '');
        $monthLabel = $this->monthLabel($run['payroll_month'] ?? '');
        $paymentRef = (string) ($item['erp_reference_no'] ?? $run['payment_reference'] ?? '');

        $earnings = [];
        $deductions = [];
        $employer = [];
        foreach ($components as $component) {
            $amount = (float) ($component['amount'] ?? 0);
            if ($amount <= 0) {
                continue;
            }
            $type = strtolower(trim((string) ($component['component_type'] ?? $component['type'] ?? 'earning')));
            $row = [
                'name' => (string) ($component['component_name'] ?? $component['name'] ?? 'Component'),
                'amount' => $amount,
            ];
            if ($type === 'deduction') {
                $deductions[] = $row;
            } elseif ($type === 'employer_contribution') {
                $employer[] = $row;
            } else {
                $earnings[] = $row;
            }
        }

        $renderRows = static function (array $rows) use ($esc, $fmt): string {
            if (empty($rows)) {
                return '<tr><td colspan="2" style="padding:8px;color:#64748b;">—</td></tr>';
            }
            $html = '';
            foreach ($rows as $row) {
                $html .= '<tr>'
                    . '<td style="padding:6px 8px;border-bottom:1px solid #e2e8f0;">' . $esc($row['name']) . '</td>'
                    . '<td style="padding:6px 8px;border-bottom:1px solid #e2e8f0;text-align:right;">₹' . $fmt($row['amount']) . '</td>'
                    . '</tr>';
            }
            return $html;
        };

        $tableStyle = 'width:100%;border-collapse:collapse;font-size:13px;';
        $sectionStyle = 'margin-top:16px;';
        $headingStyle = 'margin:0 0 8px;font-size:13px;font-weight:700;color:#0f172a;text-transform:uppercase;letter-spacing:0.04em;';

        $html = '<div class="payslip-snapshot" style="font-family:system-ui,-apple-system,sans-serif;color:#0f172a;line-height:1.45;">'
            . '<div style="border-bottom:2px solid #0f172a;padding-bottom:12px;margin-bottom:16px;">'
            . '<div style="font-size:11px;font-weight:600;color:#64748b;text-transform:uppercase;letter-spacing:0.06em;">Salary Payslip</div>'
            . '<h1 style="margin:6px 0 0;font-size:20px;font-weight:700;">' . $esc($employeeName) . '</h1>'
            . '<div style="margin-top:6px;font-size:12px;color:#475569;">'
            . $esc($employeeCode !== '' ? $employeeCode : 'Employee')
            . ($designation !== '' ? ' · ' . $esc($designation) : '')
            . ($department !== '' ? ' · ' . $esc($department) : '')
            . ($branch !== '' ? ' · ' . $esc($branch) : '')
            . '</div>'
            . '</div>'
            . '<div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px 16px;font-size:12px;margin-bottom:4px;">'
            . '<div><span style="color:#64748b;">Payroll Month</span><br><strong>' . $esc($monthLabel) . '</strong></div>'
            . '<div><span style="color:#64748b;">Run No</span><br><strong>' . $esc($runCode !== '' ? $runCode : '—') . '</strong></div>'
            . '<div><span style="color:#64748b;">Working Days</span><br><strong>' . $esc((string) ($item['working_days'] ?? '—')) . '</strong></div>'
            . '<div><span style="color:#64748b;">Payable Days</span><br><strong>' . $esc((string) ($item['payable_days'] ?? '—')) . '</strong></div>'
            . '<div><span style="color:#64748b;">Present / Absent</span><br><strong>' . $esc((string) ($item['present_days'] ?? 0)) . ' / ' . $esc((string) ($item['absent_days'] ?? 0)) . '</strong></div>'
            . '<div><span style="color:#64748b;">Overtime (mins)</span><br><strong>' . $esc((string) ($item['total_overtime_minutes'] ?? 0)) . '</strong></div>'
            . '</div>'
            . '<div style="' . $sectionStyle . '"><h2 style="' . $headingStyle . '">Earnings</h2>'
            . '<table style="' . $tableStyle . '"><tbody>' . $renderRows($earnings) . '</tbody></table></div>'
            . '<div style="' . $sectionStyle . '"><h2 style="' . $headingStyle . '">Deductions</h2>'
            . '<table style="' . $tableStyle . '"><tbody>' . $renderRows($deductions) . '</tbody></table></div>';

        if (!empty($employer)) {
            $html .= '<div style="' . $sectionStyle . '"><h2 style="' . $headingStyle . '">Employer Contributions</h2>'
                . '<table style="' . $tableStyle . '"><tbody>' . $renderRows($employer) . '</tbody></table></div>';
        }

        $gross = (float) ($item['earned_gross'] ?? $item['gross_earnings'] ?? 0);
        $deductionTotal = (float) ($item['employee_deductions_total'] ?? $item['employee_deduction_total'] ?? 0);
        $net = (float) ($item['net_payable'] ?? 0);

        $html .= '<div style="margin-top:20px;padding-top:14px;border-top:2px solid #0f172a;">'
            . '<table style="' . $tableStyle . '"><tbody>'
            . '<tr><td style="padding:6px 8px;">Gross Earnings</td><td style="padding:6px 8px;text-align:right;">₹' . $fmt($gross) . '</td></tr>'
            . '<tr><td style="padding:6px 8px;">Total Deductions</td><td style="padding:6px 8px;text-align:right;">₹' . $fmt($deductionTotal) . '</td></tr>'
            . '<tr><td style="padding:10px 8px;font-size:15px;font-weight:700;">Net Payable</td><td style="padding:10px 8px;text-align:right;font-size:15px;font-weight:700;">₹' . $fmt($net) . '</td></tr>'
            . '</tbody></table>';

        if ($paymentRef !== '') {
            $html .= '<div style="margin-top:10px;font-size:12px;color:#475569;">Payment Reference: <strong>' . $esc($paymentRef) . '</strong></div>';
        }

        $html .= '</div></div>';

        return $html;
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


    public function getPayrollReviewPageData(int $brandId, array $filters = []): array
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
            'finance_enabled' => config('HrmsFinance')->enabled ?? false,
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

    public function getPayrollReviewRuns(int $brandId, array $filters = [], int $limit = 30): array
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

    public function getPayrollReviewRunStats(int $brandId, int $runId): array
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

    public function getPayrollReviewRunItems(int $brandId, int $runId, array $filters = [], int $limit = 500): array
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
            $params[] = (int) $filters['branch_id'];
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

        return $this->fetchAll(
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
    }

    public function getPayrollReviewComponentSummary(int $brandId, int $runId): array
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

    public function getPayrollReviewLatestExport(int $brandId, int $runId): array
    {
        $exportsTable = $this->payrollTable('erp_exports');
        return $this->fetchOne(
            "SELECT * FROM {$exportsTable} WHERE brand_id = ? AND payroll_run_id = ? ORDER BY id DESC LIMIT 1",
            [$brandId, $runId]
        ) ?: [];
    }

    public function getPayrollReviewMonthAdjustments(int $brandId, string $payrollMonth): array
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

    public function getPayrollReviewPrerequisites(int $brandId, string $payrollMonth): array
    {
        $usersTable = $this->tableName('users');
        $salaryTable = $this->payrollTable('salary_structures');
        $monthlyTable = $this->payrollTable('monthly_attendance');
        $month = $this->monthStart($payrollMonth);

        $activeEmployees = $this->fetchOne("SELECT COUNT(*) AS total FROM {$usersTable} WHERE brand_id = ? AND user_type = 'employee' AND status = 'active'", [$brandId]);
        $salaryEmployees = $this->fetchOne(
            "SELECT COUNT(DISTINCT user_id) AS total
             FROM {$salaryTable}
             WHERE brand_id = ? AND status = 'active' AND effective_from <= ? AND (effective_to IS NULL OR effective_to >= ?)",
            [$brandId, $month, $month]
        );
        $attendanceEmployees = $this->fetchOne(
            "SELECT
                COUNT(DISTINCT user_id) AS total,
                COUNT(DISTINCT CASE WHEN status = 'locked' THEN user_id END) AS locked_total
             FROM {$monthlyTable}
             WHERE brand_id = ? AND attendance_month = ? AND status IN ('calculated','locked')",
            [$brandId, $month]
        );

        $active = (int) ($activeEmployees['total'] ?? 0);
        $salary = (int) ($salaryEmployees['total'] ?? 0);
        $attendance = (int) ($attendanceEmployees['total'] ?? 0);
        $lockedAttendance = (int) ($attendanceEmployees['locked_total'] ?? 0);
        try {
            $attendanceReadiness = (new HRMSAttendanceModel())->getMonthlyPayrollReadiness($brandId, $month);
        } catch (\Throwable $e) {
            $attendanceReadiness = array(
                'ready' => false,
                'locked' => false,
                'unresolved_cases' => 0,
                'missing_summaries' => max(0, $active - $attendance),
            );
        }

        return [
            'active_employees' => $active,
            'employees_with_salary' => $salary,
            'employees_with_attendance_summary' => $attendance,
            'employees_with_finalized_attendance' => $lockedAttendance,
            'employees_without_salary' => max(0, $active - $salary),
            'employees_without_attendance_summary' => max(0, $active - $attendance),
            'employees_without_finalized_attendance' => max(0, $active - $lockedAttendance),
            'attendance_ready_for_finalization' => !empty($attendanceReadiness['ready']),
            'attendance_finalized' => !empty($attendanceReadiness['locked']),
            'attendance_unresolved_cases' => (int) ($attendanceReadiness['unresolved_items'] ?? 0),
            'attendance_pending_corrections' => (int) ($attendanceReadiness['pending_corrections'] ?? 0),
            'attendance_pending_requests' => (int) ($attendanceReadiness['pending_leave_ot_requests'] ?? 0),
            'attendance_pending_ot_finalization' => (int) ($attendanceReadiness['authorized_ot_awaiting_finalization'] ?? 0),
        ];
    }

    public function getPayrollReviewLookups(int $brandId): array
    {
        $branchesTable = $this->tableName('branches');
        $departmentsTable = $this->tableName('departments');

        return [
            'branches' => $this->fetchAll("SELECT id, branch_name, branch_code FROM {$branchesTable} WHERE brand_id = ? AND status = 'active' ORDER BY branch_name ASC", [$brandId]),
            'departments' => $this->fetchAll("SELECT id, branch_id, department_name, department_code FROM {$departmentsTable} WHERE brand_id = ? AND status = 'active' ORDER BY department_name ASC", [$brandId]),
        ];
    }

    private function resolvePayrollReviewRun(int $brandId, array $filters, array $runs): array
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
            'branch_id' => (int) ($filters['branch_id'] ?? 0),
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

    private function buildOverviewNextAction(int $activeEmployees, int $pendingSalary, int $pendingAttendance, ?array $currentRun): array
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

        if ($pendingAttendance > 0) {
            return [
                'label' => 'Complete monthly attendance',
                'description' => $pendingAttendance . ' employee(s) need monthly attendance summary for this payroll month.',
                'target' => 'monthly-attendance',
                'icon' => 'calendar-check',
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
                'description' => 'Generate or recalculate the draft, review employee results, then lock and hand off to Finance from Process Payroll.',
                'target' => 'process-payroll',
                'icon' => 'calculator',
                'tone' => 'primary',
            ];
        }

        if (in_array($status, ['approved', 'locked', 'sent_to_erp', 'erp_processing', 'erp_confirmed'], true)) {
            return [
                'label' => 'Continue payroll processing',
                'description' => 'Review the calculated payroll, lock the run, and continue the Finance handoff from Process Payroll.',
                'target' => 'process-payroll',
                'icon' => 'calculator',
                'tone' => 'primary',
            ];
        }

        return $nextAction;
    }

    public function buildPayrollUiWorkflow(int $brandId, ?array $run, ?array $financeExport, string $pageContext = 'process'): array
    {
        $financeEnabled = !empty(config('HrmsFinance')->enabled);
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

        $sentToFinance = in_array($runStatus, ['sent_to_erp', 'erp_processing', 'erp_confirmed'], true)
            || in_array($erpStatus, ['sent', 'processing', 'accepted', 'queued'], true)
            || in_array($financeStatus, ['pending', 'sent', 'received', 'processing', 'duplicate'], true);

        $isPaid = $paymentStatus === 'paid' || $financeStatus === 'paid';
        $isLocked = $runStatus === 'locked' || $sentToFinance || $isPaid;
        $isApproved = $approvalStatus === 'approved' || in_array($runStatus, ['approved'], true);

        $canGenerateDraft = $runId >= 0
            && !in_array($runStatus, ['locked', 'paid', 'partially_paid', 'completed', 'sent_to_erp', 'erp_processing', 'erp_confirmed'], true)
            && !$sentToFinance
            && !$isPaid;

        // Approval is intentionally skipped in the current simplified payroll flow.
        // HRMS review + lock is the internal control; Finance verification is the payment control.
        $canSubmitApproval = false;

        $canApprove = false;

        $canLock = $runId > 0
            && in_array($runStatus, ['draft', 'calculated', 'approved', 'reopened', 'failed'], true)
            && !$sentToFinance
            && !$isPaid;

        $canSendFinance = $financeEnabled
            && $runId > 0
            && $runStatus === 'locked'
            && !in_array($financeStatus, ['pending', 'sent', 'received', 'processing', 'duplicate', 'paid'], true)
            && !$isPaid;

        $canRefreshFinance = $runId > 0 && ($hasFinanceExport || $sentToFinance);

        $hasPayslips = false;
        if ($runId > 0) {
            $payslipRows = $this->getPayslips($brandId, $runId, 1);
            $hasPayslips = !empty($payslipRows);
        }

        $canGeneratePayslips = $runId > 0 && $isPaid;
        $canReleasePayslips = $runId > 0 && $isPaid && $hasPayslips;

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
            } elseif ($canLock) {
                $uiContextPanel = [
                    'tone' => 'info',
                    'title' => 'Calculation ready for review',
                    'message' => 'Review employee payroll results and adjustments. Lock the run when the review is complete.',
                    'target' => 'process-payroll',
                    'target_label' => 'Lock Payroll',
                ];
                $uiPrimaryAction = ['label' => 'Lock Payroll', 'target' => '', 'action_key' => 'lock', 'icon' => 'lock'];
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
            } elseif ($canLock) {
                $uiPrimaryAction = ['label' => 'Lock Payroll', 'target' => '', 'action_key' => 'lock', 'icon' => 'lock'];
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
            'can_generate_payslips' => $canGeneratePayslips,
            'can_release_payslips' => $canReleasePayslips,
            'show_demo_payment' => !$financeEnabled && $runId > 0 && !$isPaid && !$sentToFinance,
            'show_finance_request_no' => $hasFinanceExport || $sentToFinance,
            'finance_request_no' => $financeRequestNo,
            'callback_reference' => $callbackReference,
            'has_finance_response' => $hasFinanceResponse,
            'sent_to_finance' => $sentToFinance,
            'is_paid' => $isPaid,
            'is_locked' => $isLocked,
            'is_approved' => $isApproved,
        ];
    }

    private function buildReviewWorkflowSteps(array $run, array $financeExport, bool $financeEnabled, bool $isPaid, bool $hasPayslips): array
    {
        $runStatus = strtolower(trim((string) ($run['status'] ?? 'not_started')));
        $financeStatus = strtolower(trim((string) ($financeExport['finance_status'] ?? 'not_sent')));
        $erpStatus = strtolower(trim((string) ($run['erp_status'] ?? 'not_sent')));
        $paymentStatus = strtolower(trim((string) ($run['payment_status'] ?? 'pending')));

        $hasDraft = in_array($runStatus, ['draft', 'calculated', 'pending_approval', 'approved', 'locked', 'sent_to_erp', 'erp_processing', 'paid', 'partially_paid', 'reopened'], true);
        $isApproved = false;
        $isLocked = in_array($runStatus, ['locked', 'sent_to_erp', 'erp_processing', 'paid'], true);
        $sentToFinance = in_array($runStatus, ['sent_to_erp', 'erp_processing'], true)
            || in_array($financeStatus, ['pending', 'sent', 'received', 'processing', 'duplicate'], true)
            || in_array($erpStatus, ['sent', 'processing', 'accepted', 'queued'], true);
        $financeProcessing = in_array($runStatus, ['erp_processing'], true)
            || in_array($financeStatus, ['received', 'processing'], true)
            || in_array($erpStatus, ['processing', 'accepted'], true)
            || ($sentToFinance && !$isPaid && $paymentStatus === 'processing');
        $paid = $isPaid || $paymentStatus === 'paid' || $financeStatus === 'paid';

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

    public function getPayrollFinanceExport(int $brandId, int $runId): array
    {
        $this->ensureFinanceExportTable();
        $table = $this->financeExportTable();

        return $this->fetchOne(
            "SELECT * FROM {$table} WHERE brand_id = ? AND payroll_run_id = ? ORDER BY id DESC LIMIT 1",
            [$brandId, $runId]
        ) ?: [];
    }

    public function getPayrollFinanceExportByReference(int $brandId, string $reference): array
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

    private function hasActiveFinanceExport(int $brandId, int $runId): bool
    {
        $export = $this->getPayrollFinanceExport($brandId, $runId);
        if (empty($export)) {
            return false;
        }

        $status = strtolower((string) ($export['finance_status'] ?? ''));
        return in_array($status, ['pending', 'sent', 'received', 'processing', 'duplicate', 'paid'], true);
    }

    private function saveFinanceExportRow(int $brandId, int $runId, array $payload, array $response, int $actorUserId, bool $duplicate): void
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

    public function sendPayrollToFinance(int $brandId, int $runId, int $actorUserId): array
    {
        if (empty(config('HrmsFinance')->enabled)) {
            throw new RuntimeException('HRMS Finance integration is disabled.');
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

    public function pollPayrollFinanceStatus(int $brandId, int $runId): array
    {
        $export = $this->getPayrollFinanceExport($brandId, $runId);
        if (empty($export)) {
            throw new RuntimeException('No Finance export found for this payroll run.');
        }

        $bridge = new \App\Services\HRMS\HrmsFinancePayrollBridgeService();
        $status = $bridge->pollFinanceStatus($brandId, (string) ($export['request_no'] ?? ''));

        return $this->applyFinanceStatusUpdate($brandId, $runId, $status, $export);
    }

    public function applyFinanceStatusUpdate(int $brandId, int $runId, array $financeStatus, ?array $export = null): array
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

        $brandId = (int) ($export['brand_id'] ?? 0);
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

    private function markPayrollPaidFromFinance(int $brandId, int $runId, array $financeStatus): void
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

    private function markPayrollFailedFromFinance(int $brandId, int $runId, array $financeStatus): void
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
            "UPDATE {$itemsTable} SET payment_status = 'failed', erp_status = 'failed', error_message = ?, updated_at = ? WHERE brand_id = ? AND payroll_run_id = ?",
            [$reason, $now, $brandId, $runId]
        );

        $this->addPayrollAudit($brandId, $runId, 'payroll.finance_failed', 'Finance reported payroll payment failure', [], $financeStatus, 0);
    }
}
