<?php

namespace App\Services\finance;

/**
 * Finance → Factor HTTP client. Never opens factor_db.
 * Uses the Factor identity / membership / module-access API contract.
 * PHP 7.4.33 compatible.
 */
class FinanceFactorHttpClient
{
    /** @var string */
    protected $identityUrl = '';
    /** @var string */
    protected $membershipUrl = '';
    /** @var string */
    protected $moduleAccessUrl = '';
    /** @var string */
    protected $apiKey = '';
    /** @var int */
    protected $timeout = 15;
    /** @var bool */
    protected $verifySsl = false;

    public function __construct()
    {
        $host = isset($_SERVER['HTTP_HOST']) ? trim((string) $_SERVER['HTTP_HOST']) : 'localhost';
        $https = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
        $origin = ($https ? 'https' : 'http') . '://' . ($host !== '' ? $host : 'localhost');
        $base = rtrim((string) (getenv('FACTOR_API_BASE') ?: ($origin . '/API/V1/Factor')), '/');
        $this->identityUrl = trim((string) (getenv('IDENTITY_API_URL') ?: ($base . '/identity.php')));
        $this->membershipUrl = trim((string) (getenv('FACTOR_MEMBERSHIP_API_URL') ?: ($base . '/membership.php')));
        $this->moduleAccessUrl = trim((string) (getenv('FACTOR_MODULE_ACCESS_URL') ?: ($base . '/module-access.php')));
        $this->apiKey = trim((string) (getenv('MAIN_USER_API_KEY') ?: getenv('FACTOR_API_KEY') ?: ''));
        $this->timeout = max(1, (int) (getenv('MAIN_USER_API_TIMEOUT') ?: 15));
        if ($this->apiKey === '' && class_exists('\\App\\Services\\Factor\\FactorSharedCredentials')) {
            $this->apiKey = \App\Services\Factor\FactorSharedCredentials::mainUserApiKey();
        }
    }

    public function lookupIdentity($userId = 0, $email = '')
    {
        $local = \App\Services\Factor\FactorModuleGate::lookup($userId, $email);
        if (!empty($local['api_available'])) {
            return $local;
        }
        return $this->request($this->identityUrl, array(
            'action' => 'lookup',
            'user_id' => (int) $userId,
            'email' => strtolower(trim((string) $email)),
        ), true);
    }

    public function checkMembership($userId, $brandId, $branchId = '')
    {
        $local = \App\Services\Factor\FactorModuleGate::membership($userId, $brandId, $branchId);
        if (!empty($local['api_available'])) {
            return $local;
        }
        return $this->request($this->membershipUrl, array(
            'action' => 'check',
            'user_id' => (int) $userId,
            'brand_id' => strtoupper(trim((string) $brandId)),
            'branch_id' => trim((string) $branchId),
        ), true);
    }

    public function listMemberships($userId)
    {
        $local = \App\Services\Factor\FactorModuleGate::memberships($userId);
        if (!empty($local['api_available'])) {
            return $local;
        }
        return $this->request($this->membershipUrl, array(
            'action' => 'list',
            'user_id' => (int) $userId,
        ), true);
    }

    public function checkModuleAccess($userId, $brandId, $moduleKey, $branchId = '')
    {
        $local = \App\Services\Factor\FactorModuleGate::moduleAccess($userId, $brandId, $branchId, $moduleKey);
        if (!empty($local['api_available'])) {
            return $local;
        }
        return $this->request($this->moduleAccessUrl, array(
            'action' => 'check',
            'user_id' => (int) $userId,
            'brand_id' => strtoupper(trim((string) $brandId)),
            'branch_id' => trim((string) $branchId),
            'module_key' => strtolower(trim((string) $moduleKey)),
        ), true);
    }

    public function listModuleAccess($userId, $brandId = '')
    {
        return $this->request($this->moduleAccessUrl, array(
            'action' => 'list',
            'user_id' => (int) $userId,
            'brand_id' => strtoupper(trim((string) $brandId)),
        ), true);
    }

    /**
     * Grant/revoke via Factor module-access API (user_module_access authority).
     *
     * @param int $actorUserId
     * @param int $targetUserId
     * @param string $brandId
     * @param string $branchId
     * @param string $moduleKey
     * @param string $accessLevel
     * @return array
     */
    public function grantModule($actorUserId, $targetUserId, $brandId, $branchId, $moduleKey, $accessLevel = 'viewer')
    {
        $proof = '';
        if (class_exists('\\App\\Services\\Factor\\FactorActorProof')) {
            $proof = \App\Services\Factor\FactorActorProof::issue((int) $actorUserId);
        }
        return $this->request(
            $this->moduleAccessUrl,
            array(
                'action' => 'grant',
                'user_id' => (int) $targetUserId,
                'brand_id' => strtoupper(trim((string) $brandId)),
                'branch_id' => trim((string) $branchId),
                'module_key' => strtolower(trim((string) $moduleKey)),
                'access_level' => strtolower(trim((string) $accessLevel)),
            ),
            true,
            $proof
        );
    }

    /**
     * @param string $url
     * @param array $payload
     * @param bool $post
     * @param string $actorProof
     * @return array
     */
    protected function request($url, array $payload, $post, $actorProof = '')
    {
        $url = trim((string) $url);
        if ($url === '' || $this->apiKey === '') {
            return array(
                'success' => false,
                'api_available' => false,
                'message' => 'Factor API is not configured.',
                'data' => array(),
                'denial_reason' => 'access_denied_authorization_api_unavailable',
            );
        }
        if (!function_exists('curl_init')) {
            return array(
                'success' => false,
                'api_available' => false,
                'message' => 'cURL unavailable for Factor API.',
                'data' => array(),
                'denial_reason' => 'access_denied_authorization_api_unavailable',
            );
        }
        $headers = array(
            'Accept: application/json',
            'Content-Type: application/json',
            'X-API-Key: ' . $this->apiKey,
        );
        if (trim((string) $actorProof) !== '') {
            $headers[] = 'X-Factor-Actor-Proof: ' . trim((string) $actorProof);
        }
        $ch = curl_init($url);
        $opts = array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_SSL_VERIFYPEER => $this->verifySsl,
            CURLOPT_SSL_VERIFYHOST => $this->verifySsl ? 2 : 0,
        );
        if ($post) {
            $opts[CURLOPT_POST] = true;
            $opts[CURLOPT_POSTFIELDS] = json_encode($payload);
        } else {
            $opts[CURLOPT_URL] = $url . (strpos($url, '?') === false ? '?' : '&') . http_build_query($payload);
        }
        curl_setopt_array($ch, $opts);
        $raw = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($decoded)) {
            return array(
                'success' => false,
                'api_available' => false,
                'status_code' => $code,
                'message' => 'Factor API returned invalid JSON.',
                'data' => array(),
                'denial_reason' => 'access_denied_authorization_api_unavailable',
            );
        }
        $data = isset($decoded['data']) && is_array($decoded['data']) ? $decoded['data'] : array();
        $denial = '';
        if (isset($data['denial_reason'])) {
            $denial = (string) $data['denial_reason'];
        } elseif (!empty($decoded['denial_reason'])) {
            $denial = (string) $decoded['denial_reason'];
        }
        return array(
            'success' => !empty($decoded['success']),
            'api_available' => $code >= 200 && $code < 400,
            'status_code' => $code,
            'message' => (string) ($decoded['message'] ?? ''),
            'data' => $data,
            'denial_reason' => $denial,
        );
    }
}
