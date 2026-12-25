<?php

namespace App\Services\HRMS\Authorization;

use App\Services\HRMS\Authorization\FactorOrganizationReader;

/**
 * Shared ERP entry for Factor companies and branches.
 * Control Center and ERP are the same application, so this calls the
 * Control Center reader directly. It does not HTTP-call this ERP host.
 * There is no cross-request cache.
 * PHP 7.4 compatible.
 */
class ErpOrganizationService
{
    /** @var FactorOrganizationReader */
    private $reader;

    public function __construct(FactorOrganizationReader $reader = null)
    {
        $this->reader = $reader ?: new FactorOrganizationReader();
    }

    public function listCompanies($factorUserId)
    {
        return $this->reader->listCompanies($factorUserId);
    }

    public function getCompany($factorUserId, $companyId)
    {
        return $this->reader->getCompany($factorUserId, $companyId);
    }

    public function listBranches($factorUserId, $companyId)
    {
        return $this->reader->listBranches($factorUserId, $companyId);
    }

    public function getBranch($factorUserId, $branchId)
    {
        return $this->reader->getBranch($factorUserId, $branchId);
    }

    public function branchBelongsToCompany($factorUserId, $companyId, $branchId)
    {
        return $this->reader->branchBelongsToCompany($factorUserId, $companyId, $branchId);
    }
}
