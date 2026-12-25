<?php

namespace App\Services\CustomerSupport;

/**
 * CustomerBranchResolver
 *
 * Customer-side branch checks against factor_db2.branches.
 *
 * Ownership is the CUSTOMER factor brand (cs_customer_companies.factor_brand_id
 * or portal identity factor_brand_id), never BrandContext / the support brand.
 *
 * Example:
 *   support brand 27, customer factor brand 79
 *   a customer branch must belong to 79.
 *
 * Delegates all reads to BranchResolver. No second factor_db2 connection.
 * No writes. PHP 7.4.33 compatible.
 */
class CustomerBranchResolver
{
    /** @var BranchResolver */
    protected $branches;

    /**
     * @param BranchResolver|null $branches
     */
    public function __construct(BranchResolver $branches = null)
    {
        $this->branches = $branches ? $branches : new BranchResolver();
    }

    /**
     * Historical/display lookup. Includes inactive branches that are not deleted.
     * Does not check which customer brand owns the branch.
     *
     * @param int $branchId
     * @return array|null
     */
    public function findById($branchId)
    {
        $branchId = (int) $branchId;
        if ($branchId <= 0) {
            return null;
        }

        return $this->branches->findById($branchId);
    }

    /**
     * Active customer branches for one customer factor brand.
     *
     * @param int $factorBrandId
     * @return array
     */
    public function findByCustomerBrandId($factorBrandId)
    {
        $factorBrandId = (int) $factorBrandId;
        if ($factorBrandId <= 0) {
            return array();
        }

        return $this->branches->findByBrandId($factorBrandId, true);
    }

    /**
     * @param int $branchId
     * @param int $factorBrandId
     * @return bool
     */
    public function belongsToCustomerBrand($branchId, $factorBrandId)
    {
        $branchId = (int) $branchId;
        $factorBrandId = (int) $factorBrandId;
        if ($branchId <= 0 || $factorBrandId <= 0) {
            return false;
        }

        return $this->branches->belongsToBrand($branchId, $factorBrandId);
    }

    /**
     * Exists, not deleted, owned by the customer factor brand, and active.
     *
     * @param int $branchId
     * @param int $factorBrandId
     * @return bool
     */
    public function isValidForCustomerBrand($branchId, $factorBrandId)
    {
        $branchId = (int) $branchId;
        $factorBrandId = (int) $factorBrandId;
        if ($branchId <= 0 || $factorBrandId <= 0) {
            return false;
        }

        return $this->branches->isValidForBrand($branchId, $factorBrandId);
    }

    /**
     * @param int $branchId
     * @return bool
     */
    public function isActive($branchId)
    {
        $branchId = (int) $branchId;
        if ($branchId <= 0) {
            return false;
        }

        return $this->branches->isActive($branchId);
    }

    /**
     * Gate for selecting a customer branch on a new ticket.
     *
     * Empty / non-positive branch IDs are not a valid selection.
     * Inactive or cross-brand branches are rejected.
     * Does not decide whether the ticket may omit a customer branch.
     *
     * @param int $branchId
     * @param int $factorBrandId customer factor brand, not the support brand
     * @return array{ok:bool,message:string,branch:?array}
     */
    public function validateForNewTicket($branchId, $factorBrandId)
    {
        $branchId = (int) $branchId;
        $factorBrandId = (int) $factorBrandId;

        if ($factorBrandId <= 0) {
            return array(
                'ok' => false,
                'message' => 'A customer factor brand is required to validate a customer branch.',
                'branch' => null
            );
        }

        if ($branchId <= 0) {
            return array(
                'ok' => false,
                'message' => 'A customer branch is required for this validation.',
                'branch' => null
            );
        }

        $branch = $this->findById($branchId);
        if (!$branch) {
            return array(
                'ok' => false,
                'message' => 'The selected customer branch does not exist.',
                'branch' => null
            );
        }

        if ((int) $branch['workspace_id'] !== $factorBrandId) {
            return array(
                'ok' => false,
                'message' => 'The selected customer branch does not belong to the customer company brand.',
                'branch' => null
            );
        }

        if (!$this->branches->isActive($branchId)) {
            return array(
                'ok' => false,
                'message' => 'The selected customer branch is not active.',
                'branch' => null
            );
        }

        return array(
            'ok' => true,
            'message' => 'Customer branch is valid for a new ticket.',
            'branch' => $branch
        );
    }
}
