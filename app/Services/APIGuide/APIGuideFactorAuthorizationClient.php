<?php

namespace App\Services\APIGuide;

use App\Services\Factor\FactorActorProof;

/**
 * Factor authorization for API Guide.
 *
 * Entry reads (identity, membership, module-access list/check, ownership,
 * company entitlement) use the same in-process Factor services Procurement
 * and Sales use (FactorModuleGate / FactorModuleAccessService). They do not
 * require writable secrets files or Factor HTTP + X-API-Key.
 *
 * Grant / onboard / ensure use the same in-process Factor services HRMS uses
 * (FactorModuleUserOnboardingService / FactorMembershipOnboardingService).
 * They do not require MAIN_USER_API_KEY or FACTOR_API_KEY and do not hardcode
 * secrets. Optional Factor HTTP remains only for other callers that still use
 * request() with a configured key.
 *
 * PHP 7.4.33 compatible.
 */
class APIGuideFactorAuthorizationClient
{
    /** @var string */
    protected $baseUrl = '';

    /** @var string */
    protected $apiKey = '';

    /** @var int Overall response timeout (seconds). Keep short so portal pages fail fast. */
    protected $timeout = 8;

    /** @var int TCP connect timeout (seconds). */
    protected $connectTimeout = 3;

    /** @var bool */
    protected $verifySsl = false;

    /** @var int Short session cache TTL for Factor read checks. */
    protected $cacheTtlSeconds = 45;

    /** @var array<string,array> Per-request memo so one page build does not repeat identical Factor calls. */
    protected static $requestMemo = array();

    public function __construct($baseUrl = '', $apiKey = '')
    {
        $this->baseUrl = rtrim(trim((string) $baseUrl), '/');
        if ($this->baseUrl === '') {
            $this->baseUrl = $this->defaultBaseUrl();
        }
        $this->apiKey = trim((string) $apiKey);
        if ($this->apiKey === '') {
            $this->apiKey = $this->loadApiKey();
        }
        $envTimeout = getenv('FACTOR_API_TIMEOUT');
        if ($envTimeout !== false && (int) $envTimeout > 0) {
            $this->timeout = max(2, min(15, (int) $envTimeout));
        }
        $envConnect = getenv('FACTOR_API_CONNECT_TIMEOUT');
        if ($envConnect !== false && (int) $envConnect > 0) {
            $this->connectTimeout = max(1, min(8, (int) $envConnect));
        }
        if ($this->connectTimeout > $this->timeout) {
            $this->connectTimeout = $this->timeout;
        }
    }

    /**
     * @param int $userId
     * @param string $brandId
     * @param string $branchId
     * @return array
     */
    /**
     * Company software subscription. Does not send the caller’s browser cookie.
     * Control Center session routes are not used.
     *
     * @param int $actorUserId
     * @param string $brandId
     * @param string $branchId
     * @param string $moduleKey
     * @return array
     */
    public function companyModuleEntitlement($actorUserId, $brandId, $branchId, $moduleKey)
    {
        $actorUserId = (int) $actorUserId;
        $brandId = strtoupper(trim((string) $brandId));
        $branchId = trim((string) $branchId);
        $moduleKey = strtolower(trim((string) $moduleKey));
        if ($actorUserId <= 0 || $brandId === '' || $moduleKey === '') {
            return $this->unavailableResult('Company entitlement requires actor, brand and module.');
        }

        // Prefer in-process Factor/Control Center subscription reads (no secrets).
        $local = $this->localCompanyModuleEntitlement($actorUserId, $brandId, $branchId, $moduleKey);
        if (
            !empty($local['http_ok'])
            && !empty($local['success'])
            && is_array($local['data'] ?? null)
            && !empty($local['data']['entitled'])
        ) {
            return $local;
        }

        // When a key is configured, Control Center HTTP remains a secondary probe
        // for environments where local subscription rows use alternate keys.
        if ($this->apiKey === '') {
            return $local;
        }

        $host = isset($_SERVER['HTTP_HOST']) ? trim((string) $_SERVER['HTTP_HOST']) : 'localhost';
        $https = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
        $origin = ($https ? 'https' : 'http') . '://' . ($host !== '' ? $host : 'localhost');
        $url = $origin . '/index.php/api/v1/control-center/company-module-entitlement?' . http_build_query(array(
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'module_key' => $moduleKey,
        ));

        $http = $this->curlJson('GET', $url, array(), array(
            'X-Factor-Actor-Proof: ' . FactorActorProof::issue($actorUserId),
        ));
        if (!empty($http['http_ok']) && !empty($http['success'])) {
            return $http;
        }

        return !empty($local['api_available']) ? $local : $http;
    }

    public function membershipCheck($userId, $brandId, $branchId = '')
    {
        return $this->request('POST', '/membership/check', array(
            'user_id' => (int) $userId,
            'brand_id' => strtoupper(trim((string) $brandId)),
            'branch_id' => trim((string) $branchId),
        ), array(), true);
    }

    /**
     * Authorized company memberships for the Factor user. Brand and branch
     * scope is taken from this list, not from a local display name.
     *
     * @param int $userId
     * @return array
     */
    public function membershipList($userId)
    {
        return $this->request('POST', '/membership/list', array(
            'user_id' => (int) $userId,
        ), array(), true);
    }

    /**
     * Run membership + module-access checks together (one round-trip wall time).
     *
     * @param int $userId
     * @param string $brandId
     * @param string $branchId
     * @param string $moduleKey
     * @return array{membership:array,module:array}
     */
    public function membershipAndModuleCheck($userId, $brandId, $branchId, $moduleKey, $useCache = true)
    {
        $membershipPayload = array(
            'user_id' => (int) $userId,
            'brand_id' => strtoupper(trim((string) $brandId)),
            'branch_id' => trim((string) $branchId),
        );
        $modulePayload = array(
            'user_id' => (int) $userId,
            'brand_id' => strtoupper(trim((string) $brandId)),
            'branch_id' => trim((string) $branchId),
            'module_key' => strtolower(trim((string) $moduleKey)),
        );

        $membershipKey = $this->cacheKey('POST', '/membership/check', $membershipPayload);
        $moduleKeyCache = $this->cacheKey('POST', '/module-access/check', $modulePayload);
        $membershipCached = $useCache ? $this->readCaches($membershipKey) : null;
        $moduleCached = $useCache ? $this->readCaches($moduleKeyCache) : null;
        if ($membershipCached !== null && $moduleCached !== null) {
            return array(
                'membership' => $membershipCached,
                'module' => $moduleCached,
            );
        }

        // In-process Factor only (Procurement-style). Never gate entry on HTTP.
        $membership = $membershipCached !== null
            ? $membershipCached
            : $this->localProcessRequest('POST', '/membership/check', $membershipPayload);
        $module = $moduleCached !== null
            ? $moduleCached
            : $this->localProcessRequest('POST', '/module-access/check', $modulePayload);
        if ($useCache) {
            $this->writeCaches($membershipKey, $membership);
            $this->writeCaches($moduleKeyCache, $module);
        }

        return array(
            'membership' => $membership,
            'module' => $module,
        );
    }

    /**
     * @param int $userId
     * @param string $brandId
     * @return array
     */
    public function ownershipCheck($userId, $brandId)
    {
        return $this->request('POST', '/ownership/check', array(
            'user_id' => (int) $userId,
            'brand_id' => strtoupper(trim((string) $brandId)),
        ), array(), true);
    }

    public function identityLookup($userId)
    {
        $userId = (int) $userId;
        return $this->request('POST', '/identity/lookup', array(
            'user_id' => $userId,
            'factor_user_id' => $userId,
        ), array(), true);
    }

    /**
     * @param int $userId
     * @param string $brandId
     * @param string $branchId
     * @param string $moduleKey
     * @return array
     */
    public function moduleAccessCheck($userId, $brandId, $branchId, $moduleKey)
    {
        return $this->request('POST', '/module-access/check', array(
            'user_id' => (int) $userId,
            'brand_id' => strtoupper(trim((string) $brandId)),
            'branch_id' => trim((string) $branchId),
            'module_key' => strtolower(trim((string) $moduleKey)),
        ), array(), true);
    }

    /**
     * @param int $userId
     * @param string $brandId
     * @return array
     */
    public function moduleAccessList($userId, $brandId = '')
    {
        $payload = array('user_id' => (int) $userId);
        $brandId = strtoupper(trim((string) $brandId));
        if ($brandId !== '') {
            $payload['brand_id'] = $brandId;
        }

        return $this->request('POST', '/module-access/list', $payload, array(), true);
    }

    /**
     * Commit a Factor module grant. Uses FactorActorProof::issue for the
     * authenticated session actor — never trusts a browser-supplied actor id.
     *
     * @param int $actorUserId
     * @param int $targetUserId
     * @param string $brandId
     * @param string $branchId
     * @param string $moduleKey
     * @param string $accessLevel
     * @return array
     */
    /**
     * Probe whether Factor exposes a membership ensure/onboard HTTP route.
     * Does not mutate data.
     *
     * @return array{available:bool,path:string,status_code:int,message:string}
     */
    public function membershipEnsureProbe()
    {
        $paths = array('/membership/ensure', '/memberships/ensure');
        foreach ($paths as $path) {
            $probe = $this->request(
                'POST',
                $path,
                array(
                    'action' => 'ensure',
                    'user_id' => 0,
                    'brand_id' => 'PROBE',
                    'branch_id' => 'PROBE',
                ),
                array(),
                false
            );
            $code = (int) ($probe['status_code'] ?? 0);
            // 404 = route missing. Any other HTTP response means a handler exists.
            if ($code > 0 && $code !== 404) {
                return array(
                    'available' => true,
                    'path' => $path,
                    'status_code' => $code,
                    'message' => (string) ($probe['message'] ?? 'Membership ensure endpoint responded.'),
                );
            }
        }

        return array(
            'available' => false,
            'path' => '',
            'status_code' => 404,
            'message' => 'Factor membership ensure HTTP API is not available.',
        );
    }

    /**
     * Attempt Factor membership onboarding through authenticated HTTP only.
     * Never writes Factor DB from API Guide.
     *
     * @param int $actorUserId
     * @param int $targetUserId
     * @param string $brandId
     * @param string $branchId
     * @param array $options
     * @return array
     */
    public function membershipEnsure($actorUserId, $targetUserId, $brandId, $branchId, array $options = array())
    {
        $actorUserId = (int) $actorUserId;
        $targetUserId = (int) $targetUserId;
        $brandId = strtoupper(trim((string) $brandId));
        $branchId = trim((string) $branchId);
        if ($actorUserId <= 0 || $targetUserId <= 0 || $brandId === '' || $branchId === '') {
            return array(
                'ok' => false,
                'success' => false,
                'api_missing' => false,
                'reason_code' => 'INVALID_INPUT',
                'message' => 'Actor, target, brand and branch are required.',
            );
        }

        // Same in-process Factor membership path HRMS uses (no HTTP API key).
        try {
            $moduleKey = strtolower(trim((string) ($options['module_key'] ?? 'api_guide')));
            if ($moduleKey === '') {
                $moduleKey = 'api_guide';
            }
            $localOptions = array(
                'module_key' => $moduleKey,
                'module_admin_local' => !empty($options['module_admin_local']),
            );
            $result = (new \App\Services\Factor\FactorMembershipOnboardingService())
                ->ensureBranchMembership(
                    $actorUserId,
                    $targetUserId,
                    $brandId,
                    $branchId,
                    $localOptions
                );
            $ok = !empty($result['ok']);

            return array(
                'ok' => $ok,
                'success' => $ok,
                'changed' => !empty($result['changed']),
                'api_missing' => false,
                'reason_code' => (string) ($result['reason_code'] ?? ($ok ? 'MEMBERSHIP_CREATED' : 'MEMBERSHIP_ONBOARD_DENIED')),
                'message' => (string) ($result['message'] ?? ''),
                'status_code' => $ok ? 200 : 403,
                'path' => 'factor_membership_onboarding_local',
                'data' => is_array($result) ? $result : array(),
            );
        } catch (\Throwable $e) {
            log_message('error', 'API Guide Factor membership ensure unavailable: ' . $e->getMessage());

            return array(
                'ok' => false,
                'success' => false,
                'changed' => false,
                'api_missing' => false,
                'reason_code' => 'FACTOR_UNAVAILABLE',
                'message' => 'Factor company onboarding is unavailable.',
                'status_code' => 503,
                'data' => array(),
            );
        }
    }

    /**
     * Sales-style one-step onboarding: Factor checks membership, creates it
     * when the actor is allowed, then grants the module.
     *
     * @param int $actorUserId
     * @param int $targetUserId
     * @param string $brandId
     * @param string $branchId
     * @param string $moduleKey
     * @param string $accessLevel
     * @return array
     */
    public function onboardModuleUser($actorUserId, $targetUserId, $brandId, $branchId, $moduleKey, $accessLevel = 'viewer')
    {
        $actorUserId = (int) $actorUserId;
        $targetUserId = (int) $targetUserId;
        if ($actorUserId <= 0 || $targetUserId <= 0) {
            return array(
                'success' => false,
                'ok' => false,
                'http_ok' => false,
                'message' => 'Actor and target Factor users are required.',
                'data' => array(),
            );
        }

        // Same shared Factor workflow HRMS uses for directory grants (no API key).
        try {
            $moduleKey = strtolower(trim((string) $moduleKey));
            if ($moduleKey === '') {
                $moduleKey = 'api_guide';
            }
            $accessLevel = strtolower(trim((string) $accessLevel));
            if ($accessLevel === '') {
                $accessLevel = 'viewer';
            }

            $result = (new \App\Services\Factor\FactorModuleUserOnboardingService())->addToModule(
                $actorUserId,
                $targetUserId,
                strtoupper(trim((string) $brandId)),
                trim((string) $branchId),
                $moduleKey,
                array(
                    'access_level' => $accessLevel,
                    'module_admin_local' => 1,
                )
            );
            $ok = !empty($result['ok']) || !empty($result['success']);

            return array(
                'success' => $ok,
                'ok' => $ok,
                'http_ok' => true,
                'api_available' => true,
                'status_code' => $ok ? 200 : 403,
                'message' => (string) ($result['message'] ?? ''),
                'reason_code' => (string) ($result['reason_code'] ?? ''),
                'data' => is_array($result) ? $result : array(),
                'source' => 'factor_module_onboarding_local',
            );
        } catch (\Throwable $e) {
            log_message('error', 'API Guide Factor onboard unavailable: ' . $e->getMessage());

            return array(
                'success' => false,
                'ok' => false,
                'http_ok' => false,
                'api_available' => false,
                'status_code' => 503,
                'message' => 'Factor onboarding is unavailable.',
                'reason_code' => 'FACTOR_UNAVAILABLE',
                'data' => array(),
                'source' => 'factor_module_onboarding_local',
            );
        }
    }

    public function moduleAccessGrant(
        $actorUserId,
        $targetUserId,
        $brandId,
        $branchId,
        $moduleKey,
        $accessLevel = 'viewer'
    ) {
        $actorUserId = (int) $actorUserId;
        $targetUserId = (int) $targetUserId;
        if ($actorUserId <= 0 || $targetUserId <= 0) {
            return array(
                'success' => false,
                'http_ok' => false,
                'message' => 'Actor and target Factor users are required.',
                'data' => array(),
            );
        }

        // Prefer the shared Factor add-to-module workflow (membership + grant),
        // matching HRMS grantHrms — no HTTP API key.
        return $this->onboardModuleUser(
            $actorUserId,
            $targetUserId,
            $brandId,
            $branchId,
            $moduleKey,
            $accessLevel
        );
    }

    /**
     * Resolve active api_guide Factor grants for entry scope selection.
     *
     * @param int $userId
     * @return array{ok:bool,unavailable:bool,message:string,grants:array}
     */
    public function listActiveApiGuideGrants($userId)
    {
        $userId = (int) $userId;
        $listed = $this->moduleAccessList($userId, '');
        if (empty($listed['http_ok'])) {
            return array(
                'ok' => false,
                'unavailable' => true,
                'message' => 'Factor module-access API is unavailable.',
                'grants' => array(),
            );
        }
        if (empty($listed['success'])) {
            return array(
                'ok' => false,
                'unavailable' => false,
                'message' => (string) ($listed['message'] ?? 'Factor module grants could not be loaded.'),
                'grants' => array(),
            );
        }

        $data = is_array($listed['data'] ?? null) ? $listed['data'] : array();
        // Factor may return other modules in authorized[] while api_guide only
        // appears in access[] (e.g. All-branches / blank-branch grants that fail
        // Factor's combined authorized projection). Always merge both lists.
        $rows = array();
        if (!empty($data['access']) && is_array($data['access'])) {
            foreach ($data['access'] as $row) {
                $rows[] = $row;
            }
        }
        if (!empty($data['authorized']) && is_array($data['authorized'])) {
            foreach ($data['authorized'] as $row) {
                $rows[] = $row;
            }
        }

        $grants = array();
        $seen = array();
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $key = strtolower(trim((string) ($row['module_key'] ?? '')));
            $status = strtolower(trim((string) ($row['access_status'] ?? 'active')));
            if ($key !== 'api_guide') {
                continue;
            }
            if ($status !== '' && $status !== 'active') {
                continue;
            }
            $brandId = strtoupper(trim((string) ($row['brand_id'] ?? '')));
            $branchId = trim((string) ($row['branch_id'] ?? ''));
            if ($brandId === '') {
                continue;
            }
            $dedupe = $brandId . '|' . strtolower($branchId);
            if (isset($seen[$dedupe])) {
                // Prefer authorized projection metadata when both sources match.
                if ($grants[$seen[$dedupe]]['brand_name'] === '' && trim((string) ($row['brand_name'] ?? '')) !== '') {
                    $grants[$seen[$dedupe]]['brand_name'] = (string) $row['brand_name'];
                }
                continue;
            }
            $seen[$dedupe] = count($grants);
            $grants[] = array(
                'brand_id' => $brandId,
                'brand_code' => strtoupper(trim((string) ($row['brand_code'] ?? $brandId))),
                'brand_name' => (string) ($row['brand_name'] ?? ''),
                'branch_id' => $branchId,
                'module_key' => 'api_guide',
                'access_level' => strtolower(trim((string) ($row['access_level'] ?? ''))),
                'access_status' => 'active',
                'grant_id' => (int) ($row['grant_id'] ?? ($row['id'] ?? 0)),
            );
        }

        return array(
            'ok' => true,
            'unavailable' => false,
            'message' => 'OK',
            'grants' => $grants,
        );
    }

    /**
     * @param string $method
     * @param string $path
     * @param array $payload
     * @param array $extraHeaders
     * @return array
     */
    protected function request($method, $path, array $payload = array(), array $extraHeaders = array(), $useCache = false)
    {
        $method = strtoupper(trim((string) $method));
        $path = (string) $path;
        $cacheKey = $useCache ? $this->cacheKey($method, $path, $payload) : '';
        if ($cacheKey !== '') {
            $cached = $this->readCaches($cacheKey);
            if ($cached !== null) {
                return $cached;
            }
        }

        // Reads: same in-process Factor path as Procurement ModuleFactorIdentityAccessService.
        // Do not call Factor HTTP or require writable secrets files for portal entry.
        if (!$this->isMutatingFactorPath($path)) {
            $local = $this->localProcessRequest($method, $path, $payload);
            if ($cacheKey !== '') {
                $this->writeCaches($cacheKey, $local);
            }

            return $local;
        }

        // Mutations only: authenticated Factor HTTP when a key is configured.
        if ($this->apiKey === '') {
            $missing = $this->unavailableResult('Factor API key is required for grant/onboard.');
            if ($cacheKey !== '') {
                $this->writeCaches($cacheKey, $missing);
            }

            return $missing;
        }

        $primary = $this->baseUrl . '/' . ltrim($path, '/');
        $result = $this->curlJson($method, $primary, $payload, $extraHeaders);

        if (
            (empty($result['http_ok']) || (int) ($result['status_code'] ?? 0) === 404)
            && strpos($path, 'grant') === false
        ) {
            $legacy = $this->legacyAdapterUrl($path);
            if ($legacy !== '') {
                $legacyPayload = $payload;
                if (strpos($path, 'list') !== false) {
                    $legacyPayload['action'] = 'list';
                } elseif (strpos($path, 'check') !== false || strpos($path, 'identity') !== false) {
                    $legacyPayload['action'] = isset($legacyPayload['action'])
                        ? $legacyPayload['action']
                        : (strpos($path, 'identity') !== false ? 'lookup' : 'check');
                }
                $fallback = $this->curlJson($method, $legacy, $legacyPayload, $extraHeaders);
                if (!empty($fallback['http_ok']) || !empty($fallback['api_available'])) {
                    $result = $fallback;
                }
            }
        }

        if ($cacheKey !== '') {
            $this->writeCaches($cacheKey, $result);
        }

        return $result;
    }

    /**
     * Grant / onboard / ensure need Factor HTTP. Everything else is local.
     *
     * @param string $path
     * @return bool
     */
    protected function isMutatingFactorPath($path)
    {
        $path = strtolower(trim((string) $path, '/'));

        return strpos($path, 'grant') !== false
            || strpos($path, 'onboard') !== false
            || strpos($path, 'ensure') !== false;
    }

    /**
     * @param string $method
     * @param string $url
     * @param array $payload
     * @param array $extraHeaders
     * @return array
     */
    protected function curlJson($method, $url, array $payload, array $extraHeaders = array())
    {
        $body = json_encode($payload);
        if ($body === false) {
            $body = '{}';
        }

        $headers = array_merge(array(
            'Content-Type: application/json',
            'Accept: application/json',
            'X-API-Key: ' . $this->apiKey,
        ), $extraHeaders);

        $ch = curl_init($url);
        if ($ch === false) {
            return array(
                'success' => false,
                'http_ok' => false,
                'api_available' => false,
                'status_code' => 0,
                'message' => 'Unable to start Factor API request.',
                'data' => array(),
                'source' => 'api_guide_factor_client',
            );
        }

        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $this->connectTimeout);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        if ($method !== 'GET') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $this->verifySsl);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $this->verifySsl ? 2 : 0);

        $raw = curl_exec($ch);
        $errno = curl_errno($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno !== 0 || !is_string($raw)) {
            return array(
                'success' => false,
                'http_ok' => false,
                'api_available' => false,
                'status_code' => $status,
                'message' => 'Factor API request failed.',
                'data' => array(),
                'source' => 'api_guide_factor_client',
            );
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            $decoded = array();
        }

        return array(
            'success' => !empty($decoded['success']),
            'http_ok' => $status >= 200 && $status < 300,
            'api_available' => $status > 0 && $status !== 404,
            'status_code' => $status,
            'message' => (string) ($decoded['message'] ?? ''),
            'data' => is_array($decoded['data'] ?? null) ? $decoded['data'] : array(),
            'source' => (string) ($decoded['source'] ?? 'factor_api'),
            'raw' => $decoded,
        );
    }

    /**
     * @param array<string,array{path:string,payload:array}> $pending
     * @return array<string,array>
     */
    protected function curlJsonMulti(array $pending)
    {
        $out = array();
        if ($pending === array()) {
            return $out;
        }
        if (!function_exists('curl_multi_init') || count($pending) === 1) {
            foreach ($pending as $label => $meta) {
                $path = (string) ($meta['path'] ?? '');
                $payload = isset($meta['payload']) && is_array($meta['payload']) ? $meta['payload'] : array();
                $out[$label] = $this->request('POST', $path, $payload, array(), false);
            }

            return $out;
        }

        $mh = curl_multi_init();
        if ($mh === false) {
            foreach ($pending as $label => $meta) {
                $out[$label] = $this->unavailableResult('Unable to start Factor API request.');
            }

            return $out;
        }

        $handles = array();
        foreach ($pending as $label => $meta) {
            $path = (string) ($meta['path'] ?? '');
            $payload = isset($meta['payload']) && is_array($meta['payload']) ? $meta['payload'] : array();
            $url = $this->baseUrl . '/' . ltrim($path, '/');
            $body = json_encode($payload);
            if ($body === false) {
                $body = '{}';
            }
            $ch = curl_init($url);
            if ($ch === false) {
                $out[$label] = $this->unavailableResult('Unable to start Factor API request.');
                continue;
            }
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $this->connectTimeout);
            curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array(
                'Content-Type: application/json',
                'Accept: application/json',
                'X-API-Key: ' . $this->apiKey,
            ));
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $this->verifySsl);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $this->verifySsl ? 2 : 0);
            curl_multi_add_handle($mh, $ch);
            $handles[$label] = array('ch' => $ch, 'path' => $path, 'payload' => $payload);
        }

        $running = null;
        do {
            $status = curl_multi_exec($mh, $running);
            if ($running > 0) {
                curl_multi_select($mh, 0.2);
            }
        } while ($running > 0 && $status === CURLM_OK);

        foreach ($handles as $label => $item) {
            $ch = $item['ch'];
            $raw = curl_multi_getcontent($ch);
            $errno = curl_errno($ch);
            $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);

            if ($errno !== 0 || !is_string($raw)) {
                // Primary failed/unavailable — try legacy adapter once (same as request()).
                $legacy = $this->legacyAdapterUrl($item['path']);
                if ($legacy !== '') {
                    $legacyPayload = $item['payload'];
                    $path = strtolower((string) $item['path']);
                    if (strpos($path, 'list') !== false) {
                        $legacyPayload['action'] = 'list';
                    } elseif (strpos($path, 'check') !== false || strpos($path, 'identity') !== false) {
                        $legacyPayload['action'] = strpos($path, 'identity') !== false ? 'lookup' : 'check';
                    }
                    $out[$label] = $this->curlJson('POST', $legacy, $legacyPayload);
                    continue;
                }
                $out[$label] = $this->unavailableResult('Factor API request failed.');
                continue;
            }

            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                $decoded = array();
            }
            $result = array(
                'success' => !empty($decoded['success']),
                'http_ok' => $statusCode >= 200 && $statusCode < 300,
                'api_available' => $statusCode > 0 && $statusCode !== 404,
                'status_code' => $statusCode,
                'message' => (string) ($decoded['message'] ?? ''),
                'data' => is_array($decoded['data'] ?? null) ? $decoded['data'] : array(),
                'source' => (string) ($decoded['source'] ?? 'factor_api'),
                'raw' => $decoded,
            );
            if (
                (empty($result['http_ok']) || $statusCode === 404)
                && strpos($item['path'], 'grant') === false
            ) {
                $legacy = $this->legacyAdapterUrl($item['path']);
                if ($legacy !== '') {
                    $legacyPayload = $item['payload'];
                    $path = strtolower((string) $item['path']);
                    if (strpos($path, 'list') !== false) {
                        $legacyPayload['action'] = 'list';
                    } else {
                        $legacyPayload['action'] = 'check';
                    }
                    $fallback = $this->curlJson('POST', $legacy, $legacyPayload);
                    if (!empty($fallback['http_ok']) || !empty($fallback['api_available'])) {
                        $result = $fallback;
                    }
                }
            }
            $out[$label] = $result;
        }
        curl_multi_close($mh);

        return $out;
    }

    protected function cacheKey($method, $path, array $payload)
    {
        return strtoupper(trim((string) $method)) . '|' . strtolower(trim((string) $path, '/')) . '|' . sha1(json_encode($payload));
    }

    /**
     * @param string $key
     * @return array|null
     */
    protected function readCaches($key)
    {
        $key = (string) $key;
        if ($key === '') {
            return null;
        }
        if (isset(self::$requestMemo[$key]) && is_array(self::$requestMemo[$key])) {
            return self::$requestMemo[$key];
        }
        try {
            if (!class_exists('\Config\Services', false) && !class_exists('\Config\Services')) {
                return null;
            }
            $session = \Config\Services::session();
            $bag = $session->get('ag_factor_http_cache');
            if (!is_array($bag) || empty($bag[$key]) || !is_array($bag[$key])) {
                return null;
            }
            $expires = (int) ($bag[$key]['expires'] ?? 0);
            if ($expires < time() || !isset($bag[$key]['result']) || !is_array($bag[$key]['result'])) {
                return null;
            }

            self::$requestMemo[$key] = $bag[$key]['result'];

            return $bag[$key]['result'];
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * @param string $key
     * @param array $result
     * @return void
     */
    protected function writeCaches($key, array $result)
    {
        $key = (string) $key;
        if ($key === '') {
            return;
        }
        // Never cache hard transport failures for long — but memoize within the request.
        self::$requestMemo[$key] = $result;
        if (empty($result['http_ok']) && empty($result['api_available'])) {
            return;
        }
        try {
            if (!class_exists('\Config\Services', false) && !class_exists('\Config\Services')) {
                return;
            }
            $session = \Config\Services::session();
            $bag = $session->get('ag_factor_http_cache');
            if (!is_array($bag)) {
                $bag = array();
            }
            // Cap bag size so session payloads stay small.
            if (count($bag) > 40) {
                $bag = array_slice($bag, -20, null, true);
            }
            $bag[$key] = array(
                'expires' => time() + (int) $this->cacheTtlSeconds,
                'result' => $result,
            );
            $session->set('ag_factor_http_cache', $bag);
        } catch (\Throwable $e) {
        }
    }

    protected function unavailableResult($message)
    {
        return array(
            'success' => false,
            'http_ok' => false,
            'api_available' => false,
            'status_code' => 0,
            'message' => (string) $message,
            'data' => array(),
            'source' => 'api_guide_factor_client',
        );
    }

    /**
     * Same-server Factor reads without an HTTP API key.
     *
     * @param string $method
     * @param string $path
     * @param array $payload
     * @return array
     */
    protected function localProcessRequest($method, $path, array $payload)
    {
        unset($method);
        $path = strtolower(trim((string) $path, '/'));
        $userId = (int) ($payload['user_id'] ?? ($payload['factor_user_id'] ?? 0));
        $brandId = strtoupper(trim((string) ($payload['brand_id'] ?? ($payload['brand_code'] ?? ''))));
        $branchId = trim((string) ($payload['branch_id'] ?? ($payload['branch_code'] ?? '')));
        $moduleKey = strtolower(trim((string) ($payload['module_key'] ?? ($payload['module'] ?? ''))));

        try {
            if ($path === 'identity' || $path === 'identity/lookup') {
                $gate = \App\Services\Factor\FactorModuleGate::lookup($userId, (string) ($payload['email'] ?? ''));
                return $this->normalizeLocalGateResult($gate);
            }

            if ($path === 'membership' || $path === 'membership/check') {
                $gate = \App\Services\Factor\FactorModuleGate::membership($userId, $brandId, $branchId);
                return $this->normalizeLocalGateResult($gate);
            }

            if ($path === 'membership/list') {
                $gate = \App\Services\Factor\FactorModuleGate::memberships($userId);
                return $this->normalizeLocalGateResult($gate);
            }

            if ($path === 'module-access' || $path === 'module-access/check') {
                if ($moduleKey === '') {
                    $moduleKey = 'api_guide';
                }
                // api_guide grants live in user_module_access. Use the access
                // service, not the launch JSON overlay path.
                $decision = (new \App\Services\Factor\FactorModuleAccessService())->check(
                    $userId,
                    $brandId,
                    $branchId,
                    $moduleKey
                );

                return array(
                    'success' => true,
                    'http_ok' => true,
                    'api_available' => true,
                    'status_code' => 200,
                    'message' => (string) ($decision['message'] ?? ''),
                    'data' => is_array($decision) ? $decision : array(),
                    'denial_reason' => (string) ($decision['denial_reason'] ?? ''),
                    'source' => 'factor_module_access_local',
                );
            }

            if ($path === 'module-access/list') {
                $service = new \App\Services\Factor\FactorModuleAccessService();
                // Entry needs grant rows from user_module_access. listAuthorized()
                // re-checks every grant (membership + entitlement) and must not
                // make the whole list unavailable when one projection fails.
                $access = $service->listGrants($userId, $brandId);
                $authorized = array();
                try {
                    $authorized = $service->listAuthorized($userId);
                } catch (\Throwable $authorizedError) {
                    log_message(
                        'error',
                        'API Guide Factor listAuthorized failed: ' . $authorizedError->getMessage()
                    );
                    $authorized = array();
                }

                return array(
                    'success' => true,
                    'http_ok' => true,
                    'api_available' => true,
                    'status_code' => 200,
                    'message' => 'Module grants loaded.',
                    'data' => array(
                        'user_id' => $userId,
                        'brand_id' => $brandId,
                        'access' => is_array($access) ? $access : array(),
                        'authorized' => is_array($authorized) ? $authorized : array(),
                    ),
                    'source' => 'factor_module_access_local',
                );
            }

            if ($path === 'ownership/check') {
                $data = (new \App\Services\Factor\FactorOwnershipService())->decide($userId, $brandId);

                return array(
                    'success' => true,
                    'http_ok' => true,
                    'api_available' => true,
                    'status_code' => 200,
                    'message' => !empty($data['is_current_owner'])
                        ? 'Current brand owner confirmed.'
                        : 'This user is not the current brand owner.',
                    'data' => is_array($data) ? $data : array(),
                    'source' => 'factor_ownership_local',
                );
            }
        } catch (\Throwable $e) {
            log_message('error', 'API Guide Factor local authorization failed: ' . $e->getMessage());

            return $this->unavailableResult('Factor local authorization is unavailable.');
        }

        return $this->unavailableResult('Factor local route is not available for this request.');
    }

    /**
     * @param array $gate
     * @return array
     */
    protected function normalizeLocalGateResult(array $gate)
    {
        $available = array_key_exists('api_available', $gate)
            ? !empty($gate['api_available'])
            : true;
        $status = (int) ($gate['status_code'] ?? ($available ? 200 : 503));
        $httpOk = $available && $status >= 200 && $status < 500;

        return array(
            'success' => !empty($gate['success']),
            'http_ok' => $httpOk,
            'api_available' => $available,
            'status_code' => $status > 0 ? $status : ($available ? 200 : 0),
            'message' => (string) ($gate['message'] ?? ''),
            'data' => isset($gate['data']) && is_array($gate['data']) ? $gate['data'] : array(),
            'denial_reason' => (string) ($gate['denial_reason'] ?? ''),
            'source' => (string) ($gate['source'] ?? 'factor_module_gate'),
        );
    }

    /**
     * Company software entitlement without Control Center HTTP or API key.
     *
     * @param int $actorUserId
     * @param string $brandId
     * @param string $branchId
     * @param string $moduleKey
     * @return array
     */
    protected function localCompanyModuleEntitlement($actorUserId, $brandId, $branchId, $moduleKey)
    {
        try {
            // Company subscription is brand-scoped. Do not fail the probe when the
            // session branch does not match a brand-wide api_guide grant branch.
            $gate = (new \App\Services\Factor\FactorModuleAccessService())->check(
                (int) $actorUserId,
                $brandId,
                '',
                'api_guide'
            );
            $checks = isset($gate['checks']) && is_array($gate['checks']) ? $gate['checks'] : array();
            $reason = (string) ($gate['denial_reason'] ?? '');
            $actorAuthorized = !empty($gate['allowed'])
                || (
                    !empty($checks['identity'])
                    && !empty($checks['membership'])
                    && !empty($checks['grant'])
                    && $reason === 'access_denied_brand_entitlement_missing'
                );
            $resolvedBrand = strtoupper(trim((string) ($gate['brand_id'] ?? $brandId)));
            if ($resolvedBrand === '') {
                $resolvedBrand = $brandId;
            }
            if (!$actorAuthorized) {
                // Brand membership + an active api_guide grant (any branch).
                $membership = \App\Services\Factor\FactorModuleGate::membership(
                    (int) $actorUserId,
                    $brandId,
                    ''
                );
                $membershipData = isset($membership['data']) && is_array($membership['data'])
                    ? $membership['data']
                    : array();
                $hasApiGuideGrant = false;
                $grants = (new \App\Services\Factor\FactorModuleAccessService())->listGrants(
                    (int) $actorUserId,
                    $brandId
                );
                foreach ($grants as $grantRow) {
                    if (!is_array($grantRow)) {
                        continue;
                    }
                    $grantKey = strtolower(trim((string) ($grantRow['module_key'] ?? '')));
                    $grantStatus = strtolower(trim((string) ($grantRow['access_status'] ?? 'active')));
                    if ($grantKey === 'api_guide' && ($grantStatus === '' || $grantStatus === 'active')) {
                        $hasApiGuideGrant = true;
                        break;
                    }
                }
                if (empty($membershipData['belongs']) || !$hasApiGuideGrant) {
                    return array(
                        'success' => false,
                        'http_ok' => false,
                        'api_available' => true,
                        'status_code' => 403,
                        'message' => trim((string) ($gate['message'] ?? '')) !== ''
                            ? (string) $gate['message']
                            : 'This Factor user is not authorized for that company.',
                        'data' => array(),
                        'source' => 'control_center_company_entitlement_local',
                    );
                }
                $resolvedBrand = strtoupper(trim((string) ($membershipData['brand_id'] ?? $brandId)));
                if ($resolvedBrand === '') {
                    $resolvedBrand = $brandId;
                }
            }

            if (!class_exists('\\App\\Models\\ControlCenter\\ControlCenterModel')) {
                return $this->unavailableResult('Control Center subscription data is unavailable.');
            }

            // Same helpers the Control Center HTTP entitlement controller loads.
            // Without them, subscription JSON decode / branch normalize fall open empty.
            if (function_exists('helper')) {
                helper('control_center');
            }

            $model = new \App\Models\ControlCenter\ControlCenterModel();
            $subscriptionBranch = function_exists('control_center_normalize_branch_id')
                ? control_center_normalize_branch_id($branchId)
                : $branchId;

            // Catalogue keys (sales/crm/hr) and Factor plan keys (sales_crm/hrms)
            // must both resolve to the same company subscription row.
            $keysToTry = array();
            $hierarchy = new APIGuideSoftwareHierarchy();
            foreach ($hierarchy->equivalentSoftwareKeys($moduleKey) as $alias) {
                $alias = strtolower(trim((string) $alias));
                if ($alias !== '') {
                    $keysToTry[$alias] = true;
                }
            }
            $entitlementKey = strtolower(trim((string) $hierarchy->entitlementKey($moduleKey)));
            if ($entitlementKey !== '') {
                $keysToTry[$entitlementKey] = true;
            }
            $keysToTry[$moduleKey] = true;

            $subscription = array();
            $matchedKey = $moduleKey;
            foreach (array_keys($keysToTry) as $tryKey) {
                $found = $model->findActiveModuleSubscription(
                    $resolvedBrand,
                    $tryKey,
                    $subscriptionBranch
                );
                if (!empty($found['id'])) {
                    $subscription = $found;
                    $matchedKey = $tryKey;
                    break;
                }
            }
            $entitled = !empty($subscription['id']);

            return array(
                'success' => true,
                'http_ok' => true,
                'api_available' => true,
                'status_code' => 200,
                'message' => $entitled
                    ? 'Brand is entitled to this module.'
                    : 'Brand is not entitled to this module.',
                'data' => array(
                    'entitled' => $entitled,
                    'scope' => 'company',
                    'personal_subscription_required' => false,
                    'brand_id' => $resolvedBrand,
                    'branch_id' => $subscriptionBranch,
                    'module_key' => $matchedKey,
                    'requested_module_key' => $moduleKey,
                    'actor_user_id' => (int) $actorUserId,
                    'subscription' => is_array($subscription) ? $subscription : array(),
                ),
                'source' => 'control_center_company_entitlement_local',
            );
        } catch (\Throwable $e) {
            return $this->unavailableResult('Control Center subscription data is unavailable.');
        }
    }

    protected function defaultBaseUrl()
    {
        $env = getenv('FACTOR_API_BASE_URL');
        if (is_string($env) && trim($env) !== '') {
            return rtrim(trim($env), '/');
        }

        // Prefer CI Factor routes (includes ownership + grant). Legacy AMPPS
        // adapters under /API/V1/Factor/*.php remain as fallbacks for checks.
        return 'http://localhost/index.php/api/v1/factor';
    }

    /**
     * Map CI Factor path to legacy AMPPS adapter when CI returns 404.
     *
     * @param string $path
     * @return string
     */
    protected function legacyAdapterUrl($path)
    {
        $path = strtolower(trim((string) $path, '/'));
        $map = array(
            'identity' => 'identity.php',
            'identity/lookup' => 'identity.php',
            'membership' => 'membership.php',
            'membership/check' => 'membership.php',
            'module-access' => 'module-access.php',
            'module-access/check' => 'module-access.php',
            'module-access/list' => 'module-access.php',
        );
        if (!isset($map[$path])) {
            return '';
        }

        return 'http://localhost/API/V1/Factor/' . $map[$path];
    }

    protected function loadApiKey()
    {
        if (class_exists('\\App\\Services\\Factor\\FactorSharedCredentials')) {
            $key = \App\Services\Factor\FactorSharedCredentials::mainUserApiKey();
            if ($key !== '') {
                return $key;
            }
        }
        $env = getenv('MAIN_USER_API_KEY') ?: getenv('FACTOR_API_KEY');
        if (is_string($env) && trim($env) !== '') {
            return trim($env);
        }

        return '';
    }
}
