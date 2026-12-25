<?php

namespace App\Services\Factor;

/**
 * Client for central eFactor Identity + Invitation APIs.
 * Does not query or write factor_db. PHP 7.4.33 compatible.
 */
class FactorEfactorIdentityApiService
{
    /** @var object|null */
    protected $config;

    /** @var string */
    protected $identityUrl = '';

    /** @var string */
    protected $invitationUrl = '';

    /** @var string */
    protected $apiKey = '';

    /** @var int */
    protected $timeout = 15;

    /** @var bool */
    protected $verifySsl = false;

    /** @var string */
    protected $apkUrl = 'https://efactor.tech/scanme/IoEautoApp.apk';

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
        $this->identityUrl = trim((string) (is_object($config) ? ($config->identityApiUrl ?? '') : (getenv('IDENTITY_API_URL') ?: '')));
        $this->invitationUrl = trim((string) (is_object($config) ? ($config->invitationApiUrl ?? '') : (getenv('INVITATION_API_URL') ?: '')));
        if ($this->identityUrl === '' || $this->invitationUrl === '') {
            $host = isset($_SERVER['HTTP_HOST']) ? trim((string) $_SERVER['HTTP_HOST']) : 'localhost';
            $https = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
            $origin = ($https ? 'https' : 'http') . '://' . ($host !== '' ? $host : 'localhost');
            if ($this->identityUrl === '') {
                $this->identityUrl = $origin . '/API/V1/Factor/identity.php';
            }
            if ($this->invitationUrl === '') {
                $this->invitationUrl = $origin . '/API/V1/Factor/invitations.php';
            }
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
        $this->apkUrl = trim((string) (is_object($config) ? ($config->apkDownloadUrl ?? 'https://efactor.tech/scanme/IoEautoApp.apk') : 'https://efactor.tech/scanme/IoEautoApp.apk'));
        if ($this->apkUrl === '') {
            $this->apkUrl = 'https://efactor.tech/scanme/IoEautoApp.apk';
        }
    }

    public function apkUrl()
    {
        return $this->apkUrl;
    }

    public function lookupUser($email, $userId = 0, $companyId = 0, $employeeReference = '', $phone = '', $name = '')
    {
        return $this->identityRequest(array(
            'action' => 'lookup',
            'email' => $email,
            'user_id' => (int) $userId,
            'company_id' => (int) $companyId,
            'employee_reference' => $employeeReference,
            'phone' => $phone,
            'name' => $name,
        ), true);
    }

    public function getIdentityStatus($employeeReference, $email, $companyId, $userId = 0)
    {
        return $this->identityRequest(array(
            'action' => 'status',
            'employee_reference' => $employeeReference,
            'email' => $email,
            'company_id' => (int) $companyId,
            'user_id' => (int) $userId,
        ), false);
    }

    public function getBulkIdentityStatus($companyId, array $employees)
    {
        return $this->identityRequest(array(
            'action' => 'bulk-status',
            'company_id' => (int) $companyId,
            'employees' => $employees,
        ), true);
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
            'company_id' => (int) $companyId,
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
