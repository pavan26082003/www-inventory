<?php

namespace App\Models\HRMS;

/**
 * HRMS_UserProfileModel
 *
 * Read-only model for the full-screen HRMS user profile popup.
 * This file is intentionally separate from HRMS_EmployeeModel so Employee List
 * add/update/delete functionality remains untouched.
 *
 * PHP 7.4.33 compatible.
 */
class HRMSUserProfileModel extends HRMSBaseModel
{
    /**
     * Load the main profile identity/details.
     */
    // added this for user profile popup //start
    public function getProfileForPopup($brandId = 0, int $userId = 0, string $name = ''): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $userId  = (int) $userId;
        $name    = trim((string) $name);

        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || ($userId <= 0 && $name === '')) {
            return array();
        }

        $where = array('u.brand_id = ?');
        $binds = array($brandId);

        if ($userId > 0) {
            $where[] = 'u.id = ?';
            $binds[] = $userId;
        } else {
            $where[] = '(
                u.display_name LIKE ?
                OR u.first_name LIKE ?
                OR u.last_name LIKE ?
                OR u.employee_code LIKE ?
                OR u.work_email LIKE ?
                OR u.mobile LIKE ?
            )';

            $search = '%' . $name . '%';
            $binds[] = $search;
            $binds[] = $search;
            $binds[] = $search;
            $binds[] = $search;
            $binds[] = $search;
            $binds[] = $search;
        }

        $whereSql = implode(' AND ', $where);

        $sql = "
            SELECT
                u.id,
                u.brand_id,
                u.branch_id,
                u.department_id,
                u.designation_id,
                u.factor_user_id,
                u.employee_code,
                u.biometric_code,
                u.first_name,
                u.last_name,
                u.display_name,
                u.work_email,
                u.personal_email,
                u.mobile,
                u.user_type,
                u.can_login,
                u.joining_date,
                u.employment_type,
                u.employment_stage,
                u.probation_start_date,
                u.probation_end_date,
                u.confirmation_date,
                u.contract_start_date,
                u.contract_end_date,
                u.exit_date,
                u.main_user_sync_status,
                u.status,
                u.last_login_at,
                u.created_at,
                br.branch_name,
                br.branch_code,
                d.department_name,
                d.department_code,
                des.designation_name,
                des.designation_code,
                des.pay_grade,
                des.level_name,
                us.profile_photo_path,
                GROUP_CONCAT(DISTINCT r.role_name ORDER BY r.role_name SEPARATOR ', ') AS role_name,
                GROUP_CONCAT(DISTINCT r.role_key ORDER BY r.role_key SEPARATOR ',') AS role_keys
            FROM hrms_users u
            LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches br
                ON br.id = u.branch_id
               AND br.brand_id = u.brand_id
            LEFT JOIN hrms_departments d
                ON d.id = u.department_id
               AND d.brand_id = u.brand_id
            LEFT JOIN hrms_designations des
                ON des.id = u.designation_id
               AND des.brand_id = u.brand_id
            LEFT JOIN hrms_user_settings us
                ON us.user_id = u.id
               AND us.brand_id = u.brand_id
            LEFT JOIN hrms_user_roles ur
                ON ur.user_id = u.id
               AND ur.brand_id = u.brand_id
               AND ur.status = 'active'
            LEFT JOIN hrms_roles r
                ON r.id = ur.role_id
               AND r.status = 'active'
            WHERE {$whereSql}
            GROUP BY
                u.id,
                u.brand_id,
                u.branch_id,
                u.department_id,
                u.designation_id,
                u.factor_user_id,
                u.employee_code,
                u.biometric_code,
                u.first_name,
                u.last_name,
                u.display_name,
                u.work_email,
                u.personal_email,
                u.mobile,
                u.user_type,
                u.can_login,
                u.joining_date,
                u.employment_type,
                u.employment_stage,
                u.probation_start_date,
                u.probation_end_date,
                u.confirmation_date,
                u.contract_start_date,
                u.contract_end_date,
                u.exit_date,
                u.main_user_sync_status,
                u.status,
                u.last_login_at,
                u.created_at,
                br.branch_name,
                br.branch_code,
                d.department_name,
                d.department_code,
                des.designation_name,
                des.designation_code,
                des.pay_grade,
                des.level_name,
                us.profile_photo_path
            LIMIT 1
        ";

        $rows = $this->fetchAll($sql, $binds);

        if (empty($rows[0])) {
            return array();
        }

        return $this->formatProfileRow($rows[0]);
    }

    /**
     * Load all rich/full-screen sections. Empty sections return clean arrays so UI can hide them.
     */
    public function getFullProfileData($brandId, int $userId, bool $includePayroll = false): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $userId  = (int) $userId;

        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $userId <= 0) {
            return array();
        }

        $profile = $this->getProfileForPopup($brandId, $userId, '');

        if (empty($profile)) {
            return array();
        }

        $attendanceSummary = $this->getAttendanceSummary($brandId, $userId);
        $attendanceTrend   = $this->getAttendanceTrend($brandId, $userId, 6);
        $recentAttendance  = $this->getRecentAttendance($brandId, $userId, 8);
        $corrections       = $this->getCorrectionSummary($brandId, $userId);
        $loginRole         = $this->getLoginRoleSummary($brandId, $userId);

        $response = array(
            'profile'            => $profile,
            'attendance_summary' => $attendanceSummary,
            'attendance_trend'   => $attendanceTrend,
            'recent_attendance'  => $recentAttendance,
            'corrections'        => $corrections,
            'login_role'         => $loginRole,
            'sections'           => array(
                'attendance' => !empty($attendanceSummary) || !empty($attendanceTrend) || !empty($recentAttendance),
                'corrections' => !empty($corrections),
                'payroll'    => false,
            ),
        );

        if ($includePayroll) {
            $payroll = $this->getPayrollSummary($brandId, $userId);
            $response['payroll'] = $payroll;
            $response['sections']['payroll'] = !empty($payroll);
        } else {
            $response['payroll'] = array();
        }

        return $response;
    }

    public function getAttendanceSummary($brandId, int $userId): array
    {
        $monthStart = date('Y-m-01');
        $monthEnd   = date('Y-m-t');

        $sql = "
            SELECT
                COUNT(*) AS total_days,
                SUM(CASE WHEN status IN ('present', 'late', 'work_from_home') THEN 1 ELSE 0 END) AS present_days,
                SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) AS late_days,
                SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) AS absent_days,
                SUM(CASE WHEN status = 'half_day' THEN 1 ELSE 0 END) AS half_days,
                SUM(CASE WHEN status = 'on_leave' THEN 1 ELSE 0 END) AS leave_days,
                SUM(CASE WHEN status = 'week_off' THEN 1 ELSE 0 END) AS week_off_days,
                SUM(CASE WHEN status = 'holiday' THEN 1 ELSE 0 END) AS holiday_days,
                SUM(CASE WHEN status = 'missed_punch' THEN 1 ELSE 0 END) AS missed_punch_days,
                COALESCE(SUM(work_minutes), 0) AS work_minutes,
                COALESCE(SUM(late_minutes), 0) AS late_minutes,
                COALESCE(SUM(overtime_minutes), 0) AS overtime_minutes
            FROM hrms_daily_attendance
            WHERE brand_id = ?
              AND user_id = ?
              AND attendance_date BETWEEN ? AND ?
        ";

        $rows = $this->fetchAll($sql, array($brandId, $userId, $monthStart, $monthEnd));
        $row = !empty($rows[0]) ? $rows[0] : array();

        $totalDays = (int) ($row['total_days'] ?? 0);
        $presentDays = (int) ($row['present_days'] ?? 0);
        $attendancePercent = $totalDays > 0 ? round(($presentDays / $totalDays) * 100, 2) : 0;

        return array(
            'month_label'        => date('F Y'),
            'total_days'         => $totalDays,
            'present_days'       => $presentDays,
            'late_days'          => (int) ($row['late_days'] ?? 0),
            'absent_days'        => (int) ($row['absent_days'] ?? 0),
            'half_days'          => (int) ($row['half_days'] ?? 0),
            'leave_days'         => (int) ($row['leave_days'] ?? 0),
            'week_off_days'      => (int) ($row['week_off_days'] ?? 0),
            'holiday_days'       => (int) ($row['holiday_days'] ?? 0),
            'missed_punch_days'  => (int) ($row['missed_punch_days'] ?? 0),
            'work_minutes'       => (int) ($row['work_minutes'] ?? 0),
            'work_hours_label'   => $this->formatMinutesAsHours((int) ($row['work_minutes'] ?? 0)),
            'late_minutes'       => (int) ($row['late_minutes'] ?? 0),
            'overtime_minutes'   => (int) ($row['overtime_minutes'] ?? 0),
            'overtime_label'     => $this->formatMinutesAsHours((int) ($row['overtime_minutes'] ?? 0)),
            'attendance_percent' => $attendancePercent,
        );
    }

    public function getAttendanceTrend($brandId, int $userId, int $months = 6): array
    {
        $months = max(1, min(12, (int) $months));
        $startDate = date('Y-m-01', strtotime('-' . ($months - 1) . ' months'));

        $sql = "
            SELECT
                DATE_FORMAT(attendance_date, '%Y-%m') AS month_key,
                DATE_FORMAT(attendance_date, '%b') AS month_label,
                COUNT(*) AS total_days,
                SUM(CASE WHEN status IN ('present', 'late', 'work_from_home') THEN 1 ELSE 0 END) AS present_days,
                SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) AS late_days,
                SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) AS absent_days,
                COALESCE(SUM(work_minutes), 0) AS work_minutes
            FROM hrms_daily_attendance
            WHERE brand_id = ?
              AND user_id = ?
              AND attendance_date >= ?
            GROUP BY DATE_FORMAT(attendance_date, '%Y-%m'), DATE_FORMAT(attendance_date, '%b')
            ORDER BY month_key ASC
        ";

        $rows = $this->fetchAll($sql, array($brandId, $userId, $startDate));
        $trendByMonth = array();

        foreach ($rows as $row) {
            $key = (string) ($row['month_key'] ?? '');
            if ($key !== '') {
                $trendByMonth[$key] = $row;
            }
        }

        $trend = array();

        for ($i = $months - 1; $i >= 0; $i--) {
            $key = date('Y-m', strtotime('-' . $i . ' months'));
            $label = date('M', strtotime($key . '-01'));
            $row = isset($trendByMonth[$key]) ? $trendByMonth[$key] : array();
            $total = (int) ($row['total_days'] ?? 0);
            $present = (int) ($row['present_days'] ?? 0);
            $percent = $total > 0 ? round(($present / $total) * 100, 2) : 0;

            $trend[] = array(
                'month_key' => $key,
                'month_label' => $label,
                'total_days' => $total,
                'present_days' => $present,
                'late_days' => (int) ($row['late_days'] ?? 0),
                'absent_days' => (int) ($row['absent_days'] ?? 0),
                'attendance_percent' => $percent,
                'work_hours' => round(((int) ($row['work_minutes'] ?? 0)) / 60, 1),
            );
        }

        return $trend;
    }

    public function getRecentAttendance($brandId, int $userId, int $limit = 8): array
    {
        $limit = max(1, min(20, (int) $limit));

        $sql = "
            SELECT
                attendance_date,
                check_in_at,
                check_out_at,
                work_minutes,
                late_minutes,
                overtime_minutes,
                status,
                source,
                approval_status
            FROM hrms_daily_attendance
            WHERE brand_id = ?
              AND user_id = ?
            ORDER BY attendance_date DESC
            LIMIT {$limit}
        ";

        $rows = $this->fetchAll($sql, array($brandId, $userId));
        $items = array();

        foreach ($rows as $row) {
            $items[] = array(
                'date' => $this->formatDateValue($row['attendance_date'] ?? null),
                'check_in' => $this->formatTimeValue($row['check_in_at'] ?? null),
                'check_out' => $this->formatTimeValue($row['check_out_at'] ?? null),
                'work_label' => $this->formatMinutesAsHours((int) ($row['work_minutes'] ?? 0)),
                'late_minutes' => (int) ($row['late_minutes'] ?? 0),
                'overtime_label' => $this->formatMinutesAsHours((int) ($row['overtime_minutes'] ?? 0)),
                'status' => (string) ($row['status'] ?? ''),
                'source' => (string) ($row['source'] ?? ''),
                'approval_status' => (string) ($row['approval_status'] ?? ''),
            );
        }

        return $items;
    }

    public function getCorrectionSummary($brandId, int $userId): array
    {
        $sql = "
            SELECT
                COUNT(*) AS total_requests,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_requests,
                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) AS approved_requests,
                SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) AS rejected_requests
            FROM hrms_attendance_corrections
            WHERE brand_id = ?
              AND user_id = ?
        ";

        $rows = $this->fetchAll($sql, array($brandId, $userId));
        $row = !empty($rows[0]) ? $rows[0] : array();

        return array(
            'total_requests' => (int) ($row['total_requests'] ?? 0),
            'pending_requests' => (int) ($row['pending_requests'] ?? 0),
            'approved_requests' => (int) ($row['approved_requests'] ?? 0),
            'rejected_requests' => (int) ($row['rejected_requests'] ?? 0),
        );
    }

    public function getPayrollSummary($brandId, int $userId): array
    {
        $salaryRows = $this->fetchAll("
            SELECT
                id,
                structure_name,
                monthly_ctc,
                monthly_gross,
                basic_amount,
                hra_amount,
                allowance_amount,
                other_earnings_amount,
                pf_enabled,
                esi_enabled,
                professional_tax_enabled,
                tds_enabled,
                bonus_enabled,
                overtime_enabled,
                unused_cl_reward_enabled,
                effective_from,
                effective_to,
                status
            FROM hrms_employee_salary_structures
            WHERE brand_id = ?
              AND user_id = ?
              AND status = 'active'
            ORDER BY effective_from DESC, id DESC
            LIMIT 1
        ", array($brandId, $userId));

        $latestRows = $this->fetchAll("
            SELECT
                pri.id,
                pri.attendance_month,
                pri.working_days,
                pri.present_days,
                pri.late_days,
                pri.absent_days,
                pri.leave_days,
                pri.payable_days,
                pri.monthly_gross,
                pri.gross_earnings,
                pri.employee_deduction_total,
                pri.employer_contribution_total,
                pri.bonus_amount,
                pri.overtime_amount,
                pri.net_payable,
                pri.status,
                pri.payment_status,
                pr.payroll_code,
                pr.payroll_month,
                pr.status AS run_status
            FROM hrms_payroll_run_items pri
            LEFT JOIN hrms_payroll_runs pr
                ON pr.id = pri.payroll_run_id
               AND pr.brand_id = pri.brand_id
            WHERE pri.brand_id = ?
              AND pri.user_id = ?
            ORDER BY pri.attendance_month DESC, pri.id DESC
            LIMIT 1
        ", array($brandId, $userId));

        $salary = !empty($salaryRows[0]) ? $salaryRows[0] : array();
        $latest = !empty($latestRows[0]) ? $latestRows[0] : array();

        if (empty($salary) && empty($latest)) {
            return array();
        }

        return array(
            'salary_structure' => empty($salary) ? array() : array(
                'id' => (int) ($salary['id'] ?? 0),
                'structure_name' => (string) ($salary['structure_name'] ?? ''),
                'monthly_ctc' => $this->formatMoney($salary['monthly_ctc'] ?? 0),
                'monthly_gross' => $this->formatMoney($salary['monthly_gross'] ?? 0),
                'basic_amount' => $this->formatMoney($salary['basic_amount'] ?? 0),
                'hra_amount' => $this->formatMoney($salary['hra_amount'] ?? 0),
                'allowance_amount' => $this->formatMoney($salary['allowance_amount'] ?? 0),
                'other_earnings_amount' => $this->formatMoney($salary['other_earnings_amount'] ?? 0),
                'effective_from' => $this->formatDateValue($salary['effective_from'] ?? null),
                'effective_to' => $this->formatDateValue($salary['effective_to'] ?? null),
                'status' => (string) ($salary['status'] ?? ''),
                'features' => array(
                    'PF' => !empty($salary['pf_enabled']),
                    'ESI' => !empty($salary['esi_enabled']),
                    'Professional Tax' => !empty($salary['professional_tax_enabled']),
                    'TDS' => !empty($salary['tds_enabled']),
                    'Bonus' => !empty($salary['bonus_enabled']),
                    'Overtime' => !empty($salary['overtime_enabled']),
                    'Unused CL Reward' => !empty($salary['unused_cl_reward_enabled']),
                ),
            ),
            'latest_payroll' => empty($latest) ? array() : array(
                'payroll_code' => (string) ($latest['payroll_code'] ?? ''),
                'attendance_month' => $this->formatDateValue($latest['attendance_month'] ?? null),
                'working_days' => (float) ($latest['working_days'] ?? 0),
                'present_days' => (float) ($latest['present_days'] ?? 0),
                'absent_days' => (float) ($latest['absent_days'] ?? 0),
                'leave_days' => (float) ($latest['leave_days'] ?? 0),
                'payable_days' => (float) ($latest['payable_days'] ?? 0),
                'gross_earnings' => $this->formatMoney($latest['gross_earnings'] ?? 0),
                'deductions' => $this->formatMoney($latest['employee_deduction_total'] ?? 0),
                'bonus_amount' => $this->formatMoney($latest['bonus_amount'] ?? 0),
                'overtime_amount' => $this->formatMoney($latest['overtime_amount'] ?? 0),
                'net_payable' => $this->formatMoney($latest['net_payable'] ?? 0),
                'status' => (string) ($latest['status'] ?? ''),
                'payment_status' => (string) ($latest['payment_status'] ?? ''),
                'run_status' => (string) ($latest['run_status'] ?? ''),
            ),
        );
    }

    public function getLoginRoleSummary($brandId, int $userId): array
    {
        $rows = $this->fetchAll("
            SELECT
                u.can_login,
                u.user_type,
                u.status,
                u.last_login_at,
                GROUP_CONCAT(DISTINCT r.role_name ORDER BY r.role_name SEPARATOR ', ') AS role_name,
                GROUP_CONCAT(DISTINCT r.role_key ORDER BY r.role_key SEPARATOR ',') AS role_keys
            FROM hrms_users u
            LEFT JOIN hrms_user_roles ur
                ON ur.user_id = u.id
               AND ur.brand_id = u.brand_id
               AND ur.status = 'active'
            LEFT JOIN hrms_roles r
                ON r.id = ur.role_id
               AND r.status = 'active'
            WHERE u.brand_id = ?
              AND u.id = ?
            GROUP BY u.id, u.can_login, u.user_type, u.status, u.last_login_at
            LIMIT 1
        ", array($brandId, $userId));

        if (empty($rows[0])) {
            return array();
        }

        $row = $rows[0];

        return array(
            'can_login' => (int) ($row['can_login'] ?? 0),
            'user_type' => (string) ($row['user_type'] ?? ''),
            'status' => (string) ($row['status'] ?? ''),
            'role_name' => (string) ($row['role_name'] ?? ''),
            'role_keys' => (string) ($row['role_keys'] ?? ''),
            'last_login_at' => $this->formatDateTimeValue($row['last_login_at'] ?? null),
        );
    }

    private function formatProfileRow(array $row): array
    {
        $displayName = trim((string) ($row['display_name'] ?? ''));

        if ($displayName === '') {
            $displayName = trim((string) ($row['first_name'] ?? '') . ' ' . (string) ($row['last_name'] ?? ''));
        }

        if ($displayName === '') {
            $displayName = 'Unnamed User';
        }

        try {
            $photoPath = (new \App\Services\HRMS\HRMSStorageService())->existingPublicPath((string) ($row['profile_photo_path'] ?? ''));
        } catch (\Throwable $e) {
            $photoPath = '';
        }

        return array(
            'id'                 => (int) ($row['id'] ?? 0),
            'factor_user_id'     => (int) ($row['factor_user_id'] ?? 0),
            'brand_id'           => \App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? ''),
            'display_name'       => $displayName,
            'name'               => $displayName,
            'initials'           => $this->makeInitials($displayName),
            'employee_code'      => (string) ($row['employee_code'] ?? ''),
            'biometric_code'     => (string) ($row['biometric_code'] ?? ''),
            'role_name'          => (string) ($row['role_name'] ?? ''),
            'role_keys'          => (string) ($row['role_keys'] ?? ''),
            'department_name'    => (string) ($row['department_name'] ?? ''),
            'department_code'    => (string) ($row['department_code'] ?? ''),
            'designation_name'   => (string) ($row['designation_name'] ?? ''),
            'designation_code'   => (string) ($row['designation_code'] ?? ''),
            'pay_grade'          => (string) ($row['pay_grade'] ?? ''),
            'level_name'         => (string) ($row['level_name'] ?? ''),
            'branch_name'        => (string) ($row['branch_name'] ?? ''),
            'branch_code'        => (string) ($row['branch_code'] ?? ''),
            'work_email'         => (string) ($row['work_email'] ?? ''),
            'personal_email'     => (string) ($row['personal_email'] ?? ''),
            'mobile'             => (string) ($row['mobile'] ?? ''),
            'joining_date'       => $this->formatDateValue($row['joining_date'] ?? null),
            'employment_type'    => (string) ($row['employment_type'] ?? ''),
            'employment_stage'   => (string) ($row['employment_stage'] ?? ''),
            'probation_start_date' => $this->formatDateValue($row['probation_start_date'] ?? null),
            'probation_end_date' => $this->formatDateValue($row['probation_end_date'] ?? null),
            'confirmation_date'  => $this->formatDateValue($row['confirmation_date'] ?? null),
            'contract_start_date' => $this->formatDateValue($row['contract_start_date'] ?? null),
            'contract_end_date'  => $this->formatDateValue($row['contract_end_date'] ?? null),
            'exit_date'          => $this->formatDateValue($row['exit_date'] ?? null),
            'main_user_sync_status' => (string) ($row['main_user_sync_status'] ?? ''),
            'status'             => (string) ($row['status'] ?? ''),
            'user_type'          => (string) ($row['user_type'] ?? ''),
            'can_login'          => (int) ($row['can_login'] ?? 0),
            'last_login_at'      => $this->formatDateTimeValue($row['last_login_at'] ?? null),
            'created_at'         => $this->formatDateTimeValue($row['created_at'] ?? null),
            'profile_photo_path' => $photoPath,
            'profile_photo_url'  => $this->makePublicAssetUrl($photoPath),
        );
    }

    private function makeInitials(string $name): string
    {
        $name = trim($name);

        if ($name === '') {
            return 'U';
        }

        $parts = preg_split('/\s+/', $name);
        $initials = '';

        foreach ($parts as $part) {
            if ($part !== '') {
                $initials .= strtoupper(substr($part, 0, 1));
            }

            if (strlen($initials) >= 2) {
                break;
            }
        }

        return $initials !== '' ? $initials : 'U';
    }

    private function formatDateValue($value): string
    {
        $value = trim((string) $value);

        if ($value === '' || $value === '0000-00-00') {
            return '';
        }

        $timestamp = strtotime($value);

        if (!$timestamp) {
            return $value;
        }

        return date('M d, Y', $timestamp);
    }

  

    private function formatTimeValue($value): string
    {
        $value = trim((string) $value);

        if ($value === '' || $value === '0000-00-00 00:00:00') {
            return '';
        }

        $timestamp = strtotime($value);

        if (!$timestamp) {
            return $value;
        }

        return date('h:i A', $timestamp);
    }

    private function formatMinutesAsHours(int $minutes): string
    {
        if ($minutes <= 0) {
            return '0h 0m';
        }

        $hours = (int) floor($minutes / 60);
        $mins = $minutes % 60;

        return $hours . 'h ' . $mins . 'm';
    }

    private function formatMoney($amount): string
    {
        return '₹' . number_format((float) $amount, 2);
    }

    private function makePublicAssetUrl(string $path): string
    {
        $path = trim($path);
        if ($path === '') {
            return '';
        }

        try {
            $relative = (new \App\Services\HRMS\HRMSStorageService())->existingPublicPath($path);
        } catch (\Throwable $e) {
            $relative = '';
        }
        if ($relative === '') {
            return '';
        }
        if (function_exists('base_url')) {
            return rtrim((string) base_url(), '/') . '/' . ltrim($relative, '/');
        }

        return $relative;
    }
    // added this for user profile popup //start
    public function getRecentActivitiesForPopup($brandId = 0, int $userId = 0, bool $companyWide = false): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $userId = (int) $userId;

        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            return array();
        }

        $auditTable = 'hrms_audit_logs';

        $where = array('brand_id = ?');
        $binds = array($brandId);

        if (!$companyWide && $userId > 0) {
            $where[] = 'user_id = ?';
            $binds[] = $userId;
        }

        $sql = "
        SELECT
            id,
            action_key,
            module_key,
            record_table,
            record_id,
            created_at
        FROM {$auditTable}
        WHERE " . implode(' AND ', $where) . "
        ORDER BY created_at DESC, id DESC
        LIMIT 8
    ";

        $rows = $this->fetchAll($sql, $binds);
        $items = array();

        foreach ($rows as $row) {
            $action = (string) ($row['action_key'] ?? '');
            $module = (string) ($row['module_key'] ?? '');

            $items[] = array(
                'id'           => (int) ($row['id'] ?? 0),
                'title'        => $this->humanizeAction($action),
                'module'       => $this->humanizeAction($module),
                'record_table' => (string) ($row['record_table'] ?? ''),
                'record_id'    => (int) ($row['record_id'] ?? 0),
                'created_at'   => $this->formatDateTimeValue($row['created_at'] ?? null),
            );
        }

        return $items;
    }

    public function getAdminCompanySummary($brandId = 0): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);

        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            return array();
        }

        $usersTable       = $this->tableName('users');
        $branchesTable    = $this->tableName('branches');
        $departmentsTable = $this->tableName('departments');
        $rolesTable       = $this->tableName('roles');

        $users = $this->fetchAll("
        SELECT
            COUNT(*) AS total_users,
            SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active_users,
            SUM(CASE WHEN status <> 'active' THEN 1 ELSE 0 END) AS inactive_users,
            SUM(CASE WHEN can_login = 1 THEN 1 ELSE 0 END) AS login_enabled_users
        FROM {$usersTable}
        WHERE brand_id = ?
    ", array($brandId));

        $departments = $this->fetchAll("
        SELECT COUNT(*) AS total_departments
        FROM {$departmentsTable}
        WHERE brand_id = ? AND status = 'active'
    ", array($brandId));

        $branches = $this->fetchAll("
        SELECT COUNT(*) AS total_branches
        FROM {$branchesTable}
        WHERE brand_id = ? AND status = 'active'
    ", array($brandId));

        $roles = $this->fetchAll("
        SELECT COUNT(*) AS total_roles
        FROM {$rolesTable}
        WHERE status = 'active'
    ");

        return array(
            'total_users'         => (int) ($users[0]['total_users'] ?? 0),
            'active_users'        => (int) ($users[0]['active_users'] ?? 0),
            'inactive_users'      => (int) ($users[0]['inactive_users'] ?? 0),
            'login_enabled_users' => (int) ($users[0]['login_enabled_users'] ?? 0),
            'total_departments'   => (int) ($departments[0]['total_departments'] ?? 0),
            'total_branches'      => (int) ($branches[0]['total_branches'] ?? 0),
            'total_roles'         => (int) ($roles[0]['total_roles'] ?? 0),
        );
    }

    private function humanizeAction(string $value): string
    {
        $value = trim($value);

        if ($value === '') {
            return 'Activity';
        }

        $value = str_replace(array('.', '_', '-'), ' ', $value);
        $value = preg_replace('/\s+/', ' ', $value);

        return ucwords($value);
    }

    private function formatDateTimeValue($value): string
    {
        $value = trim((string) $value);

        if ($value === '' || $value === '0000-00-00 00:00:00') {
            return '';
        }

        $timestamp = strtotime($value);

        if (!$timestamp) {
            return $value;
        }

        return date('M d, Y h:i A', $timestamp);
    }
    // end


}
