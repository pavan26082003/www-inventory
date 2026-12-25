<?php

namespace App\Models\HRMS\Appraisals;

use App\Models\HRMS\HRMSPerformanceRulesModel;
use Throwable;

/**
 * Appraisal Dashboard read/aggregation model.
 * Owns Dashboard Overview, Analytics/Reports and legacy performance-insight leaderboard reads.
 * Cross-domain review/result access is explicit and read-only.
 * PHP 7.4 compatible.
 */
class AppraisalDashboardModel extends AppraisalBaseModel
{
public function getLeaderboardPageData($brandId, array $filters = [], array $viewerContext = [])
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $scope = $this->resolveViewerScope($viewerContext);
        $viewerUserId = (int) ($scope['context_user_id'] ?? ($viewerContext['hrms_user_id'] ?? 0));
        $period = $this->resolvePeriod($filters);
        $rulesModel = new HRMSPerformanceRulesModel();
        $performanceRules = $rulesModel->getRulesForBrand($brandId);

        // Company-wide fetch for admin/HR/employee. Dimensional filters apply later in the UI only.
        $rankingFilters = $this->rankingFiltersForScope($filters, $scope);

        $rows = $this->buildLeaderboardRows($brandId, $period, $rankingFilters);
        $fallback = null;

        if (empty($rows)) {
            $latestMonth = $this->latestAttendanceMonth($brandId);
            if ($latestMonth) {
                $fallback = [
                    'requested_period' => $period,
                    'message' => 'No attendance rows were found for the selected period, so the latest available month is shown.',
                ];
                $period = $this->resolvePeriod([
                    'period_type' => 'monthly',
                    'period_month' => $latestMonth,
                ]);
                $rows = $this->buildLeaderboardRows($brandId, $period, $rankingFilters);
            }
        }

        $rows = $this->ensureViewerLeaderboardRow($brandId, $rows, $period, $viewerContext);

        $category = isset($filters['category']) ? $filters['category'] : 'overall';
        $companyRows = $this->applyCategorySort($rows, $category);
        $companyRows = $this->rankRows($companyRows);

        $displayFilters = $this->resolveDisplayFilters($filters, $scope);
        $displayRows = $this->filterRowsByFilters($companyRows, $displayFilters);
        $departmentRows = $this->filterRowsByFilters($companyRows, $this->departmentScopeFilters($scope));

        // Employees see the same company-wide rankings as admin; managers stay department-scoped.
        $leaderboardSourceRows = $scope['audience'] === 'manager' ? $displayRows : $companyRows;
        $statsRows = $scope['audience'] === 'manager' ? $displayRows : $companyRows;

        $topCount = isset($filters['top_count']) ? (int) $filters['top_count'] : 25;
        if ($topCount < 5) {
            $topCount = 25;
        }
        if ($topCount > 100) {
            $topCount = 100;
        }

        $myPerformance = $this->buildMyPerformance($companyRows, $departmentRows, $viewerUserId);
        $leaderboardRows = $this->buildLeaderboardSlice($leaderboardSourceRows, $topCount, $viewerUserId);

        return [
            'filters' => $this->normaliseFilters($filters, $scope),
            'period' => $period,
            'fallback' => $fallback,
            'summary' => $this->buildSummary($statsRows),
            'podium' => array_slice($statsRows, 0, 3),
            'leaderboardRows' => $leaderboardRows,
            'categoryWinners' => $this->categoryWinners($statsRows),
            'departmentToppers' => $this->departmentToppers($statsRows),
            'lookups' => $this->getLookups($brandId),
            'scoreWeights' => $rulesModel->scoreWeightLabels($performanceRules),
            'performance_rules' => $performanceRules,
            'snapshotInfo' => $this->snapshotInfo($brandId, $period),
            'generatedAt' => date('Y-m-d H:i:s'),
            'viewer_scope' => $scope,
            'my_performance' => $myPerformance,
            'current_user_id' => $viewerUserId,
            'leaderboard_scope_label' => $this->leaderboardScopeLabel($scope, $displayFilters),
        ];
    }


public function getLatestAvailableMonth($brandId): string
    {
        $month = $this->latestAttendanceMonth(\App\Services\HRMS\FactorOrganizationKey::id($brandId));
        return $month ?: date('Y-m');
    }


public function getLookups($brandId)
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        return [
            'branches' => $this->fetchLookupRows('branches', $brandId, 'branch_name'),
            'departments' => $this->fetchLookupRows('departments', $brandId, 'department_name'),
            'designations' => $this->fetchLookupRows('designations', $brandId, 'designation_name'),
        ];
    }


private function fetchLookupRows($tableKey, $brandId, $labelColumn)
    {
        $table = $this->tables[$tableKey];
        if (!$this->hasTable($table)) {
            return [];
        }

        try {
            return $this->fetchAll(
                "SELECT id, {$labelColumn} AS label FROM {$table} WHERE brand_id = ? AND status = 'active' ORDER BY {$labelColumn} ASC",
                [$brandId]
            );
        } catch (Throwable $e) {
            return [];
        }
    }


private function normaliseFilters(array $filters, array $scope = [])
    {
        $audience = (string) ($scope['audience'] ?? '');
        $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($filters['branch_id'] ?? '');
        $departmentId = isset($filters['department_id']) ? (int) $filters['department_id'] : 0;
        $designationId = isset($filters['designation_id']) ? (int) $filters['designation_id'] : 0;

        if (in_array($audience, ['admin', 'hr', 'employee'], true)) {
            $branchId = '';
            $departmentId = 0;
            $designationId = 0;
        } elseif ($audience === 'manager' && $departmentId <= 0 && !empty($scope['department_id'])) {
            $departmentId = (int) $scope['department_id'];
        }

        return [
            'period_type' => isset($filters['period_type']) ? (string) $filters['period_type'] : 'weekly',
            'period_month' => isset($filters['period_month']) ? (string) $filters['period_month'] : date('Y-m'),
            'period_year' => isset($filters['period_year']) ? (string) $filters['period_year'] : date('Y'),
            'period_start' => isset($filters['period_start']) ? (string) $filters['period_start'] : '',
            'period_end' => isset($filters['period_end']) ? (string) $filters['period_end'] : '',
            'branch_id' => $branchId,
            'department_id' => $departmentId,
            'designation_id' => $designationId,
            'category' => isset($filters['category']) ? (string) $filters['category'] : 'overall',
            'top_count' => isset($filters['top_count']) ? (int) $filters['top_count'] : 25,
        ];
    }


private function rankingFiltersForScope(array $filters, array $scope): array
    {
        $rankingFilters = $filters;
        $audience = (string) ($scope['audience'] ?? '');

        if (in_array($audience, ['admin', 'hr', 'employee'], true)) {
            $rankingFilters['branch_id'] = '';
            $rankingFilters['department_id'] = 0;
            $rankingFilters['designation_id'] = 0;

            return $rankingFilters;
        }

        if ($audience === 'manager') {
            if (empty($rankingFilters['department_id']) && !empty($scope['department_id'])) {
                $rankingFilters['department_id'] = (int) $scope['department_id'];
            }
        }

        return $rankingFilters;
    }


private function resolvePeriod(array $filters)
    {
        $type = isset($filters['period_type']) ? strtolower((string) $filters['period_type']) : 'weekly';
        $allowed = ['weekly', 'monthly', 'quarterly', 'half_yearly', 'yearly', 'custom'];
        if (!in_array($type, $allowed, true)) {
            $type = 'weekly';
        }

        if ($type === 'custom') {
            $start = $this->dateOrDefault(isset($filters['period_start']) ? $filters['period_start'] : '', date('Y-m-01'));
            $end = $this->dateOrDefault(isset($filters['period_end']) ? $filters['period_end'] : '', date('Y-m-d'));
            if (strtotime($end) < strtotime($start)) {
                $end = $start;
            }
            return $this->periodArray($type, $start, $end, 'Custom Range');
        }

        if ($type === 'monthly') {
            $month = isset($filters['period_month']) ? (string) $filters['period_month'] : date('Y-m');
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $month)) {
                $month = substr($month, 0, 7);
            }
            if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
                $month = date('Y-m');
            }
            $start = $month . '-01';
            $end = date('Y-m-t', strtotime($start));
            return $this->periodArray($type, $start, $end, date('M Y', strtotime($start)));
        }

        if ($type === 'quarterly') {
            $year = $this->intYear(isset($filters['period_year']) ? $filters['period_year'] : date('Y'));
            $quarter = isset($filters['quarter']) ? (int) $filters['quarter'] : (int) ceil(((int) date('n')) / 3);
            if ($quarter < 1 || $quarter > 4) {
                $quarter = 1;
            }
            $startMonth = (($quarter - 1) * 3) + 1;
            $start = sprintf('%04d-%02d-01', $year, $startMonth);
            $end = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $year, $startMonth + 2)));
            return $this->periodArray($type, $start, $end, 'Q' . $quarter . ' ' . $year);
        }

        if ($type === 'half_yearly') {
            $year = $this->intYear(isset($filters['period_year']) ? $filters['period_year'] : date('Y'));
            $half = isset($filters['half']) ? (int) $filters['half'] : (((int) date('n')) <= 6 ? 1 : 2);
            if ($half !== 2) {
                $half = 1;
            }
            $start = $half === 1 ? sprintf('%04d-01-01', $year) : sprintf('%04d-07-01', $year);
            $end = $half === 1 ? sprintf('%04d-06-30', $year) : sprintf('%04d-12-31', $year);
            return $this->periodArray($type, $start, $end, ($half === 1 ? 'H1 ' : 'H2 ') . $year);
        }

        if ($type === 'yearly') {
            $year = $this->intYear(isset($filters['period_year']) ? $filters['period_year'] : date('Y'));
            $start = sprintf('%04d-01-01', $year);
            $end = sprintf('%04d-12-31', $year);
            return $this->periodArray($type, $start, $end, 'Year ' . $year);
        }

        $todayTs = strtotime(date('Y-m-d'));
        $currentMondayTs = strtotime('monday this week', $todayTs);
        $startTs = strtotime('-7 days', $currentMondayTs);
        $endTs = strtotime('+6 days', $startTs);

        if (!empty($filters['period_start'])) {
            $startTs = strtotime((string) $filters['period_start']);
            if (!$startTs) {
                $startTs = strtotime('-7 days', $currentMondayTs);
            }
            $endTs = strtotime('+6 days', $startTs);
        }

        $start = date('Y-m-d', $startTs);
        $end = date('Y-m-d', $endTs);
        return $this->periodArray('weekly', $start, $end, date('M d', $startTs) . ' - ' . date('M d, Y', $endTs));
    }


private function periodArray($type, $start, $end, $label)
    {
        return [
            'type' => $type,
            'start' => $start,
            'end' => $end,
            'label' => $label,
            'start_label' => date('M d, Y', strtotime($start)),
            'end_label' => date('M d, Y', strtotime($end)),
            'next_snapshot_label' => $this->nextMondayLabel(),
        ];
    }


private function buildLeaderboardRows($brandId, array $period, array $filters)
    {
        $useMonthly = in_array($period['type'], ['monthly', 'quarterly', 'half_yearly', 'yearly'], true);
        $rows = $useMonthly ? $this->monthlyRows($brandId, $period, $filters) : $this->dailyRows($brandId, $period, $filters);

        if ($useMonthly && empty($rows)) {
            $rows = $this->dailyRows($brandId, $period, $filters);
        }

        $extras = $this->dailyExtras($brandId, $period, $filters);
        $corrections = $this->correctionCounts($brandId, $period, $filters);
        $manual = $this->manualCounts($brandId, $period, $filters);

        foreach ($rows as $index => $row) {
            $userId = (int) ($row['user_id'] ?? 0);
            $extra = isset($extras[$userId]) ? $extras[$userId] : [];
            $correctionCount = isset($corrections[$userId]) ? (int) $corrections[$userId] : 0;
            $manualCount = isset($manual[$userId]) ? (int) $manual[$userId] : 0;

            $rows[$index]['week_off_work_days'] = (float) ($extra['week_off_work_days'] ?? 0);
            $rows[$index]['holiday_work_days'] = (float) ($extra['holiday_work_days'] ?? 0);
            $rows[$index]['sunday_work_days'] = (float) ($extra['sunday_work_days'] ?? 0);
            $rows[$index]['missed_punch_days'] = (float) ($extra['missed_punch_days'] ?? 0);
            $rows[$index]['manual_entry_days'] = (float) (($extra['manual_entry_days'] ?? 0) + $manualCount);
            $rows[$index]['correction_count'] = (int) (($extra['daily_correction_days'] ?? 0) + $correctionCount);
            $rows[$index]['cl_used_days'] = (float) ($row['leave_days'] ?? 0);
            $rows[$index] = $this->scoreRow($rows[$index]);
        }

        return $this->mergeWorkHiveScores($brandId, $rows, $period);
    }


private function mergeWorkHiveScores($brandId, array $rows, array $period)
    {
        $table = $this->tables['work_snapshots'];
        $rulesModel = new HRMSPerformanceRulesModel();
        $rules = $rulesModel->getRulesForBrand(\App\Services\HRMS\FactorOrganizationKey::id($brandId));

        if (!$this->hasTable($table) || empty($rows)) {
            foreach ($rows as $index => $row) {
                $attendanceScore = (float) ($row['performance_score'] ?? 0);
                $rows[$index]['work_score'] = 0.0;
                $rows[$index]['combined_score'] = round($attendanceScore, 2);
            }
            return $rows;
        }

        $periodKey = substr((string) ($period['start'] ?? date('Y-m-01')), 0, 7);
        $userIds = [];
        foreach ($rows as $row) {
            $userId = (int) ($row['user_id'] ?? 0);
            if ($userId > 0) {
                $userIds[$userId] = $userId;
            }
        }

        $snapMap = [];
        if (!empty($userIds)) {
            $placeholders = implode(',', array_fill(0, count($userIds), '?'));
            $params = array_merge([\App\Services\HRMS\FactorOrganizationKey::id($brandId), $periodKey], array_values($userIds));
            $sql = "SELECT user_id, work_score, combined_score
                    FROM {$table}
                    WHERE brand_id = ? AND period_key = ? AND user_id IN ({$placeholders})
                    ORDER BY synced_at DESC, id DESC";

            try {
                $snapshots = $this->fetchAll($sql, $params);
                foreach ($snapshots as $snapshot) {
                    $uid = (int) ($snapshot['user_id'] ?? 0);
                    if ($uid > 0 && !isset($snapMap[$uid])) {
                        $snapMap[$uid] = $snapshot;
                    }
                }
            } catch (Throwable $e) {
                $snapMap = [];
            }
        }

        foreach ($rows as $index => $row) {
            $userId = (int) ($row['user_id'] ?? 0);
            $attendanceScore = (float) ($row['performance_score'] ?? 0);
            $workScore = (float) ($snapMap[$userId]['work_score'] ?? 0);
            $combinedScore = isset($snapMap[$userId]['combined_score'])
                ? (float) $snapMap[$userId]['combined_score']
                : $rulesModel->combinedScore($workScore, $attendanceScore, $rules);

            $rows[$index]['work_score'] = round($workScore, 2);
            $rows[$index]['combined_score'] = round($combinedScore, 2);
        }

        return $rows;
    }


private function monthlyRows($brandId, array $period, array $filters)
    {
        $monthly = $this->tables['monthly_attendance'];
        if (!$this->hasTable($monthly)) {
            return [];
        }

        $users = $this->tables['users'];
        $departments = $this->tables['departments'];
        $designations = $this->tables['designations'];

        $where = ["u.brand_id = ?", "u.user_type = 'employee'", "u.status = 'active'", "m.attendance_month >= ?", "m.attendance_month <= ?"];
        $params = [$brandId, substr($period['start'], 0, 7) . '-01', substr($period['end'], 0, 7) . '-01'];
        $this->appendEmployeeFilters($where, $params, $filters, 'u');

        $sql = "SELECT u.id AS user_id, u.employee_code, u.display_name, u.branch_id, u.department_id, u.designation_id,
                       COALESCE(d.department_name, 'No Department') AS department_name,
                       COALESCE(des.designation_name, 'Employee') AS designation_name,
                       COALESCE(SUM(m.working_days), 0) AS working_days,
                       COALESCE(SUM(m.present_days), 0) AS present_days,
                       COALESCE(SUM(m.late_days), 0) AS late_days,
                       COALESCE(SUM(m.absent_days), 0) AS absent_days,
                       COALESCE(SUM(m.leave_days), 0) AS leave_days,
                       COALESCE(SUM(m.week_off_days), 0) AS week_off_days,
                       COALESCE(SUM(m.holiday_days), 0) AS holiday_days,
                       COALESCE(SUM(m.half_days), 0) AS half_days,
                       COALESCE(SUM(m.payable_days), 0) AS payable_days,
                       COALESCE(SUM(m.total_work_minutes), 0) AS total_work_minutes,
                       COALESCE(SUM(m.total_late_minutes), 0) AS total_late_minutes,
                       COALESCE(SUM(m.total_overtime_minutes), 0) AS total_overtime_minutes
                FROM {$monthly} m
                INNER JOIN {$users} u ON u.id = m.user_id AND u.brand_id = m.brand_id
                LEFT JOIN {$departments} d ON d.id = u.department_id
                LEFT JOIN {$designations} des ON des.id = u.designation_id
                WHERE " . implode(' AND ', $where) . "
                GROUP BY u.id, u.employee_code, u.display_name, u.branch_id, u.department_id, u.designation_id, d.department_name, des.designation_name
                ORDER BY u.display_name ASC";

        try {
            return $this->attachFactorBranchNames($this->fetchAll($sql, $params));
        } catch (Throwable $e) {
            return [];
        }
    }


private function dailyRows($brandId, array $period, array $filters)
    {
        $daily = $this->tables['daily_attendance'];
        if (!$this->hasTable($daily)) {
            return [];
        }

        $users = $this->tables['users'];
        $departments = $this->tables['departments'];
        $designations = $this->tables['designations'];

        $where = ["u.brand_id = ?", "u.user_type = 'employee'", "u.status = 'active'"];
        $params = [$brandId];
        $this->appendEmployeeFilters($where, $params, $filters, 'u');

        $sql = "SELECT u.id AS user_id, u.employee_code, u.display_name, u.branch_id, u.department_id, u.designation_id,
                       COALESCE(d.department_name, 'No Department') AS department_name,
                       COALESCE(des.designation_name, 'Employee') AS designation_name,
                       COUNT(DISTINCT da.attendance_date) AS working_days,
                       SUM(CASE WHEN da.status IN ('present','late','work_from_home') THEN 1 ELSE 0 END) AS present_days,
                       SUM(CASE WHEN da.status = 'late' THEN 1 ELSE 0 END) AS late_days,
                       SUM(CASE WHEN da.status = 'absent' THEN 1 ELSE 0 END) AS absent_days,
                       SUM(CASE WHEN da.status = 'on_leave' THEN 1 ELSE 0 END) AS leave_days,
                       SUM(CASE WHEN da.status = 'week_off' THEN 1 ELSE 0 END) AS week_off_days,
                       SUM(CASE WHEN da.status = 'holiday' THEN 1 ELSE 0 END) AS holiday_days,
                       SUM(CASE WHEN da.status = 'half_day' THEN 1 ELSE 0 END) AS half_days,
                       SUM(CASE WHEN da.status IN ('present','late','work_from_home') THEN 1 WHEN da.status = 'half_day' THEN 0.5 ELSE 0 END) AS payable_days,
                       COALESCE(SUM(da.work_minutes), 0) AS total_work_minutes,
                       COALESCE(SUM(da.late_minutes), 0) AS total_late_minutes,
                       COALESCE(SUM(da.overtime_minutes), 0) AS total_overtime_minutes
                FROM {$users} u
                LEFT JOIN {$daily} da ON da.user_id = u.id AND da.brand_id = u.brand_id AND da.attendance_date >= ? AND da.attendance_date <= ?
                LEFT JOIN {$departments} d ON d.id = u.department_id
                LEFT JOIN {$designations} des ON des.id = u.designation_id
                WHERE " . implode(' AND ', $where) . "
                GROUP BY u.id, u.employee_code, u.display_name, u.branch_id, u.department_id, u.designation_id, d.department_name, des.designation_name
                HAVING working_days > 0
                ORDER BY u.display_name ASC";

        /* The LEFT JOIN date params must appear before WHERE params. */
        $queryParams = array_merge([$period['start'], $period['end']], $params);

        try {
            return $this->attachFactorBranchNames($this->fetchAll($sql, $queryParams));
        } catch (Throwable $e) {
            return [];
        }
    }


private function dailyExtras($brandId, array $period, array $filters)
    {
        $daily = $this->tables['daily_attendance'];
        if (!$this->hasTable($daily)) {
            return [];
        }

        $where = ["da.brand_id = ?", "da.attendance_date >= ?", "da.attendance_date <= ?"];
        $params = [$brandId, $period['start'], $period['end']];
        $this->appendDirectFilters($where, $params, $filters, 'da');

        $sql = "SELECT da.user_id,
                       SUM(CASE WHEN da.status IN ('present','late','work_from_home') AND DAYOFWEEK(da.attendance_date) = 1 THEN 1 ELSE 0 END) AS sunday_work_days,
                       SUM(CASE WHEN da.is_manual = 1 AND da.status = 'week_off' THEN 1 ELSE 0 END) AS week_off_work_days,
                       SUM(CASE WHEN da.is_manual = 1 AND da.status = 'holiday' THEN 1 ELSE 0 END) AS holiday_work_days,
                       SUM(CASE WHEN da.status = 'missed_punch' THEN 1 ELSE 0 END) AS missed_punch_days,
                       SUM(CASE WHEN da.is_manual = 1 OR da.source = 'manual' THEN 1 ELSE 0 END) AS manual_entry_days,
                       SUM(CASE WHEN da.is_correction_applied = 1 THEN 1 ELSE 0 END) AS daily_correction_days
                FROM {$daily} da
                WHERE " . implode(' AND ', $where) . "
                GROUP BY da.user_id";

        try {
            return $this->keyByUser($this->fetchAll($sql, $params));
        } catch (Throwable $e) {
            return [];
        }
    }


private function correctionCounts($brandId, array $period, array $filters)
    {
        $table = $this->tables['corrections'];
        $users = $this->tables['users'];
        if (!$this->hasTable($table)) {
            return [];
        }

        $where = ["c.brand_id = ?", "c.attendance_date >= ?", "c.attendance_date <= ?", "c.status = 'approved'"];
        $params = [$brandId, $period['start'], $period['end']];

        $joinClause = '';
        $userWhere = [];
        if (!empty($filters['viewer_user_id'])) {
            $where[] = 'c.user_id = ?';
            $params[] = (int) $filters['viewer_user_id'];
        }
        if (!empty($filters['branch_id'])) {
            $userWhere[] = "u.branch_id = ?";
            $params[] = \App\Services\HRMS\Authorization\FactorBranchId::normalize($filters['branch_id']);
        }
        if (!empty($filters['department_id'])) {
            $userWhere[] = "u.department_id = ?";
            $params[] = (int) $filters['department_id'];
        }
        if (!empty($filters['designation_id'])) {
            $userWhere[] = "u.designation_id = ?";
            $params[] = (int) $filters['designation_id'];
        }
        if (!empty($userWhere)) {
            $joinClause = "INNER JOIN {$users} u ON u.id = c.user_id AND " . implode(' AND ', $userWhere);
        }

        $sql = "SELECT c.user_id, COUNT(*) AS total FROM {$table} c {$joinClause} WHERE " . implode(' AND ', $where) . " GROUP BY c.user_id";
        try {
            return $this->keyValueByUser($this->fetchAll($sql, $params), 'total');
        } catch (Throwable $e) {
            return [];
        }
    }


private function manualCounts($brandId, array $period, array $filters)
    {
        $table = $this->tables['manual_items'];
        $users = $this->tables['users'];
        if (!$this->hasTable($table)) {
            return [];
        }

        $where = ["m.brand_id = ?", "m.attendance_date >= ?", "m.attendance_date <= ?", "m.validation_status IN ('applied','valid')"];
        $params = [$brandId, $period['start'], $period['end']];

        $joinClause = '';
        $userWhere = [];
        if (!empty($filters['viewer_user_id'])) {
            $where[] = 'm.user_id = ?';
            $params[] = (int) $filters['viewer_user_id'];
        }
        if (!empty($filters['branch_id'])) {
            $userWhere[] = "u.branch_id = ?";
            $params[] = \App\Services\HRMS\Authorization\FactorBranchId::normalize($filters['branch_id']);
        }
        if (!empty($filters['department_id'])) {
            $userWhere[] = "u.department_id = ?";
            $params[] = (int) $filters['department_id'];
        }
        if (!empty($filters['designation_id'])) {
            $userWhere[] = "u.designation_id = ?";
            $params[] = (int) $filters['designation_id'];
        }
        if (!empty($userWhere)) {
            $joinClause = "INNER JOIN {$users} u ON u.id = m.user_id AND " . implode(' AND ', $userWhere);
        }

        $sql = "SELECT m.user_id, COUNT(*) AS total FROM {$table} m {$joinClause} WHERE " . implode(' AND ', $where) . " GROUP BY m.user_id";
        try {
            return $this->keyValueByUser($this->fetchAll($sql, $params), 'total');
        } catch (Throwable $e) {
            return [];
        }
    }


private function appendEmployeeFilters(array &$where, array &$params, array $filters, $alias)
    {
        $prefix = $alias ? $alias . '.' : '';
        if (!empty($filters['viewer_user_id'])) {
            $where[] = $prefix . 'id = ?';
            $params[] = (int) $filters['viewer_user_id'];
        }
        if (!empty($filters['branch_id'])) {
            $where[] = $prefix . 'branch_id = ?';
            $params[] = \App\Services\HRMS\Authorization\FactorBranchId::normalize($filters['branch_id']);
        }
        if (!empty($filters['department_id'])) {
            $where[] = $prefix . 'department_id = ?';
            $params[] = (int) $filters['department_id'];
        }
        if (!empty($filters['designation_id'])) {
            $where[] = $prefix . 'designation_id = ?';
            $params[] = (int) $filters['designation_id'];
        }
    }


private function appendDirectFilters(array &$where, array &$params, array $filters, $alias)
    {
        $prefix = $alias ? $alias . '.' : '';
        if (!empty($filters['viewer_user_id'])) {
            $where[] = $prefix . 'user_id = ?';
            $params[] = (int) $filters['viewer_user_id'];
        }
        if (!empty($filters['branch_id'])) {
            $where[] = $prefix . 'branch_id = ?';
            $params[] = \App\Services\HRMS\Authorization\FactorBranchId::normalize($filters['branch_id']);
        }
        if (!empty($filters['department_id'])) {
            $where[] = $prefix . 'department_id = ?';
            $params[] = (int) $filters['department_id'];
        }
        if (!empty($filters['designation_id'])) {
            $where[] = $prefix . 'designation_id = ?';
            $params[] = (int) $filters['designation_id'];
        }
    }


private function scoreRow(array $row)
    {
        $workingDays = (float) ($row['working_days'] ?? 0);
        $presentDays = (float) ($row['present_days'] ?? 0);
        $lateDays = (float) ($row['late_days'] ?? 0);
        $absentDays = (float) ($row['absent_days'] ?? 0);
        $leaveDays = (float) ($row['leave_days'] ?? 0);
        $overtimeHours = ((float) ($row['total_overtime_minutes'] ?? 0)) / 60;
        $weeklyOffWorkDays = (float) ($row['week_off_work_days'] ?? 0) + (float) ($row['holiday_work_days'] ?? 0) + (float) ($row['sunday_work_days'] ?? 0);
        $missedPunchDays = (float) ($row['missed_punch_days'] ?? 0);
        $manualCorrection = (float) ($row['manual_entry_days'] ?? 0) + (float) ($row['correction_count'] ?? 0);

        $attendanceScore = $workingDays > 0 ? min(30, ($presentDays / $workingDays) * 30) : 0;
        $punctualityScore = max(0, 15 - ($lateDays * 2));
        $absenceScore = $absentDays <= 0 ? 15 : ($absentDays <= 1 ? 10 : ($absentDays <= 2 ? 5 : 0));
        $leaveScore = $leaveDays <= 0 ? 10 : ($leaveDays <= 1 ? 7 : ($leaveDays <= 2 ? 4 : 0));
        $overtimeScore = min($overtimeHours, 20) / 20 * 10;
        $weeklyOffScore = min($weeklyOffWorkDays, 4) / 4 * 10;
        $punchScore = $missedPunchDays <= 0 ? 5 : ($missedPunchDays <= 1 ? 3 : 0);
        $correctionScore = $manualCorrection <= 0 ? 5 : ($manualCorrection <= 1 ? 3 : 0);

        $score = $attendanceScore + $punctualityScore + $absenceScore + $leaveScore + $overtimeScore + $weeklyOffScore + $punchScore + $correctionScore;
        $score = max(0, min(100, $score));

        $row['attendance_score'] = round($attendanceScore, 2);
        $row['punctuality_score'] = round($punctualityScore, 2);
        $row['absence_score'] = round($absenceScore, 2);
        $row['leave_score'] = round($leaveScore, 2);
        $row['overtime_score'] = round($overtimeScore, 2);
        $row['weekly_off_score'] = round($weeklyOffScore, 2);
        $row['punch_accuracy_score'] = round($punchScore, 2);
        $row['correction_score'] = round($correctionScore, 2);
        $row['performance_score'] = round($score, 2);
        $row['overtime_hours'] = round($overtimeHours, 2);
        $row['weekly_off_support_days'] = round($weeklyOffWorkDays, 2);
        $row['attendance_percentage'] = $workingDays > 0 ? round(($presentDays / $workingDays) * 100, 2) : 0;
        $row['badge'] = $this->badgeForRow($row);

        return $row;
    }


private function badgeForRow(array $row)
    {
        $score = $this->overallScore($row);
        $late = (float) ($row['late_days'] ?? 0);
        $leave = (float) ($row['leave_days'] ?? 0);
        $absent = (float) ($row['absent_days'] ?? 0);
        $ot = (float) ($row['overtime_hours'] ?? 0);
        $weekend = (float) ($row['weekly_off_support_days'] ?? 0);

        if ($score < 50) {
            return ['key' => 'needs_attention', 'label' => 'Needs Attention'];
        }
        if ($score >= 90) {
            return ['key' => 'top_performer', 'label' => 'Top Performer'];
        }
        if ($absent <= 0 && $leave <= 0 && $late <= 0) {
            return ['key' => 'perfect_attendance', 'label' => 'Perfect Attendance'];
        }
        if ($late <= 0) {
            return ['key' => 'punctual_star', 'label' => 'Punctual Star'];
        }
        if ($ot >= 20) {
            return ['key' => 'overtime_support', 'label' => 'Overtime Support'];
        }
        if ($weekend >= 2) {
            return ['key' => 'weekend_support', 'label' => 'Weekend Support'];
        }
        if ($leave <= 0) {
            return ['key' => 'zero_leave', 'label' => 'Zero Leave'];
        }
        return ['key' => 'reliable', 'label' => 'Reliable'];
    }


private function applyCategorySort(array $rows, $category)
    {
        $category = (string) $category;
        usort($rows, function ($a, $b) use ($category) {
            $scoreA = $this->categoryValue($a, $category);
            $scoreB = $this->categoryValue($b, $category);
            if ($scoreA == $scoreB) {
                $tieA = $category === 'overall' ? $this->overallScore($a) : (float) ($a['performance_score'] ?? 0);
                $tieB = $category === 'overall' ? $this->overallScore($b) : (float) ($b['performance_score'] ?? 0);
                return $tieB <=> $tieA;
            }
            return $scoreB <=> $scoreA;
        });
        return $rows;
    }


private function categoryValue(array $row, $category)
    {
        if ($category === 'attendance') {
            return (float) ($row['attendance_percentage'] ?? 0);
        }
        if ($category === 'punctuality') {
            return (float) ($row['punctuality_score'] ?? 0);
        }
        if ($category === 'zero_leave') {
            return ((float) ($row['leave_days'] ?? 0) <= 0) ? 100 + (float) ($row['performance_score'] ?? 0) : (float) ($row['leave_score'] ?? 0);
        }
        if ($category === 'overtime') {
            return (float) ($row['overtime_hours'] ?? 0);
        }
        if ($category === 'weekly_off') {
            return (float) ($row['weekly_off_support_days'] ?? 0);
        }
        if ($category === 'reliability') {
            return (float) ($row['punch_accuracy_score'] ?? 0) + (float) ($row['correction_score'] ?? 0);
        }
        return $this->overallScore($row);
    }


private function overallScore(array $row): float
    {
        if (isset($row['combined_score']) && $row['combined_score'] !== '') {
            return (float) $row['combined_score'];
        }

        return (float) ($row['performance_score'] ?? 0);
    }


private function rankRows(array $rows)
    {
        $rank = 1;
        foreach ($rows as $index => $row) {
            $rows[$index]['rank_no'] = $rank;
            $rank++;
        }
        return $rows;
    }


private function buildSummary(array $rows)
    {
        $summary = [
            'employee_count' => count($rows),
            'top_score' => 0,
            'top_performer' => null,
            'perfect_attendance' => 0,
            'zero_leave' => 0,
            'total_overtime_hours' => 0,
            'weekly_off_workers' => 0,
            'needs_attention' => 0,
        ];

        foreach ($rows as $row) {
            $score = $this->overallScore($row);
            if ($score > $summary['top_score']) {
                $summary['top_score'] = $score;
                $summary['top_performer'] = $row;
            }
            if ((float) ($row['absent_days'] ?? 0) <= 0 && (float) ($row['late_days'] ?? 0) <= 0) {
                $summary['perfect_attendance']++;
            }
            if ((float) ($row['leave_days'] ?? 0) <= 0) {
                $summary['zero_leave']++;
            }
            $summary['total_overtime_hours'] += (float) ($row['overtime_hours'] ?? 0);
            if ((float) ($row['weekly_off_support_days'] ?? 0) > 0) {
                $summary['weekly_off_workers']++;
            }
            if ($score < 50) {
                $summary['needs_attention']++;
            }
        }

        $summary['top_score'] = round($summary['top_score'], 2);
        $summary['total_overtime_hours'] = round($summary['total_overtime_hours'], 2);
        return $summary;
    }


private function categoryWinners(array $rows)
    {
        return [
            'overall' => $this->bestByOverall($rows),
            'attendance' => $this->bestBy($rows, 'attendance_percentage'),
            'punctuality' => $this->bestBy($rows, 'punctuality_score'),
            'overtime' => $this->bestBy($rows, 'overtime_hours'),
            'weekly_off' => $this->bestBy($rows, 'weekly_off_support_days'),
            'reliability' => $this->bestByCombined($rows, ['punch_accuracy_score', 'correction_score']),
        ];
    }


private function departmentToppers(array $rows)
    {
        $groups = [];
        foreach ($rows as $row) {
            $key = (string) ($row['department_id'] ?? 0);
            if (!isset($groups[$key]) || $this->overallScore($row) > $this->overallScore($groups[$key])) {
                $groups[$key] = $row;
            }
        }
        usort($groups, function ($a, $b) {
            return $this->overallScore($b) <=> $this->overallScore($a);
        });
        return array_slice($groups, 0, 8);
    }


private function bestBy(array $rows, $field)
    {
        $best = null;
        foreach ($rows as $row) {
            if ($best === null || (float) ($row[$field] ?? 0) > (float) ($best[$field] ?? 0)) {
                $best = $row;
            }
        }
        return $best;
    }


private function bestByCombined(array $rows, array $fields)
    {
        $best = null;
        $bestValue = -1;
        foreach ($rows as $row) {
            $value = 0;
            foreach ($fields as $field) {
                $value += (float) ($row[$field] ?? 0);
            }
            if ($value > $bestValue) {
                $best = $row;
                $bestValue = $value;
            }
        }
        return $best;
    }


private function latestAttendanceMonth($brandId)
    {
        $table = $this->tables['monthly_attendance'];
        if (!$this->hasTable($table)) {
            return null;
        }
        try {
            $users = $this->tables['users'];
            $row = $this->fetchOne(
                "SELECT MAX(m.attendance_month) AS attendance_month
                 FROM {$table} m
                 INNER JOIN {$users} u ON u.id = m.user_id AND u.brand_id = m.brand_id
                 WHERE m.brand_id = ? AND u.user_type = 'employee' AND u.status = 'active' AND m.working_days > 0",
                [\App\Services\HRMS\FactorOrganizationKey::id($brandId)]
            );
            if (!empty($row['attendance_month'])) {
                return substr((string) $row['attendance_month'], 0, 7);
            }
        } catch (Throwable $e) {
            return null;
        }
        return null;
    }


private function snapshotInfo($brandId, array $period)
    {
        $table = $this->tables['snapshots'];
        $info = [
            'enabled' => $this->hasTable($table),
            'latest_generated_at' => null,
            'published_rows' => 0,
            'cadence' => 'Every Monday morning',
        ];
        if (!$info['enabled']) {
            return $info;
        }
        try {
            $row = $this->fetchOne(
                "SELECT MAX(generated_at) AS latest_generated_at, COUNT(*) AS rows_count
                 FROM {$table}
                 WHERE brand_id = ? AND period_type = ? AND period_start = ? AND period_end = ? AND status = 'published'",
                [\App\Services\HRMS\FactorOrganizationKey::id($brandId), $period['type'], $period['start'], $period['end']]
            );
            $info['latest_generated_at'] = $row['latest_generated_at'] ?? null;
            $info['published_rows'] = (int) ($row['rows_count'] ?? 0);
        } catch (Throwable $e) {
            return $info;
        }
        return $info;
    }


private function resolveViewerScope(array $context): array
    {
        $roleKeys = [];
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
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? '');
        $userId = (int) ($context['hrms_user_id'] ?? ($context['user_id'] ?? 0));
        $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($context['branch_id'] ?? '') ?: null;
        $departmentId = !empty($context['department_id']) ? (int) $context['department_id'] : null;

        $isAdmin = $userType === 'brand_admin'
            || $userType === 'admin'
            || in_array('admin', $roleKeys, true)
            || in_array('brand_admin', $roleKeys, true)
            || in_array('owner', $roleKeys, true)
            || in_array('*', (array) ($context['permissions'] ?? []), true);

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
            return [
                'audience' => 'admin',
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'department_id' => $departmentId,
                'user_id' => null,
                'context_user_id' => $userId,
                'label' => 'Company leaderboard',
            ];
        }

        if ($isHr) {
            return [
                'audience' => 'hr',
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'department_id' => $departmentId,
                'user_id' => null,
                'context_user_id' => $userId,
                'label' => 'Company leaderboard',
            ];
        }

        if ($isManager) {
            return [
                'audience' => 'manager',
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'department_id' => $departmentId,
                'user_id' => null,
                'context_user_id' => $userId,
                'label' => $departmentId ? 'Team leaderboard' : 'Scoped leaderboard',
            ];
        }

        return [
            'audience' => 'employee',
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'department_id' => $departmentId,
            'user_id' => $userId,
            'context_user_id' => $userId,
            'label' => 'Company rankings',
        ];
    }


private function resolveDisplayFilters(array $filters, array $scope): array
    {
        $out = $filters;
        if (in_array($scope['audience'], ['admin', 'hr', 'employee'], true)) {
            return $out;
        }

        if (empty($out['department_id']) && !empty($scope['department_id'])) {
            $out['department_id'] = (int) $scope['department_id'];
        }

        return $out;
    }


private function departmentScopeFilters(array $scope): array
    {
        $filters = [];
        if (!empty($scope['department_id'])) {
            $filters['department_id'] = (int) $scope['department_id'];
        }

        return $filters;
    }


private function ensureViewerLeaderboardRow($brandId, array $rows, array $period, array $viewerContext): array
    {
        $viewerUserId = (int) ($viewerContext['hrms_user_id'] ?? ($viewerContext['user_id'] ?? 0));
        if ($viewerUserId <= 0) {
            return $rows;
        }

        foreach ($rows as $row) {
            if ((int) ($row['user_id'] ?? 0) === $viewerUserId) {
                return $rows;
            }
        }

        $viewerFilters = ['viewer_user_id' => $viewerUserId];
        $viewerRow = [];

        $monthly = $this->monthlyRows($brandId, $period, $viewerFilters);
        if (!empty($monthly[0])) {
            $viewerRow = $monthly[0];
        } else {
            $daily = $this->dailyRows($brandId, $period, $viewerFilters);
            if (!empty($daily[0])) {
                $viewerRow = $daily[0];
            }
        }

        if (empty($viewerRow)) {
            $viewerRow = $this->buildViewerPlaceholderRow($brandId, $viewerUserId);
            if (empty($viewerRow)) {
                return $rows;
            }
            $viewerRow['missing_attendance_data'] = true;
        }

        $extras = $this->dailyExtras($brandId, $period, $viewerFilters);
        $corrections = $this->correctionCounts($brandId, $period, $viewerFilters);
        $manual = $this->manualCounts($brandId, $period, $viewerFilters);
        $userId = (int) ($viewerRow['user_id'] ?? 0);
        $extra = isset($extras[$userId]) ? $extras[$userId] : [];
        $correctionCount = isset($corrections[$userId]) ? (int) $corrections[$userId] : 0;
        $manualCount = isset($manual[$userId]) ? (int) $manual[$userId] : 0;

        $viewerRow['week_off_work_days'] = (float) ($extra['week_off_work_days'] ?? 0);
        $viewerRow['holiday_work_days'] = (float) ($extra['holiday_work_days'] ?? 0);
        $viewerRow['sunday_work_days'] = (float) ($extra['sunday_work_days'] ?? 0);
        $viewerRow['missed_punch_days'] = (float) ($extra['missed_punch_days'] ?? 0);
        $viewerRow['manual_entry_days'] = (float) (($extra['manual_entry_days'] ?? 0) + $manualCount);
        $viewerRow['correction_count'] = (int) (($extra['daily_correction_days'] ?? 0) + $correctionCount);
        $viewerRow['cl_used_days'] = (float) ($viewerRow['leave_days'] ?? 0);
        $viewerRow = $this->scoreRow($viewerRow);

        $merged = $this->mergeWorkHiveScores($brandId, [$viewerRow], $period);
        $rows[] = $merged[0] ?? $viewerRow;

        return $rows;
    }


private function buildViewerPlaceholderRow($brandId, int $viewerUserId): array
    {
        if ($viewerUserId <= 0) {
            return [];
        }

        $users = $this->tables['users'];
        $departments = $this->tables['departments'];
        $designations = $this->tables['designations'];

        if (!$this->hasTable($users)) {
            return [];
        }

        try {
            $row = $this->fetchOne(
                "SELECT u.id AS user_id, u.employee_code, u.display_name, u.branch_id, u.department_id, u.designation_id,
                        COALESCE(d.department_name, 'No Department') AS department_name,
                        COALESCE(des.designation_name, 'Employee') AS designation_name
                 FROM {$users} u
                 LEFT JOIN {$departments} d ON d.id = u.department_id
                 LEFT JOIN {$designations} des ON des.id = u.designation_id
                 WHERE u.brand_id = ? AND u.id = ? AND u.status = 'active'
                 LIMIT 1",
                [$brandId, $viewerUserId]
            );
        } catch (Throwable $e) {
            return [];
        }

        if (empty($row)) {
            return [];
        }

        $row['working_days'] = 0;
        $row['present_days'] = 0;
        $row['late_days'] = 0;
        $row['absent_days'] = 0;
        $row['leave_days'] = 0;
        $row['week_off_days'] = 0;
        $row['holiday_days'] = 0;
        $row['half_days'] = 0;
        $row['payable_days'] = 0;
        $row['total_work_minutes'] = 0;
        $row['total_late_minutes'] = 0;
        $row['total_overtime_minutes'] = 0;

        $named = $this->attachFactorBranchNames(array($row));
        return $named[0];
    }


private function filterRowsByFilters(array $rows, array $filters): array
    {
        return array_values(array_filter($rows, function (array $row) use ($filters) {
            if (!empty($filters['branch_id']) && \App\Services\HRMS\Authorization\FactorBranchId::normalize($row['branch_id'] ?? '') !== \App\Services\HRMS\Authorization\FactorBranchId::normalize($filters['branch_id'])) {
                return false;
            }
            if (!empty($filters['department_id']) && (int) ($row['department_id'] ?? 0) !== (int) $filters['department_id']) {
                return false;
            }
            if (!empty($filters['designation_id']) && (int) ($row['designation_id'] ?? 0) !== (int) $filters['designation_id']) {
                return false;
            }
            return true;
        }));
    }


private function buildMyPerformance(array $companyRows, array $displayRows, int $viewerUserId): ?array
    {
        if ($viewerUserId <= 0) {
            return null;
        }

        $myRow = null;
        foreach ($companyRows as $row) {
            if ((int) ($row['user_id'] ?? 0) === $viewerUserId) {
                $myRow = $row;
                break;
            }
        }

        if ($myRow === null) {
            return null;
        }

        $departmentRank = 0;
        foreach ($displayRows as $index => $row) {
            if ((int) ($row['user_id'] ?? 0) === $viewerUserId) {
                $departmentRank = $index + 1;
                break;
            }
        }

        $myRow['company_rank_no'] = (int) ($myRow['rank_no'] ?? 0);
        $myRow['department_rank_no'] = $departmentRank;
        $myRow['has_work_score'] = (float) ($myRow['work_score'] ?? 0) > 0;
        $myRow['missing_attendance_data'] = !empty($myRow['missing_attendance_data'])
            || ((float) ($myRow['working_days'] ?? 0) <= 0 && (float) ($myRow['present_days'] ?? 0) <= 0);

        if (!empty($myRow['missing_attendance_data'])) {
            $myRow['badge'] = ['key' => 'no_data', 'label' => 'Awaiting Attendance'];
        }

        return $myRow;
    }


private function buildLeaderboardSlice(array $displayRows, int $topCount, int $viewerUserId): array
    {
        $slice = array_slice($displayRows, 0, $topCount);
        if ($viewerUserId <= 0) {
            return $slice;
        }

        $hasViewer = false;
        foreach ($slice as $row) {
            if ((int) ($row['user_id'] ?? 0) === $viewerUserId) {
                $hasViewer = true;
                break;
            }
        }

        if ($hasViewer) {
            return $slice;
        }

        foreach ($displayRows as $row) {
            if ((int) ($row['user_id'] ?? 0) === $viewerUserId) {
                $slice[] = $row;
                break;
            }
        }

        return $slice;
    }


private function leaderboardScopeLabel(array $scope, array $displayFilters): string
    {
        if (in_array($scope['audience'], ['admin', 'hr', 'employee'], true)) {
            return 'Company-wide rankings';
        }

        if (!empty($displayFilters['department_id'])) {
            return (string) ($scope['label'] ?? 'Department rankings');
        }

        return (string) ($scope['label'] ?? 'Rankings');
    }


private function bestByOverall(array $rows)
    {
        $best = null;
        $bestScore = -1;
        foreach ($rows as $row) {
            $score = $this->overallScore($row);
            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $row;
            }
        }
        return $best;
    }


private function keyByUser(array $rows)
    {
        $out = [];
        foreach ($rows as $row) {
            $out[(int) ($row['user_id'] ?? 0)] = $row;
        }
        return $out;
    }


private function keyValueByUser(array $rows, $field)
    {
        $out = [];
        foreach ($rows as $row) {
            $out[(int) ($row['user_id'] ?? 0)] = $row[$field] ?? 0;
        }
        return $out;
    }


private function dateOrDefault($value, $default)
    {
        $ts = strtotime((string) $value);
        return $ts ? date('Y-m-d', $ts) : $default;
    }


private function intYear($value)
    {
        $year = (int) $value;
        if ($year < 2000 || $year > 2100) {
            $year = (int) date('Y');
        }
        return $year;
    }


private function nextMondayLabel()
    {
        $today = strtotime(date('Y-m-d'));
        $next = strtotime('next monday', $today);
        return date('M d, Y', $next);
    }


public function getOverviewPageData($brandId, int $viewerUserId, array $viewerContext = [], array $filters = []): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $viewerUserId = (int) $viewerUserId;
        $schema = $this->overviewSchemaStatus();
        if (empty($schema['schema_ready'])) {
            return array(
                'schema_ready' => false,
                'missing_tables' => $schema['missing_tables'],
                'summary' => $this->emptyOverviewSummary(),
                'active_cycles' => array(),
                'my_assignments' => array(),
                'team_queue' => array(),
                'final_results' => array(),
                'workflow_insights' => $this->emptyOverviewWorkflowInsights(),
                'performance_insights' => $this->emptyPerformanceInsights(),
                'audience' => 'employee',
                'viewer_label' => 'Employee View',
                'can_manage' => false,
            );
        }

        $canManageCycles = $this->canManageCyclesFromContext($viewerContext);
        $canManageTeam = $this->dashboardManagerCanManageAll($viewerContext);
        $canViewTeamQueue = $canManageTeam || $this->dashboardHasPermission($viewerContext, array(
            'appraisals.team_reviews.view',
            'appraisals.team_reviews.save_draft',
            'appraisals.team_reviews.submit_to_hr',
            'appraisals.team_reviews.send_back',
        ));
        $canManageCalibration = $this->canManageCalibrationFromContext($viewerContext);
        $canManageResults = $this->canManageResultsFromContext($viewerContext);
        $canViewAllResults = $this->canViewAllResultsFromContext($viewerContext);
        $canDepartmentApproval = $this->dashboardHasPermission($viewerContext, array(
            'appraisals.approvals.department.manage',
            'appraisals.approvals.manage',
        ));
        $canManagementApproval = $this->dashboardHasPermission($viewerContext, array(
            'appraisals.approvals.management.manage',
            'appraisals.approvals.manage',
        ));
        $audience = $this->overviewAudience($viewerContext, $canManageCycles, $canManageCalibration, $canManageResults, $canViewTeamQueue);
        $viewerFocus = $this->overviewViewerFocus(
            $audience,
            $canDepartmentApproval,
            $canManagementApproval,
            $canManageCalibration,
            $canManageResults,
            $canManageCycles,
            $canViewTeamQueue
        );

        $summary = $this->emptyOverviewSummary();
        $summary['active_cycles'] = $this->overviewScalar("SELECT COUNT(*) AS total FROM {$this->tables['cycles']} WHERE brand_id = ? AND status IN (" . $this->cycleLifecycleActiveSqlList() . ")", array($brandId));
        $summary['published_cycles'] = $this->overviewScalar("SELECT COUNT(*) AS total FROM {$this->tables['cycles']} WHERE brand_id = ? AND status IN ('results_published','closed')", array($brandId));
        $summary['total_assignments'] = $this->overviewScalar("SELECT COUNT(*) AS total FROM {$this->tables['assignments']} WHERE brand_id = ? AND status NOT IN ('archived','cancelled')", array($brandId));
        $summary['self_review_submitted'] = $this->overviewScalar("SELECT COUNT(*) AS total FROM {$this->tables['assignments']} WHERE brand_id = ? AND status IN ('self_submitted','manager_draft','manager_submitted','hr_calibration','finalized','published')", array($brandId));
        $summary['manager_review_submitted'] = $this->overviewScalar("SELECT COUNT(*) AS total FROM {$this->tables['assignments']} WHERE brand_id = ? AND status IN ('manager_submitted','hr_calibration','finalized','published')", array($brandId));
        $summary['my_pending_reviews'] = $viewerUserId > 0 ? $this->overviewScalar("SELECT COUNT(*) AS total FROM {$this->tables['assignments']} WHERE brand_id = ? AND employee_user_id = ? AND status IN ('not_started','self_draft','sent_back_to_employee')", array($brandId, $viewerUserId)) : 0;
        $summary['my_submitted_reviews'] = $viewerUserId > 0 ? $this->overviewScalar("SELECT COUNT(*) AS total FROM {$this->tables['assignments']} WHERE brand_id = ? AND employee_user_id = ? AND status IN ('self_submitted','manager_draft','manager_submitted','hr_calibration','finalized','published')", array($brandId, $viewerUserId)) : 0;
        $summary['my_sent_back_reviews'] = $viewerUserId > 0 ? $this->overviewScalar("SELECT COUNT(*) AS total FROM {$this->tables['assignments']} WHERE brand_id = ? AND employee_user_id = ? AND status = 'sent_back_to_employee'", array($brandId, $viewerUserId)) : 0;
        $summary['team_pending_reviews'] = ($canViewTeamQueue && $viewerUserId > 0) ? $this->overviewScalar("SELECT COUNT(*) AS total FROM {$this->tables['assignments']} WHERE brand_id = ? AND reviewer_user_id = ? AND status IN ('self_submitted','manager_draft')", array($brandId, $viewerUserId)) : 0;
        if ($canManageCalibration) {
            $summary['hr_pending_calibration'] = $this->overviewScalar("SELECT COUNT(*) AS total FROM {$this->tables['calibrations']} WHERE brand_id = ? AND status IN ('pending','calibrated')", array($brandId));
        }
        if (
            $this->hasTable($this->tables['approval_steps'])
            && ($canDepartmentApproval || $canManagementApproval || $canManageCalibration || $canManageResults || $canManageCycles)
        ) {
            $summary['pending_department_approvals'] = $this->overviewScalar(
                "SELECT COUNT(*) AS total FROM {$this->tables['approval_steps']} WHERE brand_id = ? AND step_key = 'department_head' AND status = 'pending'",
                array($brandId)
            );
            $summary['pending_management_approvals'] = $this->overviewScalar(
                "SELECT COUNT(*) AS total FROM {$this->tables['approval_steps']} WHERE brand_id = ? AND step_key = 'management' AND status = 'pending'",
                array($brandId)
            );
        }
        $summary['published_results'] = $this->overviewScalar("SELECT COUNT(*) AS total FROM {$this->tables['final_results']} WHERE brand_id = ? AND status = 'published'", array($brandId));
        $summary['my_published_results'] = $viewerUserId > 0 ? $this->overviewScalar("SELECT COUNT(*) AS total FROM {$this->tables['final_results']} WHERE brand_id = ? AND employee_user_id = ? AND status = 'published'", array($brandId, $viewerUserId)) : 0;
        $summary['missing_reviewers'] = $this->overviewScalar("SELECT COUNT(*) AS total FROM {$this->tables['assignments']} WHERE brand_id = ? AND (reviewer_user_id IS NULL OR reviewer_user_id = 0) AND status NOT IN ('published','archived','cancelled')", array($brandId));
        $summary['sent_back_reviews'] = $this->overviewScalar("SELECT COUNT(*) AS total FROM {$this->tables['assignments']} WHERE brand_id = ? AND status = 'sent_back_to_employee'", array($brandId));
        $summary['rating_gap_count'] = $this->overviewRatingGapCount($brandId);
        $summary['evidence_missing_count'] = $this->overviewEvidenceMissingCount($brandId);
        if ($canManageResults) {
            $summary['finalized_waiting_publish'] = $this->overviewScalar("SELECT COUNT(*) AS total FROM {$this->tables['final_results']} WHERE brand_id = ? AND status = 'finalized'", array($brandId));
        }
        $summary['bottleneck_count'] = (int) $summary['missing_reviewers'] + (int) $summary['sent_back_reviews'] + (int) $summary['pending_department_approvals'] + (int) $summary['hr_pending_calibration'] + (int) $summary['pending_management_approvals'] + (int) $summary['finalized_waiting_publish'] + (int) $summary['rating_gap_count'] + (int) $summary['evidence_missing_count'];
        $summary['my_evidence_files'] = $viewerUserId > 0 ? $this->overviewMyEvidenceCount($brandId, $viewerUserId) : 0;

        $myAssignments = $viewerUserId > 0 ? array_slice($this->dashboardSelfAssignments($brandId, $viewerUserId), 0, 5) : array();
        $teamQueue = ($canViewTeamQueue && $viewerUserId > 0) ? array_slice($this->dashboardTeamAssignments($brandId, $viewerUserId, array('status' => 'ready'), $canManageTeam), 0, 5) : array();
        $finalResultStatus = ($canManageResults || $canViewAllResults) ? 'all' : 'published';
        $finalResultsContext = ($canManageResults || $canViewAllResults) ? array_merge($viewerContext, array('_force_all_results' => true)) : $viewerContext;
        $finalResults = array_slice($this->dashboardFinalResultRows($brandId, $viewerUserId, array('status' => $finalResultStatus), $finalResultsContext), 0, 5);
        $workflowInsights = $this->overviewWorkflowInsights($brandId, $viewerUserId, $viewerContext, $summary, $audience, $viewerFocus);
        $leaderboardCycleId = (int) ($filters['cycle_id'] ?? 0);

        return array(
            'schema_ready' => true,
            'missing_tables' => array(),
            'summary' => $summary,
            'active_cycles' => $this->overviewActiveCycles($brandId),
            'my_assignments' => $myAssignments,
            'team_queue' => $teamQueue,
            'final_results' => $finalResults,
            'workflow_insights' => $workflowInsights,
            'leaderboard' => $this->publishedAppraisalLeaderboard($brandId, $viewerUserId, $viewerContext, $audience, $leaderboardCycleId),
            'performance_insights' => $workflowInsights['attendance_context'] ?? $this->emptyPerformanceInsights(),
            'audience' => $audience,
            'viewer_focus' => $viewerFocus,
            'viewer_label' => $this->overviewViewerFocusLabel($viewerFocus),
            'can_manage' => $canManageCycles || $canManageCalibration || $canManageResults || $canDepartmentApproval || $canManagementApproval,
            'can_manage_results' => $canManageResults,
            'can_manage_calibration' => $canManageCalibration,
        );
    }


private function overviewAudience(array $context, bool $canManageCycles, bool $canManageCalibration, bool $canManageResults, bool $canViewTeamQueue): string
    {
        $roleKeys = is_array($context['role_keys'] ?? null) ? $context['role_keys'] : array();
        $roleKey = strtolower(trim((string) ($context['role_key'] ?? '')));
        if ($roleKey !== '') { $roleKeys[] = $roleKey; }
        foreach ($roleKeys as $key) {
            $key = strtolower(trim((string) $key));
            if (in_array($key, array('admin','brand_admin','owner','hr','hr_admin','human_resources'), true)) {
                return 'hr_admin';
            }
        }
        if ($canManageCycles || $canManageCalibration || $canManageResults || $this->dashboardHasPermission($context, array('appraisals.cycles.manage','appraisals.calibration.manage','appraisals.results.manage'))) {
            return 'hr_admin';
        }
        if ($canViewTeamQueue) {
            return 'reviewer';
        }
        return 'employee';
    }


private function overviewViewerFocus(
        string $audience,
        bool $canDepartmentApproval,
        bool $canManagementApproval,
        bool $canManageCalibration,
        bool $canManageResults,
        bool $canManageCycles,
        bool $canViewTeamQueue
    ): string {
        if ($canManageCalibration || $canManageResults || $canManageCycles || $audience === 'hr_admin') {
            return 'hr_admin';
        }
        if ($canManagementApproval) { return 'management_approver'; }
        if ($canDepartmentApproval) { return 'department_approver'; }
        if ($canViewTeamQueue || $audience === 'reviewer') { return 'reviewer'; }
        return 'employee';
    }


private function overviewViewerFocusLabel(string $focus): string
    {
        if ($focus === 'hr_admin') { return 'HR / Admin View'; }
        if ($focus === 'management_approver') { return 'Management Approval View'; }
        if ($focus === 'department_approver') { return 'Department Approval View'; }
        if ($focus === 'reviewer') { return 'Reviewer / Manager View'; }
        return 'Employee View';
    }


private function overviewAudienceLabel(string $audience): string
    {
        if ($audience === 'hr_admin') { return 'HR / Admin View'; }
        if ($audience === 'reviewer') { return 'Reviewer / Manager View'; }
        return 'Employee View';
    }


private function emptyOverviewWorkflowInsights(): array
    {
        return array(
            'audience' => 'employee',
            'viewer_focus' => 'employee',
            'scope_label' => 'Employee View',
            'current_cycle' => null,
            'cycle_progress' => $this->emptyOverviewCycleProgress(),
            'stages' => array(),
            'bottlenecks' => array('items' => array(), 'total' => 0),
            'score_leaderboard' => array(),
            'my_appraisal' => array('has_result' => false, 'assignment' => null),
            'score_policy' => $this->overviewScorePolicy(),
            'attendance_context' => $this->emptyPerformanceInsights(),
        );
    }


private function overviewWorkflowInsights($brandId, int $viewerUserId, array $viewerContext, array $summary, string $audience, string $viewerFocus): array
    {
        $cycle = $this->overviewCurrentCycle($brandId, $viewerUserId, $viewerContext, $viewerFocus);
        $cycleId = (int) ($cycle['id'] ?? 0);
        $cycleProgress = $cycleId > 0 ? $this->overviewCycleProgress($brandId, $cycleId) : $this->emptyOverviewCycleProgress();

        return array(
            'audience' => $audience,
            'scope_label' => $this->overviewViewerFocusLabel($viewerFocus),
            'viewer_focus' => $viewerFocus,
            'current_cycle' => $cycle,
            'cycle_progress' => $cycleProgress,
            'stages' => $this->overviewWorkflowStages($cycleProgress),
            'bottlenecks' => $this->overviewBottlenecks($brandId, $viewerUserId, $viewerContext, $viewerFocus),
            'score_leaderboard' => $this->overviewFinalScoreLeaderboard($brandId, $viewerUserId, $viewerContext, $audience),
            'my_appraisal' => $this->overviewMyAppraisalSnapshot($brandId, $viewerUserId, $viewerContext),
            'score_policy' => $this->overviewScorePolicy(),
            'attendance_context' => $this->safeOverviewPerformanceInsights($brandId, $viewerUserId, $viewerContext),
            'summary' => $summary,
        );
    }


private function overviewCurrentCycle($brandId, int $viewerUserId, array $viewerContext, string $viewerFocus): ?array
    {
        $cycles = $this->tables['cycles'];
        $templates = $this->tables['templates'];
        $assignments = $this->tables['assignments'];
        $where = array('c.brand_id = ?', "c.status NOT IN ('archived','cancelled','closed')");
        $params = array(\App\Services\HRMS\FactorOrganizationKey::id($brandId));

        if ($viewerFocus === 'employee' && $viewerUserId > 0) {
            $where[] = 'a.employee_user_id = ?';
            $params[] = (int) $viewerUserId;
        } elseif ($viewerFocus === 'reviewer' && $viewerUserId > 0) {
            $where[] = '(a.employee_user_id = ? OR a.reviewer_user_id = ?)';
            $params[] = (int) $viewerUserId;
            $params[] = (int) $viewerUserId;
        }

        $join = "LEFT JOIN {$assignments} a ON a.cycle_id = c.id AND a.brand_id = c.brand_id";
        $sql = "SELECT c.id, c.cycle_code, c.cycle_name, c.status, c.review_period_start, c.review_period_end,
                       c.self_review_due, c.manager_review_due, c.calibration_due, c.result_publish_date, t.template_name,
                       COUNT(DISTINCT a.id) AS assignment_count
                FROM {$cycles} c
                {$join}
                LEFT JOIN {$templates} t ON t.id = c.template_id AND t.brand_id = c.brand_id
                WHERE " . implode(' AND ', $where) . "
                GROUP BY c.id, c.cycle_code, c.cycle_name, c.status, c.review_period_start, c.review_period_end, c.self_review_due, c.manager_review_due, c.calibration_due, c.result_publish_date, t.template_name
                ORDER BY FIELD(c.status, 'published','self_review_open','manager_review_open','calibration','finalized','results_published','draft'), c.review_period_end DESC, c.id DESC
                LIMIT 1";
        try {
            $row = $this->fetchOne($sql, $params);
            if (empty($row)) { return null; }
            foreach (array('review_period_start','review_period_end','self_review_due','manager_review_due','calibration_due','result_publish_date') as $field) {
                $value = (string) ($row[$field] ?? '');
                $row[$field . '_label'] = $value !== '' ? date('M d, Y', strtotime($value)) : 'Not set';
            }
            $row['status_raw'] = (string) ($row['status'] ?? '');
            $row['lifecycle_status'] = $this->normalizeCycleLifecycleStatus($row['status_raw']);
            $row['status_label'] = $this->cycleLifecycleStatusLabel($row['status_raw']);
            $row['assignment_count'] = (int) ($row['assignment_count'] ?? 0);
            return $row;
        } catch (\Throwable $e) {
            return null;
        }
    }


private function emptyOverviewCycleProgress(): array
    {
        return array(
            'total_assignments' => 0,
            'not_started_count' => 0,
            'self_draft_count' => 0,
            'self_done_count' => 0,
            'manager_draft_count' => 0,
            'manager_done_count' => 0,
            'dept_approved_count' => 0,
            'hr_ready_count' => 0,
            'hr_calibration_count' => 0,
            'finalized_count' => 0,
            'management_approved_count' => 0,
            'published_count' => 0,
            'score_ready_count' => 0,
            'missing_reviewer_count' => 0,
            'sent_back_count' => 0,
            'workflow_progress_pct' => 0,
            'stage_counts' => array(),
        );
    }


private function overviewCycleProgress($brandId, int $cycleId): array
    {
        if ($cycleId <= 0) { return $this->emptyOverviewCycleProgress(); }
        $assignments = $this->tables['assignments'];
        $finalResults = $this->tables['final_results'];
        // Progress is ALWAYS assignment/workflow derived — never from cycle.status operational stages.
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total_assignments,
                    SUM(CASE WHEN a.status = 'not_started' THEN 1 ELSE 0 END) AS not_started_count,
                    SUM(CASE WHEN a.status = 'self_draft' THEN 1 ELSE 0 END) AS self_draft_count,
                    SUM(CASE WHEN a.status IN ('self_submitted','manager_draft','manager_submitted','hr_calibration','finalized','published') THEN 1 ELSE 0 END) AS self_done_count,
                    SUM(CASE WHEN a.status = 'manager_draft' THEN 1 ELSE 0 END) AS manager_draft_count,
                    SUM(CASE WHEN a.status IN ('manager_submitted','hr_calibration','finalized','published') THEN 1 ELSE 0 END) AS manager_done_count,
                    SUM(CASE WHEN a.status IN ('manager_submitted','hr_calibration') THEN 1 ELSE 0 END) AS hr_ready_count,
                    SUM(CASE WHEN a.status = 'hr_calibration' THEN 1 ELSE 0 END) AS hr_calibration_count,
                    SUM(CASE WHEN a.status IN ('finalized','published') THEN 1 ELSE 0 END) AS finalized_count,
                    SUM(CASE WHEN a.status = 'published' THEN 1 ELSE 0 END) AS published_count,
                    SUM(CASE WHEN (a.reviewer_user_id IS NULL OR a.reviewer_user_id = 0) THEN 1 ELSE 0 END) AS missing_reviewer_count,
                    SUM(CASE WHEN a.status = 'sent_back_to_employee' THEN 1 ELSE 0 END) AS sent_back_count
             FROM {$assignments} a
             WHERE a.brand_id = ? AND a.cycle_id = ? AND a.status NOT IN ('archived','cancelled')",
            array(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $cycleId)
        );
        $scoreReady = 0;
        if ($this->hasTable($finalResults)) {
            // Only count score-ready results that still belong to an assignment which has
            // actually reached the finalized/published workflow stage. This prevents stale
            // or partially wiped final-result rows from making a newly launched cycle look
            // as though HR calibration is already complete.
            $scoreReady = $this->overviewScalar(
                "SELECT COUNT(DISTINCT fr.assignment_id) AS total
                 FROM {$finalResults} fr
                 INNER JOIN {$assignments} a ON a.id = fr.assignment_id AND a.brand_id = fr.brand_id AND a.cycle_id = fr.cycle_id
                 WHERE fr.brand_id = ? AND fr.cycle_id = ?
                   AND fr.status IN ('finalized','published','locked')
                   AND a.status IN ('finalized','published')",
                array(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $cycleId)
            );
        }
        $out = $this->emptyOverviewCycleProgress();
        foreach ($out as $key => $value) {
            if ($key !== 'workflow_progress_pct' && $key !== 'stage_counts' && isset($row[$key])) { $out[$key] = (int) $row[$key]; }
        }
        $out['score_ready_count'] = (int) $scoreReady;
        $approvalCounts = $this->overviewApprovalProgressCounts(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $cycleId);
        $out['dept_approved_count'] = (int) ($approvalCounts['dept_approved_count'] ?? 0);
        $out['management_approved_count'] = (int) ($approvalCounts['management_approved_count'] ?? 0);
        $total = (int) $out['total_assignments'];
        $weighted = ((int) $out['self_done_count'] * 15)
            + ((int) $out['manager_done_count'] * 20)
            + ((int) $out['dept_approved_count'] * 15)
            + ((int) $out['finalized_count'] * 20)
            + ((int) $out['management_approved_count'] * 15)
            + ((int) $out['published_count'] * 15);
        $out['workflow_progress_pct'] = $total > 0 ? round($weighted / $total, 2) : 0;
        $out['stage_counts'] = array(
            'not_started' => (int) $out['not_started_count'],
            'self_draft' => (int) $out['self_draft_count'],
            'self_submitted' => (int) $out['self_done_count'],
            'manager_draft' => (int) $out['manager_draft_count'],
            'manager_submitted' => (int) $out['manager_done_count'],
            'department_approval' => (int) $out['dept_approved_count'],
            'hr_calibration' => (int) $out['hr_calibration_count'],
            'management_approval' => (int) $out['management_approved_count'],
            'published' => (int) $out['published_count'],
        );
        return $out;
    }


private function overviewApprovalProgressCounts($brandId, int $cycleId): array
    {
        $empty = array('dept_approved_count' => 0, 'management_approved_count' => 0);
        if ($cycleId <= 0 || !$this->hasTable($this->tables['approval_steps'])) {
            return $empty;
        }
        $steps = $this->tables['approval_steps'];
        $assignments = $this->tables['assignments'];
        try {
            $row = $this->fetchOne(
                "SELECT
                    SUM(CASE WHEN dept.status IN ('approved','skipped') OR a.status IN ('hr_calibration','finalized','published') THEN 1 ELSE 0 END) AS dept_approved_count,
                    SUM(CASE WHEN mgmt.status IN ('approved','skipped') OR a.status = 'published' THEN 1 ELSE 0 END) AS management_approved_count
                 FROM {$assignments} a
                 LEFT JOIN {$steps} dept ON dept.assignment_id = a.id AND dept.brand_id = a.brand_id AND dept.step_key = 'department_head'
                    AND dept.id = (SELECT MAX(d2.id) FROM {$steps} d2 WHERE d2.assignment_id = a.id AND d2.brand_id = a.brand_id AND d2.step_key = 'department_head')
                 LEFT JOIN {$steps} mgmt ON mgmt.assignment_id = a.id AND mgmt.brand_id = a.brand_id AND mgmt.step_key = 'management'
                    AND mgmt.id = (SELECT MAX(m2.id) FROM {$steps} m2 WHERE m2.assignment_id = a.id AND m2.brand_id = a.brand_id AND m2.step_key = 'management')
                 WHERE a.brand_id = ? AND a.cycle_id = ? AND a.status NOT IN ('archived','cancelled')",
                array($brandId, $cycleId)
            );
            return array(
                'dept_approved_count' => (int) ($row['dept_approved_count'] ?? 0),
                'management_approved_count' => (int) ($row['management_approved_count'] ?? 0),
            );
        } catch (\Throwable $e) {
            return $empty;
        }
    }


private function overviewWorkflowStages(array $progress): array
    {
        $total = max(0, (int) ($progress['total_assignments'] ?? 0));
        $stageTotal = $total > 0 ? $total : 0;
        $make = function ($key, $label, $count) use ($stageTotal) {
            $count = (int) $count;
            return array('key' => $key, 'label' => $label, 'count' => $count, 'total' => $stageTotal, 'pct' => $stageTotal > 0 ? round(($count / $stageTotal) * 100, 2) : 0);
        };
        return array(
            $make('assigned', 'Assigned employees', $total),
            $make('self_done', 'Self review submitted', (int) ($progress['self_done_count'] ?? 0)),
            $make('manager_done', 'Manager review submitted', (int) ($progress['manager_done_count'] ?? 0)),
            $make('dept_approved', 'Department approval done', (int) ($progress['dept_approved_count'] ?? 0)),
            $make('score_ready', 'HR calibration finalized', (int) ($progress['score_ready_count'] ?? 0)),
            $make('management_approved', 'Management approval done', (int) ($progress['management_approved_count'] ?? 0)),
            $make('published', 'Results published', (int) ($progress['published_count'] ?? 0)),
        );
    }


private function overviewBottlenecks($brandId, int $viewerUserId, array $viewerContext, string $viewerFocus): array
    {
        $items = array();
        if ($viewerFocus === 'hr_admin') {
            $items = array_merge($items, $this->overviewMissingReviewerItems($brandId, 4));
            $items = array_merge($items, $this->overviewSentBackItems($brandId, 3));
            $items = array_merge($items, $this->overviewPendingApprovalItems($brandId, 'department_head', 3));
            $items = array_merge($items, $this->overviewPendingCalibrationItems($brandId, 3));
            $items = array_merge($items, $this->overviewPendingApprovalItems($brandId, 'management', 3));
            $items = array_merge($items, $this->overviewRatingGapItems($brandId, 3));
            $items = array_merge($items, $this->overviewFinalPublishItems($brandId, 3));
        } elseif ($viewerFocus === 'management_approver') {
            $items = array_merge($items, $this->overviewPendingApprovalItems($brandId, 'management', 8));
        } elseif ($viewerFocus === 'department_approver') {
            $items = array_merge($items, $this->overviewPendingApprovalItems($brandId, 'department_head', 8));
        } elseif ($viewerFocus === 'reviewer') {
            $items = array_merge($items, $this->overviewReviewerActionItems($brandId, $viewerUserId, 5));
            $items = array_merge($items, $this->overviewSentBackItems($brandId, 2, $viewerUserId));
        } else {
            $items = array_merge($items, $this->overviewEmployeeActionItems($brandId, $viewerUserId, 5));
        }
        $items = array_slice($items, 0, 8);
        return array('items' => $items, 'total' => count($items));
    }


private function overviewBottleneckItem(string $type, string $title, string $message, string $icon = 'triangle-alert', array $meta = array()): array
    {
        return array_merge(
            array('type' => $type, 'title' => $title, 'message' => $message, 'icon' => $icon),
            $meta
        );
    }


private function overviewMissingReviewerItems($brandId, int $limit): array
    {
        $assignments = $this->tables['assignments']; $cycles = $this->tables['cycles']; $users = $this->tables['users']; $departments = $this->tables['departments'];
        $sql = "SELECT a.id, a.cycle_id, a.employee_user_id, a.status, c.cycle_name, u.display_name AS employee_name, u.employee_code, COALESCE(d.department_name, 'No Department') AS department_name
                FROM {$assignments} a
                INNER JOIN {$cycles} c ON c.id = a.cycle_id AND c.brand_id = a.brand_id
                INNER JOIN {$users} u ON u.id = a.employee_user_id AND u.brand_id = a.brand_id
                LEFT JOIN {$departments} d ON d.id = a.department_id AND d.brand_id = a.brand_id
                WHERE a.brand_id = ? AND (a.reviewer_user_id IS NULL OR a.reviewer_user_id = 0) AND a.status NOT IN ('published','archived','cancelled')
                ORDER BY c.review_period_end DESC, u.display_name ASC LIMIT " . (int) $limit;
        $out = array();
        try {
            foreach ($this->fetchAll($sql, array(\App\Services\HRMS\FactorOrganizationKey::id($brandId))) as $row) {
                $out[] = $this->overviewBottleneckItem('missing_reviewer', 'Reviewer missing: ' . (string) ($row['employee_name'] ?? 'Employee'), (string) ($row['cycle_name'] ?? 'Cycle') . ' · ' . (string) ($row['department_name'] ?? '') . ' · ' . $this->labelText($row['status'] ?? ''), 'user-x', array('assignment_id' => (int) ($row['id'] ?? 0), 'cycle_id' => (int) ($row['cycle_id'] ?? 0), 'employee_user_id' => (int) ($row['employee_user_id'] ?? 0), 'target_tab' => 'cycles'));
            }
        } catch (\Throwable $e) { return array(); }
        return $out;
    }


private function overviewSentBackItems($brandId, int $limit, int $reviewerUserId = 0): array
    {
        $assignments = $this->tables['assignments']; $cycles = $this->tables['cycles']; $users = $this->tables['users'];
        $where = array('a.brand_id = ?', "a.status = 'sent_back_to_employee'"); $params = array(\App\Services\HRMS\FactorOrganizationKey::id($brandId));
        if ($reviewerUserId > 0) { $where[] = 'a.reviewer_user_id = ?'; $params[] = (int) $reviewerUserId; }
        $sql = "SELECT a.id, a.cycle_id, a.employee_user_id, c.cycle_name, u.display_name AS employee_name, u.employee_code
                FROM {$assignments} a
                INNER JOIN {$cycles} c ON c.id = a.cycle_id AND c.brand_id = a.brand_id
                INNER JOIN {$users} u ON u.id = a.employee_user_id AND u.brand_id = a.brand_id
                WHERE " . implode(' AND ', $where) . " ORDER BY a.updated_at DESC, a.id DESC LIMIT " . (int) $limit;
        $out = array();
        try {
            foreach ($this->fetchAll($sql, $params) as $row) {
                $out[] = $this->overviewBottleneckItem('sent_back', 'Sent back: ' . (string) ($row['employee_name'] ?? 'Employee'), (string) ($row['cycle_name'] ?? 'Cycle') . ' · waiting for employee correction.', 'undo-2', array('assignment_id' => (int) ($row['id'] ?? 0), 'cycle_id' => (int) ($row['cycle_id'] ?? 0), 'employee_user_id' => (int) ($row['employee_user_id'] ?? 0), 'target_tab' => 'current'));
            }
        } catch (\Throwable $e) { return array(); }
        return $out;
    }


private function overviewPendingApprovalItems($brandId, string $stepKey, int $limit): array
    {
        if (!$this->hasTable($this->tables['approval_steps'])) {
            return array();
        }
        $stepKey = $stepKey === 'management' ? 'management' : 'department_head';
        $steps = $this->tables['approval_steps'];
        $assign = $this->tables['assignments'];
        $cycles = $this->tables['cycles'];
        $users = $this->tables['users'];
        $label = $stepKey === 'management' ? 'Management approval pending' : 'Department approval pending';
        $icon = $stepKey === 'management' ? 'shield-check' : 'user-check';
        $sql = "SELECT s.id, s.assignment_id, s.cycle_id, s.employee_user_id, c.cycle_name, u.display_name AS employee_name, u.employee_code, a.status
                FROM {$steps} s
                INNER JOIN {$assign} a ON a.id = s.assignment_id AND a.brand_id = s.brand_id
                INNER JOIN {$cycles} c ON c.id = s.cycle_id AND c.brand_id = s.brand_id
                INNER JOIN {$users} u ON u.id = s.employee_user_id AND u.brand_id = s.brand_id
                WHERE s.brand_id = ? AND s.step_key = ? AND s.status = 'pending'
                  AND a.status NOT IN ('archived','cancelled','published')
                ORDER BY s.id DESC LIMIT " . (int) $limit;
        $out = array();
        try {
            foreach ($this->fetchAll($sql, array(\App\Services\HRMS\FactorOrganizationKey::id($brandId), $stepKey)) as $row) {
                $out[] = $this->overviewBottleneckItem(
                    $stepKey === 'management' ? 'management_approval_pending' : 'department_approval_pending',
                    $label . ': ' . (string) ($row['employee_name'] ?? 'Employee'),
                    (string) ($row['cycle_name'] ?? 'Cycle') . ' · ' . $this->labelText($row['status'] ?? ''),
                    $icon,
                    array(
                        'step_id' => (int) ($row['id'] ?? 0),
                        'assignment_id' => (int) ($row['assignment_id'] ?? 0),
                        'cycle_id' => (int) ($row['cycle_id'] ?? 0),
                        'employee_user_id' => (int) ($row['employee_user_id'] ?? 0),
                        'target_tab' => 'queue',
                        'workflow_stage' => $stepKey === 'management' ? 'management_approval' : 'department_approval'
                    )
                );
            }
        } catch (\Throwable $e) {
            return array();
        }
        return $out;
    }


private function overviewPendingCalibrationItems($brandId, int $limit): array
    {
        $cal = $this->tables['calibrations']; $assign = $this->tables['assignments']; $cycles = $this->tables['cycles']; $users = $this->tables['users'];
        $sql = "SELECT cal.id, cal.assignment_id, cal.cycle_id, cal.employee_user_id, cal.status, c.cycle_name, u.display_name AS employee_name, u.employee_code, cal.manager_rating
                FROM {$cal} cal
                INNER JOIN {$assign} a ON a.id = cal.assignment_id AND a.brand_id = cal.brand_id
                INNER JOIN {$cycles} c ON c.id = cal.cycle_id AND c.brand_id = cal.brand_id
                INNER JOIN {$users} u ON u.id = cal.employee_user_id AND u.brand_id = cal.brand_id
                WHERE cal.brand_id = ? AND cal.status IN ('pending','calibrated')
                ORDER BY c.calibration_due ASC, cal.id DESC LIMIT " . (int) $limit;
        $out = array();
        try {
            foreach ($this->fetchAll($sql, array(\App\Services\HRMS\FactorOrganizationKey::id($brandId))) as $row) {
                $out[] = $this->overviewBottleneckItem('pending_calibration', 'HR calibration pending: ' . (string) ($row['employee_name'] ?? 'Employee'), (string) ($row['cycle_name'] ?? 'Cycle') . ' · manager rating ' . (string) ($row['manager_rating'] ?? '—'), 'scale', array('calibration_id' => (int) ($row['id'] ?? 0), 'assignment_id' => (int) ($row['assignment_id'] ?? 0), 'cycle_id' => (int) ($row['cycle_id'] ?? 0), 'employee_user_id' => (int) ($row['employee_user_id'] ?? 0), 'target_tab' => 'queue', 'workflow_stage' => 'calibration'));
            }
        } catch (\Throwable $e) { return array(); }
        return $out;
    }


private function overviewRatingGapItems($brandId, int $limit): array
    {
        $assign = $this->tables['assignments']; $cycles = $this->tables['cycles']; $users = $this->tables['users']; $reviews = $this->tables['reviews'];
        $sql = "SELECT a.id, a.cycle_id, a.employee_user_id, c.cycle_name, u.display_name AS employee_name, sr.overall_rating AS self_rating, mr.overall_rating AS manager_rating
                FROM {$assign} a
                INNER JOIN {$cycles} c ON c.id = a.cycle_id AND c.brand_id = a.brand_id
                INNER JOIN {$users} u ON u.id = a.employee_user_id AND u.brand_id = a.brand_id
                INNER JOIN {$reviews} sr ON sr.assignment_id = a.id AND sr.brand_id = a.brand_id AND sr.review_type = 'self' AND COALESCE(sr.status,'') <> 'superseded'
                INNER JOIN {$reviews} mr ON mr.assignment_id = a.id AND mr.brand_id = a.brand_id AND mr.review_type = 'manager' AND COALESCE(mr.status,'') <> 'superseded'
                WHERE a.brand_id = ? AND sr.overall_rating IS NOT NULL AND mr.overall_rating IS NOT NULL AND ABS(CAST(mr.overall_rating AS DECIMAL(7,2)) - CAST(sr.overall_rating AS DECIMAL(7,2))) >= 2
                ORDER BY ABS(CAST(mr.overall_rating AS DECIMAL(7,2)) - CAST(sr.overall_rating AS DECIMAL(7,2))) DESC LIMIT " . (int) $limit;
        $out = array();
        try {
            foreach ($this->fetchAll($sql, array(\App\Services\HRMS\FactorOrganizationKey::id($brandId))) as $row) {
                $out[] = $this->overviewBottleneckItem('rating_gap', 'Rating gap: ' . (string) ($row['employee_name'] ?? 'Employee'), 'Self ' . (string) ($row['self_rating'] ?? '—') . ' vs Manager ' . (string) ($row['manager_rating'] ?? '—') . ' · ' . (string) ($row['cycle_name'] ?? 'Cycle'), 'git-compare-arrows', array('assignment_id' => (int) ($row['id'] ?? 0), 'cycle_id' => (int) ($row['cycle_id'] ?? 0), 'employee_user_id' => (int) ($row['employee_user_id'] ?? 0), 'target_tab' => 'queue', 'workflow_stage' => 'calibration'));
            }
        } catch (\Throwable $e) { return array(); }
        return $out;
    }


private function overviewFinalPublishItems($brandId, int $limit): array
    {
        $fr = $this->tables['final_results']; $cycles = $this->tables['cycles']; $users = $this->tables['users'];
        $sql = "SELECT fr.id, fr.assignment_id, fr.cycle_id, fr.employee_user_id, fr.final_score, fr.final_grade, c.cycle_name, u.display_name AS employee_name
                FROM {$fr} fr
                INNER JOIN {$cycles} c ON c.id = fr.cycle_id AND c.brand_id = fr.brand_id
                INNER JOIN {$users} u ON u.id = fr.employee_user_id AND u.brand_id = fr.brand_id
                WHERE fr.brand_id = ? AND fr.status = 'finalized'
                ORDER BY fr.updated_at DESC, fr.id DESC LIMIT " . (int) $limit;
        $out = array();
        try {
            foreach ($this->fetchAll($sql, array(\App\Services\HRMS\FactorOrganizationKey::id($brandId))) as $row) {
                $out[] = $this->overviewBottleneckItem('publish_waiting', 'Ready to publish: ' . (string) ($row['employee_name'] ?? 'Employee'), (string) ($row['cycle_name'] ?? 'Cycle') . ' · Grade ' . (string) ($row['final_grade'] ?? '—') . ' · Score ' . (string) ($row['final_score'] ?? '—'), 'send', array('result_id' => (int) ($row['id'] ?? 0), 'assignment_id' => (int) ($row['assignment_id'] ?? 0), 'cycle_id' => (int) ($row['cycle_id'] ?? 0), 'employee_user_id' => (int) ($row['employee_user_id'] ?? 0), 'target_tab' => 'results', 'workflow_stage' => 'ready_publish'));
            }
        } catch (\Throwable $e) { return array(); }
        return $out;
    }


private function overviewReviewerActionItems($brandId, int $viewerUserId, int $limit): array
    {
        if ($viewerUserId <= 0) { return array(); }
        $rows = $this->dashboardTeamAssignments($brandId, $viewerUserId, array('status' => 'ready'), false);
        $out = array();
        foreach (array_slice($rows, 0, $limit) as $row) {
            $out[] = $this->overviewBottleneckItem('reviewer_action', 'Review pending: ' . (string) ($row['employee_name'] ?? 'Employee'), (string) ($row['cycle_name'] ?? 'Cycle') . ' · due ' . (string) ($row['manager_review_due_label'] ?? 'Not set'), 'user-check', array('assignment_id' => (int) ($row['id'] ?? 0), 'cycle_id' => (int) ($row['cycle_id'] ?? 0), 'employee_user_id' => (int) ($row['employee_user_id'] ?? 0), 'target_tab' => 'queue'));
        }
        return $out;
    }


private function overviewEmployeeActionItems($brandId, int $viewerUserId, int $limit): array
    {
        if ($viewerUserId <= 0) { return array(); }
        $rows = $this->dashboardSelfAssignments($brandId, $viewerUserId);
        $out = array();
        foreach ($rows as $row) {
            if (in_array((string) ($row['status'] ?? ''), array('not_started','self_draft','sent_back_to_employee'), true)) {
                $icon = ((string) ($row['status'] ?? '')) === 'sent_back_to_employee' ? 'undo-2' : 'clipboard-edit';
                $out[] = $this->overviewBottleneckItem('employee_action', 'Self review action needed', (string) ($row['cycle_name'] ?? 'Cycle') . ' · due ' . (string) ($row['self_review_due_label'] ?? 'Not set') . ' · ' . (string) ($row['status_label'] ?? ''), $icon, array('assignment_id' => (int) ($row['id'] ?? 0), 'cycle_id' => (int) ($row['cycle_id'] ?? 0), 'employee_user_id' => (int) ($row['employee_user_id'] ?? 0), 'target_tab' => 'current'));
            }
            if (count($out) >= $limit) { break; }
        }
        return $out;
    }
private function overviewFinalScoreLeaderboard($brandId, int $viewerUserId, array $viewerContext, string $audience): array
{
    $board = $this->publishedAppraisalLeaderboard($brandId, $viewerUserId, $viewerContext, $audience);
    return array_slice((array) ($board['top_10'] ?? array()), 0, 10);
}


private function overviewMyAppraisalSnapshot($brandId, int $viewerUserId, array $viewerContext): array
    {
        if ($viewerUserId <= 0) { return array('has_result' => false, 'assignment' => null); }
        $results = $this->dashboardFinalResultRows($brandId, $viewerUserId, array('status' => 'published'), $viewerContext);
        if (!empty($results[0])) {
            $row = $results[0];
            $row['has_result'] = true;
            return $row;
        }
        $assignments = $this->dashboardSelfAssignments($brandId, $viewerUserId);
        return array('has_result' => false, 'assignment' => !empty($assignments[0]) ? $assignments[0] : null);
    }


private function overviewScorePolicy(): array
    {
        return array(
            'title' => 'Final score policy',
            'message' => 'Overview leaderboards use HR finalized or published final results. Attendance is displayed as evidence/context and is not used alone as the appraisal ranking.',
            'score_source' => 'hrms_appraisal_final_results.final_score',
        );
    }


private function overviewRatingGapCount($brandId): int
    {
        $assign = $this->tables['assignments']; $reviews = $this->tables['reviews'];
        try {
            return $this->overviewScalar(
                "SELECT COUNT(DISTINCT a.id) AS total
                 FROM {$assign} a
                 INNER JOIN {$reviews} sr ON sr.assignment_id = a.id AND sr.brand_id = a.brand_id AND sr.review_type = 'self' AND COALESCE(sr.status,'') <> 'superseded'
                 INNER JOIN {$reviews} mr ON mr.assignment_id = a.id AND mr.brand_id = a.brand_id AND mr.review_type = 'manager' AND COALESCE(mr.status,'') <> 'superseded'
                 WHERE a.brand_id = ? AND sr.overall_rating IS NOT NULL AND mr.overall_rating IS NOT NULL AND ABS(CAST(mr.overall_rating AS DECIMAL(7,2)) - CAST(sr.overall_rating AS DECIMAL(7,2))) >= 2",
                array(\App\Services\HRMS\FactorOrganizationKey::id($brandId))
            );
        } catch (\Throwable $e) { return 0; }
    }


private function overviewEvidenceMissingCount($brandId): int
    {
        if (!$this->hasTable($this->tables['evidence_files'])) { return 0; }
        $assign = $this->tables['assignments']; $cycles = $this->tables['cycles']; $tq = $this->tables['template_questions']; $questions = $this->tables['questions']; $files = $this->tables['evidence_files'];
        try {
            return $this->overviewScalar(
                "SELECT COUNT(DISTINCT a.id) AS total
                 FROM {$assign} a
                 INNER JOIN {$cycles} c ON c.id = a.cycle_id AND c.brand_id = a.brand_id
                 WHERE a.brand_id = ? AND a.status IN ('self_submitted','manager_draft','manager_submitted','hr_calibration','finalized','published')
                   AND EXISTS (
                       SELECT 1 FROM {$tq} tq INNER JOIN {$questions} q ON q.id = tq.question_id AND q.brand_id = tq.brand_id
                       WHERE tq.brand_id = a.brand_id AND tq.template_id = c.template_id AND tq.audience IN ('employee','all') AND q.question_type IN ('kra','goal','evidence')
                   )
                   AND NOT EXISTS (
                       SELECT 1 FROM {$files} ef WHERE ef.brand_id = a.brand_id AND ef.assignment_id = a.id AND ef.status = 'active' AND ef.deleted = 0
                   )",
                array(\App\Services\HRMS\FactorOrganizationKey::id($brandId))
            );
        } catch (\Throwable $e) { return 0; }
    }


private function overviewMyEvidenceCount($brandId, int $viewerUserId): int
    {
        if ($viewerUserId <= 0 || !$this->hasTable($this->tables['evidence_files'])) { return 0; }
        return $this->overviewScalar("SELECT COUNT(*) AS total FROM {$this->tables['evidence_files']} WHERE brand_id = ? AND employee_user_id = ? AND status = 'active' AND deleted = 0", array(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $viewerUserId));
    }


private function emptyOverviewSummary(): array
    {
        return array(
            'active_cycles' => 0,
            'published_cycles' => 0,
            'total_assignments' => 0,
            'self_review_submitted' => 0,
            'manager_review_submitted' => 0,
            'my_pending_reviews' => 0,
            'my_submitted_reviews' => 0,
            'my_sent_back_reviews' => 0,
            'my_published_results' => 0,
            'my_evidence_files' => 0,
            'team_pending_reviews' => 0,
            'hr_pending_calibration' => 0,
            'pending_department_approvals' => 0,
            'pending_management_approvals' => 0,
            'finalized_waiting_publish' => 0,
            'published_results' => 0,
            'missing_reviewers' => 0,
            'sent_back_reviews' => 0,
            'rating_gap_count' => 0,
            'evidence_missing_count' => 0,
            'bottleneck_count' => 0,
        );
    }


private function overviewActiveCycles($brandId): array
    {
        $cycles = $this->tables['cycles']; $templates = $this->tables['templates'];
        $rows = $this->fetchAll("SELECT c.id, c.cycle_code, c.cycle_name, c.status, c.review_period_start, c.review_period_end, c.self_review_due, c.manager_review_due, c.calibration_due, c.result_publish_date, t.template_name FROM {$cycles} c LEFT JOIN {$templates} t ON t.id = c.template_id AND t.brand_id = c.brand_id WHERE c.brand_id = ? AND c.status NOT IN ('archived','cancelled') ORDER BY c.review_period_end DESC, c.id DESC LIMIT 6", array($brandId));
        $out = array();
        foreach ($rows as $row) {
            foreach (array('review_period_start','review_period_end','self_review_due','manager_review_due','calibration_due','result_publish_date') as $f) {
                $v = (string) ($row[$f] ?? '');
                $row[$f . '_label'] = $v !== '' ? date('M d, Y', strtotime($v)) : 'Not set';
            }
            $row['status_label'] = $this->labelText($row['status'] ?? '');
            $out[] = $row;
        }
        return $out;
    }


protected function overviewScalar(string $sql, array $params): int
    {
        try { $row = $this->fetchOne($sql, $params); return (int) ($row['total'] ?? 0); }
        catch (\Throwable $e) { return 0; }
    }


private function safeOverviewPerformanceInsights($brandId, int $viewerUserId, array $viewerContext): array
    {
        try {
            $periodMonth = $this->getLatestAvailableMonth($brandId);
            $data = $this->getLeaderboardPageData($brandId, array(
                'period_type' => 'monthly',
                'period_month' => $periodMonth,
                'top_count' => 5,
                'category' => 'overall',
            ), $viewerContext);

            $rows = is_array($data['leaderboardRows'] ?? null) ? $data['leaderboardRows'] : array();
            $needs = array();
            foreach ($rows as $row) {
                $combined = (float) ($row['combined_score'] ?? ($row['performance_score'] ?? 0));
                $badgeKey = (string) ($row['badge']['key'] ?? '');
                if ($badgeKey === 'needs_attention' || $combined < 55) {
                    $needs[] = $row;
                }
            }
            return array(
                'period_label' => (string) ($data['period']['label'] ?? 'Latest attendance period'),
                'period_start_label' => (string) ($data['period']['start_label'] ?? ''),
                'period_end_label' => (string) ($data['period']['end_label'] ?? ''),
                'summary' => is_array($data['summary'] ?? null) ? $data['summary'] : array(),
                'top_rows' => array_slice($rows, 0, 5),
                'needs_attention' => array_slice($needs, 0, 5),
                'department_toppers' => array_slice(is_array($data['departmentToppers'] ?? null) ? $data['departmentToppers'] : array(), 0, 5),
                'my_performance' => is_array($data['my_performance'] ?? null) ? $data['my_performance'] : null,
            );
        } catch (\Throwable $e) {
            return $this->emptyPerformanceInsights($e->getMessage());
        }
    }


private function emptyPerformanceInsights(string $message = ''): array
    {
        return array(
            'period_label' => 'Latest attendance period',
            'period_start_label' => '',
            'period_end_label' => '',
            'summary' => array(),
            'top_rows' => array(),
            'needs_attention' => array(),
            'department_toppers' => array(),
            'my_performance' => null,
            'message' => $message,
        );
    }


private function overviewSchemaStatus(): array
    {
        $missing = array();
        foreach (array('cycles','assignments','reviews','calibrations','final_results','users') as $key) {
            if (!$this->hasTable($this->tables[$key])) { $missing[] = $this->tables[$key]; }
        }
        return array('schema_ready' => empty($missing), 'missing_tables' => $missing);
    }
private function canManageCyclesFromContext(array $context): bool
{
    return (new AppraisalCycleModel())->viewerCanManageCyclesForLegacyWorkflow($context);
}


public function getAppraisalReportsData($brandId, int $viewerUserId, array $filters = [], array $viewerContext = []): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $cycleId = (int) ($filters['cycle_id'] ?? 0);
        $schema = $this->finalResultsSchemaStatus();
        if (empty($schema['schema_ready'])) {
            return array('schema_ready' => false, 'missing_tables' => $schema['missing_tables'], 'cycles' => array(), 'reports' => array());
        }

        $cyclesTable = $this->tables['cycles'];
        $fr = $this->tables['final_results'];
        $assignments = $this->tables['assignments'];
        $cycles = $this->fetchAll(
            "SELECT id, cycle_name, cycle_code, status FROM {$cyclesTable} WHERE brand_id = ? ORDER BY created_at DESC, id DESC LIMIT 50",
            array($brandId)
        );

        $where = 'fr.brand_id = ?';
        $params = array($brandId);
        if ($cycleId > 0) {
            $where .= ' AND fr.cycle_id = ?';
            $params[] = $cycleId;
        }

        $gradeDist = $this->fetchAll(
            "SELECT COALESCE(NULLIF(fr.final_grade,''), 'Ungraded') AS bucket, COUNT(*) AS total
             FROM {$fr} fr WHERE {$where} AND fr.status IN ('published','locked','finalized')
             GROUP BY bucket ORDER BY total DESC",
            $params
        );
        $statusDist = $this->fetchAll(
            "SELECT fr.status AS bucket, COUNT(*) AS total FROM {$fr} fr WHERE {$where} GROUP BY fr.status ORDER BY total DESC",
            $params
        );
        $deptDist = $this->fetchAll(
            "SELECT COALESCE(d.department_name,'No Department') AS bucket, COUNT(*) AS total,
                    ROUND(AVG(fr.final_score),2) AS avg_score
             FROM {$fr} fr
             INNER JOIN {$assignments} a ON a.id = fr.assignment_id AND a.brand_id = fr.brand_id
             LEFT JOIN {$this->tables['departments']} d ON d.id = a.department_id AND d.brand_id = a.brand_id
             WHERE {$where} AND fr.status IN ('published','locked','finalized')
             GROUP BY bucket ORDER BY total DESC LIMIT 30",
            $params
        );

        $pending = array(
            'self_pending' => $this->overviewScalar(
                "SELECT COUNT(*) AS total FROM {$assignments} WHERE brand_id = ?" . ($cycleId > 0 ? ' AND cycle_id = ?' : '') . " AND status IN ('not_started','self_draft','sent_back_to_employee')",
                $cycleId > 0 ? array($brandId, $cycleId) : array($brandId)
            ),
            'manager_pending' => $this->overviewScalar(
                "SELECT COUNT(*) AS total FROM {$assignments} WHERE brand_id = ?" . ($cycleId > 0 ? ' AND cycle_id = ?' : '') . " AND status IN ('self_submitted','manager_draft')",
                $cycleId > 0 ? array($brandId, $cycleId) : array($brandId)
            ),
            'calibration_pending' => $this->overviewScalar(
                "SELECT COUNT(*) AS total FROM {$assignments} WHERE brand_id = ?" . ($cycleId > 0 ? ' AND cycle_id = ?' : '') . " AND status IN ('manager_submitted','hr_calibration')",
                $cycleId > 0 ? array($brandId, $cycleId) : array($brandId)
            ),
        );

        return array(
            'schema_ready' => true,
            'missing_tables' => array(),
            'filters' => array('cycle_id' => $cycleId),
            'cycles' => $cycles,
            'reports' => array(
                'grade_distribution' => $gradeDist,
                'status_distribution' => $statusDist,
                'department_averages' => $deptDist,
                'pipeline' => $pending,
            ),
        );
    }


public function exportAppraisalReportsCsv($brandId, int $viewerUserId, array $filters = [], array $viewerContext = []): array
    {
        $data = $this->getAppraisalReportsData($brandId, $viewerUserId, $filters, $viewerContext);
        $lines = array('Report,Bucket,Total,AvgScore');
        foreach ((array) ($data['reports']['grade_distribution'] ?? array()) as $row) {
            $lines[] = $this->dashboardCsvLine(array('grade_distribution', $row['bucket'] ?? '', $row['total'] ?? 0, ''));
        }
        foreach ((array) ($data['reports']['department_averages'] ?? array()) as $row) {
            $lines[] = $this->dashboardCsvLine(array('department_averages', $row['bucket'] ?? '', $row['total'] ?? 0, $row['avg_score'] ?? ''));
        }
        foreach ((array) ($data['reports']['status_distribution'] ?? array()) as $row) {
            $lines[] = $this->dashboardCsvLine(array('status_distribution', $row['bucket'] ?? '', $row['total'] ?? 0, ''));
        }
        foreach ((array) ($data['reports']['pipeline'] ?? array()) as $key => $total) {
            $lines[] = $this->dashboardCsvLine(array('pipeline', $key, $total, ''));
        }
        return array(
            'filename' => 'appraisal-reports-' . date('Ymd-His') . '.csv',
            'content' => implode("\n", $lines) . "\n",
        );
    }


public function getAppraisalDashboardWorkspaceData($brandId, int $viewerUserId, string $tab, array $filters = [], array $viewerContext = []): array
    {
        $tab = strtolower(trim($tab));
        $out = array('workspace' => 'appraisal-dashboard', 'tab' => $tab, 'overview' => null, 'analytics' => null);
        if ($tab === 'analytics' || $tab === 'all') {
            $out['analytics'] = $this->getAppraisalReportsData($brandId, $viewerUserId, $filters, $viewerContext);
            $out['tab'] = 'analytics';
        }
        if ($tab !== 'analytics') {
            $out['overview'] = $this->getOverviewPageData($brandId, $viewerUserId, $viewerContext, array(
                'cycle_id' => (int) ($filters['cycle_id'] ?? 0),
            ));
            if ($tab !== 'all') {
                $out['tab'] = 'overview';
            }
        }
        return $out;
    }

/** Explicit cross-domain dependency: employee Current Review read model. */
private function dashboardSelfAssignments($brandId, int $viewerUserId): array
{
    return (new AppraisalReviewModel())->getSelfReviewAssignmentsForDashboard($brandId, $viewerUserId);
}

/** Explicit cross-domain dependency: manager/reviewer queue model. */
private function dashboardTeamAssignments($brandId, int $viewerUserId, array $filters, bool $canManageAll): array
{
    return (new AppraisalManagerReviewModel())->getTeamReviewAssignmentsForDashboard($brandId, $viewerUserId, $filters, $canManageAll);
}

/** Explicit cross-domain dependency: manager scope predicate. */
private function dashboardManagerCanManageAll(array $viewerContext): bool
{
    return (new AppraisalManagerReviewModel())->canManageTeamReviewsForDashboard($viewerContext);
}

/** Explicit cross-domain dependency: shared final-result read engine. */
private function dashboardFinalResultRows($brandId, int $viewerUserId, array $filters, array $viewerContext): array
{
    return (new AppraisalResultModel())->fetchFinalResultRowsShared($brandId, $viewerUserId, $filters, $viewerContext);
}

private function dashboardHasPermission(array $context, array $permissions): bool
{
    $granted = is_array($context['permissions'] ?? null) ? $context['permissions'] : array();
    if (in_array('*', $granted, true)) { return true; }
    foreach ($permissions as $permission) {
        if (in_array($permission, $granted, true)) { return true; }
    }
    return false;
}

private function dashboardCsvLine(array $values): string
{
    $out = array();
    foreach ($values as $value) {
        $value = str_replace('"', '""', (string) $value);
        $out[] = '"' . $value . '"';
    }
    return implode(',', $out);
}

/**
 * Top-10 published appraisal leaderboard.
 * HR/Admin: organization scope + full board.
 * Manager/Reviewer: assigned-team scope + full team board.
 * Employee: organization Top 10 + own rank only.
 * Draft/finalized-but-unpublished results are never exposed here.
 * Optional $preferredCycleId selects a specific published cycle; otherwise latest is used.
 */
private function publishedAppraisalLeaderboard($brandId, int $viewerUserId, array $viewerContext, string $audience, int $preferredCycleId = 0): array
{
    if (!$this->hasTable($this->tables['final_results']) || !$this->hasTable($this->tables['cycles'])) {
        return $this->emptyPublishedAppraisalLeaderboard();
    }

    $fr = $this->tables['final_results'];
    $cycles = $this->tables['cycles'];
    $assignments = $this->tables['assignments'];
    $users = $this->tables['users'];
    $departments = $this->tables['departments'];
    $designations = $this->tables['designations'];

    $scopeSql = '';
    $scopeParams = array(\App\Services\HRMS\FactorOrganizationKey::id($brandId));
    $fullScope = 'organization';
    $canViewFull = $audience === 'hr_admin';
    if ($audience === 'reviewer') {
        if ($viewerUserId <= 0) { return $this->emptyPublishedAppraisalLeaderboard(); }
        $scopeSql = ' AND a.reviewer_user_id = ?';
        $scopeParams[] = (int) $viewerUserId;
        $fullScope = 'team';
        $canViewFull = true;
    }

    $availableCycles = $this->fetchAll(
        "SELECT fr.cycle_id, c.cycle_name, c.cycle_code,
                MAX(COALESCE(fr.published_at, fr.locked_at, fr.updated_at, fr.created_at)) AS latest_result_at,
                COUNT(*) AS published_count
         FROM {$fr} fr
         INNER JOIN {$assignments} a ON a.id = fr.assignment_id AND a.brand_id = fr.brand_id
         INNER JOIN {$cycles} c ON c.id = fr.cycle_id AND c.brand_id = fr.brand_id
         WHERE fr.brand_id = ? AND fr.status IN ('published','locked') AND fr.superseded_at IS NULL AND (fr.superseded_by_id IS NULL OR fr.superseded_by_id = 0) {$scopeSql}
         GROUP BY fr.cycle_id, c.cycle_name, c.cycle_code
         ORDER BY latest_result_at DESC, fr.cycle_id DESC",
        $scopeParams
    );
    if (empty($availableCycles)) {
        return $this->emptyPublishedAppraisalLeaderboard();
    }

    $preferredCycleId = (int) $preferredCycleId;
    $selected = null;
    if ($preferredCycleId > 0) {
        foreach ($availableCycles as $cycleRow) {
            if ((int) ($cycleRow['cycle_id'] ?? 0) === $preferredCycleId) {
                $selected = $cycleRow;
                break;
            }
        }
    }
    if ($selected === null) {
        $selected = $availableCycles[0];
    }

    $cycleId = (int) ($selected['cycle_id'] ?? 0);
    if ($cycleId <= 0) {
        return $this->emptyPublishedAppraisalLeaderboard();
    }

    $params = array(\App\Services\HRMS\FactorOrganizationKey::id($brandId), $cycleId);
    $whereScope = '';
    if ($audience === 'reviewer') {
        $whereScope = ' AND a.reviewer_user_id = ?';
        $params[] = (int) $viewerUserId;
    }

    $rows = $this->fetchAll(
        "SELECT fr.id, fr.cycle_id, fr.assignment_id, fr.employee_user_id, fr.final_rating, fr.final_score, fr.final_grade,
                fr.status, fr.published_at, fr.locked_at,
                c.cycle_name, c.cycle_code,
                u.display_name, u.employee_code,
                COALESCE(d.department_name, 'No Department') AS department_name,
                COALESCE(des.designation_name, 'Employee') AS designation_name
         FROM {$fr} fr
         INNER JOIN {$assignments} a ON a.id = fr.assignment_id AND a.brand_id = fr.brand_id
         INNER JOIN {$cycles} c ON c.id = fr.cycle_id AND c.brand_id = fr.brand_id
         LEFT JOIN {$users} u ON u.id = fr.employee_user_id AND u.brand_id = fr.brand_id
         LEFT JOIN {$departments} d ON d.id = a.department_id AND d.brand_id = a.brand_id
         LEFT JOIN {$designations} des ON des.id = a.designation_id AND des.brand_id = a.brand_id
         WHERE fr.brand_id = ? AND fr.cycle_id = ? AND fr.status IN ('published','locked') AND fr.superseded_at IS NULL AND (fr.superseded_by_id IS NULL OR fr.superseded_by_id = 0) {$whereScope}
         ORDER BY fr.final_score DESC, u.display_name ASC, fr.id ASC",
        $params
    );

    $ranked = array();
    $rank = 1;
    $myRank = null;
    foreach ($rows as $row) {
        $row['rank_no'] = $rank++;
        $row['final_score'] = $row['final_score'] !== null ? (float) $row['final_score'] : null;
        $row['final_rating'] = $row['final_rating'] !== null ? (float) $row['final_rating'] : null;
        if ((int) ($row['employee_user_id'] ?? 0) === (int) $viewerUserId) {
            $myRank = $row;
        }
        $ranked[] = $row;
    }

    $cycleOptions = array();
    foreach ($availableCycles as $cycleRow) {
        $cycleOptions[] = array(
            'cycle_id' => (int) ($cycleRow['cycle_id'] ?? 0),
            'cycle_name' => (string) ($cycleRow['cycle_name'] ?? ''),
            'cycle_code' => (string) ($cycleRow['cycle_code'] ?? ''),
            'latest_result_at' => (string) ($cycleRow['latest_result_at'] ?? ''),
            'published_count' => (int) ($cycleRow['published_count'] ?? 0),
        );
    }

    return array(
        'top_10' => array_slice($ranked, 0, 10),
        'rows' => $canViewFull ? $ranked : array_slice($ranked, 0, 10),
        'total_ranked' => count($ranked),
        'can_view_full' => $canViewFull,
        'full_scope' => $fullScope,
        'my_rank' => $myRank,
        'available_cycles' => $cycleOptions,
        'cycle' => array(
            'cycle_id' => $cycleId,
            'cycle_name' => (string) ($selected['cycle_name'] ?? ''),
            'cycle_code' => (string) ($selected['cycle_code'] ?? ''),
            'latest_result_at' => (string) ($selected['latest_result_at'] ?? ''),
        ),
        'empty_message' => '',
    );
}

private function emptyPublishedAppraisalLeaderboard(): array
{
    return array(
        'top_10' => array(),
        'rows' => array(),
        'total_ranked' => 0,
        'can_view_full' => false,
        'full_scope' => 'none',
        'my_rank' => null,
        'available_cycles' => array(),
        'cycle' => null,
        'empty_message' => 'The leaderboard will appear after appraisal results are published.',
    );
}
}
