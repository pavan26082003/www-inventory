<?php

namespace App\Services\Factor;

use App\Models\Factor\FactorMembershipModel;

/** PHP 7.4.33 compatible. */
class FactorMembershipVerificationService
{
    /** @var FactorMembershipModel */
    protected $membership;

    public function __construct(FactorMembershipModel $membership = null)
    {
        $this->membership = $membership ?: new FactorMembershipModel();
    }

    public function listForUser($userId)
    {
        return $this->membership->listActiveForUser((int) $userId);
    }

    public function check($userId, $brandId, $branchId = '')
    {
        return $this->membership->check((int) $userId, $brandId, $branchId);
    }

    public function brandStatus($brandId)
    {
        return $this->membership->getBrandStatus($brandId);
    }

    public function isBrandActive($brandId)
    {
        $brand = $this->brandStatus($brandId);
        if (empty($brand['id'])) {
            return false;
        }
        return strtolower((string) ($brand['status'] ?? '')) === 'active';
    }
}
