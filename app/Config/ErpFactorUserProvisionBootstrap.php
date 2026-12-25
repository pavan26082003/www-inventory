<?php

namespace App\Services\Erp;

/**
 * Stub so older Employee Directory code can pass class_exists()
 * when app/Services/Erp/ is missing on the live server.
 * PHP 7.4.33 compatible.
 */
class ErpFactorUserProvisionService
{
    public function syncFactorUser(int $brandId, array $factorUser, array $data = array(), int $actorUserId = 0): array
    {
        $svc = new \App\Services\finance\FinanceErpUserProvisionService();
        return $svc->syncFactorUser($brandId, $factorUser, $data, $actorUserId);
    }

    public function normalizeAccessLevel(string $level): string
    {
        $svc = new \App\Services\finance\FinanceErpUserProvisionService();
        return $svc->normalizeAccessLevel($level);
    }

    public function normalizeModules($modules): array
    {
        $svc = new \App\Services\finance\FinanceErpUserProvisionService();
        return $svc->normalizeModules($modules);
    }
}
