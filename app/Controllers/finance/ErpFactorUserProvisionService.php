<?php

namespace App\Services\Erp;

/**
 * Loaded by FinanceEmployeeDirectoryController when app/Services/Erp is missing.
 * PHP 7.4.33 compatible.
 */
class ErpFactorUserProvisionService
{
    public function syncFactorUser($brandId, array $factorUser, array $data = array(), $actorUserId = 0)
    {
        $svc = new \App\Services\finance\FinanceErpUserProvisionService();
        return $svc->syncFactorUser($brandId, $factorUser, $data, $actorUserId);
    }

    public function normalizeAccessLevel($level)
    {
        $svc = new \App\Services\finance\FinanceErpUserProvisionService();
        return $svc->normalizeAccessLevel((string) $level);
    }

    public function normalizeModules($modules)
    {
        $svc = new \App\Services\finance\FinanceErpUserProvisionService();
        return $svc->normalizeModules($modules);
    }
}
