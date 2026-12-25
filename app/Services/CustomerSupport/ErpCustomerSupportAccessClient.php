<?php

namespace App\Services\CustomerSupport;

use Config\ErpOrganizationClient;

/**
 * ERP module-access and company-map boundary for Customer Support.
 *
 * Calls approved ERP HTTP APIs only when configured. Grants stay blocked when
 * endpoints are absent. This client does not connect to erp_db.
 *
 * PHP 7.4.33 compatible.
 */
class ErpCustomerSupportAccessClient
{
    /**
     * @return array
     */
    public function contract()
    {
        $writeUrl = ErpOrganizationClient::accessWriteUrl();
        $available = $writeUrl !== '' && ErpOrganizationClient::writeCredential() !== '';

        return array(
            'available' => $available,
            'blocked' => !$available,
            'write_available' => $available,
            'reads' => 'POST api/v1/erp/authorization/check must recognize source_module customer_support for verified maps. Company map and identity resolve use dedicated ERP URLs when configured.',
            'write' => array(
                'method' => 'POST',
                'endpoint' => $writeUrl !== '' ? $writeUrl : null,
                'purpose' => 'Link a verified Factor identity and grant, update, suspend, reactivate, or revoke company-scoped customer_support access.',
                'operations' => array('grant', 'update', 'suspend', 'reactivate', 'revoke'),
                'request' => array(
                    'actor_factor_user_id' => 'integer, customer_support administrator for that company',
                    'factor_user_id' => 'integer, target Factor user',
                    'erp_brand_id' => 'integer, from the verified company map',
                    'branch_id' => 'integer or null',
                    'module_key' => 'customer_support',
                    'access_status' => 'active|inactive|suspended|removed',
                    'access_level' => 'owner|admin|manager|operator|viewer|restricted',
                    'idempotency_key' => 'string'
                ),
                'scope' => 'customer_support:access:write'
            )
        );
    }

    /**
     * @return array
     */
    public function companyMapCapability()
    {
        $url = ErpOrganizationClient::companyMapUrl();
        $available = $url !== '' && ErpOrganizationClient::readCredential() !== '';

        return array(
            'available' => $available,
            'method' => 'POST',
            'endpoint' => $available ? $url : null,
            'missing_capability' => $available
                ? ''
                : 'Configure ERP_COMPANY_MAP_URL and ERP_AUTHORIZATION_READ_KEY for POST api/v1/erp/companies/map to verify Factor brand ↔ ERP brand ownership.'
        );
    }

    /**
     * @return array
     */
    public function identityResolveCapability()
    {
        $url = ErpOrganizationClient::identityResolveUrl();
        $available = $url !== '' && ErpOrganizationClient::readCredential() !== '';

        return array(
            'available' => $available,
            'method' => 'POST',
            'endpoint' => $available ? $url : null,
            'missing_capability' => $available
                ? ''
                : 'Configure ERP_IDENTITY_RESOLVE_URL for POST api/v1/erp/identity/resolve.'
        );
    }

    /**
     * @param int $factorBrandId
     * @return array
     */
    public function mapCompany($factorBrandId)
    {
        $capability = $this->companyMapCapability();
        if (empty($capability['available'])) {
            return array(
                'ok' => false,
                'available' => false,
                'verified' => false,
                'factor_brand_id' => (int) $factorBrandId,
                'erp_brand_id' => null,
                'message' => $capability['missing_capability']
            );
        }

        $response = $this->postJson(
            ErpOrganizationClient::companyMapUrl(),
            ErpOrganizationClient::readCredential(),
            'authorization:read',
            array('factor_brand_id' => (int) $factorBrandId)
        );
        if (empty($response['ok'])) {
            return array(
                'ok' => false,
                'available' => true,
                'verified' => false,
                'factor_brand_id' => (int) $factorBrandId,
                'erp_brand_id' => null,
                'message' => isset($response['message']) ? (string) $response['message'] : 'ERP company map request failed.'
            );
        }

        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
        $verified = !empty($data['verified']);
        $erpBrandId = isset($data['erp_brand_id']) ? (int) $data['erp_brand_id'] : 0;
        $returnedFactor = isset($data['factor_brand_id']) ? (int) $data['factor_brand_id'] : (int) $factorBrandId;

        return array(
            'ok' => true,
            'available' => true,
            'verified' => $verified && $erpBrandId > 0 && $returnedFactor === (int) $factorBrandId,
            'factor_brand_id' => $returnedFactor,
            'erp_brand_id' => $erpBrandId > 0 ? $erpBrandId : null,
            'status' => isset($data['status']) ? (string) $data['status'] : '',
            'message' => $verified
                ? 'ERP verified the Factor company mapping.'
                : 'ERP did not verify the Factor company mapping.'
        );
    }

    /**
     * @param int $factorUserId
     * @return array
     */
    public function resolveIdentity($factorUserId)
    {
        $capability = $this->identityResolveCapability();
        if (empty($capability['available'])) {
            return array(
                'ok' => false,
                'available' => false,
                'message' => $capability['missing_capability']
            );
        }

        $response = $this->postJson(
            ErpOrganizationClient::identityResolveUrl(),
            ErpOrganizationClient::readCredential(),
            'authorization:read',
            array('factor_user_id' => (int) $factorUserId)
        );
        if (empty($response['ok'])) {
            return array(
                'ok' => false,
                'available' => true,
                'message' => isset($response['message']) ? (string) $response['message'] : 'ERP identity resolve failed.'
            );
        }

        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();

        return array(
            'ok' => true,
            'available' => true,
            'factor_user_id' => isset($data['factor_user_id']) ? (int) $data['factor_user_id'] : (int) $factorUserId,
            'erp_user_id' => isset($data['erp_user_id']) ? (int) $data['erp_user_id'] : null,
            'identity_source' => isset($data['identity_source']) ? (string) $data['identity_source'] : '',
            'status' => isset($data['status']) ? (string) $data['status'] : '',
            'data' => $data
        );
    }

    /**
     * @return array
     */
    public function grantModuleAccess(array $payload = array())
    {
        return $this->writeAccess('grant', $payload);
    }

    /**
     * @return array
     */
    public function updateModuleAccess(array $payload = array())
    {
        return $this->writeAccess('update', $payload);
    }

    /**
     * @return array
     */
    public function suspendModuleAccess(array $payload = array())
    {
        return $this->writeAccess('suspend', $payload);
    }

    /**
     * @return array
     */
    public function reactivateModuleAccess(array $payload = array())
    {
        return $this->writeAccess('reactivate', $payload);
    }

    /**
     * @return array
     */
    public function revokeModuleAccess(array $payload = array())
    {
        return $this->writeAccess('revoke', $payload);
    }

    /**
     * @param string $operation
     * @param array $payload
     * @return array
     */
    protected function writeAccess($operation, array $payload)
    {
        $contract = $this->contract();
        if (empty($contract['available'])) {
            return array(
                'ok' => false,
                'blocked' => true,
                'operation' => (string) $operation,
                'message' => 'ERP module access was not changed. Configure ERP_CUSTOMER_SUPPORT_ACCESS_URL for the approved write API.'
            );
        }

        $body = $payload;
        $body['operation'] = (string) $operation;
        $body['module_key'] = 'customer_support';
        $response = $this->postJson(
            ErpOrganizationClient::accessWriteUrl(),
            ErpOrganizationClient::writeCredential(),
            'customer_support:access:write',
            $body
        );
        if (empty($response['ok'])) {
            return array(
                'ok' => false,
                'blocked' => false,
                'operation' => (string) $operation,
                'message' => isset($response['message']) ? (string) $response['message'] : 'ERP access write failed.'
            );
        }

        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();

        return array(
            'ok' => !empty($data['success']),
            'blocked' => false,
            'operation' => (string) $operation,
            'data' => $data,
            'message' => !empty($data['success'])
                ? 'ERP applied the Customer Support access change.'
                : 'ERP did not apply the Customer Support access change.'
        );
    }

    /**
     * @param string $url
     * @param string $credential
     * @param string $scope
     * @param array $body
     * @return array
     */
    protected function postJson($url, $credential, $scope, array $body)
    {
        if (!$this->urlAllowed($url) || $credential === '') {
            return array('ok' => false, 'message' => 'ERP endpoint or credential is not configured safely.');
        }
        $encoded = json_encode($body);
        if ($encoded === false) {
            return array('ok' => false, 'message' => 'ERP request encoding failed.');
        }
        if (!function_exists('curl_init')) {
            return array('ok' => false, 'message' => 'HTTP client is not available.');
        }

        $handle = curl_init($url);
        if ($handle === false) {
            return array('ok' => false, 'message' => 'ERP connection could not be opened.');
        }
        curl_setopt($handle, CURLOPT_POST, true);
        curl_setopt($handle, CURLOPT_POSTFIELDS, $encoded);
        curl_setopt($handle, CURLOPT_HTTPHEADER, array(
            'Content-Type: application/json',
            'Accept: application/json',
            'X-ERP-Authorization-Key: ' . $credential,
            'X-ERP-Scope: ' . $scope
        ));
        curl_setopt($handle, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($handle, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($handle, CURLOPT_TIMEOUT, 8);
        $raw = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        $error = curl_errno($handle);
        curl_close($handle);
        if ($error !== 0 || !is_string($raw)) {
            return array('ok' => false, 'message' => 'ERP provider was unreachable.');
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return array('ok' => false, 'message' => 'ERP provider returned an invalid body.', 'http' => $status);
        }
        if ($status === 401 || $status === 403) {
            return array('ok' => false, 'message' => 'ERP credential or scope was rejected.', 'http' => $status);
        }
        if ($status >= 400) {
            return array(
                'ok' => false,
                'message' => isset($decoded['message']) ? (string) $decoded['message'] : ('ERP HTTP ' . $status),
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
}
