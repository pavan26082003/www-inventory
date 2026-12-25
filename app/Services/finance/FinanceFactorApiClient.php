<?php

namespace App\Services\Finance;

use App\Services\Factor\FactorEntryAuthorizationService;
use App\Services\Factor\FactorModuleAccessService;
use App\Services\Factor\FactorOwnershipService;

/**
 * Finance asks the same Factor entry service the Factor HTTP API uses.
 * It does not open factor_db itself.
 * PHP 7.4 compatible.
 */
class FinanceFactorApiClient
{
    public function authorizeEntry($userId, $email, $brandId, $branchId, $moduleKey)
    {
        try {
            $decision = (new FactorEntryAuthorizationService())->decide(
                (int) $userId,
                (string) $email,
                (string) $brandId,
                (string) $branchId,
                (string) $moduleKey
            );
        } catch (\Throwable $e) {
            return array(
                'allowed' => false,
                'denial_reason' => 'factor_api_unavailable',
                'message' => 'Factor authorization is unavailable.',
            );
        }
        if (empty($decision['allowed'])) {
            $decision['allowed'] = false;
            if (empty($decision['message'])) {
                $decision['message'] = 'Access denied.';
            }
        }
        return $decision;
    }

    public function isCurrentOwner($userId, $brandId)
    {
        try {
            return (new FactorOwnershipService())->isCurrentOwner((int) $userId, (string) $brandId);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function listGrants($userId, $brandId)
    {
        try {
            return (new FactorModuleAccessService())->listGrants((int) $userId, (string) $brandId);
        } catch (\Throwable $e) {
            return array();
        }
    }
}
