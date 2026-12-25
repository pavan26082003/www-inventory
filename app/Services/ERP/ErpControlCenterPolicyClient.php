<?php

namespace App\Services\Erp;

/**
 * Calls existing Control Center HTTP APIs only.
 * Never uses Supreme Admin cookies from secrets, never queries CC tables.
 * PHP 7.4.33 compatible.
 */
class ErpControlCenterPolicyClient
{
    /** @var string */
    protected $base;

    /** @var int */
    protected $timeout;

    /** @var bool */
    protected $verifySsl;

    public function __construct($base = '', $timeout = 15, $verifySsl = false)
    {
        $host = isset($_SERVER['HTTP_HOST']) ? trim((string) $_SERVER['HTTP_HOST']) : 'localhost';
        $https = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
        $origin = ($https ? 'https' : 'http') . '://' . ($host !== '' ? $host : 'localhost');
        $this->base = rtrim($base !== '' ? $base : (getenv('CONTROL_CENTER_API_BASE') ?: ($origin . '/index.php/api/v1/control-center')), '/');
        $this->timeout = max(1, (int) $timeout);
        $this->verifySsl = (bool) $verifySsl;
    }

    protected function cookie()
    {
        return isset($_SERVER['HTTP_COOKIE']) ? (string) $_SERVER['HTTP_COOKIE'] : '';
    }

    protected function get($path, array $query = array())
    {
        $cookie = $this->cookie();
        $result = array(
            'checked' => false,
            'allowed' => false,
            'blocked' => false,
            'denied' => false,
            'status_code' => 0,
            'blocker' => '',
            'denial_reason' => '',
            'data' => array(),
            'endpoint' => '',
            'source' => 'control_center_api',
        );
        if ($cookie === '') {
            $result['blocked'] = true;
            $result['blocker'] = 'BLOCKED: Control Center APIs require an authenticated Control Center session cookie of an authorized owner/admin. No secure service API-key auth exists. ERP will not impersonate Supreme Admin and will not query Control Center tables.';
            $result['denial_reason'] = 'access_denied_control_center_entitlement_blocked';
            return $result;
        }
        if (!function_exists('curl_init')) {
            $result['blocked'] = true;
            $result['blocker'] = 'BLOCKED: cURL unavailable for Control Center policy call.';
            $result['denial_reason'] = 'access_denied_control_center_entitlement_blocked';
            return $result;
        }

        $url = $this->base . '/' . ltrim($path, '/');
        if (!empty($query)) {
            $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($query);
        }
        $result['endpoint'] = $url;
        $this->releaseSessionForLoopback($url);
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => array('Accept: application/json', 'X-Requested-With: XMLHttpRequest'),
            CURLOPT_COOKIE => $cookie,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => min(8, $this->timeout),
            CURLOPT_NOSIGNAL => true,
            CURLOPT_SSL_VERIFYPEER => $this->verifySsl,
            CURLOPT_SSL_VERIFYHOST => $this->verifySsl ? 2 : 0,
            CURLOPT_FOLLOWLOCATION => false,
        ));
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        $result['checked'] = true;
        $result['status_code'] = $status;
        $result['data'] = is_array($decoded) ? $decoded : array();

        if (in_array($status, array(401, 403), true)) {
            $result['blocked'] = true;
            $result['blocker'] = 'BLOCKED: Control Center rejected the forwarded session for ' . $path . ' (HTTP ' . $status . ').';
            $result['denial_reason'] = 'access_denied_control_center_entitlement_blocked';
            return $result;
        }
        if ($status <= 0 || !is_array($decoded)) {
            $result['blocked'] = true;
            $result['blocker'] = 'BLOCKED: Control Center ' . $path . ' did not return a usable response.';
            $result['denial_reason'] = 'access_denied_control_center_entitlement_blocked';
            return $result;
        }
        return $result;
    }

    /**
     * A request to this same host waits on the PHP session lock held by the caller.
     * Release that lock before the loopback so Finance and the other modules can answer.
     *
     * @param string $url
     * @return void
     */
    protected function releaseSessionForLoopback($url)
    {
        $host = isset($_SERVER['HTTP_HOST']) ? strtolower(trim((string) $_SERVER['HTTP_HOST'])) : '';
        $target = strtolower(trim((string) parse_url($url, PHP_URL_HOST)));
        if ($host === '' || $target === '' || $host !== $target) {
            return;
        }
        if (function_exists('session_status') && session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
    }

    public function checkModuleEntitlement($brandId, $moduleKey, $branchId = '')
    {
        $result = $this->get('check-module-entitlement', array(
            'brand_id' => $brandId,
            'module_key' => $moduleKey,
            'branch_id' => $branchId,
        ));
        if (!empty($result['blocked'])) {
            return $result;
        }
        $body = $result['data'];
        if (empty($body['success'])) {
            $result['denied'] = true;
            $result['denial_reason'] = 'access_denied_subscription_or_module_entitlement_unavailable';
            $result['blocker'] = (string) ($body['message'] ?? 'Control Center entitlement check failed.');
            return $result;
        }
        $entitled = !empty($body['data']['entitled']);
        $result['allowed'] = $entitled;
        if (!$entitled) {
            $result['denied'] = true;
            $result['denial_reason'] = 'access_denied_subscription_or_module_entitlement_unavailable';
            $result['blocker'] = (string) ($body['message'] ?? 'Brand is not entitled to this module.');
        }
        return $result;
    }

    public function canGrantAccess($brandId, $moduleKey, $employeeUserId, $branchId = '', $action = 'grant')
    {
        $result = $this->get('can-grant-access', array(
            'brand_id' => $brandId,
            'module_key' => $moduleKey,
            'employee_user_id' => (int) $employeeUserId,
            'branch_id' => $branchId,
            'action' => $action,
        ));
        if (!empty($result['blocked'])) {
            return $result;
        }
        $body = $result['data'];
        $data = isset($body['data']) && is_array($body['data']) ? $body['data'] : array();
        $allowed = !empty($data['allowed']) || !empty($data['can_grant']) || !empty($data['ok']);
        $result['allowed'] = $allowed;
        if (!$allowed) {
            $result['denied'] = true;
            $result['denial_reason'] = 'access_denied_unauthorized_acting_administrator';
            $result['blocker'] = (string) ($body['message'] ?? $data['reason'] ?? 'Acting administrator cannot grant access.');
        }
        $result['policy'] = $data;
        return $result;
    }

    public function validateEmployeeScope($brandId, $userId, $branchId = '')
    {
        return $this->get('validate-employee-scope', array(
            'brand_id' => $brandId,
            'user_id' => (int) $userId,
            'branch_id' => $branchId,
        ));
    }
}
