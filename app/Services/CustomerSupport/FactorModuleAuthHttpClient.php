<?php

namespace App\Services\CustomerSupport;

use Config\FactorModuleAuthClient;

/**
 * Customer Support → Factor HTTP client for identity, membership, module access,
 * ownership, membership/grant listings and grants. Never opens Factor SQL.
 * PHP 7.4.33 compatible.
 */
class FactorModuleAuthHttpClient
{
    /**
     * @return array
     */
    public function contract()
    {
        $key = FactorModuleAuthClient::apiKey();
        $ciBase = FactorModuleAuthClient::ciApiBaseUrl();
        $legacy = FactorModuleAuthClient::legacyBaseUrl();
        $grantUrl = FactorModuleAuthClient::grantUrl();
        $authBase = $ciBase !== '' ? $ciBase : $legacy;

        return array(
            'available' => $key !== '' && $authBase !== '',
            'ci_base_url' => $ciBase,
            'legacy_base_url' => $legacy,
            'grant_url' => $grantUrl,
            'grant_available' => $key !== '' && $grantUrl !== '',
            'ownership_check_url' => FactorModuleAuthClient::ownershipCheckUrl(),
            'module_key' => FactorModuleAuthClient::moduleKey(),
            'missing_capability' => ($key === '' || $authBase === '')
                ? 'Configure FACTOR_API_KEY (or MAIN_USER_API_KEY) and FACTOR_CI_API_BASE_URL (api/v1/factor) for Customer Support authorization.'
                : ''
        );
    }

    /**
     * @param int $userId
     * @param string $email
     * @return array
     */
    public function lookupIdentity($userId = 0, $email = '')
    {
        $userId = (int) $userId;
        $email = strtolower(trim((string) $email));
        if ($userId <= 0 && $email === '') {
            return array(
                'ok' => false,
                'exists' => false,
                'verified' => false,
                'message' => 'A Factor user id or email is required.'
            );
        }

        // Same in-process gate Finance / Sales use before HTTP.
        if (class_exists('\\App\\Services\\Factor\\FactorModuleGate')) {
            $local = \App\Services\Factor\FactorModuleGate::lookup($userId, $email);
            if (!empty($local['api_available'])) {
                $data = isset($local['data']) && is_array($local['data']) ? $local['data'] : array();
                $exists = !empty($data['exists']) || !empty($data['account_exists']);
                $identityStatus = isset($data['identity_status']) ? strtolower((string) $data['identity_status']) : '';
                $verified = $exists && (
                    $identityStatus === 'verified'
                    || !empty($data['usable'])
                    || (!empty($data['is_active']) && empty($data['disable_login']))
                    || (strtolower((string) (isset($data['status']) ? $data['status'] : '')) === 'active'
                        && empty($data['deleted'])
                        && empty($data['disable_login']))
                );

                return array(
                    'ok' => true,
                    'exists' => $exists,
                    'verified' => $verified,
                    'identity_status' => $identityStatus !== '' ? $identityStatus : ($exists ? 'unknown' : 'not_registered'),
                    'user_id' => isset($data['user_id']) ? (int) $data['user_id'] : (isset($data['id']) ? (int) $data['id'] : $userId),
                    'email' => isset($data['email']) ? strtolower((string) $data['email']) : $email,
                    'display_name' => isset($data['display_name']) ? (string) $data['display_name'] : '',
                    'data' => $data,
                    'message' => isset($local['message']) ? (string) $local['message'] : '',
                    'source' => 'factor_module_gate'
                );
            }
        }

        $payload = array('action' => 'lookup');
        if ($userId > 0) {
            $payload['user_id'] = $userId;
        }
        if ($email !== '') {
            $payload['email'] = $email;
        }

        $response = $this->postLegacy('identity.php', $payload);
        if (empty($response['ok'])) {
            return array(
                'ok' => false,
                'exists' => false,
                'verified' => false,
                'blocked' => !empty($response['blocked']),
                'message' => isset($response['message']) ? (string) $response['message'] : 'Factor identity lookup failed.',
                'http_status' => isset($response['http_status']) ? (int) $response['http_status'] : 0
            );
        }

        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
        $exists = !empty($data['exists']) || !empty($data['account_exists']);
        $identityStatus = isset($data['identity_status']) ? strtolower((string) $data['identity_status']) : '';
        // Factor 'usable' only means active; registered_not_logged_in is NOT verified.
        // Accept only Factor's explicit verified status before employee activation.
        $verified = $exists && $identityStatus === 'verified';

        return array(
            'ok' => true,
            'exists' => $exists,
            'verified' => $verified,
            'identity_status' => $identityStatus !== '' ? $identityStatus : ($exists ? 'unknown' : 'not_registered'),
            'user_id' => isset($data['user_id']) ? (int) $data['user_id'] : (isset($data['id']) ? (int) $data['id'] : $userId),
            'email' => isset($data['email']) ? strtolower((string) $data['email']) : $email,
            'display_name' => isset($data['display_name']) ? (string) $data['display_name'] : '',
            'data' => $data,
            'message' => isset($response['message']) ? (string) $response['message'] : ''
        );
    }

    /**
     * @param int $userId
     * @param string $brandCode
     * @param string $branchCode
     * @return array
     */
    public function checkMembership($userId, $brandCode, $branchCode = '')
    {
        $userId = (int) $userId;
        $brandCode = strtoupper(trim((string) $brandCode));
        $branchCode = strtoupper(trim((string) $branchCode));
        if ($userId <= 0 || $brandCode === '') {
            return array(
                'ok' => false,
                'belongs' => false,
                'message' => 'Factor user id and brand code are required for membership check.'
            );
        }

        // Same in-process gate Finance / Sales use before HTTP.
        if (class_exists('\\App\\Services\\Factor\\FactorModuleGate')) {
            $local = \App\Services\Factor\FactorModuleGate::membership($userId, $brandCode, $branchCode);
            if (!empty($local['api_available'])) {
                $data = isset($local['data']) && is_array($local['data']) ? $local['data'] : array();
                $relationship = isset($data['relationship']) ? strtolower((string) $data['relationship']) : '';

                return array(
                    'ok' => true,
                    'belongs' => !empty($data['belongs']),
                    'relationship' => $relationship,
                    'is_owner' => ($relationship === 'owner'),
                    'brand_id' => isset($data['brand_id']) ? (string) $data['brand_id'] : $brandCode,
                    'branch_id' => isset($data['branch_id']) ? (string) $data['branch_id'] : $branchCode,
                    'data' => $data,
                    'message' => isset($local['message']) ? (string) $local['message'] : '',
                    'source' => 'factor_module_gate'
                );
            }
        }

        $payload = array(
            'action' => 'check',
            'user_id' => $userId,
            'brand_id' => $brandCode
        );
        if ($branchCode !== '') {
            $payload['branch_id'] = $branchCode;
        }

        $response = $this->postLegacy('membership.php', $payload);
        if (empty($response['ok'])) {
            return array(
                'ok' => false,
                'belongs' => false,
                'blocked' => !empty($response['blocked']),
                'message' => isset($response['message']) ? (string) $response['message'] : 'Factor membership check failed.',
                'http_status' => isset($response['http_status']) ? (int) $response['http_status'] : 0
            );
        }

        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
        $relationship = isset($data['relationship']) ? strtolower((string) $data['relationship']) : '';

        return array(
            'ok' => true,
            'belongs' => !empty($data['belongs']),
            'relationship' => $relationship,
            'is_owner' => ($relationship === 'owner'),
            'brand_id' => isset($data['brand_id']) ? (string) $data['brand_id'] : $brandCode,
            'branch_id' => isset($data['branch_id']) ? (string) $data['branch_id'] : $branchCode,
            'data' => $data,
            'message' => isset($response['message']) ? (string) $response['message'] : ''
        );
    }

    /**
     * @param int $userId
     * @param string $brandCode
     * @param string $branchCode
     * @param string $moduleKey
     * @return array
     */
    public function checkModuleAccess($userId, $brandCode, $branchCode = '', $moduleKey = '')
    {
        $userId = (int) $userId;
        $brandCode = strtoupper(trim((string) $brandCode));
        $branchCode = strtoupper(trim((string) $branchCode));
        $moduleKey = trim((string) $moduleKey);
        if ($moduleKey === '') {
            $moduleKey = FactorModuleAuthClient::moduleKey();
        }
        if ($userId <= 0 || $brandCode === '') {
            return array(
                'ok' => false,
                'allowed' => false,
                'message' => 'Factor user id and brand code are required for module access check.'
            );
        }

        $payload = array(
            'action' => 'check',
            'user_id' => $userId,
            'brand_id' => $brandCode,
            'module_key' => $moduleKey
        );
        if ($branchCode !== '') {
            $payload['branch_id'] = $branchCode;
        }

        $response = $this->postLegacy('module-access.php', $payload);
        if (empty($response['ok'])) {
            return array(
                'ok' => false,
                'allowed' => false,
                'blocked' => !empty($response['blocked']),
                'message' => isset($response['message']) ? (string) $response['message'] : 'Factor module access check failed.',
                'http_status' => isset($response['http_status']) ? (int) $response['http_status'] : 0
            );
        }

        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();

        return array(
            'ok' => true,
            'allowed' => !empty($data['allowed']),
            'denial_reason' => isset($data['denial_reason']) ? (string) $data['denial_reason'] : '',
            'access' => isset($data['access']) ? $data['access'] : null,
            'checks' => isset($data['checks']) && is_array($data['checks']) ? $data['checks'] : array(),
            'data' => $data,
            'message' => isset($response['message'])
                ? (string) $response['message']
                : (isset($data['message']) ? (string) $data['message'] : '')
        );
    }

    /**
     * Current brand owner via Factor ownership HTTP (BR… codes only).
     *
     * @param int $userId
     * @param string $brandCode
     * @return array
     */
    public function checkOwnership($userId, $brandCode)
    {
        $userId = (int) $userId;
        $brandCode = strtoupper(trim((string) $brandCode));
        if ($userId <= 0 || $brandCode === '' || !preg_match('/^BR[A-Z0-9]+$/', $brandCode)) {
            return array(
                'ok' => false,
                'is_current_owner' => false,
                'inconclusive' => false,
                'message' => 'A Factor user id and canonical BR brand code are required for ownership check.'
            );
        }

        $url = FactorModuleAuthClient::ownershipCheckUrl();
        if ($url === '' || FactorModuleAuthClient::apiKey() === '') {
            return array(
                'ok' => false,
                'is_current_owner' => false,
                'inconclusive' => true,
                'blocked' => true,
                'message' => 'Factor ownership check URL or API key is not configured.'
            );
        }

        $response = $this->requestJson('POST', $url, array(
            'user_id' => $userId,
            'brand_id' => $brandCode
        ), array());

        if (empty($response['ok'])) {
            return array(
                'ok' => false,
                'is_current_owner' => false,
                'inconclusive' => true,
                'blocked' => !empty($response['blocked']),
                'message' => isset($response['message']) ? (string) $response['message'] : 'Factor ownership check failed.',
                'http_status' => isset($response['http_status']) ? (int) $response['http_status'] : 0
            );
        }

        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();

        return array(
            'ok' => true,
            'is_current_owner' => !empty($data['is_current_owner']),
            'owner_verified' => !empty($data['owner_verified']),
            'current_owner_user_id' => isset($data['current_owner_user_id']) ? (int) $data['current_owner_user_id'] : 0,
            'brand_id' => isset($data['brand_id']) ? (string) $data['brand_id'] : $brandCode,
            'brand_status' => isset($data['brand_status']) ? (string) $data['brand_status'] : '',
            'inconclusive' => false,
            'source' => 'ownership_http',
            'data' => $data,
            'message' => isset($response['message']) ? (string) $response['message'] : ''
        );
    }

    /**
     * Resolve a user ONLY from the authenticated server-side session.
     * Never use request parameters to select a privileged Factor subject.
     *
     * @return int
     */
    public function currentFactorUserId()
    {
        if (!function_exists('session')) {
            return 0;
        }
        try {
            $session = session();
            if (!is_object($session) || !method_exists($session, 'get')) {
                return 0;
            }
            foreach (array('factor_user_id', 'user_id', 'login_user_id') as $key) {
                $value = $session->get($key);
                if (is_scalar($value) && ctype_digit((string) $value) && (int) $value > 0) {
                    return (int) $value;
                }
            }
        } catch (\Throwable $e) {
            return 0;
        }
        return 0;
    }

    /**
     * @param int $userId Server-side authenticated Factor user ID.
     * @return array An array with ok, memberships and message.
     */
    public function listMemberships($userId)
    {
        $userId = (int) $userId;
        if ($userId <= 0) {
            return array('ok' => false, 'memberships' => array(), 'message' => 'Missing Factor identity.');
        }
        $response = $this->postLegacy('membership/list', array('user_id' => $userId));
        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
        return array(
            'ok' => !empty($response['ok']),
            'memberships' => !empty($response['ok']) && isset($data['memberships']) && is_array($data['memberships'])
                ? $data['memberships'] : array(),
            'message' => isset($response['message']) ? (string) $response['message'] : ''
        );
    }

    /**
     * @param int $userId Server-side authenticated Factor user ID.
     * @param string $brandCode BR…
     * @return array An array with ok, access and authorized.
     */
    public function listModuleGrants($userId, $brandCode)
    {
        $userId = (int) $userId;
        $brandCode = OrganizationId::normalizeBrand($brandCode);
        if ($userId <= 0 || $brandCode === '') {
            return array('ok' => false, 'access' => array(), 'authorized' => array());
        }
        $response = $this->postLegacy('module-access/list', array(
            'user_id' => $userId,
            'brand_id' => $brandCode
        ));
        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
        return array(
            'ok' => !empty($response['ok']),
            'access' => !empty($response['ok']) && isset($data['access']) && is_array($data['access'])
                ? $data['access'] : array(),
            'authorized' => !empty($response['ok']) && isset($data['authorized']) && is_array($data['authorized'])
                ? $data['authorized'] : array(),
            'message' => isset($response['message']) ? (string) $response['message'] : ''
        );
    }

    /**
     * Verify the exact BR for this user. A successful HTTP response is NOT
     * by itself a successful membership decision. Requires active brand.
     *
     * @param int $userId
     * @param string $brandCode
     * @return array|null Verified Factor data or null.
     */
    public function verifiedBrandMembership($userId, $brandCode)
    {
        $brandCode = OrganizationId::normalizeBrand($brandCode);
        if ((int) $userId <= 0 || $brandCode === '') {
            return null;
        }
        $result = $this->checkMembership((int) $userId, $brandCode);
        $data = isset($result['data']) && is_array($result['data']) ? $result['data'] : array();
        if (empty($result['ok']) || empty($result['belongs'])
            || OrganizationId::normalizeBrand(isset($data['brand_id']) ? $data['brand_id'] : '') !== $brandCode
            || strcasecmp(trim((string) (isset($data['brand_status']) ? $data['brand_status'] : '')), 'active') !== 0
        ) {
            return null;
        }
        return $data;
    }

    /**
     * Verify a specific BR/BH pair for this Factor user.
     * The membership API only returns a branch for accessible, existing BHs.
     *
     * @param int $userId
     * @param string $brandCode
     * @param string $branchCode
     * @return array|null Branch record or null.
     */
    public function verifiedBranch($userId, $brandCode, $branchCode)
    {
        $brandCode = OrganizationId::normalizeBrand($brandCode);
        $branchCode = OrganizationId::normalizeBranch($branchCode);
        if ((int) $userId <= 0 || $brandCode === '' || $branchCode === '' || $branchCode === 'all') {
            return null;
        }
        $result = $this->checkMembership((int) $userId, $brandCode, $branchCode);
        $data = isset($result['data']) && is_array($result['data']) ? $result['data'] : array();
        $branch = isset($data['branch']) && is_array($data['branch']) ? $data['branch'] : array();
        if (empty($result['ok']) || empty($result['belongs'])
            || OrganizationId::normalizeBrand(isset($data['brand_id']) ? $data['brand_id'] : '') !== $brandCode
            || strcasecmp(trim((string) (isset($data['brand_status']) ? $data['brand_status'] : '')), 'active') !== 0
            || OrganizationId::normalizeBranch(isset($branch['id']) ? $branch['id'] : '') !== $branchCode
            || OrganizationId::normalizeBrand(isset($branch['brand_id']) ? $branch['brand_id'] : '') !== $brandCode
            || strcasecmp(trim((string) (isset($branch['status']) ? $branch['status'] : '')), 'active') !== 0
        ) {
            return null;
        }
        return $branch;
    }

    /**
     * Reject ownership responses backed by legacy membership.creator fallback.
     * Only the actual Factor ownership/check HTTP response is acceptable.
     *
     * @param int $userId
     * @param string $brandCode
     * @return array|null
     */
    public function currentOwnerCheck($userId, $brandCode)
    {
        $brandCode = OrganizationId::normalizeBrand($brandCode);
        if ((int) $userId <= 0 || $brandCode === '') {
            return null;
        }
        $result = $this->checkOwnership((int) $userId, $brandCode);
        if (empty($result['ok']) || (isset($result['source']) ? $result['source'] : '') !== 'ownership_http'
            || OrganizationId::normalizeBrand(isset($result['brand_id']) ? $result['brand_id'] : '') !== $brandCode
            || strcasecmp(trim((string) (isset($result['brand_status']) ? $result['brand_status'] : '')), 'active') !== 0
        ) {
            return null;
        }
        return $result;
    }

    /**
     * Request a Factor module grant. Requires actor proof. Never grants to self.
     *
     * @param int $actorUserId
     * @param int $targetUserId
     * @param string $brandCode
     * @param string $branchCode
     * @param string $moduleKey
     * @param string $accessLevel
     * @return array
     */
    public function grantModuleAccess($actorUserId, $targetUserId, $brandCode, $branchCode = 'all', $moduleKey = '', $accessLevel = 'viewer')
    {
        $actorUserId = (int) $actorUserId;
        $targetUserId = (int) $targetUserId;
        $brandCode = strtoupper(trim((string) $brandCode));
        $branchCode = strtoupper(trim((string) $branchCode));
        if ($branchCode === '') {
            $branchCode = 'ALL';
        }
        $moduleKey = trim((string) $moduleKey);
        if ($moduleKey === '') {
            $moduleKey = FactorModuleAuthClient::moduleKey();
        }
        $accessLevel = strtolower(trim((string) $accessLevel));
        if (!in_array($accessLevel, array('owner', 'admin', 'manager', 'operator', 'viewer', 'restricted'), true)) {
            return array(
                'ok' => false,
                'success' => false,
                'message' => 'Invalid Factor module access level. Select one of the six supported values.'
            );
        }

        $grantUrl = FactorModuleAuthClient::grantUrl();
        if ($grantUrl === '' || FactorModuleAuthClient::apiKey() === '') {
            return array(
                'ok' => false,
                'success' => false,
                'blocked' => true,
                'status' => 'awaiting_remote_grant',
                'message' => 'Factor module grant URL is not configured or Factor API routes are not mounted. Local access remains inactive.'
            );
        }
        if ($actorUserId <= 0 || $targetUserId <= 0 || $actorUserId === $targetUserId) {
            return array(
                'ok' => false,
                'success' => false,
                'message' => 'A distinct acting Factor user is required to grant module access.'
            );
        }
        if (!preg_match('/^BR[A-Z0-9]+$/', $brandCode)) {
            return array(
                'ok' => false,
                'success' => false,
                'message' => 'A canonical Factor brand code (BR…) is required before requesting a module grant.'
            );
        }

        $proof = '';
        try {
            if (class_exists('\\App\\Services\\Factor\\FactorActorProof')) {
                $proof = \App\Services\Factor\FactorActorProof::issue($actorUserId);
            }
        } catch (\Throwable $e) {
            $proof = '';
        }
        if ($proof === '') {
            return array(
                'ok' => false,
                'success' => false,
                'blocked' => true,
                'status' => 'awaiting_remote_grant',
                'message' => 'Unable to mint Factor actor proof for the grant request.'
            );
        }

        $response = $this->requestJson('POST', $grantUrl, array(
            'user_id' => $targetUserId,
            'brand_id' => $brandCode,
            'branch_id' => $branchCode === 'ALL' ? 'all' : $branchCode,
            'module_key' => $moduleKey,
            'access_level' => $accessLevel
        ), array(
            'X-Factor-Actor-Proof: ' . $proof
        ));

        if (empty($response['ok'])) {
            $status = !empty($response['blocked']) || (isset($response['http_status']) && (int) $response['http_status'] === 404)
                ? 'awaiting_remote_grant'
                : 'failed';

            return array(
                'ok' => false,
                'success' => false,
                'blocked' => !empty($response['blocked']) || $status === 'awaiting_remote_grant',
                'status' => $status,
                'message' => isset($response['message']) ? (string) $response['message'] : 'Factor module grant failed.',
                'http_status' => isset($response['http_status']) ? (int) $response['http_status'] : 0,
                'data' => isset($response['data']) ? $response['data'] : array()
            );
        }

        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
        $success = !empty($response['success']) || !empty($data['success']);

        return array(
            'ok' => $success,
            'success' => $success,
            'status' => $success ? 'remote_grant_confirmed' : 'failed',
            'message' => isset($response['message'])
                ? (string) $response['message']
                : (isset($data['message']) ? (string) $data['message'] : ''),
            'data' => $data,
            'http_status' => isset($response['http_status']) ? (int) $response['http_status'] : 200
        );
    }

    /**
     * Map legacy adapter script names to CI Factor routes.
     *
     * @param string $script
     * @return string
     */
    protected function ciPathForLegacyScript($script)
    {
        $script = strtolower(trim((string) $script));
        $script = preg_replace('/\.php$/', '', $script);
        if ($script === 'identity') {
            return 'identity/lookup';
        }
        if ($script === 'membership') {
            return 'membership/check';
        }
        if ($script === 'module-access') {
            return 'module-access/check';
        }

        return $script;
    }

    /**
     * Post to Factor auth APIs. Prefer CI routes; avoid broken legacy adapters
     * that require a missing API/V1/_app_autoload.php.
     *
     * @param string $script legacy script name or CI relative path
     * @param array $payload
     * @return array
     */
    protected function postLegacy($script, array $payload)
    {
        if (FactorModuleAuthClient::apiKey() === '') {
            return array(
                'ok' => false,
                'blocked' => true,
                'message' => 'Factor API key is not configured.'
            );
        }

        $ciPath = $this->ciPathForLegacyScript($script);
        $ciUrl = FactorModuleAuthClient::ciEndpoint($ciPath);
        if ($ciUrl !== '') {
            $ciResponse = $this->requestJson('POST', $ciUrl, $payload, array());
            // Prefer CI result whenever the route is reachable (including business denials).
            if (!empty($ciResponse['ok'])
                || (isset($ciResponse['http_status']) && (int) $ciResponse['http_status'] > 0
                    && (int) $ciResponse['http_status'] !== 404)
            ) {
                return $ciResponse;
            }
        }

        // Optional explicit legacy override only (FACTOR_LEGACY_API_BASE_URL).
        $legacyOverride = getenv('FACTOR_LEGACY_API_BASE_URL');
        if ($legacyOverride !== false && trim((string) $legacyOverride) !== '') {
            $url = rtrim(trim((string) $legacyOverride), '/') . '/' . ltrim((string) $script, '/');
            return $this->requestJson('POST', $url, $payload, array());
        }

        return array(
            'ok' => false,
            'blocked' => true,
            'message' => 'Factor CI API base is not configured or the Factor route is unreachable. Legacy AMPPS Factor adapters are disabled because API/V1/_app_autoload.php is missing.'
        );
    }

    /**
     * @param string $method
     * @param string $url
     * @param array $payload
     * @param array $extraHeaders
     * @return array
     */
    protected function requestJson($method, $url, array $payload, array $extraHeaders)
    {
        $apiKey = FactorModuleAuthClient::apiKey();
        if ($apiKey === '' || trim((string) $url) === '') {
            return array(
                'ok' => false,
                'blocked' => true,
                'message' => 'Factor API key or URL is not configured.'
            );
        }

        $headers = array_merge(array(
            'Content-Type: application/json',
            'Accept: application/json',
            'X-API-Key: ' . $apiKey
        ), $extraHeaders);

        $body = json_encode($payload);
        $httpStatus = 0;
        $raw = '';

        if (function_exists('curl_init')) {
            $ch = curl_init((string) $url);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper((string) $method));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
            curl_setopt($ch, CURLOPT_TIMEOUT, FactorModuleAuthClient::timeoutSeconds());
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, min(10, FactorModuleAuthClient::timeoutSeconds()));
            $raw = curl_exec($ch);
            $httpStatus = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            curl_close($ch);
            if ($raw === false) {
                return array(
                    'ok' => false,
                    'blocked' => true,
                    'message' => 'Factor API request failed: ' . $err,
                    'http_status' => $httpStatus
                );
            }
        } else {
            $context = stream_context_create(array(
                'http' => array(
                    'method' => strtoupper((string) $method),
                    'header' => implode("\r\n", $headers),
                    'content' => $body,
                    'timeout' => FactorModuleAuthClient::timeoutSeconds(),
                    'ignore_errors' => true
                )
            ));
            $raw = @file_get_contents((string) $url, false, $context);
            if (isset($http_response_header) && is_array($http_response_header)) {
                foreach ($http_response_header as $line) {
                    if (preg_match('/^HTTP\/\S+\s+(\d+)/', (string) $line, $m)) {
                        $httpStatus = (int) $m[1];
                        break;
                    }
                }
            }
            if ($raw === false) {
                return array(
                    'ok' => false,
                    'blocked' => true,
                    'message' => 'Factor API request failed.',
                    'http_status' => $httpStatus
                );
            }
        }

        $decoded = json_decode((string) $raw, true);
        if (!is_array($decoded)) {
            return array(
                'ok' => false,
                'blocked' => $httpStatus === 0 || $httpStatus === 404,
                'message' => 'Factor API returned a non-JSON response.',
                'http_status' => $httpStatus,
                'raw' => substr((string) $raw, 0, 200)
            );
        }

        $success = !empty($decoded['success']);
        if ($httpStatus >= 200 && $httpStatus < 300 && $success) {
            return array(
                'ok' => true,
                'success' => true,
                'message' => isset($decoded['message']) ? (string) $decoded['message'] : '',
                'data' => isset($decoded['data']) ? $decoded['data'] : $decoded,
                'http_status' => $httpStatus
            );
        }

        return array(
            'ok' => false,
            'success' => false,
            'blocked' => $httpStatus === 404 || $httpStatus === 0,
            'message' => isset($decoded['message']) ? (string) $decoded['message'] : 'Factor API request was not successful.',
            'data' => isset($decoded['data']) ? $decoded['data'] : $decoded,
            'http_status' => $httpStatus
        );
    }
}
