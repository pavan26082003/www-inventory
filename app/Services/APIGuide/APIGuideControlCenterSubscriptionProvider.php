<?php

namespace App\Services\APIGuide;

/**
 * Company software subscriptions via the brand-scoped Control Center API.
 * Does not forward the caller’s browser session and does not call
 * check-module-entitlement or the admin subscriptions list.
 *
 * GET /index.php/api/v1/control-center/company-module-entitlement
 * Auth: Factor API key + X-Factor-Actor-Proof
 * Query: brand_id, module_key, branch_id
 *
 * PHP 7.4.33 compatible.
 */
class APIGuideControlCenterSubscriptionProvider
{
    /**
     * Probe one software key. Never treats HTTP failure as entitled.
     *
     * @param string $brandId
     * @param string $moduleKey
     * @param string $branchId
     * @return array
     */
    public function checkSoftwareEntitlement($brandId, $moduleKey, $branchId = '', $actorUserId = 0)
    {
        $actorUserId = (int) $actorUserId;
        $brandId = strtoupper(trim((string) $brandId));
        $branchId = trim((string) $branchId);
        $moduleKey = strtolower(trim((string) $moduleKey));
        $base = array(
            'ok' => false,
            'provider_ok' => false,
            'entitled' => false,
            'blocked' => true,
            'message' => 'Company subscription check did not run.',
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'module_key' => $moduleKey,
            'subscription' => array(),
            'raw' => array(),
        );
        if ($brandId === '' || $moduleKey === '' || $actorUserId <= 0) {
            $base['message'] = 'Company, software, and the acting Factor user are required.';
            return $base;
        }

        try {
            $result = (new APIGuideFactorAuthorizationClient())->companyModuleEntitlement(
                $actorUserId,
                $brandId,
                $branchId,
                $moduleKey
            );
        } catch (\Throwable $e) {
            log_message('error', 'API Guide company entitlement request failed.');
            $base['message'] = 'Control Center company entitlement API is unavailable.';
            return $base;
        }

        if (!is_array($result) || empty($result['http_ok']) || empty($result['success'])) {
            $base['message'] = trim((string) ($result['message'] ?? 'Control Center company entitlement API is unavailable.'));
            $base['raw'] = is_array($result) ? $result : array();
            return $base;
        }

        $payload = isset($result['data']) && is_array($result['data']) ? $result['data'] : array();
        $entitled = !empty($payload['entitled']);

        return array(
            'ok' => true,
            'provider_ok' => true,
            'entitled' => $entitled,
            'blocked' => false,
            'message' => $entitled
                ? 'Brand is entitled to this module.'
                : 'Brand is not entitled to this module.',
            'brand_id' => strtoupper(trim((string) ($payload['brand_id'] ?? $brandId))),
            'branch_id' => trim((string) ($payload['branch_id'] ?? $branchId)),
            'module_key' => strtolower(trim((string) ($payload['module_key'] ?? $moduleKey))),
            'subscription' => isset($payload['subscription']) && is_array($payload['subscription'])
                ? $payload['subscription']
                : array(),
            'raw' => $result,
        );
    }

    /**
     * Company software from the existing Control Center subscription list.
     *
     * GET /index.php/api/v1/control-center/subscriptions?brand_id=
     * That route is the only bulk subscription payload. It requires a
     * Control Center admin session. check-module-entitlement is per key
     * and cannot discover software API Guide does not already know.
     * brand-available-modules is factor access inventory, not entitlements.
     *
     * @param string $brandId
     * @param string $branchId
     * @return array
     */
    public function listActiveCompanySoftware($brandId, $branchId = '')
    {
        $brandId = strtoupper(trim((string) $brandId));
        $branchId = trim((string) $branchId);
        $result = array(
            'provider_ok' => false,
            'discovery_complete' => false,
            'http_status' => 0,
            'endpoint' => 'GET /api/v1/control-center/subscriptions',
            'message' => 'Control Center subscription list did not run.',
            'software' => array(),
            'brand_id' => $brandId,
            'branch_id' => $branchId,
        );
        if ($brandId === '') {
            $result['message'] = 'Brand scope is required before loading Control Center subscriptions.';
            return $result;
        }

        $response = $this->getSubscriptions($brandId);
        $result['http_status'] = (int) ($response['status_code'] ?? 0);
        $result['endpoint'] = (string) ($response['endpoint'] ?? $result['endpoint']);
        if (!empty($response['blocked']) || empty($response['checked'])) {
            $result['message'] = trim((string) ($response['blocker'] ?? 'Control Center subscription list is unavailable.'));
            return $result;
        }

        $body = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
        if ((int) $result['http_status'] === 403 || (int) $result['http_status'] === 401) {
            $result['message'] = trim((string) ($body['message'] ?? 'Control Center subscription list is restricted to a Control Center admin session. Per-module entitlement checks cannot discover unknown software.'));
            return $result;
        }
        if (empty($body['success']) || !isset($body['data']) || !is_array($body['data'])) {
            $result['message'] = trim((string) ($body['message'] ?? 'Control Center subscription list did not return a usable payload.'));
            return $result;
        }

        $rows = isset($body['data']['subscriptions']) && is_array($body['data']['subscriptions'])
            ? $body['data']['subscriptions']
            : array();
        $result['provider_ok'] = true;
        $result['discovery_complete'] = true;
        $result['software'] = $this->activeSoftwareFromSubscriptionRows($rows, $brandId, $branchId);
        $result['message'] = empty($result['software'])
            ? 'Control Center returned no active software entitlements for this company and branch.'
            : 'Control Center subscription list loaded.';

        return $result;
    }

    /**
     * @param array $rows
     * @param string $brandId
     * @param string $branchId
     * @return array<int, array<string, string>>
     */
    protected function activeSoftwareFromSubscriptionRows(array $rows, $brandId, $branchId)
    {
        $brandId = strtoupper(trim((string) $brandId));
        $branchId = trim((string) $branchId);
        $now = time();
        $found = array();

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $rowBrand = strtoupper(trim((string) ($row['brand_id'] ?? ($row['brand_code'] ?? ''))));
            if ($brandId !== '' && $rowBrand !== '' && $rowBrand !== $brandId) {
                continue;
            }
            $rowBranch = trim((string) ($row['branch_id'] ?? ''));
            // A company-wide filter includes every branch. It is not matched as an id.
            if ($branchId !== ''
                && !$this->isCompanyWideBranch($branchId)
                && !$this->isCompanyWideBranch($rowBranch)
                && strcasecmp($rowBranch, $branchId) !== 0
            ) {
                continue;
            }
            $expires = trim((string) ($row['expires_at'] ?? ''));
            if ($expires !== '' && strtotime($expires) !== false && strtotime($expires) < $now) {
                continue;
            }

            $entries = isset($row['module_plan_entries']) && is_array($row['module_plan_entries'])
                ? $row['module_plan_entries']
                : $this->decodePlanEntries($row['module_plan_status'] ?? '');
            foreach ($entries as $entry) {
                if (!is_array($entry)) {
                    continue;
                }
                $key = strtolower(trim((string) ($entry['module_key'] ?? '')));
                $status = strtolower(trim((string) ($entry['status'] ?? '')));
                if ($key === '' || $key === 'api_guide' || !in_array($status, array('active', 'trial'), true)) {
                    continue;
                }
                if (isset($found[$key])) {
                    continue;
                }
                $name = trim((string) ($entry['module_name'] ?? ($entry['name'] ?? '')));
                $found[$key] = array(
                    'module_key' => $key,
                    'module_name' => $name !== '' ? $name : $key,
                    'status' => $status,
                    'branch_id' => $rowBranch,
                );
            }
        }

        return array_values($found);
    }

    /**
     * @param mixed $raw
     * @return array
     */
    protected function decodePlanEntries($raw)
    {
        if (is_array($raw)) {
            return $raw;
        }
        $text = trim((string) $raw);
        if ($text === '') {
            return array();
        }
        $decoded = json_decode($text, true);

        return is_array($decoded) ? $decoded : array();
    }

    /**
     * @param string $value
     * @return bool
     */
    protected function isCompanyWideBranch($value)
    {
        $value = strtolower(trim((string) $value));

        return in_array($value, array('', '0', 'all', 'all_branches', 'all branches', 'company', 'company-wide', 'company_wide'), true);
    }

    /**
     * @param string $brandId
     * @return array
     */
    protected function getSubscriptions($brandId)
    {
        $result = array(
            'checked' => false,
            'blocked' => false,
            'status_code' => 0,
            'blocker' => '',
            'data' => array(),
            'endpoint' => 'GET /api/v1/control-center/subscriptions',
        );
        $cookie = isset($_SERVER['HTTP_COOKIE']) ? (string) $_SERVER['HTTP_COOKIE'] : '';
        if ($cookie === '' && PHP_SAPI !== 'cli') {
            $result['blocked'] = true;
            $result['blocker'] = 'Control Center subscription list requires the signed-in session cookie.';
            return $result;
        }
        if (!function_exists('curl_init')) {
            $result['blocked'] = true;
            $result['blocker'] = 'cURL is unavailable for the Control Center subscription list.';
            return $result;
        }

        $host = isset($_SERVER['HTTP_HOST']) ? trim((string) $_SERVER['HTTP_HOST']) : 'localhost';
        $https = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
        $origin = ($https ? 'https' : 'http') . '://' . ($host !== '' ? $host : 'localhost');
        $base = rtrim((string) (getenv('CONTROL_CENTER_API_BASE') ?: ($origin . '/index.php/api/v1/control-center')), '/');
        $url = $base . '/subscriptions?' . http_build_query(array('brand_id' => $brandId));
        $result['endpoint'] = $url;
        $targetHost = strtolower(trim((string) parse_url($url, PHP_URL_HOST)));
        if ($host !== '' && strtolower($host) === $targetHost && function_exists('session_status') && session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => array('Accept: application/json', 'X-Requested-With: XMLHttpRequest'),
            CURLOPT_COOKIE => $cookie,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_NOSIGNAL => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_FOLLOWLOCATION => false,
        ));
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        $result['checked'] = true;
        $result['status_code'] = $status;
        $result['data'] = is_array($decoded) ? $decoded : array();
        if ($status <= 0 || !is_array($decoded)) {
            $result['blocked'] = true;
            $result['blocker'] = 'Control Center subscription list did not return JSON.';
        }

        return $result;
    }

    /**
     * Future submodule subscriptions are not exposed by Control Center yet.
     * Always reports unsupported so callers stay in software-only mode.
     *
     * @param string $brandId
     * @param string $softwareKey
     * @param string $branchId
     * @return array
     */
    public function checkSubmoduleEntitlements($brandId, $softwareKey, $branchId = '')
    {
        return array(
            'supported' => false,
            'provider_ok' => true,
            'groups' => array(),
            'message' => 'Control Center does not expose submodule subscription entitlements yet.',
            'brand_id' => strtoupper(trim((string) $brandId)),
            'branch_id' => trim((string) $branchId),
            'software_key' => strtolower(trim((string) $softwareKey)),
        );
    }
}
