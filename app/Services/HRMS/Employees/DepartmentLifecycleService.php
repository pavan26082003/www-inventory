<?php

namespace App\Services\HRMS\Employees;

use App\Models\HRMS\HRMSBaseModel;
use App\Models\HRMS\HRMSEmployeeModel;
use App\Services\HRMS\Attendance\AttendanceEmployeeRegistry;
use App\Services\HRMS\Authorization\FactorApiV1Client;
use App\Services\HRMS\Authorization\FactorBranchId;
use Config\Attendance_Database;

/**
 * One department status workflow for the list, details edit form, and API.
 * Employee rows, attendance history, and Factor accounts are kept.
 * PHP 7.4.
 */
class DepartmentLifecycleService extends HRMSBaseModel
{
    /**
     * @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    public function apply($brandId, int $departmentId, int $actorId, array $input): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $action = strtolower(trim((string) ($input['action'] ?? '')));
        if (!in_array($action, array('preview', 'deactivate', 'activate', 'repair'), true)) {
            throw new \DomainException('Choose activate, deactivate, or repair.');
        }
        $department = $this->department($brandId, $departmentId);
        if (!$department) {
            throw new \DomainException('Department was not found in this company.');
        }
        $assignment = $this->assignment($brandId, $actorId, (string) ($input['session_branch'] ?? ''));
        $this->assertDepartmentBranch($assignment, (string) ($department['branch_id'] ?? ''));
        $preview = $this->preview($brandId, $department, $assignment);
        if ($action === 'preview') {
            $preview['ok'] = true;
            $preview['attendance_synchronized'] = true;
            return $preview;
        }

        $restore = !empty($input['restore_employees']);
        $reason = trim((string) ($input['reason'] ?? ''));
        $current = strtolower((string) ($department['status'] ?? 'active'));
        if ($action === 'repair') {
            if ($current === 'active') {
                throw new \DomainException('Repair applies only to an inactive department that still has active employees.');
            }
            $action = 'deactivate';
            $input['repair'] = true;
        }

        $changingEmployees = ($action === 'deactivate' && (int) $preview['active_employees'] > 0 && ($current === 'active' || !empty($input['repair'])))
            || ($action === 'activate' && $restore && (int) $preview['eligible_to_restore'] > 0);
        $this->assertActorPermission($brandId, $actorId, $assignment, $action, $changingEmployees, $restore);

        if ($action === 'deactivate' && $preview['block_reason'] !== '' && ($current === 'active' || !empty($input['repair']))) {
            throw new \DomainException($preview['block_reason']);
        }
        if (($action === 'deactivate' && $current === 'active') || ($action === 'activate' && $current !== 'active') || !empty($input['repair']) || ($action === 'activate' && $restore)) {
            $this->assertReason($reason);
        } elseif ($reason === '') {
            $reason = 'Retry attendance synchronization.';
        }

        if ($action === 'deactivate' && $current !== 'active' && empty($input['repair'])) {
            $syncIds = $this->deactivatedEmployeeIds($brandId, $departmentId);
            $sync = $this->syncAttendance($brandId, $syncIds);
            return $this->result($departmentId, 'inactive', true, 0, 0, 0, 0, $sync, $preview, 'Department is already inactive. ' . $this->syncSentence($sync));
        }
        if ($action === 'activate' && $current === 'active' && !$restore) {
            return $this->result($departmentId, 'active', true, 0, 0, 0, 0, $this->emptySync(), $preview, 'Department is already active. Employees were not changed.');
        }

        $employees = $this->employees($brandId, $departmentId);
        $this->assertEmployeeScope($assignment, $employees, $action === 'deactivate');
        $ownerFactorId = $this->ownerFactorId($brandId);
        if ($action === 'deactivate') {
            $this->assertNotOwnerOrLastAdmin($brandId, $departmentId, $employees, $ownerFactorId);
        }

        $restorePlan = array();
        if ($action === 'activate' && $restore) {
            $restorePlan = $this->restorePlan($brandId, $departmentId, $employees, $ownerFactorId);
        }

        $lock = $this->acquireLock($brandId, $departmentId);
        $model = new HRMSEmployeeModel();
        $deactivated = 0;
        $restored = 0;
        $loginRestored = 0;
        $loginHeld = 0;
        $changedIds = array();
        try {
            if (!$this->beginTransaction()) {
                throw new \RuntimeException('Could not start the department transaction.');
            }
            $target = $action === 'deactivate' ? 'inactive' : 'active';
            if (!$model->setDepartmentOperationalStatus($brandId, $departmentId, $target, $actorId)) {
                throw new \RuntimeException('Department status could not be saved.');
            }
            if ($action === 'deactivate') {
                foreach ($employees as $employee) {
                    if (strtolower((string) ($employee['status'] ?? '')) !== 'active') {
                        continue;
                    }
                    $employeeId = (int) $employee['id'];
                    if (!$model->updateEmployee($brandId, $employeeId, array(
                        'status' => 'inactive',
                        'can_login' => 0,
                        'change_reason' => $reason,
                    ), $actorId)) {
                        throw new \DomainException('Employee ' . $employeeId . ' could not be deactivated. The department change was rolled back.');
                    }
                    $this->addAuditLog(array(
                        'brand_id' => $brandId,
                        'branch_id' => (string) ($employee['branch_id'] ?? ''),
                        'user_id' => $actorId,
                        'action_key' => 'department.employee.deactivated',
                        'module_key' => 'departments',
                        'record_table' => 'hrms_users',
                        'record_id' => $employeeId,
                        'new_data' => array(
                            'department_id' => $departmentId,
                            'previous_status' => 'active',
                            'previous_can_login' => (int) ($employee['can_login'] ?? 0) === 1 ? 1 : 0,
                            'new_status' => 'inactive',
                            'new_can_login' => 0,
                            'reason' => $reason,
                            'restored_at' => null,
                        ),
                    ));
                    $changedIds[] = $employeeId;
                    $deactivated++;
                }
            } else {
                foreach ($restorePlan as $plan) {
                    $employeeId = (int) $plan['employee_id'];
                    $canLogin = !empty($plan['restore_login']) ? 1 : 0;
                    if (!$model->updateEmployee($brandId, $employeeId, array(
                        'status' => 'active',
                        'can_login' => $canLogin,
                        'change_reason' => $reason,
                    ), $actorId)) {
                        throw new \DomainException('Employee ' . $employeeId . ' could not be restored. The department change was rolled back.');
                    }
                    $this->markRestored((int) $plan['audit_id'], $brandId, $actorId);
                    $changedIds[] = $employeeId;
                    $restored++;
                    if ($canLogin === 1) {
                        $loginRestored++;
                    } elseif ((int) $plan['previous_can_login'] === 1) {
                        $loginHeld++;
                    }
                }
            }
            $this->addAuditLog(array(
                'brand_id' => $brandId,
                'branch_id' => (string) ($department['branch_id'] ?? ''),
                'user_id' => $actorId,
                'action_key' => $action === 'deactivate' ? 'department.lifecycle.deactivated' : 'department.lifecycle.activated',
                'module_key' => 'departments',
                'record_table' => 'hrms_departments',
                'record_id' => $departmentId,
                'old_data' => array('status' => $current),
                'new_data' => array(
                    'status' => $target,
                    'reason' => $reason,
                    'restore_employees' => $restore ? 1 : 0,
                    'employees_deactivated' => $deactivated,
                    'employees_restored' => $restored,
                    'login_restored' => $loginRestored,
                    'login_held' => $loginHeld,
                    'employee_ids' => $changedIds,
                ),
            ));
            if (!$this->commitTransaction()) {
                throw new \RuntimeException('Department transaction did not commit.');
            }
        } catch (\Throwable $e) {
            $this->rollbackTransaction();
            $this->releaseLock($lock);
            if ($e instanceof \DomainException || $e instanceof \RuntimeException) {
                throw $e;
            }
            throw new \RuntimeException('Department status could not be saved. No employee change was committed.');
        }
        $this->releaseLock($lock);

        try {
            $model->publishDepartmentMirror($brandId, $departmentId, $actorId);
        } catch (\Throwable $e) {
            log_message('error', 'Department status mirror failed after commit for department ' . $departmentId);
        }
        $sync = $this->syncAttendance($brandId, $changedIds);
        $message = $action === 'deactivate'
            ? 'Department deactivated. ' . $deactivated . ' active employee' . ($deactivated === 1 ? '' : 's') . ' set inactive. HRMS login was turned off for those employees. Factor accounts were not changed. ' . $this->syncSentence($sync)
            : 'Department activated. ' . ($restore
                ? $restored . ' eligible employee' . ($restored === 1 ? '' : 's') . ' restored. HRMS login restored for ' . $loginRestored . ' and left off for ' . $loginHeld . ' whose Factor entitlement is not current. '
                : 'Employees were not restored. ')
            . $this->syncSentence($sync);
        return $this->result($departmentId, $action === 'deactivate' ? 'inactive' : 'active', false, $deactivated, $restored, $loginRestored, $loginHeld, $sync, $preview, $message);
    }

    /**
     * Inactive departments that still have active employees. Read only.
     *
     * @return array<int,array<string,mixed>>
     */
    public function reconciliation($brandId, int $actorId, $sessionBranch = ''): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $assignment = $this->assignment($brandId, $actorId, $sessionBranch);
        $rows = $this->fetchAll(
            "SELECT d.id, d.department_name, d.department_code, d.branch_id, COUNT(u.id) AS active_employees
             FROM hrms_departments d
             INNER JOIN hrms_users u ON u.department_id = d.id AND u.brand_id = d.brand_id
               AND u.user_type = 'employee' AND u.status = 'active'
             WHERE d.brand_id = ? AND d.status = 'inactive'
             GROUP BY d.id, d.department_name, d.department_code, d.branch_id
             ORDER BY d.department_name ASC",
            array($brandId)
        );
        $out = array();
        foreach ($rows as $row) {
            if (!$this->mayOpen($assignment, (string) ($row['branch_id'] ?? ''))) {
                continue;
            }
            $out[] = array(
                'department_id' => (int) $row['id'],
                'department_name' => (string) ($row['department_name'] ?? ''),
                'department_code' => (string) ($row['department_code'] ?? ''),
                'branch_id' => (string) ($row['branch_id'] ?? ''),
                'active_employees' => (int) ($row['active_employees'] ?? 0),
            );
        }
        return $out;
    }

    /** @param array<string,mixed> $department @param array<string,mixed> $assignment @return array<string,mixed> */
    private function preview($brandId, array $department, array $assignment): array
    {
        $departmentId = (int) $department['id'];
        $employees = $this->employees($brandId, $departmentId);
        $active = 0;
        $preserved = array();
        foreach ($employees as $employee) {
            $status = strtolower((string) ($employee['status'] ?? ''));
            if ($status === 'active') {
                $active++;
                continue;
            }
            if (!isset($preserved[$status])) {
                $preserved[$status] = 0;
            }
            $preserved[$status]++;
        }
        $block = '';
        try {
            $this->assertEmployeeScope($assignment, $employees, true);
            $this->assertNotOwnerOrLastAdmin($brandId, $departmentId, $employees, $this->ownerFactorId($brandId));
        } catch (\DomainException $e) {
            $block = $e->getMessage();
        }
        return array(
            'department_id' => $departmentId,
            'status' => strtolower((string) ($department['status'] ?? 'active')),
            'active_employees' => $active,
            'preserved' => $preserved,
            'eligible_to_restore' => count($this->restorePlan($brandId, $departmentId, $employees, 0, false)),
            'block_reason' => $block,
        );
    }

    /** @return array<string,mixed> */
    private function department($brandId, int $departmentId): array
    {
        if ($brandId === '' || $departmentId <= 0) {
            return array();
        }
        return $this->fetchOne(
            'SELECT id, brand_id, branch_id, department_name, department_code, status FROM hrms_departments WHERE id = ? AND brand_id = ? LIMIT 1',
            array($departmentId, $brandId)
        );
    }

    /** @return array<int,array<string,mixed>> */
    private function employees($brandId, int $departmentId): array
    {
        return $this->fetchAll(
            "SELECT id, branch_id, factor_user_id, status, can_login, user_type, employee_code, factor_verified_at
             FROM hrms_users
             WHERE brand_id = ? AND department_id = ? AND user_type = 'employee'
             ORDER BY id ASC",
            array($brandId, $departmentId)
        );
    }

    /** @param array<string,mixed> $assignment */
    private function assertDepartmentBranch(array $assignment, $branchId): void
    {
        if (!$this->mayOpen($assignment, $branchId)) {
            throw new \DomainException('This department is outside your authorized branch.');
        }
    }

    /** @param array<string,mixed> $assignment @param array<int,array<string,mixed>> $employees */
    private function assertEmployeeScope(array $assignment, array $employees, $required): void
    {
        if (!$required) {
            return;
        }
        foreach ($employees as $employee) {
            if (strtolower((string) ($employee['status'] ?? '')) !== 'active') {
                continue;
            }
            if (!$this->mayOpen($assignment, (string) ($employee['branch_id'] ?? ''))) {
                throw new \DomainException('An assigned employee is outside your authorized branch. No one was changed.');
            }
        }
    }

    /** @param array<string,mixed> $assignment */
    private function mayOpen(array $assignment, $branchId): bool
    {
        if (!empty($assignment['is_company_owner']) || (string) ($assignment['role'] ?? '') === 'company_hr') {
            return true;
        }
        $branchId = FactorBranchId::normalize($branchId);
        if ($branchId === '') {
            return false;
        }
        foreach ((array) ($assignment['authorized_branch_ids'] ?? array()) as $id) {
            if (FactorBranchId::normalize($id) === $branchId) {
                return true;
            }
        }
        return false;
    }

    /** @return array<string,mixed> */
    private function assignment($brandId, int $actorId, $sessionBranch): array
    {
        $assignment = (new EmployeeAssignmentScopeService())->resolve($brandId, $actorId, $sessionBranch);
        if (empty($assignment['ok'])) {
            throw new \DomainException((string) ($assignment['message'] ?? 'Factor authorization is required.'));
        }
        return $assignment;
    }

    /** @param array<string,mixed> $assignment */
    private function assertActorPermission($brandId, int $actorId, array $assignment, $action, $changingEmployees, $restore): void
    {
        $owner = !empty($assignment['is_company_owner']);
        $permissions = $this->getHrmsUserPermissions($actorId, $brandId, (string) ($assignment['default_branch_id'] ?? ''));
        $canDepartment = $owner || EmployeePermissionResolver::hasAny($permissions, array('departments.manage'));
        if (!$canDepartment) {
            throw new \DomainException('Department management permission is required.');
        }
        if (!$changingEmployees) {
            return;
        }
        if ($action === 'deactivate' && !$owner && !EmployeePermissionResolver::can($permissions, 'directory.deactivate')) {
            throw new \DomainException('Deactivating these employees also requires employee deactivation permission. Department management permission does not include it.');
        }
        if ($action === 'activate' && $restore && !$owner && !EmployeePermissionResolver::can($permissions, 'lifecycle.update')) {
            throw new \DomainException('Restoring employees requires employee lifecycle permission. Department management permission does not include it.');
        }
    }

    /** @param array<int,array<string,mixed>> $employees */
    private function assertNotOwnerOrLastAdmin($brandId, int $departmentId, array $employees, $ownerFactorId): void
    {
        $targets = array();
        foreach ($employees as $employee) {
            if (strtolower((string) ($employee['status'] ?? '')) !== 'active') {
                continue;
            }
            $targets[(int) $employee['id']] = $employee;
            if ($ownerFactorId > 0 && (int) ($employee['factor_user_id'] ?? 0) === $ownerFactorId) {
                throw new \DomainException('This department includes the company Owner. Move the Owner before deactivating the department.');
            }
        }
        if ($ownerFactorId > 0) {
            $ownerHere = $this->fetchOne(
                "SELECT id FROM hrms_users WHERE brand_id = ? AND department_id = ? AND factor_user_id = ? AND status = 'active' LIMIT 1",
                array($brandId, $departmentId, $ownerFactorId)
            );
            if (!empty($ownerHere['id'])) {
                throw new \DomainException('This department includes the company Owner. Move the Owner before deactivating the department.');
            }
        }
        if (!$targets) {
            return;
        }
        $admins = $this->fetchAll(
            "SELECT DISTINCT u.id
             FROM hrms_users u
             LEFT JOIN hrms_user_roles ur ON ur.user_id = u.id AND ur.brand_id = u.brand_id AND ur.status = 'active'
             LEFT JOIN hrms_roles r ON r.id = ur.role_id AND r.status = 'active'
             WHERE u.brand_id = ? AND u.status = 'active' AND u.can_login = 1
               AND (
                    u.user_type IN ('hr','hr_admin','admin','brand_admin','system')
                    OR r.role_key IN ('company_hr','hr','hr_admin','admin','brand_admin','company_admin','owner')
               )",
            array($brandId)
        );
        if (!$admins) {
            return;
        }
        $remaining = 0;
        foreach ($admins as $admin) {
            if (!isset($targets[(int) $admin['id']])) {
                $remaining++;
            }
        }
        if ($remaining === 0) {
            throw new \DomainException('This would remove the last authorized HRMS administrator. Assign another administrator before deactivating the department.');
        }
    }

    private function ownerFactorId($brandId): int
    {
        $brandKey = \App\Services\HRMS\Authorization\CanonicalBrandId::grantBrandKey($brandId);
        if ($brandKey === '') {
            return 0;
        }
        $row = $this->fetchOne(
            'SELECT current_owner_user_id FROM ' . $this->tableName('brands') . " WHERE brand_id = ? AND status = 'active' LIMIT 1",
            array($brandKey)
        );
        return (int) ($row['current_owner_user_id'] ?? 0);
    }

    /**
     * @param array<int,array<string,mixed>> $employees
     * @return array<int,array<string,mixed>>
     */
    private function restorePlan($brandId, int $departmentId, array $employees, $ownerFactorId, $checkFactor = true): array
    {
        $byId = array();
        foreach ($employees as $employee) {
            $byId[(int) $employee['id']] = $employee;
        }
        $audits = $this->fetchAll(
            "SELECT id, record_id, new_data
             FROM hrms_audit_logs
             WHERE brand_id = ? AND action_key = 'department.employee.deactivated'
               AND CAST(JSON_UNQUOTE(JSON_EXTRACT(new_data, '$.department_id')) AS UNSIGNED) = ?
               AND (JSON_EXTRACT(new_data, '$.restored_at') IS NULL
                    OR JSON_TYPE(JSON_EXTRACT(new_data, '$.restored_at')) = 'NULL')
             ORDER BY id DESC",
            array($brandId, $departmentId)
        );
        $plan = array();
        $seen = array();
        foreach ($audits as $audit) {
            $employeeId = (int) ($audit['record_id'] ?? 0);
            if ($employeeId <= 0 || isset($seen[$employeeId]) || !isset($byId[$employeeId])) {
                continue;
            }
            $seen[$employeeId] = true;
            $employee = $byId[$employeeId];
            if (strtolower((string) ($employee['status'] ?? '')) !== 'inactive') {
                continue;
            }
            if ((int) ($employee['department_id'] ?? $departmentId) !== $departmentId && isset($employee['department_id']) && (int) $employee['department_id'] !== $departmentId) {
                continue;
            }
            $payload = json_decode((string) ($audit['new_data'] ?? ''), true);
            if (!is_array($payload) || strtolower((string) ($payload['previous_status'] ?? '')) !== 'active') {
                continue;
            }
            if ($ownerFactorId > 0 && (int) ($employee['factor_user_id'] ?? 0) === $ownerFactorId) {
                continue;
            }
            $previousLogin = (int) ($payload['previous_can_login'] ?? 0) === 1 ? 1 : 0;
            $restoreLogin = false;
            if ($previousLogin === 1 && $checkFactor) {
                $restoreLogin = $this->factorLoginStillAllowed($brandId, $employee);
            }
            $plan[] = array(
                'audit_id' => (int) $audit['id'],
                'employee_id' => $employeeId,
                'previous_can_login' => $previousLogin,
                'restore_login' => $restoreLogin,
            );
        }
        return $plan;
    }

    /** @param array<string,mixed> $employee */
    private function factorLoginStillAllowed($brandId, array $employee): bool
    {
        $factorId = (int) ($employee['factor_user_id'] ?? 0);
        $branch = FactorBranchId::normalize($employee['branch_id'] ?? '');
        if ($factorId <= 0 || $branch === '' || empty($employee['factor_verified_at'])) {
            return false;
        }
        try {
            $decision = (new FactorApiV1Client())->authorize($factorId, $brandId, $branch, 'hrms');
            return !empty($decision['allowed']);
        } catch (\Throwable $e) {
            log_message('error', 'Department restore skipped HRMS login because Factor entitlement could not be confirmed for employee ' . (int) ($employee['id'] ?? 0));
            return false;
        }
    }

    /** @return array<int,int> */
    private function deactivatedEmployeeIds($brandId, int $departmentId): array
    {
        $rows = $this->fetchAll(
            "SELECT DISTINCT a.record_id
             FROM hrms_audit_logs a
             INNER JOIN hrms_users u ON u.id = a.record_id AND u.brand_id = a.brand_id
             WHERE a.brand_id = ? AND a.action_key = 'department.employee.deactivated'
               AND u.department_id = ? AND u.status = 'inactive'
               AND CAST(JSON_UNQUOTE(JSON_EXTRACT(a.new_data, '$.department_id')) AS UNSIGNED) = ?
               AND (JSON_EXTRACT(a.new_data, '$.restored_at') IS NULL
                    OR JSON_TYPE(JSON_EXTRACT(a.new_data, '$.restored_at')) = 'NULL')",
            array($brandId, $departmentId, $departmentId)
        );
        $ids = array();
        foreach ($rows as $row) {
            $id = (int) ($row['record_id'] ?? 0);
            if ($id > 0) {
                $ids[] = $id;
            }
        }
        return $ids;
    }

    private function markRestored(int $auditId, $brandId, int $actorId): void
    {
        $this->executeStatement(
            "UPDATE hrms_audit_logs
             SET new_data = JSON_SET(COALESCE(new_data, JSON_OBJECT()), '$.restored_at', ?, '$.restored_by', ?)
             WHERE id = ? AND brand_id = ? AND action_key = 'department.employee.deactivated'",
            array(date('Y-m-d H:i:s'), $actorId, $auditId, $brandId)
        );
    }

    /** @param array<int,int> $employeeIds @return array<string,mixed> */
    private function syncAttendance($brandId, array $employeeIds): array
    {
        $employeeIds = array_values(array_unique(array_map('intval', $employeeIds)));
        $sync = array(
            'attempted' => count($employeeIds),
            'synced' => 0,
            'failed' => 0,
            'complete' => true,
            'errors' => array(),
        );
        if (!$employeeIds) {
            return $sync;
        }
        if (!Attendance_Database::enabled()) {
            $sync['complete'] = false;
            $sync['failed'] = count($employeeIds);
            $sync['errors'][] = array('employee_id' => 0, 'message' => 'Attendance database is not configured.');
            return $sync;
        }
        $registry = new AttendanceEmployeeRegistry();
        foreach ($employeeIds as $employeeId) {
            $done = false;
            $last = 'Attendance synchronization failed.';
            for ($try = 0; $try < 3; $try++) {
                try {
                    $registry->register($brandId, $employeeId);
                    $done = true;
                    break;
                } catch (\Throwable $e) {
                    $last = $e->getMessage();
                }
            }
            if ($done) {
                $sync['synced']++;
                continue;
            }
            $sync['failed']++;
            $sync['complete'] = false;
            if (count($sync['errors']) < 20) {
                $sync['errors'][] = array('employee_id' => $employeeId, 'message' => $last);
            }
        }
        return $sync;
    }

    /** @return array<string,mixed> */
    private function emptySync(): array
    {
        return array('attempted' => 0, 'synced' => 0, 'failed' => 0, 'complete' => true, 'errors' => array());
    }

    /** @param array<string,mixed> $sync */
    private function syncSentence(array $sync): string
    {
        if (!empty($sync['complete'])) {
            return $sync['attempted'] > 0 ? 'Attendance synchronization completed.' : '';
        }
        return 'Attendance synchronization is incomplete for ' . (int) ($sync['failed'] ?? 0) . ' employee' . ((int) ($sync['failed'] ?? 0) === 1 ? '' : 's') . '. Repeat this action to retry. This was not a completed synchronization.';
    }

    /**
     * @param array<string,mixed> $sync
     * @param array<string,mixed> $preview
     * @return array<string,mixed>
     */
    private function result($departmentId, $status, $idempotent, $deactivated, $restored, $loginRestored, $loginHeld, array $sync, array $preview, $message): array
    {
        return array(
            'ok' => true,
            'department_id' => $departmentId,
            'status' => $status,
            'idempotent' => $idempotent,
            'employees_deactivated' => $deactivated,
            'employees_restored' => $restored,
            'login_restored' => $loginRestored,
            'login_held' => $loginHeld,
            'active_employees' => (int) ($preview['active_employees'] ?? 0),
            'preserved' => $preview['preserved'] ?? array(),
            'eligible_to_restore' => (int) ($preview['eligible_to_restore'] ?? 0),
            'attendance_sync' => $sync,
            'attendance_synchronized' => !empty($sync['complete']),
            'message' => trim($message),
        );
    }

    private function assertReason($reason): void
    {
        $length = strlen($reason);
        if ($length < 8 || $length > 250 || preg_match('/[\x00-\x1f\x7f]/', $reason)) {
            throw new \DomainException('Provide a reason between 8 and 250 characters.');
        }
    }

    private function acquireLock($brandId, int $departmentId): string
    {
        $name = 'hrms-dept-' . substr(hash('sha256', $brandId . '|' . $departmentId), 0, 40);
        $row = $this->fetchOne('SELECT GET_LOCK(?, 8) AS locked', array($name));
        if ((int) ($row['locked'] ?? 0) !== 1) {
            throw new \RuntimeException('This department is already being updated. Retry in a moment.');
        }
        return $name;
    }

    private function releaseLock($name): void
    {
        if ($name !== '') {
            $this->fetchOne('SELECT RELEASE_LOCK(?) AS released', array($name));
        }
    }
}
