<?php

namespace App\Services\CustomerSupport;

use Config\ErpAuthorizationClient as ErpAuthorizationClientConfig;

/**
 * Read-only caller for the existing ERP authorization provider.
 * Module customer tickets call this only when ERP authorization mode is observe or enforce.
 * PHP 7.4.33 compatible.
 */
class ErpAuthorizationClient
{
    /**
     * @param array $request
     * @return array
     */
    public function check(array $request)
    {
        $url = ErpAuthorizationClientConfig::url();
        $credential = ErpAuthorizationClientConfig::credential();
        if ($credential === '' || !$this->urlAllowed($url)) {
            return $this->unavailable();
        }

        $body = json_encode(array(
            'factor_user_id' => isset($request['factor_user_id']) ? (int) $request['factor_user_id'] : 0,
            'factor_brand_id' => isset($request['factor_brand_id']) ? (int) $request['factor_brand_id'] : 0,
            'source_module' => isset($request['source_module']) ? (string) $request['source_module'] : '',
            'factor_branch_id' => array_key_exists('factor_branch_id', $request) ? $request['factor_branch_id'] : null
        ));
        if ($body === false) {
            return $this->unavailable();
        }

        $handle = curl_init($url);
        if ($handle === false) {
            return $this->unavailable();
        }
        curl_setopt($handle, CURLOPT_POST, true);
        curl_setopt($handle, CURLOPT_POSTFIELDS, $body);
        curl_setopt($handle, CURLOPT_HTTPHEADER, array(
            'Content-Type: application/json',
            'Accept: application/json',
            'X-ERP-Authorization-Key: ' . $credential,
            'X-ERP-Scope: authorization:read'
        ));
        curl_setopt($handle, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($handle, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($handle, CURLOPT_TIMEOUT, 8);
        $raw = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        $error = curl_errno($handle);
        curl_close($handle);
        if ($error !== 0 || !is_string($raw)) {
            return $this->unavailable();
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || $status === 0) {
            return $this->unavailable();
        }
        $decoded['http'] = $status;
        return $decoded;
    }

    /**
     * @param string $url
     * @return bool
     */
    protected function urlAllowed($url)
    {
        $parts = parse_url((string) $url);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host']) || isset($parts['user'])) {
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
     * @return array
     */
    protected function unavailable()
    {
        return array(
            'http' => 503,
            'outcome' => 'PROVIDER_UNAVAILABLE',
            'identity' => 'NOT_CHECKED',
            'subscription' => 'NOT_CHECKED',
            'user_module_access' => 'NOT_CHECKED',
            'branch_access' => 'NOT_CHECKED'
        );
    }
}
