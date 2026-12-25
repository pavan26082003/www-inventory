<?php

namespace Api\V1\Factor;

/**
 * Shared API-key auth for Factor CI4 controllers.
 * PHP 7.4.33 compatible.
 */
trait FactorApiAuthTrait
{
    protected function unauthorized()
    {
        $configured = $this->expectedApiKey() !== '';
        if (!$configured && function_exists('log_message')) {
            log_message('error', 'Factor API service key is not configured.');
        }
        return $this->response->setStatusCode($configured ? 401 : 503)->setJSON(array(
            'success' => false,
            'message' => $configured ? 'Unauthorized. Valid X-API-Key is required.' : 'Factor API authentication is unavailable.',
            'error_code' => $configured ? 'AUTHENTICATION_REQUIRED' : 'FACTOR_KEY_UNAVAILABLE',
            'source' => 'factor_api',
        ));
    }

    protected function hasApiKey()
    {
        $expected = $this->expectedApiKey();
        if ($expected === '') {
            return false;
        }
        $provided = trim((string) $this->request->getHeaderLine('X-API-Key'));
        return $provided !== '' && hash_equals($expected, $provided);
    }

    /**
     * Empty when the credential class or its approved sources cannot supply a key.
     *
     * @return string
     */
    protected function expectedApiKey()
    {
        try {
            return (string) \Config\FactorModuleAuthClient::apiKey();
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * @param array<string,mixed> $result
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    /**
     * The actor proof is already verified. Open the same sensitive frame the
     * bank, document, and statutory services consult, inside this API request.
     *
     * @param array<string,mixed> $payload
     * @param array<string,mixed> $bound
     */
    protected function openSensitiveFrame(array $payload, array $bound)
    {
        $proof = trim((string) $this->request->getHeaderLine('X-Factor-Actor-Proof'));
        if ($proof === '' || (int) ($bound['actor_user_id'] ?? 0) <= 0) {
            return;
        }
        \App\Services\Factor\FactorSensitiveDelegation::beginVerified(
            (int) $bound['actor_user_id'],
            (int) ($bound['user_id'] ?? 0),
            (string) ($payload['brand_id'] ?? $payload['brand_code'] ?? ''),
            (string) ($payload['delegation_operation'] ?? ''),
            (string) ($payload['branch_id'] ?? '')
        );
    }

    protected function closeSensitiveFrame()
    {
        \App\Services\Factor\FactorSensitiveDelegation::end();
    }

    protected function identityFailure(array $result)
    {
        $code = (string) ($result['error_code'] ?? 'INVALID_REQUEST');
        return $this->response->setStatusCode(\App\Services\Factor\FactorRequestIdentity::httpStatus($code))->setJSON(array(
            'success' => false,
            'message' => (string) ($result['message'] ?? 'Factor identity was rejected.'),
            'error_code' => $code,
            'data' => $result,
            'source' => 'factor_api',
        ));
    }

    /**
     * @param array<string,mixed> $identity
     */
    /**
     * @return array<string,mixed>
     */
    protected function requestPayload()
    {
        $json = $this->request->getJSON(true);
        if (!is_array($json)) {
            $json = array();
        }
        $posted = $this->request->getPost();
        if (!is_array($posted)) {
            $posted = array();
        }
        $query = $this->request->getGet();
        if (!is_array($query)) {
            $query = array();
        }
        return array_merge($query, $posted, $json);
    }

    /**
     * Keep a posted GRID ID. Numeric ids are not converted into a GRID.
     * Factor identity is the GRID, and a missing GRID is rejected later.
     *
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    protected function gridFirstPayload(array $payload)
    {
        $pairs = array(
            'grid_id' => array('user_id', 'factor_user_id', 'main_user_id'),
            'actor_grid_id' => array('actor_user_id'),
            'target_grid_id' => array('target_user_id'),
            'invited_by_grid_id' => array('invited_by_user_id'),
            'owner_grid_id' => array('current_owner_user_id', 'owner_user_id'),
            'employee_grid_id' => array('employee_user_id'),
            'to_grid_id' => array('to_user_id'),
        );
        try {
            $db = \Config\Database::connect();
        } catch (\Throwable $e) {
            return $payload;
        }
        foreach ($pairs as $gridKey => $idKeys) {
            $gridId = trim((string) ($payload[$gridKey] ?? ''));
            if (strcasecmp($gridId, 'null') === 0) {
                $gridId = '';
            }
            if ($gridId !== '') {
                $payload[$gridKey] = $gridId;
            }
        }
        return $payload;
    }

    /**
     * Resolve the Factor account named by grid_id. A numeric user id is not accepted.
     *
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    protected function resolveRequestSubject(array $payload)
    {
        return \App\Services\Factor\FactorRequestIdentity::resolveSubject($this->gridFirstPayload($payload));
    }

    /**
     * @param array<string,mixed> $payload
     * @param string $proofToken
     * @return array<string,mixed>
     */
    protected function bindGridFirstServiceCall(array $payload, $proofToken)
    {
        return \App\Services\Factor\FactorRequestIdentity::bindServiceCall($this->gridFirstPayload($payload), $proofToken);
    }

    protected function rememberVerifiedGrid(array $identity)
    {
        if (empty($identity['ok'])) {
            return;
        }
        try {
            $session = session();
            if ($session && (int) $session->get('user_id') === (int) ($identity['user_id'] ?? 0)) {
                $session->set('factor_grid_id', $identity['grid_id'] ?? null);
                $session->set('factor_grid_verified', 1);
            }
        } catch (\Throwable $e) {
        }
    }
}
