<?php

namespace App\Services\CustomerSupport;

/**
 * Customer portal roles are separate from ticket visibility scope.
 * COMPANY_OWNER is derived from factor_db2.brands.user_id and is never stored.
 * PHP 7.4.33 compatible. factor_db2 is read only.
 */
class CustomerPortalRoleService
{
    /**
     * @param mixed $role
     * @return string CUSTOMER|COMPANY_ADMIN
     */
    public function normalizeAssignedRole($role)
    {
        $role = strtoupper(trim((string) $role));
        if ($role === 'COMPANY_OWNER') {
            return '';
        }

        return $role === 'COMPANY_ADMIN' ? 'COMPANY_ADMIN' : 'CUSTOMER';
    }

    /**
     * @param mixed $role
     * @return string
     */
    public function roleLabel($role)
    {
        $role = strtoupper(trim((string) $role));
        if ($role === 'COMPANY_OWNER') {
            return 'Company Owner';
        }
        if ($role === 'COMPANY_ADMIN') {
            return 'Company Admin';
        }

        return 'Customer';
    }

    /**
     * @param mixed $scope
     * @return string
     */
    public function scopeLabel($scope)
    {
        $scope = strtoupper(trim((string) $scope));
        if ($scope === 'COMPANY') {
            return 'Company-wide access';
        }
        if ($scope === 'BRANCH') {
            return 'Branch access';
        }

        return 'Own tickets';
    }

    /**
     * Safe branch-access summary for profile UI. Names are optional;
     * invents nothing when branch data is unavailable.
     *
     * @param mixed $effectiveScope
     * @param array $branchNames customer branch display names only
     * @return string
     */
    public function branchAccessSummary($effectiveScope, array $branchNames = array())
    {
        $scope = strtoupper(trim((string) $effectiveScope));
        if ($scope === 'COMPANY') {
            return 'All company branches';
        }
        if ($scope === 'OWN') {
            return 'Own tickets only';
        }

        $names = array();
        foreach ($branchNames as $name) {
            $name = trim((string) $name);
            if ($name !== '') {
                $names[] = $name;
            }
        }
        $names = array_values(array_unique($names));
        $count = count($names);
        if ($count === 0) {
            return 'Branch access';
        }
        if ($count <= 3) {
            return implode(', ', $names);
        }

        return $count . ' branches';
    }

    /**
     * @param int $factorBrandId
     * @return int
     */
    public function brandOwnerUserId($factorBrandId)
    {
        $factorBrandId = (int) $factorBrandId;
        if ($factorBrandId <= 0) {
            return 0;
        }

        try {
            $row = \Config\Database::connect()->query(
                'SELECT user_id FROM brands WHERE id = ? LIMIT 1',
                array($factorBrandId)
            )->getRowArray();
        } catch (\Throwable $e) {
            return 0;
        }

        return ($row && isset($row['user_id'])) ? (int) $row['user_id'] : 0;
    }

    /**
     * @param mixed $factorUserId
     * @param int $factorBrandId
     * @param mixed $assignedRole
     * @return string
     */
    public function effectiveRole($factorUserId, $factorBrandId, $assignedRole)
    {
        $ownerId = $this->brandOwnerUserId($factorBrandId);
        if ($ownerId > 0 && (int) $factorUserId === $ownerId) {
            return 'COMPANY_OWNER';
        }
        if (strtoupper(trim((string) $assignedRole)) === 'COMPANY_ADMIN') {
            return 'COMPANY_ADMIN';
        }

        return 'CUSTOMER';
    }

    /**
     * @param mixed $storedScope
     * @param string $effectiveRole
     * @param bool $sharedTicketsEnabled
     * @return string
     */
    public function effectiveVisibility($storedScope, $effectiveRole, $sharedTicketsEnabled)
    {
        if ($effectiveRole === 'COMPANY_OWNER') {
            return 'COMPANY';
        }

        return (new CustomerPortalAccessService())->getEffectiveVisibilityScope(
            $storedScope,
            $sharedTicketsEnabled
        );
    }

    /**
     * @param string $actorRole
     * @param string $targetRole
     * @param string $action
     * @param bool $sameCompany
     * @param bool $actorIsTarget
     * @return array
     */
    public function decide($actorRole, $targetRole, $action, $sameCompany, $actorIsTarget)
    {
        $actorRole = strtoupper(trim((string) $actorRole));
        $targetRole = strtoupper(trim((string) $targetRole));
        $action = strtolower(trim((string) $action));
        if (!$sameCompany) {
            return $this->deny('Portal users from another company cannot be managed.');
        }
        if (!in_array($actorRole, array('COMPANY_ADMIN', 'COMPANY_OWNER'), true)) {
            return $this->deny('Company Users is not available for this account.');
        }
        if ($targetRole === 'COMPANY_OWNER') {
            return $this->deny('The company owner is managed in E-Factor and cannot be changed here.');
        }
        if ($action === 'view_users') {
            return $this->allow();
        }

        $adminActions = array('set_scope', 'set_branches', 'activate', 'deactivate');
        if ($actorRole === 'COMPANY_ADMIN') {
            if (in_array($action, array('promote_admin', 'demote_admin'), true)) {
                return $this->deny('A company admin cannot change company admin roles.');
            }
            if ($targetRole !== 'CUSTOMER' || !in_array($action, $adminActions, true)) {
                return $this->deny('A company admin can only manage customer access.');
            }
            return $this->allow();
        }

        if ($action === 'promote_admin' && $targetRole === 'CUSTOMER') {
            return $this->allow();
        }
        if ($action === 'demote_admin' && $targetRole === 'COMPANY_ADMIN') {
            return $this->allow();
        }
        if (in_array($action, $adminActions, true) && in_array($targetRole, array('CUSTOMER', 'COMPANY_ADMIN'), true)) {
            if ($actorIsTarget && $action === 'deactivate') {
                return $this->deny('You cannot deactivate your own company-owner access.');
            }
            return $this->allow();
        }

        return $this->deny('This company-user change is not allowed.');
    }

    /**
     * @return array
     */
    protected function allow()
    {
        return array('ok' => true, 'message' => '');
    }

    /**
     * @param string $message
     * @return array
     */
    protected function deny($message)
    {
        return array('ok' => false, 'message' => $message);
    }
}
