<?php

namespace App\Services\Factor;

/**
 * Shared add-user workflow for every module.
 * Verify the Factor account, then write user_module_access for that module.
 * The Factor access table is not changed. Local employee rows stay in the calling module.
 * PHP 7.4 compatible.
 */
class FactorModuleUserOnboardingService
{
    /**
     * @param array<string,mixed> $options
     * @return array<string,mixed>
     */
    public function addToModule($actorUserId, $targetUserId, $brandId, $branchId, $moduleKey, array $options = array())
    {
        $actorUserId = (int) $actorUserId;
        $targetUserId = (int) $targetUserId;
        $auth = new FactorAuthorizationService();
        $moduleKey = $this->canonicalModule($auth, $moduleKey);
        $fail = function ($code, $message) use ($targetUserId) {
            return array(
                'ok' => false,
                'success' => false,
                'changed' => false,
                'reason_code' => $code,
                'message' => $message,
                'factor_user_id' => (int) $targetUserId,
                'modules' => array(),
            );
        };

        if ($actorUserId <= 0 || $targetUserId <= 0 || $moduleKey === '') {
            return $fail('INVALID_INPUT', 'Actor, Factor user, brand, branch, and module are required.');
        }
        if ($actorUserId === $targetUserId) {
            return $fail('ACTOR_FORBIDDEN', 'An administrator cannot grant a module to their own account.');
        }

        $identity = (new FactorIdentityVerificationService())->lookup($targetUserId);
        if (empty($identity['exists']) || !(new FactorIdentityVerificationService())->isVerified($identity)) {
            return $fail('TARGET_UNVERIFIED', 'That Factor account is not registered or cannot be used.');
        }

        $level = strtolower(trim((string) ($options['access_level'] ?? 'viewer')));
        $grant = (new FactorModuleAccessService())->grant(
            $actorUserId,
            $targetUserId,
            $brandId,
            $branchId,
            $moduleKey,
            $level
        );
        if (empty($grant['ok'])) {
            return array(
                'ok' => false,
                'success' => false,
                'changed' => false,
                'reason_code' => 'GRANT_FAILED',
                'message' => (string) ($grant['message'] ?? 'Factor did not grant this module.'),
                'factor_user_id' => $targetUserId,
                'email' => (string) ($identity['email'] ?? ''),
                'display_name' => (string) ($identity['display_name'] ?? ''),
                'modules' => array(),
            );
        }

        return array(
            'ok' => true,
            'success' => true,
            'changed' => true,
            'reason_code' => 'ACCESS_GRANTED',
            'message' => ucfirst($moduleKey) . ' access is active.',
            'factor_user_id' => (int) ($identity['id'] ?? $targetUserId),
            'email' => (string) ($identity['email'] ?? ''),
            'display_name' => (string) ($identity['display_name'] ?? ''),
            'modules' => array($moduleKey),
        );
    }

    /**
     * @param FactorAuthorizationService $auth
     * @param mixed $moduleKey
     * @return string
     */
    private function canonicalModule(FactorAuthorizationService $auth, $moduleKey)
    {
        return FactorModuleKeys::canonicalize($moduleKey);
    }
}
