<?php

namespace App\Services\HRMS\Authorization;

/**
 * Legacy class name retained for call-site compatibility.
 * Active Factor identity proof is delegated to the shared Factor API V1 adapter,
 * never a direct HRMS query against Factor's users table.
 * PHP 7.4.33 compatible.
 */
class ErpFactorIdentityVerifier
{
    /** @return array<string,mixed> */
    public function verify($factorUserId)
    {
        $factorUserId = (int) $factorUserId;
        if ($factorUserId <= 0) {
            return array('verified' => false, 'factor_user_id' => 0,
                'reason_code' => 'FACTOR_ACCOUNT_INVALID', 'message' => 'Invalid Factor user id.');
        }

        $proof = (new FactorApiV1Client())->identity($factorUserId);
        $verified = !empty($proof['verified']);
        $available = !empty($proof['ok']);
        return array(
            'verified' => $verified,
            'factor_user_id' => $factorUserId,
            'grid_id' => array_key_exists('grid_id', $proof) ? $proof['grid_id'] : null,
            'reason_code' => (string) ($proof['reason_code'] ?? 'FACTOR_UNAVAILABLE'),
            'email' => (string) ($proof['email'] ?? ''),
            'first_name' => (string) ($proof['first_name'] ?? ''),
            'last_name' => (string) ($proof['last_name'] ?? ''),
            'message' => $verified ? 'Factor identity verified.'
                : ($available ? 'Factor account is missing, inactive or disabled.'
                    : 'Factor identity verification is unavailable.'),
        );
    }
}
