<?php

namespace App\Services\finance;

/**
 * Finance → ERP HTTP client. Never opens erp_db.
 * PHP 7.4.33 compatible.
 */
class FinanceErpApiClientService
{
    /** @var string */
    protected $moduleUsersUrl = '';

    /** @var string */
    protected $moduleAccessUrl = '';

    /** @var string */
    protected $integrationsUrl = '';

    /** @var string */
    protected $accessSyncUrl = '';

    /** @var string */
    protected $apiKey = '';

    /** @var int */
    protected $timeout = 15;

    /** @var bool */
    protected $verifySsl = false;

    public function __construct($config = null)
    {
        if ($config === null && function_exists('config')) {
            $config = config('FinanceIdentity');
        }

        $host = isset($_SERVER['HTTP_HOST']) ? trim((string) $_SERVER['HTTP_HOST']) : 'localhost';
        $https = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
        $origin = ($https ? 'https' : 'http') . '://' . ($host !== '' ? $host : 'localhost');

        $base = trim((string) (getenv('ERP_API_BASE') ?: ($origin . '/API/V1/Erp')));
        $base = rtrim($base, '/');

        $this->moduleUsersUrl = trim((string) (getenv('ERP_MODULE_USERS_URL') ?: ($base . '/module-users.php')));
        $this->moduleAccessUrl = trim((string) (getenv('ERP_MODULE_ACCESS_URL') ?: ($base . '/module-access.php')));
        $this->integrationsUrl = trim((string) (getenv('ERP_INTEGRATIONS_URL') ?: ($base . '/integrations.php')));
        $this->accessSyncUrl = trim((string) (getenv('ERP_ACCESS_SYNC_URL') ?: ($base . '/access-sync.php')));
        // Prefer dedicated ERP keys; never silently prefer a Factor-only key when ERP key exists in secrets.
        $this->apiKey = trim((string) (getenv('ERP_MODULE_API_KEY') ?: getenv('ERP_API_KEY') ?: ''));
        $this->timeout = max(1, (int) (getenv('ERP_API_TIMEOUT') ?: ($config->requestTimeoutSeconds ?? 15)));
        $this->verifySsl = (bool) ($config->verifySsl ?? false);
        if ($this->apiKey === '' && class_exists('\\App\\Services\\Factor\\FactorSharedCredentials')) {
            $this->apiKey = \App\Services\Factor\FactorSharedCredentials::erpModuleApiKey();
        }
        if ($this->apiKey === '') {
            $this->apiKey = trim((string) (getenv('MAIN_USER_API_KEY') ?: ''));
        }
        if ($this->apiKey === '' && class_exists('\\App\\Services\\Factor\\FactorSharedCredentials')) {
            $this->apiKey = \App\Services\Factor\FactorSharedCredentials::mainUserApiKey();
        }
    }

    public function provisionModuleUser(array $payload)
    {
        $payload['action'] = 'provision';
        return $this->request($this->moduleUsersUrl, $payload, true);
    }

    public function listModuleUsers(array $payload)
    {
        $payload['action'] = 'list';
        return $this->request($this->moduleUsersUrl, $payload, false);
    }

    public function checkModuleAccess(array $payload)
    {
        $payload['action'] = 'check';
        return $this->request($this->moduleAccessUrl, $payload, true);
    }

    public function getModuleAccess(array $payload)
    {
        $payload['action'] = 'get';
        return $this->request($this->moduleAccessUrl, $payload, false);
    }

    public function patchModuleAccess(array $payload)
    {
        $payload['action'] = isset($payload['action']) ? $payload['action'] : 'patch';
        return $this->request($this->moduleAccessUrl, $payload, true);
    }

    public function suspendModuleAccess(array $payload)
    {
        $payload['action'] = 'suspend';
        return $this->request($this->moduleAccessUrl, $payload, true);
    }

    public function revokeModuleAccess(array $payload)
    {
        $payload['action'] = 'revoke';
        return $this->request($this->moduleAccessUrl, $payload, true);
    }

    public function health()
    {
        return $this->request($this->moduleUsersUrl, array('action' => 'health'), false);
    }

    public function suspendAccess(array $payload)
    {
        $payload['action'] = 'suspend';
        return $this->request($this->accessSyncUrl, $payload, true);
    }

    public function reconcileAccess(array $payload)
    {
        $payload['action'] = 'reconcile';
        return $this->request($this->accessSyncUrl, $payload, true);
    }

    protected function request($url, array $parameters, $post)
    {
        $url = trim((string) $url);
        if ($url === '') {
            return $this->fail('ERP API URL is not configured.', 502);
        }
        if ($this->apiKey === '') {
            return $this->fail('ERP API key is not configured.', 502);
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

        $body = null;
        if ($post) {
            $body = json_encode($parameters);
        } else {
            $query = http_build_query($parameters, '', '&', PHP_QUERY_RFC3986);
            $url .= (strpos($url, '?') === false ? '?' : '&') . $query;
        }

        try {
            if (!function_exists('curl_init')) {
                return $this->fail('Unable to contact ERP API (cURL missing).', 502);
            }
            $curl = curl_init($url);
            $opts = array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => $this->timeout,
                CURLOPT_TIMEOUT => $this->timeout,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_SSL_VERIFYPEER => $this->verifySsl,
                CURLOPT_SSL_VERIFYHOST => $this->verifySsl ? 2 : 0,
            );
            if ($post) {
                $opts[CURLOPT_POST] = true;
                $opts[CURLOPT_POSTFIELDS] = $body;
            }
            curl_setopt_array($curl, $opts);
            $raw = curl_exec($curl);
            $curlError = curl_error($curl);
            $statusCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
            curl_close($curl);

            if ($raw === false) {
                return $this->fail('Unable to contact ERP API: ' . $curlError, 502);
            }

            $decoded = json_decode((string) $raw, true);
            if (!is_array($decoded)) {
                return $this->fail('ERP API returned invalid JSON.', 502, array('raw_body' => substr((string) $raw, 0, 400)));
            }

            $success = !empty($decoded['success']);
            return array(
                'success' => $success,
                'api_available' => true,
                'status_code' => $statusCode > 0 ? $statusCode : ($success ? 200 : 502),
                'message' => (string) ($decoded['message'] ?? ($success ? 'OK' : 'ERP request failed.')),
                'data' => isset($decoded['data']) && is_array($decoded['data']) ? $decoded['data'] : array(),
                'source' => 'erp_http_api',
                'raw' => $decoded,
            );
        } catch (\Throwable $e) {
            return $this->fail('ERP API request failed: ' . $e->getMessage(), 502);
        }
    }

    protected function fail($message, $statusCode = 502, array $extra = array())
    {
        return array_merge(array(
            'success' => false,
            'api_available' => false,
            'status_code' => (int) $statusCode,
            'message' => (string) $message,
            'data' => array(),
            'source' => 'erp_http_api',
        ), $extra);
    }
}
