<?php

namespace App\Services\Factor;

use App\Models\Factor\FactorModuleLaunchModel;

/**
 * In-process Factor identity, membership, and module grant.
 * Every module uses this before the HTTP Factor API, so a missing
 * writable/dms-secrets.local.env does not block authorization.
 * PHP 7.4.33 compatible.
 */
class FactorModuleGate
{
    /**
     * @param int $userId
     * @param string $email
     * @return array
     */
    public static function lookup($userId, $email)
    {
        try {
            $data = (new FactorIdentityVerificationService())->lookup((int) $userId, (string) $email);
            return array(
                'success' => !empty($data['exists']),
                'api_available' => true,
                'status_code' => 200,
                'message' => !empty($data['exists']) ? 'eFactor identity loaded.' : 'No eFactor account found.',
                'data' => is_array($data) ? $data : array(),
                'source' => 'factor_identity_service',
            );
        } catch (\Throwable $e) {
            return self::unavailable($e->getMessage());
        }
    }

    /**
     * @param int $userId
     * @param string $brandId
     * @param string $branchId
     * @return array
     */
    public static function membership($userId, $brandId, $branchId = '')
    {
        try {
            $data = (new FactorMembershipVerificationService())->check((int) $userId, (string) $brandId, (string) $branchId);
            return array(
                'success' => !empty($data['belongs']),
                'api_available' => true,
                'status_code' => 200,
                'message' => !empty($data['belongs']) ? 'Membership confirmed.' : 'Membership not confirmed.',
                'data' => is_array($data) ? $data : array(),
                'source' => 'factor_membership_service',
            );
        } catch (\Throwable $e) {
            return self::unavailable($e->getMessage());
        }
    }

    /**
     * @param int $userId
     * @return array
     */
    public static function memberships($userId)
    {
        try {
            $rows = (new FactorMembershipVerificationService())->listForUser((int) $userId);
            return array(
                'success' => true,
                'api_available' => true,
                'status_code' => 200,
                'message' => 'Memberships loaded.',
                'data' => array('user_id' => (int) $userId, 'memberships' => $rows),
                'source' => 'factor_membership_service',
            );
        } catch (\Throwable $e) {
            return self::unavailable($e->getMessage());
        }
    }

    /**
     * @param int $userId
     * @param string $brandId
     * @param string $branchId
     * @param string $moduleKey
     * @return array
     */
    public static function moduleAccess($userId, $brandId, $branchId, $moduleKey)
    {
        try {
            $decision = (new FactorModuleLaunchModel())->decide(
                (int) $userId,
                '',
                (string) $brandId,
                (string) $branchId,
                array((string) $moduleKey)
            );
            $allowed = !empty($decision['allowed']);
            return array(
                'success' => $allowed,
                'api_available' => true,
                'status_code' => $allowed ? 200 : 403,
                'message' => (string) ($decision['message'] ?? ''),
                'data' => array(
                    'allowed' => $allowed,
                    'brand_id' => (string) ($decision['brand_id'] ?? $brandId),
                    'branch_id' => (string) ($decision['branch_id'] ?? $branchId),
                    'access_level' => (string) ($decision['access_level'] ?? ''),
                    'module_key' => (string) ($decision['module_key'] ?? $moduleKey),
                    'denial_reason' => (string) ($decision['denial_reason'] ?? ''),
                    'message' => (string) ($decision['message'] ?? ''),
                    'access' => isset($decision['access']) && is_array($decision['access']) ? $decision['access'] : array(),
                ),
                'denial_reason' => (string) ($decision['denial_reason'] ?? ''),
                'source' => 'factor_module_launch',
            );
        } catch (\Throwable $e) {
            return self::unavailable($e->getMessage());
        }
    }

    /**
     * @param string $message
     * @return array
     */
    protected static function unavailable($message)
    {
        return array(
            'success' => false,
            'api_available' => false,
            'status_code' => 503,
            'message' => (string) $message,
            'data' => array(),
            'denial_reason' => 'FACTOR_AUTHORIZATION_SERVICE_UNAVAILABLE',
            'source' => 'factor_module_gate',
        );
    }
}
