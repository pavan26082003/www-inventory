<?php

namespace App\Services\Factor;

/**
 * Factor-owned identity proof for Factor authorization and grants.
 * Reads Factor users directly. Does not call the Factor HTTP API.
 * PHP 7.4 compatible.
 */
class FactorIdentityProof
{
    /**
     * @param int $factorUserId
     * @return array{verified:bool,factor_user_id:int,grid_id:?string,message:string}
     */
    public function verify($factorUserId)
    {
        $factorUserId = (int) $factorUserId;
        if ($factorUserId <= 0) {
            return array(
                'verified' => false,
                'factor_user_id' => 0,
                'grid_id' => null,
                'message' => 'Invalid Factor user id.',
            );
        }

        try {
            $identity = (new FactorIdentityVerificationService())->lookup($factorUserId, '');
        } catch (\Throwable $e) {
            log_message('error', 'Factor identity proof unavailable: ' . get_class($e));
            return array(
                'verified' => false,
                'factor_user_id' => 0,
                'grid_id' => null,
                'reason' => 'lookup_unavailable',
                'message' => 'Factor identity verification is unavailable.',
            );
        }

        if ((string) ($identity['error_code'] ?? '') === 'GRID_REQUIRED') {
            return array(
                'verified' => false,
                'factor_user_id' => (int) ($identity['id'] ?? $identity['user_id'] ?? $factorUserId),
                'grid_id' => null,
                'message' => 'This account has no GRID ID. Access is blocked.',
            );
        }
        if (empty($identity['exists'])) {
            return array(
                'verified' => false,
                'factor_user_id' => (int) ($identity['id'] ?? $identity['user_id'] ?? 0),
                'grid_id' => null,
                'message' => (string) ($identity['message'] ?? 'Factor identity was not found.'),
            );
        }

        $usable = !isset($identity['usable']) || !empty($identity['usable']);
        $id = (int) ($identity['id'] ?? $identity['user_id'] ?? $factorUserId);
        if (!$usable || $id <= 0 || !(new FactorIdentityVerificationService())->isVerified($identity)) {
            return array(
                'verified' => false,
                'factor_user_id' => $id,
                'grid_id' => null,
                'message' => 'Factor identity is disabled.',
            );
        }

        $grid = FactorGridIdentity::clean($identity['grid_id'] ?? '');
        if ($grid === '') {
            return array(
                'verified' => false,
                'factor_user_id' => $id,
                'grid_id' => null,
                'message' => 'This account has no GRID ID. Access is blocked.',
            );
        }
        return array(
            'verified' => true,
            'factor_user_id' => $id,
            'grid_id' => $grid,
            'email' => (string) ($identity['email'] ?? ''),
            'first_name' => (string) ($identity['first_name'] ?? ''),
            'last_name' => (string) ($identity['last_name'] ?? ''),
            'message' => 'Factor identity verified.',
        );
    }
}
