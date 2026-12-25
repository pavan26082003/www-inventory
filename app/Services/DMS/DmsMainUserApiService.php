<?php

namespace App\Services\Dms;

/**
 * Server-side client for /API/V1/dms/users.php.
 *
 * The proxy reads factor_db through the Universal Main User API. This service
 * never reads factor_db directly and never exposes API keys to browser code.
 * PHP 7.4.33 compatible.
 */
class DmsMainUserApiService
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
        $this->config = $config;
        $this->baseUrl = trim((string) ($config->userApiUrl ?? getenv('DMS_MAIN_USER_API_URL') ?: 'http://localhost/API/V1/dms/users.php'));
        $this->apiKey = trim((string) ($config->userApiKey ?? getenv('DMS_USER_API_KEY') ?: ''));
        $this->timeout = max(1, (int) ($config->requestTimeoutSeconds ?? getenv('DMS_USER_API_TIMEOUT') ?: 15));
        $this->verifySsl = (bool) ($config->verifySsl ?? false);
    }

    /**
     * Resolve the currently authenticated website user by forwarding the incoming
     * browser session cookie to action=me.
     */
    public function currentUser()
    {
        return $this->userRequest(array('action' => 'me'), true, false);
    }

    /**
     * Fetch one user by the authoritative factor/main user ID.
     */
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

    /**
     * Verify ID, email and mobile against the same factor/main user account.
     */
    public function verifyUser($userId, $email, $mobile)
    {
        $userId = (int) $userId;
        $email = strtolower(trim((string) $email));
        $mobile = trim((string) $mobile);

        if ($userId <= 0 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($this->phoneDigits($mobile)) < 8) {
            return $this->errorResult('Enter a valid user ID, email and mobile number.', 422);
        }

        $result = $this->userRequest(array(
            'action' => 'verify',
            'user_id' => $userId,
            'email' => $email,
            'mobile' => $mobile,
        ), false, true);

        // Backward compatibility with a proxy version that does not yet expose
        // action=verify: fetch the user and compare the fields locally.
        if (empty($result['success']) && (int) ($result['status_code'] ?? 0) === 404) {
            $result = $this->userById($userId);
            if (empty($result['success'])) {
                return $result;
            }

            $user = is_array($result['user'] ?? null) ? $result['user'] : array();
            $storedEmail = strtolower(trim((string) ($user['email'] ?? $user['user_email'] ?? '')));
            $storedPhone = (string) ($user['phone'] ?? $user['mobile'] ?? $user['phone_number'] ?? '');
            if ($storedEmail !== $email || !$this->phonesMatch($storedPhone, $mobile)) {
                return $this->errorResult('The user ID, email and mobile number do not match the same account.', 404);
            }
        }

        return $result;
    }

    /**
     * Search the universal user directory. Intended for DMS administrators only.
     */
    public function users($page, $limit, $search = '', $status = '')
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

        return $this->request($parameters, false, true);
    }

    public function health()
    {
        return $this->request(array('action' => 'health'), false, false);
    }

    protected function userRequest(array $parameters, $forwardCookie, $requireDmsKey)
    {
        $result = $this->request($parameters, $forwardCookie, $requireDmsKey);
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

    protected function request(array $parameters, $forwardCookie, $requireDmsKey)
    {
        if ($this->baseUrl === '') {
            return $this->errorResult('The DMS Main User API URL is not configured.', 500);
        }

        $query = http_build_query($parameters, '', '&', PHP_QUERY_RFC3986);
        $url = $this->baseUrl . (strpos($this->baseUrl, '?') === false ? '?' : '&') . $query;
        $headers = array('Accept: application/json');

        if ($requireDmsKey) {
            if ($this->apiKey === '') {
                return $this->errorResult('The DMS User API key is not configured.', 500);
            }
            $headers[] = 'X-DMS-API-Key: ' . $this->apiKey;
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
                    return $this->errorResult('DMS User API request failed: ' . $curlError, 502);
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
                    return $this->errorResult('DMS User API request failed. Enable PHP cURL or allow_url_fopen.', 502);
                }

                $statusCode = $this->statusFromResponseHeaders(isset($http_response_header) ? $http_response_header : array());
            }

            $decoded = json_decode((string) $body, true);
            if (!is_array($decoded)) {
                return $this->errorResult('DMS User API returned invalid JSON.', 502, array('raw_body' => substr((string) $body, 0, 500)));
            }

            $success = !empty($decoded['success']) && $statusCode >= 200 && $statusCode < 300;
            return array(
                'success' => $success,
                'status_code' => $statusCode > 0 ? $statusCode : ($success ? 200 : 502),
                'message' => (string) ($decoded['message'] ?? ($success ? 'User data fetched.' : 'DMS User API request failed.')),
                'data' => isset($decoded['data']) ? $decoded['data'] : null,
                'details' => isset($decoded['details']) ? $decoded['details'] : null,
                'source' => (string) ($decoded['source'] ?? 'dms_user_api'),
                'raw' => $decoded,
            );
        } catch (\Throwable $e) {
            return $this->errorResult('DMS User API request failed: ' . $e->getMessage(), 502);
        }
    }

    /**
     * Accept common Universal Main API response shapes without binding DMS to one
     * UI-specific wrapper.
     */
    protected function extractUser(array $data)
    {
        $candidates = array($data);
        foreach (array('user', 'current_user', 'account', 'profile', 'item', 'record') as $key) {
            if (isset($data[$key]) && is_array($data[$key])) {
                $candidates[] = $data[$key];
            }
        }

        if (isset($data['data']) && is_array($data['data'])) {
            $candidates[] = $data['data'];
            foreach (array('user', 'current_user', 'account', 'profile') as $key) {
                if (isset($data['data'][$key]) && is_array($data['data'][$key])) {
                    $candidates[] = $data['data'][$key];
                }
            }
        }

        foreach ($candidates as $candidate) {
            if (!is_array($candidate)) {
                continue;
            }

            $id = (int) ($candidate['id'] ?? $candidate['user_id'] ?? $candidate['factor_user_id'] ?? $candidate['external_user_id'] ?? 0);
            $email = trim((string) ($candidate['email'] ?? $candidate['user_email'] ?? $candidate['external_email'] ?? ''));
            if ($id > 0 || $email !== '') {
                return $this->mergeNestedIdentityFields($candidate, $data);
            }
        }

        return array();
    }

    protected function mergeNestedIdentityFields(array $user, array $root)
    {
        $containers = array($root, $user);
        foreach (array('brand', 'company', 'branch', 'department', 'designation', 'organization') as $key) {
            if (isset($root[$key]) && is_array($root[$key])) {
                $containers[] = array($key => $root[$key]);
            }
            if (isset($user[$key]) && is_array($user[$key])) {
                $containers[] = array($key => $user[$key]);
            }
        }

        foreach (array('active_brand', 'selected_brand', 'current_brand') as $key) {
            if (isset($root[$key]) && is_array($root[$key])) { $containers[] = array('brand' => $root[$key]); }
            if (isset($user[$key]) && is_array($user[$key])) { $containers[] = array('brand' => $user[$key]); }
        }
        foreach (array('active_company', 'selected_company', 'current_company') as $key) {
            if (isset($root[$key]) && is_array($root[$key])) { $containers[] = array('company' => $root[$key]); }
            if (isset($user[$key]) && is_array($user[$key])) { $containers[] = array('company' => $user[$key]); }
        }
        foreach (array('active_branch', 'selected_branch', 'current_branch') as $key) {
            if (isset($root[$key]) && is_array($root[$key])) { $containers[] = array('branch' => $root[$key]); }
            if (isset($user[$key]) && is_array($user[$key])) { $containers[] = array('branch' => $user[$key]); }
        }

        foreach (array('brands' => 'brand', 'companies' => 'company', 'branches' => 'branch', 'departments' => 'department', 'designations' => 'designation') as $listKey => $targetKey) {
            $list = isset($root[$listKey]) && is_array($root[$listKey]) ? $root[$listKey] : (isset($user[$listKey]) && is_array($user[$listKey]) ? $user[$listKey] : array());
            if (!empty($list)) {
                $first = reset($list);
                if (is_array($first)) { $containers[] = array($targetKey => $first); }
            }
        }

        foreach ($containers as $container) {
            if (isset($container['brand']) && is_array($container['brand'])) {
                $brand = $container['brand'];
                $user['brand_id'] = $user['brand_id'] ?? $brand['id'] ?? null;
                $user['brand_name'] = $user['brand_name'] ?? $brand['name'] ?? $brand['brand_name'] ?? null;
                $user['brand_code'] = $user['brand_code'] ?? $brand['code'] ?? $brand['brand_code'] ?? null;
                $user['brand_logo_path'] = $user['brand_logo_path'] ?? $brand['logo'] ?? $brand['logo_path'] ?? null;
            }
            if (isset($container['company']) && is_array($container['company'])) {
                $company = $container['company'];
                $user['brand_id'] = $user['brand_id'] ?? $company['id'] ?? null;
                $user['brand_name'] = $user['brand_name'] ?? $company['name'] ?? $company['company_name'] ?? null;
                $user['brand_code'] = $user['brand_code'] ?? $company['code'] ?? $company['company_code'] ?? null;
                $user['brand_logo_path'] = $user['brand_logo_path'] ?? $company['logo'] ?? $company['logo_path'] ?? null;
            }
            if (isset($container['branch']) && is_array($container['branch'])) {
                $branch = $container['branch'];
                $user['branch_id'] = $user['branch_id'] ?? $branch['id'] ?? null;
                $user['branch_name'] = $user['branch_name'] ?? $branch['name'] ?? $branch['branch_name'] ?? null;
                $user['branch_code'] = $user['branch_code'] ?? $branch['code'] ?? $branch['branch_code'] ?? null;
            }
            if (isset($container['department']) && is_array($container['department'])) {
                $department = $container['department'];
                $user['department_id'] = $user['department_id'] ?? $department['id'] ?? null;
                $user['department_name'] = $user['department_name'] ?? $department['name'] ?? $department['department_name'] ?? null;
            }
            if (isset($container['designation']) && is_array($container['designation'])) {
                $designation = $container['designation'];
                $user['designation_id'] = $user['designation_id'] ?? $designation['id'] ?? null;
                $user['designation_name'] = $user['designation_name'] ?? $designation['name'] ?? $designation['designation_name'] ?? null;
            }
        }

        return $user;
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

    protected function phoneDigits($phone)
    {
        return preg_replace('/\D+/', '', (string) $phone) ?: '';
    }

    protected function phonesMatch($first, $second)
    {
        $first = $this->phoneDigits($first);
        $second = $this->phoneDigits($second);
        if ($first === '' || $second === '') {
            return false;
        }
        if ($first === $second) {
            return true;
        }
        return strlen($first) >= 10 && strlen($second) >= 10 && substr($first, -10) === substr($second, -10);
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
