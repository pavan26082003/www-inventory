<?php

namespace App\Services\CustomerSupport;

use Config\EfactorIdentityClient;

/**
 * Customer Support boundary for E-Factor identity HTTP APIs.
 * Does not invent endpoints and does not open factor_db2.
 * PHP 7.4.33 compatible.
 */
class EfactorIdentityApiClient
{
    /**
     * @return array
     */
    public function contract()
    {
        $configured = $this->isConfigured();

        return array(
            'available' => $configured,
            'base_url' => EfactorIdentityClient::baseUrl(),
            'operations' => array(
                'brand_by_id' => $this->brandCapability(),
                'branches_by_brand' => $this->branchCapability(),
                'brand_owner' => $this->brandOwnerCapability(),
                'user_display' => $this->userDisplayCapability(),
                'brand_membership' => $this->membershipCapability(),
                'company_directory' => (new EfactorEmployeeDirectoryApiClient())->companyDirectoryCapability()
            )
        );
    }

    /**
     * @return array
     */
    public function brandCapability()
    {
        $configured = $this->isConfigured();

        return array(
            'available' => $configured,
            'missing_capability' => $configured
                ? ''
                : 'Configure EFACTOR_IDENTITY_API_URL for an approved E-Factor brand API returning brands.id, name, user_id, and branding fields.',
            'current_reader' => $configured ? null : 'App\\Services\\CustomerSupport\\BrandResolver (legacy SQL; not used by organization integration)'
        );
    }

    /**
     * @return array
     */
    public function branchCapability()
    {
        $configured = $this->isConfigured();

        return array(
            'available' => $configured,
            'missing_capability' => $configured
                ? ''
                : 'Configure EFACTOR_IDENTITY_API_URL for an approved E-Factor branch API returning branches for one brand id.',
            'current_reader' => $configured ? null : 'App\\Services\\CustomerSupport\\BranchResolver (legacy SQL; not used for Branch Admin activation)'
        );
    }

    /**
     * @return array
     */
    public function brandOwnerCapability()
    {
        return array(
            'available' => $this->isConfigured(),
            'missing_capability' => 'An approved E-Factor brand API must return brands.user_id for company-owner portal role derivation.',
            'current_reader' => 'App\\Services\\CustomerSupport\\CustomerPortalRoleService'
        );
    }

    /**
     * @return array
     */
    public function userDisplayCapability()
    {
        return array(
            'available' => $this->isConfigured(),
            'missing_capability' => 'An approved E-Factor identity API must return first_name, last_name, email, status, and disable_login for one Factor user id.',
            'current_reader' => 'App\\Services\\CustomerSupport\\InternalRequesterResolver'
        );
    }

    /**
     * @return array
     */
    public function membershipCapability()
    {
        return array(
            'available' => $this->isConfigured(),
            'missing_capability' => 'An approved E-Factor membership API must prove a Factor user belongs to a Factor brand through owner or active membership.',
            'current_reader' => 'App\\Services\\CustomerSupport\\FactorBrandMembershipResolver'
        );
    }

    /**
     * @param int $brandId
     * @return array
     */
    public function getBrandById($brandId)
    {
        $brandId = (int) $brandId;
        if (!$this->isConfigured()) {
            return $this->unavailable('brand_by_id', array('brand_id' => $brandId), $this->brandCapability()['missing_capability']);
        }

        $response = $this->getJson('/brands/' . $brandId);
        if (empty($response['ok'])) {
            return array(
                'ok' => false,
                'available' => true,
                'operation' => 'brand_by_id',
                'brand_id' => $brandId,
                'message' => isset($response['message']) ? (string) $response['message'] : 'Factor brand lookup failed.'
            );
        }
        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();

        return array(
            'ok' => true,
            'available' => true,
            'operation' => 'brand_by_id',
            'brand' => $data,
            'brand_id' => isset($data['id']) ? (int) $data['id'] : $brandId
        );
    }

    /**
     * @param int $brandId
     * @param bool $activeOnly
     * @return array
     */
    public function listBranchesByBrandId($brandId, $activeOnly = true)
    {
        $brandId = (int) $brandId;
        if (!$this->isConfigured()) {
            return $this->unavailable('branches_by_brand', array(
                'brand_id' => $brandId,
                'active_only' => $activeOnly ? true : false
            ), $this->branchCapability()['missing_capability']);
        }

        $query = 'brand_id=' . $brandId . '&active_only=' . ($activeOnly ? '1' : '0');
        $response = $this->getJson('/branches?' . $query);
        if (empty($response['ok'])) {
            return array(
                'ok' => false,
                'available' => true,
                'operation' => 'branches_by_brand',
                'brand_id' => $brandId,
                'branches' => array(),
                'message' => isset($response['message']) ? (string) $response['message'] : 'Factor branch list failed.'
            );
        }
        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
        $branches = array();
        if (isset($data['branches']) && is_array($data['branches'])) {
            $branches = $data['branches'];
        } elseif ($this->isList($data)) {
            $branches = $data;
        }

        return array(
            'ok' => true,
            'available' => true,
            'operation' => 'branches_by_brand',
            'brand_id' => $brandId,
            'branches' => $branches
        );
    }

    /**
     * @param int $brandId
     * @return array
     */
    public function getBrandOwnerUserId($brandId)
    {
        $brand = $this->getBrandById($brandId);
        if (empty($brand['available']) || empty($brand['ok']) || empty($brand['brand']['user_id'])) {
            return $this->unavailable('brand_owner', array('brand_id' => (int) $brandId), $this->brandOwnerCapability()['missing_capability']);
        }

        return array(
            'ok' => true,
            'available' => true,
            'operation' => 'brand_owner',
            'factor_brand_id' => (int) $brandId,
            'owner_factor_user_id' => (int) $brand['brand']['user_id']
        );
    }

    /**
     * @param int $factorUserId
     * @return array
     */
    public function getUserDisplay($factorUserId)
    {
        $factorUserId = (int) $factorUserId;
        if (!$this->isConfigured()) {
            return $this->unavailable('user_display', array('factor_user_id' => $factorUserId), $this->userDisplayCapability()['missing_capability']);
        }

        $response = $this->getJson('/users/' . $factorUserId);
        if (empty($response['ok'])) {
            return array(
                'ok' => false,
                'available' => true,
                'operation' => 'user_display',
                'factor_user_id' => $factorUserId,
                'message' => isset($response['message']) ? (string) $response['message'] : 'Factor user display lookup failed.'
            );
        }

        return array(
            'ok' => true,
            'available' => true,
            'operation' => 'user_display',
            'user' => isset($response['data']) ? $response['data'] : array()
        );
    }

    /**
     * @param int $factorUserId
     * @param int $factorBrandId
     * @return array
     */
    public function isUserAuthorizedForBrand($factorUserId, $factorBrandId)
    {
        $factorUserId = (int) $factorUserId;
        $factorBrandId = (int) $factorBrandId;
        if (!$this->isConfigured()) {
            return $this->unavailable('brand_membership', array(
                'factor_user_id' => $factorUserId,
                'factor_brand_id' => $factorBrandId
            ), $this->membershipCapability()['missing_capability']);
        }

        $response = $this->getJson('/memberships?factor_user_id=' . $factorUserId . '&factor_brand_id=' . $factorBrandId);
        if (empty($response['ok'])) {
            return array(
                'ok' => false,
                'available' => true,
                'authorized' => false,
                'operation' => 'brand_membership',
                'message' => isset($response['message']) ? (string) $response['message'] : 'Factor membership lookup failed.'
            );
        }
        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();

        return array(
            'ok' => true,
            'available' => true,
            'authorized' => !empty($data['authorized']) || !empty($data['member']),
            'operation' => 'brand_membership',
            'data' => $data
        );
    }

    /**
     * @return bool
     */
    protected function isConfigured()
    {
        return EfactorIdentityClient::baseUrl() !== '' && EfactorIdentityClient::apiKey() !== '';
    }

    /**
     * @param string $path
     * @return array
     */
    protected function getJson($path)
    {
        $base = EfactorIdentityClient::baseUrl();
        $url = $base . (strpos($path, '/') === 0 ? $path : '/' . $path);
        if (!$this->urlAllowed($url) || !function_exists('curl_init')) {
            return array('ok' => false, 'message' => 'Factor identity endpoint is not configured safely.');
        }
        $handle = curl_init($url);
        if ($handle === false) {
            return array('ok' => false, 'message' => 'Factor identity connection could not be opened.');
        }
        curl_setopt($handle, CURLOPT_HTTPGET, true);
        curl_setopt($handle, CURLOPT_HTTPHEADER, array(
            'Accept: application/json',
            'X-EFactor-Api-Key: ' . EfactorIdentityClient::apiKey(),
            'X-EFactor-Scope: identity:read'
        ));
        curl_setopt($handle, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($handle, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($handle, CURLOPT_TIMEOUT, 8);
        $raw = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        $error = curl_errno($handle);
        curl_close($handle);
        if ($error !== 0 || !is_string($raw)) {
            return array('ok' => false, 'message' => 'Factor identity provider was unreachable.');
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return array('ok' => false, 'message' => 'Factor identity provider returned an invalid body.', 'http' => $status);
        }
        if ($status === 401 || $status === 403) {
            return array('ok' => false, 'message' => 'Factor identity credential or scope was rejected.', 'http' => $status);
        }
        if ($status === 404) {
            return array('ok' => false, 'message' => 'Factor identity resource was not found.', 'http' => $status);
        }
        if ($status >= 400) {
            return array(
                'ok' => false,
                'message' => isset($decoded['message']) ? (string) $decoded['message'] : ('Factor identity HTTP ' . $status),
                'http' => $status
            );
        }

        return array(
            'ok' => true,
            'http' => $status,
            'data' => isset($decoded['data']) && is_array($decoded['data']) ? $decoded['data'] : $decoded
        );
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
     * @param array $data
     * @return bool
     */
    protected function isList(array $data)
    {
        if ($data === array()) {
            return true;
        }

        return array_keys($data) === range(0, count($data) - 1);
    }

    /**
     * @param string $operation
     * @param array $request
     * @param string $missing
     * @return array
     */
    protected function unavailable($operation, array $request, $missing = '')
    {
        return array(
            'ok' => false,
            'available' => false,
            'operation' => (string) $operation,
            'request' => $request,
            'missing_capability' => (string) $missing,
            'message' => $missing !== ''
                ? (string) $missing
                : 'The approved E-Factor identity API for this operation is not available.'
        );
    }
}
