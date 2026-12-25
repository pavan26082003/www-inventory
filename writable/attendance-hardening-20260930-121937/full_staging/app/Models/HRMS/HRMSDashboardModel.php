<?php

namespace App\Models\HRMS;

/**
 * HRMSDashboardModel
 *
 * Role-based, DB-driven dashboard provider for the single dashboard.php view.
 * Audience types:
 * - admin    : full brand/company overview
 * - hr       : HR operational work queue
 * - manager  : department/branch scoped team overview
 * - employee : logged-in user's own workspace
 *
 * PHP 7.4 compatible.
 */
class HRMSDashboardModel extends HRMSBaseModel
{
    public function getDashboardData(array $context): array
    {
        $scope = $this->resolveDashboardScope($context);
        $today = date('Y-m-d');
        $monthStart = date('Y-m-01');
        $monthEnd = date('Y-m-t');

        $todayCounts = $this->getTodayAttendanceCounts($scope, $today);
        $totalEmployees = $this->getTotalEmployees($scope);
        $activeEmployees = $this->getActiveEmployees($scope);
        $pendingRequests = $this->countPendingRequests($scope);
        $pendingCorrections = $this->countPendingCorrections($scope);
        $messageCounts = $this->getMessageCounts($scope);
        $announcementCounts = $this->getAnnouncementCounts($scope);
        $payroll = $this->getPayrollSummary($scope);
        $myMonth = $this->getMyMonthAttendanceSummary($scope, $monthStart, $monthEnd);
        $myToday = $this->getMyTodayAttendance($scope, $today);
        $appraisal = $this->getAppraisalSnapshot($scope);
        $peopleLifecycle = $this->getPeopleLifecycleSummary($scope);

        return array(
            'audience' => $scope['audience'],
            'role_label' => $this->dashboardRoleLabel($scope),
            'heading' => $this->dashboardHeading($scope),
            'subheading' => $this->dashboardSubheading($scope),
            'range_label' => date('M 01') . ' — ' . date('M d, Y'),
            'today' => $today,
            'today_label' => date('M d, Y'),
            'month_label' => date('F Y'),
            'scope' => array(
                'brand_id' => (int) $scope['brand_id'],
                'branch_id' => $scope['branch_id'],
                'department_id' => $scope['department_id'],
                'user_id' => $scope['user_id'],
                'context_user_id' => isset($scope['context_user_id']) ? $scope['context_user_id'] : null,
                'label' => $scope['label'],
            ),
            'kpis' => $this->buildKpis($scope, $totalEmployees, $activeEmployees, $todayCounts, $pendingRequests, $pendingCorrections, $payroll, $myMonth, $peopleLifecycle, $appraisal, $messageCounts, $announcementCounts),
            'quick_actions' => $this->buildQuickActions($scope),
            'request_actions' => $this->buildRequestActions($scope),
            'attendance' => array(
                'today_counts' => $todayCounts,
                'my_today' => $myToday,
                'month_summary' => $myMonth,
                'trend' => $this->getAttendanceTrend($scope, $monthStart, $monthEnd),
                'absence' => $this->getDepartmentAbsence($scope, $monthStart, $monthEnd),
            ),
            'requests' => array(
                'pending_total' => $pendingRequests,
                'recent' => $this->getRecentRequests($scope, 6),
                'corrections_total' => $pendingCorrections,
                'corrections' => $this->getRecentCorrections($scope, 5),
            ),
            'payroll' => $payroll,
            'appraisal' => $appraisal,
            'messages' => $messageCounts,
            'announcements' => $announcementCounts,
            'notifications' => array(
                'messages_unread' => (int) ($messageCounts['unread'] ?? 0),
                'announcements_unread' => (int) ($announcementCounts['unread'] ?? 0),
                'requests_pending' => (int) $pendingRequests,
                'total_unread' => (int) (($messageCounts['unread'] ?? 0) + ($announcementCounts['unread'] ?? 0) + $pendingRequests),
            ),
            // Response-shape compatibility: consumers still receive the historical `talent` key.
            'talent' => $peopleLifecycle,
            'people_watch' => $this->getPeopleWatch($scope),
            'activities' => $this->getRecentActivities($scope, 8),
            'counts' => array(
                'total_employees' => $totalEmployees,
                'active_employees' => $activeEmployees,
                'present_today' => (int) ($todayCounts['present_count'] ?? 0),
                'late_today' => (int) ($todayCounts['late_count'] ?? 0),
                'pending_requests' => $pendingRequests,
                'pending_corrections' => $pendingCorrections,
            ),
        );
    }

    public function getSummary(array $context): array
    {
        $data = $this->getDashboardData($context);
        return array(
            'audience' => $data['audience'],
            'range_label' => $data['range_label'],
            'kpis' => $data['kpis'],
            'counts' => $data['counts'],
        );
    }

    private function resolveDashboardScope(array $context): array
    {
        $roleKeys = array();
        if (isset($context['role_keys']) && is_array($context['role_keys'])) {
            foreach ($context['role_keys'] as $roleKey) {
                $roleKey = strtolower(trim((string) $roleKey));
                if ($roleKey !== '') {
                    $roleKeys[] = $roleKey;
                }
            }
        }

        $roleKey = strtolower(trim((string) ($context['role_key'] ?? '')));
        if ($roleKey !== '' && !in_array($roleKey, $roleKeys, true)) {
            $roleKeys[] = $roleKey;
        }

        $userType = strtolower(trim((string) ($context['user_type'] ?? '')));
        $brandId = (int) ($context['brand_id'] ?? 0);
        $userId = (int) ($context['hrms_user_id'] ?? ($context['user_id'] ?? 0));
        $factorUserId = (int) ($context['factor_user_id'] ?? 0);
        $branchId = !empty($context['branch_id']) ? (int) $context['branch_id'] : null;
        $departmentId = !empty($context['department_id']) ? (int) $context['department_id'] : null;

        $isAdmin = $userType === 'brand_admin'
            || $userType === 'admin'
            || in_array('admin', $roleKeys, true)
            || in_array('brand_admin', $roleKeys, true)
            || in_array('owner', $roleKeys, true)
            || in_array('*', (array) ($context['permissions'] ?? array()), true);

        $isHr = $userType === 'hr'
            || $userType === 'hr_admin'
            || in_array('hr', $roleKeys, true)
            || in_array('hr_admin', $roleKeys, true)
            || in_array('human_resources', $roleKeys, true);

        $isManager = $userType === 'manager'
            || $userType === 'department_manager'
            || $userType === 'team_lead'
            || in_array('manager', $roleKeys, true)
            || in_array('department_manager', $roleKeys, true)
            || in_array('team_lead', $roleKeys, true)
            || in_array('supervisor', $roleKeys, true);

        if ($isAdmin) {
            return array(
                'audience' => 'admin',
                'brand_id' => $brandId,
                'branch_id' => null,
                'department_id' => null,
                'user_id' => null,
                'context_user_id' => $userId,
                'context_factor_user_id' => $factorUserId,
                'label' => 'Company overview',
            );
        }

        if ($isHr) {
            return array(
                'audience' => 'hr',
                'brand_id' => $brandId,
                'branch_id' => null,
                'department_id' => null,
                'user_id' => null,
                'context_user_id' => $userId,
                'context_factor_user_id' => $factorUserId,
                'label' => 'HR operations',
            );
        }

        if ($isManager) {
            return array(
                'audience' => 'manager',
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'department_id' => $departmentId,
                'user_id' => null,
                'context_user_id' => $userId,
                'context_factor_user_id' => $factorUserId,
                'label' => $departmentId ? 'Department overview' : ($branchId ? 'Branch overview' : 'Team overview'),
            );
        }

        return array(
            'audience' => 'employee',
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'department_id' => $departmentId,
            'user_id' => $userId,
            'context_user_id' => $userId,
            'context_factor_user_id' => $factorUserId,
            'label' => 'My workspace',
        );
    }

    private function dashboardRoleLabel(array $scope): string
    {
        $map = array(
            'admin' => 'Admin Dashboard',
            'hr' => 'HR Dashboard',
            'manager' => 'Manager Dashboard',
            'employee' => 'Employee Dashboard',
        );
        return $map[$scope['audience']] ?? 'Dashboard';
    }

    private function dashboardHeading(array $scope): string
    {
        $map = array(
            'admin' => 'Company Control Center',
            'hr' => 'HR Operations Desk',
            'manager' => 'Team Overview',
            'employee' => 'My Workday',
        );
        return $map[$scope['audience']] ?? 'Dashboard';
    }

    private function dashboardSubheading(array $scope): string
    {
        $map = array(
            'admin' => 'Attendance, people, requests, payroll, messages, and appraisal signals across the company.',
            'hr' => 'Daily HR queues for attendance, requests, onboarding, probation, and employee follow-up.',
            'manager' => 'Team attendance, requests, appraisals, and workday status for your assigned scope.',
            'employee' => 'Your attendance, requests, payslip status, announcements, messages, and profile shortcuts.',
        );
        return $map[$scope['audience']] ?? 'Role based HRMS dashboard.';
    }

    private function buildUserScopeWhere(array $scope, string $alias): array
    {
        $where = array($alias . '.brand_id = ?');
        $params = array((int) $scope['brand_id']);

        if ($scope['audience'] === 'employee' && !empty($scope['user_id'])) {
            $where[] = $alias . '.id = ?';
            $params[] = (int) $scope['user_id'];
        } elseif ($scope['audience'] === 'manager') {
            if (!empty($scope['department_id'])) {
                $where[] = $alias . '.department_id = ?';
                $params[] = (int) $scope['department_id'];
            } elseif (!empty($scope['branch_id'])) {
                $where[] = $alias . '.branch_id = ?';
                $params[] = (int) $scope['branch_id'];
            }
        }

        return array(implode(' AND ', $where), $params);
    }

    private function buildRecordScopeWhere(array $scope, string $alias): array
    {
        $where = array($alias . '.brand_id = ?');
        $params = array((int) $scope['brand_id']);

        if ($scope['audience'] === 'employee' && !empty($scope['user_id'])) {
            $where[] = $alias . '.user_id = ?';
            $params[] = (int) $scope['user_id'];
        } elseif ($scope['audience'] === 'manager') {
            if (!empty($scope['department_id'])) {
                $where[] = $alias . '.department_id = ?';
                $params[] = (int) $scope['department_id'];
            } elseif (!empty($scope['branch_id'])) {
                $where[] = $alias . '.branch_id = ?';
                $params[] = (int) $scope['branch_id'];
            }
        }

        return array(implode(' AND ', $where), $params);
    }

    private function getTotalEmployees(array $scope): int
    {
        if (!$this->tableExists('hrms_users')) {
            return 0;
        }
        list($whereSql, $params) = $this->buildUserScopeWhere($scope, 'u');
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM hrms_users u WHERE {$whereSql} AND u.user_type IN ('employee','contractor')",
            $params
        );
        return (int) ($row['total'] ?? 0);
    }

    private function getActiveEmployees(array $scope): int
    {
        if (!$this->tableExists('hrms_users')) {
            return 0;
        }
        list($whereSql, $params) = $this->buildUserScopeWhere($scope, 'u');
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM hrms_users u WHERE {$whereSql} AND u.user_type IN ('employee','contractor') AND u.status = 'active'",
            $params
        );
        return (int) ($row['total'] ?? 0);
    }

    private function getTodayAttendanceCounts(array $scope, string $today): array
    {
        if (!$this->tableExists('hrms_daily_attendance')) {
            return $this->emptyAttendanceCounts();
        }

        list($whereSql, $params) = $this->buildRecordScopeWhere($scope, 'a');
        $params[] = $today;

        $row = $this->fetchOne(
            "
            SELECT
                COUNT(*) AS total_marked,
                SUM(CASE WHEN a.status IN ('present','late','half_day','work_from_home') THEN 1 ELSE 0 END) AS present_count,
                SUM(CASE WHEN a.status = 'late' OR a.late_minutes > 0 THEN 1 ELSE 0 END) AS late_count,
                SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) AS absent_count,
                SUM(CASE WHEN a.status IN ('on_leave','leave') THEN 1 ELSE 0 END) AS leave_count,
                SUM(CASE WHEN a.status = 'week_off' THEN 1 ELSE 0 END) AS week_off_count,
                SUM(CASE WHEN a.overtime_minutes > 0 THEN 1 ELSE 0 END) AS overtime_count
            FROM hrms_daily_attendance a
            WHERE {$whereSql}
              AND a.attendance_date = ?
            ",
            $params
        );

        return array(
            'total_marked' => (int) ($row['total_marked'] ?? 0),
            'present_count' => (int) ($row['present_count'] ?? 0),
            'late_count' => (int) ($row['late_count'] ?? 0),
            'absent_count' => (int) ($row['absent_count'] ?? 0),
            'leave_count' => (int) ($row['leave_count'] ?? 0),
            'week_off_count' => (int) ($row['week_off_count'] ?? 0),
            'overtime_count' => (int) ($row['overtime_count'] ?? 0),
        );
    }

    private function getMyTodayAttendance(array $scope, string $today): array
    {
        if ($scope['audience'] !== 'employee' || empty($scope['user_id']) || !$this->tableExists('hrms_daily_attendance')) {
            return array();
        }

        $row = $this->fetchOne(
            "
            SELECT attendance_date, check_in_at, check_out_at, work_minutes, late_minutes, overtime_minutes, status, approval_status, source
            FROM hrms_daily_attendance
            WHERE brand_id = ? AND user_id = ? AND attendance_date = ?
            LIMIT 1
            ",
            array((int) $scope['brand_id'], (int) $scope['user_id'], $today)
        );

        if (empty($row)) {
            return array(
                'status' => 'not_marked',
                'status_label' => 'Not marked',
                'check_in_label' => '—',
                'check_out_label' => '—',
                'work_label' => '0h 00m',
                'late_label' => '0m',
            );
        }

        return array(
            'status' => (string) ($row['status'] ?? ''),
            'status_label' => $this->labelize((string) ($row['status'] ?? 'not_marked')),
            'check_in_label' => $this->formatClock($row['check_in_at'] ?? ''),
            'check_out_label' => $this->formatClock($row['check_out_at'] ?? ''),
            'work_label' => $this->minutesLabel((int) ($row['work_minutes'] ?? 0)),
            'late_label' => ((int) ($row['late_minutes'] ?? 0)) . 'm',
            'source' => (string) ($row['source'] ?? ''),
        );
    }

    private function getMyMonthAttendanceSummary(array $scope, string $monthStart, string $monthEnd): array
    {
        if ($scope['audience'] !== 'employee' || empty($scope['user_id']) || !$this->tableExists('hrms_daily_attendance')) {
            return array('percentage' => 0, 'present_days' => 0, 'late_days' => 0, 'leave_days' => 0, 'absent_days' => 0, 'payable_days' => 0);
        }

        $row = $this->fetchOne(
            "
            SELECT
                COUNT(*) AS total_days,
                SUM(CASE WHEN status IN ('present','late','work_from_home') THEN 1 ELSE 0 END) AS present_days,
                SUM(CASE WHEN status = 'late' OR late_minutes > 0 THEN 1 ELSE 0 END) AS late_days,
                SUM(CASE WHEN status IN ('on_leave','leave') THEN 1 ELSE 0 END) AS leave_days,
                SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) AS absent_days,
                SUM(CASE WHEN status IN ('present','late','work_from_home') THEN 1 WHEN status = 'half_day' THEN 0.5 ELSE 0 END) AS score_days
            FROM hrms_daily_attendance
            WHERE brand_id = ? AND user_id = ? AND attendance_date BETWEEN ? AND ?
            ",
            array((int) $scope['brand_id'], (int) $scope['user_id'], $monthStart, $monthEnd)
        );

        $totalDays = (int) ($row['total_days'] ?? 0);
        $scoreDays = (float) ($row['score_days'] ?? 0);
        $percentage = $totalDays > 0 ? round(($scoreDays / $totalDays) * 100, 1) : 0;

        return array(
            'percentage' => $percentage,
            'present_days' => (int) ($row['present_days'] ?? 0),
            'late_days' => (int) ($row['late_days'] ?? 0),
            'leave_days' => (int) ($row['leave_days'] ?? 0),
            'absent_days' => (int) ($row['absent_days'] ?? 0),
            'payable_days' => $scoreDays,
        );
    }

    private function countPendingRequests(array $scope): int
    {
        if (!$this->tableExists('hrms_requests')) {
            return 0;
        }
        list($whereSql, $params) = $this->buildRecordScopeWhere($scope, 'r');
        $row = $this->fetchOne("SELECT COUNT(*) AS total FROM hrms_requests r WHERE {$whereSql} AND r.status = 'pending'", $params);
        return (int) ($row['total'] ?? 0);
    }

    private function countPendingCorrections(array $scope): int
    {
        if (!$this->tableExists('hrms_attendance_corrections')) {
            return 0;
        }
        list($whereSql, $params) = $this->buildRecordScopeWhere($scope, 'c');
        $row = $this->fetchOne("SELECT COUNT(*) AS total FROM hrms_attendance_corrections c WHERE {$whereSql} AND c.status = 'pending'", $params);
        return (int) ($row['total'] ?? 0);
    }

    private function getPayrollSummary(array $scope): array
    {
        if (!$this->tableExists('hrms_payroll_runs')) {
            return array('status' => 'not_started', 'payment_status' => '', 'net_payable_total' => 0, 'payroll_month' => '', 'pending_count' => 0, 'latest_payslip' => array());
        }

        if ($scope['audience'] === 'employee' && !empty($scope['user_id'])) {
            return $this->getEmployeePayrollSummary($scope);
        }

        $row = $this->fetchOne(
            "
            SELECT status, approval_status, payment_status, total_employees, net_payable_total, payroll_month
            FROM hrms_payroll_runs
            WHERE brand_id = ?
            ORDER BY payroll_month DESC, id DESC
            LIMIT 1
            ",
            array((int) $scope['brand_id'])
        );

        $pending = $this->fetchOne(
            "
            SELECT COUNT(*) AS total
            FROM hrms_payroll_runs
            WHERE brand_id = ?
              AND status IN ('draft','calculated','pending_approval','approved','erp_processing')
              AND payment_status <> 'paid'
            ",
            array((int) $scope['brand_id'])
        );

        return array(
            'status' => (string) ($row['status'] ?? 'not_started'),
            'status_label' => $this->labelize((string) ($row['status'] ?? 'not_started')),
            'approval_status' => (string) ($row['approval_status'] ?? ''),
            'payment_status' => (string) ($row['payment_status'] ?? ''),
            'payment_label' => $this->labelize((string) ($row['payment_status'] ?? 'not_started')),
            'total_employees' => (int) ($row['total_employees'] ?? 0),
            'net_payable_total' => (float) ($row['net_payable_total'] ?? 0),
            'net_payable_label' => $this->moneyLabel((float) ($row['net_payable_total'] ?? 0)),
            'payroll_month' => (string) ($row['payroll_month'] ?? ''),
            'payroll_month_label' => $this->monthLabel((string) ($row['payroll_month'] ?? '')),
            'pending_count' => (int) ($pending['total'] ?? 0),
            'latest_payslip' => array(),
        );
    }

    private function getEmployeePayrollSummary(array $scope): array
    {
        $summary = array('status' => 'not_started', 'payment_status' => '', 'net_payable_total' => 0, 'payroll_month' => '', 'pending_count' => 0, 'latest_payslip' => array());
        if (!$this->tableExists('hrms_payroll_run_items')) {
            return $summary;
        }

        $item = $this->fetchOne(
            "
            SELECT pri.net_payable, pri.payment_status, pri.status, pri.attendance_month, pr.payroll_month
            FROM hrms_payroll_run_items pri
            INNER JOIN hrms_payroll_runs pr ON pr.id = pri.payroll_run_id AND pr.brand_id = pri.brand_id
            WHERE pri.brand_id = ? AND pri.user_id = ?
            ORDER BY pri.attendance_month DESC, pri.id DESC
            LIMIT 1
            ",
            array((int) $scope['brand_id'], (int) $scope['user_id'])
        );

        $latestPayslip = array();
        if ($this->tableExists('hrms_payslips')) {
            $latestPayslip = $this->fetchOne(
                "
                SELECT payslip_number, payslip_month, status, pdf_path, released_at
                FROM hrms_payslips
                WHERE brand_id = ? AND user_id = ?
                ORDER BY payslip_month DESC, id DESC
                LIMIT 1
                ",
                array((int) $scope['brand_id'], (int) $scope['user_id'])
            );
        }

        return array(
            'status' => (string) ($item['status'] ?? 'not_started'),
            'status_label' => $this->labelize((string) ($item['status'] ?? 'not_started')),
            'payment_status' => (string) ($item['payment_status'] ?? ''),
            'payment_label' => $this->labelize((string) ($item['payment_status'] ?? 'not_started')),
            'total_employees' => 0,
            'net_payable_total' => (float) ($item['net_payable'] ?? 0),
            'net_payable_label' => $this->moneyLabel((float) ($item['net_payable'] ?? 0)),
            'payroll_month' => (string) ($item['payroll_month'] ?? ($item['attendance_month'] ?? '')),
            'payroll_month_label' => $this->monthLabel((string) ($item['payroll_month'] ?? ($item['attendance_month'] ?? ''))),
            'pending_count' => 0,
            'latest_payslip' => array(
                'number' => (string) ($latestPayslip['payslip_number'] ?? ''),
                'month' => (string) ($latestPayslip['payslip_month'] ?? ''),
                'month_label' => $this->monthLabel((string) ($latestPayslip['payslip_month'] ?? '')),
                'status' => (string) ($latestPayslip['status'] ?? ''),
                'status_label' => $this->labelize((string) ($latestPayslip['status'] ?? '')),
                'pdf_path' => (string) ($latestPayslip['pdf_path'] ?? ''),
                'released_at' => (string) ($latestPayslip['released_at'] ?? ''),
            ),
        );
    }

    private function getAppraisalSnapshot(array $scope): array
    {
        if (!$this->tableExists('hrms_appraisal_leaderboard_snapshots')) {
            return array('score' => 0, 'rank' => 0, 'badge' => '', 'period' => '', 'items' => array());
        }

        if ($scope['audience'] === 'employee' && !empty($scope['user_id'])) {
            $row = $this->fetchOne(
                "
                SELECT rank_no, performance_score, badge_label, period_start, period_end, generated_on
                FROM hrms_appraisal_leaderboard_snapshots
                WHERE brand_id = ? AND user_id = ?
                ORDER BY is_current DESC, period_end DESC, id DESC
                LIMIT 1
                ",
                array((int) $scope['brand_id'], (int) $scope['user_id'])
            );
            return array(
                'score' => (float) ($row['performance_score'] ?? 0),
                'rank' => (int) ($row['rank_no'] ?? 0),
                'badge' => (string) ($row['badge_label'] ?? ''),
                'period' => $this->formatDateRange($row['period_start'] ?? '', $row['period_end'] ?? ''),
                'items' => array(),
            );
        }

        list($whereSql, $params) = $this->buildRecordScopeWhere($scope, 's');
        $rows = $this->fetchAll(
            "
            SELECT s.user_id, s.rank_no, s.performance_score, s.badge_label, u.display_name, u.employee_code
            FROM hrms_appraisal_leaderboard_snapshots s
            INNER JOIN hrms_users u ON u.id = s.user_id AND u.brand_id = s.brand_id
            WHERE {$whereSql}
            ORDER BY s.is_current DESC, s.performance_score DESC, s.period_end DESC
            LIMIT 5
            ",
            $params
        );

        $items = array();
        foreach ($rows as $row) {
            $items[] = array(
                'user_id' => (int) ($row['user_id'] ?? 0),
                'name' => (string) ($row['display_name'] ?? 'User'),
                'employee_code' => (string) ($row['employee_code'] ?? ''),
                'score' => (float) ($row['performance_score'] ?? 0),
                'rank' => (int) ($row['rank_no'] ?? 0),
                'badge' => (string) ($row['badge_label'] ?? ''),
            );
        }

        $avg = $this->fetchOne(
            "SELECT AVG(s.performance_score) AS avg_score FROM hrms_appraisal_leaderboard_snapshots s WHERE {$whereSql}",
            $params
        );

        return array(
            'score' => round((float) ($avg['avg_score'] ?? 0), 1),
            'rank' => 0,
            'badge' => '',
            'period' => '',
            'items' => $items,
        );
    }

    private function getPeopleLifecycleSummary(array $scope): array
    {
        $data = array('pending_onboarding' => 0, 'open_hiring' => 0, 'new_hires' => 0, 'probation_due' => 0);
        $brandId = (int) $scope['brand_id'];

        if (in_array($scope['audience'], array('admin', 'hr'), true) && $this->tableExists('hrms_onboarding_records')) {
            $row = $this->fetchOne(
                "SELECT COUNT(*) AS total FROM hrms_onboarding_records WHERE brand_id = ? AND onboarding_status IN ('pending','in_progress')",
                array($brandId)
            );
            $data['pending_onboarding'] = (int) ($row['total'] ?? 0);
        }

        if (in_array($scope['audience'], array('admin', 'hr'), true) && $this->tableExists('hrms_hiring_requests')) {
            $row = $this->fetchOne(
                "SELECT COUNT(*) AS total FROM hrms_hiring_requests WHERE brand_id = ? AND status IN ('pending','approved','open')",
                array($brandId)
            );
            $data['open_hiring'] = (int) ($row['total'] ?? 0);
        }

        if ($this->tableExists('hrms_users')) {
            list($whereSql, $params) = $this->buildUserScopeWhere($scope, 'u');
            $params[] = date('Y-m-01');
            $params[] = date('Y-m-t');
            $row = $this->fetchOne(
                "SELECT COUNT(*) AS total FROM hrms_users u WHERE {$whereSql} AND u.joining_date BETWEEN ? AND ?",
                $params
            );
            $data['new_hires'] = (int) ($row['total'] ?? 0);

            list($where2, $params2) = $this->buildUserScopeWhere($scope, 'u');
            $params2[] = date('Y-m-d');
            $params2[] = date('Y-m-d', strtotime('+30 days'));
            $row = $this->fetchOne(
                "SELECT COUNT(*) AS total FROM hrms_users u WHERE {$where2} AND u.status = 'active' AND u.probation_end_date BETWEEN ? AND ?",
                $params2
            );
            $data['probation_due'] = (int) ($row['total'] ?? 0);
        }

        return $data;
    }

    private function getMessageCounts(array $scope): array
    {
        $brandId = (int) ($scope['brand_id'] ?? 0);
        $factorUserId = (int) ($scope['context_factor_user_id'] ?? 0);

        if ($brandId <= 0 || $factorUserId <= 0 || !$this->tableExists('hrms_message_thread_members')) {
            return array('unread' => 0, 'total_threads' => 0);
        }

        if ($this->tableExists('hrms_message_threads')) {
            $row = $this->fetchOne(
                "
                SELECT
                    COUNT(*) AS total_threads,
                    COALESCE(SUM(m.unread_count), 0) AS unread_total
                FROM hrms_message_thread_members m
                INNER JOIN hrms_message_threads t
                    ON t.id = m.thread_id
                   AND t.brand_id = m.brand_id
                   AND t.status = 'active'
                WHERE m.brand_id = ?
                  AND m.factor_user_id = ?
                  AND m.status = 'active'
                  AND m.is_archived = 0
                ",
                array($brandId, $factorUserId)
            );
        } else {
            $row = $this->fetchOne(
                "
                SELECT COUNT(*) AS total_threads, COALESCE(SUM(unread_count), 0) AS unread_total
                FROM hrms_message_thread_members
                WHERE brand_id = ? AND factor_user_id = ? AND status = 'active' AND is_archived = 0
                ",
                array($brandId, $factorUserId)
            );
        }

        return array(
            'unread' => (int) ($row['unread_total'] ?? 0),
            'total_threads' => (int) ($row['total_threads'] ?? 0),
        );
    }

    private function getAnnouncementCounts(array $scope): array
    {
        if (!$this->tableExists('hrms_announcements')) {
            return array('unread' => 0, 'total' => 0);
        }

        $brandId = (int) ($scope['brand_id'] ?? 0);
        $userId = (int) ($scope['context_user_id'] ?? $scope['user_id'] ?? 0);

        if ($brandId <= 0) {
            return array('unread' => 0, 'total' => 0);
        }

        $activeSql = "
            FROM hrms_announcements a
            WHERE a.brand_id = ?
              AND a.status = 'active'
              AND (a.expires_at IS NULL OR a.expires_at > NOW())
        ";

        $total = $this->fetchOne(
            "SELECT COUNT(*) AS total " . $activeSql,
            array($brandId)
        );

        $totalCount = (int) ($total['total'] ?? 0);

        if ($userId <= 0 || !$this->tableExists('hrms_announcement_reads')) {
            return array('unread' => $totalCount, 'total' => $totalCount);
        }

        $unread = $this->fetchOne(
            "
            SELECT COUNT(*) AS total
            " . $activeSql . "
              AND NOT EXISTS (
                    SELECT 1
                    FROM hrms_announcement_reads r
                    WHERE r.brand_id = a.brand_id
                      AND r.announcement_id = a.id
                      AND r.user_id = ?
              )
            ",
            array($brandId, $userId)
        );

        return array(
            'unread' => (int) ($unread['total'] ?? 0),
            'total' => $totalCount,
        );
    }

    private function buildKpis(array $scope, int $totalEmployees, int $activeEmployees, array $today, int $pendingRequests, int $pendingCorrections, array $payroll, array $myMonth, array $peopleLifecycle, array $appraisal, array $messages, array $announcements): array
    {
        if ($scope['audience'] === 'employee') {
            return array(
                array('label' => 'Attendance %', 'value' => $this->numberLabel($myMonth['percentage']) . '%', 'note' => 'Current month', 'icon' => 'activity', 'tone' => 'primary'),
                array('label' => 'Present Days', 'value' => (string) $myMonth['present_days'], 'note' => 'This month', 'icon' => 'user-check', 'tone' => 'success'),
                array('label' => 'My Requests', 'value' => (string) $pendingRequests, 'note' => 'Pending', 'icon' => 'send', 'tone' => 'warning'),
                array('label' => 'Messages', 'value' => (string) ($messages['unread'] ?? 0), 'note' => 'Unread', 'icon' => 'message-circle', 'tone' => 'info'),
                array('label' => 'Payslip', 'value' => $payroll['payroll_month_label'] !== '' ? $payroll['payroll_month_label'] : '—', 'note' => $payroll['payment_label'] ?? 'Not started', 'icon' => 'wallet-cards', 'tone' => 'purple'),
                array('label' => 'Appraisal', 'value' => $appraisal['score'] > 0 ? $this->numberLabel($appraisal['score']) : '—', 'note' => $appraisal['badge'] !== '' ? $appraisal['badge'] : 'Latest score', 'icon' => 'award', 'tone' => 'orange'),
            );
        }

        if ($scope['audience'] === 'hr') {
            return array(
                array('label' => 'Active Employees', 'value' => (string) $activeEmployees, 'note' => $totalEmployees . ' total', 'icon' => 'users', 'tone' => 'primary'),
                array('label' => 'Pending Requests', 'value' => (string) $pendingRequests, 'note' => 'HR queue', 'icon' => 'inbox', 'tone' => 'warning'),
                array('label' => 'Corrections', 'value' => (string) $pendingCorrections, 'note' => 'Attendance fixes', 'icon' => 'file-pen-line', 'tone' => 'danger'),
                array('label' => 'Probation Due', 'value' => (string) ($peopleLifecycle['probation_due'] ?? 0), 'note' => 'Next 30 days', 'icon' => 'user-check', 'tone' => 'info'),
                array('label' => 'Onboarding', 'value' => (string) ($peopleLifecycle['pending_onboarding'] ?? 0), 'note' => 'Pending / in progress', 'icon' => 'clipboard-list', 'tone' => 'purple'),
                array('label' => 'Announcements', 'value' => (string) ($announcements['unread'] ?? 0), 'note' => 'Unread', 'icon' => 'megaphone', 'tone' => 'orange'),
            );
        }

        if ($scope['audience'] === 'manager') {
            return array(
                array('label' => 'Team Employees', 'value' => (string) $totalEmployees, 'note' => $activeEmployees . ' active', 'icon' => 'users', 'tone' => 'primary'),
                array('label' => 'Present Today', 'value' => (string) ($today['present_count'] ?? 0), 'note' => 'Checked in', 'icon' => 'user-check', 'tone' => 'success'),
                array('label' => 'Late Today', 'value' => (string) ($today['late_count'] ?? 0), 'note' => 'Grace exceeded', 'icon' => 'alarm-clock', 'tone' => 'warning'),
                array('label' => 'Absent / Leave', 'value' => (string) ((int) ($today['absent_count'] ?? 0) + (int) ($today['leave_count'] ?? 0)), 'note' => 'Today', 'icon' => 'user-x', 'tone' => 'danger'),
                array('label' => 'Team Requests', 'value' => (string) $pendingRequests, 'note' => 'Pending', 'icon' => 'send', 'tone' => 'info'),
                array('label' => 'Appraisal Avg', 'value' => $appraisal['score'] > 0 ? $this->numberLabel($appraisal['score']) : '—', 'note' => 'Team score', 'icon' => 'award', 'tone' => 'purple'),
            );
        }

        $presentPercent = $activeEmployees > 0 ? round(((int) ($today['present_count'] ?? 0) / $activeEmployees) * 100) : 0;
        return array(
            array('label' => 'Total Employees', 'value' => (string) $totalEmployees, 'note' => $activeEmployees . ' active', 'icon' => 'users', 'tone' => 'primary'),
            array('label' => 'Present Today', 'value' => (string) ($today['present_count'] ?? 0), 'note' => $presentPercent . '% of active', 'icon' => 'user-check', 'tone' => 'success'),
            array('label' => 'Late Today', 'value' => (string) ($today['late_count'] ?? 0), 'note' => 'Grace exceeded', 'icon' => 'alarm-clock', 'tone' => 'warning'),
            array('label' => 'Absent Today', 'value' => (string) ($today['absent_count'] ?? 0), 'note' => 'Not marked present', 'icon' => 'user-x', 'tone' => 'danger'),
            array('label' => 'Requests', 'value' => (string) ($pendingRequests + $pendingCorrections), 'note' => 'Pending', 'icon' => 'inbox', 'tone' => 'info'),
            array('label' => 'Payroll', 'value' => (string) ($payroll['pending_count'] ?? 0), 'note' => 'Unpaid / processing', 'icon' => 'wallet-cards', 'tone' => 'purple'),
        );
    }

    private function buildQuickActions(array $scope): array
    {
        if ($scope['audience'] === 'employee') {
            return array(
                array('label' => 'My Profile', 'desc' => 'Open employee details', 'icon' => 'user-round', 'route' => 'employee-details', 'tone' => 'primary'),
                array('label' => 'My Requests', 'desc' => 'Submit and track', 'icon' => 'send', 'route' => 'requests', 'tone' => 'info'),
                array('label' => 'My Attendance', 'desc' => 'Monthly view', 'icon' => 'calendar-days', 'route' => 'monthly-attendance', 'tone' => 'success'),
                array('label' => 'Payslips', 'desc' => 'Payroll records', 'icon' => 'wallet-cards', 'route' => 'payroll-records', 'tone' => 'purple'),
            );
        }

        if ($scope['audience'] === 'manager') {
            return array(
                array('label' => 'Team Attendance', 'desc' => 'Review today', 'icon' => 'calendar-days', 'route' => 'daily-attendance', 'tone' => 'primary'),
                array('label' => 'Team Requests', 'desc' => 'Review queue', 'icon' => 'send', 'route' => 'requests', 'tone' => 'warning'),
                array('label' => 'Messages', 'desc' => 'Team communication', 'icon' => 'message-circle', 'route' => 'messages', 'tone' => 'info'),
                array('label' => 'Appraisals', 'desc' => 'Team scores', 'icon' => 'award', 'route' => 'appraisals', 'tone' => 'purple'),
            );
        }

        if ($scope['audience'] === 'hr') {
            return array(
                array('label' => 'Add Employee', 'desc' => 'Create employee', 'icon' => 'user-plus', 'route' => 'employee-list', 'tone' => 'primary'),
                array('label' => 'Manual Attendance', 'desc' => 'Fix attendance', 'icon' => 'calendar-plus', 'route' => 'manual-attendance', 'tone' => 'success'),
                array('label' => 'Requests', 'desc' => 'Review queue', 'icon' => 'inbox', 'route' => 'requests', 'tone' => 'warning'),
                array('label' => 'Announcement', 'desc' => 'Open messages', 'icon' => 'megaphone', 'route' => 'messages', 'tone' => 'orange'),
            );
        }

        return array(
            array('label' => 'Add Employee', 'desc' => 'Create employee', 'icon' => 'user-plus', 'route' => 'employee-list', 'tone' => 'primary'),
            array('label' => 'Manual Attendance', 'desc' => 'Mark or correct', 'icon' => 'calendar-plus', 'route' => 'manual-attendance', 'tone' => 'success'),
            array('label' => 'Process Payroll', 'desc' => 'Payroll run', 'icon' => 'wallet-cards', 'route' => 'process-payroll', 'tone' => 'purple'),
            array('label' => 'Requests', 'desc' => 'Pending inbox', 'icon' => 'inbox', 'route' => 'requests', 'tone' => 'warning'),
        );
    }

    private function buildRequestActions(array $scope): array
    {
        return array(
            array('type' => 'leave', 'label' => 'Leave Request', 'desc' => 'Apply', 'icon' => 'calendar-off'),
            array('type' => 'attendance_correction', 'label' => 'Attendance Correction', 'desc' => 'Apply', 'icon' => 'file-pen-line'),
            array('type' => 'work_from_home', 'label' => 'Work From Home', 'desc' => 'Apply', 'icon' => 'home'),
            array('type' => 'overtime', 'label' => 'Overtime Request', 'desc' => 'Apply', 'icon' => 'timer'),
        );
    }

    private function getRecentRequests(array $scope, int $limit = 6): array
    {
        if (!$this->tableExists('hrms_requests')) {
            return array();
        }

        list($whereSql, $params) = $this->buildRecordScopeWhere($scope, 'r');
        $limit = $this->safeLimit($limit, 6, 20);
        $rows = $this->fetchAll(
            "
            SELECT r.id, r.user_id, r.request_type, r.request_code, r.title, r.from_date, r.to_date, r.status, r.created_at,
                   u.display_name, u.employee_code, des.designation_name
            FROM hrms_requests r
            INNER JOIN hrms_users u ON u.id = r.user_id AND u.brand_id = r.brand_id
            LEFT JOIN hrms_designations des ON des.id = u.designation_id
            WHERE {$whereSql}
            ORDER BY CASE WHEN r.status = 'pending' THEN 0 ELSE 1 END, r.created_at DESC, r.id DESC
            LIMIT {$limit}
            ",
            $params
        );

        $out = array();
        foreach ($rows as $row) {
            $name = (string) ($row['display_name'] ?? 'User');
            $out[] = array(
                'id' => (int) ($row['id'] ?? 0),
                'user_id' => (int) ($row['user_id'] ?? 0),
                'name' => $name,
                'employee_code' => (string) ($row['employee_code'] ?? ''),
                'role' => (string) ($row['designation_name'] ?? 'Employee'),
                'type' => $this->labelize((string) ($row['title'] ?: $row['request_type'])),
                'code' => (string) ($row['request_code'] ?? ''),
                'range' => $this->formatDateRange($row['from_date'] ?? '', $row['to_date'] ?? ''),
                'status' => (string) ($row['status'] ?? 'pending'),
                'status_label' => $this->labelize((string) ($row['status'] ?? 'pending')),
                'created_label' => $this->timeAgo((string) ($row['created_at'] ?? '')),
                'avatar' => $this->initials($name),
            );
        }
        return $out;
    }

    private function getRecentCorrections(array $scope, int $limit = 5): array
    {
        if (!$this->tableExists('hrms_attendance_corrections')) {
            return array();
        }

        list($whereSql, $params) = $this->buildRecordScopeWhere($scope, 'c');
        $limit = $this->safeLimit($limit, 5, 20);
        $rows = $this->fetchAll(
            "
            SELECT c.id, c.user_id, c.attendance_date, c.correction_type, c.status, c.created_at,
                   u.display_name, u.employee_code, des.designation_name
            FROM hrms_attendance_corrections c
            INNER JOIN hrms_users u ON u.id = c.user_id AND u.brand_id = c.brand_id
            LEFT JOIN hrms_designations des ON des.id = u.designation_id
            WHERE {$whereSql}
            ORDER BY CASE WHEN c.status = 'pending' THEN 0 ELSE 1 END, c.created_at DESC, c.id DESC
            LIMIT {$limit}
            ",
            $params
        );

        $out = array();
        foreach ($rows as $row) {
            $name = (string) ($row['display_name'] ?? 'User');
            $out[] = array(
                'id' => (int) ($row['id'] ?? 0),
                'user_id' => (int) ($row['user_id'] ?? 0),
                'name' => $name,
                'employee_code' => (string) ($row['employee_code'] ?? ''),
                'role' => (string) ($row['designation_name'] ?? 'Employee'),
                'date' => $this->formatShortDate($row['attendance_date'] ?? ''),
                'type' => $this->labelize((string) ($row['correction_type'] ?? 'Correction')),
                'status' => (string) ($row['status'] ?? 'pending'),
                'status_label' => $this->labelize((string) ($row['status'] ?? 'pending')),
                'created_label' => $this->timeAgo((string) ($row['created_at'] ?? '')),
                'avatar' => $this->initials($name),
            );
        }
        return $out;
    }

    private function getRecentActivities(array $scope, int $limit = 8): array
    {
        if (!$this->tableExists('hrms_audit_logs')) {
            return array();
        }

        $where = array('a.brand_id = ?');
        $params = array((int) $scope['brand_id']);
        if ($scope['audience'] === 'employee' && !empty($scope['user_id'])) {
            $where[] = 'a.user_id = ?';
            $params[] = (int) $scope['user_id'];
        } elseif ($scope['audience'] === 'manager') {
            if (!empty($scope['department_id'])) {
                $where[] = '(u.department_id = ? OR a.user_id IS NULL)';
                $params[] = (int) $scope['department_id'];
            } elseif (!empty($scope['branch_id'])) {
                $where[] = '(u.branch_id = ? OR a.user_id IS NULL)';
                $params[] = (int) $scope['branch_id'];
            }
        }

        $limit = $this->safeLimit($limit, 8, 30);
        $rows = $this->fetchAll(
            "
            SELECT a.id, a.user_id, a.action_key, a.module_key, a.created_at, u.display_name
            FROM hrms_audit_logs a
            LEFT JOIN hrms_users u ON u.id = a.user_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY a.created_at DESC, a.id DESC
            LIMIT {$limit}
            ",
            $params
        );

        $out = array();
        foreach ($rows as $row) {
            $person = trim((string) ($row['display_name'] ?? 'System'));
            if ($person === '') {
                $person = 'System';
            }
            $out[] = array(
                'user_id' => (int) ($row['user_id'] ?? 0),
                'person' => $person,
                'text' => $this->labelize((string) ($row['action_key'] ?? 'updated')) . ' · ' . $this->labelize((string) ($row['module_key'] ?? 'system')),
                'time' => $this->timeAgo((string) ($row['created_at'] ?? '')),
                'icon' => 'circle-check',
            );
        }
        return $out;
    }

    private function getAttendanceTrend(array $scope, string $monthStart, string $monthEnd): array
    {
        if (!$this->tableExists('hrms_daily_attendance')) {
            return array();
        }

        list($whereSql, $params) = $this->buildRecordScopeWhere($scope, 'a');
        $params[] = $monthStart;
        $params[] = $monthEnd;
        $rows = $this->fetchAll(
            "
            SELECT a.attendance_date,
                   COUNT(*) AS total_records,
                   SUM(CASE WHEN a.status IN ('present','late','work_from_home') THEN 1 WHEN a.status = 'half_day' THEN 0.5 ELSE 0 END) AS score_records
            FROM hrms_daily_attendance a
            WHERE {$whereSql} AND a.attendance_date BETWEEN ? AND ?
            GROUP BY a.attendance_date
            ORDER BY a.attendance_date ASC
            ",
            $params
        );

        $byDate = array();
        foreach ($rows as $row) {
            $total = (int) ($row['total_records'] ?? 0);
            $score = (float) ($row['score_records'] ?? 0);
            $byDate[(string) $row['attendance_date']] = $total > 0 ? round(($score / $total) * 100, 1) : 0;
        }

        $series = array();
        $cursor = strtotime($monthStart);
        $end = strtotime($monthEnd);
        while ($cursor && $cursor <= $end) {
            $date = date('Y-m-d', $cursor);
            $series[] = array('date' => $date, 'label' => date('d', $cursor), 'value' => isset($byDate[$date]) ? $byDate[$date] : 0);
            $cursor = strtotime('+1 day', $cursor);
        }
        return $series;
    }

    private function getDepartmentAbsence(array $scope, string $monthStart, string $monthEnd): array
    {
        if (!$this->tableExists('hrms_daily_attendance')) {
            return array();
        }

        list($whereSql, $params) = $this->buildRecordScopeWhere($scope, 'a');
        $params[] = $monthStart;
        $params[] = $monthEnd;
        $rows = $this->fetchAll(
            "
            SELECT COALESCE(d.department_name, 'Unassigned') AS label,
                   SUM(CASE WHEN a.status IN ('absent','on_leave','missed_punch') THEN 1 ELSE 0 END) AS value
            FROM hrms_daily_attendance a
            LEFT JOIN hrms_departments d ON d.id = a.department_id
            WHERE {$whereSql} AND a.attendance_date BETWEEN ? AND ?
            GROUP BY COALESCE(d.department_name, 'Unassigned')
            HAVING value > 0
            ORDER BY value DESC
            LIMIT 8
            ",
            $params
        );

        $out = array();
        foreach ($rows as $row) {
            $out[] = array('label' => (string) ($row['label'] ?? 'Unassigned'), 'value' => (int) ($row['value'] ?? 0));
        }
        return $out;
    }

    private function getPeopleWatch(array $scope): array
    {
        if (!$this->tableExists('hrms_users')) {
            return array();
        }

        list($whereSql, $params) = $this->buildUserScopeWhere($scope, 'u');
        $params[] = date('Y-m-d');
        $params[] = date('Y-m-d', strtotime('+30 days'));
        $rows = $this->fetchAll(
            "
            SELECT u.id, u.display_name, u.employee_code, u.employment_type, u.employment_stage, u.probation_end_date, d.department_name, des.designation_name
            FROM hrms_users u
            LEFT JOIN hrms_departments d ON d.id = u.department_id
            LEFT JOIN hrms_designations des ON des.id = u.designation_id
            WHERE {$whereSql}
              AND u.status = 'active'
              AND (
                    u.probation_end_date BETWEEN ? AND ?
                    OR u.employment_stage IN ('onboarding','probation','trainee','notice_period')
                  )
            ORDER BY u.probation_end_date IS NULL ASC, u.probation_end_date ASC, u.id DESC
            LIMIT 6
            ",
            $params
        );

        $out = array();
        foreach ($rows as $row) {
            $name = (string) ($row['display_name'] ?? 'User');
            $out[] = array(
                'id' => (int) ($row['id'] ?? 0),
                'name' => $name,
                'employee_code' => (string) ($row['employee_code'] ?? ''),
                'department' => (string) ($row['department_name'] ?? ''),
                'designation' => (string) ($row['designation_name'] ?? ''),
                'stage' => (string) ($row['employment_stage'] ?? ''),
                'stage_label' => $this->labelize((string) ($row['employment_stage'] ?? '')),
                'date_label' => $this->formatShortDate($row['probation_end_date'] ?? ''),
                'avatar' => $this->initials($name),
            );
        }
        return $out;
    }

    private function emptyAttendanceCounts(): array
    {
        return array('total_marked' => 0, 'present_count' => 0, 'late_count' => 0, 'absent_count' => 0, 'leave_count' => 0, 'week_off_count' => 0, 'overtime_count' => 0);
    }

    private function tableExists(string $tableName): bool
    {
        $tableName = trim($tableName);
        if ($tableName === '') {
            return false;
        }
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?",
            array($tableName)
        );
        return (int) ($row['total'] ?? 0) > 0;
    }

    private function formatDateRange($from, $to): string
    {
        $fromLabel = $this->formatShortDate($from);
        $toLabel = $this->formatShortDate($to);
        if ($fromLabel === '—' && $toLabel === '—') {
            return 'Not set';
        }
        if ($toLabel === '—' || $toLabel === $fromLabel) {
            return $fromLabel;
        }
        return $fromLabel . ' – ' . $toLabel;
    }

    private function formatShortDate($date): string
    {
        $ts = strtotime((string) $date);
        return $ts ? date('M d, Y', $ts) : '—';
    }

    private function formatClock($dateTime): string
    {
        $ts = strtotime((string) $dateTime);
        return $ts ? date('h:i A', $ts) : '—';
    }

    private function monthLabel(string $month): string
    {
        $month = trim($month);
        if ($month === '') {
            return '';
        }
        $ts = strtotime($month . '-01');
        if (!$ts) {
            $ts = strtotime($month);
        }
        return $ts ? date('M Y', $ts) : $month;
    }

    private function minutesLabel(int $minutes): string
    {
        $hours = floor(max(0, $minutes) / 60);
        $mins = max(0, $minutes) % 60;
        return $hours . 'h ' . str_pad((string) $mins, 2, '0', STR_PAD_LEFT) . 'm';
    }

    private function moneyLabel(float $value): string
    {
        if (abs($value) >= 10000000) {
            return '₹' . rtrim(rtrim(number_format($value / 10000000, 1), '0'), '.') . 'Cr';
        }
        if (abs($value) >= 100000) {
            return '₹' . rtrim(rtrim(number_format($value / 100000, 1), '0'), '.') . 'L';
        }
        return '₹' . number_format($value, 0);
    }

    private function initials(string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            return 'U';
        }
        $parts = preg_split('/\s+/', $name);
        $first = strtoupper(substr($parts[0] ?? 'U', 0, 1));
        $last = count($parts) > 1 ? strtoupper(substr($parts[count($parts) - 1], 0, 1)) : '';
        return $first . ($last !== '' && $last !== $first ? $last : '');
    }

    private function labelize(string $value): string
    {
        $value = str_replace('_', ' ', trim($value));
        return $value === '' ? '' : ucwords($value);
    }

    private function numberLabel($value): string
    {
        if (is_numeric($value)) {
            return rtrim(rtrim(number_format((float) $value, 1, '.', ''), '0'), '.');
        }
        return (string) $value;
    }

    private function timeAgo(string $datetime): string
    {
        $ts = strtotime($datetime);
        if (!$ts) {
            return '';
        }
        $diff = time() - $ts;
        if ($diff < 60) {
            return 'Just now';
        }
        if ($diff < 3600) {
            return floor($diff / 60) . ' min ago';
        }
        if ($diff < 86400) {
            return floor($diff / 3600) . ' hr ago';
        }
        if ($diff < 172800) {
            return 'Yesterday';
        }
        return date('M d, Y', $ts);
    }
}
