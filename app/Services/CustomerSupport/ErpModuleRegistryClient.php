<?php

namespace App\Services\CustomerSupport;

use Config\ErpModuleRegistryClient as ErpModuleRegistryClientConfig;

/**
 * Read-only caller for the ERP module registry provider.
 * Not used by ticket creation or product enrollment.
 * PHP 7.4.33 compatible.
 */
class ErpModuleRegistryClient
{
    /**
     * @param string $status
     * @return array
     */
    public function listModules($status = '')
    {
        return $this->request(0, '', (string) $status, false);
    }

    /**
     * @param int $id
     * @return array
     */
    public function findById($id)
    {
        return $this->request((int) $id, '', '', true);
    }

    /**
     * @param string $moduleKey
     * @return array
     */
    public function findByKey($moduleKey)
    {
        return $this->request(0, (string) $moduleKey, '', true);
    }

    /**
     * @param int $id
     * @param string $moduleKey
     * @param string $status
     * @param bool $lookup
     * @return array
     */
    protected function request($id, $moduleKey, $status, $lookup)
    {
        $url = ErpModuleRegistryClientConfig::url();
        $credential = ErpModuleRegistryClientConfig::credential();
        if ($credential === '' || !$this->urlAllowed($url)) {
            return $this->failure(503, 'PROVIDER_UNAVAILABLE');
        }
        if ($status !== '' && !in_array($status, array('active', 'coming_soon', 'inactive', 'archived'), true)) {
            return $this->failure(422, 'INVALID_QUERY');
        }
        if ($lookup && $id <= 0 && trim($moduleKey) === '') {
            return $this->failure(422, 'INVALID_QUERY');
        }

        $query = array();
        if ($id > 0) {
            $query['id'] = (int) $id;
        }
        if (trim($moduleKey) !== '') {
            $query['module_key'] = trim($moduleKey);
        }
        if ($status !== '') {
            $query['status'] = $status;
        }
        $target = $url;
        if ($query) {
            $target .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($query);
        }

        $handle = curl_init($target);
        if ($handle === false) {
            return $this->failure(503, 'PROVIDER_UNAVAILABLE');
        }
        curl_setopt($handle, CURLOPT_HTTPGET, true);
        curl_setopt($handle, CURLOPT_HTTPHEADER, array(
            'Accept: application/json',
            'X-ERP-Module-Registry-Key: ' . $credential,
            'X-ERP-Scope: modules:read'
        ));
        curl_setopt($handle, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($handle, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($handle, CURLOPT_TIMEOUT, 8);
        $raw = curl_exec($handle);
        $http = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        $error = curl_errno($handle);
        curl_close($handle);
        if ($error !== 0 || !is_string($raw) || $http === 0) {
            return $this->failure(503, 'PROVIDER_UNAVAILABLE');
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return $this->failure(502, 'MALFORMED_RESPONSE');
        }
        if ($http === 404 && isset($decoded['code']) && $decoded['code'] === 'MODULE_NOT_FOUND') {
            return $this->failure(404, 'MODULE_NOT_FOUND');
        }
        if ($http === 401 || $http === 403) {
            return $this->failure($http, isset($decoded['code']) ? (string) $decoded['code'] : 'UNAUTHORIZED');
        }
        if ($http === 422) {
            return $this->failure(422, 'INVALID_QUERY');
        }
        if ($http !== 200 || empty($decoded['success']) || !isset($decoded['modules']) || !is_array($decoded['modules'])) {
            return $this->failure(502, 'MALFORMED_RESPONSE');
        }
        if (!$this->modulesValid($decoded['modules'])) {
            return $this->failure(502, 'MALFORMED_RESPONSE');
        }
        if ($lookup && count($decoded['modules']) !== 1) {
            return $this->failure(502, 'MALFORMED_RESPONSE');
        }

        return array(
            'ok' => true,
            'http' => 200,
            'code' => '',
            'modules' => $decoded['modules']
        );
    }

    /**
     * @param array $modules
     * @return bool
     */
    protected function modulesValid(array $modules)
    {
        $allowed = array('active', 'coming_soon', 'inactive', 'archived');
        foreach ($modules as $module) {
            if (!is_array($module) || !isset($module['id']) || !isset($module['module_key']) || !isset($module['module_name']) || !isset($module['status'])) {
                return false;
            }
            if (!is_int($module['id']) || $module['id'] <= 0) {
                return false;
            }
            if (!is_string($module['module_key']) || $module['module_key'] === '') {
                return false;
            }
            if (!is_string($module['module_name']) || $module['module_name'] === '') {
                return false;
            }
            if (!is_string($module['status']) || !in_array($module['status'], $allowed, true)) {
                return false;
            }
            if (array_key_exists('description', $module) && $module['description'] !== null && !is_string($module['description'])) {
                return false;
            }
            if (array_key_exists('route_url', $module) && $module['route_url'] !== null && !is_string($module['route_url'])) {
                return false;
            }
            foreach (array('subscription_status', 'access_status', 'endpoint_url', 'module_database') as $forbidden) {
                if (array_key_exists($forbidden, $module)) {
                    return false;
                }
            }
        }

        return true;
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
     * @param int $http
     * @param string $code
     * @return array
     */
    protected function failure($http, $code)
    {
        return array(
            'ok' => false,
            'http' => (int) $http,
            'code' => (string) $code,
            'modules' => array()
        );
    }
}
