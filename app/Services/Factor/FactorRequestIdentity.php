<?php

namespace App\Services\Factor;

/**
 * Reads actor and target Factor identities from an API request.
 * The authenticated actor never comes from the target user id.
 * PHP 7.4 compatible.
 */
class FactorRequestIdentity
{
    /**
     * @return array<int,string>
     */
    public static function subjectKeys()
    {
        return array('user_id', 'factor_user_id', 'main_user_id', 'id', 'external_user_id', 'canonical_factor_id');
    }

    /**
     * @param array<string,mixed> $payload
     * @return int
     */
    public static function readSubjectId(array $payload)
    {
        foreach (self::subjectKeys() as $key) {
            if (!array_key_exists($key, $payload) || $payload[$key] === '' || $payload[$key] === null) {
                continue;
            }
            return (int) $payload[$key];
        }
        return 0;
    }

    /**
     * @param array<string,mixed> $payload
     * @param string $key
     * @return array{present:bool,valid:bool,value:string,error:string}
     */
    public static function readGrid(array $payload, $key = 'grid_id')
    {
        if (!array_key_exists($key, $payload)) {
            return FactorGridIdentity::supplied(null);
        }
        return FactorGridIdentity::supplied($payload[$key]);
    }

    /**
     * @param array<string,mixed> $payload
     * @param bool $allowHistorical
     * @return array<string,mixed>
     */
    public static function resolveSubject(array $payload, $allowHistorical = false)
    {
        $grid = self::readGrid($payload, 'grid_id');
        if (!empty($grid['present']) && empty($grid['valid'])) {
            return self::fail('MALFORMED_GRID', 'GRID ID is malformed.');
        }
        if (empty($grid['present'])) {
            return self::fail('GRID_REQUIRED', 'GRID ID is required. Access is blocked.');
        }
        // GRID ID is the only public identity. A numeric id is checked only
        // when it is also sent, and it must name the same GRID account.
        return (new FactorGridIdentity())->resolve(
            self::readSubjectId($payload),
            (string) $grid['value'],
            0,
            null,
            $allowHistorical
        );
    }

    /**
     * Attach the stored GRID for a signed-in account that still arrives as a
     * numeric id. The Factor request is then identified by that GRID.
     * A missing GRID is left empty so the API can block the call.
     *
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    public static function attachGridIds(array $payload)
    {
        $map = array(
            'user_id' => 'grid_id',
            'factor_user_id' => 'grid_id',
            'main_user_id' => 'grid_id',
            'actor_user_id' => 'actor_grid_id',
            'target_user_id' => 'target_grid_id',
            'invited_by_user_id' => 'invited_by_grid_id',
        );
        try {
            $users = new \App\Models\Factor\FactorUserModel();
        } catch (\Throwable $e) {
            return $payload;
        }
        foreach ($map as $idKey => $gridKey) {
            if (array_key_exists($gridKey, $payload) && trim((string) $payload[$gridKey]) !== '') {
                continue;
            }
            $id = (int) ($payload[$idKey] ?? 0);
            if ($id <= 0) {
                continue;
            }
            try {
                $row = $users->findIdentityById($id, false);
            } catch (\Throwable $e) {
                continue;
            }
            $grid = FactorGridIdentity::clean($row['grid_id'] ?? '');
            if ($grid !== '') {
                $payload[$gridKey] = $grid;
            }
        }
        return $payload;
    }

    /**
     * Resolve a Factor account from a mixed request payload.
     *
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    public static function resolvePayload(array $payload)
    {
        return self::resolveSubject($payload, false);
    }

    /**
     * @param string $token
     * @return array<string,mixed>
     */
    public static function resolveActorFromProof($token)
    {
        $claims = FactorActorProof::authenticatedClaims($token);
        if (empty($claims['ok'])) {
            $code = (string) ($claims['error'] ?? 'AUTHENTICATION_REQUIRED');
            $message = $code === 'FACTOR_UNAVAILABLE'
                ? 'Factor identity could not be verified.'
                : 'A trusted acting user is required.';
            return self::fail($code, $message);
        }
        return array(
            'ok' => true,
            'user_id' => (int) $claims['user_id'],
            'grid_id' => $claims['grid_id'],
            'legacy' => !empty($claims['legacy']),
            'error_code' => '',
            'message' => '',
            'row' => array(),
        );
    }

    /**
     * Service calls may name a target and, separately, an actor.
     * A posted target id cannot replace an actor proof.
     *
     * @param array<string,mixed> $payload
     * @param string $proofToken
     * @return array<string,mixed>
     */
    public static function bindServiceCall(array $payload, $proofToken)
    {
        $subject = null;
        $subjectGrid = self::readGrid($payload, 'grid_id');
        $subjectId = self::readSubjectId($payload);
        if (!empty($subjectGrid['present']) || $subjectId > 0) {
            $subject = self::resolveSubject($payload, false);
            if (empty($subject['ok'])) {
                return $subject;
            }
        }

        $actor = null;
        $proofToken = trim((string) $proofToken);
        if ($proofToken !== '') {
            $actor = self::resolveActorFromProof($proofToken);
            if (empty($actor['ok'])) {
                return $actor;
            }
            $postedActor = (int) ($payload['actor_user_id'] ?? 0);
            if ($postedActor > 0 && $postedActor !== (int) $actor['user_id']) {
                return self::fail('ACTOR_MISMATCH', 'The posted actor id does not match the authenticated actor.');
            }
            $actorGrid = self::readGrid($payload, 'actor_grid_id');
            if (!empty($actorGrid['present']) && empty($actorGrid['valid'])) {
                return self::fail('MALFORMED_GRID', 'Actor GRID ID is malformed.');
            }
            if (!empty($actorGrid['present'])) {
                $stored = (string) ($actor['grid_id'] ?? '');
                if ($stored === '' || strcmp($stored, (string) $actorGrid['value']) !== 0) {
                    return self::fail('GRID_MISMATCH', 'Actor GRID ID does not match the authenticated account.');
                }
            }
        } elseif (array_key_exists('actor_grid_id', $payload) || (int) ($payload['actor_user_id'] ?? 0) > 0) {
            $actorPayload = array();
            if (array_key_exists('actor_grid_id', $payload)) {
                $actorPayload['grid_id'] = $payload['actor_grid_id'];
            }
            $actor = self::resolveSubject($actorPayload, false);
            if (empty($actor['ok'])) {
                return $actor;
            }
        }

        return array(
            'ok' => true,
            'user_id' => $subject ? (int) $subject['user_id'] : 0,
            'grid_id' => $subject ? $subject['grid_id'] : null,
            'actor_user_id' => $actor ? (int) $actor['user_id'] : 0,
            'actor_grid_id' => $actor ? $actor['grid_id'] : null,
            'error_code' => '',
            'message' => '',
        );
    }

    /**
     * @param string $code
     * @param string $message
     * @return array<string,mixed>
     */
    public static function fail($code, $message)
    {
        return array(
            'ok' => false,
            'user_id' => 0,
            'grid_id' => null,
            'error_code' => (string) $code,
            'message' => (string) $message,
            'row' => array(),
        );
    }

    /**
     * @param string $code
     * @return int
     */
    public static function httpStatus($code)
    {
        $code = (string) $code;
        if ($code === 'ACTOR_MISMATCH') {
            return 403;
        }
        if ($code === 'FACTOR_UNAVAILABLE') {
            return 503;
        }
        if ($code === 'AUTHENTICATION_REQUIRED') {
            return 401;
        }
        if ($code === 'INVALID_REQUEST') {
            return 400;
        }
        if ($code === 'GRID_REQUIRED') {
            return 403;
        }
        return 422;
    }
}
