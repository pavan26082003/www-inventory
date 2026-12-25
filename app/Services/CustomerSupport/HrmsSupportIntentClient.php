<?php

namespace App\Services\CustomerSupport;

use Config\CustomerSupportOnboarding;

/**
 * Calls the fixed HRMS support-intent consume endpoint.
 * The URL is configuration, never the ticket payload.
 * PHP 7.4.33 compatible.
 */
class HrmsSupportIntentClient
{
    /**
     * @param array $expected
     * @return array
     */
    public function consume(array $expected)
    {
        $intent = isset($expected['verification_intent']) ? trim((string) $expected['verification_intent']) : '';
        if ($intent === '') {
            return $this->fail('HRMS_VERIFICATION_FAILED', 'The support verification is missing.', 422);
        }

        $url = CustomerSupportOnboarding::hrmsIntentVerifyUrl();
        $credential = CustomerSupportOnboarding::hrmsIntentCredential();
        if ($credential === '' || !$this->urlAllowed($url)) {
            return $this->fail('HRMS_VERIFICATION_UNAVAILABLE', 'Support verification is unavailable.', 503);
        }

        $body = array(
            'verification_intent' => $intent,
            'source_module' => 'HRMS',
            'factor_brand_id' => isset($expected['factor_brand_id']) ? (int) $expected['factor_brand_id'] : 0,
            'factor_user_id' => isset($expected['factor_user_id']) ? (int) $expected['factor_user_id'] : 0,
            'record_type' => isset($expected['record_type']) ? (string) $expected['record_type'] : '',
            'record_id' => isset($expected['record_id']) ? (string) $expected['record_id'] : '',
            'idempotency_key' => isset($expected['idempotency_key']) ? (string) $expected['idempotency_key'] : ''
        );
        $body['customer_branch_id'] = isset($expected['customer_branch_id']) ? (int) $expected['customer_branch_id'] : 0;

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Content-Type: application/json',
            'Accept: application/json',
            'X-HRMS-Intent-Key: ' . $credential
        ));
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($ch, CURLOPT_TIMEOUT, 8);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($raw === false || $error !== '' || $status < 200 || $status >= 300) {
            return $this->fail('HRMS_VERIFICATION_UNAVAILABLE', 'Support verification is unavailable.', 503);
        }

        $decoded = json_decode((string) $raw, true);
        if (!is_array($decoded) || empty($decoded['success']) || empty($decoded['verified']) || !isset($decoded['data']) || !is_array($decoded['data'])) {
            return $this->fail('HRMS_VERIFICATION_FAILED', 'Support verification was rejected.', 422);
        }
        if (!$this->responseMatches($body, $decoded['data'])) {
            return $this->fail('HRMS_VERIFICATION_FAILED', 'Support verification was rejected.', 422);
        }

        return array(
            'ok' => true,
            'data' => array(
                'source_module' => 'HRMS',
                'factor_brand_id' => (int) $decoded['data']['factor_brand_id'],
                'company_name' => trim((string) $decoded['data']['company_name']),
                'factor_user_id' => (int) $decoded['data']['factor_user_id'],
                'requester_name' => trim((string) $decoded['data']['requester_name']),
                'requester_email' => trim((string) (isset($decoded['data']['requester_email']) ? $decoded['data']['requester_email'] : '')),
                'record_type' => (string) $decoded['data']['record_type'],
                'record_id' => (string) $decoded['data']['record_id']
            )
        );
    }

    /**
     * @param array $sent
     * @param array $data
     * @return bool
     */
    public function responseMatches(array $sent, array $data)
    {
        if (strtoupper(trim((string) (isset($data['source_module']) ? $data['source_module'] : ''))) !== 'HRMS') {
            return false;
        }
        if ((int) $data['factor_brand_id'] !== (int) $sent['factor_brand_id']) {
            return false;
        }
        if ((int) $data['factor_user_id'] !== (int) $sent['factor_user_id']) {
            return false;
        }
        if ((string) $data['record_type'] !== (string) $sent['record_type']) {
            return false;
        }
        if ((string) $data['record_id'] !== (string) $sent['record_id']) {
            return false;
        }
        $name = trim((string) (isset($data['company_name']) ? $data['company_name'] : ''));
        $requester = trim((string) (isset($data['requester_name']) ? $data['requester_name'] : ''));

        return $name !== '' && $requester !== '';
    }

    /**
     * @param string $url
     * @return bool
     */
    protected function urlAllowed($url)
    {
        $parts = parse_url($url);
        if ($parts === false || !empty($parts['user']) || !empty($parts['pass']) || empty($parts['scheme']) || empty($parts['host'])) {
            return false;
        }
        $scheme = strtolower((string) $parts['scheme']);
        $host = strtolower((string) $parts['host']);
        if ($host === 'localhost' || $host === '127.0.0.1') {
            return $scheme === 'http' || $scheme === 'https';
        }

        return $scheme === 'https';
    }

    /**
     * @param string $code
     * @param string $message
     * @param int $http
     * @return array
     */
    protected function fail($code, $message, $http)
    {
        return array(
            'ok' => false,
            'http' => $http,
            'error' => array(
                'code' => $code,
                'message' => $message
            )
        );
    }
}
