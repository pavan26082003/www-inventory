<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\CustomerPortalBranchAccessModel;

/**
 * Customer-side portal authorization helper.
 *
 * Support branch (cs_tickets.branch_id) stays on BrandContext.
 * Customer branch (cs_tickets.customer_branch_id) is validated against the
 * customer factor brand, never BrandContext.
 *
 * portal.company_tickets is a shared-visibility switch only. It does not
 * rewrite the stored OWN / BRANCH / COMPANY identity, and it does not block
 * storing a customer branch on the raiser's own ticket.
 *
 * PHP 7.4.33 compatible. Does not query factor_db2 directly.
 */
class CustomerPortalAccessService
{
    /** @var CustomerPortalBranchAccessModel */
    protected $branchAccess;

    /** @var CustomerBranchResolver */
    protected $customerBranches;

    /**
     * @param CustomerPortalBranchAccessModel|null $branchAccess
     * @param CustomerBranchResolver|null $customerBranches
     */
    public function __construct(
        CustomerPortalBranchAccessModel $branchAccess = null,
        CustomerBranchResolver $customerBranches = null
    ) {
        $this->branchAccess = $branchAccess
            ? $branchAccess
            : new CustomerPortalBranchAccessModel();
        $this->customerBranches = $customerBranches
            ? $customerBranches
            : new CustomerBranchResolver();
    }

    /**
     * @param mixed $scope
     * @return string OWN|BRANCH|COMPANY
     */
    public function normalizeScope($scope)
    {
        $scope = strtoupper(trim((string) $scope));

        return in_array($scope, array('OWN', 'BRANCH', 'COMPANY'), true)
            ? $scope
            : 'OWN';
    }

    /**
     * Effective shared-ticket visibility. Does not change the stored scope.
     *
     * @param mixed $storedScope
     * @param bool $sharedTicketsEnabled portal.company_tickets
     * @return string
     */
    public function getEffectiveVisibilityScope($storedScope, $sharedTicketsEnabled)
    {
        $scope = $this->normalizeScope($storedScope);

        if ($scope === 'OWN') {
            return 'OWN';
        }

        if (!$sharedTicketsEnabled) {
            return 'OWN';
        }

        return $scope;
    }

    /**
     * Active mapping IDs only. No branch-master join.
     *
     * @param int $brandId support brand
     * @param int $portalIdentityId
     * @return array
     */
    public function getAllowedCustomerBranchIds($brandId, $portalIdentityId)
    {
        return $this->branchAccess->getActiveBranchIds(
            (int) $brandId,
            (int) $portalIdentityId
        );
    }

    /**
     * @param int $brandId
     * @param int $portalIdentityId
     * @param int $customerBranchId
     * @return bool
     */
    public function hasMappedBranchAccess($brandId, $portalIdentityId, $customerBranchId)
    {
        return $this->branchAccess->hasActiveBranchAccess(
            (int) $brandId,
            (int) $portalIdentityId,
            (int) $customerBranchId
        );
    }

    /**
     * Whether a customer branch may be stored on a new portal ticket.
     *
     * NULL / empty means no customer branch and is allowed.
     * supportBrandId scopes mapping rows only. Ownership uses customerFactorBrandId.
     *
     * @param mixed $storedScope
     * @param int $supportBrandId
     * @param int $portalIdentityId
     * @param int $customerFactorBrandId
     * @param mixed $customerBranchId
     * @return array{ok:bool,message:string,customer_branch_id:?int}
     */
    public function validateCustomerBranchForPortal(
        $storedScope,
        $supportBrandId,
        $portalIdentityId,
        $customerFactorBrandId,
        $customerBranchId
    ) {
        if ($customerBranchId === null || $customerBranchId === '' || (int) $customerBranchId <= 0) {
            return array(
                'ok' => true,
                'message' => 'No customer branch selected.',
                'customer_branch_id' => null
            );
        }

        $customerBranchId = (int) $customerBranchId;
        $customerFactorBrandId = (int) $customerFactorBrandId;

        if ($customerFactorBrandId <= 0) {
            return array(
                'ok' => false,
                'message' => 'A customer factor brand is required to select a customer branch.',
                'customer_branch_id' => null
            );
        }

        $master = $this->customerBranches->validateForNewTicket(
            $customerBranchId,
            $customerFactorBrandId
        );

        if (empty($master['ok'])) {
            return array(
                'ok' => false,
                'message' => isset($master['message'])
                    ? (string) $master['message']
                    : 'The selected customer branch is not valid.',
                'customer_branch_id' => null
            );
        }

        $scope = $this->normalizeScope($storedScope);

        if ($scope === 'COMPANY') {
            return array(
                'ok' => true,
                'message' => 'Customer branch belongs to the customer company brand.',
                'customer_branch_id' => $customerBranchId
            );
        }

        $selectableIds = $this->selectableMappedIds(
            (int) $supportBrandId,
            (int) $portalIdentityId,
            $customerFactorBrandId
        );

        if (!in_array($customerBranchId, $selectableIds, true)) {
            return array(
                'ok' => false,
                'message' => $scope === 'BRANCH'
                    ? 'This portal user is not authorized for that customer branch.'
                    : 'This customer branch is not assigned to the portal user.',
                'customer_branch_id' => null
            );
        }

        return array(
            'ok' => true,
            'message' => 'Customer branch is authorized for this portal user.',
            'customer_branch_id' => $customerBranchId
        );
    }

    /**
     * Branches a portal user may choose on a new ticket.
     *
     * OWN and BRANCH return mapped branches that still exist, are active,
     * and belong to the customer factor brand. COMPANY returns every active
     * branch of that factor brand. Bad historical mappings are omitted, not deleted.
     *
     * @param mixed $storedScope
     * @param int $supportBrandId
     * @param int $portalIdentityId
     * @param int $customerFactorBrandId
     * @return array
     */
    public function listSelectableCustomerBranches(
        $storedScope,
        $supportBrandId,
        $portalIdentityId,
        $customerFactorBrandId
    ) {
        $customerFactorBrandId = (int) $customerFactorBrandId;
        $scope = $this->normalizeScope($storedScope);

        if ($scope === 'COMPANY') {
            if ($customerFactorBrandId <= 0) {
                return array();
            }

            return $this->presentBranches(
                $this->customerBranches->findByCustomerBrandId($customerFactorBrandId)
            );
        }

        $ids = $this->selectableMappedIds(
            (int) $supportBrandId,
            (int) $portalIdentityId,
            $customerFactorBrandId
        );

        $rows = array();
        foreach ($ids as $branchId) {
            $branch = $this->customerBranches->findById($branchId);
            if ($branch) {
                $rows[] = $branch;
            }
        }

        return $this->presentBranches($rows);
    }

    /**
     * Mapping IDs that are still a valid active customer branch.
     *
     * @param int $supportBrandId
     * @param int $portalIdentityId
     * @param int $customerFactorBrandId
     * @return array
     */
    protected function selectableMappedIds($supportBrandId, $portalIdentityId, $customerFactorBrandId)
    {
        $mapped = $this->getAllowedCustomerBranchIds($supportBrandId, $portalIdentityId);
        $ids = array();

        foreach ($mapped as $branchId) {
            $branchId = (int) $branchId;
            if ($this->customerBranches->isValidForCustomerBrand($branchId, $customerFactorBrandId)) {
                $ids[] = $branchId;
            }
        }

        $ids = array_values(array_unique($ids));
        sort($ids, SORT_NUMERIC);

        return $ids;
    }

    /**
     * @param array $branches
     * @return array
     */
    protected function presentBranches(array $branches)
    {
        $out = array();
        $seen = array();

        foreach ($branches as $branch) {
            if (!is_array($branch) || empty($branch['id'])) {
                continue;
            }

            $id = (int) $branch['id'];
            if ($id <= 0 || isset($seen[$id])) {
                continue;
            }

            $seen[$id] = true;
            $out[] = array(
                'id' => $id,
                'support_brand_id' => isset($branch['workspace_id']) ? (int) $branch['workspace_id'] : 0,
                'branch_code' => isset($branch['branch_code']) ? (string) $branch['branch_code'] : '',
                'name' => isset($branch['name']) ? (string) $branch['name'] : '',
                'is_head_office' => !empty($branch['is_head_office']) ? 1 : 0
            );
        }

        return $out;
    }
}
