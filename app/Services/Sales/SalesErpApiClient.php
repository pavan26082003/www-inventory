<?php

namespace App\Services\Sales;

/**
 * Sales → ERP HTTP client. Never opens erp_db.
 * PHP 7.4.33 compatible.
 */
class SalesErpApiClient
{
    /** @var string */
    protected $moduleAccessUrl = '';
    /** @var string */
    protected $moduleUsersUrl = '';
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
        $base = rtrim((string) (getenv('ERP_API_BASE') ?: ($origin . '/API/V1/Erp')), '/');
        $this->moduleAccessUrl = trim((string) (getenv('ERP_MODULE_ACCESS_URL') ?: ($base . '/module-access.php')));
        $this->moduleUsersUrl = trim((string) (getenv('ERP_MODULE_USERS_URL') ?: ($base . '/module-users.php')));
        $this->timeout = max(1, (int) (getenv('ERP_API_TIMEOUT') ?: 15));
        $this->apiKey = '';
        if (class_exists('\\App\\Services\\Factor\\FactorSharedCredentials')) {
            $this->apiKey = \App\Services\Factor\FactorSharedCredentials::erpModuleApiKey();
            if ($this->apiKey === '') {
                $this->apiKey = \App\Services\Factor\FactorSharedCredentials::mainUserApiKey();
            }
        }
        if ($this->apiKey === '') {
            $this->apiKey = trim((string) (getenv('ERP_MODULE_API_KEY') ?: getenv('ERP_API_KEY') ?: getenv('MAIN_USER_API_KEY') ?: ''));
        }
    }

    public function checkModuleAccess($userId, $brandId, $moduleKey, $branchId = '')
    {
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
            'action' => 'get',
            'user_id' => (int) $userId,
            'brand_id' => strtoupper(trim((string) $brandId)),
        ), false);
    }

    public function health()
    {
        return $this->request($this->moduleUsersUrl, array('action' => 'health'), false);
    }

    protected function request($url, array $payload, $post)
    {
        $url = trim((string) $url);
        if ($url === '' || $this->apiKey === '') {
            return array(
                'success' => false,
                'api_available' => false,
                'message' => 'ERP API is not configured.',
                'data' => array(),
                'denial_reason' => 'access_denied_authorization_api_unavailable',
            );
        }
        if (!function_exists('curl_init')) {
            return array(
                'success' => false,
                'api_available' => false,
                'message' => 'cURL unavailable for ERP API.',
                'data' => array(),
                'denial_reason' => 'access_denied_authorization_api_unavailable',
            );
        }
        $headers = array(
            'Accept: application/json',
            'Content-Type: application/json',
            'X-API-Key: ' . $this->apiKey,
            'X-ERP-API-Key: ' . $this->apiKey,
        );
        if (!empty($_SERVER['HTTP_COOKIE'])) {
            $headers[] = 'Cookie: ' . (string) $_SERVER['HTTP_COOKIE'];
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
                'message' => 'ERP API returned invalid JSON.',
                'data' => array(),
                'denial_reason' => 'access_denied_authorization_api_unavailable',
            );
        }
        return array(
            'success' => !empty($decoded['success']),
            'api_available' => true,
            'status_code' => $code,
            'message' => (string) ($decoded['message'] ?? ''),
            'data' => isset($decoded['data']) && is_array($decoded['data']) ? $decoded['data'] : array(),
        );
    }
}
