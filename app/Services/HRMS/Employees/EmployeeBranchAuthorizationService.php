<?php

namespace App\Services\HRMS\Employees;

use App\Models\HRMS\HRMSBaseModel;
use App\Services\HRMS\Authorization\CanonicalBrandId;
use App\Services\HRMS\Authorization\ErpFactorIdentityVerifier;
use App\Services\HRMS\Authorization\ErpOrganizationService;
use App\Services\HRMS\Authorization\FactorBranchId;
use App\Services\HRMS\Authorization\FactorApiV1Client;

/**
 * Enforce the acting HRMS administrator's Factor branch scope before modifying
 * employee assignments or digital access.
 *
 * Authority:
 * - Factor brand owner, or
 * - Verified HRMS local administrator (brand_admin/system with HRMS Factor auth)
 *   limited to authorized branches.
 *
 * Ordinary HRMS employees cannot manage other employees' access.
 * PHP 7.4 compatible. Never infer access from the browser's selected branch.
 */
class EmployeeBranchAuthorizationService extends HRMSBaseModel
{
    /** @param mixed $brandId @param array $branchIds */
    public function assertAllowed($brandId, int $actorHrmsUserId, array $branchIds): void
    {
        $brandKey = CanonicalBrandId::grantBrandKey($brandId);
        if ($brandKey === '' || $actorHrmsUserId <= 0) {
            throw new \DomainException('A verified company administrator is required.', 403);
        }
        $scope = (new EmployeeAssignmentScopeService())->resolve($brandKey, $actorHrmsUserId);
        if (empty($scope['ok'])) {
            throw new \DomainException((string) ($scope['message'] ?? 'Employee assignment scope is denied.'), 403);
        }
        $allowed = array_fill_keys((array) ($scope['authorized_branch_ids'] ?? array()), true);
        foreach ($branchIds as $rawBranchId) {
            $branchId = FactorBranchId::normalize($rawBranchId);
            if ($branchId === '' || !isset($allowed[$branchId])) {
                throw new \DomainException('Employee branch is outside your authorized HRMS scope.', 403);
            }
        }
    }

    /**
     * Validate a verified Factor administrator.
     *
     * @param bool $hrmsAdminLocal Trusted server-side proof of HRMS local admin role.
     */
    public function assertFactorActorAllowed($brandId, int $actorFactorId, array $branchIds, $hrmsAdminLocal = false): void
    {
        $brandKey = CanonicalBrandId::grantBrandKey($brandId);
        if ($brandKey === '' || $actorFactorId <= 0) {
            throw new \DomainException('A verified company administrator is required.', 403);
        }
        $proof = (new ErpFactorIdentityVerifier())->verify($actorFactorId);
        if (empty($proof['verified'])) {
            throw new \DomainException('The administrator must have a verified Factor identity.', 403);
        }
        $company = (new ErpOrganizationService())->getCompany($actorFactorId, $brandKey);
        if (empty($company['ok'])) {
            throw new \DomainException('Administrator Factor company membership is not active.', 403);
        }

        $isOwner = (new FactorApiV1Client())->isBrandOwner($actorFactorId, $brandKey);
        if ($isOwner) {
            foreach ($branchIds as $rawBranchId) {
                $this->assertBranchFactorAuthorized($actorFactorId, $brandKey, $rawBranchId);
            }
            return;
        }

        if (!$hrmsAdminLocal) {
            throw new \DomainException('Only a Factor brand owner or HRMS administrator may manage employee access.', 403);
        }

        // A local HR administrator is confined to their own assigned HRMS branch,
        // even when central Factor membership spans multiple branches.
        $actor = $this->fetchOne(
            "SELECT id, branch_id FROM hrms_users WHERE factor_user_id=? AND brand_id=? AND status='active' LIMIT 1",
            array($actorFactorId, $brandKey)
        );
        $actorBranch = FactorBranchId::normalize($actor['branch_id'] ?? '');
        if ($actorBranch === '' || (int) ($actor['id'] ?? 0) <= 0) {
            throw new \DomainException('HRMS administrator branch assignment is missing.', 403);
        }
        foreach ($branchIds as $rawBranchId) {
            $branchId = FactorBranchId::normalize($rawBranchId);
            if ($branchId === '' || $branchId !== $actorBranch) {
                throw new \DomainException('This HRMS administrator can manage only their assigned branch.', 403);
            }
            $this->assertBranchFactorAuthorized($actorFactorId, $brandKey, $branchId);
        }
    }

    /** Verify concrete branch via the canonical Factor V1 authorization contract. */
    private function assertBranchFactorAuthorized(int $actorFactorId, $brandKey, $rawBranchId): void
    {
        $branchId = FactorBranchId::normalize($rawBranchId);
        if ($branchId === '') {
            throw new \DomainException('A concrete Factor branch is required.', 403);
        }
        $api = new \App\Services\HRMS\Authorization\FactorApiV1Client();
        $decision = $api->authorize($actorFactorId, $brandKey, $branchId, 'hrms');
        if (empty($decision['allowed'])) {
            throw new \DomainException('Factor did not authorize HRMS access to this branch.', 403);
        }
    }

    /**
     * Trusted local HRMS administrator proof from hrms_users + hrms_user_roles.
     */
    public function isLocalHrmsAdministrator($actorHrmsUserId, $brandId, array $actorRow = null)
    {
        $brandKey = CanonicalBrandId::grantBrandKey($brandId);
        $actorHrmsUserId = (int) $actorHrmsUserId;
        if ($actorHrmsUserId <= 0 || $brandKey === '') {
            return false;
        }
        if ($actorRow === null) {
            $actorRow = $this->fetchOne(
                'SELECT user_type FROM hrms_users WHERE id=? AND brand_id=? AND status=\'active\' LIMIT 1',
                array($actorHrmsUserId, $brandKey)
            );
        }
        $userType = strtolower((string) ($actorRow['user_type'] ?? ''));
        if (in_array($userType, array('brand_admin', 'system', 'owner'), true)) {
            return true;
        }
        $role = $this->fetchOne(
            "SELECT r.role_key
             FROM hrms_user_roles ur
             INNER JOIN hrms_roles r ON r.id = ur.role_id
             WHERE ur.brand_id=? AND ur.user_id=? AND ur.status='active' AND ur.is_primary=1
               AND r.role_key IN ('admin','brand_admin','owner','super_admin','hr_manager','hrms_admin')
             LIMIT 1",
            array($brandKey, $actorHrmsUserId)
        );
        return !empty($role['role_key']);
    }
}
