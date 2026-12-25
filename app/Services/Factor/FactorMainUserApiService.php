<?php

namespace App\Services\Factor;

/**
 * Server-side client for /API/V1/MainAPI's/users.php.
 *
 * Reads factor_db user identity through the Universal Main User API.
 * PHP 7.4.33 compatible.
 */
class FactorMainUserApiService
{
    /** @var object|null */
    protected $config;

    /** @var string */
    protected $baseUrl = '';

    /** @var string */
    protected $apiKey = '';

    /** @var int */
    protected $timeout = 15;

    /** @var bool */
    protected $verifySsl = false;

    public function __construct($config = null)
    {
        if ($config === null && function_exists('config')) {
            try {
                $config = config('FinanceIdentity');
            } catch (\Throwable $e) {
                $config = null;
            }
        }

        $this->config = $config;
        $this->baseUrl = trim((string) (is_object($config) ? ($config->userApiUrl ?? '') : (getenv('MAIN_USER_API_URL') ?: '')));
        if ($this->baseUrl === '') {
            $host = isset($_SERVER['HTTP_HOST']) ? trim((string) $_SERVER['HTTP_HOST']) : 'localhost';
            $https = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
            $origin = ($https ? 'https' : 'http') . '://' . ($host !== '' ? $host : 'localhost');
            $this->baseUrl = $origin . '/API/V1/Factor/users.php';
        }
        $this->apiKey = (is_object($config) && trim((string) ($config->userApiKey ?? '')) !== '')
            ? trim((string) $config->userApiKey)
            : '';
        if ($this->apiKey === '' && class_exists('\\App\\Services\\Factor\\FactorSharedCredentials')) {
            $this->apiKey = \App\Services\Factor\FactorSharedCredentials::mainUserApiKey();
        }
        if ($this->apiKey === '') {
            $this->apiKey = trim((string) (getenv('MAIN_USER_API_KEY') ?: ''));
        }
        $this->timeout = max(1, (int) (is_object($config) ? ($config->requestTimeoutSeconds ?? 15) : (getenv('MAIN_USER_API_TIMEOUT') ?: 15)));
        $this->verifySsl = is_object($config) ? (bool) ($config->verifySsl ?? false) : false;
    }

    public function currentUser()
    {
        return $this->userRequest(array('action' => 'me'), true, false);
    }

    public function userById($userId)
    {
        $userId = (int) $userId;
        if ($userId <= 0) {
            return $this->errorResult('A valid user ID is required.', 422);
        }

        return $this->userRequest(array(
            'action' => 'user',
            'user_id' => $userId,
        ), false, true);
    }

    public function users($page, $limit, $search = '', $status = '', $includeDeleted = false)
    {
        $parameters = array(
            'action' => 'users',
            'page' => max(1, (int) $page),
            'limit' => max(1, min(100, (int) $limit)),
        );

        if (trim((string) $search) !== '') {
            $parameters['search'] = trim((string) $search);
        }
        if (trim((string) $status) !== '') {
            $parameters['status'] = trim((string) $status);
        }
        if ($includeDeleted) {
            $parameters['include_deleted'] = 1;
        }

        return $this->request($parameters, false, true);
    }

    public function health()
    {
        return $this->request(array('action' => 'health'), false, false);
    }

    protected function userRequest(array $parameters, $forwardCookie, $requireApiKey)
    {
        $result = $this->request($parameters, $forwardCookie, $requireApiKey);
        if (empty($result['success'])) {
            return $result;
        }

        $user = $this->extractUser(isset($result['data']) && is_array($result['data']) ? $result['data'] : array());
        if (empty($user)) {
            return $this->errorResult('The Main User API response did not contain a user record.', 502, $result);
        }

        $result['user'] = $user;
        return $result;
    }

    protected function request(array $parameters, $forwardCookie, $requireApiKey)
    {
        if ($this->baseUrl === '') {
            return $this->errorResult('The Finance Main User API URL is not configured.', 500);
        }

        $query = http_build_query($parameters, '', '&', PHP_QUERY_RFC3986);
        $url = $this->baseUrl . (strpos($this->baseUrl, '?') === false ? '?' : '&') . $query;
        $headers = array('Accept: application/json');

        if ($requireApiKey) {
            if ($this->apiKey === '') {
                return $this->errorResult('The Main User API key is not configured.', 500);
            }
            $headers[] = 'X-API-Key: ' . $this->apiKey;
        }

        if ($forwardCookie && !empty($_SERVER['HTTP_COOKIE'])) {
            $headers[] = 'Cookie: ' . (string) $_SERVER['HTTP_COOKIE'];
        }

        try {
            if (function_exists('curl_init')) {
                $curl = curl_init($url);
                curl_setopt_array($curl, array(
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_FOLLOWLOCATION => false,
                    CURLOPT_CONNECTTIMEOUT => $this->timeout,
                    CURLOPT_TIMEOUT => $this->timeout,
                    CURLOPT_HTTPHEADER => $headers,
                    CURLOPT_SSL_VERIFYPEER => $this->verifySsl,
                    CURLOPT_SSL_VERIFYHOST => $this->verifySsl ? 2 : 0,
                ));

                $body = curl_exec($curl);
                $curlError = curl_error($curl);
                $statusCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
                curl_close($curl);

                if ($body === false) {
                    return $this->errorResult('Main User API request failed: ' . $curlError, 502);
                }
            } else {
                $context = stream_context_create(array(
                    'http' => array(
                        'method' => 'GET',
                        'header' => implode("\r\n", $headers) . "\r\n",
                        'timeout' => $this->timeout,
                        'ignore_errors' => true,
                    ),
                    'ssl' => array(
                        'verify_peer' => $this->verifySsl,
                        'verify_peer_name' => $this->verifySsl,
                    ),
                ));

                $body = @file_get_contents($url, false, $context);
                if ($body === false) {
                    return $this->errorResult('Main User API request failed. Enable PHP cURL or allow_url_fopen.', 502);
                }

                $statusCode = $this->statusFromResponseHeaders(isset($http_response_header) ? $http_response_header : array());
            }

            $decoded = json_decode((string) $body, true);
            if (!is_array($decoded)) {
                return $this->errorResult('Main User API returned invalid JSON.', 502, array('raw_body' => substr((string) $body, 0, 500)));
            }

            $success = !empty($decoded['success']) && $statusCode >= 200 && $statusCode < 300;
            return array(
                'success' => $success,
                'status_code' => $statusCode > 0 ? $statusCode : ($success ? 200 : 502),
                'message' => (string) ($decoded['message'] ?? ($success ? 'User data fetched.' : 'Main User API request failed.')),
                'data' => isset($decoded['data']) ? $decoded['data'] : null,
                'details' => isset($decoded['details']) ? $decoded['details'] : null,
                'source' => 'universal_main_user_api',
                'raw' => $decoded,
            );
        } catch (\Throwable $e) {
            return $this->errorResult('Main User API request failed: ' . $e->getMessage(), 502);
        }
    }

    protected function extractUser(array $data)
    {
        $candidates = array($data);
        foreach (array('user', 'current_user', 'account', 'profile', 'item', 'record') as $key) {
            if (isset($data[$key]) && is_array($data[$key])) {
                $candidates[] = $data[$key];
            }
        }

        if (isset($data['users']) && is_array($data['users']) && !empty($data['users'][0]) && is_array($data['users'][0])) {
            $candidates[] = $data['users'][0];
        }

        foreach ($candidates as $candidate) {
            if (!is_array($candidate)) {
                continue;
            }

            $id = (int) ($candidate['id'] ?? $candidate['user_id'] ?? $candidate['factor_user_id'] ?? $candidate['external_user_id'] ?? 0);
            $email = trim((string) ($candidate['email'] ?? $candidate['user_email'] ?? ''));
            if ($id > 0 || $email !== '') {
                return $candidate;
            }
        }

        return array();
    }

    protected function statusFromResponseHeaders($headers)
    {
        if (!is_array($headers)) {
            return 502;
        }
        foreach ($headers as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})/', (string) $header, $matches)) {
                return (int) $matches[1];
            }
        }
        return 502;
    }

    protected function errorResult($message, $statusCode, array $extra = array())
    {
        return array_merge(array(
            'success' => false,
            'status_code' => (int) $statusCode,
            'message' => (string) $message,
            'data' => null,
            'user' => array(),
        ), $extra);
    }
}
