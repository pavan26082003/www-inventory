<?php

namespace App\Services\HRMS\Employees;

use App\Models\HRMS\HRMSBaseModel;
use App\Services\HRMS\Authorization\CanonicalBrandId;
use App\Services\HRMS\Authorization\ErpFactorIdentityVerifier;
use App\Services\HRMS\Authorization\FactorApiV1Client;
use App\Services\HRMS\Authorization\FactorBranchId;
use App\Services\HRMS\FactorOrganizationKey;

/**
 * Resolves Add Employee / directory brand+branch authority from the verified
 * Factor session. Company is always automatic. Branch selection follows
 * Factor ownership or a company-wide HRMS role that can create employees.
 * PHP 7.4 compatible. Does not write Factor data.
 */
class EmployeeAssignmentScopeService extends HRMSBaseModel
{
    /**
     * @param mixed $brandId
     * @param mixed $sessionBranchId
     * @return array<string,mixed>
     */
    public function resolve($brandId, int $actorHrmsUserId, $sessionBranchId = '')
    {
        $brandKey = CanonicalBrandId::grantBrandKey($brandId);
        $sessionBranchId = FactorBranchId::normalize($sessionBranchId);
        $empty = array(
            'ok' => false,
            'role' => 'none',
            'is_company_owner' => false,
            'can_select_branch' => false,
            'can_select_additional_branches' => false,
            'brand_id' => $brandKey,
            'default_branch_id' => '',
            'locked_branch_id' => '',
            'authorized_branch_ids' => array(),
            'message' => 'A verified company administrator is required.',
        );
        if ($brandKey === '' || $actorHrmsUserId <= 0) {
            return $empty;
        }

        $actor = $this->fetchOne(
            "SELECT id, factor_user_id, user_type, branch_id
             FROM hrms_users
             WHERE id=? AND brand_id=? AND status='active' LIMIT 1",
            array($actorHrmsUserId, $brandKey)
        );
        $actorFactorId = (int) ($actor['factor_user_id'] ?? 0);
        if ($actorFactorId <= 0) {
            $empty['message'] = 'The administrator must have a verified Factor identity.';
            return $empty;
        }
        $proof = (new ErpFactorIdentityVerifier())->verify($actorFactorId);
        if (empty($proof['verified'])) {
            $empty['message'] = 'The administrator Factor identity could not be verified.';
            return $empty;
        }

        // Factor Owner may choose any Factor-authorized company branch.
        // Everyone else is gated by the HRMS permission matrix, not a role name.
        $isOwner = (new FactorApiV1Client())->isBrandOwner($actorFactorId, $brandKey);
        $localAdmin = (new EmployeeBranchAuthorizationService())
            ->isLocalHrmsAdministrator($actorHrmsUserId, $brandKey, $actor);
        $actorBranch = FactorBranchId::normalize($actor['branch_id'] ?? '');
        $permissions = (new \App\Models\HRMS\HRMSBaseModel())->getHrmsUserPermissions(
            $actorHrmsUserId,
            $brandKey,
            $actorBranch
        );
        $permissions = $this->applyCreateOverrides($brandKey, $actorHrmsUserId, $permissions);
        $canCreateEmployees = EmployeePermissionResolver::can($permissions, 'directory.create');
        $hasPrimaryBranch = $actorBranch !== '';
        if (!$isOwner && !$localAdmin && !$canCreateEmployees && !$hasPrimaryBranch) {
            $empty['message'] = 'Your HRMS role does not include permission to create employees.';
            return $empty;
        }

        $api = new FactorApiV1Client();
        $listed = $api->branches($actorFactorId, $brandKey);
        if (empty($listed['ok'])) {
            $empty['message'] = 'Factor could not confirm the administrator branch scope.';
            return $empty;
        }
        $listedBranchIds = array();
        foreach ((array) ($listed['branches'] ?? array()) as $row) {
            $id = FactorBranchId::normalize($row['id'] ?? '');
            if ($id !== '') {
                $listedBranchIds[$id] = true;
            }
        }

        $companyWide = !$isOwner && $canCreateEmployees && $this->primaryRoleIsCompanyWide($brandKey, $actorHrmsUserId);
        $mayAssignAdditional = $isOwner || $localAdmin;
        if (!$isOwner && !$companyWide) {
            // One branch stays locked. An HR user or manager with extra branches
            // works in the primary branch plus each additional branch an admin assigned.
            $managed = $this->managedBranchIds($brandKey, $actorHrmsUserId, $actorBranch, $listedBranchIds);
            $primary = FactorBranchId::normalize($actorBranch);
            $decision = $api->authorize($actorFactorId, $brandKey, $primary, 'hrms');
            $authorized = array();
            if ($primary !== '' && !empty($decision['allowed']) && isset($listedBranchIds[$primary])) {
                $authorized[$primary] = true;
            }
            foreach ($managed as $branchId) {
                if ($branchId !== $primary) {
                    $authorized[$branchId] = true;
                }
            }
            $authorizedIds = array_keys($authorized);
            if (!$authorizedIds) {
                $empty['message'] = 'Your HRMS-assigned branch is not authorized by Factor.';
                return $empty;
            }
            $defaultBranch = ($actorBranch !== '' && isset($authorized[$actorBranch]))
                ? $actorBranch : $authorizedIds[0];
            $single = count($authorizedIds) === 1;
            return array(
                'ok' => true,
                'role' => $single ? 'branch_hr' : 'multi_branch',
                'is_company_owner' => false,
                'can_select_branch' => !$single,
                'can_select_additional_branches' => $mayAssignAdditional,
                'brand_id' => $brandKey,
                'default_branch_id' => $defaultBranch,
                'locked_branch_id' => $single ? $authorizedIds[0] : '',
                'authorized_branch_ids' => $authorizedIds,
                'message' => $single
                    ? 'HRMS-assigned branch is enforced by the server.'
                    : 'Assigned branches are enforced by the server.',
            );
        }

        $authorized = array();
        foreach (array_keys($listedBranchIds) as $branchId) {
            // Current ownership alone does not override an inactive HRMS grant
            // or a branch-specific Factor module restriction.
            $decision = $api->authorize($actorFactorId, $brandKey, $branchId, 'hrms');
            if (!empty($decision['allowed'])) {
                $authorized[$branchId] = true;
            }
        }
        $authorizedIds = array_keys($authorized);
        if (!$authorizedIds) {
            $empty['message'] = 'No authorized Factor branch is available for employee assignment.';
            return $empty;
        }
        $defaultBranch = $sessionBranchId;
        if ($defaultBranch === '' || !isset($authorized[$defaultBranch])) {
            $defaultBranch = ($actorBranch !== '' && isset($authorized[$actorBranch]))
                ? $actorBranch : $authorizedIds[0];
        }
        return array(
            'ok' => true,
            'role' => $isOwner ? 'company_owner' : 'company_hr',
            'is_company_owner' => $isOwner,
            'can_select_branch' => true,
            'can_select_additional_branches' => $mayAssignAdditional,
            'brand_id' => $brandKey,
            'default_branch_id' => $defaultBranch,
            'locked_branch_id' => '',
            'authorized_branch_ids' => $authorizedIds,
            'message' => $isOwner
                ? 'Company owner may select a Factor-authorized branch.'
                : 'Company-wide HRMS access may select a Factor-authorized branch.',
        );
    }

    /**
     * Whether this actor may open one employee. A failed scope lookup denies
     * access. Company-wide access is only the current owner or an explicit
     * company-wide HR assignment. An empty target branch is not company-wide.
     *
     * @param mixed $brandId
     * @param mixed $sessionBranchId
     * @param mixed $targetBranchId
     */
    public function actorMayOpenEmployee($brandId, int $actorHrmsUserId, $sessionBranchId, $targetBranchId): bool
    {
        $assignment = $this->resolve($brandId, $actorHrmsUserId, $sessionBranchId);
        if (empty($assignment['ok'])) {
            return false;
        }
        if (!empty($assignment['is_company_owner']) || ($assignment['role'] ?? '') === 'company_hr') {
            return true;
        }
        $targetBranch = FactorBranchId::normalize($targetBranchId);
        if ($targetBranch === '') {
            return false;
        }
        foreach ((array) ($assignment['authorized_branch_ids'] ?? array()) as $id) {
            if (FactorBranchId::normalize($id) === $targetBranch) {
                return true;
            }
        }
        return false;
    }

    /**
     * Explicit user overrides win over the primary role for employee creation.
     *
     * @param array $permissions
     * @return array
     */
    private function applyCreateOverrides($brandKey, int $actorHrmsUserId, array $permissions): array
    {
        $rows = $this->fetchAll(
            "SELECT p.permission_key, upo.allowed
             FROM hrms_user_permission_overrides upo
             INNER JOIN hrms_permissions p ON p.id = upo.permission_id
             WHERE upo.brand_id=? AND upo.user_id=? AND p.status='active'
               AND p.permission_key IN ('users.create','users.manage')
             ORDER BY upo.id ASC",
            array($brandKey, $actorHrmsUserId)
        );
        $set = array();
        foreach ($permissions as $key) {
            $key = (string) $key;
            if ($key !== '') {
                $set[$key] = true;
            }
        }
        foreach ($rows as $row) {
            $key = (string) ($row['permission_key'] ?? '');
            if ($key === '') {
                continue;
            }
            if ((int) ($row['allowed'] ?? 0) === 1) {
                $set[$key] = true;
            } else {
                unset($set[$key]);
            }
        }
        return array_keys($set);
    }

    /**
     * Primary branch, plus additional branches only for an HR user or manager.
     *
     * @param array<string,bool> $listedBranchIds
     * @return list<string>
     */
    private function managedBranchIds($brandKey, int $actorHrmsUserId, $actorBranch, array $listedBranchIds): array
    {
        $ids = array();
        $primary = FactorBranchId::normalize($actorBranch);
        if ($primary !== '' && isset($listedBranchIds[$primary])) {
            $ids[$primary] = $primary;
        }
        $role = $this->primaryRoleKey($brandKey, $actorHrmsUserId);
        if ($role === 'hr' || $role === 'manager') {
            $brands = new \App\Services\HRMS\Authorization\FactorApiV1Client();
            foreach ($this->employeeAssignedBranchIds($brandKey, $actorHrmsUserId) as $branchId) {
                if ($branchId === $primary) {
                    continue;
                }
                $status = $brands->branchStatus($brandKey, $branchId);
                if (!empty($status['active'])) {
                    $ids[$branchId] = $branchId;
                }
            }
        }
        return array_values($ids);
    }

    private function primaryRoleKey($brandKey, int $actorHrmsUserId): string
    {
        $row = $this->fetchOne(
            "SELECT r.role_key
             FROM hrms_user_roles ur
             INNER JOIN hrms_roles r ON r.id = ur.role_id
             WHERE ur.brand_id=? AND ur.user_id=? AND ur.status='active' AND ur.is_primary=1
             ORDER BY " . \App\Models\HRMS\HRMSBaseModel::effectivePrimaryRankSql('r.role_key') . ", ur.id DESC LIMIT 1",
            array($brandKey, $actorHrmsUserId)
        );
        return strtolower(trim((string) ($row['role_key'] ?? '')));
    }

    private function primaryRoleIsCompanyWide($brandKey, int $actorHrmsUserId): bool
    {
        $row = $this->fetchOne(
            "SELECT ur.branch_id
             FROM hrms_user_roles ur
             INNER JOIN hrms_roles r ON r.id = ur.role_id
             WHERE ur.brand_id=? AND ur.user_id=? AND ur.status='active' AND ur.is_primary=1
             ORDER BY " . \App\Models\HRMS\HRMSBaseModel::effectivePrimaryRankSql('r.role_key') . ", ur.id DESC LIMIT 1",
            array($brandKey, $actorHrmsUserId)
        );
        if (!$row) {
            return false;
        }
        $raw = trim((string) ($row['branch_id'] ?? ''));
        return $raw === '' || strcasecmp($raw, 'All branches') === 0;
    }

    /**
     * Normalize create/update payload branch fields against the actor scope.
     * Strips client brand_id and rejects unauthorized branches.
     *
     * @param array $data
     * @param array $scope
     * @return array
     */
    public function applyToPayload(array $data, array $scope): array
    {
        unset($data['brand_id'], $data['hrms_brand_id'], $data['company_id']);
        if (empty($scope['ok'])) {
            throw new \DomainException((string) ($scope['message'] ?? 'Employee branch assignment is not authorized.'), 403);
        }

        $authorized = array();
        foreach ((array) ($scope['authorized_branch_ids'] ?? array()) as $id) {
            $normalized = FactorBranchId::normalize($id);
            if ($normalized !== '') {
                $authorized[$normalized] = true;
            }
        }
        if (!$authorized) {
            throw new \DomainException('No authorized branch is available for this administrator.', 403);
        }

        if (empty($scope['can_select_branch'])) {
            $locked = FactorBranchId::normalize($scope['locked_branch_id'] ?? ($scope['default_branch_id'] ?? ''));
            if ($locked === '' || empty($authorized[$locked])) {
                throw new \DomainException('Assigned branch is unavailable for this administrator.', 403);
            }
            $data['branch_id'] = $locked;
            $data['additional_branch_ids'] = array();
            return $data;
        }

        $posted = FactorBranchId::normalize($data['branch_id'] ?? '');
        if ($posted === '') {
            $posted = FactorBranchId::normalize($scope['default_branch_id'] ?? '');
        }
        if ($posted === '' || empty($authorized[$posted])) {
            throw new \DomainException('Select a branch authorized for this company.', 403);
        }
        $data['branch_id'] = $posted;

        if (empty($scope['can_select_additional_branches'])) {
            $data['additional_branch_ids'] = array();
            return $data;
        }

        $extra = array();
        foreach ((array) ($data['additional_branch_ids'] ?? array()) as $raw) {
            $id = FactorBranchId::normalize($raw);
            if ($id === '' || $id === $posted || empty($authorized[$id])) {
                continue;
            }
            $extra[$id] = $id;
        }
        $data['additional_branch_ids'] = array_values($extra);
        return $data;
    }

    /**
     * Whether an employee record intersects the actor's authorized branches
     * (primary or additional assignments).
     *
     * @param array $employee keys: branch_id, assigned_branch_ids|additional_branch_ids
     * @param array $scope
     */
    public function employeeVisibleInScope(array $employee, array $scope): bool
    {
        if (empty($scope['ok'])) {
            return false;
        }
        if (!empty($scope['is_company_owner'])) {
            // Owner still limited to authorized company branches.
        }
        $allowed = array();
        foreach ((array) ($scope['authorized_branch_ids'] ?? array()) as $id) {
            $normalized = FactorBranchId::normalize($id);
            if ($normalized !== '') {
                $allowed[$normalized] = true;
            }
        }
        if (!$allowed) {
            return false;
        }

        $primary = FactorBranchId::normalize($employee['branch_id'] ?? ($employee['factor_branch_id'] ?? ''));
        return $primary !== '' && isset($allowed[$primary]);
    }

    /**
     * Load assigned branch ids for one employee (primary + additional).
     *
     * @return list<string>
     */
    public function employeeAssignedBranchIds($brandId, int $employeeId): array
    {
        $brandKey = FactorOrganizationKey::id($brandId);
        if ($brandKey === '' || $employeeId <= 0) {
            return array();
        }
        $row = $this->fetchOne(
            "SELECT branch_id FROM hrms_users WHERE id=? AND brand_id=? AND user_type='employee' LIMIT 1",
            array($employeeId, $brandKey)
        );
        $ids = array();
        $primary = FactorBranchId::normalize($row['branch_id'] ?? '');
        if ($primary !== '') {
            $ids[$primary] = $primary;
        }
        $exists = $this->fetchOne(
            "SELECT COUNT(*) AS c FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_employee_branch_assignments' LIMIT 1"
        );
        if ((int) ($exists['c'] ?? 0) === 1) {
            $rows = $this->fetchAll(
                "SELECT branch_id FROM hrms_employee_branch_assignments
                 WHERE brand_id=? AND employee_user_id=? AND status='active'",
                array($brandKey, $employeeId)
            );
            foreach ($rows as $assignment) {
                $id = FactorBranchId::normalize($assignment['branch_id'] ?? '');
                if ($id !== '') {
                    $ids[$id] = $id;
                }
            }
        }
        return array_values($ids);
    }
}
