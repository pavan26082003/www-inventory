<?php

namespace App\Services\HRMS\Administration;

/**
 * ERP branch import has been retired.
 * HRMS keeps its own operational locations. Factor owns company branches.
 * PHP 7.4 compatible.
 */
final class ErpCompanyBranchSyncService
{
    public function ensureDefaultBranch($erpBrandId, $hrmsBrandId): array
    {
        return array(
            'settled' => true,
            'ready' => true,
            'reason' => 'factor_owned',
            'erp_brand_id' => $erpBrandId,
            'hrms_brand_id' => $hrmsBrandId,
            'added' => 0,
            'linked' => 0,
            'existing' => 0,
            'skipped' => array(),
        );
    }

    public function synchronizeActiveBranches($erpBrandId, $hrmsBrandId): array
    {
        throw new \RuntimeException('Branches are managed in Factor Control Center.');
    }

    public function sync($erpBrandId, $hrmsBrandId): array
    {
        throw new \RuntimeException('Branches are managed in Factor Control Center.');
    }

    public function synchronizeErpBranch($erpBrandId, $hrmsBrandId, int $erpBranchId): array
    {
        throw new \RuntimeException('Branches are managed in Factor Control Center.');
    }

    public function listBranches($erpBrandId, $hrmsBrandId): array
    {
        return array('branches' => array());
    }
}
