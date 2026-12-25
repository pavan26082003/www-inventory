<?php

namespace Api\V1\HRMS;

use App\Controllers\HRMS\HRMSBaseController;

use App\Models\HRMS\HRMSUserProfileModel;
use Config\HRMS_Database;

/**
 * HRMS_UserProfileController
 *
 * Separate read-only controller for the full-screen HRMS user profile popup.
 * Keeps EmployeeController / EmployeeModel add-update-delete flow untouched.
 *
 * PHP 7.4.33 compatible.
 */
class HRMSUserProfileApiController extends HRMSBaseController
{
    protected HRMSUserProfileModel $profileModel;

    public function __construct()
    {
        parent::__construct();
        $this->profileModel = new HRMSUserProfileModel();
    }

    // added this for user profile popup //start
    public function show($userId = 0)
    {
        $loginError = $this->requireHrmsAjaxLogin();

        if ($loginError) {
            return $loginError;
        }

        try {
            $brandId = $this->getHrmsBrandId();
            $userId  = (int) $userId;
            $name    = trim((string) $this->request->getGet('name'));

            if ($userId <= 0 && $name === '') {
                return $this->response
                    ->setStatusCode(422)
                    ->setJSON(array(
                        'success' => false,
                        'message' => 'Missing user profile reference.',
                    ));
            }

            $profile = $this->profileModel->getProfileForPopup($brandId, $userId, $name);

            if (empty($profile)) {
                return $this->response
                    ->setStatusCode(404)
                    ->setJSON(array(
                        'success' => false,
                        'message' => 'User profile not found.',
                    ));
            }

            $targetUserId = (int) ($profile['id'] ?? 0);
            if (!$this->canViewTargetProfile($profile)) {
                return $this->response
                    ->setStatusCode(403)
                    ->setJSON(array(
                        'success' => false,
                        'message' => 'You do not have permission to view this employee profile.',
                    ));
            }

            $includePayroll = $this->canViewPayrollSection($targetUserId);
            $isAdminProfile = $this->isAdminProfile($profile);

            $fullProfile = $this->profileModel->getFullProfileData($brandId, $targetUserId, $includePayroll);

            if (empty($fullProfile)) {
                $fullProfile = array(
                    'profile' => $profile,
                    'attendance_summary' => array(),
                    'attendance_trend' => array(),
                    'recent_attendance' => array(),
                    'corrections' => array(),
                    'payroll' => array(),
                    'login_role' => array(),
                    'sections' => array(
                        'attendance' => false,
                        'corrections' => false,
                        'payroll' => false,
                    ),
                );
            }

            if (empty($fullProfile['profile'])) {
                $fullProfile['profile'] = $profile;
            }

            if (empty($fullProfile['sections']) || !is_array($fullProfile['sections'])) {
                $fullProfile['sections'] = array();
            }

            /*
             * Admin / owner / CEO profile should not show personal attendance analytics.
             * It receives company-level summary and company-wide recent activities instead.
             */
            if ($isAdminProfile) {
                $fullProfile['attendance_summary'] = array();
                $fullProfile['attendance_trend'] = array();
                $fullProfile['recent_attendance'] = array();
                $fullProfile['corrections'] = array();
                $fullProfile['sections']['attendance'] = false;
                $fullProfile['sections']['corrections'] = false;
            }

            $fullProfile['profile_mode'] = $isAdminProfile ? 'admin' : 'employee';
            $fullProfile['admin_summary'] = $isAdminProfile
                ? $this->getAdminCompanySummary($brandId)
                : array();
            $fullProfile['recent_activities'] = $this->getRecentActivitiesForPopup(
                $brandId,
                $targetUserId,
                $isAdminProfile
            );
            $fullProfile['sections']['recent_activities'] = !empty($fullProfile['recent_activities']);

            $fullProfile['visibility'] = array(
                'payroll' => $includePayroll,
                'self_profile' => $this->isSelfProfile($targetUserId),
                'admin_profile' => $isAdminProfile,
                'attendance' => $this->canViewAttendanceSection($targetUserId),
                'message' => !$this->isSelfProfile($targetUserId) && $this->hasAnyHrmsPermission(array('messages.send')),
                'manage_employee' => $this->hasAnyHrmsPermission(array('users.manage', 'users.edit', 'users.update')),
            );

            return $this->response->setJSON(array(
                'success' => true,
                'message' => 'User profile loaded.',
                'data' => $fullProfile,
            ));
        } catch (\Throwable $e) {
            log_message('error', 'HRMS user profile popup failed: ' . $e->getMessage());

            return $this->response
                ->setStatusCode(500)
                ->setJSON(array(
                    'success' => false,
                    'message' => 'Unable to load user profile.',
                ));
        }
    }

    private function isAdminProfile(array $profile): bool
    {
        $roleText = strtolower(
            (string) ($profile['role_name'] ?? '') . ' ' .
            (string) ($profile['role_keys'] ?? '') . ' ' .
            (string) ($profile['user_type'] ?? '') . ' ' .
            (string) ($profile['designation_name'] ?? '')
        );

        return (
            strpos($roleText, 'brand_admin') !== false ||
            strpos($roleText, 'system') !== false ||
            strpos($roleText, 'admin') !== false ||
            strpos($roleText, 'owner') !== false ||
            strpos($roleText, 'ceo') !== false ||
            strpos($roleText, 'director') !== false
        );
    }

    private function canViewTargetProfile(array $profile): bool
    {
        $targetUserId = (int) ($profile['id'] ?? 0);
        if ($targetUserId <= 0) {
            return false;
        }
        if ($this->isSelfProfile($targetUserId)) {
            return true;
        }

        $permissions = $this->getHrmsPermissions();
        if (
            in_array('*', $permissions, true)
            || $this->hasAnyHrmsPermission(array('users.view', 'users.manage'))
        ) {
            return true;
        }

        $context = $this->getHrmsContext();
        $roleKeys = is_array($context['role_keys'] ?? null) ? $context['role_keys'] : array();
        $roleKeys = array_map('strtolower', array_map('strval', $roleKeys));
        $managerRoles = array('manager', 'department_manager', 'team_lead', 'supervisor');
        $isManager = count(array_intersect($roleKeys, $managerRoles)) > 0;

        return $isManager
            && (int) ($context['department_id'] ?? 0) > 0
            && (int) ($context['department_id'] ?? 0) === (int) ($profile['department_id'] ?? 0);
    }

    private function canViewAttendanceSection(int $targetUserId): bool
    {
        if ($this->isSelfProfile($targetUserId)) {
            return true;
        }

        return $this->hasAnyHrmsPermission(array(
            'attendance.view',
            'attendance.daily.view',
            'attendance.monthly.view',
            'attendance.daily.manage',
        ));
    }

    private function getRecentActivitiesForPopup($brandId = 1, int $userId = 0, bool $companyWide = false): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $userId = (int) $userId;

        if ($brandId === '') {
            return array();
        }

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
            FROM hrms_audit_logs
            WHERE " . implode(' AND ', $where) . "
            ORDER BY created_at DESC, id DESC
            LIMIT 8
        ";

        $rows = $this->dbFetchAll($sql, $binds);
        $activities = array();

        foreach ($rows as $row) {
            $activities[] = array(
                'id' => (int) ($row['id'] ?? 0),
                'title' => $this->humanizeLabel((string) ($row['action_key'] ?? '')),
                'module' => $this->humanizeLabel((string) ($row['module_key'] ?? '')),
                'record_table' => (string) ($row['record_table'] ?? ''),
                'record_id' => (int) ($row['record_id'] ?? 0),
                'created_at' => $this->formatDateTimeValue($row['created_at'] ?? null),
            );
        }

        return $activities;
    }

    private function getAdminCompanySummary($brandId = 1): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);

        if ($brandId === '') {
            return array();
        }

        $users = $this->dbFetchAll("
            SELECT
                COUNT(*) AS total_users,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active_users,
                SUM(CASE WHEN status <> 'active' THEN 1 ELSE 0 END) AS inactive_users,
                SUM(CASE WHEN can_login = 1 THEN 1 ELSE 0 END) AS login_enabled_users
            FROM hrms_users
            WHERE brand_id = ?
        ", array($brandId));

        $departments = $this->dbFetchAll("
            SELECT COUNT(*) AS total_departments
            FROM hrms_departments
            WHERE brand_id = ? AND status = 'active'
        ", array($brandId));

        // Branch master is Factor-owned; the CI4 default connection selects
        // factor_db2 locally and factor_db1 on production.
        $branchCount = \Config\Database::connect()->table('branches')
            ->where('brand_id', $brandId)
            ->where('status', 'active')
            ->countAllResults();
        $branches = array(array('total_branches' => (int) $branchCount));

        $designations = $this->dbFetchAll("
            SELECT COUNT(*) AS total_designations
            FROM hrms_designations
            WHERE brand_id = ? AND status = 'active'
        ", array($brandId));

        $roles = $this->dbFetchAll("
            SELECT COUNT(*) AS total_roles
            FROM hrms_roles
            WHERE status = 'active'
        ");

        $attendanceToday = $this->dbFetchAll("
            SELECT
                COUNT(*) AS marked_today,
                SUM(CASE WHEN status IN ('present', 'late', 'work_from_home') THEN 1 ELSE 0 END) AS present_today,
                SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) AS late_today,
                SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) AS absent_today,
                SUM(CASE WHEN status = 'on_leave' THEN 1 ELSE 0 END) AS leave_today
            FROM hrms_daily_attendance
            WHERE brand_id = ?
              AND attendance_date = ?
        ", array($brandId, date('Y-m-d')));

        $corrections = $this->dbFetchAll("
            SELECT
                COUNT(*) AS total_corrections,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_corrections
            FROM hrms_attendance_corrections
            WHERE brand_id = ?
        ", array($brandId));

        return array(
            'total_users' => (int) ($users[0]['total_users'] ?? 0),
            'active_users' => (int) ($users[0]['active_users'] ?? 0),
            'inactive_users' => (int) ($users[0]['inactive_users'] ?? 0),
            'login_enabled_users' => (int) ($users[0]['login_enabled_users'] ?? 0),
            'total_departments' => (int) ($departments[0]['total_departments'] ?? 0),
            'total_branches' => (int) ($branches[0]['total_branches'] ?? 0),
            'total_designations' => (int) ($designations[0]['total_designations'] ?? 0),
            'total_roles' => (int) ($roles[0]['total_roles'] ?? 0),
            'marked_today' => (int) ($attendanceToday[0]['marked_today'] ?? 0),
            'present_today' => (int) ($attendanceToday[0]['present_today'] ?? 0),
            'late_today' => (int) ($attendanceToday[0]['late_today'] ?? 0),
            'absent_today' => (int) ($attendanceToday[0]['absent_today'] ?? 0),
            'leave_today' => (int) ($attendanceToday[0]['leave_today'] ?? 0),
            'total_corrections' => (int) ($corrections[0]['total_corrections'] ?? 0),
            'pending_corrections' => (int) ($corrections[0]['pending_corrections'] ?? 0),
        );
    }

    private function canViewPayrollSection(int $targetUserId): bool
    {
        if ($this->isSelfProfile($targetUserId)) {
            return true;
        }

        if (method_exists($this, 'hasHrmsPermission')) {
            return $this->hasHrmsPermission('*') || $this->hasHrmsPermission('payroll.view') || $this->hasHrmsPermission('payroll.process');
        }

        $context = $this->getHrmsContext();
        $userType = (string) ($context['user_type'] ?? '');
        $roleKeys = isset($context['role_keys']) && is_array($context['role_keys']) ? $context['role_keys'] : array();

        if (in_array($userType, array('brand_admin', 'system'), true)) {
            return true;
        }

        foreach ($roleKeys as $roleKey) {
            $roleKey = strtolower((string) $roleKey);
            if ($roleKey === 'admin' || $roleKey === 'hr' || $roleKey === 'manager') {
                return true;
            }
        }

        return false;
    }

    private function isSelfProfile(int $targetUserId): bool
    {
        $targetUserId = (int) $targetUserId;

        if ($targetUserId <= 0) {
            return false;
        }

        if (method_exists($this, 'getHrmsUserId')) {
            return (int) $this->getHrmsUserId() === $targetUserId;
        }

        $context = $this->getHrmsContext();
        return (int) ($context['user_id'] ?? 0) === $targetUserId || (int) ($context['id'] ?? 0) === $targetUserId;
    }

    private function dbConnection(): \mysqli
    {
        return HRMS_Database::connect();
    }

    private function dbFetchAll(string $sql, array $params = array()): array
    {
        $db = $this->dbConnection();
        $stmt = $db->prepare($sql);

        if (!$stmt) {
            throw new \RuntimeException('Profile query prepare failed: ' . $db->error);
        }

        if (!empty($params)) {
            $types = '';
            $bindValues = array();

            foreach ($params as $key => $value) {
                if (is_int($value)) {
                    $types .= 'i';
                } elseif (is_float($value)) {
                    $types .= 'd';
                } else {
                    $types .= 's';
                    $params[$key] = (string) $value;
                }
            }

            $bindValues[] = $types;

            foreach ($params as $key => $value) {
                $bindValues[] = &$params[$key];
            }

            if (!call_user_func_array(array($stmt, 'bind_param'), $bindValues)) {
                $stmt->close();
                throw new \RuntimeException('Profile query bind failed.');
            }
        }

        if (!$stmt->execute()) {
            $error = $stmt->error;
            $stmt->close();
            throw new \RuntimeException('Profile query execute failed: ' . $error);
        }

        $result = $stmt->get_result();

        if (!$result) {
            $stmt->close();
            return array();
        }

        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return is_array($rows) ? $rows : array();
    }

    private function humanizeLabel(string $value): string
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
