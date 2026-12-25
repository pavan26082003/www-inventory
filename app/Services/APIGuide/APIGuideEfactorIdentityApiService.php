<?php

namespace App\Services\APIGuide;

/**
 * API Guide client for central eFactor Identity + Invitation APIs.
 * Does not query or write factor_db. PHP 7.4.33 compatible.
 */
class APIGuideEfactorIdentityApiService
{
    /** @var object|null */
    protected $config;

    /** @var string */
    protected $identityUrl = '';

    /** @var string */
    protected $userUrl = '';

    /** @var string */
    protected $invitationUrl = '';

    /** @var string */
    protected $apiKey = '';

    /** @var int */
    protected $timeout = 8;

    /** @var int */
    protected $connectTimeout = 3;

    /** @var bool */
    protected $verifySsl = false;

    /** @var array<string,array> */
    protected static $lookupMemo = array();

    /** @var string */
    protected $apkUrl = 'https://efactor.tech/scanme/IoEautoApp.apk';

    public function __construct($config = null)
    {
        if ($config === null && function_exists('config')) {
            $config = config('APIGuideIdentity');
        }
        $this->config = $config;
        $this->identityUrl = trim((string) ($config->identityApiUrl ?? getenv('IDENTITY_API_URL') ?: 'http://localhost/API/V1/MainAPI%27s/identity.php'));
        $this->userUrl = trim((string) ($config->userApiUrl ?? getenv('MAIN_USER_API_URL') ?: 'http://localhost/API/V1/MainAPI%27s/users.php'));
        $this->invitationUrl = trim((string) ($config->invitationApiUrl ?? getenv('INVITATION_API_URL') ?: 'http://localhost/API/V1/MainAPI%27s/invitations.php'));
        $this->apiKey = trim((string) ($config->userApiKey ?? getenv('MAIN_USER_API_KEY') ?: ''));
        $configuredTimeout = (int) ($config->requestTimeoutSeconds ?? getenv('MAIN_USER_API_TIMEOUT') ?: 8);
        $this->timeout = max(2, min(15, $configuredTimeout > 0 ? $configuredTimeout : 8));
        $this->connectTimeout = max(1, min($this->timeout, 3));
        $this->verifySsl = (bool) ($config->verifySsl ?? false);
        $this->apkUrl = trim((string) ($config->apkDownloadUrl ?? 'https://efactor.tech/scanme/IoEautoApp.apk'));
        if ($this->apkUrl === '') {
            $this->apkUrl = 'https://efactor.tech/scanme/IoEautoApp.apk';
        }
        if ($this->apiKey === '' && class_exists('\\App\\Services\\Factor\\FactorSharedCredentials')) {
            $this->apiKey = \App\Services\Factor\FactorSharedCredentials::mainUserApiKey();
        }
    }

    public function apkUrl()
    {
        return $this->apkUrl;
    }

    public function lookupUser($email, $userId = 0, $companyId = 0, $employeeReference = '', $phone = '', $name = '')
    {
        $userId = (int) $userId;
        $memoKey = '';
        if ($userId > 0 && trim((string) $email) === '' && trim((string) $phone) === '' && trim((string) $name) === '') {
            $memoKey = 'uid:' . $userId;
            if (isset(self::$lookupMemo[$memoKey]) && is_array(self::$lookupMemo[$memoKey])) {
                return self::$lookupMemo[$memoKey];
            }
            try {
                $session = \Config\Services::session();
                $bag = $session->get('ag_identity_lookup_cache');
                if (is_array($bag) && !empty($bag[$memoKey]) && is_array($bag[$memoKey])) {
                    if ((int) ($bag[$memoKey]['expires'] ?? 0) >= time() && is_array($bag[$memoKey]['result'] ?? null)) {
                        self::$lookupMemo[$memoKey] = $bag[$memoKey]['result'];

                        return $bag[$memoKey]['result'];
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        $result = $this->identityRequest(array(
            'action' => 'lookup',
            'email' => $email,
            'user_id' => $userId,
            'company_id' => trim((string) $companyId),
            'employee_reference' => $employeeReference,
            'phone' => $phone,
            'name' => $name,
        ), true);
        if ($this->shouldUseUserApi($result)) {
            $result = $this->lookupViaUserApi($email, $userId, $phone, $name);
        }

        if ($memoKey !== '' && is_array($result) && !empty($result['api_available'])) {
            self::$lookupMemo[$memoKey] = $result;
            try {
                $session = \Config\Services::session();
                $bag = $session->get('ag_identity_lookup_cache');
                if (!is_array($bag)) {
                    $bag = array();
                }
                $bag[$memoKey] = array(
                    'expires' => time() + 45,
                    'result' => $result,
                );
                $session->set('ag_identity_lookup_cache', $bag);
            } catch (\Throwable $e) {
            }
        }

        return $result;
    }

    public function getIdentityStatus($employeeReference, $email, $companyId, $userId = 0)
    {
        return $this->identityRequest(array(
            'action' => 'status',
            'employee_reference' => $employeeReference,
            'email' => $email,
            'company_id' => trim((string) $companyId),
            'user_id' => (int) $userId,
        ), false);
    }

    public function getBulkIdentityStatus($companyId, array $employees)
    {
        $result = $this->identityRequest(array(
            'action' => 'bulk-status',
            'company_id' => trim((string) $companyId),
            'employees' => $employees,
        ), true);
        if (!$this->shouldUseUserApi($result)) {
            return $result;
        }

        $rows = array();
        foreach ($employees as $employee) {
            if (!is_array($employee)) {
                continue;
            }
            $email = (string) ($employee['email'] ?? '');
            $one = $this->lookupViaUserApi(
                $email,
                0,
                (string) ($employee['phone'] ?? ''),
                (string) ($employee['name'] ?? '')
            );
            $data = is_array($one['data'] ?? null) ? $one['data'] : array();
            $rows[] = array(
                'employee_reference' => (string) ($employee['employee_reference'] ?? ''),
                'email' => (string) ($data['email'] ?? $email),
                'exists' => !empty($data['exists']),
                'account_exists' => !empty($data['exists']),
                'main_user_id' => (int) ($data['main_user_id'] ?? 0),
                'name' => (string) ($data['name'] ?? ''),
                'phone' => (string) ($data['phone'] ?? ''),
                'has_logged_in' => !empty($data['has_logged_in']),
                'first_login_at' => $data['first_login_at'] ?? null,
                'last_login_at' => $data['last_login_at'] ?? null,
                'identity_status' => (string) ($data['identity_status'] ?? ''),
            );
        }

        return array(
            'success' => true,
            'api_available' => true,
            'status_code' => 200,
            'message' => 'OK',
            'data' => array('employees' => $rows),
            'source' => 'main_user_api',
        );
    }

    public function sendInvitation(array $payload)
    {
        $payload['action'] = 'send';
        $payload['skip_smtp'] = true;
        return $this->invitationRequest($payload, true);
    }

    public function sendBulkInvitations($companyId, array $employees, array $meta = array())
    {
        $payload = array_merge($meta, array(
            'action' => 'bulk',
            'company_id' => trim((string) $companyId),
            'employees' => $employees,
            'skip_smtp' => true,
        ));
        return $this->invitationRequest($payload, true);
    }

    public function resendInvitation(array $payload)
    {
        $payload['action'] = 'resend';
        $payload['skip_smtp'] = true;
        return $this->invitationRequest($payload, true);
    }

    public function updateInvitationContact(array $payload)
    {
        $payload['action'] = 'update-contact';
        return $this->invitationRequest($payload, true);
    }

    protected function shouldUseUserApi(array $result)
    {
        if (!empty($result['api_available']) && (int) ($result['status_code'] ?? 0) !== 404) {
            return false;
        }

        return $this->userUrl !== '';
    }

    protected function lookupViaUserApi($email, $userId, $phone, $name)
    {
        $email = strtolower(trim((string) $email));
        $phone = trim((string) $phone);
        $name = trim((string) $name);
        $userId = (int) $userId;
        $user = array();

        if ($userId > 0) {
            $fetched = $this->request($this->userUrl, array(
                'action' => 'user',
                'user_id' => $userId,
            ), true);
            $user = $this->matchUserRecord($fetched, $email, $phone, $name, $userId);
        }

        if (empty($user)) {
            $search = $email !== '' ? $email : ($phone !== '' ? $phone : $name);
            if ($search !== '') {
                $fetched = $this->request($this->userUrl, array(
                    'action' => 'users',
                    'search' => $search,
                    'limit' => 10,
                    'page' => 1,
                ), true);
                $user = $this->matchUserRecord($fetched, $email, $phone, $name, 0);
            }
        }

        if (empty($user)) {
            return array(
                'success' => true,
                'api_available' => true,
                'status_code' => 200,
                'message' => 'No eFactor account found.',
                'data' => array(
                    'exists' => false,
                    'account_exists' => false,
                ),
                'source' => 'main_user_api',
            );
        }

        $mainUserId = (int) ($user['id'] ?? 0);
        $fullName = trim((string) ($user['full_name'] ?? ''));
        if ($fullName === '') {
            $fullName = trim((string) (($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')));
        }
        $status = strtolower(trim((string) ($user['status'] ?? 'active')));
        $lastOnline = $user['last_online'] ?? null;
        if ($lastOnline === '0000-00-00 00:00:00') {
            $lastOnline = null;
        }

        return array(
            'success' => true,
            'api_available' => true,
            'status_code' => 200,
            'message' => 'eFactor account found.',
            'data' => array(
                'exists' => true,
                'account_exists' => true,
                'main_user_id' => $mainUserId,
                'id' => $mainUserId,
                'name' => $fullName,
                'display_name' => $fullName,
                'email' => (string) ($user['email'] ?? ''),
                'phone' => (string) ($user['phone'] ?? ''),
                'job_title' => (string) ($user['job_title'] ?? ''),
                'account_status' => $status !== '' ? $status : 'active',
                'has_logged_in' => !empty($lastOnline),
                'last_login_at' => $lastOnline,
                'first_login_at' => null,
                'identity_status' => 'registered',
            ),
            'source' => 'main_user_api',
        );
    }

    protected function matchUserRecord(array $fetched, $email, $phone, $name, $userId)
    {
        if (empty($fetched['api_available'])) {
            return array();
        }
        $data = is_array($fetched['data'] ?? null) ? $fetched['data'] : array();
        $candidates = array();
        if (isset($data['id'])) {
            $candidates[] = $data;
        }
        if (isset($data['users']) && is_array($data['users'])) {
            $candidates = $data['users'];
        }
        $wantPhone = preg_replace('/\D+/', '', (string) $phone);
        $wantName = strtolower(trim((string) $name));
        foreach ($candidates as $candidate) {
            if (!is_array($candidate)) {
                continue;
            }
            $id = (int) ($candidate['id'] ?? 0);
            $candidateEmail = strtolower(trim((string) ($candidate['email'] ?? '')));
            $candidatePhone = preg_replace('/\D+/', '', (string) ($candidate['phone'] ?? ''));
            $candidateName = strtolower(trim((string) ($candidate['full_name'] ?? '')));
            if ($userId > 0 && $id === $userId) {
                return $candidate;
            }
            if ($email !== '' && $candidateEmail === $email) {
                return $candidate;
            }
            if ($wantPhone !== '' && $candidatePhone !== '' && substr($candidatePhone, -10) === substr($wantPhone, -10)) {
                return $candidate;
            }
            if ($wantName !== '' && $candidateName === $wantName) {
                return $candidate;
            }
        }

        return array();
    }

    protected function identityRequest(array $parameters, $post)
    {
        return $this->request($this->identityUrl, $parameters, $post);
    }

    protected function invitationRequest(array $parameters, $post)
    {
        return $this->request($this->invitationUrl, $parameters, $post);
    }

    protected function request($baseUrl, array $parameters, $post)
    {
        $baseUrl = trim((string) $baseUrl);
        if ($baseUrl === '') {
            return $this->unavailable('The eFactor Identity Service URL is not configured.');
        }
        if ($this->apiKey === '') {
            return $this->unavailable('The eFactor Identity API key is not configured.');
        }

        $headers = array(
            'Accept: application/json',
            'Content-Type: application/json',
            'X-API-Key: ' . $this->apiKey,
        );
        $url = $baseUrl;
        $body = null;
        if ($post) {
            $body = json_encode($parameters);
        } else {
            $query = http_build_query($parameters, '', '&', PHP_QUERY_RFC3986);
            $url .= (strpos($url, '?') === false ? '?' : '&') . $query;
        }

        try {
            if (!function_exists('curl_init')) {
                return $this->unavailable('Unable to contact eFactor Identity Service.');
            }
            $curl = curl_init($url);
            $opts = array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => $this->connectTimeout,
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
                return $this->unavailable('Unable to contact eFactor Identity Service.');
            }

            $decoded = json_decode((string) $raw, true);
            if (!is_array($decoded)) {
                return $this->unavailable('Unable to contact eFactor Identity Service.');
            }

            $success = !empty($decoded['success']);
            $data = isset($decoded['data']) && is_array($decoded['data']) ? $decoded['data'] : $decoded;
            return array(
                'success' => $success,
                'api_available' => true,
                'status_code' => $statusCode > 0 ? $statusCode : ($success ? 200 : 502),
                'message' => (string) ($decoded['message'] ?? ($success ? 'OK' : 'Identity request failed.')),
                'data' => $data,
                'source' => 'efactor_identity_api',
            );
        } catch (\Throwable $e) {
            return $this->unavailable('Unable to contact eFactor Identity Service.');
        }
    }

    protected function unavailable($message)
    {
        return array(
            'success' => false,
            'api_available' => false,
            'status_code' => 502,
            'message' => (string) $message,
            'data' => array(),
        );
    }
}
