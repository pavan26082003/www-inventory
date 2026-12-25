<?php

namespace App\Services\CustomerSupport;

use Config\EfactorMembershipClient as EfactorMembershipClientConfig;

/**
 * Read-only caller for Factor brand membership verification.
 * Module customer tickets call this before a company, contact, or ticket is created.
 * PHP 7.4.33 compatible.
 */
class EfactorMembershipVerificationClient
{
    /**
     * @param int $factorUserId
     * @param int $factorBrandId
     * @return array
     */
    public function verify($factorUserId, $factorBrandId)
    {
        $url = EfactorMembershipClientConfig::url();
        $credential = EfactorMembershipClientConfig::credential();
        if ($credential === '' || !$this->urlAllowed($url)) {
            return $this->unavailable();
        }

        $body = json_encode(array(
            'factor_user_id' => (int) $factorUserId,
            'factor_brand_id' => (int) $factorBrandId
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
            'X-EFactor-Membership-Key: ' . $credential,
            'X-EFactor-Scope: identity:membership:read'
        ));
        curl_setopt($handle, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($handle, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($handle, CURLOPT_TIMEOUT, 8);
        $raw = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        $error = curl_errno($handle);
        curl_close($handle);
        if ($error !== 0 || !is_string($raw) || $status === 0) {
            return $this->unavailable();
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || !isset($decoded['outcome'])) {
            return $this->unavailable();
        }
        if ($status === 401 || $status === 403 || $status === 422 || $status === 400) {
            return array(
                'http' => $status,
                'outcome' => 'NOT_VERIFIED'
            );
        }
        if ($status === 503 || $decoded['outcome'] === 'PROVIDER_UNAVAILABLE') {
            return $this->unavailable();
        }
        if ($status !== 200) {
            return $this->unavailable();
        }
        $decoded['http'] = 200;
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
            'outcome' => 'PROVIDER_UNAVAILABLE'
        );
    }
}
