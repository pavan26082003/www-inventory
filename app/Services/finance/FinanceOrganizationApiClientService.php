<?php

namespace App\Services\finance;

use App\Services\Erp\ErpControlCenterPolicyClient;

/**
 * Finance → Control Center organization/entitlement client (API only).
 * PHP 7.4.33 compatible.
 */
class FinanceOrganizationApiClientService
{
    /** @var ErpControlCenterPolicyClient */
    protected $cc;

    public function __construct(ErpControlCenterPolicyClient $cc = null)
    {
        $this->cc = $cc ?: new ErpControlCenterPolicyClient();
    }

    public function checkFinanceEntitlement($factorBrandId, $factorBranchId = '')
    {
        $factorBrandId = strtoupper(trim((string) $factorBrandId));
        if ($factorBrandId === '') {
            return array(
                'checked' => false,
                'allowed' => false,
                'blocked' => true,
                'blocker' => 'BLOCKED: factor_brand_id required for Control Center entitlement check.',
                'denial_reason' => 'ACCESS_VERIFICATION_UNAVAILABLE',
            );
        }

        $ent = $this->cc->checkModuleEntitlement($factorBrandId, 'finance', (string) $factorBranchId);
        if (!is_array($ent)) {
            return array(
                'checked' => false,
                'allowed' => false,
                'blocked' => true,
                'blocker' => 'BLOCKED: Control Center entitlement response invalid.',
            );
        }
        return $ent;
    }

    public function listBrandBranches($factorBrandId)
    {
        // Brand/branch masters are Factor/Control Center owned. Without M2M, report blocked.
        $cookie = isset($_SERVER['HTTP_COOKIE']) ? (string) $_SERVER['HTTP_COOKIE'] : '';
        if ($cookie === '') {
            return array(
                'success' => false,
                'blocked' => true,
                'blocker' => 'BLOCKED: Control Center brand/branch list requires an authenticated CC session. No secure M2M API key exists.',
                'branches' => array(),
            );
        }
        return array(
            'success' => false,
            'blocked' => true,
            'blocker' => 'BLOCKED: Control Center brand/branch list endpoint is session-scoped; Finance will not impersonate Supreme Admin.',
            'branches' => array(),
        );
    }
}
