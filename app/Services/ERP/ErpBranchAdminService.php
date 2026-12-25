<?php

namespace App\Services\ERP;

/**
 * ERP no longer creates or edits branch masters.
 * Factor Control Center owns branches.
 * PHP 7.4 compatible.
 */
final class ErpBranchAdminService
{
    public function create(int $erpUserId, int $erpBrandId, array $input): array
    {
        throw new \RuntimeException('Branches are managed in Factor Control Center.');
    }

    public function update(int $erpUserId, int $erpBrandId, int $erpBranchId, array $input): array
    {
        throw new \RuntimeException('Branches are managed in Factor Control Center.');
    }
}
