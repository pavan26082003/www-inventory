<?php

namespace App\Services\CustomerSupport;

use App\Services\Factor\FactorBrandMembershipService;

/**
 * Read-only Customer Support boundary over central factor brand membership.
 *
 * Customer Support may ask which factor users belong to a customer factor
 * brand. It must not grant, revoke, or otherwise write
 * factor_db2.factor_user_brand_members.
 *
 * PHP 7.4.33 compatible.
 */
class FactorBrandMembershipResolver
{
    /** @var FactorBrandMembershipService */
    protected $membership;

    /**
     * @param FactorBrandMembershipService|null $membership
     */
    public function __construct(FactorBrandMembershipService $membership = null)
    {
        $this->membership = $membership ? $membership : new FactorBrandMembershipService();
    }

    /**
     * @param int $factorUserId
     * @return array
     */
    public function getBrandsForUser($factorUserId)
    {
        return $this->membership->getBrandsForUser($factorUserId);
    }

    /**
     * @param int $factorBrandId
     * @return array
     */
    public function getUsersForBrand($factorBrandId)
    {
        return $this->membership->getUsersForBrand($factorBrandId);
    }

    /**
     * @param int $factorUserId
     * @param int $factorBrandId
     * @return bool
     */
    public function isUserAuthorizedForBrand($factorUserId, $factorBrandId)
    {
        return $this->membership->isUserAuthorizedForBrand($factorUserId, $factorBrandId);
    }
}
