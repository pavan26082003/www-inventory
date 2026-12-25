<?php

namespace App\Services\APIGuide;

/**
 * Deprecated legacy ERP provision bridge.
 *
 * API Guide no longer provisions ERP users or ERP module grants.
 * Factor HTTP APIs are authoritative for identity, membership and module access.
 * Kept as a fail-closed stub so accidental callers cannot write ERP.
 *
 * PHP 7.4.33 compatible.
 */
class APIGuideErpUserProvisionService
{
    const MODULE_KEY = 'api_guide';

    public function verifyFactorUser($factorUserId, $email = '', $phone = '')
    {
        return (new APIGuideFactorIdentityService())->verify($factorUserId, $email, $phone);
    }

    public function accessLevels()
    {
        return array('restricted', 'viewer', 'operator', 'manager', 'admin');
    }

    public function normalizeAccessLevel($level)
    {
        $level = strtolower(trim((string) $level));

        return in_array($level, $this->accessLevels(), true) ? $level : '';
    }

    public function accessRank($level)
    {
        $order = array(
            'restricted' => 1,
            'viewer' => 2,
            'operator' => 3,
            'manager' => 4,
            'admin' => 5,
            'owner' => 6,
        );
        $level = strtolower(trim((string) $level));

        return isset($order[$level]) ? $order[$level] : 0;
    }

    public function provision(array $factorUser, $brandId, $accessLevel, $actorUserId = 0)
    {
        return array(
            'success' => false,
            'erp_user_id' => 0,
            'message' => 'ERP user provisioning is disabled. Use Factor membership and module-access APIs.',
        );
    }

    public function setModuleStatus($erpUserId, $brandId, $status, $accessLevel = 'viewer')
    {
        return array(
            'success' => false,
            'message' => 'ERP module status updates are disabled. Factor grants are managed separately.',
        );
    }
}
