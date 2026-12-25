<?php

namespace App\Services\CustomerSupport;

use Config\EfactorEmployeeDirectory;

/**
 * Read-only client for the central E-Factor employee directory.
 * PHP 7.4.33 compatible.
 */
class EfactorEmployeeDirectoryApiClient
{
    /** @var EfactorEmployeeDirectory */
    protected $config;

    public function __construct()
    {
        $this->config = new EfactorEmployeeDirectory();
    }

    /**
     * The approved directory search has no company filter.
     * Company listing and membership stay unavailable until that API exists.
     *
     * @return array
     */
    public function companyDirectoryCapability()
    {
        return array(
            'available' => false,
            'company_scoped_listing' => false,
            'company_membership' => false,
            'exact_email_registration' => false,
            'missing_capability' => 'An approved directory API must list only the requested company, prove that a Factor user belongs to that company, and match one exact invitation email before registration is confirmed.'
        );
    }

    /**
     * @param int $factorUserId
     * @return array
     */
    public function companyMembership($factorUserId)
    {
        return array(
            'ok' => false,
            'verified' => false,
            'factor_user_id' => (int) $factorUserId,
            'message' => $this->companyDirectoryCapability()['missing_capability']
        );
    }

    /**
     * @param int $factorUserId
     * @return array|null
     */
    public function findEmployee($factorUserId)
    {
        $factorUserId = (int) $factorUserId;
        if ($factorUserId <= 0) {
            return null;
        }

        $response = $this->request(
            'GET',
            array(
                'action' => 'employee',
                'factor_user_id' => (string) $factorUserId
            ),
            null
        );

        if ($response['status'] === 404) {
            return null;
        }
        $this->assertSuccess($response);
        $employee = isset($response['data']['employee']) ? $response['data']['employee'] : null;
        if (!is_array($employee)) {
            throw new \RuntimeException('Employee Directory is unavailable. The employee response was incomplete.');
        }

        return $this->normalizeEmployee($employee);
    }

    /**
     * @param array $filters
     * @return array
     */
    public function searchEmployees(array $filters)
    {
        $body = array(
            'action' => 'employees',
            'q' => isset($filters['q']) ? (string) $filters['q'] : '',
            'page' => isset($filters['page']) ? (int) $filters['page'] : 1,
            'per_page' => isset($filters['per_page']) ? (int) $filters['per_page'] : 25
        );
        if (isset($filters['include_ids']) && is_array($filters['include_ids'])) {
            $body['include_ids'] = array_values($filters['include_ids']);
        }
        if (isset($filters['exclude_ids']) && is_array($filters['exclude_ids'])) {
            $body['exclude_ids'] = array_values($filters['exclude_ids']);
        }

        $response = $this->request('POST', array('action' => 'employees'), $body);
        $this->assertSuccess($response);

        $employees = isset($response['data']['employees']) && is_array($response['data']['employees'])
            ? $response['data']['employees']
            : null;
        $pagination = isset($response['data']['pagination']) && is_array($response['data']['pagination'])
            ? $response['data']['pagination']
            : null;
        if ($employees === null || $pagination === null) {
            throw new \RuntimeException('Employee Directory is unavailable. The directory response was incomplete.');
        }

        $normalized = array();
        foreach ($employees as $employee) {
            if (!is_array($employee)) {
                throw new \RuntimeException('Employee Directory is unavailable. An employee record was invalid.');
            }
            $normalized[] = $this->normalizeEmployee($employee);
        }

        return array(
            'employees' => $normalized,
            'pagination' => array(
                'page' => isset($pagination['page']) ? (int) $pagination['page'] : 1,
                'per_page' => isset($pagination['per_page']) ? (int) $pagination['per_page'] : 25,
                'total' => isset($pagination['total']) ? (int) $pagination['total'] : 0,
                'total_pages' => isset($pagination['total_pages']) ? (int) $pagination['total_pages'] : 1
            )
        );
    }

    /**
     * @param array $response
     * @return void
     */
    protected function assertSuccess(array $response)
    {
        if ($response['status'] === 200 && !empty($response['body']['success'])) {
            return;
        }
        if ($response['status'] === 401) {
            throw new \RuntimeException('Employee Directory is unavailable. The directory credential was rejected.');
        }
        if ($response['status'] === 403) {
            throw new \RuntimeException('Employee Directory is unavailable. The directory read scope was rejected.');
        }
        if ($response['status'] === 429) {
            throw new \RuntimeException('Employee Directory is unavailable. The directory rate limit was reached.');
        }
        if (!empty($response['timed_out'])) {
            throw new \RuntimeException('Employee Directory is unavailable. The directory request timed out.');
        }
        throw new \RuntimeException('Employee Directory is unavailable. E-Factor employee records could not be loaded.');
    }

    /**
     * @param string $method
     * @param array $query
     * @param array|null $body
     * @return array
     */
    protected function request($method, array $query, $body)
    {
        $url = $this->endpoint($query);
        $key = $this->config->apiKey();
        if ($key === '') {
            throw new \RuntimeException('Employee Directory is unavailable. The directory credential is not configured.');
        }
        if (!function_exists('curl_init')) {
            throw new \RuntimeException('Employee Directory is unavailable. The HTTP client is not available.');
        }

        $headers = array(
            'Accept: application/json',
            'X-API-Key: ' . $key,
            'X-Directory-Scope: employee_directory:read'
        );
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper($method));
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $this->config->connectTimeout());
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->config->timeout());
        $scheme = parse_url($url, PHP_URL_SCHEME);
        if ($scheme === 'https') {
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        }
        if ($body !== null) {
            $headers[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        }

        $raw = curl_exec($ch);
        $errno = curl_errno($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno !== 0 || $raw === false) {
            log_message('error', 'Employee Directory request failed with transport error ' . $errno . '.');
            return array(
                'status' => 0,
                'timed_out' => $errno === 28,
                'body' => array(),
                'data' => array()
            );
        }

        $decoded = json_decode((string) $raw, true);
        if (!is_array($decoded)) {
            log_message('error', 'Employee Directory returned a non-JSON response with status ' . $status . '.');
            return array(
                'status' => $status,
                'timed_out' => false,
                'body' => array(),
                'data' => array()
            );
        }

        return array(
            'status' => $status,
            'timed_out' => false,
            'body' => $decoded,
            'data' => isset($decoded['data']) && is_array($decoded['data']) ? $decoded['data'] : array()
        );
    }

    /**
     * @param array $query
     * @return string
     */
    protected function endpoint(array $query)
    {
        $base = $this->config->baseUrl();
        if ($base === '' || filter_var($base, FILTER_VALIDATE_URL) === false) {
            throw new \RuntimeException('Employee Directory is unavailable. The directory address is not configured.');
        }
        $parts = parse_url($base);
        $scheme = isset($parts['scheme']) ? strtolower((string) $parts['scheme']) : '';
        $host = isset($parts['host']) ? strtolower((string) $parts['host']) : '';
        if ($scheme === 'http' && !in_array($host, array('localhost', '127.0.0.1'), true)) {
            throw new \RuntimeException('Employee Directory is unavailable. The directory API must use HTTPS.');
        }
        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new \RuntimeException('Employee Directory is unavailable. The directory address is not valid.');
        }

        $separator = strpos($base, '?') === false ? '?' : '&';
        return $base . $separator . http_build_query($query);
    }

    /**
     * @param array $employee
     * @return array
     */
    protected function normalizeEmployee(array $employee)
    {
        $factorUserId = isset($employee['factor_user_id']) ? trim((string) $employee['factor_user_id']) : '';
        if (!preg_match('/^[1-9][0-9]{0,17}$/', $factorUserId)) {
            throw new \RuntimeException('Employee Directory is unavailable. An employee identity was invalid.');
        }

        return array(
            'factor_user_id' => $factorUserId,
            'display_name' => isset($employee['display_name']) ? trim((string) $employee['display_name']) : '',
            'work_email' => isset($employee['work_email']) ? trim((string) $employee['work_email']) : '',
            'employee_code' => isset($employee['employee_code']) ? trim((string) $employee['employee_code']) : '',
            'department_name' => isset($employee['department_name']) ? trim((string) $employee['department_name']) : '',
            'designation_name' => isset($employee['designation_name']) ? trim((string) $employee['designation_name']) : '',
            'account_status' => isset($employee['account_status']) ? trim((string) $employee['account_status']) : '',
            'login_disabled' => !empty($employee['login_disabled'])
        );
    }
}
