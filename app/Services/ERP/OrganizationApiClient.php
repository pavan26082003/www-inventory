<?php

namespace App\Services\ERP;

use Config\OrganizationService;

/**
 * Optional client for an external Factor organization API base.
 * ERP modules read organization data through ErpOrganizationService and the
 * in-process Control Center reader. This client is not that path.
 * An empty base URL or connection failure is organization_unavailable.
 * PHP 7.4 compatible.
 */
class OrganizationApiClient
{
    /**
     * @param int $factorUserId
     * @param string $path
     * @return array
     */
    public function get($factorUserId, $path)
    {
        $token = OrganizationService::token();
        $base = OrganizationService::baseUrl();
        if ($token === '' || $base === '' || !function_exists('curl_init')) {
            return $this->unavailable();
        }

        $url = $base . ltrim((string) $path, '/');
        if (function_exists('session_status') && session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Accept: application/json',
            'X-Requested-With: XMLHttpRequest',
            'X-Factor-Organization-Token: ' . $token,
            'X-Factor-User-Id: ' . (int) $factorUserId,
        ));
        curl_setopt($ch, CURLOPT_TIMEOUT, 8);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_errno($ch);
        curl_close($ch);

        if ($raw === false || $curlError !== 0 || $status === 0 || $status === 503) {
            return $this->unavailable();
        }

        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($decoded)) {
            return $this->unavailable();
        }
        if (!empty($decoded['success'])) {
            return array('ok' => true, 'data' => $decoded['data'] ?? array());
        }
        $error = isset($decoded['error']) && is_array($decoded['error']) ? $decoded['error'] : array();
        $code = (string) ($error['code'] ?? 'organization_error');
        if ($code === '') {
            $code = 'organization_error';
        }
        return array(
            'ok' => false,
            'error' => array(
                'code' => $code,
                'message' => (string) ($error['message'] ?? 'Organization request failed.'),
            ),
        );
    }

    /**
     * @return array
     */
    private function unavailable()
    {
        return array(
            'ok' => false,
            'error' => array(
                'code' => 'organization_unavailable',
                'message' => 'Factor organization data is unavailable.',
            ),
        );
    }
}
