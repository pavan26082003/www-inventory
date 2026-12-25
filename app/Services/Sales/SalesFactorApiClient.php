<?php

namespace App\Services\Sales;

use App\Services\Factor\FactorActorProof;
use App\Services\Factor\FactorSharedCredentials;

/**
 * Sales calls the Factor HTTP APIs. It does not open factor_db2
 * and does not call Factor service classes for the data.
 * PHP 7.4.33 compatible.
 */
class SalesFactorApiClient
{
    /** @var string */
    protected $baseUrl = '';
    /** @var string */
    protected $usersUrl = '';
    /** @var string */
    protected $apiKey = '';
    /** @var int */
    protected $timeout = 15;
    /** @var array<string,array<string,mixed>> */
    private static $requestMemo = array();
    /** @var array<int,array<string,mixed>> */
    public static $trace = array();

    public function __construct()
    {
        $host = isset($_SERVER['HTTP_HOST']) ? trim((string) $_SERVER['HTTP_HOST']) : 'localhost';
        $https = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
        $origin = ($https ? 'https' : 'http') . '://' . ($host !== '' ? $host : 'localhost');
        $configured = getenv('FACTOR_CI_API_BASE_URL');
        $this->baseUrl = rtrim(is_string($configured) && trim($configured) !== ''
            ? trim($configured)
            : ($origin . '/index.php/api/v1/factor'), '/');
        $this->usersUrl = rtrim($origin, '/') . '/API/V1/Factor/users.php';
        $this->apiKey = FactorSharedCredentials::mainUserApiKey();
        if ($this->apiKey === '') {
            $this->apiKey = trim((string) (getenv('MAIN_USER_API_KEY') ?: getenv('FACTOR_API_KEY') ?: ''));
        }
        $this->timeout = max(1, (int) (getenv('MAIN_USER_API_TIMEOUT') ?: 15));
    }

    /**
     * @return array<string,mixed>
     */
    public function lookupIdentity($userId = 0, $email = '')
    {
        $response = $this->post('identity', array(
            'user_id' => (int) $userId,
            'email' => strtolower(trim((string) $email)),
        ));
        if (empty($response['api_available'])) {
            return $response;
        }
        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
        $response['data'] = $data;
        $response['success'] = !empty($data['exists']);
        return $response;
    }

    /**
     * @return array<string,mixed>
     */
    public function lookupUser($userId)
    {
        $response = $this->lookupIdentity((int) $userId, '');
        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
        return !empty($data['id']) ? $data : array();
    }

    /**
     * @return array<string,mixed>
     */
    public function lookupByEmail($email)
    {
        $response = $this->lookupIdentity(0, (string) $email);
        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
        return !empty($data['id']) ? $data : array();
    }

    /**
     * One HTTP call for a page of display names. Empty when Factor or authorization fails.
     *
     * @param array<int,int> $userIds
     * @return array<int,string>
     */
    public function lookupDisplayNames($actorUserId, $brandId, $branchId, array $userIds)
    {
        $actorUserId = (int) $actorUserId;
        $brandId = strtoupper(trim((string) $brandId));
        $names = array();
        if ($actorUserId <= 0 || $brandId === '') {
            return $names;
        }
        $ids = array();
        foreach ($userIds as $userId) {
            $userId = (int) $userId;
            if ($userId > 0) {
                $ids[$userId] = $userId;
            }
        }
        $ids = array_values($ids);
        if (!$ids) {
            return $names;
        }
        foreach (array_chunk($ids, 200) as $chunk) {
            $response = $this->post('identity/labels', array(
                'user_id' => $actorUserId,
                'brand_id' => $brandId,
                'branch_id' => (string) $branchId,
                'module_key' => 'sales_crm',
                'user_ids' => array_values($chunk),
            ), array(
                'X-Factor-Actor-Proof: ' . FactorActorProof::issue($actorUserId),
            ));
            if (empty($response['api_available']) || empty($response['success'])) {
                continue;
            }
            $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
            $labels = isset($data['labels']) && is_array($data['labels']) ? $data['labels'] : array();
            foreach ($labels as $label) {
                if (!is_array($label)) {
                    continue;
                }
                $id = (int) ($label['user_id'] ?? 0);
                $name = trim((string) ($label['display_name'] ?? ''));
                if ($id > 0 && $name !== '') {
                    $names[$id] = $name;
                }
            }
        }
        return $names;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function searchUsers($search)
    {
        $response = $this->request($this->usersUrl, array(
            'action' => 'users',
            'search' => trim((string) $search),
            'limit' => 25,
        ), array());
        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
        $users = isset($data['users']) && is_array($data['users']) ? $data['users'] : array();
        return $users;
    }

    /**
     * @return array<string,mixed>
     */
    public function listBranches($userId, $brandId)
    {
        $response = $this->post('membership/branches', array(
            'user_id' => (int) $userId,
            'brand_id' => (string) $brandId,
        ));
        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
        if (empty($response['api_available'])) {
            return array(
                'ok' => false,
                'branches' => array(),
                'message' => (string) ($response['message'] ?? 'Factor branch API is unavailable.'),
            );
        }
        return array(
            'ok' => !empty($data['ok']),
            'branches' => isset($data['branches']) && is_array($data['branches']) ? $data['branches'] : array(),
            'message' => (string) ($data['message'] ?? $response['message'] ?? ''),
        );
    }

    /**
     * @return array<string,mixed>
     */
    public function authorizeModule($userId, $brandId, $branchId, $moduleKey)
    {
        $response = $this->post('membership/authorize', array(
            'user_id' => (int) $userId,
            'brand_id' => (string) $brandId,
            'branch_id' => (string) $branchId,
            'module_key' => (string) $moduleKey,
        ), array(
            'X-Factor-Actor-Proof: ' . FactorActorProof::issue((int) $userId),
        ));
        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
        if (empty($response['api_available']) || empty($response['success'])) {
            $data['allowed'] = false;
            if (empty($data['message'])) {
                $data['message'] = (string) ($response['message'] ?? 'Factor authorization API is unavailable.');
            }
        }
        return $data;
    }

    /**
     * Authoritative module entry. A successful GET decision is reused for 60 seconds
     * for the same actor, brand, branch, and module. Denials are not cached.
     * Pass $fresh true on create, update, and delete so those calls ask Factor again.
     *
     * @return array<string,mixed>
     */
    public function authorizeEntry($userId, $email, $brandId, $branchId, $moduleKey, $fresh = false)
    {
        $userId = (int) $userId;
        $brandId = strtoupper(trim((string) $brandId));
        $branchId = trim((string) $branchId);
        $moduleKey = strtolower(trim((string) $moduleKey));
        $cacheKey = $userId . '|' . $brandId . '|' . strtolower($branchId) . '|' . $moduleKey;
        if (isset(self::$requestMemo[$cacheKey])) {
            return self::$requestMemo[$cacheKey];
        }
        if (!$fresh) {
            $cached = $this->cachedEntry($cacheKey);
            if ($cached) {
                self::$requestMemo[$cacheKey] = $cached;
                return $cached;
            }
        }
        $response = $this->post('module-access/authorize', array(
            'user_id' => $userId,
            'email' => strtolower(trim((string) $email)),
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'module_key' => $moduleKey,
        ), array(
            'X-Factor-Actor-Proof: ' . FactorActorProof::issue($userId),
        ));
        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
        if (empty($response['api_available'])) {
            return array(
                'allowed' => false,
                'denial_reason' => 'factor_api_unavailable',
                'message' => (string) ($response['message'] ?? 'Factor authorization API is unavailable.'),
                'diagnostic' => $this->failureDetail($response),
            );
        }
        if (empty($data['allowed'])) {
            $data['allowed'] = false;
            if (empty($data['denial_reason'])) {
                $data['denial_reason'] = 'MODULE_ACCESS_DENIED';
            }
            if (empty($data['message'])) {
                $data['message'] = (string) ($response['message'] ?? 'Access denied.');
            }
            $detail = $this->failureDetail($response);
            if ($detail) {
                $data['diagnostic'] = $detail;
            }
            $this->forgetEntry($cacheKey);
            self::$requestMemo[$cacheKey] = $data;
            return $data;
        }
        $this->storeEntry($cacheKey, $data);
        self::$requestMemo[$cacheKey] = $data;
        return $data;
    }

    /**
     * @return array<string,mixed>|null
     */
    private function cachedEntry($cacheKey)
    {
        if (!function_exists('session')) {
            return null;
        }
        try {
            $bag = session()->get('sales_factor_entry');
        } catch (\Throwable $e) {
            return null;
        }
        if (!is_array($bag) || (string) ($bag['key'] ?? '') !== $cacheKey) {
            return null;
        }
        if ((int) ($bag['expires'] ?? 0) < time() || empty($bag['decision']['allowed'])) {
            return null;
        }
        return $bag['decision'];
    }

    private function forgetEntry($cacheKey)
    {
        if (!function_exists('session')) {
            return;
        }
        try {
            $bag = session()->get('sales_factor_entry');
            if (is_array($bag) && (string) ($bag['key'] ?? '') === $cacheKey) {
                session()->remove('sales_factor_entry');
            }
        } catch (\Throwable $e) {
            return;
        }
    }

    /**
     * @param array<string,mixed> $decision
     */
    private function storeEntry($cacheKey, array $decision)
    {
        if (!function_exists('session')) {
            return;
        }
        try {
            session()->set('sales_factor_entry', array(
                'key' => $cacheKey,
                'expires' => time() + 60,
                'decision' => $decision,
            ));
        } catch (\Throwable $e) {
            return;
        }
    }

    /**
     * @return array<string,mixed>
     */
    public function checkModuleAccess($userId, $brandId, $moduleKey, $branchId = '')
    {
        $response = $this->post('module-access/check', array(
            'user_id' => (int) $userId,
            'brand_id' => (string) $brandId,
            'branch_id' => (string) $branchId,
            'module_key' => (string) $moduleKey,
        ));
        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
        if (empty($response['api_available'])) {
            return array('allowed' => false, 'message' => (string) ($response['message'] ?? 'Factor module API is unavailable.'));
        }
        return $data;
    }

    public function isCurrentOwner($userId, $brandId)
    {
        $response = $this->post('ownership/check', array(
            'user_id' => (int) $userId,
            'brand_id' => (string) $brandId,
        ));
        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
        return !empty($response['api_available']) && !empty($data['is_current_owner']);
    }

    /**
     * @return array<string,mixed>
     */
    public function checkMembership($userId, $brandId, $branchId = '')
    {
        $response = $this->post('membership/check', array(
            'user_id' => (int) $userId,
            'brand_id' => (string) $brandId,
            'branch_id' => (string) $branchId,
        ));
        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
        if (empty($response['api_available'])) {
            return array('belongs' => false, 'message' => (string) ($response['message'] ?? 'Factor membership API is unavailable.'));
        }
        return $data;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function listModuleAccess($userId, $brandId = '')
    {
        $result = $this->listModuleAccessResult($userId, $brandId);
        return $result['access'];
    }

    /**
     * @return array{ok:bool,access:array<int,array<string,mixed>>,message:string}
     */
    public function listModuleAccessResult($userId, $brandId = '')
    {
        $response = $this->post('module-access/list', array(
            'user_id' => (int) $userId,
            'brand_id' => (string) $brandId,
        ));
        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
        $rows = isset($data['access']) && is_array($data['access']) ? $data['access'] : array();
        return array(
            'ok' => !empty($response['api_available']) && !empty($response['success']),
            'access' => $rows,
            'message' => (string) ($response['message'] ?? ''),
            'diagnostic' => $this->failureDetail($response),
        );
    }

    /**
     * @param array<string,mixed> $options
     * @return array<string,mixed>
     */
    public function grantModule($actorUserId, $userId, $brandId, $branchId, $moduleKey, array $options = array())
    {
        $response = $this->post('module-users/onboard', array(
            'user_id' => (int) $userId,
            'brand_id' => (string) $brandId,
            'branch_id' => (string) $branchId,
            'module_key' => (string) $moduleKey,
            'access_level' => (string) ($options['access_level'] ?? 'viewer'),
            'module_admin_local' => !empty($options['module_admin_local']),
        ), array(
            'X-Factor-Actor-Proof: ' . FactorActorProof::issue((int) $actorUserId),
        ));
        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
        if (!empty($data['ok']) || !empty($data['success'])) {
            $data['ok'] = true;
            return $data;
        }
        return array(
            'ok' => false,
            'message' => (string) ($data['message'] ?? $response['message'] ?? 'Factor did not grant Sales/CRM.'),
        );
    }

    /**
     * @return array<string,mixed>
     */
    public function revokeModule($actorUserId, $userId, $brandId, $branchId, $moduleKey)
    {
        $response = $this->post('module-access/revoke', array(
            'user_id' => (int) $userId,
            'brand_id' => (string) $brandId,
            'branch_id' => (string) $branchId,
            'module_key' => (string) $moduleKey,
        ), array(
            'X-Factor-Actor-Proof: ' . FactorActorProof::issue((int) $actorUserId),
        ));
        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
        return array(
            'ok' => !empty($response['api_available']) && (!empty($data['success']) || !empty($response['success'])),
            'message' => (string) ($data['message'] ?? $response['message'] ?? ''),
        );
    }

    /**
     * @return array<string,mixed>
     */
    public function brandProfile($userId, $brandId)
    {
        $response = $this->request($this->baseUrl . '/brand-profile', array(
            'user_id' => (int) $userId,
            'brand_id' => (string) $brandId,
        ), array());
        if (empty($response['api_available']) || empty($response['success'])) {
            return array(
                'ok' => false,
                'message' => (string) ($response['message'] ?? 'Factor brand API is unavailable.'),
            );
        }
        $brand = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
        return array('ok' => !empty($brand['brand_id']), 'brand' => $brand, 'message' => (string) ($response['message'] ?? ''));
    }

    /**
     * @param array<string,mixed> $payload
     * @param array<int,string> $extraHeaders
     * @return array<string,mixed>
     */
    protected function post($path, array $payload, array $extraHeaders = array())
    {
        return $this->request($this->baseUrl . '/' . ltrim($path, '/'), $payload, $extraHeaders);
    }

    /**
     * @param array<string,mixed> $payload
     * @param array<int,string> $extraHeaders
     * @return array<string,mixed>
     */
    protected function request($url, array $payload, array $extraHeaders)
    {
        $local = $this->sameHostFactor($url, $payload);
        if (is_array($local)) {
            return $local;
        }
        if ($this->apiKey === '' || !function_exists('curl_init')) {
            return array(
                'success' => false,
                'api_available' => false,
                'message' => 'Factor API is not configured.',
                'data' => array(),
            );
        }
        $headers = array_merge(array(
            'Accept: application/json',
            'Content-Type: application/json',
            'X-API-Key: ' . $this->apiKey,
        ), $extraHeaders);
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
        ));
        $raw = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = (string) curl_error($ch);
        curl_close($ch);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        $trace = array(
            'url' => $url,
            'status_code' => $code,
            'curl_error' => $curlError,
            'json' => is_array($decoded),
            'message' => is_array($decoded) ? (string) ($decoded['message'] ?? '') : 'Factor API returned invalid JSON.',
        );
        if (!is_array($decoded)) {
            $trace['body'] = $this->responseExcerpt($raw);
        } else {
            $dataTrace = isset($decoded['data']) && is_array($decoded['data']) ? $decoded['data'] : array();
            if (!empty($dataTrace['file'])) {
                $trace['file'] = (string) $dataTrace['file'];
                $trace['line'] = (int) ($dataTrace['line'] ?? 0);
            }
            if (!empty($dataTrace['trace']) && is_array($dataTrace['trace'])) {
                $trace['trace'] = $dataTrace['trace'];
            }
        }
        self::$trace[] = $trace;
        if (count(self::$trace) > 8) {
            self::$trace = array_slice(self::$trace, -8);
        }
        if (!is_array($decoded)) {
            return array(
                'success' => false,
                'api_available' => false,
                'status_code' => $code,
                'message' => 'Factor API returned invalid JSON.',
                'data' => array(),
                'diagnostic' => array(
                    'url' => $url,
                    'status_code' => $code,
                    'curl_error' => $curlError,
                    'body' => $this->responseExcerpt($raw),
                ),
            );
        }
        $data = isset($decoded['data']) && is_array($decoded['data']) ? $decoded['data'] : array();
        $diagnostic = array();
        if (empty($decoded['success']) && ($curlError !== '' || !empty($data['file']) || !empty($data['trace']))) {
            $diagnostic = array(
                'url' => $url,
                'status_code' => $code,
                'curl_error' => $curlError,
                'message' => (string) ($decoded['message'] ?? ''),
                'file' => (string) ($data['file'] ?? ''),
                'line' => (int) ($data['line'] ?? 0),
                'trace' => isset($data['trace']) && is_array($data['trace']) ? $data['trace'] : array(),
            );
        }
        return array(
            'success' => !empty($decoded['success']),
            'api_available' => true,
            'status_code' => $code,
            'message' => (string) ($decoded['message'] ?? ''),
            'data' => $data,
            'diagnostic' => $diagnostic,
        );
    }

    /**
     * Same-server Factor reads stay in this PHP request.
     * A server cannot reliably call https://efactor.tech from itself, and the
     * CSRF filter turns that POST into a redirect Sales cannot read as JSON.
     *
     * @param array<string,mixed> $payload
     * @return array<string,mixed>|null
     */
    protected function sameHostFactor($url, array $payload)
    {
        $parts = parse_url((string) $url);
        if (!is_array($parts)) {
            return null;
        }
        $host = strtolower((string) (isset($parts['host']) ? $parts['host'] : ''));
        $host = (string) preg_replace('/:\d+$/', '', $host);
        $current = isset($_SERVER['HTTP_HOST']) ? strtolower(trim((string) $_SERVER['HTTP_HOST'])) : '';
        $current = (string) preg_replace('/:\d+$/', '', $current);
        if ($host === '' || ($host !== $current && $host !== 'localhost' && $host !== '127.0.0.1')) {
            return null;
        }
        $path = (string) (isset($parts['path']) ? $parts['path'] : '');
        if (!preg_match('#/api(?:/v1)?/factor/(.+)$#i', $path, $match)) {
            return null;
        }
        $action = strtolower(trim((string) $match[1], '/'));
        try {
            return $this->runLocalFactor($action, $payload);
        } catch (\Throwable $e) {
            return array(
                'success' => false,
                'api_available' => true,
                'status_code' => 500,
                'message' => $e->getMessage(),
                'data' => array(
                    'allowed' => false,
                    'denial_reason' => 'factor_exception',
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ),
                'diagnostic' => array(
                    'url' => $action,
                    'status_code' => 500,
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ),
            );
        }
    }

    /**
     * @param array<string,mixed> $payload
     * @return array<string,mixed>|null
     */
    protected function runLocalFactor($action, array $payload)
    {
        if ($action === 'ownership/check') {
            $data = (new \App\Services\Factor\FactorOwnershipService())->decide(
                (int) (isset($payload['user_id']) ? $payload['user_id'] : 0),
                (string) (isset($payload['brand_id']) ? $payload['brand_id'] : '')
            );
            $message = !empty($data['is_current_owner'])
                ? 'Current brand owner confirmed.'
                : 'This user is not the current brand owner.';
            return $this->localOk($message, $data);
        }
        if ($action === 'module-access/list') {
            $userId = (int) (isset($payload['user_id']) ? $payload['user_id'] : 0);
            $brandId = (string) (isset($payload['brand_id']) ? $payload['brand_id'] : '');
            $service = new \App\Services\Factor\FactorModuleAccessService();
            $access = $service->listGrants($userId, $brandId, false);
            $authorized = array();
            try {
                $authorized = $service->listAuthorized($userId);
            } catch (\Throwable $e) {
                $authorized = array();
            }
            return $this->localOk('Module grants loaded.', array(
                'user_id' => $userId,
                'brand_id' => strtoupper(trim($brandId)),
                'access' => $access,
                'authorized' => $authorized,
            ));
        }
        if ($action === 'module-access/authorize') {
            $decision = (new \App\Services\Factor\FactorEntryAuthorizationService())->decide(
                (int) (isset($payload['user_id']) ? $payload['user_id'] : 0),
                (string) (isset($payload['email']) ? $payload['email'] : ''),
                (string) (isset($payload['brand_id']) ? $payload['brand_id'] : ''),
                (string) (isset($payload['branch_id']) ? $payload['branch_id'] : ''),
                (string) (isset($payload['module_key']) ? $payload['module_key'] : '')
            );
            $allowed = !empty($decision['allowed']);
            return array(
                'success' => $allowed,
                'api_available' => true,
                'status_code' => $allowed ? 200 : 403,
                'message' => (string) (isset($decision['message']) ? $decision['message'] : ''),
                'data' => $decision,
                'diagnostic' => array(),
            );
        }
        if ($action === 'module-access/check') {
            $data = (new \App\Services\Factor\FactorModuleAccessService())->check(
                (int) (isset($payload['user_id']) ? $payload['user_id'] : 0),
                (string) (isset($payload['brand_id']) ? $payload['brand_id'] : ''),
                (string) (isset($payload['branch_id']) ? $payload['branch_id'] : ''),
                (string) (isset($payload['module_key']) ? $payload['module_key'] : '')
            );
            return $this->localOk((string) (isset($data['message']) ? $data['message'] : ''), $data);
        }
        if ($action === 'membership/branches') {
            $result = (new \App\Services\Factor\FactorAuthorizationService())->listAuthorizedBranches(
                (int) (isset($payload['user_id']) ? $payload['user_id'] : 0),
                (string) (isset($payload['brand_id']) ? $payload['brand_id'] : '')
            );
            return array(
                'success' => !empty($result['ok']),
                'api_available' => true,
                'status_code' => 200,
                'message' => (string) (isset($result['message']) ? $result['message'] : ''),
                'data' => is_array($result) ? $result : array(),
                'diagnostic' => array(),
            );
        }
        if ($action === 'membership/check') {
            $data = (new \App\Services\Factor\FactorMembershipVerificationService())->check(
                (int) (isset($payload['user_id']) ? $payload['user_id'] : 0),
                (string) (isset($payload['brand_id']) ? $payload['brand_id'] : ''),
                (string) (isset($payload['branch_id']) ? $payload['branch_id'] : '')
            );
            return $this->localOk('Membership check complete.', is_array($data) ? $data : array());
        }
        if ($action === 'identity' || $action === 'identity/lookup') {
            $data = (new \App\Services\Factor\FactorIdentityVerificationService())->lookup(
                (int) (isset($payload['user_id']) ? $payload['user_id'] : 0),
                (string) (isset($payload['email']) ? $payload['email'] : '')
            );
            $message = !empty($data['exists']) ? 'eFactor identity loaded.' : 'No eFactor account found.';
            return $this->localOk($message, is_array($data) ? $data : array());
        }
        return null;
    }

    /**
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    protected function localOk($message, array $data)
    {
        return array(
            'success' => true,
            'api_available' => true,
            'status_code' => 200,
            'message' => (string) $message,
            'data' => $data,
            'diagnostic' => array(),
        );
    }

    /**
     * @param array<string,mixed> $response
     * @return array<string,mixed>
     */
    protected function failureDetail(array $response)
    {
        if (!empty($response['diagnostic']) && is_array($response['diagnostic'])) {
            return $response['diagnostic'];
        }
        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
        if (empty($data['file']) && empty($data['trace'])) {
            return array();
        }
        return array(
            'status_code' => (int) ($response['status_code'] ?? 0),
            'message' => (string) ($response['message'] ?? ''),
            'file' => (string) ($data['file'] ?? ''),
            'line' => (int) ($data['line'] ?? 0),
            'trace' => isset($data['trace']) && is_array($data['trace']) ? $data['trace'] : array(),
        );
    }

    /**
     * @param mixed $raw
     */
    protected function responseExcerpt($raw)
    {
        if (!is_string($raw) || $raw === '') {
            return '';
        }
        $text = trim(preg_replace('/\s+/', ' ', strip_tags($raw)));
        if (strlen($text) > 3500) {
            $text = substr($text, 0, 3500);
        }
        return $text;
    }
}
