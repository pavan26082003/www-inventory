<?php

namespace App\Services\Factor;

/**
 * Short-lived proof that the acting user came from an authenticated module session.
 * An API key alone cannot mint this proof.
 * PHP 7.4.33 compatible.
 */
class FactorActorProof
{
    /**
     * @param int $actorUserId
     * @return string
     */
    public static function issue($actorUserId, $gridId = null)
    {
        $actorUserId = (int) $actorUserId;
        $expires = time() + 300;
        if ($actorUserId <= 0) {
            throw new \InvalidArgumentException('A positive Factor actor id is required to mint an actor proof.');
        }
        $gridId = FactorGridIdentity::clean($gridId);
        if ($gridId === '') {
            $gridId = FactorGridIdentity::clean(FactorActorGrid::forUserId($actorUserId));
        }
        if ($gridId === '') {
            throw new \InvalidArgumentException('This account has no GRID ID. Access is blocked.');
        }
        $token = self::encodeGrid($gridId);
        $body = $actorUserId . '.' . $expires . '.' . $token;
        return $body . '.' . hash_hmac('sha256', $body, self::secret());
    }

    /**
     * @param string $token
     * @return int
     */
    public static function verify($token)
    {
        $bound = self::authenticatedClaims($token);
        return !empty($bound['ok']) ? (int) $bound['user_id'] : 0;
    }

    /**
     * HMAC check plus a Factor identity check.
     * A proof must carry a GRID claim. Legacy proofs without a GRID are rejected.
     * The signed GRID claim must match the stored GRID ID.
     *
     * @param string $token
     * @return array{ok:bool,user_id:int,grid_id:?string,legacy:bool,error:string}
     */
    public static function authenticatedClaims($token)
    {
        $empty = array('ok' => false, 'user_id' => 0, 'grid_id' => null, 'legacy' => false, 'error' => 'AUTHENTICATION_REQUIRED');
        try {
            $claims = self::verifyClaims($token);
        } catch (\RuntimeException $e) {
            if (function_exists('log_message')) { log_message('error', 'Factor actor proof configuration unavailable.'); }
            $empty['error'] = 'FACTOR_UNAVAILABLE';
            return $empty;
        }
        $userId = (int) ($claims['user_id'] ?? 0);
        if ($userId <= 0) {
            return $empty;
        }
        if (!empty($claims['legacy']) || $claims['grid_id'] === null || $claims['grid_id'] === '') {
            $empty['error'] = 'GRID_REQUIRED';
            return $empty;
        }
        try {
            $resolved = (new FactorGridIdentity())->resolve(
                $userId,
                (string) $claims['grid_id'],
                $userId,
                (string) $claims['grid_id'],
                false
            );
        } catch (\Throwable $e) {
            $empty['error'] = 'FACTOR_UNAVAILABLE';
            return $empty;
        }
        if (empty($resolved['ok'])) {
            $empty['error'] = (string) ($resolved['error_code'] ?? 'ACTOR_MISMATCH');
            return $empty;
        }
        return array(
            'ok' => true,
            'user_id' => (int) $resolved['user_id'],
            'grid_id' => $resolved['grid_id'],
            'legacy' => false,
            'error' => '',
        );
    }

    /**
     * Legacy proofs return grid_id null and legacy true.
     * A signed GRID claim is returned only when the HMAC matches.
     *
     * @param string $token
     * @return array{user_id:int,grid_id:?string,legacy:bool}
     */
    public static function verifyClaims($token)
    {
        $empty = array('user_id' => 0, 'grid_id' => null, 'legacy' => false);
        $parts = explode('.', trim((string) $token));
        $count = count($parts);
        if ($count !== 3 && $count !== 4) {
            return $empty;
        }
        $actorUserId = (int) $parts[0];
        $expires = (int) $parts[1];
        if ($actorUserId <= 0 || $expires < time()) {
            return $empty;
        }
        if ($count === 3) {
            $body = $actorUserId . '.' . $expires;
            $expected = hash_hmac('sha256', $body, self::secret());
            if (!hash_equals($expected, (string) $parts[2])) {
                return $empty;
            }
            return array('user_id' => $actorUserId, 'grid_id' => null, 'legacy' => true);
        }
        $body = $actorUserId . '.' . $expires . '.' . $parts[2];
        $expected = hash_hmac('sha256', $body, self::secret());
        if (!hash_equals($expected, (string) $parts[3])) {
            return $empty;
        }
        $grid = self::decodeGrid((string) $parts[2]);
        return array(
            'user_id' => $actorUserId,
            'grid_id' => $grid === '' ? null : $grid,
            'legacy' => false,
        );
    }

    /**
     * @param string $gridId
     * @return string
     */
    private static function encodeGrid($gridId)
    {
        return rtrim(strtr(base64_encode($gridId), '+/', '-_'), '=');
    }

    /**
     * @param string $token
     * @return string
     */
    private static function decodeGrid($token)
    {
        $token = strtr((string) $token, '-_', '+/');
        $pad = strlen($token) % 4;
        if ($pad > 0) {
            $token .= str_repeat('=', 4 - $pad);
        }
        $decoded = base64_decode($token, true);
        if (!is_string($decoded)) {
            return '';
        }
        return FactorGridIdentity::clean($decoded);
    }

    /**
     * @return string
     */
    protected static function secret()
    {
        if (!class_exists(__NAMESPACE__ . '\\FactorSharedCredentials')) {
            throw new \RuntimeException('Actor proof signing secret is not configured in FactorSharedCredentials.');
        }
        try {
            $secret = FactorSharedCredentials::actorProofSecret();
            if (!FactorSharedCredentials::acceptableActorProofSecret($secret)) {
                throw new \RuntimeException('Actor proof signing secret is not configured in FactorSharedCredentials.');
            }
        } catch (\RuntimeException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new \RuntimeException('Actor proof signing secret is not configured in FactorSharedCredentials.');
        }

        return $secret;
    }
}
